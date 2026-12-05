<template>
  <section class="section container">
    <div class="section-head">
      <h2>تلفن <span class="grad">ثابت</span></h2>
      <p>خطوط ثابت رند و به‌یادماندنی؛ پس از ثبت سفارش، انتقال مالکیت خط ثابت در دفتر پیشخوان انجام می‌شود.</p>
    </div>

    <div class="filters">
      <div class="chips">
        <button
          v-for="city in cities"
          :key="city"
          type="button"
          class="chip"
          :class="{ active: selCity === city }"
          @click="selCity = city"
        >
          {{ city }}
        </button>
      </div>
      <label class="sort-label">
        <span>مرتب‌سازی:</span>
        <select v-model="selSort">
          <option value="cheap">ارزان‌ترین</option>
          <option value="expensive">گران‌ترین</option>
          <option value="city">شهر</option>
        </select>
      </label>
    </div>

    <div class="landline-grid">
      <article v-for="line in filtered" :key="line.id" class="landline-card">
        <div class="landline-number" dir="ltr">{{ faDigits(line.number) }}</div>
        <div class="landline-meta">
          <span class="meta-chip">{{ line.city }}</span>
          <span class="meta-chip status">{{ line.status }}</span>
        </div>
        <div class="landline-price">
          <b>{{ faPrice(line.price) }}</b>
          <span>تومان</span>
        </div>
        <button class="add-cart-btn" @click="add(line)">افزودن به سبد خرید</button>
      </article>
    </div>

    <p v-if="filtered.length === 0" class="empty">در این شهر خط ثابتی موجود نیست.</p>

    <p class="transfer-note">
      انتقال مالکیت خط ثابت در دفتر پیشخوان انجام می‌شود.
    </p>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'
import { LANDLINES, faDigits, faPrice } from '../data/store.js'
import { addToCart } from '../data/cart.js'

const cities = ['همه', 'تهران', 'اصفهان', 'شیراز', 'مشهد', 'کرج']
const selCity = ref('همه')
const selSort = ref('cheap')

const filtered = computed(() => {
  let list = selCity.value === 'همه'
    ? [...LANDLINES]
    : LANDLINES.filter((l) => l.city === selCity.value)
  if (selSort.value === 'cheap') list.sort((a, b) => a.price - b.price)
  else if (selSort.value === 'expensive') list.sort((a, b) => b.price - a.price)
  else list.sort((a, b) => a.city.localeCompare(b.city, 'fa') || a.price - b.price)
  return list
})

function add(line) {
  addToCart({
    key: `landline-${line.id}`,
    kind: 'landline',
    title: line.number,
    subtitle: `تلفن ثابت ${line.city} — ${line.status}`,
    price: line.price,
  })
}
</script>

<style scoped>
.filters {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  margin: 18px 0 22px;
}
.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.chip {
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  border-radius: 999px;
  padding: 7px 16px;
  cursor: pointer;
  font-family: inherit;
  font-size: 14px;
}
.chip.active {
  background: var(--accent-grad);
  border-color: transparent;
  color: #fff;
  font-weight: 700;
}
.sort-label {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: var(--muted);
}
.sort-label select {
  padding: 8px 10px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--surface-solid);
  color: var(--text);
  font-family: inherit;
  font-size: 14px;
}
.landline-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}
.landline-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 18px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.landline-number {
  font-size: 19px;
  font-weight: 700;
  color: var(--text);
  letter-spacing: 1px;
  text-align: center;
}
.landline-meta {
  display: flex;
  justify-content: center;
  gap: 8px;
  flex-wrap: wrap;
}
.meta-chip {
  font-size: 12px;
  color: var(--muted);
  border: 1px solid var(--border);
  border-radius: 999px;
  padding: 3px 10px;
}
.meta-chip.status {
  color: var(--text);
}
.landline-price {
  text-align: center;
  font-size: 15px;
  color: var(--text);
}
.landline-price span {
  font-size: 12px;
  color: var(--muted);
}
.landline-card .add-cart-btn {
  margin-top: auto;
  width: 100%;
}
.empty {
  margin: 20px 0;
  color: var(--muted);
  text-align: center;
}
.transfer-note {
  margin: 24px 0 0;
  padding: 14px 18px;
  border: 1px dashed var(--border);
  border-radius: 14px;
  background: var(--surface);
  color: var(--muted);
  font-size: 14px;
  line-height: 1.9;
  text-align: center;
}
@media (max-width: 886px) {
  .landline-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 560px) {
  .landline-grid { grid-template-columns: 1fr; }
  .filters { flex-direction: column; align-items: stretch; }
}
</style>
