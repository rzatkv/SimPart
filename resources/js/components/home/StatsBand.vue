<template>
  <section class="stats-band" aria-label="آمار سیم‌کارت‌ها">
    <div class="container stats-inner">
      <div class="stat">
        <span class="stat-value">{{ faDigits(SIM_STATS.available.toLocaleString('en-US')) }}</span>
        <span class="stat-label">سیم‌کارت‌های موجود</span>
      </div>
      <div class="stat-divider" aria-hidden="true" />
      <div class="stat">
        <span class="stat-value">{{ faDigits(SIM_STATS.advertised.toLocaleString('en-US')) }}</span>
        <span class="stat-label">آگهی‌شده تا کنون</span>
      </div>
    </div>
  </section>
</template>

<script setup>
import { SIM_STATS, faDigits } from '../../data/store.js'
</script>

<style scoped>
.stats-band {
  margin-top: 44px;
  padding: 28px 0;
  background: var(--rond-teal);
}
.stats-inner {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 40px;
}
.stat {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  color: #fff;
}
.stat-value {
  font-size: 30px;
  font-weight: 800;
  line-height: 1.2;
}
.stat-label {
  font-size: 14px;
  font-weight: 600;
  opacity: 0.9;
}
.stat-divider {
  width: 1px;
  align-self: stretch;
  background: rgba(255, 255, 255, 0.35);
}
@media (max-width: 560px) {
  .stats-inner {
    gap: 24px;
  }
  .stat-value {
    font-size: 24px;
  }
}
</style>
