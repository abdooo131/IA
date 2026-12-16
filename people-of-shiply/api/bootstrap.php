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
// true and false go in as 1 and 0: PDO sends false to MySQL as '' which a strict MySQL refuses for a number column
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute(array_map(fn($v) => is_bool($v) ? (int) $v : $v, $p)); return $s; }
function one(string $sql, array $p = []) { $r = q($sql, $p)->fetch(); return $r === false ? null : decRow($r); }
function all(string $sql, array $p = []): array { return array_map('decRow', q($sql, $p)->fetchAll()); }
function val(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : decField($r); }
function insert(string $table, array $row): int {
  $row = encRow($table, $row);
  $cols = array_keys($row);
  q("INSERT INTO $table (" . implode(',', $cols) . ") VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")", array_values($row));
  return (int) db()->lastInsertId();
}
function update(string $table, int $id, array $row): void {
  if (!$row) return;
  $row = encRow($table, $row);
  $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($row)));
  q("UPDATE $table SET $set WHERE id = ?", [...array_values($row), $id]);
}
/* ---------- private fields encrypted at rest ----------
   The national ID and the bank account are stored encrypted (libsodium secretbox) with the key in config.php ('data_key').
   insert() and update() encrypt them; one(), all() and val() give them back as plain text, so the rest of the code reads them as usual.
   Raw SQL that copies the column (payroll freezing the bank account) copies the encrypted text, which is fine. */
const ENCRYPTED_FIELDS = ['employees' => ['national_id', 'bank_account', 'totp_secret', 'insurance_no', 'mobile2', 'personal_email'], 'payroll_lines' => ['bank_account'],
  'emergency_contacts' => ['phone', 'phone2']]; // personal numbers other than the primary mobile (contacts.php)
const ENC_PREFIX = 'enc1:';
function dataKey(): string {
  static $k = null;
  if ($k !== null) return $k;
  $raw = (string) cfg('data_key', '');
  if ($raw === '') {
    // a real server must set its own key: the built in one is public and only for a laptop demo
    if (PHP_SAPI !== 'cli-server' && PHP_SAPI !== 'cli') throw new ApiError('missing_data_key', 503);
    $raw = 'people-of-shiply-dev-only-key-change-me';
  }
  return $k = sodium_crypto_generichash($raw, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
}
function encField(?string $plain): ?string {
  if ($plain === null || trim($plain) === '') return null;
  if (str_starts_with($plain, ENC_PREFIX)) return $plain;
  $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
  return ENC_PREFIX . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, dataKey()));
}
function decField($v) {
  if (!is_string($v) || !str_starts_with($v, ENC_PREFIX)) return $v;
  $raw = base64_decode(substr($v, strlen(ENC_PREFIX)), true);
  if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) return '';
  $p = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), dataKey());
  if ($p === false) { error_log('[pos] a private field could not be decrypted: check data_key in config.php'); return ''; }
  return $p;
}
function encRow(string $table, array $row): array {
  foreach (ENCRYPTED_FIELDS[$table] ?? [] as $c) if (array_key_exists($c, $row)) $row[$c] = encField($row[$c] === null ? null : (string) $row[$c]);
  return $row;
}
function decRow($r) {
  if (!is_array($r)) return $r;
  foreach ($r as $k => $v) if (is_string($v) && str_starts_with($v, ENC_PREFIX)) $r[$k] = decField($v);
  return $r;
}
/** Encrypt every plain value left from before encryption (runs with the migration; safe to run again). */
function encryptExisting(): void {
  foreach (ENCRYPTED_FIELDS as $table => $cols) foreach ($cols as $c) {
    try { $rows = q("SELECT id, $c FROM $table WHERE $c IS NOT NULL AND $c NOT LIKE 'enc1:%'")->fetchAll(); } catch (Throwable $e) { continue; }
    foreach ($rows as $r) q("UPDATE $table SET $c = ? WHERE id = ?", [encField((string) $r[$c]), $r['id']]);
  }
}
/** Bank account as most people may see it: only the last 4 digits. */
function maskBank(?string $b): ?string {
  if ($b === null || $b === '') return $b;
  $tail = mb_substr(preg_replace('/\s+/', '', $b), -4);
  return '•••• ' . $tail;
}
/** Who sees full bank accounts: finance, HR and the CEO. */
function seesFullBank(?array $u): bool { return $u !== null && hasRoleOr($u, 'pay.view', 'finance', 'hr', 'ceo'); }

