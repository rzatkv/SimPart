<template>
  <div class="block" :class="`block-${block.type}`">
    <!-- heading -->
    <component
      :is="`h${headingLevel}`"
      v-if="block.type === 'heading'"
      class="block-heading"
      :class="`align-${bp.align || 'center'}`"
    >
      {{ bp.text || '' }}
    </component>

    <!-- text -->
    <p v-else-if="block.type === 'text'" class="block-text" :class="`align-${bp.align || 'right'}`">
      {{ bp.text || '' }}
    </p>

    <!-- image -->
    <div v-else-if="block.type === 'image'" class="block-image" :class="`align-${bp.align || 'center'}`">
      <a v-if="bp.link" :href="link(bp.link)">
        <img :src="bp.src" :alt="bp.alt || 'تصویر'" loading="lazy" />
      </a>
      <img v-else-if="bp.src" :src="bp.src" :alt="bp.alt || 'تصویر'" loading="lazy" />
      <div v-else class="image-empty">تصویر انتخاب نشده است — آدرس تصویر را در تنظیمات بلوک وارد کنید.</div>
    </div>

    <!-- button -->
    <div v-else-if="block.type === 'button'" class="block-button" :class="`align-${bp.align || 'center'}`">
      <a :href="link(bp.link || '/')" :class="['btn', bp.style === 'outline' ? 'btn-outline' : 'btn-primary']">
        {{ bp.text || 'دکمه' }}
      </a>
    </div>

    <!-- spacer -->
    <div v-else-if="block.type === 'spacer'" class="block-spacer" :style="{ height: `${Number(bp.height) || 40}px` }" />

    <!-- divider -->
    <hr v-else-if="block.type === 'divider'" class="block-divider" />

    <!-- hero -->
    <section v-else-if="block.type === 'hero'" class="block-hero">
      <div class="hero-inner">
        <span v-if="bp.badge" class="hero-badge">{{ bp.badge }}</span>
        <h2 class="hero-title">{{ bp.title || '' }}</h2>
        <p v-if="bp.subtitle" class="hero-subtitle">{{ bp.subtitle }}</p>
        <a v-if="bp.ctaText" :href="link(bp.ctaLink || '/sim')" class="btn btn-primary hero-cta">
          {{ bp.ctaText }}
        </a>
      </div>
      <img v-if="bp.image" :src="bp.image" :alt="bp.title || 'بنر'" class="hero-image" loading="lazy" />
    </section>

    <!-- slider (simple auto-advance over the site slides) -->
    <section v-else-if="block.type === 'slider'" class="block-slider" aria-label="اسلایدر">
      <div class="slider-view">
        <div v-for="(slide, i) in SLIDES" :key="i" class="slider-slide" :class="{ active: i === slideIndex }">
          <span v-if="slide.badge" class="hero-badge">{{ slide.badge }}</span>
          <h3 class="hero-title">{{ slide.title }}</h3>
          <p class="hero-subtitle">{{ slide.text }}</p>
          <a v-if="slide.cta" :href="link('/sim')" class="btn btn-primary">{{ slide.cta }}</a>
        </div>
      </div>
      <div class="slider-nav">
        <button type="button" aria-label="قبلی" @click="slideIndex = (slideIndex + SLIDES.length - 1) % SLIDES.length">‹</button>
        <span class="slider-dots">
          <button
            v-for="(_, i) in SLIDES"
            :key="i"
            type="button"
            class="dot"
            :class="{ active: i === slideIndex }"
            :aria-label="`اسلاید ${i + 1}`"
            @click="slideIndex = i"
          />
        </span>
        <button type="button" aria-label="بعدی" @click="slideIndex = (slideIndex + 1) % SLIDES.length">›</button>
      </div>
    </section>

    <!-- banner -->
    <section
      v-else-if="block.type === 'banner'"
      class="block-banner"
      :style="{ background: bp.bg || '#01455f', color: bp.textColor || '#ffffff' }"
    >
      <div class="banner-inner">
        <h3 class="banner-title">{{ bp.title || '' }}</h3>
        <p v-if="bp.text" class="banner-text">{{ bp.text }}</p>
      </div>
      <a v-if="bp.ctaText" :href="link(bp.link || '/sim')" class="btn btn-light">{{ bp.ctaText }}</a>
    </section>

    <!-- product grid -->
    <section v-else-if="block.type === 'product-grid'" class="block-grid">
      <h3 v-if="bp.title" class="block-section-title">{{ bp.title }}</h3>
      <div class="product-grid">
        <ProductCard v-for="p in gridProducts" :key="`sim-${p.id}`" :product="p" />
        <PhoneCard v-for="ph in gridPhones" :key="`phone-${ph.id}`" :phone="ph" />
        <article v-for="pk in gridPacks" :key="`pack-${pk.id}`" class="product-card pack-card">
          <div class="product-top">
            <span class="operator-chip">سیم‌پک</span>
            <span class="product-badge">پک</span>
          </div>
          <div class="pack-title">{{ pk.title }}</div>
          <div class="product-type">{{ pk.desc }}</div>
          <div class="product-price"><b>{{ faPrice(pk.price) }}</b><span>تومان</span></div>
          <button class="add-cart-btn" type="button" @click="addPack(pk)">افزودن به سبد خرید</button>
        </article>
      </div>
      <p v-if="gridEmpty" class="block-empty">محصولی برای نمایش انتخاب نشده است.</p>
    </section>

    <!-- sim showcase -->
    <section v-else-if="block.type === 'sim-showcase'" class="block-grid">
      <h3 v-if="bp.title" class="block-section-title">{{ bp.title }}</h3>
      <div class="product-grid">
        <ProductCard v-for="p in showcaseProducts" :key="p.id" :product="p" />
      </div>
      <p v-if="showcaseProducts.length === 0" class="block-empty">سیم‌کارتی برای نمایش انتخاب نشده است.</p>
    </section>

    <!-- countdown -->
    <section v-else-if="block.type === 'countdown'" class="block-countdown">
      <h3 v-if="bp.title" class="countdown-title">{{ bp.title }}</h3>
      <div v-if="ended" class="countdown-ended">پایان یافته</div>
      <div v-else class="countdown-cells">
        <div class="countdown-cell"><b>{{ faDigits(remain.days) }}</b><span>روز</span></div>
        <div class="countdown-cell"><b>{{ faDigits(remain.hours) }}</b><span>ساعت</span></div>
        <div class="countdown-cell"><b>{{ faDigits(remain.minutes) }}</b><span>دقیقه</span></div>
        <div class="countdown-cell"><b>{{ faDigits(remain.seconds) }}</b><span>ثانیه</span></div>
      </div>
    </section>

    <!-- featured sellers -->
    <section v-else-if="block.type === 'featured-sellers'" class="block-sellers">
      <h3 v-if="bp.title" class="block-section-title">{{ bp.title }}</h3>
      <div class="sellers-grid">
        <article v-for="s in shownSellers" :key="s.id" class="seller-card">
          <div class="seller-head">
            <b>{{ s.name }}</b>
            <span class="seller-badge">{{ s.badge }}</span>
          </div>
          <div class="seller-city">{{ s.city }}</div>
          <p class="seller-note">{{ s.note }}</p>
          <div class="seller-numbers">
            <span v-for="n in s.numbers" :key="n" dir="ltr">{{ faDigits(n) }}</span>
          </div>
        </article>
      </div>
    </section>

    <!-- blog list -->
    <section v-else-if="block.type === 'blog-list'" class="block-blog">
      <h3 v-if="bp.title" class="block-section-title">{{ bp.title }}</h3>
      <div class="blog-grid">
        <a v-for="post in shownPosts" :key="post.id" :href="link(`/blog/${post.slug}`)" class="blog-card">
          <span class="blog-cat">{{ post.category }}</span>
          <h4>{{ post.title }}</h4>
          <p>{{ post.excerpt }}</p>
          <span class="blog-date">{{ post.date }}</span>
        </a>
      </div>
    </section>

    <!-- video -->
    <section v-else-if="block.type === 'video'" class="block-video">
      <h3 v-if="bp.title" class="block-section-title">{{ bp.title }}</h3>
      <video v-if="bp.src" :src="bp.src" :poster="bp.poster || undefined" controls playsinline preload="metadata" />
      <div v-else class="image-empty">ویدیویی انتخاب نشده است — آدرس ویدیو را در تنظیمات بلوک وارد کنید.</div>
    </section>

    <!-- section (columns of blocks, recursive) -->
    <div v-else-if="block.type === 'section'" class="block-section" :class="`cols-${sectionColumns}`">
      <div v-for="(cell, ci) in sectionCells" :key="ci" class="section-cell">
        <BlockRenderer v-for="child in cell" :key="child.id" :block="child" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import ProductCard from '../ProductCard.vue'
