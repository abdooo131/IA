/* People of Shiply · KPIs, commission, payroll and payslips */
'use strict';

const curMonth = () => todayISO().slice(0, 7);
const monthPick = (m, id = 'mon') => `<input class="i" type="month" id="${id}" value="${m}" style="width:170px">`;
const kpiVal = (v, unit) => v === null || v === undefined ? '<span class="muted">—</span>' : `<span class="num">${unit === 'EGP' ? money(v) : (Math.round(v * 10) / 10).toLocaleString('en')}</span>${unit === '%' ? '%' : unit === 'EGP' ? ' ' + t('egp') : ''}`;
const achBar = a => a === null || a === undefined ? '' : `<div class="bar"><i style="width:${Math.min(100, a * 100)}%;background:${a >= 1 ? 'var(--good)' : a >= 0.8 ? 'var(--warn)' : 'var(--bad)'}"></i></div><span class="small num">${Math.round(a * 100)}%</span>`;
const PAY_K = { basic: ['الأساسي', 'Basic'], allowances: ['البدلات', 'Allowances'], overtime: ['وقت إضافي', 'Overtime'], commission: ['عمولة', 'Commission'], expenses: ['مصروفات مستردة', 'Expenses refunded'],
  adjust: ['تسوية', 'Adjustment'], partial_month: ['أيام قبل التعيين أو بعد الترك', 'Days outside employment'], unpaid_leave: ['إجازة بدون مرتب', 'Unpaid leave'], absence: ['غياب', 'Absence'],
  lateness: ['أيام تأخير بعد فترة السماح', 'Late days after the grace period'], advance: ['قسط سلفة', 'Advance instalment'], insurance: ['تأمينات (حصة الموظف)', 'Social insurance (employee share)'], income_tax: ['ضريبة كسب العمل', 'Income tax'],
  kpi_bonus: ['مكافأة مؤشرات الأداء', 'KPI bonus'], short_hours: ['ساعات ناقصة (مواعيد مرنة)', 'Missing hours (flexible)'],
  no_show_penalty: ['جزاء الغياب من غير إذن', 'No show penalty'], cash_shortage: ['عجز في العهدة', 'Cash shortage'], carried_from_last_month: ['باقي من الشهر اللي فات', 'Left over from last month'],
  holiday_work: ['شغل في إجازة رسمية أو يوم راحة', 'Work on an official holiday or rest day'], carried_forward: ['يترحل للشهر الجاي', 'Carried to next month'] };
const payK = k => L(...(PAY_K[k] || [k, k]));
const runChip = s => `<span class="chip ${{ draft: '', submitted: 'warn', approved: 'info', paid: 'good' }[s] || ''}">${esc(t('pr_' + s))}</span>`;

