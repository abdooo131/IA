<?php
// People of Shiply: the penalties regulation. Every disciplinary matter is a case with a number (CASE-2026-001),
// a report, the employee's response, a decision and an appeal. Lateness and no shows are checked automatically.
declare(strict_types=1);

const CASE_KINDS = ['lateness', 'no_show', 'abandonment', 'shortage', 'gross', 'conduct'];

function penalties(): array { return array_replace(defaultSettings()['penalties'], setting('penalties') ?? []); }

/** Share of a day's pay for one late arrival of $minutes after the start time (the grace minutes are already excluded upstream). */
function lateRate(int $minutes): float {
  if ($minutes <= 0) return 0.0;
  foreach (penalties()['late_tiers'] as [$upTo, $rate]) if ($upTo === null || $minutes <= (int) $upTo) return (float) $rate;
  return 0.0;
}
function addWorkDays(array $e, string $from, int $n): string {
  $d = $from; $guard = 0;
  while ($n > 0 && $guard++ < 60) { $d = date('Y-m-d', strtotime("$d +1 day")); if (isWorkDay($d, $e)) $n--; }
  return $d;
}
function nextCaseNumber(): string {
  $y = date('Y'); $last = (string) val("SELECT number FROM cases WHERE number LIKE ? ORDER BY id DESC LIMIT 1", ["CASE-$y-%"]);
  $n = $last ? (int) substr($last, strrpos($last, '-') + 1) + 1 : 1;
  return sprintf('CASE-%s-%03d', $y, $n);
}
function stepRank(string $s): int { $i = array_search($s, setting('discipline')['steps'] ?? WARNING_STEPS, true); return $i === false ? 0 : (int) $i; }
function maxStep(string $a, string $b): string { return stepRank($a) >= stepRank($b) ? $a : $b; }

/** Record a warning on the ladder; it stops counting after the agreed months but stays on the record, marked expired. */
function issueWarning(array $e, string $step, string $reason, ?int $by): int {
  $exp = penalties()['expiry_months'][$step] ?? (setting('discipline')['record_months'] ?? null);
  $id = insert('warnings', ['employee_id' => $e['id'], 'step' => $step, 'reason' => $reason, 'issued_by' => $by, 'issued_at' => now(), 'status' => 'active',
    'expires_on' => $exp ? addMonths(today(), (int) $exp) : null]);
  audit('warning_issued', $e['code'], ['step' => $step]);
  notify((int) $e['id'], tx('Warning: ' . warningLabelEn($step), 'إنذار: ' . warningLabelAr($step)), tx('Open My work, read the reason and confirm you received it. If you see it differently, you can reply.', 'افتح شغلي واقرأ السبب ووقع بالاستلام. لو شايفها غير كده تقدر ترد'), '#/mymonth', 'case');
  if ($step === 'termination') notifyRole('hr', tx('Termination: ' . nameEn($e), 'إنهاء خدمة: ' . nameAr($e)), tx('Start the leaving steps from their file.', 'ابدأ إجراءات إنهاء الخدمة من ملف الموظف'), '#/people/' . $e['id']);
  return $id;
}

