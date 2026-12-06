// Landing pages + page builder data layer (static demo — no backend).
// Demo-first: everything persists in localStorage. No v-html anywhere;
// block content is rendered as Vue template text/props in BlockRenderer.
import { PRODUCTS, PHONES, SELLERS, SIM_PACKS, BLOG_POSTS, SLIDES } from './store.js'

const PAGES_KEY = 'simpart-pages'
const HOMEPAGE_KEY = 'simpart-homepage-blocks'

function load(key, fallback) {
  try {
    const raw = localStorage.getItem(key)
    if (raw === null || raw === undefined) return fallback
    const parsed = JSON.parse(raw)
    return parsed === null || parsed === undefined ? fallback : parsed
  } catch {
    return fallback
  }
}

function save(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value))
  } catch {
    /* storage unavailable — pages live for this session only */
  }
}

export function newBlockId() {
  return `b${Date.now().toString(36)}${Math.random().toString(36).slice(2, 7)}`
}

function slugify(text) {
  return String(text || '')
    .trim()
    .replace(/\s+/g, '-')
    .replace(/[^\w\u0600-\u06FF-]/g, '')
    .replace(/-+/g, '-')
    .replace(/^-|-$/g, '')
    .toLowerCase() || `page-${Date.now().toString(36)}`
}

// ---- Block types (the 14 palette blocks) ----
// A section is itself a block: { id, type: 'section', props: { columns: 1|2|3,
// cells: [[block, ...], [block, ...], [block, ...]] } }. BlockRenderer renders
// sections recursively, so the builder canvas and the public page stay WYSIWYG.
export const BLOCK_TYPES = [
  { type: 'heading', label: 'عنوان', icon: 'عنوان' },
  { type: 'text', label: 'متن', icon: 'متن' },
  { type: 'image', label: 'تصویر', icon: 'تصویر' },
  { type: 'button', label: 'دکمه', icon: 'دکمه' },
  { type: 'spacer', label: 'فاصله', icon: 'فاصله' },
  { type: 'divider', label: 'جداکننده', icon: 'جداکننده' },
  { type: 'hero', label: 'بنر اصلی', icon: 'بنر اصلی' },
  { type: 'slider', label: 'اسلایدر', icon: 'اسلایدر' },
  { type: 'banner', label: 'بنر تبلیغاتی', icon: 'بنر' },
  { type: 'product-grid', label: 'شبکه محصولات', icon: 'محصولات' },
  { type: 'sim-showcase', label: 'ویترین سیم‌کارت', icon: 'ویترین' },
  { type: 'countdown', label: 'شمارش معکوس', icon: 'شمارش' },
  { type: 'featured-sellers', label: 'فروشندگان ویژه', icon: 'فروشندگان' },
  { type: 'blog-list', label: 'لیست وبلاگ', icon: 'وبلاگ' },
  { type: 'video', label: 'ویدیو', icon: 'ویدیو' },
]

export const BLOCK_LABELS = Object.fromEntries(BLOCK_TYPES.map((b) => [b.type, b.label]))

export function defaultBlockProps(type) {
  switch (type) {
    case 'heading':
      return { text: 'عنوان جدید', level: 2, align: 'center' }
    case 'text':
      return { text: 'متن خود را اینجا بنویسید.', align: 'right' }
    case 'image':
      return { src: '', alt: 'تصویر', link: '' }
    case 'button':
      return { text: 'مشاهده', link: '/sim', align: 'center', style: 'primary' }
    case 'spacer':
      return { height: 40 }
    case 'divider':
      return { style: 'line' }
    case 'hero':
      return { badge: 'سیم‌پارت', title: 'عنوان بنر اصلی', subtitle: 'توضیح کوتاه بنر اصلی', ctaText: 'مشاهده سیم‌کارت‌ها', ctaLink: '/sim', image: '' }
    case 'slider':
      return { autoplay: true }
    case 'banner':
      return { title: 'پیشنهاد ویژه', text: 'توضیح کوتاه بنر تبلیغاتی', bg: '#01455f', textColor: '#ffffff', ctaText: 'مشاهده', link: '/sim' }
    case 'product-grid':
      return { title: 'محصولات', source: 'top', productIds: [], limit: 8 }
    case 'sim-showcase':
      return { title: 'ویترین سیم‌کارت', operator: 'all', productIds: [], limit: 8 }
    case 'countdown':
      return { title: 'جشنواره فروش', target: new Date(Date.now() + 3 * 86400000).toISOString() }
    case 'featured-sellers':
      return { title: 'فروشندگان ویژه', sellerIds: [] }
    case 'blog-list':
      return { title: 'از وبلاگ سیم‌پارت', limit: 3 }
    case 'video':
      return { src: '', poster: '', title: 'ویدیوی معرفی' }
    default:
      return {}
  }
}

export function createBlock(type) {
  if (type === 'section') {
    return { id: newBlockId(), type: 'section', props: { columns: 1, cells: [[]] } }
  }
  return { id: newBlockId(), type, props: defaultBlockProps(type) }
}

export function createSection(columns = 1) {
  const n = [1, 2, 3].includes(Number(columns)) ? Number(columns) : 1
  return { id: newBlockId(), type: 'section', props: { columns: n, cells: Array.from({ length: n }, () => []) } }
}

