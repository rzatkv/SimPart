<template>
  <div class="builder">
    <div v-if="!canEdit" class="no-access">
      <h2>دسترسی ندارید</h2>
      <p>ویرایش صفحات فقط برای مدیر و مدیر محتوا فعال است.</p>
      <a :href="link('/admin/pages')" class="btn btn-primary">بازگشت به فهرست صفحات</a>
    </div>

    <template v-else>
      <!-- top bar -->
      <div class="builder-topbar">
        <a :href="link('/admin/pages')" class="back-link">→ بازگشت به صفحات</a>
        <input v-model="page.title" class="title-input" type="text" placeholder="عنوان صفحه" aria-label="عنوان صفحه" />
        <label class="slug-field">
          <span>نشانی</span>
          <input v-model="page.slug" class="slug-input" type="text" dir="ltr" placeholder="slug" aria-label="نشانی صفحه" />
          <button type="button" class="mini-btn" @click="autoSlug">ساخت خودکار</button>
        </label>
        <span class="status-badge" :class="page.status">{{ page.status === 'published' ? 'منتشر شده' : 'پیش‌نویس' }}</span>
        <span class="topbar-spacer"></span>
        <button type="button" class="tool-btn" :disabled="!history.canUndo()" @click="doUndo" title="بازگشت">↩ بازگشت</button>
        <button type="button" class="tool-btn" :disabled="!history.canRedo()" @click="doRedo" title="جلو">↪ جلو</button>
        <button type="button" class="btn btn-outline" @click="saveDraft">ذخیره پیش‌نویس</button>
        <button v-if="page.status !== 'published'" type="button" class="btn btn-primary" @click="publish">انتشار</button>
        <button v-else type="button" class="btn btn-outline" @click="unpublish">لغو انتشار</button>
        <span v-if="savedNote" class="saved-note">{{ savedNote }}</span>
      </div>

      <!-- device switcher -->
      <div class="device-bar">
        <span class="device-label">پیش‌نمایش دستگاه:</span>
        <button type="button" class="device-btn" :class="{ active: device === 'desktop' }" @click="device = 'desktop'">رایانه (۱۲۸۰)</button>
        <button type="button" class="device-btn" :class="{ active: device === 'tablet' }" @click="device = 'tablet'">تبلت (۷۶۸)</button>
        <button type="button" class="device-btn" :class="{ active: device === 'phone' }" @click="device = 'phone'">موبایل (۳۶۰)</button>
        <a v-if="page.slug" :href="link(`/p/${page.slug}`)" target="_blank" class="device-link">مشاهده صفحه عمومی</a>
      </div>

      <div class="builder-body">
        <!-- palette (right in RTL) -->
        <aside class="palette" aria-label="بلوک‌ها">
          <h3>بلوک‌ها</h3>
          <p class="palette-hint">بلوک را بکشید و داخل بوم رها کنید.</p>
          <div
            v-for="bt in BLOCK_TYPES"
            :key="bt.type"
            class="palette-item"
            draggable="true"
            @dragstart="onPaletteDrag($event, bt.type)"
            @dragend="clearDrag"
          >
            <span class="palette-icon">{{ bt.icon }}</span>
            <span>{{ bt.label }}</span>
          </div>
          <h3 class="palette-section-title">بخش‌ها</h3>
          <div class="section-add">
            <button type="button" @click="addSection(1)">بخش ۱ ستونه</button>
            <button type="button" @click="addSection(2)">بخش ۲ ستونه</button>
            <button type="button" @click="addSection(3)">بخش ۳ ستونه</button>
          </div>
        </aside>

        <!-- canvas -->
        <div class="canvas-wrap">
          <div class="canvas-frame" :class="`device-${device}`">
            <div v-if="page.blocks.length === 0" class="canvas-empty">
              صفحه خالی است — از پالت سمت راست یک بخش اضافه کنید.
            </div>
            <div
              v-for="(section, si) in page.blocks"
              :key="section.id"
              class="canvas-section"
              :class="{ 'drop-target': dropTarget.kind === 'section' && dropTarget.index === si }"
              draggable="true"
              @dragstart="onSectionDrag($event, si)"
              @dragend="clearDrag"
              @dragover.prevent="onSectionDragOver($event, si)"
              @drop="onSectionDrop($event, si)"
            >
              <div class="section-bar">
                <span class="section-grip" title="جابه‌جایی بخش">⠿</span>
                <span class="section-name">بخش {{ faDigits(si + 1) }} — {{ faDigits(section.props.columns || 1) }} ستونه</span>
                <span class="section-spacer"></span>
                <button type="button" class="mini-btn" :disabled="si === 0" @click.stop="moveSection(si, -1)">↑</button>
                <button type="button" class="mini-btn" :disabled="si === page.blocks.length - 1" @click.stop="moveSection(si, 1)">↓</button>
                <button type="button" class="mini-btn danger" @click.stop="deleteSection(si)">حذف بخش</button>
              </div>
              <div class="section-cols" :class="`cols-${section.props.columns || 1}`">
                <div
                  v-for="(cell, ci) in sectionCells(section)"
                  :key="ci"
                  class="canvas-cell"
                  :class="{ 'drop-target': dropTarget.kind === 'cell' && dropTarget.si === si && dropTarget.ci === ci }"
                  @dragover.prevent="onCellDragOver($event, si, ci)"
                  @drop="onCellDrop($event, si, ci)"
                >
                  <template v-for="(blk, bi) in cell" :key="blk.id">
                    <div
                      class="canvas-block"
                      :class="{
                        selected: isSelected(si, ci, bi),
                        'drop-before': dropTarget.kind === 'block' && dropTarget.si === si && dropTarget.ci === ci && dropTarget.bi === bi,
                      }"
                      draggable="true"
                      @click="selectBlock(si, ci, bi)"
                      @dragstart="onBlockDrag($event, si, ci, bi)"
                      @dragend="clearDrag"
                      @dragover.prevent="onBlockDragOver($event, si, ci, bi)"
                      @drop="onBlockDrop($event, si, ci, bi)"
                    >
                      <div class="block-bar">
                        <span class="block-type-label">{{ BLOCK_LABELS[blk.type] || blk.type }}</span>
                        <span class="block-spacer"></span>
                        <button type="button" class="mini-btn" title="تکثیر" @click.stop="duplicateBlock(si, ci, bi)">⧉</button>
                        <button type="button" class="mini-btn danger" title="حذف" @click.stop="deleteBlock(si, ci, bi)">✕</button>
                      </div>
                      <div class="block-preview">
                        <BlockRenderer :block="blk" />
                      </div>
                    </div>
                  </template>
                  <div v-if="cell.length === 0" class="cell-empty">بلوک را اینجا رها کنید</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- settings panel -->
        <aside class="settings" aria-label="تنظیمات بلوک">
          <template v-if="selectedBlock">
            <h3>تنظیمات بلوک</h3>
            <p class="settings-type">{{ BLOCK_LABELS[selectedBlock.type] || selectedBlock.type }}</p>
            <div class="settings-form" @focusin="snapshotBeforeEdit">
              <!-- heading -->
              <template v-if="selectedBlock.type === 'heading'">
                <label>متن عنوان<input v-model="selectedBlock.props.text" type="text" /></label>
                <label>اندازه
                  <select v-model.number="selectedBlock.props.level">
                    <option :value="1">خیلی بزرگ</option>
                    <option :value="2">بزرگ</option>
                    <option :value="3">متوسط</option>
                    <option :value="4">کوچک</option>
                  </select>
                </label>
                <label>تراز
                  <select v-model="selectedBlock.props.align">
                    <option value="right">راست</option>
                    <option value="center">وسط</option>
                    <option value="left">چپ</option>
                  </select>
                </label>
              </template>
              <!-- text -->
              <template v-else-if="selectedBlock.type === 'text'">
                <label>متن<textarea v-model="selectedBlock.props.text" rows="5"></textarea></label>
                <label>تراز
                  <select v-model="selectedBlock.props.align">
                    <option value="right">راست</option>
                    <option value="center">وسط</option>
                    <option value="left">چپ</option>
                  </select>
                </label>
              </template>
              <!-- image -->
              <template v-else-if="selectedBlock.type === 'image'">
                <label>آدرس تصویر<input v-model="selectedBlock.props.src" type="text" dir="ltr" placeholder="https://… یا /SimPart/…" /></label>
                <label>متن جایگزین<input v-model="selectedBlock.props.alt" type="text" /></label>
                <label>پیوند (اختیاری)<input v-model="selectedBlock.props.link" type="text" dir="ltr" placeholder="/sim" /></label>
              </template>
              <!-- button -->
              <template v-else-if="selectedBlock.type === 'button'">
                <label>متن دکمه<input v-model="selectedBlock.props.text" type="text" /></label>
                <label>پیوند<input v-model="selectedBlock.props.link" type="text" dir="ltr" placeholder="/sim" /></label>
                <label>تراز
                  <select v-model="selectedBlock.props.align">
                    <option value="right">راست</option>
                    <option value="center">وسط</option>
                    <option value="left">چپ</option>
                  </select>
                </label>
                <label>سبک
                  <select v-model="selectedBlock.props.style">
                    <option value="primary">پررنگ</option>
                    <option value="outline">خط‌دار</option>
                  </select>
                </label>
              </template>
              <!-- spacer -->
              <template v-else-if="selectedBlock.type === 'spacer'">
                <label>ارتفاع (پیکسل)<input v-model.number="selectedBlock.props.height" type="number" min="8" max="200" /></label>
              </template>
              <!-- divider -->
              <template v-else-if="selectedBlock.type === 'divider'">
                <p class="settings-note">جداکننده تنظیم خاصی ندارد.</p>
              </template>
              <!-- hero -->
              <template v-else-if="selectedBlock.type === 'hero'">
                <label>برچسب<input v-model="selectedBlock.props.badge" type="text" /></label>
                <label>عنوان<input v-model="selectedBlock.props.title" type="text" /></label>
                <label>زیرعنوان<textarea v-model="selectedBlock.props.subtitle" rows="3"></textarea></label>
                <label>متن دکمه<input v-model="selectedBlock.props.ctaText" type="text" /></label>
                <label>پیوند دکمه<input v-model="selectedBlock.props.ctaLink" type="text" dir="ltr" placeholder="/sim" /></label>
                <label>آدرس تصویر پس‌زمینه (اختیاری)<input v-model="selectedBlock.props.image" type="text" dir="ltr" /></label>
              </template>
              <!-- slider -->
              <template v-else-if="selectedBlock.type === 'slider'">
                <label class="check-row"><input v-model="selectedBlock.props.autoplay" type="checkbox" /> پخش خودکار اسلایدها</label>
                <p class="settings-note">اسلایدها همان اسلایدهای اصلی صفحه خانه هستند.</p>
              </template>
              <!-- banner -->
              <template v-else-if="selectedBlock.type === 'banner'">
                <label>عنوان<input v-model="selectedBlock.props.title" type="text" /></label>
                <label>متن<textarea v-model="selectedBlock.props.text" rows="3"></textarea></label>
                <label>رنگ پس‌زمینه<input v-model="selectedBlock.props.bg" type="color" /></label>
                <label>رنگ متن<input v-model="selectedBlock.props.textColor" type="color" /></label>
                <label>متن دکمه<input v-model="selectedBlock.props.ctaText" type="text" /></label>
                <label>پیوند<input v-model="selectedBlock.props.link" type="text" dir="ltr" placeholder="/sim" /></label>
              </template>
              <!-- product-grid -->
              <template v-else-if="selectedBlock.type === 'product-grid'">
                <label>عنوان<input v-model="selectedBlock.props.title" type="text" /></label>
                <label>منبع محصولات
                  <select v-model="selectedBlock.props.source">
                    <option value="top">محصولات برتر</option>
                    <option value="best">پرفروش‌ترین‌ها</option>
                    <option value="round">سیم‌کارت‌های رند</option>
                    <option value="phones">گوشی‌های موبایل</option>
                    <option value="packs">سیم‌پک‌ها</option>
                    <option value="selected">انتخاب دستی</option>
                  </select>
                </label>
                <label>تعداد نمایش<input v-model.number="selectedBlock.props.limit" type="number" min="1" max="40" /></label>
                <div v-if="selectedBlock.props.source === 'selected'" class="multi-pick">
                  <span class="multi-title">انتخاب سیم‌کارت‌ها</span>
                  <label v-for="p in PRODUCTS" :key="p.id" class="check-row">
                    <input type="checkbox" :checked="isIdPicked(selectedBlock.props.productIds, p.id)" @change="toggleId(selectedBlock.props, 'productIds', p.id)" />
                    <span dir="ltr">{{ faDigits(p.number) }}</span>
                  </label>
                  <span class="multi-title">انتخاب گوشی‌ها</span>
                  <label v-for="ph in PHONES" :key="ph.id" class="check-row">
                    <input type="checkbox" :checked="isIdPicked(selectedBlock.props.productIds, ph.id)" @change="toggleId(selectedBlock.props, 'productIds', ph.id)" />
                    <span>{{ ph.brand }} {{ ph.model }}</span>
                  </label>
                </div>
              </template>
              <!-- sim-showcase -->
              <template v-else-if="selectedBlock.type === 'sim-showcase'">
                <label>عنوان<input v-model="selectedBlock.props.title" type="text" /></label>
                <label>اپراتور
                  <select v-model="selectedBlock.props.operator">
                    <option value="all">همه اپراتورها</option>
                    <option v-for="op in OPERATORS" :key="op.key" :value="op.key">{{ op.name }}</option>
                  </select>
                </label>
                <label>تعداد نمایش<input v-model.number="selectedBlock.props.limit" type="number" min="1" max="40" /></label>
                <div class="multi-pick">
                  <span class="multi-title">انتخاب دستی سیم‌کارت (اختیاری — خالی یعنی همه)</span>
                  <label v-for="p in PRODUCTS" :key="p.id" class="check-row">
                    <input type="checkbox" :checked="isIdPicked(selectedBlock.props.productIds, p.id)" @change="toggleId(selectedBlock.props, 'productIds', p.id)" />
                    <span dir="ltr">{{ faDigits(p.number) }}</span>
                  </label>
                </div>
              </template>
              <!-- countdown -->
              <template v-else-if="selectedBlock.type === 'countdown'">
                <label>عنوان<input v-model="selectedBlock.props.title" type="text" /></label>
                <label>تاریخ و ساعت پایان<input :value="targetLocal" type="datetime-local" @change="onTargetChange" /></label>
              </template>
              <!-- featured-sellers -->
              <template v-else-if="selectedBlock.type === 'featured-sellers'">
                <label>عنوان<input v-model="selectedBlock.props.title" type="text" /></label>
                <div class="multi-pick">
                  <span class="multi-title">فروشندگان (خالی یعنی همه)</span>
                  <label v-for="s in SELLERS" :key="s.id" class="check-row">
                    <input type="checkbox" :checked="isIdPicked(selectedBlock.props.sellerIds, s.id)" @change="toggleId(selectedBlock.props, 'sellerIds', s.id)" />
                    <span>{{ s.name }} — {{ s.city }}</span>
                  </label>
                </div>
              </template>
              <!-- blog-list -->
              <template v-else-if="selectedBlock.type === 'blog-list'">
                <label>عنوان<input v-model="selectedBlock.props.title" type="text" /></label>
                <label>تعداد نمایش<input v-model.number="selectedBlock.props.limit" type="number" min="1" max="6" /></label>
              </template>
              <!-- video -->
              <template v-else-if="selectedBlock.type === 'video'">
                <label>عنوان<input v-model="selectedBlock.props.title" type="text" /></label>
                <label>آدرس ویدیو<input v-model="selectedBlock.props.src" type="text" dir="ltr" placeholder="https://…mp4" /></label>
                <label>پوستر (اختیاری)<input v-model="selectedBlock.props.poster" type="text" dir="ltr" /></label>
              </template>
              <button type="button" class="btn btn-outline settings-delete" @click="deleteSelected">حذف این بلوک</button>
            </div>
          </template>
          <template v-else>
            <h3>تنظیمات بلوک</h3>
            <p class="settings-note">روی یک بلوک در بوم کلیک کنید تا تنظیمات آن اینجا باز شود.</p>
          </template>
        </aside>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import BlockRenderer from '../../components/landing/BlockRenderer.vue'
