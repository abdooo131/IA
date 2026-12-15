<?php
// Attendance: phone check in and out with location (geofence per site) and selfie, lateness, reminders
declare(strict_types=1);

function shiftFor(array $e, string $day): array {
  $r = setting('attendance')['ramadan'] ?? [];
  if (!empty($r['from']) && !empty($r['to']) && $day >= $r['from'] && $day <= $r['to']) return [$r['start'], $r['end']];
  return [$e['shift_start'] ?: '09:00', $e['shift_end'] ?: '17:00'];
}
function lateMinutes(array $e, string $day, string $checkIn): int {
  if (!empty(scheduleOf($e)['flex'])) return 0; // flexible hours: no start time, a weekly number of hours instead
  [$start] = shiftFor($e, $day);
  $diff = (int) floor((strtotime($checkIn) - strtotime("$day $start:00")) / 60);
  $grace = (int) (setting('attendance')['grace_minutes'] ?? 15);
  return $diff > $grace ? $diff : 0;
}
function onLeave(int $empId, string $day): ?string {
  foreach (all("SELECT data FROM requests WHERE employee_id = ? AND type = 'leave' AND status = 'approved'", [$empId]) as $q) {
    $d = json_decode($q['data'], true);
    if (($d['from'] ?? '') <= $day && ($d['to'] ?? '') >= $day) return $d['leave_type'];
  }
  return null;
}
function todayAttendance(array $u): array {
  $rec = one('SELECT id, day, check_in, check_out, in_distance, late_minutes, flags, source, in_site_id FROM attendance WHERE employee_id = ? AND day = ?', [$u['id'], today()]);
  if ($rec && $rec['in_site_id']) $rec['site'] = val('SELECT name FROM sites WHERE id = ?', [$rec['in_site_id']]);
  [$s, $e] = shiftFor($u, today());
  return ['record' => $rec, 'shift' => [$s, $e], 'workday' => isWorkDay(today(), $u), 'schedule' => scheduleOf($u), 'leave' => onLeave((int) $u['id'], today()),
    'field_work' => (bool) $u['field_work'], 'selfie_required' => (bool) (setting('attendance')['selfie_required'] ?? true),
    'sites' => all('SELECT id, name, lat, lng, radius FROM sites WHERE active = 1')];
}
function a_attToday(): array { return todayAttendance(requireUser()); }

function saveSelfie(string $dataUrl, string $code): ?string {
  if (!preg_match('#^data:image/(jpeg|png|webp);base64,(.+)$#', $dataUrl, $m)) return null;
  $bin = base64_decode($m[2], true);
  if ($bin === false || strlen($bin) > 2 * 1024 * 1024) fail('bad_selfie');
  if (!@getimagesizefromstring($bin)) fail('bad_selfie');
  $dir = POS_ROOT . '/data/uploads/selfies/' . date('Y-m'); if (!is_dir($dir)) mkdir($dir, 0770, true);
  $file = $dir . '/' . preg_replace('/[^A-Za-z0-9-]/', '', $code) . '-' . date('dHis') . '-' . bin2hex(random_bytes(4)) . '.' . ($m[1] === 'jpeg' ? 'jpg' : $m[1]);
  file_put_contents($file, $bin);
  return substr($file, strlen(POS_ROOT) + 1);
}

function a_punch(): array {
  $u = requireUser();
  $lat = arg('lat'); $lng = arg('lng'); $acc = (int) arg('accuracy', 0);
  if (!is_numeric($lat) || !is_numeric($lng)) fail('location_required');
  $lat = (float) $lat; $lng = (float) $lng;
  $best = null; $bestD = INF;
  foreach (all('SELECT * FROM sites WHERE active = 1') as $s) { $d = haversine($lat, $lng, (float) $s['lat'], (float) $s['lng']); if ($d < $bestD) { $bestD = $d; $best = $s; } }
  $flags = [];
  $inside = $best && $bestD <= (int) $best['radius'];
  if (!$inside) {
    if (!$u['field_work']) fail('outside_site:' . ($best ? round($bestD) . ':' . $best['name'] : '0:'), 422);
    $flags[] = 'field';
  }
  if ($acc > 150) $flags[] = 'low_accuracy';
  $rec = one('SELECT * FROM attendance WHERE employee_id = ? AND day = ?', [$u['id'], today()]);
  $now = now();
  if (!$rec || !$rec['check_in']) {
    $selfie = null;
    if (setting('attendance')['selfie_required'] ?? true) { $selfie = saveSelfie((string) arg('selfie', ''), $u['code']); if (!$selfie) fail('selfie_required'); }
    $late = lateMinutes($u, today(), $now);
    $row = ['check_in' => $now, 'in_lat' => $lat, 'in_lng' => $lng, 'in_site_id' => $inside ? $best['id'] : null, 'in_distance' => (int) round($bestD), 'in_accuracy' => $acc,
      'selfie' => $selfie, 'late_minutes' => $late, 'flags' => implode(',', $flags), 'source' => 'app'];
    if ($rec) update('attendance', (int) $rec['id'], $row); else insert('attendance', $row + ['employee_id' => $u['id'], 'day' => today()]);
    audit('check_in', $u['code'], ['site' => $inside ? $best['name'] : 'outside', 'distance' => (int) round($bestD), 'late' => $late]);
    return ['action' => 'in', 'at' => $now, 'late_minutes' => $late, 'site' => $inside ? $best['name'] : null, 'distance' => (int) round($bestD)];
  }
  if ($rec['check_out']) fail('already_checked_out', 409);
  update('attendance', (int) $rec['id'], ['check_out' => $now, 'out_lat' => $lat, 'out_lng' => $lng, 'out_distance' => (int) round($bestD),
    'flags' => trim($rec['flags'] . ($flags ? ',' . implode(',', $flags) : ''), ',')]);
  audit('check_out', $u['code']);
  return ['action' => 'out', 'at' => $now];
}

