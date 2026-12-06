// Panel demo stores for the SimPart user panel (static demo — no backend).
// Everything persists in localStorage. Demo seed data is written ONLY on
// first use, when the storage key is empty. Orders are NOT seeded here —
// PanelOrders reads the real orders in simpart-orders only.
import { ref, computed } from 'vue'

const TICKETS_KEY = 'simpart-tickets'
const MESSAGES_KEY = 'simpart-messages'
const BOOKMARKS_KEY = 'simpart-bookmarks'
const VISITS_KEY = 'simpart-visits'
const WALLET_KEY = 'simpart-wallet'
const TRANSACTIONS_KEY = 'simpart-transactions'
const ADDRESSES_KEY = 'simpart-addresses'

function uid() {
  return `p${Date.now().toString(36)}${Math.random().toString(36).slice(2, 7)}`
}

function faDate(daysAgo = 0) {
  const d = new Date(Date.now() - daysAgo * 86400000)
  return d.toLocaleDateString('fa-IR')
}

function isoDate(daysAgo = 0) {
  return new Date(Date.now() - daysAgo * 86400000).toISOString()
}

function load(key, fallback) {
  try {
    const raw = localStorage.getItem(key)
    if (raw === null) return { found: false, value: fallback }
    const parsed = JSON.parse(raw)
    return { found: true, value: parsed }
  } catch {
    return { found: false, value: fallback }
  }
}

function save(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value))
  } catch {
    /* storage unavailable — panel data lives for this session only */
  }
}

// ---- Tickets ----
const ticketSeed = () => [
  {
    id: uid(),
    title: 'پیگیری وضعیت سفارشم',
    section: 'سفارش',
    department: 'پشتیبانی فروش',
    text: 'سلام، سفارشم را ثبت کرده‌ام و می‌خواهم بدانم چه زمانی ارسال می‌شود.',
    fileName: '',
    status: 'در حال بررسی',
    dateFa: faDate(2),
    dateIso: isoDate(2),
  },
]

const _tickets = load(TICKETS_KEY, null)
if (!_tickets.found) save(TICKETS_KEY, ticketSeed())
export const tickets = ref(_tickets.found ? _tickets.value : load(TICKETS_KEY, []).value)

export function addTicket({ title, section, department, text, fileName = '' }) {
  const ticket = {
    id: uid(),
    title: String(title || '').trim(),
    section,
    department,
    text: String(text || '').trim(),
    fileName: fileName || '',
    status: 'باز',
    dateFa: faDate(0),
    dateIso: isoDate(0),
  }
  tickets.value.unshift(ticket)
  save(TICKETS_KEY, tickets.value)
  return ticket
}

// ---- Messages (inbox) ----
const messageSeed = () => [
  {
    id: uid(),
    sender: 'پشتیبانی سیم‌پارت',
    subject: 'به سیم‌پارت خوش آمدید',
    body: 'سلام و خوش آمدید! حساب کاربری شما با موفقیت ساخته شد. از بخش «سفارش‌های من» می‌توانید سفارش‌های خود را پیگیری کنید و از بخش «کیف پول» اعتبار خود را افزایش دهید.',
    read: false,
    dateFa: faDate(0),
    dateIso: isoDate(0),
  },
  {
    id: uid(),
    sender: 'پشتیبانی سیم‌پارت',
    subject: 'سیم‌کارت‌های رند جدید اضافه شد',
    body: 'شماره‌های رند 0912 و 0919 تازه به ویترین اضافه شده‌اند. پیش از اتمام موجودی، شماره مورد علاقه خود را انتخاب کنید.',
    read: false,
    dateFa: faDate(1),
    dateIso: isoDate(1),
  },
  {
    id: uid(),
    sender: 'مدیریت فروشگاه',
    subject: 'تخفیف ویژه گوشی‌های سامسونگ',
    body: 'تا پایان هفته، گوشی‌های سامسونگ با تخفیف ویژه عرضه می‌شوند. برای مشاهده به بخش گوشی موبایل سر بزنید.',
    read: true,
    dateFa: faDate(3),
    dateIso: isoDate(3),
  },
]

const _messages = load(MESSAGES_KEY, null)
if (!_messages.found) save(MESSAGES_KEY, messageSeed())
export const messages = ref(_messages.found ? _messages.value : load(MESSAGES_KEY, []).value)

export function markMessageRead(id) {
  const m = messages.value.find((x) => x.id === id)
  if (m && !m.read) {
    m.read = true
    save(MESSAGES_KEY, messages.value)
  }
}

