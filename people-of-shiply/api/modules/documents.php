<?php
// Generated documents: draft -> issued (numbered, locked) -> waiting for signed copy -> uploaded -> verified (active), or rejected.
declare(strict_types=1);

function docUploadDir(): string { $d = POS_ROOT . '/data/uploads/docs/' . date('Y-m'); if (!is_dir($d)) mkdir($d, 0770, true); return $d; }

function a_templates(): array {
  $u = requireUser(); need(can($u, 'docs.issue'));
  return ['templates' => all('SELECT * FROM doc_templates ORDER BY id')];
}
/** Saved through the template editor: cleaned of anything that can run code, versioned and audited (hrplus.php). */
function a_templateSave(): array { return templateEditorSave(); }

function money($n): string { return number_format((float) $n, 0, '.', ','); }
function docVars(array $e, array $extra = []): array {
  $c = setting('company');
  $dept = $e['department_id'] ? one('SELECT * FROM departments WHERE id = ?', [$e['department_id']]) : null;
  $mgr = $e['manager_id'] ? one('SELECT name, name_ar, title FROM employees WHERE id = ?', [$e['manager_id']]) : null;
  $v = [
    'company_name' => $c['name'] ?? 'Shiply', 'company_name_ar' => $c['name_ar'] ?? 'شيبلي', 'company_legal' => $c['legal_name'] ?? '', 'company_legal_ar' => $c['legal_name_ar'] ?? '',
    'company_city_ar' => $c['city_ar'] ?? '', 'company_address_ar' => $c['address_ar'] ?? '', 'commercial_register' => $c['commercial_register'] ?? '',
    'today' => today(), 'name' => $e['name'], 'name_ar' => $e['name_ar'] ?: $e['name'], 'code' => $e['code'], 'national_id' => $e['national_id'] ?? '',
    'address' => $e['address'] ?? '', 'title' => $e['title'] ?? '', 'department' => $dept['name'] ?? '', 'department_ar' => $dept['name_ar'] ?? ($dept['name'] ?? ''),
    'manager_name_ar' => $mgr ? ($mgr['name_ar'] ?: $mgr['name']) : '', 'hire_date' => $e['hire_date'] ?? '', 'probation_months' => (string) ($e['probation_months'] ?? 3),
    'probation_end' => $e['probation_end'] ?? '', 'shift_start' => $e['shift_start'] ?? '', 'shift_end' => $e['shift_end'] ?? '',
    'basic' => money((float) ($e['basic'] ?? 0)), 'allowances' => money((float) ($e['allowances'] ?? 0)), 'total' => money((float) ($e['basic'] ?? 0) + (float) ($e['allowances'] ?? 0)),
    'insured_wage' => money((float) ($e['insured_wage'] ?? 0)), 'contract_end' => $e['contract_end'] ?? '', 'contract_type_ar' => ['full_time' => 'دوام كامل', 'part_time' => 'دوام جزئي', 'temporary' => 'مؤقت'][$e['contract_type'] ?? 'full_time'] ?? '',
  ];
  foreach ($extra as $k => $x) if (is_scalar($x)) $v[$k] = (string) $x;
  return $v;
}
function renderTemplate(string $body, array $vars): string {
  return preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', function ($m) use ($vars) {
    $x = $vars[$m[1]] ?? '';
    return $x === '' ? '<span class="blank">............................</span>' : htmlspecialchars($x, ENT_QUOTES, 'UTF-8');
  }, $body);
}
function nextDocNumber(string $prefix): string {
  $y = date('Y');
  $n = (int) val('SELECT COUNT(*) FROM documents WHERE number LIKE ?', ["$prefix-$y-%"]) + 1;
  do { $num = sprintf('%s-%s-%03d', $prefix, $y, $n++); } while (val('SELECT COUNT(*) FROM documents WHERE number = ?', [$num]));
  return $num;
}

