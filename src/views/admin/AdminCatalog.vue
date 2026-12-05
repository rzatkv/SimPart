<template>
  <section class="admin-catalog">
    <div class="catalog-head">
      <h2>کاتالوگ محصولات</h2>
      <p v-if="!canEditCatalog" class="perm-note">دسترسی شما فقط مشاهده است؛ ویرایش کاتالوگ نیازمند دسترسی ویرایش است.</p>
    </div>

    <!-- زبانه‌ها -->
    <div class="tabs" role="tablist" aria-label="دسته‌های کاتالوگ">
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

    <div class="catalog-toolbar">
      <input
        v-model="search"
        type="search"
        class="search-input"
        :placeholder="searchPlaceholder"
        aria-label="جستجو در کاتالوگ"
      />
      <button v-if="canEditCatalog" type="button" class="add-btn" @click="openCreate">افزودن</button>
    </div>

    <p class="catalog-count">{{ faDigits(filteredItems.length) }} مورد</p>

    <div v-if="filteredItems.length === 0" class="empty-note">
      موردی با این مشخصات یافت نشد.
    </div>

    <!-- ===== زبانه سیم‌کارت ===== -->
    <div v-else-if="tab === 'sim'" class="table-wrap">
      <table class="catalog-table">
        <thead>
          <tr>
            <th>شماره</th>
            <th>اپراتور</th>
            <th>نوع</th>
            <th>قیمت</th>
            <th>نوع رند</th>
            <th>وضعیت</th>
            <th>شرایط فروش</th>
            <th v-if="canEditCatalog"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in filteredItems" :key="item.id">
            <td class="num-cell">{{ faDigits(item.number || '') }}</td>
            <td>{{ operatorName(item.operator) }}</td>
            <td>{{ TYPE_LABEL[item.type] || item.type || '—' }}</td>
            <td>{{ faPrice(item.price || 0) }} تومان</td>
            <td>{{ item.round ? 'رند' : 'معمولی' }}</td>
            <td>{{ item.status || '—' }}</td>
            <td>{{ item.condition || '—' }}</td>
            <td v-if="canEditCatalog" class="row-actions">
              <button type="button" class="mini-btn" @click="openEdit(item)">ویرایش</button>
              <button type="button" class="mini-btn danger" @click="askDelete(item)">حذف</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ===== زبانه گوشی ===== -->
    <div v-else-if="tab === 'phone'" class="table-wrap">
      <table class="catalog-table">
        <thead>
          <tr>
            <th>برند / مدل</th>
            <th>رم</th>
            <th>حافظه</th>
            <th>قیمت</th>
            <th>موجودی</th>
            <th v-if="canEditCatalog"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in filteredItems" :key="item.id">
            <td>
              {{ item.brand }} {{ item.model }}
            </td>
            <td>{{ item.ram || '—' }}</td>
            <td>{{ item.storage || '—' }}</td>
            <td>{{ faPrice(item.price || 0) }} تومان</td>
            <td>{{ item.stock == null ? '—' : faDigits(item.stock) }}</td>
            <td v-if="canEditCatalog" class="row-actions">
              <button type="button" class="mini-btn" @click="openEdit(item)">ویرایش</button>
              <button type="button" class="mini-btn danger" @click="askDelete(item)">حذف</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ===== زبانه لوازم جانبی ===== -->
    <div v-else-if="tab === 'accessory'" class="table-wrap">
      <table class="catalog-table">
        <thead>
          <tr>
            <th>نام</th>
            <th>دسته</th>
            <th>برند</th>
            <th>قیمت</th>
            <th>موجودی</th>
            <th v-if="canEditCatalog"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in filteredItems" :key="item.id">
            <td>{{ item.name }}</td>
            <td>{{ accessoryCategoryLabel(item.category) }}</td>
            <td>{{ item.brand || '—' }}</td>
            <td>{{ faPrice(item.price || 0) }} تومان</td>
            <td>{{ item.stock == null ? '—' : faDigits(item.stock) }}</td>
            <td v-if="canEditCatalog" class="row-actions">
              <button type="button" class="mini-btn" @click="openEdit(item)">ویرایش</button>
              <button type="button" class="mini-btn danger" @click="askDelete(item)">حذف</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ===== زبانه پک ===== -->
    <div v-else-if="tab === 'pack'" class="table-wrap">
      <table class="catalog-table">
        <thead>
          <tr>
            <th>نام پک</th>
            <th>اپراتور</th>
            <th>تعداد شماره</th>
            <th>قیمت</th>
            <th v-if="canEditCatalog"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in filteredItems" :key="item.id">
            <td>{{ item.title }}</td>
            <td>{{ operatorName(item.operator) }}</td>
            <td>{{ faDigits((item.numbers || []).length) }} شماره</td>
            <td>{{ faPrice(item.price || 0) }} تومان</td>
            <td v-if="canEditCatalog" class="row-actions">
              <button type="button" class="mini-btn" @click="openEdit(item)">ویرایش</button>
              <button type="button" class="mini-btn danger" @click="askDelete(item)">حذف</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ===== فرم افزودن / ویرایش ===== -->
    <div v-if="formOpen" class="modal-overlay" @click.self="closeForm">
      <div class="modal" role="dialog" aria-modal="true" :aria-label="formTitle">
        <div class="modal-head">
          <h3>{{ formTitle }}</h3>
          <button type="button" class="modal-close" @click="closeForm" aria-label="بستن">×</button>
        </div>

        <form @submit.prevent="saveForm" novalidate>
          <!-- فیلدهای سیم‌کارت -->
          <template v-if="tab === 'sim'">
            <div class="field">
              <label for="f-number">شماره سیم‌کارت *</label>
              <input id="f-number" v-model="form.number" type="text" inputmode="numeric" dir="ltr" placeholder="09121234567" />
              <p v-if="errors.number" class="field-error">{{ errors.number }}</p>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="f-operator">اپراتور *</label>
                <select id="f-operator" v-model="form.operator">
                  <option v-for="op in OPERATORS" :key="op.key" :value="op.key">{{ op.name }}</option>
                </select>
              </div>
              <div class="field">
                <label for="f-type">نوع *</label>
                <select id="f-type" v-model="form.type">
                  <option value="permanent">دائمی</option>
                  <option value="credit">اعتباری</option>
                </select>
              </div>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="f-price">قیمت (تومان) *</label>
                <input id="f-price" v-model="form.price" type="number" min="0" inputmode="numeric" />
                <p v-if="errors.price" class="field-error">{{ errors.price }}</p>
              </div>
              <div class="field">
                <label for="f-status">وضعیت</label>
                <select id="f-status" v-model="form.status">
                  <option value="">—</option>
                  <option value="صفر">صفر</option>
                  <option value="کارکرده">کارکرده</option>
                  <option value="در حد صفر">در حد صفر</option>
                </select>
              </div>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="f-condition">شرایط فروش</label>
                <select id="f-condition" v-model="form.condition">
                  <option value="">—</option>
                  <option value="نقد">نقد</option>
                  <option value="نقد و اقساط">نقد و اقساط</option>
                </select>
              </div>
              <div class="field check-field">
                <label class="check-label">
                  <input v-model="form.round" type="checkbox" />
                  شماره رند است
                </label>
              </div>
            </div>
          </template>

          <!-- فیلدهای گوشی -->
          <template v-else-if="tab === 'phone'">
            <div class="field-row">
              <div class="field">
                <label for="f-brand">برند *</label>
                <input id="f-brand" v-model="form.brand" type="text" placeholder="سامسونگ" />
                <p v-if="errors.brand" class="field-error">{{ errors.brand }}</p>
              </div>
              <div class="field">
                <label for="f-model">مدل *</label>
                <input id="f-model" v-model="form.model" type="text" placeholder="Galaxy A55 5G" />
                <p v-if="errors.model" class="field-error">{{ errors.model }}</p>
              </div>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="f-ram">رم</label>
                <input id="f-ram" v-model="form.ram" type="text" placeholder="۸ گیگابایت" />
              </div>
              <div class="field">
                <label for="f-storage">حافظه</label>
                <input id="f-storage" v-model="form.storage" type="text" placeholder="۲۵۶ گیگابایت" />
              </div>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="f-price">قیمت (تومان) *</label>
                <input id="f-price" v-model="form.price" type="number" min="0" inputmode="numeric" />
                <p v-if="errors.price" class="field-error">{{ errors.price }}</p>
              </div>
              <div class="field">
                <label for="f-stock">موجودی</label>
                <input id="f-stock" v-model="form.stock" type="number" min="0" inputmode="numeric" />
                <p v-if="errors.stock" class="field-error">{{ errors.stock }}</p>
              </div>
            </div>
          </template>

          <!-- فیلدهای لوازم جانبی -->
          <template v-else-if="tab === 'accessory'">
            <div class="field">
              <label for="f-name">نام لوازم جانبی *</label>
              <input id="f-name" v-model="form.name" type="text" placeholder="قاب محافظ سیلیکونی" />
              <p v-if="errors.name" class="field-error">{{ errors.name }}</p>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="f-category">دسته *</label>
                <select id="f-category" v-model="form.category">
                  <option v-for="c in ACCESSORY_CATEGORIES" :key="c.key" :value="c.key">{{ c.label }}</option>
                </select>
              </div>
              <div class="field">
                <label for="f-brand">برند</label>
                <input id="f-brand" v-model="form.brand" type="text" />
              </div>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="f-price">قیمت (تومان) *</label>
                <input id="f-price" v-model="form.price" type="number" min="0" inputmode="numeric" />
                <p v-if="errors.price" class="field-error">{{ errors.price }}</p>
              </div>
              <div class="field">
                <label for="f-stock">موجودی</label>
                <input id="f-stock" v-model="form.stock" type="number" min="0" inputmode="numeric" />
                <p v-if="errors.stock" class="field-error">{{ errors.stock }}</p>
              </div>
            </div>
            <div class="field">
              <label for="f-desc">توضیحات</label>
              <input id="f-desc" v-model="form.desc" type="text" />
            </div>
          </template>

          <!-- فیلدهای پک -->
          <template v-else-if="tab === 'pack'">
            <div class="field">
              <label for="f-title">نام پک *</label>
              <input id="f-title" v-model="form.title" type="text" placeholder="پک سیم‌کارت رند همراه اول" />
              <p v-if="errors.title" class="field-error">{{ errors.title }}</p>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="f-operator">اپراتور *</label>
                <select id="f-operator" v-model="form.operator">
                  <option v-for="op in OPERATORS" :key="op.key" :value="op.key">{{ op.name }}</option>
                </select>
              </div>
              <div class="field">
                <label for="f-price">قیمت (تومان) *</label>
                <input id="f-price" v-model="form.price" type="number" min="0" inputmode="numeric" />
                <p v-if="errors.price" class="field-error">{{ errors.price }}</p>
              </div>
            </div>
            <div class="field">
              <label for="f-numbers">شماره‌های پک (هر شماره در یک خط) *</label>
              <textarea id="f-numbers" v-model="form.numbersText" rows="4" dir="ltr" placeholder="0912 111 2233&#10;0912 111 2234"></textarea>
              <p v-if="errors.numbersText" class="field-error">{{ errors.numbersText }}</p>
            </div>
            <div class="field">
              <label for="f-desc">توضیحات</label>
              <input id="f-desc" v-model="form.desc" type="text" />
            </div>
          </template>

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
        <h3>حذف مورد</h3>
        <p>آیا مطمئن هستید؟ «{{ deleteLabel }}» حذف می‌شود و این کار قابل بازگشت نیست.</p>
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
import { listAdminCatalog, saveAdminCatalogItem, deleteAdminCatalogItem, canAdmin } from '../../data/admin.js'
import { faDigits, faPrice, OPERATORS, operatorByKey, TYPE_LABEL, ACCESSORY_CATEGORIES } from '../../data/store.js'
import { toEnDigits } from '../../data/cart.js'

