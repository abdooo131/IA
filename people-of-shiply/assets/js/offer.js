/* People of Shiply · the job offer letter the candidate reads and answers online (offer.html#<key>). No sign in.
   The key stays in the address after the #, so it never reaches a server log or another site. Only its fingerprint is stored. */
'use strict';
const T = {
  en: { other: 'عربي', loading: 'Loading…', h1: 'Your job offer', hi: 'Hello {name}, we are happy to offer you a place with us.',
    expires: 'This offer is open until {date}.', accept: 'Accept the offer', decline: 'Decline', print: 'Print', sigLabel: 'Type your full name as your signature',
    sigNote: 'By typing your name and pressing confirm, you accept this offer as written above. We keep the time and the device you used with your answer.',
    confirm: 'Confirm and accept', cancel: 'Back', whyLabel: 'If you like, tell us why (optional)', confirmDecline: 'Decline the offer',
    acceptedT: 'Welcome to the family!', acceptedS: 'You accepted the offer on {date}. Our HR team will call you about your first day.',
    declinedT: 'Thank you for telling us', declinedS: 'You declined this offer. We wish you all the best, and our door stays open.',
    withdrawnT: 'This offer is no longer open', withdrawnS: 'This link is not active any more. If you were expecting it, please call our HR team.',
    expiredT: 'This offer has expired', expiredS: 'The time to answer has passed. If you still want the job, please call our HR team.',
    notFoundT: 'We could not find this offer', notFoundS: 'Please check that you opened the full link from your message.',
    e_missing_signature: 'Please type your full name', e_too_long: 'The text is too long', e_offer_expired: 'This offer has expired', e_offer_closed: 'This offer is no longer open',
    e_too_many: 'Too many tries. Please wait an hour and try again.', e_x: 'Something went wrong. Please try again.' },
  ar: { other: 'English', loading: 'بيحمل…', h1: 'عرض العمل بتاعك', hi: 'أهلا {name}، مبسوطين نعرض عليك تنضم لينا.',
    expires: 'العرض ده متاح لحد {date}.', accept: 'اقبل العرض', decline: 'اعتذر', print: 'اطبع', sigLabel: 'اكتب اسمك بالكامل كتوقيع',
    sigNote: 'لما تكتب اسمك وتدوس تأكيد، بتكون موافق على العرض زي ما هو مكتوب فوق. بنحتفظ بالوقت والجهاز اللي استخدمته مع ردك.',
    confirm: 'أكد واقبل', cancel: 'رجوع', whyLabel: 'لو حابب قولنا السبب (اختياري)', confirmDecline: 'اعتذر عن العرض',
    acceptedT: 'أهلا بيك في العيلة!', acceptedS: 'قبلت العرض يوم {date}. فريق الموارد البشرية هيكلمك بخصوص أول يوم.',
    declinedT: 'شكرا إنك قولتلنا', declinedS: 'اعتذرت عن العرض ده. بنتمنالك كل خير، وبابنا مفتوح دايما.',
    withdrawnT: 'العرض ده مبقاش متاح', withdrawnS: 'اللينك ده مبقاش شغال. لو كنت مستنيه كلم فريق الموارد البشرية.',
    expiredT: 'العرض ده خلص وقته', expiredS: 'وقت الرد عدى. لو لسه عايز الوظيفة كلم فريق الموارد البشرية.',
    notFoundT: 'مش لاقيين العرض ده', notFoundS: 'اتأكد إنك فتحت اللينك كامل من رسالتك.',
    e_missing_signature: 'اكتب اسمك بالكامل', e_too_long: 'الكلام طويل', e_offer_expired: 'العرض ده خلص وقته', e_offer_closed: 'العرض ده مبقاش متاح',
    e_too_many: 'محاولات كتير. استنى ساعة وجرب تاني.', e_x: 'حصلت مشكلة. جرب تاني.' },
};
const token = (location.hash || '').slice(1).replace(/[^A-Za-z0-9_-]/g, '').slice(0, 80);
let lang = /[?&]lang=ar/.test(location.search) ? 'ar' : 'en', data = null, mode = 'view', failed = null;
const $ = s => document.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const tr = (k, v = {}) => (T[lang][k] || T.en[k] || k).replace(/\{(\w+)\}/g, (_, x) => v[x] ?? '');

