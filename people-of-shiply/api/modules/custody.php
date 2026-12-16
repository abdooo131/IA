<?php
// People of Shiply: custody receipts, the equipment register and the issues log.
// HR or admin types or scans a serial number, picks the person, and the system fills the rest: the asset, the person's
// full name, national ID, job and department. A numbered receipt (CUS-2026-0001) is printed in Arabic or English, signed,
// and the signed scan is uploaded to it. A return prints a return receipt (RET-2026-0001).
// Each item keeps its history: every holder, the condition at hand over and return, and issues with their cost.
// A cost the policy may charge to the person is only recorded and listed for the CEO to decide: nothing is deducted here.
// The basic hand over, return and acknowledgement live in hrplus.php (section 2); this file adds to them.
declare(strict_types=1);

const ISSUE_STATUSES = ['open', 'repaired', 'written_off'];

function custodyMigrate(): void {
  $pk = isMysql() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
  $engine = isMysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
  addColumn('assets', 'phone_number', 'VARCHAR(40)');   // the line number of a company SIM or phone (shown as the holder's company phone)
  addColumn('assets', 'imei', 'VARCHAR(40)');
  addColumn('assets', 'accessories', 'VARCHAR(300)');   // charger, bag, case...
  addColumn('assets', 'cond', 'VARCHAR(300)');          // the last known condition (from the last hand over or return)
  addColumn('asset_custody', 'receipt_id', 'INT');      // the receipt signed when it was handed over
  addColumn('asset_custody', 'return_receipt_id', 'INT');
  addColumn('asset_custody', 'accessories', 'VARCHAR(300)');
  addColumn('asset_custody', 'value_out', 'DOUBLE');    // the value written on the receipt
  db()->exec("CREATE TABLE IF NOT EXISTS custody_receipts (id $pk, number VARCHAR(30) NOT NULL UNIQUE, kind VARCHAR(10) NOT NULL, employee_id INT NOT NULL,
    created_by INT, created_at VARCHAR(20), scan_file VARCHAR(300), scan_mime VARCHAR(60), scan_at VARCHAR(20), scan_by INT)$engine");
  db()->exec("CREATE TABLE IF NOT EXISTS asset_issues (id $pk, asset_id INT NOT NULL, custody_id INT, employee_id INT, on_date VARCHAR(10), description VARCHAR(1000),
    cost DOUBLE DEFAULT 0, status VARCHAR(20) DEFAULT 'open', charge INT DEFAULT 0, note VARCHAR(500), photo_file VARCHAR(300), photo_mime VARCHAR(60),
    ceo_decision VARCHAR(20), ceo_note VARCHAR(500), decided_by INT, decided_at VARCHAR(20), created_by INT, created_at VARCHAR(20), updated_by INT, updated_at VARCHAR(20))$engine");
  db()->exec("CREATE TABLE IF NOT EXISTS asset_log (id $pk, asset_id INT NOT NULL, kind VARCHAR(30), detail VARCHAR(500), by_id INT, at VARCHAR(20))$engine");
  if (setting('custody_terms') === null) setSetting('custody_terms', custodyTermsDefault());
  custodyBackfill();
}
/** Draft wording for the receipt (the CEO approves it; until then the paper says DRAFT). */
function custodyTermsDefault(): array {
  return ['approved' => false, 'approved_by' => null, 'approved_at' => null,
    'ar' => "1. أتعهد بالمحافظة على العهدة واستخدامها في أغراض العمل فقط.\n2. أتعهد بردها بنفس الحالة (مع مراعاة الاستهلاك العادي) عند انتهاء خدمتي أو عند طلب الشركة.\n3. أكون مسؤولا عن فقدها أو تلفها الناتج عن سوء الاستخدام أو الإهمال، وفقا لأحكام القانون ولوائح الشركة.\n4. أبلغ الموارد البشرية فورا بأي عطل أو فقد أو سرقة.",
    'en' => "1. I will look after this custody and use it for work only.\n2. I will return it in the same condition (normal wear accepted) when my service ends or whenever the company asks.\n3. I am responsible for loss or damage caused by misuse or neglect, according to the law and the company's policies.\n4. I will tell HR straight away about any fault, loss or theft."];
}
function custodyTerms(): array { return array_replace(custodyTermsDefault(), setting('custody_terms') ?: []); }

