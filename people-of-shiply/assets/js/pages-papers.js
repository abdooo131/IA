/* People of Shiply · My papers: every employee uploads a scan of each personal paper and types its details by hand.
   HR (today the CEO) checks each scan, confirms each hard copy handed in at the office, numbers it,
   and prints a cover sheet with the company seal and the checklist for the paper file. */
(function () {
  const css = `
  .pp-row{display:flex;gap:12px;align-items:flex-start;padding:12px 0;border-bottom:1px solid var(--line,#e6e8ef)}
  .pp-row:last-child{border-bottom:0}
  .pp-row .grow{flex:1;min-width:0}
  .pp-chips{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
  .pp-acts{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end}
  .pp-f{font-size:12.5px;color:var(--muted,#667085);margin-top:4px}
  .pp-bar{height:8px;border-radius:8px;background:#eef0f5;overflow:hidden}.pp-bar i{display:block;height:100%;background:var(--brand,#1b3a8c)}
  .pp-hist{opacity:.75}
  .pt-row{display:flex;gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid var(--line,#e6e8ef)}
  .pt-row.off{opacity:.6}.pt-row .grow{flex:1;min-width:0}.pt-n{width:26px;text-align:center;color:var(--muted,#667085)}
  .pt-picks{display:flex;flex-wrap:wrap;gap:6px 14px;margin-top:4px}
  @media (max-width:640px){.pt-row{flex-wrap:wrap}}
  @media (max-width:640px){.pp-row{flex-direction:column}.pp-acts{justify-content:flex-start}}
  #printArea .cover{width:210mm;min-height:297mm;padding:16mm 16mm 14mm;box-sizing:border-box;background:#fff;color:#111;font-family:inherit;margin:0 auto;box-shadow:0 2px 18px rgba(0,0,0,.12)}
  #printArea .cv-head{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid #1b3a8c;padding-bottom:10px}
  #printArea .cv-head img{height:42px}
  #printArea .cv-title{font-size:22px;font-weight:800;margin:14px 0 2px}
  #printArea .cv-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px 24px;margin:12px 0 16px;font-size:13px}
  #printArea .cv-grid b{display:inline-block;min-width:120px;color:#555;font-weight:600}
  #printArea table{width:100%;border-collapse:collapse;font-size:12.5px}
  #printArea th,#printArea td{border:1px solid #999;padding:7px 8px;text-align:start;vertical-align:top}
  #printArea th{background:#eef2fb}
  #printArea .box{width:14px;height:14px;border:1.5px solid #333;display:inline-block;text-align:center;line-height:13px;font-size:12px}
  #printArea .cv-foot{display:flex;justify-content:space-between;align-items:flex-end;margin-top:26px;gap:20px}
  #printArea .seal{width:42mm;height:42mm;border:2px dashed #1b3a8c;border-radius:50%;display:flex;align-items:center;justify-content:center;text-align:center;color:#1b3a8c;font-size:12px;font-weight:700}
  #printArea .sign{flex:1;font-size:12.5px}#printArea .sign div{border-bottom:1px solid #333;height:28px;margin:6px 0 14px}
  @media print{#printArea .cover{box-shadow:none;margin:0}.no-print{display:none!important}}`;
  const st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
})();

