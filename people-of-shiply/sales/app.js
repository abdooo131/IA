/* People of Shiply · Offers and contracts
   One deal = one set of prices and terms. The offer deck and the contract are two
   views of the same data, so they can never disagree. Key terms (S.k) are written
   once and filled into the offer's terms slide, the contract clauses and the annex.
   Deals are stored on the People of Shiply server; nothing is kept in the browser. */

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

/* ---------------- state ---------------- */
let S = defaults();
let STD = null;            // the company standard this deal is compared with
let DEAL = null;           // { id, number, status, locked, can_edit, ... } or null when editing the standard
const EDIT_STANDARD = new URLSearchParams(location.search).has('standard');
let CSRF = '', saveT = 0, readOnly = false;

/* ---------------- server ---------------- */
async function api(action, body, get) {
  const r = await fetch('../api/?a=' + action + (get ? '&' + new URLSearchParams(get) : ''), get ? { credentials: 'same-origin' } :
    { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF': CSRF }, body: JSON.stringify(body || {}) });
  let j; try { j = await r.json(); } catch (e) { j = { ok: false, error: 'server_error' }; }
  if (j.csrf) CSRF = j.csrf;
  if (!j.ok) throw Object.assign(new Error(j.error || 'error'), { code: j.error });
  return j;
}
function persist() {
  if (readOnly) return;
  setSave('Saving…');
  clearTimeout(saveT);
  saveT = setTimeout(async () => {
    try {
      if (EDIT_STANDARD) await api('salesStandardSave', { data: S });
      else await api('dealSave', { id: DEAL.id, data: S });
      setSave('Saved ' + new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }));
    } catch (e) { setSave('Not saved: ' + (e.code || 'error') + '. Your changes stay on this page; try again.', true); }
  }, 900);
  showStd();
}
function setSave(t, bad) { const el = document.getElementById('saveState'); el.textContent = t; el.style.color = bad ? '#B42318' : ''; }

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
  const el = document.getElementById('stdState');
  if (EDIT_STANDARD) { el.textContent = 'Company standard'; el.className = 'std-state'; return; }
  const c = changes();
  el.textContent = c.length ? 'Changed from standard: ' + c.map(x => x.label).join(', ') : 'Same as the company standard';
  el.className = 'std-state' + (c.length ? ' changed' : '');
  refreshMarks();
}
/* mark an item that differs from the standard, with a way back */
function stdMark(p) { return STD && !EDIT_STANDARD ? `<div data-mark="${p}">${markHtml(p)}</div>` : ''; }
function refreshMarks() { document.querySelectorAll('[data-mark]').forEach(el => { const h = markHtml(el.dataset.mark); if (el.innerHTML !== h) el.innerHTML = h; }); }
function markHtml(p) {
  const mine = getPath(p), std = stdPath(p);
  if (same(mine, std)) return '';
  if (std === undefined) return `<div class="custom-mark added">Added for this client</div>`;
  return `<div class="custom-mark">Changed for this client <button type="button" class="btn small ghost" data-reset="${p}">Use standard</button></div>`;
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
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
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
        <div class="logo" style="font-size:64px;margin-bottom:28px"><img src="assets/s-mark.png" alt="">hiply</div>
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
    return { key: s.key, html: `<div class="slide ${s.dark ? 'on-dark' : ''} ${isAr() ? 'rtl' : ''}" style="background-image:url(assets/${s.bg}.jpg)">${s.html}${s.after || ''}${f}</div>` };
  });
}

