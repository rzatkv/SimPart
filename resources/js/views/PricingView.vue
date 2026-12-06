<template>
  <section class="section container">
    <div class="section-head">
      <h2>قیمت‌گذاری <span class="grad">سیم‌کارت</span></h2>
      <p>قیمت یک شماره رند به چند عامل بستگی دارد؛ اینجا هر عامل را می‌بینید و می‌توانید برآورد تقریبی قیمت شماره‌تان را بگیرید.</p>
    </div>

    <!-- عوامل قیمت‌گذاری -->
    <div class="factor-grid">
      <article v-for="factor in PRICING_FACTORS" :key="factor.title" class="factor-card">
        <h3>{{ factor.title }}</h3>
        <p>{{ factor.text }}</p>
      </article>
    </div>

    <!-- برآوردگر قیمت -->
    <div class="estimator">
      <h3>برآورد تقریبی قیمت</h3>
      <p class="estimator-note">
        مشخصات شماره را انتخاب کنید؛ بازه قیمت از روی شماره‌های مشابه موجود در سیم‌پارت محاسبه می‌شود.
        این عدد فقط یک <b>برآورد تقریبی</b> است و قیمت قطعی و تضمین‌شده نیست.
      </p>
      <div class="estimator-form">
        <label>
          <span>اپراتور</span>
          <select v-model="selOperator">
            <option v-for="op in OPERATORS" :key="op.key" :value="op.key">{{ op.name }}</option>
          </select>
        </label>
        <label>
          <span>پیش‌شماره</span>
          <select v-model="selPrefix">
            <option v-for="p in prefixes" :key="p" :value="p">{{ faDigits(p) }}</option>
          </select>
        </label>
        <label>
          <span>نوع سیم‌کارت</span>
          <select v-model="selType">
            <option value="permanent">دائمی</option>
            <option value="credit">اعتباری</option>
          </select>
        </label>
        <label>
          <span>وضعیت</span>
          <select v-model="selStatus">
            <option value="صفر">صفر</option>
            <option value="در حد صفر">در حد صفر</option>
            <option value="کارکرده">کارکرده</option>
          </select>
        </label>
        <label class="check-row">
          <input type="checkbox" v-model="selRound" />
          <span>شماره رند است</span>
        </label>
      </div>

      <div class="estimate-box">
        <span class="estimate-label">برآورد تقریبی قیمت</span>
        <div class="estimate-range" dir="ltr">
          <b>{{ faPrice(estimate.min) }}</b>
          <span class="estimate-sep">تا</span>
          <b>{{ faPrice(estimate.max) }}</b>
          <span class="estimate-unit">تومان</span>
        </div>
        <p v-if="estimate.fallback" class="estimate-fallback">
          برای این ترکیب داده کافی نیست؛ بازه تقریبی نمایش داده می‌شود.
        </p>
        <p v-else class="estimate-count">
          بر اساس {{ faDigits(estimate.count) }} شماره مشابه در سیم‌پارت
        </p>
      </div>
    </div>

    <!-- شماره‌های رند پرفروش -->
    <div class="section-head">
      <h2>شماره‌های رند <span class="grad">پرفروش</span></h2>
      <p>پرفروش‌ترین شماره‌های رند موجود در سیم‌پارت</p>
    </div>
    <div class="product-grid">
      <ProductCard v-for="p in topRound" :key="p.id" :product="p" />
    </div>
    <p class="more-link"><a :href="link('/sim')">مشاهده همه سیم‌کارت‌ها</a></p>
  </section>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { OPERATORS, PRODUCTS, PRICING_FACTORS, faDigits, faPrice, operatorByKey } from '../data/store.js'
import { link } from '../router.js'
import ProductCard from '../components/ProductCard.vue'

const selOperator = ref('mci')
const selPrefix = ref('0912')
const selType = ref('permanent')
const selStatus = ref('صفر')
const selRound = ref(true)

const prefixes = computed(() => operatorByKey(selOperator.value).prefixes)

// با تغییر اپراتور، پیش‌شماره به اولین پیش‌شماره همان اپراتور برگردد
watch(selOperator, (op) => {
  const first = operatorByKey(op).prefixes[0]
  if (first) selPrefix.value = first
})

