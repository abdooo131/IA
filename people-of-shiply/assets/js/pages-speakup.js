/* People of Shiply · Speak up: raise a concern safely, with your name or without it.
   Anonymous reports keep no link to the person; they follow up with a reference and a private key. */
'use strict';

const SPK_KIND = {
  fraud: ['تلاعب أو غش مالي', 'Fraud or money misuse'], theft: ['سرقة أو عجز', 'Theft or missing cash or goods'], harassment: ['تحرش أو تنمر', 'Harassment or bullying'],
  safety: ['خطر على الأمان', 'A safety risk'], discrimination: ['تمييز أو ظلم', 'Discrimination or unfair treatment'], conflict: ['تضارب مصالح أو رشوة', 'Conflict of interest or bribery'],
  data: ['تسريب بيانات', 'A data or privacy leak'], misconduct: ['مخالفة لسياسة الشركة', 'Breaking a company policy'], other: ['حاجة تانية', 'Something else'],
};
const SPK_ST = { new: ['info', 'وصل', 'Received'], looking: ['warn', 'بنراجعه', 'Being looked into'], closed: ['good', 'اتقفل', 'Closed'] };
const spkChip = s => `<span class="chip ${SPK_ST[s][0]}">${L(SPK_ST[s][1], SPK_ST[s][2])}</span>`;
const spkThread = r => (r.messages || []).map(m => `<div class="li"><span class="ic">${m.who === 'handler' ? '🛡' : '✎'}</span><div class="grow"><div class="t" style="white-space:pre-wrap">${esc(m.body)}</div><div class="s">${m.who === 'handler' ? L('رد', 'Reply') + (m.author ? ' · ' + esc(m.author) : '') : L('معلومة زيادة من صاحب البلاغ', 'More from the reporter')}</div></div><span class="muted small">${esc(m.at)}</span></div>`).join('');

function spkReportCard(r, opts = {}) {
  return `<div class="card" style="margin-bottom:12px"><div class="row sb"><div><b class="num">${esc(r.ref)}</b> · ${esc(L(...SPK_KIND[r.kind] || SPK_KIND.other))}</div>${spkChip(r.status)}</div>
    <div class="muted small" style="margin:4px 0 8px">${fmtDate(r.created_at)}${r.anonymous ? ' · ' + L('من غير اسم', 'Anonymous') : r.reporter ? ' · ' + esc(nm(r.reporter)) : ''}${r.ceo_only ? ' · ' + L('للمدير التنفيذي بس', 'CEO only') : ''}${r.about ? ' · ' + L('بخصوص', 'About') + ': ' + esc(r.about) : ''}${r.happened ? ' · ' + fmtDate(r.happened) : ''}</div>
    <div style="white-space:pre-wrap">${esc(r.body)}</div>
    ${r.outcome ? `<div class="note" style="margin-top:10px"><b>${L('النتيجة', 'Outcome')}:</b> ${esc(r.outcome)}</div>` : ''}
    ${spkThread(r)}${opts.foot || ''}</div>`;
}

