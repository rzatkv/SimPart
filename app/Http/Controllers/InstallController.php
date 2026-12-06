<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use PDO;
use PDOException;

// SimPart web installer (no-SSH cPanel install, Step 5).
//
// Reached at /install while the app is NOT installed; permanently locked
// (404) once storage/install.lock exists. The wizard needs no SSH, no
// composer and no npm on the host: the install ZIP already contains
// vendor/ + the built frontend (public/build) + the slider media.
//
// Steps:
//   1. requirements — PHP version, extensions, writable dirs
//   2. database     — DB credentials (+ live PDO connection test)
//   3. setup        — writes .env from .env.example, then (fresh boot)
//   4. migrate      — key:generate, migrate --seed, storage:link
//   5. admin        — creates the owner's admin account
//   6. done         — writes install.lock, shows the links
//
// State between steps lives in storage/install-state.json (server-side,
// deleted at the end) — the wizard never relies on a database session.
// Standard Laravel CSRF (@csrf) applies; config/session.php defaults
// the session driver to 'file' so CSRF works before any .env exists.
class InstallController extends Controller
{
    private const REQUIRED_EXTENSIONS = [
        'mbstring', 'openssl', 'pdo_mysql', 'intl', 'tokenizer',
        'xml', 'ctype', 'json', 'bcmath', 'fileinfo',
    ];

    private function lockPath(): string
    {
        return storage_path('install.lock');
    }

    private function statePath(): string
    {
        return storage_path('install-state.json');
    }

    private function isLocked(): bool
    {
        return File::exists($this->lockPath());
    }

    private function abortIfLocked(): void
    {
        if ($this->isLocked()) {
            abort(404);
        }
    }

