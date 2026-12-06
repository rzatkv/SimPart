<template>
  <span class="simpart-logo" :class="`size-${size}`">
    <svg class="simpart-logo-mark" viewBox="0 0 48 48" role="img" aria-label="سیم‌پارت">
      <defs>
        <linearGradient id="spg" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stop-color="#ec008c" />
          <stop offset="0.55" stop-color="#a21caf" />
          <stop offset="1" stop-color="#7c3aed" />
        </linearGradient>
      </defs>
      <rect x="2" y="2" width="44" height="44" rx="12" fill="url(#spg)" />
      <!-- mobile phone -->
      <rect x="14" y="7" width="20" height="34" rx="4.5" fill="none" stroke="#fff" stroke-width="2.5" />
      <line x1="21" y1="11.5" x2="27" y2="11.5" stroke="#fff" stroke-width="2" stroke-linecap="round" />
      <!-- SIM card -->
      <path d="M19 18h6l2 2v9a2 2 0 0 1-2 2h-6a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2z" fill="#ffd166" />
      <path d="M23 19.5v9M18 24.5h11" stroke="#8a6d1b" stroke-width="1.1" fill="none" />
      <line x1="21" y1="37" x2="27" y2="37" stroke="#fff" stroke-width="2" stroke-linecap="round" />
    </svg>
    <span v-if="wordmark" class="simpart-logo-text">
      <span class="simpart-logo-fa">سیم‌پارت</span>
      <span class="simpart-logo-en">SimPart</span>
    </span>
  </span>
</template>

<script setup>
defineProps({
  size: { type: String, default: 'md' },
  wordmark: { type: Boolean, default: true },
})
</script>
