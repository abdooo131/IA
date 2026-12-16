/* People of Shiply · HR plus pages: contracts, custody, reviews, training, hiring, end of service settlement,
   the template editor, and the extra cards on a client page (contacts, documents, renewal date, clawback mark). */
(function () {
  const css = `
  .hp-row{display:flex;gap:12px;align-items:flex-start;padding:12px 0;border-bottom:1px solid var(--line,#e6e8ef)}
  .hp-row:last-child{border-bottom:0}.hp-row .grow{flex:1;min-width:0}
  .hp-acts{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end}
  .hp-f{font-size:12.5px;color:var(--muted,#667085);margin-top:4px;overflow-wrap:anywhere}
  .hp-chips{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
  .hp-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
  .hp-card{background:#fff;border-radius:10px;padding:10px 12px;box-shadow:0 1px 1px rgba(14,26,61,.12),0 0 1px rgba(14,26,61,.2);cursor:pointer}
  .hp-card b{display:block;overflow-wrap:anywhere}.hp-card .s{font-size:12px;color:var(--muted)}
  .hp-rate{display:flex;gap:4px;flex-wrap:wrap}.hp-rate label{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border:1px solid var(--line);border-radius:8px;cursor:pointer;font-weight:700}
  .hp-rate input{position:absolute;opacity:0;pointer-events:none}.hp-rate label:has(input:checked){background:var(--blue);color:#fff;border-color:var(--blue)}
  .hp-dots{letter-spacing:2px;color:var(--blue);font-weight:800}
  .hp-two{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px;align-items:start}
  .hp-ed textarea{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12.5px;min-height:220px}
  .hp-ph{display:flex;gap:5px;flex-wrap:wrap;max-height:120px;overflow:auto}.hp-ph button{border:1px solid var(--line);background:var(--soft);border-radius:6px;padding:2px 7px;font-size:12px;cursor:pointer;direction:ltr}
  .hp-prev{border:1px solid var(--line);border-radius:10px;padding:18px;background:#fff;max-height:560px;overflow:auto;overflow-wrap:anywhere}
  .hp-prev .blank{color:#98A2B3}
  .hp-sum td.amt{text-align:end;white-space:nowrap}.hp-sum tr.tot td{font-weight:800;border-top:2px solid var(--ink)}
  .hp-check{display:flex;gap:8px;align-items:center;padding:4px 0}
  .hp-list{max-height:260px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:6px 10px}
  #printArea .offer{width:210mm;min-height:297mm;padding:18mm;box-sizing:border-box;background:#fff;color:#111;margin:0 auto;box-shadow:0 2px 18px rgba(0,0,0,.12);font-size:14px;line-height:1.7}
  #printArea .offer .oh{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid #1b3a8c;padding-bottom:10px;margin-bottom:18px}#printArea .offer .oh img{height:42px}
  #printArea .offer table{width:100%;border-collapse:collapse;margin:12px 0}#printArea .offer th,#printArea .offer td{border:1px solid #999;padding:7px 9px;text-align:start}#printArea .offer th{background:#eef2fb;width:38%}
  @media (max-width:820px){.hp-two{grid-template-columns:1fr}}
  @media screen and (max-width:820px){#printArea .offer{width:100%;min-height:0;padding:16px}#printArea .offer .oh img{height:30px}}
  @media (max-width:640px){.hp-row{flex-direction:column}.hp-acts{justify-content:flex-start}}
  @media print{#printArea .offer{box-shadow:none;margin:0}.no-print{display:none!important}}`;
  const st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
  Object.assign(DICT, {
    m_contracts: ['العقود ومدتها', 'Contracts'], m_custody: ['عهدتي', 'My custody'], m_assets: ['الأصول والعهد', 'Assets and custody'], m_reviews: ['تقييم الأداء', 'Reviews'],
    m_training: ['التدريب', 'Training'], m_hiring: ['التعيينات', 'Hiring'], m_settlement: ['مستحقات نهاية الخدمة', 'End of service'], m_templates: ['قوالب المستندات', 'Document templates'],
  });
  Object.assign(ERR, {
    tag_taken: ['الرقم ده متسجل على أصل تاني', 'That tag is already on another asset'], missing_tag: ['اكتب رقم الأصل أو السيريال', 'Type the tag or the serial number'],
    missing_condition: ['اكتب حالة الأصل', 'Write the condition'], bad_type: ['النوع مش معروف', 'Unknown type'],
    self_first: ['استنى الموظف يكتب تقييمه لنفسه الأول (أو لحد ما ميعاد التسليم يعدي)', 'Wait for the self review first (or until the due date passes)'],
    missing_ratings: ['قيّم كل بند من 1 لـ 5', 'Rate every competency from 1 to 5'], missing_overall: ['اختار التقييم العام', 'Choose the overall rating'],
    missing_achievements: ['اكتب إنجازاتك', 'Write your achievements'], missing_label: ['اكتب الاسم بالعربي والإنجليزي', 'Write the label in Arabic and English'],
    no_people: ['مفيش حد مناسب للتقييم ده', 'Nobody fits this review round'], bad_score: ['الدرجة من 1 لـ 5', 'The score is from 1 to 5'], bad_stage: ['المرحلة مش معروفة', 'Unknown stage'],
    offer_first: ['اعمل العرض الأول من خانة العرض', 'Make the offer first in the offer card'], offer_not_accepted: ['لازم المرشح يوافق على العرض الأول', 'The candidate must accept the offer first'],
    already_converted: ['المرشح ده بقى موظف خلاص', 'This candidate is already an employee'], missing_code: ['اكتب كود الموظف', 'Type the employee code'],
    no_document: ['مفيش مخالصة نهائية لسه. اصدرها الأول', 'There is no final settlement document yet. Issue it first'],
    missing_phone: ['اكتب موبايل أو إيميل', 'Type a phone or an email'], missing_note: ['اكتب السبب', 'Write the reason'], already_marked: ['التاجر ده متعلم عليه خلاص', 'This merchant is already marked'],
    already_paid: ['الخصم اتصرف في مرتب معتمد، مينفعش يتلغي', 'The clawback is already in an approved payroll and cannot be undone'],
    missing_start_on: ['اكتب تاريخ البداية', 'Type the start date'], missing_new_end: ['اكتب تاريخ النهاية الجديد', 'Type the new end date'], missing_due: ['اكتب ميعاد التسليم', 'Type the due date'],
    missing_start_date: ['اكتب تاريخ بداية الشغل', 'Type the start date'], missing_body: ['اكتب النص', 'Write the text'], bad_employee: ['الموظف ده مش متاح', 'This person is not available'],
  });
  if (typeof PAY_K === 'object') PAY_K.commission_clawback = ['استرجاع عمولة (تاجر وقف أو مدفعش)', 'Commission clawback (merchant left or did not pay)'];
})();

const hpAcc = { v: null, at: 0 };
async function hpAccess() { if (!hpAcc.v || Date.now() - hpAcc.at > 60000) { hpAcc.v = await get('hpAccess'); hpAcc.at = Date.now(); } return hpAcc.v; }
const hpDays = n => n === null || n === undefined ? '' : n < 0 ? L(`عدى ${-n} يوم`, `${-n} days ago`) : n === 0 ? L('النهارده', 'today') : L(`فاضل ${n} يوم`, `${n} days left`);
const hpField = (name, label, type = 'text', val = '', extra = '') => `<label class="f">${label}<input class="i${type === 'number' || type === 'date' ? ' num' : ''}" name="${name}" type="${type}" value="${esc(val ?? '')}" ${extra}></label>`;
const hpArea = (name, label, val = '', rows = 3) => `<label class="f">${label}<textarea class="i" name="${name}" rows="${rows}">${esc(val ?? '')}</textarea></label>`;
async function hpSend(btn, action, body, ok) { busy(btn, true); try { const r = await api(action, body); ok && ok(r); return r; } catch (e) { fail(e); busy(btn, false); return null; } }
function hpForm(root) { const fd = new FormData(); $$('[name]', root).forEach(i => { if (i.type === 'file') { if (i.files[0]) fd.append(i.name, i.files[0]); } else if (i.type === 'checkbox') fd.append(i.name, i.checked ? 1 : 0); else fd.append(i.name, i.value); }); return fd; }

