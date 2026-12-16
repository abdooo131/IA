/* People of Shiply · sales deals: one deal = one offer and one contract from the same prices and terms */
'use strict';

const DEAL_TABS_ = () => [['open', L('شغالة', 'In progress'), ['draft', 'offer_sent', 'pending_approval', 'contract_waiting', 'contract_uploaded']], ['won', t('st_won'), ['won']], ['lost', t('st_lost'), ['lost']], ['all', L('الكل', 'All'), null]];
const changeChips = ch => ch && ch.length
  ? ch.map(c => `<span class="chip warn">${t('ch_' + c)}</span>`).join(' ')
  : `<span class="chip good">${L('زي المعيار', 'Same as standard')}</span>`;

App.pages.deals = async (el, arg) => {
  if (arg && /^\d+/.test(arg)) return dealView(el, parseInt(arg, 10));
  setTitle(t('m_offers'));
  const j = await get('deals'); const DEAL_TABS = DEAL_TABS_();
  const tab = (location.hash.match(/tab=(\w+)/) || [])[1] || 'open';
  const showOwner = j.deals.some(d => d.owner_id !== App.me.id);
  el.innerHTML = `<div class="card" style="margin-bottom:16px;background:var(--soft)"><div class="row sb"><div style="max-width:720px"><b>${L('عرض واحد، عقد واحد، نفس الشروط', 'One deal, one set of terms')}</b>
      <div class="muted small">${L('كل صفقة فيها الأسعار والشروط مرة واحدة. العرض التقديمي والعقد بيطلعوا من نفس البيانات، فمستحيل يختلفوا. أي تعديل عن المعيار بيتعلم عليه، وتعديلات البياعين بتروح لمدير المبيعات قبل إصدار العقد.', 'Each deal holds its prices and terms once. The presentation and the contract are both drawn from it, so they cannot disagree. Anything changed from the company standard is marked, and a salesperson\'s changes go to the sales manager before the contract is issued.')}</div></div>
      <div class="row">${j.can_standard ? `<a class="btn ghost" href="sales/?standard=1">${L('المعيار بتاع الشركة', 'Company standard')}</a>` : `<a class="btn ghost" href="sales/?standard=1">${L('شوف المعيار', 'View the standard')}</a>`}
      ${j.can_create ? `<button class="btn pri" id="newDeal">${L('صفقة جديدة', 'New deal')}</button>` : ''}</div></div></div>
    <div class="row sb" style="margin-bottom:10px"><div class="tabs" style="margin:0">${DEAL_TABS.map(([k, l, st]) => `<button class="${tab === k ? 'on' : ''}" data-tab="${k}">${l} <span class="chip num">${j.deals.filter(d => !st || st.includes(d.status)).length}</span></button>`).join('')}</div>
      <input class="i" id="q" placeholder="${t('search')}" style="width:240px"></div>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الرقم', 'Number')}</th><th>${L('العميل', 'Client')}</th>${showOwner ? `<th>${L('المسؤول', 'Owner')}</th>` : ''}<th>${L('الحالة', 'Status')}</th><th>${L('عن المعيار', 'Versus standard')}</th><th>${L('العقد', 'Contract')}</th><th>${L('آخر تعديل', 'Updated')}</th></tr></thead><tbody id="rows"></tbody></table></div>`;
  const draw = () => {
    const st = DEAL_TABS.find(x => x[0] === tab)[2], q = $('#q').value.trim().toLowerCase();
    const rows = j.deals.filter(d => (!st || st.includes(d.status)) && (!q || [d.number, d.client, d.contract_no, d.owner && nm(d.owner)].join(' ').toLowerCase().includes(q)));
    $('#rows').innerHTML = rows.map(d => `<tr class="click" data-id="${d.id}"><td class="num">${esc(d.number)}</td><td><b><bdi>${esc(d.client)}</bdi></b></td>${showOwner ? `<td>${esc(d.owner ? nm(d.owner) : '')}</td>` : ''}
      <td>${chip(d.status)}</td><td>${changeChips(d.changes)}</td><td class="num">${esc(d.contract_no || '')}${d.revision > 1 ? ' R' + d.revision : ''}</td><td class="small">${fmtDate(d.updated_at)}</td></tr>`).join('')
      || `<tr><td colspan="7" class="empty">${j.deals.length ? L('مفيش نتائج', 'No results') : L('لسه مفيش صفقات. ابدأ بصفقة جديدة.', 'No deals yet. Start with a new deal.')}</td></tr>`;
    $$('tr[data-id]', el).forEach(r => r.onclick = () => location.hash = '#/deals/' + r.dataset.id);
  };
  $$('[data-tab]', el).forEach(b => b.onclick = () => location.hash = '#/deals/tab=' + b.dataset.tab);
  $('#q').oninput = draw; draw();
  $('#newDeal') && ($('#newDeal').onclick = () => {
    const { el: m, close } = modal({ title: L('صفقة جديدة', 'New deal'), body: `<div class="form"><label class="f">${L('اسم الشركة العميلة', 'Client company name')}<input class="i" name="client" autofocus></label>
      <p class="muted small">${L('الصفقة بتبدأ نسخة من المعيار بتاع الشركة: نفس الأسعار والشروط والبنود. عدل اللي محتاجه للعميل ده بس.', 'The deal starts as a copy of the company standard: same prices, terms and clauses. Change only what this client needs.')}</p></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('ابدأ', 'Start')}</button>` });
    $('[data-go]', m).onclick = async (ev) => { busy(ev.target, true); try { const r = await api('dealCreate', formData(m)); close(); location.href = 'sales/?deal=' + r.id; } catch (e) { fail(e); busy(ev.target, false); } };
  });
};

