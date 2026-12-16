<?php
// People of Shiply: what happens around an approval.
// Files attached to a request (sick notes, receipts), reminders and escalation when an approval is left waiting,
// and delegation: an approver names someone to approve for them for a date range.
declare(strict_types=1);

const REQUEST_MAX_FILES = 3;
const ROLE_STEPS_LOCKED = ['hr', 'finance', 'ceo']; // these steps only go to someone with the same role, or to the CEO

/* ---------- attachments ---------- */

/** Sick leave longer than leave.sick_note_after_days working days, and every expense claim, must carry a file. */
function requestNeedsFile(string $type, array $data): bool {
  if ($type === 'expense') return true;
  if ($type === 'leave' && ($data['leave_type'] ?? '') === 'sick') return (float) ($data['days'] ?? 0) > (float) (setting('leave')['sick_note_after_days'] ?? 1);
  return false;
}

/** Files sent with the form (field "files[]" or "file"): checked for type and size before anything is saved. */
function requestUploads(): array {
  $out = [];
  foreach (['files', 'file'] as $field) {
    $f = $_FILES[$field] ?? null; if (!$f) continue;
    $n = is_array($f['name']) ? count($f['name']) : 1;
    for ($i = 0; $i < $n; $i++) {
      $one = is_array($f['name']) ? ['name' => $f['name'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]] : $f;
      if ($one['error'] === UPLOAD_ERR_NO_FILE) continue;
      if ($one['error'] === UPLOAD_ERR_INI_SIZE || $one['error'] === UPLOAD_ERR_FORM_SIZE) fail('file_too_big');
      if ($one['error'] !== UPLOAD_ERR_OK) fail('no_file');
      if ($one['size'] > 10 * 1024 * 1024) fail('file_too_big');
      $mime = (new finfo(FILEINFO_MIME_TYPE))->file($one['tmp_name']);
      $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
      if (!$ext) fail('bad_file_type');
      $out[] = $one + ['mime' => $mime, 'ext' => $ext];
    }
  }
  if (count($out) > REQUEST_MAX_FILES) fail('too_many_files');
  return $out;
}
function requestFilesSave(int $reqId, array $files, int $by): void {
  if (!$files) return;
  $dir = POS_ROOT . '/data/uploads/requests/' . date('Y-m'); if (!is_dir($dir)) mkdir($dir, 0770, true);
  foreach ($files as $f) {
    $path = $dir . '/r' . $reqId . '-' . bin2hex(random_bytes(8)) . '.' . $f['ext'];
    if (!move_uploaded_file($f['tmp_name'], $path) && !rename($f['tmp_name'], $path)) fail('save_failed', 500);
    $name = mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '', (string) $f['name']) ?: 'file.' . $f['ext'], 0, 120);
    insert('request_files', ['request_id' => $reqId, 'file' => substr($path, strlen(POS_ROOT) + 1), 'mime' => $f['mime'], 'name' => $name, 'size' => (int) $f['size'],
      'uploaded_by' => $by, 'uploaded_at' => now()]);
  }
  audit('request_files_added', '#' . $reqId, ['files' => count($files)]);
}
function requestFilesOf(int $reqId): array {
  return array_map(fn($f) => ['id' => (int) $f['id'], 'name' => $f['name'], 'mime' => $f['mime'], 'size' => (int) $f['size'], 'uploaded_at' => $f['uploaded_at']],
    all('SELECT id, name, mime, size, uploaded_at FROM request_files WHERE request_id = ? ORDER BY id', [$reqId]));
}

/** Who may open a request's files: the requester, anyone who is or was an approver on its chain (delegates and escalation included),
    HR, finance for expense claims, and the CEO. */
