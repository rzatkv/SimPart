<template>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <h2>کیف <span class="grad">پول</span></h2>
        <p>اعتبار نقدی و هدیه شما؛ موجودی کیف پول مجموع این دو است.</p>
      </div>

      <!-- Equation strip: cash + gift = balance -->
      <div class="wallet-strip" aria-label="موجودی کیف پول">
        <div class="wallet-cell">
          <span>اعتبار نقدی</span>
          <b>{{ faPrice(wallet.cash) }} تومان</b>
        </div>
        <span class="wallet-op">+</span>
        <div class="wallet-cell">
          <span>اعتبار هدیه</span>
          <b>{{ faPrice(wallet.gift) }} تومان</b>
        </div>
        <span class="wallet-op">=</span>
        <div class="wallet-cell total">
          <span>موجودی کیف پول</span>
          <b>{{ faPrice(walletBalance()) }} تومان</b>
        </div>
      </div>

      <div class="wallet-layout">
        <!-- Top-up form (demo only — no real payment) -->
        <form class="wallet-form" @submit.prevent="onTopUp" novalidate>
          <h3>افزایش اعتبار</h3>
          <p class="demo-notice">نسخه نمایشی — پرداخت واقعی انجام نمی‌شود؛ مبلغ فقط در همین مرورگر به کیف پول اضافه می‌شود.</p>
          <div class="form-field">
            <label for="w-amount">مبلغ (تومان) <span class="req">*</span></label>
            <input
              id="w-amount"
              v-model="amountText"
              class="form-input"
              type="text"
              inputmode="numeric"
              dir="ltr"
              placeholder="مثلاً ۲۰۰٬۰۰۰"
              @input="onAmountInput"
            />
            <span v-if="errors.amount" class="field-error">{{ errors.amount }}</span>
          </div>
          <div class="chips" role="group" aria-label="مبالغ پیشنهادی">
            <button
              v-for="chip in QUICK_AMOUNTS"
              :key="chip"
              type="button"
              class="chip"
              :class="{ selected: amount === chip }"
              @click="setAmount(chip)"
            >
              {{ faPrice(chip) }}
            </button>
          </div>
          <div class="form-field">
            <span class="field-label">روش پرداخت</span>
            <div class="radio-row">
              <label class="radio-item">
                <input v-model="method" type="radio" value="پرداخت آنلاین" />
                پرداخت آنلاین
              </label>
              <label class="radio-item">
                <input v-model="method" type="radio" value="کارت به کارت" />
                کارت به کارت
              </label>
            </div>
          </div>
          <div class="form-field">
            <label for="w-gateway">درگاه بانکی</label>
            <select id="w-gateway" v-model="gateway" class="form-input">
              <option v-for="g in GATEWAYS" :key="g" :value="g">{{ g }}</option>
            </select>
          </div>
          <button type="submit" class="slide-cta">افزایش اعتبار (نمایشی)</button>
          <p v-if="success" class="success-note">
            مبلغ {{ faPrice(lastTopUp) }} تومان به اعتبار نقدی کیف پول اضافه شد (نمایشی).
          </p>
        </form>

        <!-- Transaction history -->
        <div class="tx-block">
          <h3>تاریخچه تراکنش‌ها</h3>
          <div class="tx-filters">
            <input
              v-model="search"
              class="form-input"
              type="text"
              placeholder="جستجو در عنوان عملیات…"
              aria-label="جستجو در عنوان عملیات"
            />
            <div class="tx-dates">
              <label>
                از تاریخ
                <input v-model="fromDate" class="form-input" type="date" />
              </label>
              <label>
                تا تاریخ
                <input v-model="toDate" class="form-input" type="date" />
              </label>
            </div>
          </div>
          <div v-if="filteredTx.length === 0" class="empty-note small">تراکنشی با این مشخصات پیدا نشد.</div>
          <ul v-else class="tx-list">
            <li v-for="tx in filteredTx" :key="tx.id" class="tx-row">
              <div>
                <b>{{ tx.title }}</b>
                <small>{{ tx.dateFa }}</small>
              </div>
              <b :class="tx.amount >= 0 ? 'tx-plus' : 'tx-minus'" dir="ltr">
                {{ tx.amount >= 0 ? '+' : '−' }}{{ faPrice(Math.abs(tx.amount)) }} تومان
              </b>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { faPrice } from '../../data/store.js'
import { toEnDigits } from '../../data/cart.js'
import { wallet, walletBalance, topUp, transactions } from '../../data/panel.js'

const QUICK_AMOUNTS = [100000, 200000, 500000, 1000000]
const GATEWAYS = ['زرین‌پال', 'زیبال', 'درگاه بانکی ملت', 'درگاه بانکی ملی']
const MIN_TOPUP = 10000

const amount = ref(0)
const amountText = ref('')
const method = ref('پرداخت آنلاین')
const gateway = ref('زرین‌پال')
const success = ref(false)
const lastTopUp = ref(0)
const errors = reactive({ amount: '' })

