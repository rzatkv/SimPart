<template>
  <header class="site-header">
    <div class="container header-inner">
      <a class="logo" :href="link('/')" @click.prevent="go('/')">
        <SimPartLogo />
      </a>

      <nav class="main-nav" aria-label="منوی اصلی">
        <a class="nav-link" :class="{ active: route.name === 'home' }" :href="link('/')" @click.prevent="go('/')">
          صفحه اصلی
        </a>
        <a class="nav-link" :class="{ active: route.name === 'sim' }" :href="link('/sim')" @click.prevent="go('/sim')">
          سیم‌کارت
        </a>
        <a class="nav-link nav-secondary" :class="{ active: route.name === 'landline' }" :href="link('/landline')" @click.prevent="go('/landline')">
          تلفن ثابت
        </a>
        <a class="nav-link nav-secondary" :class="{ active: route.name === 'domain' }" :href="link('/domain')" @click.prevent="go('/domain')">
          دامنه
        </a>
        <div class="nav-shop" :class="{ open: catOpen }">
          <button
            class="nav-link"
            :class="{ active: route.name === 'sim' || route.name === 'phones' || route.name === 'accessories' }"
            @click.stop="catOpen = !catOpen"
            aria-haspopup="true"
            :aria-expanded="catOpen"
          >
            دسته‌بندی
            <svg class="chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
              <path d="m6 9 6 6 6-6" />
            </svg>
          </button>
          <div v-if="catOpen" class="shop-menu mega-menu" role="menu">
            <div class="mega-col">
              <h5>سیم‌کارت بر اساس اپراتور</h5>
              <a
                v-for="op in OPERATORS"
                :key="op.key"
                :href="link(`/sim/${op.key}`)"
                @click.prevent="pick(`/sim/${op.key}`)"
              >
                <span class="op-dot" :style="{ background: op.color }"></span>
                {{ op.name }}
              </a>
            </div>
            <div class="mega-col">
              <h5>دسته‌های فروشگاه</h5>
              <a :href="link('/phones')" @click.prevent="pick('/phones')">گوشی موبایل</a>
              <a :href="link('/accessories')" @click.prevent="pick('/accessories')">لوازم جانبی</a>
              <a :href="link('/landline')" @click.prevent="pick('/landline')">تلفن ثابت</a>
              <a :href="link('/domain')" @click.prevent="pick('/domain')">دامنه</a>
            </div>
            <div class="mega-col">
              <h5>نوع سیم‌کارت</h5>
              <a :href="link('/sim')" @click.prevent="pick('/sim')">سیم‌کارت رند</a>
              <a :href="link('/sim')" @click.prevent="pick('/sim')">سیم‌کارت دائمی</a>
              <a :href="link('/sim')" @click.prevent="pick('/sim')">سیم‌کارت اعتباری</a>
              <a :href="link('/pricing')" @click.prevent="pick('/pricing')">قیمت‌گذاری سیم‌کارت</a>
              <a :href="link('/detector')" @click.prevent="pick('/detector')">تشخیص نوع رند</a>
            </div>
          </div>
        </div>
        <a class="nav-link nav-secondary" :class="{ active: route.name === 'pricing' }" :href="link('/pricing')" @click.prevent="go('/pricing')">
          قیمت‌گذاری سیم‌کارت
        </a>
        <a class="nav-link nav-secondary" :class="{ active: route.name === 'detector' }" :href="link('/detector')" @click.prevent="go('/detector')">
          تشخیص نوع رند
        </a>
        <a class="nav-link" :class="{ active: route.name === 'blog' || route.name === 'blog-article' }" :href="link('/blog')" @click.prevent="go('/blog')">
          اخبار
        </a>
        <a class="nav-link" :class="{ active: route.name === 'post-ad' }" :href="link('/post-ad')" @click.prevent="go('/post-ad')">
          ثبت آگهی
        </a>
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
        <button class="icon-btn" title="سبد خرید" aria-label="سبد خرید" @click="$emit('open-cart')">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="21" r="1" />
            <circle cx="19" cy="21" r="1" />
            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12" />
          </svg>
          <span v-if="cartCount > 0" class="cart-count">{{ faDigits(cartCount) }}</span>
        </button>
        <button class="track-btn" @click="$emit('track-order')">پیگیری سفارش</button>
        <template v-if="currentUser">
          <span class="user-chip" :title="currentUser.mobile">{{ currentUser.name }}</span>
          <button class="logout-btn" @click="onLogout">خروج</button>
        </template>
        <button v-else class="auth-btn" @click="go('/login')">
          ورود <span class="auth-label-full">/ ثبت‌نام</span>
        </button>
        <button class="icon-btn hamburger" @click="mobileOpen = !mobileOpen" aria-label="منو" :aria-expanded="mobileOpen">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <path d="M4 6h16M4 12h16M4 18h16" />
          </svg>
        </button>
      </div>
    </div>

    <div class="container mobile-menu" :class="{ open: mobileOpen }">
      <a class="nav-link" :href="link('/')" @click.prevent="go('/'); mobileOpen = false">صفحه اصلی</a>
      <a class="nav-link" :href="link('/sim')" @click.prevent="go('/sim'); mobileOpen = false">سیم‌کارت</a>
      <div class="mobile-group">
        <span class="mobile-group-title">سیم‌کارت بر اساس اپراتور</span>
        <a
          v-for="op in OPERATORS"
          :key="op.key"
          class="mobile-sub"
          :href="link(`/sim/${op.key}`)"
          @click.prevent="pick(`/sim/${op.key}`)"
        >
          {{ op.name }}
        </a>
      </div>
      <a class="nav-link" :href="link('/phones')" @click.prevent="go('/phones'); mobileOpen = false">گوشی موبایل</a>
      <a class="nav-link" :href="link('/accessories')" @click.prevent="go('/accessories'); mobileOpen = false">لوازم جانبی</a>
      <a class="nav-link" :href="link('/landline')" @click.prevent="go('/landline'); mobileOpen = false">تلفن ثابت</a>
      <a class="nav-link" :href="link('/domain')" @click.prevent="go('/domain'); mobileOpen = false">دامنه</a>
      <a class="nav-link" :href="link('/pricing')" @click.prevent="go('/pricing'); mobileOpen = false">قیمت‌گذاری سیم‌کارت</a>
      <a class="nav-link" :href="link('/detector')" @click.prevent="go('/detector'); mobileOpen = false">تشخیص نوع رند</a>
      <a class="nav-link" :href="link('/blog')" @click.prevent="go('/blog'); mobileOpen = false">اخبار</a>
      <a class="nav-link" :href="link('/post-ad')" @click.prevent="go('/post-ad'); mobileOpen = false">ثبت آگهی</a>
      <a v-if="!currentUser" class="nav-link" :href="link('/login')" @click.prevent="go('/login'); mobileOpen = false">ورود / ثبت‌نام</a>
      <button class="nav-link" @click="mobileOpen = false; $emit('track-order')">پیگیری سفارش</button>
    </div>
  </header>
