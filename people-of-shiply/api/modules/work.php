<?php
// People of Shiply: the company structure (one grade scale, a ladder per department), each person's own pay plan,
// the monthly merchant numbers, the discipline register, the live work rules policy and "My work",
// the page where every employee sees everything that decides their pay.
declare(strict_types=1);

/* ================= structure ================= */
function jobTitle(?string $key): ?array { foreach (setting('job_titles') ?? [] as $t) if ($t['key'] === $key) return $t; return null; }
function gradeInfo(?string $code): ?array { foreach (setting('levels') ?? [] as $l) if ($l['code'] === $code) return $l; return null; }
function gradeRank(?string $code): int { foreach (setting('levels') ?? [] as $i => $l) if ($l['code'] === $code) return $i + 1; return 0; }
/** The grade scale as saved from Settings: G1 to G10 always stay (more may be added), codes are unique, each has a name,
    and a pay band from is never above its band to. Sorted from G1 up, which is the order gradeRank() reads. */
function cleanLevels($v): array {
  if (!is_array($v) || !array_is_list($v)) fail('bad_value');
  $out = []; $seen = [];
  foreach ($v as $l) {
    if (!is_array($l)) fail('bad_value');
    $code = strtoupper(trim((string) ($l['code'] ?? ''))); if ($code === '') continue;
    if (!preg_match('/^[A-Z][A-Z0-9]{0,5}$/', $code) || isset($seen[$code])) fail('bad_grade_code');
    $seen[$code] = true;
    $row = ['code' => $code];
    foreach (['title' => 80, 'title_ar' => 80, 'meaning' => 400, 'meaning_ar' => 400] as $k => $max) $row[$k] = mb_substr(trim((string) ($l[$k] ?? '')), 0, $max);
    if ($row['title'] === '' && $row['title_ar'] === '') fail('missing_grade_name');
    foreach (['band_min', 'band_max'] as $k) {
      $x = $l[$k] ?? null;
      if ($x === null || $x === '') { $row[$k] = null; continue; }
      if (!is_numeric($x) || (float) $x < 0) fail('bad_band');
      $row[$k] = (float) $x == (int) $x ? (int) $x : round((float) $x, 2);
    }
    if ($row['band_min'] !== null && $row['band_max'] !== null && $row['band_min'] > $row['band_max']) fail('bad_band');
    $out[] = $row;
  }
  for ($i = 1; $i <= 10; $i++) if (!isset($seen['G' . $i])) fail('grades_g1_g10');
  $num = fn($c) => preg_match('/^G(\d+)$/', $c, $m) ? (int) $m[1] : 1000;
  usort($out, fn($a, $b) => $num($a['code']) <=> $num($b['code']) ?: strcmp($a['code'], $b['code']));
  return $out;
}
/** One time on an existing company: the management grades G7 to G10 get their names where they are empty (drafts the CEO can edit). */
function fillManagementGrades(): void {
  $def = [];
  foreach (defaultSettings()['levels'] as $l) if (in_array($l['code'], ['G7', 'G8', 'G9', 'G10'], true)) $def[$l['code']] = $l;
  $lv = setting('levels') ?: [];
  $have = array_column($lv, 'code');
  foreach ($lv as &$l) {
    $d = $def[$l['code'] ?? ''] ?? null; if (!$d) continue;
    if (($l['title'] ?? '') === 'Head') $l['title'] = $d['title']; // the earlier draft name of G7
    foreach (['title', 'title_ar', 'meaning', 'meaning_ar'] as $k) if (trim((string) ($l[$k] ?? '')) === '') $l[$k] = $d[$k];
  }
  unset($l);
  foreach ($def as $c => $d) if (!in_array($c, $have, true)) $lv[] = $d;
  try { $lv = cleanLevels($lv); } catch (Throwable $e) { /* a scale that cannot be read is left as it is */ }
  setSetting('levels', $lv);
  setSetting('grades_mgmt_v', 1);
}
/** The person's work pattern: from their own setting, else their job title, else the office pattern. */
function scheduleOf(array $e): array {
  $all = setting('schedules') ?? [];
  $k = ($e['schedule'] ?? '') ?: (jobTitle($e['job_key'] ?? null)['schedule'] ?? 'office');
  return ($all[$k] ?? $all['office'] ?? ['weekend' => [5, 6], 'flex' => false, 'weekly_hours' => 40]) + ['key' => $k];
}

function a_structure(): array {
  requireUser();
  $count = [];
  foreach (all("SELECT job_key, COUNT(*) AS n FROM employees WHERE status != 'left' AND job_key IS NOT NULL GROUP BY job_key") as $r) $count[$r['job_key']] = (int) $r['n'];
  $titles = array_map(fn($t) => $t + ['headcount' => $count[$t['key']] ?? 0], setting('job_titles') ?? []);
  return ['levels' => setting('levels'), 'tracks' => setting('tracks'), 'titles' => $titles, 'schedules' => setting('schedules')];
}

