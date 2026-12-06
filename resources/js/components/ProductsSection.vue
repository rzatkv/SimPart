<template>
  <section id="products" class="section">
    <div class="container">
      <div class="section-head">
        <h2>محصولات <span class="grad">برتر</span></h2>
        <p>منتخب سیم‌کارت‌های دائمی و اعتباری</p>
      </div>

      <div v-if="category !== 'all'" class="filter-bar">
        <span>
          دسته‌بندی:
          <strong>{{ categoryLabel }}</strong>
        </span>
        <button class="filter-clear" @click="$emit('clear-filter')">نمایش همه ✕</button>
      </div>

      <div v-if="topProducts.length" class="product-grid">
        <ProductCard
          v-for="p in topProducts"
          :key="p.id"
          :product="p"
          badge="برتر"
        />
      </div>
      <div v-else class="empty-note">در این دسته‌بندی محصول برتری وجود ندارد.</div>
    </div>
  </section>

  <section id="bestsellers" class="section">
    <div class="container">
      <div class="section-head">
        <h2>پرفروش‌ترین‌ها</h2>
        <p>پرطرفدارترین سیم‌کارت‌های فروشگاه</p>
      </div>
      <div v-if="bestProducts.length" class="product-grid">
        <ProductCard
          v-for="p in bestProducts"
          :key="p.id"
          :product="p"
          badge="پرفروش"
        />
      </div>
      <div v-else class="empty-note">در این دسته‌بندی محصول پرفروشی وجود ندارد.</div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import { PRODUCTS, matchesCategory, categoryByKey } from '../data/store.js'
import ProductCard from './ProductCard.vue'

const props = defineProps({
  category: { type: String, default: 'all' },
})

defineEmits(['clear-filter'])

const categoryLabel = computed(() => categoryByKey(props.category).label)
const topProducts = computed(() => PRODUCTS.filter((p) => p.top && matchesCategory(p, props.category)))
const bestProducts = computed(() => PRODUCTS.filter((p) => p.best && matchesCategory(p, props.category)))
</script>
