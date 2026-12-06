<template>
  <section class="admin-categories">
    <div class="cat-head">
      <h2>دسته‌بندی‌ها</h2>
      <p v-if="!canEditCatalog" class="perm-note">دسترسی شما فقط مشاهده است؛ ویرایش دسته‌بندی نیازمند دسترسی ویرایش است.</p>
    </div>

    <!-- زبانه‌ها -->
    <div class="tabs" role="tablist" aria-label="نوع دسته‌بندی">
      <button
        v-for="t in TABS"
        :key="t.key"
        type="button"
        role="tab"
        class="tab"
        :class="{ active: tab === t.key }"
        @click="switchTab(t.key)"
      >
        {{ t.label }}
      </button>
    </div>

    <div class="cat-toolbar">
      <button v-if="canEditCatalog" type="button" class="add-btn" @click="openCreate">افزودن دسته‌بندی</button>
    </div>

    <p class="cat-count">{{ faDigits(categories.length) }} دسته‌بندی</p>

    <div v-if="categories.length === 0" class="empty-note">
      هنوز دسته‌بندی‌ای برای این نوع ثبت نشده است.
    </div>

    <!-- جدول دسته‌بندی‌ها -->
    <div v-else class="table-wrap">
      <table class="cat-table">
        <thead>
          <tr>
            <th>نام</th>
            <th>slug</th>
            <th>ترتیب</th>
            <th>وضعیت نمایش</th>
            <th v-if="canEditCatalog"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="cat in categories" :key="cat.id">
            <td class="name-cell">{{ cat.name }}</td>
            <td class="slug-cell" dir="ltr">{{ cat.slug }}</td>
            <td>
              <span class="order-num">{{ faDigits(cat.sortOrder) }}</span>
              <span v-if="canEditCatalog" class="order-btns">
                <button type="button" class="order-btn" :disabled="isFirst(cat)" aria-label="بالا" @click="move(cat, 'up')">▲</button>
                <button type="button" class="order-btn" :disabled="isLast(cat)" aria-label="پایین" @click="move(cat, 'down')">▼</button>
              </span>
            </td>
            <td>
              <button
                v-if="canEditCatalog"
                type="button"
                class="visibility-btn"
                :class="{ on: cat.visible }"
                @click="toggleVisible(cat)"
              >
                {{ cat.visible ? 'نمایش' : 'عدم نمایش' }}
              </button>
              <span v-else>{{ cat.visible ? 'نمایش' : 'عدم نمایش' }}</span>
            </td>
            <td v-if="canEditCatalog" class="row-actions">
              <button type="button" class="mini-btn" @click="openEdit(cat)">ویرایش</button>
              <button type="button" class="mini-btn danger" @click="askDelete(cat)">حذف</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- انتساب محصولات به دسته‌بندی -->
    <div class="assign-block">
      <h3>انتساب {{ tabLabel }} به دسته‌بندی</h3>
      <p class="assign-note">برای هر مورد، دسته‌بندی آن را انتخاب کنید؛ دسته‌بندی انتخاب‌شده در فیلتر فروشگاه نمایش داده می‌شود.</p>
      <div v-if="products.length === 0" class="empty-note">موردی برای انتساب نیست.</div>
      <div v-else class="table-wrap">
        <table class="cat-table assign-table" :data-tick="assignTick">
          <thead>
            <tr>
              <th>{{ productLabel }}</th>
              <th>دسته‌بندی</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in products" :key="p.id">
              <td class="name-cell">{{ p.label }}</td>
              <td>
                <select
                  class="assign-select"
                  :value="getProductCategory(tab, p.id) || ''"
                  :disabled="!canEditCatalog"
                  @change="onAssign(p.id, $event.target.value)"
                  :aria-label="`دسته‌بندی ${p.label}`"
                >
                  <option value="">بدون دسته‌بندی</option>
                  <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ===== فرم افزودن / ویرایش ===== -->
    <div v-if="formOpen" class="modal-overlay" @click.self="closeForm">
      <div class="modal" role="dialog" aria-modal="true" :aria-label="formTitle">
        <div class="modal-head">
          <h3>{{ formTitle }}</h3>
          <button type="button" class="modal-close" @click="closeForm" aria-label="بستن">×</button>
        </div>

        <form @submit.prevent="saveForm" novalidate>
          <div class="field">
            <label for="f-name">نام دسته‌بندی *</label>
            <input id="f-name" v-model="form.name" type="text" placeholder="مثلاً رند" @input="onNameInput" />
            <p v-if="errors.name" class="field-error">{{ errors.name }}</p>
          </div>
          <div class="field">
            <label for="f-slug">slug *</label>
            <input id="f-slug" v-model="form.slug" type="text" dir="ltr" placeholder="rand" @input="slugTouched = true" />
            <p class="field-hint">به‌صورت خودکار از روی نام ساخته می‌شود؛ می‌توانید آن را تغییر دهید.</p>
            <p v-if="errors.slug" class="field-error">{{ errors.slug }}</p>
          </div>
          <div class="field-row">
            <div class="field">
              <label for="f-sort">ترتیب</label>
              <input id="f-sort" v-model="form.sortOrder" type="number" min="1" inputmode="numeric" />
            </div>
            <div class="field check-field">
              <label class="check-label">
                <input v-model="form.visible" type="checkbox" />
                نمایش در فروشگاه
              </label>
            </div>
          </div>

          <div class="modal-actions">
            <button type="submit" class="save-btn">ذخیره</button>
            <button type="button" class="cancel-btn" @click="closeForm">انصراف</button>
          </div>
        </form>
      </div>
    </div>

    <!-- ===== تایید حذف ===== -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal confirm-modal" role="alertdialog" aria-modal="true" aria-label="تایید حذف">
        <h3>حذف دسته‌بندی</h3>
        <p>آیا مطمئن هستید؟ دسته‌بندی «{{ deleteTarget.name }}» حذف می‌شود؛ انتساب محصولات به این دسته‌بندی هم برداشته خواهد شد. این کار قابل بازگشت نیست.</p>
        <div class="modal-actions">
          <button type="button" class="danger-btn" @click="confirmDelete">حذف</button>
          <button type="button" class="cancel-btn" @click="deleteTarget = null">انصراف</button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { canAdmin } from '../../data/admin.js'
