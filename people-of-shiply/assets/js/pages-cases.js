/* People of Shiply · the penalties regulation: cases with a number, the report, the employee's response, the decision and the appeal. */
'use strict';

const CASE_KIND = { lateness: ['تأخير', 'Lateness'], no_show: ['غياب من غير إذن', 'No show'], abandonment: ['انقطاع عن العمل', 'Job abandonment'], shortage: ['عجز في العهدة', 'Cash shortage'], gross: ['مخالفة جسيمة', 'Gross misconduct'], conduct: ['مخالفة', 'Conduct'] };
const CASE_ST = { awaiting_response: ['مستني رد الموظف', 'Waiting for the response', 'yel'], under_review: ['تحت المراجعة', 'Under review', 'warn'], decided: ['اتاخد قرار', 'Decided', 'info'], appealed: ['متظلم منه', 'Appealed', 'warn'], closed: ['مقفولة', 'Closed', ''] };
const CASE_DEC = { no_action: ['من غير جزاء', 'No penalty'], warning: ['إنذار على السلم', 'A warning on the ladder'], termination: ['إنهاء خدمة', 'Termination'], repay: ['يدفع العجز كامل', 'Pays the shortage in full'], repay_terminate: ['يدفع العجز كامل وإنهاء الخدمة', 'Pays in full and termination'] };
const APPEAL_OUT = { upheld: ['القرار زي ما هو', 'Decision upheld'], reduced: ['الجزاء اتخفف خطوة', 'Reduced one step'], cancelled: ['الجزاء اتلغى', 'Cancelled'] };
const kindTxt = k => L(...(CASE_KIND[k] || [k, k]));
/** Titles are stored "Arabic / English": show the reader's language. */
const caseTitle = c => { const x = String(c.title || ''); const i = x.indexOf(' / '); return esc(i < 0 ? x : L(x.slice(0, i), x.slice(i + 3))); };
const caseChip = s => `<span class="chip ${(CASE_ST[s] || [])[2] || ''}">${esc(L(...(CASE_ST[s] || [s, s]).slice(0, 2)))}</span>`;

