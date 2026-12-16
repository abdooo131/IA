<?php
// Login with employee code + PIN; first login uses a one time activation code from HR.
declare(strict_types=1);

function loginGuard(string $code): void {
  $key = 'fail_' . md5(strtolower($code) . ($_SERVER['REMOTE_ADDR'] ?? ''));
  $f = setting($key, ['n' => 0, 't' => 0]);
  if ($f['n'] >= 5 && time() - $f['t'] < 900) fail('too_many_attempts', 429);
}
function loginFailed(string $code): void {
  $key = 'fail_' . md5(strtolower($code) . ($_SERVER['REMOTE_ADDR'] ?? ''));
  $f = setting($key, ['n' => 0, 't' => 0]);
  if (time() - $f['t'] > 900) $f['n'] = 0;
  setSetting($key, ['n' => $f['n'] + 1, 't' => time()]);
  audit('login_failed', $code);
}
function loginOk(array $e): void {
  session_regenerate_id(true);
  $_SESSION['uid'] = (int) $e['id'];
  $_SESSION['csrf'] = bin2hex(random_bytes(16));
  q('DELETE FROM settings WHERE k = ?', ['fail_' . md5(strtolower($e['code']) . ($_SERVER['REMOTE_ADDR'] ?? ''))]);
  audit('login', $e['code']);
}
function validPin(string $pin): bool { return (bool) preg_match('/^\S{6,64}$/', $pin); }

function a_load(): array {
  $u = me();
  $out = ['csrf' => $_SESSION['csrf'], 'me' => null];
  if ($u) {
    $out['me'] = publicEmployee($u, $u) + ['is_manager' => isManager($u), 'perms' => array_values(array_filter(array_keys(permMap()), fn($p) => can($u, $p)))];
    $out['company'] = setting('company');
    $out['levels'] = setting('levels') ?? [];
    $out['job_titles'] = setting('job_titles') ?? [];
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
    if ($e['activation_code'] && hash_equals((string) $e['activation_code'], strtoupper(trim($pin)))) return ['activate' => true];
    loginFailed($code); fail('wrong_login', 401);
  }
  if (!password_verify($pin, $e['pin_hash'])) { loginFailed($code); fail('wrong_login', 401); }
  loginOk($e);
  return a_load();
}

function a_activate(): array {
  $code = strtoupper(str('code', 30)); $act = strtoupper(str('activation', 20)); $pin = (string) arg('pin', '');
  loginGuard($code);
  $e = one('SELECT * FROM employees WHERE UPPER(code) = ? AND status != ?', [$code, 'left']);
  if (!$e || !$e['activation_code'] || !hash_equals((string) $e['activation_code'], $act)) { loginFailed($code); fail('wrong_activation', 401); }
  if (!validPin($pin)) fail('weak_pin');
  update('employees', (int) $e['id'], ['pin_hash' => password_hash($pin, PASSWORD_DEFAULT), 'activation_code' => null]);
  audit('activated', $e['code']);
  loginOk($e);
  return a_load();
}

function a_logout(): array { audit('logout', me()['code'] ?? ''); $_SESSION = []; session_regenerate_id(true); $_SESSION['csrf'] = bin2hex(random_bytes(16)); return ['csrf' => $_SESSION['csrf']]; }

function a_changePin(): array {
  $u = requireUser();
  if (!password_verify((string) arg('old', ''), (string) $u['pin_hash'])) fail('wrong_pin');
  $new = (string) arg('pin', '');
  if (!validPin($new)) fail('weak_pin');
  update('employees', (int) $u['id'], ['pin_hash' => password_hash($new, PASSWORD_DEFAULT)]);
  audit('pin_changed', $u['code']);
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
      'headcount' => (int) val("SELECT COUNT(*) FROM employees WHERE status != 'left'"),
      'on_probation' => (int) val("SELECT COUNT(*) FROM employees WHERE status = 'probation'"),
      'probation_ending' => all("SELECT id, code, name, name_ar, probation_end FROM employees WHERE status = 'probation' AND probation_end <= ? ORDER BY probation_end", [$soon]),
      'waiting_signature' => (int) val("SELECT COUNT(*) FROM documents WHERE status = 'waiting'"),
      'to_verify' => (int) val("SELECT COUNT(*) FROM documents WHERE status = 'uploaded'"),
      'unsigned_contracts' => (int) val("SELECT COUNT(*) FROM employees WHERE status != 'left' AND contract_signed = 0"),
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
  try { docReminders(); probationAlerts(); attendanceReminders(); leadReminders(); disciplineCheck(); paperReminders(); } catch (Throwable $e) { error_log('[pos tick] ' . $e->getMessage()); }
  try { approvalReminders(); } catch (Throwable $e) { error_log('[pos tick] ' . $e->getMessage()); }
  setSetting('last_tick_at', ['at' => now(), 'by' => !empty($GLOBALS['POS_CRON']) ? 'cron' : 'page']);
}
function a_cron(): array {
  $key = cfg('cron_key');
  if (!$key || !hash_equals((string) $key, (string) ($_GET['key'] ?? ''))) fail('not_allowed', 403);
  $GLOBALS['POS_CRON'] = true; setSetting('last_tick', 0); tick();
  return ['ran' => now()];
}