/** Custody records from before receipts existed get one receipt each, so every item can be printed and signed. */
function custodyBackfill(): void {
  try { $rows = all('SELECT id, employee_id, out_by, created_at FROM asset_custody WHERE receipt_id IS NULL AND back_on IS NULL ORDER BY id'); } catch (Throwable $e) { return; }
  foreach ($rows as $c) {
    $rid = newReceipt('out', (int) $c['employee_id'], $c['out_by'] ? (int) $c['out_by'] : null);
    q('UPDATE asset_custody SET receipt_id = ? WHERE id = ?', [$rid, $c['id']]);
  }
}
function newReceipt(string $kind, int $empId, ?int $by): int {
  $prefix = ($kind === 'out' ? 'CUS-' : 'RET-') . date('Y') . '-';
  for ($try = 0; $try < 5; $try++) {
    $last = (string) val('SELECT number FROM custody_receipts WHERE number LIKE ? ORDER BY number DESC LIMIT 1', [$prefix . '%']);
    $n = $last ? (int) substr($last, -4) + 1 + $try : 1 + $try;
    try { return insert('custody_receipts', ['number' => $prefix . sprintf('%04d', $n), 'kind' => $kind, 'employee_id' => $empId, 'created_by' => $by, 'created_at' => now()]); }
    catch (PDOException $ex) { continue; } // someone took the number a moment ago
  }
  fail('save_failed', 500);
}
function receiptRow(int $id): array { $r = one('SELECT * FROM custody_receipts WHERE id = ?', [$id]); if (!$r) fail('not_found', 404); return $r; }
function canSeeReceipt(array $u, array $r): bool { return canManageAssets($u) || $u['role'] === 'ceo' || (int) $r['employee_id'] === (int) $u['id']; }
function assetLog(int $assetId, string $kind, string $detail, ?int $by): void { insert('asset_log', ['asset_id' => $assetId, 'kind' => $kind, 'detail' => mb_substr($detail, 0, 500), 'by_id' => $by, 'at' => now()]); }

/** One custody line with its paper trail: handed over, confirmed in the app, signed paper received, returned. */
function custodyDecorate(array $c): array {
  $r = !empty($c['receipt_id']) ? one('SELECT number, scan_file, scan_at FROM custody_receipts WHERE id = ?', [$c['receipt_id']]) : null;
  $b = !empty($c['return_receipt_id']) ? one('SELECT number, scan_file, scan_at FROM custody_receipts WHERE id = ?', [$c['return_receipt_id']]) : null;
  $c['receipt_no'] = $r['number'] ?? null; $c['signed'] = !empty($r['scan_file']); $c['signed_at'] = $r['scan_at'] ?? null;
  $c['return_receipt_no'] = $b['number'] ?? null; $c['return_signed'] = !empty($b['scan_file']);
  $c['state'] = $c['back_on'] ? 'returned' : ($c['signed'] ? 'signed' : ($c['ack_at'] ? 'confirmed' : 'handed'));
  return $c;
}

/** Find an asset by what HR types or scans: tag, serial or IMEI (exact first, then a part of it). */
function a_assetFind(): array {
  $u = requireUser(); need(canManageAssets($u) || $u['role'] === 'ceo');
  $q = trim(westernDigits(str('q', 80))); if ($q === '') return ['asset' => null, 'matches' => []];
  $a = one('SELECT * FROM assets WHERE LOWER(tag) = ? OR LOWER(serial) = ? OR LOWER(imei) = ? ORDER BY id LIMIT 1', array_fill(0, 3, strtolower($q)));
  $m = $a ? [] : all('SELECT id, type, tag, serial, imei, name, status FROM assets WHERE LOWER(tag) LIKE ? OR LOWER(serial) LIKE ? OR LOWER(imei) LIKE ? OR LOWER(name) LIKE ? ORDER BY id LIMIT 8', array_fill(0, 4, '%' . strtolower($q) . '%'));
  if ($a) {
    $h = one('SELECT c.id, c.out_on, e.id AS employee_id, e.code, e.name, e.name_ar FROM asset_custody c JOIN employees e ON e.id = c.employee_id WHERE c.asset_id = ? AND c.back_on IS NULL', [$a['id']]);
    $a['holder'] = $h;
  }
  return ['asset' => $a, 'matches' => $m];
}
/** The person picked on the hand over form, with what the receipt needs (HR and admin only). */
function a_custodyPerson(): array {
  $u = requireUser(); need(canManageAssets($u) || $u['role'] === 'ceo');
  $e = employeeRow((int) arg('employee_id'));
  $d = one('SELECT name, name_ar FROM departments WHERE id = ?', [$e['department_id']]);
  $nid = (string) ($e['national_id'] ?? '');
  return ['person' => ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title'], 'dept' => $d['name'] ?? '', 'dept_ar' => $d['name_ar'] ?? '',
    'has_national_id' => $nid !== '', 'national_id_tail' => $nid !== '' ? mb_substr($nid, -4) : null, 'holds' => count(custodyOf((int) $e['id'], true))]];
}

