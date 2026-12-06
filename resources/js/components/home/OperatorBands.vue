<template>
  <section class="operator-bands" aria-label="سیم‌کارت اپراتورها">
    <div class="band band-cyan">
      <div class="container band-inner">
        <h2>سیم‌کارت همراه اول</h2>
        <div class="band-links">
          <a
            v-for="p in mci.prefixes"
            :key="p"
            :href="link(`/sim/mci/${p}`)"
            dir="ltr"
          >
            {{ p }}
          </a>
        </div>
      </div>
    </div>
    <div class="band band-yellow">
      <div class="container band-inner">
        <h2>سیم‌کارت ایرانسل</h2>
        <div class="band-links">
          <a
            v-for="p in irancell.prefixes"
            :key="p"
            :href="link(`/sim/irancell/${p}`)"
            dir="ltr"
          >
            {{ p }}
          </a>
        </div>
      </div>
    </div>
    <div class="band band-blue">
      <div class="container band-inner">
        <h2>سیم‌کارت همه اپراتورها</h2>
        <div class="band-grid">
          <a
            v-for="op in OPERATORS"
            :key="op.key"
            class="band-op"
            :href="link(`/sim/${op.key}`)"
          >
            <span class="operator-dot" :style="{ background: op.color }" />
            {{ op.name }}
          </a>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import { OPERATORS, operatorByKey } from '../../data/store.js'
import { link } from '../../router.js'

const mci = computed(() => operatorByKey('mci'))
const irancell = computed(() => operatorByKey('irancell'))
</script>

<style scoped>
.operator-bands {
  margin-top: 44px;
}
.band {
  padding: 30px 0;
  color: #0b2530;
}
.band-cyan {
  background: var(--rond-cyan);
}
.band-yellow {
  background: var(--rond-yellow);
}
.band-blue {
  background: var(--rond-blue);
}
.band-inner h2 {
  margin: 0 0 16px;
  font-size: 22px;
  font-weight: 800;
  color: #0b2530;
}
.band-links {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.band-links a {
  display: inline-block;
  padding: 7px 14px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.55);
  color: #0b2530;
  font-size: 14px;
  font-weight: 700;
  border: 1px solid rgba(11, 37, 48, 0.15);
  transition: background 0.15s ease;
}
.band-links a:hover {
  background: rgba(255, 255, 255, 0.9);
}
.band-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
  gap: 10px;
}
.band-op {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 11px 14px;
  border-radius: var(--radius-sm);
  background: rgba(255, 255, 255, 0.55);
  color: #0b2530;
  font-size: 14px;
  font-weight: 700;
  border: 1px solid rgba(11, 37, 48, 0.15);
  transition: background 0.15s ease;
}
.band-op:hover {
  background: rgba(255, 255, 255, 0.9);
}
.operator-dot {
  width: 11px;
  height: 11px;
  border-radius: 50%;
  flex: none;
}
</style>
