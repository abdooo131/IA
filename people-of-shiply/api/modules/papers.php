<?php
// People of Shiply: the employee's personal papers file.
// Each person uploads a scan of every paper and types its key details by hand (no OCR).
// They also hand in the hard copy at the office; HR (today the CEO) confirms each one, gives it a number,
// and prints a cover sheet with the company seal and the checklist for the paper file.

/** The papers every employee hands in, as built in. The CEO and HR change the list on the Required papers screen (a_paperTypesSave).
    fields: number, issue_date, expiry_date. who: everyone, men, women, field; depts and roles narrow it further. active: still required. */
function paperTypesDefault(): array {
  return [
    ['key' => 'national_id', 'label' => 'National ID card (both sides)', 'label_ar' => 'البطاقة الشخصية (الوشين)', 'fields' => ['number', 'expiry_date'], 'who' => 'everyone'],
    ['key' => 'birth_certificate', 'label' => 'Birth certificate', 'label_ar' => 'شهادة الميلاد', 'fields' => [], 'who' => 'everyone'],
    ['key' => 'education', 'label' => 'Graduation certificate', 'label_ar' => 'شهادة المؤهل الدراسي', 'fields' => ['issue_date'], 'who' => 'everyone'],
    ['key' => 'military', 'label' => 'Military status certificate', 'label_ar' => 'شهادة الموقف من التجنيد', 'fields' => ['number'], 'who' => 'men'],
    ['key' => 'criminal_record', 'label' => 'Criminal record certificate (fish wa tashbih)', 'label_ar' => 'الفيش والتشبيه', 'fields' => ['issue_date'], 'who' => 'everyone'],
    ['key' => 'medical', 'label' => 'Medical fitness certificate', 'label_ar' => 'شهادة اللياقة الطبية (الكشف الطبي)', 'fields' => ['issue_date'], 'who' => 'everyone'],
    ['key' => 'photos', 'label' => 'Personal photos (4)', 'label_ar' => 'صور شخصية (4)', 'fields' => [], 'who' => 'everyone'],
    ['key' => 'insurance_print', 'label' => 'Social insurance print', 'label_ar' => 'برنت التأمينات', 'fields' => ['number'], 'who' => 'everyone'],
    ['key' => 'driving_license', 'label' => 'Driving licence', 'label_ar' => 'رخصة القيادة', 'fields' => ['number', 'expiry_date'], 'who' => 'field'],
  ];
}
const PAPER_FIELDS = ['number', 'issue_date', 'expiry_date'];
const PAPER_WHO = ['everyone', 'men', 'women', 'field'];
/** Every paper type ever listed (turned off ones too), each with the same shape. */
function paperTypesAll(): array {
  $s = setting('papers', null);
  $list = is_array($s) && array_is_list($s) ? $s : paperTypesDefault(); // an empty saved list means nothing is required
  return array_map(fn($t) => ['key' => (string) $t['key'], 'label' => (string) ($t['label'] ?? $t['key']), 'label_ar' => (string) (($t['label_ar'] ?? '') ?: ($t['label'] ?? $t['key'])),
    'fields' => array_values(array_intersect(PAPER_FIELDS, (array) ($t['fields'] ?? []))), 'who' => in_array($t['who'] ?? 'everyone', PAPER_WHO, true) ? $t['who'] : 'everyone',
    'depts' => array_values(array_map('intval', (array) ($t['depts'] ?? []))), 'roles' => array_values(array_map('strval', (array) ($t['roles'] ?? []))),
    'active' => !array_key_exists('active', $t) || (bool) $t['active']], $list);
}
/** The papers still required, in the order HR set. */
function paperTypes(): array { return array_values(array_filter(paperTypesAll(), fn($t) => $t['active'])); }
function paperAppliesTo(array $t, array $e): bool {
  $ok = match ($t['who']) { 'men' => ($e['gender'] ?? '') !== 'female', 'women' => ($e['gender'] ?? '') === 'female', 'field' => (int) ($e['field_work'] ?? 0) === 1, default => true };
  if ($ok && $t['depts']) $ok = in_array((int) ($e['department_id'] ?? 0), $t['depts'], true);
  if ($ok && $t['roles']) $ok = in_array((string) ($e['role'] ?? ''), $t['roles'], true);
  return $ok;
}
function papersFor(array $e): array { return array_values(array_filter(paperTypes(), fn($t) => paperAppliesTo($t, $e))); }
function paperLabels(string $key): array { foreach (paperTypesAll() as $t) if ($t['key'] === $key) return [$t['label'], $t['label_ar']]; return [$key, $key]; }

