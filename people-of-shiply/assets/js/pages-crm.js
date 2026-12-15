/* People of Shiply · CRM: leads, pipeline, follow ups, and the portfolio of won clients.
   One loop: a lead (from the website form or added here) → its price card (a deal) → offer → contract → won. */
'use strict';

const LEAD_STAGE_CLS = { new: 'info', contacted: '', qualified: 'yel', offer: 'warn', negotiation: 'warn', won: 'good', lost: 'bad' };
const leadChip = s => `<span class="chip ${LEAD_STAGE_CLS[s] || ''}">${esc(t('ls_' + s))}</span>`;
const srcLabel = s => t('src_' + s);
const volTxt = v => v ? `<span class="num">${Number(v).toLocaleString('en')}</span> ${L('شحنة/شهر', 'per month')}` : '';
const dueTxt = l => l.next_action_at ? `<span class="${l.overdue ? 'txt-bad' : l.next_action_at === todayISO() ? 'txt-warn' : 'muted'}">${l.overdue ? '⚠ ' : ''}${fmtDate(l.next_action_at)}</span>` : '';
function todayISO() { const d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }

function leadForm(l = {}, j = {}) {
  const src = (j.sources || ['website', 'referral', 'cold_call', 'social', 'event', 'manual', 'other']);
  return `<div class="form grid" style="grid-template-columns:1fr 1fr;gap:10px">
    <label class="f" style="grid-column:1/-1">${L('اسم الشركة', 'Company')} *<input class="i" name="company" value="${esc(l.company || '')}" autofocus></label>
    <label class="f">${L('اسم المسؤول', 'Contact person')}<input class="i" name="contact_name" value="${esc(l.contact_name || '')}"></label>
    <label class="f">${L('الموبايل', 'Mobile')}<input class="i num" name="phone" dir="ltr" value="${esc(l.phone || '')}"></label>
    <label class="f">${L('الإيميل', 'Email')}<input class="i" name="email" dir="ltr" value="${esc(l.email || '')}"></label>
    <label class="f">${L('المدينة', 'City')}<input class="i" name="city" value="${esc(l.city || '')}"></label>
    <label class="f">${L('نوع النشاط', 'Business type')}<input class="i" name="business_type" value="${esc(l.business_type || '')}"></label>
    <label class="f">${L('عدد الشحنات في الشهر (تقريبا)', 'Shipments a month (about)')}<input class="i num" type="number" min="0" name="monthly_volume" value="${l.monthly_volume ?? ''}"></label>
    <label class="f">${L('المصدر', 'Source')}<select class="i" name="source">${src.map(s => `<option value="${s}" ${(l.source || 'manual') === s ? 'selected' : ''}>${srcLabel(s)}</option>`).join('')}</select></label>
    ${!l.id && j.all && j.people?.length ? `<label class="f">${L('المسؤول', 'Owner')}<select class="i" name="owner_id">${j.people.map(p => `<option value="${p.id}" ${p.id === App.me.id ? 'selected' : ''}>${esc(nm(p))}</option>`).join('')}</select></label>` : ''}
    <label class="f">${L('الخطوة الجاية', 'Next step')}<input class="i" name="next_action" value="${esc(l.next_action || '')}" placeholder="${L('مثلا: اتصل وحدد ميعاد', 'For example: call to book a meeting')}"></label>
    <label class="f">${L('ميعادها', 'Due on')}<input class="i" type="date" name="next_action_at" value="${esc(l.next_action_at || '')}"></label>
  </div>`;
}

