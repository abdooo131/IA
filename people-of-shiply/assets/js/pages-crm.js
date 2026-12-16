/* People of Shiply · CRM: leads, pipeline, follow ups, and the portfolio of won clients.
   One loop: a lead (from the website form or added here) → its price card (a deal) → offer → contract → won. */
'use strict';

const LEAD_STAGE_CLS = { new: 'info', contacted: '', qualified: 'yel', offer: 'warn', negotiation: 'warn', won: 'good', lost: 'bad' };
const leadChip = s => `<span class="chip ${LEAD_STAGE_CLS[s] || ''}">${esc(t('ls_' + s))}</span>`;
const srcLabel = s => t('src_' + s);
const revTxt = v => v == null ? '' : `<span class="num">${Math.round(v).toLocaleString('en')}</span> ${L('ج/شهر', 'EGP a month')}`;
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
    <label class="f">${L('إيراد شيبلي على الشحنة (جنيه)', 'Shiply revenue per shipment (EGP)')}<input class="i num" type="number" min="0" step="0.01" name="revenue_per_shipment" value="${l.revenue_per_shipment ?? ''}"></label>
    <p class="muted small" style="margin:-4px 0 4px">${L('الإيراد المتوقع في الشهر = عدد الشحنات × الإيراد على الشحنة', 'Expected revenue a month = shipments × revenue per shipment')}</p>
    <label class="f">${L('المصدر', 'Source')}<select class="i" name="source">${src.map(s => `<option value="${s}" ${(l.source || 'manual') === s ? 'selected' : ''}>${srcLabel(s)}</option>`).join('')}</select></label>
    ${!l.id && j.all && j.people?.length ? `<label class="f">${L('المسؤول', 'Owner')}<select class="i" name="owner_id">${j.people.map(p => `<option value="${p.id}" ${p.id === App.me.id ? 'selected' : ''}>${esc(nm(p))}</option>`).join('')}</select></label>` : ''}
    <label class="f">${L('الخطوة الجاية', 'Next step')}<input class="i" name="next_action" value="${esc(l.next_action || '')}" placeholder="${L('مثلا: اتصل وحدد ميعاد', 'For example: call to book a meeting')}"></label>
    <label class="f">${L('ميعادها', 'Due on')}<input class="i" type="date" name="next_action_at" value="${esc(l.next_action_at || '')}"></label>
  </div>`;
}

/* ---------- follow ups: everything due, in one list ---------- */
function followUpsHTML(leads, all) {
  const t0 = todayISO(), wk = new Date(Date.now() + 7 * 864e5).toISOString().slice(0, 10);
  const open = leads.filter(l => !['won', 'lost'].includes(l.stage));
  const late = open.filter(l => l.next_action_at && l.next_action_at < t0), today = open.filter(l => l.next_action_at === t0);
  const soon = open.filter(l => l.next_action_at && l.next_action_at > t0 && l.next_action_at <= wk), none = open.filter(l => !l.next_action_at);
  const row = l => `<div class="li click" data-id="${l.id}"><span class="ic">${icon('target')}</span><div class="grow"><div class="t"><bdi>${esc(l.company)}</bdi> ${leadChip(l.stage)}</div><div class="s">${esc(l.next_action || L('مفيش خطوة جاية', 'No next step'))}${all && l.owner ? ' · ' + esc(nm(l.owner)) : ''}</div></div>${dueTxt(l)}</div>`;
  const block = (title, list, cls) => list.length ? `<div class="card" style="margin-bottom:12px"><div class="row sb"><h3 class="${cls || ''}">${title}</h3><span class="chip num">${list.length}</span></div>${list.map(row).join('')}</div>` : '';
  return (block(L('متأخرة', 'Late'), late, 'txt-bad') + block(L('النهارده', 'Today'), today, 'txt-warn') + block(L('الأسبوع ده', 'This week'), soon) + block(L('من غير خطوة جاية', 'No next step set'), none))
    || `<div class="card empty">${L('مفيش متابعات. شغل حلو!', 'No follow ups waiting. Nice work!')}</div>`;
}

/* ---------- sales report ---------- */
async function crmReportHTML() {
  const r = await get('crmReport');
  const pct = (a, b) => b ? Math.round(100 * a / b) + '%' : '—';
  const f = r.funnel, steps = ['new', 'contacted', 'qualified', 'offer', 'negotiation', 'won'];
  const max = Math.max(1, f.new || 0);
  return `<div class="stats" style="margin-bottom:14px">
      <div class="stat"><div class="v num">${r.total}</div><div class="l">${L('كل العملاء المحتملين', 'All leads')}</div></div>
      <div class="stat"><div class="v num">${r.win_rate === null ? '—' : r.win_rate + '%'}</div><div class="l">${L('نسبة القفل (اتقفل ÷ اتقفل + خسرنا)', 'Win rate (won ÷ won and lost)')}</div></div>
      <div class="stat"><div class="v num">${r.days_to_win ?? '—'}</div><div class="l">${L('متوسط الأيام لحد العقد', 'Average days to a signed contract')}</div></div>
      <div class="stat"><div class="v num">${r.won_clients}</div><div class="l">${L('عملاء متعاقدين', 'Clients under contract')}</div></div></div>
    <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px">
      <div class="card"><h3>${L('القمع: وصلوا لحد فين', 'Funnel: how far leads get')}</h3>
        ${steps.map(s => `<div style="margin:8px 0"><div class="row sb small"><span>${t('ls_' + s)}</span><span class="num">${f[s]} · ${pct(f[s], f.new)}</span></div><div class="bar"><i style="width:${Math.round(100 * f[s] / max)}%"></i></div></div>`).join('')}</div>
      <div class="card"><h3>${L('آخر 6 شهور', 'Last 6 months')}</h3><div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الشهر', 'Month')}</th><th>${L('جداد', 'New leads')}</th><th>${L('عقود', 'Signed')}</th></tr></thead><tbody>
        ${r.months.map(m => `<tr><td class="num">${m.month}</td><td class="num">${m.new}</td><td class="num">${m.won}</td></tr>`).join('')}</tbody></table></div></div>
      <div class="card"><h3>${L('العملاء جايين منين', 'Where leads come from')}</h3><div class="tablewrap"><table class="tbl"><thead><tr><th>${L('المصدر', 'Source')}</th><th>${L('عدد', 'Leads')}</th><th>${L('اتقفل', 'Won')}</th><th>%</th></tr></thead><tbody>
        ${r.sources.sort((a, b) => b.leads - a.leads).map(s => `<tr><td>${srcLabel(s.source)}</td><td class="num">${s.leads}</td><td class="num">${s.won}</td><td class="num">${pct(s.won, s.leads)}</td></tr>`).join('') || `<tr><td colspan="4" class="empty">—</td></tr>`}</tbody></table></div></div>
      <div class="card"><h3>${L('ليه بنخسر', 'Why we lose')}</h3>${r.reasons.map(x => `<div class="li"><div class="grow">${esc(x.reason)}</div><span class="chip num">${x.count}</span></div>`).join('') || `<div class="muted small">${L('لسه مفيش', 'Nothing yet')}</div>`}</div>
    </div>
    <div class="card" style="margin-top:14px"><h3>${L('الفريق', 'The team')}</h3><div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الاسم', 'Name')}</th><th>${L('مفتوح', 'Open')}</th><th>${L('شحنات في الطريق', 'Pipeline shipments')}</th><th>${L('إيراد متوقع/شهر', 'Expected revenue a month')}</th><th>${L('اتقفل', 'Won')}</th><th>${L('خسرنا', 'Lost')}</th><th>${L('نسبة القفل', 'Win rate')}</th><th>${L('اتكلم معاهم آخر 30 يوم', 'Contacted in 30 days')}</th><th>${L('متأخرة', 'Late follow ups')}</th><th>${L('من غير خطوة', 'No next step')}</th></tr></thead><tbody>
      ${r.people.map(p => `<tr><td><b>${esc(nm(p))}</b></td><td class="num">${p.open}</td><td class="num">${p.pipeline.toLocaleString('en')}</td><td class="num">${Math.round(p.expected_revenue || 0).toLocaleString('en')}</td><td class="num">${p.won}</td><td class="num">${p.lost}</td><td class="num">${p.win_rate === null ? '—' : p.win_rate + '%'}</td><td class="num">${p.touched_30}</td><td class="num ${p.overdue ? 'txt-bad' : ''}">${p.overdue}</td><td class="num ${p.no_next ? 'txt-warn' : ''}">${p.no_next}</td></tr>`).join('')}</tbody></table></div></div>`;
}

/* ---------- import leads from a spreadsheet ---------- */
function leadImportDialog() {
  const { el: m, close } = modal({ title: L('استيراد عملاء محتملين', 'Import leads'), body: `<div class="stack">
    <div class="muted small">${L('ملف CSV من Excel أو Google Sheets. أول سطر أسماء الأعمدة: company, contact, phone, email, city, business, volume, source, owner (كود البياع). الشركة بس هي اللي لازم. أي عميل موجود قبل كده بيتساب.', 'A CSV file from Excel or Google Sheets. The first row names the columns: company, contact, phone, email, city, business, volume, source, owner (the salesperson code). Only company is required. Anyone already in the CRM is skipped.')}</div>
    <input type="file" class="i" id="imf" accept=".csv,text/csv"><textarea class="i" id="imt" rows="6" placeholder="company,contact,phone,city,volume&#10;Nile Shoes,Mai,01012345678,Giza,1500"></textarea><div id="imr"></div></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('استورد', 'Import')}</button>` });
  $('#imf', m).onchange = e => { const f = e.target.files[0]; if (f) f.text().then(x => $('#imt', m).value = x); };
  $('[data-go]', m).onclick = async ev => {
    busy(ev.target, true);
    try {
      const r = await api('leadImport', { csv: $('#imt', m).value });
      $('#imr', m).innerHTML = `<div class="note">${L('اتضاف', 'Added')} <b class="num">${r.made}</b>. ${r.skipped.length ? L('اتساب', 'Skipped') + ' ' + r.skipped.length + ':<br>' + r.skipped.slice(0, 12).map(s => `${L('سطر', 'Row')} ${s.row}: ${esc(s.why)}`).join('<br>') : ''}</div>`;
      ev.target.textContent = L('تمام', 'Done'); busy(ev.target, false); ev.target.onclick = () => { close(); App.go(); };
    } catch (e) { fail(e); busy(ev.target, false); }
  };
}

/* ---------- save a new lead, with the duplicate check ---------- */
async function saveNewLead(m, close, btn, extra = {}) {
  busy(btn, true);
  try { const r = await api('leadSave', { ...formData(m), ...extra }); close(); location.hash = '#/crm/' + r.id; }
  catch (e) {
    busy(btn, false);
    if (!String(e.code || '').startsWith('duplicate_lead:')) return fail(e);
    const [, num, id, mine] = e.code.split(':');
    const { el: d, close: c2 } = modal({ title: L('العميل ده موجود قبل كده', 'This client is already in the CRM'),
      body: `<p>${L('فيه عميل محتمل بنفس الموبايل أو نفس اسم الشركة', 'There is a lead with the same mobile or company name')}${num ? `: <b class="num">${esc(num)}</b>` : ''}.</p><p class="muted small">${mine === '1' ? L('تقدر تفتحه وتكمل عليه.', 'You can open it and carry on there.') : L('هو مع زميل تاني. كلم مدير المبيعات لو محتاج تشتغل عليه.', 'A colleague owns it. Ask the sales manager if you need to work on it.')}</p>`,
      foot: `<button class="btn ghost" data-add>${App.me.perms.includes('crm.all') ? L('ضيفه برضه', 'Add it anyway') : L('اطلب من مدير المبيعات يضيفه', 'Ask the sales manager to add it')}</button>${mine === '1' ? `<button class="btn pri" data-open>${L('افتح الموجود', 'Open the existing one')}</button>` : `<button class="btn pri" data-x>${t('cancel')}</button>`}` });
    const o = $('[data-open]', d); if (o) o.onclick = () => { c2(); close(); location.hash = '#/crm/' + id; };
    $('[data-add]', d).onclick = async () => {
      c2();
      if (App.me.perms.includes('crm.all')) return saveNewLead(m, close, btn, { force: 1 });
      // only the sales manager adds a duplicate: the try is refused and the manager is told
      try { await api('leadSave', { ...formData(m), force: 1 }); } catch (er) { if (er.code === 'duplicate_needs_manager') { toast(errMsg(er.code)); close(); } else fail(er); }
    };
  }
}

/* ---------- client page: a merchant after signing ---------- */
const HEALTH = { healthy: ['good', 'ماشي كويس', 'Healthy'], slowing: ['warn', 'بيقل', 'Slowing down'], at_risk: ['bad', 'محتاج اهتمام', 'Needs attention'], new: ['info', 'جديد، لسه مفيش أرقام', 'New, no numbers yet'] };
const healthChip = h => { const x = HEALTH[h.state] || HEALTH.new; return `<span class="chip ${x[0]}">${L(x[1], x[2])}${h.change !== null && h.change !== undefined ? ` <span class="num">${h.change > 0 ? '+' : ''}${h.change}%</span>` : ''}</span>`; };
App.pages.client = async (el, arg) => {
  const id = parseInt(arg, 10); if (!id) { location.hash = '#/portfolio'; return; }
  const j = await get('client', { id }); const c = j.client;
  setTitle(c.name);
  const ACT_IC = { note: '✎', call: '☎', meeting: '◎', email: '✉', whatsapp: '✆', visit: '⌖', stage: '→', assign: '⇄', complaint: '⚠' };
  const maxS = Math.max(1, ...j.months.map(m => +m.shipments));
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/portfolio">← ${t('back')}</a><div style="flex:1"></div>${healthChip(j.health)}</div>
  <div class="grid" style="grid-template-columns:minmax(0,1fr) 340px;align-items:start" id="cGrid">
    <div class="stack">
      <div class="card"><h2><bdi>${esc(c.name)}</bdi></h2><div class="muted">${c.contract_no ? `${L('عقد', 'Contract')} <span class="num">${esc(c.contract_no)}${c.revision > 1 ? ' R' + c.revision : ''}</span> · ` : ''}${c.start ? L('بداية', 'Started') + ' ' + esc(c.start) : ''}${c.lead_number ? ` · <a href="#/crm/${c.lead_id}" class="num">${esc(c.lead_number)}</a>` : ''}</div>
        <div class="kv" style="margin-top:12px">
          ${c.contact_name ? `<div><span>${L('المسؤول', 'Contact')}</span><b>${esc(c.contact_name)}</b></div>` : ''}
          ${c.phone ? `<div><span>${L('الموبايل', 'Mobile')}</span><b class="num" dir="ltr"><a href="tel:${esc(c.phone)}">${esc(c.phone)}</a> · <a href="https://wa.me/${esc(c.phone.replace(/^0/, '20').replace(/\D/g, ''))}" target="_blank" rel="noopener">WhatsApp</a></b></div>` : ''}
          ${c.email ? `<div><span>${L('الإيميل', 'Email')}</span><b dir="ltr"><a href="mailto:${esc(c.email)}">${esc(c.email)}</a></b></div>` : ''}
          ${c.city ? `<div><span>${L('المدينة', 'City')}</span><b>${esc(c.city)}</b></div>` : ''}
          <div><span>${L('البياع', 'Salesperson')}</span><b>${esc(c.owner ? nm(c.owner) : '—')}</b></div>
          <div><span>${L('مدير الحساب', 'Account manager')}</span><b>${esc(c.am ? nm(c.am) : '—')}</b></div>
        </div></div>
      <div class="card"><h3>${L('الشحنات كل شهر', 'Shipments each month')}</h3>
        ${j.months.length ? j.months.map(m => `<div style="margin:7px 0"><div class="row sb small"><span class="num">${m.month}</span><span><span class="num">${money(m.shipments)}</span> ${L('شحنة', 'shipments')} · <span class="num">${money(m.revenue)}</span> ${t('egp')}</span></div><div class="bar"><i style="width:${Math.round(100 * m.shipments / maxS)}%"></i></div></div>`).join('')
          : `<div class="muted small">${L('الأرقام بتيجي من رفع أرقام التجار الشهري.', 'Numbers come from the monthly merchant upload.')}</div>`}</div>
      <div class="card"><h3>${L('سجل التواصل', 'Activity')}</h3>
        <div class="form stack" style="margin:10px 0 14px">
          <div class="row" style="gap:6px;flex-wrap:wrap">${['call', 'whatsapp', 'visit', 'meeting', 'email', 'note', 'complaint'].map((k, i) => `<button class="btn ${i ? 'ghost' : 'pri'} sm" data-k="${k}">${ACT_IC[k]} ${k === 'complaint' ? L('شكوى', 'Complaint') : t('la_' + k)}</button>`).join('')}</div>
          <textarea class="i" id="nb" rows="2" placeholder="${L('حصل إيه؟', 'What happened?')}"></textarea>
          <div class="row" style="gap:8px;flex-wrap:wrap"><input class="i" id="na" placeholder="${L('الخطوة الجاية (اختياري)', 'Next step (optional)')}" style="flex:1;min-width:180px"><input class="i" type="date" id="nat" style="width:170px"><button class="btn pri" id="addNote">${t('save')}</button></div>
        </div>
        ${j.activities.map(a => `<div class="li"><span class="ic">${ACT_IC[a.kind] || '•'}</span><div class="grow"><div class="t">${a.kind === 'stage' ? L('المرحلة', 'Stage') + ': ' + esc(t('ls_' + a.body.split(':')[0])) : a.kind === 'assign' ? L('اتحول لـ', 'Assigned to') + ' ' + esc(a.body) : esc(a.body)}</div><div class="s">${a.src === 'lead' ? L('قبل التعاقد', 'Before signing') + ' · ' : ''}${esc(a.actor || L('النظام', 'System'))}</div></div><span class="muted small">${fmtDT(a.at)}</span></div>`).join('') || `<div class="muted small">${L('لسه مفيش', 'Nothing yet')}</div>`}
      </div>
    </div>
    <div class="stack">
      <div class="card"><h3>${L('الخطوة الجاية', 'Next step')}</h3>${c.next_action || c.next_action_at ? `<div style="margin-top:6px"><b>${esc(c.next_action || '')}</b> ${c.next_action_at ? `<span class="${c.next_action_at < todayISO() ? 'txt-bad' : 'muted'}">${fmtDate(c.next_action_at)}</span>` : ''}</div>` : `<div class="muted small">${L('حدد خطوة جاية والنظام هيفكرك يومها.', 'Set a next step and the system reminds you on the day.')}</div>`}</div>
      <div class="card stack"><h3>${L('العقد', 'Contract')}</h3><a class="btn pri" href="#/deals/${c.id}">${L('افتح الصفقة', 'Open the deal')}</a><a class="btn ghost" href="sales/?deal=${c.id}&mode=contract">${L('العقد', 'Contract')}</a></div>
    </div></div>`;
  if (innerWidth < 1000) $('#cGrid').style.gridTemplateColumns = '1fr';
  if (typeof clientExtrasUI === 'function') clientExtrasUI(el, j); // contacts, documents, renewal, merchant mark (pages-hrplus.js)
  let kind = 'call';
  $$('[data-k]', el).forEach(b => b.onclick = () => { kind = b.dataset.k; $$('[data-k]', el).forEach(x => x.className = 'btn sm ' + (x === b ? 'pri' : 'ghost')); });
  $('#addNote').onclick = async ev => { busy(ev.target, true); try { await api('clientNote', { id, kind, body: $('#nb').value, next_action: $('#na').value, next_action_at: $('#nat').value }); toast(L('اتسجل', 'Saved')); App.go(); } catch (e) { fail(e); busy(ev.target, false); } };
};

