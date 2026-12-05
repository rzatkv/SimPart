// Categories + campaigns/festivals + discounts demo data layer (static demo —
// no backend). Demo-first: everything persists in localStorage, following the
// same base + overrides merge pattern as src/data/admin.js. Other admin agents
// code against this API, never raw localStorage for these stores.
import { faDigits, faPrice, PRODUCTS, PHONES, ACCESSORIES, SIM_PACKS } from './store.js'

export { faDigits, faPrice }

const CATEGORIES_KEY = 'simpart-admin-categories'
const ASSIGNMENTS_KEY = 'simpart-admin-category-assignments'
const CAMPAIGNS_KEY = 'simpart-admin-campaigns'
const DISCOUNTS_KEY = 'simpart-admin-discounts'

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

function uid(prefix = 'c') {
  return `${prefix}${Date.now().toString(36)}${Math.random().toString(36).slice(2, 7)}`
}

function isoDaysFromNow(days) {
  return new Date(Date.now() + days * 86400000).toISOString()
}

// ---- Slug: Persian → Latin transliteration, then URL-safe ----
const FA_TO_LATIN = {
  'ا': 'a', 'آ': 'a', 'ب': 'b', 'پ': 'p', 'ت': 't', 'ث': 's', 'ج': 'j', 'چ': 'ch',
  'ح': 'h', 'خ': 'kh', 'د': 'd', 'ذ': 'z', 'ر': 'r', 'ز': 'z', 'ژ': 'zh', 'س': 's',
  'ش': 'sh', 'ص': 's', 'ض': 'z', 'ط': 't', 'ظ': 'z', 'ع': 'a', 'غ': 'gh', 'ف': 'f',
  'ق': 'gh', 'ک': 'k', 'گ': 'g', 'ل': 'l', 'م': 'm', 'ن': 'n', 'و': 'v', 'ه': 'h',
  'ی': 'y', 'ي': 'y', 'ک': 'k', '‌': '-', ' ': '-', 'ـ': '',
  '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9',
}

export function slugifyFa(text) {
  const raw = String(text || '')
    .trim()
    .toLowerCase()
    .split('')
    .map((ch) => {
      if (FA_TO_LATIN[ch] !== undefined) return FA_TO_LATIN[ch]
      if (/[a-z0-9-]/.test(ch)) return ch
      if (/\s/.test(ch)) return '-'
      return ''
    })
    .join('')
    .replace(/-+/g, '-')
    .replace(/^-|-$/g, '')
  return raw || `item-${Date.now().toString(36)}`
}

// ---- Categories ----
export const CATEGORY_KINDS = ['sim', 'phone', 'accessory', 'pack']

export const CATEGORY_KIND_LABELS = {
  sim: 'سیم‌کارت',
  phone: 'گوشی',
  accessory: 'لوازم جانبی',
  pack: 'پک',
}

const CATEGORY_SEEDS = [
  { id: 'cat-sim-rand', kind: 'sim', name: 'رند', slug: 'rand', sortOrder: 1, visible: true },
  { id: 'cat-sim-normal', kind: 'sim', name: 'معمولی', slug: 'normal', sortOrder: 2, visible: true },
  { id: 'cat-sim-economic', kind: 'sim', name: 'اقتصادی', slug: 'economic', sortOrder: 3, visible: true },
  { id: 'cat-phone-flagship', kind: 'phone', name: 'پرچمدار', slug: 'flagship', sortOrder: 1, visible: true },
  { id: 'cat-phone-midrange', kind: 'phone', name: 'میان‌رده', slug: 'midrange', sortOrder: 2, visible: true },
  { id: 'cat-phone-economic', kind: 'phone', name: 'اقتصادی', slug: 'economic', sortOrder: 3, visible: true },
  { id: 'cat-acc-case-glass', kind: 'accessory', name: 'قاب و گلس', slug: 'case-glass', sortOrder: 1, visible: true },
  { id: 'cat-acc-charger', kind: 'accessory', name: 'شارژر', slug: 'charger', sortOrder: 2, visible: true },
  { id: 'cat-acc-audio', kind: 'accessory', name: 'هندزفری', slug: 'audio', sortOrder: 3, visible: true },
  { id: 'cat-pack-gold', kind: 'pack', name: 'سیم‌پک طلایی', slug: 'gold', sortOrder: 1, visible: true },
  { id: 'cat-pack-silver', kind: 'pack', name: 'سیم‌پک نقره‌ای', slug: 'silver', sortOrder: 2, visible: true },
]