/** The Required papers screen: the whole list (turned off ones too) with how many uploads each has. The CEO and HR. */
function canEditPaperTypes(array $u): bool { return $u['role'] === 'ceo' || canHandlePapers($u); }
function a_paperTypes(): array {
  $u = requireUser(); need(canEditPaperTypes($u));
  $used = []; foreach (all('SELECT pkey, COUNT(*) AS n FROM employee_papers GROUP BY pkey') as $r) $used[$r['pkey']] = (int) $r['n'];
  return ['types' => array_map(fn($t) => $t + ['uploads' => $used[$t['key']] ?? 0], paperTypesAll()),
    'departments' => all('SELECT id, name, name_ar FROM departments ORDER BY name'), 'roles' => array_values(array_diff(allRoles(), ['legal'])),
    'custom' => is_array(setting('papers', null))];
}
/** Save the list. Known keys keep their key; a new paper gets a fresh key (p1, p2 and so on) that is never handed out again.
    A paper with uploads cannot be removed, only turned off, so its old uploads stay as history. */
function a_paperTypesSave(): array {
  $u = requireUser(); need(canEditPaperTypes($u));
  $in = arg('types'); if (!is_array($in) || !array_is_list($in)) fail('bad_value');
  if (count($in) > 60) fail('too_many');
  $before = paperTypesAll(); $known = array_column($before, null, 'key');
  $used = array_map('strval', array_column(all('SELECT DISTINCT pkey FROM employee_papers'), 'pkey'));
  $depts = array_map('intval', array_column(all('SELECT id FROM departments'), 'id'));
  $roles = array_values(array_diff(allRoles(), ['legal']));
  $next = max((int) setting('papers_next_key', 1), 1);
  $out = []; $seen = [];
  foreach ($in as $t) {
    if (!is_array($t)) fail('bad_value');
    $key = trim((string) ($t['key'] ?? ''));
    if ($key === '') { // a new paper: a key nobody had before
      do { $key = 'p' . $next++; } while (isset($known[$key]) || in_array($key, $used, true));
    } elseif (!isset($known[$key])) fail('bad_key');
    if (isset($seen[$key])) fail('duplicate_key');
    $seen[$key] = true;
    $label = trim(mb_substr((string) ($t['label'] ?? ''), 0, 150)); $labelAr = trim(mb_substr((string) ($t['label_ar'] ?? ''), 0, 150));
    if ($label === '' || $labelAr === '') fail('missing_label');
    $fields = (array) ($t['fields'] ?? []);
    foreach ($fields as $f) if (!in_array($f, PAPER_FIELDS, true)) fail('bad_field');
    $who = (string) ($t['who'] ?? 'everyone'); if (!in_array($who, PAPER_WHO, true)) fail('bad_who');
    $tD = array_values(array_unique(array_map('intval', (array) ($t['depts'] ?? []))));
    foreach ($tD as $d) if (!in_array($d, $depts, true)) fail('bad_department');
    $tR = array_values(array_unique(array_map('strval', (array) ($t['roles'] ?? []))));
    foreach ($tR as $r) if (!in_array($r, $roles, true)) fail('bad_role');
    $out[] = ['key' => $key, 'label' => $label, 'label_ar' => $labelAr, 'fields' => array_values(array_intersect(PAPER_FIELDS, $fields)), 'who' => $who,
      'depts' => $tD, 'roles' => $tR, 'active' => !array_key_exists('active', $t) || (bool) $t['active']];
  }
  // a paper left out of the list: removed when nobody uploaded it, kept as turned off when someone did
  foreach ($before as $t) if (!isset($seen[$t['key']]) && in_array($t['key'], $used, true)) $out[] = ['active' => false] + $t;
  setSetting('papers', $out);
  setSetting('papers_next_key', $next);
  $was = array_column($before, 'key');
  audit('paper_types_saved', 'papers', ['added' => array_values(array_diff(array_column($out, 'key'), $was)), 'removed' => array_values(array_diff($was, array_column($out, 'key'))),
    'off' => array_values(array_column(array_filter($out, fn($t) => !$t['active']), 'key')), 'order' => array_column($out, 'key')]);
  return a_paperTypes();
}
function canHandlePapers(array $u): bool { return can($u, 'docs.verify'); }
function paperRow(int $id): array { $p = one('SELECT * FROM employee_papers WHERE id = ?', [$id]); if (!$p) fail('not_found', 404); return $p; }