import PhoneCard from '../PhoneCard.vue'
import { PRODUCTS, PHONES, SELLERS, SIM_PACKS, BLOG_POSTS, SLIDES, faDigits, faPrice } from '../../data/store.js'
import { addToCart } from '../../data/cart.js'
import { link } from '../../router.js'

// Recursive self-reference: the component name is required for <BlockRenderer>
// inside its own template (Vue resolves the file name).
defineOptions({ name: 'BlockRenderer' })

const props = defineProps({
  block: { type: Object, required: true },
})

const bp = computed(() => props.block?.props || {})

const headingLevel = computed(() => {
  const l = Number(bp.value.level) || 2
  return l >= 1 && l <= 4 ? l : 2
})

// ---- slider ----
const slideIndex = ref(0)
let sliderTimer = null
function startSliderTimer() {
  stopSliderTimer()
  if (props.block.type === 'slider' && bp.value.autoplay !== false) {
    sliderTimer = setInterval(() => {
      slideIndex.value = (slideIndex.value + 1) % SLIDES.length
    }, 5000)
  }
}
function stopSliderTimer() {
  if (sliderTimer) {
    clearInterval(sliderTimer)
    sliderTimer = null
  }
}
watch(() => props.block.type, startSliderTimer)
onMounted(startSliderTimer)
onUnmounted(stopSliderTimer)

