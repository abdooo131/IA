<?php
// People of Shiply: reports. One page with a tab per subject (people, attendance, leave and requests, pay, sales, discipline, hiring).
// Each tab is shown only to the people allowed to see it, and every tab can be downloaded as CSV.
// Pay numbers live on the Pay tab only (CEO and finance); no other tab reads a salary, a deduction or a penalty amount.
declare(strict_types=1);

const RP_TABS = ['people', 'attendance', 'requests', 'pay', 'sales', 'discipline', 'hiring'];

/** What this person may see on a tab: false = nothing, 'all' = the whole company, 'team' = people under them, 'own' = their own numbers. */
function rp_scope(array $u, string $tab) {
  switch ($tab) {
    case 'people': case 'requests': case 'discipline': return hasRole($u, 'ceo', 'hr') ? 'all' : false;
    case 'attendance': return hasRoleOr($u, 'attendance.all', 'ceo', 'hr') ? 'all' : (isManager($u) ? 'team' : false);
    case 'pay': return hasRole($u, 'ceo', 'finance') ? 'all' : false;   // never anyone else, whatever the role settings say
    case 'sales': return hasRoleOr($u, 'crm.all', 'ceo', 'sales_manager') ? 'all' : (hasRoleOr($u, 'crm.use', 'sales') ? 'own' : false);
    case 'hiring': // a hiring manager sees their own openings only
      if (hasRole($u, 'ceo', 'hr')) return 'all';
      try { return val('SELECT COUNT(*) FROM job_openings WHERE hiring_manager_id = ?', [$u['id']]) ? 'own' : false; } catch (Throwable $e) { return false; }
  }
  return false;
}
function rp_tabsFor(array $u): array {
  $o = [];
  foreach (RP_TABS as $t) { $s = rp_scope($u, $t); if ($s) $o[] = ['key' => $t, 'scope' => $s]; }
  return $o;
}

