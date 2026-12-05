<template>
  <section class="sim-shop container">
    <!-- Breadcrumb -->
    <nav class="crumbs" aria-label="مسیر صفحه">
      <a :href="link('/')">صفحه اصلی</a>
      <span class="crumb-sep">/</span>
      <a :href="link('/sim')">سیم‌کارت</a>
      <template v-if="selectedOperator">
        <span class="crumb-sep">/</span>
        <a :href="link(`/sim/${selectedOperator.key}`)">{{ selectedOperator.name }}</a>
      </template>
      <template v-if="selectedPrefix">
        <span class="crumb-sep">/</span>
        <span class="crumb-current" dir="ltr">{{ faDigits(selectedPrefix) }}</span>
      </template>
    </nav>

    <h1 class="shop-title">{{ pageTitle }}</h1>
    <p v-if="selectedOperator" class="shop-sub">{{ selectedOperator.tagline }}</p>
    <p v-else class="shop-sub">همه سیم‌کارت‌های دائمی و اعتباری اپراتورهای مختلف، با وضعیت و شرایط فروش مشخص</p>

    <!-- Filter bar -->
    <div class="filter-bar">
      <div class="filter-group">
        <span class="filter-label">اپراتور:</span>
        <div class="chips">
          <button
            class="chip"
            :class="{ active: !selectedOperator }"
            @click="go('/sim')"
          >همه اپراتورها</button>
          <button
            v-for="op in OPERATORS"
            :key="op.key"
            class="chip"
            :class="{ active: selectedOperator && selectedOperator.key === op.key }"
            @click="go(`/sim/${op.key}`)"
          >
            <span class="chip-dot" :style="{ background: op.color }" />
            {{ op.name }}
          </button>
        </div>
      </div>

      <div v-if="adminCats.length" class="filter-group">
        <span class="filter-label">دسته‌بندی ویژه:</span>
        <div class="chips">
          <button
            class="chip"
            :class="{ active: !catFilter }"
            @click="catFilter = null"
          >همه دسته‌ها</button>
          <button
            v-for="c in adminCats"
            :key="c.id"
            class="chip"
            :class="{ active: catFilter === c.id }"
            @click="catFilter = c.id"
          >{{ c.name }}</button>
        </div>
      </div>

      <div v-if="selectedOperator" class="filter-group">
        <span class="filter-label">پیش‌شماره:</span>
        <div class="chips">
          <button
            class="chip"
            :class="{ active: !selectedPrefix }"
            @click="go(`/sim/${selectedOperator.key}`)"
          >همه پیش‌شماره‌ها</button>
          <button
            v-for="prefix in selectedOperator.prefixes"
            :key="prefix"
            class="chip chip-num"
            :class="{ active: selectedPrefix === prefix }"
            dir="ltr"
            @click="go(`/sim/${selectedOperator.key}/${prefix}`)"
          >{{ faDigits(prefix) }}</button>
        </div>
      </div>

      <div class="filter-row">
        <div class="filter-group inline">
          <span class="filter-label">نوع:</span>
          <div class="chips">
            <button class="chip" :class="{ active: typeFilter === 'all' }" @click="typeFilter = 'all'">همه</button>
            <button class="chip" :class="{ active: typeFilter === 'permanent' }" @click="typeFilter = 'permanent'">دائمی</button>
            <button class="chip" :class="{ active: typeFilter === 'credit' }" @click="typeFilter = 'credit'">اعتباری</button>
          </div>
        </div>

        <label class="round-check">
          <input type="checkbox" v-model="roundOnly" />
          فقط شماره‌های رند
        </label>

        <label class="select-wrap">
          <span class="filter-label">وضعیت:</span>
          <select v-model="statusFilter">
            <option value="all">همه وضعیت‌ها</option>
            <option value="صفر">صفر</option>
            <option value="کارکرده">کارکرده</option>
            <option value="در حد صفر">در حد صفر</option>
          </select>
        </label>

        <label class="select-wrap">
          <span class="filter-label">مرتب‌سازی:</span>
          <select v-model="sortBy">
            <option value="expensive">گران‌ترین</option>
            <option value="cheap">ارزان‌ترین</option>
            <option value="newest">جدیدترین</option>
          </select>
        </label>
      </div>

      <div v-if="selectedDigit" class="digit-note">
        فیلتر رقم پایانی:
        <b dir="ltr">{{ faDigits(selectedDigit) }}</b>
        <a
          v-if="selectedOperator && selectedPrefix"
          class="clear-digit"
          :href="link(`/sim/${selectedOperator.key}/${selectedPrefix}`)"
        >حذف فیلتر رقم</a>
        <a v-else-if="selectedOperator" class="clear-digit" :href="link(`/sim/${selectedOperator.key}`)">حذف فیلتر رقم</a>
        <a v-else class="clear-digit" :href="link('/sim')">حذف فیلتر رقم</a>
      </div>
    </div>

    <p class="result-count">{{ faDigits(filtered.length) }} سیم‌کارت یافت شد</p>

    <!-- Results: rond-like table on desktop, stacked cards at 360px -->
    <div v-if="filtered.length" class="table-wrap">
      <table class="sim-table">
        <thead>
          <tr>
            <th>شماره</th>
            <th>اپراتور</th>
            <th>وضعیت</th>
            <th>قیمت</th>
            <th>شرایط فروش</th>
            <th>اقدام</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="p in filtered" :key="p.id">
            <td data-label="شماره" class="cell-number">
              <span dir="ltr">{{ faDigits(p.number) }}</span>
              <span v-if="p.round" class="round-tag">رند</span>
              <span class="type-tag">{{ TYPE_LABEL[p.type] }}</span>
            </td>
            <td data-label="اپراتور">
              <span class="op-cell">
                <span class="chip-dot" :style="{ background: operatorByKey(p.operator).color }" />
                {{ operatorByKey(p.operator).name }}
              </span>
            </td>
            <td data-label="وضعیت">{{ p.status || '—' }}</td>
            <td data-label="قیمت" class="cell-price">
              <b>{{ faPrice(p.price) }}</b> تومان
            </td>
            <td data-label="شرایط فروش">{{ p.condition || 'نقد' }}</td>
            <td data-label="اقدام">
              <button class="add-cart-btn table-add" @click="add(p)">افزودن به سبد خرید</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Empty state -->
    <div v-else class="empty-state">
      <p>سیم‌کارتی با این فیلتر پیدا نشد</p>
      <button class="add-cart-btn" @click="clearFilters">پاک کردن فیلترها</button>
    </div>

    <!-- Related prefixes of the same operator -->
    <div v-if="selectedOperator && otherPrefixes.length" class="related">
      <h2 class="related-title">سایر پیش‌شماره‌های {{ selectedOperator.name }}</h2>
      <div class="chips">
        <a
          v-for="prefix in otherPrefixes"
          :key="prefix"
          class="chip chip-num chip-link"
          dir="ltr"
          :href="link(`/sim/${selectedOperator.key}/${prefix}`)"
        >{{ faDigits(prefix) }}</a>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'