/** Issue a document for an employee from a template. Returns the new document id. */
/** Documents keep one stored title; on the way out each row with a template key gets the template's name in the reader's language. */
function docTitlesInLang(array $o, int $depth = 0): array {
  static $map = null;
  if ($depth > 6) return $o;
  if ($map === null) { $map = ['offer_letter' => ['title' => 'Offer letter, accepted online', 'title_ar' => 'خطاب العرض، اتوافق عليه أونلاين']]; try { foreach (all('SELECT tkey, title, title_ar FROM doc_templates') as $t) $map[$t['tkey']] = $t; } catch (Throwable $e) { } }
  if (!$map) return $o;
  if (isset($o['tkey'], $o['title']) && is_string($o['tkey']) && isset($map[$o['tkey']]) && !isset($o['body_en'])) {
    $t = $map[$o['tkey']]; $o['title'] = readerLang() === 'ar' ? ($t['title_ar'] ?: $t['title']) : ($t['title'] ?: $t['title_ar']);
  }
  foreach ($o as $k => $v) if (is_array($v)) $o[$k] = docTitlesInLang($v, $depth + 1);
  return $o;
}
function issueDocument(string $tkey, int $empId, array $extra = [], ?int $requestId = null, ?int $issuer = null, ?string $reuseNumber = null, int $revision = 1): int {
  $t = one('SELECT * FROM doc_templates WHERE tkey = ? AND active = 1', [$tkey]); if (!$t) fail('template_not_found', 404);
  $e = employeeRow($empId);
  $number = $reuseNumber ?: nextDocNumber($t['prefix'] ?: 'DOC');
  // a final settlement states what is still owed on advances: it is deducted in full from the last pay
  if ($tkey === 'final_settlement' && function_exists('advanceRemaining')) $extra['advance_remaining'] = (string) advanceRemaining($empId);
  $vars = docVars($e, $extra + ['number' => $number . ($revision > 1 ? ' / R' . $revision : '')]);
  $needsSign = trim((string) $t['signers']) !== '';
  $id = insert('documents', ['number' => $number, 'revision' => $revision, 'tkey' => $tkey, 'title' => $t['title_ar'] ?: $t['title'], 'employee_id' => $empId,
    'request_id' => $requestId, 'body' => advanceNote($tkey, renderTemplate((string) $t['body'], $vars) . (trim((string) ($t['body_en'] ?? '')) !== '' ? '<hr class="lang-split"><div dir="ltr" lang="en">' . renderTemplate((string) $t['body_en'], $vars) . '</div>' : ''), $extra), 'status' => $needsSign ? 'waiting' : 'verified', 'issued_by' => $issuer ?? ($_SESSION['uid'] ?? null),
    'issued_at' => now(), 'meta' => json_encode($extra, JSON_UNESCAPED_UNICODE)] + ($needsSign ? [] : ['verified_at' => now()]));
  audit('document_issued', $number, ['employee' => $e['code'], 'template' => $tkey]);
  notify($empId, tx(($needsSign ? 'A document is waiting for your signature: ' : 'A new document for you: ') . ($t['title'] ?: $t['title_ar']), ($needsSign ? 'مستند في انتظار توقيعك: ' : 'مستند جديد: ') . ($t['title_ar'] ?: $t['title'])), $number, '#/documents/' . $id, $needsSign ? 'sign' : '');
  return $id;
}

function advanceNote(string $tkey, string $body, array $extra): string {
  if ($tkey !== 'final_settlement' || (float) ($extra['advance_remaining'] ?? 0) <= 0) return $body;
  $p = '<p>وأقر بأن باقي السلفة المستحق على وقدره ' . number_format((float) $extra['advance_remaining'], 2) . ' جنيه قد تم خصمه بالكامل من آخر مرتب ومن هذه المخالصة.</p>';
  return str_contains($body, '<div class="sigs">') ? preg_replace('/<div class="sigs">/', $p . '<div class="sigs">', $body, 1) : $body . $p;
}

function a_docIssue(): array {
  $u = requireUser(); need(can($u, 'docs.issue'));
  if ((int) arg('employee_id') === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403); // HR does not issue documents to themselves
  $extra = (array) arg('vars', []);
  $id = issueDocument(str('tkey', 60), (int) arg('employee_id'), array_map(fn($x) => mb_substr((string) $x, 0, 300), $extra));
  return ['id' => $id];
}

