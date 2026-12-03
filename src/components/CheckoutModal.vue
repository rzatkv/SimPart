<template>
  <div v-if="open" class="modal-overlay" @click.self="close">
    <div class="modal" role="dialog" aria-label="ثبت سفارش">
      <div class="modal-head">
        <h3>{{ step === 'form' ? 'ثبت سفارش' : 'سفارش ثبت شد' }}</h3>
        <button class="icon-btn" @click="close" aria-label="بستن">✕</button>
      </div>

      <!-- ---- Form ---- -->
      <form v-if="step === 'form'" @submit.prevent="submit" novalidate>
        <div class="order-summary">
          <div v-for="item in cart" :key="item.key" class="summary-row">
            <span>{{ faDigits(item.title) }} × {{ faDigits(item.qty) }}</span>
            <b>{{ faPrice(item.price * item.qty) }} تومان</b>
          </div>
          <div class="summary-row total">
            <span>جمع کل</span>
            <b>{{ faPrice(cartTotal) }} تومان</b>
          </div>
        </div>

        <div class="form-field">
          <label for="co-name">نام و نام خانوادگی</label>
          <input id="co-name" v-model="form.name" class="form-input" type="text" placeholder="مثلاً رضا کریمی" />
          <span v-if="errors.name" class="field-error">{{ errors.name }}</span>
        </div>

        <div class="form-field">
          <label for="co-mobile">شماره موبایل</label>
          <input id="co-mobile" v-model="form.mobile" class="form-input" type="tel" dir="ltr" placeholder="09123456789" />
          <span v-if="errors.mobile" class="field-error">{{ errors.mobile }}</span>
        </div>

        <div class="form-field">
          <label for="co-address">آدرس تحویل</label>
          <textarea id="co-address" v-model="form.address" class="form-input" rows="2" placeholder="شهر، خیابان، پلاک..." />
          <span v-if="errors.address" class="field-error">{{ errors.address }}</span>
        </div>

        <div class="form-field">
          <label for="co-note">توضیحات <span class="optional">(اختیاری)</span></label>
          <textarea id="co-note" v-model="form.note" class="form-input" rows="2" />
        </div>

        <p class="drawer-note">پرداخت فعلاً غیرفعال است — نسخه نمایشی؛ سفارش فقط در همین مرورگر ذخیره می‌شود.</p>

        <div class="modal-actions">
          <button type="submit" class="slide-cta">ثبت سفارش</button>
          <button type="button" class="filter-clear" @click="close">انصراف</button>
        </div>
      </form>

      <!-- ---- Confirmation ---- -->
      <div v-else class="confirm">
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
          <div v-for="item in order.items" :key="item.key" class="summary-row">
            <span>{{ faDigits(item.title) }} × {{ faDigits(item.qty) }}</span>
            <b>{{ faPrice(item.price * item.qty) }} تومان</b>
          </div>
          <div class="summary-row total">
            <span>جمع کل</span>
            <b>{{ faPrice(order.total) }} تومان</b>
          </div>
        </div>
        <div class="modal-actions">
          <button class="slide-cta" @click="track">پیگیری سفارش</button>
          <button class="filter-clear" @click="close">بازگشت به فروشگاه</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, watch } from 'vue'
import { cart, cartTotal, clearCart, makeTrackingCode, saveOrder, isValidMobile, toFa } from '../data/cart.js'
import { faDigits, faPrice } from '../data/store.js'

const props = defineProps({
  open: { type: Boolean, default: false },
})

const emit = defineEmits(['close', 'track-order'])

const step = ref('form')
const order = ref(null)
const form = reactive({ name: '', mobile: '', address: '', note: '' })
const errors = reactive({ name: '', mobile: '', address: '' })

function reset() {
  step.value = 'form'
  order.value = null
  form.name = ''
  form.mobile = ''
  form.address = ''
  form.note = ''
  errors.name = ''
  errors.mobile = ''
  errors.address = ''
}

watch(() => props.open, (isOpen) => {
  if (isOpen) reset()
})

function close() {
  emit('close')
}

function submit() {
  errors.name = ''
  errors.mobile = ''
  errors.address = ''
  let ok = true
  if (!form.name.trim() || form.name.trim().length < 3) {
    errors.name = 'نام و نام خانوادگی را کامل وارد کنید.'
    ok = false
  }
  if (!isValidMobile(form.mobile)) {
    errors.mobile = 'شماره موبایل معتبر نیست؛ باید ۱۱ رقم و با ۰۹ شروع شود.'
    ok = false
  }
  if (!form.address.trim()) {
    errors.address = 'آدرس تحویل را وارد کنید.'
    ok = false
  }
  if (!ok) return

  const now = new Date()
  const created = {
    code: makeTrackingCode(),
    items: cart.map((c) => ({ ...c })),
    total: cartTotal.value,
    customer: {
      name: form.name.trim(),
      mobile: form.mobile.trim(),
      address: form.address.trim(),
      note: form.note.trim(),
    },
    status: 'ثبت شده',
    dateFa: now.toLocaleDateString('fa-IR'),
    dateIso: now.toISOString(),
  }
  saveOrder(created)
  order.value = created
  clearCart()
  step.value = 'done'
}

function track() {
  emit('track-order', order.value ? order.value.code : '')
}
</script>
