/* People of Shiply · offer and contract builder, inside the app.
   One deal = one set of prices and terms. The offer deck and the contract are two views of the same data, so they can
   never disagree. Key terms (S.k) are written once and filled into the offer's terms slide, the contract clauses and
   the annex. Opened from the deal at #/deals/ID/offer and #/deals/ID/contract, and the company standard at
   #/deals/standard. Slides and contract pages are drawn inside shadow roots with assets/builder-slides.css, so the
   app's styles never change a slide (the PDF and the presentation look exactly as before) and the slide styles never
   change the app. Everything here is inside one function: its helpers (L, esc, money...) do not touch the app's own. */
(function () {
'use strict';
const AS = 'sales/assets/';                       // slide backgrounds and the Shiply marks
const T = (en, ar) => App.lang === 'en' ? en : (ar || en); // the reader's language, for the editor around the slides
/* Arabic for the editor's labels and hints (the slides themselves follow the offer's own language). */
const UI_AR = {
  'Client & language': 'العميل واللغة', 'Client & offer': 'العميل والعرض', 'Delivery prices': 'أسعار التوصيل', 'Size fees': 'رسوم الحجم', 'Light bulky shipments': 'الشحنات الخفيفة كبيرة الحجم',
  'Zones & coverage': 'المناطق والتغطية', 'Remote areas': 'المناطق البعيدة', 'COD fees': 'رسوم التحصيل', 'Value added services': 'خدمات إضافية', 'Insurance': 'التأمين',
  'Terms & conditions': 'الشروط والأحكام', 'Services intro slide': 'شريحة تعريف الخدمات', 'Closing & contact': 'الختام وبيانات التواصل', 'Cover & slide list': 'الغلاف وقائمة الشرايح',
  'Agreement details': 'بيانات الاتفاقية', 'First party: Shiply': 'الطرف الأول: شيبلي', 'Second party: Client': 'الطرف التاني: العميل', 'Clauses': 'البنود', 'Annexes & signatures': 'الملاحق والتوقيعات',
  'Key terms (offer and contract)': 'الشروط الأساسية (للعرض والعقد)',
  'Account manager': 'مدير الحساب', 'Address': 'العنوان', 'Annual increase %': 'الزيادة السنوية %', 'Area': 'المنطقة', 'Areas': 'المناطق', 'COD transfer cycle': 'دورة تحويل التحصيل',
  'Case': 'حالة التعويض', 'City': 'المدينة', 'Clause title': 'عنوان البند', 'Client company name': 'اسم الشركة العميلة', 'Commercial register no.': 'رقم السجل التجاري', 'Contract duration': 'مدة العقد',
  'Contract start': 'بداية العقد', 'Cost % of value': 'التكلفة % من القيمة', 'Coverage': 'التغطية', 'Currency': 'العملة', 'Days to object to a statement': 'أيام الاعتراض على كشف الحساب',
  'Delivery attempts': 'محاولات التسليم', 'Dimensions (cm)': 'الأبعاد (سم)', 'Drop off zone fee per order': 'رسوم منطقة التسليم لكل شحنة', 'Effective line': 'سطر تاريخ السريان',
  'Email': 'الإيميل', 'Explanation': 'الشرح', 'Extra fee': 'رسوم إضافية', 'Fee': 'الرسوم', 'Footer date': 'تاريخ الفوتر', 'Headline': 'العنوان', 'Invoice payment (days)': 'سداد الفاتورة (أيام)',
  'Item': 'البند', 'Kilograms included in the price': 'الكيلوجرامات اللي في السعر', 'Light bulky extra per order': 'زيادة الشحنة الخفيفة كبيرة الحجم لكل شحنة', 'Max': 'أقصى', 'Max COD per shipment (EGP)': 'أقصى تحصيل للشحنة (جنيه)',
  'Max compensation': 'أقصى تعويض', 'Max liability for a lost shipment (EGP)': 'أقصى مسؤولية عن شحنة ضايعة (جنيه)', 'Message': 'الرسالة', 'Min': 'أدنى', 'Note': 'ملاحظة', 'Note under table': 'ملاحظة تحت الجدول',
  'Notice period (days)': 'مدة الإخطار (أيام)', 'Offer title': 'عنوان العرض', 'Phone': 'التليفون', 'Plan': 'الباقة', 'Prevailing language': 'اللغة المعتمدة', 'Price': 'السعر', 'Represented by': 'يمثلها',
  'Role': 'الوظيفة', 'Service': 'الخدمة', 'Signing date': 'تاريخ التوقيع', 'Size': 'الحجم', 'Tax card no.': 'رقم البطاقة الضريبية', 'Tax note': 'ملاحظة الضريبة', 'Term': 'الشرط', 'Text': 'النص', 'Title': 'العنوان',
  'Unit': 'الوحدة', 'VAT %': 'الضريبة %', 'Volumetric divisor': 'معامل الوزن الحجمي', 'Website': 'الموقع', 'Year': 'السنة', 'Zone name': 'اسم المنطقة', 'Zones': 'المناطق',
  'Shiply legal name': 'اسم شيبلي القانوني', 'Client legal name': 'اسم العميل القانوني',
  'Add COD row': 'ضيف صف تحصيل', 'Add area': 'ضيف منطقة', 'Add clause': 'ضيف بند', 'Add item': 'ضيف عنصر', 'Add plan': 'ضيف باقة', 'Add service': 'ضيف خدمة', 'Add size': 'ضيف حجم', 'Add term': 'ضيف شرط', 'Add zone': 'ضيف منطقة',
  'Price per order for each zone. The first row is highlighted as the hero price. Zones are edited in section 5.': 'السعر لكل شحنة في كل منطقة. أول صف بيظهر كسعر أساسي مميز. المناطق بتتعدل في القسم 5.',
  'Fee 0 shows as Free.': 'الرسوم صفر بتظهر "مجانا".', 'The slide shows every delivery price plus this extra amount.': 'الشريحة بتعرض كل سعر توصيل مضاف عليه المبلغ ده.',
  'Adding or removing a zone adds or removes its price column.': 'لما تضيف أو تشيل منطقة، عمود سعرها بيتضاف أو يتشال.', 'Turn slides on or off.': 'شغل أو اقفل الشرايح.',
  'Empty fields print as blank lines to fill by hand.': 'الخانات الفاضية بتتطبع سطور فاضية تتملى بالإيد.',
  'Start date, duration, notice, payment days, attempts and liability are key terms: edit them in section K, shared with the offer.': 'تاريخ البداية والمدة والإخطار وأيام السداد والمحاولات والمسؤولية شروط أساسية: عدلها في القسم K، وهي نفسها اللي في العرض.',
  'Annex 1 takes its prices and the commercial terms list from the offer, so both always match. Switch to Offer to edit them.': 'ملحق 1 بياخد الأسعار وقائمة الشروط التجارية من العرض، فدايما بيبقوا زي بعض. روح للعرض علشان تعدلهم.',
  "These numbers are written once and fill both the offer's terms slide and the contract. Changing one here changes both.": 'الأرقام دي بتتكتب مرة واحدة وبتملى شريحة الشروط في العرض والعقد مع بعض. لو غيرت رقم هنا بيتغير في الاتنين.',
};
const U = s => { if (App.lang === 'en') return s; const ar = / \(AR\)$/.test(s); const b = ar ? s.slice(0, -5) : s; return (UI_AR[b] || b) + (ar ? ' (عربي)' : ''); };
const NAMES = { cover: 'Cover', about: 'Services', delivery: 'Delivery offer', sizes: 'Size fees', bulky: 'Light bulky', zones: 'Zone coverage', remote: 'Remote areas', cod: 'COD fees', extras: 'Value added', insurance: 'Insurance', terms: 'Terms', closing: 'Closing' };
const SLIDE_AR = { cover: 'الغلاف', about: 'الخدمات', delivery: 'عرض التوصيل', sizes: 'رسوم الحجم', bulky: 'الشحنات كبيرة الحجم', zones: 'تغطية المناطق', remote: 'المناطق البعيدة', cod: 'رسوم التحصيل', extras: 'خدمات إضافية', insurance: 'التأمين', terms: 'الشروط', closing: 'الختام' };
const slideName = k => T(NAMES[k], SLIDE_AR[k]);

/* ---------------- state ---------------- */
let S = null;              // the deal (or the standard) being edited
let STD = null;            // the company standard this deal is compared with
let DEAL = null;           // the deal from the server, or null when the standard is open
let EDIT_STANDARD = false, readOnly = false;
let rootEl = null, openKey = null, form = null, deckBox = null;
let saveT = 0, dirty = false, saving = null;
const $id = id => rootEl ? rootEl.querySelector('#' + id) : null;

/* ---------------- saving: automatic, a moment after each change ---------------- */
function persist() {
  if (readOnly) return;
  dirty = true; setSave(T('Saving…', 'بيتحفظ…'));
  clearTimeout(saveT); saveT = setTimeout(saveNow, 900);
  showStd();
}
function saveNow() {
  clearTimeout(saveT);
  if (!dirty || readOnly || !S) return saving || Promise.resolve();
  dirty = false;
  const data = JSON.parse(JSON.stringify(S)), action = EDIT_STANDARD ? 'salesStandardSave' : 'dealSave', body = EDIT_STANDARD ? { data } : { id: DEAL.id, data };
  saving = (saving || Promise.resolve()).catch(() => { }).then(() => api(action, body))
    .then(() => setSave(T('Saved', 'اتحفظ') + ' ' + new Date().toLocaleTimeString(App.lang === 'en' ? 'en-GB' : 'ar-EG-u-nu-latn', { hour: '2-digit', minute: '2-digit' })),
      e => { dirty = true; setSave(T('Not saved: ', 'متحفظش: ') + errMsg(e.code) + T('. Your changes stay on this page; try again.', '. تعديلاتك لسه في الصفحة؛ جرب تاني.'), true); });
  return saving;
}
function setSave(t, bad) { const el = $id('bSave'); if (!el) return; el.textContent = t; el.classList.toggle('bad', !!bad); }
window.addEventListener('beforeunload', () => {
  if (!dirty || readOnly || !S) return;
  try { fetch('api/?a=' + (EDIT_STANDARD ? 'salesStandardSave' : 'dealSave'), { method: 'POST', keepalive: true, credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF': App.csrf }, body: JSON.stringify(EDIT_STANDARD ? { data: S } : { id: DEAL.id, data: S }) }); } catch (e) { }
});

/* ---------------- shadow roots: the slides' own styles ---------------- */
let CSS = null;
async function ensureCss() {
  if (CSS === null) CSS = await fetch('assets/builder-slides.css', { credentials: 'same-origin' }).then(r => r.text());
  if (!document.getElementById('bldFonts')) { // the offer's own fonts (League Spartan for titles, Cairo for Arabic)
    const l = document.createElement('link'); l.id = 'bldFonts'; l.rel = 'stylesheet';
    l.href = 'https://fonts.googleapis.com/css2?family=League+Spartan:wght@500;600;700;800&family=Cairo:wght@400;600;700;800&display=swap';
    document.head.appendChild(l);
  }
}
/** A host element with a shadow root holding the slide styles; returns the box to draw into. */
function shadowBox(host, cls) {
  const sr = host.shadowRoot || host.attachShadow({ mode: 'open' });
  sr.innerHTML = `<style>${CSS}</style><div class="${cls || ''}"></div>`;
  return sr.lastElementChild;
}
let measureBox = null;
function measurer() { // contract pages are filled by measuring real A4 pages off screen
  if (measureBox && measureBox.isConnected) return measureBox;
  const h = document.createElement('div'); h.id = 'bldMeasure'; h.setAttribute('aria-hidden', 'true');
  h.style.cssText = 'position:absolute;left:-20000px;top:0;visibility:hidden;width:794px';
  document.body.appendChild(h);
  return (measureBox = shadowBox(h));
}

/* ================= contract pages ================= */
function contractDefaults() {
  return {
    no: '',
    date: '15 December 2026', dateAr: '15 ديسمبر 2026',
    city: 'Cairo', cityAr: 'القاهرة',
    prevail: 'Arabic', prevailAr: 'العربي',
    shiply: { name: '', cr: '', tax: '', address: '', rep: '', title: '' },
    party: { name: '', cr: '', tax: '', address: '', rep: '', title: '', email: '', phone: '' },
    annexPrices: true, annexZones: true, signatures: true,
    clauses: [
      { tEn: 'Subject of the agreement', tAr: 'موضوع الاتفاقية',
        en: 'Shiply shall provide the Client with last mile delivery services, including door to door delivery, returns, pickups from the Client\'s customers, exchanges and cash collection on delivery, across the zones listed in Annex 1, in accordance with the prices and conditions of this Agreement.',
        ar: 'تلتزم شيبلي بتقديم خدمات التوصيل للعميل، وتشمل التسليم من الباب للباب والمرتجعات واستلام الشحنات من عملاء العميل والاستبدال وتحصيل المبالغ عند التسليم، في المناطق الموضحة في الملحق رقم (1)، وفقًا للأسعار والشروط الواردة في هذه الاتفاقية.' },
      { tEn: 'Term', tAr: 'مدة الاتفاقية',
        en: 'This Agreement starts on {{start}} for a period of {{duration}}. It renews automatically for similar periods unless either party notifies the other in writing, at least {{notice}} days before the end of the current period, that it does not wish to renew.',
        ar: 'تبدأ هذه الاتفاقية اعتبارًا من {{start}} لمدة {{duration}}، وتتجدد تلقائيًا لمدد مماثلة ما لم يخطر أحد الطرفين الآخر كتابيًا برغبته في عدم التجديد قبل انتهاء المدة السارية بـ {{notice}} يومًا على الأقل.' },
      { tEn: 'Prices', tAr: 'الأسعار',
        en: 'The Client shall pay the service fees set out in Annex 1. All prices are in Egyptian pounds and exclude {{vat}}% VAT. The commercial terms in Annex 1 form part of this Agreement, including the annual price increase of {{increase}}% or the annual CPI inflation rate declared by the Central Bank of Egypt, whichever is higher, applied every January.',
        ar: 'يلتزم العميل بسداد رسوم الخدمات الموضحة في الملحق رقم (1). جميع الأسعار بالجنيه المصري وغير شاملة ضريبة القيمة المضافة {{vat}}%. وتعتبر الشروط التجارية الواردة في الملحق رقم (1) جزءًا من هذه الاتفاقية، ومنها الزيادة السنوية للأسعار بنسبة {{increase}}% أو بنسبة التضخم السنوي المعلن من البنك المركزي المصري، أيهما أعلى، وتطبق في شهر يناير من كل عام.' },
      { tEn: 'Client obligations', tAr: 'التزامات العميل',
        en: 'The Client shall: (a) provide complete and accurate shipment and recipient data; (b) package shipments properly for transport; (c) have shipments ready at the agreed pickup time; (d) not hand over any prohibited or illegal items; and (e) declare the correct value of each shipment.',
        ar: 'يلتزم العميل بما يلي: (أ) تقديم بيانات كاملة وصحيحة للشحنة والمستلم، (ب) تغليف الشحنات بشكل مناسب للنقل، (ج) تجهيز الشحنات في موعد الاستلام المتفق عليه، (د) عدم تسليم أي مواد محظورة أو مخالفة للقانون، (هـ) الإقرار بالقيمة الصحيحة لكل شحنة.' },
      { tEn: 'Shiply obligations', tAr: 'التزامات شيبلي',
        en: 'Shiply shall: (a) pick up and deliver shipments with due care; (b) make up to {{attempts}} delivery attempts per shipment; (c) give the Client access to shipment tracking; and (d) return undelivered shipments to the Client.',
        ar: 'تلتزم شيبلي بما يلي: (أ) استلام الشحنات وتوصيلها بالعناية الواجبة، (ب) القيام بعدد {{attempts}} محاولات تسليم كحد أقصى لكل شحنة، (ج) إتاحة تتبع الشحنات للعميل، (د) إرجاع الشحنات التي لم يتم تسليمها إلى العميل.' },
      { tEn: 'Cash collection and settlement', tAr: 'التحصيل والتسوية',
        en: 'Shiply collects the cash on delivery amounts on behalf of the Client and transfers them to the Client\'s bank account {{cycle}}, after deducting the fees due, together with a statement of account. The Client may object to a statement in writing within {{objectionDays}} days of receiving it; otherwise the statement is considered accepted.',
        ar: 'تقوم شيبلي بتحصيل المبالغ عند التسليم نيابة عن العميل وتحويلها إلى الحساب البنكي للعميل {{cycle}} بعد خصم الرسوم المستحقة، مع كشف حساب. ويحق للعميل الاعتراض كتابيًا على أي كشف حساب خلال {{objectionDays}} أيام من استلامه، وإلا اعتبر الكشف مقبولًا.' },
      { tEn: 'Invoices and payment', tAr: 'الفواتير والسداد',
        en: 'Where the collected amounts do not cover the fees due, Shiply issues an invoice that the Client shall pay within {{paymentDays}} days of its date.',
        ar: 'في حال عدم كفاية المبالغ المحصلة لتغطية الرسوم المستحقة، تصدر شيبلي فاتورة يلتزم العميل بسدادها خلال {{paymentDays}} يومًا من تاريخها.' },
      { tEn: 'Liability', tAr: 'المسؤولية',
        en: 'Shiply\'s liability for a lost shipment is limited to its declared value, up to a maximum of EGP {{lostCap}} per shipment. Damage is compensated under the insurance plan chosen by the Client, if any. Shiply is not liable for loss or damage caused by poor packaging, incorrect data, prohibited items or force majeure.',
        ar: 'تقتصر مسؤولية شيبلي في حالة فقد الشحنة على قيمتها المعلنة بحد أقصى {{lostCap}} جنيه لكل شحنة، ويتم التعويض عن التلف وفقًا لباقة التأمين التي يختارها العميل إن وجدت. ولا تتحمل شيبلي مسؤولية الفقد أو التلف الناتج عن سوء التغليف أو خطأ البيانات أو المواد المحظورة أو القوة القاهرة.' },
      { tEn: 'Confidentiality and data', tAr: 'السرية وحماية البيانات',
        en: 'Each party shall keep the other party\'s information confidential. Shiply uses the data of the Client\'s customers only to deliver shipments and shall not share it with third parties.',
        ar: 'يلتزم كل طرف بالحفاظ على سرية معلومات الطرف الآخر، وتستخدم شيبلي بيانات عملاء العميل لغرض توصيل الشحنات فقط ولا تشاركها مع أي طرف ثالث.' },
      { tEn: 'Termination', tAr: 'إنهاء الاتفاقية',
        en: 'Either party may terminate this Agreement by giving {{notice}} days written notice. Either party may terminate immediately if the other party commits a material breach and does not remedy it within 15 days of written notice. All balances between the parties are settled on termination.',
        ar: 'يحق لأي من الطرفين إنهاء هذه الاتفاقية بإخطار كتابي قبلها بـ {{notice}} يومًا، كما يحق لأي طرف إنهاؤها فورًا إذا أخل الطرف الآخر إخلالًا جوهريًا بالتزاماته ولم يعالجه خلال 15 يومًا من إخطاره كتابيًا. وتتم تسوية جميع الأرصدة المستحقة بين الطرفين عند الإنهاء.' },
      { tEn: 'Force majeure', tAr: 'القوة القاهرة',
        en: 'Neither party is liable for delay or failure caused by events beyond its reasonable control, such as natural disasters, government decisions, strikes or road closures.',
        ar: 'لا يتحمل أي من الطرفين مسؤولية التأخير أو عدم التنفيذ الناتج عن ظروف خارجة عن إرادته، مثل الكوارث الطبيعية أو القرارات الحكومية أو الإضرابات أو غلق الطرق.' },
      { tEn: 'Governing law and disputes', tAr: 'القانون الواجب التطبيق وتسوية النزاعات',
        en: 'This Agreement is governed by the laws of the Arab Republic of Egypt. The parties shall first try to settle any dispute amicably; failing that, the courts of {{city}} have jurisdiction.',
        ar: 'تخضع هذه الاتفاقية لقوانين جمهورية مصر العربية، ويسعى الطرفان أولًا لتسوية أي نزاع وديًا، وفي حال تعذر ذلك تختص محاكم {{city}} بالفصل فيه.' },
      { tEn: 'General provisions', tAr: 'أحكام عامة',
        en: 'The annexes form an integral part of this Agreement. This Agreement is made in two original copies, one for each party. If the Arabic and English texts differ, the {{prevail}} text prevails.',
        ar: 'تعتبر الملاحق جزءًا لا يتجزأ من هذه الاتفاقية، وقد حررت من نسختين أصليتين بيد كل طرف نسخة. وفي حال وجود اختلاف بين النصين العربي والإنجليزي يُعتد بالنص {{prevail}}.' }
    ]
  };
}

/* ---------- text helpers ---------- */
const BLANK = '<span class="blank"></span>';
function fillVars(text, ar) {
  return esc(text).replace(/\{\{(\w+)\}\}/g, (_, k) => {
    const C = (S.k && k in S.k) ? S.k : S.contract;
    let v = ar && C[k + 'Ar'] !== undefined ? C[k + 'Ar'] : C[k];
    if (v === undefined || v === '') return BLANK;
    if (typeof v === 'number') v = v.toLocaleString('en-US');
    return `<b>${esc(v)}</b>`;
  });
}
const val = v => (v === '' || v == null) ? BLANK : esc(v);

/* bilingual row: EN | AR side by side, or one language */
function biRow(enHtml, arHtml, cls = '') {
  if (S.lang === 'en') return `<div class="c-row one ${cls}"><div>${enHtml}</div></div>`;
  if (S.lang === 'ar') return `<div class="c-row one ar ${cls}"><div>${arHtml}</div></div>`;
  return `<div class="c-row ${cls}"><div>${enHtml}</div><div class="ar">${arHtml}</div></div>`;
}
function biHead(en, ar, cls = 'c-h2') {
  return biRow(`<h2 class="${cls}">${esc(en)}</h2>`, `<h2 class="${cls}">${esc(ar)}</h2>`);
}

/* ---------- blocks (each block is kept whole on one page) ---------- */
function contractBlocks() {
  const C = S.contract, B = [];
  // title
  B.push(`<div class="c-title">
    ${S.lang !== 'ar' ? `<div class="c-big">Service Agreement</div>` : ''}
    ${S.lang !== 'en' ? `<div class="c-big ar">اتفاقية تقديم خدمات توصيل</div>` : ''}
    <div class="c-meta">${S.lang !== 'ar' ? `Agreement no. <b>${val(C.no)}</b>` : ''}${S.lang === 'bi' ? ' &nbsp;·&nbsp; ' : ''}${S.lang !== 'en' ? `<span class="ar">رقم الاتفاقية <b>${val(C.no)}</b></span>` : ''}</div>
  </div>`);
  B.push(biRow(`This Agreement is made on ${fillVars('{{date}}')} in ${fillVars('{{city}}')} between:`, `حررت هذه الاتفاقية في ${fillVars('{{date}}', 1)} بمدينة ${fillVars('{{city}}', 1)} بين كل من:`, 'c-intro'));
  // parties
  const party = (p, en, ar, isShiply) => {
    const rows = [
      ['Company', 'الشركة', p.name || (isShiply ? '' : S.client.name)],
      ['Commercial register', 'السجل التجاري', p.cr],
      ['Tax card', 'البطاقة الضريبية', p.tax],
      ['Address', 'العنوان', p.address],
      ['Represented by', 'ويمثلها', p.rep],
      ['Title', 'بصفته', p.title]
    ];
    if (!isShiply) rows.push(['Email', 'البريد الإلكتروني', p.email], ['Phone', 'الهاتف', p.phone]);
    const lab = (e, a) => S.lang === 'en' ? e : S.lang === 'ar' ? `<span class="ar">${a}</span>` : `${e} <span class="ar">${a}</span>`;
    return `<div class="c-party"><div class="c-party-h">${lab(en, ar)}</div>${rows.map(([e, a, v]) => `<div class="c-kv"><span>${lab(e, a)}</span><b>${val(v)}</b></div>`).join('')}</div>`;
  };
  B.push(`<div class="c-parties">${party(C.shiply, 'First party: Shiply', 'الطرف الأول: شيبلي', true)}${party(C.party, 'Second party: the Client', 'الطرف الثاني: العميل', false)}</div>`);
  B.push(biRow('The parties, having full legal capacity, agree as follows:', 'وقد أقر الطرفان بأهليتهما القانونية للتعاقد واتفقا على ما يلي:', 'c-intro'));
  // clauses
  C.clauses.forEach((c, i) => {
    const n = i + 1;
    B.push(biRow(
      `<div class="c-cl"><span class="c-n">${n}</span><div><h3>${esc(c.tEn)}</h3><p>${fillVars(c.en)}</p></div></div>`,
      `<div class="c-cl"><span class="c-n">${n}</span><div><h3>${esc(c.tAr)}</h3><p>${fillVars(c.ar, 1)}</p></div></div>`, 'c-clause'));
  });
  // signatures
  if (C.signatures) {
    const sig = (en, ar, p, fallback) => `<div class="c-sig">
      <div class="c-party-h">${S.lang === 'ar' ? `<span class="ar">${ar}</span>` : S.lang === 'en' ? en : `${en} <span class="ar">${ar}</span>`}</div>
      <div class="c-kv"><span>${S.lang === 'ar' ? '<span class="ar">الاسم</span>' : 'Name'}</span><b>${val(p.rep)}</b></div>
      <div class="c-kv"><span>${S.lang === 'ar' ? '<span class="ar">الصفة</span>' : 'Title'}</span><b>${val(p.title)}</b></div>
      <div class="c-line">${S.lang === 'ar' ? '<span class="ar">التوقيع</span>' : 'Signature'}</div>
      <div class="c-line">${S.lang === 'ar' ? '<span class="ar">الختم</span>' : 'Stamp'}</div>
      <div class="c-line">${S.lang === 'ar' ? '<span class="ar">التاريخ</span>' : 'Date'}</div>
    </div>`;
    B.push(`<div class="c-sigs">${sig('For Shiply', 'عن شيبلي', C.shiply)}${sig('For the Client', 'عن العميل', C.party)}</div>`);
  }
  // annex 1: prices
  if (C.annexPrices) {
    B.push({ newPage: true, html: biHead('Annex 1: Financial offer', 'الملحق رقم (1): العرض المالي', 'c-h1') });
    B.push(biRow(fillVars(S.deliveryNote), fillVars(S.deliveryNoteAr, 1), 'c-note'));
    const lbl = (e, a) => S.lang === 'en' ? esc(e) : S.lang === 'ar' ? `<span class="ar">${esc(a || e)}</span>` : `${esc(e)}<span class="ar">${esc(a)}</span>`;
    const zs = S.zones;
    B.push(`<table class="c-tbl"><tr><th style="width:118px">${lbl('Service (' + S.offer.currency + ')', 'الخدمة')}</th>${zs.map(z => `<th>${lbl(z.en, z.ar)}</th>`).join('')}</tr>
      ${S.services.map(s => `<tr><td class="l">${lbl(s.en, s.ar)}</td>${zs.map((_, j) => `<td>${num(s.prices[j] ?? '')}</td>`).join('')}</tr>`).join('')}</table>`);
    const ex = Number(S.bulky.extra) || 0;
    const lines = [
      [`Light bulky shipments: normal price + ${S.offer.currency} ${num(ex)} per order.`, `الشحنات الخفيفة كبيرة الحجم: السعر العادي + ${num(ex)} جنيه لكل شحنة.`],
      [`Remote areas in Cairo & Giza: Cairo & Giza price + ${S.offer.currency} ${num(S.remote.fee)} per order.`, `المناطق البعيدة في القاهرة والجيزة: سعر القاهرة والجيزة + ${num(S.remote.fee)} جنيه لكل شحنة.`]
    ];
    lines.forEach(([e, a]) => B.push(biRow(esc(e), esc(a), 'c-bullet')));
    B.push(biHead('Size fees', 'رسوم الحجم', 'c-h3') + `<table class="c-tbl"><tr><th>${lbl('Size', 'الحجم')}</th>${S.sizes.map(s => `<th>${lbl(s.en, s.ar)}</th>`).join('')}</tr>
      <tr><td class="l">${lbl('Dimensions (cm)', 'الأبعاد (سم)')}</td>${S.sizes.map(s => `<td>${esc(s.dim)}</td>`).join('')}</tr>
      <tr><td class="l">${lbl('Extra fee', 'رسوم إضافية')}</td>${S.sizes.map(s => `<td>${Number(s.fee) ? num(s.fee) : lbl('Free', 'مجانًا')}</td>`).join('')}</tr></table>`);
    B.push(biHead('Value added services', 'خدمات إضافية', 'c-h3') + `<table class="c-tbl"><tr><th>${lbl('Service', 'الخدمة')}</th><th>${lbl('Price (' + S.offer.currency + ')', 'السعر')}</th><th>${lbl('Zones', 'المناطق')}</th></tr>
      ${S.extras.map(x => `<tr><td class="l">${lbl(x.en, x.ar)}</td><td>${num(x.price)} ${lbl(x.uEn, x.uAr)}</td><td>${lbl(x.zEn, x.zAr)}</td></tr>`).join('')}</table>`);
    B.push(biHead('Cash on delivery', 'التحصيل عند التسليم', 'c-h3') + `<table class="c-tbl"><tr><th>${lbl('Item', 'البند')}</th><th>${lbl('Fee', 'التكلفة')}</th></tr>
      ${S.cod.map(c => `<tr><td class="l">${lbl(c.en, c.ar)}</td><td>${lbl(c.fEn, c.fAr)}</td></tr>`).join('')}</table>`);
    // the very same terms list the offer shows on its terms slide
    if (S.terms.length) {
      B.push(biHead('Commercial terms', 'الشروط التجارية', 'c-h3'));
      S.terms.forEach((t, i) => B.push(biRow(`${i + 1}. ${fillVars(t.en)}`, `${i + 1}. ${fillVars(t.ar, 1)}`, 'c-bullet')));
    }
    if (S.insurance.rows.length) {
      B.push(biHead('Insurance (optional)', 'التأمين (اختياري)', 'c-h3') + `<table class="c-tbl"><tr><th>${lbl('Plan', 'الباقة')}</th><th>${lbl('Cost', 'التكلفة')}</th><th>${lbl('Min', 'حد أدنى')}</th><th>${lbl('Max', 'حد أقصى')}</th><th>${lbl('Max compensation', 'أعلى تعويض')}</th></tr>
        ${S.insurance.rows.map(r => `<tr><td class="l">${lbl(r.en, r.ar)}</td><td>${esc(r.pct)}</td><td>${num(r.min)}</td><td>${num(r.max)}</td><td>${num(r.comp)}</td></tr>`).join('')}</table>`);
    }
  }
  // annex 2: zones
  if (C.annexZones) {
    B.push({ newPage: true, html: biHead('Annex 2: Zone coverage', 'الملحق رقم (2): تغطية المناطق', 'c-h1') });
    S.zones.forEach((z, i) => B.push(biRow(
      `<div class="c-zone"><span class="c-n">${i + 1}</span><div><h3>${esc(z.en)}</h3><p>${esc(z.cEn)}</p></div></div>`,
      `<div class="c-zone"><span class="c-n">${i + 1}</span><div><h3>${esc(z.ar)}</h3><p>${esc(z.cAr)}</p></div></div>`, 'c-clause')));
    if (S.remote.rows.length) {
      S.remote.rows.forEach((r, i) => B.push((i ? '' : biHead('Remote areas in Cairo & Giza', 'المناطق البعيدة في القاهرة والجيزة', 'c-h3')) + biRow(`<b>${esc(r.en)}:</b> ${esc(r.aEn)}`, `<b>${esc(r.ar)}:</b> ${esc(r.aAr)}`, 'c-bullet')));
    }
  }
  return B.map(b => typeof b === 'string' ? { html: b } : b);
}

/* ---------- pagination: fill A4 pages by measuring ---------- */
function pageShell(body, n, total) {
  const C = S.contract;
  const head = S.lang === 'ar' ? 'اتفاقية تقديم خدمات' : S.lang === 'en' ? 'Service Agreement' : 'Service Agreement · <span class="ar">اتفاقية تقديم خدمات</span>';
  return `<div class="page ${S.lang === 'ar' ? 'rtl' : ''}">
    <header class="ph"><div class="logo light"><img src="${AS}s-mark-white.png" alt="">hiply</div><div class="ph-r">${head}<small>${esc(C.no)}</small></div></header>
    <div class="pb">${body}</div>
    <footer class="pf"><span>Shiply × ${esc(C.party.name || S.client.name)}</span><span>${S.lang === 'ar' ? `صفحة ${n} من ${total}` : `Page ${n} of ${total}`}</span><span class="ini">${S.lang === 'ar' ? 'توقيع مختصر' : 'Initials'} <i></i><i></i></span></footer>
  </div>`;
}
function buildContractPages() {
  const box = measurer();
  box.innerHTML = pageShell('', 0, 0);
  const pb = box.querySelector('.pb');
  const pages = [];
  let cur = [];
  for (const b of contractBlocks()) {
    if (b.newPage && cur.length) { pages.push(cur); cur = []; pb.innerHTML = ''; }
    pb.insertAdjacentHTML('beforeend', b.html);
    if (pb.scrollHeight > pb.clientHeight + 1 && cur.length) {
      pages.push(cur); cur = []; pb.innerHTML = b.html;
    }
    cur.push(b.html);
  }
  if (cur.length) pages.push(cur);
  return pages.map((p, i) => pageShell(p.join(''), i + 1, pages.length));
}

/* ---------- editor sections ---------- */
function contractSections() {
  const P = 'contract';
  const partyF = (k, isShiply) => `<div class="grid2">
    ${F(`${P}.${k}.name`, isShiply ? 'Shiply legal name' : 'Client legal name', { span: 2 })}
    ${F(`${P}.${k}.cr`, 'Commercial register no.')}${F(`${P}.${k}.tax`, 'Tax card no.')}
    ${F(`${P}.${k}.address`, 'Address', { span: 2 })}
    ${F(`${P}.${k}.rep`, 'Represented by')}${F(`${P}.${k}.title`, 'Title')}
    ${isShiply ? '' : F(`${P}.${k}.email`, 'Email') + F(`${P}.${k}.phone`, 'Phone')}</div>
    <p class="hint">Empty fields print as blank lines to fill by hand.</p>`;
  return [
    sec('c-main', 'A', 'Agreement details', `
      <div class="grid2">
        <label class="fld"><span>${T('Agreement number', 'رقم الاتفاقية')}</span><input type="text" value="${esc(S.contract.no || T('Given when the contract is issued', 'بيتحدد لما العقد يتصدر'))}" disabled></label>${F(`${P}.date`, 'Signing date')}
        ${F(`${P}.city`, 'City')}${F(`${P}.dateAr`, 'Signing date (AR)', { ar: true })}
        ${F(`${P}.cityAr`, 'City (AR)', { ar: true })}
        ${F(`${P}.prevail`, 'Prevailing language')}${F(`${P}.prevailAr`, 'Prevailing language (AR)', { ar: true })}
      </div><p class="hint">Start date, duration, notice, payment days, attempts and liability are key terms: edit them in section K, shared with the offer.</p>`),
    keyTermsSection(),
    sec('c-shiply', 'B', 'First party: Shiply', partyF('shiply', true)),
    sec('c-party', 'C', 'Second party: Client', partyF('party', false)),
    sec('c-clauses', 'D', 'Clauses', `<p class="hint">${T('Words in double braces are filled from the key terms and agreement details', 'الكلام اللي بين قوسين مزدوجين بيتملى من الشروط الأساسية وبيانات الاتفاقية')}: <span dir="ltr">${VARS_HINT} {{city}} {{date}} {{prevail}}</span>. ${T('Arabic text uses the Arabic versions automatically. A clause you change for this client is marked; the standard is kept so you can go back to it.', 'النص العربي بياخد النسخة العربي لوحده. أي بند تغيره للعميل ده بيتعلم عليه، والمعيار بيفضل محفوظ علشان ترجع له.')}</p>`
      + list(`${P}.clauses`, p => `${stdMark(p)}<div class="grid2">${F(p + '.tEn', 'Clause title')}${F(p + '.tAr', 'Clause title (AR)', { ar: true })}${F(p + '.en', 'Text', { type: 'textarea', rows: 4 })}${F(p + '.ar', 'Text (AR)', { type: 'textarea', rows: 4, ar: true })}</div>`, { tEn: 'New clause', tAr: 'بند جديد', en: '', ar: '' }, 'Add clause')),
    sec('c-annex', 'E', 'Annexes & signatures', `<p class="hint">Annex 1 takes its prices and the commercial terms list from the offer, so both always match. Switch to Offer to edit them.</p>
      <label class="toggle"><input type="checkbox" data-bool="contract.annexPrices" ${S.contract.annexPrices ? 'checked' : ''}> ${T('Annex 1: financial offer', 'ملحق 1: العرض المالي')}</label><br><br>
      <label class="toggle"><input type="checkbox" data-bool="contract.annexZones" ${S.contract.annexZones ? 'checked' : ''}> ${T('Annex 2: zone coverage', 'ملحق 2: تغطية المناطق')}</label><br><br>
      <label class="toggle"><input type="checkbox" data-bool="contract.signatures" ${S.contract.signatures ? 'checked' : ''}> ${T('Signature block', 'مكان التوقيعات')}</label>`)
  ].join('');
}

/* ---------- key terms: one place, used by the offer and the contract ---------- */
const VARS_HINT = '{{vat}} {{firstKg}} {{codMax}} {{lostCap}} {{attempts}} {{volDivisor}} {{increase}} {{cycle}} {{start}} {{duration}} {{notice}} {{objectionDays}} {{paymentDays}}';
function keyTermsSection() {
  const K = 'k';
  return sec('k', 'K', 'Key terms (offer and contract)', `<p class="hint">These numbers are written once and fill both the offer's terms slide and the contract. Changing one here changes both.</p>
    ${stdMark('k')}
    <div class="grid2">
      ${F(`${K}.vat`, 'VAT %', { type: 'number' })}${F(`${K}.firstKg`, 'Kilograms included in the price', { type: 'number' })}
      ${F(`${K}.codMax`, 'Max COD per shipment (EGP)', { type: 'number' })}${F(`${K}.lostCap`, 'Max liability for a lost shipment (EGP)', { type: 'number' })}
      ${F(`${K}.attempts`, 'Delivery attempts', { type: 'number' })}${F(`${K}.volDivisor`, 'Volumetric divisor', { type: 'number' })}
      ${F(`${K}.increase`, 'Annual increase %', { type: 'number' })}${F(`${K}.notice`, 'Notice period (days)', { type: 'number' })}
      ${F(`${K}.objectionDays`, 'Days to object to a statement', { type: 'number' })}${F(`${K}.paymentDays`, 'Invoice payment (days)', { type: 'number' })}
      ${F(`${K}.cycle`, 'COD transfer cycle')}${F(`${K}.cycleAr`, 'COD transfer cycle (AR)', { ar: true })}
      ${F(`${K}.start`, 'Contract start')}${F(`${K}.startAr`, 'Contract start (AR)', { ar: true })}
      ${F(`${K}.duration`, 'Contract duration')}${F(`${K}.durationAr`, 'Contract duration (AR)', { ar: true })}
    </div>`);
}


/* ================= the offer ================= */
/* ---------------- default offer ---------------- */
function defaults() {
  /* Prices here are blank on purpose: the company standard (with its prices) comes from the server after sign in. */
  return {
    lang: 'bi',
    mode: 'offer',
    /* key terms: the single source for numbers used by both the offer and the contract */
    k: {
      vat: 14, firstKg: 3, codMax: 30000, lostCap: 7000, attempts: 3, volDivisor: 5000, increase: 10,
      cycle: 'every week', cycleAr: 'أسبوعيًا', start: '1 January 2027', startAr: '1 يناير 2027',
      duration: 'one (1) year', durationAr: 'سنة واحدة', notice: 30, objectionDays: 7, paymentDays: 15
    },
    contract: contractDefaults(),
    client: { name: 'Client Company', logo: '' },
    offer: {
      title: 'E-commerce Last Mile Offer', titleAr: 'عرض الشحن للتجارة الإلكترونية',
      year: '2027', effective: 'Effective from 15 December 2026', effectiveAr: 'ساري من 15 ديسمبر 2026',
      footer: 'December 2026', currency: 'EGP', vat: 'before VAT', vatAr: 'قبل الضريبة'
    },
    slides: { cover: true, about: true, delivery: true, sizes: true, bulky: true, zones: true, remote: true, cod: true, extras: true, insurance: true, terms: true, closing: true },
    about: [
      { en: 'Shipping services', ar: 'خدمات الشحن', dEn: 'Door to door delivery, returns, pickups from customers and exchanges across all zones.', dAr: 'التسليم من الباب للباب، والمرتجعات، واستلام الشحنات من العملاء، والاستبدال في جميع المناطق.' },
      { en: 'Cash collection', ar: 'تحصيل المبالغ', dEn: 'We collect cash on delivery and transfer it to you on a fixed cycle, or next day when you need it.', dAr: 'نحصل قيمة الطلبات عند التسليم ونحولها لكم بشكل دوري أو في اليوم التالي عند الطلب.' },
      { en: 'Value added services', ar: 'خدمات إضافية', dEn: 'Allow to open, Flex Ship, packaging materials and insurance against damage.', dAr: 'السماح بفتح الشحنة، فليكس شيب، مواد التغليف والتأمين ضد التلف.' }
    ],
    zones: [
      { en: 'Cairo & Giza', ar: 'القاهرة والجيزة', cEn: 'Cairo, Giza. Remote areas: see the remote areas page.', cAr: 'القاهرة، الجيزة. المناطق البعيدة في صفحة المناطق البعيدة.' },
      { en: 'Alexandria', ar: 'الإسكندرية', cEn: 'Alexandria, Borg El Arab, Alexandria Desert Road km 21', cAr: 'الإسكندرية، برج العرب، طريق الإسكندرية الصحراوي ك 21' },
      { en: 'Delta, Canal, Beheira & Qalyubia', ar: 'الدلتا والقناة والبحيرة والقليوبية', cEn: 'Qalyubia, Beheira, Menoufia, Sharkia (including 10th of Ramadan), Gharbia, Dakahlia, Damietta, Kafr El Sheikh, Port Said, Ismailia, Suez', cAr: 'القليوبية، البحيرة، المنوفية، الشرقية (ومنها العاشر من رمضان)، الغربية، الدقهلية، دمياط، كفر الشيخ، بورسعيد، الإسماعيلية، السويس' },
      { en: 'Near Upper Egypt', ar: 'الصعيد القريب', cEn: 'El Fayoum, Beni Suef, El Minya, Assiut, Sohag', cAr: 'الفيوم، بني سويف، المنيا، أسيوط، سوهاج' },
      { en: 'Far Upper Egypt & Matrouh', ar: 'الصعيد البعيد ومطروح', cEn: 'Qena, Luxor, Aswan, Red Sea, Matrouh', cAr: 'قنا، الأقصر، أسوان، البحر الأحمر، مطروح' },
      { en: 'North Coast', ar: 'الساحل الشمالي', cEn: 'North Coast', cAr: 'الساحل الشمالي' },
      { en: 'Sinai & New Valley', ar: 'سيناء والوادي الجديد', cEn: 'Sharm El Sheikh, New Valley', cAr: 'شرم الشيخ، الوادي الجديد' }
    ],
    services: [
      { en: 'Forward delivery', ar: 'التسليم من الباب للباب', prices: [0, 0, 0, 0, 0, 0, 0] },
      { en: 'RTO', ar: 'الشحنات المرتجعة', prices: [0, 0, 0, 0, 0, 0, 0] },
      { en: 'Pickup customer return', ar: 'استلام شحنة من عميل', prices: [0, 0, 0, 0, 0, 0, 0] },
      { en: 'Exchange', ar: 'استبدال', prices: [0, 0, 0, 0, 0, 0, 0] }
    ],
    deliveryNote: 'Prices per order, before VAT, for the first {{firstKg}} kg of each shipment.',
    deliveryNoteAr: 'الأسعار لكل شحنة قبل الضريبة، لأول {{firstKg}} كيلوجرام من كل شحنة.',
    bulky: { extra: 0, note: 'For shipments that don\'t fit in the white bag: the normal price + light bulky extra, before VAT.', noteAr: 'للشحنات التي لا تتسع في الكيس الأبيض: السعر العادي + رسوم الشحنات الخفيفة كبيرة الحجم، قبل الضريبة.' },
    sizes: [
      { en: 'Small', ar: 'صغير', dim: '25 × 35', fee: 0 },
      { en: 'Medium', ar: 'وسط', dim: '35 × 40', fee: 0 },
      { en: 'Large', ar: 'كبير', dim: '45 × 50', fee: 0 },
      { en: 'X Large', ar: 'كبير جدًا', dim: '50 × 60', fee: 0 },
      { en: 'White bag', ar: 'الكيس الأبيض', dim: '100 × 50', fee: 0 }
    ],
    sizesNote: 'Extra fees on shipment size, per shipment, before VAT.',
    sizesNoteAr: 'رسوم إضافية على حجم الشحنة، لكل شحنة قبل الضريبة.',
    remote: {
      fee: 0,
      rows: [
        { en: 'Cairo', ar: 'القاهرة', aEn: 'El Marg, El Khosous, Ezbet El Nakhl, Shubra El Kheima, New Capital, Badr City, Mostakbal City, El Shorouk, El Obour, El Salam, El Khanka', aAr: 'المرج، الخصوص، عزبة النخل، شبرا الخيمة، العاصمة الإدارية الجديدة، مدينة بدر، مدينة المستقبل، الشروق، العبور، السلام، الخانكة' },
        { en: 'Giza', ar: 'الجيزة', aEn: 'El Saf, El Ayat, El Badrashein, El Hawamdeya, Atfih, El Warraq, Awsim, El Baragil, Beshtil, El Manashi, Bortos, Saqil, El Rahawi, El Galatma, Kerdasa', aAr: 'الصف، العياط، البدرشين، الحوامدية، أطفيح، الوراق، أوسيم، البراجيل، بشتيل، المناشي، برطس، سقيل، الرهاوي، الجلاتمة، كرداسة' }
      ]
    },
    cod: [
      { en: 'COD amount above EGP 3,000', ar: 'مبلغ التحصيل أكثر من 3,000 جنيه', fEn: '1% of the amount above EGP 3,000', fAr: '1% من المبالغ التي تزيد عن 3,000 جنيه' },
      { en: 'Next day COD (daily transfer), if required', ar: 'التحصيل في اليوم التالي (تحويل يومي) عند الطلب', fEn: '1% of COD, minimum EGP 10 per order', fAr: '1% من مبلغ التحصيل، بحد أدنى 10 جنيه لكل شحنة' }
    ],
    extras: [
      { en: 'Allow to open', ar: 'السماح بفتح الشحنة', price: 0, uEn: 'per order', uAr: 'لكل شحنة', zEn: 'All zones', zAr: 'جميع المناطق', nEn: 'Your customers can open and check the parcel before they accept it.', nAr: 'يمكن لعملائكم فتح الشحنة وفحصها قبل استلامها.' },
      { en: 'Flex Ship', ar: 'فليكس شيب', price: 0, uEn: 'per order', uAr: 'لكل شحنة', zEn: 'All zones', zAr: 'جميع المناطق', nEn: 'Shipping fees are collected from your customer if they refuse the delivery.', nAr: 'يتم تحصيل مصاريف الشحن من عميلكم في حالة رفض الاستلام.' },
      { en: 'Packaging materials delivery', ar: 'توصيل مواد التغليف', price: 0, uEn: 'per delivery', uAr: 'لكل توصيلة', zEn: 'All zones', zAr: 'جميع المناطق', nEn: '', nAr: '' }
    ],
    insurance: {
      title: 'Insure your shipments against damage, with compensation up to EGP 25,000',
      titleAr: 'التأمين على الشحنات ضد التلف، بتعويض يصل إلى 25,000 جنيه',
      rows: [
        { en: 'Safe plan', ar: 'باقة أمان', pct: '', min: 0, max: 0, cEn: 'Damage', cAr: 'تلف', comp: 0 },
        { en: 'Safe Plus plan', ar: 'باقة أمان بلس', pct: '', min: 0, max: 0, cEn: 'Damage', cAr: 'تلف', comp: 0 }
      ],
      note: 'Insurance terms and conditions apply.', noteAr: 'تطبق الشروط والأحكام الخاصة بالتأمين.'
    },
    terms: [
      { en: 'The attached prices are in Egyptian pounds and do not include {{vat}}% VAT.', ar: 'الأسعار المرفقة بالجنيه المصري غير شاملة ضريبة القيمة المضافة {{vat}}%.' },
      { en: 'Any additional packaging materials are charged outside these prices. Your account manager can confirm the cost.', ar: 'أي مواد تغليف إضافية تكون بتكلفة خارج هذه الأسعار، ويمكن معرفتها عن طريق مدير الحساب الخاص بكم.' },
      { en: 'These prices cover the first {{firstKg}} kg of a single shipment. Above {{firstKg}} kg, each additional 1 kg is charged at the additional kilogram rate.', ar: 'تشمل هذه الأسعار أول {{firstKg}} كيلوجرام من الشحنة الواحدة، وبعد أول {{firstKg}} كيلوجرام يتم احتساب كل كيلوجرام إضافي بسعر الكيلوجرام الإضافي.' },
      { en: 'The collection value of a single shipment must not exceed EGP {{codMax}}.', ar: 'من غير المسموح أن تتخطى قيمة التحصيل للشحنة الواحدة {{codMax}} جنيه مصري.' },
      { en: 'Shiply\'s liability for lost shipments is limited to a maximum of EGP {{lostCap}} per shipment.', ar: 'تقتصر مسؤولية شيبلي على تعويض حالة الفقد بحد أقصى {{lostCap}} جنيه لكل شحنة.' },
      { en: 'Delivery attempts: {{attempts}} attempts per shipment.', ar: 'عدد محاولات التسليم: {{attempts}} محاولات لكل شحنة.' },
      { en: 'Chargeable weight: the higher of the gross weight or the volumetric weight (length × width × height in cm ÷ {{volDivisor}}).', ar: 'الوزن المحتسب: القيمة الأعلى بين الوزن الإجمالي للشحنة أو الوزن الحجمي (الطول × العرض × الارتفاع بالسنتيمتر ÷ {{volDivisor}}).' },
      { en: 'Shipments to remote areas in Cairo and Giza are charged the Cairo & Giza price plus the drop off zone fee.', ar: 'يتم احتساب الشحنات إلى المناطق البعيدة في القاهرة والجيزة بسعر القاهرة والجيزة مضافًا إليه رسوم منطقة التسليم.' },
      { en: 'Collected amounts are transferred to you {{cycle}}, with a statement of account.', ar: 'يتم تحويل المبالغ المحصلة لكم {{cycle}} مع كشف حساب.' },
      { en: 'Annual price increase: every January, rates are subject to an annual increase of {{increase}}% or the annual CPI inflation rate declared by the CBE, whichever is higher.', ar: 'الزيادة السنوية: في شهر يناير من كل عام تخضع الأسعار لزيادة سنوية بنسبة {{increase}}% أو بنسبة التضخم السنوي المعلن من البنك المركزي المصري، أيهما أعلى.' }
    ],
    closing: {
      title: 'Thank you', titleAr: 'شكرًا لكم',
      msg: 'Let\'s move smarter and ship faster, together.', msgAr: 'لنتحرك بذكاء ونشحن أسرع، معًا.',
      name: 'Account Manager', role: 'Shiply Sales', phone: '+20 1X XXXX XXXX', email: 'sales@shiply.com', web: ''
    }
  };
}


/* ---------------- standard vs this deal ---------------- */
/* The whole deal is compared, except the client and this contract's own details. Same rules as DEAL_SKIP and DEAL_SECTIONS in api/modules/deals.php. */
const SKIP = ['lang', 'mode', 'client', 'contract.party', 'contract.no', 'contract.date', 'contract.dateAr', 'contract.city', 'contract.cityAr',
  'k.start', 'k.startAr', 'offer.effective', 'offer.effectiveAr', 'offer.footer', 'offer.year', 'closing.name', 'closing.role', 'closing.phone', 'closing.email', 'closing.web'];
const SECTIONS = [['prices', 'prices', ['services', 'bulky.extra', 'sizes', 'remote', 'cod', 'extras', 'insurance']], ['zones', 'zones', ['zones']],
  ['k', 'key terms', ['k']], ['terms', 'terms list', ['terms']], ['clauses', 'contract clauses', ['contract.clauses']],
  ['notes', 'price notes', ['deliveryNote', 'deliveryNoteAr', 'sizesNote', 'sizesNoteAr', 'bulky.note', 'bulky.noteAr']],
  ['contract', 'contract options', ['contract']], ['slides', 'slides', ['slides']], ['offer', 'offer text', ['offer', 'about', 'closing']]];
function flat(v, p = '', out = {}) {
  if (SKIP.some(x => p === x || p.startsWith(x + '.'))) return out;
  if (v && typeof v === 'object' && Object.keys(v).length) { Object.keys(v).forEach(k => flat(v[k], p ? p + '.' + k : k, out)); return out; }
  if (p) out[p] = (v === '' || v === undefined || (v && typeof v === 'object')) ? null : v;
  return out;
}
function norm(v) {
  if (Array.isArray(v)) return v.map(norm);
  if (v && typeof v === 'object') { const o = {}; Object.keys(v).sort().forEach(k => o[k] = norm(v[k])); return o; }
  if (typeof v === 'string' && v.trim() !== '' && !isNaN(Number(v))) return Number(v);
  return v === undefined ? null : v;
}
const same = (a, b) => JSON.stringify(norm(a)) === JSON.stringify(norm(b));
function stdPath(p) { return STD ? p.split('.').reduce((a, k) => a == null ? a : a[k], STD) : undefined; }
function changes() {
  if (!STD) return [];
  const a = flat(norm(S)), b = flat(norm(STD)), hit = new Set();
  new Set([...Object.keys(a), ...Object.keys(b)]).forEach(k => {
    if (JSON.stringify(a[k] ?? null) === JSON.stringify(b[k] ?? null)) return;
    const sec = SECTIONS.find(([, , ps]) => ps.some(x => k === x || k.startsWith(x + '.')));
    hit.add(sec ? sec[0] : 'other');
  });
  return [...SECTIONS.map(([key, label]) => ({ key, label })), { key: 'other', label: 'other parts' }].filter(x => hit.has(x.key));
}
function showStd() {
  const el = $id('bStd'); if (!el) return;
  if (EDIT_STANDARD) { el.textContent = T('Company standard', 'المعيار بتاع الشركة'); el.className = 'std-state'; return; }
  const c = changes();
  el.textContent = c.length ? T('Changed from standard: ', 'اتغير عن المعيار: ') + c.map(x => window.t('ch_' + x.key) || x.label).join(T(', ', '، ')) : T('Same as the company standard', 'زي المعيار بالظبط');
  el.className = 'std-state' + (c.length ? ' changed' : '');
  refreshMarks();
}
/* mark an item that differs from the standard, with a way back */
function stdMark(p) { return STD && !EDIT_STANDARD ? `<div data-mark="${p}">${markHtml(p)}</div>` : ''; }
function refreshMarks() { if (form) form.querySelectorAll('[data-mark]').forEach(el => { const h = markHtml(el.dataset.mark); if (el.innerHTML !== h) el.innerHTML = h; }); }
function markHtml(p) {
  const mine = getPath(p), std = stdPath(p);
  if (same(mine, std)) return '';
  if (std === undefined) return `<div class="custom-mark added">${T('Added for this client', 'اتضاف للعميل ده')}</div>`;
  return `<div class="custom-mark">${T('Changed for this client', 'اتغير للعميل ده')} <button type="button" class="btn sm ghost" data-reset="${p}">${T('Use the standard', 'رجعه زي المعيار')}</button></div>`;
}
function merge(base, o) {
  if (Array.isArray(base)) return Array.isArray(o) ? o : base;
  if (base && typeof base === 'object') {
    const r = {};
    for (const k of Object.keys(base)) r[k] = (o && k in o) ? merge(base[k], o[k]) : base[k];
    return r;
  }
  return o === undefined ? base : o;
}
function getPath(p) { return p.split('.').reduce((a, k) => a == null ? a : a[k], S); }
function setPath(p, v) {
  const ks = p.split('.'); let o = S;
  for (let i = 0; i < ks.length - 1; i++) o = o[ks[i]];
  o[ks[ks.length - 1]] = v;
}


/* ---------------- helpers ---------------- */
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const num = v => { const n = Number(v); return isFinite(n) ? n.toLocaleString('en-US') : esc(v); };
const isAr = () => S.lang === 'ar';
const isBi = () => S.lang === 'bi';
/* bilingual label: en / ar / both stacked */
function L(en, ar) {
  if (S.lang === 'en') return esc(en);
  if (S.lang === 'ar') return `<span class="ar">${esc(ar || en)}</span>`;
  return `${esc(en)}${ar ? `<span class="ar">${esc(ar)}</span>` : ''}`;
}
/* single language pick */
const P = (en, ar) => S.lang === 'ar' ? (ar || en) : en;
function title(en, ar) {
  if (S.lang === 'en') return `<h1 class="s-title">${esc(en)}</h1>`;
  if (S.lang === 'ar') return `<h1 class="s-title ar">${esc(ar || en)}</h1>`;
  return `<h1 class="s-title">${esc(en)}${ar ? `<span class="ar">${esc(ar)}</span>` : ''}</h1>`;
}
function note(en, ar) {
  if (!en && !ar) return '';
  if (S.lang === 'en') return `<div class="note"><div>${fv(en)}</div></div>`;
  if (S.lang === 'ar') return `<div class="note"><div class="ar">${fv(ar || en, 1)}</div></div>`;
  return `<div class="note"><div>${fv(en)}</div><div class="ar">${fv(ar, 1)}</div></div>`;
}
/* key terms filled into slide text: same values as the contract */
function fv(text, ar) { return fillVars(text, ar).split(BLANK).join('…'); }
const cur = () => esc(S.offer.currency);
function money(v) { return `${cur()} ${num(v)}`; }


/* ---------------- slides ---------------- */
/* Each slide: bg image, dark flag, content html, footer position */
function foot(pos, n, light) {
  const o = S.offer;
  const txt = isAr() ? `${esc(o.footer)} · ${cur()}، ${esc(o.vatAr)}` : `${esc(o.footer)} · ${cur()}, ${esc(o.vat)}`;
  return `<div class="foot" style="${pos}"><span>${txt}</span><b ${light ? 'style="color:var(--lime)"' : ''}>${n}</b></div>`;
}

const SLIDES = {
  cover() {
    const o = S.offer, c = S.client;
    const ttl = isAr() ? `${esc(o.titleAr)} ${esc(o.year)}` : `${esc(o.title)} ${esc(o.year)}`;
    const prepared = isAr() ? `عرض مقدم إلى ${esc(c.name)}` : `Prepared for ${esc(c.name)}`;
    return {
      bg: 'bg-04', dark: true, html: `
      <div class="abs" style="left:110px;top:${isBi() ? 760 : 800}px;width:1300px">
        <div class="s-kicker" style="font-size:22px">${prepared}</div>
        <h1 class="s-title" style="font-size:${ttl.length > 40 ? 66 : 80}px;color:#fff">${ttl}</h1>
        ${isBi() ? `<div class="ar" style="font:700 38px Cairo;color:var(--lime);margin-top:12px;direction:rtl;text-align:left">${esc(o.titleAr)} ${esc(o.year)}</div>` : ''}
        <div style="font:500 26px Inter;color:rgba(255,255,255,.85);margin-top:18px">${isAr() ? `<span class="ar">${esc(o.effectiveAr)}</span>` : esc(o.effective)}${isBi() ? ` &nbsp;·&nbsp; <span class="ar">${esc(o.effectiveAr)}</span>` : ''}</div>
      </div>
      ${c.logo ? `<div class="abs cover-client" style="right:110px;bottom:90px"><img src="${esc(c.logo)}" alt=""></div>` : ''}`
    };
  },
  about() {
    const items = S.about.map((s, i) => `
      <div class="svc"><div class="dot">${i + 1}</div><div>
        <h4>${isAr() ? `<span class="ar">${esc(s.ar)}</span>` : esc(s.en)}</h4>
        ${isAr() ? `<p class="ar">${esc(s.dAr)}</p>` : `<p>${esc(s.dEn)}</p>${isBi() && s.dAr ? `<p class="ar">${esc(s.ar)}: ${esc(s.dAr)}</p>` : ''}`}
      </div></div>`).join('');
    return {
      bg: 'bg-05', dark: true, html: `
      <div class="abs" style="left:1040px;top:110px;width:800px">
        <div class="s-kicker">${isAr() ? 'خدمات شيبلي' : 'Shiply services'}</div>
        ${items}
      </div>`, foot: 'left:1040px;bottom:48px'
    };
  },
  delivery() {
    const zs = S.zones, n = zs.length;
    const head = `<tr><th style="width:${n > 8 ? 210 : 250}px">${L('Service (' + S.offer.currency + ')', 'الخدمة')}</th>${zs.map(z => `<th>${L(z.en, z.ar)}</th>`).join('')}</tr>`;
    const rows = S.services.map((s, i) => `<tr class="${i === 0 ? 'hero' : ''}"><td class="lbl">${L(s.en, s.ar)}</td>${zs.map((_, j) => `<td class="num">${num(s.prices[j] ?? '')}</td>`).join('')}</tr>`).join('');
    const fs = n > 8 ? 'font-size:18px' : '';
    return {
      bg: 'bg-07', dark: true, html: `
      <div class="abs" style="left:330px;top:70px;width:1260px">${title('Delivery offer', 'عرض التوصيل')}</div>
      <div class="abs card" style="left:330px;top:${isBi() ? 280 : 230}px;width:1260px"><table class="tbl" style="${fs}">${head}${rows}</table></div>
      <div class="abs" style="left:330px;bottom:110px;width:1260px">${note(S.deliveryNote, S.deliveryNoteAr)}</div>`,
      foot: 'left:330px;bottom:40px'
    };
  },
  sizes() {
    const sz = S.sizes;
    const head = `<tr><th style="width:280px">${L('Size', 'الحجم')}</th>${sz.map(s => `<th>${L(s.en, s.ar)}</th>`).join('')}</tr>`;
    const dims = `<tr><td class="lbl">${L('Dimensions (cm)', 'الأبعاد (سم)')}</td>${sz.map(s => `<td style="font:600 28px 'League Spartan';color:var(--navy)">${esc(s.dim)}</td>`).join('')}</tr>`;
    const fees = `<tr><td class="lbl">${L(`Extra fee (${S.offer.currency})`, 'رسوم إضافية (جنيه)')}</td>${sz.map(s => `<td>${Number(s.fee) ? `<span class="pill">${num(s.fee)}</span>` : `<span class="free">${isAr() ? 'مجانًا' : 'Free'}</span>`}</td>`).join('')}</tr>`;
    return {
      bg: 'bg-11', html: `
      <div class="abs" style="left:150px;top:70px;width:1600px">${title('Size fees', 'رسوم الحجم')}</div>
      <div class="abs card" style="left:150px;top:${isBi() ? 250 : 200}px;width:1620px"><table class="tbl">${head}${dims}${fees}</table></div>
      <div class="abs" style="left:330px;top:${isBi() ? 600 : 550}px;width:1340px">${note(S.sizesNote, S.sizesNoteAr)}</div>`,
      foot: 'right:420px;bottom:40px', footLight: true
    };
  },
  bulky() {
    const zs = S.zones, ex = Number(S.bulky.extra) || 0;
    const head = `<tr><th style="width:260px">${L('Service (' + S.offer.currency + ')', 'الخدمة')}</th>${zs.map(z => `<th style="font-size:16px">${L(z.en, z.ar)}</th>`).join('')}</tr>`;
    const rows = S.services.map((s, i) => `<tr class="${i === 0 ? 'hero' : ''}"><td class="lbl" style="font-size:19px">${L(s.en, s.ar)}</td>${zs.map((_, j) => { const p = Number(s.prices[j]); return `<td class="num" style="font-size:${i === 0 ? 34 : 28}px;padding:9px 6px">${isFinite(p) && s.prices[j] !== '' ? num(p + ex) : ''}</td>`; }).join('')}</tr>`).join('');
    return {
      bg: 'bg-09', html: `
      <div class="abs" style="left:110px;top:56px;width:1300px">${title('Light bulky shipments', 'الشحنات الخفيفة كبيرة الحجم')}</div>
      <div class="abs" style="right:110px;top:70px;text-align:right"><div class="pill" style="display:inline-block;background:var(--lime);color:var(--navy);font:800 30px 'League Spartan';padding:12px 26px;border-radius:40px">+ ${money(ex)}</div></div>
      <div class="abs card" style="left:110px;top:${isBi() ? 236 : 186}px;width:1700px"><table class="tbl small-tbl">${head}${rows}</table></div>
`,
      after: `<div class="abs" style="right:110px;top:${isBi() ? 175 : 150}px;width:900px;text-align:right;font-size:18px;color:var(--muted)">${esc(P(S.bulky.note, S.bulky.noteAr))}</div>`,
      foot: 'right:110px;bottom:40px'
    };
  },
  zones() {
    const zs = S.zones;
    let head, rows;
    if (isBi()) {
      head = `<tr><th style="width:120px">Zone<span class="ar">المنطقة</span></th><th style="width:250px">Zone name</th><th>Coverage</th><th>تغطية المنطقة</th><th style="width:250px">اسم المنطقة</th></tr>`;
      rows = zs.map((z, i) => `<tr><td class="hl">Zone ${i + 1}</td><td class="lbl" style="font-size:19px">${esc(z.en)}</td><td style="font-size:17px">${esc(z.cEn)}</td><td class="ar" style="font-size:17px;direction:rtl;font-family:Cairo">${esc(z.cAr)}</td><td class="lbl" style="font-size:20px;font-family:Cairo">${esc(z.ar)}</td></tr>`).join('');
    } else {
      head = `<tr><th style="width:150px">${P('Zone', 'المنطقة')}</th><th style="width:380px">${P('Zone name', 'اسم المنطقة')}</th><th>${P('Coverage', 'تغطية المنطقة')}</th></tr>`;
      rows = zs.map((z, i) => `<tr><td class="hl">${P('Zone', 'منطقة')} ${i + 1}</td><td class="lbl">${esc(P(z.en, z.ar))}</td><td style="font-size:19px">${esc(P(z.cEn, z.cAr))}</td></tr>`).join('');
    }
    return {
      bg: 'bg-03', html: `
      <div class="abs" style="left:110px;top:180px;width:1700px">${title('Zone coverage', isBi() ? '' : 'تغطية المناطق')}</div>
      <div class="abs card" style="left:110px;top:290px;width:1710px"><table class="tbl small-tbl" style="font-size:17px">${head}${rows}</table></div>`,
      foot: 'right:260px;bottom:40px'
    };
  },
  remote() {
    const r = S.remote;
    const head = isBi()
      ? `<tr><th style="width:170px">Area<span class="ar">المنطقة</span></th><th>Areas</th><th>المناطق</th></tr>`
      : `<tr><th style="width:200px">${P('Area', 'المنطقة')}</th><th>${P('Areas', 'المناطق')}</th></tr>`;
    const rows = r.rows.map(x => isBi()
      ? `<tr><td class="lbl">${esc(x.en)}<span class="ar">${esc(x.ar)}</span></td><td style="font-size:18px">${esc(x.aEn)}</td><td style="font-size:18px;direction:rtl;font-family:Cairo">${esc(x.aAr)}</td></tr>`
      : `<tr><td class="lbl">${esc(P(x.en, x.ar))}</td><td style="font-size:20px">${esc(P(x.aEn, x.aAr))}</td></tr>`).join('');
    const sub = isAr()
      ? `<div class="ar" style="font-size:24px;color:var(--muted);direction:rtl">يتم احتساب الشحنات إلى هذه المناطق بسعر القاهرة والجيزة مضافًا إليه رسوم منطقة تسليم <b style="color:var(--blue)">${num(r.fee)} جنيه</b> لكل شحنة قبل الضريبة.</div>`
      : `<div style="font-size:24px;color:var(--muted);line-height:1.45">Shipments to these areas are charged the Cairo & Giza price plus a drop off zone fee of <b style="color:var(--blue)">${money(r.fee)}</b> per order, ${esc(S.offer.vat)}.</div>`;
    return {
      bg: 'bg-09', html: `
      <div class="abs" style="left:110px;top:56px;width:1700px">${title('Remote areas in Cairo & Giza', 'المناطق البعيدة في القاهرة والجيزة')}</div>
      <div class="abs" style="left:110px;top:${isBi() ? 230 : 170}px;width:1400px">${sub}</div>
      <div class="abs card" style="left:110px;top:${isBi() ? 320 : 260}px;width:1700px"><table class="tbl">${head}${rows}</table></div>`,
      foot: 'right:110px;bottom:40px'
    };
  },
  cod() {
    const head = `<tr><th style="width:520px">${L('Cash on delivery', 'التحصيل عند التسليم')}</th><th>${L('Fee', 'التكلفة')}</th></tr>`;
    const rows = S.cod.map(c => `<tr><td class="lbl" style="font-size:24px">${L(c.en, c.ar)}</td><td class="hl" style="font-size:26px">${L(c.fEn, c.fAr)}</td></tr>`).join('');
    return {
      bg: 'bg-06', html: `
      <div class="abs" style="left:150px;top:90px;width:${isAr() ? 1280 : 1400}px">${title('COD fees & next day', 'رسوم التحصيل والتحويل اليومي')}</div>
      <div class="abs card" style="left:150px;top:${isBi() ? 300 : 250}px;width:1340px"><table class="tbl">${head}${rows}</table></div>`,
      foot: 'left:700px;bottom:40px'
    };
  },
  extras() {
    const head = `<tr><th>${L('Service', 'الخدمة')}</th><th style="width:300px">${L(`Price (${S.offer.currency})`, 'السعر (جنيه)')}</th><th style="width:240px">${L('Zones', 'المناطق')}</th></tr>`;
    const rows = S.extras.map(x => `<tr><td class="lbl">${L(x.en, x.ar)}</td><td><span class="pill">${num(x.price)}</span><div style="font-size:16px;color:var(--muted);margin-top:6px">${esc(P(x.uEn, x.uAr))}</div></td><td style="font-size:20px">${L(x.zEn, x.zAr)}</td></tr>`).join('');
    const notes = S.extras.filter(x => x.nEn || x.nAr).map(x => isBi()
      ? `<div class="note" style="margin-bottom:14px"><div><b style="color:var(--navy)">${esc(x.en)}:</b> ${esc(x.nEn)}</div><div class="ar"><b style="color:var(--navy)">${esc(x.ar)}:</b> ${esc(x.nAr)}</div></div>`
      : `<div class="note" style="margin-bottom:14px"><div ${isAr() ? 'class="ar"' : ''}><b style="color:var(--navy)">${esc(P(x.en, x.ar))}:</b> ${esc(P(x.nEn, x.nAr))}</div></div>`).join('');
    return {
      bg: 'bg-10', html: `
      <div class="abs" style="left:720px;top:70px;width:${isAr() ? 620 : 680}px">${title('Value added services', 'خدمات إضافية').replace('s-title', 's-title" style="font-size:62px')}</div>
      <div class="abs card" style="left:580px;top:${isBi() ? 370 : 330}px;width:960px"><table class="tbl small-tbl">${head}${rows}</table></div>
      <div class="abs" style="left:580px;top:${isBi() ? 790 : 750}px;width:1260px">${notes}</div>`,
      foot: 'right:150px;bottom:40px'
    };
  },
  insurance() {
    const I = S.insurance;
    const head = `<tr><th>${L('Plan', 'الباقة')}</th><th>${L('Cost (% of value)', 'التكلفة من قيمة الشحنة')}</th><th>${L('Min per shipment', 'حد أدنى للشحنة')}</th><th>${L('Max per shipment', 'حد أقصى للشحنة')}</th><th>${L('Case', 'حالة التعويض')}</th><th>${L('Max compensation', 'أعلى قيمة تعويض')}</th></tr>`;
    const rows = I.rows.map(r => `<tr><td class="lbl">${L(r.en, r.ar)}</td><td class="num" style="font-size:30px">${esc(r.pct)}</td><td style="font-size:22px">${money(r.min)}</td><td style="font-size:22px">${money(r.max)}</td><td>${L(r.cEn, r.cAr)}</td><td><span class="pill" style="font-size:24px">${money(r.comp)}</span></td></tr>`).join('');
    const ttl = isAr()
      ? `<h1 class="s-title ar" style="font-size:52px">${esc(I.titleAr)}</h1>`
      : `<h1 class="s-title" style="font-size:52px;line-height:1.08">${esc(I.title)}${isBi() ? `<span class="ar" style="font-size:34px">${esc(I.titleAr)}</span>` : ''}</h1>`;
    return {
      bg: 'bg-08', html: `
      <div class="abs" style="left:110px;top:70px;width:${isAr() ? 1180 : 1260}px">${ttl}</div>
      <div class="abs card" style="left:110px;top:${isBi() ? 300 : 250}px;width:1270px"><table class="tbl small-tbl">${head}${rows}</table></div>
      <div class="abs" style="left:700px;top:${isBi() ? 640 : 590}px;width:680px">${note(I.note, I.noteAr)}</div>`,
      foot: 'left:760px;bottom:40px', footLight: true
    };
  },
  terms(part, items, start, total) {
    const cont = part > 0;
    const t1 = cont ? 'Terms and conditions (continued)' : 'Terms and conditions';
    const t2 = cont ? 'الشروط والأحكام (تابع)' : 'الشروط والأحكام';
    const body = items.map((t, i) => {
      const n = start + i + 1;
      if (isBi()) return `<div class="t">${fv(t.en)}</div><div class="n">${n}</div><div class="t ar">${fv(t.ar, 1)}</div>`;
      return `<div class="n">${n}</div><div class="t ${isAr() ? 'ar' : ''}">${isAr() ? fv(t.ar || t.en, 1) : fv(t.en)}</div>`;
    }).join('');
    const head = isBi()
      ? `<div style="display:flex;justify-content:space-between;align-items:flex-end"><h1 class="s-title" style="font-size:58px">${t1}</h1><h1 class="s-title ar" style="font-size:52px;font-family:Cairo;direction:rtl">${t2}</h1></div>`
      : title(P(t1, t2), '').replace('s-title', `s-title${isAr() ? ' ar' : ''}" style="font-size:62px`);
    return {
      bg: 'bg-03', html: `
      <div class="abs" style="left:110px;top:175px;width:1700px">${head}</div>
      <div class="abs terms ${isBi() ? '' : 'one'}" style="left:110px;top:290px;width:1700px">${body}</div>`,
      foot: 'right:260px;bottom:40px'
    };
  },
  closing() {
    const c = S.closing;
    const cards = [
      c.name && `<div><small>${isAr() ? 'مدير الحساب' : esc(c.role || 'Account manager')}</small>${esc(c.name)}</div>`,
      c.phone && `<div><small>${isAr() ? 'الهاتف' : 'Phone'}</small><span dir="ltr">${esc(c.phone)}</span></div>`,
      c.email && `<div><small>${isAr() ? 'البريد' : 'Email'}</small>${esc(c.email)}</div>`,
      c.web && `<div><small>${isAr() ? 'الموقع' : 'Website'}</small>${esc(c.web)}</div>`
    ].filter(Boolean).join('');
    return {
      bg: 'bg-01', html: `
      <div class="abs" style="left:560px;top:110px;width:860px;text-align:center">
        <div class="logo" style="font-size:64px;margin-bottom:28px"><img src="${AS}s-mark.png" alt="">hiply</div>
        <h1 class="s-title" style="font-size:120px;color:var(--blue)">${esc(P(c.title, c.titleAr))}</h1>
        ${isBi() ? `<div class="ar" style="font:800 56px Cairo;color:var(--navy);margin-top:8px">${esc(c.titleAr)}</div>` : ''}
        <div style="font-size:28px;color:var(--muted);margin-top:18px" ${isAr() ? 'class="ar"' : ''}>${esc(P(c.msg, c.msgAr))}</div>
        ${isBi() && c.msgAr ? `<div class="ar" style="font-size:24px;color:var(--muted);margin-top:4px">${esc(c.msgAr)}</div>` : ''}
        <div class="contact" style="justify-content:center">${cards}</div>
      </div>`
    };
  }
};

function buildSlides() {
  const out = [];
  const on = S.slides;
  const order = ['cover', 'about', 'delivery', 'sizes', 'bulky', 'zones', 'remote', 'cod', 'extras', 'insurance', 'terms', 'closing'];
  for (const k of order) {
    if (!on[k]) continue;
    if (k === 'terms') {
      const T = S.terms, pages = Math.ceil(T.length / 5), per = Math.ceil(T.length / Math.max(1, pages));
      for (let i = 0; i < T.length; i += per) out.push({ key: 'terms', ...SLIDES.terms(i / per, T.slice(i, i + per), i) });
    } else out.push({ key: k, ...SLIDES[k]() });
  }
  return out.map((s, i) => {
    const n = i + 1;
    const f = (s.foot && n > 1) ? foot(s.foot + (s.footLight ? ';color:#fff' : ''), n, s.footLight) : '';
    return { key: s.key, html: `<div class="slide ${s.dark ? 'on-dark' : ''} ${isAr() ? 'rtl' : ''}" style="background-image:url(${AS}${s.bg}.jpg)">${s.html}${s.after || ''}${f}</div>` };
  });
}


/* ---------------- editor ---------------- */
const F = (path, label, o = {}) => {
  const v = getPath(path) ?? '';
  const t = o.type || 'text';
  const dir = o.ar ? ' dir="rtl"' : ' dir="ltr"';
  const inp = t === 'textarea'
    ? `<textarea data-p="${path}"${dir} rows="${o.rows || 2}">${esc(v)}</textarea>`
    : `<input type="${t}" data-p="${path}" value="${esc(v)}"${dir}${t === 'number' ? ' step="any"' : ''}>`;
  return `<label class="fld" ${o.span ? `style="grid-column:span ${o.span}"` : ''}><span>${U(label)}</span>${inp}</label>`;
};
function sec(id, n, label, body, open) {
  const tog = S.slides[id] !== undefined ? `<label class="toggle" data-stop><input type="checkbox" data-slide="${id}" ${S.slides[id] ? 'checked' : ''}> ${T('show', 'يظهر')}</label>` : '';
  return `<details class="sec" data-sec="${id}" ${open ? 'open' : ''}><summary><span class="num">${n}</span><span class="sec-t">${U(label)}</span>${tog}<span class="chev">›</span></summary><div class="sec-body">${body}</div></details>`;
}
function list(key, render, blank, addLabel) {
  const arr = getPath(key);
  return arr.map((_, i) => `<div class="row-card"><button class="rm" data-rm="${key}" data-i="${i}" title="${T('Remove', 'شيل')}" aria-label="${T('Remove', 'شيل')}">✕</button>${render(`${key}.${i}`, i)}</div>`).join('')
    + `<button class="add" data-add="${key}" data-blank='${esc(JSON.stringify(blank))}'>+ ${U(addLabel)}</button>`;
}

function renderForm() {
  const open = new Set([...form.querySelectorAll('details[open]')].map(d => d.dataset.sec));
  if (!form.children.length || form.dataset.mode !== S.mode) ['client', 'delivery', 'c-main'].forEach(x => open.add(x));
  form.dataset.mode = S.mode;
  const zs = S.zones;

  const priceGrid = `<div class="price-wrap"><table class="pgrid"><tr><th>${T('Service', 'الخدمة')}</th>${zs.map((z, j) => `<th title="${esc(z.en)}">Z${j + 1} ${esc(z.en.split(/[ ,&]/)[0])}</th>`).join('')}<th></th></tr>
    ${S.services.map((s, i) => `<tr><td><input type="text" data-p="services.${i}.en" value="${esc(s.en)}"></td>${zs.map((_, j) => `<td><input type="number" data-p="services.${i}.prices.${j}" value="${esc(s.prices[j] ?? '')}"></td>`).join('')}<td><button class="rm" data-rm="services" data-i="${i}" title="${T('Remove', 'شيل')}" aria-label="${T('Remove', 'شيل')}">✕</button></td></tr>`).join('')}
    </table></div>
    <details style="margin-bottom:10px"><summary class="hint" style="cursor:pointer">${T('Arabic service names', 'أسماء الخدمات بالعربي')}</summary>${S.services.map((s, i) => F(`services.${i}.ar`, s.en, { ar: true })).join('')}</details>
    <button class="add" data-add="services" data-blank='${esc(JSON.stringify({ en: 'New service', ar: '', prices: zs.map(() => '') }))}'>+ ${T('Add service row', 'ضيف صف خدمة')}</button>`;

  const parts = [
    sec('client', 1, S.mode === 'contract' ? 'Client & language' : 'Client & offer', `
      <div class="fld"><span>${T('Language of the offer and contract', 'لغة العرض والعقد')}</span><div class="seg" id="langSeg">
        ${[['en', 'English'], ['bi', T('English + Arabic', 'إنجليزي + عربي')], ['ar', 'العربية']].map(([k, l]) => `<button data-lang="${k}" class="${S.lang === k ? 'on' : ''}">${l}</button>`).join('')}</div></div>
      <div class="grid2">
        ${F('client.name', 'Client company name', { span: 2 })}
        <label class="fld" style="grid-column:span 2"><span>${T('Client logo (optional, shows on the cover)', 'لوجو العميل (اختياري، بيظهر على الغلاف)')}</span>
          <div style="display:flex;gap:10px;align-items:center">${S.client.logo ? `<img class="logo-prev" src="${esc(S.client.logo)}">` : ''}
          <label class="btn sm ghost">${T('Upload', 'ارفع')}<input type="file" id="logoUp" accept="image/*" hidden></label>
          ${S.client.logo ? `<button type="button" class="btn sm bad" id="logoRm">${T('Remove', 'شيل')}</button>` : ''}</div></label>
        ${F('offer.title', 'Offer title')}${F('offer.titleAr', 'Offer title (AR)', { ar: true })}
        ${F('offer.year', 'Year')}${F('offer.footer', 'Footer date')}
        ${F('offer.effective', 'Effective line')}${F('offer.effectiveAr', 'Effective line (AR)', { ar: true })}
        ${F('offer.currency', 'Currency')}${F('offer.vat', 'Tax note')}
      </div>`),
    sec('delivery', 2, 'Delivery prices', `
      <p class="hint">Price per order for each zone. The first row is highlighted as the hero price. Zones are edited in section 5.</p>
      <div class="tools"><span>${T('Change all prices by', 'غير كل الأسعار بنسبة')}</span>
        <input type="number" id="adjPct" value="-5" step="any" dir="ltr"> %
        <select id="adjRound"><option value="1">${T('round to 1', 'قرب لأقرب 1')}</option><option value="5">${T('round to 5', 'قرب لأقرب 5')}</option><option value="0.5">${T('round to 0.5', 'قرب لأقرب 0.5')}</option></select>
        <button type="button" class="btn sm ghost" id="adjGo">${T('Apply', 'طبق')}</button></div>
      ${priceGrid}
      <div style="margin-top:12px">${F('deliveryNote', 'Note under table')}${F('deliveryNoteAr', 'Note (AR)', { ar: true })}</div>`),
    sec('sizes', 3, 'Size fees', `<p class="hint">Fee 0 shows as Free.</p>` + list('sizes', p => `<div class="grid2">${F(p + '.en', 'Size')}${F(p + '.ar', 'Size (AR)', { ar: true })}${F(p + '.dim', 'Dimensions (cm)')}${F(p + '.fee', 'Extra fee', { type: 'number' })}</div>`, { en: 'New size', ar: '', dim: '', fee: 0 }, 'Add size')
      + `<div style="margin-top:10px">${F('sizesNote', 'Note')}${F('sizesNoteAr', 'Note (AR)', { ar: true })}</div>`),
    sec('bulky', 4, 'Light bulky shipments', `<p class="hint">The slide shows every delivery price plus this extra amount.</p>${F('bulky.extra', 'Light bulky extra per order', { type: 'number' })}${F('bulky.note', 'Note', { type: 'textarea' })}${F('bulky.noteAr', 'Note (AR)', { type: 'textarea', ar: true })}`),
    sec('zones', 5, 'Zones & coverage', `<p class="hint">Adding or removing a zone adds or removes its price column.</p>` + list('zones', p => `<div class="grid2">${F(p + '.en', 'Zone name')}${F(p + '.ar', 'Zone name (AR)', { ar: true })}${F(p + '.cEn', 'Coverage', { type: 'textarea' })}${F(p + '.cAr', 'Coverage (AR)', { type: 'textarea', ar: true })}</div>`, { en: 'New zone', ar: '', cEn: '', cAr: '' }, 'Add zone')),
    sec('remote', 6, 'Remote areas', `${F('remote.fee', 'Drop off zone fee per order', { type: 'number' })}` + list('remote.rows', p => `<div class="grid2">${F(p + '.en', 'Area')}${F(p + '.ar', 'Area (AR)', { ar: true })}${F(p + '.aEn', 'Areas', { type: 'textarea', rows: 3 })}${F(p + '.aAr', 'Areas (AR)', { type: 'textarea', rows: 3, ar: true })}</div>`, { en: '', ar: '', aEn: '', aAr: '' }, 'Add area')),
    sec('cod', 7, 'COD fees', list('cod', p => `<div class="grid2">${F(p + '.en', 'Item')}${F(p + '.ar', 'Item (AR)', { ar: true })}${F(p + '.fEn', 'Fee')}${F(p + '.fAr', 'Fee (AR)', { ar: true })}</div>`, { en: '', ar: '', fEn: '', fAr: '' }, 'Add COD row')),
    sec('extras', 8, 'Value added services', list('extras', p => `<div class="grid3">${F(p + '.en', 'Service')}${F(p + '.ar', 'Service (AR)', { ar: true })}${F(p + '.price', 'Price', { type: 'number' })}${F(p + '.uEn', 'Unit')}${F(p + '.uAr', 'Unit (AR)', { ar: true })}${F(p + '.zEn', 'Zones')}</div><div class="grid2">${F(p + '.nEn', 'Explanation', { type: 'textarea' })}${F(p + '.nAr', 'Explanation (AR)', { type: 'textarea', ar: true })}</div>`, { en: 'New service', ar: '', price: 0, uEn: 'per order', uAr: 'لكل شحنة', zEn: 'All zones', zAr: 'جميع المناطق', nEn: '', nAr: '' }, 'Add service')),
    sec('insurance', 9, 'Insurance', `${F('insurance.title', 'Headline', { type: 'textarea' })}${F('insurance.titleAr', 'Headline (AR)', { type: 'textarea', ar: true })}` + list('insurance.rows', p => `<div class="grid3">${F(p + '.en', 'Plan')}${F(p + '.ar', 'Plan (AR)', { ar: true })}${F(p + '.pct', 'Cost % of value')}${F(p + '.min', 'Min', { type: 'number' })}${F(p + '.max', 'Max', { type: 'number' })}${F(p + '.comp', 'Max compensation', { type: 'number' })}${F(p + '.cEn', 'Case')}${F(p + '.cAr', 'Case (AR)', { ar: true })}</div>`, { en: 'New plan', ar: '', pct: '1%', min: 0, max: 0, cEn: 'Damage', cAr: 'تلف', comp: 0 }, 'Add plan')),
    keyTermsSection(),
    sec('terms', 10, 'Terms & conditions', `<p class="hint">The same list is printed in the contract (Annex 1, commercial terms). Use ${'{{'}vat${'}}'} and the other key terms instead of typing numbers, so the offer and the contract stay the same. Extra slides are added automatically.</p>`.replace(/<p class="hint">.*<\/p>/, `<p class="hint">${T("The same list is printed in the contract (Annex 1, commercial terms). Use {{vat}} and the other key terms instead of typing numbers, so the offer and the contract stay the same. Extra slides are added automatically.", "نفس القائمة بتتطبع في العقد (ملحق 1، الشروط التجارية). استخدم {{vat}} وباقي الشروط الأساسية بدل ما تكتب أرقام، علشان العرض والعقد يفضلوا زي بعض. الشرايح الزيادة بتتضاف لوحدها.")}</p>`) + list('terms', p => `${stdMark(p)}${F(p + '.en', 'Term', { type: 'textarea' })}${F(p + '.ar', 'Term (AR)', { type: 'textarea', ar: true })}`, { en: '', ar: '' }, 'Add term')),
    sec('about', 11, 'Services intro slide', list('about', p => `<div class="grid2">${F(p + '.en', 'Title')}${F(p + '.ar', 'Title (AR)', { ar: true })}${F(p + '.dEn', 'Text', { type: 'textarea' })}${F(p + '.dAr', 'Text (AR)', { type: 'textarea', ar: true })}</div>`, { en: '', ar: '', dEn: '', dAr: '' }, 'Add item')),
    sec('closing', 12, 'Closing & contact', `<div class="grid2">${F('closing.title', 'Title')}${F('closing.titleAr', 'Title (AR)', { ar: true })}${F('closing.msg', 'Message')}${F('closing.msgAr', 'Message (AR)', { ar: true })}${F('closing.name', 'Account manager')}${F('closing.role', 'Role')}${F('closing.phone', 'Phone')}${F('closing.email', 'Email')}${F('closing.web', 'Website')}</div>`),
    sec('cover', 13, 'Cover & slide list', `<p class="hint">Turn slides on or off.</p><div class="grid2">${Object.keys(S.slides).map(k => `<label class="toggle"><input type="checkbox" data-slide="${k}" ${S.slides[k] ? 'checked' : ''}> ${slideName(k)}</label>`).join('')}</div>`)
  ];
  const html = (S.mode === 'contract' ? parts[0] + contractSections() : parts.join('')).replace(/<p class="hint">([^<$]*)<\/p>/g, (_, h) => `<p class="hint">${U(h)}</p>`);
  form.innerHTML = html;
  form.querySelectorAll('[data-stop]').forEach(l => l.addEventListener('click', e => e.stopPropagation())); // no inline handlers (Content Security Policy)
  form.querySelectorAll('details.sec').forEach(d => { if (open.has(d.dataset.sec)) d.open = true; });
}

/* events */

/* events */
function bindForm() {
form.addEventListener('input', e => {
  const p = e.target.dataset.p;
  if (!p) return;
  let v = e.target.value;
  if (e.target.type === 'number') v = v === '' ? '' : Number(v);
  setPath(p, v);
  scheduleRender();
});
form.addEventListener('change', e => {
  if (e.target.dataset.bool) { setPath(e.target.dataset.bool, e.target.checked); scheduleRender(); return; }
  const sl = e.target.dataset.slide;
  if (sl) { S.slides[sl] = e.target.checked; form.querySelectorAll(`[data-slide="${sl}"]`).forEach(x => x.checked = e.target.checked); scheduleRender(); }
  if (e.target.id === 'logoUp' && e.target.files[0]) {
    const fr = new FileReader();
    fr.onload = () => shrinkImage(fr.result, 600).then(d => { S.client.logo = d; renderForm(); scheduleRender(); });
    fr.readAsDataURL(e.target.files[0]);
  }
});
form.addEventListener('click', e => {
  const t = e.target;
  if (t.dataset.reset) { setPath(t.dataset.reset, JSON.parse(JSON.stringify(stdPath(t.dataset.reset)))); renderForm(); scheduleRender(); return; }
  if (t.dataset.lang) { S.lang = t.dataset.lang; renderForm(); scheduleRender(); return; }
  if (t.id === 'logoRm') { S.client.logo = ''; renderForm(); scheduleRender(); return; }
  if (t.dataset.add) {
    const key = t.dataset.add, blank = JSON.parse(t.dataset.blank);
    getPath(key).push(blank);
    if (key === 'zones') S.services.forEach(s => s.prices.push(''));
    renderForm(); scheduleRender(); return;
  }
  if (t.dataset.rm) {
    const key = t.dataset.rm, i = Number(t.dataset.i);
    getPath(key).splice(i, 1);
    if (key === 'zones') S.services.forEach(s => s.prices.splice(i, 1));
    renderForm(); scheduleRender(); return;
  }
  if (t.id === 'adjGo') {
    const pct = Number(form.querySelector('#adjPct').value) || 0;
    const r = Number(form.querySelector('#adjRound').value) || 1;
    S.services.forEach(s => s.prices = s.prices.map(p => p === '' ? '' : Math.round((Number(p) * (1 + pct / 100)) / r) * r));
    renderForm(); scheduleRender();
  }
});

}

function shrinkImage(src, max) {
  return new Promise(res => {
    const im = new Image();
    im.onload = () => {
      const k = Math.min(1, max / Math.max(im.width, im.height));
      const c = document.createElement('canvas'); c.width = im.width * k; c.height = im.height * k;
      c.getContext('2d').drawImage(im, 0, 0, c.width, c.height);
      res(c.toDataURL('image/png'));
    };
    im.src = src;
  });
}


/* ---------------- preview ---------------- */
let renderT = 0;
function scheduleRender() { clearTimeout(renderT); renderT = setTimeout(renderDeck, 90); persist(); }
const narrow = () => innerWidth < 960;
function renderDeck() {
  if (!deckBox || !S) return;
  const pv = $id('bPreview'); if (!pv) return;
  const w = Math.max(240, pv.clientWidth - 32), z = narrow() ? 1 : Number($id('bZoom').value) / 100;
  if (S.mode === 'contract') {
    const pages = buildContractPages();
    const k = Math.min(1.25, Math.max(0.25, w / 794 * (narrow() ? 1 : z * 0.75)));
    deckBox.innerHTML = pages.map((p, i) => `<div class="slide-wrap"><div class="slide-tag">${T('Page', 'صفحة')} ${i + 1}</div><div class="slide-holder" style="width:${794 * k}px;height:${1123 * k}px">${p}</div></div>`).join('');
    deckBox.querySelectorAll('.page').forEach(el => { el.style.transform = `scale(${k})`; });
    $id('bCount').textContent = `${T('Contract', 'العقد')} · ${pages.length} ${T('pages', 'صفحات')} · ${S.contract.party.name || S.client.name}`;
    return;
  }
  const sl = buildSlides(), k = Math.max(0.12, (w / 1920) * z);
  deckBox.innerHTML = sl.map((s, i) => `<div class="slide-wrap"><div class="slide-tag">${i + 1} · ${slideName(s.key)}</div><div class="slide-holder" style="width:${1920 * k}px;height:${1080 * k}px">${s.html}</div></div>`).join('');
  deckBox.querySelectorAll('.slide').forEach(el => { el.style.transform = `scale(${k})`; });
  $id('bCount').textContent = `${sl.length} ${T('slides', 'شرايح')} · ${S.client.name}`;
}
window.addEventListener('resize', () => { if (rootEl) { fitBody(); renderDeck(); } if (!pr.hidden) pShow(); });
/** On a computer the editor and the preview scroll on their own, filling the window under the top bar. */
function fitBody() {
  const b = $id('bBody'); if (!b) return;
  if (narrow()) { b.style.height = ''; return; }
  b.style.height = Math.max(420, innerHeight - b.getBoundingClientRect().top - window.scrollY - 16) + 'px';
}

/* ---------------- PDF: the browser's own print to PDF, one slide (1920x1080) or one A4 page per sheet ---------------- */
function exportPages() { return S.mode === 'contract' ? buildContractPages() : buildSlides().map(s => s.html); }
function pdfName() { return S.mode === 'contract' ? `Shiply agreement ${S.contract.party.name || S.client.name}` : `Shiply offer ${S.client.name}`; }
let oldTitle = null;
function endPrint() {
  document.body.classList.remove('bld-printing');
  const ps = document.getElementById('bldPageSize'); if (ps) ps.remove();
  if (oldTitle !== null) { document.title = oldTitle; oldTitle = null; }
}
window.addEventListener('afterprint', endPrint);
async function exportPdf() {
  endPrint();
  let host = document.getElementById('bldPrint');
  if (!host) { host = document.createElement('div'); host.id = 'bldPrint'; document.body.appendChild(host); }
  const box = shadowBox(host, 'print');
  box.innerHTML = exportPages().join('');
  const ps = document.createElement('style'); ps.id = 'bldPageSize'; // last in the page, so it wins over any other @page rule
  ps.textContent = S.mode === 'contract' ? '@page{size:A4;margin:0}' : '@page{size:1920px 1080px;margin:0}';
  document.head.appendChild(ps);
  document.body.classList.add('bld-printing');
  oldTitle = document.title; document.title = pdfName();
  await document.fonts.ready;
  await Promise.all([...box.querySelectorAll('img')].map(i => i.complete ? 0 : new Promise(r => { i.onload = i.onerror = r; })));
  window.print();
}

/* ---------------- presenter: full screen, arrows or a tap to move ---------------- */
const pr = document.createElement('div'); pr.id = 'bldPresenter'; pr.hidden = true;
pr.innerHTML = `<div id="bldStage"></div><div class="p-nav"><button type="button" data-p="prev" aria-label="Previous">‹</button><span id="bldPIdx"></span><button type="button" data-p="next" aria-label="Next">›</button><button type="button" data-p="close" aria-label="Close">✕</button></div>`;
let pIdx = 0, pSlides = [], stageBox = null;
function pShow() {
  const k = Math.min(innerWidth / 1920, innerHeight / 1080);
  stageBox.style.width = 1920 * k + 'px'; stageBox.style.height = 1080 * k + 'px';
  stageBox.innerHTML = pSlides[pIdx].html;
  stageBox.firstElementChild.style.transform = `scale(${k})`;
  pr.querySelector('#bldPIdx').textContent = `${pIdx + 1} / ${pSlides.length}`;
}
function present() {
  if (!pr.isConnected) document.body.appendChild(pr);
  stageBox = shadowBox(pr.querySelector('#bldStage'), 'stage');
  pSlides = buildSlides(); pIdx = 0; pr.hidden = false; pShow();
  pr.requestFullscreen?.().catch(() => { });
}
function pClose() { if (pr.hidden) return; pr.hidden = true; if (document.fullscreenElement) document.exitFullscreen().catch(() => { }); }
const pMove = d => { pIdx = Math.max(0, Math.min(pSlides.length - 1, pIdx + d)); pShow(); };
pr.addEventListener('click', e => { const b = e.target.closest('[data-p]'); if (!b) return pMove(1); if (b.dataset.p === 'close') pClose(); else pMove(b.dataset.p === 'prev' ? -1 : 1); });
document.addEventListener('keydown', e => {
  if (pr.hidden) return;
  if (['ArrowRight', 'PageDown', ' '].includes(e.key)) { e.preventDefault(); pMove(1); }
  if (['ArrowLeft', 'PageUp'].includes(e.key)) pMove(-1);
  if (e.key === 'Escape') pClose();
});
document.addEventListener('fullscreenchange', () => { if (!pr.hidden) { if (!document.fullscreenElement && !narrow()) pClose(); else pShow(); } });

/* ---------------- the page around it: breadcrumbs, offer and contract tabs, actions ---------------- */
const isBuilderHash = h => /^#\/deals\/(standard(\/(offer|contract))?|\d+\/(offer|contract))\/?$/.test(h || '');
window.addEventListener('hashchange', () => { if (rootEl && !isBuilderHash(location.hash)) close(); });
function base() { return EDIT_STANDARD ? '#/deals/standard' : '#/deals/' + DEAL.id; }
function head() {
  const d = DEAL, crumbs = EDIT_STANDARD
    ? [[t('m_offers'), '#/deals'], [T('Company standard', 'المعيار بتاع الشركة'), null]]
    : dealCrumbs(d).concat([[S.mode === 'contract' ? T('Contract', 'العقد') : T('Offer', 'العرض'), null]]);
  return `<nav class="crumbs" aria-label="${T('You are here', 'انت هنا')}">${crumbs.map(([l, h], i) => (h ? `<a href="${h}"><bdi>${esc(l)}</bdi></a>` : `<b><bdi>${esc(l)}</bdi></b>`) + (i < crumbs.length - 1 ? '<span class="sep">›</span>' : '')).join('')}</nav>
    <div class="bld-bar">
      <div class="seg" role="tablist">${[['offer', T('Offer', 'العرض')], ['contract', T('Contract', 'العقد')]].map(([m, l]) => `<a role="tab" href="${base()}/${m}" data-mode="${m}" class="${S.mode === m ? 'on' : ''}">${l}</a>`).join('')}</div>
      ${d ? chip(d.status) : ''}<span class="std-state" id="bStd"></span><span class="save-state" id="bSave"></span>
      <div class="sp"></div>
      <button type="button" class="btn ghost" id="bPresent">▶ ${T('Present', 'اعرض')}</button>
      <button type="button" class="btn pri" id="bPdf">${T('Export PDF', 'نزله PDF')}</button>
    </div>
    <div class="lock-bar" id="bLock" hidden></div>`;
}
function setMode(m) {
  S.mode = m === 'contract' ? 'contract' : 'offer';
  rootEl.dataset.mode = S.mode;
  $id('bHead').innerHTML = head(); bindHead();
  setTitle((EDIT_STANDARD ? T('Company standard', 'المعيار بتاع الشركة') : DEAL.client) + ' · ' + (S.mode === 'contract' ? T('Contract', 'العقد') : T('Offer', 'العرض')));
  if (lockText) { $id('bLock').textContent = lockText; $id('bLock').hidden = false; }
  setSave(readOnly ? T('Read only', 'للقراية بس') : T('Every change saves by itself', 'كل تعديل بيتحفظ لوحده'));
  showStd(); renderForm(); renderDeck();
}
function bindHead() {
  $id('bPresent').onclick = present;
  $id('bPdf').onclick = exportPdf;
}
let lockText = '';

/** Opens the builder in the page: { dealId, standard, mode }. Reuses what is open when only the tab changes. */
async function open(el, o) {
  const key = o.standard ? 'std' : 'deal' + o.dealId;
  el.classList.add('bld-wide');
  if (rootEl && openKey === key) { el.innerHTML = ''; el.appendChild(rootEl); setMode(o.mode); fitBody(); return; }
  await close(true);
  el.classList.add('bld-wide');
  await ensureCss();
  let j;
  if (o.standard) {
    j = await get('salesStandard');
    EDIT_STANDARD = true; DEAL = null; STD = j.standard;
    S = merge(defaults(), j.standard || {}); readOnly = !j.can_edit;
    lockText = readOnly ? T('Only the CEO changes the company standard. You can look at it, present it and export it.', 'المعيار بتاع الشركة بيغيره الرئيس التنفيذي بس. تقدر تشوفه وتعرضه وتنزله.')
      : T('You are editing the company standard. Every new deal starts from it; deals already made keep their own copy.', 'انت بتعدل المعيار بتاع الشركة. كل صفقة جديدة بتبدأ منه؛ الصفقات اللي اتعملت قبل كده بتفضل بنسختها.');
  } else {
    j = await get('deal', { id: o.dealId });
    EDIT_STANDARD = false; DEAL = j.deal; STD = j.standard;
    S = merge(defaults(), j.deal.data || j.standard || {}); readOnly = !j.deal.can_edit;
    lockText = !readOnly ? '' : j.deal.locked ? T(`Contract ${j.deal.contract_no} is issued and locked. To change it, reopen the deal from its page.`, `العقد ${j.deal.contract_no} اتصدر واتقفل. علشان تغيره افتح الصفقة تاني من صفحتها.`)
      : T('You can view this deal; only its owner and sales managers can change it.', 'تقدر تشوف الصفقة دي؛ صاحبها ومديرين المبيعات بس اللي يغيروها.');
  }
  openKey = key; dirty = false;
  rootEl = document.createElement('div'); rootEl.className = 'bld';
  rootEl.innerHTML = `<div class="bld-head" id="bHead"></div>
    <div class="seg bld-panes" role="tablist"><button type="button" data-pane="edit" class="on">${T('Edit', 'تعديل')}</button><button type="button" data-pane="preview">${T('Preview', 'المعاينة')}</button></div>
    <div class="bld-body" id="bBody" data-pane="edit">
      <aside class="bld-ed"><fieldset id="bFormSet"><div id="bForm" class="bld-form"></div></fieldset></aside>
      <section class="bld-pv" id="bPreview"><div class="pv-bar"><span id="bCount"></span><label class="zoom">${T('Zoom', 'التكبير')} <input type="range" id="bZoom" min="30" max="100" value="80"></label></div><div id="bDeck"></div></section>
    </div>`;
  el.innerHTML = ''; el.appendChild(rootEl);
  form = $id('bForm'); bindForm();
  deckBox = shadowBox($id('bDeck'), 'deck');
  $id('bFormSet').disabled = readOnly;
  $id('bZoom').addEventListener('input', renderDeck);
  rootEl.querySelector('.bld-panes').addEventListener('click', e => {
    const b = e.target.closest('[data-pane]'); if (!b) return;
    rootEl.querySelectorAll('.bld-panes [data-pane]').forEach(x => x.classList.toggle('on', x === b));
    $id('bBody').dataset.pane = b.dataset.pane; renderDeck();
  });
  setMode(o.mode); fitBody(); renderDeck();
  document.fonts?.ready.then(() => { if (rootEl) renderDeck(); });
}
/** Leaves the builder: saves what is waiting, closes the presenter. Returns when the last save is done. */
function close(keepWide) {
  const p = saveNow();
  pClose();
  if (rootEl) { rootEl.remove(); rootEl = null; }
  openKey = null; form = null; deckBox = null;
  if (!keepWide) document.getElementById('page')?.classList.remove('bld-wide');
  return p.catch(() => { });
}
window.Builder = { open, close, idle: () => (saving || Promise.resolve()).catch(() => { }), isBuilderHash };
})();
