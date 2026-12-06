// Client-side demo auth for the SimPart user panel (no backend, no real
// security — demo only). Users live in localStorage (simpart-users); the
// signed-in user in simpart-user. Passwords are stored plainly ON PURPOSE
// for the static demo only — never do this with a real backend.
//
// Account shapes (backward compatible):
//   legacy user: { name, mobile, password }
//   individual:  { accountType: 'individual', name, firstName, lastName,
//                  nationalCode?, email?, province, city, mobile, password }
//   legal:       { accountType: 'legal', name, managerFirstName,
//                  managerLastName, managerNationalCode, managerEmail?,
//                  companyName, registrationNo, nationalId, province, city,
//                  address, postalCode, landline, mobile, password }
// The session (simpart-user) is always { name, mobile }.
import { ref } from 'vue'
import { isValidMobile, toEnDigits } from './cart.js'
import { USE_API, apiFetch, getApiToken, setApiToken } from './api.js'

const USERS_KEY = 'simpart-users'
const SESSION_KEY = 'simpart-user'
// API-mode profile mirror (Step 5): the server stores the account; the
// panel still needs the full record (province/city, national code,
// account type) that the API's /me response does not return. Stored
// WITHOUT a password — never write a server password to localStorage.
const PROFILE_KEY = 'simpart-user-profile'

function loadUsers() {
  try {
    const raw = localStorage.getItem(USERS_KEY)
    const parsed = raw ? JSON.parse(raw) : []
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
}

function saveUsers(users) {
  try {
    localStorage.setItem(USERS_KEY, JSON.stringify(users))
  } catch {
    /* storage unavailable */
  }
}

function loadSession() {
  try {
    const raw = localStorage.getItem(SESSION_KEY)
    return raw ? JSON.parse(raw) : null
  } catch {
    return null
  }
}

export const currentUser = ref(loadSession())

function loadApiProfile() {
  try {
    const raw = localStorage.getItem(PROFILE_KEY)
    return raw ? JSON.parse(raw) : null
  } catch {
    return null
  }
}

function saveApiProfile(profile) {
  try {
    if (profile) localStorage.setItem(PROFILE_KEY, JSON.stringify(profile))
    else localStorage.removeItem(PROFILE_KEY)
  } catch {
    /* storage unavailable */
  }
}

// App boot (API mode): a saved token re-validates against /auth/me.
// A dead token signs the user out instead of leaving a stale session.
export async function restoreApiSession() {
  const token = getApiToken()
  if (!token) return
  const res = await apiFetch('/auth/me', { token })
  if (res.ok && res.data && res.data.user) {
    persistSession({ name: res.data.user.name, mobile: res.data.user.mobile })
  } else {
    setApiToken(null)
    persistSession(null)
  }
}

function persistSession(user) {
  currentUser.value = user
  try {
    if (user) localStorage.setItem(SESSION_KEY, JSON.stringify(user))
    else localStorage.removeItem(SESSION_KEY)
  } catch {
    /* storage unavailable */
  }
}

function cleanMobile(mobile) {
  return toEnDigits(String(mobile || '')).replace(/[\s-]/g, '')
}

function cleanDigits(value) {
  return toEnDigits(String(value || '')).replace(/\D/g, '')
}

export function isValidEmail(value) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(value || '').trim())
}

