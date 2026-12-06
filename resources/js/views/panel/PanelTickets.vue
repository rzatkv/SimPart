<template>
  <section class="section">
    <div class="container">
      <div class="section-head">
        <h2>تیکت‌های <span class="grad">پشتیبانی</span></h2>
        <p>درخواست‌های شما به پشتیبانی؛ پاسخ‌ها در همین بخش نمایش داده می‌شوند.</p>
      </div>

      <div class="ticket-layout">
        <!-- My tickets -->
        <div class="ticket-list">
          <div v-if="tickets.length === 0" class="empty-note">هنوز تیکتی ثبت نکرده‌اید.</div>
          <article v-for="t in tickets" :key="t.id" class="ticket-card">
            <div class="ticket-top">
              <b>{{ t.title }}</b>
              <span class="status-chip" :class="statusClass(t.status)">{{ t.status }}</span>
            </div>
            <p class="ticket-meta">بخش: {{ t.section }} — دپارتمان: {{ t.department }} — {{ t.dateFa }}</p>
            <p class="ticket-text">{{ t.text }}</p>
            <p v-if="t.fileName" class="ticket-file">فایل پیوست: {{ t.fileName }}</p>
          </article>
        </div>

        <!-- New ticket form -->
        <form class="ticket-form" @submit.prevent="onSubmit" novalidate>
          <h3>تیکت جدید</h3>
          <div class="form-field">
            <label for="tk-title">عنوان <span class="req">*</span></label>
            <input id="tk-title" v-model="form.title" class="form-input" type="text" placeholder="موضوع درخواست" />
            <span v-if="errors.title" class="field-error">{{ errors.title }}</span>
          </div>
          <div class="form-row">
            <div class="form-field">
              <label for="tk-section">بخش <span class="req">*</span></label>
              <select id="tk-section" v-model="form.section" class="form-input">
                <option value="">انتخاب بخش</option>
                <option v-for="s in SECTIONS" :key="s" :value="s">{{ s }}</option>
              </select>
              <span v-if="errors.section" class="field-error">{{ errors.section }}</span>
            </div>
            <div class="form-field">
              <label for="tk-dept">دپارتمان <span class="req">*</span></label>
              <select id="tk-dept" v-model="form.department" class="form-input">
                <option value="">انتخاب دپارتمان</option>
                <option v-for="d in DEPARTMENTS" :key="d" :value="d">{{ d }}</option>
              </select>
              <span v-if="errors.department" class="field-error">{{ errors.department }}</span>
            </div>
          </div>
          <div class="form-field">
            <label for="tk-text">متن درخواست <span class="req">*</span></label>
            <textarea id="tk-text" v-model="form.text" class="form-input" rows="4" placeholder="درخواست خود را کامل بنویسید…" />
            <span v-if="errors.text" class="field-error">{{ errors.text }}</span>
          </div>
          <div class="form-field">
            <span class="field-label">فایل پیوست <span class="optional">(اختیاری، حداکثر ۱۰ مگابایت)</span></span>
            <label class="file-btn" for="tk-file">انتخاب فایل</label>
            <input id="tk-file" type="file" class="file-hidden" @change="onFile" />
            <span v-if="fileName" class="file-name">{{ fileName }}</span>
            <span v-if="errors.file" class="field-error">{{ errors.file }}</span>
            <span class="field-hint">فایل فقط روی همین مرورگر نگه داشته می‌شود و جایی بارگذاری نمی‌شود.</span>
          </div>
          <button type="submit" class="slide-cta">ثبت درخواست</button>
          <p v-if="success" class="success-note">درخواست شما با موفقیت ثبت شد؛ پشتیبانی به‌زودی پاسخ می‌دهد.</p>
        </form>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { tickets, addTicket } from '../../data/panel.js'

const SECTIONS = ['سیم‌کارت', 'گوشی موبایل', 'لوازم جانبی', 'سفارش', 'کیف پول', 'فروشگاه']
const DEPARTMENTS = ['پشتیبانی فروش', 'پشتیبانی فنی', 'مالی', 'مدیریت']
const MAX_FILE_BYTES = 10 * 1024 * 1024