/** Everything about one person's papers, in the order of the list. With $history, papers no longer required of them
    (turned off, or no longer for them) that they did upload or hand in come after, marked history; they never count as missing. */
function papersOf(array $e, bool $history = false): array {
  $have = []; foreach (all('SELECT * FROM employee_papers WHERE employee_id = ?', [$e['id']]) as $r) $have[$r['pkey']] = $r;
  $list = papersFor($e);
  if ($history) {
    $req = array_column($list, 'key');
    foreach (paperTypesAll() as $t) if (!in_array($t['key'], $req, true) && isset($have[$t['key']])) { $list[] = $t + ['history' => true]; }
    $all = array_column(paperTypesAll(), 'key');
    foreach ($have as $k => $r) if (!in_array((string) $k, $all, true)) $list[] = ['key' => (string) $k, 'label' => (string) $k, 'label_ar' => (string) $k, 'fields' => [], 'history' => true];
  }
  $out = [];
  foreach ($list as $t) {
    $r = $have[$t['key']] ?? null;
    $f = $r ? (json_decode((string) $r['fields'], true) ?: []) : [];
    $exp = $f['expiry_date'] ?? null;
    $out[] = ['key' => $t['key'], 'label' => $t['label'], 'label_ar' => $t['label_ar'], 'needs' => $t['fields'], 'history' => !empty($t['history']), 'id' => $r ? (int) $r['id'] : null,
      'scan' => $r['scan_status'] ?? 'missing', 'has_file' => (bool) ($r['file'] ?? null), 'fields' => $f, 'reject_reason' => $r['reject_reason'] ?? null,
      'uploaded_at' => $r['uploaded_at'] ?? null, 'checked_at' => $r['checked_at'] ?? null,
      'received_at' => $r['received_at'] ?? null, 'paper_no' => $r['paper_no'] ?? null,
      'received_by' => !empty($r['received_by']) ? val('SELECT name FROM employees WHERE id = ?', [$r['received_by']]) : null,
      'expired' => $exp && $exp < today(), 'expires_soon' => $exp && $exp >= today() && $exp <= date('Y-m-d', strtotime('+30 days'))];
  }
  return $out;
}
function papersSummary(array $list): array {
  $list = array_values(array_filter($list, fn($p) => empty($p['history']))); // history papers are not required any more
  $n = count($list);
  return ['total' => $n, 'scanned' => count(array_filter($list, fn($p) => $p['scan'] === 'accepted')), 'waiting' => count(array_filter($list, fn($p) => $p['scan'] === 'uploaded')),
    'received' => count(array_filter($list, fn($p) => $p['received_at'])), 'expired' => count(array_filter($list, fn($p) => $p['expired'])),
    'to_upload' => count(array_filter($list, fn($p) => in_array($p['scan'], ['missing', 'rejected'], true)))];
}

