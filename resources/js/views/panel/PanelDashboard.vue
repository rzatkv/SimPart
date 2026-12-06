<template>
  <PanelLayout section="/panel">
    <div class="panel-page">
      <div class="page-head">
        <h1>داشبورد</h1>
        <p v-if="currentUser">خوش آمدید، {{ currentUser.name }}</p>
      </div>

      <!-- سفارش‌های من — هسته فروشگاه (سبک دیجی‌کالا) -->
      <section class="panel-card orders-card" aria-label="سفارش‌های من">
        <div class="card-head">
          <h2>سفارش‌های من</h2>
          <a :href="link('/panel/orders')" class="head-link">مشاهده همه</a>
        </div>

        <div v-if="orders.length === 0" class="empty-state">
          <p>هنوز سفارشی ثبت نکرده‌اید.</p>
          <a :href="link('/sim')" class="primary-btn">مشاهده سیم‌کارت‌ها</a>
        </div>

        <ul v-else class="order-list">
          <li v-for="order in orders" :key="order.code" class="order-item">
            <div class="order-top">
              <span class="order-code" dir="ltr">{{ order.code }}</span>
              <span class="status-chip">{{ order.status || 'ثبت شده' }}</span>
            </div>
            <div class="order-meta">
              <span>{{ order.dateFa || order.dateIso || '—' }}</span>
              <span>{{ toFa(order.items ? order.items.length : 0) }} قلم کالا</span>
              <span class="order-payable">{{ faPrice(order.payable || 0) }} تومان</span>
            </div>
            <button type="button" class="ghost-btn" @click="toggleTrack(order.code)">
              {{ expandedCode === order.code ? 'بستن پیگیری' : 'پیگیری' }}
            </button>
            <div v-if="expandedCode === order.code" class="track-box">
              <p>کد پیگیری: <b dir="ltr">{{ order.code }}</b></p>
              <p>وضعیت سفارش: <b>{{ order.status || 'ثبت شده' }}</b></p>
              <p class="track-note">سفارش شما ثبت شده است؛ پس از آماده‌سازی، وضعیت آن اینجا به‌روز می‌شود.</p>
            </div>
          </li>
        </ul>
      </section>

      <!-- کارت‌های خریدار (بدون آگهی/فروشندگی — پنل فقط خریدار است) -->
      <section class="cards-grid" aria-label="خلاصه حساب کاربری">
        <div class="panel-card">
          <div class="card-head"><h2>کیف پول</h2></div>
          <p class="wallet-line">اعتبار نقدی: <b>{{ faPrice(wallet.cash) }} تومان</b></p>
          <p class="wallet-line">اعتبار هدیه: <b>{{ faPrice(wallet.gift) }} تومان</b></p>
          <p class="wallet-total">موجودی کیف پول: <b>{{ faPrice(wallet.balance) }} تومان</b></p>
          <button type="button" class="primary-btn small" @click="go('/panel/wallet')">کیف پول و تراکنش‌ها</button>
        </div>

        <div class="panel-card">
          <div class="card-head"><h2>تیکت‌های پشتیبانی</h2></div>
          <p class="big-number">{{ toFa(ticketCount) }} <span>تیکت</span></p>
          <p class="sub-line">تیکت‌های باز و بسته شما</p>
          <button type="button" class="primary-btn small" @click="go('/panel/tickets')">مشاهده تیکت‌ها</button>
        </div>

        <div class="panel-card">
          <div class="card-head"><h2>صندوق پیام</h2></div>
          <p class="big-number">{{ toFa(messageCount) }} <span>پیام</span></p>
          <p class="sub-line">پیام‌های دریافتی شما</p>
          <button type="button" class="primary-btn small" @click="go('/panel/messages')">مشاهده پیام‌ها</button>
        </div>

        <div class="panel-card">
          <div class="card-head"><h2>اعلان‌ها</h2></div>
          <p class="big-number">{{ toFa(notificationCount) }} <span>اعلان</span></p>
          <p class="sub-line">اعلان‌های تازه شما</p>
          <button type="button" class="primary-btn small" @click="go('/panel/notifications')">مشاهده اعلان‌ها</button>
        </div>

        <div class="panel-card">
          <div class="card-head"><h2>نشان شده‌ها</h2></div>
          <p class="big-number">{{ toFa(bookmarkCount) }} <span>آگهی نشان‌شده</span></p>
          <p class="sub-line">آگهی‌هایی که ذخیره کرده‌اید</p>
          <button type="button" class="primary-btn small" @click="go('/panel/bookmarks')">مشاهده نشان شده‌ها</button>
        </div>

      </section>
    </div>
  </PanelLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import PanelLayout from './PanelLayout.vue'
import { currentUser } from '../../data/auth.js'
import { go, link } from '../../router.js'
import { faPrice } from '../../data/store.js'
import { toFa } from '../../data/cart.js'

const expandedCode = ref('')

