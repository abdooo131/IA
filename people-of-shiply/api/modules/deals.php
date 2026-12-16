<?php
// People of Shiply: sales deals. One deal holds one set of prices and terms; the
// offer deck and the contract are both drawn from it, so they cannot disagree.
declare(strict_types=1);

const DEAL_STATUSES = ['draft', 'offer_sent', 'pending_approval', 'contract_waiting', 'contract_uploaded', 'won', 'lost'];
/** Comparing a deal with the company standard: the whole deal counts, except what is about the client and this one contract
    (client name and logo, the client party's details, contract number, dates and place of signing, the salesperson's contact
    on the closing slide, and the builder's own view settings). Same rules as SECTIONS and SKIP in sales/app.js. */
const DEAL_SKIP = ['lang', 'mode', 'client', 'contract.party', 'contract.no', 'contract.date', 'contract.dateAr', 'contract.city', 'contract.cityAr',
  'k.start', 'k.startAr', 'offer.effective', 'offer.effectiveAr', 'offer.footer', 'offer.year',
  'closing.name', 'closing.role', 'closing.phone', 'closing.email', 'closing.web'];
/** Where a changed part shows in the approver's list (first match wins); anything else is "other". */
const DEAL_SECTIONS = ['prices' => ['services', 'bulky.extra', 'sizes', 'remote', 'cod', 'extras', 'insurance'], 'zones' => ['zones'],
  'k' => ['k'], 'terms' => ['terms'], 'clauses' => ['contract.clauses'],
  'notes' => ['deliveryNote', 'deliveryNoteAr', 'sizesNote', 'sizesNoteAr', 'bulky.note', 'bulky.noteAr'],
  'contract' => ['contract'], 'slides' => ['slides'], 'offer' => ['offer', 'about', 'closing']];
/** The company standard: saved by a sales manager, or the built in first version. */
function salesStandard(): array {
  $s = setting('sales_standard');
  if (is_array($s)) return $s;
  return json_decode((string) (require POS_ROOT . '/api/sales-standard.php'), true) ?: []; // private file, not served to the public
}

function dealRow(int $id): array { $d = one('SELECT * FROM deals WHERE id = ?', [$id]); if (!$d) fail('not_found', 404); return $d; }
function canSeeDeal(array $u, array $d): bool { return $d['owner_id'] == $u['id'] || can($u, 'deals.all'); }
function canManageDeals(array $u): bool { return can($u, 'deals.manage'); }
function canEditDeal(array $u, array $d): bool {
  return !(int) $d['locked'] && in_array($d['status'], ['draft', 'offer_sent', 'lost'], true) && ($d['owner_id'] == $u['id'] || canManageDeals($u));
}

