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
  />
  <main>
    <HeroSlider @cta="selectCategory" />
    <ProductsSection :category="category" @clear-filter="category = 'all'" />
    <OperatorsSection />
  </main>
  <SiteFooter @navigate="onFooterNavigate" />
</template>

<script setup>
import { ref, onMounted } from 'vue'
import SiteHeader from './components/SiteHeader.vue'
import HeroSlider from './components/HeroSlider.vue'
import ProductsSection from './components/ProductsSection.vue'
import OperatorsSection from './components/OperatorsSection.vue'
import SiteFooter from './components/SiteFooter.vue'

const theme = ref('dark')
const category = ref('all')
const activeSection = ref('home')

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
  scrollToId('products')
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
