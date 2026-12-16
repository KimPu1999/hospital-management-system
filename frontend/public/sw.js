/* MEDICORE service worker placeholder.
 * This worker deliberately does not cache or intercept clinical requests.
 * It exists so stale browser registrations receive a valid 200 response while
 * offline/PWA behavior is designed and validated separately.
 */
self.addEventListener('install', (event) => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});
