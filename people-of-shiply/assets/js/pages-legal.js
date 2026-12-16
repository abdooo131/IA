/* People of Shiply · contracts and the lawyer (api/modules/legal.php):
   the contracts register, one contract's page, signed scans like a file cabinet, the contract template library,
   quick employee contracts (only the salary, KPIs and overtime are typed), the lawyer's home, My contracts in My file,
   and adding or removing the lawyer on the Roles page. */
(function () {
  const css = `
  .lg-top{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:12px}
  .lg-top h2{margin:0;font-size:22px}
  .lg-stats{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}
  .lg-stat{background:#fff;border-radius:10px;padding:8px 12px;box-shadow:0 1px 1px rgba(14,26,61,.12),0 0 1px rgba(14,26,61,.2);cursor:pointer;border:2px solid transparent;font:inherit;text-align:start}
  .lg-stat b{display:block;font-size:20px}.lg-stat.on{border-color:var(--blue)}
  .lg-bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}.lg-bar .i{flex:1 1 150px;min-width:0;max-width:260px}.lg-bar .i.q{max-width:none;flex:2 1 200px}
  .lg-row{display:flex;gap:12px;align-items:flex-start;padding:12px 0;border-bottom:1px solid var(--line)}.lg-row:last-child{border-bottom:0}
  .lg-row .grow{flex:1;min-width:0}.lg-row a.t{font-weight:700;color:var(--ink);overflow-wrap:anywhere}
  .lg-s{font-size:12.5px;color:var(--muted);margin-top:3px;overflow-wrap:anywhere}
  .lg-chips{display:flex;gap:5px;flex-wrap:wrap;justify-content:flex-end}
  .lg-two{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:14px;align-items:start}
  .lg-kv{display:grid;grid-template-columns:max-content minmax(0,1fr);gap:6px 14px;margin:0}.lg-kv dt{color:var(--muted);font-size:13px}.lg-kv dd{margin:0;overflow-wrap:anywhere}
  .lg-files{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px}
  .lg-file{border:1px solid var(--line);border-radius:10px;padding:10px;background:#fff;min-width:0}
  .lg-file b{display:block;font-size:13px;overflow-wrap:anywhere}.lg-file .s{font-size:12px;color:var(--muted)}
  .lg-file .acts{display:flex;gap:6px;margin-top:8px;flex-wrap:wrap}
  .lg-prev{width:100%;height:70vh;border:1px solid var(--line);border-radius:8px;background:#f6f7fb}
  .lg-prev-img{max-width:100%;max-height:70vh;display:block;margin:0 auto;border-radius:8px}
  .lg-doc{border:1px solid var(--line);border-radius:10px;padding:18px;background:#fff;max-height:560px;overflow:auto;overflow-wrap:anywhere;line-height:1.7}
  .lg-doc table{width:100%;border-collapse:collapse;margin:8px 0}.lg-doc th,.lg-doc td{border:1px solid #c9cdd8;padding:5px 8px;text-align:start;vertical-align:top}
  .lg-doc .lawyer-note{color:#8a5a00;background:#fff7e0;border-radius:6px;padding:2px 6px;font-size:12.5px}.lg-doc .blank{color:#98A2B3}
  .lg-doc hr.lang-split{margin:18px 0;border:0;border-top:2px dashed var(--line)}
  .lg-folders{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
  .lg-folders button{border:1px solid var(--line);background:#fff;border-radius:99px;padding:6px 12px;cursor:pointer;font:inherit;font-weight:600}
  .lg-folders button.on{background:var(--blue);border-color:var(--blue);color:#fff}
  .lg-kpi{width:100%;border-collapse:collapse}.lg-kpi td,.lg-kpi th{padding:4px;border-bottom:1px solid var(--line);text-align:start}.lg-kpi .i{min-width:0;width:100%}
  .lg-tl .ev{padding:6px 0;border-bottom:1px solid var(--line);font-size:13px}.lg-tl .ev .s{color:var(--muted);font-size:12px}
  .lg-cmt{padding:8px 0;border-bottom:1px solid var(--line)}.lg-cmt .s{color:var(--muted);font-size:12px}.lg-cmt p{margin:4px 0 0;white-space:pre-wrap;overflow-wrap:anywhere}
  .lg-mk .form.two{grid-template-columns:repeat(auto-fit,minmax(140px,1fr))}
  .lg-mk-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px;align-items:start}
  .lg-pick{display:flex;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid var(--line)}
  @media (max-width:900px){.lg-two,.lg-mk-grid{grid-template-columns:1fr}}
  @media (max-width:640px){.lg-row{flex-direction:column}.lg-chips{justify-content:flex-start}.lg-bar .i{max-width:none}.lg-prev{height:60vh}}`;
  const st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
  Object.assign(DICT, {
    m_contracts: ['نهاية العقود والتجديد', 'Contract end dates'], m_register: ['العقود', 'Contracts'], m_cfiles: ['ملفات العقود', 'Contract files'],
    m_ctemplates: ['قوالب العقود', 'Contract templates'], role_legal: ['المحامي', 'Lawyer'], m_legalhome: ['الرئيسية', 'Home'],
  });
  Object.assign(ERR, {
    no_file: ['اختار ملف أو صورة الأول', 'Choose a file or photo first'], bad_file_type: ['الملف لازم يكون PDF أو صورة', 'The file must be a PDF or a photo'],
    file_too_big: ['الملف أكبر من 10 ميجا', 'The file is bigger than 10 MB'], too_many_files: ['لحد 20 صفحة في المرة', 'Up to 20 pages at a time'],
    not_approved: ['القالب ده لسه متوافقش عليه من الرئيس التنفيذي', 'This template is not approved by the CEO yet'], in_library: ['القالب ده بقى في مكتبة قوالب العقود. عدله من هناك', 'This template now lives in the contract template library. Edit it there'],
    missing_party: ['اكتب اسم الطرف التاني', 'Type the other party'], bad_range: ['تاريخ النهاية قبل البداية', 'The end date is before the start'],
    no_template: ['مفيش قالب معتمد مناسب', 'No approved template fits'], wrong_status: ['الحالة اتغيرت. حدث الصفحة', 'The status changed. Refresh the page'],
    ceo_only: ['ده قرار الرئيس التنفيذي بس', 'Only the CEO can do this'], not_self: ['مينفعش على نفسك', 'Not on yourself'], missing_reason: ['اكتب السبب', 'Write the reason'],
    code_taken: ['الكود ده مستخدم', 'That code is taken'], bad_code: ['الكود حروف وأرقام بس', 'The code is letters and numbers only'],
  });
})();

/* ---------- shared bits ---------- */
const LG_KIND = { employee: ['موظف', 'Employee'], deal: ['عميل', 'Client'], outside: ['خارجي', 'Outside'] };
const LG_TYPE = { open_ended: ['غير محدد المدة', 'Open ended'], fixed_term: ['محدد المدة', 'Fixed term'], part_time: ['دوام جزئي', 'Part time'], courier: ['مندوب توصيل', 'Courier'],
  intern: ['تدريب', 'Intern'], probation: ['تحت الاختبار', 'Probation'], freelance: ['خدمات مستقل', 'Freelance'], nda: ['عدم إفصاح', 'NDA'], client_service: ['خدمات عميل', 'Client service'],
  supplier: ['مورد', 'Supplier'], renewal: ['تجديد', 'Renewal'], amendment: ['ملحق تعديل', 'Amendment'], offer: ['خطاب عرض عمل', 'Offer letter'], lease: ['إيجار', 'Office lease'], partner: ['شريك', 'Partner'],
  government: ['حكومي أو ترخيص', 'Government or licence'], insurance: ['تأمين', 'Insurance'], other: ['تاني', 'Other'] };
const LG_STATUS = { draft: ['مسودة', 'Draft', ''], waiting_signed: ['مستني النسخة الموقعة', 'Waiting for the signed copy', 'warn'], to_verify: ['مستني الاعتماد', 'Signed copy to check', 'info'],
  active: ['ساري', 'Active', 'good'], ended: ['انتهى', 'Ended', ''], terminated: ['اتفسخ', 'Terminated', 'bad'], signing: ['مستني النسخة الموقعة', 'Waiting for the signed copy', 'warn'] };
const LG_VST = { draft: ['مسودة', 'Draft', ''], in_review: ['عند المحامي', 'In legal review', 'warn'], approved: ['معتمد', 'Approved', 'good'], retired: ['متوقف', 'Retired', ''] };
const LG_FT = { signed: ['النسخة الموقعة', 'Signed copy'], insurance: ['شهادة تأمين', 'Insurance certificate'], license: ['ترخيص', 'Licence'], annex: ['ملحق', 'Annex'], other: ['تاني', 'Other'] };
const LG_EV = { added: ['اتضاف', 'Added'], changed: ['اتعدل', 'Changed'], viewed: ['اتفتح', 'Viewed'], status: ['الحالة اتغيرت', 'Status changed'], file_uploaded: ['اترفع ملف', 'File uploaded'],
  file_opened: ['ملف اتفتح', 'File opened'], comment: ['ملاحظة', 'Comment'], issued: ['العقد اتصدر', 'Contract issued'], addendum: ['ملحق تعديل', 'Addendum'] };
const lgT = (m, k) => L(...(m[k] || [k, k]));
const lgChip = (m, k) => { const x = m[k] || [k, k, '']; return `<span class="chip sm ${x[2] || ''}">${esc(L(x[0], x[1]))}</span>`; };
const lgDays = n => n === null || n === undefined ? '' : n < 0 ? L(`عدى ${-n} يوم`, `${-n} days ago`) : L(`فاضل ${n} يوم`, `${n} days left`);
const lgMoney = n => Number(n || 0).toLocaleString('en-US');
async function lgSend(btn, action, body, ok) { busy(btn, true); try { const r = await api(action, body); busy(btn, false); ok && ok(r); return r; } catch (e) { fail(e); busy(btn, false); return null; } }
const lgFileUrl = (f, dl) => `api/?a=cregFile&src=${encodeURIComponent(f.src || 'cf')}&id=${encodeURIComponent(f.id)}${dl ? '&download=1' : ''}`;