/** Case titles are kept as "Arabic / English"; notices give each reader their own half. */
function caseTitleTx(string $t): string {
  $i = mb_strpos($t, ' / '); if ($i === false) return $t;
  $ar = mb_substr($t, 0, $i); $en = mb_substr($t, $i + 3);
  // "مخالفة / Conduct: report text" keeps the typed report after the English label for both readers
  $j = mb_strpos($en, ': ');
  if ($j !== false && preg_match('/^[A-Za-z ]+$/', mb_substr($en, 0, $j))) { $rest = mb_substr($en, $j); return tx($en, $ar . $rest); }
  return tx($en, $ar);
}
function caseTitleEn(string $t): string { return inLang(caseTitleTx($t), 'en'); }
function caseTitleAr(string $t): string { return inLang(caseTitleTx($t), 'ar'); }
/** Open a case. A repeat of the same kind within 12 months is escalated to HR. */
function openCase(array $e, string $kind, array $f, ?int $by, bool $auto = false): array {
  $pen = penalties();
  $prior = (int) val("SELECT COUNT(*) FROM cases WHERE employee_id = ? AND kind = ? AND created_at >= ? AND COALESCE(appeal_decision, '') != 'cancelled' AND COALESCE(decision, '') != 'no_action'",
    [$e['id'], $kind, date('Y-m-d', strtotime('-12 months'))]);
  $row = ['number' => nextCaseNumber(), 'ref' => $f['ref'] ?? null, 'employee_id' => $e['id'], 'kind' => $kind, 'item' => $f['item'] ?? null, 'title' => $f['title'] ?? '',
    'report' => $f['report'] ?? '', 'evidence' => $f['evidence'] ?? '', 'amount' => (float) ($f['amount'] ?? 0), 'status' => 'awaiting_response', 'auto' => $auto ? 1 : 0,
    'escalated' => $prior > 0 || in_array($kind, ['gross', 'abandonment'], true) ? 1 : 0, 'response_due' => addWorkDays($e, today(), (int) $pen['response_days']),
    'opened_by' => $by, 'created_at' => now(), 'updated_at' => now()];
  $id = retryOnDuplicate(function () use (&$row) { $row['number'] = nextCaseNumber(); return insert('cases', $row); }); $c = one('SELECT * FROM cases WHERE id = ?', [$id]);
  audit('case_opened', $row['number'], ['employee' => $e['code'], 'kind' => $kind, 'auto' => $auto, 'repeat' => $prior]);
  notify((int) $e['id'], tx('Case ' . $row['number'] . ': ' . caseTitleEn($row['title']), 'قضية ' . $row['number'] . ': ' . caseTitleAr($row['title'])), tx('Please read the report and write your side within ' . $pen['response_days'] . ' working days (by ' . $row['response_due'] . '). Your reply is heard before any decision.', 'اقرأ التقرير واكتب ردك خلال ' . $pen['response_days'] . ' أيام عمل (لحد ' . $row['response_due'] . '). ردك بيتسمع قبل أي قرار'), '#/cases/' . $id, 'case');
  if ($e['manager_id'] && (int) $e['manager_id'] !== (int) $by) notify((int) $e['manager_id'], tx('Case ' . $row['number'] . ': ' . nameEn($e), 'قضية ' . $row['number'] . ': ' . nameAr($e)), caseTitleTx($row['title']), '#/cases/' . $id);
  if ($row['escalated']) notifyRole('hr', tx('Escalated ' . $row['number'] . ': ' . nameEn($e), 'تصعيد ' . $row['number'] . ': ' . nameAr($e)), $prior ? tx('Repeat: time number ' . ($prior + 1) . ' in 12 months', 'تكرار: دي المرة رقم ' . ($prior + 1) . ' في 12 شهر') : caseTitleTx($row['title']), '#/cases/' . $id);
  if (in_array($kind, ['gross', 'abandonment'], true)) notifyRole('ceo', tx('Case ' . $row['number'] . ': ' . nameEn($e), 'قضية ' . $row['number'] . ': ' . nameAr($e)), caseTitleTx($row['title']), '#/cases/' . $id);
  return $c + ['repeat' => $prior];
}

function caseRow(int $id): array { $c = one('SELECT * FROM cases WHERE id = ?', [$id]); if (!$c) fail('not_found', 404); return $c; }
/** Four eyes: whoever opened a case does not also decide it (the CEO excepted). */
function canDecideCase(array $u, array $e, ?array $c = null): bool {
  if ($c && (int) ($c['opened_by'] ?? 0) === (int) $u['id'] && $u['role'] !== 'ceo') return false;
  return canWarn($u, $e);
}
function caseOut(array $c, array $u): array {
  $e = employeeRow((int) $c['employee_id']);
  $names = fn($id) => $id ? val('SELECT ' . nmSql('') . ' FROM employees WHERE id = ?', [$id]) : null;
  $self = (int) $u['id'] === (int) $e['id'];
  return $c + ['employee' => ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar']],
    'opened_by_name' => $names($c['opened_by']), 'decided_by_name' => $names($c['decided_by']), 'appeal_by_name' => $names($c['appeal_by']),
    'warning' => $c['warning_id'] ? one('SELECT * FROM warnings WHERE id = ?', [$c['warning_id']]) : null,
    'can' => [
      'respond' => $self && in_array($c['status'], ['awaiting_response', 'decided'], true) && !$c['response'],
      'decide' => !$self && canDecideCase($u, $e, $c) && in_array($c['status'], ['awaiting_response', 'under_review'], true),
      'appeal' => $self && $c['status'] === 'decided' && $c['appeal_due'] && today() <= $c['appeal_due'] && $c['decision'] !== 'no_action',
      'appeal_decide' => !$self && (($c['status'] === 'appealed' && hasRole($u, 'hr', 'ceo')) || ($c['status'] === 'closed' && $c['appeal_role'] === 'hr' && hasRole($u, 'ceo'))),
    ]];
}

