<?php
// People of Shiply: contracts and the lawyer.
// 1. The contracts register: one list of every company contract (employee contracts from HR, client contracts from deals, read only here,
//    and outside contracts made elsewhere: supplier, lease, partner, NDA, government or licence, insurance, other).
// 2. Contract files: signed scans kept like a file cabinet (several pages, versions, preview in the browser, who uploaded and when).
//    A contract only counts as signed or active once a signed scan is in the system.
// 3. The contract template library: many templates per contract type and audience, versions, draft, legal review, approved by the CEO, retired.
//    Issuing an employee contract picks the best approved template; only the salary, the KPIs and the overtime terms are typed.
// 4. The lawyer (role legal): reads and comments; never publishes, approves, signs or sees pay, attendance, discipline, the CRM or Speak up.
//
// Client contracts: the signed scans live in the sales builder's table deal_scans (modules/deals.php, dealScans()). The register, the file cabinet
// and contractHasSigned('deal', id) read them; files open through cregFile&src=dealscan with the register's permission check and an audit line.
// contract_files with kind deal is used only for an active client that has no scan on file yet.
// Shared with automatic overtime: employees.overtime_eligible (0/1), overtime_rate_day and overtime_rate_night (null = company default)
// are written when an employee contract is issued.
declare(strict_types=1);

const OUTSIDE_TYPES = ['supplier', 'lease', 'partner', 'nda', 'government', 'insurance', 'other'];
const CTPL_TYPES = ['open_ended', 'fixed_term', 'part_time', 'courier', 'intern', 'probation', 'freelance', 'nda', 'client_service', 'supplier', 'renewal', 'amendment', 'offer'];
const CTPL_EMPLOYEE_TYPES = ['open_ended', 'fixed_term', 'part_time', 'courier', 'intern', 'probation', 'freelance'];
const CFILE_TYPES = ['signed', 'insurance', 'license', 'annex', 'other'];
/** Every API action the lawyer may call. Anything else answers not_allowed, whatever the permission table says. */
const LEGAL_ACTIONS = ['load', 'login', 'activate', 'logout', 'changePin', 'setLang', 'home', 'notifications', 'notifRead', 'notifyPrefs', 'notifyPrefsSave',
  'twoStepBegin', 'twoStepConfirm', 'twoStepLogin', 'twoStepOff', 'resetStart', 'resetFinish', 'pushKey', 'pushSubscribe', 'pushUnsubscribe',
  'policies', 'policyBoard', 'policyGet', 'hub', 'hubArticles', 'announcements',
  'creg', 'cregGet', 'cregFile', 'cregFiles', 'legalComments', 'legalComment', 'ctpl', 'ctplGet', 'ctplStatus', 'myContracts', 'legalHome', 'apps', 'appsPrefs'];

/* ================= tables and settings ================= */
function legalMigrate(): void {
  $pk = isMysql() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
  $t = 'TEXT'; $engine = isMysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
  foreach ([
    "outside_contracts (id $pk, number VARCHAR(30), ctype VARCHAR(20) NOT NULL, title VARCHAR(200), party VARCHAR(200), party_ar VARCHAR(200), our_signer_id INT, start_on VARCHAR(10), end_on VARCHAR(10),
      auto_renew INT DEFAULT 0, notice_days INT DEFAULT 0, value DOUBLE DEFAULT 0, currency VARCHAR(8) DEFAULT 'EGP', owner_id INT, department_id INT, status VARCHAR(20) DEFAULT 'draft',
      notes $t, template_version_id INT, signed_at VARCHAR(20), created_by INT, created_at VARCHAR(20), updated_by INT, updated_at VARCHAR(20))",
    "contract_files (id $pk, kind VARCHAR(10) NOT NULL, ref_id INT NOT NULL, version INT DEFAULT 1, page INT DEFAULT 1, doc_type VARCHAR(12) DEFAULT 'signed', file VARCHAR(300), mime VARCHAR(60),
      size INT DEFAULT 0, name VARCHAR(200), note VARCHAR(300), expires_on VARCHAR(10), uploaded_by INT, uploaded_at VARCHAR(20))",
    "contract_events (id $pk, kind VARCHAR(10) NOT NULL, ref_id INT NOT NULL, action VARCHAR(40), note VARCHAR(500), actor_id INT, at VARCHAR(20))",
    "legal_comments (id $pk, target VARCHAR(12) NOT NULL, target_id INT NOT NULL, version INT, body $t, author_id INT, at VARCHAR(20))",
    "contract_templates (id $pk, tkey VARCHAR(40) NOT NULL UNIQUE, ctype VARCHAR(20) NOT NULL, name VARCHAR(200), name_ar VARCHAR(200), about VARCHAR(500), about_ar VARCHAR(500), audience $t,
      doc_template_id INT, approved_version INT, retired INT DEFAULT 0, created_by INT, created_at VARCHAR(20), updated_at VARCHAR(20))",
    "contract_template_versions (id $pk, template_id INT NOT NULL, version INT NOT NULL, title VARCHAR(200), title_ar VARCHAR(200), body $t, body_en $t, status VARCHAR(12) DEFAULT 'draft',
      note VARCHAR(300), saved_by INT, saved_at VARCHAR(20), sent_by INT, sent_at VARCHAR(20), legal_ok_by INT, legal_ok_at VARCHAR(20), approved_by INT, approved_at VARCHAR(20), retired_at VARCHAR(20))",
    "contract_issues (id $pk, employee_id INT NOT NULL, template_id INT, version_id INT, data $t, reason VARCHAR(300), status VARCHAR(12) DEFAULT 'pending', requested_by INT, requested_at VARCHAR(20),
      decided_by INT, decided_at VARCHAR(20), note VARCHAR(500), document_id INT)",
  ] as $sql) db()->exec("CREATE TABLE IF NOT EXISTS $sql$engine");
  addColumn('documents', 'template_version_id', 'INT');   // the library version an issued contract was made from
  addColumn('documents', 'parent_id', 'INT');             // an addendum (raise, promotion, transfer) points to the contract it changes
  addColumn('employees', 'insurance_no', 'VARCHAR(200)'); // social insurance number (encrypted)
  addColumn('employees', 'insurance_date', 'VARCHAR(10)'); // social insurance registration date
  addColumn('employees', 'overtime_eligible', 'INT DEFAULT 0');          // overtime is decided by the contract (read by automatic overtime)
  addColumn('employees', 'overtime_rate_day', 'DECIMAL(6,3)');          // null = the company default
  addColumn('employees', 'overtime_rate_night', 'DECIMAL(6,3)');
  if (setting('contracts') === null) setSetting('contracts', contractsDefaults());
}
/** After the document templates exist: move the old contract templates into the library once, and add the starter templates as drafts. */
function legalEnsure(): void {
  if (setting('ctpl_starters_v')) return;
  if (!val('SELECT COUNT(*) FROM doc_templates')) return;
  ctplImportExisting(); ctplStarters(false); setSetting('ctpl_starters_v', 1);
}
function contractsDefaults(): array {
  return ['retention_years' => 5, 'end_remind_days' => [60, 30, 7], 'notice_remind_days' => [30, 7], 'signed_remind_every' => 3,
    'issue_approval' => 'always', 'approval_salary_limit' => 0, 'term_months_fixed' => 12, 'term_months_intern' => 3, 'term_months_freelance' => 6, 'term_months_outside' => 12, 'pay_day' => 'the last working day of each month', 'pay_day_ar' => 'آخر يوم عمل في كل شهر'];
}
function cset(string $k) { $s = setting('contracts') ?: []; return $s[$k] ?? contractsDefaults()[$k]; }

/* ================= who sees what ================= */
function isLawyer(array $u): bool { return ($u['role'] ?? '') === 'legal'; }
/** The register rows of one kind: the CEO and the lawyer see all; others need the register right and the right for that kind. */
function cregSees(array $u, string $kind): bool {
  if (in_array($u['role'], ['ceo', 'legal'], true)) return true;
  if (!can($u, 'contracts.view')) return false;
  return match ($kind) {
    'employee' => can($u, 'people.view') && (can($u, 'docs.issue') || can($u, 'pay.view')),
    'deal' => can($u, 'deals.all'),
    'outside' => true,
    default => false,
  };
}
/** One contract: the register rule, or your own (your employee contract, an outside contract you own, a deal you own). */
function cregCanOpen(array $u, string $kind, int $ref): bool {
  if (cregSees($u, $kind)) return true;
  if ($kind === 'employee') return $ref === (int) $u['id'];
  if ($kind === 'outside') return (int) val('SELECT owner_id FROM outside_contracts WHERE id = ?', [$ref]) === (int) $u['id'];
  if ($kind === 'deal') return (int) val('SELECT owner_id FROM deals WHERE id = ?', [$ref]) === (int) $u['id'];
  return false;
}
function cregCanUpload(array $u, string $kind, int $ref): bool {
  if (isLawyer($u)) return false;
  if ($kind === 'employee') return can($u, 'docs.issue') && ($ref !== (int) $u['id'] || $u['role'] === 'ceo') && ((string) val('SELECT role FROM employees WHERE id = ?', [$ref]) !== 'ceo' || $u['role'] === 'ceo');
  if ($kind === 'outside') return can($u, 'contracts.manage') || (int) val('SELECT owner_id FROM outside_contracts WHERE id = ?', [$ref]) === (int) $u['id'];
  // client contracts: while the contract is being signed the scan goes in on the deal itself (the sales builder); here only for an active client with no scan on file
  if ($kind === 'deal') { $d = one('SELECT owner_id, status FROM deals WHERE id = ?', [$ref]); return $d && $d['status'] === 'won' && !contractHasSigned('deal', $ref) && ((int) $d['owner_id'] === (int) $u['id'] || can($u, 'deals.manage') || $u['role'] === 'ceo'); }
  return false;
}
function cEvent(string $kind, int $ref, string $action, ?string $note = null): void {
  insert('contract_events', ['kind' => $kind, 'ref_id' => $ref, 'action' => $action, 'note' => $note === null ? null : mb_substr($note, 0, 500), 'actor_id' => $_SESSION['uid'] ?? null, 'at' => now()]);
}
function cKey(string $kind, int $ref): string { return $kind . ':' . $ref; }
function cParseKey(string $key): array {
  if (!preg_match('/^(employee|deal|outside):(\d+)$/', $key, $m)) fail('not_found', 404);
  return [$m[1], (int) $m[2]];
}
function hrIds(): array { return array_map('intval', array_column(all("SELECT id FROM employees WHERE role IN ('hr','ceo') AND status != 'left'"), 'id')); }
function hrOnlyIds(): array { $h = array_map('intval', array_column(all("SELECT id FROM employees WHERE role = 'hr' AND status != 'left'"), 'id')); return $h ?: array_map('intval', array_column(all("SELECT id FROM employees WHERE role = 'ceo' AND status != 'left'"), 'id')); }