const paperName = p => L(p.label_ar, p.label);
const histChip = () => `<span class="chip">${L('مش مطلوبة دلوقتي (أرشيف)', 'No longer required (history)')}</span>`;
const PAPER_FIELD = { number: ['الرقم', 'Number'], issue_date: ['تاريخ الإصدار', 'Issue date'], expiry_date: ['تاريخ الانتهاء', 'Expiry date'] };
const paperFieldLabel = (k, key) => key === 'national_id' && k === 'number' ? L('الرقم القومي (14 رقم)', 'National ID number (14 digits)') : L(...PAPER_FIELD[k]);
function scanChip(p) {
  return { missing: `<span class="chip">${L('لسه مترفعش', 'Not uploaded')}</span>`, uploaded: `<span class="chip warn">${L('مستني المراجعة', 'Waiting for a check')}</span>`,
    accepted: `<span class="chip ok">${L('الصورة اتراجعت', 'Scan checked')}</span>`, rejected: `<span class="chip bad">${L('محتاج يترفع تاني', 'Upload again')}</span>` }[p.scan] || '';
}
function hardChip(p) {
  return p.received_at ? `<span class="chip ok">${L('الأصل اتستلم', 'Hard copy received')} · <span class="num">${esc(p.paper_no)}</span></span>`
    : `<span class="chip">${L('الأصل لسه متسلمش', 'Hard copy not handed in')}</span>`;
}
function fieldsTxt(p) {
  const f = Object.entries(p.fields || {}).map(([k, v]) => `${paperFieldLabel(k, p.key)}: <b class="num" dir="ltr">${esc(v)}</b>`).join(' · ');
  const exp = p.expired ? ` <span class="chip bad sm">${L('منتهي', 'Expired')}</span>` : p.expires_soon ? ` <span class="chip warn sm">${L('هينتهي قريب', 'Expires soon')}</span>` : '';
  return f || exp ? `<div class="pp-f">${f}${exp}</div>` : '';
}

/** Upload one paper: pick the file and type the details by hand (no reading from the photo). */
function paperUploadDialog(emp, p, done) {
  const { el, close } = modal({ title: paperName(p), body: `<div class="form">
      <p class="muted small" style="margin-top:0">${L('صوّر الورقة كويس (الوشين لو ليها وشين في ملف واحد أو PDF)، واكتب البيانات بإيدك زي ما هي مكتوبة في الورقة. وبعدين سلّم الأصل في المكتب.', 'Take a clear photo or scan (both sides in one file or a PDF if it has two), and type the details by hand exactly as written on the paper. Then hand in the hard copy at the office.')}</p>
      <label class="f">${L('الملف (صورة أو PDF، لحد 10 ميجا)', 'File (photo or PDF, up to 10 MB)')}<input class="i" type="file" name="file" accept="image/*,application/pdf"></label>
      ${p.needs.map(k => `<label class="f">${paperFieldLabel(k, p.key)}<input class="i num" dir="ltr" name="${k}" ${k.endsWith('_date') ? 'type="date"' : (p.key === 'national_id' ? 'inputmode="numeric" maxlength="14"' : '')} value="${esc((p.fields || {})[k] || '')}"></label>`).join('')}
    </div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('ارفع', 'Upload')}</button>` });
  $('[data-go]', el).onclick = async ev => {
    const file = $('[name=file]', el).files[0]; if (!file) return toast(L('اختار الملف الأول', 'Choose the file first'), true);
    const fields = {}; p.needs.forEach(k => fields[k] = $(`[name=${k}]`, el).value.trim());
    const fd = new FormData(); fd.append('pkey', p.key); fd.append('employee_id', emp.id); fd.append('fields', JSON.stringify(fields)); fd.append('file', file);
    busy(ev.target, true);
    try { await api('paperUpload', fd); close(); toast(L('اترفعت. شكرا! متنساش تسلم الأصل في المكتب', 'Uploaded, thank you! Remember to hand in the hard copy at the office')); done(); }
    catch (er) { busy(ev.target, false); fail(er); }
  };
}