// ---- Bookmarks (علاقه‌مندی‌ها) ----
const bookmarkSeed = () => [
  { id: uid(), kind: 'sim', refId: 3, title: '۰۹۱۲ ۱۱۱ ۲۲۳۳', subtitle: 'همراه اول — دائمی، رند', price: 12000000 },
  { id: uid(), kind: 'phone', refId: 'a55', title: 'Galaxy A55 5G', subtitle: 'سامسونگ', price: 21500000 },
  { id: uid(), kind: 'acc', refId: 'acc2', title: 'قاب چرمی مگ‌سیف', subtitle: 'آیفون ۱۳', price: 890000 },
]

const _bookmarks = load(BOOKMARKS_KEY, null)
if (!_bookmarks.found) save(BOOKMARKS_KEY, bookmarkSeed())
export const bookmarks = ref(_bookmarks.found ? _bookmarks.value : load(BOOKMARKS_KEY, []).value)

export function isBookmarked(kind, refId) {
  return bookmarks.value.some((b) => b.kind === kind && String(b.refId) === String(refId))
}

export function addBookmark({ kind, refId, title, subtitle = '', price = 0 }) {
  if (isBookmarked(kind, refId)) return null
  const item = { id: uid(), kind, refId, title, subtitle, price }
  bookmarks.value.unshift(item)
  save(BOOKMARKS_KEY, bookmarks.value)
  return item
}

export function removeBookmark(id) {
  const i = bookmarks.value.findIndex((b) => b.id === id)
  if (i >= 0) {
    bookmarks.value.splice(i, 1)
    save(BOOKMARKS_KEY, bookmarks.value)
  }
}

// ---- Visits (بازدیدها) ----
const visitSeed = () => [
  { id: uid(), kind: 'sim', refId: 3, title: '۰۹۱۲ ۱۱۱ ۲۲۳۳', subtitle: 'همراه اول — دائمی، رند', dateFa: faDate(0), dateIso: isoDate(0) },
  { id: uid(), kind: 'phone', refId: 'a55', title: 'Galaxy A55 5G', subtitle: 'سامسونگ', dateFa: faDate(0), dateIso: isoDate(0) },
  { id: uid(), kind: 'sim', refId: 2, title: '۰۹۳۵ ۱۲۳ ۴۵۶۷', subtitle: 'ایرانسل — دائمی', dateFa: faDate(1), dateIso: isoDate(1) },
  { id: uid(), kind: 'acc', refId: 'acc5', title: 'شارژر سریع ۲۵ وات', subtitle: 'سامسونگ', dateFa: faDate(1), dateIso: isoDate(1) },
  { id: uid(), kind: 'pack', refId: 'pk1', title: 'پک سیم‌کارت رند همراه اول 0912', subtitle: '۴ شماره رند', dateFa: faDate(2), dateIso: isoDate(2) },
  { id: uid(), kind: 'seller', refId: 's1', title: 'رامین خیابانی', subtitle: 'فروشنده ویژه — تهران', dateFa: faDate(3), dateIso: isoDate(3) },
]

const _visits = load(VISITS_KEY, null)
if (!_visits.found) save(VISITS_KEY, visitSeed())
export const visits = ref(_visits.found ? _visits.value : load(VISITS_KEY, []).value)

export function addVisit({ kind, refId, title, subtitle = '' }) {
  const item = { id: uid(), kind, refId, title, subtitle, dateFa: faDate(0), dateIso: isoDate(0) }
  visits.value.unshift(item)
  save(VISITS_KEY, visits.value)
  return item
}

// ---- Wallet ----
const walletSeed = () => ({ cash: 250000, gift: 50000 })

const _wallet = load(WALLET_KEY, null)
if (!_wallet.found) save(WALLET_KEY, walletSeed())
export const wallet = ref(_wallet.found ? _wallet.value : load(WALLET_KEY, { cash: 0, gift: 0 }).value)

export function walletBalance() {
  return Number(wallet.value.cash || 0) + Number(wallet.value.gift || 0)
}

// Demo-only top-up: records the amount locally. NO real payment happens.
export function topUp(amount, method) {
  const value = Math.max(0, Math.round(Number(amount) || 0))
  if (!value) return wallet.value
  wallet.value.cash = Number(wallet.value.cash || 0) + value
  save(WALLET_KEY, wallet.value)
  addTransaction({ title: `افزایش اعتبار کیف پول (${method || 'پرداخت آنلاین'})`, amount: value })
  return wallet.value
}

// ---- Transactions ----
const transactionSeed = () => [
  { id: uid(), title: 'افزایش اعتبار کیف پول (پرداخت آنلاین)', amount: 250000, dateFa: faDate(1), dateIso: isoDate(1) },
  { id: uid(), title: 'هدیه ثبت‌نام', amount: 50000, dateFa: faDate(4), dateIso: isoDate(4) },
]

