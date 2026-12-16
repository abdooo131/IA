/* People of Shiply · Help and resources (the private knowledge hub) and the policy library for editors.
   Staff see only published policies and articles meant for them. Editors write, send for review, publish and hide. */
'use strict';

Object.assign(ICONS, {
  compass: '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
  heart: '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
  lock: '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
  scale: '<path d="M12 4v16M7 20h10M5 8h14"/><path d="m5 8-3 6a3 3 0 0 0 6 0zM19 8l-3 6a3 3 0 0 0 6 0z"/>',
  door: '<path d="M5 21V4a1 1 0 0 1 1-1h9l4 2v16"/><path d="M3 21h18"/><circle cx="12" cy="12" r=".8"/>',
  truck: '<path d="M3 6h11v10H3z"/><path d="M14 9h4l3 3v4h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
  help: '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .9-1 1.7"/><path d="M12 17h.01"/>',
  spark: '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
});
DICT.m_hub = ['دليلك في شيبلي', 'Help and resources'];
Object.assign(ERR, {
  missing_note: ['اكتب ملاحظة توضح المطلوب تعديله', 'Please write a note saying what should change'],
  bad_reviewer: ['اختار حد شغال معانا يراجعها', 'Choose someone who works here to review it'],
  nothing_to_review: ['مفيش نسخة مسودة تتبعت للمراجعة', 'There is no draft to send for review'],
  nothing_to_publish: ['مفيش نسخة جديدة تتنشر', 'There is nothing new to publish'],
  nothing_to_discard: ['مفيش تعديلات مستنية', 'There are no pending changes'],
  missing_text: ['اكتب النص الأول', 'Please write the text first'],
  bad_owner: ['اختار مسؤول شغال معانا', 'Choose an owner who works here'], bad_category: ['التصنيف ده مش موجود', 'That category does not exist'],
  bad_section: ['اختار القسم', 'Choose a section'], not_for_you: ['السياسة دي مش ليك', 'This policy is not for you'],
});

/* ---------- shared bits ---------- */
const isRich = s => /<\/?[a-z][^>]*>/i.test(String(s || ''));
const richHTML = s => isRich(s) ? `<div class="rich">${cleanHTML(s)}</div>` : `<div class="rich plain">${esc(s || '')}</div>`;
const plainText = s => { const d = document.createElement('div'); d.innerHTML = isRich(s) ? cleanHTML(s) : esc(s || ''); return d.textContent || ''; };
const norm = s => String(s || '').toLowerCase().replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/[ً-ْ]/g, '');
const tx = (o, k) => L(o[k + '_ar'], o[k]) || '';
const catName = c => c ? L(c.name_ar, c.name) : L('تانية', 'Other');
const catIcon = (c, i) => icon(c && ICONS[c.icon] ? c.icon : 'book');
const PL_ST = { placeholder: ['لسه متكتبتش', 'Not written yet', 'ph'], draft: ['مسودة', 'Draft', ''], in_review: ['في المراجعة', 'In review', 'warn'], published: ['منشورة', 'Published', 'good'], hidden: ['مخفية', 'Hidden', 'navy'] };
const plStatus = p => p.placeholder ? 'placeholder' : p.status;
const plChip = k => `<span class="chip ${PL_ST[k][2]}">${esc(L(PL_ST[k][0], PL_ST[k][1]))}</span>`;
const SECTIONS = { start: ['ابدأ من هنا', 'Start here'], guide: ['إزاي تعمل', 'How to'], faq: ['أسئلة متكررة', 'Questions'], together: ['إزاي بنشتغل مع بعض', 'How we work together'], policy: ['عن سياسة', 'About a policy'] };
function audienceLine(a, people) {
  a = a || {}; const parts = [];
  if ((a.roles || []).length) parts.push(a.roles.map(r => t('role_' + r)).join('، '));
  if ((a.schedules || []).length) parts.push(a.schedules.map(k => App.schedules[k] ? L(App.schedules[k].label_ar, App.schedules[k].label) : k).join('، '));
  if ((a.tracks || []).length) parts.push(a.tracks.map(k => { const x = trackOf(k) || {}; return L(x.label_ar || k, x.label || k); }).join('، '));
  if ((a.departments || []).length) parts.push(L(`${a.departments.length} إدارة`, `${a.departments.length} department(s)`));
  if ((a.people || []).length) parts.push((people || []).length ? a.people.map(id => nm((people || []).find(p => String(p.id) === String(id)) || { name: '#' + id })).join('، ') : L(`${a.people.length} شخص بالاسم`, `${a.people.length} named people`));
  return parts.length ? parts.join(' · ') : L('لكل الفريق', 'Everyone');
}
function backLink(href, label) { return `<a class="btn ghost sm" href="${href}" style="margin-bottom:12px">${App.lang === 'en' ? '←' : '→'} ${esc(label || t('back'))}</a>`; }