const TABS = [
  { key: 'sim', label: 'سیم‌کارت‌ها' },
  { key: 'phone', label: 'گوشی‌ها' },
  { key: 'accessory', label: 'لوازم جانبی' },
  { key: 'pack', label: 'پک‌ها' },
]

const tab = ref('sim')
const search = ref('')
const items = ref([])

const formOpen = ref(false)
const editingId = ref(null)
const form = reactive({})
const errors = reactive({})
const deleteTarget = ref(null)

const canEditCatalog = computed(() => {
  try {
    return canAdmin('catalog.edit')
  } catch {
    return false
  }
})

const searchPlaceholder = computed(() => ({
  sim: 'جستجو با شماره یا اپراتور…',
  phone: 'جستجو با برند یا مدل…',
  accessory: 'جستجو با نام یا برند…',
  pack: 'جستجو با نام پک…',
}[tab.value]))

function reload() {
  try {
    items.value = listAdminCatalog(tab.value) || []
  } catch {
    items.value = []
  }
}

reload()

const filteredItems = computed(() => {
  const q = toEnDigits(search.value.trim()).toLowerCase()
  if (!q) return items.value
  return items.value.filter((item) => {
    const hay = [
      toEnDigits(item.number || '').toLowerCase(),
      item.title || '',
      item.name || '',
      item.brand || '',
      item.model || '',
      operatorName(item.operator),
      accessoryCategoryLabel(item.category),
      (item.numbers || []).join(' '),
    ].join(' ').toLowerCase()
    return hay.includes(q)
  })
})

