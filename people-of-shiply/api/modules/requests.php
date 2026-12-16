<?php
// One approval engine for every request type, leave balances, probation decisions
declare(strict_types=1);

const REQUEST_TYPES = ['leave', 'overtime', 'advance', 'letter', 'correction', 'expense', 'wfh', 'early_leave', 'probation', 'deal', 'payroll'];
const LEAVE_TYPES = ['annual', 'casual', 'sick', 'unpaid', 'emergency', 'marriage', 'bereavement', 'hajj', 'exams', 'childbirth'];
const LETTER_TYPES = ['salary_certificate', 'experience', 'to_whom', 'embassy', 'insurance_statement'];

/** A working day for this person: their schedule's weekend (ground staff work Saturdays), public holidays off. */
function isWorkDay(string $day, ?array $e = null): bool {
  $weekend = $e ? (scheduleOf($e)['weekend'] ?? [5, 6]) : (setting('attendance')['weekend'] ?? [5, 6]);
  if (in_array((int) date('w', strtotime($day)), $weekend, true)) return false;
  return !val('SELECT COUNT(*) FROM holidays WHERE day = ?', [$day]);
}
function workDays(string $from, string $to, ?array $e = null): int {
  $n = 0; for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime("$d +1 day"))) if (isWorkDay($d, $e)) $n++;
  return $n;
}

function leaveBalance(array $e): array {
  $r = setting('leave');
  $hire = $e['hire_date'] ?: today();
  $months = (int) floor(daysBetween($hire, today()) / 30.44);
  $age = $e['birth_date'] ? (int) floor(daysBetween($e['birth_date'], today()) / 365.25) : 0;
  // company rule: a fixed number of days once probation is over; the legal floors (disability, 10 years or age 50) still apply
  $base = (float) ($r['annual_days'] ?? 21);
  if (!empty($r['after_probation']) && $e['status'] === 'probation') $ent = 0;
  elseif ($e['disability']) $ent = max($base, (float) $r['disability_days']);
  elseif ($months >= 12 * $r['senior_years'] || $age >= $r['senior_age']) $ent = max($base, (float) $r['senior_days']);
  else $ent = $base;
  $y = date('Y');
  $sum = function (string $status, array $types) use ($e, $y): float {
    $t = 0.0;
    foreach (all("SELECT data FROM requests WHERE employee_id = ? AND type = 'leave' AND status = ?", [$e['id'], $status]) as $q) {
      $d = json_decode($q['data'], true);
      if (in_array($d['leave_type'] ?? '', $types, true) && substr($d['from'] ?? '', 0, 4) === $y) $t += (float) ($d['days'] ?? 0);
    }
    return $t;
  };
  $used = $sum('approved', ['annual', 'casual']); $pending = $sum('pending', ['annual', 'casual']);
  $casualUsed = $sum('approved', ['casual']);
  $carried = (float) ($e['carried_leave'] ?? 0);
  return ['entitlement' => $ent, 'carried' => $carried, 'used' => $used, 'pending' => $pending, 'remaining' => $ent + $carried - $used - $pending,
    'casual_used' => $casualUsed, 'casual_limit' => $r['casual_days'], 'casual_max_at_once' => $r['casual_max_at_once'], 'months_of_service' => $months,
    'in_probation' => $e['status'] === 'probation' && !empty($r['after_probation']), 'probation_end' => $e['probation_end'], 'notice_days' => (int) ($r['notice_days'] ?? 0),
    'sick_used' => $sum('approved', ['sick'])];
}
function a_leaveBalance(): array {
  $u = requireUser();
  $e = arg('id') ? employeeRow((int) arg('id')) : $u; need(canSeeEmployee($u, $e));
  return ['balance' => leaveBalance($e)];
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
      if (in_array($lt, ['annual', 'casual'], true) && $d['days'] > $b['remaining']) fail('not_enough_balance');
      if ($lt === 'casual' && ($d['days'] > $b['casual_max_at_once'] || $b['casual_used'] + $d['days'] > $b['casual_limit'])) fail('casual_limit');
      break;
    case 'overtime':
      $d += ['day' => $date('day'), 'hours' => (float) ($in['hours'] ?? 0), 'night' => !empty($in['night'])];
      if ($d['hours'] < 0.5 || $d['hours'] > 4) fail('bad_hours');
      // overtime is agreed before it is worked; a few days' grace for forgetting to file it
      if (daysBetween($d['day'], today()) > 3) fail('too_old');
      if (daysBetween(today(), $d['day']) > 31) fail('too_far');
      break;
    case 'advance':
      $d += ['amount' => (float) ($in['amount'] ?? 0), 'instalments' => (int) ($in['instalments'] ?? 1)];
      if ($d['amount'] <= 0) fail('bad_amount');
      if ($d['instalments'] < 1 || $d['instalments'] > 6) fail('bad_instalments');
      // up to one month's pay, and one open advance at a time
      $cap = (float) ($emp['basic'] ?? 0) + (float) ($emp['allowances'] ?? 0);
      if ($cap > 0 && $d['amount'] > $cap) fail('advance_cap:' . (int) $cap);
      if (val("SELECT COUNT(*) FROM requests WHERE employee_id = ? AND type = 'advance' AND status = 'pending'", [$emp['id']])) fail('advance_open');
      // an approved advance still being repaid also counts as open
      foreach (all("SELECT data, updated_at FROM requests WHERE employee_id = ? AND type = 'advance' AND status = 'approved'", [$emp['id']]) as $ar) {
        $ad = json_decode((string) $ar['data'], true) ?: [];
        $lastMonth = date('Y-m', strtotime(substr((string) $ar['updated_at'], 0, 7) . '-01 +' . max(1, (int) ($ad['instalments'] ?? 1)) . ' month'));
        if ($lastMonth >= date('Y-m')) fail('advance_open');
      }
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
  if (isset($d['day']) && in_array($type, ['overtime', 'correction', 'wfh', 'early_leave'], true)) {
    foreach (all("SELECT data FROM requests WHERE employee_id = ? AND type = ? AND status IN ('pending', 'approved')", [$emp['id'], $type]) as $x)
      if ((json_decode((string) $x['data'], true)['day'] ?? '') === $d['day']) fail('duplicate_request');
  }
  if ($d['reason'] === '' && in_array($type, ['leave', 'overtime', 'advance', 'correction', 'expense', 'early_leave'], true) && !in_array($d['leave_type'] ?? '', ['annual'], true)) fail('missing_reason');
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
  $title = 'طلب محتاج موافقتك: ' . typeLabelAr($type) . ' · ' . ($emp['name_ar'] ?: $emp['name']);
  if (str_starts_with($step, 'manager:')) notify((int) substr($step, 8), $title, '', '#/approvals');
  else notifyRole($step, $title, '', '#/approvals');
  notifyDelegates($step, (int) $emp['id'], $title, '#/approvals');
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
    $r['data'] = json_decode($r['data'], true); $r['chain'] = json_decode($r['chain'], true); $r['actions'] = all('SELECT a.*, COALESCE(e.name_ar, e.name) AS actor FROM request_actions a LEFT JOIN employees e ON e.id = a.actor_id WHERE a.request_id = ? ORDER BY a.id', [$r['id']]);
    $r['files'] = requestFilesOf((int) $r['id']);
  }
  return ['requests' => $rows, 'balance' => leaveBalance($u)];
}