/** One person's papers: their own, or anyone's for HR. */
function a_papers(): array {
  $u = requireUser();
  $id = (int) arg('employee_id', $u['id']);
  if ($id !== (int) $u['id']) need(canHandlePapers($u));
  $e = employeeRow($id);
  $list = papersOf($e, true);
  return ['employee' => ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title'], 'hire_date' => $e['hire_date'],
    'file_no' => 'F-' . $e['code'], 'national_id' => canHandlePapers($u) || $id === (int) $u['id'] ? $e['national_id'] : null,
    'dept' => val('SELECT name FROM departments WHERE id = ?', [$e['department_id']]), 'dept_ar' => val('SELECT name_ar FROM departments WHERE id = ?', [$e['department_id']])],
    'papers' => $list, 'summary' => papersSummary($list), 'can_handle' => canHandlePapers($u) && ($id !== (int) $u['id'] || $u['role'] === 'ceo'), 'can_edit_types' => canEditPaperTypes($u)];
}

/** HR board: everyone with what is missing, waiting to be checked or not yet handed in. */
function a_papersBoard(): array {
  $u = requireUser(); need(canHandlePapers($u));
  $rows = [];
  foreach (all("SELECT * FROM employees WHERE status != 'left' AND role != 'legal' ORDER BY code") as $e) {
    $s = papersSummary(papersOf($e));
    $rows[] = ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title'], 'hire_date' => $e['hire_date']] + $s;
  }
  return ['people' => $rows];
}

function paperUploadDir(): string { $d = POS_ROOT . '/data/uploads/papers/' . date('Y-m'); if (!is_dir($d)) mkdir($d, 0770, true); return $d; }

/** Clean the hand typed details: a national ID is 14 digits, dates are real dates. */
function paperFields(array $type, array $in): array {
  $out = [];
  foreach ($type['fields'] as $k) {
    $v = trim((string) ($in[$k] ?? ''));
    $v = strtr($v, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    if ($v === '') fail('missing_' . $k);
    if ($k === 'number') {
      $v = mb_substr($v, 0, 40);
      if ($type['key'] === 'national_id') { $v = preg_replace('/\D/', '', $v); if (!preg_match('/^[23]\d{13}$/', $v)) fail('bad_national_id'); }
    } else {
      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) || !strtotime($v)) fail('bad_date');
      if ($k === 'issue_date' && $v > today()) fail('future_day');
    }
    $out[$k] = $v;
  }
  return $out;
}

/** The employee (or HR for them) uploads a scan and types the details. A new upload replaces the old scan and waits for a check again. */
function a_paperUpload(): array {
  $u = requireUser();
  $id = (int) arg('employee_id', $u['id']);
  if ($id !== (int) $u['id']) need(canHandlePapers($u));
  $e = employeeRow($id);
  $key = str('pkey', 40);
  $type = null; foreach (papersFor($e) as $t) if ($t['key'] === $key) $type = $t;
  if (!$type) fail('bad_paper');
  $raw = arg('fields'); if (is_string($raw)) $raw = json_decode($raw, true);
  $fields = paperFields($type, is_array($raw) ? $raw : []);
  $f = $_FILES['file'] ?? null;
  if (!$f || $f['error'] !== UPLOAD_ERR_OK) fail('no_file');
  if ($f['size'] > 10 * 1024 * 1024) fail('file_too_big');
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
  if (!$ext) fail('bad_file_type');
  $name = paperUploadDir() . '/' . preg_replace('/[^A-Za-z0-9-]/', '', $e['code']) . '-' . $key . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
  if (!move_uploaded_file($f['tmp_name'], $name)) { if (!rename($f['tmp_name'], $name)) fail('save_failed', 500); }
  $row = ['file' => substr($name, strlen(POS_ROOT) + 1), 'mime' => $mime, 'fields' => json_encode($fields, JSON_UNESCAPED_UNICODE), 'scan_status' => 'uploaded',
    'uploaded_at' => now(), 'uploaded_by' => $u['id'], 'reject_reason' => null, 'checked_at' => null, 'checked_by' => null, 'reminded_on' => null];
  $old = one('SELECT id FROM employee_papers WHERE employee_id = ? AND pkey = ?', [$e['id'], $key]);
  if ($old) update('employee_papers', (int) $old['id'], $row); else insert('employee_papers', $row + ['employee_id' => $e['id'], 'pkey' => $key]);
  audit('paper_uploaded', $e['code'], ['paper' => $key]);
  if ($id === (int) $u['id'])
    // HR checks papers; the CEO is asked only for HR's own papers, or when there is no HR (each upload is not CEO news)
    foreach (all("SELECT id FROM employees WHERE role = ? AND status != 'left' AND id != ?", [$u['role'] === 'hr' || !val("SELECT COUNT(*) FROM employees WHERE role = 'hr' AND status != 'left' AND id != ?", [$u['id']]) ? 'ceo' : 'hr', $u['id']]) as $r)
      notify((int) $r['id'], tx('Paper to check: ' . $type['label'], 'ورقة محتاجة مراجعة: ' . ($type['label_ar'] ?? $type['label'])), tx($e['code'] . ' · ' . nameEn($e), $e['code'] . ' · ' . nameAr($e)), '#/papers/emp/' . $e['id']);
  return ['papers' => papersOf($e, true)];
}

