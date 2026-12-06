<template>
  <section class="section container">
    <div class="section-head">
      <h2>ورود / <span class="grad">ثبت‌نام</span></h2>
      <p>برای پیگیری سفارش‌ها و مدیریت حساب وارد شوید یا حساب بسازید</p>
    </div>

    <div v-if="currentUser" class="welcome-panel">
      <h3>خوش آمدید، {{ currentUser.name }}</h3>
      <p>شما با شماره <span dir="ltr">{{ currentUser.mobile }}</span> وارد شده‌اید.</p>
      <div class="welcome-actions">
        <button type="button" class="primary-btn" @click="go('/panel')">رفتن به پنل کاربری</button>
        <button type="button" class="ghost-btn" @click="go('/')">رفتن به صفحه اصلی</button>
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

      <!-- ============ LOGIN ============ -->
      <form v-if="tab === 'login' && !showForgot" class="auth-form" @submit.prevent="submitLogin" novalidate>
        <div class="field">
          <label for="login-mobile">موبایل <span class="req">(نام کاربری)</span> <span class="req-star">*</span></label>
          <input id="login-mobile" v-model="loginForm.mobile" type="tel" inputmode="numeric" dir="ltr" placeholder="09123456789" autocomplete="username" />
          <p v-if="loginErrors.mobile" class="field-error">{{ loginErrors.mobile }}</p>
        </div>
        <div class="field">
          <label for="login-password">رمز عبور <span class="req-star">*</span></label>
          <input id="login-password" v-model="loginForm.password" type="password" dir="ltr" placeholder="رمز عبور" autocomplete="current-password" />
          <p v-if="loginErrors.password" class="field-error">{{ loginErrors.password }}</p>
        </div>

        <div class="field">
          <label for="login-captcha">کد امنیتی <span class="req-star">*</span></label>
          <div class="captcha-row">
            <div class="captcha-box" aria-hidden="true">
              <span v-for="(digit, i) in captcha.digits" :key="i" class="captcha-digit" :style="{ transform: `rotate(${captcha.angles[i]}deg)` }">{{ digit }}</span>
            </div>
            <button type="button" class="captcha-refresh" title="تازه‌سازی کد امنیتی" @click="refreshCaptcha">↻</button>
          </div>
          <p class="captcha-note">کد امنیتی نمایشی است — همین کد نمایش‌داده‌شده را وارد کنید.</p>
          <input id="login-captcha" v-model="loginForm.captcha" type="text" inputmode="numeric" dir="ltr" placeholder="کد ۵ رقمی" maxlength="5" autocomplete="off" />
          <p v-if="loginErrors.captcha" class="field-error">{{ loginErrors.captcha }}</p>
        </div>

        <div class="form-row">
          <label class="check">
            <input v-model="loginForm.remember" type="checkbox" />
            <span>مرا به خاطر بسپار</span>
          </label>
          <button type="button" class="link-btn" @click="showForgot = true; message = ''">فراموشی رمز عبور</button>
        </div>

        <p v-if="message" class="error" role="alert">{{ message }}</p>
        <button type="submit" class="primary-btn">ورود</button>
      </form>

      <!-- ============ FORGOT PASSWORD (demo, client-side only) ============ -->
      <form v-if="tab === 'login' && showForgot" class="auth-form" @submit.prevent="submitForgot" novalidate>
        <p class="form-hint">شماره موبایل حساب خود را وارد کنید و رمز عبور جدید تعیین کنید. (نسخه نمایشی — بدون پیامک)</p>
        <div class="field">
          <label for="forgot-mobile">موبایل <span class="req-star">*</span></label>
          <input id="forgot-mobile" v-model="forgotForm.mobile" type="tel" inputmode="numeric" dir="ltr" placeholder="09123456789" />
          <p v-if="forgotErrors.mobile" class="field-error">{{ forgotErrors.mobile }}</p>
        </div>
        <div class="field">
          <label for="forgot-password">رمز عبور جدید <span class="req-star">*</span></label>
          <input id="forgot-password" v-model="forgotForm.password" type="password" dir="ltr" placeholder="حداقل ۶ کاراکتر" autocomplete="new-password" />
          <p v-if="forgotErrors.password" class="field-error">{{ forgotErrors.password }}</p>
        </div>
        <div class="field">
          <label for="forgot-password2">تکرار رمز عبور جدید <span class="req-star">*</span></label>
          <input id="forgot-password2" v-model="forgotForm.password2" type="password" dir="ltr" placeholder="تکرار رمز عبور جدید" autocomplete="new-password" />
          <p v-if="forgotErrors.password2" class="field-error">{{ forgotErrors.password2 }}</p>
        </div>
        <p v-if="message" :class="forgotSuccess ? 'success' : 'error'" role="alert">{{ message }}</p>
        <button type="submit" class="primary-btn">تغییر رمز عبور</button>
        <button type="button" class="ghost-btn" @click="showForgot = false; message = ''">بازگشت به ورود</button>
      </form>

      <!-- ============ REGISTER ============ -->
      <form v-else-if="tab === 'register'" class="auth-form" @submit.prevent="submitRegister" novalidate>
        <div class="subtabs" role="tablist" aria-label="نوع حساب">
          <button
            type="button"
            class="subtab"
            :class="{ active: accountType === 'individual' }"
            role="tab"
            @click="switchAccountType('individual')"
          >
            حقیقی
          </button>
          <button
            type="button"
            class="subtab"
            :class="{ active: accountType === 'legal' }"
            role="tab"
            @click="switchAccountType('legal')"
          >
            حقوقی
          </button>
        </div>

        <!-- ---- حقیقی ---- -->
        <template v-if="accountType === 'individual'">
          <div class="field">
            <label for="reg-mobile">موبایل <span class="req-star">*</span></label>
            <input id="reg-mobile" v-model="registerForm.mobile" type="tel" inputmode="numeric" dir="ltr" placeholder="09123456789" autocomplete="username" />
            <p v-if="registerErrors.mobile" class="field-error">{{ registerErrors.mobile }}</p>
          </div>
          <div class="field-row">
            <div class="field">
              <label for="reg-first">نام <span class="req-star">*</span></label>
              <input id="reg-first" v-model="registerForm.firstName" type="text" placeholder="نام" />
              <p v-if="registerErrors.firstName" class="field-error">{{ registerErrors.firstName }}</p>
            </div>
            <div class="field">
              <label for="reg-last">نام خانوادگی <span class="req-star">*</span></label>
              <input id="reg-last" v-model="registerForm.lastName" type="text" placeholder="نام خانوادگی" />
              <p v-if="registerErrors.lastName" class="field-error">{{ registerErrors.lastName }}</p>
            </div>
          </div>
          <div class="field-row">
            <div class="field">
              <label for="reg-national">کد ملی</label>
              <input id="reg-national" v-model="registerForm.nationalCode" type="text" inputmode="numeric" dir="ltr" placeholder="۱۰ رقم (اختیاری)" maxlength="10" />
              <p v-if="registerErrors.nationalCode" class="field-error">{{ registerErrors.nationalCode }}</p>
            </div>
            <div class="field">
              <label for="reg-email">ایمیل</label>
              <input id="reg-email" v-model="registerForm.email" type="email" dir="ltr" placeholder="اختیاری" />
              <p v-if="registerErrors.email" class="field-error">{{ registerErrors.email }}</p>
            </div>
          </div>
          <div class="field-row">
            <div class="field">
              <label for="reg-province">استان <span class="req-star">*</span></label>
              <select id="reg-province" v-model="registerForm.province" @change="onProvinceChange">
                <option value="">استان را انتخاب کنید</option>
                <option v-for="p in PROVINCES" :key="p.name" :value="p.name">{{ p.name }}</option>
              </select>
              <p v-if="registerErrors.province" class="field-error">{{ registerErrors.province }}</p>
            </div>
            <div class="field">
              <label for="reg-city">شهر <span class="req-star">*</span></label>
              <select id="reg-city" v-model="registerForm.city" :disabled="!registerForm.province">
                <option value="">{{ registerForm.province ? 'شهر را انتخاب کنید' : 'اول استان را انتخاب کنید' }}</option>
                <option v-for="c in citiesForProvince" :key="c" :value="c">{{ c }}</option>
              </select>
              <p v-if="registerErrors.city" class="field-error">{{ registerErrors.city }}</p>
            </div>
          </div>
        </template>

        <!-- ---- حقوقی ---- -->
        <template v-else>
          <fieldset class="group">
            <legend>اطلاعات نماینده قانونی</legend>
            <div class="field">
              <label for="reg-legal-mobile">موبایل <span class="req-star">*</span></label>
              <input id="reg-legal-mobile" v-model="registerForm.mobile" type="tel" inputmode="numeric" dir="ltr" placeholder="09123456789" autocomplete="username" />
              <p v-if="registerErrors.mobile" class="field-error">{{ registerErrors.mobile }}</p>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="reg-mgr-first">نام مدیر عامل <span class="req-star">*</span></label>
                <input id="reg-mgr-first" v-model="registerForm.managerFirstName" type="text" placeholder="نام مدیر عامل" />
                <p v-if="registerErrors.managerFirstName" class="field-error">{{ registerErrors.managerFirstName }}</p>
              </div>
              <div class="field">
                <label for="reg-mgr-last">نام خانوادگی مدیر عامل <span class="req-star">*</span></label>
                <input id="reg-mgr-last" v-model="registerForm.managerLastName" type="text" placeholder="نام خانوادگی مدیر عامل" />
                <p v-if="registerErrors.managerLastName" class="field-error">{{ registerErrors.managerLastName }}</p>
              </div>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="reg-mgr-national">کد ملی مدیر عامل <span class="req-star">*</span></label>
                <input id="reg-mgr-national" v-model="registerForm.managerNationalCode" type="text" inputmode="numeric" dir="ltr" placeholder="۱۰ رقم" maxlength="10" />
                <p v-if="registerErrors.managerNationalCode" class="field-error">{{ registerErrors.managerNationalCode }}</p>
              </div>
              <div class="field">
                <label for="reg-mgr-email">ایمیل</label>
                <input id="reg-mgr-email" v-model="registerForm.managerEmail" type="email" dir="ltr" placeholder="اختیاری" />
                <p v-if="registerErrors.email" class="field-error">{{ registerErrors.email }}</p>
              </div>
            </div>
          </fieldset>

          <fieldset class="group">
            <legend>اطلاعات شرکت</legend>
            <div class="field">
              <label for="reg-company">نام شرکت <span class="req-star">*</span></label>
              <input id="reg-company" v-model="registerForm.companyName" type="text" placeholder="نام شرکت" />
              <p v-if="registerErrors.companyName" class="field-error">{{ registerErrors.companyName }}</p>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="reg-regno">شماره ثبت <span class="req-star">*</span></label>
                <input id="reg-regno" v-model="registerForm.registrationNo" type="text" inputmode="numeric" dir="ltr" placeholder="شماره ثبت" />
                <p v-if="registerErrors.registrationNo" class="field-error">{{ registerErrors.registrationNo }}</p>
              </div>
              <div class="field">
                <label for="reg-natid">شناسه ملی <span class="req-star">*</span></label>
                <input id="reg-natid" v-model="registerForm.nationalId" type="text" inputmode="numeric" dir="ltr" placeholder="شناسه ملی" />
                <p v-if="registerErrors.nationalId" class="field-error">{{ registerErrors.nationalId }}</p>
              </div>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="reg-legal-province">استان <span class="req-star">*</span></label>
                <select id="reg-legal-province" v-model="registerForm.province" @change="onProvinceChange">
                  <option value="">استان را انتخاب کنید</option>
                  <option v-for="p in PROVINCES" :key="p.name" :value="p.name">{{ p.name }}</option>
                </select>
                <p v-if="registerErrors.province" class="field-error">{{ registerErrors.province }}</p>
              </div>
              <div class="field">
                <label for="reg-legal-city">شهر <span class="req-star">*</span></label>
                <select id="reg-legal-city" v-model="registerForm.city" :disabled="!registerForm.province">
                  <option value="">{{ registerForm.province ? 'شهر را انتخاب کنید' : 'اول استان را انتخاب کنید' }}</option>
                  <option v-for="c in citiesForProvince" :key="c" :value="c">{{ c }}</option>
                </select>
                <p v-if="registerErrors.city" class="field-error">{{ registerErrors.city }}</p>
              </div>
            </div>
            <div class="field">
              <label for="reg-address">آدرس <span class="req-star">*</span></label>
              <textarea id="reg-address" v-model="registerForm.address" rows="2" placeholder="آدرس شرکت"></textarea>
              <p v-if="registerErrors.address" class="field-error">{{ registerErrors.address }}</p>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="reg-postal">کد پستی <span class="req-star">*</span></label>
                <input id="reg-postal" v-model="registerForm.postalCode" type="text" inputmode="numeric" dir="ltr" placeholder="۱۰ رقم" maxlength="10" />
                <p v-if="registerErrors.postalCode" class="field-error">{{ registerErrors.postalCode }}</p>
              </div>
              <div class="field">
                <label for="reg-landline">تلفن ثابت <span class="req-star">*</span></label>
                <input id="reg-landline" v-model="registerForm.landline" type="tel" inputmode="numeric" dir="ltr" placeholder="02112345678" />
                <p v-if="registerErrors.landline" class="field-error">{{ registerErrors.landline }}</p>
              </div>
            </div>
          </fieldset>
        </template>

        <div class="field-row">
          <div class="field">
            <label for="reg-password">رمز عبور <span class="req-star">*</span></label>
            <input id="reg-password" v-model="registerForm.password" type="password" dir="ltr" placeholder="حداقل ۶ کاراکتر" autocomplete="new-password" />
            <p v-if="registerErrors.password" class="field-error">{{ registerErrors.password }}</p>
          </div>
          <div class="field">
            <label for="reg-password2">تکرار رمز عبور <span class="req-star">*</span></label>
            <input id="reg-password2" v-model="registerForm.password2" type="password" dir="ltr" placeholder="تکرار رمز عبور" autocomplete="new-password" />
            <p v-if="registerErrors.password2" class="field-error">{{ registerErrors.password2 }}</p>
          </div>
        </div>

        <div class="field">
          <label for="reg-captcha">کد امنیتی <span class="req-star">*</span></label>
          <div class="captcha-row">
            <div class="captcha-box" aria-hidden="true">
              <span v-for="(digit, i) in captcha.digits" :key="i" class="captcha-digit" :style="{ transform: `rotate(${captcha.angles[i]}deg)` }">{{ digit }}</span>
            </div>
            <button type="button" class="captcha-refresh" title="تازه‌سازی کد امنیتی" @click="refreshCaptcha">↻</button>
          </div>
          <p class="captcha-note">کد امنیتی نمایشی است — همین کد نمایش‌داده‌شده را وارد کنید.</p>
          <input id="reg-captcha" v-model="registerForm.captcha" type="text" inputmode="numeric" dir="ltr" placeholder="کد ۵ رقمی" maxlength="5" autocomplete="off" />
          <p v-if="registerErrors.captcha" class="field-error">{{ registerErrors.captcha }}</p>
        </div>

        <label class="check terms">
          <input v-model="registerForm.terms" type="checkbox" />
          <span>تمامی قوانین و مقررات رند را میپذیرم. <span class="req-star">*</span></span>
        </label>
        <p v-if="registerErrors.terms" class="field-error">{{ registerErrors.terms }}</p>

        <p v-if="message" class="error" role="alert">{{ message }}</p>
        <button type="submit" class="primary-btn">ثبت‌نام</button>
      </form>

      <p class="demo-note">نسخه نمایشی — حساب‌ها فقط در مرورگر شما ذخیره می‌شوند.</p>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'
