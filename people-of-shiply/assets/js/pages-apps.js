/* People of Shiply · Home, calm and minimal (CEO pick "C").
   A greeting, how many things wait today, one search box (a person, a policy or a page), then the apps
   (NAV_GROUPS in core.js) as quiet rows. Each app opens its own page of rows, one per page it holds;
   every page then shows the app's name and its pages as tabs under the top bar.
   A person only sees the apps and pages they may open; the dark pill is what waits (api/modules/apps.php).
   One slim line may sit above the apps: Getting started, while that list is unfinished (#/start). */
'use strict';

Object.assign(DICT, { m_apps: ['التطبيقات', 'Apps'], m_start: ['خطوات البداية', 'Getting started'] });

/* soft tints: a pale square with a coloured line icon, one tone per app and per page */
const APP_TONES = {
  blue: ['#EEF2FF', '#1748FF'], sky: ['#EAF2FF', '#2563EB'], green: ['#E8F7EE', '#16A34A'], violet: ['#F3EEFF', '#7C3AED'], teal: ['#E6F6F7', '#0E8F9A'],
  amber: ['#FFF5E1', '#D97706'], grey: ['#F2F3F5', '#4B5563'], rose: ['#FDEEF1', '#E11D48'], lime: ['#F1F7DA', '#5C8A0B'],
};
const APP_TONE_OF = {
  // the apps
  'g:time': 'green', 'g:work': 'violet', 'g:people': 'blue', 'g:docs': 'sky', 'g:sales': 'amber', 'g:company': 'teal', 'g:settings': 'grey',
  // the pages
  today: 'blue', mymonth: 'violet', attendance: 'green', requests: 'blue', documents: 'sky', hub: 'teal', policies: 'grey', kpis: 'amber', payslips: 'lime', cases: 'rose', me: 'sky', papers: 'sky',
  speakup: 'teal', reviews: 'amber', training: 'green', assets: 'grey', approvals: 'blue', team: 'teal', crm: 'violet', deals: 'amber', portfolio: 'teal', commission: 'lime',
  people: 'blue', org: 'grey', ladder: 'sky', reports: 'violet', 'company-attendance': 'green', restdays: 'teal', payroll: 'lime', register: 'sky', cfiles: 'amber', ctemplates: 'violet',
  contracts: 'grey', hiring: 'blue', interviews: 'teal', contacts: 'amber', settlement: 'green', templates: 'sky', announcements: 'amber', sites: 'teal', settings: 'grey', audit: 'grey', roles: 'blue', servercheck: 'violet',
};
const appTone = k => APP_TONES[APP_TONE_OF[k]] || APP_TONES.blue;
const APP_ICON_OF = { 'g:work': 'wallet', 'g:docs': 'file', 'g:company': 'building', 'g:sales': 'chart' };