function papersHead(j, hr) {
  const s = j.summary, pct = s.total ? Math.round(100 * (s.scanned + s.received) / (2 * s.total)) : 0;
  return `<div class="card" style="margin-bottom:14px"><div class="row sb" style="flex-wrap:wrap;gap:10px">
      <div><h3 style="margin:0">${hr ? esc(nm(j.employee)) + ' · <span class="num">' + esc(j.employee.code) + '</span>' : L('ورقك في الشركة', 'Your papers with us')}</h3>
      <div class="muted small">${L('رقم الملف', 'File number')} <b class="num">${esc(j.employee.file_no)}</b> · ${L('صور اتراجعت', 'Scans checked')} <b class="num">${s.scanned}/${s.total}</b> · ${L('أصول اتسلمت', 'Hard copies received')} <b class="num">${s.received}/${s.total}</b>${s.waiting ? ` · <span class="txt-warn">${s.waiting} ${L('مستنية مراجعة', 'waiting for a check')}</span>` : ''}${s.expired ? ` · <span class="txt-bad">${s.expired} ${L('منتهية', 'expired')}</span>` : ''}</div></div>
      ${hr ? `<div class="row" style="gap:8px"><a class="btn ghost" href="#/papers/all">← ${L('كل الموظفين', 'Everyone')}</a><a class="btn pri" href="#/papers/cover/${j.employee.id}">${L('اطبع الغلاف', 'Print the cover')}</a></div>` : ''}</div>
    <div class="pp-bar" style="margin-top:10px"><i style="width:${pct}%"></i></div></div>`;
}

App.pages.papers = async (el, arg) => {
  setTitle(arg ? L('ورق الموظفين', "Everyone's papers") : t('m_papers'));
  if (arg === 'all') return papersBoard(el);
  if (arg === 'types') return paperTypesPage(el);
  if (arg && arg.startsWith('emp/')) return papersOne(el, +arg.slice(4));
  if (arg && arg.startsWith('cover/')) return papersCover(el, +arg.slice(6));
  const j = await get('papers');
  const hrBtn = (App.me.perms || []).includes('docs.verify') ? `<div style="margin-bottom:12px"><a class="btn ghost" href="#/papers/all">${L('ورق كل الموظفين', "Everyone's papers")} →</a></div>` : '';
  el.innerHTML = hrBtn + papersHead(j, false) + `<div class="card">
      <p class="muted small" style="margin-top:0">${L('لكل ورقة: ارفع صورة واضحة واكتب بياناتها بإيدك، وسلّم الأصل للموارد البشرية في المكتب. هتشوف هنا لما يتراجع ويتسلم.', 'For each paper: upload a clear photo, type its details by hand, and hand the hard copy to HR at the office. You will see here when it is checked and received.')}</p>
      ${j.papers.map(p => `<div class="pp-row${p.history ? ' pp-hist' : ''}"><div class="grow"><b>${esc(paperName(p))}</b>${fieldsTxt(p)}
        ${p.scan === 'rejected' && p.reject_reason ? `<div class="pp-f txt-bad">${L('السبب', 'Reason')}: ${esc(p.reject_reason)}</div>` : ''}
        <div class="pp-chips">${p.history ? histChip() : scanChip(p) + hardChip(p)}</div></div>
        <div class="pp-acts">${p.has_file ? `<a class="btn small ghost" target="_blank" href="api/?a=paperFile&id=${p.id}">${L('شوف', 'View')}</a>` : ''}
        ${p.history ? '' : `<button class="btn small ${p.scan === 'missing' || p.scan === 'rejected' ? 'pri' : 'ghost'}" data-up="${p.key}">${p.has_file ? L('ارفع تاني', 'Replace') : L('ارفع', 'Upload')}</button>`}</div></div>`).join('')}</div>`;
  $$('[data-up]', el).forEach(b => b.onclick = () => paperUploadDialog(j.employee, j.papers.find(p => p.key === b.dataset.up), () => App.pages.papers(el)));
};

