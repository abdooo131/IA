/* People of Shiply · phone alerts (Web Push): the "Get alerts on your phone" card, the device subscription and the admin count */
'use strict';
Object.assign(ERR, {
  bad_endpoint: ['التليفون ده مش بيدعم التنبيهات. جرب متصفح تاني', 'This phone did not give us a valid alert address. Try another browser'],
  bad_keys: ['حصلت مشكلة في تفعيل التنبيهات. اقفلها وافتحها تاني', 'Something went wrong turning alerts on. Turn them off and on again'],
  push_not_ready: ['التنبيهات على التليفون لسه مش متجهزة على السيرفر', 'Phone alerts are not set up on the server yet'],
  no_devices: ['فعّل التنبيهات على تليفونك الأول', 'Turn alerts on for your phone first'],
});

const Push = {
  info: null, syncing: null,
  isIOS: () => /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1),
  standalone: () => (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true,
  supported: () => window.isSecureContext && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
  keyBytes(k) { const s = (k + '==='.slice((k.length + 3) % 4)).replace(/-/g, '+').replace(/_/g, '/'); return Uint8Array.from(atob(s), c => c.charCodeAt(0)); },
  sameKey(sub, k) {
    const a = sub && sub.options && sub.options.applicationServerKey; if (!a) return true;
    const x = new Uint8Array(a), y = Push.keyBytes(k); return x.length === y.length && x.every((v, i) => v === y[i]);
  },
  async reg() {
    let r = await navigator.serviceWorker.getRegistration();
    if (!r) r = await navigator.serviceWorker.register('sw.js');
    return navigator.serviceWorker.ready.then(() => r);
  },
  async current() { if (!Push.supported()) return null; const r = await navigator.serviceWorker.getRegistration(); return r ? r.pushManager.getSubscription() : null; },
  async load() { try { Push.info = await get('pushKey'); } catch { Push.info = { key: null }; } return Push.info; },
  send(sub, quiet) { const j = sub.toJSON(); return api('pushSubscribe', { endpoint: j.endpoint, p256dh: j.keys.p256dh, auth: j.keys.auth, quiet: quiet ? 1 : 0 }); },
  /** After sign in: a device that already allowed alerts is linked to whoever is signed in now (a shared phone follows its person). */
  sync() {
    if (!Push.syncing) Push.syncing = (async () => {
      if (!Push.supported() || Notification.permission !== 'granted') return;
      try {
        const info = Push.info || await Push.load(); const sub = await Push.current();
        if (info.key && sub && Push.sameKey(sub, info.key)) Push.info = await Push.send(sub, true);
      } catch { }
    })();
    return Push.syncing;
  },
  async turnOn() {
    const perm = await Notification.requestPermission();
    if (perm !== 'granted') return false;
    const info = Push.info || await Push.load();
    const r = await Push.reg();
    // pressing Turn on always starts a fresh subscription: an old one may have been dropped by the push service
    const old = await r.pushManager.getSubscription();
    if (old) { await api('pushUnsubscribe', { endpoint: old.endpoint }).catch(() => {}); await old.unsubscribe().catch(() => {}); }
    const sub = await r.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: Push.keyBytes(info.key) });
    Push.info = await Push.send(sub, false);
    return true;
  },
  async turnOff() {
    const sub = await Push.current();
    if (sub) { Push.info = await api('pushUnsubscribe', { endpoint: sub.endpoint }); await sub.unsubscribe().catch(() => {}); }
  },
  /** On sign out the server forgets this device for this person; the browser keeps its permission for the next sign in. */
  async forget() { try { const sub = await Push.current(); if (sub) await api('pushUnsubscribe', { endpoint: sub.endpoint }); } catch { } Push.syncing = null; Push.info = null; },
};
window.pushForget = Push.forget;

