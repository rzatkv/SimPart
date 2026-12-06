<template>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <h2>بازدیدهای <span class="grad">من</span></h2>
        <p>کالاها و فروشنده‌هایی که اخیراً مشاهده کرده‌اید.</p>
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
        در این بخش بازدیدی ثبت نشده است.
        <div class="empty-actions">
          <a class="slide-cta" :href="link(viewLinkFor(tab))">مشاهده {{ tabs.find((t) => t.key === tab)?.label }}</a>
        </div>
      </div>

      <div v-else class="visit-list">
        <article v-for="v in filtered" :key="v.id" class="visit-row">
          <div class="visit-info">
            <span class="visit-kind">{{ kindLabel(v.kind) }}</span>
            <b>{{ faDigits(v.title) }}</b>
            <small v-if="v.subtitle">{{ faDigits(v.subtitle) }}</small>
          </div>
          <div class="visit-side">
            <span class="visit-date">{{ v.dateFa }}</span>
            <a class="row-link" :href="link(viewLinkFor(v.kind))">مشاهده</a>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'
import { faDigits } from '../../data/store.js'
import { link } from '../../router.js'
import { visits } from '../../data/panel.js'

const tabs = [
  { key: 'all', label: 'همه' },
  { key: 'sim', label: 'سیمکارت' },
  { key: 'phone', label: 'گوشی' },
  { key: 'acc', label: 'لوازم جانبی' },
  { key: 'pack', label: 'سیمپک' },
  { key: 'seller', label: 'فروشنده ویژه' },
]
const tab = ref('all')

const KIND_LABEL = {
  sim: 'سیم‌کارت',
  phone: 'گوشی موبایل',
  acc: 'لوازم جانبی',
  pack: 'سیمپک',
  seller: 'فروشنده ویژه',
}
const VIEW_LINK = {
  sim: '/sim',
  phone: '/phones',
  acc: '/accessories',
  pack: '/sim',
  seller: '/sim',
}

function kindLabel(kind) {
  return KIND_LABEL[kind] || kind
}

function viewLinkFor(kind) {
  return VIEW_LINK[kind] || '/sim'
}

function countFor(key) {
  if (key === 'all') return visits.value.length
  return visits.value.filter((v) => v.kind === key).length
}

const filtered = computed(() =>
  tab.value === 'all' ? visits.value : visits.value.filter((v) => v.kind === tab.value),
)
</script>

<style scoped>
.tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px; }
.tab-btn {
  border: 1px solid var(--border); background: var(--surface); color: var(--text);
  border-radius: 999px; padding: 9px 18px; cursor: pointer;
  font-family: inherit; font-size: 14px; font-weight: 700;
}
.tab-btn.on { background: var(--rond-teal); border-color: var(--rond-teal); color: #fff; }
.visit-list { display: flex; flex-direction: column; gap: 12px; max-width: 760px; }
.visit-row {
  display: flex; justify-content: space-between; align-items: center; gap: 14px;
  background: var(--surface); border: 1px solid var(--border);
  border-radius: var(--radius); padding: 16px 18px; flex-wrap: wrap;
}
.visit-info { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
.visit-kind {
  width: fit-content; background: var(--chip-bg); color: var(--muted);
  border-radius: 999px; padding: 2px 10px; font-size: 12px; font-weight: 700;
}
.visit-info b { font-size: 15px; color: var(--text); }
.visit-info small { font-size: 12px; color: var(--muted); }
.visit-side { display: flex; align-items: center; gap: 16px; }
.visit-date { font-size: 13px; color: var(--muted); }
.row-link { color: var(--accent-a); font-size: 13px; font-weight: 700; text-decoration: none; }
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 16px; line-height: 2;
}
.empty-actions { display: flex; gap: 10px; justify-content: center; margin-top: 14px; }
</style>
