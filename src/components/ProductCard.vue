<template>
  <article class="product-card">
    <div class="product-top">
      <span class="operator-chip">
        <span class="operator-dot" :style="{ background: operator.color }" />
        {{ operator.name }}
      </span>
      <span v-if="product.round" class="product-badge round">رند</span>
      <span v-else-if="badge" class="product-badge">{{ badge }}</span>
    </div>
    <div class="product-number" dir="ltr">{{ faDigits(product.number) }}</div>
    <div class="product-type">
      سیم‌کارت
      <span class="type-chip">{{ TYPE_LABEL[product.type] }}</span>
    </div>
    <div class="product-price">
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

function add() {
  addToCart({
    key: `sim-${props.product.id}`,
    kind: 'sim',
    title: props.product.number,
    subtitle: `${operator.value.name} — ${TYPE_LABEL[props.product.type]}`,
    price: props.product.price,
  })
}
</script>
