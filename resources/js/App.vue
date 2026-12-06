<template>
  <AdminLogin v-if="route.name === 'admin-login'" />
  <AdminOrderLabel v-else-if="route.name === 'admin-label'" :code="route.params.code" />
  <template v-else-if="route.name === 'admin-builder'">
    <AdminLayout section="/admin/pages" :theme="theme" @toggle-theme="toggleTheme">
      <AdminPageBuilder :page-id="route.params.pageId" />
    </AdminLayout>
  </template>
  <template v-else-if="route.name === 'admin'">
    <AdminLayout :section="adminPath" :theme="theme" @toggle-theme="toggleTheme">
      <component :is="adminComponent" />
    </AdminLayout>
  </template>
  <template v-else>
  <SiteHeader
    :theme="theme"
    @toggle-theme="toggleTheme"
    @open-cart="cartOpen = true"
    @track-order="openTrack('')"
  />
  <main>
    <template v-if="route.name === 'panel'">
      <!-- PanelDashboard / PanelProfile / PanelContacts wrap themselves in
           PanelLayout; the other section views are plain sections, so App
           wraps them in PanelLayout here. -->
      <component :is="panelComponent" v-if="panelSelfContained" v-bind="panelProps" @track-order="openTrack" />
      <PanelLayout v-else :section="panelPath">
        <component :is="panelComponent" @track-order="openTrack" />
      </PanelLayout>
    </template>
    <component v-else :is="viewComponent" v-bind="viewProps" @track-order="openTrack" />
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
  <InstallBanner />
  </template>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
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
import AuthView from './views/AuthView.vue'
import PanelLayout from './views/panel/PanelLayout.vue'
import PanelDashboard from './views/panel/PanelDashboard.vue'
import PanelProfile from './views/panel/PanelProfile.vue'
import PanelContacts from './views/panel/PanelContacts.vue'
import PanelOrders from './views/panel/PanelOrders.vue'
import PanelAddresses from './views/panel/PanelAddresses.vue'
import PanelBookmarks from './views/panel/PanelBookmarks.vue'
import PanelMessages from './views/panel/PanelMessages.vue'
import PanelTickets from './views/panel/PanelTickets.vue'
import PanelVisits from './views/panel/PanelVisits.vue'
import PanelWallet from './views/panel/PanelWallet.vue'
import PanelNotifications from './views/panel/PanelNotifications.vue'
import PanelSessions from './views/panel/PanelSessions.vue'
import AdminLogin from './views/admin/AdminLogin.vue'
import AdminLayout from './views/admin/AdminLayout.vue'
import AdminDashboard from './views/admin/AdminDashboard.vue'
import AdminOrders from './views/admin/AdminOrders.vue'
import AdminCatalog from './views/admin/AdminCatalog.vue'
import AdminUsers from './views/admin/AdminUsers.vue'
import AdminTickets from './views/admin/AdminTickets.vue'
import AdminWallet from './views/admin/AdminWallet.vue'
import AdminContent from './views/admin/AdminContent.vue'
import AdminSettings from './views/admin/AdminSettings.vue'
import AdminOrderLabel from './views/admin/AdminOrderLabel.vue'
import AdminCategories from './views/admin/AdminCategories.vue'
import AdminCampaigns from './views/admin/AdminCampaigns.vue'
import AdminPages from './views/admin/AdminPages.vue'
import AdminGroups from './views/admin/AdminGroups.vue'
import AdminSessions from './views/admin/AdminSessions.vue'
import AdminPageBuilder from './views/admin/AdminPageBuilder.vue'
import LandingPageView from './views/LandingPageView.vue'
import InstallBanner from './components/InstallBanner.vue'
import { route, go, syncRoute } from './router.js'
import { toastMsg } from './data/cart.js'
import { getStoredAdmin } from './data/admin.js'

// Inertia props from the Laravel catch-all (routes/web.php): the
// server resolves the URL to { routeName, params, path } and App
// keeps the shared `route` ref (router.js) in sync so the header,
// label and landing views — which read route.value — keep working.
const props = defineProps({
  routeName: { type: String, default: 'home' },
  params: { type: Object, default: () => ({}) },
  path: { type: String, default: '/' },
})
watch(
  () => [props.routeName, props.params, props.path],
  () => syncRoute(props.routeName, props.params || {}, props.path || '/'),
  { immediate: true },
)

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
  login: AuthView,
  landing: LandingPageView,
}

// Buyer-only panel (no listing/ad-posting, no tariffs, no store creation).
// Dashboard / profile / contacts wrap themselves in PanelLayout;
// the rest are plain sections wrapped by App.vue (see template).
const PANEL_SECTIONS = {
  '': PanelDashboard,
  profile: PanelProfile,
  'change-password': PanelProfile,
  contacts: PanelContacts,
  orders: PanelOrders,
  addresses: PanelAddresses,
  bookmarks: PanelBookmarks,
  messages: PanelMessages,
  tickets: PanelTickets,
  visits: PanelVisits,
  wallet: PanelWallet,
  notifications: PanelNotifications,
  sessions: PanelSessions,
}

const PANEL_SELF_CONTAINED = new Set(['', 'profile', 'change-password', 'contacts'])

const panelSection = computed(() => route.value.params.section || '')
const panelComponent = computed(() => PANEL_SECTIONS[panelSection.value] || PanelDashboard)
const panelSelfContained = computed(() => PANEL_SELF_CONTAINED.has(panelSection.value))
const panelPath = computed(() => (panelSection.value ? `/panel/${panelSection.value}` : '/panel'))
const panelProps = computed(() => {
  if (panelSection.value === 'profile' || panelSection.value === 'change-password') {
    return { section: panelSection.value }
  }
  return {}
})

const viewComponent = computed(() => viewMap[route.value.name] || HomeView)

// Admin panel mount (FE-SHELL owns the mount only; section views belong to
// FE-DASH / FE-OPS / FE-SUPPORT).
const ADMIN_SECTIONS = {
  '': AdminDashboard,
  orders: AdminOrders,
  catalog: AdminCatalog,
  users: AdminUsers,
  groups: AdminGroups,
  sessions: AdminSessions,
  tickets: AdminTickets,
  wallet: AdminWallet,
  categories: AdminCategories,
  campaigns: AdminCampaigns,
  pages: AdminPages,
  content: AdminContent,
  settings: AdminSettings,
}

const adminSection = computed(() => route.value.params.section || '')
const adminComponent = computed(() => ADMIN_SECTIONS[adminSection.value] || AdminDashboard)
const adminPath = computed(() => (adminSection.value ? `/admin/${adminSection.value}` : '/admin'))

// Admin login gate: /admin* without a stored admin session → /admin/login.
function enforceAdminGate() {
  if ((route.value.name === 'admin' || route.value.name === 'admin-label' || route.value.name === 'admin-builder') && !getStoredAdmin()) {
    go('/admin/login')
  }
}
watch(() => route.value.name, enforceAdminGate)
onMounted(enforceAdminGate)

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
