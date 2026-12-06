// Admin demo data layer for the SimPart admin panel (static demo — no backend).
// Demo-first: everything persists in localStorage. Real user data (orders,
// users, tickets, wallet) is read from the same keys the user panel uses;
// demo seed rows are marked demo:true and are never written to those keys.
// Other admin agents code against this API, never raw localStorage for admin state.
import { ref } from 'vue'
import { faDigits, faPrice, PRODUCTS, PHONES, ACCESSORIES, SIM_PACKS, SLIDES, BLOG_POSTS } from './store.js'
import { normalizeCode, toEnDigits } from './cart.js'
import { go } from '../router.js'
import { USE_API, apiFetch, getAdminToken, setAdminToken } from './api.js'

export { faDigits, faPrice }

const ADMIN_KEY = 'simpart-admin'
const ORDER_STATUS_KEY = 'simpart-admin-order-status'
const CATALOG_KEY = 'simpart-admin-catalog'
const USER_STATUS_KEY = 'simpart-admin-user-status'
const CONTENT_KEY = 'simpart-admin-content'
const SETTINGS_KEY = 'simpart-admin-settings'
const ORDERS_KEY = 'simpart-orders'
const USERS_KEY = 'simpart-users'
const TICKETS_KEY = 'simpart-tickets'
const WALLET_KEY = 'simpart-wallet'
const TRANSACTIONS_KEY = 'simpart-transactions'

function load(key, fallback) {
  try {
    const raw = localStorage.getItem(key)
    if (raw === null || raw === undefined) return fallback
    return JSON.parse(raw)
  } catch {
    return fallback
  }
}

function save(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value))
  } catch {
    /* storage unavailable — admin data lives for this session only */
  }
}

function faDate(daysAgo = 0) {
  return new Date(Date.now() - daysAgo * 86400000).toLocaleDateString('fa-IR')
}

function isoDate(daysAgo = 0) {
  return new Date(Date.now() - daysAgo * 86400000).toISOString()
}

function uid(prefix = 'a') {
  return `${prefix}${Date.now().toString(36)}${Math.random().toString(36).slice(2, 7)}`
}

// ---- Auth ----
export const ADMIN_ACCOUNTS = [
  { email: 'admin@simpart.local', password: 'admin1234', name: 'مدیر کل', role: 'admin' },
  { email: 'manager@simpart.local', password: 'manager1234', name: 'مدیر', role: 'manager' },
  { email: 'support@simpart.local', password: 'support1234', name: 'پشتیبان', role: 'support' },
  { email: 'viewer@simpart.local', password: 'viewer1234', name: 'بیننده', role: 'viewer' },
]

export const ROLE_LABELS = {
  admin: 'مدیر کل',
  manager: 'مدیر',
  support: 'پشتیبان',
  viewer: 'بیننده',
}

export function roleLabel(role) {
  return ROLE_LABELS[role] || 'مدیر'
}

function readSessionStorage() {
  try {
    const raw = sessionStorage.getItem(ADMIN_KEY)
    return raw ? JSON.parse(raw) : null
  } catch {
    return null
  }
}

export function getStoredAdmin() {
  const stored = load(ADMIN_KEY, null) || readSessionStorage()
  if (!stored || !stored.email || !stored.role) return null
  const account = ADMIN_ACCOUNTS.find((a) => a.email === stored.email)
  if (!account) return null
  return { email: account.email, name: account.name, role: account.role }
}

export const currentAdmin = ref(getStoredAdmin())

// App boot (API mode): a saved admin token re-validates against
// /admin/me. A dead token (or a deactivated admin → 403, BE-AUTH rule)
// signs the admin out instead of leaving a stale session.
export async function restoreAdminSession() {
  const token = getAdminToken()
  if (!token) return
  const res = await apiFetch('/admin/me', { token })
  if (res.ok && res.data && res.data.admin) {
    const admin = { email: res.data.admin.email, name: res.data.admin.name, role: res.data.admin.role }
    currentAdmin.value = admin
    try {
      localStorage.setItem(ADMIN_KEY, JSON.stringify(admin))
    } catch {
      /* storage unavailable */
    }
  } else {
    setAdminToken(null)
    adminLogout()
  }
}