function operatorName(key) {
  return operatorByKey(key)?.name || key || '—'
}

function accessoryCategoryLabel(key) {
  return ACCESSORY_CATEGORIES.find((c) => c.key === key)?.label || key || '—'
}

function switchTab(key) {
  tab.value = key
  search.value = ''
  closeForm()
  deleteTarget.value = null
  reload()
}

function blankForm() {
  return {
    sim: { number: '', operator: 'mci', type: 'permanent', price: '', round: false, status: '', condition: '' },
    phone: { brand: '', model: '', ram: '', storage: '', price: '', stock: '' },
    accessory: { name: '', category: 'case', brand: '', price: '', stock: '', desc: '' },
    pack: { title: '', operator: 'mci', price: '', numbersText: '', desc: '' },
  }[tab.value]
}

function openCreate() {
  if (!canEditCatalog.value) return
  editingId.value = null
  Object.assign(form, blankForm())
  clearErrors()
  formOpen.value = true
}

function openEdit(item) {
  if (!canEditCatalog.value) return
  editingId.value = item.id
  const base = blankForm()
  Object.keys(base).forEach((k) => {
    base[k] = item[k] ?? base[k]
  })
  if (tab.value === 'pack') base.numbersText = (item.numbers || []).join('\n')
  if (tab.value === 'sim') base.number = toEnDigits(String(item.number || '')).replace(/\s/g, '')
  Object.assign(form, base)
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

const formTitle = computed(() => {
  const tabLabel = TABS.find((t) => t.key === tab.value)?.label || ''
  return editingId.value ? `ویرایش ${tabLabel}` : `افزودن ${tabLabel}`
})

function validate() {
  clearErrors()
  let ok = true
  const price = Number(toEnDigits(String(form.price ?? '')))
  if (form.price === '' || form.price == null || Number.isNaN(price) || price <= 0) {
    errors.price = 'قیمت معتبر وارد کنید؛ باید عددی بزرگ‌تر از صفر باشد.'
    ok = false
  }
  if (tab.value === 'sim') {
    const num = toEnDigits(String(form.number || '')).replace(/[\s-]/g, '')
    if (!/^09\d{9}$/.test(num)) {
      errors.number = 'شماره سیم‌کارت معتبر نیست؛ باید ۱۱ رقم و با ۰۹ شروع شود.'
      ok = false
    }
  }
  if (tab.value === 'phone') {
    if (!String(form.brand || '').trim()) {
      errors.brand = 'برند را وارد کنید.'
      ok = false
    }
    if (!String(form.model || '').trim()) {
      errors.model = 'مدل را وارد کنید.'
      ok = false
    }
  }
  if (tab.value === 'accessory' && !String(form.name || '').trim()) {
    errors.name = 'نام لوازم جانبی را وارد کنید.'
    ok = false
  }
  if (tab.value === 'pack') {
    if (!String(form.title || '').trim()) {
      errors.title = 'نام پک را وارد کنید.'
      ok = false
    }
    const nums = String(form.numbersText || '').split('\n').map((n) => n.trim()).filter(Boolean)
    if (nums.length === 0) {
      errors.numbersText = 'دست‌کم یک شماره برای پک وارد کنید.'
      ok = false
    }
  }
  if ((tab.value === 'phone' || tab.value === 'accessory') && form.stock !== '' && form.stock != null) {
    const stock = Number(toEnDigits(String(form.stock)))
    if (Number.isNaN(stock) || stock < 0) {
      errors.stock = 'موجودی باید عددی صفر یا بزرگ‌تر باشد.'
      ok = false
    }
  }
  return ok
}

function saveForm() {
  if (!canEditCatalog.value || !validate()) return
  // String id: admin.js matches upserts with String(x.id) === saved.id,
  // so a numeric base id must go in as a string or a re-edit duplicates.
  const item = { ...(editingId.value != null ? { id: String(editingId.value) } : {}) }
  const price = Math.round(Number(toEnDigits(String(form.price))))
  if (tab.value === 'sim') {
    Object.assign(item, {
      number: toEnDigits(String(form.number)).replace(/[\s-]/g, ''),
      operator: form.operator,
      type: form.type,
      price,
      round: !!form.round,
      status: form.status || undefined,
      condition: form.condition || undefined,
    })
  } else if (tab.value === 'phone') {
    Object.assign(item, {
      brand: String(form.brand).trim(),
      model: String(form.model).trim(),
      ram: String(form.ram || '').trim(),
      storage: String(form.storage || '').trim(),
      price,
      stock: form.stock === '' || form.stock == null ? undefined : Math.round(Number(toEnDigits(String(form.stock)))),
    })
  } else if (tab.value === 'accessory') {
    Object.assign(item, {
      name: String(form.name).trim(),
      category: form.category,
      brand: String(form.brand || '').trim(),
      price,
      stock: form.stock === '' || form.stock == null ? undefined : Math.round(Number(toEnDigits(String(form.stock)))),
      desc: String(form.desc || '').trim(),
    })
  } else if (tab.value === 'pack') {
    Object.assign(item, {
      title: String(form.title).trim(),
      operator: form.operator,
      price,
      numbers: String(form.numbersText).split('\n').map((n) => n.trim()).filter(Boolean),
      desc: String(form.desc || '').trim(),
    })
  }
  try {
    saveAdminCatalogItem(tab.value, item)
    reload()
    closeForm()
  } catch {
    errors.price = errors.price || 'ذخیره انجام نشد؛ دوباره تلاش کنید.'
  }
}

const deleteLabel = computed(() => {
  if (!deleteTarget.value) return ''
  const item = deleteTarget.value
  return item.number || item.title || item.name || `${item.brand || ''} ${item.model || ''}`.trim() || 'این مورد'
})

function askDelete(item) {
  if (!canEditCatalog.value) return
  deleteTarget.value = item
}

function confirmDelete() {
  if (!deleteTarget.value) return
  try {
    deleteAdminCatalogItem(tab.value, deleteTarget.value.id)
    reload()
  } catch {
    /* keep the dialog open on failure */
    return
  }
  deleteTarget.value = null
}
</script>

<style scoped>
.admin-catalog {
  width: 100%;
  max-width: 100%;
  min-width: 0;
}

.catalog-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}

