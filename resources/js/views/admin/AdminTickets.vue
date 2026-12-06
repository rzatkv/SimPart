<template>
  <section class="admin-tickets">
    <div class="page-head">
      <div>
        <h2>تیکت‌های پشتیبانی</h2>
        <p>درخواست‌های کاربران و پاسخ‌های پشتیبانی.</p>
      </div>
      <span class="count-chip">{{ faDigits(filtered.length) }} تیکت</span>
    </div>

    <div class="toolbar">
      <select v-model="statusFilter" class="form-input filter-select" aria-label="فیلتر وضعیت">
        <option value="all">همه وضعیت‌ها</option>
        <option value="open">باز</option>
        <option value="answered">پاسخ‌داده‌شده</option>
        <option value="closed">بسته</option>
      </select>
      <input
        v-model="search"
        class="form-input search-input"
        type="text"
        placeholder="جستجو در عنوان یا نام کاربر…"
        aria-label="جستجو در تیکت‌ها"
      />
    </div>

    <div class="tickets-layout">
      <!-- List -->
      <div class="ticket-list">
        <div v-if="filtered.length === 0" class="empty-note">تیکتی با این مشخصات پیدا نشد.</div>
        <article
          v-for="t in filtered"
          :key="t.id"
          class="ticket-card"
          :class="{ selected: selected && selected.id === t.id }"
          @click="openTicket(t)"
        >
          <div class="ticket-top">
            <b>{{ t.title }}</b>
            <span class="status-chip" :class="statusClass(t)">{{ statusLabel(t) }}</span>
          </div>
          <p class="ticket-meta">
            کاربر: {{ ticketUser(t) }} — دپارتمان: {{ t.department || '—' }} — بخش: {{ t.section || '—' }}
          </p>
          <p class="ticket-meta">{{ t.dateFa || '' }}</p>
        </article>
      </div>

      <!-- Thread -->
      <div class="thread-panel">
        <div v-if="!selected" class="empty-note">یک تیکت را از فهرست انتخاب کنید تا گفت‌وگو نمایش داده شود.</div>
        <template v-else>
          <div class="thread-head">
            <div>
              <h3>{{ selected.title }}</h3>
              <p class="ticket-meta">
                کاربر: {{ ticketUser(selected) }} — دپارتمان: {{ selected.department || '—' }} — بخش: {{ selected.section || '—' }} — {{ selected.dateFa || '' }}
              </p>
              <p v-if="selected.fileName" class="ticket-meta">فایل پیوست کاربر: {{ selected.fileName }}</p>
            </div>
            <span class="status-chip" :class="statusClass(selected)">{{ statusLabel(selected) }}</span>
          </div>

          <div class="messages">
            <div
              v-for="(m, i) in threadMessages"
              :key="i"
              class="message"
              :class="m.from === 'admin' ? 'msg-admin' : 'msg-user'"
            >
              <div class="msg-sender">{{ m.from === 'admin' ? 'پشتیبانی' : 'کاربر' }}</div>
              <p class="msg-text">{{ m.text }}</p>
              <span v-if="m.fileName" class="msg-file">فایل پیوست: {{ m.fileName }}</span>
              <span v-if="m.dateFa" class="msg-date">{{ m.dateFa }}</span>
            </div>
          </div>

          <form class="reply-form" @submit.prevent="onReply" novalidate>
            <div class="form-field">
              <label for="tk-reply">پاسخ پشتیبانی</label>
              <textarea
                id="tk-reply"
                v-model="replyText"
                class="form-input"
                rows="4"
                placeholder="پاسخ خود را بنویسید…"
                :disabled="!canReply"
              />
              <span v-if="replyError" class="field-error">{{ replyError }}</span>
            </div>
            <div class="form-field">
              <span class="field-label">فایل پیوست <span class="optional">(اختیاری، حداکثر ۱۰ مگابایت)</span></span>
              <label class="file-btn" for="tk-reply-file">انتخاب فایل</label>
              <input id="tk-reply-file" type="file" class="file-hidden" :disabled="!canReply" @change="onFile" />
              <span v-if="replyFileName" class="file-name">{{ replyFileName }}</span>
              <span v-if="fileError" class="field-error">{{ fileError }}</span>
              <span class="field-hint">فایل فقط نام آن ذخیره می‌شود و جایی بارگذاری نمی‌شود.</span>
            </div>
            <div class="reply-actions">
              <button type="submit" class="btn-primary" :disabled="!canReply">ارسال پاسخ</button>
              <button
                v-if="statusKey(selected) !== 'closed'"
                type="button"
                class="btn-ghost"
                :disabled="!canReply"
                @click="closeTicket"
              >
                بستن تیکت
              </button>
              <button
                v-else
                type="button"
                class="btn-ghost"
                :disabled="!canReply"
                @click="reopenTicket"
              >
                بازگشایی تیکت
              </button>
            </div>
            <p v-if="!canReply" class="perm-note">پاسخ به تیکت و تغییر وضعیت آن فقط برای نقش‌های دارای دسترسی است؛ شما فقط مشاهده می‌کنید.</p>
            <p v-if="replySuccess" class="success-note">پاسخ شما ثبت شد.</p>
          </form>
        </template>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue'