// Returns { ok: true, admin } or { ok: false, error } — error is Persian.
// Async: in API mode the login goes through POST /api/v1/admin/login
// (same 4 seeded accounts, same passwords as the demo list below).
// Admin DATA (orders, catalog, users, tickets, wallet, content) stays
// on the local demo layer in Step 5 — only auth is API-backed; the
// admin resource endpoints are wired in Step 6.
export async function adminLogin({ email, password, remember = true }) {
  const cleanEmail = String(email || '').trim().toLowerCase()
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cleanEmail)) return { ok: false, error: 'ایمیل معتبر نیست.' }
  if (USE_API) {
    const res = await apiFetch('/admin/login', { method: 'POST', body: { email: cleanEmail, password: String(password || '') } })
    if (!res.ok) return { ok: false, error: res.error }
    const admin = { email: res.data.admin.email, name: res.data.admin.name, role: res.data.admin.role }
    setAdminToken(res.data.token)
    try {
      if (remember) {
        localStorage.setItem(ADMIN_KEY, JSON.stringify(admin))
        sessionStorage.removeItem(ADMIN_KEY)
      } else {
        sessionStorage.setItem(ADMIN_KEY, JSON.stringify(admin))
        localStorage.removeItem(ADMIN_KEY)
      }
    } catch {
      /* storage unavailable */
    }
    currentAdmin.value = admin
    return { ok: true, admin }
  }
  const account = ADMIN_ACCOUNTS.find((a) => a.email === cleanEmail)
  if (!account) return { ok: false, error: 'با این ایمیل حسابی ثبت نشده است.' }
  if (account.password !== String(password || '')) return { ok: false, error: 'رمز عبور اشتباه است.' }
  const admin = { email: account.email, name: account.name, role: account.role }
  try {
    if (remember) {
      localStorage.setItem(ADMIN_KEY, JSON.stringify(admin))
      sessionStorage.removeItem(ADMIN_KEY)
    } else {
      sessionStorage.setItem(ADMIN_KEY, JSON.stringify(admin))
      localStorage.removeItem(ADMIN_KEY)
    }
  } catch {
    /* storage unavailable */
  }
  currentAdmin.value = admin
  return { ok: true, admin }
}

export async function adminLogout() {
  if (USE_API) {
    const token = getAdminToken()
    if (token) {
      try {
        await apiFetch('/admin/logout', { method: 'POST', token })
      } catch {
        /* logout is local even if the revoke call fails */
      }
    }
    setAdminToken(null)
  }
  currentAdmin.value = null
  try {
    localStorage.removeItem(ADMIN_KEY)
    sessionStorage.removeItem(ADMIN_KEY)
  } catch {
    /* storage unavailable */
  }
}

// ---- Roles / permissions ----
const ROLE_PERMS = {
  admin: ['dashboard', 'orders.view', 'orders.edit', 'catalog.edit', 'users.view', 'users.edit', 'tickets.view', 'tickets.reply', 'wallet.view', 'content.edit', 'settings.edit'],
  manager: ['dashboard', 'orders.view', 'orders.edit', 'catalog.edit', 'users.view', 'tickets.view', 'tickets.reply', 'wallet.view', 'content.edit'],
  support: ['dashboard', 'orders.view', 'users.view', 'tickets.view', 'tickets.reply'],
  viewer: ['dashboard', 'orders.view', 'users.view', 'tickets.view', 'wallet.view'],
}

export function canAdmin(perm) {
  const admin = currentAdmin.value || getStoredAdmin()
  if (!admin) return false
  return (ROLE_PERMS[admin.role] || []).includes(perm)
}

// ---- Orders ----
export const ORDER_STATUSES = ['ثبت شده', 'در حال آماده‌سازی', 'ارسال شده', 'تحویل شده', 'لغو شده']

