<?php
// People of Shiply: job levels, KPIs (monthly upload plus numbers the system already knows),
// sales commission, and payroll with payslips. Every rate here is a setting finance can change.
declare(strict_types=1);

/* ================= KPIs ================= */
/** Metrics that apply to a person: by role, and 'all' for everyone. */
function kpiMetricsFor(array $e): array {
  $out = [];
  foreach (setting('kpis')['metrics'] ?? [] as $m) {
    $roles = $m['roles'] ?? ['all'];
    if (in_array('all', $roles, true) || in_array($e['role'], $roles, true) || ($e['department_id'] && in_array('dept:' . $e['department_id'], $roles, true))) $out[] = $m;
  }
  return $out;
}
/** Numbers People of Shiply already has, so nobody uploads them. */
function kpiSystemValue(array $e, string $key, string $month): ?float {
  switch ($key) {
    case 'attendance_rate': return (float) attSummary((int) $e['id'], $month)['summary']['rate'];
    case 'new_clients': return (float) val("SELECT COUNT(*) FROM deals WHERE owner_id = ? AND status = 'won' AND verified_at LIKE ?", [$e['id'], "$month-%"]);
    case 'leads_contacted': return (float) val("SELECT COUNT(DISTINCT lead_id) FROM lead_activities WHERE actor_id = ? AND kind IN ('call','meeting','visit','whatsapp','email') AND at LIKE ?", [$e['id'], "$month-%"]);
    case 'offers_sent': return (float) val("SELECT COUNT(*) FROM audit WHERE actor_id = ? AND action IN ('deal_offer_sent','deal_contract_issued') AND at LIKE ?", [$e['id'], "$month-%"]);
  }
  return null;
}
function kpiFor(array $e, string $month): array {
  $rows = [];
  $stored = [];
  foreach (all('SELECT metric, value, target FROM kpi_values WHERE employee_id = ? AND month = ?', [$e['id'], $month]) as $r) $stored[$r['metric']] = $r;
  foreach (kpiMetricsFor($e) as $m) {
    $v = ($m['source'] ?? 'upload') === 'system' ? kpiSystemValue($e, $m['key'], $month) : (isset($stored[$m['key']]['value']) ? (float) $stored[$m['key']]['value'] : null);
    $t = isset($stored[$m['key']]['target']) && $stored[$m['key']]['target'] !== null ? (float) $stored[$m['key']]['target'] : (isset($m['target']) ? (float) $m['target'] : null);
    $ach = null;
    if ($v !== null && $t) $ach = ($m['higher_better'] ?? true) ? $v / $t : ($v ? $t / $v : 1.0);
    $rows[] = ['key' => $m['key'], 'label' => $m['label'], 'label_ar' => $m['label_ar'], 'unit' => $m['unit'] ?? '', 'source' => $m['source'] ?? 'upload',
      'value' => $v, 'target' => $t, 'achievement' => $ach === null ? null : round($ach, 3)];
  }
  return $rows;
}
function monthArg(): string { $m = str('month', 7); return preg_match('/^\d{4}-\d{2}$/', $m) ? $m : date('Y-m'); }

function a_kpis(): array {
  $u = requireUser(); $month = monthArg();
  $out = ['month' => $month, 'mine' => kpiFor($u, $month), 'can_upload' => can($u, 'kpi.manage'), 'metrics' => setting('kpis')['metrics'] ?? []];
  $people = [];
  if (can($u, 'kpi.manage') || hasRole($u, 'ceo', 'sales_manager')) $people = all("SELECT * FROM employees WHERE status != 'left' ORDER BY name");
  elseif (isManager($u)) $people = array_filter(all("SELECT * FROM employees WHERE status != 'left'"), fn($e) => $e['id'] != $u['id'] && canSeeEmployee($u, $e));
  if (hasRole($u, 'sales_manager') && !can($u, 'kpi.manage')) $people = array_filter($people, fn($e) => in_array($e['role'], ['sales', 'sales_manager'], true) || canSeeEmployee($u, $e));
  $out['team'] = array_values(array_map(fn($e) => ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'role' => $e['role'], 'kpis' => kpiFor($e, $month)], $people));
  return $out;
}

