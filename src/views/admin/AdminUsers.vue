<template>
  <section class="admin-users">
    <div class="page-head">
      <div>
        <h2>مدیریت کاربران</h2>
        <p>فهرست کاربران ثبت‌نام‌شده و وضعیت حساب آن‌ها.</p>
      </div>
      <span class="count-chip">{{ faDigits(filtered.length) }} کاربر</span>
    </div>

    <div class="toolbar">
      <input
        v-model="search"
        class="form-input search-input"
        type="text"
        placeholder="جستجو با نام، موبایل یا ایمیل…"
        aria-label="جستجو در کاربران"
      />
      <select v-model="groupFilter" class="form-input group-filter" aria-label="فیلتر بر اساس گروه">
        <option value="">همه گروه‌ها</option>
        <option v-for="g in groups" :key="g.id" :value="g.id">{{ g.name }}</option>
      </select>
    </div>

    <div v-if="checked.size > 0" class="bulk-bar">
      <span>{{ faDigits(checked.size) }} کاربر انتخاب شده</span>
      <select v-model="bulkGroupId" class="form-input bulk-select" aria-label="انتقال به گروه">
        <option value="">انتقال به گروه…</option>
        <option v-for="g in groups" :key="g.id" :value="g.id">{{ g.name }}</option>
      </select>
      <button type="button" class="btn-primary bulk-btn" :disabled="!canEdit || !bulkGroupId" @click="applyBulkGroup">اعمال</button>
      <button type="button" class="btn-ghost" @click="clearChecked">لغو انتخاب</button>
    </div>

    <div v-if="filtered.length === 0" class="empty-note">کاربری با این مشخصات پیدا نشد.</div>

    <div v-else class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th><input type="checkbox" :checked="allFilteredChecked" aria-label="انتخاب همه" @change="toggleCheckAll($event.target.checked)" /></th>
            <th>نام</th>
            <th>موبایل</th>
            <th>گروه</th>
            <th>ایمیل</th>
            <th>تاریخ عضویت</th>
            <th>وضعیت</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="u in filtered" :key="u.mobile">
            <td><input type="checkbox" :checked="checked.has(u.mobile)" :aria-label="'انتخاب ' + (u.name || u.mobile)" @change="toggleCheck(u.mobile, $event.target.checked)" /></td>
            <td><b>{{ u.name || '—' }}</b></td>
            <td dir="ltr">{{ faDigits(u.mobile || '') }}</td>
            <td>
              <span class="group-badge" :style="badgeStyle(userGroups[u.mobile])">{{ userGroups[u.mobile]?.badge || '—' }}</span>
            </td>
            <td>{{ u.email || u.managerEmail || '—' }}</td>
            <td>{{ joinDate(u) }}</td>
            <td>
              <span class="status-chip" :class="isActive(u) ? 'st-active' : 'st-inactive'">
                {{ isActive(u) ? 'فعال' : 'غیرفعال' }}
              </span>
            </td>
            <td>
              <button type="button" class="btn-ghost" @click="openDetail(u)">مشاهده</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Detail modal -->
    <div v-if="selected" class="modal-backdrop" @click.self="selected = null">
      <div class="modal-card" role="dialog" aria-modal="true" aria-label="جزئیات کاربر">
        <div class="modal-head">
          <h3>جزئیات کاربر</h3>
          <button type="button" class="btn-close" @click="selected = null" aria-label="بستن">✕</button>
        </div>
        <dl class="detail-list">
          <div><dt>نام</dt><dd>{{ selected.name || '—' }}</dd></div>
          <div><dt>موبایل</dt><dd dir="ltr">{{ faDigits(selected.mobile || '') }}</dd></div>
          <div><dt>ایمیل</dt><dd>{{ selected.email || selected.managerEmail || '—' }}</dd></div>
          <div><dt>نوع حساب</dt><dd>{{ accountLabel(selected) }}</dd></div>
          <div>
            <dt>گروه کاربری</dt>
            <dd>
              <select v-model="selectedGroupId" class="form-input group-select" :disabled="!canEdit" aria-label="گروه کاربری" @change="changeSelectedGroup">
                <option v-for="g in groups" :key="g.id" :value="g.id">{{ g.name }}{{ g.discountPercent ? ' — ' + faDigits(g.discountPercent) + '٪ تخفیف' : '' }}</option>
              </select>
            </dd>
          </div>
          <div v-if="selected.accountType === 'legal'"><dt>نام شرکت</dt><dd>{{ selected.companyName || '—' }}</dd></div>
          <div><dt>استان</dt><dd>{{ selected.province || '—' }}</dd></div>
          <div><dt>شهر</dt><dd>{{ selected.city || '—' }}</dd></div>
          <div v-if="selected.nationalCode"><dt>کد ملی</dt><dd dir="ltr">{{ faDigits(selected.nationalCode) }}</dd></div>
          <div><dt>تاریخ عضویت</dt><dd>{{ joinDate(selected) }}</dd></div>
          <div><dt>تعداد سفارش‌ها</dt><dd>{{ faDigits(orderCount(selected.mobile)) }} سفارش</dd></div>
          <div>
            <dt>وضعیت حساب</dt>
            <dd>
              <span class="status-chip" :class="isActive(selected) ? 'st-active' : 'st-inactive'">
                {{ isActive(selected) ? 'فعال' : 'غیرفعال' }}
              </span>
            </dd>
          </div>
        </dl>
        <div class="modal-actions">
          <button
            type="button"
            class="btn-primary"
            :disabled="!canEdit"
            :title="canEdit ? '' : 'فقط مدیر می‌تواند وضعیت کاربر را تغییر دهد'"
            @click="toggleActive"
          >
            {{ isActive(selected) ? 'غیرفعال کردن حساب' : 'فعال کردن حساب' }}
          </button>
          <p v-if="!canEdit" class="perm-note">تغییر وضعیت حساب فقط برای مدیر امکان‌پذیر است.</p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'