const ORDER_SEEDS = [
  {
    code: 'SP-385434', demo: true, status: 'تحویل شده', dateFa: faDate(1), dateIso: isoDate(1),
    total: 2450000, discount: 0, shipping: 39000, payable: 2489000, promoCode: '',
    deliverySlot: 'فردا، ساعت ۹ تا ۱۲',
    customer: { name: 'علی رضایی', mobile: '09121234567', province: 'تهران', city: 'تهران', address: 'خیابان ولیعصر، پلاک ۱۲، واحد ۳', postalCode: '1511943111' },
    items: [{ key: 'sim-1', kind: 'sim', title: '۰۹۱۲ ۳۴۵ ۶۷۸۹', subtitle: 'همراه اول — دائمی', price: 2450000, qty: 1 }],
  },
  {
    code: 'SP-402178', demo: true, status: 'ارسال شده', dateFa: faDate(0), dateIso: isoDate(0),
    total: 21500000, discount: 0, shipping: 0, payable: 21500000, promoCode: '',
    deliverySlot: 'فردا، ساعت ۱۲ تا ۱۵',
    customer: { name: 'سارا محمدی', mobile: '09351234567', province: 'اصفهان', city: 'اصفهان', address: 'خیابان چهارباغ، کوچه گلستان، پلاک ۸', postalCode: '8136834591' },
    items: [{ key: 'phone-a55', kind: 'phone', title: 'Galaxy A55 5G', subtitle: 'سامسونگ', price: 21500000, qty: 1 }],
  },
  {
    code: 'SP-518903', demo: true, status: 'در حال آماده‌سازی', dateFa: faDate(0), dateIso: isoDate(0),
    total: 12000000, discount: 1200000, shipping: 0, payable: 10800000, promoCode: 'SIMPART10',
    deliverySlot: 'پس‌فردا، ساعت ۹ تا ۱۲',
    customer: { name: 'محمد حسینی', mobile: '09201234567', province: 'فارس', city: 'شیراز', address: 'بلوار زند، مجتمع تجاری ستاره، طبقه دوم', postalCode: '7134845210' },
    items: [{ key: 'sim-3', kind: 'sim', title: '۰۹۱۲ ۱۱۱ ۲۲۳۳', subtitle: 'همراه اول — دائمی، رند', price: 12000000, qty: 1 }],
  },
  {
    code: 'SP-294651', demo: true, status: 'ثبت شده', dateFa: faDate(0), dateIso: isoDate(0),
    total: 14800000, discount: 0, shipping: 0, payable: 14800000, promoCode: '',
    deliverySlot: 'فردا، ساعت ۱۵ تا ۱۸',
    customer: { name: 'مریم کریمی', mobile: '09123456789', province: 'تهران', city: 'کرج', address: 'میدان آزادی، خیابان بهار، پلاک ۴۵', postalCode: '3145839217' },
    items: [{ key: 'phone-rn13pro', kind: 'phone', title: 'Redmi Note 13 Pro', subtitle: 'شیائومی', price: 14800000, qty: 1 }],
  },
  {
    code: 'SP-671240', demo: true, status: 'لغو شده', dateFa: faDate(2), dateIso: isoDate(2),
    total: 890000, discount: 0, shipping: 39000, payable: 929000, promoCode: '',
    deliverySlot: 'فردا، ساعت ۹ تا ۱۲',
    customer: { name: 'رضا احمدی', mobile: '09011234567', province: 'خراسان رضوی', city: 'مشهد', address: 'بلوار وکیل‌آباد، پلاک ۲۱۰', postalCode: '9177834562' },
    items: [{ key: 'sim-2', kind: 'sim', title: '۰۹۳۵ ۱۲۳ ۴۵۶۷', subtitle: 'ایرانسل — دائمی', price: 890000, qty: 1 }],
  },
  {
    code: 'SP-830517', demo: true, status: 'تحویل شده', dateFa: faDate(3), dateIso: isoDate(3),
    total: 7900000, discount: 0, shipping: 0, payable: 7900000, promoCode: '',
    deliverySlot: 'پس‌فردا، ساعت ۱۵ تا ۱۸',
    customer: { name: 'فاطمه موسوی', mobile: '09191112233', province: 'گیلان', city: 'رشت', address: 'خیابان مطهری، کوچه نسترن، پلاک ۱۷', postalCode: '4138745093' },
    items: [{ key: 'pack-pk1', kind: 'pack', title: 'پک سیم‌کارت رند همراه اول 0912', subtitle: '۴ شماره رند', price: 7900000, qty: 1 }],
  },
  {
    code: 'SP-159826', demo: true, status: 'ارسال شده', dateFa: faDate(1), dateIso: isoDate(1),
    total: 1850000, discount: 185000, shipping: 0, payable: 1665000, promoCode: 'WELCOME5',
    deliverySlot: 'فردا، ساعت ۱۲ تا ۱۵',
    customer: { name: 'امیر قاسمی', mobile: '09361234567', province: 'مازندران', city: 'ساری', address: 'خیابان فرهنگ، پلاک ۳۳، واحد ۵', postalCode: '4816742098' },
    items: [
      { key: 'acc-7', kind: 'accessory', title: 'هندزفری بلوتوثی', subtitle: 'شیائومی', price: 1450000, qty: 1 },
      { key: 'acc-3', kind: 'accessory', title: 'گلس سرامیکی تمام‌چسب', subtitle: 'عمومی', price: 280000, qty: 1 },
    ],
  },
  {
    code: 'SP-746392', demo: true, status: 'در حال آماده‌سازی', dateFa: faDate(0), dateIso: isoDate(0),
    total: 38500000, discount: 0, shipping: 0, payable: 38500000, promoCode: '',
    deliverySlot: 'پس‌فردا، ساعت ۹ تا ۱۲',
    customer: { name: 'نرگس صادقی', mobile: '09151112233', province: 'آذربایجان شرقی', city: 'تبریز', address: 'خیابان شریعتی، مجتمع الماس، طبقه سوم', postalCode: '5138764021' },
    items: [{ key: 'phone-ip13', kind: 'phone', title: 'iPhone 13', subtitle: 'اپل', price: 38500000, qty: 1 }],
  },
]