/* one short line under each page's name */
const PAGE_DESC = {
  today: ['تسجيل الحضور واللي مستنيك النهارده', 'Check in and what waits for you today'], attendance: ['أيام حضورك وتأخيرك', 'Your days, check ins and late minutes'],
  requests: ['إجازة، إذن، شغل من البيت', 'Leave, permission, work from home'], approvals: ['طلبات مستنية موافقتك', 'Requests waiting for your answer'],
  'company-attendance': ['حضور الشركة كلها النهارده', 'Who is in across the company'], restdays: ['أيام الراحة لكل فريق', 'Rest days for each team'], sites: ['الفروع ومكان تسجيل الحضور', 'Branches and where check in works'],
  mymonth: ['شهرك في صفحة واحدة', 'Your month on one page'], kpis: ['أهدافك ونتايجك', 'Your goals and results'], reviews: ['تقييمات الأداء', 'Performance reviews'], training: ['الكورسات والتدريب', 'Courses and training'],
  commission: ['عمولة المبيعات', 'Sales commission'], payslips: ['قسايم مرتبك', 'Your payslips'], payroll: ['المرتبات الشهرية', 'The monthly payroll'], settlement: ['تسويات نهاية الخدمة', 'End of service settlements'],
  people: ['كل الموظفين وملفاتهم', 'Everyone and their files'], team: ['فريقك وحضورهم', 'Your team at a glance'], org: ['مين بيتبع مين', 'Who reports to whom'], ladder: ['الدرجات والترقيات', 'Grades and how to grow'],
  hiring: ['الوظايف المفتوحة والمتقدمين', 'Openings and candidates'], interviews: ['المقابلات اللي انت فيها', 'Interviews you sit in'], contacts: ['أرقام وإيميلات مهمة', 'Useful numbers and emails'],
  documents: ['خطابات وشهادات', 'Letters and certificates'], papers: ['ورقك المطلوب', 'The papers we need from you'], assets: ['العهد والأجهزة', 'Laptops, phones and custody'], me: ['بياناتك الشخصية', 'Your personal details'],
  contracts: ['عقود قربت تخلص', 'Contracts coming to an end'], register: ['سجل العقود', 'The contracts register'], cfiles: ['ملفات العقود', 'Contract files'], ctemplates: ['نماذج العقود', 'Contract templates'], templates: ['نماذج الخطابات', 'Letter templates'],
  crm: ['العملاء المحتملين', 'Leads and follow ups'], deals: ['العروض والصفقات', 'Offers and deals'], portfolio: ['عملاءك الحاليين', 'Your current clients'],
  policies: ['سياسات الشركة', 'Company policies'], hub: ['إزاي بنشتغل', 'How we work here'], announcements: ['إعلانات للكل', 'News for everyone'], cases: ['الشكاوى والتحقيقات', 'Cases and investigations'],
  speakup: ['قول رأيك بسرية', 'Speak up in confidence'], reports: ['أرقام وتقارير', 'Numbers and reports'],
  settings: ['قواعد الشغل والشركة', 'Work rules and the company'], roles: ['الأدوار والصلاحيات', 'Roles and access'], audit: ['مين عمل إيه', 'Who did what'], servercheck: ['صحة السيرفر', 'Server health'],
};
const pageDesc = k => PAGE_DESC[k] ? L(PAGE_DESC[k][0], PAGE_DESC[k][1]) : '';
/** What is inside an app, in one line: its first pages. */
function groupDesc(g) {
  const ls = g.pages.slice(0, 3).map((p, i) => i && App.lang === 'en' && /^[A-Z][a-z]/.test(p.label) ? p.label[0].toLowerCase() + p.label.slice(1) : p.label);
  return ls.join(App.lang === 'en' ? ', ' : '، ');
}

/** One row: an app on Home, or a page inside an app. The class name stays app-tile (the tests and the count refresh use it). */
function appTile(href, key, toneKey, ic, label, n, small, desc) {
  const [bg, fg] = appTone(toneKey);
  return `<a class="app-tile${small ? ' sm' : ''}" href="${href}" data-app="${esc(key)}" aria-label="${esc(label)}${n ? ' · ' + esc(L(`${n} مستنيين`, `${n} waiting`)) : ''}">
    <span class="app-ic" style="--s:${bg};--f:${fg}">${icon(ic)}</span><span class="app-tx"><span class="app-l">${esc(label)}</span><span class="app-d">${esc(desc || '')}</span></span>
    ${n ? `<span class="app-b num">${n > 99 ? '99+' : n}</span>` : ''}<span class="app-chev">${icon('chev')}</span></a>`;
}
/** Updates the counts on the rows already on screen (the minute refresh in core.js), and the line under the greeting. */
function navPaint() {
  const gs = navGroups();
  $$('#page .app-tile').forEach(a => {
    const k = a.dataset.app, g = gs.find(x => x.k === k);
    const n = a.classList.contains('sm') ? navCount(k) : g ? navGroupCount(g) : 0;
    let b = $('.app-b', a);
    if (!n) { if (b) b.remove(); return; }
    if (!b) { b = document.createElement('span'); b.className = 'app-b num'; a.insertBefore(b, $('.app-chev', a)); }
    b.textContent = n > 99 ? '99+' : n;
  });
  const sub = $('#helloSub');
  if (sub) {
    const n = gs.reduce((s, g) => s + navGroupCount(g), 0);
    sub.textContent = !n ? L('مفيش حاجة مستنياك النهارده.', 'Nothing needs you today.') : n === 1 ? L('حاجة واحدة مستنياك النهارده.', '1 thing needs you today.')
      : L(`${n} حاجات مستنياك النهارده.`, `${n} things need you today.`);
  }
}

/** Good morning, afternoon or evening, by the clock of this device. */
function greeting() {
  const h = new Date().getHours(), first = (nm(App.me) || '').trim().split(/\s+/)[0];
  const [ar, en] = h < 12 ? ['صباح الخير', 'Good morning'] : h < 17 ? ['نهارك سعيد', 'Good afternoon'] : ['مساء الخير', 'Good evening'];
  return L(`${ar} يا ${first}.`, `${en}, ${first}.`);
}

