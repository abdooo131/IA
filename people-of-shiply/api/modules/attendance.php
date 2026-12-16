<?php
// Attendance: phone check in and out with location (geofence per site) and selfie, lateness, reminders
declare(strict_types=1);

function shiftFor(array $e, string $day): array {
  $r = setting('attendance')['ramadan'] ?? [];
  if (!empty($r['from']) && !empty($r['to']) && $day >= $r['from'] && $day <= $r['to']) return [$r['start'], $r['end']];
  return [$e['shift_start'] ?: '09:00', $e['shift_end'] ?: '17:00'];
}
/** The day the company starts counting attendance (Settings, set by the CEO). Null: nothing counts yet. */
function goLive(): ?string {
  $g = setting('attendance')['go_live'] ?? null;
  return is_string($g) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $g) ? $g : null;
}
function attCounts(string $day): bool { $g = goLive(); return $g !== null && $day >= $g; }

/** Dated schedule history (employee_schedules). Past days use the pattern that applied then; today and later use the current one. */
function scheduleHistory(int $empId, bool $forget = false): array {
  static $c = [];
  if ($forget) { unset($c[$empId]); return []; }
  return $c[$empId] ??= all('SELECT schedule, from_day FROM employee_schedules WHERE employee_id = ? ORDER BY from_day, id', [$empId]);
}
function scheduleAt(array $e, string $day): array {
  $s = schedulePatternAt($e, $day);
  // the person's own rest days (fixed or a weekly rota, dated in rest_days, modules/rota.php) replace the pattern's weekend
  if (function_exists('restWeekendAt') && ($w = restWeekendAt($e, $day)) !== null) { $s['weekend'] = $w; $s['own_rest'] = true; }
  return $s;
}
function schedulePatternAt(array $e, string $day): array {
  if ($day >= today() || empty($e['id'])) return scheduleOf($e);
  $rows = scheduleHistory((int) $e['id']); if (!$rows) return scheduleOf($e);
  $k = $rows[0]['schedule'];
  foreach ($rows as $r) { if ($r['from_day'] > $day) break; $k = $r['schedule']; }
  $all = setting('schedules') ?? [];
  return isset($all[$k]) ? $all[$k] + ['key' => $k] : scheduleOf($e);
}
/** Called when a person is saved: a new work pattern applies from today, earlier days keep the old one. */
function recordScheduleChange(?array $old, array $new, ?int $by): void {
  $kn = scheduleOf($new)['key'];
  $rows = scheduleHistory((int) $new['id']);
  if (!$old || !$rows) {
    if (!$rows) insert('employee_schedules', ['employee_id' => $new['id'], 'schedule' => $old ? scheduleOf($old)['key'] : $kn, 'from_day' => ($old ?: $new)['hire_date'] ?: today(), 'set_by' => $by, 'set_at' => now()]);
    scheduleHistory((int) $new['id'], true);
    if (!$old) return;
  }
  $ko = scheduleOf($old)['key'];
  if ($ko === $kn) return;
  $same = one('SELECT id FROM employee_schedules WHERE employee_id = ? AND from_day = ?', [$new['id'], today()]);
  if ($same) update('employee_schedules', (int) $same['id'], ['schedule' => $kn, 'set_by' => $by, 'set_at' => now()]);
  else insert('employee_schedules', ['employee_id' => $new['id'], 'schedule' => $kn, 'from_day' => today(), 'set_by' => $by, 'set_at' => now()]);
  scheduleHistory((int) $new['id'], true);
  audit('schedule_changed', (string) $new['code'], ['from' => $ko, 'to' => $kn, 'from_day' => today()]);
}