/** Hand over one or several items in one receipt. Items are existing assets (asset_id) or a new one typed on the form (new). */
function a_custodyGive(): array {
  $u = requireUser(); need(canManageAssets($u));
  $e = employeeRow((int) arg('employee_id'));
  if ($e['status'] === 'left') fail('bad_employee');
  if ((int) $e['id'] === (int) $u['id']) fail('not_self', 403);
  $on = hpDate('date');
  $items = arg('items', []); if (!is_array($items) || !$items) fail('no_items');
  if (count($items) > 10) fail('too_many');
  $plan = [];
  foreach ($items as $it) {
    if (!is_array($it)) fail('no_items');
    if (!empty($it['new']) && is_array($it['new'])) {
      $n = $it['new']; $type = (string) ($n['type'] ?? ''); if (!in_array($type, ASSET_TYPES, true)) fail('bad_type');
      $row = ['type' => $type, 'tag' => mb_substr(trim((string) ($n['tag'] ?? '')), 0, 60), 'serial' => mb_substr(trim(westernDigits((string) ($n['serial'] ?? ''))), 0, 80), 'name' => mb_substr(trim((string) ($n['name'] ?? '')), 0, 200),
        'value' => max(0, round((float) westernDigits((string) ($n['value'] ?? 0)), 2)), 'imei' => mb_substr(trim(westernDigits((string) ($n['imei'] ?? ''))), 0, 40) ?: null,
        'accessories' => mb_substr(trim((string) ($n['accessories'] ?? '')), 0, 300) ?: null];
      if (($n['phone_number'] ?? '') !== '') { $p = normPhone((string) $n['phone_number']); if ($p === null) fail('bad_phone'); $row['phone_number'] = $p; }
      if ($row['tag'] === '' && $row['serial'] === '') fail('missing_tag');
      if ($row['tag'] !== '' && val('SELECT COUNT(*) FROM assets WHERE tag = ?', [$row['tag']])) fail('tag_taken');
      if ($row['serial'] !== '' && val('SELECT COUNT(*) FROM assets WHERE LOWER(serial) = ?', [strtolower($row['serial'])])) fail('serial_taken');
      $plan[] = ['new' => $row, 'cond' => trim((string) ($it['condition'] ?? '')), 'acc' => $row['accessories']];
    } else {
      $a = assetRow((int) ($it['asset_id'] ?? 0));
      if ($a['status'] !== 'available') fail('wrong_status', 409);
      $cond = mb_substr(trim((string) ($it['condition'] ?? '')), 0, 300) ?: (string) ($a['cond'] ?? '');
      $acc = array_key_exists('accessories', $it) ? (mb_substr(trim((string) $it['accessories']), 0, 300) ?: null) : ($a['accessories'] ?: null);
      $plan[] = ['asset' => $a, 'cond' => $cond, 'acc' => $acc];
    }
  }
  foreach ($plan as $p) if ($p['cond'] === '') fail('missing_condition');
  $ids = array_filter(array_map(fn($p) => isset($p['asset']) ? (int) $p['asset']['id'] : 0, $plan)); if (count($ids) !== count(array_unique($ids))) fail('wrong_status', 409);
  db()->beginTransaction();
  try {
    $rid = newReceipt('out', (int) $e['id'], (int) $u['id']); $made = [];
    foreach ($plan as $p) {
      if (isset($p['new'])) { $aid = insert('assets', $p['new'] + ['status' => 'available', 'created_by' => $u['id'], 'created_at' => now()]); assetLog($aid, 'created', 'value ' . $p['new']['value'], (int) $u['id']); $a = assetRow($aid); }
      else $a = $p['asset'];
      $cid = insert('asset_custody', ['asset_id' => $a['id'], 'employee_id' => $e['id'], 'out_on' => $on, 'out_condition' => $p['cond'], 'out_by' => $u['id'], 'created_at' => now(),
        'receipt_id' => $rid, 'accessories' => $p['acc'], 'value_out' => (float) $a['value']]);
      update('assets', (int) $a['id'], ['status' => 'assigned', 'cond' => $p['cond']]);
      $made[] = $cid;
      audit('asset_handed_over', $e['code'], ['asset' => $a['tag'] ?: $a['serial'], 'condition' => $p['cond'], 'receipt' => $rid]);
    }
    db()->commit();
  } catch (Throwable $ex) { db()->rollBack(); throw $ex; }
  $r = receiptRow($rid);
  notify((int) $e['id'], tx('Please confirm what you received (' . $r['number'] . ')', 'من فضلك أكد استلام العهدة (' . $r['number'] . ')'), tx(count($made) . ' item(s). Sign the paper receipt too.', count($made) . ' حاجة. وامضي على إيصال الاستلام الورقي كمان.'), '#/assets');
  return ['receipt_id' => $rid, 'number' => $r['number'], 'custody_ids' => $made];
}

