<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

// Web installer (/install) — no-SSH cPanel install wizard.
// Only the safe, side-effect-free paths are covered here: the lock
// behavior and the requirements/database pages. The full flow (write
// .env → migrate --seed → create admin) is verified by the no-SSH
// install simulation, not by the suite — it rewrites the app's own
// .env and database.
class InstallWizardTest extends TestCase
{
    private ?string $lockBackup = null;

    protected function setUp(): void
    {
        parent::setUp();
        $lock = storage_path('install.lock');
        if (File::exists($lock)) {
            $this->lockBackup = File::get($lock);
            File::delete($lock);
        }
        File::delete(storage_path('install-state.json'));
    }

    protected function tearDown(): void
    {
        File::delete(storage_path('install-state.json'));
        $lock = storage_path('install.lock');
        if ($this->lockBackup !== null) {
            File::put($lock, $this->lockBackup);
        } else {
            File::delete($lock);
        }
        parent::tearDown();
    }

    public function test_requirements_page_loads_when_unlocked(): void
    {
        $this->get('/install/requirements')->assertStatus(200);
    }

    public function test_database_page_loads_when_unlocked(): void
    {
        $this->get('/install/database')
            ->assertStatus(200)
            ->assertSee('دیتابیس');
    }

    public function test_done_redirects_to_requirements_when_unlocked(): void
    {
        $this->get('/install/done')->assertRedirect(route('install.requirements'));
    }

    public function test_installer_is_locked_once_install_lock_exists(): void
    {
        File::put(storage_path('install.lock'), "test\n");

        $this->get('/install/requirements')->assertStatus(404);
        $this->get('/install/database')->assertStatus(404);
        $this->get('/install')->assertStatus(404);
    }

    public function test_database_save_rejects_unreachable_database(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class)
            ->post('/install/database', [
                'db_host' => '127.0.0.1',
                'db_port' => 3306,
                'db_database' => 'simpart_does_not_exist_xyz',
                'db_username' => 'nope',
                'db_password' => 'nope',
            ])
            ->assertStatus(200)
            ->assertSee('اتصال به دیتابیس انجام نشد');

        $this->assertFalse(File::exists(storage_path('install-state.json')));
    }
}
