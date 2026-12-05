<template>
  <section class="admin-orders">
    <div class="orders-head">
      <h2>سفارش‌ها</h2>
      <p class="orders-count">{{ faDigits(visibleOrders.length) }} از {{ faDigits(filteredOrders.length) }} سفارش</p>
    </div>

    <!-- ===== حالت فهرست ===== -->
    <div v-if="!selectedOrder">
      <div class="orders-toolbar">
        <input
          v-model="search"
          type="search"
          class="search-input"
          placeholder="جستجو با کد سفارش، نام یا موبایل مشتری…"
          aria-label="جستجوی سفارش"
        />
        <div class="status-chips" role="group" aria-label="فیلتر وضعیت">
          <button
            v-for="s in ['همه', ...STATUSES]"
            :key="s"
            type="button"
            class="chip"
            :class="{ active: statusFilter === s }"
            @click="statusFilter = s"
          >
            {{ s }}
          </button>
        </div>
      </div>

      <div v-if="filteredOrders.length === 0" class="empty-note">
        سفارشی با این مشخصات یافت نشد.
      </div>

      <div v-else class="table-wrap">
        <table class="orders-table">
          <thead>
            <tr>
              <th>کد سفارش</th>
              <th>مشتری</th>
              <th>موبایل</th>
              <th>مبلغ قابل پرداخت</th>
              <th>وضعیت</th>
              <th>تاریخ</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="order in visibleOrders"
              :key="order.code"
              class="order-row"
              @click="openDetail(order.code)"
            >
              <td class="code-cell" dir="ltr">{{ faDigits(order.code) }}</td>
              <td>{{ customerName(order) }}</td>
              <td class="mobile-cell">{{ faDigits(customerMobile(order)) }}</td>
              <td>{{ faPrice(order.payable || 0) }} تومان</td>
              <td><span class="status-chip" :class="statusClass(orderStatus(order))">{{ orderStatus(order) }}</span></td>
              <td>{{ order.dateFa || '—' }}</td>
              <td class="row-actions" @click.stop>
                <a class="print-btn" :href="link(`/admin/orders/${order.code}/label`)">چاپ برچسب پستی</a>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="filteredOrders.length > visibleOrders.length" class="more-wrap">
        <button type="button" class="more-btn" @click="visibleCount += 20">نمایش بیشتر</button>
      </div>
    </div>

    <!-- ===== حالت جزئیات ===== -->
    <div v-else class="order-detail">
      <div class="detail-top">
        <button type="button" class="back-btn" @click="closeDetail">بازگشت به فهرست سفارش‌ها</button>
        <a class="print-btn" :href="link(`/admin/orders/${selectedOrder.code}/label`)">چاپ برچسب پستی</a>
      </div>

      <div class="detail-head">
        <div>
          <span class="detail-label">کد پیگیری سفارش</span>
          <p class="detail-code" dir="ltr">{{ faDigits(selectedOrder.code) }}</p>
        </div>
        <span class="status-chip big" :class="statusClass(orderStatus(selectedOrder))">{{ orderStatus(selectedOrder) }}</span>
      </div>

      <!-- خط زمانی وضعیت -->
      <ol class="timeline">
        <li
          v-for="(step, i) in STATUSES.slice(0, 4)"
          :key="step"
          :class="{ done: timelineIndex >= i, current: timelineIndex === i, cancelled: isCancelled }"
        >
          <span class="dot">{{ faDigits(i + 1) }}</span>
          <span class="step-label">{{ step }}</span>
        </li>
      </ol>
      <p v-if="isCancelled" class="cancelled-note">این سفارش لغو شده است.</p>

      <!-- اقلام -->
      <h3 class="detail-section-title">اقلام سفارش</h3>
      <div class="table-wrap">
        <table class="items-table">
          <thead>
            <tr>
              <th>عنوان</th>
              <th>تعداد</th>
              <th>قیمت واحد</th>
              <th>جمع</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in selectedOrder.items || []" :key="item.key || item.title">
              <td>
                {{ item.title }}
                <span v-if="item.subtitle" class="item-sub">{{ item.subtitle }}</span>
              </td>
              <td>{{ faDigits(item.qty || 1) }}</td>
              <td>{{ faPrice(item.price || 0) }} تومان</td>
              <td>{{ faPrice((item.price || 0) * (item.qty || 1)) }} تومان</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="detail-grid">
        <!-- مشتری و آدرس -->
        <div class="detail-card">
          <h3 class="detail-section-title">مشتری و آدرس تحویل</h3>
          <dl class="kv">
            <div><dt>نام مشتری</dt><dd>{{ customerName(selectedOrder) }}</dd></div>
            <div><dt>موبایل</dt><dd>{{ faDigits(customerMobile(selectedOrder)) }}</dd></div>
            <div v-if="orderGroup(selectedOrder)"><dt>گروه کاربری</dt><dd><span class="group-chip" :style="{ background: orderGroup(selectedOrder).color || 'var(--muted)' }">{{ orderGroup(selectedOrder).name }}</span></dd></div>
            <div><dt>استان</dt><dd>{{ customerProvince(selectedOrder) }}</dd></div>
            <div><dt>شهر</dt><dd>{{ customerCity(selectedOrder) }}</dd></div>
            <div><dt>نشانی</dt><dd>{{ customerAddress(selectedOrder) }}</dd></div>
            <div><dt>کد پستی</dt><dd>{{ faDigits(customerPostal(selectedOrder)) }}</dd></div>
            <div v-if="selectedOrder.deliverySlot"><dt>زمان تحویل</dt><dd>{{ selectedOrder.deliverySlot }}</dd></div>
            <div><dt>تاریخ ثبت</dt><dd>{{ selectedOrder.dateFa || '—' }}</dd></div>
          </dl>
        </div>

        <!-- صورت‌حساب -->
        <div class="detail-card">
          <h3 class="detail-section-title">صورت‌حساب</h3>
          <dl class="kv">
            <div><dt>جمع اقلام</dt><dd>{{ faPrice(selectedOrder.total || 0) }} تومان</dd></div>
            <div><dt>تخفیف</dt><dd>{{ faPrice(selectedOrder.discount || 0) }} تومان</dd></div>
            <div>
              <dt>هزینه ارسال</dt>
              <dd>{{ (selectedOrder.shipping || 0) === 0 ? 'رایگان' : faPrice(selectedOrder.shipping) + ' تومان' }}</dd>
            </div>
            <div v-if="selectedOrder.promoCode"><dt>کد تخفیف</dt><dd dir="ltr">{{ selectedOrder.promoCode }}</dd></div>
            <div class="total-row"><dt>مبلغ قابل پرداخت</dt><dd>{{ faPrice(selectedOrder.payable || 0) }} تومان</dd></div>
          </dl>
        </div>
      </div>

      <!-- تغییر وضعیت -->
      <div class="detail-card status-card">
        <h3 class="detail-section-title">تغییر وضعیت سفارش</h3>
        <div class="status-form">
          <select v-model="newStatus" :disabled="!canEditOrders" aria-label="وضعیت جدید سفارش">
            <option v-for="s in STATUSES" :key="s" :value="s">{{ s }}</option>
          </select>
          <button type="button" class="save-btn" :disabled="!canEditOrders || newStatus === orderStatus(selectedOrder)" @click="saveStatus">
            ثبت
          </button>
        </div>
        <p v-if="!canEditOrders" class="perm-note">دسترسی شما فقط مشاهده است؛ تغییر وضعیت سفارش نیازمند دسترسی ویرایش سفارش‌هاست.</p>
        <p v-if="saveMsg" class="save-msg">{{ saveMsg }}</p>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { listAdminOrders, getAdminOrder, updateAdminOrderStatus, canAdmin } from '../../data/admin.js'