async function papersBoard(el) {
  const j = await get('papersBoard');
  el.innerHTML = `<div class="card"><div class="row sb" style="flex-wrap:wrap;gap:8px"><h3 style="margin:0">${L('ورق الموظفين', "Everyone's papers")}</h3><div class="row" style="gap:8px"><a class="btn ghost" href="#/papers/types" id="ppTypes">${L('الورق المطلوب', 'Required papers')}</a><a class="btn ghost" href="#/papers">${L('ورقي أنا', 'My papers')}</a></div></div>
    <p class="muted small">${L('دوس على أي حد علشان تراجع الصور، تأكد استلام الأصل وتديله رقم، وتطبع الغلاف.', 'Open a person to check scans, confirm each hard copy (it gets its number) and print the cover.')}</p>
    <input class="i" id="pq" placeholder="${t('search')}" style="max-width:260px;margin-bottom:10px">
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الكود', 'Code')}</th><th>${L('الاسم', 'Name')}</th><th>${L('مستني مراجعة', 'To check')}</th><th>${L('صور اتراجعت', 'Scans checked')}</th><th>${L('أصول اتسلمت', 'Hard copies')}</th><th>${L('منتهية', 'Expired')}</th></tr></thead>
    <tbody>${j.people.map(p => `<tr class="click" data-id="${p.id}" data-q="${esc((p.code + ' ' + p.name + ' ' + (p.name_ar || '')).toLowerCase())}"><td class="num">${esc(p.code)}</td><td><b>${esc(nm(p))}</b><div class="muted small">${esc(p.title || '')}</div></td>
      <td class="num ${p.waiting ? 'txt-warn' : ''}">${p.waiting}</td><td class="num">${p.scanned}/${p.total}</td><td class="num ${p.received < p.total ? 'txt-warn' : ''}">${p.received}/${p.total}</td><td class="num ${p.expired ? 'txt-bad' : ''}">${p.expired}</td></tr>`).join('')}</tbody></table></div></div>`;
  $$('tr[data-id]', el).forEach(r => r.onclick = () => location.hash = '#/papers/emp/' + r.dataset.id);
  $('#pq').oninput = e => { const q = e.target.value.trim().toLowerCase(); $$('tr[data-q]', el).forEach(r => r.hidden = q && !r.dataset.q.includes(q)); };
}

async function papersOne(el, id) {
  const j = await get('papers', { employee_id: id });
  const can = j.can_handle;
  el.innerHTML = papersHead(j, true) + `<div class="card">
    ${!can ? `<p class="muted small">${L('ده ملفك أنت: حد تاني من الموارد البشرية أو الرئيس التنفيذي هو اللي يراجعه.', 'This is your own file: someone else (HR or the CEO) checks it.')}</p>` : ''}
    ${j.papers.map(p => `<div class="pp-row${p.history ? ' pp-hist' : ''}"><div class="grow"><b>${esc(paperName(p))}</b>${fieldsTxt(p)}
      ${p.scan === 'rejected' && p.reject_reason ? `<div class="pp-f txt-bad">${L('السبب', 'Reason')}: ${esc(p.reject_reason)}</div>` : ''}
      ${p.received_at ? `<div class="pp-f">${L('اتسلم', 'Received')} ${fmtDate(p.received_at)} · ${esc(p.received_by || '')}</div>` : ''}
      <div class="pp-chips">${p.history ? histChip() : ''}${scanChip(p)}${hardChip(p)}</div></div>
      <div class="pp-acts">${p.has_file ? `<a class="btn small ghost" target="_blank" href="api/?a=paperFile&id=${p.id}">${L('شوف الصورة', 'View scan')}</a>` : ''}
      ${p.history ? '' : `${can && p.scan === 'uploaded' ? `<button class="btn small pri" data-ok="${p.id}">${L('البيانات مطابقة', 'Details match')}</button><button class="btn small ghost" data-no="${p.id}">${L('ترجع', 'Send back')}</button>` : ''}
      ${can && !p.received_at ? `<button class="btn small ${p.scan === 'uploaded' ? 'ghost' : 'pri'}" data-rc="${p.key}">${L('استلمت الأصل', 'Hard copy received')}</button>` : ''}
      ${can && p.received_at ? `<button class="btn small ghost" data-un="${p.key}">${L('تراجع', 'Undo')}</button>` : ''}
      ${can ? `<button class="btn small ghost" data-up="${p.key}">${L('ارفع بالنيابة عنه', 'Upload for them')}</button>` : ''}`}</div></div>`).join('')}</div>`;
  const again = () => papersOne(el, id);
  $$('[data-ok]', el).forEach(b => b.onclick = async () => { try { await api('paperCheck', { id: +b.dataset.ok, ok: 1 }); toast(L('اتراجعت', 'Checked')); again(); } catch (er) { fail(er); } });
  $$('[data-no]', el).forEach(b => b.onclick = () => {
    const { el: m, close } = modal({ title: L('ترجع الورقة', 'Send the paper back'), body: `<label class="f">${L('إيه اللي محتاج يتصلح؟ (الموظف هيشوفه)', 'What needs fixing? (the employee sees this)')}<textarea class="i" name="reason" rows="3"></textarea></label>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('ابعت', 'Send')}</button>` });
    $('[data-go]', m).onclick = async () => { try { await api('paperCheck', { id: +b.dataset.no, ok: 0, reason: $('[name=reason]', m).value }); close(); again(); } catch (er) { fail(er); } };
  });
  $$('[data-rc]', el).forEach(b => b.onclick = async () => { try { const r = await api('paperReceive', { employee_id: id, pkey: b.dataset.rc }); toast(L('اتسلم برقم', 'Received as number') + ' ' + r.paper_no); again(); } catch (er) { fail(er); } });
  $$('[data-un]', el).forEach(b => b.onclick = async () => { if (!await confirmBox(L('تلغي تأكيد الاستلام؟ الرقم هيفضل محجوز للورقة دي.', 'Undo the receipt? The number stays reserved for this paper.'))) return; try { await api('paperReceive', { employee_id: id, pkey: b.dataset.un, undo: 1 }); again(); } catch (er) { fail(er); } });
  $$('[data-up]', el).forEach(b => b.onclick = () => paperUploadDialog(j.employee, j.papers.find(p => p.key === b.dataset.up), again));
}