/** Upload rows from the main system: code, metric, value, target (CSV text or a list). Replaces that month's values for those people and metrics. */
function a_kpiUpload(): array {
  $u = requireUser(); need(can($u, 'kpi.manage'));
  $month = monthArg();
  $rows = arg('rows');
  if (!is_array($rows)) {
    $rows = [];
    $lines = preg_split('/\r?\n/', trim((string) arg('csv', '')));
    foreach ($lines as $i => $line) {
      if (trim($line) === '') continue;
      $c = str_getcsv($line);
      if ($i === 0 && !is_numeric($c[2] ?? '') && strtolower(trim($c[0])) === 'code') continue; // header row
      $rows[] = ['code' => $c[0] ?? '', 'metric' => $c[1] ?? '', 'value' => $c[2] ?? '', 'target' => $c[3] ?? ''];
    }
  }
  $keys = array_column(setting('kpis')['metrics'] ?? [], 'key');
  $ok = 0; $errors = [];
  foreach ($rows as $n => $r) {
    $code = strtoupper(trim((string) ($r['code'] ?? ''))); $metric = trim((string) ($r['metric'] ?? ''));
    $e = one('SELECT id FROM employees WHERE UPPER(code) = ?', [$code]);
    if (!$e) { $errors[] = ['row' => $n + 1, 'error' => 'unknown_code', 'code' => $code]; continue; }
    if (!in_array($metric, $keys, true)) { $errors[] = ['row' => $n + 1, 'error' => 'unknown_metric', 'metric' => $metric]; continue; }
    $val = trim((string) ($r['value'] ?? '')); $tgt = trim((string) ($r['target'] ?? ''));
    if ($val !== '' && !is_numeric($val) || $tgt !== '' && !is_numeric($tgt)) { $errors[] = ['row' => $n + 1, 'error' => 'not_a_number']; continue; }
    $old = one('SELECT * FROM kpi_values WHERE month = ? AND employee_id = ? AND metric = ?', [$month, $e['id'], $metric]);
    $row = ['value' => $val === '' ? ($old['value'] ?? null) : (float) $val, 'target' => $tgt === '' ? ($old['target'] ?? null) : (float) $tgt, 'uploaded_by' => $u['id'], 'at' => now()];
    if ($old) update('kpi_values', (int) $old['id'], $row); else insert('kpi_values', $row + ['month' => $month, 'employee_id' => $e['id'], 'metric' => $metric]);
    $ok++;
  }
  audit('kpi_upload', $month, ['rows' => $ok, 'errors' => count($errors)]);
  return ['saved' => $ok, 'errors' => $errors];
}

