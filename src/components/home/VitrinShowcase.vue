<template>
  <section class="section vitrin" aria-label="ویترین هوشمند">
    <div class="container">
      <div class="section-head">
        <h2>ویترین <span class="grad">هوشمند</span></h2>
        <p>فروشندگان منتخب سیم‌پارت</p>
      </div>
      <div
        class="vitrin-wrap"
        @mouseenter="pause"
        @mouseleave="resume"
      >
        <button class="vitrin-arrow prev" @click="scrollByCard(-1)" aria-label="قبلی">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <path d="m9 18 6-6-6-6" />
          </svg>
        </button>
        <div ref="trackRef" class="vitrin-track">
          <article v-for="seller in SELLERS" :key="seller.id" class="vitrin-card">
            <div class="vitrin-top">
              <span class="vitrin-name">{{ seller.name }}</span>
              <span class="vitrin-badge">{{ seller.badge }}</span>
            </div>
            <div class="vitrin-city">{{ seller.city }}</div>
            <div class="vitrin-numbers" dir="ltr">
              <span v-for="n in seller.numbers.slice(0, 2)" :key="n">{{ faDigits(n) }}</span>
            </div>
            <a class="vitrin-link" :href="link('/sim')">مشاهده شماره‌ها</a>
          </article>
        </div>
        <button class="vitrin-arrow next" @click="scrollByCard(1)" aria-label="بعدی">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <path d="m15 18-6-6 6-6" />
          </svg>
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { SELLERS, faDigits } from '../../data/store.js'
import { link } from '../../router.js'

const trackRef = ref(null)
let timer = null

function cardWidth() {
  const el = trackRef.value
  if (!el || !el.firstElementChild) return 300
  const card = el.firstElementChild
  const gap = 16
  return card.getBoundingClientRect().width + gap
}

function scrollByCard(dir) {
  const el = trackRef.value
  if (!el) return
  // RTL: scrolling toward the next card moves scrollLeft negative.
  el.scrollBy({ left: -dir * cardWidth(), behavior: 'smooth' })
}

function advance() {
  const el = trackRef.value
  if (!el) return
  const max = el.scrollWidth - el.clientWidth
  if (max <= 0) return
  // In RTL scrollLeft runs 0 → -max.
  if (el.scrollLeft <= -max + 4) {
    el.scrollTo({ left: 0, behavior: 'smooth' })
  } else {
    scrollByCard(1)
  }
}

function start() {
  stop()
  timer = setInterval(advance, 5000)
}

function stop() {
  if (timer) {
    clearInterval(timer)
    timer = null
  }
}

function pause() {
  stop()
}

function resume() {
  start()
}

onMounted(start)
onBeforeUnmount(stop)
</script>

<style scoped>
.vitrin-wrap {
  position: relative;
}
.vitrin-track {
  display: flex;
  gap: 16px;
  overflow-x: auto;
  scroll-snap-type: x mandatory;
  scrollbar-width: none;
  padding: 4px 2px 10px;
  scroll-behavior: smooth;
}
.vitrin-track::-webkit-scrollbar {
  display: none;
}
.vitrin-card {
  flex: 0 0 min(300px, 82vw);
  scroll-snap-align: start;
  border-radius: var(--radius);
  border: 1px solid var(--border);
  background: var(--surface);
  padding: 18px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  box-shadow: var(--shadow);
}
.vitrin-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}
.vitrin-name {
  font-size: 16px;
  font-weight: 800;
  color: var(--text);
}
.vitrin-badge {
  font-size: 11px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--accent-grad);
  color: #fff;
  white-space: nowrap;
}
.vitrin-city {
  font-size: 13px;
  color: var(--muted);
}
.vitrin-numbers {
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-size: 15px;
  font-weight: 700;
  color: var(--text);
}
.vitrin-link {
  margin-top: 4px;
  font-size: 13px;
  font-weight: 700;
  color: var(--accent-a);
}
.vitrin-arrow {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  z-index: 2;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  border: 1px solid var(--border);
  background: var(--surface-solid);
  color: var(--text);
  display: grid;
  place-items: center;
  box-shadow: var(--shadow);
}
.vitrin-arrow svg {
  width: 20px;
  height: 20px;
}
.vitrin-arrow.prev {
  right: -14px;
}
.vitrin-arrow.next {
  left: -14px;
}
@media (max-width: 768px) {
  .vitrin-arrow {
    display: none;
  }
}
</style>
