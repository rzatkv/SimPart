<template>
  <SiteHeader
    :theme="theme"
    @toggle-theme="toggleTheme"
    @open-cart="cartOpen = true"
    @track-order="openTrack('')"
  />
  <main>
    <component :is="viewComponent" v-bind="viewProps" @track-order="openTrack" />
  </main>
  <SiteFooter @track-order="openTrack('')" />

  <CartDrawer
    :open="cartOpen"
    @close="cartOpen = false"
    @checkout="cartOpen = false; go('/cart')"
    @go-cart="cartOpen = false; go('/cart')"
    @track-order="cartOpen = false; openTrack('')"
  />
  <TrackOrderModal
    :open="trackOpen"
    :initial-code="trackCode"
    @close="trackOpen = false"
  />
  <div v-if="toastMsg" class="toast" role="status">{{ toastMsg }}</div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import SiteHeader from './components/SiteHeader.vue'
import SiteFooter from './components/SiteFooter.vue'
import CartDrawer from './components/CartDrawer.vue'
import TrackOrderModal from './components/TrackOrderModal.vue'
import HomeView from './views/HomeView.vue'
import SimShopView from './views/SimShopView.vue'
import PhonesView from './views/PhonesView.vue'
import AccessoriesView from './views/AccessoriesView.vue'
import CartView from './views/CartView.vue'
import CheckoutView from './views/CheckoutView.vue'
import LandlineView from './views/LandlineView.vue'
import DomainView from './views/DomainView.vue'
import PricingView from './views/PricingView.vue'
import DetectorView from './views/DetectorView.vue'
import BlogListView from './views/BlogListView.vue'
import BlogArticleView from './views/BlogArticleView.vue'
import PostAdView from './views/PostAdView.vue'
import AuthView from './views/AuthView.vue'
import { route, go } from './router.js'
import { toastMsg } from './data/cart.js'

const theme = ref('dark')
const cartOpen = ref(false)
const trackOpen = ref(false)
const trackCode = ref('')

const viewMap = {
  home: HomeView,
  sim: SimShopView,
  phones: PhonesView,
  accessories: AccessoriesView,
  cart: CartView,
  checkout: CheckoutView,
  landline: LandlineView,
  domain: DomainView,
  pricing: PricingView,
  detector: DetectorView,
  blog: BlogListView,
  'blog-article': BlogArticleView,
  'post-ad': PostAdView,
  login: AuthView,
}

const viewComponent = computed(() => viewMap[route.value.name] || HomeView)

const viewProps = computed(() => {
  if (route.value.name === 'sim' || route.value.name === 'blog-article') {
    return { params: route.value.params }
  }
  return {}
})

function applyTheme() {
  document.documentElement.dataset.theme = theme.value
  try {
    localStorage.setItem('simpart-theme', theme.value)
  } catch {
    /* storage unavailable — theme still applies for this session */
  }
}

function toggleTheme() {
  theme.value = theme.value === 'dark' ? 'light' : 'dark'
  applyTheme()
}

function openTrack(code) {
  trackCode.value = code || ''
  trackOpen.value = true
}

onMounted(() => {
  let saved = null
  try {
    saved = localStorage.getItem('simpart-theme')
  } catch {
    saved = null
  }
  theme.value = saved === 'light' || saved === 'dark' ? saved : 'dark'
  applyTheme()
})
</script>
