# SimPart Backend — API Specification (v1)

- **Status:** SPEC ONLY — no Laravel code written yet. This document is the contract the backend build must implement.
- **CORRECTION (user, 2026-12-05 19:43 — buyer-only panel):** SimPart does NOT take ads/listings. REMOVED from this spec: post-ad (ثبت آگهی) endpoints and sellers/seller_numbers. ADDED: user addresses (CRUD), favorites, demo wallet (no real payment). Tickets ADDED 19:45 (support tickets: create/list/view/reply, statuses, departments, 10MB attachments). Messages (user inbox/notifications) still open follow-up. The panel is buyer-only: orders with SP- tracking, addresses, favorites, wallet, profile, tickets, messages.
- **Base URL (production, cPanel):** `https://<domain>/api/v1` (same Laravel app that serves the Breeze Vue frontend; see `LAYOUT.md`).
- **Versioning:** URL version prefix `/api/v1`. Breaking changes go to `/api/v2`; v1 is never silently changed.
- **Auth:** Laravel Sanctum, token via `Authorization: Bearer <token>` header. Public endpoints need no token. Guest checkout is allowed (orders may be placed without login); logged-in users get their orders linked to their account.
- **Language:** All user-facing strings (messages, validation errors, enum labels) are **Persian**. Field names, enum *values* and URLs are English/ASCII.
- **Numbers:** All prices are integer **تومان**. Phone numbers are stored as plain 11-digit strings starting with `09` (no spaces/dashes; Persian/Arabic digits are normalized to English digits on input, exactly like the frontend `toEnDigits`).
- **Pagination:** `?page=` + `?per_page=` (default 15, max 50). List responses use the standard Laravel paginator shape (`data`, `links`, `meta`).
- **IDs:** Auto-increment integers for catalog rows; order tracking codes are `SP-` + 6 digits (see `POST /orders`).

## Conventions

### Success envelope

```json
{ "ok": true, "data": { ... } }
```

List endpoints wrap the paginator inside `data` (Laravel `paginate()` output). Single-resource endpoints return the resource object directly in `data`.

### Error envelope

```json
{
  "ok": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.",
    "fields": { "mobile": ["شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد."] }
  }
}
```

### Error codes

