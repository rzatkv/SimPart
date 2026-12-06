<template>
  <div class="admin-login-page">
    <div class="login-card">
      <div class="login-brand">
        <span class="brand-name">سیم‌پارت</span>
        <span class="brand-sub">پنل مدیریت</span>
      </div>

      <div v-if="currentAdmin" class="already">
        <h1>خوش آمدید، {{ currentAdmin.name }}</h1>
        <p>شما با نقش «{{ roleLabel(currentAdmin.role) }}» وارد شده‌اید.</p>
        <button type="button" class="primary-btn" @click="go('/admin')">ورود به پنل مدیریت</button>
        <button type="button" class="ghost-btn" @click="doLogout">خروج از حساب</button>
      </div>

      <form v-else @submit.prevent="onSubmit" novalidate>
        <h1>ورود مدیر</h1>
        <p class="login-hint">برای ورود به پنل مدیریت، ایمیل و رمز عبور مدیر را وارد کنید.</p>

        <div class="field">
          <label for="admin-email">ایمیل</label>
          <input
            id="admin-email"
            v-model="form.email"
            type="email"
            dir="ltr"
            autocomplete="username"
            placeholder="admin@simpart.local"
          />
        </div>

        <div class="field">
          <label for="admin-password">رمز عبور</label>
          <input
            id="admin-password"
            v-model="form.password"
            type="password"
            dir="ltr"
            autocomplete="current-password"
            placeholder="••••••••"
          />
        </div>

        <div class="field">
          <label for="admin-captcha">کد امنیتی <span class="demo-tag">نمایشی</span></label>
          <div class="captcha-row">
            <div class="captcha-box" aria-hidden="true">
              <span v-for="(digit, i) in captcha.digits" :key="i" class="captcha-digit" :style="{ transform: `rotate(${captcha.angles[i]}deg)` }">{{ digit }}</span>
            </div>
            <button type="button" class="captcha-refresh" title="تازه‌سازی کد امنیتی" @click="refreshCaptcha">↻</button>
          </div>
          <p class="captcha-note">کد امنیتی نمایشی است — همین کد نمایش‌داده‌شده را وارد کنید.</p>
          <input
            id="admin-captcha"
            v-model="form.captcha"
            type="text"
            inputmode="numeric"
            dir="ltr"
            placeholder="کد ۵ رقمی"
            maxlength="5"
            autocomplete="off"
          />
        </div>

        <label class="remember">
          <input v-model="form.remember" type="checkbox" />
          مرا به خاطر بسپار
        </label>

        <p v-if="error" class="form-error" role="alert">{{ error }}</p>

        <button type="submit" class="primary-btn full">ورود به پنل مدیریت</button>

        <p class="demo-hint">حساب نمایشی مدیر: admin@simpart.local — رمز عبور: admin1234</p>
        <p class="back-site"><a :href="link('/')">→ بازگشت به سایت</a></p>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { currentAdmin, adminLogin, adminLogout, roleLabel } from '../../data/admin.js'
import { go, link } from '../../router.js'
import { toEnDigits } from '../../data/cart.js'

const form = ref({ email: '', password: '', captcha: '', remember: true })
const error = ref('')

// Demo captcha: random 5-digit code, shown as an image-like box.
const captcha = ref({ code: '', digits: [], angles: [] })
function refreshCaptcha() {
  const code = String(Math.floor(10000 + Math.random() * 90000))
  captcha.value = {
    code,
    digits: code.split(''),
    angles: code.split('').map(() => Math.floor(Math.random() * 21) - 10),
  }
}
refreshCaptcha()

async function onSubmit() {
  error.value = ''
  const entered = toEnDigits(String(form.value.captcha || '')).replace(/\D/g, '')
  if (entered.length !== 5) {
    error.value = 'کد امنیتی را کامل وارد کنید.'
    return
  }
  if (entered !== captcha.value.code) {
    error.value = 'کد امنیتی اشتباه است؛ دوباره تلاش کنید.'
    refreshCaptcha()
    return
  }
  const result = await adminLogin({ email: form.value.email, password: form.value.password, remember: form.value.remember })
  if (!result.ok) {
    error.value = result.error
    refreshCaptcha()
    return
  }
  go('/admin')
}

