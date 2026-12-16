<?php
// People of Shiply: rest days per person and rotating rotas for hub teams.
// A person's weekly rest days come from their work pattern (ground, office, flex) unless HR sets their own:
// fixed days (for example Sunday only) or a rota that turns every week (week A rest Friday, week B rest Sunday).
// Every change is dated, like the work pattern history: past days keep the rest days that applied then.
// isWorkDay() (requests.php) reads them through scheduleAt() (attendance.php), so attendance, absences, no show cases,
// leave day counting, overtime and rest day work pay all follow the person's own rest days.
declare(strict_types=1);

function rotaMigrate(): void {
  $pk = isMysql() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
  $engine = isMysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
  // mode: pattern (the work pattern's weekend), fixed (days), rota (weeks, counted from start)
  db()->exec("CREATE TABLE IF NOT EXISTS rest_days (id $pk, employee_id INT NOT NULL, from_day VARCHAR(10) NOT NULL, mode VARCHAR(10) NOT NULL,
    days TEXT, weeks TEXT, start VARCHAR(10), note VARCHAR(300), set_by INT, set_at VARCHAR(20))$engine");
  if (!isMysql()) db()->exec('CREATE INDEX IF NOT EXISTS ix_rest ON rest_days(employee_id, from_day)');
}

function restRows(int $empId, bool $forget = false): array {
  static $c = [];
  if ($forget) { $c = []; return []; }
  return $c[$empId] ??= all('SELECT * FROM rest_days WHERE employee_id = ? ORDER BY from_day, id', [$empId]);
}
/** The rest day rule that applies to this person on $day, or null when it is their work pattern's weekend. */
function restRuleAt(int $empId, string $day): ?array {
  $rule = null;
  foreach (restRows($empId) as $r) { if ($r['from_day'] > $day) break; $rule = $r; }
  return $rule && $rule['mode'] !== 'pattern' ? $rule : null;
}
/** Weekdays (0 Sunday to 6 Saturday) this person rests on in the week of $day, or null for the work pattern's weekend. */
function restWeekendAt(array $e, string $day): ?array {
  if (empty($e['id'])) return null;
  $r = restRuleAt((int) $e['id'], $day); if (!$r) return null;
  if ($r['mode'] === 'fixed') return array_map('intval', json_decode((string) $r['days'], true) ?: []);
  $weeks = json_decode((string) $r['weeks'], true) ?: []; if (!$weeks) return null;
  $start = $r['start'] ?: $r['from_day'];
  // weeks are counted from the Saturday on or before the start (the Egyptian work week starts on Saturday)
  $anchor = date('Y-m-d', strtotime($start . ' -' . (((int) date('w', strtotime($start)) + 1) % 7) . ' days'));
  $i = intdiv(max(0, daysBetween($anchor, $day)), 7) % count($weeks);
  return array_map('intval', (array) $weeks[$i]);
}
function restWeekLetter(array $e, string $day): ?string {
  $r = restRuleAt((int) ($e['id'] ?? 0), $day); if (!$r || $r['mode'] !== 'rota') return null;
  $weeks = json_decode((string) $r['weeks'], true) ?: [];
  foreach ($weeks as $i => $w) if (array_map('intval', (array) $w) === restWeekendAt($e, $day)) return chr(65 + $i);
  return null;
}
function restRowOut(array $r): array {
  return ['id' => (int) $r['id'], 'from_day' => $r['from_day'], 'mode' => $r['mode'], 'days' => json_decode((string) $r['days'], true) ?: [],
    'weeks' => json_decode((string) $r['weeks'], true) ?: [], 'start' => $r['start'], 'note' => $r['note'], 'set_at' => $r['set_at'],
    'set_by_name' => $r['set_by'] ? val('SELECT name FROM employees WHERE id = ?', [$r['set_by']]) : null];
}
/** The next weeks of rest days for one person, for the screens. */
function restPreview(array $e, int $weeks = 4): array {
  $out = []; $d = date('Y-m-d', strtotime(today() . ' -' . (((int) date('w') + 1) % 7) . ' days')); // this Saturday or the one before
  for ($w = 0; $w < $weeks; $w++) {
    $days = [];
    for ($i = 0; $i < 7; $i++) { $x = date('Y-m-d', strtotime("$d +$i day")); if (!isWorkDay($x, $e)) $days[] = ['day' => $x, 'holiday' => isHoliday($x)]; }
    $out[] = ['week_of' => $d, 'letter' => restWeekLetter($e, date('Y-m-d', strtotime("$d +6 day"))), 'off' => $days]; // a rota that starts mid week shows from this week
    $d = date('Y-m-d', strtotime("$d +7 day"));
  }
  return $out;
}
function restSummary(array $e): array {
  $r = restRuleAt((int) $e['id'], today());
  return ['mode' => $r['mode'] ?? 'pattern', 'days' => $r ? (json_decode((string) $r['days'], true) ?: []) : (scheduleOf($e)['weekend'] ?? [5, 6]),
    'weeks' => $r ? (json_decode((string) $r['weeks'], true) ?: []) : [], 'this_week' => restWeekendAt($e, today()) ?? (scheduleOf($e)['weekend'] ?? [5, 6]),
    'letter' => restWeekLetter($e, today()), 'pattern' => scheduleOf($e)['key']];
}