import {
  faDigits,
  listCategories,
  saveCategory,
  deleteCategory,
  moveCategory,
  assignProductCategory,
  getProductCategory,
  baseProducts,
  slugifyFa,
  CATEGORY_KIND_LABELS,
} from '../../data/campaigns.js'

const TABS = [
  { key: 'sim', label: 'سیم‌کارت' },
  { key: 'phone', label: 'گوشی' },
  { key: 'accessory', label: 'لوازم جانبی' },
  { key: 'pack', label: 'پک' },
]

const tab = ref('sim')
const categories = ref([])
const products = ref([])
const assignTick = ref(0)

const formOpen = ref(false)
const editingId = ref(null)
const form = reactive({ name: '', slug: '', sortOrder: 1, visible: true })
const slugTouched = ref(false)
const errors = reactive({})
const deleteTarget = ref(null)

const canEditCatalog = computed(() => {
  try {
    return canAdmin('catalog.edit')
  } catch {
    return false
  }
})

const tabLabel = computed(() => CATEGORY_KIND_LABELS[tab.value] || tab.value)

const productLabel = computed(() => ({
  sim: 'شماره سیم‌کارت',
  phone: 'گوشی',
  accessory: 'لوازم جانبی',
  pack: 'پک',
}[tab.value] || 'مورد'))

function reload() {
  try {
    categories.value = listCategories(tab.value) || []
  } catch {
    categories.value = []
  }
  try {
    products.value = baseProducts(tab.value) || []
  } catch {
    products.value = []
  }
}

reload()

function switchTab(key) {
  tab.value = key
  closeForm()
  deleteTarget.value = null
  reload()
}

function isFirst(cat) {
  return categories.value.length === 0 || String(categories.value[0].id) === String(cat.id)
}

function isLast(cat) {
  return categories.value.length === 0 || String(categories.value[categories.value.length - 1].id) === String(cat.id)
}

function move(cat, direction) {
  if (!canEditCatalog.value) return
  try {
    moveCategory(cat.id, direction)
    reload()
  } catch {
    /* keep the list as-is on failure */
  }
}

function toggleVisible(cat) {
  if (!canEditCatalog.value) return
  try {
    saveCategory({ ...cat, visible: !cat.visible })
    reload()
  } catch {
    /* keep the list as-is on failure */
  }
}