/* ---------- counters for sign in, reset and public form limits ---------- */
function throttleGet(string $k): array {
  $r = q('SELECT n, t, until_t FROM throttle WHERE k = ?', [$k])->fetch();
  return $r ? ['n' => (int) $r['n'], 't' => (int) $r['t'], 'until' => (int) $r['until_t']] : ['n' => 0, 't' => 0, 'until' => 0];
}
function throttleSet(string $k, array $v): void {
  $up = fn() => q('UPDATE throttle SET n = ?, t = ?, until_t = ? WHERE k = ?', [$v['n'], $v['t'], $v['until'] ?? 0, $k]);
  if (q('SELECT COUNT(*) FROM throttle WHERE k = ?', [$k])->fetchColumn()) { $up(); return; }
  try { q('INSERT INTO throttle (k, n, t, until_t) VALUES (?, ?, ?, ?)', [$k, $v['n'], $v['t'], $v['until'] ?? 0]); }
  catch (PDOException $e) { if (!isDuplicateKey($e)) throw $e; $up(); } // a parallel request added the row first
}
function throttleClear(string $k): void { q('DELETE FROM throttle WHERE k = ?', [$k]); }
/** Count one more event in a sliding window; true when the limit is already reached (the event is still counted). */
function throttleHit(string $k, int $max, int $window): bool {
  $f = throttleGet($k);
  if (time() - $f['t'] > $window) $f = ['n' => 0, 't' => time(), 'until' => 0];
  $f['n']++;
  throttleSet($k, $f);
  return $f['n'] > $max;
}
function clientIp(): string { return (string) ($_SERVER['REMOTE_ADDR'] ?? ''); }