import { getUserGroup } from '../../data/groups.js'
import { faDigits, faPrice } from '../../data/store.js'
import { toEnDigits } from '../../data/cart.js'
import { link } from '../../router.js'

const props = defineProps({ code: { type: String, default: '' } })

const STATUSES = ['ثبت شده', 'در حال آماده‌سازی', 'ارسال شده', 'تحویل شده', 'لغو شده']

const orders = ref([])
const search = ref('')
const statusFilter = ref('همه')
const visibleCount = ref(20)
const selectedCode = ref(props.code || '')
const newStatus = ref('')
const saveMsg = ref('')

const canEditOrders = computed(() => {
  try {
    return canAdmin('orders.edit')
  } catch {
    return false
  }
})

function reload() {
  try {
    orders.value = listAdminOrders() || []
  } catch {
    orders.value = []
  }
  orders.value.sort((a, b) => String(b.dateIso || '').localeCompare(String(a.dateIso || '')))
}

reload()

const orderStatus = (order) => order.status || 'ثبت شده'
const customerName = (order) => order.customer?.name || order.name || '—'
const customerMobile = (order) => order.customer?.mobile || order.mobile || ''
const customerProvince = (order) => order.customer?.province || '—'
const customerCity = (order) => order.customer?.city || '—'
const customerAddress = (order) => order.customer?.address || '—'
const customerPostal = (order) => order.customer?.postalCode || '—'
const orderGroup = (order) => {
  try {
    return getUserGroup(customerMobile(order)) || null
  } catch {
    return null
  }
}