/* ================= pay plan ================= */
/** A clean plan: commission (basis, new_rate, new_months, portfolio_rate), bonus_pct of basic, kpis [{key, weight}]. */
function normalizePlan($p): array {
  $p = is_array($p) ? $p : [];
  $c = (array) ($p['commission'] ?? []);
  $kpis = [];
  $known = array_column(setting('kpis')['metrics'] ?? [], 'key');
  foreach ((array) ($p['kpis'] ?? []) as $k) {
    $key = (string) ($k['key'] ?? ''); $w = (float) ($k['weight'] ?? 0);
    if (in_array($key, $known, true) && $w > 0) $kpis[] = ['key' => $key, 'weight' => round(min(100, $w), 2)];
  }
  return [
    'commission' => ['basis' => ($c['basis'] ?? 'owner') === 'account' ? 'account' : 'owner', 'new_rate' => max(0, min(1, (float) ($c['new_rate'] ?? 0))),
      'new_months' => max(0, min(24, (int) ($c['new_months'] ?? 0))), 'portfolio_rate' => max(0, min(1, (float) ($c['portfolio_rate'] ?? 0)))],
    'bonus_pct' => max(0, min(3, (float) ($p['bonus_pct'] ?? 0))),
    'kpis' => $kpis,
  ];
}
function planTemplate(?string $jobKey): array {
  $t = jobTitle($jobKey); $plans = setting('commission')['plans'] ?? [];
  return normalizePlan($t && !empty($t['plan']) ? ($plans[$t['plan']] ?? []) : []);
}
/** The person's own plan, or the template of their job title when nobody has set one yet. */
function employeePlan(array $e): array {
  $own = !empty($e['pay_plan']) ? json_decode((string) $e['pay_plan'], true) : null;
  return is_array($own) ? normalizePlan($own) : planTemplate($e['job_key'] ?? null);
}
function a_planTemplate(): array { requireUser(); $k = str('job_key', 40); $t = jobTitle($k); return ['plan' => planTemplate($k), 'title' => $t]; }

/* ================= merchant numbers (monthly upload from the main system) ================= */
function a_merchantUpload(): array {
  $u = requireUser(); need(can($u, 'kpi.manage'));
  $month = monthArg(); $ok = 0; $errors = [];
  $lines = preg_split('/\r?\n/', trim((string) arg('csv', '')));
  foreach ($lines as $i => $line) {
    if (trim($line) === '') continue;
    $c = array_map('trim', str_getcsv($line));
    if ($i === 0 && !is_numeric($c[1] ?? '')) continue; // header
    $ref = strtoupper($c[0] ?? '');
    $d = one('SELECT id FROM deals WHERE status = ? AND (UPPER(contract_no) = ? OR UPPER(number) = ?)', ['won', $ref, $ref]);
    if (!$d) { $errors[] = ['row' => $i + 1, 'error' => 'unknown_merchant', 'code' => $ref]; continue; }
    if (!is_numeric($c[1] ?? '') || !is_numeric($c[2] ?? '')) { $errors[] = ['row' => $i + 1, 'error' => 'not_a_number']; continue; }
    $row = ['shipments' => (int) $c[1], 'revenue' => (float) $c[2], 'uploaded_by' => $u['id'], 'at' => now()];
    $old = one('SELECT id FROM merchant_months WHERE deal_id = ? AND month = ?', [$d['id'], $month]);
    if ($old) update('merchant_months', (int) $old['id'], $row); else insert('merchant_months', $row + ['deal_id' => $d['id'], 'month' => $month]);
    $ok++;
  }
  audit('merchant_upload', $month, ['rows' => $ok, 'errors' => count($errors)]);
  if ($ok) foreach (all("SELECT DISTINCT e.id FROM employees e JOIN deals d ON (d.owner_id = e.id OR d.am_id = e.id) WHERE d.status = 'won' AND e.status != 'left'") as $p)
    notify((int) $p['id'], tx('Your merchants\' numbers for ' . $month . ' are in', 'أرقام تجارك لشهر ' . $month . ' نزلت'), tx('Your commission and KPIs are worked out. Open My work to see them.', 'عمولتك ومؤشراتك اتحسبت. افتح شغلي تشوفها'), '#/mymonth/' . $month);
  return ['saved' => $ok, 'errors' => $errors];
}
function a_merchants(): array {
  $u = requireUser(); need(can($u, 'kpi.manage') || can($u, 'deals.all'));
  $month = monthArg();
  $rows = all("SELECT d.id, d.number, d.contract_no, d.client, d.owner_id, d.am_id, m.shipments, m.revenue FROM deals d LEFT JOIN merchant_months m ON m.deal_id = d.id AND m.month = ? WHERE d.status = 'won' ORDER BY d.client", [$month]);
  foreach ($rows as &$r) $r['month_no'] = shipIndex((int) $r['id'], $month);
  return ['month' => $month, 'merchants' => $rows];
}
/** Who looks after a merchant as account manager (a sales manager, CEO or admin decides). */
function a_dealAm(): array {
  $u = requireUser(); need(can($u, 'deals.manage'));
  $d = dealRow((int) arg('id'));
  $to = (int) arg('am_id');
  if ($to && $to === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403); // nobody hands themselves a merchant (and its commission)
  if ($to) need((bool) one("SELECT id FROM employees WHERE id = ? AND status != 'left'", [$to]), 'bad_owner');
  update('deals', (int) $d['id'], ['am_id' => $to ?: null, 'updated_at' => now()]);
  audit('deal_am_assigned', $d['number'], ['from' => $d['am_id'] ?? null, 'to' => $to]);
  if ($to && $to !== (int) $u['id']) notify($to, tx('A new merchant in your accounts: ' . $d['client'], 'تاجر جديد في حساباتك: ' . $d['client']), $d['contract_no'] ?: $d['number'], '#/portfolio');
  return [];
}
function accountManagers(): array {
  $keys = array_column(array_filter(setting('job_titles') ?? [], fn($t) => ($t['track'] ?? '') === 'account_management'), 'key');
  $in = $keys ? implode(',', array_fill(0, count($keys), '?')) : "''";
  return all("SELECT id, code, name, name_ar FROM employees WHERE status != 'left' AND (role = 'account_manager'" . ($keys ? " OR job_key IN ($in)" : '') . ') ORDER BY name', $keys);
}

