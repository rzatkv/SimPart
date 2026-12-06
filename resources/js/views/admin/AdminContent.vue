<template>
  <section class="admin-content">
    <div class="page-head">
      <div>
        <h2>مدیریت محتوا</h2>
        <p>اسلایدهای صفحه اصلی و مطالب وبلاگ.</p>
      </div>
    </div>

    <div class="tabs" role="tablist" aria-label="بخش‌های محتوا">
      <button
        type="button"
        role="tab"
        :aria-selected="tab === 'slides'"
        class="tab-btn"
        :class="{ active: tab === 'slides' }"
        @click="tab = 'slides'"
      >
        اسلایدها
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="tab === 'blog'"
        class="tab-btn"
        :class="{ active: tab === 'blog' }"
        @click="tab = 'blog'"
      >
        بلاگ
      </button>
    </div>

    <p v-if="!canEdit" class="perm-note">شما فقط مشاهده می‌کنید؛ ویرایش محتوا فقط برای نقش‌های دارای دسترسی است.</p>

    <!-- Slides -->
    <div v-if="tab === 'slides'" class="content-layout">
      <div class="list-col">
        <div class="list-head">
          <h3>اسلایدها</h3>
          <button type="button" class="btn-primary small" :disabled="!canEdit" @click="newSlide">اسلاید جدید</button>
        </div>
        <div v-if="slides.length === 0" class="empty-note">اسلایدی ثبت نشده است.</div>
        <article
          v-for="(s, i) in slides"
          :key="slideKey(s, i)"
          class="item-card"
          :class="{ selected: editingSlide && slideKey(editingSlide, editingSlideIndex) === slideKey(s, i) }"
          @click="editSlide(s, i)"
        >
          <div class="item-top">
            <b>{{ s.title || 'بدون عنوان' }}</b>
            <span class="status-chip" :class="slideActive(s) ? 'st-active' : 'st-inactive'">
              {{ slideActive(s) ? 'فعال' : 'غیرفعال' }}
            </span>
          </div>
          <p class="item-meta">ترتیب نمایش: {{ faDigits(slideOrder(s, i)) }}</p>
          <p v-if="slideSubtitle(s)" class="item-meta">{{ slideSubtitle(s) }}</p>
        </article>
      </div>

      <form class="edit-form" @submit.prevent="saveSlide" novalidate>
        <h3>{{ editingSlide ? 'ویرایش اسلاید' : 'اسلاید جدید' }}</h3>
        <div class="form-field">
          <label for="sl-title">عنوان <span class="req">*</span></label>
          <input id="sl-title" v-model="slideForm.title" class="form-input" type="text" placeholder="عنوان اسلاید" :disabled="!canEdit" />
          <span v-if="slideErrors.title" class="field-error">{{ slideErrors.title }}</span>
        </div>
        <div class="form-field">
          <label for="sl-subtitle">زیرعنوان</label>
          <input id="sl-subtitle" v-model="slideForm.subtitle" class="form-input" type="text" placeholder="متن کوتاه زیر عنوان" :disabled="!canEdit" />
        </div>
        <div class="form-row">
          <div class="form-field">
            <label for="sl-order">ترتیب نمایش</label>
            <input id="sl-order" v-model="slideForm.order" class="form-input" type="text" inputmode="numeric" dir="ltr" :disabled="!canEdit" />
            <span v-if="slideErrors.order" class="field-error">{{ slideErrors.order }}</span>
          </div>
          <div class="form-field check-field">
            <label class="check-item">
              <input v-model="slideForm.active" type="checkbox" :disabled="!canEdit" />
              اسلاید فعال باشد
            </label>
          </div>
        </div>
        <div class="form-field">
          <label for="sl-media">یادداشت رسانه</label>
          <input id="sl-media" v-model="slideForm.mediaNote" class="form-input" type="text" placeholder="مسیر یا توضیح رسانه اسلاید" :disabled="!canEdit" />
          <span class="field-hint">بارگذاری رسانه ساخته نشده است؛ فقط مسیر یا توضیح رسانه را اینجا بنویسید.</span>
        </div>
        <button type="submit" class="btn-primary" :disabled="!canEdit">ذخیره اسلاید</button>
        <p v-if="slideSaved" class="success-note">اسلاید با موفقیت ذخیره شد.</p>
      </form>
    </div>

    <!-- Blog -->
    <div v-else class="content-layout">
      <div class="list-col">
        <div class="list-head">
          <h3>مطالب بلاگ</h3>
          <button type="button" class="btn-primary small" :disabled="!canEdit" @click="newBlog">مطلب جدید</button>
        </div>
        <div v-if="posts.length === 0" class="empty-note">مطلبی ثبت نشده است.</div>
        <article
          v-for="(p, i) in posts"
          :key="postKey(p, i)"
          class="item-card"
          :class="{ selected: editingPost && postKey(editingPost, editingPostIndex) === postKey(p, i) }"
          @click="editBlog(p, i)"
        >
          <div class="item-top">
            <b>{{ p.title || 'بدون عنوان' }}</b>
          </div>
          <p class="item-meta">نشانی: {{ p.slug || '—' }}</p>
          <p class="item-meta">{{ p.date || p.dateFa || '' }}</p>
        </article>
      </div>

      <form class="edit-form" @submit.prevent="saveBlog" novalidate>
        <h3>{{ editingPost ? 'ویرایش مطلب' : 'مطلب جدید' }}</h3>
        <div class="form-field">
          <label for="bg-title">عنوان <span class="req">*</span></label>
          <input id="bg-title" v-model="blogForm.title" class="form-input" type="text" placeholder="عنوان مطلب" :disabled="!canEdit" />
          <span v-if="blogErrors.title" class="field-error">{{ blogErrors.title }}</span>
        </div>
        <div class="form-field">
          <label for="bg-slug">نشانی (slug) <span class="req">*</span></label>
          <input id="bg-slug" v-model="blogForm.slug" class="form-input" type="text" dir="ltr" placeholder="example-slug" :disabled="!canEdit" />
          <span v-if="blogErrors.slug" class="field-error">{{ blogErrors.slug }}</span>
        </div>
        <div class="form-field">
          <label for="bg-excerpt">خلاصه</label>
          <textarea id="bg-excerpt" v-model="blogForm.excerpt" class="form-input" rows="2" placeholder="خلاصه کوتاه مطلب" :disabled="!canEdit" />
        </div>
        <div class="form-field">
          <label for="bg-body">متن <span class="req">*</span></label>
          <textarea id="bg-body" v-model="blogForm.body" class="form-input" rows="8" placeholder="متن کامل مطلب؛ هر پاراگراف در یک خط جدا…" :disabled="!canEdit" />
          <span v-if="blogErrors.body" class="field-error">{{ blogErrors.body }}</span>
        </div>
        <button type="submit" class="btn-primary" :disabled="!canEdit">ذخیره مطلب</button>
        <p v-if="blogSaved" class="success-note">مطلب با موفقیت ذخیره شد.</p>
      </form>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { faDigits } from '../../data/store.js'
