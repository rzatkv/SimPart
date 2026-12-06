<template>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <h2>ثبت <span class="grad">سفارش</span></h2>
        <p>سه مرحله تا ثبت سفارش: آدرس و زمان تحویل، بازبینی، دریافت کد پیگیری</p>
      </div>

      <!-- Empty cart guard -->
      <div v-if="cart.length === 0 && step !== 3" class="empty-note">
        سبد خرید شما خالی است؛ اول کالایی به سبد اضافه کنید.
        <div class="empty-actions">
          <a class="slide-cta" :href="link('/sim')">مشاهده سیم‌کارت‌ها</a>
        </div>
      </div>

      <template v-else>
        <!-- Steps indicator -->
        <ol class="steps">
          <li :class="{ on: step === 1, done: step > 1 }"><span>۱</span> آدرس و زمان تحویل</li>
          <li :class="{ on: step === 2, done: step > 2 }"><span>۲</span> بازبینی سفارش</li>
          <li :class="{ on: step === 3 }"><span>۳</span> ثبت شد</li>
        </ol>

        <!-- Step 1: address + delivery time -->
        <form v-if="step === 1" class="checkout-form" @submit.prevent="toReview" novalidate>
          <div class="form-field">
            <label for="ck-name">نام و نام خانوادگی</label>
            <input id="ck-name" v-model="form.name" class="form-input" type="text" placeholder="مثلاً رضا کریمی" />
            <span v-if="errors.name" class="field-error">{{ errors.name }}</span>
          </div>
          <div class="form-field">
            <label for="ck-mobile">شماره موبایل</label>
            <input id="ck-mobile" v-model="form.mobile" class="form-input" type="tel" dir="ltr" placeholder="09123456789" />
            <span v-if="errors.mobile" class="field-error">{{ errors.mobile }}</span>
          </div>
          <div class="form-row">
            <div class="form-field">
              <label for="ck-province">استان</label>
              <select id="ck-province" v-model="form.province" class="form-input">
                <option value="">انتخاب استان</option>
                <option v-for="p in PROVINCES" :key="p.name" :value="p.name">{{ p.name }}</option>
              </select>
              <span v-if="errors.province" class="field-error">{{ errors.province }}</span>
            </div>
            <div class="form-field">
              <label for="ck-city">شهر</label>
              <select id="ck-city" v-model="form.city" class="form-input" :disabled="!form.province">
                <option value="">{{ form.province ? 'انتخاب شهر' : 'اول استان را انتخاب کنید' }}</option>
                <option v-for="c in cities" :key="c" :value="c">{{ c }}</option>
              </select>
              <span v-if="errors.city" class="field-error">{{ errors.city }}</span>
            </div>
          </div>
          <div class="form-field">
            <label for="ck-address">آدرس دقیق (خیابان، پلاک، واحد)</label>
            <textarea id="ck-address" v-model="form.address" class="form-input" rows="2" placeholder="خیابان ولیعصر، پلاک ۱۲، واحد ۳" />
            <span v-if="errors.address" class="field-error">{{ errors.address }}</span>
          </div>
          <div class="form-field">
            <label for="ck-postal">کد پستی <span class="optional">(اختیاری)</span></label>
            <input id="ck-postal" v-model="form.postalCode" class="form-input" type="text" inputmode="numeric" dir="ltr" placeholder="۱۰ رقمی" maxlength="10" />
            <span v-if="errors.postalCode" class="field-error">{{ errors.postalCode }}</span>
          </div>
          <div class="form-field">
            <span class="field-label">زمان تحویل</span>
            <div class="slot-chips" role="radiogroup" aria-label="زمان تحویل">
              <button
                v-for="slot in DELIVERY_SLOTS"
                :key="slot"
                type="button"
                class="slot-chip"
                :class="{ selected: form.slot === slot }"
                @click="form.slot = slot"
              >
                {{ slot }}
              </button>
            </div>
            <span v-if="errors.slot" class="field-error">{{ errors.slot }}</span>
          </div>
          <p class="drawer-note">پرداخت فعلاً غیرفعال است — نسخه نمایشی؛ سفارش فقط ثبت می‌شود و کد پیگیری می‌گیرید.</p>
          <div class="modal-actions">
            <button type="submit" class="slide-cta">ادامه به بازبینی</button>
            <a class="ghost-btn" :href="link('/cart')">بازگشت به سبد خرید</a>
          </div>
        </form>

        <!-- Step 2: review -->
        <div v-if="step === 2" class="review">
          <div class="review-block">
            <h3>کالاها</h3>
            <div v-for="item in cart" :key="item.key" class="summary-row">
              <span>{{ faDigits(item.title) }} × {{ faDigits(item.qty) }}</span>
              <b>{{ faPrice(item.price * item.qty) }} تومان</b>
            </div>
          </div>
          <div class="review-block">
            <h3>آدرس و زمان تحویل</h3>
            <p>{{ form.name }} — <span dir="ltr">{{ faDigits(form.mobile) }}</span></p>
            <p>{{ form.province }}، {{ form.city }}، {{ form.address }}<span v-if="form.postalCode"> — کد پستی {{ faDigits(form.postalCode) }}</span></p>
            <p>زمان تحویل: {{ form.slot }}</p>
            <button type="button" class="row-link" @click="step = 1">ویرایش آدرس</button>
          </div>
          <div class="review-block">
            <h3>مبالغ</h3>
            <div class="summary-row">
              <span>قیمت کالاها</span>
              <b>{{ faPrice(cartTotal) }} تومان</b>
            </div>
            <div v-if="cartDiscountTotal > 0" class="summary-row discount">
              <span>تخفیف<span v-if="promo"> (کد {{ promo.code }})</span></span>
              <b>− {{ faPrice(cartDiscountTotal) }} تومان</b>
            </div>
            <div v-if="groupDiscountAmount > 0" class="summary-row discount">
              <span>تخفیف گروه کاربری ({{ groupInfo.group.name }}) — {{ faDigits(groupInfo.pct) }}٪</span>
              <b>− {{ faPrice(groupDiscountAmount) }} تومان</b>
            </div>
            <div class="summary-row">
              <span>هزینه ارسال</span>
              <b v-if="cartShipping === 0">رایگان</b>
              <b v-else>{{ faPrice(cartShipping) }} تومان</b>
            </div>
            <div class="summary-row total">
              <span>مبلغ قابل پرداخت</span>
              <b>{{ faPrice(finalPayable) }} تومان</b>
            </div>
          </div>
          <div class="modal-actions">
            <button type="button" class="slide-cta" @click="placeOrder">ثبت سفارش</button>
            <button type="button" class="ghost-btn" @click="step = 1">بازگشت</button>
          </div>
          <p v-if="submitError" class="field-error">{{ submitError }}</p>
        </div>

        <!-- Step 3: done -->
        <div v-if="step === 3 && order" class="confirm">
          <p class="confirm-label">سفارش شما ثبت شد</p>
          <p class="confirm-label">کد پیگیری سفارش شما</p>
          <p class="confirm-code" dir="ltr">{{ toFa(order.code) }}</p>
          <p class="confirm-note">این کد را نگه دارید؛ با آن می‌توانید وضعیت سفارش را پیگیری کنید.</p>
          <div class="order-summary">
            <div class="summary-row">
              <span>وضعیت</span>
              <b>{{ order.status }}</b>
            </div>
            <div class="summary-row">
              <span>تاریخ</span>
              <b>{{ order.dateFa }}</b>
            </div>
            <div class="summary-row">
              <span>تحویل</span>
              <b>{{ order.deliverySlot }}</b>
            </div>
            <div v-for="item in order.items" :key="item.key" class="summary-row">
              <span>{{ faDigits(item.title) }} × {{ faDigits(item.qty) }}</span>
              <b>{{ faPrice(item.price * item.qty) }} تومان</b>
            </div>
            <div class="summary-row total">
              <span>مبلغ قابل پرداخت</span>
              <b>{{ faPrice(order.payable) }} تومان</b>
            </div>
          </div>
          <div class="modal-actions">
            <button type="button" class="slide-cta" @click="$emit('track-order', order.code)">پیگیری سفارش</button>
            <button type="button" class="ghost-btn" @click="go('/')">بازگشت به صفحه اصلی</button>
          </div>
        </div>
      </template>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import {
  cart, cartTotal, cartDiscountTotal, cartShipping, cartPayable, promo,
  clearCart, clearPromo, makeTrackingCode, saveOrder, isValidMobile, toFa, toEnDigits,
} from '../data/cart.js'
import { currentUser, getStoredUser } from '../data/auth.js'
import { getUserGroup, getGroupDiscount } from '../data/groups.js'
import { faDigits, faPrice, PROVINCES, DELIVERY_SLOTS } from '../data/store.js'
import { go, link } from '../router.js'

