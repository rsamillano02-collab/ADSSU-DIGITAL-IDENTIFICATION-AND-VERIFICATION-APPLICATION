/**
 * ADSSU DIGITAL IDENTIFICATION AND VERIFICATION APPLICATION
 * Service Worker for Progressive Web App (PWA) Offline & Caching
 * Agusan del Sur State University
 */

const CACHE_NAME = 'adssu-diva-v2.2';
const STATIC_ASSETS = [
  './',
  './index.php',
  './manifest.json',
  './assets/css/style.css',
  './assets/css/id_card.css',
  './assets/images/adssu_logo.png',
  './assets/images/adssu_seal.png',
  './assets/images/default_avatar.png',
  './assets/images/icons/icon-192x192.png',
  './assets/images/icons/icon-512x512.png',
  './assets/images/icons/icon-maskable-192x192.png',
  './assets/images/icons/icon-maskable-512x512.png',
  './assets/images/icons/apple-touch-icon.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return Promise.allSettled(
        STATIC_ASSETS.map((asset) => cache.add(asset))
      );
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(
        keys.map((key) => {
          if (key !== CACHE_NAME) {
            return caches.delete(key);
          }
        })
      );
    })
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;

  const url = new URL(event.request.url);

  // 1. Navigation requests: Network first, fall back to cached index.php if offline
  if (event.request.mode === 'navigate') {
    event.respondWith(
      fetch(event.request).catch(() => {
        return caches.match('./index.php') || caches.match('./');
      })
    );
    return;
  }

  // 2. Cache-first for local static assets (CSS, JS, Images, Icons, Manifest)
  if (url.origin === location.origin && (
    url.pathname.endsWith('.css') || 
    url.pathname.endsWith('.js') || 
    url.pathname.endsWith('.png') || 
    url.pathname.endsWith('.svg') || 
    url.pathname.endsWith('.jpg') ||
    url.pathname.endsWith('.jpeg') ||
    url.pathname.endsWith('.json') ||
    url.pathname.endsWith('.woff2')
  )) {
    event.respondWith(
      caches.match(event.request).then((cachedResponse) => {
        if (cachedResponse) {
          return cachedResponse;
        }
        return fetch(event.request).then((networkResponse) => {
          if (networkResponse && networkResponse.status === 200) {
            const clone = networkResponse.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(event.request, clone));
          }
          return networkResponse;
        }).catch(() => {
          // Return nothing if unreachable
        });
      })
    );
  }
});
