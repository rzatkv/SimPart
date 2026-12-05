<template>
  <section class="label-page">
    <!-- نوار ابزار مخصوص صفحه (در چاپ پنهان) -->
    <div class="label-toolbar no-print">
      <button type="button" class="print-btn" @click="printLabel">چاپ</button>
      <a class="back-link" :href="link('/admin/orders')">بازگشت به سفارش‌ها</a>
    </div>

    <!-- یافت نشد -->
    <div v-if="!order" class="not-found">
      <h2>سفارش یافت نشد</h2>
      <p>سفارشی با این کد در سیستم ثبت نشده است.</p>
      <a class="back-link" :href="link('/admin/orders')">بازگشت به سفارش‌ها</a>
    </div>

    <!-- برچسب قابل چاپ: یک برچسب در هر صفحه -->
    <div v-else class="label" dir="rtl">
      <header class="label-header">
        <h1>برچسب پستی</h1>
        <p class="label-code">
          <span class="code-title">کد سفارش</span>
          <span class="code-value" dir="ltr">{{ order.code }}</span>
        </p>
      </header>

      <div class="label-block">
        <h2>گیرنده</h2>
        <p class="recipient-name">{{ customerName }}</p>
        <p class="label-line">
          <span class="label-key">موبایل</span>
          <span class="label-value">{{ faDigits(customerMobile) }}</span>
        </p>
      </div>

      <div class="label-block">
        <h2>آدرس کامل</h2>
        <p class="label-line">
          <span class="label-key">استان</span>
          <span class="label-value">{{ customerProvince }}</span>
        </p>
        <p class="label-line">
          <span class="label-key">شهر</span>
          <span class="label-value">{{ customerCity }}</span>
        </p>
        <p class="label-line address-line">
          <span class="label-key">نشانی</span>
          <span class="label-value">{{ customerAddress }}</span>
        </p>
        <p class="label-line">
          <span class="label-key">کد پستی</span>
          <span class="label-value">{{ faDigits(customerPostal) }}</span>
        </p>
      </div>

      <div class="label-block sender-block">
        <h2>فرستنده</h2>
        <p class="sender-name">سیم‌پارت</p>
        <p v-if="storeAddress" class="label-line">
          <span class="label-key">نشانی</span>
          <span class="label-value">{{ storeAddress }}</span>
        </p>
        <p v-if="storePhone" class="label-line">
          <span class="label-key">تلفن</span>
          <span class="label-value">{{ faDigits(storePhone) }}</span>
        </p>
      </div>

      <footer class="label-footer">
        <p>لطفاً این برچسب را روی بسته پستی بچسبانید.</p>
      </footer>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import { getAdminOrder, getAdminSettings } from '../../data/admin.js'
import { faDigits } from '../../data/store.js'
import { link, route } from '../../router.js'

const props = defineProps({ code: { type: String, default: '' } })

// The shell mounts this view chromeless with params.code; the prop is the
// primary source and the live route is the fallback.
const orderCode = computed(() => props.code || route.value?.params?.code || '')

const order = computed(() => {
  if (!orderCode.value) return null
  try {
    return getAdminOrder(orderCode.value) || null
  } catch {
    return null
  }
})

const settings = computed(() => {
  try {
    return getAdminSettings() || {}
  } catch {
    return {}
  }
})

const store = computed(() => settings.value.store || {})
const storeAddress = computed(() => String(store.value.address || '').trim())
const storePhone = computed(() => String(store.value.phone || '').trim())

const customerName = computed(() => order.value?.customer?.name || order.value?.name || '—')
const customerMobile = computed(() => order.value?.customer?.mobile || order.value?.mobile || '—')
const customerProvince = computed(() => order.value?.customer?.province || '—')
const customerCity = computed(() => order.value?.customer?.city || '—')
const customerAddress = computed(() => order.value?.customer?.address || '—')
const customerPostal = computed(() => order.value?.customer?.postalCode || '—')

function printLabel() {
  window.print()
}
</script>

<style scoped>
.label-page {
  width: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 16px;
  padding: 24px 12px 48px;
  box-sizing: border-box;
}