/** The period asked for: ?month=YYYY-MM, or ?from=YYYY-MM-DD&to=YYYY-MM-DD. Defaults to this month. */
/** The grade filter of the people and attendance tabs: a grade code, 'none' (no grade yet) or '' (everyone). */
function rp_grade(): string {
  $g = strtoupper(str('grade', 8)); if ($g === '') return '';
  if ($g === 'NONE') return 'none';
  return in_array($g, array_column(setting('levels') ?? [], 'code'), true) ? $g : '';
}
function rp_gradeMatch(array $e, string $grade): bool { return $grade === 'none' ? (string) ($e['level'] ?? '') === '' : (string) ($e['level'] ?? '') === $grade; }
function rp_range(): array {
  $ok = fn($d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && date('Y-m-d', strtotime($d)) === $d;
  $m = (string) arg('month', '');
  if (preg_match('/^\d{4}-\d{2}$/', $m) && $ok("$m-01")) { $from = "$m-01"; $to = date('Y-m-t', strtotime($from)); }
  else {
    $from = (string) arg('from', ''); $to = (string) arg('to', '');
    if (!$ok($from) || !$ok($to)) { $from = date('Y-m-01'); $to = date('Y-m-t'); }
  }
  if ($to < $from) fail('bad_range');
  if (daysBetween($from, $to) > 366) fail('range_too_long');
  return [$from, $to];
}
/** Every month (YYYY-MM) touched by the period. */
function rp_months(string $from, string $to): array {
  $o = []; $m = substr($from, 0, 7); $end = substr($to, 0, 7); $g = 0;
  while ($m <= $end && $g++ < 40) { $o[] = $m; $m = date('Y-m', strtotime("$m-01 +1 month")); }
  return $o;
}
/** Everyone under this person in the line (direct and indirect reports), not the person themselves. */
function rp_teamIds(array $u): array {
  $ids = []; $front = [(int) $u['id']]; $g = 0;
  while ($front && $g++ < 20) {
    $rows = all('SELECT id FROM employees WHERE manager_id IN (' . implode(',', array_map('intval', $front)) . ')');
    $front = [];
    foreach ($rows as $r) { $id = (int) $r['id']; if ($id !== (int) $u['id'] && !isset($ids[$id])) { $ids[$id] = true; $front[] = $id; } }
  }
  return array_keys($ids);
}
function rp_person(array $e): array { return ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar']]; }
/** Was this person on the payroll list at some point in the period (hired by the end, not gone before the start). */
function rp_employedIn(array $e, string $from, string $to): bool {
  if (empty($e['hire_date']) || $e['hire_date'] > $to) return false;
  if (!empty($e['left_at'])) return $e['left_at'] >= $from;
  return $e['status'] !== 'left';
}

/* ================= 1. people ================= */
function rp_people(string $from, string $to): array {
  // only the columns a people report needs: never basic, allowances, insured wage, bank account or plan
  $emps = all('SELECT e.id, e.code, e.name, e.name_ar, e.title, e.level, e.status, e.department_id, e.hire_date, e.left_at, e.probation_end, e.contract_signed,
    d.name AS dept, d.name_ar AS dept_ar FROM employees e LEFT JOIN departments d ON d.id = e.department_id WHERE e.role != \'legal\' ORDER BY e.code');
  $grade = rp_grade();
  $byGrade = [];
  foreach ($emps as $e) { // headcount by grade at the end of the period (before the grade filter, so the whole scale shows)
    if (empty($e['hire_date']) || $e['hire_date'] > $to || (!empty($e['left_at']) ? $e['left_at'] <= $to : $e['status'] === 'left')) continue;
    $g = (string) ($e['level'] ?? ''); $byGrade[$g] = ($byGrade[$g] ?? 0) + 1;
  }
  if ($grade !== '') $emps = array_values(array_filter($emps, fn($e) => rp_gradeMatch($e, $grade)));
  $depts = []; $statuses = [];
  foreach ($emps as $e) {
    // in the company at the end of the period
    if (empty($e['hire_date']) || $e['hire_date'] > $to) continue;
    if (!empty($e['left_at']) ? $e['left_at'] <= $to : $e['status'] === 'left') continue;
    $k = (string) ($e['department_id'] ?? 0);
    $depts[$k] ??= ['department' => $e['dept'], 'department_ar' => $e['dept_ar'], 'total' => 0, 'by_status' => []];
    $depts[$k]['total']++; $depts[$k]['by_status'][$e['status']] = ($depts[$k]['by_status'][$e['status']] ?? 0) + 1;
    $statuses[$e['status']] = true;
  }
  $depts = array_values($depts); usort($depts, fn($a, $b) => $b['total'] <=> $a['total']);
  $grades = [];
  foreach (setting('levels') ?? [] as $l) $grades[] = ['grade' => $l['code'], 'title' => $l['title'], 'title_ar' => $l['title_ar'], 'count' => $byGrade[$l['code']] ?? 0];
  if (!empty($byGrade[''])) $grades[] = ['grade' => '', 'title' => 'No grade yet', 'title_ar' => 'من غير درجة', 'count' => $byGrade['']];
  $row = fn($e, $extra = []) => rp_person($e) + ['title' => $e['title'], 'grade' => $e['level'], 'department' => $e['dept'], 'department_ar' => $e['dept_ar']] + $extra;
  $joiners = []; $leavers = []; $probation = []; $unsigned = [];
  foreach ($emps as $e) {
    if (!empty($e['hire_date']) && $e['hire_date'] >= $from && $e['hire_date'] <= $to) $joiners[] = $row($e, ['date' => $e['hire_date']]);
    if (!empty($e['left_at']) && $e['left_at'] >= $from && $e['left_at'] <= $to) $leavers[] = $row($e, ['date' => $e['left_at']]);
    $present = $e['status'] !== 'left' && (empty($e['left_at']) || $e['left_at'] >= today());
    if ($present && $e['status'] === 'probation') $probation[] = $row($e, ['hire_date' => $e['hire_date'], 'probation_end' => $e['probation_end'],
      'days_left' => $e['probation_end'] ? daysBetween(today(), $e['probation_end']) : null]);
    if ($present && !(int) $e['contract_signed']) $unsigned[] = $row($e, ['hire_date' => $e['hire_date']]);
  }
  usort($probation, fn($a, $b) => strcmp((string) $a['probation_end'], (string) $b['probation_end']));
  $docs = all("SELECT d.id, d.number, d.title, d.tkey, d.status, d.issued_at, d.uploaded_at, e.id AS eid, e.code, e.name, e.name_ar FROM documents d JOIN employees e ON e.id = d.employee_id
    WHERE d.status IN ('waiting', 'uploaded', 'rejected') AND e.status != 'left' ORDER BY d.issued_at");
  $docs = array_map(fn($d) => ['id' => (int) $d['id'], 'number' => $d['number'], 'title' => $d['title'], 'tkey' => $d['tkey'], 'status' => $d['status'], 'issued_at' => $d['issued_at'],
    'days' => $d['issued_at'] ? max(0, daysBetween(substr($d['issued_at'], 0, 10), today())) : null,
    'employee' => ['id' => (int) $d['eid'], 'code' => $d['code'], 'name' => $d['name'], 'name_ar' => $d['name_ar']]], $docs);
  // personal papers file (scan uploaded and checked, hard copy received and numbered by HR, dates that expire)
  $papers = null;
  if (function_exists('papersOf') && function_exists('papersSummary')) {
    $papers = [];
    foreach (all("SELECT * FROM employees WHERE status != 'left' AND role != 'legal' ORDER BY code") as $e) {
      $list = papersOf($e); $s = papersSummary($list);
      $soon = count(array_filter($list, fn($x) => !empty($x['expires_soon'])));
      $notReceived = $s['total'] - $s['received'];
      if (!$s['to_upload'] && !$s['waiting'] && !$notReceived && !$s['expired'] && !$soon) continue;
      $papers[] = rp_person($e) + ['total' => $s['total'], 'to_upload' => $s['to_upload'], 'waiting' => $s['waiting'], 'not_received' => $notReceived,
        'expired' => $s['expired'], 'expires_soon' => $soon,
        'missing' => array_values(array_map(fn($x) => ['key' => $x['key'], 'label' => $x['label'], 'label_ar' => $x['label_ar']], array_filter($list, fn($x) => in_array($x['scan'], ['missing', 'rejected'], true))))];
    }
  }
  return ['headcount' => array_sum(array_column($depts, 'total')), 'departments' => $depts, 'grades' => $grades, 'grade' => $grade, 'statuses' => array_keys($statuses),
    'joiners' => $joiners, 'leavers' => $leavers, 'probation' => $probation, 'unsigned' => $unsigned, 'documents' => $docs, 'papers' => $papers];
}

/* ================= 2. attendance ================= */
function rp_attendance(array $u, string $scope, string $from, string $to): array {
  $tiers = penalties()['late_tiers'];
  $tierOf = function (int $min) use ($tiers): int { foreach ($tiers as $i => $t) if ($t[0] === null || $min <= (int) $t[0]) return $i; return count($tiers) - 1; };
  $team = $scope === 'team' ? array_flip(rp_teamIds($u)) : null;
  $emps = all("SELECT id, code, name, name_ar, level, department_id, status, hire_date, left_at, track_attendance FROM employees WHERE (role NOT IN ('admin','legal') OR role IS NULL) ORDER BY code");
  $grade = rp_grade(); if ($grade !== '') $emps = array_values(array_filter($emps, fn($e) => rp_gradeMatch($e, $grade)));
  $deptNames = []; foreach (all('SELECT id, name, name_ar FROM departments') as $d) $deptNames[(int) $d['id']] = $d;
  // no show cases are the formal record (opened once the work rules are published); cancelled or dropped ones do not count
  $noShow = [];
  foreach (all("SELECT employee_id, ref, created_at, decision, appeal_decision FROM cases WHERE kind = 'no_show'") as $c) {
    if ($c['decision'] === 'no_action' || $c['appeal_decision'] === 'cancelled') continue;
    $day = preg_match('/^noshow:\d+:(\d{4}-\d{2}-\d{2})$/', (string) $c['ref'], $m) ? $m[1] : substr((string) $c['created_at'], 0, 10);
    if ($day >= $from && $day <= $to) $noShow[(int) $c['employee_id']] = ($noShow[(int) $c['employee_id']] ?? 0) + 1;
  }
  $rows = []; $tot = ['people' => 0, 'due' => 0, 'present' => 0, 'late' => 0, 'late_tiers' => array_fill(0, count($tiers), 0), 'absent' => 0, 'no_show' => 0, 'leave' => 0, 'missing_out' => 0];
  foreach ($emps as $e) {
    if ($team !== null && !isset($team[(int) $e['id']])) continue;
    if (!rp_employedIn($e, $from, $to)) continue;
    $end = !empty($e['left_at']) ? min($to, $e['left_at']) : $to;
    $r = ['present' => 0, 'late' => 0, 'late_tiers' => array_fill(0, count($tiers), 0), 'absent' => 0, 'leave' => 0, 'leave_types' => [], 'missing_out' => 0, 'untracked' => 0];
    foreach (rp_months($from, $end) as $m) {
      foreach (attSummary((int) $e['id'], $m)['days'] as $d) {
        if ($d['day'] < $from || $d['day'] > $end) continue;
        switch ($d['state']) {
          case 'present': $r['present']++; break;
          case 'late': $r['late']++; $r['late_tiers'][$tierOf((int) $d['late_minutes'])]++; break;
          case 'absent': $r['absent']++; break;
          case 'leave': $r['leave']++; $lt = (string) $d['leave_type']; $r['leave_types'][$lt] = ($r['leave_types'][$lt] ?? 0) + 1; break;
          case 'untracked': $r['untracked']++; break;
        }
        if ($d['check_in'] && !$d['check_out'] && $d['day'] < today()) $r['missing_out']++;
      }
    }
    $due = $r['present'] + $r['late'] + $r['absent'] + $r['leave'];
    $dep = $deptNames[(int) $e['department_id']] ?? null;
    $row = rp_person($e) + $r + ['department' => $dep['name'] ?? null, 'department_ar' => $dep['name_ar'] ?? null,
      'tracked' => !isset($e['track_attendance']) || (int) $e['track_attendance'] === 1, 'due' => $due, 'no_show' => $noShow[(int) $e['id']] ?? 0,
      'rate' => $due ? round(100 * ($r['present'] + $r['late'] + $r['leave']) / $due, 1) : null];
    $rows[] = $row;
    $tot['people']++; $tot['due'] += $due;
    foreach (['present', 'late', 'absent', 'no_show', 'leave', 'missing_out'] as $k) $tot[$k] += $row[$k];
    foreach ($r['late_tiers'] as $i => $n) $tot['late_tiers'][$i] += $n;
  }
  $tot['rate'] = $tot['due'] ? round(100 * ($tot['present'] + $tot['late'] + $tot['leave']) / $tot['due'], 1) : null;
  // tier labels in minutes only (the share of a day's pay stays on the Pay side)
  $grace = (int) (setting('attendance')['grace_minutes'] ?? 15); $low = $grace + 1; $labels = [];
  foreach ($tiers as $t) { $labels[] = ['from' => $low, 'to' => $t[0] === null ? null : (int) $t[0]]; if ($t[0] !== null) $low = (int) $t[0] + 1; }
  return ['rows' => $rows, 'totals' => $tot, 'tiers' => $labels, 'scope' => $scope];
}

/* ================= 3. leave and requests ================= */
function rp_requests(string $from, string $to): array {
  // payroll approvals and deal approvals are not employee requests (and payroll carries pay totals): they stay on their own pages
  $rows = all("SELECT r.id, r.type, r.status, r.step, r.chain, r.data, r.created_at, r.updated_at, r.employee_id FROM requests r
    WHERE r.type NOT IN ('payroll', 'deal') AND r.created_at >= ? AND r.created_at <= ? ORDER BY r.id", [$from, "$to 23:59:59"]);
  $lastAct = [];
  foreach (all("SELECT request_id, MAX(at) AS at FROM request_actions WHERE action IN ('approve', 'approved', 'reject', 'rejected') GROUP BY request_id") as $a) $lastAct[(int) $a['request_id']] = $a['at'];
  $byType = []; $statuses = []; $times = []; $all = [];
  foreach ($rows as $r) {
    $byType[$r['type']] ??= ['type' => $r['type'], 'total' => 0, 'by_status' => []];
    $byType[$r['type']]['total']++; $byType[$r['type']]['by_status'][$r['status']] = ($byType[$r['type']]['by_status'][$r['status']] ?? 0) + 1;
    $statuses[$r['status']] = true;
    if (in_array($r['status'], ['approved', 'rejected'], true)) {
      $done = $lastAct[(int) $r['id']] ?? $r['updated_at'];
      if ($done && $r['created_at']) { $h = max(0, (strtotime($done) - strtotime($r['created_at'])) / 3600); $times[$r['type']][] = $h; $all[] = $h; }
    }
  }
  foreach ($byType as $k => &$t) $t['avg_hours'] = !empty($times[$k]) ? round(array_sum($times[$k]) / count($times[$k]), 1) : null;
  unset($t);
  $byType = array_values($byType); usort($byType, fn($a, $b) => $b['total'] <=> $a['total']);
  // leave taken in the period: working days of approved leave that fall inside it, by kind of leave
  $leave = [];
  foreach (all("SELECT r.data, r.employee_id FROM requests r WHERE r.type = 'leave' AND r.status = 'approved'") as $q) {
    $d = json_decode((string) $q['data'], true) ?: []; $a = max($from, (string) ($d['from'] ?? '')); $b = min($to, (string) ($d['to'] ?? ''));
    if (!$a || !$b || $a > $b) continue;
    $e = one('SELECT * FROM employees WHERE id = ?', [$q['employee_id']]); if (!$e) continue;
    $n = workDays($a, $b, $e); $lt = (string) ($d['leave_type'] ?? 'other');
    $leave[$lt] ??= ['leave_type' => $lt, 'requests' => 0, 'days' => 0, 'people' => []];
    $leave[$lt]['requests']++; $leave[$lt]['days'] += $n; $leave[$lt]['people'][(int) $q['employee_id']] = true;
  }
  $leave = array_values(array_map(fn($x) => ['leave_type' => $x['leave_type'], 'requests' => $x['requests'], 'days' => $x['days'], 'people' => count($x['people'])], $leave));
  usort($leave, fn($a, $b) => $b['days'] <=> $a['days']);
  // still waiting more than 3 days, whenever they were sent
  $old = [];
  $cut = date('Y-m-d H:i:s', time() - 3 * 86400);
  foreach (all("SELECT r.id, r.type, r.step, r.chain, r.data, r.created_at, e.id AS eid, e.code, e.name, e.name_ar FROM requests r JOIN employees e ON e.id = r.employee_id
    WHERE r.status = 'pending' AND r.type NOT IN ('payroll', 'deal') AND r.created_at < ? ORDER BY r.created_at", [$cut]) as $r) {
    $chain = json_decode((string) $r['chain'], true) ?: []; $d = json_decode((string) $r['data'], true) ?: [];
    $step = $chain[(int) $r['step']] ?? null; $who = null;
    if ($step && str_starts_with($step, 'manager:')) { $m = one('SELECT name, name_ar FROM employees WHERE id = ?', [(int) substr($step, 8)]); $who = $m; }
    $old[] = ['id' => (int) $r['id'], 'type' => $r['type'], 'leave_type' => $r['type'] === 'leave' ? ($d['leave_type'] ?? null) : null, 'created_at' => $r['created_at'],
      'days' => daysBetween(substr($r['created_at'], 0, 10), today()), 'waiting_on' => $step, 'waiting_on_person' => $who,
      'employee' => ['id' => (int) $r['eid'], 'code' => $r['code'], 'name' => $r['name'], 'name_ar' => $r['name_ar']]];
  }
  return ['types' => $byType, 'statuses' => array_keys($statuses), 'total' => count($rows), 'avg_hours' => $all ? round(array_sum($all) / count($all), 1) : null,
    'decided' => count($all), 'leave' => $leave, 'pending_old' => $old];
}

/* ================= 4. pay (CEO and finance only) ================= */
function rp_pay(string $to): array {
  $end = substr($to, 0, 7); $start = date('Y-m', strtotime("$end-01 -11 months"));
  $runs = [];
  foreach (all('SELECT id, month, status, totals FROM payroll_runs WHERE month >= ? AND month <= ? ORDER BY month', [$start, $end]) as $r) $runs[$r['month']] = $r;
  $out = []; $prev = null;
  for ($i = 11; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("$end-01 -$i months")); $r = $runs[$m] ?? null;
    if (!$r) { $out[] = ['month' => $m, 'status' => null]; $prev = null; continue; }
    $t = json_decode((string) $r['totals'], true) ?: [];
    $comm = 0.0; $kpi = 0.0;
    foreach (all('SELECT data FROM payroll_lines WHERE run_id = ?', [$r['id']]) as $l) {
      foreach ((json_decode((string) $l['data'], true)['earnings'] ?? []) as $x) {
        if ($x['k'] === 'commission') $comm += (float) $x['amount'];
        if ($x['k'] === 'kpi_bonus') $kpi += (float) $x['amount'];
      }
    }
    $row = ['month' => $m, 'status' => $r['status'], 'id' => (int) $r['id'], 'people' => (int) ($t['people'] ?? 0), 'gross' => (float) ($t['gross'] ?? 0),
      'deductions' => (float) ($t['deductions'] ?? 0), 'net' => (float) ($t['net'] ?? 0), 'employer_insurance' => (float) ($t['employer_insurance'] ?? 0),
      'commission' => round($comm, 2), 'kpi_bonus' => round($kpi, 2)];
    $row['net_change'] = $prev ? round($row['net'] - $prev['net'], 2) : null;
    $row['net_change_pct'] = $prev && $prev['net'] ? round(100 * ($row['net'] - $prev['net']) / $prev['net'], 1) : null;
    $row['gross_change_pct'] = $prev && $prev['gross'] ? round(100 * ($row['gross'] - $prev['gross']) / $prev['gross'], 1) : null;
    $out[] = $row; $prev = $row;
  }
  // advances still being repaid: an instalment counts as repaid once the payroll of its month is paid
  $lastPaid = (string) (val("SELECT MAX(month) FROM payroll_runs WHERE status = 'paid'") ?? '');
  $adv = [];
  foreach (all("SELECT r.id, r.data, r.updated_at, e.id AS eid, e.code, e.name, e.name_ar FROM requests r JOIN employees e ON e.id = r.employee_id WHERE r.type = 'advance' AND r.status = 'approved' ORDER BY r.updated_at") as $q) {
    $d = json_decode((string) $q['data'], true) ?: []; $n = max(1, (int) ($d['instalments'] ?? 1)); $amt = (float) ($d['amount'] ?? 0);
    $first = date('Y-m', strtotime(substr((string) $q['updated_at'], 0, 7) . '-01 +1 month'));
    $repaid = 0; for ($i = 0; $i < $n; $i++) if ($lastPaid !== '' && date('Y-m', strtotime("$first-01 +$i months")) <= $lastPaid) $repaid++;
    $left = round($amt - $amt * $repaid / $n, 2);
    if ($left <= 0) continue;
    $adv[] = ['id' => (int) $q['id'], 'employee' => ['id' => (int) $q['eid'], 'code' => $q['code'], 'name' => $q['name'], 'name_ar' => $q['name_ar']],
      'amount' => $amt, 'instalments' => $n, 'repaid' => $repaid, 'outstanding' => $left, 'first_month' => $first, 'approved_at' => $q['updated_at']];
  }
  $done = array_values(array_filter($out, fn($r) => $r['status'] !== null));
  return ['months' => $out, 'from' => $start, 'to' => $end, 'advances' => $adv, 'advances_total' => round(array_sum(array_column($adv, 'outstanding')), 2), 'last_paid' => $lastPaid ?: null,
    'sum' => ['gross' => round(array_sum(array_column($done, 'gross')), 2), 'net' => round(array_sum(array_column($done, 'net')), 2), 'deductions' => round(array_sum(array_column($done, 'deductions')), 2),
      'employer_insurance' => round(array_sum(array_column($done, 'employer_insurance')), 2), 'commission' => round(array_sum(array_column($done, 'commission')), 2), 'kpi_bonus' => round(array_sum(array_column($done, 'kpi_bonus')), 2)]];
}

/* ================= 5. sales and expected revenue ================= */
/** Expected monthly revenue of a lead: shipments a month × revenue per shipment. Unknown (null) when either is missing. */
function rp_expected(array $l): ?float {
  $v = $l['monthly_volume'] ?? null; $r = $l['revenue_per_shipment'] ?? null;
  if ($v === null || $v === '' || $r === null || $r === '') return null;
  return round((float) $v * (float) $r, 2);
}
function rp_sales(array $u, string $scope, string $from, string $to): array {
  $own = $scope === 'own';
  $leads = $own ? all('SELECT * FROM leads WHERE owner_id = ?', [$u['id']]) : all('SELECT * FROM leads');
  $ids = array_map(fn($l) => (int) $l['id'], $leads);
  // when a lead was won or lost: its last stage change to that stage
  $closedAt = [];
  if ($ids) foreach (all("SELECT lead_id, body, at FROM lead_activities WHERE kind = 'stage' AND lead_id IN (" . implode(',', $ids) . ') ORDER BY id') as $a) {
    $s = strtok((string) $a['body'], ':');
    if ($s === 'won' || $s === 'lost') $closedAt[(int) $a['lead_id']] = $a['at'];
  }
  $owners = []; foreach (all('SELECT id, code, name, name_ar FROM employees') as $e) $owners[(int) $e['id']] = $e;
  $stages = []; foreach (LEAD_STAGES as $s) $stages[$s] = ['stage' => $s, 'count' => 0, 'volume' => 0, 'expected' => 0.0, 'known' => 0, 'missing' => 0];
  $people = []; $wonP = 0; $lostP = 0; $openExp = 0.0; $openMissing = 0; $openN = 0; $wonExpP = 0.0; $wonMissingP = 0; $missingAll = 0;
  foreach ($leads as $l) {
    $st = in_array($l['stage'], LEAD_STAGES, true) ? $l['stage'] : 'new'; $x = rp_expected($l); $open = !in_array($st, ['won', 'lost'], true);
    $stages[$st]['count']++; $stages[$st]['volume'] += (int) $l['monthly_volume'];
    if ($x === null) { $stages[$st]['missing']++; $missingAll++; } else { $stages[$st]['expected'] += $x; $stages[$st]['known']++; }
    $oid = (int) $l['owner_id'];
    $people[$oid] ??= ['owner' => $oid && isset($owners[$oid]) ? rp_person($owners[$oid]) : null, 'open' => 0, 'open_expected' => 0.0, 'open_missing' => 0, 'won' => 0, 'lost' => 0, 'won_expected' => 0.0];
    if ($open) { $openN++; $people[$oid]['open']++; if ($x === null) { $openMissing++; $people[$oid]['open_missing']++; } else { $openExp += $x; $people[$oid]['open_expected'] += $x; } }
    $at = $closedAt[(int) $l['id']] ?? $l['updated_at']; $inP = $at && substr($at, 0, 10) >= $from && substr($at, 0, 10) <= $to;
    if ($st === 'won' && $inP) { $wonP++; $people[$oid]['won']++; if ($x === null) $wonMissingP++; else { $wonExpP += $x; $people[$oid]['won_expected'] += $x; } }
    if ($st === 'lost' && $inP) { $lostP++; $people[$oid]['lost']++; }
  }
  foreach ($people as &$p) { $p['win_rate'] = $p['won'] + $p['lost'] ? round(100 * $p['won'] / ($p['won'] + $p['lost'])) : null; $p['open_expected'] = round($p['open_expected'], 2); $p['won_expected'] = round($p['won_expected'], 2); }
  unset($p);
  $people = array_values($people); usort($people, fn($a, $b) => $b['open_expected'] <=> $a['open_expected']);
  foreach ($stages as &$s) $s['expected'] = round($s['expected'], 2); unset($s);
  // won clients: expected a month against what the merchant really shipped (monthly merchant upload) in the period
  $months = rp_months($from, $to); $mIn = implode(',', array_fill(0, count($months), '?'));
  $clients = []; $seenDeals = [];
  $addClient = function (?array $l, ?array $d) use (&$clients, &$seenDeals, $months, $mIn, $owners) {
    $dealId = $d ? (int) $d['id'] : null; if ($dealId) $seenDeals[$dealId] = true;
    $act = $dealId ? all("SELECT month, shipments, revenue FROM merchant_months WHERE deal_id = ? AND month IN ($mIn)", array_merge([$dealId], $months)) : [];
    $n = count($act); $sh = array_sum(array_map(fn($a) => (int) $a['shipments'], $act)); $rev = array_sum(array_map(fn($a) => (float) $a['revenue'], $act));
    $x = $l ? rp_expected($l) : null; $avgRev = $n ? round($rev / $n, 2) : null;
    $oid = (int) ($l['owner_id'] ?? $d['owner_id'] ?? 0);
    $clients[] = ['lead_id' => $l ? (int) $l['id'] : null, 'lead_number' => $l['number'] ?? null, 'deal_id' => $dealId, 'company' => $l['company'] ?? $d['client'] ?? '',
      'owner' => $oid && isset($owners[$oid]) ? rp_person($owners[$oid]) : null,
      'expected_shipments' => $l && $l['monthly_volume'] !== null && $l['monthly_volume'] !== '' ? (int) $l['monthly_volume'] : null,
      'revenue_per_shipment' => $l && ($l['revenue_per_shipment'] ?? null) !== null && $l['revenue_per_shipment'] !== '' ? (float) $l['revenue_per_shipment'] : null,
      'expected_revenue' => $x, 'months_with_numbers' => $n, 'actual_shipments' => $sh, 'actual_revenue' => round($rev, 2),
      'avg_shipments' => $n ? round($sh / $n, 1) : null, 'avg_revenue' => $avgRev,
      'actual_per_shipment' => $sh ? round($rev / $sh, 2) : null,
      'gap_pct' => $x && $avgRev !== null ? round(100 * ($avgRev - $x) / $x, 1) : null];
  };
  foreach ($leads as $l) if ($l['stage'] === 'won') {
    $d = $l['deal_id'] ? one('SELECT id, client, owner_id FROM deals WHERE id = ?', [$l['deal_id']]) : one('SELECT id, client, owner_id FROM deals WHERE lead_id = ? ORDER BY id DESC LIMIT 1', [$l['id']]);
    $addClient($l, $d);
  }
  // won deals with no lead behind them: their expected revenue is unknown
  foreach (($own ? all("SELECT id, client, owner_id, lead_id FROM deals WHERE status = 'won' AND owner_id = ?", [$u['id']]) : all("SELECT id, client, owner_id, lead_id FROM deals WHERE status = 'won'")) as $d) {
    if (isset($seenDeals[(int) $d['id']])) continue;
    $l = $d['lead_id'] ? one('SELECT * FROM leads WHERE id = ?', [$d['lead_id']]) : null;
    if ($l && $own && (int) $l['owner_id'] !== (int) $u['id']) $l = null;
    $addClient($l, $d);
  }
  $cx = array_filter($clients, fn($c) => $c['expected_revenue'] !== null && $c['avg_revenue'] !== null);
  return ['scope' => $scope, 'total' => count($leads), 'stages' => array_values($stages), 'people' => $people,
    'open' => ['count' => $openN, 'expected' => round($openExp, 2), 'missing' => $openMissing], 'missing_all' => $missingAll,
    'won' => $wonP, 'lost' => $lostP, 'win_rate' => $wonP + $lostP ? round(100 * $wonP / ($wonP + $lostP)) : null, 'won_expected' => round($wonExpP, 2), 'won_missing' => $wonMissingP,
    'clients' => $clients, 'clients_compare' => ['count' => count($cx), 'expected' => round(array_sum(array_column($cx, 'expected_revenue')), 2), 'actual' => round(array_sum(array_column($cx, 'avg_revenue')), 2)],
    'clients_unknown' => count($clients) - count($cx)];
}

/* ================= 6. discipline ================= */
function rp_discipline(string $from, string $to): array {
  $cases = all("SELECT kind, status FROM cases WHERE created_at >= ? AND created_at <= ?", [$from, "$to 23:59:59"]);
  $kinds = []; $statuses = [];
  foreach ($cases as $c) {
    $kinds[$c['kind']] ??= ['kind' => $c['kind'], 'total' => 0, 'by_status' => []];
    $kinds[$c['kind']]['total']++; $kinds[$c['kind']]['by_status'][$c['status']] = ($kinds[$c['kind']]['by_status'][$c['status']] ?? 0) + 1; $statuses[$c['status']] = true;
  }
  $steps = setting('discipline')['steps'] ?? WARNING_STEPS; $warn = [];
  foreach ($steps as $s) $warn[$s] = ['step' => $s, 'total' => 0, 'active' => 0, 'expired' => 0, 'cancelled' => 0, 'acked' => 0];
  foreach (all('SELECT step, status, expires_on, acked_at FROM warnings WHERE issued_at >= ? AND issued_at <= ?', [$from, "$to 23:59:59"]) as $w) {
    $warn[$w['step']] ??= ['step' => $w['step'], 'total' => 0, 'active' => 0, 'expired' => 0, 'cancelled' => 0, 'acked' => 0];
    $k = $w['status'] === 'cancelled' ? 'cancelled' : (!empty($w['expires_on']) && $w['expires_on'] < today() ? 'expired' : 'active');
    $warn[$w['step']]['total']++; $warn[$w['step']][$k]++; if ($w['acked_at']) $warn[$w['step']]['acked']++;
  }
  // still waiting for the employee's response after the date has passed (whenever opened)
  $late = array_map(fn($c) => ['id' => (int) $c['id'], 'number' => $c['number'], 'kind' => $c['kind'], 'response_due' => $c['response_due'], 'created_at' => $c['created_at'],
    'days_over' => daysBetween($c['response_due'], today()), 'employee' => ['id' => (int) $c['eid'], 'code' => $c['code'], 'name' => $c['name'], 'name_ar' => $c['name_ar']]],
    all("SELECT c.id, c.number, c.kind, c.response_due, c.created_at, e.id AS eid, e.code, e.name, e.name_ar FROM cases c JOIN employees e ON e.id = c.employee_id
      WHERE c.status = 'awaiting_response' AND c.response_due IS NOT NULL AND c.response_due != '' AND c.response_due < ? ORDER BY c.response_due", [today()]));
  $open = (int) val("SELECT COUNT(*) FROM cases WHERE status IN ('awaiting_response', 'under_review', 'appealed')");
  return ['kinds' => array_values($kinds), 'statuses' => array_keys($statuses), 'total' => count($cases), 'warnings' => array_values($warn),
    'warnings_total' => array_sum(array_column($warn, 'total')), 'late' => $late, 'open_now' => $open];
}

/* ================= 7. hiring ================= */
function rp_median(array $v): ?float { if (!$v) return null; sort($v); $n = count($v); return round($n % 2 ? $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2, 1); }
function rp_avg(array $v): ?float { return $v ? round(array_sum($v) / count($v), 1) : null; }
function rp_hiring(array $u, string $scope, string $from, string $to): array {
  $toT = "$to 23:59:59";
  $ops = all('SELECT o.*, d.name AS department, d.name_ar AS department_ar FROM job_openings o LEFT JOIN departments d ON d.id = o.department_id' . ($scope === 'own' ? ' WHERE o.hiring_manager_id = ' . (int) $u['id'] : ''));
  $opIds = array_map('intval', array_column($ops, 'id'));
  if (!$opIds) $opIds = [0];
  $in = implode(',', $opIds);
  // open openings per department (now)
  $depts = [];
  foreach ($ops as $o) {
    if ($o['status'] !== 'open') continue;
    $k = (string) ($o['department_id'] ?? 0);
    $depts[$k] ??= ['department' => $o['department'], 'department_ar' => $o['department_ar'], 'openings' => 0, 'hires_needed' => 0, 'hired' => 0, 'public' => 0];
    $depts[$k]['openings']++; $depts[$k]['hires_needed'] += (int) $o['hires']; if (($o['public_state'] ?? '') === 'live') $depts[$k]['public']++;
    $depts[$k]['hired'] += (int) val("SELECT COUNT(*) FROM candidates WHERE opening_id = ? AND (stage = 'hired' OR employee_id IS NOT NULL)", [$o['id']]);
  }
  // candidates who applied in the period, by where they are now
  $applied = all("SELECT * FROM candidates WHERE opening_id IN ($in) AND created_at >= ? AND created_at <= ?", [$from, $toT]);
  $stages = []; foreach (CAND_STAGES as $s) $stages[$s] = 0;
  foreach ($applied as $c) $stages[$c['stage']] = ($stages[$c['stage']] ?? 0) + 1;
  $src = function (array $c): string { $s = trim((string) ($c['source'] ?? '')) ?: 'not given'; return $s . (!empty($c['src_tag']) ? ' (' . $c['src_tag'] . ')' : ''); };
  $sources = [];
  foreach ($applied as $c) { $k = $src($c); $sources[$k] ??= ['source' => $k, 'candidates' => 0, 'hires' => 0]; $sources[$k]['candidates']++; }
  // hires in the period: time to hire from applying to hired
  $hiredAt = function (array $c): ?string {
    if (!empty($c['hired_at'])) return (string) $c['hired_at'];
    $n = val("SELECT MIN(at) FROM candidate_notes WHERE candidate_id = ? AND kind = 'stage' AND body = 'hired'", [$c['id']]);
    return $n ? (string) $n : null;
  };
  $hires = []; $tth = [];
  foreach (all("SELECT * FROM candidates WHERE opening_id IN ($in) AND (stage = 'hired' OR employee_id IS NOT NULL)") as $c) {
    $h = $hiredAt($c); if (!$h || $h < $from || $h > $toT) continue;
    $days = max(0, daysBetween(substr((string) $c['created_at'], 0, 10), substr($h, 0, 10)));
    $tth[] = $days; $hires[] = ['id' => (int) $c['id'], 'name' => $c['name'], 'name_ar' => $c['name_ar'], 'applied' => substr((string) $c['created_at'], 0, 10), 'hired' => substr($h, 0, 10), 'days' => $days, 'source' => $src($c)];
    $k = $src($c); $sources[$k] ??= ['source' => $k, 'candidates' => 0, 'hires' => 0]; $sources[$k]['hires']++;
  }
  // time to first interview, for people who applied in the period and were interviewed
  $tfi = [];
  foreach ($applied as $c) {
    $f = val("SELECT MIN(starts_at) FROM interviews WHERE candidate_id = ? AND status != 'cancelled'", [$c['id']]);
    if ($f) $tfi[] = max(0, daysBetween(substr((string) $c['created_at'], 0, 10), substr((string) $f, 0, 10)));
  }
  // offers made in the period (terms set), and what came of them
  $off = ['made' => 0, 'accepted' => 0, 'declined' => 0, 'waiting' => 0, 'online_sent' => 0, 'online_expired' => 0, 'online_withdrawn' => 0];
  foreach (all("SELECT * FROM candidates WHERE opening_id IN ($in) AND offer IS NOT NULL") as $c) {
    $of = json_decode((string) $c['offer'], true) ?: [];
    if (empty($of['sent_at']) || $of['sent_at'] < $from || $of['sent_at'] > $toT) continue;
    $off['made']++;
    if (!empty($of['accepted_at'])) $off['accepted']++; elseif (!empty($of['declined_at'])) $off['declined']++; else $off['waiting']++;
  }
  foreach (all("SELECT l.status, l.expires_on FROM offer_letters l JOIN candidates c ON c.id = l.candidate_id WHERE c.opening_id IN ($in) AND l.sent_at >= ? AND l.sent_at <= ?", [$from, $toT]) as $l) {
    $off['online_sent']++;
    if ($l['status'] === 'withdrawn') $off['online_withdrawn']++; elseif ($l['status'] === 'sent' && $l['expires_on'] < today()) $off['online_expired']++;
  }
  $off['acceptance_rate'] = $off['accepted'] + $off['declined'] ? round(100 * $off['accepted'] / ($off['accepted'] + $off['declined'])) : null;
  // why people were turned down (or turned us down) in the period
  $why = [];
  foreach (all("SELECT reject_reason, rejected_at, updated_at FROM candidates WHERE opening_id IN ($in) AND stage = 'rejected'") as $c) {
    $at = (string) (($c['rejected_at'] ?? '') ?: $c['updated_at']); if ($at < $from || $at > $toT) continue;
    $r = trim((string) $c['reject_reason']); $k = str_starts_with($r, 'Declined the offer') ? 'Declined the offer' : ($r !== '' ? $r : 'not given');
    $why[$k] = ($why[$k] ?? 0) + 1;
  }
  arsort($why);
  return ['scope' => $scope, 'departments' => array_values($depts), 'open_openings' => array_sum(array_column($depts, 'openings')),
    'stages' => array_map(fn($s, $n) => ['stage' => $s, 'count' => $n], array_keys($stages), array_values($stages)), 'applied' => count($applied),
    'time_to_hire' => ['count' => count($tth), 'median' => rp_median($tth), 'average' => rp_avg($tth)], 'hires' => $hires,
    'time_to_interview' => ['count' => count($tfi), 'median' => rp_median($tfi), 'average' => rp_avg($tfi)],
    'sources' => array_values($sources), 'offers' => $off,
    'reasons' => array_map(fn($k, $n) => ['reason' => (string) $k, 'count' => $n], array_keys($why), array_values($why))];
}

/* ================= endpoints ================= */
function rp_build(array $u, string $tab, string $scope, string $from, string $to): array {
  switch ($tab) {
    case 'people': return rp_people($from, $to);
    case 'attendance': return rp_attendance($u, $scope, $from, $to);
    case 'requests': return rp_requests($from, $to);
    case 'pay': return rp_pay($to);
    case 'sales': return rp_sales($u, $scope, $from, $to);
    case 'discipline': return rp_discipline($from, $to);
    case 'hiring': return rp_hiring($u, $scope, $from, $to);
  }
  fail('not_found', 404);
}
/** GET api/?a=reports&tab=...&from=...&to=... (or &month=YYYY-MM). With no tab: the first tab this person may see. */
function a_reports(): array {
  $u = requireUser();
  $tabs = rp_tabsFor($u);
  if (!$tabs) fail('not_allowed', 403);
  $tab = str('tab', 20) ?: $tabs[0]['key'];
  if (!in_array($tab, RP_TABS, true)) fail('not_found', 404);
  $scope = rp_scope($u, $tab); if (!$scope) fail('not_allowed', 403);
  [$from, $to] = rp_range();
  return ['tabs' => $tabs, 'tab' => $tab, 'scope' => $scope, 'from' => $from, 'to' => $to, 'data' => rp_build($u, $tab, $scope, $from, $to)];
}

/** A cell that a spreadsheet will never run as a formula. Numbers stay numbers. */
function rp_cell($v): string {
  if ($v === null) return '';
  if (is_int($v) || is_float($v)) return (string) $v;
  if (is_bool($v)) return $v ? 'yes' : 'no';
  $s = preg_replace('/^[=+\-@\t\r]/', "'$0", (string) $v);
  return '"' . str_replace('"', '""', $s) . '"';
}
function rp_name(?array $p): string { return $p ? trim($p['code'] . ' ' . $p['name']) : ''; }
/** The tab's data as CSV blocks: [title, header, rows]. */
function rp_csvBlocks(string $tab, array $d): array {
  switch ($tab) {
    case 'people':
      return array_merge([
        ['Headcount by grade', ['grade', 'title', 'people'], array_map(fn($x) => [$x['grade'] ?: 'none', $x['title'], $x['count']], $d['grades'] ?? [])],
        ['Headcount by department and status', array_merge(['department', 'total'], $d['statuses']), array_map(fn($x) => array_merge([$x['department'] ?? 'No department', $x['total']], array_map(fn($s) => $x['by_status'][$s] ?? 0, $d['statuses'])), $d['departments'])],
        ['Joiners', ['code', 'name', 'title', 'department', 'hire date'], array_map(fn($x) => [$x['code'], $x['name'], $x['title'], $x['department'], $x['date']], $d['joiners'])],
        ['Leavers', ['code', 'name', 'title', 'department', 'last day'], array_map(fn($x) => [$x['code'], $x['name'], $x['title'], $x['department'], $x['date']], $d['leavers'])],
        ['On probation', ['code', 'name', 'department', 'hire date', 'probation ends', 'days left'], array_map(fn($x) => [$x['code'], $x['name'], $x['department'], $x['hire_date'], $x['probation_end'], $x['days_left']], $d['probation'])],
        ['Contract not signed', ['code', 'name', 'department', 'hire date'], array_map(fn($x) => [$x['code'], $x['name'], $x['department'], $x['hire_date']], $d['unsigned'])],
        ['Documents waiting', ['number', 'document', 'status', 'employee', 'issued', 'days waiting'], array_map(fn($x) => [$x['number'], $x['title'], $x['status'], rp_name($x['employee']), $x['issued_at'], $x['days']], $d['documents'])],
      ], $d['papers'] === null ? [] : [
        ['Personal papers not complete', ['employee', 'papers needed', 'scan to upload', 'scan waiting for HR check', 'hard copy not received', 'expired', 'expires within 30 days', 'missing scans'],
          array_map(fn($x) => [rp_name($x), $x['total'], $x['to_upload'], $x['waiting'], $x['not_received'], $x['expired'], $x['expires_soon'], implode('; ', array_column($x['missing'], 'label'))], $d['papers'])],
      ]);
    case 'attendance':
      $tl = array_map(fn($t) => 'late ' . $t['from'] . ($t['to'] === null ? '+ min' : '-' . $t['to'] . ' min'), $d['tiers']);
      $rows = array_map(fn($x) => array_merge([$x['code'], $x['name'], $x['department'], $x['tracked'], $x['due'], $x['present'], $x['late']], $x['late_tiers'], [$x['absent'], $x['no_show'], $x['leave'], $x['missing_out'], $x['rate']]), $d['rows']);
      $T = $d['totals'];
      $rows[] = array_merge(['TOTAL', $T['people'] . ' people', '', '', $T['due'], $T['present'], $T['late']], $T['late_tiers'], [$T['absent'], $T['no_show'], $T['leave'], $T['missing_out'], $T['rate']]);
      return [['Attendance per person', array_merge(['code', 'name', 'department', 'tracked', 'working days', 'on time', 'late days'], $tl, ['absences', 'no show cases', 'leave days', 'missing check out', 'attendance rate %']), $rows]];
    case 'requests':
      return [
        ['Requests by type and status', array_merge(['type', 'total'], $d['statuses'], ['average hours to decide']), array_map(fn($x) => array_merge([$x['type'], $x['total']], array_map(fn($s) => $x['by_status'][$s] ?? 0, $d['statuses']), [$x['avg_hours']]), $d['types'])],
        ['Leave taken in the period', ['leave type', 'requests', 'working days', 'people'], array_map(fn($x) => [$x['leave_type'], $x['requests'], $x['days'], $x['people']], $d['leave'])],
        ['Pending more than 3 days', ['request', 'type', 'employee', 'sent', 'days waiting', 'waiting on'], array_map(fn($x) => [$x['id'], $x['type'] . ($x['leave_type'] ? ' (' . $x['leave_type'] . ')' : ''), rp_name($x['employee']), $x['created_at'], $x['days'], $x['waiting_on_person'] ? $x['waiting_on_person']['name'] : $x['waiting_on']], $d['pending_old'])],
      ];
    case 'pay':
      return [
        ['Payroll by month (EGP)', ['month', 'status', 'people', 'gross', 'deductions', 'net', 'employer insurance', 'commission', 'KPI bonus', 'net change', 'net change %'],
          array_map(fn($x) => $x['status'] === null ? [$x['month'], 'no run'] : [$x['month'], $x['status'], $x['people'], $x['gross'], $x['deductions'], $x['net'], $x['employer_insurance'], $x['commission'], $x['kpi_bonus'], $x['net_change'], $x['net_change_pct']], $d['months'])],
        ['Advances outstanding (EGP)', ['employee', 'amount', 'instalments', 'repaid', 'outstanding', 'first instalment'], array_map(fn($x) => [rp_name($x['employee']), $x['amount'], $x['instalments'], $x['repaid'], $x['outstanding'], $x['first_month']], $d['advances'])],
      ];
    case 'sales':
      return [
        ['Leads by stage', ['stage', 'leads', 'shipments a month', 'expected revenue a month (EGP)', 'leads with both numbers', 'leads missing a number'], array_map(fn($x) => [$x['stage'], $x['count'], $x['volume'], $x['expected'], $x['known'], $x['missing']], $d['stages'])],
        ['By owner', ['owner', 'open', 'open expected revenue a month (EGP)', 'open missing a number', 'won in period', 'lost in period', 'win rate %', 'won expected revenue a month (EGP)'], array_map(fn($x) => [rp_name($x['owner']), $x['open'], $x['open_expected'], $x['open_missing'], $x['won'], $x['lost'], $x['win_rate'], $x['won_expected']], $d['people'])],
        ['Won clients: expected against actual', ['client', 'lead', 'owner', 'expected shipments a month', 'revenue per shipment', 'expected revenue a month', 'months with numbers', 'actual shipments', 'actual revenue', 'average shipments a month', 'average revenue a month', 'actual revenue per shipment', 'gap %'],
          array_map(fn($x) => [$x['company'], $x['lead_number'], rp_name($x['owner']), $x['expected_shipments'], $x['revenue_per_shipment'], $x['expected_revenue'], $x['months_with_numbers'], $x['actual_shipments'], $x['actual_revenue'], $x['avg_shipments'], $x['avg_revenue'], $x['actual_per_shipment'], $x['gap_pct']], $d['clients'])],
      ];
    case 'discipline':
      return [
        ['Cases by kind and status', array_merge(['kind', 'total'], $d['statuses']), array_map(fn($x) => array_merge([$x['kind'], $x['total']], array_map(fn($s) => $x['by_status'][$s] ?? 0, $d['statuses'])), $d['kinds'])],
        ['Warnings issued by step', ['step', 'total', 'active', 'expired', 'cancelled', 'signed for'], array_map(fn($x) => [$x['step'], $x['total'], $x['active'], $x['expired'], $x['cancelled'], $x['acked']], $d['warnings'])],
        ['Open cases past the response date', ['case', 'kind', 'employee', 'response due', 'days over'], array_map(fn($x) => [$x['number'], $x['kind'], rp_name($x['employee']), $x['response_due'], $x['days_over']], $d['late'])],
      ];
    case 'hiring':
      return [
        ['Open openings by department', ['department', 'open openings', 'people needed', 'hired so far', 'on the careers page'], array_map(fn($x) => [$x['department'] ?? 'No department', $x['openings'], $x['hires_needed'], $x['hired'], $x['public']], $d['departments'])],
        ['Candidates who applied in the period, by stage now', ['stage', 'candidates'], array_map(fn($x) => [$x['stage'], $x['count']], $d['stages'])],
        ['Time to hire (days, applied to hired)', ['hires', 'median', 'average'], [[$d['time_to_hire']['count'], $d['time_to_hire']['median'], $d['time_to_hire']['average']]]],
        ['Hires in the period', ['candidate', 'applied', 'hired', 'days', 'source'], array_map(fn($x) => [$x['name'], $x['applied'], $x['hired'], $x['days'], $x['source']], $d['hires'])],
        ['Time to first interview (days)', ['interviewed', 'median', 'average'], [[$d['time_to_interview']['count'], $d['time_to_interview']['median'], $d['time_to_interview']['average']]]],
        ['Source of candidates and of hires', ['source', 'candidates', 'hires'], array_map(fn($x) => [$x['source'], $x['candidates'], $x['hires']], $d['sources'])],
        ['Offers made in the period', ['made', 'accepted', 'declined', 'waiting', 'acceptance rate %', 'letters sent online', 'letters expired', 'letters withdrawn'],
          [[$d['offers']['made'], $d['offers']['accepted'], $d['offers']['declined'], $d['offers']['waiting'], $d['offers']['acceptance_rate'], $d['offers']['online_sent'], $d['offers']['online_expired'], $d['offers']['online_withdrawn']]]],
        ['Rejection reasons', ['reason', 'candidates'], array_map(fn($x) => [$x['reason'], $x['count']], $d['reasons'])],
      ];
  }
  return [];
}
/** GET api/?a=reportsCsv&tab=...&from=...&to=...: the same numbers as the screen, as a CSV file. */
function a_reportsCsv(): void {
  $u = requireUser();
  $tab = str('tab', 20); if (!in_array($tab, RP_TABS, true)) fail('not_found', 404);
  $scope = rp_scope($u, $tab); if (!$scope) fail('not_allowed', 403);
  [$from, $to] = rp_range();
  $d = rp_build($u, $tab, $scope, $from, $to);
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="report-' . $tab . '-' . $from . '-to-' . $to . '.csv"');
  $out = "\xEF\xBB\xBF" . rp_cell('People of Shiply report: ' . $tab . ($scope !== 'all' ? ' (' . $scope . ')' : '') . (in_array($tab, ['people', 'attendance'], true) && rp_grade() !== '' ? ' grade ' . rp_grade() : '')) . ',' . rp_cell($tab === 'pay' ? 'last 12 months to ' . substr($to, 0, 7) : $from . ' to ' . $to) . "\n";
  foreach (rp_csvBlocks($tab, $d) as [$title, $head, $rows]) {
    $out .= "\n" . rp_cell($title) . "\n" . implode(',', array_map('rp_cell', $head)) . "\n";
    foreach ($rows as $r) $out .= implode(',', array_map('rp_cell', $r)) . "\n";
    if (!$rows) $out .= rp_cell('none') . "\n";
  }
  echo $out;
  audit('report_exported', $tab, ['from' => $from, 'to' => $to, 'scope' => $scope]);
}