const form = reactive({ title: '', section: '', department: '', text: '' })
const errors = reactive({ title: '', section: '', department: '', text: '', file: '' })
const fileName = ref('')
const success = ref(false)

const STATUS_CLASS = { 'باز': 'st-open', 'در حال بررسی': 'st-review', 'بسته': 'st-closed' }

function statusClass(status) {
  return STATUS_CLASS[status] || 'st-open'
}

function onFile(event) {
  errors.file = ''
  const file = event.target.files && event.target.files[0]
  if (!file) {
    fileName.value = ''
    return
  }
  if (file.size > MAX_FILE_BYTES) {
    errors.file = 'حجم فایل بیشتر از ۱۰ مگابایت است.'
    fileName.value = ''
    event.target.value = ''
    return
  }
  fileName.value = file.name
}

function validate() {
  Object.keys(errors).forEach((k) => { errors[k] = '' })
  let ok = true
  if (!form.title.trim()) {
    errors.title = 'عنوان درخواست را وارد کنید.'
    ok = false
  }
  if (!form.section) {
    errors.section = 'بخش را انتخاب کنید.'
    ok = false
  }
  if (!form.department) {
    errors.department = 'دپارتمان را انتخاب کنید.'
    ok = false
  }
  if (!form.text.trim() || form.text.trim().length < 10) {
    errors.text = 'متن درخواست را کامل بنویسید (حداقل ۱۰ نویسه).'
    ok = false
  }
  return ok
}

function onSubmit() {
  success.value = false
  if (!validate()) return
  addTicket({
    title: form.title,
    section: form.section,
    department: form.department,
    text: form.text,
    fileName: fileName.value,
  })
  form.title = ''
  form.section = ''
  form.department = ''
  form.text = ''
  fileName.value = ''
  const input = document.getElementById('tk-file')
  if (input) input.value = ''
  success.value = true
}
</script>

<style scoped>
.ticket-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
.ticket-list { display: flex; flex-direction: column; gap: 14px; }
.ticket-card {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: var(--radius); padding: 18px 20px;
}
.ticket-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
.ticket-top b { font-size: 15px; color: var(--text); }
.status-chip {
  border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 700; white-space: nowrap;
}
.st-open { background: #dbeafe; color: #1d4ed8; }
.st-review { background: #fef3c7; color: #b45309; }
.st-closed { background: #e5e7eb; color: #4b5563; }
html[data-theme="dark"] .st-open { background: #1e3a8a; color: #bfdbfe; }
html[data-theme="dark"] .st-review { background: #78350f; color: #fde68a; }
html[data-theme="dark"] .st-closed { background: #374151; color: #d1d5db; }
.ticket-meta { margin: 8px 0 0; font-size: 13px; color: var(--muted); }
.ticket-text { margin: 10px 0 0; font-size: 14px; color: var(--text); line-height: 1.9; }
.ticket-file { margin: 8px 0 0; font-size: 13px; color: var(--muted); }
.ticket-form {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 22px; display: flex; flex-direction: column; gap: 14px;
  position: sticky; top: 84px;
}
.ticket-form h3 { margin: 0; font-size: 17px; color: var(--text); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.req { color: #ef4444; }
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
.success-note {
  margin: 0; padding: 12px 14px; border-radius: 10px;
  background: #dcfce7; color: #15803d; font-size: 14px; font-weight: 700; line-height: 1.9;
}
html[data-theme="dark"] .success-note { background: #14532d; color: #bbf7d0; }
.empty-note {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 32px 20px; text-align: center; color: var(--muted); font-size: 15px; line-height: 2;
}
@media (max-width: 860px) {
  .ticket-layout { grid-template-columns: 1fr; }
  .ticket-form { position: static; }
}
@media (max-width: 560px) {
  .form-row { grid-template-columns: 1fr; }
  .ticket-form { padding: 18px 14px; }
}
</style>
