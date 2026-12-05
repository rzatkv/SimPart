<template>
  <section class="admin-settings">
    <div class="page-head">
      <div>
        <h2>تنظیمات فروشگاه</h2>
        <p>هزینه ارسال، کدهای تخفیف و اطلاعات فروشگاه.</p>
      </div>
    </div>

    <div v-if="!canEdit" class="deny-note">
      <h3>دسترسی ندارید</h3>
      <p>مشاهده و ویرایش تنظیمات فروشگاه فقط برای مدیر امکان‌پذیر است.</p>
    </div>

    <form v-else class="settings-form" @submit.prevent="onSave" novalidate>
      <!-- Shipping -->
      <div class="card">
        <h3>هزینه ارسال</h3>
        <div class="form-row">
          <div class="form-field">
            <label for="st-shipping">هزینه ارسال (تومان) <span class="req">*</span></label>
            <input id="st-shipping" v-model="form.shippingFee" class="form-input" type="text" inputmode="numeric" dir="ltr" @input="onNumberInput('shippingFee')" />
            <span v-if="errors.shippingFee" class="field-error">{{ errors.shippingFee }}</span>
          </div>
          <div class="form-field">
            <label for="st-free-min">حداقل مبلغ ارسال رایگان (تومان) <span class="req">*</span></label>
            <input id="st-free-min" v-model="form.freeShippingMin" class="form-input" type="text" inputmode="numeric" dir="ltr" @input="onNumberInput('freeShippingMin')" />
            <span v-if="errors.freeShippingMin" class="field-error">{{ errors.freeShippingMin }}</span>
          </div>
        </div>
        <p class="field-hint">سفارش‌هایی با مبلغ برابر یا بیشتر از حداقل مبلغ، ارسال رایگان دارند.</p>
      </div>

      <!-- Promo codes -->
      <div class="card">
        <h3>کدهای تخفیف</h3>
        <div v-if="form.promoCodes.length === 0" class="empty-note small">هنوز کد تخفیفی ثبت نشده است.</div>
        <ul class="promo-list">
          <li v-for="(p, i) in form.promoCodes" :key="i" class="promo-row">
            <span class="promo-code" dir="ltr">{{ p.code }}</span>
            <span class="promo-pct">{{ faDigits(p.percent) }}٪ تخفیف</span>
            <button type="button" class="btn-remove" @click="removePromo(i)">حذف</button>
          </li>
        </ul>
        <div class="form-row promo-add">
          <div class="form-field">
            <label for="st-promo-code">کد تخفیف</label>
            <input id="st-promo-code" v-model="newPromo.code" class="form-input" type="text" dir="ltr" placeholder="مثلاً SIMPART10" />
          </div>
          <div class="form-field">
            <label for="st-promo-pct">درصد تخفیف (۱ تا ۱۰۰)</label>
            <input id="st-promo-pct" v-model="newPromo.percent" class="form-input" type="text" inputmode="numeric" dir="ltr" placeholder="۱۰" />
          </div>
          <div class="form-field promo-add-btn">
            <button type="button" class="btn-ghost" @click="addPromo">افزودن کد</button>
          </div>
        </div>
        <span v-if="errors.promo" class="field-error">{{ errors.promo }}</span>
      </div>

      <!-- Store info (sender block for postal label) -->
      <div class="card">
        <h3>اطلاعات فرستنده (روی برچسب پستی چاپ می‌شود)</h3>
        <div class="form-row">
          <div class="form-field">
            <label for="st-store-name">نام فروشگاه <span class="req">*</span></label>
            <input id="st-store-name" v-model="form.store.name" class="form-input" type="text" placeholder="سیم‌پارت" />
            <span v-if="errors.storeName" class="field-error">{{ errors.storeName }}</span>
          </div>
          <div class="form-field">
            <label for="st-store-phone">تلفن</label>
            <input id="st-store-phone" v-model="form.store.phone" class="form-input" type="text" dir="ltr" />
          </div>
        </div>
        <div class="form-field">
          <label for="st-store-address">آدرس</label>
          <textarea id="st-store-address" v-model="form.store.address" class="form-input" rows="2" placeholder="آدرس فروشگاه" />
        </div>
        <div class="form-field">
          <label for="st-store-postal">کد پستی</label>
          <input id="st-store-postal" v-model="form.store.postalCode" class="form-input" type="text" inputmode="numeric" dir="ltr" />
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn-primary">ذخیره تنظیمات</button>
        <p v-if="saved" class="success-note">تنظیمات با موفقیت ذخیره شد.</p>
      </div>
    </form>
  </section>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { faDigits, faPrice } from '../../data/store.js'
import { toEnDigits } from '../../data/cart.js'
import { getAdminSettings, saveAdminSettings, canAdmin } from '../../data/admin.js'

const canEdit = canAdmin('settings.edit')
const saved = ref(false)
const errors = reactive({ shippingFee: '', freeShippingMin: '', promo: '', storeName: '' })
const newPromo = reactive({ code: '', percent: '' })

const form = reactive({
  shippingFee: '',
  freeShippingMin: '',
  promoCodes: [],
  store: { name: '', address: '', phone: '', postalCode: '' },
})

function loadSettings() {
  let s = null
  try {
    s = getAdminSettings()
  } catch {
    s = null
  }
  if (!s) return
  form.shippingFee = s.shippingFee !== undefined && s.shippingFee !== null ? faPrice(Number(s.shippingFee)) : ''
  form.freeShippingMin = s.freeShippingMin !== undefined && s.freeShippingMin !== null ? faPrice(Number(s.freeShippingMin)) : ''
  form.promoCodes = Array.isArray(s.promoCodes)
    ? s.promoCodes.map((p) => ({ code: String(p.code || '').trim(), percent: Number(p.percent || 0) }))
    : []
  const store = s.store || {}
  form.store.name = store.name || ''
  form.store.address = store.address || ''
  form.store.phone = store.phone || ''
  form.store.postalCode = store.postalCode || ''
}
loadSettings()