import {
  BLOCK_TYPES, BLOCK_LABELS, createBlock, createSection, createHistory,
  getPageById, savePage, publishPage, unpublishPage, makeSlug,
} from '../../data/landing.js'
import { PRODUCTS, PHONES, SELLERS, OPERATORS, faDigits } from '../../data/store.js'
import { canAdmin } from '../../data/admin.js'
import { go, link } from '../../router.js'

const props = defineProps({
  pageId: { type: String, default: 'new' },
})

const canEdit = computed(() => canAdmin('content.edit'))

const page = ref({ id: '', title: '', slug: '', status: 'draft', blocks: [] })
const isNew = computed(() => !props.pageId || props.pageId === 'new')
const device = ref('desktop')
const savedNote = ref('')
const history = createHistory(50)

// Selection: { si, ci, bi } into page.blocks[si].props.cells[ci][bi]
const selection = ref(null)

const selectedBlock = computed(() => {
  if (!selection.value) return null
  const { si, ci, bi } = selection.value
  const section = page.value.blocks[si]
  if (!section || !Array.isArray(section.props?.cells?.[ci])) return null
  return section.props.cells[ci][bi] || null
})

// Drag state (native HTML5 DnD, no deps).
const dragInfo = ref(null)
const dropTarget = ref({ kind: '', si: -1, ci: -1, bi: -1, index: -1 })

