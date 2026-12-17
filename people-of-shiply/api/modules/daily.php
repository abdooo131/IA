<?php
// People of Shiply: the everyday layer.
//  * field check in trust: live camera selfie stamped with the server time, GPS accuracy, outside the site, impossible travel,
//    one phone used by two people the same day; all flagged for HR and the manager, nobody genuine is ever blocked
//  * check in without signal: the phone keeps the check in with the time it was taken and sends it when it is online again
//  * bulk employee import from CSV or Excel with a preview, per row errors and one time activation codes
//  * "For you to do" on Home and the CEO's company pulse
//  * the payroll check for the CEO: this month against last month, per person and in total
//  * automated email: the types the CEO sends to everyone, a monthly digest, and a way to stop what is not essential
declare(strict_types=1);

function dailyMigrate(): void {
  addColumn('attendance', 'device', 'VARCHAR(64)');      // a hash of the phone's own random id (never the id itself)
  addColumn('attendance', 'out_device', 'VARCHAR(64)');
  addColumn('attendance', 'capture', 'VARCHAR(10)');     // live: taken from the camera inside the app
  addColumn('attendance', 'sent_at', 'VARCHAR(20)');     // an offline check in: when it reached the server
  addColumn('employees', 'mail_off', 'TEXT');            // email types the person turned off (JSON list)
  addColumn('employees', 'mail_token', 'VARCHAR(40)');   // for the stop link in emails
}

