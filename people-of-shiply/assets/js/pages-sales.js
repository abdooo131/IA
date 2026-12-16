/* People of Shiply · offers and contracts: one deal = one offer and one contract from the same prices and terms.
   One flow for every client: Lead, Deal, Offer sent, Accepted, Contract, Signed, Active client. The deal page shows where
   the deal stands, who did each step and when, and the one next action. The builder opens inside the app
   (#/deals/ID/offer, #/deals/ID/contract, #/deals/standard; pages-builder.js). */
'use strict';

Object.assign(DICT, {
  st_accepted: ['العميل وافق', 'Accepted'], st_won: ['عميل شغال', 'Active client'], st_contract_waiting: ['مستنيين النسخة الموقعة', 'Waiting for the signed copy'], st_contract_uploaded: ['النسخة الموقعة محتاجة مراجعة', 'Signed copy to check'],
});
const DEAL_TABS_ = () => [['open', L('شغالة', 'In progress'), ['draft', 'offer_sent', 'accepted', 'pending_approval', 'contract_waiting', 'contract_uploaded']], ['won', L('عملاء شغالين', 'Active clients'), ['won']], ['lost', t('st_lost'), ['lost']], ['all', L('الكل', 'All'), null]];
const changeChips = ch => ch && ch.length
  ? ch.map(c => `<span class="chip warn">${t('ch_' + c)}</span>`).join(' ')
  : `<span class="chip good">${L('زي المعيار', 'Same as standard')}</span>`;

/* ---------- shared pieces: the flow, breadcrumbs (also used by the CRM pages and the builder) ---------- */
const FLOW_LABEL = () => ({ lead: L('عميل محتمل', 'Lead'), deal: L('صفقة', 'Deal'), offer: L('العرض اتبعت', 'Offer sent'), accepted: L('العميل وافق', 'Accepted'),
  contract: L('العقد اتصدر', 'Contract'), signed: L('اتوقع', 'Signed'), active: L('عميل شغال', 'Active client') });
/** The seven steps with what is done, who did it and when. compact: a vertical list for side cards. */
function flowHtml(flow, compact) {
  if (!flow) return '';
  const lb = FLOW_LABEL();
  return `<ol class="flow ${compact ? 'compact' : ''}">${flow.steps.map((s, i) => {
    let st = s.state; if (flow.lost && st !== 'done') st = 'todo';
    let who = '';
    if (s.state === 'done') who = s.key === 'lead' && s.note === 'no_lead' ? L('بدأت من العروض', 'Started from Offers') : [s.by || (s.key === 'lead' && s.source ? t('src_' + s.source) : ''), s.at ? fmtDate(s.at) : ''].filter(Boolean).join(' · ');
    else if (s.state === 'wait') who = L('مستني موافقة', 'Waiting for approval');
    else if (s.state === 'now') who = s.key === 'signed' ? L('مستنيين النسخة الموقعة', 'Waiting for the signed copy') : s.key === 'active' ? L('النسخة الموقعة بتتراجع', 'Signed copy being checked') : L('الخطوة الجاية', 'Next step');
    if (flow.lost && i === flow.steps.findIndex(x => x.state !== 'done')) { st = 'lost'; who = L('العميل مكملش', 'Marked as lost'); }
    const mark = st === 'done' ? '✓' : st === 'lost' ? '✕' : st === 'wait' ? '…' : i + 1;
    return `<li class="fs ${st}"><span class="dot">${mark}</span><div class="fl">${lb[s.key]}</div><div class="fw">${esc(who)}</div></li>`;
  }).join('')}</ol>`;
}
/** Leads › client › deal, as [label, link] pairs. */
function dealCrumbs(d) {
  const out = [d.lead ? [t('m_crm'), '#/crm'] : [t('m_offers'), '#/deals']];
  if (d.status === 'won') out.push([d.client, '#/client/' + d.id]); // an active client: its client page
  else if (d.lead) out.push([d.lead.company || d.client, '#/crm/' + d.lead.id]);
  out.push([d.number, '#/deals/' + d.id]);
  return out;
}
function crumbsHtml(list) {
  return `<nav class="crumbs" aria-label="${L('انت هنا', 'You are here')}">${list.map(([l, h], i) => (h ? `<a href="${h}"><bdi>${esc(l)}</bdi></a>` : `<b><bdi>${esc(l)}</bdi></b>`) + (i < list.length - 1 ? '<span class="sep">›</span>' : '')).join('')}</nav>`;
}