function sectionCells(section) {
  const n = Number(section?.props?.columns) || 1
  const cells = Array.isArray(section?.props?.cells) ? section.props.cells : []
  const out = []
  for (let i = 0; i < n; i++) out.push(Array.isArray(cells[i]) ? cells[i] : [])
  return out
}

function pushHistory() {
  history.push(page.value.blocks)
}
function snapshotBeforeEdit() {
  // Focus entering the settings form: record the pre-edit state once.
  pushHistory()
}

function loadPage() {
  if (isNew.value) {
    page.value = { id: '', title: 'صفحه جدید', slug: '', status: 'draft', blocks: [createSection(1)] }
  } else {
    const found = getPageById(props.pageId)
    if (found) {
      page.value = { ...found, blocks: JSON.parse(JSON.stringify(found.blocks || [])) }
    } else {
      page.value = { id: '', title: 'صفحه جدید', slug: '', status: 'draft', blocks: [createSection(1)] }
    }
  }
  selection.value = null
  history.reset(page.value.blocks)
}

onMounted(loadPage)
watch(() => props.pageId, loadPage)

function autoSlug() {
  page.value.slug = makeSlug(page.value.title)
}

function persist(status) {
  const saved = savePage({ ...page.value, status: status || page.value.status })
  page.value = { ...saved, blocks: JSON.parse(JSON.stringify(saved.blocks || [])) }
  if (isNew.value) {
    go(`/admin/pages/${saved.id}`)
  }
  savedNote.value = 'ذخیره شد — ' + new Date().toLocaleTimeString('fa-IR')
  setTimeout(() => {
    savedNote.value = ''
  }, 3000)
  return saved
}