/** Show one file inside the app: a PDF in a frame of this site, a photo as an image. Opening it is logged by the server. */
function lgPreview(f) {
  const img = String(f.mime || '').startsWith('image/');
  modal({ title: esc(f.name || lgT(LG_FT, f.doc_type)), wide: true,
    body: `${img ? `<img class="lg-prev-img" src="${lgFileUrl(f)}" alt="">` : `<iframe class="lg-prev" src="${lgFileUrl(f)}" title="${esc(f.name || '')}"></iframe>`}
      <div class="muted small" style="margin-top:8px">${L('النسخة', 'Version')} <span class="num">${f.version}</span>${f.page ? ' · ' + L('صفحة', 'page') + ' <span class="num">' + f.page + '</span>' : ''}${f.by_name ? ' · ' + esc(bi(f.by_name)) : ''}${f.uploaded_at ? ' · ' + fmtDT(f.uploaded_at) : ''}</div>`,
    foot: `<a class="btn ghost" href="${lgFileUrl(f)}" target="_blank" rel="noopener">${L('افتحه في صفحة لوحده', 'Open in a new tab')}</a><a class="btn pri" href="${lgFileUrl(f, 1)}">${L('نزّله', 'Download')}</a>` });
}
function lgFileCard(f) {
  return `<div class="lg-file"><b>${esc(lgT(LG_FT, f.doc_type))} · v<span class="num">${f.version}</span>${f.page > 1 || f.src === 'cf' ? ' · ' + L('ص', 'p') + '<span class="num">' + f.page + '</span>' : ''}</b>
    <div class="s">${esc(f.name || '')}</div><div class="s">${f.by_name ? esc(bi(f.by_name)) + ' · ' : ''}${fmtDate(f.uploaded_at)}</div>${f.expires_on ? `<div class="s">${L('بينتهي', 'Expires')} <span class="num">${esc(f.expires_on)}</span></div>` : ''}
    <div class="acts"><button class="btn sm ghost" data-pv="${esc(f.src)}:${f.id}">${L('شوف', 'View')}</button><a class="btn sm ghost" href="${lgFileUrl(f, 1)}">${L('نزّل', 'Download')}</a></div></div>`;
}
function lgBindFiles(root, files) { $$('[data-pv]', root).forEach(b => b.onclick = () => { const [s, id] = b.dataset.pv.split(':'); lgPreview(files.find(f => f.src === s && String(f.id) === id)); }); }

/** Upload pages of a signed copy (PDF or photos, several pages, straight from the phone camera). Each upload is a new version. */
function lgUpload(key, done, opts = {}) {
  const { el: m, close } = modal({ title: L('ارفع النسخة الموقعة', 'Upload the signed copy'), body: `<div class="form">
      <label class="f">${L('النوع', 'Kind')}<select class="i" name="doc_type">${Object.keys(LG_FT).filter(k => opts.outside || ['signed', 'annex', 'other'].includes(k)).map(k => `<option value="${k}">${lgT(LG_FT, k)}</option>`).join('')}</select></label>
      <label class="f">${L('الصفحات (PDF أو صور، أكتر من صفحة مسموح)', 'Pages (PDF or photos, several allowed)')}<input class="i" type="file" name="files" multiple accept="application/pdf,image/*"></label>
      <label class="f">${L('أو صور بكاميرا الموبايل', 'Or take photos with the phone camera')}<input class="i" type="file" name="cam" accept="image/*" capture="environment" multiple></label>
      <label class="f" id="expW" style="display:none">${L('تاريخ الانتهاء', 'Expiry date')}<input class="i num" type="date" name="expires_on"></label>
      <label class="f">${L('ملاحظة (اختياري)', 'Note (optional)')}<input class="i" name="note"></label>
      <p class="muted small" style="margin:0">${L('كل رفع بيبقى نسخة جديدة، والقديمة بتفضل محفوظة. كل صفحة لحد 10 ميجا.', 'Every upload is a new version; older ones stay. Up to 10 MB a page.')}</p></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('ارفع', 'Upload')}</button>` });
  const typ = $('[name=doc_type]', m); typ.onchange = () => $('#expW', m).style.display = ['insurance', 'license'].includes(typ.value) ? '' : 'none';
  $('[data-go]', m).onclick = e => {
    const fd = new FormData(); fd.append('key', key); fd.append('doc_type', typ.value); fd.append('expires_on', $('[name=expires_on]', m).value); fd.append('note', $('[name=note]', m).value);
    [...$('[name=files]', m).files, ...$('[name=cam]', m).files].forEach(f => fd.append('files[]', f));
    lgSend(e.target, 'cregUpload', fd, r => { close(); toast(L(`اترفعت نسخة ${r.version}`, `Uploaded as version ${r.version}`)); done && done(); });
  };
}
/** Review comments: the lawyer on policies, templates and contracts; HR and the CEO answer. */
async function lgComments(host, target, id, list, canPost) {
  const draw = items => {
    host.innerHTML = `<h3>${L('ملاحظات المراجعة', 'Review comments')}</h3>${items.map(c => `<div class="lg-cmt"><div class="s"><b>${esc(bi(c.author) || '')}</b>${c.role === 'legal' ? ' · ' + t('role_legal') : ''} · ${fmtDT(c.at)}${c.version ? ' · v' + c.version : ''}</div><p>${esc(c.body)}</p></div>`).join('') || `<div class="muted small">${L('مفيش ملاحظات لسه.', 'No comments yet.')}</div>`}
      ${canPost ? `<label class="f" style="margin-top:10px">${L('ملاحظتك', 'Your comment')}<textarea class="i" rows="3" data-cb></textarea></label><button class="btn sm pri" data-cs style="margin-top:6px">${L('ابعت', 'Send')}</button>` : ''}`;
    const b = $('[data-cs]', host); if (b) b.onclick = () => lgSend(b, 'legalComment', { target, id, body: $('[data-cb]', host).value }, r => draw(r.comments));
  };
  draw(list || (await get('legalComments', { target, id }).catch(() => ({ comments: [] }))).comments);
}

