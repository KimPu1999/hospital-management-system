const CACHE_VERSION = 'medicore-patient-portal-v1';
const STATIC_CACHE = `${CACHE_VERSION}-static`;
const OFFLINE_URL = '/offline.html';
const PUBLIC_ASSET = /^(\/icons\/|\/_next\/static\/)/;

self.addEventListener('install', (event) => { event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll([OFFLINE_URL, '/icons/icon.svg']))); });
self.addEventListener('activate', (event) => { event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((key) => key.startsWith('medicore-patient-portal-') && key !== STATIC_CACHE).map((key) => caches.delete(key))).then(() => self.clients.claim()))); });
self.addEventListener('message', (event) => {
  if (event.data?.type === 'SKIP_WAITING') self.skipWaiting();
  if (event.data?.type === 'CLEAR_MEDICORE_CACHES') event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((key) => key.startsWith('medicore-patient-portal-')).map((key) => caches.delete(key)))));
});
self.addEventListener('fetch', (event) => {
  const request = event.request; const url = new URL(request.url);
  if (request.method !== 'GET' || url.origin !== self.location.origin) return;
  if (PUBLIC_ASSET.test(url.pathname)) {
    event.respondWith(caches.match(request).then((cached) => cached || fetch(request).then((response) => { if (response.ok) caches.open(STATIC_CACHE).then((cache) => cache.put(request, response.clone())); return response; })));
    return;
  }
  if (request.mode === 'navigate') event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
  // HTML, API, auth, medical, financial and notification requests remain network-only.
});
self.addEventListener('push', (event) => { event.waitUntil(self.registration.showNotification('MEDICORE', { body: 'You have a new secure notification. Open MEDICORE to view it.', icon: '/icons/icon.svg', tag: 'medicore-secure-notification' })); });
self.addEventListener('notificationclick', (event) => { event.notification.close(); event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => { const client = clients.find((candidate) => 'focus' in candidate); return client ? client.focus() : self.clients.openWindow('/dashboard'); })); });
