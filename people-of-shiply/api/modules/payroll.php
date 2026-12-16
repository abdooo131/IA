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
  $all = all("SELECT * FROM employees WHERE status != 'left' AND role != 'legal' ORDER BY code");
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
  if ($n && $e['id'] != $u['id']) notify((int) $e['id'], tx('Your targets for ' . $month . ' were updated', 'أهدافك لشهر ' . $month . ' اتحدثت'), tx('Open My work to see the targets and how they count.', 'افتح صفحة شغلي تشوف الأهداف وإزاي بتتحسب'), '#/mymonth/' . $month);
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
  $people = $all ? all("SELECT * FROM employees WHERE status != 'left' AND role != 'legal' ORDER BY code") : array_merge([$u], array_filter(all("SELECT * FROM employees WHERE status != 'left' AND id != ?", [$u['id']]), fn($e) => canSeeEmployee($u, $e)));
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
  $att = null;
  if ($month <= date('Y-m')) {
    $att = attSummary((int) $e['id'], $month);
    // absence only counts from the go live date the CEO set (nothing counts while it is not set)
    $goLive = goLive() ?? '9999-12-31';
    $inRange = array_filter($att['days'], fn($d) => $d['day'] >= $start && $d['day'] <= $end && $d['day'] >= $goLive);
    // unpaid leave costs only the working days inside the range (weekends and holidays are not charged)
    $unpaid = count(array_filter($inRange, fn($d) => $d['state'] === 'leave' && $d['leave_type'] === 'unpaid'));
    if ($unpaid) $ded[] = ['k' => 'unpaid_leave', 'amount' => round($unpaid * $daily, 2), 'note' => $unpaid];
    // the penalties regulation applies only once the work rules are published, and only from the day they were
    $rp = setting('rules_policy') ?: []; $since = !empty($rp['published']) ? (string) ($rp['published_on'] ?? '') : null;
    $ruled = fn($d) => $since !== null && $since !== '' && $d['day'] >= $since;
    $absentDays = array_values(array_filter($inRange, fn($d) => $d['state'] === 'absent'));
    $absent = count($absentDays); $noShow = count(array_filter($absentDays, $ruled));
    // the day itself is unpaid when finance deducts absence; a no show under the regulation always costs no_show_days in all
    $unpaidAbsent = $p['deduct_absence'] ? $absent : $noShow;
    if ($unpaidAbsent) $ded[] = ['k' => 'absence', 'amount' => round($unpaidAbsent * $daily, 2), 'note' => $unpaidAbsent];
    $pen = penalties(); $penalty = [];
    if ($noShow && (float) $pen['no_show_days'] > 1) $penalty[] = ['k' => 'no_show_penalty', 'amount' => round($noShow * ((float) $pen['no_show_days'] - 1) * $daily, 2), 'note' => $noShow . ' × ' . ((float) $pen['no_show_days'] - 1)];
    // lateness in tiers (minutes after the start time): see settings > penalties. The first late_allowed in the month are free.
    $lateDays = array_values(array_filter($inRange, fn($d) => $d['state'] === 'late' && $ruled($d)));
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
    // working on an official holiday or the person's rest day: one extra day's pay per day by default (Egyptian Labour Law: double pay)
    $offWorked = array_values(array_filter($inRange, fn($d) => $d['state'] === 'off' && !empty($d['worked'])));
    $hwRate = (float) ($p['holiday_work_rate'] ?? 1.0);
    if ($offWorked && $hwRate > 0) { $earn[] = ['k' => 'holiday_work', 'amount' => round(count($offWorked) * $hwRate * $daily, 2), 'note' => count($offWorked) . ' × ' . $hwRate];
      $details['holiday_work'] = array_map(fn($d) => ['day' => $d['day'], 'holiday' => !empty($d['holiday'])], $offWorked); }
  }
  // approved overtime and expenses: this month's, plus any from an earlier month approved after that month's payroll was approved (paid once, shown "from <month>")
  $paidIds = paidRequestIds($month); $paidNow = []; $otRate = overtimeRates($e); // the person's own overtime rates, else the company's
  foreach (payableRequests($e, 'overtime', $month, $paidIds) as [$id, $d, $from]) {
    $ot = overtimeHours($e, $d);
    if ($ot['hours'] <= 0) { $details['overtime_skipped'][] = ['day' => $d['day'], 'why' => $ot['why']]; continue; }
    $earn[] = ['k' => 'overtime', 'amount' => round($ot['hours'] * $hourly * ($d['night'] ? $otRate['night'] : $otRate['day']), 2), 'note' => $d['day'] . ' · ' . $ot['hours'] . 'h' . ($from ? ' · from ' . $from : ''), 'req' => $id] + ($from ? ['from' => $from] : []);
    $paidNow[] = $id;
  }
  $reimb = 0.0; $lateReimb = [];
  foreach (payableRequests($e, 'expense', $month, $paidIds) as [$id, $d, $from]) {
    if ($from) $lateReimb[] = ['k' => 'expenses', 'amount' => round((float) $d['amount'], 2), 'note' => 'from ' . $from, 'from' => $from, 'req' => $id];
    else $reimb += (float) $d['amount'];
    $paidNow[] = $id;
  }
  // advances: the instalment, never more than what is still owed (advances ledger); a leaver's last pay takes the whole remaining balance
  $leaving = !empty($e['left_at']) && $e['left_at'] <= $to;
  foreach (advanceLedger((int) $e['id'], $month) as $a) {
    if ($a['remaining'] <= 0 || $month < $a['first_month']) continue;
    $amt = $leaving ? $a['remaining'] : min($a['per'], $a['remaining']);
    $ded[] = ['k' => 'advance', 'amount' => round($amt, 2), 'note' => $leaving ? 'final' : ($a['paid_count'] + 1) . '/' . $a['instalments'], 'req' => $a['id']];
  }
  foreach (shortageDeductions($e, $month, $daily) as $x) $ded[] = $x; // cash shortages decided in a case
  if (function_exists('clawbackDeductions')) foreach (clawbackDeductions($e, $month) as $x) $ded[] = $x; // commission clawback (modules/hrplus.php)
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
  foreach ($lateReimb as $x) $earn[] = $x;
  $gross = round(array_sum(array_column($earn, 'amount')), 2);
  $deductions = round(array_sum(array_column($ded, 'amount')), 2);
  // pay never goes below zero: anything left over is carried to next month and shown to finance
  $carry = max(0.0, round($deductions - $gross, 2));
  if ($carry > 0) { $ded[] = ['k' => 'carried_forward', 'amount' => -$carry, 'note' => 'next month']; $deductions = round($deductions - $carry, 2); }
  return ['earnings' => $earn, 'deductions' => $ded, 'gross' => $gross, 'total_deductions' => $deductions, 'net' => round($gross - $deductions, 2), 'carry_forward' => $carry,
    'employer_insurance' => $taxed ? round(min((float) $e['insured_wage'], (float) $p['ins_max_wage']) * (float) $p['ins_employer_rate'], 2) : 0.0,
    'taxed' => $taxed, 'daily_rate' => round($daily, 2), 'details' => $details, 'paid_requests' => $paidNow];
}