function canSeeRequestFiles(array $u, array $r): bool {
  if ((int) $r['employee_id'] === (int) $u['id'] || in_array($u['role'], ['hr', 'ceo'], true)) return true;
  if ($u['role'] === 'finance' && $r['type'] === 'expense') return true;
  $steps = array_merge(json_decode((string) $r['chain'], true) ?: [], json_decode((string) ($r['esc'] ?? ''), true) ?: []);
  foreach ($steps as $s) if (stepCovers($s, $u, (int) $r['employee_id'], true) !== null) return true;
  return (bool) val("SELECT COUNT(*) FROM request_actions WHERE request_id = ? AND actor_id = ? AND action IN ('approved','rejected')", [$r['id'], $u['id']]);
}

/** The requester adds files to a request still waiting (for example the sick note after a doctor's visit). */
function a_requestAttach(): array {
  $u = requireUser();
  $r = one('SELECT * FROM requests WHERE id = ? AND employee_id = ?', [(int) arg('id'), $u['id']]); if (!$r) fail('not_found', 404);
  need($r['status'] === 'pending', 'wrong_status', 409);
  $files = requestUploads(); if (!$files) fail('no_file');
  if ((int) val('SELECT COUNT(*) FROM request_files WHERE request_id = ?', [$r['id']]) + count($files) > REQUEST_MAX_FILES) fail('too_many_files');
  requestFilesSave((int) $r['id'], $files, (int) $u['id']);
  insert('request_actions', ['request_id' => $r['id'], 'actor_id' => $u['id'], 'action' => 'attached', 'note' => '', 'at' => now()]);
  return ['files' => requestFilesOf((int) $r['id'])];
}