// ---- countdown ----
const now = ref(Date.now())
let countdownTimer = null
const targetMs = computed(() => {
  const t = Date.parse(bp.value.target || '')
  return Number.isFinite(t) ? t : 0
})
const ended = computed(() => targetMs.value > 0 && now.value >= targetMs.value)
const remain = computed(() => {
  const diff = Math.max(0, targetMs.value - now.value)
  const totalSeconds = Math.floor(diff / 1000)
  return {
    days: Math.floor(totalSeconds / 86400),
    hours: Math.floor((totalSeconds % 86400) / 3600),
    minutes: Math.floor((totalSeconds % 3600) / 60),
    seconds: totalSeconds % 60,
  }
})
onMounted(() => {
  if (props.block.type === 'countdown') {
    countdownTimer = setInterval(() => {
      now.value = Date.now()
    }, 1000)
  }
})
onUnmounted(() => {
  if (countdownTimer) clearInterval(countdownTimer)
})

// ---- product grid ----
const gridProducts = computed(() => {
  if (props.block.type !== 'product-grid') return []
  const src = bp.value.source || 'top'
  const limit = Number(bp.value.limit) || 8
  if (src === 'selected') {
    const ids = new Set((bp.value.productIds || []).map(String))
    return PRODUCTS.filter((x) => ids.has(String(x.id))).slice(0, limit)
  }
  if (src === 'best') return PRODUCTS.filter((x) => x.best).slice(0, limit)
  if (src === 'round') return PRODUCTS.filter((x) => x.round).slice(0, limit)
  if (src === 'phones' || src === 'packs') return []
  return PRODUCTS.filter((x) => x.top).slice(0, limit)
})
const gridPhones = computed(() => {
  if (props.block.type !== 'product-grid') return []
  if (bp.value.source === 'phones') return PHONES.slice(0, Number(bp.value.limit) || 8)
  if (bp.value.source === 'selected') {
    const ids = new Set((bp.value.productIds || []).map(String))
    return PHONES.filter((x) => ids.has(String(x.id)))
  }
  return []
})
const gridPacks = computed(() => {
  if (props.block.type !== 'product-grid') return []
  if (bp.value.source === 'packs') return SIM_PACKS.slice(0, Number(bp.value.limit) || 8)
  if (bp.value.source === 'selected') {
    const ids = new Set((bp.value.productIds || []).map(String))
    return SIM_PACKS.filter((x) => ids.has(String(x.id)))
  }
  return []
})
const gridEmpty = computed(
  () => gridProducts.value.length === 0 && gridPhones.value.length === 0 && gridPacks.value.length === 0,
)

function addPack(pk) {
  addToCart({
    key: `pack-${pk.id}`,
    kind: 'pack',
    title: pk.title,
    subtitle: `${pk.numbers ? pk.numbers.length : 0} شماره`,
    price: pk.price,
  })
}

