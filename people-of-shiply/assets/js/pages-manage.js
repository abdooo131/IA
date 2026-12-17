/* People of Shiply · manager, HR and admin pages */
'use strict';

/* ---------- approvals ---------- */
App.pages.approvals = async (el) => {
  setTitle(t('m_appr'));
  const j = await get('inbox');
  el.innerHTML = `<div id="delegBox" style="margin-bottom:14px"></div><div class="stack">${j.inbox.length ? j.inbox.map(r => `<div class="card" data-id="${r.id}">
      <div class="row sb"><div class="row"><div class="avatar">${esc(initials(r))}</div><div><b>${esc(nm(r))}</b><div class="muted small">${esc(r.title || '')} · <span class="num">${esc(r.code)}</span></div></div></div>
        <div class="row"><span class="chip navy">${t('rt_' + r.type)}</span><span class="muted small">${fmtDT(r.created_at)}</span></div></div>
      ${approvalFlags(r)}
      <div style="margin:12px 0">${reqSummary(r)}</div>
      ${r.data.reason && r.type !== 'probation' ? `<div class="muted">${esc(r.data.reason)}</div>` : ''}
      ${r.balance ? `<div class="small muted" style="margin-top:6px">${L('رصيده', 'Balance')}: <b class="num">${r.balance.remaining}</b> ${t('days')} · ${L('عارضة', 'casual')} ${r.balance.casual_used}/${r.balance.casual_limit}</div>` : ''}
      ${reqFiles(r)}
      ${r.type === 'probation' ? probationBox(r) : ''}
      ${r.type === 'overtime' && r.data.auto ? `<div class="note" style="margin-top:8px">${L('اتسجل أوتوماتيك من الحضور والانصراف. أكد الساعات أو قللها لو محتاج، أو ارفض بسبب.', 'Recorded automatically from check in and check out. Confirm the hours or lower them if needed, or reject with a reason.')}
        <label class="f" style="margin-top:6px;max-width:220px">${L('الساعات اللي هتتأكد', 'Hours to confirm')}<input class="i num" type="number" step="0.5" min="0.5" max="${r.data.hours}" value="${r.data.hours}" data-othours></label></div>` : ''}
      <div class="tl" style="margin:10px 0">${r.chain.map((s, i) => `<div class="st ${i < r.step ? 'done' : i === r.step ? 'now' : ''}">${stepLabel(s)}${(r.actions.find((a, k) => a.action === 'approved' && k === i + 1) || {}).actor ? '' : ''}</div>`).join('')}</div>
      ${r.actions.filter(a => a.note && ['approved', 'updated'].includes(a.action)).map(a => `<div class="small">${a.action === 'approved' ? '✓' : '↻'} ${esc(a.actor || L('النظام', 'System'))}: ${esc(bi(a.note))}</div>`).join('')}
      ${r.ceo_final ? `<div class="note" style="margin-bottom:8px">${L('موافقتك كرئيس تنفيذي بتعتمد الطلب نهائي من غير ما يستنى باقي الخطوات.', 'As CEO your approval is final; the other steps are not needed.')}</div>` : ''}
      <div class="row" style="margin-top:10px"><input class="i" placeholder="${L('ملاحظة (مطلوبة في حالة الرفض)', 'Note (required to reject)')}" data-note style="flex:1;min-width:200px">
        <button class="btn good" data-act="approve">${t('approve')}</button><button class="btn bad" data-act="reject">${t('reject')}</button></div>
    </div>`).join('') : `<div class="card empty">${L('مفيش طلبات مستنياك. شغل نضيف!', 'Nothing waiting for you. Nice work!')}</div>`}</div>
    ${j.recent.length ? `<div class="sec"><h2>${L('آخر قراراتك', 'Your recent decisions')}</h2></div><div class="card">${j.recent.map(r => `<div class="li"><span class="chip">${t('rt_' + r.type)}</span><div class="grow">${esc(nm(r))}</div>${chip(r.action)}<span class="muted small">${fmtDate(r.updated_at)}</span></div>`).join('')}</div>` : ''}`;
  $$('[data-act]', el).forEach(b => b.onclick = async () => {
    const card = b.closest('[data-id]'); const note = $('[data-note]', card).value; const decision = ($('[name=decision]:checked', card) || {}).value;
    const oh = $('[data-othours]', card); const hours = oh && b.dataset.act === 'approve' ? oh.value : undefined;
    busy(b, true);
    try { await api('requestAct', { id: card.dataset.id, action: b.dataset.act, note, decision, hours }); toast(b.dataset.act === 'approve' ? L('اتوافق', 'Approved') : L('اترفض', 'Rejected')); App.refreshBadges(); App.go(); } catch (e) { fail(e); busy(b, false); }
  });
  // probation: two clear buttons instead of a choice plus approve
  $$('[data-prob]', el).forEach(b => b.onclick = async () => {
    const card = b.closest('[data-id]'); const note = $('[data-note]', card).value.trim(); const decision = b.dataset.prob;
    if (decision === 'end' && !note) { $('[data-note]', card).focus(); return toast(L('اكتب السبب في الملاحظة الأول', 'Please write the reason in the note first'), true); }
    busy(b, true);
    try { await api('requestAct', { id: card.dataset.id, action: 'approve', note, decision }); toast(decision === 'confirm' ? L('اتبعت قرار التثبيت', 'Confirmation sent on') : L('اتبعت قرار إنهاء الخدمة', 'End of employment decision sent on')); App.refreshBadges(); App.go(); } catch (e) { fail(e); busy(b, false); }
  });
  $$('[data-id]', el).forEach(card => { if ($('[data-prob]', card)) { const a = $('[data-act="approve"]', card); if (a) a.classList.add('hidden'); } });
  delegationBlock($('#delegBox', el)).catch(fail);
};
function probationBox(r) {
  const e = r.employee || {};
  if (r.step === 0) return `<div class="card" style="background:var(--soft);margin-top:8px"><b>${L('قرار نهاية فترة الاختبار', 'End of probation decision')}</b>
    <div class="muted small">${L('اتعين', 'Hired')} ${fmtDate(e.hire_date)} · ${esc(e.title || '')}</div>
    <div class="row" style="margin-top:10px;flex-wrap:wrap;gap:8px"><button class="btn good" data-prob="confirm">✓ ${L('ثبته', 'Confirm and keep')}</button><button class="btn bad" data-prob="end">${L('إنهاء الخدمة', 'End employment')}</button></div>
    <div class="muted small" style="margin-top:6px">${L('إنهاء الخدمة محتاج ملاحظة بالسبب في الخانة اللي تحت.', 'Ending employment needs a note with the reason in the box below.')}</div>
    <div class="muted small">${L('التثبيت بيطلع خطاب تثبيت لازم يتمضي ويترفع قبل ما الموظف يتنقل لحالة مثبت.', 'Confirming issues a confirmation letter that must be signed and uploaded before the employee becomes permanent.')}</div></div>`;
  return `<div class="chip ${r.data.decision === 'confirm' ? 'good' : 'bad'}" style="margin-top:8px">${L('قرار المدير', "Manager's decision")}: ${r.data.decision === 'confirm' ? L('تثبيت', 'Confirm') : L('إنهاء', 'End')}${r.data.manager_note ? ' · ' + esc(r.data.manager_note) : ''}</div>`;
}

/* ---------- team today ---------- */
App.pages.team = async (el) => { setTitle(t('m_team')); await dayBoard(el, false); };
App.pages['company-attendance'] = async (el) => { setTitle(t('m_allatt')); await dayBoard(el, true); };
/** Attendance flags in words: a check out away from the site is shown to HR in warning colour. */
const ATT_FLAGS = { out_away: ['انصراف من برا الموقع', 'Checked out away from the site', 'warn'], field: ['شغل ميداني', 'Field work', ''], low_accuracy: ['الموقع مش دقيق', 'Location not precise', 'warn'], wfh: ['من البيت', 'From home', 'info'] };
const flagChips = f => (f || '').split(',').filter(Boolean).map(x => { const m = ATT_FLAGS[x]; return ` <span class="chip ${m ? m[2] : ''}">${esc(m ? L(m[0], m[1]) : x)}</span>`; }).join('');
/** Overtime on the team board: the automatic record and its state, or late work that is not overtime by contract (information only). */
const otChip = o => !o ? '' : o.kind === 'auto' ? ` <span class="chip ${o.status === 'approved' ? 'good' : o.status === 'rejected' ? 'bad' : 'info'}">${L('وقت إضافي', 'Overtime')} <span class="num">${o.hours}</span> ${L('ساعة', 'h')}${o.status === 'pending' ? ' · ' + L('مستني تأكيد', 'to confirm') : ''}</span>`
  : ` <span class="chip" title="${esc(L('اشتغل بعد الشيفت، بس عقده مفيهوش وقت إضافي فمش بيتحسب', 'Worked late, but overtime is not in their contract so it is not paid'))}">${L('اشتغل متأخر', 'Worked late')} <span class="num">${o.minutes}</span> ${L('دقيقة', 'min')} · ${L('مش وقت إضافي حسب العقد', 'not paid as overtime by contract')}</span>`;
async function dayBoard(el, all) {
  const day = (location.hash.match(/day=([\d-]+)/) || [])[1] || todayISO();
  const j = await get('attDay', { day });
  const cnt = s => j.people.filter(p => p.state === s).length;
  el.innerHTML = `<div class="row sb" style="margin-bottom:14px"><input type="date" class="i" id="day" value="${day}" style="width:auto"><div class="row">${['present', 'late', 'absent', 'not_yet', 'leave'].map(s => `<span class="chip ${{ present: 'good', late: 'warn', absent: 'bad', leave: 'info' }[s] || ''}">${t(s)} ${cnt(s)}</span>`).join('')}</div></div>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الموظف', 'Employee')}</th><th>${L('الحالة', 'Status')}</th><th>${L('حضور', 'In')}</th><th>${L('انصراف', 'Out')}</th><th>${L('الموقع', 'Site')}</th><th>${L('الصورة', 'Selfie')}</th></tr></thead><tbody>
    ${j.people.map(p => `<tr><td><a href="#/people/${p.id}">${esc(nm(p))}</a> <span class="muted small num">${esc(p.code)}</span></td><td>${chip(p.state)}${p.late_minutes ? ` <span class="small num">+${p.late_minutes}</span>` : ''}${flagChips(p.flags)}${otChip(p.overtime)}</td>
      <td class="num">${fmtTime(p.check_in)}</td><td class="num">${fmtTime(p.check_out)}</td>
      <td>${p.lat ? `<a href="https://maps.google.com/?q=${p.lat},${p.lng}" target="_blank" rel="noopener">${esc(p.site || L('برا المواقع', 'Outside sites'))}${p.distance != null ? ` · <span class="num">${p.distance}</span> ${L('م', 'm')}` : ''}</a>` : '—'}</td>
      <td>${p.has_selfie ? `<a href="api/?a=selfie&id=${p.att_id}" target="_blank"><img src="api/?a=selfie&id=${p.att_id}" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:8px"></a>` : '—'}</td></tr>`).join('') || `<tr><td colspan="6" class="empty">${L('مفيش موظفين', 'No employees')}</td></tr>`}
    </tbody></table></div>`;
  $('#day').onchange = e => location.hash = '#/' + (all ? 'company-attendance' : 'team') + '/day=' + e.target.value;
}

