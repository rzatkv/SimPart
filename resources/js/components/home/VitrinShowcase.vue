<template>
  <section class="section vitrin" :class="{ side }" aria-label="ویترین هوشمند">
    <div class="container">
      <div class="section-head">
        <h2>ویترین <span class="grad">هوشمند</span></h2>
        <p>سیم‌کارت‌های منتخب سیم‌پارت</p>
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
          <article v-for="sim in featuredSims" :key="sim.id" class="vitrin-card">
            <div class="vitrin-top">
              <span class="vitrin-op"><span class="op-dot" :style="{ background: operatorByKey(sim.operator).color }"></span>{{ operatorByKey(sim.operator).name }}</span>
              <span v-if="sim.round" class="vitrin-badge">رند</span>
              <span v-else-if="sim.discountPct" class="vitrin-badge off">{{ faDigits(sim.discountPct) }}٪ تخفیف</span>
            </div>
            <div class="vitrin-number" dir="ltr">{{ faDigits(sim.number) }}</div>
            <div class="vitrin-city">{{ TYPE_LABEL[sim.type] }}</div>
            <div class="vitrin-price">
              <span v-if="sim.discountPct" class="old-price">{{ faPrice(oldPrice(sim)) }} تومان</span>
              <span class="price">{{ faPrice(sim.price) }} تومان</span>
            </div>
            <button class="vitrin-add" @click="add(sim)">افزودن به سبد خرید</button>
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
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { PRODUCTS, operatorByKey, TYPE_LABEL, faDigits, faPrice } from '../../data/store.js'
import { addToCart } from '../../data/cart.js'

defineProps({
  // In-row mode: the section sits beside the search panel — no outer
  // section padding / container of its own, it fills the row instead.
  side: { type: Boolean, default: false },
})

const trackRef = ref(null)
let timer = null

// SIM-card showcase: rond numbers first, then top SIMs.
const featuredSims = computed(() => {
  const rond = PRODUCTS.filter((p) => p.round)
  const top = PRODUCTS.filter((p) => p.top && !p.round)
  return [...rond, ...top].slice(0, 8)
})

function oldPrice(sim) {
  return sim.discountPct ? Math.round(sim.price / (1 - sim.discountPct / 100)) : 0
}

function add(sim) {
  const operator = operatorByKey(sim.operator)
  addToCart({
    key: `sim-${sim.id}`,
    kind: 'sim',
    title: sim.number,
    subtitle: `${operator.name} — ${TYPE_LABEL[sim.type]}`,
    price: sim.price,
    discountPct: sim.discountPct || 0,
  })
}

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
.vitrin-op {
  display: flex;
  align-items: center;
  gap: 7px;
  font-size: 14px;
  font-weight: 800;
  color: var(--text);
}
.op-dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
  flex: none;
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
.vitrin-badge.off {
  background: var(--danger, #dc2626);
}
.vitrin-number {
  font-size: 19px;
  font-weight: 800;
  letter-spacing: 0.5px;
  color: var(--text);
}
.vitrin-city {
  font-size: 13px;
  color: var(--muted);
}
.vitrin-price {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 8px;
}
.vitrin-price .price {
  font-size: 16px;
  font-weight: 800;
  color: var(--text);
}
.vitrin-price .old-price {
  font-size: 13px;
  color: var(--muted);
  text-decoration: line-through;
}
.vitrin-add {
  margin-top: 4px;
  border: 0;
  border-radius: 999px;
  padding: 10px 16px;
  background: var(--rond-teal);
  color: #fff;
  font-size: 13.5px;
  font-weight: 800;
}
.vitrin-add:hover {
  filter: brightness(1.12);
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
/* In-row mode: no section padding / inner container — the row provides it.
   Beside the search the showcase shows TWO rows of SIM cards (same 8 cards)
   and stretches to the row height, so no dead space sits under the VITRIN
   next to the tall search panel. */
.vitrin.side {
  padding: 0;
  min-width: 0;
  display: flex;
  flex-direction: column;
}
.vitrin.side > .container {
  width: 100%;
  max-width: none;
  padding: 0;
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 0;
}
.vitrin.side .vitrin-wrap {
  flex: 1;
  display: flex;
  min-height: 0;
}
.vitrin.side .vitrin-track {
  display: grid;
  grid-auto-flow: column;
  grid-template-rows: repeat(2, minmax(0, 1fr));
  grid-auto-columns: min(300px, 82vw);
  flex: 1;
  min-height: 0;
}
.vitrin.side .vitrin-card {
  min-width: 0;
}
@media (max-width: 768px) {
  .vitrin-arrow {
    display: none;
  }
}
</style>
