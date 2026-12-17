/* People of Shiply: everyday helpers.
   Rest days and rotas, bulk import of people, check in flags for HR and managers, the CEO's payroll comparison,
   email choices, and the policy reader's "next" button. Pages here wrap the older pages and add to them. */
'use strict';

Object.assign(ERR, {
  rest_past: ['أيام الراحة بتتغير من النهارده أو بعد كده بس. الأيام اللي فاتت بتفضل زي ما هي', 'Rest days can change from today on. Past days stay as they were'],
  bad_rest_days: ['اختار من يوم لـ 3 أيام راحة في الأسبوع', 'Choose 1 to 3 rest days a week'],
  bad_rota: ['التناوب من أسبوعين لـ 4 أسابيع', 'A rota has 2 to 4 weeks'],
  no_people: ['اختار زميل واحد على الأقل أو إدارة', 'Choose at least one person or a department'],
  bad_mode: ['اختار نوع أيام الراحة', 'Choose how rest days work'],
  import_empty: ['الملف فاضي. محتاج سطر العناوين وسطر واحد على الأقل', 'The file is empty. It needs the header row and at least one person'],
  import_expired: ['المعاينة قدمت. ارفع الملف تاني', 'The preview is too old. Please upload the file again'],
  import_nothing: ['مفيش ولا سطر سليم يتضاف', 'There is no valid row to import'],
  xlsx_unsupported: ['السيرفر مش بيقرا ملفات إكسيل. احفظ الملف CSV وارفعه', 'The server cannot read Excel files. Save it as CSV and upload that'],
  offline_too_old: ['الحضور ده اتسجل من غير نت من أكتر من يومين، فمتبعتش. اطلب تصحيح حضور', 'This was recorded offline more than two days ago, so it was not sent. Please ask for an attendance correction'],
});
{
  const base = errMsg;
  // errMsg is a function declaration in core.js; replace it so codes with a value after the colon read well
  errMsg = function (code) {
    if (code && code.startsWith('import_missing_column:')) { const c = code.split(':')[1]; return L(`العمود ده ناقص من الملف: ${c}. نزل القالب واستخدمه`, `This column is missing from the file: ${c}. Download the template and use it`); }
    return base(code);
  };
}

/* check in flags in words */
Object.assign(ATT_FLAGS, {
  uncertain_location: ['الموقع مش أكيد (قريب من الحدود)', 'Location not certain (near the edge)', 'warn'],
  outside_site: ['برا نطاق الموقع', 'Outside the site', 'warn'],
  no_photo: ['من غير صورة (الكاميرا مشتغلتش)', 'No photo (camera did not work)', 'warn'],
  not_live: ['الصورة مش من الكاميرا', 'Photo not from the live camera', 'bad'],
  no_accuracy: ['الموبايل مقالش دقة الموقع', 'Phone gave no location accuracy', 'warn'],
  impossible_travel: ['مسافة مستحيلة في وقت قصير', 'Impossible travel in a short time', 'bad'],
  shared_device: ['نفس الموبايل لأكتر من زميل النهارده', 'Same phone used by two people today', 'bad'],
  sent_late: ['اتسجل من غير نت واتبعت بعدين', 'Recorded offline, sent later', 'info'],
  very_late: ['اتبعت متأخر جدا', 'Sent very late', 'warn'],
  online_meanwhile: ['كان شغال على التطبيق بعد الوقت ده، فالنت كان موجود', 'Used the app after that time, so the phone was online', 'bad'],
});
const WD = n => t('wd_' + n);
const wdList = days => (days || []).map(WD).join(L(' و', ' and ')) || L('مفيش', 'none');

/* ---------- rest days and rotas ---------- */
function restRule(p) {
  if (p.mode === 'fixed') return wdList(p.days);
  if (p.mode === 'rota') return (p.weeks || []).map((w, i) => `${L('أسبوع', 'week')} ${String.fromCharCode(65 + i)}: ${wdList(w)}`).join(' · ');
  const s = (App.schedules || {})[p.pattern] || {};
  return `${wdList(p.days)} <span class="muted small">(${esc(L(s.label_ar, s.label) || L('نظام العمل', 'work pattern'))})</span>`;
}
const dayBoxes = (name, sel) => `<div class="row" style="flex-wrap:wrap;gap:6px">${[6, 0, 1, 2, 3, 4, 5].map(d => `<label class="check"><input type="checkbox" data-wd="${name}" value="${d}" ${(sel || []).includes(d) ? 'checked' : ''}> ${WD(d)}</label>`).join('')}</div>`;
const pickedDays = (root, name) => $$(`[data-wd="${name}"]:checked`, root).map(x => +x.value);

