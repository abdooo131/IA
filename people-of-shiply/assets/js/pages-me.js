/* People of Shiply · self service pages */
'use strict';

const REQ_META = { leave: ['calendar', 'إجازة سنوية أو مرضي أو غيرها', 'Annual, sick or other leave'], overtime: ['clock', 'ساعات زيادة بعد الشيفت', 'Extra hours after your shift'], advance: ['wallet', 'سلفة بتتخصم على أقساط', 'Paid back in instalments'], letter: ['file', 'شهادة مرتب أو خبرة أو غيرها', 'Salary, experience and more'], correction: ['edit', 'نسيت تسجل حضور أو انصراف', 'Forgot to check in or out'], wfh: ['home', 'يوم شغل من البيت', 'A day working from home'], early_leave: ['logout', 'محتاج تمشي بدري', 'Need to leave early'], expense: ['money', 'مصاريف دفعتها للشغل', 'Money you spent for work'] };
const reqTiles = keys => `<div class="rtiles">${keys.map(k => { const m = REQ_META[k] || ['edit', '', '']; return `<button class="rtile" data-new="${k}"><span class="si">${icon(m[0])}</span><b>${t('rt_' + k)}</b><span>${L(m[1], m[2])}</span></button>`; }).join('')}</div>`;
/* ---------- home ---------- */
App.pages.home = async (el) => {
  setTitle(t('m_home'));
  const j = await get('home'); const me = App.me; const td = j.today; const rec = td.record;
  const hour = new Date().getHours();
  const hello = hour < 12 ? L('صباح الخير', 'Good morning') : L('مساء الخير', 'Good evening');
  let attLine, attBtn;
  if (td.leave) { attLine = L('انت في إجازة النهارده', 'You are on leave today'); attBtn = ''; }
  else if (!td.workday) { attLine = L('النهارده إجازة رسمية أو عطلة أسبوعية', 'Today is a day off'); attBtn = ''; }
  else if (!rec || !rec.check_in) { attLine = L(`الشيفت ${td.shift[0]} إلى ${td.shift[1]}. لسه مسجلتش حضور.`, `Shift ${td.shift[0]} to ${td.shift[1]}. Not checked in yet.`); attBtn = `<a class="btn pri" href="#/attendance">${L('سجل حضورك', 'Check in')}</a>`; }
  else if (!rec.check_out) { attLine = L(`حضرت ${fmtTime(rec.check_in)}`, `Checked in at ${fmtTime(rec.check_in)}`) + (rec.late_minutes ? ` · <span class="chip warn">${L('متأخر', 'late')} ${rec.late_minutes} ${t('minutes')}</span>` : ''); attBtn = `<a class="btn yel" href="#/attendance">${L('سجل انصرافك', 'Check out')}</a>`; }
  else { attLine = L(`حضور ${fmtTime(rec.check_in)} · انصراف ${fmtTime(rec.check_out)}`, `In ${fmtTime(rec.check_in)} · Out ${fmtTime(rec.check_out)}`); attBtn = ''; }
  const lv = j.leave;
  el.innerHTML = `
    <div class="hello"><div><div class="d">${new Date().toLocaleDateString(App.lang === 'en' ? 'en-GB' : 'ar-EG-u-nu-latn', { weekday: 'long', day: 'numeric', month: 'long' })}</div>
      <h1>${hello}${L('، ', ', ')}${esc((nm(me) || '').split(' ')[0])} 👋</h1></div>
      <div class="today"><span class="ico ${rec && rec.check_in ? 'ok' : (!td.workday || td.leave ? 'off' : '')}">${icon('clock')}</span><div class="grow"><div class="t">${L('النهارده', 'Today')}</div><div class="s">${attLine}</div></div>${attBtn}</div></div>
    ${j.probation ? `<div class="note warn" style="margin-bottom:14px">🌱 <b>${L('انت لسه في أول الطريق معانا', 'You are in your first months with us')}</b> · ${L('فترة الاختبار بتخلص', 'probation ends')} ${fmtDate(j.probation.end)} (${j.probation.days_left} ${t('days')})</div>` : ''}
    <div class="grid g4">
      <a class="card stat" href="#/requests"><span class="si g">${icon('calendar')}</span><span class="v num">${lv.remaining}</span><span class="l">${L('أيام إجازة متاحة', 'Leave days available')} · ${L('عارضة', 'casual')} ${lv.casual_used}/${lv.casual_limit}</span></a>
      ${j.inbox.length || me.is_manager || ['hr', 'ceo', 'finance'].includes(me.role) ? `<a class="card stat" href="#/approvals"><span class="si w">${icon('check')}</span><span class="v num">${j.inbox.length}</span><span class="l">${L('مستنيين موافقتك', 'Waiting for your approval')}</span></a>` : `<a class="card stat" href="#/mymonth"><span class="si p">${icon('star')}</span><span class="v">${L('شوف', 'See')} →</span><span class="l">${L('مرتبك وأداءك الشهر ده', 'Your pay and progress this month')}</span></a>`}
      <a class="card stat" href="#/documents"><span class="si">${icon('file')}</span><span class="v num">${j.my_documents.length}</span><span class="l">${L('مستندات محتاجة توقيعك', 'Documents to sign')}</span></a>
      <a class="card stat" href="#/hub/policies"><span class="si p">${icon('book')}</span><span class="v num">${j.policies.length}</span><span class="l">${L('سياسات تقراها وتوافق عليها', 'Policies to read and agree')}</span></a>
    </div>
    ${j.hr ? `<div class="sec"><h2>${L('نظرة الموارد البشرية', 'HR overview')}</h2></div><div class="grid g4">
      <a class="card stat" href="#/people"><span class="l">${L('عدد الموظفين', 'Headcount')}</span><span class="v num">${j.hr.headcount}</span><span class="l">${L('حاضر النهارده', 'present today')} ${j.hr.present_today}</span></a>
      <a class="card stat" href="#/documents/status=waiting"><span class="l">${L('في انتظار نسخة موقعة', 'Waiting for signed copy')}</span><span class="v num">${j.hr.waiting_signature}</span><span class="l">${L('محتاج مراجعة', 'to verify')} ${j.hr.to_verify}</span></a>
      <div class="card stat"><span class="l">${L('عقود لسه متمضتش', 'Contracts not signed')}</span><span class="v num">${j.hr.unsigned_contracts}</span><span class="l">${L('في فترة اختبار', 'on probation')} ${j.hr.on_probation}</span></div>
      <div class="card"><h3>${L('فترات اختبار قربت تخلص', 'Probation ending soon')}</h3>${j.hr.probation_ending.length ? j.hr.probation_ending.map(p => `<a class="li" href="#/people/${p.id}"><div class="grow"><div class="t">${esc(nm(p))}</div><div class="s">${fmtDate(p.probation_end)}</div></div></a>`).join('') : `<div class="muted small">${L('مفيش', 'None')}</div>`}</div>
    </div>` : ''}
    ${j.team ? `<div class="sec"><h2>${t('m_team')}</h2><div class="sp"></div><a class="btn ghost sm" href="#/team">${L('التفاصيل', 'Details')}</a></div><div class="grid g3">
      <div class="card stat"><span class="l">${L('حجم الفريق', 'Team size')}</span><span class="v num">${j.team.size}</span></div>
      <div class="card stat"><span class="l">${L('حاضر النهارده', 'Present today')}</span><span class="v num">${j.team.present}</span></div>
      <div class="card stat"><span class="l">${L('متأخر', 'Late')}</span><span class="v num">${j.team.late}</span></div></div>` : ''}
    <div class="grid g2" style="margin-top:16px">
      <div class="card"><h3>${L('مطلوب منك', 'For you to do')}</h3>
        ${j.inbox.map(r => `<a class="li" href="#/approvals"><span class="chip warn">${t('rt_' + r.type)}</span><div class="grow"><div class="t">${esc(nm(r))}</div><div class="s">${reqSummary(r)}</div></div></a>`).join('')}
        ${j.my_documents.map(d => `<a class="li" href="#/documents/${d.id}">${chip(d.status)}<div class="grow"><div class="t">${esc(d.title)}</div><div class="s num">${esc(d.number)}</div></div></a>`).join('')}
        ${j.policies.map(p => `<a class="li" href="#/hub/policy/${p.id}"><span class="chip yel">${L('سياسة', 'Policy')}</span><div class="grow"><div class="t">${esc(L(p.title_ar, p.title))}</div><div class="s">${L('اقرأ ووافق', 'Read and agree')}</div></div></a>`).join('')}
        ${!j.inbox.length && !j.my_documents.length && !j.policies.length ? `<div class="muted">${L('كله تمام، مفيش حاجة مستنياك', 'All clear, nothing waiting for you')}</div>` : ''}
      </div>
      <div class="card"><h3>${L('الإعلانات', 'Announcements')}</h3>${j.announcements.length ? j.announcements.map(a => `<div class="li"><div class="grow"><div class="t">${a.pinned ? '📌 ' : ''}${esc(a.title)}</div><div class="s">${esc(a.body)}</div><div class="s">${fmtDate(a.created_at)}</div></div></div>`).join('') : `<div class="muted">${L('مفيش إعلانات', 'No announcements')}</div>`}</div>
    </div>
    <div class="sec"><h2>${L('طلبات سريعة', 'Quick requests')}</h2></div>
    ${reqTiles(['leave', 'overtime', 'advance', 'letter', 'correction', 'wfh', 'early_leave', 'expense'])}`;
  $$('[data-new]', el).forEach(b => b.onclick = () => newRequest(b.dataset.new, () => App.go()));
};