function attSummary(int $empId, string $month): array {
  $e = employeeRow($empId);
  $recs = [];
  foreach (all('SELECT * FROM attendance WHERE employee_id = ? AND day LIKE ? ORDER BY day', [$empId, "$month-%"]) as $r) $recs[$r['day']] = $r;
  $days = []; $sum = ['present' => 0, 'late' => 0, 'late_minutes' => 0, 'absent' => 0, 'leave' => 0, 'missing_out' => 0, 'workdays' => 0, 'hours' => 0.0, 'due_days' => 0];
  $last = min(date('Y-m-t', strtotime("$month-01")), today());
  // days before the company started checking in with the system are not counted (no absence, no lateness)
  static $goLiveCache = null; $goLive = $goLiveCache ??= (string) (val('SELECT MIN(day) FROM attendance') ?? '9999-12-31');
  for ($d = "$month-01"; $d <= $last; $d = date('Y-m-d', strtotime("$d +1 day"))) {
    if ($e['hire_date'] && $d < $e['hire_date']) continue;
    if ($d < $goLive) { $days[] = ['day' => $d, 'state' => 'not_yet', 'leave_type' => null, 'check_in' => null, 'check_out' => null, 'late_minutes' => 0, 'flags' => '', 'distance' => null, 'id' => null, 'has_selfie' => false, 'source' => null]; continue; }
    $wd = isWorkDay($d, $e); $lv = onLeave($empId, $d); $r = $recs[$d] ?? null;
    if ($r && $r['check_in'] && $r['check_out']) $sum['hours'] += max(0, (strtotime($r['check_out']) - strtotime($r['check_in'])) / 3600);
    if ($wd && !$lv && $d <= today()) $sum['due_days']++;
    $state = !$wd ? 'off' : ($lv ? 'leave' : ($r && ($r['check_in'] || $r['source'] === 'wfh') ? ($r['late_minutes'] > 0 ? 'late' : 'present') : ($d === today() ? 'pending' : 'absent')));
    // people who are not expected to check in are never marked absent (no deduction, no case)
    if ($state === 'absent' && isset($e['track_attendance']) && !(int) $e['track_attendance']) $state = 'untracked';
    if ($wd) $sum['workdays']++;
    if ($state === 'present' || $state === 'late') $sum['present']++;
    if ($state === 'late') { $sum['late']++; $sum['late_minutes'] += (int) $r['late_minutes']; }
    if ($state === 'absent') $sum['absent']++;
    if ($state === 'leave') $sum['leave']++;
    if ($r && $r['check_in'] && !$r['check_out'] && $d < today()) $sum['missing_out']++;
    $days[] = ['day' => $d, 'state' => $state, 'leave_type' => $lv, 'check_in' => $r['check_in'] ?? null, 'check_out' => $r['check_out'] ?? null,
      'late_minutes' => (int) ($r['late_minutes'] ?? 0), 'flags' => $r['flags'] ?? '', 'distance' => $r['in_distance'] ?? null, 'id' => $r['id'] ?? null, 'has_selfie' => !empty($r['selfie']), 'source' => $r['source'] ?? null];
  }
  $sum['late_allowed'] = (int) (setting('attendance')['late_allowed_per_month'] ?? 3);
  $sum['rate'] = $sum['workdays'] ? round(100 * ($sum['present'] + $sum['leave']) / $sum['workdays']) : 100;
  // flexible hours: hours owed = working days so far (not on leave) × weekly hours ÷ 5
  $sch = scheduleOf($e); $sum['flex'] = !empty($sch['flex']);
  $sum['hours'] = round($sum['hours'], 1);
  $sum['hours_required'] = $sum['flex'] ? round($sum['due_days'] * (float) ($sch['weekly_hours'] ?? 40) / 5, 1) : null;
  return ['days' => $days, 'summary' => $sum];
}
function a_attMonth(): array {
  $u = requireUser();
  $e = arg('id') ? employeeRow((int) arg('id')) : $u; need(canSeeEmployee($u, $e));
  $m = preg_match('/^\d{4}-\d{2}$/', (string) arg('month', '')) ? arg('month') : date('Y-m');
  return attSummary((int) $e['id'], $m) + ['employee' => ['id' => $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar']]];
}
function a_attDay(): array {
  $u = requireUser();
  $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) arg('day', '')) ? arg('day') : today();
  $people = can($u, 'attendance.all') ? all("SELECT * FROM employees WHERE status != 'left' ORDER BY code") : all("SELECT * FROM employees WHERE manager_id = ? AND status != 'left' ORDER BY code", [$u['id']]);
  need($people || can($u, 'attendance.all'));
  $out = [];
  foreach ($people as $e) {
    $r = one('SELECT a.*, s.name AS site FROM attendance a LEFT JOIN sites s ON s.id = a.in_site_id WHERE a.employee_id = ? AND a.day = ?', [$e['id'], $day]);
    $lv = onLeave((int) $e['id'], $day);
    $state = !isWorkDay($day, $e) ? 'off' : ($lv ? 'leave' : ($r && $r['check_in'] ? ($r['late_minutes'] > 0 ? 'late' : 'present') : ($r && $r['source'] === 'wfh' ? 'present' : ($day === today() ? 'not_yet' : 'absent'))));
    $out[] = ['id' => $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'state' => $state, 'leave_type' => $lv, 'check_in' => $r['check_in'] ?? null,
      'check_out' => $r['check_out'] ?? null, 'late_minutes' => (int) ($r['late_minutes'] ?? 0), 'site' => $r['site'] ?? null, 'distance' => $r['in_distance'] ?? null,
      'lat' => $r['in_lat'] ?? null, 'lng' => $r['in_lng'] ?? null, 'flags' => $r['flags'] ?? '', 'att_id' => $r['id'] ?? null, 'has_selfie' => !empty($r['selfie'])];
  }
  return ['day' => $day, 'people' => $out, 'sites' => all('SELECT id, name, lat, lng, radius FROM sites WHERE active = 1')];
}
function a_selfie(): void {
  $u = requireUser();
  $r = one('SELECT * FROM attendance WHERE id = ?', [(int) ($_GET['id'] ?? 0)]); if (!$r || !$r['selfie']) fail('not_found', 404);
  $e = employeeRow((int) $r['employee_id']); need(canSeeEmployee($u, $e));
  $path = realpath(POS_ROOT . '/' . $r['selfie']);
  if (!$path || !str_starts_with($path, realpath(POS_ROOT . '/data/uploads'))) fail('not_found', 404);
  header('Content-Type: ' . (mime_content_type($path) ?: 'image/jpeg'));
  readfile($path);
}

