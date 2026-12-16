/* People of Shiply · assets and custody: my custody, the equipment register, hand over by serial number,
   the custody receipt (Arabic or English, A4), the signed scan, the return receipt, item history and issues. */
(function () {
  const css = `
  .cu-steps{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
  .cu-find{display:flex;gap:8px;flex-wrap:wrap}.cu-find .i{flex:1;min-width:0}
  .cu-item{border:1px solid var(--line,#e6e8ef);border-radius:10px;padding:10px 12px;margin-top:8px}
  .cu-item .hd{display:flex;justify-content:space-between;gap:8px;align-items:flex-start;flex-wrap:wrap}
  .cu-tot{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px}
  .cu-filters{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px}.cu-filters .i{max-width:200px;flex:1 1 140px;min-width:0}
  .cu-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
  #printArea .cus{width:210mm;min-height:297mm;padding:16mm 16mm 14mm;box-sizing:border-box;background:#fff;color:#111;margin:0 auto;box-shadow:0 2px 18px rgba(0,0,0,.12);font-size:13.5px;line-height:1.75;position:relative}
  #printArea .cus .oh{display:flex;justify-content:space-between;align-items:center;gap:10px;border-bottom:3px solid #1b3a8c;padding-bottom:8px;margin-bottom:12px}
  #printArea .cus .oh img{height:40px}#printArea .cus .co{font-size:11.5px;color:#444;text-align:end}
  #printArea .cus h2{font-size:19px;margin:6px 0 2px;text-align:center}#printArea .cus .no{text-align:center;font-size:12px;color:#444;margin-bottom:10px}
  #printArea .cus table{width:100%;border-collapse:collapse;margin:8px 0;font-size:12.5px}#printArea .cus th,#printArea .cus td{border:1px solid #999;padding:5px 8px;text-align:start;vertical-align:top;overflow-wrap:anywhere}
  #printArea .cus th{background:#eef2fb;width:34%}#printArea .cus .it{margin:8px 0;page-break-inside:avoid}#printArea .cus .it b{display:block;margin-bottom:2px}
  #printArea .cus .terms{white-space:pre-wrap;margin:6px 0 10px}
  #printArea .cus .sig{display:flex;justify-content:space-between;gap:24px;margin-top:26px;flex-wrap:wrap}#printArea .cus .sig>div{flex:1 1 200px}
  #printArea .cus .sig .ln{border-bottom:1px solid #333;height:34px;margin:4px 0 6px}
  #printArea .cus .draft{position:absolute;top:40%;left:0;right:0;text-align:center;font-size:72px;font-weight:800;color:rgba(200,30,30,.10);transform:rotate(-20deg);pointer-events:none}
  #printArea .cus .ft{margin-top:18px;font-size:11px;color:#555;border-top:1px solid #ccc;padding-top:6px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}
  @media screen and (max-width:820px){#printArea .cus{width:100%;min-height:0;padding:14px}#printArea .cus .oh img{height:28px}#printArea .cus .draft{font-size:44px}}
  @media (max-width:640px){.cu-tot{grid-template-columns:1fr}}
  @media print{#printArea .cus{box-shadow:none;margin:0;width:210mm}}`;
  const st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
  Object.assign(ERR, {
    serial_taken: ['السيريال ده متسجل على أصل تاني', 'That serial number is already on another asset'], no_items: ['ضيف حاجة واحدة على الأقل', 'Add at least one item'],
    bad_decision: ['اختار القرار', 'Choose a decision'], missing_description: ['اكتب اللي حصل', 'Write what happened'], bad_amount: ['المبلغ مش مظبوط', 'Check the amount'],
    ceo_only: ['ده قرار الرئيس التنفيذي', 'This is the CEO\'s decision'],
  });
})();

const ASSET_T = { laptop: ['لابتوب', 'Laptop'], phone: ['موبايل', 'Phone'], sim: ['خط', 'SIM'], keys: ['مفاتيح', 'Keys'], vehicle: ['عربية أو موتوسيكل', 'Vehicle'], other: ['حاجة تانية', 'Other'] };
const ASSET_S = { available: ['في المخزن', 'In stock', 'good'], assigned: ['مع موظف', 'Handed over', 'info'], retired: ['خرج من الخدمة', 'Retired', ''], lost: ['ضايع', 'Lost', 'bad'] };
const ISSUE_S = { open: ['مفتوح', 'Open', 'warn'], repaired: ['اتصلح', 'Repaired', 'good'], written_off: ['اتشطب', 'Written off', 'bad'] };
const assetType = k => L(...(ASSET_T[k] || [k, k]));
const assetChip = s => { const x = ASSET_S[s] || [s, s, '']; return `<span class="chip sm ${x[2]}">${L(x[0], x[1])}</span>`; };
const cuIdOf = a => a.tag || a.serial || a.imei || '';