/* ---------- attendance (check in with location and selfie) ---------- */
App.pages.attendance = async (el) => {
  setTitle(t('m_att'));
  const month = (location.hash.split('month=')[1] || '').slice(0, 7) || todayISO().slice(0, 7);
  const [td, m] = await Promise.all([get('attToday'), get('attMonth', { month })]);
  const rec = td.record; const done = rec && rec.check_out; const isIn = rec && rec.check_in;
  el.innerHTML = `<div class="grid g2">
    <div class="card"><div class="punch">
      <div class="clock num" id="clk"></div>
      <div class="muted">${L('الشيفت', 'Shift')} <span class="num">${td.shift[0]} – ${td.shift[1]}</span>${td.field_work ? ` · <span class="chip info">${L('عمل ميداني', 'Field work')}</span>` : ''}</div>
      ${td.leave ? `<div class="chip info">${L('انت في إجازة النهارده', 'You are on leave today')}</div>` : ''}
      ${isIn ? `<div>${L('حضور', 'In')} <b class="num">${fmtTime(rec.check_in)}</b>${rec.site ? ' · ' + esc(rec.site) : ''}${rec.late_minutes ? ` · <span class="chip warn">${L('متأخر', 'late')} ${rec.late_minutes} ${t('minutes')}</span>` : ''}${done ? ` · ${L('انصراف', 'Out')} <b class="num">${fmtTime(rec.check_out)}</b>` : ''}</div>` : ''}
      <div class="geo"><span class="ring wait" id="ring"></span><span id="geoTxt">${L('بنحدد موقعك…', 'Finding your location…')}</span></div>
      <div class="cam hidden" id="cam"><video id="vid" playsinline autoplay muted></video></div>
      <input type="file" accept="image/*" capture="user" id="camFile" class="hidden">
      ${done ? `<div class="chip good">${L('يومك اتسجل كامل', 'Your day is recorded')}</div>` : `<button class="btn ${isIn ? 'pri' : 'yel'} lg" id="punchBtn" disabled>${isIn ? L('سجل انصراف', 'Check out') : L('سجل حضور', 'Check in')}</button>`}
      <p class="muted small" style="max-width:360px">${L('الموقع والصورة بيتسجلوا لحظة الحضور بس، ومحدش بيشوفهم غير مديرك المباشر والموارد البشرية.', 'Location and selfie are taken only at check in and seen only by your manager and HR.')}</p>
    </div></div>
    <div class="card"><h3>${L('ملخص الشهر', 'This month')}<span class="sp"></span><input type="month" class="i" id="mon" value="${month}" style="width:auto;padding:4px 8px"></h3>
      <div class="grid g3">
        <div class="stat"><span class="v num">${m.summary.present}</span><span class="l">${t('present')}</span></div>
        <div class="stat"><span class="v num">${m.summary.late}</span><span class="l">${t('late')} (${L('مسموح', 'allowed')} ${m.summary.late_allowed})</span></div>
        <div class="stat"><span class="v num">${m.summary.absent}</span><span class="l">${t('absent')}</span></div>
        <div class="stat"><span class="v num">${m.summary.leave}</span><span class="l">${t('leave')}</span></div>
        <div class="stat"><span class="v num">${m.summary.late_minutes}</span><span class="l">${L('دقايق تأخير', 'late minutes')}</span></div>
        <div class="stat"><span class="v num">${m.summary.rate}%</span><span class="l">${L('نسبة الالتزام', 'attendance rate')}</span></div>
      </div>
      <div class="row" style="margin-top:14px"><button class="btn ghost sm" data-new="correction">${t('rt_correction')}</button><button class="btn ghost sm" data-new="wfh">${t('rt_wfh')}</button><button class="btn ghost sm" data-new="early_leave">${t('rt_early_leave')}</button><button class="btn ghost sm" data-new="overtime">${t('rt_overtime')}</button></div>
    </div></div>
    <div class="sec"><h2>${L('أيام الشهر', 'Days')}</h2></div>
    <div class="card">${calendar(m.days)}</div>`;
  $$('[data-new]', el).forEach(b => b.onclick = () => newRequest(b.dataset.new, () => App.go()));
  $('#mon').onchange = e => { location.hash = '#/attendance/month=' + e.target.value; };
  const clk = $('#clk'); const tick = () => { if (clk.isConnected) { clk.textContent = new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' }); setTimeout(tick, 1000); } }; tick();
  if (done || !$('#punchBtn')) { $('#ring').className = 'ring ok'; $('#geoTxt').textContent = ''; return; }
  // location
  let pos = null, stream = null, selfie = null;
  const near = (p) => { let best = null; for (const s of td.sites) { const d = dist(p.latitude, p.longitude, s.lat, s.lng); if (!best || d < best.d) best = { s, d }; } return best; };
  const setGeo = (p) => {
    pos = p; const n = near(p.coords); const inside = n && n.d <= n.s.radius; const ok = td.field_work || inside || isIn; // check out is allowed anywhere
    $('#ring').className = 'ring ' + (ok ? 'ok' : 'no');
    $('#geoTxt').innerHTML = n ? (ok && n.d <= n.s.radius ? L(`انت في ${esc(n.s.name)} (${Math.round(n.d)} م)`, `You are at ${esc(n.s.name)} (${Math.round(n.d)} m)`) : td.field_work ? L('عمل ميداني: الحضور مسموح من أي مكان', 'Field work: check in allowed anywhere') : isIn ? L(`انت بعيد عن ${esc(n.s.name)} بـ ${Math.round(n.d)} متر. تقدر تسجل انصراف، وده هيتعلم للموارد البشرية.`, `You are ${Math.round(n.d)} m from ${esc(n.s.name)}. You can check out; HR will see it was away from the site.`) : L(`انت بعيد عن ${esc(n.s.name)} بـ ${Math.round(n.d)} متر. لازم تبقى في حدود ${n.s.radius} متر.`, `You are ${Math.round(n.d)} m from ${esc(n.s.name)}. You must be within ${n.s.radius} m.`)) : L('مفيش مواقع متسجلة', 'No sites set up');
    $('#punchBtn').disabled = !ok;
  };
  if (!navigator.geolocation) { $('#geoTxt').textContent = L('الجهاز ده مش بيدعم تحديد الموقع', 'This device has no location'); }
  else navigator.geolocation.watchPosition(setGeo, err => { $('#ring').className = 'ring no'; $('#geoTxt').textContent = L('اسمح للتطبيق باستخدام الموقع من إعدادات المتصفح', 'Allow location for this site in your browser settings'); }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 10000 });
  const snap = () => { const v = $('#vid'); const c = document.createElement('canvas'); const w = 480, h = Math.round(480 * (v.videoHeight / v.videoWidth || 4 / 3)); c.width = w; c.height = h; const x = c.getContext('2d'); x.translate(w, 0); x.scale(-1, 1); x.drawImage(v, 0, 0, w, h); return c.toDataURL('image/jpeg', .72); };
  const stop = () => stream && stream.getTracks().forEach(tk => tk.stop());
  const send = async (img) => {
    const b = $('#punchBtn'); busy(b, true);
    try {
      const r = await api('punch', { lat: pos.coords.latitude, lng: pos.coords.longitude, accuracy: Math.round(pos.coords.accuracy || 0), selfie: img || '' });
      toast(r.action === 'in' ? (r.late_minutes ? L(`اتسجل حضورك، متأخر ${r.late_minutes} دقيقة`, `Checked in, ${r.late_minutes} min late`) : L('اتسجل حضورك، يوم سعيد', 'Checked in. Have a good day')) : (r.away ? L('اتسجل انصرافك من برا الموقع، والموارد البشرية هتشوف ده', 'Checked out away from the site; HR can see this') : L('اتسجل انصرافك', 'Checked out')));
      stop(); App.go(); App.refreshBadges();
    } catch (e) { fail(e); busy(b, false); }
  };
  $('#punchBtn').onclick = async () => {
    if (!pos) return;
    if (isIn || !td.selfie_required) return send('');
    if (selfie) return send(selfie);
    if (stream) { selfie = snap(); return send(selfie); }
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 720 } }, audio: false });
      $('#vid').srcObject = stream; $('#cam').classList.remove('hidden'); $('#punchBtn').textContent = L('صور وسجل الحضور', 'Take selfie and check in');
    } catch {
      $('#camFile').click();
    }
  };
  $('#camFile').onchange = (e) => { const f = e.target.files[0]; if (!f) return; const img = new Image(); img.onload = () => { const c = document.createElement('canvas'); const w = 480; c.width = w; c.height = Math.round(w * img.height / img.width); c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); selfie = c.toDataURL('image/jpeg', .72); send(selfie); }; img.src = URL.createObjectURL(f); };
};
function dist(a, b, c, d) { const R = 6371000, r = x => x * Math.PI / 180; const x = Math.sin(r(c - a) / 2) ** 2 + Math.cos(r(a)) * Math.cos(r(c)) * Math.sin(r(d - b) / 2) ** 2; return 2 * R * Math.asin(Math.min(1, Math.sqrt(x))); }
function calendar(days) {
  if (!days.length) return `<div class="empty">${L('مفيش أيام', 'No days')}</div>`;
  const heads = App.lang === 'en' ? ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] : ['أحد', 'اثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت'];
  const first = new Date(days[0].day + 'T00:00:00').getDay();
  return `<div class="cal">${heads.map(h => `<div class="h">${h}</div>`).join('')}${'<div></div>'.repeat(first)}${days.map(d => `<div class="d ${d.state}" title="${esc(d.flags || '')}"><b class="num">${+d.day.slice(8)}</b>${d.state === 'leave' ? t('lt_' + d.leave_type) : d.check_in ? `<span class="num">${fmtTime(d.check_in)}${d.check_out ? '–' + fmtTime(d.check_out) : ''}</span>` : d.state === 'absent' ? t('absent') : ''}${d.late_minutes ? `<div class="num">+${d.late_minutes}</div>` : ''}</div>`).join('')}</div>`;
}

