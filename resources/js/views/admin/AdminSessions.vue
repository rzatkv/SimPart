<template>
  <section class="admin-sessions">
    <div class="page-head">
      <div>
        <h2>نشست‌های فعال</h2>
        <p>نشست‌های فعال همه‌ی کاربران؛ پایان دادن به یک نشست، آن کاربر را از آن دستگاه خارج می‌کند.</p>
      </div>
      <span v-if="isAdmin" class="count-chip">{{ faDigits(sessions.length) }} نشست فعال</span>
    </div>

    <!-- Admin only: manager / support / viewer never see this page's content. -->
    <div v-if="!isAdmin || denied" class="deny-note">
      <h3>دسترسی ندارید</h3>
      <p>مشاهده و مدیریت نشست‌های فعال فقط برای مدیر امکان‌پذیر است.</p>
    </div>

    <template v-else>
      <div class="toolbar">
        <input
          v-model="search"
          class="form-input search-input"
          type="text"
          placeholder="جستجو با نام یا موبایل کاربر…"
          aria-label="جستجو در نشست‌ها"
          @input="onFilterInput"
        />
        <select v-model="userFilter" class="form-input user-filter" aria-label="فیلتر بر اساس کاربر" @change="reload">
          <option value="">همه‌ی کاربران</option>
          <option v-for="u in users" :key="u.mobile" :value="u.mobile">{{ u.name || u.mobile }} — {{ faDigits(u.mobile || '') }}</option>
        </select>
        <button type="button" class="btn-ghost" :disabled="loading" @click="reload">به‌روزرسانی</button>
      </div>

      <p v-if="notice" class="success-note" role="status">{{ notice }}</p>
      <p v-if="error" class="error-note" role="alert">{{ error }}</p>

      <div v-if="loading" class="empty-note">در حال دریافت نشست‌ها…</div>
      <div v-else-if="groups.length === 0" class="empty-note">نشست فعالی با این مشخصات پیدا نشد.</div>

      <div v-else class="user-groups">
        <article v-for="g in groups" :key="g.key" class="user-card">
          <header class="user-head">
            <div class="user-id">
              <b>{{ g.user.name || '—' }}</b>
              <span dir="ltr">{{ faDigits(g.user.mobile || '') }}</span>
            </div>
            <span class="count-chip small">{{ faDigits(g.sessions.length) }} نشست</span>
            <button type="button" class="btn-danger" :disabled="terminatingUser === g.key" @click="terminateAll(g)">
              {{ terminatingUser === g.key ? 'در حال انجام…' : 'پایان همه‌ی نشست‌های این کاربر' }}
            </button>
          </header>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>دستگاه</th>
                  <th>پلتفرم</th>
                  <th>آی‌پی</th>
                  <th>موقعیت</th>
                  <th>ورود</th>
                  <th>آخرین فعالیت</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="s in g.sessions" :key="s.id">
                  <td><b>{{ s.device || '—' }}</b></td>
                  <td>{{ s.platform || '—' }}</td>
                  <td dir="ltr">{{ s.ip_address || '—' }}</td>
                  <td>{{ s.location || 'نامشخص' }}</td>
                  <td>{{ formatTime(s.logged_in_at) }}</td>
                  <td>{{ formatTime(s.last_active_at) }}</td>
                  <td>
                    <button
                      type="button"
                      class="btn-ghost danger"
                      :disabled="terminatingId === s.id"
                      @click="terminateOne(s)"
                    >
                      {{ terminatingId === s.id ? 'در حال انجام…' : 'پایان نشست' }}
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </article>
      </div>
    </template>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'
import { faDigits } from '../../data/store.js'
import {
  currentAdmin,
  getStoredAdmin,
  listAdminSessions,
  listAdminUsers,
  terminateAdminSession,
  terminateUserSessions,
} from '../../data/admin.js'

// Admin-only page: the nav item is hidden for other roles (AdminLayout),
// and this view itself denies them too, so a direct #/admin/sessions
// visit never leaks session data.
const isAdmin = computed(() => (currentAdmin.value || getStoredAdmin())?.role === 'admin')

const sessions = ref([])
const users = ref([])
const search = ref('')
const userFilter = ref('')
const loading = ref(false)
const denied = ref(false)
const error = ref('')
const notice = ref('')
const terminatingId = ref(null)
const terminatingUser = ref(null)

function loadUsers() {
  try {
    users.value = listAdminUsers() || []
  } catch {
    users.value = []
  }
}
loadUsers()

// The static data layer returns a plain array (sync); the Laravel tree
// returns a Promise of {ok, sessions, meta}. `await` normalises both.
async function reload() {
  if (!isAdmin.value) return
  loading.value = true
  error.value = ''
  denied.value = false
  try {
    const res = await listAdminSessions({ q: search.value.trim(), userId: userFilter.value })
    if (Array.isArray(res)) {
      sessions.value = res
    } else if (res && res.ok) {
      sessions.value = Array.isArray(res.sessions) ? res.sessions : []
    } else if (res && res.status === 403) {
      denied.value = true
      sessions.value = []
    } else {
      error.value = (res && res.error) || 'دریافت نشست‌ها ناموفق بود.'
      sessions.value = []
    }
  } catch {
    error.value = 'دریافت نشست‌ها ناموفق بود.'
    sessions.value = []
  }
  loading.value = false
}

let filterTimer = null
function onFilterInput() {
  clearTimeout(filterTimer)
  filterTimer = setTimeout(reload, 300)
}

reload()

// Group by user (mobile), keeping the last-active order from the data layer.
const groups = computed(() => {
  const map = new Map()
  sessions.value.forEach((s) => {
    const key = String(s.user?.mobile || s.user?.id || s.id)
    if (!map.has(key)) map.set(key, { key, user: s.user || {}, sessions: [] })
    map.get(key).sessions.push(s)
  })
  return [...map.values()]
})

