<template>
  <section class="admin-campaigns">
    <div class="camp-head">
      <h2>کمپین‌ها و تخفیف‌ها</h2>
      <p v-if="!canEditContent && !canEditDiscounts" class="perm-note">دسترسی شما فقط مشاهده است؛ ویرایش کمپین و تخفیف نیازمند دسترسی ویرایش است.</p>
    </div>

    <!-- زبانه‌ها -->
    <div class="tabs" role="tablist" aria-label="بخش‌های کمپین و تخفیف">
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

    <!-- ===== زبانه کمپین‌ها ===== -->
    <template v-if="tab === 'campaigns'">
      <div class="camp-toolbar">
        <button v-if="canEditContent" type="button" class="add-btn" @click="openCampaignCreate">افزودن کمپین</button>
      </div>

      <p class="camp-count">{{ faDigits(campaigns.length) }} کمپین</p>

      <div v-if="campaigns.length === 0" class="empty-note">
        هنوز کمپینی ثبت نشده است.
      </div>

      <div v-else class="table-wrap">
        <table class="camp-table">
          <thead>
            <tr>
              <th>عنوان</th>
              <th>slug</th>
              <th>تخفیف</th>
              <th>بازه زمانی</th>
              <th>زمان باقی‌مانده</th>
              <th>وضعیت</th>
              <th>گروه هدف</th>
              <th v-if="canEditContent"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in campaigns" :key="c.id">
              <td class="name-cell">{{ c.title }}</td>
              <td class="slug-cell" dir="ltr">{{ c.slug }}</td>
              <td>{{ discountText(c) }}</td>
              <td class="date-cell">{{ faDateShort(c.startsAt) }} تا {{ faDateShort(c.endsAt) }}</td>
              <td class="countdown-cell">{{ countdownText(c) }}</td>
              <td>
                <span class="status-chip" :class="c.status === 'published' ? 'published' : 'draft'">
                  {{ c.status === 'published' ? 'منتشرشده' : 'پیش‌نویس' }}
                </span>
              </td>
              <td>{{ groupName(c.targetGroupId) }}</td>
              <td v-if="canEditContent" class="row-actions">
                <button type="button" class="mini-btn" @click="openCampaignEdit(c)">ویرایش</button>
                <button type="button" class="mini-btn" @click="togglePublish(c)">
                  {{ c.status === 'published' ? 'عدم انتشار' : 'انتشار' }}
                </button>
                <button type="button" class="mini-btn danger" @click="askDeleteCampaign(c)">حذف</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- ===== زبانه تخفیف‌ها ===== -->
    <template v-else>
      <div class="camp-toolbar">
        <button v-if="canEditDiscounts" type="button" class="add-btn" @click="openDiscountCreate">افزودن تخفیف</button>
      </div>

      <p class="camp-count">{{ faDigits(discounts.length) }} تخفیف</p>

      <div v-if="discounts.length === 0" class="empty-note">
        هنوز تخفیفی ثبت نشده است.
      </div>

      <div v-else class="table-wrap">
        <table class="camp-table">
          <thead>
            <tr>
              <th>کد</th>
              <th>نوع</th>
              <th>مقدار</th>
              <th>اعمال روی</th>
              <th>بازه زمانی</th>
              <th>وضعیت</th>
              <th v-if="canEditDiscounts"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="d in discounts" :key="d.id">
              <td class="code-cell" dir="ltr">{{ d.code }}</td>
              <td>{{ d.type === 'percent' ? 'درصدی' : 'مبلغ ثابت' }}</td>
              <td>{{ discountAmountText(d) }}</td>
              <td>{{ appliesToLabel(d.appliesTo) }}</td>
              <td class="date-cell">{{ discountRangeText(d) }}</td>
              <td>
                <span class="status-chip" :class="d.active ? 'published' : 'draft'">
                  {{ d.active ? 'فعال' : 'غیرفعال' }}
                </span>
              </td>
              <td v-if="canEditDiscounts" class="row-actions">
                <button type="button" class="mini-btn" @click="openDiscountEdit(d)">ویرایش</button>
                <button type="button" class="mini-btn danger" @click="askDeleteDiscount(d)">حذف</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- ===== فرم کمپین ===== -->
    <div v-if="campaignFormOpen" class="modal-overlay" @click.self="closeCampaignForm">
      <div class="modal" role="dialog" aria-modal="true" aria-label="فرم کمپین">
        <div class="modal-head">
          <h3>{{ campaignEditingId ? 'ویرایش کمپین' : 'افزودن کمپین' }}</h3>
          <button type="button" class="modal-close" @click="closeCampaignForm" aria-label="بستن">×</button>
        </div>

        <form @submit.prevent="saveCampaignForm" novalidate>
          <div class="field">
            <label for="c-title">عنوان کمپین *</label>
            <input id="c-title" v-model="campaignForm.title" type="text" placeholder="مثلاً جشنواره سیم‌پارت" @input="onCampaignTitleInput" />
            <p v-if="campaignErrors.title" class="field-error">{{ campaignErrors.title }}</p>
          </div>
          <div class="field">
            <label for="c-slug">slug *</label>
            <input id="c-slug" v-model="campaignForm.slug" type="text" dir="ltr" placeholder="festival-simpart" @input="campaignSlugTouched = true" />
            <p class="field-hint">به‌صورت خودکار از روی عنوان ساخته می‌شود؛ می‌توانید آن را تغییر دهید.</p>
          </div>
          <div class="field">
            <label for="c-banner">متن بنر</label>
            <input id="c-banner" v-model="campaignForm.banner" type="text" placeholder="متنی که در بنر جشنواره نمایش داده می‌شود" />
          </div>
          <div class="field-row">
            <div class="field">
              <label for="c-starts">تاریخ شروع</label>
              <input id="c-starts" v-model="campaignForm.startsAt" type="date" />
            </div>
            <div class="field">
              <label for="c-ends">تاریخ پایان</label>
              <input id="c-ends" v-model="campaignForm.endsAt" type="date" />
              <p v-if="campaignErrors.endsAt" class="field-error">{{ campaignErrors.endsAt }}</p>
            </div>
          </div>
          <p v-if="campaignForm.endsAt" class="countdown-preview">
            پیش‌نمایش شمارش معکوس: {{ countdownText({ endsAt: dateInputToIso(campaignForm.endsAt, true) }) }}
          </p>
          <div class="field-row">
            <div class="field">
              <label for="c-dtype">نوع تخفیف</label>
              <select id="c-dtype" v-model="campaignForm.discountType">
                <option value="percent">درصدی</option>
                <option value="fixed">مبلغ ثابت (تومان)</option>
              </select>
            </div>
            <div class="field">
              <label for="c-dvalue">{{ campaignForm.discountType === 'percent' ? 'مقدار تخفیف (درصد)' : 'مقدار تخفیف (تومان)' }}</label>
              <input id="c-dvalue" v-model="campaignForm.discountValue" type="number" min="0" inputmode="numeric" />
              <p v-if="campaignErrors.discountValue" class="field-error">{{ campaignErrors.discountValue }}</p>
            </div>
          </div>
          <div class="field">
            <label for="c-applies">اعمال روی</label>
            <select id="c-applies" v-model="campaignForm.appliesTo" @change="campaignForm.targetIds = []">
              <option value="store">کل فروشگاه</option>
              <option value="category">دسته‌بندی</option>
              <option value="product">محصول</option>
            </select>
          </div>
          <div v-if="campaignForm.appliesTo === 'category'" class="field">
            <label for="c-targets-cat">دسته‌بندی‌های هدف</label>
            <select id="c-targets-cat" v-model="campaignForm.targetIds" multiple size="4">
              <option v-for="c in allCategories" :key="c.id" :value="c.id">{{ categoryOptionLabel(c) }}</option>
            </select>
          </div>
          <div v-if="campaignForm.appliesTo === 'product'" class="field">
            <label for="c-targets-prod">محصولات هدف</label>
            <select id="c-targets-prod" v-model="campaignForm.targetIds" multiple size="6">
              <option v-for="p in allProducts" :key="p.key" :value="p.key">{{ p.label }}</option>
            </select>
          </div>
          <div class="field">
            <label for="c-featured">محصولات ویژه کمپین</label>
            <select id="c-featured" v-model="campaignForm.featuredProductIds" multiple size="6">
              <option v-for="p in allProducts" :key="p.key" :value="p.key">{{ p.label }}</option>
            </select>
            <p class="field-hint">محصولات ویژه در بنر و صفحه کمپین نمایش داده می‌شوند.</p>
          </div>
          <div class="field-row">
            <div class="field">
              <label for="c-group">گروه هدف</label>
              <select id="c-group" v-model="campaignForm.targetGroupId">
                <option :value="null">همه کاربران</option>
                <option v-for="g in groups" :key="g.id" :value="String(g.id)">{{ g.name }}</option>
              </select>
              <p v-if="groups.length === 0" class="field-hint">هنوز گروه کاربری‌ای ثبت نشده است؛ کمپین برای همه کاربران اعمال می‌شود.</p>
            </div>
            <div class="field">
              <label for="c-status">وضعیت</label>
              <select id="c-status" v-model="campaignForm.status">
                <option value="draft">پیش‌نویس</option>
                <option value="published">منتشرشده</option>
              </select>
            </div>
          </div>

          <div class="modal-actions">
            <button type="submit" class="save-btn">ذخیره</button>
            <button type="button" class="cancel-btn" @click="closeCampaignForm">انصراف</button>
          </div>
        </form>
      </div>
    </div>

    <!-- ===== فرم تخفیف ===== -->
    <div v-if="discountFormOpen" class="modal-overlay" @click.self="closeDiscountForm">
      <div class="modal" role="dialog" aria-modal="true" aria-label="فرم تخفیف">
        <div class="modal-head">
          <h3>{{ discountEditingId ? 'ویرایش تخفیف' : 'افزودن تخفیف' }}</h3>
          <button type="button" class="modal-close" @click="closeDiscountForm" aria-label="بستن">×</button>
        </div>

        <form @submit.prevent="saveDiscountForm" novalidate>
          <div class="field-row">
            <div class="field">
              <label for="d-code">کد تخفیف *</label>
              <input id="d-code" v-model="discountForm.code" type="text" dir="ltr" placeholder="SIMPART10" />
              <p v-if="discountErrors.code" class="field-error">{{ discountErrors.code }}</p>
            </div>
            <div class="field">
              <label for="d-type">نوع</label>
              <select id="d-type" v-model="discountForm.type">
                <option value="percent">درصدی</option>
                <option value="fixed">مبلغ ثابت (تومان)</option>
              </select>
            </div>
          </div>
          <div class="field">
            <label for="d-value">{{ discountForm.type === 'percent' ? 'مقدار (درصد)' : 'مقدار (تومان)' }}</label>
            <input id="d-value" v-model="discountForm.value" type="number" min="0" inputmode="numeric" />
            <p v-if="discountErrors.value" class="field-error">{{ discountErrors.value }}</p>
          </div>
          <div class="field">
            <label for="d-applies">اعمال روی</label>
            <select id="d-applies" v-model="discountForm.appliesTo" @change="discountForm.targetIds = []">
              <option value="store">کل فروشگاه</option>
              <option value="category">دسته‌بندی</option>
              <option value="product">محصول</option>
            </select>
          </div>
          <div v-if="discountForm.appliesTo === 'category'" class="field">
            <label for="d-targets-cat">دسته‌بندی‌های هدف</label>
            <select id="d-targets-cat" v-model="discountForm.targetIds" multiple size="4">
              <option v-for="c in allCategories" :key="c.id" :value="c.id">{{ categoryOptionLabel(c) }}</option>
            </select>
          </div>
          <div v-if="discountForm.appliesTo === 'product'" class="field">
            <label for="d-targets-prod">محصولات هدف</label>
            <select id="d-targets-prod" v-model="discountForm.targetIds" multiple size="6">
              <option v-for="p in allProducts" :key="p.key" :value="p.key">{{ p.label }}</option>
            </select>
          </div>
          <div class="field-row">
            <div class="field">
              <label for="d-starts">تاریخ شروع</label>
              <input id="d-starts" v-model="discountForm.startsAt" type="date" />
            </div>
            <div class="field">
              <label for="d-ends">تاریخ پایان</label>
              <input id="d-ends" v-model="discountForm.endsAt" type="date" />
            </div>
          </div>
          <div class="field check-field">
            <label class="check-label">
              <input v-model="discountForm.active" type="checkbox" />
              تخفیف فعال است
            </label>
          </div>

          <div class="modal-actions">
            <button type="submit" class="save-btn">ذخیره</button>
            <button type="button" class="cancel-btn" @click="closeDiscountForm">انصراف</button>
          </div>
        </form>
      </div>
    </div>

    <!-- ===== تایید حذف ===== -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal confirm-modal" role="alertdialog" aria-modal="true" aria-label="تایید حذف">
        <h3>حذف {{ deleteTarget.kind === 'campaign' ? 'کمپین' : 'تخفیف' }}</h3>
        <p>آیا مطمئن هستید؟ «{{ deleteTarget.label }}» حذف می‌شود و این کار قابل بازگشت نیست.</p>
        <div class="modal-actions">
          <button type="button" class="danger-btn" @click="confirmDelete">حذف</button>
          <button type="button" class="cancel-btn" @click="deleteTarget = null">انصراف</button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue'