/* ================= field check in trust ================= */
function trustDevice(): string {
  $d = preg_replace('/[^A-Za-z0-9\-]/', '', (string) arg('device', ''));
  return $d === '' ? '' : substr(hash('sha256', 'pos-device:' . $d), 0, 32);
}
/** Flags for one punch. None of them refuses the punch: HR and the manager look at them. */
function trustFlags(array $u, float $lat, float $lng, int $acc, int $ts, bool $offline, bool $out): array {
  $f = [];
  $max = (int) (setting('attendance')['max_accuracy'] ?? 150);
  if ($acc <= 0) $f[] = 'no_accuracy'; elseif ($acc > $max) $f[] = 'low_accuracy';
  // impossible travel: the last punch in the two days before, compared by distance and time
  $best = null;
  foreach (all('SELECT check_in, check_out, in_lat, in_lng, out_lat, out_lng FROM attendance WHERE employee_id = ? AND day >= ? AND check_in IS NOT NULL', [$u['id'], date('Y-m-d', $ts - 2 * 86400)]) as $r)
    foreach ([[$r['check_in'], $r['in_lat'], $r['in_lng']], [$r['check_out'], $r['out_lat'], $r['out_lng']]] as [$at, $la, $ln]) {
      if (!$at || $la === null || $ln === null) continue;
      $t = strtotime((string) $at); if ($t >= $ts) continue;
      if (!$best || $t > $best[0]) $best = [$t, (float) $la, (float) $ln];
    }
  if ($best) {
    $km = haversine($lat, $lng, $best[1], $best[2]) / 1000; $h = max(1 / 60, ($ts - $best[0]) / 3600);
    if ($km > 2 && $km / $h > (float) (setting('attendance')['max_speed_kmh'] ?? 150)) $f[] = 'impossible_travel';
  }
  // one phone, two people on the same day
  $dev = trustDevice();
  if ($dev !== '' && val('SELECT COUNT(*) FROM attendance WHERE employee_id != ? AND day = ? AND (device = ? OR out_device = ?)', [$u['id'], date('Y-m-d', $ts), $dev, $dev])) $f[] = 'shared_device';
  if ($offline) {
    $f[] = 'sent_late';
    if (time() - $ts > 60 * (int) (setting('attendance')['offline_very_late_min'] ?? 120)) $f[] = 'very_late';
    // the person did something in the app after the time they say they had no signal: the phone was online, so the time is doubtful
    if (val('SELECT COUNT(*) FROM audit WHERE actor_id = ? AND at > ? AND at < ?', [$u['id'], date('Y-m-d H:i:s', $ts + 60), date('Y-m-d H:i:s', time() - 120)])) $f[] = 'online_meanwhile';
  }
  return $f;
}
function trustColumns(array $u, int $ts, string $which): array {
  $dev = trustDevice();
  if ($which === 'out') return $dev !== '' ? ['out_device' => $dev] : [];
  return ['device' => $dev ?: null, 'capture' => arg('capture') === 'live' ? 'live' : (arg('no_camera') ? 'none' : 'file'), 'sent_at' => $ts < time() - 30 ? now() : null];
}
/** The other person who used the same phone that day is flagged too. */
function trustAfterPunch(array $u, string $day, array $flags): void {
  if (!in_array('shared_device', $flags, true)) return;
  $dev = trustDevice(); if ($dev === '') return;
  foreach (all('SELECT id, flags FROM attendance WHERE employee_id != ? AND day = ? AND (device = ? OR out_device = ?)', [$u['id'], $day, $dev, $dev]) as $r) {
    $fl = array_filter(explode(',', (string) $r['flags'])); if (in_array('shared_device', $fl, true)) continue;
    $fl[] = 'shared_device'; update('attendance', (int) $r['id'], ['flags' => implode(',', $fl)]);
  }
}
/** Writes the employee code and the server time on the selfie itself (needs GD; skipped quietly without it). */
function stampSelfie(string $rel, array $u, int $ts, bool $offline): void {
  if (!function_exists('imagecreatefromstring')) return;
  $path = POS_ROOT . '/' . $rel; $bin = @file_get_contents($path); if ($bin === false) return;
  $im = @imagecreatefromstring($bin); if (!$im) return;
  $w = imagesx($im); $h = imagesy($im);
  $line1 = $u['code'] . '  ' . date('Y-m-d H:i:s', $ts) . ' Cairo';
  $line2 = $offline ? 'taken offline, received ' . date('Y-m-d H:i', time()) : 'server time';
  imagefilledrectangle($im, 0, $h - 34, $w, $h, imagecolorallocatealpha($im, 2, 20, 60, 40));
  $white = imagecolorallocate($im, 255, 255, 255);
  imagestring($im, 3, 8, $h - 31, $line1, $white); imagestring($im, 2, 8, $h - 16, $line2, $white);
  imagejpeg($im, $path, 80); imagedestroy($im);
}
/** Flagged check ins: HR and the CEO see everyone, a manager sees their team. */
function a_attFlags(): array {
  $u = requireUser();
  $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) arg('from', '')) ? (string) arg('from') : date('Y-m-d', strtotime('-6 days'));
  $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) arg('to', '')) ? (string) arg('to') : today();
  if (!can($u, 'attendance.all') && !isManager($u)) fail('not_allowed', 403);
  return ['from' => $from, 'to' => $to, 'rows' => attFlagsFor($u, $from, $to)];
}
function attFlagsFor(array $u, string $from, string $to): array {
  $all = can($u, 'attendance.all');
  if (!$all && !isManager($u)) return [];
  $rows = all("SELECT a.*, e.code, e.name, e.name_ar, e.manager_id, s.name AS site FROM attendance a JOIN employees e ON e.id = a.employee_id LEFT JOIN sites s ON s.id = a.in_site_id
    WHERE a.day >= ? AND a.day <= ? AND a.flags IS NOT NULL AND a.flags != '' ORDER BY a.day DESC, a.check_in DESC", [$from, $to]);
  $out = [];
  foreach ($rows as $r) {
    if (!$all && (int) $r['manager_id'] !== (int) $u['id']) continue;
    $fl = array_values(array_diff(array_filter(explode(',', (string) $r['flags'])), ['wfh']));
    if (!$fl || $fl === ['field']) continue;
    $with = [];
    if (in_array('shared_device', $fl, true) && $r['device'])
      foreach (all('SELECT e.code, e.name, e.name_ar FROM attendance a JOIN employees e ON e.id = a.employee_id WHERE a.day = ? AND a.employee_id != ? AND (a.device = ? OR a.out_device = ?)', [$r['day'], $r['employee_id'], $r['device'], $r['device']]) as $o) $with[] = $o;
    $out[] = ['att_id' => (int) $r['id'], 'employee_id' => (int) $r['employee_id'], 'code' => $r['code'], 'name' => $r['name'], 'name_ar' => $r['name_ar'], 'day' => $r['day'],
      'check_in' => $r['check_in'], 'check_out' => $r['check_out'], 'site' => $r['site'], 'distance' => $r['in_distance'], 'accuracy' => $r['in_accuracy'],
      'lat' => $r['in_lat'], 'lng' => $r['in_lng'], 'flags' => $fl, 'source' => $r['source'], 'sent_at' => $r['sent_at'], 'capture' => $r['capture'],
      'has_selfie' => !empty($r['selfie']), 'shared_with' => $with];
  }
  return $out;
}
/** A check in or out taken without signal, sent when the phone is online again. Marked as sent late; very late is flagged. */
function a_punchLate(): array {
  $u = requireUser();
  $qid = preg_replace('/[^A-Za-z0-9\-]/', '', (string) arg('qid', ''));
  if ($qid === '' || strlen($qid) > 64) fail('bad_request');
  $key = 'offq:' . $u['id'] . ':' . $qid;
  if (throttleGet($key)['n'] > 0) return ['duplicate' => true];
  $taken = (string) arg('taken_at', '');
  $ts = ctype_digit($taken) ? intdiv((int) $taken, strlen($taken) > 11 ? 1000 : 1) : (int) strtotime($taken);
  if ($ts <= 0 || $ts > time() + 120) fail('bad_time');
  if ($ts < time() - 2 * 86400) fail('offline_too_old');
  $ts = min($ts, time());
  $kind = arg('kind') === 'out' ? 'out' : 'in';
  $day = shiftDayFor($u, $ts);
  $rec = one('SELECT check_in, check_out FROM attendance WHERE employee_id = ? AND day = ?', [$u['id'], $day]);
  throttleSet($key, ['n' => 1, 't' => time(), 'until' => 0]);
  if ($kind === 'in' && $rec && $rec['check_in']) return ['skipped' => 'already_in', 'day' => $day];
  if ($kind === 'out' && (!$rec || !$rec['check_in'])) return ['skipped' => 'no_check_in', 'day' => $day];
  if ($kind === 'out' && $rec['check_out']) return ['skipped' => 'already_out', 'day' => $day];
  return punchAt($u, $ts, true) + ['offline' => true];
}

/* ================= bulk employee import ================= */
const IMPORT_COLS = ['code', 'name', 'name_ar', 'title', 'job_key', 'department', 'manager_code', 'role', 'email', 'mobile', 'national_id', 'birth_date', 'gender',
  'hire_date', 'contract_type', 'probation_months', 'schedule', 'field_work', 'track_attendance', 'shift_start', 'shift_end', 'site', 'basic', 'allowances', 'insured_wage', 'bank_account',
  'mobile2', 'personal_email', 'whatsapp', 'emergency_name', 'emergency_relation', 'emergency_phone']; // contact columns (contacts.php)
const IMPORT_PAY = ['basic', 'allowances', 'insured_wage'];

function a_importTemplate(): void {
  $u = requireUser(); need(can($u, 'people.edit'));
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="people-import-template.csv"');
  // the example row shows the format and is skipped by the import (code EXAMPLE), so it can never become a real person
  $jobs = array_values(array_filter(setting('job_titles') ?? [], fn($t) => !in_array($t['key'] ?? '', ['ceo'], true)));
  usort($jobs, fn($a, $b) => strnatcmp((string) ($a['grade'] ?? ''), (string) ($b['grade'] ?? '')));
  $job = $jobs[0]['key'] ?? '';
  $dept = (string) (val('SELECT name FROM departments ORDER BY id') ?? '');
  echo "\xEF\xBB\xBF" . implode(',', IMPORT_COLS) . "\n";
  $ex = ['EXAMPLE', 'Example row: replace it with your first person', 'سطر مثال: اكتب مكانه أول زميل', '', $job, $dept, $u['code'], 'employee', 'name@example.com', '01000000000', '', '1995-05-20', 'female',
    date('Y-m-d'), 'full_time', '3', '', '0', '1', '09:00', '17:00', '', '', '', '', '', '', 'name.home@example.com', '', 'Example Parent', 'father', '01000000001'];
  $f = fopen('php://output', 'w'); fputcsv($f, $ex); fclose($f);
}
/** Rows from a CSV text or an .xlsx file (first sheet), header row first. */
function importRows(): array {
  $rows = [];
  if (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
    if ((int) $_FILES['file']['size'] > 5 * 1024 * 1024) fail('too_big');
    $name = strtolower((string) $_FILES['file']['name']);
    if (str_ends_with($name, '.xlsx')) $rows = xlsxRows($_FILES['file']['tmp_name']);
    else $rows = csvRows((string) file_get_contents($_FILES['file']['tmp_name']));
  } else $rows = csvRows((string) arg('csv', ''));
  $rows = array_values(array_filter($rows, fn($r) => implode('', array_map('trim', array_map('strval', $r))) !== ''));
  if (count($rows) < 2) fail('import_empty');
  if (count($rows) > 501) fail('too_many');
  return $rows;
}
function csvRows(string $txt): array {
  $txt = preg_replace('/^\xEF\xBB\xBF/', '', $txt);
  $first = strtok($txt, "\n") ?: '';
  $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : (substr_count($first, "\t") > substr_count($first, ',') ? "\t" : ',');
  $out = []; $f = fopen('php://temp', 'r+'); fwrite($f, $txt); rewind($f);
  while (($r = fgetcsv($f, 0, $sep, '"', '')) !== false) $out[] = $r;
  fclose($f); return $out;
}
/** A small reader for the first sheet of an .xlsx file: shared strings, inline strings and numbers (dates come as day numbers). */
function xlsxRows(string $path): array {
  if (!class_exists('ZipArchive')) fail('xlsx_unsupported');
  $z = new ZipArchive(); if ($z->open($path) !== true) fail('bad_file_type');
  $shared = [];
  if (($x = $z->getFromName('xl/sharedStrings.xml')) !== false) {
    $doc = @simplexml_load_string($x, 'SimpleXMLElement', LIBXML_NONET); if ($doc === false) fail('bad_file_type');
    foreach ($doc->si as $si) { $t = ''; if (isset($si->t)) $t = (string) $si->t; foreach ($si->r as $r) $t .= (string) $r->t; $shared[] = $t; }
  }
  $sheet = 'xl/worksheets/sheet1.xml';
  if (($wb = $z->getFromName('xl/workbook.xml')) !== false && ($rels = $z->getFromName('xl/_rels/workbook.xml.rels')) !== false) {
    $w = @simplexml_load_string($wb, 'SimpleXMLElement', LIBXML_NONET); $rl = @simplexml_load_string($rels, 'SimpleXMLElement', LIBXML_NONET);
    if ($w && $rl && isset($w->sheets->sheet[0])) {
      $rid = (string) $w->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
      foreach ($rl->Relationship as $r) if ((string) $r['Id'] === $rid) { $tg = ltrim((string) $r['Target'], '/'); $sheet = str_starts_with($tg, 'xl/') ? $tg : 'xl/' . $tg; }
    }
  }
  $x = $z->getFromName($sheet); $z->close();
  if ($x === false) fail('bad_file_type');
  $doc = @simplexml_load_string($x, 'SimpleXMLElement', LIBXML_NONET); if ($doc === false) fail('bad_file_type');
  $rows = [];
  foreach ($doc->sheetData->row as $row) {
    $line = [];
    foreach ($row->c as $c) {
      $ref = (string) $c['r']; $col = 0;
      foreach (str_split(preg_replace('/\d+/', '', $ref)) as $ch) $col = $col * 26 + (ord($ch) - 64);
      $t = (string) $c['t']; $v = (string) $c->v;
      if ($t === 's') $v = $shared[(int) $v] ?? ''; elseif ($t === 'inlineStr') $v = (string) $c->is->t; elseif ($t === 'b') $v = $v === '1' ? '1' : '0';
      $line[max(0, $col - 1)] = $v;
    }
    if ($line) { $max = max(array_keys($line)); $full = []; for ($i = 0; $i <= $max; $i++) $full[] = $line[$i] ?? ''; $rows[] = $full; }
  }
  return $rows;
}
/** Y-m-d from 2026-01-31, 31/01/2026 or an Excel day number; '' when empty; null when it cannot be read. */
function importDate(string $v): ?string {
  $v = trim(cleanDigits($v)); if ($v === '') return '';
  if (preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', $v)) { [$y, $m, $d] = array_map('intval', explode('-', $v)); return checkdate($m, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $m, $d) : null; }
  if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $v, $m)) return checkdate((int) $m[2], (int) $m[1], (int) $m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]) : null;
  if (preg_match('/^\d{4,5}(\.\d+)?$/', $v)) { $n = (int) floor((float) $v); if ($n > 20000 && $n < 80000) return gmdate('Y-m-d', ($n - 25569) * 86400); }
  return null;
}
/** Every row checked against the same rules as adding one person by hand, plus duplicates inside the file. */
function importCheck(array $u, array $rows): array {
  $head = array_map(fn($h) => strtolower(str_replace([' ', '-'], '_', trim((string) $h))), $rows[0]);
  $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', $head[0]);
  $unknown = array_values(array_filter($head, fn($h) => $h !== '' && !in_array($h, IMPORT_COLS, true)));
  foreach (['name', 'hire_date'] as $k) if (!in_array($k, $head, true)) fail('import_missing_column:' . $k);
  $isCeo = $u['role'] === 'ceo'; $hasCeo = (int) val("SELECT COUNT(*) FROM employees WHERE role = 'ceo'") > 0;
  $depts = all('SELECT id, name, name_ar FROM departments'); $sites = all('SELECT id, name FROM sites');
  $existingCodes = []; $existingIds = []; $existingEmails = [];
  foreach (all('SELECT id, code, national_id, email FROM employees') as $e) {
    $existingCodes[strtoupper((string) $e['code'])] = (int) $e['id'];
    if ($e['national_id']) $existingIds[(string) $e['national_id']] = $e['code'];
    if ($e['email']) $existingEmails[strtolower((string) $e['email'])] = $e['code'];
  }
  $fileCodes = []; $fileIds = []; $fileEmails = []; $out = [];
  foreach (array_slice($rows, 1) as $i => $raw) {
    $r = []; foreach ($head as $j => $h) if (in_array($h, IMPORT_COLS, true)) $r[$h] = trim((string) ($raw[$j] ?? ''));
    if (strtoupper($r['code'] ?? '') === 'EXAMPLE') continue; // the template's example row
    $err = []; $e = function (string $en, string $ar) use (&$err): void { $err[] = tx($en, $ar); }; // by reference: an arrow function would only fill a copy
    $row = [];
    $code = strtoupper($r['code'] ?? '');
    if ($code === '' && trim($r['name'] ?? '') !== '') $code = nextEmployeeCode(array_keys($fileCodes)); // empty code: the system gives the next one
    if ($code === '') $e('The employee code is missing', 'كود الموظف ناقص');
    elseif (!preg_match('/^[A-Z0-9-]{2,20}$/', $code)) $e('The code can only have English letters, numbers and dashes', 'الكود لازم حروف إنجليزي وأرقام بس');
    elseif (isset($existingCodes[$code])) $e('This code is already used by someone in the system', 'الكود ده مستخدم لزميل في النظام');
    elseif (isset($fileCodes[$code])) $e('This code is repeated in the file (row ' . $fileCodes[$code] . ')', 'الكود ده متكرر في الملف (سطر ' . $fileCodes[$code] . ')');
    if ($code !== '') { $fileCodes[$code] ??= $i + 2; $row['code'] = $code; }
    if (($r['name'] ?? '') === '') $e('The name is missing', 'الاسم ناقص'); else $row['name'] = mb_substr($r['name'], 0, 150);
    if (($r['name_ar'] ?? '') !== '') $row['name_ar'] = mb_substr($r['name_ar'], 0, 150);
    foreach (['hire_date', 'birth_date'] as $k) {
      $d = importDate($r[$k] ?? '');
      if ($d === null) $e('The ' . str_replace('_', ' ', $k) . ' is not a date (use 2026-01-31 or 31/01/2026)', ($k === 'hire_date' ? 'تاريخ التعيين' : 'تاريخ الميلاد') . ' مش مظبوط (اكتبه 2026-01-31 أو 31/01/2026)');
      elseif ($d !== '') $row[$k] = $d;
    }
    if (!isset($row['hire_date']) && importDate($r['hire_date'] ?? '') === '') $e('The hire date is missing', 'تاريخ التعيين ناقص');
    if (isset($row['birth_date'], $row['hire_date']) && $row['birth_date'] >= $row['hire_date']) $e('The birth date is after the hire date', 'تاريخ الميلاد بعد تاريخ التعيين');
    if (($r['job_key'] ?? '') !== '') { $t = jobTitle($r['job_key']); if (!$t) $e('Unknown job key: ' . $r['job_key'] . '. The list of job keys is on the import page', 'وظيفة مش موجودة في الهيكل: ' . $r['job_key'] . '. قايمة الوظايف في صفحة الاستيراد'); else { $row['job_key'] = $t['key']; $row['title'] = $t['title']; $row['level'] = $t['grade']; $row['schedule'] = $t['schedule'] ?? null; $row['on_call'] = !empty($t['on_call']) ? 1 : 0; } }
    if (($r['title'] ?? '') !== '') $row['title'] = mb_substr($r['title'], 0, 150);
    if (($r['department'] ?? '') !== '') {
      $want = mb_strtolower($r['department']); $hit = null;
      foreach ($depts as $d) if ((string) $d['id'] === $r['department'] || mb_strtolower((string) $d['name']) === $want || mb_strtolower((string) $d['name_ar']) === $want) $hit = $d;
      if (!$hit) $e('Unknown department: ' . $r['department'] . ($depts ? '. Use one of: ' . implode(', ', array_column($depts, 'name')) : '. Add the departments first (People, Departments)'), 'قسم مش موجود: ' . $r['department'] . ($depts ? '. اكتب واحد من: ' . implode('، ', array_map(fn($d) => $d['name_ar'] ?: $d['name'], $depts)) : '. ضيف الإدارات الأول (الموظفين، الإدارات)')); else $row['department_id'] = (int) $hit['id'];
    }
    if (($r['manager_code'] ?? '') !== '') {
      $mc = strtoupper($r['manager_code']);
      if ($mc === $code) $e('Someone cannot be their own manager', 'الشخص مينفعش يكون مدير نفسه');
      elseif (!isset($existingCodes[$mc]) && !in_array($mc, array_map('strtoupper', array_column(array_slice($rows, 1), (int) array_search('code', $head, true))), true)) $e('Unknown manager code: ' . $mc, 'كود المدير مش موجود: ' . $mc);
      else $row['_manager'] = $mc;
    }
    $roleIn = trim((string) ($r['role'] ?? '')); $role = $roleIn === '' ? 'employee' : (roleFromText($roleIn) ?? strtolower($roleIn)); // a role key or its English or Arabic name
    if (!in_array($role, allRoles(), true)) $e('Unknown role: ' . $roleIn . '. Use one of: ' . implode(', ', allRoles()), 'دور مش موجود: ' . $roleIn . '. اكتب واحد من: ' . implode('، ', allRoles()));
    elseif ($role === 'ceo' && $hasCeo) $e('A CEO account cannot be imported', 'حساب الرئيس التنفيذي مينفعش يتعمل باستيراد');
    elseif (isPrivilegedRole($role) && !$isCeo && $hasCeo) $e('Only the CEO gives HR, finance, admin or other roles with these powers', 'صلاحيات الموارد البشرية والمالية ومسؤول النظام والأدوار اللي ليها صلاحيات زيها بيديها الرئيس التنفيذي بس');
    else $row['role'] = $role;
    if (($r['email'] ?? '') !== '') {
      $em = strtolower($r['email']);
      if (!filter_var($em, FILTER_VALIDATE_EMAIL)) $e('The email is not right', 'الإيميل مش مظبوط');
      elseif (isset($existingEmails[$em])) $e('This email is already used by ' . $existingEmails[$em], 'الإيميل ده مستخدم لـ ' . $existingEmails[$em]);
      elseif (isset($fileEmails[$em])) $e('This email is repeated in the file', 'الإيميل ده متكرر في الملف');
      else { $row['email'] = $em; $fileEmails[$em] = 1; }
    }
    if (($r['mobile'] ?? '') !== '') { $m = normPhone($r['mobile']); if ($m === null) $e('The mobile number is not right (an Egyptian mobile like 01012345678)', 'رقم الموبايل مش مظبوط (موبايل مصري زي 01012345678)'); else $row['mobile'] = $m; }
    importContacts($r, $row, $e);
    if (($r['national_id'] ?? '') !== '') {
      $nid = preg_replace('/\s+/', '', cleanDigits($r['national_id']));
      if (!preg_match('/^\d{14}$/', $nid)) $e('The national ID must be 14 digits', 'الرقم القومي لازم 14 رقم');
      elseif (isset($existingIds[$nid])) $e('This national ID is already on file for ' . $existingIds[$nid], 'الرقم القومي ده موجود لـ ' . $existingIds[$nid]);
      elseif (isset($fileIds[$nid])) $e('This national ID is repeated in the file (row ' . $fileIds[$nid] . ')', 'الرقم القومي ده متكرر في الملف (سطر ' . $fileIds[$nid] . ')');
      else { $row['national_id'] = $nid; $fileIds[$nid] = $i + 2; }
    }
    if (($r['gender'] ?? '') !== '') { $g = ['male' => 'male', 'm' => 'male', 'ذكر' => 'male', 'female' => 'female', 'f' => 'female', 'أنثى' => 'female', 'انثى' => 'female'][mb_strtolower($r['gender'])] ?? null; if (!$g) $e('Gender is male or female', 'النوع ذكر أو أنثى'); else $row['gender'] = $g; }
    if (($r['contract_type'] ?? '') !== '') { if (!in_array($r['contract_type'], ['full_time', 'part_time', 'temporary'], true)) $e('Contract type is full_time, part_time or temporary', 'نوع التعاقد full_time أو part_time أو temporary'); else $row['contract_type'] = $r['contract_type']; }
    if (($r['probation_months'] ?? '') !== '') { if (!ctype_digit($r['probation_months']) || (int) $r['probation_months'] > 6) $e('Probation is 0 to 6 months', 'فترة الاختبار من 0 لـ 6 شهور'); else $row['probation_months'] = (int) $r['probation_months']; }
    if (($r['schedule'] ?? '') !== '') { if (!isset(setting('schedules')[$r['schedule']])) $e('Unknown work pattern: ' . $r['schedule'] . '. Use one of: ' . implode(', ', array_keys(setting('schedules') ?: [])), 'نظام عمل مش موجود: ' . $r['schedule'] . '. اكتب واحد من: ' . implode('، ', array_keys(setting('schedules') ?: []))); else $row['schedule'] = $r['schedule']; }
    foreach (['field_work', 'track_attendance'] as $k) if (($r[$k] ?? '') !== '') { $b = ['1' => 1, '0' => 0, 'yes' => 1, 'no' => 0, 'true' => 1, 'false' => 0, 'نعم' => 1, 'لا' => 0][mb_strtolower($r[$k])] ?? null; if ($b === null) $e($k . ' is 1 or 0', $k . ' لازم 1 أو 0'); else $row[$k] = $b; }
    foreach (['shift_start', 'shift_end'] as $k) if (($r[$k] ?? '') !== '') { if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $r[$k])) $e('Shift times look like 09:00', 'مواعيد الشيفت زي 09:00'); else $row[$k] = $r[$k]; }
    if (($r['site'] ?? '') !== '') { $hit = null; foreach ($sites as $s) if ((string) $s['id'] === $r['site'] || mb_strtolower((string) $s['name']) === mb_strtolower($r['site'])) $hit = $s; if (!$hit) $e('Unknown site: ' . $r['site'] . ($sites ? '. Use one of: ' . implode(', ', array_column($sites, 'name')) : '. Add the sites first'), 'موقع مش موجود: ' . $r['site'] . ($sites ? '. اكتب واحد من: ' . implode('، ', array_column($sites, 'name')) : '. ضيف المواقع الأول')); else $row['site_id'] = (int) $hit['id']; }
    $pay = array_values(array_filter(IMPORT_PAY, fn($k) => ($r[$k] ?? '') !== '' && (float) cleanDigits($r[$k]) != 0.0));
    if ($pay && !$isCeo) $e('Pay columns (' . implode(', ', $pay) . ') can only be imported by the CEO. Leave them empty and the CEO adds pay later', 'خانات المرتب (' . implode('، ', $pay) . ') بيستوردها الرئيس التنفيذي بس. سيبها فاضية والرئيس التنفيذي يضيف المرتب بعدين');
    foreach (IMPORT_PAY as $k) if (($r[$k] ?? '') !== '') { $v = str_replace(',', '', cleanDigits($r[$k])); if (!is_numeric($v) || (float) $v < 0) $e($k . ' must be a number', $k . ' لازم رقم'); elseif ($isCeo) $row[$k] = (float) $v; }
    if (($r['bank_account'] ?? '') !== '') { if (!can($u, 'pay.view')) $e('Bank accounts are added by HR, finance or the CEO', 'حساب البنك بتضيفه الموارد البشرية أو المالية أو الرئيس التنفيذي'); else $row['bank_account'] = mb_substr(cleanDigits($r['bank_account']), 0, 60); }
    $out[] = ['line' => $i + 2, 'code' => $code, 'name' => $r['name'] ?? '', 'name_ar' => $r['name_ar'] ?? '', 'errors' => $err, 'row' => $row];
  }
  return ['rows' => $out, 'unknown_columns' => $unknown, 'ok' => count(array_filter($out, fn($x) => !$x['errors'])), 'bad' => count(array_filter($out, fn($x) => (bool) $x['errors']))];
}
/** Importing is for loading the people who already work here: the CEO, or HR while the CEO has the loading window open. New people join through hiring. */
function importAllowed(array $u): string {
  $mode = directAddMode($u);
  if ($mode === '') fail('hire_through_opening', 403);
  if ($mode === 'setup') fail('setup_adds_ceo_only', 403);
  return $mode;
}
function a_importPreview(): array {
  $u = requireUser(); need(can($u, 'people.edit')); importAllowed($u);
  $chk = importCheck($u, importRows());
  $_SESSION['import'] = ['at' => time(), 'rows' => $chk['rows'], 'by' => (int) $u['id']];
  return ['preview' => array_map(fn($x) => array_diff_key($x, ['row' => 1]), $chk['rows']), 'unknown_columns' => $chk['unknown_columns'], 'ready' => $chk['ok'], 'bad' => $chk['bad']];
}
/** Imports the rows of the last preview that have no errors, in one go. Each new person gets an activation code, shown once. */
function a_importRun(): array {
  $u = requireUser(); need(can($u, 'people.edit'));
  $mode = importAllowed($u);
  $reason = str('reason', 300);
  if ($mode === 'ceo' && $reason === '' && !loadingWindow()['open']) fail('missing_reason'); // outside the loading window the CEO says why
  $how = ['how' => $mode === 'ceo' && $reason === '' ? 'window' : $mode, 'import' => true] + ($reason !== '' ? ['reason' => $reason] : []);
  $imp = $_SESSION['import'] ?? null;
  if (!$imp || (int) $imp['by'] !== (int) $u['id'] || time() - (int) $imp['at'] > 1800) fail('import_expired');
  $good = array_values(array_filter($imp['rows'], fn($x) => !$x['errors']));
  if (!$good) fail('import_nothing');
  $made = []; $managers = [];
  db()->beginTransaction();
  try {
    foreach ($good as $x) {
      $row = $x['row']; $mgr = $row['_manager'] ?? null; $em = $row['_emergency'] ?? null; unset($row['_manager'], $row['_emergency']);
      if (val('SELECT COUNT(*) FROM employees WHERE UPPER(code) = ?', [$row['code']])) fail('code_taken'); // someone added it since the preview
      $row += ['probation_months' => setting('probation')['months'] ?? 3, 'role' => 'employee'];
      $row['status'] = 'probation';
      $row['probation_end'] = addMonths($row['hire_date'], (int) $row['probation_months']);
      $row['activation_code'] = newActivationCode(); $row['activation_at'] = now(); $row['created_at'] = now();
      $id = insert('employees', $row);
      if ($mgr) $managers[$id] = $mgr;
      importContactsSave($id, $em);
      recordScheduleChange(null, employeeRow($id), (int) $u['id']);
      createChecklist('onboarding', $id, $row['hire_date']);
      audit('employee_created', (string) $row['code'], $how);
      $made[] = ['id' => $id, 'code' => $row['code'], 'name' => $row['name'], 'name_ar' => $row['name_ar'] ?? '', 'activation_code' => $row['activation_code'], 'hire_date' => $row['hire_date'], 'email' => $row['email'] ?? '', 'personal_email' => ($row['personal_email'] ?? '') !== '' ? 1 : 0];
    }
    foreach ($managers as $id => $mc) { $mid = val('SELECT id FROM employees WHERE UPPER(code) = ?', [$mc]); if ($mid) update('employees', (int) $id, ['manager_id' => (int) $mid]); }
    db()->commit();
  } catch (Throwable $ex) { db()->rollBack(); throw $ex; }
  unset($_SESSION['import']);
  audit('employees_imported', count($made) . ' people', ['codes' => array_column($made, 'code'), 'skipped_rows' => count($imp['rows']) - count($good)] + $how);
  if ($u['role'] !== 'ceo') notifyRole('ceo', tx(count($made) . ' people were imported', 'اتضاف ' . count($made) . ' زميل بالاستيراد'), tx('By ' . nameEn($u) . ': ' . implode(', ', array_column($made, 'code')), 'بواسطة ' . nameAr($u) . ': ' . implode('، ', array_column($made, 'code'))), '#/people');
  foreach ($managers as $id => $mc) { $mid = (int) val('SELECT id FROM employees WHERE UPPER(code) = ?', [$mc]); $p = employeeRow((int) $id);
    if ($mid) notify($mid, tx('Someone new is joining your team: ' . nameEn($p), 'زميل جديد في فريقك: ' . nameAr($p)), tx('Starts on ' . $p['hire_date'] . '. Please make them feel at home.', 'يبدأ ' . $p['hire_date'] . '. خليه يحس إنه في بيته'), '#/people/' . $id); }
  return ['imported' => $made, 'skipped' => count($imp['rows']) - count($good)];
}

