<template>
  <div class="cart-thumb" :class="`thumb-${item.kind || 'sim'}`" aria-hidden="true">
    <!-- SIM -->
    <svg v-if="item.kind === 'sim'" viewBox="0 0 64 44" fill="none">
      <rect x="2" y="2" width="60" height="40" rx="7" fill="url(#simGold)" stroke="rgba(255,255,255,0.5)" />
      <path d="M24 10h16l4 4v16l-4 4H24l-4-4V14l4-4z" fill="#d4a017" stroke="#8a6d1a" stroke-width="1.4" />
      <path d="M32 10v8M24 22h16M32 26v8M18 14h6M40 14h6" stroke="#8a6d1a" stroke-width="1.4" />
      <defs>
        <linearGradient id="simGold" x1="0" y1="0" x2="64" y2="44">
          <stop stop-color="#f6c453" />
          <stop offset="1" stop-color="#e09f3e" />
        </linearGradient>
      </defs>
    </svg>
    <!-- Phone -->
    <svg v-else-if="item.kind === 'phone'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <rect x="6" y="2.5" width="12" height="19" rx="2.5" />
      <path d="M10.5 5h3" />
      <circle cx="12" cy="18" r="1" fill="currentColor" />
    </svg>
    <!-- Accessory -->
    <svg v-else-if="item.kind === 'accessory'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M6 7h12l1 13H5L6 7z" />
      <path d="M9 7a3 3 0 0 1 6 0" />
    </svg>
    <!-- SIM pack -->
    <svg v-else-if="item.kind === 'pack'" viewBox="0 0 64 44" fill="none">
      <rect x="8" y="6" width="44" height="30" rx="6" fill="#f6c453" opacity="0.55" />
      <rect x="14" y="10" width="44" height="30" rx="6" fill="#eab308" />
      <path d="M30 16h12l3 3v12l-3 3H30l-3-3V19l3-3z" fill="#d4a017" stroke="#8a6d1a" stroke-width="1.2" />
    </svg>
    <!-- Landline -->
    <svg v-else-if="item.kind === 'landline'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z" />
    </svg>
    <!-- Domain -->
    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="12" r="9" />
      <path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18" />
    </svg>
  </div>
</template>

<script setup>
defineProps({
  item: { type: Object, required: true },
})
</script>

<style scoped>
.cart-thumb {
  width: 76px;
  height: 76px;
  flex: none;
  border-radius: 14px;
  display: grid;
  place-items: center;
  background: var(--chip-bg);
  border: 1px solid var(--border);
  color: var(--text);
  overflow: hidden;
}
.cart-thumb svg {
  width: 46px;
  height: 46px;
}
.thumb-sim {
  background: linear-gradient(135deg, rgba(236, 0, 140, 0.16), rgba(124, 58, 237, 0.16));
}
.thumb-phone {
  background: linear-gradient(135deg, rgba(14, 165, 233, 0.16), rgba(124, 58, 237, 0.14));
}
.thumb-accessory {
  background: linear-gradient(135deg, rgba(234, 179, 8, 0.18), rgba(240, 144, 16, 0.14));
}
@media (max-width: 560px) {
  .cart-thumb { width: 64px; height: 64px; }
  .cart-thumb svg { width: 38px; height: 38px; }
}
</style>
