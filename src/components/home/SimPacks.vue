<template>
  <section class="section" aria-label="سیم‌پک">
    <div class="container">
      <div class="section-head">
        <h2>سیم‌<span class="grad">پک</span></h2>
        <p>چند شماره رند با هم، با قیمت یکجا</p>
      </div>
      <div class="tabs" role="tablist" aria-label="اپراتور سیم‌پک">
        <button
          v-for="tab in TABS"
          :key="tab.key"
          class="tab-btn"
          :class="{ on: activeTab === tab.key }"
          role="tab"
          :aria-selected="activeTab === tab.key"
          @click="activeTab = tab.key"
        >
          {{ tab.label }}
        </button>
      </div>
      <div class="pack-grid">
        <article v-for="pack in visiblePacks" :key="pack.id" class="pack-card">
          <div class="pack-header">
            <span class="pack-title">{{ pack.title }}</span>
            <span class="pack-price"><b>{{ faPrice(pack.price) }}</b> تومان</span>
          </div>
          <p class="pack-desc">{{ pack.desc }}</p>
          <ul class="pack-numbers" dir="ltr">
            <li v-for="n in pack.numbers" :key="n">{{ faDigits(n) }}</li>
          </ul>
          <button class="add-cart-btn" @click="add(pack)">افزودن به سبد خرید</button>
        </article>
      </div>
      <p v-if="visiblePacks.length === 0" class="empty-note">در این دسته سیم‌پکی ثبت نشده است.</p>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'
import { SIM_PACKS, faDigits, faPrice } from '../../data/store.js'
import { addToCart } from '../../data/cart.js'

const TABS = [
  { key: 'all', label: 'همه' },
  { key: 'mci', label: 'همراه اول' },
  { key: 'irancell', label: 'ایرانسل' },
  { key: 'rightel', label: 'رایتل' },
  { key: 'shatel', label: 'شاتل' },
]
const activeTab = ref('all')

const visiblePacks = computed(() =>
  activeTab.value === 'all'
    ? SIM_PACKS
    : SIM_PACKS.filter((p) => p.operator === activeTab.value)
)

function add(pack) {
  addToCart({
    key: `pack-${pack.id}`,
    kind: 'pack',
    title: pack.title,
    subtitle: pack.desc,
    price: pack.price,
    discountPct: pack.discountPct || 0,
  })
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
.pack-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 18px;
}
.pack-card {
  border-radius: var(--radius);
  border: 1px solid var(--border);
  background: var(--surface);
  overflow: hidden;
  display: flex;
  flex-direction: column;
  box-shadow: var(--shadow);
}
.pack-header {
  background: var(--rond-teal);
  color: #fff;
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.pack-title {
  font-size: 15px;
  font-weight: 800;
  line-height: 1.7;
}
.pack-price {
  font-size: 13px;
  opacity: 0.95;
}
.pack-price b {
  font-size: 17px;
}
.pack-desc {
  margin: 0;
  padding: 14px 18px 0;
  font-size: 13px;
  color: var(--muted);
  line-height: 1.7;
}
.pack-numbers {
  list-style: none;
  margin: 0;
  padding: 12px 18px 16px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-size: 15px;
  font-weight: 700;
  color: var(--text);
}
.pack-card .add-cart-btn {
  margin: 0 18px 18px;
  margin-top: auto;
}
@media (max-width: 1024px) {
  .pack-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}
@media (max-width: 560px) {
  .pack-grid {
    grid-template-columns: 1fr;
  }
}
</style>