// Returns { ok: true, user } or { ok: false, error } — error is Persian.
// Async: in API mode the account is created on the server (POST
// /auth/register); the full form record is kept locally WITHOUT the
// password so the panel profile keeps working (the API's /me does not
// return province/city/national-code). Province/city are validated
// client-side but NOT sent to the API in Step 5 — the register endpoint
// takes province_id/city_id (numeric) and /checkout/meta returns names
// only, so there is nothing to resolve them against yet (Step 6).
export async function register({
  // legacy shape
  name,
  mobile,
  password,
  // new shape
  accountType = 'individual',
  firstName,
  lastName,
  nationalCode,
  email,
  province,
  city,
  // legal shape
  managerFirstName,
  managerLastName,
  managerNationalCode,
  managerEmail,
  companyName,
  registrationNo,
  nationalId,
  address,
  postalCode,
  landline,
}) {
  const cleanMobileValue = cleanMobile(mobile)
  const type = accountType === 'legal' ? 'legal' : 'individual'
  const cleanEmail = String(email || managerEmail || '').trim()

  if (!isValidMobile(cleanMobileValue)) return { ok: false, error: 'شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.' }
  if (String(password || '').length < 6) return { ok: false, error: 'رمز عبور باید حداقل ۶ کاراکتر باشد.' }

  let displayName = ''
  let user = null

  if (type === 'individual') {
    const cleanFirst = String(firstName || '').trim()
    const cleanLast = String(lastName || '').trim()
    // Legacy callers pass a single `name` instead of first/last name.
    const legacyName = String(name || '').trim()
    if (!cleanFirst && !cleanLast && legacyName) {
      displayName = legacyName
    } else {
      if (!cleanFirst) return { ok: false, error: 'نام را وارد کنید.' }
      if (!cleanLast) return { ok: false, error: 'نام خانوادگی را وارد کنید.' }
      displayName = `${cleanFirst} ${cleanLast}`
    }
    const cleanNational = cleanDigits(nationalCode)
    if (cleanNational && cleanNational.length !== 10) return { ok: false, error: 'کد ملی باید ۱۰ رقم باشد.' }
    if (cleanEmail && !isValidEmail(cleanEmail)) return { ok: false, error: 'ایمیل معتبر نیست.' }
    if (!String(province || '').trim()) return { ok: false, error: 'استان را انتخاب کنید.' }
    if (!String(city || '').trim()) return { ok: false, error: 'شهر را انتخاب کنید.' }
    user = {
      accountType: 'individual',
      name: displayName,
      firstName: cleanFirst || displayName,
      lastName: cleanLast || '',
      nationalCode: cleanNational,
      email: cleanEmail,
      province: String(province).trim(),
      city: String(city).trim(),
      mobile: cleanMobileValue,
      password: String(password),
    }
  } else {
    const cleanManagerFirst = String(managerFirstName || '').trim()
    const cleanManagerLast = String(managerLastName || '').trim()
    if (!cleanManagerFirst) return { ok: false, error: 'نام مدیر عامل را وارد کنید.' }
    if (!cleanManagerLast) return { ok: false, error: 'نام خانوادگی مدیر عامل را وارد کنید.' }
    const cleanManagerNational = cleanDigits(managerNationalCode)
    if (!cleanManagerNational) return { ok: false, error: 'کد ملی مدیر عامل را وارد کنید.' }
    if (cleanManagerNational.length !== 10) return { ok: false, error: 'کد ملی مدیر عامل باید ۱۰ رقم باشد.' }
    if (cleanEmail && !isValidEmail(cleanEmail)) return { ok: false, error: 'ایمیل معتبر نیست.' }
    const cleanCompany = String(companyName || '').trim()
    if (!cleanCompany) return { ok: false, error: 'نام شرکت را وارد کنید.' }
    if (!String(registrationNo || '').trim()) return { ok: false, error: 'شماره ثبت را وارد کنید.' }
    if (!String(nationalId || '').trim()) return { ok: false, error: 'شناسه ملی را وارد کنید.' }
    if (!String(province || '').trim()) return { ok: false, error: 'استان را انتخاب کنید.' }
    if (!String(city || '').trim()) return { ok: false, error: 'شهر را انتخاب کنید.' }
    if (!String(address || '').trim()) return { ok: false, error: 'آدرس را وارد کنید.' }
    const cleanPostal = cleanDigits(postalCode)
    if (cleanPostal.length !== 10) return { ok: false, error: 'کد پستی باید ۱۰ رقم باشد.' }
    if (!String(landline || '').trim()) return { ok: false, error: 'تلفن ثابت را وارد کنید.' }
    displayName = `${cleanManagerFirst} ${cleanManagerLast}`
    user = {
      accountType: 'legal',
      name: displayName,
      managerFirstName: cleanManagerFirst,
      managerLastName: cleanManagerLast,
      managerNationalCode: cleanManagerNational,
      managerEmail: cleanEmail,
      companyName: cleanCompany,
      registrationNo: String(registrationNo).trim(),
      nationalId: String(nationalId).trim(),
      province: String(province).trim(),
      city: String(city).trim(),
      address: String(address).trim(),
      postalCode: cleanPostal,
      landline: String(landline).trim(),
      mobile: cleanMobileValue,
      password: String(password),
    }
  }

  if (USE_API) {
    const payload = {
      name: type === 'individual' ? (user.firstName || user.name) : user.managerFirstName,
      family: type === 'individual' ? (user.lastName || '') : user.managerLastName,
      mobile: cleanMobileValue,
      password: String(password),
      password_confirmation: String(password),
      account_type: type,
      terms: true,
    }
    if (type === 'individual' && user.nationalCode) payload.national_code = user.nationalCode
    if (user.email) payload.email = user.email
    if (type === 'legal') {
      payload.company_name = user.companyName
      payload.company_national_id = user.nationalId
      payload.representative_name = user.managerFirstName
      payload.representative_family = user.managerLastName
      payload.representative_national_code = user.managerNationalCode
    }
    const res = await apiFetch('/auth/register', { method: 'POST', body: payload })
    if (!res.ok) return { ok: false, error: res.error }
    setApiToken(res.data.token)
    const session = { name: res.data.user.name, mobile: res.data.user.mobile }
    persistSession(session)
    const { password: _pw, ...profile } = user
    saveApiProfile(profile)
    return { ok: true, user: session }
  }

  const users = loadUsers()
  if (users.some((u) => u.mobile === cleanMobileValue)) return { ok: false, error: 'با این شماره قبلاً ثبت‌نام شده است؛ وارد شوید.' }
  users.push(user)
  saveUsers(users)
  const session = { name: user.name, mobile: user.mobile }
  persistSession(session)
  return { ok: true, user: session }
}

