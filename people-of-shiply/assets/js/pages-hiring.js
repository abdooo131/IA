/* People of Shiply · hiring beyond the board (api/modules/recruit.php): putting an opening on the public careers page,
   interviews with reminders, the offer letter the candidate accepts online, messages to candidates with a WhatsApp link,
   My interviews for the people who sit in them, and the hiring settings. The board itself is in pages-hrplus.js. */
'use strict';

Object.assign(DICT, { m_interviews: ['مقابلاتي', 'My interviews'] });
Object.assign(ERR, {
  too_long: ['النص أطول من المسموح', 'That text is too long'], in_past: ['المعاد ده عدى. اختار معاد جاي', 'That time has passed. Pick a time ahead'],
  bad_time: ['اكتب الساعة صح', 'Type a valid time'], bad_minutes: ['المدة من 10 دقايق لـ 8 ساعات', 'Length is 10 minutes to 8 hours'],
  bad_link: ['لينك الفيديو لازم يبدأ بـ https://', 'The video link must start with https://'], missing_place: ['اكتب المكان أو لينك الفيديو', 'Type the place or a video link'],
  missing_interviewers: ['اختار مين هيعمل المقابلة', 'Choose who will interview'], not_yet: ['المقابلة لسه مبدأتش', 'The interview has not started yet'],
  offer_expired: ['العرض ده انتهى', 'This offer has expired'], offer_closed: ['العرض ده اتقفل', 'This offer is closed'], missing_signature: ['اكتب اسمك بالكامل', 'Type your full name'],
});
(function () {
  const s = document.createElement('style');
  s.textContent = `.hx-pub{margin-top:12px;padding-top:12px;border-top:1px solid var(--line);display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.hx-pub .grow{flex:1 1 220px;min-width:0}.hx-link{width:100%;direction:ltr;font-size:12.5px}
.hx-iv{border:1px solid var(--line);border-radius:10px;padding:10px 12px;margin-top:10px}.hx-iv.off{opacity:.6}
.hx-iv .t{font-weight:700}.hx-iv .s{font-size:12.5px;color:var(--muted);overflow-wrap:anywhere}
.hx-acts{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
.hx-msg{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:8px 0;border-bottom:1px solid var(--line)}.hx-msg:last-child{border-bottom:0}.hx-msg .grow{flex:1;min-width:0}
.hx-letter{border:1px solid var(--line);border-radius:10px;padding:16px;background:#fff;max-height:60vh;overflow:auto;overflow-wrap:anywhere}
.hx-letter table{width:100%;border-collapse:collapse;margin:10px 0}.hx-letter th,.hx-letter td{border:1px solid #ccd;padding:6px 8px;text-align:start}.hx-letter th{background:#eef2fb;width:40%}
.hx-letter .lawyer-note{color:#8a5a00;background:#fff7e0;border-radius:6px;padding:2px 6px;font-size:12.5px}.hx-letter .blank{color:#98A2B3}
.hx-people{max-height:200px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:6px 10px}
.hx-msgs textarea{min-height:110px}
#printArea .hx-print{width:210mm;min-height:297mm;padding:18mm;box-sizing:border-box;background:#fff;color:#111;margin:0 auto;box-shadow:0 2px 18px rgba(0,0,0,.12);font-size:14px;line-height:1.7;overflow-wrap:anywhere}
#printArea .hx-print table{width:100%;border-collapse:collapse;margin:12px 0}#printArea .hx-print th,#printArea .hx-print td{border:1px solid #999;padding:7px 9px;text-align:start}#printArea .hx-print th{background:#eef2fb;width:38%}
#printArea .hx-print .lawyer-note{color:#8a5a00}
@media screen and (max-width:820px){#printArea .hx-print{width:100%;min-height:0;padding:16px}}
@media print{#printArea .hx-print{box-shadow:none;margin:0}}`;
  document.head.appendChild(s);
})();

const HX_KIND = { received: ['استلام الطلب', 'Application received'], interview: ['دعوة مقابلة', 'Interview invitation'], offer: ['العرض اتبعت', 'Offer sent'], rejected: ['رسالة اعتذار', 'Kind rejection'] };
const HX_MST = { sent: ['اتبعت بالإيميل', 'Emailed', 'good'], logged: ['اتكتب في سجل الإيميل التجريبي', 'Written to the test mail log', 'info'], not_set_up: ['الإيميل مش متظبط', 'Email not set up', 'warn'],
  no_email: ['من غير إيميل', 'No email', 'warn'], failed: ['الإيميل موصلش', 'Email failed', 'bad'], whatsapp: ['اتفتح على واتساب', 'Opened on WhatsApp', 'good'] };
