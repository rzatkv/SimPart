# SimPart Backend — cPanel Install Guide

Laravel 13 + PHP 8.3 + MariaDB/MySQL, with the Vue frontend served by the
same app (Inertia). User + admin API included. No root, no Docker, no
Redis, no queue workers, **no cron job** needed.

## 0. Requirements

- cPanel shared hosting with **PHP 8.2 or newer** (8.3 recommended).
- A MySQL/MariaDB database.
- PHP extensions: `mbstring`, `openssl`, `pdo_mysql`, `intl`, `tokenizer`,
  `xml`, `ctype`, `json`, `bcmath`, `fileinfo` (all standard on cPanel;
  enable any missing one in **Select PHP Version → Extensions**).

## 1. Recommended: browser-only install (no SSH)

This is the main install path — no Terminal/SSH and no composer/npm on
the host are needed.

1. **Build the install package** (on your own machine, once):
   ```bash
   npm run build          # builds the Vue frontend into public/build
   node scripts/build-install-zip.mjs
   ```
   This produces `~/workspace/simpart-install/simpart-<version>.zip`
   containing the Laravel app **including `vendor/` and the built
   frontend (`public/build`, `public/slides`, icons, `sw.js`)**, plus
   `.env.example` and the web installer. A real `.env` is never included.
2. **Upload + extract:** cPanel → **File Manager → Upload** the ZIP into
   your account (e.g. `~/simpart`), then **Extract**.
3. **Create the database first:** cPanel → **MySQL® Databases** — create
   the database + user and grant ALL PRIVILEGES (see section 4 below).
4. **Point the domain at `public/`:** cPanel → **Domains**, set the
   Document Root to the app's `public/` directory, e.g.
   `/home/<user>/simpart/public`. The shipped `public/.htaccess` handles
   URL rewriting and the `Authorization` header for Sanctum tokens.
5. **Open the installer:** visit `https://your-domain.com/install`.
   The wizard walks through:
   - **1. Requirements** — PHP version, extensions, writable folders,
     `.env.example` present, slide media present.
   - **2. Database** — host/port/database/username/password; the
     connection is tested live before anything is saved.
   - **3. Setup** — writes `.env` from `.env.example` (backing up an
     existing `.env` to `.env.backup`), sets `APP_URL` from the request.
   - **4. Migrate** — generates `APP_KEY`, runs `migrate --seed`,
     creates the `public/storage` link (with a copy fallback).
   - **5. Admin** — creates the first admin account (role `admin`).
   - **6. Done** — writes `storage/install.lock`; `/install` is then
     locked (returns 404) and the store + admin panel are live.
6. **Log in:** open the site, or `/admin` for the admin panel.

### Alternative: SSH install

If you have Terminal/SSH access, `install.sh` does the same steps from
the command line (it also writes `storage/install.lock` at the end):

```bash
bash install.sh
```

It copies `.env.example` → `.env` (never overwrites an existing `.env` —
edit it with your database credentials first, then re-run), generates
`APP_KEY`, checks MySQL connectivity, runs `migrate --seed` and
`storage:link`, and makes `storage/` + `bootstrap/cache/` writable.
If `vendor/` is missing and composer is available, it runs
`composer install --no-dev` for you.

## 2. Upload the files (manual alternative)

Upload the whole `simpart-backend` folder to your hosting account, e.g.
`~/simpart-backend` (outside `public_html` is best; only `public/` is
web-facing). Two ways:

- **File Manager → Upload** a ZIP of the project (including `vendor/`),
  then Extract.
- Or **SSH/git**: clone the repo, then run `composer install --no-dev`
  in the app root. If `vendor/` is missing, `install.sh` runs composer
  for you when composer is available.

## 3. Point the domain at `public/`

In cPanel → **Domains** (or **Addon Domains**), set the domain's
**Document Root** to the app's `public/` directory, e.g.
`/home/<user>/simpart-backend/public`.

The Laravel `public/.htaccess` (shipped with the project — verified
present) handles URL rewriting and the `Authorization` header for
Sanctum tokens. Do not delete it.

## 4. Create the MySQL database + user

cPanel → **MySQL® Databases**:

1. **Create New Database**, e.g. `user_simpart`.
2. **MySQL Users → Add New User** (pick a strong password, store it
   somewhere safe — it goes in `.env` only).
