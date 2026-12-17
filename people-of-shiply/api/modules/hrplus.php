<?php
// People of Shiply: HR plus. Contract end dates and renewals, the custody register, performance reviews,
// training records, the hiring pipeline, the end of service settlement, the template editor,
// client contacts, client documents and renewal dates, and the commission clawback.
// Kept in one file so the rest of the system only needs a few one line hooks.
declare(strict_types=1);

/* ================= tables, settings and shared helpers ================= */

/** Called from migrate(): the tables of this module. */
function hrplusMigrate(): void {
  $pk = isMysql() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
  $t = 'TEXT'; $engine = isMysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
  foreach ([
    "hp_sent (id $pk, k VARCHAR(160) NOT NULL UNIQUE, at VARCHAR(20))",
    "contract_renewals (id $pk, employee_id INT NOT NULL, old_end VARCHAR(10), new_end VARCHAR(10), mode VARCHAR(20), document_id INT, note VARCHAR(500), by_id INT, at VARCHAR(20))",
    "assets (id $pk, type VARCHAR(20) NOT NULL, tag VARCHAR(60), serial VARCHAR(80), name VARCHAR(200), value DOUBLE DEFAULT 0, status VARCHAR(20) DEFAULT 'available', notes VARCHAR(500), created_by INT, created_at VARCHAR(20))",
    "asset_custody (id $pk, asset_id INT NOT NULL, employee_id INT NOT NULL, out_on VARCHAR(10), out_condition VARCHAR(300), out_by INT, ack_at VARCHAR(20),
      back_on VARCHAR(10), back_condition VARCHAR(300), back_by INT, created_at VARCHAR(20))",
    "review_cycles (id $pk, name VARCHAR(200) NOT NULL, kind VARCHAR(20) DEFAULT 'yearly', due VARCHAR(10), competencies $t, status VARCHAR(20) DEFAULT 'open', created_by INT, created_at VARCHAR(20))",
    "reviews (id $pk, cycle_id INT NOT NULL, employee_id INT NOT NULL, manager_id INT, self_review $t, self_at VARCHAR(20), ratings $t, strengths $t, grow $t, goals $t,
      overall INT, manager_at VARCHAR(20), status VARCHAR(20) DEFAULT 'self', ack_at VARCHAR(20), ack_note VARCHAR(1000))",
    "trainings (id $pk, employee_id INT NOT NULL, name VARCHAR(200) NOT NULL, provider VARCHAR(200), start_on VARCHAR(10), end_on VARCHAR(10), hours DOUBLE DEFAULT 0,
      cert_file VARCHAR(300), cert_mime VARCHAR(60), cert_expiry VARCHAR(10), notes VARCHAR(500), created_by INT, created_at VARCHAR(20), reminded_on VARCHAR(10))",
    "job_openings (id $pk, title VARCHAR(200) NOT NULL, job_key VARCHAR(40), department_id INT, hires INT DEFAULT 1, hiring_manager_id INT, status VARCHAR(20) DEFAULT 'open',
      notes $t, created_by INT, created_at VARCHAR(20))",
    "candidates (id $pk, opening_id INT NOT NULL, name VARCHAR(150) NOT NULL, name_ar VARCHAR(150), phone VARCHAR(40), email VARCHAR(190), source VARCHAR(60), stage VARCHAR(20) DEFAULT 'applied',
      cv_file VARCHAR(300), cv_mime VARCHAR(60), offer $t, reject_reason VARCHAR(300), employee_id INT, created_by INT, created_at VARCHAR(20), updated_at VARCHAR(20))",
    "candidate_notes (id $pk, candidate_id INT NOT NULL, kind VARCHAR(20) DEFAULT 'note', body $t, score INT, author_id INT, at VARCHAR(20))",
    "doc_template_versions (id $pk, template_id INT NOT NULL, version INT NOT NULL, title VARCHAR(200), title_ar VARCHAR(200), body $t, body_en $t, saved_by INT, saved_at VARCHAR(20), note VARCHAR(300))",
    "client_contacts (id $pk, deal_id INT NOT NULL, name VARCHAR(150) NOT NULL, role VARCHAR(100), phone VARCHAR(40), email VARCHAR(190), is_primary INT DEFAULT 0, notes VARCHAR(300), created_by INT, created_at VARCHAR(20))",
    "client_docs (id $pk, deal_id INT NOT NULL, title VARCHAR(200), kind VARCHAR(30), file VARCHAR(300), mime VARCHAR(60), uploaded_by INT, uploaded_at VARCHAR(20))",
    "client_marks (id $pk, deal_id INT NOT NULL, kind VARCHAR(20) NOT NULL, note VARCHAR(500), months INT DEFAULT 0, clawback_month VARCHAR(7), marked_by INT, marked_at VARCHAR(20), cleared_by INT, cleared_at VARCHAR(20))",
  ] as $sql) db()->exec("CREATE TABLE IF NOT EXISTS $sql$engine");
  addColumn('employees', 'contract_end', 'VARCHAR(10)');      // last day of a fixed term contract; empty = open ended
  addColumn('doc_templates', 'body_en', 'TEXT');              // the English body, printed after the Arabic one when filled
  addColumn('doc_templates', 'version', 'INT DEFAULT 1');
  addColumn('deals', 'renewal_date', 'VARCHAR(10)');           // the client's contract renewal date
  if (setting('hrplus') === null) setSetting('hrplus', hrplusDefaults());
  $c = setting('commission'); // on a fresh database the defaults are written after this; clawbackMonths() reads a missing value as 0
  if (is_array($c) && !array_key_exists('clawback_months', $c)) { $c['clawback_months'] = 0; setSetting('commission', $c); } // 0 = off until the CEO decides
  if (!val('SELECT COUNT(*) FROM doc_templates WHERE tkey = ?', ['contract_renewal']))
    insert('doc_templates', ['tkey' => 'contract_renewal', 'title' => 'Contract renewal', 'title_ar' => 'ملحق تجديد عقد العمل', 'prefix' => 'REN', 'signers' => 'company,employee', 'unlocks' => '', 'active' => 1,
      'body' => '<h1>ملحق تجديد عقد العمل</h1><p class="sub">رقم {{number}} · بتاريخ {{today}}</p>'
        . '<p>بين {{company_legal_ar}} والسيد/ة {{name_ar}} (كود {{code}})، الرقم القومي {{national_id}}، اتفق الطرفان على تجديد عقد العمل المحدد المدة الذي ينتهي في {{old_end}} لمدة جديدة تنتهي في {{new_end}}، بنفس الوظيفة والأجر وباقي الشروط.</p>'
        . '<p>وتظل باقي بنود عقد العمل سارية دون تغيير.</p>' . sigBlock(),
      'body_en' => '<h1>Employment contract renewal</h1><p class="sub">No. {{number}} · {{today}}</p><p>Between {{company_legal}} and {{name}} (code {{code}}): the fixed term contract that ends on {{old_end}} is renewed until {{new_end}}, with the same job, pay and terms.</p>']);
}

function hrplusDefaults(): array {
  return [
    'contract_remind_days' => [60, 30],
    'renewal_remind_days' => [60, 30],
    'training_remind_days' => 30,
    // competencies the line manager rates from 1 to 5 (HR and the CEO can change the list)
    'competencies' => [
      ['key' => 'quality', 'label' => 'Quality of work', 'label_ar' => 'جودة الشغل'],
      ['key' => 'ownership', 'label' => 'Ownership and reliability', 'label_ar' => 'المسؤولية والالتزام'],
      ['key' => 'customer', 'label' => 'Care for merchants and customers', 'label_ar' => 'الاهتمام بالتجار والعملاء'],
      ['key' => 'teamwork', 'label' => 'Teamwork and communication', 'label_ar' => 'روح الفريق والتواصل'],
      ['key' => 'growth', 'label' => 'Learning and growth', 'label_ar' => 'التعلم والتطور'],
    ],
    // end of service: notice the law asks for (Labour Law: two months, three after ten years); the lawyer to confirm
    'settlement' => ['notice_days' => 60, 'notice_days_senior' => 90, 'senior_years' => 10],
  ];
}
function hp(string $k) { $s = setting('hrplus') ?: []; $d = hrplusDefaults(); return $s[$k] ?? $d[$k]; }

/** HR and the CEO: the people who run these HR records. */
function isHR(array $u): bool { return in_array($u['role'], ['hr', 'ceo'], true); }
function hpDate(string $k, bool $required = true): ?string {
  $v = str($k, 10);
  if ($v === '') { if ($required) fail('missing_' . $k); return null; }
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) || !strtotime($v)) fail('bad_date');
  return $v;
}
function hpPerson(?int $id): ?array { return $id ? one('SELECT id, code, name, name_ar, title FROM employees WHERE id = ?', [$id]) : null; }
/** Send a reminder once: the key says what and for which date. */
function hpOnce(string $key): bool {
  if (val('SELECT COUNT(*) FROM hp_sent WHERE k = ?', [$key])) return false;
  try { insert('hp_sent', ['k' => $key, 'at' => now()]); } catch (PDOException $e) { if (isDuplicateKey($e)) return false; throw $e; } // a parallel run sends it
  return true;
}
function hpMonthAdd(string $m, int $n): string { return date('Y-m', strtotime("$m-01 " . ($n >= 0 ? '+' : '') . "$n month")); }

/** The papers upload rule: PDF or image, up to 10 MB, the type read from the file itself. Returns [path from the site root, mime]. */
function hpUpload(string $folder, string $prefix, bool $required = true): ?array {
  $f = $_FILES['file'] ?? null;
  if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { if ($required) fail('no_file'); return null; }
  if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) fail('file_too_big');
  if ($f['error'] !== UPLOAD_ERR_OK) fail('no_file');
  if ($f['size'] > 10 * 1024 * 1024) fail('file_too_big');
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
  if (!$ext) fail('bad_file_type');
  $dir = POS_ROOT . '/data/uploads/' . $folder . '/' . date('Y-m'); if (!is_dir($dir)) mkdir($dir, 0770, true);
  $name = $dir . '/' . preg_replace('/[^A-Za-z0-9-]/', '', $prefix) . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
  if (!move_uploaded_file($f['tmp_name'], $name)) { if (!rename($f['tmp_name'], $name)) fail('save_failed', 500); }
  return [substr($name, strlen(POS_ROOT) + 1), $mime];
}
function hpSendFile(?string $file, ?string $mime, string $downloadName): void {
  if (!$file) fail('no_file', 404);
  $path = realpath(POS_ROOT . '/' . $file);
  if (!$path || !str_starts_with($path, realpath(POS_ROOT . '/data/uploads'))) fail('not_found', 404);
  header('Content-Type: ' . $mime);
  header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName) . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
  header('X-Content-Type-Options: nosniff');
  header('Content-Length: ' . filesize($path));
  readfile($path);
}

/** What this person can open in the HR plus pages (the menu reads it). */
function a_hpAccess(): array {
  $u = requireUser();
  return ['hr' => isHR($u), 'assets_manage' => canManageAssets($u), 'assets_view' => canManageAssets($u) || $u['role'] === 'ceo',
    'pay' => can($u, 'pay.view'), 'templates' => can($u, 'docs.issue'), 'is_manager' => isManager($u),
    'hiring' => isHR($u) || (bool) val("SELECT COUNT(*) FROM job_openings WHERE hiring_manager_id = ?", [$u['id']]),
    'interviews' => function_exists('rcInterviewCount') ? rcInterviewCount($u) : 0];
}

/* ================= 1. contract end dates and renewal ================= */