export async function login({ mobile, password }) {
  const cleanMobileValue = cleanMobile(mobile)
  if (!isValidMobile(cleanMobileValue)) return { ok: false, error: 'شماره موبایل معتبر نیست.' }
  if (USE_API) {
    const res = await apiFetch('/auth/login', { method: 'POST', body: { mobile: cleanMobileValue, password: String(password || '') } })
    if (!res.ok) return { ok: false, error: res.error }
    setApiToken(res.data.token)
    const session = { name: res.data.user.name, mobile: res.data.user.mobile }
    persistSession(session)
    const existing = loadApiProfile()
    if (!existing || existing.mobile !== session.mobile) {
      saveApiProfile({ name: session.name, mobile: session.mobile, accountType: 'individual' })
    }
    return { ok: true, user: session }
  }
  const users = loadUsers()
  const found = users.find((u) => u.mobile === cleanMobileValue)
  if (!found) return { ok: false, error: 'با این شماره موبایل حسابی ثبت نشده است؛ اول ثبت‌نام کنید.' }
  if (found.password !== String(password || '')) return { ok: false, error: 'رمز عبور اشتباه است.' }
  const session = { name: found.name, mobile: found.mobile }
  persistSession(session)
  return { ok: true, user: session }
}

export async function logout() {
  if (USE_API) {
    const token = getApiToken()
    if (token) {
      try {
        await apiFetch('/auth/logout', { method: 'POST', token })
      } catch {
        /* logout is local even if the revoke call fails */
      }
    }
    setApiToken(null)
  }
  persistSession(null)
}