/* ---------- people list ---------- */
App.pages.people = async (el, arg) => {
  if (arg && /^\d+/.test(arg)) return employeeView(el, parseInt(arg, 10), false);
  setTitle(t('m_people'));
  const [j, dj] = await Promise.all([get('employees'), get('departments')]);
  const canEdit = App.me.perms.includes('people.edit');
  // every new person comes through hiring: the CEO adds directly, the setup account adds the CEO, HR only while the loading window is open
  const direct = canEdit && !!App.me.direct_add;
  const addBtn = !canEdit ? '' : direct ? `<button class="btn pri" id="add">${L('موظف جديد', 'New employee')}</button>` : `<a class="btn pri" id="hireLink" href="#/hiring">${L('عين من خلال وظيفة مفتوحة', 'Hire through a job opening')}</a>`;
  el.innerHTML = `${App.me.direct_add === 'window' && App.me.loading_until ? `<div class="note info" style="margin-bottom:12px">${L('فترة إدخال الموظفين الحاليين مفتوحة لحد', 'The window for loading existing staff is open until')} <b class="num">${fmtDate(App.me.loading_until)}</b>. ${L('بعدها الناس الجديدة بتيجي من خلال وظيفة مفتوحة.', 'After that, new people join through a job opening.')}</div>` : ''}
    <div class="row sb" style="margin-bottom:14px;flex-wrap:wrap;gap:8px"><div class="row" style="flex-wrap:wrap"><input class="i" id="q" placeholder="${t('search')}" style="width:240px;max-width:100%"><select class="i" id="dep" style="width:auto"><option value="">${L('كل الإدارات', 'All departments')}</option>${dj.departments.map(d => `<option value="${d.id}">${esc(L(d.name_ar, d.name))}</option>`).join('')}</select>
      <select class="i" id="grf" style="width:auto"><option value="">${L('كل الدرجات', 'All grades')}</option>${(App.levels || []).map(l => `<option value="${esc(l.code)}">${esc(l.code)} · ${esc(L(l.title_ar, l.title))}</option>`).join('')}<option value="none">${L('من غير درجة', 'No grade yet')}</option></select>
      <select class="i" id="stf" style="width:auto"><option value="">${L('كل الحالات', 'All statuses')}</option><option value="probation">${t('st_probation')}</option><option value="active">${t('st_active')}</option><option value="unsigned">${L('عقد مش متمضي', 'Contract not signed')}</option>${canEdit ? `<option value="waiting">${L('لسه مدخلش التطبيق', 'Not signed in yet')}</option>` : ''}</select></div>
    ${canEdit ? `<div class="row"><button class="btn ghost" id="deps">${L('الإدارات', 'Departments')}</button>${addBtn}</div>` : ''}</div>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الكود', 'Code')}</th><th>${L('الاسم', 'Name')}</th><th>${L('الوظيفة', 'Title')}</th><th>${L('الدرجة', 'Grade')}</th><th>${L('الإدارة', 'Department')}</th><th>${L('المدير', 'Manager')}</th><th>${L('الحالة', 'Status')}</th><th>${L('العقد', 'Contract')}</th></tr></thead><tbody id="rows"></tbody></table></div>`;
  const draw = () => {
    const q = $('#q').value.trim().toLowerCase(), dep = $('#dep').value, st = $('#stf').value, gr = $('#grf').value;
    const rows = j.employees.filter(e => (!q || [e.code, e.name, e.name_ar, e.title].join(' ').toLowerCase().includes(q)) && (!dep || e.department_id == dep) && (!gr || (gr === 'none' ? !e.level : e.level === gr)) && (!st || (st === 'unsigned' ? !+e.contract_signed : st === 'waiting' ? e.signed_in === false : e.status === st)));
    $('#rows').innerHTML = rows.map(e => `<tr class="click" data-id="${e.id}"><td class="num">${esc(e.code)}</td><td><b>${esc(nm(e))}</b></td><td>${esc(e.title || '')}</td><td class="num">${esc(e.level || '')}</td><td>${esc(L(e.dept_ar, e.dept) || '')}</td><td>${esc(L(e.manager_name_ar, e.manager_name) || '')}</td><td>${chip(e.status)}${e.signed_in === false ? ` <span class="chip warn">${L('لسه مدخلش', 'Not signed in yet')}</span>` : ''}</td><td>${+e.contract_signed ? '<span class="chip good">✓</span>' : `<span class="chip yel">${L('مستني', 'Waiting')}</span>`}</td></tr>`).join('') || `<tr><td colspan="8" class="empty">${L('مفيش نتائج', 'No results')}</td></tr>`;
    $$('tr[data-id]', el).forEach(r => r.onclick = () => location.hash = '#/people/' + r.dataset.id);
  };
  ['q', 'dep', 'stf', 'grf'].forEach(id => $('#' + id).oninput = draw); draw();
  $('#add') && ($('#add').onclick = () => employeeDialog({}, j.employees, dj.departments));
  $('#deps') && ($('#deps').onclick = () => departmentsDialog(dj.departments));
};
function departmentsDialog(deps) {
  const { el, close } = modal({ title: L('الإدارات', 'Departments'), body: `<div class="stack">${deps.length ? '' : `<p class="muted small" style="margin:0">${L('مثلا: العمليات، المبيعات، المالية، الموارد البشرية. اكتب واحدة ودوس حفظ، وهنفتحلك مكان للي بعدها.', 'For example Operations, Sales, Finance, HR. Type one and press Save; a new line opens for the next.')}</p>`}${deps.map(d => `<div class="row"><input class="i" data-id="${d.id}" data-k="name_ar" value="${esc(d.name_ar || '')}" placeholder="عربي" style="flex:1"><input class="i" data-id="${d.id}" data-k="name" value="${esc(d.name)}" placeholder="English" style="flex:1"><span class="chip num">${d.headcount}</span></div>`).join('')}
    <div class="row"><input class="i" id="nda" placeholder="${L('إدارة جديدة بالعربي', 'New department (Arabic)')}" style="flex:1"><input class="i" id="nde" placeholder="English" style="flex:1"></div></div>`, foot: `<button class="btn ghost" data-x>${t('close')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', el).onclick = async () => {
    try {
      for (const d of deps) { const ar = $(`[data-id="${d.id}"][data-k=name_ar]`, el).value, en = $(`[data-id="${d.id}"][data-k=name]`, el).value; if (ar !== (d.name_ar || '') || en !== d.name) await api('departmentSave', { id: d.id, name: en, name_ar: ar }); }
      const added = !!($('#nde', el).value || $('#nda', el).value);
      if (added) await api('departmentSave', { name: $('#nde', el).value || $('#nda', el).value, name_ar: $('#nda', el).value });
      close(); await App.go();
      if (added) { toast(L('اتضافت. تقدر تضيف اللي بعدها.', 'Added. You can add the next one.')); if (!$('.modal')) departmentsDialog((await get('departments')).departments); } // keep going, one after another
    } catch (e) { fail(e); }
  };
}

function employeeDialog(e, people, deps, sites) {
  const pay = App.me.perms.includes('pay.view');
  const opt = (list, val, lab) => list.map(x => `<option value="${x.id}" ${x.id == val ? 'selected' : ''}>${esc(lab(x))}</option>`).join('');
  const mode = App.me.direct_add || '';
  const setupOnly = !e.id && mode === 'setup'; // the setup account adds the CEO and nobody else
  const askWhy = !e.id && mode === 'ceo' && !App.me.loading_until; // the CEO skipping the hiring cycle says why (written in the audit log and the file history)
  const { el, close } = modal({ title: e.id ? L('تعديل بيانات ', 'Edit ') + esc(nm(e)) : L('موظف جديد', 'New employee'), wide: true, body: `${askWhy ? `<div class="note info" style="margin-bottom:12px">${L('الناس الجديدة عادة بتيجي من خلال وظيفة مفتوحة ومرشح وافق على العرض. انت كمدير تنفيذي تقدر تضيف حد مباشرة: اكتب السبب باختصار، وهيتسجل في ملفه.', 'New people normally come through a job opening and a candidate who accepted the offer. As CEO you can add someone directly: write a short reason, and it is kept on their file.')}</div>
    <label class="f" style="margin-bottom:12px">${L('ليه بيتضاف مباشرة من غير وظيفة مفتوحة؟', 'Why is this person added directly, without a job opening?')}<input class="i" name="direct_reason" maxlength="300" placeholder="${L('مثلا: شريك مؤسس، أو نقل من شركة شقيقة', 'For example: a cofounder, or a move from a sister company')}"></label>` : ''}<div class="form two">
    <label class="f">${L('كود الموظف', 'Employee code')}<input class="i num" name="code" value="${esc(e.code || '')}" placeholder="${L('بيتعمل لوحده', 'Made automatically')}"></label>
    <label class="f">${L('الدور في النظام', 'System role')}<select class="i" name="role">${(setupOnly ? ['ceo'] : roleKeys().filter(r => r !== 'legal' || e.role === 'legal')).map(r => `<option value="${esc(r)}" ${e.role === r ? 'selected' : ''}>${esc(roleName(r))}</option>`).join('')}</select></label>
    <label class="f">${L('الاسم بالعربي', 'Name (Arabic)')}<input class="i" name="name_ar" value="${esc(e.name_ar || '')}"></label><label class="f">${L('الاسم بالإنجليزي', 'Name (English)')}<input class="i" name="name" value="${esc(e.name || '')}"></label>
    <label class="f full">${L('الوظيفة في الهيكل (بتملا المسمى والدرجة ونظام العمل والخطة)', 'Job in the structure (fills title, grade, work pattern and plan)')}<select class="i" name="job_key"><option value=""></option>${(App.tracks || []).map(tr => `<optgroup label="${esc(L(tr.label_ar, tr.label))}">${(App.jobs || []).filter(x => x.track === tr.key).map(x => `<option value="${x.key}" ${e.job_key === x.key ? 'selected' : ''}>${esc(L(x.title_ar, x.title))} · ${x.grade}</option>`).join('')}</optgroup>`).join('')}</select></label>
    <label class="f">${L('المسمى الوظيفي', 'Job title')}<input class="i" name="title" value="${esc(e.title || '')}"></label>
    <label class="f">${L('الدرجة', 'Grade')}<select class="i" name="level"><option value=""></option>${(App.levels || []).map(l => `<option value="${l.code}" ${e.level === l.code ? 'selected' : ''}>${l.code} · ${esc(L(l.title_ar, l.title))}</option>`).join('')}</select></label>
    <label class="f">${L('نظام العمل', 'Work pattern')}<select class="i" name="schedule"><option value=""></option>${Object.entries(App.schedules || {}).map(([k, v]) => `<option value="${k}" ${e.schedule === k ? 'selected' : ''}>${esc(L(v.label_ar, v.label))}</option>`).join('')}</select></label>
    <label class="check" style="align-self:end"><input type="checkbox" name="on_call" ${+e.on_call ? 'checked' : ''}> ${L('متاح للطوارئ يوم الإجازة (مش مدفوع)', 'On call on the day off (unpaid)')}</label>
    <label class="check" style="align-self:end"><input type="checkbox" name="track_attendance" ${e.track_attendance === undefined || +e.track_attendance ? 'checked' : ''}> ${L('بيسجل حضور من التطبيق (لو اتشال مش هيتحسب عليه غياب)', 'Checks in with the app (untick and they are never marked absent)')}</label>
    <label class="f">${L('الإدارة', 'Department')}<select class="i" name="department_id"><option value=""></option>${opt(deps, e.department_id, d => L(d.name_ar, d.name))}</select></label>
    <label class="f">${L('المدير المباشر', 'Line manager')}<select class="i" name="manager_id"><option value=""></option>${opt(people.filter(p => p.id != e.id), e.manager_id, p => nm(p) + ' · ' + p.code + (p.level ? ' · ' + p.level : ''))}</select><span id="gradeWarn" class="gwarn"></span></label>
    <label class="f">${L('تاريخ التعيين', 'Hire date')}<input class="i" type="date" name="hire_date" value="${esc(e.hire_date || todayISO())}"></label>
    <label class="f">${L('فترة الاختبار (شهور)', 'Probation (months)')}<input class="i" type="number" min="0" max="6" name="probation_months" value="${esc(e.probation_months ?? 3)}"></label>
    <label class="f">${L('نوع التعاقد', 'Contract type')}<select class="i" name="contract_type">${[['full_time', 'دوام كامل', 'Full time'], ['part_time', 'دوام جزئي', 'Part time'], ['temporary', 'مؤقت', 'Temporary']].map(([k, a, b]) => `<option value="${k}" ${e.contract_type === k ? 'selected' : ''}>${L(a, b)}</option>`).join('')}</select></label>
    ${!e.id || ['hr', 'ceo'].includes(App.me.role) ? `<label class="f">${L('الموبايل الأساسي', 'Primary mobile')}<input class="i num" dir="ltr" inputmode="tel" name="mobile" value="${esc(e.mobile || '')}" placeholder="01012345678"></label>` : ''}${e.id ? '' : `<label class="f">${L('الإيميل الشخصي (الترحيب وأول خطوات بيتبعتوا عليه)', 'Personal email (the welcome and first steps go here)')}<input class="i" dir="ltr" type="email" name="personal_email" autocomplete="off" placeholder="name@gmail.com"></label>`}${e.id ? workEmailField(e.email) : `<div class="we-wrap"><label class="check we-need"><input type="checkbox" name="work_email" checked> ${L('ياخد إيميل شغل (بيستخدم صندوق مدفوع)', 'Gets a work email (uses one paid mailbox)')}</label>${workEmailField('')}</div>`}
    <label class="f">${L('الرقم القومي', 'National ID')}<input class="i num" name="national_id" value="${esc(e.national_id || '')}"></label><label class="f">${L('تاريخ الميلاد', 'Birth date')}<input class="i" type="date" name="birth_date" value="${esc(e.birth_date || '')}"></label>
    <label class="f full">${L('العنوان', 'Address')}<input class="i" name="address" value="${esc(e.address || '')}"></label>
    <label class="f">${L('بداية الشيفت', 'Shift start')}<input class="i" type="time" name="shift_start" value="${esc(e.shift_start || '09:00')}"></label><label class="f">${L('نهاية الشيفت', 'Shift end')}<input class="i" type="time" name="shift_end" value="${esc(e.shift_end || '17:00')}"></label>
    ${pay ? `<label class="f">${L('الأجر الأساسي', 'Basic pay')}<input class="i num" type="number" name="basic" value="${esc(e.basic ?? '')}"></label><label class="f">${L('البدلات', 'Allowances')}<input class="i num" type="number" name="allowances" value="${esc(e.allowances ?? '')}"></label>
      <label class="f">${L('الأجر التأميني', 'Insured wage')}<input class="i num" type="number" name="insured_wage" value="${esc(e.insured_wage ?? '')}"></label><label class="f">${L('الحساب البنكي', 'Bank account')}<input class="i num" name="bank_account" value="${esc(e.bank_account || '')}"></label>` : ''}
    ${['hr', 'ceo'].includes(App.me.role) && e.id != App.me.id ? `<div class="full" style="border-top:1px solid var(--line, #e5e7eb);padding-top:10px"><label class="check"><input type="checkbox" name="overtime_eligible" ${+e.overtime_eligible ? 'checked' : ''}> ${L('العقد فيه وقت إضافي (بيتسجل أوتوماتيك من الانصراف بعد الشيفت)', 'Overtime is in the contract (recorded automatically from check outs after the shift)')}</label>
      <div class="form two" style="margin-top:6px"><label class="f">${L('نسبة الوقت الإضافي نهارا (فاضي = نسبة الشركة)', 'Overtime rate, day (empty = company rate)')}<input class="i num" type="number" step="0.05" min="1" max="5" name="overtime_rate_day" value="${esc(e.overtime_rate_day ?? '')}" placeholder="1.35"></label>
      <label class="f">${L('نسبة الوقت الإضافي ليلا (فاضي = نسبة الشركة)', 'Overtime rate, night (empty = company rate)')}<input class="i num" type="number" step="0.05" min="1" max="5" name="overtime_rate_night" value="${esc(e.overtime_rate_night ?? '')}" placeholder="1.7"></label></div></div>` : ''}
    <label class="f">${L('رصيد إجازات مرحل', 'Carried over leave')}<input class="i num" type="number" name="carried_leave" value="${esc(e.carried_leave ?? 0)}"></label>
    <div class="stack"><label class="check"><input type="checkbox" name="field_work" ${+e.field_work ? 'checked' : ''}> ${L('عمل ميداني (الحضور من أي مكان)', 'Field work (check in anywhere)')}</label><label class="check"><input type="checkbox" name="disability" ${+e.disability ? 'checked' : ''}> ${L('من ذوي الإعاقة (45 يوم إجازة)', 'Disability (45 days leave)')}</label></div>
  </div>${pay && e.id != App.me.id ? `<h4 style="margin:16px 0 4px">${L('العمولة والمكافأة ومؤشرات الأداء الخاصة بيه', 'Their own commission, bonus and KPIs')}</h4>
    <label class="check"><input type="checkbox" id="ownPlan" ${e.custom_plan ? 'checked' : ''}> ${L('خطة خاصة بالموظف ده (لو مش متعلم بياخد خطة الوظيفة)', 'A plan just for this person (unticked: the job\'s template)')}</label>
    <div id="planBox" style="margin-top:8px"></div>` : ''}`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  // a line manager should sit above the person on the grade scale: a warning while typing, never a block
  const gWarn = () => { const box = $('#gradeWarn', el); if (!box) return;
    const lv = $('[name=level]', el).value, m = people.find(p => p.id == $('[name=manager_id]', el).value);
    const w = gradeWarnText(lv, m); box.innerHTML = w ? `<span class="chip warn" style="white-space:normal">${esc(w)}</span>` : ''; };
  ['level', 'manager_id', 'job_key'].forEach(n => $(`[name=${n}]`, el).addEventListener('change', () => setTimeout(gWarn, 0))); gWarn();
  // the CEO is not on probation and does not check in with the app
  $('[name=role]', el).addEventListener('change', ev => { if (ev.target.value === 'ceo' && !e.id) { $('[name=track_attendance]', el).checked = false; $('[name=probation_months]', el).value = 0; } });
  if (setupOnly) $('[name=role]', el).dispatchEvent(new Event('change'));
  wireWorkEmail(el, e.id);
  // a new person: "Gets a work email" is on by default; unticked, the address field goes away and no paid mailbox is used
  const weNeed = $('[name=work_email]', el);
  if (weNeed) { const fld = $('.we-field', el); weNeed.onchange = () => { fld.hidden = !weNeed.checked; if (!weNeed.checked) { $('[name=email_local]', fld).value = ''; $('[name=email]', fld).value = ''; fld.dataset.bad = ''; $('.we-st', fld).textContent = ''; } }; }
  // a job from the ladder fills title, grade, work pattern, on call and (unless a plan of their own is set) the plan template
  const lockPlan = () => { const own = $('#ownPlan', el).checked; $$('#planBox input, #planBox select, #planBox button', el).forEach(i => i.disabled = !own); $('#planBox', el).style.opacity = own ? 1 : .6; };
  const drawPlan = async plan => { const box = $('#planBox', el); if (!box) return; await ensureMetrics(); box.innerHTML = planEditor(plan || {}); bindPlanEditor(box); lockPlan(); };
  const tplFor = async k => k ? (await get('planTemplate', { job_key: k })).plan : { commission: {}, kpis: [] };
  $('[name=job_key]', el).onchange = async ev => { const x = (App.jobs || []).find(j => j.key === ev.target.value); if (!x) return;
    $('[name=title]', el).value = x.title; $('[name=level]', el).value = x.grade || ''; $('[name=schedule]', el).value = x.schedule || ''; $('[name=on_call]', el).checked = !!x.on_call;
    if ($('#planBox', el) && !$('#ownPlan', el).checked) drawPlan(await tplFor(x.key)); };
  if ($('#planBox', el)) { (async () => drawPlan(e.plan || await tplFor(e.job_key)))(); $('#ownPlan', el).onchange = lockPlan; }
  $('[data-go]', el).onclick = async (ev) => {
    if (!workEmailOk(el)) return;
    busy(ev.target, true);
    try {
      const f = formData(el); delete f.email_local; delete f.basis; delete f.new_rate; delete f.new_months; delete f.portfolio_rate; delete f.bonus_pct; delete f.kkey; delete f.kw;
      const reason = (f.direct_reason || '').trim(); delete f.direct_reason;
      // a new person with an address typed: the mailbox is made on the mail server right after the save (not just written down)
      const wantMail = 'work_email' in f ? +f.work_email : null; delete f.work_email;
      const newLocal = wantMail && f.email ? f.email.split('@')[0] : ''; if (wantMail !== null) delete f.email;
      if (askWhy && !reason) { busy(ev.target, false); $('[name=direct_reason]', el).focus(); return toast(errMsg('missing_reason'), true); }
      if ($('#planBox', el)) f.pay_plan = $('#ownPlan', el).checked ? readPlan(el) : null;
      const r = await api('employeeSave', Object.assign({ id: e.id || 0, employee: f }, reason ? { reason } : {}, wantMail !== null ? { work_email: wantMail } : {})); close();
      let mail = null;
      if (newLocal) { try { mail = await api('mailboxCreate', { employee_id: r.id, local: newLocal }); } catch (er) { mail = { error: er && er.code ? er.code : 'mailcow_unreachable', address: newLocal + '@' + App.mailDomain }; } }
      const newCode = r.code || f.code;
      if (r.grade_warnings && r.grade_warnings.length) setTimeout(() => toast(gradeWarnings(r.grade_warnings), true), 400);
      // open the person's page first, then show the codes (a page change closes open windows)
      if (location.hash !== '#/people/' + r.id) { location.hash = '#/people/' + r.id; await new Promise(res => setTimeout(res, 50)); } else await App.go();
      if (r.activation_code) showActivation(newCode, r.activation_code, Object.assign({}, f, { id: r.id }, mail ? { mail } : {})); else toast(L('اتحفظ', 'Saved'));
    } catch (er) { fail(er); busy(ev.target, false); }
  };
}
/** The warning when a line manager does not sit above the person on the grade scale ('' when fine or unknown). */
function gradeRankOf(code) { const i = (App.levels || []).findIndex(l => l.code === code); return i < 0 ? 0 : i + 1; }
function gradeWarnText(level, manager) {
  const r = gradeRankOf(level), mr = manager ? gradeRankOf(manager.level) : 0;
  if (!r || !mr || mr > r) return '';
  return L(`المدير المباشر (${manager.level}) في درجة ${mr === r ? 'مساوية لـ' : 'أقل من'} ${level}. عادة المدير بيكون في درجة أعلى. تقدر تحفظ عادي.`, `The line manager (${manager.level}) is on ${mr === r ? 'the same grade as' : 'a lower grade than'} ${level}. A manager normally sits above their team. You can still save.`);
}
function gradeWarnings(list) {
  return list.slice(0, 3).map(w => L(`${nm(w.manager)} (${w.manager.grade}) مش في درجة أعلى من ${nm(w.person)} (${w.person.grade})`, `${nm(w.manager)} (${w.manager.grade}) is not above ${nm(w.person)} (${w.person.grade}) on the grade scale`)).join(' · ') + (list.length > 3 ? ` +${list.length - 3}` : '') + '. ' + L('ده تنبيه بس، الحفظ تم.', 'This is only a warning; it is saved.');
}
function showActivation(code, act, person) { welcomeDialog(person || { code }, code, act); } // pages-setup.js: codes, welcome message, print, Slack, email

/* ---------- employee file (also "My file") ---------- */
async function employeeView(el, id, self) {
  const j = await get('employee', { id }); const e = j.employee; const p = App.me.perms;
  if (!self) setTitle(nm(e));
  const canEdit = p.includes('people.edit'), canIssue = p.includes('docs.issue');
  const tab = (location.hash.match(/tab=(\w+)/) || [])[1] || 'profile';
  const kv = rows => `<table class="tbl">${rows.filter(r => r[1] !== undefined && r[1] !== null && r[1] !== '').map(r => `<tr><th style="width:38%">${r[0]}</th><td>${r[1]}</td></tr>`).join('')}</table>`;
  const lv = j.leave;
  const tabs = [['profile', L('البيانات', 'Profile')], ['documents', L('المستندات', 'Documents')], ['requests', L('الطلبات', 'Requests')], ['attendance', L('الحضور', 'Attendance')], ['checklists', L('المهام', 'Checklists')], ['policies', t('m_pol')]];
  // discipline is for the person, their managers, HR and the CEO (finance and IT admin open files but not warnings)
  if (self || ['hr', 'ceo'].includes(App.me.role) || +e.manager_id === +App.me.id || !(App.me.perms || []).includes('people.view')) tabs.push(['warnings', L('الإنذارات', 'Warnings')]);
  el.innerHTML = `${!self ? `<a class="btn ghost sm" href="#/people">← ${t('back')}</a>` : ''}
    <div class="card" style="margin-top:${self ? 0 : 12}px"><div class="row sb"><div class="row"><div class="avatar lg">${esc(initials(e))}</div><div><h2>${esc(nm(e))}</h2><div class="muted">${esc(e.title || '')} · <span class="num">${esc(e.code)}</span> · ${esc(roleName(e.role))}</div>
      <div class="row" style="margin-top:6px">${chip(e.status)}${+e.contract_signed ? `<span class="chip good">${L('العقد متمضي', 'Contract signed')}</span>` : `<span class="chip yel">${L('العقد مستني التوقيع', 'Contract waiting for signature')}</span>`}${e.status === 'probation' && e.probation_end ? `<span class="chip warn">${L('الاختبار لحد', 'Probation until')} ${fmtDate(e.probation_end)}</span>` : ''}${e.left_at ? `<span class="chip bad">${L('آخر يوم', 'Last day')} ${fmtDate(e.left_at)}</span>` : ''}</div></div></div>
      <div class="row" style="flex-wrap:wrap"><a class="btn pri" href="#/mymonth/${todayISO().slice(0, 7)}${self ? '' : '/' + e.id}">★ ${self ? t('m_mymonth') : L('شغله بالتفصيل', 'Their work')}</a>
        ${p.includes('pay.view') && !self ? `<button class="btn ghost" id="plan">${L('خطة المرتب والمكافأة', 'Pay plan')}</button>` : ''}${self ? `<button class="btn ghost" id="pin">${L('تغيير الرقم السري', 'Change password')}</button><button class="btn ghost" id="myContact">${L('تعديل بيانات التواصل', 'Update my contact details')}</button>` : ''}${securityButtons(e, self)}
        ${canEdit && !self ? `<button class="btn ghost" id="edit">${t('edit')}</button>${['ceo', 'hr', 'finance', 'admin'].includes(e.role) && App.me.role !== 'ceo' ? '' : `<button class="btn ${e.signed_in === false ? 'pri' : 'ghost'}" id="act">${e.signed_in === false ? L('رسالة الترحيب والأكواد', 'Welcome message and codes') : L('كود تفعيل جديد', 'New activation code')}</button>`}${e.status !== 'left' ? `<button class="btn bad" id="off">${L('إنهاء الخدمة', 'Offboard')}</button>` : ''}` : ''}
        ${canIssue && !self ? `<button class="btn pri" id="doc">${L('إصدار مستند', 'Issue document')}</button>` : ''}</div></div></div>
    <div class="tabs" style="margin-top:16px">${tabs.map(([k, l]) => `<button class="${tab === k ? 'on' : ''}" data-tab="${k}">${l}</button>`).join('')}</div>
    <div id="tabBody"></div>`;
  const body = $('#tabBody');
  const draw = (k) => {
    if (k === 'profile') body.innerHTML = `<div class="grid g2"><div class="card"><h3>${L('الوظيفة', 'Job')}</h3>${kv([[L('الإدارة', 'Department'), esc(L(e.dept_ar, e.dept) || '')], ...(e.level ? [[L('المستوى', 'Level'), esc(e.level + ' · ' + L((App.levels.find(l => l.code === e.level) || {}).title_ar || '', (App.levels.find(l => l.code === e.level) || {}).title || ''))]] : []), ...(e.job_key && jobOf(e.job_key) ? [[L('المسار', 'Ladder'), esc(L((trackOf(jobOf(e.job_key).track) || {}).label_ar || '', (trackOf(jobOf(e.job_key).track) || {}).label || '')) + ` · <a href="#/ladder">${L('شوف السلم', 'See the ladder')}</a>`]] : []), ...(e.schedule && App.schedules[e.schedule] ? [[L('نظام العمل', 'Work pattern'), esc(L(App.schedules[e.schedule].label_ar, App.schedules[e.schedule].label)) + (+e.on_call ? ' · ' + L('متاح للطوارئ', 'on call') : '')]] : []), [L('المدير المباشر', 'Line manager'), e.manager ? `<a href="#/people/${e.manager.id}">${esc(nm(e.manager))}</a>` : ''], [L('تاريخ التعيين', 'Hire date'), fmtDate(e.hire_date)], [L('الشيفت', 'Shift'), `<span class="num">${esc(e.shift_start)} – ${esc(e.shift_end)}</span>`], [L('عمل ميداني', 'Field work'), +e.field_work ? '✓' : ''], [L('وقت إضافي في العقد', 'Overtime in contract'), e.overtime_eligible === undefined ? '' : +e.overtime_eligible ? L('أيوه، بيتسجل أوتوماتيك', 'Yes, recorded automatically') + (e.overtime_rate_day || e.overtime_rate_night ? ` · <span class="num">${esc(e.overtime_rate_day || '')}${e.overtime_rate_night ? ' / ' + esc(e.overtime_rate_night) : ''}</span>` : '') : L('لأ', 'No')], [L('المرؤوسين', 'Direct reports'), j.reports.map(r => `<a href="#/people/${r.id}">${esc(nm(r))}</a>`).join('، ')]])}</div>
      <div class="card"><h3>${L('رصيد الإجازات', 'Leave')}</h3><div class="grid g3"><div class="stat"><span class="v num">${lv.remaining}</span><span class="l">${L('متبقي', 'Remaining')}</span></div><div class="stat"><span class="v num">${lv.used}</span><span class="l">${L('مستخدم', 'Used')}</span></div><div class="stat"><span class="v num">${lv.entitlement}</span><span class="l">${L('الاستحقاق', 'Entitlement')}</span></div></div><div class="muted small" style="margin-top:8px">${L('مرضي', 'Sick')} ${lv.sick_used} · ${L('عارضة', 'Casual')} ${lv.casual_used}/${lv.casual_limit} · ${L('مدة الخدمة', 'Service')} ${lv.months_of_service} ${L('شهر', 'months')}</div></div>
      <div class="card"><h3>${L('بيانات شخصية', 'Personal')}</h3>${kv([[L('الرقم القومي', 'National ID'), e.national_id ? `<span class="num">${esc(e.national_id)}</span>` : ''], [L('تاريخ الميلاد', 'Birth date'), fmtDate(e.birth_date)], ])}<div id="pendingEmail"></div></div>
      <div class="card" id="contactsBox"></div>
      ${self ? `<div class="card" id="notifBox"></div>` : ''}${(self || canEdit) ? `<div class="card" id="chgBox"></div>` : ''}${j.history ? fileHistory(j.history) : ''}
      ${e.plan ? `<div class="card"><h3>${L('خطة العمولة والمكافأة', 'Commission and bonus plan')} ${e.custom_plan ? `<span class="chip info">${L('خاصة', 'Own plan')}</span>` : `<span class="chip">${L('خطة الوظيفة', 'Job template')}</span>`}</h3><p class="small">${planSentence(e.plan)}</p>
        ${e.plan.kpis.length ? `<div class="small">${L('المؤشرات', 'KPIs')}: ${e.plan.kpis.map(k => `${esc(k.key)} <b>${k.weight}%</b>`).join(' · ')}</div>` : ''}</div>` : ''}
      ${e.basic !== undefined ? `<div class="card"><h3>${L('الأجر', 'Pay')} <span class="chip">${L('سري', 'Confidential')}</span></h3>${kv([[L('الأساسي', 'Basic'), `<span class="num">${money(e.basic)}</span> ${t('egp')}`], [L('البدلات', 'Allowances'), `<span class="num">${money(e.allowances)}</span> ${t('egp')}`], [L('الإجمالي', 'Total'), `<b class="num">${money(+e.basic + +e.allowances)}</b> ${t('egp')}`], [L('الأجر التأميني', 'Insured wage'), `<span class="num">${money(e.insured_wage)}</span>`], [L('الحساب البنكي', 'Bank account'), `<span class="num">${esc(e.bank_account || '')}</span>`]])}</div>` : ''}</div>`;
    if (k === 'documents') body.innerHTML = `<div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الرقم', 'Number')}</th><th>${L('المستند', 'Document')}</th><th>${L('الحالة', 'Status')}</th><th>${L('اتصدر', 'Issued')}</th></tr></thead><tbody>${j.documents.map(d => `<tr class="click" data-href="#/documents/${d.id}"><td class="num">${esc(d.number)}${d.revision > 1 ? ' · R' + d.revision : ''}</td><td>${esc(d.title)}</td><td>${chip(d.status)}</td><td class="small">${fmtDate(d.issued_at)}</td></tr>`).join('') || `<tr><td colspan="4" class="empty">${L('مفيش مستندات', 'No documents')}</td></tr>`}</tbody></table></div>`;
    if (k === 'documents') $$('tr[data-href]', body).forEach(tr => tr.onclick = () => location.hash = tr.dataset.href);
    if (k === 'requests') body.innerHTML = `<div class="stack">${j.requests.map(r => { r.data = typeof r.data === 'string' ? JSON.parse(r.data) : r.data; return `<div class="card"><div class="row sb"><div class="row"><span class="chip navy">${t('rt_' + r.type)}</span>${chip(r.status)}</div><span class="muted small">${fmtDT(r.created_at)}</span></div><div style="margin-top:8px">${reqSummary(r)}</div></div>`; }).join('') || `<div class="card empty">${L('مفيش طلبات', 'No requests')}</div>`}</div>`;
    if (k === 'attendance') { const s = j.attendance.summary; body.innerHTML = `<div class="grid g4" style="margin-bottom:14px"><div class="card stat"><span class="v num">${s.present}</span><span class="l">${t('present')}</span></div><div class="card stat"><span class="v num">${s.late}</span><span class="l">${t('late')}</span></div><div class="card stat"><span class="v num">${s.absent}</span><span class="l">${t('absent')}</span></div><div class="card stat"><span class="v num">${s.rate}%</span><span class="l">${L('الالتزام', 'Rate')}</span></div></div><div class="card">${calendar(j.attendance.days)}</div>`; }
    if (k === 'checklists') {
      const groups = { onboarding: L('بداية العمل', 'Onboarding'), offboarding: L('إنهاء الخدمة', 'Offboarding') };
      body.innerHTML = Object.entries(groups).map(([g, gl]) => { const items = j.checklists.filter(c => c.kind === g); if (!items.length) return ''; const done = items.filter(c => c.done_at).length;
        return `<div class="card" style="margin-bottom:14px"><h3>${gl}<span class="sp"></span><span class="chip num">${done}/${items.length}</span></h3>${items.map(c => `<label class="li" style="cursor:pointer"><input type="checkbox" data-cl="${c.id}" ${c.done_at ? 'checked' : ''}><div class="grow"><div class="t" style="${c.done_at ? 'text-decoration:line-through;color:var(--muted)' : ''}">${esc(bi(c.item))}</div><div class="s">${ownerLabel(c.owner_role)} · ${L('موعد', 'due')} ${fmtDate(c.due)}${c.done_at ? ' · ✓ ' + fmtDate(c.done_at) : ''}</div></div></label>`).join('')}</div>`; }).join('') || `<div class="card empty">${L('مفيش مهام', 'No checklists')}</div>`;
      $$('[data-cl]', body).forEach(cb => cb.onchange = async () => { try { await api('checklistToggle', { id: cb.dataset.cl }); employeeView(el, id, self); } catch (er) { fail(er); cb.checked = !cb.checked; } });
    }
    if (k === 'warnings') { body.innerHTML = '<div class="empty">…</div>'; warningsBlock(body, e).catch(er => body.innerHTML = `<div class="card empty">${esc(errMsg(er.code))}</div>`); }
    if (k === 'policies') body.innerHTML = `<div class="card">${j.policies.map(pl => `<div class="li"><div class="grow"><b>${esc(L(pl.title_ar, pl.title))}</b> <span class="muted small">v${pl.version}</span></div>${pl.acked ? `<span class="chip good">✓ ${fmtDate(pl.acked)}</span>` : `<span class="chip bad">${L('لسه', 'Not yet')}</span>`}</div>`).join('')}</div>`;
    if (k === 'profile') profileExtras(el, e, self, canEdit).catch(() => {});
    if (k === 'profile' && typeof contactsCardInto === 'function') contactsCardInto($('#contactsBox', el), e, self).catch(() => { const b = $('#contactsBox', el); if (b) b.remove(); });
  };
  $$('[data-tab]', el).forEach(b => b.onclick = () => { $$('[data-tab]', el).forEach(x => x.classList.toggle('on', x === b)); draw(b.dataset.tab); });
  draw(tab);
  $('#pin') && ($('#pin').onclick = () => { const { el: m, close } = modal({ title: L('تغيير الرقم السري', 'Change password'), body: `<div class="form"><label class="f">${L('الرقم السري الحالي', 'Current password')}<input class="i" type="password" name="old"></label><label class="f">${t('newPin')}<input class="i" type="password" name="pin"></label></div>`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` }); $('[data-go]', m).onclick = async () => { try { await api('changePin', formData(m)); close(); toast(L('اتغير', 'Changed')); } catch (er) { fail(er); } }; });
  $('#edit') && ($('#edit').onclick = async () => { const [pj, dj] = await Promise.all([get('employees'), get('departments')]); const full = pj.employees.find(x => x.id == e.id) || e; employeeDialog(full, pj.employees, dj.departments); });
  $('#act') && ($('#act').onclick = async () => { if (!await confirmBox(e.signed_in === false ? L('هنعمل كود تفعيل جديد (القديم هيبطل) ونوريك رسالة الترحيب. تكمل؟', 'We make a fresh activation code (the old one stops working) and show you the welcome message. Continue?') : L('كود تفعيل جديد هيلغي الرقم السري الحالي للموظف. تكمل؟', "A new activation code cancels the employee's current password. Continue?"))) return; try { const r = await api('employeeActivation', { id: e.id }); if (r.sent_to_slack) toast(L('الكود اتبعت للموظف على سلاك', 'The new code was sent to them on Slack')); else showActivation(e.code, r.activation_code, e); } catch (er) { fail(er); } });
  $('#off') && ($('#off').onclick = () => { const { el: m, close } = modal({ title: L('إنهاء خدمة ', 'Offboard ') + esc(nm(e)), body: `<div class="form"><label class="f">${L('آخر يوم عمل', 'Last working day')}<input class="i" type="date" name="last_day" value="${todayISO()}"></label><label class="f">${L('السبب', 'Reason')}<textarea class="i" name="reason"></textarea></label><p class="muted small">${L('هيتعمل قائمة مهام إنهاء الخدمة: استرجاع العهد، قفل الحسابات في النظامين، استمارة 6، المخالصة.', 'An offboarding checklist is created: custody, closing accounts in both systems, Form 6, final settlement.')}</p></div>`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn bad" data-go>${L('ابدأ إنهاء الخدمة', 'Start offboarding')}</button>` }); $('[data-go]', m).onclick = async () => { try { await api('offboard', { id: e.id, ...formData(m) }); close(); location.hash = '#/people/' + e.id + '/tab=checklists'; App.go(); } catch (er) { fail(er); } }; });
  $('#doc') && ($('#doc').onclick = () => issueDocDialog(e));
  $('#plan') && ($('#plan').onclick = () => planDialog(e));
  $('#myContact') && ($('#myContact').onclick = async () => { try { const c = (await get('contacts', { employee_id: e.id })).contacts; contactsDialog(e, c, () => employeeView(el, id, self)); } catch (er) { fail(er); } });
  bindSecurityButtons(e, () => employeeView(el, id, self));
}

/** The file history for HR and the CEO: how the person joined (through hiring, or added directly with the CEO's reason) and what changed since. */
function fileHistory(rows) {
  const how = { hiring: ['انضم من خلال التعيين (عرض اتقبل)', 'Joined through hiring (offer accepted)'], ceo: ['اتضاف مباشرة بواسطة المدير التنفيذي', 'Added directly by the CEO'],
    window: ['اتضاف في فترة إدخال الموظفين الحاليين', 'Added while loading existing staff'], setup: ['اتضاف بحساب الإعداد', 'Added by the setup account'] };
  const act = { candidate_converted: ['اتعمل موظف من ملف المرشح', 'Created from the candidate file'], employee_updated: ['الملف اتعدل', 'File updated'], activation_reset: ['كود تفعيل جديد', 'New activation code'],
    offboarding_started: ['بداية إنهاء الخدمة', 'Offboarding started'], welcome_sent: ['رسالة الترحيب اتبعتت', 'Welcome message sent'], contract_end_set: ['تاريخ نهاية العقد', 'Contract end date set'] };
  const line = r => {
    let d = null; try { d = r.detail ? JSON.parse(r.detail) : null; } catch (x) { d = r.detail; }
    let what = act[r.action] ? L(...act[r.action]) : r.action, extra = '';
    if (r.action === 'employee_created') {
      what = d && how[d.how] ? L(...how[d.how]) : L('اتضاف للنظام', 'Added to the system');
      if (d && d.import) what += ' · ' + L('من ملف', 'from a file');
      if (d && d.reason) extra = `<div class="small">${L('السبب', 'Reason')}: <b>${esc(d.reason)}</b></div>`;
    } else if (r.action === 'employee_updated' && Array.isArray(d) && d.length) extra = `<div class="small muted">${d.map(esc).join(', ')}</div>`;
    return `<div class="li"><div class="grow"><div class="t">${esc(what)}</div>${extra}<div class="s">${fmtDT(r.at)}${r.actor_code ? ' · ' + esc(L(r.actor_name_ar || r.actor_name, r.actor_name || r.actor_name_ar)) : ''}</div></div></div>`;
  };
  return `<div class="card" id="histBox"><h3>${L('تاريخ الملف', 'File history')}</h3>${rows.length ? rows.map(line).join('') : `<div class="muted small">${L('مفيش حاجة متسجلة لسه', 'Nothing recorded yet')}</div>`}</div>`;
}
function ownerLabel(r) { return r === 'employee' ? L('الموظف', 'Employee') : r === 'manager' ? t('step_manager') : DICT['step_' + r] ? t('step_' + r) : roleName(r); }

/* ---------- issue a document ---------- */
async function issueDocDialog(emp) {
  const [tj, pj] = await Promise.all([get('templates'), emp ? Promise.resolve(null) : get('employees')]);
  const extraFor = { contract_change: [['effective_date', L('تاريخ السريان', 'Effective date'), 'date'], ['new_title', L('الوظيفة الجديدة', 'New title')], ['new_basic', L('الأساسي الجديد', 'New basic')], ['new_allowances', L('البدلات الجديدة', 'New allowances')], ['change_reason', L('السبب', 'Reason')]],
    final_settlement: [['last_day', L('آخر يوم', 'Last day'), 'date'], ['settlement_amount', L('مبلغ المخالصة', 'Settlement amount')]] };
  const tpls = tj.templates.filter(x => +x.active);
  const { el, close } = modal({ title: L('إصدار مستند', 'Issue a document'), body: `<div class="form">
    ${emp ? `<div><b>${esc(nm(emp))}</b> <span class="muted num">${esc(emp.code)}</span></div>` : `<label class="f">${L('الموظف', 'Employee')}<select class="i" name="employee_id">${pj.employees.map(p => `<option value="${p.id}">${esc(nm(p))} · ${esc(p.code)}</option>`).join('')}</select></label>`}
    <label class="f">${L('المستند', 'Document')}<select class="i" name="tkey">${tpls.map(x => `<option value="${x.tkey}">${esc(L(x.title_ar, x.title))}</option>`).join('')}</select></label>
    <div id="extra" class="form two"></div>
    <p class="muted small">${L('المستند هيتصدر برقم ويتقفل، ويفضل في حالة "في انتظار النسخة الموقعة" لحد ما تترفع وتتراجع.', 'The document gets a number and is locked, and stays "waiting for signed copy" until it is uploaded and verified.')}</p></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('إصدار', 'Issue')}</button>` });
  const drawExtra = () => { const k = $('[name=tkey]', el).value; const isLetter = k.startsWith('letter_'); const f = (extraFor[k] || []).concat(isLetter ? [['addressed_to', L('موجه إلى', 'Addressed to')]] : []);
    $('#extra', el).innerHTML = f.map(([n, l, ty]) => `<label class="f">${l}<input class="i" data-v="${n}" type="${ty || 'text'}"></label>`).join(''); };
  $('[name=tkey]', el).onchange = drawExtra; drawExtra();
  $('[data-go]', el).onclick = async (ev) => {
    const vars = {}; $$('[data-v]', el).forEach(i => vars[i.dataset.v] = i.value);
    busy(ev.target, true);
    try { const r = await api('docIssue', { tkey: $('[name=tkey]', el).value, employee_id: emp ? emp.id : $('[name=employee_id]', el).value, vars }); close(); location.hash = '#/documents/' + r.id; } catch (er) { fail(er); busy(ev.target, false); }
  };
}

/* ---------- org chart ---------- */
App.pages.org = async (el, arg) => {
  setTitle(t('m_org'));
  const j = await get('org');
  const rank = p => gradeRankOf(p.level);
  // siblings: the highest grade first, then by name
  const bySeniority = (a, b) => rank(b) - rank(a) || String(nm(a)).localeCompare(String(nm(b)));
  const kids = id => j.people.filter(p => (p.manager_id || null) == id).sort(bySeniority);
  const roots = j.people.filter(p => !p.manager_id || !j.people.some(x => x.id == p.manager_id)).sort(bySeniority);
  const dir = App.lang === 'ar' ? 'rtl' : 'ltr';
  const gname = code => { const l = (App.levels || []).find(x => x.code === code); return l ? L(l.title_ar, l.title) : ''; };
  const gchip = p => p.level ? `<span class="ograde" title="${esc(gname(p.level))}">${esc(p.level)}</span>` : '';
  const view = arg === 'grades' ? 'grades' : 'lines';
  const tabs = `<div class="oview"><a class="btn sm ${view === 'lines' ? 'pri' : 'ghost'}" href="#/org">${L('حسب المدير المباشر', 'By line manager')}</a><a class="btn sm ${view === 'grades' ? 'pri' : 'ghost'}" href="#/org/grades">${L('حسب الدرجات', 'By grade')}</a>${(App.me.perms || []).includes('settings.manage') ? `<a class="btn sm ghost" href="#/settings/grades">${L('عدل الدرجات', 'Edit the grades')}</a>` : ''}</div>`;
  if (view === 'grades') {
    // one row per grade, the highest at the top: the structure the grades draw
    const bands = [...(App.levels || [])].reverse().map(l => ({ code: l.code, title: L(l.title_ar, l.title), people: j.people.filter(p => p.level === l.code).sort(bySeniority) }));
    const none = j.people.filter(p => !p.level || !gradeRankOf(p.level));
    if (none.length) bands.push({ code: '', title: L('من غير درجة', 'No grade yet'), people: none });
    const pnode = p => `<span class="node" data-go="#/people/${p.id}"><span class="avatar">${esc(initials(p))}</span><span><div class="t">${esc(nm(p))}</div><div class="s">${esc(p.title || '')}${p.dept || p.dept_ar ? ' · ' + esc(L(p.dept_ar, p.dept) || '') : ''}</div></span></span>`;
    el.innerHTML = tabs + `<div class="card"><div class="gbands">${bands.filter(b => b.people.length).map(b => `<div class="gband"><div class="gh"><b class="num">${esc(b.code || '—')}</b><span>${esc(b.title)}</span><span class="num"> · ${b.people.length}</span></div><div class="gp">${b.people.map(pnode).join('')}</div></div>`).join('') || `<div class="empty">${L('مفيش حد لسه', 'Nobody yet')}</div>`}</div></div>`;
    $$('[data-go]', el).forEach(n => n.onclick = () => location.hash = n.dataset.go);
    return;
  }
  // wide screens: a top down chart (the person at the top, their team in a row under them)
  const box = p => `<li><span class="onode" dir="${dir}" data-go="#/people/${p.id}"><span class="avatar">${esc(initials(p))}</span><b>${esc(nm(p))}</b><span class="s">${esc(p.title || '')}</span>${gchip(p)}${p.dept || p.dept_ar ? `<span class="d">${esc(L(p.dept_ar, p.dept) || '')}</span>` : ''}${kids(p.id).length ? `<span class="n">${kids(p.id).length} ${L('في الفريق', 'in the team')}</span>` : ''}</span>${kids(p.id).length ? `<ul>${kids(p.id).map(box).join('')}</ul>` : ''}</li>`;
  // phones: the same tree as an indented list
  const node = p => `<li><span class="node" data-go="#/people/${p.id}"><span class="avatar">${esc(initials(p))}</span><span><div class="t">${esc(nm(p))} ${gchip(p)}</div><div class="s">${esc(p.title || '')} · ${esc(L(p.dept_ar, p.dept) || '')}</div></span></span>${kids(p.id).length ? `<ul>${kids(p.id).map(node).join('')}</ul>` : ''}</li>`;
  el.innerHTML = tabs + `<div class="card ochart-wrap"><div class="ochart"><ul>${roots.map(box).join('')}</ul></div></div><div class="card org"><ul>${roots.map(node).join('')}</ul></div>`;
  $$('[data-go]', el).forEach(n => n.onclick = () => location.hash = n.dataset.go);
  const fit = () => { // shrink a wide chart to fit the screen (never below 60%); scroll sideways only past that
    const w = $('.ochart-wrap', el), c = $('.ochart', el); if (!w || !c || !w.offsetParent) return;
    c.style.zoom = 1; const room = w.clientWidth - 32, need = c.scrollWidth;
    c.style.zoom = need > room ? Math.max(0.6, room / need).toFixed(3) : 1;
  };
  fit(); window.addEventListener('resize', fit, { once: true });
};

/* ---------- sites ---------- */
App.pages.sites = async (el) => {
  setTitle(t('m_sites'));
  const j = await get('sites');
  el.innerHTML = `<div class="row sb" style="margin-bottom:14px"><div class="muted">${L('الحضور بيتقبل بس جوه دايرة كل موقع. الموظفين الميدانيين مستثنيين.', 'Check in is accepted only inside each site circle. Field staff are exempt.')}</div><button class="btn pri" id="add">${L('موقع جديد', 'New site')}</button></div>
    <div class="grid g3">${j.sites.map(s => `<div class="card"><div class="row sb"><b>${esc(s.name)}</b>${+s.active ? '<span class="chip good">✓</span>' : `<span class="chip">${L('متوقف', 'Off')}</span>`}</div><div class="muted small num" style="margin:6px 0">${(+s.lat).toFixed(5)}, ${(+s.lng).toFixed(5)} · ${s.radius} ${L('م', 'm')}</div><div class="row"><a class="btn ghost sm" target="_blank" rel="noopener" href="https://maps.google.com/?q=${s.lat},${s.lng}">${L('الخريطة', 'Map')}</a><button class="btn ghost sm" data-edit="${s.id}">${t('edit')}</button></div></div>`).join('')}</div>
    ${j.sites.length ? '' : `<div class="card empty" style="text-align:center;padding:28px"><div style="font-size:30px">📍</div><h3 style="margin:6px 0">${L('لسه مفيش مواقع', 'No sites yet')}</h3><p class="muted" style="max-width:520px;margin:0 auto 12px">${L('ضيف كل مكتب وهب ومخزن. أسهل طريقة: اقف في المكان ودوس "استخدم موقعي الحالي"، أو انسخ الإحداثيات من جوجل ماب.', 'Add each office, hub and warehouse. The easiest way: stand at the place and press "Use my current location", or copy the coordinates from Google Maps.')}</p><button class="btn pri" id="add2">${L('ضيف أول موقع', 'Add the first site')}</button></div>`}`;
  const dlg = (s = { radius: 100, active: 1, kind: 'office' }) => {
    const { el: m, close } = modal({ title: s.id ? t('edit') : L('موقع جديد', 'New site'), body: `<div class="form two"><label class="f full">${L('الاسم', 'Name')}<input class="i" name="name" value="${esc(s.name || '')}"></label>
      <label class="f">${L('النوع', 'Type')}<select class="i" name="kind">${[['office', 'مكتب', 'Office'], ['hub', 'هب', 'Hub'], ['warehouse', 'مخزن', 'Warehouse']].map(([k, a, b]) => `<option value="${k}" ${s.kind === k ? 'selected' : ''}>${L(a, b)}</option>`).join('')}</select></label>
      <label class="f">${L('نصف القطر بالمتر', 'Radius (m)')}<input class="i num" type="number" name="radius" value="${s.radius}"></label>
      <p class="muted small full" style="margin:0">${L('من جوجل ماب: دوس ضغطة طويلة على المكان وانسخ الرقمين، والزقهم في خانة Latitude.', 'From Google Maps: long press the place, copy the two numbers and paste them into Latitude.')}</p>
      <label class="f">Latitude<input class="i num" name="lat" value="${s.lat ?? ''}"></label><label class="f">Longitude<input class="i num" name="lng" value="${s.lng ?? ''}"></label>
      <button class="btn ghost full" type="button" id="here">⌖ ${L('استخدم موقعي الحالي', 'Use my current location')}</button><label class="check"><input type="checkbox" name="active" ${+s.active ? 'checked' : ''}> ${L('مفعل', 'Active')}</label></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('#here', m).onclick = () => navigator.geolocation.getCurrentPosition(p => { $('[name=lat]', m).value = p.coords.latitude.toFixed(6); $('[name=lng]', m).value = p.coords.longitude.toFixed(6); }, () => toast(L('مقدرناش نحدد موقعك', 'Could not get your location'), true), { enableHighAccuracy: true });
    $('[name=lat]', m).addEventListener('input', ev => { const mm = /^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/.exec(ev.target.value); if (mm) { ev.target.value = mm[1]; $('[name=lng]', m).value = mm[2]; } });
    $('[data-go]', m).onclick = async () => { try { await api('siteSave', { id: s.id || 0, ...formData(m) }); close(); App.go(); } catch (e) { fail(e); } };
  };
  $('#add').onclick = () => dlg(); $('#add2') && ($('#add2').onclick = () => dlg());
  $$('[data-edit]', el).forEach(b => b.onclick = () => dlg(j.sites.find(s => s.id == b.dataset.edit)));
};

/* ---------- settings ---------- */
App.pages.settings = async (el) => {
  setTitle(t('m_settings'));
  const [j, hj] = await Promise.all([get('settings'), get('holidays')]); const s = j.settings;
  const num = (sec, k, l) => `<label class="f">${l}<input class="i num" type="number" data-sec="${sec}" data-k="${k}" value="${esc(s[sec][k])}"></label>`;
  const txt = (sec, k, l, ty = 'text') => `<label class="f">${l}<input class="i" type="${ty}" data-sec="${sec}" data-k="${k}" value="${esc(s[sec][k] ?? '')}"></label>`;
  el.innerHTML = `<div class="grid g2" id="hireBox" style="margin-bottom:16px"></div><div class="grid g2" id="rulesBox"></div><div class="grid g2" id="apprBox" style="margin-top:16px"></div><div class="grid g2" id="penBox" style="margin-top:16px"></div><div class="grid g2" id="structBox" style="margin-top:16px"></div><div class="sec"><h2>${L('إعدادات تانية', 'Other settings')}</h2></div><div class="grid g2">
    <div class="card"><h3>${L('بيانات الشركة', 'Company')}</h3><div class="form two">${txt('company', 'legal_name_ar', L('الاسم القانوني بالعربي', 'Legal name (Arabic)'))}${txt('company', 'legal_name', L('الاسم القانوني بالإنجليزي', 'Legal name (English)'))}${txt('company', 'commercial_register', L('السجل التجاري', 'Commercial register'))}${txt('company', 'city_ar', L('المدينة', 'City'))}<label class="f full">${L('العنوان', 'Address')}<input class="i" data-sec="company" data-k="address_ar" value="${esc(s.company.address_ar || '')}"></label></div><button class="btn pri" data-save="company" style="margin-top:12px">${t('save')}</button></div>
    <div class="card"><h3>${L('الحضور', 'Attendance')}</h3><div class="form two">${num('attendance', 'remind_before_min', L('تذكير قبل الشيفت (دقيقة)', 'Remind before shift (min)'))}${num('attendance', 'remind_after_min', L('تذكير بعد البداية (دقيقة)', 'Remind after start (min)'))}${num('attendance', 'final_remind_min', L('تذكير أخير وإبلاغ المدير (دقيقة)', 'Final reminder + manager (min)'))}${num('attendance', 'checkout_remind_min', L('تذكير الانصراف (دقيقة)', 'Checkout reminder (min)'))}
      <label class="f full">${L('تاريخ بداية احتساب الحضور (الرئيس التنفيذي بيحدده). قبله مفيش غياب ولا تأخير بيتحسب', 'Go live date for attendance (set by the CEO). Before it no absence or lateness counts')}<input class="i" type="date" data-sec="attendance" data-k="go_live" value="${esc(s.attendance.go_live || '')}" ${App.me.role === 'ceo' ? '' : 'disabled'}>${s.attendance.go_live ? '' : `<span class="chip warn" style="margin-top:6px;white-space:normal">${L('لسه متحددش: مفيش يوم بيتحسب', 'Not set yet: no day counts')}</span>`}</label>
      <label class="check full"><input type="checkbox" data-sec="attendance" data-k="selfie_required" ${s.attendance.selfie_required ? 'checked' : ''}> ${L('صورة شخصية إجبارية عند الحضور', 'Selfie required at check in')}</label>
      <label class="f">${L('رمضان من', 'Ramadan from')}<input class="i" type="date" data-sec="attendance" data-k="ramadan.from" value="${esc(s.attendance.ramadan.from)}"></label><label class="f">${L('رمضان إلى', 'Ramadan to')}<input class="i" type="date" data-sec="attendance" data-k="ramadan.to" value="${esc(s.attendance.ramadan.to)}"></label>
      <label class="f">${L('مواعيد رمضان من', 'Ramadan hours from')}<input class="i" type="time" data-sec="attendance" data-k="ramadan.start" value="${esc(s.attendance.ramadan.start)}"></label><label class="f">${L('إلى', 'to')}<input class="i" type="time" data-sec="attendance" data-k="ramadan.end" value="${esc(s.attendance.ramadan.end)}"></label></div><button class="btn pri" data-save="attendance" style="margin-top:12px">${t('save')}</button></div>
    <div class="card"><h3>${L('فترة الاختبار والمستندات', 'Probation and documents')}</h3><div class="form two">${num('probation', 'months', L('مدة الاختبار (شهور)', 'Probation (months)'))}${num('probation', 'alert_days_before', L('تنبيه قبلها بكام يوم', 'Alert days before'))}</div><button class="btn pri" data-save="probation" style="margin:12px 0">${t('save')}</button>
      <div class="form two">${num('documents', 'remind_owner_days', L('تذكير التوقيع بعد (أيام)', 'Signature reminder after (days)'))}${num('documents', 'remind_manager_days', L('إبلاغ المدير بعد (أيام)', 'Tell manager after (days)'))}</div><button class="btn pri" data-save="documents" style="margin-top:12px">${t('save')}</button></div>
    <div class="card"><h3>${L('العملاء المحتملين', 'Leads')}</h3><div class="form">
      <label class="check"><input type="checkbox" data-sec="crm" data-k="public_form" ${s.crm.public_form ? 'checked' : ''}> ${L('فورم الموقع مفتوح (join.html)', 'Website form is open (join.html)')}</label>
      <label class="check"><input type="checkbox" data-sec="crm" data-k="auto_assign" ${s.crm.auto_assign ? 'checked' : ''}> ${L('وزع العملاء الجداد على البياعين تلقائي (الأقل شغل الأول)', 'Assign new website leads automatically (least busy salesperson first)')}</label>
      ${num('crm', 'stale_days', L('نبه مدير المبيعات عن العملاء اللي محدش لمسهم بعد (أيام)', 'Tell the sales manager about untouched leads after (days)'))}</div>
      <button class="btn pri" data-save="crm" style="margin-top:12px">${t('save')}</button></div>
    <div class="card"><h3>Slack</h3><p class="muted small">${L('كل إشعار في النظام بيوصل كمان رسالة خاصة على Slack للموظف نفسه، بالإيميل بتاع شغله.', 'Every notification in the system also reaches the employee as a direct Slack message, matched by their work email.')}</p>
      ${j.slack_token ? `<div class="chip good">${L('مفتاح Slack متسجل في الإعدادات', 'Slack key is set in config.php')}</div>` : `<div class="chip warn" style="white-space:normal">${L('محتاج مفتاح Slack (slack_token) في config.php على السيرفر', 'Needs a Slack bot key (slack_token) in config.php on the server')}</div>`}
      <div class="form" style="margin-top:10px"><label class="check"><input type="checkbox" data-sec="slack" data-k="enabled" ${s.slack.enabled ? 'checked' : ''}> ${L('ابعت الإشعارات على Slack', 'Send notifications to Slack')}</label></div>
      <div class="row" style="margin-top:12px"><button class="btn pri" data-save="slack">${t('save')}</button>${j.slack_token ? `<button class="btn ghost" id="slackTest">${L('ابعتلي رسالة تجربة', 'Send me a test message')}</button>` : ''}</div></div>
    <div class="card"><h3>${L('مسارات الموافقة', 'Approval chains')}</h3><p class="muted small">${L('الأدوار بالترتيب، مفصولة بفاصلة: manager, hr, finance, ceo', 'Roles in order, comma separated: manager, hr, finance, ceo')}</p><div class="form">${Object.entries(s.chains).map(([k, v]) => `<label class="f">${DICT['rt_' + k] ? t('rt_' + k) : k === 'leave_unpaid' ? L('إجازة بدون أجر', 'Unpaid leave') : k}<input class="i num" data-chain="${k}" value="${esc(v.join(', '))}"></label>`).join('')}</div><button class="btn pri" id="saveChains" style="margin-top:12px">${t('save')}</button></div>
    <div class="card"><h3>${L('الإجازات الرسمية', 'Public holidays')}</h3>${hj.holidays.map(h => `<div class="li"><span class="num">${esc(h.day)}</span><div class="grow">${esc(L(h.name_ar, h.name))}</div><button class="btn bad sm" data-hdel="${h.id}">${t('del')}</button></div>`).join('')}
      <div class="row" style="margin-top:10px"><input class="i" type="date" id="hd" style="width:auto"><input class="i" id="hn" placeholder="${L('اسم الإجازة', 'Holiday name')}" style="flex:1"><button class="btn pri" id="hadd">${t('add')}</button></div></div>
  </div>`;
  $$('[data-save]', el).forEach(b => b.onclick = async () => {
    const sec = b.dataset.save; const v = JSON.parse(JSON.stringify(s[sec]));
    $$(`[data-sec="${sec}"]`, el).forEach(i => { const path = i.dataset.k.split('.'); let o = v; while (path.length > 1) o = o[path.shift()]; o[path[0]] = i.type === 'checkbox' ? i.checked : i.type === 'number' ? +i.value : i.value; });
    try { await api('settingsSave', { key: sec, value: v }); toast(L('اتحفظ', 'Saved')); } catch (e) { fail(e); }
  });
  $('#saveChains').onclick = async () => { const v = {}; $$('[data-chain]', el).forEach(i => v[i.dataset.chain] = i.value.split(',').map(x => x.trim()).filter(Boolean)); try { await api('settingsSave', { key: 'chains', value: v }); toast(L('اتحفظ', 'Saved')); } catch (e) { fail(e); } };
  hireSettings($('#hireBox'), s).catch(fail); rulesSettings($('#rulesBox'), s); penaltiesSettings($('#penBox'), s); structureSettings($('#structBox'), s); approvalRulesCard($('#apprBox')).catch(fail);
  $('#slackTest') && ($('#slackTest').onclick = async () => { try { await api('slackTest', {}); toast(L('اتبعتت. شوف Slack', 'Sent. Check Slack')); } catch (e) { fail(e); } });
  $('#hadd').onclick = async () => { try { await api('holidaySave', { day: $('#hd').value, name_ar: $('#hn').value, name: $('#hn').value }); App.go(); } catch (e) { fail(e); } };
  $$('[data-hdel]', el).forEach(b => b.onclick = async () => { await api('holidayDelete', { id: b.dataset.hdel }).catch(fail); App.go(); });
};

/* ---------- announcements ---------- */
App.pages.announcements = async (el) => {
  setTitle(t('m_ann'));
  const j = await get('announcements');
  el.innerHTML = `<div class="card"><h3>${L('إعلان جديد', 'New announcement')}</h3><p class="muted small">${L('اكتب بالعربي والإنجليزي علشان كل زميل يقراه بلغته. لو كتبت لغة واحدة بس، الكل هيشوفها.', 'Write it in English and Arabic so everyone reads it in their own language. If you write only one, everyone sees that one.')}</p><div class="form"><div class="grid g2"><input class="i" id="at" placeholder="${L('العنوان بالإنجليزي', 'Title in English')}" dir="ltr"><input class="i" id="ata" placeholder="${L('العنوان بالعربي', 'Title in Arabic')}" dir="rtl"></div><div class="grid g2"><textarea class="i" id="ab" placeholder="${L('النص بالإنجليزي', 'Text in English')}" dir="ltr"></textarea><textarea class="i" id="aba" placeholder="${L('النص بالعربي', 'Text in Arabic')}" dir="rtl"></textarea></div><label class="check"><input type="checkbox" id="ap"> ${L('تثبيت في الأعلى', 'Pin to top')}</label><button class="btn pri" id="ago" style="justify-self:start">${L('انشر لكل الموظفين', 'Publish to everyone')}</button></div></div>
    <div class="sec"><h2>${L('الإعلانات', 'Announcements')}</h2></div><div class="card">${j.announcements.map(a => `<div class="li"><div class="grow"><div class="t">${a.pinned ? '📌 ' : ''}${esc(annT(a))}</div><div class="s">${esc(annB(a))}</div><div class="s">${esc(a.author || '')} · ${fmtDate(a.created_at)}</div></div><button class="btn bad sm" data-del="${a.id}">${t('del')}</button></div>`).join('') || `<div class="empty">${L('مفيش', 'None')}</div>`}</div>`;
  $('#ago').onclick = async () => { try { await api('announce', { title: $('#at').value, title_ar: $('#ata').value, body: $('#ab').value, body_ar: $('#aba').value, pinned: $('#ap').checked }); toast(L('اتنشر', 'Published')); App.go(); } catch (e) { fail(e); } };
  $$('[data-del]', el).forEach(b => b.onclick = async () => { if (await confirmBox(L('تحذف الإعلان؟', 'Delete this announcement?'))) { await api('announce', { delete: b.dataset.del }).catch(fail); App.go(); } });
};

/* ---------- audit ---------- */
App.pages.audit = async (el) => {
  setTitle(t('m_audit'));
  // filters live in the address: #/audit/q=...&from=...&to=...&action=...&actor=...
  const F = Object.fromEntries(new URLSearchParams((location.hash.split('/')[2] || '')));
  const j = await get('audit', F);
  const sel = (id, opts, cur, all) => `<select class="i" id="${id}" style="width:auto"><option value="">${all}</option>${opts.map(([v, l]) => `<option value="${esc(v)}" ${String(v) === String(cur || '') ? 'selected' : ''}>${esc(l)}</option>`).join('')}</select>`;
  el.innerHTML = `<div class="card" style="margin-bottom:14px"><div class="row" style="flex-wrap:wrap;gap:10px;align-items:flex-end">
      <label class="f" style="margin:0">${t('search')}<input class="i" id="aq" value="${esc(F.q || '')}" style="width:220px"></label>
      <label class="f" style="margin:0">${L('من', 'From')}<input class="i" type="date" id="afrom" value="${esc(F.from || '')}"></label>
      <label class="f" style="margin:0">${L('لحد', 'To')}<input class="i" type="date" id="ato" value="${esc(F.to || '')}"></label>
      <label class="f" style="margin:0">${L('العملية', 'Action')}${sel('aact', j.actions.map(a => [a, a === 'salary_viewed' ? L('مين شاف المرتبات', 'Who looked at salaries') : a]), F.action, L('كل العمليات', 'All actions'))}</label>
      <label class="f" style="margin:0">${L('الشخص', 'Person')}${sel('awho', j.people.map(p => [p.id, nm(p) + ' · ' + p.code]), F.actor, L('كل الناس', 'Everyone'))}</label>
      <button class="btn pri" id="ago">${L('اعرض', 'Show')}</button><button class="btn ghost" id="aclr">${L('امسح الفلاتر', 'Clear filters')}</button>
      ${j.is_ceo ? `<button class="btn ghost" id="asal">${L('مين شاف المرتبات', 'Who looked at salaries')}</button>` : ''}</div>
    <p class="muted small" style="margin:8px 0 0">${L('سجل ثابت لكل عملية في النظام، محدش يقدر يعدله.', 'A fixed record of every action. Nobody can edit it.')} ${j.is_ceo ? L('سجل مين شاف المرتبات بيظهر ليك انت بس.', 'The record of who looked at salaries is shown to you only.') : ''} <span class="num">${j.rows.length}</span> ${L('سطر', 'rows')}${j.rows.length >= 500 ? ' · ' + L('أول 500 بس، ضيق الفلاتر', 'first 500 only, narrow the filters') : ''}</p></div>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الوقت', 'Time')}</th><th>${L('المستخدم', 'User')}</th><th>${L('العملية', 'Action')}</th><th>${L('على', 'Target')}</th><th>${L('تفاصيل', 'Details')}</th></tr></thead><tbody>
    ${j.rows.map(r => `<tr><td class="small num">${esc(r.at)}</td><td>${esc(r.actor || L('النظام', 'System'))} <span class="muted small num">${esc(r.actor_code || '')}</span></td><td><span class="chip ${r.action === 'salary_viewed' ? 'warn' : ''}">${esc(r.action)}</span></td><td class="num">${esc(r.target || '')}</td><td class="small muted" style="max-width:340px;word-break:break-word">${esc(r.detail || '')}</td></tr>`).join('') || `<tr><td colspan="5" class="empty">${L('مفيش حاجة بالفلاتر دي', 'Nothing matches these filters')}</td></tr>`}</tbody></table></div>`;
  const go = (f) => { const qs = new URLSearchParams(Object.entries(f).filter(([, v]) => v)).toString(); location.hash = '#/audit/' + qs; };
  $('#ago').onclick = () => go({ q: $('#aq').value.trim(), from: $('#afrom').value, to: $('#ato').value, action: $('#aact').value, actor: $('#awho').value });
  $('#aq').onkeydown = e => { if (e.key === 'Enter') $('#ago').click(); };
  $('#aclr').onclick = () => go({});
  $('#asal') && ($('#asal').onclick = () => go({ action: 'salary_viewed' }));
};

/* ---------- roles and access: who can see and do what ---------- */
App.pages.roles = async (el) => {
  setTitle(t('m_roles'));
  let j = await get('roles');
  const GL = { People: ['الموظفين', 'People'], Pay: ['المرتبات', 'Pay'], Sales: ['المبيعات', 'Sales'], Company: ['الشركة', 'Company'], Contracts: ['العقود', 'Contracts'] };
  const draw = () => {
    const groups = [...new Set(j.perms.map(p => p.group))];
    const cell = (p, r) => {
      const c = p.cells[r.key];
      const diff = c.on !== c.default ? ' class="diff"' : '';
      if (c.locked) return `<td${diff} style="text-align:center"><span class="lockcell" title="${L('قاعدة ثابتة', 'Fixed rule')}">${c.on ? '✓' : '—'}<small>🔒</small></span></td>`;
      if (j.can_edit) return `<td${diff} style="text-align:center"><input type="checkbox" data-perm="${p.key}" data-role="${r.key}" ${c.on ? 'checked' : ''}></td>`;
      return `<td${diff} style="text-align:center">${c.on ? '<b class="txt-good">✓</b>' : '<span class="muted">—</span>'}</td>`;
    };
    const personRow = (p, r) => `<div class="row sb small rl-person"><a href="#/people/${p.id}"><bdi>${esc(nm(p))}</bdi></a>${j.can_assign && p.id !== App.me.id
      ? `<select class="i sm" data-person="${p.id}" style="width:auto">${j.roles.map(o => `<option value="${o.key}" ${o.key === r.key ? 'selected' : ''}>${esc(L(o.label_ar, o.label))}</option>`).join('')}</select>`
      : `<span class="muted num">${esc(p.code)}</span>`}</div>`;
    el.innerHTML = `<div class="row sb" style="margin-bottom:12px;flex-wrap:wrap;gap:8px"><div><h1 style="margin:0;font-size:24px">${t('m_roles')}</h1><div class="muted">${L('مين يشوف إيه ويعمل إيه', 'Who sees what and who does what')}</div></div>${j.can_edit ? `<button class="btn pri" id="rlAdd">+ ${L('دور جديد', 'Add a role')}</button>` : ''}</div>
      <div class="note" style="margin-bottom:14px">${j.can_edit
        ? L('تقدر تفتح أو تقفل أي صلاحية لأي دور. القفل 🔒 معناه قاعدة ثابتة لحماية الكل. كل تغيير بيتسجل في سجل العمليات.', 'You can switch any power on or off for any role. A lock 🔒 is a fixed safety rule. Every change is written to the audit log.')
        : L('دي صفحة للعرض. المدير التنفيذي بس هو اللي بيغير الصلاحيات.', 'This page is for reading. Only the CEO changes powers.')}</div>
      <div class="rl-grid">${j.roles.map(r => `<div class="card" data-rcard="${esc(r.key)}"><div class="row sb"><b>${esc(L(r.label_ar, r.label))}</b><span class="chip num">${r.people.length}</span></div>
        ${r.custom ? `<div class="small"><span class="chip sm info">${L('دور مضاف', 'Added role')}</span></div>` : ''}
        <div class="muted small" style="margin:6px 0 10px">${esc(L(r.about_ar || r.about, r.about))}</div>
        ${j.can_edit && r.key !== 'legal' ? `<div class="row" style="gap:6px;margin-bottom:8px;flex-wrap:wrap"><button class="btn ghost sm" data-redit="${esc(r.key)}">${L('غير الاسم', 'Rename')}</button>${r.custom ? `<button class="btn ghost sm" data-rdel="${esc(r.key)}">${t('del')}</button>` : ''}</div>` : ''}
        ${r.people.map(p => personRow(p, r)).join('') || `<div class="muted small">${L('محدش لسه', 'Nobody yet')}</div>`}</div>`).join('')}</div>
      <div class="card" style="margin-top:16px"><div class="row sb"><h3>${L('الصلاحيات حسب الدور', 'Powers by role')}</h3>${j.can_edit && j.changed ? `<button class="btn ghost sm" id="reset">${L('رجع الافتراضي', 'Back to the company default')}</button>` : ''}</div>
        <div class="tablewrap"><table class="tbl matrix"><thead><tr><th></th>${j.roles.map(r => `<th style="text-align:center">${esc(L(r.label_ar, r.label))}</th>`).join('')}</tr></thead><tbody>
        ${groups.map(g => `<tr class="grp-row"><td colspan="${j.roles.length + 1}">${L(...GL[g])}</td></tr>` + j.perms.filter(p => p.group === g).map(p => `<tr><td>${esc(L(p.label_ar, p.label))}</td>${j.roles.map(r => cell(p, r)).join('')}</tr>`).join('')).join('')}
        </tbody></table></div>
        ${j.changed ? `<div class="muted small" style="margin-top:8px">${L('الخانات الملونة مختلفة عن الافتراضي بتاع الشركة.', 'Shaded cells differ from the company default.')}</div>` : ''}
      </div>
      <div class="card" style="margin-top:16px"><div class="row sb" style="flex-wrap:wrap;gap:8px"><h3 style="margin:0">${L('صلاحيات زيادة لشخص واحد', 'Extra access for one person')}</h3>${j.can_edit ? `<button class="btn pri sm" id="pxAdd">+ ${L('اختار شخص', 'Choose a person')}</button>` : ''}</div>
        <div class="muted small" style="margin:6px 0 10px">${L('الشخص بيفضل في دوره (مثلا زميل في المالية)، وتديله بس الحاجة اللي محتاجها زي رفع أرقام المؤشرات. تجهيز المرتبات مش من ضمنها.', 'The person keeps their role (for example a finance team member) and gets only what they need, such as entering KPI numbers. Preparing payroll is never given this way.')}</div>
        ${(j.extras || []).map(p => `<div class="li"><div class="grow"><b><bdi>${esc(nm(p))}</bdi></b> <span class="muted small num">${esc(p.code)}</span><div class="small">${p.perms.map(k => { const x = j.perms.find(q => q.key === k); return `<span class="chip sm">${esc(x ? L(x.label_ar, x.label) : k)}</span>`; }).join(' ')}</div></div>${j.can_edit ? `<button class="btn ghost sm" data-px="${p.id}">${L('عدّل', 'Edit')}</button>` : ''}</div>`).join('') || `<div class="muted small">${L('محدش عنده صلاحيات زيادة', 'Nobody has extra access')}</div>`}
      </div>
      <div class="card" style="margin-top:14px"><h3>${L('قواعد ثابتة لحماية الكل', 'Fixed rules that protect everyone')}</h3>
        ${j.fixed.map(([en, ar]) => `<div class="li"><span class="ic">🔒</span><div class="grow">${esc(L(ar, en))}</div></div>`).join('')}
        <div class="muted small" style="margin-top:8px">${L('وكمان: المدير المباشر بيوافق على طلبات فريقه وبيشوف ملفاتهم من غير أي دور خاص.', 'Also: a line manager approves their team\'s requests and sees their files without any special role.')}</div></div>`;
    const after = nj => { j = nj; if (nj.labels) setRoles(nj.labels); draw(); };
    $('#rlAdd') && ($('#rlAdd').onclick = () => roleDialog(j, null, nj => { after(nj); toast(L('الدور اتضاف. علم على صلاحياته في الجدول.', 'Role added. Tick its powers in the table.')); const m = $('.tbl.matrix', el); if (m) m.scrollIntoView({ block: 'center' }); }));
    $$('[data-redit]', el).forEach(b => b.onclick = () => roleDialog(j, b.dataset.redit, nj => { after(nj); toast(L('اتحفظ', 'Saved')); }));
    $$('[data-rdel]', el).forEach(b => b.onclick = () => roleDeleteDialog(j, b.dataset.rdel, nj => { after(nj); toast(L('الدور اتمسح', 'Role deleted')); }));
    $$('[data-perm]', el).forEach(c => c.onchange = async () => {
      try { after(await api('rolesSave', { perm: c.dataset.perm, role: c.dataset.role, on: c.checked ? 1 : 0 })); toast(L('اتحفظ', 'Saved')); } catch (e) { fail(e); c.checked = !c.checked; }
    });
    $$('[data-person]', el).forEach(s => s.onchange = async () => {
      if (!await confirmBox(L('دور الشخص ده هيتغير والصفحات اللي بيشوفها هتتغير معاه. هيوصله إشعار.', 'This person\'s role changes, and so do the pages they see. They will get a notification.'))) return draw();
      try { j = await api('roleSet', { id: s.dataset.person, role: s.value }); toast(L('اتغير', 'Changed')); draw(); } catch (e) { fail(e); draw(); }
    });
    const pxDialog = (pid) => {
      const cur = (j.extras || []).find(p => p.id === pid);
      const people = (j.all_people || []).filter(p => p.id !== App.me.id);
      const { el: m, close } = modal({ title: L('صلاحيات زيادة لشخص واحد', 'Extra access for one person'), body: `<div class="form">
          <label class="f">${L('الشخص', 'Person')}<select class="i" name="pid" ${cur ? 'disabled' : ''}>${people.map(p => `<option value="${p.id}" ${p.id === pid ? 'selected' : ''}>${esc(p.code)} · ${esc(nm(p))}</option>`).join('')}</select></label>
          ${j.perms.filter(p => j.grantable.includes(p.key)).map(p => `<label class="row" style="gap:8px;margin:6px 0"><input type="checkbox" name="pp" value="${p.key}" ${cur && cur.perms.includes(p.key) ? 'checked' : ''}> ${esc(L(p.label_ar, p.label))}</label>`).join('')}
          <p class="muted small">${L('الشخص هيوصله إشعار بالتغيير، والتغيير بيتسجل في سجل العمليات.', 'The person is told about the change, and it is written in the audit log.')}</p></div>`,
        foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
      $('[data-go]', m).onclick = async () => {
        const id = +$('[name=pid]', m).value, perms = [...m.querySelectorAll('[name=pp]')].filter(c => c.checked).map(c => c.value);
        try { j = await api('personPerms', { id, perms }); close(); toast(L('اتحفظ', 'Saved')); draw(); } catch (e) { fail(e); }
      };
    };
    $('#pxAdd') && ($('#pxAdd').onclick = () => pxDialog(null));
    el.querySelectorAll('[data-px]').forEach(b => b.onclick = () => pxDialog(+b.dataset.px));
    const rs = $('#reset');
    if (rs) rs.onclick = async () => { if (!await confirmBox(L('كل الصلاحيات هترجع للافتراضي.', 'All powers go back to the company default.'))) return; try { j = await api('rolesSave', { reset: 1 }); draw(); } catch (e) { fail(e); } };
  };
  draw();
};

/* ---------- add, rename and delete roles (the CEO): used by the Roles and access page and the Roles card in Settings ---------- */
function roleDialog(j, key, done) {
  const r = key ? j.roles.find(x => x.key === key) : null;
  const like = (j.starts_like || []).map(k => j.roles.find(x => x.key === k)).filter(Boolean);
  const { el: m, close } = modal({ title: r ? L('تغيير اسم الدور', 'Rename the role') : L('دور جديد', 'Add a role'), body: `<div class="form two">
      <label class="f">${L('الاسم بالإنجليزي', 'Name in English')}<input class="i" name="label" maxlength="40" value="${esc(r ? r.label : '')}" placeholder="Operations manager"></label>
      <label class="f">${L('الاسم بالعربي', 'Name in Arabic')}<input class="i" name="label_ar" maxlength="40" dir="rtl" value="${esc(r ? r.label_ar : '')}" placeholder="مدير العمليات"></label>
      <label class="f full">${L('وصف قصير بالإنجليزي', 'Short description in English')}<input class="i" name="about" maxlength="240" value="${esc(r ? r.about : '')}"></label>
      <label class="f full">${L('وصف قصير بالعربي', 'Short description in Arabic')}<input class="i" name="about_ar" maxlength="240" dir="rtl" value="${esc(r ? r.about_ar : '')}"></label>
      ${r ? (r.custom ? '' : `<p class="muted small full" style="margin:0">${L('ده دور أساسي: الاسم اللي الناس بتشوفه بس هو اللي بيتغير.', 'This is a built in role: only the name people see changes.')}</p>`)
        : `<label class="f full">${L('يبدأ زي', 'Starts like')}<select class="i" name="like">${like.map(x => `<option value="${esc(x.key)}" ${x.key === 'employee' ? 'selected' : ''}>${esc(L(x.label_ar, x.label))}</option>`).join('')}</select></label>
      <p class="muted small full" style="margin:0">${L('الدور الجديد بياخد صلاحيات الدور ده كبداية، وبعدها تعلم على اللي محتاجه في الجدول. الموافقات النهائية وتغيير الأدوار بيفضلوا مع المدير التنفيذي.', 'The new role starts with the powers of this role; then tick what it needs in the table. Final approvals and changing roles stay with the CEO.')}</p>`}</div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', m).onclick = async () => {
    const d = formData(m);
    try { const nj = r ? await api('roleEdit', { key: r.key, ...d }) : await api('roleAdd', d); close(); done(nj); } catch (e) { fail(e); }
  };
}
function roleDeleteDialog(j, key, done) {
  const r = j.roles.find(x => x.key === key); if (!r) return;
  const to = j.roles.filter(x => x.key !== key && !['ceo', 'legal'].includes(x.key));
  const { el: m, close } = modal({ title: L('مسح الدور', 'Delete the role'), body: r.people.length
      ? `<p>${L(`فيه ${r.people.length} شخص ليهم الدور ده. اختار الدور اللي هيتنقلوا له الأول، وكل واحد هيوصله إشعار.`, `${r.people.length} people hold this role. Choose the role they move to first; each of them is told.`)}</p>
        <label class="f">${L('ينتقلوا لـ', 'Move them to')}<select class="i" name="move_to">${to.map(x => `<option value="${esc(x.key)}" ${x.key === 'employee' ? 'selected' : ''}>${esc(L(x.label_ar, x.label))}</option>`).join('')}</select></label>`
      : `<p>${L('الدور هيتمسح وصلاحياته معاه. المفتاح بتاعه مش هيتدي لدور تاني.', 'The role and its powers are deleted. Its key is never given to another role.')}</p>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn bad" data-go>${r.people.length ? L('انقلهم وامسح', 'Move them and delete') : t('del')}</button>` });
  $('[data-go]', m).onclick = async () => {
    try { const nj = await api('roleDelete', { key, move_to: r.people.length ? $('[name=move_to]', m).value : '' }); close(); done(nj); } catch (e) { fail(e); }
  };
}
/* Settings: a Roles card (the CEO) that opens the same editor; the powers are ticked on the Roles and access page. */
{
  const settingsBase = App.pages.settings;
  App.pages.settings = async (el, arg) => {
    await settingsBase(el, arg);
    if (!App.me || App.me.role !== 'ceo') return;
    let j; try { j = await get('roles'); } catch { return; }
    const card = document.createElement('div'); card.className = 'card'; card.id = 'rolesCard'; card.style.marginTop = '16px';
    const draw = () => {
      card.innerHTML = `<div class="row sb" style="flex-wrap:wrap;gap:8px"><h3 style="margin:0">${L('الأدوار', 'Roles')}</h3><div class="row" style="gap:6px"><button class="btn pri sm" id="rcAdd">+ ${L('دور جديد', 'Add a role')}</button><a class="btn ghost sm" href="#/roles">${L('الصلاحيات', 'Powers')}</a></div></div>
        <p class="muted small">${L('ضيف أدوار زي مدير العمليات أو مشرف الهب أو المندوب، وغير أسماء الأدوار. الصلاحيات بتتعلم في صفحة الأدوار والصلاحيات.', 'Add roles such as Operations manager, Hub supervisor or Courier, and rename roles. Powers are ticked on the Roles and access page.')}</p>
        ${j.roles.filter(r => r.key !== 'legal').map(r => `<div class="li"><div class="grow"><b>${esc(L(r.label_ar, r.label))}</b>${r.custom ? ` <span class="chip sm info">${L('مضاف', 'Added')}</span>` : ''} <span class="muted small num">${r.people.length}</span></div><button class="btn ghost sm" data-rcedit="${esc(r.key)}">${L('غير الاسم', 'Rename')}</button>${r.custom ? `<button class="btn ghost sm" data-rcdel="${esc(r.key)}">${t('del')}</button>` : ''}</div>`).join('')}`;
      const after = nj => { j = nj; if (nj.labels) setRoles(nj.labels); draw(); };
      $('#rcAdd', card).onclick = () => roleDialog(j, null, nj => { after(nj); toast(L('الدور اتضاف. علم على صلاحياته.', 'Role added. Now tick its powers.')); location.hash = '#/roles'; });
      $$('[data-rcedit]', card).forEach(b => b.onclick = () => roleDialog(j, b.dataset.rcedit, nj => { after(nj); toast(L('اتحفظ', 'Saved')); }));
      $$('[data-rcdel]', card).forEach(b => b.onclick = () => roleDeleteDialog(j, b.dataset.rcdel, nj => { after(nj); toast(L('الدور اتمسح', 'Role deleted')); }));
    };
    draw();
    el.appendChild(card);
  };
}