/* =================== the contracts register =================== */
const LGF = { kind: '', type: '', status: '', dept: '', q: '', quick: '' };
App.pages.register = async (el, arg) => {
  if (arg) return lgContract(el, arg);
  setTitle(t('m_register'));
  const j = await get('creg');
  const rows = j.rows;
  const match = r => (!LGF.kind || r.kind === LGF.kind) && (!LGF.type || r.type === LGF.type) && (!LGF.status || r.status === LGF.status) && (!LGF.dept || String(r.department_id) === LGF.dept)
    && (!LGF.quick || (LGF.quick === 'missing' ? r.missing_signed : LGF.quick === 'ending' ? r.ending_soon : LGF.quick === 'risk' ? r.renewal_risk : true))
    && (!LGF.q || [r.number, bi(r.title), bi(r.party), r.owner ? bi(r.owner) : ''].join(' ').toLowerCase().includes(LGF.q.toLowerCase()));
  const list = rows.filter(match);
  const types = [...new Set(rows.map(r => r.type))];
  const pend = j.pending_issues || [];
  el.innerHTML = `<div class="lg-top"><div><h2>${t('m_register')}</h2><div class="muted small">${L('كل عقود الشركة في مكان واحد: الموظفين والعملاء والعقود الخارجية. العقد بيبقى ساري بس لما نسخته الموقعة تترفع.', 'Every company contract in one place: staff, clients and outside contracts. A contract only counts as active once its signed copy is uploaded.')}</div></div>
      <div class="row" style="flex-wrap:wrap;gap:6px">${j.can_issue ? `<button class="btn pri" id="lgMake">${L('اعمل عقد موظف', 'Make an employee contract')}</button><button class="btn ghost" id="lgBatch">${L('عقود لمجموعة', 'Contracts for a group')}</button>` : ''}
        ${j.can_manage ? `<button class="btn ghost" id="lgAdd">${L('ضيف عقد خارجي', 'Add an outside contract')}</button>` : ''}${j.is_ceo ? `<button class="btn ghost" id="lgSet">${L('الإعدادات', 'Settings')}</button>` : ''}
        <a class="btn ghost" href="#/cfiles">${t('m_cfiles')}</a></div></div>
    ${pend.length ? `<div class="card" style="margin-bottom:14px"><h3>${L('عقود مستنية موافقة الرئيس التنفيذي قبل ما تطلع', 'Contracts waiting for the CEO before they are issued')}</h3>${pend.map(p => `<div class="lg-row"><div class="grow"><b>${esc(nm(p))}</b> <span class="muted num">${esc(p.code)}</span>
        <div class="lg-s">${esc(L(p.tname_ar, p.tname) || '')} · ${esc(bi(p.reason_text))} · ${L('من', 'by')} ${esc(bi(p.by_name) || '')} · ${fmtDT(p.requested_at)}</div>
        <div class="lg-s">${L('الأساسي', 'Basic')} <span class="num">${lgMoney(p.data && p.data.basic)}</span></div></div>
        ${j.is_ceo ? `<div class="lg-chips"><button class="btn sm good" data-ok="${p.id}">${L('وافق واصدر', 'Approve and issue')}</button><button class="btn sm bad" data-no="${p.id}">${L('رجّعه', 'Send back')}</button></div>` : `<span class="chip warn sm">${L('عند الرئيس التنفيذي', 'With the CEO')}</span>`}</div>`).join('')}</div>` : ''}
    <div class="lg-stats">${[['', L('الكل', 'All'), j.counts.all], ['missing', L('من غير نسخة موقعة', 'Missing signed copies'), j.counts.missing], ['ending', L('قربت تخلص', 'Ending soon'), j.counts.ending], ['risk', L('اتجددت كتير', 'Renewed many times'), rows.filter(r => r.renewal_risk).length]]
      .map(([k, l, n]) => `<button class="lg-stat ${LGF.quick === k ? 'on' : ''}" data-quick="${k}"><b class="num">${n}</b><span class="small">${esc(l)}</span></button>`).join('')}</div>
    <div class="lg-bar"><input class="i q" id="lgQ" placeholder="${L('دور بالرقم أو الاسم أو الطرف', 'Search number, name or party')}" value="${esc(LGF.q)}">
      <select class="i" id="lgKind"><option value="">${L('كل الأنواع', 'All kinds')}</option>${Object.keys(j.kinds).filter(k => j.kinds[k]).map(k => `<option value="${k}" ${LGF.kind === k ? 'selected' : ''}>${lgT(LG_KIND, k)}</option>`).join('')}</select>
      <select class="i" id="lgType"><option value="">${L('كل أنواع العقود', 'All contract types')}</option>${types.map(k => `<option value="${k}" ${LGF.type === k ? 'selected' : ''}>${lgT(LG_TYPE, k)}</option>`).join('')}</select>
      <select class="i" id="lgSt"><option value="">${L('كل الحالات', 'All statuses')}</option>${['draft', 'waiting_signed', 'to_verify', 'active', 'ended', 'terminated'].map(k => `<option value="${k}" ${LGF.status === k ? 'selected' : ''}>${lgT(LG_STATUS, k)}</option>`).join('')}</select>
      <select class="i" id="lgDep"><option value="">${L('كل الأقسام', 'All departments')}</option>${j.departments.map(d => `<option value="${d.id}" ${LGF.dept === String(d.id) ? 'selected' : ''}>${esc(L(d.name_ar, d.name))}</option>`).join('')}</select></div>
    <div class="card">${list.map(r => `<div class="lg-row"><div class="grow"><a class="t" href="${r.link}">${esc(bi(r.title))}</a> <span class="muted small num">${esc(r.number || '')}</span>
        <div class="lg-s">${lgT(LG_KIND, r.kind)} · ${lgT(LG_TYPE, r.type)}${r.department ? ' · ' + esc(bi(r.department)) : ''}${r.owner ? ' · ' + L('المسؤول', 'Owner') + ': ' + esc(bi(r.owner)) : ''}</div>
        <div class="lg-s">${r.start ? L('من', 'From') + ' <span class="num">' + esc(r.start) + '</span>' : ''}${r.end ? ' · ' + L('لحد', 'to') + ' <span class="num">' + esc(r.end) + '</span> (' + lgDays(r.days_left) + ')' : ''}${r.notice_deadline ? ' · ' + L('آخر ميعاد للإخطار', 'Notice by') + ' <span class="num">' + esc(r.notice_deadline) + '</span>' : ''}${r.value ? ' · <span class="num">' + lgMoney(r.value) + '</span> ' + esc(r.currency || '') : ''}</div>
        ${r.missing_signed ? `<div class="lg-s" style="color:var(--warn)">${L('مستني النسخة الموقعة من', 'Waiting for the signed copy from')} ${esc(bi(r.uploader) || L('الموارد البشرية', 'HR'))}</div>` : ''}</div>
      <div class="lg-chips">${lgChip(LG_STATUS, r.status)}${r.ending_soon ? `<span class="chip sm warn">${L('قرب يخلص', 'Ending soon')}</span>` : ''}${r.flagged_signed ? `<span class="chip sm bad">${L('متعلم موقع ومفيش صورة', 'Marked signed, no scan')}</span>` : ''}${r.renewal_risk ? `<span class="chip sm bad">${L('ممكن يبقى غير محدد المدة', 'May become open ended')}</span>` : ''}</div></div>`).join('') || `<div class="muted">${L('مفيش عقود بالفلتر ده.', 'No contracts match this filter.')}</div>`}</div>`;
  const again = () => App.pages.register(el, '');
  $$('[data-quick]', el).forEach(b => b.onclick = () => { LGF.quick = b.dataset.quick; again(); });
  [['#lgKind', 'kind'], ['#lgType', 'type'], ['#lgSt', 'status'], ['#lgDep', 'dept']].forEach(([s, k]) => $(s, el).onchange = e => { LGF[k] = e.target.value; again(); });
  let qt; $('#lgQ', el).oninput = e => { clearTimeout(qt); qt = setTimeout(() => { LGF.q = e.target.value; again().then(() => { const i = $('#lgQ'); if (i) { i.focus(); i.setSelectionRange(i.value.length, i.value.length); } }); }, 250); };
  $('#lgMake') && ($('#lgMake').onclick = () => lgMake(j.people, null, again));
  $('#lgBatch') && ($('#lgBatch').onclick = () => lgBatch(j.people, again));
  $('#lgAdd') && ($('#lgAdd').onclick = () => lgOutsideForm(null, j, again));
  $('#lgSet') && ($('#lgSet').onclick = () => lgSettings(j.settings, again));
  $$('[data-ok]', el).forEach(b => b.onclick = () => lgSend(b, 'ctplDecide', { id: +b.dataset.ok, decision: 'approve' }, r => { toast(L('العقد اتصدر ومستني توقيع الموظف', 'Issued; waiting for the signature')); location.hash = '#/documents/' + r.document_id; }));
  $$('[data-no]', el).forEach(b => b.onclick = () => {
    const { el: m, close } = modal({ title: L('رجّع العقد', 'Send the contract back'), body: `<label class="f">${L('السبب', 'Reason')}<textarea class="i" name="note" rows="3"></textarea></label>`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn bad" data-go>${L('رجّعه', 'Send back')}</button>` });
    $('[data-go]', m).onclick = e => lgSend(e.target, 'ctplDecide', { id: +b.dataset.no, decision: 'reject', note: $('[name=note]', m).value }, () => { close(); again(); });
  });
};

/** One contract: details, signed scans and versions, history, the template version it was made from, review comments. */
async function lgContract(el, key) {
  const j = await get('cregGet', { key });
  const r = j.row, again = () => lgContract(el, key);
  setTitle(bi(r.title));
  const c = j.contract || {};
  const kv = (k, v) => v ? `<dt>${k}</dt><dd>${v}</dd>` : '';
  const signed = j.files.filter(f => f.doc_type === 'signed'), other = j.files.filter(f => f.doc_type !== 'signed');
  el.innerHTML = `${backLink('#/register', t('m_register'))}
    <div class="card" style="margin-bottom:14px"><div class="lg-top" style="margin:0"><div style="min-width:0"><div class="lg-chips" style="justify-content:flex-start;margin-bottom:4px">${lgChip(LG_STATUS, r.status)}<span class="chip sm info">${lgT(LG_KIND, r.kind)}</span><span class="chip sm">${lgT(LG_TYPE, r.type)}</span>${r.ending_soon ? `<span class="chip sm warn">${L('قرب يخلص', 'Ending soon')}</span>` : ''}</div>
      <h2>${esc(bi(r.title))}</h2><div class="muted small num">${esc(r.number || '')}</div></div>
      <div class="row" style="flex-wrap:wrap;gap:6px">${j.can_upload ? `<button class="btn pri" id="lgUp">${signed.length ? L('ارفع نسخة جديدة', 'Upload a new version') : L('ارفع النسخة الموقعة', 'Upload the signed copy')}</button>` : ''}
        ${j.can_edit ? `<button class="btn ghost" id="lgEdit">${t('edit')}</button><select class="i" id="lgSt" style="width:auto"><option value="">${L('غيّر الحالة', 'Change status')}</option>${['draft', 'active', 'ended', 'terminated'].map(s => `<option value="${s}">${lgT(LG_STATUS, s)}</option>`).join('')}</select>` : ''}
        ${j.can_amend ? `<button class="btn ghost" id="lgAmend">${L('ملحق: زيادة، ترقية أو نقل', 'Addendum: raise, promotion or transfer')}</button>` : ''}
        ${r.deal_link ? `<a class="btn ghost" href="${r.deal_link}">${L('افتح العرض', 'Open the deal')}</a>` : ''}</div></div>
      ${r.missing_signed ? `<div class="note warn" style="margin-top:12px"><b>${L('مستني النسخة الموقعة', 'Waiting for the signed copy')}</b> · ${L('اللي يرفعها', 'To upload')}: ${esc(bi(r.uploader) || L('الموارد البشرية', 'HR'))}. ${L('بيوصله تذكير هو والموارد البشرية لحد ما تترفع.', 'They and HR are reminded until it is uploaded.')}</div>` : ''}</div>
    <div class="lg-two"><div class="stack">
      <div class="card"><h3>${L('النسخة الموقعة', 'Signed copy')}</h3>${signed.length ? `<div class="lg-files">${signed.map(lgFileCard).join('')}</div>` : `<div class="muted small">${L('لسه مفيش نسخة موقعة.', 'No signed copy yet.')}</div>`}
        <div class="muted small" style="margin-top:8px">${L(`الملفات بتتحفظ ${j.retention_years} سنين بعد ما الموظف يمشي أو العقد يخلص، وبعدها بتتعلم للمراجعة. مفيش حاجة بتتمسح لوحدها.`, `Files are kept ${j.retention_years} years after the person leaves or the contract ends, then flagged for review. Nothing is deleted by itself.`)}</div></div>
      ${other.length ? `<div class="card"><h3>${L('ملفات تانية', 'Other files')}</h3><div class="lg-files">${other.map(lgFileCard).join('')}</div></div>` : ''}
      ${j.documents ? `<div class="card"><h3>${L('العقود والملاحق', 'Contracts and addenda')}</h3>${j.documents.map(d => `<div class="lg-row"><div class="grow">${App.me.role === 'legal' ? `<b>` : `<a class="t" href="#/documents/${d.id}">`}${esc(d.number)}${+d.revision > 1 ? ' / R' + d.revision : ''} · ${esc(d.title || '')}${App.me.role === 'legal' ? '</b>' : '</a>'}
          <div class="lg-s">${fmtDate(d.issued_at)}${d.version_label ? ' · ' + L('من قالب', 'from template') + ' ' + esc(bi(d.version_label.name)) + ' v' + d.version_label.version : ''}${d.parent_id ? ' · ' + L('ملحق للعقد', 'addendum to the contract') : ''}</div></div><div class="lg-chips"><span class="chip sm">${esc(d.status)}</span></div></div>`).join('') || `<div class="muted small">${L('مفيش عقد متصدر من النظام لسه.', 'No contract issued from the system yet.')}</div>`}
        ${j.renewals && j.renewals.length ? `<div class="lg-s" style="margin-top:8px">${L('التجديدات', 'Renewals')}: ${j.renewals.map(x => `<span class="num">${esc(x.old_end || '')} → ${esc(x.new_end || '')}</span>`).join('، ')}</div>` : ''}
        ${r.renewal_risk ? `<div class="note bad" style="margin-top:8px">${L('العقد ده اتجدد أكتر من مرة. التجديد المتكرر ممكن يخليه غير محدد المدة قانونا. راجع المحامي.', 'This contract was renewed more than once. Repeated renewals may make it open ended by law. Check with the lawyer.')}</div>` : ''}</div>` : ''}
      ${j.documents && j.documents[0] ? `<div class="card"><h3>${L('نص العقد', 'Contract text')}</h3><div class="lg-doc" dir="rtl">${cleanHTML(j.documents.find(d => d.tkey === 'employee_contract') ? j.documents.find(d => d.tkey === 'employee_contract').body : j.documents[0].body)}</div></div>` : ''}
      ${j.prices ? `<div class="card"><h3>${L('ملحق الأسعار من العرض', 'Price annex from the deal')}</h3>${j.prices.map(p => `<div class="lg-row"><div class="grow"><b>${esc(L(p.name_ar, p.name) || '')}</b><div class="lg-s">${p.prices.map(esc).join(' · ')}</div></div></div>`).join('') || `<div class="muted small">${L('مفيش أسعار في العرض.', 'No prices in the deal.')}</div>`}</div>` : ''}
    </div><div class="stack">
      <div class="card"><h3>${L('التفاصيل', 'Details')}</h3><dl class="lg-kv">${kv(L('الطرف التاني', 'Other party'), esc(bi(r.party)))}${kv(L('القسم', 'Department'), r.department ? esc(bi(r.department)) : '')}${kv(L('المسؤول', 'Owner'), r.owner ? esc(bi(r.owner)) : '')}
        ${kv(L('بيمضي عننا', 'Our signer'), c.our_signer ? esc(bi(c.our_signer)) : '')}${kv(L('البداية', 'Start'), r.start ? `<span class="num">${esc(r.start)}</span>` : '')}${kv(L('النهاية', 'End'), r.end ? `<span class="num">${esc(r.end)}</span> · ${lgDays(r.days_left)}` : '')}
        ${kv(L('آخر ميعاد للإخطار', 'Notice deadline'), r.notice_deadline ? `<span class="num">${esc(r.notice_deadline)}</span>` : '')}${kv(L('تجديد تلقائي', 'Auto renew'), c.id ? (+c.auto_renew ? L('أيوه', 'Yes') : L('لأ', 'No')) : '')}
        ${kv(L('القيمة', 'Value'), r.value ? `<span class="num">${lgMoney(r.value)}</span> ${esc(r.currency || '')}` : '')}${kv(L('القالب', 'Template'), c.template ? esc(bi(c.template.name)) + ' v' + c.template.version : '')}
        ${kv(L('ملاحظات', 'Notes'), c.notes ? `<span style="white-space:pre-wrap">${esc(c.notes)}</span>` : '')}</dl></div>
      ${j.can_comment ? `<div class="card" id="lgCm"></div>` : ''}
      <div class="card"><h3>${L('السجل', 'History')}</h3><div class="lg-tl">${j.events.map(e => `<div class="ev"><b>${esc(lgT(LG_EV, e.action))}</b>${e.note ? ' · ' + esc(e.note) : ''}<div class="s">${fmtDT(e.at)}${e.actor ? ' · ' + esc(bi(e.actor)) : ''}</div></div>`).join('')}</div></div></div></div>`;
  lgBindFiles(el, j.files);
  if (j.can_comment) lgComments($('#lgCm', el), j.kind, j.ref, j.comments, true);
  $('#lgUp') && ($('#lgUp').onclick = () => lgUpload(key, again, { outside: j.kind === 'outside' }));
  $('#lgEdit') && ($('#lgEdit').onclick = async () => lgOutsideForm(c, await get('creg'), again));
  $('#lgSt') && ($('#lgSt').onchange = e => { if (!e.target.value) return; lgSend(e.target, 'cregStatus', { id: c.id, status: e.target.value }, x => { toast(x.status === 'signing' ? L('مستني النسخة الموقعة قبل ما يبقى ساري', 'Waiting for the signed copy before it counts as active') : L('اتحفظ', 'Saved')); again(); }); });
  $('#lgAmend') && ($('#lgAmend').onclick = () => lgAmend(j.person, again));
}

function lgOutsideForm(c, j, done) {
  c = c || {};
  const people = j.people || [];
  const opt = (name, cur) => `<select class="i" name="${name}"><option value="">—</option>${people.map(p => `<option value="${p.id}" ${String(cur || '') === String(p.id) ? 'selected' : ''}>${esc(nm(p))} · ${esc(p.code)}</option>`).join('')}</select>`;
  const { el: m, close } = modal({ title: c.id ? L('تعديل عقد', 'Edit contract') : L('عقد خارجي جديد', 'New outside contract'), wide: true, body: `<div class="form two">
      <label class="f">${L('النوع', 'Type')}<select class="i" name="ctype">${['supplier', 'lease', 'partner', 'nda', 'government', 'insurance', 'other'].map(k => `<option value="${k}" ${c.ctype === k ? 'selected' : ''}>${lgT(LG_TYPE, k)}</option>`).join('')}</select></label>
      ${hpField('title', L('العنوان', 'Title'), 'text', c.title)}${hpField('party', L('الطرف التاني (إنجليزي)', 'Other party (English)'), 'text', c.party)}${hpField('party_ar', L('الطرف التاني (عربي)', 'Other party (Arabic)'), 'text', c.party_ar)}
      <label class="f">${L('بيمضي عننا', 'Our signer')}${opt('our_signer_id', c.our_signer_id)}</label><label class="f">${L('المسؤول عنه', 'Owner')}${opt('owner_id', c.owner_id)}</label>
      <label class="f">${L('القسم', 'Department')}<select class="i" name="department_id"><option value="">—</option>${(j.departments || []).map(d => `<option value="${d.id}" ${String(c.department_id || '') === String(d.id) ? 'selected' : ''}>${esc(L(d.name_ar, d.name))}</option>`).join('')}</select></label>
      ${hpField('start_on', L('البداية', 'Start'), 'date', c.start_on)}${hpField('end_on', L('النهاية', 'End'), 'date', c.end_on)}${hpField('notice_days', L('أيام الإخطار', 'Notice days'), 'number', c.notice_days || 0, 'min="0" max="365"')}
      ${hpField('value', L('القيمة', 'Value'), 'number', c.value || 0, 'min="0" step="any"')}
      <label class="f">${L('العملة', 'Currency')}<select class="i" name="currency">${['EGP', 'USD', 'EUR', 'SAR', 'AED'].map(x => `<option ${c.currency === x ? 'selected' : ''}>${x}</option>`).join('')}</select></label>
      <label class="hp-check"><input type="checkbox" name="auto_renew" ${+c.auto_renew ? 'checked' : ''}> ${L('بيتجدد لوحده', 'Renews by itself')}</label>
      <div class="full">${hpArea('notes', L('ملاحظات', 'Notes'), c.notes, 3)}</div></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', m).onclick = e => lgSend(e.target, 'cregOutsideSave', { id: c.id || 0, ...formData(m) }, r => { close(); toast(L('اتحفظ', 'Saved')); if (!c.id) location.hash = '#/register/' + r.key; else done(); });
}
function lgSettings(s, done) {
  const { el: m, close } = modal({ title: L('إعدادات العقود', 'Contract settings'), body: `<div class="form">
      ${hpField('retention_years', L('نحتفظ بالملفات كام سنة بعد ما الموظف يمشي', 'Keep files how many years after the person leaves'), 'number', s.retention_years, 'min="1" max="50"')}
      <label class="f">${L('موافقة الرئيس التنفيذي قبل إصدار عقد موظف', 'CEO approval before an employee contract is issued')}<select class="i" name="issue_approval">
        <option value="always" ${s.issue_approval === 'always' ? 'selected' : ''}>${L('دايما', 'Always')}</option><option value="limit" ${s.issue_approval === 'limit' ? 'selected' : ''}>${L('للمديرين والمرتبات فوق الحد بس', 'Only managers and pay above the limit')}</option><option value="off" ${s.issue_approval === 'off' ? 'selected' : ''}>${L('لأ (المرتب برا حدود الدرجة لسه محتاج موافقة)', 'No (pay outside the grade band still needs it)')}</option></select></label>
      ${hpField('approval_salary_limit', L('الحد (إجمالي شهري)', 'The limit (monthly gross)'), 'number', s.approval_salary_limit, 'min="0"')}</div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', m).onclick = e => lgSend(e.target, 'cregSettings', formData(m), () => { close(); toast(L('اتحفظ', 'Saved')); done(); });
}
function lgAmend(p, done) {
  const { el: m, close } = modal({ title: L('ملحق تعديل للعقد', 'Contract addendum') + ' · ' + esc(nm(p)), body: `<div class="form two">
      <label class="f">${L('النوع', 'Kind')}<select class="i" name="kind"><option value="raise">${L('زيادة', 'Raise')}</option><option value="promotion">${L('ترقية', 'Promotion')}</option><option value="transfer">${L('نقل', 'Transfer')}</option></select></label>
      ${hpField('effective_date', L('يسري من', 'Takes effect on'), 'date', todayISO())}${hpField('new_title', L('المسمى الجديد (اختياري)', 'New title (optional)'), 'text', '')}${hpField('new_place', L('مكان العمل الجديد (للنقل)', 'New place of work (transfer)'), 'text', '')}
      ${hpField('new_basic', L('الأساسي الجديد (اختياري)', 'New basic (optional)'), 'number', '', 'min="0"')}${hpField('new_allowances', L('البدلات الجديدة (اختياري)', 'New allowances (optional)'), 'number', '', 'min="0"')}
      <div class="full">${hpArea('reason', L('السبب', 'Reason'), '', 2)}</div></div>
      <p class="muted small">${L('الملحق بيتربط بالعقد الأصلي ويستنى توقيع الموظف، والمرتب بيتغير بعد ما الرئيس التنفيذي يعتمد النسخة الموقعة.', 'The addendum is linked to the original contract and waits for the signature; pay changes once the CEO verifies the signed copy.')}</p>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('اصدر الملحق', 'Issue the addendum')}</button>` });
  $('[data-go]', m).onclick = e => lgSend(e.target, 'cregAmend', { employee_id: p.id, ...formData(m) }, r => { close(); location.hash = '#/documents/' + r.document_id; });
}

/* =================== quick employee contract =================== */
/** Pick a person; the best approved template is chosen and the rest comes from their file. Only the salary, the KPIs and overtime are typed. */
async function lgMake(people, personId, done) {
  const { el: m, close } = modal({ title: L('عقد موظف', 'Employee contract'), wide: true, body: `<div class="lg-mk">
      <label class="f">${L('الموظف', 'Person')}<select class="i" id="mkP"><option value="">${L('اختار', 'Choose')}</option>${people.map(p => `<option value="${p.id}" ${String(personId) === String(p.id) ? 'selected' : ''}>${esc(nm(p))} · ${esc(p.code)}</option>`).join('')}</select></label>
      <div id="mkB"></div></div>`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go disabled>${L('اصدر العقد', 'Issue the contract')}</button>` });
  const go = $('[data-go]', m);
  let s = null, pt;
  const body = () => {
    const f = formData($('#mkB', m));
    const kpis = $$('[data-kr]', m).map(r => ({ key: $('[data-kk]', r).value, weight: $('[data-kw]', r).value, target: $('[data-kt]', r).value })).filter(k => k.key);
    return { employee_id: +$('#mkP', m).value, template_id: +f.template_id, basic: f.basic, transport: f.transport, phone: f.phone, meals: f.meals, other: f.other, insurance_no: f.insurance_no,
      insurance_date: f.insurance_date, end_date: f.end_date, overtime_eligible: f.overtime_eligible, ot_day: f.ot_day, ot_night: f.ot_night, kpis };
  };
  const preview = () => { clearTimeout(pt); pt = setTimeout(async () => {
    try { const r = await api('ctplPreview', body()); $('#mkPv', m).innerHTML = cleanHTML(r.html);
      $('#mkWarn', m).innerHTML = (r.band && r.band.outside ? `<div class="note bad">${L('المرتب برا حدود الدرجة. هيحتاج موافقة الرئيس التنفيذي.', 'The pay is outside the grade band. The CEO must approve.')}</div>` : '')
        + (r.needs_approval ? `<div class="note warn">${L('العقد ده هيروح للرئيس التنفيذي يوافق عليه قبل ما يطلع.', 'This contract goes to the CEO for approval before it is issued.')}</div>` : ''); }
    catch (e) { $('#mkPv', m).innerHTML = `<div class="muted">${esc(errMsg(e.code))}</div>`; } }, 350); };
  const load = async () => {
    const id = $('#mkP', m).value; go.disabled = !id; if (!id) { $('#mkB', m).innerHTML = ''; return; }
    s = await get('ctplSuggest', { employee_id: id });
    const p = s.person, al = s.pay.allowances;
    const metric = k => `<select class="i" data-kk><option value="">—</option>${s.metrics.map(x => `<option value="${esc(x.key)}" ${x.key === k ? 'selected' : ''}>${esc(L(x.label_ar, x.label))}</option>`).join('')}</select>`;
    const kRow = k => `<tr data-kr><td>${metric(k.key)}</td><td><input class="i num" data-kt value="${esc(k.target || '')}"></td><td><input class="i num" type="number" data-kw value="${esc(k.weight || 0)}" min="0" max="100"></td></tr>`;
    $('#mkB', m).innerHTML = `<div class="lg-mk-grid"><div class="stack">
        <label class="f">${L('القالب (اتختار أنسب واحد، وتقدر تغيره)', 'Template (the best one is chosen; you can switch)')}<select class="i" name="template_id">${s.templates.map((x, i) => `<option value="${x.id}" ${i ? '' : 'selected'}>${esc(L(x.name_ar, x.name))} · v${x.version}${x.why.length ? ' · ' + esc(x.why.map(bi).join('، ')) : ''}</option>`).join('')}</select></label>
        ${s.templates.length ? '' : `<div class="note bad">${L('مفيش قالب معتمد مناسب. الرئيس التنفيذي لازم يعتمد قالب الأول.', 'No approved template fits. The CEO must approve one first.')}</div>`}
        <h4 style="margin:6px 0">${L('المرتب', 'Pay')}</h4><div class="form two">${hpField('basic', L('الأساسي', 'Basic'), 'number', s.pay.basic, 'min="0"')}${hpField('transport', L('بدل انتقال', 'Transport'), 'number', 0, 'min="0"')}
          ${hpField('phone', L('بدل موبايل', 'Phone'), 'number', 0, 'min="0"')}${hpField('meals', L('بدل وجبات', 'Meals'), 'number', 0, 'min="0"')}${hpField('other', L('بدلات تانية', 'Other allowances'), 'number', al, 'min="0"')}</div>
        <div class="muted small">${s.band.min || s.band.max ? L('حدود الدرجة', 'Grade band') + ` ${esc(s.band.grade || '')}: <span class="num">${lgMoney(s.band.min)} – ${lgMoney(s.band.max)}</span>` : L('مفيش حدود مرتبات للدرجة دي في الإعدادات.', 'No pay band set for this grade.')}</div>
        <h4 style="margin:6px 0">${L('مؤشرات الأداء (من خطة المرتب)', 'KPIs (from the pay plan)')}</h4>
        <table class="lg-kpi"><thead><tr><th>${L('المؤشر', 'KPI')}</th><th>${L('المستهدف', 'Target')}</th><th>${L('الوزن %', 'Weight %')}</th></tr></thead><tbody id="mkK">${s.kpis.map(kRow).join('')}</tbody></table>
        <button type="button" class="btn sm ghost" id="mkKa" style="align-self:flex-start">${L('ضيف مؤشر', 'Add a KPI')}</button>
        <h4 style="margin:6px 0">${L('الساعات الإضافية', 'Overtime')}</h4>
        <label class="hp-check"><input type="checkbox" name="overtime_eligible" ${+p.overtime_eligible ? 'checked' : ''}> ${L('بيستحق أجر ساعات إضافية', 'Paid for overtime')}</label>
        <div class="form two">${hpField('ot_day', L('نسبة النهار (فاضي = سياسة الشركة ' + s.ot_default.day + ')', 'Day rate (empty = company ' + s.ot_default.day + ')'), 'number', p.overtime_rate_day ?? '', 'min="1" max="5" step="0.05"')}${hpField('ot_night', L('نسبة الليل (فاضي = ' + s.ot_default.night + ')', 'Night rate (empty = ' + s.ot_default.night + ')'), 'number', p.overtime_rate_night ?? '', 'min="1" max="5" step="0.05"')}</div>
        <h4 style="margin:6px 0">${L('التأمينات والمدة', 'Insurance and term')}</h4><div class="form two">${hpField('insurance_no', L('رقم التأمين', 'Insurance number'), 'text', p.insurance_no || '', 'dir="ltr"')}${hpField('insurance_date', L('تاريخ الاشتراك (اتملى لوحده)', 'Registered on (filled for you)'), 'date', p.insurance_date || (s.dates && s.dates.other ? s.dates.other.insurance_date : ''))}
          ${hpField('end_date', L('تاريخ النهاية (بيتحسب لوحده للمحدد المدة والتدريب والحر)', 'End date (worked out for you: fixed term, intern, freelance)'), 'date', '')}</div>
        <div class="muted small">${L('باقي العقد (الاسم، الرقم القومي، الوظيفة، القسم، الدرجة، البداية، نظام العمل، المكان، المدير، الاختبار، الإجازات) بيتملى من ملف الموظف.', 'The rest (name, national ID, job title, department, grade, start date, work pattern, site, manager, probation, leave) is filled from the person\'s file.')}</div>
      </div><div class="stack"><div id="mkWarn"></div><b class="small">${L('معاينة', 'Preview')}</b><div class="lg-doc" id="mkPv" dir="rtl"></div></div></div>`;
    const bind = () => $$('#mkB input, #mkB select', m).forEach(i => { i.oninput = preview; i.onchange = preview; });
    $('#mkKa', m).onclick = () => { $('#mkK', m).insertAdjacentHTML('beforeend', kRow({ key: '', target: '', weight: 0 })); bind(); };
    // dates fill themselves from the chosen template's contract type; typing a date by hand keeps it
    let endTouched = false; const endI = $('#mkB [name=end_date]', m), tplS = $('#mkB [name=template_id]', m);
    const autoEnd = () => { if (endTouched || !endI || !tplS) return; const tp = s.templates.find(x => String(x.id) === tplS.value); const d = tp && s.dates && s.dates[tp.ctype]; endI.value = d && d.end_date ? d.end_date : ''; };
    if (endI) endI.addEventListener('input', () => { endTouched = true; });
    autoEnd(); if (tplS) tplS.addEventListener('change', autoEnd);
    bind(); preview();
  };
  $('#mkP', m).onchange = () => load().catch(fail);
  if (personId) load().catch(fail);
  go.onclick = e => lgSend(e.target, 'ctplIssue', body(), r => { close();
    if (r.pending) { toast(L('اتبعت للرئيس التنفيذي يوافق عليه', 'Sent to the CEO for approval')); done && done(); }
    else { toast(L('العقد اتصدر ومستني توقيع الموظف والنسخة الموقعة', 'Issued; waiting for the signature and the signed copy')); location.hash = '#/documents/' + r.document_id; } });
}
function lgBatch(people, done) {
  const { el: m, close } = modal({ title: L('عقود لمجموعة موظفين جداد', 'Contracts for a group of new hires'), body: `<p class="muted small" style="margin-top:0">${L('كل واحد بياخد أنسب قالب ومرتبه من ملفه ومؤشراته من خطته. كل عقد بيستنى نسخته الموقعة لوحده.', 'Each person gets the best template, their pay from their file and KPIs from their plan. Each contract waits for its own signed copy.')}</p>
      <div class="hp-list">${people.map(p => `<label class="lg-pick"><input type="checkbox" value="${p.id}" ${p.status === 'probation' && !+p.contract_signed ? 'checked' : ''}> <span>${esc(nm(p))} <span class="muted num small">${esc(p.code)}</span></span></label>`).join('')}</div><div id="bRes"></div>`,
    foot: `<button class="btn ghost" data-x>${t('close') || t('cancel')}</button><button class="btn pri" data-go>${L('اصدر العقود', 'Issue the contracts')}</button>` });
  $('[data-go]', m).onclick = e => lgSend(e.target, 'ctplBatch', { employee_ids: $$('input:checked', m).map(i => +i.value) }, r => {
    $('#bRes', m).innerHTML = `<div class="stack" style="margin-top:10px">${r.results.map(x => `<div class="small">${esc(L(x.name_ar, x.name) || x.code || x.id)}: ${x.document_id ? `<a href="#/documents/${x.document_id}">${L('اتصدر', 'issued')}</a>` : x.pending ? L('مستني الرئيس التنفيذي', 'waiting for the CEO') : esc(errMsg(x.error))}</div>`).join('')}</div>`;
    e.target.remove(); done && done();
  });
}

/* =================== contract files (the file cabinet) =================== */
const LGC = { folder: '', q: '' };
const LG_FOLDERS = { employees: ['الموظفين', 'Employees'], clients: ['العملاء', 'Clients'], suppliers: ['الموردين', 'Suppliers'], leases: ['الإيجارات', 'Leases'], partners: ['الشركاء', 'Partners'], government: ['حكومي', 'Government'], other: ['تاني', 'Other'] };
App.pages.cfiles = async (el) => {
  setTitle(t('m_cfiles'));
  const j = await get('cregFiles');
  const all = j.files;
  const list = all.filter(f => (!LGC.folder || f.folder === LGC.folder) && (!LGC.q || [bi(f.sub), bi(f.contract), f.number, f.name].join(' ').toLowerCase().includes(LGC.q.toLowerCase())));
  const groups = {}; list.forEach(f => { const k = f.folder + '|' + bi(f.sub); (groups[k] = groups[k] || []).push(f); });
  el.innerHTML = `<div class="lg-top"><div><h2>${t('m_cfiles')}</h2><div class="muted small">${L(`كل النسخ الموقعة والشهادات. كل فتح أو تنزيل بيتسجل. الملفات بتتحفظ ${j.retention_years} سنين بعد ما الموظف يمشي، وبعدها بتتعلم للمراجعة ومش بتتمسح لوحدها.`, `Every signed copy and certificate. Each view or download is logged. Files are kept ${j.retention_years} years after the person leaves, then flagged for review; nothing is deleted by itself.`)}</div></div><a class="btn ghost" href="#/register">${t('m_register')}</a></div>
    <div class="lg-folders"><button data-fo="" class="${LGC.folder ? '' : 'on'}">${L('الكل', 'All')} <span class="num">${all.length}</span></button>${Object.keys(LG_FOLDERS).map(k => `<button data-fo="${k}" class="${LGC.folder === k ? 'on' : ''}">${lgT(LG_FOLDERS, k)} <span class="num">${all.filter(f => f.folder === k).length}</span></button>`).join('')}</div>
    <div class="lg-bar"><input class="i q" id="cfQ" placeholder="${L('دور باسم الموظف أو العميل أو الرقم', 'Search person, client or number')}" value="${esc(LGC.q)}"></div>
    ${Object.entries(groups).map(([k, fs]) => `<div class="card" style="margin-bottom:12px"><div class="row sb"><h3 style="margin:0">${esc(lgT(LG_FOLDERS, fs[0].folder))} · ${esc(bi(fs[0].sub))}</h3><a class="btn sm ghost" href="#/register/${esc(fs[0].key)}">${L('افتح العقد', 'Open the contract')}</a></div>
      ${fs.some(f => f.retention_review) ? `<div class="note warn" style="margin:8px 0">${L('عدت مدة الحفظ: محتاج مراجعة (مش هيتمسح لوحده)', 'Retention period passed: needs review (not deleted by itself)')}</div>` : ''}
      <div class="lg-files" style="margin-top:8px">${fs.map(lgFileCard).join('')}</div></div>`).join('') || `<div class="card muted">${L('مفيش ملفات.', 'No files.')}</div>`}`;
  lgBindFiles(el, list);
  $$('[data-fo]', el).forEach(b => b.onclick = () => { LGC.folder = b.dataset.fo; App.pages.cfiles(el); });
  let qt; $('#cfQ', el).oninput = e => { clearTimeout(qt); qt = setTimeout(() => { LGC.q = e.target.value; App.pages.cfiles(el).then(() => { const i = $('#cfQ'); if (i) { i.focus(); i.setSelectionRange(i.value.length, i.value.length); } }); }, 250); };
};

/* =================== the contract template library =================== */
App.pages.ctemplates = async (el, arg) => {
  setTitle(t('m_ctemplates'));
  const lib = await get('ctpl');
  if (arg === 'new' || /^\d+$/.test(arg || '')) return lgTemplate(el, arg === 'new' ? null : +arg, lib);
  const types = [...new Set(lib.templates.map(x => x.ctype))];
  el.innerHTML = `<div class="lg-top"><div><h2>${t('m_ctemplates')}</h2><div class="muted small">${L('قوالب كتير لكل نوع عقد ولكل فئة. كل نسخة بتعدي على المحامي، والرئيس التنفيذي بس اللي بيعتمد. النص مسودة للمراجعة القانونية ومش استشارة قانونية.', 'Many templates per contract type and audience. Each version goes to the lawyer, and only the CEO approves. The wording is a draft for legal review, not legal advice.')}</div></div>
      ${lib.can_edit ? `<a class="btn pri" href="#/ctemplates/new">${L('قالب جديد', 'New template')}</a>` : ''}</div>
    ${types.map(ty => `<div class="card" style="margin-bottom:12px"><h3>${lgT(LG_TYPE, ty)}</h3>${lib.templates.filter(x => x.ctype === ty).map(x => `<div class="lg-row"><div class="grow"><a class="t" href="#/ctemplates/${x.id}">${esc(L(x.name_ar, x.name))}</a>
        <div class="lg-s">${esc(L(x.about_ar, x.about) || '')}</div><div class="lg-s">${lgAud(x.audience, lib)}</div></div>
      <div class="lg-chips">${x.approved_version ? `<span class="chip sm good">${L('معتمد', 'Approved')} v${x.approved_version}</span>` : `<span class="chip sm">${L('مش معتمد', 'Not approved')}</span>`}${x.latest && x.latest.status !== 'approved' ? lgChip(LG_VST, x.latest.status) + (x.latest.legal_ok ? `<span class="chip sm info">${L('المحامي راجعه', 'Lawyer reviewed')}</span>` : '') : ''}${+x.retired ? `<span class="chip sm bad">${L('متوقف', 'Retired')}</span>` : ''}${x.comments ? `<span class="chip sm">💬 ${x.comments}</span>` : ''}</div></div>`).join('')}</div>`).join('')}`;
};
function lgAud(a, lib) {
  const out = [];
  if (a.people.length) out.push(L('أشخاص بعينهم', 'Named people') + ' (' + a.people.length + ')');
  if (a.jobs.length) out.push(a.jobs.map(k => { const j = (lib.jobs || []).find(x => x.key === k); return j ? L(j.title_ar, j.title) : k; }).join('، '));
  if (a.departments.length) out.push(a.departments.map(k => { const d = (lib.departments || []).find(x => String(x.id) === k); return d ? L(d.name_ar, d.name) : k; }).join('، '));
  if (a.grades.length) out.push(a.grades.join(', '));
  if (a.employment.length) out.push(a.employment.join(', '));
  if (a.schedules.length) out.push(a.schedules.join(', '));
  if (a.on_call) out.push(L('تحت الطلب السبت', 'On call Saturday')); if (a.field) out.push(L('شغل ميداني', 'Field work')); if (a.managers) out.push(L('مديرين', 'Managers'));
  return esc(out.join(' · ') || L('للكل', 'Everyone'));
}
async function lgTemplate(el, id, lib) {
  const d = id ? await get('ctplGet', { id }) : { template: { ctype: 'open_ended', audience: { departments: [], jobs: [], grades: [], people: [], schedules: [], employment: [] } }, versions: [], comments: [], placeholders: [], can_edit: lib.can_edit, can_approve: lib.can_approve, is_lawyer: lib.is_lawyer };
  const tp = d.template, cur = d.versions[0] || {}, a = tp.audience;
  setTitle(id ? L(tp.name_ar, tp.name) : L('قالب جديد', 'New template'));
  const ms = (name, items, sel) => `<select class="i" name="${name}" multiple size="4">${items.map(([v, l]) => `<option value="${esc(v)}" ${sel.includes(String(v)) ? 'selected' : ''}>${esc(l)}</option>`).join('')}</select>`;
  const ed = d.can_edit;
  el.innerHTML = `${backLink('#/ctemplates', t('m_ctemplates'))}
    <div class="lg-two"><div class="stack"><div class="card stack" id="tf">
      <div class="form two"><label class="f">${L('نوع العقد', 'Contract type')}<select class="i" name="ctype" ${ed ? '' : 'disabled'}>${lib.types.map(k => `<option value="${k}" ${tp.ctype === k ? 'selected' : ''}>${lgT(LG_TYPE, k)}</option>`).join('')}</select></label>
        ${hpField('name', L('الاسم بالإنجليزي', 'Name in English'), 'text', tp.name, ed ? '' : 'readonly')}${hpField('name_ar', L('الاسم بالعربي', 'Name in Arabic'), 'text', tp.name_ar, ed ? '' : 'readonly')}
        ${hpField('about', L('لمين (إنجليزي)', 'Who it is for (English)'), 'text', tp.about, ed ? '' : 'readonly')}${hpField('about_ar', L('لمين (عربي)', 'Who it is for (Arabic)'), 'text', tp.about_ar, ed ? '' : 'readonly')}</div>
      ${ed ? `<details><summary><b class="small">${L('الفئة: أقسام، وظائف، درجات، أشخاص', 'Audience: departments, job titles, grades, people')}</b></summary><div class="form two" style="margin-top:8px">
        <label class="f">${L('الأقسام', 'Departments')}${ms('a_departments', lib.departments.map(x => [x.id, L(x.name_ar, x.name)]), a.departments)}</label>
        <label class="f">${L('الوظائف', 'Job titles')}${ms('a_jobs', lib.jobs.map(x => [x.key, L(x.title_ar, x.title)]), a.jobs)}</label>
        <label class="f">${L('الدرجات', 'Grades')}${ms('a_grades', lib.grades.map(x => [x, x]), a.grades)}</label>
        <label class="f">${L('أشخاص بعينهم', 'Named people')}${ms('a_people', lib.people.map(x => [x.id, nm(x) + ' · ' + x.code]), a.people)}</label>
        <label class="f">${L('نوع التعاقد', 'Employment type')}${ms('a_employment', [['full_time', L('دوام كامل', 'Full time')], ['part_time', L('دوام جزئي', 'Part time')], ['fixed_term', L('محدد المدة', 'Fixed term')], ['freelance', L('مستقل', 'Freelance')]], a.employment)}</label>
        <label class="f">${L('نظام العمل', 'Work pattern')}${ms('a_schedules', [['office', L('المكتب', 'Office')], ['ground', L('ميداني', 'Ground')], ['flex', L('مرن', 'Flexible')]], a.schedules)}</label>
        <label class="hp-check"><input type="checkbox" name="a_on_call" ${a.on_call ? 'checked' : ''}> ${L('تحت الطلب يوم السبت', 'On call Saturday')}</label><label class="hp-check"><input type="checkbox" name="a_field" ${a.field ? 'checked' : ''}> ${L('شغل ميداني', 'Field work')}</label>
        <label class="hp-check"><input type="checkbox" name="a_managers" ${a.managers ? 'checked' : ''}> ${L('بيقود فريق', 'Leads a team')}</label></div></details>` : `<div class="lg-s">${lgAud(a, lib)}</div>`}
      ${ed ? `<div><b class="small">${L('البيانات اللي ممكن تتحط (دوس عشان تضيفها)', 'Placeholders (tap to insert)')}</b><div class="hp-ph" style="margin-top:6px">${(d.placeholders || []).map(p => `<button type="button" data-ph="${esc(p)}">{{${esc(p)}}}</button>`).join('')}</div></div>` : ''}
      <label class="f">${L('النص بالعربي (HTML)', 'Arabic text (HTML)')}<textarea class="i" name="body" dir="rtl" rows="12" ${ed ? '' : 'readonly'}>${esc(cur.body || '')}</textarea></label>
      <label class="f">${L('النص بالإنجليزي', 'English text')}<textarea class="i" name="body_en" dir="ltr" rows="8" ${ed ? '' : 'readonly'}>${esc(cur.body_en || '')}</textarea></label>
      ${ed ? `${hpField('note', L('إيه اللي اتغير؟', 'What changed?'), 'text', '')}<div class="row"><button class="btn pri" id="tSave">${L('احفظ', 'Save')}</button></div>
        <div class="muted small">${L('حفظ نسخة معتمدة بيعمل نسخة مسودة جديدة. العقود اللي طلعت بتفضل مربوطة بالنسخة اللي اتعملت منها.', 'Saving over an approved version makes a new draft. Issued contracts stay linked to the version they were made from.')}</div>` : ''}</div>
      <div class="card"><h3>${L('معاينة', 'Preview')}</h3><div class="lg-doc" id="tpv"></div></div></div>
    <div class="stack"><div class="card"><h3>${L('النسخ', 'Versions')}</h3>${d.versions.map(v => `<div class="lg-row"><div class="grow"><b>${L('نسخة', 'Version')} <span class="num">${v.version}</span></b> ${lgChip(LG_VST, v.status)}${v.legal_ok_at ? ` <span class="chip sm info">${L('المحامي راجعها', 'Lawyer reviewed')}</span>` : ''}
          <div class="lg-s">${fmtDT(v.saved_at)}${v.by_name ? ' · ' + esc(bi(v.by_name)) : ''}${v.note ? ' · ' + esc(v.note) : ''}</div>${v.approved_at ? `<div class="lg-s">${L('اعتمدها', 'Approved by')} ${esc(bi(v.approved_name) || L('الرئيس التنفيذي', 'the CEO'))} · ${fmtDT(v.approved_at)}</div>` : ''}${v.legal_name ? `<div class="lg-s">${L('راجعها', 'Reviewed by')} ${esc(bi(v.legal_name))} · ${fmtDT(v.legal_ok_at)}</div>` : ''}</div>
        <div class="lg-chips">${ed && v.status === 'draft' ? `<button class="btn sm ghost" data-va="send_review:${v.id}">${L('ابعت للمحامي', 'Send to the lawyer')}</button>` : ''}
          ${d.is_lawyer && v.status === 'in_review' && !v.legal_ok_at ? `<button class="btn sm good" data-va="legal_ok:${v.id}">${L('راجعتها', 'Mark reviewed')}</button>` : ''}
          ${d.can_approve && ['draft', 'in_review'].includes(v.status) ? `<button class="btn sm pri" data-va="approve:${v.id}">${L('اعتمد', 'Approve')}</button>` : ''}
          ${ed && v.status === 'in_review' ? `<button class="btn sm ghost" data-va="draft:${v.id}">${L('رجّعها مسودة', 'Back to draft')}</button>` : ''}
          ${ed && ['draft', 'approved'].includes(v.status) ? `<button class="btn sm ghost" data-va="retire:${v.id}">${L('وقفها', 'Retire')}</button>` : ''}
          <button class="btn sm ghost" data-vs="${v.id}">${L('شوف', 'Show')}</button></div></div>`).join('') || `<div class="muted small">${L('لسه مفيش نسخ.', 'No versions yet.')}</div>`}
      ${id && ed && cur.id ? `<button class="btn sm ghost" style="margin-top:10px" data-va="${+tp.retired ? 'restore_template' : 'retire_template'}:${cur.id}">${+tp.retired ? L('رجّع القالب', 'Bring the template back') : L('وقف القالب كله', 'Retire the whole template')}</button>` : ''}
      ${id ? `<div class="muted small" style="margin-top:8px">${L('اتستخدم في', 'Used in')} <span class="num">${d.used}</span> ${L('عقد', 'contracts')}</div>` : ''}</div>
      ${id ? `<div class="card" id="tCm"></div>` : ''}</div></div>`;
  const pv = (ar, en) => { $('#tpv', el).innerHTML = `<div dir="rtl">${cleanHTML(String(ar || '').replace(/\{\{\s*([a-z0-9_]+)\s*\}\}/gi, (m, k) => `<span class="blank">{${esc(k)}}</span>`))}</div>${(en || '').trim() ? `<hr class="lang-split"><div dir="ltr">${cleanHTML(String(en).replace(/\{\{\s*([a-z0-9_]+)\s*\}\}/gi, (m, k) => `<span class="blank">{${esc(k)}}</span>`))}</div>` : ''}`; };
  pv(cur.body, cur.body_en);
  if (id) lgComments($('#tCm', el), 'template', id, d.comments, true);
  if (ed) {
    let focusTA = $('[name=body]', el);
    $$('#tf textarea', el).forEach(ta => { ta.onfocus = () => focusTA = ta; ta.oninput = () => pv($('[name=body]', el).value, $('[name=body_en]', el).value); });
    $$('[data-ph]', el).forEach(b => b.onclick = () => { const ta = focusTA, s = ta.selectionStart ?? ta.value.length, ins = '{{' + b.dataset.ph + '}}'; ta.value = ta.value.slice(0, s) + ins + ta.value.slice(ta.selectionEnd ?? s); ta.focus(); });
    $('#tSave', el).onclick = e => {
      const f = formData($('#tf', el)), sel = n => $$(`[name=${n}] option:checked`, el).map(o => o.value);
      const audience = { departments: sel('a_departments'), jobs: sel('a_jobs'), grades: sel('a_grades'), people: sel('a_people'), employment: sel('a_employment'), schedules: sel('a_schedules'), on_call: f.a_on_call, field: f.a_field, managers: f.a_managers };
      lgSend(e.target, 'ctplSave', { id: id || 0, ctype: f.ctype, name: f.name, name_ar: f.name_ar, about: f.about, about_ar: f.about_ar, body: f.body, body_en: f.body_en, note: f.note, audience },
        r => { toast(L(`اتحفظت نسخة ${r.version}`, `Saved as version ${r.version}`)); if (!id) location.hash = '#/ctemplates/' + r.id; else lgTemplate(el, id, lib); });
    };
  }
  $$('[data-vs]', el).forEach(b => b.onclick = () => { const v = d.versions.find(x => x.id == b.dataset.vs); pv(v.body, v.body_en); $('#tpv', el).scrollIntoView({ behavior: 'smooth' }); });
  $$('[data-va]', el).forEach(b => b.onclick = async () => {
    const [action, vid] = b.dataset.va.split(':');
    if (action === 'approve' && !(await confirmBox(L('تعتمد النسخة دي؟ العقود الجديدة هتطلع منها.', 'Approve this version? New contracts will be made from it.')))) return;
    lgSend(b, 'ctplStatus', { version_id: +vid, action }, () => { toast(L('اتحفظ', 'Saved')); lgTemplate(el, id, lib); });
  });
}

/* =================== the lawyer's overview (My day), My contracts, the lawyer on the Roles page, comments on policies =================== */
(function () {
  const home = App.pages.today;
  App.pages.today = async (el, arg) => {
    if (!App.me || App.me.role !== 'legal') return home(el, arg);
    setTitle(t('m_today'));
    const j = await get('legalHome');
    el.innerHTML = `<div class="lg-top"><div><h2>${L('أهلا', 'Welcome')} ${esc(nm(App.me))}</h2><div class="muted small">${L('انت شايف كل السياسات (حتى المسودات)، وكل العقود وملفاتها، ومكتبة القوالب. تقدر تكتب ملاحظات، لكن النشر والاعتماد والتوقيع مش من دورك. كل فتح لعقد أو ملف بيتسجل.', 'You see every policy (drafts too), every contract with its files, and the template library. You can comment; publishing, approving and signing are not part of your role. Every contract or file you open is logged.')}</div></div></div>
      <div class="lg-stats"><a class="lg-stat" href="#/ctemplates"><b class="num">${j.templates_review.length}</b><span class="small">${L('قوالب مستنية مراجعتك', 'Templates waiting for your review')}</span></a>
        <a class="lg-stat" href="#/policies"><b class="num">${j.policies.in_review}</b><span class="small">${L('سياسات في المراجعة', 'Policies in review')}</span></a>
        <a class="lg-stat" href="#/policies"><b class="num">${j.policies.draft}</b><span class="small">${L('سياسات مسودة', 'Draft policies')}</span></a>
        <a class="lg-stat" href="#/register"><b class="num">${j.contracts}</b><span class="small">${L('عقود', 'Contracts')}</span></a>
        <a class="lg-stat" href="#/register"><b class="num">${j.missing}</b><span class="small">${L('من غير نسخة موقعة', 'Missing signed copies')}</span></a>
        <a class="lg-stat" href="#/register"><b class="num">${j.ending}</b><span class="small">${L('قربت تخلص', 'Ending soon')}</span></a></div>
      <div class="lg-two"><div class="card"><h3>${L('قوالب مستنية مراجعتك', 'Templates waiting for your review')}</h3>${j.templates_review.map(x => `<div class="lg-row"><div class="grow"><a class="t" href="#/ctemplates/${x.id}">${esc(L(x.name_ar, x.name))}</a><div class="lg-s">v${x.version} · ${fmtDT(x.sent_at)}${x.legal_ok_at ? ' · ' + L('راجعتها', 'reviewed') : ''}</div></div></div>`).join('') || `<div class="muted small">${L('مفيش حاجة مستنياك.', 'Nothing waiting for you.')}</div>`}</div>
        <div class="card"><h3>${L('سياسات في المراجعة', 'Policies in review')}</h3>${j.policies_review.map(p => `<div class="lg-row"><div class="grow"><a class="t" href="#/policies/${p.id}">${esc(L(p.title_ar, p.title))}</a></div></div>`).join('') || `<div class="muted small">${L('مفيش.', 'None.')}</div>`}</div></div>`;
  };
  const me = App.pages.me;
  App.pages.me = async (el, arg) => {
    await me(el, arg);
    const j = await get('myContracts').catch(() => null); if (!j || (!j.documents.length && !j.files.length)) return;
    const card = document.createElement('div'); card.className = 'card'; card.style.marginTop = '14px';
    card.innerHTML = `<h3>${L('عقودي', 'My contracts')}</h3>${j.documents.map(d => `<div class="lg-row"><div class="grow"><a class="t" href="#/documents/${d.id}">${esc(d.number)} · ${esc(d.title || '')}</a><div class="lg-s">${fmtDate(d.issued_at)}${d.parent_id ? ' · ' + L('ملحق', 'addendum') : ''}</div></div><div class="lg-chips">${+d.has_scan ? `<span class="chip sm good">${L('النسخة الموقعة موجودة', 'Signed copy on file')}</span>` : `<span class="chip sm warn">${L('مستني النسخة الموقعة', 'Waiting for the signed copy')}</span>`}</div></div>`).join('')}
      ${j.files.length ? `<div class="lg-files" style="margin-top:10px">${j.files.map(lgFileCard).join('')}</div>` : ''}`;
    el.appendChild(card); lgBindFiles(card, j.files);
  };
  const roles = App.pages.roles;
  App.pages.roles = async (el, arg) => {
    await roles(el, arg);
    if (!App.me || App.me.role !== 'ceo') return;
    const card = document.createElement('div'); card.className = 'card'; card.style.marginTop = '14px';
    card.innerHTML = `<h3>${t('role_legal')}</h3><p class="muted small">${L('المحامي ممكن يكون من برا الشركة: مالوش مرتب ولا حضور ولا أوراق تعيين، ومش بيتحسب في عدد الموظفين. بيدخل بخطوتين من أول مرة.', 'The lawyer can be from outside the company: no pay, attendance or joining papers, and not counted in headcount. Two step sign in from the first time.')}</p>
      <div class="form two">${hpField('code', L('الكود', 'Code'), 'text', '', 'dir="ltr" placeholder="LAW-1"')}${hpField('name', L('الاسم بالإنجليزي', 'Name in English'))}${hpField('name_ar', L('الاسم بالعربي', 'Name in Arabic'))}${hpField('email', L('الإيميل', 'Email'), 'email', '', 'dir="ltr"')}</div>
      <button class="btn pri" id="lgLaw" style="margin-top:8px">${L('ضيف المحامي', 'Add the lawyer')}</button><div id="lgLawOut"></div>`;
    el.appendChild(card);
    $('#lgLaw', card).onclick = e => lgSend(e.target, 'legalAdd', formData(card), r => { $('#lgLawOut', card).innerHTML = `<div class="note good" style="margin-top:10px">${L('كود التفعيل (بيظهر مرة واحدة)', 'Activation code (shown once)')}: <b class="num" dir="ltr">${esc(r.activation_code)}</b></div>`; });
    $$('select[data-person]', el).forEach(s => { if (s.value === 'legal') { const b = document.createElement('button'); b.className = 'btn sm bad'; b.textContent = L('شيل الدخول', 'Remove access'); b.onclick = async () => { if (await confirmBox(L('تشيل دخول المحامي؟ ملاحظاته بتفضل محفوظة.', 'Remove the lawyer\'s access? Their comments are kept.'))) lgSend(b, 'legalRemove', { id: +s.dataset.person }, () => App.go()); }; s.after(b); } });
  };
  const pol = App.pages.policies;
  App.pages.policies = async (el, arg) => {
    const p = App.me.perms || [], editor = p.includes('policies.manage') || p.includes('policies.publish'), reader = !editor && p.includes('policies.review');
    let d = null;
    if (reader) { setTitle(t('m_pol')); if (arg && /^\d+$/.test(arg)) { d = await get('policyGet', { id: arg }); policyPage(el, d); } else return policyBoard(el); }
    else await pol(el, arg);
    if (arg && /^\d+$/.test(arg) && (editor || reader)) {
      const box = document.createElement('div'); box.className = 'card'; box.style.marginTop = '14px'; (el.querySelector('.hb') || el).appendChild(box);
      lgComments(box, 'policy', +arg, d ? d.comments : null, true);
    }
  };
})();
