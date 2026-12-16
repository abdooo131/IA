<?php
// People of Shiply: core (database, session, auth, helpers)
declare(strict_types=1);

define('POS_ROOT', dirname(__DIR__));
$cfgFile = POS_ROOT . '/config.php';
// a real server must have its own config.php; the sample (with demo people) is only used on a developer's laptop
if (!file_exists($cfgFile) && PHP_SAPI !== 'cli-server' && PHP_SAPI !== 'cli') { http_response_code(503); header('Content-Type: application/json'); echo '{"ok":false,"error":"missing_config"}'; exit; }
$CFG = file_exists($cfgFile) ? require $cfgFile : require POS_ROOT . '/config.sample.php';

date_default_timezone_set($CFG['timezone'] ?? 'Africa/Cairo');

function cfg(string $k, $d = null) { global $CFG; return $CFG[$k] ?? $d; }

/* ---------- database ---------- */
function db(): PDO {
  static $pdo = null;
  if ($pdo) return $pdo;
  $c = cfg('db');
  if (($c['driver'] ?? 'sqlite') === 'mysql') {
    $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass']);
  } else {
    $path = $c['path'] ?? (POS_ROOT . '/data/pos.sqlite');
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0770, true);
    $pdo = new PDO('sqlite:' . $path);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL;');
  }
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  return $pdo;
}
function isMysql(): bool { return (cfg('db')['driver'] ?? 'sqlite') === 'mysql'; }
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function one(string $sql, array $p = []) { $r = q($sql, $p)->fetch(); return $r === false ? null : $r; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }
function insert(string $table, array $row): int {
  $cols = array_keys($row);
  q("INSERT INTO $table (" . implode(',', $cols) . ") VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")", array_values($row));
  return (int) db()->lastInsertId();
}
function update(string $table, int $id, array $row): void {
  if (!$row) return;
  $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($row)));
  q("UPDATE $table SET $set WHERE id = ?", [...array_values($row), $id]);
}
function now(): string { return date('Y-m-d H:i:s'); }
function today(): string { return date('Y-m-d'); }

function setting(string $k, $default = null) {
  $v = val('SELECT v FROM settings WHERE k = ?', [$k]);
  return $v === null ? $default : json_decode($v, true);
}
function setSetting(string $k, $v): void {
  if (val('SELECT COUNT(*) FROM settings WHERE k = ?', [$k])) q('UPDATE settings SET v = ? WHERE k = ?', [json_encode($v, JSON_UNESCAPED_UNICODE), $k]);
  else insert('settings', ['k' => $k, 'v' => json_encode($v, JSON_UNESCAPED_UNICODE)]);
}

/* ---------- responses ---------- */
class ApiError extends Exception { public int $status; function __construct(string $m, int $s = 400) { parent::__construct($m); $this->status = $s; } }
function fail(string $msg, int $status = 400): never { throw new ApiError($msg, $status); }
function need(bool $cond, string $msg = 'not_allowed', int $status = 403): void { if (!$cond) fail($msg, $status); }