function a_contracts(): array {
  $u = requireUser(); need(isHR($u));
  $soon = date('Y-m-d', strtotime('+60 days'));
  $rows = all("SELECT e.id, e.code, e.name, e.name_ar, e.title, e.hire_date, e.contract_type, e.contract_end, e.manager_id, m.name AS manager_name, m.name_ar AS manager_name_ar
    FROM employees e LEFT JOIN employees m ON m.id = e.manager_id WHERE e.status != 'left' AND (e.left_at IS NULL OR e.left_at = '' OR e.left_at >= ?) ORDER BY e.contract_end IS NULL, e.contract_end, e.code", [today()]);
  foreach ($rows as &$r) {
    $r['days_left'] = $r['contract_end'] ? daysBetween(today(), $r['contract_end']) : null;
    $r['state'] = !$r['contract_end'] ? 'open' : ($r['contract_end'] < today() ? 'expired' : ($r['contract_end'] <= $soon ? 'soon' : 'ok'));
    $r['renewals'] = all('SELECT r.*, e.name AS by_name, d.number AS doc_number FROM contract_renewals r LEFT JOIN employees e ON e.id = r.by_id LEFT JOIN documents d ON d.id = r.document_id WHERE r.employee_id = ? ORDER BY r.id DESC', [$r['id']]);
  }
  unset($r);
  return ['people' => $rows, 'remind_days' => hp('contract_remind_days'), 'can_issue' => can($u, 'docs.issue')];
}

/** HR sets or clears the end date of a fixed term contract. */
function a_contractSave(): array {
  $u = requireUser(); need(isHR($u));
  $e = employeeRow((int) arg('employee_id'));
  if ((int) $e['id'] === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403);
  if ($e['role'] === 'ceo' && $u['role'] !== 'ceo') fail('ceo_only', 403);
  $end = hpDate('contract_end', false);
  if ($end && $e['hire_date'] && $end < $e['hire_date']) fail('bad_date');
  update('employees', (int) $e['id'], ['contract_end' => $end]);
  audit('contract_end_set', $e['code'], ['from' => $e['contract_end'], 'to' => $end]);
  if ($u['role'] !== 'ceo') notifyRole('ceo', tx('Contract end date changed: ' . nameEn($e), 'تاريخ نهاية العقد اتغير: ' . nameAr($e)), tx(($e['contract_end'] ?: 'open') . ' → ' . ($end ?: 'open') . ' by ' . nameEn($u), ($e['contract_end'] ?: 'مفتوح') . ' ← ' . ($end ?: 'مفتوح') . ' بواسطة ' . nameAr($u)), '#/contracts');
  return ['contract_end' => $end];
}

/** Renew: a renewal letter (or a new contract) is issued for signature and the new end date is recorded. */
function a_contractRenew(): array {
  $u = requireUser(); need(isHR($u) && can($u, 'docs.issue'));
  $e = employeeRow((int) arg('employee_id'));
  if ((int) $e['id'] === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403);
  if ($e['role'] === 'ceo' && $u['role'] !== 'ceo') fail('ceo_only', 403);
  $new = hpDate('new_end');
  $old = (string) ($e['contract_end'] ?? '');
  if ($new <= max($old, today())) fail('bad_date');
  $mode = str('mode', 20) === 'new_contract' ? 'new_contract' : 'renewal';
  $extra = ['old_end' => $old ?: '', 'new_end' => $new, 'contract_end' => $new, 'renewal' => 1];
  $docId = issueDocument($mode === 'new_contract' ? 'employee_contract' : 'contract_renewal', (int) $e['id'], $extra, null, (int) $u['id']);
  update('employees', (int) $e['id'], ['contract_end' => $new]);
  insert('contract_renewals', ['employee_id' => $e['id'], 'old_end' => $old ?: null, 'new_end' => $new, 'mode' => $mode, 'document_id' => $docId, 'note' => str('note', 500), 'by_id' => $u['id'], 'at' => now()]);
  audit('contract_renewed', $e['code'], ['from' => $old, 'to' => $new, 'mode' => $mode]);
  if ($u['role'] !== 'ceo') notifyRole('ceo', tx('Contract renewed: ' . nameEn($e), 'العقد اتجدد: ' . nameAr($e)), tx('Until ' . $new . ' by ' . nameEn($u), 'لحد ' . $new . ' بواسطة ' . nameAr($u)), '#/contracts');
  if ($e['manager_id']) notify((int) $e['manager_id'], tx('Contract renewed: ' . nameEn($e), 'العقد اتجدد: ' . nameAr($e)), tx('Until ' . $new, 'لحد ' . $new), '');
  return ['document_id' => $docId, 'contract_end' => $new];
}

function contractReminders(): void {
  $days = array_map('intval', (array) hp('contract_remind_days')); rsort($days);
  $hr = array_map('intval', array_column(all("SELECT id FROM employees WHERE role IN ('hr','ceo') AND status != 'left'"), 'id'));
  foreach (all("SELECT * FROM employees WHERE status != 'left' AND contract_end IS NOT NULL AND contract_end != '' AND (left_at IS NULL OR left_at = '' OR left_at > contract_end)") as $e) {
    $left = daysBetween(today(), $e['contract_end']);
    $step = $left < 0 ? 'expired' : null;
    if ($step === null) foreach ($days as $d) if ($left <= $d) $step = (string) $d; // the closest step that applies
    if ($step === null || !hpOnce("contract:{$e['id']}:{$e['contract_end']}:$step")) continue;
    if ($step !== 'expired') foreach ($days as $d) if ($d > (int) $step) hpOnce("contract:{$e['id']}:{$e['contract_end']}:$d"); // nobody gets two at once
    $title = $left < 0 ? tx('Contract expired: ' . nameEn($e), 'العقد خلص: ' . nameAr($e)) : tx('Contract ends in ' . $left . ' days: ' . nameEn($e), 'العقد بيخلص بعد ' . $left . ' يوم: ' . nameAr($e));
    $body = tx(($left < 0 ? 'Ended on ' : 'Fixed term contract ends on ') . $e['contract_end'] . '. Renew it or plan the last day.', ($left < 0 ? 'خلص في ' : 'العقد محدد المدة بيخلص في ') . $e['contract_end'] . '. جدده أو رتب آخر يوم.');
    foreach ($hr as $w) if ($w !== (int) $e['id']) notify($w, $title, $body, '#/contracts');
    if ($e['manager_id'] && !in_array((int) $e['manager_id'], $hr, true)) notify((int) $e['manager_id'], $title, $body, '');
  }
}

/* ================= 2. assets and custody ================= */

const ASSET_TYPES = ['laptop', 'phone', 'sim', 'keys', 'vehicle', 'other'];
function canManageAssets(array $u): bool { return in_array($u['role'], ['admin', 'hr'], true); }
function assetRow(int $id): array { $a = one('SELECT * FROM assets WHERE id = ?', [$id]); if (!$a) fail('not_found', 404); return $a; }
function custodyRow(int $id): array { $c = one('SELECT * FROM asset_custody WHERE id = ?', [$id]); if (!$c) fail('not_found', 404); return $c; }
function custodyOf(int $empId, bool $openOnly = false): array {
  $rows = all('SELECT c.*, a.type, a.tag, a.serial, a.name, a.value, a.status AS asset_status, a.imei, a.phone_number FROM asset_custody c JOIN assets a ON a.id = c.asset_id WHERE c.employee_id = ?'
    . ($openOnly ? ' AND c.back_on IS NULL' : '') . ' ORDER BY c.back_on IS NOT NULL, c.id DESC', [$empId]);
  return function_exists('custodyDecorate') ? array_map('custodyDecorate', $rows) : $rows; // receipt numbers and the signed paper (custody.php)
}

/** Admin and HR manage; the CEO sees everything; everyone else sees what they hold. */
function a_assets(): array {
  $u = requireUser();
  $mine = custodyOf((int) $u['id']);
  if (!canManageAssets($u) && $u['role'] !== 'ceo') return ['mine' => $mine, 'manage' => false, 'view_all' => false];
  $assets = registerRows(); // the equipment register with condition, since when, signed paper and open issues (custody.php)
  // leavers (last day set or offboarding started) and what they still hold
  $leavers = [];
  foreach (all("SELECT DISTINCT e.id, e.code, e.name, e.name_ar, e.left_at FROM employees e WHERE (e.left_at IS NOT NULL AND e.left_at != '') OR e.id IN (SELECT employee_id FROM checklists WHERE kind = 'offboarding') ORDER BY e.left_at") as $e) {
    $open = custodyOf((int) $e['id'], true);
    $leavers[] = $e + ['outstanding' => $open, 'value' => array_sum(array_map(fn($x) => (float) $x['value'], $open))];
  }
  return ['mine' => $mine, 'assets' => $assets, 'leavers' => $leavers, 'manage' => canManageAssets($u), 'view_all' => true, 'is_ceo' => $u['role'] === 'ceo',
    'unsigned' => unsignedCustody(), 'issues_for_ceo' => issuesForCeo(), 'terms_approved' => (bool) custodyTerms()['approved'],
    'departments' => all('SELECT id, name, name_ar FROM departments ORDER BY name'),
    'people' => all("SELECT id, code, name, name_ar, department_id FROM employees WHERE status != 'left' AND role != 'legal' ORDER BY code")];
}
function a_assetPerson(): array {
  $u = requireUser();
  $e = employeeRow((int) arg('employee_id'));
  need((int) $e['id'] === (int) $u['id'] || canManageAssets($u) || $u['role'] === 'ceo');
  return ['employee' => hpPerson((int) $e['id']) + ['left_at' => $e['left_at']], 'custody' => custodyOf((int) $e['id']), 'outstanding' => count(custodyOf((int) $e['id'], true))];
}
function a_assetSave(): array {
  $u = requireUser(); need(canManageAssets($u));
  $id = (int) arg('id', 0);
  $type = str('type', 20); if (!in_array($type, ASSET_TYPES, true)) fail('bad_type');
  $row = ['type' => $type, 'tag' => str('tag', 60), 'serial' => westernDigits(str('serial', 80)), 'name' => str('name', 200), 'value' => max(0, round((float) westernDigits((string) arg('value', 0)), 2)), 'notes' => str('notes', 500),
    'imei' => westernDigits(str('imei', 40)) ?: null, 'accessories' => str('accessories', 300) ?: null];
  if (str('cond', 300) !== '') $row['cond'] = str('cond', 300);
  $pn = str('phone_number', 40); if ($pn !== '') { $row['phone_number'] = normPhone($pn); if ($row['phone_number'] === null) fail('bad_phone'); } else $row['phone_number'] = null;
  if ($row['tag'] === '' && $row['serial'] === '') fail('missing_tag');
  if ($row['tag'] !== '' && val('SELECT COUNT(*) FROM assets WHERE tag = ? AND id != ?', [$row['tag'], $id])) fail('tag_taken');
  $st = str('status', 20);
  if ($id) {
    $a = assetRow($id);
    if (in_array($st, ['available', 'retired', 'lost'], true) && $a['status'] !== 'assigned') $row['status'] = $st;
    update('assets', $id, $row);
    if ((float) $a['value'] !== (float) $row['value']) assetLog($id, 'value', $a['value'] . ' -> ' . $row['value'], (int) $u['id']); // depreciation is set by hand
    if (($row['status'] ?? $a['status']) !== $a['status']) assetLog($id, 'status', $a['status'] . ' -> ' . $row['status'], (int) $u['id']);
  } else { $id = insert('assets', $row + ['status' => 'available', 'created_by' => $u['id'], 'created_at' => now()]); assetLog($id, 'created', 'value ' . $row['value'], (int) $u['id']); }
  audit('asset_saved', $row['tag'] ?: $row['serial'], $row);
  return ['id' => $id];
}
/** Hand an asset to a person with the date and its condition. They are asked to acknowledge it in the app. */
function a_assetHandOver(): array {
  $u = requireUser(); need(canManageAssets($u));
  $a = assetRow((int) arg('asset_id'));
  if ($a['status'] !== 'available') fail('wrong_status', 409);
  $e = employeeRow((int) arg('employee_id'));
  if ($e['status'] === 'left') fail('bad_employee');
  if ((int) $e['id'] === (int) $u['id']) fail('not_self', 403); // someone else records what you take
  $on = hpDate('date'); $cond = str('condition', 300) ?: (string) ($a['cond'] ?? ''); if ($cond === '') fail('missing_condition'); // the last known condition when none is typed
  $rid = newReceipt('out', (int) $e['id'], (int) $u['id']); // the numbered paper the person signs (custody.php)
  $id = insert('asset_custody', ['asset_id' => $a['id'], 'employee_id' => $e['id'], 'out_on' => $on, 'out_condition' => $cond, 'out_by' => $u['id'], 'created_at' => now(),
    'receipt_id' => $rid, 'accessories' => $a['accessories'] ?? null, 'value_out' => (float) $a['value']]);
  update('assets', (int) $a['id'], ['status' => 'assigned', 'cond' => $cond]);
  audit('asset_handed_over', $e['code'], ['asset' => $a['tag'] ?: $a['serial'], 'condition' => $cond]);
  notify((int) $e['id'], tx('Please confirm what you received: ' . ($a['name'] ?: $a['type']), 'من فضلك أكد إنك استلمت: ' . ($a['name'] ?: $a['type'])), ($a['tag'] ?: $a['serial']) . ' · ' . $cond, '#/assets');
  return ['id' => $id, 'receipt_id' => $rid];
}
function a_assetReturn(): array {
  $u = requireUser(); need(canManageAssets($u));
  $c = custodyRow((int) arg('custody_id'));
  if ($c['back_on']) fail('wrong_status', 409);
  if ((int) $c['employee_id'] === (int) $u['id']) fail('not_self', 403);
  $on = hpDate('date'); if ($on < $c['out_on']) fail('bad_date');
  $cond = str('condition', 300); if ($cond === '') fail('missing_condition');
  $next = str('status', 20); if (!in_array($next, ['available', 'retired', 'lost'], true)) $next = 'available';
  update('asset_custody', (int) $c['id'], ['back_on' => $on, 'back_condition' => $cond, 'back_by' => $u['id']]);
  update('assets', (int) $c['asset_id'], ['status' => $next, 'cond' => $cond]);
  $e = employeeRow((int) $c['employee_id']);
  $rid = custodyReturnReceipt([(int) $c['id']], (int) $e['id'], (int) $u['id']); // a return receipt to print; its signed copy is optional (custody.php)
  audit('asset_returned', $e['code'], ['asset' => (int) $c['asset_id'], 'condition' => $cond, 'status' => $next]);
  custodyAutoTick((int) $e['id']);
  return ['outstanding' => count(custodyOf((int) $e['id'], true)), 'receipt_id' => $rid];
}
/** The holder confirms in the app that they have it (the time is kept). */
function a_assetAck(): array {
  $u = requireUser();
  $c = custodyRow((int) arg('custody_id'));
  if ((int) $c['employee_id'] !== (int) $u['id']) fail('not_allowed', 403);
  if ($c['ack_at'] || $c['back_on']) fail('wrong_status', 409);
  update('asset_custody', (int) $c['id'], ['ack_at' => now()]);
  audit('asset_acknowledged', $u['code'], ['custody' => (int) $c['id']]);
  return ['ack_at' => now()];
}
/** The offboarding item for returning custody ticks itself once nothing is outstanding. */
function custodyAutoTick(int $empId): void {
  if (count(custodyOf($empId, true))) return;
  q("UPDATE checklists SET done_at = ?, done_by = NULL WHERE employee_id = ? AND kind = 'offboarding' AND done_at IS NULL AND item LIKE 'Return laptop%'", [now(), $empId]);
}

/* ================= 3. performance reviews ================= */

const REVIEW_KINDS = ['yearly', 'probation', 'mid_year', 'other'];
function reviewRow(int $id): array { $r = one('SELECT * FROM reviews WHERE id = ?', [$id]); if (!$r) fail('not_found', 404); return $r; }
function reviewOut(array $r, array $u): array {
  $own = (int) $r['employee_id'] === (int) $u['id'];
  $c = one('SELECT * FROM review_cycles WHERE id = ?', [$r['cycle_id']]);
  $out = ['id' => (int) $r['id'], 'cycle' => ['id' => (int) $c['id'], 'name' => $c['name'], 'kind' => $c['kind'], 'due' => $c['due'], 'competencies' => json_decode((string) $c['competencies'], true) ?: []],
    'employee' => hpPerson((int) $r['employee_id']), 'manager' => hpPerson($r['manager_id'] ? (int) $r['manager_id'] : null), 'status' => $r['status'],
    'self_review' => json_decode((string) $r['self_review'], true), 'self_at' => $r['self_at'], 'ack_at' => $r['ack_at'], 'ack_note' => $r['ack_note'],
    'is_self' => $own, 'is_manager' => (int) $r['manager_id'] === (int) $u['id'] && !$own];
  // the employee sees the manager's part only once it is final
  if (!$own || in_array($r['status'], ['done', 'acked'], true))
    $out += ['ratings' => json_decode((string) $r['ratings'], true), 'strengths' => $r['strengths'], 'grow' => $r['grow'], 'goals' => $r['goals'], 'overall' => $r['overall'] === null ? null : (int) $r['overall'], 'manager_at' => $r['manager_at']];
  return $out;
}
function canSeeReview(array $u, array $r): bool { return (int) $r['employee_id'] === (int) $u['id'] || (int) $r['manager_id'] === (int) $u['id'] || isHR($u); }

function a_reviews(): array {
  $u = requireUser();
  $mine = array_map(fn($r) => reviewOut($r, $u), all('SELECT * FROM reviews WHERE employee_id = ? ORDER BY id DESC', [$u['id']]));
  $team = array_map(fn($r) => reviewOut($r, $u), all('SELECT * FROM reviews WHERE manager_id = ? AND employee_id != ? ORDER BY status, id DESC', [$u['id'], $u['id']]));
  $out = ['mine' => $mine, 'team' => $team, 'hr' => isHR($u), 'competencies' => hp('competencies')];
  if (isHR($u)) {
    $out['cycles'] = all('SELECT c.*, (SELECT COUNT(*) FROM reviews r WHERE r.cycle_id = c.id) AS total,
      (SELECT COUNT(*) FROM reviews r WHERE r.cycle_id = c.id AND r.self_at IS NOT NULL) AS self_done,
      (SELECT COUNT(*) FROM reviews r WHERE r.cycle_id = c.id AND r.manager_at IS NOT NULL) AS manager_done,
      (SELECT COUNT(*) FROM reviews r WHERE r.cycle_id = c.id AND r.ack_at IS NOT NULL) AS acked FROM review_cycles c ORDER BY c.id DESC');
    foreach ($out['cycles'] as &$c) $c['competencies'] = json_decode((string) $c['competencies'], true) ?: [];
    unset($c);
    $out['people'] = all("SELECT id, code, name, name_ar, manager_id, status FROM employees WHERE status != 'left' AND manager_id IS NOT NULL ORDER BY code");
  }
  return $out;
}
function a_reviewCycle(): array {
  $u = requireUser(); need(isHR($u));
  $c = one('SELECT * FROM review_cycles WHERE id = ?', [(int) arg('id')]); if (!$c) fail('not_found', 404);
  $rows = all('SELECT r.*, e.code, e.name, e.name_ar, m.name AS manager_name, m.name_ar AS manager_name_ar FROM reviews r JOIN employees e ON e.id = r.employee_id LEFT JOIN employees m ON m.id = r.manager_id WHERE r.cycle_id = ? ORDER BY e.code', [$c['id']]);
  return ['cycle' => $c, 'reviews' => array_map(fn($r) => ['id' => (int) $r['id'], 'code' => $r['code'], 'name' => $r['name'], 'name_ar' => $r['name_ar'], 'manager_name' => $r['manager_name'], 'manager_name_ar' => $r['manager_name_ar'],
    'status' => $r['status'], 'self_at' => $r['self_at'], 'manager_at' => $r['manager_at'], 'ack_at' => $r['ack_at']], $rows)];
}
/** HR opens a review round: everyone with a line manager, or the people picked (an end of probation review for one person). */
function a_reviewCycleSave(): array {
  $u = requireUser(); need(isHR($u));
  $name = str('name', 200); if ($name === '') fail('missing_name');
  $kind = str('kind', 20); if (!in_array($kind, REVIEW_KINDS, true)) $kind = 'other';
  $due = hpDate('due');
  $ids = array_values(array_filter(array_map('intval', (array) arg('employee_ids', []))));
  $people = $ids ? all('SELECT * FROM employees WHERE id IN (' . implode(',', $ids) . ") AND status != 'left'")
    : all("SELECT * FROM employees WHERE status != 'left' AND manager_id IS NOT NULL" . ($kind === 'probation' ? " AND status = 'probation'" : ''));
  $people = array_values(array_filter($people, fn($e) => $e['manager_id'] && (int) $e['manager_id'] !== (int) $e['id']));
  if (!$people) fail('no_people');
  $cid = insert('review_cycles', ['name' => $name, 'kind' => $kind, 'due' => $due, 'competencies' => json_encode(hp('competencies'), JSON_UNESCAPED_UNICODE), 'status' => 'open', 'created_by' => $u['id'], 'created_at' => now()]);
  foreach ($people as $e) {
    $rid = insert('reviews', ['cycle_id' => $cid, 'employee_id' => $e['id'], 'manager_id' => $e['manager_id'], 'status' => 'self']);
    notify((int) $e['id'], tx('Your review: please write your self review', 'تقييمك: اكتب تقييمك لنفسك'), tx($name . ' · due ' . $due, $name . ' · آخر ميعاد ' . $due), '#/reviews/' . $rid);
    notify((int) $e['manager_id'], tx('A review to write for ' . nameEn($e), 'تقييم محتاج تكتبه لـ ' . nameAr($e)), tx($name . ' · due ' . $due, $name . ' · آخر ميعاد ' . $due), '#/reviews/' . $rid);
  }
  audit('review_cycle_opened', $name, ['people' => count($people), 'kind' => $kind]);
  return ['id' => $cid, 'people' => count($people)];
}
function a_review(): array {
  $u = requireUser();
  $r = reviewRow((int) arg('id')); need(canSeeReview($u, $r));
  return ['review' => reviewOut($r, $u)];
}
function a_reviewSelf(): array {
  $u = requireUser();
  $r = reviewRow((int) arg('id'));
  if ((int) $r['employee_id'] !== (int) $u['id']) fail('not_allowed', 403);
  if ($r['manager_at']) fail('wrong_status', 409);
  $self = ['achievements' => str('achievements', 3000), 'challenges' => str('challenges', 3000), 'goals' => str('goals', 3000)];
  if ($self['achievements'] === '') fail('missing_achievements');
  update('reviews', (int) $r['id'], ['self_review' => json_encode($self, JSON_UNESCAPED_UNICODE), 'self_at' => now(), 'status' => 'manager']);
  audit('review_self_written', $u['code'], ['review' => (int) $r['id']]);
  if ($r['manager_id']) notify((int) $r['manager_id'], tx('Self review ready: ' . nameEn($u), 'التقييم الذاتي جاهز: ' . nameAr($u)), tx('Your part of the review is next.', 'دورك انت في التقييم'), '#/reviews/' . $r['id']);
  return [];
}
function a_reviewManager(): array {
  $u = requireUser();
  $r = reviewRow((int) arg('id'));
  if ((int) $r['employee_id'] === (int) $u['id']) fail('not_self', 403);       // nobody reviews themselves
  if ((int) $r['manager_id'] !== (int) $u['id']) fail('not_allowed', 403);
  if ($r['manager_at']) fail('wrong_status', 409);
  $c = one('SELECT * FROM review_cycles WHERE id = ?', [$r['cycle_id']]);
  // the manager waits for the self review, unless the due date has passed
  if (!$r['self_at'] && ($c['due'] ?? '') >= today()) fail('self_first', 409);
  $comp = json_decode((string) $c['competencies'], true) ?: [];
  $in = (array) arg('ratings', []); $ratings = [];
  foreach ($comp as $k) { $v = (int) ($in[$k['key']] ?? 0); if ($v < 1 || $v > 5) fail('missing_ratings'); $ratings[$k['key']] = $v; }
  $overall = (int) arg('overall', 0); if ($overall < 1 || $overall > 5) fail('missing_overall');
  $row = ['ratings' => json_encode($ratings), 'strengths' => str('strengths', 3000), 'grow' => str('grow', 3000), 'goals' => str('goals', 3000), 'overall' => $overall, 'manager_at' => now(), 'status' => 'done'];
  if ($row['strengths'] === '' || $row['grow'] === '' || $row['goals'] === '') fail('missing_text');
  update('reviews', (int) $r['id'], $row);
  audit('review_written', (string) val('SELECT code FROM employees WHERE id = ?', [$r['employee_id']]), ['review' => (int) $r['id'], 'overall' => $overall]);
  notify((int) $r['employee_id'], tx('Your review is ready to read', 'تقييمك جاهز تقراه'), $c['name'], '#/reviews/' . $r['id']);
  return [];
}
function a_reviewAck(): array {
  $u = requireUser();
  $r = reviewRow((int) arg('id'));
  if ((int) $r['employee_id'] !== (int) $u['id']) fail('not_allowed', 403);
  if ($r['status'] !== 'done') fail('wrong_status', 409);
  update('reviews', (int) $r['id'], ['ack_at' => now(), 'ack_note' => str('note', 1000), 'status' => 'acked']);
  audit('review_acknowledged', $u['code'], ['review' => (int) $r['id']]);
  return [];
}
/** The competencies list for the next rounds (rounds already open keep their own copy). */
function a_reviewSettings(): array {
  $u = requireUser(); need(isHR($u));
  $list = [];
  foreach ((array) arg('competencies', []) as $c) {
    $l = mb_substr(trim((string) ($c['label'] ?? '')), 0, 100); $a = mb_substr(trim((string) ($c['label_ar'] ?? '')), 0, 100);
    if ($l === '' || $a === '') fail('missing_label');
    $key = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($c['key'] ?? ''))) ?: substr(preg_replace('/[^a-z0-9]+/', '_', strtolower($l)), 0, 30);
    $list[$key] = ['key' => $key, 'label' => $l, 'label_ar' => $a];
  }
  if (count($list) < 1 || count($list) > 12) fail('bad_value');
  $s = setting('hrplus') ?: hrplusDefaults(); $s['competencies'] = array_values($list); setSetting('hrplus', $s);
  audit('review_competencies_saved', '', array_keys($list));
  return ['competencies' => array_values($list)];
}

