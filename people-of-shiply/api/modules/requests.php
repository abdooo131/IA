<?php
// One approval engine for every request type, leave balances, probation decisions
declare(strict_types=1);

const REQUEST_TYPES = ['leave', 'overtime', 'advance', 'letter', 'correction', 'expense', 'wfh', 'early_leave', 'probation', 'deal', 'payroll'];
const LEAVE_TYPES = ['annual', 'casual', 'sick', 'unpaid', 'emergency', 'marriage', 'bereavement', 'hajj', 'exams', 'childbirth'];
const LETTER_TYPES = ['salary_certificate', 'experience', 'to_whom', 'embassy', 'insurance_statement'];

/** A working day for this person: their schedule's weekend (ground staff work Saturdays), public holidays off. */
function isWorkDay(string $day, ?array $e = null): bool {
  // the work pattern that applied on that day (dated schedule history), not only today's
  $weekend = $e ? (scheduleAt($e, $day)['weekend'] ?? [5, 6]) : (setting('attendance')['weekend'] ?? [5, 6]);
  if (in_array((int) date('w', strtotime($day)), $weekend, true)) return false;
  return !isHoliday($day);
}
function isHoliday(string $day): bool { return (bool) val('SELECT COUNT(*) FROM holidays WHERE day = ?', [$day]); }
function workDays(string $from, string $to, ?array $e = null): int {
  $n = 0; for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime("$d +1 day"))) if (isWorkDay($d, $e)) $n++;
  return $n;
}

