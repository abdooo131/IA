/* Shiply Contract Builder
   A4 service agreement built from the same deal as the offer: same prices, same
   key terms (S.k) and the same commercial terms list, printed in Annex 1.
   Loaded before app.js; uses its helpers (S, esc, num, F, sec, list) at call time. */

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
    <header class="ph"><div class="logo light"><img src="assets/s-mark-white.png" alt="">hiply</div><div class="ph-r">${head}<small>${esc(C.no)}</small></div></header>
    <div class="pb">${body}</div>
    <footer class="pf"><span>Shiply × ${esc(C.party.name || S.client.name)}</span><span>${S.lang === 'ar' ? `صفحة ${n} من ${total}` : `Page ${n} of ${total}`}</span><span class="ini">${S.lang === 'ar' ? 'توقيع مختصر' : 'Initials'} <i></i><i></i></span></footer>
  </div>`;
}
let measureBox = null;
function buildContractPages() {
  if (!measureBox) {
    measureBox = document.createElement('div');
    measureBox.style.cssText = 'position:absolute;left:-20000px;top:0;visibility:hidden';
    document.body.appendChild(measureBox);
  }
  measureBox.innerHTML = pageShell('', 0, 0);
  const pb = measureBox.querySelector('.pb');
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
        <label class="fld"><span>Agreement number</span><input type="text" value="${esc(S.contract.no || 'Given when the contract is issued')}" disabled></label>${F(`${P}.date`, 'Signing date')}
        ${F(`${P}.city`, 'City')}${F(`${P}.dateAr`, 'Signing date (AR)', { ar: true })}
        ${F(`${P}.cityAr`, 'City (AR)', { ar: true })}
        ${F(`${P}.prevail`, 'Prevailing language')}${F(`${P}.prevailAr`, 'Prevailing language (AR)', { ar: true })}
      </div><p class="hint">Start date, duration, notice, payment days, attempts and liability are key terms: edit them in section K, shared with the offer.</p>`),
    keyTermsSection(),
    sec('c-shiply', 'B', 'First party: Shiply', partyF('shiply', true)),
    sec('c-party', 'C', 'Second party: Client', partyF('party', false)),
    sec('c-clauses', 'D', 'Clauses', `<p class="hint">Words in double braces are filled from the key terms and agreement details: ${VARS_HINT} {{city}} {{date}} {{prevail}}. Arabic text uses the Arabic versions automatically. A clause you change for this client is marked; the standard is kept so you can go back to it.</p>`
      + list(`${P}.clauses`, p => `${stdMark(p)}<div class="grid2">${F(p + '.tEn', 'Clause title')}${F(p + '.tAr', 'Clause title (AR)', { ar: true })}${F(p + '.en', 'Text', { type: 'textarea', rows: 4 })}${F(p + '.ar', 'Text (AR)', { type: 'textarea', rows: 4, ar: true })}</div>`, { tEn: 'New clause', tAr: 'بند جديد', en: '', ar: '' }, 'Add clause')),
    sec('c-annex', 'E', 'Annexes & signatures', `<p class="hint">Annex 1 takes its prices and the commercial terms list from the offer, so both always match. Switch to Offer to edit them.</p>
      <label class="toggle"><input type="checkbox" data-bool="contract.annexPrices" ${S.contract.annexPrices ? 'checked' : ''}> Annex 1: financial offer</label><br><br>
      <label class="toggle"><input type="checkbox" data-bool="contract.annexZones" ${S.contract.annexZones ? 'checked' : ''}> Annex 2: zone coverage</label><br><br>
      <label class="toggle"><input type="checkbox" data-bool="contract.signatures" ${S.contract.signatures ? 'checked' : ''}> Signature block</label>`)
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
