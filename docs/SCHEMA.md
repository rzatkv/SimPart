# SimPart Backend — MySQL Schema

- **Status:** SPEC ONLY — no migrations written yet.
- **CORRECTION (user, 2026-12-05 19:43 — buyer-only panel):** REMOVED: `ads`, `sellers`, `seller_numbers` tables. ADDED: `addresses`, `favorites`, `wallets`, `wallet_transactions` tables. Tickets ADDED 19:45: `ticket_departments`, `tickets`, `ticket_messages` tables (attachments as nullable columns on ticket_messages). Messages tables still open follow-up.
- **Engine:** InnoDB everywhere. **Charset/collation:** `utf8mb4` / `utf8mb4_unicode_ci` on every table and text column (Persian text, emoji-safe).
- **MySQL only.** No SQLite/Postgres-isms: no `jsonb`, no `gen_random_uuid()`, no partial indexes, no `RETURNING`. JSON columns use MySQL `JSON`. Enums use MySQL `ENUM` only where the value set is closed and frontend-driven (see per-table notes); otherwise `VARCHAR` + application validation.
- **Money:** all prices are `BIGINT UNSIGNED` integer تومان (never `DECIMAL`/`FLOAT` — no fractional تومان exists in this system).
- **Timestamps:** Laravel standard `created_at` / `updated_at` (`TIMESTAMP NULL`). `deleted_at` only where soft-deletes are noted.
- **Conventions:** `id` is `BIGINT UNSIGNED AUTO_INCREMENT` unless noted (phones/accessories/landlines/domains/packs/sellers use the frontend's **string** ids — `VARCHAR(32)` — so existing cart keys like `phone-a55` and `sim-13` keep working). Foreign keys use `ON DELETE RESTRICT` by default (catalog rows referenced by orders must not vanish); `CASCADE` only where noted.
- **Seed source:** `SEED_DATA.json` (verbatim extraction from `src/data/store.js` + `src/data/cart.js`).

---

## 1. `users`

Registered users. Registration fields are **configurable** — see `config/simpart.php` `registration_fields` (follow-up: rond.ir's exact fields). Until Reza supplies them, only the three frontend fields exist (`name`, `mobile`, `password`).

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `name` | VARCHAR(191) | NO | — | نام و نام خانوادگی (min 3 chars, trimmed) |
| `mobile` | VARCHAR(11) | NO | — | Unique. Plain 11-digit `09…` (normalized on input) |
| `password` | VARCHAR(255) | NO | — | bcrypt hash (Laravel `Hash::make`). **Never** plain text — the frontend demo stores passwords plainly in localStorage; the backend must not copy that |
| `email` | VARCHAR(191) | YES | NULL | **Reserved for the rond.ir follow-up** — do NOT require it in v1; add validation only when the config lists it |
| `national_code` | VARCHAR(10) | YES | NULL | Reserved for the rond.ir follow-up |
| `created_at` | TIMESTAMP | YES | NULL | |
| `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (mobile)`, `INDEX (created_at)`.

> Extra registration fields from rond.ir go here as **nullable** columns + entries in `config/simpart.php`; the register endpoint validates exactly the configured set.

## 2. `operators`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `key` | VARCHAR(32) | NO | — | `mci`, `irancell`, `rightel`, `shatel`, `samantel`, `aptel`, `azintel` |
| `name` | VARCHAR(191) | NO | — | e.g. `همراه اول` |
| `color` | VARCHAR(7) | NO | `'#0ea5e9'` | Hex brand color for UI chips |
| `tagline` | VARCHAR(255) | YES | NULL | e.g. `سیم‌کارت‌های دائمی و اعتباری همراه اول` |
| `sort_order` | TINYINT UNSIGNED | NO | 0 | Display order (seed order) |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (key)`.

## 3. `prefixes`

One row per operator prefix (34 rows seeded). Kept as a table (not a JSON column) so the pricing guide and SIM filters can join on it.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `operator_id` | BIGINT UNSIGNED | NO | — | FK → `operators.id` |
| `prefix` | VARCHAR(4) | NO | — | e.g. `0912` |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (operator_id, prefix)`, `INDEX (prefix)`.

## 4. `categories`

Shop category chips (`CATEGORIES` in `store.js`). Note: most categories are *virtual* filters (operator key, `round`, `credit`, `permanent`), not a product grouping — this table only stores their labels/order for `GET /categories`.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `key` | VARCHAR(32) | NO | — | `all`, `mci`, …, `round`, `credit`, `permanent`, `phones`, `accessories` |
| `label` | VARCHAR(191) | NO | — | e.g. `سیم‌کارت رند` |
| `sort_order` | TINYINT UNSIGNED | NO | 0 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (key)`.

## 5. `sims`

The 40 SIM products (`PRODUCTS`). `number` keeps display spacing; `number_digits` is the normalized searchable form.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK; seed ids 1–40 preserved |
| `operator_id` | BIGINT UNSIGNED | NO | — | FK → `operators.id` |
| `number` | VARCHAR(20) | NO | — | Display form, e.g. `0912 018 1894` |
| `number_digits` | VARCHAR(11) | NO | — | Digits only, e.g. `09120181894` |
| `type` | ENUM('permanent','credit') | NO | — | دائمی / اعتباری |
| `price` | BIGINT UNSIGNED | NO | — | **Final** price in تومان (after discount) |
| `discount_pct` | TINYINT UNSIGNED | NO | 0 | 0 = no discount; original = `round(price / (1 − pct/100))` |
| `is_top` | TINYINT(1) | NO | 0 | `top: true` — homepage top row |
| `is_best` | TINYINT(1) | NO | 0 | `best: true` — homepage bestselling row |
| `is_round` | TINYINT(1) | NO | 0 | `round: true` |
| `status` | VARCHAR(32) | YES | NULL | `صفر` / `کارکرده` / `در حد صفر`. NULL for seed ids 1–12 (frontend shows `—`) |
| `condition` | VARCHAR(32) | NO | 'نقد' | `نقد` / `نقد و اقساط` |
| `is_available` | TINYINT(1) | NO | 1 | Set to 0 when the SIM is sold (order placed) — sold SIMs disappear from listings but stay in the DB |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (number_digits)`, `INDEX (operator_id)`, `INDEX (type)`, `INDEX (is_round)`, `INDEX (status)`, `INDEX (price)`, `INDEX (is_available)`, `INDEX (is_top)`, `INDEX (is_best)`.

## 6. `phones`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | VARCHAR(32) | NO | — | PK — **string slug** from the frontend: `a55`, `rn13pro`, `ip13`, `g42`, `a34`, `pocox6`, `ip12`, `s23fe` |
| `brand` | VARCHAR(191) | NO | — | e.g. `سامسونگ` |
| `model` | VARCHAR(191) | NO | — | e.g. `Galaxy A55 5G` |
| `ram` | VARCHAR(64) | YES | NULL | e.g. `۸ گیگابایت` (stored as authored, Persian digits) |
| `storage` | VARCHAR(64) | YES | NULL | e.g. `۲۵۶ گیگابایت` |
| `price` | BIGINT UNSIGNED | NO | — | Final price تومان |
| `discount_pct` | TINYINT UNSIGNED | NO | 0 | |
| `stock` | INT UNSIGNED | NO | 0 | Phones are stock-counted (unlike unique SIMs); seed with a sensible default (e.g. 10) — Reza confirms real stock later |
| `is_available` | TINYINT(1) | NO | 1 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `INDEX (brand)`, `INDEX (price)`, `INDEX (is_available)`.

## 7. `accessory_categories`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `key` | VARCHAR(32) | NO | — | `all`, `case`, `glass`, `charger`, `audio`, `powerbank`, `holder` |
| `label` | VARCHAR(191) | NO | — | e.g. `قاب و کاور` |
| `sort_order` | TINYINT UNSIGNED | NO | 0 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (key)`.

## 8. `accessories`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | VARCHAR(32) | NO | — | PK — string slug: `acc1`…`acc12` |
| `name` | VARCHAR(191) | NO | — | e.g. `قاب محافظ سیلیکونی` |
| `category_id` | BIGINT UNSIGNED | NO | — | FK → `accessory_categories.id` |
| `brand` | VARCHAR(191) | YES | NULL | e.g. `سامسونگ گلکسی A55`, `عمومی`, `انکر` |
| `price` | BIGINT UNSIGNED | NO | — | Final price تومان |
| `discount_pct` | TINYINT UNSIGNED | NO | 0 | |
| `description` | VARCHAR(500) | YES | NULL | `desc` from the frontend |
| `stock` | INT UNSIGNED | NO | 0 | Seed default (e.g. 10) — Reza confirms later |
| `is_available` | TINYINT(1) | NO | 1 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `INDEX (category_id)`, `INDEX (price)`, `INDEX (is_available)`.

## 9. `landlines`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | VARCHAR(32) | NO | — | PK — string slug: `ln1`…`ln8` |
| `number` | VARCHAR(32) | NO | — | Display form, e.g. `021 44 444 400` |
| `city` | VARCHAR(191) | NO | — | e.g. `تهران` |
| `price` | BIGINT UNSIGNED | NO | — | تومان |
| `status` | VARCHAR(32) | NO | — | `صفر` / `کارکرده` / `در حد صفر` |
| `is_available` | TINYINT(1) | NO | 1 | Unique number — set to 0 when sold |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (number)`, `INDEX (city)`, `INDEX (price)`, `INDEX (is_available)`.

## 10. `domains`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | VARCHAR(32) | NO | — | PK — string slug: `dm1`…`dm8` |
| `name` | VARCHAR(191) | NO | — | e.g. `simpart.ir` |
| `price` | BIGINT UNSIGNED | NO | — | تومان |
| `status` | VARCHAR(32) | NO | — | `قابل ثبت` / `در حال فروش` |
| `is_available` | TINYINT(1) | NO | 1 | Unique — set to 0 when sold |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (name)`, `INDEX (status)`, `INDEX (price)`, `INDEX (is_available)`.

## 11. `sim_packs`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | VARCHAR(32) | NO | — | PK — string slug: `pk1`…`pk6` |
| `title` | VARCHAR(255) | NO | — | e.g. `پک سیم‌کارت رند همراه اول 0912` |
| `operator_id` | BIGINT UNSIGNED | NO | — | FK → `operators.id` |
| `price` | BIGINT UNSIGNED | NO | — | Final price تومان |
| `discount_pct` | TINYINT UNSIGNED | NO | 0 | |
| `description` | VARCHAR(500) | YES | NULL | `desc` from the frontend |
| `stock` | INT UNSIGNED | NO | 0 | Seed default (e.g. 5) — Reza confirms later |
| `is_available` | TINYINT(1) | NO | 1 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `INDEX (operator_id)`, `INDEX (price)`, `INDEX (is_available)`.

## 12. `sim_pack_numbers`

The 4 numbers inside each pack (each pack has exactly 4 in the seed).

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `sim_pack_id` | VARCHAR(32) | NO | — | FK → `sim_packs.id` ON DELETE CASCADE |
| `number` | VARCHAR(32) | NO | — | Display form, e.g. `0933 78 71 666` |
| `sort_order` | TINYINT UNSIGNED | NO | 0 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `INDEX (sim_pack_id)`.

## 13. `sellers`

Featured sellers (فروشندگان ویژه).

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | VARCHAR(32) | NO | — | PK — string slug: `s1`…`s6` |
| `name` | VARCHAR(191) | NO | — | e.g. `رامین خیابانی` |
| `city` | VARCHAR(191) | NO | — | e.g. `تهران` |
| `badge` | VARCHAR(191) | YES | NULL | e.g. `بهترین فروشنده`, `بهترین خریدار`, `وام و اقساط` |
| `note` | VARCHAR(500) | YES | NULL | e.g. `خریدار 0912، پرداخت فوری، بدون کسر مالیات` |
| `sort_order` | TINYINT UNSIGNED | NO | 0 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `INDEX (city)`, `INDEX (badge)`.

## 14. `seller_numbers`

The numbers each seller advertises.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `seller_id` | VARCHAR(32) | NO | — | FK → `sellers.id` ON DELETE CASCADE |
| `number` | VARCHAR(32) | NO | — | Display form, e.g. `0912 110 2323` |
| `sort_order` | TINYINT UNSIGNED | NO | 0 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `INDEX (seller_id)`.

## 15. `orders`

One row per placed order. Guest orders have `user_id = NULL` and are found by `code` + mobile only via the public track endpoint.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK (internal; never exposed — the public identifier is `code`) |
| `code` | VARCHAR(10) | NO | — | `SP-` + 6 digits, e.g. `SP-385434`. Unique |
| `user_id` | BIGINT UNSIGNED | YES | NULL | FK → `users.id` ON DELETE SET NULL (order survives account deletion) |
| `status` | VARCHAR(64) | NO | 'ثبت شده' | v1 has only `ثبت شده`; later statuses are added when Reza asks — do NOT invent a status workflow |
| `subtotal` | BIGINT UNSIGNED | NO | — | Σ qty × price (final prices) |
| `items_discount` | BIGINT UNSIGNED | NO | 0 | Σ (original − price) × qty |
| `promo_code` | VARCHAR(32) | YES | NULL | Applied code, e.g. `SIMPART10` |
| `promo_discount` | BIGINT UNSIGNED | NO | 0 | |
| `shipping` | BIGINT UNSIGNED | NO | — | 0 or 39,000 |
| `payable` | BIGINT UNSIGNED | NO | — | subtotal − items_discount − promo_discount + shipping |
| `customer_name` | VARCHAR(191) | NO | — | Snapshot at order time |
| `customer_mobile` | VARCHAR(11) | NO | — | |
| `province` | VARCHAR(191) | NO | — | |
| `city` | VARCHAR(191) | NO | — | |
| `address` | VARCHAR(1000) | NO | — | Full delivery address text |
| `postal_code` | VARCHAR(10) | YES | NULL | Exactly 10 digits when present |
| `delivery_slot` | VARCHAR(191) | NO | — | e.g. `فردا، ساعت ۹ تا ۱۲` |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (code)`, `INDEX (user_id)`, `INDEX (customer_mobile)`, `INDEX (status)`, `INDEX (created_at)`.

## 16. `order_items`

Snapshot lines of an order — prices/titles are frozen here so later catalog edits never rewrite history.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `order_id` | BIGINT UNSIGNED | NO | — | FK → `orders.id` ON DELETE CASCADE |
| `kind` | ENUM('sim','phone','accessory','landline','domain','pack') | NO | — | Matches frontend cart `kind` |
| `item_id` | VARCHAR(32) | NO | — | Catalog id: `13` for a SIM, `a55` for a phone, `acc1`, `ln1`, `dm1`, `pk1` |
| `title` | VARCHAR(255) | NO | — | e.g. `0912 018 1894` / `Galaxy A55 5G` |
| `subtitle` | VARCHAR(255) | YES | NULL | e.g. `همراه اول — دائمی` |
| `qty` | INT UNSIGNED | NO | 1 | > 1 only for `phone` / `accessory` |
| `price` | BIGINT UNSIGNED | NO | — | Final unit price at order time |
| `discount_pct` | TINYINT UNSIGNED | NO | 0 | At order time |
| `line_total` | BIGINT UNSIGNED | NO | — | qty × price |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `INDEX (order_id)`, `INDEX (kind, item_id)`.

## 17. `promo_codes`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `code` | VARCHAR(32) | NO | — | e.g. `SIMPART10` (stored uppercase) |
| `percent` | TINYINT UNSIGNED | NO | — | 10, 5 — whole percent |
| `is_active` | TINYINT(1) | NO | 1 | |
| `starts_at` | TIMESTAMP | YES | NULL | NULL = no start limit |
| `ends_at` | TIMESTAMP | YES | NULL | NULL = no expiry |
| `max_uses` | INT UNSIGNED | YES | NULL | NULL = unlimited |
| `used_count` | INT UNSIGNED | NO | 0 | Incremented on each order that applies the code |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (code)`, `INDEX (is_active)`.

Seed: `SIMPART10` → 10%, `WELCOME5` → 5%, both active, no limits.

## 18. `provinces`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `name` | VARCHAR(191) | NO | — | e.g. `تهران` |
| `sort_order` | TINYINT UNSIGNED | NO | 0 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (name)`.

## 19. `cities`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `province_id` | BIGINT UNSIGNED | NO | — | FK → `provinces.id` ON DELETE CASCADE |
| `name` | VARCHAR(191) | NO | — | e.g. `ری` |
| `sort_order` | TINYINT UNSIGNED | NO | 0 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (province_id, name)`.

Seed: 10 provinces, 41 cities (see `SEED_DATA.json`).

## 20. `delivery_slots`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `label` | VARCHAR(191) | NO | — | e.g. `فردا، ساعت ۹ تا ۱۲` |
| `is_active` | TINYINT(1) | NO | 1 | |
| `sort_order` | TINYINT UNSIGNED | NO | 0 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (label)`.

Seed: 5 slots (`فردا، ساعت ۹ تا ۱۲` / `فردا، ساعت ۱۲ تا ۱۵` / `فردا، ساعت ۱۵ تا ۱۸` / `پس‌فردا، ساعت ۹ تا ۱۲` / `پس‌فردا، ساعت ۱۵ تا ۱۸`).

## 21. `blog_posts`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | VARCHAR(32) | NO | — | PK — string slug from the frontend: `b1`…`b6` (keeps old links working) |
| `slug` | VARCHAR(191) | NO | — | e.g. `buy-round-sim-guide` |
| `title` | VARCHAR(255) | NO | — | |
| `category` | VARCHAR(191) | NO | — | `راهنمای خرید`, `آموزش`, `امنیت`, `گوشی` |
| `date_fa` | VARCHAR(32) | NO | — | Jalali date **as authored**, e.g. `۱۴۰۴/۱۱/۲۸` — stored as a plain string, never converted |
| `excerpt` | VARCHAR(1000) | NO | — | |
| `body` | JSON | NO | — | Array of paragraph strings, in order |
| `is_published` | TINYINT(1) | NO | 1 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (slug)`, `INDEX (category)`, `INDEX (is_published)`.

## 22. `ads`

Post-ad submissions (ثبت آگهی). **Not** published automatically — `review_status` starts `در انتظار بررسی`.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | VARCHAR(32) | NO | — | PK — `AD-` + millisecond timestamp, e.g. `AD-1733412345678` (same generator as the frontend) |
| `user_id` | BIGINT UNSIGNED | YES | NULL | FK → `users.id` ON DELETE SET NULL (guest ads allowed) |
| `number` | VARCHAR(11) | NO | — | Digits only, `09…` |
| `operator_id` | BIGINT UNSIGNED | NO | — | FK → `operators.id` |
| `type` | ENUM('permanent','credit') | NO | — | Stored as enum; API accepts/returns the Persian labels `دائمی` / `اعتباری` |
| `status` | VARCHAR(32) | NO | — | `صفر` / `کارکرده` / `در حد صفر` |
| `price` | BIGINT UNSIGNED | NO | — | تومان, > 0 |
| `condition` | VARCHAR(32) | NO | — | `نقد` / `نقد و اقساط` |
| `seller_name` | VARCHAR(191) | NO | — | |
| `contact_mobile` | VARCHAR(11) | NO | — | |
| `review_status` | VARCHAR(32) | NO | 'در انتظار بررسی' | `در انتظار بررسی` / `تایید شده` / `رد شده` — changed directly in the DB in v1 (no admin side) |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `INDEX (user_id)`, `INDEX (operator_id)`, `INDEX (review_status)`, `INDEX (number)`, `INDEX (created_at)`.

## 23. `slides`

Homepage hero slides. Media are **files** (`storage/app/public/slides/`), not base64 — the frontend's base64 embeds in `src/data/media.js` are a static-demo workaround and must not be copied into the DB.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `badge` | VARCHAR(191) | YES | NULL | e.g. `سیم‌کارت` |
| `title` | VARCHAR(255) | NO | — | Contains `\u00A0` (NBSP) before the final word(s) — keep it, it prevents orphan words |
| `text` | VARCHAR(1000) | YES | NULL | |
| `cta` | VARCHAR(191) | YES | NULL | Button label, e.g. `مشاهده سیم‌کارت‌ها` |
| `category` | VARCHAR(32) | YES | NULL | Target filter: `all`, `round`, `phones` |
| `media_type` | ENUM('video','photo') | NO | 'photo' | |
| `media_path` | VARCHAR(500) | YES | NULL | e.g. `slides/promo.mp4` — served as `/storage/slides/promo.mp4` |
| `poster_path` | VARCHAR(500) | YES | NULL | Video poster, e.g. `slides/poster.jpg` |
| `alt` | VARCHAR(255) | YES | NULL | |
| `sort_order` | TINYINT UNSIGNED | NO | 0 | **Video slide is first** (user rule) |
| `is_active` | TINYINT(1) | NO | 1 | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `INDEX (sort_order)`, `INDEX (is_active)`.

## 24. `settings`

Key/value store for the few values the frontend needs. No admin UI in v1 — values change via seeder or direct DB edit.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `key` | VARCHAR(191) | NO | — | e.g. `shipping_fee` |
| `value` | VARCHAR(1000) | YES | NULL | Stored as string; cast by the app (`shipping_fee` → int) |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (key)`.

Seed keys: `shipping_fee` = `39000`, `free_shipping_min` = `1000000`, `currency` = `تومان`, `site_name` = `سیم‌پارت`, `sim_stats_available` = `12840`, `sim_stats_advertised` = `96400`.

## 25. `personal_access_tokens`

Standard Laravel Sanctum table — **do not customize**. (`id`, `tokenable_type`, `tokenable_id`, `name`, `token` (hashed, unique), `abilities` (TEXT, nullable), `last_used_at`, `expires_at`, `created_at`, `updated_at`.) Tokens are the only auth mechanism; no sessions, no Passport, no JWT package.

## 26. `saved_items` — reserved for later (no v1 endpoint)

Save-for-later (`انتقال به خرید بعدی`) stays in localStorage in v1. The table exists so the user-panel build does not need a migration later.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | NO | — | PK |
| `user_id` | BIGINT UNSIGNED | NO | — | FK → `users.id` ON DELETE CASCADE |
| `kind` | ENUM('sim','phone','accessory','landline','domain','pack') | NO | — | |
| `item_id` | VARCHAR(32) | NO | — | |
| `created_at` / `updated_at` | TIMESTAMP | YES | NULL | |

Indexes: `UNIQUE (user_id, kind, item_id)`, `INDEX (user_id)`.

## 27. `pricing_factors` and `rand_types` — reference tables

Both are small, static, frontend-authored lists. They live in tables (not hard-coded) so Reza can edit wording without a deploy.

**`pricing_factors`:** `id`, `title` VARCHAR(191), `text` VARCHAR(1000), `sort_order`, timestamps. Seed: 6 rows from `PRICING_FACTORS`.

**`rand_types`:** `id`, `key` VARCHAR(32) UNIQUE (`repeat`, `sequence`, `mirror`, `thousand`, `date`, `special`), `label` VARCHAR(191), `description` VARCHAR(500), `example` VARCHAR(32), `sort_order`, timestamps. Seed: 6 rows from `RAND_TYPES`.

## Table count

**28 tables**: `users`, `operators`, `prefixes`, `categories`, `sims`, `phones`, `accessory_categories`, `accessories`, `landlines`, `domains`, `sim_packs`, `sim_pack_numbers`, `sellers`, `seller_numbers`, `orders`, `order_items`, `promo_codes`, `provinces`, `cities`, `delivery_slots`, `blog_posts`, `ads`, `slides`, `settings`, `personal_access_tokens`, `saved_items`, `pricing_factors`, `rand_types`.

## Seeding order (FK-safe)

1. `settings`, `pricing_factors`, `rand_types` (no dependencies)
2. `operators` → `prefixes`
3. `categories`, `accessory_categories`, `provinces` → `cities`, `delivery_slots`
4. `sims`, `phones`, `accessories`, `landlines`, `domains`, `sim_packs` → `sim_pack_numbers`, `sellers` → `seller_numbers`
5. `blog_posts`, `slides`, `promo_codes`
6. `users` (none seeded — never seed real users), then `orders`/`order_items`/`ads`/`saved_items` (none seeded — transactional data only)

All seed rows come from `SEED_DATA.json`. Seed ids for `sims` (1–40) must be preserved exactly — the frontend cart keys (`sim-13`) and the pricing-guide fallback logic depend on stable ids.
