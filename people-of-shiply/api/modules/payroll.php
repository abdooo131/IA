<?php
// People of Shiply: job levels, KPIs (monthly upload plus numbers the system already knows),
// sales commission, and payroll with payslips. Every rate here is a setting finance can change.
declare(strict_types=1);

/* ================= KPIs ================= */
function metricCatalogue(): array { $o = []; foreach (setting('kpis')['metrics'] ?? [] as $m) $o[$m['key']] = $m; return $o; }
/** This person's KPIs with weights, from their own pay plan. Without a plan they only see attendance, with no bonus attached. */
function kpiMetricsFor(array $e): array {
  $cat = metricCatalogue(); $plan = employeePlan($e); $out = [];
  foreach ($plan['kpis'] as $k) if (isset($cat[$k['key']])) $out[] = $cat[$k['key']] + ['weight' => (float) $k['weight']];
  if (!$out && isset($cat['attendance_rate'])) $out[] = $cat['attendance_rate'] + ['weight' => 0.0];
  return $out;
}
function prevMonth(string $m): string { return date('Y-m', strtotime("$m-01 -1 month")); }
/** Which shipping month this is for a merchant: 1 = the first month it shipped. Null before it ships. */
function shipIndex(int $dealId, string $month): ?int {
  $first = val('SELECT MIN(month) FROM merchant_months WHERE deal_id = ? AND (shipments > 0 OR revenue > 0)', [$dealId]);
  if (!$first || $first > $month) return null;
  return ((int) substr($month, 0, 4) * 12 + (int) substr($month, 5, 2)) - ((int) substr($first, 0, 4) * 12 + (int) substr($first, 5, 2)) + 1;
}
function merchantMonth(int $dealId, string $month): ?array { return one('SELECT shipments, revenue FROM merchant_months WHERE deal_id = ? AND month = ?', [$dealId, $month]) ?: null; }
function merchantsUploaded(string $month): bool { return (bool) val('SELECT COUNT(*) FROM merchant_months WHERE month = ?', [$month]); }
/** Numbers People of Shiply works out itself, so nobody types them. Null = not known yet (for example the merchant upload is not in). */
function kpiSystemValue(array $e, string $key, string $month): ?float {
  switch ($key) {
    case 'attendance_rate': return (float) attSummary((int) $e['id'], $month)['summary']['rate'];
    case 'new_clients': return (float) val("SELECT COUNT(*) FROM deals WHERE owner_id = ? AND status = 'won' AND verified_at LIKE ?", [$e['id'], "$month-%"]);
    case 'leads_contacted': return (float) val("SELECT COUNT(DISTINCT lead_id) FROM lead_activities WHERE actor_id = ? AND kind IN ('call','meeting','visit','whatsapp','email') AND at LIKE ?", [$e['id'], "$month-%"]);
    case 'offers_sent': return (float) val("SELECT COUNT(*) FROM audit WHERE actor_id = ? AND action IN ('deal_offer_sent','deal_contract_issued') AND at LIKE ?", [$e['id'], "$month-%"]);
  }
  if (!merchantsUploaded($month)) return null;
  switch ($key) {
    case 'revenue_new_clients':
      $n = (int) (employeePlan($e)['commission']['new_months'] ?? 2); $t = 0.0;
      foreach (all("SELECT id FROM deals WHERE owner_id = ? AND status = 'won'", [$e['id']]) as $d) { $i = shipIndex((int) $d['id'], $month); $mm = merchantMonth((int) $d['id'], $month); if ($i !== null && $i <= $n && $mm) $t += (float) $mm['revenue']; }
      return $t;
    case 'am_volume': return (float) val("SELECT COALESCE(SUM(m.shipments), 0) FROM merchant_months m JOIN deals d ON d.id = m.deal_id WHERE d.am_id = ? AND m.month = ?", [$e['id'], $month]);
    case 'am_asp':
      $r = one("SELECT COALESCE(SUM(m.shipments), 0) AS s, COALESCE(SUM(m.revenue), 0) AS r FROM merchant_months m JOIN deals d ON d.id = m.deal_id WHERE d.am_id = ? AND m.month = ?", [$e['id'], $month]);
      return $r['s'] > 0 ? round($r['r'] / $r['s'], 2) : null;
    case 'am_churn':
      $prev = all("SELECT m.deal_id FROM merchant_months m JOIN deals d ON d.id = m.deal_id WHERE d.am_id = ? AND m.month = ? AND m.shipments > 0", [$e['id'], prevMonth($month)]);
      if (!$prev) return 0.0;
      $lost = 0; foreach ($prev as $p) { $mm = merchantMonth((int) $p['deal_id'], $month); if (!$mm || (int) $mm['shipments'] === 0) $lost++; }
      return round(100 * $lost / count($prev), 1);
  }
  return null;
}
/** Every KPI with value, target, weight and how it is scored, so the employee sees exactly how the number came out. */
function kpiFor(array $e, string $month): array {
  $cap = (float) (setting('bonus')['kpi_cap'] ?? 1.2);
  $stored = [];
  foreach (all('SELECT metric, value, target FROM kpi_values WHERE employee_id = ? AND month = ?', [$e['id'], $month]) as $r) $stored[$r['metric']] = $r;
  $rows = [];
  foreach (kpiMetricsFor($e) as $m) {
    $sys = ($m['source'] ?? 'upload') === 'system';
    $v = $sys ? kpiSystemValue($e, $m['key'], $month) : (isset($stored[$m['key']]['value']) ? (float) $stored[$m['key']]['value'] : null);
    $t = isset($stored[$m['key']]['target']) && $stored[$m['key']]['target'] !== null ? (float) $stored[$m['key']]['target'] : null;
    $lower = !empty($m['lower_better']);
    $ach = null;
    if ($v !== null && $t !== null && ($t > 0 || $lower)) $ach = $lower ? ($v <= 0 ? $cap : ($t <= 0 ? 0.0 : $t / $v)) : $v / $t;
    $counted = $ach === null ? null : round(min($cap, max(0, $ach)), 3);
    $rows[] = ['key' => $m['key'], 'label' => $m['label'], 'label_ar' => $m['label_ar'], 'unit' => $m['unit'] ?? '', 'source' => $m['source'] ?? 'upload', 'lower_better' => $lower,
      'how' => $m['how'] ?? '', 'how_ar' => $m['how_ar'] ?? '', 'weight' => (float) ($m['weight'] ?? 0), 'value' => $v, 'target' => $t,
      'achievement' => $ach === null ? null : round($ach, 3), 'counted' => $counted, 'points' => $counted === null ? null : round($counted * (float) ($m['weight'] ?? 0), 2)];
  }
  return $rows;
}
/** Weighted KPI score and the bonus it earns: bonus_pct of basic × score, nothing below the gate. */
function kpiScore(array $e, string $month, ?array $rows = null): array {
  $rows = $rows ?? kpiFor($e, $month); $b = setting('bonus'); $plan = employeePlan($e);
  $weighted = array_values(array_filter($rows, fn($r) => $r['weight'] > 0));
  $out = ['has_plan' => (bool) $weighted, 'gate' => (float) ($b['gate'] ?? 0.8), 'cap' => (float) ($b['kpi_cap'] ?? 1.2), 'bonus_pct' => (float) $plan['bonus_pct'],
    'basic' => (float) $e['basic'], 'max_bonus' => round((float) $e['basic'] * (float) $plan['bonus_pct'], 2), 'score' => null, 'complete' => false, 'missing' => [], 'amount' => 0.0, 'passed' => false];
  if (!$weighted) return $out;
  $tw = array_sum(array_column($weighted, 'weight'));
  foreach ($weighted as $r) if ($r['counted'] === null) $out['missing'][] = ['key' => $r['key'], 'label' => $r['label'], 'label_ar' => $r['label_ar'], 'why' => $r['target'] === null ? 'no_target' : 'no_value'];
  $out['complete'] = !$out['missing'];
  if (!$out['complete'] || $tw <= 0) return $out;
  $out['score'] = round(array_sum(array_map(fn($r) => $r['counted'] * $r['weight'], $weighted)) / $tw, 3);
  $out['passed'] = $out['score'] >= $out['gate'];
  $out['amount'] = $out['passed'] ? round($out['basic'] * $out['bonus_pct'] * $out['score'], 2) : 0.0;
  return $out;
}
function monthArg(): string { $m = str('month', 7); return preg_match('/^\d{4}-\d{2}$/', $m) ? $m : date('Y-m'); }
/** People whose KPIs $u may look at and set targets for: their own team, or everyone with kpi.manage. */
function kpiPeople(array $u): array {
  $all = all("SELECT * FROM employees WHERE status != 'left' ORDER BY code");
  if (can($u, 'kpi.manage') || hasRole($u, 'ceo')) return array_values(array_filter($all, fn($e) => $e['id'] != $u['id'] || hasRole($u, 'ceo')));
  return array_values(array_filter($all, fn($e) => $e['id'] != $u['id'] && canSeeEmployee($u, $e)));
}