App.pages.restdays = async (el, arg) => {
  setTitle(t('m_restdays'));
  if (arg && /^\d+$/.test(arg)) return restPerson(el, +arg);
  const j = await get('restDays');
  const edit = j.can_edit;
  el.innerHTML = `<div class="note" style="margin-bottom:12px">${L('كل زميل له أيام راحة ثابتة أو بالتناوب (مثلا أسبوع الجمعة وأسبوع الأحد). الحضور والغياب والإجازات والوقت الإضافي وشغل أيام الراحة كلهم بيمشوا على أيام راحة كل واحد. أي تغيير بيبدأ من النهارده أو بعد كده، واللي فات بيفضل زي ما هو.', 'Each person has fixed or rotating rest days (for example one week Friday, the next week Sunday). Attendance, absences, leave, overtime and rest day work all follow each person\'s own rest days. A change starts today or later; past days stay as they were.')}</div>
    <div class="row sb" style="margin-bottom:12px;flex-wrap:wrap;gap:8px"><div class="row" style="flex-wrap:wrap;gap:8px"><input class="i" id="rq" placeholder="${t('search')}" style="width:200px"><select class="i" id="rdep" style="width:auto"><option value="">${L('كل الإدارات', 'All departments')}</option>${j.departments.map(d => `<option value="${d.id}">${esc(L(d.name_ar, d.name))}</option>`).join('')}</select></div>
      ${edit ? `<span class="muted small" id="rsel"></span>` : ''}</div>
    ${edit ? `<div class="card" id="redit" style="margin-bottom:14px"><h3>${L('غير أيام الراحة', 'Change rest days')}</h3>
      <div class="row" style="flex-wrap:wrap;gap:12px;margin-bottom:10px">
        <label class="check"><input type="radio" name="rmode" value="fixed" checked> ${L('أيام ثابتة', 'Fixed days')}</label>
        <label class="check"><input type="radio" name="rmode" value="rota"> ${L('بالتناوب كل أسبوع', 'Rota that turns every week')}</label>
        <label class="check"><input type="radio" name="rmode" value="pattern"> ${L('رجوع لأيام نظام العمل', 'Back to the work pattern')}</label></div>
      <div data-m="fixed">${dayBoxes('f', [5])}</div>
      <div data-m="rota" class="hidden"><div class="small"><b>${L('أسبوع A', 'Week A')}</b></div>${dayBoxes('a', [5])}<div class="small" style="margin-top:6px"><b>${L('أسبوع B', 'Week B')}</b></div>${dayBoxes('b', [0])}
        <label class="check" style="margin-top:6px"><input type="checkbox" id="rc"> ${L('فيه أسبوع C', 'Add a week C')}</label><div id="rcBox" class="hidden">${dayBoxes('c', [6])}</div>
        <label class="f" style="max-width:260px;margin-top:8px">${L('أسبوع A بيبدأ من', 'Week A starts on')}<input class="i" type="date" id="rstart" value="${todayISO()}"></label></div>
      <div class="form two" style="margin-top:10px"><label class="f">${L('من يوم', 'From')}<input class="i" type="date" id="rfrom" min="${todayISO()}" value="${todayISO()}"></label><label class="f">${L('ملاحظة', 'Note')}<input class="i" id="rnote" maxlength="300"></label></div>
      <div class="row" style="margin-top:10px;flex-wrap:wrap;gap:8px"><button class="btn pri" id="rsave">${L('طبق على اللي اخترتهم', 'Apply to the people ticked')}</button><button class="btn ghost" id="rdept" disabled>${L('طبق على الإدارة كلها', 'Apply to the whole department')}</button></div>
      <p class="muted small">${L('كل زميل بيوصله إشعار بأيام راحته الجديدة.', 'Each person gets a notice with their new rest days.')}</p></div>` : ''}
    <div class="tablewrap"><table class="tbl"><thead><tr>${edit ? '<th><input type="checkbox" id="rall" aria-label="all"></th>' : ''}<th>${L('الموظف', 'Employee')}</th><th>${L('أيام الراحة', 'Rest days')}</th><th>${L('الأسبوع ده', 'This week')}</th></tr></thead><tbody id="rrows"></tbody></table></div>`;
  const draw = () => {
    const q = $('#rq').value.trim().toLowerCase(), dep = $('#rdep').value;
    const rows = j.people.filter(p => (!q || [p.code, p.name, p.name_ar].join(' ').toLowerCase().includes(q)) && (!dep || p.department_id == dep));
    $('#rrows').innerHTML = rows.map(p => `<tr>${edit ? `<td><input type="checkbox" data-pid="${p.id}" aria-label="${esc(p.code)}"></td>` : ''}<td><a href="#/restdays/${p.id}">${esc(nm(p))}</a> <span class="muted small num">${esc(p.code)}</span></td>
      <td>${p.mode === 'rota' ? `<span class="chip info">${L('تناوب', 'Rota')}</span> ` : p.mode === 'fixed' ? `<span class="chip">${L('ثابت', 'Fixed')}</span> ` : ''}${restRule(p)}</td><td>${wdList(p.this_week)}${p.letter ? ` <span class="chip info">${p.letter}</span>` : ''}</td></tr>`).join('') || `<tr><td colspan="4" class="empty">${L('مفيش حد', 'No one here')}</td></tr>`;
    if (edit) { $('#rdept').disabled = !dep; upd(); }
  };
  const upd = () => { const n = $$('[data-pid]:checked', el).length; $('#rsel').textContent = n ? L(`اخترت ${n}`, `${n} ticked`) : ''; };
  $('#rq').oninput = draw; $('#rdep').onchange = draw; draw();
  if (!edit) return;
  el.addEventListener('change', e => { if (e.target.matches('[data-pid]')) upd(); });
  $('#rall').onchange = e => { $$('[data-pid]', el).forEach(x => x.checked = e.target.checked); upd(); };
  $$('[name=rmode]', el).forEach(r => r.onchange = () => $$('[data-m]', el).forEach(b => b.classList.toggle('hidden', b.dataset.m !== $('[name=rmode]:checked', el).value)));
  $('#rc').onchange = e => $('#rcBox').classList.toggle('hidden', !e.target.checked);
  const body = () => {
    const mode = $('[name=rmode]:checked', el).value; const b = { mode, from_day: $('#rfrom').value, note: $('#rnote').value };
    if (mode === 'fixed') b.days = pickedDays(el, 'f');
    if (mode === 'rota') { b.weeks = [pickedDays(el, 'a'), pickedDays(el, 'b')]; if ($('#rc').checked) b.weeks.push(pickedDays(el, 'c')); b.start = $('#rstart').value; }
    return b;
  };
  const save = async (btn, extra) => { busy(btn, true); try { const r = await api('restDaysSave', { ...body(), ...extra }); toast(L(`اتحفظ لـ ${r.saved} زميل`, `Saved for ${r.saved} ${r.saved === 1 ? 'person' : 'people'}`)); App.go(); } catch (e) { fail(e); busy(btn, false); } };
  $('#rsave').onclick = e => save(e.target, { employee_ids: $$('[data-pid]:checked', el).map(x => +x.dataset.pid) });
  $('#rdept').onclick = e => save(e.target, { department_id: +$('#rdep').value });
};
async function restPerson(el, id) {
  const j = await get('restDays', { employee_id: id });
  setTitle(t('m_restdays') + ': ' + nm(j.employee));
  el.innerHTML = `<a class="btn ghost sm" href="#/restdays">← ${t('back')}</a>
    <div class="grid g2" style="margin-top:12px"><div class="card"><h3>${esc(nm(j.employee))} <span class="muted small num">${esc(j.employee.code)}</span></h3>
      <div>${restRule(j.current)}</div>
      <div class="sec"><h2>${L('الأسابيع الجاية', 'Next weeks')}</h2></div>
      ${j.preview.map(w => `<div class="li"><span class="num small">${fmtDate(w.week_of)}</span>${w.letter ? `<span class="chip info">${w.letter}</span>` : ''}<div class="grow">${w.off.map(d => `${WD(new Date(d.day + 'T00:00:00').getDay())}${d.holiday ? ` <span class="chip">${L('إجازة رسمية', 'holiday')}</span>` : ''}`).join(' · ') || L('مفيش', 'none')}</div></div>`).join('')}</div>
      <div class="card"><h3>${L('السجل', 'History')}</h3>${j.history.map(h => `<div class="li"><span class="num small">${fmtDate(h.from_day)}</span><div class="grow">${restRule(h)}${h.note ? `<div class="muted small">${esc(h.note)}</div>` : ''}</div><span class="muted small">${esc(h.set_by_name || '')}</span></div>`).join('') || `<div class="empty">${L('على أيام نظام العمل من الأول', 'On the work pattern days since the start')}</div>`}</div></div>`;
}