/* ---------- routes ---------- */
App.pages.deals = async (el, arg) => {
  const m = String(arg || '').match(/^(\d+|standard)(?:\/(offer|contract))?\/?$/);
  if (m && (m[1] === 'standard' || m[2])) return Builder.open(el, m[1] === 'standard' ? { standard: true, mode: m[2] || 'offer' } : { dealId: parseInt(m[1], 10), mode: m[2] });
  await Builder.idle(); // a change made in the builder a moment ago is saved before the deal is read again
  if (m) return dealView(el, parseInt(m[1], 10));
  return dealList(el);
};

/* ---------- the list ---------- */
async function dealList(el) {
  setTitle(t('m_offers'));
  const j = await get('deals'); const DEAL_TABS = DEAL_TABS_();
  const tab = (location.hash.match(/tab=(\w+)/) || [])[1] || 'open';
  const showOwner = j.deals.some(d => d.owner_id !== App.me.id);
  el.innerHTML = `<div class="row sb" style="margin-bottom:14px;flex-wrap:wrap;gap:10px"><div class="muted small" style="max-width:640px">${L('كل صفقة فيها الأسعار والشروط مرة واحدة: العرض والعقد بيطلعوا منها، فمستحيل يختلفوا. أي تغيير عن المعيار بيتعلم عليه ويروح لمدير المبيعات قبل ما العقد يتصدر.', 'Each deal holds its prices and terms once: the offer and the contract are both drawn from it, so they cannot disagree. Anything changed from the company standard is marked and goes to the sales manager before the contract is issued.')}</div>
      <div class="row" style="gap:8px"><a class="btn ghost" href="#/deals/standard">${j.can_standard ? L('عدل المعيار بتاع الشركة', 'Edit the company standard') : L('المعيار بتاع الشركة', 'Company standard')}</a>
      ${j.can_create ? `<button class="btn pri" id="newDeal">${L('صفقة جديدة', 'New deal')}</button>` : ''}</div></div>
    <div class="row sb" style="margin-bottom:10px;flex-wrap:wrap;gap:8px"><div class="tabs" style="margin:0">${DEAL_TABS.map(([k, l, st]) => `<button class="${tab === k ? 'on' : ''}" data-tab="${k}">${l} <span class="chip num">${j.deals.filter(d => !st || st.includes(d.status)).length}</span></button>`).join('')}</div>
      <input class="i" id="q" placeholder="${t('search')}" style="width:240px;max-width:100%"></div>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('العميل', 'Client')}</th>${showOwner ? `<th>${L('المسؤول', 'Owner')}</th>` : ''}<th>${L('فين وصلت', 'Where it is')}</th><th>${L('عن المعيار', 'Versus standard')}</th><th>${L('العقد', 'Contract')}</th><th>${L('آخر تعديل', 'Updated')}</th></tr></thead><tbody id="rows"></tbody></table></div>`;
  const draw = () => {
    const st = DEAL_TABS.find(x => x[0] === tab)[2], q = $('#q').value.trim().toLowerCase();
    const rows = j.deals.filter(d => (!st || st.includes(d.status)) && (!q || [d.number, d.client, d.contract_no, d.owner && nm(d.owner)].join(' ').toLowerCase().includes(q)));
    $('#rows').innerHTML = rows.map(d => `<tr class="click" data-href="#/deals/${d.id}"><td><a href="#/deals/${d.id}"><b><bdi>${esc(d.client)}</bdi></b></a><div class="muted small num">${esc(d.number)}</div></td>${showOwner ? `<td>${esc(d.owner ? nm(d.owner) : '')}</td>` : ''}
      <td>${chip(d.status)}</td><td>${changeChips(d.changes)}</td><td class="num">${esc(d.contract_no || '')}${d.revision > 1 ? ' R' + d.revision : ''}</td><td class="small">${fmtDate(d.updated_at)}</td></tr>`).join('')
      || `<tr><td colspan="6" class="empty">${j.deals.length ? L('مفيش نتائج', 'No results') : L('لسه مفيش صفقات. الصفقة بتبدأ من العميل المحتمل في صفحة العملاء، أو من "صفقة جديدة".', 'No deals yet. A deal starts from a lead on the Leads page, or with New deal.')}</td></tr>`;
  };
  $$('[data-tab]', el).forEach(b => b.onclick = () => location.hash = '#/deals/tab=' + b.dataset.tab);
  $('#q').oninput = draw; draw();
  $('#newDeal') && ($('#newDeal').onclick = () => {
    const { el: m, close } = modal({ title: L('صفقة جديدة', 'New deal'), body: `<div class="form"><label class="f">${L('اسم الشركة العميلة', 'Client company name')}<input class="i" name="client" autofocus></label>
      <p class="muted small">${L('الصفقة بتبدأ نسخة من المعيار بتاع الشركة: نفس الأسعار والشروط والبنود. عدل اللي محتاجه للعميل ده بس. لو العميل موجود في صفحة العملاء المحتملين، ابدأ من هناك علشان كل حاجة تفضل في ملف واحد.', 'The deal starts as a copy of the company standard: same prices, terms and clauses. Change only what this client needs. If the client is already a lead, start from the Leads page so everything stays in one file.')}</p></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('ابدأ', 'Start')}</button>` });
    $('[data-go]', m).onclick = async (ev) => { busy(ev.target, true); try { const r = await api('dealCreate', formData(m)); close(); location.hash = '#/deals/' + r.id + '/offer'; } catch (e) { fail(e); busy(ev.target, false); } };
  });
}

