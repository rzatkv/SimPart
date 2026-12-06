<template>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <h2>سفارش‌های <span class="grad">من</span></h2>
        <p>سفارش‌هایی که در سیم‌پارت ثبت کرده‌اید؛ برای پیگیری، کد SP- را نگه دارید.</p>
      </div>

      <!-- Empty state: orders are real only — never seeded -->
      <div v-if="orders.length === 0" class="empty-note">
        هنوز سفارشی ثبت نکرده‌اید.
        <div class="empty-actions">
          <a class="slide-cta" :href="link('/sim')">مشاهده سیم‌کارت‌ها</a>
          <a class="ghost-btn" :href="link('/phones')">مشاهده گوشی‌ها</a>
        </div>
      </div>

      <div v-else class="orders-list">
        <article v-for="order in orders" :key="order.code" class="order-card">
          <div class="order-top">
            <div>
              <span class="order-code-label">کد پیگیری</span>
              <p class="order-code" dir="ltr">{{ toFa(order.code) }}</p>
            </div>
            <span class="status-chip" :class="statusClass(order)">{{ orderStatus(order) }}</span>
          </div>

          <div class="order-meta">
            <span>تاریخ: {{ order.dateFa || '—' }}</span>
            <span v-if="order.deliverySlot">تحویل: {{ order.deliverySlot }}</span>
            <span>مبلغ قابل پرداخت: <b>{{ faPrice(order.payable) }} تومان</b></span>
          </div>

          <ul class="order-items">
            <li v-for="item in order.items" :key="item.key" class="summary-row">
              <span>{{ faDigits(item.title) }} × {{ faDigits(item.qty) }}</span>
              <b>{{ faPrice(item.price * item.qty) }} تومان</b>
            </li>
          </ul>

          <div class="order-actions">
            <button type="button" class="ghost-btn" @click="copyCode(order.code)">کپی کد پیگیری</button>
            <button type="button" class="ghost-btn reorder-btn" @click="reorder(order)">سفارش دوباره</button>
            <a v-if="reorderedCode === order.code" class="row-link" :href="link('/cart')">مشاهده سبد خرید</a>
            <button type="button" class="row-link" @click="toggleDetail(order.code)">
              {{ openCode === order.code ? 'بستن جزئیات' : 'پیگیری' }}
            </button>
          </div>

          <!-- Inline tracking detail -->
          <div v-if="openCode === order.code" class="track-detail">
            <ol class="track-steps">
              <li :class="{ done: stepIndex(order) >= 0 }"><span>۱</span> ثبت شد</li>
              <li :class="{ done: stepIndex(order) >= 1 }"><span>۲</span> در حال پردازش</li>
              <li :class="{ done: stepIndex(order) >= 2 }"><span>۳</span> ارسال شد</li>
              <li :class="{ done: stepIndex(order) >= 3 }"><span>۴</span> تحویل داده شد</li>
            </ol>
            <p class="track-note">
              وضعیت فعلی سفارش شما «{{ orderStatus(order) }}» است.
              <span v-if="order.customer">
                تحویل به {{ order.customer.name }} — {{ order.customer.province }}، {{ order.customer.city }}، {{ order.customer.address }}
              </span>
            </p>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { faDigits, faPrice } from '../../data/store.js'
import { cart, toFa, showToast, addToCart, setQty, listMyOrders } from '../../data/cart.js'
import { link } from '../../router.js'

const ORDERS_KEY = 'simpart-orders'
const orders = ref([])
const openCode = ref('')
const reorderedCode = ref('')

// Demo status cycle, derived from the order age — the stored status stays
// «ثبت شده» (what checkout writes); the panel shows a sensible progression.
const STATUSES = ['ثبت شده', 'در حال پردازش', 'ارسال شده', 'تحویل داده شده']

function ageDays(order) {
  if (!order.dateIso) return 0
  const ms = Date.now() - new Date(order.dateIso).getTime()
  if (Number.isNaN(ms) || ms < 0) return 0
  return Math.floor(ms / 86400000)
}

function stepIndex(order) {
  const days = ageDays(order)
  if (days >= 5) return 3
  if (days >= 2) return 2
  if (days >= 1) return 1
  return 0
}

function orderStatus(order) {
  return STATUSES[stepIndex(order)]
}

function statusClass(order) {
  return ['st-new', 'st-processing', 'st-shipped', 'st-delivered'][stepIndex(order)]
}

async function loadOrders() {
  try {
    const raw = localStorage.getItem(ORDERS_KEY)
    const parsed = raw ? JSON.parse(raw) : []
    const list = Array.isArray(parsed) ? [...parsed] : []
    // API mode: merge the server-side orders of the signed-in buyer
    // (GET /orders); local guest/demo orders stay visible too.
    const mine = await listMyOrders()
    const seen = new Set(list.map((o) => o.code))
    for (const o of mine) {
      if (!seen.has(o.code)) list.push(o)
    }
    orders.value = [...list].reverse()
  } catch {
    orders.value = []
  }
}

