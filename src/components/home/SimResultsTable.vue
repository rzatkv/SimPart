<template>
  <section class="section sim-table-section" aria-label="سیم‌کارت‌های رند">
    <div class="container">
      <h1 class="sim-title">سیم‌کارت‌های رند</h1>
      <div class="sort-chips" role="group" aria-label="مرتب‌سازی">
        <button
          v-for="chip in SORTS"
          :key="chip.key"
          class="sort-chip"
          :class="{ on: sort === chip.key }"
          @click="sort = chip.key"
        >
          {{ chip.label }}
        </button>
      </div>

      <p v-if="visibleRows.length === 0" class="empty-note">موردی با این فیلتر پیدا نشد.</p>

      <!-- Desktop / tablet table -->
      <div v-if="visibleRows.length > 0" class="table-wrap">
        <table class="sim-table">
          <thead>
            <tr>
              <th>شماره</th>
              <th>اپراتور</th>
              <th>وضعیت</th>
              <th>قیمت (تومان)</th>
              <th>شرایط فروش</th>
              <th>اقدام</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in visibleRows" :key="p.id">
              <td class="num-cell" dir="ltr">{{ faDigits(p.number) }}</td>
              <td>
                <span class="operator-chip">
                  <span class="operator-dot" :style="{ background: operatorByKey(p.operator).color }" />
                  {{ operatorByKey(p.operator).name }}
                </span>
              </td>
              <td>{{ p.status || '—' }}</td>
              <td class="price-cell">{{ faPrice(p.price) }}</td>
              <td>{{ p.condition || '—' }}</td>
              <td>
                <button class="add-cart-btn table-add" @click="add(p)">افزودن به سبد خرید</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Phone stacked cards (360px, no horizontal scroll) -->
      <div v-if="visibleRows.length > 0" class="cards-list">
        <article v-for="p in visibleRows" :key="p.id" class="sim-card">
          <div class="sim-card-top">
            <span class="sim-card-number" dir="ltr">{{ faDigits(p.number) }}</span>
            <span class="operator-chip">
              <span class="operator-dot" :style="{ background: operatorByKey(p.operator).color }" />
              {{ operatorByKey(p.operator).name }}
            </span>
          </div>
          <div class="sim-card-meta">
            <span>وضعیت: <b>{{ p.status || '—' }}</b></span>
            <span>شرایط فروش: <b>{{ p.condition || '—' }}</b></span>
          </div>
          <div class="sim-card-bottom">
            <span class="sim-card-price"><b>{{ faPrice(p.price) }}</b> تومان</span>
            <button class="add-cart-btn" @click="add(p)">افزودن به سبد خرید</button>
          </div>
        </article>
      </div>

      <div class="more-row">
        <a class="more-link" :href="link('/sim')">مشاهده همه سیم‌کارت‌ها</a>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'
import { PRODUCTS, operatorByKey, faDigits, faPrice, TYPE_LABEL } from '../../data/store.js'
import { addToCart } from '../../data/cart.js'
import { link } from '../../router.js'

const props = defineProps({
  filters: { type: Object, default: null },
})

const sort = ref('all')

const SORTS = [
  { key: 'all', label: 'همه' },
  { key: 'expensive', label: 'گران‌ترین' },
  { key: 'cheapest', label: 'ارزان‌ترین' },
  { key: 'installment', label: 'اقساطی' },
]

const baseRows = computed(() => {
  let rows = PRODUCTS.slice(0, 12)
  const f = props.filters
  if (f) {
    if (f.operator) rows = rows.filter((p) => p.operator === f.operator)
    if (f.prefix) rows = rows.filter((p) => p.number.replace(/\s/g, '').startsWith(f.prefix))
    if (f.query) {
      const q = f.query.replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/\s/g, '')
      if (q) rows = rows.filter((p) => p.number.replace(/\s/g, '').includes(q))
    }
    if (f.minPrice) rows = rows.filter((p) => p.price >= f.minPrice)
    if (f.maxPrice) rows = rows.filter((p) => p.price <= f.maxPrice)
    if (f.status) rows = rows.filter((p) => p.status === f.status)
    if (f.type) rows = rows.filter((p) => p.type === f.type)
    if (f.roundOnly) rows = rows.filter((p) => p.round)
    if (f.pricedOnly) rows = rows.filter((p) => p.price > 0)
  }
  return rows
})

const visibleRows = computed(() => {
  const rows = [...baseRows.value]
  if (sort.value === 'expensive') rows.sort((a, b) => b.price - a.price)
  else if (sort.value === 'cheapest') rows.sort((a, b) => a.price - b.price)
  else if (sort.value === 'installment') return rows.filter((p) => p.condition === 'نقد و اقساط')
  return rows
})

function add(p) {
  addToCart({
    key: `sim-${p.id}`,
    kind: 'sim',
    title: p.number,
    subtitle: `${operatorByKey(p.operator).name} — ${TYPE_LABEL[p.type]}`,
    price: p.price,
    discountPct: p.discountPct || 0,
  })
}
</script>

<style scoped>
.sim-title {
  margin: 0 0 16px;
  font-size: 26px;
  font-weight: 800;
  color: var(--text);
}
.sort-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 18px;
}
.sort-chip {
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  border-radius: 999px;
  padding: 7px 16px;
  font-size: 13px;
  font-weight: 700;
}
.sort-chip.on {
  background: var(--rond-teal);
  border-color: var(--rond-teal);
  color: #fff;
}
.table-wrap {
  overflow-x: auto;
  border-radius: var(--radius);
  border: 1px solid var(--border);
  background: var(--surface);
}
.sim-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
  min-width: 760px;
}
.sim-table th,
.sim-table td {
  padding: 12px 14px;
  text-align: right;
  border-bottom: 1px solid var(--border);
  color: var(--text);
  white-space: nowrap;
}
.sim-table thead th {
  background: var(--surface-strong);
  font-weight: 800;
  font-size: 13px;
  color: var(--muted);
}
.sim-table tbody tr:last-child td {
  border-bottom: 0;
}
.num-cell {
  font-weight: 800;
  font-size: 15px;
}
.price-cell {
  font-weight: 800;
}
.table-add {
  padding: 8px 14px;
  font-size: 13px;
}
.cards-list {
  display: none;
}
.more-row {
  margin-top: 16px;
  text-align: center;
}
.more-link {
  display: inline-block;
  padding: 10px 22px;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-size: 14px;
  font-weight: 700;
}
@media (max-width: 768px) {
  .table-wrap {
    display: none;
  }
  .cards-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }
  .sim-card {
    border-radius: var(--radius);
    border: 1px solid var(--border);
    background: var(--surface);
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .sim-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    flex-wrap: wrap;
  }
  .sim-card-number {
    font-size: 17px;
    font-weight: 800;
    color: var(--text);
  }
  .sim-card-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 18px;
    font-size: 13px;
    color: var(--muted);
  }
  .sim-card-meta b {
    color: var(--text);
  }
  .sim-card-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
  }
  .sim-card-price {
    font-size: 14px;
    color: var(--text);
  }
  .sim-card-price b {
    font-size: 16px;
  }
}
</style>