function loadCategoryOverrides() {
  const raw = load(CATEGORIES_KEY, {})
  return raw && typeof raw === 'object' ? raw : {}
}

// kind ∈ sim|phone|accessory|pack; no kind → every kind, kind order then sortOrder.
export function listCategories(kind) {
  const kinds = kind ? [kind] : CATEGORY_KINDS
  const overrides = loadCategoryOverrides()
  const out = []
  kinds.forEach((k) => {
    const slot = overrides[k] || { deleted: [], upserted: [] }
    const deleted = new Set(slot.deleted || [])
    const byId = new Map()
    CATEGORY_SEEDS.filter((c) => c.kind === k).forEach((c) => {
      if (!deleted.has(String(c.id))) byId.set(String(c.id), { ...c })
    })
    ;(slot.upserted || []).forEach((c) => byId.set(String(c.id), { ...c }))
    out.push(...[...byId.values()].sort((a, b) => (a.sortOrder || 0) - (b.sortOrder || 0)))
  })
  return out
}

export function getCategory(id) {
  if (id === null || id === undefined || id === '') return null
  return listCategories().find((c) => String(c.id) === String(id)) || null
}

export function saveCategory(cat) {
  if (!cat || !CATEGORY_KINDS.includes(cat.kind)) return null
  const name = String(cat.name || '').trim()
  if (!name) return null
  const overrides = loadCategoryOverrides()
  const slot = overrides[cat.kind] || { deleted: [], upserted: [] }
  const saved = {
    id: cat.id ? String(cat.id) : uid(`cat-${cat.kind}-`),
    kind: cat.kind,
    name,
    slug: String(cat.slug || '').trim() || slugifyFa(name),
    sortOrder: Number.isFinite(Number(cat.sortOrder)) ? Math.max(1, Math.round(Number(cat.sortOrder))) : 1,
    visible: cat.visible !== false,
  }
  if (!cat.id) {
    const existing = listCategories(cat.kind)
    saved.sortOrder = existing.length ? Math.max(...existing.map((c) => c.sortOrder || 0)) + 1 : 1
  }
  const i = slot.upserted.findIndex((x) => String(x.id) === saved.id)
  if (i >= 0) slot.upserted[i] = saved
  else slot.upserted.push(saved)
  slot.deleted = (slot.deleted || []).filter((d) => String(d) !== saved.id)
  overrides[cat.kind] = slot
  save(CATEGORIES_KEY, overrides)
  return saved
}

export function deleteCategory(id) {
  if (id === null || id === undefined || id === '') return false
  const cat = getCategory(id)
  if (!cat) return false
  const overrides = loadCategoryOverrides()
  const slot = overrides[cat.kind] || { deleted: [], upserted: [] }
  const idStr = String(id)
  const wasUpserted = slot.upserted.some((x) => String(x.id) === idStr)
  slot.upserted = slot.upserted.filter((x) => String(x.id) !== idStr)
  const isSeed = CATEGORY_SEEDS.some((x) => String(x.id) === idStr)
  if (isSeed && !slot.deleted.includes(idStr)) slot.deleted.push(idStr)
  overrides[cat.kind] = slot
  save(CATEGORIES_KEY, overrides)
  return wasUpserted || isSeed
}

// Move a category one step up/down inside its kind (swaps sortOrder).
export function moveCategory(id, direction) {
  const cat = getCategory(id)
  if (!cat) return false
  const siblings = listCategories(cat.kind)
  const i = siblings.findIndex((c) => String(c.id) === String(id))
  const j = i + (direction === 'up' ? -1 : 1)
  if (i < 0 || j < 0 || j >= siblings.length) return false
  const a = siblings[i]
  const b = siblings[j]
  const orderA = a.sortOrder
  const orderB = b.sortOrder
  saveCategory({ ...a, sortOrder: orderB })
  saveCategory({ ...b, sortOrder: orderA })
  return true
}