defineEmits(['track-order'])

const step = ref(1)
const order = ref(null)
const submitError = ref('')
const form = reactive({
  name: '', mobile: '', province: '', city: '', address: '', postalCode: '',
  slot: DELIVERY_SLOTS[0],
})
const errors = reactive({ name: '', mobile: '', province: '', city: '', address: '', postalCode: '', slot: '' })

const cities = computed(() => {
  const p = PROVINCES.find((x) => x.name === form.province)
  return p ? p.cities : []
})

// Group discount for the signed-in user only (guest checkout: none).
// Percent off the items subtotal (cartTotal), before shipping.
const groupInfo = computed(() => {
  const user = getStoredUser() || currentUser.value
  if (!user || !user.mobile) return { pct: 0, group: null }
  const pct = getGroupDiscount(user.mobile)
  if (!pct) return { pct: 0, group: null }
  return { pct, group: getUserGroup(user.mobile) }
})
const groupDiscountAmount = computed(() =>
  groupInfo.value.pct ? Math.round((cartTotal.value * groupInfo.value.pct) / 100) : 0,
)
const finalPayable = computed(() => cartPayable.value - groupDiscountAmount.value)

watch(() => form.province, () => {
  form.city = ''
})

onMounted(() => {
  if (currentUser.value) {
    form.name = currentUser.value.name || ''
    form.mobile = currentUser.value.mobile || ''
  }
})