App.pages.crm = async (el, arg) => {
  if (arg && /^\d+/.test(arg)) return leadView(el, parseInt(arg, 10));
  setTitle(t('m_crm'));
  const j = await get('leads');
  const view = localStorage.getItem('pos_crm_view') || 'board';
  const open = j.leads.filter(l => !['won', 'lost'].includes(l.stage));
  const due = open.filter(l => l.next_action_at && l.next_action_at <= todayISO());
  const vol = open.reduce((a, l) => a + (l.monthly_volume || 0), 0);
  el.innerHTML = `<div class="stats" style="margin-bottom:14px">
      <div class="stat"><div class="v num">${open.length}</div><div class="l">${L('عملاء محتملين مفتوحين', 'Open leads')}</div></div>
      <div class="stat"><div class="v num ${due.length ? 'txt-warn' : ''}">${due.length}</div><div class="l">${L('متابعات النهارده أو متأخرة', 'Follow ups due')}</div></div>
      <div class="stat"><div class="v num">${vol.toLocaleString('en')}</div><div class="l">${L('شحنات/شهر في الطريق', 'Shipments a month in the pipeline')}</div></div>
      <div class="stat"><div class="v num">${j.leads.filter(l => l.stage === 'won').length}</div><div class="l">${L('اتقفلوا', 'Won')}</div></div></div>
    <div class="row sb" style="margin-bottom:10px;gap:8px;flex-wrap:wrap"><div class="tabs" style="margin:0"><button data-v="board" class="${view === 'board' ? 'on' : ''}">${L('المراحل', 'Board')}</button><button data-v="list" class="${view === 'list' ? 'on' : ''}">${L('قايمة', 'List')}</button></div>
      <div class="row" style="gap:8px">${j.all ? `<select class="i" id="own" style="width:180px"><option value="">${L('كل البياعين', 'All salespeople')}</option>${j.people.map(p => `<option value="${p.id}">${esc(nm(p))}</option>`).join('')}</select>` : ''}
      <input class="i" id="q" placeholder="${t('search')}" style="width:200px"><a class="btn ghost" href="join.html" target="_blank">${L('فورم الموقع', 'Website form')} ↗</a><button class="btn pri" id="add">+ ${L('عميل محتمل', 'Lead')}</button></div></div>
    <div id="crmBody"></div>`;
  const filt = () => { const q = $('#q').value.trim().toLowerCase(), o = $('#own') ? $('#own').value : '';
    return j.leads.filter(l => (!o || String(l.owner_id) === o) && (!q || [l.number, l.company, l.contact_name, l.phone, l.city].join(' ').toLowerCase().includes(q))); };
  const card = l => `<div class="lead-card" data-id="${l.id}"><div class="row sb"><b><bdi>${esc(l.company)}</bdi></b>${l.source === 'website' ? `<span class="chip info sm">${L('الموقع', 'Web')}</span>` : ''}</div>
      <div class="muted small">${esc(l.contact_name || '')}${l.city ? ' · ' + esc(l.city) : ''}</div>
      <div class="small" style="margin-top:4px">${volTxt(l.monthly_volume)}</div>
      ${l.next_action || l.next_action_at ? `<div class="small" style="margin-top:6px">${esc(l.next_action || '')} ${dueTxt(l)}</div>` : ''}
      ${j.all && l.owner ? `<div class="muted small" style="margin-top:4px">${esc(nm(l.owner))}</div>` : ''}</div>`;
  const draw = () => {
    const rows = filt(), v = localStorage.getItem('pos_crm_view') || 'board';
    if (v === 'board') {
      $('#crmBody').innerHTML = `<div class="board">${j.stages.map(s => { const c = rows.filter(l => l.stage === s);
        return `<div class="col"><div class="colh">${leadChip(s)} <span class="chip num">${c.length}</span></div>${c.map(card).join('') || `<div class="muted small empty-col">—</div>`}</div>`; }).join('')}</div>`;
    } else {
      $('#crmBody').innerHTML = `<div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الرقم', 'Number')}</th><th>${L('الشركة', 'Company')}</th><th>${L('المرحلة', 'Stage')}</th><th>${L('الحجم', 'Volume')}</th><th>${L('المصدر', 'Source')}</th>${j.all ? `<th>${L('المسؤول', 'Owner')}</th>` : ''}<th>${L('الخطوة الجاية', 'Next step')}</th></tr></thead><tbody>
        ${rows.map(l => `<tr class="click" data-id="${l.id}"><td class="num">${esc(l.number)}</td><td><b><bdi>${esc(l.company)}</bdi></b><div class="muted small">${esc(l.contact_name || '')}</div></td><td>${leadChip(l.stage)}</td><td class="small">${volTxt(l.monthly_volume)}</td><td class="small">${srcLabel(l.source)}</td>${j.all ? `<td class="small">${esc(l.owner ? nm(l.owner) : '')}</td>` : ''}<td class="small">${esc(l.next_action || '')} ${dueTxt(l)}</td></tr>`).join('')
        || `<tr><td colspan="7" class="empty">${L('مفيش عملاء محتملين', 'No leads')}</td></tr>`}</tbody></table></div>`;
    }
    $$('[data-id]', $('#crmBody')).forEach(r => r.onclick = () => location.hash = '#/crm/' + r.dataset.id);
  };
  $$('[data-v]', el).forEach(b => b.onclick = () => { localStorage.setItem('pos_crm_view', b.dataset.v); $$('[data-v]', el).forEach(x => x.classList.toggle('on', x === b)); draw(); });
  $('#q').oninput = draw; $('#own') && ($('#own').onchange = draw); draw();
  $('#add').onclick = () => {
    const { el: m, close } = modal({ title: L('عميل محتمل جديد', 'New lead'), body: leadForm({}, j), foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = async ev => { busy(ev.target, true); try { const r = await api('leadSave', formData(m)); close(); location.hash = '#/crm/' + r.id; } catch (e) { fail(e); busy(ev.target, false); } };
  };
};

async function leadView(el, id) {
  const j = await get('lead', { id }); const l = j.lead, d = j.deal;
  setTitle(l.company);
  const followsDeal = d && ['negotiation', 'won'].includes(l.stage);
  const manual = ['new', 'contacted', 'qualified'];
  const ACT_IC = { note: '✎', call: '☎', meeting: '◎', email: '✉', whatsapp: '✆', visit: '⌖', stage: '→', assign: '⇄' };
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/crm">← ${t('back')}</a><div style="flex:1"></div>${leadChip(l.stage)}</div>
  <div class="grid" style="grid-template-columns:minmax(0,1fr) 340px;align-items:start" id="leadGrid">
    <div class="stack">
      <div class="card"><div class="row sb"><div><h2><bdi>${esc(l.company)}</bdi></h2><div class="muted"><span class="num">${esc(l.number)}</span> · ${srcLabel(l.source)} · ${fmtDate(l.created_at)}${l.owner ? ' · ' + esc(nm(l.owner)) : ''}</div></div>
        <button class="btn ghost sm" id="edit">${t('edit')}</button></div>
        <div class="kv" style="margin-top:12px">
          ${l.contact_name ? `<div><span>${L('المسؤول', 'Contact')}</span><b>${esc(l.contact_name)}</b></div>` : ''}
          ${l.phone ? `<div><span>${L('الموبايل', 'Mobile')}</span><b class="num" dir="ltr"><a href="tel:${esc(l.phone)}">${esc(l.phone)}</a> · <a href="https://wa.me/${esc(l.phone.replace(/^0/, '20').replace(/\D/g, ''))}" target="_blank" rel="noopener">WhatsApp</a></b></div>` : ''}
          ${l.email ? `<div><span>${L('الإيميل', 'Email')}</span><b dir="ltr"><a href="mailto:${esc(l.email)}">${esc(l.email)}</a></b></div>` : ''}
          ${l.city ? `<div><span>${L('المدينة', 'City')}</span><b>${esc(l.city)}</b></div>` : ''}
          ${l.business_type ? `<div><span>${L('النشاط', 'Business')}</span><b>${esc(l.business_type)}</b></div>` : ''}
          ${l.monthly_volume ? `<div><span>${L('الحجم', 'Volume')}</span><b>${volTxt(l.monthly_volume)}</b></div>` : ''}
        </div>
        ${l.message ? `<div class="soft-box" style="margin-top:12px"><div class="muted small">${L('رسالة العميل من الموقع', 'Message from the website form')}</div>${esc(l.message)}</div>` : ''}
        ${l.stage === 'lost' && l.lost_reason ? `<div class="chip bad" style="margin-top:10px;white-space:normal">${L('السبب', 'Reason')}: ${esc(l.lost_reason === 'deal' ? L('الصفقة اتقفلت كمكملتش', 'the deal was marked lost') : l.lost_reason)}</div>` : ''}
      </div>
      <div class="card"><h3>${L('سجل التواصل', 'Activity')}</h3>
        <div class="form stack" style="margin:10px 0 14px">
          <div class="row" style="gap:6px;flex-wrap:wrap" id="kinds">${['call', 'whatsapp', 'meeting', 'visit', 'email', 'note'].map((k, i) => `<button class="btn ${i ? 'ghost' : 'pri'} sm" data-k="${k}">${ACT_IC[k]} ${t('la_' + k)}</button>`).join('')}</div>
          <textarea class="i" id="nb" rows="2" placeholder="${L('حصل إيه؟', 'What happened?')}"></textarea>
          <div class="row" style="gap:8px;flex-wrap:wrap"><input class="i" id="na" placeholder="${L('الخطوة الجاية (اختياري)', 'Next step (optional)')}" style="flex:1;min-width:180px"><input class="i" type="date" id="nat" style="width:170px"><button class="btn pri" id="addNote">${t('save')}</button></div>
        </div>
        ${j.activities.map(a => `<div class="li"><span class="ic">${ACT_IC[a.kind] || '•'}</span><div class="grow"><div class="t">${a.kind === 'stage' ? L('المرحلة', 'Stage') + ': ' + esc(t('ls_' + a.body.split(':')[0]) + (a.body.includes(':') ? ' ·' + a.body.slice(a.body.indexOf(':') + 1) : '')) : a.kind === 'assign' ? L('اتحول لـ', 'Assigned to') + ' ' + esc(a.body) : esc(a.body)}</div><div class="s">${a.kind !== 'stage' && a.kind !== 'assign' ? t('la_' + a.kind) + ' · ' : ''}${esc(a.actor || L('النظام', 'System'))}</div></div><span class="muted small">${fmtDT(a.at)}</span></div>`).join('')}
      </div>
    </div>
    <div class="stack">
      <div class="card"><h3>${L('الخطوة الجاية', 'Next step')}</h3>
        ${l.next_action || l.next_action_at ? `<div style="margin-top:6px"><b>${esc(l.next_action || '')}</b> ${dueTxt(l)}</div>` : `<div class="muted small">${L('مفيش. حدد خطوة جاية علشان النظام يفكرك.', 'None. Set one and the system reminds you on the day.')}</div>`}
      </div>
      <div class="card stack"><h3>${L('كارت الأسعار والعقد', 'Price card and contract')}</h3>
        ${d ? `<div class="row sb"><span class="num">${esc(d.number)}</span>${chip(d.status)}</div>${d.contract_no ? `<div class="muted small">${L('العقد', 'Contract')} <span class="num">${esc(d.contract_no)}${d.revision > 1 ? ' R' + d.revision : ''}</span></div>` : ''}
          <a class="btn pri" href="#/deals/${d.id}">${L('افتح الصفقة', 'Open the deal')}</a><div class="row" style="gap:6px"><a class="btn ghost sm" style="flex:1" href="sales/?deal=${d.id}&mode=offer">${L('العرض', 'Offer')}</a><a class="btn ghost sm" style="flex:1" href="sales/?deal=${d.id}&mode=contract">${L('العقد', 'Contract')}</a></div>`
        : j.can_deal && l.stage !== 'lost' ? `<div class="muted small">${L('كارت الأسعار بيبدأ نسخة من المعيار بتاع الشركة. العرض التقديمي والعقد بيطلعوا منه.', 'The price card starts as a copy of the company standard. The offer and the contract are both drawn from it.')}</div><button class="btn pri" id="toDeal">${L('اعمل كارت الأسعار', 'Build the price card')}</button>`
        : `<div class="muted small">${L('لسه مفيش كارت أسعار.', 'No price card yet.')}</div>`}
      </div>
      <div class="card stack"><h3>${L('المرحلة', 'Stage')}</h3>
        ${followsDeal ? `<div class="muted small">${L('المرحلة دلوقتي ماشية مع الصفقة: بتبقى "اتقفل" لما العقد الموقع يتعتمد.', 'The stage now follows the deal: it becomes Won when the signed contract is verified.')}</div>`
        : `<div class="row" style="gap:6px;flex-wrap:wrap">${manual.map(s => `<button class="btn ${l.stage === s ? 'pri' : 'ghost'} sm" data-stage="${s}">${t('ls_' + s)}</button>`).join('')}${d && l.stage !== 'offer' ? `<button class="btn ghost sm" data-stage="offer">${t('ls_offer')}</button>` : ''}</div>
          ${l.stage !== 'lost' ? `<button class="btn ghost" data-stage="lost">${L('العميل مش مهتم', 'Not interested (lost)')}</button>` : ''}`}
        ${j.all ? `<label class="f">${L('المسؤول', 'Owner')}<select class="i" id="owner">${j.people.map(p => `<option value="${p.id}" ${p.id === l.owner_id ? 'selected' : ''}>${esc(nm(p))}</option>`).join('')}${l.owner_id ? '' : `<option value="" selected>—</option>`}</select></label>` : ''}
      </div>
    </div></div>`;
  if (innerWidth < 1000) $('#leadGrid').style.gridTemplateColumns = '1fr';
  let kind = 'call';
  $$('[data-k]', el).forEach(b => b.onclick = () => { kind = b.dataset.k; $$('[data-k]', el).forEach(x => x.className = 'btn sm ' + (x === b ? 'pri' : 'ghost')); });
  $('#addNote').onclick = async ev => { busy(ev.target, true); try { await api('leadNote', { id, kind, body: $('#nb').value, next_action: $('#na').value, next_action_at: $('#nat').value }); toast(L('اتسجل', 'Saved')); App.go(); } catch (e) { fail(e); busy(ev.target, false); } };
  $$('[data-stage]', el).forEach(b => b.onclick = async () => {
    const s = b.dataset.stage;
    if (s === 'lost') {
      const { el: m, close } = modal({ title: L('العميل مش مهتم', 'Not interested'), body: `<label class="f">${L('ليه؟', 'Why?')}<textarea class="i" name="reason" placeholder="${L('مثلا: السعر، عنده شركة تانية، الحجم صغير', 'For example: price, has another courier, volume too small')}"></textarea></label>`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn bad" data-go>${t('save')}</button>` });
      $('[data-go]', m).onclick = async () => { try { await api('leadStage', { id, stage: 'lost', ...formData(m) }); close(); App.go(); } catch (e) { fail(e); } };
      return;
    }
    try { await api('leadStage', { id, stage: s }); App.go(); } catch (e) { fail(e); }
  });
  $('#owner') && ($('#owner').onchange = async e => { try { await api('leadAssign', { id, owner_id: e.target.value }); toast(L('اتحول', 'Reassigned')); App.go(); } catch (er) { fail(er); } });
  $('#toDeal') && ($('#toDeal').onclick = async ev => { busy(ev.target, true); try { const r = await api('leadToDeal', { id }); location.href = 'sales/?deal=' + r.deal_id; } catch (e) { fail(e); busy(ev.target, false); } });
  $('#edit').onclick = () => {
    const { el: m, close } = modal({ title: L('تعديل البيانات', 'Edit details'), body: leadForm(l, j), foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = async ev => { busy(ev.target, true); try { await api('leadSave', { id, ...formData(m) }); close(); App.go(); } catch (e) { fail(e); busy(ev.target, false); } };
  };
}

App.pages.portfolio = async el => {
  setTitle(t('m_portfolio'));
  const j = await get('portfolio');
  const by = {};
  j.clients.forEach(c => { const k = c.owner_id; (by[k] = by[k] || { owner: c.owner, list: [] }).list.push(c); });
  const vol = j.clients.reduce((a, c) => a + (c.monthly_volume || 0), 0);
  el.innerHTML = `<div class="stats" style="margin-bottom:14px"><div class="stat"><div class="v num">${j.clients.length}</div><div class="l">${L('عملاء متعاقدين', 'Clients under contract')}</div></div>
      <div class="stat"><div class="v num">${vol.toLocaleString('en')}</div><div class="l">${L('شحنات/شهر متوقعة', 'Expected shipments a month')}</div></div>
      ${j.all ? `<div class="stat"><div class="v num">${Object.keys(by).length}</div><div class="l">${L('بياعين عندهم عملاء', 'Salespeople with clients')}</div></div>` : ''}</div>
    <div class="muted small" style="margin-bottom:12px">${L('العميل بيدخل المحفظة لما عقده الموقع يتعتمد. الحجم من بيانات العميل المحتمل؛ الشحنات والإيراد الفعلي بييجوا من رفع أرقام التجار الشهري، ومدير الحساب المكتوب هنا هو اللي بياخد عمولة الحساب.', 'A client joins the portfolio when its signed contract is verified. Volume comes from the lead; actual shipments and revenue come from the monthly merchant upload, and the account manager here gets the account commission.')}</div>
    ${Object.values(by).map(g => `<div class="card" style="margin-bottom:14px"><div class="row sb"><h3>${esc(g.owner ? nm(g.owner) : '—')}</h3><span class="chip num">${g.list.length}</span></div>
      <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('العميل', 'Client')}</th><th>${L('العقد', 'Contract')}</th><th>${L('بداية العقد', 'Start')}</th><th>${L('الحجم', 'Volume')}</th><th>${L('آخر شهر', 'Last month')}</th><th>${L('مدير الحساب', 'Account manager')}</th>${j.can_assign ? `<th>${L('حوله لـ', 'Hand over to')}</th>` : ''}</tr></thead><tbody>
      ${g.list.map(c => `<tr><td><a href="#/deals/${c.id}"><b><bdi>${esc(c.client)}</bdi></b></a><div class="muted small">${esc([c.contact_name, c.city, c.business_type].filter(Boolean).join(' · '))}</div></td><td class="num">${esc(c.contract_no || '')}${c.revision > 1 ? ' R' + c.revision : ''}</td>
        <td class="small">${esc(c.start || '')}</td><td class="small">${volTxt(c.monthly_volume)}</td><td class="small">${c.last_month ? `<span class="num">${esc(c.last_month.month)}</span> · <span class="num">${money(c.last_month.shipments)}</span> ${L('شحنة', 'shipments')} · <span class="num">${money(c.last_month.revenue)}</span> ${t('egp')}<div class="muted">${L('شهر شحن رقم', 'Shipping month')} <span class="num">${c.month_no}</span></div>` : `<span class="muted">${L('لسه مفيش أرقام', 'No numbers yet')}</span>`}</td>
        <td class="small">${j.can_assign ? `<select class="i sm" data-am="${c.id}"><option value="0">—</option>${(j.ams || []).map(p => `<option value="${p.id}" ${p.id === c.am_id ? 'selected' : ''}>${esc(nm(p))}</option>`).join('')}</select>` : esc(c.am ? nm(c.am) : '—')}</td>
        ${j.can_assign ? `<td><select class="i sm" data-assign="${c.id}">${j.people.map(p => `<option value="${p.id}" ${p.id === c.owner_id ? 'selected' : ''}>${esc(nm(p))}</option>`).join('')}</select></td>` : ''}</tr>`).join('')}</tbody></table></div></div>`).join('')
    || `<div class="card empty">${L('لسه مفيش عملاء متعاقدين. العميل بيظهر هنا لما عقده الموقع يتعتمد.', 'No clients under contract yet. A client appears here once its signed contract is verified.')}</div>`}`;
  $$('[data-assign]', el).forEach(s => s.onchange = async () => { if (!await confirmBox(L('العميل ده هيتحول لمحفظة البياع التاني.', 'This client moves to the other salesperson\'s portfolio.'))) return App.go(); try { await api('dealAssign', { id: s.dataset.assign, owner_id: s.value }); toast(L('اتحول', 'Handed over')); App.go(); } catch (e) { fail(e); } });
  $$('[data-am]', el).forEach(s => s.onchange = async () => { try { await api('dealAm', { id: s.dataset.am, am_id: s.value }); toast(L('اتحفظ', 'Saved')); } catch (e) { fail(e); App.go(); } });
};
