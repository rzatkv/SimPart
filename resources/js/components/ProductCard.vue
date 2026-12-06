<template>
  <article class="product-card">
    <div class="product-top">
      <span class="operator-chip">
        <span class="operator-dot" :style="{ background: operator.color }" />
        {{ operator.name }}
      </span>
      <span v-if="product.round" class="product-badge round">رند</span>
      <span v-else-if="badge" class="product-badge">{{ badge }}</span>
      <span v-if="product.discountPct" class="discount-badge">٪{{ faDigits(product.discountPct) }} تخفیف</span>
    </div>
    <div class="product-number" dir="ltr">{{ faDigits(product.number) }}</div>
    <div class="product-type">
      سیم‌کارت
      <span class="type-chip">{{ TYPE_LABEL[product.type] }}</span>
    </div>
    <div class="product-price">
      <s v-if="product.discountPct" class="old-price">{{ faPrice(oldPrice) }} تومان</s>
      <b>{{ faPrice(product.price) }}</b>
      <span>تومان</span>
    </div>
    <button class="add-cart-btn" @click="add">افزودن به سبد خرید</button>
  </article>
</template>

<script setup>
import { computed } from 'vue'
import { operatorByKey, TYPE_LABEL, faDigits, faPrice } from '../data/store.js'
import { addToCart } from '../data/cart.js'

const props = defineProps({
  product: { type: Object, required: true },
  badge: { type: String, default: '' },
})

const operator = computed(() => operatorByKey(props.product.operator))
const oldPrice = computed(() =>
  props.product.discountPct ? Math.round(props.product.price / (1 - props.product.discountPct / 100)) : 0,
)

function add() {
  addToCart({
    key: `sim-${props.product.id}`,
    kind: 'sim',
    title: props.product.number,
    subtitle: `${operator.value.name} — ${TYPE_LABEL[props.product.type]}`,
    price: props.product.price,
    discountPct: props.product.discountPct || 0,
  })
}
</script>
