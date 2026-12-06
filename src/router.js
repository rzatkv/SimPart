// Tiny hash router for the SimPart static demo (no dependency).
// Routes (all user-facing, plus admin):
//   '' | '/'                    -> home
//   '/sim'                     -> sim shop (all SIMs)
//   '/sim/:operator'           -> sim shop filtered by operator key
//   '/sim/:operator/:prefix'   -> sim shop filtered by operator + prefix
//   '/sim/:operator/:prefix/:digit' -> + ending digit filter (0-9)
//   '/phones'                  -> phones shop
//   '/accessories'             -> accessories shop
//   '/landline'                -> landline numbers
//   '/domain'                  -> domains
//   '/pricing'                 -> SIM pricing guide
//   '/detector'                -> rand-type detector
//   '/blog'                    -> blog list
//   '/blog/:slug'              -> blog article
//   '/login'                   -> login / register
//   '/panel'                   -> user panel dashboard (buyer only)
//   '/panel/<section>'         -> panel section (profile, change-password,
//                                 contacts, bookmarks, messages, tickets,
//                                 visits, orders, addresses, wallet,
//                                 notifications, sessions)
//   '/admin'                   -> admin dashboard (login gate)
//   '/admin/login'             -> admin login
//   '/admin/<section>'         -> admin section (orders, catalog, users,
//                                 tickets, wallet, content, settings,
//                                 categories, campaigns, pages, groups)
//   '/admin/pages/<id>'        -> page builder (admin-builder)
//   '/admin/orders/<code>/label' -> printable postal label for an order
//   '/p/<slug>'                -> public landing page (page builder)
import { ref } from 'vue'

export const route = ref({ name: 'home', params: {}, path: '/' })

export function parseHash(hash) {
  const raw = String(hash || '').replace(/^#/, '') || '/'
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

export function go(path) {
  const target = path.startsWith('/') ? path : `/${path}`
  if (window.location.hash === `#${target}`) {
    route.value = parseHash(`#${target}`)
    return
  }
  window.location.hash = target
}

export function link(path) {
  return `#${path.startsWith('/') ? path : `/${path}`}`
}

export function initRouter() {
  const apply = () => {
    route.value = parseHash(window.location.hash)
    window.scrollTo({ top: 0, behavior: 'instant' in window ? 'instant' : 'auto' })
  }
  window.addEventListener('hashchange', apply)
  apply()
}