/** In app reminders; with a cron job (api/?a=cron&key=...) every 5 minutes they arrive on time. */
function attendanceReminders(): void {
  $day = today();
  $cfg = setting('attendance'); $logKey = 'remind_' . $day; $log = setting($logKey, []);
  $nowTs = time(); $changed = false;
  $mark = function (int $id, string $k) use (&$log, &$changed): bool { if (in_array($k, $log[$id] ?? [], true)) return false; $log[$id][] = $k; $changed = true; return true; };
  foreach (all("SELECT * FROM employees WHERE status != 'left'") as $e) {
    if (!isWorkDay($day, $e) || onLeave((int) $e['id'], $day) || !empty(scheduleOf($e)['flex'])) continue; // flexible hours get no start time reminders
    [$s, $en] = shiftFor($e, $day);
    $start = strtotime("$day $s:00"); $end = strtotime("$day $en:00");
    $r = one('SELECT check_in, check_out, source FROM attendance WHERE employee_id = ? AND day = ?', [$e['id'], $day]);
    $in = $r && ($r['check_in'] || $r['source'] === 'wfh');
    if (!$in) {
      if ($nowTs >= $start - 60 * $cfg['remind_before_min'] && $nowTs < $start && $mark((int) $e['id'], 'before')) notify((int) $e['id'], 'صباح الخير، متنساش تسجل حضورك', 'الشيفت بيبدأ ' . $s, '#/attendance');
      if ($nowTs >= $start + 60 * $cfg['remind_after_min'] && $nowTs < $end && $mark((int) $e['id'], 'late')) notify((int) $e['id'], 'لسه مسجلتش حضورك', 'هتتسجل متأخر', '#/attendance');
      if ($nowTs >= $start + 60 * $cfg['final_remind_min'] && $nowTs < $end && $mark((int) $e['id'], 'final')) {
        notify((int) $e['id'], 'تذكير أخير: سجل حضورك', '', '#/attendance');
        if ($e['manager_id']) notify((int) $e['manager_id'], 'لسه مسجلش حضور: ' . ($e['name_ar'] ?: $e['name']), '', '#/team');
      }
    } elseif ($r['check_in'] && !$r['check_out'] && $nowTs >= $end + 60 * $cfg['checkout_remind_min'] && $mark((int) $e['id'], 'out')) {
      notify((int) $e['id'], 'متنساش تسجل انصرافك', '', '#/attendance');
    }
  }
  if ($changed) setSetting($logKey, $log);
}