/* ---------------- payroll (finance, CEO) ---------------- */
App.pages.payroll = async (el, arg) => {
  if (arg && /^\d+$/.test(arg)) return payrollRun(el, +arg);
  setTitle(t('m_payroll'));
  const j = await get('payrollRuns');
  el.innerHTML = `<div class="row sb" style="margin-bottom:14px;flex-wrap:wrap;gap:8px"><div class="muted small" style="max-width:640px">${L('المرتب بيتحسب من الأجر والحضور والإجازات والوقت الإضافي والسلف والمصروفات والعمولة. المالية بتراجع وتعدل، والرئيس التنفيذي بيعتمد، وبعد التحويل القسائم بتوصل للموظفين.', 'Pay is worked out from salary, attendance, leave, overtime, advances, expenses and commission. Finance reviews and adjusts, the CEO approves, and once paid every employee gets their payslip.')}</div>
      <div class="row">${j.can_run ? `${monthPick(j.next)}<button class="btn pri" id="mk">${L('جهز مرتبات الشهر', 'Prepare this month')}</button><button class="btn ghost" id="rates">${L('النسب والقواعد', 'Rates and rules')}</button>` : ''}<button class="btn ghost" id="advAll">${L('دفتر السلف', 'Advances ledger')}</button>${j.can_early ? `<button class="btn ghost" id="early">${L('اسمح بمرتبات قبل آخر الشهر', 'Allow an early payroll')}</button>` : ''}</div></div>
    ${Object.keys(j.early || {}).length ? `<div class="card" style="margin-bottom:12px">${Object.entries(j.early).map(([m, x]) => `<div class="li"><span class="chip warn">${L('مسموح بدري', 'Early run allowed')}</span><b class="num">${esc(m)}</b><div class="grow muted small">${esc(x.reason || '')} · ${fmtDate(x.at)}</div></div>`).join('')}</div>` : ''}
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الشهر', 'Month')}</th><th>${L('الحالة', 'Status')}</th><th>${L('عدد الموظفين', 'People')}</th><th>${L('الإجمالي', 'Gross')}</th><th>${L('الصافي', 'Net')}</th></tr></thead><tbody>
    ${j.runs.map(r => `<tr class="click" data-id="${r.id}"><td class="num"><b>${r.month}</b></td><td>${runChip(r.status)}</td><td class="num">${r.totals?.people ?? ''}</td><td class="num">${money(r.totals?.gross)}</td><td class="num"><b>${money(r.totals?.net)}</b></td></tr>`).join('')
      || `<tr><td colspan="5" class="empty">${L('لسه مفيش مرتبات اتجهزت', 'No payroll prepared yet')}</td></tr>`}</tbody></table></div>`;
  $$('[data-id]', el).forEach(r => r.onclick = () => location.hash = '#/payroll/' + r.dataset.id);
  $('#mk') && ($('#mk').onclick = async ev => { busy(ev.target, true); try { const r = await api('payrollCreate', { month: $('#mon').value }); location.hash = '#/payroll/' + r.id; } catch (e) { fail(e); busy(ev.target, false); } });
  $('#rates') && ($('#rates').onclick = () => ratesDialog());
  $('#advAll').onclick = async () => { const a = await get('advances', { all: 1 }); modal({ title: L('دفتر السلف', 'Advances ledger'), wide: true, body: advancesTable(a.advances, true) + `<p class="muted small">${L('المدفوع محسوب من مرتبات اتعتمدت أو اتحولت. آخر مرتب لحد ساب الشركة والمخالصة بيخصموا الباقي كله.', 'Paid counts payroll runs that are approved or paid. A leaver\'s last pay and final settlement take the whole remaining balance.')}</p>`, foot: `<button class="btn ghost" data-x>${t('close')}</button>` }); };
  $('#early') && ($('#early').onclick = () => {
    const { el: m, close } = modal({ title: L('مرتبات قبل آخر الشهر', 'Payroll before the month ends'), body: `<div class="form"><label class="f">${L('الشهر', 'Month')}<input class="i" type="month" name="month" value="${curMonth()}"></label><label class="f">${L('السبب (إجباري، بيتسجل)', 'Reason (required, recorded)')}<textarea class="i" name="reason"></textarea></label>
      <p class="muted small">${L('الغياب والتأخير في آخر أيام الشهر ورفع أرقام التجار ممكن يفوتوا. المالية تقدر تجهز وتبعت الشهر ده بعد إذنك.', 'Absences and lateness in the last days and the merchant upload may be missed. Finance can then prepare and send this month.')}</p></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('اسمح', 'Allow')}</button>` });
    $('[data-go]', m).onclick = async () => { try { await api('payrollEarly', { early: 1, ...formData(m) }); close(); toast(L('اتسجل', 'Recorded')); App.go(); } catch (e) { fail(e); } };
  });
};
/** Each advance: amount, instalments, paid so far and what is left. */
function advancesTable(rows, who) {
  if (!rows.length) return `<div class="empty">${L('مفيش سلف', 'No advances')}</div>`;
  return `<div class="tablewrap"><table class="tbl"><thead><tr>${who ? `<th>${L('الموظف', 'Employee')}</th>` : ''}<th>${L('اتوافق عليها', 'Approved')}</th><th>${L('المبلغ', 'Amount')}</th><th>${L('القسط', 'Instalment')}</th><th>${L('اتدفع', 'Paid')}</th><th>${L('الباقي', 'Remaining')}</th></tr></thead><tbody>
    ${rows.map(a => `<tr>${who ? `<td>${esc(nm(a))} <span class="muted small num">${esc(a.code)}</span>${a.left_at ? ` <span class="chip sm">${L('آخر يوم', 'Last day')} ${fmtDate(a.left_at)}</span>` : ''}</td>` : ''}<td class="num">${fmtDate(a.approved_at)}</td><td class="num">${money(a.amount)}</td><td class="num">${money(a.per)} × ${a.instalments}</td>
      <td class="num">${money(a.paid)}${a.payments.length ? `<div class="muted small">${a.payments.map(p => esc(p.month)).join('، ')}</div>` : ''}</td><td class="num"><b>${money(a.remaining)}</b></td></tr>`).join('')}</tbody></table></div>`;
}