function toggleDetail(code) {
  openCode.value = openCode.value === code ? '' : code
}

async function copyCode(code) {
  try {
    await navigator.clipboard.writeText(code)
    showToast('کد پیگیری کپی شد')
  } catch {
    showToast('کپی انجام نشد؛ کد را دستی بردارید')
  }
}

// Reorder: re-adds the order's stored items to the cart.
// Checkout saves items as cart snapshots ({key, kind, title, subtitle,
// price, qty, discountPct?}) — see CheckoutView.vue placeOrder().
// Items missing key/title/price are skipped; nothing here ever throws.
function reorder(order) {
  if (!order || !Array.isArray(order.items)) {
    showToast('این سفارش آیتمی برای سفارش دوباره ندارد')
    return
  }
  let added = 0
  for (const item of order.items) {
    if (!item || typeof item.key !== 'string' || !item.key) continue
    if (typeof item.title !== 'string' || !item.title) continue
    const price = Number(item.price)
    if (!Number.isFinite(price) || price < 0) continue
    const qty = Math.max(1, Math.floor(Number(item.qty) || 1))
    const existing = cart.find((c) => c.key === item.key)
    const oldQty = existing ? existing.qty : 0
    addToCart({ key: item.key, kind: item.kind, title: item.title, subtitle: item.subtitle || '', price })
    if (qty > 1) setQty(item.key, oldQty + qty)
    added += 1
  }
  if (added === 0) {
    showToast('این سفارش آیتمی برای سفارش دوباره ندارد')
    return
  }
  reorderedCode.value = order.code
  showToast('به سبد خرید اضافه شد')
}

onMounted(loadOrders)
</script>

<style scoped>
.orders-list { display: flex; flex-direction: column; gap: 16px; max-width: 760px; }
.order-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 20px;
}
.order-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
.order-code-label { font-size: 12px; color: var(--muted); }
.order-code { font-size: 26px; font-weight: 800; color: var(--accent-a); margin: 2px 0 0; letter-spacing: 2px; }
.status-chip {
  border-radius: 999px;
  padding: 5px 14px;
  font-size: 13px;
  font-weight: 700;
  white-space: nowrap;
}
.st-new { background: #dbeafe; color: #1d4ed8; }
.st-processing { background: #fef3c7; color: #b45309; }
.st-shipped { background: #e0e7ff; color: #4338ca; }
.st-delivered { background: #dcfce7; color: #15803d; }
html[data-theme="dark"] .st-new { background: #1e3a8a; color: #bfdbfe; }
html[data-theme="dark"] .st-processing { background: #78350f; color: #fde68a; }
html[data-theme="dark"] .st-shipped { background: #312e81; color: #c7d2fe; }
html[data-theme="dark"] .st-delivered { background: #14532d; color: #bbf7d0; }
.order-meta {
  display: flex; flex-wrap: wrap; gap: 6px 20px;
  margin: 12px 0; font-size: 13px; color: var(--muted);
}
.order-meta b { color: var(--text); }
.order-items { list-style: none; margin: 0; padding: 12px 0; border-top: 1px solid var(--border); }
.summary-row { display: flex; justify-content: space-between; gap: 12px; font-size: 14px; color: var(--text); padding: 4px 0; }
.order-actions { display: flex; gap: 16px; align-items: center; margin-top: 8px; flex-wrap: wrap; }
.row-link { background: none; border: 0; padding: 0; color: var(--accent-a); font-size: 14px; font-weight: 700; cursor: pointer; font-family: inherit; }
.track-detail { margin-top: 16px; padding-top: 16px; border-top: 1px dashed var(--border); }
.track-steps {
  list-style: none; display: flex; gap: 8px; padding: 0; margin: 0 0 12px; flex-wrap: wrap;
}
.track-steps li {
  flex: 1; min-width: 110px; display: flex; align-items: center; gap: 8px;
  background: var(--bg); border: 1px solid var(--border); border-radius: 10px;
  padding: 8px 10px; font-size: 13px; font-weight: 700; color: var(--muted);
}
.track-steps li span {
  width: 22px; height: 22px; flex: none; display: grid; place-items: center;
  border-radius: 50%; background: var(--chip-bg); font-size: 12px;
}
.track-steps li.done { color: var(--text); border-color: var(--accent-a); }
.track-steps li.done span { background: #16a34a; color: #fff; }
.track-note { margin: 0; font-size: 14px; color: var(--muted); line-height: 1.9; }
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 16px; line-height: 2;
}
.empty-actions { display: flex; gap: 10px; justify-content: center; margin-top: 14px; flex-wrap: wrap; }
.ghost-btn {
  background: transparent; color: var(--text); border: 1px solid var(--border);
  border-radius: 12px; padding: 10px 18px; font-weight: 700; font-family: inherit;
  cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px;
}
@media (max-width: 560px) {
  .order-card { padding: 16px 14px; }
  .order-code { font-size: 22px; }
}
</style>
