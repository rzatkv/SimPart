<template>
  <div class="home-view">
    <!-- Active campaign festival banner (only when a campaign is live). -->
    <div v-if="activeCampaign" class="festival-banner container">
      <div class="festival-inner">
        <span class="festival-title">{{ activeCampaign.banner || activeCampaign.title }}</span>
        <div v-if="campaignRemain" class="festival-countdown">
          <span class="cd-cell"><b>{{ faDigits(campaignRemain.days) }}</b> روز</span>
          <span class="cd-cell"><b>{{ faDigits(campaignRemain.hours) }}</b> ساعت</span>
          <span class="cd-cell"><b>{{ faDigits(campaignRemain.minutes) }}</b> دقیقه</span>
          <span class="cd-cell"><b>{{ faDigits(campaignRemain.seconds) }}</b> ثانیه</span>
        </div>
        <span v-else class="festival-ended">پایان یافته</span>
      </div>
    </div>
    <HeroSlider @cta="onSliderCta" />
    <!-- Admin homepage blocks (only when the admin stored any). -->
    <div v-if="homepageBlocks.length > 0" class="container home-blocks">
      <BlockRenderer v-for="block in homepageBlocks" :key="block.id" :block="block" />
    </div>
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
import { ref, computed, onMounted } from 'vue'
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
import BlockRenderer from '../components/landing/BlockRenderer.vue'
import { PRODUCTS, PHONES, faDigits } from '../data/store.js'
import { getHomepageBlocks } from '../data/landing.js'
import { go, link } from '../router.js'

const tableFilters = ref(null)

const topProducts = computed(() => PRODUCTS.filter((p) => p.top))
const bestProducts = computed(() => PRODUCTS.filter((p) => p.best))

// Homepage blocks stored by the admin (AdminPages). Empty by default — when
// nothing is stored the home page is exactly as before.
const homepageBlocks = ref(getHomepageBlocks())

// Active campaign festival banner. campaigns.js is built in parallel by
// another agent, so it is imported defensively: import.meta.glob returns {}
// while the file does not exist yet (no build error), and picks it up once
// it lands. Any load failure falls back to "no campaign".
const activeCampaign = ref(null)
const nowMs = ref(Date.now())
const campaignRemain = computed(() => {
  const c = activeCampaign.value
  if (!c || !c.endsAt) return null
  const target = Date.parse(c.endsAt)
  if (!Number.isFinite(target)) return null
  const diff = target - nowMs.value
  if (diff <= 0) return null
  const s = Math.floor(diff / 1000)
  return {
    days: Math.floor(s / 86400),
    hours: Math.floor((s % 86400) / 3600),
    minutes: Math.floor((s % 3600) / 60),
    seconds: s % 60,
  }
})

onMounted(async () => {
  const mods = import.meta.glob('../data/campaigns.js')
  const loadCampaigns = mods['../data/campaigns.js']
  if (!loadCampaigns) return
  try {
    const mod = await loadCampaigns()
    const list = typeof mod.getActiveCampaigns === 'function' ? mod.getActiveCampaigns() : []
    if (Array.isArray(list) && list.length > 0) {
      activeCampaign.value = list[0]
      setInterval(() => {
        nowMs.value = Date.now()
      }, 1000)
    }
  } catch {
    activeCampaign.value = null
  }
})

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
/* Festival banner (active campaign only) + admin homepage blocks. */
.festival-banner {
  padding-top: 16px;
}
.festival-inner {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 18px;
  flex-wrap: wrap;
  border-radius: 16px;
  padding: 14px 20px;
  background: linear-gradient(135deg, var(--rond-teal, #01455f), var(--accent-b, #8b5cf6));
  color: #fff;
}
.festival-title {
  font-size: 16px;
  font-weight: 800;
}
.festival-countdown {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}
.cd-cell {
  font-size: 12px;
  background: rgba(255, 255, 255, 0.16);
  border: 1px solid rgba(255, 255, 255, 0.3);
  border-radius: 10px;
  padding: 4px 10px;
  white-space: nowrap;
}
.cd-cell b {
  font-size: 15px;
}
.festival-ended {
  font-size: 13px;
  font-weight: 700;
}
.home-blocks {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding-top: 24px;
}
</style>
