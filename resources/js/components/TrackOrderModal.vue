<template>
  <div v-if="open" class="modal-overlay" @click.self="close">
    <div class="modal" role="dialog" aria-label="پیگیری سفارش">
      <div class="modal-head">
        <h3>پیگیری سفارش</h3>
        <button class="icon-btn" @click="close" aria-label="بستن">✕</button>
      </div>

      <form @submit.prevent="search" novalidate>
        <div class="form-field">
          <label for="track-code">کد پیگیری</label>
          <input id="track-code" v-model="code" class="form-input" type="text" dir="ltr" placeholder="SP-123456" />
        </div>
        <div class="modal-actions">
          <button type="submit" class="slide-cta">جستجو</button>
        </div>
      </form>

      <p v-if="state === 'not-found'" class="track-notfound">سفارشی با این کد پیدا نشد.</p>

      <div v-if="state === 'found' && found" class="track-result">
        <div class="order-summary">
          <div class="summary-row">
            <span>کد پیگیری</span>
            <b dir="ltr">{{ toFa(found.code) }}</b>
          </div>
          <div class="summary-row">
            <span>وضعیت</span>
            <b>{{ found.status }}</b>
          </div>
          <div class="summary-row">
            <span>تاریخ</span>
            <b>{{ found.dateFa }}</b>
          </div>
          <div class="summary-row">
            <span>نام</span>
            <b>{{ found.customer.name }}</b>
          </div>
          <div class="summary-row">
            <span>موبایل</span>
            <b dir="ltr">{{ toFa(found.customer.mobile) }}</b>
          </div>
          <div v-for="item in found.items" :key="item.key" class="summary-row">
            <span>{{ faDigits(item.title) }} × {{ faDigits(item.qty) }}</span>
            <b>{{ faPrice(item.price * item.qty) }} تومان</b>
          </div>
          <div v-if="found.customer && found.customer.province" class="summary-row">
            <span>آدرس تحویل</span>
            <b>{{ found.customer.province }}، {{ found.customer.city }}، {{ found.customer.address }}</b>
          </div>
          <div v-if="found.deliverySlot" class="summary-row">
            <span>زمان تحویل</span>
            <b>{{ found.deliverySlot }}</b>
          </div>
          <div v-if="found.discount" class="summary-row">
            <span>تخفیف</span>
            <b>− {{ faPrice(found.discount) }} تومان</b>
          </div>
          <div v-if="found.shipping !== undefined" class="summary-row">
            <span>هزینه ارسال</span>
            <b>{{ found.shipping === 0 ? 'رایگان' : faPrice(found.shipping) + ' تومان' }}</b>
          </div>
          <div v-if="found.payable" class="summary-row total">
            <span>مبلغ قابل پرداخت</span>
            <b>{{ faPrice(found.payable) }} تومان</b>
          </div>
          <div class="summary-row total">
            <span>جمع کل</span>
            <b>{{ faPrice(found.total) }} تومان</b>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import { findOrder, toFa } from '../data/cart.js'
import { faDigits, faPrice } from '../data/store.js'

const props = defineProps({
  open: { type: Boolean, default: false },
  initialCode: { type: String, default: '' },
})

const emit = defineEmits(['close'])

const code = ref('')
const state = ref('')
const found = ref(null)

watch(() => props.open, (isOpen) => {
  if (isOpen) {
    code.value = props.initialCode || ''
    state.value = ''
    found.value = null
    if (code.value) search()
  }
})

function close() {
  emit('close')
}

async function search() {
  const result = await findOrder(code.value)
  if (result) {
    found.value = result
    state.value = 'found'
  } else {
    found.value = null
    state.value = 'not-found'
  }
}
</script>