function loadRealOrders() {
  const orders = load(ORDERS_KEY, [])
  return Array.isArray(orders) ? orders : []
}

function applySeedStatusOverrides(orders) {
  const overrides = load(ORDER_STATUS_KEY, {})
  if (!overrides || typeof overrides !== 'object') return orders
  return orders.map((o) => {
    if (o.demo && overrides[o.code]) return { ...o, status: overrides[o.code] }
    return o
  })
}

export function listAdminOrders() {
  const real = loadRealOrders().map((o) => ({ ...o, demo: false }))
  const seeds = applySeedStatusOverrides(ORDER_SEEDS.map((o) => ({ ...o })))
  const all = [...real, ...seeds]
  all.sort((a, b) => String(b.dateIso || '').localeCompare(String(a.dateIso || '')))
  return all
}

export function getAdminOrder(code) {
  const normalized = normalizeCode(code)
  if (!normalized) return null
  return listAdminOrders().find((o) => o.code === normalized) || null
}

// Real orders: update the simpart-orders store. Seed orders: status override key.
export function updateAdminOrderStatus(code, status) {
  if (!ORDER_STATUSES.includes(status)) return false
  const normalized = normalizeCode(code)
  if (!normalized) return false
  const real = loadRealOrders()
  const i = real.findIndex((o) => o.code === normalized)
  if (i >= 0) {
    real[i] = { ...real[i], status }
    save(ORDERS_KEY, real)
    return true
  }
  if (ORDER_SEEDS.some((o) => o.code === normalized)) {
    const overrides = load(ORDER_STATUS_KEY, {})
    overrides[normalized] = status
    save(ORDER_STATUS_KEY, overrides)
    return true
  }
  return false
}

// ---- Catalog ----
const CATALOG_BASE = {
  sim: () => PRODUCTS.map((p) => ({ ...p })),
  phone: () => PHONES.map((p) => ({ ...p })),
  accessory: () => ACCESSORIES.map((p) => ({ ...p })),
  pack: () => SIM_PACKS.map((p) => ({ ...p })),
}

function loadCatalogOverrides() {
  const raw = load(CATALOG_KEY, {})
  return raw && typeof raw === 'object' ? raw : {}
}

export function listAdminCatalog(kind) {
  const base = CATALOG_BASE[kind] ? CATALOG_BASE[kind]() : []
  const overrides = loadCatalogOverrides()[kind] || { deleted: [], upserted: [] }
  const deleted = new Set(overrides.deleted || [])
  const upserted = overrides.upserted || []
  const byId = new Map()
  base.forEach((item) => {
    if (!deleted.has(String(item.id))) byId.set(String(item.id), { ...item })
  })
  upserted.forEach((item) => byId.set(String(item.id), { ...item }))
  return [...byId.values()]
}

export function saveAdminCatalogItem(kind, item) {
  if (!CATALOG_BASE[kind]) return null
  const overrides = loadCatalogOverrides()
  const slot = overrides[kind] || { deleted: [], upserted: [] }
  const saved = { ...item }
  if (saved.id === undefined || saved.id === null || saved.id === '') saved.id = `admin-${Date.now()}`
  // Keep the caller's id type (base items have numeric ids); all matching
  // elsewhere compares String(id) on both sides.
  const i = slot.upserted.findIndex((x) => String(x.id) === saved.id)
  if (i >= 0) slot.upserted[i] = saved
  else slot.upserted.push(saved)
  slot.deleted = (slot.deleted || []).filter((id) => String(id) !== saved.id)
  overrides[kind] = slot
  save(CATALOG_KEY, overrides)
  return saved
}

export function deleteAdminCatalogItem(kind, id) {
  if (!CATALOG_BASE[kind]) return false
  const overrides = loadCatalogOverrides()
  const slot = overrides[kind] || { deleted: [], upserted: [] }
  const idStr = String(id)
  const wasUpserted = slot.upserted.some((x) => String(x.id) === idStr)
  slot.upserted = slot.upserted.filter((x) => String(x.id) !== idStr)
  const isBase = CATALOG_BASE[kind]().some((x) => String(x.id) === idStr)
  if (isBase && !slot.deleted.includes(idStr)) slot.deleted.push(idStr)
  overrides[kind] = slot
  save(CATALOG_KEY, overrides)
  return wasUpserted || isBase
}

