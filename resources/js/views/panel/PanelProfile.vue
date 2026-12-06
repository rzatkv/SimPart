<template>
  <PanelLayout :section="section === 'change-password' ? '/panel/change-password' : '/panel/profile'">
    <div class="panel-page">
      <!-- ======== تغییر رمز عبور ======== -->
      <section v-if="section === 'change-password'" class="panel-card" aria-label="تغییر رمز عبور">
        <div class="card-head">
          <h1>تغییر رمز عبور</h1>
        </div>
        <form class="panel-form" @submit.prevent="submitPassword" novalidate>
          <div class="field">
            <label for="pw-current">رمز فعلی <span class="required">*</span></label>
            <div class="password-wrap">
              <input
                id="pw-current"
                v-model="pwForm.current"
                :type="showCurrent ? 'text' : 'password'"
                dir="ltr"
                autocomplete="current-password"
              />
              <button type="button" class="eye-btn" :aria-label="showCurrent ? 'پنهان کردن رمز' : 'نمایش رمز'" @click="showCurrent = !showCurrent">
                <svg v-if="showCurrent" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" /><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" /><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" /><line x1="1" y1="1" x2="23" y2="23" /></svg>
                <svg v-else viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" /><circle cx="12" cy="12" r="3" /></svg>
              </button>
            </div>
          </div>
          <div class="field">
            <label for="pw-new">رمز جدید <span class="required">*</span></label>
            <div class="password-wrap">
              <input
                id="pw-new"
                v-model="pwForm.next"
                :type="showNext ? 'text' : 'password'"
                dir="ltr"
                autocomplete="new-password"
                placeholder="حداقل ۶ کاراکتر"
              />
              <button type="button" class="eye-btn" :aria-label="showNext ? 'پنهان کردن رمز' : 'نمایش رمز'" @click="showNext = !showNext">
                <svg v-if="showNext" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" /><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" /><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" /><line x1="1" y1="1" x2="23" y2="23" /></svg>
                <svg v-else viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" /><circle cx="12" cy="12" r="3" /></svg>
              </button>
            </div>
          </div>
          <div class="field">
            <label for="pw-repeat">تکرار رمز جدید <span class="required">*</span></label>
            <div class="password-wrap">
              <input
                id="pw-repeat"
                v-model="pwForm.repeat"
                :type="showRepeat ? 'text' : 'password'"
                dir="ltr"
                autocomplete="new-password"
              />
              <button type="button" class="eye-btn" :aria-label="showRepeat ? 'پنهان کردن رمز' : 'نمایش رمز'" @click="showRepeat = !showRepeat">
                <svg v-if="showRepeat" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" /><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" /><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" /><line x1="1" y1="1" x2="23" y2="23" /></svg>
                <svg v-else viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" /><circle cx="12" cy="12" r="3" /></svg>
              </button>
            </div>
          </div>
          <p v-if="pwMessage" class="form-error" role="alert">{{ pwMessage }}</p>
          <button type="submit" class="primary-btn">تغییر رمز عبور</button>
        </form>
      </section>

      <!-- ======== حساب کاربری ======== -->
      <section v-else class="panel-card" aria-label="حساب کاربری">
        <div class="card-head">
          <h1>حساب کاربری</h1>
        </div>

        <div class="info-banner">
          <p>تغییر اطلاعات فقط از طریق تیکت پشتیبانی امکان‌پذیر است.</p>
          <a :href="link('/panel/tickets')" class="banner-btn">ارسال تیکت</a>
        </div>

        <form class="panel-form" @submit.prevent="submitProfile" novalidate>
          <div class="field">
            <label for="pf-first">نام</label>
            <input id="pf-first" v-model="profileForm.firstName" type="text" disabled />
          </div>
          <div class="field">
            <label for="pf-last">نام خانوادگی</label>
            <input id="pf-last" v-model="profileForm.lastName" type="text" disabled />
          </div>
          <div class="field">
            <label for="pf-mobile">موبایل</label>
            <input id="pf-mobile" v-model="profileForm.mobile" type="tel" dir="ltr" disabled />
          </div>
          <div class="field">
            <label for="pf-national">کد ملی</label>
            <input id="pf-national" v-model="profileForm.nationalCode" type="text" dir="ltr" disabled placeholder="—" />
          </div>
          <div class="field">
            <label for="pf-email">ایمیل <span class="required">*</span></label>
            <input id="pf-email" v-model="profileForm.email" type="email" dir="ltr" placeholder="example@mail.com" />
          </div>
          <div class="field">
            <label for="pf-province">استان</label>
            <input id="pf-province" v-model="profileForm.province" type="text" disabled placeholder="—" />
          </div>
          <div class="field">
            <label for="pf-city">شهر</label>
            <input id="pf-city" v-model="profileForm.city" type="text" disabled placeholder="—" />
          </div>
          <p v-if="profileMessage" class="form-error" role="alert">{{ profileMessage }}</p>
          <button type="submit" class="primary-btn">ذخیره تغییرات</button>
        </form>
        <p class="demo-note">فقط ایمیل قابل ویرایش است؛ بقیه اطلاعات از طریق تیکت پشتیبانی تغییر می‌کند.</p>
      </section>
    </div>
  </PanelLayout>