function canSeeDoc(array $u, array $d): bool {
  if ($d['employee_id'] == $u['id'] || can($u, 'docs.verify') || can($u, 'docs.issue') || $d['issued_by'] == $u['id']) return true;
  $e = one('SELECT * FROM employees WHERE id = ?', [$d['employee_id']]);
  return $e && canSeeEmployee($u, $e) && $u['id'] != $e['id'];
}

function a_documents(): array {
  $u = requireUser();
  $status = str('status', 20);
  $where = []; $p = [];
  if (!(can($u, 'docs.verify') || can($u, 'docs.issue'))) { $where[] = 'd.employee_id = ?'; $p[] = $u['id']; }
  if ($status) { $where[] = 'd.status = ?'; $p[] = $status; }
  $sql = 'SELECT d.id, d.number, d.revision, d.tkey, d.title, d.status, d.issued_at, d.uploaded_at, d.verified_at, d.reject_reason, d.employee_id, e.code, e.name, e.name_ar
    FROM documents d LEFT JOIN employees e ON e.id = d.employee_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY d.id DESC LIMIT 300';
  $counts = [];
  foreach (all('SELECT status, COUNT(*) n FROM documents' . (can($u, 'docs.verify') || can($u, 'docs.issue') ? '' : ' WHERE employee_id = ' . (int) $u['id']) . ' GROUP BY status') as $r) $counts[$r['status']] = (int) $r['n'];
  return ['documents' => all($sql, $p), 'counts' => $counts];
}

function docRow(int $id): array { $d = one('SELECT * FROM documents WHERE id = ?', [$id]); if (!$d) fail('not_found', 404); return $d; }

function a_document(): array {
  $u = requireUser();
  $d = docRow((int) arg('id')); need(canSeeDoc($u, $d));
  $e = one('SELECT id, code, name, name_ar FROM employees WHERE id = ?', [$d['employee_id']]);
  $names = fn($id) => $id ? val('SELECT ' . nmSql('') . ' FROM employees WHERE id = ?', [$id]) : null;
  $d['issued_by_name'] = $names($d['issued_by']); $d['uploaded_by_name'] = $names($d['uploaded_by']); $d['verified_by_name'] = $names($d['verified_by']);
  $d['has_file'] = !empty($d['signed_file']); unset($d['signed_file']);
  $d['history'] = all('SELECT id, number, revision, status, issued_at FROM documents WHERE number = ? AND id != ? ORDER BY revision', [$d['number'], $d['id']]);
  $d['can_upload'] = in_array($d['status'], ['waiting', 'rejected'], true) && (can($u, 'docs.verify') || can($u, 'docs.issue') || $d['issued_by'] == $u['id']);
  $d['can_verify'] = $d['status'] === 'uploaded' && can($u, 'docs.verify');
  return ['document' => $d, 'employee' => $e];
}

function a_docUpload(): array {
  $u = requireUser();
  $d = docRow((int) arg('id')); need(canSeeDoc($u, $d));
  need(in_array($d['status'], ['waiting', 'rejected'], true), 'wrong_status', 409);
  need(can($u, 'docs.verify') || can($u, 'docs.issue') || $d['issued_by'] == $u['id']);
  $f = $_FILES['file'] ?? null;
  if (!$f || $f['error'] !== UPLOAD_ERR_OK) fail('no_file');
  if ($f['size'] > 10 * 1024 * 1024) fail('file_too_big');
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
  if (!$ext) fail('bad_file_type');
  $name = docUploadDir() . '/' . preg_replace('/[^A-Za-z0-9-]/', '', $d['number']) . '-r' . $d['revision'] . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
  if (!move_uploaded_file($f['tmp_name'], $name)) { if (!rename($f['tmp_name'], $name)) fail('save_failed', 500); }
  update('documents', (int) $d['id'], ['signed_file' => substr($name, strlen(POS_ROOT) + 1), 'signed_mime' => $mime, 'uploaded_by' => $u['id'], 'uploaded_at' => now(), 'status' => 'uploaded', 'reject_reason' => null]);
  audit('signed_copy_uploaded', $d['number']);
  foreach (all("SELECT id FROM employees WHERE role IN ('hr','ceo') AND status != 'left' AND id != ?", [$u['id']]) as $r) notify((int) $r['id'], tx('A signed copy to check', 'نسخة موقعة محتاجة مراجعة'), $d['number'] . ' · ' . $d['title'], '#/documents/' . $d['id']);
  return [];
}