function saveDraft() {
  persist('draft')
}
function publish() {
  const saved = publishPage(page.value.id || persist('draft').id)
  if (saved) {
    page.value = { ...saved, blocks: JSON.parse(JSON.stringify(saved.blocks || [])) }
    savedNote.value = 'صفحه منتشر شد'
  }
}
function unpublish() {
  const saved = unpublishPage(page.value.id)
  if (saved) {
    page.value = { ...saved, blocks: JSON.parse(JSON.stringify(saved.blocks || [])) }
    savedNote.value = 'انتشار صفحه لغو شد'
  }
}

// ---- selection ----
function selectBlock(si, ci, bi) {
  pushHistory()
  selection.value = { si, ci, bi }
}
function isSelected(si, ci, bi) {
  return selection.value && selection.value.si === si && selection.value.ci === ci && selection.value.bi === bi
}

// ---- sections ----
function addSection(columns) {
  pushHistory()
  page.value.blocks.push(createSection(columns))
}
function deleteSection(si) {
  pushHistory()
  page.value.blocks.splice(si, 1)
  if (selection.value && selection.value.si === si) selection.value = null
}
function moveSection(si, dir) {
  const ni = si + dir
  if (ni < 0 || ni >= page.value.blocks.length) return
  pushHistory()
  const [moved] = page.value.blocks.splice(si, 1)
  page.value.blocks.splice(ni, 0, moved)
  if (selection.value && selection.value.si === si) selection.value = { ...selection.value, si: ni }
}