/* ================= For you to do ================= */
/** One list of everything waiting for this person, each with a due date and a link, most urgent first. */
function todoFor(array $u): array {
  $items = []; $t = today();
  $add = function (string $kind, string $title, ?string $due, string $link, int $weight = 5, string $note = '') use (&$items) { $items[] = compact('kind', 'title', 'due', 'link', 'weight', 'note'); };
  foreach (inboxFor($u) as $r) {
    $since = substr((string) ($r['step_at'] ?? '') ?: (string) $r['created_at'], 0, 10);
    $due = date('Y-m-d', strtotime($since . ' +2 days'));
    $add('approval', tx(typeLabelEn($r['type']) . ' · ' . nameEn($r), typeLabelAr($r['type']) . ' · ' . nameAr($r)), $due, '#/approvals', 2, tx('Waiting since ' . $since, 'مستني من ' . $since));
  }
  foreach (all("SELECT id, number, title, response_due FROM cases WHERE employee_id = ? AND status = 'awaiting_response' AND (response IS NULL OR response = '')", [$u['id']]) as $c)
    $add('case_reply', tx('Write your side on ' . $c['number'], 'اكتب ردك في ' . $c['number']), $c['response_due'], '#/cases/' . $c['id'], 1, caseTitleTx((string) $c['title']));
  foreach (all("SELECT id, number, title, appeal_due FROM cases WHERE employee_id = ? AND status = 'decided' AND appeal_due >= ? AND decision != 'no_action'", [$u['id'], $t]) as $c)
    $add('case_appeal', tx('You can appeal ' . $c['number'] . ' if you disagree', 'تقدر تتظلم في ' . $c['number'] . ' لو مش موافق'), $c['appeal_due'], '#/cases/' . $c['id'], 6, caseTitleTx((string) $c['title']));
  if (function_exists('pendingPolicies')) foreach (pendingPolicies($u) as $p)
    $add('policy', tx('Read and agree: ' . ($p['title'] ?: $p['title_ar']), 'اقرا ووافق: ' . ($p['title_ar'] ?: $p['title'])), null, '#/hub/policy/' . $p['id'], 4);
  foreach (all("SELECT d.id, d.number, d.title, d.status, d.issued_at, t.title AS t_en, t.title_ar AS t_ar FROM documents d LEFT JOIN doc_templates t ON t.tkey = d.tkey WHERE d.employee_id = ? AND d.status IN ('waiting','rejected')", [$u['id']]) as $d)
    $add('sign', tx('Sign and hand in: ' . ($d['t_en'] ?: $d['title']), 'وقع وسلم: ' . ($d['t_ar'] ?: $d['title'])), date('Y-m-d', strtotime(substr((string) $d['issued_at'], 0, 10) . ' +7 days')), '#/documents/' . $d['id'], 3, $d['number']);
  $setupAcct = function_exists('isSetupAccount') && isSetupAccount($u); // the setup account is not a person: no papers, no policies
  $pendingPol = function_exists('pendingPolicies') ? count(pendingPolicies($u)) : 0;
  if (function_exists('papersOf') && !$setupAcct) {
    $missing = [];
    foreach (papersOf($u) as $p) {
      if ($p['scan'] === 'missing') $missing[] = $p;
      elseif ($p['scan'] === 'rejected') $add('paper', tx('Upload again: ' . $p['label'], 'ارفع تاني: ' . $p['label_ar']), null, '#/papers', 3, (string) ($p['reject_reason'] ?? ''));
      elseif (!empty($p['expired']) || !empty($p['expires_soon'])) $add('paper', tx('Renew: ' . $p['label'], 'جدد: ' . $p['label_ar']), $p['fields']['expiry_date'] ?? null, '#/papers', 3);
    }
    // the papers still to upload are one task, not one line each
    if (count($missing) === 1) $add('paper', tx('Upload: ' . $missing[0]['label'], 'ارفع: ' . $missing[0]['label_ar']), null, '#/papers', 6);
    elseif ($missing) $add('paper', tx('Upload your papers: ' . count($missing) . ' still missing', 'ارفع ورقك: ناقص ' . count($missing)),
      null, '#/papers', 6, tx(implode(', ', array_column($missing, 'label')), implode('، ', array_column($missing, 'label_ar'))));
  }
  // onboarding and offboarding tasks owned by this person's role (HR, admin, finance), their own, or their manager's
  $roleTasks = all("SELECT c.*, e.code, e.name, e.name_ar, e.manager_id FROM checklists c JOIN employees e ON e.id = c.employee_id WHERE c.done_at IS NULL AND e.status != 'left' ORDER BY c.due");
  foreach ($roleTasks as $c) {
    $mine = ($c['owner_role'] === $u['role'] && in_array($u['role'], ['hr', 'admin', 'finance'], true)) || ($c['owner_role'] === 'employee' && (int) $c['employee_id'] === (int) $u['id'])
      || ($c['owner_role'] === 'manager' && (int) $c['manager_id'] === (int) $u['id']);
    if (!$mine) continue;
    // "read and agree to all policies" is the policy lines above: with none waiting it is not a task (none published yet, or all read)
    if ($c['owner_role'] === 'employee' && str_starts_with((string) $c['item'], 'Read and agree to all policies') && !$pendingPol) {
      if ((int) val("SELECT COUNT(*) FROM policies WHERE status = 'published'")) q('UPDATE checklists SET done_at = ? WHERE id = ?', [now(), $c['id']]);
      continue;
    }
    [$en, $ar] = array_pad(explode('||', (string) $c['item']), 2, (string) $c['item']);
    $who = (int) $c['employee_id'] === (int) $u['id'] ? '' : ' · ' . $c['code'];
    $add('task', tx($en . $who, $ar . $who), $c['due'] ?: null, (int) $c['employee_id'] === (int) $u['id'] ? '#/me' : '#/people/' . $c['employee_id'], 5, tx(ucfirst((string) $c['kind']), $c['kind'] === 'onboarding' ? 'استقبال' : 'إنهاء خدمة'));
  }
  foreach (all("SELECT r.id, r.status, c.name, c.due, e.code, e.name AS ename, e.name_ar AS ename_ar, r.employee_id, r.manager_id FROM reviews r JOIN review_cycles c ON c.id = r.cycle_id JOIN employees e ON e.id = r.employee_id WHERE c.status = 'open' AND ((r.employee_id = ? AND r.status IN ('self','done')) OR (r.manager_id = ? AND r.status = 'manager'))", [$u['id'], $u['id']]) as $r) {
    if ((int) $r['employee_id'] === (int) $u['id']) $add('review', $r['status'] === 'self' ? tx('Write your self review: ' . $r['name'], 'اكتب تقييمك لنفسك: ' . $r['name']) : tx('Read and acknowledge your review: ' . $r['name'], 'اقرا تقييمك وأكد: ' . $r['name']), $r['status'] === 'self' ? $r['due'] : null, '#/reviews/' . $r['id'], 4);
    else $add('review', tx('Write the review for ' . $r['ename'], 'اكتب تقييم ' . ($r['ename_ar'] ?: $r['ename'])), $r['due'], '#/reviews/' . $r['id'], 3);
  }
  foreach (all('SELECT c.id, c.out_on, a.name, a.type, a.tag FROM asset_custody c JOIN assets a ON a.id = c.asset_id WHERE c.employee_id = ? AND c.ack_at IS NULL AND c.back_on IS NULL', [$u['id']]) as $c)
    $add('custody', tx('Confirm you received: ' . ($c['name'] ?: $c['type']), 'أكد إنك استلمت: ' . ($c['name'] ?: $c['type'])), date('Y-m-d', strtotime($c['out_on'] . ' +3 days')), '#/assets', 4, (string) $c['tag']);
  if (function_exists('contactsTodo')) contactsTodo($u, $add);  // HR: people with no mobile or no emergency contact
  if (function_exists('custodyTodo')) custodyTodo($u, $add);    // HR and admin: signed custody papers to collect; the CEO: damage costs to decide
  foreach (all("SELECT id, step, issued_at FROM warnings WHERE employee_id = ? AND acked_at IS NULL AND status = 'active'", [$u['id']]) as $w)
    $add('warning', tx('Read and confirm you received: ' . warningLabelEn($w['step']), 'اقرا وأكد الاستلام: ' . warningLabelAr($w['step'])), date('Y-m-d', strtotime(substr((string) $w['issued_at'], 0, 10) . ' +3 days')), '#/mymonth', 3);
  if (function_exists('recruitTodo')) foreach (recruitTodo($u) as [$k, $ti, $du, $li, $w, $no]) $add($k, $ti, $du, $li, $w, $no); // interviews today, scores owed, careers page approvals
  if (function_exists('pushReady') && pushReady() && !(int) val('SELECT COUNT(*) FROM push_subscriptions WHERE employee_id = ?', [$u['id']]))
    $add('alerts', tx('Turn on phone alerts so nothing waits for you', 'شغل تنبيهات التليفون علشان محدش يستناك'), null, '#/me', 8);
  if (can($u, 'attendance.all') || isManager($u)) {
    $n = count(a_attFlagsQuiet($u));
    if ($n) $add('flags', tx($n . ' check ins to look at this week', $n . ' تسجيل حضور محتاج تبص عليه الأسبوع ده'), null, can($u, 'attendance.all') ? '#/company-attendance/flags' : '#/team/flags', 6);
  }
  usort($items, function ($a, $b) use ($t) {
    $ua = $a['due'] && $a['due'] < $t ? 0 : 1; $ub = $b['due'] && $b['due'] < $t ? 0 : 1; // overdue first
    if ($ua !== $ub) return $ua <=> $ub;
    if ($a['due'] && $b['due'] && $a['due'] !== $b['due']) return strcmp($a['due'], $b['due']);
    if ((bool) $a['due'] !== (bool) $b['due']) return $a['due'] ? -1 : 1;
    return $a['weight'] <=> $b['weight'];
  });
  foreach ($items as &$i) { $i['overdue'] = $i['due'] && $i['due'] < $t; $i['today'] = $i['due'] === $t; unset($i['weight']); }
  return $items;
}
function a_attFlagsQuiet(array $u): array { try { return attFlagsFor($u, date('Y-m-d', strtotime('-6 days')), today()); } catch (Throwable $e) { return []; } }
function a_todo(): array { $u = requireUser(); return ['items' => todoFor($u)]; }

