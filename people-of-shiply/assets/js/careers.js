/* People of Shiply · the public careers page (careers.html): the openings HR put on it, and the apply form with a CV.
   No sign in. Nothing about any candidate is ever shown here. careers.html?job=<link key>&src=linkedin&lang=ar */
'use strict';
const T = {
  en: { h1: 'Work with <span>Shiply</span>', sub: 'We are a family that moves Egypt\'s parcels with care. Find a role that fits you and apply in two minutes.',
    loading: 'Loading…', back: '← All jobs', apply: 'Apply now', none: 'There are no open jobs on this page right now. Please check again soon.',
    name: 'Full name in English *', name_ar: 'Full name in Arabic', phone: 'Mobile number *', email: 'Email *', note: 'A short note about you', cv: 'Your CV *',
    cvHint: 'PDF or a clear photo, up to {mb} MB', send: 'Send my application', applyFor: 'Apply for this job',
    privacy: 'We use your details only for this job application. Only our HR team and the hiring manager see them.',
    done: 'Thank you, your application reached us!', doneSub: 'We will read it with care. If it is a good fit we will call you. Check your email for a short confirmation.',
    other: 'عربي', place: 'Place', dept: 'Team',
    e_missing_name: 'Please write your name', e_missing_phone: 'Please write your mobile number', e_missing_email: 'Please write your email', e_bad_phone: 'The mobile number is not valid',
    e_bad_email: 'The email is not valid', e_no_file: 'Please attach your CV', e_bad_file_type: 'The CV must be a PDF or a photo', e_file_too_big: 'The CV is too big. The most is {mb} MB',
    e_too_long: 'One of the fields is too long', e_too_many: 'Too many applications from this device. Try again in an hour.', e_form_expired: 'This page was open a long time. Refresh it and try again',
    e_too_fast: 'Please check your details and press send again', e_closed: 'This job is no longer open.', e_not_found: 'This job is not open any more.', e_x: 'Something went wrong. Please try again.' },
  ar: { h1: 'اشتغل مع <span>شيبلي</span>', sub: 'إحنا عيلة بتوصل شحنات مصر باهتمام. لاقي الوظيفة اللي تناسبك وقدّم في دقيقتين.',
    loading: 'بيحمل…', back: '→ كل الوظايف', apply: 'قدّم دلوقتي', none: 'مفيش وظايف مفتوحة هنا دلوقتي. بص تاني قريب.',
    name: 'الاسم بالكامل بالإنجليزي *', name_ar: 'الاسم بالكامل بالعربي', phone: 'رقم الموبايل *', email: 'الإيميل *', note: 'كلمتين عنك', cv: 'السيرة الذاتية *',
    cvHint: 'PDF أو صورة واضحة، لحد {mb} ميجا', send: 'ابعت طلبي', applyFor: 'قدّم على الوظيفة دي',
    privacy: 'بنستخدم بياناتك بس علشان طلب الوظيفة ده. بيشوفها فريق الموارد البشرية ومدير التعيين بس.',
    done: 'شكرا، طلبك وصلنا!', doneSub: 'هنقراه باهتمام، ولو مناسب هنكلمك. هيوصلك إيميل قصير بالتأكيد.',
    other: 'English', place: 'المكان', dept: 'الفريق',
    e_missing_name: 'اكتب اسمك', e_missing_phone: 'اكتب رقم موبايلك', e_missing_email: 'اكتب إيميلك', e_bad_phone: 'رقم الموبايل مش صحيح', e_bad_email: 'الإيميل مش صحيح',
    e_no_file: 'ارفع السيرة الذاتية', e_bad_file_type: 'السيرة الذاتية لازم PDF أو صورة', e_file_too_big: 'الملف كبير. الحد {mb} ميجا', e_too_long: 'في خانة مكتوب فيها كلام كتير',
    e_too_many: 'وصلنا طلبات كتير من نفس الجهاز. جرب تاني بعد ساعة.', e_form_expired: 'الصفحة فتحت من وقت طويل. حدثها وجرب تاني', e_too_fast: 'راجع بياناتك ودوس ابعت تاني',
    e_closed: 'الوظيفة دي اتقفلت.', e_not_found: 'الوظيفة دي مبقتش مفتوحة.', e_x: 'حصلت مشكلة. جرب تاني.' },
};
const Q = new URLSearchParams(location.search);
let lang = Q.get('lang') === 'ar' ? 'ar' : 'en';
const job = (Q.get('job') || '').replace(/[^a-f0-9]/g, '').slice(0, 20);
const src = (Q.get('src') || '').toLowerCase().replace(/[^a-z0-9_]/g, '').slice(0, 30);
let data = null, sent = false;
const $ = s => document.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const tr = k => (T[lang][k] || k).replace('{mb}', data ? data.cv_max_mb : 5);
const pick = (en, ar) => lang === 'ar' ? (ar || en) : (en || ar);
function link(slug) { const p = new URLSearchParams(); p.set('job', slug); if (src) p.set('src', src); if (lang === 'ar') p.set('lang', 'ar'); return 'careers.html?' + p.toString(); }
function listLink() { const p = new URLSearchParams(); if (src) p.set('src', src); if (lang === 'ar') p.set('lang', 'ar'); const q = p.toString(); return 'careers.html' + (q ? '?' + q : ''); }