/* ---------- routes ---------- */
/** HR, admin and the CEO see everyone; a manager sees their team; anyone sees their own. */
function a_restDays(): array {
  $u = requireUser();
  $id = (int) arg('employee_id', 0);
  if ($id) {
    $e = employeeRow($id); need(canSeeEmployee($u, $e));
    return ['employee' => ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar']], 'current' => restSummary($e),
      'history' => array_map('restRowOut', array_reverse(restRows((int) $e['id']))), 'preview' => restPreview($e), 'can_edit' => can($u, 'people.edit')];
  }
  $people = can($u, 'people.edit') || can($u, 'attendance.all') ? all("SELECT * FROM employees WHERE status != 'left' ORDER BY code")
    : all("SELECT * FROM employees WHERE manager_id = ? AND status != 'left' ORDER BY code", [$u['id']]);
  $out = [];
  foreach ($people as $e) $out[] = ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'department_id' => $e['department_id'],
    'track_attendance' => (int) ($e['track_attendance'] ?? 1)] + restSummary($e);
  return ['people' => $out, 'departments' => all('SELECT id, name, name_ar FROM departments ORDER BY name'), 'can_edit' => can($u, 'people.edit')];
}
function cleanWeekdays($v): array {
  $d = array_values(array_unique(array_map('intval', array_filter((array) $v, fn($x) => is_numeric($x) && (int) $x >= 0 && (int) $x <= 6))));
  sort($d); return $d;
}
function a_restDaysSave(): array {
  $u = requireUser(); need(can($u, 'people.edit'));
  $mode = (string) arg('mode', 'fixed'); if (!in_array($mode, ['pattern', 'fixed', 'rota'], true)) fail('bad_mode');
  $from = str('from_day', 10) ?: today();
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) fail('bad_date');
  if ($from < today()) fail('rest_past'); // past days keep the rest days that applied then
  $days = null; $weeks = null; $start = null;
  if ($mode === 'fixed') { $days = cleanWeekdays(arg('days', [])); if (count($days) < 1 || count($days) > 3) fail('bad_rest_days'); }
  if ($mode === 'rota') {
    $weeks = array_map('cleanWeekdays', array_values((array) arg('weeks', [])));
    if (count($weeks) < 2 || count($weeks) > 4) fail('bad_rota');
    foreach ($weeks as $w) if (count($w) < 1 || count($w) > 3) fail('bad_rest_days');
    $start = str('start', 10) ?: $from; if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) fail('bad_date');
  }
  $ids = array_values(array_unique(array_map('intval', (array) arg('employee_ids', []))));
  if ($dept = (int) arg('department_id', 0)) foreach (all("SELECT id FROM employees WHERE department_id = ? AND status != 'left'", [$dept]) as $r) $ids[] = (int) $r['id'];
  $ids = array_values(array_unique(array_filter($ids)));
  if (!$ids) fail('no_people'); if (count($ids) > 300) fail('too_many');
  $note = str('note', 300); $done = [];
  foreach ($ids as $id) {
    $e = employeeRow($id);
    if ($e['status'] === 'left') continue;
    if ($e['role'] === 'ceo' && $u['role'] !== 'ceo') fail('ceo_only', 403);
    if ($id === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403); // HR does not set their own rest days
    q('DELETE FROM rest_days WHERE employee_id = ? AND from_day >= ?', [$id, $from]); // a newer plan replaces anything planned from that day on
    insert('rest_days', ['employee_id' => $id, 'from_day' => $from, 'mode' => $mode, 'days' => $days === null ? null : json_encode($days),
      'weeks' => $weeks === null ? null : json_encode($weeks), 'start' => $start, 'note' => $note, 'set_by' => $u['id'], 'set_at' => now()]);
    restRows(0, true);
    $done[] = $e;
    $txt = restText($e, $from);
    notify($id, tx('Your weekly rest days were updated', 'أيام راحتك الأسبوعية اتحدثت'), tx('From ' . $from . ': ' . $txt[0] . '. Enjoy your rest days.', 'من ' . $from . ': ' . $txt[1] . '. استمتع بأيام راحتك'), '#/attendance');
  }
  audit('rest_days_set', count($done) . ' people', ['mode' => $mode, 'days' => $days, 'weeks' => $weeks, 'from' => $from, 'codes' => array_column($done, 'code')]);
  if ($done && $u['role'] !== 'ceo') notifyRole('ceo', tx('Rest days changed for ' . count($done) . ' people', 'أيام الراحة اتغيرت لـ ' . count($done) . ' زميل'),
    tx('By ' . nameEn($u) . ' from ' . $from . ': ' . implode(', ', array_column($done, 'code')), 'بواسطة ' . nameAr($u) . ' من ' . $from . ': ' . implode('، ', array_column($done, 'code'))), '#/restdays');
  return ['saved' => count($done)] + a_restDays();
}
/** "Friday" or "week A Friday, week B Sunday" in both languages. */
function restText(array $e, string $day): array {
  $en = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']; $ar = ['الأحد', 'الاتنين', 'التلات', 'الأربع', 'الخميس', 'الجمعة', 'السبت'];
  $r = restRuleAt((int) $e['id'], $day);
  $j = fn(array $d, array $n, string $and) => implode($and, array_map(fn($x) => $n[$x], $d));
  if (!$r) { $w = scheduleOf($e)['weekend'] ?? [5, 6]; return [$j($w, $en, ' and '), $j($w, $ar, ' و')]; }
  if ($r['mode'] === 'fixed') { $w = json_decode((string) $r['days'], true) ?: []; return [$j($w, $en, ' and '), $j($w, $ar, ' و')]; }
  $weeks = json_decode((string) $r['weeks'], true) ?: [];
  return [implode(', ', array_map(fn($w, $i) => 'week ' . chr(65 + $i) . ' ' . $j($w, $en, ' and '), $weeks, array_keys($weeks))),
    implode('، ', array_map(fn($w, $i) => 'أسبوع ' . chr(65 + $i) . ' ' . $j($w, $ar, ' و'), $weeks, array_keys($weeks)))];
}
/** Days off (rest days and public holidays) of the signed in person, for the leave form's live count. */
function a_myDaysOff(): array {
  $u = requireUser();
  $e = arg('employee_id') ? employeeRow((int) arg('employee_id')) : $u; need(canSeeEmployee($u, $e));
  $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) arg('from', '')) ? (string) arg('from') : date('Y-m-d', strtotime('-40 days'));
  $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) arg('to', '')) ? (string) arg('to') : date('Y-m-d', strtotime('+420 days'));
  if (daysBetween($from, $to) > 500) $to = date('Y-m-d', strtotime("$from +500 days"));
  $off = []; for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime("$d +1 day"))) if (!isWorkDay($d, $e)) $off[] = $d;
  return ['from' => $from, 'to' => $to, 'off' => $off, 'current' => restSummary($e)];
}