function toggleTrack(code) {
  expandedCode.value = expandedCode.value === code ? '' : code
}

function readArray(key) {
  try {
    const raw = localStorage.getItem(key)
    if (!raw) return null
    const parsed = JSON.parse(raw)
    return Array.isArray(parsed) ? parsed : null
  } catch {
    return null
  }
}

// ---- سفارش‌ها: خواندن واقعی از localStorage (کلید simpart-orders) ----
const orders = computed(() => readArray('simpart-orders') || [])

// ---- شمارنده‌های دیگر: خواندن واقعی، نبودِ داده یعنی ۰ ----
const ticketCount = computed(() => (readArray('simpart-tickets') || []).length)
const messageCount = computed(() => (readArray('simpart-messages') || []).length)
const notificationCount = computed(() => (readArray('simpart-notifications') || []).length)
const bookmarkCount = computed(() => (readArray('simpart-bookmarks') || []).length)
// ---- کیف پول: خواندن واقعی از simpart-wallet ({cash, gift} یا عدد) ----
const wallet = computed(() => {
  try {
    const raw = localStorage.getItem('simpart-wallet')
    if (!raw) return { cash: 0, gift: 0, balance: 0 }
    const parsed = JSON.parse(raw)
    if (typeof parsed === 'number' && Number.isFinite(parsed)) {
      return { cash: parsed, gift: 0, balance: parsed }
    }
    if (parsed && typeof parsed === 'object') {
      const cash = Number(parsed.cash || 0)
      const gift = Number(parsed.gift || 0)
      return { cash, gift, balance: cash + gift }
    }
    return { cash: 0, gift: 0, balance: 0 }
  } catch {
    return { cash: 0, gift: 0, balance: 0 }
  }
})
</script>

<style scoped>
.panel-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.page-head h1 {
  margin: 0;
  font-size: 24px;
  color: var(--text);
}

.page-head p {
  margin: 4px 0 0;
  color: var(--muted);
  font-size: 14px;
}

.panel-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 20px;
}

.card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 12px;
}

.card-head h2 {
  margin: 0;
  font-size: 17px;
  color: var(--text);
}

.head-link {
  color: #0f4c5c;
  font-size: 13px;
  font-weight: 700;
  text-decoration: none;
  white-space: nowrap;
}

html[data-theme='dark'] .head-link {
  color: #7dd3e0;
}

.head-link:hover {
  text-decoration: underline;
}

.empty-state {
  text-align: center;
  padding: 20px 0 8px;
}

.empty-state p {
  margin: 0 0 16px;
  color: var(--muted);
  font-size: 14px;
}

.order-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.order-item {
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 14px 16px;
  background: var(--bg);
}

.order-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}

.order-code {
  font-weight: 800;
  font-size: 15px;
  color: var(--text);
}

.status-chip {
  background: #dcfce7;
  color: #166534;
  border-radius: 999px;
  padding: 3px 12px;
  font-size: 12px;
  font-weight: 700;
}

html[data-theme='dark'] .status-chip {
  background: #14532d;
  color: #bbf7d0;
}

.order-meta {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
  margin: 10px 0 12px;
  color: var(--muted);
  font-size: 13px;
}

.order-payable {
  color: var(--text);
  font-weight: 800;
}

.track-box {
  margin-top: 12px;
  border-top: 1px dashed var(--border);
  padding-top: 12px;
}

.track-box p {
  margin: 4px 0;
  font-size: 14px;
  color: var(--text);
}

.track-note {
  color: var(--muted) !important;
  font-size: 13px !important;
}

.cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 16px;
}

.big-number {
  margin: 4px 0;
  font-size: 28px;
  font-weight: 800;
  color: var(--text);
}

.big-number span {
  font-size: 14px;
  font-weight: 600;
  color: var(--muted);
}

.sub-line {
  margin: 0 0 14px;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.8;
}

.wallet-line {
  margin: 6px 0;
  color: var(--muted);
  font-size: 14px;
}

.wallet-line b {
  color: var(--text);
}

.wallet-total {
  margin: 10px 0 14px;
  padding-top: 10px;
  border-top: 1px dashed var(--border);
  color: var(--text);
  font-size: 15px;
  font-weight: 700;
}

.primary-btn {
  display: inline-block;
  background: #0f4c5c;
  color: #fff;
  font-weight: 700;
  font-size: 14px;
  border: none;
  border-radius: 12px;
  padding: 11px 22px;
  text-decoration: none;
  cursor: pointer;
}

.primary-btn.small {
  padding: 9px 16px;
  font-size: 13px;
}

.ghost-btn {
  background: transparent;
  color: var(--text);
  border: 1px solid var(--border);
  font-weight: 700;
  font-size: 13px;
  border-radius: 10px;
  padding: 8px 16px;
  cursor: pointer;
}

@media (max-width: 560px) {
  .panel-card {
    padding: 16px 14px;
  }

  .page-head h1 {
    font-size: 20px;
  }
}
</style>