/* ---------- bulk import of people ---------- */
App.pages.import = async (el) => {
  setTitle(t('m_import'));
  if (!App.me.perms.includes('people.edit')) { el.innerHTML = `<div class="card empty">${errMsg('not_allowed')}</div>`; return; }
  // importing loads the people who already work here: the CEO, or HR while the CEO has the loading window open
  if (!['ceo', 'window'].includes(App.me.direct_add)) {
    el.innerHTML = `<a class="btn ghost sm" href="#/people">← ${t('back')}</a><div class="card" style="margin-top:12px;max-width:640px"><h3>${L('الناس الجديدة بتيجي من خلال وظيفة مفتوحة', 'New people join through a job opening')}</h3>
      <p>${esc(errMsg(App.me.direct_add === 'setup' ? 'setup_adds_ceo_only' : 'hire_through_opening'))}</p>
      <div class="row" style="flex-wrap:wrap;gap:8px"><a class="btn pri" href="#/hiring">${L('عين من خلال وظيفة مفتوحة', 'Hire through a job opening')}</a></div></div>`;
    return;
  }
  const ceo = App.me.role === 'ceo';
  el.innerHTML = `<a class="btn ghost sm" href="#/people">← ${t('back')}</a>
    <div class="card" style="margin-top:12px"><h3>${L('ضيف فريق كامل مرة واحدة', 'Add a whole team at once')}</h3>
      <ol class="small" style="margin:6px 0 12px;padding-inline-start:20px;line-height:1.9"><li>${L('نزل القالب واملاه في إكسيل أو جوجل شيتس (سطر لكل زميل).', 'Download the template and fill it in Excel or Google Sheets (one row per person).')}</li>
        <li>${L('ارفعه هنا كـ xlsx أو csv. هنوريك كل سطر وأي غلطة فيه قبل ما يتحفظ حاجة.', 'Upload it here as xlsx or csv. You will see every row and any problem before anything is saved.')}</li>
        <li>${L('اضغط "ضيفهم". كل زميل بياخد كود تفعيل بيظهر مرة واحدة: اطبعه وسلمه له.', 'Press "Add them". Each person gets an activation code shown once: print it and hand it over.')}</li></ol>
      <p class="muted small">${ceo ? L('انت الرئيس التنفيذي، فتقدر تملا خانات المرتب.', 'As CEO you can fill the pay columns.') : L('خانات المرتب (basic و allowances و insured_wage) بيملاها الرئيس التنفيذي بس. سيبها فاضية.', 'Pay columns (basic, allowances, insured_wage) are for the CEO only. Leave them empty.')}</p>
      <div class="row" style="flex-wrap:wrap;gap:8px"><a class="btn ghost" href="api/?a=importTemplate" download>⬇ ${L('نزل القالب', 'Download the template')}</a>
        <label class="btn pri" style="cursor:pointer">⬆ ${L('ارفع الملف', 'Upload the file')}<input type="file" id="impFile" accept=".csv,.xlsx,text/csv" class="hidden"></label></div></div>
    <details class="card" style="margin-top:12px"><summary style="cursor:pointer;font-weight:600">${L('إيه اللي يتكتب في كل عمود؟', 'What goes in each column?')}</summary>
      <div class="small" style="line-height:1.8;margin-top:8px">
        <p style="margin:0 0 6px">${L('لازم: code و name و hire_date. الباقي اختياري وتقدر تكمله بعدين من ملف الزميل. سطر EXAMPLE في القالب مبيتضافش.', 'Needed: code, name and hire_date. Everything else is optional and can be filled later on the person\'s file. The EXAMPLE row in the template is never added.')}</p>
        <div><b>role</b>: ${roleKeys().filter(r => !['hr', 'finance', 'admin', 'legal', 'ceo'].includes(r)).map(r => `<code>${esc(r)}</code> (${esc(roleName(r))})`).join(', ')}</div>
        <div><b>department</b>: ${esc(App._deps || '') || L('ضيف الإدارات الأول', 'add the departments first')}</div>
        <div><b>schedule</b>: ${Object.entries(App.schedules || {}).map(([k, v]) => `<code>${esc(k)}</code> (${esc(L(v.label_ar, v.label))})`).join(', ')}</div>
        <div><b>contract_type</b>: <code>full_time</code>, <code>part_time</code>, <code>temporary</code> · <b>gender</b>: <code>male</code>, <code>female</code> · <b>field_work</b>, <b>track_attendance</b>: <code>1</code> ${L('أو', 'or')} <code>0</code></div>
        <div><b>${L('التواريخ', 'Dates')}</b>: 2026-01-31 ${L('أو', 'or')} 31/01/2026 · <b>shift_start</b>, <b>shift_end</b>: 09:00 · <b>manager_code</b>: ${L('كود المدير (موجود أو في نفس الملف)', 'the manager\'s code (already added or in the same file)')}</div>
        <div><b>job_key</b>: ${(App.jobs || []).map(x => `<code>${esc(x.key)}</code> ${esc(L(x.title_ar, x.title))}`).join(' · ')}</div>
        <div><b>mobile</b>, <b>mobile2</b>, <b>whatsapp</b>: ${L('موبايل مصري زي 01012345678 (بيقبل +20 والأرقام العربي)', 'an Egyptian mobile like 01012345678 (+20 and Arabic digits are fine)')} · <b>personal_email</b> · <b>email</b>: ${L('إيميل الشغل', 'the work email')}</div>
        <div><b>emergency_name</b>, <b>emergency_relation</b> (<code>father</code>, <code>mother</code>, <code>spouse</code>, <code>brother</code>, <code>sister</code>, <code>friend</code>, <code>other</code>), <b>emergency_phone</b>: ${L('أول رقم طوارئ، والباقي من ملف الزميل', 'the first emergency contact; more can be added on the person\'s file')}</div>
      </div></details>
    <div id="impOut"></div>`;
  try { const dj = await get('departments'); const box = $('details .small', el); if (box) box.children[2].innerHTML = `<b>department</b>: ${dj.departments.map(d => esc(L(d.name_ar || d.name, d.name))).join(', ') || L('ضيف الإدارات الأول (الموظفين، الإدارات)', 'add the departments first (People, Departments)')}`; } catch (e) { }
  $('#impFile').onchange = async e => {
    const f = e.target.files[0]; if (!f) return;
    const fd = new FormData(); fd.append('file', f);
    $('#impOut').innerHTML = `<div class="card empty">${L('بنقرا الملف…', 'Reading the file…')}</div>`;
    try { importPreview($('#impOut'), await api('importPreview', fd)); } catch (x) { fail(x); $('#impOut').innerHTML = ''; }
    e.target.value = '';
  };
};
function importPreview(box, j) {
  box.innerHTML = `<div class="card" style="margin-top:12px"><div class="row sb" style="flex-wrap:wrap;gap:8px"><div class="row"><span class="chip good">${L('سليم', 'Ready')} ${j.ready}</span><span class="chip ${j.bad ? 'bad' : ''}">${L('فيه مشكلة', 'With problems')} ${j.bad}</span></div>
      ${App.me.direct_add === 'ceo' && !App.me.loading_until ? `<input class="i" id="impWhy" maxlength="300" style="flex:1;min-width:200px" placeholder="${L('ليه بيتضافوا من غير وظيفة مفتوحة؟ (مطلوب)', 'Why are they added without a job opening? (needed)')}">` : ''}
      <button class="btn pri" id="impGo" ${j.ready ? '' : 'disabled'}>${L(`ضيف ${j.ready} زميل`, `Add ${j.ready} ${j.ready === 1 ? 'person' : 'people'}`)}</button></div>
    ${j.unknown_columns && j.unknown_columns.length ? `<p class="small muted">${L('أعمدة مش معروفة وهتتجاهل', 'Unknown columns, ignored')}: ${j.unknown_columns.map(esc).join(', ')}</p>` : ''}
    ${j.bad ? `<p class="small">${L('السطور اللي فيها مشكلة مش هتتضاف. صلحها في الملف وارفعه تاني، أو ضيف السليم دلوقتي والباقي بعدين.', 'Rows with problems are not added. Fix them in the file and upload again, or add the ready ones now and the rest later.')}</p>` : ''}
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('سطر', 'Row')}</th><th>${L('الكود', 'Code')}</th><th>${L('الاسم', 'Name')}</th><th>${L('الحالة', 'Status')}</th></tr></thead><tbody>
    ${j.preview.map(r => `<tr><td class="num">${r.line}</td><td class="num">${esc(r.code || '')}</td><td>${esc(L(r.name_ar || r.name, r.name || r.name_ar))}</td><td>${r.errors.length ? r.errors.map(x => `<div class="txt-bad small">• ${esc(bi(x))}</div>`).join('') : `<span class="chip good">✓</span>`}</td></tr>`).join('')}</tbody></table></div></div>`;
  $('#impGo', box) && ($('#impGo', box).onclick = async ev => {
    busy(ev.target, true);
    const why = $('#impWhy', box) ? $('#impWhy', box).value.trim() : '';
    if ($('#impWhy', box) && !why) { busy(ev.target, false); $('#impWhy', box).focus(); return toast(errMsg('missing_reason'), true); }
    try { const r = await api('importRun', why ? { reason: why } : {}); importDone(box, r); App.refreshBadges(); } catch (x) { fail(x); busy(ev.target, false); }
  });
}
async function importDone(box, r) {
  let info = {}; try { info = await get('welcomeInfo'); } catch (e) { }
  const withMail = r.imported.filter(p => p.personal_email || p.email).length;
  box.innerHTML = `<div class="card" style="margin-top:12px"><div class="row sb" style="flex-wrap:wrap;gap:8px"><h3>${L(`اتضاف ${r.imported.length} زميل`, `${r.imported.length} added`)}</h3>
      <div class="row" style="flex-wrap:wrap;gap:8px"><button class="btn pri" id="impPrint">🖨 ${L('اطبع ورق الترحيب (ورقة لكل زميل)', 'Print the welcome slips (one per person)')}</button>
      ${info.email && withMail ? `<button class="btn ghost" id="impMail">${L(`ابعت على الإيميل (${withMail})`, `Email them (${withMail})`)}</button>` : ''}
      ${info.slack ? `<button class="btn ghost" id="impSlack">${L('ابعت على سلاك', 'Send on Slack')}</button>` : ''}</div></div>
    <p class="note warn">${L('أكواد التفعيل بتظهر هنا مرة واحدة بس. اطبع ورق الترحيب أو ابعته دلوقتي، وسلم كل واحد ورقته هو. كل كود شغال 7 أيام.', 'The activation codes are shown here only once. Print or send the welcome slips now and give each person their own. Each code works for 7 days.')}</p>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الكود', 'Code')}</th><th>${L('الاسم', 'Name')}</th><th>${L('أول يوم', 'First day')}</th><th>${L('كود التفعيل', 'Activation code')}</th><th></th></tr></thead><tbody>
    ${r.imported.map((p, i) => `<tr><td class="num">${esc(p.code)}</td><td>${esc(nm(p))}</td><td class="num">${fmtDate(p.hire_date)}</td><td class="num"><b style="letter-spacing:2px">${esc(p.activation_code)}</b></td><td><button class="btn ghost sm" data-wel="${i}">${L('رسالة الترحيب', 'Welcome message')}</button></td></tr>`).join('')}</tbody></table></div>
    ${r.skipped ? `<p class="muted small">${L(`${r.skipped} سطر متضافوش علشان فيهم مشاكل`, `${r.skipped} rows were not added because they had problems`)}</p>` : ''}</div>`;
  $('#impPrint', box).onclick = () => printWelcome(r.imported, info);
  $('#impMail', box) && ($('#impMail', box).onclick = ev => sendWelcome(r.imported.map(p => p.id), 'email', ev.target));
  $('#impSlack', box) && ($('#impSlack', box).onclick = ev => sendWelcome(r.imported.map(p => p.id), 'slack', ev.target));
  $$('[data-wel]', box).forEach(b => b.onclick = () => { const p = r.imported[+b.dataset.wel]; welcomeDialog(p, p.code, p.activation_code); });
}
{
  const people = App.pages.people;
  App.pages.people = async (el, arg) => {
    await people(el, arg);
    if ((arg && /^\d/.test(arg)) || !App.me.perms.includes('people.edit') || !['ceo', 'window'].includes(App.me.direct_add)) return;
    const add = $('#add', el); if (!add || $('#impBtn', el)) return;
    const b = document.createElement('a'); b.className = 'btn ghost'; b.id = 'impBtn'; b.href = '#/import'; b.textContent = L('استيراد من ملف', 'Import from a file');
    add.before(b);
  };
}