import { toEnDigits } from '../../data/cart.js'
import { listAdminSlides, saveAdminSlide, listAdminBlog, saveAdminBlog, canAdmin } from '../../data/admin.js'

const canEdit = canAdmin('content.edit')
const tab = ref('slides')

// ---- Slides ----
const slides = ref([])
const editingSlide = ref(null)
const editingSlideIndex = ref(-1)
const slideForm = reactive({ title: '', subtitle: '', order: '', active: true, mediaNote: '' })
const slideErrors = reactive({ title: '', order: '' })
const slideSaved = ref(false)

function reloadSlides() {
  try {
    slides.value = listAdminSlides() || []
  } catch {
    slides.value = []
  }
}
reloadSlides()

function slideKey(s, i) {
  return s.id !== undefined && s.id !== null ? String(s.id) : `idx-${i}`
}
function slideOrder(s, i = 0) {
  if (s.order !== undefined && s.order !== null && s.order !== '') return Number(s.order)
  if (s.sort !== undefined && s.sort !== null) return Number(s.sort)
  return i + 1
}
function slideActive(s) {
  return s.active !== false && s.enabled !== false
}
function slideSubtitle(s) {
  return s.subtitle || s.text || ''
}
function slideMediaNote(s) {
  return s.mediaNote || s.media || s.image || s.video || ''
}

function resetSlideForm() {
  slideForm.title = ''
  slideForm.subtitle = ''
  slideForm.order = ''
  slideForm.active = true
  slideForm.mediaNote = ''
  slideErrors.title = ''
  slideErrors.order = ''
  slideSaved.value = false
}