/* ---------- a custody line: the four steps of its paper trail ---------- */
function custodySteps(c) {
  const s = (on, a, b, cls) => `<span class="chip sm ${on ? cls : ''}">${on ? '✓ ' : ''}${L(a, b)}</span>`;
  return `<div class="cu-steps" data-state="${esc(c.state || '')}">${s(true, 'اتسلم', 'Handed over', 'info')}${s(!!c.ack_at, 'اتأكد في التطبيق', 'Confirmed in app', 'good')}${s(!!c.signed, 'الورقة الممضية وصلت', 'Signed paper received', 'good')}${c.back_on ? s(true, 'رجع', 'Returned', '') : ''}</div>`;
}
function custodyRowHTML(c, opts = {}) {
  const extra = [c.imei ? 'IMEI ' + esc(c.imei) : '', c.phone_number ? L('خط', 'Line') + ' <span class="num">' + esc(c.phone_number) + '</span>' : '', c.accessories ? esc(c.accessories) : ''].filter(Boolean).join(' · ');
  return `<div class="hp-row"><div class="grow"><b>${esc(assetType(c.type))} · ${esc(c.name || '')}</b> <span class="muted small num">${esc(c.tag || c.serial || '')}</span>
    ${extra ? `<div class="hp-f">${extra}</div>` : ''}
    <div class="hp-f">${L('استلمه', 'Received')} <span class="num">${esc(c.out_on)}</span> · ${L('الحالة', 'Condition')}: ${esc(c.out_condition || '')}${c.receipt_no ? ` · <span class="num">${esc(c.receipt_no)}</span>` : ''}</div>
    ${c.back_on ? `<div class="hp-f">${L('رجعه', 'Returned')} <span class="num">${esc(c.back_on)}</span> · ${esc(c.back_condition || '')}${c.return_receipt_no ? ` · <span class="num">${esc(c.return_receipt_no)}</span>` : ''}</div>` : ''}
    ${custodySteps(c)}</div>
    <div class="hp-acts">${opts.mine && !c.back_on && !c.ack_at ? `<button class="btn sm pri" data-ack="${c.id}">${L('أؤكد إني استلمته', 'I confirm I have it')}</button>` : ''}
      ${c.receipt_id ? `<a class="btn sm ghost" href="#/assets/receipt/${c.receipt_id}">${L('إيصال الاستلام', 'Receipt')}</a>` : ''}
      ${c.signed && c.receipt_id ? `<a class="btn sm ghost" target="_blank" rel="noopener" href="api/?a=custodyScan&id=${c.receipt_id}">${L('النسخة الممضية', 'Signed copy')}</a>` : ''}
      ${c.return_receipt_id ? `<a class="btn sm ghost" href="#/assets/receipt/${c.return_receipt_id}">${L('إيصال الرجوع', 'Return receipt')}</a>` : ''}
      ${opts.manage && !c.back_on ? `<button class="btn sm ghost" data-ret="${c.id}">${L('استلام الرجوع', 'Record return')}</button>` : ''}</div></div>`;
}
function bindCustody(el, again) {
  $$('[data-ack]', el).forEach(b => b.onclick = e => hpSend(e.target, 'assetAck', { custody_id: +b.dataset.ack }, () => { toast(L('شكرا! اتسجل', 'Thank you, recorded')); again(); }));
  $$('[data-ret]', el).forEach(b => b.onclick = () => returnDialog(+b.dataset.ret, again));
}
function returnDialog(custodyId, again) {
  const { el: m, close } = modal({ title: L('رجوع العهدة', 'Return'), body: `<div class="form">${hpField('date', L('تاريخ الرجوع', 'Return date'), 'date', todayISO())}${hpArea('condition', L('الحالة وقت الرجوع', 'Condition on return'), '', 2)}
    <label class="f">${L('الأصل بعد كده', 'The asset is now')}<select class="i" name="status"><option value="available">${L('في المخزن لحد تاني', 'Back in stock')}</option><option value="retired">${L('خرج من الخدمة', 'Retired')}</option><option value="lost">${L('ضايع', 'Lost')}</option></select></label>
    <p class="muted small" style="margin:0">${L('هيطلع إيصال رجوع تطبعه. النسخة الممضية منه اختيارية ومبتوقفش الرجوع.', 'A return receipt is made for you to print. Its signed copy is optional and never holds up the return.')}</p></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', m).onclick = e => hpSend(e.target, 'assetReturn', { custody_id: custodyId, ...formData(m) }, r => {
    close(); toast(r.outstanding ? L('اتسجل', 'Recorded') : L('اتسجل. مفيش عهدة تانية عنده', 'Recorded. Nothing else is outstanding'));
    if (r.receipt_id) location.hash = '#/assets/receipt/' + r.receipt_id; else again();
  });
}

/* ---------- the page ---------- */
App.pages.assets = async (el, arg) => {
  arg = arg || '';
  if (arg.startsWith('emp/')) return assetsPerson(el, +arg.slice(4));
  if (arg === 'give') return custodyGivePage(el);
  if (arg.startsWith('receipt/')) return custodyReceiptPage(el, +arg.split('/')[1], arg.split('/')[2]);
  if (arg.startsWith('item/')) return assetItemPage(el, +arg.slice(5));
  const j = await get('assets');
  setTitle(j.view_all ? t('m_assets') : t('m_custody'));
  let html = `<div class="card" style="margin-bottom:14px"><h3>${L('اللي معايا من عهدة الشركة', 'Company items I hold')}</h3>
    ${j.mine.length ? `<p class="muted small" style="margin:0 0 4px">${L('أكد استلام كل حاجة معاك. لما تسيب الشغل لازم ترجعها كلها. إيصالك ونسختك الممضية هنا دايما.', 'Confirm each item you hold. When you leave, everything comes back. Your receipt and its signed copy are always here.')}</p>${j.mine.map(c => custodyRowHTML(c, { mine: true })).join('')}` : `<div class="muted small">${L('مفيش عهدة مسجلة عليك.', 'Nothing is recorded in your name.')}</div>`}</div>`;
  if (j.view_all) html += registerHTML(j);
  el.innerHTML = html;
  const again = () => App.pages.assets(el, arg);
  bindCustody(el, again);
  if (j.view_all) bindRegister(el, j, again);
};

function registerHTML(j) {
  const A = j.assets, cnt = s => A.filter(a => a.status === s).length, unack = A.filter(a => a.custody_id && !a.ack_at).length;
  const out = j.leavers.filter(x => x.outstanding.length);
  const held = A.filter(a => a.custody_id), byP = {}, byD = {};
  held.forEach(a => { const p = byP[a.employee_id] = byP[a.employee_id] || { name: L(a.holder_ar, a.holder) || a.holder, code: a.code, v: 0, n: 0 }; p.v += +a.value || 0; p.n++;
    const dk = L(a.dept_ar, a.dept) || L('من غير إدارة', 'No department'); const d = byD[dk] = byD[dk] || { v: 0, n: 0 }; d.v += +a.value || 0; d.n++; });
  return `<div class="stats" style="margin-bottom:14px">${[[A.length, L('كل الأصول', 'All assets')], [cnt('assigned'), L('مع موظفين', 'Handed over')], [cnt('available'), L('في المخزن', 'In stock')], [unack, L('مستنية تأكيد', 'Not confirmed')], [j.unsigned.length, L('من غير ورقة ممضية', 'No signed paper')]].map(([v, l]) => `<div class="stat"><div class="v num">${v}</div><div class="l">${l}</div></div>`).join('')}</div>
    <div class="card" style="margin-bottom:14px"><div class="cu-bar">${j.manage ? `<a class="btn pri" id="cuGive" href="#/assets/give">${L('سلّم عهدة', 'Hand over')}</a>` : ''}
      <button class="btn ghost" id="cuTerms">${L('نص الإيصال', 'Receipt wording')}${j.terms_approved ? '' : ` <span class="chip sm warn">${L('مسودة', 'Draft')}</span>`}</button>
      <a class="btn ghost" href="api/?a=assetsCsv" download>⬇ ${L('نزل السجل', 'Export CSV')}</a></div></div>
    ${j.is_ceo && j.issues_for_ceo.length ? `<div class="card" style="margin-bottom:14px" id="cuCeo"><h3>${L('تلفيات محتاجة قرارك', 'Damage costs for you to decide')}</h3>
      <p class="muted small" style="margin:0">${L('مفيش أي خصم بيحصل لوحده. قرارك بيتسجل بس، والخصم لو حصل بيمشي في قضية أو في المخالصة.', 'Nothing is deducted by itself. Your decision is recorded; any deduction then goes through a case or the final settlement.')}</p>
      ${j.issues_for_ceo.map(i => `<div class="hp-row"><div class="grow"><b>${esc(assetType(i.asset.type))} · ${esc(i.asset.name || '')}</b> <span class="muted small num">${esc(i.asset.tag || '')}</span>
        <div class="hp-f">${esc(i.description)} · <span class="num">${esc(i.on_date)}</span> · ${i.holder ? esc(nm(i.holder)) + ' <span class="num">' + esc(i.holder.code) + '</span>' : ''}</div>
        <div class="hp-f"><b class="num">${money(i.cost)}</b> ${t('egp')}${i.note ? ' · ' + esc(i.note) : ''}</div></div>
        <div class="hp-acts"><a class="btn sm ghost" href="#/assets/item/${i.asset_id}">${L('افتح', 'Open')}</a><button class="btn sm bad" data-dec="${i.id}" data-d="charge">${L('يتحمله الموظف', 'Charge')}</button><button class="btn sm good" data-dec="${i.id}" data-d="waive">${L('تتسامح', 'Waive')}</button></div></div>`).join('')}</div>` : ''}
    <div class="card" style="margin-bottom:14px" id="cuUnsigned"><h3>${L('عهدة من غير الورقة الممضية', 'Custody with no signed paper yet')}</h3>
      ${j.unsigned.length ? j.unsigned.map(x => `<div class="hp-row"><div class="grow"><b>${esc(L(x.holder_ar, x.holder) || x.holder)}</b> <span class="muted small num">${esc(x.code)}</span>
        <div class="hp-f">${esc(assetType(x.type))} · ${esc(x.name || '')} <span class="num">${esc(x.tag || x.serial || '')}</span> · ${L('من', 'since')} <span class="num">${esc(x.out_on)}</span>${x.receipt_no ? ' · <span class="num">' + esc(x.receipt_no) + '</span>' : ''}</div></div>
        <div class="hp-acts">${x.receipt_id ? `<a class="btn sm ghost" href="#/assets/receipt/${x.receipt_id}">${L('اطبع أو ارفع', 'Print or upload')}</a>` : ''}</div></div>`).join('') : `<div class="muted small">${L('كل الورق الممضي وصل. تمام!', 'Every signed paper is in. Lovely!')}</div>`}</div>
    <div class="card" style="margin-bottom:14px"><h3>${L('اللي سايبين الشغل: لازم يرجعوا', 'Leavers: what must come back')}</h3>
      ${out.length ? out.map(x => `<div class="hp-row"><div class="grow"><b>${esc(nm(x))}</b> <span class="muted small num">${esc(x.code)}</span> ${x.left_at ? `<span class="muted small">· ${L('آخر يوم', 'Last day')} <span class="num">${esc(x.left_at)}</span></span>` : ''}
        <div class="hp-f">${x.outstanding.map(c => esc(assetType(c.type)) + ' <span class="num">' + esc(c.tag || c.serial || '') + '</span>').join(' · ')} · ${L('القيمة', 'Value')} <span class="num">${money(x.value)}</span></div></div>
        <div class="hp-acts"><a class="btn sm ghost" href="#/assets/emp/${x.id}">${L('افتح', 'Open')}</a></div></div>`).join('') : `<div class="muted small">${L('مفيش حد سايب ومعاه عهدة.', 'No leaver holds anything.')}</div>`}</div>
    <div class="card" style="margin-bottom:14px"><h3>${L('سجل الأصول', 'Equipment register')}</h3>
      <div class="cu-filters"><input class="i" id="aq" placeholder="${L('دور بالسيريال أو الاسم', 'Search serial, tag or name')}">
        <select class="i" id="at"><option value="">${L('كل الأنواع', 'All types')}</option>${Object.keys(ASSET_T).map(k => `<option value="${k}">${esc(assetType(k))}</option>`).join('')}</select>
        <select class="i" id="as"><option value="">${L('كل الحالات', 'Any status')}</option>${Object.keys(ASSET_S).map(k => `<option value="${k}">${L(ASSET_S[k][0], ASSET_S[k][1])}</option>`).join('')}</select>
        <select class="i" id="ad"><option value="">${L('كل الإدارات', 'All departments')}</option>${j.departments.map(d => `<option value="${d.id}">${esc(L(d.name_ar, d.name))}</option>`).join('')}</select>
        <select class="i" id="ah"><option value="">${L('أي حد', 'Anyone')}</option>${j.people.filter(p => held.some(a => a.employee_id == p.id)).map(p => `<option value="${p.id}">${esc(nm(p))}</option>`).join('')}</select></div>
      <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('النوع', 'Type')}</th><th>${L('الرقم والسيريال', 'Tag and serial')}</th><th>${L('الوصف', 'Description')}</th><th>${L('القيمة', 'Value')}</th><th>${L('الحالة', 'Condition')}</th><th>${L('مع مين', 'Held by')}</th><th>${L('الورقة', 'Paper')}</th><th></th></tr></thead><tbody>
      ${A.map(a => `<tr data-t="${a.type}" data-s="${a.status}" data-d="${a.department_id || ''}" data-h="${a.employee_id || ''}" data-q="${esc([a.tag, a.serial, a.imei, a.phone_number, a.name, a.holder, a.holder_ar, a.code].join(' ').toLowerCase())}">
        <td>${esc(assetType(a.type))}<div>${assetChip(a.status)}</div></td><td class="num">${esc(a.tag || '')}<div class="muted small">${esc(a.serial || '')}${a.imei ? '<br>IMEI ' + esc(a.imei) : ''}${a.phone_number ? '<br>' + esc(a.phone_number) : ''}</div></td>
        <td>${esc(a.name || '')}${a.accessories ? `<div class="muted small">${esc(a.accessories)}</div>` : ''}${a.open_issues ? `<div><span class="chip sm warn">${a.open_issues} ${L('مشكلة مفتوحة', 'open issue')}</span></div>` : ''}</td>
        <td class="num">${money(a.value)}</td><td class="small">${esc(a.cond || '')}</td>
        <td>${a.employee_id ? `<a href="#/assets/emp/${a.employee_id}">${esc(L(a.holder_ar, a.holder) || a.holder)}</a><div class="muted small">${esc(L(a.dept_ar, a.dept) || '')}${a.out_on ? ' · ' + L('من', 'since') + ' <span class="num">' + esc(a.out_on) + '</span>' : ''}</div><div class="muted small">${a.ack_at ? L('أكد في التطبيق', 'Confirmed in app') : L('لسه مأكدش', 'Not confirmed yet')}</div>` : `<span class="muted small">${a.status === 'available' ? L('في المخزن', 'In stock') : ''}</span>`}</td>
        <td>${a.custody_id ? (a.signed ? `<span class="chip sm good">✓ ${L('ممضية', 'Signed')}</span>` : `<span class="chip sm warn">${L('لسه', 'Not yet')}</span>`) : ''}</td>
        <td><div class="hp-acts">${j.manage && a.status === 'available' ? `<a class="btn sm pri" href="#/assets/give" data-pre="${esc(cuIdOf(a))}">${L('تسليم', 'Hand over')}</a>` : ''}${j.manage && a.custody_id ? `<button class="btn sm ghost" data-ret="${a.custody_id}">${L('رجوع', 'Return')}</button>` : ''}<a class="btn sm ghost" href="#/assets/item/${a.id}">${L('التاريخ', 'History')}</a>${j.manage ? `<button class="btn sm ghost" data-ed="${a.id}">${t('edit')}</button>` : ''}</div></td></tr>`).join('') || `<tr><td colspan="8" class="empty">${L('مفيش أصول متسجلة', 'No assets yet')}</td></tr>`}</tbody></table></div>
      ${j.manage ? `<div style="margin-top:10px"><button class="btn ghost sm" id="aAdd">${L('ضيف أصل للمخزن', 'Add an asset to stock')}</button></div>` : ''}</div>
    <div class="cu-tot"><div class="card"><h3>${L('قيمة العهدة مع كل شخص', 'Value held per person')}</h3>${Object.values(byP).sort((a, b) => b.v - a.v).map(p => `<div class="li"><div class="grow">${esc(p.name)} <span class="muted small num">${esc(p.code)}</span></div><span class="muted small num">${p.n}</span> <b class="num">${money(p.v)}</b></div>`).join('') || `<div class="muted small">${L('مفيش', 'None')}</div>`}</div>
      <div class="card"><h3>${L('قيمة العهدة في كل إدارة', 'Value held per department')}</h3>${Object.entries(byD).sort((a, b) => b[1].v - a[1].v).map(([k, d]) => `<div class="li"><div class="grow">${esc(k)}</div><span class="muted small num">${d.n}</span> <b class="num">${money(d.v)}</b></div>`).join('') || `<div class="muted small">${L('مفيش', 'None')}</div>`}</div></div>`;
}
function bindRegister(el, j, again) {
  const filt = () => { const q = $('#aq').value.trim().toLowerCase(), ty = $('#at').value, s = $('#as').value, d = $('#ad').value, h = $('#ah').value;
    $$('tr[data-q]', el).forEach(r => r.hidden = (q && !r.dataset.q.includes(q)) || (ty && r.dataset.t !== ty) || (s && r.dataset.s !== s) || (d && r.dataset.d !== d) || (h && r.dataset.h !== h)); };
  ['#aq', '#at', '#as', '#ad', '#ah'].forEach(k => { const x = $(k, el); if (x) x[k === '#aq' ? 'oninput' : 'onchange'] = filt; });
  $$('[data-pre]', el).forEach(a => a.onclick = () => { sessionStorage.setItem('pos_cu_pre', a.dataset.pre); });
  $('#aAdd', el) && ($('#aAdd', el).onclick = () => assetDialog({}, again));
  $$('[data-ed]', el).forEach(b => b.onclick = () => assetDialog(j.assets.find(a => a.id == b.dataset.ed), again));
  $('#cuTerms', el).onclick = () => termsDialog();
  $$('[data-dec]', el).forEach(b => b.onclick = async () => {
    const note = b.dataset.d === 'charge' ? (prompt(L('ملاحظة (اختياري)', 'Note (optional)')) || '') : '';
    try { await api('assetIssueDecide', { id: +b.dataset.dec, decision: b.dataset.d, note }); toast(L('قرارك اتسجل', 'Your decision is recorded')); again(); } catch (e) { fail(e); }
  });
}
function assetDialog(a, again) {
  a = a || {};
  const { el: m, close } = modal({ title: a.id ? L('تعديل أصل', 'Edit asset') : L('أصل جديد', 'New asset'), wide: true, body: `<div class="form two">
    <label class="f">${L('النوع', 'Type')}<select class="i" name="type">${Object.keys(ASSET_T).map(k => `<option value="${k}" ${a.type === k ? 'selected' : ''}>${esc(assetType(k))}</option>`).join('')}</select></label>
    ${hpField('tag', L('رقم الأصل', 'Asset tag'), 'text', a.tag)}${hpField('serial', L('السيريال', 'Serial number'), 'text', a.serial)}${hpField('imei', 'IMEI', 'text', a.imei, 'dir="ltr"')}
    ${hpField('phone_number', L('رقم الخط (للخط أو الموبايل)', 'Line number (SIM or phone)'), 'tel', a.phone_number, 'dir="ltr" inputmode="tel"')}${hpField('value', L('القيمة الحالية (جنيه)', 'Current value (EGP)'), 'number', a.value || 0, 'min="0"')}
    <div class="full">${hpField('name', L('الوصف', 'Description'), 'text', a.name)}</div>
    ${hpField('accessories', L('الملحقات (شاحن، شنطة)', 'Accessories (charger, bag)'), 'text', a.accessories)}${hpField('cond', L('الحالة دلوقتي', 'Condition now'), 'text', a.cond)}
    ${a.id && a.status !== 'assigned' ? `<label class="f">${L('الوضع', 'Status')}<select class="i" name="status">${['available', 'retired', 'lost'].map(s => `<option value="${s}" ${a.status === s ? 'selected' : ''}>${L(ASSET_S[s][0], ASSET_S[s][1])}</option>`).join('')}</select></label>` : ''}
    <div class="full">${hpArea('notes', L('ملاحظات', 'Notes'), a.notes, 2)}</div>
    <p class="muted small full" style="margin:0">${L('تغيير القيمة بيتسجل في تاريخ الأصل (الإهلاك بيتعمل بالإيد).', 'A change of value is kept in the item history (depreciation is set by hand).')}</p></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', m).onclick = e => hpSend(e.target, 'assetSave', { id: a.id || 0, ...formData(m) }, () => { close(); toast(L('اتحفظ', 'Saved')); again(); });
}
async function termsDialog() {
  const j = await get('custodyTerms'), tm = j.terms;
  const { el: m, close } = modal({ title: L('نص إيصال العهدة', 'Custody receipt wording'), wide: true, body: `<div class="form">
    <div>${tm.approved ? `<span class="chip good">✓ ${L('معتمد من الرئيس التنفيذي', 'Approved by the CEO')} ${fmtDate(tm.approved_at)}</span>` : `<span class="chip warn">${L('مسودة: الإيصال بيتطبع وعليه كلمة مسودة لحد ما الرئيس التنفيذي يوافق', 'Draft: receipts print marked DRAFT until the CEO approves')}</span>`}</div>
    <label class="f">${L('الشروط بالعربي', 'Terms in Arabic')}<textarea class="i" name="ar" rows="6" dir="rtl" ${j.can_edit ? '' : 'readonly'}>${esc(tm.ar)}</textarea></label>
    <label class="f">${L('الشروط بالإنجليزي', 'Terms in English')}<textarea class="i" name="en" rows="6" dir="ltr" ${j.can_edit ? '' : 'readonly'}>${esc(tm.en)}</textarea></label>
    <p class="muted small" style="margin:0">${L('النص ده مسودة لازم المحامي يراجعها. أي تعديل بيرجعه مسودة لحد ما الرئيس التنفيذي يوافق.', 'This is draft wording for the lawyer to review. Any edit makes it a draft again until the CEO approves.')}</p></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button>${j.can_edit ? `<button class="btn ${j.can_approve ? 'ghost' : 'pri'}" data-go>${t('save')}</button>` : ''}${j.can_approve ? `<button class="btn pri" data-ap>${L('احفظ واعتمد', 'Save and approve')}</button>` : ''}` });
  const send = (btn, approve) => hpSend(btn, 'custodyTermsSave', { ar: $('[name=ar]', m).value, en: $('[name=en]', m).value, approve: approve ? 1 : 0 }, () => { close(); toast(L('اتحفظ', 'Saved')); App.go(); });
  $('[data-go]', m) && ($('[data-go]', m).onclick = e => send(e.target, false));
  $('[data-ap]', m) && ($('[data-ap]', m).onclick = e => send(e.target, true));
}

/* ---------- hand over: type or scan the serial, pick the person, print ---------- */
async function custodyGivePage(el) {
  setTitle(L('تسليم عهدة', 'Hand over custody'));
  const j = await get('assets'); if (!j.manage) { el.innerHTML = `<div class="card empty">${errMsg('not_allowed')}</div>`; return; }
  const items = []; let person = null;
  el.innerHTML = `<a class="btn ghost sm" href="#/assets">← ${t('back')}</a>
    <div class="card" style="margin-top:12px"><h3>1 · ${L('الحاجة اللي هتتسلم', 'What is handed over')}</h3>
      <p class="muted small" style="margin:0 0 8px">${L('اكتب أو امسح السيريال أو رقم الأصل أو IMEI. النظام بيكمل الباقي.', 'Type or scan the serial, tag or IMEI. The system fills in the rest.')}</p>
      <div class="cu-find"><input class="i num" id="cuQ" dir="ltr" autocomplete="off" placeholder="${L('السيريال أو رقم الأصل', 'Serial or tag')}"><button class="btn ghost" id="cuFind">${L('دور', 'Find')}</button></div>
      <div id="cuHit"></div><div id="cuItems"></div></div>
    <div class="card" style="margin-top:12px"><h3>2 · ${L('مين هيستلم', 'Who receives it')}</h3>
      <label class="f">${L('دور بالاسم أو الكود', 'Search by name or code')}<input class="i" id="cuP" list="cuPeople" autocomplete="off"><datalist id="cuPeople">${j.people.filter(p => p.id != App.me.id).map(p => `<option value="${esc(p.code)} · ${esc(nm(p))}"></option>`).join('')}</datalist></label>
      <div id="cuPerson"></div>
      <div class="form two" style="margin-top:8px">${hpField('date', L('تاريخ التسليم', 'Date'), 'date', todayISO())}</div></div>
    <div class="card" style="margin-top:12px"><button class="btn pri" id="cuGo" disabled>${L('سلّم واطبع الإيصال', 'Hand over and print the receipt')}</button>
      <p class="muted small" style="margin:6px 0 0">${L('بعد كده: اطبع الإيصال، الموظف يمضي، وارفع النسخة الممضية. الموظف كمان بيأكد الاستلام من التطبيق.', 'Next: print the receipt, the person signs it, and you upload the signed copy. They also confirm in the app.')}</p></div>`;
  const ready = () => { $('#cuGo').disabled = !(items.length && person); };
  const drawItems = () => {
    $('#cuItems').innerHTML = items.map((it, i) => { const a = it.asset || it.new;
      return `<div class="cu-item" data-i="${i}"><div class="hd"><div><b>${esc(assetType(a.type))} · ${esc(a.name || '')}</b> ${it.new ? `<span class="chip sm info">${L('أصل جديد', 'New asset')}</span>` : ''}
        <div class="muted small num" dir="ltr">${esc([a.tag, a.serial, a.imei ? 'IMEI ' + a.imei : '', a.phone_number].filter(Boolean).join(' · '))}</div><div class="muted small">${L('القيمة', 'Value')} <span class="num">${money(a.value)}</span> ${t('egp')}</div></div>
        <button class="btn sm ghost" data-rm="${i}">${L('شيل', 'Remove')}</button></div>
        <div class="form two" style="margin-top:6px"><label class="f">${L('الحالة وقت التسليم', 'Condition now')}<input class="i" data-c="${i}" value="${esc(it.condition || '')}"></label>
        <label class="f">${L('الملحقات', 'Accessories')}<input class="i" data-a="${i}" value="${esc(it.accessories || '')}"></label></div></div>`; }).join('');
    $$('[data-rm]', el).forEach(b => b.onclick = () => { items.splice(+b.dataset.rm, 1); drawItems(); });
    $$('[data-c]', el).forEach(x => x.oninput = () => items[+x.dataset.c].condition = x.value);
    $$('[data-a]', el).forEach(x => x.oninput = () => items[+x.dataset.a].accessories = x.value);
    ready();
  };
  const newForm = q => {
    $('#cuHit').innerHTML = `<div class="cu-item"><div class="note warn" style="margin-bottom:8px">${L('السيريال ده مش متسجل. تقدر تضيفه هنا وتسلمه مرة واحدة.', 'This serial is not in the register yet. Add it here and hand it over in one go.')}</div>
      <div class="form two" id="cuNew"><label class="f">${L('النوع', 'Type')}<select class="i" name="type">${Object.keys(ASSET_T).map(k => `<option value="${k}">${esc(assetType(k))}</option>`).join('')}</select></label>
      ${hpField('serial', L('السيريال', 'Serial number'), 'text', q, 'dir="ltr"')}${hpField('tag', L('رقم الأصل (اختياري)', 'Asset tag (optional)'), 'text', '')}${hpField('name', L('الوصف', 'Description'), 'text', '')}
      ${hpField('value', L('القيمة (جنيه)', 'Value (EGP)'), 'number', '', 'min="0"')}${hpField('imei', 'IMEI', 'text', '', 'dir="ltr"')}${hpField('phone_number', L('رقم الخط', 'Line number'), 'tel', '', 'dir="ltr"')}${hpField('accessories', L('الملحقات', 'Accessories'), 'text', '')}</div>
      <button class="btn pri sm" id="cuAddNew" style="margin-top:8px">${L('ضيفه للإيصال', 'Add to the receipt')}</button></div>`;
    $('#cuAddNew').onclick = () => { const n = formData($('#cuNew')); if (!n.name) { toast(L('اكتب الوصف', 'Write the description'), true); return; }
      items.push({ new: n, condition: L('جديد', 'New'), accessories: n.accessories }); $('#cuHit').innerHTML = ''; $('#cuQ').value = ''; drawItems(); };
  };
  const find = async () => {
    const q = $('#cuQ').value.trim(); if (!q) return;
    const r = await get('assetFind', { q }).catch(e => { fail(e); return null; }); if (!r) return;
    const box = $('#cuHit');
    if (r.asset) {
      const a = r.asset;
      if (a.status !== 'available') { box.innerHTML = `<div class="note warn" style="margin-top:8px">${esc(assetType(a.type))} · ${esc(a.name || '')}: ${a.holder ? L('مع ', 'held by ') + esc(nm(a.holder)) + ' <span class="num">' + esc(a.holder.code) + '</span>' : L(ASSET_S[a.status][0], ASSET_S[a.status][1])}</div>`; return; }
      if (items.some(x => x.asset && x.asset.id == a.id)) { box.innerHTML = ''; return; }
      items.push({ asset: a, condition: a.cond || '', accessories: a.accessories || '' }); box.innerHTML = ''; $('#cuQ').value = ''; drawItems(); $('#cuQ').focus(); return;
    }
    if (r.matches.length) { box.innerHTML = `<div class="muted small" style="margin-top:8px">${L('يمكن تقصد:', 'Did you mean:')}</div>${r.matches.map(x => `<button class="btn sm ghost" style="margin:4px 4px 0 0" data-m="${esc(cuIdOf(x))}">${esc(cuIdOf(x))} · ${esc(x.name || '')}</button>`).join('')}<div style="margin-top:6px"><button class="btn sm ghost" id="cuMk">${L('لأ، ده أصل جديد', 'No, it is a new asset')}</button></div>`;
      $$('[data-m]', box).forEach(b => b.onclick = () => { $('#cuQ').value = b.dataset.m; find(); }); $('#cuMk').onclick = () => newForm(q); return; }
    newForm(q);
  };
  $('#cuFind').onclick = find; $('#cuQ').onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); find(); } };
  $('#cuP').onchange = async () => {
    const code = $('#cuP').value.split(' · ')[0].trim(); const p = j.people.find(x => x.code === code);
    if (!p) { person = null; $('#cuPerson').innerHTML = ''; ready(); return; }
    if (person && person.id == p.id) return;
    const r = await get('custodyPerson', { employee_id: p.id }).catch(e => { fail(e); return null; }); if (!r) return;
    person = r.person;
    $('#cuPerson').innerHTML = `<div class="cu-item"><b>${esc(nm(person))}</b> <span class="muted small num">${esc(person.code)}</span><div class="muted small">${esc(person.title || '')}${person.dept ? ' · ' + esc(L(person.dept_ar, person.dept)) : ''}</div>
      <div class="muted small">${person.has_national_id ? L('الرقم القومي متسجل وهيتطبع على الإيصال', 'National ID on file, printed on the receipt') + ' (•••' + esc(person.national_id_tail) + ')' : `<span class="chip sm warn">${L('مفيش رقم قومي متسجل: هيتكتب بالإيد على الورقة', 'No national ID on file: it will be written by hand')}</span>`}${person.holds ? ' · ' + L(`معاه ${person.holds} حاجة تانية`, `already holds ${person.holds} item(s)`) : ''}</div></div>`;
    ready();
  };
  $('#cuGo').onclick = e => hpSend(e.target, 'custodyGive', { employee_id: person.id, date: $('[name=date]', el).value, items: items.map(it => it.asset ? { asset_id: it.asset.id, condition: it.condition, accessories: it.accessories } : { new: it.new, condition: it.condition }) },
    r => { toast(L('اتسلم. اطبع الإيصال', 'Handed over. Print the receipt')); location.hash = '#/assets/receipt/' + r.receipt_id; });
  const pre = sessionStorage.getItem('pos_cu_pre'); if (pre) { sessionStorage.removeItem('pos_cu_pre'); $('#cuQ').value = pre; find(); } else $('#cuQ').focus();
}

