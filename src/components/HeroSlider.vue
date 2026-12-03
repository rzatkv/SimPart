<template>
  <section class="hero" aria-label="پیشنهادها">
    <div class="container">
      <div
        class="slider"
        @mouseenter="pause"
        @mouseleave="resume"
      >
        <div class="slider-viewport">
          <div class="slider-track" :style="{ transform: `translateX(${index * 100}%)` }">
            <article v-for="slide in slides" :key="slide.title" class="slide" dir="rtl">
              <span class="slide-badge">{{ slide.badge }}</span>
              <h1 class="slide-title">{{ slide.title }}</h1>
              <p class="slide-text">{{ slide.text }}</p>
              <button class="slide-cta" @click="$emit('cta', slide.category)">
                {{ slide.cta }}
              </button>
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
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { SLIDES } from '../data/store.js'

defineEmits(['cta'])

const slides = SLIDES
const index = ref(0)
let timer = null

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

onMounted(start)
onBeforeUnmount(stop)
</script>