/* ================= the hub ================= */
App.pages.hub = async (el, arg) => {
  setTitle(t('m_hub'));
  const j = await get('hub');
  const [kind, rest] = (arg || '').split(/\/(.*)/s);
  if (kind === 'policy') return hubPolicy(el, j, +rest);
  if (kind === 'a') return hubArticle(el, j, +rest);
  if (kind === 'cat') return hubCategory(el, j, rest);
  if (kind === 'policies') return hubPolicies(el, j);
  if (kind === 'manage') return hubManage(el);
  return hubHome(el, j);
};
function hubCounts(j) { const done = j.policies.filter(p => p.my_ack).length; return { done, total: j.policies.length, todo: j.policies.length - done }; }
function polRow(p, j) {
  const c = j.categories.find(x => x.ckey === p.cat_key);
  return `<a class="hb-pol" href="#/hub/policy/${p.id}"><span class="hb-dot ${p.my_ack ? 'ok' : ''}"></span><div class="grow"><b>${esc(tx(p, 'title'))}</b>
    <div class="s">${esc(catName(c))} · ${L('نسخة', 'Version')} <span class="num">${p.version}</span></div></div>
    ${p.my_ack ? `<span class="chip good">✓ ${L('قريتها', 'Read')}</span>` : `<span class="chip yel">${L('محتاج تقراها', 'To read')}</span>`}</a>`;
}
function artCard(a) {
  const ic = { start: 'spark', guide: 'compass', faq: 'help', together: 'heart', policy: 'book' }[a.section] || 'book';
  return `<a class="hb-card" href="#/hub/a/${a.id}"><span class="ti">${icon(ic)}</span><div style="min-width:0"><b>${esc(tx(a, 'title'))}</b>${tx(a, 'summary') ? `<div class="s">${esc(tx(a, 'summary'))}</div>` : ''}</div></a>`;
}
function faqList(list) {
  return `<div class="hb-faq">${list.map(a => `<details><summary>${esc(tx(a, 'title'))}</summary><div class="a">${richHTML(tx(a, 'body'))}</div></details>`).join('')}</div>`;
}
function whoToAsk(j) {
  const w = j.who || {}; const cards = [];
  const card = (p, role, about) => p && p.id !== App.me.id ? `<div class="hb-person"><div class="avatar">${esc(initials(p))}</div><div style="min-width:0"><b>${esc(nm(p))}</b><div class="s">${esc(role)}${p.title ? ' · ' + esc(p.title) : ''}</div><div class="s">${esc(about)}</div></div></div>` : '';
  const mgrIsCeo = w.manager && (w.ceo || []).some(p => p.id === w.manager.id); // one card when the CEO is also the line manager
  const mgrIsHr = w.manager && (w.hr || []).some(p => p.id === w.manager.id); // and when HR is the line manager
  cards.push(card(w.manager, mgrIsCeo ? L('مديرك المباشر والمدير التنفيذي', 'Your line manager and CEO') : mgrIsHr ? L('مديرك المباشر والموارد البشرية', 'Your line manager and HR') : L('مديرك المباشر', 'Your line manager'), mgrIsHr ? L('شغلك اليومي، الإجازات، العقود، الورق، الخطابات، ملفك', 'Your day to day work, leave, contracts, papers, letters, your file') : L('شغلك اليومي، الإجازات، الوقت الإضافي، أي حاجة محيراك في الشغل', 'Your day to day work, leave, overtime, anything unclear at work')));
  (w.hr || []).filter(p => !w.manager || p.id !== w.manager.id).slice(0, 2).forEach(p => cards.push(card(p, L('الموارد البشرية', 'HR'), L('العقود، الورق، الخطابات، السياسات، ملفك', 'Contracts, papers, letters, policies, your file'))));
  (w.finance || []).slice(0, 1).forEach(p => cards.push(card(p, L('المالية', 'Finance'), L('المرتب، القسائم، السلف، المصروفات', 'Pay, payslips, advances, expenses'))));
  (w.admin || []).slice(0, 1).forEach(p => cards.push(card(p, L('مسؤول النظام', 'System admin'), L('مشاكل الدخول والتطبيق نفسه', 'Sign in problems and the app itself'))));
  (w.ceo || []).slice(0, 1).filter(p => !w.manager || p.id !== w.manager.id).forEach(p => cards.push(card(p, L('المدير التنفيذي', 'CEO'), L('أي حاجة متحلتش، أو موضوع عن الموارد البشرية نفسها', 'Anything not solved, or a concern about HR itself'))));
  return `<div class="hb-who">${cards.join('')}</div>
    <div class="hb-ask" style="margin-top:12px">
      <a class="li" href="#/requests"><span class="ic">${icon('edit')}</span><div class="grow"><div class="t">${L('عايز تطلب حاجة؟', 'Need to ask for something?')}</div><div class="s">${L('إجازة، سلفة، خطاب، مصروفات: من طلباتي، والطلب بيوصل للشخص الصح لوحده. الوقت الإضافي مش بيتطلب، بيتسجل لوحده لو عقدك فيه', 'Leave, an advance, a letter, expenses: from My requests, and it reaches the right person by itself. Overtime is never asked for: it is recorded by itself if your contract includes it')}</div></div></a>
      <a class="li" href="#/speakup"><span class="ic">${icon('shield')}</span><div class="grow"><div class="t">${L('في حاجة غلط؟', 'Something is wrong?')}</div><div class="s">${L('قولها من صفحة اتكلم بأمان، باسمك أو من غير اسمك', 'Say it on the Speak up page, with or without your name')}</div></div></a>
    </div>`;
}
function hubHome(el, j) {
  const c = hubCounts(j), arts = j.articles;
  const by = s => arts.filter(a => a.section === s);
  const cats = j.categories.map((cat, i) => ({ cat, i, pols: j.policies.filter(p => p.cat_key === cat.ckey).length, arts: arts.filter(a => a.cat_key === cat.ckey).length })).filter(x => x.pols + x.arts);
  const start = by('start'), guides = by('guide'), faqs = by('faq'), together = by('together');
  const hello = (nm(App.me) || '').split(' ')[0];
  const quick = [['#/hub/a/' + ((guides.find(a => a.akey === 'howto-leave') || {}).id || ''), L('أطلب إجازة', 'Ask for leave'), guides.some(a => a.akey === 'howto-leave')],
    ['#/hub/a/' + ((guides.find(a => a.akey === 'howto-checkin') || {}).id || ''), L('أسجل حضور', 'Check in'), guides.some(a => a.akey === 'howto-checkin')],
    ['#/hub/a/' + ((guides.find(a => a.akey === 'howto-payslip') || {}).id || ''), L('أقرا قسيمة المرتب', 'Read my payslip'), guides.some(a => a.akey === 'howto-payslip')],
    ['#/hub/policies', L('السياسات اللي تخصني', 'My policies'), true], ['#hbWho', L('أسأل مين؟', 'Who do I ask?'), true]].filter(x => x[2]);
  const startBlock = start.length ? `<div class="hb-sec"><h2>${L('ابدأ من هنا', 'Start here')}</h2><span class="hint">${L('لو انت جديد معانا', 'New with us? Begin here')}</span></div><div class="hb-cards">${start.map(artCard).join('')}</div>` : '';
  el.innerHTML = `<div class="hb">
    <div class="hb-hero"><h1>${L(`أهلا ${esc(hello)}، ده دليلك في شيبلي`, `Hi ${esc(hello)}, this is your guide to Shiply`)}</h1>
      <p>${L('كل اللي محتاج تعرفه في مكان واحد: السياسات اللي تخصك، إزاي تعمل الحاجات على التطبيق، والأسئلة اللي الكل بيسألها.', 'Everything you need in one place: the policies that apply to you, how to do things in the app, and the questions everyone asks.')}</p>
      <label class="hb-search">${icon('search')}<input id="hbQ" type="search" autocomplete="off" placeholder="${L('دور على أي حاجة: إجازة، مرتب، حضور…', 'Search anything: leave, payslip, check in…')}" aria-label="${L('بحث', 'Search')}"></label>
      <div class="hb-quick">${quick.map(([h, l]) => `<a href="${h}" ${h === '#hbWho' ? 'data-jump="hbWho"' : ''}>${esc(l)}</a>`).join('')}</div>
      ${j.can_edit || j.can_policies ? `<div class="hb-quick">${j.can_policies ? `<a href="#/policies">${L('مكتبة السياسات (للمحررين)', 'Policy library (editors)')}</a>` : ''}${j.can_edit ? `<a href="#/hub/manage">${L('إدارة المقالات', 'Manage articles')}</a>` : ''}</div>` : ''}
    </div>
    <div id="hbRes" class="hidden"></div>
    <div id="hbMain">
      ${j.new_joiner ? startBlock : ''}
      <div class="hb-sec"><h2>${L('السياسات اللي تخصك', 'Policies for you')}</h2><div class="sp"></div><a class="btn ghost sm" href="#/hub/policies">${L('كلها', 'See all')}</a></div>
      ${c.total ? `<div class="card"><div class="hb-progress"><div><b class="num">${c.done}/${c.total}</b> <span class="muted">${L('قريتها ووافقت عليها', 'read and agreed')}</span></div><div class="bar"><i style="width:${Math.round(100 * c.done / c.total)}%"></i></div>
        ${c.todo ? `<span class="chip yel">${L(`${c.todo} مستنياك`, `${c.todo} waiting for you`)}</span>` : `<span class="chip good">✓ ${L('خلصتهم كلهم، شكرا', 'All done, thank you')}</span>`}</div>
        <div style="margin-top:10px">${j.policies.slice().sort((a, b) => !!a.my_ack - !!b.my_ack).slice(0, 5).map(p => polRow(p, j)).join('')}</div></div>`
        : `<div class="hb-empty">${L('مفيش سياسات منشورة ليك لسه. أول ما تتنشر هتلاقيها هنا وهيوصلك إشعار.', 'No policies published for you yet. When one is, it appears here and you get a notification.')}</div>`}
      ${cats.length ? `<div class="hb-sec"><h2>${L('المواضيع', 'Topics')}</h2></div><div class="hb-tiles">${cats.map(({ cat, i, pols, arts: n }) => `<a class="hb-tile hb-c${i % 11}" href="#/hub/cat/${esc(cat.ckey)}"><span class="ti">${catIcon(cat)}</span><b>${esc(catName(cat))}</b><span class="s">${esc(L(cat.about_ar, cat.about) || '')}</span>
        <span class="n">${[pols ? L(`${pols} سياسة`, `${pols} ${pols === 1 ? 'policy' : 'policies'}`) : '', n ? L(`${n} دليل`, `${n} ${n === 1 ? 'guide' : 'guides'}`) : ''].filter(Boolean).join(' · ')}</span></a>`).join('')}</div>` : ''}
      ${guides.length ? `<div class="hb-sec"><h2>${L('إزاي تعمل على التطبيق', 'How to, in the app')}</h2></div><div class="hb-cards">${guides.map(artCard).join('')}</div>` : ''}
      ${faqs.length ? `<div class="hb-sec"><h2>${L('أسئلة الكل بيسألها', 'Questions everyone asks')}</h2></div>${faqList(faqs)}` : ''}
      ${!j.new_joiner ? startBlock : ''}
      ${together.length ? `<div class="hb-sec"><h2>${L('إزاي بنشتغل مع بعض', 'How we work together')}</h2></div><div class="hb-cards">${together.map(artCard).join('')}</div>` : ''}
      <div class="hb-sec" id="hbWho"><h2>${L('تسأل مين؟', 'Who to ask')}</h2><span class="hint">${L('من غير أرقام تليفونات شخصية: كلم الناس من التطبيق', 'No personal phone numbers: reach people through the app')}</span></div>
      ${whoToAsk(j)}
    </div></div>`;
  $$('[data-jump]', el).forEach(a => a.addEventListener('click', e => { e.preventDefault(); $('#' + a.dataset.jump)?.scrollIntoView({ behavior: 'smooth' }); }));
  const q = $('#hbQ'), res = $('#hbRes'), main = $('#hbMain');
  const items = [...j.policies.map(p => ({ kind: 'p', o: p, href: '#/hub/policy/' + p.id, text: norm([p.title, p.title_ar, p.summary, p.summary_ar, plainText(p.body), plainText(p.body_ar)].join(' ')) })),
    ...arts.map(a => ({ kind: 'a', o: a, href: '#/hub/a/' + a.id, text: norm([a.title, a.title_ar, a.summary, a.summary_ar, plainText(a.body), plainText(a.body_ar)].join(' ')) }))];
  q.addEventListener('input', () => {
    const words = norm(q.value).split(/\s+/).filter(w => w.length > 1);
    if (!words.length) { res.classList.add('hidden'); main.classList.remove('hidden'); return; }
    const hits = items.map(x => ({ x, score: words.every(w => x.text.includes(w)) ? words.reduce((s, w) => s + (norm(tx(x.o, 'title')).includes(w) ? 3 : 1), 0) : 0 })).filter(h => h.score).sort((a, b) => b.score - a.score).slice(0, 20);
    res.innerHTML = `<div class="hb-sec"><h2>${L('نتايج البحث', 'Search results')}</h2><span class="hint num">${hits.length}</span></div>` + (hits.length ? `<div class="hb-cards">${hits.map(({ x }) => x.kind === 'p'
      ? `<a class="hb-card" href="${x.href}"><span class="ti">${icon('book')}</span><div style="min-width:0"><b>${esc(tx(x.o, 'title'))}</b><div class="s">${L('سياسة', 'Policy')}${x.o.my_ack ? '' : ' · ' + L('محتاج تقراها', 'to read')}</div></div></a>`
      : artCard(x.o)).join('')}</div>` : `<div class="hb-empty">${L('ملقيناش حاجة. جرب كلمة تانية، أو اسأل الموارد البشرية.', 'Nothing found. Try another word, or ask HR.')}</div>`);
    res.classList.remove('hidden'); main.classList.add('hidden');
  });
}
function hubPolicies(el, j) {
  setTitle(L('السياسات اللي تخصك', 'Policies for you'));
  const c = hubCounts(j);
  const groups = j.categories.map(cat => ({ cat, list: j.policies.filter(p => p.cat_key === cat.ckey) })).filter(g => g.list.length);
  const other = j.policies.filter(p => !j.categories.some(cat => cat.ckey === p.cat_key));
  if (other.length) groups.push({ cat: null, list: other });
  el.innerHTML = `<div class="hb">${backLink('#/hub', t('m_hub'))}
    <div class="card"><h3>${L('السياسات اللي تخصك', 'Policies for you')}</h3><p class="muted" style="margin:0 0 12px">${L('دي السياسات اللي ليك انت بالظبط. اقرا كل واحدة على مهلك ووافق عليها في آخرها.', 'These are exactly the policies that apply to you. Read each one in your own time and agree at the end.')}</p>
      ${c.total ? `<div class="hb-progress"><b class="num">${c.done}/${c.total}</b><div class="bar"><i style="width:${Math.round(100 * c.done / c.total)}%"></i></div></div>` : `<div class="hb-empty">${L('مفيش سياسات منشورة ليك لسه.', 'No policies published for you yet.')}</div>`}</div>
    ${groups.map(g => `<div class="hb-sec"><h2>${esc(catName(g.cat))}</h2></div><div class="card" style="padding:4px 6px">${g.list.map(p => polRow(p, j)).join('')}</div>`).join('')}</div>`;
}
function hubCategory(el, j, key) {
  const i = j.categories.findIndex(c => c.ckey === key); const cat = j.categories[i];
  if (!cat) { location.hash = '#/hub'; return; }
  setTitle(catName(cat));
  const pols = j.policies.filter(p => p.cat_key === key), arts = j.articles.filter(a => a.cat_key === key);
  const faqs = arts.filter(a => a.section === 'faq'), others = arts.filter(a => a.section !== 'faq');
  el.innerHTML = `<div class="hb">${backLink('#/hub', t('m_hub'))}
    <div class="card" style="display:flex;gap:14px;align-items:center"><span class="hb-tile hb-c${i % 11}" style="padding:0;border:0;box-shadow:none;background:none"><span class="ti">${catIcon(cat)}</span></span><div><h2 style="margin:0">${esc(catName(cat))}</h2><div class="muted">${esc(L(cat.about_ar, cat.about) || '')}</div></div></div>
    ${pols.length ? `<div class="hb-sec"><h2>${L('السياسات', 'Policies')}</h2></div><div class="card" style="padding:4px 6px">${pols.map(p => polRow(p, j)).join('')}</div>` : ''}
    ${others.length ? `<div class="hb-sec"><h2>${L('أدلة', 'Guides')}</h2></div><div class="hb-cards">${others.map(artCard).join('')}</div>` : ''}
    ${faqs.length ? `<div class="hb-sec"><h2>${L('أسئلة', 'Questions')}</h2></div>${faqList(faqs)}` : ''}
    ${!pols.length && !arts.length ? `<div class="hb-empty" style="margin-top:14px">${L('مفيش حاجة منشورة ليك هنا لسه.', 'Nothing published for you here yet.')}</div>` : ''}</div>`;
}
/** The full text in the reader's language first, with a button for the other language. */
function bothLangs(o, k) {
  const mine = App.lang === 'en' ? o[k] : o[k + '_ar'], other = App.lang === 'en' ? o[k + '_ar'] : o[k];
  const first = (mine && String(mine).trim()) ? mine : other;
  const second = first === mine && other && String(other).trim() ? other : '';
  return { first, second, dir2: App.lang === 'en' ? 'rtl' : 'ltr' };
}
function hubPolicy(el, j, id) {
  const p = j.policies.find(x => x.id === id);
  if (!p) {
    el.innerHTML = `<div class="hb">${backLink('#/hub', t('m_hub'))}<div class="hb-empty">${L('السياسة دي مش متاحة ليك. يمكن مش لشغلك، أو لسه متنشرتش.', 'This policy is not available to you. It may not be for your job, or it is not published yet.')}
      ${App.me.perms.includes('policies.manage') || App.me.perms.includes('policies.publish') ? `<div style="margin-top:10px"><a class="btn ghost sm" href="#/policies/${id}">${L('افتحها في مكتبة السياسات', 'Open it in the policy library')}</a></div>` : ''}</div></div>`;
    return;
  }
  setTitle(tx(p, 'title'));
  const cat = j.categories.find(c => c.ckey === p.cat_key);
  const faqs = j.articles.filter(a => (a.policy_ids || []).includes(p.id));
  const b = bothLangs(p, 'body'); const summary = tx(p, 'summary');
  // read them one after another: the next policy still waiting for this person's agreement
  const next = j.policies.find(x => x.id !== p.id && !x.my_ack);
  const nextBtn = next ? `<a class="btn ${p.my_ack ? 'pri' : 'ghost'}" id="polNext" href="#/hub/policy/${next.id}">${L('السياسة اللي بعدها', 'Next policy to read')} ${App.lang === 'en' ? '→' : '←'}</a>`
    : p.my_ack ? `<a class="btn ghost" id="polNext" href="#/home">${L('خلصت كله، رجوع للرئيسية', 'All read. Back home')}</a>` : '';
  el.innerHTML = `<div class="hb">${backLink('#/hub/policies', L('السياسات اللي تخصك', 'Policies for you'))}
    <article class="hb-article"><div class="hb-meta" style="margin-bottom:8px">${cat ? `<a class="chip info" href="#/hub/cat/${esc(cat.ckey)}">${esc(catName(cat))}</a>` : ''}<span class="chip">${L('نسخة', 'Version')} <span class="num">${p.version}</span></span>${p.everyone ? `<span class="chip">${L('لكل الفريق', 'For everyone')}</span>` : `<span class="chip info">${L('لفريقك أو دورك', 'For your team or role')}</span>`}</div>
      <h1>${esc(tx(p, 'title'))}</h1>
      <div class="hb-meta">${L('اتنشرت', 'Published')} ${fmtDate(p.published_at)}${p.owner ? ' · ' + L('المسؤول عنها', 'Owner') + ': ' + esc(bi(p.owner)) : ''}</div>
      <div class="hb-summary"><div class="k">${icon('spark')} ${L('الخلاصة', 'In short')}</div>${summary ? `<p>${esc(summary)}</p>` : `<p class="muted">${L('الخلاصة البسيطة لسه بتتكتب. النص الكامل تحت، ولو عندك سؤال اسأل الموارد البشرية.', 'The plain language summary is still being written. The full text is below; any question, ask HR.')}</p>`}</div>
      ${faqs.length ? `<h3 style="margin:18px 0 8px">${L('أسئلة وأدلة عن السياسة دي', 'Questions and guides about this policy')}</h3>${faqList(faqs)}` : ''}
      <h3 style="margin:22px 0 8px">${L('النص الكامل', 'Full text')}</h3>
      <div id="polText">${richHTML(b.first)}</div>
      ${b.second ? `<button class="btn ghost sm" id="otherLang" style="margin-top:6px">${App.lang === 'en' ? 'اقرا بالعربي' : 'Read in English'}</button><div id="polOther" class="hidden" dir="${b.dir2}" style="margin-top:10px">${richHTML(b.second)}</div>` : ''}
      <div class="hb-ack">${p.my_ack ? `<span class="chip good" style="font-size:14px;padding:6px 12px">✓ ${L('وافقت عليها', 'You agreed')} ${fmtDT(p.my_ack)}</span><div class="grow muted small">${L('لو السياسة اتغيرت هنطلب منك تقرا النسخة الجديدة.', 'If the policy changes we will ask you to read the new version.')}</div>`
        : `<div class="grow"><b>${L('خلصت قراية؟', 'Finished reading?')}</b><div class="muted small">${L('موافقتك بتتسجل على النسخة دي بالظبط.', 'Your agreement is recorded against this exact version.')}</div></div><button class="btn pri lg" id="ack">${L('قرأت السياسة وأوافق عليها', 'I have read and agree')}</button>`}${nextBtn}</div>
    </article></div>`;
  $('#otherLang') && $('#otherLang').addEventListener('click', () => $('#polOther').classList.toggle('hidden'));
  $('#ack') && $('#ack').addEventListener('click', async e => { busy(e.target, true); try { await api('policyAck', { id: p.id }); toast(L('شكرا، اتسجلت موافقتك', 'Thanks, your agreement is recorded')); App.refreshBadges(); App.go(); } catch (er) { fail(er); busy(e.target, false); } });
}
async function hubArticle(el, j, id) {
  let a = j.articles.find(x => x.id === id), preview = false;
  if (!a && j.can_edit) { const m = await get('hubArticles'); a = m.articles.find(x => x.id === id); preview = !!a; }
  if (!a) { el.innerHTML = `<div class="hb">${backLink('#/hub', t('m_hub'))}<div class="hb-empty">${L('الصفحة دي مش متاحة ليك.', 'This page is not available to you.')}</div></div>`; return; }
  setTitle(tx(a, 'title'));
  const cat = j.categories.find(c => c.ckey === a.cat_key);
  const linked = (a.policy_ids || []).map(pid => j.policies.find(p => p.id === pid)).filter(Boolean);
  const b = bothLangs(a, 'body'); const summary = tx(a, 'summary');
  el.innerHTML = `<div class="hb">${backLink('#/hub', t('m_hub'))}
    <article class="hb-article">${preview && a.status !== 'published' ? `<div class="note warn" style="margin-bottom:12px">${L('معاينة: المقال ده مسودة ومحدش من الفريق شايفه.', 'Preview: this article is a draft and no staff can see it.')} <a href="#/hub/manage">${L('إدارة المقالات', 'Manage articles')}</a></div>` : ''}
      <div class="hb-meta" style="margin-bottom:8px"><span class="chip">${esc(L(...SECTIONS[a.section] || SECTIONS.guide))}</span>${cat ? `<a class="chip info" href="#/hub/cat/${esc(cat.ckey)}">${esc(catName(cat))}</a>` : ''}</div>
      <h1>${esc(tx(a, 'title'))}</h1><div class="hb-meta">${L('آخر تحديث', 'Updated')} ${fmtDate(a.updated_at)}</div>
      ${summary ? `<div class="hb-summary"><div class="k">${icon('spark')} ${L('الخلاصة', 'In short')}</div><p>${esc(summary)}</p></div>` : '<div style="height:14px"></div>'}
      ${richHTML(b.first)}
      ${b.second ? `<button class="btn ghost sm" id="otherLang" style="margin-top:6px">${App.lang === 'en' ? 'اقرا بالعربي' : 'Read in English'}</button><div id="polOther" class="hidden" dir="${b.dir2}" style="margin-top:10px">${richHTML(b.second)}</div>` : ''}
      ${linked.length ? `<div class="hb-ack"><div class="grow"><b>${L('السياسة المرتبطة', 'Related policy')}</b></div>${linked.map(p => `<a class="btn ghost sm" href="#/hub/policy/${p.id}">${esc(tx(p, 'title'))}</a>`).join('')}</div>` : ''}
      <p class="muted small" style="margin-top:18px">${L('لسه عندك سؤال؟', 'Still have a question?')} <a href="#/hub" data-who="1">${L('شوف تسأل مين', 'See who to ask')}</a></p>
    </article></div>`;
  $('#otherLang') && $('#otherLang').addEventListener('click', () => $('#polOther').classList.toggle('hidden'));
  $('[data-who]', el)?.addEventListener('click', e => { e.preventDefault(); location.hash = '#/hub'; setTimeout(() => $('#hbWho')?.scrollIntoView(), 400); });
}