// ---- sim showcase ----
const showcaseProducts = computed(() => {
  if (props.block.type !== 'sim-showcase') return []
  const limit = Number(bp.value.limit) || 8
  const ids = Array.isArray(bp.value.productIds) ? bp.value.productIds : []
  if (ids.length > 0) {
    const set = new Set(ids.map(String))
    return PRODUCTS.filter((x) => set.has(String(x.id))).slice(0, limit)
  }
  const op = bp.value.operator || 'all'
  const list = op === 'all' ? PRODUCTS : PRODUCTS.filter((x) => x.operator === op)
  return list.slice(0, limit)
})

// ---- sellers / blog ----
const shownSellers = computed(() => {
  if (props.block.type !== 'featured-sellers') return []
  const ids = Array.isArray(bp.value.sellerIds) ? bp.value.sellerIds : []
  if (ids.length === 0) return SELLERS
  const set = new Set(ids.map(String))
  return SELLERS.filter((s) => set.has(String(s.id)))
})
const shownPosts = computed(() => {
  if (props.block.type !== 'blog-list') return []
  return BLOG_POSTS.slice(0, Number(bp.value.limit) || 3)
})

// ---- section ----
const sectionColumns = computed(() => {
  if (props.block.type !== 'section') return 1
  const n = Number(bp.value.columns) || 1
  return [1, 2, 3].includes(n) ? n : 1
})
const sectionCells = computed(() => {
  if (props.block.type !== 'section') return []
  const cells = Array.isArray(bp.value.cells) ? bp.value.cells : []
  const out = []
  for (let i = 0; i < sectionColumns.value; i++) out.push(Array.isArray(cells[i]) ? cells[i] : [])
  return out
})
</script>

