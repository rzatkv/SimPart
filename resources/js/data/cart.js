// Client-side cart + orders for the SimPart demo (no backend, no payment).
// Cart persists in localStorage (simpart-cart); orders in simpart-orders.
//
// Step 5 cutover: with VITE_USE_API=true, promo validation, order
// creation and order tracking go through /api/v1 (the cart itself stays
// client-side, per the spec — the backend never stores a cart). The
// functions below are async so both modes share the same call sites;
// with the flag off they resolve immediately with the local behavior.
import { reactive, computed, ref } from 'vue'
import { USE_API, apiFetch, getApiToken } from './api.js'

const CART_KEY = 'simpart-cart'
const ORDERS_KEY = 'simpart-orders'

const FA_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹']

export function toFa(value) {
  return String(value).replace(/[0-9]/g, (d) => FA_DIGITS[Number(d)])
}

export function toEnDigits(value) {
  return String(value).replace(/[۰-۹]/g, (d) => String(FA_DIGITS.indexOf(d))).replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
}

function load(key, fallback) {
  try {
    const raw = localStorage.getItem(key)
    if (!raw) return fallback
    const parsed = JSON.parse(raw)
    return Array.isArray(parsed) ? parsed : fallback
  } catch {
    return fallback
  }
}

function save(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value))
  } catch {
    /* storage unavailable — cart/order lives for this session only */
  }
}

export const cart = reactive(load(CART_KEY, []))

export const cartCount = computed(() => cart.reduce((n, item) => n + item.qty, 0))
export const cartTotal = computed(() => cart.reduce((n, item) => n + item.qty * item.price, 0))

// ---- Discounts, promo codes, shipping (Digikala-style cart page) ----
// item.discountPct (percent, 0 = no discount) comes from the product data;
// the stored price is the FINAL price, the original is derived from it.
export function lineOriginal(item) {
  const pct = Number(item.discountPct || 0)
  if (!pct) return item.price
  return Math.round(item.price / (1 - pct / 100))
}

export function lineDiscount(item) {
  return (lineOriginal(item) - item.price) * item.qty
}

export const cartDiscountTotal = computed(() => {
  const itemsDiscount = cart.reduce((n, item) => n + lineDiscount(item), 0)
  const afterItems = cartTotal.value - itemsDiscount
  const promoDiscount = promo.value ? Math.round((afterItems * promo.value.pct) / 100) : 0
  return itemsDiscount + promoDiscount
})

export const SHIPPING_FEE = 39000
export const FREE_SHIPPING_MIN = 1000000

export const cartShipping = computed(() => {
  if (cart.length === 0) return 0
  return cartTotal.value - cartDiscountTotal.value >= FREE_SHIPPING_MIN ? 0 : SHIPPING_FEE
})

export const cartPayable = computed(() => cartTotal.value - cartDiscountTotal.value + cartShipping.value)

// Demo promo codes (static demo — shown as a hint under the field).
export const PROMO_CODES = { SIMPART10: 10, WELCOME5: 5 }
export const promo = ref(null)

export async function applyPromo(code) {
  const clean = String(code || '').trim().toUpperCase()
  if (!clean) return { ok: false, error: 'کد تخفیف را وارد کنید.' }
  if (USE_API) {
    const res = await apiFetch('/cart/validate-promo', { method: 'POST', body: { code: clean } })
    if (!res.ok) return { ok: false, error: res.error }
    promo.value = { code: res.data.code, pct: res.data.percent }
    return { ok: true, pct: res.data.percent }
  }
  const pct = PROMO_CODES[clean]
  if (!pct) return { ok: false, error: 'کد تخفیف معتبر نیست.' }
  promo.value = { code: clean, pct }
  return { ok: true, pct }
}

export function clearPromo() {
  promo.value = null
}

// ---- Save for later (انتقال به خرید بعدی) ----
const SAVED_KEY = 'simpart-saved'
export const saved = reactive(load(SAVED_KEY, []))

export function saveForLater(key) {
  const i = cart.findIndex((c) => c.key === key)
  if (i < 0) return
  const [item] = cart.splice(i, 1)
  if (!saved.some((s) => s.key === item.key)) saved.push({ ...item, qty: 1 })
  save(CART_KEY, cart)
  save(SAVED_KEY, saved)
  showToast('به خرید بعدی منتقل شد')
}

export function moveSavedToCart(key) {
  const i = saved.findIndex((s) => s.key === key)
  if (i < 0) return
  const [item] = saved.splice(i, 1)
  addToCart(item)
  save(SAVED_KEY, saved)
}

export function removeSaved(key) {
  const i = saved.findIndex((s) => s.key === key)
  if (i >= 0) saved.splice(i, 1)
  save(SAVED_KEY, saved)
}

export function addToCart(item) {
  const found = cart.find((c) => c.key === item.key)
  if (found) {
    found.qty += 1
  } else {
    cart.push({ ...item, qty: 1 })
  }
  save(CART_KEY, cart)
  showToast('به سبد خرید اضافه شد')
}

export function setQty(key, qty) {
  const found = cart.find((c) => c.key === key)
  if (!found) return
  if (qty <= 0) {
    removeFromCart(key)
    return
  }
  found.qty = qty
  save(CART_KEY, cart)
}

export function removeFromCart(key) {
  const i = cart.findIndex((c) => c.key === key)
  if (i >= 0) cart.splice(i, 1)
  save(CART_KEY, cart)
}

