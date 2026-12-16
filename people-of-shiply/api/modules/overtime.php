<?php
// Automatic overtime: nobody files overtime by hand. A person whose contract includes overtime (employees.overtime_eligible)
// gets it recorded from their attendance when they check out after their shift end (or work a rest day or holiday when the
// CEO allows it). The record is an overtime request flagged auto that goes through the normal approval chain, so the manager
// confirms it or reduces the hours; or, if the CEO chose so in Settings, it is approved at once. People without overtime in
// their contract get no record; their manager only sees "worked late, not paid as overtime by contract".
declare(strict_types=1);

/** Overtime rules (Settings, CEO only), with the defaults filled in. */
function overtimeCfg(): array {
  $d = defaultSettings()['overtime'];
  return array_replace($d, (array) (setting('overtime') ?: []));
}

/** Columns shared with the contracts module (same names, same types: addColumn is idempotent) and the hub text update. */
function overtimeMigrate(): void {
  addColumn('employees', 'overtime_eligible', 'INT DEFAULT 0');           // 1: the contract includes overtime, recorded automatically
  addColumn('employees', 'overtime_rate_day', 'DECIMAL(6,3)');           // own day rate (× the hourly rate); empty = company default
  addColumn('employees', 'overtime_rate_night', 'DECIMAL(6,3)');         // own night rate; empty = company default
  // the starter hub guide said overtime is asked for by hand; an untouched copy gets the new text (an edited one is left alone)
  try {
    $old = 'choose the day and hours. It needs your manager\'s approval and a check in on that day.';
    foreach (all("SELECT id, body, body_ar FROM hub_articles WHERE akey = 'howto-requests'") as $r) {
      if (!str_contains((string) $r['body'], $old)) continue;
      $new = null; foreach (hubStarterArticles() as $a) if ($a['akey'] === 'howto-requests') $new = $a;
      if ($new) update('hub_articles', (int) $r['id'], ['title' => $new['title'], 'title_ar' => $new['title_ar'], 'summary' => $new['summary'], 'summary_ar' => $new['summary_ar'], 'body' => $new['body'], 'body_ar' => $new['body_ar'], 'updated_at' => now()]);
    }
  } catch (Throwable $e) { /* the hub table may not exist yet on a first install */ }
}

/** The person's overtime rates: their own if set on their file, else the company's (Settings, payroll). */
function overtimeRates(array $e): array {
  $p = setting('payroll');
  $own = fn($v) => is_numeric($v) && (float) $v > 0 ? (float) $v : null;
  return ['day' => $own($e['overtime_rate_day'] ?? null) ?? (float) $p['ot_day'], 'night' => $own($e['overtime_rate_night'] ?? null) ?? (float) $p['ot_night']];
}

/** Is minute $ts inside the night window (for example 22:00 to 06:00)? */
function overtimeIsNight(int $ts, string $from, string $to): bool {
  $hm = date('H:i', $ts);
  return $from > $to ? ($hm >= $from || $hm < $to) : ($hm >= $from && $hm < $to);
}

/**
 * The extra time worked on $day as attendance shows it, whatever the contract says (the caller checks eligibility).
 * Null when there is none. 'hours' is 0 when it is under the minimum. Never on leave, before go live, for flexible hours
 * or for people who do not check in.
 */
function overtimeExtra(array $e, string $day): ?array {
  $c = overtimeCfg();
  if (isset($e['track_attendance']) && !(int) $e['track_attendance']) return null;
  if (!attCounts($day)) return null; // before the go live day nothing counts
  if (!empty(scheduleAt($e, $day)['flex'])) return null; // flexible hours count weekly hours, there is no shift end
  $r = one('SELECT check_in, check_out FROM attendance WHERE employee_id = ? AND day = ?', [$e['id'], $day]);
  if (!$r || !$r['check_in'] || !$r['check_out']) return null;
  $in = strtotime((string) $r['check_in']); $out = strtotime((string) $r['check_out']);
  $work = isWorkDay($day, $e);
  if ($work) {
    if (onLeave((int) $e['id'], $day)) return null;
    [, $end] = shiftWindow($e, $day);
    $start = max($end, $in);
  } else {
    $start = $in; // a rest day or an official holiday: the whole time worked
  }
  if ($out <= $start) return null;
  $minutes = (int) floor(($out - $start) / 60);
  $step = max(1, (int) $c['step_minutes']);
  $hours = $minutes < (int) $c['min_minutes'] ? 0.0 : floor($minutes / $step) * $step / 60;
  $capped = false;
  if ((float) $c['max_hours'] > 0 && $hours > (float) $c['max_hours']) { $hours = (float) $c['max_hours']; $capped = true; }
  $night = 0; for ($t = $start; $t < $out; $t += 60) if (overtimeIsNight($t, (string) $c['night_from'], (string) $c['night_to'])) $night++;
  return ['day' => $day, 'start' => date('H:i', $start), 'end' => date('H:i', $out), 'minutes' => $minutes, 'hours' => round($hours, 2),
    'night' => $night * 2 >= max(1, $minutes), 'off_day' => !$work, 'holiday' => !$work && isHoliday($day), 'capped' => $capped];
}

