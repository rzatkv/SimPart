<template>
  <section class="section container">
    <div class="section-head">
      <h2>ثبت <span class="grad">آگهی</span></h2>
      <p>شماره موبایل خود را برای فروش ثبت کنید؛ پس از بررسی نمایش داده می‌شود</p>
    </div>

    <div v-if="submitted" class="success-panel">
      <h3>آگهی شما ثبت شد و پس از بررسی نمایش داده می‌شود.</h3>
      <dl class="summary">
        <div><dt>شماره موبایل</dt><dd dir="ltr">{{ submitted.number }}</dd></div>
        <div><dt>اپراتور</dt><dd>{{ submitted.operatorName }}</dd></div>
        <div><dt>نوع</dt><dd>{{ submitted.type }}</dd></div>
        <div><dt>وضعیت</dt><dd>{{ submitted.status }}</dd></div>
        <div><dt>قیمت</dt><dd>{{ faPrice(submitted.price) }} تومان</dd></div>
        <div><dt>شرایط فروش</dt><dd>{{ submitted.condition }}</dd></div>
        <div><dt>نام فروشنده</dt><dd>{{ submitted.seller }}</dd></div>
        <div><dt>موبایل تماس</dt><dd dir="ltr">{{ submitted.contact }}</dd></div>
        <div><dt>تاریخ ثبت</dt><dd>{{ submitted.createdAt }}</dd></div>
      </dl>
      <button type="button" class="submit-btn" @click="resetForm">ثبت آگهی دیگر</button>
    </div>

    <form v-else class="ad-form" @submit.prevent="submitAd" novalidate>
      <div class="field">
        <label for="ad-number">شماره موبایل</label>
        <input id="ad-number" v-model="form.number" type="tel" inputmode="numeric" dir="ltr" placeholder="09123456789" />
        <p v-if="errors.number" class="error">{{ errors.number }}</p>
      </div>

      <div class="field">
        <label for="ad-operator">اپراتور</label>
        <select id="ad-operator" v-model="form.operator">
          <option value="">انتخاب کنید</option>
          <option v-for="op in OPERATORS" :key="op.key" :value="op.key">{{ op.name }}</option>
        </select>
        <p v-if="errors.operator" class="error">{{ errors.operator }}</p>
      </div>

      <div class="field">
        <label for="ad-type">نوع</label>
        <select id="ad-type" v-model="form.type">
          <option value="دائمی">دائمی</option>
          <option value="اعتباری">اعتباری</option>
        </select>
        <p v-if="errors.type" class="error">{{ errors.type }}</p>
      </div>

      <div class="field">
        <label for="ad-status">وضعیت</label>
        <select id="ad-status" v-model="form.status">
          <option value="صفر">صفر</option>
          <option value="کارکرده">کارکرده</option>
          <option value="در حد صفر">در حد صفر</option>
        </select>
        <p v-if="errors.status" class="error">{{ errors.status }}</p>
      </div>

      <div class="field">
        <label for="ad-price">قیمت (تومان)</label>
        <input id="ad-price" v-model="form.price" type="number" min="0" inputmode="numeric" dir="ltr" placeholder="مثلاً ۲۵۰۰۰۰۰" />
        <p v-if="errors.price" class="error">{{ errors.price }}</p>
      </div>

      <div class="field">
        <label for="ad-condition">شرایط فروش</label>
        <select id="ad-condition" v-model="form.condition">
          <option value="نقد">نقد</option>
          <option value="نقد و اقساط">نقد و اقساط</option>
        </select>
        <p v-if="errors.condition" class="error">{{ errors.condition }}</p>
      </div>

      <div class="field">
        <label for="ad-seller">نام فروشنده</label>
        <input id="ad-seller" v-model="form.seller" type="text" placeholder="نام و نام خانوادگی" />
        <p v-if="errors.seller" class="error">{{ errors.seller }}</p>
      </div>

      <div class="field">
        <label for="ad-contact">موبایل تماس</label>
        <input id="ad-contact" v-model="form.contact" type="tel" inputmode="numeric" dir="ltr" placeholder="09123456789" />
        <p v-if="errors.contact" class="error">{{ errors.contact }}</p>
      </div>

      <button type="submit" class="submit-btn">ثبت آگهی</button>
      <p class="demo-note">در نسخه نمایشی، آگهی‌ها فقط در همین صفحه ذخیره می‌شوند.</p>
    </form>

    <div v-if="myAds.length" class="my-ads">
      <h2>آگهی‌های ثبت‌شده من</h2>
      <div class="ads-list">
        <article v-for="ad in myAds" :key="ad.id" class="ad-card">
          <div class="ad-number" dir="ltr">{{ ad.number }}</div>
          <div class="ad-meta">
            <span>{{ ad.operatorName }}</span>
            <span>{{ ad.type }}</span>
            <span>{{ ad.status }}</span>
            <span>{{ ad.condition }}</span>
          </div>
          <div class="ad-price">{{ faPrice(ad.price) }} تومان</div>
          <div class="ad-seller">{{ ad.seller }} — <span dir="ltr">{{ ad.contact }}</span></div>
          <div class="ad-date">{{ ad.createdAt }}</div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref } from 'vue'