import { faDigits } from '../../data/store.js'
import { listAdminUsers, setAdminUserActive, canAdmin } from '../../data/admin.js'
import { listGroups, getUserGroup, assignUserToGroup } from '../../data/groups.js'

const canEdit = canAdmin('users.edit')
const users = ref([])
const groups = ref([])
const search = ref('')
const groupFilter = ref('')
const bulkGroupId = ref('')
const checked = ref(new Set())
const groupsTick = ref(0)
const selected = ref(null)
const selectedGroupId = ref('')

function reload() {
  try {
    users.value = listAdminUsers() || []
  } catch {
    users.value = []
  }
  try {
    groups.value = listGroups()
  } catch {
    groups.value = []
  }
}
reload()

function badgeStyle(g) {
  if (!g || !g.color) return {}
  return {
    background: `${g.color}1f`,
    color: g.color,
    border: `1px solid ${g.color}66`,
  }
}

// mobile → group object; recomputed whenever groupsTick changes (after an
// assignment) so badges update without reloading the users list.
const userGroups = computed(() => {
  void groupsTick.value
  const map = {}
  users.value.forEach((u) => {
    map[u.mobile] = getUserGroup(u.mobile)
  })
  return map
})

function isActive(u) {
  return u.active !== false && u.isActive !== false && u.status !== 'غیرفعال'
}

function joinDate(u) {
  if (u.dateFa) return u.dateFa
  if (u.createdAt) return new Date(u.createdAt).toLocaleDateString('fa-IR')
  if (u.joinedAt) return new Date(u.joinedAt).toLocaleDateString('fa-IR')
  if (u.dateIso) return new Date(u.dateIso).toLocaleDateString('fa-IR')
  return '—'
}

function accountLabel(u) {
  if (u.accountType === 'legal') return 'حقوقی'
  if (u.accountType === 'individual') return 'حقیقی'
  return '—'
}

const filtered = computed(() => {
  const q = search.value.trim()
  let list = users.value
  if (groupFilter.value) {
    list = list.filter((u) => userGroups.value[u.mobile]?.id === groupFilter.value)
  }
  if (!q) return list
  return list.filter((u) =>
    String(u.name || '').includes(q) ||
    String(u.mobile || '').includes(q) ||
    String(u.email || u.managerEmail || '').includes(q),
  )
})

const allFilteredChecked = computed(() =>
  filtered.value.length > 0 && filtered.value.every((u) => checked.value.has(u.mobile)),
)

function toggleCheck(mobile, on) {
  if (on) checked.value.add(mobile)
  else checked.value.delete(mobile)
}

function toggleCheckAll(on) {
  if (on) filtered.value.forEach((u) => checked.value.add(u.mobile))
  else filtered.value.forEach((u) => checked.value.delete(u.mobile))
}

function clearChecked() {
  checked.value.clear()
  bulkGroupId.value = ''
}

function applyBulkGroup() {
  if (!canEdit || !bulkGroupId.value || checked.value.size === 0) return
  checked.value.forEach((mobile) => assignUserToGroup(mobile, bulkGroupId.value))
  groupsTick.value += 1
  clearChecked()
}

function orderCount(mobile) {
  try {
    const raw = localStorage.getItem('simpart-orders')
    const orders = raw ? JSON.parse(raw) : []
    if (!Array.isArray(orders)) return 0
    return orders.filter((o) => o && o.customer && String(o.customer.mobile || '') === String(mobile || '')).length
  } catch {
    return 0
  }
}

function openDetail(u) {
  selected.value = u
  selectedGroupId.value = getUserGroup(u.mobile).id
}