function statusClass(status) {
  return {
    'ثبت شده': 'st-registered',
    'در حال آماده‌سازی': 'st-preparing',
    'ارسال شده': 'st-shipped',
    'تحویل شده': 'st-delivered',
    'لغو شده': 'st-cancelled',
  }[status] || ''
}

const filteredOrders = computed(() => {
  const q = toEnDigits(search.value.trim()).toLowerCase()
  return orders.value.filter((o) => {
    if (statusFilter.value !== 'همه' && orderStatus(o) !== statusFilter.value) return false
    if (!q) return true
    const hay = [
      toEnDigits(o.code || '').toLowerCase(),
      customerName(o),
      toEnDigits(customerMobile(o)),
    ].join(' ')
    return hay.includes(q)
  })
})

const visibleOrders = computed(() => filteredOrders.value.slice(0, visibleCount.value))

const selectedOrder = computed(() => {
  if (!selectedCode.value) return null
  return orders.value.find((o) => o.code === selectedCode.value) || null
})

const timelineIndex = computed(() => {
  if (!selectedOrder.value) return -1
  return STATUSES.indexOf(orderStatus(selectedOrder.value))
})

const isCancelled = computed(() => selectedOrder.value && orderStatus(selectedOrder.value) === 'لغو شده')

function openDetail(code) {
  selectedCode.value = code
  saveMsg.value = ''
  const order = orders.value.find((o) => o.code === code)
  newStatus.value = order ? orderStatus(order) : STATUSES[0]
}

function closeDetail() {
  selectedCode.value = ''
  saveMsg.value = ''
}

watch(selectedCode, () => {
  if (selectedOrder.value) newStatus.value = orderStatus(selectedOrder.value)
})

function saveStatus() {
  if (!selectedOrder.value || !canEditOrders.value) return
  try {
    const ok = updateAdminOrderStatus(selectedOrder.value.code, newStatus.value)
    if (ok === false) {
      saveMsg.value = 'ذخیره وضعیت انجام نشد؛ سفارش یافت نشد.'
      return
    }
    reload()
    saveMsg.value = 'وضعیت سفارش به‌روزرسانی شد.'
  } catch {
    saveMsg.value = 'ذخیره وضعیت انجام نشد؛ دوباره تلاش کنید.'
  }
}

// If the shell mounts this view with a code prop (deep link to a detail),
// keep the detail in sync with the freshest order data.
watch(
  () => props.code,
  (code) => {
    if (code) openDetail(code)
  },
)
</script>

<style scoped>
.admin-orders {
  width: 100%;
  max-width: 100%;
  min-width: 0;
}

.orders-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}

.orders-head h2 {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
  color: var(--text);
}

.orders-count {
  margin: 0;
  color: var(--muted);
  font-size: 13px;
}

.orders-toolbar {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-bottom: 16px;
}

.search-input {
  width: 100%;
  max-width: 460px;
  padding: 11px 14px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-family: inherit;
  font-size: 14px;
  outline: none;
}

.search-input:focus {
  border-color: var(--accent-a);
}

.search-input::placeholder {
  color: var(--muted);
}

.status-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.chip {
  padding: 7px 14px;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-family: inherit;
  font-size: 13px;
  cursor: pointer;
}

.chip.active {
  background: var(--accent-grad);
  border-color: transparent;
  color: #fff;
  font-weight: 700;
}

.table-wrap {
  width: 100%;
  overflow-x: auto;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
}

.orders-table,
.items-table {
  width: 100%;
  min-width: 640px;
  border-collapse: collapse;
  font-size: 14px;
}

.orders-table th,
.orders-table td,
.items-table th,
.items-table td {
  padding: 11px 14px;
  text-align: right;
  border-bottom: 1px solid var(--border);
  color: var(--text);
  white-space: nowrap;
}

.orders-table th,
.items-table th {
  color: var(--muted);
  font-size: 13px;
  font-weight: 700;
  background: var(--surface-strong);
}

.orders-table tbody tr:last-child td,
.items-table tbody tr:last-child td {
  border-bottom: 0;
}

.order-row {
  cursor: pointer;
}

.order-row:hover {
  background: var(--surface-strong);
}

.code-cell {
  font-weight: 700;
  color: var(--accent-a);
}

.mobile-cell {
  direction: ltr;
  text-align: right;
}

.status-chip {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}

.status-chip.big {
  font-size: 14px;
  padding: 7px 16px;
}

