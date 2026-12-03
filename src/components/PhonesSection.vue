<template>
  <section id="phones" class="section">
    <div class="container">
      <div class="section-head">
        <h2>گوشی‌های <span class="grad">موبایل</span></h2>
        <p>گوشی‌های موبایل با سفارش آنلاین</p>
      </div>
      <div v-if="showPhones" class="product-grid">
        <PhoneCard v-for="ph in PHONES" :key="ph.id" :phone="ph" />
      </div>
      <div v-else class="empty-note">در این دسته‌بندی گوشی موبایلی وجود ندارد.</div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import { PHONES, matchesPhoneCategory } from '../data/store.js'
import PhoneCard from './PhoneCard.vue'

const props = defineProps({
  category: { type: String, default: 'all' },
})

const showPhones = computed(() => matchesPhoneCategory(props.category))
</script>