import { currentUser, isValidEmail, login, logout, register, resetPassword } from '../data/auth.js'
import { isValidMobile, toEnDigits } from '../data/cart.js'
import { PROVINCES } from '../data/store.js'
import { go } from '../router.js'

const tab = ref('login')
const accountType = ref('individual')
const message = ref('')
const showForgot = ref(false)
const forgotSuccess = ref(false)

const loginForm = ref({ mobile: '', password: '', captcha: '', remember: false })
const forgotForm = ref({ mobile: '', password: '', password2: '' })
const registerForm = ref({
  mobile: '',
  firstName: '',
  lastName: '',
  nationalCode: '',
  email: '',
  province: '',
  city: '',
  managerFirstName: '',
  managerLastName: '',
  managerNationalCode: '',
  managerEmail: '',
  companyName: '',
  registrationNo: '',
  nationalId: '',
  address: '',
  postalCode: '',
  landline: '',
  password: '',
  password2: '',
  captcha: '',
  terms: false,
})

const loginErrors = ref({})
const forgotErrors = ref({})
const registerErrors = ref({})

// ---- demo captcha: random 5-digit code, shown as an image-like box ----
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

const citiesForProvince = computed(() => {
  const found = PROVINCES.find((p) => p.name === registerForm.value.province)
  return found ? found.cities : []
})