.st-registered { background: rgba(14, 165, 233, 0.16); color: #0284c7; }
.st-preparing { background: rgba(240, 144, 16, 0.16); color: #b45309; }
.st-shipped { background: rgba(124, 58, 237, 0.16); color: #7c3aed; }
.st-delivered { background: rgba(22, 163, 74, 0.16); color: #15803d; }
.st-cancelled { background: rgba(220, 38, 38, 0.16); color: #b91c1c; }

html[data-theme='dark'] .st-registered { color: #7dd3fc; }
html[data-theme='dark'] .st-preparing { color: #fbbf24; }
html[data-theme='dark'] .st-shipped { color: #c4b5fd; }
html[data-theme='dark'] .st-delivered { color: #86efac; }
html[data-theme='dark'] .st-cancelled { color: #fca5a5; }

.row-actions {
  text-align: left;
}

.print-btn {
  display: inline-block;
  padding: 7px 13px;
  border-radius: 10px;
  background: var(--accent-grad);
  color: #fff;
  font-size: 13px;
  font-weight: 700;
  text-decoration: none;
  white-space: nowrap;
  cursor: pointer;
  border: 0;
}

.more-wrap {
  display: flex;
  justify-content: center;
  margin-top: 16px;
}

.more-btn {
  padding: 10px 26px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.empty-note {
  padding: 32px 16px;
  text-align: center;
  color: var(--muted);
  border: 1px dashed var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
}

/* ---- Detail ---- */
.detail-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}

.back-btn {
  padding: 9px 16px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.detail-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  padding: 16px 18px;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  margin-bottom: 16px;
}

.detail-label {
  display: block;
  font-size: 13px;
  color: var(--muted);
  margin-bottom: 4px;
}

.detail-code {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
  color: var(--accent-a);
}

.timeline {
  list-style: none;
  display: flex;
  gap: 8px;
  padding: 0;
  margin: 0 0 16px;
  flex-wrap: wrap;
}

.timeline li {
  flex: 1;
  min-width: 120px;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  color: var(--muted);
  font-size: 13px;
}

.timeline .dot {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 26px;
  height: 26px;
  flex: 0 0 26px;
  border-radius: 50%;
  background: var(--chip-bg);
  font-weight: 800;
  font-size: 13px;
}

.timeline li.done {
  color: var(--text);
  border-color: var(--accent-a);
}

.timeline li.done .dot {
  background: var(--accent-grad);
  color: #fff;
}

.timeline li.current {
  font-weight: 800;
}

.timeline li.cancelled {
  border-color: #dc2626;
  color: #b91c1c;
}

.timeline li.cancelled .dot {
  background: rgba(220, 38, 38, 0.16);
  color: #b91c1c;
}

.cancelled-note {
  margin: -8px 0 16px;
  color: #b91c1c;
  font-weight: 700;
  font-size: 14px;
}

.detail-section-title {
  margin: 0 0 12px;
  font-size: 16px;
  font-weight: 800;
  color: var(--text);
}

.detail-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  margin-top: 16px;
}

.detail-card {
  padding: 16px 18px;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
  min-width: 0;
}

.kv {
  margin: 0;
}

.kv > div {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  padding: 8px 0;
  border-bottom: 1px solid var(--border);
  font-size: 14px;
}

.kv > div:last-child {
  border-bottom: 0;
}

.kv dt {
  color: var(--muted);
  flex: 0 0 auto;
}

.kv dd {
  margin: 0;
  color: var(--text);
  text-align: left;
  overflow-wrap: anywhere;
}

.kv .total-row {
  border-top: 2px solid var(--border);
  font-weight: 800;
}

.kv .total-row dd {
  color: var(--accent-a);
}

.item-sub {
  display: block;
  font-size: 12px;
  color: var(--muted);
}

.status-card {
  margin-top: 16px;
}

.status-form {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.status-form select {
  flex: 1;
  min-width: 200px;
  padding: 11px 12px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border);
  background: var(--surface-strong);
  color: var(--text);
  font-family: inherit;
  font-size: 14px;
  outline: none;
}

.status-form select:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.save-btn {
  padding: 11px 26px;
  border: 0;
  border-radius: var(--radius-sm);
  background: var(--accent-grad);
  color: #fff;
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.save-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.perm-note {
  margin: 12px 0 0;
  color: var(--muted);
  font-size: 13px;
}

.save-msg {
  margin: 12px 0 0;
  color: #15803d;
  font-size: 13px;
  font-weight: 700;
}

.group-chip {
  display: inline-block;
  color: #fff;
  border-radius: 999px;
  padding: 2px 12px;
  font-size: 12px;
  font-weight: 800;
}

@media (max-width: 720px) {
  .detail-grid {
    grid-template-columns: 1fr;
  }

  .orders-table,
  .items-table {
    min-width: 560px;
  }
}
</style>
