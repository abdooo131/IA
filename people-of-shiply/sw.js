/* People of Shiply service worker: caches the app shell only. API calls always go to the network. */
const CACHE = 'pos-shell-v9';
const SHELL = ['./', 'index.html', 'assets/app.css', 'assets/js/core.js', 'assets/js/pages-me.js', 'assets/js/pages-manage.js', 'assets/js/pages-sales.js', 'assets/js/pages-crm.js', 'assets/js/pages-pay.js', 'assets/js/pages-mine.js', 'assets/js/pages-cases.js', 'assets/js/pages-papers.js', 'assets/js/pages-ops.js', 'assets/icon-192.png', 'assets/brand/logo.png', 'assets/brand/logo-on-navy.png', 'assets/brand/logo-white.png', 'manifest.webmanifest', 'assets/js/pages-security.js', 'assets/js/pages-hrplus.js', 'assets/js/pages-reports.js', 'assets/js/start.js'];
self.addEventListener('install', e => { e.waitUntil(caches.open(CACHE).then(c => c.addAll(SHELL))); self.skipWaiting(); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== CACHE).map(k => caches.delete(k))))); self.clients.claim(); });
self.addEventListener('fetch', e => {
  const u = new URL(e.request.url);
  if (e.request.method !== 'GET' || u.origin !== location.origin || u.pathname.includes('/api/')) return;
  e.respondWith(fetch(e.request).then(r => { const copy = r.clone(); caches.open(CACHE).then(c => c.put(e.request, copy)); return r; }).catch(() => caches.match(e.request)));
});