function a_cases(): array {
  $u = requireUser();
  $rows = all("SELECT c.*, e.code, e.name, e.name_ar, e.manager_id FROM cases c JOIN employees e ON e.id = c.employee_id ORDER BY c.id DESC LIMIT 500");
  $rows = array_values(array_filter($rows, fn($c) => canSeeDiscipline($u, ['id' => $c['employee_id'], 'manager_id' => $c['manager_id']], $c)));
  if (arg('employee_id')) $rows = array_values(array_filter($rows, fn($c) => (int) $c['employee_id'] === (int) arg('employee_id')));
  $pen = penalties();
  return ['cases' => $rows, 'gross' => $pen['gross'], 'kinds' => CASE_KINDS, 'can_open' => hasRole($u, 'hr', 'ceo', 'admin') || (bool) val('SELECT COUNT(*) FROM employees WHERE manager_id = ?', [$u['id']]),
    'can_shortage' => hasRole($u, 'hr', 'ceo', 'finance', 'admin'), 'can_check' => hasRole($u, 'hr', 'ceo', 'admin'), 'published' => !empty(setting('rules_policy')['published'])];
}
function a_case(): array {
  $u = requireUser(); $c = caseRow((int) arg('id')); $e = employeeRow((int) $c['employee_id']);
  need(canSeeDiscipline($u, $e, $c));
  $hist = !canSeeDiscipline($u, $e) ? [] : all("SELECT id, number, kind, title, status, decision, created_at FROM cases WHERE employee_id = ? AND id != ? ORDER BY id DESC", [$e['id'], $c['id']]);
  return ['case' => caseOut($c, $u), 'history' => $hist, 'gross' => penalties()['gross'], 'next_step' => nextWarningStep((int) $e['id'])];
}

/** A manager, HR or the CEO opens a case by hand (conduct, gross misconduct); finance and HR also record cash shortages. */
function a_caseOpen(): array {
  $u = requireUser(); $e = employeeRow((int) arg('employee_id'));
  $kind = str('kind', 20); if (!in_array($kind, ['conduct', 'gross', 'shortage'], true)) fail('bad_kind');
  if ($kind === 'shortage') need(((int) $u['id'] !== (int) $e['id']) && (canWarn($u, $e) || hasRole($u, 'finance')));
  else need(canWarn($u, $e));
  $report = str('report', 4000); if ($report === '') fail('missing_reason');
  return ['case' => openCaseFor($e, $kind, ['report' => $report, 'evidence' => str('evidence', 2000), 'item' => str('item', 40), 'amount' => (float) arg('amount', 0), 'day' => str('day', 10)], (int) $u['id'])];
}
function openCaseFor(array $e, string $kind, array $f, int $by): array {
  $pen = penalties();
  if ($kind === 'gross') {
    $item = array_values(array_filter($pen['gross'], fn($g) => $g['key'] === $f['item']))[0] ?? null; if (!$item) fail('bad_item');
    $f['title'] = 'مخالفة جسيمة: ' . $item['label_ar'] . ' / Gross misconduct: ' . $item['label'];
  } elseif ($kind === 'shortage') {
    if ($f['amount'] <= 0) fail('bad_amount');
    $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($f['day'] ?? '')) ? $f['day'] : today();
    $f['title'] = 'عجز في العهدة ' . number_format($f['amount'], 2) . ' جنيه يوم ' . $day . ' / Cash shortage of ' . number_format($f['amount'], 2) . ' EGP on ' . $day;
  } else $f['title'] = 'مخالفة / Conduct: ' . mb_substr($f['report'], 0, 80);
  return openCase($e, $kind, $f, $by);
}