import { canAdmin } from '../../data/admin.js'
import {
  faDigits,
  faPrice,
  listCategories,
  listCampaigns,
  saveCampaign,
  deleteCampaign,
  getActiveCampaigns,
  countdownTo,
  listDiscounts,
  saveDiscount,
  deleteDiscount,
  discountValue,
  loadGroups,
  slugifyFa,
  baseProducts,
  CATEGORY_KIND_LABELS,
} from '../../data/campaigns.js'

const TABS = [
  { key: 'campaigns', label: 'کمپین‌ها' },
  { key: 'discounts', label: 'تخفیف‌ها' },
]

const tab = ref('campaigns')
const campaigns = ref([])
const discounts = ref([])
const groups = ref([])
const nowTick = ref(Date.now())
let tickTimer = null

const campaignFormOpen = ref(false)
const campaignEditingId = ref(null)
const campaignForm = reactive({
  title: '', slug: '', banner: '', startsAt: '', endsAt: '',
  discountType: 'percent', discountValue: 10, appliesTo: 'store',
  targetIds: [], featuredProductIds: [], targetGroupId: null, status: 'draft',
})
const campaignSlugTouched = ref(false)
const campaignErrors = reactive({})

const discountFormOpen = ref(false)
const discountEditingId = ref(null)
const discountForm = reactive({
  code: '', type: 'percent', value: 10, appliesTo: 'store',
  targetIds: [], startsAt: '', endsAt: '', active: true,
})
const discountErrors = reactive({})