</template>

<script setup>
import { ref } from 'vue'
import PanelLayout from './PanelLayout.vue'
import { currentUser } from '../../data/auth.js'
import { link } from '../../router.js'
import { showToast } from '../../data/cart.js'

const props = defineProps({
  // 'profile' (default) or 'change-password' — one component, two routes.
  section: { type: String, default: 'profile' },
})

// ---- Prefill from currentUser ----
// The demo session object only carries { name, mobile } today, so the
// extra fields (nationalCode, email, province, city) stay empty until the
// auth data carries them — they render disabled with a «—» placeholder
// rather than invented values.
function splitName(full) {
  const parts = String(full || '').trim().split(/\s+/)
  return { first: parts[0] || '', last: parts.slice(1).join(' ') || '' }
}

const nameParts = splitName(currentUser.value ? currentUser.value.name : '')
const profileForm = ref({
  firstName: nameParts.first,
  lastName: nameParts.last,
  mobile: currentUser.value ? currentUser.value.mobile : '',
  nationalCode: currentUser.value ? currentUser.value.nationalCode || '' : '',
  email: currentUser.value ? currentUser.value.email || '' : '',
  province: currentUser.value ? currentUser.value.province || '' : '',
  city: currentUser.value ? currentUser.value.city || '' : '',
})

const profileMessage = ref('')

// ---- Email save ----
// The auth agent is adding updateEmail() to auth.js; use it when present,
// otherwise update the same localStorage keys auth.js itself uses
// (simpart-users + the simpart-user session) so nothing diverges.
function saveEmailLocally(email) {
  const mobile = currentUser.value ? currentUser.value.mobile : ''
  try {
    const raw = localStorage.getItem('simpart-users')
    const users = raw ? JSON.parse(raw) : []
    if (Array.isArray(users)) {
      const found = users.find((u) => u.mobile === mobile)
      if (found) found.email = email
      localStorage.setItem('simpart-users', JSON.stringify(users))
    }
  } catch {
    /* storage unavailable */
  }
  try {
    const session = { ...(currentUser.value || {}), email }
    localStorage.setItem('simpart-user', JSON.stringify(session))
  } catch {
    /* storage unavailable */
  }
  if (currentUser.value) currentUser.value = { ...currentUser.value, email }
}

async function submitProfile() {
  const email = String(profileForm.value.email || '').trim()
  if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    profileMessage.value = 'ایمیل معتبر نیست.'
    return
  }
  profileMessage.value = ''
  try {
    const auth = await import('../../data/auth.js')
    if (typeof auth.updateEmail === 'function') {
      const res = await auth.updateEmail(email)
      if (res && res.ok === false) {
        profileMessage.value = res.error || 'ذخیره ایمیل انجام نشد.'
        return
      }
    } else {
      saveEmailLocally(email)
    }
  } catch {
    saveEmailLocally(email)
  }
  showToast('ایمیل ذخیره شد')
}

// ---- Change password ----
const pwForm = ref({ current: '', next: '', repeat: '' })
const showCurrent = ref(false)
const showNext = ref(false)
const showRepeat = ref(false)
const pwMessage = ref('')