/* ================= commission ================= */
/** A salesperson's commission for a month, with how it was worked out. Plan values live in Settings > commission. */
function commissionFor(array $e, string $month): array {
  $p = setting('commission');
  if (!in_array($e['role'], ['sales', 'sales_manager'], true)) return ['amount' => 0, 'eligible' => false];
  $clients = all("SELECT id, client, contract_no FROM deals WHERE owner_id = ? AND status = 'won' AND verified_at LIKE ?", [$e['id'], "$month-%"]);
  $kv = one('SELECT value, target FROM kpi_values WHERE employee_id = ? AND month = ? AND metric = ?', [$e['id'], $month, $p['revenue_metric']]);
  $rev = $kv && $kv['value'] !== null ? (float) $kv['value'] : 0.0;
  $target = $kv && $kv['target'] ? (float) $kv['target'] : null;
  $ach = $target ? $rev / $target : null;
  $gate = $target === null || $ach >= (float) $p['min_achievement'];
  $perClient = count($clients) * (float) $p['per_new_client'];
  $revPart = round($rev * (float) $p['revenue_rate'], 2);
  $amount = $gate ? round($perClient + $revPart, 2) : 0.0;
  return ['eligible' => true, 'amount' => $amount, 'clients' => $clients, 'per_client' => (float) $p['per_new_client'], 'client_part' => $perClient,
    'revenue' => $rev, 'target' => $target, 'achievement' => $ach === null ? null : round($ach, 3), 'rate' => (float) $p['revenue_rate'], 'revenue_part' => $revPart,
    'gate' => $gate, 'min_achievement' => (float) $p['min_achievement']];
}
function a_commission(): array {
  $u = requireUser(); $month = monthArg();
  $all = can($u, 'pay.view') || hasRole($u, 'sales_manager');
  need($all || in_array($u['role'], ['sales', 'sales_manager'], true));
  $people = $all ? all("SELECT * FROM employees WHERE role IN ('sales','sales_manager') AND status != 'left' ORDER BY name") : [$u];
  return ['month' => $month, 'plan' => setting('commission'), 'rows' => array_map(fn($e) => ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar']] + commissionFor($e, $month), $people)];
}

/* ================= payroll ================= */
function egyptTax(float $annualTaxable, array $p): float {
  $base = max(0.0, $annualTaxable - (float) $p['tax_exemption']);
  $tax = 0.0; $low = 0.0;
  foreach ($p['tax_brackets'] as [$upTo, $rate]) {
    $top = $upTo === null ? INF : (float) $upTo;
    if ($base > $low) $tax += (min($base, $top) - $low) * (float) $rate;
    $low = $top; if ($base <= $top) break;
  }
  return round($tax, 2);
}
/** One person's month: every earning and deduction, each with its reason. */
function payLine(array $e, string $month, array $adjust = []): array {
  $p = setting('payroll');
  $basic = (float) $e['basic']; $allow = (float) $e['allowances'];
  $daily = ($basic + $allow) / max(1, (float) $p['daily_divisor']); $hourly = $daily / max(1, (float) $p['hours_per_day']);
  $earn = [['k' => 'basic', 'amount' => $basic], ['k' => 'allowances', 'amount' => $allow]];
  $ded = [];
  $from = "$month-01"; $to = date('Y-m-t', strtotime($from));
  // a person who joined or left this month is paid for their days only
  $start = max($from, (string) $e['hire_date']); $end = $e['left_at'] ? min($to, (string) $e['left_at']) : $to;
  $calDays = (int) date('t', strtotime($from));
  $paidDays = max(0, daysBetween($start, $end) + 1);
  if ($paidDays < $calDays) $ded[] = ['k' => 'partial_month', 'amount' => round(($calDays - $paidDays) * ($basic + $allow) / $calDays, 2), 'note' => "$paidDays/$calDays"];
  // attendance
  if ($month <= date('Y-m')) {
    $att = attSummary((int) $e['id'], $month);
    // absence only counts from the day the company started checking in with the system
    $goLive = (string) (val('SELECT MIN(day) FROM attendance') ?? '9999-12-31');
    $inRange = array_filter($att['days'], fn($d) => $d['day'] >= $start && $d['day'] <= $end && $d['day'] >= $goLive);
    $unpaid = count(array_filter($inRange, fn($d) => $d['leave_type'] === 'unpaid'));
    if ($unpaid) $ded[] = ['k' => 'unpaid_leave', 'amount' => round($unpaid * $daily, 2), 'note' => $unpaid];
    $absent = count(array_filter($inRange, fn($d) => $d['state'] === 'absent'));
    if ($p['deduct_absence'] && $absent) $ded[] = ['k' => 'absence', 'amount' => round($absent * $daily, 2), 'note' => $absent];
    $overLate = max(0, $att['summary']['late'] - $att['summary']['late_allowed']);
    if ($overLate && (float) $p['late_penalty_day'] > 0) $ded[] = ['k' => 'lateness', 'amount' => round($overLate * (float) $p['late_penalty_day'] * $daily, 2), 'note' => $overLate];
  }
  // approved requests
  foreach (all("SELECT data FROM requests WHERE employee_id = ? AND type = 'overtime' AND status = 'approved'", [$e['id']]) as $r) {
    $d = json_decode($r['data'], true); if (!str_starts_with((string) $d['day'], $month)) continue;
    $earn[] = ['k' => 'overtime', 'amount' => round($d['hours'] * $hourly * (float) ($d['night'] ? $p['ot_night'] : $p['ot_day']), 2), 'note' => $d['day'] . ' · ' . $d['hours'] . 'h'];
  }
  $reimb = 0.0;
  foreach (all("SELECT data FROM requests WHERE employee_id = ? AND type = 'expense' AND status = 'approved'", [$e['id']]) as $r) {
    $d = json_decode($r['data'], true); if (str_starts_with((string) $d['day'], $month)) $reimb += (float) $d['amount'];
  }
  foreach (all("SELECT data, updated_at FROM requests WHERE employee_id = ? AND type = 'advance' AND status = 'approved'", [$e['id']]) as $r) {
    $d = json_decode($r['data'], true); $n = max(1, (int) $d['instalments']);
    $first = date('Y-m', strtotime(substr($r['updated_at'], 0, 7) . '-01 +1 month')); // repayments start the month after approval
    $i = ((int) substr($month, 0, 4) * 12 + (int) substr($month, 5, 2)) - ((int) substr($first, 0, 4) * 12 + (int) substr($first, 5, 2));
    if ($i >= 0 && $i < $n) $ded[] = ['k' => 'advance', 'amount' => round((float) $d['amount'] / $n, 2), 'note' => ($i + 1) . '/' . $n];
  }
  $comm = commissionFor($e, $month);
  if (!empty($comm['amount'])) $earn[] = ['k' => 'commission', 'amount' => $comm['amount'], 'note' => count($comm['clients']) . ' · ' . $comm['revenue']];
  foreach ($adjust as $a) { $amt = (float) $a['amount']; if ($amt >= 0) $earn[] = ['k' => 'adjust', 'amount' => $amt, 'note' => $a['label']]; else $ded[] = ['k' => 'adjust', 'amount' => -$amt, 'note' => $a['label']]; }
  $gross = round(array_sum(array_column($earn, 'amount')), 2);
  $before = round($gross - array_sum(array_column($ded, 'amount')), 2);
  // social insurance and income tax start once the person is confirmed after probation (setting)
  $taxed = $e['status'] === 'active' || !$p['tax_insurance_after_probation'];
  $ins = $taxed ? round(min((float) $e['insured_wage'], (float) $p['ins_max_wage']) * (float) $p['ins_employee_rate'], 2) : 0.0;
  if ($ins) $ded[] = ['k' => 'insurance', 'amount' => $ins];
  $tax = $taxed ? round(egyptTax(($before - $ins) * 12, $p) / 12, 2) : 0.0;
  if ($tax) $ded[] = ['k' => 'income_tax', 'amount' => $tax];
  if ($reimb) $earn[] = ['k' => 'expenses', 'amount' => round($reimb, 2), 'note' => 'not taxed'];
  $gross = round(array_sum(array_column($earn, 'amount')), 2);
  $deductions = round(array_sum(array_column($ded, 'amount')), 2);
  return ['earnings' => $earn, 'deductions' => $ded, 'gross' => $gross, 'total_deductions' => $deductions, 'net' => round($gross - $deductions, 2),
    'employer_insurance' => $taxed ? round(min((float) $e['insured_wage'], (float) $p['ins_max_wage']) * (float) $p['ins_employer_rate'], 2) : 0.0,
    'taxed' => $taxed, 'daily_rate' => round($daily, 2)];
}

function runRow(int $id): array { $r = one('SELECT * FROM payroll_runs WHERE id = ?', [$id]); if (!$r) fail('not_found', 404); return $r; }
function runTotals(int $runId): array {
  $t = ['gross' => 0, 'deductions' => 0, 'net' => 0, 'employer_insurance' => 0, 'people' => 0];
  foreach (all('SELECT data FROM payroll_lines WHERE run_id = ?', [$runId]) as $l) {
    $d = json_decode($l['data'], true); $t['gross'] += $d['gross']; $t['deductions'] += $d['total_deductions']; $t['net'] += $d['net']; $t['employer_insurance'] += $d['employer_insurance']; $t['people']++;
  }
  return array_map(fn($v) => is_float($v) ? round($v, 2) : $v, $t);
}
function computeRun(int $runId): void {
  $run = runRow($runId); $m = $run['month'];
  $from = "$m-01"; $to = date('Y-m-t', strtotime($from));
  $old = [];
  foreach (all('SELECT id, employee_id, adjustments FROM payroll_lines WHERE run_id = ?', [$runId]) as $l) $old[$l['employee_id']] = $l;
  $seen = [];
  foreach (all("SELECT * FROM employees WHERE hire_date <= ? AND (left_at IS NULL OR left_at = '' OR left_at >= ?) AND (basic > 0 OR allowances > 0) ORDER BY code", [$to, $from]) as $e) {
    $l = $old[$e['id']] ?? null; $adj = $l ? (json_decode((string) $l['adjustments'], true) ?: []) : [];
    $row = ['data' => json_encode(payLine($e, $m, $adj), JSON_UNESCAPED_UNICODE), 'adjustments' => json_encode($adj, JSON_UNESCAPED_UNICODE)];
    if ($l) update('payroll_lines', (int) $l['id'], $row); else insert('payroll_lines', $row + ['run_id' => $runId, 'employee_id' => $e['id']]);
    $seen[] = (int) $e['id'];
  }
  foreach ($old as $empId => $l) if (!in_array((int) $empId, $seen, true)) q('DELETE FROM payroll_lines WHERE id = ?', [$l['id']]);
  update('payroll_runs', $runId, ['totals' => json_encode(runTotals($runId)), 'updated_at' => now()]);
}

function a_payrollRuns(): array {
  $u = requireUser(); need(can($u, 'pay.view'));
  $runs = all('SELECT * FROM payroll_runs ORDER BY month DESC');
  foreach ($runs as &$r) $r['totals'] = json_decode((string) $r['totals'], true);
  return ['runs' => $runs, 'can_run' => can($u, 'pay.run'), 'next' => date('Y-m')];
}
function a_payrollCreate(): array {
  $u = requireUser(); need(can($u, 'pay.run'));
  $m = monthArg();
  if (val('SELECT COUNT(*) FROM payroll_runs WHERE month = ?', [$m])) fail('month_exists', 409);
  $id = insert('payroll_runs', ['month' => $m, 'status' => 'draft', 'created_by' => $u['id'], 'created_at' => now(), 'updated_at' => now()]);
  computeRun($id);
  audit('payroll_created', $m);
  return ['id' => $id];
}
function a_payrollRun(): array {
  $u = requireUser(); need(can($u, 'pay.view'));
  $r = runRow((int) arg('id'));
  $lines = all('SELECT l.*, e.code, e.name, e.name_ar, e.title, e.status AS emp_status, e.bank_account, e.level FROM payroll_lines l JOIN employees e ON e.id = l.employee_id WHERE l.run_id = ? ORDER BY e.code', [$r['id']]);
  foreach ($lines as &$l) { $l['data'] = json_decode($l['data'], true); $l['adjustments'] = json_decode((string) $l['adjustments'], true) ?: []; }
  $r['totals'] = json_decode((string) $r['totals'], true);
  $r['request'] = $r['request_id'] ? one('SELECT id, status, step, chain FROM requests WHERE id = ?', [$r['request_id']]) : null;
  return ['run' => $r, 'lines' => $lines, 'can_run' => can($u, 'pay.run')];
}
function a_payrollRecalc(): array {
  $u = requireUser(); need(can($u, 'pay.run'));
  $r = runRow((int) arg('id')); need($r['status'] === 'draft', 'locked', 409);
  computeRun((int) $r['id']); audit('payroll_recalculated', $r['month']);
  return [];
}
function a_payrollAdjust(): array {
  $u = requireUser(); need(can($u, 'pay.run'));
  $l = one('SELECT * FROM payroll_lines WHERE id = ?', [(int) arg('line_id')]); if (!$l) fail('not_found', 404);
  $r = runRow((int) $l['run_id']); need($r['status'] === 'draft', 'locked', 409);
  $adj = [];
  foreach ((array) arg('adjustments', []) as $a) {
    $label = mb_substr(trim((string) ($a['label'] ?? '')), 0, 120); $amt = (float) ($a['amount'] ?? 0);
    if ($label === '' || $amt == 0.0) continue;
    $adj[] = ['label' => $label, 'amount' => round($amt, 2)];
  }
  $e = employeeRow((int) $l['employee_id']);
  update('payroll_lines', (int) $l['id'], ['adjustments' => json_encode($adj, JSON_UNESCAPED_UNICODE), 'data' => json_encode(payLine($e, $r['month'], $adj), JSON_UNESCAPED_UNICODE)]);
  update('payroll_runs', (int) $r['id'], ['totals' => json_encode(runTotals((int) $r['id'])), 'updated_at' => now()]);
  audit('payroll_adjusted', $r['month'], ['employee' => $e['code'], 'adjustments' => $adj]);
  return [];
}
function a_payrollSubmit(): array {
  $u = requireUser(); need(can($u, 'pay.run'));
  $r = runRow((int) arg('id')); need($r['status'] === 'draft', 'wrong_status', 409);
  computeRun((int) $r['id']);
  $t = runTotals((int) $r['id']);
  $rid = createRequest('payroll', (int) $u['id'], ['run_id' => (int) $r['id'], 'month' => $r['month'], 'people' => $t['people'], 'net' => $t['net'], 'reason' => str('note', 500)], (int) $u['id']);
  update('payroll_runs', (int) $r['id'], ['status' => 'submitted', 'request_id' => $rid, 'updated_at' => now()]);
  audit('payroll_submitted', $r['month'], $t);
  return ['request_id' => $rid];
}
/** Called by the approval engine. */
function payrollDecided(array $req, string $status): void {
  $d = json_decode((string) $req['data'], true) ?: [];
  $r = one('SELECT * FROM payroll_runs WHERE id = ?', [(int) ($d['run_id'] ?? 0)]); if (!$r || $r['status'] !== 'submitted') return;
  if ($status === 'approved') {
    update('payroll_runs', (int) $r['id'], ['status' => 'approved', 'approved_at' => now(), 'approved_by' => me()['id'] ?? null, 'updated_at' => now()]);
    audit('payroll_approved', $r['month']);
    notifyRole('finance', 'مرتبات ' . $r['month'] . ' اتعتمدت', 'حول المرتبات وبعدين علم عليها اتدفعت علشان القسائم توصل للموظفين', '#/payroll/' . $r['id']);
  } else {
    update('payroll_runs', (int) $r['id'], ['status' => 'draft', 'request_id' => null, 'updated_at' => now()]);
    audit('payroll_' . $status, $r['month']);
    if ($status === 'rejected') notifyRole('finance', 'مرتبات ' . $r['month'] . ' رجعت للتعديل', '', '#/payroll/' . $r['id']);
  }
}
function a_payrollPaid(): array {
  $u = requireUser(); need(can($u, 'pay.run'));
  $r = runRow((int) arg('id')); need($r['status'] === 'approved', 'wrong_status', 409);
  update('payroll_runs', (int) $r['id'], ['status' => 'paid', 'paid_at' => now(), 'updated_at' => now()]);
  audit('payroll_paid', $r['month']);
  foreach (all('SELECT employee_id FROM payroll_lines WHERE run_id = ?', [$r['id']]) as $l) notify((int) $l['employee_id'], 'قسيمة مرتب ' . $r['month'] . ' جاهزة', '', '#/payslips');
  return [];
}
/** Bank transfer sheet: code, name, account, net. */
function a_payrollExport(): void {
  $u = requireUser(); need(can($u, 'pay.view'));
  $r = runRow((int) ($_GET['id'] ?? 0)); need($r['status'] !== 'draft', 'not_approved', 409);
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="payroll-' . $r['month'] . '.csv"');
  echo "\xEF\xBB\xBF" . "code,name,bank_account,gross,deductions,net\n";
  foreach (all('SELECT l.data, e.code, e.name, e.bank_account FROM payroll_lines l JOIN employees e ON e.id = l.employee_id WHERE l.run_id = ? ORDER BY e.code', [$r['id']]) as $l) {
    $d = json_decode($l['data'], true);
    $cell = fn($v) => '"' . str_replace('"', '""', preg_replace('/^[=+\-@]/', "'$0", (string) $v)) . '"';
    echo implode(',', [$cell($l['code']), $cell($l['name']), $cell($l['bank_account']), $d['gross'], $d['total_deductions'], $d['net']]) . "\n";
  }
  audit('payroll_exported', $r['month']);
}
/** An employee's own payslips: only months that are paid. */
function a_payslips(): array {
  $u = requireUser();
  $id = (int) arg('employee_id', $u['id']);
  if ($id !== (int) $u['id']) need(can($u, 'pay.view'));
  $rows = all("SELECT l.data, r.month, r.paid_at FROM payroll_lines l JOIN payroll_runs r ON r.id = l.run_id WHERE l.employee_id = ? AND r.status = 'paid' ORDER BY r.month DESC", [$id]);
  foreach ($rows as &$r) $r['data'] = json_decode($r['data'], true);
  $e = employeeRow($id);
  return ['payslips' => $rows, 'employee' => ['code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title'], 'level' => $e['level'], 'hire_date' => $e['hire_date'], 'bank_account' => $e['bank_account']], 'company' => setting('company')];
}

/* ================= job levels ================= */
function a_levels(): array { requireUser(); return ['levels' => setting('levels') ?? []]; }