function onAssign(productId, categoryId) {
  if (!canEditCatalog.value) return
  try {
    assignProductCategory(tab.value, productId, categoryId || null)
    assignTick.value += 1
  } catch {
    /* assignment is local-only; ignore storage failures */
  }
}

function blankForm() {
  return { name: '', slug: '', sortOrder: categories.value.length + 1, visible: true }
}

function openCreate() {
  if (!canEditCatalog.value) return
  editingId.value = null
  Object.assign(form, blankForm())
  slugTouched.value = false
  clearErrors()
  formOpen.value = true
}

function openEdit(cat) {
  if (!canEditCatalog.value) return
  editingId.value = cat.id
  Object.assign(form, {
    name: cat.name,
    slug: cat.slug,
    sortOrder: cat.sortOrder,
    visible: cat.visible !== false,
  })
  slugTouched.value = true
  clearErrors()
  formOpen.value = true
}

function closeForm() {
  formOpen.value = false
  editingId.value = null
  clearErrors()
}

function clearErrors() {
  Object.keys(errors).forEach((k) => delete errors[k])
}

function onNameInput() {
  if (!slugTouched.value) form.slug = slugifyFa(form.name)
}

const formTitle = computed(() => {
  return editingId.value ? `ویرایش دسته‌بندی ${tabLabel.value}` : `افزودن دسته‌بندی ${tabLabel.value}`
})

function validate() {
  clearErrors()
  let ok = true
  if (!String(form.name || '').trim()) {
    errors.name = 'نام دسته‌بندی را وارد کنید.'
    ok = false
  }
  const slug = String(form.slug || '').trim() || slugifyFa(form.name)
  if (!slug) {
    errors.slug = 'slug معتبر وارد کنید.'
    ok = false
  }
  return ok
}

function saveForm() {
  if (!canEditCatalog.value || !validate()) return
  const saved = {
    ...(editingId.value != null ? { id: String(editingId.value) } : {}),
    kind: tab.value,
    name: String(form.name).trim(),
    slug: String(form.slug || '').trim() || slugifyFa(form.name),
    sortOrder: Number(form.sortOrder) || categories.value.length + 1,
    visible: !!form.visible,
  }
  try {
    saveCategory(saved)
    reload()
    closeForm()
  } catch {
    errors.name = errors.name || 'ذخیره انجام نشد؛ دوباره تلاش کنید.'
  }
}

function askDelete(cat) {
  if (!canEditCatalog.value) return
  deleteTarget.value = cat
}

function confirmDelete() {
  if (!deleteTarget.value) return
  try {
    deleteCategory(deleteTarget.value.id)
    reload()
  } catch {
    /* keep the dialog open on failure */
    return
  }
  deleteTarget.value = null
}
</script>

<style scoped>
.admin-categories {
  width: 100%;
  max-width: 100%;
  min-width: 0;
}

.cat-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}

.cat-head h2 {
  margin: 0;
  font-size: 22px;
  font-weight: 800;
  color: var(--text);
}

.perm-note {
  margin: 0;
  color: var(--muted);
  font-size: 13px;
}

.tabs {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}

.tab {
  padding: 9px 18px;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-family: inherit;
  font-size: 14px;
  cursor: pointer;
}

.tab.active {
  background: var(--accent-grad);
  border-color: transparent;
  color: #fff;
  font-weight: 700;
}

.cat-toolbar {
  display: flex;
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
  margin-bottom: 12px;
}

.add-btn {
  padding: 11px 22px;
  border: 0;
  border-radius: var(--radius-sm);
  background: var(--accent-grad);
  color: #fff;
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.cat-count {
  margin: 0 0 12px;
  color: var(--muted);
  font-size: 13px;
}

.table-wrap {
  width: 100%;
  overflow-x: auto;
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
}

.cat-table {
  width: 100%;
  min-width: 560px;
  border-collapse: collapse;
  font-size: 14px;
}

.cat-table th,
.cat-table td {
  padding: 11px 14px;
  text-align: right;
  border-bottom: 1px solid var(--border);
  color: var(--text);
  white-space: nowrap;
}

.cat-table th {
  color: var(--muted);
  font-size: 13px;
  font-weight: 700;
  background: var(--surface-strong);
}

.cat-table tbody tr:last-child td {
  border-bottom: 0;
}

.name-cell {
  font-weight: 700;
}

.slug-cell {
  color: var(--muted);
  font-size: 13px;
}

.order-num {
  display: inline-block;
  min-width: 24px;
  text-align: center;
  font-weight: 700;
}

.order-btns {
  display: inline-flex;
  flex-direction: column;
  vertical-align: middle;
  margin-inline-start: 6px;
}

.order-btn {
  padding: 0 6px;
  border: 0;
  background: transparent;
  color: var(--text);
  font-size: 10px;
  line-height: 1.3;
  cursor: pointer;
}

.order-btn:disabled {
  opacity: 0.3;
  cursor: default;
}

.visibility-btn {
  padding: 6px 14px;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface-strong);
  color: var(--muted);
  font-family: inherit;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}

