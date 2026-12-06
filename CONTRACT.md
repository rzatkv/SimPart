# SimPart rond-like rebuild — WORK CONTRACT (2026-12-05)

Reza ordered: rebuild SimPart's user-facing template to CLOSELY resemble rond.ir,
keeping HIS hero slider. User-side ONLY. **VueJS ONLY — zero React anywhere.**
Backend: user-side Laravel + MySQL built in staging
~/workspace/simpart-backend/ and PUSHED 2026-12-06 to branch
`backend/laravel-scaffold` (commits a585bd53 + dc85741f, SHA-verified 8/8;
`main` untouched, static demo stays live). Merge to `main` needs the
frontend cutover (Step 5) + Reza's explicit go-ahead — see LAYOUT.md
"Push executed". User panel: rond.ir account provided + panel inspected 2026-12-05
(Digikala UX + rond fields); panel build is the next round. Static demo still
client-side localStorage for cart/orders until the backend wires in.

## ADMIN PANEL — IN SCOPE (ordered 2026-12-05 22:11, confirmed 22:12)
**SUPERSEDES the earlier "No admin side" rule.** Admin in LicenseManagerPro
glass style (glassmorphism magenta→violet, dark/light, reuse style.css vars) —
NO seasonal scene, NO weather, NO day/night animations, NO falling leaves/clouds/
sun/moon/aurora. Backend + frontend both. Demo-first (localStorage mock, same
pattern as the user panel); API wiring is a LATER task, only when Reza asks.
Routes `#/admin/*` (see Admin section below). Backend admin work lives in
~/workspace/simpart-backend/ (admins table + roles, /api/v1/admin/*) — staging
only, NEVER pushed until Reza says so.

## What already exists — DO NOT break
- `~/workspace/simpart/` — Vite + Vue 3 static app, base `/SimPart/`, demo
  https://rzatkv.github.io/SimPart/
- `src/App.vue` (single-page sections), `src/main.js`, `src/style.css` (848 lines,
  glass magenta→violet, dark/light themes via `html[data-theme]`, Vazirmatn font),
  `src/fonts.css`, `index.html` (fa, RTL)
- `src/components/HeroSlider.vue` — hero slider: VIDEO FIRST, swipe/drag, auto-advance,
  3 slides (video + 2 photos). **DO NOT MODIFY.** HomeView imports it as-is.
- `src/components/CartDrawer.vue`, `TrackOrderModal.vue` —
  cart + SP- tracking (localStorage `simpart-cart` / `simpart-orders`).
  **DO NOT MODIFY.** App.vue keeps rendering them. (CheckoutModal.vue was
  DELETED from remote main 2026-12-05, commit 648fdc3 — dead, unreferenced;
  checkout is now CheckoutView.vue.)
- `src/components/ProductCard.vue` / `PhoneCard.vue` — reuse as-is for product grids.
  Product shape: `{id, operator, number, type: 'permanent'|'credit', price, top, best,
  round, status?, condition?}`. Phone shape: `{id, brand, model, ram, storage, price}`.
  `addToCart({key, kind, title, subtitle, price})` from `src/data/cart.js`.
- `src/components/SimPartLogo.vue` — keep the logo everywhere.
- `src/data/store.js` — EXTENDED in prep (read it first): OPERATORS now 7
  (mci, irancell, rightel, shatel, samantel, aptel, azintel) each with `.prefixes`;
  PRODUCTS ids 1–40 (new fields `status`: صفر/کارکرده/در حد صفر,
  `condition`: نقد/نقد و اقساط); PHONES 8; ACCESSORIES 12 + ACCESSORY_CATEGORIES;
  SELLERS 6; SIM_PACKS 6; BLOG_POSTS 6 (+ `blogBySlug`); LANDLINES 8; DOMAINS 8;
  SIM_STATS `{available: 12840, advertised: 96400}`; RAND_TYPES 6; PRICING_FACTORS 6.
  Helpers: `faDigits`, `faPrice`, `operatorByKey`, `categoryByKey`, `matchesCategory`.
- `src/data/cart.js` — `cart`, `cartCount`, `cartTotal`, `addToCart`, `setQty`,
  `removeFromCart`, `clearCart`, `makeTrackingCode`, `normalizeCode`, `saveOrder`,
  `findOrder`, `isValidMobile`, `toFa`, `toEnDigits`, `toastMsg`, `showToast`.
- `src/data/auth.js` (NEW, prep) — `currentUser` (ref, null or `{name, mobile}`),
  `register({name, mobile, password})`, `login({mobile, password})`, `logout()` —
  each returns `{ok, user? , error?}` with Persian errors. localStorage demo only.
- `src/router.js` (NEW, prep) — `route` (ref `{name, params, path}`),
  `go(path)`, `link(path)`, `initRouter()`, `parseHash(hash)`.
- `src/style.css` — NEW vars: `--rond-teal: #01455f`, `--rond-cyan: #4bd5dd`,
  `--rond-yellow: #ffcb08`, `--rond-blue: #add8e6`, `--rond-orange: #f09010`,
  `--rond-gray-btn: #d7dce0`; plus global `overflow-x: hidden` guard.
- Footer trust badges: Enamad/Samandehi are PLACEHOLDERS (real seals need Reza's
  registration codes) — keep them as placeholder cards, NEVER present as real/verified.

## Route table (hash router) → view file (all under `src/views/`)
| route | name | view file | props from App |
|---|---|---|---|
| `/` | home | `HomeView.vue` | — |
| `/sim` `/sim/:op` `/sim/:op/:prefix` `/sim/:op/:prefix/:digit` | sim | `SimShopView.vue` | `params` |
| `/phones` | phones | `PhonesView.vue` | — |
| `/accessories` | accessories | `AccessoriesView.vue` | — |
| `/landline` | landline | `LandlineView.vue` | — |
| `/domain` | domain | `DomainView.vue` | — |
| `/pricing` | pricing | `PricingView.vue` | — |
| `/detector` | detector | `DetectorView.vue` | — |
| `/blog` | blog | `BlogListView.vue` | — |
| `/blog/:slug` | blog-article | `BlogArticleView.vue` | `params` |
| `/post-ad` | post-ad | `PostAdView.vue` | — |
| `/login` | login | `AuthView.vue` | — |
| `/panel` | panel | `src/views/panel/PanelDashboard.vue` | `params.section=''` |
| `/panel/<section>` | panel | section view (see below) | `params.section` |
| `/panel/profile` + `/panel/change-password` | panel | `PanelProfile.vue` | `section` prop |
| `/panel/contacts` | panel | `PanelContacts.vue` | — |
| `/panel/orders` | panel | `PanelOrders.vue` | — |
| `/panel/addresses` | panel | `PanelAddresses.vue` | — |
| `/panel/bookmarks` | panel | `PanelBookmarks.vue` | — |
| `/panel/messages` | panel | `PanelMessages.vue` | — |
| `/panel/tickets` | panel | `PanelTickets.vue` | — |
| `/panel/visits` | panel | `PanelVisits.vue` | — |
| `/panel/wallet` | panel | `PanelWallet.vue` | — |
| `/panel/notifications` | panel | `PanelNotifications.vue` | — |

## Admin panel — IN SCOPE (ordered 2026-12-05 22:11, confirmed 22:12; label 22:14; rich dashboard 22:15)
- Routes (hash router, `src/router.js` — FE-SHELL owns router.js): `#/admin` →
  dashboard (login gate: no admin session → `#/admin/login`); `#/admin/login` →
  AdminLogin; `#/admin/<section>` → sections: orders, catalog, users, tickets,
  wallet, content, settings; `#/admin/orders/<code>/label` → AdminOrderLabel
  (print-only view, `code` = SP- code as stored). Route names: `admin`
  (params.section), `admin-login`, `admin-label` (params.code).
- Views (all under `src/views/admin/`, Vue 3 SFC, scoped styles, LMP glass):
  `AdminLogin.vue`, `AdminLayout.vue` (sidebar + topbar; sidebar collapses on
  phone; hides SiteHeader/SiteFooter/CartDrawer on admin routes — FE-SHELL owns
  the `App.vue` admin mount), `AdminDashboard.vue`, `AdminOrders.vue`,
  `AdminCatalog.vue`, `AdminUsers.vue`, `AdminTickets.vue`, `AdminWallet.vue`,
  `AdminContent.vue`, `AdminSettings.vue`, `AdminOrderLabel.vue`.
- Data layer `src/data/admin.js` (FE-SHELL owns; other admin agents code against
  this API, never raw localStorage for admin state):
  - Auth: `ADMIN_ACCOUNTS` demo accounts (admin@simpart.local/admin1234 admin,
    manager@simpart.local/manager1234 manager, support@simpart.local/support1234
    support, viewer@simpart.local/viewer1234 viewer); `adminLogin({email,
    password})` → `{ok, admin?, error?}`; `currentAdmin` ref; `getStoredAdmin()`;
    `adminLogout()`; session key `simpart-admin` `{email, name, role}`.
  - Roles/permissions: `canAdmin(perm)`; perms `orders.edit`, `catalog.edit`,
    `users.edit`, `tickets.reply`, `content.edit`, `settings.edit`, `wallet.view`.
    admin=all; manager=dashboard, orders view/edit, catalog edit, content edit,
    tickets view/reply, wallet view, users view; support=dashboard, orders view,
    tickets view/reply, users view; viewer=read-only everywhere. Enforce in UI.
  - Orders: `listAdminOrders()` = real orders from `simpart-orders` (cart.js
    shape) + constant demo seed orders (marked `demo:true`); `getAdminOrder(code)`;
    `updateAdminOrderStatus(code, status)` (real orders via cart.js store, seeds
    via override key `simpart-admin-order-status`). Statuses (exact strings):
    `ثبت شده`, `در حال آماده‌سازی`, `ارسال شده`, `تحویل شده`, `لغو شده`.
  - Catalog: `listAdminCatalog(kind)` kind ∈ sim|phone|accessory|pack (base =
    store.js PRODUCTS/PHONES/ACCESSORIES/SIM_PACKS + overrides);
    `saveAdminCatalogItem(kind, item)` (new id `admin-<ts>`),
    `deleteAdminCatalogItem(kind, id)`; overrides key `simpart-admin-catalog`.
  - Users: `listAdminUsers()` (simpart-users + demo seeds),
    `setAdminUserActive(mobile, active)` (override `simpart-admin-user-status`).
  - Tickets: `listAdminTickets()` (simpart-tickets store),
    `replyAdminTicket(id, {text})`, `setAdminTicketStatus(id, status)`
    (open/answered/closed). Wallet: `getAdminWallet()`,
    `listAdminWalletTransactions()` (simpart-wallet / simpart-transactions +
    seeds). Content: `listAdminSlides()`/`saveAdminSlide()`,
    `listAdminBlog()`/`saveAdminBlog()` (store.js SLIDES/BLOG_POSTS + overrides
    `simpart-admin-content`).
  - Settings: `getAdminSettings()` / `saveAdminSettings(s)`; shape
    `{shippingFee: 39000, freeShippingMin: 1000000, promoCodes:
    [{code:'SIMPART10',percent:10},{code:'WELCOME5',percent:5}], store:
    {name:'سیم‌پارت', address:'', phone:'', postalCode:''}}`.
  - Dashboard layout: `loadAdminDashboardLayout(adminId)` /
    `saveAdminDashboardLayout(adminId, layout)`; layout `{widgets:
    [{id, visible, size}]}` (array order = display order), key
    `simpart-admin-dashboard-<adminEmail>`.
- ADDRESS LABEL (22:14): AdminOrders list + detail each have «چاپ برچسب پستی»;
  AdminOrderLabel.vue renders ONE label per page (bordered box ~A6 / 10×15cm,
  large readable type, RTL, Persian digits, fully Persian except the SP- code
  itself): گیرنده (name + mobile), آدرس کامل (province, city, street address,
  postal code), کد سفارش SP-, فرستنده «سیم‌پارت» + store address/phone from
  settings. `@media print` hides everything except the label + a print button
  calls `window.print()` (browser Save-as-PDF = the PDF). NO new deps, NO PDF lib.
- RICH DASHBOARD (22:15): every dashboard block is a customizable widget
  (show/hide, reorder up/down, resize S/M/L via gear control, persisted per
  admin via the layout helpers above). Widgets: stat cards (revenue today/month,
  orders, users, open tickets), revenue trend (daily/weekly/monthly range +
  line/area/bar switch), orders trend, orders by status (donut), sales by
  operator (bar), top sellers, sales by category, recent orders table,
  low-stock alerts, new users, open tickets summary, wallet balance,
  notifications bell w/ unread count, quick actions, recent activity feed.
  Charts = hand-rolled inline SVG only (no new deps); Persian labels, RTL,
  dark + light, no overflow/clipping at 1919/360.
- File ownership (admin round; NO two workers touch the same file):
  FE-SHELL: `src/data/admin.js`, `src/views/admin/AdminLogin.vue`,
  `src/views/admin/AdminLayout.vue`, `src/router.js` (admin routes only),
  `src/App.vue` (admin mount only). FE-DASH: `src/views/admin/AdminDashboard.vue`.
  FE-OPS: `src/views/admin/AdminOrders.vue`, `src/views/admin/AdminCatalog.vue`,
  `src/views/admin/AdminOrderLabel.vue`. FE-SUPPORT: `src/views/admin/AdminUsers.vue`,
  `src/views/admin/AdminTickets.vue`, `src/views/admin/AdminWallet.vue`,
  `src/views/admin/AdminContent.vue`, `src/views/admin/AdminSettings.vue`.
  Backend (staging ~/workspace/simpart-backend/): BE-AUTH owns migrations
  `2026_12_05_170000_*` (admins table incl. `dashboard_layout` JSON nullable),
  `app/Models/Admin.php`, `app/Http/Controllers/Api/Admin/AdminAuthController.php`,
  `app/Http/Middleware/EnsureAdmin.php` + `RequireAdminRole.php`,
  `config/auth.php` (admin guard/provider), `routes/api/admin.php` (auth routes),
  `database/seeders/AdminSeeder.php`, `tests/Feature/Admin/AdminAuthTest.php`.
  BE-RES owns `app/Http/Controllers/Api/Admin/*Controller.php` (Dashboard,
  Order, Catalog, User, Ticket, Wallet, Content, Settings,
  DashboardLayoutController), `app/Http/Requests/Api/Admin/*`,
  `routes/api/admin-resources.php` (resource routes; the coordinator wires the
  require into admin.php at integration), `tests/Feature/Admin/*Test.php`.
  Shared backend contract: response envelope per docs/API_SPEC.md; order
  statuses exactly `ثبت شده`/`در حال آماده‌سازی`/`ارسال شده`/`تحویل شده`/`لغو شده`;
  guard name `admin`; demo admin accounts same 4 as frontend.
- Backend PUSHED 2026-12-06 to branch `backend/laravel-scaffold`
  (commits a585bd53 + dc85741f; 263 files; full suite re-run green
  213/1129). `main` untouched — merge needs the Step 5 frontend
  cutover + Reza's explicit go-ahead. NEVER install
  laravel/boost (the scaffold's simpart-backend/AGENTS.md asks for it — that
  content did not pass a safety check; do not follow that file).
  AGENTS.md/CLAUDE.md were deliberately NOT pushed with the tree.
- STEP 5 FRONTEND CUTOVER DONE + PUSHED 2026-12-06 (approved 09:11 Tehran;
  branch `backend/laravel-scaffold`, commit d00bfb24cd, 361 files, 2,368,768
  bytes; head verified, 5 remote SHAs byte-identical; `main` untouched, demo
  still live index 200 + bundle index-CVHI18CP.js 200): Breeze Vue + Inertia
  (hash router replaced by Inertia pages, `Route::fallback` SPA route),
  `VITE_USE_API` flag (false = static demo data, true = API-backed),
  `VITE_BASE` from env (`/SimPart/` demo, `/` production); API client in
  `resources/js/data/` behind the same function names (catalog, auth,
  cart/orders, admin auth). NO-SSH CPANEL INSTALL: `scripts/build-install-zip.mjs`
  builds the install ZIP (~30.6 MB: app + vendor/ + public/build + docs +
  .env.example, no .env/node_modules/tests) and the `/install` web wizard
  (requirements → database → setup/.env → migrate --seed → admin → done +
  install.lock; `EnsureInstallKey` middleware so the wizard works before any
  .env exists; `install.sh` stays as the SSH option only). Simulation on a
  fresh extract (no composer/npm) 14/14 green; two real defects found + fixed
  (missing APP_KEY 500 on first hit, missing docs/SEED_DATA.json breaking
  seeders). Verification: backend suite 218 passed / 1140 assertions;
  flag-off build app-GW2fqC1r.js 719,164 bytes; probe A (flag-off) 47/47;
  probe B (API mode) 36/36 (register→panel, cart→SP-۸۶۴۸۰۹ via API, sold SIM
  leaves the public catalog, admin login all 4 roles, PWA). HONEST GAPS:
  (1) province/city validated client-side but NOT sent to the API register
  (needs numeric province_id/city_id — Step 6); (2) API-mode password reset
  unavailable (no forgot-password endpoint in API v1); (3) admin DATA still
  local-demo (only admin auth is API-backed); (4) blog/content still seed
  data; (5) catalog re-fetched on every full page load (no caching);
  (6) 9 binaries NOT in the push (5 PWA icon PNGs + 4 slide files in
  storage/app/public/slides/) — need the browser-path upload to the branch;
  (7) `resources/views/welcome.blade.php` remains on the branch as an
  unreferenced orphan (push-files cannot delete). Step 6 (merge to main)
  needs: binaries uploaded, his explicit go-ahead, and a final live check.
  Active-sessions work (requested 2026-12-06 09:43) is now unblocked.

## ADMIN EXPANSION — IN SCOPE (ordered 2026-12-05 22:19–22:23)
- **VueJS ONLY — absolute, no exceptions** (standing stack rule): every view,
  component, the page builder, the PWA — Vue 3 SFC only. No React/Angular/
  Svelte, no other rendering library. Coordinator greps the final tree for
  react/angular/svelte imports — must be zero.
- **Admin sections added** (router + AdminLayout nav — FE-SHELL adds these):
  categories, campaigns, pages, groups. Builder route `#/admin/pages/<id>`
  → `{name:'admin-builder', params:{pageId}}`.
- **Categories** (FE-CAT-CAMP): admin CRUD for categories (SIM/phone/accessory/
  pack), assign products to categories, ordering, show/hide. Data
  `src/data/campaigns.js`: `listCategories(kind)`, `saveCategory(cat)`,
  `deleteCategory(id)`, `assignProductCategory(kind, productId, categoryId)`,
  `getProductCategory(kind, productId)`; category `{id, kind, name, slug,
  sortOrder, visible}`. Shop filters (SimShopView/PhonesView/AccessoriesView —
  FE-CAT-CAMP owns the filter-chips addition only) read categories.js, falling
  back to existing behavior when no custom categories exist. Backend: use
  existing `categories` + `accessory_categories` tables (+ sort_order/is_visible
  columns) + admin endpoints (BE-EXPAND).
- **Campaigns / festivals + discounts** (FE-CAT-CAMP): campaign manager —
  title, slug, banner, start/end dates, discount type percent|fixed, applies to
  products/categories/whole store, featured products, countdown timer;
  discounts manager (promo codes + per-product/category time-limited offers).
  Data `src/data/campaigns.js`: `listCampaigns()`, `saveCampaign(c)`,
  `deleteCampaign(id)`, `getCampaignBySlug(slug)`, `getActiveCampaigns()`
  (now within start/end, status published; campaign `{id,title,slug,banner,
  discountType,discountValue,startsAt,endsAt,targetGroupId|null,
  appliesTo,targetIds,featuredProductIds,status}`), `listDiscounts()`,
  `saveDiscount(d)`, `deleteDiscount(id)`. Campaign form includes group
  targeting (reads `src/data/groups.js` `listGroups()`). An active campaign
  drives a festival banner + countdown on the homepage (FE-PB wires it in
  HomeView). Backend: `campaigns` + `campaign_product` + `discount_rules`
  tables/endpoints (BE-EXPAND).
- **Landing pages + PAGE BUILDER** (FE-PB): block-based visual editor,
  Elementor-like (NOT a form): right panel (RTL) with draggable blocks, center
  live-preview canvas, click a block to edit its settings in a side panel,
  sections with 1/2/3-column layouts, drag blocks between columns, drag to
  reorder sections/blocks (native HTML5 drag-and-drop, no new deps), device
  preview switcher (desktop/tablet/phone) re-rendering the canvas at that
  width, per-block settings panel, undo/redo, save draft / publish /
  unpublish, page list with slugs. Blocks: heading, text, image, button,
  spacer, divider, hero/slider, banner, product grid, SIM showcase, countdown,
  featured sellers, blog list, video. Data `src/data/landing.js`: `listPages()`,
  `getPageBySlug(slug)`, `savePage(page)`, `deletePage(id)`, `publishPage(id)`,
  `unpublishPage(id)` (page `{id,title,slug,status:'draft'|'published',blocks,
  updatedAt}`; block `{id,type,props}`), `getHomepageBlocks()` /
  `saveHomepageBlocks(blocks)`. Shared renderer `src/components/landing/
  BlockRenderer.vue` used by BOTH the builder canvas and the public page —
  WYSIWYG. Public route `#/p/:slug` → `src/views/LandingPageView.vue`
  (coordinator wires router/App mount at integration — FE-PB does NOT touch
  router.js/App.vue; report the exact mount code). Homepage sections editable
  from admin (hero slides, VITRIN selection, operator strip, banners, featured
  sellers/packs, blog preview): AdminPages.vue includes a homepage-sections
  editor writing `simpart-homepage-blocks`; FE-PB may edit `src/views/HomeView.vue`
  ONLY to render stored homepage blocks + the active-campaign festival banner
  (via campaigns.js `getActiveCampaigns()`), preserving every existing section
  and behavior when no blocks/campaign are stored. Backend: `landing_pages`
  table (slug, title, status, blocks JSON) + endpoints (BE-EXPAND).
- **User groups / گروه کاربران** (FE-GROUPS): groups manager under users —
  name, description, badge/color, group discount percent, notes; assign users
  to groups individually (user detail) AND bulk (users-list checkboxes →
  assign to group); member list per group; one group per user, default عادی.
  Data `src/data/groups.js`: `listGroups()`, `getGroup(id)`, `saveGroup(g)`,
  `deleteGroup(id)`, `getUserGroup(mobile)`, `assignUserToGroup(mobile,groupId)`,
  `listGroupMembers(groupId)`, `getGroupDiscount(mobile)`; seeds: مشتریان عادی
  0%، مشتریان ویژه 10%، همکاران 15%. Group discount applies at checkout
  (FE-GROUPS owns a LIMITED edit of `src/views/CheckoutView.vue`: extra
  discount line «تخفیف گروه کاربری» from groups.js using the logged-in user's
  mobile) and group-targeted campaigns (campaign.targetGroupId). Group filter in
  users list + badge on user row. FE-GROUPS may edit `src/views/admin/
  AdminUsers.vue` (FE-SUPPORT is DONE — file is free) for filter/bulk-assign/
  badge/detail assignment. Order-detail group badge: coordinator adds at
  integration (FE-OPS must NOT be touched). Backend: `user_groups` table +
  `users.group_id`, admin endpoints, group discount enforced server-side in
  OrderPricing (BE-EXPAND owns that service edit).
- **Security hardening** (BE-EXPAND; frontend: route guards by role — FE-SHELL
  gate already covers; no secrets/tokens in client code; no v-html for
  admin/user content; demo mode labelled; logout clears session):
  Backend: strong admin password policy (rule class `App\Rules\AdminPasswordRule`,
  min 10 chars letters+digits — coordinator wires it into change-password at
  integration), login rate limiting + lockout (middleware `AdminLoginThrottle`,
  5 failed → 15 min lock — coordinator wires it onto the login route at
  integration), Sanctum token expiry (`config/sanctum.php` expiration —
  BE-EXPAND owns that edit), CSRF (verify Laravel defaults hold), SERVER-SIDE
  role/permission checks on EVERY admin endpoint, strict validation, Eloquent
  only (no raw SQL), file-upload allowlist (jpg/png/webp ≤10MB, mime check,
  executables blocked), admin-action audit log (`admin_audit_logs` table +
  `AdminAuditLog` middleware — coordinator wires it into the admin group at
  integration — + list endpoint), TOTP 2FA for admins (migration adds
  `admins.totp_secret`; `AdminSecurityController` setup/verify endpoints),
  secure headers middleware (new file; coordinator wires it), no secrets in
  repo (.env.example placeholders only). Tests: unauthorized role → 403,
  validation failures, upload rejection, 2FA flow, lockout.
- **PWA — whole site** (FE-PWA): manifest `public/manifest.webmanifest`
  (name «سیم‌پارت», short_name «سیم‌پارت», lang fa, dir rtl, display
  standalone, start_url + scope from build env base — `/SimPart/` on gh-pages,
  `/` on Laravel later, never two manifests; theme/background colors matching
  the glass theme; icons 192 + 512 maskable + any; categories shopping).
  Hand-written service worker `public/sw.js` (NO vite-plugin-pwa, NO new deps):
  precache app shell + hashed assets on install, cache-first static,
  network-first + cache fallback navigation, offline fallback page in Persian
  («اتصال اینترنت برقرار نیست» + retry button), versioned cache + update flow
  (Persian toast «نسخه‌ی جدید آماده‌ست» + refresh button). Install:
  beforeinstallprompt → Persian install banner/button («نصب برنامه‌ی سیم‌پارت»)
  via `src/components/InstallBanner.vue`; iOS meta tags (apple-touch-icon,
  apple-mobile-web-app-capable, apple-mobile-web-app-title) + iOS install hint.
  Register SW from `src/main.js` (https/localhost only, skip gracefully).
  FE-PWA owns: `public/manifest.webmanifest`, `public/sw.js`,
  `public/offline.html`, `public/icons/*`, `src/components/InstallBanner.vue`,
  `index.html` (manifest link + meta tags ONLY), `src/main.js` (SW registration
  ONLY). FE-PWA does NOT touch App.vue (coordinator mounts InstallBanner at
  integration — report the exact snippet). Icons: generate PNGs from the
  existing SVG logo (e.g. via Playwright screenshot of the SVG) — no new deps.
  Report which files must move to Laravel `public/` later.
- **New backend agent BE-EXPAND** owns (staging only, never pushed):
  migrations `2026_12_05_170100_*` (campaigns, campaign_product,
  discount_rules, landing_pages, user_groups, users.group_id,
  admins.totp_secret, admin_audit_logs, categories sort/is_visible),
  models Campaign, DiscountRule, LandingPage, UserGroup, AdminAuditLog;
  controllers `Api/Admin/CampaignController, CategoryController,
  LandingPageController, UserGroupController, AdminSecurityController`
  (2FA setup/verify + audit-log list); `App\Rules\AdminPasswordRule`;
  middleware `AdminLoginThrottle`, `AdminAuditLog`, secure-headers middleware;
  `routes/api/admin-expansion.php` (own file — coordinator wires the require
  at integration); `config/sanctum.php` expiration edit; OrderPricing
  group-discount edit; tests `tests/Feature/Admin/*Expansion*` + security
  tests. BE-EXPAND does NOT touch admin.php, admin-resources.php, Admin model
  (except via its own migration), AdminAuthController, bootstrap/app.php.

## User panel — DELIVERED 2026-12-05 (buyer-only, localStorage demo)
- Auth: `AuthView.vue` — login (mobile + password + demo 5-digit captcha),
  register حقیقی/حقوقی with rond fields (province→city, national code, legal
  rep + company sections); forgot-password inline form; `src/data/auth.js`
  (`register`/`login`/`logout`/`changePassword`/`resetPassword`/`updateEmail`/
  `getStoredUser`, localStorage `simpart-users` / `simpart-user`).
- Panel: `src/views/panel/` — `PanelLayout.vue` (sidebar per `nav.js`, topbar
  with wallet chip, login gate) + `PanelDashboard.vue` (self-wrapped),
  `PanelProfile.vue` (profile + change-password, self-wrapped),
  `PanelContacts.vue` (self-wrapped), `PanelOrders.vue` (real `simpart-orders`
  only, never seeded; reorder via `addToCart`), `PanelAddresses.vue`,
  `PanelBookmarks.vue`, `PanelMessages.vue`, `PanelTickets.vue` (new ticket:
  title, section, department, text, file ≤10MB), `PanelVisits.vue`,
  `PanelWallet.vue` (demo top-up, no real payment), `PanelNotifications.vue`
  (mark-all-read). Data: `src/data/panel.js` (localStorage stores, demo seeds
  on first use). Wired in `src/router.js` (`#/panel[/<section>]`) + `src/App.vue`
  (self-wrapped views mounted directly, plain sections wrapped in PanelLayout).
- BUYER-ONLY (user, 2026-12-05 19:43–19:44): NO listing/ad-posting, NO tariffs,
  NO store creation. `PostAdView.vue` DELETED from local tree + `post-ad` route
  + every «ثبت آگهی» link (header desktop + mobile, footer) removed 2026-12-05.
  NOTE: push-files cannot delete remote files — `PostAdView.vue` still exists
  on GitHub main until deleted via the browser route (same as CheckoutModal.vue).
- Known gap: reorder carries the final discounted price but not the
  `discountPct` line, so a reordered discounted item shows no discount line in
  the cart (price itself is exact).

## File ownership (NO two workers touch the same file)
- **A — shell**: `src/App.vue` (rewrite: header + routed `<component :is>` + footer +
  CartDrawer/TrackOrderModal + toast; keep theme toggle, cart, track,
  checkout flows working), `src/components/SiteHeader.vue` (rewrite rond-like),
  `src/components/SiteFooter.vue` (rewrite rond-like).
- **B — homepage**: `src/views/HomeView.vue` + `src/components/home/*.vue`
  (OperatorStrip, VitrinShowcase, SimResultsTable, SimFilterPanel, StatsBand,
  OperatorBands, FeaturedSellers, SimPacks, BlogPreview).
- **C — shops**: `src/views/SimShopView.vue`, `PhonesView.vue`, `AccessoriesView.vue`.
- **D — tools + landline + domain**: `src/views/PricingView.vue`, `DetectorView.vue`,
  `LandlineView.vue`, `DomainView.vue`.
- **E — blog + auth**: `src/views/BlogListView.vue`, `BlogArticleView.vue`,
  `AuthView.vue`. (`PostAdView.vue` DELETED 2026-12-05 — buyer-only panel,
  user confirmed; see panel section above.)
- **NOBODY touches**: `src/style.css`, `src/data/store.js`, `src/data/cart.js`,
  `src/data/auth.js`, `src/router.js`, `src/main.js`, `vite.config.js`, `index.html`,
  `HeroSlider.vue`, `CartDrawer.vue`, `TrackOrderModal.vue`,
  `ProductCard.vue`, `PhoneCard.vue`, `SimPartLogo.vue`, `ProductsSection.vue`,
  `OperatorsSection.vue` (old sections stay unused; do not delete).
- **main.js**: A must add `initRouter()` call (import from `./router.js`) — A owns
  this one-line edit; nobody else touches main.js.

## Rules for every worker
1. Vue 3 SFC only (`<script setup>`). ZERO React. No new npm dependencies.
2. Persian UI 100% — no English words in visible UI (brand/proper nouns, model
   names like "Galaxy A55 5G", and `dir="ltr"` numbers are OK).
3. All styles SCOPED inside your own `.vue` files; reuse existing `style.css`
   classes/vars where they fit (`--rond-*`, `--accent-*`, `.container`, `.section`,
   `.product-grid`, `.product-card`, `.add-cart-btn`, `.section-head`, `.grad`).
4. NO horizontal overflow at 1919 / 886 / 360 (rond itself overflows — do NOT copy
   that defect). Test with your build: `max-width: 100%`, no fixed wide widths.
5. Dark + light themes must both look right (use `var(--bg)`, `var(--text)`,
   `var(--surface)`, `var(--border)`, `var(--muted)` — never hard-code white/black
   for surfaces/text). Rond palette vars are theme-independent accents.
6. Every link/button navigates via the router (`go()` / `link()` from `../router.js`,
   or plain `<a :href="link('/sim/mci')">`). Never `window.location =` to an external URL.
7. Cart actions use `addToCart` from `../data/cart.js` with the same key scheme
   (`sim-<id>`, `phone-<id>`, `acc-<id>`, `pack-<id>`, `landline-<id>`, `domain-<id>`).
8. Verify with an isolated build (do NOT run plain `npm run build` — parallel
   workers share `dist/`): `npx vite build --outDir /tmp/simpart-build-<you>`.
   Fix all errors. Report the exact build result.
9. Do NOT push to GitHub, do NOT touch `dist/`, do NOT edit files outside your
   ownership. If the contract is wrong or a shared file must change, say so in
   your report — do not improvise cross-file edits.
10. Keep it honest: in your final report list what you built, what you could NOT
    verify, and any deviations from this contract.

## ADMIN DELIVERED + LIVE (2026-12-05 ~23:xx, coordinator integration + parent live check)
- Frontend pushed: main `c3187fc9` (35 files, SHA-verified 35/35) + fix commit
  `e49ae0da` (src/data/campaigns.js, SHA-verified 1/1); gh-pages `bb1ca89a`
  (bundle index-C0ImPUqv.js) + fix deploy `c3046d58` (bundle
  index-CVHI18CP.js, SHA-verified 2/2). Live demo serves index-CVHI18CP.js.
  Backend staging: full suite 213 passed / 1129 assertions (0 failed) — the
  one failing test (AdminCatalogTest sims-list-includes-sold-sims) was a TEST
  bug: the list orders newest-first with 15/page and 40 seeded SIMs, so the
  oldest SIM sits on page 3; the test now requests ?per_page=50. The admin
  list correctly includes sold (is_available=false) SIMs — no default
  availability filter. Backend PUSHED 2026-12-06 to branch
  `backend/laravel-scaffold` (commits a585bd53 + dc85741f, SHA-verified
  8/8; full suite re-run green 213/1129 on a fresh PHP 8.3.6 +
  MariaDB 10.11.14 install).
- Coordinator live check (own Playwright probes, deployed demo): Probe A
  55/55 (login, dashboard widgets toggle/reorder/resize S→L + chart type/range
  + persist after reload, all 11 sections, order status change, postal label,
  viewer blocked from settings/catalog-add, 1919 dark + 360 light, 0 console
  errors); Probe B 28/28 (category create, campaign create, festival banner on
  home, group create, user register, assign via «مشاهده» detail dropdown,
  group-targeted campaign, order as VIP user with 20% group discount verified
  in numbers: 38,500,000 − 7,700,000 = 30,800,000 payable, SP- order placed,
  builder: 15 palette blocks, 2-col section, 3 blocks dropped, settings panel,
  device switch phone, publish, public #/p/test-builder renders, homepage
  banner edit shows on home); Probe C 15/20 (manifest 200 + valid JSON,
  SW active, offline reload serves cached shell, back-online recovery, light
  theme 1919, phone 360, 0 console errors). Manager + support logins verified
  (dashboard + orders 8 rows, settings hidden from nav).
- BUG FOUND + FIXED BY COORDINATOR IN LIVE CHECK: `src/data/campaigns.js`
  `loadGroups()` cached the group list in a module-level `groupsCache` that
  was never invalidated — groups created after the first campaigns visit never
  appeared in the campaign target dropdown until a full page reload. Fix: no
  cache, `listGroups()` read fresh from localStorage every call (commit
  e49ae0da, re-probed: new group appears in #c-group options on revisit).
- HONEST GAPS (not fixed, not hidden): (1) PWA icons 192/512/maskable/Apple
  touch are 404 on the live demo — PNG binaries cannot go through push-files
  (UTF-8 only); they need the BROWSER route upload to main public/icons/ AND
  gh-pages icons/. Until then the manifest references missing icons and the
  browser install prompt cannot fire (InstallBanner wiring IS in code and
  mounted in App.vue; SW registers fine). (2) SW update-toast path not
  triggerable live without a second SW version — code-verified only.
  (3) Label print output itself (window.print dialog) not exercised in a real
  browser — content/layout verified, @media print + @page rules verified in
  the bundle. (4) Demo-first: admin is localStorage mock; NO API wiring to
  the Laravel backend yet (later task, only when Reza asks). (5) Old gh-pages
  bundles orphaned (index-Ue6n0aag.js, index-BpY3j32m.js, index-BeIgY9Cg.js,
  index-DRSMMq_i.js, index-C0ImPUqv.js) — harmless, browser-route cleanup
  only. (6) AdminLogin shows the demo credential as a hint — demo-only,
  remove before any real deployment. (7) BE-AUTH's inactive-admin hardening
  (live tokens of deactivated admins rejected 403) — CONFIRMED KEEP by
  the user 2026-12-06 08:34 («تایید میکنم»); nothing reverted.
  (8) Seed orders span only the last 3 days (weekly/monthly charts mostly
  zeros); seed order SP-159826 has a 120,000 payable/items inconsistency;
  user seeds carry no join dates; ticket «کاربر» shows «—» (panel tickets
  carry no user/mobile); catalog stock shows «—» until an admin sets one.
  (9) Backend LAYOUT.md's "No admin side" line — FIXED in the push
  (LAYOUT.md updated 2026-12-06, pushed with the tree).

## SESSIONS (TELEGRAM-STYLE ACTIVE SESSIONS) — DELIVERED 2026-12-06
- Ordered 2026-12-06 09:43 («نشست های فعال تلگرام رو دیدی؟ اونطوری» — BOTH admin-side + user-side, Telegram-style).
- Backend (branch `backend/laravel-scaffold`): `active_sessions` table — token HASH only (sha256), never the raw token; device/platform parsed from User-Agent, IP, location ALWAYS null (no geo service in the project — never faked), logged_in_at + last_active_at throttled ~1/min (`UpdateSessionActivity` middleware on the api group). User endpoints: GET /auth/sessions, DELETE /auth/sessions/{id}, POST /auth/sessions/terminate-others. Admin endpoints (admin role ONLY — manager/support/viewer 403): GET /admin/sessions (filters user_id/q; mobile accepted and resolved server-side), DELETE /admin/sessions/{id}, POST /admin/sessions/terminate-user/{userId}; admin terminations audit-logged via the existing `admin.audit` middleware. Terminated token → 401 immediately. Full suite 242 passed / 1285 assertions (baseline 218/1140 + 24 new session tests).
- Frontend: buyer panel `#/panel/sessions` (`PanelSessions.vue` — «این دستگاه» badge on the current session, terminate one / terminate all others with inline confirm, 401 → login page) + admin `#/admin/sessions` (`AdminSessions.vue` — all users' sessions grouped by user, search + user filter, terminate one / all of a user; nav item hidden + denied block for non-admin roles). Static demo runs on mock data (localStorage); Laravel tree is API-backed behind `VITE_USE_API`.
- Coordinator live verification (API-mode serve, probe-sessions.mjs + probe-sessions2.mjs): register → 3 sessions → terminate-one → 401 → terminate-others → 401 (current survives) → admin terminate → 401; manager/viewer denied + API 403; 1919 dark + 360 light, no overflow, zero console errors. First run 42/46 — the 4 failures were probe bugs (wrong target card + reused mobile), re-proven 13/13 in the focused re-probe.
- Honest gaps: location always «نامشخص» (no geo service); admin list shows USER sessions only (admin sessions are recorded but not listed); device labels are heuristic UA parsing (unknown UA → «دستگاه نامشخص»); admin view uses `window.confirm` for per-row terminate (buyer view uses inline confirm).