/* ---------- the receipt, Arabic or English, A4 ---------- */
async function custodyReceiptPage(el, id, langArg) {
  const j = await get('custodyReceipt', { id });
  const r = j.receipt, e = j.employee, co = j.company || {}, out = r.kind === 'out';
  let lang = langArg === 'ar' || langArg === 'en' ? langArg : (App.lang === 'ar' ? 'ar' : 'en');
  setTitle((out ? L('إيصال استلام عهدة', 'Custody receipt') : L('إيصال رجوع عهدة', 'Return receipt')) + ' ' + r.number);
  const paper = () => {
    const ar = lang === 'ar', T = (a, b) => ar ? a : b;
    const name = ar ? (e.name_ar || e.name) : (e.name || e.name_ar), dept = ar ? (e.dept_ar || e.dept) : (e.dept || e.dept_ar);
    const nid = e.national_id ? `<b class="num">${esc(e.national_id)}</b>` : '<span>........................................</span>';
    const total = j.items.reduce((s, x) => s + (+x.value || 0), 0);
    const comp = ar ? (co.legal_name_ar || co.name_ar || co.legal_name) : (co.legal_name || co.name);
    const intro = out
      ? T(`أقر أنا / <b>${esc(name)}</b> حامل بطاقة الرقم القومي رقم ${nid}، الموظف بوظيفة <b>${esc(e.title || '')}</b> بإدارة <b>${esc(dept || '')}</b> (كود <span class="num">${esc(e.code)}</span>)، بأنني استلمت من <b>${esc(comp)}</b> بتاريخ <span class="num">${esc(r.date)}</span> الأشياء الموضحة أدناه كعهدة شخصية، بالحالة والقيمة المبينة قرين كل منها:`,
        `I, <b>${esc(name)}</b>, holder of national ID number ${nid}, employed as <b>${esc(e.title || '')}</b> in the <b>${esc(dept || '')}</b> department (code <span class="num">${esc(e.code)}</span>), acknowledge that on <span class="num">${esc(r.date)}</span> I received from <b>${esc(comp)}</b> the items below as personal custody, in the condition and at the value stated for each:`)
      : T(`تقر <b>${esc(comp)}</b> بأنها استلمت بتاريخ <span class="num">${esc(r.date)}</span> من السيد/ة <b>${esc(name)}</b> حامل بطاقة الرقم القومي رقم ${nid} (كود <span class="num">${esc(e.code)}</span>) الأشياء الموضحة أدناه التي كانت في عهدته، بالحالة المبينة قرين كل منها:`,
        `<b>${esc(comp)}</b> confirms that on <span class="num">${esc(r.date)}</span> it received back from <b>${esc(name)}</b>, holder of national ID number ${nid} (code <span class="num">${esc(e.code)}</span>), the items below that were in their custody, in the condition stated for each:`);
    const typeL = k => ar ? (ASSET_T[k] || [k])[0] : (ASSET_T[k] || [k, k])[1];
    const rows = (x) => [[T('النوع', 'Type'), esc(typeL(x.type))], [T('الوصف', 'Description'), esc(x.name || '')], [T('رقم الأصل', 'Asset tag'), esc(x.tag || '')], [T('السيريال', 'Serial number'), esc(x.serial || '')],
      [x.imei ? 'IMEI' : '', esc(x.imei || '')], [x.phone_number ? T('رقم الخط', 'Line number') : '', esc(x.phone_number || '')], [T('الملحقات', 'Accessories'), esc(x.accessories || T('لا يوجد', 'None'))],
      [out ? T('الحالة وقت الاستلام', 'Condition when received') : T('الحالة وقت الرجوع', 'Condition on return'), esc(x.condition || '')], [T('القيمة', 'Value'), `<span class="num">${money(x.value)}</span> ${T('جنيه مصري', 'EGP')}`]].filter(r => r[0] && r[1] !== '');
    const terms = ar ? j.terms.ar : j.terms.en;
    return `<div class="cus" dir="${ar ? 'rtl' : 'ltr'}" lang="${lang}">${j.terms.approved ? '' : `<div class="draft">${T('مسودة', 'DRAFT')}</div>`}
      <div class="oh"><img src="assets/brand/logo.png" alt="Shiply"><div class="co"><b>${esc(comp || '')}</b>${co.commercial_register ? `<br>${T('سجل تجاري', 'Commercial register')} <span class="num">${esc(co.commercial_register)}</span>` : ''}${(ar ? co.address_ar : co.city) ? '<br>' + esc(ar ? co.address_ar || co.city_ar : co.city) : ''}</div></div>
      <h2>${out ? T('إقرار استلام عهدة', 'Custody receipt') : T('إقرار استلام عهدة مرتجعة', 'Custody return receipt')}</h2><div class="no">${T('رقم', 'No.')} <b class="num">${esc(r.number)}</b> · <span class="num">${esc(r.date)}</span></div>
      <p>${intro}</p>
      ${j.items.map((x, i) => `<div class="it"><b>${j.items.length > 1 ? (i + 1) + ' · ' : ''}${esc(typeL(x.type))}${x.name ? ' · ' + esc(x.name) : ''}</b><table>${rows(x).map(([k, v]) => `<tr><th>${k}</th><td>${v}</td></tr>`).join('')}</table></div>`).join('')}
      ${j.items.length > 1 ? `<p><b>${T('إجمالي القيمة', 'Total value')}: <span class="num">${money(total)}</span> ${T('جنيه مصري', 'EGP')}</b></p>` : ''}
      ${out ? `<p style="margin-bottom:0"><b>${T('وأتعهد بما يلي:', 'I undertake the following:')}</b></p><div class="terms">${esc(terms)}</div>` : ''}
      <div class="sig"><div>${out ? T('المستلم (الموظف)', 'Received by (employee)') : T('المسلم (الموظف)', 'Returned by (employee)')}<div><b>${esc(name)}</b></div>${T('التوقيع', 'Signature')}<div class="ln"></div>${T('التاريخ', 'Date')}<div class="ln"></div></div>
        <div>${out ? T('المسلم (عن الشركة)', 'Handed over by (for the company)') : T('المستلم (عن الشركة)', 'Received by (for the company)')}<div><b>${esc(j.by ? (ar ? j.by.name_ar || j.by.name : j.by.name || j.by.name_ar) : '')}</b></div>${T('التوقيع', 'Signature')}<div class="ln"></div>${T('التاريخ', 'Date')}<div class="ln"></div></div></div>
      <div class="ft"><span>${T('نسخة للموظف ونسخة لملف الموارد البشرية', 'One copy for the employee, one for the HR file')}</span><span class="num">${esc(r.number)}</span></div></div>`;
  };
  el.innerHTML = `<div class="row no-print" style="gap:8px;margin-bottom:12px;flex-wrap:wrap"><a class="btn ghost" href="#/assets">← ${t('back')}</a>
      <button class="btn ${lang === 'ar' ? 'pri' : 'ghost'}" data-lang="ar">العربية</button><button class="btn ${lang === 'en' ? 'pri' : 'ghost'}" data-lang="en">English</button>
      <button class="btn pri" id="cuPrint">${L('اطبع', 'Print')}</button>
      ${r.signed ? `<a class="btn ghost" target="_blank" rel="noopener" href="api/?a=custodyScan&id=${r.id}">${L('النسخة الممضية', 'Signed copy')}</a>` : ''}
      ${j.can_upload ? `<label class="btn ${r.signed ? 'ghost' : 'pri'}" style="cursor:pointer">⬆ ${r.signed ? L('بدّل النسخة الممضية', 'Replace the signed copy') : L('ارفع النسخة الممضية', 'Upload the signed copy')}<input type="file" id="cuScan" accept="application/pdf,image/*" class="hidden" name="file"></label>` : ''}</div>
    <div class="no-print" style="margin-bottom:10px">${r.signed ? `<span class="chip good">✓ ${L('الورقة الممضية وصلت', 'Signed paper received')} ${fmtDT(r.scan_at)}</span>` : `<span class="chip warn">${L('مستني الورقة الممضية', 'Waiting for the signed paper')}</span>`}
      ${j.terms.approved ? '' : ` <span class="chip warn">${L('نص الشروط مسودة لحد ما الرئيس التنفيذي يوافق', 'The terms are a draft until the CEO approves them')}</span>`}${e.national_id ? '' : ` <span class="chip warn">${L('مفيش رقم قومي متسجل', 'No national ID on file')}</span>`}</div>
    <div id="printArea">${paper()}</div>`;
  $$('[data-lang]', el).forEach(b => b.onclick = () => { location.hash = '#/assets/receipt/' + id + '/' + b.dataset.lang; });
  $('#cuPrint').onclick = () => window.print();
  const f = $('#cuScan'); if (f) f.onchange = async () => {
    if (!f.files[0]) return; const fd = new FormData(); fd.append('receipt_id', id); fd.append('file', f.files[0]);
    try { await api('custodyScanUpload', fd); toast(L('النسخة الممضية اترفعت. شكرا!', 'Signed copy uploaded. Thank you!')); App.go(); } catch (er) { fail(er); }
  };
}

