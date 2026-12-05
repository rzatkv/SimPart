<template>
  <div class="landing-page">
    <div v-if="!page" class="landing-not-found">
      <h2>صفحه یافت نشد</h2>
      <p>صفحه‌ای با این نشانی وجود ندارد یا هنوز منتشر نشده است.</p>
      <a :href="link('/')" class="btn btn-primary">بازگشت به صفحه اصلی</a>
    </div>
    <div v-else class="landing-content container">
      <h1 class="landing-title">{{ page.title }}</h1>
      <div class="landing-blocks">
        <BlockRenderer v-for="block in page.blocks" :key="block.id" :block="block" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, watch } from 'vue'
import BlockRenderer from '../components/landing/BlockRenderer.vue'
import { getPageBySlug } from '../data/landing.js'
import { route, link } from '../router.js'

// No props: the slug comes from the route params (#/p/:slug, name 'landing').
const page = computed(() => {
  const slug = route.value.params?.slug
  if (!slug) return null
  const found = getPageBySlug(slug)
  if (!found || found.status !== 'published') return null
  return found
})

// Re-read when the route changes (same component, new slug).
watch(
  () => route.value.path,
  () => {
    window.scrollTo({ top: 0, behavior: 'auto' })
  },
)
</script>

<style scoped>
.landing-page {
  max-width: 100%;
  overflow-x: clip;
  padding: 32px 0 48px;
}
.landing-content {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.landing-title {
  margin: 0 0 8px;
  font-size: 26px;
  color: var(--text);
  text-align: center;
}
.landing-blocks {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.landing-not-found {
  max-width: 480px;
  margin: 64px auto;
  padding: 32px 24px;
  text-align: center;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
}
.landing-not-found h2 {
  margin: 0 0 8px;
  font-size: 20px;
  color: var(--text);
}
.landing-not-found p {
  margin: 0 0 20px;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.9;
}
.btn {
  display: inline-block;
  padding: 11px 26px;
  border-radius: 12px;
  font-weight: 800;
  font-size: 14px;
  text-decoration: none;
  cursor: pointer;
  border: 1px solid transparent;
  font-family: inherit;
}
.btn-primary {
  background: linear-gradient(135deg, var(--accent-a, #d946ef), var(--accent-b, #8b5cf6));
  color: #fff;
}
</style>
