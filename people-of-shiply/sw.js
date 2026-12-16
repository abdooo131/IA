/* People of Shiply service worker: caches the app shell only. API calls always go to the network. */
const CACHE = 'pos-shell-v26';
const SHELL = [];
const SHELL = ['./', 'index.html', 'assets/app.css', 'assets/js/core.js', 'assets/js/pages-me.js', 'assets/js/pages-manage.js', 'assets/js/pages-sales.js', 'assets/js/pages-crm.js', 'assets/js/pages-pay.js', 'assets/js/pages-mine.js', 'assets/js/pages-cases.js', 'assets/js/pages-papers.js', 'assets/js/pages-ops.js', 'assets/icon-192.png', 'assets/brand/logo.png', 'assets/brand/logo-on-navy.png', 'assets/brand/logo-white.png', 'manifest.webmanifest', 'assets/js/pages-security.js', 'assets/js/pages-hrplus.js', 'assets/js/pages-reports.js', 'assets/js/start.js', 'assets/js/push.js', 'assets/js/pages-daily.js', 'assets/js/pages-speakup.js', 'assets/js/pages-setup.js', 'assets/js/pages-builder.js', 'assets/js/pages-legal.js', 'assets/builder.css', 'assets/builder-slides.css', 'assets/js/pages-apps.js', 'assets/js/pages-hiring.js', 'assets/js/careers.js', 'assets/js/offer.js', 'assets/js/pages-custody.js', 'assets/js/pages-contacts.js'];
self.addEventListener('install', e => { e.waitUntil(caches.open(CACHE).then(c => c.addAll(SHELL))); self.skipWaiting(); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== CACHE).map(k => caches.delete(k))))); self.clients.claim(); });
self.addEventListener('fetch', e => {
  const u = new URL(e.request.url);
  if (e.request.method !== 'GET' || u.origin !== location.origin || u.pathname.includes('/api/')) return;
  e.respondWith(fetch(e.request).then(r => { const copy = r.clone(); caches.open(CACHE).then(c => c.put(e.request, copy)); return r; }).catch(() => caches.match(e.request)));
});

/* Phone alerts: show what the server sent, and open the app on the right page when tapped. */
self.addEventListener('push', e => {
  let d = {};
  try { d = e.data ? e.data.json() : {}; } catch (x) { d = { body: e.data ? e.data.text() : '' }; }
  const link = /^#\/[\w\-/=&.%]*$/.test(d.link || '') ? d.link : '#/home';
  e.waitUntil(self.registration.showNotification(d.title || 'People of Shiply', {
    body: d.body || '', icon: 'assets/icon-192.png', badge: 'assets/icon-192.png', dir: 'auto', tag: d.tag || undefined, renotify: !!d.tag, data: { link },
  }));
});
self.addEventListener('notificationclick', e => {
  e.notification.close();
  const link = (e.notification.data && e.notification.data.link) || '#/home';
  const url = new URL('./' + link, self.registration.scope).href;
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(list => {
    const w = list.find(c => c.url.startsWith(self.registration.scope));
    if (w) { w.postMessage({ type: 'pos-open', link }); return w.focus(); }
    return self.clients.openWindow(url);
  }));
});