<style scoped>
.block {
  max-width: 100%;
  min-width: 0;
}
.align-center {
  text-align: center;
}
.align-right {
  text-align: right;
}
.align-left {
  text-align: left;
}
.block-heading {
  margin: 8px 0;
  color: var(--text);
  font-size: 26px;
  line-height: 1.6;
}
.block-text {
  margin: 8px 0;
  color: var(--text);
  font-size: 15px;
  line-height: 2;
  white-space: pre-line;
}
.block-image img {
  max-width: 100%;
  height: auto;
  border-radius: 14px;
  display: block;
  margin-inline: auto;
}
.image-empty {
  padding: 28px 16px;
  text-align: center;
  color: var(--muted);
  background: var(--surface);
  border: 1px dashed var(--border);
  border-radius: 14px;
  font-size: 13px;
}
.block-button {
  padding: 6px 0;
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
.btn-outline {
  background: transparent;
  border-color: var(--accent-a, #d946ef);
  color: var(--accent-a, #d946ef);
}
.btn-light {
  background: rgba(255, 255, 255, 0.16);
  color: #fff;
  border-color: rgba(255, 255, 255, 0.4);
}
.block-spacer {
  width: 100%;
}
.block-divider {
  border: none;
  border-top: 1px solid var(--border);
  margin: 18px 0;
}
.block-hero {
  position: relative;
  overflow: hidden;
  border-radius: 20px;
  padding: 44px 28px;
  text-align: center;
  background: linear-gradient(135deg, var(--accent-a, #d946ef), var(--accent-b, #8b5cf6));
  color: #fff;
}
.hero-inner {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}
.hero-badge {
  display: inline-block;
  background: rgba(255, 255, 255, 0.18);
  border: 1px solid rgba(255, 255, 255, 0.35);
  color: #fff;
  border-radius: 999px;
  padding: 4px 14px;
  font-size: 12px;
  font-weight: 700;
}
.hero-title {
  margin: 0;
  font-size: 30px;
  line-height: 1.6;
  color: #fff;
}
.hero-subtitle {
  margin: 0;
  font-size: 15px;
  line-height: 1.9;
  opacity: 0.95;
}
.hero-cta {
  margin-top: 6px;
}
.hero-image {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  opacity: 0.25;
}
.block-slider {
  border-radius: 20px;
  overflow: hidden;
  background: var(--surface);
  border: 1px solid var(--border);
}
.slider-view {
  position: relative;
  min-height: 220px;
}
.slider-slide {
  display: none;
  padding: 36px 24px;
  text-align: center;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}
.slider-slide.active {
  display: flex;
}
.slider-slide .hero-title {
  color: var(--text);
  font-size: 24px;
}
.slider-slide .hero-subtitle {
  color: var(--muted);
}
.slider-slide .hero-badge {
  background: var(--bg);
  border-color: var(--border);
  color: var(--text);
}
.slider-nav {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 14px;
  padding: 10px 12px 14px;
}
.slider-nav > button {
  background: var(--bg);
  border: 1px solid var(--border);
  color: var(--text);
  border-radius: 10px;
  width: 34px;
  height: 34px;
  font-size: 18px;
  cursor: pointer;
  font-family: inherit;
}
.slider-dots {
  display: flex;
  gap: 6px;
}
.dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
  border: none;
  background: var(--border);
  cursor: pointer;
  padding: 0;
}
.dot.active {
  background: var(--accent-a, #d946ef);
}
.block-banner {
  border-radius: 20px;
  padding: 28px 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}
.banner-title {
  margin: 0 0 6px;
  font-size: 22px;
  color: inherit;
}
.banner-text {
  margin: 0;
  font-size: 14px;
  line-height: 1.9;
  opacity: 0.92;
}
.block-section-title {
  margin: 4px 0 16px;
  font-size: 20px;
  color: var(--text);
  text-align: center;
}
.block-empty {
  text-align: center;
  color: var(--muted);
  font-size: 13px;
  padding: 12px 0;
}
.pack-title {
  font-size: 15px;
  font-weight: 800;
  color: var(--text);
  line-height: 1.8;
}
.pack-card .product-type {
  min-height: 48px;
}
.block-countdown {
  text-align: center;
  padding: 26px 16px;
  border-radius: 20px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.countdown-title {
  margin: 0 0 16px;
  font-size: 20px;
  color: var(--text);
}
.countdown-cells {
  display: flex;
  justify-content: center;
  gap: 12px;
  flex-wrap: wrap;
}
.countdown-cell {
  min-width: 76px;
  padding: 12px 8px;
  border-radius: 14px;
  background: var(--bg);
  border: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.countdown-cell b {
  font-size: 26px;
  color: var(--accent-a, #d946ef);
  line-height: 1.3;
}
.countdown-cell span {
  font-size: 12px;
  color: var(--muted);
}
.countdown-ended {
  font-size: 18px;
  font-weight: 800;
  color: var(--muted);
  padding: 8px 0;
}
.sellers-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 14px;
}
.seller-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 16px;
}
.seller-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  color: var(--text);
}
.seller-badge {
  font-size: 11px;
  font-weight: 700;
  background: var(--rond-yellow, #ffcb08);
  color: #222;
  border-radius: 999px;
  padding: 3px 10px;
  white-space: nowrap;
}
.seller-city {
  font-size: 12px;
  color: var(--muted);
  margin-top: 4px;
}
.seller-note {
  font-size: 13px;
  color: var(--text);
  line-height: 1.9;
  margin: 8px 0;
}
.seller-numbers {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 13px;
  color: var(--muted);
}
.blog-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 14px;
}
.blog-card {
  display: block;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 16px;
  text-decoration: none;
  color: var(--text);
}
.blog-card h4 {
  margin: 8px 0;
  font-size: 15px;
  line-height: 1.9;
}
.blog-card p {
  margin: 0 0 8px;
  font-size: 13px;
  color: var(--muted);
  line-height: 1.9;
}
.blog-cat {
  font-size: 11px;
  font-weight: 700;
  color: var(--accent-a, #d946ef);
}
.blog-date {
  font-size: 12px;
  color: var(--muted);
}
.block-video video {
  width: 100%;
  max-height: 480px;
  border-radius: 16px;
  background: #000;
  display: block;
}
.block-section {
  display: grid;
  gap: 16px;
  width: 100%;
}
.block-section.cols-1 {
  grid-template-columns: 1fr;
}
.block-section.cols-2 {
  grid-template-columns: 1fr 1fr;
}
.block-section.cols-3 {
  grid-template-columns: 1fr 1fr 1fr;
}
.section-cell {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
@media (max-width: 768px) {
  .block-section.cols-2,
  .block-section.cols-3 {
    grid-template-columns: 1fr;
  }
  .hero-title {
    font-size: 22px;
  }
  .block-heading {
    font-size: 21px;
  }
}
</style>