import { OPERATORS, faPrice, operatorByKey } from '../data/store.js'
import { isValidMobile, toEnDigits } from '../data/cart.js'

const ADS_KEY = 'simpart-ads'

function loadAds() {
  try {
    const raw = localStorage.getItem(ADS_KEY)
    const parsed = raw ? JSON.parse(raw) : []
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
}

function saveAds(ads) {
  try {
    localStorage.setItem(ADS_KEY, JSON.stringify(ads))
  } catch {
    /* storage unavailable */
  }
}

const emptyForm = () => ({
  number: '',
  operator: '',
  type: 'دائمی',
  status: 'صفر',
  price: '',
  condition: 'نقد',
  seller: '',
  contact: '',
})

const form = ref(emptyForm())
const errors = ref({})
const submitted = ref(null)
const myAds = ref(loadAds())

function submitAd() {
  const errs = {}
  const number = toEnDigits(String(form.value.number || '')).replace(/[\s-]/g, '')
  const contact = toEnDigits(String(form.value.contact || '')).replace(/[\s-]/g, '')
  const priceNum = Number(toEnDigits(String(form.value.price || '')))

  if (!isValidMobile(number)) errs.number = 'شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.'
  if (!form.value.operator) errs.operator = 'اپراتور را انتخاب کنید.'
  if (!form.value.type) errs.type = 'نوع سیم‌کارت را انتخاب کنید.'
  if (!form.value.status) errs.status = 'وضعیت سیم‌کارت را انتخاب کنید.'
  if (!form.value.price || Number.isNaN(priceNum) || priceNum <= 0) errs.price = 'قیمت معتبر وارد کنید.'
  if (!form.value.condition) errs.condition = 'شرایط فروش را انتخاب کنید.'
  if (!String(form.value.seller || '').trim()) errs.seller = 'نام فروشنده را وارد کنید.'
  if (!isValidMobile(contact)) errs.contact = 'موبایل تماس معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.'

  errors.value = errs
  if (Object.keys(errs).length) return

  const ad = {
    id: `AD-${Date.now()}`,
    number,
    operator: form.value.operator,
    operatorName: operatorByKey(form.value.operator).name,
    type: form.value.type,
    status: form.value.status,
    price: priceNum,
    condition: form.value.condition,
    seller: String(form.value.seller).trim(),
    contact,
    createdAt: new Date().toLocaleDateString('fa-IR'),
  }
  const ads = loadAds()
  ads.unshift(ad)
  saveAds(ads)
  myAds.value = ads
  submitted.value = ad
}

function resetForm() {
  form.value = emptyForm()
  errors.value = {}
  submitted.value = null
}
</script>

<style scoped>
.ad-form,
.success-panel {
  max-width: 640px;
  margin-inline: auto;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 24px;
}

.ad-form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.field label {
  font-size: 14px;
  font-weight: 700;
  color: var(--text);
}

.field input,
.field select {
  width: 100%;
  box-sizing: border-box;
  background: var(--bg);
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 10px 12px;
  font-family: inherit;
  font-size: 14px;
}

.field input:focus,
.field select:focus {
  outline: 2px solid var(--accent-a);
  outline-offset: 1px;
}

.error {
  margin: 0;
  color: #ef4444;
  font-size: 13px;
}

.submit-btn {
  grid-column: 1 / -1;
  background: var(--accent-grad);
  color: #fff;
  font-weight: 700;
  font-size: 15px;
  border: none;
  border-radius: 12px;
  padding: 12px 24px;
}

.success-panel .submit-btn {
  display: block;
  width: 100%;
  margin-top: 18px;
}

.demo-note {
  grid-column: 1 / -1;
  margin: 0;
  color: var(--muted);
  font-size: 13px;
  text-align: center;
}

.success-panel h3 {
  margin: 0 0 16px;
  font-size: 17px;
  line-height: 1.9;
  color: var(--text);
}

.summary {
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.summary div {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  border-bottom: 1px dashed var(--border);
  padding-bottom: 8px;
}

.summary dt {
  color: var(--muted);
  font-size: 14px;
}

.summary dd {
  margin: 0;
  color: var(--text);
  font-size: 14px;
  font-weight: 700;
  text-align: left;
}

.my-ads {
  max-width: 900px;
  margin: 36px auto 0;
}

.my-ads h2 {
  font-size: 19px;
  color: var(--text);
  margin: 0 0 14px;
}

.ads-list {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.ad-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.ad-number {
  font-size: 18px;
  font-weight: 800;
  color: var(--text);
  text-align: center;
}

.ad-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  justify-content: center;
}

.ad-meta span {
  background: var(--rond-teal);
  color: #fff;
  font-size: 12px;
  border-radius: 999px;
  padding: 3px 10px;
}

.ad-price {
  text-align: center;
  color: var(--accent-a);
  font-weight: 800;
  font-size: 15px;
}

.ad-seller,
.ad-date {
  text-align: center;
  color: var(--muted);
  font-size: 13px;
}

@media (max-width: 560px) {
  .ad-form {
    grid-template-columns: minmax(0, 1fr);
    padding: 18px 16px;
  }

  .ads-list {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
