/* People of Shiply · KPIs, commission, payroll and payslips */
'use strict';

const curMonth = () => new Date().toISOString().slice(0, 7);
const monthPick = (m, id = 'mon') => `<input class="i" type="month" id="${id}" value="${m}" style="width:170px">`;
const kpiVal = (v, unit) => v === null || v === undefined ? '<span class="muted">—</span>' : `<span class="num">${unit === 'EGP' ? money(v) : (Math.round(v * 10) / 10).toLocaleString('en')}</span>${unit === '%' ? '%' : unit === 'EGP' ? ' ' + t('egp') : ''}`;
const achBar = a => a === null || a === undefined ? '' : `<div class="bar"><i style="width:${Math.min(100, a * 100)}%;background:${a >= 1 ? 'var(--good)' : a >= 0.8 ? 'var(--warn)' : 'var(--bad)'}"></i></div><span class="small num">${Math.round(a * 100)}%</span>`;
const PAY_K = { basic: ['الأساسي', 'Basic'], allowances: ['البدلات', 'Allowances'], overtime: ['وقت إضافي', 'Overtime'], commission: ['عمولة', 'Commission'], expenses: ['مصروفات مستردة', 'Expenses refunded'],
  adjust: ['تسوية', 'Adjustment'], partial_month: ['أيام قبل التعيين أو بعد الترك', 'Days outside employment'], unpaid_leave: ['إجازة بدون مرتب', 'Unpaid leave'], absence: ['غياب', 'Absence'],
  lateness: ['تأخير فوق المسموح', 'Lateness over the allowance'], advance: ['قسط سلفة', 'Advance instalment'], insurance: ['تأمينات (حصة الموظف)', 'Social insurance (employee share)'], income_tax: ['ضريبة كسب العمل', 'Income tax'] };
const payK = k => L(...(PAY_K[k] || [k, k]));
const runChip = s => `<span class="chip ${{ draft: '', submitted: 'warn', approved: 'info', paid: 'good' }[s] || ''}">${esc(t('pr_' + s))}</span>`;

