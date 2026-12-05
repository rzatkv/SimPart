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

const USERS_KEY = 'simpart-users'
const SESSION_KEY = 'simpart-user'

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
export function register({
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

  const users = loadUsers()
  if (users.some((u) => u.mobile === cleanMobileValue)) return { ok: false, error: 'با این شماره قبلاً ثبت‌نام شده است؛ وارد شوید.' }
  users.push(user)
  saveUsers(users)
  const session = { name: user.name, mobile: user.mobile }
  persistSession(session)
  return { ok: true, user: session }
}

export function login({ mobile, password }) {
  const cleanMobileValue = cleanMobile(mobile)
  if (!isValidMobile(cleanMobileValue)) return { ok: false, error: 'شماره موبایل معتبر نیست.' }
  const users = loadUsers()
  const found = users.find((u) => u.mobile === cleanMobileValue)
  if (!found) return { ok: false, error: 'با این شماره موبایل حسابی ثبت نشده است؛ اول ثبت‌نام کنید.' }
  if (found.password !== String(password || '')) return { ok: false, error: 'رمز عبور اشتباه است.' }
  const session = { name: found.name, mobile: found.mobile }
  persistSession(session)
  return { ok: true, user: session }
}

export function logout() {
  persistSession(null)
}

// Change the signed-in user's password (used by the profile page).
// Returns { ok: true } or { ok: false, error } — error is Persian.
export function changePassword({ current, next }) {
  if (!currentUser.value) return { ok: false, error: 'برای تغییر رمز عبور اول وارد شوید.' }
  if (String(next || '').length < 6) return { ok: false, error: 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد.' }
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
export function resetPassword({ mobile, next }) {
  const cleanMobileValue = cleanMobile(mobile)
  if (!isValidMobile(cleanMobileValue)) return { ok: false, error: 'شماره موبایل معتبر نیست.' }
  if (String(next || '').length < 6) return { ok: false, error: 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد.' }
  const users = loadUsers()
  const found = users.find((u) => u.mobile === cleanMobileValue)
  if (!found) return { ok: false, error: 'با این شماره موبایل حسابی ثبت نشده است؛ اول ثبت‌نام کنید.' }
  found.password = String(next)
  saveUsers(users)
  return { ok: true }
}

// Update the signed-in user's email (used by the profile page).
// Returns { ok: true, user } or { ok: false, error } — error is Persian.
export function updateEmail(email) {
  if (!currentUser.value) return { ok: false, error: 'برای تغییر ایمیل اول وارد شوید.' }
  const cleanEmail = String(email || '').trim()
  if (!isValidEmail(cleanEmail)) return { ok: false, error: 'ایمیل معتبر نیست.' }
  const users = loadUsers()
  const found = users.find((u) => u.mobile === currentUser.value.mobile)
  if (!found) return { ok: false, error: 'حساب کاربری یافت نشد.' }
  found.email = cleanEmail
  if (found.accountType === 'legal') found.managerEmail = cleanEmail
  saveUsers(users)
  return { ok: true, user: { name: found.name, mobile: found.mobile } }
}

// Full stored record for the signed-in user (profile page), or null.
export function getStoredUser() {
  if (!currentUser.value) return null
  const users = loadUsers()
  return users.find((u) => u.mobile === currentUser.value.mobile) || null
}
