/* People of Shiply · Apps: every module this person may open as a colored tile, grouped like the sidebar,
   with what is waiting behind it. Built from menuItems() in core.js, so the tiles always match the sidebar.
   Home for the people who run teams (a slim Today strip and the grid), the #/apps page (top bar button,
   phone More), pinned favourites and the "Home shows" choice in My file. */
'use strict';

Object.assign(DICT, { m_apps: ['التطبيقات', 'Apps'] });
Object.assign(ERR, { too_many_pins: ['تقدر تثبت لحد 6 بس. شيل واحد الأول', 'You can pin up to 6. Unpin one first'], bad_pins: ['حصلت مشكلة. حدث الصفحة', 'Something went wrong. Refresh the page'] });

/* Each module keeps its own tone everywhere, picked from the Shiply palette so neighbours differ. */
const APP_TONES = {
  blue: ['#023FFC', '#3D6DFF', '#fff'], navy: ['#0B1A3E', '#2A3B70', '#fff'], deep: ['#0A1E7A', '#2C4BC0', '#fff'], teal: ['#08707F', '#17A2A6', '#fff'],
  green: ['#0E8A4A', '#2FB56E', '#fff'], lime: ['#9DBE0B', '#C3E13A', '#0B1A3E'], violet: ['#5232C8', '#7E62EE', '#fff'], sky: ['#AFC4FF', '#D6E1FF', '#0A1E7A'], amber: ['#B86E00', '#E39B1B', '#fff'],
};
const APP_TONE_OF = {
  mymonth: 'violet', attendance: 'green', requests: 'blue', documents: 'deep', hub: 'teal', policies: 'navy', kpis: 'amber', payslips: 'lime', cases: 'violet', me: 'sky', papers: 'deep',
  speakup: 'teal', reviews: 'amber', training: 'green', assets: 'navy', approvals: 'blue', team: 'teal', crm: 'violet', deals: 'amber', portfolio: 'teal', commission: 'lime',
  people: 'blue', org: 'navy', ladder: 'sky', reports: 'violet', 'company-attendance': 'green', restdays: 'teal', payroll: 'lime', register: 'deep', cfiles: 'amber', ctemplates: 'violet',
  contracts: 'navy', hiring: 'blue', interviews: 'teal', settlement: 'green', templates: 'sky', announcements: 'amber', sites: 'teal', settings: 'navy', audit: 'sky', roles: 'deep', servercheck: 'violet',
};
const appTone = k => APP_TONES[APP_TONE_OF[k]] || APP_TONES[Object.keys(APP_TONES)[[...k].reduce((a, c) => a + c.charCodeAt(0), 0) % 9]];
/** Both spellings match: lower case, Arabic letter forms folded, no diacritics. */
const appsNorm = s => String(s || '').toLowerCase().replace(/[ً-ْـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').trim();
/** The people who run teams or the company open on the Apps home; everyone else on My day (each person can change it in My file). */
const appsDefaultHome = () => { const me = App.me || {}; return ['ceo', 'hr', 'finance', 'admin'].includes(me.role) || me.is_manager ? 'apps' : 'day'; };
const appsHomeMode = () => (App.appsPrefs && App.appsPrefs.home) || appsDefaultHome();

/** The tiles: the sidebar's own items (same show rules), Home left out. */
function appsList() {
  return menuItems().filter(i => (i.show === undefined || i.show) && i.k !== 'home' && !i.soon).map(i => {
    const lk = i.l || 'm_' + i.k, d = DICT[lk] || [lk, lk];
    return { k: i.k, g: i.g, ic: i.ic, label: t(lk), words: appsNorm(d[0] + ' ' + d[1] + ' ' + i.k.replace(/-/g, ' ')), badgeKey: i.badge };
  });
}
async function appsLoad() {
  try { const j = await get('apps'); App.appsPrefs = j.prefs || { home: '', pins: [] }; App.appsCounts = j.counts || {}; App.appsPinMax = j.pin_max || 6; }
  catch (e) { App.appsPrefs = App.appsPrefs || { home: '', pins: [] }; App.appsCounts = App.appsCounts || {}; App.appsPinMax = 6; }
}
/** What waits behind a tile: the sidebar badge where the sidebar has one (so both always agree), else the server count. */
function appsCount(a) {
  if (a.badgeKey && App.badges[a.badgeKey] !== undefined) return +App.badges[a.badgeKey] || 0;
  return +(App.appsCounts || {})[a.k] || 0;
}
function appTile(a, pinned) {
  const [c1, c2, fg] = appTone(a.k), n = appsCount(a);
  const what = n ? L(`${n} مستنيين`, `${n} waiting`) : '';
  return `<a class="app-tile${pinned ? ' is-pin' : ''}" href="#/${a.k}" data-app="${esc(a.k)}" style="--a:${c1};--b:${c2};--f:${fg}" aria-label="${esc(a.label)}${n ? ' · ' + esc(what) : ''}">
    <span class="app-ic">${icon(a.ic)}</span>${n ? `<span class="app-b num">${n > 99 ? '99+' : n}</span>` : ''}<span class="app-pin" aria-hidden="true">${icon('pin')}</span>
    <span class="app-l">${esc(a.label)}</span></a>`;
}

/**
 * Draws the grid into box. opts.page: the #/apps page (Escape goes back, search takes focus on a computer).
 * Returns nothing; everything is wired here (search, keys, pins).
 */
function appsGrid(box, opts = {}) {
  const list = appsList(), byK = Object.fromEntries(list.map(a => [a.k, a]));
  let editing = false;
  const pins = () => ((App.appsPrefs || {}).pins || []).filter(k => byK[k]);
  const groups = [...new Set(list.map(a => a.g))];
  box.classList.add('apps');
  box.innerHTML = `<div class="apps-bar"><label class="apps-search">${icon('search')}<input type="search" id="appsQ" placeholder="${L('دور على تطبيق…', 'Find an app…')}" autocomplete="off" aria-label="${L('دور على تطبيق', 'Find an app')}"></label>
      <button class="btn ghost sm" id="appsEdit" aria-pressed="false">${icon('pin')} <span>${L('ثبت المفضلين', 'Pin favourites')}</span></button></div>
    <div class="note apps-editnote hidden" id="appsNote">${L(`دوس على أي تطبيق علشان تثبته أو تشيله. لحد ${App.appsPinMax || 6} تطبيقات بيظهروا الأول.`, `Tap a tile to pin or unpin it. Up to ${App.appsPinMax || 6} pinned tiles show first.`)}</div>
    <div id="appsBody"></div><div class="muted apps-none hidden" id="appsNone">${L('ملقيناش تطبيق بالاسم ده', 'No app matches that')}</div>`;
  const body = $('#appsBody', box), q = $('#appsQ', box);
  const draw = () => {
    const p = pins();
    const sec = (id, title, items, pinSec) => items.length ? `<section class="apps-grp" data-grp="${id}"><h2>${title}</h2><div class="apps-grid">${items.map(a => appTile(a, pinSec || p.includes(a.k))).join('')}</div></section>` : '';
    body.innerHTML = (p.length ? sec('pinned', `${icon('pin')} ${L('المثبتين', 'Pinned')}`, p.map(k => byK[k]), true) : '')
      + groups.map(g => sec(g, esc(t(g)), list.filter(a => a.g === g))).join('');
    filter();
  };
  const filter = () => {
    const w = appsNorm(q.value);
    let any = false;
    $$('.apps-grp', body).forEach(s => {
      let shown = 0;
      $$('.app-tile', s).forEach(tl => { const a = byK[tl.dataset.app]; const on = !w || a.words.includes(w); tl.classList.toggle('hidden', !on); if (on) shown++; });
      // while searching, pinned tiles are not shown twice
      s.classList.toggle('hidden', !shown || (!!w && s.dataset.grp === 'pinned'));
      if (shown && !(w && s.dataset.grp === 'pinned')) any = true;
    });
    $('#appsNone', box).classList.toggle('hidden', any);
  };
  q.addEventListener('input', filter);
  const tiles = () => $$('.app-tile', body).filter(x => !x.classList.contains('hidden') && !x.closest('.apps-grp.hidden'));
  /** Arrow keys move between tiles the way they look on screen (right to left in Arabic). */
  const move = (from, key) => {
    const all = tiles(); const i = all.indexOf(from); if (i < 0) return;
    const rtl = document.body.dir === 'rtl';
    if (key === 'ArrowRight' || key === 'ArrowLeft') { const step = (key === 'ArrowRight') !== rtl ? 1 : -1; const n = all[i + step]; if (n) n.focus(); return; }
    const r = from.getBoundingClientRect(), cx = r.left + r.width / 2, down = key === 'ArrowDown';
    const cand = all.filter(x => { const y = x.getBoundingClientRect().top; return down ? y > r.top + 8 : y < r.top - 8; });
    if (!cand.length) { if (!down) q.focus(); return; }
    const rowY = down ? Math.min(...cand.map(x => x.getBoundingClientRect().top)) : Math.max(...cand.map(x => x.getBoundingClientRect().top));
    const row = cand.filter(x => Math.abs(x.getBoundingClientRect().top - rowY) < 8);
    row.sort((a, b) => Math.abs(a.getBoundingClientRect().left + a.offsetWidth / 2 - cx) - Math.abs(b.getBoundingClientRect().left + b.offsetWidth / 2 - cx));
    row[0].focus();
  };
  box.addEventListener('keydown', e => {
    const tile = e.target.closest && e.target.closest('.app-tile');
    if (['ArrowRight', 'ArrowLeft', 'ArrowUp', 'ArrowDown'].includes(e.key)) {
      if (tile) { e.preventDefault(); move(tile, e.key); }
      else if (e.target === q && e.key === 'ArrowDown') { e.preventDefault(); const f = tiles()[0]; if (f) f.focus(); }
      return;
    }
    if (e.key === 'Enter' && e.target === q) { const f = tiles()[0]; if (f) { e.preventDefault(); if (editing) f.click(); else location.hash = f.getAttribute('href'); } return; }
    if (e.key === 'Escape') {
      if (q.value) { e.preventDefault(); q.value = ''; filter(); q.focus(); return; }
      if (editing) { e.preventDefault(); setEdit(false); return; }
      if (opts.page && !$('.modal')) { e.preventDefault(); if (App.appsFrom && App.appsFrom !== '#/apps') location.hash = App.appsFrom; else location.hash = '#/home'; }
    }
  });
  const setEdit = on => {
    editing = on; box.classList.toggle('editing', on);
    const b = $('#appsEdit', box); b.setAttribute('aria-pressed', on ? 'true' : 'false');
    b.innerHTML = on ? `✓ <span>${L('خلصت', 'Done')}</span>` : `${icon('pin')} <span>${L('ثبت المفضلين', 'Pin favourites')}</span>`;
    $('#appsNote', box).classList.toggle('hidden', !on);
  };
  $('#appsEdit', box).onclick = () => setEdit(!editing);
  body.addEventListener('click', async e => {
    const tl = e.target.closest('.app-tile'); if (!tl || !editing) return;
    e.preventDefault();
    const k = tl.dataset.app, cur = pins(), max = App.appsPinMax || 6;
    let next;
    if (cur.includes(k)) next = cur.filter(x => x !== k);
    else { if (cur.length >= max) return toast(errMsg('too_many_pins'), true); next = [...cur, k]; }
    try { const r = await api('appsPrefs', { pins: next }); App.appsPrefs = r.prefs; draw(); const again = $(`.apps-grp:not([data-grp=pinned]) .app-tile[data-app="${CSS.escape(k)}"]`, body); if (again) again.focus(); }
    catch (err) { fail(err); }
  });
  draw();
  if (opts.page && matchMedia('(hover: hover) and (pointer: fine)').matches) setTimeout(() => q.focus(), 0);
}

/* ---------- the #/apps page ---------- */
App.pages.apps = async (el) => {
  setTitle(t('m_apps'));
  await appsLoad();
  el.innerHTML = `<div class="apps-head"><h1>${t('m_apps')}</h1><span class="muted small">${L('كل اللي تقدر تفتحه، في مكان واحد', 'Everything you can open, in one place')}</span></div><div id="appsBox"></div>
    <p class="muted small apps-foot">${L('عايز الرئيسية تفتح على التطبيقات أو على يومي؟ غيرها من', 'Want Home to open on Apps or on My day? Change it in')} ${App.me.role === 'legal' ? '' : `<a href="#/me">${t('m_file')}</a>`}</p>`;
  if (App.me.role === 'legal') $('.apps-foot', el).remove();
  appsGrid($('#appsBox', el), { page: true });
};
/* remember where the grid was opened from, so Escape goes back there */
window.addEventListener('hashchange', e => { try { const from = new URL(e.oldURL).hash; if (location.hash === '#/apps' && from !== '#/apps') App.appsFrom = from || '#/home'; } catch { } });

/* ---------- Home ---------- */
/** The slim Today strip: check in (if this person checks in), approvals waiting, and the top of For you to do. */
async function todayStrip() {
  const me = App.me, tracks = +me.track_attendance !== 0;
  const [h, todo] = await Promise.all([tracks ? get('home').catch(() => null) : null, get('todo').catch(() => ({ items: [] }))]);
  const pills = [];
  if (tracks && h && h.today) {
    const td = h.today, rec = td.record;
    let s, act = '', cls = '';
    if (td.leave) { s = L('انت في إجازة النهارده', 'On leave today'); cls = 'off'; }
    else if (!td.workday) { s = L('يوم راحة', 'Rest day'); cls = 'off'; }
    else if (!rec || !rec.check_in) { s = L(`الشيفت ${td.shift[0]} إلى ${td.shift[1]}`, `Shift ${td.shift[0]} to ${td.shift[1]}`); act = L('سجل حضورك', 'Check in'); }
    else if (!rec.check_out) { s = L(`حضرت ${fmtTime(rec.check_in)}`, `In at ${fmtTime(rec.check_in)}`); act = L('سجل انصرافك', 'Check out'); cls = 'ok'; }
    else { s = L(`حضور ${fmtTime(rec.check_in)} · انصراف ${fmtTime(rec.check_out)}`, `In ${fmtTime(rec.check_in)} · Out ${fmtTime(rec.check_out)}`); cls = 'ok'; }
    pills.push(`<a class="tpill${act ? ' go' : ''}" href="#/attendance" data-tp="att"><span class="ico ${cls}">${icon('clock')}</span><span class="grow"><b>${act || L('الحضور', 'Attendance')}</b><span>${s}</span></span></a>`);
  }
  if (pageAllowed('approvals') && menuItems().some(i => i.k === 'approvals' && (i.show === undefined || i.show))) {
    const n = +App.badges.inbox || 0;
    pills.push(`<a class="tpill${n ? ' go' : ''}" href="#/approvals" data-tp="appr"><span class="ico ${n ? 'warn' : 'ok'}">${icon('check')}</span><span class="grow"><b><span class="num">${n}</span> ${L('مستنيين موافقتك', 'waiting for your approval')}</b><span>${n ? L('افتح الموافقات', 'Open approvals') : L('مفيش حاجة مستنية', 'Nothing waiting')}</span></span></a>`);
  }
  const items = todo.items || [], late = items.filter(i => i.overdue).length;
  pills.push(`<a class="tpill" href="#/home/day" data-tp="todo"><span class="ico ${items.length ? (late ? 'bad' : '') : 'ok'}">${icon('list')}</span><span class="grow"><b><span class="num">${items.length}</span> ${L('مطلوب منك', 'for you to do')}</b><span>${items.length ? (late ? L(`${late} متأخر`, `${late} overdue`) : L('شوف يومي', 'See my day')) : L('كله تمام', 'All clear')}</span></span></a>`);
  const top = items.slice(0, 3);
  const strip = document.createElement('div'); strip.className = 'tstrip'; strip.id = 'todayStrip';
  strip.innerHTML = `<div class="tpills">${pills.join('')}</div>${top.length ? `<div class="tlist">${top.map(i => `<a class="tline" href="${esc(i.link)}"><span class="tdot${i.overdue ? ' bad' : i.today ? ' warn' : ''}"></span><span class="grow">${esc(bi(i.title))}</span>${i.overdue ? `<span class="chip bad">${L('متأخر', 'overdue')}</span>` : i.due ? `<span class="chip">${fmtDate(i.due)}</span>` : ''}</a>`).join('')}${items.length > 3 ? `<a class="tline more" href="#/home/day">${L(`وكمان ${items.length - 3} في يومي`, `${items.length - 3} more in My day`)} ${App.lang === 'en' ? '→' : '←'}</a>` : ''}</div>` : ''}`;
  return strip;
}
function helloBlock(sw) {
  const me = App.me, hour = new Date().getHours();
  const hello = hour < 12 ? L('صباح الخير', 'Good morning') : L('مساء الخير', 'Good evening');
  return `<div class="hello apps-hello"><div><div class="d">${new Date().toLocaleDateString(App.lang === 'en' ? 'en-GB' : 'ar-EG-u-nu-latn', { weekday: 'long', day: 'numeric', month: 'long' })}</div>
    <h1>${hello}${L('، ', ', ')}${esc((nm(me) || '').split(' ')[0])} 👋</h1></div>${sw || ''}</div>`;
}
const homeSwitch = on => `<div class="hswitch" role="tablist" aria-label="${L('الرئيسية', 'Home')}"><a role="tab" href="#/home/apps" class="${on === 'apps' ? 'on' : ''}" aria-selected="${on === 'apps'}">${icon('grid')}<span>${t('m_apps')}</span></a><a role="tab" href="#/home/day" class="${on === 'day' ? 'on' : ''}" aria-selected="${on === 'day'}">${icon('list')}<span>${L('يومي', 'My day')}</span></a></div>`;
/** At the end of My day: the pinned tiles and a way to all apps. */
function allAppsCard() {
  const list = appsList(), byK = Object.fromEntries(list.map(a => [a.k, a]));
  const pins = ((App.appsPrefs || {}).pins || []).filter(k => byK[k]);
  const c = document.createElement('div'); c.className = 'card allapps'; c.id = 'allApps';
  c.innerHTML = `<div class="row sb" style="flex-wrap:wrap;gap:8px"><h3 style="margin:0">${pins.length ? L('تطبيقاتك المثبتة', 'Your pinned apps') : L('كل تطبيقاتك', 'All your apps')}</h3><a class="btn pri sm" href="#/apps" id="allAppsBtn">${icon('grid')} ${L('كل التطبيقات', 'All apps')}</a></div>
    ${pins.length ? `<div class="apps-grid apps-mini">${pins.map(k => appTile(byK[k], true)).join('')}</div>` : `<p class="muted small" style="margin:6px 0 0">${L(`${list.length} تطبيق مفتوحين ليك. تقدر تثبت المفضلين علشان يظهروا هنا.`, `${list.length} apps are open to you. Pin your favourites and they show here.`)}</p>`}`;
  return c;
}
{
  const inner = App.pages.home;
  App.pages.home = async (el, arg) => {
    await appsLoad();
    const me = App.me;
    // the lawyer keeps their own home, with their few apps under it
    if (me.role === 'legal') {
      await inner(el, arg);
      const sec = document.createElement('div'); sec.className = 'apps-home'; sec.style.marginTop = '18px';
      sec.innerHTML = `<div class="sec" style="margin-top:0"><h2>${t('m_apps')}</h2></div><div id="appsBox"></div>`; el.appendChild(sec); appsGrid($('#appsBox', sec));
      return;
    }
    const mode = arg === 'apps' || arg === 'day' ? arg : appsHomeMode();
    if (mode === 'day') {
      await inner(el, arg);
      const hello = $('.hello', el);
      if (hello && hello.firstElementChild && !$('.hswitch', hello)) hello.firstElementChild.insertAdjacentHTML('beforeend', homeSwitch('day'));
      el.appendChild(allAppsCard());
      if (arg === 'day' && location.hash.includes('#todo')) $('#todo', el)?.scrollIntoView();
      return;
    }
    setTitle(t('m_home'));
    el.innerHTML = helloBlock(homeSwitch('apps')) + `<div class="apps-home" id="appsHome"><div id="appsBox"></div></div>`;
    const strip = await todayStrip();
    if (!el.isConnected) return;
    $('.hello', el).after(strip);
    appsGrid($('#appsBox', el));
    // Getting started (CEO and HR on a new company), the first week list and the phone alerts invitation stay on Home, above the grid
    if (['ceo', 'hr', 'admin'].includes(me.role) && typeof setupCard === 'function') {
      const j = await setupCard(el);
      if (j && j.setup_account) { el.innerHTML = ''; return inner(el, arg); } // the setup account is not a person: its home is only the setup steps
    }
    if (me.role !== 'ceo' && typeof firstWeekCard === 'function') await firstWeekCard(el).catch(() => {});
    if (typeof pushCard === 'function') await pushCard(el, 'home').catch(() => {});
    const hello = $('.hello', el); if (hello) hello.after(strip); // the strip stays right under the greeting
  };
}

/* ---------- My file: what Home shows ---------- */
{
  const inner = App.pages.me;
  App.pages.me = async (el, arg) => {
    await inner(el, arg);
    if (!App.me || App.me.role === 'legal') return;
    await appsLoad();
    const cur = appsHomeMode(), def = appsDefaultHome();
    const card = document.createElement('div'); card.className = 'card'; card.id = 'homePref'; card.style.marginTop = '14px';
    const opt = (v, ic, title, sub) => `<label class="hpref${cur === v ? ' on' : ''}"><input type="radio" name="homeShows" value="${v}" ${cur === v ? 'checked' : ''}><span class="si">${icon(ic)}</span><span class="grow"><b>${title}${def === v ? ` <span class="chip">${L('الأساسي', 'default')}</span>` : ''}</b><span class="muted small">${sub}</span></span></label>`;
    card.innerHTML = `<h3>${L('الرئيسية بتفتح على', 'Home shows')}</h3><div class="hprefs">
      ${opt('apps', 'grid', t('m_apps'), L('شريط النهارده وتحته كل تطبيقاتك', 'A slim Today strip with all your apps under it'))}
      ${opt('day', 'list', L('يومي', 'My day'), L('حضورك، المطلوب منك، الإعلانات والطلبات السريعة', 'Your attendance, what you need to do, announcements and quick requests'))}</div>`;
    el.appendChild(card);
    $$('input[name=homeShows]', card).forEach(r => r.onchange = async () => {
      try { const j = await api('appsPrefs', { home: r.value }); App.appsPrefs = j.prefs; $$('.hpref', card).forEach(x => x.classList.toggle('on', x.querySelector('input').checked)); toast(L('اتحفظ. الرئيسية هتفتح كده من دلوقتي', 'Saved. Home opens this way from now on')); }
      catch (e) { fail(e); }
    });
  };
}
