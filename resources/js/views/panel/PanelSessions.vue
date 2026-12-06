<template>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <h2>نشست‌های <span class="grad">فعال</span></h2>
        <p>دستگاه‌هایی که با حساب شما وارد شده‌اند؛ اگر دستگاهی را نمی‌شناسید، نشست آن را پایان دهید.</p>
      </div>

      <div v-if="loading" class="empty-note">در حال دریافت نشست‌ها…</div>

      <div v-else-if="error" class="empty-note">
        {{ error }}
        <div class="empty-actions">
          <button type="button" class="ghost-btn" @click="reload">تلاش دوباره</button>
        </div>
      </div>

      <div v-else-if="sessions.length === 0" class="empty-note">
        نشست فعالی ثبت نشده است.
      </div>

      <div v-else>
        <div class="sessions-actions">
          <button
            type="button"
            class="ghost-btn danger-outline"
            :disabled="othersCount === 0 || busy"
            @click="confirmingOthers = true"
          >
            پایان همه‌ی نشست‌های دیگر
          </button>
          <div v-if="confirmingOthers" class="inline-confirm" role="alertdialog" aria-label="تایید پایان همه‌ی نشست‌ها">
            <span>همه‌ی نشست‌های دیگر پایان می‌یابند و آن دستگاه‌ها از حساب خارج می‌شوند. ادامه می‌دهید؟</span>
            <button type="button" class="danger-btn" :disabled="busy" @click="doTerminateOthers">بله، پایان همه</button>
            <button type="button" class="ghost-btn" @click="confirmingOthers = false">انصراف</button>
          </div>
        </div>

        <ul class="sessions-list">
          <li v-for="s in sessions" :key="s.id" class="session-card">
            <span class="device-icon" aria-hidden="true">
              <svg v-if="iconKind(s) === 'phone'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                <rect x="7" y="2.5" width="10" height="19" rx="2.5" />
                <line x1="10.5" y1="18.5" x2="13.5" y2="18.5" />
              </svg>
              <svg v-else-if="iconKind(s) === 'tablet'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                <rect x="4" y="2.5" width="16" height="19" rx="2.5" />
                <line x1="11" y1="18.5" x2="13" y2="18.5" />
              </svg>
              <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="12" rx="2" />
                <line x1="2" y1="20" x2="22" y2="20" />
              </svg>
            </span>

            <div class="session-info">
              <p class="session-device">
                {{ s.device || s.platform || 'دستگاه نامشخص' }}
                <span v-if="s.is_current" class="current-badge">این دستگاه</span>
              </p>
              <p v-if="s.platform && s.device" class="session-platform">{{ s.platform }}</p>
              <p class="session-meta">
                <span>آی‌پی: <b dir="ltr">{{ s.ip_address ? faDigits(s.ip_address) : '—' }}</b></span>
                <span>مکان: {{ s.location || 'نامشخص' }}</span>
              </p>
              <p class="session-meta">
                <span>ورود: {{ faDateTime(s.logged_in_at) }}</span>
                <span>آخرین فعالیت: {{ faDateTime(s.last_active_at) }}</span>
              </p>
            </div>

            <div class="session-actions">
              <template v-if="confirmId === String(s.id)">
                <button type="button" class="danger-btn" :disabled="busy" @click="doTerminate(s)">مطمئن هستید؟</button>
                <button type="button" class="row-link" @click="confirmId = ''">انصراف</button>
              </template>
              <button v-else type="button" class="ghost-btn" :disabled="busy" @click="confirmId = String(s.id)">
                پایان نشست
              </button>
            </div>
          </li>
        </ul>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { faDigits } from '../../data/store.js'
import { showToast } from '../../data/cart.js'
import { go } from '../../router.js'
import { listUserSessions, terminateSession, terminateOtherSessions } from '../../data/sessions.js'

const sessions = ref([])
const loading = ref(true)
const error = ref('')
const busy = ref(false)
const confirmId = ref('')
const confirmingOthers = ref(false)

const othersCount = computed(() => sessions.value.filter((s) => !s.is_current).length)

function iconKind(s) {
  const text = `${s.device || ''} ${s.platform || ''}`
  if (/آیفون|اندروید|گوشی|موبایل|iphone|android|phone/i.test(text)) return 'phone'
  if (/تبلت|آیپد|tablet|ipad/i.test(text)) return 'tablet'
  return 'laptop'
}

function faDateTime(iso) {
  if (!iso) return '—'
  const d = new Date(iso)
  if (Number.isNaN(d.getTime())) return '—'
  const date = d.toLocaleDateString('fa-IR', { day: 'numeric', month: 'long', year: 'numeric' })
  const time = d.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' })
  return `${date}، ساعت ${time}`
}