import { OPERATORS, PRODUCTS, TYPE_LABEL, faDigits, faPrice, operatorByKey } from '../data/store.js'
import { addToCart } from '../data/cart.js'
import { listCategories, getProductCategory } from '../data/campaigns.js'
import { go, link } from '../router.js'

const props = defineProps({
  params: { type: Object, default: () => ({}) },
})

const typeFilter = ref('all')
const roundOnly = ref(false)
const statusFilter = ref('all')
const sortBy = ref('expensive')
const catFilter = ref(null)

// Admin-managed categories (visible only); empty when none exist — the shop
// then behaves exactly as before.
const adminCats = ref([])
try {
  adminCats.value = listCategories('sim').filter((c) => c.visible)
} catch {
  adminCats.value = []
}

const selectedOperator = computed(() => {
  const key = props.params.operator
  if (!key) return null
  return OPERATORS.find((o) => o.key === key) || null
})

const selectedPrefix = computed(() => props.params.prefix || null)

const selectedDigit = computed(() => {
  const d = props.params.digit
  if (d === undefined || d === null || d === '') return null
  const en = String(d).replace(/[۰-۹]/g, (c) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(c))
  return /^[0-9]$/.test(en) ? en : null
})

const pageTitle = computed(() => {
  if (selectedOperator.value && selectedPrefix.value) {
    let title = `سیم‌کارت‌های ${selectedOperator.value.name} ${selectedPrefix.value}`
    if (selectedDigit.value !== null) title += ` با رقم پایانی ${selectedDigit.value}`
    return title
  }
  if (selectedOperator.value) return `سیم‌کارت‌های ${selectedOperator.value.name}`
  return 'همه سیم‌کارت‌ها'
})