function a_caseRespond(): array {
  $u = requireUser(); $c = caseRow((int) arg('id'));
  if ((int) $c['employee_id'] !== (int) $u['id']) fail('not_allowed', 403);
  if ($c['response'] || !in_array($c['status'], ['awaiting_response', 'decided'], true)) fail('closed', 409);
  $txt = str('response', 4000); if ($txt === '') fail('missing_reason');
  update('cases', (int) $c['id'], ['response' => $txt, 'responded_at' => now(), 'status' => $c['status'] === 'awaiting_response' ? 'under_review' : $c['status'], 'updated_at' => now()]);
  audit('case_response', $c['number']);
  $e = employeeRow((int) $c['employee_id']);
  if ($e['manager_id']) notify((int) $e['manager_id'], tx('Reply on ' . $c['number'], 'رد على ' . $c['number']), tx('Your team member wrote their side. Please read it and decide.', 'زميلك كتب رده، ادخل اقراه وخد القرار'), '#/cases/' . $c['id']);
  notifyRole('hr', tx('Reply on ' . $c['number'] . ': ' . nameEn($e), 'رد على ' . $c['number'] . ': ' . nameAr($e)), '', '#/cases/' . $c['id']);
  return [];
}

/** The hearing: the line manager or HR (or the CEO) decides once the employee answered or the response days passed. */
function a_caseDecide(): array {
  $u = requireUser(); $c = caseRow((int) arg('id')); $e = employeeRow((int) $c['employee_id']);
  if ((int) ($c['opened_by'] ?? 0) === (int) $u['id'] && $u['role'] !== 'ceo') fail('opener_cannot_decide', 403);
  need(canDecideCase($u, $e, $c));
  if (!in_array($c['status'], ['awaiting_response', 'under_review'], true)) fail('closed', 409);
  if ($c['status'] === 'awaiting_response' && today() <= (string) $c['response_due']) fail('response_window_open', 409);
  $dec = str('decision', 30); $note = str('note', 4000); if ($note === '') fail('missing_reason');
  $allowed = $c['kind'] === 'shortage' ? ['no_action', 'repay', 'repay_terminate'] : ['no_action', 'warning', 'termination'];
  if (!in_array($dec, $allowed, true)) fail('bad_decision');
  $set = ['decision' => $dec, 'decision_note' => $note, 'decided_by' => $u['id'], 'decided_at' => now(), 'status' => $dec === 'no_action' ? 'closed' : 'decided',
    'appeal_due' => addWorkDays($e, today(), (int) penalties()['appeal_days']), 'updated_at' => now()];
  $reason = $c['number'] . ': ' . $c['title'] . "\n" . $note;
  if ($dec === 'warning') $set['warning_id'] = issueWarning($e, nextWarningStep((int) $e['id']) === 'termination' ? 'final' : nextWarningStep((int) $e['id']), $reason, (int) $u['id']);
  if ($dec === 'termination' || $dec === 'repay_terminate') $set['warning_id'] = issueWarning($e, 'termination', $reason, (int) $u['id']);
  if ($dec === 'repay' || $dec === 'repay_terminate') $set['deduct_from'] = date('Y-m');
  update('cases', (int) $c['id'], $set);
  audit('case_decided', $c['number'], ['decision' => $dec]);
  notify((int) $e['id'], tx('Decision on ' . $c['number'], 'قرار في ' . $c['number']), $dec === 'no_action' ? tx('The case is closed with no penalty.', 'القضية اتقفلت من غير جزاء') : tx('If you disagree, you can appeal within ' . penalties()['appeal_days'] . ' working days.', 'لو مش موافق، تقدر تتظلم خلال ' . penalties()['appeal_days'] . ' أيام عمل'), '#/cases/' . $c['id'], 'case');
  return ['case' => caseOut(caseRow((int) $c['id']), $u)];
}

function a_caseAppeal(): array {
  $u = requireUser(); $c = caseRow((int) arg('id'));
  if ((int) $c['employee_id'] !== (int) $u['id']) fail('not_allowed', 403);
  if ($c['status'] !== 'decided' || !$c['appeal_due'] || today() > $c['appeal_due']) fail('appeal_closed', 409);
  $txt = str('appeal', 4000); if ($txt === '') fail('missing_reason');
  update('cases', (int) $c['id'], ['appeal' => $txt, 'appealed_at' => now(), 'status' => 'appealed', 'updated_at' => now()]);
  audit('case_appealed', $c['number']);
  foreach (['hr', 'ceo'] as $r) notifyRole($r, tx('Appeal on ' . $c['number'] . ': ' . nameEn($u), 'تظلم في ' . $c['number'] . ': ' . nameAr($u)), tx('HR or the CEO decides.', 'الموارد البشرية أو الرئيس التنفيذي يقرر'), '#/cases/' . $c['id']);
  return [];
}