function a_docFile(): void {
  $u = requireUser();
  $d = docRow((int) ($_GET['id'] ?? 0)); need(canSeeDoc($u, $d));
  if (!$d['signed_file']) fail('no_file', 404);
  $path = realpath(POS_ROOT . '/' . $d['signed_file']);
  if (!$path || !str_starts_with($path, realpath(POS_ROOT . '/data/uploads'))) fail('not_found', 404);
  audit('signed_copy_viewed', $d['number']);
  header('Content-Type: ' . $d['signed_mime']);
  header('Content-Disposition: inline; filename="' . $d['number'] . '-signed.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
  header('Content-Length: ' . filesize($path));
  readfile($path);
}

function a_docVerify(): array {
  $u = requireUser(); need(can($u, 'docs.verify'));
  $d = docRow((int) arg('id'));
  need($d['status'] === 'uploaded', 'wrong_status', 409);
  // four eyes: nobody approves their own paper, and pay or exit changes need the CEO
  if ((int) $d['employee_id'] === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403);
  // four eyes: whoever issued or uploaded the paper is not the one who approves it (the CEO excepted)
  if (((int) ($d['issued_by'] ?? 0) === (int) $u['id'] || (int) ($d['uploaded_by'] ?? 0) === (int) $u['id']) && $u['role'] !== 'ceo') fail('not_self', 403);
  if (in_array($d['tkey'], ['contract_change', 'final_settlement'], true) && $u['role'] !== 'ceo') fail('ceo_only', 403);
  update('documents', (int) $d['id'], ['status' => 'verified', 'verified_by' => $u['id'], 'verified_at' => now()]);
  audit('document_verified', $d['number']);
  applyDocumentEffects($d);
  notify((int) $d['employee_id'], tx('Your signed document is approved', 'تم اعتماد المستند الموقع'), $d['number'] . ' · ' . $d['title'], '#/documents/' . $d['id']);
  return [];
}

/** What a verified signed document unlocks. */
function applyDocumentEffects(array $d): void {
  $meta = json_decode((string) $d['meta'], true) ?: [];
  $empId = (int) $d['employee_id'];
  switch ($d['tkey']) {
    case 'employee_contract':
      update('employees', $empId, ['contract_signed' => 1]);
      q("UPDATE checklists SET done_at = ?, done_by = ? WHERE employee_id = ? AND kind = 'onboarding' AND item LIKE 'Generate the employment contract%' AND done_at IS NULL", [now(), $_SESSION['uid'] ?? null, $empId]);
      break;
    case 'probation_confirmation':
      // the approval chain already confirmed the person; the signed letter is paperwork and never brings a leaver back
      if (val('SELECT status FROM employees WHERE id = ?', [$empId]) === 'probation') {
        update('employees', $empId, ['status' => 'active']);
        audit('probation_confirmed', (string) val('SELECT code FROM employees WHERE id = ?', [$empId]));
      }
      break;
    case 'contract_change':
      $ch = array_intersect_key($meta, array_flip(['new_title', 'new_basic', 'new_allowances']));
      $row = [];
      if (!empty($ch['new_title'])) $row['title'] = $ch['new_title'];
      if (isset($ch['new_basic']) && $ch['new_basic'] !== '') $row['basic'] = (float) str_replace(',', '', (string) $ch['new_basic']);
      if (isset($ch['new_allowances']) && $ch['new_allowances'] !== '') $row['allowances'] = (float) str_replace(',', '', (string) $ch['new_allowances']);
      if ($row) { update('employees', $empId, $row); audit('contract_change_applied', (string) val('SELECT code FROM employees WHERE id = ?', [$empId]), array_keys($row)); }
      break;
    case 'final_settlement':
      // an empty last day must never leave a leaver on the payroll: fall back to today
      $ld = (string) ($meta['last_day'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ld)) $ld = today();
      update('employees', $empId, ['status' => 'left', 'left_at' => $ld]);
      break;
  }
}

function a_docReject(): array {
  $u = requireUser(); need(can($u, 'docs.verify'));
  $d = docRow((int) arg('id'));
  need($d['status'] === 'uploaded', 'wrong_status', 409);
  $reason = str('reason', 500); if (!$reason) fail('missing_reason');
  update('documents', (int) $d['id'], ['status' => 'rejected', 'reject_reason' => $reason, 'verified_by' => $u['id'], 'verified_at' => now()]);
  audit('document_rejected', $d['number'], $reason);
  // A corrected revision is issued under the same number when the template still exists
  $newId = null;
  if (arg('reissue', true) && !empty($d['template_version_id']) && function_exists('libraryReissue')) { // made from the contract template library: same text and terms again
    update('documents', (int) $d['id'], ['status' => 'voided']);
    $newId = libraryReissue($d, (int) $u['id']);
  } elseif (arg('reissue', true) && $d['tkey'] && val('SELECT COUNT(*) FROM doc_templates WHERE tkey = ? AND active = 1', [$d['tkey']])) {
    update('documents', (int) $d['id'], ['status' => 'voided']);
    $newId = issueDocument($d['tkey'], (int) $d['employee_id'], json_decode((string) $d['meta'], true) ?: [], $d['request_id'] ? (int) $d['request_id'] : null, (int) $u['id'], $d['number'], (int) $d['revision'] + 1);
  }
  if ($d['issued_by'] && $d['issued_by'] != $u['id']) notify((int) $d['issued_by'], tx('The signed copy was sent back: ' . $d['number'], 'النسخة الموقعة اترفضت: ' . $d['number']), $reason, '#/documents/' . ($newId ?: $d['id']));
  return ['new_id' => $newId];
}

function a_docVoid(): array {
  $u = requireUser(); need(can($u, 'docs.issue'));
  $d = docRow((int) arg('id'));
  need($d['status'] !== 'verified', 'wrong_status', 409);
  update('documents', (int) $d['id'], ['status' => 'voided']);
  audit('document_voided', $d['number'], str('reason', 300));
  return [];
}

function docReminders(): void {
  $cfg = setting('documents');
  $ownerCut = date('Y-m-d H:i:s', strtotime('-' . (int) $cfg['remind_owner_days'] . ' days'));
  $mgrCut = date('Y-m-d H:i:s', strtotime('-' . (int) $cfg['remind_manager_days'] . ' days'));
  foreach (all("SELECT d.*, e.manager_id FROM documents d JOIN employees e ON e.id = d.employee_id WHERE d.status = 'waiting' AND d.issued_at < ?", [$ownerCut]) as $d) {
    $step = $d['issued_at'] < $mgrCut ? 2 : 1;
    $done = (int) (json_decode((string) $d['reminded_at'], true) ?? 0);
    if ($done >= $step) continue;
    notify((int) $d['employee_id'], tx('A gentle reminder: a document is still waiting for your signed copy', 'تذكير: مستند لسه مستني النسخة الموقعة'), $d['number'] . ' · ' . $d['title'], '#/documents/' . $d['id'], 'sign');
    if ($d['issued_by']) notify((int) $d['issued_by'], tx('Reminder: please upload the signed copy', 'تذكير: ارفع النسخة الموقعة'), $d['number'] . ' · ' . $d['title'], '#/documents/' . $d['id']);
    if ($step === 2 && $d['manager_id']) notify((int) $d['manager_id'], tx('A document from your team is still not signed', 'مستند متأخر من فريقك من غير توقيع'), $d['number'] . ' · ' . $d['title'], '#/documents/' . $d['id']);
    update('documents', (int) $d['id'], ['reminded_at' => (string) $step]);
  }
}
