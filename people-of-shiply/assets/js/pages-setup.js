/* People of Shiply · the first days of a real company:
   the "Getting started" list (its own page #/start, linked from a slim line above the Home tiles) for the setup account, the CEO and HR (each step ticks itself from real data),
   the welcome message that hands a new person their codes (copy, share, print, Slack, email),
   and links that open the right part of Settings or People. */
'use strict';

/* ---------- getting started ---------- */
async function setupCard(el) {
  let j; try { j = await get('setup'); } catch (e) { return null; }
  if (!j.show) return j;
  const done = j.steps.filter(s => s.done).length;
  const next = j.steps.find(s => !s.done);
  const row = s => `<div class="li su-step${s.done ? ' done' : ''}${next && s.key === next.key ? ' next' : ''}" data-step="${esc(s.key)}">
      <span class="su-tick">${s.done ? '✓' : ''}</span>
      <div class="grow"><div class="t">${s.done ? esc(bi(s.title)) : `<a href="${esc(s.link)}">${esc(bi(s.title))}</a>`}${s.ceo_only && App.me.role !== 'ceo' ? ` <span class="chip">${L('المدير التنفيذي', 'CEO')}</span>` : ''}</div>
        ${s.done ? '' : `<div class="s">${esc(bi(s.help))}</div>`}</div>
      ${s.done ? '' : `<div class="su-act">${s.review ? `<button class="btn ghost sm" data-ok="${esc(s.key)}">✓ ${L('تمام كده', 'Looks right')}</button>` : ''}<a class="btn ${next && s.key === next.key ? 'pri' : 'ghost'} sm" href="${esc(s.link)}">${L('افتح', 'Open')}</a></div>`}</div>`;
  const card = document.createElement('div'); card.className = 'card su-card'; card.id = 'setupCard';
  card.innerHTML = `<div class="row sb" style="flex-wrap:wrap;gap:8px"><div><h3 style="margin:0">${j.setup_account ? L('أهلا بيك! خلينا نجهز النظام', 'Welcome! Let us get the system ready') : L('خطوات البداية', 'Getting started')}</h3>
      <div class="muted small">${j.setup_account
        ? L('الحساب ده للإعداد بس. مهمته الوحيدة إنه يضيف المدير التنفيذي، وبعدها بيتقفل لوحده.', 'This account is only for setting up. Its one job is to add the CEO; then it closes by itself.')
        : L('خطوة خطوة بالترتيب ده، وكل خطوة بتتعلم لوحدها لما تخلص.', 'Step by step, in this order. Each step ticks itself when it is done.')}</div></div>
      <span class="chip navy num">${done}/${j.steps.length}</span></div>
    <div class="su-bar"><i style="width:${Math.round(100 * done / j.steps.length)}%"></i></div>
    ${done ? `<button class="btn ghost sm" id="suDone" style="margin:4px 0">✓ ${L(`${done} خطوة خلصت`, `${done} done`)} ▾</button><div id="suDoneList" class="hidden">${j.steps.filter(s => s.done).map(row).join('')}</div>` : ''}
    <div>${j.steps.filter(s => !s.done).map(row).join('')}</div>
    ${j.setup_account ? '' : `<div style="margin-top:8px"><button class="btn ghost sm" id="suHide">${L('اخفي القايمة دي', 'Hide this list')}</button></div>`}`;
  const hello = $('.hello', el);
  if (hello) hello.after(card); else el.prepend(card);
  $('#suDone', card) && ($('#suDone', card).onclick = () => $('#suDoneList', card).classList.toggle('hidden'));
  $$('[data-ok]', card).forEach(b => b.onclick = async () => { busy(b, true); try { await api('setupMark', { key: b.dataset.ok }); card.remove(); setupCard(el); } catch (e) { fail(e); busy(b, false); } });
  $('#suHide', card) && ($('#suHide', card).onclick = async () => {
    if (!await confirmBox(L('القايمة هتختفي من الرئيسية. الخطوات نفسها لسه موجودة في صفحاتها.', 'The list will disappear from Home. The steps themselves stay on their pages.'), L('اخفيها', 'Hide it'))) return;
    try { await api('setupMark', { dismiss: 1 }); card.remove(); } catch (e) { fail(e); }
  });
  return j;
}
/* ---------- Settings and People open at the right place ---------- */
const SETTINGS_CARDS = { company: ['بيانات الشركة', 'Company'], patterns: ['أنظمة العمل', 'Work patterns'], leave: ['الإجازات', 'Leave'], holidays: ['الإجازات الرسمية', 'Public holidays'], approvals: ['مسارات الموافقة', 'Approval chains'], attendance: ['الحضور', 'Attendance'], loading: ['إدخال الموظفين الحاليين', 'Loading existing staff'], grades: ['الدرجات', 'Grades'] };
{
  const settings = App.pages.settings;
  if (settings) App.pages.settings = async (el, arg) => {
    await settings(el, arg);
    const want = SETTINGS_CARDS[arg]; if (!want) return;
    let card = null;
    for (let i = 0; i < 20 && !card; i++) { // some cards draw a moment later
      card = $$('.card h3', el).find(h => want.includes(h.textContent.trim()) || want.some(w => h.textContent.trim().startsWith(w + ' ')));
      if (!card) await new Promise(r => setTimeout(r, 150));
    }
    if (!card) return;
    card = card.closest('.card'); card.classList.add('su-focus');
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    let s; try { s = await get('setup'); } catch (e) { return; }
    const step = (s.steps || []).find(x => x.key === arg);
    if (!step || step.done || !step.review) return;
    const n = document.createElement('div'); n.className = 'note info'; n.style.margin = '0 0 12px';
    n.innerHTML = `${L('راجع الخانات دي. لو عدلت حاجة دوس حفظ. ولما تبقى تمام دوس:', 'Check these. If you change anything, press Save. When it looks right, press:')} <button class="btn pri sm" style="margin-inline-start:6px">✓ ${L('تمام كده', 'Looks right')}</button>`;
    card.querySelector('h3').after(n);
    n.querySelector('button').onclick = async ev => { busy(ev.target, true); try { await api('setupMark', { key: arg }); n.className = 'note good'; n.textContent = L('اتعلمت. ارجع للرئيسية للخطوة الجاية.', 'Ticked. Go back to Home for the next step.'); } catch (e) { fail(e); busy(ev.target, false); } };
  };
}
{
  const people = App.pages.people;
  App.pages.people = async (el, arg) => {
    await people(el, arg);
    if (!arg || /^\d/.test(arg)) return;
    if (arg === 'departments') { const b = $('#deps', el); if (b) b.click(); return; }
    if (arg === 'waiting') { const s = $('#stf', el); if (s) { s.value = 'waiting'; s.dispatchEvent(new Event('input')); } return; }
    const m = /^new_(ceo|hr|finance)$/.exec(arg);
    if (m) { const b = $('#add', el); if (!b) return; b.click(); await new Promise(r => setTimeout(r, 60)); const r = $('.modal [name=role]'); if (r) { r.value = m[1]; r.dispatchEvent(new Event('change')); } }
  };
}

