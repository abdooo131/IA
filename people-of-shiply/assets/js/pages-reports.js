/* People of Shiply · Reports: one page, a tab per subject, each tab only for the people allowed to see it. Every tab downloads as CSV. */
'use strict';

DICT.m_reports = DICT.m_reports || ['التقارير', 'Reports'];
ERR.range_too_long = ERR.range_too_long || ['الفترة أطول من سنة. اختار فترة أقصر', 'That period is longer than a year. Pick a shorter one'];

(function () {
  if (document.getElementById('rpStyle')) return;
  const s = document.createElement('style'); s.id = 'rpStyle';
  s.textContent = `.rp-bar{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin-bottom:14px}.rp-bar .f{display:flex;flex-direction:column;gap:4px;font-size:12.5px;color:var(--muted)}
.rp-bar .i{width:auto;min-width:0}.rp-bar .grow{flex:1}.rp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px;margin-top:14px}
.rp-grid>.card,.rp-card{min-width:0}.rp-card{margin-top:14px}.rp-card h3{margin:0 0 10px}.rp-tbl th,.rp-tbl td{white-space:nowrap}.rp-tbl td.wrap{white-space:normal;min-width:140px}
.rp-tbl tr.tot td{font-weight:700;background:var(--soft)}.rp-note{margin:10px 0 0}.rp-tabs{margin-bottom:12px}.txt-good{color:var(--good);font-weight:700}
@media(max-width:620px){.rp-grid{grid-template-columns:1fr}.rp-bar .f{flex:1 1 140px}.rp-bar .i{width:100%}.rp-bar .btn{flex:1 1 auto}}`;
  document.head.appendChild(s);
})();