function doLogout() {
  adminLogout()
  go('/admin/login')
}
</script>

<style scoped>
.admin-login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px 16px;
  background: var(--bg);
}

.login-card {
  width: 100%;
  max-width: 440px;
  padding: 32px 28px 24px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 22px;
  box-shadow: 0 18px 48px rgba(0, 0, 0, 0.25);
  backdrop-filter: blur(14px);
}

.login-brand {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  margin-bottom: 20px;
}

.brand-name {
  font-size: 26px;
  font-weight: 800;
  background: var(--accent-grad);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

.brand-sub {
  font-size: 14px;
  font-weight: 700;
  color: var(--muted);
}

.login-card h1 {
  margin: 0 0 6px;
  font-size: 20px;
  color: var(--text);
  text-align: center;
}

.login-hint {
  margin: 0 0 20px;
  font-size: 14px;
  line-height: 1.9;
  color: var(--muted);
  text-align: center;
}

.field {
  margin-bottom: 16px;
}

.field label {
  display: block;
  margin-bottom: 6px;
  font-size: 14px;
  font-weight: 700;
  color: var(--text);
}

.field input {
  width: 100%;
  box-sizing: border-box;
  padding: 11px 14px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--bg);
  color: var(--text);
  font-family: inherit;
  font-size: 15px;
}

.field input:focus {
  outline: 2px solid var(--accent-a);
  outline-offset: 1px;
}

.demo-tag {
  font-size: 11px;
  font-weight: 700;
  color: var(--accent-a);
  border: 1px solid var(--accent-a);
  border-radius: 999px;
  padding: 1px 8px;
  vertical-align: middle;
}

.captcha-row {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 8px;
}

.captcha-box {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-height: 52px;
  padding: 8px 12px;
  background: var(--bg);
  border: 1px dashed var(--border);
  border-radius: 12px;
  user-select: none;
}

.captcha-digit {
  display: inline-block;
  font-size: 26px;
  font-weight: 800;
  color: var(--text);
  line-height: 1;
}

.captcha-refresh {
  flex: none;
  width: 44px;
  height: 44px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
  color: var(--text);
  font-size: 20px;
  cursor: pointer;
}

.captcha-note {
  margin: 0 0 8px;
  font-size: 12px;
  color: var(--muted);
  line-height: 1.8;
}

.remember {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 4px 0 16px;
  font-size: 14px;
  font-weight: 600;
  color: var(--text);
  cursor: pointer;
}

.remember input {
  width: 18px;
  height: 18px;
  accent-color: var(--accent-a);
}

.form-error {
  margin: 0 0 14px;
  padding: 10px 12px;
  background: rgba(220, 38, 38, 0.12);
  border: 1px solid rgba(220, 38, 38, 0.35);
  border-radius: 12px;
  color: #dc2626;
  font-size: 14px;
  line-height: 1.8;
}

.primary-btn {
  display: inline-block;
  background: var(--accent-grad);
  color: #fff;
  font-family: inherit;
  font-weight: 700;
  font-size: 15px;
  border: none;
  border-radius: 12px;
  padding: 12px 24px;
  cursor: pointer;
  text-decoration: none;
  text-align: center;
}

.primary-btn.full {
  width: 100%;
}

.ghost-btn {
  display: block;
  width: 100%;
  margin-top: 10px;
  background: transparent;
  color: var(--text);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 11px 24px;
  font-family: inherit;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.demo-hint {
  margin: 18px 0 0;
  font-size: 12px;
  line-height: 1.9;
  color: var(--muted);
  text-align: center;
}

.back-site {
  margin: 10px 0 0;
  text-align: center;
  font-size: 13px;
}

.back-site a {
  color: var(--text);
  font-weight: 700;
  text-decoration: none;
}

.back-site a:hover {
  text-decoration: underline;
}

.already {
  text-align: center;
}

.already h1 {
  margin-bottom: 8px;
}

.already p {
  margin: 0 0 20px;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.9;
}

@media (max-width: 480px) {
  .login-card {
    padding: 24px 18px 20px;
  }
}
</style>