/* ================= 4. training records ================= */

/** Training records: the person, HR, the CEO and the managers above them. */
function canSeeTraining(array $u, array $e): bool {
  if ((int) $e['id'] === (int) $u['id'] || isHR($u)) return true;
  $m = $e['manager_id']; $guard = 0;
  while ($m && $guard++ < 20) { if ((int) $m === (int) $u['id']) return true; $m = val('SELECT manager_id FROM employees WHERE id = ?', [$m]); }
  return false;
}
function trainingRow(int $id): array { $t = one('SELECT * FROM trainings WHERE id = ?', [$id]); if (!$t) fail('not_found', 404); return $t; }
function trainingOut(array $t): array {
  $t['has_file'] = (bool) $t['cert_file']; unset($t['cert_file']);
  $t['expired'] = $t['cert_expiry'] && $t['cert_expiry'] < today();
  $t['expires_soon'] = $t['cert_expiry'] && !$t['expired'] && $t['cert_expiry'] <= date('Y-m-d', strtotime('+' . (int) hp('training_remind_days') . ' days'));
  return $t;
}
function a_trainings(): array {
  $u = requireUser();
  $id = (int) arg('employee_id', 0);
  if ($id) need(canSeeTraining($u, employeeRow($id)));
  if (!$id && isHR($u) && arg('all')) {
    $rows = all('SELECT t.*, e.code, e.name AS emp_name, e.name_ar AS emp_name_ar FROM trainings t JOIN employees e ON e.id = t.employee_id ORDER BY t.start_on DESC, t.id DESC');
    return ['trainings' => array_map('trainingOut', $rows), 'hr' => true, 'people' => all("SELECT id, code, name, name_ar FROM employees WHERE status != 'left' ORDER BY code")];
  }
  $who = $id ?: (int) $u['id'];
  return ['trainings' => array_map('trainingOut', all('SELECT * FROM trainings WHERE employee_id = ? ORDER BY start_on DESC, id DESC', [$who])), 'hr' => isHR($u), 'employee' => hpPerson($who),
    'total_hours' => (float) val('SELECT COALESCE(SUM(hours),0) FROM trainings WHERE employee_id = ?', [$who])];
}
/** A person adds their own training; HR adds it for anyone. The certificate follows the papers upload rule. */
function a_trainingSave(): array {
  $u = requireUser();
  $id = (int) arg('id', 0);
  $old = $id ? trainingRow($id) : null;
  $empId = $old ? (int) $old['employee_id'] : (int) arg('employee_id', $u['id']);
  if ($empId !== (int) $u['id']) need(isHR($u));
  if ($old && (int) $old['created_by'] !== (int) $u['id'] && !isHR($u)) fail('not_allowed', 403);
  $e = employeeRow($empId);
  $row = ['name' => str('name', 200), 'provider' => str('provider', 200), 'start_on' => hpDate('start_on'), 'end_on' => hpDate('end_on', false), 'hours' => max(0, min(2000, round((float) arg('hours', 0), 1))),
    'cert_expiry' => hpDate('cert_expiry', false), 'notes' => str('notes', 500)];
  if ($row['name'] === '') fail('missing_name');
  if ($row['end_on'] && $row['end_on'] < $row['start_on']) fail('bad_date');
  $up = hpUpload('training', $e['code'] . '-cert', false);
  if ($up) [$row['cert_file'], $row['cert_mime']] = $up;
  if ($row['cert_expiry']) $row['reminded_on'] = null;
  if ($old) update('trainings', $id, $row); else $id = insert('trainings', $row + ['employee_id' => $empId, 'created_by' => $u['id'], 'created_at' => now()]);
  audit('training_saved', $e['code'], ['name' => $row['name']]);
  return ['id' => $id];
}
function a_trainingFile(): void {
  $u = requireUser();
  $t = trainingRow((int) ($_GET['id'] ?? 0));
  need(canSeeTraining($u, employeeRow((int) $t['employee_id'])));
  hpSendFile($t['cert_file'], $t['cert_mime'], 'certificate');
}
function a_trainingDelete(): array {
  $u = requireUser();
  $t = trainingRow((int) arg('id'));
  need(isHR($u) || ((int) $t['created_by'] === (int) $u['id'] && (int) $t['employee_id'] === (int) $u['id']));
  q('DELETE FROM trainings WHERE id = ?', [$t['id']]);
  audit('training_deleted', (string) val('SELECT code FROM employees WHERE id = ?', [$t['employee_id']]), ['name' => $t['name']]);
  return [];
}
function trainingReminders(): void {
  $soon = date('Y-m-d', strtotime('+' . (int) hp('training_remind_days') . ' days'));
  foreach (all("SELECT t.*, e.name AS emp, e.name_ar AS emp_ar FROM trainings t JOIN employees e ON e.id = t.employee_id WHERE e.status != 'left' AND t.cert_expiry IS NOT NULL AND t.cert_expiry != '' AND t.cert_expiry <= ?", [$soon]) as $t) {
    if ($t['reminded_on'] && $t['reminded_on'] > date('Y-m-d', strtotime('-7 days'))) continue;
    $what = $t['cert_expiry'] < today() ? 'expired on ' . $t['cert_expiry'] : 'expires on ' . $t['cert_expiry'];
    $whatAr = $t['cert_expiry'] < today() ? 'انتهت في ' . $t['cert_expiry'] : 'بتنتهي في ' . $t['cert_expiry'];
    notify((int) $t['employee_id'], tx('Your certificate ' . $what . ': ' . $t['name'], 'شهادتك ' . $whatAr . ': ' . $t['name']), tx('Renew it and upload the new certificate.', 'جددها وارفع الشهادة الجديدة'), '#/training');
    notifyRole('hr', tx('Certificate ' . $what . ': ' . $t['emp'], 'شهادة ' . $whatAr . ': ' . ($t['emp_ar'] ?: $t['emp'])), $t['name'], '#/training/emp/' . $t['employee_id']);
    update('trainings', (int) $t['id'], ['reminded_on' => today()]);
  }
}