/* ================= editors: rich text, audience ================= */
function rteHTML(name, html, dir, ph) {
  return `<div class="rte" data-rte="${name}"><div class="tb">${[['bold', '<b>B</b>'], ['italic', '<i>I</i>'], ['underline', '<u>U</u>'], ['h3', 'H'], ['insertUnorderedList', '•'], ['insertOrderedList', '1.'], ['link', '🔗'], ['removeFormat', '⌫']]
    .map(([c, l]) => `<button type="button" data-cmd="${c}" title="${c}">${l}</button>`).join('')}</div><div class="ed" contenteditable="true" dir="${dir}" data-ph="${esc(ph || '')}"></div></div>`;
}
function rteBind(root, values) {
  $$('[data-rte]', root).forEach(box => {
    const ed = $('.ed', box), v = values[box.dataset.rte] || '';
    ed.innerHTML = isRich(v) ? cleanHTML(v) : String(v).split(/\n/).map(l => l.trim() ? `<p>${esc(l)}</p>` : '').join('');
    box.dataset.start = ed.innerHTML; box._orig = v;
    $$('[data-cmd]', box).forEach(b => {
      b.addEventListener('mousedown', e => e.preventDefault());
      b.addEventListener('click', () => {
        ed.focus(); const c = b.dataset.cmd;
        if (c === 'h3') document.execCommand('formatBlock', false, 'h3');
        else if (c === 'link') { const u = prompt(L('الرابط (يبدأ بـ https://)', 'Link (starting with https://)'), 'https://'); if (u && /^(https?:|mailto:|#)/i.test(u)) document.execCommand('createLink', false, u); }
        else document.execCommand(c, false, null);
      });
    });
  });
}
/** The body to save: unchanged text keeps its original form (so a plain text body is not turned into a new version by accident). */
function rteValue(root, name) { const box = $(`[data-rte="${name}"]`, root); const ed = $('.ed', box); if (ed.innerHTML === box.dataset.start) return box._orig || ''; return (ed.textContent || '').trim() ? ed.innerHTML : ''; }

async function audienceBlock(box, initial, people) {
  const deps = (await get('departments').catch(() => ({ departments: [] }))).departments || [];
  const a = Object.assign({ departments: [], roles: [], schedules: [], tracks: [], people: [] }, initial || {});
  const grp = (kind, items) => `<div class="aud-grp" data-aud="${kind}">${items.map(([v, label]) => `<label class="check"><input type="checkbox" value="${esc(String(v))}" ${(a[kind] || []).map(String).includes(String(v)) ? 'checked' : ''}> ${esc(label)}</label>`).join('')}</div>`;
  box.innerHTML = `<div class="aud-box"><b>${L('دي لمين؟', 'Who is this for?')}</b>
    <label class="check" style="margin:8px 0"><input type="checkbox" id="audAll"> <b>${L('عام: لكل الفريق', 'General: everyone')}</b></label>
    <p class="muted small" style="margin:0 0 8px">${L('أو اختار. لو اخترت من أكتر من مجموعة، لازم الشخص يطابقهم كلهم. الأشخاص بالاسم بيشوفوها دايما.', 'Or choose. If you pick from more than one group, a person must match all of them. Named people always see it.')}</p>
    <div class="grid g2" style="gap:10px"><div><b class="small">${L('الدور', 'Role')}</b>${grp('roles', AUD_ROLES.map(r => [r, t('role_' + r)]))}</div>
      <div><b class="small">${L('نظام العمل', 'Work pattern')}</b>${grp('schedules', Object.entries(App.schedules || {}).map(([k, v]) => [k, L(v.label_ar, v.label)]))}
      <b class="small">${L('المسار الوظيفي', 'Job track')}</b>${grp('tracks', (App.tracks || []).map(x => [x.key, L(x.label_ar, x.label)]))}</div>
      <div><b class="small">${L('الإدارة', 'Department')}</b>${grp('departments', deps.map(d => [d.id, L(d.name_ar || d.name, d.name)]))}</div>
      <div><b class="small">${L('أشخاص بالاسم', 'Named people')}</b><input class="i" id="audFind" placeholder="${L('دور بالاسم أو الكود', 'Find by name or code')}" style="margin-top:4px">
        <div class="aud-people">${grp('people', people.map(p => [p.id, `${nm(p)} · ${p.code}`]))}</div></div></div>
    <div class="aud-count" id="audCount">…</div></div>`;
  const all = $('#audAll', box);
  const read = () => { const o = {}; $$('[data-aud]', box).forEach(g => o[g.dataset.aud] = $$('input:checked', g).map(i => i.value)); return o; };
  let timer = 0;
  const count = () => { clearTimeout(timer); timer = setTimeout(async () => {
    const aud = read(); all.checked = !Object.values(aud).some(v => v.length);
    try { const r = await api('audienceCount', { audience: aud }); $('#audCount', box).innerHTML = `${icon('users')} ${L('بتخص', 'Applies to')} <b>${r.count}</b> ${L('شخص', r.count === 1 ? 'person' : 'people')}${r.everyone ? ' · ' + L('لكل الفريق', 'everyone') : ''}<span class="muted small" style="flex-basis:100%">${r.sample.map(s => esc(nm(s))).join('، ')}${r.count > r.sample.length ? '…' : ''}</span>`; } catch (e) { }
  }, 200); };
  box.addEventListener('change', e => { if (e.target === all) { if (all.checked) $$('[data-aud] input', box).forEach(i => i.checked = false); } count(); });
  $('#audFind', box).addEventListener('input', e => { const q = norm(e.target.value); $$('[data-aud="people"] label', box).forEach(l => l.classList.toggle('hidden', !!q && !norm(l.textContent).includes(q))); });
  count();
  return read;
}

/* ================= the policy library (editors) ================= */
const PL = { f: 'all', cat: '', q: '' };
App.pages.policies = async (el, arg) => {
  setTitle(t('m_pol'));
  const perms = App.me.perms || [];
  const editor = perms.includes('policies.manage') || perms.includes('policies.publish');
  const hub = editor ? null : await get('hub');
  if (arg && /^\d+$/.test(arg)) { // editors, and a colleague asked to review this one; everyone else reads it in the hub
    if (!editor && !(hub.reviews || []).includes(+arg)) { location.hash = '#/hub/policy/' + arg; return; }
    return policyPage(el, await get('policyGet', { id: arg }));
  }
  if (!editor) return hubPolicies(el, hub);
  return policyBoard(el);
};
async function policyBoard(el) {
  const j = await get('policyBoard');
  const pols = j.policies, cats = j.categories;
  const cnt = k => pols.filter(p => k === 'all' ? true : k === 'changes' ? p.revision && p.work_state : plStatus(p) === k).length;
  const pub = cnt('published');
  const match = p => (PL.f === 'all' || (PL.f === 'changes' ? p.revision && p.work_state : plStatus(p) === PL.f)) && (!PL.cat || p.cat_key === PL.cat)
    && (!PL.q || norm([p.title, p.title_ar, p.covers, p.pkey].join(' ')).includes(norm(PL.q)));
  const names = list => list.map(x => esc(nm(x))).join('، ') || '—';
  const groups = [...cats.map((c, i) => ({ c, i })), { c: null, i: 0 }].map(g => ({ ...g, list: pols.filter(p => g.c ? p.cat_key === g.c.ckey : !cats.some(c => c.ckey === p.cat_key)) })).filter(g => g.list.length);
  el.innerHTML = `<div class="hb">
    <div class="pl-top"><div class="card"><div class="row sb"><div><h2 style="margin:0">${L('مكتبة السياسات', 'Policy library')}</h2><div class="muted small">${L('كل سياسة ليها مكان هنا، حتى اللي لسه متكتبتش. الموظفين بيشوفوا المنشور اللي يخصهم بس.', 'Every policy has a spot here, even the ones not written yet. Staff only see what is published for them.')}</div></div>
        <div class="row">${j.can_edit ? `<button class="btn ghost sm" id="cats">${L('التصنيفات', 'Categories')}</button><button class="btn pri" id="newPol">${L('سياسة جديدة', 'New policy')}</button>` : ''}</div></div>
      <div class="hb-progress" style="margin-top:14px"><span class="pl-big num">${pub}/${pols.length}</span><span class="muted">${L('منشورة', 'published')}</span><div class="bar"><i style="width:${pols.length ? Math.round(100 * pub / pols.length) : 0}%"></i></div></div></div>
      <div class="card"><h3>${icon('shield')} ${L('مين يقدر يعمل إيه', 'Who can do what')}</h3><dl class="pl-kv"><dt>${L('يكتب ويعدل', 'Edit')}</dt><dd>${names(j.editors)}</dd><dt>${L('ينشر', 'Publish')}</dt><dd>${names(j.publishers)}</dd></dl>
        <div class="muted small" style="margin-top:8px">${L('المراجع ممكن يكون أي حد تختاره. الصلاحيات بتتغير من', 'A reviewer can be anyone you choose. Rights are changed on')} <a href="#/roles">${t('m_roles') || 'Roles'}</a></div></div></div>
    <div class="pl-filters">${[['all', L('الكل', 'All')], ['placeholder', L('لسه متكتبتش', 'Not written yet')], ['draft', L('مسودة', 'Draft')], ['in_review', L('في المراجعة', 'In review')], ['published', L('منشورة', 'Published')], ['hidden', L('مخفية', 'Hidden')], ['changes', L('تعديلات مستنية', 'Pending changes')]]
      .map(([k, l]) => `<button data-f="${k}" class="${PL.f === k ? 'on' : ''}">${esc(l)} <span class="n">${cnt(k)}</span></button>`).join('')}</div>
    <div class="pl-bar" style="margin-bottom:14px"><input class="i" id="plQ" placeholder="${L('دور بالعنوان أو الكود', 'Search title or code')}" value="${esc(PL.q)}" style="flex:1;min-width:180px">
      <select class="i" id="plCat" style="max-width:260px"><option value="">${L('كل التصنيفات', 'All categories')}</option>${cats.map(c => `<option value="${esc(c.ckey)}" ${PL.cat === c.ckey ? 'selected' : ''}>${esc(catName(c))}</option>`).join('')}</select></div>
    <div id="plList">${groups.map(g => { const list = g.list.filter(match); if (!list.length) return ''; const gp = g.list.filter(p => p.status === 'published').length;
      return `<div class="pl-group"><div class="pl-gh"><span class="ti">${catIcon(g.c)}</span><b>${esc(catName(g.c))}</b><span class="muted small num">${gp}/${g.list.length} ${L('منشورة', 'published')}</span></div>
        ${list.map(p => plRow(p, j)).join('')}</div>`; }).join('') || `<div class="hb-empty">${L('مفيش حاجة بالفلتر ده', 'Nothing matches this filter')}</div>`}</div></div>`;
  $$('[data-f]', el).forEach(b => b.addEventListener('click', () => { PL.f = b.dataset.f; policyBoard(el); }));
  $('#plCat').addEventListener('change', e => { PL.cat = e.target.value; policyBoard(el); });
  let qt; $('#plQ').addEventListener('input', e => { clearTimeout(qt); qt = setTimeout(() => { PL.q = e.target.value; policyBoard(el).then(() => { const i = $('#plQ'); i.focus(); i.setSelectionRange(i.value.length, i.value.length); }); }, 250); });
  $('#newPol') && $('#newPol').addEventListener('click', () => policyEdit(null, j, () => policyBoard(el)));
  $('#cats') && $('#cats').addEventListener('click', () => categoriesDialog(cats, () => policyBoard(el)));
  $$('[data-open]', el).forEach(r => r.addEventListener('click', () => location.hash = '#/policies/' + r.dataset.open));
  $$('[data-menu]', el).forEach(b => b.addEventListener('click', e => { e.stopPropagation(); policyMenu(b, pols.find(p => p.id === +b.dataset.menu), j, () => policyBoard(el)); }));
}
function plRow(p, j) {
  const st = plStatus(p);
  const sub = [p.pkey ? `<span class="num">${esc(p.pkey)}</span>` : '', p.covers && p.covers !== p.pkey ? esc(p.covers) : '', p.owner ? L('المسؤول', 'Owner') + ': ' + esc(bi(p.owner)) : p.owner_note ? L('مقترح', 'Proposed owner') + ': ' + esc(p.owner_note) : '', esc(audienceLine(p.audience, j.people))].filter(Boolean).join(' · ');
  return `<div class="pl-row"><div class="grow" data-open="${p.id}"><div class="t ${p.placeholder ? 'ph' : ''}">${esc(tx(p, 'title'))}</div><div class="s">${sub}</div>
      ${p.status === 'published' && p.total ? `<div class="s">${L('وافق', 'Agreed')} <span class="num">${p.acked_count}/${p.total}</span></div>` : ''}</div>
    <div class="chips">${plChip(st)}${p.revision && p.work_state ? `<span class="chip rev">${p.work_state === 'in_review' ? L('تعديلات في المراجعة', 'Changes in review') : L('تعديلات مستنية', 'Changes waiting')}</span>` : ''}${p.work_state === 'in_review' && p.review_result === 'approved' ? `<span class="chip good">${L('اتراجعت، جاهزة', 'Reviewed, ready')}</span>` : ''}</div>
    <button class="iconbtn" data-menu="${p.id}" aria-label="${L('اختيارات', 'Actions')}">${icon('more')}</button></div>`;
}
/** The menu on each policy: Open, Edit, Send for review, Publish, Hide or show, Who agreed, View as staff. */
function policyMenu(btn, p, j, done) {
  $$('.pl-menu').forEach(m => m.remove());
  const live = p.status === 'published' || (p.live && p.status === 'hidden');
  const canHide = live ? j.can_publish : j.can_edit;
  const hasWork = ['draft', 'in_review'].includes(p.work_state) || (p.rules && p.status !== 'published');
  const items = [['open', L('افتح', 'Open'), true], ['edit', p.placeholder ? L('اكتبها', 'Write it') : t('edit'), j.can_edit],
    ['review', L('ابعتها للمراجعة', 'Send for review'), j.can_edit && ['draft', 'in_review'].includes(p.work_state) && !p.placeholder && !p.rules],
    ['publish', p.revision ? L('انشر التعديلات', 'Publish the changes') : L('انشر', 'Publish'), j.can_publish && hasWork && !p.placeholder],
    ['hide', p.status === 'hidden' ? L('أظهرها تاني', 'Show again') : L('اخفيها', 'Hide'), canHide && !(p.placeholder && p.status !== 'hidden')],
    ['agreed', L('مين وافق', 'Who agreed'), p.status === 'published' && App.me.role !== 'legal'], ['view', L('شوفها زي الموظفين', 'View as staff'), p.status === 'published']];
  const m = document.createElement('div'); m.className = 'pl-menu';
  m.innerHTML = items.filter(i => i[2]).map(([k, l]) => `<button data-a="${k}">${esc(l)}</button>`).join('');
  const row = btn.closest('.pl-row') || btn.parentElement; row.appendChild(m);
  m.style.top = (btn.offsetTop + btn.offsetHeight + 4) + 'px'; m.style.insetInlineEnd = '12px';
  const close = () => { m.remove(); document.removeEventListener('click', close); };
  setTimeout(() => document.addEventListener('click', close), 0);
  m.addEventListener('click', e => { const b = e.target.closest('[data-a]'); if (!b) return; e.stopPropagation(); close(); policyAction(b.dataset.a, p, j, done); });
}
async function policyAction(a, p, j, done) {
  try {
    if (a === 'open') location.hash = '#/policies/' + p.id;
    else if (a === 'view') location.hash = '#/hub/policy/' + p.id;
    else if (a === 'edit') policyEdit(await get('policyGet', { id: p.id }), j, done);
    else if (a === 'review') reviewDialog(p, j, done);
    else if (a === 'publish') publishFlow(await get('policyGet', { id: p.id }), done);
    else if (a === 'hide') {
      const hide = p.status !== 'hidden';
      if (!(await confirmBox(hide ? L('الموظفين مش هيشوفوها لحد ما تظهرها تاني. موافقاتهم بتفضل محفوظة.', 'Staff will not see it until you show it again. Their agreements stay on record.') : L('هترجع زي ما كانت.', 'It goes back to how it was.'), hide ? L('اخفيها', 'Hide') : L('أظهرها', 'Show')))) return;
      await api('policyHide', { id: p.id, hidden: hide ? 1 : 0 }); toast(hide ? L('اتخفت', 'Hidden') : L('ظهرت تاني', 'Shown again')); done();
    } else if (a === 'agreed') {
      const r = await get('policyReport', { id: p.id });
      modal({ title: L('مين وافق: ', 'Who agreed: ') + esc(tx(r.policy, 'title')), body: r.people.length ? `<div class="tablewrap"><table class="tbl"><tbody>${r.people.map(x => `<tr><td class="num">${esc(x.code)}</td><td>${esc(nm(x))}</td><td>${x.acked_at ? `<span class="chip good">${fmtDT(x.acked_at)}</span>` : `<span class="chip bad">${L('لسه', 'Not yet')}</span>`}</td></tr>`).join('')}</tbody></table></div>` : `<div class="hb-empty">${L('محدش لسه', 'Nobody yet')}</div>` });
    }
  } catch (e) { fail(e); }
}
async function policyEdit(d, j, done) {
  const p = d ? d.policy : {}, w = d ? d.work : {};
  const src = d && w.state ? w : p; // the working copy if there is one, otherwise the published text
  const aud = d ? (w.state ? w.audience : p.audience) : {};
  const people = j.people || (await get('policyBoard')).people;
  const cats = j.categories || d.categories;
  const rules = !!p.rules;
  const { el, close } = modal({ wide: true, title: !d ? L('سياسة جديدة', 'New policy') : (p.placeholder ? L('اكتب السياسة', 'Write the policy') : t('edit')) + ': ' + esc(tx(p, 'title')),
    body: `${p.live && !rules ? `<div class="note" style="margin-bottom:12px">${L(`الموظفين هيفضلوا شايفين النسخة ${p.version} لحد ما التعديلات دي تتنشر.`, `Staff keep seeing version ${p.version} until these changes are published.`)}</div>` : ''}
      ${rules ? `<div class="note warn" style="margin-bottom:12px">${L('نص قواعد العمل بيتكتب من الإعدادات. هنا تعدل الخلاصة والتفاصيل بس.', 'The Work rules text is written from Settings. Here you edit the summary and details only.')}</div>` : ''}
      <div class="form two">
      ${rules ? '' : `<label class="f">${L('العنوان بالإنجليزي', 'Title (English)')}<input class="i" name="title" value="${esc(src.title || '')}"></label><label class="f">${L('العنوان بالعربي', 'Title (Arabic)')}<input class="i" name="title_ar" dir="rtl" value="${esc(src.title_ar || '')}"></label>`}
      <label class="f">${L('التصنيف', 'Category')}<select class="i" name="cat_key">${cats.map(c => `<option value="${esc(c.ckey)}" ${p.cat_key === c.ckey ? 'selected' : ''}>${esc(catName(c))}</option>`).join('')}</select></label>
      <label class="f">${L('المسؤول عنها', 'Owner')}<select class="i" name="owner_id"><option value="">${L('لسه محدش', 'Not named yet')}</option>${people.map(x => `<option value="${x.id}" ${p.owner_id === x.id ? 'selected' : ''}>${esc(nm(x))} · ${esc(x.code)}</option>`).join('')}</select></label>
      <label class="f">${L('المسؤول المقترح (نص)', 'Proposed owner (text)')}<input class="i" name="owner_note" value="${esc(p.owner_note || '')}"></label>
      <label class="f">${L('بتغطي', 'Covers')}<input class="i" name="covers" value="${esc(p.covers || '')}" placeholder="Shiply 10 · research A1"></label>
      <label class="f">${L('الخلاصة بالإنجليزي (بتظهر للموظفين فوق النص)', 'Short version in English (shown to staff above the text)')}<textarea class="i" name="summary" rows="3">${esc(src.summary || '')}</textarea></label>
      <label class="f">${L('الخلاصة بالعربي', 'Short version in Arabic')}<textarea class="i" name="summary_ar" rows="3" dir="rtl">${esc(src.summary_ar || '')}</textarea></label>
      ${rules ? '' : `<div class="full"><b class="small">${L('النص بالإنجليزي', 'Text (English)')}</b>${rteHTML('body', '', 'ltr', 'Write the policy here')}</div><div class="full"><b class="small">${L('النص بالعربي', 'Text (Arabic)')}</b>${rteHTML('body_ar', '', 'rtl', 'اكتب السياسة هنا')}</div>`}
      ${rules ? '' : '<div class="full" id="audBox"></div>'}
      <label class="f full">${L('ملاحظات للمحررين (مش بتظهر للموظفين)', 'Notes for editors (staff never see these)')}<textarea class="i" name="notes" rows="3">${esc(p.notes || '')}</textarea></label></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${L('احفظ كمسودة', 'Save as draft')}</button>` });
  if (!rules) rteBind(el, { body: src.body || '', body_ar: src.body_ar || '' });
  const readAud = rules ? () => ({}) : await audienceBlock($('#audBox', el), aud, people);
  $('[data-go]', el).addEventListener('click', async e => {
    busy(e.target, true);
    try {
      const f = formData(el); const body = { id: p.id || 0, ...f };
      if (rules) { body.title = p.title; body.title_ar = p.title_ar; } else { body.body = rteValue(el, 'body'); body.body_ar = rteValue(el, 'body_ar'); body.audience = readAud(); }
      const r = await api('policySave', body); close();
      toast(r.revision ? L('اتحفظت كتعديلات مستنية. الموظفين لسه شايفين النسخة المنشورة.', 'Saved as pending changes. Staff still see the published version.') : L('اتحفظت', 'Saved'));
      if (!p.id) location.hash = '#/policies/' + r.id; else done();
    } catch (er) { fail(er); busy(e.target, false); }
  });
}
function reviewDialog(p, j, done) {
  const people = (j.people || []).filter(x => x.id !== App.me.id);
  const def = (j.publishers || []).find(x => x.id !== App.me.id) || (j.editors || []).find(x => x.id !== App.me.id) || {};
  const { el, close } = modal({ title: L('ابعتها للمراجعة', 'Send for review'), body: `<p class="muted" style="margin-top:0">${L('المراجع هيوصله إشعار، ويقدر يوافق أو يرجعها بملاحظة. محدش بيراجع نص هو اللي باعته.', 'The reviewer gets a notification and can approve it or send it back with a note. Nobody reviews a text they sent themselves.')}</p>
    <label class="f">${L('مين يراجعها؟', 'Who reviews it?')}<select class="i" name="reviewer_id">${people.map(x => `<option value="${x.id}" ${x.id === def.id ? 'selected' : ''}>${esc(nm(x))} · ${esc(x.title || x.code)}</option>`).join('')}</select></label>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('send')}</button>` });
  $('[data-go]', el).addEventListener('click', async e => { busy(e.target, true); try { await api('policyReviewSend', { id: p.id, reviewer_id: +$('[name=reviewer_id]', el).value }); close(); toast(L('اتبعتت للمراجعة', 'Sent for review')); done(); } catch (er) { fail(er); busy(e.target, false); } });
}
async function publishFlow(d, done) {
  const p = d.policy, w = d.work;
  let n = ''; try { const r = await api('audienceCount', { audience: (w.state ? w.audience : p.audience) || {} }); n = r.count; } catch (e) { }
  const reviewed = w.state === 'in_review' && p.review_result === 'approved';
  const text = `${reviewed ? '' : `<div class="note warn" style="margin-bottom:10px">${L('النص ده متراجعش. تقدر تنشره برضه لو متأكد.', 'This text has not been reviewed. You can still publish it if you are sure.')}</div>`}
    ${p.live ? L(`هتطلع نسخة جديدة. لو النص اتغير، الـ ${n} شخص اللي بتخصهم هيتطلب منهم يقروها ويوافقوا تاني.`, `This publishes a new version. If the text changed, the ${n} people it applies to are asked to read and agree again.`)
      : L(`هتظهر لـ ${n} شخص وهيوصلهم إشعار يقروها ويوافقوا عليها.`, `It will appear for ${n} people, who get a notification to read and agree.`)}`;
  if (!(await confirmBox(text, L('انشر', 'Publish')))) return;
  try { const r = await api('policyPublish', { id: p.id }); toast(L(`اتنشرت، نسخة ${r.version}`, `Published, version ${r.version}`)); done(); } catch (e) { fail(e); }
}
function categoriesDialog(cats, done) {
  const icons = ['shield', 'mega', 'scale', 'clock', 'ladder', 'wallet', 'heart', 'lock', 'globe', 'door', 'truck', 'book', 'users', 'star'];
  const row = c => `<div class="row" data-cat="${esc(c.ckey || '')}" style="margin-bottom:8px;align-items:flex-end"><label class="f" style="flex:1;min-width:150px">English<input class="i" name="name" value="${esc(c.name || '')}"></label>
    <label class="f" style="flex:1;min-width:150px">عربي<input class="i" name="name_ar" dir="rtl" value="${esc(c.name_ar || '')}"></label>
    <label class="f" style="width:110px">${L('أيقونة', 'Icon')}<select class="i" name="icon">${icons.map(i => `<option ${c.icon === i ? 'selected' : ''}>${i}</option>`).join('')}</select></label>
    <label class="f" style="width:80px">${L('الترتيب', 'Order')}<input class="i num" name="sort" type="number" value="${c.sort ?? 100}"></label><button class="btn ghost sm" data-save>${t('save')}</button></div>`;
  const { el, close } = modal({ wide: true, title: L('تصنيفات السياسات', 'Policy categories'), body: `${cats.map(row).join('')}<h3 style="margin:16px 0 8px">${L('تصنيف جديد', 'New category')}</h3>${row({ icon: 'book', sort: 200 })}`,
    foot: `<button class="btn ghost" data-x>${t('close')}</button>` });
  el.addEventListener('click', async e => { const b = e.target.closest('[data-save]'); if (!b) return; const r = b.closest('[data-cat]');
    try { await api('policyCategorySave', { ckey: r.dataset.cat, ...formData(r) }); toast(L('اتحفظ', 'Saved')); close(); done(); } catch (er) { fail(er); } });
}
const EV = { created: ['اتعملت', 'Created'], edited: ['اتعدلت', 'Edited'], revision_saved: ['تعديلات اتحفظت', 'Changes saved'], sent_for_review: ['اتبعتت للمراجعة', 'Sent for review'],
  review_approved: ['المراجع وافق', 'Review approved'], review_sent_back: ['رجعت بملاحظات', 'Sent back'], published: ['اتنشرت', 'Published'], hidden: ['اتخفت', 'Hidden'], unhidden: ['ظهرت تاني', 'Shown again'],
  revision_discarded: ['التعديلات اتلغت', 'Changes discarded'], placeholder_added: ['اتضافت كمكان فاضي', 'Added as a placeholder'],
  draft_loaded: ['اتحطت المسودة من ملف السياسات', 'Draft loaded from the policies document'], notes_added: ['اتضافت ملاحظات من ملف السياسات', 'Notes added from the policies document'] };
function policyPage(el, d) {
  const p = d.policy, w = d.work, st = plStatus(p);
  setTitle(tx(p, 'title'));
  const cat = d.categories.find(c => c.ckey === p.cat_key);
  const canPub = d.can_publish && ((['draft', 'in_review'].includes(w.state) && !p.placeholder) || (p.rules && p.status !== 'published'));
  const live = p.status === 'published' || (p.live && p.status === 'hidden');
  const tabs = [w.state && !p.rules ? ['work', w.revision ? L('التعديلات المستنية', 'Pending changes') : L('المسودة', 'The draft')] : null, live || p.rules ? ['live', L('النص المنشور', 'Published text')] : null, ['versions', L('النسخ', 'Versions')], ['history', L('السجل', 'History')]].filter(Boolean);
  const textBlock = o => `${tx(o, 'summary') ? `<div class="hb-summary"><div class="k">${icon('spark')} ${L('الخلاصة', 'In short')}</div><p>${esc(tx(o, 'summary'))}</p></div>` : ''}
    ${(o.body || o.body_ar) ? `<div class="grid g2" style="align-items:start"><div dir="ltr"><b class="small muted">English</b>${richHTML(o.body)}</div><div dir="rtl"><b class="small muted">عربي</b>${richHTML(o.body_ar)}</div></div>` : `<div class="hb-empty">${L('لسه محدش كتب النص. دوس "اكتبها" وابدأ.', 'Nobody has written the text yet. Press "Write it" to start.')}</div>`}`;
  const kv = (k, v) => v ? `<dt>${k}</dt><dd>${v}</dd>` : '';
  const who = (by, at) => [by ? esc(bi(by)) : '', at ? fmtDT(at) : ''].filter(Boolean).join(' · ');
  const lib = d.can_edit || d.can_publish || (App.me.perms || []).includes('policies.review'); // the lawyer reads from the library too
  el.innerHTML = `<div class="hb">${backLink(lib ? '#/policies' : '#/hub', lib ? L('مكتبة السياسات', 'Policy library') : t('m_hub'))}
    <div class="card" style="margin-bottom:14px"><div class="row sb"><div style="min-width:0"><div class="hb-meta" style="margin-bottom:4px">${plChip(st)}${w.revision && w.state ? `<span class="chip rev">${L('في تعديلات مستنية', 'Changes waiting')}</span>` : ''}${p.pkey ? `<span class="chip num">${esc(p.pkey)}</span>` : ''}${cat ? `<span class="chip info">${esc(catName(cat))}</span>` : ''}</div>
      <h2 style="margin:0">${esc(tx(p, 'title'))}</h2></div>
      <div class="row">${d.can_edit ? `<button class="btn ghost" data-act="edit">${p.placeholder ? L('اكتبها', 'Write it') : t('edit')}</button>` : ''}
        ${d.can_edit && ['draft', 'in_review'].includes(w.state) && !p.placeholder && !p.rules ? `<button class="btn ghost" data-act="review">${L('ابعتها للمراجعة', 'Send for review')}</button>` : ''}
        ${d.can_edit && w.revision && w.state ? `<button class="btn ghost" data-act="discard">${L('الغي التعديلات', 'Discard changes')}</button>` : ''}
        ${canPub ? `<button class="btn pri" data-act="publish">${w.revision ? L('انشر التعديلات', 'Publish the changes') : L('انشر', 'Publish')}</button>` : ''}
        ${(live ? d.can_publish : d.can_edit) && !(p.placeholder && p.status !== 'hidden') ? `<button class="btn ghost" data-act="hide">${p.status === 'hidden' ? L('أظهرها تاني', 'Show again') : L('اخفيها', 'Hide')}</button>` : ''}
        ${p.status === 'published' ? `<a class="btn ghost" href="#/hub/policy/${p.id}">${L('شوفها زي الموظفين', 'View as staff')}</a>${App.me.role !== 'legal' ? `<button class="btn ghost" data-act="agreed">${L('مين وافق', 'Who agreed')}</button>` : ''}` : ''}</div></div>
      ${d.i_review ? `<div class="note warn" style="margin-top:14px"><b>${L('السياسة دي مستنية مراجعتك', 'This policy is waiting for your review')}</b>${p.review_sent_by ? ` · ${L('بعتها', 'sent by')} ${esc(bi(p.review_sent_by))}` : ''}
        ${p.review_result === 'approved' ? `<div style="margin-top:6px">✓ ${L('وافقت عليها، مستنية النشر', 'You approved it; it waits to be published')}</div>` : `<label class="f" style="margin-top:10px">${L('ملاحظتك (لازمة لو هترجعها)', 'Your note (needed to send it back)')}<textarea class="i" id="revNote" rows="3"></textarea></label>
        <div class="row" style="margin-top:8px"><button class="btn good" data-act="approve">${L('موافق، جاهزة للنشر', 'Approve, ready to publish')}</button><button class="btn bad" data-act="sendback">${L('رجعها بملاحظات', 'Send back with a note')}</button></div>`}</div>` : ''}
      ${p.review_result === 'sent_back' && p.review_note && w.state === 'draft' ? `<div class="note bad" style="margin-top:14px"><b>${L('رجعت بملاحظات', 'Sent back')}</b>${p.reviewed_by ? ' · ' + esc(bi(p.reviewed_by)) : ''}: ${esc(p.review_note)}</div>` : ''}
    </div>
    <div class="hb-two"><div class="card"><div class="tabs">${tabs.map(([k, l], i) => `<button data-tab="${k}" class="${i ? '' : 'on'}">${esc(l)}</button>`).join('')}</div><div id="tabBody"></div></div>
      <div class="card"><h3>${L('التفاصيل', 'Details')}</h3><dl class="pl-kv">
        ${kv(L('الحالة', 'Status'), plChip(st))}${kv(L('النسخة المنشورة', 'Published version'), live || p.rules ? `<span class="num">${p.version}</span>` : '—')}
        ${kv(L('المسؤول', 'Owner'), p.owner ? esc(bi(p.owner)) : p.owner_note ? esc(p.owner_note) + ' <span class="muted small">(' + L('مقترح', 'proposed') + ')</span>' : L('لسه محدش', 'Not named yet'))}
        ${kv(L('لمين', 'For'), esc(audienceLine(w.state ? w.audience : p.audience)))}${kv(L('بتغطي', 'Covers'), esc(p.covers || ''))}
        ${kv(L('اتعملت', 'Created'), who(p.created_by, p.created_at))}${kv(L('آخر تعديل', 'Last edit'), who(p.updated_by, p.updated_at))}
        ${kv(L('المراجعة', 'Review'), p.reviewer && w.state === 'in_review' ? L('عند', 'With') + ' ' + esc(bi(p.reviewer)) + (p.review_result === 'approved' ? ' · ✓' : '') : '')}${kv(L('اتراجعت', 'Reviewed'), who(p.reviewed_by, p.reviewed_at))}
        ${kv(L('اتنشرت', 'Published'), who(p.published_by, p.published_at))}</dl>
        ${p.notes ? `<h3 style="margin-top:14px">${L('ملاحظات للمحررين', 'Notes for editors')}</h3><div class="small" style="white-space:pre-wrap">${esc(p.notes)}</div>` : ''}</div></div></div>`;
  const show = k => {
    $$('[data-tab]', el).forEach(b => b.classList.toggle('on', b.dataset.tab === k));
    const body = $('#tabBody', el);
    if (k === 'work') body.innerHTML = (w.revision ? `<div class="note" style="margin-bottom:10px">${L(`ده اللي هيتنشر. الموظفين لسه شايفين النسخة ${p.version}.`, `This is what will be published. Staff still see version ${p.version}.`)}</div>` : '') + `<h3>${esc(tx(w, 'title'))}</h3>` + textBlock(w);
    else if (k === 'live') body.innerHTML = textBlock(p);
    else if (k === 'versions') body.innerHTML = d.versions.length ? d.versions.map(v => `<details style="border-bottom:1px solid var(--line);padding:8px 0"><summary><b>${L('نسخة', 'Version')} <span class="num">${v.version}</span></b> · ${fmtDT(v.published_at)}${v.by ? ' · ' + esc(bi(v.by)) : ''}</summary><div style="margin-top:8px">${textBlock(v)}</div></details>`).join('') : `<div class="hb-empty">${L('لسه متنشرتش', 'Not published yet')}</div>`;
    else body.innerHTML = d.events.length ? `<div class="pl-tl">${d.events.map(e => `<div class="ev"><b>${esc(L(...(EV[e.action] || [e.action, e.action])))}</b>${e.version ? ` · ${L('نسخة', 'version')} <span class="num">${e.version}</span>` : ''}<div class="s">${fmtDT(e.at)}${e.actor ? ' · ' + esc(bi(e.actor)) : ''}</div>${e.note ? `<div class="s">${esc(e.note)}</div>` : ''}</div>`).join('')}</div>` : `<div class="hb-empty">${L('مفيش سجل لسه', 'No history yet')}</div>`;
  };
  $$('[data-tab]', el).forEach(b => b.addEventListener('click', () => show(b.dataset.tab)));
  show(tabs[0][0]);
  const again = async () => policyPage(el, await get('policyGet', { id: p.id }));
  const jlike = { can_edit: d.can_edit, can_publish: d.can_publish, categories: d.categories };
  $$('[data-act]', el).forEach(b => b.addEventListener('click', async () => {
    const a = b.dataset.act;
    try {
      if (a === 'edit') { const bd = await get('policyBoard'); policyEdit(d, bd, again); }
      else if (a === 'review') { const bd = await get('policyBoard'); reviewDialog(p, bd, again); }
      else if (a === 'publish') publishFlow(d, again);
      else if (a === 'discard') { if (await confirmBox(L('التعديلات اللي مستنية هتتمسح. النص المنشور مش هيتغير.', 'The pending changes are thrown away. The published text stays as it is.'), L('امسحها', 'Discard'))) { await api('policyDiscard', { id: p.id }); toast(L('اتلغت', 'Discarded')); again(); } }
      else if (a === 'hide' || a === 'agreed') policyAction(a, p, jlike, again);
      else if (a === 'approve') { await api('policyReviewDecide', { id: p.id, decision: 'approve', note: $('#revNote', el)?.value || '' }); toast(L('شكرا، اتسجلت موافقتك على النص', 'Thanks, your approval is recorded')); again(); }
      else if (a === 'sendback') { await api('policyReviewDecide', { id: p.id, decision: 'send_back', note: $('#revNote', el)?.value || '' }); toast(L('رجعت لصاحبها بملاحظتك', 'Sent back with your note')); again(); }
    } catch (e) { fail(e); }
  }));
}

/* ================= hub articles (editors) ================= */
async function hubManage(el) {
  setTitle(L('إدارة مقالات الدليل', 'Manage hub articles'));
  if (!(App.me.perms || []).includes('hub.edit')) { location.hash = '#/hub'; return; }
  const j = await get('hubArticles');
  const secs = Object.keys(SECTIONS);
  const canPub = (App.me.perms || []).includes('policies.publish');
  const draftNote = a => /Draft answer for the CEO to confirm|إجابة مبدئية، محتاجة موافقة/.test((a.body || '') + (a.body_ar || ''));
  const ready = j.articles.filter(a => a.status === 'draft' && !draftNote(a) && ['start', 'guide', 'faq'].includes(a.section));
  el.innerHTML = `<div class="hb">${backLink('#/hub', t('m_hub'))}
    <div class="card"><div class="row sb"><div><h2 style="margin:0">${L('مقالات الدليل', 'Hub articles')}</h2><div class="muted small">${L('المسودة محدش من الفريق بيشوفها. المنشور بيظهر للناس اللي اخترتهم بس، بنفس قواعد السياسات.', 'Drafts are never shown to staff. Published articles appear only for the people you choose, with the same rules as policies.')}</div></div><button class="btn pri" id="newArt">${L('مقال جديد', 'New article')}</button></div>
      ${ready.length ? `<div class="note ${canPub ? 'info' : ''}" style="margin-top:12px">${canPub
        ? `${L(`فيه ${ready.length} دليل وسؤال عن استخدام التطبيق جاهزين كمسودة. اقراهم (دوس على أي واحد يفتح معاينة)، وبعدين انشرهم مرة واحدة.`, `${ready.length} guides and questions about using the app are ready as drafts. Read them (tap any one for a preview), then publish them in one go.`)} <button class="btn pri sm" id="pubReady" style="margin-inline-start:8px">${L(`انشر الـ ${ready.length}`, `Publish the ${ready.length}`)}</button>`
        : L('المقالات بتوصل للزملاء لما المدير التنفيذي ينشرها. انت تقدر تكتب وتعدل.', 'Articles reach staff when the CEO publishes them. You can write and edit them.')}</div>` : ''}</div>
    ${secs.map(s => { const list = j.articles.filter(a => a.section === s); if (!list.length) return '';
      return `<div class="hb-sec"><h2>${esc(L(...SECTIONS[s]))}</h2><span class="hint num">${list.filter(a => a.status === 'published').length}/${list.length}</span></div><div class="pl-group">${list.map(a => `<div class="pl-row"><div class="grow" data-prev="${a.id}"><div class="t">${esc(tx(a, 'title'))}</div>
        <div class="s">${esc(audienceLine(a.audience, j.people))}${a.policy_ids.length ? ' · ' + L('مرتبط بسياسة', 'linked to a policy') : ''}${a.updated_by_name ? ' · ' + L('آخر تعديل', 'last edit') + ' ' + esc(bi(a.updated_by_name)) + ' ' + fmtDate(a.updated_at) : ''}</div></div>
        <div class="chips">${a.status === 'published' ? `<span class="chip good">${L('منشور', 'Published')}</span>` : `<span class="chip">${L('مسودة', 'Draft')}</span>`}</div>
        <button class="btn ghost sm" data-edit="${a.id}">${t('edit')}</button>${canPub ? `<button class="btn ${a.status === 'published' ? 'ghost' : 'pri'} sm" data-pub="${a.id}">${a.status === 'published' ? L('رجعه مسودة', 'Back to draft') : L('انشر', 'Publish')}</button>` : ''}</div>`).join('')}</div>`; }).join('')}</div>`;
  $$('[data-prev]', el).forEach(r => r.addEventListener('click', () => location.hash = '#/hub/a/' + r.dataset.prev));
  $$('[data-pub]', el).forEach(b => b.addEventListener('click', async () => { const a = j.articles.find(x => x.id === +b.dataset.pub); try { await api('hubArticleStatus', { id: a.id, status: a.status === 'published' ? 'draft' : 'published' }); toast(a.status === 'published' ? L('رجع مسودة', 'Back to draft') : L('اتنشر', 'Published')); hubManage(el); } catch (e) { fail(e); } }));
  $('#pubReady') && $('#pubReady').addEventListener('click', async ev => { busy(ev.target, true); try { const r = await api('hubArticleStatus', { ids: ready.map(a => a.id), status: 'published' }); toast(L(`اتنشر ${r.published}`, `${r.published} published`)); hubManage(el); } catch (e) { fail(e); busy(ev.target, false); } });
  $$('[data-edit]', el).forEach(b => b.addEventListener('click', () => articleEdit(j.articles.find(x => x.id === +b.dataset.edit), j, () => hubManage(el))));
  $('#newArt').addEventListener('click', () => articleEdit(null, j, () => hubManage(el)));
}
async function articleEdit(a, j, done) {
  a = a || { section: 'guide', sort: 100, policy_ids: [], audience: {} };
  const { el, close } = modal({ wide: true, title: a.id ? t('edit') + ': ' + esc(tx(a, 'title')) : L('مقال جديد', 'New article'), body: `<div class="form two">
    <label class="f">${L('العنوان بالإنجليزي', 'Title (English)')}<input class="i" name="title" value="${esc(a.title || '')}"></label><label class="f">${L('العنوان بالعربي', 'Title (Arabic)')}<input class="i" name="title_ar" dir="rtl" value="${esc(a.title_ar || '')}"></label>
    <label class="f">${L('القسم', 'Section')}<select class="i" name="section">${Object.entries(SECTIONS).map(([k, v]) => `<option value="${k}" ${a.section === k ? 'selected' : ''}>${esc(L(...v))}</option>`).join('')}</select></label>
    <label class="f">${L('التصنيف', 'Category')}<select class="i" name="cat_key"><option value="">${L('من غير', 'None')}</option>${j.categories.map(c => `<option value="${esc(c.ckey)}" ${a.cat_key === c.ckey ? 'selected' : ''}>${esc(catName(c))}</option>`).join('')}</select></label>
    <label class="f">${L('الخلاصة بالإنجليزي', 'Short version (English)')}<textarea class="i" name="summary" rows="2">${esc(a.summary || '')}</textarea></label><label class="f">${L('الخلاصة بالعربي', 'Short version (Arabic)')}<textarea class="i" name="summary_ar" rows="2" dir="rtl">${esc(a.summary_ar || '')}</textarea></label>
    <div class="full"><b class="small">${L('النص بالإنجليزي', 'Text (English)')}</b>${rteHTML('body', '', 'ltr', 'Write here')}</div><div class="full"><b class="small">${L('النص بالعربي', 'Text (Arabic)')}</b>${rteHTML('body_ar', '', 'rtl', 'اكتب هنا')}</div>
    <label class="f">${L('مرتبط بسياسة (بيظهر كسؤال في صفحتها)', 'Linked policy (shown as a question on its page)')}<select class="i" name="policy" ><option value="">${L('من غير', 'None')}</option>${j.policies.map(p => `<option value="${p.id}" ${(a.policy_ids || [])[0] === p.id ? 'selected' : ''}>${esc(tx(p, 'title'))}</option>`).join('')}</select></label>
    <label class="f">${L('الترتيب', 'Order')}<input class="i num" type="number" name="sort" value="${a.sort ?? 100}"></label>
    <div class="full" id="audBox"></div></div>`,
    foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-go>${t('save')}</button>` });
  rteBind(el, { body: a.body || '', body_ar: a.body_ar || '' });
  const readAud = await audienceBlock($('#audBox', el), a.audience, j.people);
  $('[data-go]', el).addEventListener('click', async e => {
    busy(e.target, true);
    try { const f = formData(el); const rest = (a.policy_ids || []).slice(1).filter(id => id !== +f.policy); // the first link is the one in the list; others stay
      await api('hubArticleSave', { id: a.id || 0, ...f, policy_ids: f.policy ? [+f.policy, ...rest] : [], body: rteValue(el, 'body'), body_ar: rteValue(el, 'body_ar'), audience: readAud() });
      close(); toast(L('اتحفظ', 'Saved')); done(); } catch (er) { fail(er); busy(e.target, false); }
  });
}