/** The first year leave is tracked in the system: carried_leave on the person is the opening balance brought into that year. */
function leaveFirstYear(): int {
  $g = goLive(); if ($g) return (int) substr($g, 0, 4);
  $c = (string) val("SELECT MIN(created_at) FROM employees"); return (int) substr($c ?: today(), 0, 4);
}
/** Days of one leave that fall in year $y (a leave across New Year counts in each year for its own days). */
function leaveDaysInYear(array $e, array $d, int $y, ?string $before = null): float {
  $from = max((string) ($d['from'] ?? ''), "$y-01-01"); $to = min((string) ($d['to'] ?? ''), "$y-12-31");
  if ($before !== null) $to = min($to, date('Y-m-d', strtotime("$before -1 day")));
  if ($from === '' || $from > $to) return 0.0;
  if ($before === null && $from === ($d['from'] ?? '') && $to === ($d['to'] ?? '') && isset($d['days'])) return (float) $d['days']; // as counted when asked for
  return (float) workDays($from, $to, $e);
}
/** The yearly entitlement for year $y, prorated for someone who starts earning leave during that year. */
function leaveEntitlement(array $e, int $y): float {
  $r = setting('leave');
  $asOf = max(today(), "$y-01-01");
  $hire = $e['hire_date'] ?: today();
  $months = (int) floor(daysBetween($hire, $asOf) / 30.44);
  $age = $e['birth_date'] ? (int) floor(daysBetween($e['birth_date'], $asOf) / 365.25) : 0;
  $base = (float) ($r['annual_days'] ?? 21);
  if ($e['disability']) $full = max($base, (float) $r['disability_days']);
  elseif ($months >= 12 * $r['senior_years'] || $age >= $r['senior_age']) $full = max($base, (float) $r['senior_days']);
  else $full = $base;
  // company rule: leave can be used once probation is over; still in probation this year means nothing to use yet
  if (!empty($r['after_probation']) && $e['status'] === 'probation' && $y <= (int) date('Y')) return 0.0;
  $start = $hire; // someone who joins during the year gets the share of the year from their hire date
  if ($start > "$y-12-31") return 0.0;
  if ($start <= "$y-01-01") return $full;
  $len = (int) date('z', strtotime("$y-12-31")) + 1;
  return round($full * (daysBetween($start, "$y-12-31") + 1) / $len * 2) / 2; // to the nearest half day
}
/** One leave year: entitlement, days carried in (and expired), used, waiting, remaining, and what carries into the next year. */
function leaveYear(array $e, int $y): array {
  $r = setting('leave');
  $carryMax = (float) ($r['carry_max'] ?? 7); $expM = (int) ($r['carry_expiry_months'] ?? 3);
  $first = leaveFirstYear();
  if ($y < $first) $carriedIn = 0.0;
  elseif ($y === $first) $carriedIn = (float) ($e['carried_leave'] ?? 0);
  else $carriedIn = min($carryMax, max(0.0, leaveYear($e, $y - 1)['carry_out']));
  $expiry = $expM > 0 ? addMonths("$y-01-01", $expM) : null; // the first day carried days no longer count
  $ent = leaveEntitlement($e, $y);
  $t = ['used' => 0.0, 'pending' => 0.0, 'casual_used' => 0.0, 'sick_used' => 0.0, 'early' => 0.0];
  foreach (all("SELECT data, status FROM requests WHERE employee_id = ? AND type = 'leave' AND status IN ('approved', 'pending')", [$e['id']]) as $q) {
    $d = json_decode((string) $q['data'], true) ?: []; $lt = $d['leave_type'] ?? '';
    $n = leaveDaysInYear($e, $d, $y); if ($n <= 0) continue;
    if ($q['status'] === 'approved') {
      if ($lt === 'sick') $t['sick_used'] += $n;
      if ($lt === 'casual') $t['casual_used'] += $n;
      if (in_array($lt, ['annual', 'casual'], true)) { $t['used'] += $n; if ($expiry) $t['early'] += leaveDaysInYear($e, $d, $y, $expiry); }
    } elseif (in_array($lt, ['annual', 'casual'], true)) $t['pending'] += $n;
  }
  // carried days are used first; whatever is not used by the expiry date is lost
  $carriedUsed = $expiry ? min($carriedIn, $t['early']) : $carriedIn;
  $expired = $expiry && today() >= $expiry ? round($carriedIn - $carriedUsed, 2) : 0.0;
  $avail = $carriedIn - $expired;
  return ['year' => $y, 'entitlement' => $ent, 'carried' => $carriedIn, 'carried_expired' => $expired, 'carried_expires' => $expiry, 'carry_max' => $carryMax,
    'used' => $t['used'], 'pending' => $t['pending'], 'remaining' => round($ent + $avail - $t['used'] - $t['pending'], 2),
    'casual_used' => $t['casual_used'], 'sick_used' => $t['sick_used'], 'carry_out' => round($ent + $carriedUsed - $t['used'], 2)];
}
function leaveBalance(array $e, ?int $year = null): array {
  $r = setting('leave');
  $y = leaveYear($e, $year ?: (int) date('Y'));
  $months = (int) floor(daysBetween($e['hire_date'] ?: today(), today()) / 30.44);
  return $y + ['casual_limit' => $r['casual_days'], 'casual_max_at_once' => $r['casual_max_at_once'], 'months_of_service' => $months,
    'in_probation' => $e['status'] === 'probation' && !empty($r['after_probation']), 'probation_end' => $e['probation_end'], 'notice_days' => (int) ($r['notice_days'] ?? 0)];
}
function a_leaveBalance(): array {
  $u = requireUser();
  $e = arg('id') ? employeeRow((int) arg('id')) : $u; need(canSeeEmployee($u, $e));
  $y = (int) arg('year', 0);
  return ['balance' => leaveBalance($e, $y >= 2000 && $y <= 2100 ? $y : null)];
}

