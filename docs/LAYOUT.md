# SimPart Backend — Repo Layout & Push Plan

- **Status:** PUSHED 2026-12-06 to branch `backend/laravel-scaffold` (see "Push executed" below) — `main` + `gh-pages` untouched; merge to `main` is Step 6 (needs the Step 5 frontend cutover + Reza's explicit go-ahead). A frontend agent is pushing to `main` right now; nothing in this plan runs until the parent says so.

## Push executed (2026-12-06 ~09:0x Tehran)

- **User go-ahead:** Reza 2026-12-06 08:34 Tehran («آره پوش بده» + «هر چی کارت تایید لازمه بفرست»).
- **Branch:** `backend/laravel-scaffold` (new branch, created by the push) — **NOT `main`**. `main` (HEAD 1d042a34) + `gh-pages` untouched; the live demo was verified still serving post-push (index 200, bundle index-CVHI18CP.js 200, manifest 200, admin login #/admin/login lands on the dashboard, zero errors).
- **Commit:** `a585bd53fd1de29d0538fba00b1b1168029440f6` — "feat: Laravel backend (user-side + admin API, MySQL) — 213 tests / 1129 assertions green". 263 files, 1,156,658 bytes, single push (one approval card, approved promptly). SHA-verified 8/8 on the branch (composer.json, routes/api.php, docs/LAYOUT.md, app/Services/OrderPricing.php, tests/Feature/Admin/AdminAuthTest.php, .env.example, config/simpart.php, admins-table migration).
- **Pre-push test re-run (fresh PHP 8.3.6 + MariaDB 10.11.14 install on this VM — the old stack was gone after a VM replacement):** `php artisan test` = **213 passed / 1129 assertions, 0 failed, 70.94s** (Laravel 13.45.0).
- **Excluded from the push (deliberately):** `.env` (real secrets), `vendor/`, `AGENTS.md` + `CLAUDE.md` (their whole content is the laravel-boost install instruction — never install it), `database/database.sqlite` (leftover SQLite file; MySQL-only rule), `public/favicon.ico` (empty default), compiled Blade views, test-run PNG artifact, `laravel.log`, bootstrap cache files, `.phpunit.result.cache`. `.env.example` verified placeholders-only (APP_KEY/DB_PASSWORD empty, MAIL_PASSWORD="null") and IS pushed.
- **BE-AUTH decision (user, 2026-12-06 08:34 «تایید میکنم»):** the inactive-admin hardening is KEPT — live tokens of a deactivated admin → 403. Nothing reverted.
- **Step 5 push (2026-12-06 ~11:0x Tehran):** commit `d00bfb24cd3bb982e6eda15f30447d75e580fe61` — "Step 5: Vue frontend cutover into Laravel (Breeze Vue + Inertia, VITE_USE_API flag) + no-SSH web installer". 361 files, 2,368,768 bytes (one approval card, approved promptly). SHA-verified 5/5 on the branch (resources/js/App.vue, app/Http/Middleware/EnsureInstallKey.php, docs/LAYOUT.md, vite.config.js, scripts/build-install-zip.mjs). Suite 218 passed / 1140 assertions; flag-off build app-GW2fqC1r.js 719,164 bytes; probe A 47/47; probe B 36/36; no-SSH simulation 14/14. `main` + `gh-pages` untouched; demo re-verified post-push (index 200, bundle index-CVHI18CP.js 200). Not pushed: 9 binaries (5 PWA icon PNGs + 4 slide files — browser path), `resources/views/welcome.blade.php` stays on the branch as an unreferenced orphan (push-files cannot delete).
- **Sessions push (2026-12-06 ~12:0x Tehran):** Telegram-style active sessions (user order 09:43) — `active_sessions` table (token HASH only), user endpoints GET/DELETE /auth/sessions + POST /auth/sessions/terminate-others, admin endpoints GET/DELETE /admin/sessions + POST /admin/sessions/terminate-user/{userId} (admin role only; mobile accepted as user_id, resolved server-side; terminations audit-logged via `admin.audit`); buyer panel `#/panel/sessions` + admin `#/admin/sessions` in both trees (mock in the static demo, API-backed in Laravel). Suite 242 passed / 1285 assertions (baseline 218/1140 + 24 session tests). Coordinator live verification (API-mode serve, probe-sessions.mjs + probe-sessions2.mjs): 42/46 first run (4 failures were probe bugs) + 13/13 focused re-probe — register → 3 sessions → terminate-one → 401 → terminate-others → 401 → admin terminate → 401; manager/viewer denied + 403; 1919 dark + 360 light, zero errors. Commit SHA in the MEMORY.md «SimPart SESSIONS DONE» line. Honest gaps: location always null (no geo service); admin list shows user sessions only.
- **Still open (Step 6):** merging the branch to `main` restructures the repo root (Laravel `package.json`/`vite.config.js` replace the static demo's). The Step 5 frontend cutover (src/ → resources/js, Breeze/Inertia) is DONE + pushed 2026-12-06 (commit d00bfb24cd, see below) — merge still needs Reza's explicit go-ahead. Do NOT merge until he says go. After the merge: cPanel deploy per Step 6, then API wiring (incl. the `acc`→`accessory` favorites mapping).
- **Repo:** https://github.com/rzatkv/SimPart
- **Current state (verified 2026-12-05):**
  - `main` branch: Vite + Vue 3 **static** source (`package.json` → `vue ^3.5.46`, `vite ^8.4.0`, scripts `dev` / `build` / `preview`; `vite.config.js` sets `base: '/SimPart/'`).
  - `gh-pages` branch: the built demo served at https://rzatkv.github.io/SimPart/ — **must stay live and unbroken**.
  - No Laravel code exists anywhere in the repo yet. No `composer.json`, no `artisan`, no PHP files.
  - The static frontend is a hash-router SPA (`src/router.js`, `#/sim`, `#/cart`, …) with all data in `src/data/*.js` and cart/orders/auth in `localStorage`.

## Recommendation: Laravel at the repo root, frontend kept as the Breeze Vue app

**Put Laravel at the repo root** (`/`) — the standard Laravel layout — and let the Vue frontend become the Breeze/Inertia app inside it. Do **not** use a `backend/` subdirectory.

### Why root beats `backend/`

| Concern | Laravel at root | `backend/` subdirectory |
|---|---|---|
| **cPanel install** | Best. cPanel shared hosting expects **one** app root: point the domain's document root at `public/`, set the PHP version, run `composer install`, done. A `backend/` dir means the docroot points into a subfolder, the frontend build output has to be copied across, and every deploy becomes a two-location dance. | Worse: two roots to keep in sync, easy to break on a shared host with no SSH habits. |
| **Live demo (gh-pages)** | Unaffected. `gh-pages` is a separate branch built from the Vite output; moving the source into Laravel's `resources/js/` does not change what gets built or deployed, as long as the build step still runs `npm run build` and publishes `public/build` output to `gh-pages`. | Same, but the build config has to reach across directories. |
| **Breeze Vue integration** | Native. `laravel/breeze` with the Vue stack scaffolds exactly this: `resources/js/` (Vue pages/components), `resources/views/app.blade.php`, Inertia. The existing `src/` files move to `resources/js/` with small import-path changes. | Breeze assumes root; fighting it in a subdir means custom Vite config, custom Inertia root template, and a non-standard install every future agent has to re-learn. |
| **Single deployable** | One repo, one deploy, one `.env`. API + frontend served from the same Laravel app (`/api/v1/*` + the SPA catch-all). No CORS, no second domain, no cross-app auth headaches. | Two apps to deploy, CORS + Sanctum cross-domain config, two failure points. |
| **Disruption to `main` now** | Higher *once*, during the migration step — but that step is sequenced **after** the frontend agent finishes, and the static files are preserved in git history + in the `gh-pages` branch. | Lower now, higher forever (permanent split-brain layout). |

### What changes in the repo root (migration step, later)

```
SimPart/                      ← repo root = Laravel root
├── app/                      ← Laravel app (Models, Http/Controllers/Api/V1, Services)
├── bootstrap/
├── config/
│   ├── simpart.php           ← ★ THE SimPart config (see below)
│   └── sanctum.php
├── database/
│   ├── migrations/           ← from SCHEMA.md (28 tables)
│   └── seeders/              ← from SEED_DATA.json
├── public/
│   ├── index.php             ← Laravel front controller (cPanel docroot points here)
│   └── storage/ → symlink to storage/app/public (slides media)
├── resources/
│   ├── js/                   ← ★ the current src/ moves here (Vue app, Breeze/Inertia)
│   │   ├── data/             ← store.js / cart.js / auth.js (API-backed versions)
│   │   ├── views/            ← the 14 views, converted to Inertia pages
│   │   ├── components/
│   │   └── router.js         ← REPLACED by Inertia routing (hash router deleted)
│   └── views/app.blade.php   ← Inertia root template
├── routes/
│   ├── api.php               ← /api/v1/* (see API_SPEC.md)
│   └── web.php               ← SPA catch-all + Breeze auth routes
├── storage/app/public/slides/← hero video + photos (files, not base64)
├── tests/                    ← Feature tests for the API (see "Verification" below)
├── .env.example              ← DB_* (MySQL), APP_URL, SANCTUM_STATEFUL_DOMAINS
├── composer.json             ← laravel/framework, laravel/sanctum, laravel/breeze
├── package.json              ← vue, vite, @vitejs/plugin-vue, inertiajs/vue3
├── vite.config.js            ← Laravel Vite plugin + base '/' (see note below)
└── docs/                  ← ★ THESE SPEC DOCS (API_SPEC, SCHEMA, SEED_DATA, LAYOUT — pushed with the backend tree to branch backend/laravel-scaffold)
```

### `config/simpart.php` — the one config file that matters

This is where every SimPart-specific, Reza-changeable value lives so the code never hard-codes it:

```php
return [
    // Registration fields — CONFIGURABLE. Reza supplies rond.ir's exact
    // fields after inspecting its user panel; until then: name/mobile/password.
    'registration_fields' => [
        // ['name' => 'name', 'label' => 'نام و نام خانوادگی', 'type' => 'text', 'rules' => 'required|string|min:3'],
        // ['name' => 'mobile', 'label' => 'شماره موبایل', 'type' => 'tel', 'rules' => 'required|regex:/^09\d{9}$/|unique:users,mobile'],
        // ['name' => 'password', 'label' => 'رمز عبور', 'type' => 'password', 'rules' => 'required|string|min:6|confirmed'],
    ],

    'shipping_fee' => (int) env('SIMPART_SHIPPING_FEE', 39000),       // تومان
    'free_shipping_min' => (int) env('SIMPART_FREE_SHIPPING_MIN', 1000000),
    'currency' => 'تومان',
    'tracking_prefix' => 'SP-',                                        // + 6 digits
    'promo_codes' => [], // seeded from DB; listed here only as documentation
];
```

The DB (`settings` table) is the source of truth at runtime; the config holds defaults + the registration field list.

### Vite `base` note

The current `vite.config.js` sets `base: '/SimPart/'` for the GitHub Pages project site. Under Laravel + Breeze the app is served from the domain root, so `base` becomes `'/'` for production — **but** the `gh-pages` demo build must keep `base: '/SimPart/'`. Solution: read it from an env flag (`VITE_BASE=/SimPart/` when building the demo branch), never two config files.

### What must NOT change

- `gh-pages` keeps serving the built demo at https://rzatkv.github.io/SimPart/ until the Laravel app is deployed on the real domain and Reza confirms the switch. The demo is the thing he shows people; it never goes dark for a backend migration.
- The Vue frontend keeps working as a static demo until the API-backed cutover: the cutover is a **flag**, not a rewrite — `src/data/*` gains an API client behind the same function names, and the static seed data stays as the fallback until the API is live.
- Admin side EXISTS now (ordered 2026-12-05 22:11, built in staging, pushed 2026-12-06 to branch `backend/laravel-scaffold` — see "Push executed" below). No payment gateway, no Docker/Redis/queue workers — the cPanel constraints from the task stand.
- Stack rule: **VueJS only** for SimPart (never React). AutoDS/LMP stay React-only.

---

## Push plan (parent executes later — NOT now)

**Precondition:** the frontend agent's current push to `main` is finished and the parent has verified `main` + `gh-pages` are green. Do not start Step 1 while that push is in flight.

### Step 0 — Freeze + snapshot (no code)

1. Record current `main` HEAD SHA and `gh-pages` HEAD SHA.
2. Confirm https://rzatkv.github.io/SimPart/ loads with zero console errors (quick live check).
3. Create the spec-docs branch (see Step 1) — this is the only step that may run while the frontend agent is still working, because it touches only a new directory.

### Step 1 — Push the spec docs (safe, no disruption)

SUPERSEDED 2026-12-06: the docs were pushed together with the full backend tree to branch `backend/laravel-scaffold` (see "Push executed" below) — no separate docs-only branch/PR was made.

1. Create branch `docs/simpart-backend-spec` from current `main`.
2. Add `simpart-backend/docs/` (these four files: `API_SPEC.md`, `SCHEMA.md`, `SEED_DATA.json`, `LAYOUT.md`).
   - The docs already live at `~/workspace/simpart-backend/docs/` on this VM; copy them into the repo checkout at `simpart-backend/docs/`.
3. Commit: `docs: SimPart user-side backend spec (API v1, MySQL schema, seed data, layout)`.
4. Push the branch, open a PR to `main`, merge.
5. **Verify:** `main` still builds (`npm run build` passes) and the `gh-pages` demo is untouched (no deploy triggered by a docs-only change).

### Step 2 — Scaffold Laravel at the root (on a branch, demo untouched)

1. Create branch `backend/laravel-scaffold` from `main`.
2. `composer create-project laravel/laravel` into a temp dir, then move its contents to the repo root **without** deleting `src/`, `public/index.html`, `vite.config.js`, `package.json` yet.
3. Install: `laravel/sanctum`, `laravel/breeze` (Vue stack — **do not** accept the React stack).
4. Add `config/simpart.php` (registration fields placeholder + shipping constants).
5. Commit: `chore: Laravel scaffold at repo root (Breeze Vue, Sanctum)`.
6. **Verify:** `php artisan --version` runs; `composer install` is clean; **no** change to `gh-pages` and the static demo still builds from `src/`.

### Step 3 — Migrations + seeders (still on the branch)

1. Write migrations from `SCHEMA.md` (28 tables) and seeders from `SEED_DATA.json`.
2. Run `php artisan migrate:fresh --seed` against a **local MySQL** (never SQLite — MySQL-only rule; a local MySQL via the VM or a throwaway cPanel subdomain DB).
3. **Verify:** all 28 tables exist; row counts match the seed check (40 SIMs, 7 operators / 34 prefixes, 8 phones, 12 accessories, 6 sellers, 6 packs, 6 blog posts, 8 landlines, 8 domains, 10 provinces / 41 cities, 5 delivery slots, 2 promo codes); `sims` ids 1–40 preserved.

### Step 4 — API implementation (same branch)

1. Implement the 38 endpoints from `API_SPEC.md` (`routes/api.php`, `Api/V1/*` controllers, Form Requests mirroring the frontend validation messages exactly).
2. Add Feature tests: auth happy/duplicate/wrong-password paths, SIM filters (operator/prefix/digit/round/status/sort), promo + shipping math (re-price from DB, client prices ignored), order creation (SP- code format, unique-number availability flip, guest + logged-in), track-code normalization (`385434` / `SP385434` / `SP-385434` / Persian digits), detector rules (all 6 types + plain case), pricing-estimate fallback chain.
3. **Verify:** full test suite green; every endpoint exercised against a seeded local MySQL; error messages byte-identical to the frontend Persian strings.

### Step 5 — Frontend cutover to the API (same branch, behind a flag)

**Status: DONE 2026-12-06 (coordinator session 599593c0). Approved by Reza
2026-12-06 09:11. Pushed to `backend/laravel-scaffold` (see "Push executed"
below).**

1. Move `src/` → `resources/js/` (Breeze/Inertia structure); replace the hash router with Inertia pages; add an API client in `resources/js/data/` behind the existing function names. — DONE (copied, not moved; `~/workspace/simpart/` untouched).
2. Feature-flag `VITE_USE_API`: `false` = current static data (demo keeps working), `true` = API-backed. — DONE.
3. Build with the flag **off** and deploy to `gh-pages` first — the demo must be pixel-identical before the flag ever flips. — OVERRIDDEN by the parent for this run: **no gh-pages deploy in Step 5**; the live check ran locally against `php artisan serve` (desktop 1919 + phone 360, dark + light) instead. gh-pages deploy is the parent's later decision.
4. **Verify:** `gh-pages` demo live-check passes at desktop + phone, dark + light (same checklist as the 2026-12-05 rond/cart live check: slider video playing + swipe, cart flow to an SP- code, auth, all routes, zero errors, no overflow). — VERIFIED LOCALLY instead: probe A (flag off) **47/47 PASS**, probe B (flag on) **36/36 PASS** (register→panel, cart→SP-۸۶۴۸۰۹ via API, sold SIM leaves the public catalog, admin login all 4 roles, PWA); media served as files from `storage/app/public/slides/` (never base64).

**No-SSH cPanel install (Reza, 2026-12-06 09:12 — built in this step):**
- `scripts/build-install-zip.mjs` builds `simpart-<version>.zip` (30.6 MB,
  9,727 files): Laravel app + `vendor/` + built frontend (`public/build`,
  `public/slides`, icons, `sw.js`) + `docs/` (SEED_DATA.json is runtime
  data — seeders and the catalog API read it) + `.env.example`. Never a
  real `.env`.
- Web installer wizard `/install` (locked by `storage/install.lock` when
  done): requirements → database (live PDO test) → setup (writes `.env`,
  backs up an existing one) → migrate (`key:generate --force`,
  `migrate --seed`, `storage:link` with copy fallback) → admin → done.
- `app/Http/Middleware/EnsureInstallKey.php` (prepended to the web group):
  the wizard must serve its first page before any `.env` exists, but
  EncryptCookies throws without APP_KEY — the middleware generates a
  fresh random key into `.env` on first hit (per-install, never shipped);
  the migrate step re-generates it anyway.
- `install.sh` stays as the SSH-only option (now also writes the lock).
- **Simulation (fresh extract, no composer/npm, PHP server): PASSED
  14/14** — wizard end-to-end, lock 404 afterwards, app boots, API 200,
  40 SIMs + 5 admins in the DB. Two real defects found + fixed by the
  simulation: (1) missing APP_KEY 500 on first hit, (2) `docs/` missing
  from the package broke the seeders.

**Known Step 5 gaps (honest):** province/city are validated client-side
but NOT sent on API register (API takes numeric `province_id`/`city_id`;
`/checkout/meta` returns names only — Step 6); API-mode password reset
returns an honest error (no forgot-password endpoint in API v1); admin
DATA stays on the local demo layer in Step 5 (only admin auth is
API-backed); BLOG_POSTS/SELLERS/SERVICES/SLIDES stay static (Step 6);
the 9 binary files (4 slides + 5 icons) need the browser path to push
(push-files is text-only).

**Pending after Step 5 (Reza, 2026-12-06 09:43):** Telegram-style active
sessions in ALL THREE projects (LMP, AutoDS, SimPart) — admin-side
(all users' sessions, terminate any) + user-side (own sessions,
terminate one / all others), current session marked «این دستگاه».
SimPart starts right after the Step 5 cutover completes — do NOT collide
with the cutover; separate work after this push.

### Step 6 — Merge + cPanel deploy (only when Reza says go)

1. PR `backend/laravel-scaffold` → `main`; merge after the Step 5 live check.
2. On cPanel: create MySQL DB + user, upload `main`, point the domain docroot at `public/`, set PHP version, `composer install --no-dev`, `php artisan migrate --seed`, `php artisan storage:link`, `npm run build`.
3. Flip `VITE_USE_API=true`, rebuild, re-verify the live domain end-to-end (place a real test order, track its SP- code).
4. Only after the real domain is verified: retire the `gh-pages` demo or keep it as the public showcase — Reza decides; do not delete it unasked.

### Rollback at any step

- Steps 1–5 touch only branches; `main` + `gh-pages` stay deployable — abort by deleting the branch.
- Step 6 rollback: re-point the domain docroot back to the static host / re-deploy `gh-pages` content; the demo URL never depended on Laravel, so it stays up throughout.

---

## Checklist for the parent (before executing)

- [ ] Frontend agent's `main` push finished + verified (HEAD SHA recorded).
- [ ] https://rzatkv.github.io/SimPart/ live-check green.
- [ ] PHP installed on this VM (parallel task) — needed from Step 2 onward.
- [ ] Local MySQL available for Step 3 verification (MySQL-only rule — no SQLite shortcut).
- [ ] rond.ir registration fields still pending — Step 2 scaffolds the config placeholder; the real fields land later as a config-only change.