/* ---------- one item: holders, conditions, issues, value ---------- */
async function assetItemPage(el, id) {
  const j = await get('assetHistory', { asset_id: id }), a = j.asset;
  setTitle(assetType(a.type) + ' · ' + (a.tag || a.serial || ''));
  el.innerHTML = `<a class="btn ghost sm" href="#/assets">← ${t('back')}</a>
    <div class="card" style="margin-top:12px"><div class="row sb" style="flex-wrap:wrap;gap:8px"><div><h3 style="margin:0">${esc(assetType(a.type))} · ${esc(a.name || '')} ${assetChip(a.status)}</h3>
      <div class="muted small num" dir="ltr">${esc([a.tag, a.serial, a.imei ? 'IMEI ' + a.imei : '', a.phone_number].filter(Boolean).join(' · '))}</div>
      <div class="small">${L('القيمة الحالية', 'Current value')} <b class="num">${money(a.value)}</b> ${t('egp')} · ${L('الحالة', 'Condition')}: ${esc(a.cond || '')}${a.accessories ? ' · ' + esc(a.accessories) : ''}</div>
      ${j.issue_total ? `<div class="small">${L('تكلفة المشاكل لحد دلوقتي', 'Cost of issues so far')} <b class="num">${money(j.issue_total)}</b> ${t('egp')}</div>` : ''}</div>
      ${j.manage ? `<div class="hp-acts"><button class="btn ghost" id="aEd">${t('edit')}</button><button class="btn pri" id="aIss">${L('سجل مشكلة أو تلف', 'Record an issue')}</button></div>` : ''}</div></div>
    <div class="card" style="margin-top:12px"><h3>${L('المشاكل والتلفيات', 'Issues and damage')}</h3>${j.issues.map(i => { const s = ISSUE_S[i.status] || ['', i.status, i.status];
      return `<div class="hp-row" data-issue="${i.id}"><div class="grow"><b>${esc(i.description)}</b> <span class="chip sm ${s[2]}">${L(s[0], s[1])}</span>
        <div class="hp-f"><span class="num">${esc(i.on_date)}</span>${i.holder ? ' · ' + L('كان مع', 'held by') + ' ' + esc(nm(i.holder)) + ' <span class="num">' + esc(i.holder.code) + '</span>' : ''} · <b class="num">${money(i.cost)}</b> ${t('egp')}${i.note ? ' · ' + esc(i.note) : ''}</div>
        ${i.charge ? `<div class="hp-chips">${i.ceo_decision ? `<span class="chip sm ${i.ceo_decision === 'charge' ? 'bad' : 'good'}">${i.ceo_decision === 'charge' ? L('الرئيس التنفيذي: يتحمله الموظف', 'CEO: charge the employee') : L('الرئيس التنفيذي: اتسامح', 'CEO: waived')}</span>${i.ceo_note ? ' <span class="muted small">' + esc(i.ceo_note) + '</span>' : ''}` : `<span class="chip sm warn">${L('ممكن يتحمله الموظف حسب السياسة: مستني قرار الرئيس التنفيذي', 'May be charged per the policy: waiting for the CEO')}</span>`}</div>` : ''}</div>
        <div class="hp-acts">${i.has_photo ? `<a class="btn sm ghost" target="_blank" rel="noopener" href="api/?a=assetIssueFile&id=${i.id}">${L('الصورة', 'Photo')}</a>` : ''}${j.manage ? `<button class="btn sm ghost" data-ie="${i.id}">${t('edit')}</button>` : ''}
          ${j.is_ceo && i.charge && !i.ceo_decision ? `<button class="btn sm bad" data-dec="${i.id}" data-d="charge">${L('يتحمله الموظف', 'Charge')}</button><button class="btn sm good" data-dec="${i.id}" data-d="waive">${L('تتسامح', 'Waive')}</button>` : ''}</div></div>`; }).join('') || `<div class="muted small">${L('مفيش مشاكل متسجلة', 'No issues recorded')}</div>`}</div>
    <div class="card" style="margin-top:12px"><h3>${L('كان مع مين', 'Who held it')}</h3>${j.holders.map(c => `<div class="hp-row"><div class="grow"><b>${esc(L(c.holder_ar, c.holder) || c.holder)}</b> <span class="muted small num">${esc(c.code)}</span>
      <div class="hp-f">${L('من', 'From')} <span class="num">${esc(c.out_on)}</span> (${esc(c.out_condition || '')})${c.back_on ? ' · ' + L('لحد', 'to') + ' <span class="num">' + esc(c.back_on) + '</span> (' + esc(c.back_condition || '') + ')' : ''}</div>${custodySteps(c)}</div>
      <div class="hp-acts">${c.receipt_id ? `<a class="btn sm ghost" href="#/assets/receipt/${c.receipt_id}">${esc(c.receipt_no || L('الإيصال', 'Receipt'))}</a>` : ''}${c.return_receipt_id ? `<a class="btn sm ghost" href="#/assets/receipt/${c.return_receipt_id}">${esc(c.return_receipt_no || '')}</a>` : ''}</div></div>`).join('') || `<div class="muted small">${L('لسه متسلمش لحد', 'Never handed over yet')}</div>`}</div>
    ${j.log.length ? `<div class="card" style="margin-top:12px"><h3>${L('سجل التغييرات', 'Changes')}</h3>${j.log.map(l => `<div class="li"><div class="grow small">${esc(l.kind === 'value' ? L('القيمة', 'Value') : l.kind === 'status' ? L('الوضع', 'Status') : l.kind === 'created' ? L('اتضاف', 'Added') : L('مشكلة', 'Issue'))}: <span class="num">${esc(l.detail || '')}</span></div><span class="muted small">${fmtDT(l.at)} ${esc(L(l.by_name_ar, l.by_name) || '')}</span></div>`).join('')}</div>` : ''}`;
  const again = () => assetItemPage(el, id);
  $('#aEd') && ($('#aEd').onclick = () => assetDialog(a, again));
  const issueDialog = i => {
    i = i || {};
    const { el: m, close } = modal({ title: i.id ? L('تعديل المشكلة', 'Edit the issue') : L('مشكلة أو تلف', 'An issue or damage'), body: `<div class="form">
      ${hpField('on_date', L('التاريخ', 'Date'), 'date', i.on_date || todayISO())}${hpArea('description', L('إيه اللي حصل', 'What happened'), i.description, 3)}
      <div class="form two">${hpField('cost', L('تكلفة التصليح أو القيمة اللي ضاعت (جنيه)', 'Repair cost or value lost (EGP)'), 'number', i.cost ?? 0, 'min="0"')}
      <label class="f">${L('الوضع', 'Status')}<select class="i" name="status">${Object.keys(ISSUE_S).map(k => `<option value="${k}" ${i.status === k ? 'selected' : ''}>${L(ISSUE_S[k][0], ISSUE_S[k][1])}</option>`).join('')}</select></label></div>
      <label class="check"><input type="checkbox" name="charge" ${i.charge ? 'checked' : ''}> ${L('ممكن يتحمله الموظف حسب السياسة (الرئيس التنفيذي يقرر، ومفيش خصم أوتوماتيك)', 'May be charged to the employee per the policy (the CEO decides; nothing is deducted automatically)')}</label>
      ${hpArea('note', L('ملاحظة', 'Note'), i.note, 2)}
      <label class="f">${L('صورة (اختياري)', 'Photo (optional)')}<input class="i" type="file" name="file" accept="image/*,application/pdf"></label>
      <p class="muted small" style="margin:0">${L('النظام بيسجل مين كان ماسكها في التاريخ ده.', 'The system records who held it on that date.')}</p></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = e => { const fd = hpForm(m); fd.append('asset_id', id); if (i.id) fd.append('id', i.id); if (!$('[name=charge]', m).checked) fd.set('charge', ''); hpSend(e.target, 'assetIssueSave', fd, () => { close(); toast(L('اتسجل', 'Recorded')); again(); }); };
  };
  $('#aIss') && ($('#aIss').onclick = () => issueDialog());
  $$('[data-ie]', el).forEach(b => b.onclick = () => issueDialog(j.issues.find(x => x.id == b.dataset.ie)));
  $$('[data-dec]', el).forEach(b => b.onclick = async () => {
    const note = prompt(L('ملاحظة (اختياري)', 'Note (optional)')) || '';
    try { await api('assetIssueDecide', { id: +b.dataset.dec, decision: b.dataset.d, note }); toast(L('قرارك اتسجل', 'Your decision is recorded')); again(); } catch (e) { fail(e); }
  });
}

async function assetsPerson(el, id) {
  const j = await get('assetPerson', { employee_id: id }); const acc = await hpAccess();
  setTitle(t('m_assets'));
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/assets">← ${t('back')}</a></div><div class="card"><h3>${esc(nm(j.employee))} <span class="muted small num">${esc(j.employee.code)}</span></h3>
    <div class="muted small">${j.outstanding ? L(`لسه معاه ${j.outstanding} حاجة`, `${j.outstanding} item(s) still held`) : L('مفيش حاجة معاه دلوقتي', 'Holds nothing now')}${j.employee.left_at ? ' · ' + L('آخر يوم', 'Last day') + ' <span class="num">' + esc(j.employee.left_at) + '</span>' : ''}</div>
    ${j.custody.map(c => custodyRowHTML(c, { mine: j.employee.id == App.me.id, manage: acc.assets_manage && j.employee.id != App.me.id })).join('') || `<div class="empty">${L('مفيش سجل', 'No records')}</div>`}</div>`;
  bindCustody(el, () => assetsPerson(el, id));
}
