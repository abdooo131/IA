/* People of Shiply · public join page (join.html) */
'use strict';
const T = {
  ar: { h1: 'اشحن مع <span>Shiply</span>', sub: 'سيب بياناتك وفريق المبيعات هيكلمك خلال يوم عمل بعرض أسعار مناسب لحجم شحناتك.',
    perks: '<span><b>✓</b> توصيل في اليوم التالي</span><span><b>✓</b> تحصيل عند الاستلام</span><span><b>✓</b> متابعة كل شحنة</span>',
    company: 'اسم الشركة أو المتجر *', name: 'اسمك *', phone: 'رقم الموبايل *', email: 'الإيميل', city: 'المدينة', type: 'نوع النشاط', vol: 'عدد الشحنات في الشهر',
    volPick: 'اختار', msg: 'عايز تقولنا حاجة؟', send: 'ابعت', privacy: 'بنستخدم بياناتك بس علشان نتواصل معاك بخصوص طلبك.',
    consent: 'موافق إن فريق مبيعات شيبلي يتواصل معايا بالتليفون أو الإيميل أو واتساب بخصوص الطلب ده، ويحتفظ ببياناتي لده بس. *', e_missing_consent: 'علم على الموافقة علشان نقدر نكلمك',
    e_too_fast: 'راجع بياناتك ودوس ابعت تاني', e_form_expired: 'الصفحة فتحت من وقت طويل. حدثها وجرب تاني',
    done: 'وصلتنا بياناتك!', doneSub: 'حد من فريق المبيعات هيكلمك قريب.', e_missing_company: 'اكتب اسم الشركة', e_missing_name: 'اكتب اسمك',
    e_bad_phone: 'رقم الموبايل مش صحيح', e_bad_email: 'الإيميل مش صحيح', e_too_many: 'وصلنا طلبات كتير من نفس الجهاز. جرب تاني بعد ساعة.', e_closed: 'الفورم مقفول دلوقتي.', e_x: 'حصلت مشكلة. جرب تاني.', other: 'English' },
  en: { h1: 'Ship with <span>Shiply</span>', sub: 'Leave your details and our sales team will call you within one working day with prices that fit your volume.',
    perks: '<span><b>✓</b> Next day delivery</span><span><b>✓</b> Cash on delivery</span><span><b>✓</b> Tracking for every shipment</span>',
    company: 'Company or store name *', name: 'Your name *', phone: 'Mobile number *', email: 'Email', city: 'City', type: 'Business type', vol: 'Shipments a month',
    volPick: 'Choose', msg: 'Anything else we should know?', send: 'Send', privacy: 'We use your details only to contact you about this request.',
    consent: 'I agree that the Shiply sales team may contact me by phone, email or WhatsApp about this request and keep my details for that purpose only. *', e_missing_consent: 'Please tick the consent box so we can contact you',
    e_too_fast: 'Please check your details and press send again', e_form_expired: 'This page has been open a long time. Refresh it and try again',
    done: 'We got your details!', doneSub: 'Someone from our sales team will call you soon.', e_missing_company: 'Please enter the company name', e_missing_name: 'Please enter your name',
    e_bad_phone: 'The mobile number is not valid', e_bad_email: 'The email is not valid', e_too_many: 'Too many requests from this device. Try again in an hour.', e_closed: 'The form is closed right now.', e_x: 'Something went wrong. Please try again.', other: 'عربي' },
};
let lang = new URLSearchParams(location.search).get('lang') === 'ar' ? 'ar' : 'en';
const $ = s => document.querySelector(s);
function paint() {
  document.documentElement.lang = lang; document.documentElement.dir = document.body.dir = lang === 'ar' ? 'rtl' : 'ltr';
  document.querySelectorAll('[data-t]').forEach(e => e.innerHTML = T[lang][e.dataset.t]);
  $('#lang').textContent = T[lang].other;
}
$('#lang').onclick = () => { lang = lang === 'ar' ? 'en' : 'ar'; paint(); };
paint();
// a signed time stamp from the server: a form sent within seconds of opening is a robot
async function getToken() { try { const r = await fetch('api/?a=leadForm'); const j = await r.json(); $('#tok').value = j.token || ''; } catch (e) { } }
getToken();
$('#f').onsubmit = async ev => {
  ev.preventDefault();
  const f = ev.target, btn = f.querySelector('button.go'), data = Object.fromEntries(new FormData(f));
  data.phone = (data.phone || '').replace(/[٠-٩]/g, d => d.charCodeAt(0) - 0x660).replace(/[^\d+ ]/g, '');
  $('#err').textContent = '';
  if (!data.company.trim()) return $('#err').textContent = T[lang].e_missing_company;
  if (!data.contact_name.trim()) return $('#err').textContent = T[lang].e_missing_name;
  if (!data.consent) return $('#err').textContent = T[lang].e_missing_consent;
  btn.disabled = true;
  try {
    const r = await fetch('api/?a=leadPublic', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
    const j = await r.json().catch(() => ({}));
    if (!j.ok) throw new Error(j.error || 'x');
    $('#card').innerHTML = `<div class="done"><div class="ok">✓</div><h2>${T[lang].done}</h2><p class="note">${T[lang].doneSub}</p></div>`;
  } catch (e) { $('#err').textContent = T[lang]['e_' + e.message] || T[lang].e_x; btn.disabled = false; if (e.message === 'form_expired') getToken(); }
};
