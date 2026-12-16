/* People of Shiply · sign in safety: second step at sign in, setting up an authenticator app, forgot password,
   and the HR or CEO buttons on a person's page (unlock sign in, reset two step). */
'use strict';

/* ---------- second step at sign in ---------- */
function showTwoStep() {
  const box = $('#loginBox');
  box.innerHTML = `<h2>${L('الدخول بخطوتين', 'Two step sign in')}</h2>
    <p class="hint">${L('افتح تطبيق التحقق على موبايلك واكتب الكود اللي ظاهر دلوقتي (6 أرقام). لو موبايلك مش معاك اكتب كود من الأكواد الاحتياطية.', 'Open the authenticator app on your phone and type the code showing now (6 digits). Without your phone, type one of your backup codes.')}</p>
    <label class="f">${L('الكود', 'Code')}<input class="i num" id="tsc" inputmode="numeric" autocomplete="one-time-code" maxlength="12" dir="ltr" style="text-align:start;letter-spacing:3px"></label>
    <button class="btn pri lg" id="tsgo">${t('enter')}</button>
    <button class="btn ghost sm" id="tsback" style="align-self:flex-start">${t('back')}</button>`;
  const go = async () => {
    const code = $('#tsc').value.trim(); if (!code) return;
    busy($('#tsgo'), true);
    try { afterLogin(await api('twoStepLogin', { code })); } catch (e) { fail(e); if (e.code === 'login_required' || e.code === 'account_locked') App.render(); } finally { busy($('#tsgo'), false); }
  };
  $('#tsgo').onclick = go; $('#tsc').onkeydown = e => { if (e.key === 'Enter') go(); };
  $('#tsback').onclick = () => App.render();
  $('#tsc').focus();
}

/* ---------- setting up the app (at sign in when the role needs it, or from My file) ---------- */
async function showTwoStepSetup(box, atLogin, done) {
  box.innerHTML = '<div class="empty">…</div>';
  let j; try { j = await api('twoStepBegin'); } catch (e) { fail(e); if (atLogin) App.render(); return; }
  box.innerHTML = `<h2 style="margin-top:0">${L('ظبط الدخول بخطوتين', 'Set up two step sign in')}</h2>
    <p class="hint">${atLogin ? L('علشان دورك بيشوف بيانات حساسة، الدخول محتاج خطوة تانية: كود من تطبيق على موبايلك. ده بياخد دقيقة واحدة.', 'Your role sees sensitive data, so signing in needs a second step: a code from an app on your phone. It takes one minute.') : L('بعد ما تظبطه، كل مرة تدخل هتكتب كود من تطبيق على موبايلك بعد الرقم السري.', 'Once it is on, each sign in asks for a code from an app on your phone after your password.')}</p>
    <ol class="small" style="padding-inline-start:18px;line-height:1.7">
      <li>${L('نزل تطبيق تحقق: Google Authenticator أو Microsoft Authenticator.', 'Install an authenticator app: Google Authenticator or Microsoft Authenticator.')}</li>
      <li>${L('في التطبيق اختار "إضافة حساب" وصور الكود ده، أو اكتب المفتاح بإيدك، أو افتح الرابط من موبايلك.', 'In the app choose "add account" and scan this code, or type the key by hand, or open the link on your phone.')}</li>
      <li>${L('اكتب الكود اللي هيظهر في التطبيق (6 أرقام).', 'Type the code the app shows (6 digits).')}</li></ol>
    <div id="tsqr" style="display:flex;justify-content:center;margin:6px 0"></div>
    <div class="card" style="text-align:center;padding:10px"><div class="small muted">${L('المفتاح', 'Key')}</div><b class="num" dir="ltr" style="font-size:17px;letter-spacing:1px;word-break:break-all">${esc(j.secret)}</b>
      <div style="margin-top:6px"><a class="small" href="${esc(j.otpauth)}">${L('افتح في تطبيق التحقق (من الموبايل)', 'Open in the authenticator app (on your phone)')}</a></div></div>
    <label class="f">${L('الكود من التطبيق', 'Code from the app')}<input class="i num" id="tsn" inputmode="numeric" autocomplete="one-time-code" maxlength="6" dir="ltr" style="text-align:start;letter-spacing:3px"></label>
    <button class="btn pri lg" id="tsok">${L('شغله', 'Turn it on')}</button>
    ${atLogin ? `<button class="btn ghost sm" id="tsback" style="align-self:flex-start">${t('back')}</button>` : ''}`;
  if (window.qrSvg) { try { $('#tsqr', box).innerHTML = qrSvg(j.otpauth, 4); } catch (e) { } }
  $('#tsback', box) && ($('#tsback', box).onclick = () => App.render());
  $('#tsok', box).onclick = async () => {
    busy($('#tsok', box), true);
    try {
      const r = await api('twoStepConfirm', { code: $('#tsn', box).value.trim() });
      box.innerHTML = `<h2 style="margin-top:0">${L('اشتغل!', 'It is on!')}</h2>
        <p class="hint">${L('دي 10 أكواد احتياطية. كل كود بيشتغل مرة واحدة لو موبايلك مش معاك. اكتبهم أو اطبعهم وحطهم في مكان آمن، مش هيظهروا تاني.', 'Here are 10 backup codes. Each works once if you do not have your phone. Write them down or print them and keep them somewhere safe: they will not be shown again.')}</p>
        <div class="card num" dir="ltr" id="tsbk" style="columns:2;font-size:16px;line-height:1.9;text-align:start">${r.backup_codes.map(c => `<div>${esc(c)}</div>`).join('')}</div>
        <button class="btn pri lg" id="tsfin">${L('حفظتهم، كمل', 'I saved them, continue')}</button>`;
      $('#tsfin', box).onclick = () => { if (atLogin) afterLogin(r); else { App.me.two_step = true; if (done) done(); } };
    } catch (e) { fail(e); busy($('#tsok', box), false); }
  };
  $('#tsn', box).focus();
}