/* ---------- check in flags for HR and managers ---------- */
async function flagsCard(el) {
  if (!App.me.is_manager && !(App.me.perms || []).includes('attendance.all')) return;
  const j = await get('attFlags').catch(() => null); if (!j) return;
  const box = document.createElement('div');
  box.innerHTML = `<div class="sec"><h2>${L('حضور محتاج نظرة', 'Check ins to look at')} <span class="muted small">${L('آخر 7 أيام', 'last 7 days')}</span></h2></div>
    <p class="muted small" style="margin-top:-6px">${L('دي علامات بس، مش اتهام. أغلب الحالات ليها سبب بسيط (نت ضعيف، موبايل قديم). اسأل الزميل بلطف قبل أي قرار.', 'These are signs, not accusations. Most have a simple reason (weak signal, an old phone). Ask the person kindly before deciding anything.')}</p>
    ${j.rows.length ? `<div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الموظف', 'Employee')}</th><th>${L('اليوم', 'Day')}</th><th>${L('العلامات', 'Signs')}</th><th>${L('الدقة', 'Accuracy')}</th><th>${L('الصورة', 'Selfie')}</th></tr></thead><tbody>
    ${j.rows.map(r => `<tr><td><a href="#/people/${r.employee_id}">${esc(nm(r))}</a> <span class="muted small num">${esc(r.code)}</span></td><td class="num">${fmtDate(r.day)} ${fmtTime(r.check_in)}${r.sent_at ? `<div class="muted small">${L('وصل', 'arrived')} ${fmtTime(r.sent_at)}</div>` : ''}</td>
      <td>${flagChips(r.flags.join(','))}${r.shared_with.length ? `<div class="small">${L('مع', 'with')} ${r.shared_with.map(o => `${esc(nm(o))} <span class="num">${esc(o.code)}</span>`).join('، ')}</div>` : ''}${r.lat ? ` <a class="small" href="https://maps.google.com/?q=${r.lat},${r.lng}" target="_blank" rel="noopener">${L('الخريطة', 'map')}</a>` : ''}</td>
      <td class="num">${r.accuracy ? '±' + r.accuracy + ' ' + L('م', 'm') : '—'}</td>
      <td>${r.has_selfie ? `<a href="api/?a=selfie&id=${r.att_id}" target="_blank"><img src="api/?a=selfie&id=${r.att_id}" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:8px"></a>` : '—'}</td></tr>`).join('')}</tbody></table></div>` : `<div class="card empty">${L('مفيش حاجة محتاجة نظرة. كله تمام', 'Nothing to look at. All good')}</div>`}`;
  el.appendChild(box);
}
for (const k of ['team', 'company-attendance']) {
  const page = App.pages[k];
  App.pages[k] = async (el, arg) => { await page(el, arg); await flagsCard(el); };
}

/* ---------- payroll: what changed since last month, for the CEO before approving ---------- */
const PAY_FLAGS = { joiner: ['جديد', 'Joined', 'info'], new_on_payroll: ['جديد على المرتبات', 'New on payroll', 'info'], leaver: ['مشي', 'Left', 'warn'], leaving: ['آخر شهر', 'Last month', 'warn'],
  basic_changed: ['الأساسي اتغير', 'Basic changed', 'warn'], allowances_changed: ['البدلات اتغيرت', 'Allowances changed', 'warn'], big_change: ['تغيير كبير', 'Big change', 'bad'],
  high_deductions: ['خصومات عالية', 'High deductions', 'bad'], zero_pay: ['صافي صفر', 'Zero pay', 'bad'], manual_adjustment: ['تعديل يدوي', 'Manual change', 'info'] };
async function payCompare(el, id) {
  const j = await get('payrollCompare', { id }).catch(() => null); if (!j) return;
  const T = j.totals; const d = (a, b) => b ? `<span class="small ${a - b > 0 ? 'txt-bad' : ''}">${a - b >= 0 ? '+' : ''}${money(a - b)}</span>` : '';
  const box = document.createElement('div'); box.className = 'card'; box.id = 'payCmp'; box.style.margin = '0 0 14px';
  const flagged = j.people.filter(p => p.flags.length);
  box.innerHTML = `<h3>${L('مقارنة بالشهر اللي فات', 'Compared with last month')} ${j.previous ? `<span class="muted small num">${esc(j.previous.month)}</span>` : ''}</h3>
    ${j.previous ? `<div class="stats" style="margin-bottom:10px"><div class="stat"><div class="v num">${T.people}</div><div class="l">${L('موظف', 'People')} <span class="small">${T.people - T.people_before >= 0 ? '+' : ''}${T.people - T.people_before}</span></div></div>
      <div class="stat"><div class="v num">${money(T.net)}</div><div class="l">${L('الصافي', 'Net')} ${d(T.net, T.net_before)}</div></div>
      <div class="stat"><div class="v num">${money(T.deductions)}</div><div class="l">${L('الخصومات', 'Deductions')} ${d(T.deductions, T.deductions_before)}</div></div></div>` : `<p class="muted small">${L('مفيش شهر قبله للمقارنة.', 'There is no earlier month to compare with.')}</p>`}
    ${j.what_changed.length ? `<b>${L('إيه اللي اتغير', 'What changed')}</b><ul style="margin:6px 0 10px;padding-inline-start:20px">${j.what_changed.map(w => `<li>${esc(bi(w.text))}</li>`).join('')}</ul>` : `<p class="chip good">${L('مفيش تغييرات تستاهل نظرة', 'Nothing unusual')}</p>`}
    ${flagged.length ? `<details ${flagged.length <= 8 ? 'open' : ''}><summary>${L('الناس اللي محتاجة نظرة', 'People to look at')} (<span class="num">${flagged.length}</span>)</summary><div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الموظف', 'Employee')}</th><th>${L('قبل', 'Before')}</th><th>${L('دلوقتي', 'Now')}</th><th>${L('الفرق', 'Change')}</th><th>${L('ليه', 'Why')}</th></tr></thead><tbody>
      ${flagged.map(p => `<tr><td>${esc(nm(p))} <span class="muted small num">${esc(p.code)}</span></td><td class="num">${p.net_before == null ? '—' : money(p.net_before)}</td><td class="num">${p.net == null ? '—' : money(p.net)}</td><td class="num">${p.change == null ? '—' : (p.change >= 0 ? '+' : '') + money(p.change)}${p.change_pct != null ? ` <span class="muted small">${p.change_pct}%</span>` : ''}</td>
        <td>${p.flags.map(f => { const m = PAY_FLAGS[f]; return `<span class="chip ${m ? m[2] : ''}">${esc(m ? L(m[0], m[1]) : f)}</span>`; }).join(' ')}${(p.adjustments || []).map(a => `<div class="muted small">${esc(a.note || a.label || '')}</div>`).join('')}</td></tr>`).join('')}</tbody></table></div></details>` : ''}
    ${j.can_approve ? `<div class="row" style="margin-top:12px;flex-wrap:wrap;gap:8px"><input class="i" id="pcNote" placeholder="${L('ملاحظة للمالية (مطلوبة لو هترجعها)', 'Note to finance (needed to send back)')}" style="flex:1;min-width:220px">
      <button class="btn good" id="pcOk">✓ ${L('اعتمد المرتبات', 'Approve payroll')}</button><button class="btn bad" id="pcBack">${L('رجعها للتعديل', 'Send back')}</button></div>` : ''}`;
  const anchor = $('.stats', el); anchor ? anchor.after(box) : el.prepend(box);
  const act = async (btn, action) => {
    const note = $('#pcNote').value.trim(); if (action === 'reject' && !note) { $('#pcNote').focus(); return toast(L('اكتب للمالية إيه اللي محتاج يتعدل', 'Tell finance what needs changing'), true); }
    busy(btn, true);
    try { await api('requestAct', { id: j.run.request_id, action, note }); toast(action === 'approve' ? L('المرتبات اتعتمدت. المالية هتحول وتبعت القسائم', 'Payroll approved. Finance will transfer and send payslips') : L('رجعت للمالية مع ملاحظتك', 'Sent back to finance with your note')); App.refreshBadges(); App.go(); } catch (e) { fail(e); busy(btn, false); }
  };
  $('#pcOk', box) && ($('#pcOk', box).onclick = e => act(e.target, 'approve'));
  $('#pcBack', box) && ($('#pcBack', box).onclick = e => act(e.target, 'reject'));
}
{
  const page = App.pages.payroll;
  App.pages.payroll = async (el, arg) => { await page(el, arg); if (arg && /^\d+$/.test(arg)) await payCompare(el, +arg); };
}

/* ---------- email: the CEO's rules and each person's own choices ---------- */
async function mailCeoCard(el) {
  const j = await get('mailRules').catch(() => null); if (!j || !j.can_edit) return;
  const box = document.createElement('div'); box.className = 'card'; box.id = 'mailRules'; box.style.marginTop = '14px';
  box.innerHTML = `<h3>${L('الإيميلات التلقائية', 'Automatic emails')}</h3>
    <p class="muted small">${L(`الأنواع اللي تختارها بتتبعت بالإيميل لكل اللي عنده إيميل (${j.with_email} من ${j.staff})، بلغته. الأساسية (قضية أو إنذار، الأمان) محدش يقدر يقفلها؛ الباقي كل واحد يقدر يقفله من ملفه أو من لينك في الإيميل.`, `The types you tick are emailed to everyone with an email (${j.with_email} of ${j.staff}), in their own language. Essential ones (a case or warning, security) cannot be turned off; people can stop the others from their file or a link in the email.`)}</p>
    ${j.email_available ? '' : `<p class="note warn">${L('الإيميل لسه مش متوصل على السيرفر، فمحدش هيوصله حاجة لحد ما يتظبط.', 'Email is not set up on the server yet, so nothing will be sent until it is.')}</p>`}
    <div class="stack" style="gap:4px">${j.kinds.filter(k => k.key !== 'digest').map(k => `<label class="check"><input type="checkbox" data-mk="${k.key}" ${j.rules.always.includes(k.key) ? 'checked' : ''}> ${esc(L(k.ar, k.en))}${k.essential ? ` <span class="chip">${L('أساسي', 'essential')}</span>` : ''}</label>`).join('')}</div>
    <label class="check" style="margin-top:8px"><input type="checkbox" id="mDig" ${j.rules.digest ? 'checked' : ''}> ${L('ملخص شهري لكل واحد (حضوره وإجازاته واللي مستنيه)', 'A monthly summary for each person (attendance, leave and what is waiting for them)')}</label>
    <label class="f" style="max-width:220px">${L('يوم الملخص في الشهر', 'Day of the month for the summary')}<input class="i num" type="number" min="1" max="28" id="mDay" value="${j.rules.digest_day}"></label>
    <button class="btn pri" id="mSave" style="margin-top:10px">${t('save')}</button>`;
  el.appendChild(box);
  $('#mSave', box).onclick = async e => { busy(e.target, true); try { await api('mailRulesSave', { always: $$('[data-mk]:checked', box).map(x => x.dataset.mk), digest: $('#mDig', box).checked, digest_day: +$('#mDay', box).value }); toast(L('اتحفظ', 'Saved')); } catch (x) { fail(x); } busy(e.target, false); };
}
async function mailMineCard(el) {
  const j = await get('mailRules').catch(() => null); if (!j) return;
  const box = document.createElement('div'); box.className = 'card'; box.id = 'mailMine'; box.style.marginTop = '14px';
  const kinds = j.kinds.filter(k => j.rules.always.includes(k.key) || (k.key === 'digest' && j.rules.digest));
  box.innerHTML = `<h3>${L('الإيميلات اللي بتوصلك', 'Emails you get')}</h3>
    ${!j.email ? `<p class="muted small">${L('مفيش إيميل في ملفك. ضيفه من فوق علشان توصلك القسائم والعقود.', 'There is no email in your file. Add one above to get payslips and contracts by email.')}</p>` : !kinds.length ? `<p class="muted small">${L('مفيش إيميلات تلقائية دلوقتي.', 'No automatic emails right now.')}</p>` :
    `<p class="muted small">${L('بتوصلك على', 'Sent to')} <bdi>${esc(j.email)}</bdi>. ${L('شيل العلامة من اللي مش عايزه.', 'Untick what you do not want.')}</p>
    <div class="stack" style="gap:4px">${kinds.map(k => `<label class="check"><input type="checkbox" data-mine="${k.key}" ${k.essential ? 'checked disabled' : j.my_off.includes(k.key) ? '' : 'checked'}> ${esc(L(k.ar, k.en))}${k.essential ? ` <span class="muted small">${L('(لازم يوصلك)', '(always sent)')}</span>` : ''}</label>`).join('')}</div>
    <button class="btn ghost" id="mMine" style="margin-top:10px">${t('save')}</button>`}`;
  el.appendChild(box);
  $('#mMine', box) && ($('#mMine', box).onclick = async e => { busy(e.target, true); try { await api('mailRulesSave', { mine: $$('[data-mine]:not(:checked)', box).map(x => x.dataset.mine) }); toast(L('اتحفظ', 'Saved')); } catch (x) { fail(x); } busy(e.target, false); });
}
{
  const settings = App.pages.settings;
  if (settings) App.pages.settings = async (el, arg) => { await settings(el, arg); if (App.me.role === 'ceo') await mailCeoCard(el); };
  const me = App.pages.me;
  App.pages.me = async (el, arg) => { await me(el, arg); await mailMineCard(el); };
}

/* ---------- policies: after agreeing, go straight to the next one waiting ---------- */
/* the Next policy link now lives in the hub reader (pages-hub.js polNextLink) */

/* ---------- send what was recorded without signal ---------- */
setInterval(() => { if (typeof OffQ !== 'undefined') OffQ.flush(); }, 60000);
window.addEventListener('load', () => setTimeout(() => typeof OffQ !== 'undefined' && OffQ.flush(), 3000));
