<?php
// Login with employee code + PIN; first login uses a one time activation code from HR.
declare(strict_types=1);

/* ---------- sign in limits ----------
   Per account: 5 wrong tries lock that account for 15 minutes, whatever the IP (so one office IP cannot lock out a colleague
   by mistake, and a guesser cannot switch IPs). The person and HR are told; HR or the CEO can unlock from the person's page.
   Per IP: 30 wrong tries an hour across all accounts (against password spraying). */
const LOCK_TRIES = 5, LOCK_SECONDS = 900, IP_FAILS_PER_HOUR = 30;
function acctKey(string $code): string { return 'acct_' . strtolower(trim($code)); }
function accountLockedUntil(string $code): ?string {
  $f = throttleGet(acctKey($code));
  return $f['until'] > time() ? date('Y-m-d H:i:s', $f['until']) : null;
}
function loginGuard(string $code): void {
  $ip = throttleGet('ip_' . clientIp());
  if ($ip['n'] >= IP_FAILS_PER_HOUR && time() - $ip['t'] < 3600) fail('too_many_attempts', 429);
  if (throttleGet(acctKey($code))['until'] > time()) fail('account_locked', 429);
}
function loginFailed(string $code): void {
  throttleHit('ip_' . clientIp(), IP_FAILS_PER_HOUR, 3600);
  $k = acctKey($code); $f = throttleGet($k);
  if (time() - $f['t'] > LOCK_SECONDS) $f = ['n' => 0, 't' => time(), 'until' => 0];
  $f['n']++;
  if ($f['n'] >= LOCK_TRIES) {
    $f = ['n' => 0, 't' => time(), 'until' => time() + LOCK_SECONDS];
    $e = one('SELECT id, code, name, name_ar FROM employees WHERE UPPER(code) = ? AND status != ?', [strtoupper($code), 'left']);
    audit('account_locked', $code);
    if ($e) {
      notify((int) $e['id'], 'Your account was locked for 15 minutes||حسابك اتقفل 15 دقيقة', 'Someone typed a wrong password 5 times. If it was not you, tell HR now.||حد كتب رقم سري غلط 5 مرات. لو مش انت كلم الموارد البشرية فورا.', '#/me', 'security');
      foreach (all("SELECT id FROM employees WHERE role = 'hr' AND status != 'left' AND id != ?", [$e['id']]) as $h)
        notify((int) $h['id'], 'Sign in locked: ' . $e['name'] . ' (' . $e['code'] . ')||دخول متقفل: ' . ($e['name_ar'] ?: $e['name']) . ' (' . $e['code'] . ')', '5 wrong passwords. It opens by itself after 15 minutes, or unlock it from their page.||5 مرات رقم سري غلط. هيفتح لوحده بعد 15 دقيقة، أو افتحه من صفحته.', '#/people/' . $e['id']);
    }
  }
  throttleSet($k, $f);
  audit('login_failed', $code);
}
function loginOk(array $e): void {
  session_regenerate_id(true);
  unset($_SESSION['pend'], $_SESSION['totp_new']);
  $_SESSION['uid'] = (int) $e['id'];
  $_SESSION['csrf'] = bin2hex(random_bytes(16));
  unset($_SESSION['fp']);
  throttleClear(acctKey((string) $e['code']));
  audit('login', $e['code']);
}
/** HR or the CEO lift a sign in lock. */
function a_loginUnlock(): array {
  $u = requireUser(); need(hasRole($u, 'hr', 'ceo'));
  $e = one('SELECT id, code FROM employees WHERE id = ?', [(int) arg('id')]); if (!$e) fail('not_found', 404);
  throttleClear(acctKey((string) $e['code']));
  audit('account_unlocked', $e['code']);
  return [];
}