/** The cover sheet for the paper file: company logo, the person's details, the numbered checklist, the seal and signatures. Printed on A4. */
async function papersCover(el, id) {
  const j = await get('papers', { employee_id: id }), e = j.employee;
  const ar = App.lang !== 'en';
  el.innerHTML = `<div class="row no-print" style="gap:8px;margin-bottom:12px"><a class="btn ghost" href="#/papers/emp/${id}">← ${L('رجوع', 'Back')}</a><button class="btn pri" id="pr">${L('اطبع', 'Print')}</button>
      <span class="muted small">${L('اطبعه وحطه أول ورقة في ملف الموظف، واختمه بختم الشركة.', "Print it, put it as the first page of the person's file, and stamp it with the company seal.")}</span></div>
    <div id="printArea"><div class="cover" dir="${ar ? 'rtl' : 'ltr'}">
      <div class="cv-head"><img src="assets/brand/logo.png" alt="Shiply"><div style="text-align:end;font-size:12px">${L('ملف موظف', 'Employee file')}<br><b class="num" style="font-size:16px">${esc(e.file_no)}</b></div></div>
      <div class="cv-title">${esc(nm(e))}</div>
      <div class="cv-grid">
        <div><b>${L('كود الموظف', 'Employee code')}</b> <span class="num">${esc(e.code)}</span></div>
        <div><b>${L('الوظيفة', 'Job title')}</b> ${esc(e.title || '')}</div>
        <div><b>${L('القسم', 'Department')}</b> ${esc(ar ? (e.dept_ar || e.dept || '') : (e.dept || ''))}</div>
        <div><b>${L('تاريخ التعيين', 'Hire date')}</b> <span class="num">${esc(e.hire_date || '')}</span></div>
        <div><b>${L('الرقم القومي', 'National ID')}</b> <span class="num" dir="ltr">${esc(e.national_id || '..............................')}</span></div>
        <div><b>${L('تاريخ الطباعة', 'Printed on')}</b> <span class="num">${todayISO()}</span></div>
      </div>
      <table><thead><tr><th style="width:34px">#</th><th>${L('الورقة', 'Paper')}</th><th>${L('رقم الورقة', 'Paper number')}</th><th>${L('تاريخ الاستلام', 'Received on')}</th><th>${L('البيانات', 'Details')}</th><th style="width:44px">${L('تم', 'Done')}</th></tr></thead>
      <tbody>${j.papers.filter(p => !p.history).map((p, i) => `<tr><td class="num">${i + 1}</td><td>${esc(paperName(p))}</td><td class="num">${esc(p.paper_no || '')}</td><td class="num">${p.received_at ? esc(p.received_at.slice(0, 10)) : ''}</td>
        <td class="num" style="font-size:11.5px">${Object.entries(p.fields || {}).map(([k, v]) => esc(paperFieldLabel(k, p.key)) + ': ' + esc(v)).join('<br>')}</td><td style="text-align:center"><span class="box">${p.received_at ? '✓' : ''}</span></td></tr>`).join('')}</tbody></table>
      <div class="cv-foot">
        <div class="sign">${L('استلمه (الموارد البشرية)', 'Received by (HR)')}<div></div>${L('توقيع الموظف', 'Employee signature')}<div></div></div>
        <div class="seal">${L('ختم الشركة', 'Company seal')}</div>
      </div>
    </div></div>`;
  $('#pr').onclick = () => window.print();
}

