// Atlas service worker: cache-first for fonts, icons, CSS and JS (fingerprinted by Vite),
// network-first for pages with an offline fallback. Keeps repeat visits tiny on slow links.
const VERSION = 'atlas-v32';
const PRECACHE = ['/icons.svg', '/fa.svg?v=1', '/fonts/vazirmatn-arabic.woff2', '/fonts/vazirmatn-latin.woff2', '/offline.html', '/img/icon.svg', '/img/icon-192.png'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSION).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;

  const isAsset = url.pathname.startsWith('/build/') || url.pathname.startsWith('/fonts/') || url.pathname.startsWith('/livewire') || url.pathname === '/icons.svg' || url.pathname === '/fa.svg' || url.pathname.startsWith('/img/') || url.pathname.startsWith('/brand/');
  if (isAsset) {
    e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => {
      if (res.ok) { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); }
      return res;
    })));
    return;
  }

  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
  }
});