| HTTP | code | Meaning |
|------|------|---------|
| 400 | `VALIDATION_ERROR` | Field validation failed (see `error.fields`). |
| 401 | `UNAUTHENTICATED` | Missing/invalid/expired Sanctum token. |
| 403 | `FORBIDDEN` | Authenticated but not allowed (e.g. another user's order). |
| 404 | `NOT_FOUND` | Resource does not exist (unknown slug, id, or tracking code). |
| 404 | `ORDER_NOT_FOUND` | Tracking code not found (same as NOT_FOUND but explicit for the track endpoint). |
| 404 | `PROMO_NOT_FOUND` | Promo code does not exist. |
| 409 | `ALREADY_REGISTERED` | Mobile already has an account. |
| 409 | `OUT_OF_STOCK` | A requested item is no longer available (SIM/landline/domain already sold). |
| 409 | `PROMO_INACTIVE` / `PROMO_EXPIRED` / `PROMO_USAGE_LIMIT` | Promo exists but cannot be used. |
| 422 | `INVALID_MOBILE` | Mobile number fails the `^09\d{9}$` rule (returned as VALIDATION_ERROR in practice; listed for clarity). |
| 429 | `TOO_MANY_REQUESTS` | Rate limit (login / track / detect endpoints). |
| 500 | `SERVER_ERROR` | Unexpected server error (no details leaked). |

### Money math (must match the frontend `cart.js` exactly)

- `line_original = round(price / (1 - discountPct/100))` when `discountPct > 0`, else `price`. The stored `price` is the **final** price.
- `items_discount = Σ (line_original − price) × qty`
- `promo_discount = round((subtotal − items_discount) × promo_pct / 100)` (promo applies **after** item discounts).
- `shipping = 0` if cart empty; `0` if `subtotal − total_discount ≥ 1,000,000`; else `39,000`.
- `payable = subtotal − total_discount + shipping`.
- Promo codes: `SIMPART10` = 10%, `WELCOME5` = 5% (seeded in `promo_codes`; percentages are DB-driven, not hard-coded).

### Item kinds (cart `key` / `kind`)

Frontend cart keys are `<kind>-<id>`: `sim-13`, `phone-a55`, `acc-acc3`, `landline-ln1`, `domain-dm1`, `pack-pk1`. The backend accepts the same `kind` values: `sim`, `phone`, `accessory`, `landline`, `domain`, `pack`. Only `phone` and `accessory` allow `qty > 1`; SIMs, landlines, domains and packs are unique — exactly 1 each (frontend `canStep()` rule).

---

## 1. Auth — `/api/v1/auth`

> **CONFIGURABLE REGISTRATION FIELDS — FOLLOW-UP REQUIRED.** The current frontend (`src/data/auth.js`) registers with exactly three fields: `name` (نام و نام خانوادگی), `mobile`, `password` (min 6 chars, plus `password_confirmation` client-side). Reza will supply **rond.ir's exact registration fields** after inspecting its user panel. The backend MUST read the registration field list from `config/simpart.php` (`'registration_fields'`), so adding/removing fields is a config change, not a code change. Until then, implement the three-field form below. See `SCHEMA.md` § users and `LAYOUT.md` for the follow-up.

### `POST /auth/register` — public

Request:

```json
{ "name": "رضا کریمی", "mobile": "09123456789", "password": "secret123", "password_confirmation": "secret123" }
```

Validation (mirrors `auth.js` + `AuthView.vue`):

- `name`: required, string, min 3 chars (trimmed). Error: `نام و نام خانوادگی را وارد کنید.`
- `mobile`: required, `^09\d{9}$` after digit normalization. Error: `شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.`
- `password`: required, min 6 chars, must match `password_confirmation`. Error: `رمز عبور باید حداقل ۶ کاراکتر باشد.` / `تکرار رمز عبور با رمز عبور مطابقت ندارد.`
- Duplicate mobile → `409 ALREADY_REGISTERED`: `با این شماره موبایل قبلاً ثبت‌نام شده است؛ وارد شوید.`

Success `201`:

```json
{
  "ok": true,
  "data": {
    "user": { "id": 1, "name": "رضا کریمی", "mobile": "09123456789", "created_at": "2026-12-05T19:00:00+03:30" },
    "token": "1|AbCdEf..."
  }
}
```

### `POST /auth/login` — public

Request: `{ "mobile": "09123456789", "password": "secret123" }`

- Unknown mobile → `401` with message `با این شماره موبایل حسابی ثبت نشده است؛ اول ثبت‌نام کنید.`
- Wrong password → `401` with message `رمز عبور اشتباه است.`
- Invalid mobile format → `400 VALIDATION_ERROR`: `شماره موبایل معتبر نیست.`

Success `200`: same shape as register (`user` + `token`). Rate-limited: 5 attempts/minute per IP + mobile.

### `POST /auth/logout` — Sanctum

Revokes the current token. Success `200`: `{ "ok": true, "data": { "message": "با موفقیت خارج شدید." } }`.

### `GET /auth/me` — Sanctum

Success `200`:

```json
{
  "ok": true,
  "data": {
    "user": {
      "id": 1, "name": "رضا کریمی", "mobile": "09123456789",
      "created_at": "2026-12-05T19:00:00+03:30",
      "orders_count": 3, "ads_count": 1
    }
  }
}
```

### `POST /auth/password` — Sanctum

Change password. Request: `{ "current_password": "...", "password": "...", "password_confirmation": "..." }`. Wrong current password → `400 VALIDATION_ERROR` (`رمز عبور فعلی اشتباه است.`). Success `200`: `{ "ok": true, "data": { "message": "رمز عبور تغییر کرد." } }`.

> No forgot-password endpoint in v1 — the frontend has none yet (forgot-password is a modal in the LMP/AutoDS pattern, not yet specified for SimPart). Add it only when Reza asks; it will be SMS-based, never email-only.

---

## 2. Catalog — `/api/v1/catalog` (all public)

### `GET /operators`

All operators with their prefixes and colors (from `OPERATORS` in `store.js`).

```json
{
  "ok": true,
  "data": [
    { "key": "mci", "name": "همراه اول", "color": "#0ea5e9", "tagline": "سیم‌کارت‌های دائمی و اعتباری همراه اول", "prefixes": ["0910", "0911", "0912", "0913", "0914", "0915", "0916", "0917", "0918", "0919", "0990", "0991", "0992", "0993", "0996"], "sims_count": 18 },
    { "key": "irancell", "name": "ایرانسل", "color": "#eab308", "tagline": "سیم‌کارت‌های دائمی و اعتباری ایرانسل", "prefixes": ["0901", "0902", "0903", "0904", "0905", "0930", "0933", "0935", "0936", "0937", "0938", "0939"], "sims_count": 9 }
  ]
}
```

### `GET /operators/{key}`

One operator (`mci`, `irancell`, `rightel`, `shatel`, `samantel`, `aptel`, `azintel`). Unknown key → `404 NOT_FOUND`.

### `GET /operators/{key}/prefixes`

`{ "ok": true, "data": { "operator": "mci", "prefixes": ["0910", "..."] } }` — used by the pricing-guide page (prefix resets to the operator's first prefix on operator change).

### `GET /sims` — the main shop list

Query params (mirror `SimShopView.vue` `filtered` + route params `/sim/:operator/:prefix/:digit`):

| Param | Values | Notes |
|---|---|---|
| `operator` | operator key | e.g. `mci` |
| `prefix` | `0912` | number starts with prefix |
| `digit` | `0`–`9` | number **ends with** this digit |
| `type` | `permanent`, `credit` | دائمی / اعتباری |
| `round` | `1` / `0` | رند only |
| `status` | `صفر`, `کارکرده`, `در حد صفر` | ids 1–12 have no status → excluded when this filter is set |
| `condition` | `نقد`, `نقد و اقساط` | ids 1–12 default to `نقد` |
| `top` | `1` | `top: true` (homepage "top" row) |
| `best` | `1` | `best: true` (homepage "bestselling" row) |
| `min_price`, `max_price` | integer تومان | price range |
| `q` | string | substring search on the digits of the number |
| `sort` | `expensive` (default), `cheap`, `newest` | `newest` = highest id first |
| `page`, `per_page` | | pagination |

Response (paginated, `data[]` items):

```json
{
  "ok": true,
  "data": {
    "data": [
      {
        "id": 13, "operator": "mci", "operator_name": "همراه اول", "operator_color": "#0ea5e9",
        "number": "0912 018 1894", "number_digits": "09120181894",
        "type": "permanent", "type_label": "دائمی",
        "price": 210000000, "discount_pct": 0, "original_price": 210000000,
        "top": true, "best": false, "round": true,
        "status": "صفر", "condition": "نقد",
        "is_available": true
      }
    ],
    "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
    "meta": { "current_page": 1, "per_page": 15, "total": 40 }
  }
}
```

Notes: `number` keeps the frontend display spacing (`0912 018 1894`); `number_digits` is the searchable/store form. `original_price` is derived from `discount_pct` by the money-math rule above (e.g. id 8: price 7,500,000, discount 15% → original 8,823,529). Only `is_available = true` SIMs are listed by default; sold SIMs are hidden (they stay in the DB with `status = فروخته شده` semantics via `is_available = false`).

### `GET /sims/{id}`

One SIM, same shape as above. Unknown id → `404`.

### `GET /phones`

Query: `brand` (e.g. `سامسونگ`), `q` (search brand/model), `min_price`, `max_price`, `sort` (`expensive` default, `cheap`, `newest`), pagination.

```json
{ "ok": true, "data": { "data": [
  { "id": "a55", "brand": "سامسونگ", "model": "Galaxy A55 5G", "ram": "۸ گیگابایت", "storage": "۲۵۶ گیگابایت", "price": 21500000, "discount_pct": 0, "original_price": 21500000 }
], "...": "paginator" } }
```

Note: phone ids are **strings** (`a55`, `rn13pro`, …) in the frontend — keep them as string slugs in the DB (`id` VARCHAR) so existing cart keys (`phone-a55`) keep working.

### `GET /phones/{id}` — one phone, same shape.

### `GET /accessory-categories`

```json
{ "ok": true, "data": [
  { "key": "all", "label": "همه لوازم جانبی" },
  { "key": "case", "label": "قاب و کاور" },
  { "key": "glass", "label": "گلس" },
  { "key": "charger", "label": "شارژر و کابل" },
  { "key": "audio", "label": "هندزفری و هدفون" },
  { "key": "powerbank", "label": "پاوربانک" },
  { "key": "holder", "label": "پایه و هولدر" }
] }
```

### `GET /accessories`

Query: `category` (`case`, `glass`, `charger`, `audio`, `powerbank`, `holder`), `q`, `min_price`, `max_price`, `sort`, pagination.

```json
{ "ok": true, "data": { "data": [
  { "id": "acc1", "name": "قاب محافظ سیلیکونی", "category": "case", "category_label": "قاب و کاور", "brand": "سامسونگ گلکسی A55", "price": 450000, "discount_pct": 0, "original_price": 450000, "description": "سیلیکون نرم، محافظ لنز و دکمه‌ها" }
], "...": "paginator" } }
```

### `GET /accessories/{id}` — one accessory.

### `GET /landlines`

Query: `city` (e.g. `تهران`), `status`, `min_price`, `max_price`, `sort` (`expensive` default, `cheap`, `city` = city name fa-sorted then price), pagination.

```json
{ "ok": true, "data": { "data": [
  { "id": "ln1", "number": "021 44 444 400", "city": "تهران", "price": 8500000, "status": "صفر" }
], "...": "paginator" } }
```

### `GET /domains`

Query: `q` (substring on name), `status` (`قابل ثبت`, `در حال فروش`), `sort`, pagination.

```json
{ "ok": true, "data": { "data": [
  { "id": "dm1", "name": "simpart.ir", "price": 850000, "status": "قابل ثبت" }
], "...": "paginator" } }
```

### `GET /sim-packs`

```json
{ "ok": true, "data": { "data": [
  { "id": "pk1", "title": "پک سیم‌کارت رند همراه اول 0912", "operator": "mci", "operator_name": "همراه اول", "price": 7900000, "discount_pct": 0, "original_price": 7900000, "description": "چهار شماره رند 0912 با ارقام به‌یادماندنی", "numbers": ["0933 78 71 666", "0933 78 72 666", "0933 78 73 666", "0933 78 74 666"] }
], "...": "paginator" } }
```

### `GET /sim-packs/{id}` — one pack.

### `GET /sellers`

Featured sellers (فروشندگان ویژه). Query: `city`, `badge`.

```json
{ "ok": true, "data": [
  { "id": "s1", "name": "رامین خیابانی", "city": "تهران", "badge": "بهترین فروشنده", "note": "خریدار 0912، پرداخت فوری، بدون کسر مالیات", "numbers": ["0912 110 2323", "0912 129 2020", "0912 103 8111", "0912 134 3138"] }
] }
```

### `GET /categories`

The shop category chips (`CATEGORIES` in `store.js`): `all`, operator keys, `round`, `credit`, `permanent`, `phones`, `accessories` — with Persian labels.

### `GET /home`

Everything the homepage needs in one call (slides, stats, services, top + bestselling SIMs):

```json
{
  "ok": true,
  "data": {
    "slides": [
      { "badge": "سیم‌کارت", "title": "سیم‌کارت رند و معمولی، همه در یک جا", "text": "شماره‌های رند و به‌یادماندنی و سیم‌کارت‌های دائمی و اعتباری همه اپراتورها، با بهترین قیمت", "cta": "مشاهده سیم‌کارت‌ها", "category": "all", "media": "video", "media_url": "/storage/slides/promo.mp4", "poster_url": "/storage/slides/poster.jpg", "alt": "سیم‌کارت‌های رنگی" }
    ],
    "stats": { "available": 12840, "advertised": 96400 },
    "services": [
      { "key": "buy", "title": "خرید سیم‌کارت", "text": "سیم‌کارت دائمی و اعتباری اپراتورهای مختلف" }
    ],
    "top_sims": [ "...4 SIM objects, same shape as /sims..." ],
    "best_sims": [ "...4 SIM objects..." ],
    "top_phones": [ "...phone objects..." ]
  }
}
```

Slide media: the frontend currently base64-embeds video + photos in `src/data/media.js`. The backend stores slide media as **files** under `storage/app/public/slides/` served via the `public/storage` symlink (standard Laravel `storage:link`; works on cPanel). The video slide stays first (user rule: video first, swipe/drag).

---

## 3. Cart / checkout — `/api/v1`

The cart itself stays **client-side** (localStorage `simpart-cart`, exactly as now) — the backend never stores a cart. The backend only validates and prices what the client sends at checkout time. This keeps the API stateless and cPanel-friendly (no sessions, no Redis).

### `POST /cart/validate-promo` — public

Request: `{ "code": "SIMPART10" }` (case-insensitive, trimmed).

- Empty → `400`: `کد تخفیف را وارد کنید.`
- Unknown → `404 PROMO_NOT_FOUND`: `کد تخفیف معتبر نیست.`
- Inactive/expired/usage-limit → `409 PROMO_INACTIVE` / `PROMO_EXPIRED` / `PROMO_USAGE_LIMIT` with a Persian message.

Success `200`:

```json
{ "ok": true, "data": { "code": "SIMPART10", "percent": 10, "message": "کد تخفیف اعمال شد." } }
```

### `POST /cart/shipping-quote` — public

Request: `{ "items": [ { "kind": "sim", "id": 13, "qty": 1, "price": 210000000, "discount_pct": 0 }, { "kind": "phone", "id": "a55", "qty": 2, "price": 21500000, "discount_pct": 0 } ], "promo_code": "SIMPART10" }`

The server **re-prices everything from the DB** (client-sent prices are ignored except for cross-checking; a mismatch is a `400 VALIDATION_ERROR` — never trust client prices). Response `200`:

```json
{
  "ok": true,
  "data": {
    "items": [
      { "kind": "sim", "id": 13, "title": "0912 018 1894", "subtitle": "همراه اول — دائمی", "qty": 1, "price": 210000000, "discount_pct": 0, "original_price": 210000000, "line_total": 210000000 }
    ],
    "subtotal": 253000000,
    "items_discount": 0,
    "promo": { "code": "SIMPART10", "percent": 10 },
    "promo_discount": 25300000,
    "shipping": 0,
    "payable": 227700000,
    "free_shipping_min": 1000000,
    "currency": "تومان"
  }
}
```

Empty items → `shipping: 0`, `payable: 0`. Unknown item id / unavailable item → `400 VALIDATION_ERROR` naming the item (`این کالا دیگر موجود نیست.`).

### `POST /orders` — public (guest allowed; Sanctum optional — if a token is sent, the order is linked to the user)

Creates the order. This is the server-side mirror of `CheckoutView.vue` `placeOrder()`.

Request:

```json
{
  "items": [
    { "kind": "sim", "id": 13, "qty": 1 },
    { "kind": "phone", "id": "a55", "qty": 2 }
  ],
  "promo_code": "SIMPART10",
  "customer": {
    "name": "رضا کریمی",
    "mobile": "09123456789",
    "province": "تهران",
    "city": "تهران",
    "address": "خیابان گاندی جنوبی، کوچه ۱۲",
    "postal_code": "1511111111"
  },
  "delivery_slot": "فردا، ساعت ۹ تا ۱۲"
}
```

Validation (mirrors `CheckoutView.vue` `validate()` exactly):

- `customer.name`: required, min 3 chars. Error: `نام و نام خانوادگی را کامل وارد کنید.`
- `customer.mobile`: `^09\d{9}$`. Error: `شماره موبایل معتبر نیست؛ باید ۱۱ رقم و با ۰۹ شروع شود.`
- `customer.province`: required, must exist in `provinces`. Error: `استان را انتخاب کنید.`
- `customer.city`: required, must belong to the province. Error: `شهر را انتخاب کنید.`
- `customer.address`: required, non-empty. Error: `آدرس تحویل را وارد کنید.`
- `customer.postal_code`: optional; if given must be exactly 10 digits. Error: `کد پستی باید ۱۰ رقم باشد.`
- `delivery_slot`: required, must be one of the `delivery_slots`. Error: `زمان تحویل را انتخاب کنید.`
- `items`: required, non-empty array. Each item: `kind` in (`sim`, `phone`, `accessory`, `landline`, `domain`, `pack`); `qty` = 1 for `sim`/`landline`/`domain`/`pack`, ≥ 1 for `phone`/`accessory`; item must exist and be available, else `409 OUT_OF_STOCK` (`این کالا دیگر موجود نیست.`).
- `promo_code`: optional; validated like `validate-promo` (unknown → `404 PROMO_NOT_FOUND`).

Server behavior (all in one DB transaction):

1. Re-price from DB (same math as `shipping-quote`); never trust client prices.
2. Generate tracking code `SP-` + 6 digits (`100000`–`999999`, unique — retry on collision; same generator as frontend `makeTrackingCode()`).
3. Insert `orders` + `order_items`; snapshot item title/subtitle/price at order time (prices change; the order must keep what was paid).
4. Mark ordered SIMs/landlines/domains `is_available = false` (they are unique numbers — one sale each). Phones/accessories/packs keep stock counts (see `SCHEMA.md`).
5. Increment `promo_codes.used_count` when a promo was applied.
6. `status` starts as `ثبت شده` (the only status the frontend knows; later statuses — e.g. `در حال آماده‌سازی`, `ارسال شده`, `تحویل داده شده` — are added only when Reza asks, since there is no admin side to change them).

Success `201` (mirrors the frontend order object, plus `date_iso`):

```json
{
  "ok": true,
  "data": {
    "order": {
      "code": "SP-385434",
      "status": "ثبت شده",
      "items": [
        { "kind": "sim", "item_id": 13, "title": "0912 018 1894", "subtitle": "همراه اول — دائمی", "qty": 1, "price": 210000000, "discount_pct": 0, "line_total": 210000000 }
      ],
      "subtotal": 210000000,
      "discount": 21000000,
      "shipping": 0,
      "payable": 189000000,
      "promo_code": "SIMPART10",
      "customer": { "name": "رضا کریمی", "mobile": "09123456789", "province": "تهران", "city": "تهران", "address": "خیابان گاندی جنوبی، کوچه ۱۲", "postal_code": "1511111111" },
      "delivery_slot": "فردا، ساعت ۹ تا ۱۲",
      "date_fa": "۱۴۰۴/۱۲/۱۵",
      "date_iso": "2026-12-05T19:00:00+03:30"
    }
  }
}
```

> **NO payment.** There is no payment gateway, no payment fields, no card data anywhere in this API — order registration + `SP-` tracking only, per Reza's rule.

### `GET /orders/{code}` — public (track order)

Code normalization mirrors frontend `normalizeCode()`: Persian/Arabic digits → English, strip non-alphanumerics, force `SP-` prefix (`385434`, `SP385434`, `SP-385434`, `sp-۳۸۵۴۳۴` all work). Unknown code → `404 ORDER_NOT_FOUND` (`سفارشی با این کد یافت نشد.`). Response `200`: the same order object as `POST /orders` returns. Rate-limited: 10/minute per IP (anti-enumeration).

### `GET /orders` — Sanctum (my orders)

Logged-in user's orders, newest first, paginated. Response: array of the same order objects (without full customer address? — no: it is the owner's own order, full object is fine).

### `GET /checkout/meta` — public

Cascading address data for the checkout form (never free-text search — standing rule):

```json
{
  "ok": true,
  "data": {
    "provinces": [ { "name": "تهران", "cities": ["تهران", "ری", "شمیرانات", "ورامین", "دماوند"] } ],
    "delivery_slots": ["فردا، ساعت ۹ تا ۱۲", "فردا، ساعت ۱۲ تا ۱۵", "فردا، ساعت ۱۵ تا ۱۸", "پس‌فردا، ساعت ۹ تا ۱۲", "پس‌فردا، ساعت ۱۵ تا ۱۸"],
    "shipping_fee": 39000,
    "free_shipping_min": 1000000
  }
}
```

---

## 4. Post-ad (ثبت آگهی) — `/api/v1/ads`

### `POST /ads` — public (guest allowed; Sanctum optional — links to user when logged in)

Mirrors `PostAdView.vue` `submitAd()` exactly. Request:

```json
{
  "number": "09123456789",
  "operator": "mci",
  "type": "دائمی",
  "status": "صفر",
  "price": 2500000,
  "condition": "نقد",
  "seller": "رضا کریمی",
  "contact": "09123456789"
}
```

Validation:

- `number`: `^09\d{9}$`. Error: `شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.`
- `operator`: required, must be a known operator key. Error: `اپراتور را انتخاب کنید.`
- `type`: `دائمی` or `اعتباری`. Error: `نوع سیم‌کارت را انتخاب کنید.`
- `status`: `صفر`, `کارکرده`, `در حد صفر`. Error: `وضعیت سیم‌کارت را انتخاب کنید.`
- `price`: required, integer > 0. Error: `قیمت معتبر وارد کنید.`
- `condition`: `نقد` or `نقد و اقساط`. Error: `شرایط فروش را انتخاب کنید.`
- `seller`: required, non-empty. Error: `نام فروشنده را وارد کنید.`
- `contact`: `^09\d{9}$`. Error: `موبایل تماس معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.`

Success `201`:

```json
{
  "ok": true,
  "data": {
    "ad": {
      "id": "AD-1733412345678",
      "number": "09123456789",
      "operator": "mci", "operator_name": "همراه اول",
      "type": "دائمی", "status": "صفر", "price": 2500000, "condition": "نقد",
      "seller": "رضا کریمی", "contact": "09123456789",
      "review_status": "در انتظار بررسی",
      "created_at": "۱۴۰۴/۱۲/۱۵"
    },
    "message": "آگهی شما ثبت شد و پس از بررسی نمایش داده می‌شود."
  }
}
```

Ads are **not** published immediately — `review_status` starts `در انتظار بررسی` and the ad only appears in the catalog after review. (There is no admin side in v1, so review happens directly in the DB by Reza until he asks for a review flow. Do NOT build an admin review UI.)

### `GET /ads/mine` — Sanctum

The logged-in user's own submitted ads (the frontend "آگهی‌های ثبت‌شده من" list), newest first, paginated. Same ad object shape.

---

## 5. Blog — `/api/v1/blog` (public)

### `GET /blog`

Query: `category` (e.g. `راهنمای خرید`, `آموزش`, `امنیت`, `گوشی`), `q`, pagination. Items:

```json
{ "ok": true, "data": { "data": [
  { "id": "b1", "slug": "buy-round-sim-guide", "title": "چطور شماره رند بخریم؟ راهنمای خرید سیم‌کارت رند", "category": "راهنمای خرید", "date": "۱۴۰۴/۱۱/۲۸", "excerpt": "شماره رند یعنی چه؟ از تشخیص نوع رند تا قیمت‌گذاری و نکاتی که پیش از خرید باید بدانید." }
], "...": "paginator" } }
```

`date` is the Jalali date string as authored in the frontend (`۱۴۰۴/۱۱/۲۸`); the backend stores it as a plain string column (see `SCHEMA.md`) so no conversion is needed.

### `GET /blog/{slug}`

Full article, including `body` (array of paragraphs, in order) and `related` (same-category others first, then other categories — mirrors `BlogArticleView.vue`, max 3):

```json
{
  "ok": true,
  "data": {
    "post": {
      "id": "b1", "slug": "buy-round-sim-guide", "title": "چطور شماره رند بخریم؟ راهنمای خرید سیم‌کارت رند",
      "category": "راهنمای خرید", "date": "۱۴۰۴/۱۱/۲۸",
      "excerpt": "شماره رند یعنی چه؟ ...",
      "body": ["شماره رند شماره‌ای است که ارقام آن الگوی خاصی دارند؛ ...", "..."]
    },
    "related": [ { "id": "b3", "slug": "round-sim-pricing", "title": "قیمت‌گذاری سیم‌کارت رند چگونه انجام می‌شود؟", "category": "راهنمای خرید", "date": "۱۴۰۴/۱۱/۲۰", "excerpt": "پنج عاملی که قیمت یک شماره رند را تعیین می‌کنند؛ ..." } ]
  }
}
```

Unknown slug → `404 NOT_FOUND`.

### `GET /blog/categories`

`{ "ok": true, "data": ["همه", "راهنمای خرید", "آموزش", "امنیت", "گوشی"] }` — distinct categories from published posts (mirrors the frontend `['همه', ...new Set(...)]`).

---

## 6. Pricing guide + rand detector — `/api/v1`

### `GET /pricing/factors` — public

The six pricing factors (`PRICING_FACTORS`):

```json
{ "ok": true, "data": [
  { "title": "پیش‌شماره", "text": "0912 به‌خاطر قدمت و اعتبار، معمولاً گران‌ترین پیش‌شماره است؛ بعد از آن 0910 و 0911 و سپس 0913 تا 0919 می‌آیند." }
] }
```

### `POST /pricing/estimate` — public

Mirrors `PricingView.vue` `estimate` exactly. Request:

```json
{ "operator": "mci", "prefix": "0912", "type": "permanent", "status": "صفر", "round": true }
```

Algorithm (same fallback chain as the frontend):

1. **Full match:** same operator + number starts with prefix + same type + same status (only when the SIM has a status) + round if requested. If ≥ 2 matches → range of their prices, `fallback: false`.
2. **Loose:** same operator + same type (ignore prefix/status/round). If ≥ 2 → range, `fallback: true`.
3. **Operator only:** same operator. If ≥ 2 → range, `fallback: true`.
4. **All:** all SIMs → range, `fallback: true`.

Response `200`:

```json
{
  "ok": true,
  "data": {
    "min": 8500000, "max": 210000000, "count": 4, "fallback": false,
    "message": "بر اساس ۴ شماره مشابه در سیم‌پارت"
  }
}
```

(`message` is `بر اساس N شماره مشابه در سیم‌پارت` when `fallback: false`; when `fallback: true` the frontend shows the fallback note — same wording.)

### `GET /detector/rand-types` — public

The six rand-type definitions (`RAND_TYPES`):

```json
{ "ok": true, "data": [
  { "key": "repeat", "label": "تکراری", "description": "سه رقم یا بیشتر یکسان پشت سر هم، مثل 111 یا 7777", "example": "0912 111 2233" },
  { "key": "sequence", "label": "ترتیبی", "description": "ارقام به ترتیب صعودی یا نزولی، مثل 1234 یا 9876", "example": "0912 123 4567" },
  { "key": "mirror", "label": "آینه‌ای", "description": "ارقام از دو طرف یکسان خوانده می‌شوند، مثل 1221 یا 3443", "example": "0912 122 1221" },
  { "key": "thousand", "label": "رُند هزارگان", "description": "پایان شماره رُند است؛ 1000، 5000 یا 9000", "example": "0912 100 5000" },
  { "key": "date", "label": "تاریخ تولد", "description": "شامل یک تاریخ مثل سال تولد، مثل 1375 یا 1380", "example": "0912 137 5000" },
  { "key": "special", "label": "خاص", "description": "ترکیب خاص و به‌یادماندنی که در دسته‌های بالا نیست", "example": "0912 100 4270" }
] }
```

### `POST /detector/detect` — public

Mirrors `DetectorView.vue` `analyze()` exactly (rules run on the **last 7 digits** — the part after the 4-digit prefix):

- `repeat`: 3+ identical digits in a row — `/(.)\1{2,}/`
- `sequence`: any 4-digit run ascending or descending by 1 (`1234`, `9876`)
- `mirror`: any palindrome substring of length ≥ 4
- `thousand`: last 7 digits end with `000`, `5000`, or `1000`
- `date`: last 7 digits contain `13xx` or `14xx` (Jalali birth-year pattern)
- No match → `plain: true`, and `special` is returned as the (only) matched type with `label_note: "معمولی"`

Request: `{ "number": "09121112233" }` — invalid (`!^09\d{9}$`) → `400 VALIDATION_ERROR`: `شماره موبایل باید ۱۱ رقم باشد و با 09 شروع شود.`

Response `200`:

```json
{
  "ok": true,
  "data": {
    "number": "09121112233",
    "number_fa": "۰۹۱۲۱۱۱۲۲۳۳",
    "matched": ["repeat"],
    "is_round": true,
    "plain": false,
    "types": [
      { "key": "repeat", "label": "تکراری", "matched": true },
      { "key": "sequence", "label": "ترتیبی", "matched": false },
      { "key": "mirror", "label": "آینه‌ای", "matched": false },
      { "key": "thousand", "label": "رُند هزارگان", "matched": false },
      { "key": "date", "label": "تاریخ تولد", "matched": false },
      { "key": "special", "label": "خاص", "matched": false }
    ],
    "message": "دارای الگوی رند است"
  }
}
```

Rate-limited: 30/minute per IP. (The frontend currently does this fully client-side; the endpoint exists so the logic is shared and testable, and so the frontend can later drop its copy.)

---

## 7. Settings — `/api/v1/settings` (public, read-only subset)

### `GET /settings`

Only the values the frontend needs; nothing sensitive, nothing admin-only:

```json
{
  "ok": true,
  "data": {
    "shipping_fee": 39000,
    "free_shipping_min": 1000000,
    "currency": "تومان",
    "site_name": "سیم‌پارت",
    "support_mobile": null
  }
}
```

Values come from the `settings` table (see `SCHEMA.md`), seeded from `SEED_DATA.json`. There is deliberately **no** `PUT /settings` in v1 — no admin side.

---

## 8. Active sessions (Telegram-style) — `/api/v1/auth/sessions` + `/api/v1/admin/sessions`

Server-side session records, one per issued Sanctum token. Only the
SHA-256 hash of the issued token is stored (`token_hash`) — never the
raw token. `location` is ALWAYS `null`: the project has no geo-IP
service, and a location is never faked. A session is **live** when
`revoked_at` is null AND its Sanctum token row still exists AND the
token has not expired (Sanctum `expiration` 720 minutes + the token's
own `expires_at`). Terminating a session deletes its token row, so
Sanctum returns 401 for it on next use.

Device/platform come from the `User-Agent` (no new dependencies):
OS Windows/macOS/Linux/Android/iOS, browser Chrome/Firefox/Safari/
Edge, e.g. device `کروم در ویندوز`, platform `ویندوز` / `اندروید` /
`آیفون`. `last_active_at` is refreshed by middleware at most once
per 60 seconds per session, and only when a valid token is present —
public/unauthenticated requests are never touched and never 401.

### `GET /auth/sessions` — Sanctum (user token)

Live sessions of the caller only, current session first, then most
recent `last_active_at` first.

```json
{
  "ok": true,
  "data": {
    "sessions": [
      { "id": 3, "device": "کروم در ویندوز", "platform": "ویندوز", "ip_address": "127.0.0.1", "location": null, "logged_in_at": "2026-12-06T11:00:00+03:30", "last_active_at": "2026-12-06T11:05:00+03:30", "is_current": true }
    ]
  }
}
```

### `DELETE /auth/sessions/{id}` — Sanctum (user token)

Terminates one of the caller's live sessions. Terminating the
CURRENT session is allowed (the frontend then logs out locally).
Another user's session or an unknown id → `404 SESSION_NOT_FOUND`
(`نشست یافت نشد.`). Success `200`:
`{ "ok": true, "data": { "message": "نشست پایان یافت." } }`.

### `POST /auth/sessions/terminate-others` — Sanctum (user token)

Terminates all the caller's live sessions except the current one.
Success `200`: `{ "ok": true, "data": { "terminated_count": 2 } }`.

### `GET /admin/sessions?user_id=&q=&page=&per_page=` — admin role ONLY

Live USER (buyer) sessions, newest activity first, paginated
(`per_page` default 15, max 50). `user_id` accepts either a numeric
user id **or a mobile number** (the admin frontend sends the mobile —
demo users carry no numeric id); a mobile is resolved to its user
server-side, and an unresolvable value matches nothing. `q` searches
user name / family / mobile.

```json
{
  "ok": true,
  "data": {
    "sessions": [
      { "id": 3, "user": { "id": 1, "name": "رضا کریمی", "mobile": "09123456789" }, "device": "کروم در ویندوز", "platform": "ویندوز", "ip_address": "127.0.0.1", "location": null, "logged_in_at": "...", "last_active_at": "..." }
    ],
    "meta": { "current_page": 1, "per_page": 15, "total": 1, "last_page": 1 }
  }
}
```

Manager/support/viewer → `403 FORBIDDEN`.

### `DELETE /admin/sessions/{id}` — admin role ONLY

Terminates any user's live session. Unknown id → `404
SESSION_NOT_FOUND`. Success `200`:
`{ "ok": true, "data": { "message": "نشست پایان یافت." } }`.

### `POST /admin/sessions/terminate-user/{userId}` — admin role ONLY

Terminates all live sessions of one user. `{userId}` is a numeric id
**or a mobile number** (same rule as the list filter). Unknown user →
`404 NOT_FOUND` (`کاربر یافت نشد.`). Success `200`:
`{ "ok": true, "data": { "terminated_count": 2 } }`.

**Audit:** these admin routes run under the `admin.audit`
middleware, which logs method + path + `admin_id` + status of every
admin API request into `admin_audit_logs` — every admin termination
is audit-logged by that middleware; no extra rows are written.

---

## Endpoint index (44 endpoints)

| # | Method | Path | Auth |
|---|---|---|---|
| 1 | POST | `/auth/register` | public |
| 2 | POST | `/auth/login` | public |
| 3 | POST | `/auth/logout` | Sanctum |
| 4 | GET | `/auth/me` | Sanctum |
| 5 | POST | `/auth/password` | Sanctum |
| 6 | GET | `/operators` | public |
| 7 | GET | `/operators/{key}` | public |
| 8 | GET | `/operators/{key}/prefixes` | public |
| 9 | GET | `/sims` | public |
| 10 | GET | `/sims/{id}` | public |
| 11 | GET | `/phones` | public |
| 12 | GET | `/phones/{id}` | public |
| 13 | GET | `/accessory-categories` | public |
| 14 | GET | `/accessories` | public |
| 15 | GET | `/accessories/{id}` | public |
| 16 | GET | `/landlines` | public |
| 17 | GET | `/domains` | public |
| 18 | GET | `/sim-packs` | public |
| 19 | GET | `/sim-packs/{id}` | public |
| 20 | GET | `/sellers` | public |
| 21 | GET | `/categories` | public |
| 22 | GET | `/home` | public |
| 23 | POST | `/cart/validate-promo` | public |
| 24 | POST | `/cart/shipping-quote` | public |
| 25 | POST | `/orders` | public (+optional Sanctum) |
| 26 | GET | `/orders/{code}` | public |
| 27 | GET | `/orders` | Sanctum |
| 28 | GET | `/checkout/meta` | public |
| 29 | POST | `/ads` | public (+optional Sanctum) |
| 30 | GET | `/ads/mine` | Sanctum |
| 31 | GET | `/blog` | public |
| 32 | GET | `/blog/{slug}` | public |
| 33 | GET | `/blog/categories` | public |
| 34 | GET | `/pricing/factors` | public |
| 35 | POST | `/pricing/estimate` | public |
| 36 | GET | `/detector/rand-types` | public |
| 37 | POST | `/detector/detect` | public |
| 38 | GET | `/settings` | public |
| 39 | GET | `/auth/sessions` | Sanctum (user) |
| 40 | DELETE | `/auth/sessions/{id}` | Sanctum (user) |
| 41 | POST | `/auth/sessions/terminate-others` | Sanctum (user) |
| 42 | GET | `/admin/sessions` | admin role only |
| 43 | DELETE | `/admin/sessions/{id}` | admin role only |
| 44 | POST | `/admin/sessions/terminate-user/{userId}` | admin role only |

## Open follow-ups (not in v1)

1. **Registration fields (rond.ir)** — Reza inspects the rond.ir user panel and supplies the exact fields; implement via `config/simpart.php` `registration_fields`. Until then: name / mobile / password.
2. **User panel pages** — after the rond.ir account inspection; the API surface for the panel is `GET /orders`, `GET /ads/mine`, `GET /auth/me`, `POST /auth/password` (already in v1).
3. **Forgot password** — SMS-based, only when asked.
4. **Order status progression** — statuses beyond `ثبت شده` need a way to change them; no admin side exists in v1, so do not invent one.
5. **Saved-for-later** (`انتقال به خرید بعدی`, localStorage `simpart-saved`) stays client-side in v1; a server `saved_items` table is in the schema for later, but no endpoint is specified until the user panel needs it.