/* ================= 5. recruitment ================= */

const CAND_STAGES = ['applied', 'screening', 'interview', 'offer', 'hired', 'rejected'];
function openingRow(int $id): array { $o = one('SELECT * FROM job_openings WHERE id = ?', [$id]); if (!$o) fail('not_found', 404); return $o; }
function candidateRow(int $id): array { $c = one('SELECT * FROM candidates WHERE id = ?', [$id]); if (!$c) fail('not_found', 404); return $c; }
/** Candidate personal data: HR, the CEO and the opening's hiring manager only. */
function canSeeOpening(array $u, array $o): bool { return isHR($u) || (int) $o['hiring_manager_id'] === (int) $u['id']; }
function candOut(array $c): array {
  $c['has_cv'] = (bool) $c['cv_file']; unset($c['cv_file']);
  $c['offer'] = json_decode((string) $c['offer'], true);
  $c['score'] = ($s = val("SELECT AVG(score) FROM candidate_notes WHERE candidate_id = ? AND score IS NOT NULL", [$c['id']])) === null ? null : round((float) $s, 1);
  return $c;
}
function a_hiring(): array {
  $u = requireUser();
  $ops = array_values(array_filter(all('SELECT o.*, d.name AS dept, d.name_ar AS dept_ar, m.name AS manager_name, m.name_ar AS manager_name_ar FROM job_openings o
    LEFT JOIN departments d ON d.id = o.department_id LEFT JOIN employees m ON m.id = o.hiring_manager_id ORDER BY o.status = \'open\' DESC, o.id DESC'), fn($o) => canSeeOpening($u, $o)));
  foreach ($ops as &$o) {
    $o['candidates'] = array_map('candOut', all('SELECT * FROM candidates WHERE opening_id = ? ORDER BY updated_at DESC', [$o['id']]));
    $o['hired'] = count(array_filter($o['candidates'], fn($c) => $c['stage'] === 'hired'));
  }
  unset($o);
  return ['openings' => $ops, 'hr' => isHR($u), 'stages' => CAND_STAGES,
    'managers' => isHR($u) ? all("SELECT id, code, name, name_ar FROM employees WHERE status != 'left' ORDER BY code") : [],
    'departments' => isHR($u) ? all('SELECT id, name, name_ar FROM departments ORDER BY name') : [], 'jobs' => setting('job_titles') ?? [],
    'recruit' => function_exists('rset') ? ['needs_ceo' => (bool) rset('publish_needs_ceo'), 'base' => rcBaseUrl(), 'is_ceo' => $u['role'] === 'ceo'] : null];
}
function a_openingSave(): array {
  $u = requireUser(); need(isHR($u));
  $id = (int) arg('id', 0);
  $jk = str('job_key', 40); $job = $jk !== '' ? jobTitle($jk) : null; if ($jk !== '' && !$job) fail('bad_job');
  $title = str('title', 200) ?: ($job['title'] ?? ''); if ($title === '') fail('missing_title');
  $mgr = (int) arg('hiring_manager_id', 0) ?: null;
  if ($mgr && !one("SELECT id FROM employees WHERE id = ? AND status != 'left'", [$mgr])) fail('bad_manager');
  $row = ['title' => $title, 'job_key' => $jk ?: null, 'department_id' => (int) arg('department_id', 0) ?: null, 'hires' => max(1, min(100, (int) arg('hires', 1))), 'hiring_manager_id' => $mgr, 'notes' => str('notes', 2000)];
  // what the public careers page shows (modules/recruit.php)
  foreach (['title_ar' => 200, 'location' => 120, 'about' => 3000, 'about_ar' => 3000] as $k => $max) if (arg($k) !== null) $row[$k] = str($k, $max) ?: null;
  $st = str('status', 20); if (in_array($st, ['open', 'closed', 'filled'], true)) $row['status'] = $st;
  if ($id) { openingRow($id); update('job_openings', $id, $row); }
  else { $id = insert('job_openings', $row + ['status' => 'open', 'created_by' => $u['id'], 'created_at' => now()]); if ($mgr && $mgr !== (int) $u['id']) notify($mgr, tx('You are the hiring manager: ' . $title, 'انت مدير التعيين: ' . $title), tx('Candidates will show on the hiring board.', 'المرشحين هيظهروا في لوحة التعيين'), '#/hiring'); }
  audit('opening_saved', $title, $row);
  return ['id' => $id];
}
/** Add a candidate (HR, the CEO or the hiring manager), with the CV (PDF or image). */
function a_candidateSave(): array {
  $u = requireUser();
  $id = (int) arg('id', 0);
  $c = $id ? candidateRow($id) : null;
  $o = openingRow($c ? (int) $c['opening_id'] : (int) arg('opening_id'));
  need(canSeeOpening($u, $o));
  $row = ['name' => str('name', 150), 'name_ar' => str('name_ar', 150), 'phone' => str('phone', 40), 'email' => str('email', 190), 'source' => str('source', 60), 'updated_at' => now()];
  if (arg('lang') !== null) $row['lang'] = str('lang', 2) === 'ar' ? 'ar' : 'en'; // the language of the messages the candidate gets
  if ($row['name'] === '') fail('missing_name');
  if ($row['email'] !== '' && !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) fail('bad_email');
  $up = hpUpload('cv', 'cv', false); if ($up) [$row['cv_file'], $row['cv_mime']] = $up;
  if ($c) update('candidates', $id, $row);
  else $id = insert('candidates', $row + ['opening_id' => $o['id'], 'stage' => 'applied', 'created_by' => $u['id'], 'created_at' => now()]);
  audit('candidate_saved', 'CAND-' . $id, ['opening' => (int) $o['id']]);
  return ['id' => $id];
}
function a_candidate(): array {
  $u = requireUser();
  $c = candidateRow((int) arg('id')); $o = openingRow((int) $c['opening_id']); need(canSeeOpening($u, $o));
  return ['candidate' => candOut($c), 'opening' => $o, 'hr' => isHR($u), 'stages' => CAND_STAGES,
    'notes' => all('SELECT n.*, e.name AS author, e.name_ar AS author_ar FROM candidate_notes n LEFT JOIN employees e ON e.id = n.author_id WHERE n.candidate_id = ? ORDER BY n.id DESC', [$c['id']]),
    'employee' => $c['employee_id'] ? hpPerson((int) $c['employee_id']) : null, 'departments' => isHR($u) ? all('SELECT id, name, name_ar FROM departments ORDER BY name') : []]
    + (function_exists('rcCandidateExtras') ? rcCandidateExtras($u, $c) : []);
}
function a_candidateFile(): void {
  $u = requireUser();
  $c = candidateRow((int) ($_GET['id'] ?? 0));
  need(canSeeOpening($u, openingRow((int) $c['opening_id'])) || (function_exists('rcIsInterviewer') && rcIsInterviewer($u, (int) $c['id']))); // an interviewer reads the CV of the people they interview
  audit('candidate_cv_viewed', 'CAND-' . $c['id']);
  hpSendFile($c['cv_file'], $c['cv_mime'], 'cv');
}
function a_candidateStage(): array {
  $u = requireUser();
  $c = candidateRow((int) arg('id')); $o = openingRow((int) $c['opening_id']); need(canSeeOpening($u, $o));
  $st = str('stage', 20); if (!in_array($st, CAND_STAGES, true)) fail('bad_stage');
  if ($c['employee_id']) fail('wrong_status', 409);                         // already an employee
  $offer = json_decode((string) $c['offer'], true) ?: [];
  if ($st === 'offer' && empty($offer['sent_at'])) fail('offer_first', 409);  // the offer step fills the terms first
  if ($st === 'hired' && empty($offer['accepted_at'])) fail('offer_not_accepted', 409);
  $row = ['stage' => $st, 'updated_at' => now()];
  if ($st === 'rejected') { $why = str('reason', 300); if ($why === '') fail('missing_reason'); $row['reject_reason'] = $why; $row['rejected_at'] = now(); } else $row['reject_reason'] = null;
  if ($st === 'hired' && $c['stage'] !== 'hired') $row['hired_at'] = now();
  update('candidates', (int) $c['id'], $row);
  insert('candidate_notes', ['candidate_id' => $c['id'], 'kind' => 'stage', 'body' => $st . ($st === 'rejected' ? ': ' . $row['reject_reason'] : ''), 'author_id' => $u['id'], 'at' => now()]);
  audit('candidate_stage', 'CAND-' . $c['id'], ['from' => $c['stage'], 'to' => $st]);
  // the kind rejection message goes only when HR or the CEO ticks "send" (modules/recruit.php)
  $msg = $st === 'rejected' && arg('send_message') && isHR($u) && function_exists('rcSend') ? rcSend(candidateRow((int) $c['id']), 'rejected', [], (int) $u['id']) : null;
  return ['message' => $msg];
}
function a_candidateNote(): array {
  $u = requireUser();
  $c = candidateRow((int) arg('id')); need(canSeeOpening($u, openingRow((int) $c['opening_id'])));
  $kind = str('kind', 20) === 'interview' ? 'interview' : 'note';
  $body = str('body', 3000); if ($body === '') fail('missing_body');
  $score = arg('score'); $score = $score === null || $score === '' ? null : (int) $score;
  if ($score !== null && ($score < 1 || $score > 5)) fail('bad_score');
  insert('candidate_notes', ['candidate_id' => $c['id'], 'kind' => $kind, 'body' => $body, 'score' => $score, 'author_id' => $u['id'], 'at' => now()]);
  update('candidates', (int) $c['id'], ['updated_at' => now()]);
  return [];
}
/** The offer step: HR or the CEO set the terms and print the offer letter; then mark it accepted or declined. */
function a_candidateOffer(): array {
  $u = requireUser(); need(isHR($u));
  $c = candidateRow((int) arg('id')); $o = openingRow((int) $c['opening_id']);
  if ($c['employee_id']) fail('wrong_status', 409);
  $offer = json_decode((string) $c['offer'], true) ?: [];
  $act = str('act', 20);
  if ($act === 'accepted' || $act === 'declined') {
    if (empty($offer['sent_at'])) fail('offer_first', 409);
    $offer[$act . '_at'] = now();
    update('candidates', (int) $c['id'], ['offer' => json_encode($offer, JSON_UNESCAPED_UNICODE), 'updated_at' => now()] + ($act === 'declined' ? ['stage' => 'rejected', 'reject_reason' => 'Declined the offer', 'rejected_at' => now()] : []));
    audit('offer_' . $act, 'CAND-' . $c['id']);
    return ['offer' => $offer];
  }
  $start = hpDate('start_date');
  $offer = ['title' => str('title', 200) ?: $o['title'], 'job_key' => $o['job_key'], 'department_id' => $o['department_id'], 'start_date' => $start,
    'basic' => max(0, round((float) arg('basic', 0), 2)), 'allowances' => max(0, round((float) arg('allowances', 0), 2)), 'probation_months' => max(0, min(6, (int) arg('probation_months', 3))),
    'contract_end' => hpDate('contract_end', false), 'notes' => str('notes', 1000), 'sent_at' => now(), 'by' => $u['id']];
  if ($offer['contract_end'] && $offer['contract_end'] <= $start) fail('bad_date');
  // new terms: a letter still waiting online would show the old ones, so it is withdrawn (HR sends the new letter)
  if (val("SELECT COUNT(*) FROM offer_letters WHERE candidate_id = ? AND status = 'sent'", [$c['id']])) {
    q("UPDATE offer_letters SET status = 'withdrawn', withdrawn_at = ?, withdrawn_by = ? WHERE candidate_id = ? AND status = 'sent'", [now(), $u['id'], $c['id']]);
    insert('candidate_notes', ['candidate_id' => $c['id'], 'kind' => 'offer', 'body' => 'withdrawn', 'author_id' => $u['id'], 'at' => now()]);
  }
  update('candidates', (int) $c['id'], ['offer' => json_encode($offer, JSON_UNESCAPED_UNICODE), 'stage' => 'offer', 'updated_at' => now()]);
  insert('candidate_notes', ['candidate_id' => $c['id'], 'kind' => 'stage', 'body' => 'offer', 'author_id' => $u['id'], 'at' => now()]);
  audit('offer_made', 'CAND-' . $c['id'], ['basic' => $offer['basic'], 'allowances' => $offer['allowances']]);
  if ($u['role'] !== 'ceo') notifyRole('ceo', tx('Offer made: ' . $c['name'], 'عرض شغل اتبعت: ' . $c['name']), tx($offer['title'] . ' · ' . ($offer['basic'] + $offer['allowances']) . ' EGP', $offer['title'] . ' · ' . ($offer['basic'] + $offer['allowances']) . ' جنيه'), '#/hiring/c/' . $c['id']);
  return ['offer' => $offer];
}
/** Hired: create the employee through the same rules as adding a person by hand (CEO alerts, pay rules), and start onboarding. */
function a_candidateConvert(): array {
  $u = requireUser(); need(isHR($u) && can($u, 'people.edit'));
  $c = candidateRow((int) arg('candidate_id')); $o = openingRow((int) $c['opening_id']); // not "id": a_employeeSave below reads "id"
  if ($c['stage'] !== 'hired') fail('wrong_status', 409);
  if ($c['employee_id']) fail('already_converted', 409);
  $offer = json_decode((string) $c['offer'], true) ?: [];
  // the candidate's phone and email become the primary mobile and the personal email (the work email comes later from IT)
  $emp = ['code' => str('code', 20), 'name' => $c['name'], 'name_ar' => $c['name_ar'] ?: null, 'mobile' => normPhone((string) $c['phone']), 'personal_email' => normEmail((string) $c['email']) ?: null,
    'title' => $offer['title'] ?? $o['title'], 'job_key' => $o['job_key'] ?: null, 'department_id' => $o['department_id'], 'manager_id' => $o['hiring_manager_id'],
    'hire_date' => $offer['start_date'] ?? today(), 'probation_months' => $offer['probation_months'] ?? null, 'basic' => $offer['basic'] ?? 0, 'allowances' => $offer['allowances'] ?? 0];
  $emp = array_filter($emp, fn($v) => $v !== null && $v !== '');
  // a_employeeSave reads its input with arg(): this request carries neither "id" nor "employee", so the form values come from here
  $_POST['employee'] = $emp; unset($_POST['id']);
  hiringPath(['how' => 'hiring', 'candidate' => (int) $c['id'], 'opening' => (int) $o['id']]); // the normal way in: no direct add rule applies
  try { $r = a_employeeSave(); } finally { hiringPath(null, true); }
  unset($_POST['employee']);
  $newId = (int) $r['id'];
  $emp['code'] = (string) val('SELECT code FROM employees WHERE id = ?', [$newId]); // the system may have given the code
  if (!empty($offer['contract_end'])) update('employees', $newId, ['contract_end' => $offer['contract_end']]);
  update('candidates', (int) $c['id'], ['employee_id' => $newId, 'updated_at' => now()]);
  insert('candidate_notes', ['candidate_id' => $c['id'], 'kind' => 'stage', 'body' => 'employee ' . $emp['code'], 'author_id' => $u['id'], 'at' => now()]);
  audit('candidate_converted', $emp['code'] ?? '', ['candidate' => (int) $c['id']]);
  $letterDoc = function_exists('rcLetterToDocuments') ? rcLetterToDocuments($c, $newId, (int) $u['id']) : null; // the accepted offer letter joins the new employee's documents
  $hired = (int) val("SELECT COUNT(*) FROM candidates WHERE opening_id = ? AND employee_id IS NOT NULL", [$o['id']]);
  if ($hired >= (int) $o['hires']) update('job_openings', (int) $o['id'], ['status' => 'filled']);
  // the work email is not made here: HR picks one of the short recommended addresses and presses Create email (modules/mailbox.php).
  // With "Gets a work email" unticked (work_email=0) the person is marked as not needing one and no card is shown.
  $mail = function_exists('mailSuggestions') && (string) arg('work_email', '1') !== '0' ? ['domain' => mailDomain(), 'enabled' => mailProviderReady(), 'suggestions' => mailSuggestions(employeeRow($newId))] : null;
  return ['employee_id' => $newId, 'activation_code' => $r['activation_code'] ?? null, 'offer_document_id' => $letterDoc, 'mailbox' => $mail];
}

