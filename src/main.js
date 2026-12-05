import { createApp } from 'vue'
// Vazirmatn with Persian digits (bundled woff2, no CDN dependency)
import './fonts.css'
import './style.css'
import App from './App.vue'
import { initRouter } from './router.js'

initRouter()
createApp(App).mount('#app')

// ---- PWA: service worker registration (https / localhost only) ----
// The cart.js toast (showToast) is text-only with a 2.2s auto-clear, so it
// cannot carry the «به‌روزرسانی» action button — the update notice below is
// a tiny local toast in this file instead. It does not change any other
// main.js behavior, and the app works identically without a service worker.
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

function registerServiceWorker() {
  if (!('serviceWorker' in navigator)) return
  // Service workers require a secure context; skip gracefully elsewhere.
  const secure =
    window.location.protocol === 'https:' ||
    window.location.hostname === 'localhost' ||
    window.location.hostname === '127.0.0.1'
  if (!secure) return
  navigator.serviceWorker
    .register('sw.js', { scope: import.meta.env.BASE_URL })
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

registerServiceWorker()