async function ratesDialog() {
  const j = await get('settings').catch(() => null);
  const p = j ? j.settings.payroll : null;
  if (!p) return toast(L('محتاج صلاحية الإعدادات', 'Needs settings access'));
  const n = (sec, k, l, step = 'any') => `<label class="f">${l}<input class="i num" type="number" step="${step}" data-sec="${sec}" data-k="${k}" value="${p[k]}"></label>`;
  const { el, close } = modal({ title: L('النسب والقواعد', 'Rates and rules'), wide: true, body: `<p class="chip warn" style="white-space:normal">${L('المالية تراجع كل رقم هنا مع المحاسب قبل أول مرتب حقيقي.', 'Finance checks every value here with the accountant before the first real payroll.')}</p>
    <h4>${L('المرتبات', 'Payroll')}</h4><div class="form two">${n('payroll', 'daily_divisor', L('أيام الشهر لحساب اليوم', 'Days used for a day\'s pay'))}${n('payroll', 'hours_per_day', L('ساعات اليوم', 'Hours a day'))}
      ${n('payroll', 'ot_day', L('معامل الوقت الإضافي نهارا', 'Overtime rate, day'))}${n('payroll', 'ot_night', L('معامل الوقت الإضافي ليلا', 'Overtime rate, night'))}
      ${n('payroll', 'late_penalty_day', L('خصم كل يوم تأخير (جزء من اليوم، 0.02 = 2%)', 'Deduction per late day (share of a day, 0.02 = 2%)'))}${n('payroll', 'ins_employee_rate', L('تأمينات الموظف', 'Insurance, employee share'))}
      ${n('payroll', 'ins_employer_rate', L('تأمينات الشركة', 'Insurance, company share'))}${n('payroll', 'ins_max_wage', L('أقصى أجر تأميني', 'Maximum insured wage'))}${n('payroll', 'tax_exemption', L('الإعفاء الشخصي السنوي', 'Annual personal exemption'))}
      <label class="check full"><input type="checkbox" data-sec="payroll" data-k="deduct_absence" ${p.deduct_absence ? 'checked' : ''}> ${L('اخصم أيام الغياب', 'Deduct absent days')}</label>
      <label class="check full"><input type="checkbox" data-sec="payroll" data-k="tax_insurance_after_probation" ${p.tax_insurance_after_probation ? 'checked' : ''}> ${L('التأمينات والضريبة تبدأ بعد التثبيت', 'Insurance and tax start after probation')}</label></div>
    <p class="muted small">${L('خطط العمولة والمكافأة لكل وظيفة في الإعدادات، ولكل موظف في ملفه.', 'Commission and bonus plans are set per job in Settings and per person in their file.')}</p>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', el).onclick = async () => {
    const v = { payroll: {} };
    $$('[data-sec]', el).forEach(i => v[i.dataset.sec][i.dataset.k] = i.type === 'checkbox' ? i.checked : +i.value);
    try { await api('settingsSave', { key: 'payroll', value: v.payroll }); close(); toast(L('اتحفظ', 'Saved')); } catch (e) { fail(e); }
  };
}

async function payrollRun(el, id) {
  const j = await get('payrollRun', { id }); const r = j.run, T = r.totals || {};
  setTitle(t('m_payroll') + ' ' + fmtMonth(r.month));
  const draft = r.status === 'draft' && j.can_run;
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/payroll">← ${t('back')}</a><div style="flex:1"></div>${runChip(r.status)}</div>
    <div class="stats" style="margin-bottom:14px"><div class="stat"><div class="v num">${T.people || 0}</div><div class="l">${L('موظف', 'People')}</div></div>
      <div class="stat"><div class="v num">${money(T.gross)}</div><div class="l">${L('الإجمالي', 'Gross')}</div></div><div class="stat"><div class="v num">${money(T.deductions)}</div><div class="l">${L('الاستقطاعات', 'Deductions')}</div></div>
      <div class="stat"><div class="v num">${money(T.net)}</div><div class="l">${L('الصافي للتحويل', 'Net to pay')}</div></div></div>
    <div class="row" style="gap:8px;margin-bottom:12px;flex-wrap:wrap">
      ${draft ? `<button class="btn ghost" id="recalc">↻ ${L('احسب تاني', 'Recalculate')}</button><button class="btn pri" id="submit">${L('ابعت للرئيس التنفيذي للاعتماد', 'Send to the CEO for approval')}</button>` : ''}
      ${r.status === 'submitted' ? `<span class="muted">${App.me.role === 'ceo' ? L('وافق عليها من فوق، أو رجعها للمالية بملاحظة.', 'Approve it above, or send it back to finance with a note.') : L('مستنية موافقة المدير التنفيذي.', 'Waiting for the CEO to approve.')}</span>` : ''}
      ${r.status === 'approved' && j.can_run ? `<button class="btn good" id="paid">${L('اتحولت، ابعت القسائم', 'Paid: send payslips')}</button>` : ''}
      ${['approved', 'paid'].includes(r.status) ? `<button class="btn ghost" id="bankFile" data-id="${r.id}">⬇ ${L('ملف التحويل للبنك', 'Bank transfer file')}</button>` : ''}
      <span class="muted small">${L('اضغط على أي موظف لتفاصيل المرتب', 'Click anyone for the breakdown')}</span></div>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الموظف', 'Employee')}</th><th>${L('الإجمالي', 'Gross')}</th><th>${L('الاستقطاعات', 'Deductions')}</th><th>${L('الصافي', 'Net')}</th><th></th></tr></thead><tbody>
    ${j.lines.map(l => `<tr class="click" data-line="${l.id}"><td><b>${esc(nm(l))}</b><div class="muted small"><span class="num">${esc(l.code)}</span> · ${esc(l.title || '')}${l.emp_status === 'probation' ? ' · ' + t('st_probation') : ''}</div></td>
      <td class="num">${money(l.data.gross)}</td><td class="num">${money(l.data.total_deductions)}</td><td class="num"><b>${money(l.data.net)}</b></td><td>${l.adjustments.length ? `<span class="chip warn sm">${L('تسوية', 'Adjusted')}</span>` : ''}</td></tr>`).join('')}</tbody></table></div>`;
  const act = async (a, b, ok) => { try { await api(a, { id, ...b }); toast(ok); App.refreshBadges(); App.go(); } catch (e) { fail(e); } };
  $('#recalc') && ($('#recalc').onclick = () => act('payrollRecalc', {}, L('اتحسبت', 'Recalculated')));
  $('#submit') && ($('#submit').onclick = async () => { if (await confirmBox(L('المرتبات هتتقفل وتروح للرئيس التنفيذي للاعتماد.', 'The payroll is locked and sent to the CEO for approval.'))) act('payrollSubmit', {}, L('اتبعتت', 'Sent')); });
  $('#paid') && ($('#paid').onclick = async () => { if (await confirmBox(L('علم عليها اتدفعت؟ كل موظف هيوصله إشعار بالقسيمة.', 'Mark as paid? Every employee is told their payslip is ready.'))) act('payrollPaid', {}, L('القسائم اتبعتت', 'Payslips sent')); });
  $$('[data-line]', el).forEach(tr => tr.onclick = () => {
    const l = j.lines.find(x => x.id == tr.dataset.line);
    const { el: m, close } = modal({ title: esc(nm(l)) + ' · ' + r.month, wide: true, body: slipBody(l.data) + (draft ? `<h4 style="margin-top:16px">${L('تسويات', 'Adjustments')}</h4>
      <div id="adj">${(l.adjustments.length ? l.adjustments : [{ label: '', amount: '' }]).map(adjRow).join('')}</div><button class="btn ghost sm" id="addAdj">+ ${L('سطر', 'Line')}</button>
      <p class="muted small">${L('مبلغ موجب = إضافة، سالب = خصم. اكتب السبب.', 'Positive adds, negative deducts. Write the reason.')}</p>` : ''),
      foot: draft ? `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` : `<button class="btn ghost" data-x>${t('close')}</button>` });
    if (!draft) return;
    $('#addAdj', m).onclick = () => $('#adj', m).insertAdjacentHTML('beforeend', adjRow({ label: '', amount: '' }));
    $('[data-go]', m).onclick = async () => { const adj = $$('.adjrow', m).map(rw => ({ label: $('[name=lbl]', rw).value, amount: $('[name=amt]', rw).value }));
      try { await api('payrollAdjust', { line_id: l.id, adjustments: adj }); close(); App.go(); } catch (e) { fail(e); } };
  });
}
const adjRow = a => `<div class="row adjrow" style="gap:8px;margin-bottom:6px"><input class="i" name="lbl" placeholder="${L('السبب', 'Reason')}" value="${esc(a.label)}" style="flex:1"><input class="i num" type="number" name="amt" value="${a.amount}" style="width:140px"></div>`;
function slipBody(d, { details = true } = {}) {
  const note = x => x.from ? (x.k === 'expenses' ? L('من شهر ', 'from ') + x.from : String(x.note).replace(/ · from (\d{4}-\d{2})$/, ' · ' + L('من شهر ', 'from ') + '$1')) : x.k === 'expenses' ? L('مش خاضعة للضريبة', 'not taxed') : x.k === 'advance' && x.note === 'final' ? L('الباقي كله (آخر مرتب)', 'all that is left (last pay)') : x.note;
  const rows = (list, sign) => list.map(x => `<tr><td>${payK(x.k)}${x.note !== undefined && x.note !== '' ? ` <span class="muted small">(${esc(note(x))})</span>` : ''}</td><td class="num" style="text-align:end">${sign}${money(x.amount)}</td></tr>`).join('');
  return `<div class="grid g2" style="gap:14px"><div><h4>${L('المستحقات', 'Earnings')}</h4><table class="tbl slip">${rows(d.earnings, '')}<tr class="tot"><td>${L('الإجمالي', 'Gross')}</td><td class="num" style="text-align:end">${money(d.gross)}</td></tr></table></div>
    <div><h4>${L('الاستقطاعات', 'Deductions')}</h4><table class="tbl slip">${rows(d.deductions, '−') || `<tr><td class="muted">—</td><td></td></tr>`}<tr class="tot"><td>${L('الإجمالي', 'Total')}</td><td class="num" style="text-align:end">${money(d.total_deductions)}</td></tr></table></div></div>
    <div class="net-line"><span>${L('صافي المرتب', 'Net pay')}</span><b class="num">${money(d.net)} ${t('egp')}</b></div>
    ${!d.taxed ? `<p class="muted small">${L('فترة اختبار: التأمينات والضريبة بيبدأوا بعد التثبيت.', 'Probation: social insurance and income tax start after confirmation.')}</p>` : ''}
    ${details && d.details ? slipDetails(d.details) : ''}`;
}
/** The working behind the numbers on a payslip: late days, KPIs and bonus, commission by merchant. */
function slipDetails(x) {
  const parts = [];
  if (x.late && x.late.length) parts.push(`<div><b>${L('أيام التأخير', 'Late days')}</b>: ${x.late.map(l => `${fmtDate(l.day)} (<span class="num">${l.minutes}</span> ${t('minutes')}${l.free ? ' · ' + L('مسموح', 'free') : l.rate !== undefined ? ' · <span class="num">' + Math.round(l.rate * 1000) / 10 + '%</span>' : ''})`).join('، ')}</div>`);
  if (x.absent && x.absent.length) parts.push(`<div><b>${L('أيام الغياب', 'Absent days')}</b>: ${x.absent.map(fmtDate).join('، ')}</div>`);
  if (x.penalty_cap) parts.push(`<div><b>${L('سقف الخصم', 'Deduction cap')}</b>: <span class="num">${money(x.penalty_cap.before)}</span> → <span class="num">${money(x.penalty_cap.cap)}</span></div>`);
  if (x.holiday_work && x.holiday_work.length) parts.push(`<div><b>${L('أيام شغل في إجازة أو راحة', 'Days worked on a holiday or rest day')}</b>: ${x.holiday_work.map(d => fmtDate(d.day)).join('، ')}</div>`);
  if (x.overtime_skipped && x.overtime_skipped.length) parts.push(`<div><b>${L('وقت إضافي مش مدفوع', 'Overtime not paid')}</b>: ${x.overtime_skipped.map(o => `${fmtDate(o.day)} (${{ on_leave: L('في إجازة', 'on leave'), no_attendance: L('مفيش حضور', 'no check in'), no_extra_time: L('الانصراف قبل آخر الشيفت', 'checked out before the shift end') }[o.why] || esc(o.why)})`).join('، ')}</div>`);
  if (x.hours) parts.push(`<div><b>${L('الساعات', 'Hours')}</b>: <span class="num">${x.hours.worked}</span> ${L('من', 'of')} <span class="num">${x.hours.required}</span></div>`);
  if (x.kpi) { const s = x.kpi.score; parts.push(`<div><b>${L('مؤشرات الأداء', 'KPIs')}</b>: ${x.kpi.rows.filter(r => r.weight > 0).map(r => `${esc(L(r.label_ar, r.label))} ${r.weight}% → ${r.achievement === null ? '—' : Math.round(r.achievement * 100) + '%'}`).join(' · ')}
    · ${L('النتيجة', 'Score')} <b>${s.score === null ? '—' : Math.round(s.score * 1000) / 10 + '%'}</b> ${s.score === null ? `<span class="txt-warn">${L('ناقص أرقام أو مستهدف', 'numbers or targets missing')}</span>` : s.passed ? '' : `<span class="txt-bad">${L('تحت', 'under')} ${Math.round(s.gate * 100)}%</span>`}</div>`); }
  if (x.commission && x.commission.lines.length) parts.push(`<div><b>${L('العمولة', 'Commission')}</b>: ${x.commission.lines.map(l => `<bdi>${esc(l.client)}</bdi> ${money(l.revenue)} × ${Math.round(l.rate * 1000) / 10}% = <span class="num">${money(l.amount)}</span>`).join(' · ')}</div>`);
  return parts.length ? `<div class="slip-details small">${parts.join('')}</div>` : '';
}

/* ---------------- my payslips ---------------- */
App.pages.payslips = async el => {
  setTitle(t('m_slips'));
  const j = await get('payslips'); const e = j.employee, c = j.company || {};
  const adv = await get('advances').catch(() => ({ advances: [] }));
  const advHtml = adv.advances.length ? `<div class="sec"><h2>${L('سلفي', 'My advances')}</h2></div><div class="card">${advancesTable(adv.advances, false)}</div>` : '';
  el.innerHTML = (j.payslips.length ? `<div class="grid" style="grid-template-columns:220px minmax(0,1fr);align-items:start;gap:16px" id="slipGrid">
      <div class="card" style="padding:8px">${j.payslips.map((p, i) => `<a class="item-row ${i ? '' : 'on'}" data-i="${i}" href="#"><b class="num">${p.month}</b><span class="num muted small">${money(p.data.net)}</span></a>`).join('')}</div>
      <div class="card" id="slip"></div></div>`
    : `<div class="card empty">${L('لسه مفيش قسائم. القسيمة بتظهر هنا بعد ما المرتب يتحول.', 'No payslips yet. A payslip appears here once the month is paid.')}</div>`) + advHtml;
  if (!j.payslips.length) return;
  if (innerWidth < 800) $('#slipGrid').style.gridTemplateColumns = '1fr';
  const show = i => { const p = j.payslips[i];
    $('#slip').innerHTML = `<div class="row sb"><div><h2>${L('قسيمة مرتب', 'Payslip')} <span class="num">${p.month}</span></h2><div class="muted">${esc(L(c.legal_name_ar || c.name_ar || 'شيبلي', c.legal_name || c.name || 'Shiply'))}</div></div><button class="btn ghost" id="pr">🖨 ${L('اطبع', 'Print')}</button></div>
      <div class="kv" style="margin:12px 0"><div><span>${L('الاسم', 'Name')}</span><b>${esc(nm(e))}</b></div><div><span>${L('الكود', 'Code')}</span><b class="num">${esc(e.code)}</b></div><div><span>${L('الوظيفة', 'Title')}</span><b>${esc(e.title || '')}${e.level ? ' · ' + esc(e.level) : ''}</b></div><div><span>${L('اتحول', 'Paid on')}</span><b>${fmtDate(p.paid_at)}</b></div></div>
      ${slipBody(p.data)}`;
    $('#pr').onclick = () => { $('#printArea').innerHTML = `<div class="slip-print" dir="${document.body.dir}">${$('#slip').innerHTML}</div>`; $('#printArea #pr')?.remove(); window.print(); }; };
  $$('[data-i]', el).forEach(a => a.onclick = ev => { ev.preventDefault(); $$('[data-i]', el).forEach(x => x.classList.toggle('on', x === a)); show(+a.dataset.i); });
  show(0);
};

/* bank file: download only when the run is approved and every account is filled in; otherwise say why */
document.addEventListener('click', async e => {
  const b = e.target.closest('#bankFile'); if (!b) return;
  const res = await fetch('api/?a=payrollExport&id=' + b.dataset.id, { credentials: 'same-origin' });
  if ((res.headers.get('content-type') || '').includes('json')) { const j = await res.json().catch(() => ({})); return toast(errMsg(j.error), true); }
  const url = URL.createObjectURL(await res.blob()); const a = document.createElement('a'); a.href = url; a.download = 'payroll.csv'; a.click(); setTimeout(() => URL.revokeObjectURL(url), 2000);
});