const deleteTarget = ref(null)

const canEditContent = computed(() => {
  try {
    return canAdmin('content.edit')
  } catch {
    return false
  }
})

// Discounts are catalog/pricing data; gated on catalog.edit.
const canEditDiscounts = computed(() => {
  try {
    return canAdmin('catalog.edit')
  } catch {
    return false
  }
})

const allCategories = computed(() => {
  try {
    return listCategories() || []
  } catch {
    return []
  }
})

// Every shop product, keyed "kind:id" so campaign/discount targets are unambiguous.
const allProducts = computed(() => {
  const out = []
  ;['sim', 'phone', 'accessory', 'pack'].forEach((kind) => {
    try {
      baseProducts(kind).forEach((p) => {
        out.push({ key: `${kind}:${p.id}`, kind, id: p.id, label: `${CATEGORY_KIND_LABELS[kind]} — ${p.label}` })
      })
    } catch {
      /* skip a kind whose base data fails to load */
    }
  })
  return out
})

function reload() {
  try {
    campaigns.value = listCampaigns() || []
  } catch {
    campaigns.value = []
  }
  try {
    discounts.value = listDiscounts() || []
  } catch {
    discounts.value = []
  }
}

reload()

onMounted(async () => {
  tickTimer = setInterval(() => {
    nowTick.value = Date.now()
  }, 1000)
  try {
    groups.value = (await loadGroups()) || []
  } catch {
    groups.value = []
  }
})