/** The automatic overtime record of one day (any status but cancelled), or null. */
function autoOvertimeRow(int $empId, string $day): ?array {
  foreach (all("SELECT * FROM requests WHERE employee_id = ? AND type = 'overtime' AND status != 'cancelled' ORDER BY id DESC", [$empId]) as $r) {
    $d = json_decode((string) $r['data'], true) ?: [];
    if (($d['day'] ?? '') === $day && !empty($d['auto'])) return $r + ['_data' => $d];
  }
  return null;
}
/** An older overtime request filed by hand for that day (before overtime became automatic): never recorded twice. */
function manualOvertimeFor(int $empId, string $day): bool {
  foreach (all("SELECT data FROM requests WHERE employee_id = ? AND type = 'overtime' AND status IN ('pending', 'approved')", [$empId]) as $r) {
    $d = json_decode((string) $r['data'], true) ?: [];
    if (($d['day'] ?? '') === $day && empty($d['auto'])) return true;
  }
  return false;
}

/**
 * Bring the automatic overtime record of one person and day in line with attendance. Called on check out, when an attendance
 * correction is approved, when eligibility changes on the person's file and by the nightly catch up.
 * A record still waiting is updated or cancelled; one already decided (approved or rejected) is left alone.
 * Returns what happened: created, approved, updated, cancelled or null.
 */
