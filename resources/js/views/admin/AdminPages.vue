<template>
  <div class="admin-pages">
    <div class="pages-head">
      <h2>صفحات فرود</h2>
      <button v-if="canEdit" type="button" class="btn btn-primary" @click="go('/admin/pages/new')">+ صفحه جدید</button>
    </div>
    <p v-if="!canEdit" class="perm-note">نقش شما فقط مشاهده است — ویرایش صفحات برای مدیر و مدیر محتوا فعال است.</p>

    <div class="card">
      <table class="pages-table">
        <thead>
          <tr>
            <th>عنوان</th>
            <th>نشانی</th>
            <th>وضعیت</th>
            <th>تاریخ ویرایش</th>
            <th>عملیات</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="p in pages" :key="p.id">
            <td>{{ p.title }}</td>
            <td dir="ltr">/p/{{ p.slug }}</td>
            <td>
              <span class="status-badge" :class="p.status">{{ p.status === 'published' ? 'منتشر شده' : 'پیش‌نویس' }}</span>
            </td>
            <td>{{ faDate(p.updatedAt) }}</td>
            <td class="row-actions">
              <a :href="link(`/p/${p.slug}`)" class="mini-btn" target="_blank">مشاهده</a>
              <template v-if="canEdit">
                <a :href="link(`/admin/pages/${p.id}`)" class="mini-btn">ویرایش</a>
                <button v-if="p.status !== 'published'" type="button" class="mini-btn" @click="togglePublish(p)">انتشار</button>
                <button v-else type="button" class="mini-btn" @click="togglePublish(p)">لغو انتشار</button>
                <button v-if="confirmDeleteId !== p.id" type="button" class="mini-btn danger" @click="confirmDeleteId = p.id">حذف</button>
                <template v-else>
                  <button type="button" class="mini-btn danger" @click="doDelete(p.id)">تایید حذف؟</button>
                  <button type="button" class="mini-btn" @click="confirmDeleteId = null">انصراف</button>
                </template>
              </template>
            </td>
          </tr>
          <tr v-if="pages.length === 0">
            <td colspan="5" class="empty-cell">هنوز صفحه‌ای ساخته نشده است.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Homepage sections editor -->
    <div class="pages-head home-head">
      <h2>بخش‌های صفحه اصلی</h2>
      <span class="home-note">این بخش‌ها بعد از اسلایدر اصلی در صفحه خانه نمایش داده می‌شوند.</span>
    </div>

    <div class="card home-editor">
      <!-- hero slides order -->
      <section class="home-section">
        <h3>ترتیب اسلایدهای اصلی</h3>
        <p class="section-note">اسلایدها همان اسلایدهای بالای صفحه خانه هستند؛ با دکمه‌های بالا/پایین ترتیب نمایش را تغییر دهید.</p>
        <ul class="slides-list">
          <li v-for="(slide, i) in slides" :key="slide.id || i" class="slide-row">
            <span class="slide-order">{{ faDigits(i + 1) }}</span>
            <span class="slide-title">{{ slide.title }}</span>
            <span class="slide-badge">{{ slide.badge }}</span>
            <span class="slide-spacer"></span>
            <button type="button" class="mini-btn" :disabled="i === 0 || !canEdit" @click="moveSlide(i, -1)">↑</button>
            <button type="button" class="mini-btn" :disabled="i === slides.length - 1 || !canEdit" @click="moveSlide(i, 1)">↓</button>
          </li>
        </ul>
      </section>

      <!-- VITRIN featured SIMs -->
      <section class="home-section">
        <h3>سیم‌کارت‌های ویژه ویترین</h3>
        <p class="section-note">سیم‌کارت‌های انتخاب‌شده در ویترین صفحه اصلی نمایش داده می‌شوند. اگر چیزی انتخاب نکنید، ۸ سیم‌کارت اول نمایش داده می‌شود.</p>
        <div class="pick-grid">
          <label v-for="p in PRODUCTS" :key="p.id" class="check-row">
            <input type="checkbox" :checked="vitrinIds.includes(String(p.id))" :disabled="!canEdit" @change="toggleVitrin(p.id)" />
            <span dir="ltr">{{ faDigits(p.number) }}</span>
            <span class="pick-op">{{ operatorByKey(p.operator).name }}</span>
          </label>
        </div>
      </section>

      <!-- banners -->
      <section class="home-section">
        <h3>بنرهای صفحه اصلی</h3>
        <div v-if="bannerBlocks.length === 0" class="empty-cell">بنری اضافه نشده است.</div>
        <div v-for="(b, i) in bannerBlocks" :key="b.id" class="banner-row">
          <span class="banner-color" :style="{ background: b.props.bg || '#01455f' }"></span>
          <div class="banner-text">
            <b>{{ b.props.title }}</b>
            <span>{{ b.props.text }}</span>
          </div>
          <button v-if="canEdit" type="button" class="mini-btn danger" @click="removeBanner(i)">حذف</button>
        </div>
        <div v-if="canEdit" class="banner-add">
          <input v-model="newBanner.title" type="text" placeholder="عنوان بنر" aria-label="عنوان بنر" />
          <input v-model="newBanner.text" type="text" placeholder="متن بنر" aria-label="متن بنر" />
          <input v-model="newBanner.bg" type="color" aria-label="رنگ بنر" />
          <button type="button" class="btn btn-outline" @click="addBanner">افزودن بنر</button>
        </div>
      </section>

      <!-- toggles -->
      <section class="home-section">
        <h3>بخش‌های نمایشی</h3>
        <label class="toggle-row">
          <input type="checkbox" :checked="hasBlock('featured-sellers')" :disabled="!canEdit" @change="toggleHomeBlock('featured-sellers', { title: 'فروشندگان ویژه', sellerIds: [] })" />
          نمایش فروشندگان ویژه
        </label>
        <label class="toggle-row">
          <input type="checkbox" :checked="hasBlock('product-grid', 'packs')" :disabled="!canEdit" @change="toggleHomeBlock('product-grid', { title: 'سیم‌پک‌ها', source: 'packs', productIds: [], limit: 6 })" />
          نمایش سیم‌پک‌ها
        </label>
        <label class="toggle-row">
          <input type="checkbox" :checked="hasBlock('blog-list')" :disabled="!canEdit" @change="toggleHomeBlock('blog-list', { title: 'از وبلاگ سیم‌پارت', limit: 3 })" />
          نمایش پیش‌نمایش وبلاگ
        </label>
      </section>

      <p v-if="homeSaved" class="home-saved">تغییرات صفحه اصلی ذخیره شد.</p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { listPages, deletePage, publishPage, unpublishPage, getHomepageBlocks, saveHomepageBlocks, createBlock } from '../../data/landing.js'