/* the letter comes from our own template, already escaped on the server; this keeps only plain document tags anyway */
const OK_TAGS = new Set(['P', 'DIV', 'SPAN', 'B', 'STRONG', 'I', 'EM', 'U', 'BR', 'HR', 'H1', 'H2', 'H3', 'H4', 'UL', 'OL', 'LI', 'TABLE', 'THEAD', 'TBODY', 'TR', 'TH', 'TD', 'SMALL', 'SECTION', 'BLOCKQUOTE']);
const OK_ATTR = new Set(['dir', 'lang', 'class', 'colspan', 'rowspan']);
function clean(html) {
  const doc = new DOMParser().parseFromString('<div>' + (html || '') + '</div>', 'text/html');
  const walk = n => [...n.children].forEach(c => {
    if (!OK_TAGS.has(c.tagName)) { if (['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'TEMPLATE'].includes(c.tagName)) c.remove(); else { c.replaceWith(...c.childNodes); } return walk(n); }
    [...c.attributes].forEach(a => { if (!OK_ATTR.has(a.name)) c.removeAttribute(a.name); });
    walk(c);
  });
  walk(doc.body.firstChild);
  return doc.body.firstChild.innerHTML;
}
async function call(a, body) {
  const r = await fetch('api/?a=' + a, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.assign({ token }, body || {})), credentials: 'same-origin' });
  const j = await r.json().catch(() => ({}));
  if (!j.ok) throw new Error(j.error || 'x');
  return j;
}
function stateCard(cls, ic, t, s) { return `<div class="card"><div class="state ${cls}"><div class="ic">${ic}</div><h2>${esc(t)}</h2><p class="note">${esc(s)}</p></div></div>`; }
function letterCard() {
  return `<div class="card letter"><div class="lhead"><img src="assets/brand/logo.png" alt="Shiply"><button class="ghost no-print" id="pr" type="button">${esc(tr('print'))}</button></div>${clean(data.html)}</div>`;
}
function paint() {
  document.documentElement.lang = lang; document.documentElement.dir = document.body.dir = lang === 'ar' ? 'rtl' : 'ltr';
  $('#lang').textContent = tr('other');
  $('#h1').textContent = tr('h1'); $('#sub').textContent = '';
  const m = $('#main');
  if (failed) {
    const k = failed === 'not_found' ? 'notFound' : null;
    m.innerHTML = k ? stateCard('', '?', tr(k + 'T'), tr(k + 'S')) : stateCard('', '!', tr('e_' + failed) || tr('e_x'), '');
    return;
  }
  if (!data) { m.innerHTML = `<div class="card"><div class="state note">${esc(tr('loading'))}</div></div>`; return; }
  const st = data.status;
  $('#sub').textContent = st === 'sent' ? tr('hi', { name: data.first_name }) : '';
  if (st === 'accepted') m.innerHTML = stateCard('ok', '✓', tr('acceptedT'), tr('acceptedS', { date: (data.accepted_at || '').slice(0, 10) })) + letterCard();
  else if (st === 'declined') m.innerHTML = stateCard('', '♡', tr('declinedT'), tr('declinedS'));
  else if (st === 'withdrawn') m.innerHTML = stateCard('', '!', tr('withdrawnT'), tr('withdrawnS'));
  else if (st === 'expired') m.innerHTML = stateCard('', '⌛', tr('expiredT'), tr('expiredS'));
  else {
    let box;
    if (mode === 'accept') box = `<form id="fa" novalidate><label><span>${esc(tr('sigLabel'))}</span><input name="signature" maxlength="150" autocomplete="name" required></label>
      <p class="note">${esc(tr('sigNote'))}</p><div class="btns"><button class="go" type="submit">${esc(tr('confirm'))}</button><button class="ghost" type="button" data-back>${esc(tr('cancel'))}</button></div><div class="err" id="err" role="alert"></div></form>`;
    else if (mode === 'decline') box = `<form id="fd" novalidate><label><span>${esc(tr('whyLabel'))}</span><textarea name="reason" maxlength="500"></textarea></label>
      <div class="btns"><button class="go" type="submit">${esc(tr('confirmDecline'))}</button><button class="ghost" type="button" data-back>${esc(tr('cancel'))}</button></div><div class="err" id="err" role="alert"></div></form>`;
    else box = `<p class="note">${esc(tr('expires', { date: data.expires_on }))}</p><div class="btns"><button class="go" type="button" id="ya">${esc(tr('accept'))}</button><button class="ghost" type="button" id="no">${esc(tr('decline'))}</button></div>`;
    m.innerHTML = letterCard() + `<div class="card no-print" id="answer">${box}</div>`;
    const go = x => { mode = x; paint(); const f = $('#answer input,#answer textarea'); if (f) f.focus(); };
    if ($('#ya')) { $('#ya').onclick = () => go('accept'); $('#no').onclick = () => go('decline'); }
    document.querySelectorAll('[data-back]').forEach(b => b.onclick = () => go('view'));
    const send = (f, body) => f.onsubmit = async ev => {
      ev.preventDefault(); const b = f.querySelector('.go'); b.disabled = true; $('#err').textContent = '';
      try { await call('offerAnswer', body()); mode = 'view'; await load(); window.scrollTo(0, 0); }
      catch (e) { $('#err').textContent = T[lang]['e_' + e.message] || tr('e_x'); b.disabled = false; }
    };
    if ($('#fa')) send($('#fa'), () => ({ act: 'accept', signature: $('#fa [name=signature]').value.trim() }));
    if ($('#fd')) send($('#fd'), () => ({ act: 'decline', reason: $('#fd [name=reason]').value.trim() }));
  }
  if ($('#pr')) $('#pr').onclick = () => window.print();
}
async function load() {
  if (!token) { failed = 'not_found'; return paint(); }
  try { data = await call('offerView'); failed = null; if (!/[?&]lang=/.test(location.search) && !paint.done) lang = data.lang === 'ar' ? 'ar' : 'en'; }
  catch (e) { failed = e.message === 'not_found' || e.message === 'too_many' ? e.message : 'x'; }
  paint.done = true; paint();
}
$('#lang').onclick = () => { lang = lang === 'ar' ? 'en' : 'ar'; paint(); };
paint(); load();
