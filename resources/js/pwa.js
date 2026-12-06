// PWA: service worker registration (https / localhost only).
// Moved verbatim from the static demo's main.js (Step 5 cutover) —
// the cart.js toast cannot carry the «به‌روزرسانی» action button, so
// the update notice stays a tiny local toast in this file.
function showUpdateToast() {
  if (document.getElementById('simpart-update-toast')) return
  const el = document.createElement('div')
  el.id = 'simpart-update-toast'
  el.setAttribute('role', 'status')
  el.dir = 'rtl'
  el.style.cssText =
    'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);z-index:1300;' +
    'display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:14px;' +
    'background:linear-gradient(135deg,#ec008c,#7c3aed);color:#fff;' +
    'font-family:inherit;box-shadow:0 8px 30px rgba(0,0,0,.35);white-space:nowrap;'
  const text = document.createElement('span')
  text.textContent = 'نسخه‌ی جدید آماده‌ست'
  const btn = document.createElement('button')
  btn.type = 'button'
  btn.textContent = 'به‌روزرسانی'
  btn.style.cssText =
    'background:#fff;color:#7c3aed;border:none;border-radius:8px;' +
    'padding:6px 14px;font:inherit;font-weight:700;cursor:pointer;'
  btn.addEventListener('click', () => window.location.reload())
  el.append(text, btn)
  document.body.appendChild(el)
  setTimeout(() => el.remove(), 15000)
}

export function registerServiceWorker() {
  if (!('serviceWorker' in navigator)) return
  // Service workers require a secure context; skip gracefully elsewhere.
  const secure =
    window.location.protocol === 'https:' ||
    window.location.hostname === 'localhost' ||
    window.location.hostname === '127.0.0.1'
  if (!secure) return
  navigator.serviceWorker
    .register(`${import.meta.env.BASE_URL}sw.js`, { scope: import.meta.env.BASE_URL })
    .catch(() => {
      /* SW unavailable — the app works without it */
    })
  // The new worker posts this after it activates and claims the clients.
  navigator.serviceWorker.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SIMPART_SW_UPDATED') {
      showUpdateToast()
    }
  })
}
