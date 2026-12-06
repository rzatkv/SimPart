<template>
  <section class="section container">
    <div class="section-head">
      <h2>دامنه <span class="grad">اینترنتی</span></h2>
      <p>نام دامنه موردنظرتان را جستجو کنید؛ اگر در لیست فروش سیم‌پارت باشد، می‌توانید همان‌جا به سبد خرید اضافه‌اش کنید.</p>
    </div>

    <!-- جستجو و بررسی -->
    <form class="domain-form" @submit.prevent="check">
      <label class="name-field">
        <span>نام دامنه</span>
        <input v-model="name" type="text" dir="ltr" placeholder="simpart" />
      </label>
      <label>
        <span>پسوند</span>
        <select v-model="tld">
          <option value=".ir">.ir</option>
          <option value=".com">.com</option>
          <option value=".net">.net</option>
        </select>
      </label>
      <button type="submit" class="add-cart-btn domain-btn">بررسی</button>
    </form>
    <p v-if="checkError" class="error">{{ checkError }}</p>

    <!-- نتیجه بررسی -->
    <div v-if="checked" class="check-result">
      <div v-if="match" class="match-card">
        <p class="match-name" dir="ltr">{{ match.name }}</p>
        <p class="match-status">{{ match.status }}</p>
        <p class="match-price">
          <b>{{ faPrice(match.price) }}</b>
          <span>تومان</span>
        </p>
        <button class="add-cart-btn" @click="add(match)">افزودن به سبد خرید</button>
      </div>
      <p v-else class="no-match">
        این دامنه در لیست فروش نیست.
      </p>
    </div>

    <!-- دامنه‌های موجود -->
    <div class="section-head sub-head">
      <h2>دامنه‌های <span class="grad">موجود</span></h2>
      <p>دامنه‌هایی که همین حالا می‌توانید بخرید</p>
    </div>
    <div class="domain-grid">
      <article v-for="d in DOMAINS" :key="d.id" class="domain-card">
        <p class="domain-name" dir="ltr">{{ d.name }}</p>
        <p class="domain-status">{{ d.status }}</p>
        <p class="domain-price">
          <b>{{ faPrice(d.price) }}</b>
          <span>تومان</span>
        </p>
        <button class="add-cart-btn" @click="add(d)">افزودن به سبد خرید</button>
      </article>
    </div>

    <!-- چطور دامنه بخریم؟ -->
    <div class="section-head sub-head">
      <h2>چطور دامنه <span class="grad">بخریم؟</span></h2>
    </div>
    <ol class="steps">
      <li>
        <span class="step-num">۱</span>
        <h3>جستجو</h3>
        <p>نام دامنه را جستجو کنید و از موجود بودن آن مطمئن شوید.</p>
      </li>
      <li>
        <span class="step-num">۲</span>
        <h3>ثبت سفارش</h3>
        <p>دامنه را به سبد خرید اضافه کنید و سفارش را ثبت کنید.</p>
      </li>
      <li>
        <span class="step-num">۳</span>
        <h3>انتقال مالکیت</h3>
        <p>پس از پرداخت، مالکیت دامنه به نام شما منتقل می‌شود.</p>
      </li>
    </ol>
  </section>
</template>

<script setup>
import { ref } from 'vue'
import { DOMAINS, faPrice } from '../data/store.js'
import { addToCart, toEnDigits } from '../data/cart.js'

const name = ref('')
const tld = ref('.ir')
const checked = ref(false)
const match = ref(null)
const checkError = ref('')

function normalizeName(raw) {
  let n = toEnDigits(String(raw || '')).trim().toLowerCase()
  n = n.replace(/^https?:\/\//, '').replace(/^www\./, '')
  n = n.replace(/[^a-z0-9-]/g, '')
  return n
}

function check() {
  checkError.value = ''
  const base = normalizeName(name.value)
  if (!base) {
    checkError.value = 'نام دامنه را وارد کنید.'
    checked.value = false
    match.value = null
    return
  }
  const full = base + tld.value
  match.value = DOMAINS.find((d) => d.name.toLowerCase() === full) || null
  checked.value = true
}

function add(d) {
  addToCart({
    key: `domain-${d.id}`,
    kind: 'domain',
    title: d.name,
    subtitle: `دامنه — ${d.status}`,
    price: d.price,
  })
}
</script>

<style scoped>
.domain-form {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 24px;
  display: grid;
  grid-template-columns: 1fr 140px auto;
  gap: 12px;
  align-items: end;
  max-width: 720px;
}
.domain-form label {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 13px;
  color: var(--muted);
}
.domain-form input,
.domain-form select {
  width: 100%;
  box-sizing: border-box;
  padding: 11px 12px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--surface-solid);
  color: var(--text);
  font-family: inherit;
  font-size: 15px;
}
.domain-btn {
  padding: 11px 30px;
  white-space: nowrap;
}
.error {
  margin: 12px 0 0;
  color: #ef4444;
  font-size: 14px;
}
.check-result {
  margin-top: 18px;
  max-width: 720px;
}
.match-card {
  background: var(--surface);
  border: 2px solid #ec008c;
  border-radius: 16px;
  padding: 20px;
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 14px;
}
.match-name {
  font-size: 19px;
  font-weight: 700;
  color: var(--text);
  margin: 0;
}
.match-status {
  font-size: 13px;
  color: var(--muted);
  margin: 0;
}
.match-price {
  font-size: 16px;
  color: var(--text);
  margin: 0;
}
.match-price span {
  font-size: 12px;
  color: var(--muted);
}
.match-card .add-cart-btn {
  margin-inline-start: auto;
}
.no-match {
  margin: 0;
  padding: 16px 18px;
  border: 1px dashed var(--border);
  border-radius: 14px;
  background: var(--surface);
  color: var(--muted);
  font-size: 14px;
  line-height: 1.9;
}
.sub-head {
  margin-top: 40px;
}
.domain-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}
.domain-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 18px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.domain-name {
  margin: 0;
  font-size: 17px;
  font-weight: 700;
  color: var(--text);
  text-align: center;
}
.domain-status {
  margin: 0;
  font-size: 12px;
  color: var(--muted);
  text-align: center;
}
.domain-price {
  margin: 0;
  font-size: 15px;
  color: var(--text);
  text-align: center;
}
.domain-price span {
  font-size: 12px;
  color: var(--muted);
}
.domain-card .add-cart-btn {
  margin-top: auto;
  width: 100%;
}
.steps {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
}
.steps li {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 20px;
  text-align: center;
}
.step-num {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: var(--accent-grad);
  color: #fff;
  font-size: 18px;
  font-weight: 700;
}
.steps h3 {
  margin: 12px 0 6px;
  font-size: 16px;
  color: var(--text);
}
.steps p {
  margin: 0;
  font-size: 14px;
  line-height: 1.9;
  color: var(--muted);
}
@media (max-width: 886px) {
  .domain-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .steps { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
  .domain-form { grid-template-columns: 1fr; padding: 18px 14px; }
  .domain-btn { width: 100%; }
  .domain-grid { grid-template-columns: 1fr; }
  .match-card { flex-direction: column; align-items: stretch; text-align: center; }
  .match-card .add-cart-btn { margin-inline-start: 0; }
}
</style>