const otherPrefixes = computed(() => {
  if (!selectedOperator.value) return []
  return selectedOperator.value.prefixes.filter((p) => p !== selectedPrefix.value)
})

function digitsOnly(number) {
  return String(number).replace(/\D/g, '')
}

const filtered = computed(() => {
  let list = PRODUCTS.slice()
  if (selectedOperator.value) {
    list = list.filter((p) => p.operator === selectedOperator.value.key)
  }
  if (selectedPrefix.value) {
    list = list.filter((p) => digitsOnly(p.number).startsWith(selectedPrefix.value))
  }
  if (selectedDigit.value !== null) {
    list = list.filter((p) => digitsOnly(p.number).endsWith(selectedDigit.value))
  }
  if (typeFilter.value !== 'all') {
    list = list.filter((p) => p.type === typeFilter.value)
  }
  if (roundOnly.value) {
    list = list.filter((p) => p.round)
  }
  if (statusFilter.value !== 'all') {
    list = list.filter((p) => p.status === statusFilter.value)
  }
  if (catFilter.value) {
    list = list.filter((p) => getProductCategory('sim', p.id) === catFilter.value)
  }
  if (sortBy.value === 'expensive') list.sort((a, b) => b.price - a.price)
  else if (sortBy.value === 'cheap') list.sort((a, b) => a.price - b.price)
  else if (sortBy.value === 'newest') list.sort((a, b) => b.id - a.id)
  return list
})

function add(p) {
  const op = operatorByKey(p.operator)
  addToCart({
    key: `sim-${p.id}`,
    kind: 'sim',
    title: p.number,
    subtitle: `${op.name} — ${TYPE_LABEL[p.type]}`,
    price: p.price,
    discountPct: p.discountPct || 0,
  })
}

function clearFilters() {
  typeFilter.value = 'all'
  roundOnly.value = false
  statusFilter.value = 'all'
  sortBy.value = 'expensive'
  catFilter.value = null
  go('/sim')
}
</script>

<style scoped>
.sim-shop {
  padding-top: 24px;
  padding-bottom: 48px;
  min-width: 0;
}

.crumbs {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: var(--muted);
  margin-bottom: 12px;
}
.crumbs a {
  color: var(--muted);
  text-decoration: none;
}
.crumbs a:hover {
  color: var(--text);
  text-decoration: underline;
}
.crumb-current {
  color: var(--text);
  font-weight: 700;
}
.crumb-sep {
  color: var(--muted);
}

.shop-title {
  margin: 0 0 6px;
  font-size: clamp(22px, 3.5vw, 30px);
  font-weight: 800;
  color: var(--text);
}
.shop-sub {
  margin: 0 0 20px;
  color: var(--muted);
  font-size: 14px;
}