/** What a receipt prints: the company, the person (full national ID, read only for this print), the items, the terms. */
function a_custodyReceipt(): array {
  $u = requireUser();
  $r = receiptRow((int) arg('id'));
  need(canSeeReceipt($u, $r));
  $e = employeeRow((int) $r['employee_id']);
  $d = one('SELECT name, name_ar FROM departments WHERE id = ?', [$e['department_id']]);
  $col = $r['kind'] === 'out' ? 'receipt_id' : 'return_receipt_id';
  $items = array_map(fn($c) => ['type' => $c['type'], 'name' => $c['name'], 'tag' => $c['tag'], 'serial' => $c['serial'], 'imei' => $c['imei'], 'phone_number' => $c['phone_number'],
    'accessories' => $c['accessories'] ?? $c['a_accessories'], 'value' => $c['value_out'] !== null ? (float) $c['value_out'] : (float) $c['value'],
    'condition' => $r['kind'] === 'out' ? $c['out_condition'] : $c['back_condition'], 'out_on' => $c['out_on'], 'back_on' => $c['back_on'], 'ack_at' => $c['ack_at']],
    all("SELECT c.*, a.type, a.name, a.tag, a.serial, a.imei, a.phone_number, a.value, a.accessories AS a_accessories FROM asset_custody c JOIN assets a ON a.id = c.asset_id WHERE c.$col = ? ORDER BY c.id", [$r['id']]));
  $by = $r['created_by'] ? one('SELECT name, name_ar, title FROM employees WHERE id = ?', [$r['created_by']]) : null;
  $date = $items ? ($r['kind'] === 'out' ? $items[0]['out_on'] : $items[0]['back_on']) : substr((string) $r['created_at'], 0, 10);
  audit('custody_receipt_printed', $e['code'], ['receipt' => $r['number']] + ((int) $u['id'] === (int) $e['id'] ? ['by' => 'self'] : []));
  return ['receipt' => ['id' => (int) $r['id'], 'number' => $r['number'], 'kind' => $r['kind'], 'date' => $date, 'signed' => !empty($r['scan_file']), 'scan_at' => $r['scan_at'], 'scan_mime' => $r['scan_mime']],
    'employee' => ['code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title'], 'dept' => $d['name'] ?? '', 'dept_ar' => $d['name_ar'] ?? '', 'national_id' => (string) ($e['national_id'] ?? '')],
    'items' => $items, 'by' => $by, 'company' => setting('company'), 'terms' => custodyTerms(), 'can_upload' => canManageAssets($u) && (int) $u['id'] !== (int) $e['id']];
}