function paint() {
  document.documentElement.lang = lang; document.documentElement.dir = document.body.dir = lang === 'ar' ? 'rtl' : 'ltr';
  document.querySelectorAll('[data-t]').forEach(e => e.innerHTML = tr(e.dataset.t));
  $('#lang').textContent = tr('other');
  $('#back').href = listLink(); $('#back').classList.toggle('hidden', !job);
  if (!data) return;
  if (job && data.opening) { $('#h1').textContent = pick(data.opening.title, data.opening.title_ar); $('#sub').textContent = metaText(data.opening); }
  if (sent) return;
  if (job) renderJob(); else renderList();
}
function metaText(o) { return [pick(o.department, o.department_ar), o.location].filter(Boolean).join(' · '); }
function renderList() {
  const L = data.openings;
  $('#main').innerHTML = L.length ? L.map(o => `<div class="card job"><h2>${esc(pick(o.title, o.title_ar))}</h2><div class="meta">${o.department ? `<span>${esc(tr('dept'))}: ${esc(pick(o.department, o.department_ar))}</span>` : ''}${o.location ? `<span>${esc(tr('place'))}: ${esc(o.location)}</span>` : ''}</div>
    ${pick(o.about, o.about_ar) ? `<p class="about">${esc(pick(o.about, o.about_ar).slice(0, 260))}${pick(o.about, o.about_ar).length > 260 ? '…' : ''}</p>` : ''}<a class="go" href="${esc(link(o.job))}">${esc(tr('apply'))}</a></div>`).join('')
    : `<div class="card"><div class="empty">${esc(tr('none'))}</div></div>`;
}
function renderJob() {
  const o = data.opening, keep = {};
  document.querySelectorAll('#f [name]').forEach(i => { if (i.type !== 'file') keep[i.name] = i.value; });
  const v = k => esc(keep[k] || '');
  $('#main').innerHTML = `<div class="card job">${pick(o.about, o.about_ar) ? `<p class="about" style="margin-top:0">${esc(pick(o.about, o.about_ar))}</p>` : ''}</div>
  <div class="card"><h2 style="margin-top:0">${esc(tr('applyFor'))}</h2>
    <form id="f" novalidate><div class="grid">
      <label><span>${esc(tr('name'))}</span><input name="name" required maxlength="150" autocomplete="name" value="${v('name')}"></label>
      <label><span>${esc(tr('name_ar'))}</span><input name="name_ar" maxlength="150" dir="rtl" value="${v('name_ar')}"></label>
      <label><span>${esc(tr('phone'))}</span><input name="phone" required dir="ltr" inputmode="tel" maxlength="20" autocomplete="tel" placeholder="01xxxxxxxxx" value="${v('phone')}"></label>
      <label><span>${esc(tr('email'))}</span><input name="email" type="email" required dir="ltr" maxlength="190" autocomplete="email" value="${v('email')}"></label>
      <label class="full"><span>${esc(tr('note'))}</span><textarea name="note" maxlength="1000">${v('note')}</textarea></label>
      <label class="full"><span>${esc(tr('cv'))} <small>${esc(tr('cvHint'))}</small></span><input name="file" type="file" required accept="application/pdf,image/jpeg,image/png,image/webp"></label>
      <div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    </div>
    <button class="go" type="submit">${esc(tr('send'))}</button>
    <div class="err" id="err" role="alert"></div>
    <div class="note">${esc(tr('privacy'))}</div></form></div>`;
  $('#f').onsubmit = submit;
}
async function submit(ev) {
  ev.preventDefault();
  const f = ev.target, btn = f.querySelector('button.go'), err = $('#err');
  const fd = new FormData(f), say = k => { err.textContent = tr('e_' + k) || tr('e_x'); };
  fd.set('phone', String(fd.get('phone') || '').replace(/[٠-٩]/g, d => d.charCodeAt(0) - 0x660));
  err.textContent = '';
  if (!String(fd.get('name')).trim()) return say('missing_name');
  if (!String(fd.get('phone')).trim()) return say('missing_phone');
  if (!String(fd.get('email')).trim()) return say('missing_email');
  const file = f.querySelector('[name=file]').files[0];
  if (!file) return say('no_file');
  if (file.size > data.cv_max_mb * 1024 * 1024) return say('file_too_big');
  fd.set('job', job); fd.set('lang', lang); fd.set('token', data.token); if (src) fd.set('src', src);
  btn.disabled = true;
  try {
    const r = await fetch('api/?a=careersApply', { method: 'POST', body: fd, credentials: 'same-origin' });
    const j = await r.json().catch(() => ({}));
    if (!j.ok) throw new Error(j.error || 'x');
    sent = true;
    $('#main').innerHTML = `<div class="card"><div class="done"><div class="ok">✓</div><h2>${esc(tr('done'))}</h2><p class="note">${esc(tr('doneSub'))}</p><a class="go" href="${esc(listLink())}">${esc(tr('back'))}</a></div></div>`;
    window.scrollTo(0, 0);
  } catch (e) {
    say(T[lang]['e_' + e.message] ? e.message : 'x'); btn.disabled = false;
    if (e.message === 'form_expired') load(true);
  }
}
async function load(quiet) {
  try {
    const r = await fetch('api/?a=careers' + (job ? '&job=' + job : ''), { credentials: 'same-origin' });
    const j = await r.json();
    if (!j.ok) throw new Error(j.error || 'x');
    data = j;
    if (!quiet) paint();
  } catch (e) {
    $('#main').innerHTML = `<div class="card"><div class="empty">${esc(tr(e.message === 'not_found' ? 'e_not_found' : 'e_x'))}</div><div style="text-align:center"><a class="go" href="${esc(listLink().replace(/job=[^&]*&?/, ''))}">${esc(tr('back'))}</a></div></div>`;
  }
}
$('#lang').onclick = () => { lang = lang === 'ar' ? 'en' : 'ar'; const p = new URLSearchParams(location.search); if (lang === 'ar') p.set('lang', 'ar'); else p.delete('lang'); history.replaceState(null, '', 'careers.html' + (p.toString() ? '?' + p.toString() : '')); paint(); };
paint(); load();