function a_kpis(): array {
  $u = requireUser(); $month = monthArg();
  $mine = kpiFor($u, $month);
  $out = ['month' => $month, 'mine' => $mine, 'my_score' => kpiScore($u, $month, $mine), 'can_upload' => can($u, 'kpi.manage'), 'metrics' => array_values(metricCatalogue()),
    'merchants_uploaded' => merchantsUploaded($month), 'bonus' => setting('bonus')];
  $payView = can($u, 'pay.view');
  $out['team'] = array_map(function ($e) use ($month, $payView) {
    $k = kpiFor($e, $month); $s = kpiScore($e, $month, $k);
    if (!$payView) unset($s['basic'], $s['max_bonus'], $s['amount']); // a manager or admin sees the score, not the salary behind it
    return ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'role' => $e['role'], 'title' => $e['title'], 'kpis' => $k, 'score' => $s];
  }, kpiPeople($u));
  $out['team'] = array_values(array_filter($out['team'], fn($p) => array_sum(array_column($p['kpis'], 'weight')) > 0 || count($p['kpis']) > 1));
  return $out;
}

/** Monthly targets, typed by the line manager (or HR, finance, CEO). Values for 'upload' KPIs can be typed here too. */
function a_kpiTargets(): array {
  $u = requireUser(); $month = monthArg();
  $e = employeeRow((int) arg('employee_id'));
  need(can($u, 'kpi.manage') || hasRole($u, 'ceo') || ($e['id'] != $u['id'] && canSeeEmployee($u, $e)));
  if ((int) $e['id'] === (int) $u['id'] && !hasRole($u, 'ceo')) fail('not_self', 403); // your own targets and numbers are set by someone else
  $cat = metricCatalogue(); $n = 0;
  foreach ((array) arg('rows', []) as $r) {
    $key = (string) ($r['key'] ?? ''); if (!isset($cat[$key])) continue;
    $row = [];
    if (array_key_exists('target', $r)) $row['target'] = $r['target'] === '' || $r['target'] === null ? null : (float) $r['target'];
    if (array_key_exists('value', $r) && ($cat[$key]['source'] ?? 'upload') !== 'system') $row['value'] = $r['value'] === '' || $r['value'] === null ? null : (float) $r['value'];
    if (!$row) continue;
    $old = one('SELECT * FROM kpi_values WHERE month = ? AND employee_id = ? AND metric = ?', [$month, $e['id'], $key]);
    $row += ['uploaded_by' => $u['id'], 'at' => now()];
    if ($old) update('kpi_values', (int) $old['id'], $row); else insert('kpi_values', $row + ['month' => $month, 'employee_id' => $e['id'], 'metric' => $key]);
    $n++;
  }
  audit('kpi_targets', $e['code'] . ' ' . $month, ['rows' => $n]);
  if ($n && $e['id'] != $u['id']) notify((int) $e['id'], 'أهدافك لشهر ' . $month . ' اتحدثت', 'افتح صفحة شهري تشوف الأهداف وإزاي بتتحسب', '#/mymonth/' . $month);
  return ['saved' => $n];
}