import { faDigits } from '../../data/store.js'
import { listAdminTickets, replyAdminTicket, setAdminTicketStatus, canAdmin } from '../../data/admin.js'

const MAX_FILE_BYTES = 10 * 1024 * 1024
const canReply = canAdmin('tickets.reply')

const tickets = ref([])
const statusFilter = ref('all')
const search = ref('')
const selected = ref(null)
const replyText = ref('')
const replyFileName = ref('')
const replyError = ref('')
const fileError = ref('')
const replySuccess = ref(false)

function reload() {
  try {
    tickets.value = listAdminTickets() || []
  } catch {
    tickets.value = []
  }
}
reload()

// Admin statuses are stored in Persian (real admin.js TICKET_STATUS_MAP):
// 'باز' / 'در حال بررسی' / 'پاسخ داده شده' / 'بسته شده'.
// setAdminTicketStatus also accepts 'open' / 'answered' / 'closed'.
function statusKey(t) {
  const s = String(t.status || '')
  if (s === 'closed' || s.includes('بسته')) return 'closed'
  if (s === 'answered' || s.includes('پاسخ')) return 'answered'
  return 'open'
}

function statusLabel(t) {
  const k = statusKey(t)
  if (k === 'closed') return 'بسته شده'
  if (k === 'answered') return 'پاسخ داده شده'
  if (String(t.status || '') === 'در حال بررسی') return 'در حال بررسی'
  return 'باز'
}

function statusClass(t) {
  const k = statusKey(t)
  return k === 'closed' ? 'st-closed' : k === 'answered' ? 'st-answered' : 'st-open'
}

function ticketUser(t) {
  return t.userName || t.user || t.customerName || t.mobile || t.userMobile || '—'
}

const filtered = computed(() => {
  const q = search.value.trim()
  return tickets.value.filter((t) => {
    if (statusFilter.value !== 'all' && statusKey(t) !== statusFilter.value) return false
    if (q && !String(t.title || '').includes(q) && !String(ticketUser(t)).includes(q)) return false
    return true
  })
})

const threadMessages = computed(() => {
  if (!selected.value) return []
  const first = {
    from: 'user',
    text: selected.value.text || '',
    dateFa: selected.value.dateFa || '',
    fileName: selected.value.fileName || '',
  }
  const rest = Array.isArray(selected.value.messages)
    ? selected.value.messages.map((m) => ({
      // Real admin.js replies carry {text, by, dateFa, dateIso} (no `from`).
      from: m.from || m.sender || (m.by ? 'admin' : 'user'),
      text: m.text || m.body || '',
      dateFa: m.dateFa || '',
      fileName: m.fileName || '',
    }))
    : []
  const replies = Array.isArray(selected.value.replies)
    ? selected.value.replies.map((m) => ({
      from: 'admin',
      text: typeof m === 'string' ? m : (m.text || m.body || ''),
      dateFa: typeof m === 'string' ? '' : (m.dateFa || ''),
      fileName: typeof m === 'string' ? '' : (m.fileName || ''),
    }))
    : []
  return [first, ...rest, ...replies]
})

function openTicket(t) {
  selected.value = t
  replyText.value = ''
  replyFileName.value = ''
  replyError.value = ''
  fileError.value = ''
  replySuccess.value = false
}

function refreshSelected() {
  if (!selected.value) return
  const fresh = tickets.value.find((t) => t.id === selected.value.id)
  if (fresh) selected.value = fresh
}

function onFile(event) {
  fileError.value = ''
  const file = event.target.files && event.target.files[0]
  if (!file) {
    replyFileName.value = ''
    return
  }
  if (file.size > MAX_FILE_BYTES) {
    fileError.value = 'حجم فایل بیشتر از ۱۰ مگابایت است.'
    replyFileName.value = ''
    event.target.value = ''
    return
  }
  replyFileName.value = file.name
}

function onReply() {
  replyError.value = ''
  replySuccess.value = false
  if (!canReply || !selected.value) return
  if (!replyText.value.trim()) {
    replyError.value = 'متن پاسخ را بنویسید.'
    return
  }
  replyAdminTicket(selected.value.id, { text: replyText.value.trim(), fileName: replyFileName.value })
  replyText.value = ''
  replyFileName.value = ''
  const input = document.getElementById('tk-reply-file')
  if (input) input.value = ''
  reload()
  refreshSelected()
  replySuccess.value = true
}

function closeTicket() {
  if (!canReply || !selected.value) return
  setAdminTicketStatus(selected.value.id, 'closed')
  reload()
  refreshSelected()
}