function numberDigits(product) {
  return product.number.replace(/\s/g, '')
}

function matchesFull(p) {
  if (p.operator !== selOperator.value) return false
  if (!numberDigits(p).startsWith(selPrefix.value)) return false
  if (p.type !== selType.value) return false
  if (p.status && p.status !== selStatus.value) return false
  if (selRound.value && !p.round) return false
  return true
}

function rangeOf(list) {
  const prices = list.map((p) => p.price)
  return { min: Math.min(...prices), max: Math.max(...prices), count: list.length }
}

const estimate = computed(() => {
  const full = PRODUCTS.filter(matchesFull)
  if (full.length >= 2) return { ...rangeOf(full), fallback: false }
  // بازه جایگزین: شماره‌های همان اپراتور و نوع، بدون در نظر گرفتن پیش‌شماره و وضعیت
  const loose = PRODUCTS.filter((p) => p.operator === selOperator.value && p.type === selType.value)
  if (loose.length >= 2) return { ...rangeOf(loose), fallback: true }
  // آخرین جایگزین: همه شماره‌های همان اپراتور
  const opOnly = PRODUCTS.filter((p) => p.operator === selOperator.value)
  if (opOnly.length >= 2) return { ...rangeOf(opOnly), fallback: true }
  return { ...rangeOf(PRODUCTS), fallback: true }
})

// ۴ شماره رند پرفروش: اول پرچم‌دارها و پرفروش‌ها، بعد گران‌ترین‌ها
const topRound = computed(() =>
  PRODUCTS.filter((p) => p.round)
    .sort((a, b) => Number(b.top || b.best) - Number(a.top || a.best) || b.price - a.price)
    .slice(0, 4),
)
</script>

<style scoped>
.factor-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
  margin: 18px 0 34px;
}
.factor-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 18px;
}
.factor-card h3 {
  margin: 0 0 8px;
  font-size: 17px;
  color: var(--text);
}
.factor-card p {
  margin: 0;
  font-size: 14px;
  line-height: 1.9;
  color: var(--muted);
}
.estimator {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 24px;
  margin-bottom: 34px;
}
.estimator h3 {
  margin: 0 0 6px;
  font-size: 20px;
  color: var(--text);
}
.estimator-note {
  margin: 0 0 18px;
  font-size: 14px;
  line-height: 1.9;
  color: var(--muted);
}
.estimator-form {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
  align-items: end;
}
.estimator-form label {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 13px;
  color: var(--muted);
}
.estimator-form select {
  width: 100%;
  box-sizing: border-box;
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--surface-solid);
  color: var(--text);
  font-family: inherit;
  font-size: 14px;
}
.check-row {
  flex-direction: row !important;
  align-items: center;
  gap: 8px;
  padding-bottom: 10px;
  color: var(--text) !important;
  font-size: 14px !important;
}
.check-row input {
  width: 18px;
  height: 18px;
  accent-color: #ec008c;
}
.estimate-box {
  margin-top: 20px;
  padding-top: 18px;
  border-top: 1px dashed var(--border);
  text-align: center;
}
.estimate-label {
  font-size: 13px;
  color: var(--muted);
}
.estimate-range {
  margin-top: 6px;
  font-size: 22px;
  color: var(--text);
  display: flex;
  align-items: baseline;
  justify-content: center;
  gap: 10px;
  flex-wrap: wrap;
}
.estimate-sep {
  font-size: 14px;
  color: var(--muted);
}
.estimate-unit {
  font-size: 14px;
  color: var(--muted);
}
.estimate-fallback {
  margin: 10px 0 0;
  font-size: 13px;
  color: #f09010;
  line-height: 1.8;
}
.estimate-count {
  margin: 10px 0 0;
  font-size: 13px;
  color: var(--muted);
}
.more-link {
  margin: 18px 0 0;
  text-align: center;
}
.more-link a {
  color: var(--text);
  font-weight: 700;
  text-decoration: underline;
  text-underline-offset: 4px;
}
@media (max-width: 886px) {
  .factor-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .estimator-form { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 560px) {
  .factor-grid { grid-template-columns: 1fr; }
  .estimator { padding: 18px 14px; }
  .estimator-form { grid-template-columns: 1fr; }
  .estimate-range { font-size: 19px; }
}
</style>