// ---- Users ----
const USER_SEEDS = [
  { name: 'علی رضایی', mobile: '09121234567', email: 'ali@example.com', province: 'تهران', city: 'تهران', accountType: 'individual', demo: true },
  { name: 'سارا محمدی', mobile: '09351234567', email: 'sara@example.com', province: 'اصفهان', city: 'اصفهان', accountType: 'individual', demo: true },
  { name: 'محمد حسینی', mobile: '09201234567', email: '', province: 'فارس', city: 'شیراز', accountType: 'individual', demo: true },
  { name: 'شرکت آریا تجارت', mobile: '09123456789', email: 'info@aria.example.com', province: 'تهران', city: 'تهران', accountType: 'legal', demo: true },
  { name: 'مریم کریمی', mobile: '09123456780', email: 'maryam@example.com', province: 'البرز', city: 'کرج', accountType: 'individual', demo: true },
  { name: 'رضا احمدی', mobile: '09011234567', email: '', province: 'خراسان رضوی', city: 'مشهد', accountType: 'individual', demo: true },
]

export function listAdminUsers() {
  const stored = load(USERS_KEY, [])
  const real = (Array.isArray(stored) ? stored : []).map((u) => ({ ...u, demo: false }))
  const overrides = load(USER_STATUS_KEY, {})
  const applyActive = (u) => ({ ...u, active: overrides[u.mobile] === undefined ? true : Boolean(overrides[u.mobile]) })
  const seeds = USER_SEEDS.map((u) => applyActive({ ...u }))
  const all = [...real.map(applyActive), ...seeds]
  const seen = new Set()
  return all.filter((u) => {
    if (seen.has(u.mobile)) return false
    seen.add(u.mobile)
    return true
  })
}

export function setAdminUserActive(mobile, active) {
  const clean = String(mobile || '').trim()
  if (!clean) return false
  const overrides = load(USER_STATUS_KEY, {})
  overrides[clean] = Boolean(active)
  save(USER_STATUS_KEY, overrides)
  return true
}

// ---- Tickets ----
// Same store + shape as the user panel (panel.js): {id, title, section,
// department, text, fileName, status, dateFa, dateIso}. Admin statuses are
// stored in Persian; setAdminTicketStatus also accepts open/answered/closed.
export const TICKET_STATUS_MAP = {
  open: 'باز',
  answered: 'پاسخ داده شده',
  closed: 'بسته شده',
  'باز': 'باز',
  'در حال بررسی': 'در حال بررسی',
  'پاسخ داده شده': 'پاسخ داده شده',
  'بسته شده': 'بسته شده',
}

export function listAdminTickets() {
  const stored = load(TICKETS_KEY, [])
  const list = Array.isArray(stored) ? stored : []
  return list.map((t) => ({ ...t, replies: Array.isArray(t.replies) ? t.replies.map((r) => ({ ...r })) : [] }))
}

export function replyAdminTicket(id, { text }) {
  const clean = String(text || '').trim()
  if (!clean) return null
  const stored = load(TICKETS_KEY, [])
  const list = Array.isArray(stored) ? stored : []
  const ticket = list.find((t) => String(t.id) === String(id))
  if (!ticket) return null
  const reply = { text: clean, by: 'پشتیبانی سیم‌پارت', dateFa: faDate(0), dateIso: isoDate(0) }
  ticket.replies = Array.isArray(ticket.replies) ? ticket.replies : []
  ticket.replies.push(reply)
  ticket.status = 'پاسخ داده شده'
  save(TICKETS_KEY, list)
  return reply
}

export function setAdminTicketStatus(id, status) {
  const mapped = TICKET_STATUS_MAP[status]
  if (!mapped) return false
  const stored = load(TICKETS_KEY, [])
  const list = Array.isArray(stored) ? stored : []
  const ticket = list.find((t) => String(t.id) === String(id))
  if (!ticket) return false
  ticket.status = mapped
  save(TICKETS_KEY, list)
  return true
}

// ---- Wallet ----
const WALLET_SEED = { cash: 250000, gift: 50000 }
const TRANSACTION_SEED = () => [
  { id: uid('t'), title: 'افزایش اعتبار کیف پول (پرداخت آنلاین)', amount: 250000, dateFa: faDate(1), dateIso: isoDate(1) },
  { id: uid('t'), title: 'هدیه ثبت‌نام', amount: 50000, dateFa: faDate(4), dateIso: isoDate(4) },
]

export function getAdminWallet() {
  const stored = load(WALLET_KEY, null)
  if (stored && typeof stored === 'object') {
    return { cash: Number(stored.cash || 0), gift: Number(stored.gift || 0) }
  }
  if (typeof stored === 'number') return { cash: stored, gift: 0 }
  save(WALLET_KEY, WALLET_SEED)
  return { ...WALLET_SEED }
}

export function listAdminWalletTransactions() {
  const stored = load(TRANSACTIONS_KEY, null)
  if (Array.isArray(stored) && stored.length > 0) return stored.map((t) => ({ ...t }))
  if (Array.isArray(stored) && stored.length === 0) return []
  const seed = TRANSACTION_SEED()
  save(TRANSACTIONS_KEY, seed)
  return seed.map((t) => ({ ...t }))
}