const RP_TAB = {
  people: ['الموظفين', 'People'], attendance: ['الحضور', 'Attendance'], requests: ['الإجازات والطلبات', 'Leave and requests'],
  pay: ['المرتبات', 'Pay'], sales: ['المبيعات', 'Sales'], discipline: ['الانضباط', 'Discipline'], hiring: ['التعيينات', 'Hiring'],
};
const rpState = { from: null, to: null, mode: 'month', grade: '' };
const RP_GRADED = ['people', 'attendance']; // tabs that can be filtered by grade
const rpN = v => v === null || v === undefined ? '—' : Number(v).toLocaleString(App.lang === 'en' ? 'en-US' : 'ar-EG-u-nu-latn', { maximumFractionDigits: 1 });
const rpM = v => v === null || v === undefined ? '—' : money(v);
const rpPct = v => v === null || v === undefined ? '—' : rpN(v) + '%';
const rpWho = p => p ? `<b>${esc(nm(p))}</b> <span class="muted small num">${esc(p.code || '')}</span>` : `<span class="muted">${L('من غير مسؤول', 'No owner')}</span>`;
const rpDept = x => esc(App.lang === 'en' ? (x.department || x.department_ar || L('من غير قسم', 'No department')) : (x.department_ar || x.department || L('من غير قسم', 'No department')));
const rpSt = s => esc(DICT['st_' + s] ? t('st_' + s) : (typeof CASE_ST !== 'undefined' && CASE_ST[s] ? L(CASE_ST[s][0], CASE_ST[s][1]) : s));
const rpKind = k => typeof kindTxt === 'function' ? esc(kindTxt(k)) : esc(k);
const rpType = k => esc(DICT['rt_' + k] ? t('rt_' + k) : k);
const rpLeave = k => esc(DICT['lt_' + k] ? t('lt_' + k) : k);
const rpStage = s => esc(DICT['ls_' + s] ? t('ls_' + s) : s);
const rpStep = s => esc(DICT['ws_' + s] ? t('ws_' + s) : s);
function rpHours(h) {
  if (h === null || h === undefined) return '—';
  return h < 24 ? L(`${rpN(h)} ساعة`, `${rpN(h)} h`) : L(`${rpN(Math.round(h / 2.4) / 10)} يوم`, `${rpN(Math.round(h / 2.4) / 10)} days`);
}
function rpTable(head, rows, empty) {
  if (!rows.length) return `<div class="muted small" style="padding:6px 0">${empty || L('مفيش حاجة في الفترة دي', 'Nothing in this period')}</div>`;
  return `<div class="tablewrap"><table class="tbl rp-tbl"><thead><tr>${head.map(h => `<th>${h}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table></div>`;
}
const rpCard = (title, body, extra = '') => `<div class="card rp-card" ${extra}><h3>${title}</h3>${body}</div>`;
const rpStat = (v, l, cls = '') => `<div class="stat"><div class="v num ${cls}">${v}</div><div class="l">${l}</div></div>`;

App.pages.reports = async (el, arg) => {
  setTitle(t('m_reports'));
  if (!rpState.from) { const m = todayISO().slice(0, 7); rpState.from = m + '-01'; rpState.to = rpMonthEnd(m); }
  const tab = (arg || '').split('/')[0];
  const j = await get('reports', Object.assign(tab ? { tab } : {}, { from: rpState.from, to: rpState.to }, rpState.grade && (!tab || RP_GRADED.includes(tab)) ? { grade: rpState.grade } : {}));
  const graded = RP_GRADED.includes(j.tab);
  rpState.from = j.from; rpState.to = j.to;
  const month = j.from.slice(0, 7), isMonth = j.from === month + '-01' && j.to === rpMonthEnd(month);
  if (!isMonth) rpState.mode = 'range';
  const pay = j.tab === 'pay';
  const csv = `api/?a=reportsCsv&tab=${encodeURIComponent(j.tab)}&from=${j.from}&to=${j.to}${graded && rpState.grade ? '&grade=' + encodeURIComponent(rpState.grade) : ''}`;
  el.innerHTML = `<div class="tabs rp-tabs">${j.tabs.map(x => `<button data-tab="${x.key}" class="${x.key === j.tab ? 'on' : ''}">${L(...RP_TAB[x.key])}</button>`).join('')}</div>
    <div class="rp-bar">
      ${pay ? '' : `<label class="f">${L('الفترة', 'Period')}<select class="i" id="rpMode"><option value="month" ${rpState.mode === 'month' ? 'selected' : ''}>${L('شهر', 'A month')}</option><option value="range" ${rpState.mode === 'range' ? 'selected' : ''}>${L('من تاريخ لتاريخ', 'From a date to a date')}</option></select></label>`}
      <label class="f ${rpState.mode === 'month' || pay ? '' : 'hidden'}" id="rpMonthF">${pay ? L('آخر 12 شهر لحد', 'Last 12 months up to') : L('الشهر', 'Month')}<input class="i" type="month" id="rpMonth" value="${pay ? j.to.slice(0, 7) : month}"></label>
      ${pay ? '' : `<label class="f ${rpState.mode === 'range' ? '' : 'hidden'}" id="rpFromF">${L('من', 'From')}<input class="i" type="date" id="rpFrom" value="${j.from}"></label>
      <label class="f ${rpState.mode === 'range' ? '' : 'hidden'}" id="rpToF">${L('لحد', 'To')}<input class="i" type="date" id="rpTo" value="${j.to}"></label>
      <button class="btn ghost ${rpState.mode === 'range' ? '' : 'hidden'}" id="rpGo">${L('اعرض', 'Show')}</button>`}
      ${graded ? `<label class="f">${L('الدرجة', 'Grade')}<select class="i" id="rpGrade"><option value="">${L('كل الدرجات', 'All grades')}</option>${(App.levels || []).map(l => `<option value="${esc(l.code)}" ${rpState.grade === l.code ? 'selected' : ''}>${esc(l.code)} · ${esc(L(l.title_ar, l.title))}</option>`).join('')}<option value="none" ${rpState.grade === 'none' ? 'selected' : ''}>${L('من غير درجة', 'No grade yet')}</option></select></label>` : ''}
      <div class="grow"></div>
      <a class="btn pri" id="rpCsv" href="${csv}" download>${icon('file')} ${L('تنزيل CSV', 'Download CSV')}</a>
    </div>
    <div id="rpBody">${rpRender(j)}</div>`;
  $$('[data-tab]', el).forEach(b => b.onclick = () => { location.hash = '#/reports/' + b.dataset.tab; });
  const reload = () => App.go();
  $('#rpGrade', el) && ($('#rpGrade', el).onchange = e => { rpState.grade = e.target.value; reload(); });
  const mon = $('#rpMonth', el);
  mon.onchange = () => { if (!mon.value) return; rpState.mode = pay ? rpState.mode : 'month'; rpState.from = mon.value + '-01'; rpState.to = rpMonthEnd(mon.value); reload(); };
  if (!pay) {
    $('#rpMode', el).onchange = e => {
      rpState.mode = e.target.value;
      if (rpState.mode === 'month') return mon.onchange();
      $('#rpMonthF', el).classList.add('hidden'); ['rpFromF', 'rpToF', 'rpGo'].forEach(id => $('#' + id, el).classList.remove('hidden'));
    };
    $('#rpGo', el).onclick = () => { const f = $('#rpFrom', el).value, to = $('#rpTo', el).value; if (!f || !to) return toast(errMsg('bad_date'), true); if (to < f) return toast(errMsg('bad_range'), true); rpState.from = f; rpState.to = to; reload(); };
  }
  if (!tab && j.tab) history.replaceState(null, '', '#/reports/' + j.tab);
};
function rpMonthEnd(m) { const [y, mo] = m.split('-').map(Number); const d = new Date(Date.UTC(y, mo, 0)); return d.toISOString().slice(0, 10); }
function rpPeriodTxt(j) { return j.tab === 'pay' ? '' : `<div class="muted small" style="margin-bottom:10px">${L('الفترة', 'Period')}: <span class="num">${fmtDate(j.from)}</span> ← <span class="num">${fmtDate(j.to)}</span></div>`.replace('←', App.lang === 'en' ? '→' : '←'); }
function rpRender(j) {
  const d = j.data;
  const f = { people: rpPeople, attendance: rpAttendance, requests: rpRequests, pay: rpPay, sales: rpSales, discipline: rpDiscipline, hiring: rpHiring }[j.tab];
  return rpPeriodTxt(j) + (f ? f(d, j) : '');
}

/* ---------- 1. people ---------- */
function rpPeople(d) {
  const st = d.statuses;
  return `<div class="stats">${rpStat(rpN(d.headcount), L('عدد الموظفين في آخر الفترة', 'Headcount at the end of the period'))}${rpStat(rpN(d.joiners.length), L('انضموا', 'Joined'))}
      ${rpStat(rpN(d.leavers.length), L('سابوا', 'Left'))}${rpStat(rpN(d.documents.length + d.unsigned.length), L('أوراق ناقصة', 'Papers missing'), d.documents.length + d.unsigned.length ? 'txt-warn' : '')}</div>
    ${d.grades ? rpCard(L('العدد حسب الدرجة', 'Headcount by grade'), rpTable([L('الدرجة', 'Grade'), L('المسمى', 'Title'), L('العدد', 'People')],
      d.grades.filter(x => x.count || x.grade).map(x => `<tr><td class="num"><b>${esc(x.grade || '—')}</b></td><td>${esc(L(x.title_ar, x.title))}</td><td class="num">${rpN(x.count)}</td></tr>`))) : ''}
    ${rpCard(L('العدد حسب القسم والحالة', 'Headcount by department and status'), rpTable([L('القسم', 'Department'), L('الإجمالي', 'Total'), ...st.map(s => rpSt(s))],
      d.departments.map(x => `<tr><td>${rpDept(x)}</td><td class="num"><b>${rpN(x.total)}</b></td>${st.map(s => `<td class="num">${rpN(x.by_status[s] || 0)}</td>`).join('')}</tr>`)))}
    <div class="rp-grid">
      ${`<div class="card"><h3>${L('انضموا في الفترة', 'Joined in the period')}</h3>${rpTable([L('الاسم', 'Name'), L('القسم', 'Department'), L('تاريخ التعيين', 'Hired')], d.joiners.map(x => `<tr><td>${rpWho(x)}</td><td>${rpDept(x)}</td><td class="num">${fmtDate(x.date)}</td></tr>`))}</div>`}
      ${`<div class="card"><h3>${L('سابوا في الفترة', 'Left in the period')}</h3>${rpTable([L('الاسم', 'Name'), L('القسم', 'Department'), L('آخر يوم', 'Last day')], d.leavers.map(x => `<tr><td>${rpWho(x)}</td><td>${rpDept(x)}</td><td class="num">${fmtDate(x.date)}</td></tr>`))}</div>`}
    </div>
    ${rpCard(L('في فترة الاختبار', 'On probation'), rpTable([L('الاسم', 'Name'), L('القسم', 'Department'), L('تاريخ التعيين', 'Hired'), L('الاختبار بيخلص', 'Probation ends'), L('باقي', 'Days left')],
      d.probation.map(x => `<tr><td>${rpWho(x)}</td><td>${rpDept(x)}</td><td class="num">${fmtDate(x.hire_date)}</td><td class="num">${fmtDate(x.probation_end)}</td><td class="num ${x.days_left !== null && x.days_left < 0 ? 'txt-bad' : x.days_left !== null && x.days_left <= 30 ? 'txt-warn' : ''}">${x.days_left === null ? '—' : rpN(x.days_left)}</td></tr>`), L('مفيش حد في فترة الاختبار', 'Nobody is on probation')))}
    <div class="rp-grid">
      <div class="card"><h3>${L('العقد لسه متوقعش', 'Contract not signed yet')}</h3>${rpTable([L('الاسم', 'Name'), L('القسم', 'Department'), L('تاريخ التعيين', 'Hired')], d.unsigned.map(x => `<tr><td>${rpWho(x)}</td><td>${rpDept(x)}</td><td class="num">${fmtDate(x.hire_date)}</td></tr>`), L('كل العقود موقعة', 'Every contract is signed'))}</div>
      <div class="card"><h3>${L('مستندات مستنية', 'Documents waiting')}</h3>${rpTable([L('المستند', 'Document'), L('الموظف', 'Employee'), L('الحالة', 'Status'), L('من كام يوم', 'Days')],
        d.documents.map(x => `<tr class="click" data-href="#/documents/${x.id}"><td class="wrap"><b class="num">${esc(x.number)}</b><div class="small muted">${esc(x.title || '')}</div></td><td>${rpWho(x.employee)}</td><td>${chip(x.status)}</td><td class="num">${rpN(x.days)}</td></tr>`), L('مفيش مستندات مستنية', 'No documents waiting'))}</div>
    </div>
    ${d.papers ? rpCard(L('الأوراق الشخصية اللي لسه ناقصة', 'Personal papers not complete'), rpTable([L('الموظف', 'Employee'), L('المطلوب', 'Needed'), L('صورة لسه مترفعتش', 'Scan to upload'), L('مستنية مراجعة', 'Waiting for HR check'), L('الأصل لسه مستلمناهوش', 'Hard copy not received'), L('منتهية', 'Expired'), L('بتنتهي خلال 30 يوم', 'Expires in 30 days'), L('الناقص', 'Missing')],
      d.papers.map(x => `<tr><td>${rpWho(x)}</td><td class="num">${rpN(x.total)}</td><td class="num ${x.to_upload ? 'txt-warn' : ''}">${rpN(x.to_upload)}</td><td class="num">${rpN(x.waiting)}</td><td class="num">${rpN(x.not_received)}</td><td class="num ${x.expired ? 'txt-bad' : ''}">${rpN(x.expired)}</td><td class="num ${x.expires_soon ? 'txt-warn' : ''}">${rpN(x.expires_soon)}</td><td class="wrap small">${x.missing.map(m => esc(L(m.label_ar, m.label))).join(App.lang === 'en' ? ', ' : '، ')}</td></tr>`), L('كل الأوراق كاملة', 'Every file is complete'))) : ''}`;
}

/* ---------- 2. attendance ---------- */
function rpAttendance(d) {
  const T = d.totals, tiers = d.tiers;
  const tl = x => x.to === null ? L(`أكتر من ${x.from - 1} دقيقة`, `Over ${x.from - 1} min`) : L(`${x.from} لـ ${x.to} دقيقة`, `${x.from} to ${x.to} min`);
  const head = [L('الاسم', 'Name'), L('أيام العمل', 'Working days'), L('في الميعاد', 'On time'), L('تأخير', 'Late'), ...tiers.map(tl), L('غياب', 'Absent'), L('قضايا غياب', 'No show cases'), L('إجازة', 'Leave'), L('من غير انصراف', 'No check out'), L('نسبة الحضور', 'Attendance rate')];
  const row = (x, tot) => `<tr class="${tot ? 'tot' : ''}"><td>${tot ? L('إجمالي الشركة', 'Company total') + ` <span class="muted small">(${rpN(x.people)})</span>` : rpWho(x) + (x.tracked ? '' : ` <span class="chip sm">${L('مش بيسجل حضور', 'Not tracked')}</span>`)}</td>
    <td class="num">${rpN(x.due)}</td><td class="num">${rpN(x.present)}</td><td class="num ${x.late ? 'txt-warn' : ''}">${rpN(x.late)}</td>${x.late_tiers.map(n => `<td class="num">${rpN(n)}</td>`).join('')}
    <td class="num ${x.absent ? 'txt-bad' : ''}">${rpN(x.absent)}</td><td class="num">${rpN(x.no_show)}</td><td class="num">${rpN(x.leave)}</td><td class="num">${rpN(x.missing_out)}</td><td class="num"><b>${rpPct(x.rate)}</b></td></tr>`;
  return `${d.scope === 'team' ? `<div class="note" style="margin-bottom:12px">${L('انت شايف فريقك بس (اللي تحتك في الهيكل).', 'You see your own team only (the people under you).')}</div>` : ''}
    <div class="stats">${rpStat(rpPct(T.rate), L('نسبة الحضور', 'Attendance rate'))}${rpStat(rpN(T.late), L('أيام تأخير', 'Late days'))}${rpStat(rpN(T.absent), L('أيام غياب', 'Absent days'))}${rpStat(rpN(T.leave), L('أيام إجازة', 'Leave days taken'))}</div>
    ${rpCard(d.scope === 'team' ? L('فريقي', 'My team') : L('كل واحد', 'Per person'), rpTable(head, d.rows.map(x => row(x)).concat(d.rows.length ? [row(T, true)] : []), L('مفيش حد في الفترة دي', 'Nobody in this period'))
      + `<p class="muted small rp-note">${L('نسبة الحضور = (أيام الحضور + الإجازة المعتمدة) ÷ أيام العمل. التأخير مقسم بالدقايق بعد ميعاد البداية حسب لائحة الجزاءات. قضايا الغياب هي اللي اتفتحت رسمي بعد نشر قواعد العمل.', 'Attendance rate = (days present + approved leave) ÷ working days. Late days are split by minutes after the start time, as in the penalties regulation. No show cases are the formal ones opened after the work rules were published.')}</p>`)}`;
}

/* ---------- 3. leave and requests ---------- */
function rpRequests(d) {
  const st = d.statuses;
  return `<div class="stats">${rpStat(rpN(d.total), L('طلبات في الفترة', 'Requests in the period'))}${rpStat(rpHours(d.avg_hours), L('متوسط وقت القرار', 'Average time to decide'))}
      ${rpStat(rpN(d.leave.reduce((a, x) => a + x.days, 0)), L('أيام إجازة', 'Leave days taken'))}${rpStat(rpN(d.pending_old.length), L('مستنية أكتر من 3 أيام', 'Waiting over 3 days'), d.pending_old.length ? 'txt-bad' : '')}</div>
    ${rpCard(L('الطلبات حسب النوع والحالة', 'Requests by type and status'), rpTable([L('النوع', 'Type'), L('الإجمالي', 'Total'), ...st.map(rpSt), L('متوسط وقت القرار', 'Average time to decide')],
      d.types.map(x => `<tr><td>${rpType(x.type)}</td><td class="num"><b>${rpN(x.total)}</b></td>${st.map(s => `<td class="num">${rpN(x.by_status[s] || 0)}</td>`).join('')}<td class="num">${rpHours(x.avg_hours)}</td></tr>`)))}
    <div class="rp-grid">
      <div class="card"><h3>${L('الإجازات اللي اتاخدت', 'Leave taken')}</h3>${rpTable([L('النوع', 'Kind'), L('طلبات', 'Requests'), L('أيام عمل', 'Working days'), L('موظفين', 'People')],
        d.leave.map(x => `<tr><td>${rpLeave(x.leave_type)}</td><td class="num">${rpN(x.requests)}</td><td class="num"><b>${rpN(x.days)}</b></td><td class="num">${rpN(x.people)}</td></tr>`))}</div>
      <div class="card"><h3>${L('مستنية أكتر من 3 أيام', 'Waiting more than 3 days')}</h3>${rpTable([L('الموظف', 'Employee'), L('الطلب', 'Request'), L('مستني مين', 'Waiting on'), L('أيام', 'Days')],
        d.pending_old.map(x => `<tr><td>${rpWho(x.employee)}</td><td>${rpType(x.type)}${x.leave_type ? ` <span class="muted small">${rpLeave(x.leave_type)}</span>` : ''}<div class="muted small num">${fmtDate(x.created_at)}</div></td><td>${x.waiting_on_person ? esc(nm(x.waiting_on_person)) : x.waiting_on ? esc(stepLabel(x.waiting_on)) : '—'}</td><td class="num txt-bad"><b>${rpN(x.days)}</b></td></tr>`), L('مفيش طلبات متأخرة', 'Nothing is overdue'))}</div>
    </div>`;
}

/* ---------- 4. pay (CEO and finance only) ---------- */
function rpPay(d) {
  const S = d.sum, ch = v => v === null || v === undefined ? '<span class="muted">—</span>' : `<span class="${v > 0 ? 'txt-warn' : v < 0 ? 'txt-good' : ''}">${v > 0 ? '+' : ''}${rpN(v)}%</span>`;
  return `<div class="muted small" style="margin-bottom:10px">${L('آخر 12 شهر', 'Last 12 months')}: <span class="num">${esc(d.from)}</span> … <span class="num">${esc(d.to)}</span> · ${L('بالجنيه', 'EGP')}</div>
    <div class="stats">${rpStat(rpM(S.gross), L('الإجمالي في 12 شهر', 'Gross, 12 months'))}${rpStat(rpM(S.net), L('الصافي في 12 شهر', 'Net, 12 months'))}
      ${rpStat(rpM(S.commission + S.kpi_bonus), L('عمولة ومكافآت', 'Commission and KPI bonus'))}${rpStat(rpM(d.advances_total), L('سلف لسه بتتسدد', 'Advances outstanding'))}</div>
    ${rpCard(L('المرتبات شهر بشهر', 'Payroll month by month'), rpTable([L('الشهر', 'Month'), L('الحالة', 'Status'), L('موظفين', 'People'), L('الإجمالي', 'Gross'), L('الاستقطاعات', 'Deductions'), L('الصافي', 'Net'), L('تغير الصافي', 'Net change'), L('تأمينات الشركة', 'Employer insurance'), L('عمولة', 'Commission'), L('مكافأة الأداء', 'KPI bonus')],
      d.months.slice().reverse().map(x => x.status === null ? `<tr><td class="num"><b>${x.month}</b></td><td colspan="9" class="muted small">${L('مفيش مرتبات للشهر ده', 'No payroll for this month')}</td></tr>`
        : `<tr class="click" data-href="#/payroll/${x.id}"><td class="num"><b>${x.month}</b></td><td>${typeof runChip === 'function' ? runChip(x.status) : esc(x.status)}</td><td class="num">${rpN(x.people)}</td><td class="num">${rpM(x.gross)}</td><td class="num">${rpM(x.deductions)}</td><td class="num"><b>${rpM(x.net)}</b></td><td class="num">${ch(x.net_change_pct)}</td><td class="num">${rpM(x.employer_insurance)}</td><td class="num">${rpM(x.commission)}</td><td class="num">${rpM(x.kpi_bonus)}</td></tr>`))
      + `<p class="muted small rp-note">${L('تغير الصافي مقارنة بالشهر اللي قبله. الأرقام من آخر حساب لكل شهر، حتى لو لسه مسودة.', 'Net change is against the month before. Numbers are from the latest calculation of each month, even while it is still a draft.')}</p>`)}
    ${rpCard(L('سلف لسه بتتسدد', 'Advances still being repaid'), rpTable([L('الموظف', 'Employee'), L('السلفة', 'Advance'), L('الأقساط', 'Instalments'), L('اتسدد', 'Repaid'), L('الباقي', 'Outstanding')],
      d.advances.map(x => `<tr><td>${rpWho(x.employee)}</td><td class="num">${rpM(x.amount)}</td><td class="num">${rpN(x.instalments)}</td><td class="num">${rpN(x.repaid)}</td><td class="num"><b>${rpM(x.outstanding)}</b></td></tr>`), L('مفيش سلف مفتوحة', 'No advances open'))
      + `<p class="muted small rp-note">${L('القسط بيتحسب متسدد لما مرتب شهره يتحول.', 'An instalment counts as repaid once the payroll of its month is paid.')}${d.last_paid ? ' ' + L('آخر شهر اتحول', 'Last month paid') + ': <span class="num">' + esc(d.last_paid) + '</span>' : ''}</p>`)}`;
}

/* ---------- 5. sales and expected revenue ---------- */
function rpSales(d) {
  const O = d.open, C = d.clients_compare;
  const egp = v => v === null || v === undefined ? `<span class="muted">${L('مش معروف', 'unknown')}</span>` : rpM(v);
  const gap = v => v === null || v === undefined ? '<span class="muted">—</span>' : `<b class="${v >= 0 ? 'txt-good' : 'txt-bad'}">${v > 0 ? '+' : ''}${rpN(v)}%</b>`;
  const open = d.stages.filter(s => !['won', 'lost'].includes(s.stage));
  return `${d.scope === 'own' ? `<div class="note" style="margin-bottom:12px">${L('دي أرقامك انت بس.', 'These are your own numbers only.')}</div>` : ''}
    <div class="stats">${rpStat(rpM(O.expected), L('الإيراد المتوقع شهريا من العملاء المفتوحين (جنيه)', 'Expected monthly revenue, open pipeline (EGP)'))}${rpStat(rpN(d.won) + ' · ' + rpN(d.lost), L('اتقفل · خسرنا في الفترة', 'Won · lost in the period'))}
      ${rpStat(rpPct(d.win_rate), L('نسبة القفل في الفترة', 'Win rate in the period'))}${rpStat(rpM(d.won_expected), L('الإيراد المتوقع شهريا من اللي اتقفلوا في الفترة', 'Expected monthly revenue won in the period'))}</div>
    ${O.missing || d.missing_all ? `<div class="note warn rp-note">${L(`${O.missing} من ${O.count} عميل مفتوح ناقصهم عدد الشحنات أو الإيراد على الشحنة، فإيرادهم المتوقع مش معروف ومش داخل في المجموع. (${d.missing_all} في كل العملاء.)`, `${O.missing} of ${O.count} open leads lack the shipments a month or the revenue per shipment, so their expected revenue is unknown and left out of the totals. (${d.missing_all} across all leads.)`)}</div>` : ''}
    ${rpCard(L('العملاء المحتملين حسب المرحلة', 'Leads by stage'), rpTable([L('المرحلة', 'Stage'), L('العدد', 'Leads'), L('شحنات في الشهر', 'Shipments a month'), L('الإيراد المتوقع شهريا', 'Expected monthly revenue'), L('ناقصهم رقم', 'Missing a number')],
      d.stages.map(s => `<tr><td>${typeof leadChip === 'function' ? leadChip(s.stage) : rpStage(s.stage)}</td><td class="num">${rpN(s.count)}</td><td class="num">${rpN(s.volume)}</td><td class="num"><b>${rpM(s.expected)}</b></td><td class="num ${s.missing ? 'txt-warn' : ''}">${rpN(s.missing)}</td></tr>`)
        .concat([`<tr class="tot"><td>${L('المفتوحين', 'Open pipeline')}</td><td class="num">${rpN(O.count)}</td><td class="num">${rpN(open.reduce((a, s) => a + s.volume, 0))}</td><td class="num">${rpM(O.expected)}</td><td class="num">${rpN(O.missing)}</td></tr>`])))}
    ${rpCard(d.scope === 'own' ? L('أرقامي', 'My numbers') : L('حسب المسؤول', 'By owner'), rpTable([L('المسؤول', 'Owner'), L('مفتوح', 'Open'), L('الإيراد المتوقع شهريا', 'Expected monthly revenue'), L('ناقصهم رقم', 'Missing a number'), L('اتقفل', 'Won'), L('خسرنا', 'Lost'), L('نسبة القفل', 'Win rate'), L('متوقع من اللي اتقفل', 'Expected from won')],
      d.people.map(p => `<tr><td>${rpWho(p.owner)}</td><td class="num">${rpN(p.open)}</td><td class="num"><b>${rpM(p.open_expected)}</b></td><td class="num ${p.open_missing ? 'txt-warn' : ''}">${rpN(p.open_missing)}</td><td class="num">${rpN(p.won)}</td><td class="num">${rpN(p.lost)}</td><td class="num">${rpPct(p.win_rate)}</td><td class="num">${rpM(p.won_expected)}</td></tr>`), L('مفيش عملاء محتملين', 'No leads')))}
    ${rpCard(L('العملاء المتعاقدين: المتوقع والفعلي', 'Won clients: expected against actual'), rpTable([L('العميل', 'Client'), L('المسؤول', 'Owner'), L('شحنات متوقعة شهريا', 'Expected shipments a month'), L('الإيراد على الشحنة', 'Revenue per shipment'), L('الإيراد المتوقع شهريا', 'Expected monthly revenue'), L('شهور فيها أرقام', 'Months with numbers'), L('متوسط الشحنات شهريا', 'Average shipments a month'), L('متوسط الإيراد شهريا', 'Average revenue a month'), L('الإيراد الفعلي على الشحنة', 'Actual revenue per shipment'), L('الفرق', 'Gap')],
      d.clients.map(c => `<tr><td class="wrap"><b><bdi>${esc(c.company)}</bdi></b>${c.lead_number ? `<div class="muted small num">${esc(c.lead_number)}</div>` : `<div class="muted small">${L('من غير عميل محتمل', 'No lead behind it')}</div>`}</td><td>${rpWho(c.owner)}</td>
        <td class="num">${c.expected_shipments === null ? `<span class="muted">${L('مش معروف', 'unknown')}</span>` : rpN(c.expected_shipments)}</td><td class="num">${egp(c.revenue_per_shipment)}</td><td class="num"><b>${egp(c.expected_revenue)}</b></td>
        <td class="num">${rpN(c.months_with_numbers)}</td><td class="num">${c.months_with_numbers ? rpN(c.avg_shipments) : `<span class="muted">${L('لسه مفيش أرقام', 'no numbers yet')}</span>`}</td><td class="num">${c.months_with_numbers ? rpM(c.avg_revenue) : '—'}</td><td class="num">${c.actual_per_shipment === null ? '—' : rpM(c.actual_per_shipment)}</td><td class="num">${gap(c.gap_pct)}</td></tr>`), L('مفيش عملاء متعاقدين', 'No won clients'))
      + `<p class="muted small rp-note">${L('الفعلي من رفع أرقام التجار الشهري في الفترة.', 'Actual numbers come from the monthly merchant upload for the period.')}
        ${C.count ? L(`عملاء فيهم المتوقع والفعلي: ${C.count}، متوقع ${money(C.expected)} وفعلي ${money(C.actual)} في الشهر.`, `Clients with both expected and actual: ${C.count}, expected ${money(C.expected)} against actual ${money(C.actual)} a month.`) : ''}
        ${d.clients_unknown ? L(`${d.clients_unknown} عميل ناقصهم المتوقع أو أرقام الفترة ومش داخلين في المقارنة.`, `${d.clients_unknown} clients lack the expected value or numbers for the period and are left out of the comparison.`) : ''}</p>`)}`;
}

/* ---------- 6. discipline ---------- */
function rpDiscipline(d) {
  const st = d.statuses;
  return `<div class="stats">${rpStat(rpN(d.total), L('قضايا اتفتحت في الفترة', 'Cases opened in the period'))}${rpStat(rpN(d.warnings_total), L('إنذارات في الفترة', 'Warnings issued in the period'))}
      ${rpStat(rpN(d.open_now), L('قضايا مفتوحة دلوقتي', 'Cases open now'))}${rpStat(rpN(d.late.length), L('عدى ميعاد الرد', 'Past the response date'), d.late.length ? 'txt-bad' : '')}</div>
    ${rpCard(L('القضايا حسب النوع والحالة', 'Cases by kind and status'), rpTable([L('النوع', 'Kind'), L('الإجمالي', 'Total'), ...st.map(rpSt)],
      d.kinds.map(x => `<tr><td>${rpKind(x.kind)}</td><td class="num"><b>${rpN(x.total)}</b></td>${st.map(s => `<td class="num">${rpN(x.by_status[s] || 0)}</td>`).join('')}</tr>`)))}
    <div class="rp-grid">
      <div class="card"><h3>${L('الإنذارات حسب الخطوة', 'Warnings by step')}</h3>${rpTable([L('الخطوة', 'Step'), L('الإجمالي', 'Total'), L('سارية', 'Active'), L('انتهت', 'Expired'), L('اتلغت', 'Cancelled'), L('اتوقع بالاستلام', 'Signed for')],
        d.warnings.map(x => `<tr><td>${rpStep(x.step)}</td><td class="num"><b>${rpN(x.total)}</b></td><td class="num">${rpN(x.active)}</td><td class="num">${rpN(x.expired)}</td><td class="num">${rpN(x.cancelled)}</td><td class="num">${rpN(x.acked)}</td></tr>`))}</div>
      <div class="card"><h3>${L('عدى ميعاد الرد ولسه مفتوحة', 'Open past the response date')}</h3>${rpTable([L('القضية', 'Case'), L('الموظف', 'Employee'), L('ميعاد الرد', 'Response due'), L('متأخرة', 'Days over')],
        d.late.map(x => `<tr class="click" data-href="#/cases/${x.id}"><td><b class="num">${esc(x.number)}</b><div class="small muted">${rpKind(x.kind)}</div></td><td>${rpWho(x.employee)}</td><td class="num">${fmtDate(x.response_due)}</td><td class="num txt-bad"><b>${rpN(x.days_over)}</b></td></tr>`), L('مفيش قضايا متأخرة', 'Nothing is overdue'))}</div>
    </div>`;
}

/* ---------- 7. hiring ---------- */
const RP_CST = { applied: ['قدّم', 'Applied'], screening: ['فرز', 'Screening'], interview: ['مقابلة', 'Interview'], offer: ['عرض', 'Offer'], hired: ['اتعين', 'Hired'], rejected: ['اترفض', 'Rejected'] };
function rpHiring(d) {
  const T = d.time_to_hire, I = d.time_to_interview, O = d.offers;
  const days = v => v === null || v === undefined ? '—' : L(`${rpN(v)} يوم`, `${rpN(v)} days`);
  const src = s => { const m = { 'careers page': ['صفحة الوظايف', 'Careers page'], 'referral': ['ترشيح', 'Referral'], 'not given': ['مش مكتوب', 'Not given'] }; const [a, b] = s.split(' ('); const x = m[a]; return esc((x ? L(x[0], x[1]) : a) + (b ? ' (' + b : '')); };
  const why = r => r === 'Declined the offer' ? L('رفض العرض', 'Declined the offer') : r === 'not given' ? L('مش مكتوب', 'Not given') : esc(r);
  return `${d.scope === 'own' ? `<div class="note" style="margin-bottom:12px">${L('انت شايف الوظايف اللي انت مدير التعيين فيها بس.', 'You see the openings you are the hiring manager for only.')}</div>` : ''}
    <div class="stats">${rpStat(rpN(d.open_openings), L('وظايف مفتوحة دلوقتي', 'Open openings now'))}${rpStat(rpN(d.applied), L('قدموا في الفترة', 'Applied in the period'))}
      ${rpStat(days(T.median), L('متوسط وقت التعيين (الوسيط)', 'Time to hire (median)'))}${rpStat(rpPct(O.acceptance_rate), L('نسبة قبول العروض', 'Offer acceptance rate'))}</div>
    ${rpCard(L('الوظايف المفتوحة حسب القسم', 'Open openings by department'), rpTable([L('القسم', 'Department'), L('وظايف', 'Openings'), L('مطلوب', 'People needed'), L('اتعين لحد دلوقتي', 'Hired so far'), L('على صفحة الوظايف', 'On the careers page')],
      d.departments.map(x => `<tr><td>${rpDept(x)}</td><td class="num"><b>${rpN(x.openings)}</b></td><td class="num">${rpN(x.hires_needed)}</td><td class="num">${rpN(x.hired)}</td><td class="num">${rpN(x.public)}</td></tr>`), L('مفيش وظايف مفتوحة', 'No open openings')))}
    <div class="rp-grid">
      <div class="card"><h3>${L('اللي قدموا في الفترة حسب مرحلتهم دلوقتي', 'Applied in the period, by stage now')}</h3>${rpTable([L('المرحلة', 'Stage'), L('مرشحين', 'Candidates')], d.applied ? d.stages.map(x => `<tr><td>${esc(L(...(RP_CST[x.stage] || [x.stage, x.stage])))}</td><td class="num"><b>${rpN(x.count)}</b></td></tr>`) : [])}</div>
      <div class="card"><h3>${L('الوقت', 'Time')}</h3>${rpTable([L('من', 'From'), L('العدد', 'Count'), L('الوسيط', 'Median'), L('المتوسط', 'Average')],
        [`<tr><td>${L('التقديم للتعيين', 'Applied to hired')}</td><td class="num">${rpN(T.count)}</td><td class="num"><b>${days(T.median)}</b></td><td class="num">${days(T.average)}</td></tr>`,
         `<tr><td>${L('التقديم لأول مقابلة', 'Applied to first interview')}</td><td class="num">${rpN(I.count)}</td><td class="num"><b>${days(I.median)}</b></td><td class="num">${days(I.average)}</td></tr>`])}</div>
    </div>
    <div class="rp-grid">
      <div class="card"><h3>${L('المرشحين جم منين', 'Where candidates and hires came from')}</h3>${rpTable([L('المصدر', 'Source'), L('مرشحين', 'Candidates'), L('اتعينوا', 'Hires')], d.sources.map(x => `<tr><td>${src(x.source)}</td><td class="num">${rpN(x.candidates)}</td><td class="num"><b>${rpN(x.hires)}</b></td></tr>`))}</div>
      <div class="card"><h3>${L('العروض في الفترة', 'Offers in the period')}</h3>${rpTable([L('اتعمل', 'Made'), L('اتقبل', 'Accepted'), L('اترفض', 'Declined'), L('مستني', 'Waiting'), L('نسبة القبول', 'Acceptance rate')],
        [`<tr><td class="num">${rpN(O.made)}</td><td class="num txt-good">${rpN(O.accepted)}</td><td class="num">${rpN(O.declined)}</td><td class="num">${rpN(O.waiting)}</td><td class="num"><b>${rpPct(O.acceptance_rate)}</b></td></tr>`])}
        <p class="muted small rp-note">${L(`خطابات اتبعتت أونلاين: ${O.online_sent} · انتهت من غير رد: ${O.online_expired} · اتسحبت: ${O.online_withdrawn}. النسبة = اللي اتقبل ÷ (اللي اتقبل + اللي اترفض).`, `Letters sent online: ${O.online_sent} · expired with no answer: ${O.online_expired} · withdrawn: ${O.online_withdrawn}. Rate = accepted ÷ (accepted + declined).`)}</p></div>
    </div>
    <div class="rp-grid">
      <div class="card"><h3>${L('اتعينوا في الفترة', 'Hired in the period')}</h3>${rpTable([L('الاسم', 'Name'), L('قدّم', 'Applied'), L('اتعين', 'Hired'), L('أيام', 'Days')], d.hires.map(x => `<tr><td><b>${esc(L(x.name_ar || x.name, x.name))}</b><div class="muted small">${src(x.source)}</div></td><td class="num">${fmtDate(x.applied)}</td><td class="num">${fmtDate(x.hired)}</td><td class="num"><b>${rpN(x.days)}</b></td></tr>`))}</div>
      <div class="card"><h3>${L('أسباب الرفض', 'Rejection reasons')}</h3>${rpTable([L('السبب', 'Reason'), L('مرشحين', 'Candidates')], d.reasons.map(x => `<tr><td class="wrap">${why(x.reason)}</td><td class="num"><b>${rpN(x.count)}</b></td></tr>`))}</div>
    </div>`;
}
