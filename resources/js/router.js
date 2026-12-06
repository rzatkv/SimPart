// SimPart router — Inertia shim (Step 5 cutover).
//
// The hash router is gone: URLs are real paths served by Laravel
// (routes/web.php resolves them to { routeName, params } and Inertia
// renders the single App page with those as props). This module keeps
// the exact same exports (`route`, `go`, `link`, `parseHash`) so all
// 26 call sites across views/components keep working unchanged:
//
//   - `route` — a ref kept in sync with the Inertia page props by
//     App.vue (watch on props) and by app.js (initial page).
//   - `go(path)` — Inertia visit (no hash, no full reload); same-path
//     navigation re-syncs locally without a network round trip.
//   - `link(path)` — plain path (was `#${path}`); hrefs now work even
//     without JS (full page load, server renders the same page).
//   - `parseHash` / `parsePath` — kept for parity with the old router
//     and for the same-path shortcut; the server-side twin lives in
//     App\Support\FrontendRoute (keep both in sync).
import { ref } from 'vue'
import { router as inertiaRouter } from '@inertiajs/vue3'

export const route = ref({ name: 'home', params: {}, path: '/' })

export function parsePath(rawPath) {
  const raw = String(rawPath || '').replace(/^#/, '') || '/'
  const parts = raw.split('/').filter(Boolean)
  if (parts.length === 0) return { name: 'home', params: {}, path: '/' }
  const [first, second, third, fourth] = parts
  if (first === 'sim') {
    if (!second) return { name: 'sim', params: {}, path: '/sim' }
    const params = { operator: second }
    if (third) params.prefix = third
    if (fourth) params.digit = fourth
    return { name: 'sim', params, path: raw }
  }
  if (first === 'blog' && second) return { name: 'blog-article', params: { slug: second }, path: raw }
  if (first === 'panel') {
    const sections = ['profile', 'change-password', 'contacts', 'bookmarks', 'messages', 'tickets', 'visits', 'orders', 'addresses', 'wallet', 'notifications', 'sessions']
    if (!second) return { name: 'panel', params: { section: '' }, path: '/panel' }
    if (sections.includes(second)) return { name: 'panel', params: { section: second }, path: raw }
    return { name: 'panel', params: { section: '' }, path: '/panel' }
  }
  if (first === 'admin') {
    const sections = ['orders', 'catalog', 'users', 'tickets', 'wallet', 'content', 'settings', 'categories', 'campaigns', 'pages', 'groups', 'sessions']
    if (!second) return { name: 'admin', params: { section: '' }, path: '/admin' }
    if (second === 'login') return { name: 'admin-login', params: {}, path: raw }
    if (second === 'orders' && third && fourth === 'label') return { name: 'admin-label', params: { code: third }, path: raw }
    if (second === 'pages' && third) return { name: 'admin-builder', params: { pageId: third }, path: raw }
    if (sections.includes(second)) return { name: 'admin', params: { section: second }, path: raw }
    return { name: 'admin', params: { section: '' }, path: '/admin' }
  }
  if (first === 'p' && second) return { name: 'landing', params: { slug: second }, path: raw }
  const known = ['phones', 'accessories', 'cart', 'checkout', 'landline', 'domain', 'pricing', 'detector', 'blog', 'login']
  if (known.includes(first)) return { name: first, params: {}, path: raw }
  return { name: 'home', params: {}, path: '/' }
}

// Back-compat alias: the old router parsed `window.location.hash`.
export const parseHash = parsePath

// Called by App.vue (props watcher) and app.js (initial page) whenever
// Inertia delivers new page props.
export function syncRoute(name, params, path) {
  route.value = { name: name || 'home', params: params || {}, path: path || '/' }
}

export function go(path) {
  const target = path.startsWith('/') ? path : `/${path}`
  if (route.value.path === target) {
    const parsed = parsePath(target)
    syncRoute(parsed.name, parsed.params, parsed.path)
    window.scrollTo({ top: 0, behavior: 'auto' })
    return
  }
  inertiaRouter.visit(target)
}

export function link(path) {
  return path.startsWith('/') ? path : `/${path}`
}
