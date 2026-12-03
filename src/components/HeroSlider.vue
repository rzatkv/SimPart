<template>
  <section class="hero" aria-label="پیشنهادها">
    <div class="container">
      <div
        class="slider"
        :class="{ dragging }"
        @mouseenter="pause"
        @mouseleave="resume"
        @click.capture="guardClick"
      >
        <div
          class="slider-viewport"
          @pointerdown="onDragStart"
          @pointermove="onDragMove"
          @pointerup="onDragEnd"
          @pointercancel="onDragEnd"
        >
          <div class="slider-track" :style="trackStyle">
            <article v-for="slide in slides" :key="slide.title" class="slide slide-media-slide" dir="rtl">
              <img
                v-if="slide.media === 'photo'"
                class="slide-media"
                :src="slide.image"
                :alt="slide.alt"
              />
              <video
                v-else
                class="slide-media"
                :src="slide.video"
                :poster="slide.poster"
                autoplay
                muted
                loop
                playsinline
                :ref="(el) => { if (el) videoEl = el }"
              />
              <div class="slide-scrim" aria-hidden="true" />
              <div class="slide-content">
                <span class="slide-badge">{{ slide.badge }}</span>
                <h1 class="slide-title">{{ slide.title }}</h1>
                <p class="slide-text">{{ slide.text }}</p>
                <button class="slide-cta" @click="$emit('cta', slide.category)">
                  {{ slide.cta }}
                </button>
              </div>
            </article>
          </div>
        </div>
        <button class="slider-arrow prev" @click="prev" aria-label="اسلاید قبلی">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <path d="m9 18 6-6-6-6" />
          </svg>
        </button>
        <button class="slider-arrow next" @click="next" aria-label="اسلاید بعدی">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <path d="m15 18-6-6 6-6" />
          </svg>
        </button>
        <div class="slider-dots">
          <button
            v-for="(slide, i) in slides"
            :key="slide.title"
            :class="{ on: i === index }"
            @click="goTo(i)"
            :aria-label="`اسلاید ${i + 1}`"
          />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { SLIDES } from '../data/store.js'

defineEmits(['cta'])

const slides = SLIDES
const index = ref(0)
const videoEl = ref(null)
let timer = null

// Swipe / drag state (Pointer Events cover touch + mouse).
// RTL: the next slide sits to the LEFT, so swiping left (dx < 0) goes next
// and the track follows with the inverted offset (-dx).
const dragging = ref(false)
const dragDX = ref(0)
const justDragged = ref(false)
let dragStartX = 0
let dragPointerId = null

const trackStyle = computed(() => {
  let offset = -dragDX.value
  // Rubber-band at the wrap edges (prev from first / next from last wraps).
  if ((index.value === 0 && dragDX.value > 0) || (index.value === slides.length - 1 && dragDX.value < 0)) {
    offset *= 0.35
  }
  return { transform: `translateX(${index.value * 100}%) translateX(${offset}px)` }
})

function onDragStart(e) {
  if (e.button !== undefined && e.button !== 0) return
  if (dragPointerId !== null) return
  dragPointerId = e.pointerId
  dragStartX = e.clientX
  dragDX.value = 0
  dragging.value = true
  justDragged.value = false
  stop()
  e.currentTarget.setPointerCapture?.(e.pointerId)
}

function onDragMove(e) {
  if (!dragging.value || e.pointerId !== dragPointerId) return
  dragDX.value = e.clientX - dragStartX
}

function onDragEnd(e) {
  if (!dragging.value || (e.pointerId !== undefined && e.pointerId !== dragPointerId)) return
  dragging.value = false
  dragPointerId = null
  const dx = dragDX.value
  dragDX.value = 0
  if (dx < -50) {
    justDragged.value = true
    next()
    return
  }
  if (dx > 50) {
    justDragged.value = true
    prev()
    return
  }
  if (Math.abs(dx) > 10) justDragged.value = true
  start()
}

// A drag that ends on the CTA button would otherwise fire its click.
function guardClick(e) {
  if (justDragged.value) {
    justDragged.value = false
    e.preventDefault()
    e.stopPropagation()
  }
}

function syncVideo() {
  if (!videoEl.value) return
  if (slides[index.value].media === 'video') {
    videoEl.value.play().catch(() => { /* autoplay blocked — poster stays */ })
  } else {
    videoEl.value.pause()
  }
}

watch(index, syncVideo)

function goTo(i) {
  index.value = (i + slides.length) % slides.length
  restart()
}

function next() {
  goTo(index.value + 1)
}

function prev() {
  goTo(index.value - 1)
}

function start() {
  stop()
  timer = setInterval(() => {
    index.value = (index.value + 1) % slides.length
  }, 5000)
}

function stop() {
  if (timer) {
    clearInterval(timer)
    timer = null
  }
}

function restart() {
  start()
}

function pause() {
  stop()
}

function resume() {
  start()
}

onMounted(() => {
  start()
  syncVideo()
})
onBeforeUnmount(stop)
</script>