// ---- Product ↔ category assignment ----
function loadAssignments() {
  const raw = load(ASSIGNMENTS_KEY, {})
  return raw && typeof raw === 'object' ? raw : {}
}

export function assignProductCategory(kind, productId, categoryId) {
  if (!CATEGORY_KINDS.includes(kind)) return false
  if (productId === null || productId === undefined || productId === '') return false
  if (categoryId !== null && categoryId !== undefined && categoryId !== '' && !getCategory(categoryId)) return false
  const all = loadAssignments()
  const slot = { ...(all[kind] || {}) }
  const key = String(productId)
  if (categoryId === null || categoryId === undefined || categoryId === '') delete slot[key]
  else slot[key] = String(categoryId)
  all[kind] = slot
  save(ASSIGNMENTS_KEY, all)
  return true
}

// Returns the assigned category id, or null when unassigned / category deleted.
export function getProductCategory(kind, productId) {
  if (!CATEGORY_KINDS.includes(kind)) return null
  if (productId === null || productId === undefined || productId === '') return null
  const slot = loadAssignments()[kind] || {}
  const id = slot[String(productId)]
  if (!id) return null
  return getCategory(id) ? id : null
}

// Base products per kind, for the admin assign UI and campaign target pickers.
export function baseProducts(kind) {
  if (kind === 'sim') return PRODUCTS.map((p) => ({ ...p, label: p.number }))
  if (kind === 'phone') return PHONES.map((p) => ({ ...p, label: `${p.brand} ${p.model}` }))
  if (kind === 'accessory') return ACCESSORIES.map((p) => ({ ...p, label: p.name }))
  if (kind === 'pack') return SIM_PACKS.map((p) => ({ ...p, label: p.title }))
  return []
}

// ---- Campaigns / festivals ----
const CAMPAIGN_SEED = {
  id: 'camp-festival-simpart',
  title: 'جشنواره سیم‌پارت',
  slug: 'festival-simpart',
  banner: 'جشنواره سیم‌پارت — ۱۰٪ تخفیف همه فروشگاه، فقط تا پایان هفته',
  discountType: 'percent',
  discountValue: 10,
  startsAt: new Date().toISOString(),
  endsAt: isoDaysFromNow(7),
  targetGroupId: null,
  appliesTo: 'store',
  targetIds: [],
  featuredProductIds: [3, 8, 27],
  status: 'published',
}

function loadCampaignOverrides() {
  const raw = load(CAMPAIGNS_KEY, {})
  return raw && typeof raw === 'object' ? raw : {}
}

export function listCampaigns() {
  const overrides = loadCampaignOverrides()
  const deleted = new Set(overrides.deleted || [])
  const byId = new Map()
  if (!deleted.has(CAMPAIGN_SEED.id)) byId.set(CAMPAIGN_SEED.id, { ...CAMPAIGN_SEED, targetIds: [...CAMPAIGN_SEED.targetIds], featuredProductIds: [...CAMPAIGN_SEED.featuredProductIds] })
  ;(overrides.upserted || []).forEach((c) => byId.set(String(c.id), { ...c }))
  return [...byId.values()].sort((a, b) => String(b.startsAt || '').localeCompare(String(a.startsAt || '')))
}

export function getCampaignBySlug(slug) {
  if (!slug) return null
  return listCampaigns().find((c) => c.slug === String(slug)) || null
}

export function getCampaign(id) {
  if (id === null || id === undefined || id === '') return null
  return listCampaigns().find((c) => String(c.id) === String(id)) || null
}