// ---- blocks ----
function insertBlockAt(si, ci, bi, block) {
  const section = page.value.blocks[si]
  if (!section) return
  if (!Array.isArray(section.props.cells)) section.props.cells = []
  while (section.props.cells.length < (Number(section.props.columns) || 1)) section.props.cells.push([])
  const cell = section.props.cells[ci] || (section.props.cells[ci] = [])
  if (bi < 0 || bi >= cell.length) cell.push(block)
  else cell.splice(bi, 0, block)
  selection.value = { si, ci, bi: bi < 0 ? cell.length - 1 : bi }
}
function deleteBlock(si, ci, bi) {
  pushHistory()
  page.value.blocks[si].props.cells[ci].splice(bi, 1)
  if (isSelected(si, ci, bi)) selection.value = null
}
function deleteSelected() {
  if (!selection.value) return
  const { si, ci, bi } = selection.value
  deleteBlock(si, ci, bi)
}
function duplicateBlock(si, ci, bi) {
  pushHistory()
  const src = page.value.blocks[si].props.cells[ci][bi]
  const copy = JSON.parse(JSON.stringify(src))
  copy.id = `b${Date.now().toString(36)}${Math.random().toString(36).slice(2, 7)}`
  page.value.blocks[si].props.cells[ci].splice(bi + 1, 0, copy)
}