/* ---------- lead board: Trello style drag between stages ----------
   Pointer events, not HTML5 drag, so a mouse, a pen and a finger all work. On touch a long press picks the card up,
   so a normal swipe still scrolls the page and the board. The card itself becomes the grey slot where it will land,
   a tilted copy follows the pointer, and the other cards slide aside. Drops are optimistic and go back if the server refuses. */
const LEAD_OPEN = ['new', 'contacted', 'qualified'];
const LEAD_SHUT = ['negotiation', 'won']; // these follow the offer and the signed contract, never set by hand
const LOCK_SVG = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>';
// the server refuses to move a lead once its stage follows the deal (see a_leadStage)
const leadLocked = l => l.stage === 'won' || (l.stage === 'negotiation' && !!l.deal_id);
const leadInitials = p => nm(p).trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase();

function leadBoardDrag(board, j) {
  if (!board) return;
  let s = null, noClickUntil = 0;
  const byId = id => j.leads.find(x => String(x.id) === String(id));
  const cardsIn = col => [...$('.col-cards', col).children].filter(e => e.classList.contains('lead-card'));
  const sync = col => { if (!col) return; const n = cardsIn(col).length; $('.colh-n', col).textContent = n; col.classList.toggle('is-empty', !n); };
  const shutMsg = () => L('المرحلة دي ماشية مع العرض والعقد الموقع، مش بتتغير بالسحب.', 'This stage follows the offer and the signed contract, so it cannot be set by dragging.');
  const lockMsg = () => L('العميل ده ماشي مع الصفقة والعقد الموقع، فمش بيتسحب.', 'This lead follows its deal and signed contract, so it cannot be dragged.');

  // slide every card that changed place to its new spot (FLIP), except the grey slot itself
  const flip = fn => {
    const els = $$('.lead-card:not(.lead-ph)', board), was = new Map(els.map(e => [e, e.getBoundingClientRect()]));
    fn();
    els.forEach(e => {
      const a = was.get(e), b = e.getBoundingClientRect(), dx = a.left - b.left, dy = a.top - b.top;
      if (!dx && !dy) return;
      e.style.transition = 'none'; e.style.transform = `translate(${dx}px,${dy}px)`; void e.offsetWidth;
      e.style.transition = 'transform .2s cubic-bezier(.2,.7,.3,1)'; e.style.transform = '';
      setTimeout(() => { e.style.transition = ''; }, 220);
    });
  };
  const moveTo = (card, col, before) => { const from = card.closest('.col'); flip(() => $('.col-cards', col).insertBefore(card, before || null)); sync(from); sync(col); };
  const home = st => { const cc = $('.col-cards', st.from); return st.next && st.next.parentNode === cc ? st.next : null; };

  const listen = on => {
    const f = on ? addEventListener : removeEventListener;
    f('pointermove', move, true); f('pointerup', up, true); f('pointercancel', cancel, true); f('keydown', key, true); f('hashchange', abort);
  };
  const end = () => { if (!s) return; clearTimeout(s.timer); cancelAnimationFrame(s.raf); listen(false); board.classList.remove('dragging'); document.body.classList.remove('lead-dragging'); $$('.col.drop-ok, .col.drop-no', board).forEach(c => c.classList.remove('drop-ok', 'drop-no')); const st = s; s = null; return st; };

  board.addEventListener('dragstart', e => e.preventDefault());
  board.addEventListener('contextmenu', e => { if (s) e.preventDefault(); });
  board.addEventListener('touchmove', e => { if (s && s.on) e.preventDefault(); }, { passive: false }); // hold the page still while a card is up
  board.addEventListener('click', e => { if (Date.now() < noClickUntil) { e.preventDefault(); e.stopPropagation(); } }, true); // a drag is never a click
  board.addEventListener('pointerdown', e => {
    if (s || (e.pointerType === 'mouse' && e.button !== 0)) return;
    const c = e.target.closest('.lead-card'); if (!c || e.target.closest('a,button,input,select')) return;
    s = { c, pid: e.pointerId, touch: e.pointerType === 'touch', x0: e.clientX, y0: e.clientY, x: e.clientX, y: e.clientY, on: false };
    if (s.touch) { c.classList.add('pressing'); s.timer = setTimeout(() => { if (s && !s.on) begin(); }, 380); }
    listen(true);
  });

  function begin() {
    const l = byId(s.c.dataset.id); s.c.classList.remove('pressing');
    if (!l) return abort();
    if (leadLocked(l)) { s.blocked = true; toast(lockMsg(), true); return; }
    const r = s.c.getBoundingClientRect();
    Object.assign(s, { on: true, l, from: s.c.closest('.col'), next: s.c.nextElementSibling, dx: s.x0 - r.left, dy: s.y0 - r.top });
    const g = s.c.cloneNode(true); g.classList.add('lead-ghost'); g.classList.remove('pressing'); g.style.width = r.width + 'px'; g.style.translate = `${r.left}px ${r.top}px`;
    document.body.appendChild(g); s.g = g;
    s.c.style.height = r.height + 'px'; s.c.classList.add('lead-ph');
    board.classList.add('dragging'); document.body.classList.add('lead-dragging');
    requestAnimationFrame(() => g.classList.add('lift'));
    if (s.touch && navigator.vibrate) try { navigator.vibrate(12); } catch (_) {}
    follow(); s.raf = requestAnimationFrame(tick);
  }
  function follow() { if (s && s.g) s.g.style.translate = `${s.x - s.dx}px ${s.y - s.dy}px`; }

  // find the column under the pointer and open the slot where the card will land
  function place() {
    const hit = document.elementFromPoint(s.x, s.y), col = hit && hit.closest('.col[data-stage]');
    if (col && board.contains(col)) s.over = col;
    const over = s.over; if (!over) return;
    const to = over.dataset.stage, no = LEAD_SHUT.includes(to) && to !== s.l.stage;
    $$('.col', board).forEach(c => { c.classList.toggle('drop-ok', c === over && !no); c.classList.toggle('drop-no', c === over && no); });
    // a refused stage, or the card's own column (order there is by last update), keeps the slot at home
    if (no || over === s.from) { if (s.c.parentNode !== $('.col-cards', s.from) || s.c.nextElementSibling !== home(s)) moveTo(s.c, s.from, home(s)); return; }
    const cc = $('.col-cards', over), top = cc.getBoundingClientRect().top + cc.clientTop - cc.scrollTop;
    const before = cardsIn(over).find(e => e !== s.c && top + e.offsetTop + e.offsetHeight / 2 > s.y) || null;
    if (s.c.parentNode === cc && (s.c.nextElementSibling === before || (before === null && s.c === cc.lastElementChild))) return;
    if (before && before.previousElementSibling === s.c) return;
    moveTo(s.c, over, before);
  }

  // scroll the board, the column and the page when the card nears an edge
  function tick() {
    if (!s || !s.on) return;
    const br = board.getBoundingClientRect(), E = Math.min(70, br.width / 8), sp = d => Math.min(20, Math.ceil((E - Math.max(0, d)) / E * 20));
    const x0 = board.scrollLeft, w0 = scrollY; let y0 = 0, cc = null;
    if (s.x < br.left + E) board.scrollLeft -= sp(s.x - br.left);
    else if (s.x > br.right - E) board.scrollLeft += sp(br.right - s.x);
    if (s.over) { cc = $('.col-cards', s.over); y0 = cc.scrollTop; const r = cc.getBoundingClientRect();
      if (s.y < r.top + 40 && s.y > r.top - 60) cc.scrollTop -= sp(s.y - r.top + 30);
      else if (s.y > r.bottom - 40 && s.y < r.bottom + 60) cc.scrollTop += sp(r.bottom - s.y + 30); }
    if (s.y < 50) scrollBy(0, -sp(s.y)); else if (s.y > innerHeight - 50) scrollBy(0, sp(innerHeight - s.y));
    if (board.scrollLeft !== x0 || scrollY !== w0 || (cc && cc.scrollTop !== y0)) place();
    s.raf = requestAnimationFrame(tick);
  }

  function move(e) {
    if (!s || e.pointerId !== s.pid) return;
    s.x = e.clientX; s.y = e.clientY;
    if (!s.on) {
      const d = Math.hypot(s.x - s.x0, s.y - s.y0);
      if (s.touch) { if (d > 10) abort(); return; } // the finger is scrolling, not picking up
      if (d > 5 && !s.blocked) begin();
      if (!s || !s.on) return;
    }
    e.preventDefault(); follow(); place();
  }
  function up(e) {
    if (!s || e.pointerId !== s.pid) return;
    if (!s.on) { if (s.blocked) noClickUntil = Date.now() + 400; s.c.classList.remove('pressing'); end(); return; } // a plain tap or click opens the lead
    e.preventDefault(); noClickUntil = Date.now() + 400; drop(end());
  }
  function cancel(e) { if (!s || (e && e.pointerId !== s.pid)) return; s.c.classList.remove('pressing'); const st = end(); if (st.on) back(st); }
  function key(e) { if (e.key === 'Escape' && s) { e.preventDefault(); e.stopPropagation(); noClickUntil = Date.now() + 400; cancel(); } }
  function abort() { if (!s) return; s.c.classList.remove('pressing'); const st = end(); if (st.on) { st.g.remove(); unslot(st); moveTo(st.c, st.from, home(st)); } }

  const unslot = st => { st.c.classList.remove('lead-ph'); st.c.style.height = ''; };
  // fly the copy onto the slot, then show the real card there
  const settle = st => new Promise(res => {
    const r = st.c.getBoundingClientRect(); st.g.classList.remove('lift'); st.g.classList.add('land'); st.g.style.translate = `${r.left}px ${r.top}px`;
    setTimeout(() => { st.g.remove(); unslot(st); res(); }, 190);
  });
  // put the card back where it came from
  const back = async st => { moveTo(st.c, st.from, home(st)); await settle(st); };
  const revert = (st, oldStage) => { st.l.stage = oldStage; moveTo(st.c, st.from, home(st)); };
  // a yes or no question that also answers no when the box is closed by its cross, the backdrop or Escape
  const ask = (text, ok) => new Promise(res => {
    const { el: m, close } = modal({ title: L('تأكيد', 'Confirm'), body: `<p>${text}</p>`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-ok>${ok}</button>` });
    let yes = false; $('[data-ok]', m).onclick = () => { yes = true; close(); };
    const ob = new MutationObserver(() => { if (!m.isConnected) { ob.disconnect(); res(yes); } }); ob.observe(document.body, { childList: true });
  });
  const landed = st => { const i = j.leads.indexOf(st.l); if (i > 0) { j.leads.splice(i, 1); j.leads.unshift(st.l); } }; // newest first, as the server orders them

  async function drop(st) {
    const col = st.c.closest('.col'), to = col.dataset.stage, l = st.l, was = l.stage;
    const target = st.over ? st.over.dataset.stage : was;
    if (LEAD_SHUT.includes(target) && target !== was) { await back(st); return toast(shutMsg(), true); }
    if (to === was) return settle(st); // dropped back home: nothing to save
    await settle(st);
    if (LEAD_OPEN.includes(to)) {
      l.stage = to; landed(st);
      try { await api('leadStage', { id: l.id, stage: to }); } catch (e) { revert(st, was); fail(e); }
      return;
    }
    if (to === 'lost') {
      let saved = false;
      const { el: m, close } = modal({ title: L('العميل مش مهتم', 'Not interested'), body: `<label class="f">${L('ليه؟', 'Why?')}<textarea class="i" name="reason" placeholder="${L('مثلا: السعر، عنده شركة تانية، الحجم صغير', 'For example: price, has another courier, volume too small')}"></textarea></label>`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn bad" data-go>${t('save')}</button>` });
      const gone = new MutationObserver(() => { if (!m.isConnected) { gone.disconnect(); if (!saved) revert(st, was); } });
      gone.observe(document.body, { childList: true });
      setTimeout(() => { const ta = $('textarea', m); ta && ta.focus(); }, 30);
      $('[data-go]', m).onclick = async ev => {
        const f = formData(m); if (!f.reason.trim()) { toast(L('اكتب السبب', 'Write the reason'), true); return; }
        busy(ev.target, true);
        try { await api('leadStage', { id: l.id, stage: 'lost', ...f }); saved = true; l.stage = 'lost'; l.lost_reason = f.reason; landed(st); close(); }
        catch (e) { fail(e); busy(ev.target, false); }
      };
      return;
    }
    if (to === 'offer') {
      if (l.deal_id) {
        revert(st, was);
        if (await ask(L('العميل ده عنده كارت أسعار، والمرحلة بتمشي معاه: بتبقى "عرض أسعار" لما العرض يطلع من الكارت.', 'This lead already has a price card, and the stage follows it: it becomes Offer when the offer is made from the card.'), L('افتح الصفقة', 'Open the deal'))) location.hash = '#/deals/' + l.deal_id;
        return;
      }
      const yes = await ask(L('مرحلة عرض الأسعار بتبدأ من كارت الأسعار. تعمل كارت الأسعار دلوقتي؟', 'The Offer stage starts from the price card. Build the price card now?'), L('اعمل كارت الأسعار', 'Build the price card'));
      if (!yes) return revert(st, was);
      try { const r = await api('leadToDeal', { id: l.id }); location.href = 'sales/?deal=' + r.deal_id; } catch (e) { revert(st, was); fail(e); }
      return;
    }
    revert(st, was); toast(shutMsg(), true);
  }
}