const _transactions = load(TRANSACTIONS_KEY, null)
if (!_transactions.found) save(TRANSACTIONS_KEY, transactionSeed())
export const transactions = ref(_transactions.found ? _transactions.value : load(TRANSACTIONS_KEY, []).value)

export function addTransaction({ title, amount, dateFa = faDate(0), dateIso = isoDate(0) }) {
  const tx = { id: uid(), title: String(title || '').trim(), amount: Number(amount) || 0, dateFa, dateIso }
  transactions.value.unshift(tx)
  save(TRANSACTIONS_KEY, transactions.value)
  return tx
}

// ---- Addresses (دفترچه آدرس) ----
const addressSeed = () => [
  {
    id: uid(),
    name: 'رضا کریمی',
    mobile: '09123456789',
    province: 'تهران',
    city: 'تهران',
    address: 'خیابان ولیعصر، پلاک ۱۲، واحد ۳',
    postalCode: '1511943111',
    isDefault: true,
  },
]

const _addresses = load(ADDRESSES_KEY, null)
if (!_addresses.found) save(ADDRESSES_KEY, addressSeed())
export const addresses = ref(_addresses.found ? _addresses.value : load(ADDRESSES_KEY, []).value)

export function addAddress(data) {
  const item = { id: uid(), isDefault: addresses.value.length === 0, ...data }
  if (item.isDefault) addresses.value.forEach((a) => { a.isDefault = false })
  addresses.value.push(item)
  save(ADDRESSES_KEY, addresses.value)
  return item
}

export function updateAddress(id, data) {
  const a = addresses.value.find((x) => x.id === id)
  if (!a) return null
  Object.assign(a, data)
  save(ADDRESSES_KEY, addresses.value)
  return a
}

export function removeAddress(id) {
  const i = addresses.value.findIndex((a) => a.id === id)
  if (i < 0) return
  const wasDefault = addresses.value[i].isDefault
  addresses.value.splice(i, 1)
  if (wasDefault && addresses.value.length > 0) addresses.value[0].isDefault = true
  save(ADDRESSES_KEY, addresses.value)
}

const NOTIFICATIONS_KEY = 'simpart-notifications'

export function setDefaultAddress(id) {
  addresses.value.forEach((a) => { a.isDefault = a.id === id })
  save(ADDRESSES_KEY, addresses.value)
}

// ---- Notifications (اعلان‌ها) ----
// Demo seed ONLY on first use (when the key is empty). These are demo
// notifications, not tied to a real order — the panel has no backend yet.
const notificationSeed = () => [
  {
    id: uid(),
    title: 'سفارش شما در حال پردازش است',
    text: 'سفارش ثبت‌شده شما در حال آماده‌سازی است؛ پس از ارسال، وضعیت آن را از بخش «سفارش‌های من» می‌توانید پیگیری کنید.',
    dateFa: faDate(1),
    dateIso: isoDate(1),
    read: false,
  },
  {
    id: uid(),
    title: 'اعتبار کیف پول شما افزایش یافت',
    text: 'هدیه ثبت‌نام به کیف پول شما اضافه شد. موجودی فعلی را از بخش «کیف پول» مشاهده کنید.',
    dateFa: faDate(2),
    dateIso: isoDate(2),
    read: false,
  },
  {
    id: uid(),
    title: 'سیم‌کارت‌های رند جدید رسید',
    text: 'شماره‌های رند 0912 و 0919 تازه به ویترین اضافه شده‌اند؛ پیش از اتمام موجودی، شماره مورد علاقه خود را انتخاب کنید.',
    dateFa: faDate(3),
    dateIso: isoDate(3),
    read: true,
  },
]

const _notifications = load(NOTIFICATIONS_KEY, null)
if (!_notifications.found) save(NOTIFICATIONS_KEY, notificationSeed())
export const notifications = ref(_notifications.found ? _notifications.value : load(NOTIFICATIONS_KEY, []).value)

export const unreadNotificationsCount = computed(() => notifications.value.filter((n) => !n.read).length)

export function markNotificationRead(id) {
  const n = notifications.value.find((x) => x.id === id)
  if (n && !n.read) {
    n.read = true
    save(NOTIFICATIONS_KEY, notifications.value)
  }
}

export function markAllNotificationsRead() {
  let changed = false
  notifications.value.forEach((n) => {
    if (!n.read) {
      n.read = true
      changed = true
    }
  })
  if (changed) save(NOTIFICATIONS_KEY, notifications.value)
}