/** The signed receipt (PDF or photo), uploaded by HR or admin. A new upload replaces the old one (both are audited). */
function a_custodyScanUpload(): array {
  $u = requireUser(); need(canManageAssets($u));
  $r = receiptRow((int) arg('receipt_id'));
  if ((int) $r['employee_id'] === (int) $u['id']) fail('not_self', 403);
  [$file, $mime] = hpUpload('custody', $r['number']);
  q('UPDATE custody_receipts SET scan_file = ?, scan_mime = ?, scan_at = ?, scan_by = ? WHERE id = ?', [$file, $mime, now(), $u['id'], $r['id']]);
  $e = employeeRow((int) $r['employee_id']);
  audit('custody_scan_uploaded', $e['code'], ['receipt' => $r['number'], 'replaced' => (bool) $r['scan_file']]);
  return ['ok_scan' => true, 'scan_at' => now()];
}
function a_custodyScan(): void {
  $u = requireUser();
  $r = receiptRow((int) ($_GET['id'] ?? 0));
  need(canSeeReceipt($u, $r));
  if (!$r['scan_file']) fail('no_file', 404);
  $path = realpath(POS_ROOT . '/' . $r['scan_file']);
  if (!$path || !str_starts_with($path, realpath(POS_ROOT . '/data/uploads'))) fail('not_found', 404);
  audit('custody_scan_opened', (string) val('SELECT code FROM employees WHERE id = ?', [$r['employee_id']]), ['receipt' => $r['number']]);
  header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'" . (str_starts_with((string) $r['scan_mime'], 'image/') ? '; sandbox' : ''));
  header('Content-Type: ' . $r['scan_mime']);
  header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $r['number'] . '-signed') . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
  header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
  header('Content-Length: ' . filesize($path));
  readfile($path);
}

/** The receipt wording. HR and the CEO edit it; any edit makes it a draft again until the CEO approves it. */
function a_custodyTerms(): array { $u = requireUser(); need(canManageAssets($u) || $u['role'] === 'ceo'); return ['terms' => custodyTerms(), 'can_edit' => hasRole($u, 'hr', 'ceo'), 'can_approve' => $u['role'] === 'ceo']; }
function a_custodyTermsSave(): array {
  $u = requireUser(); need(hasRole($u, 'hr', 'ceo'));
  $t = custodyTerms();
  $ar = trim((string) arg('ar', $t['ar'])); $en = trim((string) arg('en', $t['en']));
  if ($ar === '' || $en === '') fail('missing_body');
  $changed = $ar !== $t['ar'] || $en !== $t['en'];
  $t['ar'] = mb_substr($ar, 0, 4000); $t['en'] = mb_substr($en, 0, 4000);
  if ($changed) { $t['approved'] = false; $t['approved_by'] = null; $t['approved_at'] = null; }
  if (arg('approve')) { need($u['role'] === 'ceo', 'ceo_only'); $t['approved'] = true; $t['approved_by'] = (int) $u['id']; $t['approved_at'] = now(); }
  setSetting('custody_terms', $t);
  audit('custody_terms_saved', '', ['changed' => $changed, 'approved' => $t['approved']]);
  if ($changed && $u['role'] !== 'ceo') notifyRole('ceo', tx('Custody receipt wording to approve', 'نص إيصال العهدة محتاج موافقتك'), tx('Changed by ' . nameEn($u) . '. Receipts print as a draft until you approve it.', 'عدله ' . nameAr($u) . '. الإيصالات بتطبع مسودة لحد ما توافق.'), '#/assets');
  return ['terms' => $t];
}

/** Returning one or several items prints one return receipt; a signed copy is optional and never blocks the return. */
function custodyReturnReceipt(array $custodyIds, int $empId, int $by): int {
  $rid = newReceipt('back', $empId, $by);
  foreach ($custodyIds as $cid) q('UPDATE asset_custody SET return_receipt_id = ? WHERE id = ?', [$rid, $cid]);
  return $rid;
}