function onProvinceChange() {
  registerForm.value.city = ''
}

function switchTab(next) {
  tab.value = next
  message.value = ''
  showForgot.value = false
  forgotSuccess.value = false
  refreshCaptcha()
}

function switchAccountType(next) {
  accountType.value = next
  message.value = ''
  registerErrors.value = {}
}

function digitsOf(value) {
  return toEnDigits(String(value || '')).replace(/\D/g, '')
}

function checkCaptcha(input) {
  return digitsOf(input) === captcha.value.code
}

async function submitLogin() {
  loginErrors.value = {}
  message.value = ''
  const mobile = toEnDigits(loginForm.value.mobile).replace(/[\s-]/g, '')
  if (!isValidMobile(mobile)) loginErrors.value.mobile = 'شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.'
  if (!loginForm.value.password) loginErrors.value.password = 'رمز عبور را وارد کنید.'
  if (!checkCaptcha(loginForm.value.captcha)) loginErrors.value.captcha = 'کد امنیتی اشتباه است.'
  if (Object.keys(loginErrors.value).length) return
  const res = await login({ mobile, password: loginForm.value.password })
  if (!res.ok) {
    message.value = res.error
    refreshCaptcha()
    loginForm.value.captcha = ''
    return
  }
  loginForm.value = { mobile: '', password: '', captcha: '', remember: false }
  go('/panel')
}