function formatTime(iso) {
  if (!iso) return '—'
  const d = new Date(iso)
  if (Number.isNaN(d.getTime())) return '—'
  return d.toLocaleString('fa-IR', { dateStyle: 'medium', timeStyle: 'short' })
}

async function terminateOne(s) {
  const who = `${s.user?.name || ''} (${faDigits(s.user?.mobile || '')})`
  if (!window.confirm(`نشست «${s.device || ''}» کاربر ${who} پایان یابد؟`)) return
  terminatingId.value = s.id
  error.value = ''
  notice.value = ''
  try {
    const res = await terminateAdminSession(s.id)
    const ok = res === true || (res && res.ok)
    if (ok) {
      notice.value = 'نشست پایان یافت.'
      await reload()
    } else {
      error.value = (res && res.error) || 'پایان نشست ناموفق بود.'
    }
  } catch {
    error.value = 'پایان نشست ناموفق بود.'
  }
  terminatingId.value = null
}

async function terminateAll(g) {
  const count = g.sessions.length
  if (!window.confirm(`همه‌ی ${faDigits(count)} نشست کاربر ${g.user?.name || ''} (${faDigits(g.user?.mobile || '')}) پایان یابد؟`)) return
  terminatingUser.value = g.key
  error.value = ''
  notice.value = ''
  try {
    const res = await terminateUserSessions(g.user?.id || g.user?.mobile)
    const done = typeof res === 'number' ? res : (res && res.ok ? Number(res.terminated_count ?? count) : -1)
    if (done >= 0) {
      notice.value = `همه‌ی نشست‌های این کاربر پایان یافت (${faDigits(done)} نشست).`
      await reload()
    } else {
      error.value = (res && res.error) || 'پایان نشست‌های کاربر ناموفق بود.'
    }
  } catch {
    error.value = 'پایان نشست‌های کاربر ناموفق بود.'
  }
  terminatingUser.value = null
}
</script>

<style scoped>
.admin-sessions { display: flex; flex-direction: column; gap: 16px; max-width: 100%; }
.page-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
.page-head h2 { margin: 0; font-size: 20px; color: var(--text); }
.page-head p { margin: 6px 0 0; font-size: 14px; color: var(--muted); line-height: 1.9; }
.count-chip {
  background: var(--surface); border: 1px solid var(--border); border-radius: 999px;
  padding: 6px 14px; font-size: 13px; font-weight: 700; color: var(--text); white-space: nowrap;
}
.count-chip.small { padding: 4px 12px; font-size: 12px; }
.deny-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 22px; text-align: center;
}
.deny-note h3 { margin: 0; font-size: 18px; color: var(--text); }
.deny-note p { margin: 10px 0 0; font-size: 14px; color: var(--muted); line-height: 2; }
.toolbar { display: flex; gap: 12px; flex-wrap: wrap; }
.search-input { flex: 1; min-width: 200px; max-width: 420px; }
.user-filter { flex: none; width: auto; min-width: 200px; max-width: 320px; }
.btn-ghost {
  background: var(--surface); color: var(--text); border: 1px solid var(--border);
  border-radius: 10px; padding: 9px 16px; cursor: pointer; font-family: inherit; font-size: 13px; font-weight: 700;
  white-space: nowrap;
}
.btn-ghost:hover { background: var(--surface-strong); }
.btn-ghost:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-ghost.danger { color: #dc2626; }
.btn-danger {
  background: #dc2626; color: #fff; border: 0; border-radius: 10px;
  padding: 8px 16px; cursor: pointer; font-family: inherit; font-size: 13px; font-weight: 700;
  white-space: nowrap;
}
.btn-danger:disabled { opacity: 0.5; cursor: not-allowed; }
.success-note {
  margin: 0; padding: 12px 14px; border-radius: 10px;
  background: #dcfce7; color: #15803d; font-size: 14px; font-weight: 700; line-height: 1.9;
}
html[data-theme="dark"] .success-note { background: #14532d; color: #bbf7d0; }
.error-note {
  margin: 0; padding: 12px 14px; border-radius: 10px;
  background: #fee2e2; color: #b91c1c; font-size: 14px; font-weight: 700; line-height: 1.9;
}
html[data-theme="dark"] .error-note { background: #7f1d1d; color: #fecaca; }
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 15px; line-height: 2;
}
.user-groups { display: flex; flex-direction: column; gap: 16px; }
.user-card {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 16px; display: flex; flex-direction: column; gap: 12px; max-width: 100%;
}
.user-head { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.user-id { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; min-width: 0; }
.user-id b { font-size: 15px; color: var(--text); }
.user-id span { font-size: 13px; color: var(--muted); }
.user-head .btn-danger { margin-inline-start: auto; }
.table-wrap {
  background: var(--bg); border: 1px solid var(--border); border-radius: 12px;
  overflow-x: auto; max-width: 100%;
}
.data-table { width: 100%; border-collapse: collapse; min-width: 720px; }
.data-table th, .data-table td {
  padding: 11px 14px; text-align: right; font-size: 14px; color: var(--text);
  border-bottom: 1px solid var(--border); white-space: nowrap;
}
.data-table th { font-size: 13px; color: var(--muted); }
.data-table tbody tr:last-child td { border-bottom: 0; }
.data-table td b { font-weight: 700; }
@media (max-width: 560px) {
  .page-head h2 { font-size: 18px; }
  .user-card { padding: 14px 12px; }
  .user-head .btn-danger { margin-inline-start: 0; width: 100%; }
}
</style>
