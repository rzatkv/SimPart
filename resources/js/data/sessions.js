// Buyer active sessions (API-backed) — GET/DELETE /api/v1/auth/sessions
// and POST /api/v1/auth/sessions/terminate-others. Mirrors
// src/data/sessions.js in the static tree (same function names and
// return shapes).
//
// 401 handling: a 401 UNAUTHENTICATED means the token was terminated
// (from another device, or this session was ended) — the token is
// cleared locally and the user is sent to the login page. This is the
// only place in the buyer data layer that redirects on 401: other
// callers (orders, cart) degrade to local data instead.
import { USE_API, apiFetch, getApiToken, setApiToken } from './api.js'
import { currentUser } from './auth.js'
import { go } from '../router.js'

// Last list returned by listUserSessions — used to tell whether a
// terminated id is the current session without an extra round trip.
// The view always loads the list on mount, so this is populated before
// any terminate call.
let _cached = []

function clearLocalSession() {
  setApiToken(null)
  currentUser.value = null
  try {
    localStorage.removeItem('simpart-user')
  } catch {
    /* storage unavailable */
  }
  try {
    localStorage.removeItem('simpart-user-profile')
  } catch {
    /* storage unavailable */
  }
}

// 401 UNAUTHENTICATED: token terminated → clear + go to login.
function handleUnauthorized() {
  clearLocalSession()
  go('/login')
  return { ok: false, error: 'نشست شما پایان یافته است؛ دوباره وارد شوید.', unauthorized: true }
}

function isUnauthorized(res) {
  return res && (res.status === 401 || res.code === 'UNAUTHENTICATED')
}

function notAvailable() {
  return { ok: false, error: 'در حالت نمایشی، نشست‌های فعال فقط با اتصال به سرور نمایش داده می‌شوند.' }
}

// Returns { ok: true, sessions } — current first, then most recent —
// or { ok: false, error, unauthorized? }.
export async function listUserSessions() {
  if (!USE_API) return notAvailable()
  const token = getApiToken()
  if (!token) return { ok: false, error: 'برای مشاهده نشست‌ها اول وارد شوید.', unauthorized: true }
  const res = await apiFetch('/auth/sessions', { token })
  if (!res.ok) {
    if (isUnauthorized(res)) return handleUnauthorized()
    return { ok: false, error: res.error }
  }
  const list = res.data && Array.isArray(res.data.sessions) ? res.data.sessions : []
  _cached = list
  return { ok: true, sessions: list }
}

// Returns { ok: true, terminatedCurrent } or { ok: false, error,
// unauthorized? }. Terminating the current session clears the token
// locally and sends the user to the login page (the token is dead
// server-side, so staying would 401 on the next call anyway).
export async function terminateSession(id) {
  if (!USE_API) return notAvailable()
  const token = getApiToken()
  if (!token) return { ok: false, error: 'برای پایان نشست اول وارد شوید.', unauthorized: true }
  const wasCurrent = _cached.some((s) => String(s.id) === String(id) && s.is_current)
  const res = await apiFetch(`/auth/sessions/${encodeURIComponent(String(id))}`, { method: 'DELETE', token })
  if (!res.ok) {
    if (isUnauthorized(res)) return handleUnauthorized()
    return { ok: false, error: res.error }
  }
  _cached = _cached.filter((s) => String(s.id) !== String(id))
  if (wasCurrent) {
    clearLocalSession()
    go('/login')
    return { ok: true, terminatedCurrent: true }
  }
  return { ok: true, terminatedCurrent: false }
}

// Returns { ok: true, terminated_count } or { ok: false, error,
// unauthorized? }.
export async function terminateOtherSessions() {
  if (!USE_API) return notAvailable()
  const token = getApiToken()
  if (!token) return { ok: false, error: 'برای پایان نشست‌ها اول وارد شوید.', unauthorized: true }
  const res = await apiFetch('/auth/sessions/terminate-others', { method: 'POST', token })
  if (!res.ok) {
    if (isUnauthorized(res)) return handleUnauthorized()
    return { ok: false, error: res.error }
  }
  const count = res.data && Number.isFinite(Number(res.data.terminated_count))
    ? Number(res.data.terminated_count)
    : 0
  _cached = _cached.filter((s) => s.is_current)
  return { ok: true, terminated_count: count }
}
