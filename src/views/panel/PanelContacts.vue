<template>
  <PanelLayout section="/panel/contacts">
    <div class="panel-page">
      <section class="panel-card" aria-label="اطلاعات تماس">
        <div class="card-head">
          <h1>اطلاعات تماس</h1>
        </div>

        <!-- نمای کارت تماس -->
        <div v-if="!editing" class="contact-card">
          <div class="contact-top">
            <h2 dir="ltr">{{ contact.phone || '—' }}</h2>
          </div>
          <dl class="contact-lines">
            <div class="contact-line">
              <dt>تلفن تماس</dt>
              <dd dir="ltr">{{ contact.phone || '—' }}</dd>
            </div>
            <div class="contact-line">
              <dt>آدرس</dt>
              <dd>{{ contact.address || 'آدرسی ثبت نشده است.' }}</dd>
            </div>
          </dl>
          <button type="button" class="primary-btn" @click="startEdit">ویرایش</button>
        </div>

        <!-- نمای ویرایش: فقط تلفن تماس + آدرس -->
        <form v-else class="panel-form" @submit.prevent="saveContact" novalidate>
          <div class="field">
            <label for="ct-phone">تلفن تماس <span class="required">*</span></label>
            <input id="ct-phone" v-model="editForm.phone" type="tel" inputmode="numeric" dir="ltr" placeholder="09123456789" />
          </div>
          <div class="field">
            <label for="ct-address">آدرس <span class="required">*</span></label>
            <textarea id="ct-address" v-model="editForm.address" rows="3" placeholder="آدرس تماس"></textarea>
          </div>
          <p v-if="message" class="form-error" role="alert">{{ message }}</p>
          <div class="form-actions">
            <button type="submit" class="primary-btn">ذخیره</button>
            <button type="button" class="ghost-btn" @click="cancelEdit">انصراف</button>
          </div>
        </form>
      </section>
    </div>
  </PanelLayout>
</template>

<script setup>
import { ref } from 'vue'
import PanelLayout from './PanelLayout.vue'
import { currentUser } from '../../data/auth.js'
import { isValidMobile, showToast } from '../../data/cart.js'

const CONTACTS_KEY = 'simpart-contacts'

// ---- خواندن تماس ذخیره‌شده؛ پیش‌فرض موبایل حساب کاربری ----
function loadContact() {
  try {
    const raw = localStorage.getItem(CONTACTS_KEY)
    if (raw) {
      const parsed = JSON.parse(raw)
      if (parsed && typeof parsed === 'object') {
        return {
          phone: String(parsed.phone || ''),
          address: String(parsed.address || ''),
        }
      }
    }
  } catch {
    /* storage unavailable */
  }
  return { phone: currentUser.value ? currentUser.value.mobile : '', address: '' }
}

const contact = ref(loadContact())
const editing = ref(false)
const editForm = ref({ phone: '', address: '' })
const message = ref('')

function startEdit() {
  editForm.value = { phone: contact.value.phone, address: contact.value.address }
  message.value = ''
  editing.value = true
}

function cancelEdit() {
  editing.value = false
  message.value = ''
}

function saveContact() {
  const phone = String(editForm.value.phone || '').trim()
  const address = String(editForm.value.address || '').trim()
  if (!isValidMobile(phone)) {
    message.value = 'شماره تلفن معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.'
    return
  }
  if (!address) {
    message.value = 'آدرس را وارد کنید.'
    return
  }
  contact.value = { phone, address }
  try {
    localStorage.setItem(CONTACTS_KEY, JSON.stringify(contact.value))
  } catch {
    /* storage unavailable */
  }
  message.value = ''
  editing.value = false
  showToast('اطلاعات تماس ذخیره شد')
}
</script>

<style scoped>
.panel-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.panel-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 20px;
}

.card-head {
  margin-bottom: 16px;
}

.card-head h1 {
  margin: 0;
  font-size: 22px;
  color: var(--text);
}

.contact-card {
  max-width: 560px;
}

.contact-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}

.contact-top h2 {
  margin: 0;
  font-size: 22px;
  color: var(--text);
}

.contact-lines {
  margin: 0 0 20px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.contact-line {
  display: flex;
  gap: 12px;
  border-bottom: 1px solid var(--border);
  padding-bottom: 10px;
  font-size: 14px;
  line-height: 1.9;
}

.contact-line dt {
  flex-shrink: 0;
  width: 84px;
  color: var(--muted);
  font-weight: 700;
}

.contact-line dd {
  margin: 0;
  color: var(--text);
}

.panel-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
  max-width: 520px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.field label {
  font-size: 14px;
  font-weight: 700;
  color: var(--text);
}

.required {
  color: #ef4444;
}

.field input,
.field textarea {
  width: 100%;
  box-sizing: border-box;
  background: var(--bg);
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 10px 12px;
  font-family: inherit;
  font-size: 14px;
  resize: vertical;
}

.field input:focus,
.field textarea:focus {
  outline: 2px solid #0f4c5c;
  outline-offset: 1px;
}

.form-error {
  margin: 0;
  color: #ef4444;
  font-size: 14px;
  line-height: 1.8;
}

.form-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.primary-btn {
  background: #0f4c5c;
  color: #fff;
  font-weight: 700;
  font-size: 15px;
  border: none;
  border-radius: 12px;
  padding: 12px 24px;
  cursor: pointer;
}

.ghost-btn {
  background: transparent;
  color: var(--text);
  border: 1px solid var(--border);
  font-weight: 700;
  font-size: 15px;
  border-radius: 12px;
  padding: 12px 24px;
  cursor: pointer;
}

@media (max-width: 560px) {
  .panel-card {
    padding: 16px 14px;
  }

  .contact-top h2 {
    font-size: 19px;
  }

  .primary-btn,
  .ghost-btn {
    width: 100%;
  }
}
</style>