/* ---------- forgot password ---------- */
function showForgot(code) {
  const box = $('#loginBox');
  box.innerHTML = `<h2>${L('نسيت الرقم السري', 'Forgot your password')}</h2>
    <p class="hint">${L('اكتب كود الموظف. لو حسابك متوصل بسلاك هيوصلك كود تغيير هناك.', 'Type your employee code. If your account is linked to Slack, a reset code will reach you there.')}</p>
    <label class="f">${t('code')}<input class="i num" id="fc" value="${esc(code || '')}" placeholder="S-001" style="text-align:start"></label>
    <button class="btn pri lg" id="fgo">${L('ابعت الكود', 'Send the code')}</button>
    <button class="btn ghost sm" id="fback" style="align-self:flex-start">${t('back')}</button>`;
  $('#fback').onclick = () => App.render();
  $('#fgo').onclick = async () => {
    const c = $('#fc').value.trim(); if (!c) return;
    busy($('#fgo'), true);
    try {
      const r = await api('resetStart', { code: c });
      if (r.via === 'hr') {
        box.innerHTML = `<h2>${L('اطلب من الموارد البشرية', 'Ask HR')}</h2><p>${L('اطلب من الموارد البشرية كود تفعيل جديد. أول ما تدخل بيه هتختار رقم سري جديد.', 'Ask HR for a new activation code. Sign in with it and you will choose a new password.')}</p><button class="btn pri" id="fback">${t('back')}</button>`;
        $('#fback').onclick = () => App.render(); return;
      }
      box.innerHTML = `<h2>${L('اكتب الكود اللي وصلك', 'Type the code you received')}</h2>
        <p class="hint">${L('لو حسابك متوصل بسلاك بعتنالك كود هناك، بيشتغل مرة واحدة خلال 30 دقيقة. موصلكش حاجة في دقايق؟ اطلب من الموارد البشرية كود تفعيل جديد.', 'If your account is linked to Slack, we sent you a code there. It works once, within 30 minutes. Nothing after a few minutes? Ask HR for a new activation code.')}</p>
        <label class="f">${L('كود التغيير', 'Reset code')}<input class="i num" id="fr" autocomplete="one-time-code" dir="ltr" style="text-align:start;letter-spacing:2px"></label>
        <label class="f">${t('newPin')}<input class="i" id="f1" type="password" autocomplete="new-password"></label>
        <label class="f">${t('confirmPin')}<input class="i" id="f2" type="password" autocomplete="new-password"></label>
        <button class="btn pri lg" id="fset">${t('save')}</button><button class="btn ghost sm" id="fback" style="align-self:flex-start">${t('back')}</button>`;
      $('#fback').onclick = () => App.render();
      $('#fset').onclick = async () => {
        if ($('#f1').value !== $('#f2').value) return toast(L('الرقمين مش زي بعض', 'Passwords do not match'), true);
        busy($('#fset'), true);
        try { await api('resetFinish', { code: c, reset: $('#fr').value, pin: $('#f1').value }); toast(L('اتغير. ادخل بالرقم السري الجديد', 'Changed. Sign in with your new password')); App.render(); setTimeout(() => { const i = $('#lc'); if (i) i.value = c; }, 0); }
        catch (e) { fail(e); busy($('#fset'), false); }
      };
    } catch (e) { fail(e); busy($('#fgo'), false); }
  };
}