async function submitForgot() {
  forgotErrors.value = {}
  message.value = ''
  forgotSuccess.value = false
  const mobile = toEnDigits(forgotForm.value.mobile).replace(/[\s-]/g, '')
  if (!isValidMobile(mobile)) forgotErrors.value.mobile = 'شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.'
  if (String(forgotForm.value.password || '').length < 6) forgotErrors.value.password = 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد.'
  if (forgotForm.value.password !== forgotForm.value.password2) forgotErrors.value.password2 = 'تکرار رمز عبور با رمز عبور مطابقت ندارد.'
  if (Object.keys(forgotErrors.value).length) return
  const res = await resetPassword({ mobile, next: forgotForm.value.password })
  if (!res.ok) {
    message.value = res.error
    return
  }
  forgotForm.value = { mobile: '', password: '', password2: '' }
  forgotSuccess.value = true
  message.value = 'رمز عبور با موفقیت تغییر کرد؛ حالا وارد شوید.'
  setTimeout(() => {
    showForgot.value = false
    forgotSuccess.value = false
    message.value = ''
  }, 2500)
}

async function submitRegister() {
  registerErrors.value = {}
  message.value = ''
  const f = registerForm.value
  const mobile = toEnDigits(f.mobile).replace(/[\s-]/g, '')
  if (!isValidMobile(mobile)) registerErrors.value.mobile = 'شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.'

  if (accountType.value === 'individual') {
    if (!String(f.firstName || '').trim()) registerErrors.value.firstName = 'نام را وارد کنید.'
    if (!String(f.lastName || '').trim()) registerErrors.value.lastName = 'نام خانوادگی را وارد کنید.'
    const national = digitsOf(f.nationalCode)
    if (national && national.length !== 10) registerErrors.value.nationalCode = 'کد ملی باید ۱۰ رقم باشد.'
    if (String(f.email || '').trim() && !isValidEmail(f.email)) registerErrors.value.email = 'ایمیل معتبر نیست.'
  } else {
    if (!String(f.managerFirstName || '').trim()) registerErrors.value.managerFirstName = 'نام مدیر عامل را وارد کنید.'
    if (!String(f.managerLastName || '').trim()) registerErrors.value.managerLastName = 'نام خانوادگی مدیر عامل را وارد کنید.'
    const mgrNational = digitsOf(f.managerNationalCode)
    if (!mgrNational) registerErrors.value.managerNationalCode = 'کد ملی مدیر عامل را وارد کنید.'
    else if (mgrNational.length !== 10) registerErrors.value.managerNationalCode = 'کد ملی مدیر عامل باید ۱۰ رقم باشد.'
    if (String(f.managerEmail || '').trim() && !isValidEmail(f.managerEmail)) registerErrors.value.email = 'ایمیل معتبر نیست.'
    if (!String(f.companyName || '').trim()) registerErrors.value.companyName = 'نام شرکت را وارد کنید.'
    if (!String(f.registrationNo || '').trim()) registerErrors.value.registrationNo = 'شماره ثبت را وارد کنید.'
    if (!String(f.nationalId || '').trim()) registerErrors.value.nationalId = 'شناسه ملی را وارد کنید.'
    if (!String(f.address || '').trim()) registerErrors.value.address = 'آدرس را وارد کنید.'
    const postal = digitsOf(f.postalCode)
    if (postal.length !== 10) registerErrors.value.postalCode = 'کد پستی باید ۱۰ رقم باشد.'
    if (!String(f.landline || '').trim()) registerErrors.value.landline = 'تلفن ثابت را وارد کنید.'
  }

  if (!String(f.province || '').trim()) registerErrors.value.province = 'استان را انتخاب کنید.'
  if (!String(f.city || '').trim()) registerErrors.value.city = 'شهر را انتخاب کنید.'
  if (String(f.password || '').length < 6) registerErrors.value.password = 'رمز عبور باید حداقل ۶ کاراکتر باشد.'
  if (f.password !== f.password2) registerErrors.value.password2 = 'تکرار رمز عبور با رمز عبور مطابقت ندارد.'
  if (!checkCaptcha(f.captcha)) registerErrors.value.captcha = 'کد امنیتی اشتباه است.'
  if (!f.terms) registerErrors.value.terms = 'برای ثبت‌نام باید قوانین و مقررات را بپذیرید.'
  if (Object.keys(registerErrors.value).length) return

  const res = await register({
    accountType: accountType.value,
    mobile,
    password: f.password,
    firstName: f.firstName,
    lastName: f.lastName,
    nationalCode: f.nationalCode,
    email: f.email,
    province: f.province,
    city: f.city,
    managerFirstName: f.managerFirstName,
    managerLastName: f.managerLastName,
    managerNationalCode: f.managerNationalCode,
    managerEmail: f.managerEmail,
    companyName: f.companyName,
    registrationNo: f.registrationNo,
    nationalId: f.nationalId,
    address: f.address,
    postalCode: f.postalCode,
    landline: f.landline,
  })
  if (!res.ok) {
    message.value = res.error
    refreshCaptcha()
    registerForm.value.captcha = ''
    return
  }
  go('/panel')
}