function reopenTicket() {
  if (!canReply || !selected.value) return
  setAdminTicketStatus(selected.value.id, 'open')
  reload()
  refreshSelected()
}
</script>

<style scoped>
.admin-tickets { display: flex; flex-direction: column; gap: 16px; max-width: 100%; }
.page-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
.page-head h2 { margin: 0; font-size: 20px; color: var(--text); }
.page-head p { margin: 6px 0 0; font-size: 14px; color: var(--muted); line-height: 1.9; }
.count-chip {
  background: var(--surface); border: 1px solid var(--border); border-radius: 999px;
  padding: 6px 14px; font-size: 13px; font-weight: 700; color: var(--text); white-space: nowrap;
}
.toolbar { display: flex; gap: 12px; flex-wrap: wrap; }
.filter-select { width: auto; min-width: 170px; }
.search-input { flex: 1; min-width: 200px; max-width: 420px; }
.tickets-layout { display: grid; grid-template-columns: 380px 1fr; gap: 16px; align-items: start; }
.ticket-list { display: flex; flex-direction: column; gap: 12px; max-width: 100%; }
.ticket-card {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 16px 18px; cursor: pointer; max-width: 100%;
}
.ticket-card:hover { border-color: var(--accent-a); }
.ticket-card.selected { border-color: var(--accent-a); box-shadow: 0 0 0 1px var(--accent-a); }
.ticket-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
.ticket-top b { font-size: 15px; color: var(--text); line-height: 1.8; }
.status-chip { border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 700; white-space: nowrap; }
.st-open { background: #dbeafe; color: #1d4ed8; }
.st-answered { background: #dcfce7; color: #15803d; }
.st-closed { background: #e5e7eb; color: #4b5563; }
html[data-theme="dark"] .st-open { background: #1e3a8a; color: #bfdbfe; }
html[data-theme="dark"] .st-answered { background: #14532d; color: #bbf7d0; }
html[data-theme="dark"] .st-closed { background: #374151; color: #d1d5db; }
.ticket-meta { margin: 8px 0 0; font-size: 13px; color: var(--muted); line-height: 1.9; }
.thread-panel {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 20px; display: flex; flex-direction: column; gap: 16px; max-width: 100%; min-width: 0;
}
.thread-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
.thread-head h3 { margin: 0; font-size: 17px; color: var(--text); line-height: 1.8; }
.messages { display: flex; flex-direction: column; gap: 12px; }
.message {
  border: 1px solid var(--border); border-radius: 14px; padding: 14px 16px; max-width: 100%;
  background: var(--bg);
}
.msg-admin { border-color: var(--accent-a); }
.msg-sender { font-size: 13px; font-weight: 700; color: var(--accent-a); }
.msg-user .msg-sender { color: var(--muted); }
.msg-text { margin: 6px 0 0; font-size: 14px; color: var(--text); line-height: 2; white-space: pre-wrap; word-break: break-word; }
.msg-file, .msg-date { display: block; margin-top: 6px; font-size: 12px; color: var(--muted); }
.reply-form { display: flex; flex-direction: column; gap: 12px; border-top: 1px solid var(--border); padding-top: 16px; }
.field-label { font-size: 14px; font-weight: 700; color: var(--text); }
.optional { color: var(--muted); font-weight: 400; }
.file-btn {
  display: inline-block; width: fit-content; cursor: pointer;
  background: var(--bg); color: var(--text); border: 1px dashed var(--border);
  border-radius: 10px; padding: 10px 18px; font-size: 13px; font-weight: 700;
}
.file-hidden { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; }
.file-name { font-size: 13px; color: var(--muted); word-break: break-all; }
.field-hint { font-size: 12px; color: var(--muted); line-height: 1.8; }
.reply-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.btn-primary {
  background: var(--accent-grad); color: #fff; border: 0; border-radius: 12px;
  padding: 11px 22px; cursor: pointer; font-family: inherit; font-size: 14px; font-weight: 700;
}
.btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-ghost {
  background: var(--bg); color: var(--text); border: 1px solid var(--border);
  border-radius: 12px; padding: 11px 18px; cursor: pointer; font-family: inherit; font-size: 14px; font-weight: 700;
}
.btn-ghost:disabled { opacity: 0.5; cursor: not-allowed; }
.perm-note { margin: 0; font-size: 13px; color: var(--muted); line-height: 1.9; }
.success-note {
  margin: 0; padding: 12px 14px; border-radius: 10px;
  background: #dcfce7; color: #15803d; font-size: 14px; font-weight: 700; line-height: 1.9;
}
html[data-theme="dark"] .success-note { background: #14532d; color: #bbf7d0; }
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 15px; line-height: 2;
}
@media (max-width: 960px) {
  .tickets-layout { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
  .thread-panel { padding: 16px 14px; }
  .ticket-card { padding: 14px; }
  .page-head h2 { font-size: 18px; }
}
</style>