/* ---------- My file: the two step card; a person's page: unlock and reset ---------- */
function twoStepDialog() {
  const on = !!App.me.two_step, req = !!App.me.two_step_required;
  const { el, close } = modal({ title: L('الدخول بخطوتين', 'Two step sign in'), body: `<div id="tsBox" class="form">
      <p>${on ? `<span class="chip good">${L('شغال', 'On')}</span> ${L('كل مرة تدخل هتكتب كود من تطبيق التحقق بعد الرقم السري.', 'Each sign in asks for a code from your authenticator app after your password.')}` : `<span class="chip">${L('مقفول', 'Off')}</span> ${L('شغله علشان محدش يدخل حسابك حتى لو عرف الرقم السري.', 'Turn it on so nobody gets into your account even if they learn your password.')}`}</p>
      ${req ? `<p class="muted small">${L('دورك لازم يستخدمه.', 'Your role must use it.')}</p>` : ''}
      ${on && !req ? `<label class="f">${L('الرقم السري', 'Password')}<input class="i" type="password" name="pin"></label><label class="f">${L('الكود من التطبيق', 'Code from the app')}<input class="i num" name="code" inputmode="numeric" maxlength="6" dir="ltr"></label>` : ''}</div>`,
    foot: on ? (req ? `<button class="btn pri" data-x>${t('close')}</button>` : `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn bad" data-off>${L('اقفله', 'Turn it off')}</button>`)
      : `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-on>${L('ظبطه دلوقتي', 'Set it up now')}</button>` });
  const off = $('[data-off]', el); if (off) off.onclick = async () => { try { await api('twoStepOff', formData(el)); App.me.two_step = false; toast(L('اتقفل', 'Turned off')); close(); } catch (e) { fail(e); } };
  const onB = $('[data-on]', el); if (onB) onB.onclick = () => { $('.ft', el) && ($('.ft', el).innerHTML = ''); showTwoStepSetup($('#tsBox', el), false, () => { toast(L('الدخول بخطوتين شغال', 'Two step sign in is on')); close(); }); };
}
/** Extra buttons on the person page: wired by employeeView in pages-manage.js. */
function securityButtons(e, self) {
  const me = App.me; if (!me) return '';
  if (self) return `<button class="btn ghost" id="tfa">${L('الدخول بخطوتين', 'Two step sign in')}${me.two_step ? ' ✓' : ''}</button>`;
  if (!['hr', 'ceo'].includes(me.role)) return '';
  return (e.locked_until ? `<button class="btn yel" id="unlock">${L('افتح الدخول', 'Unlock sign in')}</button>` : '') +
    (e.two_step ? `<button class="btn ghost" id="tfareset">${L('إعادة ضبط الدخول بخطوتين', 'Reset two step sign in')}</button>` : '');
}
function bindSecurityButtons(e, reload) {
  $('#tfa') && ($('#tfa').onclick = twoStepDialog);
  $('#unlock') && ($('#unlock').onclick = async () => { try { await api('loginUnlock', { id: e.id }); toast(L('الدخول اتفتح', 'Sign in unlocked')); reload(); } catch (er) { fail(er); } });
  $('#tfareset') && ($('#tfareset').onclick = async () => {
    if (!await confirmBox(L('الشخص ده هيظبط الدخول بخطوتين من الأول في أول دخول. استخدمها لو موبايله ضاع.', 'This person will set up two step sign in again at next sign in. Use it when their phone is lost.'))) return;
    try { await api('twoStepReset', { id: e.id }); toast(L('اتعمل', 'Done')); reload(); } catch (er) { fail(er); }
  });
}

/* ---------- Settings: which roles must use two step sign in (the CEO) ---------- */
(() => {
  const base = App.pages.settings; if (!base) return;
  App.pages.settings = async (el, arg) => {
    await base(el, arg);
    if (!App.me || App.me.role !== 'ceo') return;
    const s = (await get('settings')).settings.two_step || { roles: [] };
    const card = document.createElement('div'); card.className = 'card'; card.style.marginBottom = '16px';
    card.innerHTML = `<h3>${L('الدخول بخطوتين', 'Two step sign in')}</h3><p class="muted small">${L('الأدوار دي لازم تكتب كود من تطبيق على الموبايل بعد الرقم السري. كل واحد هيتطلب منه يظبطه في أول دخول.', 'These roles must type a code from an app on their phone after the password. Each person is asked to set it up at their next sign in.')}</p>
      <div class="row" style="flex-wrap:wrap;gap:12px">${['ceo', 'finance', 'hr', 'admin', 'sales_manager', 'account_manager', 'sales', 'employee'].map(r => `<label class="check"><input type="checkbox" data-tsr="${r}" ${s.roles.includes(r) ? 'checked' : ''}> ${t('role_' + r)}</label>`).join('')}</div>
      <button class="btn pri sm" id="tsSave" style="margin-top:10px">${t('save')}</button>`;
    el.prepend(card);
    $('#tsSave', card).onclick = async () => { try { await api('settingsSave', { key: 'two_step', value: { roles: $$('[data-tsr]', card).filter(x => x.checked).map(x => x.dataset.tsr) } }); toast(L('اتحفظ', 'Saved')); } catch (e) { fail(e); } };
  };
})();