/* ---------- welcome message with the activation code ---------- */
function appLink(info) { return (info && info.app_url) || (location.origin + location.pathname.replace(/index\.html$/, '')).replace(/\/$/, ''); }
function welcomeText(p, code, act, lang, info) {
  const first = String((lang === 'ar' ? (p.name_ar || p.name) : (p.name || p.name_ar)) || '').trim().split(/\s+/)[0];
  const url = appLink(info);
  return lang === 'ar'
    ? `أهلا بيك في شيبلي يا ${first}! إحنا مبسوطين إنك معانا.\n\nافتح People of Shiply من هنا: ${url}\nكود الموظف: ${code}\nكود التفعيل: ${act}\n\nاكتب الكودين وبعدها اختار رقم سري محدش يعرفه غيرك. كود التفعيل شغال 7 أيام. لو احتجت أي حاجة كلم الموارد البشرية.`
    : `Welcome to Shiply, ${first}! We are so glad you are here.\n\nOpen People of Shiply here: ${url}\nEmployee code: ${code}\nActivation code: ${act}\n\nType both codes, then choose a password only you know. The activation code works for 7 days. If you need anything, HR is here for you.`;
}
/** Printable welcome slips, one per person, in English and Arabic, to cut and hand over. */
function welcomeSlips(list, info) {
  const url = appLink(info);
  const until = fmtDate(new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10));
  return `<div style="padding:12mm;font-family:Inter,'IBM Plex Sans Arabic',sans-serif;color:#111">${list.map(p => `<div style="border:1.5px dashed #8a94a6;border-radius:10px;padding:14px 18px;margin-bottom:10mm;page-break-inside:avoid;break-inside:avoid">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><img src="assets/brand/logo.png" alt="Shiply" style="height:26px"><b style="font-size:15px">People of Shiply</b></div>
    <div style="display:flex;gap:24px;margin-top:10px;flex-wrap:wrap">
      <div style="flex:1;min-width:220px" dir="ltr"><div style="font-size:17px;font-weight:700">Welcome to Shiply, ${esc(String(p.name || p.name_ar || '').split(' ')[0])}!</div>
        <div style="font-size:13px;line-height:1.6;margin-top:4px">Open <b>${esc(url)}</b> on your phone, type your employee code and activation code, then choose a password only you know.</div></div>
      <div style="flex:1;min-width:220px;text-align:right" dir="rtl"><div style="font-size:17px;font-weight:700">أهلا بيك في شيبلي يا ${esc(String(p.name_ar || p.name || '').split(' ')[0])}!</div>
        <div style="font-size:13px;line-height:1.6;margin-top:4px">افتح <b dir="ltr">${esc(url)}</b> من موبايلك، اكتب كود الموظف وكود التفعيل، وبعدها اختار رقم سري محدش يعرفه غيرك.</div></div></div>
    <div style="display:flex;gap:14px;margin-top:12px;flex-wrap:wrap" dir="ltr">
      <div style="border:1px solid #d5dbe6;border-radius:8px;padding:8px 14px"><div style="font-size:11px;color:#555">Employee code · كود الموظف</div><div style="font-size:22px;font-weight:800;letter-spacing:2px">${esc(p.code)}</div></div>
      <div style="border:1px solid #d5dbe6;border-radius:8px;padding:8px 14px"><div style="font-size:11px;color:#555">Activation code · كود التفعيل</div><div style="font-size:22px;font-weight:800;letter-spacing:3px">${esc(p.activation_code)}</div></div>
      <div style="font-size:12px;color:#555;align-self:center">Works until · شغال لحد ${until}</div></div></div>`).join('')}</div>`;
}
function printWelcome(list, info) {
  const area = document.getElementById('printArea'); if (!area) return;
  area.innerHTML = welcomeSlips(list, info);
  const clear = () => { area.innerHTML = ''; window.removeEventListener('afterprint', clear); };
  window.addEventListener('afterprint', clear);
  setTimeout(() => window.print(), 200); // let the logo load first
}
/** The welcome email to the person's own email: the codes and the first steps. Shown at the top of the welcome window. */
function welcomeEmailRow(info) {
  if (!('mail_to' in info)) return '';
  if (!info.email) return `<p class="muted small" style="margin:12px 0 0">${L('الإيميل لسه مش متوصل بالنظام، فاطبع الورقة أو ابعت الرسالة بنفسك.', 'Email is not connected to the system yet, so print the slip or send the message yourself.')}</p>`;
  if (!info.mail_to) return `<div class="note warn" style="margin-top:12px">${L('مفيش إيميل شخصي. ضيفه في بيانات التواصل في ملفه، وبعدين ابعت إيميل الترحيب من زرار رسالة الترحيب والأكواد.', 'No personal email. Add it in Contact details on their file, then send the welcome email from Welcome message and codes.')}</div>`;
  return `<div class="card" style="margin-top:12px;display:flex;gap:10px;align-items:center;flex-wrap:wrap"><div class="grow small">${L('إيميل ترحيب فيه الأكواد وأول خطوات (أول يوم، الورق، العقد) على', 'A welcome email with the codes and the first steps (first day, papers, contract) to')} <b dir="ltr">${esc(info.mail_to)}</b>${info.mail_personal ? '' : ' ' + L('(إيميل الشغل، مفيش إيميل شخصي)', '(the work email, there is no personal one)')}</div>
    <button class="btn pri" id="wMail">${L('ابعت إيميل الترحيب', 'Send the welcome email')}</button></div>`;
}
async function sendWelcome(ids, via, btn, onSent) {
  busy(btn, true); let done = false;
  try {
    const r = await api('welcomeSend', { ids, via });
    if (r.sent && onSent) { busy(btn, false); done = true; onSent(r); toast(L('اتبعت', 'Sent') + (r.to ? ' · ' + r.to : '')); return; }
    toast(r.sent ? L(`اتبعت لـ ${r.sent}`, `Sent to ${r.sent}`) + (r.skipped ? L(` · ${r.skipped} من غير ${via === 'email' ? 'إيميل' : 'سلاك'}`, ` · ${r.skipped} without ${via === 'email' ? 'an email address' : 'Slack'}`) : '')
      : L('مبعتناش لحد: محدش منهم ليه ' + (via === 'email' ? 'إيميل' : 'حساب سلاك'), 'Nothing sent: none of them has ' + (via === 'email' ? 'an email address' : 'a Slack account')), !r.sent);
  } catch (e) { fail(e); } finally { if (!done) busy(btn, false); }
}
/** The window HR sees right after adding a person (or making a new code for someone who has not signed in yet). */
async function welcomeDialog(p, code, act) {
  let info = {}; try { info = await get('welcomeInfo', p.id ? { id: p.id } : {}); } catch (e) { }
  let lang = App.lang;
  const person = Object.assign({}, p, { code, activation_code: act });
  const { el } = modal({ title: L(`أهلا بـ ${esc(nm(p) || code)} في الفريق`, `Welcome ${esc(nm(p) || code)} to the team`), body: `
    <p class="muted small" style="margin-top:0">${L('دول الكودين اللي محتاجهم لأول دخول. كود التفعيل شغال 7 أيام، ويختفي من هنا لما تقفل الشباك.', 'These are the two codes for the first sign in. The activation code works for 7 days and is not shown again once you close this window.')}</p>
    <div class="grid g2"><div class="card stat"><span class="l">${L('كود الموظف', 'Employee code')}</span><span class="v num">${esc(code)}</span></div><div class="card stat"><span class="l">${L('كود التفعيل', 'Activation code')}</span><span class="v num" style="letter-spacing:2px">${esc(act)}</span></div></div>
    ${p.mail ? welcomeMailBox(p.mail) : ''}
    ${welcomeEmailRow(info)}
    <div class="row sb" style="margin:14px 0 6px"><b class="small">${L('رسالة الترحيب', 'Welcome message')}</b><div class="row" style="gap:4px"><button class="btn ghost sm" data-lang="en">English</button><button class="btn ghost sm" data-lang="ar">عربي</button></div></div>
    <textarea class="i" id="wMsg" rows="8" readonly style="font-size:13px;line-height:1.6"></textarea>
    <div class="row" style="flex-wrap:wrap;gap:8px;margin-top:10px">
      <button class="btn pri" id="wCopy">${L('انسخ الرسالة', 'Copy the message')}</button>
      ${navigator.share ? `<button class="btn ghost" id="wShare">${L('ابعتها (واتساب وغيره)', 'Share (WhatsApp and more)')}</button>` : ''}
      <button class="btn ghost" id="wPrint">🖨 ${L('اطبع ورقة الترحيب', 'Print the welcome slip')}</button>
      ${info.slack ? `<button class="btn ghost" id="wSlack">${L('ابعتها على سلاك', 'Send on Slack')}</button>` : ''}
</div>
    <p class="muted small" style="margin-bottom:0">${L('سلمها للزميل بإيده أو ابعتها على موبايله هو. متحطش الأكواد في جروب.', 'Hand it over in person or send it to their own phone. Never post the codes in a group chat.')}${!info.email && !info.slack ? ' ' + L('الإيميل وسلاك مش متوصلين لسه (الإعدادات وملف config.php).', 'Email and Slack are not connected yet (Settings and config.php).') : ''}</p>`,
    foot: `<button class="btn ghost" data-x>${L('خلصت', 'Done')}</button>` });
  const draw = () => { $('#wMsg', el).value = welcomeText(person, code, act, lang, info); $$('[data-lang]', el).forEach(b => b.classList.toggle('pri', b.dataset.lang === lang)); };
  draw();
  $$('[data-lang]', el).forEach(b => b.onclick = () => { lang = b.dataset.lang; draw(); });
  $('#wMailCp', el) && ($('#wMailCp', el).onclick = async () => { const i = $('#wMailPw', el); try { await navigator.clipboard.writeText(i.value); } catch (x) { i.select(); document.execCommand && document.execCommand('copy'); } toast(L('اتنسخ. ابعته له في رسالة خاصة.', 'Copied. Send it to them in a private message.')); });
  $('#wCopy', el).onclick = async () => { const tx_ = $('#wMsg', el).value; try { await navigator.clipboard.writeText(tx_); } catch (e) { $('#wMsg', el).select(); document.execCommand && document.execCommand('copy'); } toast(L('اتنسخت. ابعتها له على الواتساب أو أي رسالة خاصة.', 'Copied. Send it to them on WhatsApp or any private message.')); };
  $('#wShare', el) && ($('#wShare', el).onclick = () => navigator.share({ text: $('#wMsg', el).value }).catch(() => { }));
  $('#wPrint', el).onclick = () => printWelcome([person], info);
  $('#wSlack', el) && ($('#wSlack', el).onclick = ev => sendWelcome([p.id], 'slack', ev.target));
  $('#wMail', el) && ($('#wMail', el).onclick = ev => sendWelcome([p.id], 'email', ev.target, () => { ev.target.disabled = true; ev.target.textContent = L('اتبعت ✓', 'Sent ✓'); }));
}