/* ---------------- preview ---------------- */
const deck = document.getElementById('deck');
let renderT = 0;
function scheduleRender() { clearTimeout(renderT); renderT = setTimeout(renderDeck, 90); persist(); }
function scale() {
  const w = document.getElementById('preview').clientWidth - 60;
  return Math.max(0.15, (w / 1920) * (Number(document.getElementById('zoom').value) / 100));
}
const NAMES = { cover: 'Cover', about: 'Services', delivery: 'Delivery offer', sizes: 'Size fees', bulky: 'Light bulky', zones: 'Zone coverage', remote: 'Remote areas', cod: 'COD fees', extras: 'Value added', insurance: 'Insurance', terms: 'Terms', closing: 'Closing' };
function renderDeck() {
  document.body.dataset.mode = S.mode;
  document.querySelectorAll('[data-mode]').forEach(b => b.classList.toggle('on', b.dataset.mode === S.mode));
  if (S.mode === 'contract') {
    const pages = buildContractPages();
    const k = Math.min(1.25, Math.max(0.3, (document.getElementById('preview').clientWidth - 60) / 794 * Number(document.getElementById('zoom').value) / 100 * 0.75));
    deck.innerHTML = pages.map((p, i) => `<div class="slide-wrap"><div class="slide-tag">Page ${i + 1}</div><div class="slide-holder" style="width:${794 * k}px;height:${1123 * k}px">${p}</div></div>`).join('');
    deck.querySelectorAll('.page').forEach(el => { el.style.transform = `scale(${k})`; });
    document.getElementById('slideCount').textContent = `Contract · ${pages.length} pages · ${S.contract.party.name || S.client.name}`;
    return;
  }
  const sl = buildSlides(), k = scale();
  deck.innerHTML = sl.map((s, i) => `<div class="slide-wrap"><div class="slide-tag">${i + 1} · ${NAMES[s.key]}</div><div class="slide-holder" style="width:${1920 * k}px;height:${1080 * k}px">${s.html}</div></div>`).join('');
  deck.querySelectorAll('.slide').forEach(el => { el.style.transform = `scale(${k})`; });
  document.getElementById('slideCount').textContent = `${sl.length} slides · ${S.client.name}`;
}
window.addEventListener('resize', () => renderDeck());
document.getElementById('zoom').addEventListener('input', renderDeck);

/* ---------------- editor ---------------- */
const form = document.getElementById('form');
const F = (path, label, o = {}) => {
  const v = getPath(path) ?? '';
  const t = o.type || 'text';
  const dir = o.ar ? ' dir="rtl"' : '';
  const inp = t === 'textarea'
    ? `<textarea data-p="${path}"${dir} rows="${o.rows || 2}">${esc(v)}</textarea>`
    : `<input type="${t}" data-p="${path}" value="${esc(v)}"${dir}${t === 'number' ? ' step="any"' : ''}>`;
  return `<label class="fld" ${o.span ? `style="grid-column:span ${o.span}"` : ''}><span>${label}</span>${inp}</label>`;
};
function sec(id, n, label, body, open) {
  const tog = S.slides[id] !== undefined ? `<label class="toggle" data-stop><input type="checkbox" data-slide="${id}" ${S.slides[id] ? 'checked' : ''}> show</label>` : '';
  return `<details class="sec" data-sec="${id}" ${open ? 'open' : ''}><summary><span class="num">${n}</span>${label}${tog}<span class="chev">›</span></summary><div class="sec-body">${body}</div></details>`;
}
function list(key, render, blank, addLabel) {
  const arr = getPath(key);
  return arr.map((_, i) => `<div class="row-card"><button class="rm" data-rm="${key}" data-i="${i}" title="Remove">✕</button>${render(`${key}.${i}`, i)}</div>`).join('')
    + `<button class="add" data-add="${key}" data-blank='${esc(JSON.stringify(blank))}'>+ ${addLabel}</button>`;
}