onUnmounted(() => {
  if (tickTimer) clearInterval(tickTimer)
})

function switchTab(key) {
  tab.value = key
  closeCampaignForm()
  closeDiscountForm()
  deleteTarget.value = null
  reload()
}

// ---- Date helpers (ISO <-> date input, fa-IR display) ----
function isoToDateInput(iso) {
  if (!iso) return ''
  const d = new Date(iso)
  if (Number.isNaN(d.getTime())) return ''
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

function dateInputToIso(dateStr, endOfDay = false) {
  if (!dateStr) return null
  const d = new Date(`${dateStr}T${endOfDay ? '23:59:59' : '00:00:00'}`)
  if (Number.isNaN(d.getTime())) return null
  return d.toISOString()
}

function faDateShort(iso) {
  if (!iso) return '—'
  const d = new Date(iso)
  if (Number.isNaN(d.getTime())) return '—'
  return d.toLocaleDateString('fa-IR')
}

function appliesToLabel(appliesTo) {
  return { store: 'کل فروشگاه', category: 'دسته‌بندی', product: 'محصول' }[appliesTo] || 'کل فروشگاه'
}

function categoryOptionLabel(c) {
  return `${CATEGORY_KIND_LABELS[c.kind] || c.kind} — ${c.name}`
}

function groupName(groupId) {
  if (groupId === null || groupId === undefined || groupId === '') return 'همه کاربران'
  const g = groups.value.find((x) => String(x.id) === String(groupId))
  return g ? g.name : 'همه کاربران'
}

// ---- Countdown ----
function countdownText(campaign) {
  if (!campaign || !campaign.endsAt) return '—'
  const parts = countdownTo(campaign.endsAt, new Date(nowTick.value))
  if (parts.expired) return 'پایان یافته'
  const bits = []
  if (parts.days > 0) bits.push(`${faDigits(parts.days)} روز`)
  bits.push(`${faDigits(parts.hours)} ساعت`)
  bits.push(`${faDigits(parts.minutes)} دقیقه`)
  bits.push(`${faDigits(parts.seconds)} ثانیه`)
  return bits.join(' و ')
}

function discountText(c) {
  if (c.discountType === 'fixed') return `${faPrice(c.discountValue || 0)} تومان`
  return `${faDigits(c.discountValue || 0)}٪`
}

function discountAmountText(d) {
  const v = discountValue(d)
  return d.type === 'fixed' ? `${faPrice(v)} تومان` : `${faDigits(v)}٪`
}

function discountRangeText(d) {
  const start = d.startsAt ? faDateShort(d.startsAt) : 'بدون محدودیت'
  const end = d.endsAt ? faDateShort(d.endsAt) : 'بدون محدودیت'
  if (!d.startsAt && !d.endsAt) return 'بدون محدودیت زمانی'
  return `${start} تا ${end}`
}

// ---- Campaign form ----
function blankCampaignForm() {
  const today = isoToDateInput(new Date().toISOString())
  const nextWeek = isoToDateInput(new Date(Date.now() + 7 * 86400000).toISOString())
  return {
    title: '', slug: '', banner: '', startsAt: today, endsAt: nextWeek,
    discountType: 'percent', discountValue: 10, appliesTo: 'store',
    targetIds: [], featuredProductIds: [], targetGroupId: null, status: 'draft',
  }
}

function openCampaignCreate() {
  if (!canEditContent.value) return
  campaignEditingId.value = null
  Object.assign(campaignForm, blankCampaignForm())
  campaignSlugTouched.value = false
  clearCampaignErrors()
  campaignFormOpen.value = true
}

function openCampaignEdit(c) {
  if (!canEditContent.value) return
  campaignEditingId.value = c.id
  Object.assign(campaignForm, {
    title: c.title,
    slug: c.slug,
    banner: c.banner || '',
    startsAt: isoToDateInput(c.startsAt),
    endsAt: isoToDateInput(c.endsAt),
    discountType: c.discountType || 'percent',
    discountValue: c.discountValue ?? 0,
    appliesTo: c.appliesTo || 'store',
    targetIds: Array.isArray(c.targetIds) ? [...c.targetIds] : [],
    featuredProductIds: Array.isArray(c.featuredProductIds) ? [...c.featuredProductIds] : [],
    targetGroupId: c.targetGroupId === null || c.targetGroupId === undefined ? null : String(c.targetGroupId),
    status: c.status || 'draft',
  })
  campaignSlugTouched.value = true
  clearCampaignErrors()
  campaignFormOpen.value = true
}

function closeCampaignForm() {
  campaignFormOpen.value = false
  campaignEditingId.value = null
  clearCampaignErrors()
}

function clearCampaignErrors() {
  Object.keys(campaignErrors).forEach((k) => delete campaignErrors[k])
}

function onCampaignTitleInput() {
  if (!campaignSlugTouched.value) campaignForm.slug = slugifyFa(campaignForm.title)
}

function validateCampaign() {
  clearCampaignErrors()
  let ok = true
  if (!String(campaignForm.title || '').trim()) {
    campaignErrors.title = 'عنوان کمپین را وارد کنید.'
    ok = false
  }
  const value = Number(campaignForm.discountValue)
  if (campaignForm.discountValue === '' || campaignForm.discountValue == null || Number.isNaN(value) || value <= 0) {
    campaignErrors.discountValue = 'مقدار تخفیف باید عددی بزرگ‌تر از صفر باشد.'
    ok = false
  }
  if (campaignForm.discountType === 'percent' && value > 100) {
    campaignErrors.discountValue = 'درصد تخفیف نمی‌تواند بیشتر از ۱۰۰ باشد.'
    ok = false
  }
  if (campaignForm.startsAt && campaignForm.endsAt && campaignForm.endsAt < campaignForm.startsAt) {
    campaignErrors.endsAt = 'تاریخ پایان نمی‌تواند پیش از تاریخ شروع باشد.'
    ok = false
  }
  return ok
}

function saveCampaignForm() {
  if (!canEditContent.value || !validateCampaign()) return
  const payload = {
    ...(campaignEditingId.value != null ? { id: String(campaignEditingId.value) } : {}),
    title: String(campaignForm.title).trim(),
    slug: String(campaignForm.slug || '').trim() || slugifyFa(campaignForm.title),
    banner: String(campaignForm.banner || '').trim(),
    startsAt: dateInputToIso(campaignForm.startsAt) || new Date().toISOString(),
    endsAt: dateInputToIso(campaignForm.endsAt, true) || new Date(Date.now() + 7 * 86400000).toISOString(),
    discountType: campaignForm.discountType,
    discountValue: Math.max(0, Number(campaignForm.discountValue) || 0),
    appliesTo: campaignForm.appliesTo,
    targetIds: [...campaignForm.targetIds],
    featuredProductIds: [...campaignForm.featuredProductIds],
    targetGroupId: campaignForm.targetGroupId === null || campaignForm.targetGroupId === undefined || campaignForm.targetGroupId === '' ? null : String(campaignForm.targetGroupId),
    status: campaignForm.status,
  }
  try {
    saveCampaign(payload)
    reload()
    closeCampaignForm()
  } catch {
    campaignErrors.title = campaignErrors.title || 'ذخیره انجام نشد؛ دوباره تلاش کنید.'
  }
}

function togglePublish(c) {
  if (!canEditContent.value) return
  try {
    saveCampaign({ ...c, status: c.status === 'published' ? 'draft' : 'published' })
    reload()
  } catch {
    /* keep the list as-is on failure */
  }
}

function askDeleteCampaign(c) {
  if (!canEditContent.value) return
  deleteTarget.value = { kind: 'campaign', id: c.id, label: c.title }
}

// ---- Discount form ----
function blankDiscountForm() {
  return {
    code: '', type: 'percent', value: 10, appliesTo: 'store',
    targetIds: [], startsAt: '', endsAt: '', active: true,
  }
}

function openDiscountCreate() {
  if (!canEditDiscounts.value) return
  discountEditingId.value = null
  Object.assign(discountForm, blankDiscountForm())
  clearDiscountErrors()
  discountFormOpen.value = true
}

function openDiscountEdit(d) {
  if (!canEditDiscounts.value) return
  discountEditingId.value = d.id
  Object.assign(discountForm, {
    code: d.code,
    type: d.type || 'percent',
    value: discountValue(d),
    appliesTo: d.appliesTo || 'store',
    targetIds: Array.isArray(d.targetIds) ? [...d.targetIds] : [],
    startsAt: isoToDateInput(d.startsAt),
    endsAt: isoToDateInput(d.endsAt),
    active: d.active !== false,
  })
  clearDiscountErrors()
  discountFormOpen.value = true
}

function closeDiscountForm() {
  discountFormOpen.value = false
  discountEditingId.value = null
  clearDiscountErrors()
}

function clearDiscountErrors() {
  Object.keys(discountErrors).forEach((k) => delete discountErrors[k])
}

function validateDiscount() {
  clearDiscountErrors()
  let ok = true
  if (!String(discountForm.code || '').trim()) {
    discountErrors.code = 'کد تخفیف را وارد کنید.'
    ok = false
  }
  const value = Number(discountForm.value)
  if (discountForm.value === '' || discountForm.value == null || Number.isNaN(value) || value <= 0) {
    discountErrors.value = 'مقدار تخفیف باید عددی بزرگ‌تر از صفر باشد.'
    ok = false
  }
  if (discountForm.type === 'percent' && value > 100) {
    discountErrors.value = 'درصد تخفیف نمی‌تواند بیشتر از ۱۰۰ باشد.'
    ok = false
  }
  return ok
}

function saveDiscountForm() {
  if (!canEditDiscounts.value || !validateDiscount()) return
  const payload = {
    ...(discountEditingId.value != null ? { id: String(discountEditingId.value) } : {}),
    code: String(discountForm.code).trim().toUpperCase(),
    type: discountForm.type,
    value: Math.max(0, Number(discountForm.value) || 0),
    appliesTo: discountForm.appliesTo,
    targetIds: [...discountForm.targetIds],
    startsAt: dateInputToIso(discountForm.startsAt),
    endsAt: dateInputToIso(discountForm.endsAt, true),
    active: !!discountForm.active,
  }
  try {
    saveDiscount(payload)
    reload()
    closeDiscountForm()
  } catch {
    discountErrors.code = discountErrors.code || 'ذخیره انجام نشد؛ دوباره تلاش کنید.'
  }
}

function askDeleteDiscount(d) {
  if (!canEditDiscounts.value) return
  deleteTarget.value = { kind: 'discount', id: d.id, label: d.code }
}

// ---- Delete confirm ----
function confirmDelete() {
  if (!deleteTarget.value) return
  try {
    if (deleteTarget.value.kind === 'campaign') deleteCampaign(deleteTarget.value.id)
    else deleteDiscount(deleteTarget.value.id)
    reload()
  } catch {
    /* keep the dialog open on failure */
    return
  }
  deleteTarget.value = null
}

// Re-exported for the homepage festival banner (FE-PB wires it in HomeView).
defineExpose({ getActiveCampaigns })
</script>

<style scoped>
.admin-campaigns {
  width: 100%;
  max-width: 100%;
  min-width: 0;
}

.camp-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}