/* ================= discipline register ================= */
const WARNING_STEPS = ['verbal', 'written_1', 'written_2', 'final', 'termination'];
function activeWarnings(int $empId): array {
  return all("SELECT w.*, " . nmSql('e') . " AS issuer FROM warnings w LEFT JOIN employees e ON e.id = w.issued_by WHERE w.employee_id = ? AND w.status = 'active' AND (w.expires_on IS NULL OR w.expires_on = '' OR w.expires_on >= ?) ORDER BY w.id", [$empId, today()]);
}
/** The next step on the ladder: verbal, written, written, final, termination. */
function nextWarningStep(int $empId): string {
  $steps = setting('discipline')['steps'] ?? WARNING_STEPS; $done = array_column(activeWarnings($empId), 'step');
  $i = 0; foreach ($done as $s) $i = max($i, array_search($s, $steps, true) + 1);
  return $steps[min($i, count($steps) - 1)];
}
function a_warnings(): array {
  $u = requireUser();
  $e = arg('employee_id') ? employeeRow((int) arg('employee_id')) : $u; need(canSeeDiscipline($u, $e));
  $rows = all("SELECT w.*, " . nmSql('e') . " AS issuer FROM warnings w LEFT JOIN employees e ON e.id = w.issued_by WHERE w.employee_id = ? ORDER BY w.id DESC", [$e['id']]);
  return ['warnings' => $rows, 'next' => nextWarningStep((int) $e['id']), 'steps' => setting('discipline')['steps'] ?? WARNING_STEPS, 'can_issue' => canWarn($u, $e)];
}
function canWarn(array $u, array $e): bool {
  if ($u['id'] == $e['id'] || $e['role'] === 'ceo') return false; // nobody warns themselves, and the CEO answers to the owners, not to this system
  if ((in_array($e['role'], ['hr', 'finance', 'admin'], true) || (isCustomRole((string) $e['role']) && isPrivilegedRole((string) $e['role']))) && $u['role'] !== 'ceo') return false; // HR, finance and admin are warned by the CEO only
  return hasRole($u, 'hr', 'ceo') || ((int) $e['manager_id'] === (int) $u['id']);
}
function a_warningIssue(): array {
  $u = requireUser(); $e = employeeRow((int) arg('employee_id')); need(canWarn($u, $e));
  $reason = str('reason', 2000); if ($reason === '') fail('missing_reason');
  $steps = setting('discipline')['steps'] ?? WARNING_STEPS;
  $step = arg('gross') ? 'termination' : nextWarningStep((int) $e['id']);
  if (!in_array($step, $steps, true)) fail('bad_step');
  $id = issueWarning($e, $step, $reason, (int) $u['id']); audit('warning_manual', $e['code'], ['gross' => (bool) arg('gross')]);
  return ['id' => $id, 'step' => $step];
}
function a_warningAck(): array {
  $u = requireUser();
  $w = one('SELECT * FROM warnings WHERE id = ? AND employee_id = ?', [(int) arg('id'), $u['id']]); if (!$w) fail('not_found', 404);
  if (!$w['acked_at']) { update('warnings', (int) $w['id'], ['acked_at' => now()]); audit('warning_acked', $u['code'], ['id' => $w['id']]); }
  return [];
}
function a_warningCancel(): array {
  $u = requireUser(); need(hasRole($u, 'hr', 'ceo'));
  $w = one('SELECT * FROM warnings WHERE id = ?', [(int) arg('id')]); if (!$w) fail('not_found', 404);
  // nobody clears their own record, or undoes a warning they issued themselves (a second person decides), except the CEO
  if ((int) $w['employee_id'] === (int) $u['id']) fail('not_self', 403);
  if ((int) ($w['issued_by'] ?? 0) === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403);
  update('warnings', (int) $w['id'], ['status' => 'cancelled']); audit('warning_cancelled', (string) $w['id'], ['note' => str('note', 500)]);
  return [];
}
function warningLabelEn(string $s): string { return ['verbal' => 'Verbal warning', 'written_1' => 'First written warning', 'written_2' => 'Second written warning', 'final' => 'Final warning', 'termination' => 'Termination'][$s] ?? $s; }
function warningLabelAr(string $s): string { return ['verbal' => 'لفت نظر شفهي', 'written_1' => 'إنذار كتابي أول', 'written_2' => 'إنذار كتابي تاني', 'final' => 'إنذار نهائي', 'termination' => 'إنهاء خدمة'][$s] ?? $s; }