/* ================= 6. end of service settlement ================= */

/** Advances still owed: approved advances minus the instalments already taken in approved or paid payroll runs.
    Kept on its own so it can read the advances ledger once that exists. */
function settlementAdvances(array $e): array {
  $out = ['amount' => 0.0, 'lines' => []];
  $paidMonths = array_column(all("SELECT DISTINCT r.month FROM payroll_runs r JOIN payroll_lines l ON l.run_id = r.id WHERE l.employee_id = ? AND r.status IN ('approved','paid')", [$e['id']]), 'month');
  foreach (all("SELECT id, data, updated_at FROM requests WHERE employee_id = ? AND type = 'advance' AND status = 'approved'", [$e['id']]) as $r) {
    $d = json_decode((string) $r['data'], true) ?: []; $n = max(1, (int) ($d['instalments'] ?? 1)); $amt = (float) ($d['amount'] ?? 0);
    $first = date('Y-m', strtotime(substr((string) $r['updated_at'], 0, 7) . '-01 +1 month'));
    $taken = 0; for ($i = 0; $i < $n; $i++) if (in_array(hpMonthAdd($first, $i), $paidMonths, true)) $taken++;
    $left = round($amt - $taken * round($amt / $n, 2), 2);
    if ($left > 0.009) { $out['lines'][] = ['request_id' => (int) $r['id'], 'amount' => $amt, 'instalments' => $n, 'taken' => $taken, 'left' => $left]; $out['amount'] += $left; }
  }
  $out['amount'] = round($out['amount'], 2);
  return $out;
}
/** What is owed to a leaver, line by line, as the company applies the Labour Law. */
function settlementCalc(array $e, ?string $lastDay, string $endedBy, ?string $noticeOn): array {
  $p = setting('payroll'); $s = hp('settlement');
  $last = $lastDay ?: ($e['left_at'] ?: today());
  $monthly = (float) $e['basic'] + (float) $e['allowances'];
  $daily = round($monthly / max(1, (float) $p['daily_divisor']), 2);
  $lines = []; $notes = [];
  // 1. salary days not yet paid: from the day after the last approved or paid payroll month up to the last day
  $lastPaid = val("SELECT MAX(r.month) FROM payroll_runs r JOIN payroll_lines l ON l.run_id = r.id WHERE l.employee_id = ? AND r.status IN ('approved','paid')", [$e['id']]);
  $from = $lastPaid ? date('Y-m-d', strtotime("$lastPaid-01 +1 month")) : (string) $e['hire_date'];
  $from = max($from, (string) $e['hire_date']);
  $days = $last >= $from ? daysBetween($from, $last) + 1 : 0;
  $lines[] = ['k' => 'unpaid_salary', 'sign' => 1, 'days' => $days, 'from' => $from, 'to' => $last, 'amount' => round($days * $daily, 2)];
  $draft = val("SELECT r.month FROM payroll_runs r JOIN payroll_lines l ON l.run_id = r.id WHERE l.employee_id = ? AND r.status IN ('draft','submitted') AND r.month >= ? ORDER BY r.month LIMIT 1", [$e['id'], substr($from, 0, 7)]);
  if ($draft) $notes[] = 'payroll_open:' . $draft;
  // 2. leave days earned and not taken, paid at the full daily rate
  $lb = leaveBalance($e);
  $unused = max(0.0, (float) $lb['entitlement'] + (float) $lb['carried'] - (float) $lb['used']);
  $lines[] = ['k' => 'unused_leave', 'sign' => 1, 'days' => $unused, 'amount' => round($unused * $daily, 2)];
  // 3. notice: the law asks for notice_days (notice_days_senior after senior_years of service)
  $years = $e['hire_date'] ? daysBetween((string) $e['hire_date'], $last) / 365.25 : 0;
  $need = $years >= (float) $s['senior_years'] ? (int) $s['notice_days_senior'] : (int) $s['notice_days'];
  $given = $noticeOn ? max(0, daysBetween($noticeOn, $last)) : 0;
  $short = in_array($endedBy, ['employee', 'company'], true) ? max(0, $need - $given) : 0;
  if ($endedBy === 'employee' && $short) $lines[] = ['k' => 'notice_shortfall', 'sign' => -1, 'days' => $short, 'need' => $need, 'given' => $given, 'amount' => round($short * $daily, 2)];
  if ($endedBy === 'company' && $short) $lines[] = ['k' => 'notice_pay', 'sign' => 1, 'days' => $short, 'need' => $need, 'given' => $given, 'amount' => round($short * $daily, 2)];
  // 4. advances still owed
  $adv = settlementAdvances($e);
  if ($adv['amount'] > 0) $lines[] = ['k' => 'advances', 'sign' => -1, 'amount' => $adv['amount'], 'detail' => $adv['lines']];
  // custody not returned is shown, not deducted (a deduction needs a decided case)
  $open = custodyOf((int) $e['id'], true);
  if ($open) $notes[] = 'custody_open:' . count($open);
  $net = round(array_sum(array_map(fn($l) => $l['sign'] * $l['amount'], $lines)), 2);
  return ['employee' => hpPerson((int) $e['id']) + ['hire_date' => $e['hire_date'], 'left_at' => $e['left_at']], 'last_day' => $last, 'ended_by' => $endedBy, 'notice_given_on' => $noticeOn,
    'monthly' => $monthly, 'daily' => $daily, 'years' => round($years, 1), 'lines' => $lines, 'net' => $net, 'owed_by_employee' => $net < 0 ? -$net : 0, 'notes' => $notes,
    'custody' => array_map(fn($c) => ['tag' => $c['tag'] ?: $c['serial'], 'name' => $c['name'], 'type' => $c['type'], 'value' => (float) $c['value']], $open),
    'leave' => ['entitlement' => $lb['entitlement'], 'carried' => $lb['carried'], 'used' => $lb['used']]];
}
function a_settlement(): array {
  $u = requireUser(); need(can($u, 'pay.view'));
  $id = (int) arg('employee_id', 0);
  if (!$id) return ['leavers' => all("SELECT e.id, e.code, e.name, e.name_ar, e.left_at, e.status, (SELECT d.id FROM documents d WHERE d.employee_id = e.id AND d.tkey = 'final_settlement' AND d.status != 'voided' ORDER BY d.id DESC LIMIT 1) AS doc_id
    FROM employees e WHERE (e.left_at IS NOT NULL AND e.left_at != '') OR e.id IN (SELECT employee_id FROM checklists WHERE kind = 'offboarding') ORDER BY e.left_at DESC"),
    'people' => all("SELECT id, code, name, name_ar FROM employees WHERE status != 'left' AND role != 'ceo' ORDER BY code")];
  $e = employeeRow($id);
  if ((int) $e['id'] === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403);
  $ended = str('ended_by', 20); if (!in_array($ended, ['employee', 'company', 'mutual', 'probation', 'contract_end'], true)) $ended = 'employee';
  $calc = settlementCalc($e, hpDate('last_day', false), $ended, hpDate('notice_given_on', false));
  $doc = one("SELECT id, number, status, meta FROM documents WHERE employee_id = ? AND tkey = 'final_settlement' AND status != 'voided' ORDER BY id DESC LIMIT 1", [$id]);
  if ($doc) { $m = json_decode((string) $doc['meta'], true) ?: []; $doc['saved'] = $m['settlement'] ?? null; unset($doc['meta']); }
  return ['calc' => $calc, 'document' => $doc, 'can_issue' => can($u, 'docs.issue')];
}
/** Keep the breakdown in the final settlement document (issue it with this amount when HR asks and none exists yet). */
function a_settlementSave(): array {
  $u = requireUser(); need(can($u, 'pay.view'));
  $e = employeeRow((int) arg('employee_id'));
  if ((int) $e['id'] === (int) $u['id']) fail('not_self', 403);
  if ($e['role'] === 'ceo' && $u['role'] !== 'ceo') fail('ceo_only', 403);
  $ended = str('ended_by', 20); if (!in_array($ended, ['employee', 'company', 'mutual', 'probation', 'contract_end'], true)) $ended = 'employee';
  $calc = settlementCalc($e, hpDate('last_day', false), $ended, hpDate('notice_given_on', false));
  $keep = $calc; unset($keep['employee']); $keep['saved_at'] = now(); $keep['saved_by'] = $u['id'];
  $doc = one("SELECT * FROM documents WHERE employee_id = ? AND tkey = 'final_settlement' AND status != 'voided' ORDER BY id DESC LIMIT 1", [$e['id']]);
  if (!$doc) {
    if (!arg('issue')) fail('no_document', 409);
    need(can($u, 'docs.issue'));
    $docId = issueDocument('final_settlement', (int) $e['id'], ['last_day' => $calc['last_day'], 'settlement_amount' => money(max(0, $calc['net'])), 'settlement' => $keep], null, (int) $u['id']);
  } else {
    $docId = (int) $doc['id'];
    $m = json_decode((string) $doc['meta'], true) ?: []; $m['settlement'] = $keep;
    q('UPDATE documents SET meta = ? WHERE id = ?', [json_encode($m, JSON_UNESCAPED_UNICODE), $docId]);
  }
  audit('settlement_saved', $e['code'], ['net' => $calc['net'], 'document' => $docId]);
  return ['document_id' => $docId, 'net' => $calc['net']];
}

/* ================= 7. template editor ================= */

/** Strip anything that can run code from a template body: scripts, frames, event attributes and javascript: links. */
function templateClean(string $html): string {
  if (trim($html) === '') return '';
  $doc = new DOMDocument();
  $prev = libxml_use_internal_errors(true);
  $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
  libxml_clear_errors(); libxml_use_internal_errors($prev);
  $xp = new DOMXPath($doc);
  foreach (['script', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'base', 'link', 'meta', 'style', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'template', 'noscript'] as $tag)
    foreach (iterator_to_array($doc->getElementsByTagName($tag)) as $n) $n->parentNode?->removeChild($n);
  foreach (iterator_to_array($xp->query('//*')) as $n) {
    foreach (iterator_to_array($n->attributes) as $a) {
      $name = strtolower($a->name); $v = strtolower(preg_replace('/[\s\x00-\x1f\x7f]+/', '', html_entity_decode($a->value, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
      $isUrl = in_array($name, ['href', 'src', 'action', 'formaction', 'xlink:href', 'background', 'poster', 'srcset', 'data'], true);
      if (str_starts_with($name, 'on') || $name === 'srcdoc' || ($isUrl && preg_match('/^(javascript|vbscript|data:(?!image\/(png|jpe?g|gif|webp);))/', $v))
        || ($name === 'style' && preg_match('/url\(|expression|javascript:|@import|behavior/', $v))) $n->removeAttribute($a->name);
    }
  }
  $root = $doc->getElementById('__root') ?: $xp->query('//div[@id="__root"]')->item(0);
  $out = ''; foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
  return $out;
}
/** Placeholders a template can use. */
function templatePlaceholders(): array {
  $v = array_keys(docVars(['id' => 0, 'name' => '', 'name_ar' => '', 'code' => '', 'department_id' => null, 'manager_id' => null]));
  return array_values(array_unique(array_merge($v, ['number', 'contract_end', 'old_end', 'new_end', 'last_day', 'settlement_amount', 'addressed_to', 'effective_date', 'new_title', 'new_basic', 'new_allowances', 'change_reason'])));
}
function templateEditorSave(): array {
  $u = requireUser(); need(can($u, 'docs.issue'));
  $id = (int) arg('id', 0);
  $old = $id ? one('SELECT * FROM doc_templates WHERE id = ?', [$id]) : null;
  if ($id && !$old) fail('not_found', 404);
  // contract templates now live in the contract template library (modules/legal.php): versions there go through the lawyer and the CEO
  if ($old && function_exists('legalMigrate') && val('SELECT COUNT(*) FROM contract_templates WHERE doc_template_id = ?', [$id])) fail('in_library', 409);
  $row = ['title' => str('title', 200), 'title_ar' => str('title_ar', 200), 'body' => templateClean((string) arg('body', '')), 'body_en' => templateClean((string) arg('body_en', '')),
    'prefix' => strtoupper(preg_replace('/[^A-Za-z]/', '', str('prefix', 10))) ?: ($old['prefix'] ?? 'DOC'), 'active' => arg('active', 1) ? 1 : 0];
  if ($old) $row['signers'] = arg('signers') !== null ? str('signers', 100) : $old['signers']; else $row['signers'] = str('signers', 100);
  if ($row['title'] === '' && $row['title_ar'] === '') fail('missing_title');
  if (trim(strip_tags($row['body'])) === '') fail('missing_body');
  if ($old) {
    // keep the text before the first edit as version 1, so nothing written earlier is lost
    if (!val('SELECT COUNT(*) FROM doc_template_versions WHERE template_id = ?', [$id]))
      insert('doc_template_versions', ['template_id' => $id, 'version' => (int) ($old['version'] ?? 1), 'title' => $old['title'], 'title_ar' => $old['title_ar'], 'body' => $old['body'], 'body_en' => $old['body_en'] ?? null, 'saved_by' => null, 'saved_at' => now(), 'note' => 'before the first edit']);
    $ver = (int) val('SELECT MAX(version) FROM doc_template_versions WHERE template_id = ?', [$id]) + 1;
    update('doc_templates', $id, $row + ['version' => $ver]);
  } else { $ver = 1; $id = insert('doc_templates', $row + ['tkey' => 'custom_' . bin2hex(random_bytes(4)), 'unlocks' => '', 'version' => 1]); }
  insert('doc_template_versions', ['template_id' => $id, 'version' => $ver, 'title' => $row['title'], 'title_ar' => $row['title_ar'], 'body' => $row['body'], 'body_en' => $row['body_en'], 'saved_by' => $u['id'], 'saved_at' => now(), 'note' => str('note', 300)]);
  audit('template_saved', $row['title_ar'] ?: $row['title'], ['template' => $id, 'version' => $ver]);
  return ['id' => $id, 'version' => $ver];
}
function a_templateVersions(): array {
  $u = requireUser(); need(can($u, 'docs.issue'));
  $id = (int) arg('id');
  return ['versions' => all('SELECT v.*, e.name AS by_name, e.name_ar AS by_name_ar FROM doc_template_versions v LEFT JOIN employees e ON e.id = v.saved_by WHERE v.template_id = ? ORDER BY v.version DESC', [$id]),
    'placeholders' => templatePlaceholders()];
}

/* ================= 8. client contacts, documents and renewal ================= */

/** Added to the client page (a_client). */
function clientExtras(array $d, array $u): array {
  $mark = one('SELECT m.*, e.name AS by_name FROM client_marks m LEFT JOIN employees e ON e.id = m.marked_by WHERE m.deal_id = ? AND m.cleared_at IS NULL ORDER BY m.id DESC LIMIT 1', [$d['id']]);
  return ['contacts' => all('SELECT * FROM client_contacts WHERE deal_id = ? ORDER BY is_primary DESC, id', [$d['id']]),
    'client_docs' => all('SELECT d.id, d.title, d.kind, d.mime, d.uploaded_at, e.name AS by_name, e.name_ar AS by_name_ar FROM client_docs d LEFT JOIN employees e ON e.id = d.uploaded_by WHERE d.deal_id = ? ORDER BY d.id DESC', [$d['id']]),
    'renewal_date' => $d['renewal_date'] ?? null, 'mark' => $mark, 'can_mark' => can($u, 'deals.manage') && ((int) $d['owner_id'] !== (int) $u['id'] || $u['role'] === 'ceo'),
    'clawback_months' => clawbackMonths()];
}
function clientDeal(array $u): array { $d = dealRow((int) arg('deal_id')); need($d['status'] === 'won', 'wrong_status', 409); need(canSeeClient($u, $d)); return $d; }
function a_clientContactSave(): array {
  $u = requireUser(); $d = clientDeal($u);
  $id = (int) arg('id', 0);
  if ($id && !one('SELECT id FROM client_contacts WHERE id = ? AND deal_id = ?', [$id, $d['id']])) fail('not_found', 404);
  $row = ['name' => str('name', 150), 'role' => str('role', 100), 'phone' => str('phone', 40), 'email' => str('email', 190), 'notes' => str('notes', 300), 'is_primary' => arg('is_primary') ? 1 : 0];
  if ($row['name'] === '') fail('missing_name');
  if ($row['phone'] === '' && $row['email'] === '') fail('missing_phone');
  if ($row['email'] !== '' && !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) fail('bad_email');
  if ($row['is_primary']) q('UPDATE client_contacts SET is_primary = 0 WHERE deal_id = ?', [$d['id']]);
  if ($id) update('client_contacts', $id, $row); else $id = insert('client_contacts', $row + ['deal_id' => $d['id'], 'created_by' => $u['id'], 'created_at' => now()]);
  audit('client_contact_saved', $d['number'], ['contact' => $id]);
  return ['id' => $id];
}
function a_clientContactDelete(): array {
  $u = requireUser(); $d = clientDeal($u);
  q('DELETE FROM client_contacts WHERE id = ? AND deal_id = ?', [(int) arg('id'), $d['id']]);
  audit('client_contact_deleted', $d['number'], ['contact' => (int) arg('id')]);
  return [];
}
function a_clientDocUpload(): array {
  $u = requireUser(); $d = clientDeal($u);
  $title = str('title', 200); if ($title === '') fail('missing_title');
  $kind = str('kind', 30); if (!in_array($kind, ['contract', 'commercial_register', 'tax_card', 'id', 'bank', 'other'], true)) $kind = 'other';
  [$file, $mime] = hpUpload('clients', 'client' . $d['id'] . '-' . $kind);
  $id = insert('client_docs', ['deal_id' => $d['id'], 'title' => $title, 'kind' => $kind, 'file' => $file, 'mime' => $mime, 'uploaded_by' => $u['id'], 'uploaded_at' => now()]);
  audit('client_doc_uploaded', $d['number'], ['doc' => $id, 'kind' => $kind]);
  return ['id' => $id];
}
function a_clientDocFile(): void {
  $u = requireUser();
  $x = one('SELECT * FROM client_docs WHERE id = ?', [(int) ($_GET['id'] ?? 0)]); if (!$x) fail('not_found', 404);
  need(canSeeClient($u, dealRow((int) $x['deal_id'])));
  hpSendFile($x['file'], $x['mime'], $x['kind']);
}
function a_clientDocDelete(): array {
  $u = requireUser(); $d = clientDeal($u);
  $x = one('SELECT * FROM client_docs WHERE id = ? AND deal_id = ?', [(int) arg('id'), $d['id']]); if (!$x) fail('not_found', 404);
  need((int) $x['uploaded_by'] === (int) $u['id'] || can($u, 'deals.manage'));
  q('DELETE FROM client_docs WHERE id = ?', [$x['id']]);
  audit('client_doc_deleted', $d['number'], ['doc' => (int) $x['id'], 'title' => $x['title']]);
  return [];
}
function a_clientRenewalSave(): array {
  $u = requireUser(); $d = clientDeal($u);
  $date = hpDate('renewal_date', false);
  update('deals', (int) $d['id'], ['renewal_date' => $date, 'updated_at' => now()]);
  audit('client_renewal_set', $d['number'], ['from' => $d['renewal_date'] ?? null, 'to' => $date]);
  return ['renewal_date' => $date];
}
function renewalReminders(): void {
  $days = array_map('intval', (array) hp('renewal_remind_days')); rsort($days);
  $sms = array_map('intval', array_column(all("SELECT id FROM employees WHERE role = 'sales_manager' AND status != 'left'"), 'id'));
  foreach (all("SELECT * FROM deals WHERE status = 'won' AND renewal_date IS NOT NULL AND renewal_date != ''") as $d) {
    $left = daysBetween(today(), $d['renewal_date']);
    $step = $left < 0 ? 'passed' : null;
    if ($step === null) { foreach ($days as $x) if ($left <= $x) $step = (string) $x; }
    if ($step === null || !hpOnce("renewal:{$d['id']}:{$d['renewal_date']}:$step")) continue;
    if ($step !== 'passed') foreach ($days as $x) if ($x > (int) $step) hpOnce("renewal:{$d['id']}:{$d['renewal_date']}:$x");
    $who = array_unique(array_filter(array_merge([(int) $d['am_id']], $sms)));
    foreach ($who as $w) notify((int) $w, tx(($left < 0 ? 'Client contract renewal date passed: ' : 'Client contract renews in ' . $left . ' days: ') . $d['client'], ($left < 0 ? 'ميعاد تجديد عقد العميل عدى: ' : 'عقد العميل بيتجدد بعد ' . $left . ' يوم: ') . $d['client']), tx('Renewal date ' . $d['renewal_date'], 'ميعاد التجديد ' . $d['renewal_date']), '#/client/' . $d['id']);
  }
}

/* ================= 9. commission clawback ================= */

/** commission.clawback_months: 0 means off (a CEO decision). */
function clawbackMonths(): int { return max(0, (int) (setting('commission')['clawback_months'] ?? 0)); }
function a_clawbackSetting(): array {
  $u = requireUser(); if ($u['role'] !== 'ceo') fail('ceo_only', 403);
  $n = max(0, min(24, (int) arg('months', 0)));
  $c = setting('commission', []); $c['clawback_months'] = $n; setSetting('commission', $c);
  audit('clawback_months_set', '', ['months' => $n]);
  return ['months' => $n];
}
/** The first payroll month that is still open on or after a month. */
function clawbackMonthFrom(string $month): string {
  $m = $month; $guard = 0;
  while ($guard++ < 24 && val("SELECT COUNT(*) FROM payroll_runs WHERE month = ? AND status IN ('submitted','approved','paid')", [$m])) $m = hpMonthAdd($m, 1);
  return $m;
}
/** Sales manager or CEO marks a won merchant as left or not paying (or clears the mark before the clawback is paid). */
function a_clientMark(): array {
  $u = requireUser(); need(can($u, 'deals.manage'));
  $d = dealRow((int) arg('deal_id')); need($d['status'] === 'won', 'wrong_status', 409);
  if ((int) $d['owner_id'] === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403);
  $open = one('SELECT * FROM client_marks WHERE deal_id = ? AND cleared_at IS NULL ORDER BY id DESC LIMIT 1', [$d['id']]);
  if (arg('clear')) {
    if (!$open) fail('wrong_status', 409);
    if ($open['clawback_month'] && val("SELECT COUNT(*) FROM payroll_runs WHERE month = ? AND status IN ('approved','paid')", [$open['clawback_month']])) fail('already_paid', 409);
    update('client_marks', (int) $open['id'], ['cleared_at' => now(), 'cleared_by' => $u['id']]);
    audit('client_mark_cleared', $d['number']);
    return [];
  }
  if ($open) fail('already_marked', 409);
  $kind = str('kind', 20); if (!in_array($kind, ['left', 'unpaid'], true)) fail('bad_kind');
  $note = str('note', 500); if ($note === '') fail('missing_note');
  $n = clawbackMonths();
  $cm = $n > 0 ? clawbackMonthFrom(date('Y-m')) : null;
  insert('client_marks', ['deal_id' => $d['id'], 'kind' => $kind, 'note' => $note, 'months' => $n, 'clawback_month' => $cm, 'marked_by' => $u['id'], 'marked_at' => now()]);
  audit('client_marked', $d['number'], ['kind' => $kind, 'clawback_months' => $n, 'month' => $cm]);
  if ($n > 0) foreach (array_unique(array_filter([(int) $d['owner_id'], (int) $d['am_id']])) as $w)
    notify($w, tx('Commission clawback: ' . $d['client'], 'استرجاع عمولة: ' . $d['client']), tx('Marked as ' . ($kind === 'left' ? 'left' : 'not paying') . '. Commission paid for it in the last ' . $n . ' months comes back in the ' . $cm . ' payroll.', 'اتعلم عليه ' . ($kind === 'left' ? 'إنه مشي' : 'إنه مش بيدفع') . '. العمولة اللي اتصرفت عليه في آخر ' . $n . ' شهور هترجع في مرتبات ' . $cm . '.'), '#/client/' . $d['id']);
  if ($u['role'] !== 'ceo') notifyRole('ceo', tx('Client marked ' . $kind . ': ' . $d['client'], 'عميل اتعلم عليه: ' . $d['client']), tx('By ' . nameEn($u) . ($n ? ', clawback ' . $n . ' months' : ''), 'بواسطة ' . nameAr($u) . ($n ? '، استرجاع ' . $n . ' شهور' : '')), '#/client/' . $d['id']);
  return ['clawback_month' => $cm];
}
/** Called by payLine(): commission this person was paid for a marked merchant in the N months before the clawback month,
    taken back as its own line in that month's payroll. */
function clawbackDeductions(array $e, string $month): array {
  $out = [];
  foreach (all("SELECT m.*, d.client FROM client_marks m JOIN deals d ON d.id = m.deal_id WHERE m.cleared_at IS NULL AND m.months > 0 AND m.clawback_month = ?", [$month]) as $m) {
    $from = hpMonthAdd($month, -(int) $m['months']); $sum = 0.0;
    foreach (all("SELECT l.data FROM payroll_lines l JOIN payroll_runs r ON r.id = l.run_id WHERE l.employee_id = ? AND r.status IN ('approved','paid') AND r.month >= ? AND r.month < ?", [$e['id'], $from, $month]) as $l) {
      $data = json_decode((string) $l['data'], true) ?: [];
      foreach ($data['details']['commission']['lines'] ?? [] as $x) if ((int) ($x['deal_id'] ?? 0) === (int) $m['deal_id']) $sum += (float) ($x['amount'] ?? 0);
    }
    if ($sum > 0) $out[] = ['k' => 'commission_clawback', 'amount' => round($sum, 2), 'note' => $m['client'] . ' · ' . $m['months']];
  }
  return $out;
}

/* ================= reminders and demo data ================= */

/** Runs with the other reminders (tick). */
function hrplusReminders(): void {
  contractReminders(); trainingReminders(); renewalReminders();
  if (function_exists('interviewReminders')) interviewReminders(); // the morning of, one hour before, and the score afterwards (modules/recruit.php)
  foreach (all("SELECT DISTINCT employee_id FROM checklists WHERE kind = 'offboarding' AND done_at IS NULL AND item LIKE 'Return laptop%'") as $r) custodyAutoTick((int) $r['employee_id']);
}

/** Invented demo records for trying the pages. */
function hrplusSeed(): void {
  $id = fn(string $code) => (int) val('SELECT id FROM employees WHERE code = ?', [$code]);
  $hr = $id('S-002'); $ago = fn(string $s) => date('Y-m-d', strtotime($s));
  update('employees', $id('S-008'), ['contract_end' => $ago('+40 days')]);
  update('employees', $id('S-007'), ['contract_end' => $ago('+8 months')]);
  foreach ([['laptop', 'LT-001', 'SN-DEMO-1001', 'Demo laptop 14 inch', 18000], ['phone', 'PH-001', 'IMEI-DEMO-2001', 'Demo Android phone', 6500], ['sim', 'SIM-001', '', 'Demo company SIM', 0],
    ['keys', 'KEY-HUB-01', '', 'Maadi hub keys (demo)', 0], ['laptop', 'LT-002', 'SN-DEMO-1002', 'Demo laptop 15 inch', 21000]] as [$type, $tag, $serial, $name, $value])
    insert('assets', ['type' => $type, 'tag' => $tag, 'serial' => $serial, 'name' => $name, 'value' => $value, 'status' => 'available', 'created_by' => $hr, 'created_at' => now()]);
  foreach ([['PH-001', 'S-007', 'New, in its box'], ['KEY-HUB-01', 'S-007', 'Two keys on one ring'], ['LT-001', 'S-006', 'Good, small scratch on the lid']] as [$tag, $code, $cond]) {
    $aid = (int) val('SELECT id FROM assets WHERE tag = ?', [$tag]);
    insert('asset_custody', ['asset_id' => $aid, 'employee_id' => $id($code), 'out_on' => $ago('-60 days'), 'out_condition' => $cond, 'out_by' => $hr, 'created_at' => now()] + ($tag === 'LT-001' ? ['ack_at' => now()] : []));
    update('assets', $aid, ['status' => 'assigned']);
  }
  insert('trainings', ['employee_id' => $id('S-007'), 'name' => 'First aid at work (demo)', 'provider' => 'Demo Training Centre', 'start_on' => $ago('-11 months'), 'end_on' => $ago('-11 months'), 'hours' => 8,
    'cert_expiry' => $ago('+20 days'), 'created_by' => $hr, 'created_at' => now()]);
  insert('trainings', ['employee_id' => $id('S-006'), 'name' => 'Consultative selling (demo)', 'provider' => 'Demo Sales Academy', 'start_on' => $ago('-3 months'), 'end_on' => $ago('-3 months'), 'hours' => 12, 'created_by' => $hr, 'created_at' => now()]);
  $sup = (int) val("SELECT id FROM departments WHERE name LIKE 'Customer%'");
  insert('job_openings', ['title' => 'Customer Support Agent', 'title_ar' => 'أخصائي خدمة عملاء', 'job_key' => 'qc_agent', 'department_id' => $sup, 'hires' => 1, 'hiring_manager_id' => $id('S-001'), 'status' => 'open',
    'notes' => 'Phone and chat support for merchants (demo).', 'location' => 'Nasr City, Cairo', 'about' => 'Help our merchants by phone and chat, follow up on their shipments and solve problems with a smile. Arabic and good English.',
    'about_ar' => 'هتساعد التجار بالتليفون والشات، وتتابع شحناتهم وتحل مشاكلهم بابتسامة. عربي وإنجليزي كويس.', 'public_state' => 'live', 'public_slug' => bin2hex(random_bytes(5)), 'published_by' => $id('S-001'), 'published_at' => now(), 'created_by' => $hr, 'created_at' => now()]);
  $dept = (int) val("SELECT id FROM departments WHERE name LIKE 'Sales%'");
  $op = insert('job_openings', ['title' => 'Junior Sales Executive', 'job_key' => 'junior_sales', 'department_id' => $dept, 'hires' => 2, 'hiring_manager_id' => $id('S-004'), 'status' => 'open', 'notes' => 'Two new people for the Giza area (demo).', 'location' => 'Giza', 'about' => 'Visit online shops and stores in Giza and win them as Shiply merchants. Field work with a monthly commission.',
    'about_ar' => 'هتزور المتاجر الأونلاين والمحلات في الجيزة وتكسبهم كتجار مع شيبلي. شغل ميداني بعمولة شهرية.', 'public_state' => 'live', 'public_slug' => bin2hex(random_bytes(5)), 'published_by' => $id('S-001'), 'published_at' => now(), 'created_by' => $hr, 'created_at' => now()]);
  foreach ([['Demo Candidate One', 'مرشح تجريبي ١', 'applied'], ['Demo Candidate Two', 'مرشح تجريبي ٢', 'interview'], ['Demo Candidate Three', 'مرشح تجريبي ٣', 'screening']] as $i => [$n, $na, $st])
    insert('candidates', ['opening_id' => $op, 'name' => $n, 'name_ar' => $na, 'phone' => '0100000010' . $i, 'email' => 'candidate' . ($i + 1) . '@example.com', 'source' => 'referral', 'stage' => $st, 'created_by' => $hr, 'created_at' => now(), 'updated_at' => now()]);
}