/* ---------- passwords ---------- */
/** Old passwords keep working; this only checks a password being set now. */
function validPin(string $pin): bool { return weakPinReason($pin, '') === null; }
const COMMON_PINS = ['password', 'passw0rd', 'qwerty', 'qwertyui', 'qwerty123', 'azerty', 'iloveyou', 'welcome', 'welcome1', 'letmein', 'admin', 'admin123',
  'administrator', 'shiply', 'shiply123', 'shiply2026', 'shiply2027', 'people', 'egypt', 'cairo', 'football', 'monkey', 'dragon', 'sunshine', 'princess',
  'abc123', 'abcd1234', 'abcdefgh', '123456', '1234567', '12345678', '123456789', '1234567890', '87654321', '123123123', '11223344', '01234567',
  'password1', 'password123', 'changeme', 'secret', 'master', 'superman', 'batman', 'mohamed', 'ahmed', 'mahmoud', 'allah', 'bismillah'];
function weakPinReason(string $pin, string $code): ?string {
  if (!preg_match('/^\S{8,64}$/u', $pin)) return 'weak_pin';
  $l = mb_strtolower($pin);
  $core = preg_replace('/[^a-z]+$|^[^a-z]+/', '', $l); // "Password1!" and "1password" count as "password"
  if (in_array($l, COMMON_PINS, true) || ($core !== '' && in_array($core, COMMON_PINS, true) && strlen($core) >= 5)) return 'common_pin';
  if (str_contains($l, 'shiply')) return 'common_pin';
  if (preg_match('/^(.)\1+$/u', $pin)) return 'common_pin';                    // 11111111, aaaaaaaa
  if (preg_match('/^(.{1,4})\1+$/u', $l)) return 'common_pin';                 // 12121212, abcabcabc
  $digits = '0123456789012345678909876543210'; $letters = 'abcdefghijklmnopqrstuvwxyzyxwvutsrqponmlkjihgfedcba';
  if (str_contains($digits, $l) || str_contains($letters, $l) || str_contains('qwertyuiopasdfghjklzxcvbnm', $l)) return 'common_pin'; // 12345678, abcdefgh
  $c = mb_strtolower(trim($code));
  if ($c !== '' && (str_contains($l, $c) || str_contains($l, str_replace('-', '', $c)))) return 'pin_has_code';
  return null;
}
function needGoodPin(string $pin, string $code): void { if ($r = weakPinReason($pin, $code)) fail($r); }
const ACTIVATION_DAYS = 7;
function activationExpired(array $e): bool {
  // the setup account's code sits in a file only the server owner can open, and nobody else could make a new one
  if (function_exists('isSetupAccount') && isSetupAccount($e)) return false;
  return !empty($e['activation_at']) && strtotime((string) $e['activation_at']) < time() - ACTIVATION_DAYS * 86400;
}

