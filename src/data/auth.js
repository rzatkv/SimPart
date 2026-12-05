// Client-side demo auth for the SimPart user panel (no backend, no real
// security — demo only). Users live in localStorage (simpart-users); the
// signed-in user in simpart-user. Passwords are stored plainly ON PURPOSE
// for the static demo only — never do this with a real backend.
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

// Returns { ok: true, user } or { ok: false, error } — error is Persian.
export function register({ name, mobile, password }) {
  const cleanName = String(name || '').trim()
  const cleanMobile = toEnDigits(String(mobile || '')).replace(/[\s-]/g, '')
  if (!cleanName) return { ok: false, error: 'نام و نام خانوادگی را وارد کنید.' }
  if (!isValidMobile(cleanMobile)) return { ok: false, error: 'شماره موبایل معتبر نیست؛ با 09 شروع شود و ۱۱ رقم باشد.' }
  if (String(password || '').length < 6) return { ok: false, error: 'رمز عبور باید حداقل ۶ کاراکتر باشد.' }
  const users = loadUsers()
  if (users.some((u) => u.mobile === cleanMobile)) return { ok: false, error: 'با این شماره موبایل قبلاً ثبت‌نام شده است؛ وارد شوید.' }
  const user = { name: cleanName, mobile: cleanMobile, password: String(password) }
  users.push(user)
  saveUsers(users)
  const session = { name: user.name, mobile: user.mobile }
  persistSession(session)
  return { ok: true, user: session }
}

export function login({ mobile, password }) {
  const cleanMobile = toEnDigits(String(mobile || '')).replace(/[\s-]/g, '')
  if (!isValidMobile(cleanMobile)) return { ok: false, error: 'شماره موبایل معتبر نیست.' }
  const users = loadUsers()
  const found = users.find((u) => u.mobile === cleanMobile)
  if (!found) return { ok: false, error: 'با این شماره موبایل حسابی ثبت نشده است؛ اول ثبت‌نام کنید.' }
  if (found.password !== String(password || '')) return { ok: false, error: 'رمز عبور اشتباه است.' }
  const session = { name: found.name, mobile: found.mobile }
  persistSession(session)
  return { ok: true, user: session }
}

export function logout() {
  persistSession(null)
}