// ---- Pages ----
function seedPages() {
  const demo = {
    id: `page-${Date.now().toString(36)}`,
    title: 'جشنواره سیم‌پارت',
    slug: 'festival',
    status: 'published',
    updatedAt: new Date().toISOString(),
    blocks: [
      createSection(1),
    ],
  }
  demo.blocks[0].props.cells[0] = [
    { id: newBlockId(), type: 'hero', props: { badge: 'جشنواره', title: 'جشنواره بزرگ سیم‌پارت', subtitle: 'شماره‌های رند و گوشی‌های روز با قیمت‌های ویژه جشنواره', ctaText: 'مشاهده سیم‌کارت‌ها', ctaLink: '/sim', image: '' } },
    { id: newBlockId(), type: 'countdown', props: { title: 'تا پایان جشنواره', target: new Date(Date.now() + 3 * 86400000).toISOString() } },
    { id: newBlockId(), type: 'product-grid', props: { title: 'پیشنهادهای جشنواره', source: 'best', productIds: [], limit: 8 } },
    { id: newBlockId(), type: 'banner', props: { title: 'خرید اقساطی', text: 'سیم‌کارت‌های رند را نقد یا اقساط بخرید', bg: '#01455f', textColor: '#ffffff', ctaText: 'بیشتر بدانید', link: '/pricing' } },
  ]
  return [demo]
}

function normalizePage(page) {
  const p = { ...page }
  if (!p.id) p.id = `page-${Date.now().toString(36)}`
  if (!p.title) p.title = 'صفحه بدون عنوان'
  if (!p.slug) p.slug = slugify(p.title)
  if (p.status !== 'published') p.status = 'draft'
  if (!Array.isArray(p.blocks)) p.blocks = []
  if (!p.updatedAt) p.updatedAt = new Date().toISOString()
  return p
}

export function listPages() {
  const stored = load(PAGES_KEY, null)
  if (stored === null) {
    const seeded = seedPages()
    save(PAGES_KEY, seeded)
    return seeded.map((p) => ({ ...p }))
  }
  const list = Array.isArray(stored) ? stored : []
  return list.map((p) => normalizePage(p))
}

export function getPageById(id) {
  if (!id) return null
  return listPages().find((p) => String(p.id) === String(id)) || null
}

export function getPageBySlug(slug) {
  if (!slug) return null
  return listPages().find((p) => p.slug === String(slug).trim()) || null
}

export function savePage(page) {
  const pages = listPages()
  const saved = normalizePage({ ...page, updatedAt: new Date().toISOString() })
  // Slug must stay unique across pages.
  const clash = pages.find((p) => p.slug === saved.slug && String(p.id) !== String(saved.id))
  if (clash) saved.slug = `${saved.slug}-${Date.now().toString(36)}`
  const i = pages.findIndex((p) => String(p.id) === String(saved.id))
  if (i >= 0) pages[i] = saved
  else pages.unshift(saved)
  save(PAGES_KEY, pages)
  return { ...saved }
}

export function deletePage(id) {
  const pages = listPages().filter((p) => String(p.id) !== String(id))
  save(PAGES_KEY, pages)
  return true
}

export function publishPage(id) {
  const page = getPageById(id)
  if (!page) return null
  return savePage({ ...page, status: 'published' })
}

export function unpublishPage(id) {
  const page = getPageById(id)
  if (!page) return null
  return savePage({ ...page, status: 'draft' })
}

export function makeSlug(text) {
  return slugify(text)
}

// ---- Homepage blocks ----
// Homepage blocks are a flat block list rendered by HomeView right after the
// hero slider. A 'section' block may wrap them into columns.
export function getHomepageBlocks() {
  const stored = load(HOMEPAGE_KEY, [])
  return Array.isArray(stored) ? stored.map((b) => ({ ...b, props: { ...(b.props || {}) } })) : []
}

export function saveHomepageBlocks(blocks) {
  const list = Array.isArray(blocks) ? blocks : []
  save(HOMEPAGE_KEY, list)
  return list.map((b) => ({ ...b }))
}

// ---- Undo/redo history (pure, unit-testable) ----
// Snapshots are JSON strings of the blocks array. push() records the state
// BEFORE a mutation; undo() returns the previous state, redo() the next one.
export function createHistory(limit = 50) {
  let past = []
  let future = []
  let current = null
  return {
    push(state) {
      const snap = JSON.stringify(state ?? null)
      if (current !== null && current === snap) return
      if (current !== null) past.push(current)
      if (past.length > limit) past.shift()
      future = []
      current = snap
    },
    undo() {
      if (past.length === 0) return null
      future.unshift(current)
      current = past.pop()
      return JSON.parse(current)
    },
    redo() {
      if (future.length === 0) return null
      past.push(current)
      current = future.shift()
      return JSON.parse(current)
    },
    canUndo() {
      return past.length > 0
    },
    canRedo() {
      return future.length > 0
    },
    reset(state) {
      past = []
      future = []
      current = JSON.stringify(state ?? null)
    },
  }
}

// Re-exports used by BlockRenderer / editors so they import from one place.
export { PRODUCTS, PHONES, SELLERS, SIM_PACKS, BLOG_POSTS, SLIDES }