const search = ref('')
const fromDate = ref('')
const toDate = ref('')

function setAmount(value) {
  amount.value = value
  amountText.value = faPrice(value)
  errors.amount = ''
  success.value = false
}

function onAmountInput() {
  const digits = toEnDigits(amountText.value).replace(/\D/g, '')
  amount.value = digits ? Number(digits) : 0
  amountText.value = digits ? faPrice(Number(digits)) : ''
}

function onTopUp() {
  errors.amount = ''
  success.value = false
  if (!amount.value || amount.value < MIN_TOPUP) {
    errors.amount = `مبلغ افزایش اعتبار حداقل ${faPrice(MIN_TOPUP)} تومان است.`
    return
  }
  topUp(amount.value, `${method.value} — ${gateway.value}`)
  lastTopUp.value = amount.value
  amount.value = 0
  amountText.value = ''
  success.value = true
}

const filteredTx = computed(() => {
  const q = search.value.trim()
  return transactions.value.filter((tx) => {
    if (q && !tx.title.includes(q)) return false
    if (fromDate.value && tx.dateIso.slice(0, 10) < fromDate.value) return false
    if (toDate.value && tx.dateIso.slice(0, 10) > toDate.value) return false
    return true
  })
})
</script>

<style scoped>
.wallet-strip {
  display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
  background: var(--surface); border: 1px solid var(--border);
  border-radius: var(--radius); padding: 20px; margin-bottom: 20px; max-width: 860px;
}
.wallet-cell { flex: 1; min-width: 150px; display: flex; flex-direction: column; gap: 4px; }
.wallet-cell span { font-size: 13px; color: var(--muted); }
.wallet-cell b { font-size: 19px; color: var(--text); }
.wallet-cell.total b { color: var(--accent-a); font-size: 22px; }
.wallet-op { font-size: 22px; font-weight: 800; color: var(--muted); }
.wallet-layout { display: grid; grid-template-columns: 380px 1fr; gap: 20px; align-items: start; }
.wallet-form {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 22px; display: flex; flex-direction: column; gap: 14px;
  position: sticky; top: 84px;
}
.wallet-form h3, .tx-block h3 { margin: 0; font-size: 17px; color: var(--text); }
.demo-notice {
  margin: 0; padding: 12px 14px; border-radius: 10px;
  background: #fef3c7; color: #92400e; font-size: 13px; font-weight: 700; line-height: 1.9;
}
html[data-theme="dark"] .demo-notice { background: #78350f; color: #fde68a; }
.req { color: #ef4444; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; }
.chip {
  border: 1px solid var(--border); background: var(--bg); color: var(--text);
  border-radius: 999px; padding: 7px 14px; cursor: pointer;
  font-family: inherit; font-size: 13px; font-weight: 700;
}
.chip.selected { background: var(--rond-teal); border-color: var(--rond-teal); color: #fff; }
.field-label { font-size: 14px; font-weight: 700; color: var(--text); }
.radio-row { display: flex; gap: 18px; flex-wrap: wrap; }
.radio-item { display: flex; align-items: center; gap: 6px; font-size: 14px; color: var(--text); cursor: pointer; }
.radio-item input { accent-color: var(--accent-a); }
.success-note {
  margin: 0; padding: 12px 14px; border-radius: 10px;
  background: #dcfce7; color: #15803d; font-size: 14px; font-weight: 700; line-height: 1.9;
}
html[data-theme="dark"] .success-note { background: #14532d; color: #bbf7d0; }
.tx-block {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 22px; display: flex; flex-direction: column; gap: 16px;
}
.tx-filters { display: flex; flex-direction: column; gap: 12px; }
.tx-dates { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.tx-dates label { display: flex; flex-direction: column; gap: 6px; font-size: 13px; font-weight: 700; color: var(--text); }
.tx-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; }
.tx-row {
  display: flex; justify-content: space-between; align-items: center; gap: 14px;
  padding: 12px 0; border-top: 1px solid var(--border); flex-wrap: wrap;
}
.tx-row:first-child { border-top: 0; }
.tx-row b { font-size: 14px; color: var(--text); }
.tx-row small { display: block; font-size: 12px; color: var(--muted); margin-top: 2px; }
.tx-plus { color: #16a34a !important; }
.tx-minus { color: #dc2626 !important; }
.empty-note {
  background: var(--bg); border: 1px dashed var(--border); border-radius: 12px;
  padding: 20px; text-align: center; color: var(--muted); font-size: 14px; line-height: 2;
}
.empty-note.small { padding: 18px; }
@media (max-width: 860px) {
  .wallet-layout { grid-template-columns: 1fr; }
  .wallet-form { position: static; }
}
@media (max-width: 560px) {
  .tx-dates { grid-template-columns: 1fr; }
  .wallet-form, .tx-block { padding: 18px 14px; }
  .wallet-cell b { font-size: 17px; }
}
</style>