import { listAdminSlides } from '../../data/admin.js'
import { canAdmin } from '../../data/admin.js'
import { PRODUCTS, operatorByKey, faDigits } from '../../data/store.js'
import { go, link } from '../../router.js'

const canEdit = canAdmin('content.edit')

const pages = ref([])
const confirmDeleteId = ref(null)
const slides = ref([])
const homeBlocks = ref([])
const newBanner = ref({ title: '', text: '', bg: '#01455f' })
const homeSaved = ref(false)
let homeSavedTimer = null

function faDate(iso) {
  if (!iso) return '—'
  const d = new Date(iso)
  if (Number.isNaN(d.getTime())) return '—'
  return d.toLocaleDateString('fa-IR')
}

function refreshPages() {
  pages.value = listPages()
}

function togglePublish(p) {
  if (p.status === 'published') unpublishPage(p.id)
  else publishPage(p.id)
  refreshPages()
}

function doDelete(id) {
  deletePage(id)
  confirmDeleteId.value = null
  refreshPages()
}

// ---- homepage blocks ----
function loadHome() {
  homeBlocks.value = getHomepageBlocks()
  slides.value = listAdminSlides()
}

function persistHome() {
  saveHomepageBlocks(homeBlocks.value)
  homeSaved.value = true
  clearTimeout(homeSavedTimer)
  homeSavedTimer = setTimeout(() => {
    homeSaved.value = false
  }, 2500)
}