/* ================= the live work rules policy ================= */
/** The work rules written out from the settings, in both languages. Changing a setting changes this text. */
function rulesText(): array {
  $a = setting('attendance'); $l = setting('leave'); $p = setting('payroll'); $sch = setting('schedules'); $oc = setting('on_call'); $d = setting('discipline'); $b = setting('bonus'); $ch = setting('chains');
  $daysEn = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']; $daysAr = ['الأحد', 'الاتنين', 'التلات', 'الأربع', 'الخميس', 'الجمعة', 'السبت'];
  $wk = fn(array $w, array $names, string $and) => implode($and, array_map(fn($x) => $names[$x], $w));
  $pct = fn($v) => rtrim(rtrim(number_format((float) $v * 100, 2), '0'), '.') . '%';
  $role = ['manager' => ['the line manager', 'المدير المباشر'], 'hr' => ['HR', 'الموارد البشرية'], 'ceo' => ['the CEO', 'الرئيس التنفيذي'], 'finance' => ['finance', 'المالية'], 'sales_manager' => ['the sales manager', 'مدير المبيعات']];
  $chain = fn(string $k, int $i) => implode($i ? ' ثم ' : ' then ', array_map(fn($r) => $role[$r][$i] ?? $r, $ch[$k] ?? []));
  $en = []; $ar = [];
  $en[] = '1. Working days'; $ar[] = '1. أيام العمل';
  foreach ($sch as $k => $s) {
    $en[] = '• ' . $s['label'] . ': days off ' . $wk($s['weekend'], $daysEn, ' and ') . ($s['flex'] ? '. No fixed start time: ' . $s['weekly_hours'] . ' hours a week (8 hours × 5 days).' : '.');
    $ar[] = '• ' . $s['label_ar'] . ': الإجازة ' . $wk($s['weekend'], $daysAr, ' و') . ($s['flex'] ? '. مفيش ميعاد ثابت للبداية: ' . $s['weekly_hours'] . ' ساعة في الأسبوع (8 ساعات × 5 أيام).' : '.');
  }
  $en[] = '• Account managers are on call on ' . $daysEn[(int) $oc['day']] . ': ' . $oc['note']; $ar[] = '• مديرين الحسابات متاحين يوم ' . $daysAr[(int) $oc['day']] . ': ' . $oc['note_ar'];
  $en[] = ''; $ar[] = '';
  $en[] = '2. Lateness'; $ar[] = '2. التأخير';
  $pen = penalties(); $tiersEn = []; $tiersAr = []; $lo = (int) $a['grace_minutes'];
  foreach ($pen['late_tiers'] as [$up, $r]) { $tiersEn[] = ($up === null ? 'more than ' . $lo . ' minutes' : $lo . ' to ' . $up . ' minutes') . ' late: ' . ((float) $r === 0.5 ? 'half a day' : $pct($r) . ' of the day\'s pay');
    $tiersAr[] = ($up === null ? 'أكتر من ' . $lo . ' دقيقة' : 'من ' . $lo . ' لـ ' . $up . ' دقيقة') . ' تأخير: ' . ((float) $r === 0.5 ? 'نص يوم' : $pct($r) . ' من أجر اليوم'); if ($up !== null) $lo = (int) $up; }
  $en[] = '• Grace period: ' . $a['grace_minutes'] . ' minutes after your start time, without deduction. After that each late arrival is deducted by how late it is:' . ($a['late_allowed_per_month'] ? ' (the first ' . $a['late_allowed_per_month'] . ' in a month are free)' : '');
  $ar[] = '• فترة السماح ' . $a['grace_minutes'] . ' دقيقة بعد ميعاد بدايتك من غير خصم. بعدها كل تأخير بيتخصم حسب مدته:' . ($a['late_allowed_per_month'] ? ' (أول ' . $a['late_allowed_per_month'] . ' في الشهر من غير خصم)' : '');
  foreach ($tiersEn as $x) $en[] = '   ◦ ' . $x; foreach ($tiersAr as $x) $ar[] = '   ◦ ' . $x;
  $en[] = '• At ' . $pen['late_verbal_at'] . ' late days in a month you get a verbal warning, and at ' . $pen['late_written_at'] . ' a written warning, sent automatically as a notification. This applies to the whole company.';
  $ar[] = '• التأخير رقم ' . $pen['late_verbal_at'] . ' في الشهر عليه لفت نظر شفهي، ورقم ' . $pen['late_written_at'] . ' عليه إنذار كتابي، وبيوصلك إشعار أوتوماتيك. القاعدة دي على الشركة كلها.';
  $en[] = '• Flexible hours have no lateness; the weekly hours count instead.'; $ar[] = '• المواعيد المرنة مفيهاش تأخير، المهم عدد الساعات في الأسبوع.';
  $en[] = '• No show: a working day with no check in and no approved leave costs ' . $pen['no_show_days'] . ' days\' pay and brings an automatic written warning.';
  $ar[] = '• الغياب من غير إذن: يوم عمل من غير حضور ومن غير إجازة معتمدة بيتخصم ' . $pen['no_show_days'] . ' يوم وعليه إنذار كتابي أوتوماتيك.';
  $en[] = '• Job abandonment: ' . $pen['abandon_consecutive'] . ' no shows in a row or ' . $pen['abandon_year'] . ' in a year lead to termination, after a written notice. HR is notified to start the process.';
  $ar[] = '• الانقطاع عن العمل: ' . $pen['abandon_consecutive'] . ' أيام غياب ورا بعض أو ' . $pen['abandon_year'] . ' يوم في السنة بيوصلوا لإنهاء الخدمة بعد إنذار مكتوب، والموارد البشرية بيوصلها إشعار تبدأ الإجراءات.';
  if (!empty($pen['cap_enabled'])) { $en[] = '• Penalty deductions are capped at ' . $pen['cap_days'] . ' days\' pay a month.'; $ar[] = '• خصومات الجزاءات مش بتزيد عن ' . $pen['cap_days'] . ' أيام في الشهر.'; }
  $en[] = ''; $ar[] = '';
  $en[] = '3. Leave'; $ar[] = '3. الإجازات';
  $en[] = '• Annual leave: ' . $l['annual_days'] . ' working days a year' . (!empty($l['after_probation']) ? ', available once probation is over' : '') . '. Ask at least ' . $l['notice_days'] . ' days before.';
  $ar[] = '• الإجازة السنوية ' . $l['annual_days'] . ' يوم عمل في السنة' . (!empty($l['after_probation']) ? '، بتبدأ بعد فترة الاختبار' : '') . '. لازم تطلبها قبلها بـ ' . $l['notice_days'] . ' أيام على الأقل.';
  $en[] = '• Sick leave follows the legal minimum' . ($l['sick_days'] ? ' (' . $l['sick_days'] . ' days a year' . ($l['sick_pay'] ? ', ' . $l['sick_pay'] : '') . ')' : '') . (!empty($l['sick_certificate']) ? ' and needs a medical certificate.' : '.');
  $ar[] = '• الإجازة المرضية حسب الحد الأدنى في القانون' . ($l['sick_days'] ? ' (' . $l['sick_days'] . ' يوم في السنة' . ($l['sick_pay'] ? '، ' . $l['sick_pay'] : '') . ')' : '') . (!empty($l['sick_certificate']) ? ' ولازم شهادة طبية.' : '.');
  $en[] = '• Unpaid leave' . ($l['unpaid_max_days'] ? ' up to ' . $l['unpaid_max_days'] . ' days' : '') . ' and emergency leave' . ($l['emergency_max_days'] ? ' up to ' . $l['emergency_max_days'] . ' days' : '') . ' are possible with approval.';
  $ar[] = '• الإجازة بدون أجر' . ($l['unpaid_max_days'] ? ' لحد ' . $l['unpaid_max_days'] . ' يوم' : '') . ' والإجازة الطارئة' . ($l['emergency_max_days'] ? ' لحد ' . $l['emergency_max_days'] . ' يوم' : '') . ' ممكنة بموافقة.';
  $en[] = '• Every leave is approved by ' . $chain('leave', 0) . '.' . (!empty($l['ceo_final']) ? ' The CEO and managing director can approve any request alone.' : '');
  $ar[] = '• أي إجازة بتتعتمد من ' . $chain('leave', 1) . '.' . (!empty($l['ceo_final']) ? ' الرئيس التنفيذي والعضو المنتدب يقدر يعتمد أي طلب لوحده.' : '');
  $en[] = ''; $ar[] = '';
  $en[] = '4. Overtime'; $ar[] = '4. الوقت الإضافي';
  $oc2 = overtimeCfg(); $hm = fn($m) => $m % 60 ? $m . ' minutes' : ($m / 60) . ($m === 60 ? ' hour' : ' hours'); $hmAr = fn($m) => $m % 60 ? $m . ' دقيقة' : ($m === 60 ? 'ساعة' : ($m / 60) . ' ساعات');
  $en[] = '• Overtime is part of some contracts only. Nobody asks for it by hand: for people whose contract includes it, the time worked after the shift end is recorded automatically when they check out, '
    . ($oc2['approval'] === 'auto' ? 'and approved automatically.' : 'and confirmed by ' . $chain('overtime', 0) . ', who can reduce it.');
  $ar[] = '• الوقت الإضافي جزء من بعض العقود بس. محدش بيطلبه بإيده: اللي عقده فيه وقت إضافي، الوقت اللي بيشتغله بعد آخر الشيفت بيتسجل أوتوماتيك لما يسجل انصراف، '
    . ($oc2['approval'] === 'auto' ? 'وبيتوافق عليه أوتوماتيك.' : 'و' . $chain('overtime', 1) . ' بيأكده، وممكن يقلله.');
  $en[] = '• It is counted in steps of ' . $hm((int) $oc2['step_minutes']) . ' (rounded down)' . ((int) $oc2['min_minutes'] > 0 ? ', less than ' . $hm((int) $oc2['min_minutes']) . ' is not recorded' : '') . ((float) $oc2['max_hours'] > 0 ? ', and up to ' . $oc2['max_hours'] . ' hours a day' : '') . '.';
  $ar[] = '• بيتحسب كل ' . $hmAr((int) $oc2['step_minutes']) . ' (بالتقريب لتحت)' . ((int) $oc2['min_minutes'] > 0 ? '، وأقل من ' . $hmAr((int) $oc2['min_minutes']) . ' مش بيتسجل' : '') . ((float) $oc2['max_hours'] > 0 ? '، ولحد ' . $oc2['max_hours'] . ' ساعات في اليوم' : '') . '.';
  $en[] = '• Paid at ' . $p['ot_day'] . '× the hourly rate by day and ' . $p['ot_night'] . '× by night (' . $oc2['night_from'] . ' to ' . $oc2['night_to'] . '), unless the contract sets its own rate.';
  $ar[] = '• بيتحسب ' . $p['ot_day'] . ' من أجر الساعة نهارا و' . $p['ot_night'] . ' بالليل (من ' . $oc2['night_from'] . ' لـ ' . $oc2['night_to'] . ')، إلا لو العقد فيه نسبة خاصة.';
  $en[] = !empty($oc2['off_days']) ? '• Work on a rest day or an official holiday is recorded as overtime too.' : '• Work on a rest day or an official holiday is paid as holiday work, not as overtime.';
  $ar[] = !empty($oc2['off_days']) ? '• الشغل يوم الراحة أو في إجازة رسمية بيتسجل وقت إضافي كمان.' : '• الشغل يوم الراحة أو في إجازة رسمية بيتحسب شغل في إجازة، مش وقت إضافي.';
  $en[] = '• If your check out time was wrong, ask for an attendance correction: the overtime follows the corrected time.';
  $ar[] = '• لو وقت انصرافك غلط، اطلب تصحيح حضور: الوقت الإضافي بيتظبط على الوقت المصحح.';
  $en[] = ''; $ar[] = '';
  $en[] = '5. KPIs and bonus'; $ar[] = '5. مؤشرات الأداء والمكافأة';
  $en[] = '• Everyone has their own KPIs, weights and bonus share, shown on the "My work" page with the exact calculation. Targets are set every month.';
  $ar[] = '• كل موظف ليه مؤشراته وأوزانها ونسبة مكافأته، وبتظهر في صفحة "شغلي" بالحساب بالظبط. الأهداف بتتحدد كل شهر.';
  $en[] = '• Bonus = your bonus share × basic salary × KPI score. Below ' . $pct($b['gate']) . ' there is no bonus. Each KPI counts up to ' . $pct($b['kpi_cap']) . '.';
  $ar[] = '• المكافأة = نسبة مكافأتك × المرتب الأساسي × نتيجة المؤشرات. تحت ' . $pct($b['gate']) . ' مفيش مكافأة. كل مؤشر بيتحسب لحد ' . $pct($b['kpi_cap']) . '.';
  $en[] = ''; $ar[] = '';
  $en[] = '6. Penalties and discipline'; $ar[] = '6. لائحة الجزاءات';
  $labEn = ['verbal' => 'verbal warning', 'written_1' => 'first written warning', 'written_2' => 'second written warning', 'final' => 'final warning', 'termination' => 'termination'];
  $en[] = '• Steps: ' . implode(', then ', array_map(fn($s) => $labEn[$s] ?? $s, $d['steps'])) . '. Warnings carry no deduction.';
  $ar[] = '• الخطوات: ' . implode('، بعدين ', array_map('warningLabelAr', $d['steps'])) . '. الإنذارات من غير خصم.';
  $ex = $pen['expiry_months'];
  $en[] = '• A verbal warning stops counting after ' . $ex['verbal'] . ' months and a written or final warning after ' . $ex['final'] . ' months. Expired warnings stay on your record, marked expired.';
  $ar[] = '• لفت النظر الشفهي بيقف تأثيره بعد ' . $ex['verbal'] . ' شهور، والإنذار الكتابي أو النهائي بعد ' . $ex['final'] . ' شهر. الإنذار المنتهي بيفضل في سجلك ومكتوب عليه منتهي.';
  $en[] = '• Every matter is a case with its own number (CASE-YYYY-NNN), a written report, your response and a decision, all visible to you in the system.';
  $ar[] = '• كل مخالفة بتبقى قضية ليها رقم (CASE-السنة-الرقم) وتقرير مكتوب وردك وقرار، وكله قدامك في النظام.';
  $en[] = '• Before any decision you have ' . $pen['response_days'] . ' working days to give your side in the system. The decision is taken by your line manager or HR. A repeat within 12 months is escalated to HR.';
  $ar[] = '• قبل أي قرار ليك ' . $pen['response_days'] . ' أيام عمل تكتب ردك في النظام. القرار بياخده مديرك المباشر أو الموارد البشرية. التكرار خلال 12 شهر بيتصعد للموارد البشرية.';
  $en[] = '• You can appeal any decision within ' . $pen['appeal_days'] . ' working days. HR or the CEO decides the appeal, and if the CEO decides, the CEO\'s decision overrides HR\'s.';
  $ar[] = '• تقدر تتظلم من أي قرار خلال ' . $pen['appeal_days'] . ' أيام عمل. الموارد البشرية أو الرئيس التنفيذي بيقرر في التظلم، ولو الرئيس التنفيذي قرر قراره بيلغي قرار الموارد البشرية.';
  $en[] = '• Cash shortage: the first time you pay it back in full. A second shortage within ' . $pen['shortage_terminate_within_months'] . ' months is paid back in full and ends employment.' . ($pen['shortage_max_days_per_month'] ? ' Repayment is taken in monthly instalments of up to ' . $pen['shortage_max_days_per_month'] . ' days\' pay.' : '');
  $ar[] = '• العجز في العهدة: أول مرة بتدفعه كامل. العجز التاني خلال ' . $pen['shortage_terminate_within_months'] . ' شهر بتدفعه كامل وبيتنهي التعاقد.' . ($pen['shortage_max_days_per_month'] ? ' الخصم بيبقى أقساط شهرية بحد أقصى ' . $pen['shortage_max_days_per_month'] . ' أيام في الشهر.' : '');
  $en[] = '• Gross misconduct means direct termination, after the case and your response:'; $ar[] = '• المخالفات الجسيمة بتوصل لإنهاء الخدمة مباشرة، بعد القضية وردك:';
  foreach ($pen['gross'] as $g) { $en[] = '   ◦ ' . $g['label']; $ar[] = '   ◦ ' . $g['label_ar']; }
  return [implode("\n", $en), implode("\n", $ar)];
}
/** Keep the "Work rules" policy in step with the settings: a new version (and a new read and agree) only when the text changes. */
function syncRulesPolicy(): void {
  syncRulesPolicyText();
  if (function_exists('keepPolicyVersion')) foreach (all('SELECT id FROM policies') as $p) keepPolicyVersion((int) $p['id']);
}
function syncRulesPolicyText(): void {
  [$en, $ar] = rulesText(); $pub = !empty(setting('rules_policy')['published']);
  $row = one("SELECT * FROM policies WHERE category = 'work_rules' ORDER BY id LIMIT 1");
  $by = me()['id'] ?? null;
  if (!$row) { insert('policies', ['title' => 'Work rules', 'title_ar' => 'قواعد العمل', 'category' => 'work_rules', 'body' => $en, 'body_ar' => $ar, 'version' => 1, 'published_at' => now(), 'published_by' => $by, 'active' => $pub ? 1 : 0]);
    if ($pub) foreach (all("SELECT id FROM employees WHERE status != 'left'") as $e) notify((int) $e['id'], tx('Our work rules are published', 'قواعد العمل اتنشرت'), tx('These are the rules we all work by. Read them at your own pace and agree.', 'دي القواعد اللي بنشتغل بيها كلنا. اقراها على مهلك ووافق عليها'), '#/policies'); return; }
  $changed = $row['body'] !== $en || $row['body_ar'] !== $ar;
  $set = ['active' => $pub ? 1 : 0];
  if ($changed) $set += ['body' => $en, 'body_ar' => $ar, 'version' => (int) $row['version'] + 1, 'published_at' => now(), 'published_by' => $by];
  update('policies', (int) $row['id'], $set);
  if ($pub && ($changed || !$row['active'])) { audit('rules_policy_updated', 'v' . ($set['version'] ?? $row['version']));
    foreach (all("SELECT id FROM employees WHERE status != 'left'") as $e) notify((int) $e['id'], tx('Our work rules were updated', 'قواعد العمل اتحدثت'), tx('A few things changed. Read the new version at your own pace and agree.', 'في حاجات اتغيرت. اقرا النسخة الجديدة على مهلك ووافق عليها'), '#/policies'); }
}