// ---- Content ----
function loadContentOverrides() {
  const raw = load(CONTENT_KEY, {})
  return raw && typeof raw === 'object' ? raw : {}
}

export function listAdminSlides() {
  const overrides = loadContentOverrides()
  if (Array.isArray(overrides.slides)) return overrides.slides.map((s, i) => ({ ...s, id: s.id || `slide-${i}` }))
  return SLIDES.map((s, i) => ({ ...s, id: `slide-${i}` }))
}

export function saveAdminSlide(item) {
  const overrides = loadContentOverrides()
  const slides = listAdminSlides()
  const saved = { ...item }
  if (!saved.id) saved.id = `admin-${Date.now()}`
  const i = slides.findIndex((s) => String(s.id) === String(saved.id))
  if (i >= 0) slides[i] = saved
  else slides.push(saved)
  overrides.slides = slides
  save(CONTENT_KEY, overrides)
  return saved
}

export function listAdminBlog() {
  const overrides = loadContentOverrides()
  if (Array.isArray(overrides.blog)) return overrides.blog.map((p) => ({ ...p }))
  return BLOG_POSTS.map((p) => ({ ...p }))
}

export function saveAdminBlog(item) {
  const overrides = loadContentOverrides()
  const posts = listAdminBlog()
  const saved = { ...item }
  if (!saved.id) saved.id = `admin-${Date.now()}`
  if (!saved.slug) saved.slug = `post-${Date.now().toString(36)}`
  const i = posts.findIndex((p) => String(p.id) === String(saved.id))
  if (i >= 0) posts[i] = saved
  else posts.push(saved)
  overrides.blog = posts
  save(CONTENT_KEY, overrides)
  return saved
}

// ---- Settings ----
export const DEFAULT_ADMIN_SETTINGS = {
  shippingFee: 39000,
  freeShippingMin: 1000000,
  promoCodes: [
    { code: 'SIMPART10', percent: 10 },
    { code: 'WELCOME5', percent: 5 },
  ],
  store: { name: 'سیم‌پارت', address: '', phone: '', postalCode: '' },
}

export function getAdminSettings() {
  const stored = load(SETTINGS_KEY, null)
  if (!stored || typeof stored !== 'object') return JSON.parse(JSON.stringify(DEFAULT_ADMIN_SETTINGS))
  return {
    shippingFee: Number(stored.shippingFee ?? DEFAULT_ADMIN_SETTINGS.shippingFee),
    freeShippingMin: Number(stored.freeShippingMin ?? DEFAULT_ADMIN_SETTINGS.freeShippingMin),
    promoCodes: Array.isArray(stored.promoCodes) ? stored.promoCodes.map((p) => ({ code: p.code, percent: Number(p.percent) || 0 })) : [...DEFAULT_ADMIN_SETTINGS.promoCodes],
    store: {
      name: stored.store?.name || DEFAULT_ADMIN_SETTINGS.store.name,
      address: stored.store?.address || '',
      phone: stored.store?.phone || '',
      postalCode: stored.store?.postalCode || '',
    },
  }
}

export function saveAdminSettings(s) {
  const next = {
    shippingFee: Number(s?.shippingFee ?? DEFAULT_ADMIN_SETTINGS.shippingFee),
    freeShippingMin: Number(s?.freeShippingMin ?? DEFAULT_ADMIN_SETTINGS.freeShippingMin),
    promoCodes: Array.isArray(s?.promoCodes) ? s.promoCodes.map((p) => ({ code: String(p.code || '').trim().toUpperCase(), percent: Number(p.percent) || 0 })).filter((p) => p.code) : [...DEFAULT_ADMIN_SETTINGS.promoCodes],
    store: {
      name: String(s?.store?.name || DEFAULT_ADMIN_SETTINGS.store.name),
      address: String(s?.store?.address || ''),
      phone: String(s?.store?.phone || ''),
      postalCode: String(s?.store?.postalCode || ''),
    },
  }
  save(SETTINGS_KEY, next)
  return next
}

// ---- Active sessions (admin only) ----
// API-backed when VITE_USE_API=true (GET /admin/sessions,
// DELETE /admin/sessions/{id}, POST /admin/sessions/terminate-user/{userId}).
// Flag-off falls back to the same local mock store as the static demo.
// Shape mirrors the API contract: {id, user:{id, name, mobile}, device,
// platform, ip_address, location, logged_in_at, last_active_at}.
// 401 UNAUTHENTICATED = the admin token was terminated: clear the token
// and send the admin to #/admin/login (real path /admin/login here).
// 403 FORBIDDEN = a non-admin role reached the endpoint: the view shows
// the access-denied state.
const SESSIONS_KEY = 'simpart-admin-sessions'