function a_inbox(): array {
  $u = requireUser();
  $rows = inboxFor($u);
  foreach ($rows as &$r) {
    $r['actions'] = all('SELECT a.*, COALESCE(e.name_ar, e.name) AS actor FROM request_actions a LEFT JOIN employees e ON e.id = a.actor_id WHERE a.request_id = ? ORDER BY a.id', [$r['id']]);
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
  insert('request_actions', ['request_id' => $r['id'], 'actor_id' => $u['id'], 'action' => $action, 'note' => $note, 'at' => now(), 'on_behalf' => $how['on_behalf'] ?? null]);
  if (!empty($how['on_behalf']) || !empty($how['escalated'])) audit('request_acted_for', $r['type'] . '#' . $r['id'], ['action' => $action, 'on_behalf' => $how['on_behalf'] ?? null, 'escalated' => !empty($how['escalated']), 'step' => $how['step']]);
  $emp = employeeRow((int) $r['employee_id']);
  if ($action === 'rejected') {
    update('requests', (int) $r['id'], ['status' => 'rejected', 'updated_at' => now(), 'data' => json_encode($data, JSON_UNESCAPED_UNICODE)]);
    if ($r['type'] !== 'probation') notify((int) $r['employee_id'], 'طلبك اترفض: ' . typeLabelAr($r['type']), $note, '#/requests');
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
  if ($r['type'] !== 'probation') notify((int) $r['employee_id'], 'طلبك اتوافق عليه: ' . typeLabelAr($r['type']), '', '#/requests');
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
        issueDocument('probation_confirmation', (int) $emp['id'], [], $reqId);
        notifyRole('hr', 'اطبع خطاب تثبيت ' . ($emp['name_ar'] ?: $emp['name']) . ' وارفع النسخة الموقعة', '', '#/people/' . $emp['id']);
      } else {
        $last = $emp['probation_end'] ?: today();
        if (!val("SELECT COUNT(*) FROM checklists WHERE employee_id = ? AND kind = 'offboarding'", [$emp['id']])) createChecklist('offboarding', (int) $emp['id'], $last);
        update('employees', (int) $emp['id'], ['left_at' => $last]);
        notifyRole('hr', 'إنهاء خلال فترة الاختبار: ' . ($emp['name_ar'] ?: $emp['name']), 'آخر يوم ' . $last, '#/people/' . $emp['id']);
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
  update('requests', (int) $r['id'], ['status' => 'cancelled', 'updated_at' => now()]);
  insert('request_actions', ['request_id' => $r['id'], 'actor_id' => $u['id'], 'action' => 'cancelled', 'note' => '', 'at' => now()]);
  if ($futureLeave) {
    $who = $u['name_ar'] ?: $u['name'];
    if (!empty($u['manager_id'])) notify((int) $u['manager_id'], $who . ' لغى إجازته', ($d['from'] ?? '') . ' → ' . ($d['to'] ?? '') . '. الرصيد رجعله.', '#/requests/' . $r['id']);
    notifyRole('hr', $who . ' لغى إجازة معتمدة', ($d['from'] ?? '') . ' → ' . ($d['to'] ?? ''), '#/requests/' . $r['id']);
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
