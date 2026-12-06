<template>
  <div v-if="visible" class="install-banner" role="dialog" aria-live="polite">
    <button type="button" class="install-banner-close" aria-label="بستن" @click="dismiss">✕</button>
    <div class="install-banner-icon" aria-hidden="true">س</div>
    <div class="install-banner-text">
      <strong v-if="isIos">نصب سیم‌پارت روی گوشی</strong>
      <strong v-else>سیم‌پارت را نصب کنید</strong>
      <p v-if="isIos">از منوی اشتراک‌گذاری مرورگر، گزینه‌ی Add to Home Screen را بزنید.</p>
      <p v-else>با نصب برنامه، سیم‌پارت همیشه در دسترس شماست؛ حتی بدون اینترنت.</p>
    </div>
    <button v-if="!isIos" type="button" class="install-banner-btn" @click="install">
      نصب برنامه‌ی سیم‌پارت
    </button>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'

const DISMISS_KEY = 'simpart-pwa-dismissed'

const visible = ref(false)
const isIos = ref(false)
let deferredPrompt = null

function isStandalone() {
  try {
    return (
      window.matchMedia('(display-mode: standalone)').matches ||
      window.navigator.standalone === true
    )
  } catch {
    return false
  }
}

function isDismissed() {
  try {
    return localStorage.getItem(DISMISS_KEY) === '1'
  } catch {
    return false
  }
}

function detectIos() {
  const ua = window.navigator.userAgent || ''
  const platform = window.navigator.platform || ''
  return (
    /iPad|iPhone|iPod/.test(ua) ||
    (platform === 'MacIntel' && window.navigator.maxTouchPoints > 1)
  )
}

function onBeforeInstallPrompt(event) {
  // Keep the browser's own mini-infobar from showing; we show our banner.
  event.preventDefault()
  deferredPrompt = event
  if (!isDismissed() && !isStandalone()) {
    visible.value = true
  }
}

function onAppInstalled() {
  deferredPrompt = null
  visible.value = false
}

async function install() {
  if (!deferredPrompt) {
    visible.value = false
    return
  }
  try {
    deferredPrompt.prompt()
    await deferredPrompt.userChoice
  } catch {
    /* prompt unavailable — banner just closes */
  } finally {
    deferredPrompt = null
    visible.value = false
  }
}

function dismiss() {
  visible.value = false
  try {
    localStorage.setItem(DISMISS_KEY, '1')
  } catch {
    /* storage unavailable — banner may reappear next visit */
  }
}

onMounted(() => {
  if (isStandalone() || isDismissed()) return
  isIos.value = detectIos()
  // iOS Safari never fires beforeinstallprompt — show the manual hint.
  if (isIos.value) {
    visible.value = true
    return
  }
  window.addEventListener('beforeinstallprompt', onBeforeInstallPrompt)
  window.addEventListener('appinstalled', onAppInstalled)
})

onUnmounted(() => {
  window.removeEventListener('beforeinstallprompt', onBeforeInstallPrompt)
  window.removeEventListener('appinstalled', onAppInstalled)
})
</script>

<style scoped>
.install-banner {
  position: fixed;
  right: 12px;
  left: 12px;
  bottom: 12px;
  z-index: 1200;
  display: flex;
  align-items: center;
  gap: 12px;
  max-width: 560px;
  margin: 0 auto;
  padding: 14px 16px;
  border-radius: 16px;
  background: var(--surface-strong, rgba(255, 255, 255, 0.9));
  border: 1px solid var(--border, rgba(0, 0, 0, 0.1));
  box-shadow: 0 12px 40px rgba(0, 0, 0, 0.35);
  backdrop-filter: blur(10px);
  color: var(--text, #111);
}

.install-banner-icon {
  flex: 0 0 auto;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: linear-gradient(135deg, #ec008c 0%, #a21caf 55%, #7c3aed 100%);
  color: #fff;
  font-size: 24px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.install-banner-text {
  flex: 1 1 auto;
  min-width: 0;
  text-align: right;
}

.install-banner-text strong {
  display: block;
  font-size: 15px;
  margin-bottom: 2px;
}

.install-banner-text p {
  margin: 0;
  font-size: 13px;
  line-height: 1.7;
  color: var(--muted, #666);
}

.install-banner-btn {
  flex: 0 0 auto;
  font: inherit;
  font-size: 14px;
  font-weight: 700;
  color: #fff;
  background: linear-gradient(135deg, #ec008c 0%, #a21caf 55%, #7c3aed 100%);
  border: none;
  border-radius: 10px;
  padding: 10px 16px;
  cursor: pointer;
  white-space: nowrap;
}

.install-banner-btn:active {
  opacity: 0.85;
}

.install-banner-close {
  position: absolute;
  top: 6px;
  inset-inline-start: 6px;
  width: 26px;
  height: 26px;
  border: none;
  border-radius: 50%;
  background: transparent;
  color: var(--muted, #666);
  font-size: 13px;
  line-height: 1;
  cursor: pointer;
}

.install-banner-close:hover {
  background: var(--surface, rgba(0, 0, 0, 0.06));
}

@media (max-width: 520px) {
  .install-banner {
    flex-wrap: wrap;
    padding-top: 18px;
  }
  .install-banner-btn {
    flex: 1 1 100%;
  }
}
</style>