/* ---------------- KPIs ---------------- */
App.pages.kpis = async (el, arg) => {
  setTitle(t('m_kpi'));
  const m = (arg || '').match(/^\d{4}-\d{2}$/) ? arg : curMonth();
  const j = await get('kpis', { month: m });
  const metricsUsed = [...new Map(j.team.flatMap(p => p.kpis).map(k => [k.key, k])).values()];
  el.innerHTML = `<div class="row sb" style="margin-bottom:14px;flex-wrap:wrap;gap:8px"><div class="row">${monthPick(m)}</div>
      ${j.can_upload ? `<button class="btn pri" id="up">⬆ ${L('ارفع أرقام الشهر', 'Upload this month\'s numbers')}</button>` : ''}</div>
    <div class="card" style="margin-bottom:16px"><h3>${L('مؤشراتي', 'My KPIs')}</h3>
      ${j.mine.length ? `<div class="kpi-grid">${j.mine.map(k => `<div class="kpi"><div class="muted small">${esc(L(k.label_ar, k.label))}${k.source === 'system' ? ` <span class="chip sm">${L('من النظام', 'auto')}</span>` : ''}</div>
        <div class="v">${kpiVal(k.value, k.unit)}</div><div class="muted small">${k.target ? L('المستهدف', 'Target') + ' ' + kpiVal(k.target, k.unit) : L('مفيش مستهدف', 'No target set')}</div><div class="row" style="gap:6px;margin-top:6px">${achBar(k.achievement)}</div></div>`).join('')}</div>`
        : `<div class="muted">${L('مفيش مؤشرات لدورك لسه.', 'No KPIs for your role yet.')}</div>`}</div>
    ${j.team.length ? `<div class="card"><h3>${L('الفريق', 'Team')}</h3><div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الموظف', 'Employee')}</th>${metricsUsed.map(k => `<th>${esc(L(k.label_ar, k.label))}</th>`).join('')}</tr></thead><tbody>
      ${j.team.map(p => `<tr><td><b>${esc(nm(p))}</b><div class="muted small num">${esc(p.code)}</div></td>${metricsUsed.map(mt => { const k = p.kpis.find(x => x.key === mt.key);
        return `<td>${k ? `${kpiVal(k.value, k.unit)}${k.achievement !== null ? `<div class="row" style="gap:6px">${achBar(k.achievement)}</div>` : ''}` : '<span class="muted">·</span>'}</td>`; }).join('')}</tr>`).join('')}</tbody></table></div></div>` : ''}
    <p class="muted small" style="margin-top:12px">${L('الحضور والعملاء الجداد والمتابعات بتتحسب من النظام نفسه. باقي الأرقام (الإيراد، الشحنات، نسبة التسليم) بتترفع كل شهر من النظام الأساسي.', 'Attendance, new clients and follow ups are counted by this system. Other numbers (revenue, shipments, delivery rate) are uploaded monthly from the main system.')}</p>`;
  $('#mon').onchange = e => location.hash = '#/kpis/' + e.target.value;
  $('#up') && ($('#up').onclick = () => {
    const keys = j.metrics.filter(k => (k.source || 'upload') === 'upload').map(k => k.key);
    const { el: md, close } = modal({ title: L('رفع أرقام ', 'Upload numbers for ') + m, wide: true, body: `<p class="muted small">${L('الصق من Excel أو ارفع ملف CSV. الأعمدة: كود الموظف، المؤشر، القيمة، المستهدف. أي خانة فاضية بتفضل زي ما هي.', 'Paste from Excel or choose a CSV file. Columns: employee code, metric, value, target. An empty cell keeps the old value.')}</p>
      <p class="small">${L('المؤشرات', 'Metrics')}: ${keys.map(k => `<code>${k}</code>`).join(' ')}</p>
      <textarea class="i num" id="csv" rows="10" dir="ltr" placeholder="code,metric,value,target\nS-005,revenue_new_clients,85000,100000"></textarea>
      <div class="row" style="margin-top:8px"><input type="file" id="file" accept=".csv,text/csv"><a class="btn ghost sm" id="tpl" href="#">${L('نزل نموذج', 'Download a template')}</a></div><div id="res" class="small" style="margin-top:8px"></div>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('ارفع', 'Upload')}</button>` });
    $('#file', md).onchange = async ev => { const f = ev.target.files[0]; if (f) $('#csv', md).value = (await f.text()).replace(/^﻿/, ''); };
    $('#tpl', md).onclick = ev => { ev.preventDefault(); const rows = ['code,metric,value,target', ...j.team.flatMap(p => p.kpis.filter(k => k.source === 'upload').map(k => `${p.code},${k.key},${k.value ?? ''},${k.target ?? ''}`))];
      const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿' + rows.join('\n')], { type: 'text/csv' })); a.download = `kpis-${m}.csv`; a.click(); };
    $('[data-go]', md).onclick = async ev => { busy(ev.target, true); try { const r = await api('kpiUpload', { month: m, csv: $('#csv', md).value });
      if (r.errors.length) { $('#res', md).innerHTML = `<b>${r.saved}</b> ${L('اتحفظوا', 'saved')}. ${L('مشاكل', 'Problems')}: ` + r.errors.map(e => `${L('سطر', 'row')} ${e.row}: ${esc(e.error)} ${esc(e.code || e.metric || '')}`).join(' · '); busy(ev.target, false); }
      else { close(); toast(`${r.saved} ${L('اتحفظوا', 'saved')}`); App.go(); } } catch (e) { fail(e); busy(ev.target, false); } };
  });
};

/* ---------------- commission ---------------- */
App.pages.commission = async (el, arg) => {
  setTitle(t('m_comm'));
  const m = (arg || '').match(/^\d{4}-\d{2}$/) ? arg : curMonth();
  const j = await get('commission', { month: m }); const p = j.plan;
  el.innerHTML = `<div class="row sb" style="margin-bottom:14px">${monthPick(m)}</div>
    <div class="card" style="margin-bottom:16px;background:var(--soft)"><b>${L('خطة العمولة', 'Commission plan')}</b> <span class="chip warn">${L('مسودة لحد ما تتعتمد', 'Draft until agreed')}</span>
      <div class="small" style="margin-top:6px">${L(`${money(p.per_new_client)} جنيه عن كل عميل جديد عقده اتعتمد في الشهر، و ${p.revenue_rate * 100}% من إيراد العملاء الجداد. بتتصرف لو التحقيق ${Math.round(p.min_achievement * 100)}% من المستهدف أو أكتر.`,
        `EGP ${money(p.per_new_client)} for each new client whose contract is verified in the month, plus ${p.revenue_rate * 100}% of revenue from new clients. Paid when achievement is ${Math.round(p.min_achievement * 100)}% of target or more.`)}</div></div>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('البياع', 'Salesperson')}</th><th>${L('عملاء جداد', 'New clients')}</th><th>${L('الإيراد', 'Revenue')}</th><th>${L('التحقيق', 'Achievement')}</th><th>${L('العمولة', 'Commission')}</th></tr></thead><tbody>
    ${j.rows.map(r => `<tr><td><b>${esc(nm(r))}</b></td><td><span class="num">${r.clients.length}</span>${r.clients.length ? `<div class="muted small">${r.clients.map(c => `<bdi>${esc(c.client)}</bdi>`).join('، ')}</div>` : ''}</td>
      <td>${kpiVal(r.revenue, 'EGP')}${r.target ? `<div class="muted small">${L('من', 'of')} ${money(r.target)}</div>` : ''}</td><td><div class="row" style="gap:6px">${achBar(r.achievement) || `<span class="muted small">${L('مفيش مستهدف', 'No target')}</span>`}</div></td>
      <td><b class="num">${money(r.amount)}</b> ${t('egp')}${!r.gate ? `<div class="txt-bad small">${L('تحت الحد الأدنى', 'Below the minimum')}</div>` : ''}<div class="muted small">${money(r.client_part)} + ${money(r.revenue_part)}</div></td></tr>`).join('')
      || `<tr><td colspan="5" class="empty">—</td></tr>`}</tbody></table></div>
    <p class="muted small" style="margin-top:10px">${L('العمولة بتدخل المرتب لوحدها في نفس الشهر. الإيراد والمستهدف بيترفعوا من صفحة مؤشرات الأداء.', 'Commission goes into the payroll of the same month automatically. Revenue and targets are uploaded on the KPIs page.')}</p>`;
  $('#mon').onchange = e => location.hash = '#/commission/' + e.target.value;
};

/* ---------------- payroll (finance, CEO) ---------------- */
App.pages.payroll = async (el, arg) => {
  if (arg && /^\d+$/.test(arg)) return payrollRun(el, +arg);
  setTitle(t('m_payroll'));
  const j = await get('payrollRuns');
  el.innerHTML = `<div class="row sb" style="margin-bottom:14px;flex-wrap:wrap;gap:8px"><div class="muted small" style="max-width:640px">${L('المرتب بيتحسب من الأجر والحضور والإجازات والوقت الإضافي والسلف والمصروفات والعمولة. المالية بتراجع وتعدل، والرئيس التنفيذي بيعتمد، وبعد التحويل القسائم بتوصل للموظفين.', 'Pay is worked out from salary, attendance, leave, overtime, advances, expenses and commission. Finance reviews and adjusts, the CEO approves, and once paid every employee gets their payslip.')}</div>
      ${j.can_run ? `<div class="row">${monthPick(j.next)}<button class="btn pri" id="mk">${L('جهز مرتبات الشهر', 'Prepare this month')}</button><button class="btn ghost" id="rates">${L('النسب والقواعد', 'Rates and rules')}</button></div>` : ''}</div>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الشهر', 'Month')}</th><th>${L('الحالة', 'Status')}</th><th>${L('عدد الموظفين', 'People')}</th><th>${L('الإجمالي', 'Gross')}</th><th>${L('الصافي', 'Net')}</th></tr></thead><tbody>
    ${j.runs.map(r => `<tr class="click" data-id="${r.id}"><td class="num"><b>${r.month}</b></td><td>${runChip(r.status)}</td><td class="num">${r.totals?.people ?? ''}</td><td class="num">${money(r.totals?.gross)}</td><td class="num"><b>${money(r.totals?.net)}</b></td></tr>`).join('')
      || `<tr><td colspan="5" class="empty">${L('لسه مفيش مرتبات اتجهزت', 'No payroll prepared yet')}</td></tr>`}</tbody></table></div>`;
  $$('[data-id]', el).forEach(r => r.onclick = () => location.hash = '#/payroll/' + r.dataset.id);
  $('#mk') && ($('#mk').onclick = async ev => { busy(ev.target, true); try { const r = await api('payrollCreate', { month: $('#mon').value }); location.hash = '#/payroll/' + r.id; } catch (e) { fail(e); busy(ev.target, false); } });
  $('#rates') && ($('#rates').onclick = () => ratesDialog());
};

async function ratesDialog() {
  const j = await get('settings').catch(() => null);
  const p = j ? j.settings.payroll : null, c = j ? j.settings.commission : null;
  if (!p) return toast(L('محتاج صلاحية الإعدادات', 'Needs settings access'));
  const n = (sec, k, l, step = 'any') => `<label class="f">${l}<input class="i num" type="number" step="${step}" data-sec="${sec}" data-k="${k}" value="${(sec === 'payroll' ? p : c)[k]}"></label>`;
  const { el, close } = modal({ title: L('النسب والقواعد', 'Rates and rules'), wide: true, body: `<p class="chip warn" style="white-space:normal">${L('المالية تراجع كل رقم هنا مع المحاسب قبل أول مرتب حقيقي.', 'Finance checks every value here with the accountant before the first real payroll.')}</p>
    <h4>${L('المرتبات', 'Payroll')}</h4><div class="form two">${n('payroll', 'daily_divisor', L('أيام الشهر لحساب اليوم', 'Days used for a day\'s pay'))}${n('payroll', 'hours_per_day', L('ساعات اليوم', 'Hours a day'))}
      ${n('payroll', 'ot_day', L('معامل الوقت الإضافي نهارا', 'Overtime rate, day'))}${n('payroll', 'ot_night', L('معامل الوقت الإضافي ليلا', 'Overtime rate, night'))}
      ${n('payroll', 'late_penalty_day', L('خصم كل تأخير فوق المسموح (من اليوم)', 'Deduction per late day over allowance (share of a day)'))}${n('payroll', 'ins_employee_rate', L('تأمينات الموظف', 'Insurance, employee share'))}
      ${n('payroll', 'ins_employer_rate', L('تأمينات الشركة', 'Insurance, company share'))}${n('payroll', 'ins_max_wage', L('أقصى أجر تأميني', 'Maximum insured wage'))}${n('payroll', 'tax_exemption', L('الإعفاء الشخصي السنوي', 'Annual personal exemption'))}
      <label class="check full"><input type="checkbox" data-sec="payroll" data-k="deduct_absence" ${p.deduct_absence ? 'checked' : ''}> ${L('اخصم أيام الغياب', 'Deduct absent days')}</label>
      <label class="check full"><input type="checkbox" data-sec="payroll" data-k="tax_insurance_after_probation" ${p.tax_insurance_after_probation ? 'checked' : ''}> ${L('التأمينات والضريبة تبدأ بعد التثبيت', 'Insurance and tax start after probation')}</label></div>
    <h4>${L('خطة العمولة (مسودة)', 'Commission plan (draft)')}</h4><div class="form two">${n('commission', 'per_new_client', L('عن كل عميل جديد (جنيه)', 'Per new client (EGP)'))}${n('commission', 'revenue_rate', L('نسبة من الإيراد', 'Share of revenue'))}${n('commission', 'min_achievement', L('أقل تحقيق للصرف', 'Minimum achievement to pay'))}</div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', el).onclick = async () => {
    const v = { payroll: {}, commission: {} };
    $$('[data-sec]', el).forEach(i => v[i.dataset.sec][i.dataset.k] = i.type === 'checkbox' ? i.checked : +i.value);
    try { await api('settingsSave', { key: 'payroll', value: v.payroll }); await api('settingsSave', { key: 'commission', value: v.commission }); close(); toast(L('اتحفظ', 'Saved')); } catch (e) { fail(e); }
  };
}

async function payrollRun(el, id) {
  const j = await get('payrollRun', { id }); const r = j.run, T = r.totals || {};
  setTitle(t('m_payroll') + ' ' + r.month);
  const draft = r.status === 'draft' && j.can_run;
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/payroll">← ${t('back')}</a><div style="flex:1"></div>${runChip(r.status)}</div>
    <div class="stats" style="margin-bottom:14px"><div class="stat"><div class="v num">${T.people || 0}</div><div class="l">${L('موظف', 'People')}</div></div>
      <div class="stat"><div class="v num">${money(T.gross)}</div><div class="l">${L('الإجمالي', 'Gross')}</div></div><div class="stat"><div class="v num">${money(T.deductions)}</div><div class="l">${L('الاستقطاعات', 'Deductions')}</div></div>
      <div class="stat"><div class="v num">${money(T.net)}</div><div class="l">${L('الصافي للتحويل', 'Net to pay')}</div></div></div>
    <div class="row" style="gap:8px;margin-bottom:12px;flex-wrap:wrap">
      ${draft ? `<button class="btn ghost" id="recalc">↻ ${L('احسب تاني', 'Recalculate')}</button><button class="btn pri" id="submit">${L('ابعت للرئيس التنفيذي للاعتماد', 'Send to the CEO for approval')}</button>` : ''}
      ${r.status === 'submitted' ? `<span class="muted">${L('مستنية الاعتماد في صفحة الموافقات.', 'Waiting for approval in Approvals.')}</span>` : ''}
      ${r.status === 'approved' && j.can_run ? `<button class="btn good" id="paid">${L('اتحولت، ابعت القسائم', 'Paid: send payslips')}</button>` : ''}
      ${r.status !== 'draft' ? `<a class="btn ghost" href="api/?a=payrollExport&id=${r.id}">⬇ ${L('ملف التحويل للبنك', 'Bank transfer file')}</a>` : ''}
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
function slipBody(d) {
  const rows = (list, sign) => list.map(x => `<tr><td>${payK(x.k)}${x.note !== undefined && x.note !== '' ? ` <span class="muted small">(${esc(x.k === 'expenses' ? L('مش خاضعة للضريبة', 'not taxed') : x.note)})</span>` : ''}</td><td class="num" style="text-align:end">${sign}${money(x.amount)}</td></tr>`).join('');
  return `<div class="grid g2" style="gap:14px"><div><h4>${L('المستحقات', 'Earnings')}</h4><table class="tbl slip">${rows(d.earnings, '')}<tr class="tot"><td>${L('الإجمالي', 'Gross')}</td><td class="num" style="text-align:end">${money(d.gross)}</td></tr></table></div>
    <div><h4>${L('الاستقطاعات', 'Deductions')}</h4><table class="tbl slip">${rows(d.deductions, '−') || `<tr><td class="muted">—</td><td></td></tr>`}<tr class="tot"><td>${L('الإجمالي', 'Total')}</td><td class="num" style="text-align:end">${money(d.total_deductions)}</td></tr></table></div></div>
    <div class="net-line"><span>${L('صافي المرتب', 'Net pay')}</span><b class="num">${money(d.net)} ${t('egp')}</b></div>
    ${!d.taxed ? `<p class="muted small">${L('فترة اختبار: التأمينات والضريبة بيبدأوا بعد التثبيت.', 'Probation: social insurance and income tax start after confirmation.')}</p>` : ''}`;
}

/* ---------------- my payslips ---------------- */
App.pages.payslips = async el => {
  setTitle(t('m_slips'));
  const j = await get('payslips'); const e = j.employee, c = j.company || {};
  el.innerHTML = j.payslips.length ? `<div class="grid" style="grid-template-columns:220px minmax(0,1fr);align-items:start;gap:16px" id="slipGrid">
      <div class="card" style="padding:8px">${j.payslips.map((p, i) => `<a class="item-row ${i ? '' : 'on'}" data-i="${i}" href="#"><b class="num">${p.month}</b><span class="num muted small">${money(p.data.net)}</span></a>`).join('')}</div>
      <div class="card" id="slip"></div></div>`
    : `<div class="card empty">${L('لسه مفيش قسائم. القسيمة بتظهر هنا بعد ما المرتب يتحول.', 'No payslips yet. A payslip appears here once the month is paid.')}</div>`;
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
