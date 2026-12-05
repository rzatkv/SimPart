# SimPart rond-like rebuild — WORK CONTRACT (2026-12-05)

Reza ordered: rebuild SimPart's user-facing template to CLOSELY resemble rond.ir,
keeping HIS hero slider. User-side ONLY. **VueJS ONLY — zero React anywhere.**
No admin side. No backend (static demo; client-side localStorage like the
existing cart/orders). No user panel yet (Reza will provide a rond.ir account
first — DO NOT build panel pages).

## What already exists — DO NOT break
- `~/workspace/simpart/` — Vite + Vue 3 static app, base `/SimPart/`, demo
  https://rzatkv.github.io/SimPart/
- `src/App.vue` (single-page sections), `src/main.js`, `src/style.css` (848 lines,
  glass magenta→violet, dark/light themes via `html[data-theme]`, Vazirmatn font),
  `src/fonts.css`, `index.html` (fa, RTL)
- `src/components/HeroSlider.vue` — hero slider: VIDEO FIRST, swipe/drag, auto-advance,
  3 slides (video + 2 photos). **DO NOT MODIFY.** HomeView imports it as-is.
- `src/components/CartDrawer.vue`, `CheckoutModal.vue`, `TrackOrderModal.vue` —
  cart + checkout + SP- tracking (localStorage `simpart-cart` / `simpart-orders`).
  **DO NOT MODIFY.** App.vue keeps rendering them.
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

## File ownership (NO two workers touch the same file)
- **A — shell**: `src/App.vue` (rewrite: header + routed `<component :is>` + footer +
  CartDrawer/CheckoutModal/TrackOrderModal + toast; keep theme toggle, cart, track,
  checkout flows working), `src/components/SiteHeader.vue` (rewrite rond-like),
  `src/components/SiteFooter.vue` (rewrite rond-like).
- **B — homepage**: `src/views/HomeView.vue` + `src/components/home/*.vue`
  (OperatorStrip, VitrinShowcase, SimResultsTable, SimFilterPanel, StatsBand,
  OperatorBands, FeaturedSellers, SimPacks, BlogPreview).
- **C — shops**: `src/views/SimShopView.vue`, `PhonesView.vue`, `AccessoriesView.vue`.
- **D — tools + landline + domain**: `src/views/PricingView.vue`, `DetectorView.vue`,
  `LandlineView.vue`, `DomainView.vue`.
- **E — blog + post-ad + auth**: `src/views/BlogListView.vue`, `BlogArticleView.vue`,
  `PostAdView.vue`, `AuthView.vue`.
- **NOBODY touches**: `src/style.css`, `src/data/store.js`, `src/data/cart.js`,
  `src/data/auth.js`, `src/router.js`, `src/main.js`, `vite.config.js`, `index.html`,
  `HeroSlider.vue`, `CartDrawer.vue`, `CheckoutModal.vue`, `TrackOrderModal.vue`,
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