function validate() {
  errors.name = ''
  errors.mobile = ''
  errors.province = ''
  errors.city = ''
  errors.address = ''
  errors.postalCode = ''
  errors.slot = ''
  let ok = true
  if (!form.name.trim() || form.name.trim().length < 3) {
    errors.name = 'نام و نام خانوادگی را کامل وارد کنید.'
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
    errors.address = 'آدرس تحویل را وارد کنید.'
    ok = false
  }
  const postal = toEnDigits(String(form.postalCode || '')).replace(/\D/g, '')
  if (postal && postal.length !== 10) {
    errors.postalCode = 'کد پستی باید ۱۰ رقم باشد.'
    ok = false
  }
  if (!form.slot) {
    errors.slot = 'زمان تحویل را انتخاب کنید.'
    ok = false
  }
  return ok
}

function toReview() {
  if (validate()) step.value = 2
}

async function placeOrder() {
  submitError.value = ''
  const now = new Date()
  const created = {
    code: makeTrackingCode(),
    items: cart.map((c) => ({ ...c })),
    total: cartTotal.value,
    discount: cartDiscountTotal.value + groupDiscountAmount.value,
    groupDiscount: groupDiscountAmount.value,
    shipping: cartShipping.value,
    payable: finalPayable.value,
    promoCode: promo.value ? promo.value.code : '',
    customer: {
      name: form.name.trim(),
      mobile: toEnDigits(form.mobile.trim()),
      province: form.province,
      city: form.city,
      address: form.address.trim(),
      postalCode: toEnDigits(String(form.postalCode || '')).replace(/\D/g, ''),
    },
    deliverySlot: form.slot,
    status: 'ثبت شده',
    dateFa: now.toLocaleDateString('fa-IR'),
    dateIso: now.toISOString(),
  }
  const saved = await saveOrder(created)
  if (!saved) {
    // API mode: the server rejected the order (e.g. the number was just
    // sold, or the promo expired) — stay on the review step and show
    // the error instead of a fake confirmation.
    submitError.value = 'ثبت سفارش انجام نشد؛ لطفاً دوباره تلاش کنید.'
    return
  }
  order.value = saved
  clearCart()
  clearPromo()
  step.value = 3
}
</script>

