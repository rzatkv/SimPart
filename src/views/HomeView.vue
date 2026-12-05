<template>
  <div class="home-view">
    <HeroSlider @cta="onSliderCta" />
    <OperatorStrip />
    <div class="container vitrin-search-row">
      <SimFilterPanel side @apply="tableFilters = $event" />
      <VitrinShowcase side />
    </div>
    <SimResultsTable :filters="tableFilters" />

    <section class="section" aria-label="محصولات برتر">
      <div class="container">
        <div class="section-head">
          <h2>محصولات <span class="grad">برتر</span></h2>
          <a class="more-link" :href="link('/sim')">مشاهده همه سیم‌کارت‌ها</a>
        </div>
        <div class="product-grid">
          <ProductCard
            v-for="p in topProducts"
            :key="p.id"
            :product="p"
            badge="برتر"
          />
        </div>
      </div>
    </section>

    <section class="section" aria-label="پرفروش‌ترین‌ها">
      <div class="container">
        <div class="section-head">
          <h2>پرفروش‌ترین‌<span class="grad">ها</span></h2>
          <a class="more-link" :href="link('/sim')">مشاهده همه سیم‌کارت‌ها</a>
        </div>
        <div class="product-grid">
          <ProductCard
            v-for="p in bestProducts"
            :key="p.id"
            :product="p"
            badge="پرفروش"
          />
        </div>
      </div>
    </section>

    <section class="section" aria-label="گوشی‌های موبایل">
      <div class="container">
        <div class="section-head">
          <h2>گوشی‌های <span class="grad">موبایل</span></h2>
          <a class="more-link" :href="link('/phones')">مشاهده همه گوشی‌ها</a>
        </div>
        <div class="product-grid">
          <PhoneCard
            v-for="phone in PHONES"
            :key="phone.id"
            :phone="phone"
          />
        </div>
      </div>
    </section>

    <StatsBand />
    <OperatorBands />
    <FeaturedSellers />
    <SimPacks />
    <BlogPreview />
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import HeroSlider from '../components/HeroSlider.vue'
import OperatorStrip from '../components/home/OperatorStrip.vue'
import VitrinShowcase from '../components/home/VitrinShowcase.vue'
import SimResultsTable from '../components/home/SimResultsTable.vue'
import SimFilterPanel from '../components/home/SimFilterPanel.vue'
import StatsBand from '../components/home/StatsBand.vue'
import OperatorBands from '../components/home/OperatorBands.vue'
import FeaturedSellers from '../components/home/FeaturedSellers.vue'
import SimPacks from '../components/home/SimPacks.vue'
import BlogPreview from '../components/home/BlogPreview.vue'
import ProductCard from '../components/ProductCard.vue'
import PhoneCard from '../components/PhoneCard.vue'
import { PRODUCTS, PHONES } from '../data/store.js'
import { go, link } from '../router.js'

const tableFilters = ref(null)

const topProducts = computed(() => PRODUCTS.filter((p) => p.top))
const bestProducts = computed(() => PRODUCTS.filter((p) => p.best))

function onSliderCta(category) {
  if (category === 'round') go('/sim')
  else if (category === 'phones') go('/phones')
  else go('/sim')
}
</script>

<style scoped>
.home-view {
  max-width: 100%;
  overflow-x: clip;
}
/* Search beside VITRIN, one row on desktop (search at the RTL start, VITRIN
   takes the rest); stacked, still adjacent, on narrow screens. */
.vitrin-search-row {
  display: flex;
  gap: 24px;
  align-items: stretch;
  padding-top: 44px;
}
.vitrin-search-row > .filter-section {
  flex: 0 0 360px;
}
.vitrin-search-row > .vitrin {
  flex: 1 1 auto;
}
@media (max-width: 1024px) {
  .vitrin-search-row {
    flex-direction: column;
    gap: 8px;
  }
  .vitrin-search-row > .filter-section {
    flex: none;
  }
}
.more-link {
  font-size: 13px;
  font-weight: 700;
  color: var(--accent-a);
}
</style>