/** HR or the CEO decides the appeal. If HR decided first, the CEO can still decide and the CEO's decision wins. */
function a_caseAppealDecide(): array {
  $u = requireUser(); need(hasRole($u, 'hr', 'ceo'));
  $c = caseRow((int) arg('id')); $e = employeeRow((int) $c['employee_id']);
  if ((int) $u['id'] === (int) $e['id']) fail('not_allowed', 403);
  $override = $c['status'] === 'closed' && $c['appeal_role'] === 'hr' && hasRole($u, 'ceo');
  if ($c['status'] !== 'appealed' && !$override) fail('closed', 409);
  $out = str('outcome', 20); if (!in_array($out, ['upheld', 'reduced', 'cancelled'], true)) fail('bad_decision');
  $note = str('note', 4000); if ($note === '') fail('missing_reason');
  // an override starts again from the original decision
  if ($override && $c['warning_id']) {
    $w = one('SELECT * FROM warnings WHERE id = ?', [$c['warning_id']]);
    if ($w && $w['status'] === 'cancelled' && $c['appeal_decision'] !== 'upheld') update('warnings', (int) $w['id'], ['status' => 'active']);
    $orig = one("SELECT detail FROM audit WHERE action = 'case_appeal_decided' AND target = ? ORDER BY id DESC LIMIT 1", [$c['number']]);
    $d = $orig ? json_decode((string) $orig['detail'], true) : [];
    if (!empty($d['replaced_by'])) update('warnings', (int) $d['replaced_by'], ['status' => 'cancelled']);
  }
  $replaced = null;
  if ($c['warning_id'] && $out !== 'upheld') {
    $w = one('SELECT * FROM warnings WHERE id = ?', [$c['warning_id']]);
    update('warnings', (int) $c['warning_id'], ['status' => 'cancelled']);
    if ($out === 'reduced' && $w) { $steps = setting('discipline')['steps'] ?? WARNING_STEPS; $i = stepRank($w['step']);
      if ($i > 0) $replaced = issueWarning($e, $steps[$i - 1], $c['number'] . ' (بعد التظلم / after appeal): ' . $w['reason'], (int) $u['id']); }
  }
  update('cases', (int) $c['id'], ['appeal_decision' => $out, 'appeal_note' => $note, 'appeal_by' => $u['id'], 'appeal_role' => hasRole($u, 'ceo') ? 'ceo' : 'hr',
    'appeal_decided_at' => now(), 'status' => 'closed', 'updated_at' => now()]);
  audit('case_appeal_decided', $c['number'], ['outcome' => $out, 'override' => $override, 'replaced_by' => $replaced]);
  notify((int) $e['id'], tx('Appeal decision on ' . $c['number'], 'قرار التظلم في ' . $c['number']), ['upheld' => tx('The decision stays as it was.', 'القرار زي ما هو'), 'reduced' => tx('The penalty was reduced.', 'الجزاء اتخفف'), 'cancelled' => tx('The penalty was cancelled.', 'الجزاء اتلغى')][$out], '#/cases/' . $c['id']);
  if ($override) notifyRole('hr', tx('The CEO changed the appeal decision on ' . $c['number'], 'الرئيس التنفيذي غير قرار التظلم في ' . $c['number']), '', '#/cases/' . $c['id']);
  return ['case' => caseOut(caseRow((int) $c['id']), $u)];
}

/** Cash shortages from a CSV: employee_code,day,amount,note. Each line opens a case. */
function a_shortageUpload(): array {
  $u = requireUser(); need(hasRole($u, 'hr', 'ceo', 'finance', 'admin'));
  $lines = preg_split('/\r?\n/', trim((string) arg('csv', ''))); $made = []; $errors = [];
  foreach ($lines as $i => $ln) {
    $p = str_getcsv($ln); if ($i === 0 && !is_numeric($p[2] ?? '')) continue; if (count($p) < 3) continue;
    $e = one('SELECT * FROM employees WHERE code = ?', [trim($p[0])]);
    if (!$e) { $errors[] = ['line' => $i + 1, 'error' => 'unknown_code']; continue; }
    if ((int) $e['id'] === (int) $u['id']) { $errors[] = ['line' => $i + 1, 'error' => 'not_allowed']; continue; }
    try { $c = openCaseFor($e, 'shortage', ['amount' => (float) $p[2], 'day' => trim($p[1]), 'report' => trim($p[3] ?? '') ?: 'عجز في العهدة من كشف التسوية / Shortage from the cash reconciliation', 'evidence' => 'CSV'], (int) $u['id']);
      $made[] = $c['number']; } catch (ApiError $er) { $errors[] = ['line' => $i + 1, 'error' => $er->getMessage()]; }
  }
  return ['made' => $made, 'errors' => $errors];
}