/* ================= the CEO's company pulse ================= */
function a_pulse(): array {
  $u = requireUser(); need(hasRole($u, 'ceo') || can($u, 'people.view'));
  $t = today(); $m = date('Y-m');
  $staff = all("SELECT * FROM employees WHERE status != 'left' AND role != 'legal' AND (left_at IS NULL OR left_at = '' OR left_at >= ?)", [$t]);
  $present = 0; $late = 0; $leave = 0; $expected = 0; $absent = 0;
  foreach ($staff as $e) {
    if (!(int) ($e['track_attendance'] ?? 1) || ($e['hire_date'] && $e['hire_date'] > $t)) continue;
    if (onLeave((int) $e['id'], $t)) { $leave++; continue; }
    if (!isWorkDay($t, $e)) continue;
    if (!attCounts($t)) continue; // before the go live day nobody is expected
    $expected++;
    $r = one('SELECT check_in, late_minutes, source FROM attendance WHERE employee_id = ? AND day = ?', [$e['id'], $t]);
    if ($r && ($r['check_in'] || $r['source'] === 'wfh')) { $present++; if ((int) $r['late_minutes'] > 0) $late++; }
  }
  $pending = all("SELECT created_at, step_at FROM requests WHERE status = 'pending'");
  $oldest = null; foreach ($pending as $p) { $s = (string) ($p['step_at'] ?: $p['created_at']); if ($oldest === null || $s < $oldest) $oldest = $s; }
  $papersMissing = 0;
  if (function_exists('papersOf')) foreach ($staff as $e) foreach (papersOf($e) as $p) if (in_array($p['scan'], ['missing', 'rejected'], true)) { $papersMissing++; break; }
  $soon = date('Y-m-d', strtotime('+60 days'));
  $run = one('SELECT month, status, totals FROM payroll_runs ORDER BY month DESC LIMIT 1');
  $sales = can($u, 'crm.all') || hasRole($u, 'ceo');
  $leads = one("SELECT COUNT(*) AS n, SUM(CASE WHEN monthly_volume > 0 AND revenue_per_shipment > 0 THEN monthly_volume * revenue_per_shipment ELSE 0 END) AS rev FROM leads WHERE stage NOT IN ('won','lost')");
  $pushPeople = function_exists('pushReady') ? (int) val("SELECT COUNT(DISTINCT s.employee_id) FROM push_subscriptions s JOIN employees e ON e.id = s.employee_id WHERE e.status != 'left'") : 0;
  // a new company: before its first payroll the tile names the first month to pay, not a past month nobody worked
  $firstPay = null;
  if (!$run) { $fm = substr((string) val("SELECT MIN(hire_date) FROM employees WHERE status != 'left' AND role != 'ceo'") ?: today(), 0, 7); if ($fm > prevMonth($m)) $firstPay = $fm; }
  $hasCol = fn(string $t, string $c) => in_array($c, isMysql() ? array_column(all("SHOW COLUMNS FROM $t"), 'Field') : array_column(all("PRAGMA table_info($t)"), 'name'), true);
  return ['pulse' => [
    'headcount' => count($staff), 'probation' => count(array_filter($staff, fn($e) => $e['status'] === 'probation')),
    'joiners_month' => count(array_filter($staff, fn($e) => substr((string) $e['hire_date'], 0, 7) === $m)),
    'expected_today' => $expected, 'present_today' => $present, 'late_today' => $late, 'on_leave_today' => $leave, 'not_in_yet' => max(0, $expected - $present),
    'approvals_waiting' => count($pending), 'oldest_waiting_days' => $oldest ? max(0, daysBetween(substr($oldest, 0, 10), $t)) : 0,
    'open_cases' => (int) val("SELECT COUNT(*) FROM cases WHERE status != 'closed'"),
    'papers_missing_people' => $papersMissing,
    'contracts_expiring' => $hasCol('employees', 'contract_end') ? (int) val("SELECT COUNT(*) FROM employees WHERE status != 'left' AND contract_end IS NOT NULL AND contract_end != '' AND contract_end <= ?", [$soon]) : 0,
    'payroll' => $run ? ['month' => $run['month'], 'status' => $run['status'], 'net' => hasRole($u, 'ceo') || can($u, 'pay.view') ? (float) ((json_decode((string) $run['totals'], true) ?: [])['net'] ?? 0) : null] : null,
    'payroll_due' => $firstPay ?: prevMonth($m), 'payroll_due_ready' => $firstPay ? true : (bool) val('SELECT COUNT(*) FROM payroll_runs WHERE month = ?', [prevMonth($m)]), 'payroll_first' => (bool) $firstPay,
    'pipeline_leads' => $sales ? (int) ($leads['n'] ?? 0) : null, 'pipeline_revenue' => $sales ? round((float) ($leads['rev'] ?? 0), 2) : null, // sales numbers: the CEO and the sales manager only
    'alerts_on' => $pushPeople, 'alerts_ready' => function_exists('pushReady') && pushReady(),
    'flags_week' => count(a_attFlagsQuiet($u)), 'go_live' => goLive(), 'att_counts' => attCounts($t),
  ], 'can_pay' => can($u, 'pay.view'), 'can_sales' => $sales];
}