App.pages.speakup = async (el, arg) => {
  setTitle(t('m_speakup'));
  const j = await get('speakupMine');
  if (arg === 'inbox' && j.handler) return speakupInbox(el);
  el.innerHTML = `<div style="margin-bottom:12px"><h1 style="margin:0;font-size:24px">${t('m_speakup')}</h1><div class="muted">${L('لو شفت حاجة غلط، قولها. احنا عيلة واحدة وده بيحمينا كلنا.', 'If something is wrong, say it. We are one family and this protects all of us.')}</div></div>
    ${j.handler ? `<a class="btn ghost" href="#/speakup/inbox" style="margin-bottom:12px">${L('البلاغات اللي وصلت', 'Reports received')} →</a>` : ''}
    <div class="grid" style="grid-template-columns:minmax(0,1fr) 340px;align-items:start;gap:14px" id="spkGrid">
    <div class="card"><h3>${L('قول اللي شفته', 'Tell us what you saw')}</h3>
      <div class="form stack" id="spkForm" style="margin-top:10px">
        <label class="f">${L('النوع', 'What kind of concern')}<select class="i" name="kind">${Object.entries(SPK_KIND).map(([k, v]) => `<option value="${k}">${esc(L(...v))}</option>`).join('')}</select></label>
        <label class="f">${L('حصل إيه؟', 'What happened?')}<textarea class="i" name="body" rows="6" placeholder="${L('اكتب اللي حصل، فين وامتى، ومين شافه. كل ما التفاصيل أكتر، كل ما نقدر نساعد أسرع.', 'Write what happened, where and when, and who saw it. The more detail, the faster we can help.')}"></textarea></label>
        <div class="row" style="gap:10px;flex-wrap:wrap"><label class="f" style="flex:1;min-width:200px">${L('بخصوص مين أو إيه (اختياري)', 'About whom or what (optional)')}<input class="i" name="about"></label><label class="f" style="width:180px">${L('امتى (اختياري)', 'When (optional)')}<input class="i" type="date" name="happened"></label></div>
        <label class="check"><input type="checkbox" name="anonymous"> ${L('ابعته من غير اسمي', 'Send it without my name')}</label>
        <label class="check"><input type="checkbox" name="ceo_only"> ${L('للمدير التنفيذي بس', 'Only the CEO may read it')}</label>
        <button class="btn pri" id="spkSend" style="justify-self:start">${L('ابعت', 'Send')}</button></div></div>
    <div class="stack">
      <div class="card"><h3>${L('وعدنا ليك', 'Our promise to you')}</h3>
        <div class="li"><span class="ic">🛡</span><div class="grow small">${L('محدش هيتأذي أو يتعاقب علشان اتكلم بحسن نية. أي انتقام من حد اتكلم هو نفسه مخالفة جسيمة.', 'Nobody is harmed or punished for speaking up in good faith. Getting back at someone who spoke up is itself serious misconduct.')}</div></div>
        <div class="li"><span class="ic">🔒</span><div class="grow small">${L('لو بعته من غير اسمك، النظام مش بيحفظ أي حاجة توصل ليك: لا اسم، لا كود، ولا عنوان IP، والساعة مش بتتسجل.', 'If you send it without your name, the system keeps nothing that leads to you: no name, no code, no IP address, and not even the time of day.')}</div></div>
        <div class="li"><span class="ic">👤</span><div class="grow small">${j.hr_sees ? L('البلاغ بيوصل للمدير التنفيذي والموارد البشرية، إلا لو اخترت "للمدير التنفيذي بس".', 'Reports reach the CEO and HR, unless you choose "Only the CEO may read it".') : L('البلاغ بيوصل للمدير التنفيذي بس.', 'Reports reach the CEO only.')}</div></div></div>
      <div class="card"><h3>${L('تابع بلاغ من غير اسم', 'Follow an anonymous report')}</h3>
        <div class="form stack" style="margin-top:8px"><input class="i num" id="fRef" placeholder="SPK-2026-XXXXXX" dir="ltr"><input class="i num" id="fKey" placeholder="${L('المفتاح السري', 'Private key')}" dir="ltr"><button class="btn ghost" id="fGo">${L('افتح', 'Open')}</button></div><div id="fOut"></div></div>
    </div></div>
    ${j.reports.length ? `<div class="sec"><h2>${L('بلاغاتي باسمي', 'My named reports')}</h2></div>` + j.reports.map(r => spkReportCard(r, { foot: r.status !== 'closed' ? `<div class="row" style="gap:8px;margin-top:10px"><input class="i" data-more="${r.id}" placeholder="${L('ضيف معلومة', 'Add information')}" style="flex:1"><button class="btn ghost sm" data-moresend="${r.id}">${t('save')}</button></div>` : '' })).join('') : ''}`;
  if (innerWidth < 1000) $('#spkGrid').style.gridTemplateColumns = '1fr';
  $('#spkSend').onclick = async ev => {
    const f = formData($('#spkForm'));
    if (!await confirmBox(f.anonymous ? L('هيتبعت من غير اسمك. هيظهرلك رقم ومفتاح مرة واحدة بس، احفظهم علشان تتابع.', 'It goes without your name. You will see a reference and a key once only; keep them to follow up.') : L('هيتبعت باسمك وتقدر تتابعه من هنا.', 'It goes with your name and you can follow it here.'))) return;
    busy(ev.target, true);
    try {
      const r = await api('speakupSend', f);
      if (r.key) {
        const { el: m } = modal({ title: L('اتبعت. احفظ دول', 'Sent. Keep these safe'), body: `<p>${L('دي المرة الوحيدة اللي هتشوفهم فيها. من غيرهم محدش يقدر يوصل للبلاغ، ولا احنا.', 'This is the only time you will see them. Without them nobody can open the report, not even us.')}</p>
          <div class="kv"><div><span>${L('الرقم', 'Reference')}</span><b class="num" dir="ltr">${esc(r.ref)}</b></div><div><span>${L('المفتاح', 'Key')}</span><b class="num" dir="ltr">${esc(r.key)}</b></div></div>`, foot: `<button class="btn pri" data-x>${L('حفظتهم', 'I saved them')}</button>` });
        m.addEventListener('click', e => { if (e.target.matches('[data-x]')) App.go(); });
      } else { toast(L('اتبعت. شكرا إنك اتكلمت', 'Sent. Thank you for speaking up')); App.go(); }
    } catch (e) { fail(e); busy(ev.target, false); }
  };
  const showFollow = r => {
    $('#fOut').innerHTML = spkReportCard(r, { foot: r.status !== 'closed' ? `<div class="row" style="gap:8px;margin-top:10px"><input class="i" id="fMore" placeholder="${L('ضيف معلومة', 'Add information')}" style="flex:1"><button class="btn ghost sm" id="fMoreGo">${t('save')}</button></div>` : '' });
    const b = $('#fMoreGo'); if (b) b.onclick = async () => { try { const x = await api('speakupReply', { ref: $('#fRef').value, key: $('#fKey').value, body: $('#fMore').value }); showFollow(x.report); toast(L('اتضاف', 'Added')); } catch (e) { fail(e); } };
  };
  $('#fGo').onclick = async () => { try { const x = await api('speakupFollow', { ref: $('#fRef').value, key: $('#fKey').value }); showFollow(x.report); } catch (e) { fail(e); } };
  $$('[data-moresend]', el).forEach(b => b.onclick = async () => { try { await api('speakupReply', { id: b.dataset.moresend, body: $(`[data-more="${b.dataset.moresend}"]`).value }); toast(L('اتضاف', 'Added')); App.go(); } catch (e) { fail(e); } });
};

