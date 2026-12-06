<template>
  <div class="panel-shell">
    <aside class="panel-sidebar" :class="{ open: drawerOpen }" aria-label="منوی پنل کاربری">
      <div class="sidebar-brand">
        <a :href="link('/')" @click="drawerOpen = false">سیم‌پارت</a>
        <span>پنل کاربری</span>
      </div>
      <nav class="sidebar-nav">
        <div v-for="(group, gi) in PANEL_NAV" :key="gi" class="nav-group">
          <h3 v-if="group.title" class="nav-group-title">{{ group.title }}</h3>
          <ul>
            <li v-for="item in group.items" :key="item.path">
              <a
                :href="link(item.path)"
                class="nav-link"
                :class="{ active: isActive(item.path) }"
                @click="drawerOpen = false"
              >
                {{ item.label }}
              </a>
            </li>
          </ul>
        </div>
      </nav>
      <button v-if="currentUser" type="button" class="sidebar-logout" @click="doLogout">
        خروج از حساب
      </button>
    </aside>

    <div v-if="drawerOpen" class="panel-overlay" @click="drawerOpen = false"></div>

    <div class="panel-main">
      <header class="panel-topbar">
        <button
          type="button"
          class="hamburger"
          aria-label="باز کردن منو"
          @click="drawerOpen = true"
        >
          ☰
        </button>
        <a :href="link('/')" class="back-link">→ بازگشت به سایت</a>
        <span class="topbar-spacer"></span>
        <span class="wallet-chip" title="موجودی کیف پول">
          کیف پول: {{ faPrice(walletBalance) }} تومان
        </span>
        <span v-if="currentUser" class="user-name">{{ currentUser.name }}</span>
        <button v-if="currentUser" type="button" class="logout-btn" @click="doLogout">
          خروج
        </button>
      </header>

      <div v-if="!currentUser" class="panel-empty">
        <h2>برای دیدن پنل کاربری وارد شوید</h2>
        <p>پنل کاربری فقط برای کاربران واردشده در دسترس است.</p>
        <a :href="link('/login')" class="primary-btn">ورود / ثبت‌نام</a>
      </div>

      <div v-else class="panel-content">
        <slot />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { currentUser, logout } from '../../data/auth.js'
import { go, link } from '../../router.js'
import { faPrice } from '../../data/store.js'
import { PANEL_NAV } from './nav.js'

const props = defineProps({
  // Current panel path, e.g. '/panel', '/panel/profile', '/panel/orders'.
  // Used only to highlight the matching sidebar item.
  section: { type: String, default: '/panel' },
})

const drawerOpen = ref(false)

// Wallet balance: localStorage `simpart-wallet` — either a plain number or
// { cash, gift }. Nothing stored yet means ۰ تومان (never a made-up number).
const walletBalance = computed(() => {
  try {
    const raw = localStorage.getItem('simpart-wallet')
    if (!raw) return 0
    const parsed = JSON.parse(raw)
    if (typeof parsed === 'number' && Number.isFinite(parsed)) return parsed
    if (parsed && typeof parsed === 'object') {
      return Number(parsed.cash || 0) + Number(parsed.gift || 0)
    }
    return 0
  } catch {
    return 0
  }
})

function isActive(path) {
  return props.section === path
}

function doLogout() {
  logout()
  drawerOpen.value = false
  go('/login')
}
</script>

<style scoped>
.panel-shell {
  min-height: 60vh;
}

.panel-sidebar {
  position: fixed;
  top: 0;
  right: 0;
  bottom: 0;
  width: 264px;
  max-width: 85vw;
  z-index: 60;
  display: flex;
  flex-direction: column;
  background: #0f4c5c;
  color: #fff;
  overflow-y: auto;
}

.sidebar-brand {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 20px 20px 14px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.16);
}

.sidebar-brand a {
  color: #fff;
  font-size: 22px;
  font-weight: 800;
  text-decoration: none;
}

.sidebar-brand span {
  color: var(--rond-yellow, #ffcb08);
  font-size: 13px;
  font-weight: 700;
}

.sidebar-nav {
  flex: 1;
  padding: 12px 12px 20px;
}

.nav-group {
  margin-bottom: 14px;
}

.nav-group-title {
  margin: 10px 8px 6px;
  color: var(--rond-yellow, #ffcb08);
  font-size: 13px;
  font-weight: 800;
}

.nav-group ul {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.nav-link {
  display: block;
  padding: 9px 12px;
  border-radius: 10px;
  color: #fff;
  text-decoration: none;
  font-size: 14px;
  font-weight: 600;
  line-height: 1.7;
}

.nav-link:hover {
  background: rgba(255, 255, 255, 0.12);
}

.nav-link.active {
  background: rgba(255, 203, 8, 0.22);
  color: #fff;
  box-shadow: inset 3px 0 0 var(--rond-yellow, #ffcb08);
}

.sidebar-logout {
  margin: 0 12px 16px;
  background: transparent;
  color: #fff;
  border: 1px solid rgba(255, 255, 255, 0.4);
  border-radius: 10px;
  padding: 10px 12px;
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.sidebar-logout:hover {
  background: rgba(255, 255, 255, 0.12);
}

.panel-overlay {
  position: fixed;
  inset: 0;
  z-index: 55;
  background: rgba(0, 0, 0, 0.45);
}

.panel-main {
  margin-right: 264px;
  min-width: 0;
  min-height: 60vh;
  background: var(--bg);
}

.panel-topbar {
  position: sticky;
  top: 0;
  z-index: 40;
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  padding: 12px 20px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
}

.hamburger {
  display: none;
  background: transparent;
  border: 1px solid var(--border);
  border-radius: 10px;
  color: var(--text);
  font-size: 18px;
  line-height: 1;
  padding: 8px 11px;
  cursor: pointer;
}

.back-link {
  color: var(--text);
  font-size: 14px;
  font-weight: 700;
  text-decoration: none;
}

.back-link:hover {
  text-decoration: underline;
}

.topbar-spacer {
  flex: 1;
}

.wallet-chip {
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 999px;
  padding: 6px 14px;
  font-size: 13px;
  font-weight: 700;
  color: var(--text);
  white-space: nowrap;
}

.user-name {
  font-size: 14px;
  font-weight: 700;
  color: var(--text);
  max-width: 180px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.logout-btn {
  background: transparent;
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 7px 14px;
  font-family: inherit;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}

.panel-content {
  padding: 20px;
  max-width: 1080px;
  margin-inline: auto;
}

.panel-empty {
  max-width: 480px;
  margin: 64px auto;
  padding: 32px 24px;
  text-align: center;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
}

.panel-empty h2 {
  margin: 0 0 8px;
  font-size: 20px;
  color: var(--text);
}

.panel-empty p {
  margin: 0 0 20px;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.9;
}

.primary-btn {
  display: inline-block;
  background: #0f4c5c;
  color: #fff;
  font-weight: 700;
  font-size: 15px;
  border: none;
  border-radius: 12px;
  padding: 12px 24px;
  text-decoration: none;
  cursor: pointer;
}

@media (max-width: 860px) {
  .panel-sidebar {
    transform: translateX(105%);
    transition: transform 0.25s ease;
  }

  .panel-sidebar.open {
    transform: translateX(0);
  }

  .panel-main {
    margin-right: 0;
  }

  .hamburger {
    display: block;
  }

  .panel-content {
    padding: 16px 12px 24px;
  }

  .user-name {
    display: none;
  }

  .wallet-chip {
    font-size: 12px;
    padding: 6px 10px;
  }
}
</style>