/* ---------- requests ---------- */
const REQ_FORMS = {
  leave: (b) => `<label class="f">${L('نوع الإجازة', 'Leave type')}<select class="i" name="leave_type">${['annual', 'casual', 'sick', 'unpaid', 'emergency', 'marriage', 'bereavement', 'hajj', 'exams', 'childbirth'].map(k => `<option value="${k}">${t('lt_' + k)}</option>`).join('')}</select></label>
    <div class="form two"><label class="f">${L('من', 'From')}<input class="i" type="date" name="from" value="${todayISO()}"></label><label class="f">${L('إلى', 'To')}<input class="i" type="date" name="to" value="${todayISO()}"></label></div>
    <div class="muted small" data-lvrule></div><div class="note" data-lvcount></div>
    ${b ? `<div class="muted small">${L('رصيدك', 'Your balance')}: <b class="num">${b.remaining}</b> ${t('days')} · ${L('عارضة متاحة', 'casual available')} <b class="num">${casualLeft(b)}</b></div>` : ''}`,
  overtime: () => `<div class="form two"><label class="f">${L('اليوم', 'Day')}<input class="i" type="date" name="day" value="${todayISO()}"></label><label class="f">${L('عدد الساعات', 'Hours')}<input class="i" type="number" step="0.5" min="0.5" max="4" name="hours" value="1"></label></div><label class="check"><input type="checkbox" name="night"> ${L('ساعات ليلية', 'Night hours')}</label>`,
  advance: () => `<div class="form two"><label class="f">${L('المبلغ', 'Amount')} (${t('egp')})<input class="i" type="number" min="1" name="amount"${advCap() ? ` max="${advCap()}"` : ''}></label><label class="f">${L('عدد الأقساط', 'Instalments')}<select class="i" name="instalments">${[1, 2, 3, 4, 5, 6].map(n => `<option>${n}</option>`).join('')}</select></label></div><div class="note" data-advinfo></div>`,
  letter: () => `<label class="f">${L('نوع الخطاب', 'Letter type')}<select class="i" name="letter_type">${['salary_certificate', 'experience', 'to_whom', 'embassy', 'insurance_statement'].map(k => `<option value="${k}">${t('lr_' + k)}</option>`).join('')}</select></label><label class="f">${L('موجه إلى', 'Addressed to')}<input class="i" name="addressed_to" placeholder="${L('مثلا: البنك الأهلي المصري', 'e.g. National Bank of Egypt')}"></label>`,
  correction: () => `<label class="f">${L('اليوم', 'Day')}<input class="i" type="date" name="day" value="${todayISO()}" max="${todayISO()}"></label><div class="form two"><label class="f">${L('وقت الحضور', 'Check in time')}<input class="i" type="time" name="check_in"></label><label class="f">${L('وقت الانصراف', 'Check out time')}<input class="i" type="time" name="check_out"></label></div>`,
  wfh: () => `<label class="f">${L('اليوم', 'Day')}<input class="i" type="date" name="day" value="${todayISO()}"></label>`,
  early_leave: () => `<div class="form two"><label class="f">${L('اليوم', 'Day')}<input class="i" type="date" name="day" value="${todayISO()}"></label><label class="f">${L('وقت الانصراف', 'Leave at')}<input class="i" type="time" name="time" value="15:00"></label></div>`,
  expense: () => `<div class="form two"><label class="f">${L('اليوم', 'Day')}<input class="i" type="date" name="day" value="${todayISO()}"></label><label class="f">${L('المبلغ', 'Amount')} (${t('egp')})<input class="i" type="number" min="1" name="amount"></label></div><label class="f">${L('النوع', 'Category')}<select class="i" name="category">${[['transport', 'مواصلات', 'Transport'], ['fuel', 'بنزين', 'Fuel'], ['client_meeting', 'مقابلة عميل', 'Client meeting'], ['other', 'أخرى', 'Other']].map(([k, a, e]) => `<option value="${k}">${L(a, e)}</option>`).join('')}</select></label>`,
};
function fitPage(wrap) { const pg = wrap && $('.page', wrap); if (!pg) return; const f = () => { if (!pg.isConnected) return removeEventListener('resize', f); pg.style.zoom = Math.min(1, (wrap.clientWidth - 40) / 794); }; f(); addEventListener('resize', f); }
/* Leave and request form helpers (the server checks every rule again) */
const REASON_REQUIRED = ['overtime', 'advance', 'correction', 'expense', 'early_leave'];
const reasonRequired = (type, lt) => REASON_REQUIRED.includes(type) || (type === 'leave' && lt !== 'annual');
const isoAdd = (iso, n) => { const d = new Date(iso + 'T00:00:00'); d.setDate(d.getDate() + n); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
const myWeekend = () => ((App.schedules || {})[App.me.schedule] || {}).weekend || [5, 6];
const isWorkISO = (iso, hol) => !myWeekend().includes(new Date(iso + 'T00:00:00').getDay()) && !hol.has(iso);
function workDaysISO(from, to, hol) { if (!from || !to || to < from) return 0; let n = 0; for (let d = from, g = 0; d <= to && g < 400; d = isoAdd(d, 1), g++) if (isWorkISO(d, hol)) n++; return n; }
function firstAllowedDay(b, hol) { let d = isoAdd(todayISO(), (b && b.notice_days) || 0); for (let g = 0; g < 14 && !isWorkISO(d, hol); g++) d = isoAdd(d, 1); return d; }
const PROBATION_TYPES = ['sick', 'emergency', 'unpaid', 'marriage', 'bereavement', 'exams', 'childbirth', 'hajj'];
const casualLeft = b => b ? (b.in_probation ? 0 : Math.max(0, Math.min(b.casual_limit - b.casual_used, b.remaining))) : 0;
function probationNote(b) {
  if (!b || !b.in_probation) return '';
  return `<div class="note warn" data-probation><b>${L('انت لسه في فترة الاختبار', 'You are still on probation')}${b.probation_end ? ' ' + L('لحد', 'until') + ' ' + fmtDate(b.probation_end) : ''}.</b> ${L('تقدر تطلب', 'You can ask for')}: ${PROBATION_TYPES.map(k => t('lt_' + k)).join(L('، ', ', '))}. ${L('الإجازة السنوية والعارضة بيبدأوا بعد فترة الاختبار.', 'Annual and casual leave start after probation.')}</div>`;
}
async function newRequest(type, after) {
  const [bal, rules, hj] = await Promise.all([type === 'leave' ? get('leaveBalance').then(j => j.balance) : null,
    get('approvalRules').then(j => j.rules).catch(() => ({ sick_note_after_days: 1, max_files: 3 })),
    type === 'leave' ? get('holidays').catch(() => ({ holidays: [] })) : { holidays: [] }]);
  const hol = new Set((hj.holidays || []).map(h => h.day));
  const reqMark = `<span class="txt-bad" data-reqmark> * ${L('مطلوب', 'required')}</span>`;
  const { el, close } = modal({ title: L('طلب جديد: ', 'New request: ') + t('rt_' + type), body: `<div class="form">${type === 'leave' ? probationNote(bal) : ''}${REQ_FORMS[type](bal)}
      <label class="f"><span>${L('السبب أو ملاحظات', 'Reason or notes')}${reqMark}</span><textarea class="i" name="reason"></textarea></label>
      <label class="f" data-files><span>${L('مرفقات (PDF أو صورة، لحد 3 ملفات، 10 ميجا للملف)', 'Attachments (PDF or photo, up to 3 files, 10 MB each)')}<span class="txt-bad" data-filemark></span></span><input class="i" type="file" name="files" multiple accept="image/*,application/pdf"></label>
      <div class="muted small" data-filehint></div></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-send>${t('send')}</button>` });
  const f = n => $(`[name=${n}]`, el);
  const needFile = () => type === 'expense' || (type === 'leave' && f('leave_type').value === 'sick' && workDaysISO(f('from').value, f('to').value, hol) > rules.sick_note_after_days);
  const refresh = () => {
    const lt = type === 'leave' ? f('leave_type').value : '';
    $('[data-reqmark]', el).style.display = reasonRequired(type, lt) ? '' : 'none';
    $('[data-filemark]', el).textContent = needFile() ? ' * ' + L('مطلوب', 'required') : '';
    $('[data-filehint]', el).textContent = type === 'expense' ? L('لازم ترفق الفاتورة أو الإيصال.', 'Attach the receipt or invoice.')
      : lt === 'sick' ? L(`الإجازة المرضية أكتر من ${rules.sick_note_after_days} يوم محتاجة تقرير طبي مرفق.`, `Sick leave longer than ${rules.sick_note_after_days} working day${rules.sick_note_after_days == 1 ? '' : 's'} needs a medical note attached.`) : '';
    if (type === 'leave') {
      const n = workDaysISO(f('from').value, f('to').value, hol);
      const left = lt === 'annual' ? bal.remaining - n : lt === 'casual' ? Math.min(casualLeft(bal), bal.remaining) - n : null;
      $('[data-lvcount]', el).innerHTML = `<b class="num">${n}</b> ${L('يوم عمل', n === 1 ? 'working day' : 'working days')}${left !== null ? ` · <b class="num ${left < 0 ? 'txt-bad' : ''}">${left}</b> ${L('هيفضلوا بعد الطلب ده', 'left after this')}` : ''}`;
      const notice = bal.notice_days || 0, first = firstAllowedDay(bal, hol);
      $('[data-lvrule]', el).innerHTML = lt === 'annual' ? L(`الإجازة السنوية بتتطلب قبلها بـ ${notice} أيام على الأقل. أول يوم تقدر تختاره: ${fmtDate(first)}.`, `Annual leave is asked for at least ${notice} days ahead. The first day you can pick is ${fmtDate(first)}.`)
        : lt === 'casual' ? L(`العارضة لحد ${bal.casual_max_at_once} يوم في المرة، وفاضلك ${casualLeft(bal)} السنة دي.`, `Casual leave: up to ${bal.casual_max_at_once} days at a time, ${casualLeft(bal)} left this year.`)
        : lt === 'sick' || lt === 'emergency' || lt === 'bereavement' ? L('ممكن تتطلب بعد ما تحصل (لحد 30 يوم).', 'Can be filed after the fact (up to 30 days back).') : '';
    }
    if (type === 'advance') {
      const amt = +f('amount').value || 0, n = +f('instalments').value || 1;
      $('[data-advinfo]', el).innerHTML = `${advCap() ? L('الحد الأقصى مرتب شهر', 'Up to one month of pay') + `: <b class="num">${money(advCap())}</b> ${t('egp')} · ` : ''}${L('القسط الشهري', 'Monthly instalment')}: <b class="num">${money(Math.ceil(amt / n))}</b> ${t('egp')} × <span class="num">${n}</span>${advCap() && amt > advCap() ? ` <span class="txt-bad">${L('أكتر من الحد', 'over the cap')}</span>` : ''}`;
    }
  };
  if (type === 'leave') {
    const sel = f('leave_type');
    if (bal.in_probation) { [...sel.options].forEach(o => { if (['annual', 'casual'].includes(o.value)) { o.disabled = true; o.textContent += ' ' + L('(بعد الاختبار)', '(after probation)'); } }); sel.value = 'sick'; }
    const setDates = () => { const d = sel.value === 'annual' ? firstAllowedDay(bal, hol) : todayISO(); f('from').value = d; f('to').value = d; f('from').min = sel.value === 'annual' ? d : ''; refresh(); };
    sel.onchange = setDates; setDates();
    f('from').onchange = () => { if (f('to').value < f('from').value) f('to').value = f('from').value; refresh(); }; f('to').onchange = refresh;
  }
  $$('input,select', el).forEach(i => i.addEventListener('input', refresh));
  refresh();
  $('[data-send]', el).onclick = async (e) => {
    const data = formData(el); delete data.files;
    const files = [...f('files').files];
    if (files.length > (rules.max_files || 3)) return toast(errMsg('too_many_files'), true);
    if (needFile() && !files.length) return toast(errMsg(type === 'expense' ? 'receipt_required' : 'sick_note_required'), true);
    if (reasonRequired(type, data.leave_type) && !String(data.reason || '').trim()) return toast(errMsg('missing_reason'), true);
    busy(e.target, true);
    let body = { type, data };
    if (files.length) { body = new FormData(); body.append('type', type); body.append('data', JSON.stringify(data)); files.forEach(x => body.append('files[]', x)); }
    try { await api('requestCreate', body); close(); toast(L('اتبعت الطلب', 'Request sent')); after && after(); } catch (er) { fail(er); busy(e.target, false); }
  };
}
const advCap = () => (+App.me.basic || 0) + (+App.me.allowances || 0);
/** Files on a request: links that open in a new tab (the server checks who may see them). */
const reqFiles = r => (r.files || []).length ? `<div class="row" style="flex-wrap:wrap;gap:6px;margin-top:8px">${r.files.map(x => `<a class="chip info" href="api/?a=requestFile&id=${x.id}" target="_blank" rel="noopener">📎 <bdi>${esc(x.name)}</bdi></a>`).join('')}</div>` : '';
function waitingTxt(r) {
  if (r.status !== 'pending' || !r.waiting_on) return '';
  const who = r.waiting_on.map(w => { const names = (w.people || []).map(nm).join(L('، ', ', ')); const dl = (w.delegates || []).length ? ` (${L('أو', 'or')} ${w.delegates.map(nm).join(L('، ', ', '))})` : ''; return (names || stepLabel(w.step)) + dl + (w.escalated ? ` <span class="chip warn sm">${L('اتصعد', 'escalated')}</span>` : ''); }).join(L(' أو ', ' or '));
  return `<div class="small muted" style="margin-top:6px" data-waiting>${L('مستني', 'Waiting on')} ${who} ${L('من', 'since')} ${fmtDate(r.waiting_since)}</div>`;
}
App.pages.requests = async (el) => {
  setTitle(t('m_req'));
  const j = await get('requests'); const b = j.balance;
  el.innerHTML = `<div class="grid g4"><div class="card stat"><span class="l">${L('رصيد الإجازات', 'Leave balance')}</span><span class="v num">${b.remaining}</span></div><div class="card stat"><span class="l">${L('المستخدم', 'Used')}</span><span class="v num">${b.used}</span></div><div class="card stat"><span class="l">${L('قيد الموافقة', 'Pending')}</span><span class="v num">${b.pending}</span></div><div class="card stat" data-casual><span class="l">${L('عارضة متاحة', 'Casual available')}</span><span class="v num">${casualLeft(b)}</span><span class="muted small">${b.in_probation ? L('بعد فترة الاختبار', 'after probation') : L(`استخدمت ${b.casual_used} من ${b.casual_limit}`, `used ${b.casual_used} of ${b.casual_limit}`)}</span></div></div>
    ${b.in_probation ? `<div style="margin-top:14px">${probationNote(b)}</div>` : ''}
    <div class="sec"><h2>${L('طلب جديد', 'New request')}</h2></div>${reqTiles(Object.keys(REQ_FORMS))}
    <div class="sec"><h2>${L('طلباتي', 'My requests')}</h2></div>
    <div class="stack">${j.requests.length ? j.requests.map(r => reqCard(r, true)).join('') : `<div class="card empty">${L('مفيش طلبات لسه', 'No requests yet')}</div>`}</div>`;
  $$('[data-new]', el).forEach(x => x.onclick = () => newRequest(x.dataset.new, () => App.go()));
  $$('[data-cancel]', el).forEach(x => x.onclick = async () => { if (await confirmBox(L('تلغي الطلب ده؟', 'Cancel this request?'))) { await api('requestCancel', { id: x.dataset.cancel }).catch(fail); App.go(); } });
  $$('[data-attach]', el).forEach(x => x.onclick = () => { const inp = document.createElement('input'); inp.type = 'file'; inp.multiple = true; inp.accept = 'image/*,application/pdf';
    inp.onchange = async () => { const fd = new FormData(); fd.append('id', x.dataset.attach); [...inp.files].forEach(f => fd.append('files[]', f)); try { await api('requestAttach', fd); toast(L('اترفع', 'Attached')); App.go(); } catch (er) { fail(er); } }; inp.click(); });
};
function reqCard(r, mine) {
  const steps = (r.chain || []).map((s, i) => { const cls = r.status === 'rejected' && i === r.step ? 'bad' : (i < r.step || r.status === 'approved') ? 'done' : (i === r.step && r.status === 'pending' ? 'now' : ''); return `<div class="st ${cls}">${stepLabel(s)}</div>`; }).join('');
  const notes = (r.actions || []).filter(a => a.note && a.action !== 'created').map(a => `<div class="s">${esc(a.actor || '')}: ${esc(a.note)}</div>`).join('');
  return `<div class="card"><div class="row sb"><div class="row"><span class="chip navy">${t('rt_' + r.type)}</span>${chip(r.status)}</div><span class="muted small">${fmtDT(r.created_at)}</span></div>
    <div style="margin:10px 0">${reqSummary(r)}</div>${r.data && r.data.reason ? `<div class="muted small">${esc(r.data.reason)}</div>` : ''}${notes}${reqFiles(r)}${mine ? waitingTxt(r) : ''}
    <div class="row sb" style="margin-top:8px"><div class="tl" style="flex:1">${steps}</div>${mine && r.status === 'pending' && (r.files || []).length < 3 ? `<button class="btn ghost sm" data-attach="${r.id}">📎 ${L('ارفع ملف', 'Attach a file')}</button>` : ''}${mine && (r.status === 'pending' || (r.status === 'approved' && r.type === 'leave' && (r.data || {}).from > todayISO())) ? `<button class="btn bad sm" data-cancel="${r.id}">${r.status === 'approved' ? L('مش هاخد الإجازة دي', 'I no longer need this leave') : L('إلغاء الطلب', 'Cancel')}</button>` : ''}</div></div>`;
}

/* ---------- my file ---------- */
App.pages.me = async (el) => { setTitle(t('m_file')); await employeeView(el, App.me.id, true); };

/* ---------- documents ---------- */
App.pages.documents = async (el, arg) => {
  if (arg && /^\d+$/.test(arg)) return documentView(el, +arg);
  const admin = App.me.perms.includes('docs.issue') || App.me.perms.includes('docs.verify');
  setTitle(admin ? t('m_alldocs') : t('m_docs'));
  const status = (arg.match(/status=(\w+)/) || [])[1] || '';
  const j = await get('documents', status ? { status } : {});
  const c = j.counts;
  el.innerHTML = `${admin ? `<div class="row sb" style="margin-bottom:14px"><div class="muted">${L('كل مستند بيطلع من النظام بيفضل مستني النسخة الموقعة لحد ما تترفع وتتراجع.', 'Every generated document waits until its signed copy is uploaded and verified.')}</div><button class="btn pri" id="issue">${L('إصدار مستند', 'Issue a document')}</button></div>` : ''}
    <div class="tabs">${[['', t('all')], ['waiting', t('st_waiting')], ['uploaded', t('st_uploaded')], ['verified', t('st_verified')], ['rejected', t('st_rejected')]].map(([k, l]) => `<button class="${status === k ? 'on' : ''}" data-s="${k}">${l}${k && c[k] ? ` <span class="chip">${c[k]}</span>` : ''}</button>`).join('')}</div>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>${L('الرقم', 'Number')}</th><th>${L('المستند', 'Document')}</th>${admin ? `<th>${L('الموظف', 'Employee')}</th>` : ''}<th>${L('الحالة', 'Status')}</th><th>${L('اتصدر', 'Issued')}</th></tr></thead><tbody>
    ${j.documents.length ? j.documents.map(d => `<tr class="click" data-id="${d.id}"><td class="num">${esc(d.number)}${d.revision > 1 ? ' · R' + d.revision : ''}</td><td>${esc(d.title)}</td>${admin ? `<td>${esc(nm(d))} <span class="muted small num">${esc(d.code)}</span></td>` : ''}<td>${chip(d.status)}</td><td class="small">${fmtDate(d.issued_at)}</td></tr>`).join('') : `<tr><td colspan="5" class="empty">${L('مفيش مستندات', 'No documents')}</td></tr>`}
    </tbody></table></div>`;
  $$('[data-s]', el).forEach(b => b.onclick = () => location.hash = '#/documents/' + (b.dataset.s ? 'status=' + b.dataset.s : ''));
  $$('tr[data-id]', el).forEach(r => r.onclick = () => location.hash = '#/documents/' + r.dataset.id);
  $('#issue') && ($('#issue').onclick = () => issueDocDialog());
};
/* document bodies come from editable templates: keep the formatting, drop anything that can run code */
function cleanHTML(html) {
  const doc = new DOMParser().parseFromString('<div>' + (html || '') + '</div>', 'text/html');
  doc.querySelectorAll('script,iframe,object,embed,link,meta,style,form,input,button,textarea,select,base').forEach(n => n.remove());
  doc.querySelectorAll('*').forEach(n => [...n.attributes].forEach(a => { const v = a.value.replace(/[\s\u0000-\u001f\u007f-\u009f]+/g, '').toLowerCase(); const url = /href$|src$|action$|formaction$|xlink:href|background|poster/i.test(a.name);
    if (/^on/i.test(a.name) || a.name === 'srcdoc' || (url && !/^(https?:|mailto:|tel:|#|\/|data:image\/(png|jpe?g|gif|webp);|[a-z0-9._-]+(\/|$))/.test(v)) || (a.name === 'style' && /url\(|expression|@import|position:fixed/.test(v))) n.removeAttribute(a.name); }));
  return doc.body.firstChild.innerHTML;
}
function docPage(d) {
  return `<div class="page"><div class="ph">${logoHTML(true)}<div class="no"><div class="num">${esc(d.number)}${d.revision > 1 ? ' · R' + d.revision : ''}</div><div>People of Shiply</div></div></div>
    <div class="pb">${cleanHTML(d.body)}</div><div class="pf"><span>${esc(d.number)}</span><span>${L('مستند صادر من نظام People of Shiply · لا يعتد به إلا بعد التوقيع', 'Issued by People of Shiply · valid only once signed')}</span></div></div>`;
}
async function documentView(el, id) {
  const j = await get('document', { id }); const d = j.document;
  setTitle(d.title);
  const steps = [
    ['issued', L('اتصدر واتقفل', 'Issued and locked'), d.issued_at, d.issued_by_name],
    ['waiting', L('في انتظار التوقيع', 'Waiting for signature'), null, null],
    ['uploaded', L('النسخة الموقعة اترفعت', 'Signed copy uploaded'), d.uploaded_at, d.uploaded_by_name],
    ['verified', L('اتراجع واتعتمد', 'Verified and active'), d.status === 'verified' ? d.verified_at : null, d.status === 'verified' ? d.verified_by_name : null],
  ];
  const order = { waiting: 1, rejected: 1, uploaded: 2, verified: 3, voided: 0 }[d.status];
  el.innerHTML = `<div class="row" style="margin-bottom:12px"><a class="btn ghost sm" href="#/documents">← ${t('back')}</a><div class="sp" style="flex:1"></div>${chip(d.status)}</div>
  <div class="grid" style="grid-template-columns:minmax(0,1fr) 320px;align-items:start">
    <div class="docwrap" id="docPrev">${docPage(d)}</div>
    <div class="stack">
      <div class="card"><h3>${esc(d.title)}</h3><div class="muted small num">${esc(d.number)}${d.revision > 1 ? ' · R' + d.revision : ''}</div><div style="margin-top:6px">${esc(nm(j.employee))}</div>
        <div class="tl" style="margin-top:14px">${steps.map((s, i) => `<div class="st ${i < order || (i === order && d.status === 'verified') ? 'done' : i === order ? 'now' : ''}"><b>${s[1]}</b>${s[2] ? `<div class="s small muted">${fmtDT(s[2])}${s[3] ? ' · ' + esc(s[3]) : ''}</div>` : ''}</div>`).join('')}</div>
        ${d.status === 'rejected' ? `<div class="chip bad" style="white-space:normal">${L('اترفضت', 'Rejected')}: ${esc(d.reject_reason)}</div>` : ''}
      </div>
      <div class="card stack">
        <button class="btn pri" id="print">🖨 ${L('اطبع للتوقيع', 'Print for signature')}</button>
        ${d.can_upload ? `<label class="btn yel" style="cursor:pointer">⬆ ${L('ارفع النسخة الموقعة', 'Upload signed copy')}<input type="file" id="up" accept="application/pdf,image/*" class="hidden"></label><div class="muted small">${L('PDF أو صورة، لحد 10 ميجا', 'PDF or photo, up to 10 MB')}</div>` : ''}
        ${d.has_file ? `<a class="btn ghost" href="api/?a=docFile&id=${d.id}" target="_blank">📄 ${L('افتح النسخة الموقعة', 'Open signed copy')}</a>` : ''}
        ${d.can_verify ? `<div class="row"><button class="btn good" id="ver" style="flex:1">${L('مطابقة، اعتمد', 'Matches, verify')}</button><button class="btn bad" id="rej">${t('reject')}</button></div><div class="muted small">${L('قارن النسخة الموقعة بالمستند الصادر: الصفحات كاملة، مفيش تعديلات بخط اليد، والتوقيعات موجودة.', 'Compare the signed copy with the issued document: all pages, no handwritten changes, all signatures present.')}</div>` : ''}
        ${d.history.length ? `<div class="small muted">${L('نسخ سابقة', 'Earlier revisions')}: ${d.history.map(h => `<a href="#/documents/${h.id}">R${h.revision}</a>`).join(' · ')}</div>` : ''}
      </div>
    </div></div>`;
  if (innerWidth < 1100) { el.querySelector('.grid').style.gridTemplateColumns = '1fr'; }
  fitPage($('#docPrev'));
  $('#print').onclick = () => { $('#printArea').innerHTML = docPage(d); window.print(); };
  $('#up') && ($('#up').onchange = async (e) => { const f = e.target.files[0]; if (!f) return; const fd = new FormData(); fd.append('id', d.id); fd.append('file', f); try { await api('docUpload', fd); toast(L('اترفعت، مستنية المراجعة', 'Uploaded, waiting for verification')); App.go(); } catch (er) { fail(er); } });
  $('#ver') && ($('#ver').onclick = async () => { try { await api('docVerify', { id: d.id }); toast(L('اتعتمد المستند', 'Document verified')); App.go(); } catch (er) { fail(er); } });
  $('#rej') && ($('#rej').onclick = () => { const { el: m, close } = modal({ title: L('رفض النسخة الموقعة', 'Reject signed copy'), body: `<label class="f">${L('السبب', 'Reason')}<textarea class="i" name="reason" placeholder="${L('مثلا: صفحة ناقصة، تعديل بخط اليد', 'e.g. missing page, handwritten change')}"></textarea></label><p class="muted small">${L('هيتصدر نسخة جديدة بنفس الرقم ومراجعة جديدة.', 'A new revision is issued under the same number.')}</p>`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn bad" data-go>${t('reject')}</button>` }); $('[data-go]', m).onclick = async () => { try { const r = await api('docReject', { id: d.id, reason: $('[name=reason]', m).value }); close(); location.hash = '#/documents/' + (r.new_id || d.id); } catch (er) { fail(er); } }; });
}

/* ---------- policies ---------- */
App.pages.policies = async (el, arg) => {
  setTitle(t('m_pol'));
  const j = await get('policies'); const manage = App.me.perms.includes('policies.manage');
  if (arg && /^\d+$/.test(arg)) {
    const p = j.policies.find(x => x.id == arg); if (!p) return location.hash = '#/policies';
    setTitle(L(p.title_ar, p.title));
    el.innerHTML = `<a class="btn ghost sm" href="#/policies">← ${t('back')}</a><div class="card" style="margin-top:12px"><div class="row sb"><h2>${esc(L(p.title_ar, p.title))}</h2><span class="chip">${L('نسخة', 'Version')} ${p.version}</span></div>
      <div class="muted small" style="margin:6px 0 14px">${L('اتنشرت', 'Published')} ${fmtDate(p.published_at)}${manage ? ' · ' + audienceText(p) : ''}</div><div class="policy-body">${esc(L(p.body_ar, p.body))}</div>
      <div class="row" style="margin-top:16px">${!p.applies ? `<span class="chip">${L('السياسة دي مش ليك، انت شايفها عشان بتديرها', 'This one is not for you; you see it because you manage policies')}</span>` : p.my_ack ? `<span class="chip good">✓ ${L('وافقت', 'You agreed')} ${fmtDT(p.my_ack)}</span>` : `<button class="btn pri lg" id="ack">${L('قرأت السياسة وأوافق عليها', 'I have read and agree')}</button>`}
      ${manage ? `<button class="btn ghost" id="edit">${t('edit')}</button><button class="btn ghost" id="rep">${L('مين وافق', 'Who agreed')}</button>` : ''}</div></div>`;
    $('#ack') && ($('#ack').onclick = async () => { await api('policyAck', { id: p.id }).catch(fail); toast(L('شكرا، اتسجلت موافقتك', 'Thanks, your agreement is recorded')); App.refreshBadges(); App.go(); });
    $('#edit') && ($('#edit').onclick = () => policyDialog(p));
    $('#rep') && ($('#rep').onclick = async () => { const r = await get('policyReport', { id: p.id }); modal({ title: L('الموافقات على ', 'Agreements: ') + esc(L(p.title_ar, p.title)), body: `<div class="tablewrap"><table class="tbl"><tbody>${r.people.map(x => `<tr><td class="num">${esc(x.code)}</td><td>${esc(nm(x))}</td><td>${x.acked_at ? `<span class="chip good">${fmtDT(x.acked_at)}</span>` : `<span class="chip bad">${L('لسه', 'Not yet')}</span>`}</td></tr>`).join('')}</tbody></table></div>` }); });
    return;
  }
  el.innerHTML = `${manage ? `<div class="row sb" style="margin-bottom:14px"><div class="muted">${L('كل واحد بيشوف السياسات اللي تخصه بس. أي تعديل في النص بيعمل نسخة جديدة ويطلب موافقة اللي تخصهم من تاني.', 'Each person only sees the policies that apply to them. Changing a text makes a new version and asks those people to agree again.')}</div><button class="btn pri" id="newPol">${L('سياسة جديدة', 'New policy')}</button></div>` : ''}
    <div class="grid g3">${j.policies.map(p => `<a class="card" href="#/policies/${p.id}"><div class="row sb"><b>${esc(L(p.title_ar, p.title))}</b>${!p.applies ? '' : p.my_ack ? '<span class="chip good">✓</span>' : `<span class="chip yel">${L('محتاج موافقتك', 'Needs you')}</span>`}</div>
      <div class="muted small" style="margin-top:6px">${L('نسخة', 'Version')} ${p.version} · ${fmtDate(p.published_at)}</div>
      ${manage ? `<div class="small" style="margin-top:6px"><span class="chip ${p.everyone ? '' : 'info'}">${audienceText(p)}</span>${p.applies ? '' : ` <span class="chip">${L('مش ليك', 'Not for you')}</span>`}</div>` : ''}
      ${manage && p.total ? `<div style="margin-top:10px" class="small">${L('وافق', 'Agreed')} <span class="num">${p.acked_count}/${p.total}</span><div class="bar"><i style="width:${Math.round(100 * p.acked_count / p.total)}%"></i></div></div>` : ''}</a>`).join('')}</div>`;
  $('#newPol') && ($('#newPol').onclick = () => policyDialog());
};
const AUD_ROLES = ['employee', 'sales', 'sales_manager', 'account_manager', 'hr', 'finance', 'admin', 'ceo'];
function audienceText(p) {
  const a = p.audience || {}; const parts = [];
  if ((a.roles || []).length) parts.push(a.roles.map(r => t('role_' + r)).join('، '));
  if ((a.schedules || []).length) parts.push(a.schedules.map(k => App.schedules[k] ? L(App.schedules[k].label_ar, App.schedules[k].label) : k).join('، '));
  if ((a.tracks || []).length) parts.push(a.tracks.map(k => { const x = trackOf(k) || {}; return L(x.label_ar || k, x.label || k); }).join('، '));
  if ((a.departments || []).length) parts.push(L(`${a.departments.length} إدارة`, `${a.departments.length} department(s)`));
  return parts.length ? L('لـ: ', 'For: ') + parts.join(' · ') : L('لكل الفريق', 'For everyone');
}
async function policyDialog(p = {}) {
  const deps = (await get('departments').catch(() => ({ departments: [] }))).departments || [];
  const a = p.audience || {};
  const box = (kind, items) => `<div class="aud-grp" data-aud="${kind}">${items.map(([v, label]) => `<label class="check"><input type="checkbox" value="${esc(String(v))}" ${(a[kind] || []).map(String).includes(String(v)) ? 'checked' : ''}> ${esc(label)}</label>`).join('')}</div>`;
  const audHTML = `<div class="full card" style="background:var(--soft);box-shadow:none"><h3>${L('السياسة دي لمين؟', 'Who is this policy for?')}</h3>
    <p class="muted small" style="margin:0 0 10px">${L('سيب كل حاجة فاضية لو هي لكل الفريق. لو اخترت أكتر من نوع، لازم الشخص يطابقهم كلهم.', 'Leave everything empty for the whole team. If you pick from more than one group, a person must match all of them.')}</p>
    <div class="grid g2"><div><b class="small">${L('الدور', 'Role')}</b>${box('roles', AUD_ROLES.map(r => [r, t('role_' + r)]))}</div>
    <div><b class="small">${L('نظام العمل', 'Work pattern')}</b>${box('schedules', Object.entries(App.schedules || {}).map(([k, v]) => [k, L(v.label_ar, v.label)]))}
    <b class="small" style="display:block;margin-top:10px">${L('المسار الوظيفي', 'Job track')}</b>${box('tracks', (App.tracks || []).map(x => [x.key, L(x.label_ar, x.label)]))}</div>
    <div class="full"><b class="small">${L('الإدارة', 'Department')}</b>${box('departments', deps.map(d => [d.id, L(d.name_ar || d.name, d.name)]))}</div></div></div>`;
  const { el, close } = modal({ title: p.id ? t('edit') : L('سياسة جديدة', 'New policy'), wide: true, body: `<div class="form two"><label class="f">${L('العنوان بالعربي', 'Title (Arabic)')}<input class="i" name="title_ar" value="${esc(p.title_ar || '')}"></label><label class="f">${L('العنوان بالإنجليزي', 'Title (English)')}<input class="i" name="title" value="${esc(p.title || '')}"></label>
    <label class="f">${L('النص بالعربي', 'Text (Arabic)')}<textarea class="i" name="body_ar" style="min-height:220px">${esc(p.body_ar || '')}</textarea></label><label class="f">${L('النص بالإنجليزي', 'Text (English)')}<textarea class="i" name="body" style="min-height:220px">${esc(p.body || '')}</textarea></label>
    <label class="f">${L('التصنيف', 'Category')}<input class="i" name="category" value="${esc(p.category || '')}"></label><label class="check"><input type="checkbox" name="active" ${p.active === 0 ? '' : 'checked'}> ${L('منشورة', 'Published')}</label>${audHTML}</div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', el).onclick = async () => { try { const audience = {}; $$('[data-aud]', el).forEach(g => audience[g.dataset.aud] = $$('input:checked', g).map(i => i.value)); const r = await api('policySave', { id: p.id || 0, ...formData(el), audience }); close(); toast(L('اتحفظت', 'Saved')); location.hash = '#/policies/' + r.id; App.go(); } catch (e) { fail(e); } };
}