function findBlock(type, source) {
  return homeBlocks.value.find((b) => b.type === type && (source === undefined || b.props?.source === source))
}
function hasBlock(type, source) {
  return Boolean(findBlock(type, source))
}
function toggleHomeBlock(type, defaults) {
  const existing = findBlock(type, defaults.source)
  if (existing) {
    homeBlocks.value = homeBlocks.value.filter((b) => b !== existing)
  } else {
    const block = createBlock(type)
    block.props = { ...block.props, ...defaults }
    homeBlocks.value = [...homeBlocks.value, block]
  }
  persistHome()
}

// VITRIN: a sim-showcase block in the homepage blocks holds the selection.
const vitrinIds = ref([])
function syncVitrin() {
  const block = findBlock('sim-showcase')
  vitrinIds.value = block && Array.isArray(block.props?.productIds) ? block.props.productIds.map(String) : []
}
function toggleVitrin(id) {
  const idStr = String(id)
  let block = findBlock('sim-showcase')
  if (!block) {
    block = createBlock('sim-showcase')
    block.props = { ...block.props, title: 'ویترین سیم‌کارت', operator: 'all', productIds: [], limit: 8 }
    homeBlocks.value = [...homeBlocks.value, block]
  }
  const list = Array.isArray(block.props.productIds) ? [...block.props.productIds] : []
  const i = list.map(String).indexOf(idStr)
  if (i >= 0) list.splice(i, 1)
  else list.push(id)
  block.props.productIds = list
  vitrinIds.value = list.map(String)
  persistHome()
}

// Banners: banner blocks in the homepage blocks.
const bannerBlocks = ref([])
function syncBanners() {
  bannerBlocks.value = homeBlocks.value.filter((b) => b.type === 'banner')
}
function addBanner() {
  const title = newBanner.value.title.trim()
  if (!title) return
  const block = createBlock('banner')
  block.props = {
    ...block.props,
    title,
    text: newBanner.value.text.trim(),
    bg: newBanner.value.bg || '#01455f',
    textColor: '#ffffff',
    ctaText: 'مشاهده',
    link: '/sim',
  }
  homeBlocks.value = [...homeBlocks.value, block]
  newBanner.value = { title: '', text: '', bg: '#01455f' }
  syncBanners()
  persistHome()
}
function removeBanner(i) {
  const block = bannerBlocks.value[i]
  if (!block) return
  homeBlocks.value = homeBlocks.value.filter((b) => b !== block)
  syncBanners()
  persistHome()
}

// Hero slides order. admin.js exposes listAdminSlides/saveAdminSlide, but
// saveAdminSlide upserts in place and cannot change the array order, so the
// reorder is written to the same 'simpart-admin-content' key/shape admin.js
// uses ({ slides: [...] }), preserving every other key in that object.
const CONTENT_KEY = 'simpart-admin-content'
function saveSlidesOrder(list) {
  try {
    const raw = localStorage.getItem(CONTENT_KEY)
    const obj = raw ? JSON.parse(raw) : {}
    const next = obj && typeof obj === 'object' ? { ...obj } : {}
    next.slides = list
    localStorage.setItem(CONTENT_KEY, JSON.stringify(next))
  } catch {
    /* storage unavailable */
  }
}
function moveSlide(i, dir) {
  const ni = i + dir
  if (ni < 0 || ni >= slides.value.length) return
  const list = [...slides.value]
  const [moved] = list.splice(i, 1)
  list.splice(ni, 0, moved)
  slides.value = list
  saveSlidesOrder(list)
  homeSaved.value = true
  clearTimeout(homeSavedTimer)
  homeSavedTimer = setTimeout(() => {
    homeSaved.value = false
  }, 2500)
}

onMounted(() => {
  refreshPages()
  loadHome()
  syncVitrin()
  syncBanners()
})
</script>