3. **Add User To Database** → select the user + database → check
   **ALL PRIVILEGES** → Make Changes.

## 5. Edit `.env` (SSH path only — the web wizard in section 1 does this for you)

In cPanel → **Terminal** (or SSH), from the app root:

```bash
cp .env.example .env
nano .env   # or edit via File Manager
```

Set at minimum:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=user_simpart
DB_USERNAME=user_simpart
DB_PASSWORD=your-strong-password-here
```

Never put real passwords or keys anywhere else (never in git, never in
`INSTALL.md`, never in chat). `.env.example` contains placeholders only.

## 6. Run the installer (SSH path only — the web wizard in section 1 does this for you)

```bash
cd ~/simpart-backend
bash install.sh
```

The installer checks PHP/extensions, checks MySQL connectivity with
your `.env` credentials, copies `.env.example → .env` if missing
(**never overwrites** an existing `.env`), generates `APP_KEY` if
empty, runs `migrate --force --seed`, creates the `public/storage`
symlink, and makes `storage/` + `bootstrap/cache/` writable.

First run with a fresh `.env`: the script stops after creating `.env`
so you can fill in the database credentials, then run it again.

### Manual equivalent (if you prefer)

```bash
php artisan key:generate            # only if APP_KEY is empty
php artisan migrate --force --seed  # creates tables + seeds catalog/content/tickets
php artisan storage:link            # serves slide media under /storage/...
chmod -R 775 storage bootstrap/cache
```

## 7. Slide media (hero slider)

Slide media are **files, never base64**. Place them under:

```
storage/app/public/slides/
```

The video slide is first (sort order 0) and expects
`slides/promo.mp4` + poster `slides/poster.jpg` (paths are seeded;
the files themselves are **not** shipped — upload your real video and
poster). Photo slides have no media files yet; add the files and
update the `slides` table rows (`media_path`) when ready. Served as
`/storage/slides/<file>` via the `public/storage` symlink.

## 8. Ticket attachments (private)

Ticket files are stored on the **private** disk:

```
storage/app/private/tickets/
```

They are **not** web-accessible. Users download them only through the
authenticated endpoint
`GET /api/v1/tickets/{id}/attachments/{message}/download`
(ownership is checked). Max 10 MB; allowed types:
jpg/jpeg/png/webp/pdf/doc/docx/txt/zip. Executables are blocked.

## 9. Verify it works

```bash
curl https://your-domain.com/api/v1/settings
# {"ok":true,"data":{"shipping_fee":39000,"free_shipping_min":1000000,"currency":"تومان","site_name":"سیم‌پارت","support_mobile":null}}

curl https://your-domain.com/api/v1/blog
curl https://your-domain.com/api/v1/detector/rand-types
```

Also `php artisan route:list --path=api` should show the `api/v1/*`
routes (blog, pricing, detector, settings, tickets).

## 10. What you do NOT need

- **No cron job.** Nothing in this backend runs on a schedule.
- **No queue worker / Redis.** Queues run in `sync` mode.
- **No Node/Vite build on the server.** The frontend is a separate
  static Vue app; this repo serves the API only.

## Troubleshooting

| Symptom | Fix |
|---|---|
| `500` on every API call | Read `storage/logs/laravel.log` (last lines first). |
| `SQLSTATE[HY000] [2002]` / access denied | Wrong `DB_*` in `.env`; re-check step 3–4. |
| `No application encryption key` | `php artisan key:generate` (or re-run `install.sh`). |
| `404` on `/storage/slides/...` | Run `php artisan storage:link`; check the file exists under `storage/app/public/slides/`. |
| `403` / blank page, no log | Wrong document root (must be `public/`), or `public/.htaccess` missing. |
| `419` / `401` on ticket endpoints | Tickets need a Sanctum token (`Authorization: Bearer <token>`). |
| Installer: `Missing PHP extensions` | Enable them in cPanel → Select PHP Version → Extensions; make sure the domain uses PHP 8.2+ (MultiPHP Manager). |
| Installer: `migrate --seed` fails | Usually a DB permission problem, or a seeder class missing — run `php artisan migrate --force` then `php artisan db:seed --class=ContentSeeder` to isolate it. |

## Updating later

```bash
cd ~/simpart-backend
git pull            # or re-upload changed files
php artisan migrate --force
php artisan config:clear
```

Migrations are additive; re-running `install.sh` is safe (it never
overwrites `.env`).
