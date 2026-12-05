// SimPart service worker — hand-written, no vite-plugin-pwa, no dependencies.
// Cache strategy:
//  - install: precache the app shell (index + manifest + icons + offline page)
//  - static assets (JS/CSS/images/fonts, same origin): cache-first
//  - navigations: network-first, cache fallback, offline page as last resort
//  - versioned cache: bump VERSION when the shell changes; old caches are
//    deleted on activate and clients are told a new version is ready.
//
// NOTE on scope/base: this file is served from the Vite base (gh-pages:
// /SimPart/sw.js, Laravel later: /sw.js). The scope URL is derived from
// self.registration.scope at runtime, so the same file works under both
// bases. Only the manifest's start_url/scope need a one-line change on the
// Laravel move (see the report).
'use strict'

// Bump this string whenever the app shell changes (index/manifest/icons/offline).
const VERSION = 'simpart-v1'
const CACHE_NAME = VERSION
const CACHE_PREFIX = 'simpart-'

// App shell: resolved against the SW scope, so it works under /SimPart/
// on gh-pages and under / on the Laravel domain.
const BASE = self.registration.scope
const PRECACHE = [
  BASE,
  `${BASE}index.html`,
  `${BASE}manifest.webmanifest`,
  `${BASE}offline.html`,
  `${BASE}favicon.svg`,
  `${BASE}icons/icon-192.png`,
  `${BASE}icons/icon-512.png`,
  `${BASE}icons/icon-maskable-192.png`,
  `${BASE}icons/icon-maskable-512.png`,
  `${BASE}icons/apple-touch-icon.png`,
]

const STATIC_EXT = /\.(?:js|mjs|css|png|jpg|jpeg|webp|avif|svg|gif|ico|woff|woff2|ttf|otf|mp4|webm)$/i

function isSameOrigin(url) {
  return url.origin === self.location.origin
}

function isStaticAsset(request) {
  const url = new URL(request.url)
  return isSameOrigin(url) && STATIC_EXT.test(url.pathname)
}

// Precache one URL at a time so a single missing file cannot fail install.
async function precacheAll(cache, urls) {
  await Promise.all(
    urls.map(async (url) => {
      try {
        await cache.add(url)
      } catch (err) {
        // Shell file missing (e.g. a renamed icon) — log and continue;
        // runtime caching still covers the file on first fetch.
        console.warn('[sw] precache failed:', url, err)
      }
    })
  )
}

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches
      .open(CACHE_NAME)
      .then((cache) => precacheAll(cache, PRECACHE))
      .then(() => self.skipWaiting())
  )
})

self.addEventListener('activate', (event) => {
  event.waitUntil(
    (async () => {
      const keys = await caches.keys()
      const oldKeys = keys.filter((k) => k.startsWith(CACHE_PREFIX) && k !== CACHE_NAME)
      await Promise.all(oldKeys.map((k) => caches.delete(k)))
      await self.clients.claim()
      // Only announce an update when an older version actually existed
      // (first install: no old cache, no toast).
      if (oldKeys.length > 0) {
        const clients = await self.clients.matchAll({ includeUncontrolled: true, type: 'window' })
        clients.forEach((client) =>
          client.postMessage({ type: 'SIMPART_SW_UPDATED', version: VERSION })
        )
      }
    })()
  )
})

// The app can ask an installed-but-waiting worker to take over immediately.
self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting()
  }
})

self.addEventListener('fetch', (event) => {
  const { request } = event
  if (request.method !== 'GET') return

  // Navigations: network-first, then cache, then the offline page.
  if (request.mode === 'navigate') {
    event.respondWith(
      (async () => {
        try {
          const response = await fetch(request)
          // Keep a fresh copy of the shell for the next offline visit.
          if (response && response.ok) {
            const cache = await caches.open(CACHE_NAME)
            cache.put(request, response.clone()).catch(() => {})
          }
          return response
        } catch (err) {
          const cached = await caches.match(request, { ignoreSearch: true })
          if (cached) return cached
          const shell = await caches.match(`${BASE}index.html`)
          if (shell) return shell
          const offline = await caches.match(`${BASE}offline.html`)
          if (offline) return offline
          return Response.error()
        }
      })()
    )
    return
  }

  // Static assets (JS/CSS/images/fonts, same origin): cache-first.
  // Hashed Vite assets are not known at SW-author time, so they are
  // runtime-cached here on first fetch and served from cache afterwards.
  if (isStaticAsset(request)) {
    event.respondWith(
      (async () => {
        const cached = await caches.match(request, { ignoreSearch: true })
        if (cached) return cached
        try {
          const response = await fetch(request)
          if (response && response.ok) {
            const cache = await caches.open(CACHE_NAME)
            cache.put(request, response.clone()).catch(() => {})
          }
          return response
        } catch (err) {
          // Offline and never cached: nothing to serve.
          return Response.error()
        }
      })()
    )
    return
  }

  // Everything else same-origin: network-first with cache fallback.
  if (isSameOrigin(new URL(request.url))) {
    event.respondWith(
      (async () => {
        try {
          const response = await fetch(request)
          if (response && response.ok) {
            const cache = await caches.open(CACHE_NAME)
            cache.put(request, response.clone()).catch(() => {})
          }
          return response
        } catch (err) {
          const cached = await caches.match(request, { ignoreSearch: true })
          if (cached) return cached
          return Response.error()
        }
      })()
    )
  }
})