function isoHoursAgo(hours) {
  return new Date(Date.now() - hours * 3600000).toISOString()
}

const SESSION_SEEDS = [
  { id: 'sess-1', user: { id: 'user-1', name: 'علی رضایی', mobile: '09121234567' }, device: 'Galaxy A54 5G', platform: 'اندروید — کروم', ip_address: '5.160.24.31', location: 'تهران', logged_in_at: isoHoursAgo(26), last_active_at: isoHoursAgo(1) },
  { id: 'sess-2', user: { id: 'user-1', name: 'علی رضایی', mobile: '09121234567' }, device: 'رایانه رومیزی', platform: 'ویندوز — کروم', ip_address: '185.120.12.8', location: null, logged_in_at: isoHoursAgo(50), last_active_at: isoHoursAgo(5) },
  { id: 'sess-3', user: { id: 'user-2', name: 'سارا محمدی', mobile: '09351234567' }, device: 'iPhone 13', platform: 'آی‌اواس — سافاری', ip_address: '2.190.88.14', location: 'اصفهان', logged_in_at: isoHoursAgo(9), last_active_at: isoHoursAgo(0.5) },
  { id: 'sess-4', user: { id: 'user-3', name: 'محمد حسینی', mobile: '09201234567' }, device: 'Redmi Note 13 Pro', platform: 'اندروید — کروم', ip_address: '91.99.41.203', location: null, logged_in_at: isoHoursAgo(74), last_active_at: isoHoursAgo(30) },
  { id: 'sess-5', user: { id: 'user-4', name: 'شرکت آریا تجارت', mobile: '09123456789' }, device: 'رایانه رومیزی', platform: 'ویندوز — اج', ip_address: '5.115.71.66', location: 'تهران', logged_in_at: isoHoursAgo(30), last_active_at: isoHoursAgo(2) },
  { id: 'sess-6', user: { id: 'user-5', name: 'مریم کریمی', mobile: '09123456780' }, device: 'Galaxy A55 5G', platform: 'اندروید — کروم', ip_address: '188.121.90.17', location: 'کرج', logged_in_at: isoHoursAgo(120), last_active_at: isoHoursAgo(26) },
  { id: 'sess-7', user: { id: 'user-6', name: 'رضا احمدی', mobile: '09011234567' }, device: 'iPhone 13', platform: 'آی‌اواس — سافاری', ip_address: '37.32.18.240', location: null, logged_in_at: isoHoursAgo(6), last_active_at: isoHoursAgo(0.25) },
]

function loadSessions() {
  const stored = load(SESSIONS_KEY, null)
  if (Array.isArray(stored)) return stored.map((s) => ({ ...s, user: { ...(s.user || {}) } }))
  const seed = SESSION_SEEDS.map((s) => ({ ...s, user: { ...s.user } }))
  save(SESSIONS_KEY, seed)
  return seed
}

function sessionMatches(s, q, userId) {
  if (userId) {
    const want = String(userId)
    if (String(s.user?.id || '') !== want && String(s.user?.mobile || '') !== want) return false
  }
  if (q) {
    const needle = String(q).trim()
    if (!needle) return true
    const enNeedle = toEnDigits(needle)
    const name = String(s.user?.name || '')
    const mobile = String(s.user?.mobile || '')
    if (!name.includes(needle) && !mobile.includes(enNeedle) && !mobile.includes(needle)) return false
  }
  return true
}

function listLocalSessions({ q = '', userId = '' } = {}) {
  return loadSessions()
    .filter((s) => sessionMatches(s, q, userId))
    .sort((a, b) => String(b.last_active_at || '').localeCompare(String(a.last_active_at || '')))
}

function handleAdminSessionExpired() {
  setAdminToken(null)
  currentAdmin.value = null
  try {
    localStorage.removeItem(ADMIN_KEY)
    sessionStorage.removeItem(ADMIN_KEY)
  } catch {
    /* storage unavailable */
  }
  go('/admin/login')
}

// {q, userId, page, per_page} → {ok, sessions, meta} or {ok:false, status, error}.
export async function listAdminSessions({ q = '', userId = '', page = 1, per_page = 50 } = {}) {
  if (USE_API) {
    const params = new URLSearchParams()
    if (q) params.set('q', String(q))
    if (userId) params.set('user_id', String(userId))
    if (page) params.set('page', String(page))
    if (per_page) params.set('per_page', String(per_page))
    const query = params.toString()
    const res = await apiFetch(`/admin/sessions${query ? `?${query}` : ''}`, { token: getAdminToken() })
    if (!res.ok) {
      if (res.status === 401) handleAdminSessionExpired()
      return { ok: false, status: res.status, error: res.error || 'دریافت نشست‌ها ناموفق بود.' }
    }
    const sessions = Array.isArray(res.data?.sessions) ? res.data.sessions : []
    return { ok: true, sessions, meta: res.data?.meta || { total: sessions.length } }
  }
  const sessions = listLocalSessions({ q, userId })
  return { ok: true, sessions, meta: { total: sessions.length } }
}

