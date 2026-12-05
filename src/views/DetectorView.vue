<template>
  <section class="section container">
    <div class="section-head">
      <h2>تشخیص نوع <span class="grad">رند</span></h2>
      <p>شماره موبایل خود را وارد کنید تا ببینید چه الگوی رندی دارد؛ همه‌چیز همین‌جا و بدون ارسال به سرور انجام می‌شود.</p>
    </div>

    <form class="detector-form" @submit.prevent="analyze">
      <label>
        <span>شماره موبایل</span>
        <input
          v-model="input"
          type="text"
          inputmode="numeric"
          dir="ltr"
          placeholder="0912 111 2233"
          maxlength="14"
        />
      </label>
      <button type="submit" class="add-cart-btn detector-btn">تشخیص نوع رند</button>
      <p v-if="error" class="error">{{ error }}</p>
    </form>

    <div class="examples">
      <span>مثال‌ها:</span>
      <button type="button" @click="fill('09121112233')">۰۹۱۲ ۱۱۱ ۲۲۳۳</button>
      <button type="button" @click="fill('09121234567')">۰۹۱۲ ۱۲۳ ۴۵۶۷</button>
      <button type="button" @click="fill('09121005000')">۰۹۱۲ ۱۰۰ ۵۰۰۰</button>
    </div>

    <div v-if="analyzed" class="result">
      <p class="result-number">
        شماره <b dir="ltr">{{ faDigits(analyzedNumber) }}</b>
        <span v-if="!plain"> دارای الگوی رند است</span>
        <span v-else> الگوی رند ندارد</span>
      </p>
      <div class="type-grid">
        <article
          v-for="t in RAND_TYPES"
          :key="t.key"
          class="type-card"
          :class="{ matched: matchedKeys.includes(t.key), dimmed: !matchedKeys.includes(t.key) }"
        >
          <h3>{{ t.label }}</h3>
          <p>{{ t.desc }}</p>
          <p class="type-example" dir="ltr">{{ faDigits(t.example) }}</p>
          <span v-if="matchedKeys.includes(t.key) && t.key === 'special' && plain" class="type-badge">معمولی</span>
          <span v-else-if="matchedKeys.includes(t.key)" class="type-badge">تطابق دارد</span>
        </article>
      </div>
      <p v-if="plain" class="no-pattern">
        الگوی خاصی پیدا نشد؛ شماره شما معمولی است.
      </p>
      <p class="result-cta">
        دنبال شماره رند هستید؟ <a :href="link('/sim')">مشاهده شماره‌های رند</a>
      </p>
    </div>
  </section>
</template>

<script setup>
import { ref } from 'vue'
import { RAND_TYPES, faDigits } from '../data/store.js'
import { toEnDigits } from '../data/cart.js'
import { link } from '../router.js'

const input = ref('')
const error = ref('')
const analyzed = ref(false)
const analyzedNumber = ref('')
const matchedKeys = ref([])
const plain = ref(false)

function fill(value) {
  input.value = value
  error.value = ''
  analyze()
}

function hasRepeatRun(digits) {
  // 3+ identical digits in a row (e.g. 111 in 0912 111 2233 — a real rond
  // pattern in the Iranian market; the old 4+ rule wrongly called it plain).
  return /(.)\1{2,}/.test(digits)
}

function hasSequenceRun(digits) {
  for (let i = 0; i <= digits.length - 4; i++) {
    const w = digits.slice(i, i + 4).split('').map(Number)
    const up = w.every((d, j) => j === 0 || d === w[j - 1] + 1)
    const down = w.every((d, j) => j === 0 || d === w[j - 1] - 1)
    if (up || down) return true
  }
  return false
}

function hasMirror(digits) {
  for (let len = digits.length; len >= 4; len--) {
    for (let i = 0; i + len <= digits.length; i++) {
      const s = digits.slice(i, i + len)
      if (s === [...s].reverse().join('')) return true
    }
  }
  return false
}

function analyze() {
  error.value = ''
  const digits = toEnDigits(input.value).replace(/[\s-]/g, '')
  if (!/^09\d{9}$/.test(digits)) {
    error.value = 'شماره موبایل باید ۱۱ رقم باشد و با 09 شروع شود.'
    analyzed.value = false
    return
  }
  const last7 = digits.slice(4)
  const found = []
  if (hasRepeatRun(last7)) found.push('repeat')
  if (hasSequenceRun(last7)) found.push('sequence')
  if (hasMirror(last7)) found.push('mirror')
  if (last7.endsWith('000') || last7.endsWith('5000') || last7.endsWith('1000')) found.push('thousand')
  if (/13\d\d|14\d\d/.test(last7)) found.push('date')
  plain.value = found.length === 0
  if (plain.value) found.push('special')
  analyzedNumber.value = digits
  matchedKeys.value = found
  analyzed.value = true
}
</script>

<style scoped>
.detector-form {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 14px;
  max-width: 560px;
}
.detector-form label {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 13px;
  color: var(--muted);
}
.detector-form input {
  width: 100%;
  box-sizing: border-box;
  padding: 12px 14px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--surface-solid);
  color: var(--text);
  font-family: inherit;
  font-size: 18px;
  letter-spacing: 2px;
  text-align: center;
}
.detector-btn {
  align-self: flex-start;
  padding: 11px 26px;
}
.error {
  margin: 0;
  color: #ef4444;
  font-size: 14px;
  line-height: 1.8;
}
.examples {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  margin: 16px 0 0;
  font-size: 13px;
  color: var(--muted);
}
.examples button {
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  border-radius: 999px;
  padding: 6px 14px;
  cursor: pointer;
  font-family: inherit;
  font-size: 13px;
}
.examples button:hover { border-color: #ec008c; }
.result {
  margin-top: 28px;
}
.result-number {
  font-size: 16px;
  color: var(--text);
}
.type-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
  margin-top: 16px;
}
.type-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 18px;
  transition: opacity 0.2s;
}
.type-card h3 {
  margin: 0 0 8px;
  font-size: 17px;
  color: var(--text);
}
.type-card p {
  margin: 0;
  font-size: 14px;
  line-height: 1.9;
  color: var(--muted);
}
.type-example {
  margin-top: 8px !important;
  font-size: 13px;
  color: var(--muted);
}
.type-card.matched {
  border: 2px solid #ec008c;
  background: var(--surface-strong);
}
.type-card.dimmed {
  opacity: 0.45;
}
.type-badge {
  display: inline-block;
  margin-top: 10px;
  padding: 3px 12px;
  border-radius: 999px;
  font-size: 12px;
  background: var(--accent-grad);
  color: #fff;
}
.no-pattern {
  margin: 18px 0 0;
  font-size: 15px;
  color: var(--muted);
  line-height: 1.9;
}
.result-cta {
  margin: 18px 0 0;
  font-size: 14px;
  color: var(--muted);
}
.result-cta a {
  color: var(--text);
  font-weight: 700;
  text-decoration: underline;
  text-underline-offset: 4px;
}
@media (max-width: 886px) {
  .type-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 560px) {
  .type-grid { grid-template-columns: 1fr; }
  .detector-form { padding: 18px 14px; }
  .detector-btn { align-self: stretch; }
}
</style>
