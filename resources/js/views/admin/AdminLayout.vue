<template>
  <div class="admin-shell">
    <aside class="admin-sidebar" :class="{ open: drawerOpen }" aria-label="منوی پنل مدیریت">
      <div class="sidebar-brand">
        <a :href="link('/')" @click="drawerOpen = false">سیم‌پارت</a>
        <span>پنل مدیریت</span>
      </div>
      <nav class="sidebar-nav">
        <ul>
          <li v-for="item in navItems" :key="item.path">
            <a
              :href="link(item.path)"
              class="nav-link"
              :class="{ active: isActive(item.path), disabled: item.disabled }"
              :aria-disabled="item.disabled ? 'true' : undefined"
              @click="onNavClick($event, item)"
            >
              <span class="nav-icon" aria-hidden="true">{{ item.icon }}</span>
              <span class="nav-label">{{ item.label }}</span>
              <span v-if="item.disabled" class="nav-lock" title="دسترسی ندارید">⊘</span>
            </a>
          </li>
        </ul>
      </nav>
      <div class="sidebar-admin">
        <span class="sidebar-admin-name">{{ currentAdmin?.name || 'مدیر' }}</span>
        <span class="sidebar-admin-role">{{ currentAdmin ? roleLabel(currentAdmin.role) : '' }}</span>
      </div>
      <button type="button" class="sidebar-logout" @click="doLogout">خروج از حساب</button>
    </aside>

    <div v-if="drawerOpen" class="admin-overlay" @click="drawerOpen = false"></div>

    <div class="admin-main">
      <header class="admin-topbar">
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
        <span v-if="currentAdmin" class="admin-chip">
          {{ currentAdmin.name }}
          <span class="role-badge">{{ roleLabel(currentAdmin.role) }}</span>
        </span>
        <button type="button" class="theme-btn" aria-label="تغییر تم" @click="$emit('toggle-theme')">
          {{ theme === 'dark' ? '◐' : '◑' }}
        </button>
        <button v-if="currentAdmin" type="button" class="logout-btn" @click="doLogout">خروج</button>
      </header>

      <div class="admin-content">
        <slot />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { currentAdmin, adminLogout, canAdmin, roleLabel } from '../../data/admin.js'
import { go, link } from '../../router.js'

const props = defineProps({
  // Current admin path, e.g. '/admin', '/admin/orders'. Highlights the nav item.
  section: { type: String, default: '/admin' },
  theme: { type: String, default: 'dark' },
})

defineEmits(['toggle-theme'])

const drawerOpen = ref(false)

// Settings and active sessions are admin-only; other items are visible to every role (viewer sees
// them read-only — the section views enforce that via canAdmin).
const navItems = computed(() => {
  const all = [
    { path: '/admin', label: 'داشبورد', icon: '▦', perm: 'dashboard' },
    { path: '/admin/orders', label: 'سفارش‌ها', icon: '▤', perm: 'orders.view' },
    { path: '/admin/catalog', label: 'کاتالوگ', icon: '▧', perm: 'catalog.edit' },
    { path: '/admin/users', label: 'کاربرها', icon: '◉', perm: 'users.view' },
    { path: '/admin/groups', label: 'گروه‌های کاربری', icon: '◎', perm: 'users.view' },
    { path: '/admin/sessions', label: 'نشست‌های فعال', icon: '◷', perm: 'settings.edit' },
    { path: '/admin/tickets', label: 'تیکت‌ها', icon: '✉', perm: 'tickets.view' },
    { path: '/admin/wallet', label: 'کیف پول', icon: '▣', perm: 'wallet.view' },
    { path: '/admin/categories', label: 'دسته‌بندی‌ها', icon: '▚', perm: 'catalog.edit' },
    { path: '/admin/campaigns', label: 'کمپین‌ها', icon: '✦', perm: 'content.edit' },
    { path: '/admin/pages', label: 'صفحات', icon: '❏', perm: 'content.edit' },
    { path: '/admin/content', label: 'محتوا', icon: '✎', perm: 'content.edit' },
    { path: '/admin/settings', label: 'تنظیمات', icon: '⚙', perm: 'settings.edit' },
  ]
  return all.map((item) => {
    // Viewer is read-only everywhere but still sees every section.
    const isViewer = currentAdmin.value?.role === 'viewer'
    const allowed = isViewer ? true : canAdmin(item.perm)
    // Settings and active sessions are admin-only: hide them entirely for other roles.
    if ((item.path === '/admin/settings' || item.path === '/admin/sessions') && currentAdmin.value?.role !== 'admin') {
      return { ...item, hidden: true, disabled: true }
    }
    return { ...item, disabled: !allowed, hidden: false }
  }).filter((item) => !item.hidden)
})