.camp-head h2 {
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

.camp-toolbar {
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

.camp-count {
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

.camp-table {
  width: 100%;
  min-width: 720px;
  border-collapse: collapse;
  font-size: 14px;
}

.camp-table th,
.camp-table td {
  padding: 11px 14px;
  text-align: right;
  border-bottom: 1px solid var(--border);
  color: var(--text);
  white-space: nowrap;
}

.camp-table th {
  color: var(--muted);
  font-size: 13px;
  font-weight: 700;
  background: var(--surface-strong);
}

.camp-table tbody tr:last-child td {
  border-bottom: 0;
}

.name-cell {
  font-weight: 700;
}

.slug-cell,
.code-cell {
  color: var(--muted);
  font-size: 13px;
}

.date-cell,
.countdown-cell {
  font-size: 13px;
}

.countdown-cell {
  color: var(--accent-a, #ec008c);
  font-weight: 700;
}

.status-chip {
  display: inline-block;
  padding: 3px 12px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
  background: var(--surface-strong);
  color: var(--muted);
  border: 1px solid var(--border);
}

.status-chip.published {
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

.countdown-preview {
  margin: 0 0 14px;
  padding: 10px 14px;
  border-radius: 10px;
  border: 1px dashed var(--border);
  background: var(--surface);
  color: var(--text);
  font-size: 13px;
  font-weight: 700;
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

.field select[multiple] {
  padding: 6px;
}

.field select[multiple] option {
  padding: 6px 8px;
  border-radius: 6px;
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

  .camp-table {
    min-width: 640px;
  }
}
</style>