.visibility-btn.on {
  background: rgba(22, 163, 74, 0.14);
  border-color: rgba(22, 163, 74, 0.45);
  color: #15803d;
}

.row-actions {
  text-align: left;
  white-space: nowrap;
}

.mini-btn {
  padding: 6px 12px;
  margin-inline-start: 6px;
  border-radius: 9px;
  border: 1px solid var(--border);
  background: var(--surface-strong);
  color: var(--text);
  font-family: inherit;
  font-size: 13px;
  cursor: pointer;
}

.mini-btn.danger {
  color: #b91c1c;
  border-color: rgba(220, 38, 38, 0.4);
}

.empty-note {
  padding: 32px 16px;
  text-align: center;
  color: var(--muted);
  border: 1px dashed var(--border);
  border-radius: var(--radius-sm);
  background: var(--surface);
}

.assign-block {
  margin-top: 32px;
}

.assign-block h3 {
  margin: 0 0 6px;
  font-size: 18px;
  font-weight: 800;
  color: var(--text);
}

.assign-note {
  margin: 0 0 12px;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.8;
}

.assign-table {
  min-width: 420px;
}

.assign-select {
  width: 100%;
  max-width: 320px;
  padding: 8px 10px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-family: inherit;
  font-size: 14px;
  cursor: pointer;
}

/* ---- Modal ---- */
.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 60;
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding: 24px 16px;
  overflow-y: auto;
  background: rgba(10, 12, 32, 0.55);
}

.modal {
  width: 100%;
  max-width: 560px;
  margin: auto 0;
  padding: 20px 22px;
  border: 1px solid var(--border);
  border-radius: var(--radius);
  background: var(--surface-solid);
  color: var(--text);
  box-shadow: var(--shadow);
}

.modal-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.modal-head h3 {
  margin: 0;
  font-size: 18px;
  font-weight: 800;
}

.modal-close {
  width: 32px;
  height: 32px;
  border: 0;
  border-radius: 50%;
  background: var(--chip-bg);
  color: var(--text);
  font-size: 20px;
  line-height: 1;
  cursor: pointer;
}

.field {
  margin-bottom: 14px;
  min-width: 0;
}

.field-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.field label {
  display: block;
  margin-bottom: 6px;
  font-size: 13px;
  font-weight: 700;
  color: var(--text);
}

.field input,
.field select {
  width: 100%;
  padding: 10px 12px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-family: inherit;
  font-size: 14px;
  outline: none;
  box-sizing: border-box;
}

.field input:focus,
.field select:focus {
  border-color: var(--accent-a);
}

.field-error {
  margin: 6px 0 0;
  color: #b91c1c;
  font-size: 13px;
}

.field-hint {
  margin: 6px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.check-field {
  display: flex;
  align-items: flex-end;
}

.check-label {
  display: flex;
  align-items: center;
  gap: 8px;
  padding-bottom: 10px;
  font-weight: 700;
  font-size: 14px;
  cursor: pointer;
}

.check-label input {
  width: auto;
  accent-color: var(--accent-a);
}

.modal-actions {
  display: flex;
  gap: 10px;
  margin-top: 18px;
}

.save-btn {
  padding: 11px 26px;
  border: 0;
  border-radius: var(--radius-sm);
  background: var(--accent-grad);
  color: #fff;
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.cancel-btn {
  padding: 11px 22px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.danger-btn {
  padding: 11px 26px;
  border: 0;
  border-radius: var(--radius-sm);
  background: #dc2626;
  color: #fff;
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.confirm-modal p {
  margin: 0 0 8px;
  color: var(--text);
  font-size: 14px;
  line-height: 1.9;
}

@media (max-width: 560px) {
  .field-row {
    grid-template-columns: 1fr;
  }

  .cat-table {
    min-width: 480px;
  }
}
</style>