/* ---------- one deal: the flow, the next step, the signed scans ---------- */
async function dealView(el, id) {
  const j = await get('deal', { id }); const d = j.deal, f = d.flow;
  setTitle(d.client);
  const owner = d.owner_id === App.me.id, mgr = d.can_manage, mine = owner || mgr;
  const needsApproval = d.changes.length && (!mgr || (owner && App.me.role !== 'ceo'));
  const offerBtn = (cls) => `<a class="btn ${cls}" href="#/deals/${d.id}/offer">${L('افتح العرض', 'Open the offer')}</a>`;
  const contractBtn = (cls, label) => `<a class="btn ${cls}" href="#/deals/${d.id}/contract">${label || L('افتح العقد', 'Open the contract')}</a>`;
  // the next step: one clear action for where the deal stands
  let nx = { cls: '', title: '', text: '', acts: '', more: '' };
  const lostBtn = `<button class="btn ghost sm" data-st="lost">${L('العميل مكملش', 'Client did not go ahead')}</button>`;
  if (d.status === 'lost') nx = { cls: 'lost', title: L('العميل مكملش', 'Marked as lost'), text: L('الصفقة متقفلة. لو العميل رجع، افتحها تاني وكمل من مكان ما وقفت.', 'This deal is closed. If the client comes back, reopen it and carry on from where it stopped.'), acts: mine ? `<button class="btn pri" data-st="draft">${L('افتحها تاني', 'Reopen this deal')}</button>` : '' };
  else if (d.status === 'draft') nx = { title: L('جهز العرض وابعته للعميل', 'Prepare the offer and send it'), text: L('افتح العرض، اعرضه قدام العميل أو نزله PDF وابعته. لما يتبعت، علم عليه هنا.', 'Open the offer, present it to the client or export the PDF and send it. Once it is sent, mark it here.'), acts: offerBtn('pri') + (mine ? `<button class="btn ghost" data-st="offer_sent">${L('العرض اتبعت للعميل', 'Mark the offer as sent')}</button>` : ''), more: mine ? lostBtn : '' };
  else if (d.status === 'offer_sent') nx = { title: L('العميل وافق على العرض؟', 'Did the client accept the offer?'), text: L('لما العميل يوافق، علم عليه وبعدها اصدر العقد. لو محتاج تعديل في الأسعار، عدل العرض الأول.', 'When the client says yes, mark it and then issue the contract. If the prices need a change, change the offer first.'), acts: (mine ? `<button class="btn pri" data-st="accepted">${L('العميل وافق', 'The client accepted')}</button>` : '') + offerBtn('ghost'), more: mine ? lostBtn : '' };
  else if (d.status === 'accepted') nx = { title: needsApproval ? L('ابعت العقد لموافقة مدير المبيعات', 'Send the contract for approval') : L('اصدر العقد', 'Issue the contract'), text: needsApproval ? L('في حاجات اتغيرت عن المعيار، فمدير المبيعات لازم يوافق قبل ما العقد يتصدر.', 'Some parts differ from the company standard, so the sales manager approves before the contract is issued.') : L('العقد بياخد رقم ويتقفل، وبعدها تطبعه للتوقيع.', 'The contract gets its number and is locked; then you print it for signing.'),
    acts: mine ? `${needsApproval ? `<label class="f" style="width:100%">${L('ليه العميل ده محتاج التعديلات دي؟', 'Why does this client need these changes?')}<textarea class="i" id="why" placeholder="${L('مثلا: حجم 3000 شحنة في الشهر', 'For example: 3,000 shipments a month')}"></textarea></label>` : ''}<button class="btn pri" id="issue">${needsApproval ? L('ابعت لمدير المبيعات', 'Send to the sales manager') : L('اصدر العقد واقفله', 'Issue and lock the contract')}</button>${contractBtn('ghost', L('راجع العقد الأول', 'Check the contract first'))}` : contractBtn('ghost'), more: mine ? lostBtn : '' };
  else if (d.status === 'pending_approval') nx = { cls: 'wait', title: L('مستني موافقة مدير المبيعات', 'Waiting for the sales manager'), text: L('الطلب في صفحة الموافقات. أول ما يوافق، العقد بيتصدر لوحده وهيوصلك إشعار.', 'The request is in Approvals. Once approved, the contract is issued by itself and you are told.'), acts: contractBtn('ghost'), more: mine ? `<button class="btn ghost sm" id="reopen">${L('اسحبها وعدل', 'Take it back to change')}</button>` : '' };
  else if (d.status === 'contract_waiting') nx = { cls: 'wait', title: L('مستنيين النسخة الموقعة', 'Waiting for the signed copy'), text: L('اطبع العقد، العميل يوقع ويختم، وبعدها صوره أو اعمله سكان وارفعه هنا. ينفع PDF أو صورة لكل صفحة من الموبايل.', 'Print the contract for the client to sign and stamp, then scan or photograph it and upload it here. A PDF, or a phone photo of each page, is fine.')
    + (d.reject_reason ? `<div class="chip bad" style="white-space:normal;margin-top:8px">${L('النسخة اللي اترفعت اترجعت', 'The uploaded copy was sent back')}: ${esc(d.reject_reason)}</div>` : ''),
    acts: (mine ? `<button class="btn pri" id="upBtn">${L('ارفع النسخة الموقعة', 'Upload the signed copy')}</button>` : '') + contractBtn('ghost', L('اطبع العقد', 'Print the contract')), more: mine ? `<button class="btn ghost sm" id="reopen">${L('افتح العقد تاني للتعديل', 'Reopen the contract to change it')}</button>` : '' };
  else if (d.status === 'contract_uploaded') nx = { cls: 'wait', title: d.can_verify ? L('راجع النسخة الموقعة', 'Check the signed copy') : L('النسخة الموقعة بتتراجع', 'The signed copy is being checked'),
    text: d.can_verify ? L('قارن النسخة الموقعة بالعقد. لو مطابقة، العميل بيبقى عميل شغال وبيدخل المحفظة.', 'Compare the signed copy with the contract. If it matches, the merchant becomes an active client and joins the portfolio.') : L('مدير المبيعات بيقارنها بالعقد، وبعدها العميل بيبقى عميل شغال. لو عندك نسخة أوضح، ارفعها كنسخة جديدة.', 'The sales manager compares it with the contract, then the merchant becomes an active client. If you have a clearer copy, upload it as a new version.'),
    acts: (d.can_verify ? `<button class="btn good" id="ver">${L('مطابقة، خليه عميل شغال', 'Matches, make active client')}</button><button class="btn bad" id="rej">${L('رجعها', 'Send back')}</button>` : '') + (mine ? `<button class="btn ghost" id="upBtn">${L('ارفع نسخة أحدث', 'Upload a newer copy')}</button>` : ''), more: mine ? `<button class="btn ghost sm" id="reopen">${L('افتح العقد تاني للتعديل', 'Reopen the contract to change it')}</button>` : '' };
  else if (d.status === 'won') nx = { cls: 'done', title: L('عميل شغال', 'Active client'), text: L('العقد الموقع اتعتمد والعميل في المحفظة. المتابعة والشحنات في صفحة العميل.', 'The signed contract is verified and the merchant is in the portfolio. Follow ups and shipments are on the client page.'), acts: `<a class="btn pri" href="#/client/${d.id}">${L('افتح صفحة العميل', 'Open the client page')}</a>` };
  const issued = !!d.contract_no;
  el.innerHTML = `${crumbsHtml(dealCrumbs(d).map((c, i, a) => i === a.length - 1 ? [c[0], null] : c))}
    <div class="card" style="margin-bottom:14px"><div class="deal-head"><div style="min-width:0"><h2><bdi>${esc(d.client)}</bdi></h2>
      <div class="muted small" style="margin-top:4px"><span class="num">${esc(d.number)}</span> · ${esc(d.owner ? nm(d.owner) : '')}${issued ? ` · ${L('عقد', 'Contract')} <span class="num">${esc(d.contract_no)}${d.revision > 1 ? ' R' + d.revision : ''}</span>` : ''}</div></div>
      <div class="row" style="gap:8px;flex-wrap:wrap">${chip(d.status)}${offerBtn('ghost sm')}${contractBtn('ghost sm')}</div></div>
      <div style="margin-top:18px">${flowHtml(f)}</div></div>
    <div class="deal-grid">
      <div class="stack">
        <div class="card next ${nx.cls}"><h3>${nx.title}</h3><div class="muted" style="margin-top:6px">${nx.text}</div>${nx.acts ? `<div class="acts">${nx.acts}</div>` : ''}${nx.more ? `<div class="more">${nx.more}</div>` : ''}</div>
        ${scansCard(d)}
        ${d.history.length ? `<div class="card"><h3>${L('اللي حصل', 'History')}</h3>${d.history.map(h => `<div class="li"><div class="grow"><div class="t">${esc(dealAction(h.action))}</div><div class="s">${esc(h.actor || '')}</div></div><span class="muted small">${fmtDT(h.at)}</span></div>`).join('')}</div>` : ''}
      </div>
      <div class="stack">
        <div class="card"><h3>${L('عن المعيار بتاع الشركة', 'Versus the company standard')}</h3><div style="margin-top:8px">${changeChips(d.changes)}</div>
          ${d.change_list && d.change_list.length ? `<details class="small muted" style="margin-top:8px"><summary>${L('كل اللي اتغير', 'Everything that changed')} (<span class="num">${d.change_list.length}</span>)</summary><div dir="ltr" style="text-align:start">${d.change_list.map(x => esc(x)).join('<br>')}</div></details>` : ''}
          <div class="muted small" style="margin-top:8px">${d.changes.length ? L('الحاجات دي اتغيرت للعميل ده. جوه العرض والعقد كل بند متغير عليه علامة، وزرار يرجعه زي المعيار.', 'These parts were changed for this client. Inside the offer and the contract each changed item is marked, with a button to go back to the standard.') : L('الأسعار والشروط والبنود زي المعيار بالظبط، فالعقد يتصدر على طول.', 'Prices, terms and clauses match the standard exactly, so the contract can be issued straight away.')}</div></div>
        ${d.lead ? `<div class="card"><h3>${L('العميل المحتمل', 'Lead')}</h3><a href="#/crm/${d.lead.id}" style="display:block;margin-top:6px"><b><bdi>${esc(d.lead.company)}</bdi></b> <span class="num muted small">${esc(d.lead.number)}</span></a><div class="muted small">${L('التواصل والمتابعات في ملف العميل المحتمل.', 'Calls and follow ups are in the lead file.')}</div></div>` : ''}
      </div></div>`;
  const act = async (action, body, ok) => { try { const r = await api(action, { id: d.id, ...body }); toast(ok(r)); App.refreshBadges(); App.go(); } catch (e) { fail(e); } };
  $('#issue') && ($('#issue').onclick = () => act('dealIssue', { reason: $('#why') ? $('#why').value : '' }, r => r.approval ? L('اتبعت لمدير المبيعات', 'Sent to the sales manager') : L('العقد اتصدر. اطبعه للتوقيع.', 'Contract issued. Print it for signing.')));
  $$('[data-st]', el).forEach(b => b.onclick = async () => {
    if (b.dataset.st === 'lost' && !await confirmBox(L('الصفقة هتتقفل كـ "مكملش". تقدر تفتحها تاني بعدين.', 'The deal is closed as lost. You can reopen it later.'))) return;
    act('dealStatus', { status: b.dataset.st }, () => ({ offer_sent: L('اتعلم إن العرض اتبعت', 'Marked as sent'), accepted: L('حلو! الخطوة الجاية العقد', 'Great! Next comes the contract'), lost: L('اتقفلت', 'Closed'), draft: L('اتفتحت تاني', 'Reopened') })[b.dataset.st]);
  });
  $$('#upBtn', el).forEach(b => b.onclick = () => uploadSigned(d));
  $('#ver') && ($('#ver').onclick = async () => { if (await confirmBox(L('النسخة الموقعة مطابقة للعقد؟ العميل هيبقى عميل شغال ويدخل المحفظة.', 'Does the signed copy match the contract? The merchant becomes an active client and joins the portfolio.'), L('مطابقة', 'It matches'))) act('dealVerify', {}, () => L('اتعتمد. مبروك!', 'Verified. Congratulations!')); });
  $('#rej') && ($('#rej').onclick = () => { const { el: m, close } = modal({ title: L('رجع النسخة الموقعة', 'Send the signed copy back'), body: `<label class="f">${L('إيه اللي مش مظبوط؟', 'What is not right?')}<textarea class="i" name="reason"></textarea></label>`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn bad" data-go>${L('رجعها', 'Send back')}</button>` }); $('[data-go]', m).onclick = async () => { close(); await act('dealReject', formData(m), () => L('اترجعت لصاحب الصفقة', 'Sent back to the deal owner')); }; });
  $('#reopen') && ($('#reopen').onclick = async () => { if (await confirmBox(L('العقد هيتفتح للتعديل. لما تصدره تاني هياخد نفس الرقم بمراجعة جديدة. النسخ الموقعة القديمة بتفضل محفوظة.', 'The contract opens for changes. When issued again it keeps its number as a new revision. Signed copies already uploaded stay on file.'))) act('dealReopen', {}, () => L('اتفتحت للتعديل', 'Open for changes')); });
  bindScans(el, d);
}

/* ---------- signed scans: every version kept, shown in the browser ---------- */
const scanUrl = (d, s) => `api/?a=dealFile&id=${d.id}&scan=${s.id}`;
function scansCard(d) {
  const sc = d.scans || [];
  if (!sc.length) return d.contract_no ? `<div class="card"><h3>${L('النسخة الموقعة', 'Signed copy')}</h3><div class="muted small" style="margin-top:6px">${['contract_waiting'].includes(d.status) ? L('لسه متترفعتش. كل عقد لازم نسخته الموقعة تتحفظ هنا.', 'Not uploaded yet. Every contract keeps its signed copy here.') : L('مفيش نسخة موقعة لسه.', 'No signed copy yet.')}</div></div>` : '';
  const vers = [...new Set(sc.map(s => s.version))];
  const tile = s => `<button type="button" class="scan" data-scan="${s.id}" data-mime="${esc(s.mime)}" title="${esc(s.name || '')}"><div class="th">${s.mime.startsWith('image/') ? `<img src="${scanUrl(d, s)}" alt="" loading="lazy">` : '<span class="pdf">PDF</span>'}</div><div class="cap">${s.mime.startsWith('image/') ? L('صفحة', 'Page') + ' ' + s.page : `<span class="num">${s.pages}</span> ${L('صفحات', 'pages')}`}</div></button>`;
  const ver = (v, i) => { const fs = sc.filter(s => s.version === v), a = fs[0], pages = fs.reduce((n, s) => n + s.pages, 0);
    const headLine = `<div class="row"><b>${L('نسخة', 'Version')} <span class="num">${v}</span></b>${i === 0 ? `<span class="chip good">${L('الحالية', 'Current')}</span>` : ''}<span class="muted small">${a.contract_no ? `<span class="num">${esc(a.contract_no)}${a.revision > 1 ? ' R' + a.revision : ''}</span> · ` : ''}<span class="num">${pages}</span> ${L('صفحة', 'pages')} · ${esc(a.uploaded_by_name || '')} · ${fmtDT(a.uploaded_at)}</span></div>`;
    return `<div class="scan-ver">${headLine}<div class="scans">${fs.map(tile).join('')}</div></div>`; };
  return `<div class="card"><div class="row sb"><h3>${L('النسخة الموقعة', 'Signed copy')}</h3><span class="chip num">${vers.length} ${vers.length === 1 ? L('نسخة', 'version') : L('نسخ', 'versions')}</span></div>
    ${ver(vers[0], 0)}${vers.length > 1 ? `<details style="margin-top:10px"><summary class="small muted">${L('النسخ القديمة', 'Older versions')} (<span class="num">${vers.length - 1}</span>)</summary>${vers.slice(1).map((v, i) => ver(v, i + 1)).join('')}</details>` : ''}</div>`;
}
function bindScans(el, d) {
  $$('[data-scan]', el).forEach(b => b.onclick = () => {
    const s = (d.scans || []).find(x => String(x.id) === b.dataset.scan); if (!s) return;
    if (!s.mime.startsWith('image/')) { window.open(scanUrl(d, s), '_blank', 'noopener'); return; } // PDFs open in the browser's own viewer
    modal({ title: `${L('نسخة', 'Version')} ${s.version} · ${L('صفحة', 'Page')} ${s.page}`, wide: true, body: `<img class="scan-view" src="${scanUrl(d, s)}" alt=""><div class="row" style="margin-top:10px"><a class="btn ghost sm" href="${scanUrl(d, s)}" target="_blank" rel="noopener">${L('افتحها في تاب جديد', 'Open in a new tab')}</a></div>` });
  });
}
/** Upload the signed contract: a PDF or a photo per page, several files kept together as one version. */
function uploadSigned(d) {
  let files = [];
  const { el: m, close } = modal({ title: L('ارفع النسخة الموقعة', 'Upload the signed copy'), body: `<p class="muted small" style="margin-top:0">${L('PDF، أو صورة لكل صفحة من كاميرا الموبايل. كذا ملف مع بعض بيتحفظوا كنسخة واحدة. لحد 10 ميجا للملف.', 'A PDF, or a photo of each page from the phone camera. Several files are kept together as one version. Up to 10 MB a file.')}</p>
      <div class="row" style="gap:8px;flex-wrap:wrap"><label class="btn ghost" style="cursor:pointer">${L('اختار ملفات', 'Choose files')}<input type="file" id="upF" multiple accept="application/pdf,image/*" class="hidden"></label>
      <label class="btn ghost" style="cursor:pointer">${L('صور بالكاميرا', 'Take a photo')}<input type="file" id="upC" accept="image/*" capture="environment" class="hidden"></label></div>
      <div class="up-list" id="upList"></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go disabled>${L('ارفع', 'Upload')}</button>` });
  const draw = () => {
    $('#upList', m).innerHTML = files.map((f, i) => `<div class="scan"><div class="th">${f.type.startsWith('image/') ? `<img src="${f.url}" alt="">` : '<span class="pdf">PDF</span>'}</div><div class="cap">${i + 1} · ${esc(f.file.name)}</div><button type="button" class="x" data-rmf="${i}" aria-label="${L('شيل', 'Remove')}">✕</button></div>`).join('');
    $('[data-go]', m).disabled = !files.length;
    $$('[data-rmf]', m).forEach(b => b.onclick = () => { files.splice(+b.dataset.rmf, 1); draw(); });
  };
  const add = e => { [...e.target.files].forEach(f => files.push({ file: f, type: f.type || '', url: f.type.startsWith('image/') ? URL.createObjectURL(f) : '' })); e.target.value = ''; draw(); };
  $('#upF', m).onchange = add; $('#upC', m).onchange = add;
  $('[data-go]', m).onclick = async ev => {
    busy(ev.target, true);
    const fd = new FormData(); fd.append('id', d.id); files.forEach(f => fd.append('files[]', f.file));
    try { const r = await api('dealUpload', fd); close(); toast(L(`اترفعت (نسخة ${r.version}). مدير المبيعات هيراجعها.`, `Uploaded (version ${r.version}). The sales manager checks it next.`)); App.refreshBadges(); App.go(); } catch (e) { fail(e); busy(ev.target, false); }
  };
}

function dealAction(a) {
  return ({ deal_created: L('الصفقة اتعملت', 'Deal created'), deal_offer_sent: L('العرض اتبعت', 'Offer sent'), deal_accepted: L('العميل وافق على العرض', 'Client accepted the offer'), deal_lost: L('العميل مكملش', 'Marked as lost'), deal_draft: L('اتفتحت تاني', 'Reopened'),
    deal_approval_requested: L('اتبعتت لموافقة مدير المبيعات', 'Sent for approval'), deal_approval_rejected: L('التعديلات اترفضت', 'Changes rejected'), deal_approval_cancelled: L('طلب الموافقة اتلغى', 'Approval request cancelled'),
    deal_contract_issued: L('العقد اتصدر واتقفل', 'Contract issued and locked'), deal_signed_uploaded: L('النسخة الموقعة اترفعت', 'Signed copy uploaded'), deal_signed_rejected: L('النسخة الموقعة اترجعت', 'Signed copy sent back'),
    deal_won: L('اتعتمد، بقى عميل شغال', 'Verified, now an active client'), deal_reopened: L('اتفتحت للتعديل', 'Reopened for changes') })[a] || a;
}