/** The search on Home and in Ctrl K: pages this person may open, policies, and the people they may see. */
let jumpPeople = null, jumpPolicies = null;
async function findItems(q) {
  q = (q || '').trim().toLowerCase();
  const pages = navGroups().flatMap(g => g.pages.map(p => ({ label: p.label, sub: g.label, href: '#/' + p.k, ic: p.ic, tone: p.k })));
  let items = pages.filter(p => !q || (p.label + ' ' + p.sub).toLowerCase().includes(q)).slice(0, q ? 8 : 6);
  if (!q) return items;
  if (pageAllowed('policies')) {
    if (!jumpPolicies) jumpPolicies = (await get('policies').catch(() => ({}))).policies || [];
    items = items.concat(jumpPolicies.filter(p => [p.title, p.title_ar].join(' ').toLowerCase().includes(q)).slice(0, 4)
      .map(p => ({ label: L(p.title_ar || p.title, p.title || p.title_ar), sub: t('m_pol'), href: '#/policies/' + p.id, ic: 'book', tone: 'policies' })));
  }
  if ((App.me.perms || []).includes('people.view') || App.me.is_manager) {
    // everyone in the company for people who see all files (the org chart list, so no salary view is logged); a manager's own list otherwise
    if (!jumpPeople) jumpPeople = (App.me.perms || []).includes('people.view') ? (await get('org').catch(() => ({}))).people || [] : (await get('employees').catch(() => ({}))).employees || [];
    items = items.concat(jumpPeople.filter(p => [p.name, p.name_ar, p.code, p.title].join(' ').toLowerCase().includes(q)).slice(0, 6)
      .map(p => ({ label: nm(p), sub: p.code || '', href: '#/people/' + p.id, ic: 'user', tone: 'people' })));
  }
  return items;
}
/** Wires a search box to a result list: type, arrows, Enter or a click opens. */
function bindFind(inp, res, onOpen) {
  let sel = 0, seq = 0;
  const open = href => { if (onOpen) onOpen(); location.hash = href; };
  const draw = async () => {
    const my = ++seq, q = inp.value.trim();
    if (inp.dataset.home && !q) { res.innerHTML = ''; res.classList.add('hidden'); return; }
    const items = await findItems(q);
    if (my !== seq) return;
    sel = 0;
    res.classList.remove('hidden');
    res.innerHTML = items.length ? items.map((x, i) => { const [bg, fg] = appTone(x.tone); return `<a href="${x.href}" class="${i === sel ? 'on' : ''}"><span class="fr-ic" style="--s:${bg};--f:${fg}">${icon(x.ic)}</span><span class="grow">${esc(x.label)}</span>${x.sub ? `<span class="muted small">${esc(x.sub)}</span>` : ''}</a>`; }).join('')
      : `<div class="hint">${L('ملقيناش حاجة بالاسم ده', 'Nothing found')}</div>`;
  };
  inp.oninput = draw;
  inp.onkeydown = e => {
    const links = [...res.querySelectorAll('a')];
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); sel = (sel + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % Math.max(links.length, 1); links.forEach((a, i) => a.classList.toggle('on', i === sel)); }
    if (e.key === 'Enter' && links[sel]) { e.preventDefault(); open(links[sel].getAttribute('href')); }
    if (e.key === 'Escape' && inp.dataset.home) { inp.value = ''; draw(); inp.blur(); }
  };
  res.addEventListener('mousedown', e => e.preventDefault()); // keeps the box focused so the click lands
  res.addEventListener('click', e => { const a = e.target.closest('a'); if (a) { e.preventDefault(); open(a.getAttribute('href')); } });
  return draw;
}

/** The slim Getting started line: the setup list (CEO, HR, admin on a new company) or the first week list (new people). */
async function startLine() {
  const me = App.me; if (me.role === 'legal') return { html: '' };
  const [s, fw] = await Promise.all([['ceo', 'hr', 'admin'].includes(me.role) ? get('setup').catch(() => null) : null,
    me.role !== 'ceo' && !localStorage.getItem('pos_fw_hide_' + me.code) ? get('firstWeek').catch(() => null) : null]);
  const list = s && s.show ? s.steps : fw && fw.show ? fw.steps : null;
  if (!list || !list.length) return { setup: s, html: '' };
  const done = list.filter(x => x.done).length;
  return { setup: s, html: `<a class="start-line" id="startLine" href="#/start">${icon('check')}<span>${L(`خطوات البداية: ${done} من ${list.length} خلصوا`, `Getting started: ${done} of ${list.length} done`)}</span><b aria-hidden="true">${App.lang === 'en' ? '→' : '←'}</b></a>` };
}

