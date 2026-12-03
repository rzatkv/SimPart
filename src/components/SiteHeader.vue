<template>
  <header class="site-header">
    <div class="container header-inner">
      <a class="logo" href="#" @click.prevent="$emit('go-home')">
        <span class="logo-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8">
            <rect x="6" y="2.5" width="12" height="19" rx="2.5" />
            <path d="M9.5 6.5h5M9.5 10h5" stroke-linecap="round" />
            <path d="M9 16.5h6" stroke-linecap="round" />
          </svg>
        </span>
        سیم‌پارت
      </a>

      <nav class="main-nav" aria-label="منوی اصلی">
        <button class="nav-link" :class="{ active: active === 'home' }" @click="$emit('go-home')">
          صفحه اصلی
        </button>
        <div class="nav-shop" :class="{ open: shopOpen }">
          <button
            class="nav-link"
            :class="{ active: active === 'shop' }"
            @click.stop="toggleShop"
            aria-haspopup="true"
            :aria-expanded="shopOpen"
          >
            فروشگاه
            <svg class="chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
              <path d="m6 9 6 6 6-6" />
            </svg>
          </button>
          <div v-if="shopOpen" class="shop-menu" role="menu">
            <button
              v-for="cat in categories"
              :key="cat.key"
              :class="{ selected: category === cat.key }"
              @click="pick(cat.key)"
            >
              <span>{{ cat.label }}</span>
              <span v-if="category === cat.key" class="tick">✓</span>
            </button>
          </div>
        </div>
        <button class="nav-link" @click="$emit('go-operators')">اپراتورها</button>
      </nav>

      <div class="header-actions">
        <button class="icon-btn" @click="$emit('toggle-theme')" :title="theme === 'dark' ? 'تم روشن' : 'تم تیره'" :aria-label="theme === 'dark' ? 'تم روشن' : 'تم تیره'">
          <svg v-if="theme === 'dark'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
          </svg>
          <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
          </svg>
        </button>
        <button class="icon-btn" title="سبد خرید" aria-label="سبد خرید">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="21" r="1" />
            <circle cx="19" cy="21" r="1" />
            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12" />
          </svg>
          <span class="cart-count">{{ faDigits(2) }}</span>
        </button>
        <button class="auth-btn">
          ورود <span class="auth-label-full">/ ثبت‌نام</span>
        </button>
        <button class="icon-btn hamburger" @click="mobileOpen = !mobileOpen" aria-label="منو">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M4 6h16M4 12h16M4 18h16" />
          </svg>
        </button>
      </div>
    </div>

    <div class="container mobile-menu" :class="{ open: mobileOpen }">
      <button class="nav-link" @click="go('home')">صفحه اصلی</button>
      <button class="nav-link" @click="go('shop')">فروشگاه</button>
      <div class="shop-cats">
        <button
          v-for="cat in categories"
          :key="cat.key"
          :class="{ selected: category === cat.key }"
          @click="pick(cat.key)"
        >
          {{ cat.label }}
        </button>
      </div>
      <button class="nav-link" @click="go('operators')">اپراتورها</button>
    </div>
  </header>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { CATEGORIES, faDigits } from '../data/store.js'

defineProps({
  theme: { type: String, default: 'dark' },
  category: { type: String, default: 'all' },
  active: { type: String, default: 'home' },
})

const emit = defineEmits(['toggle-theme', 'select-category', 'go-home', 'go-products', 'go-operators'])

const categories = CATEGORIES
const shopOpen = ref(false)
const mobileOpen = ref(false)

function toggleShop() {
  shopOpen.value = !shopOpen.value
}

function pick(key) {
  shopOpen.value = false
  mobileOpen.value = false
  emit('select-category', key)
}

function go(where) {
  mobileOpen.value = false
  shopOpen.value = false
  if (where === 'home') emit('go-home')
  if (where === 'shop') emit('go-products')
  if (where === 'operators') emit('go-operators')
}

function onDocClick() {
  shopOpen.value = false
}

function onKey(e) {
  if (e.key === 'Escape') shopOpen.value = false
}

onMounted(() => {
  document.addEventListener('click', onDocClick)
  document.addEventListener('keydown', onKey)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', onDocClick)
  document.removeEventListener('keydown', onKey)
})
</script>