.filter-bar {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 14px;
  margin-bottom: 16px;
}
.filter-group {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  min-width: 0;
}
.filter-group.inline {
  flex-wrap: nowrap;
}
.filter-label {
  font-size: 13px;
  font-weight: 700;
  color: var(--text);
  white-space: nowrap;
}
.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  min-width: 0;
}
.chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 7px 14px;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
  max-width: 100%;
}
.chip:hover {
  border-color: var(--accent-a, #ec008c);
}
.chip.active {
  background: var(--accent-grad, linear-gradient(135deg, #ec008c, #7c3aed));
  border-color: transparent;
  color: #fff;
  font-weight: 700;
}
.chip-num {
  font-weight: 700;
}
.chip-link {
  text-decoration: none;
}
.chip-dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
  flex-shrink: 0;
}
.filter-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 16px;
}
.round-check {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: var(--text);
  cursor: pointer;
  white-space: nowrap;
}
.round-check input {
  accent-color: #ec008c;
  width: 16px;
  height: 16px;
}
.select-wrap {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.select-wrap select {
  font: inherit;
  font-size: 13px;
  padding: 7px 10px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--surface-solid, var(--surface));
  color: var(--text);
  cursor: pointer;
  max-width: 100%;
}
.digit-note {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: var(--muted);
  background: var(--surface);
  border: 1px dashed var(--border);
  border-radius: 10px;
  padding: 8px 12px;
}
.digit-note b {
  color: var(--text);
}
.clear-digit {
  color: var(--accent-a, #ec008c);
  font-weight: 700;
  text-decoration: none;
}
.clear-digit:hover {
  text-decoration: underline;
}

.result-count {
  margin: 0 0 12px;
  font-size: 13px;
  color: var(--muted);
}

.table-wrap {
  width: 100%;
  min-width: 0;
}
.sim-table {
  width: 100%;
  border-collapse: collapse;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  overflow: hidden;
  font-size: 14px;
}
.sim-table th,
.sim-table td {
  padding: 12px 14px;
  text-align: right;
  border-bottom: 1px solid var(--border);
  vertical-align: middle;
}
.sim-table thead th {
  background: var(--surface-strong, var(--surface));
  font-size: 13px;
  color: var(--muted);
  font-weight: 700;
  white-space: nowrap;
}
.sim-table tbody tr:last-child td {
  border-bottom: none;
}
.sim-table tbody tr:hover {
  background: var(--surface-strong, var(--surface));
}
.cell-number {
  font-weight: 800;
  font-size: 15px;
  white-space: nowrap;
}
.round-tag {
  display: inline-block;
  margin-inline-start: 8px;
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--rond-yellow, #ffcb08);
  color: #171b30;
  font-size: 11px;
  font-weight: 800;
}
.type-tag {
  display: inline-block;
  margin-inline-start: 6px;
  padding: 2px 8px;
  border-radius: 999px;
  border: 1px solid var(--border);
  color: var(--muted);
  font-size: 11px;
  font-weight: 700;
}
.op-cell {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  white-space: nowrap;
}
.cell-price {
  white-space: nowrap;
}
.cell-price b {
  font-size: 15px;
}
.table-add {
  white-space: nowrap;
  padding: 8px 14px;
  font-size: 13px;
}

.empty-state {
  background: var(--surface);
  border: 1px dashed var(--border);
  border-radius: 16px;
  padding: 40px 20px;
  text-align: center;
}
.empty-state p {
  margin: 0 0 16px;
  font-size: 16px;
  font-weight: 700;
  color: var(--text);
}

.related {
  margin-top: 32px;
}
.related-title {
  font-size: 17px;
  font-weight: 800;
  color: var(--text);
  margin: 0 0 12px;
}

@media (max-width: 640px) {
  .sim-shop {
    padding-top: 16px;
  }
  .filter-bar {
    padding: 12px;
  }
  .filter-group.inline {
    flex-wrap: wrap;
  }
  .sim-table,
  .sim-table tbody,
  .sim-table tr,
  .sim-table td {
    display: block;
    width: 100%;
  }
  .sim-table {
    background: transparent;
    border: none;
    border-radius: 0;
  }
  .sim-table thead {
    display: none;
  }
  .sim-table tbody tr {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    margin-bottom: 12px;
    padding: 6px 14px;
  }
  .sim-table tbody tr:hover {
    background: var(--surface);
  }
  .sim-table td {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 0;
    border-bottom: 1px dashed var(--border);
    text-align: left;
  }
  .sim-table td:last-child {
    border-bottom: none;
  }
  .sim-table td::before {
    content: attr(data-label);
    font-size: 12px;
    font-weight: 700;
    color: var(--muted);
    flex-shrink: 0;
  }
  .sim-table td[data-label='اقدام']::before {
    display: none;
  }
  .sim-table td[data-label='اقدام'] {
    justify-content: stretch;
  }
  .table-add {
    width: 100%;
  }
  .cell-number {
    flex-wrap: wrap;
    justify-content: flex-end;
  }
}
</style>