function doLogout() {
  logout()
  message.value = ''
}
</script>

<style scoped>
.auth-box,
.welcome-panel {
  max-width: 520px;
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
  cursor: pointer;
  font-family: inherit;
}

.tab.active {
  background: var(--accent-grad);
  color: #fff;
}

.subtabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 5px;
}

.subtab {
  border: none;
  background: transparent;
  color: var(--muted);
  font-weight: 700;
  font-size: 14px;
  border-radius: 8px;
  padding: 8px 0;
  cursor: pointer;
  font-family: inherit;
}

.subtab.active {
  background: var(--surface);
  color: var(--text);
  box-shadow: 0 1px 4px rgb(0 0 0 / 0.15);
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
  min-width: 0;
}

.field-row {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 12px;
}

.field label {
  font-size: 14px;
  font-weight: 700;
  color: var(--text);
}

.req {
  font-weight: 400;
  color: var(--muted);
  font-size: 12px;
}

.req-star {
  color: #ef4444;
}

.field input,
.field select,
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
}

.field select:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.field textarea {
  resize: vertical;
  min-height: 64px;
  line-height: 1.8;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
  outline: 2px solid var(--accent-a);
  outline-offset: 1px;
}

.field-error {
  margin: 0;
  color: #ef4444;
  font-size: 13px;
  line-height: 1.7;
}