/* ---------- the equipment register ---------- */
function registerRows(): array {
  $rows = all("SELECT a.*, c.id AS custody_id, c.employee_id, c.out_on, c.ack_at, c.receipt_id, e.code, e.name AS holder, e.name_ar AS holder_ar, e.department_id, d.name AS dept, d.name_ar AS dept_ar,
      r.number AS receipt_no, r.scan_file, (SELECT COUNT(*) FROM asset_issues i WHERE i.asset_id = a.id AND i.status = 'open') AS open_issues
    FROM assets a LEFT JOIN asset_custody c ON c.asset_id = a.id AND c.back_on IS NULL LEFT JOIN employees e ON e.id = c.employee_id
    LEFT JOIN departments d ON d.id = e.department_id LEFT JOIN custody_receipts r ON r.id = c.receipt_id ORDER BY a.type, a.tag");
  foreach ($rows as &$r) { $r['signed'] = !empty($r['scan_file']); unset($r['scan_file']); $r['open_issues'] = (int) $r['open_issues']; }
  return $rows;
}
function a_assetsCsv(): void {
  $u = requireUser(); need(canManageAssets($u) || $u['role'] === 'ceo');
  audit('assets_exported', '', null);
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="equipment-register-' . today() . '.csv"');
  $f = fopen('php://output', 'w'); fwrite($f, "\xEF\xBB\xBF");
  fputcsv($f, ['type', 'tag', 'serial', 'imei', 'phone_number', 'description', 'accessories', 'value_egp', 'status', 'condition', 'held_by_code', 'held_by', 'department', 'since', 'confirmed_in_app', 'receipt', 'signed_paper', 'open_issues'], ',', '"', '');
  foreach (registerRows() as $r) fputcsv($f, [$r['type'], $r['tag'], $r['serial'], $r['imei'], $r['phone_number'], $r['name'], $r['accessories'], $r['value'], $r['status'], $r['cond'], $r['code'], $r['holder'] ?: $r['holder_ar'], $r['dept'],
    $r['out_on'], $r['custody_id'] ? ($r['ack_at'] ? 'yes' : 'no') : '', $r['receipt_no'], $r['custody_id'] ? ($r['signed'] ? 'yes' : 'no') : '', $r['open_issues']], ',', '"', '');
  fclose($f);
}
/** Open custody whose signed paper has not come back yet (HR and admin chase these). */
function unsignedCustody(): array {
  return all("SELECT c.id, c.out_on, c.employee_id, a.type, a.tag, a.serial, a.name, e.code, e.name AS holder, e.name_ar AS holder_ar, r.id AS receipt_id, r.number AS receipt_no
    FROM asset_custody c JOIN assets a ON a.id = c.asset_id JOIN employees e ON e.id = c.employee_id LEFT JOIN custody_receipts r ON r.id = c.receipt_id
    WHERE c.back_on IS NULL AND (r.id IS NULL OR r.scan_file IS NULL) ORDER BY c.out_on");
}

/* ---------- item history and issues ---------- */
function issueRow(int $id): array { $i = one('SELECT * FROM asset_issues WHERE id = ?', [$id]); if (!$i) fail('not_found', 404); return $i; }
function issueOut(array $i): array {
  $p = $i['employee_id'] ? one('SELECT code, name, name_ar FROM employees WHERE id = ?', [$i['employee_id']]) : null;
  return ['id' => (int) $i['id'], 'asset_id' => (int) $i['asset_id'], 'on_date' => $i['on_date'], 'description' => $i['description'], 'cost' => (float) $i['cost'], 'status' => $i['status'],
    'charge' => (int) $i['charge'] === 1, 'note' => $i['note'], 'has_photo' => !empty($i['photo_file']), 'holder' => $p, 'ceo_decision' => $i['ceo_decision'], 'ceo_note' => $i['ceo_note'], 'decided_at' => $i['decided_at'], 'created_at' => $i['created_at']];
}
function a_assetHistory(): array {
  $u = requireUser(); need(canManageAssets($u) || $u['role'] === 'ceo');
  $a = assetRow((int) arg('asset_id'));
  $hold = array_map(fn($c) => custodyDecorate($c), all('SELECT c.*, e.code, e.name AS holder, e.name_ar AS holder_ar FROM asset_custody c JOIN employees e ON e.id = c.employee_id WHERE c.asset_id = ? ORDER BY c.id DESC', [$a['id']]));
  $log = all('SELECT l.*, e.name AS by_name, e.name_ar AS by_name_ar FROM asset_log l LEFT JOIN employees e ON e.id = l.by_id WHERE l.asset_id = ? ORDER BY l.id DESC', [$a['id']]);
  $issues = array_map('issueOut', all('SELECT * FROM asset_issues WHERE asset_id = ? ORDER BY on_date DESC, id DESC', [$a['id']]));
  return ['asset' => $a, 'holders' => $hold, 'issues' => $issues, 'log' => $log, 'manage' => canManageAssets($u), 'is_ceo' => $u['role'] === 'ceo',
    'issue_total' => array_sum(array_map(fn($i) => $i['cost'], $issues))];
}
/** Record or update an issue: what happened, who held it then, the cost, the status, and whether the policy may charge the person. */
function a_assetIssueSave(): array {
  $u = requireUser(); need(canManageAssets($u));
  $id = (int) arg('id', 0); $old = $id ? issueRow($id) : null;
  $a = assetRow($old ? (int) $old['asset_id'] : (int) arg('asset_id'));
  $on = hpDate('on_date');
  $desc = str('description', 1000); if ($desc === '') fail('missing_description');
  $cost = (float) westernDigits((string) arg('cost', 0)); if ($cost < 0) fail('bad_amount');
  $st = str('status', 20); if (!in_array($st, ISSUE_STATUSES, true)) $st = 'open';
  // who held it on that day (the open custody, or the one that covered the date)
  $c = one('SELECT id, employee_id FROM asset_custody WHERE asset_id = ? AND out_on <= ? AND (back_on IS NULL OR back_on >= ?) ORDER BY id DESC LIMIT 1', [$a['id'], $on, $on]);
  $row = ['on_date' => $on, 'description' => $desc, 'cost' => round($cost, 2), 'status' => $st, 'charge' => arg('charge') ? 1 : 0, 'note' => str('note', 500) ?: null,
    'custody_id' => $c['id'] ?? null, 'employee_id' => $c['employee_id'] ?? null, 'updated_by' => $u['id'], 'updated_at' => now()];
  if (!$row['employee_id']) $row['charge'] = 0; // nobody held it: nothing to charge
  $ph = hpUpload('issues', 'issue-' . ($a['tag'] ?: $a['id']), false);
  if ($ph) { $row['photo_file'] = $ph[0]; $row['photo_mime'] = $ph[1]; }
  if ($old && $old['ceo_decision'] && ((float) $old['cost'] !== $row['cost'] || (int) $old['charge'] !== $row['charge'])) { $row['ceo_decision'] = null; $row['decided_by'] = null; $row['decided_at'] = null; } // a changed amount goes back to the CEO
  if ($id) update('asset_issues', $id, $row); else $id = insert('asset_issues', $row + ['asset_id' => $a['id'], 'created_by' => $u['id'], 'created_at' => now()]);
  if ($st === 'written_off' && $a['status'] !== 'assigned') update('assets', (int) $a['id'], ['status' => 'retired']);
  assetLog((int) $a['id'], 'issue', $desc . ' · ' . $row['cost'], (int) $u['id']);
  audit('asset_issue_saved', $a['tag'] ?: (string) $a['id'], ['issue' => $id, 'cost' => $row['cost'], 'status' => $st, 'charge' => $row['charge']]);
  if ($row['charge'] && (!$old || !(int) $old['charge'])) notifyRole('ceo', tx('Custody damage for you to decide', 'تلف في عهدة محتاج قرارك'), tx(($a['name'] ?: $a['type']) . ' · ' . $row['cost'] . ' EGP. Nothing is deducted until you decide.', ($a['name'] ?: $a['type']) . ' · ' . $row['cost'] . ' جنيه. مفيش خصم قبل قرارك.'), '#/assets/item/' . $a['id']);
  return ['id' => $id];
}
function a_assetIssueFile(): void {
  $u = requireUser(); need(canManageAssets($u) || $u['role'] === 'ceo');
  $i = issueRow((int) ($_GET['id'] ?? 0));
  audit('asset_issue_photo_opened', (string) $i['asset_id'], ['issue' => (int) $i['id']]);
  hpSendFile($i['photo_file'], $i['photo_mime'], 'issue-' . $i['id']);
}
/** The CEO decides a cost the policy may charge: charge (then handled through a case or the settlement) or waive. Nothing is deducted here. */
function a_assetIssueDecide(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  $i = issueRow((int) arg('id'));
  if (!(int) $i['charge']) fail('wrong_status', 409);
  $d = str('decision', 20); if (!in_array($d, ['charge', 'waive'], true)) fail('bad_decision');
  update('asset_issues', (int) $i['id'], ['ceo_decision' => $d, 'ceo_note' => str('note', 500) ?: null, 'decided_by' => $u['id'], 'decided_at' => now()]);
  audit('asset_issue_decided', (string) $i['asset_id'], ['issue' => (int) $i['id'], 'decision' => $d]);
  return ['issue' => issueOut(issueRow((int) $i['id']))];
}
function issuesForCeo(): array {
  return array_map(fn($i) => issueOut($i) + ['asset' => one('SELECT id, type, tag, name FROM assets WHERE id = ?', [$i['asset_id']])],
    all("SELECT * FROM asset_issues WHERE charge = 1 AND ceo_decision IS NULL ORDER BY on_date"));
}

/** For you to do: HR and admin chase signed papers; the CEO decides damage costs. */
function custodyTodo(array $u, callable $add): void {
  if (canManageAssets($u)) {
    $n = count(array_filter(unsignedCustody(), fn($c) => (int) $c['employee_id'] !== (int) $u['id']));
    if ($n) $add('custody_paper', tx($n . ' custody receipts still need the signed paper', $n . ' إيصال عهدة لسه محتاج الورقة الممضية'), null, '#/assets', 6);
  }
  if ($u['role'] === 'ceo') {
    $n = count(issuesForCeo());
    if ($n) $add('custody_issue', tx($n . ' custody damage costs for you to decide', $n . ' تكلفة تلف عهدة محتاجة قرارك'), null, '#/assets', 5);
  }
}

/** Demo: numbers on the company phone and SIM, accessories, one signed scan placeholder, two issues. */
function custodySeed(): void {
  $hr = (int) val("SELECT id FROM employees WHERE code = 'S-002'");
  $aid = fn(string $tag) => (int) val('SELECT id FROM assets WHERE tag = ?', [$tag]);
  update('assets', $aid('PH-001'), ['phone_number' => '01000005001', 'imei' => '356000000000001', 'accessories' => 'Charger and case', 'cond' => 'New, in its box']);
  update('assets', $aid('SIM-001'), ['phone_number' => '01000005002', 'cond' => 'New']);
  update('assets', $aid('LT-001'), ['accessories' => 'Charger and laptop bag', 'cond' => 'Good, small scratch on the lid']);
  update('assets', $aid('LT-002'), ['accessories' => 'Charger', 'cond' => 'Good']);
  update('assets', $aid('KEY-HUB-01'), ['cond' => 'Two keys on one ring']);
  q("UPDATE asset_custody SET accessories = (SELECT accessories FROM assets WHERE assets.id = asset_custody.asset_id), value_out = (SELECT value FROM assets WHERE assets.id = asset_custody.asset_id)");
  custodyBackfill();
  // a signed scan placeholder on Nora's laptop receipt
  $rid = (int) val('SELECT receipt_id FROM asset_custody WHERE asset_id = ?', [$aid('LT-001')]);
  if ($rid) {
    $dir = POS_ROOT . '/data/uploads/custody/' . date('Y-m'); if (!is_dir($dir)) @mkdir($dir, 0770, true);
    $name = $dir . '/demo-signed-' . bin2hex(random_bytes(4)) . '.pdf';
    $pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n"
      . "4 0 obj<</Length 74>>stream\nBT /F1 18 Tf 60 760 Td (Demo signed custody receipt placeholder) Tj ET\nendstream endobj\n5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
    if (@file_put_contents($name, $pdf)) q('UPDATE custody_receipts SET scan_file = ?, scan_mime = ?, scan_at = ?, scan_by = ? WHERE id = ?', [substr($name, strlen(POS_ROOT) + 1), 'application/pdf', now(), $hr, $rid]);
  }
  insert('asset_issues', ['asset_id' => $aid('LT-002'), 'on_date' => date('Y-m-d', strtotime('-40 days')), 'description' => 'Two keyboard keys missing (demo)', 'cost' => 350, 'status' => 'repaired', 'charge' => 0,
    'note' => 'Fixed by the supplier', 'created_by' => $hr, 'created_at' => now(), 'updated_by' => $hr, 'updated_at' => now()]);
}