// Change the signed-in user's password (used by the profile page).
// Returns { ok: true } or { ok: false, error } — error is Persian.
export async function changePassword({ current, next }) {
  if (!currentUser.value) return { ok: false, error: 'برای تغییر رمز عبور اول وارد شوید.' }
  if (String(next || '').length < 6) return { ok: false, error: 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد.' }
  if (USE_API) {
    const token = getApiToken()
    if (!token) return { ok: false, error: 'برای تغییر رمز عبور اول وارد شوید.' }
    const res = await apiFetch('/auth/password', {
      method: 'POST',
      token,
      body: { current_password: String(current || ''), password: String(next), password_confirmation: String(next) },
    })
    if (!res.ok) return { ok: false, error: res.error }
    return { ok: true }
  }
  const users = loadUsers()
  const found = users.find((u) => u.mobile === currentUser.value.mobile)
  if (!found) return { ok: false, error: 'حساب کاربری یافت نشد.' }
  if (found.password !== String(current || '')) return { ok: false, error: 'رمز عبور فعلی اشتباه است.' }
  found.password = String(next)
  saveUsers(users)
  return { ok: true }
}

// Demo-only password reset by mobile (no SMS, no backend): the forgot-password
// flow in AuthView uses this. Returns { ok: true } or { ok: false, error }.
// API mode: there is NO forgot-password endpoint in API v1 (spec) —
// the flow honestly reports that instead of pretending to reset the
// server password.
export async function resetPassword({ mobile, next }) {
  const cleanMobileValue = cleanMobile(mobile)
  if (!isValidMobile(cleanMobileValue)) return { ok: false, error: 'شماره موبایل معتبر نیست.' }
  if (String(next || '').length < 6) return { ok: false, error: 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد.' }
  if (USE_API) {
    return { ok: false, error: 'بازیابی رمز عبور در این نسخه فعال نیست؛ با پشتیبانی تماس بگیرید.' }
  }
  const users = loadUsers()
  const found = users.find((u) => u.mobile === cleanMobileValue)
  if (!found) return { ok: false, error: 'با این شماره موبایل حسابی ثبت نشده است؛ اول ثبت‌نام کنید.' }
  found.password = String(next)
  saveUsers(users)
  return { ok: true }
}

// Update the signed-in user's email (used by the profile page).
// Returns { ok: true, user } or { ok: false, error } — error is Persian.
export async function updateEmail(email) {
  if (!currentUser.value) return { ok: false, error: 'برای تغییر ایمیل اول وارد شوید.' }
  const cleanEmail = String(email || '').trim()
  if (!isValidEmail(cleanEmail)) return { ok: false, error: 'ایمیل معتبر نیست.' }
  if (USE_API) {
    const token = getApiToken()
    if (!token) return { ok: false, error: 'برای تغییر ایمیل اول وارد شوید.' }
    const res = await apiFetch('/auth/me', { method: 'PATCH', token, body: { email: cleanEmail } })
    if (!res.ok) return { ok: false, error: res.error }
    const profile = loadApiProfile()
    if (profile && profile.mobile === currentUser.value.mobile) {
      profile.email = cleanEmail
      if (profile.accountType === 'legal') profile.managerEmail = cleanEmail
      saveApiProfile(profile)
    }
    return { ok: true, user: { name: currentUser.value.name, mobile: currentUser.value.mobile } }
  }
  const users = loadUsers()
  const found = users.find((u) => u.mobile === currentUser.value.mobile)
  if (!found) return { ok: false, error: 'حساب کاربری یافت نشد.' }
  found.email = cleanEmail
  if (found.accountType === 'legal') found.managerEmail = cleanEmail
  saveUsers(users)
  return { ok: true, user: { name: found.name, mobile: found.mobile } }
}

// Full stored record for the signed-in user (profile page), or null.
// Falls back to the API profile mirror (no password) and then to the
// bare session, so the panel keeps working in API mode.
export function getStoredUser() {
  if (!currentUser.value) return null
  const users = loadUsers()
  const found = users.find((u) => u.mobile === currentUser.value.mobile)
  if (found) return found
  const profile = loadApiProfile()
  if (profile && profile.mobile === currentUser.value.mobile) return profile
  return { name: currentUser.value.name, mobile: currentUser.value.mobile }
}