async function speakupInbox(el) {
  setTitle(L('البلاغات اللي وصلت', 'Reports received'));
  let j = await get('speakupInbox');
  const draw = () => {
    el.innerHTML = `<div class="row sb" style="margin-bottom:12px"><a class="btn ghost sm" href="#/speakup">← ${t('back')}</a>
      ${j.is_ceo ? `<label class="check"><input type="checkbox" id="hrSees" ${j.hr_sees ? 'checked' : ''}> ${L('الموارد البشرية تشوف البلاغات كمان (إلا اللي "للمدير التنفيذي بس")', 'HR also receives reports (except "CEO only" ones)')}</label>` : ''}</div>
      <div class="note" style="margin-bottom:12px">${L('اتعامل مع كل بلاغ بسرية. رد على صاحب البلاغ هنا، حتى لو من غير اسم، وما تحاولش تعرف هو مين.', 'Handle every report in confidence. Reply to the reporter here, even an anonymous one, and never try to find out who they are.')}</div>
      ${j.reports.map(r => spkReportCard(r, { foot: `<div class="form stack" style="margin-top:12px;border-top:1px solid var(--line,#E7EAF0);padding-top:12px">
        <textarea class="i" data-msg="${r.id}" rows="2" placeholder="${L('رد على صاحب البلاغ (اختياري)', 'Reply to the reporter (optional)')}"></textarea>
        <div class="row" style="gap:8px;flex-wrap:wrap"><select class="i" data-st="${r.id}" style="width:200px">${Object.entries(SPK_ST).map(([k, v]) => `<option value="${k}" ${r.status === k ? 'selected' : ''}>${L(v[1], v[2])}</option>`).join('')}</select>
        <input class="i" data-out="${r.id}" value="${esc(r.outcome || '')}" placeholder="${L('النتيجة (لازم قبل القفل)', 'Outcome (needed to close)')}" style="flex:1;min-width:200px"><button class="btn pri" data-act="${r.id}">${t('save')}</button></div></div>` })).join('')
      || `<div class="card empty">${L('مفيش بلاغات.', 'No reports.')}</div>`}`;
    $$('[data-act]', el).forEach(b => b.onclick = async () => { const id = b.dataset.act;
      try { j = await api('speakupAct', { id, status: $(`[data-st="${id}"]`).value, outcome: $(`[data-out="${id}"]`).value, message: $(`[data-msg="${id}"]`).value }); toast(L('اتحفظ', 'Saved')); draw(); } catch (e) { fail(e); } });
    const h = $('#hrSees'); if (h) h.onchange = async () => { try { j = await api('speakupSetting', { hr_sees: h.checked ? 1 : 0 }); toast(L('اتحفظ', 'Saved')); draw(); } catch (e) { fail(e); } };
  };
  draw();
}