/** What a decided shortage takes from $month's pay: in full, or in instalments of at most N days' pay when the lawyer asks for that. */
function shortageDeductions(array $e, string $month, float $daily): array {
  $out = []; $cap = penalties()['shortage_max_days_per_month'];
  foreach (all("SELECT * FROM cases WHERE employee_id = ? AND kind = 'shortage' AND decision IN ('repay','repay_terminate') AND COALESCE(appeal_decision, '') != 'cancelled' AND deduct_from <= ?", [$e['id'], $month]) as $c) {
    $amt = (float) $c['amount'];
    if (!$cap) { if ($c['deduct_from'] === $month) $out[] = ['k' => 'cash_shortage', 'amount' => round($amt, 2), 'note' => $c['number']]; continue; }
    $per = (float) $cap * $daily; $i = ((int) substr($month, 0, 4) * 12 + (int) substr($month, 5, 2)) - ((int) substr($c['deduct_from'], 0, 4) * 12 + (int) substr($c['deduct_from'], 5, 2));
    $left = $amt - $i * $per; if ($left > 0) $out[] = ['k' => 'cash_shortage', 'amount' => round(min($per, $left), 2), 'note' => $c['number'] . ' · ' . ($i + 1) . '/' . (int) ceil($amt / max(1, $per))];
  }
  return $out;
}

/* ================= automatic checks (daily, from the cron or the first visit of the day) ================= */
function a_disciplineCheck(): array { $u = requireUser(); need(hasRole($u, 'hr', 'ceo', 'admin')); return disciplineCheck(true); }