/** Turn a chain of roles into concrete steps, skipping steps the requester would approve themselves. */
function resolveChain(string $type, array $data, array $emp): array {
  $chains = setting('chains');
  $chains['payroll'] = ['ceo']; // payroll is always the CEO's signature, whatever the settings say
  $key = ($type === 'leave' && ($data['leave_type'] ?? '') === 'unpaid') ? 'leave_unpaid' : $type;
  $steps = [];
  foreach ($chains[$key] ?? ['hr'] as $role) {
    if ($role === 'manager') { if ($emp['manager_id']) $steps[] = 'manager:' . $emp['manager_id']; continue; }
    if ($role === $emp['role']) continue; // nobody approves their own request
    $steps[] = $role;
  }
  $steps = array_values(array_unique($steps));
  // a line manager who is also the only HR (or finance) person approves once: a second click by the same person adds no check
  foreach ($steps as $s) if (str_starts_with($s, 'manager:')) {
    $mr = (string) val('SELECT role FROM employees WHERE id = ?', [(int) substr($s, 8)]);
    if ($mr !== '' && $mr !== 'ceo' && in_array($mr, $steps, true) && (int) val("SELECT COUNT(*) FROM employees WHERE role = ? AND status != 'left'", [$mr]) === 1)
      $steps = array_values(array_filter($steps, fn($x) => $x !== $mr));
  }
  if (!$steps) $steps = [$emp['role'] === 'ceo' ? 'hr' : 'ceo'];
  return $steps;
}
function stepMatches(string $step, array $u): bool {
  if (str_starts_with($step, 'manager:')) return (int) substr($step, 8) === (int) $u['id'];
  return $step === $u['role'];
}
/** The CEO and managing director can approve any everyday request alone (setting leave.ceo_final). */
const CEO_FINAL_TYPES = ['leave', 'overtime', 'advance', 'letter', 'correction', 'expense', 'wfh', 'early_leave'];
function ceoFinal(array $u, string $type): bool { return $u['role'] === 'ceo' && !empty(setting('leave')['ceo_final']) && in_array($type, CEO_FINAL_TYPES, true); }
function inboxFor(array $u): array {
  $out = [];
  foreach (all("SELECT r.*, e.code, e.name, e.name_ar, e.title FROM requests r JOIN employees e ON e.id = r.employee_id WHERE r.status = 'pending' ORDER BY r.id") as $r) {
    $chain = json_decode($r['chain'], true) ?: [];
    if ($r['employee_id'] == $u['id'] && $r['type'] !== 'probation') continue;
    if ($r['type'] === 'probation' && $r['employee_id'] == $u['id']) continue;
    $how = requestActor($r, $u); $mine = $how !== null; // the approver, their delegate, or someone the request was escalated to
    if ($mine || ceoFinal($u, $r['type'])) { $r['data'] = json_decode($r['data'], true); $r['chain'] = $chain; $r['ceo_final'] = !$mine; $r['via'] = $how; $out[] = $r; }
  }
  return $out;
}

