<template>
  <section class="admin-wallet">
    <div class="page-head">
      <div>
        <h2>کیف پول فروشگاه</h2>
        <p>موجودی کیف پول و تاریخچه تراکنش‌ها. این بخش فقط خواندنی است؛ افزایش اعتبار از پنل کاربر انجام می‌شود.</p>
      </div>
    </div>

    <div class="wallet-strip" aria-label="موجودی کیف پول">
      <div class="wallet-cell">
        <span>موجودی نقدی</span>
        <b>{{ faPrice(wallet.cash || 0) }} تومان</b>
      </div>
      <span class="wallet-op">+</span>
      <div class="wallet-cell">
        <span>موجودی هدیه</span>
        <b>{{ faPrice(wallet.gift || 0) }} تومان</b>
      </div>
      <span class="wallet-op">=</span>
      <div class="wallet-cell total">
        <span>موجودی کل</span>
        <b>{{ faPrice(total) }} تومان</b>
      </div>
    </div>

    <div class="tx-block">
      <div class="tx-head">
        <h3>تاریخچه تراکنش‌ها</h3>
        <span class="count-chip">{{ faDigits(filtered.length) }} تراکنش</span>
      </div>
      <div class="toolbar">
        <select v-model="typeFilter" class="form-input filter-select" aria-label="فیلتر نوع تراکنش">
          <option value="all">همه تراکنش‌ها</option>
          <option value="in">واریز</option>
          <option value="out">برداشت</option>
        </select>
        <input
          v-model="search"
          class="form-input search-input"
          type="text"
          placeholder="جستجو در عنوان تراکنش…"
          aria-label="جستجو در تراکنش‌ها"
        />
      </div>

      <div v-if="filtered.length === 0" class="empty-note">تراکنشی با این مشخصات پیدا نشد.</div>

      <div v-else class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>عنوان</th>
              <th>مبلغ</th>
              <th>نوع</th>
              <th>تاریخ</th>
              <th>موجودی بعد</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="tx in filtered" :key="tx.id">
              <td><b>{{ tx.title }}</b></td>
              <td dir="ltr">
                <b :class="tx.amount >= 0 ? 'tx-plus' : 'tx-minus'">
                  {{ tx.amount >= 0 ? '+' : '−' }}{{ faPrice(Math.abs(tx.amount || 0)) }} تومان
                </b>
              </td>
              <td>
                <span class="status-chip" :class="tx.amount >= 0 ? 'st-in' : 'st-out'">
                  {{ tx.amount >= 0 ? 'واریز' : 'برداشت' }}
                </span>
              </td>
              <td>{{ tx.dateFa || '' }}</td>
              <td>
                <span v-if="tx.balanceAfter !== undefined && tx.balanceAfter !== null" dir="ltr">{{ faPrice(tx.balanceAfter) }} تومان</span>
                <span v-else>—</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'
import { faDigits, faPrice } from '../../data/store.js'
import { getAdminWallet, listAdminWalletTransactions } from '../../data/admin.js'

const wallet = ref({ cash: 0, gift: 0 })
const transactions = ref([])
const typeFilter = ref('all')
const search = ref('')

try {
  wallet.value = getAdminWallet() || { cash: 0, gift: 0 }
} catch {
  wallet.value = { cash: 0, gift: 0 }
}
try {
  transactions.value = listAdminWalletTransactions() || []
} catch {
  transactions.value = []
}

const total = computed(() => Number(wallet.value.cash || 0) + Number(wallet.value.gift || 0))

const filtered = computed(() => {
  const q = search.value.trim()
  return transactions.value.filter((tx) => {
    if (typeFilter.value === 'in' && Number(tx.amount || 0) < 0) return false
    if (typeFilter.value === 'out' && Number(tx.amount || 0) >= 0) return false
    if (q && !String(tx.title || '').includes(q)) return false
    return true
  })
})
</script>

<style scoped>
.admin-wallet { display: flex; flex-direction: column; gap: 16px; max-width: 100%; }
.page-head h2 { margin: 0; font-size: 20px; color: var(--text); }
.page-head p { margin: 6px 0 0; font-size: 14px; color: var(--muted); line-height: 1.9; }
.wallet-strip {
  display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
  background: var(--surface); border: 1px solid var(--border);
  border-radius: var(--radius); padding: 20px; max-width: 860px;
}
.wallet-cell { flex: 1; min-width: 150px; display: flex; flex-direction: column; gap: 4px; }
.wallet-cell span { font-size: 13px; color: var(--muted); }
.wallet-cell b { font-size: 19px; color: var(--text); }
.wallet-cell.total b { color: var(--accent-a); font-size: 22px; }
.wallet-op { font-size: 22px; font-weight: 800; color: var(--muted); }
.tx-block {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 20px; display: flex; flex-direction: column; gap: 16px; max-width: 100%;
}
.tx-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
.tx-head h3 { margin: 0; font-size: 17px; color: var(--text); }
.count-chip {
  background: var(--bg); border: 1px solid var(--border); border-radius: 999px;
  padding: 6px 14px; font-size: 13px; font-weight: 700; color: var(--text); white-space: nowrap;
}
.toolbar { display: flex; gap: 12px; flex-wrap: wrap; }
.filter-select { width: auto; min-width: 170px; }
.search-input { flex: 1; min-width: 200px; max-width: 420px; }
.table-wrap { overflow-x: auto; max-width: 100%; }
.data-table { width: 100%; border-collapse: collapse; min-width: 600px; }
.data-table th, .data-table td {
  padding: 12px 14px; text-align: right; font-size: 14px; color: var(--text);
  border-bottom: 1px solid var(--border); white-space: nowrap;
}
.data-table th { font-size: 13px; color: var(--muted); }
.data-table tbody tr:last-child td { border-bottom: 0; }
.status-chip { border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 700; white-space: nowrap; }
.st-in { background: #dcfce7; color: #15803d; }
.st-out { background: #fee2e2; color: #b91c1c; }
html[data-theme="dark"] .st-in { background: #14532d; color: #bbf7d0; }
html[data-theme="dark"] .st-out { background: #7f1d1d; color: #fecaca; }
.tx-plus { color: #16a34a; }
.tx-minus { color: #dc2626; }
.empty-note {
  background: var(--bg); border: 1px dashed var(--border); border-radius: 12px;
  padding: 20px; text-align: center; color: var(--muted); font-size: 14px; line-height: 2;
}
@media (max-width: 560px) {
  .tx-block { padding: 16px 14px; }
  .wallet-cell b { font-size: 17px; }
  .page-head h2 { font-size: 18px; }
}
</style>