function changeSelectedGroup() {
  if (!canEdit || !selected.value || !selectedGroupId.value) return
  assignUserToGroup(selected.value.mobile, selectedGroupId.value)
  groupsTick.value += 1
}

function toggleActive() {
  if (!canEdit || !selected.value) return
  const next = !isActive(selected.value)
  setAdminUserActive(selected.value.mobile, next)
  reload()
  const fresh = users.value.find((u) => u.mobile === selected.value.mobile)
  selected.value = fresh || null
}
</script>

<style scoped>
.admin-users { display: flex; flex-direction: column; gap: 16px; max-width: 100%; }
.page-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
.page-head h2 { margin: 0; font-size: 20px; color: var(--text); }
.page-head p { margin: 6px 0 0; font-size: 14px; color: var(--muted); line-height: 1.9; }
.count-chip {
  background: var(--surface); border: 1px solid var(--border); border-radius: 999px;
  padding: 6px 14px; font-size: 13px; font-weight: 700; color: var(--text); white-space: nowrap;
}
.toolbar { display: flex; gap: 12px; flex-wrap: wrap; }
.search-input { flex: 1; min-width: 200px; max-width: 420px; }
.group-filter { flex: none; width: auto; min-width: 180px; max-width: 240px; }
.bulk-bar {
  display: flex; gap: 10px; align-items: center; flex-wrap: wrap;
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 12px 14px; font-size: 14px; font-weight: 700; color: var(--text);
}
.bulk-select { flex: none; width: auto; min-width: 180px; max-width: 240px; }
.bulk-btn { padding: 9px 18px; }
.group-badge {
  border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 700; white-space: nowrap;
}
.group-select { min-width: 200px; max-width: 320px; }
.data-table input[type="checkbox"] { width: 17px; height: 17px; accent-color: var(--accent-a); cursor: pointer; }
.table-wrap {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  overflow-x: auto; max-width: 100%;
}
.data-table { width: 100%; border-collapse: collapse; min-width: 640px; }
.data-table th, .data-table td {
  padding: 12px 14px; text-align: right; font-size: 14px; color: var(--text);
  border-bottom: 1px solid var(--border); white-space: nowrap;
}
.data-table th { font-size: 13px; color: var(--muted); }
.data-table tbody tr:last-child td { border-bottom: 0; }
.data-table td b { font-weight: 700; }
.status-chip { border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 700; white-space: nowrap; }
.st-active { background: #dcfce7; color: #15803d; }
.st-inactive { background: #fee2e2; color: #b91c1c; }
html[data-theme="dark"] .st-active { background: #14532d; color: #bbf7d0; }
html[data-theme="dark"] .st-inactive { background: #7f1d1d; color: #fecaca; }
.btn-ghost {
  background: var(--bg); color: var(--text); border: 1px solid var(--border);
  border-radius: 10px; padding: 7px 14px; cursor: pointer; font-family: inherit; font-size: 13px; font-weight: 700;
}
.btn-ghost:hover { background: var(--surface-strong); }
.btn-primary {
  background: var(--accent-grad); color: #fff; border: 0; border-radius: 12px;
  padding: 11px 22px; cursor: pointer; font-family: inherit; font-size: 14px; font-weight: 700;
}
.btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 15px; line-height: 2;
}
.modal-backdrop {
  position: fixed; inset: 0; z-index: 60; background: rgba(10, 12, 30, 0.55);
  display: flex; align-items: flex-start; justify-content: center; padding: 24px 14px; overflow-y: auto;
}
.modal-card {
  background: var(--surface-solid); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 22px; width: 100%; max-width: 520px; margin: auto 0;
}
.modal-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
.modal-head h3 { margin: 0; font-size: 17px; color: var(--text); }
.btn-close {
  background: var(--bg); color: var(--text); border: 1px solid var(--border); border-radius: 10px;
  width: 34px; height: 34px; cursor: pointer; font-size: 14px; line-height: 1;
}
.detail-list { margin: 18px 0 0; display: flex; flex-direction: column; gap: 0; }
.detail-list > div {
  display: flex; justify-content: space-between; gap: 14px; padding: 10px 0;
  border-top: 1px solid var(--border); flex-wrap: wrap;
}
.detail-list dt { font-size: 13px; color: var(--muted); }
.detail-list dd { margin: 0; font-size: 14px; color: var(--text); font-weight: 700; text-align: left; word-break: break-word; }
.modal-actions { margin-top: 18px; display: flex; flex-direction: column; gap: 10px; align-items: stretch; }
.modal-actions .btn-primary { width: 100%; }
.perm-note { margin: 0; font-size: 13px; color: var(--muted); line-height: 1.9; text-align: center; }
@media (max-width: 560px) {
  .modal-card { padding: 18px 14px; }
  .page-head h2 { font-size: 18px; }
}
</style>
