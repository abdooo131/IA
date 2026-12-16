/* People of Shiply · Home is the app tiles, nothing else (the way Odoo works).
   Each big tile is an app: a group of related pages (NAV_GROUPS in core.js). Tapping it opens the app's page of
   small tiles, one per page; every page then shows the app's top bar with its pages as tabs.
   A person only sees the apps and pages they may open; a badge is what waits for them (api/modules/apps.php).
   One slim line may sit above the tiles: Getting started, while that list is unfinished (#/start). */
'use strict';

Object.assign(DICT, { m_apps: ['التطبيقات', 'Apps'], m_start: ['خطوات البداية', 'Getting started'] });

/* Each app and each page keeps its own tone everywhere, picked from the Shiply palette so neighbours differ. */
const APP_TONES = {
  blue: ['#023FFC', '#3D6DFF', '#fff'], navy: ['#0B1A3E', '#2A3B70', '#fff'], deep: ['#0A1E7A', '#2C4BC0', '#fff'], teal: ['#08707F', '#17A2A6', '#fff'],
  green: ['#0E8A4A', '#2FB56E', '#fff'], lime: ['#9DBE0B', '#C3E13A', '#0B1A3E'], violet: ['#5232C8', '#7E62EE', '#fff'], sky: ['#AFC4FF', '#D6E1FF', '#0A1E7A'], amber: ['#B86E00', '#E39B1B', '#fff'],
};
const APP_TONE_OF = {
  // the apps
  'g:time': 'green', 'g:work': 'violet', 'g:people': 'blue', 'g:docs': 'deep', 'g:sales': 'amber', 'g:company': 'teal', 'g:settings': 'navy',
  // the pages
  today: 'blue', mymonth: 'violet', attendance: 'green', requests: 'blue', documents: 'deep', hub: 'teal', policies: 'navy', kpis: 'amber', payslips: 'lime', cases: 'violet', me: 'sky', papers: 'deep',
  speakup: 'teal', reviews: 'amber', training: 'green', assets: 'navy', approvals: 'blue', team: 'teal', crm: 'violet', deals: 'amber', portfolio: 'teal', commission: 'lime',
  people: 'blue', org: 'navy', ladder: 'sky', reports: 'violet', 'company-attendance': 'green', restdays: 'teal', payroll: 'lime', register: 'deep', cfiles: 'amber', ctemplates: 'violet',
  contracts: 'navy', hiring: 'blue', interviews: 'teal', contacts: 'amber', settlement: 'green', templates: 'sky', announcements: 'amber', sites: 'teal', settings: 'navy', audit: 'sky', roles: 'deep', servercheck: 'violet',
};
const appTone = k => APP_TONES[APP_TONE_OF[k]] || APP_TONES.blue;

/** One tile: a big one for an app on Home, a small one for a page inside an app. */
function appTile(href, key, toneKey, ic, label, n, small) {
  const [c1, c2, fg] = appTone(toneKey);
  return `<a class="app-tile${small ? ' sm' : ''}" href="${href}" data-app="${esc(key)}" style="--a:${c1};--b:${c2};--f:${fg}" aria-label="${esc(label)}${n ? ' · ' + esc(L(`${n} مستنيين`, `${n} waiting`)) : ''}">
    <span class="app-ic">${icon(ic)}${n ? `<span class="app-b num">${n > 99 ? '99+' : n}</span>` : ''}</span><span class="app-l">${esc(label)}</span></a>`;
}
/** Updates the badges on the tiles already on screen (the minute refresh in core.js). */
function navPaint() {
  const gs = navGroups();
  $$('#page .app-tile').forEach(a => {
    const k = a.dataset.app, g = gs.find(x => x.k === k);
    const n = a.classList.contains('sm') ? navCount(k) : g ? navGroupCount(g) : 0;
    const ic = $('.app-ic', a); let b = $('.app-b', ic);
    if (!n) { if (b) b.remove(); return; }
    if (!b) { b = document.createElement('span'); b.className = 'app-b num'; ic.appendChild(b); }
    b.textContent = n > 99 ? '99+' : n;
  });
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

/* ---------- Home: the app tiles ---------- */
App.pages.home = async (el) => {
  setTitle(t('m_home'));
  // the setup account is not a person: its Home is only its setup steps (each step opens its page) until the CEO is added.
  // It is asked before anything is drawn, so no tile ever shows and then goes.
  if (App.me.code === 'ADMIN' && typeof setupCard === 'function') {
    const s = await get('setup').catch(() => null);
    if (!el.isConnected) return;
    if (s && s.setup_account) { el.innerHTML = '<div class="home-apps" id="setupHome"></div>'; await setupCard($('#setupHome', el)); return; }
  }
  // the tiles are drawn at once (the last known badges, if any); the badges and the Getting started line then fill in place,
  // in a slot that keeps its height, so nothing jumps on a slow network
  const gs = navGroups();
  el.innerHTML = `<div class="home-apps"><div class="start-slot" id="startSlot"></div><div class="tiles" id="appTiles">${gs.map(g => appTile('#/apps/' + g.k, g.k, 'g:' + g.k, g.ic, g.label, navGroupCount(g))).join('')}</div></div>`;
  const [, st] = await Promise.all([navLoad(), startLine()]);
  if (!el.isConnected || !$('#appTiles', el)) return;
  navPaint();
  const slot = $('#startSlot', el); if (slot && st.html) slot.innerHTML = st.html;
  $('.home-apps', el).dataset.ready = '1';
};

/* ---------- an app: its pages as small tiles ---------- */
App.pages.apps = async (el, arg) => {
  const g = navGroups().find(x => x.k === arg);
  if (!g) { location.replace('#/home'); return; }
  setTitle(g.label);
  el.innerHTML = `<div class="home-apps"><div class="tiles small" id="pageTiles">${g.pages.map(p => appTile('#/' + p.k, p.k, p.k, p.ic, p.label, navCount(p.k), true)).join('')}</div></div>`;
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