/** Start and end of the shift that starts on $day, as timestamps. A shift that ends earlier than it starts ends the next day (night shift). */
function shiftWindow(array $e, string $day): array {
  [$s, $en] = shiftFor($e, $day);
  $a = strtotime("$day $s:00"); $b = strtotime("$day $en:00");
  if ($b <= $a) $b = strtotime(date('Y-m-d', strtotime("$day +1 day")) . " $en:00");
  return [$a, $b];
}
/** Which day a punch at $ts belongs to: a check out after midnight, or a late check in for last night's shift, belongs to yesterday. */
function shiftDayFor(array $e, ?int $ts = null): string {
  $ts ??= time(); $today = date('Y-m-d', $ts); $y = date('Y-m-d', strtotime("$today -1 day"));
  [, $end] = shiftWindow($e, $y);
  if ($end <= strtotime("$today 00:00:00")) return $today; // yesterday's shift ended yesterday
  $r = one('SELECT check_in, check_out FROM attendance WHERE employee_id = ? AND day = ?', [$e['id'], $y]);
  if ($r && $r['check_in'] && !$r['check_out'] && $ts <= $end + 6 * 3600) return $y;
  if ((!$r || !$r['check_in']) && $ts < $end && isWorkDay($y, $e) && !onLeave((int) $e['id'], $y)) return $y;
  return $today;
}