/* ---------- comparing a deal with the standard ---------- */
function dealNorm($v) {
  if (is_array($v)) {
    $isList = array_is_list($v);
    $o = [];
    foreach ($v as $k => $x) $o[$k] = dealNorm($x);
    if (!$isList) ksort($o);
    return $o;
  }
  if (is_string($v) && trim($v) !== '' && is_numeric($v)) return $v + 0;
  if (is_float($v) && floor($v) == $v && abs($v) < 1e15) return (int) $v;
  return $v;
}
function dealPath(?array $data, string $path) { $o = $data; foreach (explode('.', $path) as $k) { if (!is_array($o) || !array_key_exists($k, $o)) return null; $o = $o[$k]; } return $o; }
/** Every leaf of a deal as path => value (lists by position), without the skipped client and contract fields. */
function dealFlat($v, string $p = '', array &$out = []): array {
  foreach (DEAL_SKIP as $skip) if ($p === $skip || str_starts_with($p, $skip . '.')) return $out;
  if (is_array($v) && $v) { foreach ($v as $k => $x) dealFlat($x, $p === '' ? (string) $k : $p . '.' . $k, $out); return $out; }
  if ($p !== '') $out[$p] = ($v === '' || $v === [] ) ? null : $v; // empty and missing count as the same
  return $out;
}
/** The paths that differ from the standard, e.g. ['services.0.prices.2', 'deliveryNote', 'slides.cod']. */
function dealChangedPaths(?array $data, array $std): array {
  if (!$data) return [];
  $a = dealFlat(dealNorm($data)); $b = dealFlat(dealNorm($std));
  $out = [];
  foreach (array_unique([...array_keys($a), ...array_keys($b)]) as $k) if (json_encode($a[$k] ?? null) !== json_encode($b[$k] ?? null)) $out[] = (string) $k;
  sort($out);
  return $out;
}
function dealSectionOf(string $path): string {
  foreach (DEAL_SECTIONS as $key => $prefixes) foreach ($prefixes as $x) if ($path === $x || str_starts_with($path, $x . '.')) return $key;
  return 'other';
}
/** Which parts of a deal differ from the standard, e.g. ['prices', 'notes', 'slides']. */
function dealChanges(?array $data, array $std): array {
  $out = [];
  foreach (dealChangedPaths($data, $std) as $p) $out[dealSectionOf($p)] = true;
  return array_values(array_filter([...array_keys(DEAL_SECTIONS), 'other'], fn($k) => isset($out[$k])));
}
/** A short readable list for the approver: "prices: services 1 price 3", "notes: deliveryNote" (at most 30 lines). */
function dealChangeList(?array $data, array $std): array {
  $paths = dealChangedPaths($data, $std);
  $order = array_flip([...array_keys(DEAL_SECTIONS), 'other']);
  usort($paths, fn($a, $b) => [$order[dealSectionOf($a)], $a] <=> [$order[dealSectionOf($b)], $b]);
  $lines = array_map(fn($p) => dealSectionOf($p) . ': ' . str_replace('.', ' › ', preg_replace_callback('/\.(\d+)(?=\.|$)/', fn($m) => ' #' . ((int) $m[1] + 1), $p)), array_slice($paths, 0, 30));
  if (count($paths) > 30) $lines[] = '+' . (count($paths) - 30);
  return $lines;
}

function dealOut(array $d, array $u, bool $withData = false): array {
  $o = $d;
  $o['owner'] = one('SELECT id, code, name, name_ar FROM employees WHERE id = ?', [$d['owner_id']]);
  $data = $d['data'] ? json_decode($d['data'], true) : null;
  $o['changes'] = dealChanges($data, salesStandard());
  if ($withData) $o['change_list'] = dealChangeList($data, salesStandard());
  $o['locked'] = (int) $d['locked'];
  $o['can_edit'] = canEditDeal($u, $d);
  $o['can_manage'] = canManageDeals($u);
  $o['has_file'] = (bool) $d['signed_file'];
  unset($o['signed_file'], $o['data']);
  if ($withData) $o['data'] = $data;
  return $o;
}

/* ---------- actions ---------- */
function a_deals(): array {
  $u = requireUser(); need(can($u, 'deals.use') || can($u, 'deals.all'));
  $rows = can($u, 'deals.all') ? all('SELECT * FROM deals ORDER BY updated_at DESC') : all('SELECT * FROM deals WHERE owner_id = ? ORDER BY updated_at DESC', [$u['id']]);
  return ['deals' => array_map(fn($d) => dealOut($d, $u), $rows), 'can_create' => can($u, 'deals.use'), 'can_standard' => canManageDeals($u)];
}

