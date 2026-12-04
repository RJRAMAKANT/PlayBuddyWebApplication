/* PlayBuddy service worker: caches the app shell so the app opens instantly and shows a friendly offline page.
   API calls (api/*) are NEVER cached, so scores and data are always live. */
const VER = 'pb-v2';
const SHELL = ['offline.html', 'pb-app.css', 'pb-app.js', 'pb-ui.js', 'icons/icon-192.png', 'icons/icon-512.png'];
self.addEventListener('install', e => {
  e.waitUntil(caches.open(VER).then(c => c.addAll(SHELL)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(k => k !== VER).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', e => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;                 // fonts etc. -> browser default
  if (url.pathname.includes('/api/') || url.pathname.includes('/uploads/')) return;
  if (req.mode === 'navigate') {                               // pages: network first, offline page as fallback
    e.respondWith(fetch(req).catch(() => caches.match('offline.html')));
    return;
  }
  // CSS / JS / images: network first (so a new upload is picked up at once); the cached copy is only used offline
  e.respondWith(
    fetch(req).then(r => { if (r && r.ok) { const cp = r.clone(); caches.open(VER).then(c => c.put(req, cp)); } return r; }).catch(() => caches.match(req))
  );
});