.label-toolbar {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
  justify-content: center;
}

.print-btn {
  padding: 11px 30px;
  border: 0;
  border-radius: 12px;
  background: var(--accent-grad);
  color: #fff;
  font-family: inherit;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
}

.back-link {
  color: var(--accent-a);
  font-size: 14px;
  font-weight: 700;
  text-decoration: none;
}

.not-found {
  width: 100%;
  max-width: 560px;
  padding: 40px 20px;
  text-align: center;
  border: 1px dashed var(--border);
  border-radius: 18px;
  background: var(--surface);
  color: var(--text);
}

.not-found h2 {
  margin: 0 0 8px;
  font-size: 20px;
}

.not-found p {
  margin: 0 0 16px;
  color: var(--muted);
}

/* ---- The label itself: paper — always white bg + dark text, both themes ---- */
.label {
  width: min(105mm, 100%);
  min-height: 148mm;
  box-sizing: border-box;
  padding: 8mm 7mm;
  border: 2px solid #111;
  border-radius: 4mm;
  background: #fff;
  color: #111;
  display: flex;
  flex-direction: column;
  gap: 5mm;
  font-size: 15px;
  line-height: 1.9;
  overflow-wrap: anywhere;
}

.label-header {
  border-bottom: 2px solid #111;
  padding-bottom: 3mm;
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 4mm;
  flex-wrap: wrap;
}

.label-header h1 {
  margin: 0;
  font-size: 24px;
  font-weight: 800;
  color: #111;
}

.label-code {
  margin: 0;
  display: flex;
  align-items: baseline;
  gap: 2mm;
}

.code-title {
  font-size: 14px;
  font-weight: 700;
}

.code-value {
  font-size: 22px;
  font-weight: 800;
  letter-spacing: 1px;
}

.label-block {
  border-bottom: 1px dashed #999;
  padding-bottom: 3mm;
}

.label-block h2 {
  margin: 0 0 1mm;
  font-size: 15px;
  font-weight: 800;
  color: #555;
}

.recipient-name {
  margin: 0 0 1mm;
  font-size: 22px;
  font-weight: 800;
  line-height: 1.6;
}

.sender-name {
  margin: 0 0 1mm;
  font-size: 20px;
  font-weight: 800;
  line-height: 1.6;
}

.label-line {
  margin: 0;
  display: flex;
  gap: 3mm;
  align-items: baseline;
}

.address-line {
  align-items: flex-start;
}

.label-key {
  flex: 0 0 auto;
  min-width: 18mm;
  font-size: 13px;
  font-weight: 700;
  color: #555;
}

.label-value {
  font-size: 16px;
  font-weight: 600;
}

.sender-block {
  border-bottom: 0;
}

.label-footer {
  margin-top: auto;
  border-top: 1px dashed #999;
  padding-top: 3mm;
}

.label-footer p {
  margin: 0;
  font-size: 13px;
  color: #555;
  text-align: center;
}

@media (max-width: 480px) {
  .label-page {
    padding: 16px 8px 32px;
  }

  .label {
    padding: 6mm 5mm;
    font-size: 14px;
  }

  .label-header h1 {
    font-size: 20px;
  }

  .code-value {
    font-size: 19px;
  }

  .recipient-name,
  .sender-name {
    font-size: 19px;
  }
}
</style>

<style>
/* Print stylesheet (unscoped: @page and body rules must reach the document). */
@media print {
  @page {
    size: 105mm 148mm;
    margin: 0;
  }

  html,
  body {
    background: #fff !important;
    margin: 0 !important;
    padding: 0 !important;
  }

  body * {
    visibility: hidden;
  }

  .label-page,
  .label-page * {
    visibility: visible;
  }

  .label-page {
    position: absolute;
    inset: 0;
    display: block;
    padding: 0;
    margin: 0;
  }

  .no-print {
    display: none !important;
  }

  .label {
    width: 105mm;
    min-height: 148mm;
    margin: 0;
    border: 2px solid #111;
    border-radius: 0;
    background: #fff !important;
    color: #111 !important;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
}
</style>
