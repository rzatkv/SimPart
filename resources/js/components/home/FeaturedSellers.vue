<template>
  <section class="section" aria-label="فروشندگان ویژه">
    <div class="container">
      <div class="section-head">
        <h2>فروشندگان <span class="grad">ویژه</span></h2>
        <p>خریدار و فروشنده مطمئن سیم‌کارت</p>
      </div>
      <div class="tabs" role="tablist" aria-label="دسته فروشندگان">
        <button
          v-for="tab in TABS"
          :key="tab"
          class="tab-btn"
          :class="{ on: activeTab === tab }"
          role="tab"
          :aria-selected="activeTab === tab"
          @click="activeTab = tab"
        >
          {{ tab }}
        </button>
      </div>
      <div class="seller-grid">
        <article v-for="seller in visibleSellers" :key="seller.id" class="seller-card">
          <div class="seller-top">
            <span class="seller-name">{{ seller.name }}</span>
            <span class="seller-badge">{{ seller.badge }}</span>
          </div>
          <div class="seller-city">{{ seller.city }}</div>
          <p class="seller-note">{{ seller.note }}</p>
          <ul class="seller-numbers" dir="ltr">
            <li v-for="n in seller.numbers" :key="n">{{ faDigits(n) }}</li>
          </ul>
          <button class="contact-btn" @click="toggleReveal(seller.id)">
            {{ revealed.has(seller.id) ? faDigits(seller.numbers[0]) : 'تماس' }}
          </button>
        </article>
      </div>
      <p v-if="visibleSellers.length === 0" class="empty-note">در این دسته فروشنده‌ای ثبت نشده است.</p>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, reactive } from 'vue'
import { SELLERS, faDigits } from '../../data/store.js'

const TABS = ['بهترین خریدار', 'بهترین فروشنده', 'وام و اقساط']
const activeTab = ref('بهترین فروشنده')

const visibleSellers = computed(() => SELLERS.filter((s) => s.badge === activeTab.value))

const revealed = reactive(new Set())

function toggleReveal(id) {
  if (revealed.has(id)) revealed.delete(id)
  else revealed.add(id)
}
</script>

<style scoped>
.tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 18px;
}
.tab-btn {
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  border-radius: 999px;
  padding: 8px 18px;
  font-size: 13px;
  font-weight: 700;
}
.tab-btn.on {
  background: var(--rond-teal);
  border-color: var(--rond-teal);
  color: #fff;
}
.seller-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 18px;
}
.seller-card {
  border-radius: var(--radius);
  border: 1px solid var(--border);
  background: var(--surface);
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  box-shadow: var(--shadow);
}
.seller-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}
.seller-name {
  font-size: 16px;
  font-weight: 800;
  color: var(--text);
}
.seller-badge {
  font-size: 11px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--accent-grad);
  color: #fff;
  white-space: nowrap;
}
.seller-city {
  font-size: 13px;
  color: var(--muted);
}
.seller-note {
  margin: 0;
  font-size: 13px;
  color: var(--muted);
  line-height: 1.7;
}
.seller-numbers {
  list-style: none;
  margin: 4px 0 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-size: 15px;
  font-weight: 700;
  color: var(--text);
}
.contact-btn {
  margin-top: auto;
  align-self: flex-start;
  background: var(--rond-gray-btn);
  color: #1c2333;
  border: 0;
  border-radius: 999px;
  padding: 9px 22px;
  font-size: 13px;
  font-weight: 800;
  min-width: 120px;
}
.contact-btn:hover {
  filter: brightness(0.95);
}
@media (max-width: 1024px) {
  .seller-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}
@media (max-width: 560px) {
  .seller-grid {
    grid-template-columns: 1fr;
  }
}
</style>
