/* People of Shiply · contact details: the card on a person's file (mobiles, WhatsApp, personal and work email, company phone,
   emergency contacts), the edit dialogs, HR's "Contacts missing" page and the company directory under the org chart. */
(function () {
  const css = `
  .ct-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:4px 16px}
  .ct-grid .k{font-size:12px;color:var(--muted)}.ct-grid .v{overflow-wrap:anywhere;margin-bottom:6px}
  .ct-em{border:1px solid var(--line,#e6e8ef);border-radius:10px;padding:8px 10px;margin-top:8px;display:flex;gap:8px;align-items:flex-start}
  .ct-em .grow{flex:1;min-width:0;overflow-wrap:anywhere}
  .ct-dir{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px}
  .ct-dir .p{border:1px solid var(--line,#e6e8ef);border-radius:10px;padding:10px;overflow-wrap:anywhere}
  @media (max-width:640px){.ct-grid{grid-template-columns:1fr}}`;
  const st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
  Object.assign(ERR, {
    bad_phone2: ['الموبايل التاني مش مظبوط', 'Please check the second mobile'], bad_personal_email: ['الإيميل الشخصي مش مظبوط', 'Please check the personal email'],
    bad_whatsapp: ['اكتب رقم الواتساب', 'Please add the WhatsApp number'], bad_company_phone: ['رقم الشركة مش مظبوط', 'Please check the company number'],
    bad_relation: ['اختار صلة القرابة', 'Choose the relation'], missing_phone: ['اكتب رقم الموبايل', 'Please add a phone number'], too_many_contacts: ['أقصى حاجة 3 أرقام طوارئ', 'Up to 3 emergency contacts'],
    bad_phone: ['رقم الموبايل مش مظبوط (موبايل مصري زي 01012345678)', 'Please check the mobile (an Egyptian mobile like 01012345678)'],
    bad_mail_local: ['الجزء الأول من الإيميل حروف إنجليزي ونقط بس، من غير أرقام', 'The first part may only have English letters and dots, no numbers'],
    mail_taken: ['الإيميل ده مستخدم، اختار غيره', 'That address is already taken, please choose another'], has_work_email: ['الزميل عنده إيميل شغل خلاص', 'They already have a work email'],
    mailcow_off: ['سيرفر الإيميل لسه مش متوصل بالنظام. مفيش حاجة اتحفظت، جرب تاني بعدين.', 'The mail server is not connected to the system yet. Nothing was saved; try again later.'],
    mailcow_unreachable: ['سيرفر الإيميل مردش. مفيش حاجة اتحفظت، جرب تاني بعد شوية.', 'The mail server did not answer. Nothing was saved; please try again in a little while.'],
    mailcow_refused: ['سيرفر الإيميل رفض الطلب. مفيش حاجة اتحفظت، كلم مسؤول السيستم.', 'The mail server refused it. Nothing was saved; please ask the system admin.'],
  });
  if (typeof CHG_FIELD === 'object') Object.assign(CHG_FIELD, { mobile2: ['الموبايل التاني', 'Second mobile'], personal_email: ['الإيميل الشخصي', 'Personal email'], whatsapp: ['واتساب', 'WhatsApp'],
    company_phone: ['رقم الشركة', 'Company phone'], emergency: ['رقم طوارئ', 'Emergency contact'], email: ['إيميل الشغل', 'Work email'] });
})();

const REL = { father: ['الأب', 'Father'], mother: ['الأم', 'Mother'], spouse: ['الزوج أو الزوجة', 'Spouse'], brother: ['الأخ', 'Brother'], sister: ['الأخت', 'Sister'], son: ['الابن', 'Son'], daughter: ['البنت', 'Daughter'], friend: ['صديق', 'Friend'], other: ['حد تاني', 'Other'] };
const telA = n => n ? `<a class="num" dir="ltr" href="tel:${esc(n)}">${esc(n)}</a>` : '';