// Published AND now within [startsAt, endsAt]; a missing bound is open-ended.
export function getActiveCampaigns(now = new Date()) {
  const t = now instanceof Date ? now.getTime() : new Date(now).getTime()
  return listCampaigns().filter((c) => {
    if (c.status !== 'published') return false
    const start = c.startsAt ? Date.parse(c.startsAt) : NaN
    const end = c.endsAt ? Date.parse(c.endsAt) : NaN
    if (!Number.isNaN(start) && t < start) return false
    if (!Number.isNaN(end) && t > end) return false
    return true
  })
}

export function saveCampaign(c) {
  if (!c) return null
  const title = String(c.title || '').trim()
  if (!title) return null
  const overrides = loadCampaignOverrides()
  const slot = { deleted: overrides.deleted || [], upserted: overrides.upserted || [] }
  const saved = {
    id: c.id ? String(c.id) : uid('camp-'),
    title,
    slug: String(c.slug || '').trim() || slugifyFa(title),
    banner: String(c.banner || '').trim(),
    discountType: c.discountType === 'fixed' ? 'fixed' : 'percent',
    discountValue: Math.max(0, Number(c.discountValue) || 0),
    startsAt: c.startsAt ? new Date(c.startsAt).toISOString() : new Date().toISOString(),
    endsAt: c.endsAt ? new Date(c.endsAt).toISOString() : isoDaysFromNow(7),
    targetGroupId: c.targetGroupId === null || c.targetGroupId === undefined || c.targetGroupId === '' ? null : String(c.targetGroupId),
    appliesTo: ['store', 'category', 'product'].includes(c.appliesTo) ? c.appliesTo : 'store',
    targetIds: Array.isArray(c.targetIds) ? c.targetIds.map((x) => String(x)) : [],
    featuredProductIds: Array.isArray(c.featuredProductIds) ? c.featuredProductIds.map((x) => String(x)) : [],
    status: c.status === 'published' ? 'published' : 'draft',
  }
  const i = slot.upserted.findIndex((x) => String(x.id) === saved.id)
  if (i >= 0) slot.upserted[i] = saved
  else slot.upserted.push(saved)
  slot.deleted = slot.deleted.filter((d) => String(d) !== saved.id)
  save(CAMPAIGNS_KEY, slot)
  return saved
}

export function deleteCampaign(id) {
  if (id === null || id === undefined || id === '') return false
  const overrides = loadCampaignOverrides()
  const slot = { deleted: overrides.deleted || [], upserted: overrides.upserted || [] }
  const idStr = String(id)
  const wasUpserted = slot.upserted.some((x) => String(x.id) === idStr)
  slot.upserted = slot.upserted.filter((x) => String(x.id) !== idStr)
  const isSeed = idStr === CAMPAIGN_SEED.id
  if (isSeed && !slot.deleted.includes(idStr)) slot.deleted.push(idStr)
  save(CAMPAIGNS_KEY, slot)
  return wasUpserted || isSeed
}

// Countdown to an ISO date: { days, hours, minutes, seconds, expired }.
// All numbers are plain (Latin) digits — the caller renders them with faDigits.
export function countdownTo(endsAt, now = new Date()) {
  const end = Date.parse(endsAt)
  const t = now instanceof Date ? now.getTime() : new Date(now).getTime()
  let diff = Number.isNaN(end) ? 0 : end - t
  if (diff <= 0) return { days: 0, hours: 0, minutes: 0, seconds: 0, expired: true }
  const seconds = Math.floor(diff / 1000)
  return {
    days: Math.floor(seconds / 86400),
    hours: Math.floor((seconds % 86400) / 3600),
    minutes: Math.floor((seconds % 3600) / 60),
    seconds: seconds % 60,
    expired: false,
  }
}

// ---- Discounts (promo codes + time-limited offers) ----
const DISCOUNT_SEEDS = [
  { id: 'disc-simpart10', code: 'SIMPART10', percent: 10, amount: 0, type: 'percent', appliesTo: 'store', targetIds: [], startsAt: null, endsAt: null, active: true },
  { id: 'disc-welcome5', code: 'WELCOME5', percent: 5, amount: 0, type: 'percent', appliesTo: 'store', targetIds: [], startsAt: null, endsAt: null, active: true },
]