<style scoped>
.steps {
  list-style: none;
  display: flex;
  gap: 8px;
  padding: 0;
  margin: 0 0 24px;
  flex-wrap: wrap;
}
.steps li {
  flex: 1;
  min-width: 160px;
  display: flex;
  align-items: center;
  gap: 8px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 10px 14px;
  font-size: 14px;
  font-weight: 700;
  color: var(--muted);
}
.steps li span {
  width: 26px;
  height: 26px;
  flex: none;
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: var(--chip-bg);
  color: var(--text);
  font-size: 13px;
}
.steps li.on { border-color: var(--accent-a); color: var(--text); }
.steps li.on span { background: var(--accent-grad); color: #fff; }
.steps li.done span { background: #16a34a; color: #fff; }
.checkout-form {
  max-width: 640px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.form-field { display: flex; flex-direction: column; gap: 6px; }
.form-field label, .field-label { font-size: 14px; font-weight: 700; color: var(--text); }
.form-input {
  width: 100%;
  box-sizing: border-box;
  background: var(--bg);
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 11px 12px;
  font-family: inherit;
  font-size: 14px;
}
.form-input:disabled { opacity: 0.55; }
.form-input:focus { outline: 2px solid var(--accent-a); outline-offset: 1px; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.field-error { color: #ef4444; font-size: 13px; }
.optional { color: var(--muted); font-weight: 400; }
.slot-chips { display: flex; flex-wrap: wrap; gap: 8px; }
.slot-chip {
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  border-radius: 999px;
  padding: 8px 16px;
  cursor: pointer;
  font-family: inherit;
  font-size: 13px;
  font-weight: 600;
}
.slot-chip.selected { background: var(--rond-teal); border-color: var(--rond-teal); color: #fff; }
.modal-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
.ghost-btn {
  background: transparent;
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 11px 18px;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  text-decoration: none;
  display: inline-block;
}
.review { max-width: 640px; display: flex; flex-direction: column; gap: 16px; }
.review-block {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 20px;
}
.review-block h3 { margin: 0 0 12px; font-size: 17px; color: var(--text); }
.review-block p { margin: 4px 0; font-size: 14px; color: var(--muted); line-height: 1.9; }
.row-link { background: none; border: 0; padding: 0; color: var(--accent-a); font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; }
.summary-row { display: flex; justify-content: space-between; gap: 12px; font-size: 14px; color: var(--text); padding: 5px 0; }
.summary-row.discount b { color: #dc2626; }
.summary-row.total { border-top: 1px solid var(--border); margin-top: 8px; padding-top: 12px; font-size: 16px; font-weight: 800; }
.summary-row.total b { color: var(--accent-a); }
.confirm { max-width: 640px; text-align: center; }
.confirm-label { font-size: 15px; color: var(--muted); margin: 6px 0; }
.confirm-code { font-size: 34px; font-weight: 800; color: var(--accent-a); margin: 8px 0; letter-spacing: 2px; }
.confirm-note { color: var(--muted); font-size: 14px; line-height: 1.9; }
.order-summary {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 18px 20px;
  margin: 18px 0;
  text-align: start;
}
.modal-actions { justify-content: center; margin-top: 8px; }
.empty-note {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 32px 20px;
  text-align: center;
  color: var(--muted);
  font-size: 16px;
  line-height: 2;
}
.empty-actions { display: flex; gap: 10px; justify-content: center; margin-top: 14px; }
.drawer-note { margin: 0; color: var(--muted); font-size: 12px; line-height: 1.8; }
@media (max-width: 560px) {
  .form-row { grid-template-columns: 1fr; }
  .checkout-form { padding: 18px 14px; }
  .confirm-code { font-size: 28px; }
}
</style>