App.pages.cases = async (el, arg) => {
  if (arg && /^\d+$/.test(arg)) return caseView(el, +arg);
  setTitle(t('m_cases'));
  const j = await get('cases');
  const open = j.cases.filter(c => c.status !== 'closed');
  const row = c => `<a class="li case-li" href="#/cases/${c.id}"><div class="grow"><div class="row" style="gap:6px;flex-wrap:wrap"><b class="num">${esc(c.number)}</b>${caseChip(c.status)}${+c.escalated ? `<span class="chip sm bad">${L('متصعدة', 'Escalated')}</span>` : ''}${+c.auto ? `<span class="chip sm">${L('أوتوماتيك', 'auto')}</span>` : ''}</div>
    <div style="margin-top:4px">${caseTitle(c)}</div><div class="muted small">${esc(L(c.name_ar || c.name, c.name))} <span class="num">${esc(c.code)}</span> · ${kindTxt(c.kind)} · ${c.status === 'awaiting_response' ? L('الرد لحد', 'Reply by') + ' ' + fmtDate(c.response_due) : fmtDate(c.created_at)}</div></div></a>`;
  const table = rows => `<div class="card">${rows.map(row).join('') || `<div class="empty">${L('مفيش قضايا', 'No cases')}</div>`}</div>`;
  el.innerHTML = `<div class="note" style="margin-bottom:14px">${L('كل مخالفة بتبقى قضية ليها رقم: تقرير مكتوب، رد الموظف خلال 3 أيام عمل، قرار من المدير المباشر أو الموارد البشرية، وتظلم خلال 5 أيام عمل للموارد البشرية أو الرئيس التنفيذي. الموظف شايف كل حاجة في قضيته.', 'Every matter is a numbered case: a written report, the employee\'s response within 3 working days, a decision by the line manager or HR, and an appeal within 5 working days to HR or the CEO. The employee sees everything in their case.')}</div>
    ${!j.published && j.can_check ? `<div class="note warn" style="margin-bottom:14px">${L('الفحص الأوتوماتيك للتأخير والغياب مش شغال لحد ما قواعد العمل تتنشر، ومش بيحسب أي يوم قبل النشر.', 'Automatic lateness and no show checks stay off until the work rules are published, and never count days before publishing.')}</div>` : ''}
    <div class="row" style="gap:8px;margin-bottom:14px;flex-wrap:wrap">${j.can_open ? `<button class="btn pri" id="cNew">${L('قضية جديدة', 'New case')}</button>` : ''}
      ${j.can_shortage ? `<button class="btn" id="cShort">${L('رفع العجز من ملف CSV', 'Upload shortages (CSV)')}</button>` : ''}${j.can_check && j.published ? `<button class="btn ghost" id="cCheck">${L('افحص التأخير والغياب دلوقتي', 'Run the lateness and no show check now')}</button>` : ''}</div>
    <h3>${L('مفتوحة', 'Open')} <span class="muted num">${open.length}</span></h3>${table(open)}
    <h3 style="margin-top:18px">${L('مقفولة', 'Closed')}</h3>${table(j.cases.filter(c => c.status === 'closed'))}`;
  $('#cNew', el) && ($('#cNew', el).onclick = () => caseOpenDialog(j));
  $('#cShort', el) && ($('#cShort', el).onclick = () => {
    const { el: m, close } = modal({ title: L('رفع العجز', 'Upload shortages'), body: `<p class="muted small">${L('سطر لكل عجز: كود الموظف، اليوم، المبلغ، ملاحظة. كل سطر بيفتح قضية والموظف بيرد قبل أي خصم.', 'One line per shortage: employee code, day, amount, note. Each line opens a case and the employee responds before anything is deducted.')}</p>
      <textarea class="i num" name="csv" rows="7" placeholder="employee_code,day,amount,note&#10;S-007,2026-12-10,350,COD handover short"></textarea><input type="file" accept=".csv,text/csv" id="csvF" style="margin-top:8px">`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('ارفع', 'Upload')}</button>` });
    $('#csvF', m).onchange = async ev => { const f = ev.target.files[0]; if (f) $('[name=csv]', m).value = await f.text(); };
    $('[data-go]', m).onclick = async () => { try { const r = await api('shortageUpload', { csv: $('[name=csv]', m).value }); close();
      toast(L('اتفتح', 'Opened') + ' ' + r.made.length + (r.errors.length ? ' · ' + L('أخطاء', 'errors') + ' ' + r.errors.map(e => e.line + ': ' + errMsg(e.error)).join('، ') : '')); App.pages.cases(el); } catch (er) { fail(er); } };
  });
  $('#cCheck', el) && ($('#cCheck', el).onclick = async () => { try { const r = await api('disciplineCheck', {}); toast(L('قضايا جديدة', 'New cases') + ': ' + (r.made || []).length); App.pages.cases(el); } catch (er) { fail(er); } });
};

async function caseOpenDialog(j, emp) {
  const people = emp ? [emp] : (await get('employees')).employees.filter(e => e.id !== App.me.id && e.role !== 'ceo' && (App.me.role === 'ceo' || !['hr', 'finance', 'admin'].includes(e.role))); // the CEO and the people who run HR, money and IT are only taken to a case by the CEO
  const { el, close } = modal({ title: L('قضية جديدة', 'New case'), body: `<div class="form">
    <label class="f">${L('الموظف', 'Employee')}<select class="i" name="employee_id">${people.map(e => `<option value="${e.id}">${esc(e.code)} · ${esc(nm(e))}</option>`).join('')}</select></label>
    <label class="f">${L('النوع', 'Kind')}<select class="i" name="kind"><option value="conduct">${kindTxt('conduct')}</option><option value="gross">${kindTxt('gross')}</option><option value="shortage">${kindTxt('shortage')}</option></select></label>
    <label class="f" data-for="gross" hidden>${L('المخالفة الجسيمة', 'Gross misconduct')}<select class="i" name="item">${(j.gross || []).map(g => `<option value="${g.key}">${esc(L(g.label_ar, g.label))}</option>`).join('')}</select></label>
    <div class="form two" data-for="shortage" hidden><label class="f">${L('المبلغ', 'Amount')}<input class="i num" type="number" step="0.01" name="amount"></label><label class="f">${L('اليوم', 'Day')}<input class="i" type="date" name="day" value="${todayISO()}"></label></div>
    <label class="f">${L('التقرير: اللي حصل بالتفصيل (الموظف هيشوفه)', 'Report: what happened in detail (the employee sees it)')}<textarea class="i" name="report" rows="5"></textarea></label>
    <label class="f">${L('الأدلة (اختياري)', 'Evidence (optional)')}<input class="i" name="evidence"></label></div>
    <p class="muted small">${L('الموظف هيوصله إشعار وقدامه 3 أيام عمل يرد قبل أي قرار. لو اتكرر نفس النوع خلال 12 شهر القضية بتتصعد للموارد البشرية.', 'The employee is notified and has 3 working days to respond before any decision. A repeat of the same kind within 12 months is escalated to HR.')}</p>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('افتح القضية', 'Open the case')}</button>` });
  const sync = () => { const k = $('[name=kind]', el).value; $$('[data-for]', el).forEach(x => x.hidden = x.dataset.for !== k); };
  $('[name=kind]', el).onchange = sync; sync();
  $('[data-go]', el).onclick = async ev => { const f = formData(el); busy(ev.target, true);
    try { const r = await api('caseOpen', f); close(); location.hash = '#/cases/' + r.case.id; } catch (er) { busy(ev.target, false); fail(er); } };
}

async function caseView(el, id) {
  const j = await get('case', { id }); const c = j.case; const can = c.can; const self = c.employee.id === App.me.id;
  setTitle(c.number);
  const who = (n, at) => `<div class="muted small">${esc(n || L('النظام', 'The system'))} · ${fmtDate(at)}</div>`;
  const ta = (name, ph) => `<textarea class="i" name="${name}" rows="4" placeholder="${esc(ph)}"></textarea>`;
  el.innerHTML = `<div class="card" style="margin-bottom:14px"><div class="row sb" style="flex-wrap:wrap;gap:8px"><div><h2 style="margin:0"><span class="num">${esc(c.number)}</span> · ${kindTxt(c.kind)}</h2>
      <div class="muted">${esc(nm(c.employee))} <span class="num">${esc(c.employee.code)}</span></div></div><div class="row" style="gap:6px">${caseChip(c.status)}${+c.escalated ? `<span class="chip bad">${L('متصعدة للموارد البشرية', 'Escalated to HR')}</span>` : ''}${+c.auto ? `<span class="chip">${L('اتفتحت أوتوماتيك', 'Opened automatically')}</span>` : ''}</div></div>
    <div class="tl" style="margin-top:12px">${['awaiting_response', 'under_review', 'decided', 'appealed', 'closed'].map(s => `<div class="st ${s === c.status ? 'now' : ''}">${esc(L(...CASE_ST[s].slice(0, 2)))}</div>`).join('')}</div></div>
    <div class="grid g2">
    <div class="card"><h3>1. ${L('التقرير', 'Report')}</h3><b>${caseTitle(c)}</b><p style="white-space:pre-wrap">${esc(c.report || '')}</p>${+c.amount ? `<div class="kv"><div><span>${L('المبلغ', 'Amount')}</span><b>${egpTxt(c.amount)}</b></div></div>` : ''}
      ${c.evidence ? `<div class="muted small">${L('الأدلة', 'Evidence')}: ${esc(c.evidence)}</div>` : ''}${who(c.opened_by_name, c.created_at)}</div>
    <div class="card"><h3>2. ${L('رد الموظف', 'Employee\'s response')}</h3>${c.response ? `<p style="white-space:pre-wrap">${esc(c.response)}</p>${who(nm(c.employee), c.responded_at)}`
      : `<p class="muted">${L('لسه مفيش رد. آخر ميعاد', 'No response yet. Deadline')}: <b>${fmtDate(c.response_due)}</b></p>`}
      ${can.respond ? `<div class="form">${ta('response', L('اكتب اللي حصل من ناحيتك. ردك بيتقرا قبل أي قرار.', 'Give your side. Your response is read before any decision.'))}<button class="btn pri" id="cResp">${L('ابعت ردي', 'Send my response')}</button></div>` : ''}</div>
    <div class="card"><h3>3. ${L('القرار', 'Decision')}</h3>${c.decision ? `<b>${esc(L(...(CASE_DEC[c.decision] || [c.decision, c.decision])))}</b>${c.warning ? ` ${wsChip(c.warning.step)}${c.warning.status === 'cancelled' ? ` <span class="chip sm">${L('اتلغى', 'Cancelled')}</span>` : ''}` : ''}
        <p style="white-space:pre-wrap">${esc(c.decision_note || '')}</p>${who(c.decided_by_name, c.decided_at)}${c.status === 'decided' && c.appeal_due ? `<div class="note">${L('التظلم مفتوح لحد', 'Appeal open until')} <b>${fmtDate(c.appeal_due)}</b></div>` : ''}`
      : `<p class="muted">${c.status === 'awaiting_response' ? L('القرار بيتاخد بعد رد الموظف أو بعد ما ميعاد الرد يعدي.', 'The decision is taken after the response, or once the response deadline passes.') : L('مستني القرار من المدير المباشر أو الموارد البشرية.', 'Waiting for the line manager or HR to decide.')}</p>`}
      ${can.decide ? `<div class="form"><label class="f">${L('القرار', 'Decision')}<select class="i" name="decision">${(c.kind === 'shortage' ? ['repay', 'repay_terminate', 'no_action'] : c.kind === 'gross' || c.kind === 'abandonment' ? ['termination', 'warning', 'no_action'] : ['warning', 'no_action', 'termination']).map(d => `<option value="${d}">${esc(L(...CASE_DEC[d]))}${d === 'warning' ? ' · ' + t('ws_' + (j.next_step === 'termination' ? 'final' : j.next_step)) : ''}</option>`).join('')}</select></label>
        ${ta('note', L('سبب القرار (الموظف هيشوفه)', 'The reason for the decision (the employee sees it)'))}<button class="btn pri" id="cDec">${L('سجل القرار', 'Record the decision')}</button></div>` : ''}</div>
    <div class="card"><h3>4. ${L('التظلم', 'Appeal')}</h3>${c.appeal ? `<p style="white-space:pre-wrap">${esc(c.appeal)}</p>${who(nm(c.employee), c.appealed_at)}` : `<p class="muted">${L('مفيش تظلم.', 'No appeal.')}</p>`}
      ${c.appeal_decision ? `<div class="note ${c.appeal_decision === 'upheld' ? '' : 'good'}"><b>${esc(L(...APPEAL_OUT[c.appeal_decision]))}</b> · ${c.appeal_role === 'ceo' ? L('قرار الرئيس التنفيذي (نهائي)', 'CEO decision (final)') : L('قرار الموارد البشرية', 'HR decision')}<p style="white-space:pre-wrap;margin:6px 0 0">${esc(c.appeal_note || '')}</p>${who(c.appeal_by_name, c.appeal_decided_at)}</div>` : ''}
      ${can.appeal ? `<div class="form">${ta('appeal', L('ليه شايف القرار مش مظبوط؟', 'Why do you think the decision is not right?'))}<button class="btn pri" id="cApp">${L('قدم التظلم', 'Submit the appeal')}</button></div>` : ''}
      ${can.appeal_decide ? `<div class="form">${c.status === 'closed' ? `<div class="note warn">${L('الموارد البشرية قررت. قرارك كرئيس تنفيذي بيلغي قرارهم.', 'HR has decided. Your decision as CEO overrides theirs.')}</div>` : ''}<label class="f">${L('قرار التظلم', 'Appeal decision')}<select class="i" name="outcome">${Object.keys(APPEAL_OUT).map(k => `<option value="${k}">${esc(L(...APPEAL_OUT[k]))}</option>`).join('')}</select></label>
        ${ta('anote', L('السبب', 'Reason'))}<button class="btn pri" id="cAppD">${L('سجل قرار التظلم', 'Record the appeal decision')}</button></div>` : ''}</div></div>
    ${j.history.length ? `<div class="card" style="margin-top:14px"><h3>${self ? L('قضاياك التانية', 'Your other cases') : L('قضايا تانية لنفس الموظف', 'Other cases for this employee')}</h3>${j.history.map(h => `<div class="li"><a href="#/cases/${h.id}" class="num"><b>${esc(h.number)}</b></a><span class="grow">${kindTxt(h.kind)} · ${caseTitle(h)}</span>${caseChip(h.status)}</div>`).join('')}</div>` : ''}`;
  const go = (btn, action, body, msg) => { $(btn, el) && ($(btn, el).onclick = async ev => { busy(ev.target, true); try { await api(action, body()); toast(msg); caseView(el, id); } catch (er) { busy(ev.target, false); fail(er); } }); };
  go('#cResp', 'caseRespond', () => ({ id, response: $('[name=response]', el).value }), L('ردك اتبعت', 'Your response is sent'));
  go('#cDec', 'caseDecide', () => ({ id, decision: $('[name=decision]', el).value, note: $('[name=note]', el).value }), L('القرار اتسجل والموظف وصله إشعار', 'Decision recorded and the employee is notified'));
  go('#cApp', 'caseAppeal', () => ({ id, appeal: $('[name=appeal]', el).value }), L('التظلم اتبعت للموارد البشرية والرئيس التنفيذي', 'Appeal sent to HR and the CEO'));
  go('#cAppD', 'caseAppealDecide', () => ({ id, outcome: $('[name=outcome]', el).value, note: $('[name=anote]', el).value }), L('قرار التظلم اتسجل', 'Appeal decision recorded'));
}

/* ---------- settings: the penalties regulation (the CEO edits it) ---------- */
function penaltiesSettings(box, s) {
  const p = s.penalties; const isCeo = ['ceo', 'admin'].includes(App.me.role); const dis = isCeo ? '' : 'disabled';
  const num = (k, l, v, opt = {}) => `<label class="f">${l}<input class="i num" type="number" step="any" data-pk="${k}" ${opt.pct ? 'data-pct="1"' : ''} value="${v === null || v === undefined ? '' : opt.pct ? +(v * 100).toFixed(3) : v}" placeholder="${opt.ph || ''}" ${dis}></label>`;
  box.innerHTML = `<div class="card" style="grid-column:1/-1"><h3>${L('لائحة الجزاءات', 'Penalties regulation')}</h3><p class="muted small">${L('اللي اتفقنا عليه مع الرئيس التنفيذي. كل رقم هنا بيتكتب في قواعد العمل المنشورة. التعديل للرئيس التنفيذي بس.', 'As agreed with the CEO. Every number here is written into the published work rules. Only the CEO edits it.')}</p>
    <h4>${L('شرايح التأخير (بالدقايق من ميعاد البداية)', 'Lateness tiers (minutes after the start time)')}</h4>
    <div class="stack" id="tiers">${p.late_tiers.map(([u, r], i) => `<div class="row" style="gap:8px" data-tier="${i}"><label class="f">${L('لحد (دقيقة، فاضي = أي مدة أطول)', 'Up to (minutes, empty = anything longer)')}<input class="i num" type="number" data-up value="${u ?? ''}" ${dis}></label><label class="f">${L('% من أجر اليوم', '% of a day\'s pay')}<input class="i num" type="number" step="any" data-rate value="${+(r * 100).toFixed(3)}" ${dis}></label></div>`).join('')}</div>
    <div class="form two" style="margin-top:10px">${num('no_show_days', L('الغياب من غير إذن: أيام خصم', 'No show: days deducted'), p.no_show_days)}${num('late_verbal_at', L('لفت نظر شفهي عند تأخير رقم', 'Verbal warning at late day number'), p.late_verbal_at)}
      ${num('late_written_at', L('إنذار كتابي عند تأخير رقم', 'Written warning at late day number'), p.late_written_at)}${num('abandon_consecutive', L('انقطاع: أيام غياب ورا بعض', 'Abandonment: no shows in a row'), p.abandon_consecutive)}
      ${num('abandon_year', L('انقطاع: أيام غياب في السنة', 'Abandonment: no shows in a year'), p.abandon_year)}${num('shortage_terminate_within_months', L('العجز التاني خلال (شهور) = إنهاء خدمة', 'Second shortage within (months) = termination'), p.shortage_terminate_within_months)}
      ${num('shortage_max_days_per_month', L('العجز: أقصى خصم في الشهر (أيام، فاضي = كامل مرة واحدة)', 'Shortage: max recovery a month (days, empty = all at once)'), p.shortage_max_days_per_month, { ph: L('كامل', 'in full') })}
      ${num('response_days', L('أيام عمل لرد الموظف', 'Working days for the response'), p.response_days)}${num('appeal_days', L('أيام عمل للتظلم', 'Working days to appeal'), p.appeal_days)}
      ${num('exp_verbal', L('لفت النظر بيقف بعد (شهور)', 'Verbal stops counting after (months)'), p.expiry_months.verbal)}${num('exp_written', L('الكتابي والنهائي بيقف بعد (شهور)', 'Written and final stop after (months)'), p.expiry_months.final)}
      ${num('cap_days', L('سقف خصم الجزاءات في الشهر (أيام)', 'Monthly cap on penalty deductions (days)'), p.cap_days)}</div>
    <label class="check"><input type="checkbox" data-pk="cap_enabled" ${p.cap_enabled ? 'checked' : ''} ${dis}> ${L('شغل سقف الخصم الشهري (مقفول بقرار الرئيس التنفيذي، المحامي يأكد)', 'Turn on the monthly deduction cap (off by the CEO\'s decision; the lawyer to confirm)')}</label>
    <label class="f" style="margin-top:10px">${L('المخالفات الجسيمة: سطر لكل واحدة، عربي | إنجليزي', 'Gross misconduct: one per line, Arabic | English')}<textarea class="i" id="grossL" rows="7" ${dis}>${esc(p.gross.map(g => g.label_ar + ' | ' + g.label).join('\n'))}</textarea></label>
    <p class="muted small">${L('خصومات على الإنذارات: متأجلة لحد ما نتفق.', 'Deductions attached to warnings: parked until agreed.')}</p>
    ${isCeo ? `<button class="btn pri" id="savePen">${t('save')}</button>` : ''}</div>`;
  $('#savePen', box) && ($('#savePen', box).onclick = async () => {
    const v = JSON.parse(JSON.stringify(p)); const g = k => { const i = $(`[data-pk="${k}"]`, box); return i.value === '' ? null : +i.value; };
    ['no_show_days', 'late_verbal_at', 'late_written_at', 'abandon_consecutive', 'abandon_year', 'shortage_terminate_within_months', 'shortage_max_days_per_month', 'response_days', 'appeal_days', 'cap_days'].forEach(k => v[k] = g(k));
    v.expiry_months = { verbal: g('exp_verbal'), written_1: g('exp_written'), written_2: g('exp_written'), final: g('exp_written') };
    v.cap_enabled = $('[data-pk="cap_enabled"]', box).checked;
    v.late_tiers = $$('[data-tier]', box).map(r => [$('[data-up]', r).value === '' ? null : +$('[data-up]', r).value, +$('[data-rate]', r).value / 100]);
    const old = Object.fromEntries(p.gross.map(x => [x.label, x.key]));
    v.gross = $('#grossL', box).value.split('\n').map(x => x.trim()).filter(Boolean).map((x, i) => { const [ar, en] = x.split('|').map(y => y.trim()); return { key: old[en] || 'g' + (i + 1), label: en || ar, label_ar: ar }; });
    try { await api('settingsSave', { key: 'penalties', value: v }); s.penalties = v; toast(L('اتحفظ وقواعد العمل اتحدثت', 'Saved and the work rules are updated')); } catch (e) { fail(e); }
  });
}