/** Overtime and expense request ids already carried by another month's run that is sent, approved or paid (so nothing is paid twice). */
function paidRequestIds(string $exceptMonth): array {
  $ids = [];
  foreach (all("SELECT l.data FROM payroll_lines l JOIN payroll_runs r ON r.id = l.run_id WHERE r.status IN ('submitted', 'approved', 'paid') AND r.month != ?", [$exceptMonth]) as $l)
    foreach ((json_decode((string) $l['data'], true)['paid_requests'] ?? []) as $id) $ids[(int) $id] = true;
  return $ids;
}
/** [id, data, from month or null] for the overtime or expense requests $month's pay should carry. */
function payableRequests(array $e, string $type, string $month, array $paidIds): array {
  $out = [];
  foreach (all("SELECT id, data FROM requests WHERE employee_id = ? AND type = ? AND status = 'approved' ORDER BY id", [$e['id'], $type]) as $r) {
    if (isset($paidIds[(int) $r['id']])) continue;
    $d = json_decode((string) $r['data'], true) ?: []; $m = substr((string) ($d['day'] ?? ''), 0, 7);
    if ($m === $month) { $out[] = [(int) $r['id'], $d, null]; continue; }
    // from an earlier month whose payroll was already approved or paid without it: paid now
    if ($m !== '' && $m < $month && val("SELECT COUNT(*) FROM payroll_runs WHERE month = ? AND status IN ('approved', 'paid')", [$m])) $out[] = [(int) $r['id'], $d, $m];
  }
  return $out;
}
/** Overtime hours that can be paid: none on a day on leave or with no attendance; capped at check out minus the shift end. */
function overtimeHours(array $e, array $d): array {
  $day = (string) $d['day'];
  if (onLeave((int) $e['id'], $day)) return ['hours' => 0, 'why' => 'on_leave'];
  $r = one('SELECT check_in, check_out FROM attendance WHERE employee_id = ? AND day = ?', [$e['id'], $day]);
  if (!$r || !$r['check_in']) return ['hours' => 0, 'why' => 'no_attendance'];
  $h = (float) $d['hours'];
  if ($r['check_out']) {
    [, $end] = shiftWindow($e, $day);
    $cap = isWorkDay($day, $e) ? (strtotime($r['check_out']) - $end) / 3600 : (strtotime($r['check_out']) - strtotime($r['check_in'])) / 3600;
    $h = min($h, max(0, floor($cap * 4) / 4)); // to the quarter hour
  }
  return ['hours' => $h, 'why' => $h > 0 ? null : 'no_extra_time'];
}