async function dealView(el, id) {
  const j = await get('deal', { id }); const d = j.deal;
  setTitle(d.client);
  const owner = d.owner_id === App.me.id, mgr = d.can_manage, mine = owner || mgr;
  const steps = [
    ['edit', L('العرض والعقد', 'Offer and contract'), ['draft', 'offer_sent', 'lost'].includes(d.status) ? 'now' : 'done'],
    ['approve', L('موافقة مدير المبيعات', 'Sales manager approval'), d.status === 'pending_approval' ? 'now' : (d.changes.length && d.contract_no ? 'done' : '')],
    ['issued', L('العقد اتصدر واتقفل', 'Contract issued and locked'), d.contract_no && !['draft', 'offer_sent', 'pending_approval', 'lost'].includes(d.status) ? 'done' : ''],
    ['signed', L('النسخة الموقعة اترفعت', 'Signed copy uploaded'), ['contract_uploaded', 'won'].includes(d.status) ? 'done' : d.status === 'contract_waiting' ? 'now' : ''],
    ['won', L('اتراجعت والعميل اتقفل', 'Verified, client won'), d.status === 'won' ? 'done' : d.status === 'contract_uploaded' ? 'now' : ''],
  ];
  const needsApproval = d.changes.length && !mgr;
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/deals">← ${t('back')}</a><div class="sp" style="flex:1"></div>${chip(d.status)}</div>
    <div class="grid" style="grid-template-columns:minmax(0,1fr) 340px;align-items:start" id="dealGrid">
    <div class="stack">
      <div class="card"><div class="row sb"><div><h2><bdi>${esc(d.client)}</bdi></h2><div class="muted"><span class="num">${esc(d.number)}</span> · ${esc(d.owner ? nm(d.owner) : '')} · ${L('اتعمل', 'created')} ${fmtDate(d.created_at)}${d.lead_id ? ` · <a href="#/crm/${d.lead_id}">${L('ملف العميل المحتمل', 'Lead file')}</a>` : ''}</div></div>
        <div class="row"><a class="btn pri" href="sales/?deal=${d.id}&mode=offer">${L('العرض التقديمي', 'Presentation')}</a><a class="btn ghost" href="sales/?deal=${d.id}&mode=contract">${L('العقد', 'Contract')}</a></div></div>
        <div style="margin-top:14px"><b>${L('عن المعيار بتاع الشركة', 'Versus the company standard')}:</b> ${changeChips(d.changes)}</div>
        ${d.change_list && d.change_list.length ? `<details class="small muted" style="margin-top:6px"><summary>${L('كل اللي اتغير', 'Everything that changed')} (<span class="num">${d.change_list.length}</span>)</summary><div dir="ltr" style="text-align:start">${d.change_list.map(x => esc(x)).join('<br>')}</div></details>` : ''}
        <div class="muted small" style="margin-top:6px">${d.changes.length ? L('الحاجات دي اتعدلت للعميل ده. علامة "اتغير" بتظهر جوه المحرر على كل بند متعدل.', 'These parts were changed for this client. Inside the editor each changed item is marked, with a button to go back to the standard.') : L('الأسعار والشروط والبنود زي المعيار بالظبط، فالعقد يقدر يتصدر على طول.', 'Prices, terms and clauses match the standard exactly, so the contract can be issued straight away.')}</div>
      </div>
      ${d.history.length ? `<div class="card"><h3>${L('اللي حصل', 'History')}</h3>${d.history.map(h => `<div class="li"><div class="grow"><div class="t">${esc(dealAction(h.action))}</div><div class="s">${esc(h.actor || '')}</div></div><span class="muted small">${fmtDT(h.at)}</span></div>`).join('')}</div>` : ''}
    </div>
    <div class="stack">
      <div class="card"><h3>${L('العقد', 'Contract')}${d.contract_no ? ` <span class="chip num">${esc(d.contract_no)}${d.revision > 1 ? ' R' + d.revision : ''}</span>` : ''}</h3>
        <div class="tl" style="margin-top:10px">${steps.filter(s => s[0] !== 'approve' || d.changes.length).map(s => `<div class="st ${s[2]}"><b>${s[1]}</b></div>`).join('')}</div>
        ${d.reject_reason && d.status === 'contract_waiting' ? `<div class="chip bad" style="white-space:normal;margin-top:8px">${L('النسخة اللي اترفعت اترفضت', 'The uploaded copy was rejected')}: ${esc(d.reject_reason)}</div>` : ''}
      </div>
      <div class="card stack">
        ${mine && ['draft', 'offer_sent'].includes(d.status) ? `${needsApproval ? `<label class="f">${L('ليه العميل ده محتاج التعديلات دي؟', 'Why does this client need these changes?')}<textarea class="i" id="why" placeholder="${L('مثلا: حجم 3000 شحنة في الشهر', 'For example: 3,000 shipments a month')}"></textarea></label>` : ''}
          <button class="btn pri" id="issue">${needsApproval ? L('ابعت لمدير المبيعات للموافقة', 'Send to the sales manager for approval') : L('اصدر العقد واقفله', 'Issue and lock the contract')}</button>
          ${d.status === 'draft' ? `<button class="btn ghost" data-st="offer_sent">${L('العرض اتبعت للعميل', 'Mark offer as sent')}</button>` : ''}
          <button class="btn ghost" data-st="lost">${L('العميل مكملش', 'Mark as lost')}</button>` : ''}
        ${mine && d.status === 'lost' ? `<button class="btn ghost" data-st="draft">${L('رجعها شغالة', 'Reopen this deal')}</button>` : ''}
        ${d.status === 'pending_approval' ? `<div class="muted small">${L('مستنية موافقة مدير المبيعات في صفحة الموافقات.', 'Waiting for the sales manager in Approvals.')}</div>` : ''}
        ${mine && d.status === 'contract_waiting' ? `<a class="btn pri" href="sales/?deal=${d.id}&mode=contract">🖨 ${L('افتح العقد واطبعه', 'Open the contract to print')}</a>
          <label class="btn yel" style="cursor:pointer">⬆ ${L('ارفع النسخة الموقعة', 'Upload the signed copy')}<input type="file" id="up" accept="application/pdf,image/*" class="hidden"></label><div class="muted small">${L('PDF أو صورة، لحد 10 ميجا', 'PDF or image, up to 10 MB')}</div>` : ''}
        ${d.has_file ? `<a class="btn ghost" href="api/?a=dealFile&id=${d.id}" target="_blank">📄 ${L('افتح النسخة الموقعة', 'Open the signed copy')}</a>` : ''}
        ${mgr && d.status === 'contract_uploaded' ? `<div class="row"><button class="btn good" id="ver" style="flex:1">${L('مطابقة، اعتمد', 'Matches, verify')}</button><button class="btn bad" id="rej">${t('reject')}</button></div>` : ''}
        ${mine && ['contract_waiting', 'contract_uploaded', 'pending_approval'].includes(d.status) ? `<button class="btn ghost" id="reopen">${L('افتحها تاني للتعديل', 'Reopen to change')}</button>` : ''}
      </div>
    </div></div>`;
  if (innerWidth < 1000) $('#dealGrid').style.gridTemplateColumns = '1fr';
  const act = async (action, body, ok) => { try { const r = await api(action, { id: d.id, ...body }); toast(ok(r)); App.refreshBadges(); App.go(); } catch (e) { fail(e); } };
  $('#issue') && ($('#issue').onclick = () => act('dealIssue', { reason: $('#why') ? $('#why').value : '' }, r => r.approval ? L('اتبعت لمدير المبيعات', 'Sent to the sales manager') : L('العقد اتصدر', 'Contract issued')));
  $$('[data-st]', el).forEach(b => b.onclick = () => act('dealStatus', { status: b.dataset.st }, () => L('اتحفظ', 'Saved')));
  $('#up') && ($('#up').onchange = async (e) => { const f = e.target.files[0]; if (!f) return; const fd = new FormData(); fd.append('id', d.id); fd.append('file', f); try { await api('dealUpload', fd); toast(L('اترفعت، مستنية المراجعة', 'Uploaded, waiting for verification')); App.go(); } catch (er) { fail(er); } });
  $('#ver') && ($('#ver').onclick = () => act('dealVerify', {}, () => L('اتعتمد. مبروك!', 'Verified. Congratulations!')));
  $('#rej') && ($('#rej').onclick = () => { const { el: m, close } = modal({ title: L('رفض النسخة الموقعة', 'Reject the signed copy'), body: `<label class="f">${L('السبب', 'Reason')}<textarea class="i" name="reason"></textarea></label>`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn bad" data-go>${t('reject')}</button>` }); $('[data-go]', m).onclick = async () => { close(); await act('dealReject', formData(m), () => L('اترفضت', 'Rejected')); }; });
  $('#reopen') && ($('#reopen').onclick = async () => { if (await confirmBox(L('العقد هيتفتح للتعديل. لما تصدره تاني هياخد نفس الرقم بمراجعة جديدة، وأي نسخة موقعة اترفعت هتتلغي.', 'The contract opens for changes. When issued again it keeps its number as a new revision, and any uploaded signed copy is set aside.'))) act('dealReopen', {}, () => L('اتفتحت للتعديل', 'Open for changes')); });
}
function dealAction(a) {
  return ({ deal_created: L('الصفقة اتعملت', 'Deal created'), deal_offer_sent: L('العرض اتبعت', 'Offer sent'), deal_lost: L('العميل مكملش', 'Marked as lost'), deal_draft: L('اتفتحت تاني', 'Reopened'),
    deal_approval_requested: L('اتبعتت لموافقة مدير المبيعات', 'Sent for approval'), deal_approval_rejected: L('التعديلات اترفضت', 'Changes rejected'), deal_approval_cancelled: L('طلب الموافقة اتلغى', 'Approval request cancelled'),
    deal_contract_issued: L('العقد اتصدر واتقفل', 'Contract issued and locked'), deal_signed_uploaded: L('النسخة الموقعة اترفعت', 'Signed copy uploaded'), deal_signed_rejected: L('النسخة الموقعة اترفضت', 'Signed copy rejected'),
    deal_won: L('اتعتمد، العميل اتقفل', 'Verified, client won'), deal_reopened: L('اتفتحت للتعديل', 'Reopened for changes') })[a] || a;
}