export function clearCart() {
  cart.splice(0, cart.length)
  save(CART_KEY, cart)
}

// ---- Toast (one transient message) ----
export const toastMsg = ref('')
let toastTimer = null
export function showToast(text) {
  toastMsg.value = text
  if (toastTimer) clearTimeout(toastTimer)
  toastTimer = setTimeout(() => {
    toastMsg.value = ''
  }, 2200)
}

// ---- Orders ----
// Cart-item key prefixes, per addToCart() call sites — the API takes
// kind + id, so the id is recovered from the key.
const KEY_PREFIX = { sim: 'sim-', phone: 'phone-', accessory: 'acc-', landline: 'landline-', domain: 'domain-', pack: 'pack-' }

function apiItemId(item) {
  const prefix = KEY_PREFIX[item.kind]
  if (!prefix || typeof item.key !== 'string' || !item.key.startsWith(prefix)) return null
  const id = item.key.slice(prefix.length)
  return item.kind === 'sim' ? Number(id) : id
}

// API order → frontend order shape (what PanelOrders / TrackOrderModal /
// the checkout confirmation render). Keys are re-synthesized so the
// panel's reorder flow keeps working.
export function mapApiOrder(o) {
  return {
    code: o.code,
    status: o.status,
    items: (o.items || []).map((it) => ({
      key: `${KEY_PREFIX[it.kind] || ''}${it.item_id}`,
      kind: it.kind,
      title: it.title,
      subtitle: it.subtitle || '',
      price: it.price,
      qty: it.qty,
      discountPct: it.discount_pct || 0,
    })),
    total: o.subtotal,
    discount: o.discount,
    groupDiscount: 0,
    shipping: o.shipping,
    payable: o.payable,
    promoCode: o.promo_code || '',
    customer: {
      name: o.customer?.name || '',
      mobile: o.customer?.mobile || '',
      province: o.customer?.province || '',
      city: o.customer?.city || '',
      address: o.customer?.address || '',
      postalCode: o.customer?.postal_code || '',
    },
    deliverySlot: o.delivery_slot || '',
    dateFa: o.date_fa || '',
    dateIso: o.date_iso || '',
  }
}

export function makeTrackingCode() {
  const digits = String(Math.floor(100000 + Math.random() * 900000))
  return `SP-${digits}`
}

export function normalizeCode(input) {
  const en = toEnDigits(String(input || '')).toUpperCase().replace(/[^A-Z0-9]/g, '')
  if (!en) return ''
  return en.startsWith('SP') ? `SP-${en.slice(2)}` : `SP-${en}`
}

// Saves an order and returns it. In API mode the order is created on
// the server (POST /orders — the server re-prices from the DB, generates
// the SP- code and marks unique numbers sold) and the SERVER order is
// what is saved locally and returned, so the confirmation screen shows
// server truth. A failed API call returns null — the caller keeps the
// local draft and shows the error instead of a fake confirmation.
export async function saveOrder(order) {
  if (USE_API) {
    const items = (order.items || [])
      .map((item) => {
        const id = apiItemId(item)
        if (id === null || id === '' || (typeof id === 'number' && !Number.isFinite(id))) return null
        return { kind: item.kind, id, qty: Math.max(1, Math.floor(Number(item.qty) || 1)) }
      })
      .filter(Boolean)
    if (items.length === 0) return null
    const token = getApiToken()
    const res = await apiFetch('/orders', {
      method: 'POST',
      ...(token ? { token } : {}),
      body: {
        items,
        ...(order.promoCode ? { promo_code: order.promoCode } : {}),
        customer: {
          name: order.customer?.name || '',
          mobile: order.customer?.mobile || '',
          province: order.customer?.province || '',
          city: order.customer?.city || '',
          address: order.customer?.address || '',
          postal_code: order.customer?.postalCode || '',
        },
        delivery_slot: order.deliverySlot || '',
      },
    })
    if (!res.ok || !res.data || !res.data.order) return null
    const mapped = mapApiOrder(res.data.order)
    const orders = load(ORDERS_KEY, [])
    orders.push(mapped)
    save(ORDERS_KEY, orders)
    return mapped
  }
  const orders = load(ORDERS_KEY, [])
  orders.push(order)
  save(ORDERS_KEY, orders)
  return order
}

export async function findOrder(code) {
  const normalized = normalizeCode(code)
  if (!normalized) return null
  if (USE_API) {
    const res = await apiFetch(`/orders/${encodeURIComponent(normalized)}`)
    if (res.ok && res.data && res.data.order) return mapApiOrder(res.data.order)
    // 404/other API failure: fall through to the local list.
  }
  const orders = load(ORDERS_KEY, [])
  return orders.find((o) => o.code === normalized) || null
}

// Logged-in buyer's orders from the API (GET /orders, Sanctum).
// Returns [] when signed out or on any failure; the caller merges with
// the local (guest/demo) orders.
export async function listMyOrders() {
  const token = getApiToken()
  if (!USE_API || !token) return []
  const res = await apiFetch('/orders', { token })
  if (!res.ok || !res.data) return []
  const list = Array.isArray(res.data) ? res.data : res.data.data || []
  return list.map(mapApiOrder)
}

export function isValidMobile(value) {
  const digits = toEnDigits(String(value || '')).replace(/[\s-]/g, '')
  return /^09\d{9}$/.test(digits)
}