/** Every approved advance of one person: amount, instalment, what payroll has taken (approved or paid runs) and what is still owed. */
function advanceLedger(int $empId, ?string $beforeMonth = null): array {
  $taken = []; $payments = [];
  // the ledger counts approved or paid runs; a payroll being prepared for $beforeMonth also counts earlier runs still in draft, so an instalment is never taken twice
  $st = $beforeMonth === null ? "r.status IN ('approved', 'paid')" : 'r.month < ?';
  foreach (all("SELECT l.data, r.month, r.status FROM payroll_lines l JOIN payroll_runs r ON r.id = l.run_id WHERE l.employee_id = ? AND $st ORDER BY r.month", $beforeMonth === null ? [$empId] : [$empId, $beforeMonth]) as $l) {
    foreach ((json_decode((string) $l['data'], true)['deductions'] ?? []) as $x) if (($x['k'] ?? '') === 'advance' && !empty($x['req'])) {
      $taken[(int) $x['req']] = ($taken[(int) $x['req']] ?? 0) + (float) $x['amount'];
      $payments[(int) $x['req']][] = ['month' => $l['month'], 'amount' => (float) $x['amount'], 'run_status' => $l['status']];
    }
  }
  $out = [];
  foreach (all("SELECT id, data, updated_at FROM requests WHERE employee_id = ? AND type = 'advance' AND status = 'approved' ORDER BY id", [$empId]) as $r) {
    $d = json_decode((string) $r['data'], true) ?: []; $n = max(1, (int) ($d['instalments'] ?? 1)); $amt = (float) ($d['amount'] ?? 0);
    $paid = round($taken[(int) $r['id']] ?? 0, 2);
    $out[] = ['id' => (int) $r['id'], 'amount' => $amt, 'instalments' => $n, 'per' => round($amt / $n, 2), 'approved_at' => $r['updated_at'],
      'first_month' => date('Y-m', strtotime(substr((string) $r['updated_at'], 0, 7) . '-01 +1 month')), // repayments start the month after approval
      'paid' => $paid, 'paid_count' => count($payments[(int) $r['id']] ?? []), 'remaining' => max(0, round($amt - $paid, 2)), 'payments' => $payments[(int) $r['id']] ?? [], 'reason' => $d['reason'] ?? ''];
  }
  return $out;
}
/** What a person still owes on advances, in total (final settlement and last payroll). */
function advanceRemaining(int $empId): float { return round(array_sum(array_column(advanceLedger($empId), 'remaining')), 2); }
/** The advances ledger: finance, HR and the CEO see everyone; each person sees their own. */
function a_advances(): array {
  $u = requireUser();
  $id = (int) arg('employee_id', 0);
  $all = can($u, 'pay.view');
  if ($id && $id !== (int) $u['id']) need($all);
  $people = $id ? [employeeRow($id)] : ($all && arg('all') ? all("SELECT * FROM employees WHERE id IN (SELECT employee_id FROM requests WHERE type = 'advance' AND status = 'approved') ORDER BY code") : [$u]);
  $rows = [];
  foreach ($people as $e) foreach (advanceLedger((int) $e['id']) as $a) $rows[] = $a + ['employee_id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'left_at' => $e['left_at']];
  return ['advances' => $rows, 'total_remaining' => round(array_sum(array_column($rows, 'remaining')), 2), 'can_all' => $all];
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
  foreach (all("SELECT * FROM employees WHERE hire_date <= ? AND ((left_at IS NULL OR left_at = '') AND status != 'left' OR left_at >= ?) AND (basic > 0 OR allowances > 0) AND role != 'legal' ORDER BY code", [$to, $from]) as $e) {
    $l = $old[$e['id']] ?? null; $adj = $l ? (json_decode((string) $l['adjustments'], true) ?: []) : [];
    $row = ['data' => json_encode(payLine($e, $m, $adj), JSON_UNESCAPED_UNICODE), 'adjustments' => json_encode($adj, JSON_UNESCAPED_UNICODE)];
    if ($l) update('payroll_lines', (int) $l['id'], $row); else insert('payroll_lines', $row + ['run_id' => $runId, 'employee_id' => $e['id']]);
    $seen[] = (int) $e['id'];
  }
  foreach ($old as $empId => $l) if (!in_array((int) $empId, $seen, true)) q('DELETE FROM payroll_lines WHERE id = ?', [$l['id']]);
  update('payroll_runs', $runId, ['totals' => json_encode(runTotals($runId)), 'updated_at' => now()]);
}

/** A month is closed for payroll once its last day is over, unless the CEO allowed an early run for it (with a reason, audited). */
function payrollMonthOpen(string $m): bool {
  if ($m < date('Y-m')) return true;
  return isset((setting('payroll_early') ?: [])[$m]);
}
function a_payrollEarly(): array {
  $u = requireUser(); need(hasRole($u, 'ceo'), 'ceo_only');
  $m = monthArg(); $reason = str('reason', 500);
  if ($m < date('Y-m')) fail('month_ended', 409);
  $early = setting('payroll_early') ?: [];
  if (arg('early', 1) && !in_array((string) arg('early', 1), ['0', 'false'], true)) {
    if ($reason === '') fail('missing_reason');
    $early[$m] = ['by' => (int) $u['id'], 'at' => now(), 'reason' => $reason];
    audit('payroll_early_allowed', $m, ['reason' => $reason]);
    notifyRole('finance', tx('The CEO allowed the ' . $m . ' payroll before the month ends', 'الرئيس التنفيذي سمح بمرتبات ' . $m . ' قبل آخر الشهر'), $reason, '#/payroll');
  } else { unset($early[$m]); audit('payroll_early_withdrawn', $m); }
  setSetting('payroll_early', $early);
  return ['early' => $early];
}
function a_payrollRuns(): array {
  $u = requireUser(); need(can($u, 'pay.view'));
  $runs = all('SELECT * FROM payroll_runs ORDER BY month DESC');
  foreach ($runs as &$r) $r['totals'] = json_decode((string) $r['totals'], true);
  return ['runs' => $runs, 'can_run' => can($u, 'pay.run'), 'next' => prevMonth(date('Y-m')), 'early' => setting('payroll_early') ?: [], 'can_early' => hasRole($u, 'ceo')];
}
function a_payrollCreate(): array {
  $u = requireUser(); need(can($u, 'pay.run'));
  $m = monthArg();
  if (val('SELECT COUNT(*) FROM payroll_runs WHERE month = ?', [$m])) fail('month_exists', 409);
  if (!payrollMonthOpen($m)) fail('month_not_ended', 409); // late absences and the merchant upload would be missed
  try { $id = insert('payroll_runs', ['month' => $m, 'status' => 'draft', 'created_by' => $u['id'], 'created_at' => now(), 'updated_at' => now()]); }
  catch (PDOException $e) { if (isDuplicateKey($e)) fail('month_exists', 409); throw $e; } // someone started the same month at the same moment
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
  if (!payrollMonthOpen($r['month'])) fail('month_not_ended', 409);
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
    notifyRole('finance', tx('Payroll for ' . monthEn($r['month']) . ' is approved', 'مرتبات ' . monthAr($r['month']) . ' اتعتمدت'), tx('Transfer the salaries, then mark it paid so everyone gets their payslip.', 'حول المرتبات وبعدين علم عليها اتدفعت علشان القسائم توصل للموظفين'), '#/payroll/' . $r['id']);
  } else {
    update('payroll_runs', (int) $r['id'], ['status' => 'draft', 'request_id' => null, 'updated_at' => now()]);
    audit('payroll_' . $status, $r['month']);
    if ($status === 'rejected') { $note = (string) (val("SELECT note FROM request_actions WHERE request_id = ? AND action = 'rejected' ORDER BY id DESC LIMIT 1", [(int) ($req['id'] ?? 0)]) ?? '');
      notifyRole('finance', tx('Payroll ' . $r['month'] . ' came back for changes', 'مرتبات ' . $r['month'] . ' رجعت للتعديل'), $note !== '' ? tx('The CEO says: ' . $note, 'الرئيس التنفيذي بيقول: ' . $note) : '', '#/payroll/' . $r['id']); }
  }
}
function a_payrollPaid(): array {
  $u = requireUser(); need(can($u, 'pay.run'));
  $r = runRow((int) arg('id')); need($r['status'] === 'approved', 'wrong_status', 409);
  update('payroll_runs', (int) $r['id'], ['status' => 'paid', 'paid_at' => now(), 'updated_at' => now()]);
  audit('payroll_paid', $r['month']);
  foreach (all('SELECT employee_id FROM payroll_lines WHERE run_id = ?', [$r['id']]) as $l) notify((int) $l['employee_id'], tx('Your payslip for ' . monthEn($r['month']) . ' is ready', 'قسيمة مرتب ' . monthAr($r['month']) . ' جاهزة'), tx('Thank you for your work this month.', 'شكرا على مجهودك الشهر ده'), '#/payslips', 'payslip');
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