/* ---------- Required papers: the CEO and HR edit the list of papers every employee hands in ---------- */
const PAPER_WHO = { everyone: ['كل الموظفين', 'Everyone'], men: ['الرجالة بس', 'Men only'], women: ['الستات بس', 'Women only'], field: ['الشغل الميداني بس', 'Field staff only'] };
async function paperTypesPage(el) {
  setTitle(L('الورق المطلوب', 'Required papers'));
  const j = await get('paperTypes');
  let types = j.types.map(t => ({ ...t })), dirty = false;
  const deptName = id => { const d = j.departments.find(x => +x.id === +id); return d ? L(d.name_ar || d.name, d.name) : '#' + id; };
  const whoTxt = p => [L(...PAPER_WHO[p.who] || PAPER_WHO.everyone), p.depts.length ? L('أقسام: ', 'Departments: ') + p.depts.map(deptName).join(', ') : '', p.roles.length ? L('أدوار: ', 'Roles: ') + p.roles.map(r => t('role_' + r)).join(', ') : ''].filter(Boolean).join(' · ');
  const draw = () => {
    el.innerHTML = `<div class="card"><div class="row sb" style="flex-wrap:wrap;gap:8px"><h3 style="margin:0">${L('الورق المطلوب من كل موظف', 'Papers required from each employee')}</h3>
        <div class="row" style="gap:8px"><a class="btn ghost" href="#/papers/all">← ${L('ورق الموظفين', "Everyone's papers")}</a><button class="btn ghost" id="ptAdd">+ ${L('ورقة جديدة', 'Add a paper')}</button><button class="btn pri" id="ptSave" ${dirty ? '' : 'disabled'}>${t('save')}</button></div></div>
      <p class="muted small">${L('الترتيب هنا هو ترتيب الورق عند الموظف وفي الغلاف. الورقة اللي حد رفعها مينفعش تتمسح، تقدر توقفها بس: ورقها القديم بيفضل ظاهر كأرشيف ومبقتش مطلوبة.', 'The order here is the order each person sees and the order on the cover sheet. A paper someone already uploaded cannot be removed, only turned off: its old uploads stay visible as history and it is no longer required.')}</p>
      ${dirty ? `<div class="note info" style="margin:8px 0">${L('في تغييرات لسه متحفظتش', 'You have changes that are not saved yet')}</div>` : ''}
      <div id="ptList">${types.map((p, i) => `<div class="pt-row${p.active ? '' : ' off'}" data-i="${i}"><div class="pt-n num">${i + 1}</div>
        <div class="grow"><b>${esc(paperName(p))}</b> <span class="muted small">${esc(L(p.label, p.label_ar))}</span>
          <div class="pp-f">${p.fields.length ? p.fields.map(k => esc(L(...PAPER_FIELD[k]))).join(', ') : L('من غير بيانات', 'No details to type')} · ${esc(whoTxt(p))}${p.uploads ? ` · <span class="num">${p.uploads}</span> ${L('مرفوعة', 'on file')}` : ''}</div>
          ${p.active ? '' : `<div class="pp-chips"><span class="chip">${L('متوقفة: مش مطلوبة', 'Turned off: not required')}</span></div>`}</div>
        <div class="pp-acts"><button class="btn small ghost" data-mv="-1" ${i ? '' : 'disabled'} aria-label="${L('لفوق', 'Move up')}">↑</button><button class="btn small ghost" data-mv="1" ${i < types.length - 1 ? '' : 'disabled'} aria-label="${L('لتحت', 'Move down')}">↓</button>
          <button class="btn small ghost" data-ed>${L('تعديل', 'Edit')}</button><button class="btn small ghost" data-onoff>${p.active ? L('وقفها', 'Turn off') : L('شغلها', 'Turn on')}</button>
          ${p.uploads ? '' : `<button class="btn small ghost" data-rm>${L('امسح', 'Remove')}</button>`}</div></div>`).join('') || `<div class="empty muted">${L('مفيش ورق مطلوب', 'No papers are required')}</div>`}</div></div>`;
    const idx = b => +b.closest('[data-i]').dataset.i, change = () => { dirty = true; draw(); };
    $$('[data-mv]', el).forEach(b => b.onclick = () => { const i = idx(b), k = i + +b.dataset.mv; [types[i], types[k]] = [types[k], types[i]]; change(); });
    $$('[data-onoff]', el).forEach(b => b.onclick = () => { const p = types[idx(b)]; p.active = !p.active; change(); });
    $$('[data-rm]', el).forEach(b => b.onclick = async () => { const i = idx(b); if (!await confirmBox(L('تمسح الورقة دي من القايمة؟', 'Remove this paper from the list?'))) return; types.splice(i, 1); change(); });
    $$('[data-ed]', el).forEach(b => b.onclick = () => paperTypeDialog(j, types[idx(b)], p => { types[idx(b)] = p; change(); }));
    $('#ptAdd').onclick = () => paperTypeDialog(j, null, p => { types.push(p); change(); });
    $('#ptSave').onclick = async ev => {
      busy(ev.target, true);
      try {
        const r = await api('paperTypesSave', { types: types.map(({ key, label, label_ar, fields, who, depts, roles, active }) => ({ key, label, label_ar, fields, who, depts, roles, active })) });
        j.types = r.types; types = r.types.map(x => ({ ...x })); dirty = false; toast(L('اتحفظت', 'Saved')); draw();
      } catch (er) { busy(ev.target, false); fail(er); }
    };
  };
  draw();
}
/** Add or edit one paper: its names, the details people type, and who it is for. */
function paperTypeDialog(j, p, done) {
  const x = p ? { ...p } : { key: '', label: '', label_ar: '', fields: [], who: 'everyone', depts: [], roles: [], active: true, uploads: 0 };
  const { el, close } = modal({ title: p ? L('تعديل ورقة', 'Edit a paper') : L('ورقة جديدة', 'Add a paper'), wide: true, body: `<div class="form two">
      <label class="f">${L('الاسم بالإنجليزي', 'Name in English')}<input class="i" name="label" maxlength="150" value="${esc(x.label)}"></label>
      <label class="f">${L('الاسم بالعربي', 'Name in Arabic')}<input class="i" name="label_ar" dir="rtl" maxlength="150" value="${esc(x.label_ar)}"></label>
      <div class="f full">${L('البيانات اللي الموظف يكتبها', 'Details the person types')}<div class="pt-picks">${Object.keys(PAPER_FIELD).map(k => `<label class="check"><input type="checkbox" data-fld="${k}" ${x.fields.includes(k) ? 'checked' : ''}> ${esc(L(...PAPER_FIELD[k]))}</label>`).join('')}</div></div>
      <label class="f full">${L('مطلوبة من مين', 'Required from')}<select class="i" name="who">${Object.entries(PAPER_WHO).map(([k, v]) => `<option value="${k}" ${x.who === k ? 'selected' : ''}>${esc(L(...v))}</option>`).join('')}</select></label>
      <div class="f full">${L('أقسام معينة بس (سيبها فاضية لكل الأقسام)', 'Only these departments (leave empty for all)')}<div class="pt-picks">${j.departments.map(d => `<label class="check"><input type="checkbox" data-dept="${d.id}" ${x.depts.includes(+d.id) ? 'checked' : ''}> ${esc(L(d.name_ar || d.name, d.name))}</label>`).join('') || `<span class="muted small">${L('مفيش أقسام', 'No departments')}</span>`}</div></div>
      <div class="f full">${L('أدوار معينة بس (سيبها فاضية لكل الأدوار)', 'Only these roles (leave empty for all)')}<div class="pt-picks">${j.roles.map(r => `<label class="check"><input type="checkbox" data-role="${r}" ${x.roles.includes(r) ? 'checked' : ''}> ${esc(t('role_' + r))}</label>`).join('')}</div></div>
      <label class="check full"><input type="checkbox" name="active" ${x.active ? 'checked' : ''}> ${L('مطلوبة دلوقتي', 'Required now')}</label>
      <p class="muted small full" style="margin:0">${L('كل اختيار بيضيق القايمة: لو اخترت قسم ودور، الورقة مطلوبة من اللي في القسم ده وليه الدور ده بس. التغيير بيتطبق بعد ما تدوس حفظ.', 'Each choice narrows the list: with a department and a role picked, the paper is required only from people in that department who have that role. Changes apply once you press Save.')}</p>
    </div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('تمام', 'Done')}</button>` });
  $('[data-go]', el).onclick = () => {
    const label = $('[name=label]', el).value.trim(), label_ar = $('[name=label_ar]', el).value.trim();
    if (!label || !label_ar) return toast(L('اكتب الاسم بالعربي والإنجليزي', 'Type the name in Arabic and English'), true);
    x.label = label; x.label_ar = label_ar; x.who = $('[name=who]', el).value; x.active = $('[name=active]', el).checked;
    x.fields = $$('[data-fld]', el).filter(c => c.checked).map(c => c.dataset.fld);
    x.depts = $$('[data-dept]', el).filter(c => c.checked).map(c => +c.dataset.dept);
    x.roles = $$('[data-role]', el).filter(c => c.checked).map(c => c.dataset.role);
    close(); done(x);
  };
}
/* Settings links to the Required papers screen for the CEO and HR */
{
  const settings = App.pages.settings;
  if (settings) App.pages.settings = async (el, arg) => {
    await settings(el, arg);
    if (App.me.role !== 'ceo' && !(App.me.perms || []).includes('docs.verify')) return;
    const c = document.createElement('div'); c.className = 'card'; c.style.marginTop = '16px'; c.id = 'ptSettingsCard';
    c.innerHTML = `<h3>${L('الورق المطلوب', 'Required papers')}</h3><p class="muted small">${L('الورق اللي كل موظف لازم يسلمه: الأسماء، البيانات، ومطلوبة من مين.', 'The papers each employee hands in: names, details to type, and who each one is for.')}</p><a class="btn ghost" href="#/papers/types">${L('عدل القايمة', 'Edit the list')}</a>`;
    el.appendChild(c);
  };
}
