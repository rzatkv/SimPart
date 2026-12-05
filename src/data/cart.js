// Client-side cart + orders for the SimPart demo (no backend, no payment).
// Cart persists in localStorage (simpart-cart); orders in simpart-orders.
import { reactive, computed, ref } from 'vue'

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

export function applyPromo(code) {
  const clean = String(code || '').trim().toUpperCase()
  if (!clean) return { ok: false, error: 'کد تخفیف را وارد کنید.' }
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
export function makeTrackingCode() {
  const digits = String(Math.floor(100000 + Math.random() * 900000))
  return `SP-${digits}`
}

export function normalizeCode(input) {
  const en = toEnDigits(String(input || '')).toUpperCase().replace(/[^A-Z0-9]/g, '')
  if (!en) return ''
  return en.startsWith('SP') ? `SP-${en.slice(2)}` : `SP-${en}`
}

export function saveOrder(order) {
  const orders = load(ORDERS_KEY, [])
  orders.push(order)
  save(ORDERS_KEY, orders)
  return order
}

export function findOrder(code) {
  const normalized = normalizeCode(code)
  if (!normalized) return null
  const orders = load(ORDERS_KEY, [])
  return orders.find((o) => o.code === normalized) || null
}

export function isValidMobile(value) {
  const digits = toEnDigits(String(value || '')).replace(/[\s-]/g, '')
  return /^09\d{9}$/.test(digits)
}