/* ================= payroll check for the CEO ================= */
/** This run against the month before: per person and in total, with what changed and why it matters. */
function a_payrollCompare(): array {
  $u = requireUser(); need(can($u, 'pay.view'));
  $r = runRow((int) arg('id')); $prevM = prevMonth($r['month']);
  $prev = one('SELECT * FROM payroll_runs WHERE month = ?', [$prevM]);
  $lines = fn(int $runId) => array_column(array_map(function ($l) { $l['data'] = json_decode((string) $l['data'], true) ?: []; $l['adjustments'] = json_decode((string) $l['adjustments'], true) ?: []; return $l; },
    all('SELECT l.*, e.code, e.name, e.name_ar, e.hire_date, e.left_at, e.status AS emp_status FROM payroll_lines l JOIN employees e ON e.id = l.employee_id WHERE l.run_id = ?', [$runId])), null, 'employee_id');
  $now = $lines((int) $r['id']); $before = $prev ? $lines((int) $prev['id']) : [];
  $threshold = (float) (setting('payroll_check')['deduction_threshold'] ?? 1000); $bigPct = (float) (setting('payroll_check')['big_change_pct'] ?? 15);
  $amt = fn(array $d, string $side, string $k) => round(array_sum(array_map(fn($x) => (float) $x['amount'], array_filter($d[$side] ?? [], fn($x) => ($x['k'] ?? '') === $k))), 2);
  $people = []; $what = [];
  foreach (array_unique(array_merge(array_keys($now), array_keys($before))) as $id) {
    $a = $now[$id] ?? null; $b = $before[$id] ?? null; $x = $a ?: $b; $flags = [];
    $netA = $a ? (float) $a['data']['net'] : null; $netB = $b ? (float) $b['data']['net'] : null;
    if ($a && !$b) $flags[] = substr((string) $x['hire_date'], 0, 7) === $r['month'] || substr((string) $x['hire_date'], 0, 7) === $prevM ? 'joiner' : 'new_on_payroll';
    if ($b && !$a) $flags[] = 'leaver';
    if ($a && !empty($x['left_at']) && substr((string) $x['left_at'], 0, 7) === $r['month']) $flags[] = 'leaving';
    if ($a && $b) {
      if ($amt($a['data'], 'earnings', 'basic') != $amt($b['data'], 'earnings', 'basic')) $flags[] = 'basic_changed';
      if ($amt($a['data'], 'earnings', 'allowances') != $amt($b['data'], 'earnings', 'allowances')) $flags[] = 'allowances_changed';
      if ($netB > 0 && abs($netA - $netB) / $netB * 100 > $bigPct) $flags[] = 'big_change';
    }
    // charges against the person (absence, lateness, penalties, advances, shortages), not insurance, tax or a partial first month
    $charges = $a ? round(array_sum(array_map(fn($x) => (float) $x['amount'], array_filter($a['data']['deductions'] ?? [], fn($x) => !in_array($x['k'] ?? '', ['insurance', 'income_tax', 'partial_month'], true)))), 2) : 0.0;
    if ($a && $charges > $threshold) $flags[] = 'high_deductions';
    if ($a && $netA <= 0) $flags[] = 'zero_pay';
    if ($a && $a['adjustments']) $flags[] = 'manual_adjustment';
    $people[] = ['employee_id' => (int) $id, 'code' => $x['code'], 'name' => $x['name'], 'name_ar' => $x['name_ar'], 'net' => $netA, 'net_before' => $netB,
      'gross' => $a ? (float) $a['data']['gross'] : null, 'gross_before' => $b ? (float) $b['data']['gross'] : null,
      'deductions' => $a ? (float) $a['data']['total_deductions'] : null, 'charges' => $charges, 'change' => $netA !== null && $netB !== null ? round($netA - $netB, 2) : null,
      'change_pct' => $netA !== null && $netB ? round(($netA - $netB) / $netB * 100, 1) : null, 'flags' => $flags,
      'adjustments' => $a ? $a['adjustments'] : []];
  }
  usort($people, fn($p, $q) => [count($q['flags']) > 0, abs((float) $q['change'])] <=> [count($p['flags']) > 0, abs((float) $p['change'])]);
  $tot = fn(array $ls, string $k) => round(array_sum(array_map(fn($l) => (float) ($l['data'][$k] ?? 0), $ls)), 2);
  $count = fn(string $f) => count(array_filter($people, fn($p) => in_array($f, $p['flags'], true)));
  foreach (['joiner' => ['joined', 'زميل جديد'], 'new_on_payroll' => ['new on the payroll', 'جديد على المرتبات'], 'leaver' => ['left since last month', 'مشي من الشهر اللي فات'],
    'leaving' => ['leaving this month', 'آخر شهر ليهم'], 'basic_changed' => ['basic pay changed', 'المرتب الأساسي اتغير'], 'allowances_changed' => ['allowances changed', 'البدلات اتغيرت'],
    'big_change' => ['net pay changed more than ' . $bigPct . '%', 'الصافي اتغير أكتر من ' . $bigPct . '%'], 'high_deductions' => ['deductions (absence, penalties, advances) over ' . $threshold . ' EGP', 'خصومات (غياب وجزاءات وسلف) أكتر من ' . $threshold . ' جنيه'],
    'zero_pay' => ['zero net pay', 'صافي صفر'], 'manual_adjustment' => ['manual adjustments', 'تعديلات يدوية']] as $f => [$en, $ar])
    if ($n = $count($f)) $what[] = ['flag' => $f, 'count' => $n, 'text' => tx($n . ' ' . ($n === 1 ? 'person' : 'people') . ': ' . $en, $n . ' زميل: ' . $ar)];
  $req = $r['request_id'] ? one('SELECT id, status FROM requests WHERE id = ?', [$r['request_id']]) : null;
  salaryViewed('payroll_compare', (string) $r['month']);
  return ['run' => ['id' => (int) $r['id'], 'month' => $r['month'], 'status' => $r['status'], 'request_id' => $req && $req['status'] === 'pending' ? (int) $req['id'] : null],
    'previous' => $prev ? ['id' => (int) $prev['id'], 'month' => $prevM, 'status' => $prev['status']] : null,
    'totals' => ['net' => $tot($now, 'net'), 'net_before' => $tot($before, 'net'), 'gross' => $tot($now, 'gross'), 'gross_before' => $tot($before, 'gross'),
      'deductions' => $tot($now, 'total_deductions'), 'deductions_before' => $tot($before, 'total_deductions'), 'people' => count($now), 'people_before' => count($before)],
    'what_changed' => $what, 'people' => $people, 'threshold' => $threshold, 'big_pct' => $bigPct, 'can_approve' => hasRole($u, 'ceo') && $req && $req['status'] === 'pending'];
}