function a_requestFile(): void {
  $u = requireUser();
  $f = one('SELECT * FROM request_files WHERE id = ?', [(int) ($_GET['id'] ?? 0)]); if (!$f) fail('not_found', 404);
  $r = one('SELECT * FROM requests WHERE id = ?', [$f['request_id']]); if (!$r) fail('not_found', 404);
  need(canSeeRequestFiles($u, $r));
  $path = realpath(POS_ROOT . '/' . $f['file']);
  if (!$path || !str_starts_with($path, realpath(POS_ROOT . '/data/uploads'))) fail('not_found', 404);
  if ((int) $r['employee_id'] !== (int) $u['id']) audit('request_file_viewed', $r['type'] . '#' . $r['id'], ['file' => (int) $f['id']]);
  header('Content-Type: ' . $f['mime']);
  header('Content-Disposition: inline; filename="request-' . (int) $r['id'] . '-' . (int) $f['id'] . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
  header('X-Content-Type-Options: nosniff');
  header('Content-Length: ' . filesize($path));
  readfile($path);
}

/* ---------- who approves a step ---------- */

/** Everyone who holds a step: the named manager, or every active person with the role. */
function stepHolders(string $step): array {
  if (str_starts_with($step, 'manager:')) return [(int) substr($step, 8)];
  return array_map('intval', array_column(all("SELECT id FROM employees WHERE role = ? AND status != 'left'", [$step]), 'id'));
}
function activeDelegationsTo(int $delegateId, ?string $day = null): array {
  $day = $day ?: today();
  return all('SELECT * FROM delegations WHERE delegate_id = ? AND cancelled_at IS NULL AND from_day <= ? AND to_day >= ?', [$delegateId, $day, $day]);
}
function activeDelegationsFrom(int $empId, ?string $day = null): array {
  $day = $day ?: today();
  return all('SELECT * FROM delegations WHERE employee_id = ? AND cancelled_at IS NULL AND from_day <= ? AND to_day >= ?', [$empId, $day, $day]);
}
/** Can a delegate hold this kind of step for the delegator? HR, finance and CEO steps only go to the same role or to the CEO. */
function delegateFitsStep(string $step, array $delegate): bool {
  if (str_starts_with($step, 'manager:') || !in_array($step, ROLE_STEPS_LOCKED, true)) return true;
  return $delegate['role'] === $step || $delegate['role'] === 'ceo';
}
/** 0 when $u holds the step, the delegator's id when $u holds it as their delegate, null when not at all.
    $anyTime: for opening files, a delegation that has ended still counts. */
function stepCovers(string $step, array $u, int $requesterId, bool $anyTime = false): ?int {
  if ((int) $u['id'] === $requesterId) return null; // nobody approves their own request, directly, by delegation or by escalation
  if (stepMatches($step, $u)) return 0;
  $dels = $anyTime ? all('SELECT * FROM delegations WHERE delegate_id = ? AND cancelled_at IS NULL', [$u['id']]) : activeDelegationsTo((int) $u['id']);
  foreach ($dels as $d) {
    if ((int) $d['employee_id'] === $requesterId) continue;
    $from = one('SELECT * FROM employees WHERE id = ?', [$d['employee_id']]);
    if (!$from || !stepMatches($step, $from) || !delegateFitsStep($step, $u)) continue;
    return (int) $d['employee_id'];
  }
  return null;
}
/** May $u act on this pending request now? Returns how: on behalf of whom, and whether through escalation. */
function requestActor(array $r, array $u): ?array {
  if ((int) $r['employee_id'] === (int) $u['id']) return null;
  $chain = is_array($r['chain']) ? $r['chain'] : (json_decode((string) $r['chain'], true) ?: []);
  $step = $chain[(int) $r['step']] ?? null; if ($step === null) return null;
  $steps = array_merge([$step], json_decode((string) ($r['esc'] ?? ''), true) ?: []);
  foreach ($steps as $i => $s) {
    $by = stepCovers($s, $u, (int) $r['employee_id']);
    if ($by !== null) return ['on_behalf' => $by ?: null, 'escalated' => $i > 0, 'step' => $s];
  }
  return null;
}
/** Tell the delegates of a step's holders too. */
function notifyDelegates(string $step, int $requesterId, string $title, string $link): void {
  foreach (stepHolders($step) as $h) foreach (activeDelegationsFrom($h) as $d) {
    $del = one("SELECT * FROM employees WHERE id = ? AND status != 'left'", [$d['delegate_id']]);
    if ($del && (int) $del['id'] !== $requesterId && delegateFitsStep($step, $del)) notify((int) $del['id'], $title, tx('On behalf of ' . nameEn(one('SELECT name, name_ar FROM employees WHERE id = ?', [$h])), 'بالنيابة عن ' . nameAr(one('SELECT name, name_ar FROM employees WHERE id = ?', [$h]))), $link);
  }
}

/** Names waiting on a request now (for the requester: "waiting on X since date"). */
function waitingOn(array $r): array {
  $chain = is_array($r['chain']) ? $r['chain'] : (json_decode((string) $r['chain'], true) ?: []);
  $step = $chain[(int) $r['step']] ?? null; if ($step === null) return [];
  $out = [];
  foreach (array_merge([$step], json_decode((string) ($r['esc'] ?? ''), true) ?: []) as $i => $s) {
    $ids = array_filter(stepHolders($s), fn($id) => $id !== (int) $r['employee_id']);
    $people = $ids ? all('SELECT id, name, name_ar FROM employees WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')') : [];
    $dels = [];
    foreach ($ids as $h) foreach (activeDelegationsFrom($h) as $d) { $p = one('SELECT id, name, name_ar, role FROM employees WHERE id = ?', [$d['delegate_id']]); if ($p && (int) $p['id'] !== (int) $r['employee_id'] && delegateFitsStep($s, $p)) $dels[] = ['id' => (int) $p['id'], 'name' => $p['name'], 'name_ar' => $p['name_ar']]; }
    $out[] = ['step' => $s, 'escalated' => $i > 0, 'people' => $people, 'delegates' => $dels];
  }
  return $out;
}

/* ---------- reminders and escalation ---------- */

/** Working days that have passed since a moment (the day itself does not count). */
function workDaysSince(string $at): int {
  $n = 0; $d = date('Y-m-d', strtotime(substr($at, 0, 10) . ' +1 day')); $end = today(); $guard = 0;
  while ($d <= $end && $guard++ < 400) { if (isWorkDay($d)) $n++; $d = date('Y-m-d', strtotime("$d +1 day")); }
  return $n;
}
/** The next level up for a waiting step: the approver's own manager, then HR, then the CEO. Never the requester, never back down. */
function escalationLadder(array $r): array {
  $chain = json_decode((string) $r['chain'], true) ?: [];
  $step = $chain[(int) $r['step']] ?? null; if ($step === null || $step === 'ceo') return [];
  $req = (int) $r['employee_id'];
  $holders = stepHolders($step);
  // the CEO is the top: a step held by the CEO is never sent down
  if ($holders && !array_filter($holders, fn($h) => val('SELECT role FROM employees WHERE id = ?', [$h]) !== 'ceo')) return [];
  $cands = [];
  if (count($holders) === 1) { $m = (int) val('SELECT manager_id FROM employees WHERE id = ?', [$holders[0]]); if ($m) $cands[] = 'manager:' . $m; }
  if ($step !== 'hr') $cands[] = 'hr';
  $cands[] = 'ceo';
  $covered = $holders; $out = [];
  foreach ($cands as $c) {
    $h = array_values(array_filter(stepHolders($c), fn($id) => $id !== $req)); // the requester never becomes their own approver
    if (!$h || !array_diff($h, $covered)) continue;
    $out[] = $c; $covered = array_merge($covered, $h);
    if (array_filter($h, fn($id) => val('SELECT role FROM employees WHERE id = ?', [$id]) === 'ceo')) break; // the CEO is the last level
  }
  return $out;
}
/** Runs from the background jobs: remind after approvals.remind_after_days working days, escalate every approvals.escalate_after_days. */
function approvalReminders(): void {
  $cfg = setting('approvals') ?: [];
  $remind = max(1, (int) ($cfg['remind_after_days'] ?? 2)); $esc = max(1, (int) ($cfg['escalate_after_days'] ?? 4));
  foreach (all("SELECT r.*, e.name, e.name_ar FROM requests r JOIN employees e ON e.id = r.employee_id WHERE r.status = 'pending'") as $r) {
    $since = $r['step_at'] ?: $r['updated_at'] ?: $r['created_at']; if (!$since) continue;
    $days = workDaysSince($since);
    $chain = json_decode((string) $r['chain'], true) ?: []; $step = $chain[(int) $r['step']] ?? null; if ($step === null) continue;
    $who = $r['name_ar'] ?: $r['name']; $whoEn = $r['name'] ?: $who;
    if ($days >= $remind && (string) $r['reminded_step'] !== (string) $r['step']) {
      $title = tx('Reminder: a request has waited ' . $days . ' working days for you · ' . typeLabelEn($r['type']) . ' · ' . $whoEn, 'تذكير: طلب مستني موافقتك من ' . $days . ' أيام عمل · ' . typeLabelAr($r['type']) . ' · ' . $who);
      foreach (stepHolders($step) as $h) if ($h !== (int) $r['employee_id']) notify($h, $title, tx('Your colleague is waiting for an answer. A quick yes or no helps them plan.', 'زميلك مستني رد. موافقة أو رفض سريع بيساعده يخطط'), '#/approvals', 'approval_wait');
      notifyDelegates($step, (int) $r['employee_id'], $title, '#/approvals');
      update('requests', (int) $r['id'], ['reminded_step' => (int) $r['step']]);
      insert('request_actions', ['request_id' => $r['id'], 'actor_id' => null, 'action' => 'reminded', 'note' => $step, 'at' => now()]);
    }
    $level = (int) ($r['esc_level'] ?? 0);
    if ($days >= $esc * ($level + 1)) {
      $have = json_decode((string) ($r['esc'] ?? ''), true) ?: [];
      $next = null; foreach (escalationLadder($r) as $c) if (!in_array($c, $have, true)) { $next = $c; break; }
      if ($next === null) continue;
      $have[] = $next;
      update('requests', (int) $r['id'], ['esc' => json_encode($have), 'esc_level' => $level + 1]);
      insert('request_actions', ['request_id' => $r['id'], 'actor_id' => null, 'action' => 'escalated', 'note' => $next, 'at' => now()]);
      audit('request_escalated', $r['type'] . '#' . $r['id'], ['to' => $next, 'waiting_days' => $days]);
      $title = tx('A request came up to you after ' . $days . ' working days with no answer · ' . typeLabelEn($r['type']) . ' · ' . $whoEn, 'طلب اتصعد ليك بعد ' . $days . ' أيام عمل من غير رد · ' . typeLabelAr($r['type']) . ' · ' . $who);
      foreach (stepHolders($next) as $h) if ($h !== (int) $r['employee_id']) notify($h, $title, tx('The first approver has not answered for ' . $days . ' working days, so you can decide it now.', 'أول موافق مردش بقاله ' . $days . ' أيام عمل، فتقدر تقرر انت دلوقتي'), '#/approvals', 'approval_wait');
      foreach (stepHolders($step) as $h) if ($h !== (int) $r['employee_id']) notify($h, tx('A request went one level up: ' . typeLabelEn($r['type']) . ' · ' . $whoEn, 'الطلب اتصعد للمستوى الأعلى: ' . typeLabelAr($r['type']) . ' · ' . $who), tx('You can still decide it.', 'لسه تقدر تقرر فيه'), '#/approvals');
    }
  }
}

/** Approval timing rules: reminder and escalation days, and when a sick note becomes required. */
function a_approvalRules(): array {
  requireUser();
  $a = setting('approvals') ?: [];
  return ['rules' => ['remind_after_days' => (int) ($a['remind_after_days'] ?? 2), 'escalate_after_days' => (int) ($a['escalate_after_days'] ?? 4),
    'sick_note_after_days' => (float) (setting('leave')['sick_note_after_days'] ?? 1), 'max_files' => REQUEST_MAX_FILES]];
}
function a_approvalRulesSave(): array {
  $u = requireUser(); need(can($u, 'settings.manage'));
  $r = (int) arg('remind_after_days', 2); $e = (int) arg('escalate_after_days', 4); $s = (float) arg('sick_note_after_days', 1);
  if ($r < 1 || $r > 30 || $e < 1 || $e > 60 || $s < 0 || $s > 30) fail('bad_value');
  if ($e <= $r) fail('escalate_before_remind');
  setSetting('approvals', array_replace(setting('approvals') ?: [], ['remind_after_days' => $r, 'escalate_after_days' => $e]));
  setSetting('leave', array_replace(setting('leave') ?: [], ['sick_note_after_days' => $s]));
  audit('settings_saved', 'approvals', ['remind_after_days' => $r, 'escalate_after_days' => $e, 'sick_note_after_days' => $s]);
  return a_approvalRules();
}

/* ---------- delegation ---------- */

function delegationRow(array $d): array {
  $p = fn($id) => one('SELECT id, code, name, name_ar, role FROM employees WHERE id = ?', [$id]);
  return ['id' => (int) $d['id'], 'from' => $p($d['employee_id']), 'to' => $p($d['delegate_id']), 'from_day' => $d['from_day'], 'to_day' => $d['to_day'],
    'note' => $d['note'], 'created_at' => $d['created_at'], 'cancelled_at' => $d['cancelled_at'],
    'active' => !$d['cancelled_at'] && $d['from_day'] <= today() && $d['to_day'] >= today(), 'covers' => delegationCovers(employeeRow((int) $d['employee_id']), employeeRow((int) $d['delegate_id']))];
}
/** What a delegation can carry: the delegator's manager steps always; their role step only if the delegate fits it. */
function delegationCovers(array $from, array $to): array {
  $c = [];
  if (isManager($from)) $c[] = 'manager';
  if ($from['role'] !== 'employee' && delegateFitsStep($from['role'], $to)) $c[] = $from['role'];
  return $c;
}
function a_delegations(): array {
  $u = requireUser();
  $mine = array_map('delegationRow', all('SELECT * FROM delegations WHERE employee_id = ? AND (cancelled_at IS NULL) AND to_day >= ? ORDER BY from_day', [$u['id'], today()]));
  $toMe = array_map('delegationRow', all('SELECT * FROM delegations WHERE delegate_id = ? AND cancelled_at IS NULL AND to_day >= ? ORDER BY from_day', [$u['id'], today()]));
  $out = ['mine' => $mine, 'to_me' => $toMe];
  if (in_array($u['role'], ['hr', 'ceo', 'admin'], true)) $out['all'] = array_map('delegationRow', all('SELECT * FROM delegations ORDER BY id DESC LIMIT 100'));
  return $out;
}
function a_delegationSave(): array {
  $u = requireUser();
  $from = str('from_day', 10); $to = str('to_day', 10);
  foreach ([$from, $to] as $d) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || !strtotime($d)) fail('bad_date');
  if ($to < $from) fail('bad_range');
  if ($to < today()) fail('too_old');
  if (daysBetween($from, $to) > 92) fail('max_days:93');
  $del = one("SELECT * FROM employees WHERE id = ? AND status != 'left'", [(int) arg('delegate_id')]); if (!$del) fail('bad_delegate');
  if ((int) $del['id'] === (int) $u['id']) fail('bad_delegate');
  $covers = delegationCovers($u, $del);
  if (!$covers) fail(in_array($u['role'], ROLE_STEPS_LOCKED, true) ? 'delegate_role' : 'nothing_to_delegate');
  if (val('SELECT COUNT(*) FROM delegations WHERE employee_id = ? AND cancelled_at IS NULL AND from_day <= ? AND to_day >= ?', [$u['id'], $to, $from])) fail('delegation_overlap');
  $id = insert('delegations', ['employee_id' => $u['id'], 'delegate_id' => $del['id'], 'from_day' => $from, 'to_day' => $to, 'note' => str('note', 300), 'created_at' => now(), 'created_by' => $u['id']]);
  audit('delegation_created', $u['code'] . '>' . $del['code'], ['from' => $from, 'to' => $to, 'covers' => $covers]);
  notify((int) $del['id'], tx(nameEn($u) . ' asked you to approve for them from ' . $from . ' to ' . $to, nameAr($u) . ' سابك تعتمد الطلبات بداله من ' . $from . ' لحد ' . $to),
    tx('Thank you for covering. You will never see your own requests there.', 'شكرا إنك شايل معاه. طلباتك انت عمرها ما هتظهر لك هناك'), '#/approvals');
  return ['delegation' => delegationRow(one('SELECT * FROM delegations WHERE id = ?', [$id]))];
}
function a_delegationCancel(): array {
  $u = requireUser();
  $d = one('SELECT * FROM delegations WHERE id = ?', [(int) arg('id')]); if (!$d) fail('not_found', 404);
  need((int) $d['employee_id'] === (int) $u['id'] || in_array($u['role'], ['hr', 'ceo'], true));
  if ($d['cancelled_at']) fail('wrong_status', 409);
  update('delegations', (int) $d['id'], ['cancelled_at' => now(), 'cancelled_by' => $u['id']]);
  audit('delegation_cancelled', '#' . $d['id']);
  $of = one('SELECT name, name_ar FROM employees WHERE id = ?', [$d['employee_id']]);
  notify((int) $d['delegate_id'], tx('A delegation to approve was cancelled', 'اتلغى التفويض بالموافقة'), tx('You no longer approve on behalf of ' . nameEn($of) . '.', 'مبقتش تعتمد بالنيابة عن ' . nameAr($of) . '.'), '#/approvals');
  return [];
}