function syncAutoOvertime(array $e, string $day, string $why = 'checkout'): ?string {
  $e = employeeRow((int) $e['id']) ?: $e;
  $have = autoOvertimeRow((int) $e['id'], $day);
  $x = !empty($e['overtime_eligible']) && $e['status'] !== 'left' ? overtimeExtra($e, $day) : null;
  if ($x && $x['off_day'] && empty(overtimeCfg()['off_days'])) $x = null; // rest day and holiday work: paid as holiday work unless the CEO allows overtime too
  if ($x && $x['hours'] <= 0) $x = null;
  if ($have) {
    if ($have['status'] !== 'pending') return null;
    $d = $have['_data'];
    if (!$x) { // the extra time is gone (corrected, leave, no longer eligible): the waiting record is cancelled
      update('requests', (int) $have['id'], ['status' => 'cancelled', 'updated_at' => now()]);
      insert('request_actions', ['request_id' => $have['id'], 'actor_id' => null, 'action' => 'cancelled', 'note' => tx('Cancelled automatically: the attendance of that day no longer shows overtime', 'اتلغى أوتوماتيك: حضور اليوم ده مبقاش فيه وقت إضافي'), 'at' => now()]);
      audit('overtime_auto_cancelled', 'overtime#' . $have['id'], ['employee' => $e['code'], 'day' => $day, 'why' => $why]);
      return 'cancelled';
    }
    if ((float) $d['recorded_hours'] === (float) $x['hours'] && $d['start'] === $x['start'] && $d['end'] === $x['end'] && (bool) $d['night'] === (bool) $x['night']) return null;
    $nd = array_replace($d, ['start' => $x['start'], 'end' => $x['end'], 'minutes' => $x['minutes'], 'hours' => $x['hours'], 'recorded_hours' => $x['hours'], 'night' => $x['night'], 'off_day' => $x['off_day'], 'capped' => $x['capped']]);
    unset($nd['reduced_from']);
    update('requests', (int) $have['id'], ['data' => json_encode($nd, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    insert('request_actions', ['request_id' => $have['id'], 'actor_id' => null, 'action' => 'updated', 'note' => tx('Updated from corrected attendance: ' . $x['start'] . ' to ' . $x['end'] . ', ' . $x['hours'] . ' h', 'اتحدث من الحضور بعد التصحيح: من ' . $x['start'] . ' لـ ' . $x['end'] . '، ' . $x['hours'] . ' ساعة'), 'at' => now()]);
    audit('overtime_auto_updated', 'overtime#' . $have['id'], ['employee' => $e['code'], 'day' => $day, 'hours' => $x['hours'], 'why' => $why]);
    return 'updated';
  }
  if (!$x || manualOvertimeFor((int) $e['id'], $day)) return null;
  $data = ['auto' => true, 'day' => $day, 'start' => $x['start'], 'end' => $x['end'], 'minutes' => $x['minutes'], 'hours' => $x['hours'], 'recorded_hours' => $x['hours'],
    'night' => $x['night'], 'off_day' => $x['off_day'], 'capped' => $x['capped'], 'source' => $why, 'reason' => ''];
  $auto = overtimeCfg()['approval'] === 'auto';
  $hEn = $x['hours'] . ' h on ' . $day . ' (' . $x['start'] . ' to ' . $x['end'] . ')'; $hAr = $x['hours'] . ' ساعة يوم ' . $day . ' (من ' . $x['start'] . ' لـ ' . $x['end'] . ')';
  if ($auto) {
    $chain = resolveChain('overtime', $data, $e);
    $id = insert('requests', ['type' => 'overtime', 'employee_id' => $e['id'], 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'status' => 'approved', 'step' => count($chain),
      'chain' => json_encode($chain), 'created_at' => now(), 'updated_at' => now(), 'created_by' => null, 'step_at' => now()]);
    insert('request_actions', ['request_id' => $id, 'actor_id' => null, 'action' => 'created', 'note' => '', 'at' => now()]);
    insert('request_actions', ['request_id' => $id, 'actor_id' => null, 'action' => 'approved', 'note' => tx('Approved automatically (company setting)', 'اتوافق عليه أوتوماتيك (إعداد الشركة)'), 'at' => now()]);
    audit('overtime_auto_approved', 'overtime#' . $id, ['employee' => $e['code'], 'day' => $day, 'hours' => $x['hours'], 'why' => $why]);
    notify((int) $e['id'], tx('Overtime recorded: ' . $hEn, 'وقتك الإضافي اتسجل: ' . $hAr), tx('It is approved and will be in your pay. Thank you for the extra effort.', 'اتوافق عليه وهيبقى في مرتبك. شكرا على مجهودك الزيادة.'), '#/requests', 'request');
    if (!empty($e['manager_id'])) notify((int) $e['manager_id'], tx('Overtime recorded for ' . nameEn($e) . ': ' . $hEn, 'وقت إضافي اتسجل لـ ' . nameAr($e) . ': ' . $hAr), tx('Approved automatically by the company setting. Nothing for you to do.', 'اتوافق عليه أوتوماتيك حسب إعداد الشركة. مفيش حاجة مطلوبة منك.'), '#/team');
    return 'approved';
  }
  $id = createRequest('overtime', (int) $e['id'], $data, null);
  audit('overtime_auto_recorded', 'overtime#' . $id, ['employee' => $e['code'], 'day' => $day, 'hours' => $x['hours'], 'why' => $why]);
  notify((int) $e['id'], tx('Overtime recorded: ' . $hEn, 'وقتك الإضافي اتسجل: ' . $hAr), tx('Recorded automatically from your check out. Your manager will confirm it; you do not need to do anything.', 'اتسجل أوتوماتيك من انصرافك. مديرك هيأكده، ومش مطلوب منك أي حاجة.'), '#/requests', 'request');
  return 'created';
}

/** Nightly catch up: the last few days of every person, for check outs sent late from a phone without signal or corrected later. */
function overtimeCatchUp(?int $onlyEmp = null, bool $force = false): array {
  $c = overtimeCfg();
  if (!$force && $onlyEmp === null) {
    if ((string) setting('ot_catchup_day', '') === today()) return [];
    setSetting('ot_catchup_day', today());
  }
  $from = date('Y-m-d', strtotime('-' . max(1, (int) $c['catchup_days']) . ' days'));
  $done = [];
  // eligible people with attendance in the window, and anyone with an automatic record still waiting there
  $ids = $onlyEmp !== null ? [$onlyEmp] : array_map('intval', array_column(all("SELECT DISTINCT employee_id FROM attendance WHERE day >= ? AND day <= ? AND check_out IS NOT NULL", [$from, today()]), 'employee_id'));
  if ($onlyEmp === null) foreach (all("SELECT employee_id, data FROM requests WHERE type = 'overtime' AND status = 'pending'") as $r) { $d = json_decode((string) $r['data'], true) ?: []; if (!empty($d['auto']) && ($d['day'] ?? '') >= $from) $ids[] = (int) $r['employee_id']; }
  foreach (array_unique($ids) as $id) {
    $e = employeeRow($id); if (!$e) continue;
    $days = array_column(all('SELECT day FROM attendance WHERE employee_id = ? AND day >= ? AND day <= ?', [$id, $from, today()]), 'day');
    foreach (all("SELECT data FROM requests WHERE employee_id = ? AND type = 'overtime' AND status = 'pending'", [$id]) as $r) { $d = json_decode((string) $r['data'], true) ?: []; if (!empty($d['auto']) && ($d['day'] ?? '') >= $from) $days[] = $d['day']; }
    foreach (array_unique($days) as $day) { $res = syncAutoOvertime($e, (string) $day, 'catch_up'); if ($res) $done[] = [$e['code'], $day, $res]; }
  }
  return $done;
}

/** What a manager sees on the team board for one person and day: the automatic record, or late work not paid by contract. */
function overtimeBoardInfo(array $e, string $day): ?array {
  $have = autoOvertimeRow((int) $e['id'], $day);
  if ($have) return ['kind' => 'auto', 'status' => $have['status'], 'hours' => (float) $have['_data']['hours'], 'id' => (int) $have['id']];
  if (!empty($e['overtime_eligible'])) return null;
  $x = overtimeExtra($e, $day);
  if ($x && $x['minutes'] >= (int) overtimeCfg()['min_minutes']) return ['kind' => 'not_in_contract', 'minutes' => $x['minutes']];
  return null;
}