/** Upload rows from the main system: code, metric, value, target (CSV text or a list). */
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
  $cat = metricCatalogue();
  $ok = 0; $errors = [];
  foreach ($rows as $n => $r) {
    $code = strtoupper(trim((string) ($r['code'] ?? ''))); $metric = trim((string) ($r['metric'] ?? ''));
    $e = one('SELECT id FROM employees WHERE UPPER(code) = ?', [$code]);
    if (!$e) { $errors[] = ['row' => $n + 1, 'error' => 'unknown_code', 'code' => $code]; continue; }
    if ((int) $e['id'] === (int) $u['id']) { $errors[] = ['row' => $n + 1, 'error' => 'not_self', 'code' => $code]; continue; }
    if (!isset($cat[$metric])) { $errors[] = ['row' => $n + 1, 'error' => 'unknown_metric', 'metric' => $metric]; continue; }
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
/** One person's commission for a month, merchant by merchant: new_rate in the first shipping months, then portfolio_rate. */
function commissionFor(array $e, string $month): array {
  $plan = employeePlan($e)['commission'];
  $out = ['eligible' => false, 'amount' => 0.0, 'lines' => [], 'plan' => $plan, 'uploaded' => merchantsUploaded($month), 'new_total' => 0.0, 'portfolio_total' => 0.0];
  if ((float) $plan['new_rate'] <= 0 && (float) $plan['portfolio_rate'] <= 0) return $out;
  $out['eligible'] = true;
  $col = $plan['basis'] === 'account' ? 'am_id' : 'owner_id';
  foreach (all("SELECT id, number, client, contract_no FROM deals WHERE $col = ? AND status = 'won' ORDER BY client", [$e['id']]) as $d) {
    $mm = merchantMonth((int) $d['id'], $month); $i = shipIndex((int) $d['id'], $month);
    $phase = $i === null ? 'not_shipping' : ($i <= (int) $plan['new_months'] ? 'new' : ((float) $plan['portfolio_rate'] > 0 ? 'portfolio' : 'ended'));
    $rate = $phase === 'new' ? (float) $plan['new_rate'] : ($phase === 'portfolio' ? (float) $plan['portfolio_rate'] : 0.0);
    $rev = $mm ? (float) $mm['revenue'] : 0.0;
    $amt = round($rev * $rate, 2);
    $out['lines'][] = ['deal_id' => (int) $d['id'], 'client' => $d['client'], 'contract_no' => $d['contract_no'], 'month_no' => $i, 'shipments' => $mm ? (int) $mm['shipments'] : 0,
      'revenue' => $rev, 'phase' => $phase, 'rate' => $rate, 'amount' => $amt];
    if ($phase === 'new') $out['new_total'] += $amt; elseif ($phase === 'portfolio') $out['portfolio_total'] += $amt;
  }
  $out['new_total'] = round($out['new_total'], 2); $out['portfolio_total'] = round($out['portfolio_total'], 2);
  $out['amount'] = round($out['new_total'] + $out['portfolio_total'], 2);
  return $out;
}
function a_commission(): array {
  $u = requireUser(); $month = monthArg();
  $all = can($u, 'pay.view') || hasRole($u, 'sales_manager', 'ceo');
  $people = $all ? all("SELECT * FROM employees WHERE status != 'left' ORDER BY code") : array_merge([$u], array_filter(all("SELECT * FROM employees WHERE status != 'left' AND id != ?", [$u['id']]), fn($e) => canSeeEmployee($u, $e)));
  $rows = [];
  foreach ($people as $e) { $c = commissionFor($e, $month); if ($c['eligible']) $rows[] = ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title']] + $c; }
  return ['month' => $month, 'rows' => $rows, 'uploaded' => merchantsUploaded($month), 'can_upload' => can($u, 'kpi.manage')];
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
  $details = ['late' => [], 'absent' => []];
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
    $pen = penalties(); $penalty = [];
    // a no show without excuse costs no_show_days in all: the unpaid day above plus the rest as a penalty
    if ($absent && (float) $pen['no_show_days'] > 1) $penalty[] = ['k' => 'no_show_penalty', 'amount' => round($absent * ((float) $pen['no_show_days'] - 1) * $daily, 2), 'note' => $absent . ' × ' . ((float) $pen['no_show_days'] - 1)];
    // lateness in tiers (minutes after the start time): see settings > penalties. The first late_allowed in the month are free.
    $lateDays = array_values(array_filter($inRange, fn($d) => $d['state'] === 'late'));
    $allowed = (int) $att['summary']['late_allowed']; $lateSum = 0.0;
    foreach ($lateDays as $i => $d) { $rate = lateRate((int) $d['late_minutes']); $amt = $i < $allowed ? 0 : round($rate * $daily, 2); $lateSum += $amt;
      $details['late'][] = ['day' => $d['day'], 'minutes' => $d['late_minutes'], 'free' => $i < $allowed, 'rate' => $rate, 'amount' => $amt]; }
    if ($lateSum > 0) $penalty[] = ['k' => 'lateness', 'amount' => round($lateSum, 2), 'note' => max(0, count($lateDays) - $allowed)];
    // the monthly cap on penalty deductions, only when switched on (off by the CEO's decision; the lawyer to confirm)
    $penTotal = array_sum(array_column($penalty, 'amount'));
    if (!empty($pen['cap_enabled']) && $penTotal > (float) $pen['cap_days'] * $daily) {
      $details['penalty_cap'] = ['before' => round($penTotal, 2), 'cap' => round((float) $pen['cap_days'] * $daily, 2)];
      $f = ((float) $pen['cap_days'] * $daily) / $penTotal; foreach ($penalty as &$x) $x['amount'] = round($x['amount'] * $f, 2); unset($x);
    }
    foreach ($penalty as $x) $ded[] = $x;
    $details['absent'] = array_values(array_map(fn($d) => $d['day'], array_filter($inRange, fn($d) => $d['state'] === 'absent')));
    // flexible hours: missing hours against the weekly total (only when finance turns the rate on)
    $s = $att['summary'];
    if ($s['flex']) { $details['hours'] = ['worked' => $s['hours'], 'required' => $s['hours_required']];
      $short = max(0, (float) $s['hours_required'] - (float) $s['hours']);
      if ($short > 0 && (float) $p['flex_short_hour_rate'] > 0) $ded[] = ['k' => 'short_hours', 'amount' => round($short * $hourly * (float) $p['flex_short_hour_rate'], 2), 'note' => round($short, 1)]; }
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
  foreach (shortageDeductions($e, $month, $daily) as $x) $ded[] = $x; // cash shortages decided in a case
  $comm = commissionFor($e, $month);
  if (!empty($comm['amount'])) $earn[] = ['k' => 'commission', 'amount' => $comm['amount'], 'note' => count(array_filter($comm['lines'], fn($l) => $l['amount'] > 0))];
  if ($comm['eligible']) $details['commission'] = ['lines' => array_values(array_filter($comm['lines'], fn($l) => $l['amount'] > 0 || $l['revenue'] > 0)), 'plan' => $comm['plan']];
  $kr = kpiFor($e, $month); $ks = kpiScore($e, $month, $kr);
  if ($ks['has_plan']) $details['kpi'] = ['rows' => $kr, 'score' => $ks];
  if ($ks['amount'] > 0) $earn[] = ['k' => 'kpi_bonus', 'amount' => $ks['amount'], 'note' => round($ks['score'] * 100) . '%'];
  // what did not fit in last month's pay is collected now (from the previous approved or paid run)
  $prevMonth = date('Y-m', strtotime($month . '-01 -1 month'));
  $prev = one("SELECT l.data FROM payroll_lines l JOIN payroll_runs r ON r.id = l.run_id WHERE r.month = ? AND r.status IN ('approved', 'paid') AND l.employee_id = ?", [$prevMonth, $e['id']]);
  $prevCarry = $prev ? (float) (json_decode((string) $prev['data'], true)['carry_forward'] ?? 0) : 0.0;
  if ($prevCarry > 0) $ded[] = ['k' => 'carried_from_last_month', 'amount' => round($prevCarry, 2), 'note' => $prevMonth];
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
  // pay never goes below zero: anything left over is carried to next month and shown to finance
  $carry = max(0.0, round($deductions - $gross, 2));
  if ($carry > 0) { $ded[] = ['k' => 'carried_forward', 'amount' => -$carry, 'note' => 'next month']; $deductions = round($deductions - $carry, 2); }
  return ['earnings' => $earn, 'deductions' => $ded, 'gross' => $gross, 'total_deductions' => $deductions, 'net' => round($gross - $deductions, 2), 'carry_forward' => $carry,
    'employer_insurance' => $taxed ? round(min((float) $e['insured_wage'], (float) $p['ins_max_wage']) * (float) $p['ins_employer_rate'], 2) : 0.0,
    'taxed' => $taxed, 'daily_rate' => round($daily, 2), 'details' => $details];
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
  foreach (all("SELECT * FROM employees WHERE hire_date <= ? AND ((left_at IS NULL OR left_at = '') AND status != 'left' OR left_at >= ?) AND (basic > 0 OR allowances > 0) ORDER BY code", [$to, $from]) as $e) {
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
  salaryViewed('payroll_run', (string) $r['month']);
  $lines = all('SELECT l.*, e.code, e.name, e.name_ar, e.title, e.status AS emp_status, e.bank_account, e.level FROM payroll_lines l JOIN employees e ON e.id = l.employee_id WHERE l.run_id = ? ORDER BY e.code', [$r['id']]);
  foreach ($lines as &$l) { $l['data'] = json_decode($l['data'], true); $l['adjustments'] = json_decode((string) $l['adjustments'], true) ?: []; if (!seesFullBank($u)) $l['bank_account'] = maskBank($l['bank_account']); }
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
  if ((int) $l['employee_id'] === (int) $u['id']) fail('not_self', 403); // nobody adjusts their own pay line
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
  q('UPDATE payroll_lines SET bank_account = (SELECT bank_account FROM employees WHERE employees.id = payroll_lines.employee_id) WHERE run_id = ?', [$r['id']]);
  $t = runTotals((int) $r['id']);
  // the CEO sees every manual adjustment, not only the totals
  $adjList = [];
  foreach (all("SELECT l.adjustments, e.code, e.name FROM payroll_lines l JOIN employees e ON e.id = l.employee_id WHERE l.run_id = ? AND l.adjustments IS NOT NULL AND l.adjustments NOT IN ('', '[]')", [$r['id']]) as $a)
    foreach (json_decode((string) $a['adjustments'], true) ?: [] as $x) $adjList[] = $a['code'] . ' ' . $a['name'] . ': ' . $x['label'] . ' ' . $x['amount'];
  $rid = createRequest('payroll', (int) $u['id'], ['run_id' => (int) $r['id'], 'month' => $r['month'], 'people' => $t['people'], 'net' => $t['net'], 'adjustments' => $adjList, 'reason' => str('note', 500)], (int) $u['id']);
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
  $r = runRow((int) ($_GET['id'] ?? 0)); need(in_array($r['status'], ['approved', 'paid'], true), 'not_approved', 409);
  salaryViewed('payroll_export', (string) $r['month']);
  // a bank file with an empty account sends money nowhere: list who is missing instead
  // the bank account is the one frozen when the run was sent for approval, so a later edit cannot redirect a salary
  $missing = array_column(all("SELECT e.code FROM payroll_lines l JOIN employees e ON e.id = l.employee_id WHERE l.run_id = ? AND (COALESCE(l.bank_account, e.bank_account) IS NULL OR TRIM(COALESCE(l.bank_account, e.bank_account)) = '')", [$r['id']]), 'code');
  if ($missing && empty($_GET['force'])) fail('missing_bank:' . implode(', ', array_slice($missing, 0, 20)), 409);
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="payroll-' . $r['month'] . '.csv"');
  echo "\xEF\xBB\xBF" . "code,name,bank_account,gross,deductions,net\n";
  foreach (all('SELECT l.data, e.code, e.name, COALESCE(l.bank_account, e.bank_account) AS bank_account FROM payroll_lines l JOIN employees e ON e.id = l.employee_id WHERE l.run_id = ? ORDER BY e.code', [$r['id']]) as $l) {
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
  if ($id !== (int) $u['id']) { need(can($u, 'pay.view')); salaryViewed('payslips', (string) val('SELECT code FROM employees WHERE id = ?', [$id])); }
  $rows = all("SELECT l.data, r.month, r.paid_at FROM payroll_lines l JOIN payroll_runs r ON r.id = l.run_id WHERE l.employee_id = ? AND r.status = 'paid' ORDER BY r.month DESC", [$id]);
  foreach ($rows as &$r) $r['data'] = json_decode($r['data'], true);
  $e = employeeRow($id);
  return ['payslips' => $rows, 'employee' => ['code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title'], 'level' => $e['level'], 'hire_date' => $e['hire_date'], 'bank_account' => seesFullBank($u) ? $e['bank_account'] : maskBank($e['bank_account'])], 'company' => setting('company')];
}

/* ================= job levels ================= */
function a_levels(): array { requireUser(); return ['levels' => setting('levels') ?? []]; }