</template>

<script setup>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue'
import { OPERATORS, faDigits } from '../data/store.js'
import { cartCount } from '../data/cart.js'
import { currentUser, logout } from '../data/auth.js'
import { route, go, link } from '../router.js'
import SimPartLogo from './SimPartLogo.vue'

defineProps({
  theme: { type: String, default: 'dark' },
})

defineEmits(['toggle-theme', 'open-cart', 'track-order'])

const catOpen = ref(false)
const mobileOpen = ref(false)

function pick(path) {
  catOpen.value = false
  mobileOpen.value = false
  go(path)
}

function onLogout() {
  logout()
  mobileOpen.value = false
  go('/')
}

function onDocClick() {
  catOpen.value = false
}

function onKey(e) {
  if (e.key === 'Escape') {
    catOpen.value = false
    mobileOpen.value = false
  }
}

// Close the dropdown whenever the route changes.
watch(() => route.value.path, () => {
  catOpen.value = false
  mobileOpen.value = false
})

onMounted(() => {
  document.addEventListener('click', onDocClick)
  document.addEventListener('keydown', onKey)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', onDocClick)
  document.removeEventListener('keydown', onKey)
})
</script>

<style scoped>
/* Rond-like mega-menu (3 columns) — overrides the narrow global .shop-menu */
.mega-menu {
  display: flex;
  gap: 8px;
  min-width: 560px;
  max-width: calc(100vw - 32px);
  padding: 14px;
}
.mega-col {
  flex: 1;
  min-width: 0;
  display: grid;
  gap: 2px;
  align-content: start;
}
.mega-col h5 {
  margin: 0 0 6px;
  padding: 0 10px 6px;
  font-size: 13px;
  font-weight: 800;
  color: var(--muted);
  border-bottom: 1px solid var(--border);
}
.mega-col a {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
  border-radius: 9px;
  color: var(--text);
  font-size: 14px;
  font-weight: 500;
  white-space: nowrap;
}
.mega-col a:hover {
  background: var(--chip-bg);
  color: var(--accent-a);
}
.op-dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
  flex: none;
}

.user-chip {
  max-width: 130px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  padding: 8px 12px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-size: 13.5px;
  font-weight: 700;
}
.logout-btn {
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 9px 14px;
  background: var(--surface);
  color: var(--muted);
  font-size: 13.5px;
  font-weight: 700;
  white-space: nowrap;
}
.logout-btn:hover {
  background: var(--surface-strong);
  color: var(--text);
}

.mobile-group { padding: 2px 6px 6px; }
.mobile-group-title {
  display: block;
  padding: 8px 6px 4px;
  font-size: 13px;
  font-weight: 800;
  color: var(--muted);
}
.mobile-sub {
  display: block;
  padding: 7px 16px;
  color: var(--muted);
  font-size: 14px;
}
.mobile-sub:hover { color: var(--accent-a); }

/* The full nav is wide: hide secondary links first so nothing overflows. */
@media (max-width: 1180px) {
  .nav-secondary { display: none; }
  .main-nav .nav-link { padding: 9px 9px; font-size: 14px; }
}
@media (max-width: 900px) {
  .mega-menu { min-width: 480px; }
}
@media (max-width: 768px) {
  .mega-menu { display: none; }
  .user-chip { max-width: 90px; }
}
</style>
