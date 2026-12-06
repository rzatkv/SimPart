<template>
  <section class="operator-strip" aria-label="اپراتورها">
    <div class="container">
      <div class="strip-row">
        <a
          v-for="op in OPERATORS"
          :key="op.key"
          class="op-chip"
          :href="link(`/sim/${op.key}`)"
        >
          <span class="operator-dot" :style="{ background: op.color }" />
          <span class="op-name">{{ op.name }}</span>
          <span class="op-prefixes" dir="ltr">
            <span v-for="p in op.prefixes.slice(0, 3)" :key="p" class="prefix">{{ p }}</span>
            <span v-if="op.prefixes.length > 3" class="prefix more">+{{ faDigits(op.prefixes.length - 3) }}</span>
          </span>
        </a>
      </div>
      <div class="popular-row">
        <span class="popular-label">کدهای پربازدید:</span>
        <a
          v-for="code in POPULAR_CODES"
          :key="code.prefix"
          class="popular-chip"
          :href="link(`/sim/${code.op}/${code.prefix}`)"
          dir="ltr"
        >
          {{ code.prefix }}
        </a>
      </div>
    </div>
  </section>
</template>

<script setup>
import { OPERATORS, faDigits } from '../../data/store.js'
import { link } from '../../router.js'

const POPULAR_CODES = [
  { prefix: '0912', op: 'mci' },
  { prefix: '0910', op: 'mci' },
  { prefix: '0935', op: 'irancell' },
  { prefix: '0903', op: 'irancell' },
  { prefix: '0920', op: 'rightel' },
]
</script>

<style scoped>
.operator-strip {
  padding: 26px 0 6px;
  background: var(--bg);
}
.strip-row {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  justify-content: center;
}
.op-chip {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-size: 14px;
  font-weight: 700;
  transition: transform 0.15s ease, border-color 0.15s ease;
  max-width: 100%;
}
.op-chip:hover {
  transform: translateY(-2px);
  border-color: var(--rond-cyan);
}
.operator-dot {
  width: 11px;
  height: 11px;
  border-radius: 50%;
  flex: none;
}
.op-prefixes {
  display: inline-flex;
  gap: 4px;
  align-items: center;
}
.prefix {
  font-size: 11px;
  font-weight: 600;
  color: var(--muted);
  background: var(--surface-strong);
  border: 1px solid var(--border);
  border-radius: 999px;
  padding: 2px 7px;
}
.prefix.more {
  color: var(--text);
}
.popular-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 14px;
}
.popular-label {
  font-size: 13px;
  font-weight: 700;
  color: var(--muted);
}
.popular-chip {
  display: inline-block;
  padding: 6px 14px;
  border-radius: 999px;
  background: var(--rond-teal);
  color: #fff;
  font-size: 13px;
  font-weight: 700;
  transition: filter 0.15s ease;
}
.popular-chip:hover {
  filter: brightness(1.2);
}
@media (max-width: 560px) {
  .op-chip {
    padding: 9px 12px;
    font-size: 13px;
  }
  .op-prefixes .prefix:nth-child(n + 3) {
    display: none;
  }
}
</style>