App.pages.crm = async (el, arg) => {
  if (arg && /^\d+/.test(arg)) return leadView(el, parseInt(arg, 10));
  setTitle(t('m_crm'));
  const j = await get('leads');
  let view = localStorage.getItem('pos_crm_view') || 'board'; if (view === 'report' && !j.all) view = 'board';
  const open = j.leads.filter(l => !['won', 'lost'].includes(l.stage));
  const due = open.filter(l => l.next_action_at && l.next_action_at <= todayISO());
  const vol = open.reduce((a, l) => a + (l.monthly_volume || 0), 0);
  const exp = open.reduce((a, l) => a + (l.expected_revenue || 0), 0), noExp = open.filter(l => l.expected_revenue == null).length;
  el.innerHTML = `<div class="stats" style="margin-bottom:14px">
      <div class="stat"><div class="v num">${open.length}</div><div class="l">${L('عملاء محتملين مفتوحين', 'Open leads')}</div></div>
      <div class="stat"><div class="v num ${due.length ? 'txt-warn' : ''}">${due.length}</div><div class="l">${L('متابعات النهارده أو متأخرة', 'Follow ups due')}</div></div>
      <div class="stat"><div class="v num">${vol.toLocaleString('en')}</div><div class="l">${L('شحنات/شهر في الطريق', 'Shipments a month in the pipeline')}</div></div>
      <div class="stat"><div class="v num">${Math.round(exp).toLocaleString('en')}</div><div class="l">${L('إيراد متوقع في الشهر (جنيه)', 'Expected revenue a month (EGP)')}${noExp ? ` <span class="muted">· ${noExp} ${L('من غير أرقام', 'missing numbers')}</span>` : ''}</div></div>
      <div class="stat"><div class="v num">${j.leads.filter(l => l.stage === 'won').length}</div><div class="l">${L('اتقفلوا', 'Won')}</div></div></div>
    <div class="row sb" style="margin-bottom:10px;gap:8px;flex-wrap:wrap"><div class="tabs" style="margin:0"><button data-v="board" class="${view === 'board' ? 'on' : ''}">${L('المراحل', 'Board')}</button><button data-v="list" class="${view === 'list' ? 'on' : ''}">${L('قايمة', 'List')}</button><button data-v="follow" class="${view === 'follow' ? 'on' : ''}">${L('المتابعات', 'Follow ups')}${due.length ? ` <span class="badge">${due.length}</span>` : ''}</button>${j.all ? `<button data-v="report" class="${view === 'report' ? 'on' : ''}">${L('التقرير', 'Report')}</button>` : ''}</div>
      <div class="row" style="gap:8px">${j.all ? `<select class="i" id="own" style="width:180px"><option value="">${L('كل البياعين', 'All salespeople')}</option>${j.people.map(p => `<option value="${p.id}">${esc(nm(p))}</option>`).join('')}</select>` : ''}
      <input class="i" id="q" placeholder="${t('search')}" style="width:200px"><a class="btn ghost" href="join.html" target="_blank">${L('فورم الموقع', 'Website form')} ↗</a>${j.all ? `<button class="btn ghost" id="imp">${L('استيراد', 'Import')}</button>` : ''}<button class="btn pri" id="add">+ ${L('عميل محتمل', 'Lead')}</button></div></div>
    <div id="crmBody"></div>`;
  const filt = () => { const q = $('#q').value.trim().toLowerCase(), o = $('#own') ? $('#own').value : '';
    return j.leads.filter(l => (!o || String(l.owner_id) === o) && (!q || [l.number, l.company, l.contact_name, l.phone, l.city].join(' ').toLowerCase().includes(q))); };
  const card = l => `<div class="lead-card${leadLocked(l) ? ' locked' : ''}" data-id="${l.id}"><div class="lc-top"><b class="lc-name"><bdi>${esc(l.company)}</bdi></b>${l.source === 'website' ? `<span class="chip info sm">${L('الموقع', 'Web')}</span>` : ''}</div>
      ${l.contact_name || l.city ? `<div class="muted small">${esc(l.contact_name || '')}${l.city ? (l.contact_name ? ' · ' : '') + esc(l.city) : ''}</div>` : ''}
      ${l.monthly_volume ? `<div class="small lc-vol">${volTxt(l.monthly_volume)}${l.expected_revenue != null ? ' · ' + revTxt(l.expected_revenue) : ''}</div>` : ''}
      ${l.next_action || l.next_action_at || (j.all && l.owner) ? `<div class="lc-foot">${l.next_action || l.next_action_at ? `<span class="lc-next small">${esc(l.next_action || '')} ${dueTxt(l)}</span>` : '<span></span>'}${j.all && l.owner ? `<span class="lc-av" title="${esc(nm(l.owner))}">${esc(leadInitials(l.owner))}</span>` : ''}</div>` : ''}</div>`;
  const draw = async () => {
    const rows = filt(); let v = localStorage.getItem('pos_crm_view') || 'board'; if (v === 'report' && !j.all) v = 'board';
    if (v === 'follow') { $('#crmBody').innerHTML = followUpsHTML(rows, j.all); }
    else if (v === 'report') { $('#crmBody').innerHTML = '<div class="empty">…</div>'; $('#crmBody').innerHTML = await crmReportHTML(); return; }
    else if (v === 'board') {
      $('#crmBody').innerHTML = `<div class="board">${j.stages.map(s => { const c = rows.filter(l => l.stage === s), shut = LEAD_SHUT.includes(s);
        return `<div class="col${c.length ? '' : ' is-empty'}" data-stage="${s}" ${shut ? `data-no="${esc(L('بتتحرك مع العقد الموقع', 'Moves with the signed contract'))}"` : ''}><div class="colh"><span class="colh-name"><i class="dot ${LEAD_STAGE_CLS[s] || ''}"></i>${esc(t('ls_' + s))}</span>${shut ? `<span class="colh-lock" title="${esc(L('المرحلة دي ماشية مع العرض والعقد الموقع', 'This stage follows the offer and the signed contract'))}">${LOCK_SVG}</span>` : ''}<span class="colh-n num">${c.length}</span></div>${!shut && c.some(l => l.expected_revenue) ? `<div class="muted small colh-sum" style="padding:0 10px 6px">≈ ${revTxt(c.reduce((a, l) => a + (l.expected_revenue || 0), 0))}</div>` : ''}
          <div class="col-cards"><div class="empty-col">${shut ? L('بتتحرك لوحدها مع العقد', 'Moves on its own with the contract') : L('اسحب كارت هنا', 'Drop a card here')}</div>${c.map(card).join('')}</div></div>`; }).join('')}</div>`;
    } else {
      $('#crmBody').innerHTML = `<div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الرقم', 'Number')}</th><th>${L('الشركة', 'Company')}</th><th>${L('المرحلة', 'Stage')}</th><th>${L('الحجم', 'Volume')}</th><th>${L('المصدر', 'Source')}</th>${j.all ? `<th>${L('المسؤول', 'Owner')}</th>` : ''}<th>${L('الخطوة الجاية', 'Next step')}</th></tr></thead><tbody>
        ${rows.map(l => `<tr class="click" data-id="${l.id}"><td class="num">${esc(l.number)}</td><td><b><bdi>${esc(l.company)}</bdi></b><div class="muted small">${esc(l.contact_name || '')}</div></td><td>${leadChip(l.stage)}</td><td class="small">${volTxt(l.monthly_volume)}</td><td class="small">${srcLabel(l.source)}</td>${j.all ? `<td class="small">${esc(l.owner ? nm(l.owner) : '')}</td>` : ''}<td class="small">${esc(l.next_action || '')} ${dueTxt(l)}</td></tr>`).join('')
        || `<tr><td colspan="7" class="empty">${L('مفيش عملاء محتملين', 'No leads')}</td></tr>`}</tbody></table></div>`;
    }
    $$('[data-id]', $('#crmBody')).forEach(r => r.onclick = () => location.hash = '#/crm/' + r.dataset.id);
    // Trello style drag between stages (pointer events, so mouse and touch both work)
    if (v === 'board') leadBoardDrag($('.board', $('#crmBody')), j);
  };
  $$('[data-v]', el).forEach(b => b.onclick = () => { localStorage.setItem('pos_crm_view', b.dataset.v); $$('[data-v]', el).forEach(x => x.classList.toggle('on', x === b)); draw(); });
  $('#q').oninput = draw; $('#own') && ($('#own').onchange = draw); draw();
  $('#add').onclick = () => {
    const { el: m, close } = modal({ title: L('عميل محتمل جديد', 'New lead'), body: leadForm({}, j), foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = ev => saveNewLead(m, close, ev.target);
  };
  $('#imp') && ($('#imp').onclick = leadImportDialog);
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
          ${l.revenue_per_shipment != null ? `<div><span>${L('الإيراد على الشحنة', 'Revenue per shipment')}</span><b><span class="num">${money(l.revenue_per_shipment)}</span> ${t('egp')}</b></div>` : ''}
          ${l.expected_revenue != null ? `<div><span>${L('الإيراد المتوقع', 'Expected revenue')}</span><b>${revTxt(l.expected_revenue)}</b></div>` : ''}
        </div>
        ${l.message ? `<div class="soft-box" style="margin-top:12px"><div class="muted small">${L('رسالة العميل من الموقع', 'Message from the website form')}</div>${esc(l.message)}</div>` : ''}
        ${l.consent_at ? `<div class="muted small" style="margin-top:6px">✓ ${L('وافق إننا نتواصل معاه في', 'Agreed to be contacted on')} ${fmtDT(l.consent_at)}</div>` : ''}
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
      ${g.list.map(c => `<tr><td><a href="#/client/${c.id}"><b><bdi>${esc(c.client)}</bdi></b></a> ${healthChip(c.health)}<div class="muted small">${esc([c.contact_name, c.city, c.business_type].filter(Boolean).join(' · '))}</div></td><td class="num">${esc(c.contract_no || '')}${c.revision > 1 ? ' R' + c.revision : ''}</td>
        <td class="small">${esc(c.start || '')}</td><td class="small">${volTxt(c.monthly_volume)}</td><td class="small">${c.last_month ? `<span class="num">${esc(c.last_month.month)}</span> · <span class="num">${money(c.last_month.shipments)}</span> ${L('شحنة', 'shipments')} · <span class="num">${money(c.last_month.revenue)}</span> ${t('egp')}<div class="muted">${L('شهر شحن رقم', 'Shipping month')} <span class="num">${c.month_no}</span></div>` : `<span class="muted">${L('لسه مفيش أرقام', 'No numbers yet')}</span>`}</td>
        <td class="small">${j.can_assign ? `<select class="i sm" data-am="${c.id}"><option value="0">—</option>${(j.ams || []).map(p => `<option value="${p.id}" ${p.id === c.am_id ? 'selected' : ''}>${esc(nm(p))}</option>`).join('')}</select>` : esc(c.am ? nm(c.am) : '—')}</td>
        ${j.can_assign ? `<td><select class="i sm" data-assign="${c.id}">${j.people.map(p => `<option value="${p.id}" ${p.id === c.owner_id ? 'selected' : ''}>${esc(nm(p))}</option>`).join('')}</select></td>` : ''}</tr>`).join('')}</tbody></table></div></div>`).join('')
    || `<div class="card empty">${L('لسه مفيش عملاء متعاقدين. العميل بيظهر هنا لما عقده الموقع يتعتمد.', 'No clients under contract yet. A client appears here once its signed contract is verified.')}</div>`}`;
  $$('[data-assign]', el).forEach(s => s.onchange = async () => { if (!await confirmBox(L('العميل ده هيتحول لمحفظة البياع التاني.', 'This client moves to the other salesperson\'s portfolio.'))) return App.go(); try { await api('dealAssign', { id: s.dataset.assign, owner_id: s.value }); toast(L('اتحول', 'Handed over')); App.go(); } catch (e) { fail(e); } });
  $$('[data-am]', el).forEach(s => s.onchange = async () => { try { await api('dealAm', { id: s.dataset.am, am_id: s.value }); toast(L('اتحفظ', 'Saved')); } catch (e) { fail(e); App.go(); } });
};