/* ================= automated email ================= */
/** Types of notice the CEO can send by email to everyone who has one. Essential ones cannot be turned off by the person. */
function mailKinds(): array {
  return [
    'payslip' => ['Payslip ready', 'القسيمة جاهزة', false],
    'sign' => ['A contract or document to sign', 'عقد أو مستند محتاج توقيع', false],
    'case' => ['A case or warning about you', 'قضية أو إنذار يخصك', true],
    'approval_wait' => ['Approvals waiting over 2 days', 'موافقات مستنية أكتر من يومين', false],
    'security' => ['Password and security notices', 'الرقم السري والأمان', true],
    'request' => ['Your request was decided', 'رد على طلبك', false],
    'digest' => ['Monthly summary', 'ملخص الشهر', false],
  ];
}
function mailRules(): array {
  $r = setting('mail_rules') ?: [];
  return ['always' => array_values(array_intersect((array) ($r['always'] ?? ['payslip', 'sign', 'case', 'approval_wait', 'security']), array_keys(mailKinds()))),
    'digest' => (bool) ($r['digest'] ?? false), 'digest_day' => max(1, min(28, (int) ($r['digest_day'] ?? 1)))];
}
function mailAlways(string $kind, array $e): bool {
  if ($kind === '' || !in_array($kind, mailRules()['always'], true)) return false;
  $essential = mailKinds()[$kind][2] ?? false;
  return $essential || !in_array($kind, json_decode((string) ($e['mail_off'] ?? ''), true) ?: [], true);
}
function mailToken(int $empId): string {
  $t = (string) val('SELECT mail_token FROM employees WHERE id = ?', [$empId]);
  if ($t === '') { $t = bin2hex(random_bytes(16)); update('employees', $empId, ['mail_token' => $t]); }
  return $t;
}
function mailUnsubLine(int $empId, string $kind, string $lang): string {
  $k = mailKinds()[$kind] ?? null; if (!$k || $k[2]) return '';
  $url = rtrim((string) cfg('app_url', ''), '/');
  $link = ($url ?: '') . '/api/?a=mailUnsub&t=' . mailToken($empId) . '&k=' . $kind;
  return "\n\n" . ($lang === 'ar' ? 'مش عايز إيميلات "' . $k[1] . '"؟ اضغط هنا علشان توقفها: ' : 'Do not want "' . $k[0] . '" emails? Stop them here: ') . $link;
}
/** The stop link in an email: no sign in needed, one type at a time, essential types are never stopped. */
function a_mailUnsub(): ?array {
  $t = preg_replace('/[^a-f0-9]/', '', (string) ($_GET['t'] ?? '')); $k = (string) ($_GET['k'] ?? '');
  $e = strlen($t) === 32 ? one("SELECT id, name, lang, mail_off FROM employees WHERE mail_token = ? AND status != 'left'", [$t]) : null;
  $kind = mailKinds()[$k] ?? null;
  $ok = $e && $kind && !$kind[2];
  if ($ok) {
    $off = json_decode((string) ($e['mail_off'] ?? ''), true) ?: [];
    if (!in_array($k, $off, true)) { $off[] = $k; update('employees', (int) $e['id'], ['mail_off' => json_encode(array_values($off))]); audit('mail_unsubscribed', '#' . $e['id'], ['kind' => $k]); }
  }
  header('Content-Type: text/html; charset=utf-8');
  header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'");
  $ar = ($e['lang'] ?? 'en') === 'ar';
  $msg = $ok ? ($ar ? 'تمام، مش هنبعتلك إيميلات "' . $kind[1] . '" تاني. تقدر ترجعها من ملفي في أي وقت.' : 'Done. We will not send you "' . $kind[0] . '" emails any more. You can turn them back on from My file at any time.')
    : ($ar ? 'الرابط ده مش شغال أو النوع ده ضروري ومش بيتوقف.' : 'This link does not work, or this type of email is essential and cannot be stopped.');
  echo '<!DOCTYPE html><html lang="' . ($ar ? 'ar' : 'en') . '" dir="' . ($ar ? 'rtl' : 'ltr') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>People of Shiply</title></head>'
    . '<body style="font-family:system-ui,sans-serif;max-width:520px;margin:60px auto;padding:0 20px;color:#0b1b4d"><h2 style="color:#023FFC">People of Shiply</h2><p>' . htmlspecialchars($msg) . '</p></body></html>';
  return null;
}
/** The CEO's email rules, and each person's own choices. */
function a_mailRules(): array {
  $u = requireUser();
  $off = json_decode((string) ($u['mail_off'] ?? ''), true) ?: [];
  return ['kinds' => array_map(fn($k, $v) => ['key' => $k, 'en' => $v[0], 'ar' => $v[1], 'essential' => $v[2]], array_keys(mailKinds()), mailKinds()),
    'rules' => mailRules(), 'my_off' => $off, 'email' => $u['email'], 'email_available' => emailAvailable(), 'can_edit' => hasRole($u, 'ceo'),
    'with_email' => hasRole($u, 'ceo') ? (int) val("SELECT COUNT(*) FROM employees WHERE status != 'left' AND email IS NOT NULL AND email != ''") : null,
    'staff' => hasRole($u, 'ceo') ? (int) val("SELECT COUNT(*) FROM employees WHERE status != 'left'") : null];
}
function a_mailRulesSave(): array {
  $u = requireUser();
  if (arg('mine') !== null) { // a person's own choice: turn a type that is not essential off or back on
    $off = array_values(array_filter((array) arg('mine', []), fn($k) => isset(mailKinds()[$k]) && !mailKinds()[$k][2]));
    update('employees', (int) $u['id'], ['mail_off' => json_encode($off)]);
    audit('mail_prefs', $u['code'], ['off' => $off]);
    return ['my_off' => $off];
  }
  need(hasRole($u, 'ceo'), 'ceo_only');
  $always = array_values(array_intersect((array) arg('always', []), array_keys(mailKinds())));
  $rules = ['always' => $always, 'digest' => (bool) arg('digest', false), 'digest_day' => max(1, min(28, (int) arg('digest_day', 1)))];
  setSetting('mail_rules', $rules);
  audit('mail_rules', 'settings', $rules);
  return ['rules' => mailRules()];
}
/** Once a month (on the CEO's day): a short summary to each person with an email who did not stop it. Runs from the background jobs. */
function mailDigest(bool $force = false): int {
  $r = mailRules(); if (!$force && (!$r['digest'] || (int) date('j') < $r['digest_day'])) return 0;
  $m = date('Y-m'); if (!$force && setting('mail_digest_sent') === $m) return 0;
  if (!emailAvailable()) return 0;
  setSetting('mail_digest_sent', $m);
  $n = 0; $since = date('Y-m-d', strtotime('-1 month'));
  foreach (all("SELECT * FROM employees WHERE status != 'left' AND email IS NOT NULL AND email != ''") as $e) {
    if (!filter_var((string) $e['email'], FILTER_VALIDATE_EMAIL) || in_array('digest', json_decode((string) ($e['mail_off'] ?? ''), true) ?: [], true)) continue;
    $ar = ($e['lang'] ?? 'en') === 'ar';
    $todo = todoFor($e); $unread = (int) val('SELECT COUNT(*) FROM notifications WHERE employee_id = ? AND read_at IS NULL AND created_at >= ?', [$e['id'], $since]);
    $bal = function_exists('leaveBalance') ? leaveBalance($e) : null;
    $lines = [];
    $lines[] = $ar ? 'أهلا ' . nameAr($e) . '، ده ملخص شهرك في People of Shiply.' : 'Hello ' . nameEn($e) . ', here is your month in People of Shiply.';
    $lines[] = '';
    $lines[] = $ar ? 'حاجات مستنياك: ' . count($todo) : 'Things waiting for you: ' . count($todo);
    foreach (array_slice($todo, 0, 8) as $t) $lines[] = '• ' . inLang($t['title'], $ar ? 'ar' : 'en') . ($t['due'] ? ($ar ? ' (لحد ' : ' (by ') . $t['due'] . ')' : '');
    $lines[] = '';
    $lines[] = $ar ? 'إشعارات مقرتهاش: ' . $unread : 'Notifications you have not read: ' . $unread;
    if ($bal) $lines[] = $ar ? 'أيام إجازة متاحة: ' . $bal['remaining'] : 'Leave days available: ' . $bal['remaining'];
    [$subject, $text] = mailCompose((int) $e['id'], tx('Your month in People of Shiply', 'ملخص شهرك في People of Shiply'), implode("\n", $lines), '#/home', 'digest');
    try { if (sendMail((string) $e['email'], $subject, $text)) $n++; } catch (Throwable $ex) { error_log('[pos digest] ' . $ex->getMessage()); }
  }
  audit('mail_digest', $m, ['sent' => $n]);
  return $n;
}