function loadDiscountOverrides() {
  const raw = load(DISCOUNTS_KEY, {})
  return raw && typeof raw === 'object' ? raw : {}
}

export function listDiscounts() {
  const overrides = loadDiscountOverrides()
  const deleted = new Set(overrides.deleted || [])
  const byId = new Map()
  DISCOUNT_SEEDS.forEach((d) => {
    if (!deleted.has(d.id)) byId.set(d.id, { ...d, targetIds: [...d.targetIds] })
  })
  ;(overrides.upserted || []).forEach((d) => byId.set(String(d.id), { ...d }))
  return [...byId.values()].sort((a, b) => String(a.code || '').localeCompare(String(b.code || '')))
}

export function getDiscount(id) {
  if (id === null || id === undefined || id === '') return null
  return listDiscounts().find((d) => String(d.id) === String(id)) || null
}

// The numeric value of a discount: percent (0–100) or fixed amount (تومان).
export function discountValue(d) {
  if (!d) return 0
  return d.type === 'fixed' ? Number(d.amount) || 0 : Number(d.percent) || 0
}

export function saveDiscount(d) {
  if (!d) return null
  const code = String(d.code || '').trim().toUpperCase()
  if (!code) return null
  const type = d.type === 'fixed' ? 'fixed' : 'percent'
  const value = Math.max(0, Number(d.value ?? discountValue(d)) || 0)
  const overrides = loadDiscountOverrides()
  const slot = { deleted: overrides.deleted || [], upserted: overrides.upserted || [] }
  const saved = {
    id: d.id ? String(d.id) : uid('disc-'),
    code,
    percent: type === 'percent' ? value : 0,
    amount: type === 'fixed' ? value : 0,
    type,
    appliesTo: ['store', 'category', 'product'].includes(d.appliesTo) ? d.appliesTo : 'store',
    targetIds: Array.isArray(d.targetIds) ? d.targetIds.map((x) => String(x)) : [],
    startsAt: d.startsAt ? new Date(d.startsAt).toISOString() : null,
    endsAt: d.endsAt ? new Date(d.endsAt).toISOString() : null,
    active: d.active !== false,
  }
  const i = slot.upserted.findIndex((x) => String(x.id) === saved.id)
  if (i >= 0) slot.upserted[i] = saved
  else slot.upserted.push(saved)
  slot.deleted = slot.deleted.filter((x) => String(x) !== saved.id)
  save(DISCOUNTS_KEY, slot)
  return saved
}

export function deleteDiscount(id) {
  if (id === null || id === undefined || id === '') return false
  const overrides = loadDiscountOverrides()
  const slot = { deleted: overrides.deleted || [], upserted: overrides.upserted || [] }
  const idStr = String(id)
  const wasUpserted = slot.upserted.some((x) => String(x.id) === idStr)
  slot.upserted = slot.upserted.filter((x) => String(x.id) !== idStr)
  const isSeed = DISCOUNT_SEEDS.some((x) => x.id === idStr)
  if (isSeed && !slot.deleted.includes(idStr)) slot.deleted.push(idStr)
  save(DISCOUNTS_KEY, slot)
  return wasUpserted || isSeed
}

// ---- User groups (FE-GROUPS owns src/data/groups.js — built in parallel) ----
// import.meta.glob is build-safe: when groups.js does not exist yet the glob
// simply returns {}, so this never crashes the build or the page; once the
// file lands, Vite bundles it as a lazy chunk and the list loads for real.
const groupModules = import.meta.glob('./groups.js')
export async function loadGroups() {
  // NOTE: no module-level cache — listGroups() reads localStorage, and groups
  // created after the first campaigns visit must appear in the target-group
  // dropdown without a full page reload (a stale cache hid them).
  const loader = groupModules['./groups.js']
  if (!loader) return []
  try {
    const mod = await loader()
    const list = typeof mod.listGroups === 'function' ? mod.listGroups() : []
    return Array.isArray(list) ? list.map((g) => ({ ...g })) : []
  } catch {
    return []
  }
}
