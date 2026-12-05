<template>
  <section class="section filter-section" :class="{ side }" aria-label="جستجو">
    <div class="container">
      <div class="filter-panel">
        <div class="filter-header">جستجو</div>
        <div class="filter-body">
          <label class="field">
            <span>اپراتور</span>
            <select v-model="form.operator">
              <option value="">همه اپراتورها</option>
              <option v-for="op in OPERATORS" :key="op.key" :value="op.key">{{ op.name }}</option>
            </select>
          </label>
          <label class="field">
            <span>پیش‌شماره</span>
            <select v-model="form.prefix" :disabled="!form.operator">
              <option value="">همه پیش‌شماره‌ها</option>
              <option v-for="p in prefixOptions" :key="p" :value="p" dir="ltr">{{ p }}</option>
            </select>
          </label>
          <label class="field">
            <span>شماره</span>
            <input v-model="form.query" type="text" inputmode="numeric" placeholder="مثلاً ۱۲۳۴" dir="ltr" />
          </label>
          <label class="field">
            <span>قیمت از (تومان)</span>
            <input v-model.number="form.minPrice" type="number" min="0" placeholder="حداقل" dir="ltr" />
          </label>
          <label class="field">
            <span>قیمت تا (تومان)</span>
            <input v-model.number="form.maxPrice" type="number" min="0" placeholder="حداکثر" dir="ltr" />
          </label>
          <label class="field">
            <span>وضعیت</span>
            <select v-model="form.status">
              <option value="">همه وضعیت‌ها</option>
              <option value="صفر">صفر</option>
              <option value="کارکرده">کارکرده</option>
              <option value="در حد صفر">در حد صفر</option>
            </select>
          </label>
          <label class="field">
            <span>نوع شماره</span>
            <select v-model="form.type">
              <option value="">دائمی و اعتباری</option>
              <option value="permanent">دائمی</option>
              <option value="credit">اعتباری</option>
            </select>
          </label>
          <label class="check">
            <input v-model="form.roundOnly" type="checkbox" />
            <span>فقط شماره رند</span>
          </label>
          <label class="check">
            <input v-model="form.pricedOnly" type="checkbox" />
            <span>فقط قیمت‌دار</span>
          </label>
        </div>
        <div class="filter-actions">
          <button class="apply-btn" @click="apply">اعمال جستجو</button>
          <button class="reset-btn" @click="reset">پاک کردن فیلتر</button>
          <a class="shop-link" :href="link('/sim')">مشاهده همه در فروشگاه سیم‌کارت</a>
        </div>
        <p v-if="applied" class="applied-note">
          فیلتر اعمال شد — جدول «سیم‌کارت‌های رند» پایین با همین فیلتر به‌روز شد.
        </p>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { OPERATORS } from '../../data/store.js'
import { link } from '../../router.js'

const emit = defineEmits(['apply'])

// In-row mode: the panel sits beside VITRIN — no outer section padding /
// container of its own, and fields stack in one column.
defineProps({
  side: { type: Boolean, default: false },
})

const form = reactive({
  operator: '',
  prefix: '',
  query: '',
  minPrice: null,
  maxPrice: null,
  status: '',
  type: '',
  roundOnly: false,
  pricedOnly: false,
})

const applied = ref(false)

const prefixOptions = computed(() => {
  if (!form.operator) return []
  const op = OPERATORS.find((o) => o.key === form.operator)
  return op ? op.prefixes : []
})

// Reset the prefix when the operator changes (prefix list depends on operator).
watch(
  () => form.operator,
  () => {
    form.prefix = ''
  }
)

function apply() {
  applied.value = true
  emit('apply', { ...form })
}

function reset() {
  form.operator = ''
  form.prefix = ''
  form.query = ''
  form.minPrice = null
  form.maxPrice = null
  form.status = ''
  form.type = ''
  form.roundOnly = false
  form.pricedOnly = false
  applied.value = false
  emit('apply', null)
}
</script>

<style scoped>
.filter-panel {
  border-radius: var(--radius);
  border: 1px solid var(--border);
  background: var(--surface);
  overflow: hidden;
  box-shadow: var(--shadow);
}
.filter-header {
  background: var(--rond-teal);
  color: #fff;
  font-size: 17px;
  font-weight: 800;
  padding: 14px 20px;
}
.filter-body {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
  padding: 20px;
}
.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 13px;
  font-weight: 700;
  color: var(--text);
}
.field select,
.field input {
  font-family: var(--font);
  font-size: 14px;
  color: var(--text);
  background: var(--surface-strong);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  padding: 10px 12px;
  width: 100%;
  box-sizing: border-box;
}
.field select:disabled {
  opacity: 0.55;
}
.check {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 700;
  color: var(--text);
  padding-top: 22px;
}
.check input {
  width: 18px;
  height: 18px;
  accent-color: var(--rond-teal);
}
.filter-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
  padding: 0 20px 20px;
}
.apply-btn {
  background: var(--rond-teal);
  color: #fff;
  border: 0;
  border-radius: 999px;
  padding: 11px 26px;
  font-size: 14px;
  font-weight: 800;
}
.reset-btn {
  background: var(--surface-strong);
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 999px;
  padding: 11px 20px;
  font-size: 14px;
  font-weight: 700;
}
.shop-link {
  font-size: 13px;
  font-weight: 700;
  color: var(--accent-a);
}
.applied-note {
  margin: 0;
  padding: 0 20px 18px;
  font-size: 13px;
  color: var(--muted);
}
/* In-row mode: no section padding / inner container — the row provides it,
   and the fields stack in a single column on phones. Beside VITRIN the panel
   is COMPACT (two-column fields, tighter spacing) so its height balances the
   VITRIN instead of towering over it and leaving dead space underneath. */
.filter-section.side {
  padding: 0;
  min-width: 0;
}
.filter-section.side > .container {
  width: 100%;
  max-width: none;
  padding: 0;
  height: 100%;
}
.filter-section.side .filter-panel {
  height: 100%;
  display: flex;
  flex-direction: column;
}
.filter-section.side .filter-header {
  padding: 12px 16px;
  font-size: 16px;
}
.filter-section.side .filter-body {
  grid-template-columns: 1fr;
  gap: 10px;
  padding: 14px 16px;
  flex: 1;
  align-content: start;
}
.filter-section.side .field {
  gap: 5px;
  font-size: 12px;
}
.filter-section.side .field select,
.filter-section.side .field input {
  padding: 8px 10px;
  font-size: 13px;
}
.filter-section.side .check {
  padding-top: 0;
}
.filter-section.side .filter-actions {
  padding: 0 16px 16px;
}
.filter-section.side .applied-note {
  padding: 0 16px 14px;
}
@media (min-width: 561px) {
  .filter-section.side .filter-body {
    grid-template-columns: 1fr 1fr;
  }
}
@media (max-width: 768px) {
  .filter-body {
    grid-template-columns: repeat(2, 1fr);
  }
}
@media (max-width: 560px) {
  .filter-body {
    grid-template-columns: 1fr;
  }
  .check {
    padding-top: 0;
  }
}
</style>