function validateRequest(string $type, array $in, array $emp): array {
  $d = [];
  $date = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in[$k] ?? '')) ? $in[$k] : fail('bad_' . $k);
  $d['reason'] = mb_substr(trim((string) ($in['reason'] ?? '')), 0, 1000);
  switch ($type) {
    case 'leave':
      $lt = (string) ($in['leave_type'] ?? ''); if (!in_array($lt, LEAVE_TYPES, true)) fail('bad_leave_type');
      $d += ['leave_type' => $lt, 'from' => $date('from'), 'to' => $date('to')];
      if ($d['to'] < $d['from']) fail('bad_range');
      // sick and emergency leave may be filed after the fact (up to a month); nothing more than a year ahead
      if (daysBetween($d['from'], today()) > (in_array($lt, ['sick', 'emergency', 'bereavement'], true) ? 30 : 3)) fail('too_old');
      if (daysBetween(today(), $d['to']) > 366) fail('too_far');
      $d['days'] = workDays($d['from'], $d['to'], $emp); if ($d['days'] < 1) fail('no_work_days');
      if (leaveOverlaps((int) $emp['id'], $d['from'], $d['to'])) fail('leave_overlap');
      $caps = ['marriage' => 3, 'bereavement' => 3, 'hajj' => 30, 'childbirth' => 90, 'exams' => 10];
      if (isset($caps[$lt]) && daysBetween($d['from'], $d['to']) + 1 > (int) $caps[$lt]) fail('max_days:' . (int) $caps[$lt]);
      $lr = setting('leave');
      // annual leave is asked for in advance (company rule); sick, emergency and the rest are not
      if ($lt === 'annual' && (int) ($lr['notice_days'] ?? 0) > 0 && daysBetween(today(), $d['from']) < (int) $lr['notice_days']) fail('notice_days:' . (int) $lr['notice_days']);
      if ($lt === 'unpaid' && !empty($lr['unpaid_max_days']) && $d['days'] > (int) $lr['unpaid_max_days']) fail('max_days:' . (int) $lr['unpaid_max_days']);
      if ($lt === 'emergency' && !empty($lr['emergency_max_days']) && $d['days'] > (int) $lr['emergency_max_days']) fail('max_days:' . (int) $lr['emergency_max_days']);
      if ($lt === 'sick' && !empty($lr['sick_certificate'])) $d['certificate'] = 'required';
      $b = leaveBalance($emp);
      if ($lt === 'annual' && $b['in_probation']) fail('leave_after_probation');
      if ($lt === 'casual' && $d['days'] > $b['casual_max_at_once']) fail('casual_limit');
      // the balance of the year the leave falls in (a leave across New Year is checked against each year for its days)
      for ($yy = (int) substr($d['from'], 0, 4); $yy <= (int) substr($d['to'], 0, 4); $yy++) {
        $n = leaveDaysInYear($emp, $d, $yy); if ($n <= 0) continue;
        $by = $yy === (int) date('Y') ? $b : leaveBalance($emp, $yy);
        if (in_array($lt, ['annual', 'casual'], true) && $n > $by['remaining']) fail('not_enough_balance');
        if ($lt === 'casual' && $by['casual_used'] + $n > $by['casual_limit']) fail('casual_limit');
      }
      break;
    case 'overtime':
      // nobody asks for overtime: it is recorded automatically from attendance for people whose contract includes it (modules/overtime.php)
      fail('overtime_automatic');
    case 'advance':
      $d += ['amount' => (float) ($in['amount'] ?? 0), 'instalments' => (int) ($in['instalments'] ?? 1)];
      if ($d['amount'] <= 0) fail('bad_amount');
      if ($d['instalments'] < 1 || $d['instalments'] > 6) fail('bad_instalments');
      // up to one month's pay, and one open advance at a time
      $cap = (float) ($emp['basic'] ?? 0) + (float) ($emp['allowances'] ?? 0);
      if ($cap > 0 && $d['amount'] > $cap) fail('advance_cap:' . (int) $cap);
      if (val("SELECT COUNT(*) FROM requests WHERE employee_id = ? AND type = 'advance' AND status = 'pending'", [$emp['id']])) fail('advance_open');
      // an approved advance still being repaid also counts as open (from the advances ledger)
      foreach (advanceLedger((int) $emp['id']) as $a) if ($a['remaining'] > 0) fail('advance_open');
      break;
    case 'letter':
      $lt = (string) ($in['letter_type'] ?? ''); if (!in_array($lt, LETTER_TYPES, true)) fail('bad_letter_type');
      $d += ['letter_type' => $lt, 'addressed_to' => mb_substr(trim((string) ($in['addressed_to'] ?? '')), 0, 200)];
      break;
    case 'correction':
      $d += ['day' => $date('day'), 'check_in' => (string) ($in['check_in'] ?? ''), 'check_out' => (string) ($in['check_out'] ?? '')];
      foreach (['check_in', 'check_out'] as $k) if ($d[$k] !== '' && !preg_match('/^\d{2}:\d{2}$/', $d[$k])) fail('bad_time');
      if ($d['day'] > today()) fail('future_day');
      break;
    case 'expense':
      $d += ['day' => $date('day'), 'amount' => (float) ($in['amount'] ?? 0), 'category' => mb_substr((string) ($in['category'] ?? ''), 0, 60)];
      if ($d['amount'] <= 0 || $d['amount'] > 100000) fail('bad_amount');
      if ($d['day'] > today()) fail('future_day');
      if (daysBetween($d['day'], today()) > 60) fail('too_old');
      break;
    case 'wfh':
      $d += ['day' => $date('day')];
      // same window as a correction: not far back (it would wipe old absences), and only on a working day
      if (daysBetween($d['day'], today()) > 7) fail('too_old');
      if (daysBetween(today(), $d['day']) > 31) fail('too_far');
      if (!isWorkDay($d["day"], $emp)) fail("not_work_day");
      break;
    case 'early_leave':
      $d += ['day' => $date('day'), 'time' => (string) ($in['time'] ?? '')];
      if (!preg_match('/^\d{2}:\d{2}$/', $d['time'])) fail('bad_time');
      break;
    default: fail('bad_type');
  }
  // the same thing asked twice for the same day
  if (isset($d['day']) && in_array($type, ['correction', 'wfh', 'early_leave'], true)) {
    foreach (all("SELECT data FROM requests WHERE employee_id = ? AND type = ? AND status IN ('pending', 'approved')", [$emp['id'], $type]) as $x)
      if ((json_decode((string) $x['data'], true)['day'] ?? '') === $d['day']) fail('duplicate_request');
  }
  if ($d['reason'] === '' && in_array($type, ['leave', 'advance', 'correction', 'expense', 'early_leave'], true) && !in_array($d['leave_type'] ?? '', ['annual'], true)) fail('missing_reason');
  return $d;
}

/** Another leave (waiting or approved) already covers part of these days. */
function leaveOverlaps(int $empId, string $from, string $to): bool {
  foreach (all("SELECT data FROM requests WHERE employee_id = ? AND type = 'leave' AND status IN ('pending', 'approved')", [$empId]) as $x) {
    $o = json_decode((string) $x['data'], true) ?: [];
    if (($o['from'] ?? '9') <= $to && ($o['to'] ?? '0') >= $from) return true;
  }
  return false;
}

