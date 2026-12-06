// SimPart API client (Step 5 cutover) + the VITE_USE_API feature flag.
//
//   VITE_USE_API=false (default) — the app runs on the static seed data
//   exactly like the old demo; no network calls to /api/v1 are made.
//   VITE_USE_API=true — auth, promo, orders and the catalog go through
//   the Laravel API (/api/v1, Sanctum Bearer tokens). The static seed
//   stays as the fallback: catalog lists are replaced from the API only
//   when the API returns a non-empty list.
//
// Auth tokens live in localStorage (`simpart-api-token` for buyers,
// `simpart-admin-token` for admins) — the API is stateless, no cookies.
export const USE_API = import.meta.env.VITE_USE_API === 'true'

const API_BASE = '/api/v1'
const TOKEN_KEY = 'simpart-api-token'
const ADMIN_TOKEN_KEY = 'simpart-admin-token'

export function getApiToken() {
  try {
    return localStorage.getItem(TOKEN_KEY)
  } catch {
    return null
  }
}

export function setApiToken(token) {
  try {
    if (token) localStorage.setItem(TOKEN_KEY, token)
    else localStorage.removeItem(TOKEN_KEY)
  } catch {
    /* storage unavailable */
  }
}

export function getAdminToken() {
  try {
    return localStorage.getItem(ADMIN_TOKEN_KEY)
  } catch {
    return null
  }
}

export function setAdminToken(token) {
  try {
    if (token) localStorage.setItem(ADMIN_TOKEN_KEY, token)
    else localStorage.removeItem(ADMIN_TOKEN_KEY)
  } catch {
    /* storage unavailable */
  }
}

// Returns { ok: true, status, data } or
// { ok: false, status, error (Persian), code, fields }.
// `data` is the response's `data` envelope when present.
export async function apiFetch(path, { method = 'GET', body = null, token = null } = {}) {
  const headers = { Accept: 'application/json' }
  if (body !== null) headers['Content-Type'] = 'application/json'
  if (token) headers.Authorization = `Bearer ${token}`
  let res
  try {
    res = await fetch(`${API_BASE}${path}`, {
      method,
      headers,
      body: body === null ? null : JSON.stringify(body),
    })
  } catch {
    return { ok: false, status: 0, error: 'خطا در ارتباط با سرور؛ دوباره تلاش کنید.', code: 'NETWORK_ERROR' }
  }
  let json = null
  try {
    json = await res.json()
  } catch {
    json = null
  }
  if (!res.ok) {
    const err = (json && json.error) || {}
    return {
      ok: false,
      status: res.status,
      error: err.message || json?.message || 'خطای سرور؛ دوباره تلاش کنید.',
      code: err.code || null,
      fields: err.fields || null,
    }
  }
  return { ok: true, status: res.status, data: json && 'data' in json ? json.data : json }
}

// App boot: with the flag on, load the catalog from the API and restore
// any saved buyer/admin sessions (token → /me). Dynamic imports avoid
// a static cycle (store/auth/admin import this module).
export async function initDataLayer() {
  if (!USE_API) return
  try {
    const { loadCatalogFromApi } = await import('./store.js')
    loadCatalogFromApi().catch(() => {})
  } catch {
    /* catalog stays on seed data */
  }
  try {
    const { restoreApiSession } = await import('./auth.js')
    restoreApiSession().catch(() => {})
  } catch {
    /* stays signed out */
  }
  try {
    const { restoreAdminSession } = await import('./admin.js')
    restoreAdminSession().catch(() => {})
  } catch {
    /* stays signed out */
  }
}