/* ---------- Home ---------- */
App.pages.home = async (el) => {
  setTitle(t('m_home'));
  // the setup account is not a person: its Home is only its setup steps (each step opens its page) until the CEO is added.
  // It is asked before anything is drawn, so no row ever shows and then goes.
  if (App.me.code === 'ADMIN' && typeof setupCard === 'function') {
    const s = await get('setup').catch(() => null);
    if (!el.isConnected) return;
    if (s && s.setup_account) { el.innerHTML = '<div class="home-apps" id="setupHome"></div>'; await setupCard($('#setupHome', el)); return; }
  }
  // drawn at once (the last known counts, if any); the counts and the Getting started line then fill in place,
  // in places that keep their height, so nothing jumps on a slow network
  const gs = navGroups();
  el.innerHTML = `<div class="home-apps">
    <h1 class="greet" id="hello">${esc(greeting())}</h1><p class="greet-sub" id="helloSub">&nbsp;</p>
    <div class="hfind" id="hfind">${icon('search')}<input id="homeFind" data-home="1" type="search" autocomplete="off" enterkeyhint="go" placeholder="${L('اكتب اسم زميل، سياسة أو صفحة', 'Type to find a person, a policy or a page')}" aria-label="${L('دور', 'Search')}"><kbd>/</kbd><div class="hfind-res hidden" id="homeRes"></div></div>
    <div class="start-slot" id="startSlot"></div>
    <div class="tiles" id="appTiles">${gs.map(g => appTile('#/apps/' + g.k, g.k, 'g:' + g.k, APP_ICON_OF['g:' + g.k] || g.ic, g.label, navGroupCount(g), false, groupDesc(g))).join('')}</div></div>`;
  if (App.navCounts) navPaint();
  const inp = $('#homeFind', el), res = $('#homeRes', el);
  bindFind(inp, res);
  inp.addEventListener('blur', () => res.classList.add('hidden'));
  inp.addEventListener('focus', () => { if (inp.value.trim()) res.classList.remove('hidden'); });
  const [, st] = await Promise.all([navLoad(), startLine()]);
  if (!el.isConnected || !$('#appTiles', el)) return;
  navPaint();
  const slot = $('#startSlot', el); if (slot && st.html) slot.innerHTML = st.html;
  $('.home-apps', el).dataset.ready = '1';
};
// "/" puts the cursor in the Home search (desktop keyboards), unless you are already typing somewhere
document.addEventListener('keydown', e => {
  if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
  const f = $('#homeFind'), a = document.activeElement || {};
  if (!f || ['INPUT', 'TEXTAREA', 'SELECT'].includes(a.tagName) || a.isContentEditable) return;
  e.preventDefault(); f.focus();
});

/* ---------- an app: its pages as rows ---------- */
App.pages.apps = async (el, arg) => {
  const g = navGroups().find(x => x.k === arg);
  if (!g) { location.replace('#/home'); return; }
  setTitle(g.label);
  el.innerHTML = `<div class="home-apps"><a class="back-home" id="backHome" href="#/home">${icon('chev')}<span>${L('رجوع للرئيسية', 'Back to home')}</span></a>
    <h1 class="grp-h">${esc(g.label)}</h1>
    <div class="tiles small" id="pageTiles">${g.pages.map(p => appTile('#/' + p.k, p.k, p.k, p.ic, p.label, navCount(p.k), true, pageDesc(p.k))).join('')}</div></div>`;
  await navLoad();
  if (el.isConnected && $('#pageTiles', el)) { navPaint(); $('.home-apps', el).dataset.ready = '1'; }
};

/* ---------- Getting started: the full list, out of the way of Home ---------- */
App.pages.start = async (el) => {
  setTitle(t('m_start'));
  el.innerHTML = '';
  if (['ceo', 'hr', 'admin'].includes(App.me.role) && typeof setupCard === 'function') await setupCard(el);
  if (App.me.role !== 'ceo' && typeof firstWeekCard === 'function') await firstWeekCard(el);
  if (!el.children.length) el.innerHTML = `<div class="card empty" style="max-width:520px;margin:40px auto;text-align:center"><div style="font-size:34px">✓</div><h3 style="margin:8px 0">${L('كله خلص', 'All done')}</h3><a class="btn pri" href="#/home">${L('ارجع للرئيسية', 'Back to home')}</a></div>`;
};