/* ================= My work: everything that decides an employee's pay, in one place ================= */
function a_myMonth(): array {
  $u = requireUser(); $month = monthArg();
  $e = arg('employee_id') ? employeeRow((int) arg('employee_id')) : $u;
  $self = (int) $e['id'] === (int) $u['id'];
  need($self || can($u, 'pay.view') || canSeeEmployee($u, $e));
  $seePay = $self || can($u, 'pay.view');
  if (!$self && $seePay) salaryViewed('month_pay', (string) $e['code']);
  $t = jobTitle($e['job_key'] ?? null); $g = gradeInfo($e['level'] ?? null);
  // the next step on the person's ladder
  $next = null;
  if ($t) { $ladder = array_values(array_filter(setting('job_titles') ?? [], fn($x) => $x['track'] === $t['track']));
    usort($ladder, fn($a, $b) => gradeRank($a['grade']) <=> gradeRank($b['grade']));
    foreach ($ladder as $x) if (gradeRank($x['grade']) > gradeRank($t['grade'])) { $next = $x + ['grade_info' => gradeInfo($x['grade'])]; break; } }
  $att = attSummary((int) $e['id'], $month);
  $kr = kpiFor($e, $month);
  $out = [
    'month' => $month, 'self' => $self, 'see_pay' => $seePay,
    'employee' => ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title'], 'status' => $e['status'], 'hire_date' => $e['hire_date'], 'probation_end' => $e['probation_end']],
    'job' => ['title' => $t, 'grade' => $g, 'next' => $next, 'track' => $t ? (array_values(array_filter(setting('tracks') ?? [], fn($x) => $x['key'] === $t['track']))[0] ?? null) : null],
    'schedule' => scheduleOf($e), 'on_call' => (bool) ($e['on_call'] ?? 0) ? setting('on_call') : null, 'shift' => [$e['shift_start'], $e['shift_end']],
    'rules' => ['grace' => (int) setting('attendance')['grace_minutes'], 'late_tiers' => penalties()['late_tiers'], 'no_show_days' => penalties()['no_show_days'], 'late_penalty' => (float) setting('payroll')['late_penalty_day'], 'late_allowed' => (int) setting('attendance')['late_allowed_per_month'], 'bonus' => setting('bonus')],
    'attendance' => $att['summary'], 'days' => $att['days'],
    'kpis' => $kr, 'leave' => leaveBalance($e), 'warnings' => all("SELECT w.*, " . nmSql('x') . " AS issuer FROM warnings w LEFT JOIN employees x ON x.id = w.issued_by WHERE w.employee_id = ? AND w.status = 'active' ORDER BY w.id DESC", [$e['id']]),
    'requests' => all("SELECT id, type, status, data, created_at FROM requests WHERE employee_id = ? AND status = 'pending' ORDER BY id DESC", [$e['id']]),
    'pending_policies' => $self ? pendingPolicies($u) : [],
    'cases' => all("SELECT id, number, kind, title, status, decision, appeal_decision, response, response_due, appeal_due, created_at FROM cases WHERE employee_id = ? ORDER BY id DESC LIMIT 20", [$e['id']]),
  ];
  if (!canSeeDiscipline($u, $e)) { $out['warnings'] = []; $out['cases'] = []; } // finance and IT admin see the pay or the file, not the discipline
  foreach ($out['requests'] as &$r) { $r['data'] = json_decode((string) $r['data'], true); if (!$seePay && is_array($r['data'])) unset($r['data']['amount'], $r['data']['months'], $r['data']['monthly']); } // an advance amount is pay
  unset($r);
  if ($seePay) {
    $plan = employeePlan($e);
    $paid = one("SELECT l.data, r.status, r.paid_at FROM payroll_lines l JOIN payroll_runs r ON r.id = l.run_id WHERE l.employee_id = ? AND r.month = ? AND r.status IN ('approved','paid')", [$e['id'], $month]);
    $out['plan'] = $plan;
    $out['pay'] = ['basic' => (float) $e['basic'], 'allowances' => (float) $e['allowances']];
    $out['score'] = kpiScore($e, $month, $kr);
    $out['commission'] = commissionFor($e, $month);
    $out['line'] = $paid ? json_decode($paid['data'], true) : payLine($e, $month);
    $out['line_status'] = $paid ? $paid['status'] : 'estimate';
  }
  return $out;
}