function parseAmount(text) {
  const digits = toEnDigits(String(text || '')).replace(/\D/g, '')
  return digits ? Number(digits) : null
}

function onNumberInput(field) {
  const value = parseAmount(form[field])
  form[field] = value === null ? '' : faPrice(value)
  saved.value = false
}

function addPromo() {
  errors.promo = ''
  const code = String(newPromo.code || '').trim().toUpperCase()
  const percent = parseAmount(newPromo.percent)
  if (!code) {
    errors.promo = 'کد تخفیف را وارد کنید.'
    return
  }
  if (percent === null || percent < 1 || percent > 100) {
    errors.promo = 'درصد تخفیف باید بین ۱ تا ۱۰۰ باشد.'
    return
  }
  if (form.promoCodes.some((p) => p.code === code)) {
    errors.promo = 'این کد تخفیف قبلاً ثبت شده است.'
    return
  }
  form.promoCodes.push({ code, percent })
  newPromo.code = ''
  newPromo.percent = ''
}

function removePromo(index) {
  form.promoCodes.splice(index, 1)
}

function onSave() {
  errors.shippingFee = ''
  errors.freeShippingMin = ''
  errors.promo = ''
  errors.storeName = ''
  saved.value = false
  let ok = true
  const shippingFee = parseAmount(form.shippingFee)
  const freeShippingMin = parseAmount(form.freeShippingMin)
  if (shippingFee === null || shippingFee < 0) {
    errors.shippingFee = 'هزینه ارسال را وارد کنید (عدد صفر یا بیشتر).'
    ok = false
  }
  if (freeShippingMin === null || freeShippingMin < 0) {
    errors.freeShippingMin = 'حداقل مبلغ ارسال رایگان را وارد کنید (عدد صفر یا بیشتر).'
    ok = false
  }
  if (!form.store.name.trim()) {
    errors.storeName = 'نام فروشگاه را وارد کنید.'
    ok = false
  }
  if (!ok) return
  saveAdminSettings({
    shippingFee,
    freeShippingMin,
    promoCodes: form.promoCodes.map((p) => ({ code: p.code, percent: p.percent })),
    store: {
      name: form.store.name.trim(),
      address: form.store.address.trim(),
      phone: toEnDigits(String(form.store.phone || '')).replace(/[^\d+]/g, ''),
      postalCode: toEnDigits(String(form.store.postalCode || '')).replace(/\D/g, ''),
    },
  })
  saved.value = true
}
</script>

<style scoped>
.admin-settings { display: flex; flex-direction: column; gap: 16px; max-width: 720px; }
.page-head h2 { margin: 0; font-size: 20px; color: var(--text); }
.page-head p { margin: 6px 0 0; font-size: 14px; color: var(--muted); line-height: 1.9; }
.deny-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 22px; text-align: center;
}
.deny-note h3 { margin: 0; font-size: 18px; color: var(--text); }
.deny-note p { margin: 10px 0 0; font-size: 14px; color: var(--muted); line-height: 2; }
.settings-form { display: flex; flex-direction: column; gap: 16px; max-width: 100%; }
.card {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 20px; display: flex; flex-direction: column; gap: 14px; max-width: 100%;
}
.card h3 { margin: 0; font-size: 16px; color: var(--text); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.req { color: #ef4444; }
.field-hint { margin: 0; font-size: 12px; color: var(--muted); line-height: 1.8; }
.promo-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px; }
.promo-row {
  display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
  background: var(--bg); border: 1px solid var(--border); border-radius: 12px; padding: 10px 14px;
}
.promo-code { font-weight: 700; font-size: 14px; color: var(--text); }
.promo-pct { font-size: 13px; color: var(--muted); }
.btn-remove {
  margin-inline-start: auto; background: transparent; color: #dc2626; border: 1px solid #fecaca;
  border-radius: 10px; padding: 6px 14px; cursor: pointer; font-family: inherit; font-size: 13px; font-weight: 700;
}
html[data-theme="dark"] .btn-remove { border-color: #7f1d1d; }
.promo-add { align-items: end; }
.promo-add-btn { display: flex; }
.btn-ghost {
  background: var(--bg); color: var(--text); border: 1px solid var(--border);
  border-radius: 12px; padding: 11px 18px; cursor: pointer; font-family: inherit; font-size: 14px; font-weight: 700;
  white-space: nowrap;
}
.btn-primary {
  background: var(--accent-grad); color: #fff; border: 0; border-radius: 12px;
  padding: 12px 26px; cursor: pointer; font-family: inherit; font-size: 14px; font-weight: 700;
}
.form-actions { display: flex; flex-direction: column; gap: 12px; align-items: flex-start; }
.success-note {
  margin: 0; padding: 12px 14px; border-radius: 10px; width: 100%;
  background: #dcfce7; color: #15803d; font-size: 14px; font-weight: 700; line-height: 1.9;
}
html[data-theme="dark"] .success-note { background: #14532d; color: #bbf7d0; }
.empty-note {
  background: var(--bg); border: 1px dashed var(--border); border-radius: 12px;
  padding: 16px; text-align: center; color: var(--muted); font-size: 14px; line-height: 2;
}
.empty-note.small { padding: 14px; }
@media (max-width: 560px) {
  .form-row { grid-template-columns: 1fr; }
  .card { padding: 16px 14px; }
  .page-head h2 { font-size: 18px; }
  .promo-add-btn { justify-content: stretch; }
  .promo-add-btn .btn-ghost { width: 100%; }
}
</style>
