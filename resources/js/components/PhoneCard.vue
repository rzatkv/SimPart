<template>
  <article class="product-card phone-card">
    <div class="product-top">
      <span class="operator-chip">{{ phone.brand }}</span>
      <span class="product-badge">گوشی</span>
      <span v-if="phone.discountPct" class="discount-badge">٪{{ faDigits(phone.discountPct) }} تخفیف</span>
    </div>
    <div class="phone-model" dir="ltr">{{ phone.model }}</div>
    <div class="product-type">
      <span class="type-label">رم</span>
      <span class="type-chip">{{ phone.ram }}</span>
      <span class="type-label">حافظه</span>
      <span class="type-chip">{{ phone.storage }}</span>
    </div>
    <div class="product-price">
      <s v-if="phone.discountPct" class="old-price">{{ faPrice(oldPrice) }} تومان</s>
      <b>{{ faPrice(phone.price) }}</b>
      <span>تومان</span>
    </div>
    <button class="add-cart-btn" @click="add">افزودن به سبد خرید</button>
  </article>
</template>

<script setup>
import { faDigits, faPrice } from '../data/store.js'
import { addToCart } from '../data/cart.js'
import { computed } from 'vue'

const props = defineProps({
  phone: { type: Object, required: true },
})

const oldPrice = computed(() =>
  props.phone.discountPct ? Math.round(props.phone.price / (1 - props.phone.discountPct / 100)) : 0,
)

function add() {
  addToCart({
    key: `phone-${props.phone.id}`,
    kind: 'phone',
    title: props.phone.model,
    subtitle: `${props.phone.brand} — رم ${props.phone.ram}، حافظه ${props.phone.storage}`,
    price: props.phone.price,
    discountPct: props.phone.discountPct || 0,
  })
}
</script>