const HX_LST = { sent: ['مستني رده', 'Waiting for the answer', 'warn'], accepted: ['وافق أونلاين', 'Accepted online', 'good'], declined: ['رفض', 'Declined', 'bad'], withdrawn: ['اتسحب', 'Withdrawn', ''], expired: ['انتهى', 'Expired', 'bad'] };
const hxChip = (map, k) => { const x = map[k] || [k, k, '']; return `<span class="chip sm ${x[2]}">${L(x[0], x[1])}</span>`; };
const hxWhen = s => s ? `${fmtDate(s.slice(0, 10))} · <span class="num">${esc(s.slice(11, 16))}</span>` : '';

/* ---------- the careers page block on an opening ---------- */
function hiringOpeningBlock(o, j) {
  if (!j.hr || !j.recruit) return '';
  const st = o.public_state || '', R = j.recruit, link = st === 'live' ? `${R.base}/careers.html?job=${o.public_slug}` : '';
  const chipH = st === 'live' ? `<span class="chip sm good">${L('على صفحة الوظايف', 'On the careers page')}</span>` : st === 'requested' ? `<span class="chip sm warn">${L('مستنية موافقة الرئيس التنفيذي', 'Waiting for the CEO')}</span>` : `<span class="chip sm">${L('مش على صفحة الوظايف', 'Not on the careers page')}</span>`;
  let btns = '';
  if (!st && o.status === 'open') btns = `<button class="btn sm pri" data-pub="publish">${R.is_ceo || !R.needs_ceo ? L('اعرضها على صفحة الوظايف', 'Put on the careers page') : L('اطلب من الرئيس التنفيذي يعرضها', 'Ask the CEO to put it on the careers page')}</button>`;
  if (st === 'requested') btns = R.is_ceo ? `<button class="btn sm good" data-pub="approve">${L('وافق واعرضها', 'Approve and show it')}</button><button class="btn sm ghost" data-pub="decline">${L('متعرضهاش', 'Do not show it')}</button>` : `<button class="btn sm ghost" data-pub="unpublish">${L('الغي الطلب', 'Cancel the request')}</button>`;
  if (st === 'live') btns = `<button class="btn sm ghost" data-copy>${L('انسخ اللينك', 'Copy the link')}</button><a class="btn sm ghost" target="_blank" rel="noopener" href="${esc(link)}">${L('افتح', 'Open')}</a><button class="btn sm ghost" data-pub="unpublish">${L('شيلها من الصفحة', 'Take it off the page')}</button>`;
  return `<div class="hx-pub"><div class="grow">${chipH}${link ? `<input class="i hx-link" readonly id="hxLink" value="${esc(link)}" style="margin-top:6px"><div class="muted small" style="margin-top:4px">${L('علشان تعرف الناس جت منين، زود في آخر اللينك &amp;src=linkedin أو &amp;src=facebook أو &amp;src=referral.', 'To see where people came from, add &amp;src=linkedin, &amp;src=facebook or &amp;src=referral at the end of the link.')}</div>` : ''}</div><div class="row" style="gap:6px;flex-wrap:wrap">${btns}</div></div>`;
}
function hiringOpeningBind(el, o) {
  $$('[data-pub]', el).forEach(b => b.onclick = async () => {
    const act = b.dataset.pub; let note = '';
    if (act === 'decline') {
      const { el: m, close } = modal({ title: L('متعرضهاش', 'Do not show it'), body: hpArea('note', L('ليه؟ (بيوصل للي طلب)', 'Why? (sent to the person who asked)'), '', 2), foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
      $('[data-go]', m).onclick = e => hpSend(e.target, 'openingPublish', { id: o.id, act, note: $('[name=note]', m).value }, () => { close(); App.go(); });
      return;
    }
    hpSend(b, 'openingPublish', { id: o.id, act, note }, r => { toast(r.public_state === 'live' ? L('الوظيفة على صفحة الوظايف دلوقتي', 'The opening is on the careers page now') : r.public_state === 'requested' ? L('اتبعت للرئيس التنفيذي يوافق', 'Sent to the CEO to approve') : L('اتشالت من صفحة الوظايف', 'Taken off the careers page')); App.go(); });
  });
  const cp = $('[data-copy]', el);
  if (cp) cp.onclick = async () => { const i = $('#hxLink', el); try { await navigator.clipboard.writeText(i.value); } catch (e) { i.select(); document.execCommand && document.execCommand('copy'); } toast(L('اللينك اتنسخ', 'Link copied')); };
}

/* ---------- messages ---------- */
function hiringMessageResult(m) {
  const { el } = modal({ title: L(...(HX_KIND[m.kind] || [m.kind, m.kind])), body: `<p>${hxChip(HX_MST, m.status)} ${m.email ? `<span class="muted small" dir="ltr">${esc(m.email)}</span>` : ''}</p>
    ${m.status === 'not_set_up' ? `<div class="note warn">${L('الإيميل مش متظبط على السيرفر، فالرسالة متبعتتش بالإيميل. ابعتها على واتساب.', 'Email is not set up on this server, so the message was not emailed. Send it on WhatsApp.')}</div>` : ''}
    ${m.status === 'no_email' ? `<div class="note warn">${L('مفيش إيميل للمرشح. ابعتها على واتساب.', 'The candidate has no email. Send it on WhatsApp.')}</div>` : ''}
    ${m.whatsapp ? `<p class="muted small">${L('نفس الرسالة جاهزة على واتساب:', 'The same message, ready on WhatsApp:')}</p><a class="btn good" target="_blank" rel="noopener" data-wa="${m.id}" href="${esc(m.whatsapp)}">${L('افتح واتساب', 'Open WhatsApp')}</a>` : `<p class="muted small">${L('مفيش رقم موبايل ينفع لواتساب.', 'No mobile number that works for WhatsApp.')}</p>`}`,
    foot: `<button class="btn pri" data-x>${L('تمام', 'OK')}</button>` });
  hxWaLog(el);
}
/** Opening a WhatsApp link is written on the candidate's timeline; the link itself opens as usual. */
function hxWaLog(root) { $$('[data-wa]', root).forEach(a => a.addEventListener('click', () => { api('candidateMessage', { id: +a.dataset.wa, act: 'whatsapp' }).catch(() => { }); })); }
function hiringNoteText(n) {
  const [k, ...rest] = String(n.body || '').split(':'); const v = rest.join(':');
  if (n.kind === 'message') return `${L('رسالة', 'Message')}: ${esc(L(...(HX_KIND[k] || [k, k])))} · ${esc(L(...(HX_MST[v] || [v, v]).slice(0, 2)))}`;
  if (n.kind === 'schedule') {
    const [when, why] = v.split(' · ');
    const lab = { set: ['اتحدد معاد مقابلة', 'Interview set'], moved: ['معاد المقابلة اتغير', 'Interview moved'], changed: ['المقابلة اتعدلت', 'Interview changed'], cancelled: ['المقابلة اتلغت', 'Interview cancelled'] }[k] || [k, k];
    return `${L(...lab)}: <span class="num">${esc(when || '')}</span>${why ? ' · ' + esc(why) : ''}`;
  }
  if (n.kind === 'offer') {
    const lab = { sent: ['خطاب العرض اتبعت أونلاين، مفتوح لحد', 'Offer letter sent online, open until'], viewed: ['المرشح فتح خطاب العرض', 'The candidate opened the offer letter'], accepted: ['المرشح وافق على العرض أونلاين', 'The candidate accepted the offer online'],
      declined: ['المرشح رفض العرض', 'The candidate declined the offer'], withdrawn: ['خطاب العرض اتسحب', 'The offer letter was withdrawn'] }[k] || [k, k];
    return `${L(...lab)}${v ? ' <span class="num">' + esc(v) + '</span>' : ''}`;
  }
  return esc(n.body);
}

/* ---------- the candidate page: interviews, the offer letter online, messages ---------- */
function hiringCandidateExtras(el, j, again) {
  const c = j.candidate, of = c.offer || {}, open = !c.employee_id && !['hired', 'rejected'].includes(c.stage);
  const L1 = $('#hxL', el), R1 = $('#hxR', el); if (!L1 || !R1) return;
  const ivs = j.interviews || [];
  L1.innerHTML = `<div class="card" style="margin-top:14px"><div class="row sb" style="flex-wrap:wrap;gap:8px"><h3 style="margin:0">${L('المقابلات', 'Interviews')}</h3>${open ? `<button class="btn sm pri" id="ivNew">${L('حدد مقابلة', 'Schedule an interview')}</button>` : ''}</div>
    ${ivs.map(i => `<div class="hx-iv ${i.status === 'cancelled' ? 'off' : ''}"><div class="t">${hxWhen(i.starts_at)} · <span class="num">${i.minutes}</span> ${L('دقيقة', 'min')} ${i.status === 'cancelled' ? `<span class="chip sm bad">${L('اتلغت', 'Cancelled')}</span>` : i.past ? `<span class="chip sm">${L('خلصت', 'Done')}</span>` : `<span class="chip sm info">${L('جاية', 'Coming')}</span>`}</div>
      <div class="s">${i.place ? esc(i.place) : ''}${i.video_link ? ` · <a href="${esc(i.video_link)}" target="_blank" rel="noopener" dir="ltr">${L('لينك الفيديو', 'Video link')}</a>` : ''}</div>
      <div class="s">${L('هيقابله', 'Interviewers')}: ${i.interviewers.map(p => esc(nm(p)) + (i.feedback.includes(+p.id) ? ' ✓' : '')).join(App.lang === 'en' ? ', ' : '، ')}${i.past && i.status !== 'cancelled' ? ` · ${L('ادوا درجة', 'Scored')} <span class="num">${i.feedback.length}/${i.interviewers.length}</span>` : ''}</div>
      ${i.cancel_reason ? `<div class="s">${L('السبب', 'Reason')}: ${esc(i.cancel_reason)}</div>` : ''}
      ${open && i.status === 'scheduled' && !i.past ? `<div class="hx-acts"><button class="btn sm ghost" data-ivm="${i.id}">${L('غير المعاد', 'Move')}</button><button class="btn sm ghost" data-ivc="${i.id}">${L('الغي', 'Cancel')}</button></div>` : ''}</div>`).join('') || `<div class="muted small" style="margin-top:8px">${L('مفيش مقابلات لسه.', 'No interviews yet.')}</div>`}</div>`;
  const letters = j.letters || [], live = letters.find(x => x.status === 'sent');
  const msgs = j.messages || [];
  R1.innerHTML = `${j.hr ? `<div class="card" style="margin-top:14px"><h3>${L('خطاب العرض أونلاين', 'Offer letter online')}</h3>
      ${!of.sent_at ? `<div class="muted small">${L('حدد شروط العرض الأول من خانة العرض.', 'Set the offer terms first in the offer card.')}</div>` : ''}
      ${letters.map(x => `<div class="hx-iv"><div class="t">${hxChip(HX_LST, x.status)} ${x.draft_text ? `<span class="chip sm warn">${L('نص لسه مسودة', 'Draft text')}</span>` : ''}</div>
        <div class="s">${L('اتبعت', 'Sent')} ${hxWhen(x.sent_at)} · ${L('مفتوح لحد', 'Open until')} <span class="num">${fmtDate(x.expires_on)}</span>${x.viewed_at ? ` · ${L('اتفتح', 'Opened')} ${hxWhen(x.viewed_at)}` : ''}</div>
        ${x.accepted_at ? `<div class="s">${L('وافق', 'Accepted')} ${hxWhen(x.accepted_at)} · ${L('وقع باسم', 'Signed as')} <b>${esc(x.signature || '')}</b> · IP <span class="num" dir="ltr">${esc(x.accept_ip || '')}</span></div>` : ''}
        ${x.declined_at ? `<div class="s">${L('رفض', 'Declined')} ${hxWhen(x.declined_at)}${x.decline_reason ? ' · ' + esc(x.decline_reason) : ''}</div>` : ''}
        <div class="hx-acts"><a class="btn sm ghost" href="#/hiring/letter/${x.id}">${x.accepted_at ? L('النسخة اللي وافق عليها (للطباعة)', 'The accepted copy (print)') : L('اطبع', 'Print')}</a>${x.document_id ? `<a class="btn sm ghost" href="#/documents/${x.document_id}">${L('في مستنداته', 'In their documents')}</a>` : ''}${x.status === 'sent' ? `<button class="btn sm ghost" data-wd="${x.id}">${L('اسحب العرض', 'Withdraw')}</button>` : ''}</div></div>`).join('')}
      ${of.sent_at && !of.accepted_at && open ? `<button class="btn sm ${live ? 'ghost' : 'pri'}" id="ofSend" style="margin-top:10px">${live ? L('ابعته تاني بلينك جديد', 'Send again with a new link') : L('شوف الخطاب وابعته أونلاين', 'Preview and send online')}</button>` : ''}</div>` : ''}
    <div class="card" style="margin-top:14px"><h3>${L('الرسايل للمرشح', 'Messages to the candidate')}</h3>
      ${!j.email_ready ? `<div class="note warn" style="margin-bottom:8px">${L('الإيميل مش متظبط على السيرفر، فالرسايل مش بتتبعت بالإيميل. استخدم زرار واتساب.', 'Email is not set up on this server, so messages are not emailed. Use the WhatsApp buttons.')}</div>` : ''}
      ${!j.wa_number ? `<div class="muted small">${L('مفيش رقم ينفع لواتساب.', 'No number that works for WhatsApp.')}</div>` : ''}
      ${msgs.map(m => `<div class="hx-msg"><div class="grow"><b>${esc(L(...(HX_KIND[m.kind] || [m.kind, m.kind])))}</b><div class="muted small">${hxWhen(m.at)} · ${m.lang === 'ar' ? 'عربي' : 'English'}${m.to_email ? ` · <span dir="ltr">${esc(m.to_email)}</span>` : ''}</div></div>${hxChip(HX_MST, m.status)}
        ${m.whatsapp ? `<a class="btn sm ghost" target="_blank" rel="noopener" data-wa="${m.id}" href="${esc(m.whatsapp)}">WhatsApp</a>` : m.kind === 'offer' ? `<span class="muted small">${L('لينك العرض بيظهر مرة واحدة وقت الإرسال', 'The offer link shows only once, when sent')}</span>` : ''}</div>`).join('') || `<div class="muted small">${L('لسه مفيش رسايل.', 'No messages yet.')}</div>`}</div>`;
  hxWaLog(R1);
  const ivDlg = (iv) => {
    iv = iv || {}; const chosen = new Set((iv.interviewers || []).map(p => +p.id));
    const { el: m, close } = modal({ title: iv.id ? L('غير معاد المقابلة', 'Move the interview') : L('حدد مقابلة', 'Schedule an interview'), wide: true, body: `<div class="form two">
      ${hpField('date', L('اليوم', 'Date'), 'date', iv.starts_at ? iv.starts_at.slice(0, 10) : '', `min="${todayISO()}"`)}${hpField('time', L('الساعة', 'Time'), 'time', iv.starts_at ? iv.starts_at.slice(11, 16) : '11:00')}
      <label class="f">${L('المدة', 'Length')}<select class="i" name="minutes">${[30, 45, 60, 90, 120].map(v => `<option value="${v}" ${(iv.minutes || 45) == v ? 'selected' : ''}>${v} ${L('دقيقة', 'min')}</option>`).join('')}</select></label>
      ${hpField('place', L('المكان', 'Place'), 'text', iv.place || '', 'maxlength="300"')}
      <div class="full">${hpField('video_link', L('لينك فيديو (لو أونلاين)', 'Video link (if online)'), 'url', iv.video_link || '', 'dir="ltr" maxlength="300" placeholder="https://"')}</div>
      <div class="full"><div class="f">${L('مين هيقابله', 'Who interviews')}</div><input class="i" id="ivQ" placeholder="${L('دور على اسم', 'Search a name')}" style="margin:6px 0"><div class="hx-people">${j.people.map(p => `<label class="hp-check" data-n="${esc((p.name + ' ' + (p.name_ar || '') + ' ' + p.code).toLowerCase())}"><input type="checkbox" name="iv_p" value="${p.id}" ${chosen.has(+p.id) ? 'checked' : ''}> ${esc(nm(p))} <span class="muted small num">${esc(p.code)}</span></label>`).join('')}</div></div>
      <label class="hp-check full"><input type="checkbox" name="send_invite" ${iv.id ? '' : 'checked'}> ${L('ابعت للمرشح الدعوة (إيميل بلغته، ولينك واتساب ليك)', 'Send the candidate the invitation (email in their language, and a WhatsApp link for you)')}</label></div>
      <p class="muted small">${L('اللي هيقابلوه بيتبلغوا دلوقتي، وبيجيلهم تذكير الصبح وقبلها بساعة، وبعدها بيتطلب منهم الدرجة.', 'Interviewers are told now, reminded the morning of and one hour before, and asked for their score afterwards.')}</p>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('#ivQ', m).oninput = e => { const q = e.target.value.trim().toLowerCase(); $$('[data-n]', m).forEach(x => x.classList.toggle('hidden', !!q && !x.dataset.n.includes(q))); };
    $('[data-go]', m).onclick = e => {
      const f = formData(m);
      hpSend(e.target, 'interviewSave', { id: iv.id || 0, candidate_id: c.id, date: f.date, time: f.time, minutes: f.minutes, place: f.place, video_link: f.video_link, send_invite: f.send_invite,
        interviewers: $$('[name=iv_p]', m).filter(x => x.checked).map(x => +x.value) }, r => { close(); toast(L('اتحفظ واتبلغوا', 'Saved and the interviewers were told')); if (r.message) hiringMessageResult(r.message); again(); });
    };
  };
  $('#ivNew', el) && ($('#ivNew', el).onclick = () => ivDlg());
  $$('[data-ivm]', el).forEach(b => b.onclick = () => ivDlg(ivs.find(i => i.id == b.dataset.ivm)));
  $$('[data-ivc]', el).forEach(b => b.onclick = () => {
    const { el: m, close } = modal({ title: L('الغي المقابلة', 'Cancel the interview'), body: hpArea('reason', L('السبب (اختياري)', 'Reason (optional)'), '', 2), foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn bad" data-go>${L('الغيها', 'Cancel it')}</button>` });
    $('[data-go]', m).onclick = e => hpSend(e.target, 'interviewCancel', { id: +b.dataset.ivc, reason: $('[name=reason]', m).value }, () => { close(); again(); });
  });
  $$('[data-wd]', el).forEach(b => b.onclick = async () => { if (await confirmBox(L('اللينك هيقف ومش هيقدر يوافق عليه. متأكد؟', 'The link stops working and they can no longer accept. Sure?'), L('اسحب', 'Withdraw'))) hpSend(b, 'offerWithdraw', { id: +b.dataset.wd }, again); });
  $('#ofSend', el) && ($('#ofSend', el).onclick = async e => {
    const p = await hpSend(e.target, 'offerPreview', { id: c.id }); busy(e.target, false); if (!p) return;
    const { el: m, close } = modal({ title: L('خطاب العرض', 'Offer letter'), wide: true, body: `${p.draft ? `<div class="note warn" style="margin-bottom:10px">${L('نص الخطاب لسه مسودة: المحامي والرئيس التنفيذي لسه ماراجعوهوش في مكتبة القوالب.', 'The letter text is still a draft: the lawyer and the CEO have not reviewed it in the template library yet.')}</div>` : ''}
      <p class="muted small">${L('مفتوح لحد', 'Open until')} <b class="num">${fmtDate(p.expires_on)}</b> · ${p.email ? `${L('الإيميل', 'Email')} <span dir="ltr">${esc(p.email)}</span>` : L('مفيش إيميل', 'No email')}${p.email_ready ? '' : ' · ' + L('الإيميل مش متظبط، هتبعته واتساب', 'email not set up, you will send it on WhatsApp')}</p>
      <div class="hx-letter">${cleanHTML(p.html)}</div><p class="muted small">${L('المرشح بيفتح لينك خاص (مفتاح طويل محدش يخمنه) ويوافق بكتابة اسمه بالكامل أو يرفض. لو بعته تاني اللينك القديم بيقف.', 'The candidate opens a private link (a long key nobody can guess) and accepts by typing their full name, or declines. Sending again stops the old link.')}</p>`,
      foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('ابعت', 'Send')}</button>` });
    $('[data-go]', m).onclick = ev => hpSend(ev.target, 'offerSend', { id: c.id }, r => {
      close();
      const { el: d } = modal({ title: L('العرض اتبعت', 'Offer sent'), body: `<p>${L('ده اللينك الخاص بالمرشح. بيظهر مرة واحدة بس:', 'This is the candidate\'s private link. It shows only this once:')}</p><input class="i hx-link" readonly id="ofLink" value="${esc(r.link)}">
        <div class="row" style="gap:8px;margin-top:10px;flex-wrap:wrap"><button class="btn ghost" id="ofCopy">${L('انسخ', 'Copy')}</button>${r.message && r.message.whatsapp ? `<a class="btn good" target="_blank" rel="noopener" data-wa="${r.message.id}" href="${esc(r.message.whatsapp)}">${L('ابعته على واتساب', 'Send on WhatsApp')}</a>` : ''}</div>
        <p style="margin-top:10px">${L('الإيميل', 'Email')}: ${hxChip(HX_MST, r.message ? r.message.status : 'no_email')}</p>`, foot: `<button class="btn pri" data-x>${L('تمام', 'Done')}</button>` });
      hxWaLog(d);
      $('#ofCopy', d).onclick = async () => { const i = $('#ofLink', d); try { await navigator.clipboard.writeText(i.value); } catch (x) { i.select(); } toast(L('اللينك اتنسخ', 'Link copied')); };
      again();
    });
  });
}

/* ---------- the letter as sent or as accepted, for printing ---------- */
async function hiringLetterPage(el, id) {
  const j = await get('offerLetter', { id });
  el.innerHTML = `<div class="row no-print" style="gap:8px;margin-bottom:12px;flex-wrap:wrap"><a class="btn ghost" href="#/hiring/c/${j.candidate.id}">← ${t('back')}</a><button class="btn pri" id="pr">${L('اطبع', 'Print')}</button>${hxChip(HX_LST, j.letter.status)}</div>
    ${j.frozen ? `<p class="muted small no-print">${L('دي النسخة المجمدة اللي المرشح وافق عليها بالظبط. البصمة', 'This is the frozen copy exactly as the candidate accepted it. Fingerprint')} <span class="num" dir="ltr" style="overflow-wrap:anywhere">${esc(j.frozen_hash || '')}</span></p>` : ''}
    <div id="printArea"><div class="hx-print"><div class="row sb" style="border-bottom:3px solid #1b3a8c;padding-bottom:10px;margin-bottom:14px"><img src="assets/brand/logo.png" alt="Shiply" style="height:38px"><span class="num small">${esc((j.letter.sent_at || '').slice(0, 10))}</span></div>${cleanHTML(j.html)}</div></div>`;
  $('#pr', el).onclick = () => window.print();
}

/* ---------- My interviews ---------- */
App.pages.interviews = async (el) => {
  setTitle(t('m_interviews'));
  const j = await get('myInterviews'); const again = () => App.pages.interviews(el);
  const coming = j.interviews.filter(i => !i.past && i.status === 'scheduled'), done = j.interviews.filter(i => i.past || i.status !== 'scheduled').reverse();
  const card = i => `<div class="card hx-iv ${i.status === 'cancelled' ? 'off' : ''}" style="margin-bottom:10px">
    <div class="row sb" style="flex-wrap:wrap;gap:6px"><div><div class="t">${esc(L(i.name_ar, i.name))}</div><div class="s">${esc(L(i.title_ar, i.title))}</div></div><div>${i.status === 'cancelled' ? `<span class="chip sm bad">${L('اتلغت', 'Cancelled')}</span>` : i.past ? (i.gave_feedback ? `<span class="chip sm good">${L('اديت درجتك', 'Score given')} ★ <span class="num">${i.my_score}</span></span>` : `<span class="chip sm warn">${L('محتاجين درجتك', 'Your score is needed')}</span>`) : `<span class="chip sm info">${L('جاية', 'Coming')}</span>`}</div></div>
    <div class="s" style="margin-top:6px">${hxWhen(i.starts_at)} · <span class="num">${i.minutes}</span> ${L('دقيقة', 'min')}${i.place ? ' · ' + esc(i.place) : ''}${i.video_link ? ` · <a href="${esc(i.video_link)}" target="_blank" rel="noopener" dir="ltr">${L('لينك الفيديو', 'Video link')}</a>` : ''}</div>
    <div class="s">${L('معاك', 'With you')}: ${i.interviewers.map(p => esc(nm(p))).join(App.lang === 'en' ? ', ' : '، ')}</div>
    ${i.cancel_reason ? `<div class="s">${L('السبب', 'Reason')}: ${esc(i.cancel_reason)}</div>` : ''}
    <div class="hx-acts">${i.has_cv && i.status !== 'cancelled' ? `<a class="btn sm ghost" target="_blank" href="api/?a=candidateFile&id=${i.candidate_id}">${L('السيرة الذاتية', 'CV')}</a>` : ''}${i.past && i.status !== 'cancelled' ? `<button class="btn sm ${i.gave_feedback ? 'ghost' : 'pri'}" data-fb="${i.id}">${i.gave_feedback ? L('عدل درجتك', 'Change your score') : L('اكتب درجتك', 'Add your score')}</button>` : ''}</div></div>`;
  el.innerHTML = `<p class="muted small">${L('المقابلات اللي انت فيها. بعد كل مقابلة اكتب درجتك من 1 لـ 5 وملاحظة قصيرة، بتظهر للموارد البشرية ومدير التعيين.', 'The interviews you sit in. After each one, add your score from 1 to 5 and a short note; HR and the hiring manager see it.')}</p>
    <h3>${L('الجاية', 'Coming up')}</h3>${coming.map(card).join('') || `<div class="card muted small" style="margin-bottom:10px">${L('مفيش مقابلات جاية.', 'No interviews coming up.')}</div>`}
    <h3 style="margin-top:16px">${L('اللي فاتت', 'Earlier')}</h3>${done.map(card).join('') || `<div class="card muted small">${L('لسه مفيش.', 'None yet.')}</div>`}`;
  $$('[data-fb]', el).forEach(b => b.onclick = () => {
    const i = j.interviews.find(x => x.id == b.dataset.fb);
    const { el: m, close } = modal({ title: L('درجتك', 'Your score') + ': ' + esc(L(i.name_ar, i.name)), body: `<div class="f">${L('الدرجة', 'Score')}</div><div class="hp-rate" style="margin:6px 0 10px">${[1, 2, 3, 4, 5].map(v => `<label><input type="radio" name="score" value="${v}" ${i.my_score == v ? 'checked' : ''}>${v}</label>`).join('')}</div>
      ${hpArea('body', L('ملاحظتك', 'Your note'), i.my_note || '', 4)}`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
    $('[data-go]', m).onclick = e => { const f = formData(m); hpSend(e.target, 'interviewFeedback', { id: i.id, score: f.score || 0, body: f.body }, () => { close(); toast(L('شكرا! درجتك اتسجلت', 'Thank you, your score is saved')); again(); }); };
  });
};

/* ---------- hiring settings (HR and the CEO) ---------- */
async function hiringSettingsDlg() {
  let j; try { j = await get('recruitSettings'); } catch (e) { return fail(e); }
  const S = j.settings, K = ['received', 'interview', 'offer', 'rejected'];
  const { el: m, close } = modal({ title: L('إعدادات التعيين', 'Hiring settings'), wide: true, body: `<div class="form two">
    ${hpField('offer_days', L('العرض مفتوح كام يوم', 'Days an offer stays open'), 'number', S.offer_days, 'min="1" max="30"')}${hpField('apply_per_ip_hour', L('أقصى طلبات من نفس الجهاز في الساعة', 'Most applications from one device an hour'), 'number', S.apply_per_ip_hour, 'min="1" max="50"')}
    ${hpField('cv_max_mb', L('أقصى حجم للسيرة الذاتية (ميجا)', 'Largest CV (MB)'), 'number', S.cv_max_mb, 'min="1" max="10"')}
    <label class="hp-check full"><input type="checkbox" name="publish_needs_ceo" ${S.publish_needs_ceo ? 'checked' : ''} ${j.can_publish_rule ? '' : 'disabled'}> ${L('الموارد البشرية تطلب والرئيس التنفيذي يوافق قبل ما وظيفة تنزل على صفحة الوظايف (قرار الرئيس التنفيذي)', 'HR asks and the CEO approves before an opening goes on the careers page (a CEO decision)')}</label>
    <div class="full muted small">${L('صفحة الوظايف', 'Careers page')}: <a href="${esc(j.careers_link)}" target="_blank" rel="noopener" dir="ltr">${esc(j.careers_link)}</a>${j.email_ready ? '' : ' · ' + L('الإيميل مش متظبط على السيرفر', 'email is not set up on this server')}</div></div>
    <h3 style="margin-top:14px">${L('نصوص الرسايل للمرشحين', 'Message texts for candidates')} ${S.messages_reviewed ? '' : `<span class="chip sm warn">${L('مسودة، راجعها', 'Draft, please review')}</span>`}</h3>
    <p class="muted small">${L('الكلمات دي بتتبدل لوحدها:', 'These words are filled in:')} <span dir="ltr">{name} {job} {company} {date} {time} {place} {link} {expires}</span></p>
    <div class="hx-msgs">${K.map(k => `<div class="hp-two" style="margin-top:10px"><label class="f">${esc(L(...HX_KIND[k]))} · English<textarea class="i" dir="ltr" data-m="${k}.en">${esc(S.messages[k].en)}</textarea></label><label class="f">${esc(L(...HX_KIND[k]))} · عربي<textarea class="i" dir="rtl" data-m="${k}.ar">${esc(S.messages[k].ar)}</textarea></label></div>`).join('')}</div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', m).onclick = e => {
    const f = formData(m), messages = {};
    $$('[data-m]', m).forEach(x => { const [k, l] = x.dataset.m.split('.'); (messages[k] = messages[k] || {})[l] = x.value; });
    const body = { offer_days: f.offer_days, apply_per_ip_hour: f.apply_per_ip_hour, cv_max_mb: f.cv_max_mb, messages };
    if (j.can_publish_rule) body.publish_needs_ceo = f.publish_needs_ceo;
    hpSend(e.target, 'recruitSettingsSave', body, () => { close(); toast(L('اتحفظ', 'Saved')); });
  };
}