export async function terminateAdminSession(id) {
  if (USE_API) {
    const res = await apiFetch(`/admin/sessions/${encodeURIComponent(String(id))}`, { method: 'DELETE', token: getAdminToken() })
    if (!res.ok) {
      if (res.status === 401) handleAdminSessionExpired()
      return { ok: false, status: res.status, error: res.error || 'پایان نشست ناموفق بود.' }
    }
    return { ok: true }
  }
  const list = loadSessions()
  const next = list.filter((s) => String(s.id) !== String(id))
  if (next.length === list.length) return { ok: false, error: 'نشست پیدا نشد.' }
  save(SESSIONS_KEY, next)
  return { ok: true }
}

// userId: user.id (API) or mobile (local fallback). → {ok, terminated_count}.
export async function terminateUserSessions(userId) {
  if (!userId) return { ok: false, error: 'کاربر مشخص نیست.' }
  if (USE_API) {
    const res = await apiFetch(`/admin/sessions/terminate-user/${encodeURIComponent(String(userId))}`, { method: 'POST', token: getAdminToken() })
    if (!res.ok) {
      if (res.status === 401) handleAdminSessionExpired()
      return { ok: false, status: res.status, error: res.error || 'پایان نشست‌های کاربر ناموفق بود.' }
    }
    return { ok: true, terminated_count: Number(res.data?.terminated_count ?? 0) }
  }
  const want = String(userId)
  const list = loadSessions()
  const next = list.filter((s) => String(s.user?.id || '') !== want && String(s.user?.mobile || '') !== want)
  const count = list.length - next.length
  if (count > 0) save(SESSIONS_KEY, next)
  return { ok: true, terminated_count: count }
}

// ---- Dashboard layout (per admin) ----
export const DEFAULT_ADMIN_DASHBOARD_WIDGETS = [
  { id: 'stats', visible: true, size: 'L' },
  { id: 'revenue-trend', visible: true, size: 'L' },
  { id: 'orders-trend', visible: true, size: 'M' },
  { id: 'orders-status', visible: true, size: 'M' },
  { id: 'sales-operator', visible: true, size: 'M' },
  { id: 'top-sellers', visible: true, size: 'M' },
  { id: 'sales-category', visible: true, size: 'M' },
  { id: 'recent-orders', visible: true, size: 'L' },
  { id: 'low-stock', visible: true, size: 'M' },
  { id: 'new-users', visible: true, size: 'M' },
  { id: 'open-tickets', visible: true, size: 'M' },
  { id: 'wallet', visible: true, size: 'S' },
  { id: 'notifications', visible: true, size: 'S' },
  { id: 'quick-actions', visible: true, size: 'S' },
  { id: 'recent-activity', visible: true, size: 'M' },
]

export function loadAdminDashboardLayout(adminId) {
  if (!adminId) return { widgets: DEFAULT_ADMIN_DASHBOARD_WIDGETS.map((w) => ({ ...w })) }
  const stored = load(`${ADMIN_KEY}-dashboard-${adminId}`, null)
  if (!stored || !Array.isArray(stored.widgets)) {
    return { widgets: DEFAULT_ADMIN_DASHBOARD_WIDGETS.map((w) => ({ ...w })) }
  }
  const known = new Map(DEFAULT_ADMIN_DASHBOARD_WIDGETS.map((w) => [w.id, w]))
  const widgets = stored.widgets
    .filter((w) => w && known.has(w.id))
    .map((w) => ({ id: w.id, visible: w.visible !== false, size: ['S', 'M', 'L'].includes(w.size) ? w.size : known.get(w.id).size }))
  known.forEach((def, id) => {
    if (!widgets.some((w) => w.id === id)) widgets.push({ ...def })
  })
  return { widgets }
}

export function saveAdminDashboardLayout(adminId, layout) {
  if (!adminId || !layout || !Array.isArray(layout.widgets)) return false
  const widgets = layout.widgets
    .filter((w) => w && w.id)
    .map((w) => ({ id: String(w.id), visible: w.visible !== false, size: ['S', 'M', 'L'].includes(w.size) ? w.size : 'M' }))
  save(`${ADMIN_KEY}-dashboard-${adminId}`, { widgets })
  return true
}