/* QR code (byte mode, error correction level M, versions 1 to 15), drawn as SVG on the device: the two step sign in
   key never leaves the browser for an outside service. Follows ISO/IEC 18004 (after Project Nayuki's public domain design). */
function qrMatrix(text) {
  const ECC = [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24], BLOCKS = [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10];
  const bytes = [...new TextEncoder().encode(text)];
  const raw = v => { let r = (16 * v + 128) * v + 64; if (v >= 2) { const n = Math.floor(v / 7) + 2; r -= (25 * n - 10) * n - 55; if (v >= 7) r -= 36; } return r; };
  const dataCap = v => Math.floor(raw(v) / 8) - ECC[v] * BLOCKS[v];
  let ver = 1; while (ver <= 15 && 4 + (ver < 10 ? 8 : 16) + bytes.length * 8 > dataCap(ver) * 8) ver++;
  if (ver > 15) throw new Error('too long');
  // data bits
  const bits = []; const put = (v, n) => { for (let i = n - 1; i >= 0; i--) bits.push((v >>> i) & 1); };
  put(4, 4); put(bytes.length, ver < 10 ? 8 : 16); bytes.forEach(b => put(b, 8));
  const cap = dataCap(ver) * 8; put(0, Math.min(4, cap - bits.length)); put(0, (8 - bits.length % 8) % 8);
  for (let p = 0xEC; bits.length < cap; p ^= 0xEC ^ 0x11) put(p, 8);
  const data = []; for (let i = 0; i < bits.length; i += 8) data.push(parseInt(bits.slice(i, i + 8).join(''), 2));
  // Reed Solomon over GF(256)
  const mul = (x, y) => { let z = 0; for (let i = 7; i >= 0; i--) { z = (z << 1) ^ ((z >>> 7) * 0x11D); z ^= ((y >>> i) & 1) * x; } return z; };
  const div = []; for (let i = 0; i < ECC[ver] - 1; i++) div.push(0); div.push(1);
  for (let i = 0, root = 1; i < ECC[ver]; i++) { for (let j = 0; j < div.length; j++) { div[j] = mul(div[j], root); if (j + 1 < div.length) div[j] ^= div[j + 1]; } root = mul(root, 0x02); }
  const rem = d => { const r = div.map(() => 0); d.forEach(b => { const f = b ^ r.shift(); r.push(0); div.forEach((c, i) => r[i] ^= mul(c, f)); }); return r; };
  const nb = BLOCKS[ver], total = Math.floor(raw(ver) / 8), nShort = nb - total % nb, shortLen = Math.floor(total / nb), blocks = [];
  for (let i = 0, k = 0; i < nb; i++) { const d = data.slice(k, k + shortLen - ECC[ver] + (i < nShort ? 0 : 1)); k += d.length; const e = rem(d); if (i < nShort) d.push(0); blocks.push(d.concat(e)); }
  const cw = []; for (let i = 0; i < blocks[0].length; i++) blocks.forEach((b, j) => { if (i !== shortLen - ECC[ver] || j >= nShort) cw.push(b[i]); });
  // modules
  const size = ver * 4 + 17, M = [...Array(size)].map(() => Array(size).fill(false)), F = [...Array(size)].map(() => Array(size).fill(false));
  const set = (x, y, d) => { M[y][x] = d; F[y][x] = true; };
  for (let i = 0; i < size; i++) { set(6, i, i % 2 === 0); set(i, 6, i % 2 === 0); }
  const finder = (x, y) => { for (let dy = -4; dy <= 4; dy++) for (let dx = -4; dx <= 4; dx++) { const d = Math.max(Math.abs(dx), Math.abs(dy)), xx = x + dx, yy = y + dy; if (xx >= 0 && xx < size && yy >= 0 && yy < size) set(xx, yy, d !== 2 && d !== 4); } };
  finder(3, 3); finder(size - 4, 3); finder(3, size - 4);
  if (ver > 1) {
    const n = Math.floor(ver / 7) + 2, step = Math.ceil((ver * 4 + 4) / (n * 2 - 2)) * 2, pos = [6];
    for (let p = ver * 4 + 10; pos.length < n; p -= step) pos.splice(1, 0, p);
    pos.forEach((a, i) => pos.forEach((b, j) => { if ((i === 0 && j === 0) || (i === 0 && j === n - 1) || (i === n - 1 && j === 0)) return; for (let dy = -2; dy <= 2; dy++) for (let dx = -2; dx <= 2; dx++) set(a + dx, b + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1); }));
  }
  const format = mask => {
    const d = (0 << 3) | mask; let r = d; for (let i = 0; i < 10; i++) r = (r << 1) ^ ((r >>> 9) * 0x537);
    const b = ((d << 10) | r) ^ 0x5412, g = i => ((b >>> i) & 1) !== 0;
    for (let i = 0; i <= 5; i++) set(8, i, g(i));
    set(8, 7, g(6)); set(8, 8, g(7)); set(7, 8, g(8));
    for (let i = 9; i < 15; i++) set(14 - i, 8, g(i));
    for (let i = 0; i < 8; i++) set(size - 1 - i, 8, g(i));
    for (let i = 8; i < 15; i++) set(8, size - 15 + i, g(i));
    set(8, size - 8, true);
  };
  format(0);
  if (ver >= 7) {
    let r = ver; for (let i = 0; i < 12; i++) r = (r << 1) ^ ((r >>> 11) * 0x1F25);
    const b = (ver << 12) | r;
    for (let i = 0; i < 18; i++) { const bit = ((b >>> i) & 1) !== 0, a = size - 11 + i % 3, c = Math.floor(i / 3); set(a, c, bit); set(c, a, bit); }
  }
  let i = 0;
  for (let right = size - 1; right >= 1; right -= 2) {
    if (right === 6) right = 5;
    for (let v = 0; v < size; v++) for (let j = 0; j < 2; j++) {
      const x = right - j, up = ((right + 1) & 2) === 0, y = up ? size - 1 - v : v;
      if (!F[y][x] && i < cw.length * 8) { M[y][x] = ((cw[i >>> 3] >>> (7 - (i & 7))) & 1) !== 0; i++; }
    }
  }
  const masks = [(x, y) => (x + y) % 2, (x, y) => y % 2, (x, y) => x % 3, (x, y) => (x + y) % 3, (x, y) => (Math.floor(x / 3) + Math.floor(y / 2)) % 2,
    (x, y) => x * y % 2 + x * y % 3, (x, y) => (x * y % 2 + x * y % 3) % 2, (x, y) => ((x + y) % 2 + x * y % 3) % 2];
  const apply = m => { for (let y = 0; y < size; y++) for (let x = 0; x < size; x++) if (!F[y][x] && masks[m](x, y) === 0) M[y][x] = !M[y][x]; };
  const penalty = () => { // runs, 2x2 blocks and balance (enough to avoid the worst masks)
    let p = 0, dark = 0;
    for (let a = 0; a < size; a++) for (const line of [M[a], M.map(r => r[a])]) { let run = 1; for (let b = 1; b <= size; b++) { if (b < size && line[b] === line[b - 1]) run++; else { if (run >= 5) p += run - 2; run = 1; } } }
    for (let y = 0; y < size - 1; y++) for (let x = 0; x < size - 1; x++) { const c = M[y][x]; if (c === M[y][x + 1] && c === M[y + 1][x] && c === M[y + 1][x + 1]) p += 3; }
    M.forEach(r => r.forEach(c => { if (c) dark++; }));
    return p + Math.floor(Math.abs(dark * 20 - size * size * 10) / (size * size)) * 10;
  };
  let best = 0, bestP = Infinity;
  for (let m = 0; m < 8; m++) { apply(m); format(m); const p = penalty(); if (p < bestP) { bestP = p; best = m; } apply(m); }
  apply(best); format(best);
  return M;
}
function qrSvg(text, scale) {
  const M = qrMatrix(text), n = M.length, q = 4, s = scale || 4; let d = '';
  M.forEach((r, y) => r.forEach((c, x) => { if (c) d += `M${x + q} ${y + q}h1v1h-1z`; }));
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${n + 2 * q} ${n + 2 * q}" width="${(n + 2 * q) * s}" height="${(n + 2 * q) * s}" shape-rendering="crispEdges" role="img" aria-label="QR"><rect width="100%" height="100%" fill="#fff"/><path d="${d}" fill="#000"/></svg>`;
}
