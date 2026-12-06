<template>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <h2>دفترچه <span class="grad">آدرس</span></h2>
        <p>آدرس‌های تحویل شما؛ آدرس پیش‌فرض در ثبت سفارش پیشنهاد می‌شود.</p>
      </div>

      <div class="addr-layout">
        <!-- Saved addresses -->
        <div class="addr-list">
          <article v-for="a in addresses" :key="a.id" class="addr-card" :class="{ def: a.isDefault }">
            <div class="addr-head">
              <b>{{ a.name }}</b>
              <span v-if="a.isDefault" class="def-badge">پیش‌فرض</span>
            </div>
            <p>{{ a.province }}، {{ a.city }}، {{ a.address }}</p>
            <p>
              <span dir="ltr">{{ faDigits(a.mobile) }}</span>
              <span v-if="a.postalCode"> — کد پستی <span dir="ltr">{{ faDigits(a.postalCode) }}</span></span>
            </p>
            <div class="addr-actions">
              <button v-if="!a.isDefault" type="button" class="row-link" @click="setDefaultAddress(a.id)">پیش‌فرض شود</button>
              <button type="button" class="row-link" @click="startEdit(a)">ویرایش</button>
              <button type="button" class="row-link danger" @click="onRemove(a.id)">حذف</button>
            </div>
          </article>
          <div v-if="addresses.length === 0" class="empty-note">هنوز آدرسی ثبت نکرده‌اید.</div>
        </div>

        <!-- Add / edit form -->
        <form class="addr-form" @submit.prevent="onSubmit" novalidate>
          <h3>{{ editingId ? 'ویرایش آدرس' : 'افزودن آدرس جدید' }}</h3>
          <div class="form-field">
            <label for="ad-name">نام گیرنده <span class="req">*</span></label>
            <input id="ad-name" v-model="form.name" class="form-input" type="text" placeholder="مثلاً رضا کریمی" />
            <span v-if="errors.name" class="field-error">{{ errors.name }}</span>
          </div>
          <div class="form-field">
            <label for="ad-mobile">موبایل <span class="req">*</span></label>
            <input id="ad-mobile" v-model="form.mobile" class="form-input" type="tel" dir="ltr" placeholder="09123456789" />
            <span v-if="errors.mobile" class="field-error">{{ errors.mobile }}</span>
          </div>
          <div class="form-row">
            <div class="form-field">
              <label for="ad-province">استان <span class="req">*</span></label>
              <select id="ad-province" v-model="form.province" class="form-input">
                <option value="">انتخاب استان</option>
                <option v-for="p in PROVINCES" :key="p.name" :value="p.name">{{ p.name }}</option>
              </select>
              <span v-if="errors.province" class="field-error">{{ errors.province }}</span>
            </div>
            <div class="form-field">
              <label for="ad-city">شهر <span class="req">*</span></label>
              <select id="ad-city" v-model="form.city" class="form-input" :disabled="!form.province">
                <option value="">{{ form.province ? 'انتخاب شهر' : 'اول استان را انتخاب کنید' }}</option>
                <option v-for="c in cities" :key="c" :value="c">{{ c }}</option>
              </select>
              <span v-if="errors.city" class="field-error">{{ errors.city }}</span>
            </div>
          </div>
          <div class="form-field">
            <label for="ad-address">آدرس <span class="req">*</span></label>
            <textarea id="ad-address" v-model="form.address" class="form-input" rows="2" placeholder="خیابان، پلاک، واحد" />
            <span v-if="errors.address" class="field-error">{{ errors.address }}</span>
          </div>
          <div class="form-field">
            <label for="ad-postal">کد پستی <span class="req">*</span></label>
            <input id="ad-postal" v-model="form.postalCode" class="form-input" type="text" inputmode="numeric" dir="ltr" placeholder="۱۰ رقمی" maxlength="10" />
            <span v-if="errors.postalCode" class="field-error">{{ errors.postalCode }}</span>
          </div>
          <div class="modal-actions">
            <button type="submit" class="slide-cta">{{ editingId ? 'ذخیره تغییرات' : 'افزودن آدرس' }}</button>
            <button v-if="editingId" type="button" class="ghost-btn" @click="cancelEdit">انصراف</button>
          </div>
        </form>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, computed, watch, nextTick } from 'vue'
import { faDigits, PROVINCES } from '../../data/store.js'
import { isValidMobile, toEnDigits, showToast } from '../../data/cart.js'
import { addresses, addAddress, updateAddress, removeAddress, setDefaultAddress } from '../../data/panel.js'