function storedPassword() {
  const mobile = currentUser.value ? currentUser.value.mobile : ''
  try {
    const raw = localStorage.getItem('simpart-users')
    const users = raw ? JSON.parse(raw) : []
    if (!Array.isArray(users)) return undefined
    const found = users.find((u) => u.mobile === mobile)
    return found ? found.password : undefined
  } catch {
    return undefined
  }
}

function savePasswordLocally(next) {
  const mobile = currentUser.value ? currentUser.value.mobile : ''
  try {
    const raw = localStorage.getItem('simpart-users')
    const users = raw ? JSON.parse(raw) : []
    if (Array.isArray(users)) {
      const found = users.find((u) => u.mobile === mobile)
      if (found) found.password = next
      localStorage.setItem('simpart-users', JSON.stringify(users))
    }
  } catch {
    /* storage unavailable */
  }
}

async function submitPassword() {
  if (!pwForm.value.current) {
    pwMessage.value = 'رمز فعلی را وارد کنید.'
    return
  }
  if (String(pwForm.value.next || '').length < 6) {
    pwMessage.value = 'رمز جدید باید حداقل ۶ کاراکتر باشد.'
    return
  }
  if (pwForm.value.next !== pwForm.value.repeat) {
    pwMessage.value = 'تکرار رمز جدید با رمز جدید مطابقت ندارد.'
    return
  }
  const saved = storedPassword()
  if (saved === undefined) {
    pwMessage.value = 'حساب کاربری یافت نشد؛ دوباره وارد شوید.'
    return
  }
  if (pwForm.value.current !== saved) {
    pwMessage.value = 'رمز فعلی اشتباه است.'
    return
  }
  pwMessage.value = ''
  try {
    const auth = await import('../../data/auth.js')
    if (typeof auth.changePassword === 'function') {
      const res = await auth.changePassword({
        current: pwForm.value.current,
        next: pwForm.value.next,
      })
      if (res && res.ok === false) {
        pwMessage.value = res.error || 'تغییر رمز عبور انجام نشد.'
        return
      }
    } else {
      savePasswordLocally(pwForm.value.next)
    }
  } catch {
    savePasswordLocally(pwForm.value.next)
  }
  pwForm.value = { current: '', next: '', repeat: '' }
  showToast('رمز عبور با موفقیت تغییر کرد')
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

.info-banner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  background: #dbeafe;
  border: 1px solid #93c5fd;
  border-radius: 12px;
  padding: 12px 16px;
  margin-bottom: 20px;
}

html[data-theme='dark'] .info-banner {
  background: #1e3a5f;
  border-color: #3b82f6;
}

.info-banner p {
  margin: 0;
  color: #1e40af;
  font-size: 14px;
  font-weight: 700;
  line-height: 1.8;
}

html[data-theme='dark'] .info-banner p {
  color: #bfdbfe;
}

.banner-btn {
  background: #0f4c5c;
  color: #fff;
  border-radius: 10px;
  padding: 8px 18px;
  font-size: 13px;
  font-weight: 700;
  text-decoration: none;
  white-space: nowrap;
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

.field input {
  width: 100%;
  box-sizing: border-box;
  background: var(--bg);
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 10px 12px;
  font-family: inherit;
  font-size: 14px;
}

.field input:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.field input:focus {
  outline: 2px solid #0f4c5c;
  outline-offset: 1px;
}

.password-wrap {
  position: relative;
}

.password-wrap input {
  padding-left: 42px;
}

.eye-btn {
  position: absolute;
  left: 6px;
  top: 50%;
  transform: translateY(-50%);
  background: transparent;
  border: none;
  font-size: 17px;
  line-height: 1;
  padding: 6px;
  cursor: pointer;
}

.form-error {
  margin: 0;
  color: #ef4444;
  font-size: 14px;
  line-height: 1.8;
}

.primary-btn {
  align-self: flex-start;
  background: #0f4c5c;
  color: #fff;
  font-weight: 700;
  font-size: 15px;
  border: none;
  border-radius: 12px;
  padding: 12px 24px;
  cursor: pointer;
}

.demo-note {
  margin: 16px 0 0;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.8;
}

@media (max-width: 560px) {
  .panel-card {
    padding: 16px 14px;
  }

  .primary-btn {
    width: 100%;
  }
}
</style>