function a_deal(): array {
  $u = requireUser();
  $d = dealRow((int) arg('id')); need(canSeeDeal($u, $d));
  $out = dealOut($d, $u, true);
  $out['history'] = all("SELECT a.at, a.action, a.detail, " . nmSql('e') . " AS actor FROM audit a LEFT JOIN employees e ON e.id = a.actor_id
    WHERE a.target = ? ORDER BY a.id DESC LIMIT 40", [$d['number']]);
  $out['request'] = $d['approval_request'] ? one('SELECT id, status, chain, step FROM requests WHERE id = ?', [$d['approval_request']]) : null;
  return ['deal' => $out, 'standard' => salesStandard()];
}

function nextDealNumber(string $col, string $prefix): string {
  $y = date('Y');
  $n = (int) val("SELECT COUNT(*) FROM deals WHERE $col LIKE ?", ["$prefix-$y-%"]) + 1;
  do { $num = sprintf('%s-%s-%03d', $prefix, $y, $n++); } while (val("SELECT COUNT(*) FROM deals WHERE $col = ?", [$num]));
  return $num;
}

function a_dealCreate(): array {
  $u = requireUser(); need(can($u, 'deals.use'));
  $client = str('client', 200); if ($client === '') fail('missing_client');
  return ['id' => createDeal($u, $client, null)];
}

/** A new deal (price card) as a copy of the company standard, owned by $owner, optionally tied to a CRM lead. */
function createDeal(array $owner, string $client, ?int $leadId): int {
  $data = salesStandard();
  $data['client']['name'] = $client;
  if (isset($data['contract']['party'])) $data['contract']['party']['name'] = $client;
  $data['contract']['no'] = 'DRAFT';
  if (isset($data['closing'])) { $data['closing']['name'] = $owner['name']; if ($owner['email']) $data['closing']['email'] = $owner['email']; if ($owner['mobile']) $data['closing']['phone'] = $owner['mobile']; elseif (str_contains((string) ($data['closing']['phone'] ?? ''), 'X')) $data['closing']['phone'] = ''; } // never the sample number on a real offer
  $num = nextDealNumber('number', 'DL');
  $id = insert('deals', ['number' => $num, 'client' => $client, 'owner_id' => $owner['id'], 'status' => 'draft', 'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
    'revision' => 1, 'locked' => 0, 'lead_id' => $leadId, 'created_at' => now(), 'updated_at' => now()]);
  audit('deal_created', $num, ['client' => $client, 'lead' => $leadId]);
  return $id;
}

function a_dealSave(): array {
  $u = requireUser();
  $d = dealRow((int) arg('id')); need(canSeeDeal($u, $d)); need(canEditDeal($u, $d), 'locked', 409);
  $data = arg('data'); if (!is_array($data)) fail('bad_data');
  $old = json_decode((string) $d['data'], true) ?: [];
  $data['contract']['no'] = $old['contract']['no'] ?? 'DRAFT'; // only issuing sets the number
  $json = json_encode($data, JSON_UNESCAPED_UNICODE);
  if (strlen($json) > 3 * 1024 * 1024) fail('too_big');
  $client = trim((string) ($data['client']['name'] ?? '')) ?: $d['client'];
  update('deals', (int) $d['id'], ['data' => $json, 'client' => mb_substr($client, 0, 200), 'updated_at' => now()]);
  return ['changes' => dealChanges($data, salesStandard())];
}

function a_dealStatus(): array {
  $u = requireUser();
  $d = dealRow((int) arg('id')); need(canSeeDeal($u, $d)); need($d['owner_id'] == $u['id'] || canManageDeals($u));
  $s = str('status', 20);
  need(in_array($s, ['draft', 'offer_sent', 'lost'], true), 'bad_status');
  need(!(int) $d['locked'] && in_array($d['status'], ['draft', 'offer_sent', 'lost'], true), 'wrong_status', 409);
  update('deals', (int) $d['id'], ['status' => $s, 'updated_at' => now()]);
  audit('deal_' . $s, $d['number'], ['note' => str('note', 500)]);
  leadSyncDeal((int) $d['id']);
  return [];
}

/** Issue the contract: sales managers directly; a salesperson directly only when nothing differs from the standard. */
function a_dealIssue(): array {
  $u = requireUser();
  $d = dealRow((int) arg('id')); need(canSeeDeal($u, $d)); need($d['owner_id'] == $u['id'] || canManageDeals($u));
  need(in_array($d['status'], ['draft', 'offer_sent'], true) && !(int) $d['locked'], 'wrong_status', 409);
  $data = json_decode((string) $d['data'], true) ?: [];
  $changes = dealChanges($data, salesStandard());
  // a sales manager's own off standard deal still needs a second person: it goes to the CEO
  $ownByManager = canManageDeals($u) && (int) $d['owner_id'] === (int) $u['id'] && $u['role'] !== 'ceo';
  if ($changes && (!canManageDeals($u) || $ownByManager)) {
    $reason = str('reason', 1000); if ($reason === '') fail('missing_reason');
    $rid = createRequest('deal', (int) $u['id'], ['deal_id' => (int) $d['id'], 'number' => $d['number'], 'client' => $d['client'], 'changes' => $changes,
      'change_list' => dealChangeList($data, salesStandard()), 'reason' => $reason], (int) $u['id']);
    update('deals', (int) $d['id'], ['status' => 'pending_approval', 'approval_request' => $rid, 'updated_at' => now()]);
    audit('deal_approval_requested', $d['number'], ['changes' => $changes]);
    leadSyncDeal((int) $d['id']);
    return ['approval' => true, 'request_id' => $rid];
  }
  issueDealContract((int) $d['id'], (int) $u['id']);
  return ['approval' => false];
}

function issueDealContract(int $id, int $by): void {
  $d = dealRow($id);
  $no = $d['contract_no'] ?: nextDealNumber('contract_no', 'SH');
  $data = json_decode((string) $d['data'], true) ?: [];
  $data['contract']['no'] = $no . ((int) $d['revision'] > 1 ? ' R' . $d['revision'] : '');
  update('deals', $id, ['contract_no' => $no, 'status' => 'contract_waiting', 'locked' => 1, 'issued_at' => now(), 'issued_by' => $by,
    'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'signed_file' => null, 'reject_reason' => null, 'updated_at' => now()]);
  audit('deal_contract_issued', $d['number'], ['contract' => $no, 'revision' => (int) $d['revision']]);
  leadSyncDeal($id);
  if ($d['owner_id'] != $by) notify((int) $d['owner_id'], tx('The contract is issued: ' . $d['client'], 'العقد اتصدر: ' . $d['client']), tx($no . ' · print it for signing and upload the signed copy', $no . ' · اطبعه للتوقيع وارفع النسخة الموقعة'), '#/deals/' . $id);
}

/** Called by the approval engine when a deal request is decided. */
function dealDecided(array $req, string $status): void {
  $d = json_decode((string) $req['data'], true) ?: [];
  $deal = one('SELECT * FROM deals WHERE id = ?', [(int) ($d['deal_id'] ?? 0)]); if (!$deal || $deal['status'] !== 'pending_approval') return;
  if ($status === 'approved') issueDealContract((int) $deal['id'], (int) (me()['id'] ?? 0));
  elseif ($status === 'cancelled') { update('deals', (int) $deal['id'], ['status' => 'draft', 'approval_request' => null, 'updated_at' => now()]); audit('deal_approval_cancelled', $deal['number']); leadSyncDeal((int) $deal['id']); }
  else {
    update('deals', (int) $deal['id'], ['status' => 'draft', 'updated_at' => now()]);
    audit('deal_approval_rejected', $deal['number']);
    leadSyncDeal((int) $deal['id']);
    notify((int) $deal['owner_id'], tx('The changes to the offer for ' . $deal['client'] . ' were not approved', 'التعديلات على عرض ' . $deal['client'] . ' اترفضت'), tx('Read the notes and adjust the offer.', 'راجع الملاحظات وعدل العرض'), '#/deals/' . $deal['id']);
  }
}

function a_dealUpload(): array {
  $u = requireUser();
  $d = dealRow((int) arg('id')); need(canSeeDeal($u, $d)); need($d['owner_id'] == $u['id'] || canManageDeals($u));
  need($d['status'] === 'contract_waiting', 'wrong_status', 409);
  $f = $_FILES['file'] ?? null;
  if (!$f || $f['error'] !== UPLOAD_ERR_OK) fail('no_file');
  if ($f['size'] > 10 * 1024 * 1024) fail('file_too_big');
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
  if (!$ext) fail('bad_file_type');
  $dir = POS_ROOT . '/data/uploads/deals/' . date('Y-m'); if (!is_dir($dir)) mkdir($dir, 0770, true);
  $name = $dir . '/' . preg_replace('/[^A-Za-z0-9-]/', '', (string) $d['contract_no']) . '-r' . $d['revision'] . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
  if (!move_uploaded_file($f['tmp_name'], $name)) { if (!rename($f['tmp_name'], $name)) fail('save_failed', 500); }
  update('deals', (int) $d['id'], ['signed_file' => substr($name, strlen(POS_ROOT) + 1), 'signed_mime' => $mime, 'status' => 'contract_uploaded', 'uploaded_at' => now(), 'updated_at' => now()]);
  audit('deal_signed_uploaded', $d['number'], ['contract' => $d['contract_no']]);
  foreach (all("SELECT id FROM employees WHERE role IN ('sales_manager','ceo') AND status != 'left' AND id != ?", [$u['id']]) as $r)
    notify((int) $r['id'], tx('A signed client contract to check', 'عقد عميل موقع محتاج مراجعة'), $d['contract_no'] . ' · ' . $d['client'], '#/deals/' . $d['id']);
  return [];
}

function a_dealVerify(): array {
  $u = requireUser(); need(canManageDeals($u));
  $d = dealRow((int) arg('id')); need($d['status'] === 'contract_uploaded', 'wrong_status', 409);
  if ((int) $d['owner_id'] === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403); // commission is earned on it, so someone else confirms
  update('deals', (int) $d['id'], ['status' => 'won', 'verified_at' => now(), 'verified_by' => $u['id'], 'updated_at' => now()]);
  audit('deal_won', $d['number'], ['contract' => $d['contract_no']]);
  leadSyncDeal((int) $d['id']);
  notify((int) $d['owner_id'], tx('Congratulations! The ' . $d['client'] . ' contract is approved', 'مبروك! عقد ' . $d['client'] . ' اتعتمد'), $d['contract_no'], '#/deals/' . $d['id']);
  return [];
}

/** The signed copy does not match: back to waiting for a correct one, same contract. */
function a_dealReject(): array {
  $u = requireUser(); need(canManageDeals($u));
  $d = dealRow((int) arg('id')); need($d['status'] === 'contract_uploaded', 'wrong_status', 409);
  $reason = str('reason', 500); if ($reason === '') fail('missing_reason');
  update('deals', (int) $d['id'], ['status' => 'contract_waiting', 'reject_reason' => $reason, 'updated_at' => now()]);
  audit('deal_signed_rejected', $d['number'], ['reason' => $reason]);
  notify((int) $d['owner_id'], tx('The signed copy was sent back: ' . $d['client'], 'النسخة الموقعة اترفضت: ' . $d['client']), $reason, '#/deals/' . $d['id']);
  return [];
}

/** Unlock an issued contract to change it. The number stays; the next issue is a new revision. */
function a_dealReopen(): array {
  $u = requireUser();
  $d = dealRow((int) arg('id')); need(canSeeDeal($u, $d)); need($d['owner_id'] == $u['id'] || canManageDeals($u));
  need(in_array($d['status'], ['contract_waiting', 'contract_uploaded', 'pending_approval'], true), 'wrong_status', 409);
  if ($d['status'] === 'pending_approval' && $d['approval_request']) {
    update('requests', (int) $d['approval_request'], ['status' => 'cancelled', 'updated_at' => now()]);
    insert('request_actions', ['request_id' => $d['approval_request'], 'actor_id' => $u['id'], 'action' => 'cancelled', 'note' => 'deal reopened', 'at' => now()]);
  }
  $rev = (int) $d['revision'] + ($d['contract_no'] && $d['status'] !== 'pending_approval' ? 1 : 0);
  $data = json_decode((string) $d['data'], true) ?: [];
  $data['contract']['no'] = 'DRAFT';
  update('deals', (int) $d['id'], ['status' => 'draft', 'locked' => 0, 'revision' => $rev, 'signed_file' => null, 'approval_request' => null,
    'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
  audit('deal_reopened', $d['number'], ['reason' => str('reason', 500)]);
  leadSyncDeal((int) $d['id']);
  return [];
}

function a_dealFile(): void {
  $u = requireUser();
  $d = dealRow((int) ($_GET['id'] ?? 0)); need(canSeeDeal($u, $d));
  if (!$d['signed_file']) fail('no_file', 404);
  $path = realpath(POS_ROOT . '/' . $d['signed_file']);
  if (!$path || !str_starts_with($path, realpath(POS_ROOT . '/data/uploads'))) fail('not_found', 404);
  header('Content-Type: ' . $d['signed_mime']);
  header('Content-Disposition: inline; filename="' . $d['contract_no'] . '-signed.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
  header('Content-Length: ' . filesize($path));
  readfile($path);
}

function a_salesStandard(): array {
  $u = requireUser(); need(can($u, 'deals.use') || can($u, 'deals.all'));
  return ['standard' => salesStandard(), 'can_edit' => canManageDeals($u)];
}
function a_salesStandardSave(): array {
  $u = requireUser(); need(canManageDeals($u));
  $data = arg('data'); if (!is_array($data)) fail('bad_data');
  $data['client'] = ['name' => '', 'logo' => ''];
  $data['contract']['no'] = '';
  if (isset($data['contract']['party'])) foreach ($data['contract']['party'] as $k => $_) $data['contract']['party'][$k] = '';
  if (strlen((string) json_encode($data)) > 3 * 1024 * 1024) fail('too_big');
  setSetting('sales_standard', $data);
  audit('sales_standard_saved', 'standard');
  return [];
}
