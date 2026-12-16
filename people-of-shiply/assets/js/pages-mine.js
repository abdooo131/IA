/* People of Shiply · the employee centred pages: "My work" (everything that decides your pay, with the working shown),
   KPIs and targets, commission merchant by merchant, the company grade scale and ladders, pay plans and the discipline register. */
'use strict';

const pctTxt = (v, d = 0) => v === null || v === undefined ? '—' : `<span class="num">${(Math.round(v * 100 * 10 ** d) / 10 ** d).toLocaleString('en')}%</span>`;
const egpTxt = v => `<span class="num">${money(v)}</span> ${t('egp')}`;
const wdays = arr => (arr || []).map(d => t('wd_' + d)).join(L(' و', ' and '));
const PHASE_CLS = { new: 'good', portfolio: 'info', ended: '', not_shipping: 'yel' };
const phaseChip = p => `<span class="chip sm ${PHASE_CLS[p] || ''}">${t('ph_' + p)}</span>`;
const wsChip = s => `<span class="chip ${s === 'termination' || s === 'final' ? 'bad' : s === 'verbal' ? 'yel' : 'warn'}">${t('ws_' + s)}</span>`;
const monthAdd = (m, n) => { const [y, mo] = m.split('-').map(Number); const d = new Date(y, mo - 1 + n, 1); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0'); };
const lastMonth = () => monthAdd(todayISO().slice(0, 7), -1);
const thisMonth = () => todayISO().slice(0, 7);
const metricName = k => L(k.label_ar, k.label);
/** "15 to 30 minutes: 2%, ..." from the lateness tiers. */
const tiersTxt = r => { let lo = r.grace; return (r.late_tiers || []).map(([up, rate]) => { const span = up === null ? L(`أكتر من ${lo} دقيقة`, `over ${lo} minutes`) : L(`${lo} لـ ${up} دقيقة`, `${lo} to ${up} minutes`); if (up !== null) lo = up; return `${span} <b>${rate === 0.5 ? L('نص يوم', 'half a day') : Math.round(rate * 1000) / 10 + '%'}</b>`; }).join('، '); };

/* ---------- shared blocks ---------- */
/** The KPI table with the working: weight, target, actual, achievement, what counts and the points. */
function kpiTable(rows, score, { edit } = {}) {
  const w = rows.filter(r => r.weight > 0);
  if (!rows.length) return `<div class="muted">${L('مفيش مؤشرات متحددة ليك لسه. المدير أو الموارد البشرية بيحددوها في ملفك.', 'No KPIs are set for you yet. Your manager or HR set them in your file.')}</div>`;
  const cap = score?.cap ?? 1.2;
  return `<div class="tablewrap"><table class="tbl kpitbl"><thead><tr><th>${L('المؤشر', 'KPI')}</th><th>${L('الوزن', 'Weight')}</th><th>${L('المستهدف', 'Target')}</th><th>${L('اللي اتحقق', 'Actual')}</th><th>${L('نسبة التحقيق', 'Achievement')}</th><th>${L('النقاط', 'Points')}</th></tr></thead><tbody>
    ${rows.map(k => `<tr><td><b>${esc(metricName(k))}</b>${k.source === 'system' ? ` <span class="chip sm">${L('من النظام', 'auto')}</span>` : ''}${k.lower_better ? ` <span class="chip sm yel">${L('الأقل أحسن', 'lower is better')}</span>` : ''}
        <div class="muted small" style="max-width:420px">${esc(L(k.how_ar, k.how))}</div></td>
      <td class="num">${k.weight ? k.weight + '%' : '<span class="muted">—</span>'}</td>
      <td>${k.target === null ? `<span class="txt-warn small">${L('مستني المستهدف', 'Waiting for a target')}</span>` : kpiVal(k.target, k.unit)}</td>
      <td>${k.value === null ? `<span class="txt-warn small">${L('مستني الأرقام', 'Waiting for numbers')}</span>` : kpiVal(k.value, k.unit)}</td>
      <td><div class="row" style="gap:6px;min-width:120px">${achBar(k.achievement) || '<span class="muted">—</span>'}</div>${k.achievement !== null && k.achievement > cap ? `<div class="muted small">${L('بيتحسب لحد', 'counted up to')} ${pctTxt(cap)}</div>` : ''}</td>
      <td class="num">${k.points === null ? '—' : (Math.round(k.points * 10) / 10)}</td></tr>`).join('')}</tbody>
    ${w.length ? `<tfoot><tr class="tot"><td>${L('النتيجة الموزونة', 'Weighted score')}</td><td class="num">${w.reduce((a, r) => a + r.weight, 0)}%</td><td colspan="3" class="muted small">${L('مجموع النقاط ÷ مجموع الأوزان', 'Sum of points ÷ sum of weights')}</td><td><b>${score && score.score !== null ? pctTxt(score.score, 1) : '—'}</b></td></tr></tfoot>` : ''}</table></div>`;
}
/** The bonus in plain words: share × basic × score, the 80% gate, what is missing. */
function bonusBox(s) {
  if (!s || !s.has_plan) return `<div class="muted small">${L('مفيش مكافأة مؤشرات في خطتك.', 'Your plan has no KPI bonus.')}</div>`;
  const miss = s.missing.length ? `<div class="note warn">${L('المكافأة لسه متتحسبش لأن ناقص', 'The bonus cannot be worked out yet because these are missing')}: ${s.missing.map(m => `<b>${esc(L(m.label_ar, m.label))}</b> (${m.why === 'no_target' ? L('مفيش مستهدف', 'no target') : L('مفيش أرقام', 'no numbers')})`).join('، ')}</div>` : '';
  const verdict = s.score === null ? '' : s.passed
    ? `<div class="note good">✓ ${L('نتيجتك', 'Your score')} ${pctTxt(s.score, 1)} ${L('فوق الحد الأدنى', 'is above the minimum of')} ${pctTxt(s.gate)}. ${L('المكافأة', 'Bonus')}: ${egpTxt(s.max_bonus)} × ${pctTxt(s.score, 1)} = <b>${egpTxt(s.amount)}</b></div>`
    : `<div class="note bad">${L('نتيجتك', 'Your score')} ${pctTxt(s.score, 1)} ${L('تحت الحد الأدنى', 'is under the minimum of')} ${pctTxt(s.gate)}، ${L('فمفيش مكافأة الشهر ده. محتاج', 'so there is no bonus this month. You needed')} ${pctTxt(Math.max(0, s.gate - s.score), 1)} ${L('زيادة.', 'more.')}</div>`;
  return `<div class="kv"><div><span>${L('نسبة مكافأتك من الأساسي', 'Your bonus share of basic')}</span><b>${pctTxt(s.bonus_pct)}</b></div><div><span>${L('الأساسي', 'Basic')}</span><b>${egpTxt(s.basic)}</b></div>
    <div><span>${L('المكافأة لو حققت 100%', 'Bonus at 100%')}</span><b>${egpTxt(s.max_bonus)}</b></div><div><span>${L('أقل نتيجة للصرف', 'Minimum score to pay')}</span><b>${pctTxt(s.gate)}</b></div></div>
    <p class="muted small">${L(`المكافأة = نسبة المكافأة × الأساسي × النتيجة الموزونة. كل مؤشر بيتحسب لحد ${Math.round(s.cap * 100)}% عشان مؤشر واحد ميغطيش على الباقي.`, `Bonus = bonus share × basic × weighted score. Each KPI counts up to ${Math.round(s.cap * 100)}% so one KPI cannot hide the others.`)}</p>${miss}${verdict}`;
}
/** Commission merchant by merchant. */
function commTable(c) {
  if (!c || !c.eligible) return `<div class="muted small">${L('مفيش عمولة في خطتك.', 'Your plan has no commission.')}</div>`;
  const p = c.plan;
  return `<p class="small">${planSentence({ commission: p })}</p>
    ${!c.uploaded ? `<div class="note warn">${L('أرقام التجار للشهر ده لسه متنزلتش من النظام الأساسي، فالعمولة لسه صفر.', 'This month\'s merchant numbers are not uploaded from the main system yet, so commission is still zero.')}</div>` : ''}
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('التاجر', 'Merchant')}</th><th>${L('شهر الشحن', 'Shipping month')}</th><th>${L('المرحلة', 'Phase')}</th><th>${L('الشحنات', 'Shipments')}</th><th>${L('الإيراد', 'Revenue')}</th><th>${L('النسبة', 'Rate')}</th><th>${L('العمولة', 'Commission')}</th></tr></thead><tbody>
    ${c.lines.map(l => `<tr><td><b><bdi>${esc(l.client)}</bdi></b><div class="muted small num">${esc(l.contract_no || '')}</div></td><td class="num">${l.month_no ?? '—'}</td><td>${phaseChip(l.phase)}</td><td class="num">${money(l.shipments)}</td><td>${egpTxt(l.revenue)}</td><td>${pctTxt(l.rate, 1)}</td><td><b>${egpTxt(l.amount)}</b></td></tr>`).join('')
      || `<tr><td colspan="7" class="empty">${L('مفيش تجار باسمك لسه', 'No merchants under your name yet')}</td></tr>`}</tbody>
    <tfoot><tr class="tot"><td colspan="4">${L('تجار جداد', 'New merchants')} ${egpTxt(c.new_total)} · ${L('المحفظة', 'Portfolio')} ${egpTxt(c.portfolio_total)}</td><td colspan="2">${L('الإجمالي', 'Total')}</td><td><b>${egpTxt(c.amount)}</b></td></tr></tfoot></table></div>`;
}
function planSentence(plan) {
  const c = plan.commission || {}; const out = [];
  const who = c.basis === 'account' ? L('التجار اللي انت مسؤول عن حساباتهم', 'merchants whose account you manage') : L('التجار اللي انت قفلت عقودهم', 'merchants you signed');
  if (c.new_rate > 0) out.push(L(`${pctTxt(c.new_rate, 1)} من إيراد ${who} في أول ${c.new_months} شهور شحن`, `${pctTxt(c.new_rate, 1)} of revenue from ${who} in their first ${c.new_months} shipping months`));
  if (c.portfolio_rate > 0) out.push(L(`وبعدها ${pctTxt(c.portfolio_rate, 1)} من إيرادهم كل شهر طول ما هم في محفظتك`, `then ${pctTxt(c.portfolio_rate, 1)} of their revenue every month while they stay in your portfolio`));
  if (plan.bonus_pct > 0) out.push(L(`ومكافأة مؤشرات لحد ${pctTxt(plan.bonus_pct)} من الأساسي`, `and a KPI bonus of up to ${pctTxt(plan.bonus_pct)} of basic`));
  return out.length ? out.join(L('، ', ', ')) + '.' : L('مرتب ثابت من غير عمولة أو مكافأة.', 'Fixed pay without commission or bonus.');
}

/* ---------- My work ---------- */
App.pages.mymonth = async (el, arg) => {
  const [mArg, idArg] = (arg || '').split('/');
  const m = /^\d{4}-\d{2}$/.test(mArg || '') ? mArg : thisMonth();
  const q = { month: m }; if (idArg) q.employee_id = idArg;
  const j = await get('myMonth', q); const e = j.employee;
  setTitle(j.self ? t('m_mymonth') : nm(e) + ' · ' + m);
  const jt = j.job.title, g = j.job.grade, nx = j.job.next, sc = j.schedule, s = j.attendance;
  const line = j.line, d = line?.details || {}, sc2 = j.score;
  const noPay = j.see_pay && line && !(+line.gross > 0); // a new person whose pay the CEO has not entered yet: no scary 0 EGP
  const lateRows = (d.late && d.late.length) ? d.late : j.days.filter(x => x.state === 'late').map(x => ({ day: x.day, minutes: x.late_minutes }));
  const base = '#/mymonth/';
  el.innerHTML = `${!j.self ? `<a class="btn ghost sm" href="#/people/${e.id}">← ${esc(nm(e))}</a>` : ''}
    <div class="card hero" style="margin-top:${j.self ? 0 : 12}px"><div class="row sb" style="flex-wrap:wrap;gap:12px">
      <div class="row"><div class="avatar lg">${esc(initials(e))}</div><div><h2>${esc(nm(e))}</h2>
        <div class="muted">${esc(jt ? L(jt.title_ar, jt.title) : e.title || '')}${j.job.track ? ' · ' + esc(L(j.job.track.label_ar, j.job.track.label)) : ''} · <span class="num">${esc(e.code)}</span></div>
        <div class="row" style="margin-top:6px;flex-wrap:wrap">${g ? `<span class="chip navy">${esc(g.code)} · ${esc(L(g.title_ar, g.title))}</span>` : ''}${chip(e.status)}<span class="chip info">${esc(L(sc.label_ar, sc.label))}</span>${j.on_call ? `<span class="chip yel">${L('متاح للطوارئ يوم', 'On call')} ${t('wd_' + j.on_call.day)}</span>` : ''}</div></div></div>
      <div class="row"><a class="btn ghost sm" href="${base}${monthAdd(m, -1)}${idArg ? '/' + idArg : ''}">‹</a><input class="i" type="month" id="mm" value="${m}" style="width:160px"><a class="btn ghost sm" href="${base}${monthAdd(m, 1)}${idArg ? '/' + idArg : ''}">›</a></div></div>
      ${nx ? `<div class="muted small" style="margin-top:10px">${L('الخطوة الجاية في مسارك', 'Next step on your ladder')}: <b>${esc(L(nx.title_ar, nx.title))}</b> (${esc(nx.grade)}${nx.grade_info ? ' · ' + esc(L(nx.grade_info.meaning_ar, nx.grade_info.meaning)) : ''})</div>` : ''}</div>

    <div class="stats" style="margin:14px 0">
      ${j.see_pay ? `<div class="stat"><div class="v num">${noPay ? '—' : money(line.net)}</div><div class="l">${j.line_status === 'estimate' ? L('صافي متوقع لحد النهارده', 'Estimated net so far') : L('صافي الشهر', 'Net for the month')}</div></div>` : ''}
      <div class="stat"><div class="v">${sc2 ? pctTxt(sc2.score, 1) : (j.kpis.length ? '—' : '·')}</div><div class="l">${L('نتيجة المؤشرات', 'KPI score')}</div></div>
      ${j.see_pay ? `<div class="stat"><div class="v num">${money(sc2?.amount || 0)}</div><div class="l">${L('مكافأة المؤشرات', 'KPI bonus')}</div></div>` : ''}
      ${j.see_pay && j.commission?.eligible ? `<div class="stat"><div class="v num">${money(j.commission.amount)}</div><div class="l">${L('العمولة', 'Commission')}</div></div>` : ''}
      <div class="stat"><div class="v num">${s.late}</div><div class="l">${L('أيام تأخير', 'Late days')}</div></div>
      <div class="stat"><div class="v num">${j.leave.remaining}</div><div class="l">${L('رصيد الإجازات', 'Leave left')}</div></div></div>

    ${j.warnings.length || j.pending_policies.length ? `<div class="stack" style="margin-bottom:14px">${j.pending_policies.length ? `<a class="note warn" href="#/policies">${L('عندك سياسات محتاجة تقراها وتوافق عليها', 'You have policies to read and agree to')}: <b>${j.pending_policies.length}</b></a>` : ''}
      ${j.warnings.map(w => `<div class="note ${w.step === 'termination' || w.step === 'final' ? 'bad' : 'warn'}"><div class="row sb">${wsChip(w.step)}<span class="small muted">${fmtDate(w.issued_at)} · ${esc(w.issuer || '')}</span></div>
        <div style="margin-top:6px">${esc(w.reason)}</div>${j.self && !w.acked_at ? `<button class="btn sm" data-ack="${w.id}" style="margin-top:8px">${L('استلمت وقريت', 'I have read this')}</button>` : w.acked_at ? `<div class="small muted">${L('اتقرا', 'Read')} ${fmtDate(w.acked_at)}</div>` : ''}</div>`).join('')}</div>` : ''}

    ${(j.cases || []).length ? `<div class="card" style="margin-bottom:14px"><div class="row sb"><h3>${L('القضايا', 'Cases')}</h3><a class="btn ghost sm" href="#/cases">${L('الكل', 'All')}</a></div>
      ${j.cases.slice(0, 5).map(c => `<div class="li"><a href="#/cases/${c.id}" class="num"><b>${esc(c.number)}</b></a><span class="grow small">${caseTitle(c)}</span>${caseChip(c.status)}
        ${j.self && c.status === 'awaiting_response' && !c.response ? `<a class="btn sm pri" href="#/cases/${c.id}">${L('اكتب ردك لحد', 'Respond by')} ${fmtDate(c.response_due)}</a>` : ''}</div>`).join('')}</div>` : ''}
    <div class="card" style="margin-bottom:14px"><h3>${L('مؤشرات الأداء', 'KPIs')} <span class="muted small">${m}</span></h3>${kpiTable(j.kpis, sc2)}
      ${j.see_pay ? `<h4 style="margin-top:16px">${L('المكافأة اتحسبت إزاي', 'How the bonus is worked out')}</h4>${bonusBox(sc2)}` : ''}</div>

    ${j.see_pay && j.commission?.eligible ? `<div class="card" style="margin-bottom:14px"><h3>${L('العمولة', 'Commission')}</h3>${commTable(j.commission)}</div>` : ''}

    <div class="grid g2" style="margin-bottom:14px">
      <div class="card"><h3>${L('الحضور والتأخير', 'Attendance and lateness')}</h3>
        <p class="small">${sc.flex ? L(`مواعيدك مرنة: المطلوب ${sc.weekly_hours} ساعة في الأسبوع. مفيش تأخير بيتحسب عليك.`, `Your hours are flexible: ${sc.weekly_hours} hours a week. Lateness does not apply.`)
          : L(`ميعادك ${j.shift[0]}، ومعاك ${j.rules.grace} دقيقة سماح. بعدها التأخير بيتخصم حسب مدته: ${tiersTxt(j.rules)}. الغياب من غير إذن بيتخصم ${j.rules.no_show_days} يوم.`, `You start at ${j.shift[0]} with ${j.rules.grace} minutes grace. After that lateness is deducted by how late you are: ${tiersTxt(j.rules)}. A no show costs ${j.rules.no_show_days} days' pay.`)}
          ${L('إجازتك الأسبوعية', 'Your days off')}: <b>${wdays(sc.weekend)}</b>.</p>
        <div class="kv"><div><span>${t('present')}</span><b class="num">${s.present}</b></div><div><span>${t('late')}</span><b class="num">${s.late}</b></div><div><span>${t('absent')}</span><b class="num">${s.absent}</b></div><div><span>${L('الالتزام', 'Rate')}</span><b class="num">${s.rate}%</b></div>
          ${s.flex ? `<div><span>${L('ساعات اشتغلتها', 'Hours worked')}</span><b class="num">${s.hours}</b></div><div><span>${L('المطلوب لحد النهارده', 'Required so far')}</span><b class="num">${s.hours_required}</b></div>` : ''}</div>
        ${lateRows.length ? `<table class="tbl" style="margin-top:10px"><thead><tr><th>${L('يوم التأخير', 'Late day')}</th><th>${L('دقايق', 'Minutes')}</th>${j.see_pay ? `<th>${L('الخصم', 'Deduction')}</th>` : ''}</tr></thead><tbody>${lateRows.map(x => `<tr><td>${fmtDate(x.day)}</td><td class="num">${x.minutes ?? ''}</td>${j.see_pay ? `<td>${x.free ? `<span class="chip sm good">${L('مسموح', 'free')}</span>` : x.amount !== undefined ? egpTxt(x.amount) : ''}</td>` : ''}</tr>`).join('')}</tbody></table>` : `<p class="muted small">${L('مفيش تأخير الشهر ده. برافو!', 'No late days this month. Well done!')}</p>`}
        ${d.absent && d.absent.length ? `<p class="small txt-bad">${L('أيام غياب', 'Absent days')}: ${d.absent.map(fmtDate).join('، ')}</p>` : ''}
        <a class="btn ghost sm" href="#/attendance" style="margin-top:8px">${L('التقويم بالتفصيل', 'Full calendar')}</a></div>
      <div class="card"><h3>${L('الإجازات', 'Leave')}</h3>
        <div class="kv"><div><span>${L('الاستحقاق', 'Entitlement')}</span><b class="num">${j.leave.entitlement}</b></div><div><span>${L('مستخدم', 'Used')}</span><b class="num">${j.leave.used}</b></div><div><span>${L('مستني الموافقة', 'Pending')}</span><b class="num">${j.leave.pending}</b></div><div><span>${L('متبقي', 'Remaining')}</span><b class="num">${j.leave.remaining}</b></div></div>
        ${j.leave.in_probation ? `<div class="note warn">${L('الإجازة السنوية بتبدأ بعد فترة الاختبار', 'Annual leave starts after probation')} (${fmtDate(j.leave.probation_end)}).</div>` : ''}
        <p class="muted small">${L(`الإجازة السنوية بتتطلب قبلها بـ ${j.leave.notice_days} أيام على الأقل، وبتتعتمد من مديرك والموارد البشرية، أو من الرئيس التنفيذي لوحده. المرضي محتاج شهادة طبية.`, `Annual leave is requested at least ${j.leave.notice_days} days ahead and approved by your manager and HR, or by the CEO alone. Sick leave needs a medical certificate.`)}</p>
        ${j.requests.length ? `<h4>${L('طلبات مستنية', 'Waiting requests')}</h4>${j.requests.map(r => `<div class="li"><span class="chip navy sm">${t('rt_' + r.type)}</span><div class="grow small">${reqSummary(r)}</div></div>`).join('')}` : ''}
        <a class="btn ghost sm" href="#/requests" style="margin-top:8px">${L('اطلب إجازة أو طلب تاني', 'Request leave or something else')}</a></div></div>

    ${j.see_pay ? `<div class="card" style="margin-bottom:14px"><h3>${L('المرتب بالتفصيل', 'Pay in detail')} ${j.line_status === 'estimate' ? `<span class="chip warn">${L('تقدير لحد النهارده', 'Estimate so far')}</span>` : runChip(j.line_status)}</h3>
      <p class="muted small">${L('ده نفس الحساب اللي المالية بتستخدمه. لو حاجة مش مظبوطة كلم مديرك أو الموارد البشرية قبل نهاية الشهر.', 'This is the same calculation finance uses. If something looks wrong, tell your manager or HR before the month closes.')}</p>
      ${noPay ? `<div class="note">${L('مرتبك لسه بيتسجل في النظام. أول ما يتسجل هتشوف هنا حسابه يوم بيوم. لو عندك سؤال كلم الموارد البشرية.', 'Your pay is still being entered in the system. Once it is, you will see it worked out here day by day. Any question, HR is happy to help.')}</div>` : `${slipBody(line, { details: false })}<p class="muted small">${L('أجر اليوم', 'Day rate')}: ${egpTxt(line.daily_rate)} · ${planSentence(j.plan)}</p>`}</div>` : ''}`;
  $('#mm').onchange = ev => location.hash = base + ev.target.value + (idArg ? '/' + idArg : '');
  $$('[data-ack]', el).forEach(b => b.onclick = async () => { try { await api('warningAck', { id: b.dataset.ack }); App.go(); } catch (er) { fail(er); } });
};

/* ---------- KPIs (my score, team targets, uploads) ---------- */
App.pages.kpis = async (el, arg) => {
  setTitle(t('m_kpi'));
  const m = /^\d{4}-\d{2}$/.test(arg || '') ? arg : thisMonth();
  const j = await get('kpis', { month: m });
  const manage = j.can_upload;
  el.innerHTML = `<div class="row sb" style="margin-bottom:14px;flex-wrap:wrap;gap:8px"><div class="row">${monthPick(m)}</div>
      <div class="row">${manage ? `<button class="btn ghost" id="mup">⬆ ${L('أرقام التجار', 'Merchant numbers')}</button><button class="btn ghost" id="up">⬆ ${L('أرقام مؤشرات تانية', 'Other KPI numbers')}</button>` : ''}</div></div>
    ${!j.merchants_uploaded ? `<div class="note warn" style="margin-bottom:14px">${L('أرقام التجار (الشحنات والإيراد) للشهر ده لسه متنزلتش، فمؤشرات الإيراد والحجم والعمولة لسه فاضية.', 'Merchant numbers (shipments and revenue) for this month are not uploaded yet, so revenue, volume and commission are still empty.')}</div>` : ''}
    <div class="card" style="margin-bottom:16px"><div class="row sb"><h3>${L('مؤشراتي', 'My KPIs')}</h3><a class="btn ghost sm" href="#/mymonth/${m}">${L('شغلي بالتفصيل', 'My work in detail')}</a></div>${kpiTable(j.mine, j.my_score)}</div>
    ${j.team.length ? `<div class="card"><h3>${L('الفريق', 'Team')}</h3><p class="muted small">${L('المستهدف بيتكتب كل شهر لكل موظف. الموظف بيوصله إشعار ويشوف الحساب في صفحة شغلي.', 'Targets are typed every month for each person. They are notified and see the working on their My work page.')}</p>
      <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الموظف', 'Employee')}</th><th>${L('المؤشرات', 'KPIs')}</th><th>${L('النتيجة', 'Score')}</th><th>${L('المكافأة', 'Bonus')}</th><th></th></tr></thead><tbody>
      ${j.team.map(p => { const s = p.score; const need = p.kpis.filter(k => k.weight > 0 && k.target === null).length;
        return `<tr><td><b>${esc(nm(p))}</b><div class="muted small"><span class="num">${esc(p.code)}</span> · ${esc(p.title || '')}</div></td>
        <td class="small">${p.kpis.filter(k => k.weight > 0).map(k => `${esc(metricName(k))} <span class="muted">${k.weight}%</span> ${k.achievement !== null ? pctTxt(k.achievement) : '·'}`).join('<br>') || '<span class="muted">—</span>'}</td>
        <td>${s.score !== null ? `<b>${pctTxt(s.score, 1)}</b>` : need ? `<span class="txt-warn small">${need} ${L('من غير مستهدف', 'without target')}</span>` : '—'}</td>
        <td>${s.score !== null ? (s.passed ? `<span class="chip good">${L('بيستحق', 'Earned')}</span>` : `<span class="chip bad">${L('تحت', 'Under')} ${pctTxt(s.gate)}</span>`) : ''}</td>
        <td class="row" style="gap:6px"><button class="btn sm pri" data-tg="${p.id}">${L('المستهدف', 'Targets')}</button><a class="btn sm ghost" href="#/mymonth/${m}/${p.id}">${L('شهره', 'Month')}</a></td></tr>`; }).join('')}</tbody></table></div></div>` : ''}`;
  $('#mon').onchange = ev => location.hash = '#/kpis/' + ev.target.value;
  $$('[data-tg]', el).forEach(b => b.onclick = () => targetsDialog(j.team.find(p => p.id == b.dataset.tg), m));
  $('#mup') && ($('#mup').onclick = () => merchantUploadDialog(m));
  $('#up') && ($('#up').onclick = () => kpiUploadDialog(j, m));
};
function targetsDialog(p, m) {
  const rows = p.kpis.filter(k => k.weight > 0 || k.source !== 'system');
  const { el, close } = modal({ title: L('مستهدف ', 'Targets for ') + esc(nm(p)) + ' · ' + m, wide: true, body: `<table class="tbl"><thead><tr><th>${L('المؤشر', 'KPI')}</th><th>${L('الوزن', 'Weight')}</th><th>${L('المستهدف', 'Target')}</th><th>${L('القيمة', 'Value')}</th></tr></thead><tbody>
    ${rows.map(k => `<tr data-k="${k.key}"><td><b>${esc(metricName(k))}</b><div class="muted small">${esc(L(k.how_ar, k.how))}</div></td><td class="num">${k.weight || '—'}${k.weight ? '%' : ''}</td>
      <td><input class="i sm num" type="number" step="any" name="target" value="${k.target ?? ''}" style="width:130px"> <span class="muted small">${esc(k.unit || '')}</span></td>
      <td>${k.source === 'system' ? `<span class="muted small">${L('من النظام', 'auto')}: </span>${kpiVal(k.value, k.unit)}` : `<input class="i sm num" type="number" step="any" name="value" value="${k.value ?? ''}" style="width:130px">`}</td></tr>`).join('')}</tbody></table>
    <p class="muted small">${L('سيب الخانة فاضية لو لسه متحددش. الموظف بيشوف المستهدف والحساب أول ما تحفظ.', 'Leave a cell empty if it is not decided yet. The employee sees the target and the working as soon as you save.')}</p>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', el).onclick = async ev => {
    const out = $$('tr[data-k]', el).map(tr => { const o = { key: tr.dataset.k, target: $('[name=target]', tr).value }; const v = $('[name=value]', tr); if (v) o.value = v.value; return o; });
    busy(ev.target, true); try { await api('kpiTargets', { employee_id: p.id, month: m, rows: out }); close(); toast(L('اتحفظ', 'Saved')); App.go(); } catch (er) { fail(er); busy(ev.target, false); }
  };
}
function csvDialog({ title, help, placeholder, action, month, tpl }) {
  const { el, close } = modal({ title, wide: true, body: `<p class="muted small">${help}</p>
    <textarea class="i num" id="csv" rows="10" dir="ltr" placeholder="${placeholder}"></textarea>
    <div class="row" style="margin-top:8px"><input type="file" id="file" accept=".csv,text/csv">${tpl ? `<a class="btn ghost sm" id="tpl" href="#">${L('نزل نموذج', 'Download a template')}</a>` : ''}</div><div id="res" class="small" style="margin-top:8px"></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('ارفع', 'Upload')}</button>` });
  $('#file', el).onchange = async ev => { const f = ev.target.files[0]; if (f) $('#csv', el).value = (await f.text()).replace(/^﻿/, ''); };
  tpl && ($('#tpl', el).onclick = ev => { ev.preventDefault(); const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿' + tpl.rows.join('\n')], { type: 'text/csv' })); a.download = tpl.name; a.click(); });
  $('[data-go]', el).onclick = async ev => { busy(ev.target, true); try { const r = await api(action, { month, csv: $('#csv', el).value });
    if (r.errors.length) { $('#res', el).innerHTML = `<b>${r.saved}</b> ${L('اتحفظوا', 'saved')}. ${L('مشاكل', 'Problems')}: ` + r.errors.map(e => `${L('سطر', 'row')} ${e.row}: ${esc(errMsg(e.error))} ${esc(e.code || e.metric || '')}`).join(' · '); busy(ev.target, false); }
    else { close(); toast(`${r.saved} ${L('اتحفظوا', 'saved')}`); App.go(); } } catch (er) { fail(er); busy(ev.target, false); } };
}
async function merchantUploadDialog(m) {
  const j = await get('merchants', { month: m });
  csvDialog({ title: L('أرقام التجار لشهر ', 'Merchant numbers for ') + m, action: 'merchantUpload', month: m, placeholder: 'contract,shipments,revenue\nSH-2026-001,640,41600',
    help: L('من النظام الأساسي: رقم العقد (أو رقم العرض)، عدد الشحنات، الإيراد بالجنيه. منها بتتحسب العمولة ومؤشرات مديرين الحسابات (الحجم، متوسط سعر الشحنة، التجار اللي وقفوا). الشهر الأول اللي فيه شحن هو شهر 1 للتاجر.', 'From the main system: contract number (or offer number), shipments, revenue in EGP. Commission and account manager KPIs (volume, average price per shipment, churn) are worked out from these. The first month with shipments is month 1 for that merchant.'),
    tpl: { name: `merchants-${m}.csv`, rows: ['contract,shipments,revenue', ...j.merchants.map(x => `${x.contract_no || x.number},${x.shipments ?? ''},${x.revenue ?? ''}`)] } });
}
function kpiUploadDialog(j, m) {
  const keys = j.metrics.filter(k => (k.source || 'upload') === 'upload').map(k => k.key);
  csvDialog({ title: L('أرقام مؤشرات لشهر ', 'KPI numbers for ') + m, action: 'kpiUpload', month: m, placeholder: 'code,metric,value,target\nS-007,delivery_success,96,95',
    help: L('للمؤشرات اللي مش بتتحسب من النظام. الأعمدة: كود الموظف، المؤشر، القيمة، المستهدف. أي خانة فاضية بتفضل زي ما هي. المؤشرات: ', 'For KPIs the system does not count itself. Columns: employee code, metric, value, target. An empty cell keeps the old value. Metrics: ') + keys.map(k => `<code>${k}</code>`).join(' '),
    tpl: { name: `kpis-${m}.csv`, rows: ['code,metric,value,target', ...j.team.flatMap(p => p.kpis.filter(k => k.source === 'upload').map(k => `${p.code},${k.key},${k.value ?? ''},${k.target ?? ''}`))] } });
}

/* ---------- commission ---------- */
App.pages.commission = async (el, arg) => {
  setTitle(t('m_comm'));
  const m = /^\d{4}-\d{2}$/.test(arg || '') ? arg : lastMonth();
  const j = await get('commission', { month: m });
  el.innerHTML = `<div class="row sb" style="margin-bottom:14px;flex-wrap:wrap;gap:8px">${monthPick(m)}${j.can_upload ? `<button class="btn ghost" id="mup">⬆ ${L('أرقام التجار', 'Merchant numbers')}</button>` : ''}</div>
    <div class="note" style="margin-bottom:14px">${L('كل واحد ليه خطة عمولة خاصة بيه في ملفه. البياع بياخد نسبة من إيراد التاجر في أول شهور الشحن، وبعدها نسبة المحفظة. مدير الحسابات بياخد نسبة من الإيراد في أول شهور التجار اللي مسؤول عنهم. العمولة مش مربوطة بالمؤشرات وبتدخل مرتب نفس الشهر.', 'Each person has their own commission plan in their file. Sales earn a share of a merchant\'s revenue in its first shipping months, then the portfolio rate. Account managers earn a share of revenue in the first months of the merchants they manage. Commission is not tied to KPIs and goes into the same month\'s pay.')}</div>
    ${j.rows.map(r => `<div class="card" style="margin-bottom:14px"><div class="row sb"><div><h3>${esc(nm(r))}</h3><div class="muted small"><span class="num">${esc(r.code)}</span> · ${esc(r.title || '')}</div></div><div style="text-align:end"><b class="num" style="font-size:22px">${money(r.amount)}</b> ${t('egp')}</div></div>${commTable(r)}</div>`).join('')
      || `<div class="card empty">${L('مفيش حد عنده عمولة', 'Nobody has a commission plan')}</div>`}`;
  $('#mon').onchange = ev => location.hash = '#/commission/' + ev.target.value;
  $('#mup') && ($('#mup').onclick = () => merchantUploadDialog(m));
};

/* ---------- pay plan editor (in the employee dialog, the employee file and settings templates) ---------- */
function planEditor(plan, { basisLock } = {}) {
  const c = plan.commission || {}; const metrics = (App.metrics || []);
  const kpiRow = k => `<div class="row kprow" style="gap:8px;margin-bottom:6px"><select class="i sm" name="kkey" style="flex:1">${metrics.map(x => `<option value="${x.key}" ${x.key === k.key ? 'selected' : ''}>${esc(L(x.label_ar, x.label))}</option>`).join('')}</select>
    <input class="i sm num" type="number" name="kw" value="${k.weight ?? ''}" style="width:90px" placeholder="%"><button class="btn ghost sm" data-krm>✕</button></div>`;
  return `<div class="plan-ed"><div class="form two">
    <label class="f">${L('العمولة على', 'Commission on')}<select class="i" name="basis" ${basisLock ? 'disabled' : ''}><option value="owner" ${c.basis !== 'account' ? 'selected' : ''}>${L('التجار اللي قفل عقودهم (مبيعات)', 'Merchants they signed (sales)')}</option><option value="account" ${c.basis === 'account' ? 'selected' : ''}>${L('التجار اللي مسؤول عن حساباتهم', 'Merchants whose account they manage')}</option></select></label>
    <label class="f">${L('نسبة التاجر الجديد %', 'New merchant rate %')}<input class="i num" type="number" step="any" name="new_rate" value="${+((c.new_rate || 0) * 100).toFixed(3)}"></label>
    <label class="f">${L('لمدة كام شهر شحن', 'For how many shipping months')}<input class="i num" type="number" name="new_months" value="${c.new_months ?? 2}"></label>
    <label class="f">${L('نسبة المحفظة بعدها %', 'Portfolio rate after that %')}<input class="i num" type="number" step="any" name="portfolio_rate" value="${+((c.portfolio_rate || 0) * 100).toFixed(3)}"></label>
    <label class="f">${L('مكافأة المؤشرات % من الأساسي', 'KPI bonus % of basic')}<input class="i num" type="number" step="any" name="bonus_pct" value="${+((plan.bonus_pct || 0) * 100).toFixed(2)}"></label></div>
    <h4 style="margin:12px 0 6px">${L('المؤشرات وأوزانها', 'KPIs and weights')} <span class="chip sm" data-wsum></span></h4><div data-kpis>${(plan.kpis || []).map(kpiRow).join('')}</div>
    <button class="btn ghost sm" data-kadd>+ ${L('مؤشر', 'KPI')}</button></div>`;
}
function bindPlanEditor(root) {
  const ed = $('.plan-ed', root); if (!ed) return;
  const sum = () => { const s = $$('[name=kw]', ed).reduce((a, i) => a + (+i.value || 0), 0); const b = $('[data-wsum]', ed); b.textContent = L('المجموع ', 'Total ') + s + '%'; b.className = 'chip sm ' + (s === 100 || s === 0 ? 'good' : 'warn'); };
  ed.addEventListener('input', sum); sum();
  ed.addEventListener('click', ev => { if (ev.target.closest('[data-krm]')) { ev.target.closest('.kprow').remove(); sum(); }
    if (ev.target.closest('[data-kadd]')) { const tmp = document.createElement('div'); tmp.innerHTML = planEditor({ kpis: [{ key: (App.metrics || [{}])[0].key, weight: '' }] }); $('[data-kpis]', ed).append($('.kprow', tmp)); } });
}
function readPlan(root) {
  const ed = $('.plan-ed', root); const v = n => $(`[name=${n}]`, ed).value;
  return { commission: { basis: v('basis'), new_rate: (+v('new_rate') || 0) / 100, new_months: +v('new_months') || 0, portfolio_rate: (+v('portfolio_rate') || 0) / 100 }, bonus_pct: (+v('bonus_pct') || 0) / 100,
    kpis: $$('.kprow', ed).map(r => ({ key: $('[name=kkey]', r).value, weight: +$('[name=kw]', r).value || 0 })).filter(k => k.weight > 0) };
}
async function ensureMetrics() { if (!App.metrics) { const j = await get('kpis', { month: thisMonth() }); App.metrics = j.metrics; } }
async function planDialog(e) {
  await ensureMetrics();
  const { el, close } = modal({ title: L('خطة المرتب والمكافأة: ', 'Pay plan: ') + esc(nm(e)), wide: true, body: `<p class="muted small">${L('الخطة دي بتاعة الموظف ده بس. الموظف بيشوفها في صفحة شغلي، وبيوصله إشعار لما تتغير.', 'This plan belongs to this person only. They see it on their My work page and are notified when it changes.')}</p>
    ${planEditor(e.plan || {})}${e.custom_plan ? `<button class="btn ghost sm" data-reset style="margin-top:10px">${L('رجع لخطة الوظيفة', 'Back to the job\'s template')}</button>` : ''}`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  bindPlanEditor(el);
  const save = async plan => { try { await api('payPlanSave', { employee_id: e.id, plan }); close(); toast(L('اتحفظ', 'Saved')); App.go(); } catch (er) { fail(er); } };
  $('[data-go]', el).onclick = () => save(readPlan(el));
  $('[data-reset]', el) && ($('[data-reset]', el).onclick = () => save(null));
}

/* ---------- warnings ---------- */
async function warningsBlock(box, e) {
  const j = await get('warnings', { employee_id: e.id });
  box.innerHTML = `<div class="card"><div class="row sb"><h3>${L('سجل الإنذارات', 'Warnings record')}</h3>${j.can_issue ? `<button class="btn bad sm" id="wIssue">${L('إنذار جديد', 'New warning')}</button>` : ''}</div>
    <div class="tl" style="margin:10px 0">${j.steps.map(s => `<div class="st ${j.warnings.some(w => w.step === s && w.status === 'active') ? 'done' : s === j.next ? 'now' : ''}">${t('ws_' + s)}</div>`).join('')}</div>
    ${j.warnings.map(w => `<div class="li"><div class="grow">${wsChip(w.step)} ${w.status !== 'active' ? `<span class="chip sm">${L('اتلغى', 'Cancelled')}</span>` : w.expires_on && w.expires_on < todayISO() ? `<span class="chip sm">${L('منتهي، في السجل بس', 'Expired, on record only')}</span>` : w.expires_on ? `<span class="muted small">${L('بيقف تأثيره', 'Counts until')} ${fmtDate(w.expires_on)}</span>` : ''}<div style="margin-top:4px">${esc(w.reason)}</div><div class="muted small">${fmtDate(w.issued_at)} · ${esc(w.issuer || '')} · ${w.acked_at ? L('الموظف قرأه', 'Read by employee') + ' ' + fmtDate(w.acked_at) : L('لسه مقرأهوش', 'Not read yet')}</div></div>
      ${w.status === 'active' && ['hr', 'ceo'].includes(App.me.role) ? `<button class="btn ghost sm" data-wc="${w.id}">${L('إلغاء', 'Cancel')}</button>` : ''}</div>`).join('') || `<div class="muted">${L('مفيش إنذارات. ده ملف نضيف.', 'No warnings. A clean record.')}</div>`}</div>`;
  $('#wIssue', box) && ($('#wIssue', box).onclick = () => {
    const { el, close } = modal({ title: L('إنذار لـ ', 'Warning for ') + esc(nm(e)), body: `<p>${L('الخطوة الجاية حسب السجل', 'The next step on the record')}: ${wsChip(j.next)}</p>
      <label class="f">${L('السبب بالتفصيل (الموظف هيشوفه)', 'Reason in detail (the employee sees it)')}<textarea class="i" name="reason" rows="4"></textarea></label>
      <label class="check"><input type="checkbox" name="gross"> ${L('مخالفة جسيمة: إنهاء خدمة مباشر (الموارد البشرية بيوصلها إشعار تبدأ الإجراءات)', 'Gross misconduct: direct termination (HR is notified to start the process)')}</label>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn bad" data-go>${L('سجل الإنذار', 'Record the warning')}</button>` });
    $('[data-go]', el).onclick = async () => { const f = formData(el); if (f.gross && !await confirmBox(L('ده هيسجل إنهاء خدمة. متأكد؟', 'This records a termination. Are you sure?'))) return;
      try { await api('warningIssue', { employee_id: e.id, reason: f.reason, gross: !!f.gross }); close(); toast(L('اتسجل والموظف وصله إشعار', 'Recorded and the employee is notified')); warningsBlock(box, e); } catch (er) { fail(er); } };
  });
  $$('[data-wc]', box).forEach(b => b.onclick = async () => { if (!await confirmBox(L('إلغاء الإنذار ده؟', 'Cancel this warning?'))) return; try { await api('warningCancel', { id: b.dataset.wc }); warningsBlock(box, e); } catch (er) { fail(er); } });
}

/* ---------- grades and ladders ---------- */
App.pages.ladder = async el => {
  setTitle(t('m_ladder'));
  const j = await get('structure');
  const levels = [...j.levels].reverse(); const tracks = j.tracks;
  el.innerHTML = `${(App.me.perms || []).includes('settings.manage') ? `<div class="row" style="margin-bottom:10px;flex-wrap:wrap;gap:8px"><button class="btn pri" id="ladEdit">${L('عدل الدرجات', 'Edit the grades')}</button><a class="btn ghost" href="#/org/grades">${L('الهيكل حسب الدرجات', 'Org chart by grade')}</a></div>` : ''}<div class="note" style="margin-bottom:14px">${L('درجة واحدة للشركة كلها: G3 في المبيعات هي نفس G3 في التكنولوجيا أو العمليات، نفس حجم المسؤولية ونفس نطاق المرتب. كل إدارة ليها مسارها، والمسميات بتتحط على الدرجات. الأماكن الفاضية لسه بتتحدد.', 'One grade scale for the whole company: G3 in sales is the same as G3 in tech or operations, the same size of job and the same pay band. Each department has its own ladder, and its titles sit on the grades. Empty places are still to be decided.')}</div>
    <div class="tablewrap card" style="padding:0"><table class="tbl ladder"><thead><tr><th>${L('الدرجة', 'Grade')}</th>${tracks.map(tr => `<th>${esc(L(tr.label_ar, tr.label))}</th>`).join('')}</tr></thead><tbody>
    ${levels.map(l => `<tr><td><b class="num">${esc(l.code)}</b><div class="small">${esc(L(l.title_ar, l.title))}</div><div class="muted small" style="max-width:220px">${esc(L(l.meaning_ar, l.meaning) || '')}</div></td>
      ${tracks.map(tr => { const ts = j.titles.filter(x => x.track === tr.key && x.grade === l.code); return `<td>${ts.map(x => `<div class="lad"><b>${esc(L(x.title_ar, x.title))}</b>${x.headcount ? ` <span class="chip sm num">${x.headcount}</span>` : ''}</div>`).join('')}</td>`; }).join('')}</tr>`).join('')}</tbody></table></div>
    <div class="grid g2" style="margin-top:14px">${tracks.filter(tr => tr.note || tr.note_ar).map(tr => `<div class="card"><b>${esc(L(tr.label_ar, tr.label))}</b><p class="muted small">${esc(L(tr.note_ar, tr.note))}</p></div>`).join('')}</div>`;
  $('#ladEdit', el) && ($('#ladEdit', el).onclick = () => gradesDialog(j.levels, () => App.go()));
};

/* ---------- settings: the rules that are written into the public work rules ---------- */
async function rulesSettings(box, s) {
  await ensureMetrics();
  const isCeo = ['ceo', 'admin'].includes(App.me.role);
  const n = (sec, k, l, opt = {}) => `<label class="f">${l}<input class="i num" type="number" step="any" data-sec="${sec}" data-k="${k}" ${opt.pct ? 'data-pct="1"' : ''} value="${s[sec][k] === null || s[sec][k] === undefined ? '' : opt.pct ? +(s[sec][k] * 100).toFixed(3) : s[sec][k]}" placeholder="${opt.ph || ''}"></label>`;
  const tx = (sec, k, l) => `<label class="f full">${l}<input class="i" data-sec="${sec}" data-k="${k}" value="${esc(s[sec][k] ?? '')}"></label>`;
  const ck = (sec, k, l) => `<label class="check full"><input type="checkbox" data-sec="${sec}" data-k="${k}" ${s[sec][k] ? 'checked' : ''}> ${l}</label>`;
  const days = [6, 0, 1, 2, 3, 4, 5];
  box.innerHTML = `<div class="card" style="grid-column:1/-1;background:var(--soft)"><div class="row sb" style="flex-wrap:wrap;gap:8px"><div><h3>${L('قواعد العمل المنشورة', 'Published work rules')}</h3>
      <p class="muted small" style="max-width:720px">${L('كل اللي في الكروت دي بيتكتب أوتوماتيك في سياسة "قواعد العمل" بالعربي والإنجليزي. أي تعديل بيعمل نسخة جديدة من السياسة، والكل بيوصله إشعار يقراها ويوافق. السياسة مش بتظهر للموظفين غير لما الرئيس التنفيذي ينشرها.', 'Everything in these cards is written automatically into the "Work rules" policy in Arabic and English. Any change makes a new version and everyone is asked to read and agree. The policy is only shown to employees once the CEO publishes it.')}</p></div>
      <div class="row">${s.rules_policy.published ? `<span class="chip good">${L('منشورة', 'Published')}</span>` : `<span class="chip warn">${L('مش منشورة', 'Not published')}</span>`}<a class="btn ghost sm" href="#/policies">${L('اقرأها', 'Read it')}</a>
        ${isCeo ? `<button class="btn ${s.rules_policy.published ? 'ghost' : 'pri'} sm" id="pubRules">${s.rules_policy.published ? L('وقف النشر', 'Unpublish') : L('انشرها للكل', 'Publish to everyone')}</button>` : ''}</div></div></div>
    <div class="card"><h3>${L('أنظمة العمل', 'Work patterns')}</h3>${Object.entries(s.schedules).map(([k, v]) => `<div class="sched" data-sched="${k}" style="margin-bottom:12px"><b>${esc(L(v.label_ar, v.label))}</b>
        <div class="row" style="flex-wrap:wrap;gap:6px;margin:6px 0">${days.map(d => `<label class="check"><input type="checkbox" data-wd="${d}" ${v.weekend.includes(d) ? 'checked' : ''}> ${t('wd_' + d)}</label>`).join('')}</div>
        <div class="row" style="gap:10px"><label class="f">${L('ساعات في الأسبوع', 'Hours a week')}<input class="i sm num" type="number" data-wh value="${v.weekly_hours}" style="width:90px"></label><label class="check"><input type="checkbox" data-flex ${v.flex ? 'checked' : ''}> ${L('مواعيد مرنة', 'Flexible hours')}</label></div></div>`).join('')}
      <p class="muted small">${L('العلامة = إجازة أسبوعية.', 'Ticked = weekly day off.')}</p><button class="btn pri" id="saveSched">${t('save')}</button></div>
    <div class="card"><h3>${L('التأخير والوقت الإضافي', 'Lateness and overtime')}</h3><div class="form two">${n('attendance', 'grace_minutes', L('دقايق السماح', 'Grace minutes'))}${n('attendance', 'late_allowed_per_month', L('تأخيرات من غير خصم في الشهر', 'Late days without deduction / month'))}
      ${n('payroll', 'flex_short_hour_rate', L('خصم الساعة الناقصة للمرن (0 = مقفول)', 'Flexible: deduction per missing hour (0 = off)'))}
      ${n('payroll', 'ot_day', L('معامل الوقت الإضافي نهارا', 'Overtime rate, day'))}${n('payroll', 'ot_night', L('معامل الوقت الإضافي ليلا', 'Overtime rate, night'))}
      ${n('payroll', 'holiday_work_rate', L('الشغل في إجازة رسمية أو يوم الراحة: أيام زيادة عن كل يوم (1 = أجر مضاعف)', 'Work on an official holiday or rest day: extra days of pay per day (1 = double pay)'), { ph: '1' })}</div>
      <p class="muted small">${L('خصم التأخير بالشرايح في لائحة الجزاءات تحت. الوقت الإضافي محدش بيطلبه: بيتسجل أوتوماتيك للي عقده فيه وقت إضافي (من ملف الموظف)، والقواعد تحت.', 'Lateness deductions use the tiers in the penalties regulation below. Nobody asks for overtime: it is recorded automatically for people whose contract includes it (set on the person\'s file), with the rules below.')}</p>
      <div class="row"><button class="btn pri" data-save2="attendance,payroll">${t('save')}</button></div></div>
    ${otSettingsCard(s.overtime || {})}
    <div class="card"><h3>${L('الإجازات', 'Leave')}</h3><div class="form two">${n('leave', 'annual_days', L('السنوية (أيام عمل)', 'Annual (working days)'))}${n('leave', 'notice_days', L('تتطلب قبلها بكام يوم', 'Request how many days ahead'))}
      ${n('leave', 'casual_days', L('العارضة في السنة', 'Casual a year'))}${n('leave', 'casual_max_at_once', L('العارضة في المرة', 'Casual at once'))}
      ${n('leave', 'sick_days', L('المرضي في السنة (فاضي = حسب القانون)', 'Sick days a year (empty = legal minimum)'), { ph: L('حسب القانون', 'legal minimum') })}${tx('leave', 'sick_pay', L('أجر الإجازة المرضية (نص)', 'Sick pay (text)'))}
      ${n('leave', 'unpaid_max_days', L('أقصى بدون أجر (أيام)', 'Unpaid max (days)'))}${n('leave', 'emergency_max_days', L('أقصى طارئة (أيام)', 'Emergency max (days)'))}
      ${n('leave', 'senior_days', L('بعد 10 سنين أو سن 50', 'After 10 years or age 50'))}${n('leave', 'disability_days', L('ذوي الإعاقة', 'Disability'))}
      ${n('leave', 'carry_max', L('أقصى أيام بترحل للسنة الجاية', 'Most days carried into next year'), { ph: '7' })}${n('leave', 'carry_expiry_months', L('الأيام المرحلة تخلص بعد (شهور، 0 = مبتخلصش)', 'Carried days expire after (months, 0 = never)'), { ph: '3' })}
      ${ck('leave', 'after_probation', L('السنوية بعد فترة الاختبار بس', 'Annual leave only after probation'))}${ck('leave', 'sick_certificate', L('المرضي محتاج شهادة طبية', 'Sick leave needs a medical certificate'))}${ck('leave', 'ceo_final', L('موافقة الرئيس التنفيذي لوحدها كفاية', 'The CEO\'s approval alone is enough'))}</div>
      <button class="btn pri" data-save2="leave" style="margin-top:10px">${t('save')}</button></div>
    <div class="card"><h3>${L('المكافأة والجزاءات', 'Bonus and discipline')}</h3><div class="form two">${n('bonus', 'gate', L('أقل نتيجة للمكافأة %', 'Minimum score for a bonus %'), { pct: 1 })}${n('bonus', 'kpi_cap', L('أقصى ما يتحسب للمؤشر %', 'Each KPI counts up to %'), { pct: 1 })}
      </div>
      <p class="muted small">${L('سلم الإنذارات ومدتها والمخالفات الجسيمة في لائحة الجزاءات تحت.', 'The warning ladder, how long warnings count and gross misconduct are in the penalties regulation below.')}</p>
      <div class="row" style="margin-top:10px"><button class="btn pri" data-save2="bonus">${t('save')}</button></div></div>
    <div class="card"><h3>${L('يوم الطوارئ لمديرين الحسابات', 'On call day for account managers')}</h3><div class="form two"><label class="f">${L('اليوم', 'Day')}<select class="i" data-sec="on_call" data-k="day">${days.map(d => `<option value="${d}" ${+s.on_call.day === d ? 'selected' : ''}>${t('wd_' + d)}</option>`).join('')}</select></label>
      ${tx('on_call', 'note_ar', L('الشرح بالعربي', 'Note in Arabic'))}${tx('on_call', 'note', L('الشرح بالإنجليزي', 'Note in English'))}</div><button class="btn pri" data-save2="on_call" style="margin-top:10px">${t('save')}</button></div>
    <div class="card" style="grid-column:1/-1"><h3>${L('خطط العمولة الجاهزة', 'Commission plan templates')}</h3><p class="muted small">${L('كل وظيفة ليها خطة جاهزة بتتنسخ للموظف لما يتعين. ممكن تتغير لكل موظف لوحده من ملفه.', 'Each job has a template that is copied to a person when they are hired. It can be changed per person in their file.')}</p>
      <div class="grid g3">${Object.entries(s.commission.plans || {}).map(([k, p]) => `<div class="card" data-plan="${k}"><b>${esc({ sales: L('المبيعات', 'Sales'), sales_lead: L('قائد فريق ورئيس المبيعات', 'Sales team lead and head'), account_manager: L('مديرين الحسابات', 'Account managers') }[k] || k)}</b>${planEditor(p)}</div>`).join('')}</div>
      <button class="btn pri" id="savePlans" style="margin-top:10px">${t('save')}</button></div>`;
  $$('[data-plan]', box).forEach(bindPlanEditor);
  const read = sec => { const v = JSON.parse(JSON.stringify(s[sec])); $$(`[data-sec="${sec}"]`, box).forEach(i => { v[i.dataset.k] = i.type === 'checkbox' ? i.checked : i.type === 'number' ? (i.value === '' ? null : i.dataset.pct ? +i.value / 100 : +i.value) : i.tagName === 'SELECT' ? +i.value : i.value; }); return v; };
  const saveKeys = async keys => { try { for (const k of keys) { const v = read(k); await api('settingsSave', { key: k, value: v }); s[k] = v; } toast(L('اتحفظ وقواعد العمل اتحدثت', 'Saved and the work rules are updated')); } catch (e) { fail(e); } };
  $$('[data-save2]', box).forEach(b => b.onclick = () => saveKeys(b.dataset.save2.split(',')));
  $('#saveSched', box).onclick = async () => { const v = JSON.parse(JSON.stringify(s.schedules));
    $$('[data-sched]', box).forEach(d => { const k = d.dataset.sched; v[k].weekend = $$('[data-wd]', d).filter(c => c.checked).map(c => +c.dataset.wd); v[k].weekly_hours = +$('[data-wh]', d).value; v[k].flex = $('[data-flex]', d).checked; });
    try { await api('settingsSave', { key: 'schedules', value: v }); s.schedules = v; toast(L('اتحفظ', 'Saved')); } catch (e) { fail(e); } };
  $('#saveOt', box) && ($('#saveOt', box).onclick = async () => { const v = { approval: $('#otApproval', box).value, off_days: $('#otOff', box).checked, night_from: $('#otNf', box).value, night_to: $('#otNt', box).value };
    ['step_minutes', 'min_minutes', 'max_hours', 'catchup_days'].forEach(k => v[k] = +$(`[data-ot="${k}"]`, box).value);
    try { const r = await api('settingsSave', { key: 'overtime', value: v }); s.overtime = r.value; toast(L('اتحفظ وقواعد العمل اتحدثت', 'Saved and the work rules are updated')); } catch (e) { fail(e); } });
  $('#savePlans', box).onclick = async () => { const plans = JSON.parse(JSON.stringify(s.commission.plans));
    $$('[data-plan]', box).forEach(c => { const p = readPlan(c); plans[c.dataset.plan] = { ...plans[c.dataset.plan], ...p }; });
    try { await api('settingsSave', { key: 'commission', value: { plans } }); toast(L('اتحفظ', 'Saved')); } catch (e) { fail(e); } };
  $('#pubRules', box) && ($('#pubRules', box).onclick = async () => { const on = !s.rules_policy.published;
    if (on && !await confirmBox(L('قواعد العمل هتظهر لكل الموظفين وكل واحد هيوصله إشعار يقراها ويوافق. تكمل؟', 'The work rules will be shown to every employee and each will be asked to read and agree. Continue?'))) return;
    try { await api('settingsSave', { key: 'rules_policy', value: { published: on } }); App.go(); } catch (e) { fail(e); } });
}
/** How automatic overtime is recorded and who confirms it: the CEO decides; everyone else with settings access reads it. */
function otSettingsCard(o) {
  const ceo = App.me.role === 'ceo', dis = ceo ? '' : 'disabled';
  const num = (k, l, step = '1') => `<label class="f">${l}<input class="i num" type="number" step="${step}" data-ot="${k}" value="${esc(o[k] ?? '')}" ${dis}></label>`;
  return `<div class="card"><h3>${L('الوقت الإضافي الأوتوماتيك', 'Automatic overtime')}</h3>
    <p class="muted small">${L('اللي عقده فيه وقت إضافي، الوقت بعد آخر الشيفت بيتسجل لوحده لما يسجل انصراف، وبيدخل مسار الموافقة. اللي عقده مفيهوش مش بيتسجله حاجة.', 'For people whose contract includes overtime, time after the shift end is recorded by itself at check out and goes into the approval chain. People without it in their contract get nothing recorded.')}</p>
    <div class="form two"><label class="f full">${L('مين بيأكد', 'Who confirms')}<select class="i" id="otApproval" ${dis}><option value="manager" ${o.approval !== 'auto' ? 'selected' : ''}>${L('المدير بيأكد أو يقلل (مسار الموافقة)', 'The manager confirms or lowers it (approval chain)')}</option><option value="auto" ${o.approval === 'auto' ? 'selected' : ''}>${L('بيتوافق عليه أوتوماتيك', 'Approved automatically')}</option></select></label>
      ${num('step_minutes', L('بيتحسب كل كام دقيقة (بالتقريب لتحت)', 'Counted in steps of (minutes, rounded down)'))}${num('min_minutes', L('أقل من كام دقيقة مش بيتسجل', 'Not recorded under (minutes)'))}
      ${num('max_hours', L('أقصى ساعات في اليوم (0 = من غير حد)', 'Most hours a day (0 = no cap)'), '0.5')}${num('catchup_days', L('المراجعة الليلية بترجع كام يوم', 'Nightly catch up looks back (days)'))}
      <label class="f">${L('الليل من', 'Night from')}<input class="i" type="time" id="otNf" value="${esc(o.night_from || '22:00')}" ${dis}></label><label class="f">${L('لحد', 'Night until')}<input class="i" type="time" id="otNt" value="${esc(o.night_to || '06:00')}" ${dis}></label>
      <label class="check full"><input type="checkbox" id="otOff" ${o.off_days ? 'checked' : ''} ${dis}> ${L('الشغل يوم الراحة أو الإجازة الرسمية يتسجل وقت إضافي كمان (غير كده بيتحسب شغل في إجازة بس)', 'Work on a rest day or official holiday is also recorded as overtime (otherwise it is paid as holiday work only)')}</label></div>
    ${ceo ? `<div class="row" style="margin-top:10px"><button class="btn pri" id="saveOt">${t('save')}</button></div>` : `<p class="muted small">${L('الرئيس التنفيذي بس اللي بيغير القواعد دي.', 'Only the CEO changes these rules.')}</p>`}</div>`;
}
/* ---------- settings: hiring only through openings (the CEO's loading window) and the grade scale ---------- */
async function hireSettings(box, s) {
  let w = { open: false, until: null };
  try { w = (await get('loadingWindow')).window; } catch (e) { }
  const ceo = App.me.role === 'ceo';
  const max = new Date(Date.now() + 180 * 86400000).toISOString().slice(0, 10);
  box.innerHTML = `<div class="card"><h3>${L('إدخال الموظفين الحاليين', 'Loading existing staff')}</h3>
      <p class="muted small">${L('أي حد جديد بينضم من خلال وظيفة مفتوحة: مرشح، عرض اتقبل، وبعدها "اعمل الموظف". للبداية بس، المدير التنفيذي بيفتح فترة الموارد البشرية تدخل فيها الناس اللي شغالين فعلا، واحد واحد أو من ملف. المدير التنفيذي بيقدر يضيف حد مباشرة في أي وقت، مع كتابة السبب.', 'Every new person joins through a job opening: a candidate, an accepted offer, then "Create the employee". Only for go live, the CEO opens a window in which HR enters the people who already work here, one by one or from a file. The CEO can add someone directly at any time, with a short reason.')}</p>
      <div class="row" style="flex-wrap:wrap;gap:8px;margin:8px 0">${w.open ? `<span class="chip good">${L('مفتوحة لحد', 'Open until')} <span class="num">${fmtDate(w.until)}</span></span>` : `<span class="chip">${L('مقفولة', 'Closed')}</span>`}</div>
      ${ceo ? `<div class="form two"><label class="f">${L('مفتوحة لحد (وبيتقفل لوحده بعدها)', 'Open until (it closes by itself after)')}<input class="i" type="date" id="lwUntil" min="${todayISO()}" max="${max}" value="${esc(w.open ? w.until : '')}"></label></div>
        <div class="row" style="margin-top:10px;flex-wrap:wrap;gap:8px"><button class="btn pri" id="lwSave">${w.open ? L('غير التاريخ', 'Change the date') : L('افتح الفترة', 'Open the window')}</button>${w.open ? `<button class="btn ghost" id="lwClose">${L('اقفلها دلوقتي', 'Close it now')}</button>` : ''}</div>`
      : `<p class="muted small">${L('المدير التنفيذي بس اللي بيفتح الفترة ويقفلها.', 'Only the CEO opens and closes this window.')}</p>`}</div>
    <div class="card" id="gradesCard"></div>`;
  gradesCardDraw($('#gradesCard', box), s.levels);
  const save = async until => { try { await api('loadingWindowSave', { until }); toast(L('اتحفظ', 'Saved')); await App.refreshBadges(); App.go(); } catch (e) { fail(e); } };
  $('#lwSave', box) && ($('#lwSave', box).onclick = () => { const v = $('#lwUntil', box).value; if (!v) return toast(errMsg('bad_date'), true); save(v); });
  $('#lwClose', box) && ($('#lwClose', box).onclick = () => save(''));
}
/** The grade card: G1 to G10 with their names, and the editor (names and meanings in English and Arabic, pay band). */
function gradesCardDraw(card, levels) {
  const canEdit = (App.me.perms || []).includes('settings.manage');
  const band = l => l.band_min === null && l.band_max === null || (l.band_min === undefined && l.band_max === undefined) ? '' : `<span class="muted small num">${l.band_min !== null && l.band_min !== undefined ? money(l.band_min) : '…'} ${App.lang === 'en' ? 'to' : 'لـ'} ${l.band_max !== null && l.band_max !== undefined ? money(l.band_max) : '…'}</span>`;
  card.innerHTML = `<h3>${L('الدرجات من G1 لـ G10', 'Grades G1 to G10')} <span class="chip warn">${L('مسودة لحد ما تتعتمد', 'Draft until agreed')}</span></h3>
    <p class="muted small">${L('درجة واحدة للشركة كلها. الدرجات بتبان على الهيكل التنظيمي وبترتبه: المدير المفروض يكون في درجة أعلى من فريقه.', 'One grade scale for the whole company. Grades show on the org chart and order it: a manager should sit above their team.')}</p>
    <div>${[...levels].reverse().map(l => `<div class="li"><b class="num" style="min-width:40px">${esc(l.code)}</b><div class="grow"><div class="t">${esc(L(l.title_ar, l.title))}</div><div class="s">${esc(L(l.meaning_ar, l.meaning) || '')}</div></div>${band(l)}</div>`).join('')}</div>
    <div class="row" style="margin-top:10px;flex-wrap:wrap;gap:8px">${canEdit ? `<button class="btn pri" id="grEdit">${L('عدل الدرجات', 'Edit the grades')}</button>` : ''}<a class="btn ghost" href="#/ladder">${L('السلم الوظيفي', 'Grades and ladders')}</a><a class="btn ghost" href="#/org/grades">${L('الهيكل حسب الدرجات', 'Org chart by grade')}</a></div>`;
  $('#grEdit', card) && ($('#grEdit', card).onclick = () => gradesDialog(levels, v => gradesCardDraw(card, v)));
}
function gradesDialog(levels, done) {
  const row = l => `<div class="card gr-row" style="margin-bottom:10px;padding:12px"><div class="form two">
      <label class="f">${L('الكود', 'Code')}<input class="i num" name="code" value="${esc(l.code || '')}" ${/^G([1-9]|10)$/.test(l.code || '') ? 'readonly' : ''} dir="ltr"></label><span></span>
      <label class="f">${L('الاسم بالإنجليزي', 'Name in English')}<input class="i" name="title" value="${esc(l.title || '')}" dir="ltr"></label>
      <label class="f">${L('الاسم بالعربي', 'Name in Arabic')}<input class="i" name="title_ar" value="${esc(l.title_ar || '')}" dir="rtl"></label>
      <label class="f">${L('معناها بالإنجليزي', 'What it means (English)')}<input class="i" name="meaning" value="${esc(l.meaning || '')}" dir="ltr"></label>
      <label class="f">${L('معناها بالعربي', 'What it means (Arabic)')}<input class="i" name="meaning_ar" value="${esc(l.meaning_ar || '')}" dir="rtl"></label>
      <label class="f">${L('أقل مرتب', 'Pay band from')}<input class="i num" type="number" min="0" name="band_min" value="${l.band_min ?? ''}"></label>
      <label class="f">${L('أعلى مرتب', 'Pay band to')}<input class="i num" type="number" min="0" name="band_max" value="${l.band_max ?? ''}"></label></div></div>`;
  const { el, close } = modal({ title: L('الدرجات', 'Grades'), wide: true, body: `<p class="muted small">${L('من G1 (بداية) لـ G10 (الرئيس التنفيذي). الكود ثابت؛ الاسم والمعنى ونطاق المرتب بتتعدل. تقدر تضيف درجة بعد G10.', 'From G1 (entry) to G10 (chief executive). The code stays; the name, meaning and pay band can change. You can add a grade after G10.')}</p>
    <div id="grRows">${levels.map(row).join('')}</div>`, foot: `<button class="btn ghost" id="grAdd">+ ${L('درجة', 'Grade')}</button><button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('#grAdd', el).onclick = () => { $('#grRows', el).insertAdjacentHTML('beforeend', row({})); const ins = $$('#grRows .gr-row', el); ins[ins.length - 1].scrollIntoView({ block: 'center' }); };
  $('[data-go]', el).onclick = async ev => {
    const v = $$('#grRows .gr-row', el).map(r => { const o = {}; $$('input', r).forEach(i => o[i.name] = i.type === 'number' ? (i.value === '' ? null : +i.value) : i.value.trim()); return o; }).filter(l => l.code);
    busy(ev.target, true);
    try {
      const r = await api('settingsSave', { key: 'levels', value: v });
      App.levels = r.value; close(); toast(L('اتحفظ', 'Saved'));
      if (r.grade_warnings && r.grade_warnings.length && typeof gradeWarnings === 'function') setTimeout(() => toast(gradeWarnings(r.grade_warnings), true), 400);
      done && done(r.value);
    } catch (e) { fail(e); busy(ev.target, false); }
  };
}
/** Job titles editor (settings); the grades have their own card (hireSettings). */
function structureSettings(box, s) {
  const tracks = s.tracks, plans = Object.keys(s.commission.plans || {}), sch = Object.keys(s.schedules);
  const sel = (name, list, val, lab) => `<select class="i sm" name="${name}"><option value=""></option>${list.map(x => `<option value="${x}" ${x === val ? 'selected' : ''}>${esc(lab ? lab(x) : x)}</option>`).join('')}</select>`;
  const jobRow = x => `<tr class="jr"><td><input class="i sm num" name="key" value="${esc(x.key || '')}" style="width:150px" dir="ltr"></td><td><input class="i sm" name="title" value="${esc(x.title || '')}"></td><td><input class="i sm" name="title_ar" value="${esc(x.title_ar || '')}"></td>
    <td>${sel('track', tracks.map(tr => tr.key), x.track, k => L(tracks.find(tr => tr.key === k).label_ar, tracks.find(tr => tr.key === k).label))}</td><td>${sel('grade', s.levels.map(l => l.code), x.grade)}</td><td>${sel('schedule', sch, x.schedule, k => L(s.schedules[k].label_ar, s.schedules[k].label))}</td>
    <td>${sel('plan', plans, x.plan)}</td><td><input type="checkbox" name="on_call" ${x.on_call ? 'checked' : ''}></td></tr>`;
  box.innerHTML = `<div class="card" style="grid-column:1/-1"><h3>${L('الوظايف في كل مسار', 'Job titles on each ladder')}</h3><p class="muted small">${L('لما تختار الوظيفة للموظف، المسمى والدرجة ونظام العمل وخطة العمولة بيتملوا لوحدهم.', 'Picking a job for a person fills their title, grade, work pattern and commission plan.')}</p>
      <div class="tablewrap"><table class="tbl" id="jbTbl"><thead><tr><th>key</th><th>${L('المسمى', 'Title')}</th><th>${L('بالعربي', 'Arabic')}</th><th>${L('المسار', 'Ladder')}</th><th>${L('الدرجة', 'Grade')}</th><th>${L('نظام العمل', 'Pattern')}</th><th>${L('الخطة', 'Plan')}</th><th>${L('طوارئ', 'On call')}</th></tr></thead><tbody>${s.job_titles.map(jobRow).join('')}</tbody></table></div>
      <div class="row" style="margin-top:10px"><button class="btn ghost" id="jbAdd">+ ${L('وظيفة', 'Job')}</button><button class="btn pri" id="jbSave">${t('save')}</button></div></div>`;
  $('#jbAdd', box).onclick = () => $('#jbTbl tbody', box).insertAdjacentHTML('beforeend', jobRow({}));
  $('#jbSave', box).onclick = async () => { const v = $$('#jbTbl tr.jr', box).map(r => { const o = {}; $$('input,select', r).forEach(i => { if (i.type === 'checkbox') o[i.name] = i.checked; else if (i.value.trim()) o[i.name] = i.value.trim(); }); return o; }).filter(x => x.key && x.title);
    try { const r = await api('settingsSave', { key: 'job_titles', value: v }); App.jobs = v; toast(L('اتحفظ', 'Saved'));
      if (r.grade_warnings && r.grade_warnings.length) setTimeout(() => toast(gradeWarnings(r.grade_warnings), true), 400); } catch (e) { fail(e); } };
}