function lateMinutes(array $e, string $day, string $checkIn): int {
  if (!empty(scheduleAt($e, $day)['flex'])) return 0; // flexible hours: no start time, a weekly number of hours instead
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
  $day = shiftDayFor($u); // after midnight a night shift still shows last night's record
  $rec = one('SELECT id, day, check_in, check_out, in_distance, late_minutes, flags, source, in_site_id FROM attendance WHERE employee_id = ? AND day = ?', [$u['id'], $day]);
  if ($rec && $rec['in_site_id']) $rec['site'] = val('SELECT name FROM sites WHERE id = ?', [$rec['in_site_id']]);
  [$s, $e] = shiftFor($u, $day);
  return ['day' => $day, 'record' => $rec, 'shift' => [$s, $e], 'workday' => isWorkDay($day, $u), 'schedule' => scheduleOf($u), 'leave' => onLeave((int) $u['id'], $day), 'go_live' => goLive(),
    'field_work' => (bool) $u['field_work'], 'test_mode' => (bool) cfg('location_test_mode', false), 'selfie_required' => (bool) (setting('attendance')['selfie_required'] ?? true),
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

function a_punch(): array { return punchAt(requireUser(), time(), false); }
/**
 * One check in or check out at time $ts. $offline: taken on the phone without signal and sent later (daily.php a_punchLate).
 * Field trust (daily.php): live camera selfie stamped with the server time, GPS accuracy, outside the site, impossible travel
 * and the same phone used by two people the same day are flagged for HR and the manager. A genuine person is never blocked by a flag.
 */
function punchAt(array $u, int $ts, bool $offline): array {
  // one punch at a time per person: two phones or tabs pressing at the same moment must not make two rows for one day
  return withLock('punch_' . (int) $u['id'], fn() => punchAtLocked($u, $ts, $offline));
}
function punchAtLocked(array $u, int $ts, bool $offline): array {
  $lat = arg('lat'); $lng = arg('lng'); $acc = (int) round((float) arg('accuracy', 0));
  $testMode = (bool) cfg('location_test_mode', false); // laptop testing only: the location is not checked
  if ($testMode && (!is_numeric($lat) || !is_numeric($lng)) && ($s0 = one('SELECT lat, lng FROM sites WHERE active = 1 ORDER BY id LIMIT 1'))) { $lat = $s0['lat']; $lng = $s0['lng']; $acc = 5; }
  if (!is_numeric($lat) || !is_numeric($lng)) fail('location_required');
  $lat = (float) $lat; $lng = (float) $lng;
  if (abs($lat) > 90 || abs($lng) > 180) fail('bad_location');
  $best = null; $bestD = INF;
  foreach (all('SELECT * FROM sites WHERE active = 1') as $s) { $d = haversine($lat, $lng, (float) $s['lat'], (float) $s['lng']); if ($d < $bestD) { $bestD = $d; $best = $s; } }
  $flags = [];
  $inside = $best && $bestD <= (int) $best['radius'];
  if ($testMode && !$inside && $best) { $inside = true; $bestD = 0; $flags[] = 'test_mode'; }
  // a rough reading that could still be inside the site is let in and flagged, never refused
  $maybe = !$inside && $best && $acc > 0 && $bestD - $acc <= (int) $best['radius'];
  $day = shiftDayFor($u, $ts);
  $rec = one('SELECT * FROM attendance WHERE employee_id = ? AND day = ?', [$u['id'], $day]);
  $checkingOut = $rec && $rec['check_in'];
  if (!$inside) {
    // check in needs the site (field staff excepted); check out is allowed anywhere and flagged for HR
    if (!$u['field_work'] && !$checkingOut && !$maybe && !$offline) fail('outside_site:' . ($best ? round($bestD) . ':' . $best['name'] : '0:'), 422);
    $flags[] = $checkingOut ? 'out_away' : ($u['field_work'] ? 'field' : ($maybe ? 'uncertain_location' : 'outside_site'));
  }
  $flags = array_merge($flags, function_exists('trustFlags') ? trustFlags($u, $lat, $lng, $acc, $ts, $offline, $checkingOut) : ($acc > 150 ? ['low_accuracy'] : []));
  $now = date('Y-m-d H:i:s', $ts);
  if (!$checkingOut) {
    $selfie = null;
    if (setting('attendance')['selfie_required'] ?? true) {
      $selfie = saveSelfie((string) arg('selfie', ''), $u['code']);
      // no working camera: the person can still check in, and HR sees there is no photo
      if (!$selfie) { if (arg('no_camera')) $flags[] = 'no_photo'; else fail('selfie_required'); }
      elseif (function_exists('stampSelfie')) stampSelfie($selfie, $u, $ts, $offline);
      if ($selfie && arg('capture') !== 'live') $flags[] = 'not_live';
    }
    $late = attCounts($day) ? lateMinutes($u, $day, $now) : 0; // before the go live day it is practice: nobody is late
    $row = ['check_in' => $now, 'in_lat' => $lat, 'in_lng' => $lng, 'in_site_id' => $inside ? $best['id'] : null, 'in_distance' => (int) round($bestD), 'in_accuracy' => $acc,
      'selfie' => $selfie, 'late_minutes' => $late, 'flags' => implode(',', array_unique($flags)), 'source' => $offline ? 'offline' : 'app'];
    if (function_exists('trustColumns')) $row += trustColumns($u, $ts, 'in');
    if ($rec) update('attendance', (int) $rec['id'], $row); else insert('attendance', $row + ['employee_id' => $u['id'], 'day' => $day]);
    audit('check_in', $u['code'], ['site' => $inside ? $best['name'] : 'outside', 'distance' => (int) round($bestD), 'late' => $late] + ($flags ? ['flags' => $flags] : []) + ($offline ? ['taken_at' => $now] : []));
    if (function_exists('trustAfterPunch')) trustAfterPunch($u, $day, $flags);
    return ['action' => 'in', 'at' => $now, 'late_minutes' => $late, 'practice' => !attCounts($day), 'go_live' => goLive(), 'site' => $inside ? $best['name'] : null, 'distance' => (int) round($bestD), 'flags' => array_values(array_unique($flags)), 'day' => $day];
  }
  if ($rec['check_out']) fail('already_checked_out', 409);
  if ($ts < strtotime((string) $rec['check_in'])) fail('bad_time');
  $up = ['check_out' => $now, 'out_lat' => $lat, 'out_lng' => $lng, 'out_distance' => (int) round($bestD),
    'flags' => trim(implode(',', array_unique(array_filter(array_merge(explode(',', (string) $rec['flags']), $flags)))), ',')];
  if (function_exists('trustColumns')) $up += trustColumns($u, $ts, 'out');
  update('attendance', (int) $rec['id'], $up);
  audit('check_out', $u['code'], ['day' => $day] + (in_array('out_away', $flags, true) ? ['away' => (int) round($bestD)] : []) + ($offline ? ['taken_at' => $now] : []));
  // overtime in the contract: the extra time after the shift end is recorded by itself (never blocks the check out)
  $ot = null;
  try { if (syncAutoOvertime($u, $day, $offline ? 'offline' : 'checkout')) { $row = autoOvertimeRow((int) $u['id'], $day); if ($row) $ot = ['hours' => (float) $row['_data']['hours'], 'status' => $row['status']]; } }
  catch (Throwable $ex) { error_log('[pos overtime] ' . $ex->getMessage()); }
  return ['action' => 'out', 'at' => $now, 'day' => $day, 'away' => in_array('out_away', $flags, true), 'flags' => array_values(array_unique($flags)), 'overtime' => $ot];
}

function attSummary(int $empId, string $month): array {
  $e = employeeRow($empId);
  $recs = [];
  foreach (all('SELECT * FROM attendance WHERE employee_id = ? AND day LIKE ? ORDER BY day', [$empId, "$month-%"]) as $r) $recs[$r['day']] = $r;
  $days = []; $sum = ['present' => 0, 'late' => 0, 'late_minutes' => 0, 'absent' => 0, 'leave' => 0, 'missing_out' => 0, 'workdays' => 0, 'hours' => 0.0, 'due_days' => 0];
  $last = min(date('Y-m-t', strtotime("$month-01")), today());
  // days before the company started checking in with the system are not counted (no absence, no lateness)
  // the go live date is a setting the CEO fixes; before it (or while it is not set) nothing counts
  $goLive = goLive() ?? '9999-12-31';
  $sum['off_worked'] = 0;
  for ($d = "$month-01"; $d <= $last; $d = date('Y-m-d', strtotime("$d +1 day"))) {
    if ($e['hire_date'] && $d < $e['hire_date']) continue;
    if (!empty($e['left_at']) && $d > $e['left_at']) break; // after the last day the person is not employed: no absence, no case
    if ($d < $goLive) { $days[] = ['day' => $d, 'state' => 'not_yet', 'leave_type' => null, 'check_in' => null, 'check_out' => null, 'late_minutes' => 0, 'flags' => '', 'distance' => null, 'id' => null, 'has_selfie' => false, 'source' => null]; continue; }
    $wd = isWorkDay($d, $e); $lv = $wd ? onLeave($empId, $d) : null; $r = $recs[$d] ?? null; // leave only takes working days
    if ($r && $r['check_in'] && $r['check_out']) $sum['hours'] += max(0, (strtotime($r['check_out']) - strtotime($r['check_in'])) / 3600);
    if ($wd && !$lv && $d <= today()) $sum['due_days']++;
    $state = !$wd ? 'off' : ($lv ? 'leave' : ($r && ($r['check_in'] || $r['source'] === 'wfh') ? ($r['late_minutes'] > 0 ? 'late' : 'present') : ($d === today() ? 'pending' : 'absent')));
    // people who are not expected to check in are never marked absent (no deduction, no case)
    if ($state === 'absent' && isset($e['track_attendance']) && !(int) $e['track_attendance']) $state = 'untracked';
    if ($wd) $sum['workdays']++;
    if ($state === 'present' || $state === 'late') $sum['present']++;
    if ($state === 'late') { $sum['late']++; $sum['late_minutes'] += (int) $r['late_minutes']; }
    if ($state === 'absent') $sum['absent']++;
    $worked = (bool) ($r && $r['check_in']);
    if ($state === 'off' && $worked) $sum['off_worked']++;
    if ($state === 'leave') $sum['leave']++;
    if ($r && $r['check_in'] && !$r['check_out'] && $d < today()) $sum['missing_out']++;
    $days[] = ['day' => $d, 'state' => $state, 'leave_type' => $lv, 'check_in' => $r['check_in'] ?? null, 'check_out' => $r['check_out'] ?? null,
      'late_minutes' => (int) ($r['late_minutes'] ?? 0), 'flags' => $r['flags'] ?? '', 'distance' => $r['in_distance'] ?? null, 'id' => $r['id'] ?? null, 'has_selfie' => !empty($r['selfie']), 'source' => $r['source'] ?? null, 'worked' => $worked, 'holiday' => !$wd && isHoliday($d)];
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
    if (!empty($e['left_at']) && $e['left_at'] < $day) continue; // already gone that day
    if ($e['hire_date'] && $e['hire_date'] > $day) continue;
    $r = one('SELECT a.*, s.name AS site FROM attendance a LEFT JOIN sites s ON s.id = a.in_site_id WHERE a.employee_id = ? AND a.day = ?', [$e['id'], $day]);
    $lv = onLeave((int) $e['id'], $day);
    $state = !isWorkDay($day, $e) ? 'off' : ($lv ? 'leave' : ($r && $r['check_in'] ? ($r['late_minutes'] > 0 ? 'late' : 'present') : ($r && $r['source'] === 'wfh' ? 'present' : ($day === today() || !attCounts($day) ? 'not_yet' : 'absent'))));
    if ($state === 'absent' && isset($e['track_attendance']) && !(int) $e['track_attendance']) $state = 'untracked';
    $out[] = ['id' => $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'state' => $state, 'leave_type' => $lv, 'check_in' => $r['check_in'] ?? null,
      'check_out' => $r['check_out'] ?? null, 'late_minutes' => (int) ($r['late_minutes'] ?? 0), 'site' => $r['site'] ?? null, 'distance' => $r['in_distance'] ?? null,
      'lat' => $r['in_lat'] ?? null, 'lng' => $r['in_lng'] ?? null, 'flags' => $r['flags'] ?? '', 'att_id' => $r['id'] ?? null, 'has_selfie' => !empty($r['selfie']),
      'overtime' => $r && $r['check_out'] ? overtimeBoardInfo($e, $day) : null]; // recorded overtime, or late work that is not overtime by contract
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
  if (!attCounts($day)) return; // nobody is chased before go live
  // leavers past their last day and people who do not check in (track_attendance = 0, the CEO by default) get no reminders
  foreach (all("SELECT * FROM employees WHERE status != 'left' AND (left_at IS NULL OR left_at = '' OR left_at >= ?) AND COALESCE(track_attendance, 1) = 1", [$day]) as $e) {
    $sd = shiftDayFor($e, $nowTs); $sfx = $sd === $day ? '' : ':' . $sd; // a night shift that started yesterday
    if (!isWorkDay($sd, $e) || onLeave((int) $e['id'], $sd) || !empty(scheduleOf($e)['flex'])) continue; // flexible hours get no start time reminders
    [$s] = shiftFor($e, $sd);
    [$start, $end] = shiftWindow($e, $sd);
    $r = one('SELECT check_in, check_out, source FROM attendance WHERE employee_id = ? AND day = ?', [$e['id'], $sd]);
    $in = $r && ($r['check_in'] || $r['source'] === 'wfh');
    if (!$in) {
      if ($nowTs >= $start - 60 * $cfg['remind_before_min'] && $nowTs < $start && $mark((int) $e['id'], 'before' . $sfx)) notify((int) $e['id'], tx('Good morning! Remember to check in', 'صباح الخير، متنساش تسجل حضورك'), tx('Your shift starts at ' . $s, 'الشيفت بيبدأ ' . $s), '#/attendance');
      if ($nowTs >= $start + 60 * $cfg['remind_after_min'] && $nowTs < $end && $mark((int) $e['id'], 'late' . $sfx)) notify((int) $e['id'], tx('You have not checked in yet', 'لسه مسجلتش حضورك'), tx('Check in when you arrive; it will show as late.', 'سجل أول ما توصل، هيتسجل متأخر'), '#/attendance');
      if ($nowTs >= $start + 60 * $cfg['final_remind_min'] && $nowTs < $end && $mark((int) $e['id'], 'final' . $sfx)) {
        notify((int) $e['id'], tx('Last reminder: please check in', 'تذكير أخير: سجل حضورك'), tx('If something stopped you, tell your manager. We hope all is well.', 'لو في حاجة منعتك، قول لمديرك. نتمنى تكون بخير'), '#/attendance');
        // the line manager is told, except the CEO: a daily line per person is noise there (Home and company attendance show who is in)
        if ($e['manager_id'] && val('SELECT role FROM employees WHERE id = ?', [$e['manager_id']]) !== 'ceo') notify((int) $e['manager_id'], tx('Not checked in yet: ' . nameEn($e), 'لسه مسجلش حضور: ' . nameAr($e)), tx('Maybe check in on them and make sure all is well.', 'اطمن عليه وشوف لو كله تمام'), '#/team');
      }
    } elseif ($r['check_in'] && !$r['check_out'] && $nowTs >= $end + 60 * $cfg['checkout_remind_min'] && $mark((int) $e['id'], 'out' . $sfx)) {
      notify((int) $e['id'], tx('Remember to check out', 'متنساش تسجل انصرافك'), tx('Thank you for today.', 'شكرا على مجهودك النهارده'), '#/attendance');
    }
  }
  if ($changed) setSetting($logKey, $log);
}