/* ---------- two step sign in (authenticator app, RFC 6238 TOTP) ---------- */
function b32enc(string $bin): string {
  $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; $out = '';
  foreach (str_split($bin) as $ch) $bits .= str_pad(decbin(ord($ch)), 8, '0', STR_PAD_LEFT);
  foreach (str_split($bits, 5) as $chunk) $out .= $a[bindec(str_pad($chunk, 5, '0'))];
  return $out;
}
function b32dec(string $s): string {
  $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; $out = '';
  foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s))) as $ch) $bits .= str_pad(decbin(strpos($a, $ch)), 5, '0', STR_PAD_LEFT);
  foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $out .= chr(bindec($byte));
  return $out;
}
/** RFC 4226 HOTP value for one counter (6 digits, HMAC SHA1 as authenticator apps expect). */
function hotp(string $secretB32, int $counter): string {
  $h = hash_hmac('sha1', pack('N2', ($counter >> 32) & 0xFFFFFFFF, $counter & 0xFFFFFFFF), b32dec($secretB32), true);
  $o = ord($h[19]) & 0xF;
  $n = ((ord($h[$o]) & 0x7F) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
  return str_pad((string) ($n % 1000000), 6, '0', STR_PAD_LEFT);
}
/** The 30 second step a code matches (one step of clock drift either way), or null. A step at or before $last is refused (no replay). */
function totpMatch(string $secretB32, string $code, int $last = 0): ?int {
  $code = preg_replace('/\D/', '', $code); if (strlen($code) !== 6) return null;
  $now = intdiv(time(), 30);
  foreach ([0, -1, 1] as $d) { $st = $now + $d; if ($st > $last && hash_equals(hotp($secretB32, $st), $code)) return $st; }
  return null;
}
function twoStepRoles(): array { $r = setting('two_step')['roles'] ?? ['ceo', 'finance', 'hr']; $r = is_array($r) ? array_values(array_intersect($r, allRoles())) : []; if (!in_array('legal', $r, true)) $r[] = 'legal'; return $r; } // the lawyer always signs in with two steps
function twoStepRequired(array $e): bool { return in_array($e['role'], twoStepRoles(), true); }
function otpauthUrl(array $e, string $secret): string {
  $issuer = 'People of Shiply';
  return 'otpauth://totp/' . rawurlencode($issuer . ':' . $e['code']) . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&algorithm=SHA1&digits=6&period=30';
}
/** Password was right; the second step is still to come. Kept for 5 minutes in this browser session only. */
function pendingUser(): array {
  $p = $_SESSION['pend'] ?? null;
  if (!$p || time() - $p['t'] > 300) { unset($_SESSION['pend']); fail('login_required', 401); }
  $e = one('SELECT * FROM employees WHERE id = ? AND status != ?', [$p['uid'], 'left']);
  if (!$e) fail('login_required', 401);
  return $e;
}
/** The person being set up: signed in, or between password and second step. */
function twoStepSubject(): array { $u = me(); return $u ?: pendingUser(); }
function a_twoStepBegin(): array {
  $e = twoStepSubject();
  // between password and second step, an account that already has two step cannot set up a new app: that would skip the second step
  if (!me() && !empty($e['totp_on'])) fail('two_step_on', 403);
  $secret = b32enc(random_bytes(20));
  $_SESSION['totp_new'] = ['uid' => (int) $e['id'], 'secret' => $secret, 't' => time()];
  return ['secret' => trim(chunk_split($secret, 4, ' ')), 'otpauth' => otpauthUrl($e, $secret)];
}
function newBackupCodes(): array { $out = []; for ($i = 0; $i < 10; $i++) $out[] = strtolower(substr(b32enc(random_bytes(5)), 0, 4) . '-' . substr(b32enc(random_bytes(5)), 0, 4)); return $out; }
function a_twoStepConfirm(): array {
  $e = twoStepSubject();
  if (!me() && !empty($e['totp_on'])) fail('two_step_on', 403);
  $n = $_SESSION['totp_new'] ?? null;
  if (!$n || $n['uid'] !== (int) $e['id'] || time() - $n['t'] > 900) fail('two_step_expired');
  $step = totpMatch($n['secret'], str('code', 12));
  if ($step === null) fail('wrong_two_step');
  $codes = newBackupCodes();
  update('employees', (int) $e['id'], ['totp_secret' => $n['secret'], 'totp_on' => 1, 'totp_last' => $step,
    'totp_backup' => json_encode(array_map(fn($c) => password_hash($c, PASSWORD_DEFAULT), $codes))]);
  unset($_SESSION['totp_new']);
  audit('two_step_on', $e['code']);
  $out = ['backup_codes' => $codes];
  if (!me()) { loginOk($e); $out += a_load(); }
  return $out;
}
/** Second step at sign in: a code from the app, or one of the backup codes (each works once). */
function a_twoStepLogin(): array {
  $e = pendingUser();
  loginGuard((string) $e['code']);
  $code = str('code', 20);
  $step = !empty($e['totp_secret']) ? totpMatch((string) $e['totp_secret'], $code, (int) $e['totp_last']) : null;
  if ($step !== null) { update('employees', (int) $e['id'], ['totp_last' => $step]); loginOk($e); return a_load(); }
  $hashes = json_decode((string) ($e['totp_backup'] ?? '[]'), true) ?: [];
  $plain = strtolower(trim($code));
  foreach ($hashes as $i => $h) if (strlen($plain) >= 8 && password_verify($plain, $h)) {
    unset($hashes[$i]);
    update('employees', (int) $e['id'], ['totp_backup' => json_encode(array_values($hashes))]);
    audit('two_step_backup_used', $e['code'], ['left' => count($hashes)]);
    notify((int) $e['id'], 'A backup code was used to sign in||اتستخدم كود احتياطي في الدخول', count($hashes) . ' backup codes left. If it was not you, tell HR now.||فاضل ' . count($hashes) . ' أكواد احتياطية. لو مش انت كلم الموارد البشرية فورا.', '#/me', 'security');
    loginOk($e); return a_load();
  }
  loginFailed((string) $e['code']);
  fail('wrong_two_step', 401);
}
/** Turn it off for yourself (only where your role does not require it): password and a current code. */
function a_twoStepOff(): array {
  $u = requireUser();
  if (twoStepRequired($u)) fail('two_step_required');
  if (!password_verify((string) arg('pin', ''), (string) $u['pin_hash'])) fail('wrong_pin');
  if (!empty($u['totp_on']) && totpMatch((string) $u['totp_secret'], str('code', 12)) === null) fail('wrong_two_step');
  update('employees', (int) $u['id'], ['totp_secret' => null, 'totp_on' => 0, 'totp_backup' => null, 'totp_last' => 0]);
  audit('two_step_off', $u['code']);
  return [];
}
/** Lost phone: the CEO resets anyone; HR resets people outside HR, finance, admin and the CEO. They set it up again at next sign in. */
function a_twoStepReset(): array {
  $u = requireUser(); need(hasRole($u, 'hr', 'ceo'));
  $e = one('SELECT * FROM employees WHERE id = ?', [(int) arg('id')]); if (!$e) fail('not_found', 404);
  if ((int) $e['id'] === (int) $u['id']) fail('not_self');
  if ($u['role'] !== 'ceo' && isPrivilegedRole((string) $e['role'])) fail('ceo_only', 403);
  update('employees', (int) $e['id'], ['totp_secret' => null, 'totp_on' => 0, 'totp_backup' => null, 'totp_last' => 0]);
  audit('two_step_reset', $e['code']);
  notify((int) $e['id'], 'Your two step sign in was reset||الدخول بخطوتين اتعمله إعادة ضبط', 'Set it up again at your next sign in. If you did not ask for this, tell the CEO.||هتظبطه تاني أول ما تدخل. لو مش انت اللي طلبت ده كلم المدير التنفيذي.', '#/me', 'security');
  return [];
}

/* ---------- forgot password: a one time code on Slack ---------- */
function a_resetStart(): array {
  $code = strtoupper(str('code', 30));
  if (!cfg('slack_token')) return ['via' => 'hr'];
  if (throttleHit('rs_ip_' . clientIp(), 10, 3600) || throttleHit('rs_acct_' . strtolower($code), 3, 3600)) fail('too_many_attempts', 429);
  $e = one('SELECT * FROM employees WHERE UPPER(code) = ? AND status != ?', [$code, 'left']);
  if ($e && !empty($e['pin_hash'])) {
    $alpha = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $c = ''; for ($i = 0; $i < 8; $i++) $c .= $alpha[random_int(0, strlen($alpha) - 1)];
    $r = ['ok' => false];
    try { $r = slackDM((int) $e['id'], tx('People of Shiply: password reset code', 'People of Shiply: كود تغيير الرقم السري'), tx("Your code: $c\nIt works once, within 30 minutes. If you did not ask for it, tell HR.", "كود تغيير الرقم السري: $c\nبيشتغل مرة واحدة خلال 30 دقيقة. لو مش انت اللي طلبته كلم الموارد البشرية."), ''); } catch (Throwable $x) { error_log('[pos reset] ' . $x->getMessage()); }
    if (!empty($r['ok'])) {
      q('UPDATE password_resets SET used_at = ? WHERE employee_id = ? AND used_at IS NULL', [time(), $e['id']]);
      q('INSERT INTO password_resets (employee_id, code_hash, created_at, expires_at, tries) VALUES (?, ?, ?, ?, 0)', [$e['id'], password_hash($c, PASSWORD_DEFAULT), time(), time() + 1800]);
      audit('password_reset_sent', $e['code']);
    }
  }
  // the same answer whether or not the code exists or has Slack, so nobody can test which codes are real
  return ['via' => 'slack'];
}
function a_resetFinish(): array {
  $code = strtoupper(str('code', 30)); $reset = strtoupper(preg_replace('/\s+/', '', str('reset', 20))); $pin = (string) arg('pin', '');
  loginGuard($code);
  $e = one('SELECT * FROM employees WHERE UPPER(code) = ? AND status != ?', [$code, 'left']);
  $row = $e ? q('SELECT * FROM password_resets WHERE employee_id = ? AND used_at IS NULL AND expires_at > ? ORDER BY id DESC LIMIT 1', [$e['id'], time()])->fetch() : null;
  if (!$row || (int) $row['tries'] >= 5 || !password_verify($reset, (string) $row['code_hash'])) {
    if ($row) q('UPDATE password_resets SET tries = tries + 1 WHERE id = ?', [$row['id']]);
    loginFailed($code); fail('wrong_reset', 401);
  }
  needGoodPin($pin, (string) $e['code']);
  q('UPDATE password_resets SET used_at = ? WHERE id = ?', [time(), $row['id']]);
  update('employees', (int) $e['id'], ['pin_hash' => password_hash($pin, PASSWORD_DEFAULT)]);
  throttleClear(acctKey((string) $e['code']));
  audit('password_reset', $e['code']);
  notify((int) $e['id'], 'Your password was changed||الرقم السري بتاعك اتغير', 'Changed with a reset code sent on Slack. If it was not you, tell HR now.||اتغير بكود اتبعت على سلاك. لو مش انت كلم الموارد البشرية فورا.', '#/me', 'security');
  return ['done' => true];
}

function a_load(): array {
  $u = me();
  $out = ['csrf' => $_SESSION['csrf'], 'me' => null];
  if ($u) {
    $out['me'] = publicEmployee($u, $u) + ['is_manager' => isManager($u), 'perms' => array_values(array_filter(array_keys(permMap()), fn($p) => can($u, $p))),
      'two_step_required' => twoStepRequired($u), 'interviews' => function_exists('rcInterviewCount') ? rcInterviewCount($u) : 0,
      // adding a person without a job opening: '' (only through hiring), ceo, setup (the CEO only) or window (HR while loading existing staff)
      'direct_add' => function_exists('directAddMode') ? directAddMode($u) : '', 'loading_until' => function_exists('loadingWindow') && loadingWindow()['open'] ? loadingWindow()['until'] : null];
    $out['company'] = setting('company');
    $out['levels'] = setting('levels') ?? [];
    $out['job_titles'] = setting('job_titles') ?? [];
    $out['roles'] = roleLabels(); // every role's name in both languages, the built in ones and the ones the CEO added
    $out['tracks'] = setting('tracks') ?? [];
    $out['schedules'] = setting('schedules') ?? [];
    $out['unread'] = (int) val('SELECT COUNT(*) FROM notifications WHERE employee_id = ? AND read_at IS NULL', [$u['id']]);
    $out['inbox'] = count(inboxFor($u));
    $out['pending_policies'] = count(pendingPolicies($u));
  }
  return $out;
}

function a_login(): array {
  $code = strtoupper(str('code', 30)); $pin = (string) arg('pin', '');
  loginGuard($code);
  $e = one('SELECT * FROM employees WHERE UPPER(code) = ? AND status != ?', [$code, 'left']);
  if (!$e) { loginFailed($code); fail('wrong_login', 401); }
  if (empty($e['pin_hash'])) {
    if ($e['activation_code'] && hash_equals((string) $e['activation_code'], strtoupper(trim($pin)))) {
      if (activationExpired($e)) fail('activation_expired');
      return ['activate' => true];
    }
    loginFailed($code); fail('wrong_login', 401);
  }
  if (!password_verify($pin, $e['pin_hash'])) { loginFailed($code); fail('wrong_login', 401); }
  return passwordOk($e);
}
/** After a right password: straight in, or the second step (set it up first if the role needs it). */
function passwordOk(array $e): array {
  if (!empty($e['totp_on']) || twoStepRequired($e)) {
    session_regenerate_id(true);
    unset($_SESSION['uid']);
    $_SESSION['pend'] = ['uid' => (int) $e['id'], 't' => time()];
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return ['csrf' => $_SESSION['csrf'], 'me' => null] + (!empty($e['totp_on']) ? ['two_step' => true] : ['two_step_setup' => true]);
  }
  loginOk($e);
  return a_load();
}

function a_activate(): array {
  $code = strtoupper(str('code', 30)); $act = strtoupper(str('activation', 20)); $pin = (string) arg('pin', '');
  loginGuard($code);
  $e = one('SELECT * FROM employees WHERE UPPER(code) = ? AND status != ?', [$code, 'left']);
  if (!$e || !$e['activation_code'] || !hash_equals((string) $e['activation_code'], $act)) { loginFailed($code); fail('wrong_activation', 401); }
  if (activationExpired($e)) fail('activation_expired');
  needGoodPin($pin, (string) $e['code']);
  update('employees', (int) $e['id'], ['pin_hash' => password_hash($pin, PASSWORD_DEFAULT), 'activation_code' => null, 'activation_at' => null]);
  audit('activated', $e['code']);
  if (function_exists('setupAccountId')) {
    if ((int) $e['id'] === setupAccountId()) @unlink(POS_ROOT . '/data/FIRST_LOGIN.txt'); // the code in it is used up
    if ($e['role'] === 'ceo') closeSetupAccount($e); // the CEO is in: the shared setup account is no longer needed
  }
  return passwordOk(one('SELECT * FROM employees WHERE id = ?', [$e['id']]));
}

function a_logout(): array { audit('logout', me()['code'] ?? ''); $_SESSION = []; session_regenerate_id(true); $_SESSION['csrf'] = bin2hex(random_bytes(16)); return ['csrf' => $_SESSION['csrf']]; }

function a_changePin(): array {
  $u = requireUser();
  if (!password_verify((string) arg('old', ''), (string) $u['pin_hash'])) fail('wrong_pin');
  $new = (string) arg('pin', '');
  needGoodPin($new, (string) $u['code']);
  update('employees', (int) $u['id'], ['pin_hash' => password_hash($new, PASSWORD_DEFAULT)]);
  unset($_SESSION['fp']); // this session stays open with the new password; other sessions end
  audit('pin_changed', $u['code']);
  notify((int) $u['id'], tx('Your password was changed', 'الرقم السري بتاعك اتغير'), tx('If this was not you, tell HR right away.', 'لو مش انت اللي غيرته، كلم الموارد البشرية فورا'), '#/me', 'security');
  return [];
}

function a_setLang(): array { $u = requireUser(); $l = arg('lang') === 'ar' ? 'ar' : 'en'; update('employees', (int) $u['id'], ['lang' => $l]); return ['lang' => $l]; }

/* Home screen: everything one person needs today */
function a_home(): array {
  $u = requireUser();
  $out = [];
  $out['today'] = todayAttendance($u);
  $out['leave'] = leaveBalance($u);
  $out['inbox'] = array_slice(inboxFor($u), 0, 6);
  $out['my_requests'] = all('SELECT id, type, status, created_at, data FROM requests WHERE employee_id = ? ORDER BY id DESC LIMIT 5', [$u['id']]);
  $out['my_documents'] = all("SELECT id, number, title, status, issued_at FROM documents WHERE employee_id = ? AND status IN ('waiting','rejected') ORDER BY id DESC", [$u['id']]);
  $out['policies'] = pendingPolicies($u);
  $out['announcements'] = all('SELECT * FROM announcements ORDER BY pinned DESC, id DESC LIMIT 4');
  $out['probation'] = $u['status'] === 'probation' ? ['end' => $u['probation_end'], 'days_left' => $u['probation_end'] ? daysBetween(today(), $u['probation_end']) : null] : null;
  if (isManager($u)) {
    $team = all('SELECT id, code, name, name_ar, title FROM employees WHERE manager_id = ? AND status != ?', [$u['id'], 'left']);
    $ids = array_column($team, 'id');
    $present = $ids ? all('SELECT employee_id, check_in, late_minutes FROM attendance WHERE day = ? AND employee_id IN (' . implode(',', array_map('intval', $ids)) . ')', [today()]) : [];
    $out['team'] = ['size' => count($team), 'present' => count($present), 'late' => count(array_filter($present, fn($p) => $p['late_minutes'] > 0))];
  }
  if (can($u, 'docs.verify') || can($u, 'people.edit')) {
    $soon = date('Y-m-d', strtotime('+' . (setting('probation')['alert_days_before'] ?? 30) . ' days'));
    $out['hr'] = [
      'headcount' => (int) val("SELECT COUNT(*) FROM employees WHERE status != 'left' AND role != 'legal'"),
      'on_probation' => (int) val("SELECT COUNT(*) FROM employees WHERE status = 'probation'"),
      'probation_ending' => all("SELECT id, code, name, name_ar, probation_end FROM employees WHERE status = 'probation' AND probation_end <= ? ORDER BY probation_end", [$soon]),
      'waiting_signature' => (int) val("SELECT COUNT(*) FROM documents WHERE status = 'waiting'"),
      'to_verify' => (int) val("SELECT COUNT(*) FROM documents WHERE status = 'uploaded'"),
      'unsigned_contracts' => (int) val("SELECT COUNT(*) FROM employees WHERE status != 'left' AND role != 'legal' AND contract_signed = 0"),
      'present_today' => (int) val('SELECT COUNT(*) FROM attendance WHERE day = ?', [today()]),
    ];
  }
  return $out;
}

/* Runs at most every 5 minutes on any signed in request: reminders that do not need a cron job. */
function tick(): void {
  $last = (int) setting('last_tick', 0);
  if (time() - $last < 300) return;
  setSetting('last_tick', time());
  try { docReminders(); probationAlerts(); attendanceReminders(); leadReminders(); disciplineCheck(); paperReminders(); if (function_exists('speakupDigest')) speakupDigest(); } catch (Throwable $e) { error_log('[pos tick] ' . $e->getMessage()); }
  try { approvalReminders(); } catch (Throwable $e) { error_log('[pos tick] ' . $e->getMessage()); }
  try { if (function_exists('overtimeCatchUp')) overtimeCatchUp(); } catch (Throwable $e) { error_log('[pos tick overtime] ' . $e->getMessage()); } // once a day: automatic overtime for late or corrected check outs
  setSetting('last_tick_at', ['at' => now(), 'by' => !empty($GLOBALS['POS_CRON']) ? 'cron' : 'page']);
  try { if (function_exists('hrplusReminders')) hrplusReminders(); } catch (Throwable $e) { error_log('[pos tick hrplus] ' . $e->getMessage()); }
  try { if (function_exists('contractsReminders')) contractsReminders(); } catch (Throwable $e) { error_log('[pos tick contracts] ' . $e->getMessage()); }
  try { if (function_exists('mailboxLeaverSweep')) mailboxLeaverSweep(); } catch (Throwable $e) { error_log('[pos tick mailbox] ' . $e->getMessage()); } // leavers' mailboxes turned off
  try { if (function_exists('mailDigest')) mailDigest(); } catch (Throwable $e) { error_log('[pos tick digest] ' . $e->getMessage()); }
  if (function_exists('pushFlushLater')) pushFlushLater(); // phone alerts due for another try, sent after the answer
}
function a_cron(): array {
  $key = cfg('cron_key');
  if (!$key || !hash_equals((string) $key, (string) ($_GET['key'] ?? ''))) fail('not_allowed', 403);
  $GLOBALS['POS_CRON'] = true; setSetting('last_tick', 0); tick();
  return ['ran' => now()];
}