/* ---------- the card on a person's file ---------- */
async function contactsCardInto(box, e, self) {
  if (!box) return;
  const j = await get('contacts', { employee_id: e.id }); const c = j.contacts;
  const row = (k, v) => v ? `<div><div class="k">${k}</div><div class="v">${v}</div></div>` : '';
  const cp = c.company_phone ? `${telA(c.company_phone.number)} <span class="muted small">${c.company_phone.source === 'custody' ? L('من العهدة', 'from custody') + (c.company_phone.tag ? ' ' + esc(c.company_phone.tag) : '') : L('مكتوب يدوي', 'typed by HR')}</span>` : '';
  const miss = c.missing && (c.missing.mobile || c.missing.emergency) ? `<div class="note warn" style="margin:8px 0">${[c.missing.mobile ? L('مفيش موبايل', 'No mobile yet') : '', c.missing.emergency ? L('مفيش رقم طوارئ', 'No emergency contact yet') : ''].filter(Boolean).join(' · ')}${c.is_self ? '. ' + L('ضيفهم من فضلك علشان نقدر نوصلك.', 'Please add them so we can reach you.') : ''}</div>` : '';
  box.innerHTML = `<div class="row sb" style="flex-wrap:wrap;gap:8px"><h3 style="margin:0">${L('بيانات التواصل', 'Contact details')}</h3>${c.can_edit ? `<button class="btn ghost sm" id="ctEdit">${t('edit')}</button>` : ''}</div>${miss}
    ${c.duplicates && c.duplicates.length ? `<div class="note warn" style="margin:8px 0">${L('نفس الموبايل متسجل لـ', 'The same mobile is on file for')} <b class="num">${esc(c.duplicates.join(', '))}</b></div>` : ''}
    <div class="ct-grid" style="margin-top:8px">${row(L('إيميل الشغل', 'Work email'), c.work_email ? `<span dir="ltr">${esc(c.work_email)}</span>` : '')}${row(L('موبايل الشركة', 'Company phone'), cp || (['hr', 'ceo', 'admin'].includes(App.me.role) && !c.is_self && e.status !== 'left' ? `<span class="muted small">${L('مفيش لسه', 'None yet')} · <a href="#/assets/emp/${e.id}">${L('سلّم موبايل أو خط من العهدة', 'Hand over a phone or SIM in Custody')}</a></span>` : ''))}
      ${row(L('الموبايل الأساسي', 'Primary mobile'), telA(c.mobile))}${row(L('الموبايل التاني', 'Second mobile'), telA(c.mobile2))}
      ${row(L('واتساب', 'WhatsApp'), c.whatsapp ? telA(c.whatsapp) + (c.whatsapp_same ? ` <span class="muted small">${L('نفس الأساسي', 'same as primary')}</span>` : '') : '')}${row(L('الإيميل الشخصي', 'Personal email'), c.personal_email ? `<span dir="ltr">${esc(c.personal_email)}</span>` : '')}
      ${row(L('العنوان', 'Address'), esc(c.address || ''))}</div>
    ${c.pending_email ? `<div class="note warn" style="margin-top:6px">${L('إيميل الشغل الجديد', 'New work email')} <b dir="ltr">${esc(c.pending_email)}</b> ${L('مستني تأكيد الموارد البشرية', 'is waiting for HR to confirm it')}</div>` : ''}
    ${c.emergency ? `<h4 style="margin:14px 0 0">${L('في الطوارئ نكلم', 'In an emergency, call')}</h4>${c.emergency.map(x => `<div class="ct-em" data-em="${x.id}"><div class="grow"><b>${esc(x.name)}</b> <span class="muted small">${esc(L(...(REL[x.relation] || [x.relation, x.relation])))}</span> ${x.is_primary ? `<span class="chip sm good">${L('الأساسي', 'Primary')}</span>` : `<span class="chip sm">${L('احتياطي', 'Secondary')}</span>`}
        <div class="small">${telA(x.phone)}${x.phone2 ? ' · ' + telA(x.phone2) : ''}</div>${x.notes ? `<div class="muted small">${esc(x.notes)}</div>` : ''}</div>
        ${c.can_edit ? `<div class="hp-acts"><button class="btn sm ghost" data-eme="${x.id}">${t('edit')}</button><button class="btn sm ghost" data-emd="${x.id}">${t('del')}</button></div>` : ''}</div>`).join('') || `<div class="muted small">${L('مفيش لسه', 'None yet')}</div>`}
      ${c.can_edit && c.emergency.length < j.max ? `<button class="btn ghost sm" id="emAdd" style="margin-top:8px">${L('ضيف رقم طوارئ', 'Add an emergency contact')}</button>` : ''}` : ''}`;
  const again = () => contactsCardInto(box, e, self);
  if (!c.work_email && !c.is_self && ['hr', 'ceo'].includes(App.me.role) && e.status !== 'left' && e.role !== 'legal') {
    const wb = document.createElement('div'); wb.id = 'workEmailBox'; wb.style.marginTop = '14px'; box.appendChild(wb); workEmailCard(wb, e.id, null, again).catch(() => wb.remove());
  }
  $('#ctEdit', box) && ($('#ctEdit', box).onclick = () => contactsDialog(e, c, again));
  $('#emAdd', box) && ($('#emAdd', box).onclick = () => emergencyDialog(e, {}, again));
  $$('[data-eme]', box).forEach(b => b.onclick = () => emergencyDialog(e, c.emergency.find(x => x.id == b.dataset.eme), again));
  $$('[data-emd]', box).forEach(b => b.onclick = async () => { if (!await confirmBox(L('تمسح الرقم ده؟', 'Remove this contact?'))) return; try { await api('emergencyDelete', { id: +b.dataset.emd }); toast(L('اتمسح', 'Removed')); again(); } catch (er) { fail(er); } });
}
function contactsDialog(e, c, done) {
  const { el, close } = modal({ title: L('بيانات التواصل', 'Contact details') + (c.is_self ? '' : ' · ' + esc(nm(e))), wide: true, body: `<div class="form two">
    <label class="f">${L('الموبايل الأساسي', 'Primary mobile')}<input class="i num" dir="ltr" inputmode="tel" name="mobile" value="${esc(c.mobile || '')}" placeholder="01012345678"></label>
    <label class="f">${L('موبايل تاني (اختياري)', 'Second mobile (optional)')}<input class="i num" dir="ltr" inputmode="tel" name="mobile2" value="${esc(c.mobile2 || '')}"></label>
    <label class="check full"><input type="checkbox" name="whatsapp_same" ${c.whatsapp_same !== false ? 'checked' : ''}> ${L('الواتساب على نفس الموبايل الأساسي', 'WhatsApp is on the primary mobile')}</label>
    <label class="f" id="waBox">${L('رقم الواتساب', 'WhatsApp number')}<input class="i num" dir="ltr" inputmode="tel" name="whatsapp" value="${esc(c.whatsapp_same === false ? c.whatsapp || '' : '')}"></label>
    <label class="f">${L('الإيميل الشخصي', 'Personal email')}<input class="i" dir="ltr" type="email" name="personal_email" value="${esc(c.personal_email || '')}"></label>
    ${workEmailField(c.pending_email || c.work_email)}
    <label class="f full">${L('العنوان', 'Address')}<textarea class="i" name="address" rows="2">${esc(c.address || '')}</textarea></label>
    <p class="muted small full" style="margin:0">${c.is_self ? L('الموبايل والعنوان بيتغيروا على طول. إيميل الشغل الجديد بيستنى تأكيد الموارد البشرية لأن الإشعارات بتروح عليه. أرقامك الشخصية بتشوفها انت والموارد البشرية والرئيس التنفيذي بس.', 'Mobiles and address change right away. A new work email waits for HR, because notices go there. Only you, HR and the CEO see your personal numbers.') : L('كل تغيير بيتسجل في سجل التغييرات.', 'Every change is kept in the change log.')}</p></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  const wa = () => { $('#waBox', el).hidden = $('[name=whatsapp_same]', el).checked; }; $('[name=whatsapp_same]', el).onchange = wa; wa();
  wireWorkEmail(el, e.id);
  $('[data-go]', el).onclick = async ev => {
    if (!workEmailOk(el)) return;
    const f = formData(el); if (f.whatsapp_same) delete f.whatsapp; delete f.email_local;
    busy(ev.target, true);
    try { const r = await api('contactsSave', { employee_id: e.id, contacts: f }); close();
      toast(r.pending_email ? L('اتحفظ. إيميل الشغل الجديد مستني تأكيد الموارد البشرية', 'Saved. The new work email is waiting for HR') : r.duplicates && r.duplicates.length ? L('اتحفظ. نفس الموبايل متسجل لـ ', 'Saved. The same mobile is on file for ') + r.duplicates.join(', ') : r.changed.length ? L('اتحفظ', 'Saved') : L('مفيش تغيير', 'Nothing changed'));
      done && done(); }
    catch (er) { fail(er); busy(ev.target, false); }
  };
}
function emergencyDialog(e, x, done) {
  const { el, close } = modal({ title: x.id ? L('تعديل رقم طوارئ', 'Edit emergency contact') : L('رقم طوارئ', 'Emergency contact'), body: `<div class="form">
    <label class="f">${L('الاسم', 'Name')}<input class="i" name="name" value="${esc(x.name || '')}"></label>
    <label class="f">${L('صلة القرابة', 'Relation')}<select class="i" name="relation">${Object.keys(REL).map(k => `<option value="${k}" ${x.relation === k ? 'selected' : ''}>${esc(L(...REL[k]))}</option>`).join('')}</select></label>
    <div class="form two"><label class="f">${L('الموبايل', 'Phone')}<input class="i num" dir="ltr" inputmode="tel" name="phone" value="${esc(x.phone || '')}"></label>
    <label class="f">${L('رقم تاني (اختياري)', 'Second phone (optional)')}<input class="i num" dir="ltr" inputmode="tel" name="phone2" value="${esc(x.phone2 || '')}"></label></div>
    <label class="check"><input type="checkbox" name="is_primary" ${x.is_primary || !x.id ? 'checked' : ''}> ${L('ده الرقم الأساسي اللي نكلمه الأول', 'This is the first one to call (primary)')}</label>
    <label class="f">${L('ملاحظة (اختياري)', 'Note (optional)')}<input class="i" name="notes" value="${esc(x.notes || '')}"></label></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  $('[data-go]', el).onclick = ev => hpSend(ev.target, 'emergencySave', { employee_id: e.id, id: x.id || 0, ...formData(el) }, () => { close(); toast(L('اتحفظ', 'Saved')); done && done(); });
}

/* ---------- the work email: short recommended addresses, HR presses Create email ---------- */
async function workEmailCard(box, empId, pre, done) {
  const j = pre || await get('mailboxSuggest', { employee_id: empId });
  if (j.has_email) { box.innerHTML = ''; return; }
  const setNeed = async (btn, need) => { busy(btn, true); try { await api('mailboxNeed', { employee_id: empId, need }); workEmailCard(box, empId, null, done); } catch (er) { fail(er); busy(btn, false); } };
  if (j.not_needed) {
    box.innerHTML = `<h4 style="margin:0 0 4px">${L('إيميل الشغل', 'Work email')}</h4><p class="muted small" style="margin:0 0 6px">${L('مش محتاج إيميل شغل، فمفيش صندوق مدفوع متاخد له.', 'Does not need a work email, so no paid mailbox is used.')}</p>
      <button class="btn ghost sm" data-weneed>${L('اديله إيميل شغل', 'Give a work email after all')}</button>`;
    $('[data-weneed]', box).onclick = ev => setNeed(ev.target, 1);
    return;
  }
  const d = esc(j.domain), sg = j.suggestions || [];
  box.innerHTML = `<h4 style="margin:0 0 4px">${L('إيميل الشغل', 'Work email')}</h4>
    ${j.enabled ? '' : `<div class="note warn" style="margin:6px 0">${L('سيرفر الإيميل لسه مش متوصل بالنظام، فالإيميل مش هيتعمل دلوقتي. تقدر تختار وتدوس تاني بعدين.', 'The mail server is not connected to the system yet, so the mailbox cannot be made now. You can choose and press again later.')}</div>`}
    <p class="muted small" style="margin:0 0 6px">${L('اختار عنوان من المقترحات أو اكتب واحد. حروف إنجليزي ونقط بس.', 'Choose one of the suggestions or type your own. English letters and dots only.')}</p>
    <div class="stack">${sg.map((l, i) => `<label class="check"><input type="radio" name="we_pick" value="${esc(l)}" ${i ? '' : 'checked'}> <span dir="ltr">${esc(l)}@${d}</span></label>`).join('')}
      <label class="check"><input type="radio" name="we_pick" value="" ${sg.length ? '' : 'checked'}> ${L('عنوان تاني:', 'Another one:')} <input class="i" dir="ltr" name="we_local" style="max-width:200px;display:inline-block" placeholder="name"> <span dir="ltr" class="muted" style="white-space:nowrap">@${d}</span></label></div>
    <div class="row" style="gap:8px;flex-wrap:wrap;margin-top:8px"><button class="btn pri sm" data-wec>${L('اعمل الإيميل', 'Create email')}</button><button class="btn ghost sm" data-wenot>${L('مش محتاج إيميل شغل', 'Does not need a work email')}</button></div><div data-weout></div>`;
  $('[data-wenot]', box).onclick = ev => setNeed(ev.target, 0);
  $('[name=we_local]', box).oninput = () => { const o = $('[name=we_pick][value=""]', box); if (o) o.checked = true; };
  $('[data-wec]', box).onclick = async ev => {
    const pick = ($('[name=we_pick]:checked', box) || {}).value || '', local = (pick || $('[name=we_local]', box).value).trim().toLowerCase();
    if (!/^[a-z]+(\.[a-z]+)*$/.test(local)) { toast(errMsg('bad_mail_local'), true); return; }
    busy(ev.target, true);
    try {
      const r = await api('mailboxCreate', { employee_id: empId, local });
      box.innerHTML = `<h4 style="margin:0 0 4px">${L('إيميل الشغل اتعمل', 'Work email created')}</h4><p><b dir="ltr">${esc(r.address)}</b></p>
        <p class="small">${L('الرقم السري المؤقت (بيظهر مرة واحدة بس، مش متسجل في أي مكان). أول دخول هيطلب منه يغيره:', 'Temporary password (shown once only, not kept anywhere). The first sign in asks them to change it:')}</p>
        <div class="row" style="gap:8px;flex-wrap:wrap"><input class="i num" dir="ltr" readonly data-wepw value="${esc(r.password)}" style="max-width:240px;font-weight:700"><button class="btn ghost sm" data-wecp>${L('انسخ', 'Copy')}</button></div>`;
      $('[data-wecp]', box).onclick = async () => { const i = $('[data-wepw]', box); try { await navigator.clipboard.writeText(i.value); } catch (x) { i.select(); document.execCommand && document.execCommand('copy'); } toast(L('اتنسخ. ابعته له في رسالة خاصة.', 'Copied. Send it to them in a private message.')); };
    } catch (er) { fail(er); busy(ev.target, false); }
  };
}

/* ---------- HR: contacts missing and shared mobiles ---------- */
App.pages.contacts = async el => {
  setTitle(L('بيانات تواصل ناقصة', 'Contacts missing'));
  if (!['hr', 'ceo'].includes(App.me.role)) { el.innerHTML = `<div class="card empty">${errMsg('not_allowed')}</div>`; return; }
  const j = await get('contactsMissing');
  const mm = await get('mailboxMissing').catch(() => null);
  el.innerHTML = `<div class="card" style="margin-bottom:14px"><h3>${L('ناقصهم موبايل أو رقم طوارئ', 'No mobile or no emergency contact')} <span class="chip num">${j.missing.length}</span></h3>
      <p class="muted small" style="margin:0 0 6px">${L('كل واحد بيقدر يضيفهم من ملفي، وأول أسبوع بيفكر الزملاء الجداد. تقدر كمان تضيفهم من ملف الزميل.', 'Everyone can add these from My file, and the first week list reminds new joiners. You can also add them on the person\'s file.')}</p>
      ${j.missing.map(p => `<div class="li"><div class="grow"><a href="#/people/${p.id}"><b>${esc(nm(p))}</b></a> <span class="muted small num">${esc(p.code)}</span><div class="muted small">${esc(p.title || '')}</div></div>
        ${p.no_mobile ? `<span class="chip sm warn">${L('مفيش موبايل', 'No mobile')}</span>` : ''}${p.no_emergency ? `<span class="chip sm warn">${L('مفيش رقم طوارئ', 'No emergency contact')}</span>` : ''}</div>`).join('') || `<div class="muted small">${L('الكل كامل. تمام!', 'Everyone is complete. Lovely!')}</div>`}</div>
    <div class="card"><h3>${L('نفس الموبايل لأكتر من زميل', 'Same mobile on more than one person')}</h3>
      ${j.shared.map(s => `<div class="li"><div class="grow"><span class="num" dir="ltr">${esc(s.mobile)}</span><div class="small">${s.people.map(p => `<a href="#/people/${p.id}">${esc(nm(p))}</a> <span class="num">${esc(p.code)}</span>`).join(' · ')}</div></div></div>`).join('') || `<div class="muted small">${L('مفيش تكرار', 'No duplicates')}</div>`}</div>`
    + (mm ? `<div class="card" style="margin-top:14px" id="noWorkEmail"><h3>${L('لسه ملهمش إيميل شغل', 'No work email yet')} <span class="chip num">${mm.people.length}</span></h3>
      <p class="muted small" style="margin:0 0 6px">${L('افتح ملف الزميل واختار إيميل ودوس اعمل الإيميل. اللي مش محتاج إيميل، دوس "مش محتاج إيميل شغل" في ملفه ومش هيظهر هنا.', 'Open the person\'s file, choose an address and press Create email. For someone who does not need one, press "Does not need a work email" on their file and they leave this list.')}${mm.enabled ? '' : ' ' + L('سيرفر الإيميل لسه مش متوصل.', 'The mail server is not connected yet.')}</p>
      ${mm.people.map(p => `<div class="li"><div class="grow"><a href="#/people/${p.id}"><b>${esc(nm(p))}</b></a> <span class="muted small num">${esc(p.code)}</span><div class="muted small">${esc(p.title || '')}</div></div></div>`).join('') || `<div class="muted small">${L('الكل عنده إيميل', 'Everyone has one')}</div>`}</div>` : '');
};

/* ---------- the company directory under the org chart: work email and company phone ---------- */
{
  const org = App.pages.org;
  App.pages.org = async (el, arg) => {
    await org(el, arg);
    const j = await get('directory').catch(() => null); if (!j) return;
    const box = document.createElement('div'); box.className = 'card'; box.id = 'directory'; box.style.marginTop = '14px';
    box.innerHTML = `<div class="row sb" style="flex-wrap:wrap;gap:8px;margin-bottom:10px"><h3 style="margin:0">${L('دليل التواصل', 'Company directory')}</h3><input class="i" id="dirQ" style="max-width:260px" placeholder="${t('search')}"></div>
      <div class="ct-dir">${j.people.map(p => `<div class="p" data-q="${esc([p.name, p.name_ar, p.code, p.title, p.dept, p.dept_ar, p.work_email, p.company_phone].join(' ').toLowerCase())}"><b>${esc(nm(p))}</b> <span class="muted small num">${esc(p.code)}</span>
        <div class="muted small">${esc(p.title || '')}${p.dept ? ' · ' + esc(L(p.dept_ar, p.dept) || '') : ''}</div>
        ${p.work_email ? `<div class="small"><a dir="ltr" href="mailto:${esc(p.work_email)}">${esc(p.work_email)}</a></div>` : ''}${p.company_phone ? `<div class="small">${telA(p.company_phone)}</div>` : ''}</div>`).join('')}</div>`;
    el.appendChild(box);
    $('#dirQ', box).oninput = ev => { const q = ev.target.value.trim().toLowerCase(); $$('[data-q]', box).forEach(x => x.hidden = q && !x.dataset.q.includes(q)); };
  };
}

/* Work email: only the first part is typed, the domain is fixed, and the field says at once whether the address is free. */
App.mailDomain = App.mailDomain || 'shiply-eg.com';
function workEmailField(value) {
  const v = String(value || '').toLowerCase(), at = v.lastIndexOf('@'), local = at > 0 ? v.slice(0, at) : v, dom = at > 0 ? v.slice(at + 1) : '';
  return `<label class="f we-field" data-orig="${esc(v)}">${L('إيميل الشغل', 'Work email')}
    <span class="we-in" dir="ltr"><input class="i" name="email_local" value="${esc(local)}" autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="name"><span class="we-dom">@${esc(App.mailDomain)}</span></span>
    <span class="small we-st">${dom && dom !== App.mailDomain ? esc(L('الإيميل الحالي ' + v + '، الحفظ هيخليه على ' + App.mailDomain, 'Now ' + v + '; saving moves it to ' + App.mailDomain)) : ''}</span>
    <input type="hidden" name="email" value="${esc(v)}"></label>`;
}
function wireWorkEmail(root, empId) {
  const box = $('.we-field', root); if (!box) return;
  const inp = $('[name=email_local]', box), hid = $('[name=email]', box), st = $('.we-st', box), orig = box.dataset.orig || '';
  let timer = 0, seq = 0;
  const say = (txt, cls) => { st.textContent = txt; st.className = 'small we-st ' + (cls || ''); };
  const run = async () => {
    const local = inp.value.trim().toLowerCase(); const my = ++seq;
    if (!local) { hid.value = ''; box.dataset.bad = ''; say(''); return; }
    hid.value = local + '@' + App.mailDomain;
    if (!/^[a-z]+(\.[a-z]+)*$/.test(local)) { box.dataset.bad = 'format'; say(L('حروف إنجليزي ونقط بس، من غير أرقام أو مسافات', 'English letters and dots only, no numbers or spaces'), 'bad'); return; }
    if (hid.value === orig) { box.dataset.bad = ''; say(L('ده الإيميل الحالي', 'This is the current email'), 'muted'); return; }
    say(L('بنشوف…', 'Checking…'), 'muted');
    try {
      const r = await get('mailboxCheck', { local, employee_id: empId || 0 }); if (my !== seq) return;
      if (r.domain && r.domain !== App.mailDomain) { App.mailDomain = r.domain; $('.we-dom', box).textContent = '@' + r.domain; hid.value = local + '@' + r.domain; }
      if (r.taken) { box.dataset.bad = 'taken'; say(L('متاخد، جرب اسم تاني', 'Taken, try another name') + ': ' + r.address, 'bad'); }
      else { box.dataset.bad = ''; say(L('متاح', 'Available') + ': ' + r.address, 'good'); }
    } catch (er) { if (my === seq) { box.dataset.bad = ''; say(''); } }
  };
  inp.oninput = () => { clearTimeout(timer); timer = setTimeout(run, 300); };
  get('mailboxCheck', { local: '' }).then(r => { if (r && r.domain) { App.mailDomain = r.domain; $('.we-dom', box).textContent = '@' + r.domain; } }).catch(() => {});
}
/** Before saving a form with a work email field: false (and a message) when the address is not usable. */
function workEmailOk(root) {
  const box = $('.we-field', root); if (!box || !box.dataset.bad) return true;
  toast(box.dataset.bad === 'taken' ? L('إيميل الشغل ده متاخد', 'That work email is taken') : L('إيميل الشغل: حروف إنجليزي ونقط بس', 'Work email: English letters and dots only'), 'err'); return false;
}