function createRequest(string $type, int $empId, array $data, ?int $by = null): int {
  $emp = employeeRow($empId);
  $chain = resolveChain($type, $data, $emp);
  $id = insert('requests', ['type' => $type, 'employee_id' => $empId, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'status' => 'pending', 'step' => 0,
    'chain' => json_encode($chain), 'created_at' => now(), 'updated_at' => now(), 'created_by' => $by, 'step_at' => now()]);
  insert('request_actions', ['request_id' => $id, 'actor_id' => $by, 'action' => 'created', 'note' => $data['reason'] ?? '', 'at' => now()]);
  notifyStep($id, $chain[0], $type, $emp);
  audit('request_created', $type . '#' . $id, ['employee' => $emp['code']]);
  return $id;
}
function notifyStep(int $id, string $step, string $type, array $emp): void {
  $title = tx('A request is waiting for you: ' . typeLabelEn($type) . ' · ' . nameEn($emp), 'طلب محتاج موافقتك: ' . typeLabelAr($type) . ' · ' . nameAr($emp));
  $body = $type === 'payroll'
    ? tx('Finance prepared the payroll. Open it, check what changed from last month, then approve or send it back with a note.', 'المالية جهزت المرتبات. افتحها وشوف إيه اللي اتغير عن الشهر اللي فات، وبعدين وافق أو رجعها بملاحظة.')
    : tx('Please have a look when you can; a quick answer helps your colleague plan.', 'بص عليه أول ما تقدر، الرد السريع بيساعد زميلك يخطط');
  if (str_starts_with($step, 'manager:')) notify((int) substr($step, 8), $title, $body, '#/approvals');
  else notifyRole($step, $title, $body, '#/approvals');
  notifyDelegates($step, (int) $emp['id'], $title, '#/approvals');
}
function typeLabelEn(string $t): string {
  return ['leave' => 'Leave', 'overtime' => 'Overtime', 'advance' => 'Salary advance', 'letter' => 'Letter', 'correction' => 'Attendance correction', 'expense' => 'Expense claim',
    'wfh' => 'Work from home', 'early_leave' => 'Early leave', 'probation' => 'Probation decision', 'deal' => 'Client deal approval', 'payroll' => 'Payroll approval'][$t] ?? $t;
}
function typeLabelAr(string $t): string {
  return ['leave' => 'إجازة', 'overtime' => 'وقت إضافي', 'advance' => 'سلفة', 'letter' => 'خطاب', 'correction' => 'تصحيح حضور', 'expense' => 'مصروفات',
    'wfh' => 'عمل من البيت', 'early_leave' => 'انصراف مبكر', 'probation' => 'قرار فترة الاختبار', 'deal' => 'موافقة على عرض عميل', 'payroll' => 'اعتماد المرتبات'][$t] ?? $t;
}

function a_requestCreate(): array {
  $u = requireUser();
  $type = str('type', 30);
  if (!in_array($type, REQUEST_TYPES, true) || in_array($type, ['probation', 'deal', 'payroll'], true)) fail('bad_type');
  $raw = arg('data', []); if (is_string($raw)) $raw = json_decode($raw, true) ?: []; // sent as a form when files are attached
  $data = validateRequest($type, (array) $raw, $u);
  $files = requestUploads(); // checked before anything is saved
  if (!$files && requestNeedsFile($type, $data)) fail($type === 'expense' ? 'receipt_required' : 'sick_note_required');
  $id = createRequest($type, (int) $u['id'], $data, (int) $u['id']);
  requestFilesSave($id, $files, (int) $u['id']);
  return ['id' => $id];
}

function a_requests(): array {
  $u = requireUser();
  $rows = all("SELECT * FROM requests WHERE employee_id = ? AND type != 'probation' ORDER BY id DESC LIMIT 100", [$u['id']]);
  foreach ($rows as &$r) {
    if ($r['status'] === 'pending') { $r['waiting_on'] = waitingOn($r); $r['waiting_since'] = $r['step_at'] ?: $r['updated_at']; }
    $r['data'] = json_decode($r['data'], true); $r['chain'] = json_decode($r['chain'], true); $r['actions'] = all('SELECT a.*, ' . nmSql('e') . ' AS actor FROM request_actions a LEFT JOIN employees e ON e.id = a.actor_id WHERE a.request_id = ? ORDER BY a.id', [$r['id']]);
    $r['files'] = requestFilesOf((int) $r['id']);
  }
  return ['requests' => $rows, 'balance' => leaveBalance($u)];
}

