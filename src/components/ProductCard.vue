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
  </article>
</template>

<script setup>
import { computed } from 'vue'
import { operatorByKey, TYPE_LABEL, faDigits, faPrice } from '../data/store.js'

const props = defineProps({
  product: { type: Object, required: true },
  badge: { type: String, default: '' },
})

const operator = computed(() => operatorByKey(props.product.operator))
</script>