// ---- drag and drop ----
function onPaletteDrag(event, type) {
  dragInfo.value = { kind: 'palette', type }
  event.dataTransfer.effectAllowed = 'copy'
  try {
    event.dataTransfer.setData('text/plain', `palette:${type}`)
  } catch { /* some browsers restrict setData timing */ }
}
function onBlockDrag(event, si, ci, bi) {
  dragInfo.value = { kind: 'block', si, ci, bi }
  event.dataTransfer.effectAllowed = 'move'
  try {
    event.dataTransfer.setData('text/plain', `block:${si}:${ci}:${bi}`)
  } catch { /* ignore */ }
}
function onSectionDrag(event, si) {
  dragInfo.value = { kind: 'section', si }
  event.dataTransfer.effectAllowed = 'move'
  try {
    event.dataTransfer.setData('text/plain', `section:${si}`)
  } catch { /* ignore */ }
}
function clearDrag() {
  dragInfo.value = null
  dropTarget.value = { kind: '', si: -1, ci: -1, bi: -1, index: -1 }
}
function onCellDragOver(event, si, ci) {
  if (!dragInfo.value || dragInfo.value.kind === 'section') return
  event.preventDefault()
  dropTarget.value = { kind: 'cell', si, ci, bi: -1, index: -1 }
}
function onBlockDragOver(event, si, ci, bi) {
  if (!dragInfo.value || dragInfo.value.kind === 'section') return
  event.preventDefault()
  event.stopPropagation()
  dropTarget.value = { kind: 'block', si, ci, bi, index: -1 }
}
function onSectionDragOver(event, si) {
  if (!dragInfo.value || dragInfo.value.kind !== 'section') return
  event.preventDefault()
  dropTarget.value = { kind: 'section', si, ci: -1, bi: -1, index: si }
}
function performDrop(si, ci, bi) {
  const drag = dragInfo.value
  if (!drag) return
  pushHistory()
  if (drag.kind === 'palette') {
    insertBlockAt(si, ci, bi, createBlock(drag.type))
  } else if (drag.kind === 'block') {
    const srcCell = page.value.blocks[drag.si].props.cells[drag.ci]
    const [moved] = srcCell.splice(drag.bi, 1)
    if (!moved) return
    let targetBi = bi
    if (drag.si === si && drag.ci === ci && drag.bi < bi) targetBi = bi - 1
    insertBlockAt(si, ci, targetBi, moved)
    selection.value = { si, ci, bi: targetBi < 0 ? 0 : targetBi }
  }
  clearDrag()
}
function onCellDrop(event, si, ci) {
  event.preventDefault()
  event.stopPropagation()
  performDrop(si, ci, -1)
}
function onBlockDrop(event, si, ci, bi) {
  event.preventDefault()
  event.stopPropagation()
  performDrop(si, ci, bi)
}
function onSectionDrop(event, si) {
  event.preventDefault()
  event.stopPropagation()
  const drag = dragInfo.value
  if (!drag || drag.kind !== 'section') return
  pushHistory()
  const [moved] = page.value.blocks.splice(drag.si, 1)
  if (!moved) return
  const target = drag.si < si ? si - 1 : si
  page.value.blocks.splice(target, 0, moved)
  clearDrag()
}

// ---- settings helpers ----
function isIdPicked(list, id) {
  return Array.isArray(list) && list.map(String).includes(String(id))
}
function toggleId(propsObj, key, id) {
  pushHistory()
  const list = Array.isArray(propsObj[key]) ? [...propsObj[key]] : []
  const idStr = String(id)
  const i = list.map(String).indexOf(idStr)
  if (i >= 0) list.splice(i, 1)
  else list.push(id)
  propsObj[key] = list
}

