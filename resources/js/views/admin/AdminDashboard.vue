<template>
  <div class="admin-dash">
    <div class="dash-head">
      <div>
        <h1>داشبورد مدیریت</h1>
        <p v-if="adminName" class="dash-sub">خوش آمدید، {{ adminName }}</p>
        <p v-else class="dash-sub">نمای کلی فروش، سفارش‌ها، کاربران و تیکت‌ها</p>
      </div>
      <button type="button" class="customize-btn" @click="customizeOpen = !customizeOpen">
        {{ customizeOpen ? 'بستن شخصی‌سازی' : 'شخصی‌سازی داشبورد' }}
      </button>
    </div>

    <!-- شخصی‌سازی داشبورد: نمایش/پنهان، جابه‌جایی، اندازه -->
    <section v-if="customizeOpen" class="customize-panel" aria-label="شخصی‌سازی داشبورد">
      <div class="customize-head">
        <h2>شخصی‌سازی داشبورد</h2>
        <button type="button" class="ghost-btn" @click="resetLayout">بازنشانی به پیش‌فرض</button>
      </div>
      <p class="customize-note">تغییرات بلافاصله ذخیره می‌شوند و فقط برای حساب شما اعمال می‌شوند.</p>
      <ul class="customize-list">
        <li v-for="(w, i) in layout" :key="w.id" class="customize-row">
          <label class="customize-toggle">
            <input type="checkbox" :checked="w.visible" @change="toggleVisible(w.id)" />
            <span>{{ widgetTitle(w.id) }}</span>
          </label>
          <div class="customize-controls">
            <div class="size-picker" role="group" :aria-label="'اندازه ' + widgetTitle(w.id)">
              <button
                v-for="s in ['S', 'M', 'L']"
                :key="s"
                type="button"
                class="size-btn"
                :class="{ active: w.size === s }"
                :title="sizeLabel(s)"
                @click="setSize(w.id, s)"
              >{{ s }}</button>
            </div>
            <div class="move-btns">
              <button type="button" class="move-btn" :disabled="i === 0" title="بالا" @click="moveWidget(w.id, -1)">▲</button>
              <button type="button" class="move-btn" :disabled="i === layout.length - 1" title="پایین" @click="moveWidget(w.id, 1)">▼</button>
            </div>
          </div>
        </li>
      </ul>
      <p class="customize-legend">اندازه‌ها: S کوچک (یک‌سوم ردیف) — M متوسط (نیم ردیف) — L بزرگ (تمام ردیف)</p>
    </section>

    <div class="widgets-grid">
      <section v-for="w in visibleWidgets" :key="w.id" class="widget" :class="'size-' + w.size">
        <!-- آمار کلی -->
        <template v-if="w.id === 'stats'">
          <div class="stats-grid">
            <div class="stat-card">
              <span class="stat-label">درآمد امروز</span>
              <b class="stat-value">{{ faPrice(stats.todayRevenue) }} <span>تومان</span></b>
              <span class="stat-sub">{{ faDigits(stats.todayOrders) }} سفارش امروز</span>
            </div>
            <div class="stat-card">
              <span class="stat-label">درآمد این ماه</span>
              <b class="stat-value">{{ faPrice(stats.monthRevenue) }} <span>تومان</span></b>
              <span class="stat-sub">{{ faDigits(stats.monthOrders) }} سفارش این ماه</span>
            </div>
            <div class="stat-card">
              <span class="stat-label">سفارش‌ها</span>
              <b class="stat-value">{{ faDigits(stats.todayOrders) }} <span>امروز</span> / {{ faDigits(stats.totalOrders) }} <span>کل</span></b>
              <span class="stat-sub">{{ faDigits(stats.cancelledOrders) }} سفارش لغو شده</span>
            </div>
            <div class="stat-card">
              <span class="stat-label">کاربران</span>
              <b class="stat-value">{{ faDigits(stats.totalUsers) }} <span>کاربر</span></b>
              <span class="stat-sub">{{ faDigits(stats.newUsersThisMonth) }} کاربر جدید این ماه</span>
            </div>
            <div class="stat-card">
              <span class="stat-label">تیکت‌های باز</span>
              <b class="stat-value">{{ faDigits(stats.openTickets) }} <span>تیکت</span></b>
              <span class="stat-sub">{{ faDigits(stats.totalTickets) }} تیکت در مجموع</span>
            </div>
          </div>
        </template>

        <!-- روند درآمد -->
        <template v-else-if="w.id === 'revenue-trend'">
          <div class="widget-head">
            <h2>روند درآمد</h2>
            <div class="chart-controls">
              <div class="seg" role="group" aria-label="بازه زمانی">
                <button v-for="r in ranges" :key="r.key" type="button" :class="{ active: revenueRange === r.key }" @click="revenueRange = r.key">{{ r.label }}</button>
              </div>
              <div class="seg" role="group" aria-label="نوع نمودار">
                <button v-for="t in chartTypes" :key="t.key" type="button" :class="{ active: revenueType === t.key }" @click="revenueType = t.key">{{ t.label }}</button>
              </div>
            </div>
          </div>
          <div v-if="revenueChart.buckets.length" class="chart-wrap">
            <svg viewBox="0 0 560 220" class="chart-svg" role="img" aria-label="نمودار روند درآمد">
              <defs>
                <linearGradient id="revGrad" x1="0" y1="0" x2="1" y2="0">
                  <stop offset="0%" stop-color="#ec008c" />
                  <stop offset="100%" stop-color="#7c3aed" />
                </linearGradient>
                <linearGradient id="revArea" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stop-color="#ec008c" stop-opacity="0.35" />
                  <stop offset="100%" stop-color="#7c3aed" stop-opacity="0.02" />
                </linearGradient>
              </defs>
              <g v-for="tick in revenueChart.ticks" :key="tick.label">
                <line :x1="chartArea.x0" :x2="chartArea.x1" :y1="tick.y" :y2="tick.y" class="grid-line" />
                <text :x="chartArea.x1 + 6" :y="tick.y + 4" class="axis-label">{{ tick.label }}</text>
              </g>
              <path v-if="revenueType === 'area'" :d="revenueChart.areaPath" fill="url(#revArea)" />
              <path v-if="revenueType !== 'bar'" :d="revenueChart.linePath" fill="none" stroke="url(#revGrad)" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />
              <g v-if="revenueType === 'bar'">
                <rect v-for="bar in revenueChart.bars" :key="bar.x" :x="bar.x" :y="bar.y" :width="bar.w" :height="bar.h" rx="3" fill="url(#revGrad)" />
              </g>
              <g v-if="revenueType !== 'bar'">
                <circle v-for="p in revenueChart.points" :key="p.x" :cx="p.x" :cy="p.y" r="3" fill="#fff" stroke="#a21caf" stroke-width="2" />
              </g>
              <g v-for="lab in revenueChart.xLabels" :key="lab.x">
                <text :x="lab.x" :y="210" text-anchor="middle" class="axis-label">{{ lab.label }}</text>
              </g>
            </svg>
            <p class="chart-total">مجموع بازه: <b>{{ faPrice(revenueChart.total) }} تومان</b></p>
          </div>
          <p v-else class="empty-note">در این بازه سفارشی ثبت نشده است.</p>
        </template>

        <!-- روند سفارش‌ها -->
        <template v-else-if="w.id === 'orders-trend'">
          <div class="widget-head">
            <h2>روند سفارش‌ها</h2>
            <div class="chart-controls">
              <div class="seg" role="group" aria-label="بازه زمانی">
                <button v-for="r in ranges" :key="r.key" type="button" :class="{ active: ordersRange === r.key }" @click="ordersRange = r.key">{{ r.label }}</button>
              </div>
              <div class="seg" role="group" aria-label="نوع نمودار">
                <button v-for="t in orderChartTypes" :key="t.key" type="button" :class="{ active: ordersType === t.key }" @click="ordersType = t.key">{{ t.label }}</button>
              </div>
            </div>
          </div>
          <div v-if="ordersChart.buckets.length" class="chart-wrap">
            <svg viewBox="0 0 560 220" class="chart-svg" role="img" aria-label="نمودار روند سفارش‌ها">
              <defs>
                <linearGradient id="ordGrad" x1="0" y1="0" x2="1" y2="0">
                  <stop offset="0%" stop-color="#0ea5e9" />
                  <stop offset="100%" stop-color="#7c3aed" />
                </linearGradient>
              </defs>
              <g v-for="tick in ordersChart.ticks" :key="tick.label">
                <line :x1="chartArea.x0" :x2="chartArea.x1" :y1="tick.y" :y2="tick.y" class="grid-line" />
                <text :x="chartArea.x1 + 6" :y="tick.y + 4" class="axis-label">{{ tick.label }}</text>
              </g>
              <path v-if="ordersType !== 'bar'" :d="ordersChart.linePath" fill="none" stroke="url(#ordGrad)" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />
              <g v-if="ordersType === 'bar'">
                <rect v-for="bar in ordersChart.bars" :key="bar.x" :x="bar.x" :y="bar.y" :width="bar.w" :height="bar.h" rx="3" fill="url(#ordGrad)" />
              </g>
              <g v-if="ordersType !== 'bar'">
                <circle v-for="p in ordersChart.points" :key="p.x" :cx="p.x" :cy="p.y" r="3" fill="#fff" stroke="#0ea5e9" stroke-width="2" />
              </g>
              <g v-for="lab in ordersChart.xLabels" :key="lab.x">
                <text :x="lab.x" :y="210" text-anchor="middle" class="axis-label">{{ lab.label }}</text>
              </g>
            </svg>
            <p class="chart-total">مجموع بازه: <b>{{ faDigits(ordersChart.total) }} سفارش</b></p>
          </div>
          <p v-else class="empty-note">در این بازه سفارشی ثبت نشده است.</p>
        </template>

        <!-- سفارش‌ها بر اساس وضعیت -->
        <template v-else-if="w.id === 'orders-status'">
          <div class="widget-head"><h2>سفارش‌ها بر اساس وضعیت</h2></div>
          <div v-if="statusDonut.total > 0" class="donut-wrap">
            <svg viewBox="0 0 200 200" class="donut-svg" role="img" aria-label="نمودار وضعیت سفارش‌ها">
              <circle cx="100" cy="100" r="72" fill="none" stroke="var(--border)" stroke-width="26" />
              <circle
                v-for="seg in statusDonut.segments"
                :key="seg.status"
                cx="100" cy="100" r="72" fill="none"
                :stroke="seg.color" stroke-width="26"
                :stroke-dasharray="seg.dash" :stroke-dashoffset="seg.offset"
                transform="rotate(-90 100 100)"
              />
              <text x="100" y="96" text-anchor="middle" class="donut-total">{{ faDigits(statusDonut.total) }}</text>
              <text x="100" y="118" text-anchor="middle" class="donut-caption">سفارش</text>
            </svg>
            <ul class="legend">
              <li v-for="seg in statusDonut.segments" :key="seg.status">
                <span class="legend-dot" :style="{ background: seg.color }"></span>
                <span>{{ seg.status }}</span>
                <b>{{ faDigits(seg.count) }}</b>
              </li>
            </ul>
          </div>
          <p v-else class="empty-note">هنوز سفارشی ثبت نشده است.</p>
        </template>

        <!-- فروش بر اساس اپراتور -->
        <template v-else-if="w.id === 'sales-operator'">
          <div class="widget-head"><h2>فروش بر اساس اپراتور</h2></div>
          <ul v-if="operatorSales.length" class="bar-list">
            <li v-for="row in operatorSales" :key="row.key">
              <div class="bar-row-head">
                <span><span class="legend-dot" :style="{ background: row.color }"></span> {{ row.name }}</span>
                <b>{{ faPrice(row.revenue) }} تومان</b>
              </div>
              <div class="bar-track"><div class="bar-fill" :style="{ width: row.pct + '%', background: row.color }"></div></div>
              <span class="bar-sub">{{ faDigits(row.count) }} قلم کالا</span>
            </li>
          </ul>
          <p v-else class="empty-note">هنوز فروش سیم‌کارتی ثبت نشده است.</p>
        </template>

        <!-- پرفروش‌ترین‌ها -->
        <template v-else-if="w.id === 'top-sellers'">
          <div class="widget-head"><h2>پرفروش‌ترین‌ها</h2></div>
          <ol v-if="topSellers.length" class="rank-list">
            <li v-for="(item, i) in topSellers" :key="item.key">
              <span class="rank-num">{{ faDigits(i + 1) }}</span>
              <div class="rank-main">
                <b>{{ item.title }}</b>
                <span>{{ item.kindLabel }} — {{ faDigits(item.qty) }} عدد فروخته شده</span>
              </div>
              <b class="rank-price">{{ faPrice(item.revenue) }} تومان</b>
            </li>
          </ol>
          <p v-else class="empty-note">هنوز کالایی فروخته نشده است.</p>
        </template>

        <!-- فروش بر اساس دسته -->
        <template v-else-if="w.id === 'sales-category'">
          <div class="widget-head"><h2>فروش بر اساس دسته</h2></div>
          <ul v-if="categorySales.length" class="bar-list">
            <li v-for="row in categorySales" :key="row.key">
              <div class="bar-row-head">
                <span>{{ row.label }}</span>
                <b>{{ faPrice(row.revenue) }} تومان</b>
              </div>
              <div class="bar-track"><div class="bar-fill" :style="{ width: row.pct + '%' }"></div></div>
              <span class="bar-sub">{{ faDigits(row.share) }}٪ از کل فروش</span>
            </li>
          </ul>
          <p v-else class="empty-note">هنوز فروشی ثبت نشده است.</p>
        </template>

        <!-- سفارش‌های اخیر -->
        <template v-else-if="w.id === 'recent-orders'">
          <div class="widget-head">
            <h2>سفارش‌های اخیر</h2>
            <a :href="link('/admin/orders')" class="head-link">مشاهده همه</a>
          </div>
          <div v-if="recentOrders.length" class="table-scroll">
            <table class="mini-table">
              <thead>
                <tr><th>کد سفارش</th><th>مشتری</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th></tr>
              </thead>
              <tbody>
                <tr v-for="o in recentOrders" :key="o.code">
                  <td dir="ltr" class="code-cell">{{ o.code }}</td>
                  <td>{{ orderCustomerName(o) }}</td>
                  <td>{{ faPrice(orderAmount(o)) }} تومان</td>
                  <td><span class="status-chip" :class="statusClass(o.status)">{{ o.status || 'ثبت شده' }}</span></td>
                  <td>{{ orderDateFa(o) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-else class="empty-note">هنوز سفارشی ثبت نشده است.</p>
        </template>

        <!-- هشدار موجودی -->
        <template v-else-if="w.id === 'low-stock'">
          <div class="widget-head">
            <h2>هشدار موجودی</h2>
            <a :href="link('/admin/catalog')" class="head-link">مدیریت کاتالوگ</a>
          </div>
          <ul v-if="lowStock.length" class="stock-list">
            <li v-for="item in lowStock" :key="item.key">
              <div class="stock-main">
                <b>{{ item.title }}</b>
                <span>{{ item.kindLabel }}</span>
              </div>
              <span class="stock-count" :class="{ critical: item.stock <= 2 }">موجودی: {{ faDigits(item.stock) }}</span>
            </li>
          </ul>
          <p v-else class="empty-note">همه کالاها موجودی کافی دارند؛ سیم‌کارت‌ها همه «موجود» هستند.</p>
        </template>

        <!-- کاربران جدید -->
        <template v-else-if="w.id === 'new-users'">
          <div class="widget-head">
            <h2>کاربران جدید</h2>
            <a :href="link('/admin/users')" class="head-link">مشاهده همه</a>
          </div>
          <ul v-if="newUsers.length" class="user-list">
            <li v-for="u in newUsers" :key="u.mobile || u.name">
              <div class="user-main">
                <b>{{ userDisplayName(u) }}</b>
                <span dir="ltr">{{ faDigits(u.mobile || '') }}</span>
              </div>
              <span class="user-date">{{ userDateFa(u) }}</span>
            </li>
          </ul>
          <p v-else class="empty-note">هنوز کاربری ثبت‌نام نکرده است.</p>
        </template>

        <!-- تیکت‌های باز -->
        <template v-else-if="w.id === 'open-tickets'">
          <div class="widget-head">
            <h2>تیکت‌های باز <span class="count-badge">{{ faDigits(stats.openTickets) }}</span></h2>
            <a :href="link('/admin/tickets')" class="head-link">مشاهده همه</a>
          </div>
          <ul v-if="latestOpenTickets.length" class="ticket-list">
            <li v-for="t in latestOpenTickets" :key="t.id">
              <b>{{ t.title }}</b>
              <span>{{ t.section || t.department || 'پشتیبانی' }} — {{ ticketDateFa(t) }}</span>
            </li>
          </ul>
          <p v-else class="empty-note">تیکت بازی وجود ندارد.</p>
        </template>

        <!-- کیف پول -->
        <template v-else-if="w.id === 'wallet'">
          <div class="widget-head">
            <h2>کیف پول فروشگاه</h2>
            <a :href="link('/admin/wallet')" class="head-link">مشاهده تراکنش‌ها</a>
          </div>
          <p class="wallet-line">اعتبار نقدی: <b>{{ faPrice(wallet.cash) }} تومان</b></p>
          <p class="wallet-line">اعتبار هدیه: <b>{{ faPrice(wallet.gift) }} تومان</b></p>
          <p class="wallet-total">موجودی کل: <b>{{ faPrice(wallet.balance) }} تومان</b></p>
          <p class="wallet-sub">{{ faDigits(walletTxCount) }} تراکنش ثبت شده است.</p>
        </template>

        <!-- اعلان‌ها -->
        <template v-else-if="w.id === 'notifications'">
          <div class="widget-head">
            <h2>اعلان‌ها <span v-if="unreadCount > 0" class="count-badge">{{ faDigits(unreadCount) }}</span></h2>
          </div>
          <ul v-if="latestNotifications.length" class="ticket-list">
            <li v-for="n in latestNotifications" :key="n.id">
              <b>{{ n.title }}</b>
              <span>{{ n.read ? 'خوانده شده' : 'خوانده نشده' }} — {{ notificationDateFa(n) }}</span>
            </li>
          </ul>
          <p v-else class="empty-note">اعلانی ثبت نشده است.</p>
        </template>

        <!-- دسترسی سریع -->
        <template v-else-if="w.id === 'quick-actions'">
          <div class="widget-head"><h2>دسترسی سریع</h2></div>
          <div class="quick-grid">
            <button v-if="canEditCatalog" type="button" class="quick-btn" @click="go('/admin/catalog')">افزودن سیم‌کارت</button>
            <button type="button" class="quick-btn" @click="go('/admin/tickets')">مشاهده تیکت‌ها</button>
            <button type="button" class="quick-btn" @click="go('/admin/orders')">مشاهده سفارش‌ها</button>
          </div>
        </template>

        <!-- فعالیت‌های اخیر -->
        <template v-else-if="w.id === 'recent-activity'">
          <div class="widget-head"><h2>فعالیت‌های اخیر</h2></div>
          <ul v-if="activityFeed.length" class="activity-list">
            <li v-for="(a, i) in activityFeed" :key="i">
              <span class="activity-dot" :class="'kind-' + a.kind"></span>
              <div class="activity-main">
                <b>{{ a.text }}</b>
                <span>{{ a.when }}</span>
              </div>
            </li>
          </ul>
          <p v-else class="empty-note">هنوز فعالیتی ثبت نشده است.</p>
        </template>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { go, link } from '../../router.js'
import { faDigits, faPrice, OPERATORS, PRODUCTS, PHONES, ACCESSORIES, SIM_PACKS } from '../../data/store.js'
import { notifications as panelNotifications, unreadNotificationsCount } from '../../data/panel.js'
import {
  listAdminOrders,
  getAdminWallet,
  listAdminWalletTransactions,
  listAdminTickets,
  listAdminUsers,
  loadAdminDashboardLayout,
  saveAdminDashboardLayout,
  getStoredAdmin,
  canAdmin,
} from '../../data/admin.js'

// ---------- خواندن امن داده‌های ادمین (demo-first، localStorage) ----------
function asArray(value) {
  const v = value && typeof value === 'object' && 'value' in value ? value.value : value
  return Array.isArray(v) ? v : []
}

function safeCall(fn, fallback) {
  try {
    const v = fn()
    return v === undefined || v === null ? fallback : v
  } catch {
    return fallback
  }
}

function safeCan(perm) {
  try {
    return canAdmin(perm)
  } catch {
    return true
  }
}

const orders = ref(asArray(safeCall(listAdminOrders, [])))
const users = ref(asArray(safeCall(listAdminUsers, [])))
const tickets = ref(asArray(safeCall(listAdminTickets, [])))
const walletRaw = safeCall(getAdminWallet, { cash: 0, gift: 0 })
const walletTxns = ref(asArray(safeCall(listAdminWalletTransactions, [])))

const storedAdmin = safeCall(getStoredAdmin, null)
const adminName = computed(() => (storedAdmin && (storedAdmin.name || storedAdmin.email)) || '')
const adminId = (storedAdmin && (storedAdmin.email || storedAdmin.mobile)) || 'admin'
const canEditCatalog = computed(() => safeCan('catalog.edit'))

const wallet = computed(() => {
  const w = walletRaw && typeof walletRaw === 'object' ? walletRaw : {}
  const cash = Number(w.cash || 0)
  const gift = Number(w.gift || 0)
  return { cash, gift, balance: Number(w.balance ?? cash + gift) }
})
const walletTxCount = computed(() => walletTxns.value.length)

// ---- اعلان‌ها (فروشگاه panel.js — همان اعلان‌های پنل کاربر) ----
const unreadCount = computed(() => {
  const v = unreadNotificationsCount && typeof unreadNotificationsCount === 'object' && 'value' in unreadNotificationsCount
    ? unreadNotificationsCount.value
    : unreadNotificationsCount
  return Number(v || 0)
})
const latestNotifications = computed(() => {
  const list = asArray(panelNotifications)
  const unread = list.filter((n) => !n.read)
  const shown = unread.length > 0 ? unread : list
  return [...shown]
    .sort((a, b) => {
      const da = a && a.dateIso ? new Date(a.dateIso).getTime() : 0
      const db = b && b.dateIso ? new Date(b.dateIso).getTime() : 0
      return db - da
    })
    .slice(0, 3)
})

function notificationDateFa(n) {
  if (!n) return '—'
  if (n.dateIso) {
    const d = new Date(n.dateIso)
    if (!Number.isNaN(d.getTime())) return d.toLocaleDateString('fa-IR')
  }
  return n.dateFa || '—'
}

// ---------- تاریخ و مبلغ سفارش ----------
function orderDate(o) {
  const s = o && (o.dateIso || o.createdAt || o.date)
  if (!s) return null
  const d = new Date(s)
  return Number.isNaN(d.getTime()) ? null : d
}

function orderDateFa(o) {
  const d = orderDate(o)
  if (d) return d.toLocaleDateString('fa-IR')
  return o && o.dateFa ? o.dateFa : '—'
}

function orderAmount(o) {
  if (!o) return 0
  const p = Number(o.payable ?? o.total ?? 0)
  if (p > 0) return p
  return (o.items || []).reduce((n, i) => n + Number(i.price || 0) * Number(i.qty || 1), 0)
}

function orderItems(o) {
  return Array.isArray(o && o.items) ? o.items : []
}

function isCancelled(o) {
  return (o && o.status) === 'لغو شده'
}

function orderCustomerName(o) {
  if (!o) return '—'
  if (o.customer && o.customer.name) return o.customer.name
  if (o.customerName) return o.customerName
  if (o.name) return o.name
  return '—'
}

function startOfDay(d) {
  const x = new Date(d)
  x.setHours(0, 0, 0, 0)
  return x
}

const todayStart = startOfDay(new Date())
const monthStart = new Date(new Date().getFullYear(), new Date().getMonth(), 1)

function userDate(o) {
  const s = o && (o.dateIso || o.createdAt || o.date || o.registeredAt)
  if (!s) return null
  const d = new Date(s)
  return Number.isNaN(d.getTime()) ? null : d
}

function userDateFa(u) {
  const d = userDate(u)
  if (d) return d.toLocaleDateString('fa-IR')
  return (u && u.dateFa) || '—'
}

function userDisplayName(u) {
  if (!u) return '—'
  if (u.name) return u.name
  const full = [u.firstName, u.lastName].filter(Boolean).join(' ').trim()
  if (full) return full
  if (u.companyName) return u.companyName
  return u.mobile || '—'
}

function ticketDate(o) {
  const s = o && (o.dateIso || o.createdAt || o.date)
  if (!s) return null
  const d = new Date(s)
  return Number.isNaN(d.getTime()) ? null : d
}

function ticketDateFa(t) {
  const d = ticketDate(t)
  if (d) return d.toLocaleDateString('fa-IR')
  return (t && t.dateFa) || '—'
}

function isOpenTicket(t) {
  return ['باز', 'در حال بررسی', 'open'].includes(t && t.status)
}

// ---------- زمان نسبی فارسی ----------
function relativeTime(d) {
  if (!d) return '—'
  const diff = Date.now() - d.getTime()
  if (diff < 60 * 1000) return 'همین حالا'
  const mins = Math.floor(diff / (60 * 1000))
  if (mins < 60) return `${faDigits(mins)} دقیقه پیش`
  const hours = Math.floor(mins / 60)
  if (hours < 24) return `${faDigits(hours)} ساعت پیش`
  const days = Math.floor(hours / 24)
  if (days < 7) return `${faDigits(days)} روز پیش`
  return d.toLocaleDateString('fa-IR')
}

// ---------- آمار کلی ----------
const stats = computed(() => {
  const list = orders.value
  let todayRevenue = 0
  let monthRevenue = 0
  let todayOrders = 0
  let monthOrders = 0
  let cancelled = 0
  for (const o of list) {
    const d = orderDate(o)
    const amount = orderAmount(o)
    if (isCancelled(o)) cancelled += 1
    if (d) {
      if (d >= todayStart) {
        todayOrders += 1
        if (!isCancelled(o)) todayRevenue += amount
      }
      if (d >= monthStart) {
        monthOrders += 1
        if (!isCancelled(o)) monthRevenue += amount
      }
    }
  }
  const openTickets = tickets.value.filter(isOpenTicket).length
  const newUsersThisMonth = users.value.filter((u) => {
    const d = userDate(u)
    return d && d >= monthStart
  }).length
  return {
    todayRevenue,
    monthRevenue,
    todayOrders,
    monthOrders,
    totalOrders: list.length,
    cancelledOrders: cancelled,
    totalUsers: users.value.length,
    newUsersThisMonth,
    openTickets,
    totalTickets: tickets.value.length,
  }
})

// ---------- سری‌های زمانی (روزانه / هفتگی / ماهانه) ----------
const ranges = [
  { key: 'daily', label: 'روزانه' },
  { key: 'weekly', label: 'هفتگی' },
  { key: 'monthly', label: 'ماهانه' },
]
const chartTypes = [
  { key: 'line', label: 'خطی' },
  { key: 'bar', label: 'ستونی' },
  { key: 'area', label: 'مساحتی' },
]
const orderChartTypes = [
  { key: 'line', label: 'خطی' },
  { key: 'bar', label: 'ستونی' },
]

const revenueRange = ref('daily')
const revenueType = ref('line')
const ordersRange = ref('daily')
const ordersType = ref('line')

function buildBuckets(rangeKey) {
  const now = new Date()
  const buckets = []
  if (rangeKey === 'daily') {
    for (let i = 29; i >= 0; i--) {
      const day = startOfDay(new Date(now.getFullYear(), now.getMonth(), now.getDate() - i))
      buckets.push({
        start: day,
        end: new Date(day.getTime() + 86400000),
        label: day.toLocaleDateString('fa-IR', { day: 'numeric', month: 'numeric' }),
        revenue: 0,
        count: 0,
      })
    }
  } else if (rangeKey === 'weekly') {
    for (let i = 11; i >= 0; i--) {
      const end = startOfDay(new Date(now.getFullYear(), now.getMonth(), now.getDate() - i * 7 + 1))
      const start = new Date(end.getTime() - 7 * 86400000)
      buckets.push({
        start,
        end,
        label: start.toLocaleDateString('fa-IR', { day: 'numeric', month: 'numeric' }),
        revenue: 0,
        count: 0,
      })
    }
  } else {
    for (let i = 11; i >= 0; i--) {
      const start = new Date(now.getFullYear(), now.getMonth() - i, 1)
      const end = new Date(now.getFullYear(), now.getMonth() - i + 1, 1)
      buckets.push({
        start,
        end,
        label: start.toLocaleDateString('fa-IR', { month: 'long' }),
        revenue: 0,
        count: 0,
      })
    }
  }
  for (const o of orders.value) {
    const d = orderDate(o)
    if (!d) continue
    const b = buckets.find((x) => d >= x.start && d < x.end)
    if (!b) continue
    b.count += 1
    if (!isCancelled(o)) b.revenue += orderAmount(o)
  }
  return buckets
}

// هندسه نمودار SVG — ناحیه ترسیم x از ۸ تا ۴۹۶، برچسب‌های محور Y سمت راست
const chartArea = { x0: 8, x1: 496, y0: 14, y1: 184 }

function compactFa(value) {
  if (value >= 1000000000) return faDigits((value / 1000000000).toFixed(1).replace(/\.0$/, '')) + ' میلیارد'
  if (value >= 1000000) return faDigits((value / 1000000).toFixed(1).replace(/\.0$/, '')) + ' میلیون'
  if (value >= 1000) return faDigits(Math.round(value / 1000)) + ' هزار'
  return faDigits(Math.round(value))
}

function buildChart(rangeKey, valueKey) {
  const buckets = buildBuckets(rangeKey)
  const values = buckets.map((b) => b[valueKey])
  const total = values.reduce((n, v) => n + v, 0)
  const max = Math.max(...values, 1)
  const n = buckets.length
  const { x0, x1, y0, y1 } = chartArea
  const step = n > 1 ? (x1 - x0) / (n - 1) : 0
  const points = buckets.map((b, i) => ({
    x: Math.round(x0 + i * step),
    y: Math.round(y1 - (b[valueKey] / max) * (y1 - y0)),
  }))
  const linePath = points.map((p, i) => (i === 0 ? `M ${p.x} ${p.y}` : `L ${p.x} ${p.y}`)).join(' ')
  const areaPath = `${linePath} L ${points[points.length - 1].x} ${y1} L ${points[0].x} ${y1} Z`
  const barW = Math.max(4, Math.min(18, step * 0.55))
  const bars = buckets.map((b, i) => {
    const h = (b[valueKey] / max) * (y1 - y0)
    return { x: Math.round(x0 + i * step - barW / 2), y: Math.round(y1 - h), w: Math.round(barW), h: Math.round(h) }
  })
  const ticks = [0, 1, 2, 3, 4].map((k) => {
    const v = (max * k) / 4
    return { y: Math.round(y1 - (v / max) * (y1 - y0)), label: valueKey === 'revenue' ? compactFa(v) : faDigits(Math.round(v)) }
  })
  const labelEvery = Math.max(1, Math.ceil(n / 5))
  const xLabels = buckets
    .map((b, i) => ({ x: Math.round(x0 + i * step), label: b.label, i }))
    .filter((l) => l.i % labelEvery === 0)
  return { buckets, total, max, points, linePath, areaPath, bars, ticks, xLabels }
}

const revenueChart = computed(() => buildChart(revenueRange.value, 'revenue'))
const ordersChart = computed(() => buildChart(ordersRange.value, 'count'))

// ---------- وضعیت سفارش‌ها (دونات) ----------
const STATUS_LIST = [
  { status: 'ثبت شده', color: '#0ea5e9' },
  { status: 'در حال آماده‌سازی', color: '#f59e0b' },
  { status: 'ارسال شده', color: '#8b5cf6' },
  { status: 'تحویل شده', color: '#16a34a' },
  { status: 'لغو شده', color: '#ef4444' },
]

const statusDonut = computed(() => {
  const counts = {}
  for (const o of orders.value) counts[o.status || 'ثبت شده'] = (counts[o.status || 'ثبت شده'] || 0) + 1
  const total = orders.value.length
  const C = 2 * Math.PI * 72
  let acc = 0
  const segments = STATUS_LIST.map(({ status, color }) => {
    const count = counts[status] || 0
    const len = total > 0 ? (count / total) * C : 0
    const seg = { status, color, count, dash: `${len} ${C - len}`, offset: -acc }
    acc += len
    return seg
  }).filter((s) => s.count > 0)
  return { total, segments }
})

function statusClass(status) {
  return {
    'ثبت شده': 'st-new',
    'در حال آماده‌سازی': 'st-prep',
    'ارسال شده': 'st-sent',
    'تحویل شده': 'st-done',
    'لغو شده': 'st-cancel',
  }[status] || 'st-new'
}

// ---------- اقلام سفارش: اپراتور / دسته / عنوان ----------
function itemOperatorKey(item) {
  if (!item) return null
  if (item.operator) return item.operator
  const key = String(item.key || '')
  if (key.startsWith('sim-')) {
    const p = PRODUCTS.find((x) => `sim-${x.id}` === key)
    return p ? p.operator : null
  }
  if (key.startsWith('pack-')) {
    const pk = SIM_PACKS.find((x) => `pack-${x.id}` === key)
    return pk ? pk.operator : null
  }
  return null
}

function itemKind(item) {
  if (!item) return 'sim'
  if (item.kind) return item.kind
  const key = String(item.key || '')
  if (key.startsWith('phone-')) return 'phone'
  if (key.startsWith('acc-')) return 'accessory'
  if (key.startsWith('pack-')) return 'pack'
  return 'sim'
}

function kindLabel(kind) {
  return { sim: 'سیم‌کارت', phone: 'گوشی موبایل', accessory: 'لوازم جانبی', pack: 'پک سیم‌کارت' }[kind] || 'کالا'
}

function itemRevenue(item) {
  return Number(item.price || 0) * Number(item.qty || 1)
}

const allItems = computed(() => orders.value.filter((o) => !isCancelled(o)).flatMap((o) => orderItems(o)))

const operatorSales = computed(() => {
  const map = {}
  for (const item of allItems.value) {
    const op = itemOperatorKey(item)
    if (!op) continue
    if (!map[op]) map[op] = { key: op, revenue: 0, count: 0 }
    map[op].revenue += itemRevenue(item)
    map[op].count += Number(item.qty || 1)
  }
  const rows = OPERATORS.map((op) => ({
    key: op.key,
    name: op.name,
    color: op.color,
    revenue: map[op.key] ? map[op.key].revenue : 0,
    count: map[op.key] ? map[op.key].count : 0,
  })).filter((r) => r.revenue > 0)
  const max = Math.max(...rows.map((r) => r.revenue), 1)
  return rows
    .map((r) => ({ ...r, pct: Math.round((r.revenue / max) * 100) }))
    .sort((a, b) => b.revenue - a.revenue)
})

const topSellers = computed(() => {
  const map = {}
  for (const item of allItems.value) {
    const key = item.key || item.title || 'item'
    if (!map[key]) map[key] = { key, title: item.title || key, kind: itemKind(item), qty: 0, revenue: 0 }
    map[key].qty += Number(item.qty || 1)
    map[key].revenue += itemRevenue(item)
  }
  return Object.values(map)
    .map((r) => ({ ...r, kindLabel: kindLabel(r.kind) }))
    .sort((a, b) => b.revenue - a.revenue)
    .slice(0, 5)
})

const categorySales = computed(() => {
  const kinds = ['sim', 'phone', 'accessory', 'pack']
  const map = {}
  for (const item of allItems.value) {
    const k = itemKind(item)
    map[k] = (map[k] || 0) + itemRevenue(item)
  }
  const total = Object.values(map).reduce((n, v) => n + v, 0)
  if (total <= 0) return []
  const max = Math.max(...Object.values(map), 1)
  return kinds
    .filter((k) => map[k] > 0)
    .map((k) => ({
      key: k,
      label: kindLabel(k),
      revenue: map[k],
      pct: Math.round((map[k] / max) * 100),
      share: Math.round((map[k] / total) * 100),
    }))
    .sort((a, b) => b.revenue - a.revenue)
})

// ---------- سفارش‌های اخیر / کاربران جدید / تیکت‌ها ----------
const recentOrders = computed(() => {
  return [...orders.value]
    .sort((a, b) => (orderDate(b) || 0) - (orderDate(a) || 0))
    .slice(0, 5)
})

const newUsers = computed(() => {
  return [...users.value]
    .sort((a, b) => (userDate(b) || 0) - (userDate(a) || 0))
    .slice(0, 5)
})

const latestOpenTickets = computed(() => {
  return tickets.value
    .filter(isOpenTicket)
    .sort((a, b) => (ticketDate(b) || 0) - (ticketDate(a) || 0))
    .slice(0, 3)
})

// ---------- هشدار موجودی (موجودی نمایشی کاتالوگ) ----------
// گوشی‌ها و لوازم جانبی موجودی عددی دارند؛ سیم‌کارت‌ها «موجود»/«ناموجود»
// هستند و در کاتالوگ فعلی هیچ سیم‌کارت ناموجودی نیست.
const DEMO_STOCK = {
  'phone-a55': 3, 'phone-rn13pro': 12, 'phone-ip13': 2, 'phone-g42': 8,
  'phone-a34': 5, 'phone-pocox6': 1, 'phone-ip12': 4, 'phone-s23fe': 9,
  'acc-acc1': 2, 'acc-acc2': 6, 'acc-acc3': 4, 'acc-acc4': 9,
  'acc-acc5': 1, 'acc-acc6': 7, 'acc-acc7': 3, 'acc-acc8': 10,
  'acc-acc9': 5, 'acc-acc10': 2, 'acc-acc11': 8, 'acc-acc12': 4,
}

const lowStock = computed(() => {
  const rows = []
  for (const p of PHONES) {
    const stock = DEMO_STOCK[`phone-${p.id}`]
    if (stock !== undefined && stock <= 5) {
      rows.push({ key: `phone-${p.id}`, title: `${p.brand} ${p.model}`, kindLabel: 'گوشی موبایل', stock })
    }
  }
  for (const a of ACCESSORIES) {
    const stock = DEMO_STOCK[`acc-${a.id}`]
    if (stock !== undefined && stock <= 5) {
      rows.push({ key: `acc-${a.id}`, title: a.name, kindLabel: 'لوازم جانبی', stock })
    }
  }
  return rows.sort((x, y) => x.stock - y.stock)
})

// ---------- فعالیت‌های اخیر ----------
const activityFeed = computed(() => {
  const feed = []
  for (const o of orders.value) {
    const d = orderDate(o)
    if (!d) continue
    feed.push({ kind: 'order', text: `سفارش جدید ${o.code || ''} — ${faPrice(orderAmount(o))} تومان`, date: d })
  }
  for (const t of tickets.value) {
    const d = ticketDate(t)
    if (!d) continue
    feed.push({ kind: 'ticket', text: `تیکت جدید: ${t.title || 'بدون عنوان'}`, date: d })
  }
  for (const u of users.value) {
    const d = userDate(u)
    if (!d) continue
    feed.push({ kind: 'user', text: `کاربر جدید: ${userDisplayName(u)}`, date: d })
  }
  return feed
    .sort((a, b) => b.date - a.date)
    .slice(0, 8)
    .map((a) => ({ ...a, when: relativeTime(a.date) }))
})

// ---------- چیدمان داشبورد (ذخیره به‌ازای هر ادمین) ----------
const WIDGET_TITLES = {
  stats: 'آمار کلی',
  'revenue-trend': 'روند درآمد',
  'orders-trend': 'روند سفارش‌ها',
  'orders-status': 'سفارش‌ها بر اساس وضعیت',
  'sales-operator': 'فروش بر اساس اپراتور',
  'top-sellers': 'پرفروش‌ترین‌ها',
  'sales-category': 'فروش بر اساس دسته',
  'recent-orders': 'سفارش‌های اخیر',
  'low-stock': 'هشدار موجودی',
  'new-users': 'کاربران جدید',
  'open-tickets': 'تیکت‌های باز',
  wallet: 'کیف پول فروشگاه',
  notifications: 'اعلان‌ها',
  'quick-actions': 'دسترسی سریع',
  'recent-activity': 'فعالیت‌های اخیر',
}

// چیدمان پیش‌فرض — همان DEFAULT_ADMIN_DASHBOARD_WIDGETS در src/data/admin.js
// (شناسه‌ها و اندازه‌ها باید با آن یکی باشند تا ذخیره/بارگذاری چیدمان کار کند).
const DEFAULT_LAYOUT = [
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

function normalizeLayout(loaded) {
  const raw = loaded && Array.isArray(loaded.widgets) ? loaded.widgets : null
  if (!raw) return DEFAULT_LAYOUT.map((w) => ({ ...w }))
  const known = new Set(DEFAULT_LAYOUT.map((w) => w.id))
  const byId = {}
  for (const w of raw) {
    if (w && known.has(w.id) && !byId[w.id]) {
      byId[w.id] = {
        id: w.id,
        visible: w.visible !== false,
        size: ['S', 'M', 'L'].includes(w.size) ? w.size : DEFAULT_LAYOUT.find((d) => d.id === w.id).size,
      }
    }
  }
  const out = []
  for (const w of raw) if (byId[w.id] && !out.includes(byId[w.id])) out.push(byId[w.id])
  for (const d of DEFAULT_LAYOUT) if (!byId[d.id]) out.push({ ...d })
  return out
}

const layout = ref(normalizeLayout(safeCall(() => loadAdminDashboardLayout(adminId), null)))
const customizeOpen = ref(false)

function persistLayout() {
  try {
    saveAdminDashboardLayout(adminId, { widgets: layout.value.map((w) => ({ id: w.id, visible: w.visible, size: w.size })) })
  } catch {
    /* ذخیره‌سازی در دسترس نیست — چیدمان فقط برای این نشست اعمال می‌شود */
  }
}

function widgetTitle(id) {
  return WIDGET_TITLES[id] || id
}

function sizeLabel(s) {
  return { S: 'کوچک', M: 'متوسط', L: 'بزرگ' }[s] || s
}

function toggleVisible(id) {
  const w = layout.value.find((x) => x.id === id)
  if (w) {
    w.visible = !w.visible
    persistLayout()
  }
}

function setSize(id, size) {
  const w = layout.value.find((x) => x.id === id)
  if (w) {
    w.size = size
    persistLayout()
  }
}

function moveWidget(id, dir) {
  const i = layout.value.findIndex((x) => x.id === id)
  const j = i + dir
  if (i < 0 || j < 0 || j >= layout.value.length) return
  const [w] = layout.value.splice(i, 1)
  layout.value.splice(j, 0, w)
  persistLayout()
}

function resetLayout() {
  layout.value = DEFAULT_LAYOUT.map((w) => ({ ...w }))
  persistLayout()
}

const visibleWidgets = computed(() => {
  return layout.value.filter((w) => {
    if (!w.visible) return false
    if (w.id === 'wallet' && !safeCan('wallet.view')) return false
    return true
  })
})
</script>

<style scoped>
.admin-dash {
  display: flex;
  flex-direction: column;
  gap: 18px;
  max-width: 100%;
  min-width: 0;
}

.dash-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.dash-head h1 {
  margin: 0;
  font-size: 24px;
  color: var(--text);
}

.dash-sub {
  margin: 4px 0 0;
  color: var(--muted);
  font-size: 14px;
}

.customize-btn {
  background: var(--accent-grad);
  color: #fff;
  border: none;
  border-radius: 12px;
  padding: 10px 18px;
  font-weight: 700;
  font-size: 14px;
  cursor: pointer;
  white-space: nowrap;
}

.ghost-btn {
  background: transparent;
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 8px 14px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}

.customize-panel {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 18px 20px;
}

.customize-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}

.customize-head h2 {
  margin: 0;
  font-size: 17px;
  color: var(--text);
}

.customize-note {
  margin: 6px 0 14px;
  color: var(--muted);
  font-size: 13px;
}

.customize-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.customize-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 9px 12px;
  background: var(--bg);
}

.customize-toggle {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 700;
  color: var(--text);
  cursor: pointer;
}

.customize-toggle input {
  width: 17px;
  height: 17px;
  accent-color: #a21caf;
}

.customize-controls {
  display: flex;
  align-items: center;
  gap: 10px;
}

.size-picker {
  display: flex;
  gap: 4px;
}

.size-btn {
  min-width: 32px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-size: 12px;
  font-weight: 800;
  cursor: pointer;
}

.size-btn.active {
  background: var(--accent-grad);
  color: #fff;
  border-color: transparent;
}

.move-btns {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.move-btn {
  width: 28px;
  height: 18px;
  line-height: 1;
  border-radius: 6px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-size: 10px;
  cursor: pointer;
}

.move-btn:disabled {
  opacity: 0.35;
  cursor: default;
}

.customize-legend {
  margin: 12px 0 0;
  color: var(--muted);
  font-size: 12px;
}

/* شبکه ویجت‌ها: S یک‌سوم، M نیم، L تمام ردیف */
.widgets-grid {
  display: grid;
  grid-template-columns: repeat(12, minmax(0, 1fr));
  grid-auto-flow: dense;
  gap: 16px;
}

.widget {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 18px 20px;
  min-width: 0;
  overflow: hidden;
}

.widget.size-S { grid-column: span 4; }
.widget.size-M { grid-column: span 6; }
.widget.size-L { grid-column: span 12; }

.widget-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 12px;
}

.widget-head h2 {
  margin: 0;
  font-size: 16px;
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

.count-badge {
  display: inline-block;
  background: #dc2626;
  color: #fff;
  border-radius: 999px;
  min-width: 22px;
  padding: 1px 7px;
  font-size: 12px;
  text-align: center;
}

.empty-note {
  margin: 8px 0;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.9;
}

/* آمار کلی */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
  gap: 12px;
}

.stat-card {
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 14px 16px;
  background: var(--bg);
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.stat-label {
  color: var(--muted);
  font-size: 13px;
}

.stat-value {
  font-size: 21px;
  color: var(--text);
}

.stat-value span {
  font-size: 13px;
  font-weight: 600;
  color: var(--muted);
}

.stat-sub {
  color: var(--muted);
  font-size: 12px;
}

/* نمودارها */
.chart-controls {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.seg {
  display: flex;
  border: 1px solid var(--border);
  border-radius: 10px;
  overflow: hidden;
}

.seg button {
  background: transparent;
  border: none;
  color: var(--muted);
  font-size: 12px;
  font-weight: 700;
  padding: 6px 12px;
  cursor: pointer;
  white-space: nowrap;
}

.seg button.active {
  background: var(--accent-grad);
  color: #fff;
}

.chart-wrap {
  max-width: 100%;
}

.chart-svg {
  width: 100%;
  height: auto;
  display: block;
  direction: ltr;
}

.grid-line {
  stroke: var(--border);
  stroke-width: 1;
}

.axis-label {
  fill: var(--muted);
  font-size: 11px;
  font-family: inherit;
}

.chart-total {
  margin: 6px 0 0;
  color: var(--muted);
  font-size: 13px;
}

.chart-total b {
  color: var(--text);
}

/* دونات */
.donut-wrap {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}

.donut-svg {
  width: 170px;
  height: 170px;
  flex-shrink: 0;
}

.donut-total {
  fill: var(--text);
  font-size: 26px;
  font-weight: 800;
  font-family: inherit;
}

.donut-caption {
  fill: var(--muted);
  font-size: 13px;
  font-family: inherit;
}

.legend {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
  flex: 1;
  min-width: 140px;
}

.legend li {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: var(--text);
}

.legend li b {
  margin-inline-start: auto;
}

.legend-dot {
  width: 11px;
  height: 11px;
  border-radius: 50%;
  flex-shrink: 0;
}

/* میله‌های افقی */
.bar-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.bar-row-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  font-size: 13px;
  color: var(--text);
  margin-bottom: 5px;
}

.bar-row-head b {
  white-space: nowrap;
}

.bar-track {
  height: 10px;
  border-radius: 999px;
  background: var(--border);
  overflow: hidden;
}

.bar-fill {
  height: 100%;
  border-radius: 999px;
  background: var(--accent-grad);
  min-width: 2%;
}

.bar-sub {
  display: block;
  margin-top: 4px;
  color: var(--muted);
  font-size: 12px;
}

/* پرفروش‌ترین‌ها */
.rank-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.rank-list li {
  display: flex;
  align-items: center;
  gap: 12px;
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 10px 12px;
  background: var(--bg);
}

.rank-num {
  width: 30px;
  height: 30px;
  flex-shrink: 0;
  border-radius: 50%;
  background: var(--accent-grad);
  color: #fff;
  font-weight: 800;
  font-size: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.rank-main {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  flex: 1;
}

.rank-main b {
  color: var(--text);
  font-size: 14px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.rank-main span {
  color: var(--muted);
  font-size: 12px;
}

.rank-price {
  color: var(--text);
  font-size: 13px;
  white-space: nowrap;
}

/* جدول سفارش‌های اخیر */
.table-scroll {
  overflow-x: auto;
  max-width: 100%;
}

.mini-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
  min-width: 480px;
}

.mini-table th,
.mini-table td {
  text-align: start;
  padding: 9px 8px;
  border-bottom: 1px solid var(--border);
  color: var(--text);
  white-space: nowrap;
}

.mini-table th {
  color: var(--muted);
  font-size: 12px;
}

.mini-table tr:last-child td {
  border-bottom: none;
}

.code-cell {
  font-weight: 800;
}

.status-chip {
  border-radius: 999px;
  padding: 3px 11px;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}

.st-new { background: #e0f2fe; color: #075985; }
.st-prep { background: #fef3c7; color: #92400e; }
.st-sent { background: #ede9fe; color: #5b21b6; }
.st-done { background: #dcfce7; color: #166534; }
.st-cancel { background: #fee2e2; color: #991b1b; }

html[data-theme='dark'] .st-new { background: #0c4a6e; color: #bae6fd; }
html[data-theme='dark'] .st-prep { background: #78350f; color: #fde68a; }
html[data-theme='dark'] .st-sent { background: #4c1d95; color: #ddd6fe; }
html[data-theme='dark'] .st-done { background: #14532d; color: #bbf7d0; }
html[data-theme='dark'] .st-cancel { background: #7f1d1d; color: #fecaca; }

/* موجودی / کاربران / تیکت‌ها / فعالیت */
.stock-list,
.user-list,
.ticket-list,
.activity-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.stock-list li,
.user-list li,
.ticket-list li,
.activity-list li {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 10px 12px;
  background: var(--bg);
}

.stock-main,
.user-main,
.activity-main {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  flex: 1;
}

.stock-main b,
.user-main b,
.ticket-list b,
.activity-main b {
  color: var(--text);
  font-size: 14px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.stock-main span,
.user-main span,
.ticket-list span,
.activity-main span,
.user-date {
  color: var(--muted);
  font-size: 12px;
  white-space: nowrap;
}

.stock-count {
  font-weight: 800;
  font-size: 13px;
  color: #92400e;
  white-space: nowrap;
}

.stock-count.critical {
  color: #b91c1c;
}

html[data-theme='dark'] .stock-count { color: #fcd34d; }
html[data-theme='dark'] .stock-count.critical { color: #fca5a5; }

.ticket-list li {
  flex-direction: column;
  align-items: flex-start;
  gap: 2px;
}

.activity-list li {
  justify-content: flex-start;
}

.activity-dot {
  width: 11px;
  height: 11px;
  border-radius: 50%;
  flex-shrink: 0;
}

.activity-dot.kind-order { background: #0ea5e9; }
.activity-dot.kind-ticket { background: #f59e0b; }
.activity-dot.kind-user { background: #16a34a; }

/* کیف پول */
.wallet-line {
  margin: 6px 0;
  color: var(--muted);
  font-size: 14px;
}

.wallet-line b {
  color: var(--text);
}

.wallet-total {
  margin: 10px 0 8px;
  padding-top: 10px;
  border-top: 1px dashed var(--border);
  color: var(--text);
  font-size: 15px;
  font-weight: 700;
}

.wallet-sub {
  margin: 0;
  color: var(--muted);
  font-size: 13px;
}

/* دسترسی سریع */
.quick-grid {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.quick-btn {
  background: var(--accent-grad);
  color: #fff;
  border: none;
  border-radius: 12px;
  padding: 12px 16px;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  text-align: center;
}

@media (max-width: 1024px) {
  .widget.size-S { grid-column: span 6; }
  .widget.size-M { grid-column: span 12; }
}

@media (max-width: 768px) {
  .widget.size-S,
  .widget.size-M,
  .widget.size-L { grid-column: span 12; }

  .widget {
    padding: 16px 14px;
  }

  .dash-head h1 {
    font-size: 20px;
  }

  .customize-btn {
    width: 100%;
  }

  .donut-wrap {
    justify-content: center;
  }
}
</style>