function a_paperFile(): void {
  $u = requireUser();
  $p = paperRow((int) ($_GET['id'] ?? 0));
  if ((int) $p['employee_id'] !== (int) $u['id']) need(canHandlePapers($u));
  if (!$p['file']) fail('no_file', 404);
  $path = realpath(POS_ROOT . '/' . $p['file']);
  if (!$path || !str_starts_with($path, realpath(POS_ROOT . '/data/uploads'))) fail('not_found', 404);
  if ((int) $p['employee_id'] !== (int) $u['id']) audit('paper_viewed', (string) val('SELECT code FROM employees WHERE id = ?', [$p['employee_id']]), ['paper' => $p['pkey']]);
  header('Content-Type: ' . $p['mime']);
  header('Content-Disposition: inline; filename="' . $p['pkey'] . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
  header('X-Content-Type-Options: nosniff');
  header('Content-Length: ' . filesize($path));
  readfile($path);
}

/** HR checks the scan against the typed details: accept, or send back with a reason. Never your own papers (the CEO excepted). */
function a_paperCheck(): array {
  $u = requireUser(); need(canHandlePapers($u));
  $p = paperRow((int) arg('id'));
  if ((int) $p['employee_id'] === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403);
  need($p['scan_status'] === 'uploaded' || $p['scan_status'] === 'accepted', 'wrong_status', 409);
  $e = employeeRow((int) $p['employee_id']);
  [$label, $labelAr] = paperLabels((string) $p['pkey']);
  if (arg('ok')) {
    update('employee_papers', (int) $p['id'], ['scan_status' => 'accepted', 'checked_at' => now(), 'checked_by' => $u['id'], 'reject_reason' => null]);
    // the national ID number typed by the employee and checked against the scan goes into their file
    $f = json_decode((string) $p['fields'], true) ?: [];
    if ($p['pkey'] === 'national_id' && !empty($f['number']) && $f['number'] !== (string) $e['national_id']) update('employees', (int) $e['id'], ['national_id' => $f['number']]);
    audit('paper_accepted', $e['code'], ['paper' => $p['pkey']]);
  } else {
    $why = str('reason', 300); if ($why === '') fail('missing_reason');
    update('employee_papers', (int) $p['id'], ['scan_status' => 'rejected', 'checked_at' => now(), 'checked_by' => $u['id'], 'reject_reason' => $why]);
    audit('paper_rejected', $e['code'], ['paper' => $p['pkey'], 'reason' => $why]);
    notify((int) $e['id'], tx('Please upload this paper again: ' . $label, 'من فضلك ارفع الورقة دي تاني: ' . $labelAr), $why, '#/papers');
  }
  papersAutoTick($e);
  return ['papers' => papersOf($e, true)];
}

/** HR confirms the hard copy is in the office and gives it its number: CODE/01, CODE/02 and so on, in the order received. */
function a_paperReceive(): array {
  $u = requireUser(); need(canHandlePapers($u));
  $e = employeeRow((int) arg('employee_id'));
  if ((int) $e['id'] === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403);
  $key = str('pkey', 40);
  $ok = false; foreach (papersFor($e) as $t) if ($t['key'] === $key) $ok = true;
  if (!$ok) fail('bad_paper');
  $p = one('SELECT * FROM employee_papers WHERE employee_id = ? AND pkey = ?', [$e['id'], $key]);
  if (arg('undo')) {
    need($p && $p['received_at'], 'wrong_status', 409);
    update('employee_papers', (int) $p['id'], ['received_at' => null, 'received_by' => null]); // the number stays with the paper, so numbers are never reused
    audit('paper_receipt_undone', $e['code'], ['paper' => $key, 'no' => $p['paper_no']]);
    return ['papers' => papersOf($e, true)];
  }
  if ($p && $p['received_at']) fail('already_received', 409);
  $no = $p['paper_no'] ?? null;
  if (!$no) {
    $n = (int) val('SELECT COUNT(*) FROM employee_papers WHERE employee_id = ? AND paper_no IS NOT NULL', [$e['id']]) + 1;
    $no = $e['code'] . '/' . str_pad((string) $n, 2, '0', STR_PAD_LEFT);
  }
  $row = ['received_at' => now(), 'received_by' => $u['id'], 'paper_no' => $no];
  if ($p) update('employee_papers', (int) $p['id'], $row); else insert('employee_papers', $row + ['employee_id' => $e['id'], 'pkey' => $key, 'scan_status' => 'missing']);
  audit('paper_received', $e['code'], ['paper' => $key, 'no' => $no]);
  papersAutoTick($e);
  return ['papers' => papersOf($e, true), 'paper_no' => $no];
}

/** When every hard copy is in and every scan is checked, the onboarding item for collecting papers ticks itself. */
function papersAutoTick(array $e): void {
  $s = papersSummary(papersOf($e));
  if ($s['total'] && $s['received'] === $s['total'] && $s['scanned'] === $s['total'])
    q("UPDATE checklists SET done_at = ?, done_by = NULL WHERE employee_id = ? AND kind = 'onboarding' AND done_at IS NULL AND item LIKE 'Collect national ID%'", [now(), $e['id']]);
}

/** Daily: papers expiring within 30 days, or already expired, remind the person and HR once a week. */
function paperReminders(): void {
  $soon = date('Y-m-d', strtotime('+30 days'));
  foreach (all("SELECT p.*, e.code, e.name, e.name_ar, e.gender, e.field_work, e.department_id, e.role FROM employee_papers p JOIN employees e ON e.id = p.employee_id WHERE e.status != 'left' AND p.fields IS NOT NULL") as $p) {
    if (!in_array($p['pkey'], array_column(papersFor($p), 'key'), true)) continue; // a paper no longer required is history: no renewal reminders
    $f = json_decode((string) $p['fields'], true) ?: []; $exp = $f['expiry_date'] ?? null;
    if (!$exp || $exp > $soon) continue;
    if ($p['reminded_on'] && $p['reminded_on'] > date('Y-m-d', strtotime('-7 days'))) continue;
    [$label, $labelAr] = paperLabels((string) $p['pkey']);
    $what = $exp < today() ? 'expired on ' . $exp : 'expires on ' . $exp; $whatAr = $exp < today() ? 'انتهت في ' . $exp : 'بتنتهي في ' . $exp;
    notify((int) $p['employee_id'], tx('Your ' . $label . ' ' . $what, $labelAr . ' بتاعتك ' . $whatAr), tx('Please renew it and upload the new one.', 'جددها وارفع الجديدة من فضلك'), '#/papers');
    foreach (['hr', 'ceo'] as $role) notifyRole($role, tx('Paper ' . ($exp < today() ? 'expired' : 'expiring') . ': ' . $p['name'], ($exp < today() ? 'ورقة انتهت: ' : 'ورقة قربت تنتهي: ') . nameAr($p)), tx($label . ' ' . $what, $labelAr . ' ' . $whatAr), '#/papers/emp/' . $p['employee_id']);
    update('employee_papers', (int) $p['id'], ['reminded_on' => today()]);
  }
}