function renderForm() {
  const open = new Set([...form.querySelectorAll('details[open]')].map(d => d.dataset.sec));
  if (!form.children.length || form.dataset.mode !== S.mode) ['client', 'delivery', 'c-main'].forEach(x => open.add(x));
  form.dataset.mode = S.mode;
  const zs = S.zones;

  const priceGrid = `<div class="price-wrap"><table class="pgrid"><tr><th>Service</th>${zs.map((z, j) => `<th title="${esc(z.en)}">Z${j + 1} ${esc(z.en.split(/[ ,&]/)[0])}</th>`).join('')}<th></th></tr>
    ${S.services.map((s, i) => `<tr><td><input type="text" data-p="services.${i}.en" value="${esc(s.en)}"></td>${zs.map((_, j) => `<td><input type="number" data-p="services.${i}.prices.${j}" value="${esc(s.prices[j] ?? '')}"></td>`).join('')}<td><button class="rm btn small ghost" data-rm="services" data-i="${i}">✕</button></td></tr>`).join('')}
    </table></div>
    <details style="margin-bottom:10px"><summary class="hint" style="cursor:pointer">Arabic service names</summary>${S.services.map((s, i) => F(`services.${i}.ar`, s.en, { ar: true })).join('')}</details>
    <button class="add" data-add="services" data-blank='${esc(JSON.stringify({ en: 'New service', ar: '', prices: zs.map(() => '') }))}'>+ Add service row</button>`;

  const parts = [
    sec('client', 1, S.mode === 'contract' ? 'Client & language' : 'Client & offer', `
      <div class="fld"><span>Presentation language</span><div class="seg" id="langSeg">
        ${[['en', 'English'], ['bi', 'English + Arabic'], ['ar', 'Arabic']].map(([k, l]) => `<button data-lang="${k}" class="${S.lang === k ? 'on' : ''}">${l}</button>`).join('')}</div></div>
      <div class="grid2">
        ${F('client.name', 'Client company name', { span: 2 })}
        <label class="fld" style="grid-column:span 2"><span>Client logo (optional, shows on cover)</span>
          <div style="display:flex;gap:10px;align-items:center">${S.client.logo ? `<img class="logo-prev" src="${esc(S.client.logo)}">` : ''}
          <label class="btn small ghost">Upload<input type="file" id="logoUp" accept="image/*" hidden></label>
          ${S.client.logo ? '<button class="btn small ghost danger" id="logoRm">Remove</button>' : ''}</div></label>
        ${F('offer.title', 'Offer title')}${F('offer.titleAr', 'Offer title (AR)', { ar: true })}
        ${F('offer.year', 'Year')}${F('offer.footer', 'Footer date')}
        ${F('offer.effective', 'Effective line')}${F('offer.effectiveAr', 'Effective line (AR)', { ar: true })}
        ${F('offer.currency', 'Currency')}${F('offer.vat', 'Tax note')}
      </div>`),
    sec('delivery', 2, 'Delivery prices', `
      <p class="hint">Price per order for each zone. The first row is highlighted as the hero price. Zones are edited in section 5.</p>
      <div class="tools"><span style="font-size:12px;color:var(--ui-muted)">Change all prices by</span>
        <input type="number" id="adjPct" value="-5" step="any"> %
        <select id="adjRound"><option value="1">round to 1</option><option value="5">round to 5</option><option value="0.5">round to 0.5</option></select>
        <button class="btn small" id="adjGo">Apply</button></div>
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
    sec('terms', 10, 'Terms & conditions', `<p class="hint">The same list is printed in the contract (Annex 1, commercial terms). Use ${'{{'}vat${'}}'} and the other key terms instead of typing numbers, so the offer and the contract stay the same. Extra slides are added automatically.</p>` + list('terms', p => `${stdMark(p)}${F(p + '.en', 'Term', { type: 'textarea' })}${F(p + '.ar', 'Term (AR)', { type: 'textarea', ar: true })}`, { en: '', ar: '' }, 'Add term')),
    sec('about', 11, 'Services intro slide', list('about', p => `<div class="grid2">${F(p + '.en', 'Title')}${F(p + '.ar', 'Title (AR)', { ar: true })}${F(p + '.dEn', 'Text', { type: 'textarea' })}${F(p + '.dAr', 'Text (AR)', { type: 'textarea', ar: true })}</div>`, { en: '', ar: '', dEn: '', dAr: '' }, 'Add item')),
    sec('closing', 12, 'Closing & contact', `<div class="grid2">${F('closing.title', 'Title')}${F('closing.titleAr', 'Title (AR)', { ar: true })}${F('closing.msg', 'Message')}${F('closing.msgAr', 'Message (AR)', { ar: true })}${F('closing.name', 'Account manager')}${F('closing.role', 'Role')}${F('closing.phone', 'Phone')}${F('closing.email', 'Email')}${F('closing.web', 'Website')}</div>`),
    sec('cover', 13, 'Cover & slide list', `<p class="hint">Turn slides on or off.</p><div class="grid2">${Object.keys(S.slides).map(k => `<label class="toggle"><input type="checkbox" data-slide="${k}" ${S.slides[k] ? 'checked' : ''}> ${NAMES[k]}</label>`).join('')}</div>`)
  ];
  const html = S.mode === 'contract' ? parts[0] + contractSections() : parts.join('');
  form.innerHTML = html;
  form.querySelectorAll('[data-stop]').forEach(l => l.addEventListener('click', e => e.stopPropagation())); // no inline handlers (Content Security Policy)
  form.querySelectorAll('details.sec').forEach(d => { if (open.has(d.dataset.sec)) d.open = true; });
}

/* events */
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
    const pct = Number(document.getElementById('adjPct').value) || 0;
    const r = Number(document.getElementById('adjRound').value) || 1;
    S.services.forEach(s => s.prices = s.prices.map(p => p === '' ? '' : Math.round((Number(p) * (1 + pct / 100)) / r) * r));
    renderForm(); scheduleRender();
  }
});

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


/* ---------------- in-page dialogs (popups are blocked when hosted) ---------------- */
function dialog(msg, { input = null, ok = 'OK', cancel = 'Cancel' } = {}) {
  return new Promise(res => {
    const d = document.createElement('div');
    d.className = 'dlg';
    d.innerHTML = `<div class="dlg-box"><p></p>${input !== null ? '<input type="text">' : ''}<div class="dlg-btns">${cancel ? `<button class="btn ghost" data-r="0">${cancel}</button>` : ''}<button class="btn primary" data-r="1">${ok}</button></div></div>`;
    d.querySelector('p').textContent = msg;
    const inp = d.querySelector('input'); if (inp) inp.value = input;
    const done = r => { d.remove(); res(r ? (inp ? inp.value.trim() : true) : (inp ? null : false)); };
    d.onclick = e => { if (e.target.dataset.r) done(e.target.dataset.r === '1'); };
    d.onkeydown = e => { if (e.key === 'Enter') done(true); if (e.key === 'Escape') done(false); };
    document.body.appendChild(d); (inp || d.querySelector('[data-r="1"]')).focus(); inp?.select();
  });
}
const say = m => dialog(m, { cancel: '' });
const hosted = !!(window.claude && window.claude.use);
async function saveFile(filename, data, mime) {
  if (hosted) {
    const dl = await window.claude.use('downloads');
    if (!dl) return say('Downloads are not available in this view. Open the page on claude.ai in a browser.');
    try { await dl.save({ filename, data }); } catch (e) { if (e?.code !== 'declined') say('Could not save the file (' + (e?.code || 'error') + ').'); }
    return;
  }
  const a = document.createElement('a');
  a.href = URL.createObjectURL(data instanceof Blob ? data : new Blob([data], { type: mime }));
  a.download = filename; a.click();
}
function loadScript(src) { return new Promise((r, j) => { const s = document.createElement('script'); s.src = src; s.onload = r; s.onerror = j; document.head.appendChild(s); }); }

/* ---------------- PDF ---------------- */
function exportPages() { return S.mode === 'contract' ? buildContractPages() : buildSlides().map(s => s.html); }
function pdfName() { return S.mode === 'contract' ? `Shiply agreement ${S.contract.party.name || S.client.name}` : `Shiply offer ${S.client.name}`; }
document.getElementById('btnPdf').onclick = async () => {
  if (hosted) return makePdf();
  const pd = document.getElementById('printDeck');
  pd.innerHTML = exportPages().join('');
  document.getElementById('pageSize').textContent = S.mode === 'contract' ? '@page{size:A4;margin:0}' : '@page{size:1920px 1080px;margin:0}';
  const old = document.title;
  document.title = pdfName();
  await document.fonts.ready;
  await Promise.all([...pd.querySelectorAll('img')].map(i => i.complete ? 0 : new Promise(r => { i.onload = i.onerror = r; })));
  window.print();
  document.title = old;
};


/* hosted view: build the PDF in the page (print is blocked there) */
async function makePdf() {
  const btn = document.getElementById('btnPdf'), label = btn.textContent;
  btn.disabled = true; btn.textContent = 'Preparing…';
  try {
    if (!window.html2canvas) await loadScript('https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js');
    if (!window.jspdf) await loadScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js');
    const box = document.createElement('div');
    const A4 = S.mode === 'contract', W = A4 ? 794 : 1920, H = A4 ? 1123 : 1080, sc = A4 ? 2 : 1;
    box.style.cssText = `position:fixed;left:-30000px;top:0;width:${W}px`;
    box.className = 'capture';
    box.innerHTML = exportPages().join('');
    document.body.appendChild(box);
    await document.fonts.ready;
    const imgs = [...box.querySelectorAll('img')];
    await Promise.all(imgs.map(i => i.complete ? 0 : new Promise(r => { i.onload = i.onerror = r; })));
    const { jsPDF } = window.jspdf;
    const ori = A4 ? 'portrait' : 'landscape';
    const doc = new jsPDF({ orientation: ori, unit: 'px', format: [W, H], hotfixes: ['px_scaling'], compress: true });
    const slides = [...box.children];
    for (let i = 0; i < slides.length; i++) {
      btn.textContent = `Page ${i + 1} / ${slides.length}`;
      const c = await html2canvas(slides[i], { scale: sc, useCORS: true, backgroundColor: '#ffffff', width: W, height: H, logging: false });
      if (i) doc.addPage([W, H], ori);
      doc.addImage(c.toDataURL('image/jpeg', 0.9), 'JPEG', 0, 0, W, H);
    }
    box.remove();
    btn.textContent = 'Saving…';
    await saveFile(`${pdfName()}.pdf`, doc.output('blob'), 'application/pdf');
  } catch (e) { console.error(e); say('Could not build the PDF. Please try again.'); }
  btn.disabled = false; btn.textContent = label;
}

/* ---------------- presenter ---------------- */
const pr = document.getElementById('presenter'), stage = document.getElementById('pStage');
let pIdx = 0, pSlides = [];
function pShow() {
  const k = Math.min(innerWidth / 1920, innerHeight / 1080);
  stage.style.width = 1920 * k + 'px'; stage.style.height = 1080 * k + 'px';
  stage.innerHTML = pSlides[pIdx].html;
  stage.firstElementChild.style.transform = `scale(${k})`;
  document.getElementById('pIdx').textContent = `${pIdx + 1} / ${pSlides.length}`;
}
document.getElementById('btnPresent').onclick = () => {
  pSlides = buildSlides(); pIdx = 0; pr.hidden = false; pShow();
  pr.requestFullscreen?.().catch(() => { });
};
const pClose = () => { pr.hidden = true; if (document.fullscreenElement) document.exitFullscreen(); };
document.getElementById('pClose').onclick = pClose;
document.getElementById('pPrev').onclick = () => { pIdx = Math.max(0, pIdx - 1); pShow(); };
document.getElementById('pNext').onclick = () => { pIdx = Math.min(pSlides.length - 1, pIdx + 1); pShow(); };
stage.onclick = () => document.getElementById('pNext').click();
document.addEventListener('keydown', e => {
  if (pr.hidden) return;
  if (['ArrowRight', 'PageDown', ' '].includes(e.key)) { e.preventDefault(); document.getElementById('pNext').click(); }
  if (['ArrowLeft', 'PageUp'].includes(e.key)) document.getElementById('pPrev').click();
  if (e.key === 'Escape') pClose();
});
document.addEventListener('fullscreenchange', () => { if (!pr.hidden) pShow(); });
window.addEventListener('resize', () => { if (!pr.hidden) pShow(); });

document.getElementById('modeSeg').addEventListener('click', e => {
  const m = e.target.dataset.mode; if (!m || m === S.mode) return;
  S.mode = m; renderForm(); scheduleRender(); renderDeck();
});

/* ---------------- boot ---------------- */
(async function boot() {
  const qs = new URLSearchParams(location.search);
  try {
    const l = await api('load', null, {});
    if (!l.me) { location.href = '../'; return; }
    if (EDIT_STANDARD) {
      const j = await api('salesStandard', null, {});
      S = merge(defaults(), j.standard || {}); STD = j.standard;
      readOnly = !j.can_edit;
      document.getElementById('dealTitle').textContent = 'Company standard offer and contract';
      document.getElementById('backLink').href = '../#/deals';
      showLock(readOnly ? 'Only sales managers, the CEO and admins can change the company standard.' : 'You are editing the company standard. Every new deal starts from it; deals already made keep their own copy.');
    } else {
      const j = await api('deal', null, { id: qs.get('deal') || 0 });
      DEAL = j.deal; STD = j.standard;
      S = merge(defaults(), j.deal.data || j.standard || {});
      readOnly = !j.deal.can_edit;
      document.getElementById('dealTitle').textContent = `${j.deal.number} · ${j.deal.client}`;
      document.getElementById('backLink').href = '../#/deals/' + j.deal.id;
      document.title = `${j.deal.client} · Offers and contracts`;
      if (readOnly) showLock(j.deal.locked ? `Contract ${j.deal.contract_no} is issued and locked. To change it, reopen the deal from its page in People of Shiply.` : 'You can view this deal; only its owner and sales managers can edit it.');
    }
  } catch (e) {
    document.getElementById('form').innerHTML = `<p class="hint" style="padding:18px">Could not open this deal (${esc(e.code || 'error')}). <a href="../#/deals">Back to deals</a></p>`;
    return;
  }
  if (qs.get('mode') === 'contract' || qs.get('mode') === 'offer') S.mode = qs.get('mode');
  document.getElementById('formSet').disabled = readOnly;
  setSave(readOnly ? 'Read only' : 'All changes save automatically');
  renderForm(); renderDeck(); showStd();
  document.fonts?.ready.then(renderDeck);
})();
function showLock(t) { const b = document.getElementById('lockBar'); b.textContent = t; b.hidden = false; }