const editingId = ref('')
const form = reactive({ name: '', mobile: '', province: '', city: '', address: '', postalCode: '' })
const errors = reactive({ name: '', mobile: '', province: '', city: '', address: '', postalCode: '' })

const cities = computed(() => {
  const p = PROVINCES.find((x) => x.name === form.province)
  return p ? p.cities : []
})

let suppressCityReset = false

watch(() => form.province, () => {
  if (suppressCityReset) return
  form.city = ''
})

function resetForm() {
  editingId.value = ''
  form.name = ''
  form.mobile = ''
  form.province = ''
  form.city = ''
  form.address = ''
  form.postalCode = ''
  Object.keys(errors).forEach((k) => { errors[k] = '' })
}

function startEdit(a) {
  editingId.value = a.id
  // The province watcher runs after this function; keep it from clearing
  // the city we are about to prefill.
  suppressCityReset = true
  form.name = a.name
  form.mobile = a.mobile
  form.province = a.province
  form.city = a.city
  form.address = a.address
  form.postalCode = a.postalCode
  Object.keys(errors).forEach((k) => { errors[k] = '' })
  nextTick(() => { suppressCityReset = false })
}

function cancelEdit() {
  resetForm()
}

function validate() {
  Object.keys(errors).forEach((k) => { errors[k] = '' })
  let ok = true
  if (!form.name.trim() || form.name.trim().length < 3) {
    errors.name = 'نام و نام خانوادگی گیرنده را کامل وارد کنید.'
    ok = false
  }
  if (!isValidMobile(form.mobile)) {
    errors.mobile = 'شماره موبایل معتبر نیست؛ باید ۱۱ رقم و با ۰۹ شروع شود.'
    ok = false
  }
  if (!form.province) {
    errors.province = 'استان را انتخاب کنید.'
    ok = false
  }
  if (!form.city) {
    errors.city = 'شهر را انتخاب کنید.'
    ok = false
  }
  if (!form.address.trim()) {
    errors.address = 'آدرس را وارد کنید.'
    ok = false
  }
  const postal = toEnDigits(String(form.postalCode || '')).replace(/\D/g, '')
  if (!postal) {
    errors.postalCode = 'کد پستی را وارد کنید.'
    ok = false
  } else if (postal.length !== 10) {
    errors.postalCode = 'کد پستی باید ۱۰ رقم باشد.'
    ok = false
  }
  return ok
}

function onSubmit() {
  if (!validate()) return
  const data = {
    name: form.name.trim(),
    mobile: toEnDigits(form.mobile.trim()),
    province: form.province,
    city: form.city,
    address: form.address.trim(),
    postalCode: toEnDigits(String(form.postalCode || '')).replace(/\D/g, ''),
  }
  if (editingId.value) {
    updateAddress(editingId.value, data)
    showToast('آدرس به‌روزرسانی شد')
  } else {
    addAddress(data)
    showToast('آدرس اضافه شد')
  }
  resetForm()
}

function onRemove(id) {
  removeAddress(id)
  if (editingId.value === id) resetForm()
  showToast('آدرس حذف شد')
}
</script>

<style scoped>
.addr-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
.addr-list { display: flex; flex-direction: column; gap: 14px; }
.addr-card {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: var(--radius); padding: 18px 20px;
}
.addr-card.def { border-color: var(--accent-a); }
.addr-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
.addr-head b { font-size: 15px; color: var(--text); }
.def-badge {
  background: var(--accent-grad); color: #fff; border-radius: 999px;
  padding: 3px 12px; font-size: 12px; font-weight: 700;
}
.addr-card p { margin: 8px 0 0; font-size: 14px; color: var(--muted); line-height: 1.9; }
.addr-actions { display: flex; gap: 16px; margin-top: 12px; flex-wrap: wrap; }
.row-link { background: none; border: 0; padding: 0; color: var(--accent-a); font-size: 13px; font-weight: 700; cursor: pointer; font-family: inherit; }
.row-link.danger { color: #dc2626; }
.addr-form {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 22px; display: flex; flex-direction: column; gap: 14px;
  position: sticky; top: 84px;
}
.addr-form h3 { margin: 0; font-size: 17px; color: var(--text); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.req { color: #ef4444; }
.modal-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
.ghost-btn {
  background: transparent; color: var(--text); border: 1px solid var(--border);
  border-radius: 12px; padding: 11px 18px; font-weight: 700; font-family: inherit;
  cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px;
}
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 15px; line-height: 2;
}
@media (max-width: 860px) {
  .addr-layout { grid-template-columns: 1fr; }
  .addr-form { position: static; }
}
@media (max-width: 560px) {
  .form-row { grid-template-columns: 1fr; }
  .addr-form { padding: 18px 14px; }
}
</style>