function newSlide() {
  if (!canEdit) return
  editingSlide.value = null
  editingSlideIndex.value = -1
  resetSlideForm()
  slideForm.order = String(slides.value.length + 1)
}

function editSlide(s, i) {
  editingSlide.value = s
  editingSlideIndex.value = i
  slideForm.title = s.title || ''
  slideForm.subtitle = slideSubtitle(s)
  slideForm.order = String(slideOrder(s))
  slideForm.active = slideActive(s)
  slideForm.mediaNote = slideMediaNote(s)
  slideErrors.title = ''
  slideErrors.order = ''
  slideSaved.value = false
}

function saveSlide() {
  if (!canEdit) return
  slideErrors.title = ''
  slideErrors.order = ''
  slideSaved.value = false
  let ok = true
  if (!slideForm.title.trim()) {
    slideErrors.title = 'عنوان اسلاید را وارد کنید.'
    ok = false
  }
  const orderDigits = toEnDigits(String(slideForm.order || '')).replace(/\D/g, '')
  if (orderDigits === '') {
    slideErrors.order = 'ترتیب نمایش را وارد کنید.'
    ok = false
  }
  if (!ok) return
  // Never persist base64 media (video/image/poster) into the localStorage
  // content overrides — strip them before saving.
  const { video, image, poster, ...base } = editingSlide.value || {}
  const payload = {
    ...base,
    title: slideForm.title.trim(),
    subtitle: slideForm.subtitle.trim(),
    text: slideForm.subtitle.trim(),
    order: Number(orderDigits),
    active: slideForm.active,
    mediaNote: slideForm.mediaNote.trim(),
  }
  saveAdminSlide(payload)
  reloadSlides()
  const idx = slides.value.findIndex((s) => payload.id !== undefined && slideKey(s, 0) === String(payload.id))
  if (idx >= 0) {
    editingSlide.value = slides.value[idx]
    editingSlideIndex.value = idx
  } else {
    editingSlide.value = null
    editingSlideIndex.value = -1
    resetSlideForm()
  }
  slideSaved.value = true
}

// ---- Blog ----
const posts = ref([])
const editingPost = ref(null)
const editingPostIndex = ref(-1)
const blogForm = reactive({ title: '', slug: '', excerpt: '', body: '' })
const blogErrors = reactive({ title: '', slug: '', body: '' })
const blogSaved = ref(false)

function reloadBlog() {
  try {
    posts.value = listAdminBlog() || []
  } catch {
    posts.value = []
  }
}
reloadBlog()

function postKey(p, i) {
  return p.id !== undefined && p.id !== null ? String(p.id) : (p.slug || `idx-${i}`)
}
function blogBodyText(p) {
  if (Array.isArray(p.body)) return p.body.join('\n\n')
  return String(p.body || '')
}

function resetBlogForm() {
  blogForm.title = ''
  blogForm.slug = ''
  blogForm.excerpt = ''
  blogForm.body = ''
  blogErrors.title = ''
  blogErrors.slug = ''
  blogErrors.body = ''
  blogSaved.value = false
}

function newBlog() {
  if (!canEdit) return
  editingPost.value = null
  editingPostIndex.value = -1
  resetBlogForm()
}

function editBlog(p, i) {
  editingPost.value = p
  editingPostIndex.value = i
  blogForm.title = p.title || ''
  blogForm.slug = p.slug || ''
  blogForm.excerpt = p.excerpt || ''
  blogForm.body = blogBodyText(p)
  blogErrors.title = ''
  blogErrors.slug = ''
  blogErrors.body = ''
  blogSaved.value = false
}