/** The work email made while adding the person: the address and its temporary password (shown once), or why it was not made. */
function welcomeMailBox(m) {
  if (m.password) return `<div class="card" style="margin-top:12px"><b class="small">${L('إيميل الشغل اتعمل', 'Work email created')}</b> <b dir="ltr">${esc(m.address)}</b>
    <p class="muted small" style="margin:4px 0">${L('الرقم السري المؤقت (بيظهر مرة واحدة بس). أول دخول هيطلب منه يغيره:', 'Temporary password (shown once only). The first sign in asks them to change it:')}</p>
    <div class="row" style="gap:8px;flex-wrap:wrap"><input class="i num" dir="ltr" readonly id="wMailPw" value="${esc(m.password)}" style="max-width:240px;font-weight:700"><button class="btn ghost sm" id="wMailCp">${L('انسخ', 'Copy')}</button></div></div>`;
  const why = m.error === 'mail_taken' ? L('العنوان ده متاخد على سيرفر الإيميل.', 'That address is taken on the mail server.')
    : m.error === 'mailcow_off' ? L('سيرفر الإيميل لسه مش متوصل بالنظام.', 'The mail server is not connected to the system yet.')
    : L('سيرفر الإيميل مردش.', 'The mail server did not answer.');
  return `<div class="note warn" style="margin-top:12px">${L('الزميل اتحفظ، بس إيميل الشغل', 'The person is saved, but the work email')} <b dir="ltr">${esc(m.address)}</b> ${L('متعملش.', 'was not made.')} ${why} ${L('افتح ملفه واختار عنوان ودوس اعمل الإيميل.', 'Open their file, choose an address and press Create email.')}</div>`;
}