/* =================== 1. contracts =================== */
App.pages.contracts = async (el) => {
  setTitle(t('m_contracts'));
  const j = await get('contracts');
  const groups = [['expired', L('منتهية', 'Expired'), 'bad'], ['soon', L('بتخلص خلال 60 يوم', 'Ending within 60 days'), 'warn'], ['ok', L('محددة المدة', 'Fixed term, later'), 'info'], ['open', L('غير محددة المدة', 'Open ended'), '']];
  const by = k => j.people.filter(p => p.state === k);
  el.innerHTML = `<div class="card" style="margin-bottom:14px"><h3>${t('m_contracts')}</h3>
    <p class="muted small" style="margin:0">${L('العقد المحدد المدة ليه تاريخ نهاية. النظام بيفكر الموارد البشرية والرئيس التنفيذي والمدير المباشر قبلها بـ 60 و30 يوم. التجديد بيطلع ملحق تجديد (أو عقد جديد) للتوقيع ويسجل التاريخ الجديد.', 'A fixed term contract has an end date. HR, the CEO and the line manager are reminded 60 and 30 days before. Renewing issues a renewal letter (or a new contract) for signature and records the new end date.')}</p>
    <div class="hp-chips" style="margin-top:10px">${groups.map(([k, l, c]) => `<span class="chip ${c}">${l} <b class="num">${by(k).length}</b></span>`).join('')}</div></div>
    ${groups.map(([k, l, c]) => by(k).length ? `<div class="card" style="margin-bottom:14px"><h3>${l}</h3><div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الكود', 'Code')}</th><th>${L('الاسم', 'Name')}</th><th>${L('المدير', 'Manager')}</th><th>${L('التعيين', 'Hired')}</th><th>${L('نهاية العقد', 'Contract ends')}</th><th></th></tr></thead><tbody>
      ${by(k).map(p => `<tr><td class="num">${esc(p.code)}</td><td><b>${esc(nm(p))}</b><div class="muted small">${esc(p.title || '')}</div>${p.renewals.length ? `<div class="muted small">${L('آخر تجديد', 'Last renewal')}: <span class="num">${esc(p.renewals[0].new_end)}</span>${p.renewals[0].doc_number ? ' · <span class="num">' + esc(p.renewals[0].doc_number) + '</span>' : ''}</div>` : ''}</td>
        <td>${esc(L(p.manager_name_ar, p.manager_name) || '')}</td><td class="num">${esc(p.hire_date || '')}</td>
        <td>${p.contract_end ? `<span class="num">${esc(p.contract_end)}</span> <span class="chip sm ${c}">${hpDays(p.days_left)}</span>` : `<span class="muted">${L('مفتوح', 'Open')}</span>`}</td>
        <td><div class="hp-acts"><button class="btn sm ghost" data-end="${p.id}">${L('تاريخ النهاية', 'End date')}</button>${p.contract_end && j.can_issue ? `<button class="btn sm pri" data-renew="${p.id}">${L('تجديد', 'Renew')}</button>` : ''}</div></td></tr>`).join('')}</tbody></table></div></div>` : '').join('')}`;
  const find = id => j.people.find(p => p.id == id);
  $$('[data-end]', el).forEach(b => b.onclick = () => {
    const p = find(b.dataset.end);
    const { el: m, close } = modal({ title: L('تاريخ نهاية العقد', 'Contract end date') + ' · ' + esc(nm(p)), body: `<div class="form">${hpField('contract_end', L('آخر يوم في العقد (فاضي = عقد مفتوح)', 'Last day of the contract (empty = open ended)'), 'date', p.contract_end)}</div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = e => hpSend(e.target, 'contractSave', { employee_id: p.id, contract_end: $('[name=contract_end]', m).value }, () => { close(); toast(L('اتحفظ', 'Saved')); App.go(); });
  });
  $$('[data-renew]', el).forEach(b => b.onclick = () => {
    const p = find(b.dataset.renew);
    const { el: m, close } = modal({ title: L('تجديد العقد', 'Renew the contract') + ' · ' + esc(nm(p)), body: `<div class="form">
      <div class="muted small">${L('النهاية الحالية', 'Current end')}: <b class="num">${esc(p.contract_end)}</b></div>
      ${hpField('new_end', L('تاريخ النهاية الجديد', 'New end date'), 'date')}
      <label class="hp-check"><input type="radio" name="mode" value="renewal" checked> ${L('ملحق تجديد بنفس الشروط', 'Renewal letter, same terms')}</label>
      <label class="hp-check"><input type="radio" name="mode" value="new_contract"> ${L('عقد عمل جديد (الشروط اتغيرت)', 'A new employment contract (terms changed)')}</label>
      ${hpArea('note', L('ملاحظة (اختياري)', 'Note (optional)'), '', 2)}
      <p class="muted small">${L('المستند هيتصدر برقم ويستنى النسخة الموقعة زي أي مستند.', 'The document gets a number and waits for the signed copy like any document.')}</p></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('جدد واصدر المستند', 'Renew and issue')}</button>` });
    $('[data-go]', m).onclick = e => hpSend(e.target, 'contractRenew', { employee_id: p.id, ...formData(m) }, r => { close(); toast(L('اتجدد', 'Renewed')); location.hash = '#/documents/' + r.document_id; });
  });
};

/* =================== 2. assets and custody =================== */
const ASSET_T = { laptop: ['لابتوب', 'Laptop'], phone: ['موبايل', 'Phone'], sim: ['خط', 'SIM'], keys: ['مفاتيح', 'Keys'], vehicle: ['عربية أو موتوسيكل', 'Vehicle'], other: ['حاجة تانية', 'Other'] };
const ASSET_S = { available: ['متاح', 'Available', 'good'], assigned: ['مع موظف', 'Handed over', 'info'], retired: ['خرج من الخدمة', 'Retired', ''], lost: ['ضايع', 'Lost', 'bad'] };
const assetType = k => L(...(ASSET_T[k] || [k, k]));
const assetChip = s => { const x = ASSET_S[s] || [s, s, '']; return `<span class="chip sm ${x[2]}">${L(x[0], x[1])}</span>`; };
function custodyRowHTML(c, opts = {}) {
  return `<div class="hp-row"><div class="grow"><b>${esc(assetType(c.type))} · ${esc(c.name || '')}</b> <span class="muted small num">${esc(c.tag || c.serial || '')}</span>
    <div class="hp-f">${L('استلمه', 'Received')} <span class="num">${esc(c.out_on)}</span> · ${L('الحالة', 'Condition')}: ${esc(c.out_condition || '')}</div>
    ${c.back_on ? `<div class="hp-f">${L('رجعه', 'Returned')} <span class="num">${esc(c.back_on)}</span> · ${esc(c.back_condition || '')}</div>` : ''}
    <div class="hp-chips">${c.back_on ? `<span class="chip sm">${L('اترجع', 'Returned')}</span>` : c.ack_at ? `<span class="chip sm good">${L('اتأكد الاستلام', 'Acknowledged')} ${fmtDT(c.ack_at)}</span>` : `<span class="chip sm warn">${L('مستني تأكيد الاستلام', 'Waiting for acknowledgement')}</span>`}</div></div>
    <div class="hp-acts">${opts.mine && !c.back_on && !c.ack_at ? `<button class="btn sm pri" data-ack="${c.id}">${L('أؤكد إني استلمته', 'I confirm I have it')}</button>` : ''}${opts.manage && !c.back_on ? `<button class="btn sm ghost" data-ret="${c.id}">${L('استلام الرجوع', 'Record return')}</button>` : ''}</div></div>`;
}
function bindCustody(el, again) {
  $$('[data-ack]', el).forEach(b => b.onclick = e => hpSend(e.target, 'assetAck', { custody_id: +b.dataset.ack }, () => { toast(L('شكرا! اتسجل', 'Thank you, recorded')); again(); }));
  $$('[data-ret]', el).forEach(b => b.onclick = () => {
    const { el: m, close } = modal({ title: L('رجوع العهدة', 'Return'), body: `<div class="form">${hpField('date', L('تاريخ الرجوع', 'Return date'), 'date', todayISO())}${hpArea('condition', L('الحالة وقت الرجوع', 'Condition on return'), '', 2)}
      <label class="f">${L('الأصل بعد كده', 'The asset is now')}<select class="i" name="status"><option value="available">${L('متاح لحد تاني', 'Available again')}</option><option value="retired">${L('خرج من الخدمة', 'Retired')}</option><option value="lost">${L('ضايع', 'Lost')}</option></select></label></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = e => hpSend(e.target, 'assetReturn', { custody_id: +b.dataset.ret, ...formData(m) }, r => { close(); toast(r.outstanding ? L('اتسجل', 'Recorded') : L('اتسجل. مفيش عهدة تانية عنده', 'Recorded. Nothing else is outstanding')); again(); });
  });
}
App.pages.assets = async (el, arg) => {
  if (arg && arg.startsWith('emp/')) return assetsPerson(el, +arg.slice(4));
  const j = await get('assets');
  setTitle(j.view_all ? t('m_assets') : t('m_custody'));
  const mineOpen = j.mine.filter(c => !c.back_on);
  let html = `<div class="card" style="margin-bottom:14px"><h3>${L('اللي معايا من عهدة الشركة', 'Company items I hold')}</h3>
    ${j.mine.length ? `<p class="muted small" style="margin:0 0 4px">${L('أكد استلام كل حاجة معاك. لما تسيب الشغل لازم ترجعها كلها.', 'Confirm each item you hold. When you leave, everything comes back.')}</p>${j.mine.map(c => custodyRowHTML(c, { mine: true })).join('')}` : `<div class="muted small">${L('مفيش عهدة مسجلة عليك.', 'Nothing is recorded in your name.')}</div>`}</div>`;
  if (j.view_all) {
    const cnt = s => j.assets.filter(a => a.status === s).length, unack = j.assets.filter(a => a.custody_id && !a.ack_at).length;
    const out = j.leavers.filter(x => x.outstanding.length);
    html += `<div class="stats" style="margin-bottom:14px">${[[j.assets.length, L('كل الأصول', 'All assets')], [cnt('assigned'), L('مع موظفين', 'Handed over')], [cnt('available'), L('متاحة', 'Available')], [unack, L('مستنية تأكيد', 'Not acknowledged')]].map(([v, l]) => `<div class="stat"><div class="v num">${v}</div><div class="l">${l}</div></div>`).join('')}</div>
    <div class="card" style="margin-bottom:14px"><h3>${L('اللي سايبين الشغل: لازم يرجعوا', 'Leavers: what must come back')}</h3>
      ${out.length ? out.map(x => `<div class="hp-row"><div class="grow"><b>${esc(nm(x))}</b> <span class="muted small num">${esc(x.code)}</span> ${x.left_at ? `<span class="muted small">· ${L('آخر يوم', 'Last day')} <span class="num">${esc(x.left_at)}</span></span>` : ''}
        <div class="hp-f">${x.outstanding.map(c => esc(assetType(c.type)) + ' <span class="num">' + esc(c.tag || c.serial || '') + '</span>').join(' · ')} · ${L('القيمة', 'Value')} <span class="num">${money(x.value)}</span></div></div>
        <div class="hp-acts"><a class="btn sm ghost" href="#/assets/emp/${x.id}">${L('افتح', 'Open')}</a></div></div>`).join('') : `<div class="muted small">${L('مفيش حد سايب ومعاه عهدة.', 'No leaver holds anything.')}</div>`}</div>
    <div class="card"><div class="row sb" style="margin-bottom:10px"><h3 style="margin:0">${L('سجل الأصول', 'Asset register')}</h3>${j.manage ? `<button class="btn pri sm" id="aAdd">${L('أصل جديد', 'New asset')}</button>` : ''}</div>
      <div class="row" style="margin-bottom:10px"><input class="i" id="aq" placeholder="${t('search')}" style="max-width:240px"><select class="i" id="at" style="max-width:180px"><option value="">${t('all')}</option>${Object.keys(ASSET_T).map(k => `<option value="${k}">${esc(assetType(k))}</option>`).join('')}</select></div>
      <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('النوع', 'Type')}</th><th>${L('الرقم', 'Tag')}</th><th>${L('الوصف', 'Description')}</th><th>${L('القيمة', 'Value')}</th><th>${L('الحالة', 'Status')}</th><th>${L('مع مين', 'Held by')}</th><th></th></tr></thead><tbody>
      ${j.assets.map(a => `<tr data-t="${a.type}" data-q="${esc([a.tag, a.serial, a.name, a.holder, a.holder_ar, a.code].join(' ').toLowerCase())}"><td>${esc(assetType(a.type))}</td><td class="num">${esc(a.tag || '')}<div class="muted small">${esc(a.serial || '')}</div></td><td>${esc(a.name || '')}</td><td class="num">${money(a.value)}</td><td>${assetChip(a.status)}</td>
        <td>${a.employee_id ? `<a href="#/assets/emp/${a.employee_id}">${esc(L(a.holder_ar, a.holder))}</a><div class="muted small">${a.ack_at ? L('أكد الاستلام', 'Acknowledged') : L('لسه مأكدش', 'Not acknowledged yet')}</div>` : ''}</td>
        <td><div class="hp-acts">${j.manage && a.status === 'available' ? `<button class="btn sm pri" data-give="${a.id}">${L('تسليم', 'Hand over')}</button>` : ''}${j.manage && a.custody_id ? `<button class="btn sm ghost" data-ret="${a.custody_id}">${L('رجوع', 'Return')}</button>` : ''}${j.manage ? `<button class="btn sm ghost" data-ed="${a.id}">${t('edit')}</button>` : ''}</div></td></tr>`).join('') || `<tr><td colspan="7" class="empty">${L('مفيش أصول متسجلة', 'No assets yet')}</td></tr>`}</tbody></table></div></div>`;
  }
  el.innerHTML = html;
  const again = () => App.pages.assets(el, arg);
  bindCustody(el, again);
  if (!j.view_all) return;
  const filt = () => { const q = $('#aq').value.trim().toLowerCase(), ty = $('#at').value; $$('tr[data-q]', el).forEach(r => r.hidden = (q && !r.dataset.q.includes(q)) || (ty && r.dataset.t !== ty)); };
  $('#aq').oninput = filt; $('#at').onchange = filt;
  const assetDialog = a => {
    a = a || {};
    const { el: m, close } = modal({ title: a.id ? L('تعديل أصل', 'Edit asset') : L('أصل جديد', 'New asset'), body: `<div class="form two">
      <label class="f">${L('النوع', 'Type')}<select class="i" name="type">${Object.keys(ASSET_T).map(k => `<option value="${k}" ${a.type === k ? 'selected' : ''}>${esc(assetType(k))}</option>`).join('')}</select></label>
      ${hpField('tag', L('رقم الأصل', 'Asset tag'), 'text', a.tag)}${hpField('serial', L('السيريال أو IMEI', 'Serial or IMEI'), 'text', a.serial)}${hpField('value', L('القيمة (جنيه)', 'Value (EGP)'), 'number', a.value || 0, 'min="0"')}
      <div class="full">${hpField('name', L('الوصف', 'Description'), 'text', a.name)}</div>
      ${a.id && a.status !== 'assigned' ? `<label class="f">${L('الحالة', 'Status')}<select class="i" name="status">${['available', 'retired', 'lost'].map(s => `<option value="${s}" ${a.status === s ? 'selected' : ''}>${L(ASSET_S[s][0], ASSET_S[s][1])}</option>`).join('')}</select></label>` : ''}
      <div class="full">${hpArea('notes', L('ملاحظات', 'Notes'), a.notes, 2)}</div></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = e => hpSend(e.target, 'assetSave', { id: a.id || 0, ...formData(m) }, () => { close(); toast(L('اتحفظ', 'Saved')); again(); });
  };
  $('#aAdd') && ($('#aAdd').onclick = () => assetDialog());
  $$('[data-ed]', el).forEach(b => b.onclick = () => assetDialog(j.assets.find(a => a.id == b.dataset.ed)));
  $$('[data-give]', el).forEach(b => b.onclick = () => {
    const a = j.assets.find(x => x.id == b.dataset.give);
    const { el: m, close } = modal({ title: L('تسليم', 'Hand over') + ' · ' + esc(a.tag || a.serial), body: `<div class="form">
      <label class="f">${L('الموظف', 'Employee')}<select class="i" name="employee_id">${j.people.filter(p => p.id != App.me.id).map(p => `<option value="${p.id}">${esc(nm(p))} · ${esc(p.code)}</option>`).join('')}</select></label>
      ${hpField('date', L('تاريخ التسليم', 'Date'), 'date', todayISO())}${hpArea('condition', L('الحالة وقت التسليم', 'Condition when handed over'), '', 2)}
      <p class="muted small">${L('الموظف هيوصله إشعار يأكد الاستلام من التطبيق.', 'The person gets a notification to acknowledge it in the app.')}</p></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('سلّم', 'Hand over')}</button>` });
    $('[data-go]', m).onclick = e => hpSend(e.target, 'assetHandOver', { asset_id: a.id, ...formData(m) }, () => { close(); toast(L('اتسلم', 'Handed over')); again(); });
  });
};
async function assetsPerson(el, id) {
  const j = await get('assetPerson', { employee_id: id }); const acc = await hpAccess();
  setTitle(t('m_assets'));
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/assets">← ${t('back')}</a></div><div class="card"><h3>${esc(nm(j.employee))} <span class="muted small num">${esc(j.employee.code)}</span></h3>
    <div class="muted small">${j.outstanding ? L(`لسه معاه ${j.outstanding} حاجة`, `${j.outstanding} item(s) still held`) : L('مفيش حاجة معاه دلوقتي', 'Holds nothing now')}${j.employee.left_at ? ' · ' + L('آخر يوم', 'Last day') + ' <span class="num">' + esc(j.employee.left_at) + '</span>' : ''}</div>
    ${j.custody.map(c => custodyRowHTML(c, { mine: j.employee.id == App.me.id, manage: acc.assets_manage && j.employee.id != App.me.id })).join('') || `<div class="empty">${L('مفيش سجل', 'No records')}</div>`}</div>`;
  bindCustody(el, () => assetsPerson(el, id));
}

/* =================== 3. performance reviews =================== */
const REV_KIND = { yearly: ['سنوي', 'Yearly'], probation: ['نهاية فترة الاختبار', 'End of probation'], mid_year: ['نص السنة', 'Mid year'], other: ['تاني', 'Other'] };
const REV_ST = { self: ['مستني تقييمك لنفسك', 'Waiting for the self review', 'warn'], manager: ['مستني المدير', 'Waiting for the manager', 'info'], done: ['جاهز للقراءة', 'Ready to read', 'yel'], acked: ['اتقرأ واتأكد', 'Read and acknowledged', 'good'] };
const revChip = s => { const x = REV_ST[s] || [s, s, '']; return `<span class="chip sm ${x[2]}">${L(x[0], x[1])}</span>`; };
const compName = c => L(c.label_ar, c.label);
App.pages.reviews = async (el, arg) => {
  setTitle(t('m_reviews'));
  if (arg && arg.startsWith('cycle/')) return reviewCycleView(el, +arg.slice(6));
  if (arg) return reviewView(el, +arg);
  const j = await get('reviews');
  const item = r => `<div class="hp-row"><div class="grow"><b>${esc(r.cycle.name)}</b> <span class="muted small">${L(...REV_KIND[r.cycle.kind] || ['', ''])}</span>
    <div class="hp-f">${r.is_self ? L('المدير', 'Manager') + ': ' + esc(nm(r.manager)) : esc(nm(r.employee)) + ' <span class="num">' + esc(r.employee.code) + '</span>'} · ${L('التسليم', 'Due')} <span class="num">${esc(r.cycle.due || '')}</span></div><div class="hp-chips">${revChip(r.status)}</div></div>
    <div class="hp-acts"><a class="btn sm ${(r.is_self && ['self', 'done'].includes(r.status)) || (r.is_manager && r.status !== 'done' && r.status !== 'acked') ? 'pri' : 'ghost'}" href="#/reviews/${r.id}">${L('افتح', 'Open')}</a></div></div>`;
  el.innerHTML = `<div class="card" style="margin-bottom:14px"><h3>${L('تقييماتي', 'My reviews')}</h3>${j.mine.map(item).join('') || `<div class="muted small">${L('مفيش تقييم مفتوح ليك دلوقتي.', 'No review for you right now.')}</div>`}</div>
    ${j.team.length ? `<div class="card" style="margin-bottom:14px"><h3>${L('تقييمات فريقي', 'My team')}</h3>${j.team.map(item).join('')}</div>` : ''}
    ${j.hr ? `<div class="card"><div class="row sb" style="margin-bottom:8px"><h3 style="margin:0">${L('جولات التقييم', 'Review rounds')}</h3><div class="row"><button class="btn sm ghost" id="rComp">${L('بنود التقييم', 'Competencies')}</button><button class="btn sm pri" id="rNew">${L('جولة جديدة', 'New round')}</button></div></div>
      ${j.cycles.map(c => { const pct = c.total ? Math.round(100 * c.acked / c.total) : 0; return `<div class="hp-row"><div class="grow"><b>${esc(c.name)}</b> <span class="muted small">${L(...REV_KIND[c.kind] || ['', ''])} · ${L('التسليم', 'Due')} <span class="num">${esc(c.due || '')}</span></span>
        <div class="hp-f">${L('كتبوا لنفسهم', 'Self reviews')} <b class="num">${c.self_done}/${c.total}</b> · ${L('المديرين خلصوا', 'Managers done')} <b class="num">${c.manager_done}/${c.total}</b> · ${L('اتقرأت', 'Acknowledged')} <b class="num">${c.acked}/${c.total}</b></div>
        <div class="bar" style="margin-top:6px;max-width:320px"><i style="width:${pct}%;background:var(--good)"></i></div></div><div class="hp-acts"><a class="btn sm ghost" href="#/reviews/cycle/${c.id}">${L('التفاصيل', 'Details')}</a></div></div>`; }).join('') || `<div class="muted small">${L('مفيش جولات لسه.', 'No rounds yet.')}</div>`}</div>` : ''}`;
  if (!j.hr) return;
  $('#rNew').onclick = () => {
    const { el: m, close } = modal({ title: L('جولة تقييم جديدة', 'New review round'), wide: true, body: `<div class="form two">${hpField('name', L('الاسم', 'Name'), 'text', L('تقييم سنة ', 'Year review ') + new Date().getFullYear())}
      <label class="f">${L('النوع', 'Kind')}<select class="i" name="kind">${Object.keys(REV_KIND).map(k => `<option value="${k}">${L(...REV_KIND[k])}</option>`).join('')}</select></label>${hpField('due', L('ميعاد التسليم', 'Due date'), 'date')}</div>
      <p class="muted small">${L('اختار الناس (كل واحد ليه مدير مباشر). المدير بيكتب التقييم، والموظف بيكتب تقييمه لنفسه الأول.', 'Pick the people (each has a line manager). The manager writes the review; the employee writes a self review first.')}</p>
      <label class="hp-check"><input type="checkbox" id="rAll" checked> <b>${t('all')}</b></label>
      <div class="hp-list">${j.people.map(p => `<label class="hp-check"><input type="checkbox" data-p="${p.id}" checked> ${esc(nm(p))} <span class="muted small num">${esc(p.code)}</span>${p.status === 'probation' ? ` <span class="chip sm warn">${t('st_probation')}</span>` : ''}</label>`).join('')}</div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('افتح الجولة', 'Open the round')}</button>` });
    $('#rAll', m).onchange = e => $$('[data-p]', m).forEach(x => x.checked = e.target.checked);
    $('[data-go]', m).onclick = e => { const ids = $$('[data-p]', m).filter(x => x.checked).map(x => +x.dataset.p); hpSend(e.target, 'reviewCycleSave', { name: $('[name=name]', m).value, kind: $('[name=kind]', m).value, due: $('[name=due]', m).value, employee_ids: ids }, r => { close(); toast(L(`اتفتحت لـ ${r.people}`, `Opened for ${r.people}`)); App.go(); }); };
  };
  $('#rComp').onclick = () => {
    const row = c => `<div class="form two" data-c style="margin-bottom:8px"><input class="i" data-k="label" placeholder="English" value="${esc(c.label || '')}" dir="ltr"><input class="i" data-k="label_ar" placeholder="عربي" value="${esc(c.label_ar || '')}" dir="rtl"><input type="hidden" data-k="key" value="${esc(c.key || '')}"></div>`;
    const { el: m, close } = modal({ title: L('بنود التقييم', 'Competencies'), body: `<p class="muted small">${L('كل بند بالعربي والإنجليزي، والمدير بيقيمه من 1 لـ 5. الجولات المفتوحة بتفضل بالبنود بتاعتها.', 'Each competency in Arabic and English; the manager rates it from 1 to 5. Rounds already open keep their own list.')}</p><div id="cl">${j.competencies.map(row).join('')}</div><button class="btn sm ghost" id="cAdd">${t('add')}</button>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('#cAdd', m).onclick = () => $('#cl', m).insertAdjacentHTML('beforeend', row({}));
    $('[data-go]', m).onclick = e => { const list = $$('[data-c]', m).map(r => Object.fromEntries($$('[data-k]', r).map(i => [i.dataset.k, i.value.trim()]))).filter(c => c.label || c.label_ar); hpSend(e.target, 'reviewSettings', { competencies: list }, () => { close(); toast(L('اتحفظ', 'Saved')); App.go(); }); };
  };
};
async function reviewView(el, id) {
  const r = (await get('review', { id })).review, comp = r.cycle.competencies;
  const s = r.self_review || {};
  const dots = n => `<span class="hp-dots">${'●'.repeat(n || 0)}${'○'.repeat(5 - (n || 0))}</span> <span class="num">${n || ''}/5</span>`;
  const rateRow = (k, label) => `<div class="hp-row" style="align-items:center"><div class="grow">${esc(label)}</div><div class="hp-rate">${[1, 2, 3, 4, 5].map(v => `<label><input type="radio" name="${k}" value="${v}"><span class="num">${v}</span></label>`).join('')}</div></div>`;
  const canSelf = r.is_self && !r.manager_at, canMgr = r.is_manager && !r.manager_at;
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/reviews">← ${t('back')}</a><div style="flex:1"></div>${revChip(r.status)}</div>
    <div class="card" style="margin-bottom:14px"><h3>${esc(r.cycle.name)}</h3><div class="muted small">${esc(nm(r.employee))} <span class="num">${esc(r.employee.code)}</span> · ${L('المدير', 'Manager')}: ${esc(nm(r.manager))} · ${L('التسليم', 'Due')} <span class="num">${esc(r.cycle.due || '')}</span></div></div>
    <div class="card" style="margin-bottom:14px" id="selfCard"><h3>${L('تقييم الموظف لنفسه', 'Self review')}</h3>
      ${canSelf ? `<div class="form">${hpArea('achievements', L('إنجازاتك في الفترة دي', 'What you achieved in this period'), s.achievements, 4)}${hpArea('challenges', L('إيه اللي كان صعب؟', 'What was hard?'), s.challenges, 3)}${hpArea('goals', L('أهدافك للفترة الجاية', 'Your goals for the next period'), s.goals, 3)}<div><button class="btn pri" id="sSave">${r.self_at ? L('حدّث', 'Update') : L('ابعت للمدير', 'Send to my manager')}</button></div></div>`
        : r.self_at ? `<div class="stack small"><div><b>${L('الإنجازات', 'Achievements')}</b><div style="white-space:pre-wrap">${esc(s.achievements || '')}</div></div><div><b>${L('الصعوبات', 'Challenges')}</b><div style="white-space:pre-wrap">${esc(s.challenges || '')}</div></div><div><b>${L('الأهداف', 'Goals')}</b><div style="white-space:pre-wrap">${esc(s.goals || '')}</div></div></div>`
        : `<div class="muted small">${L('لسه مكتبش.', 'Not written yet.')}</div>`}</div>
    <div class="card" style="margin-bottom:14px"><h3>${L('تقييم المدير', 'Manager review')}</h3>
      ${canMgr ? `<div class="form">${comp.map(c => rateRow('r_' + c.key, compName(c))).join('')}${rateRow('overall', L('التقييم العام', 'Overall'))}
        ${hpArea('strengths', L('نقط القوة', 'Strengths'), '', 3)}${hpArea('grow', L('محتاج يطور إيه', 'Areas to grow'), '', 3)}${hpArea('goals', L('الأهداف للفترة الجاية', 'Goals for the next period'), '', 3)}
        <p class="muted small">${L('بعد ما تبعت، الموظف هيقرأ التقييم ويأكد إنه اطلع عليه. مينفعش يتعدل بعدها.', 'Once sent, the employee reads it and acknowledges it. It cannot be changed after that.')}</p><div><button class="btn pri" id="mSave">${L('ابعت التقييم', 'Send the review')}</button></div></div>`
        : r.manager_at ? `<div class="stack">${comp.map(c => `<div class="row sb"><span>${esc(compName(c))}</span>${dots((r.ratings || {})[c.key])}</div>`).join('')}<div class="row sb"><b>${L('التقييم العام', 'Overall')}</b>${dots(r.overall)}</div>
          <div><b>${L('نقط القوة', 'Strengths')}</b><div style="white-space:pre-wrap">${esc(r.strengths || '')}</div></div><div><b>${L('محتاج يطور', 'Areas to grow')}</b><div style="white-space:pre-wrap">${esc(r.grow || '')}</div></div><div><b>${L('الأهداف', 'Goals')}</b><div style="white-space:pre-wrap">${esc(r.goals || '')}</div></div></div>`
        : `<div class="muted small">${r.is_self ? L('المدير هيكتبه بعد تقييمك لنفسك. هتشوفه هنا لما يخلص.', 'Your manager writes it after your self review. You will see it here when it is final.') : L('لسه مكتبش.', 'Not written yet.')}</div>`}</div>
    ${r.is_self && r.status === 'done' ? `<div class="card"><h3>${L('اطلعت على التقييم', 'I have read my review')}</h3>${hpArea('ack_note', L('تعليق (اختياري)', 'Comment (optional)'), '', 2)}<button class="btn pri" id="aSave" style="margin-top:8px">${L('أؤكد إني قريته', 'I acknowledge it')}</button></div>` : ''}
    ${r.ack_at ? `<div class="card"><span class="chip good">${L('اتأكد', 'Acknowledged')} ${fmtDT(r.ack_at)}</span>${r.ack_note ? `<div style="margin-top:8px;white-space:pre-wrap">${esc(r.ack_note)}</div>` : ''}</div>` : ''}`;
  const again = () => reviewView(el, id);
  $('#sSave') && ($('#sSave').onclick = e => hpSend(e.target, 'reviewSelf', { id, ...formData($('#selfCard')) }, () => { toast(L('اتبعت', 'Sent')); again(); }));
  $('#mSave') && ($('#mSave').onclick = e => {
    const v = n => +(($(`[name=${n}]:checked`, el) || {}).value || 0);
    const ratings = Object.fromEntries(comp.map(c => [c.key, v('r_' + c.key)]));
    hpSend(e.target, 'reviewManager', { id, ratings, overall: v('overall'), strengths: $('[name=strengths]', el).value, grow: $('[name=grow]', el).value, goals: $$('[name=goals]', el).pop().value }, () => { toast(L('اتبعت', 'Sent')); again(); });
  });
  $('#aSave') && ($('#aSave').onclick = e => hpSend(e.target, 'reviewAck', { id, note: $('[name=ack_note]', el).value }, () => { toast(L('شكرا', 'Thank you')); again(); }));
}
async function reviewCycleView(el, id) {
  const j = await get('reviewCycle', { id });
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/reviews">← ${t('back')}</a></div><div class="card"><h3>${esc(j.cycle.name)}</h3>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الكود', 'Code')}</th><th>${L('الموظف', 'Employee')}</th><th>${L('المدير', 'Manager')}</th><th>${L('الحالة', 'Status')}</th><th>${L('لنفسه', 'Self')}</th><th>${L('المدير', 'Manager')}</th><th>${L('اتقرأ', 'Read')}</th></tr></thead><tbody>
    ${j.reviews.map(r => `<tr class="click" data-id="${r.id}"><td class="num">${esc(r.code)}</td><td>${esc(nm(r))}</td><td>${esc(L(r.manager_name_ar, r.manager_name) || '')}</td><td>${revChip(r.status)}</td><td>${r.self_at ? '✓' : ''}</td><td>${r.manager_at ? '✓' : ''}</td><td>${r.ack_at ? '✓' : ''}</td></tr>`).join('')}</tbody></table></div></div>`;
  $$('tr[data-id]', el).forEach(r => r.onclick = () => location.hash = '#/reviews/' + r.dataset.id);
}

/* =================== 4. training =================== */
App.pages.training = async (el, arg) => {
  setTitle(t('m_training'));
  const all = arg === 'all', emp = arg && arg.startsWith('emp/') ? +arg.slice(4) : 0;
  const j = await get('trainings', all ? { all: 1 } : emp ? { employee_id: emp } : {});
  const head = all ? L('تدريب كل الموظفين', "Everyone's training") : emp ? esc(nm(j.employee)) + ' <span class="muted small num">' + esc(j.employee.code) + '</span>' : L('تدريبي', 'My training');
  el.innerHTML = `<div class="card"><div class="row sb" style="margin-bottom:8px;flex-wrap:wrap;gap:8px"><h3 style="margin:0">${head}</h3><div class="row">
      ${j.hr && !all ? `<a class="btn sm ghost" href="#/training/all">${L('كل الموظفين', 'Everyone')}</a>` : ''}${all || emp ? `<a class="btn sm ghost" href="#/training">${L('تدريبي', 'My training')}</a>` : ''}
      ${!emp || j.hr ? `<button class="btn sm pri" id="tAdd">${L('تدريب جديد', 'Add training')}</button>` : ''}</div></div>
    ${!all ? `<div class="muted small">${L('إجمالي الساعات', 'Total hours')} <b class="num">${j.total_hours || 0}</b></div>` : ''}
    ${j.trainings.map(x => `<div class="hp-row"><div class="grow"><b>${esc(x.name)}</b>${all ? ` · ${esc(L(x.emp_name_ar, x.emp_name))} <span class="muted small num">${esc(x.code)}</span>` : ''}
      <div class="hp-f">${esc(x.provider || '')}${x.provider ? ' · ' : ''}<span class="num">${esc(x.start_on || '')}${x.end_on && x.end_on !== x.start_on ? ' → ' + esc(x.end_on) : ''}</span> · <span class="num">${x.hours || 0}</span> ${L('ساعة', 'hours')}</div>
      ${x.cert_expiry ? `<div class="hp-chips"><span class="chip sm ${x.expired ? 'bad' : x.expires_soon ? 'warn' : ''}">${L('الشهادة تنتهي', 'Certificate expires')} <span class="num">${esc(x.cert_expiry)}</span></span></div>` : ''}</div>
      <div class="hp-acts">${x.has_file ? `<a class="btn sm ghost" target="_blank" href="api/?a=trainingFile&id=${x.id}">${L('الشهادة', 'Certificate')}</a>` : ''}${j.hr || x.created_by == App.me.id ? `<button class="btn sm ghost" data-ed="${x.id}">${t('edit')}</button><button class="btn sm ghost" data-del="${x.id}">${t('del')}</button>` : ''}</div></div>`).join('') || `<div class="empty">${L('مفيش تدريب متسجل لسه', 'No training recorded yet')}</div>`}</div>`;
  const again = () => App.pages.training(el, arg);
  const dlg = x => {
    x = x || {};
    const { el: m, close } = modal({ title: x.id ? L('تعديل تدريب', 'Edit training') : L('تدريب جديد', 'Add training'), body: `<div class="form two">
      ${all && !x.id ? `<label class="f full">${L('الموظف', 'Employee')}<select class="i" name="employee_id">${j.people.map(p => `<option value="${p.id}">${esc(nm(p))} · ${esc(p.code)}</option>`).join('')}</select></label>` : emp && !x.id ? `<input type="hidden" name="employee_id" value="${emp}">` : ''}
      <div class="full">${hpField('name', L('اسم التدريب', 'Training name'), 'text', x.name)}</div>${hpField('provider', L('الجهة', 'Provider'), 'text', x.provider)}${hpField('hours', L('عدد الساعات', 'Hours'), 'number', x.hours || '', 'min="0" step="0.5"')}
      ${hpField('start_on', L('من', 'From'), 'date', x.start_on)}${hpField('end_on', L('لحد', 'To'), 'date', x.end_on)}${hpField('cert_expiry', L('الشهادة تنتهي في (لو ليها انتهاء)', 'Certificate expires on (if it does)'), 'date', x.cert_expiry)}
      <label class="f">${L('الشهادة (صورة أو PDF، لحد 10 ميجا)', 'Certificate (photo or PDF, up to 10 MB)')}<input class="i" type="file" name="file" accept="image/*,application/pdf"></label>
      ${hpField('location', L('مكان الشغل', 'Work place'), 'text', x.location)}
      <div class="full">${hpArea('notes', L('ملاحظات (داخلية)', 'Notes (internal)'), x.notes, 2)}</div>
      <div class="full">${hpArea('about', L('عن الوظيفة بالإنجليزي (بيظهر في صفحة الوظايف)', 'About the job in English (shown on the careers page)'), x.about, 3)}</div>
      <div class="full">${hpArea('about_ar', L('عن الوظيفة بالعربي (بيظهر في صفحة الوظايف)', 'About the job in Arabic (shown on the careers page)'), x.about_ar, 3)}</div></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = e => { const fd = hpForm(m); if (x.id) fd.append('id', x.id); hpSend(e.target, 'trainingSave', fd, () => { close(); toast(L('اتحفظ', 'Saved')); again(); }); };
  };
  $('#tAdd') && ($('#tAdd').onclick = () => dlg());
  $$('[data-ed]', el).forEach(b => b.onclick = () => dlg(j.trainings.find(x => x.id == b.dataset.ed)));
  $$('[data-del]', el).forEach(b => b.onclick = async () => { if (await confirmBox(L('تمسح التدريب ده؟', 'Delete this training?'))) hpSend(b, 'trainingDelete', { id: +b.dataset.del }, again); });
};

/* =================== 5. hiring =================== */
const STAGE_T = { applied: ['قدّم', 'Applied', ''], screening: ['فرز', 'Screening', 'info'], interview: ['مقابلة', 'Interview', 'yel'], offer: ['عرض', 'Offer', 'warn'], hired: ['اتعين', 'Hired', 'good'], rejected: ['اترفض', 'Rejected', 'bad'] };
const stageName = s => L(...(STAGE_T[s] || [s, s]).slice(0, 2));
App.pages.hiring = async (el, arg) => {
  setTitle(t('m_hiring'));
  if (arg && arg.startsWith('c/')) return candidateView(el, +arg.slice(2));
  if (arg && arg.startsWith('offer/')) return offerLetter(el, +arg.slice(6));
  if (arg && arg.startsWith('letter/') && typeof hiringLetterPage === 'function') return hiringLetterPage(el, +arg.slice(7));
  const j = await get('hiring');
  const sel = +(arg || 0) || (j.openings[0] || {}).id;
  const o = j.openings.find(x => x.id == sel);
  el.innerHTML = `<div class="card" style="margin-bottom:14px"><div class="row sb" style="flex-wrap:wrap;gap:8px"><h3 style="margin:0">${L('الوظايف المطلوبة', 'Job openings')}</h3>${j.hr ? `<div class="row" style="gap:6px">${typeof hiringSettingsDlg === 'function' ? `<button class="btn sm ghost" id="hSet">${L('إعدادات التعيين', 'Hiring settings')}</button>` : ''}<button class="btn sm pri" id="oNew">${L('وظيفة جديدة', 'New opening')}</button></div>` : ''}</div>
    <p class="muted small">${L('بيانات المرشحين بيشوفها الموارد البشرية والرئيس التنفيذي ومدير التعيين بس.', 'Candidate details are seen only by HR, the CEO and the hiring manager.')}</p>
    <div class="hp-tabs">${j.openings.map(x => `<a class="btn sm ${x.id == sel ? 'pri' : 'ghost'}" href="#/hiring/${x.id}">${esc(x.title)} <span class="num">${x.hired}/${x.hires}</span>${x.status !== 'open' ? ` · ${x.status === 'filled' ? L('اكتملت', 'Filled') : L('مقفولة', 'Closed')}` : ''}</a>`).join('') || `<span class="muted small">${L('مفيش وظايف ليك هنا.', 'No openings for you here.')}</span>`}</div></div>
    ${o ? `<div class="card" style="margin-bottom:14px"><div class="row sb" style="flex-wrap:wrap;gap:8px"><div><b>${esc(o.title)}</b><div class="muted small">${esc(L(o.dept_ar, o.dept) || '')} · ${L('مدير التعيين', 'Hiring manager')}: ${esc(L(o.manager_name_ar, o.manager_name) || '—')} · ${L('مطلوب', 'Hires')} <span class="num">${o.hires}</span></div>${o.notes ? `<div class="hp-f">${esc(o.notes)}</div>` : ''}</div>
      <div class="row">${j.hr ? `<button class="btn sm ghost" id="oEd">${t('edit')}</button>` : ''}<button class="btn sm pri" id="cNew">${L('مرشح جديد', 'Add candidate')}</button></div></div>${typeof hiringOpeningBlock === 'function' ? hiringOpeningBlock(o, j) : ''}</div>
      <div class="board">${j.stages.map(s => { const cs = o.candidates.filter(c => c.stage === s); return `<div class="col ${cs.length ? '' : 'is-empty'}"><div class="colh"><span class="colh-name"><span class="dot ${STAGE_T[s][2] === 'yel' ? 'yel' : STAGE_T[s][2]}"></span>${stageName(s)}</span><span class="colh-n">${cs.length}</span></div>
        <div class="col-cards">${cs.map(c => `<div class="hp-card" data-c="${c.id}"><b>${esc(L(c.name_ar, c.name))}</b><div class="s">${esc(c.source || '')}${c.score ? ` · ★ <span class="num">${c.score}</span>` : ''}${c.has_cv ? ' · CV' : ''}${c.employee_id ? ' · ' + L('موظف', 'Employee') : ''}</div></div>`).join('')}<div class="empty-col">${L('مفيش', 'None')}</div></div></div>`; }).join('')}</div>` : ''}`;
  $$('[data-c]', el).forEach(c => c.onclick = () => location.hash = '#/hiring/c/' + c.dataset.c);
  const openingDlg = x => {
    x = x || {};
    const { el: m, close } = modal({ title: x.id ? L('تعديل الوظيفة', 'Edit opening') : L('وظيفة جديدة', 'New opening'), body: `<div class="form two">
      <label class="f">${L('من سلم الوظايف', 'From the job ladder')}<select class="i" name="job_key"><option value="">—</option>${j.jobs.map(k => `<option value="${k.key}" ${x.job_key === k.key ? 'selected' : ''}>${esc(L(k.title_ar, k.title))}</option>`).join('')}</select></label>
      ${hpField('title', L('المسمى (لو مختلف)', 'Title (if different)'), 'text', x.title)}${hpField('title_ar', L('المسمى بالعربي (لصفحة الوظايف)', 'Title in Arabic (careers page)'), 'text', x.title_ar)}
      <label class="f">${L('القسم', 'Department')}<select class="i" name="department_id"><option value="">—</option>${j.departments.map(d => `<option value="${d.id}" ${x.department_id == d.id ? 'selected' : ''}>${esc(L(d.name_ar, d.name))}</option>`).join('')}</select></label>
      ${hpField('hires', L('العدد المطلوب', 'Number of hires'), 'number', x.hires || 1, 'min="1"')}
      <label class="f">${L('مدير التعيين', 'Hiring manager')}<select class="i" name="hiring_manager_id"><option value="">—</option>${j.managers.map(p => `<option value="${p.id}" ${x.hiring_manager_id == p.id ? 'selected' : ''}>${esc(nm(p))} · ${esc(p.code)}</option>`).join('')}</select></label>
      ${x.id ? `<label class="f">${L('الحالة', 'Status')}<select class="i" name="status">${[['open', L('مفتوحة', 'Open')], ['filled', L('اكتملت', 'Filled')], ['closed', L('مقفولة', 'Closed')]].map(([k, l]) => `<option value="${k}" ${x.status === k ? 'selected' : ''}>${l}</option>`).join('')}</select></label>` : ''}
      <div class="full">${hpArea('notes', L('ملاحظات', 'Notes'), x.notes, 2)}</div></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = e => hpSend(e.target, 'openingSave', { id: x.id || 0, ...formData(m) }, r => { close(); location.hash = '#/hiring/' + r.id; App.go(); });
  };
  $('#oNew') && ($('#oNew').onclick = () => openingDlg());
  $('#oEd') && ($('#oEd').onclick = () => openingDlg(o));
  $('#cNew') && ($('#cNew').onclick = () => candidateDlg({ opening_id: o.id }, () => App.go()));
  $('#hSet') && ($('#hSet').onclick = () => hiringSettingsDlg());
  if (o && typeof hiringOpeningBind === 'function') hiringOpeningBind(el, o, j);
};
function candidateDlg(c, done) {
  const { el: m, close } = modal({ title: c.id ? L('تعديل المرشح', 'Edit candidate') : L('مرشح جديد', 'Add candidate'), body: `<div class="form two">
    ${hpField('name', L('الاسم بالإنجليزي', 'Name in English'), 'text', c.name)}${hpField('name_ar', L('الاسم بالعربي', 'Name in Arabic'), 'text', c.name_ar)}
    ${hpField('phone', L('الموبايل', 'Mobile'), 'tel', c.phone, 'dir="ltr"')}${hpField('email', L('الإيميل', 'Email'), 'email', c.email, 'dir="ltr"')}
    ${hpField('source', L('جه منين؟', 'Source'), 'text', c.source)}<label class="f">${L('لغة الرسايل', 'Language for messages')}<select class="i" name="lang"><option value="en" ${c.lang !== 'ar' ? 'selected' : ''}>English</option><option value="ar" ${c.lang === 'ar' ? 'selected' : ''}>عربي</option></select></label><label class="f">${L('السيرة الذاتية (PDF أو صورة، لحد 10 ميجا)', 'CV (PDF or photo, up to 10 MB)')}<input class="i" type="file" name="file" accept="image/*,application/pdf"></label></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', m).onclick = e => { const fd = hpForm(m); fd.append(c.id ? 'id' : 'opening_id', c.id || c.opening_id); hpSend(e.target, 'candidateSave', fd, () => { close(); toast(L('اتحفظ', 'Saved')); done(); }); };
}
async function candidateView(el, id) {
  const j = await get('candidate', { id }), c = j.candidate, of = c.offer || {};
  const again = () => candidateView(el, id);
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/hiring/${j.opening.id}">← ${t('back')}</a><div style="flex:1"></div><span class="chip ${STAGE_T[c.stage][2]}">${stageName(c.stage)}</span></div>
  <div class="hp-two">
    <div class="stack">
      <div class="card"><h3>${esc(L(c.name_ar, c.name))}</h3><div class="muted small">${esc(j.opening.title)}</div>
        <div class="kv" style="margin-top:10px">${c.phone ? `<div><span>${L('الموبايل', 'Mobile')}</span><b class="num" dir="ltr">${esc(c.phone)}</b></div>` : ''}${c.email ? `<div><span>${L('الإيميل', 'Email')}</span><b dir="ltr">${esc(c.email)}</b></div>` : ''}${c.source ? `<div><span>${L('المصدر', 'Source')}</span><b>${esc(c.source)}</b></div>` : ''}${c.score ? `<div><span>${L('متوسط الدرجات', 'Average score')}</span><b class="num">${c.score}/5</b></div>` : ''}</div>
        <div class="row" style="margin-top:12px">${c.has_cv ? `<a class="btn sm ghost" target="_blank" href="api/?a=candidateFile&id=${c.id}">${L('السيرة الذاتية', 'CV')}</a>` : ''}${!c.employee_id ? `<button class="btn sm ghost" id="cEd">${t('edit')}</button>` : ''}</div>
        ${c.reject_reason ? `<div class="hp-f txt-bad">${L('السبب', 'Reason')}: ${esc(c.reject_reason)}</div>` : ''}
        ${j.employee ? `<div style="margin-top:10px"><span class="chip good">${L('بقى موظف', 'Now an employee')}</span> <a href="#/people/${j.employee.id}">${esc(nm(j.employee))} · <span class="num">${esc(j.employee.code)}</span></a></div>` : ''}</div>
      ${!c.employee_id ? `<div class="card"><h3>${L('المرحلة', 'Stage')}</h3><div class="row" style="gap:6px">${j.stages.filter(s => s !== c.stage).map(s => `<button class="btn sm ghost" data-st="${s}">${stageName(s)}</button>`).join('')}</div></div>` : ''}
      <div class="card"><h3>${L('المقابلات والملاحظات', 'Interviews and notes')}</h3>
        <div class="form"><div class="row"><select class="i" id="nk" style="max-width:180px"><option value="interview">${L('مقابلة', 'Interview')}</option><option value="note">${L('ملاحظة', 'Note')}</option></select><select class="i" id="ns" style="max-width:150px"><option value="">${L('من غير درجة', 'No score')}</option>${[1, 2, 3, 4, 5].map(v => `<option value="${v}">${v}/5</option>`).join('')}</select></div>
        <textarea class="i" id="nb" rows="3" placeholder="${L('قال إيه؟ إيه رأيك؟', 'What did they say? What do you think?')}"></textarea><div><button class="btn pri sm" id="nAdd">${t('save')}</button></div></div>
        ${j.notes.map(n => `<div class="li"><span class="ic">${n.kind === 'interview' ? '◎' : n.kind === 'stage' ? '→' : n.kind === 'message' ? '✉' : n.kind === 'schedule' ? '◷' : n.kind === 'offer' ? '✦' : '✎'}</span><div class="grow"><div class="t">${typeof hiringNoteText === 'function' && ['message', 'schedule', 'offer'].includes(n.kind) ? hiringNoteText(n) : n.kind === 'stage' ? L('المرحلة', 'Stage') + ': ' + esc(STAGE_T[n.body.split(':')[0]] ? stageName(n.body.split(':')[0]) + (n.body.includes(':') ? ':' + n.body.split(':').slice(1).join(':') : '') : n.body) : esc(n.body)}${n.score ? ` <span class="chip sm">★ <span class="num">${n.score}</span></span>` : ''}</div><div class="s">${esc(L(n.author_ar, n.author) || '') || L('المرشح أو النظام', 'The candidate or the system')} · ${fmtDT(n.at)}</div></div></div>`).join('')}</div>
      <div id="hxL"></div>
    </div>
    <div class="stack">
      <div class="card"><h3>${L('العرض', 'Offer')}</h3>
        ${of.sent_at ? `<div class="kv"><div><span>${L('الوظيفة', 'Title')}</span><b>${esc(of.title || '')}</b></div><div><span>${L('البداية', 'Start')}</span><b class="num">${esc(of.start_date || '')}</b></div><div><span>${L('الأساسي', 'Basic')}</span><b class="num">${money(of.basic)}</b></div><div><span>${L('البدلات', 'Allowances')}</span><b class="num">${money(of.allowances)}</b></div><div><span>${L('فترة الاختبار', 'Probation')}</span><b class="num">${of.probation_months} ${L('شهور', 'months')}</b></div>${of.contract_end ? `<div><span>${L('نهاية العقد', 'Contract ends')}</span><b class="num">${esc(of.contract_end)}</b></div>` : ''}</div>
          <div class="hp-chips">${of.accepted_at ? `<span class="chip good">${L('وافق', 'Accepted')} ${fmtDate(of.accepted_at)}</span>` : of.declined_at ? `<span class="chip bad">${L('رفض', 'Declined')}</span>` : `<span class="chip warn">${L('مستني رده', 'Waiting for the answer')}</span>`}</div>
          <div class="row" style="margin-top:10px"><a class="btn sm ghost" href="#/hiring/offer/${c.id}">${L('خطاب العرض للطباعة', 'Print the offer letter')}</a>${j.hr && !of.accepted_at && !of.declined_at && !c.employee_id ? `<button class="btn sm good" data-oa="accepted">${L('وافق على الورق', 'Accepted on paper')}</button><button class="btn sm bad" data-oa="declined">${L('رفض', 'Declined')}</button>` : ''}</div>`
        : `<div class="muted small">${j.hr ? L('حدد الشروط واطبع خطاب العرض.', 'Set the terms and print the offer letter.') : L('الموارد البشرية بتعمل العرض.', 'HR makes the offer.')}</div>`}
        ${j.hr && !c.employee_id && !of.accepted_at ? `<button class="btn sm ${of.sent_at ? 'ghost' : 'pri'}" id="oMake" style="margin-top:10px">${of.sent_at ? L('عدّل العرض', 'Change the offer') : L('اعمل عرض', 'Make an offer')}</button>` : ''}</div>
      ${j.hr && c.stage === 'hired' && !c.employee_id ? `<div class="card"><h3>${L('تحويله لموظف', 'Make them an employee')}</h3><p class="muted small">${L('هيتعمل ملف الموظف بنفس قواعد إضافة موظف (والرئيس التنفيذي بيتبلغ)، ويبدأ التعيين وقائمة الاستلام.', 'Creates the employee file with the same rules as adding a person (the CEO is told) and starts onboarding.')}</p>
        ${hpField('code', L('كود الموظف', 'Employee code'), 'text', '', 'dir="ltr" id="eCode"')}<button class="btn pri" id="conv" style="margin-top:10px">${L('اعمله موظف', 'Create the employee')}</button></div>` : ''}
      <div id="hxR"></div>
    </div></div>`;
  if (typeof hiringCandidateExtras === 'function') hiringCandidateExtras(el, j, again);
  $('#cEd') && ($('#cEd').onclick = () => candidateDlg(c, again));
  $$('[data-st]', el).forEach(b => b.onclick = async () => {
    const st = b.dataset.st; let reason = '';
    if (st === 'rejected') {
      const { el: m, close } = modal({ title: L('رفض المرشح', 'Reject the candidate'), body: hpArea('reason', L('السبب (داخلي)', 'Reason (internal)'), '', 2)
        + (j.hr ? `<label class="hp-check"><input type="checkbox" name="send_message"> ${L('ابعت للمرشح رسالة الاعتذار اللطيفة (إيميل، ولينك واتساب ليك)', 'Send the candidate the kind rejection message (email, and a WhatsApp link for you)')}</label><p class="muted small">${L('لو مش متعلمة مفيش حاجة بتتبعت.', 'Nothing is sent unless you tick it.')}</p>` : ''),
        foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
      $('[data-go]', m).onclick = e => hpSend(e.target, 'candidateStage', { id, stage: st, reason: $('[name=reason]', m).value, send_message: $('[name=send_message]', m) && $('[name=send_message]', m).checked ? 1 : 0 }, r => { close(); if (r.message && typeof hiringMessageResult === 'function') hiringMessageResult(r.message); again(); });
      return;
    }
    hpSend(b, 'candidateStage', { id, stage: st, reason }, again);
  });
  $('#nAdd').onclick = e => hpSend(e.target, 'candidateNote', { id, kind: $('#nk').value, score: $('#ns').value, body: $('#nb').value }, again);
  $$('[data-oa]', el).forEach(b => b.onclick = () => hpSend(b, 'candidateOffer', { id, act: b.dataset.oa }, again));
  $('#oMake') && ($('#oMake').onclick = () => {
    const { el: m, close } = modal({ title: L('العرض', 'Offer'), body: `<div class="form two">${hpField('title', L('المسمى', 'Title'), 'text', of.title || j.opening.title)}${hpField('start_date', L('تاريخ البداية', 'Start date'), 'date', of.start_date)}
      ${hpField('basic', L('الأساسي (جنيه)', 'Basic (EGP)'), 'number', of.basic || '', 'min="0"')}${hpField('allowances', L('البدلات (جنيه)', 'Allowances (EGP)'), 'number', of.allowances || '', 'min="0"')}
      ${hpField('probation_months', L('فترة الاختبار (شهور)', 'Probation (months)'), 'number', of.probation_months || 3, 'min="0" max="6"')}${hpField('contract_end', L('نهاية العقد (لو محدد المدة)', 'Contract end (if fixed term)'), 'date', of.contract_end)}
      <div class="full">${hpArea('notes', L('ملاحظات تظهر في الخطاب', 'Notes shown on the letter'), of.notes, 2)}</div></div><p class="muted small">${L('الرئيس التنفيذي بيتبلغ بالعرض والمرتب.', 'The CEO is told about the offer and the pay.')}</p>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = e => hpSend(e.target, 'candidateOffer', { id, ...formData(m) }, () => { close(); again(); });
  });
  $('#conv') && ($('#conv').onclick = e => hpSend(e.target, 'candidateConvert', { candidate_id: id, code: $('#eCode').value }, r => {
    modal({ title: L('الموظف اتعمل', 'Employee created'), body: `<p>${L('كود التفعيل لأول دخول (اديه للموظف):', 'First sign in activation code (give it to the person):')}</p><p class="num" style="font-size:22px;font-weight:800">${esc(r.activation_code || '')}</p>${r.offer_document_id ? `<p class="muted small">${L('خطاب العرض اللي وافق عليه اتحفظ في مستنداته.', 'The offer letter they accepted is now in their documents.')} <a href="#/documents/${r.offer_document_id}">${L('افتحه', 'Open it')}</a></p>` : ''}`, foot: `<a class="btn pri" href="#/people/${r.employee_id}">${L('افتح ملفه', 'Open the file')}</a>` });
    again();
  }));
}
async function offerLetter(el, id) {
  const j = await get('candidate', { id }), c = j.candidate, of = c.offer || {}, ar = App.lang !== 'en';
  const dept = j.departments.find(d => d.id == of.department_id);
  el.innerHTML = `<div class="row no-print" style="gap:8px;margin-bottom:12px"><a class="btn ghost" href="#/hiring/c/${id}">← ${t('back')}</a><button class="btn pri" id="pr">${L('اطبع', 'Print')}</button></div>
    <div id="printArea"><div class="offer" dir="${ar ? 'rtl' : 'ltr'}"><div class="oh"><img src="assets/brand/logo.png" alt="Shiply"><div class="num" style="font-size:12px">${todayISO()}</div></div>
      <h2>${L('خطاب عرض عمل', 'Job offer')}</h2><p>${L('السيد/ة', 'Dear')} ${esc(L(c.name_ar, c.name))}،</p>
      <p>${L('يسعدنا نعرض عليك الانضمام لفريق شيبلي بالشروط دي:', 'We are happy to offer you a place in the Shiply team on these terms:')}</p>
      <table><tr><th>${L('الوظيفة', 'Job title')}</th><td>${esc(of.title || '')}</td></tr>${dept ? `<tr><th>${L('القسم', 'Department')}</th><td>${esc(L(dept.name_ar, dept.name))}</td></tr>` : ''}<tr><th>${L('تاريخ البداية', 'Start date')}</th><td class="num">${esc(of.start_date || '')}</td></tr>
        <tr><th>${L('الأجر الأساسي الشهري', 'Monthly basic pay')}</th><td class="num">${money(of.basic)} ${t('egp')}</td></tr><tr><th>${L('البدلات الشهرية', 'Monthly allowances')}</th><td class="num">${money(of.allowances)} ${t('egp')}</td></tr>
        <tr><th>${L('فترة الاختبار', 'Probation')}</th><td class="num">${of.probation_months || 0} ${L('شهور', 'months')}</td></tr>${of.contract_end ? `<tr><th>${L('مدة العقد', 'Contract term')}</th><td class="num">${L('لحد', 'Until')} ${esc(of.contract_end)}</td></tr>` : ''}</table>
      ${of.notes ? `<p style="white-space:pre-wrap">${esc(of.notes)}</p>` : ''}
      <p>${L('العرض ده بيتأكد بعقد العمل اللي بيتوقع أول يوم، وبعد تسليم الورق المطلوب. الأجر بيخضع للتأمينات والضرائب حسب القانون.', 'This offer is confirmed by the employment contract signed on the first day, once the required papers are handed in. Pay is subject to social insurance and tax by law.')}</p>
      <div style="display:flex;flex-wrap:wrap;justify-content:space-between;margin-top:40px;gap:20px"><div>${L('عن الشركة (الموارد البشرية)', 'For the company (HR)')}<div style="border-bottom:1px solid #333;height:30px;width:200px;max-width:100%"></div></div><div>${L('موافقة المرشح', 'Accepted by the candidate')}<div style="border-bottom:1px solid #333;height:30px;width:200px;max-width:100%"></div></div></div>
    </div></div>`;
  $('#pr').onclick = () => window.print();
}

/* =================== 6. end of service settlement =================== */
const SET_K = { unpaid_salary: ['أيام مرتب لسه متصرفتش', 'Salary days not yet paid'], unused_leave: ['رصيد إجازات متاخدش', 'Unused leave days'], notice_pay: ['بدل مهلة الإخطار (الشركة)', 'Notice pay (company ended it)'],
  notice_shortfall: ['نقص مهلة الإخطار (الموظف)', 'Notice not served (employee)'], advances: ['سلف لسه عليه', 'Advances still owed'] };
const ENDED = { employee: ['استقالة', 'Resignation'], company: ['إنهاء من الشركة', 'Ended by the company'], mutual: ['باتفاق الطرفين', 'Mutual agreement'], probation: ['خلال فترة الاختبار', 'During probation'], contract_end: ['انتهاء العقد المحدد المدة', 'Fixed term ended'] };
App.pages.settlement = async (el, arg) => {
  setTitle(t('m_settlement'));
  if (arg) return settlementOne(el, +arg);
  const j = await get('settlement');
  el.innerHTML = `<div class="card" style="margin-bottom:14px"><h3>${t('m_settlement')}</h3><p class="muted small">${L('حساب المستحقات لكل حد سايب الشغل: أيام المرتب، رصيد الإجازات، مهلة الإخطار والسلف. بتراجعه الموارد البشرية والمالية قبل المخالصة النهائية.', 'What is owed to each leaver: salary days, unused leave, notice and advances. HR and finance check it before the final settlement document.')}</p>
    <div class="row"><select class="i" id="sp" style="max-width:320px"><option value="">${L('احسب لحد تاني…', 'Work it out for someone else…')}</option>${j.people.map(p => `<option value="${p.id}">${esc(nm(p))} · ${esc(p.code)}</option>`).join('')}</select></div></div>
    <div class="card"><h3>${L('اللي سايبين الشغل', 'Leavers')}</h3><div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الكود', 'Code')}</th><th>${L('الاسم', 'Name')}</th><th>${L('آخر يوم', 'Last day')}</th><th>${L('المخالصة', 'Settlement document')}</th></tr></thead><tbody>
    ${j.leavers.map(p => `<tr class="click" data-id="${p.id}"><td class="num">${esc(p.code)}</td><td>${esc(nm(p))}</td><td class="num">${esc(p.left_at || '')}</td><td>${p.doc_id ? `<span class="chip sm good">${L('اتصدرت', 'Issued')}</span>` : `<span class="chip sm">${L('لسه', 'Not yet')}</span>`}</td></tr>`).join('') || `<tr><td colspan="4" class="empty">${L('مفيش', 'None')}</td></tr>`}</tbody></table></div></div>`;
  $$('tr[data-id]', el).forEach(r => r.onclick = () => location.hash = '#/settlement/' + r.dataset.id);
  $('#sp').onchange = e => e.target.value && (location.hash = '#/settlement/' + e.target.value);
};
async function settlementOne(el, id, q) {
  q = q || {};
  const j = await get('settlement', { employee_id: id, ...q }), c = j.calc;
  const row = l => `<tr><td>${L(...(SET_K[l.k] || [l.k, l.k]))}${l.days !== undefined ? `<div class="muted small"><span class="num">${+l.days}</span> ${L('يوم', 'days')}${l.from ? ` · <span class="num">${esc(l.from)} → ${esc(l.to)}</span>` : ''}${l.need !== undefined ? ` · ${L('المطلوب', 'required')} <span class="num">${l.need}</span>، ${L('اتقدم قبلها', 'given')} <span class="num">${l.given}</span>` : ''}</div>` : ''}${l.detail ? `<div class="muted small">${l.detail.map(x => `#${x.request_id}: <span class="num">${money(x.left)}</span>`).join(' · ')}</div>` : ''}</td><td class="amt num ${l.sign < 0 ? 'txt-bad' : ''}">${l.sign < 0 ? '−' : ''}${money(l.amount)}</td></tr>`;
  const noteTxt = n => n.startsWith('payroll_open:') ? L(`في مرتبات ${n.split(':')[1]} لسه مفتوحة وفيها الشخص ده. اتأكد إن الأيام دي مش هتتصرف مرتين.`, `The ${n.split(':')[1]} payroll is still open and includes this person. Make sure these days are not paid twice.`)
    : n.startsWith('custody_open:') ? L(`لسه معاه ${n.split(':')[1]} من العهدة (مش بتتخصم هنا: الخصم محتاج قضية).`, `${n.split(':')[1]} custody item(s) not returned (not deducted here: a deduction needs a decided case).`) : n;
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/settlement">← ${t('back')}</a></div>
  <div class="hp-two"><div class="card"><h3>${esc(nm(c.employee))} <span class="muted small num">${esc(c.employee.code)}</span></h3>
    <div class="muted small">${L('التعيين', 'Hired')} <span class="num">${esc(c.employee.hire_date || '')}</span> · <span class="num">${c.years}</span> ${L('سنة', 'years')} · ${L('المرتب الشهري', 'Monthly pay')} <span class="num">${money(c.monthly)}</span> · ${L('اليوم', 'Day rate')} <span class="num">${money(c.daily)}</span></div>
    <div class="form two" id="sf" style="margin-top:12px">${hpField('last_day', L('آخر يوم شغل', 'Last working day'), 'date', c.last_day)}
      <label class="f">${L('سبب الانتهاء', 'How it ended')}<select class="i" name="ended_by">${Object.keys(ENDED).map(k => `<option value="${k}" ${c.ended_by === k ? 'selected' : ''}>${L(...ENDED[k])}</option>`).join('')}</select></label>
      ${hpField('notice_given_on', L('الإخطار اتقدم يوم', 'Notice given on'), 'date', c.notice_given_on || '')}<div style="align-self:end"><button class="btn ghost" id="sCalc">${L('احسب تاني', 'Work it out again')}</button></div></div>
    ${c.notes.length ? `<div class="stack" style="margin-top:10px">${c.notes.map(n => `<div class="chip warn" style="white-space:normal">${esc(noteTxt(n))}</div>`).join('')}</div>` : ''}
    ${c.custody.length ? `<div class="hp-f">${c.custody.map(x => esc(x.tag) + ' ' + esc(x.name || '') + ' (' + money(x.value) + ')').join(' · ')}</div>` : ''}</div>
  <div class="card"><h3>${L('التفاصيل', 'Breakdown')}</h3><table class="tbl hp-sum"><tbody>${c.lines.map(row).join('')}<tr class="tot"><td>${c.net >= 0 ? L('صافي المستحق للموظف', 'Net owed to the employee') : L('صافي على الموظف للشركة', 'Net the employee owes the company')}</td><td class="amt num">${money(Math.abs(c.net))}</td></tr></tbody></table>
    <p class="muted small">${L('رصيد الإجازات بيتحسب: الاستحقاق + المرحل − المستخدم، بسعر اليوم الكامل. مهلة الإخطار من الإعدادات (القانون: شهرين، وتلات شهور بعد 10 سنين). المحامي يراجعها.', 'Unused leave is the entitlement plus carried minus used, at the full day rate. The notice comes from the settings (the law: two months, three after 10 years). The lawyer to confirm.')}</p>
    <div class="row" style="margin-top:8px">${j.document ? `<a class="btn ghost sm" href="#/documents/${j.document.id}">${esc(j.document.number)}</a><button class="btn pri" id="sSave">${L('احفظ في المخالصة النهائية', 'Save into the final settlement')}</button>` : j.can_issue ? `<button class="btn pri" id="sIssue">${L('اصدر المخالصة النهائية بالمبلغ ده', 'Issue the final settlement with this amount')}</button>` : `<span class="muted small">${L('الموارد البشرية بتصدر المخالصة النهائية.', 'HR issues the final settlement document.')}</span>`}</div>
    ${j.document && j.document.saved ? `<div class="hp-f">${L('آخر حفظ', 'Last saved')} ${fmtDT(j.document.saved.saved_at)} · <span class="num">${money(j.document.saved.net)}</span></div>` : ''}</div></div>`;
  const params = () => formData($('#sf'));
  $('#sCalc').onclick = () => settlementOne(el, id, params());
  $('#sSave') && ($('#sSave').onclick = e => hpSend(e.target, 'settlementSave', { employee_id: id, ...params() }, () => { toast(L('اتحفظ', 'Saved')); settlementOne(el, id, params()); }));
  $('#sIssue') && ($('#sIssue').onclick = async e => { if (await confirmBox(L('تصدر المخالصة النهائية بالمبلغ ده؟ هتتوقع وتترفع زي أي مستند.', 'Issue the final settlement with this amount? It is signed and uploaded like any document.'))) hpSend(e.target, 'settlementSave', { employee_id: id, issue: 1, ...params() }, r => { location.hash = '#/documents/' + r.document_id; }); });
}

/* =================== 7. template editor =================== */
const TPL_SAMPLE = { name: 'Sample Employee', name_ar: 'موظف تجريبي', code: 'S-000', national_id: '29001010000000', title: 'Account Manager', department: 'Sales', department_ar: 'المبيعات', hire_date: '2026-01-01', today: todayISO(),
  number: 'DOC-2026-001', basic: '10,000', allowances: '2,000', total: '12,000', company_name: 'Shiply', company_name_ar: 'شيبلي', probation_months: '3', probation_end: '2026-04-01', contract_end: '2027-01-01', shift_start: '09:00', shift_end: '17:00' };
App.pages.templates = async (el, arg) => {
  setTitle(t('m_templates'));
  const tj = await get('templates'), list = tj.templates;
  const cur = list.find(x => x.id == arg) || list[0];
  const vj = cur ? await get('templateVersions', { id: cur.id }) : { versions: [], placeholders: [] };
  el.innerHTML = `<div class="card" style="margin-bottom:14px"><div class="row sb" style="flex-wrap:wrap;gap:8px"><h3 style="margin:0">${t('m_templates')}</h3>
      <select class="i" id="tSel" style="max-width:340px">${list.map(x => `<option value="${x.id}" ${x.id == (cur || {}).id ? 'selected' : ''}>${esc(L(x.title_ar, x.title))}${+x.active ? '' : ' · ' + L('موقوف', 'off')}</option>`).join('')}</select></div>
    <p class="muted small">${L('أي تعديل بيتحفظ كنسخة جديدة وبيتسجل في سجل العمليات. أي كود ممكن يشتغل بيتشال أوتوماتيك. الصيغة المكتوبة لازم المحامي يراجعها.', 'Every change is saved as a new version and written to the audit log. Anything that could run code is removed automatically. The lawyer must review the wording.')}</p></div>
  ${cur ? `<div class="hp-two hp-ed"><div class="card stack" id="tf">
      <div class="form two">${hpField('title', L('العنوان بالإنجليزي', 'Title in English'), 'text', cur.title)}${hpField('title_ar', L('العنوان بالعربي', 'Title in Arabic'), 'text', cur.title_ar)}${hpField('prefix', L('بادئة الرقم', 'Number prefix'), 'text', cur.prefix, 'dir="ltr" maxlength="10"')}
        <label class="hp-check" style="align-self:end"><input type="checkbox" name="active" ${+cur.active ? 'checked' : ''}> ${L('شغال', 'Active')}</label></div>
      <div><b class="small">${L('البيانات اللي ممكن تتحط (دوس عشان تضيفها)', 'Placeholders (tap to insert)')}</b><div class="hp-ph" style="margin-top:6px">${vj.placeholders.map(p => `<button type="button" data-ph="${esc(p)}">{{${esc(p)}}}</button>`).join('')}</div></div>
      <label class="f">${L('النص بالعربي (HTML)', 'Arabic text (HTML)')}<textarea class="i" name="body" dir="rtl">${esc(cur.body || '')}</textarea></label>
      <label class="f">${L('النص بالإنجليزي (اختياري، بيتطبع بعد العربي)', 'English text (optional, printed after the Arabic)')}<textarea class="i" name="body_en" dir="ltr">${esc(cur.body_en || '')}</textarea></label>
      ${hpField('note', L('إيه اللي اتغير؟', 'What changed?'), 'text', '')}
      <div class="row"><button class="btn ghost" id="tPrev">${L('معاينة', 'Preview')}</button><button class="btn pri" id="tSave">${L('احفظ نسخة جديدة', 'Save a new version')}</button></div></div>
    <div class="stack"><div class="card"><h3>${L('المعاينة ببيانات تجريبية', 'Preview with sample data')}</h3><div class="hp-prev" id="pv"></div></div>
      <div class="card"><h3>${L('النسخ', 'Versions')}</h3>${vj.versions.map(v => `<div class="hp-row"><div class="grow"><b>${L('نسخة', 'Version')} <span class="num">${v.version}</span></b><div class="hp-f">${fmtDT(v.saved_at)} · ${esc(L(v.by_name_ar, v.by_name) || L('النص الأصلي', 'Original text'))}${v.note ? ' · ' + esc(v.note) : ''}</div></div><div class="hp-acts"><button class="btn sm ghost" data-v="${v.id}">${L('حمّلها في المحرر', 'Load into the editor')}</button></div></div>`).join('') || `<div class="muted small">${L('لسه متعدلش.', 'Not edited yet.')}</div>`}</div></div></div>` : ''}`;
  $('#tSel').onchange = e => location.hash = '#/templates/' + e.target.value;
  if (!cur) return;
  let focusTA = $('[name=body]', el);
  $$('#tf textarea', el).forEach(ta => ta.onfocus = () => focusTA = ta);
  $$('[data-ph]', el).forEach(b => b.onclick = () => { const ta = focusTA, s = ta.selectionStart ?? ta.value.length, ins = '{{' + b.dataset.ph + '}}'; ta.value = ta.value.slice(0, s) + ins + ta.value.slice(ta.selectionEnd ?? s); ta.focus(); ta.selectionStart = ta.selectionEnd = s + ins.length; });
  const render = s => String(s || '').replace(/\{\{\s*([a-z0-9_]+)\s*\}\}/gi, (m, k) => TPL_SAMPLE[k] ? esc(TPL_SAMPLE[k]) : '<span class="blank">............</span>');
  const preview = () => { const ar = $('[name=body]', el).value, en = $('[name=body_en]', el).value; $('#pv').innerHTML = `<div dir="rtl">${cleanHTML(render(ar))}</div>${en.trim() ? `<hr><div dir="ltr">${cleanHTML(render(en))}</div>` : ''}`; };
  preview();
  $('#tPrev').onclick = preview;
  $('#tSave').onclick = e => { const f = formData($('#tf')); hpSend(e.target, 'templateSave', { id: cur.id, ...f, active: f.active }, r => { toast(L(`اتحفظت نسخة ${r.version}`, `Saved as version ${r.version}`)); App.pages.templates(el, String(cur.id)); }); };
  $$('[data-v]', el).forEach(b => b.onclick = () => { const v = vj.versions.find(x => x.id == b.dataset.v); $('[name=body]', el).value = v.body || ''; $('[name=body_en]', el).value = v.body_en || ''; $('[name=title]', el).value = v.title || ''; $('[name=title_ar]', el).value = v.title_ar || ''; $('[name=note]', el).value = L('رجوع لنسخة ', 'Back to version ') + v.version; preview(); toast(L('اتحملت. احفظ عشان ترجع لها.', 'Loaded. Save to go back to it.')); });
};

/* =================== 8 and 9. client page: contacts, documents, renewal, merchant mark =================== */
const CDOC_K = { contract: ['العقد', 'Contract'], commercial_register: ['السجل التجاري', 'Commercial register'], tax_card: ['البطاقة الضريبية', 'Tax card'], id: ['بطاقة المسؤول', 'Owner ID'], bank: ['بيانات البنك', 'Bank details'], other: ['تاني', 'Other'] };
function clientExtrasUI(el, j) {
  const col = $$('#cGrid > .stack', el)[1]; if (!col || !j.contacts) return;
  const c = j.client, id = c.id, again = () => App.go();
  const days = j.renewal_date ? Math.round((new Date(j.renewal_date) - new Date(todayISO())) / 864e5) : null;
  col.insertAdjacentHTML('beforeend', `<div class="card"><div class="row sb"><h3 style="margin:0">${L('جهات الاتصال', 'Contacts')}</h3><button class="btn sm ghost" id="ccAdd">${t('add')}</button></div>
      ${j.contacts.map(x => `<div class="hp-row"><div class="grow"><b>${esc(x.name)}</b>${+x.is_primary ? ` <span class="chip sm info">${L('الأساسي', 'Main')}</span>` : ''}<div class="hp-f">${esc(x.role || '')}${x.phone ? ` · <a class="num" dir="ltr" href="tel:${esc(x.phone)}">${esc(x.phone)}</a>` : ''}${x.email ? ` · <a dir="ltr" href="mailto:${esc(x.email)}">${esc(x.email)}</a>` : ''}</div></div>
        <div class="hp-acts"><button class="btn sm ghost" data-cce="${x.id}">${t('edit')}</button><button class="btn sm ghost" data-ccd="${x.id}">${t('del')}</button></div></div>`).join('') || `<div class="muted small" style="margin-top:6px">${L('ضيف كل اللي بنتعامل معاهم: العمليات، الحسابات، صاحب الشغل.', 'Add everyone we deal with: operations, accounts, the owner.')}</div>`}</div>
    <div class="card"><div class="row sb"><h3 style="margin:0">${L('مستندات العميل', 'Client documents')}</h3><button class="btn sm ghost" id="cdAdd">${L('ارفع', 'Upload')}</button></div>
      ${j.client_docs.map(x => `<div class="hp-row"><div class="grow"><b>${esc(x.title)}</b><div class="hp-f">${L(...(CDOC_K[x.kind] || ['', '']))} · ${fmtDate(x.uploaded_at)} · ${esc(L(x.by_name_ar, x.by_name) || '')}</div></div><div class="hp-acts"><a class="btn sm ghost" target="_blank" href="api/?a=clientDocFile&id=${x.id}">${L('شوف', 'View')}</a><button class="btn sm ghost" data-cdd="${x.id}">${t('del')}</button></div></div>`).join('') || `<div class="muted small" style="margin-top:6px">${L('مفيش مستندات لسه.', 'No documents yet.')}</div>`}</div>
    <div class="card"><h3>${L('تجديد العقد', 'Contract renewal')}</h3>${j.renewal_date ? `<div style="margin-bottom:8px"><b class="num">${esc(j.renewal_date)}</b> <span class="chip sm ${days < 0 ? 'bad' : days <= 60 ? 'warn' : ''}">${hpDays(days)}</span></div>` : ''}
      <div class="row"><input class="i" type="date" id="crd" value="${esc(j.renewal_date || '')}" style="max-width:180px"><button class="btn sm pri" id="crSave">${t('save')}</button></div>
      <div class="muted small" style="margin-top:6px">${L('مدير الحساب ومدير المبيعات بيتفكروا قبلها بـ 60 و30 يوم.', 'The account manager and the sales manager are reminded 60 and 30 days before.')}</div></div>
    ${j.mark || j.can_mark ? `<div class="card"><h3>${L('حالة التاجر', 'Merchant status')}</h3>
      ${j.mark ? `<div><span class="chip bad">${j.mark.kind === 'left' ? L('التاجر وقف معانا', 'Merchant left') : L('التاجر مدفعش', 'Merchant did not pay')}</span></div><div class="hp-f">${esc(j.mark.note || '')} · ${fmtDate(j.mark.marked_at)} · ${esc(j.mark.by_name || '')}</div>
        <div class="hp-f">${+j.mark.months ? L(`العمولة المدفوعة عليه آخر ${j.mark.months} شهور بتتخصم في مرتبات ${j.mark.clawback_month}`, `Commission paid on it in the last ${j.mark.months} months is taken back in the ${j.mark.clawback_month} payroll`) : L('استرجاع العمولة كان مقفول وقت التعليم.', 'Clawback was off when this was marked.')}</div>
        ${j.can_mark ? `<button class="btn sm ghost" id="cmClear" style="margin-top:8px">${L('شيل العلامة', 'Clear the mark')}</button>` : ''}`
      : `<div class="muted small">${L('استرجاع العمولة', 'Commission clawback')}: <b>${j.clawback_months ? L(`آخر ${j.clawback_months} شهور`, `last ${j.clawback_months} months`) : L('مقفول', 'off')}</b></div><div class="row" style="margin-top:8px"><button class="btn sm bad" data-cm="left">${L('التاجر وقف', 'Merchant left')}</button><button class="btn sm bad" data-cm="unpaid">${L('التاجر مدفعش', 'Did not pay')}</button></div>`}
      ${App.me.role === 'ceo' ? `<div class="row" style="margin-top:10px"><span class="small">${L('شهور الاسترجاع (0 = مقفول)', 'Clawback months (0 = off)')}</span><input class="i num" type="number" min="0" max="24" id="cbm" value="${j.clawback_months}" style="width:80px"><button class="btn sm ghost" id="cbSave">${t('save')}</button></div>` : ''}</div>` : ''}`);
  const contactDlg = x => {
    x = x || {};
    const { el: m, close } = modal({ title: x.id ? L('تعديل جهة اتصال', 'Edit contact') : L('جهة اتصال جديدة', 'New contact'), body: `<div class="form two">${hpField('name', L('الاسم', 'Name'), 'text', x.name)}${hpField('role', L('الدور', 'Role'), 'text', x.role)}
      ${hpField('phone', L('الموبايل', 'Mobile'), 'tel', x.phone, 'dir="ltr"')}${hpField('email', L('الإيميل', 'Email'), 'email', x.email, 'dir="ltr"')}<div class="full">${hpField('notes', L('ملاحظات', 'Notes'), 'text', x.notes)}</div>
      <label class="hp-check"><input type="checkbox" name="is_primary" ${+x.is_primary ? 'checked' : ''}> ${L('جهة الاتصال الأساسية', 'Main contact')}</label></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = e => hpSend(e.target, 'clientContactSave', { deal_id: id, id: x.id || 0, ...formData(m) }, () => { close(); again(); });
  };
  $('#ccAdd').onclick = () => contactDlg();
  $$('[data-cce]', el).forEach(b => b.onclick = () => contactDlg(j.contacts.find(x => x.id == b.dataset.cce)));
  $$('[data-ccd]', el).forEach(b => b.onclick = async () => { if (await confirmBox(L('تمسح جهة الاتصال دي؟', 'Delete this contact?'))) hpSend(b, 'clientContactDelete', { deal_id: id, id: +b.dataset.ccd }, again); });
  $('#cdAdd').onclick = () => {
    const { el: m, close } = modal({ title: L('مستند للعميل', 'Client document'), body: `<div class="form">${hpField('title', L('العنوان', 'Title'))}<label class="f">${L('النوع', 'Kind')}<select class="i" name="kind">${Object.keys(CDOC_K).map(k => `<option value="${k}">${L(...CDOC_K[k])}</option>`).join('')}</select></label>
      <label class="f">${L('الملف (PDF أو صورة، لحد 10 ميجا)', 'File (PDF or photo, up to 10 MB)')}<input class="i" type="file" name="file" accept="image/*,application/pdf"></label></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('ارفع', 'Upload')}</button>` });
    $('[data-go]', m).onclick = e => { const fd = hpForm(m); fd.append('deal_id', id); hpSend(e.target, 'clientDocUpload', fd, () => { close(); again(); }); };
  };
  $$('[data-cdd]', el).forEach(b => b.onclick = async () => { if (await confirmBox(L('تمسح المستند ده؟', 'Delete this document?'))) hpSend(b, 'clientDocDelete', { deal_id: id, id: +b.dataset.cdd }, again); });
  $('#crSave').onclick = e => hpSend(e.target, 'clientRenewalSave', { deal_id: id, renewal_date: $('#crd').value }, () => { toast(L('اتحفظ', 'Saved')); again(); });
  $$('[data-cm]', el).forEach(b => b.onclick = () => {
    const { el: m, close } = modal({ title: b.dataset.cm === 'left' ? L('التاجر وقف معانا', 'Merchant left') : L('التاجر مدفعش', 'Merchant did not pay'), body: `${hpArea('note', L('إيه اللي حصل؟', 'What happened?'), '', 3)}<p class="muted small">${j.clawback_months ? L(`العمولة اللي اتصرفت على التاجر ده آخر ${j.clawback_months} شهور هتتخصم من مرتب البياع الجاي في سطر لوحدها.`, `Commission paid on this merchant in the last ${j.clawback_months} months is deducted from the next payroll as its own line.`) : L('استرجاع العمولة مقفول دلوقتي (قرار الرئيس التنفيذي)، فمفيش خصم.', 'Clawback is off now (a CEO decision), so nothing is deducted.')}</p>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = e => hpSend(e.target, 'clientMark', { deal_id: id, kind: b.dataset.cm, note: $('[name=note]', m).value }, () => { close(); again(); });
  });
  $('#cmClear') && ($('#cmClear').onclick = async e => { if (await confirmBox(L('تشيل العلامة؟ الخصم هيتلغي لو لسه متصرفش.', 'Clear the mark? The clawback is cancelled if it is not paid yet.'))) hpSend(e.target, 'clientMark', { deal_id: id, clear: 1 }, again); });
  $('#cbSave') && ($('#cbSave').onclick = e => hpSend(e.target, 'clawbackSetting', { months: +$('#cbm').value }, () => { toast(L('اتحفظ', 'Saved')); again(); }));
}
