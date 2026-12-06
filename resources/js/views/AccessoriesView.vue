<template>
  <section class="acc-shop container">
    <h1 class="shop-title">لوازم جانبی</h1>
    <p class="shop-sub">قاب و کاور، گلس، شارژر و کابل، هندزفری، پاوربانک و پایه گوشی — همه با قیمت روز</p>

    <div class="filter-bar">
      <div class="filter-group">
        <span class="filter-label">دسته‌بندی:</span>
        <div class="chips">
          <button
            v-for="c in ACCESSORY_CATEGORIES"
            :key="c.key"
            class="chip"
            :class="{ active: categoryFilter === c.key }"
            @click="categoryFilter = c.key"
          >{{ c.label }}</button>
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

      <div class="filter-row">
        <label class="search-wrap">
          <span class="filter-label">جستجو:</span>
          <input
            v-model="search"
            type="search"
            class="search-input"
            placeholder="جستجوی نام یا برند…"
          />
        </label>

        <label class="select-wrap">
          <span class="filter-label">مرتب‌سازی:</span>
          <select v-model="sortBy">
            <option value="expensive">گران‌ترین</option>
            <option value="cheap">ارزان‌ترین</option>
          </select>
        </label>
      </div>
    </div>

    <p class="result-count">{{ faDigits(filtered.length) }} کالا یافت شد</p>

    <div v-if="filtered.length" class="product-grid">
      <article v-for="acc in filtered" :key="acc.id" class="product-card acc-card">
        <div class="product-top">
          <span class="operator-chip">{{ acc.brand }}</span>
          <span class="product-badge">{{ categoryLabel(acc.category) }}</span>
        </div>
        <div class="acc-name">{{ acc.name }}</div>
        <div class="acc-desc">{{ acc.desc }}</div>
        <div class="product-price">
          <b>{{ faPrice(acc.price) }}</b>
          <span>تومان</span>
        </div>
        <button class="add-cart-btn" @click="add(acc)">افزودن به سبد خرید</button>
      </article>
    </div>

    <div v-else class="empty-state">
      <p>کالایی با این فیلتر پیدا نشد</p>
      <button class="add-cart-btn" @click="clearFilters">پاک کردن فیلترها</button>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'
import { ACCESSORIES, ACCESSORY_CATEGORIES, faDigits, faPrice } from '../data/store.js'
import { listCategories, getProductCategory } from '../data/campaigns.js'
import { addToCart } from '../data/cart.js'

const categoryFilter = ref('all')
const search = ref('')
const sortBy = ref('expensive')
const catFilter = ref(null)

// Admin-managed categories (visible only); empty when none exist — the shop
// then behaves exactly as before.
const adminCats = ref([])
try {
  adminCats.value = listCategories('accessory').filter((c) => c.visible)
} catch {
  adminCats.value = []
}

function categoryLabel(key) {
  const found = ACCESSORY_CATEGORIES.find((c) => c.key === key)
  return found ? found.label : key
}

const filtered = computed(() => {
  const q = search.value.trim()
  let list = ACCESSORIES.slice()
  if (categoryFilter.value !== 'all') {
    list = list.filter((a) => a.category === categoryFilter.value)
  }
  if (catFilter.value) {
    list = list.filter((a) => getProductCategory('accessory', a.id) === catFilter.value)
  }
  if (q) {
    list = list.filter((a) => a.name.includes(q) || a.brand.includes(q))
  }
  if (sortBy.value === 'expensive') list.sort((a, b) => b.price - a.price)
  else if (sortBy.value === 'cheap') list.sort((a, b) => a.price - b.price)
  return list
})

function add(acc) {
  addToCart({
    key: `acc-${acc.id}`,
    kind: 'accessory',
    title: acc.name,
    subtitle: `${acc.brand} — ${categoryLabel(acc.category)}`,
    price: acc.price,
    discountPct: acc.discountPct || 0,
  })
}

function clearFilters() {
  categoryFilter.value = 'all'
  search.value = ''
  sortBy.value = 'expensive'
  catFilter.value = null
}
</script>

<style scoped>
.acc-shop {
  padding-top: 24px;
  padding-bottom: 48px;
  min-width: 0;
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
.filter-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 16px;
}
.search-wrap {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  flex: 1 1 220px;
  min-width: 0;
}
.search-input {
  flex: 1;
  min-width: 0;
  font: inherit;
  font-size: 14px;
  padding: 8px 12px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--surface-solid, var(--surface));
  color: var(--text);
}
.search-input::placeholder {
  color: var(--muted);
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

.result-count {
  margin: 0 0 12px;
  font-size: 13px;
  color: var(--muted);
}

.acc-name {
  font-size: 16px;
  font-weight: 800;
  color: var(--text);
  line-height: 1.6;
}
.acc-desc {
  font-size: 13px;
  color: var(--muted);
  line-height: 1.7;
  min-height: 44px;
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

@media (max-width: 640px) {
  .acc-shop {
    padding-top: 16px;
  }
  .filter-bar {
    padding: 12px;
  }
  .acc-desc {
    min-height: 0;
  }
}
</style>