/* ---------- security headers ---------- */
/** Content Security Policy of the pages (index.html, join.html, sales/). The same text is in .htaccess and in each page's meta tag. */
const PAGE_CSP = "default-src 'self'; script-src 'self' https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https:; connect-src 'self'; media-src 'self' blob:; worker-src 'self'; manifest-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'";
function securityHeaders(): void {
  if (headers_sent()) return;
  header('X-Content-Type-Options: nosniff');
  header('X-Frame-Options: DENY');
  header('Referrer-Policy: same-origin');
  header('Permissions-Policy: camera=(self), geolocation=(self), microphone=(), payment=(), usb=()');
  header("Content-Security-Policy: frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
  if ($https) header('Strict-Transport-Security: max-age=31536000');
}

function now(): string { return date('Y-m-d H:i:s'); }
function today(): string { return date('Y-m-d'); }

function setting(string $k, $default = null) {
  $v = val('SELECT v FROM settings WHERE k = ?', [$k]);
  return $v === null ? $default : json_decode($v, true);
}
function setSetting(string $k, $v): void {
  $j = json_encode($v, JSON_UNESCAPED_UNICODE);
  if (val('SELECT COUNT(*) FROM settings WHERE k = ?', [$k])) { q('UPDATE settings SET v = ? WHERE k = ?', [$j, $k]); return; }
  try { insert('settings', ['k' => $k, 'v' => $j]); }
  catch (PDOException $e) { if (!isDuplicateKey($e)) throw $e; q('UPDATE settings SET v = ? WHERE k = ?', [$j, $k]); } // a parallel request added the key first
}
/** Run $fn while holding a named lock, so two requests for the same thing at the same moment take turns.
    MySQL: GET_LOCK (works across every PHP process of the server). SQLite: a lock file in data/locks. */
function withLock(string $name, callable $fn) {
  if (isMysql()) {
    $n = substr('pos_' . (cfg('db')['name'] ?? '') . '_' . $name, 0, 64);
    if (!(int) val('SELECT GET_LOCK(?, 10)', [$n])) throw new ApiError('busy_try_again', 503);
    try { return $fn(); } finally { q('SELECT RELEASE_LOCK(?)', [$n]); }
  }
  $dir = POS_ROOT . '/data/locks'; if (!is_dir($dir)) @mkdir($dir, 0770, true);
  $fh = @fopen($dir . '/' . preg_replace('/[^A-Za-z0-9_]/', '_', $name) . '.lock', 'c');
  if ($fh) flock($fh, LOCK_EX);
  try { return $fn(); } finally { if ($fh) { flock($fh, LOCK_UN); fclose($fh); } }
}
/** A unique key refused the row (MySQL error 1062, SQLite UNIQUE constraint): another request running at the same moment wrote it first. */
function isDuplicateKey(Throwable $e): bool { return $e instanceof PDOException && (string) $e->getCode() === '23000' && (bool) preg_match('/Duplicate entry|UNIQUE constraint/i', $e->getMessage()); }
/** Run $fn again (at most 5 times) when it hit a unique key a parallel request took first, e.g. two new lead numbers made at the same moment. */
function retryOnDuplicate(callable $fn) {
  for ($i = 0; ; $i++) { try { return $fn(); } catch (PDOException $e) { if ($i >= 4 || !isDuplicateKey($e)) throw $e; usleep(random_int(5000, 50000)); } }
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
/** The next free employee code: S-001, S-002 ... one more than the highest S- number in use (and in $taken, codes already given out in the same batch). */
function nextEmployeeCode(array $taken = []): string {
  $max = 0;
  foreach (array_merge(array_column(all("SELECT code FROM employees WHERE code LIKE 'S-%'"), 'code'), $taken) as $c)
    if (preg_match('/^S-(\d{1,6})$/i', (string) $c, $m)) $max = max($max, (int) $m[1]);
  return sprintf('S-%03d', $max + 1);
}
function isManager(array $u): bool { return (bool) val('SELECT COUNT(*) FROM employees WHERE manager_id = ? AND status != ?', [$u['id'], 'left']); }
function hasRole(array $u, string ...$roles): bool { return in_array($u['role'], $roles, true); }
const ROLES = ['employee', 'sales', 'account_manager', 'sales_manager', 'hr', 'finance', 'admin', 'legal', 'ceo'];
/** Roles only the CEO gives or removes. The lawyer (legal) can be an outside person: not on payroll, attendance, papers or headcount. */
const PRIVILEGED_ROLES = ['hr', 'finance', 'admin', 'legal', 'ceo'];
/* ---------- custom roles: the CEO adds roles (Operations manager, Hub supervisor, Courier...) on the Roles and access page.
   Stored in the setting custom_roles as key => {key, label, label_ar, about, about_ar, perms, created_at, created_by}.
   Keys look like r_ops_manager, are made from the English name and are never handed out again (role_keys_used).
   A custom role gets only what the matrix gives it: in checks written by role name it counts as an ordinary employee. ---------- */
function customRoles(bool $fresh = false): array {
  static $c = null;
  if ($c !== null && !$fresh) return $c;
  $c = [];
  try { $raw = setting('custom_roles') ?: []; } catch (Throwable $e) { $raw = []; }
  foreach ((array) $raw as $k => $r) if (is_array($r) && is_string($k) && preg_match('/^r_[a-z0-9_]{1,26}$/', $k)) $c[$k] = $r + ['key' => $k, 'label' => $k, 'label_ar' => '', 'about' => '', 'about_ar' => '', 'perms' => []];
  return $c;
}
function isCustomRole(string $r): bool { return isset(customRoles()[$r]); }
/** Every role a person can hold: the built in ones, then the ones the CEO added. */
function allRoles(): array { return array_merge(ROLES, array_keys(customRoles())); }
/** A check written by role name, opened to custom roles through one permission: the built in roles listed keep exactly today's behaviour,
    and a person with a custom role passes only when the matrix (or their extra access) gives them $perm. */
function hasRoleOr(array $u, string $perm, string ...$roles): bool {
  return in_array($u['role'] ?? '', $roles, true) || (isCustomRole((string) ($u['role'] ?? '')) && can($u, $perm));
}
/** Only the CEO gives or removes a privileged role. A custom role is privileged when it holds any power that the ordinary roles
    (employee and the sales roles) do not hold, for example seeing pay or people files. */
function isPrivilegedRole(string $r): bool {
  if (in_array($r, PRIVILEGED_ROLES, true)) return true;
  if (!isCustomRole($r)) return false;
  $m = permMap(); $plain = [];
  foreach ($m as $perm => $holders) if (array_intersect($holders, ['employee', 'sales', 'account_manager', 'sales_manager'])) $plain[] = $perm;
  foreach ($m as $perm => $holders) if (in_array($r, $holders, true) && !in_array($perm, $plain, true)) return true;
  return false;
}
/** Display names of a role: [English, Arabic, about in English, about in Arabic]. Built in names can be renamed by the CEO (role_names). */
function roleInfo(string $r): array {
  if (isCustomRole($r)) { $c = customRoles()[$r]; return [(string) $c['label'], (string) ($c['label_ar'] ?: $c['label']), (string) $c['about'], (string) ($c['about_ar'] ?: $c['about'])]; }
  $base = defined('ROLE_INFO') && isset(ROLE_INFO[$r]) ? ROLE_INFO[$r] : [$r, $r, '', ''];
  try { $n = (setting('role_names') ?: [])[$r] ?? null; } catch (Throwable $e) { $n = null; }
  if (is_array($n)) foreach (['label' => 0, 'label_ar' => 1, 'about' => 2, 'about_ar' => 3] as $k => $i) if (!empty($n[$k])) $base[$i] = (string) $n[$k];
  return $base;
}
/** The one list of role names the app shows (sent with load; core.js puts it in the dictionary as role_<key>). */
function roleLabels(): array {
  $o = [];
  foreach (allRoles() as $r) { $i = roleInfo($r); $o[] = ['key' => $r, 'label' => $i[0], 'label_ar' => $i[1], 'custom' => isCustomRole($r)]; }
  return $o;
}
/** A role typed by a person (import files): its key, or its English or Arabic name, any case. Null when there is no such role. */
function roleFromText(string $s): ?string {
  $s = trim($s); if ($s === '') return null;
  $low = mb_strtolower($s);
  foreach (allRoles() as $r) if ($low === $r) return $r;
  foreach (allRoles() as $r) { $i = roleInfo($r); if ($low === mb_strtolower($i[0]) || $s === $i[1]) return $r; }
  $u = str_replace([' ', '-'], '_', $low);
  foreach (allRoles() as $r) if ($u === $r) return $r;
  return null;
}
/** The company default: who can do what. The CEO can change it on the Roles and access page (stored as perm_overrides). */
function permDefaults(): array {
  return [
    'people.view'      => ['hr', 'ceo', 'admin', 'finance'],
    'people.edit'      => ['hr', 'admin', 'ceo'],
    'pay.view'         => ['hr', 'finance', 'ceo'],
    'docs.issue'       => ['hr', 'ceo'],
    'docs.verify'      => ['hr', 'ceo'],
    'policies.manage'  => ['hr', 'ceo'],                       // write policies, send them for review, hide drafts
    'policies.publish' => ['ceo'],                             // publish a policy (or a new version) to staff, hide or show a published one
    'hub.edit'         => ['hr', 'ceo'],                       // write and publish knowledge hub articles
    'sites.manage'     => ['hr', 'admin', 'ceo'],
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
    'contracts.view'   => ['hr', 'finance', 'legal', 'ceo'],    // the contracts register and its files (each kind still checked: employee, client, outside)
    'contracts.manage' => ['hr', 'ceo'],                        // add and change outside contracts, upload signed scans, run the template library
    'policies.review'  => ['legal'],                            // read every policy, drafts and reviews included, and comment on them (never publish)
  ];
}
/** Cells nobody can change: payroll is prepared by finance and approved by the CEO (four eyes),
    and the CEO never loses a power so nobody can be locked out. */
function permLocked(string $perm, string $role): bool {
  if ($perm === 'pay.run') return true;
  if ($role === 'legal') return true; // the lawyer's access is fixed: read and comment on contracts, templates and policies, nothing else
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
  // custom roles: the powers the CEO ticked for them (never payroll preparation)
  foreach (customRoles() as $k => $c) foreach ((array) ($c['perms'] ?? []) as $perm)
    if (isset($m[$perm]) && $perm !== 'pay.run' && !in_array($k, $m[$perm], true)) $m[$perm][] = $k;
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

/** Discipline (cases and warnings) is private: the person, their line managers up the chain, HR and the CEO.
    Seeing a person's file (finance, IT admin) is not enough. Finance also sees the cash shortage cases it records. */
function isAbove(array $u, array $e): bool {
  $m = $e['manager_id'] ?? null; $guard = 0;
  while ($m && $guard++ < 20) { if ($m == $u['id']) return true; $m = val('SELECT manager_id FROM employees WHERE id = ?', [$m]); }
  return false;
}
function canSeeDiscipline(array $u, array $e, ?array $case = null): bool {
  if ((int) $u['id'] === (int) $e['id'] || hasRole($u, 'hr', 'ceo') || isAbove($u, $e)) return true;
  if ($case && ((int) ($case['opened_by'] ?? 0) === (int) $u['id'] || (($case['kind'] ?? '') === 'shortage' && hasRole($u, 'finance')))) return true;
  return false;
}

/* ---------- audit and notifications ---------- */
function audit(string $action, string $target = '', $detail = null): void {
  $u = $_SESSION['uid'] ?? null;
  insert('audit', ['at' => now(), 'actor_id' => $u, 'action' => $action, 'target' => $target,
    'detail' => $detail === null ? null : (is_string($detail) ? $detail : json_encode($detail, JSON_UNESCAPED_UNICODE)),
    'ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
}
/* ---------- one text, two languages ----------
   Every notice is written in English and Arabic and kept as "English||Arabic". The app shows the reader's language (bi() in core.js);
   Slack, email and phone alerts pick the receiver's language (employees.lang, English by default). */
function tx(string $en, string $ar): string { return $en . '||' . $ar; }
function inLang(string $s, string $lang): string {
  if (!str_contains($s, '||')) return $s;
  $p = explode('||', $s);
  return $lang === 'ar' ? (string) ($p[1] ?? $p[0]) : (string) $p[0];
}
/** The language of the person reading this answer: the app sends it with every call (X-Lang), else their saved choice. */
function readerLang(): string {
  $h = strtolower((string) ($_SERVER['HTTP_X_LANG'] ?? ''));
  if ($h === 'ar' || $h === 'en') return $h;
  $u = function_exists('me') ? me() : null;
  return ($u['lang'] ?? 'en') === 'ar' ? 'ar' : 'en';
}
/** SQL for a person's name in the reader's language, e.g. nmSql('e') gives COALESCE(e.name, e.name_ar) for an English reader. */
function nmSql(string $alias = ''): string { $a = $alias === '' ? '' : $alias . '.'; return readerLang() === 'ar' ? "COALESCE({$a}name_ar, {$a}name)" : "COALESCE(NULLIF({$a}name, ''), {$a}name_ar)"; }
/** "2026-11" as "November 2026" or "نوفمبر 2026" for notices, emails and Slack. */
function monthEn(string $ym): string { $t = strtotime($ym . '-01'); return $t ? date('F Y', $t) : $ym; }
function monthAr(string $ym): string {
  $t = strtotime($ym . '-01'); if (!$t) return $ym;
  $n = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
  return $n[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}
function langOf(int $empId): string { return (string) val('SELECT lang FROM employees WHERE id = ?', [$empId]) === 'ar' ? 'ar' : 'en'; }
/** A person's name for an English reader and for an Arabic reader. */
function nameEn(?array $e): string { return (string) (($e['name'] ?? '') ?: ($e['name_ar'] ?? '')); }
function nameAr(?array $e): string { return (string) (($e['name_ar'] ?? '') ?: ($e['name'] ?? '')); }
/** $kind names the type of notice for automated email (daily.php mailKinds): payslip, sign, case, approval_wait, security, request. */
function notify(int $empId, string $title, string $body = '', string $link = '', string $kind = ''): void {
  $nid = insert('notifications', ['employee_id' => $empId, 'title' => $title, 'body' => $body, 'link' => $link, 'created_at' => now()]);
  slackQueue($empId, $title, $body, $link);
  if (function_exists('mailQueue')) mailQueue($empId, $title, $body, $link, $kind); // email: the types the CEO set for everyone, and what each person chose (profile.php, daily.php)
  if (function_exists('pushQueue')) pushQueue($empId, $title, $body, $link, 'pos-n' . $nid); // phone alerts, sent after the answer goes out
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
  $ch = curl_init(rtrim((string) cfg('slack_api', 'https://slack.com/api'), '/') . '/' . $method);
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
  $lang = langOf($empId); $title = inLang($title, $lang); $body = inLang($body, $lang); // in the person's own language
  $url = rtrim((string) cfg('app_url', ''), '/');
  $text = '*' . $title . '*' . ($body !== '' ? "\n" . $body : '') . ($url && $link ? "\n<" . $url . '/' . $link . '|' . ($lang === 'ar' ? 'افتح في People of Shiply' : 'Open in People of Shiply') . '>' : '');
  return slackCall('chat.postMessage', ['channel' => $uid, 'text' => $text, 'unfurl_links' => 'false']);
}
function notifyRole(string $role, string $title, string $body = '', string $link = '', string $kind = ''): void {
  foreach (all('SELECT id FROM employees WHERE role = ? AND status != ?', [$role, 'left']) as $r) notify((int) $r['id'], $title, $body, $link, $kind);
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
  unset($out['pin_hash'], $out['activation_code'], $out['activation_at'], $out['totp_secret'], $out['totp_backup'], $out['totp_last'], $out['mail_token']);
  $out['two_step'] = !empty($e['totp_on']); unset($out['totp_on']);
  if ($viewer && can($viewer, 'people.edit')) $out['signed_in'] = !empty($e['pin_hash']); // HR sees who still needs their welcome codes
  $own = $viewer && (int) $viewer['id'] === (int) $e['id']; // people always see their own pay and plan
  if (!$viewer || (!$own && !can($viewer, 'pay.view'))) unset($out['basic'], $out['allowances'], $out['insured_wage'], $out['pay_plan'], $out['overtime_rate_day'], $out['overtime_rate_night']);
  if (isset($out['pay_plan']) || array_key_exists('pay_plan', $out)) $out['plan'] = employeePlan($e);
  unset($out['pay_plan']); $out['custom_plan'] = !empty($e['pay_plan']);
  if (isset($out['plan']) && !$own && (!$viewer || !can($viewer, 'pay.view'))) unset($out['plan']);
  if (!$viewer || ($viewer['id'] != $e['id'] && !can($viewer, 'people.view'))) unset($out['national_id'], $out['birth_date'], $out['address'], $out['insurance_no'], $out['insurance_date']);
  // private details stay with the person, HR and payroll (a manager does not need them)
  if (!$own && (!$viewer || !can($viewer, 'pay.view'))) unset($out['bank_account']);
  elseif (!seesFullBank($viewer)) $out['bank_account'] = maskBank($out['bank_account'] ?? null); // the person and others with pay access see the last 4 digits only
  // a sign in lock is shown to HR and the CEO, who can lift it
  if ($viewer && in_array($viewer['role'], ['hr', 'ceo'], true) && function_exists('accountLockedUntil')) $out['locked_until'] = accountLockedUntil((string) $e['code']);
  if (!$own && (!$viewer || !in_array($viewer['role'], ['hr', 'ceo'], true))) unset($out['disability']);
  if (!$own && (!$viewer || !can($viewer, 'people.view'))) unset($out['emergency_contact']);
  $out['has_pin'] = !empty($e['pin_hash']);
  if (function_exists('contactsFilter')) $out = contactsFilter($out, $e, $viewer); // personal numbers for the person, HR, the CEO (and the managers above, emergency only); the company phone for all
  return $out;
}