function saveBlog() {
  if (!canEdit) return
  blogErrors.title = ''
  blogErrors.slug = ''
  blogErrors.body = ''
  blogSaved.value = false
  let ok = true
  if (!blogForm.title.trim()) {
    blogErrors.title = 'عنوان مطلب را وارد کنید.'
    ok = false
  }
  if (!blogForm.slug.trim()) {
    blogErrors.slug = 'نشانی مطلب را وارد کنید.'
    ok = false
  }
  if (!blogForm.body.trim()) {
    blogErrors.body = 'متن مطلب را بنویسید.'
    ok = false
  }
  if (!ok) return
  const payload = {
    ...(editingPost.value || {}),
    title: blogForm.title.trim(),
    slug: blogForm.slug.trim(),
    excerpt: blogForm.excerpt.trim(),
    body: blogForm.body.split(/\n\s*\n/).map((p) => p.trim()).filter(Boolean),
  }
  saveAdminBlog(payload)
  reloadBlog()
  const idx = posts.value.findIndex((p) => payload.id !== undefined && postKey(p, 0) === String(payload.id))
  if (idx >= 0) {
    editingPost.value = posts.value[idx]
    editingPostIndex.value = idx
  } else {
    editingPost.value = null
    editingPostIndex.value = -1
    resetBlogForm()
  }
  blogSaved.value = true
}
</script>

<style scoped>
.admin-content { display: flex; flex-direction: column; gap: 16px; max-width: 100%; }
.page-head h2 { margin: 0; font-size: 20px; color: var(--text); }
.page-head p { margin: 6px 0 0; font-size: 14px; color: var(--muted); line-height: 1.9; }
.tabs { display: flex; gap: 8px; flex-wrap: wrap; }
.tab-btn {
  background: var(--surface); color: var(--text); border: 1px solid var(--border);
  border-radius: 999px; padding: 9px 20px; cursor: pointer; font-family: inherit;
  font-size: 14px; font-weight: 700;
}
.tab-btn.active { background: var(--accent-grad); color: #fff; border-color: transparent; }
.perm-note {
  margin: 0; padding: 12px 14px; border-radius: 10px;
  background: #fef3c7; color: #92400e; font-size: 13px; font-weight: 700; line-height: 1.9;
}
html[data-theme="dark"] .perm-note { background: #78350f; color: #fde68a; }
.content-layout { display: grid; grid-template-columns: 380px 1fr; gap: 16px; align-items: start; }
.list-col { display: flex; flex-direction: column; gap: 12px; max-width: 100%; }
.list-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
.list-head h3 { margin: 0; font-size: 16px; color: var(--text); }
.item-card {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 16px 18px; cursor: pointer; max-width: 100%;
}
.item-card:hover { border-color: var(--accent-a); }
.item-card.selected { border-color: var(--accent-a); box-shadow: 0 0 0 1px var(--accent-a); }
.item-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
.item-top b { font-size: 15px; color: var(--text); line-height: 1.8; }
.item-meta { margin: 6px 0 0; font-size: 13px; color: var(--muted); line-height: 1.9; }
.status-chip { border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 700; white-space: nowrap; }
.st-active { background: #dcfce7; color: #15803d; }
.st-inactive { background: #e5e7eb; color: #4b5563; }
html[data-theme="dark"] .st-active { background: #14532d; color: #bbf7d0; }
html[data-theme="dark"] .st-inactive { background: #374151; color: #d1d5db; }
.edit-form {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 20px; display: flex; flex-direction: column; gap: 14px; max-width: 100%; min-width: 0;
}
.edit-form h3 { margin: 0; font-size: 17px; color: var(--text); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.check-field { display: flex; align-items: flex-end; padding-bottom: 4px; }
.check-item { display: flex; align-items: center; gap: 8px; font-size: 14px; color: var(--text); cursor: pointer; }
.check-item input { accent-color: var(--accent-a); }
.req { color: #ef4444; }
.field-hint { font-size: 12px; color: var(--muted); line-height: 1.8; }
.btn-primary {
  background: var(--accent-grad); color: #fff; border: 0; border-radius: 12px;
  padding: 11px 22px; cursor: pointer; font-family: inherit; font-size: 14px; font-weight: 700; width: fit-content;
}
.btn-primary.small { padding: 8px 16px; font-size: 13px; }
.btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
.success-note {
  margin: 0; padding: 12px 14px; border-radius: 10px;
  background: #dcfce7; color: #15803d; font-size: 14px; font-weight: 700; line-height: 1.9;
}
html[data-theme="dark"] .success-note { background: #14532d; color: #bbf7d0; }
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 15px; line-height: 2;
}
@media (max-width: 960px) {
  .content-layout { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
  .form-row { grid-template-columns: 1fr; }
  .edit-form { padding: 16px 14px; }
  .page-head h2 { font-size: 18px; }
}
</style>