    private function readState(): array
    {
        if (! File::exists($this->statePath())) {
            return [];
        }
        $decoded = json_decode(File::get($this->statePath()), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function writeState(array $state): void
    {
        File::put($this->statePath(), json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public function index()
    {
        $this->abortIfLocked();

        return redirect()->route('install.requirements');
    }

    // ---- Step 1: requirements -----------------------------------------
    public function requirements()
    {
        $this->abortIfLocked();

        $checks = [
            [
                'label' => 'نسخه PHP (حداقل ۸٫۲)',
                'ok' => version_compare(PHP_VERSION, '8.2.0', '>='),
                'detail' => 'نسخه فعلی: '.PHP_VERSION,
                'required' => true,
            ],
        ];
        foreach (self::REQUIRED_EXTENSIONS as $ext) {
            $checks[] = [
                'label' => "اکستنشن PHP: {$ext}",
                'ok' => extension_loaded($ext),
                'detail' => extension_loaded($ext) ? 'فعال است' : 'در cPanel از Select PHP Version فعالش کنید',
                'required' => true,
            ];
        }
        $checks[] = [
            'label' => 'اکستنشن GD (کد امنیتی تصویری)',
            'ok' => extension_loaded('gd'),
            'detail' => extension_loaded('gd') ? 'فعال است' : 'اختیاری — فقط برای کد امنیتی لازم است',
            'required' => false,
        ];
        foreach ([
            'storage' => storage_path(),
            'bootstrap/cache' => base_path('bootstrap/cache'),
            'public' => public_path(),
        ] as $label => $path) {
            $checks[] = [
                'label' => "قابل‌نوشتن بودن: {$label}",
                'ok' => is_writable($path),
                'detail' => $path,
                'required' => true,
            ];
        }
        $checks[] = [
            'label' => 'فایل .env.example',
            'ok' => File::exists(base_path('.env.example')),
            'detail' => File::exists(base_path('.env.example')) ? 'موجود است' : 'در بسته نصب نیست — بسته را دوباره آپلود کنید',
            'required' => true,
        ];
        $slides = glob(storage_path('app/public/slides/*')) ?: [];
        $checks[] = [
            'label' => 'مدیای اسلایدر (storage/app/public/slides)',
            'ok' => count($slides) >= 4,
            'detail' => count($slides).' فایل یافت شد (انتظار: ۴ فایل)',
            'required' => false,
        ];

        $blocked = collect($checks)->contains(fn ($c) => $c['required'] && ! $c['ok']);

        return view('install.requirements', [
            'checks' => $checks,
            'blocked' => $blocked,
            'hasEnv' => File::exists(base_path('.env')),
        ]);
    }

    // ---- Step 2: database ----------------------------------------------
    public function databaseForm()
    {
        $this->abortIfLocked();
        $state = $this->readState();

        return view('install.database', [
            'db' => array_merge([
                'host' => '127.0.0.1',
                'port' => '3306',
                'database' => '',
                'username' => '',
                'password' => '',
            ], $state['db'] ?? []),
            'hasEnv' => File::exists(base_path('.env')),
        ]);
    }

    public function databaseSave(Request $request)
    {
        $this->abortIfLocked();

        $validator = Validator::make($request->all(), [
            'db_host' => ['required', 'string', 'max:191'],
            'db_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'db_database' => ['required', 'string', 'max:191', 'regex:/^[A-Za-z0-9_]+$/'],
            'db_username' => ['required', 'string', 'max:191'],
            'db_password' => ['nullable', 'string'],
        ], [
            'db_database.regex' => 'نام دیتابیس فقط می‌تواند شامل حروف، عدد و _ باشد.',
        ]);

        if ($validator->fails()) {
            return view('install.database', [
                'db' => [
                    'host' => $request->input('db_host'),
                    'port' => $request->input('db_port'),
                    'database' => $request->input('db_database'),
                    'username' => $request->input('db_username'),
                    'password' => $request->input('db_password'),
                ],
                'hasEnv' => File::exists(base_path('.env')),
                'errors' => $validator->errors(),
            ]);
        }

        $db = [
            'host' => $request->input('db_host'),
            'port' => (string) $request->input('db_port'),
            'database' => $request->input('db_database'),
            'username' => $request->input('db_username'),
            'password' => (string) $request->input('db_password', ''),
        ];

        // Live connection test — nothing is saved until MySQL answers.
        try {
            $pdo = new PDO(
                "mysql:host={$db['host']};port={$db['port']};dbname={$db['database']}",
                $db['username'],
                $db['password'],
                [PDO::ATTR_TIMEOUT => 5, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $pdo->query('SELECT 1');
        } catch (PDOException $e) {
            return view('install.database', [
                'db' => $db,
                'hasEnv' => File::exists(base_path('.env')),
                'connectionError' => 'اتصال به دیتابیس انجام نشد: '.$e->getMessage(),
            ]);
        }

        $state = $this->readState();
        $state['db'] = $db;
        $this->writeState($state);

        return redirect()->route('install.setup');
    }

    // ---- Step 3: .env ----------------------------------------------------
    public function setupForm()
    {
        $this->abortIfLocked();
        $state = $this->readState();
        if (empty($state['db'])) {
            return redirect()->route('install.database');
        }

        return view('install.setup', [
            'db' => $state['db'],
            'hasEnv' => File::exists(base_path('.env')),
            'appUrl' => request()->getSchemeAndHttpHost(),
        ]);
    }

    public function setupSave(Request $request)
    {
        $this->abortIfLocked();
        $state = $this->readState();
        if (empty($state['db'])) {
            return redirect()->route('install.database');
        }

        $db = $state['db'];
        $envPath = base_path('.env');
        $examplePath = base_path('.env.example');

        if (File::exists($envPath)) {
            // Never silently destroy an existing .env — back it up, then
            // replace only the keys the wizard owns.
            File::copy($envPath, base_path('.env.backup'));
            $lines = file($envPath, FILE_IGNORE_NEW_LINES) ?: [];
            $content = $this->setEnvValues(implode("\n", $lines), [
                'APP_URL' => $request->getSchemeAndHttpHost(),
                'APP_ENV' => 'production',
                'APP_DEBUG' => 'false',
                'DB_HOST' => $db['host'],
                'DB_PORT' => $db['port'],
                'DB_DATABASE' => $db['database'],
                'DB_USERNAME' => $db['username'],
                'DB_PASSWORD' => $db['password'],
            ]);
        } else {
            if (! File::exists($examplePath)) {
                return view('install.setup', [
                    'db' => $db,
                    'hasEnv' => false,
                    'appUrl' => $request->getSchemeAndHttpHost(),
                    'setupError' => 'فایل .env.example در بسته نصب نیست.',
                ]);
            }
            $content = $this->setEnvValues(File::get($examplePath), [
                'APP_URL' => $request->getSchemeAndHttpHost(),
                'APP_ENV' => 'production',
                'APP_DEBUG' => 'false',
                'DB_HOST' => $db['host'],
                'DB_PORT' => $db['port'],
                'DB_DATABASE' => $db['database'],
                'DB_USERNAME' => $db['username'],
                'DB_PASSWORD' => $db['password'],
            ]);
        }

        File::put($envPath, $content."\n");

        return redirect()->route('install.migrate');
    }

    // Replace (or append) KEY=value lines in .env content. Values with
    // spaces or special chars are quoted.
    private function setEnvValues(string $content, array $values): string
    {
        $lines = explode("\n", $content);
        $seen = [];
        foreach ($lines as $i => $line) {
            if (preg_match('/^([A-Z0-9_]+)=/', $line, $m) && array_key_exists($m[1], $values)) {
                $lines[$i] = $m[1].'='.$this->envQuote((string) $values[$m[1]]);
                $seen[] = $m[1];
            }
        }
        foreach ($values as $key => $value) {
            if (! in_array($key, $seen, true)) {
                $lines[] = $key.'='.$this->envQuote((string) $value);
            }
        }

        return implode("\n", $lines);
    }

    private function envQuote(string $value): string
    {
        if ($value === '' || preg_match('/^[A-Za-z0-9_\-\.\/:]+$/', $value)) {
            return $value;
        }

        return '"'.str_replace('"', '\\"', $value).'"';
    }

    // ---- Step 4: migrate + seed + storage link ---------------------------
    public function migrate()
    {
        $this->abortIfLocked();
        $state = $this->readState();
        if (empty($state['db'])) {
            return redirect()->route('install.database');
        }

        $log = [];
        try {
            Artisan::call('key:generate', ['--force' => true]);
            $log[] = 'APP_KEY ساخته شد.';
            Artisan::call('migrate', ['--force' => true, '--seed' => true]);
            $log[] = "مایگریشن + سید اجرا شد.\n".trim(Artisan::output());
        } catch (\Throwable $e) {
            return view('install.migrate', [
                'ok' => false,
                'log' => $log,
                'error' => $e->getMessage(),
            ]);
        }

        // storage:link — on shared hosts symlink creation can fail; then
        // copy the files instead so /storage/slides keeps working.
        $linkOk = false;
        try {
            Artisan::call('storage:link');
            $linkOk = is_link(public_path('storage')) || File::exists(public_path('storage'));
        } catch (\Throwable) {
            $linkOk = false;
        }
        if (! $linkOk) {
            try {
                File::copyDirectory(storage_path('app/public'), public_path('storage'));
                $linkOk = File::exists(public_path('storage/slides'));
                $log[] = $linkOk ? 'symlink نشد؛ فایل‌های storage در public/storage کپی شدند.' : 'symlink و کپی هر دو انجام نشدند.';
            } catch (\Throwable $e) {
                $log[] = 'storage:link انجام نشد: '.$e->getMessage();
            }
        } else {
            $log[] = 'storage:link ساخته شد.';
        }

        $state['migrated'] = true;
        $this->writeState($state);

        return view('install.migrate', ['ok' => true, 'log' => $log, 'error' => null]);
    }

    // ---- Step 5: admin ----------------------------------------------------
    public function adminForm()
    {
        $this->abortIfLocked();
        $state = $this->readState();
        if (empty($state['migrated'])) {
            return redirect()->route('install.setup');
        }

        return view('install.admin', []);
    }

    public function adminSave(Request $request)
    {
        $this->abortIfLocked();

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:3', 'max:191'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.confirmed' => 'تکرار رمز عبور با رمز عبور مطابقت ندارد.',
        ]);

        if ($validator->fails()) {
            return view('install.admin', ['errors' => $validator->errors()]);
        }

        if (Admin::where('email', $request->input('email'))->exists()) {
            return view('install.admin', [
                'duplicateError' => 'با این ایمیل قبلاً یک مدیر ثبت شده است.',
            ]);
        }

        Admin::create([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        File::put($this->lockPath(), 'installed at '.now()->toDateTimeString()."\n");
        File::delete($this->statePath());

        return redirect()->route('install.done');
    }

    // ---- Step 6: done -------------------------------------------------------
    public function done()
    {
        // Reachable right after the lock is written; without a lock (or
        // state) there is nothing to show — send the user to step 1.
        if (! $this->isLocked()) {
            return redirect()->route('install.requirements');
        }

        return view('install.done', []);
    }
}