<style scoped>
.admin-pages {
  max-width: 100%;
  overflow-x: clip;
  padding: 16px;
}
.pages-head {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 14px;
}
.pages-head h2 {
  margin: 0;
  font-size: 20px;
  color: var(--text);
}
.home-head {
  margin-top: 28px;
}
.home-note {
  font-size: 12px;
  color: var(--muted);
}
.perm-note {
  font-size: 13px;
  color: var(--muted);
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 10px 14px;
}
.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 16px;
  overflow-x: auto;
}
.btn {
  display: inline-block;
  padding: 9px 18px;
  border-radius: 10px;
  font-weight: 800;
  font-size: 13px;
  font-family: inherit;
  cursor: pointer;
  border: 1px solid transparent;
  text-decoration: none;
  white-space: nowrap;
}
.btn-primary {
  background: linear-gradient(135deg, var(--accent-a, #d946ef), var(--accent-b, #8b5cf6));
  color: #fff;
}
.btn-outline {
  background: transparent;
  border: 1px solid var(--accent-a, #d946ef);
  color: var(--accent-a, #d946ef);
}
.mini-btn {
  font-family: inherit;
  font-size: 12px;
  font-weight: 700;
  color: var(--text);
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 5px 10px;
  cursor: pointer;
  text-decoration: none;
  white-space: nowrap;
}
.mini-btn:disabled {
  opacity: 0.45;
  cursor: default;
}
.mini-btn.danger {
  color: #dc2626;
  border-color: #dc2626;
}
.pages-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
  color: var(--text);
}
.pages-table th,
.pages-table td {
  padding: 10px 8px;
  border-bottom: 1px solid var(--border);
  text-align: right;
  vertical-align: middle;
}
.pages-table th {
  color: var(--muted);
  font-size: 12px;
}
.row-actions {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
}
.status-badge {
  font-size: 11px;
  font-weight: 700;
  border-radius: 999px;
  padding: 3px 10px;
  background: var(--bg);
  border: 1px solid var(--border);
  color: var(--muted);
  white-space: nowrap;
}
.status-badge.published {
  background: #16a34a;
  border-color: #16a34a;
  color: #fff;
}
.empty-cell {
  text-align: center;
  color: var(--muted);
  padding: 20px 8px;
}
.home-editor {
  display: flex;
  flex-direction: column;
  gap: 24px;
}
.home-section h3 {
  margin: 0 0 4px;
  font-size: 15px;
  color: var(--text);
}
.section-note {
  font-size: 12px;
  color: var(--muted);
  line-height: 1.9;
  margin: 0 0 10px;
}
.slides-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.slide-row {
  display: flex;
  align-items: center;
  gap: 10px;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 8px 12px;
  font-size: 13px;
  color: var(--text);
}
.slide-order {
  font-weight: 800;
  color: var(--accent-a, #d946ef);
}
.slide-badge {
  font-size: 11px;
  color: var(--muted);
}
.slide-spacer {
  flex: 1;
}
.pick-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 6px 16px;
  max-height: 260px;
  overflow-y: auto;
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 12px;
}
.check-row {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: var(--text);
  cursor: pointer;
}
.pick-op {
  font-size: 11px;
  color: var(--muted);
}
.banner-row {
  display: flex;
  align-items: center;
  gap: 12px;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 10px 12px;
  margin-bottom: 8px;
}
.banner-color {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  flex: none;
}
.banner-text {
  display: flex;
  flex-direction: column;
  gap: 2px;
  flex: 1;
  min-width: 0;
  color: var(--text);
  font-size: 13px;
}
.banner-text span {
  color: var(--muted);
  font-size: 12px;
}
.banner-add {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 10px;
}
.banner-add input[type='text'] {
  flex: 1 1 160px;
  font-family: inherit;
  font-size: 13px;
  color: var(--text);
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 9px;
  padding: 8px 10px;
}
.banner-add input[type='color'] {
  width: 48px;
  height: 38px;
  padding: 2px;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 9px;
  cursor: pointer;
}
.toggle-row {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 700;
  color: var(--text);
  cursor: pointer;
  padding: 6px 0;
}
.home-saved {
  font-size: 12px;
  font-weight: 700;
  color: #16a34a;
  margin: 0;
}
@media (max-width: 640px) {
  .pages-table th:nth-child(4),
  .pages-table td:nth-child(4) {
    display: none;
  }
}
</style>
