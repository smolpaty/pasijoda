/* Service worker: keeps the app shell available when the connection is poor.
   Data (positions, waiting status) is never cached here: the pages keep an offline
   queue in localStorage and re-send it when the connection returns (see common.js). */
const SHELL = 'ps-shell-v5';
const RUNTIME = 'ps-runtime-v1';
// CSS and JS are not listed here: pages ask for them as /css/app.css?v=<change time>, and the static-file rule below caches each version the first time it loads.
const SHELL_FILES = ['/manifest.webmanifest', '/icons/icon-192.png'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(SHELL).then((c) => c.addAll(SHELL_FILES)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) =>
    Promise.all(keys.filter((k) => k !== SHELL && k !== RUNTIME).map((k) => caches.delete(k)))
  ).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);

  // Never cache API data.
  if (url.origin === location.origin && url.pathname.startsWith('/api/')) return;

  // Pages: network first, fall back to this page's own last copy (never another page, never another user's).
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).then((res) => {
      if (res.ok && !/^\/(admin|login|register|logout)/.test(url.pathname)) {
        const copy = res.clone();
        caches.open(RUNTIME).then((c) => c.put(req, copy));
      }
      return res;
    }).catch(() => caches.match(req).then((r) => r || new Response('You are offline and this page was not saved on this phone yet.', { status: 503, headers: { 'Content-Type': 'text/plain' } }))));
    return;
  }

  // Static files, map libraries and tiles: cache first, then network (and remember it).
  e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => {
    if (res.ok || res.type === 'opaque') {
      const copy = res.clone();
      caches.open(RUNTIME).then((c) => c.put(req, copy));
    }
    return res;
  }).catch(() => hit)));
});