/** The card. where: 'home' (an invitation, hidden once alerts are on or after Not now) or 'me' (always, to manage them). */
async function pushCard(el, where) {
  const ios = Push.isIOS(), inApp = Push.standalone();
  const iosHint = ios && !inApp;
  if (!iosHint && !Push.supported()) return;
  await Push.sync();
  const info = Push.info || await Push.load();
  if (!info.key) return;
  if (where === 'home' && +(localStorage.getItem('pos_push_later') || 0) > Date.now()) return;
  const sub = iosHint ? null : await Push.current();
  const perm = iosHint ? 'default' : Notification.permission;
  const onHere = !!sub && perm === 'granted' && info.devices > 0;
  if (where === 'home' && onHere) return;
  const box = document.createElement('div');
  box.className = 'card'; box.id = 'pushCard'; box.style.cssText = 'margin:0 0 16px;display:flex;gap:14px;align-items:flex-start';
  const bell = `<span class="si" style="flex:none;width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:var(--info-bg,#EEF3FF);color:var(--blue,#023FFC)">${icon('bell')}</span>`;
  const later = where === 'home' ? `<button class="btn ghost sm" data-p="later">${L('بعدين', 'Not now')}</button>` : '';
  let title, text, btns;
  if (iosHint) {
    title = L('خلي التنبيهات توصلك على الآيفون', 'Get alerts on your iPhone');
    text = L('على الآيفون التنبيهات بتشتغل بعد ما تضيف التطبيق للشاشة الرئيسية (iOS 16.4 أو أحدث): دوس على زرار المشاركة في Safari، وبعدين "Add to Home Screen"، وافتح People of Shiply من الأيقونة الجديدة وفعّل التنبيهات من هنا.',
      'On iPhone, alerts work once the app is on your home screen (iOS 16.4 or newer). In Safari tap the Share button, then "Add to Home Screen". Open People of Shiply from the new icon and turn alerts on from here.');
    btns = later;
  } else if (perm === 'denied') {
    title = L('التنبيهات مقفولة في المتصفح', 'Alerts are blocked in your browser');
    text = L('علشان توصلك التنبيهات، افتح إعدادات الموقع في المتصفح واسمح بالإشعارات، وبعدين ارجع هنا ودوس "فعّل".', 'To get alerts, open the site settings in your browser, allow notifications, then come back here and tap Turn on.');
    btns = `<button class="btn ghost sm" data-p="on">${L('جرب تاني', 'Try again')}</button>${later}`;
  } else if (onHere && !info.on) {
    title = L('التنبيهات متوقفة مؤقتا', 'Phone alerts are paused');
    text = L('وقفت التنبيهات على كل أجهزتك. هتفضل تلاقي كل حاجة في الجرس جوه التطبيق.', 'You paused alerts on all your devices. Everything still waits for you under the bell in the app.');
    btns = `<button class="btn pri sm" data-p="resume">${L('رجعها تاني', 'Turn them back on')}</button><button class="btn ghost sm" data-p="off">${L('اقفلها على الجهاز ده', 'Off on this device')}</button>`;
  } else if (onHere) {
    title = L('التنبيهات شغالة على الجهاز ده ✓', 'Alerts are on for this device ✓');
    text = L(`هيوصلك كل جديد حتى لو التطبيق مقفول. الأجهزة المفعلة: ${info.devices}`, `News reaches you even when the app is closed. Devices with alerts on: ${info.devices}`);
    btns = `<button class="btn ghost sm" data-p="test">${L('ابعتلي تنبيه تجربة', 'Send a test')}</button><button class="btn ghost sm" data-p="pause">${L('وقفها على كل أجهزتي', 'Pause on all my devices')}</button><button class="btn ghost sm" data-p="off">${L('اقفلها', 'Off')}</button>`;
  } else {
    title = L('خلي التنبيهات توصلك على تليفونك', 'Get alerts on your phone');
    text = L('اعرف أول بأول لما طلبك يتوافق عليه، أو مستند يستناك، أو حد محتاج موافقتك، حتى لو التطبيق مقفول.', 'Know right away when a request is approved, a document is waiting for you, or someone needs your approval, even when the app is closed.')
      + (ios || /Android/.test(navigator.userAgent) ? '' : ' ' + L('على الآيفون: ضيف التطبيق للشاشة الرئيسية الأول.', 'On iPhone: add the app to your home screen first.'));
    btns = `<button class="btn pri sm" data-p="on">${L('فعّل', 'Turn on')}</button>${later}`;
  }
  box.innerHTML = `${bell}<div style="flex:1;min-width:0"><h3 style="margin:0 0 4px">${title}</h3><div class="muted small" style="line-height:1.6">${text}</div><div class="row" style="margin-top:10px">${btns}</div></div>`;
  const redraw = () => { box.remove(); pushCard(el, where); };
  box.addEventListener('click', async e => {
    const b = e.target.closest('[data-p]'); if (!b) return;
    const act = b.dataset.p;
    if (act === 'later') { localStorage.setItem('pos_push_later', String(Date.now() + 30 * 864e5)); box.remove(); return; }
    busy(b, true);
    try {
      if (act === 'on') {
        const ok = await Push.turnOn();
        if (ok) toast(L('تمام! التنبيهات اتفعلت على الجهاز ده', 'Done! Alerts are on for this device'));
        else toast(L('محتاجين إذنك علشان نبعت التنبيهات', 'We need your permission to send alerts'), true);
      } else if (act === 'off') { await Push.turnOff(); toast(L('اتقفلت على الجهاز ده', 'Alerts are off on this device')); }
      else if (act === 'pause') { Push.info = await api('pushUnsubscribe', { pause: 1 }); toast(L('وقفناها على كل أجهزتك', 'Paused on all your devices')); }
      else if (act === 'resume') { Push.info = await api('pushUnsubscribe', { pause: 0 }); toast(L('رجعت تاني', 'Alerts are back on')); }
      else if (act === 'test') {
        const j = await api('pushTest', {}); Push.info = j;
        if (j.result.sent) toast(L('اتبعت! المفروض يوصل خلال ثواني', 'Sent! It should arrive in a few seconds'));
        else toast(L('التليفون مستلمش التنبيه. اقفل التنبيهات وفعلها تاني', 'Your phone did not take it. Turn alerts off and on again'), true);
      }
    } catch (err) { fail(err); }
    finally { busy(b, false); }
    redraw();
  });
  const after = where === 'home' ? $('.hello', el) : null;
  if (after) after.after(box); else el.prepend(box);
}

