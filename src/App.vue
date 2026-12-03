<template>
  <SiteHeader
    :theme="theme"
    :category="category"
    :active="activeSection"
    @toggle-theme="toggleTheme"
    @select-category="selectCategory"
    @go-home="goHome"
    @go-products="goProducts"
    @go-operators="goOperators"
    @open-cart="cartOpen = true"
    @track-order="openTrack('')"
  />
  <main>
    <HeroSlider @cta="selectCategory" />
    <ProductsSection :category="category" @clear-filter="category = 'all'" />
    <PhonesSection :category="category" />
    <OperatorsSection />
  </main>
  <SiteFooter @navigate="onFooterNavigate" />

  <CartDrawer
    :open="cartOpen"
    @close="cartOpen = false"
    @checkout="cartOpen = false; checkoutOpen = true"
    @track-order="cartOpen = false; openTrack('')"
    @go-products="goProducts"
  />
  <CheckoutModal
    :open="checkoutOpen"
    @close="checkoutOpen = false"
    @track-order="(code) => { checkoutOpen = false; openTrack(code) }"
  />
  <TrackOrderModal
    :open="trackOpen"
    :initial-code="trackCode"
    @close="trackOpen = false"
  />
  <div v-if="toastMsg" class="toast" role="status">{{ toastMsg }}</div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import SiteHeader from './components/SiteHeader.vue'
import HeroSlider from './components/HeroSlider.vue'
import ProductsSection from './components/ProductsSection.vue'
import PhonesSection from './components/PhonesSection.vue'
import OperatorsSection from './components/OperatorsSection.vue'
import SiteFooter from './components/SiteFooter.vue'
import CartDrawer from './components/CartDrawer.vue'
import CheckoutModal from './components/CheckoutModal.vue'
import TrackOrderModal from './components/TrackOrderModal.vue'
import { toastMsg } from './data/cart.js'

const theme = ref('dark')
const category = ref('all')
const activeSection = ref('home')
const cartOpen = ref(false)
const checkoutOpen = ref(false)
const trackOpen = ref(false)
const trackCode = ref('')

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

function scrollToId(id) {
  const el = document.getElementById(id)
  if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

function selectCategory(key) {
  category.value = key
  activeSection.value = 'shop'
  scrollToId(key === 'phones' ? 'phones' : 'products')
}

function goHome() {
  activeSection.value = 'home'
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function goProducts() {
  activeSection.value = 'shop'
  scrollToId('products')
}

function goOperators() {
  activeSection.value = 'operators'
  scrollToId('operators')
}

function goPhones() {
  category.value = 'phones'
  activeSection.value = 'shop'
  scrollToId('phones')
}

function openTrack(code) {
  trackCode.value = code || ''
  trackOpen.value = true
}

function onFooterNavigate(where) {
  if (where === 'home') goHome()
  if (where === 'products') goProducts()
  if (where === 'top') {
    activeSection.value = 'shop'
    scrollToId('products')
  }
  if (where === 'best') {
    activeSection.value = 'shop'
    scrollToId('bestsellers')
  }
  if (where === 'operators') goOperators()
  if (where === 'phones') goPhones()
  if (where === 'track') openTrack('')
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
