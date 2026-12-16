/* People of Shiply · approvals around the edges (delegation, escalation flags, timing), profile self service,
   email notices and the server check page. */
'use strict';

/* ---------- approval card flags ---------- */
function approvalFlags(r) {
  const out = [];
  if (r.on_behalf) out.push(`<span class="chip info">${L('بالنيابة عن', 'On behalf of')} ${esc(nm(r.on_behalf))}</span>`);
  if (r.via && r.via.escalated) out.push(`<span class="chip warn">${L('اتصعد ليك بعد ما المعتمد الأول اتأخر', 'Escalated to you: the first approver did not answer')}</span>`);
  if (r.waiting_since) out.push(`<span class="muted small">${L('مستني من', 'Waiting since')} ${fmtDate(r.waiting_since)}</span>`);
  return out.length ? `<div class="row" style="flex-wrap:wrap;gap:6px;margin-top:8px" data-flags>${out.join('')}</div>` : '';
}

/* ---------- delegation: name someone to approve for you ---------- */
const delegCovers = c => (c || []).map(k => k === 'manager' ? L('طلبات فريقك', 'your team\'s requests') : L('خطوة ', 'the ') + stepLabel(k) + L('', ' step')).join(L(' و', ' and '));
async function delegationBlock(box) {
  if (!box) return;
  const j = await get('delegations');
  const row = (d, mine) => `<div class="li"><div class="grow"><b>${mine ? esc(nm(d.to)) : esc(nm(d.from))}</b> · <span class="num">${fmtDate(d.from_day)} → ${fmtDate(d.to_day)}</span>
      <div class="s">${mine ? L('بيعتمد بدالك', 'Approves for you') : L('انت بتعتمد بداله', 'You approve for them')}: ${delegCovers(d.covers)}${d.note ? ' · ' + esc(d.note) : ''}</div></div>
      ${d.active ? `<span class="chip good">${L('شغال', 'Active')}</span>` : `<span class="chip">${L('جاي', 'Upcoming')}</span>`}${mine ? `<button class="btn bad sm" data-dcancel="${d.id}">${t('cancel')}</button>` : ''}</div>`;
  box.innerHTML = `<div class="card"><div class="row sb" style="flex-wrap:wrap;gap:8px"><div><h3 style="margin:0">${L('مسافر أو في إجازة؟', 'Away or on leave?')}</h3>
      <div class="muted small">${L('اختار حد يعتمد الطلبات بدالك في فترة معينة. محدش بيعتمد طلبه هو، وخطوات الموارد البشرية والمالية والرئيس التنفيذي بتروح بس لحد من نفس الدور أو للرئيس التنفيذي.', 'Name someone to approve for you for a date range. Nobody ever approves their own request, and HR, finance and CEO steps only go to someone with the same role or to the CEO.')}</div></div>
      <button class="btn ghost" id="delegNew">${L('فوّض حد', 'Name a delegate')}</button></div>
    ${j.mine.length ? `<div style="margin-top:10px">${j.mine.map(d => row(d, true)).join('')}</div>` : ''}
    ${j.to_me.length ? `<div style="margin-top:10px">${j.to_me.map(d => row(d, false)).join('')}</div>` : ''}</div>`;
  $('#delegNew', box).onclick = () => delegationDialog(() => delegationBlock(box));
  $$('[data-dcancel]', box).forEach(b => b.onclick = async () => { if (!await confirmBox(L('تلغي التفويض؟', 'Cancel this delegation?'))) return; try { await api('delegationCancel', { id: b.dataset.dcancel }); delegationBlock(box); App.go(); } catch (e) { fail(e); } });
}
async function delegationDialog(done) {
  const org = (await get('org')).people.filter(p => p.id != App.me.id);
  const { el, close } = modal({ title: L('فوّض حد يعتمد بدالك', 'Name a delegate'), body: `<div class="form">
      <label class="f">${L('مين', 'Who')}<select class="i" name="delegate_id">${org.map(p => `<option value="${p.id}">${esc(nm(p))} · ${esc(p.code)}${p.title ? ' · ' + esc(p.title) : ''}</option>`).join('')}</select></label>
      <div class="form two"><label class="f">${L('من', 'From')}<input class="i" type="date" name="from_day" value="${todayISO()}"></label><label class="f">${L('إلى', 'To')}<input class="i" type="date" name="to_day" value="${todayISO()}"></label></div>
      <label class="f">${L('ملاحظة', 'Note')}<input class="i" name="note" placeholder="${L('مثلا: في إجازة سنوية', 'e.g. on annual leave')}"></label>
      <p class="muted small" style="margin:0">${L('كل موافقة بتتسجل باسمه وبالنيابة عنك.', 'Every decision is recorded under their name, on your behalf.')}</p></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', el).onclick = async ev => { busy(ev.target, true); try { await api('delegationSave', formData(el)); close(); toast(L('اتحفظ', 'Saved')); done && done(); } catch (e) { fail(e); busy(ev.target, false); } };
}

/* ---------- settings: approval timing ---------- */
async function approvalRulesCard(box) {
  const r = (await get('approvalRules')).rules;
  box.innerHTML = `<div class="card"><h3>${L('الموافقات المتأخرة والمرفقات', 'Late approvals and attachments')}</h3>
    <p class="muted small">${L('أيام عمل. بعد التذكير، الطلب بيتصعد لمدير المعتمد، وبعدين الموارد البشرية، وبعدين الرئيس التنفيذي.', 'Working days. After the reminder the request goes up to the approver\'s manager, then HR, then the CEO.')}</p>
    <div class="form two"><label class="f">${L('تذكير المعتمد بعد', 'Remind the approver after')}<input class="i num" type="number" min="1" name="remind_after_days" value="${r.remind_after_days}"></label>
    <label class="f">${L('تصعيد بعد', 'Escalate after')}<input class="i num" type="number" min="2" name="escalate_after_days" value="${r.escalate_after_days}"></label>
    <label class="f">${L('تقرير طبي للمرضي أكتر من (يوم)', 'Medical note for sick leave longer than (days)')}<input class="i num" type="number" min="0" name="sick_note_after_days" value="${r.sick_note_after_days}"></label></div>
    <p class="muted small">${L('المصروفات لازم يتبعت معاها إيصال دايما.', 'Expense claims always need a receipt.')}</p>
    <button class="btn pri" id="apprSave">${t('save')}</button></div>`;
  $('#apprSave', box).onclick = async () => { const v = formData(box); Object.keys(v).forEach(k => v[k] = +v[k]); try { await api('approvalRulesSave', v); toast(L('اتحفظ', 'Saved')); } catch (e) { fail(e); } };
}

/* ---------- my file: contact details, email notices, change log ---------- */
function profileDialog(e, done) {
  const { el, close } = modal({ title: L('بيانات التواصل', 'My contact details'), body: `<div class="form">
      <label class="f">${L('الموبايل', 'Mobile')}<input class="i num" dir="ltr" inputmode="tel" name="mobile" value="${esc(e.mobile || '')}"></label>
      <label class="f">${L('العنوان', 'Address')}<textarea class="i" name="address">${esc(e.address || '')}</textarea></label>
      <label class="f">${L('حد نكلمه في الطوارئ (الاسم والموبايل)', 'Emergency contact (name and mobile)')}<input class="i" name="emergency_contact" value="${esc(e.emergency_contact || '')}"></label>
      <label class="f">${L('الإيميل', 'Email')}<input class="i" dir="ltr" type="email" name="email" value="${esc(e.email || '')}"></label>
      <p class="muted small" style="margin:0">${L('الموبايل والعنوان ورقم الطوارئ بيتغيروا على طول. الإيميل الجديد بيستنى تأكيد الموارد البشرية لأن الإشعارات بتروح عليه.', 'Mobile, address and emergency contact change right away. A new email waits for HR to confirm it, because notifications go there.')}</p></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', el).onclick = async ev => {
    busy(ev.target, true);
    try { const r = await api('profileSave', { profile: formData(el) }); close(); toast(r.changed.includes('email') ? L('اتحفظ. الإيميل الجديد مستني تأكيد الموارد البشرية', 'Saved. The new email is waiting for HR to confirm it') : r.changed.length ? L('اتحفظ', 'Saved') : L('مفيش تغيير', 'Nothing changed')); done && done(); }
    catch (er) { fail(er); busy(ev.target, false); }
  };
}
const CHG_FIELD = { mobile: ['الموبايل', 'Mobile'], address: ['العنوان', 'Address'], emergency_contact: ['الطوارئ', 'Emergency contact'], email: ['الإيميل', 'Email'] };
const CHG_ST = { applied: ['good', 'اتغير', 'Changed'], pending: ['warn', 'مستني تأكيد', 'Waiting for HR'], confirmed: ['good', 'اتأكد', 'Confirmed'], rejected: ['bad', 'اترفض', 'Not confirmed'], replaced: ['', 'اتلغى بطلب أحدث', 'Replaced by a newer one'] };
async function profileExtras(el, e, self, canEdit) {
  const pe = $('#pendingEmail', el), nb = $('#notifBox', el), cb = $('#chgBox', el);
  if (self && nb) {
    const p = await get('notifyPrefs');
    if (p.pending_email && pe) pe.innerHTML = `<div class="note warn" style="margin-top:8px">${L('الإيميل الجديد', 'New email')} <b dir="ltr">${esc(p.pending_email)}</b> ${L('مستني تأكيد الموارد البشرية', 'is waiting for HR to confirm it')}</div>`;
    nb.innerHTML = `<h3>${L('الإشعارات', 'Notifications')}</h3>` + (p.email_available
      ? `<label class="check"><input type="checkbox" id="mailOn" ${p.notify_email ? 'checked' : ''} ${p.email ? '' : 'disabled'}> ${L('ابعتلي الإشعارات المهمة على الإيميل كمان (الموافقات، الطلبات، المستندات، الورق، القضايا، المرتب)', 'Also email me important notifications (approvals, requests, documents, papers, cases, pay)')}</label>
         <div class="muted small" style="margin-top:6px">${p.email ? `${L('على', 'To')} <span dir="ltr">${esc(p.email)}</span>` : L('ضيف إيميلك الأول من تعديل بيانات التواصل', 'Add your email first from Update my contact details')}</div>`
      : `<div class="muted small">${L('الإشعارات بتوصلك هنا في النظام', 'Notifications reach you here in the system')}${App.me && App.me.slack_id ? L(' وعلى Slack', ' and on Slack') : ''}.</div>`);
    const mo = $('#mailOn', nb); if (mo) mo.onchange = async () => { try { await api('notifyPrefsSave', { email: mo.checked ? 1 : 0 }); toast(L('اتحفظ', 'Saved')); } catch (er) { fail(er); mo.checked = !mo.checked; } };
  }
  if (cb) {
    const j = await get('profileChanges', self ? {} : { employee_id: e.id });
    if (!j.changes.length) { cb.innerHTML = `<h3>${L('سجل تغيير البيانات', 'Contact details change log')}</h3><div class="muted small">${L('مفيش تغييرات لسه', 'No changes yet')}</div>`; return; }
    cb.innerHTML = `<h3>${L('سجل تغيير البيانات', 'Contact details change log')}</h3>${j.changes.map(c => { const st = CHG_ST[c.status] || ['', c.status, c.status];
      return `<div class="li"><div class="grow"><b>${L(...(CHG_FIELD[c.field] || [c.field, c.field]))}</b>: <span class="muted"><bdi>${esc(c.old_value || '—')}</bdi></span> → <bdi>${esc(c.new_value || '')}</bdi>
        <div class="s">${fmtDT(c.created_at)}${c.decided_by_name ? ' · ' + esc(c.decided_by_name) : ''}${c.note ? ' · ' + esc(c.note) : ''}</div></div><span class="chip ${st[0]}">${L(st[1], st[2])}</span>
        ${c.status === 'pending' && j.can_decide && (!self || App.me.role === 'ceo') ? `<button class="btn good sm" data-pc="${c.id}" data-ok="1">${L('تأكيد', 'Confirm')}</button><button class="btn bad sm" data-pc="${c.id}" data-ok="0">${t('reject')}</button>` : ''}</div>`; }).join('')}`;
    $$('[data-pc]', cb).forEach(b => b.onclick = async () => {
      let note = ''; if (b.dataset.ok === '0') { note = prompt(L('السبب', 'Reason')) || ''; if (!note) return; }
      try { await api('profileChangeDecide', { id: b.dataset.pc, ok: +b.dataset.ok, note }); toast(L('اتحفظ', 'Saved')); App.go(); } catch (er) { fail(er); }
    });
  }
}

/* ---------- server check (CEO or admin) ---------- */
App.pages.servercheck = async el => {
  setTitle(t('m_servercheck'));
  const j = await get('serverCheck');
  const cls = { ok: 'good', warn: 'warn', bad: 'bad' }, lbl = { ok: ['تمام', 'OK'], warn: ['راجع', 'Check'], bad: ['لازم يتصلح', 'Fix now'] };
  const bad = j.checks.filter(c => c.state === 'bad').length, warn = j.checks.filter(c => c.state === 'warn').length;
  el.innerHTML = `<div class="card" style="margin-bottom:14px"><div class="row sb" style="flex-wrap:wrap;gap:8px"><div><h3 style="margin:0">${bad ? L(`${bad} حاجة لازم تتصلح قبل التشغيل`, `${bad} thing${bad > 1 ? 's' : ''} to fix before going live`) : L('مفيش مشاكل تمنع التشغيل', 'Nothing blocks going live')}</h3>
      <div class="muted small">${L('قاعدة البيانات', 'Database')} ${esc(j.db)} · ${L('نسخة الجداول', 'schema')} <span class="num">${esc(j.schema_v)}</span> · ${fmtDT(j.at)} · ${warn} ${L('للمراجعة', 'to review')}</div>
      <div class="muted small">${L('قيم الإعدادات السرية مبتظهرش هنا أبدا، بس إذا كانت متسجلة ولا لأ.', 'Secret config values are never shown here, only whether they are set.')}</div></div>
      <button class="btn ghost" id="scAgain">${L('افحص تاني', 'Check again')}</button></div></div>
    <div class="card">${j.checks.map(c => `<div class="li" data-check="${esc(c.key)}"><span class="chip ${cls[c.state]}">${L(...lbl[c.state])}</span><div class="grow">${esc(L(c.ar, c.en))}</div><span class="muted small num" dir="ltr">${esc(c.value)}</span></div>`).join('')}</div>`;
  $('#scAgain', el).onclick = () => App.go();
};