function isActive(path) {
  if (path === '/admin') return props.section === '/admin'
  return props.section === path || props.section.startsWith(`${path}/`)
}

function onNavClick(event, item) {
  if (item.disabled) {
    event.preventDefault()
    return
  }
  drawerOpen.value = false
}

function doLogout() {
  adminLogout()
  drawerOpen.value = false
  go('/admin/login')
}
</script>

<style scoped>
.admin-shell {
  min-height: 100vh;
  background: var(--bg);
}

.admin-sidebar {
  position: fixed;
  top: 0;
  right: 0;
  bottom: 0;
  width: 264px;
  max-width: 85vw;
  z-index: 60;
  display: flex;
  flex-direction: column;
  background: var(--accent-grad);
  color: #fff;
  overflow-y: auto;
}

.sidebar-brand {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 20px 20px 14px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.2);
}

.sidebar-brand a {
  color: #fff;
  font-size: 22px;
  font-weight: 800;
  text-decoration: none;
}

.sidebar-brand span {
  color: #ffe9a8;
  font-size: 13px;
  font-weight: 700;
}

.sidebar-nav {
  flex: 1;
  padding: 12px 12px 20px;
}

.sidebar-nav ul {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.nav-link {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 10px;
  color: #fff;
  text-decoration: none;
  font-size: 14px;
  font-weight: 600;
  line-height: 1.7;
}

.nav-link:hover {
  background: rgba(255, 255, 255, 0.14);
}

.nav-link.active {
  background: rgba(255, 255, 255, 0.22);
  box-shadow: inset 3px 0 0 #ffe9a8;
}

.nav-link.disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.nav-link.disabled:hover {
  background: transparent;
}

.nav-icon {
  flex: none;
  width: 22px;
  text-align: center;
  font-size: 16px;
}

.nav-label {
  flex: 1;
}

.nav-lock {
  font-size: 12px;
}

.sidebar-admin {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 12px 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.2);
}

.sidebar-admin-name {
  font-size: 14px;
  font-weight: 800;
  color: #fff;
}

.sidebar-admin-role {
  font-size: 12px;
  color: #ffe9a8;
}

.sidebar-logout {
  margin: 0 12px 16px;
  background: transparent;
  color: #fff;
  border: 1px solid rgba(255, 255, 255, 0.45);
  border-radius: 10px;
  padding: 10px 12px;
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.sidebar-logout:hover {
  background: rgba(255, 255, 255, 0.14);
}

.admin-overlay {
  position: fixed;
  inset: 0;
  z-index: 55;
  background: rgba(0, 0, 0, 0.45);
}

.admin-main {
  margin-right: 264px;
  min-width: 0;
  min-height: 100vh;
  background: var(--bg);
}

.admin-topbar {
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
  backdrop-filter: blur(12px);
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

.admin-chip {
  display: flex;
  align-items: center;
  gap: 8px;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 999px;
  padding: 6px 8px 6px 14px;
  font-size: 13px;
  font-weight: 700;
  color: var(--text);
  white-space: nowrap;
}

.role-badge {
  background: var(--accent-grad);
  color: #fff;
  border-radius: 999px;
  padding: 2px 10px;
  font-size: 11px;
  font-weight: 800;
}

.theme-btn {
  background: transparent;
  border: 1px solid var(--border);
  border-radius: 10px;
  color: var(--text);
  font-size: 16px;
  line-height: 1;
  padding: 8px 10px;
  cursor: pointer;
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

.admin-content {
  padding: 20px;
  max-width: 1180px;
  margin-inline: auto;
}

@media (max-width: 768px) {
  .admin-sidebar {
    transform: translateX(105%);
    transition: transform 0.25s ease;
  }

  .admin-sidebar.open {
    transform: translateX(0);
  }

  .admin-main {
    margin-right: 0;
  }

  .hamburger {
    display: block;
  }

  .admin-content {
    padding: 16px 12px 24px;
  }

  .admin-chip {
    font-size: 12px;
  }

  .back-link {
    display: none;
  }
}
</style>