.error {
  margin: 0;
  color: #ef4444;
  font-size: 14px;
  line-height: 1.8;
}

.success {
  margin: 0;
  color: #16a34a;
  font-size: 14px;
  line-height: 1.8;
}

.form-hint {
  margin: 0;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.9;
}

.form-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}

.check {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  color: var(--text);
  cursor: pointer;
}

.check input {
  accent-color: var(--accent-a);
  width: 16px;
  height: 16px;
}

.terms {
  font-size: 13px;
  line-height: 1.8;
}

.link-btn {
  background: none;
  border: none;
  color: var(--accent-a);
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  font-family: inherit;
  padding: 0;
}

.captcha-row {
  display: flex;
  gap: 10px;
  align-items: stretch;
}

.captcha-box {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-height: 48px;
  border: 1px solid var(--border);
  border-radius: 10px;
  background:
    repeating-linear-gradient(115deg, transparent 0 14px, rgb(128 128 128 / 0.08) 14px 15px),
    var(--bg);
  user-select: none;
}

.captcha-digit {
  display: inline-block;
  font-size: 24px;
  font-weight: 800;
  color: var(--text);
  font-family: inherit;
}

.captcha-refresh {
  border: 1px solid var(--border);
  background: var(--bg);
  color: var(--text);
  border-radius: 10px;
  font-size: 22px;
  line-height: 1;
  padding: 0 14px;
  cursor: pointer;
}

.captcha-note {
  margin: 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.7;
}

.group {
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 16px 14px 14px;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.group legend {
  font-weight: 700;
  font-size: 14px;
  color: var(--text);
  padding: 0 8px;
}

.primary-btn {
  background: var(--accent-grad);
  color: #fff;
  font-weight: 700;
  font-size: 15px;
  border: none;
  border-radius: 12px;
  padding: 12px 24px;
  cursor: pointer;
  font-family: inherit;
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
  font-family: inherit;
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

  .field-row {
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }
}
</style>