/* Settings: how many people have phone alerts on (a count only, never who) */
async function pushAdminCard(el) {
  let j; try { j = await get('pushStats'); } catch { return; }
  const box = document.createElement('div'); box.className = 'card'; box.id = 'pushStats'; box.style.marginTop = '16px';
  box.innerHTML = `<h3>${icon('bell')} ${L('التنبيهات على التليفون', 'Phone alerts')}</h3>` + (j.ready
    ? `<div class="row" style="gap:18px"><div><div class="num" style="font-size:26px;font-weight:700">${j.people} / ${j.staff}</div><div class="muted small">${L('موظف مفعل التنبيهات', 'people have alerts on')}</div></div>
       <div><div class="num" style="font-size:26px;font-weight:700">${j.devices}</div><div class="muted small">${L('جهاز', 'devices')}</div></div>
       <div><div class="num" style="font-size:26px;font-weight:700">${j.paused}</div><div class="muted small">${L('موقفينها مؤقتا', 'paused')}</div></div></div>
       ${j.configured ? '' : `<p class="muted small" style="margin-top:8px">${L('شغالة بمفاتيح تجربة على جهاز المطور. على السيرفر الحقيقي حط المفاتيح في config.php.', 'Running with test keys on a developer laptop. On the real server put the keys in config.php.')}</p>`}`
    : `<div class="chip warn" style="white-space:normal">${L('محتاجة مفاتيح VAPID في config.php على السيرفر. شغل: php api/tools/vapid_keys.php', 'Needs VAPID keys in config.php on the server. Run: php api/tools/vapid_keys.php')}</div>`);
  el.appendChild(box);
}

/* hook into the existing pages without changing them */
(() => {
  const home = App.pages.today, me = App.pages.me, settings = App.pages.settings, render = App.render;
  App.pages.today = async (el, arg) => { await home(el, arg); pushCard(el, 'home').catch(() => {}); };
  App.pages.me = async (el, arg) => { await me(el, arg); pushCard(el, 'me').catch(() => {}); };
  if (settings) App.pages.settings = async (el, arg) => { await settings(el, arg); pushAdminCard(el); };
  App.render = function () { render.apply(this, arguments); if (App.me) Push.sync(); };
  if ('serviceWorker' in navigator) navigator.serviceWorker.addEventListener('message', e => { const d = e.data || {}; if (d.type === 'pos-open' && /^#\/[\w\-/=&.%]*$/.test(d.link || '')) location.hash = d.link; });
})();