/** Lateness and no show warnings, and abandonment, as the regulation says. Runs only once the work rules are published. */
function disciplineCheck(bool $force = false): array {
  if (empty(setting('rules_policy')['published'])) return ['skipped' => 'not_published'];
  if (!$force && setting('discipline_checked') === today()) return ['skipped' => 'done_today'];
  setSetting('discipline_checked', today());
  $pen = penalties(); $made = [];
  $since = (string) (setting('rules_policy')['published_on'] ?? today()); // nothing before the rules were published counts
  $has = fn(string $ref) => (bool) val('SELECT COUNT(*) FROM cases WHERE ref = ?', [$ref]);
  $auto = function (array $e, string $kind, string $ref, string $title, string $report, ?string $step) use (&$made, $pen) {
    $c = openCase($e, $kind, ['ref' => $ref, 'title' => $title, 'report' => $report, 'evidence' => 'سجل الحضور / attendance record'], null, true);
    $set = ['updated_at' => now()];
    if ($step) {
      $next = nextWarningStep((int) $e['id']); $s = maxStep($step, $next);
      if ($s === 'termination') { // the system never terminates on its own: HR decides
        update('cases', (int) $c['id'], ['escalated' => 1]); notifyRole('hr', tx('The warning ladder reached termination: ' . $c['number'], 'السلم وصل لإنهاء الخدمة: ' . $c['number']), tx('A decision is needed.', 'محتاج قرار'), '#/cases/' . $c['id']);
      } else {
        $set += ['warning_id' => issueWarning($e, $s, $c['number'] . ': ' . $title, null), 'decision' => 'warning', 'decided_at' => now(), 'status' => 'decided',
          'decision_note' => 'إنذار أوتوماتيك حسب لائحة الجزاءات / Automatic warning under the penalties regulation',
          'appeal_due' => addWorkDays($e, today(), (int) $pen['appeal_days'])];
      }
    }
    update('cases', (int) $c['id'], $set); $made[] = $c['number'];
  };
  // leavers whose last day has passed are not checked (attSummary also stops at the last day)
  foreach (all("SELECT * FROM employees WHERE status != 'left' AND role NOT IN ('admin','legal') AND (left_at IS NULL OR left_at = '' OR left_at >= ?)", [today()]) as $e) {
    $flex = !empty(scheduleOf($e)['flex']); // flexible hours have no lateness
    $absentAll = [];
    foreach ([date('Y-m', strtotime('first day of last month')), date('Y-m')] as $m) {
      if ($m < substr($since, 0, 7)) continue;
      $days = array_values(array_filter(attSummary((int) $e['id'], $m)['days'], fn($d) => $d['day'] >= $since));
      if (!$flex) {
        $late = array_values(array_filter($days, fn($d) => $d['state'] === 'late'));
        if (count($late) >= (int) $pen['late_verbal_at'] && !$has("late:{$e['id']}:$m:v"))
          $auto($e, 'lateness', "late:{$e['id']}:$m:v", "تأخير " . $pen['late_verbal_at'] . " مرات في شهر $m / Late " . $pen['late_verbal_at'] . " times in $m", implode(', ', array_map(fn($d) => $d['day'] . ' (' . $d['late_minutes'] . ' min)', array_slice($late, 0, (int) $pen['late_verbal_at']))), 'verbal');
        if (count($late) >= (int) $pen['late_written_at'] && !$has("late:{$e['id']}:$m:w"))
          $auto($e, 'lateness', "late:{$e['id']}:$m:w", "تأخير " . $pen['late_written_at'] . " مرات في شهر $m / Late " . $pen['late_written_at'] . " times in $m", implode(', ', array_map(fn($d) => $d['day'] . ' (' . $d['late_minutes'] . ' min)', array_slice($late, 0, (int) $pen['late_written_at']))), 'written_1');
      }
      foreach ($days as $d) if ($d['state'] === 'absent') {
        $absentAll[] = $d['day'];
        if (!$has("noshow:{$e['id']}:{$d['day']}")) $auto($e, 'no_show', "noshow:{$e['id']}:{$d['day']}", "غياب من غير إذن يوم {$d['day']} / No show on {$d['day']}", 'مفيش تسجيل حضور ولا إجازة معتمدة / No check in and no approved leave', $pen['no_show_warning']);
      }
    }
    // abandonment: N working days in a row, or M in the last 12 months
    $run = 0; $best = 0; $prev = null;
    foreach (attSummary((int) $e['id'], date('Y-m', strtotime('first day of -2 months')))['days'] as $d) if ($d['state'] === 'absent' && $d['day'] >= $since) $absentAll[] = $d['day']; // a run can start two months back
    $absentAll = array_values(array_unique($absentAll)); sort($absentAll);
    foreach ($absentAll as $day) { $gap = $prev ? workDaysBetween($e, $prev, $day) : 1; $run = $gap === 1 ? $run + 1 : 1; $best = max($best, $run); $prev = $day; }
    $year = (int) val("SELECT COUNT(*) FROM cases WHERE employee_id = ? AND kind = 'no_show' AND created_at >= ?", [$e['id'], date('Y-m-d', strtotime('-12 months'))]);
    if (($best >= (int) $pen['abandon_consecutive'] || $year >= (int) $pen['abandon_year']) && !$has("abandon:{$e['id']}:" . date('Y'))) {
      $auto($e, 'abandonment', "abandon:{$e['id']}:" . date('Y'), 'انقطاع عن العمل / Job abandonment',
        "أيام غياب متتالية: $best · غياب في آخر 12 شهر: $year. لازم إنذار مكتوب بالبريد قبل قرار إنهاء الخدمة. / Consecutive no shows: $best · no shows in 12 months: $year. A written notice must be sent before the termination decision.", null);
      notifyRole('hr', tx('Job abandonment: ' . nameEn($e), 'انقطاع عن العمل: ' . nameAr($e)), tx('Send the written notice and start the leaving steps.', 'ابعت الإنذار المكتوب وابدأ إجراءات إنهاء الخدمة'), '#/cases');
    }
  }
  return ['made' => $made];
}
/** 1 when $b is the next working day after $a for this person. */
function workDaysBetween(array $e, string $a, string $b): int { $n = 0; for ($d = date('Y-m-d', strtotime("$a +1 day")); $d <= $b && $n < 400; $d = date('Y-m-d', strtotime("$d +1 day"))) if (isWorkDay($d, $e)) $n++; return $n; }