/** Finance, HR or the CEO set a person's own plan (or clear it back to the job title's template). Nobody sets their own. */
function a_payPlanSave(): array {
  $u = requireUser(); need(can($u, 'pay.view'));
  $e = employeeRow((int) arg('employee_id')); if ((int) $e['id'] === (int) $u['id']) fail('not_allowed', 403);
  $p = arg('plan');
  update('employees', (int) $e['id'], ['pay_plan' => $p === null ? null : json_encode(normalizePlan($p), JSON_UNESCAPED_UNICODE)]);
  audit('pay_plan_saved', $e['code'], $p === null ? ['reset' => true] : normalizePlan($p));
  notify((int) $e['id'], tx('Your pay and bonus plan was updated', 'خطة المرتب والمكافأة بتاعتك اتحدثت'), tx('See the details in My work.', 'شوف التفاصيل في شغلي'), '#/mymonth');
  if (!hasRole($u, 'ceo')) notifyRole('ceo', tx('Pay plan changed: ' . nameEn($e), 'خطة مرتب اتغيرت: ' . nameAr($e)), tx('Changed by ' . nameEn($u) . '. Check it on their file.', 'غيرها ' . nameAr($u) . '. راجعها في ملفه.'), '#/people/' . $e['id']);
  return ['plan' => employeePlan(employeeRow((int) $e['id']))];
}
