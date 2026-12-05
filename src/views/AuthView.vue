<template>
  <section class="section container">
    <div class="section-head">
      <h2>ورود / <span class="grad">ثبت‌نام</span></h2>
      <p>برای ثبت آگهی و پیگیری سفارش‌ها وارد شوید یا حساب بسازید</p>
    </div>

    <div v-if="currentUser" class="welcome-panel">
      <h3>خوش آمدید، {{ currentUser.name }}</h3>
      <p>شما با شماره <span dir="ltr">{{ currentUser.mobile }}</span> وارد شده‌اید.</p>
      <div class="welcome-actions">
        <button type="button" class="primary-btn" @click="go('/')">رفتن به صفحه اصلی</button>
        <button type="button" class="ghost-btn" @click="doLogout">خروج</button>
      </div>
      <p class="demo-note">نسخه نمایشی — حساب‌ها فقط در مرورگر شما ذخیره می‌شوند.</p>
    </div>

    <div v-else class="auth-box">
      <div class="tabs" role="tablist">
        <button
          type="button"
          class="tab"
          :class="{ active: tab === 'login' }"
          role="tab"
          @click="switchTab('login')"
        >
          ورود
        </button>
        <button
          type="button"
          class="tab"
          :class="{ active: tab === 'register' }"
          role="tab"
          @click="switchTab('register')"
        >
          ثبت‌نام
        </button>
      </div>

      <form v-if="tab === 'login'" class="auth-form" @submit.prevent="submitLogin" novalidate>
        <div class="field">
          <label for="login-mobile">موبایل</label>
          <input id="login-mobile" v-model="loginForm.mobile" type="tel" inputmode="numeric" dir="ltr" placeholder="09123456789" />
        </div>
        <div class="field">
          <label for="login-password">رمز عبور</label>
          <input id="login-password" v-model="loginForm.password" type="password" dir="ltr" placeholder="رمز عبور" />
        </div>
        <p v-if="message" class="error" role="alert">{{ message }}</p>
        <button type="submit" class="primary-btn">ورود</button>
      </form>

      <form v-else class="auth-form" @submit.prevent="submitRegister" novalidate>
        <div class="field">
          <label for="reg-name">نام و نام خانوادگی</label>
          <input id="reg-name" v-model="registerForm.name" type="text" placeholder="نام و نام خانوادگی" />
        </div>
        <div class="field">
          <label for="reg-mobile">موبایل</label>
          <input id="reg-mobile" v-model="registerForm.mobile" type="tel" inputmode="numeric" dir="ltr" placeholder="09123456789" />
        </div>
        <div class="field">
          <label for="reg-password">رمز عبور</label>
          <input id="reg-password" v-model="registerForm.password" type="password" dir="ltr" placeholder="حداقل ۶ کاراکتر" />
        </div>
        <div class="field">
          <label for="reg-password2">تکرار رمز عبور</label>
          <input id="reg-password2" v-model="registerForm.password2" type="password" dir="ltr" placeholder="تکرار رمز عبور" />
        </div>
        <p v-if="message" class="error" role="alert">{{ message }}</p>
        <button type="submit" class="primary-btn">ثبت‌نام</button>
      </form>

      <p class="demo-note">نسخه نمایشی — حساب‌ها فقط در مرورگر شما ذخیره می‌شوند.</p>
    </div>
  </section>
</template>

<script setup>
import { ref } from 'vue'
import { currentUser, login, logout, register } from '../data/auth.js'
import { go } from '../router.js'

const tab = ref('login')
const message = ref('')

const loginForm = ref({ mobile: '', password: '' })
const registerForm = ref({ name: '', mobile: '', password: '', password2: '' })

function switchTab(next) {
  tab.value = next
  message.value = ''
}

function submitLogin() {
  const res = login({ mobile: loginForm.value.mobile, password: loginForm.value.password })
  if (!res.ok) {
    message.value = res.error
    return
  }
  message.value = ''
  loginForm.value = { mobile: '', password: '' }
}

function submitRegister() {
  if (registerForm.value.password !== registerForm.value.password2) {
    message.value = 'تکرار رمز عبور با رمز عبور مطابقت ندارد.'
    return
  }
  const res = register({
    name: registerForm.value.name,
    mobile: registerForm.value.mobile,
    password: registerForm.value.password,
  })
  if (!res.ok) {
    message.value = res.error
    return
  }
  message.value = ''
  registerForm.value = { name: '', mobile: '', password: '', password2: '' }
}

function doLogout() {
  logout()
  message.value = ''
}
</script>

<style scoped>
.auth-box,
.welcome-panel {
  max-width: 460px;
  margin-inline: auto;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 24px;
}

.tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 6px;
  margin-bottom: 20px;
}

.tab {
  border: none;
  background: transparent;
  color: var(--muted);
  font-weight: 700;
  font-size: 15px;
  border-radius: 9px;
  padding: 10px 0;
}

.tab.active {
  background: var(--accent-grad);
  color: #fff;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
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

.field input:focus {
  outline: 2px solid var(--accent-a);
  outline-offset: 1px;
}

.error {
  margin: 0;
  color: #ef4444;
  font-size: 14px;
  line-height: 1.8;
}

.primary-btn {
  background: var(--accent-grad);
  color: #fff;
  font-weight: 700;
  font-size: 15px;
  border: none;
  border-radius: 12px;
  padding: 12px 24px;
}

.ghost-btn {
  background: transparent;
  color: var(--text);
  border: 1px solid var(--border);
  font-weight: 700;
  font-size: 15px;
  border-radius: 12px;
  padding: 12px 24px;
}

.demo-note {
  margin: 16px 0 0;
  color: var(--muted);
  font-size: 13px;
  text-align: center;
}

.welcome-panel {
  text-align: center;
}

.welcome-panel h3 {
  margin: 0 0 8px;
  font-size: 20px;
  color: var(--text);
}

.welcome-panel p {
  color: var(--muted);
  margin: 0 0 20px;
  font-size: 14px;
  line-height: 1.9;
}

.welcome-actions {
  display: flex;
  gap: 10px;
  justify-content: center;
  flex-wrap: wrap;
}

@media (max-width: 560px) {
  .auth-box,
  .welcome-panel {
    padding: 18px 16px;
  }
}
</style>