/* ================= files (shared helpers) ================= */
/** Keep uploaded pages as one new version of a contract's files. Old versions stay. Returns the new version number. */
function contractFileStore(string $kind, int $refId, int $byId, string $docType = 'signed', ?string $expires = null, string $note = ''): int {
  $list = [];
  if (!empty($_FILES['files']) && is_array($_FILES['files']['name'] ?? null)) {
    foreach ($_FILES['files']['name'] as $i => $n) $list[] = ['name' => $n, 'tmp_name' => $_FILES['files']['tmp_name'][$i], 'error' => $_FILES['files']['error'][$i], 'size' => $_FILES['files']['size'][$i]];
  } elseif (!empty($_FILES['file'])) $list[] = $_FILES['file'];
  $list = array_values(array_filter($list, fn($f) => ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE));
  if (!$list) fail('no_file');
  if (count($list) > 20) fail('too_many_files');
  $saved = [];
  foreach ($list as $f) {
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > 10 * 1024 * 1024) fail('file_too_big');
    if ($f['error'] !== UPLOAD_ERR_OK) fail('no_file');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) fail('bad_file_type');
    $saved[] = [$f, $mime, $ext];
  }
  $docType = in_array($docType, CFILE_TYPES, true) ? $docType : 'signed';
  $ver = (int) val('SELECT MAX(version) FROM contract_files WHERE kind = ? AND ref_id = ? AND doc_type = ?', [$kind, $refId, $docType]) + 1;
  $dir = POS_ROOT . '/data/uploads/contracts/' . date('Y-m'); if (!is_dir($dir)) mkdir($dir, 0770, true);
  foreach ($saved as $i => [$f, $mime, $ext]) {
    $name = $dir . '/' . $kind . $refId . '-v' . $ver . 'p' . ($i + 1) . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $name)) { if (!rename($f['tmp_name'], $name)) fail('save_failed', 500); }
    insert('contract_files', ['kind' => $kind, 'ref_id' => $refId, 'version' => $ver, 'page' => $i + 1, 'doc_type' => $docType, 'file' => substr($name, strlen(POS_ROOT) + 1), 'mime' => $mime,
      'size' => (int) filesize($name), 'name' => mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '_', (string) $f['name']), 0, 200), 'note' => mb_substr($note, 0, 300),
      'expires_on' => $expires, 'uploaded_by' => $byId, 'uploaded_at' => now()]);
  }
  return $ver;
}
/** Every file of one contract, newest version first, with the signed copy made in the older flows (documents and deals) added. */
function contractFileList(string $kind, int $refId): array {
  $out = []; $paths = [];
  foreach (all('SELECT f.id, f.version, f.page, f.doc_type, f.mime, f.size, f.name, f.note, f.expires_on, f.uploaded_at, f.uploaded_by, f.file, ' . nmSql('e') . ' AS by_name
    FROM contract_files f LEFT JOIN employees e ON e.id = f.uploaded_by WHERE f.kind = ? AND f.ref_id = ? ORDER BY f.doc_type, f.version DESC, f.page', [$kind, $refId]) as $f) {
    $paths[$f['file']] = true; unset($f['file']); $out[] = $f + ['src' => 'cf'];
  }
  if ($kind === 'employee') {
    foreach (all("SELECT d.id, d.number, d.revision, d.tkey, d.title, d.signed_mime, d.uploaded_at, d.uploaded_by, " . nmSql('e') . " AS by_name FROM documents d LEFT JOIN employees e ON e.id = d.uploaded_by
      WHERE d.employee_id = ? AND d.signed_file IS NOT NULL AND d.signed_file != '' AND d.tkey IN ('employee_contract','contract_change','contract_renewal') ORDER BY d.id DESC", [$refId]) as $d)
      if (!isset($paths[val('SELECT signed_file FROM documents WHERE id = ?', [$d['id']])])) $out[] = ['id' => (int) $d['id'], 'src' => 'doc', 'version' => (int) $d['revision'], 'page' => 1, 'doc_type' => 'signed', 'mime' => $d['signed_mime'], 'name' => $d['number'] . ' ' . $d['title'],
        'uploaded_at' => $d['uploaded_at'], 'uploaded_by' => $d['uploaded_by'], 'by_name' => $d['by_name'], 'note' => $d['tkey'] === 'employee_contract' ? null : $d['tkey'], 'expires_on' => null];
  }
  if ($kind === 'deal' && function_exists('dealScans')) // signed scans uploaded on the deal (the sales builder's table deal_scans)
    foreach (dealScans($refId) as $x) $out[] = ['id' => $x['id'], 'src' => 'dealscan', 'version' => $x['version'], 'page' => $x['page'], 'doc_type' => 'signed', 'mime' => $x['mime'], 'size' => $x['size'],
      'name' => trim(($x['contract_no'] ?: '') . ' ' . $x['name']), 'uploaded_at' => $x['uploaded_at'], 'uploaded_by' => null, 'by_name' => $x['uploaded_by_name'], 'note' => $x['current'] ? null : 'older version', 'expires_on' => null];
  if ($kind === 'deal') {
    $d = one("SELECT d.id, d.contract_no, d.revision, d.signed_mime, d.uploaded_at, d.signed_file FROM deals d WHERE d.id = ?", [$refId]);
    if ($d && !empty($d['signed_file']) && !isset($paths[$d['signed_file']]) && !val('SELECT COUNT(*) FROM deal_scans WHERE deal_id = ? AND file = ?', [$refId, $d['signed_file']])) $out[] = ['id' => (int) $d['id'], 'src' => 'deal', 'version' => (int) $d['revision'], 'page' => 1, 'doc_type' => 'signed', 'mime' => $d['signed_mime'],
      'name' => ($d['contract_no'] ?: 'contract') . ' signed', 'uploaded_at' => $d['uploaded_at'], 'uploaded_by' => null, 'by_name' => null, 'note' => null, 'expires_on' => null];
  }
  return $out;
}
function contractHasSigned(string $kind, int $refId): bool {
  if (val("SELECT COUNT(*) FROM contract_files WHERE kind = ? AND ref_id = ? AND doc_type = 'signed'", [$kind, $refId])) return true;
  if ($kind === 'deal') {
    if (function_exists('dealScanTable')) { dealScanTable(); if (val('SELECT COUNT(*) FROM deal_scans WHERE deal_id = ?', [$refId])) return true; }
    return (bool) val("SELECT COUNT(*) FROM deals WHERE id = ? AND signed_file IS NOT NULL AND signed_file != ''", [$refId]);
  }
  if ($kind === 'employee') return (bool) val("SELECT COUNT(*) FROM documents WHERE employee_id = ? AND tkey = 'employee_contract' AND signed_file IS NOT NULL AND signed_file != ''", [$refId]);
  return false;
}

/* ================= the register ================= */
function cregTypeOfEmployee(array $e, ?array $doc): string {
  if ($doc && !empty($doc['template_version_id'])) { $c = val('SELECT t.ctype FROM contract_template_versions v JOIN contract_templates t ON t.id = v.template_id WHERE v.id = ?', [$doc['template_version_id']]); if ($c) return (string) $c; }
  return match ((string) ($e['contract_type'] ?? 'full_time')) { 'part_time' => 'part_time', 'temporary' => 'fixed_term', default => !empty($e['contract_end']) ? 'fixed_term' : 'open_ended' };
}
function cregEmployeeRow(array $e, array $names): array {
  $doc = one("SELECT id, number, status, issued_at, template_version_id, signed_file FROM documents WHERE employee_id = ? AND tkey = 'employee_contract' AND status != 'voided' ORDER BY id DESC LIMIT 1", [$e['id']]);
  $scan = contractHasSigned('employee', (int) $e['id']);
  $status = $doc && in_array($doc['status'], ['waiting', 'rejected'], true) ? 'waiting_signed' : ($doc && $doc['status'] === 'uploaded' ? 'to_verify' : ($scan ? 'active' : 'waiting_signed'));
  if ($e['status'] === 'left' || (!empty($e['left_at']) && $e['left_at'] < today())) $status = 'ended';
  $renewals = (int) val('SELECT COUNT(*) FROM contract_renewals WHERE employee_id = ?', [$e['id']]);
  return ['key' => cKey('employee', (int) $e['id']), 'kind' => 'employee', 'ref' => (int) $e['id'], 'number' => $doc['number'] ?? $e['code'], 'type' => cregTypeOfEmployee($e, $doc),
    'title' => tx('Employment contract: ' . nameEn($e), 'عقد عمل: ' . nameAr($e)), 'party' => tx(nameEn($e), nameAr($e)), 'department_id' => $e['department_id'] ? (int) $e['department_id'] : null,
    'department' => $names['dept'][(int) $e['department_id']] ?? null, 'owner_id' => null, 'owner' => tx('HR', 'الموارد البشرية'), 'start' => $e['hire_date'], 'end' => $e['contract_end'] ?: null,
    'notice_deadline' => null, 'status' => $status, 'missing_signed' => !$scan && $status !== 'ended', 'flagged_signed' => !$scan && (int) $e['contract_signed'] === 1,
    'uploader' => tx('HR', 'الموارد البشرية'), 'value' => null, 'currency' => null, 'renewals' => $renewals, 'renewal_risk' => $renewals >= 2,
    'link' => '#/register/' . cKey('employee', (int) $e['id']), 'doc_id' => $doc ? (int) $doc['id'] : null];
}
function cregDealRow(array $d, array $names): array {
  $scan = contractHasSigned('deal', (int) $d['id']);
  $status = $d['status'] === 'won' && $scan ? 'active' : ($d['status'] === 'contract_uploaded' ? 'to_verify' : 'waiting_signed');
  return ['key' => cKey('deal', (int) $d['id']), 'kind' => 'deal', 'ref' => (int) $d['id'], 'number' => $d['contract_no'] ?: $d['number'], 'type' => 'client_service',
    'title' => tx('Client contract: ' . $d['client'], 'عقد عميل: ' . $d['client']), 'party' => $d['client'], 'department_id' => null, 'department' => tx('Sales', 'المبيعات'),
    'owner_id' => (int) $d['owner_id'], 'owner' => $names['emp'][(int) $d['owner_id']] ?? null, 'start' => substr((string) ($d['verified_at'] ?: $d['issued_at']), 0, 10) ?: null,
    'end' => $d['renewal_date'] ?? null, 'notice_deadline' => null, 'status' => $status, 'missing_signed' => !$scan, 'flagged_signed' => !$scan && $d['status'] === 'won',
    'uploader' => $names['emp'][(int) $d['owner_id']] ?? null, 'value' => null, 'currency' => null, 'link' => '#/register/' . cKey('deal', (int) $d['id']), 'deal_link' => '#/deals/' . $d['id']];
}
function cregOutsideRow(array $c, array $names): array {
  $scan = contractHasSigned('outside', (int) $c['id']);
  $nd = $c['end_on'] && (int) $c['notice_days'] > 0 ? date('Y-m-d', strtotime($c['end_on'] . ' -' . (int) $c['notice_days'] . ' days')) : null;
  return ['key' => cKey('outside', (int) $c['id']), 'kind' => 'outside', 'ref' => (int) $c['id'], 'number' => $c['number'], 'type' => $c['ctype'], 'title' => $c['title'],
    'party' => tx((string) $c['party'], (string) ($c['party_ar'] ?: $c['party'])), 'department_id' => $c['department_id'] ? (int) $c['department_id'] : null, 'department' => $names['dept'][(int) $c['department_id']] ?? null,
    'owner_id' => $c['owner_id'] ? (int) $c['owner_id'] : null, 'owner' => $names['emp'][(int) $c['owner_id']] ?? null, 'start' => $c['start_on'], 'end' => $c['end_on'], 'notice_deadline' => $nd,
    'auto_renew' => (int) $c['auto_renew'], 'status' => $c['status'] === 'signing' || ($c['status'] === 'active' && !$scan) ? 'waiting_signed' : $c['status'],
    'missing_signed' => !$scan && in_array($c['status'], ['signing', 'active'], true), 'flagged_signed' => false,
    'uploader' => $names['emp'][(int) $c['owner_id']] ?? null, 'value' => (float) $c['value'], 'currency' => $c['currency'], 'link' => '#/register/' . cKey('outside', (int) $c['id'])];
}
function cregNames(): array {
  $o = ['emp' => [], 'dept' => []];
  foreach (all('SELECT id, name, name_ar FROM employees') as $e) $o['emp'][(int) $e['id']] = tx(nameEn($e), nameAr($e));
  foreach (all('SELECT id, name, name_ar FROM departments') as $d) $o['dept'][(int) $d['id']] = tx((string) $d['name'], (string) ($d['name_ar'] ?: $d['name']));
  return $o;
}
function cregRows(array $u): array {
  $names = cregNames(); $rows = [];
  if (cregSees($u, 'employee'))
    foreach (all("SELECT * FROM employees WHERE role != 'legal' AND (status != 'left' OR left_at >= ?) ORDER BY code", [date('Y-m-d', strtotime('-' . (int) cset('retention_years') . ' years'))]) as $e) $rows[] = cregEmployeeRow($e, $names);
  if (cregSees($u, 'deal'))
    foreach (all("SELECT * FROM deals WHERE status IN ('contract_waiting','contract_uploaded','won') ORDER BY id DESC") as $d) $rows[] = cregDealRow($d, $names);
  $os = cregSees($u, 'outside') ? all('SELECT * FROM outside_contracts ORDER BY id DESC') : all('SELECT * FROM outside_contracts WHERE owner_id = ? ORDER BY id DESC', [$u['id']]);
  foreach ($os as $c) $rows[] = cregOutsideRow($c, $names);
  $soon = date('Y-m-d', strtotime('+60 days')); $nsoon = date('Y-m-d', strtotime('+30 days'));
  foreach ($rows as &$r) {
    $r['ending_soon'] = !in_array($r['status'], ['ended', 'terminated'], true) && (($r['end'] && $r['end'] >= today() && $r['end'] <= $soon) || ($r['notice_deadline'] && $r['notice_deadline'] >= today() && $r['notice_deadline'] <= $nsoon));
    $r['days_left'] = $r['end'] ? daysBetween(today(), $r['end']) : null;
  }
  unset($r);
  return $rows;
}
function a_creg(): array {
  $u = requireUser(); need(can($u, 'contracts.view') || isLawyer($u));
  $rows = cregRows($u);
  $out = ['rows' => $rows, 'counts' => ['all' => count($rows), 'missing' => count(array_filter($rows, fn($r) => $r['missing_signed'])), 'ending' => count(array_filter($rows, fn($r) => $r['ending_soon']))],
    'departments' => all('SELECT id, name, name_ar FROM departments ORDER BY name'),
    'can_manage' => can($u, 'contracts.manage') && !isLawyer($u), 'can_issue' => ctplEdits($u), 'is_ceo' => $u['role'] === 'ceo',
    'kinds' => ['employee' => cregSees($u, 'employee'), 'deal' => cregSees($u, 'deal'), 'outside' => cregSees($u, 'outside')],
    'settings' => ['retention_years' => (int) cset('retention_years'), 'issue_approval' => cset('issue_approval'), 'approval_salary_limit' => (float) cset('approval_salary_limit')]];
  if (ctplEdits($u)) $out['pending_issues'] = ctplPendingIssues();
  if (can($u, 'contracts.manage') && !isLawyer($u)) $out['people'] = all("SELECT id, code, name, name_ar, status, contract_signed FROM employees WHERE status != 'left' AND role != 'legal' ORDER BY code");
  return $out;
}

/** One contract page: details, files and versions, history (added, changed, viewed), template version, review comments. Every opening is logged. */
function a_cregGet(): array {
  $u = requireUser(); [$kind, $ref] = cParseKey(str('key', 40));
  need(cregCanOpen($u, $kind, $ref));
  $names = cregNames(); $out = ['kind' => $kind, 'ref' => $ref];
  if ($kind === 'employee') {
    $e = one('SELECT * FROM employees WHERE id = ?', [$ref]); if (!$e || $e['role'] === 'legal') fail('not_found', 404);
    $out['row'] = cregEmployeeRow($e, $names);
    $out['person'] = ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title'], 'hire_date' => $e['hire_date'], 'contract_end' => $e['contract_end'],
      'overtime_eligible' => (int) ($e['overtime_eligible'] ?? 0)];
    $docs = all("SELECT id, number, revision, tkey, title, status, issued_at, verified_at, template_version_id, parent_id, body FROM documents WHERE employee_id = ? AND tkey IN ('employee_contract','contract_change','contract_renewal') AND status != 'voided' ORDER BY id DESC", [$ref]);
    foreach ($docs as &$d) { $d['version_label'] = $d['template_version_id'] ? ctplVersionLabel((int) $d['template_version_id']) : null; } unset($d);
    $out['documents'] = $docs;
    $out['renewals'] = all('SELECT old_end, new_end, mode, at FROM contract_renewals WHERE employee_id = ? ORDER BY id DESC', [$ref]);
    $out['can_amend'] = can($u, 'docs.issue') && !isLawyer($u) && ($ref !== (int) $u['id'] || $u['role'] === 'ceo') && ($e['role'] !== 'ceo' || $u['role'] === 'ceo');
  } elseif ($kind === 'deal') {
    $d = one('SELECT * FROM deals WHERE id = ?', [$ref]); if (!$d || !in_array($d['status'], ['contract_waiting', 'contract_uploaded', 'won'], true)) fail('not_found', 404);
    $out['row'] = cregDealRow($d, $names);
    $out['prices'] = clientPriceAnnex(json_decode((string) $d['data'], true) ?: []);
  } else {
    $c = one('SELECT * FROM outside_contracts WHERE id = ?', [$ref]); if (!$c) fail('not_found', 404);
    $out['row'] = cregOutsideRow($c, $names);
    $out['contract'] = $c + ['our_signer' => $names['emp'][(int) $c['our_signer_id']] ?? null, 'template' => $c['template_version_id'] ? ctplVersionLabel((int) $c['template_version_id']) : null];
    $out['can_edit'] = can($u, 'contracts.manage') && !isLawyer($u);
  }
  $out['files'] = contractFileList($kind, $ref);
  $out['can_upload'] = cregCanUpload($u, $kind, $ref);
  $out['retention_years'] = (int) cset('retention_years');
  cEvent($kind, $ref, 'viewed');
  audit('contract_viewed', cKey($kind, $ref), isLawyer($u) ? ['by' => 'lawyer'] : null);
  $out['events'] = all('SELECT c.action, c.note, c.at, ' . nmSql('e') . ' AS actor FROM contract_events c LEFT JOIN employees e ON e.id = c.actor_id WHERE c.kind = ? AND c.ref_id = ? ORDER BY c.id DESC LIMIT 80', [$kind, $ref]);
  $out['can_comment'] = legalCanComment($u, $kind, $ref);
  $out['comments'] = $out['can_comment'] ? legalCommentList($kind, $ref) : [];
  return $out;
}

/** Add or change an outside contract (supplier, lease, partner, NDA, government or licence, insurance, other). */
function a_cregOutsideSave(): array {
  $u = requireUser(); need(can($u, 'contracts.manage') && !isLawyer($u));
  $id = (int) arg('id', 0); $old = $id ? one('SELECT * FROM outside_contracts WHERE id = ?', [$id]) : null;
  if ($id && !$old) fail('not_found', 404);
  $type = str('ctype', 20); if (!in_array($type, OUTSIDE_TYPES, true)) fail('bad_type');
  $row = ['ctype' => $type, 'title' => str('title', 200), 'party' => str('party', 200), 'party_ar' => str('party_ar', 200), 'start_on' => hpDate('start_on', false) ?: today(), 'end_on' => hpDate('end_on', false),
    'auto_renew' => arg('auto_renew') ? 1 : 0, 'notice_days' => max(0, min(365, (int) arg('notice_days', 0))), 'value' => max(0, (float) arg('value', 0)),
    'currency' => in_array(str('currency', 8), ['EGP', 'USD', 'EUR', 'SAR', 'AED'], true) ? str('currency', 8) : 'EGP', 'notes' => mb_substr(trim((string) arg('notes', '')), 0, 3000),
    'updated_by' => $u['id'], 'updated_at' => now()];
  if ($row['title'] === '') fail('missing_title');
  if ($row['party'] === '' && $row['party_ar'] === '') fail('missing_party');
  if (!$row['end_on'] && !arg('open_ended') && (int) cset('term_months_outside') > 0) $row['end_on'] = date('Y-m-d', strtotime(addMonths($row['start_on'], (int) cset('term_months_outside')) . ' -1 day'));
  if ($row['start_on'] && $row['end_on'] && $row['end_on'] < $row['start_on']) fail('bad_range');
  foreach (['owner_id', 'our_signer_id'] as $k) { $v = (int) arg($k, 0); if ($v && !val("SELECT COUNT(*) FROM employees WHERE id = ? AND status != 'left' AND role != 'legal'", [$v])) fail('bad_employee'); $row[$k] = $v ?: null; }
  $dep = (int) arg('department_id', 0); $row['department_id'] = $dep && val('SELECT COUNT(*) FROM departments WHERE id = ?', [$dep]) ? $dep : null;
  $tv = (int) arg('template_version_id', 0); $row['template_version_id'] = $tv && val("SELECT COUNT(*) FROM contract_template_versions WHERE id = ? AND status = 'approved'", [$tv]) ? $tv : ($old['template_version_id'] ?? null);
  if ($old) {
    update('outside_contracts', $id, $row);
    $changed = array_keys(array_filter($row, fn($v, $k) => !in_array($k, ['updated_by', 'updated_at'], true) && (string) ($old[$k] ?? '') !== (string) $v, ARRAY_FILTER_USE_BOTH));
    cEvent('outside', $id, 'changed', implode(', ', $changed)); audit('outside_contract_changed', (string) $old['number'], $changed);
  } else {
    $row += ['number' => nextOutsideNumber(), 'status' => 'draft', 'created_by' => $u['id'], 'created_at' => now()];
    $id = insert('outside_contracts', $row);
    cEvent('outside', $id, 'added'); audit('outside_contract_added', $row['number'], ['type' => $type]);
    if ($row['owner_id'] && (int) $row['owner_id'] !== (int) $u['id']) notify((int) $row['owner_id'], tx('You look after a contract: ' . $row['title'], 'عقد بقى في عهدتك: ' . $row['title']), tx('Please upload the signed copy once it is signed.', 'ارفع النسخة الموقعة أول ما تتمضي.'), '#/register/outside:' . $id);
  }
  return ['id' => $id, 'key' => cKey('outside', $id)];
}
function nextOutsideNumber(): string {
  $y = date('Y'); $n = (int) val('SELECT COUNT(*) FROM outside_contracts WHERE number LIKE ?', ["OC-$y-%"]) + 1;
  do { $num = sprintf('OC-%s-%03d', $y, $n++); } while (val('SELECT COUNT(*) FROM outside_contracts WHERE number = ?', [$num]));
  return $num;
}
/** Status of an outside contract. Active needs a signed scan; without one it waits as "Waiting for the signed copy" and the owner is reminded. */
function a_cregStatus(): array {
  $u = requireUser(); need(can($u, 'contracts.manage') && !isLawyer($u));
  $c = one('SELECT * FROM outside_contracts WHERE id = ?', [(int) arg('id')]); if (!$c) fail('not_found', 404);
  $to = str('status', 20); if (!in_array($to, ['draft', 'active', 'ended', 'terminated'], true)) fail('bad_status');
  if ($to === 'active' && !contractHasSigned('outside', (int) $c['id'])) $to = 'signing';
  update('outside_contracts', (int) $c['id'], ['status' => $to, 'updated_by' => $u['id'], 'updated_at' => now()] + ($to === 'active' && !$c['signed_at'] ? ['signed_at' => now()] : []));
  cEvent('outside', (int) $c['id'], 'status', $c['status'] . ' → ' . $to . (str('note', 300) !== '' ? ': ' . str('note', 300) : ''));
  audit('outside_contract_status', (string) $c['number'], ['from' => $c['status'], 'to' => $to]);
  if ($to === 'signing' && $c['owner_id']) notify((int) $c['owner_id'], tx('Waiting for the signed copy: ' . $c['title'], 'مستني النسخة الموقعة: ' . $c['title']), tx('Scan or photograph every page and upload it.', 'صور كل الصفحات وارفعها.'), '#/register/outside:' . $c['id']);
  return ['status' => $to];
}
/** Upload signed scans (several pages make one version; a new upload keeps the old versions), or a supplier's insurance certificate or licence with its expiry. */
function a_cregUpload(): array {
  $u = requireUser(); [$kind, $ref] = cParseKey(str('key', 40));
  if ($kind === 'employee' && !val("SELECT COUNT(*) FROM employees WHERE id = ? AND role != 'legal'", [$ref])) fail('not_found', 404);
  if ($kind === 'outside' && !val('SELECT COUNT(*) FROM outside_contracts WHERE id = ?', [$ref])) fail('not_found', 404);
  if ($kind === 'deal' && !val("SELECT COUNT(*) FROM deals WHERE id = ? AND status IN ('contract_waiting','contract_uploaded','won')", [$ref])) fail('not_found', 404);
  need(cregCanUpload($u, $kind, $ref));
  $type = str('doc_type', 12) ?: 'signed'; if (!in_array($type, CFILE_TYPES, true)) fail('bad_type');
  $exp = hpDate('expires_on', false);
  $ver = contractFileStore($kind, $ref, (int) $u['id'], $type, $exp, str('note', 300));
  cEvent($kind, $ref, 'file_uploaded', $type . ' v' . $ver); audit('contract_file_uploaded', cKey($kind, $ref), ['type' => $type, 'version' => $ver]);
  if ($type === 'signed' && $kind === 'employee') {
    // the scan also answers the waiting employee contract: it goes to "signed copy to check" and someone else verifies it (four eyes), which marks the contract signed
    $d = one("SELECT * FROM documents WHERE employee_id = ? AND tkey IN ('employee_contract','contract_change','contract_renewal') AND status IN ('waiting','rejected') ORDER BY id DESC LIMIT 1", [$ref]);
    $f = one("SELECT file, mime FROM contract_files WHERE kind = 'employee' AND ref_id = ? AND doc_type = 'signed' AND version = ? ORDER BY page LIMIT 1", [$ref, $ver]);
    if ($d && $f) {
      update('documents', (int) $d['id'], ['signed_file' => $f['file'], 'signed_mime' => $f['mime'], 'uploaded_by' => $u['id'], 'uploaded_at' => now(), 'status' => 'uploaded', 'reject_reason' => null]);
      audit('signed_copy_uploaded', $d['number'], ['from' => 'contracts register']);
      foreach (all("SELECT id FROM employees WHERE role IN ('hr','ceo') AND status != 'left' AND id != ?", [$u['id']]) as $r) notify((int) $r['id'], tx('A signed copy to check', 'نسخة موقعة محتاجة مراجعة'), $d['number'] . ' · ' . $d['title'], '#/documents/' . $d['id']);
    }
  }
  if ($type === 'signed' && $kind === 'outside') {
    $c = one('SELECT * FROM outside_contracts WHERE id = ?', [$ref]);
    if ($c['status'] === 'signing') { update('outside_contracts', $ref, ['status' => 'active', 'signed_at' => now()]); cEvent('outside', $ref, 'status', 'signing → active'); }
  }
  if ($type === 'signed') foreach (hrOnlyIds() as $h) if ($h !== (int) $u['id']) notify($h, tx('A signed contract copy was uploaded', 'اترفعت نسخة عقد موقعة'), cKey($kind, $ref) . ' · v' . $ver, '#/register/' . cKey($kind, $ref));
  return ['version' => $ver];
}
/** Open one file, in the browser (inline) or as a download. Private: checked against the contract it belongs to, and written to the audit log. */
function a_cregFile(): void {
  $u = requireUser();
  $src = (string) ($_GET['src'] ?? 'cf'); $id = (int) ($_GET['id'] ?? 0);
  if ($src === 'cf') {
    $f = one('SELECT * FROM contract_files WHERE id = ?', [$id]); if (!$f) fail('not_found', 404);
    $kind = $f['kind']; $ref = (int) $f['ref_id']; $file = $f['file']; $mime = $f['mime']; $dl = $kind . $ref . '-v' . $f['version'] . '-p' . $f['page'];
  } elseif ($src === 'doc') {
    $d = one("SELECT * FROM documents WHERE id = ? AND tkey IN ('employee_contract','contract_change','contract_renewal')", [$id]); if (!$d) fail('not_found', 404);
    $kind = 'employee'; $ref = (int) $d['employee_id']; $file = $d['signed_file']; $mime = $d['signed_mime']; $dl = $d['number'] . '-signed';
  } elseif ($src === 'dealscan') { // the sales builder's scans, opened here with the register's check (the lawyer included) and audited
    if (!function_exists('dealScanTable')) fail('not_found', 404);
    dealScanTable(); $sc = one('SELECT * FROM deal_scans WHERE id = ?', [$id]); if (!$sc) fail('not_found', 404);
    $kind = 'deal'; $ref = (int) $sc['deal_id']; $file = $sc['file']; $mime = $sc['mime']; $dl = ($sc['contract_no'] ?: 'contract') . '-signed-v' . $sc['version'] . '-p' . $sc['page'];
  } elseif ($src === 'deal') {
    $d = one('SELECT * FROM deals WHERE id = ?', [$id]); if (!$d) fail('not_found', 404);
    $kind = 'deal'; $ref = (int) $d['id']; $file = $d['signed_file']; $mime = $d['signed_mime']; $dl = ($d['contract_no'] ?: 'contract') . '-signed';
  } else fail('not_found', 404);
  need(cregCanOpen($u, $kind, $ref));
  if (!$file) fail('no_file', 404);
  $path = realpath(POS_ROOT . '/' . $file);
  if (!$path || !str_starts_with($path, realpath(POS_ROOT . '/data/uploads'))) fail('not_found', 404);
  cEvent($kind, $ref, 'file_opened', $src . ':' . $id);
  audit('contract_file_opened', cKey($kind, $ref), ['file' => $src . ':' . $id] + (isLawyer($u) ? ['by' => 'lawyer'] : []));
  $inline = empty($_GET['download']);
  // shown inside the app's own preview frame: allow framing by this site only, and never run anything
  header_remove('X-Frame-Options'); header('X-Frame-Options: SAMEORIGIN');
  header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'" . (str_starts_with((string) $mime, 'image/') ? '; sandbox' : ''));
  header('Content-Type: ' . $mime);
  header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $dl) . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
  header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
  header('Content-Length: ' . filesize($path));
  readfile($path);
}
/** The file cabinet: every file the reader may open, in folders (Employees by person, Clients by client, Suppliers, Leases, Partners, Government, Other). */
function a_cregFiles(): array {
  $u = requireUser(); need(can($u, 'contracts.view') || isLawyer($u));
  $folder = ['supplier' => 'suppliers', 'lease' => 'leases', 'partner' => 'partners', 'government' => 'government', 'nda' => 'other', 'insurance' => 'other', 'other' => 'other'];
  $ret = (int) cset('retention_years'); $cut = date('Y-m-d', strtotime("-$ret years"));
  $out = [];
  foreach (cregRows($u) as $r) {
    $files = contractFileList($r['kind'], $r['ref']);
    $retain = false;
    if ($r['kind'] === 'employee') { $la = (string) val('SELECT left_at FROM employees WHERE id = ?', [$r['ref']]); $retain = $la !== '' && $la < $cut; }
    if ($r['kind'] === 'outside') $retain = in_array($r['status'], ['ended', 'terminated'], true) && $r['end'] && $r['end'] < $cut;
    foreach ($files as $f) $out[] = ['folder' => $r['kind'] === 'employee' ? 'employees' : ($r['kind'] === 'deal' ? 'clients' : $folder[$r['type']] ?? 'other'), 'sub' => $r['party'],
      'key' => $r['key'], 'contract' => $r['title'], 'number' => $r['number'], 'src' => $f['src'], 'id' => $f['id'], 'version' => $f['version'], 'page' => $f['page'], 'doc_type' => $f['doc_type'],
      'mime' => $f['mime'], 'name' => $f['name'], 'by_name' => $f['by_name'], 'uploaded_at' => $f['uploaded_at'], 'expires_on' => $f['expires_on'] ?? null, 'retention_review' => $retain];
  }
  return ['files' => $out, 'retention_years' => $ret];
}
/** CEO settings for contracts: how long files are kept, and when issuing an employee contract needs the CEO's approval. */
function a_cregSettings(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  $s = setting('contracts') ?: contractsDefaults();
  $s['retention_years'] = max(1, min(50, (int) arg('retention_years', $s['retention_years'])));
  $m = str('issue_approval', 12); if (in_array($m, ['always', 'limit', 'off'], true)) $s['issue_approval'] = $m;
  $s['approval_salary_limit'] = max(0, (float) arg('approval_salary_limit', $s['approval_salary_limit']));
  setSetting('contracts', $s); audit('contract_settings', 'contracts', $s);
  return ['settings' => $s];
}

/* ================= comments (lawyer review notes) ================= */
function legalCommentList(string $target, int $id): array {
  return all('SELECT c.id, c.version, c.body, c.at, ' . nmSql('e') . ' AS author, e.role FROM legal_comments c LEFT JOIN employees e ON e.id = c.author_id WHERE c.target = ? AND c.target_id = ? ORDER BY c.id', [$target, $id]);
}
function legalCanComment(array $u, string $target, int $id): bool {
  return match ($target) {
    'policy' => policyEditor($u) || can($u, 'policies.review'),
    'template' => ctplSees($u),
    'employee', 'deal', 'outside' => cregSees($u, $target) || ($target === 'outside' && cregCanOpen($u, $target, $id)),
    default => false,
  };
}
function a_legalComments(): array {
  $u = requireUser(); $target = str('target', 12); $id = (int) arg('id');
  need(legalCanComment($u, $target, $id));
  return ['comments' => legalCommentList($target, $id)];
}
function a_legalComment(): array {
  $u = requireUser(); $target = str('target', 12); $id = (int) arg('id');
  need(legalCanComment($u, $target, $id));
  $body = mb_substr(trim((string) arg('body', '')), 0, 4000); if ($body === '') fail('missing_text');
  if ($target === 'policy') policyRow($id);
  if ($target === 'template' && !val('SELECT COUNT(*) FROM contract_templates WHERE id = ?', [$id])) fail('not_found', 404);
  if ($target === 'outside' && !val('SELECT COUNT(*) FROM outside_contracts WHERE id = ?', [$id])) fail('not_found', 404);
  $ver = $target === 'template' ? (int) val('SELECT MAX(version) FROM contract_template_versions WHERE template_id = ?', [$id]) : ($target === 'policy' ? (int) val('SELECT version FROM policies WHERE id = ?', [$id]) : null);
  insert('legal_comments', ['target' => $target, 'target_id' => $id, 'version' => $ver, 'body' => $body, 'author_id' => $u['id'], 'at' => now()]);
  audit('legal_comment', $target . ':' . $id);
  if (in_array($target, ['employee', 'deal', 'outside'], true)) cEvent($target, $id, 'comment');
  if ($target === 'policy') policyEvent($id, 'comment', mb_substr($body, 0, 300));
  $link = $target === 'policy' ? '#/policies/' . $id : ($target === 'template' ? '#/ctemplates/' . $id : '#/register/' . $target . ':' . $id);
  $who = array_unique(array_merge(hrIds(), isLawyer($u) ? [] : array_map('intval', array_column(all("SELECT id FROM employees WHERE role = 'legal' AND status != 'left'"), 'id'))));
  foreach ($who as $w) if ($w !== (int) $u['id']) notify($w, tx('A new review comment from ' . nameEn($u), 'ملاحظة مراجعة جديدة من ' . nameAr($u)), mb_substr($body, 0, 140), $link);
  return ['comments' => legalCommentList($target, $id)];
}

/* ================= the template library ================= */
function ctplSees(array $u): bool { return can($u, 'docs.issue') || isLawyer($u) || $u['role'] === 'ceo'; }
function ctplEdits(array $u): bool { return can($u, 'docs.issue') && !isLawyer($u); }
function ctplVersionLabel(int $vid): ?array {
  $v = one('SELECT v.id, v.version, v.status, t.id AS template_id, t.name, t.name_ar FROM contract_template_versions v JOIN contract_templates t ON t.id = v.template_id WHERE v.id = ?', [$vid]);
  return $v ? ['id' => (int) $v['id'], 'version' => (int) $v['version'], 'status' => $v['status'], 'template_id' => (int) $v['template_id'], 'name' => tx((string) $v['name'], (string) ($v['name_ar'] ?: $v['name']))] : null;
}
function ctplAudience($raw): array {
  $a = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
  $o = [];
  foreach (['departments', 'jobs', 'grades', 'people', 'schedules', 'employment'] as $k) $o[$k] = array_values(array_unique(array_filter(array_map('strval', (array) ($a[$k] ?? [])), 'strlen')));
  $o['on_call'] = !empty($a['on_call']); $o['field'] = !empty($a['field']); $o['managers'] = !empty($a['managers']);
  return $o;
}
function ctplRow(int $id): array { $t = one('SELECT * FROM contract_templates WHERE id = ?', [$id]); if (!$t) fail('not_found', 404); return $t; }
function ctplCard(array $t): array {
  $latest = one('SELECT id, version, status, saved_at, legal_ok_at FROM contract_template_versions WHERE template_id = ? ORDER BY version DESC LIMIT 1', [$t['id']]);
  return ['id' => (int) $t['id'], 'tkey' => $t['tkey'], 'ctype' => $t['ctype'], 'name' => $t['name'], 'name_ar' => $t['name_ar'], 'about' => $t['about'], 'about_ar' => $t['about_ar'],
    'audience' => ctplAudience($t['audience']), 'approved_version' => $t['approved_version'] ? (int) $t['approved_version'] : null, 'retired' => (int) $t['retired'],
    'latest' => $latest ? ['id' => (int) $latest['id'], 'version' => (int) $latest['version'], 'status' => $latest['status'], 'saved_at' => $latest['saved_at'], 'legal_ok' => (bool) $latest['legal_ok_at']] : null,
    'linked' => (bool) $t['doc_template_id'], 'comments' => (int) val("SELECT COUNT(*) FROM legal_comments WHERE target = 'template' AND target_id = ?", [$t['id']])];
}
function a_ctpl(): array {
  $u = requireUser(); need(ctplSees($u));
  return ['templates' => array_map('ctplCard', all('SELECT * FROM contract_templates ORDER BY retired, ctype, id')), 'types' => CTPL_TYPES,
    'can_edit' => ctplEdits($u), 'can_approve' => $u['role'] === 'ceo', 'is_lawyer' => isLawyer($u),
    'departments' => all('SELECT id, name, name_ar FROM departments ORDER BY name'), 'jobs' => array_map(fn($j) => ['key' => $j['key'], 'title' => $j['title'], 'title_ar' => $j['title_ar']], setting('job_titles') ?? []),
    'grades' => array_column(setting('levels') ?? [], 'code'),
    'people' => ctplEdits($u) ? all("SELECT id, code, name, name_ar, status FROM employees WHERE status != 'left' AND role != 'legal' ORDER BY code") : []];
}
function a_ctplGet(): array {
  $u = requireUser(); need(ctplSees($u));
  $t = ctplRow((int) arg('id'));
  $vs = all('SELECT v.*, ' . nmSql('a') . ' AS by_name, ' . nmSql('b') . ' AS approved_name, ' . nmSql('c') . ' AS legal_name FROM contract_template_versions v LEFT JOIN employees a ON a.id = v.saved_by
    LEFT JOIN employees b ON b.id = v.approved_by LEFT JOIN employees c ON c.id = v.legal_ok_by WHERE v.template_id = ? ORDER BY v.version DESC', [$t['id']]);
  audit('contract_template_viewed', (string) $t['tkey'], isLawyer($u) ? ['by' => 'lawyer'] : null);
  return ['template' => ctplCard($t), 'versions' => $vs, 'comments' => legalCommentList('template', (int) $t['id']), 'placeholders' => ctplPlaceholders(),
    'can_edit' => ctplEdits($u), 'can_approve' => $u['role'] === 'ceo', 'is_lawyer' => isLawyer($u),
    'used' => (int) val('SELECT COUNT(*) FROM documents WHERE template_version_id IN (SELECT id FROM contract_template_versions WHERE template_id = ?)', [$t['id']])];
}
function ctplPlaceholders(): array {
  return array_values(array_unique(array_merge(templatePlaceholders(), ['contract_start', 'grade', 'grade_title', 'work_pattern', 'work_pattern_ar', 'weekly_hours', 'rest_days', 'rest_days_ar', 'site_name', 'manager_name', 'manager_name_ar',
    'annual_leave_days', 'notice_days', 'overtime_rate', 'overtime_rate_night', 'pay_day', 'pay_day_ar', 'transport_allowance', 'phone_allowance', 'meal_allowance', 'other_allowance', 'gross', 'insurance_deduction',
    'tax_estimate', 'net_estimate', 'insurance_no', 'insurance_date', 'on_call_day', 'on_call_day_ar', 'end_date', 'retention_years',
    'pay_table', 'overtime_clause', 'kpi_annex', 'commission_annex', 'custody_list', 'policies_list', 'papers_list', 'price_annex', 'client_name', 'party_name', 'start_date', 'offer_expires', 'offer_notes'])));
}
/** Save the text: a new template, or a new draft version (an approved version is never changed; a new one waits for the CEO again). */
function a_ctplSave(): array {
  $u = requireUser(); need(ctplEdits($u));
  $id = (int) arg('id', 0); $old = $id ? ctplRow($id) : null;
  $type = str('ctype', 20); if (!in_array($type, CTPL_TYPES, true)) fail('bad_type');
  $meta = ['ctype' => $type, 'name' => str('name', 200), 'name_ar' => str('name_ar', 200), 'about' => str('about', 500), 'about_ar' => str('about_ar', 500),
    'audience' => json_encode(ctplAudience((array) arg('audience', [])), JSON_UNESCAPED_UNICODE), 'updated_at' => now()];
  if ($meta['name'] === '' && $meta['name_ar'] === '') fail('missing_name');
  $body = templateClean((string) arg('body', '')); $bodyEn = templateClean((string) arg('body_en', ''));
  if (trim(strip_tags($body . $bodyEn)) === '') fail('missing_body');
  if ($old) update('contract_templates', $id, $meta);
  else $id = insert('contract_templates', $meta + ['tkey' => 'ct_' . bin2hex(random_bytes(4)), 'created_by' => $u['id'], 'created_at' => now()]);
  $last = one('SELECT * FROM contract_template_versions WHERE template_id = ? ORDER BY version DESC LIMIT 1', [$id]);
  $same = $last && $last['body'] === $body && (string) $last['body_en'] === $bodyEn && $last['title'] === $meta['name'] && $last['title_ar'] === $meta['name_ar'];
  if ($last && $last['status'] === 'draft') { // keep editing the same draft
    update('contract_template_versions', (int) $last['id'], ['title' => $meta['name'], 'title_ar' => $meta['name_ar'], 'body' => $body, 'body_en' => $bodyEn, 'note' => str('note', 300), 'saved_by' => $u['id'], 'saved_at' => now()]);
    $ver = (int) $last['version'];
  } elseif ($same) $ver = (int) $last['version'];
  else {
    $ver = (int) ($last['version'] ?? 0) + 1;
    insert('contract_template_versions', ['template_id' => $id, 'version' => $ver, 'title' => $meta['name'], 'title_ar' => $meta['name_ar'], 'body' => $body, 'body_en' => $bodyEn, 'status' => 'draft',
      'note' => str('note', 300), 'saved_by' => $u['id'], 'saved_at' => now()]);
  }
  audit('contract_template_saved', $meta['name'] ?: $meta['name_ar'], ['template' => $id, 'version' => $ver]);
  return ['id' => $id, 'version' => $ver];
}
/** Move a version: send to the lawyer, the lawyer's "reviewed", CEO approval (only the CEO), retire, back to draft. */
function a_ctplStatus(): array {
  $u = requireUser(); need(ctplSees($u));
  $v = one('SELECT * FROM contract_template_versions WHERE id = ?', [(int) arg('version_id')]); if (!$v) fail('not_found', 404);
  $t = ctplRow((int) $v['template_id']); $act = str('action', 20); $name = $t['name'] ?: $t['name_ar'];
  if ($act === 'send_review') {
    need(ctplEdits($u)); need($v['status'] === 'draft', 'wrong_status', 409);
    update('contract_template_versions', (int) $v['id'], ['status' => 'in_review', 'sent_by' => $u['id'], 'sent_at' => now()]);
    $lawyers = array_map('intval', array_column(all("SELECT id FROM employees WHERE role = 'legal' AND status != 'left'"), 'id'));
    foreach ($lawyers ?: array_map('intval', array_column(all("SELECT id FROM employees WHERE role = 'ceo' AND status != 'left'"), 'id')) as $w) if ($w !== (int) $u['id'])
      notify($w, tx('A contract template to review: ' . $name, 'قالب عقد محتاج مراجعتك: ' . ($t['name_ar'] ?: $name)), tx('Version ' . $v['version'], 'نسخة ' . $v['version']), '#/ctemplates/' . $t['id']);
  } elseif ($act === 'legal_ok') {
    need(isLawyer($u)); need($v['status'] === 'in_review', 'wrong_status', 409);
    update('contract_template_versions', (int) $v['id'], ['legal_ok_by' => $u['id'], 'legal_ok_at' => now()]);
    foreach (hrIds() as $w) notify($w, tx('The lawyer reviewed a contract template: ' . $name, 'المحامي راجع قالب عقد: ' . ($t['name_ar'] ?: $name)), tx('Version ' . $v['version'] . ' is ready for the CEO to approve.', 'نسخة ' . $v['version'] . ' جاهزة لموافقة الرئيس التنفيذي.'), '#/ctemplates/' . $t['id']);
  } elseif ($act === 'approve') {
    need($u['role'] === 'ceo', 'ceo_only'); need(in_array($v['status'], ['draft', 'in_review'], true), 'wrong_status', 409);
    ctplApproveVersion($t, $v, (int) $u['id']);
  } elseif ($act === 'retire') {
    need(ctplEdits($u)); need($v['status'] !== 'retired', 'wrong_status', 409);
    update('contract_template_versions', (int) $v['id'], ['status' => 'retired', 'retired_at' => now()]);
    if ((int) $t['approved_version'] === (int) $v['version']) update('contract_templates', (int) $t['id'], ['approved_version' => null]);
  } elseif ($act === 'draft') {
    need(ctplEdits($u)); need($v['status'] === 'in_review', 'wrong_status', 409);
    update('contract_template_versions', (int) $v['id'], ['status' => 'draft']);
  } elseif ($act === 'retire_template' || $act === 'restore_template') {
    need(ctplEdits($u)); update('contract_templates', (int) $t['id'], ['retired' => $act === 'retire_template' ? 1 : 0]);
  } else fail('bad_decision');
  audit('contract_template_' . $act, (string) $t['tkey'], ['version' => (int) $v['version']]);
  return ['done' => $act];
}
function ctplApproveVersion(array $t, array $v, ?int $by): void {
  q("UPDATE contract_template_versions SET status = 'retired', retired_at = ? WHERE template_id = ? AND status = 'approved' AND id != ?", [now(), $t['id'], $v['id']]);
  update('contract_template_versions', (int) $v['id'], ['status' => 'approved', 'approved_by' => $by, 'approved_at' => now()]);
  update('contract_templates', (int) $t['id'], ['approved_version' => (int) $v['version'], 'updated_at' => now()]);
  // a template that came from the older document templates (renewal, contract change) keeps that one in step, so those flows print the approved text
  if ($t['doc_template_id']) update('doc_templates', (int) $t['doc_template_id'], ['title' => $v['title'], 'title_ar' => $v['title_ar'], 'body' => $v['body'], 'body_en' => $v['body_en']]);
}
function ctplApproved(array $t): ?array { return $t['approved_version'] ? one("SELECT * FROM contract_template_versions WHERE template_id = ? AND version = ? AND status = 'approved'", [$t['id'], $t['approved_version']]) : null; }

/** Rank the approved employee templates for one person: named person, job title, department, grade, employment type, work pattern. */
function ctplRank(array $e): array {
  $out = [];
  $job = jobTitle($e['job_key'] ?? null);
  $emp = match ((string) ($e['contract_type'] ?? 'full_time')) { 'part_time' => 'part_time', 'temporary' => 'fixed_term', default => !empty($e['contract_end']) ? 'fixed_term' : 'full_time' };
  $mgr = isManager($e) || gradeRank($e['level'] ?? null) >= 5;
  foreach (all("SELECT * FROM contract_templates WHERE retired = 0 AND approved_version IS NOT NULL AND ctype IN ('" . implode("','", CTPL_EMPLOYEE_TYPES) . "')") as $t) {
    $a = ctplAudience($t['audience']); $s = 1; $why = [];
    if ($a['people'] && !in_array((string) $e['id'], $a['people'], true)) continue;
    if ($a['people']) { $s += 100; $why[] = tx('made for this person', 'معمول للشخص ده'); }
    $hit = function (string $k, $val, int $pts, int $miss, string $en, string $ar) use ($a, &$s, &$why) {
      if (!$a[$k]) return;
      if (in_array((string) $val, $a[$k], true)) { $s += $pts; $why[] = tx($en, $ar); } else $s -= $miss;
    };
    $hit('jobs', $e['job_key'] ?? '', 30, 25, 'job title', 'المسمى الوظيفي');
    $hit('departments', $e['department_id'] ?? '', 20, 15, 'department', 'القسم');
    $hit('grades', $e['level'] ?? '', 10, 8, 'grade', 'الدرجة');
    $hit('employment', $emp, 25, 30, 'employment type', 'نوع التعاقد');
    $hit('schedules', scheduleKey($e), 12, 10, 'work pattern', 'نظام العمل');
    if ($a['on_call']) { if (!empty($e['on_call']) || !empty($job['on_call'])) { $s += 15; $why[] = tx('on call Saturday', 'تحت الطلب يوم السبت'); } else $s -= 15; }
    if ($a['field']) { if (!empty($e['field_work']) || scheduleKey($e) === 'ground') { $s += 10; $why[] = tx('field work', 'شغل ميداني'); } else $s -= 10; }
    if ($a['managers']) { if ($mgr) { $s += 18; $why[] = tx('leads a team', 'بيقود فريق'); } else $s -= 18; }
    $out[] = ['id' => (int) $t['id'], 'name' => $t['name'], 'name_ar' => $t['name_ar'], 'ctype' => $t['ctype'], 'version' => (int) $t['approved_version'], 'score' => $s, 'why' => $why];
  }
  usort($out, fn($x, $y) => $y['score'] <=> $x['score'] ?: $x['id'] <=> $y['id']);
  return $out;
}
/** What HR sees when making a contract: the ranked templates, the salary and KPIs from the person's file and pay plan. */
/**
 * Dates nobody has to type. Start: the hire date for a first contract, or the day after the current contract ends for a renewal
 * (today if that is already past). End, for fixed term, intern and freelance contracts: the start plus the term length in the
 * contracts settings, minus one day. Insurance registration date: the one on file, else the start date.
 */
function ctplAutoDates(array $e, ?string $ctype, array $in = []): array {
  $hasContract = (int) val("SELECT COUNT(*) FROM documents WHERE employee_id = ? AND tkey = 'employee_contract' AND status != 'cancelled'", [$e['id']]) > 0;
  $start = $e['hire_date'] ?: today();
  if ($hasContract && !empty($e['contract_end'])) { $start = date('Y-m-d', strtotime($e['contract_end'] . ' +1 day')); if ($start < today()) $start = today(); }
  $months = match ($ctype) { 'fixed_term' => (int) cset('term_months_fixed'), 'intern' => (int) cset('term_months_intern'), 'freelance' => (int) cset('term_months_freelance'), default => 0 };
  $end = $months > 0 ? date('Y-m-d', strtotime(addMonths($start, $months) . ' -1 day')) : null;
  return ['start' => $start, 'end_date' => !empty($in['end_date']) ? $in['end_date'] : $end,
    'insurance_date' => !empty($in['insurance_date']) ? $in['insurance_date'] : (($e['insurance_date'] ?? '') ?: $start)];
}
function ctplComplete(array $e, array $in, ?string $ctype): array {
  $d = ctplAutoDates($e, $ctype, $in);
  $in['end_date'] = in_array($ctype, ['fixed_term', 'intern', 'freelance'], true) ? $d['end_date'] : ($in['end_date'] ?? null);
  $in['insurance_date'] = $d['insurance_date']; $in['contract_start'] = $d['start'];
  return $in;
}
function a_ctplSuggest(): array {
  $u = requireUser(); need(ctplEdits($u));
  $e = employeeRow((int) arg('employee_id')); if ($e['role'] === 'legal') fail('bad_employee');
  $plan = employeePlan($e); $cat = function_exists('metricCatalogue') ? metricCatalogue() : [];
  $last = []; foreach (all('SELECT metric, target FROM kpi_values WHERE employee_id = ? AND target IS NOT NULL ORDER BY month', [$e['id']]) as $r) $last[$r['metric']] = $r['target'];
  $kpis = array_map(fn($k) => ['key' => $k['key'], 'weight' => $k['weight'], 'target' => (string) ($last[$k['key']] ?? ''), 'label' => $cat[$k['key']]['label'] ?? $k['key'], 'label_ar' => $cat[$k['key']]['label_ar'] ?? $k['key']], $plan['kpis']);
  $p = setting('payroll') ?: [];
  return ['templates' => ctplRank($e), 'person' => ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title'], 'contract_type' => $e['contract_type'],
      'contract_end' => $e['contract_end'], 'insurance_no' => $e['insurance_no'] ?? '', 'insurance_date' => $e['insurance_date'] ?? '',
      'overtime_eligible' => (int) ($e['overtime_eligible'] ?? 0), 'overtime_rate_day' => $e['overtime_rate_day'] ?? null, 'overtime_rate_night' => $e['overtime_rate_night'] ?? null],
    'pay' => ['basic' => (float) $e['basic'], 'allowances' => (float) $e['allowances']], 'kpis' => $kpis,
    'metrics' => array_values(array_map(fn($m) => ['key' => $m['key'], 'label' => $m['label'], 'label_ar' => $m['label_ar']], $cat)),
    'dates' => array_map(fn($ct) => ctplAutoDates($e, $ct), ['fixed_term' => 'fixed_term', 'intern' => 'intern', 'freelance' => 'freelance', 'other' => null]),
    'band' => ctplBand($e, (float) $e['basic'] + (float) $e['allowances']), 'ot_default' => ['day' => (float) ($p['ot_day'] ?? 1.35), 'night' => (float) ($p['ot_night'] ?? 1.7)]];
}
/** Is the pay inside the grade band? Bands live on the grade scale (Settings); empty bands are not checked. */
function ctplBand(array $e, float $gross): array {
  $g = gradeInfo($e['level'] ?? null);
  $min = $g['band_min'] ?? null; $max = $g['band_max'] ?? null;
  $out = ($min !== null && $min !== '' && $gross < (float) $min) || ($max !== null && $max !== '' && $gross > (float) $max);
  return ['grade' => $e['level'] ?? null, 'min' => $min, 'max' => $max, 'outside' => $out];
}

/* ---------- filling a contract ---------- */
function ctplEsc(string $s): string { return str_replace('{{', '{ {', htmlspecialchars($s, ENT_QUOTES, 'UTF-8')); }
/** The input HR typed (salary split, KPIs, overtime, insurance, end date), cleaned. Anything not typed comes from the person's file. */
function ctplInput(array $e): array {
  $n = fn(string $k) => max(0, round((float) str_replace(',', '', (string) arg($k, 0)), 2));
  $has = fn(string $k) => arg($k) !== null && arg($k) !== '';
  $rate = fn(string $k) => $has($k) ? max(1, min(5, round((float) arg($k), 3))) : null;
  $in = ['basic' => $has('basic') ? $n('basic') : (float) $e['basic'], 'transport' => $n('transport'), 'phone' => $n('phone'), 'meals' => $n('meals'),
    'other' => $has('other') ? $n('other') : null, 'insurance_no' => str('insurance_no', 40), 'insurance_date' => hpDate('insurance_date', false),
    'end_date' => hpDate('end_date', false), 'kpis' => [],
    'overtime' => $has('overtime_eligible') ? (int) (bool) arg('overtime_eligible') : (int) ($e['overtime_eligible'] ?? 0),
    'ot_day' => $has('ot_day') ? $rate('ot_day') : (isset($e['overtime_rate_day']) && $e['overtime_rate_day'] !== null && $e['overtime_rate_day'] !== '' ? (float) $e['overtime_rate_day'] : null),
    'ot_night' => $has('ot_night') ? $rate('ot_night') : (isset($e['overtime_rate_night']) && $e['overtime_rate_night'] !== null && $e['overtime_rate_night'] !== '' ? (float) $e['overtime_rate_night'] : null)];
  if ($in['other'] === null) $in['other'] = max(0, (float) $e['allowances'] - $in['transport'] - $in['phone'] - $in['meals']);
  $known = function_exists('metricCatalogue') ? metricCatalogue() : [];
  foreach ((array) arg('kpis', []) as $k) {
    $key = (string) ($k['key'] ?? ''); if (!isset($known[$key])) continue;
    $in['kpis'][] = ['key' => $key, 'weight' => max(0, min(100, (float) ($k['weight'] ?? 0))), 'target' => mb_substr(trim((string) ($k['target'] ?? '')), 0, 40)];
  }
  return $in;
}
function ctplFill(array $e, array $in, string $body, string $bodyEn): string {
  $in += ['basic' => (float) $e['basic'], 'transport' => 0.0, 'phone' => 0.0, 'meals' => 0.0, 'other' => (float) $e['allowances'], 'insurance_no' => '', 'insurance_date' => null, 'end_date' => null, 'kpis' => [], 'overtime' => 0, 'ot_day' => null, 'ot_night' => null];
  $p = setting('payroll') ?: [];
  $allow = $in['transport'] + $in['phone'] + $in['meals'] + $in['other']; $gross = $in['basic'] + $allow;
  $insWage = (float) ($e['insured_wage'] ?? 0) ?: min($gross, (float) ($p['ins_max_wage'] ?? 14500));
  $ins = round(min($insWage, (float) ($p['ins_max_wage'] ?? 14500)) * (float) ($p['ins_employee_rate'] ?? 0.11), 2);
  $tax = function_exists('egyptTax') && $p ? round(egyptTax(($gross - $ins) * 12, $p) / 12, 2) : 0.0;
  $sched = scheduleOf($e); $schedules = setting('schedules') ?? [];
  $wd = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']; $wdAr = ['الأحد', 'الاتنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
  $rest = $sched['weekend'] ?? [5, 6];
  $g = gradeInfo($e['level'] ?? null); $mgr = $e['manager_id'] ? one('SELECT name, name_ar FROM employees WHERE id = ?', [$e['manager_id']]) : null;
  $site = !empty($e['site_id']) ? one('SELECT name FROM sites WHERE id = ?', [$e['site_id']]) : null;
  $oc = setting('on_call') ?: ['day' => 6];
  $lv = setting('leave') ?: []; $years = $e['hire_date'] ? (int) floor(daysBetween($e['hire_date'], today()) / 365) : 0;
  $notice = (int) (hp('settlement')['notice_days'] ?? 60);
  $otDay = $in['ot_day'] ?? (float) ($p['ot_day'] ?? 1.35); $otNight = $in['ot_night'] ?? (float) ($p['ot_night'] ?? 1.7);
  $extra = ['grade' => (string) ($e['level'] ?? ''), 'grade_title' => (string) ($g['title'] ?? ''), 'work_pattern' => (string) ($schedules[$sched['key']]['label'] ?? $sched['key']),
    'work_pattern_ar' => (string) ($schedules[$sched['key']]['label_ar'] ?? $sched['key']), 'weekly_hours' => (string) ($sched['weekly_hours'] ?? 40),
    'rest_days' => implode(' and ', array_map(fn($d) => $wd[$d], $rest)), 'rest_days_ar' => implode(' و', array_map(fn($d) => $wdAr[$d], $rest)),
    'site_name' => (string) ($site['name'] ?? ''), 'manager_name' => $mgr ? nameEn($mgr) : '', 'manager_name_ar' => $mgr ? nameAr($mgr) : '',
    'annual_leave_days' => (string) ($years >= (int) ($lv['senior_years'] ?? 10) ? ($lv['senior_days'] ?? 30) : ($lv['annual_days'] ?? 21)), 'notice_days' => (string) $notice,
    'overtime_rate' => (string) $otDay, 'overtime_rate_night' => (string) $otNight, 'pay_day' => (string) cset('pay_day'), 'pay_day_ar' => (string) cset('pay_day_ar'),
    'basic' => money($in['basic']), 'allowances' => money($allow), 'total' => money($gross), 'transport_allowance' => money($in['transport']), 'phone_allowance' => money($in['phone']),
    'meal_allowance' => money($in['meals']), 'other_allowance' => money($in['other']), 'gross' => money($gross), 'insurance_deduction' => money($ins), 'tax_estimate' => money($tax),
    'net_estimate' => money($gross - $ins - $tax), 'insured_wage' => money($insWage), 'insurance_no' => (string) ($in['insurance_no'] ?: ($e['insurance_no'] ?? '')),
    'insurance_date' => (string) ($in['insurance_date'] ?: ($e['insurance_date'] ?? '')), 'on_call_day' => $wd[(int) ($oc['day'] ?? 6)], 'on_call_day_ar' => $wdAr[(int) ($oc['day'] ?? 6)],
    'end_date' => (string) ($in['end_date'] ?: ($e['contract_end'] ?? '')), 'contract_end' => (string) ($in['end_date'] ?: ($e['contract_end'] ?? '')), 'retention_years' => (string) cset('retention_years'),
    'contract_start' => (string) ($in['contract_start'] ?? ($e['hire_date'] ?? ''))];
  $raw = ctplRawBlocks($e, $in, $extra);
  $vars = docVars($e, $extra);
  unset($vars['number']);
  $fill = function (string $b) use ($raw, $vars) {
    foreach ($raw as $k => $html) $b = preg_replace('/\{\{\s*' . $k . '\s*\}\}/', str_replace(['\\', '$'], ['\\\\', '\\$'], $html), $b);
    $b = str_replace('{{number}}', '%%NUMBER%%', preg_replace('/\{\{\s*number\s*\}\}/', '{{number}}', $b));
    return renderTemplate($b, $vars);
  };
  $html = $fill($body);
  if (trim($bodyEn) !== '') $html .= '<hr class="lang-split"><div dir="ltr" lang="en">' . $fill($bodyEn) . '</div>';
  return $html;
}
/** Blocks made from the person's data: pay table, overtime, KPI annex, commission annex, custody, policies agreed, joining papers. Every value is escaped. */
function ctplRawBlocks(array $e, array $in, array $x): array {
  $row = fn(string $a, string $b, string $v) => '<tr><th>' . ctplEsc($a) . ' / ' . ctplEsc($b) . '</th><td>' . ctplEsc($v) . '</td></tr>';
  $pay = '<table class="kv">' . $row('الأجر الأساسي', 'Basic salary', $x['basic'] . ' EGP') . $row('بدل انتقال', 'Transport allowance', $x['transport_allowance'] . ' EGP')
    . $row('بدل موبايل', 'Phone allowance', $x['phone_allowance'] . ' EGP') . $row('بدل وجبات', 'Meal allowance', $x['meal_allowance'] . ' EGP') . $row('بدلات أخرى', 'Other allowances', $x['other_allowance'] . ' EGP')
    . $row('الإجمالي', 'Gross', $x['gross'] . ' EGP') . $row('الأجر التأميني', 'Insured salary', $x['insured_wage'] . ' EGP') . $row('حصة العامل في التأمينات (تقديري)', 'Employee social insurance (estimate)', $x['insurance_deduction'] . ' EGP')
    . $row('ضريبة كسب العمل (تقديري)', 'Income tax (estimate)', $x['tax_estimate'] . ' EGP') . $row('الصافي التقديري', 'Estimated net', $x['net_estimate'] . ' EGP')
    . $row('ميعاد وطريقة الصرف', 'Pay day and method', $x['pay_day_ar'] . ' / ' . $x['pay_day'] . ' · تحويل بنكي / bank transfer') . '</table>'
    . '<p class="lawyer-note">[التأمينات والضريبة تقديرية وبتتحسب في كل مسير مرتبات. للمراجعة القانونية / Insurance and tax are estimates worked out in each payroll. Lawyer to review.]</p>';
  $ot = !empty($in['overtime'])
    ? '<p>' . ctplEsc('الطرف الثاني مستحق لأجر الساعات الإضافية المعتمدة: ' . $x['overtime_rate'] . ' من أجر الساعة نهارا و' . $x['overtime_rate_night'] . ' ليلا، بحد أقصى ما يسمح به القانون.') . '<br>'
      . ctplEsc('The employee is paid for approved overtime at ' . $x['overtime_rate'] . ' times the hourly rate by day and ' . $x['overtime_rate_night'] . ' times by night, within the legal maximum.') . '</p>'
      . '<p class="lawyer-note">[الحد الأقصى للساعات الإضافية والنسب للمراجعة القانونية / Overtime limits and rates for the lawyer to review.]</p>'
    : '<p>' . ctplEsc('وظيفة الطرف الثاني لا تستحق أجر ساعات إضافية، والأجر المتفق عليه يشمل طبيعة العمل. / This role is not paid overtime; the agreed pay covers the nature of the work.') . '</p><p class="lawyer-note">[للمراجعة القانونية / Lawyer to review.]</p>';
  $cat = function_exists('metricCatalogue') ? metricCatalogue() : [];
  $plan = employeePlan($e); $bonus = (float) ($plan['bonus_pct'] ?? 0);
  $kpi = '';
  if ($in['kpis']) {
    $kpi = '<h3>ملحق مؤشرات الأداء / KPI annex</h3><table class="kv"><tr><th>المؤشر / KPI</th><th>المستهدف / Target</th><th>الوزن / Weight</th><th>طريقة القياس / How it is measured</th></tr>';
    foreach ($in['kpis'] as $k) { $m = $cat[$k['key']] ?? []; $kpi .= '<tr><td>' . ctplEsc(($m['label_ar'] ?? $k['key']) . ' / ' . ($m['label'] ?? $k['key'])) . '</td><td>' . ctplEsc($k['target'] !== '' ? $k['target'] . ' ' . ($m['unit'] ?? '') : 'يحدد شهريا / set monthly') . '</td><td>' . ctplEsc((string) $k['weight'] . '%') . '</td><td>' . ctplEsc(($m['how_ar'] ?? '') . ' / ' . ($m['how'] ?? '')) . '</td></tr>'; }
    $b = setting('bonus') ?: ['gate' => 0.8, 'kpi_cap' => 1.2];
    $kpi .= '</table><p>' . ctplEsc('مكافأة الأداء: حتى ' . round($bonus * 100) . '% من الأجر الأساسي × نتيجة المؤشرات الموزونة، ولا تصرف تحت ' . round($b['gate'] * 100) . '%، وكل مؤشر يحسب حتى ' . round($b['kpi_cap'] * 100) . '%.') . '<br>'
      . ctplEsc('Performance bonus: up to ' . round($bonus * 100) . '% of basic × the weighted KPI score; nothing below ' . round($b['gate'] * 100) . '%; each KPI counts up to ' . round($b['kpi_cap'] * 100) . '%.') . '</p>';
  }
  $c = $plan['commission'] ?? []; $claw = function_exists('clawbackMonths') ? clawbackMonths() : 0;
  $com = '';
  if ((float) ($c['new_rate'] ?? 0) > 0 || (float) ($c['portfolio_rate'] ?? 0) > 0) {
    $com = '<h3>ملحق العمولة (سنوي) / Commission annex (yearly)</h3><p>' . ctplEsc('عمولة ' . round($c['new_rate'] * 100, 2) . '% من إيراد التاجر في أول ' . $c['new_months'] . ' شهور شحن، ثم ' . round($c['portfolio_rate'] * 100, 2) . '% طول ما الحساب معاك. ')
      . ctplEsc($claw ? 'لو التاجر وقف أو مدفعش، العمولة المصروفة عليه في آخر ' . $claw . ' شهور بتتخصم.' : 'استرجاع العمولة مقفول حاليا بقرار الرئيس التنفيذي، ولو اتفتح بيتطبق على العمولة اللي بعده بس.') . '<br>'
      . ctplEsc('Commission of ' . round($c['new_rate'] * 100, 2) . '% of the merchant\'s revenue for the first ' . $c['new_months'] . ' shipping months, then ' . round($c['portfolio_rate'] * 100, 2) . '% while you look after the account. ')
      . ctplEsc($claw ? 'If the merchant leaves or does not pay, commission paid on it in the last ' . $claw . ' months is taken back.' : 'Commission clawback is off for now by CEO decision; if switched on it applies only to commission paid after that.')
      . '</p><p>' . ctplEsc('الملحق ده بيتجدد كل سنة ويقدر يتغير من غير عقد جديد بإخطار مكتوب. / This annex is renewed every year and may change by written notice without a new contract.') . '</p>';
  }
  $cust = all('SELECT a.type, a.tag, a.name, a.value FROM asset_custody c JOIN assets a ON a.id = c.asset_id WHERE c.employee_id = ? AND c.back_on IS NULL', [$e['id']]);
  $custody = $cust ? '<ul>' . implode('', array_map(fn($a) => '<li>' . ctplEsc(trim($a['name'] . ' ' . $a['tag']) . ' (' . money((float) $a['value']) . ' EGP)') . '</li>', $cust)) . '</ul>'
    : '<p>' . ctplEsc('لا توجد عهدة مسجلة وقت التوقيع. أي عهدة لاحقة بتتسجل في سجل العهد. / No company property recorded at signing; anything later is recorded in the custody register.') . '</p>';
  $pols = all('SELECT p.title, p.title_ar, MAX(a.version) AS version, MAX(a.acked_at) AS acked_at FROM policy_acks a JOIN policies p ON p.id = a.policy_id WHERE a.employee_id = ? GROUP BY p.id, p.title, p.title_ar ORDER BY p.id', [$e['id']]);
  $policies = ($pols ? '<ul>' . implode('', array_map(fn($p) => '<li>' . ctplEsc(($p['title_ar'] ?: $p['title']) . ' / ' . ($p['title'] ?: $p['title_ar']) . ' · v' . $p['version'] . ' · ' . substr((string) $p['acked_at'], 0, 10)) . '</li>', $pols)) . '</ul>' : '')
    . '<p>' . ctplEsc('السياسات المنشورة على People of Shiply اللي يوافق عليها الموظف بتعتبر جزء من العقد. / The policies published on People of Shiply that the employee agrees to form part of this contract.') . '</p>';
  $papers = '';
  if (function_exists('papersOf')) $papers = '<ul>' . implode('', array_map(fn($p) => '<li>' . ctplEsc($p['label_ar'] . ' / ' . $p['label'] . ' · ' . ($p['scan'] === 'accepted' ? 'اتسلمت / received' : 'مطلوبة / required')) . '</li>', papersOf($e))) . '</ul>';
  return ['pay_table' => $pay, 'overtime_clause' => $ot, 'kpi_annex' => $kpi, 'commission_annex' => $com, 'custody_list' => $custody, 'policies_list' => $policies, 'papers_list' => $papers];
}
/** Live preview before issuing. Nothing is saved. */
function a_ctplPreview(): array {
  $u = requireUser(); need(ctplEdits($u));
  $e = employeeRow((int) arg('employee_id')); if ($e['role'] === 'legal') fail('bad_employee');
  $t = ctplRow((int) arg('template_id')); $v = ctplApproved($t) ?: one('SELECT * FROM contract_template_versions WHERE template_id = ? ORDER BY version DESC LIMIT 1', [$t['id']]);
  if (!$v) fail('not_found', 404);
  $in = ctplComplete($e, ctplInput($e), $t['ctype']);
  return ['html' => str_replace('%%NUMBER%%', 'EMP-' . date('Y') . '-…', ctplFill($e, $in, (string) $v['body'], (string) $v['body_en'])), 'band' => ctplBand($e, $in['basic'] + $in['transport'] + $in['phone'] + $in['meals'] + $in['other']),
    'needs_approval' => ctplApprovalReason($u, $e, $in), 'approved' => $v['status'] === 'approved'];
}
/** Why this contract needs the CEO before it is issued, or null. */
function ctplApprovalReason(array $u, array $e, array $in): ?string {
  if ($u['role'] === 'ceo') return null;
  $gross = $in['basic'] + $in['transport'] + $in['phone'] + $in['meals'] + $in['other'];
  if (ctplBand($e, $gross)['outside']) return 'band';
  if (abs($gross - ((float) $e['basic'] + (float) $e['allowances'])) > 0.5) return 'pay_differs';
  $mode = cset('issue_approval');
  if ($mode === 'always') return 'always';
  if ($mode === 'limit' && (isManager($e) || gradeRank($e['level'] ?? null) >= 5 || ((float) cset('approval_salary_limit') > 0 && $gross > (float) cset('approval_salary_limit')))) return 'limit';
  return null;
}
/** Issue an employee contract from the library (or ask the CEO first). The issued contract records the template version and waits for its signed scan. */
function a_ctplIssue(): array {
  $u = requireUser(); need(ctplEdits($u));
  $e = employeeRow((int) arg('employee_id'));
  if ($e['role'] === 'legal' || $e['status'] === 'left') fail('bad_employee');
  if ((int) $e['id'] === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403);
  if ($e['role'] === 'ceo' && $u['role'] !== 'ceo') fail('ceo_only', 403);
  $t = ctplRow((int) arg('template_id')); if (!in_array($t['ctype'], CTPL_EMPLOYEE_TYPES, true)) fail('bad_type');
  $v = ctplApproved($t); if (!$v) fail('not_approved', 409);
  return ctplIssueOrAsk($u, $e, $t, $v, ctplComplete($e, ctplInput($e), $t['ctype']));
}
function ctplIssueOrAsk(array $u, array $e, array $t, array $v, array $in): array {
  if ($reason = ctplApprovalReason($u, $e, $in)) {
    $id = insert('contract_issues', ['employee_id' => $e['id'], 'template_id' => $t['id'], 'version_id' => $v['id'], 'data' => json_encode($in, JSON_UNESCAPED_UNICODE), 'reason' => $reason,
      'status' => 'pending', 'requested_by' => $u['id'], 'requested_at' => now()]);
    audit('contract_issue_requested', $e['code'], ['reason' => $reason, 'template' => $t['tkey']]);
    [$ren, $rar] = ctplReasonText($reason);
    notifyRole('ceo', tx('A contract to approve before it is issued: ' . nameEn($e), 'عقد محتاج موافقتك قبل ما يطلع: ' . nameAr($e)), tx($ren . ' · by ' . nameEn($u), $rar . ' · من ' . nameAr($u)), '#/register');
    return ['pending' => $id, 'reason' => $reason];
  }
  return ['document_id' => ctplIssueNow($e, $t, $v, $in, (int) $u['id'])];
}
function ctplReasonText(string $r): array {
  return match ($r) { 'band' => ['The pay is outside the grade band', 'المرتب برا حدود الدرجة'], 'pay_differs' => ['The pay differs from the person\'s file', 'المرتب مختلف عن ملف الموظف'],
    'limit' => ['A manager, or pay above the CEO limit', 'مدير، أو مرتب فوق الحد اللي حدده الرئيس التنفيذي'], default => ['Every contract is approved by the CEO before it is issued', 'كل عقد بيتوافق عليه من الرئيس التنفيذي قبل ما يطلع'] };
}
function ctplIssueNow(array $e, array $t, array $v, array $in, int $by, ?int $parentId = null): int {
  $number = nextDocNumber('EMP');
  $html = str_replace('%%NUMBER%%', htmlspecialchars($number, ENT_QUOTES), ctplFill($e, $in, (string) $v['body'], (string) $v['body_en']));
  $id = insert('documents', ['number' => $number, 'revision' => 1, 'tkey' => 'employee_contract', 'title' => $t['name_ar'] ?: $t['name'], 'employee_id' => $e['id'], 'body' => $html, 'status' => 'waiting',
    'issued_by' => $by, 'issued_at' => now(), 'template_version_id' => $v['id'], 'parent_id' => $parentId,
    'meta' => json_encode(['library' => ['template' => (int) $t['id'], 'version' => (int) $v['version']], 'input' => $in], JSON_UNESCAPED_UNICODE)]);
  $set = ['overtime_eligible' => (int) !empty($in['overtime']), 'overtime_rate_day' => $in['ot_day'] ?? null, 'overtime_rate_night' => $in['ot_night'] ?? null];
  if (($in['insurance_no'] ?? '') !== '') $set['insurance_no'] = $in['insurance_no'];
  if (!empty($in['insurance_date'])) $set['insurance_date'] = $in['insurance_date'];
  if (!empty($in['end_date']) && in_array($t['ctype'], ['fixed_term', 'intern', 'freelance'], true)) $set['contract_end'] = $in['end_date'];
  update('employees', (int) $e['id'], $set);
  cEvent('employee', (int) $e['id'], 'issued', $number . ' · ' . ($t['name'] ?: $t['name_ar']) . ' v' . $v['version']);
  audit('document_issued', $number, ['employee' => $e['code'], 'template' => $t['tkey'], 'version' => (int) $v['version'], 'overtime' => $set['overtime_eligible']]);
  notify((int) $e['id'], tx('A document is waiting for your signature: ' . ($t['name'] ?: $t['name_ar']), 'مستند في انتظار توقيعك: ' . ($t['name_ar'] ?: $t['name'])), $number, '#/documents/' . $id, 'sign');
  return $id;
}
function ctplPendingIssues(): array {
  return array_map(function ($r) { $r['reason_text'] = tx(...ctplReasonText((string) $r['reason'])); $r['data'] = json_decode((string) $r['data'], true); return $r; },
    all("SELECT i.id, i.employee_id, i.reason, i.requested_at, i.data, e.code, e.name, e.name_ar, t.name AS tname, t.name_ar AS tname_ar, " . nmSql('r') . " AS by_name
      FROM contract_issues i JOIN employees e ON e.id = i.employee_id LEFT JOIN contract_templates t ON t.id = i.template_id LEFT JOIN employees r ON r.id = i.requested_by WHERE i.status = 'pending' ORDER BY i.id"));
}
/** The CEO approves (the contract is issued) or sends back a contract HR prepared. */
function a_ctplDecide(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  $r = one("SELECT * FROM contract_issues WHERE id = ? AND status = 'pending'", [(int) arg('id')]); if (!$r) fail('not_found', 404);
  $note = str('note', 500);
  if (str('decision', 10) === 'approve') {
    $e = employeeRow((int) $r['employee_id']); $t = ctplRow((int) $r['template_id']);
    $v = one('SELECT * FROM contract_template_versions WHERE id = ?', [$r['version_id']]);
    if (!$v || $v['status'] !== 'approved') { $v = ctplApproved($t); if (!$v) fail('not_approved', 409); }
    $doc = ctplIssueNow($e, $t, $v, json_decode((string) $r['data'], true) ?: [], (int) $r['requested_by']);
    update('contract_issues', (int) $r['id'], ['status' => 'issued', 'decided_by' => $u['id'], 'decided_at' => now(), 'note' => $note, 'document_id' => $doc]);
    notify((int) $r['requested_by'], tx('The CEO approved the contract for ' . nameEn($e), 'الرئيس التنفيذي وافق على عقد ' . nameAr($e)), $note, '#/documents/' . $doc);
    audit('contract_issue_approved', $e['code']);
    return ['document_id' => $doc];
  }
  if ($note === '') fail('missing_note');
  update('contract_issues', (int) $r['id'], ['status' => 'rejected', 'decided_by' => $u['id'], 'decided_at' => now(), 'note' => $note]);
  notify((int) $r['requested_by'], tx('A contract was sent back by the CEO', 'الرئيس التنفيذي رجع عقد'), $note, '#/register');
  audit('contract_issue_rejected', (string) $r['employee_id']);
  return [];
}
/** Many new hires in one step: each gets the best template, the pay from their file and the KPIs from their plan. Each still waits for its own signed scan. */
function a_ctplBatch(): array {
  $u = requireUser(); need(ctplEdits($u));
  $ids = array_slice(array_values(array_unique(array_map('intval', (array) arg('employee_ids', [])))), 0, 60);
  if (!$ids) fail('no_people');
  $out = [];
  foreach ($ids as $id) {
    $e = one('SELECT * FROM employees WHERE id = ?', [$id]);
    if (!$e || $e['role'] === 'legal' || $e['status'] === 'left' || ((int) $e['id'] === (int) $u['id'] && $u['role'] !== 'ceo') || ($e['role'] === 'ceo' && $u['role'] !== 'ceo')) { $out[] = ['id' => $id, 'error' => 'bad_employee']; continue; }
    $rank = ctplRank($e); if (!$rank) { $out[] = ['id' => $id, 'code' => $e['code'], 'error' => 'no_template']; continue; }
    $t = ctplRow($rank[0]['id']); $v = ctplApproved($t);
    $plan = employeePlan($e); $last = [];
    foreach (all('SELECT metric, target FROM kpi_values WHERE employee_id = ? AND target IS NOT NULL ORDER BY month', [$e['id']]) as $r) $last[$r['metric']] = $r['target'];
    $in = ['basic' => (float) $e['basic'], 'transport' => 0.0, 'phone' => 0.0, 'meals' => 0.0, 'other' => (float) $e['allowances'], 'insurance_no' => '', 'insurance_date' => null, 'end_date' => null,
      'overtime' => (int) ($e['overtime_eligible'] ?? 0), 'ot_day' => null, 'ot_night' => null,
      'kpis' => array_map(fn($k) => ['key' => $k['key'], 'weight' => $k['weight'], 'target' => (string) ($last[$k['key']] ?? '')], $plan['kpis'])];
    $r = ctplIssueOrAsk($u, $e, $t, $v, ctplComplete($e, $in, $t['ctype']));
    $out[] = ['id' => $id, 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'template' => $t['name'], 'template_ar' => $t['name_ar']] + $r;
  }
  audit('contract_batch', 'contracts', ['count' => count($ids)]);
  return ['results' => $out];
}
/** A raise, promotion or transfer: a signed addendum linked to the original contract (the contract change letter; the CEO verifies it before pay changes). */
function a_cregAmend(): array {
  $u = requireUser(); need(can($u, 'docs.issue') && !isLawyer($u));
  $e = employeeRow((int) arg('employee_id'));
  if ($e['role'] === 'legal') fail('bad_employee');
  if ((int) $e['id'] === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403);
  if ($e['role'] === 'ceo' && $u['role'] !== 'ceo') fail('ceo_only', 403);
  $kind = str('kind', 12); if (!in_array($kind, ['raise', 'promotion', 'transfer'], true)) fail('bad_kind');
  $eff = hpDate('effective_date');
  $label = ['raise' => ['Raise', 'زيادة'], 'promotion' => ['Promotion', 'ترقية'], 'transfer' => ['Transfer', 'نقل']][$kind];
  $reason = str('reason', 300); if ($reason === '') fail('missing_reason');
  $parent = (int) val("SELECT id FROM documents WHERE employee_id = ? AND tkey = 'employee_contract' AND status != 'voided' ORDER BY id DESC LIMIT 1", [$e['id']]) ?: null;
  $has = fn(string $k) => arg($k) !== null && arg($k) !== '';
  $extra = ['effective_date' => $eff, 'new_title' => str('new_title', 120) ?: (string) $e['title'], 'new_basic' => $has('new_basic') ? money((float) arg('new_basic')) : money((float) $e['basic']),
    'new_allowances' => $has('new_allowances') ? money((float) arg('new_allowances')) : money((float) $e['allowances']),
    'change_reason' => $label[1] . ' / ' . $label[0] . ': ' . $reason . (str('new_place', 120) !== '' ? ' · ' . str('new_place', 120) : ''), 'amend_kind' => $kind, 'parent_id' => (string) ($parent ?? '')];
  $doc = issueDocument('contract_change', (int) $e['id'], $extra, null, (int) $u['id']);
  if ($parent) update('documents', $doc, ['parent_id' => $parent]);
  cEvent('employee', (int) $e['id'], 'addendum', $label[0] . ' · ' . val('SELECT number FROM documents WHERE id = ?', [$doc]));
  if ($u['role'] !== 'ceo') notifyRole('ceo', tx($label[0] . ' addendum for ' . nameEn($e), 'ملحق ' . $label[1] . ' لـ ' . nameAr($e)), tx('It takes effect once you verify the signed copy.', 'بيسري بعد ما تعتمد النسخة الموقعة.'), '#/documents/' . $doc);
  return ['document_id' => $doc];
}
/** Re-issue a library contract when its signed copy was sent back (called from the documents flow). */
function libraryReissue(array $d, int $by): ?int {
  $meta = json_decode((string) $d['meta'], true) ?: []; if (empty($meta['library']) || empty($d['template_version_id'])) return null;
  $v = one('SELECT * FROM contract_template_versions WHERE id = ?', [$d['template_version_id']]); if (!$v) return null;
  $e = employeeRow((int) $d['employee_id']);
  $html = str_replace('%%NUMBER%%', htmlspecialchars($d['number'] . ' / R' . ((int) $d['revision'] + 1), ENT_QUOTES), ctplFill($e, (array) ($meta['input'] ?? []), (string) $v['body'], (string) $v['body_en']));
  return insert('documents', ['number' => $d['number'], 'revision' => (int) $d['revision'] + 1, 'tkey' => 'employee_contract', 'title' => $d['title'], 'employee_id' => $d['employee_id'], 'body' => $html,
    'status' => 'waiting', 'issued_by' => $by, 'issued_at' => now(), 'template_version_id' => $v['id'], 'parent_id' => $d['parent_id'] ?? null, 'meta' => $d['meta'], 'request_id' => $d['request_id']]);
}

/* ================= my own contracts (My file) ================= */
function a_myContracts(): array {
  $u = requireUser();
  $docs = all("SELECT id, number, revision, tkey, title, status, issued_at, verified_at, parent_id, CASE WHEN signed_file IS NOT NULL AND signed_file != '' THEN 1 ELSE 0 END AS has_scan FROM documents
    WHERE employee_id = ? AND tkey IN ('employee_contract','contract_change','contract_renewal') AND status != 'voided' ORDER BY id DESC", [$u['id']]);
  $files = array_values(array_filter(contractFileList('employee', (int) $u['id']), fn($f) => $f['src'] === 'cf'));
  return ['documents' => $docs, 'files' => $files];
}

/* ================= client contract: price annex read from the deal ================= */
function clientPriceAnnex(array $data): array {
  $out = [];
  foreach ((array) ($data['services'] ?? []) as $s) {
    if (!is_array($s)) continue;
    $prices = [];
    foreach ((array) ($s['prices'] ?? []) as $k => $p) $prices[] = (is_string($k) ? $k . ': ' : '') . (is_scalar($p) ? (string) $p : json_encode($p, JSON_UNESCAPED_UNICODE));
    $out[] = ['name' => (string) ($s['name'] ?? $s['title'] ?? $s['key'] ?? ''), 'name_ar' => (string) ($s['name_ar'] ?? $s['title_ar'] ?? ''), 'prices' => $prices];
  }
  return $out;
}

/* ================= the lawyer ================= */
function a_legalHome(): array {
  $u = requireUser(); need(isLawyer($u) || $u['role'] === 'ceo');
  $pol = all('SELECT * FROM policies'); $cnt = ['draft' => 0, 'in_review' => 0, 'published' => 0];
  foreach ($pol as $p) { $s = policyStatus($p); if (isset($cnt[$s])) $cnt[$s]++; }
  $rows = cregRows($u);
  return ['templates_review' => all("SELECT t.id, t.name, t.name_ar, v.version, v.sent_at, v.legal_ok_at FROM contract_template_versions v JOIN contract_templates t ON t.id = v.template_id WHERE v.status = 'in_review' ORDER BY v.sent_at"),
    'policies' => $cnt, 'policies_review' => array_map(fn($p) => ['id' => (int) $p['id'], 'title' => $p['title'], 'title_ar' => $p['title_ar']], array_values(array_filter($pol, fn($p) => policyWork($p)['state'] === 'in_review'))),
    'contracts' => count($rows), 'missing' => count(array_filter($rows, fn($r) => $r['missing_signed'])), 'ending' => count(array_filter($rows, fn($r) => $r['ending_soon'])),
    'my_comments' => (int) val('SELECT COUNT(*) FROM legal_comments WHERE author_id = ?', [$u['id']])];
}
/** The CEO adds an outside lawyer (no pay, no attendance, no papers). Returns the activation code once. */
function a_legalAdd(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  $code = strtoupper(str('code', 20)); if (!preg_match('/^[A-Z0-9-]{2,20}$/', $code)) fail('bad_code');
  if (val('SELECT COUNT(*) FROM employees WHERE UPPER(code) = ?', [$code])) fail('code_taken');
  $name = str('name', 150); $nameAr = str('name_ar', 150); if ($name === '' && $nameAr === '') fail('missing_name');
  $email = str('email', 190); if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) fail('bad_email');
  $act = newActivationCode();
  $id = insert('employees', ['code' => $code, 'name' => $name ?: $nameAr, 'name_ar' => $nameAr ?: $name, 'title' => str('title', 120) ?: 'Lawyer', 'email' => $email ?: null, 'role' => 'legal', 'status' => 'active',
    'track_attendance' => 0, 'contract_signed' => 1, 'probation_months' => 0, 'basic' => 0, 'allowances' => 0, 'hire_date' => today(), 'activation_code' => $act, 'activation_at' => now(), 'lang' => 'en', 'created_at' => now()]);
  audit('lawyer_added', $code);
  return ['id' => $id, 'activation_code' => $act];
}
/** The CEO removes the lawyer's access (the record and every comment stay). */
function a_legalRemove(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  $e = employeeRow((int) arg('id')); if ($e['role'] !== 'legal') fail('bad_employee');
  update('employees', (int) $e['id'], ['status' => 'left', 'left_at' => date('Y-m-d', strtotime('-1 day'))]);
  audit('lawyer_removed', $e['code']);
  return [];
}

/* ================= reminders ================= */
/** Runs with tick(): end and notice reminders to the owner and HR, signed copy reminders until a scan is uploaded, supplier certificates expiring, and a weekly line for the CEO. */
function contractsReminders(): void {
  $hr = hrOnlyIds(); $every = max(1, (int) cset('signed_remind_every')); $slot = intdiv((int) (time() / 86400), $every);
  foreach (all("SELECT * FROM outside_contracts WHERE status IN ('signing','active')") as $c) {
    $to = array_values(array_unique(array_filter([(int) $c['owner_id'], ...$hr])));
    $link = '#/register/outside:' . $c['id'];
    if ($c['end_on']) {
      $left = daysBetween(today(), $c['end_on']); $steps = array_map('intval', (array) cset('end_remind_days')); sort($steps);
      foreach ($steps as $d) if ($left >= 0 && $left <= $d) {
        if (hpOnce("oc_end:{$c['id']}:{$c['end_on']}:$d")) {
          foreach ($steps as $d2) if ($d2 > $d) hpOnce("oc_end:{$c['id']}:{$c['end_on']}:$d2");
          foreach ($to as $w) notify($w, tx('Contract ends in ' . $left . ' days: ' . $c['title'], 'العقد بيخلص بعد ' . $left . ' يوم: ' . $c['title']), tx(($c['auto_renew'] ? 'It renews by itself unless notice is given.' : 'Renew it or plan the end.'), ($c['auto_renew'] ? 'بيتجدد لوحده إلا لو اتبعت إخطار.' : 'جدده أو رتب النهاية.')), $link);
        }
        break;
      }
      if ((int) $c['notice_days'] > 0) {
        $nd = date('Y-m-d', strtotime($c['end_on'] . ' -' . (int) $c['notice_days'] . ' days')); $nl = daysBetween(today(), $nd); $ns = array_map('intval', (array) cset('notice_remind_days')); sort($ns);
        foreach ($ns as $d) if ($nl >= 0 && $nl <= $d) {
          if (hpOnce("oc_notice:{$c['id']}:$nd:$d")) {
            foreach ($ns as $d2) if ($d2 > $d) hpOnce("oc_notice:{$c['id']}:$nd:$d2");
            foreach ($to as $w) notify($w, tx('Notice deadline in ' . $nl . ' days: ' . $c['title'], 'آخر ميعاد للإخطار بعد ' . $nl . ' يوم: ' . $c['title']), tx('Last day to give notice: ' . $nd, 'آخر يوم للإخطار: ' . $nd), $link);
          }
          break;
        }
      }
    }
    if (!contractHasSigned('outside', (int) $c['id']) && hpOnce("oc_signed:{$c['id']}:$slot"))
      foreach ($to as $w) notify($w, tx('Waiting for the signed copy: ' . $c['title'], 'مستني النسخة الموقعة: ' . $c['title']), tx('Scan or photograph every page and upload it to the contract.', 'صور كل صفحات العقد وارفعها.'), $link);
  }
  // supplier insurance certificates and licences: the newest version of each
  foreach (all("SELECT f.ref_id, f.doc_type, f.expires_on, o.title, o.owner_id FROM contract_files f JOIN outside_contracts o ON o.id = f.ref_id WHERE f.kind = 'outside' AND f.doc_type IN ('insurance','license')
    AND f.expires_on IS NOT NULL AND f.expires_on != '' AND f.page = 1 AND o.status IN ('signing','active')
    AND f.version = (SELECT MAX(g.version) FROM contract_files g WHERE g.kind = 'outside' AND g.ref_id = f.ref_id AND g.doc_type = f.doc_type)") as $f) {
    $left = daysBetween(today(), $f['expires_on']); if ($left > 30 || !hpOnce("oc_cert:{$f['ref_id']}:{$f['doc_type']}:{$f['expires_on']}")) continue;
    $what = $f['doc_type'] === 'insurance' ? ['Insurance certificate', 'شهادة التأمين'] : ['Licence', 'الترخيص'];
    foreach (array_unique(array_filter([(int) $f['owner_id'], ...$hr])) as $w) notify($w, tx($what[0] . ' expires ' . $f['expires_on'] . ': ' . $f['title'], $what[1] . ' بينتهي ' . $f['expires_on'] . ': ' . $f['title']), tx('Ask the supplier for the new one and upload it.', 'اطلب الجديدة من المورد وارفعها.'), '#/register/outside:' . $f['ref_id']);
  }
  // deals: the owner is reminded every few days until the signed scan of a won client is in
  foreach (all("SELECT id, owner_id, client FROM deals WHERE status = 'won' AND (signed_file IS NULL OR signed_file = '')") as $d)
    if (!contractHasSigned('deal', (int) $d['id']) && hpOnce("deal_signed:{$d['id']}:$slot"))
      notify((int) $d['owner_id'], tx('Waiting for the signed copy: ' . $d['client'], 'مستني النسخة الموقعة: ' . $d['client']), tx('Upload the signed client contract so it counts as active.', 'ارفع عقد العميل الموقع عشان يتحسب ساري.'), '#/register/deal:' . $d['id']);
  // a weekly line for HR (employee contracts without a scan) and the CEO (ending soon and missing copies)
  if (hpOnce('creg_week:' . date('o-W'))) {
    $ceo = one("SELECT * FROM employees WHERE role = 'ceo' AND status != 'left' ORDER BY id LIMIT 1");
    $rows = cregRows($ceo ?: ['id' => 0, 'role' => 'ceo']);
    $missing = count(array_filter($rows, fn($r) => $r['missing_signed'])); $ending = count(array_filter($rows, fn($r) => $r['ending_soon']));
    if ($ceo && ($missing || $ending)) notify((int) $ceo['id'], tx("Contracts this week: $ending ending soon, $missing without a signed copy", "العقود الأسبوع ده: $ending قربت تخلص، و$missing من غير نسخة موقعة"), '', '#/register');
    $empMissing = count(array_filter($rows, fn($r) => $r['kind'] === 'employee' && $r['missing_signed']));
    if ($empMissing) foreach ($hr as $w) if (!$ceo || $w !== (int) $ceo['id']) notify($w, tx("$empMissing employee contracts still have no signed scan", "$empMissing عقد موظفين لسه من غير نسخة موقعة متصورة"), tx('Open Contracts and choose Missing signed copies.', 'افتح العقود واختار "من غير نسخة موقعة".'), '#/register');
  }
}

/* ================= starter templates and the old ones ================= */
/** The contract templates that already existed (employment contract, renewal, contract change) move into the library with their versions. */
function ctplImportExisting(): void {
  $map = ['employee_contract' => ['open_ended', ['employment' => ['full_time']]], 'contract_renewal' => ['renewal', []], 'contract_change' => ['amendment', []]];
  foreach ($map as $key => [$type, $aud]) {
    $d = one('SELECT * FROM doc_templates WHERE tkey = ?', [$key]); if (!$d || val('SELECT COUNT(*) FROM contract_templates WHERE doc_template_id = ?', [$d['id']])) continue;
    $tid = insert('contract_templates', ['tkey' => 'old_' . $key, 'ctype' => $type, 'name' => $d['title'], 'name_ar' => $d['title_ar'], 'about' => 'Moved from the document templates; every earlier version is kept.',
      'about_ar' => 'اتنقل من قوالب المستندات، وكل نسخه القديمة محفوظة.', 'audience' => json_encode(ctplAudience($aud)), 'doc_template_id' => $d['id'], 'created_at' => now(), 'updated_at' => now()]);
    $n = 0;
    foreach (all('SELECT * FROM doc_template_versions WHERE template_id = ? ORDER BY version', [$d['id']]) as $v)
      insert('contract_template_versions', ['template_id' => $tid, 'version' => ++$n, 'title' => $v['title'], 'title_ar' => $v['title_ar'], 'body' => $v['body'], 'body_en' => $v['body_en'],
        'status' => 'retired', 'note' => trim('moved from the document templates · ' . (string) $v['note']), 'saved_by' => $v['saved_by'], 'saved_at' => $v['saved_at'], 'retired_at' => now()]);
    // the text in use today stays in use: kept as the approved version so nothing stops; the CEO approves the next one after the lawyer
    insert('contract_template_versions', ['template_id' => $tid, 'version' => ++$n, 'title' => $d['title'], 'title_ar' => $d['title_ar'], 'body' => $d['body'], 'body_en' => $d['body_en'] ?? null,
      'status' => 'approved', 'note' => 'in use before the library; approval carried over until the lawyer reviews it', 'saved_at' => now(), 'approved_at' => now()]);
    update('contract_templates', $tid, ['approved_version' => $n]);
  }
}
/** The starter templates for each kind of employee. On a real server they start as drafts for the lawyer and the CEO; the demo approves them. */
function ctplStarters(bool $approve): void {
  foreach (ctplStarterList() as $s) {
    $t = one('SELECT * FROM contract_templates WHERE tkey = ?', [$s['tkey']]);
    if (!$t) {
      $tid = insert('contract_templates', ['tkey' => $s['tkey'], 'ctype' => $s['ctype'], 'name' => $s['name'], 'name_ar' => $s['name_ar'], 'about' => $s['about'], 'about_ar' => $s['about_ar'],
        'audience' => json_encode(ctplAudience($s['audience']), JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);
      insert('contract_template_versions', ['template_id' => $tid, 'version' => 1, 'title' => $s['name'], 'title_ar' => $s['name_ar'], 'body' => templateClean($s['body']), 'body_en' => templateClean($s['body_en']),
        'status' => 'draft', 'note' => 'starter text, a draft for the lawyer to review', 'saved_at' => now()]);
      $t = ctplRow($tid);
    }
    if ($approve && !$t['approved_version']) { $v = one('SELECT * FROM contract_template_versions WHERE template_id = ? ORDER BY version DESC LIMIT 1', [$t['id']]); ctplApproveVersion($t, $v, null); }
  }
}

/* ================= demo data ================= */
function legalSeed(): void {
  ctplStarters(true);
  $id = fn(string $code) => (int) val('SELECT id FROM employees WHERE code = ?', [$code]);
  insert('employees', ['code' => 'S-011', 'name' => 'Laila Farouk', 'name_ar' => 'ليلى فاروق', 'title' => 'Company Lawyer (outside counsel)', 'role' => 'legal', 'status' => 'active', 'track_attendance' => 0,
    'contract_signed' => 1, 'probation_months' => 0, 'basic' => 0, 'allowances' => 0, 'hire_date' => date('Y-m-d', strtotime('-30 days')), 'pin_hash' => password_hash('shiply123', PASSWORD_DEFAULT),
    'email' => 'lawyer@example.com', 'lang' => 'en', 'created_at' => now()]);
  $hr = $id('S-002'); $ops = (int) val("SELECT id FROM departments WHERE name LIKE 'Field%'"); $mg = (int) val("SELECT id FROM departments WHERE name LIKE 'Management%'");
  $mk = function (array $c) use ($hr) { $c += ['number' => nextOutsideNumber(), 'currency' => 'EGP', 'created_by' => $hr, 'created_at' => now(), 'updated_at' => now()]; $i = insert('outside_contracts', $c); cEvent('outside', $i, 'added'); return $i; };
  $mk(['ctype' => 'lease', 'title' => 'Maadi hub lease (demo)', 'party' => 'Demo Properties Co.', 'party_ar' => 'شركة العقارات التجريبية', 'start_on' => date('Y-m-d', strtotime('-11 months')), 'end_on' => date('Y-m-d', strtotime('+45 days')),
    'auto_renew' => 1, 'notice_days' => 60, 'value' => 45000, 'owner_id' => $id('S-007'), 'department_id' => $ops, 'status' => 'signing', 'notes' => 'Monthly rent, paid quarterly (demo).']);
  $mk(['ctype' => 'supplier', 'title' => 'Packaging materials supply (demo)', 'party' => 'Demo Packaging Supplies', 'party_ar' => 'مستلزمات التغليف التجريبية', 'start_on' => date('Y-m-d', strtotime('-2 months')), 'end_on' => date('Y-m-d', strtotime('+10 months')),
    'notice_days' => 30, 'value' => 120000, 'owner_id' => $id('S-003'), 'department_id' => $ops, 'status' => 'draft']);
  $mk(['ctype' => 'nda', 'title' => 'Mutual NDA with a technology partner (demo)', 'party' => 'Demo Tech Partner LLC', 'start_on' => date('Y-m-d', strtotime('-20 days')), 'end_on' => date('Y-m-d', strtotime('+2 years')),
    'owner_id' => $id('S-001'), 'department_id' => $mg, 'status' => 'draft']);
}