/* ---------- session and auth ---------- */
function startSession(): void {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  session_name('POS_SID');
  session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
  session_start();
  $idle = (int) cfg('session_idle_minutes', 120) * 60;
  if (!empty($_SESSION['uid']) && time() - ($_SESSION['seen'] ?? 0) > $idle) { $_SESSION = []; session_regenerate_id(true); }
  $_SESSION['seen'] = time();
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
function me(): ?array {
  static $cache = [null, null];
  $id = $_SESSION['uid'] ?? null;
  if ($cache[0] === $id && $id !== null) return $cache[1];
  $row = $id ? one('SELECT * FROM employees WHERE id = ? AND status != ?', [$id, 'left']) : null;
  // a person whose last day has passed loses access even before HR closes the file
  if ($row && !empty($row['left_at']) && $row['left_at'] < today()) $row = null;
  // a password or activation reset ends every session that was opened with the old password
  if ($row) {
    $fp = substr(hash('sha256', (string) ($row['pin_hash'] ?? '')), 0, 16);
    if (!isset($_SESSION['fp'])) $_SESSION['fp'] = $fp;
    elseif (!hash_equals($_SESSION['fp'], $fp)) { $_SESSION = []; session_regenerate_id(true); $_SESSION['csrf'] = bin2hex(random_bytes(16)); $row = null; }
  }
  $cache = [$id, $row];
  return $cache[1];
}
function requireUser(): array { $u = me(); if (!$u) fail('login_required', 401); return $u; }

/* Roles: employee, hr, finance, sales, sales_manager, ceo, admin. Manager = anyone with direct reports. */
function isManager(array $u): bool { return (bool) val('SELECT COUNT(*) FROM employees WHERE manager_id = ? AND status != ?', [$u['id'], 'left']); }
function hasRole(array $u, string ...$roles): bool { return in_array($u['role'], $roles, true); }
const ROLES = ['employee', 'sales', 'account_manager', 'sales_manager', 'hr', 'finance', 'admin', 'ceo'];
const PRIVILEGED_ROLES = ['hr', 'finance', 'admin', 'ceo'];
/** The company default: who can do what. The CEO can change it on the Roles and access page (stored as perm_overrides). */
function permDefaults(): array {
  return [
    'people.view'      => ['hr', 'ceo', 'admin', 'finance'],
    'people.edit'      => ['hr', 'admin', 'ceo'],
    'pay.view'         => ['hr', 'finance', 'ceo'],
    'docs.issue'       => ['hr', 'ceo'],
    'docs.verify'      => ['hr', 'ceo'],
    'policies.manage'  => ['hr', 'ceo', 'admin'],
    'sites.manage'     => ['hr', 'admin'],
    'audit.view'       => ['ceo', 'admin'],
    'settings.manage'  => ['admin', 'ceo', 'hr'],
    'attendance.all'   => ['hr', 'ceo', 'admin'],
    'announce'         => ['hr', 'ceo', 'admin'],
    'deals.use'        => ['sales', 'sales_manager', 'account_manager', 'ceo', 'admin'],   // create and work on own deals
    'deals.all'        => ['sales_manager', 'ceo', 'admin', 'finance'],  // see every deal
    'deals.manage'     => ['sales_manager', 'ceo'],             // standard, verify, issue without approval
    'crm.use'          => ['sales', 'sales_manager', 'account_manager', 'ceo', 'admin'],   // own leads
    'crm.all'          => ['sales_manager', 'ceo'],             // every lead, assign owners
    'kpi.manage'       => ['hr', 'finance', 'ceo'],             // upload monthly KPI numbers and targets
    'pay.run'          => ['finance'],                                   // prepare payroll; the CEO approves it
  ];
}
/** Cells nobody can change: payroll is prepared by finance and approved by the CEO (four eyes),
    and the CEO never loses a power so nobody can be locked out. */
function permLocked(string $perm, string $role): bool {
  if ($perm === 'pay.run') return true;
  if ($role === 'ceo') return in_array('ceo', permDefaults()[$perm] ?? [], true); // the CEO can be given more, never less
  if ($perm === 'audit.view' && $role === 'admin') return true;
  return false;
}
function permMap(bool $fresh = false): array {
  static $m = null;
  if ($m !== null && !$fresh) return $m;
  $m = permDefaults();
  $ov = setting('perm_overrides') ?: [];
  foreach ($m as $perm => $roles) {
    if (!isset($ov[$perm]) || !is_array($ov[$perm])) continue;
    $want = array_values(array_intersect($ov[$perm], ROLES));
    foreach (ROLES as $r) if (permLocked($perm, $r)) { $want = array_values(array_diff($want, [$r])); if (in_array($r, $roles, true)) $want[] = $r; }
    $m[$perm] = $want;
  }
  return $m;
}
function can(array $u, string $perm): bool {
  if (in_array($u['role'], permMap()[$perm] ?? [], true)) return true;
  // extra powers the CEO gave this one person, on top of their role (never preparing payroll)
  return $perm !== 'pay.run' && !empty($u['extra_perms']) && in_array($perm, json_decode((string) $u['extra_perms'], true) ?: [], true);
}
/** Is $u allowed to see employee $e (self, line above, HR/CEO/admin/finance) */
function canSeeEmployee(array $u, array $e): bool {
  if ($u['id'] == $e['id'] || can($u, 'people.view')) return true;
  $m = $e['manager_id']; $guard = 0;
  while ($m && $guard++ < 20) { if ($m == $u['id']) return true; $m = val('SELECT manager_id FROM employees WHERE id = ?', [$m]); }
  return false;
}

/* ---------- audit and notifications ---------- */
function audit(string $action, string $target = '', $detail = null): void {
  $u = $_SESSION['uid'] ?? null;
  insert('audit', ['at' => now(), 'actor_id' => $u, 'action' => $action, 'target' => $target,
    'detail' => $detail === null ? null : (is_string($detail) ? $detail : json_encode($detail, JSON_UNESCAPED_UNICODE)),
    'ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
}
function notify(int $empId, string $title, string $body = '', string $link = ''): void {
  insert('notifications', ['employee_id' => $empId, 'title' => $title, 'body' => $body, 'link' => $link, 'created_at' => now()]);
  slackQueue($empId, $title, $body, $link);
  if (function_exists('mailQueue')) mailQueue($empId, $title, $body, $link); // email, only for people who chose it (profile.php)
}

/* ---------- Slack: every in app notification also goes to the person as a direct message ----------
   Needs a Slack app bot token (scopes chat:write, users:read.email) in config.php as 'slack_token',
   and Settings > slack > enabled. The person is found by their work email; their Slack id is then kept. */
function slackQueue(int $empId, string $title, string $body, string $link): void {
  static $hooked = false;
  if (!cfg('slack_token') || !(setting('slack')['enabled'] ?? false)) return;
  $GLOBALS['SLACK_OUT'][] = [$empId, $title, $body, $link];
  if (!$hooked) { $hooked = true; register_shutdown_function('slackFlush'); }
}
function slackFlush(): void {
  // answer the user first, then talk to Slack (PHP-FPM, or LiteSpeed as on Hostinger)
  if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
  foreach ($GLOBALS['SLACK_OUT'] ?? [] as [$empId, $title, $body, $link]) {
    try { slackDM($empId, $title, $body, $link); } catch (Throwable $e) { error_log('[pos slack] ' . $e->getMessage()); }
  }
  $GLOBALS['SLACK_OUT'] = [];
}
function slackCall(string $method, array $args): array {
  $ch = curl_init('https://slack.com/api/' . $method);
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . cfg('slack_token'), 'Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_POSTFIELDS => http_build_query($args)]);
  $r = curl_exec($ch); curl_close($ch);
  return $r ? (json_decode($r, true) ?: []) : ['ok' => false, 'error' => 'no_response'];
}
function slackUserId(int $empId): ?string {
  $e = one('SELECT id, email, slack_id FROM employees WHERE id = ?', [$empId]);
  if (!$e) return null;
  if ($e['slack_id']) return $e['slack_id'];
  if (!$e['email']) return null;
  $r = slackCall('users.lookupByEmail', ['email' => $e['email']]);
  if (empty($r['ok'])) return null;
  update('employees', $empId, ['slack_id' => $r['user']['id']]);
  return $r['user']['id'];
}
function slackDM(int $empId, string $title, string $body, string $link): array {
  $uid = slackUserId($empId); if (!$uid) return ['ok' => false, 'error' => 'no_slack_user'];
  $url = rtrim((string) cfg('app_url', ''), '/');
  $text = '*' . $title . '*' . ($body !== '' ? "\n" . $body : '') . ($url && $link ? "\n<" . $url . '/' . $link . '|افتح في People of Shiply>' : '');
  return slackCall('chat.postMessage', ['channel' => $uid, 'text' => $text, 'unfurl_links' => 'false']);
}
function notifyRole(string $role, string $title, string $body = '', string $link = ''): void {
  foreach (all('SELECT id FROM employees WHERE role = ? AND status != ?', [$role, 'left']) as $r) notify((int) $r['id'], $title, $body, $link);
}

/* ---------- misc ---------- */
function body(): array {
  static $b = null;
  if ($b !== null) return $b;
  $raw = file_get_contents('php://input');
  $b = $raw ? (json_decode($raw, true) ?: []) : [];
  return $b;
}
function arg(string $k, $d = null) { $b = body(); return $b[$k] ?? ($_POST[$k] ?? ($_GET[$k] ?? $d)); }
function str(string $k, int $max = 500): string { return mb_substr(trim((string) arg($k, '')), 0, $max); }
/** Same day $m months later, clamped to the last day of that month (30 November + 3 months = 28 or 29 February, never 2 March). */
function addMonths(string $date, int $m): string {
  $t = strtotime($date); $y = (int) date('Y', $t); $mo = (int) date('n', $t) + $m; $d = (int) date('j', $t);
  $y += intdiv($mo - 1 - (($mo - 1) % 12 + 12) % 12, 12); $mo = (($mo - 1) % 12 + 12) % 12 + 1;
  return sprintf('%04d-%02d-%02d', $y, $mo, min($d, (int) date('t', mktime(0, 0, 0, $mo, 1, $y))));
}
function daysBetween(string $a, string $b): int { return (int) round((strtotime($b) - strtotime($a)) / 86400); }
function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float {
  $R = 6371000; $dLat = deg2rad($lat2 - $lat1); $dLng = deg2rad($lng2 - $lng1);
  $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
  return 2 * $R * asin(min(1, sqrt($a)));
}
function publicEmployee(array $e, ?array $viewer = null): array {
  $out = $e;
  unset($out['pin_hash'], $out['activation_code']);
  $own = $viewer && (int) $viewer['id'] === (int) $e['id']; // people always see their own pay and plan
  if (!$viewer || (!$own && !can($viewer, 'pay.view'))) unset($out['basic'], $out['allowances'], $out['insured_wage'], $out['pay_plan']);
  if (isset($out['pay_plan']) || array_key_exists('pay_plan', $out)) $out['plan'] = employeePlan($e);
  unset($out['pay_plan']); $out['custom_plan'] = !empty($e['pay_plan']);
  if (isset($out['plan']) && !$own && (!$viewer || !can($viewer, 'pay.view'))) unset($out['plan']);
  if (!$viewer || ($viewer['id'] != $e['id'] && !can($viewer, 'people.view'))) unset($out['national_id'], $out['birth_date'], $out['address']);
  // private details stay with the person, HR and payroll (a manager does not need them)
  if (!$own && (!$viewer || !can($viewer, 'pay.view'))) unset($out['bank_account']);
  if (!$own && (!$viewer || !in_array($viewer['role'], ['hr', 'ceo'], true))) unset($out['disability']);
  if (!$own && (!$viewer || !can($viewer, 'people.view'))) unset($out['emergency_contact']);
  $out['has_pin'] = !empty($e['pin_hash']);
  return $out;
}