const targetLocal = computed(() => {
  if (!selectedBlock.value || selectedBlock.value.type !== 'countdown') return ''
  const t = Date.parse(selectedBlock.value.props.target || '')
  if (!Number.isFinite(t)) return ''
  const d = new Date(t)
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
})
function onTargetChange(event) {
  if (!selectedBlock.value) return
  pushHistory()
  const value = event.target.value
  selectedBlock.value.props.target = value ? new Date(value).toISOString() : ''
}

function doUndo() {
  const prev = history.undo()
  if (prev !== null) {
    page.value.blocks = prev
    selection.value = null
  }
}
function doRedo() {
  const next = history.redo()
  if (next !== null) {
    page.value.blocks = next
    selection.value = null
  }
}
</script>

<style scoped>
.builder {
  max-width: 100%;
  overflow-x: clip;
  padding: 16px;
}
.no-access {
  max-width: 480px;
  margin: 64px auto;
  padding: 32px 24px;
  text-align: center;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
}
.no-access h2 {
  margin: 0 0 8px;
  color: var(--text);
}
.no-access p {
  color: var(--muted);
  margin: 0 0 20px;
}
.builder-topbar {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 12px 14px;
  margin-bottom: 12px;
}
.back-link {
  color: var(--text);
  font-size: 13px;
  font-weight: 700;
  text-decoration: none;
  white-space: nowrap;
}
.title-input {
  flex: 1 1 180px;
  min-width: 140px;
  font-family: inherit;
  font-size: 16px;
  font-weight: 800;
  color: var(--text);
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 8px 12px;
}
.slug-field {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: var(--muted);
}
.slug-input {
  width: 130px;
  font-family: inherit;
  font-size: 13px;
  color: var(--text);
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 7px 10px;
}
.status-badge {
  font-size: 12px;
  font-weight: 700;
  border-radius: 999px;
  padding: 4px 12px;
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
.topbar-spacer {
  flex: 1;
}
.saved-note {
  font-size: 12px;
  color: #16a34a;
  font-weight: 700;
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
.tool-btn,
.mini-btn {
  font-family: inherit;
  font-size: 12px;
  font-weight: 700;
  color: var(--text);
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 6px 10px;
  cursor: pointer;
  white-space: nowrap;
}
.tool-btn:disabled,
.mini-btn:disabled {
  opacity: 0.45;
  cursor: default;
}
.mini-btn.danger {
  color: #dc2626;
  border-color: #dc2626;
}
.device-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 12px;
  padding: 0 4px;
}
.device-label {
  font-size: 13px;
  font-weight: 700;
  color: var(--text);
}
.device-btn {
  font-family: inherit;
  font-size: 12px;
  font-weight: 700;
  color: var(--text);
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 999px;
  padding: 6px 14px;
  cursor: pointer;
}
.device-btn.active {
  background: linear-gradient(135deg, var(--accent-a, #d946ef), var(--accent-b, #8b5cf6));
  color: #fff;
  border-color: transparent;
}
.device-link {
  font-size: 12px;
  font-weight: 700;
  color: var(--accent-a, #d946ef);
  margin-inline-start: auto;
}
.builder-body {
  display: grid;
  grid-template-columns: 220px minmax(0, 1fr) 280px;
  gap: 12px;
  align-items: start;
}
.palette,
.settings {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 14px;
  position: sticky;
  top: 12px;
  max-height: calc(100vh - 24px);
  overflow-y: auto;
}
.palette h3,
.settings h3 {
  margin: 0 0 8px;
  font-size: 15px;
  color: var(--text);
}
.palette-hint,
.settings-note {
  font-size: 12px;
  color: var(--muted);
  line-height: 1.9;
  margin: 0 0 10px;
}
.palette-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 9px 12px;
  margin-bottom: 6px;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--bg);
  color: var(--text);
  font-size: 13px;
  font-weight: 700;
  cursor: grab;
}
.palette-item:active {
  cursor: grabbing;
}
.palette-icon {
  font-size: 11px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 6px;
  padding: 2px 7px;
  color: var(--muted);
  white-space: nowrap;
}
.palette-section-title {
  margin-top: 16px;
}
.section-add {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.section-add button {
  font-family: inherit;
  font-size: 13px;
  font-weight: 700;
  color: var(--text);
  background: var(--bg);
  border: 1px dashed var(--border);
  border-radius: 10px;
  padding: 9px 10px;
  cursor: pointer;
}
.canvas-wrap {
  min-width: 0;
  overflow-x: auto;
  padding-bottom: 24px;
}
.canvas-frame {
  margin-inline: auto;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 16px;
  min-height: 420px;
  transition: max-width 0.2s ease;
}
.canvas-frame.device-desktop {
  max-width: 1280px;
}
.canvas-frame.device-tablet {
  max-width: 768px;
}
.canvas-frame.device-phone {
  max-width: 360px;
}
.canvas-empty {
  text-align: center;
  color: var(--muted);
  padding: 64px 16px;
  font-size: 14px;
}
.canvas-section {
  border: 1px dashed var(--border);
  border-radius: 14px;
  padding: 10px;
  margin-bottom: 14px;
  background: var(--surface);
}
.canvas-section.drop-target {
  border-color: var(--accent-a, #d946ef);
  box-shadow: 0 0 0 2px var(--accent-a, #d946ef);
}
.section-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
  flex-wrap: wrap;
}
.section-grip {
  cursor: grab;
  color: var(--muted);
  font-size: 14px;
}
.section-name {
  font-size: 12px;
  font-weight: 700;
  color: var(--muted);
}
.section-spacer,
.block-spacer {
  flex: 1;
}
.section-cols {
  display: grid;
  gap: 10px;
}
.section-cols.cols-1 {
  grid-template-columns: 1fr;
}
.section-cols.cols-2 {
  grid-template-columns: 1fr 1fr;
}
.section-cols.cols-3 {
  grid-template-columns: 1fr 1fr 1fr;
}
.canvas-cell {
  min-width: 0;
  min-height: 90px;
  border: 1px dashed var(--border);
  border-radius: 10px;
  padding: 8px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.canvas-cell.drop-target {
  border-color: var(--accent-a, #d946ef);
  background: color-mix(in srgb, var(--accent-a, #d946ef) 6%, transparent);
}
.cell-empty {
  margin: auto;
  font-size: 12px;
  color: var(--muted);
  text-align: center;
  padding: 20px 8px;
}
.canvas-block {
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--bg);
  cursor: pointer;
  overflow: hidden;
}
.canvas-block.selected {
  border-color: var(--accent-a, #d946ef);
  box-shadow: 0 0 0 2px var(--accent-a, #d946ef);
}
.canvas-block.drop-before {
  box-shadow: 0 -3px 0 0 var(--accent-a, #d946ef);
}
.block-bar {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 6px 10px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
}
.block-type-label {
  font-size: 11px;
  font-weight: 800;
  color: var(--accent-a, #d946ef);
}
.block-preview {
  padding: 10px;
  pointer-events: none;
}
.settings-type {
  font-size: 12px;
  font-weight: 700;
  color: var(--accent-a, #d946ef);
  margin: 0 0 12px;
}
.settings-form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.settings-form label {
  display: flex;
  flex-direction: column;
  gap: 5px;
  font-size: 13px;
  font-weight: 700;
  color: var(--text);
}
.settings-form input[type='text'],
.settings-form input[type='number'],
.settings-form input[type='datetime-local'],
.settings-form select,
.settings-form textarea {
  font-family: inherit;
  font-size: 13px;
  font-weight: 400;
  color: var(--text);
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 9px;
  padding: 8px 10px;
  width: 100%;
  box-sizing: border-box;
}
.settings-form input[type='color'] {
  width: 100%;
  height: 38px;
  padding: 2px;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 9px;
  cursor: pointer;
}
.check-row {
  flex-direction: row !important;
  align-items: center;
  gap: 8px;
  font-weight: 400 !important;
  font-size: 12px !important;
}
.check-row input {
  width: auto !important;
}
.multi-pick {
  display: flex;
  flex-direction: column;
  gap: 4px;
  max-height: 220px;
  overflow-y: auto;
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 10px;
}
.multi-title {
  font-size: 12px;
  font-weight: 800;
  color: var(--muted);
  margin: 4px 0;
}
.settings-delete {
  margin-top: 4px;
  color: #dc2626;
  border-color: #dc2626;
}
@media (max-width: 1100px) {
  .builder-body {
    grid-template-columns: 200px minmax(0, 1fr);
  }
  .settings {
    grid-column: 1 / -1;
    position: static;
    max-height: none;
  }
}
@media (max-width: 760px) {
  .builder-body {
    grid-template-columns: 1fr;
  }
  .palette {
    position: static;
    max-height: none;
  }
  .section-cols.cols-2,
  .section-cols.cols-3 {
    grid-template-columns: 1fr;
  }
  .canvas-frame.device-phone {
    padding: 10px;
  }
}
</style>
