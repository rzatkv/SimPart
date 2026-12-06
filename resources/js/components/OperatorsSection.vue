<template>
  <section id="operators" class="section">
    <div class="container">
      <div class="section-head">
        <h2>اپراتورها</h2>
        <p>سیم‌کارت‌های اپراتورهای مختلف، در یک فروشگاه</p>
      </div>

      <div class="operator-grid">
        <article v-for="op in operators" :key="op.key" class="operator-card">
          <span class="operator-logo" :style="{ background: op.color }">
            {{ op.name.charAt(0) }}
          </span>
          <h3>{{ op.name }}</h3>
          <p>{{ op.tagline }}</p>
        </article>
      </div>

      <div class="services-grid">
        <article v-for="service in services" :key="service.key" class="service-card">
          <span class="service-icon" aria-hidden="true">
            <svg v-if="service.key === 'buy'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="6" y="2.5" width="12" height="19" rx="2.5" />
              <path d="M9.5 6.5h5M9.5 10h5" />
            </svg>
            <svg v-else-if="service.key === 'round'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
            </svg>
            <svg v-else-if="service.key === 'internet'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M5 12.55a11 11 0 0 1 14.08 0" />
              <path d="M1.42 9a16 16 0 0 1 21.16 0" />
              <path d="M8.53 16.11a6 6 0 0 1 6.95 0" />
              <circle cx="12" cy="20" r="1" fill="currentColor" />
            </svg>
            <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z" />
            </svg>
          </span>
          <div>
            <h4>{{ service.title }}</h4>
            <p>{{ service.text }}</p>
          </div>
        </article>
      </div>

      <p class="section-note">
        سیم‌پارت به‌عنوان فروشگاه آنلاین سیم‌کارت، سیم‌کارت‌ها و خدمات اپراتورهای همراه اول، ایرانسل، رایتل و شاتل موبایل را در یک جا گرد آورده است.
      </p>
    </div>
  </section>
</template>

<script setup>
import { OPERATORS, SERVICES } from '../data/store.js'

const operators = OPERATORS
const services = SERVICES
</script>
