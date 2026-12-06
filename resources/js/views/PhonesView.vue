<template>
  <section class="phones-shop container">
    <h1 class="shop-title">گوشی موبایل</h1>
    <p class="shop-sub">گوشی‌های روز سامسونگ، شیائومی، اپل و نوکیا — انتخاب کنید و آنلاین سفارش دهید</p>

    <div class="filter-bar">
      <div class="filter-group">
        <span class="filter-label">برند:</span>
        <div class="chips">
          <button
            v-for="b in BRANDS"
            :key="b"
            class="chip"
            :class="{ active: brandFilter === b }"
            @click="brandFilter = b"
          >{{ b === 'all' ? 'همه برندها' : b }}</button>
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
            placeholder="جستجوی مدل گوشی…"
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

    <p class="result-count">{{ faDigits(filtered.length) }} گوشی یافت شد</p>

    <div v-if="filtered.length" class="product-grid">
      <PhoneCard v-for="phone in filtered" :key="phone.id" :phone="phone" />
    </div>

    <div v-else class="empty-state">
      <p>گوشی‌ای با این فیلتر پیدا نشد</p>
      <button class="add-cart-btn" @click="clearFilters">پاک کردن فیلترها</button>
    </div>

    <p class="shop-note">همه گوشی‌ها با گارانتی معتبر و قیمت روز عرضه می‌شوند.</p>

    <div class="why-strip">
      <h2 class="why-title">چرا از سیم‌پارت گوشی بخریم؟</h2>
      <ul class="why-list">
        <li>
          <b>گارانتی معتبر</b>
          <span>همه گوشی‌ها با گارانتی معتبر عرضه می‌شوند.</span>
        </li>
        <li>
          <b>قیمت روز</b>
          <span>قیمت‌ها بر اساس قیمت روز بازار به‌روز می‌شوند.</span>
        </li>
        <li>
          <b>ارسال سریع</b>
          <span>سفارش شما در کوتاه‌ترین زمان ممکن ارسال می‌شود.</span>
        </li>
      </ul>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'
import { PHONES, faDigits } from '../data/store.js'
import { listCategories, getProductCategory } from '../data/campaigns.js'
import PhoneCard from '../components/PhoneCard.vue'

const BRANDS = ['all', 'سامسونگ', 'شیائومی', 'اپل', 'نوکیا']

const brandFilter = ref('all')
const search = ref('')
const sortBy = ref('expensive')
const catFilter = ref(null)

// Admin-managed categories (visible only); empty when none exist — the shop
// then behaves exactly as before.
const adminCats = ref([])
try {
  adminCats.value = listCategories('phone').filter((c) => c.visible)
} catch {
  adminCats.value = []
}

const filtered = computed(() => {
  const q = search.value.trim().toLowerCase()
  let list = PHONES.slice()
  if (brandFilter.value !== 'all') {
    list = list.filter((p) => p.brand === brandFilter.value)
  }
  if (catFilter.value) {
    list = list.filter((p) => getProductCategory('phone', p.id) === catFilter.value)
  }
  if (q) {
    list = list.filter(
      (p) => p.model.toLowerCase().includes(q) || p.brand.includes(search.value.trim()),
    )
  }
  if (sortBy.value === 'expensive') list.sort((a, b) => b.price - a.price)
  else if (sortBy.value === 'cheap') list.sort((a, b) => a.price - b.price)
  return list
})

function clearFilters() {
  brandFilter.value = 'all'
  search.value = ''
  sortBy.value = 'expensive'
  catFilter.value = null
}
</script>

<style scoped>
.phones-shop {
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

.shop-note {
  margin: 24px 0 0;
  text-align: center;
  color: var(--muted);
  font-size: 14px;
}

.why-strip {
  margin-top: 32px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 20px;
}
.why-title {
  margin: 0 0 14px;
  font-size: 17px;
  font-weight: 800;
  color: var(--text);
}
.why-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
}
.why-list li {
  display: flex;
  flex-direction: column;
  gap: 4px;
  background: var(--surface-strong, var(--surface));
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 14px;
}
.why-list b {
  color: var(--text);
  font-size: 14px;
}
.why-list span {
  color: var(--muted);
  font-size: 13px;
  line-height: 1.7;
}

@media (max-width: 640px) {
  .phones-shop {
    padding-top: 16px;
  }
  .filter-bar {
    padding: 12px;
  }
  .why-list {
    grid-template-columns: 1fr;
  }
}
</style>