.catalog-head h2 {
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

.catalog-toolbar {
  display: flex;
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
  margin-bottom: 12px;
}

.search-input {
  flex: 1;
  min-width: 220px;
  max-width: 460px;
  padding: 11px 14px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-family: inherit;
  font-size: 14px;
  outline: none;
}

.search-input:focus {
  border-color: var(--accent-a);
}

.search-input::placeholder {
  color: var(--muted);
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

.catalog-count {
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

.catalog-table {
  width: 100%;
  min-width: 640px;
  border-collapse: collapse;
  font-size: 14px;
}

.catalog-table th,
.catalog-table td {
  padding: 11px 14px;
  text-align: right;
  border-bottom: 1px solid var(--border);
  color: var(--text);
  white-space: nowrap;
}

.catalog-table th {
  color: var(--muted);
  font-size: 13px;
  font-weight: 700;
  background: var(--surface-strong);
}

.catalog-table tbody tr:last-child td {
  border-bottom: 0;
}

.num-cell {
  font-weight: 700;
  direction: ltr;
  text-align: right;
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
.field select,
.field textarea {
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
.field select:focus,
.field textarea:focus {
  border-color: var(--accent-a);
}

.field-error {
  margin: 6px 0 0;
  color: #b91c1c;
  font-size: 13px;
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

  .catalog-table {
    min-width: 560px;
  }
}
</style>
