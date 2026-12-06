// Demo active sessions for the SimPart user panel (static demo — no backend).
// Mock sessions in localStorage; mirrors the real API semantics
// (GET /api/v1/auth/sessions, DELETE /api/v1/auth/sessions/{id},
// POST /api/v1/auth/sessions/terminate-others) and the shape in
// ~/workspace/simpart-backend/resources/js/data/sessions.js (same
// function names and return shapes).
// A login creates a session: if the stored list has no current session
// (e.g. after the current one was terminated), a fresh current session
// for this device is added on load.
import { logout } from './auth.js'

const SESSIONS_KEY = 'simpart-sessions'
const CURRENT_ID = 'sess-current'

function detectCurrentDevice() {
  const ua = typeof navigator !== 'undefined' ? navigator.userAgent || '' : ''
  if (/iPhone/i.test(ua)) return { device: 'گوشی آیفون', platform: 'iOS' }
  if (/iPad/i.test(ua)) return { device: 'تبلت آیپد', platform: 'iOS' }
  if (/Android/i.test(ua)) return { device: 'گوشی اندروید', platform: 'اندروید' }
  if (/Macintosh|Mac OS X/i.test(ua)) return { device: 'رایانه مک', platform: 'macOS' }
  if (/Windows/i.test(ua)) return { device: 'رایانه ویندوزی', platform: 'ویندوز' }
  if (/Linux/i.test(ua)) return { device: 'رایانه لینوکسی', platform: 'لینوکس' }
  return { device: 'این دستگاه', platform: 'مرورگر وب' }
}

function iso(minutesAgo) {
  return new Date(Date.now() - minutesAgo * 60000).toISOString()
}

function seed() {
  const current = detectCurrentDevice()
  return [
    {
      id: CURRENT_ID,
      device: current.device,
      platform: current.platform,
      ip_address: '85.133.210.44',
      location: 'تهران، ایران',
      logged_in_at: iso(60 * 26),
      last_active_at: iso(0),
      is_current: true,
    },
    {
      id: 'sess-iphone',
      device: 'گوشی آیفون ۱۳',
      platform: 'iOS',
      ip_address: '5.160.142.87',
      location: 'اصفهان، ایران',
      logged_in_at: iso(60 * 24 * 3),
      last_active_at: iso(60 * 5),
      is_current: false,
    },
    {
      id: 'sess-windows',
      device: 'رایانه ویندوزی',
      platform: 'ویندوز',
      ip_address: '185.51.200.19',
      location: null,
      logged_in_at: iso(60 * 24 * 6),
      last_active_at: iso(60 * 24 * 2),
      is_current: false,
    },
  ]
}

function load() {
  try {
    const raw = localStorage.getItem(SESSIONS_KEY)
    if (raw) {
      const parsed = JSON.parse(raw)
      if (Array.isArray(parsed)) return parsed
    }
  } catch {
    /* corrupted store — re-seed below */
  }
  const seeded = seed()
  save(seeded)
  return seeded
}

function save(list) {
  try {
    localStorage.setItem(SESSIONS_KEY, JSON.stringify(list))
  } catch {
    /* storage unavailable — sessions live for this session only */
  }
}

// A fresh login creates a current session for this device.
function ensureCurrent(list) {
  if (list.some((s) => s.id === CURRENT_ID)) return list
  const current = detectCurrentDevice()
  const fresh = {
    id: CURRENT_ID,
    device: current.device,
    platform: current.platform,
    ip_address: '85.133.210.44',
    location: 'تهران، ایران',
    logged_in_at: iso(0),
    last_active_at: iso(0),
    is_current: true,
  }
  const next = [fresh, ...list.map((s) => ({ ...s, is_current: false }))]
  save(next)
  return next
}

// Returns { ok: true, sessions } — current first, then most recent.
export async function listUserSessions() {
  return { ok: true, sessions: ensureCurrent(load()) }
}

// Returns { ok: true, terminatedCurrent } or { ok: false, error }.
// Terminating the current session clears the mock login (logout).
export async function terminateSession(id) {
  const list = load()
  const i = list.findIndex((s) => String(s.id) === String(id))
  if (i < 0) return { ok: false, error: 'نشست یافت نشد.' }
  const wasCurrent = list[i].id === CURRENT_ID
  list.splice(i, 1)
  save(list)
  if (wasCurrent) logout()
  return { ok: true, terminatedCurrent: wasCurrent }
}

// Returns { ok: true, terminated_count }.
export async function terminateOtherSessions() {
  const list = load()
  const others = list.filter((s) => s.id !== CURRENT_ID)
  save(list.filter((s) => s.id === CURRENT_ID))
  return { ok: true, terminated_count: others.length }
}
