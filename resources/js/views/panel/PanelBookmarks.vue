<template>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <h2>علاقه‌مندی‌های <span class="grad">من</span></h2>
        <p>کالاهایی که نشان کرده‌اید؛ با حذف، از فهرست علاقه‌مندی‌ها خارج می‌شوند.</p>
      </div>

      <div class="tabs" role="tablist">
        <button
          v-for="t in tabs"
          :key="t.key"
          type="button"
          class="tab-btn"
          :class="{ on: tab === t.key }"
          role="tab"
          :aria-selected="tab === t.key"
          @click="tab = t.key"
        >
          {{ t.label }} ({{ faDigits(countFor(t.key)) }})
        </button>
      </div>

      <div v-if="filtered.length === 0" class="empty-note">
        در این بخش چیزی نشان نکرده‌اید.
        <div class="empty-actions">
          <a class="slide-cta" :href="link(viewLinkFor(tab))">مشاهده {{ tabs.find((t) => t.key === tab)?.label }}</a>
        </div>
      </div>

      <div v-else class="bm-grid">
        <article v-for="b in filtered" :key="b.id" class="bm-card">
          <span class="bm-kind">{{ kindLabel(b.kind) }}</span>
          <h3>{{ faDigits(b.title) }}</h3>
          <p v-if="b.subtitle">{{ faDigits(b.subtitle) }}</p>
          <p class="bm-price">{{ faPrice(b.price) }} تومان</p>
          <div class="bm-actions">
            <a class="slide-cta small" :href="link(viewLinkFor(b.kind))">مشاهده</a>
            <button type="button" class="ghost-btn" @click="onRemove(b.id)">حذف</button>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'
import { faDigits, faPrice } from '../../data/store.js'
import { showToast } from '../../data/cart.js'
import { link } from '../../router.js'
import { bookmarks, removeBookmark } from '../../data/panel.js'

const tabs = [
  { key: 'sim', label: 'سیمکارت' },
  { key: 'phone', label: 'گوشی' },
  { key: 'acc', label: 'لوازم جانبی' },
]
const tab = ref('sim')

const KIND_LABEL = { sim: 'سیم‌کارت', phone: 'گوشی موبایل', acc: 'لوازم جانبی' }
const VIEW_LINK = { sim: '/sim', phone: '/phones', acc: '/accessories' }

function kindLabel(kind) {
  return KIND_LABEL[kind] || kind
}

function viewLinkFor(kind) {
  return VIEW_LINK[kind] || '/sim'
}

function countFor(kind) {
  return bookmarks.value.filter((b) => b.kind === kind).length
}

const filtered = computed(() => bookmarks.value.filter((b) => b.kind === tab.value))

function onRemove(id) {
  removeBookmark(id)
  showToast('از علاقه‌مندی‌ها حذف شد')
}
</script>

<style scoped>
.tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px; }
.tab-btn {
  border: 1px solid var(--border); background: var(--surface); color: var(--text);
  border-radius: 999px; padding: 9px 18px; cursor: pointer;
  font-family: inherit; font-size: 14px; font-weight: 700;
}
.tab-btn.on { background: var(--rond-teal); border-color: var(--rond-teal); color: #fff; }
.bm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
.bm-card {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: var(--radius); padding: 18px 20px;
}
.bm-kind {
  display: inline-block; background: var(--chip-bg); color: var(--muted);
  border-radius: 999px; padding: 3px 12px; font-size: 12px; font-weight: 700; margin-bottom: 10px;
}
.bm-card h3 { margin: 0 0 4px; font-size: 17px; color: var(--text); }
.bm-card p { margin: 4px 0; font-size: 13px; color: var(--muted); line-height: 1.8; }
.bm-price { font-size: 15px !important; font-weight: 800; color: var(--accent-a) !important; }
.bm-actions { display: flex; gap: 10px; margin-top: 12px; flex-wrap: wrap; }
.slide-cta.small { padding: 9px 16px; font-size: 13px; }
.ghost-btn {
  background: transparent; color: var(--text); border: 1px solid var(--border);
  border-radius: 12px; padding: 9px 16px; font-weight: 700; font-family: inherit;
  cursor: pointer; text-decoration: none; display: inline-block; font-size: 13px;
}
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 16px; line-height: 2;
}
.empty-actions { display: flex; gap: 10px; justify-content: center; margin-top: 14px; }
</style>