function a_inbox(): array {
  $u = requireUser();
  $rows = inboxFor($u);
  foreach ($rows as &$r) {
    $r['actions'] = all('SELECT a.*, ' . nmSql('e') . ' AS actor FROM request_actions a LEFT JOIN employees e ON e.id = a.actor_id WHERE a.request_id = ? ORDER BY a.id', [$r['id']]);
    if ($r['type'] === 'leave') { $emp = employeeRow((int) $r['employee_id']); $r['balance'] = leaveBalance($emp); }
    $r['files'] = requestFilesOf((int) $r['id']); $r['waiting_since'] = $r['step_at'] ?: $r['updated_at'];
    if (!empty($r['via']['on_behalf'])) $r['on_behalf'] = one('SELECT id, name, name_ar FROM employees WHERE id = ?', [$r['via']['on_behalf']]);
    if ($r['type'] === 'probation') $r['employee'] = publicEmployee(employeeRow((int) $r['employee_id']), $u);
  }
  $done = all('SELECT r.id, r.type, r.status, r.updated_at, e.name, e.name_ar, a.action FROM request_actions a JOIN requests r ON r.id = a.request_id JOIN employees e ON e.id = r.employee_id
    WHERE a.actor_id = ? AND a.action IN (\'approved\',\'rejected\') ORDER BY a.id DESC LIMIT 15', [$u['id']]);
  return ['inbox' => $rows, 'recent' => $done];
}

function a_requestAct(): array {
  $u = requireUser();
  $r = one('SELECT * FROM requests WHERE id = ?', [(int) arg('id')]); if (!$r) fail('not_found', 404);
  need($r['status'] === 'pending', 'wrong_status', 409);
  $chain = json_decode($r['chain'], true);
  $how = requestActor($r, $u); // the approver, their delegate, or someone it was escalated to
  $byCeo = ceoFinal($u, $r['type']); // the CEO's approval is final whichever step it lands on
  need(($how || $byCeo) && ($r['employee_id'] != $u['id']));
  $action = arg('action') === 'reject' ? 'rejected' : 'approved';
  $note = str('note', 1000);
  $data = json_decode($r['data'], true);
  if ($r['type'] === 'probation' && $r['step'] == 0 && $action === 'approved') {
    $dec = str('decision', 20); if (!in_array($dec, ['confirm', 'end'], true)) fail('missing_decision');
    $data['decision'] = $dec; $data['manager_note'] = $note;
  }
  if ($action === 'rejected' && $note === '') fail('missing_reason');
  // automatic overtime: the approver confirms the recorded hours or reduces them (never more than was recorded)
  if ($r['type'] === 'overtime' && $action === 'approved' && arg('hours') !== null && arg('hours') !== '') {
    $h = arg('hours'); if (!is_numeric($h)) fail('bad_hours');
    $step = max(1, (int) overtimeCfg()['step_minutes']);
    $h = floor((float) $h * 60 / $step) * $step / 60;
    if ($h <= 0) fail('overtime_reduce_zero');
    if ($h > (float) $data['hours']) fail('overtime_not_more');
    if ($h < (float) $data['hours']) { $data['reduced_from'] = $data['reduced_from'] ?? (float) $data['hours']; $data['hours'] = round($h, 2); $data['reduced_by'] = (int) $u['id'];
      if ($note === '') $note = tx('Confirmed ' . $data['hours'] . ' h of the ' . $data['reduced_from'] . ' h recorded', 'اتأكد ' . $data['hours'] . ' ساعة من ' . $data['reduced_from'] . ' ساعة اتسجلت'); }
  }
  insert('request_actions', ['request_id' => $r['id'], 'actor_id' => $u['id'], 'action' => $action, 'note' => $note, 'at' => now(), 'on_behalf' => $how['on_behalf'] ?? null]);
  if (!empty($how['on_behalf']) || !empty($how['escalated'])) audit('request_acted_for', $r['type'] . '#' . $r['id'], ['action' => $action, 'on_behalf' => $how['on_behalf'] ?? null, 'escalated' => !empty($how['escalated']), 'step' => $how['step']]);
  $emp = employeeRow((int) $r['employee_id']);
  if ($action === 'rejected') {
    update('requests', (int) $r['id'], ['status' => 'rejected', 'updated_at' => now(), 'data' => json_encode($data, JSON_UNESCAPED_UNICODE)]);
    if ($r['type'] !== 'probation') notify((int) $r['employee_id'], tx('Your request was not approved: ' . typeLabelEn($r['type']), 'طلبك اترفض: ' . typeLabelAr($r['type'])), $note, '#/requests', 'request');
    audit('request_rejected', $r['type'] . '#' . $r['id']);
    if ($r['type'] === 'deal') dealDecided($r, 'rejected');
    if ($r['type'] === 'payroll') payrollDecided($r, 'rejected');
    return ['status' => 'rejected'];
  }
  $next = $byCeo ? count($chain) : (int) $r['step'] + 1; // the CEO's approval is final
  if ($next < count($chain)) {
    update('requests', (int) $r['id'], ['step' => $next, 'updated_at' => now(), 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'step_at' => now(), 'esc' => null, 'esc_level' => 0, 'reminded_step' => null]);
    notifyStep((int) $r['id'], $chain[$next], $r['type'], $emp);
    audit('request_step_approved', $r['type'] . '#' . $r['id']);
    return ['status' => 'pending'];
  }
  update('requests', (int) $r['id'], ['status' => 'approved', 'step' => $next, 'updated_at' => now(), 'data' => json_encode($data, JSON_UNESCAPED_UNICODE)]);
  audit('request_approved', $r['type'] . '#' . $r['id']);
  applyRequest($r['type'], $data, $emp, (int) $r['id']);
  // the payroll and probation steps send their own notices; a leave approval says which days
  $okBody = $r['type'] === 'overtime' && !empty($data['auto']) ? tx($data['hours'] . ' h on ' . $data['day'] . (isset($data['reduced_from']) ? ' (recorded ' . $data['reduced_from'] . ' h)' : '') . '. It will be in your pay.', $data['hours'] . ' ساعة يوم ' . $data['day'] . (isset($data['reduced_from']) ? ' (اتسجل ' . $data['reduced_from'] . ' ساعة)' : '') . '. هتبقى في مرتبك.')
    : ($r['type'] === 'leave' && !empty($data['from']) ? tx('From ' . $data['from'] . ' to ' . ($data['to'] ?? $data['from']) . '. Enjoy your time off.', 'من ' . $data['from'] . ' لحد ' . ($data['to'] ?? $data['from']) . '. استمتع بوقتك.') : '');
  if (!in_array($r['type'], ['probation', 'payroll'], true)) notify((int) $r['employee_id'], tx('Good news: your request was approved: ' . typeLabelEn($r['type']), 'خبر حلو: طلبك اتوافق عليه: ' . typeLabelAr($r['type'])), $okBody, '#/requests', 'request');
  return ['status' => 'approved'];
}

function applyRequest(string $type, array $d, array $emp, int $reqId): void {
  switch ($type) {
    case 'letter':
      issueDocument('letter_' . $d['letter_type'], (int) $emp['id'], ['addressed_to' => $d['addressed_to'] ?: 'لمن يهمه الأمر'], $reqId);
      break;
    case 'correction':
      $row = one('SELECT * FROM attendance WHERE employee_id = ? AND day = ?', [$emp['id'], $d['day']]);
      $set = ['source' => 'correction', 'note' => 'تصحيح معتمد #' . $reqId];
      if ($d['check_in']) { $set['check_in'] = $d['day'] . ' ' . $d['check_in'] . ':00'; $set['late_minutes'] = lateMinutes($emp, $d['day'], $set['check_in']); }
      if ($d['check_out']) $set['check_out'] = $d['day'] . ' ' . $d['check_out'] . ':00';
      if ($row) update('attendance', (int) $row['id'], $set); else insert('attendance', $set + ['employee_id' => $emp['id'], 'day' => $d['day']]);
      syncAutoOvertime($emp, $d['day'], 'correction'); // the automatic overtime of that day follows the corrected times while it still waits
      break;
    case 'wfh':
      if (!val('SELECT COUNT(*) FROM attendance WHERE employee_id = ? AND day = ?', [$emp['id'], $d['day']])) insert('attendance', ['employee_id' => $emp['id'], 'day' => $d['day'], 'source' => 'wfh', 'flags' => 'wfh', 'note' => 'عمل من البيت #' . $reqId]);
      break;
    case 'deal':
      dealDecided(['data' => json_encode($d)], 'approved');
      break;
    case 'payroll':
      payrollDecided(['data' => json_encode($d)], 'approved');
      break;
    case 'probation':
      if (($d['decision'] ?? '') === 'confirm') {
        // confirmed at once by the approval chain; the letter is the paperwork that follows
        if ($emp['status'] === 'probation') { update('employees', (int) $emp['id'], ['status' => 'active']); audit('probation_confirmed', $emp['code'], ['request' => $reqId]); }
        issueDocument('probation_confirmation', (int) $emp['id'], [], $reqId);
        notifyRole('hr', tx('Print the confirmation letter for ' . nameEn($emp) . ' and upload the signed copy', 'اطبع خطاب تثبيت ' . nameAr($emp) . ' وارفع النسخة الموقعة'), '', '#/people/' . $emp['id']);
      } else {
        // decided after probation_end: the last day cannot be in the past
        $last = max(today(), (string) ($emp['probation_end'] ?: today()));
        if (!val("SELECT COUNT(*) FROM checklists WHERE employee_id = ? AND kind = 'offboarding'", [$emp['id']])) createChecklist('offboarding', (int) $emp['id'], $last);
        update('employees', (int) $emp['id'], ['left_at' => $last] + ($last <= today() ? ['status' => 'left'] : []));
        notifyRole('hr', tx('Ending during probation: ' . nameEn($emp), 'إنهاء خلال فترة الاختبار: ' . nameAr($emp)), tx('Last day ' . $last, 'آخر يوم ' . $last), '#/people/' . $emp['id']);
      }
      break;
  }
}

function a_requestCancel(): array {
  $u = requireUser();
  $r = one('SELECT * FROM requests WHERE id = ? AND employee_id = ?', [(int) arg('id'), $u['id']]); if (!$r) fail('not_found', 404);
  // approved leave that has not started yet can be called off too (plans change); the approvers are told
  $d = json_decode((string) $r['data'], true) ?: [];
  $futureLeave = $r['status'] === 'approved' && $r['type'] === 'leave' && ($d['from'] ?? '') > today();
  need($r['status'] === 'pending' || $futureLeave, 'wrong_status', 409);
  if ($r['type'] === 'overtime' && !empty($d['auto'])) fail('overtime_automatic'); // recorded from attendance: an attendance correction changes it
  update('requests', (int) $r['id'], ['status' => 'cancelled', 'updated_at' => now()]);
  insert('request_actions', ['request_id' => $r['id'], 'actor_id' => $u['id'], 'action' => 'cancelled', 'note' => '', 'at' => now()]);
  if ($futureLeave) {
    $who = $u['name_ar'] ?: $u['name'];
    if (!empty($u['manager_id'])) notify((int) $u['manager_id'], tx(nameEn($u) . ' cancelled their leave', $who . ' لغى إجازته'), tx(($d['from'] ?? '') . ' → ' . ($d['to'] ?? '') . '. The days went back to their balance.', ($d['from'] ?? '') . ' → ' . ($d['to'] ?? '') . '. الرصيد رجعله.'), '#/requests/' . $r['id']);
    notifyRole('hr', tx(nameEn($u) . ' cancelled an approved leave', $who . ' لغى إجازة معتمدة'), ($d['from'] ?? '') . ' → ' . ($d['to'] ?? ''), '#/requests/' . $r['id']);
  }
  if ($r['type'] === 'deal') dealDecided($r, 'cancelled');
  if ($r['type'] === 'payroll') payrollDecided($r, 'cancelled');
  return [];
}

/** 30 days before probation ends, open a decision request for the manager. */
function probationAlerts(): void {
  $days = (int) (setting('probation')['alert_days_before'] ?? 30);
  $cut = date('Y-m-d', strtotime("+$days days"));
  foreach (all("SELECT * FROM employees WHERE status = 'probation' AND probation_end IS NOT NULL AND probation_end <= ? AND left_at IS NULL", [$cut]) as $e) {
    if (val("SELECT COUNT(*) FROM requests WHERE employee_id = ? AND type = 'probation' AND status IN ('pending','approved')", [$e['id']])) continue;
    createRequest('probation', (int) $e['id'], ['end' => $e['probation_end'], 'reason' => 'فترة الاختبار بتخلص ' . $e['probation_end']], null);
  }
}