/* ---------- a warm first week for a new person ---------- */
async function firstWeekCard(el) {
  if (localStorage.getItem('pos_fw_hide_' + App.me.code) || $('#setupCard', el)) return; // HR and admin setting the company up see the getting started list instead
  let j; try { j = await get('firstWeek'); } catch (e) { return; }
  if (!j.show) return;
  const first = (nm(App.me) || '').split(' ')[0];
  const card = document.createElement('div'); card.className = 'card su-card fw-card'; card.id = 'firstWeek';
  card.innerHTML = `<h3 style="margin:0 0 4px">${L(`أهلا بيك في شيبلي يا ${esc(first)} 🌱`, `Welcome to Shiply, ${esc(first)} 🌱`)}</h3>
    <p class="muted" style="margin:0 0 8px">${L('إحنا مبسوطين إنك معانا. دي حاجات صغيرة لأول أسبوع، على راحتك، وكل واحدة بتتعلم لوحدها لما تخلص.', 'We are so glad you are here. These are a few small things for your first week, at your own pace. Each one ticks itself when it is done.')}${j.manager ? ' ' + L(`مديرك المباشر ${esc(nm(j.manager))}، ولو احتجت أي حاجة الموارد البشرية موجودة علشانك.`, `Your line manager is ${esc(nm(j.manager))}, and HR is here for anything you need.`) : ''}</p>
    ${j.steps.map(s => `<a class="li su-step${s.done ? ' done' : ''}" href="${esc(s.link)}"><span class="su-tick">${s.done ? '✓' : ''}</span><div class="grow"><div class="t">${esc(bi(s.title))}</div></div></a>`).join('')}
    <div style="margin-top:6px"><button class="btn ghost sm" id="fwHide">${L('اخفيها', 'Hide this')}</button> <a class="btn ghost sm" href="#/hub">${L('دليلك في شيبلي', 'Help and resources')}</a></div>`;
  const hello = $('.hello', el); if (hello) hello.after(card); else el.prepend(card);
  $('#fwHide', card).onclick = () => { localStorage.setItem('pos_fw_hide_' + App.me.code, '1'); card.remove(); };
}