async function reload() {
  loading.value = true
  error.value = ''
  confirmId.value = ''
  confirmingOthers.value = false
  const res = await listUserSessions()
  loading.value = false
  if (!res.ok) {
    // 401 is handled inside the data layer (token cleared + redirect
    // to login); the message here is only shown for other failures.
    if (res.unauthorized) return
    error.value = res.error || 'دریافت نشست‌ها انجام نشد.'
    return
  }
  sessions.value = Array.isArray(res.sessions) ? res.sessions : []
}

async function doTerminate(s) {
  if (busy.value) return
  busy.value = true
  const res = await terminateSession(s.id)
  busy.value = false
  confirmId.value = ''
  if (!res.ok) {
    if (res.unauthorized) return
    showToast(res.error || 'پایان نشست انجام نشد.')
    return
  }
  if (res.terminatedCurrent) {
    showToast('نشست فعلی پایان یافت؛ دوباره وارد شوید.')
    go('/login')
    return
  }
  showToast('نشست پایان یافت.')
  await reload()
}

async function doTerminateOthers() {
  if (busy.value) return
  busy.value = true
  const res = await terminateOtherSessions()
  busy.value = false
  confirmingOthers.value = false
  if (!res.ok) {
    if (res.unauthorized) return
    showToast(res.error || 'پایان نشست‌ها انجام نشد.')
    return
  }
  const count = Number(res.terminated_count) || 0
  showToast(count > 0 ? `${faDigits(count)} نشست دیگر پایان یافت.` : 'نشست دیگری برای پایان دادن نبود.')
  await reload()
}

onMounted(reload)
</script>

<style scoped>
.sessions-actions { display: flex; flex-direction: column; align-items: flex-start; gap: 12px; margin-bottom: 16px; max-width: 760px; }
.inline-confirm {
  display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
  background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
  padding: 12px 14px; font-size: 14px; color: var(--text); line-height: 1.9;
}
.sessions-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 12px; max-width: 760px; }
.session-card {
  display: flex; gap: 14px; align-items: flex-start;
  background: var(--surface); border: 1px solid var(--border);
  border-radius: var(--radius); padding: 16px 18px;
}
.device-icon {
  flex: none; width: 48px; height: 48px; display: grid; place-items: center;
  border-radius: 14px; background: var(--bg); border: 1px solid var(--border);
  color: var(--accent-a);
}
.device-icon svg { width: 26px; height: 26px; }
.session-info { flex: 1; min-width: 0; }
.session-device { margin: 0 0 2px; font-size: 16px; font-weight: 800; color: var(--text); }
.session-platform { margin: 0 0 6px; font-size: 13px; color: var(--muted); }
.session-meta {
  display: flex; flex-wrap: wrap; gap: 4px 20px;
  margin: 2px 0; font-size: 13px; color: var(--muted);
}
.session-meta b { color: var(--text); font-weight: 700; }
.current-badge {
  display: inline-block; vertical-align: middle;
  background: #dcfce7; color: #15803d; border-radius: 999px;
  padding: 2px 10px; font-size: 12px; font-weight: 700; margin-inline-start: 8px;
}
html[data-theme="dark"] .current-badge { background: #14532d; color: #bbf7d0; }
.session-actions { flex: none; display: flex; flex-direction: column; align-items: flex-end; gap: 8px; }
.ghost-btn {
  background: transparent; color: var(--text); border: 1px solid var(--border);
  border-radius: 12px; padding: 9px 16px; font-weight: 700; font-family: inherit;
  cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px;
}
.ghost-btn:disabled { opacity: 0.5; cursor: default; }
.danger-outline { color: #b91c1c; border-color: #fca5a5; }
html[data-theme="dark"] .danger-outline { color: #fca5a5; border-color: #7f1d1d; }
.danger-btn {
  background: #dc2626; color: #fff; border: 0; border-radius: 12px;
  padding: 9px 16px; font-weight: 700; font-family: inherit; cursor: pointer; font-size: 14px;
}
.danger-btn:disabled { opacity: 0.6; cursor: default; }
.row-link { background: none; border: 0; padding: 0; color: var(--accent-a); font-size: 13px; font-weight: 700; cursor: pointer; font-family: inherit; }
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 16px; line-height: 2;
}
.empty-actions { display: flex; gap: 10px; justify-content: center; margin-top: 14px; flex-wrap: wrap; }
@media (max-width: 560px) {
  .session-card { flex-wrap: wrap; padding: 14px; }
  .session-info { flex: 1 1 100%; order: 2; }
  .device-icon { order: 1; }
  .session-actions { order: 3; flex-direction: row; align-items: center; width: 100%; }
}
</style>
