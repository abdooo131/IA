<?php
// People of Shiply: CRM. A lead comes from the public sign up form or is added by sales.
// From a lead, sales builds the price card (a deal): the offer and the contract come from it,
// and the lead's stage follows the deal until the signed contract makes it a won client.
declare(strict_types=1);

const LEAD_STAGES = ['new', 'contacted', 'qualified', 'offer', 'negotiation', 'won', 'lost'];
const LEAD_SOURCES = ['website', 'referral', 'cold_call', 'social', 'event', 'manual', 'other'];
const LEAD_ACTS = ['note', 'call', 'meeting', 'email', 'whatsapp', 'visit'];

function leadRow(int $id): array { $l = one('SELECT * FROM leads WHERE id = ?', [$id]); if (!$l) fail('not_found', 404); return $l; }
function canSeeLead(array $u, array $l): bool { return $l['owner_id'] == $u['id'] || can($u, 'crm.all'); }
/** $actor: the signed in person by default; 0 = the system or the website form. */
function leadLog(int $leadId, string $kind, string $body, ?int $actor = null): void {
  $a = $actor === null ? ($_SESSION['uid'] ?? null) : ($actor ?: null);
  insert('lead_activities', ['lead_id' => $leadId, 'kind' => $kind, 'body' => $body, 'actor_id' => $a, 'at' => now()]);
}
function nextLeadNumber(): string {
  $y = date('Y'); $n = (int) val('SELECT COUNT(*) FROM leads WHERE number LIKE ?', ["LD-$y-%"]) + 1;
  do { $num = sprintf('LD-%s-%03d', $y, $n++); } while (val('SELECT COUNT(*) FROM leads WHERE number = ?', [$num]));
  return $num;
}
/** Sales people who can own leads. */
function salesPeople(): array {
  return all("SELECT id, code, name, name_ar, role FROM employees WHERE role IN ('sales','sales_manager') AND status != 'left' ORDER BY role, name");
}
/** The salesperson with the fewest open leads; a sales manager when there is no salesperson. */
function autoOwner(): ?int {
  $r = one("SELECT e.id FROM employees e WHERE e.role = 'sales' AND e.status != 'left'
    ORDER BY (SELECT COUNT(*) FROM leads l WHERE l.owner_id = e.id AND l.stage NOT IN ('won','lost')), e.id LIMIT 1")
    ?: one("SELECT id FROM employees WHERE role = 'sales_manager' AND status != 'left' ORDER BY id LIMIT 1");
  return $r ? (int) $r['id'] : null;
}
function leadOut(array $l): array {
  $l['owner'] = $l['owner_id'] ? one('SELECT id, code, name, name_ar FROM employees WHERE id = ?', [$l['owner_id']]) : null;
  $l['overdue'] = $l['next_action_at'] && $l['next_action_at'] < today() && !in_array($l['stage'], ['won', 'lost'], true);
  $l['monthly_volume'] = $l['monthly_volume'] === null ? null : (int) $l['monthly_volume'];
  $l['revenue_per_shipment'] = ($l['revenue_per_shipment'] ?? null) === null ? null : (float) $l['revenue_per_shipment'];
  $l['expected_revenue'] = leadExpected($l);
  unset($l['ip']);
  return $l;
}
/** Expected monthly revenue of a lead: shipments a month × what Shiply earns on each shipment. Unknown when either is missing. */
function leadExpected(array $l): ?float {
  $v = $l['monthly_volume'] ?? null; $r = $l['revenue_per_shipment'] ?? null;
  return $v === null || $r === null || $v === '' || $r === '' ? null : round((float) $v * (float) $r, 2);
}
function leadFields(): array {
  $row = [];
  foreach (['company' => 200, 'contact_name' => 150, 'phone' => 40, 'email' => 190, 'city' => 100, 'business_type' => 100, 'next_action' => 300] as $k => $max)
    if (arg($k) !== null) $row[$k] = str($k, $max);
  if (arg('monthly_volume') !== null) $row['monthly_volume'] = arg('monthly_volume') === '' ? null : max(0, (int) arg('monthly_volume'));
  if (arg('revenue_per_shipment') !== null) $row['revenue_per_shipment'] = arg('revenue_per_shipment') === '' ? null : min(100000, max(0, round((float) arg('revenue_per_shipment'), 2)));
  if (arg('next_action_at') !== null) { $d = str('next_action_at', 10); $row['next_action_at'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null; $row['reminded_on'] = null; }
  if (arg('source') !== null) { $s = str('source', 30); $row['source'] = in_array($s, LEAD_SOURCES, true) ? $s : 'other'; }
  if (isset($row['email']) && $row['email'] !== '' && !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) fail('bad_email');
  return $row;
}

/** Last 10 digits of a phone, so 0101..., +20101... and 20101... match. */
function phoneKey(string $p): string { $d = preg_replace('/\D/', '', strtr($p, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9'])); return strlen($d) >= 8 ? substr($d, -10) : ''; }
function companyKey(string $c): string { return trim(preg_replace('/\s+/u', ' ', mb_strtolower(preg_replace('/\b(co|company|llc|ltd|inc|sae|s\.a\.e)\b\.?/i', '', $c)))); }
/** An existing lead with the same phone or the same company name (lost leads older than 6 months do not count). */
function leadDuplicate(string $company, string $phone, int $except = 0): ?array {
  $pk = phoneKey($phone); $ck = companyKey($company);
  $cut = date('Y-m-d H:i:s', time() - 182 * 86400);
  foreach (all('SELECT * FROM leads WHERE id != ? AND NOT (stage = ? AND updated_at < ?) ORDER BY id', [$except, 'lost', $cut]) as $l) {
    if ($pk !== '' && phoneKey((string) $l['phone']) === $pk) return $l;
    if ($ck !== '' && companyKey((string) $l['company']) === $ck) return $l;
  }
  return null;
}

/* ---------- sales report: where leads come from, where they stop, who closes ---------- */
function a_crmReport(): array {
  $u = requireUser(); need(can($u, 'crm.all'));
  $leads = all('SELECT * FROM leads');
  $stages = array_fill_keys(LEAD_STAGES, 0); foreach ($leads as $l) $stages[$l['stage']] = ($stages[$l['stage']] ?? 0) + 1;
  // funnel: how many leads ever reached each step (a won lead passed every step)
  $order = ['new', 'contacted', 'qualified', 'offer', 'negotiation', 'won'];
  $reached = [];
  foreach ($order as $i => $st) $reached[$st] = count(array_filter($leads, fn($l) => $l['stage'] !== 'lost' ? array_search($l['stage'], $order, true) >= $i
    : (int) val("SELECT COUNT(*) FROM lead_activities WHERE lead_id = ? AND kind = 'stage' AND body LIKE ?", [$l['id'], $st . '%']) > 0 || $i === 0));
  $won = $stages['won']; $lost = $stages['lost'];
  $src = [];
  foreach ($leads as $l) { $k = $l['source'] ?: 'other'; $src[$k] ??= ['source' => $k, 'leads' => 0, 'won' => 0, 'volume' => 0]; $src[$k]['leads']++; if ($l['stage'] === 'won') { $src[$k]['won']++; $src[$k]['volume'] += (int) $l['monthly_volume']; } }
  $reasons = [];
  foreach ($leads as $l) if ($l['stage'] === 'lost') { $r = trim((string) $l['lost_reason']) ?: 'not given'; $reasons[$r] = ($reasons[$r] ?? 0) + 1; }
  arsort($reasons);
  $people = [];
  foreach (salesPeople() as $p) {
    $mine = array_filter($leads, fn($l) => (int) $l['owner_id'] === (int) $p['id']);
    $open = array_filter($mine, fn($l) => !in_array($l['stage'], ['won', 'lost'], true));
    $w = array_filter($mine, fn($l) => $l['stage'] === 'won'); $lo = array_filter($mine, fn($l) => $l['stage'] === 'lost');
    $people[] = $p + ['open' => count($open), 'won' => count($w), 'lost' => count($lo),
      'win_rate' => count($w) + count($lo) ? round(100 * count($w) / (count($w) + count($lo))) : null,
      'pipeline' => array_sum(array_map(fn($l) => (int) $l['monthly_volume'], $open)),
      'expected_revenue' => round(array_sum(array_map(fn($l) => (float) (leadExpected($l) ?? 0), $open)), 2),
      'overdue' => count(array_filter($open, fn($l) => $l['next_action_at'] && $l['next_action_at'] < today())),
      'no_next' => count(array_filter($open, fn($l) => !$l['next_action_at'])),
      'touched_30' => (int) val("SELECT COUNT(DISTINCT a.lead_id) FROM lead_activities a JOIN leads l ON l.id = a.lead_id WHERE l.owner_id = ? AND a.kind IN ('call','meeting','email','whatsapp','visit') AND a.at >= ?", [$p['id'], date('Y-m-d', strtotime('-30 days'))])];
  }
  $days = [];
  foreach ($leads as $l) if ($l['stage'] === 'won' && $l['deal_id']) { $v = val('SELECT verified_at FROM deals WHERE id = ?', [$l['deal_id']]); if ($v) $days[] = max(0, (strtotime($v) - strtotime($l['created_at'])) / 86400); }
  $months = [];
  for ($i = 5; $i >= 0; $i--) { $m = date('Y-m', strtotime("first day of -$i month")); $months[] = ['month' => $m,
    'new' => count(array_filter($leads, fn($l) => substr((string) $l['created_at'], 0, 7) === $m)),
    'won' => (int) val("SELECT COUNT(*) FROM deals WHERE status = 'won' AND substr(verified_at, 1, 7) = ?", [$m])]; }
  return ['stages' => $stages, 'funnel' => $reached, 'win_rate' => $won + $lost ? round(100 * $won / ($won + $lost)) : null,
    'days_to_win' => $days ? round(array_sum($days) / count($days)) : null, 'won_clients' => (int) val("SELECT COUNT(*) FROM deals WHERE status = 'won'"), 'sources' => array_values($src),
    'reasons' => array_map(fn($k, $v) => ['reason' => $k, 'count' => $v], array_keys($reasons), $reasons), 'people' => $people, 'months' => $months, 'total' => count($leads)];
}

/* ---------- bring leads in from a spreadsheet (CSV) ---------- */
function a_leadImport(): array {
  $u = requireUser(); need(can($u, 'crm.all'));
  $csv = (string) arg('csv', '');
  if (strlen($csv) > 2000000) fail('too_big');
  $lines = array_values(array_filter(preg_split('/\r\n|\n|\r/', $csv), fn($x) => trim($x) !== ''));
  if (!$lines) fail('missing_csv');
  $delim = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
  $head = array_map(fn($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $h))), str_getcsv($lines[0], $delim));
  $alias = ['company' => ['company', 'company name', 'client', 'الشركة'], 'contact_name' => ['contact', 'contact name', 'contact_name', 'name', 'المسؤول'], 'phone' => ['phone', 'mobile', 'الموبايل'],
    'email' => ['email', 'الإيميل'], 'city' => ['city', 'المدينة'], 'business_type' => ['business', 'business type', 'business_type', 'النشاط'], 'monthly_volume' => ['volume', 'monthly volume', 'monthly_volume', 'shipments', 'الحجم'], 'revenue_per_shipment' => ['revenue per shipment', 'revenue_per_shipment', 'price per shipment', 'الإيراد على الشحنة'],
    'source' => ['source', 'المصدر'], 'owner' => ['owner', 'owner code', 'salesperson', 'المسؤول عن العميل']];
  $col = [];
  foreach ($alias as $k => $names) foreach ($head as $i => $h) if (in_array($h, $names, true)) { $col[$k] = $i; break; }
  if (!isset($col['company'])) fail('missing_company_column');
  $codes = []; foreach (salesPeople() as $p) $codes[strtoupper($p['code'])] = (int) $p['id'];
  $made = 0; $skipped = []; $y = date('Y');
  foreach (array_slice($lines, 1, 2000) as $n => $line) {
    $c = str_getcsv($line, $delim); $g = fn($k) => isset($col[$k]) ? trim((string) ($c[$col[$k]] ?? '')) : '';
    $company = mb_substr($g('company'), 0, 200); if ($company === '') { $skipped[] = ['row' => $n + 2, 'why' => 'no company']; continue; }
    if ($d = leadDuplicate($company, $g('phone'))) { $skipped[] = ['row' => $n + 2, 'why' => 'already in CRM: ' . $d['number']]; continue; }
    $src = $g('source'); $src = in_array($src, LEAD_SOURCES, true) ? $src : 'other';
    $owner = $codes[strtoupper($g('owner'))] ?? autoOwner();
    $email = $g('email'); if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';
    $id = retryOnDuplicate(function () use (&$num, $company, $g, $email, $src, $owner, $u) { $num = nextLeadNumber(); return insert('leads', ['number' => $num, 'company' => $company, 'contact_name' => mb_substr($g('contact_name'), 0, 150), 'phone' => mb_substr($g('phone'), 0, 40), 'email' => $email,
      'city' => mb_substr($g('city'), 0, 100), 'business_type' => mb_substr($g('business_type'), 0, 100), 'monthly_volume' => $g('monthly_volume') === '' ? null : max(0, (int) $g('monthly_volume')),
      'revenue_per_shipment' => $g('revenue_per_shipment') === '' ? null : min(100000, max(0, round((float) $g('revenue_per_shipment'), 2))),
      'stage' => 'new', 'source' => $src, 'owner_id' => $owner, 'created_by' => $u['id'], 'created_at' => now(), 'updated_at' => now(), 'next_action' => 'First call', 'next_action_at' => today()]); });
    leadLog($id, 'stage', 'new');
    $made++;
  }
  audit('leads_imported', '', ['made' => $made, 'skipped' => count($skipped)]);
  return ['made' => $made, 'skipped' => $skipped];
}

/* ---------- a client after signing: one page with everything about the merchant ---------- */
function canSeeClient(array $u, array $d): bool { return can($u, 'deals.all') || (int) $d['owner_id'] === (int) $u['id'] || (int) $d['am_id'] === (int) $u['id']; }
/** healthy, slowing, at_risk, new (no numbers yet), from the monthly merchant upload. */
function clientHealth(int $dealId): array {
  $m = all('SELECT month, shipments, revenue FROM merchant_months WHERE deal_id = ? ORDER BY month DESC LIMIT 4', [$dealId]);
  if (!$m) return ['state' => 'new', 'change' => null];
  $last = (int) $m[0]['shipments'];
  $stale = $m[0]['month'] < date('Y-m', strtotime('first day of -2 month'));
  $prev = array_slice($m, 1); $avg = $prev ? array_sum(array_map(fn($x) => (int) $x['shipments'], $prev)) / count($prev) : 0;
  $chg = $avg > 0 ? round(100 * ($last - $avg) / $avg) : null;
  $state = $stale || $last === 0 ? 'at_risk' : ($chg === null || $chg >= -20 ? 'healthy' : ($chg >= -60 ? 'slowing' : 'at_risk'));
  return ['state' => $state, 'change' => $chg];
}
function a_client(): array {
  $u = requireUser();
  $d = dealRow((int) arg('id')); need(canSeeClient($u, $d));
  $data = json_decode((string) $d['data'], true) ?: [];
  $l = $d['lead_id'] ? one('SELECT * FROM leads WHERE id = ?', [$d['lead_id']]) : null;
  $acts = all("SELECT a.id, a.kind, a.body, a.at, " . nmSql('e') . " AS actor, 'client' AS src FROM client_activities a LEFT JOIN employees e ON e.id = a.actor_id WHERE a.deal_id = ?", [$d['id']]);
  if ($l) $acts = array_merge($acts, all("SELECT a.id, a.kind, a.body, a.at, " . nmSql('e') . " AS actor, 'lead' AS src FROM lead_activities a LEFT JOIN employees e ON e.id = a.actor_id WHERE a.lead_id = ?", [$l['id']]));
  usort($acts, fn($a, $b) => strcmp((string) $b['at'], (string) $a['at']));
  $person = fn($id) => $id ? one('SELECT id, code, name, name_ar FROM employees WHERE id = ?', [$id]) : null;
  return ['client' => ['id' => (int) $d['id'], 'number' => $d['number'], 'name' => $d['client'], 'status' => $d['status'], 'contract_no' => $d['contract_no'], 'revision' => (int) $d['revision'],
      'verified_at' => $d['verified_at'], 'start' => $data['k']['start'] ?? null, 'owner' => $person($d['owner_id']), 'am' => $person($d['am_id']),
      'next_action' => $d['next_action'] ?? null, 'next_action_at' => $d['next_action_at'] ?? null,
      'contact_name' => $l['contact_name'] ?? null, 'phone' => $l['phone'] ?? null, 'email' => $l['email'] ?? null, 'city' => $l['city'] ?? null,
      'business_type' => $l['business_type'] ?? null, 'monthly_volume' => isset($l['monthly_volume']) ? (int) $l['monthly_volume'] : null, 'lead_id' => $l['id'] ?? null, 'lead_number' => $l['number'] ?? null],
    'months' => all('SELECT month, shipments, revenue FROM merchant_months WHERE deal_id = ? ORDER BY month DESC LIMIT 12', [$d['id']]),
    'health' => clientHealth((int) $d['id']), 'activities' => $acts, 'can_note' => true, 'flow' => dealFlow($d, $l)] + (function_exists('clientExtras') ? clientExtras($d, $u) : []); // contacts, documents, renewal (hrplus.php)
}
function a_clientNote(): array {
  $u = requireUser();
  $d = dealRow((int) arg('id')); need(canSeeClient($u, $d));
  $kind = str('kind', 20); if (!in_array($kind, [...LEAD_ACTS, 'complaint'], true)) $kind = 'note';
  $body = str('body', 2000);
  $row = ['updated_at' => now()];
  if (arg('next_action') !== null) $row['next_action'] = str('next_action', 300);
  if (arg('next_action_at') !== null) { $x = str('next_action_at', 10); $row['next_action_at'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $x) ? $x : null; $row['next_reminded'] = null; }
  if ($body === '' && ($row['next_action'] ?? '') === '' && empty($row['next_action_at'])) fail('missing_body');
  if ($body !== '') insert('client_activities', ['deal_id' => $d['id'], 'kind' => $kind, 'body' => $body, 'actor_id' => $u['id'], 'at' => now()]);
  update('deals', (int) $d['id'], $row);
  if ($kind === 'complaint') foreach (array_unique(array_filter([(int) $d['am_id'], (int) $d['owner_id']])) as $who) if ($who !== (int) $u['id']) notify($who, tx('Complaint from ' . $d['client'], 'شكوى من ' . $d['client']), mb_substr($body, 0, 140), '#/client/' . $d['id']);
  return [];
}
function clientReminders(): void {
  $t = today();
  foreach (all("SELECT * FROM deals WHERE status = 'won' AND next_action_at IS NOT NULL AND next_action_at <= ? AND (next_reminded IS NULL OR next_reminded < ?)", [$t, $t]) as $d) {
    $who = (int) ($d['am_id'] ?: $d['owner_id']); if (!$who) continue;
    notify($who, tx('Client follow up: ' . $d['client'], 'متابعة عميل: ' . $d['client']), $d['next_action'] ?: tx('Check in with the client', 'اطمن على العميل'), '#/client/' . $d['id']);
    update('deals', (int) $d['id'], ['next_reminded' => $t]);
  }
}

/* ---------- read ---------- */
function a_leads(): array {
  $u = requireUser(); need(can($u, 'crm.use') || can($u, 'crm.all'));
  $rows = can($u, 'crm.all') ? all('SELECT * FROM leads ORDER BY updated_at DESC') : all('SELECT * FROM leads WHERE owner_id = ? ORDER BY updated_at DESC', [$u['id']]);
  return ['leads' => array_map('leadOut', $rows), 'all' => can($u, 'crm.all'), 'people' => can($u, 'crm.all') ? salesPeople() : [],
    'stages' => LEAD_STAGES, 'sources' => LEAD_SOURCES];
}
function a_lead(): array {
  $u = requireUser();
  $l = leadRow((int) arg('id')); need(canSeeLead($u, $l));
  $acts = all('SELECT a.*, ' . nmSql('e') . ' AS actor FROM lead_activities a LEFT JOIN employees e ON e.id = a.actor_id WHERE a.lead_id = ? ORDER BY a.id DESC', [$l['id']]);
  $deal = $l['deal_id'] ? one('SELECT id, number, status, contract_no, revision FROM deals WHERE id = ?', [$l['deal_id']]) : null;
  return ['lead' => leadOut($l), 'activities' => $acts, 'deal' => $deal, 'all' => can($u, 'crm.all'), 'people' => can($u, 'crm.all') ? salesPeople() : [],
    'can_deal' => can($u, 'deals.use'), 'flow' => dealFlow($l['deal_id'] ? one('SELECT * FROM deals WHERE id = ?', [$l['deal_id']]) : null, $l)];
}

/* ---------- write ---------- */
function a_leadSave(): array {
  $u = requireUser(); need(can($u, 'crm.use'));
  $id = (int) arg('id', 0);
  $row = leadFields();
  if ($id) {
    $l = leadRow($id); need(canSeeLead($u, $l));
    if (array_key_exists('company', $row) && $row['company'] === '') fail('missing_company');
    $row['updated_at'] = now();
    update('leads', $id, $row);
    audit('lead_updated', $l['number']);
    return ['id' => $id];
  }
  if (($row['company'] ?? '') === '') fail('missing_company');
  if ($dup = leadDuplicate($row['company'], $row['phone'] ?? '')) {
    // adding a duplicate on purpose is the sales manager's call: anyone else is refused and the manager hears about the try
    if (arg('force') && !can($u, 'crm.all')) {
      audit('lead_duplicate_refused', $dup['number'], ['company' => $row['company']]);
      foreach (all("SELECT id FROM employees WHERE role = 'sales_manager' AND status != 'left' AND id != ?", [$u['id']]) as $m)
        notify((int) $m['id'], 'Asked to add a duplicate lead: ' . $row['company'] . '||طلب إضافة عميل مكرر: ' . $row['company'],
          ($u['name'] . ' (' . $u['code'] . ') tried to add it again. Existing lead ' . $dup['number'] . '. Add it yourself or reassign the existing one if that is right.') . '||' . (($u['name_ar'] ?: $u['name']) . ' حاول يضيفه تاني. العميل الموجود ' . $dup['number'] . '. ضيفه بنفسك أو حول الموجود لو ده الصح.'),
          '#/crm/' . $dup['id']);
      fail('duplicate_needs_manager', 403);
    }
    // the number and id only go to someone who can open that lead
    if (!arg('force')) fail(canSeeLead($u, $dup) ? 'duplicate_lead:' . $dup['number'] . ':' . $dup['id'] . ':1' : 'duplicate_lead:::0');
  }
  $owner = can($u, 'crm.all') && (int) arg('owner_id', 0) ? (int) arg('owner_id') : (int) $u['id'];
  $id = retryOnDuplicate(function () use (&$num, $row, $owner, $u) { $num = nextLeadNumber(); return insert('leads', $row + ['number' => $num, 'stage' => 'new', 'source' => $row['source'] ?? 'manual', 'owner_id' => $owner,
    'created_by' => $u['id'], 'created_at' => now(), 'updated_at' => now()]); });
  leadLog($id, 'stage', 'new');
  audit('lead_created', $num, ['company' => $row['company']]);
  if ($owner !== (int) $u['id']) notify($owner, tx('A new lead for you: ' . $row['company'], 'عميل محتمل جديد ليك: ' . $row['company']), $num, '#/crm/' . $id);
  return ['id' => $id];
}

function a_leadStage(): array {
  $u = requireUser();
  $l = leadRow((int) arg('id')); need(canSeeLead($u, $l));
  $s = str('stage', 20); need(in_array($s, ['new', 'contacted', 'qualified', 'lost'], true) || ($s === 'offer' && $l['deal_id']), 'bad_stage');
  if ($l['deal_id'] && in_array($l['stage'], ['negotiation', 'won'], true)) fail('follows_deal', 409); // the deal moves it from here on
  $row = ['stage' => $s, 'updated_at' => now()];
  if ($s === 'lost') { $why = str('reason', 300); if ($why === '') fail('missing_reason'); $row['lost_reason'] = $why; }
  update('leads', (int) $l['id'], $row);
  leadLog((int) $l['id'], 'stage', $s . (isset($why) ? ': ' . $why : ''));
  audit('lead_stage', $l['number'], ['stage' => $s]);
  return [];
}

function a_leadNote(): array {
  $u = requireUser();
  $l = leadRow((int) arg('id')); need(canSeeLead($u, $l));
  $kind = str('kind', 20); if (!in_array($kind, LEAD_ACTS, true)) $kind = 'note';
  $body = str('body', 4000); if ($body === '') fail('missing_text');
  leadLog((int) $l['id'], $kind, $body);
  $row = ['updated_at' => now()];
  $na = str('next_action_at', 10);
  if ($na !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $na)) { $row['next_action_at'] = $na; $row['next_action'] = str('next_action', 300); $row['reminded_on'] = null; }
  if ($l['stage'] === 'new' && $kind !== 'note') { $row['stage'] = 'contacted'; leadLog((int) $l['id'], 'stage', 'contacted'); }
  update('leads', (int) $l['id'], $row);
  return [];
}

function a_leadAssign(): array {
  $u = requireUser(); need(can($u, 'crm.all'));
  $l = leadRow((int) arg('id'));
  $to = (int) arg('owner_id'); need((bool) one("SELECT id FROM employees WHERE id = ? AND role IN ('sales','sales_manager') AND status != 'left'", [$to]), 'bad_owner');
  update('leads', (int) $l['id'], ['owner_id' => $to, 'updated_at' => now()]);
  if ($l['deal_id']) update('deals', (int) $l['deal_id'], ['owner_id' => $to]);
  $name = val('SELECT COALESCE(name_ar, name) FROM employees WHERE id = ?', [$to]);
  leadLog((int) $l['id'], 'assign', (string) $name);
  audit('lead_assigned', $l['number'], ['to' => $to]);
  if ($to !== (int) $u['id']) notify($to, tx('A lead was passed to you: ' . $l['company'], 'عميل محتمل اتحول ليك: ' . $l['company']), $l['number'], '#/crm/' . $l['id']);
  return [];
}

/** Build the price card for a lead: a deal that starts from the company standard. */
function a_leadToDeal(): array {
  $u = requireUser(); need(can($u, 'deals.use'));
  $l = leadRow((int) arg('id')); need(canSeeLead($u, $l));
  if ($l['deal_id']) return ['deal_id' => (int) $l['deal_id']];
  $owner = (int) ($l['owner_id'] ?: $u['id']);
  $ownerRow = one('SELECT * FROM employees WHERE id = ?', [$owner]) ?: $u;
  $dealId = createDeal($ownerRow, $l['company'], (int) $l['id']);
  update('leads', (int) $l['id'], ['deal_id' => $dealId, 'stage' => 'offer', 'updated_at' => now()]);
  leadLog((int) $l['id'], 'stage', 'offer');
  return ['deal_id' => $dealId];
}

/** Keep a lead's stage in step with its deal. Called after every deal change. */
function leadSyncDeal(int $dealId): void {
  $d = one('SELECT id, status, lead_id, owner_id FROM deals WHERE id = ?', [$dealId]);
  if (!$d || !$d['lead_id']) return;
  $stage = ['draft' => 'offer', 'offer_sent' => 'offer', 'accepted' => 'offer', 'pending_approval' => 'negotiation', 'contract_waiting' => 'negotiation',
    'contract_uploaded' => 'negotiation', 'won' => 'won', 'lost' => 'lost'][$d['status']] ?? null;
  $l = one('SELECT id, stage FROM leads WHERE id = ?', [$d['lead_id']]);
  if (!$stage || !$l || $l['stage'] === $stage) return;
  update('leads', (int) $l['id'], ['stage' => $stage, 'updated_at' => now()] + ($stage === 'lost' ? ['lost_reason' => 'deal'] : []));
  leadLog((int) $l['id'], 'stage', $stage);
}

/* ---------- the public sign up form (no login) ----------
   Spam checks: a hidden field only robots fill in, a time trap (the form must be open at least 3 seconds; the token comes
   from leadForm and is signed by the server), and a limit of 5 sends an hour from one IP, counted on every send
   (new, repeat or robot). The consent box must be ticked; its time is kept on the lead. */
const JOIN_MIN_SECONDS = 3, JOIN_TOKEN_HOURS = 2, JOIN_PER_IP_HOUR = 5;
function joinSecret(): string {
  $s = setting('join_secret');
  if (!$s) { $s = bin2hex(random_bytes(32)); setSetting('join_secret', $s); }
  return (string) $s;
}
function joinToken(int $t): string { return $t . '.' . substr(hash_hmac('sha256', 'join|' . $t, joinSecret()), 0, 32); }
function a_leadForm(): array { return ['token' => joinToken(time())]; }
function a_leadPublic(): array {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('post_required', 405);
  if (!(setting('crm')['public_form'] ?? true)) fail('closed', 403);
  $ip = clientIp();
  if (throttleHit('join_' . $ip, JOIN_PER_IP_HOUR, 3600)) fail('too_many', 429);
  if (trim((string) arg('website', '')) !== '') return ['received' => true]; // a hidden field only robots fill in
  [$t, $sig] = array_pad(explode('.', str('token', 80), 2), 2, '');
  if (!ctype_digit($t) || !hash_equals(joinToken((int) $t), $t . '.' . $sig) || time() - (int) $t > JOIN_TOKEN_HOURS * 3600) fail('form_expired');
  if (time() - (int) $t < JOIN_MIN_SECONDS) fail('too_fast');
  if (!arg('consent')) fail('missing_consent');
  $row = leadFields();
  unset($row['next_action'], $row['next_action_at'], $row['reminded_on']);
  if (($row['company'] ?? '') === '') fail('missing_company');
  if (($row['contact_name'] ?? '') === '') fail('missing_name');
  if (!preg_match('/^\+?[0-9 ]{8,16}$/', $row['phone'] ?? '')) fail('bad_phone');
  $msg = str('message', 2000);
  if ($dup = leadDuplicate($row['company'], $row['phone'])) {
    leadLog((int) $dup['id'], 'note', 'Asked again through the website form (consent given ' . now() . ')' . ($msg !== '' ? ': ' . $msg : ''), 0);
    update('leads', (int) $dup['id'], ['updated_at' => now(), 'consent_at' => now()] + (in_array($dup['stage'], ['won', 'lost'], true) ? [] : ['next_action' => 'Call back: asked again on the website', 'next_action_at' => today(), 'reminded_on' => null]));
    if ($dup['owner_id']) notify((int) $dup['owner_id'], tx('Asked again on the website: ' . $dup['company'], 'طلب تاني من الموقع: ' . $dup['company']), $dup['number'], '#/crm/' . $dup['id']);
    return ['received' => true];
  }
  $owner = (setting('crm')['auto_assign'] ?? true) ? autoOwner() : null;
  $id = retryOnDuplicate(function () use (&$num, $row, $owner, $msg, $ip) { $num = nextLeadNumber(); return insert('leads', $row + ['number' => $num, 'stage' => 'new', 'source' => 'website', 'owner_id' => $owner, 'message' => $msg, 'ip' => $ip, 'consent_at' => now(),
    'next_action' => 'اتصل بالعميل', 'next_action_at' => today(), 'created_at' => now(), 'updated_at' => now()]); });
  leadLog($id, 'stage', 'new', 0);
  audit('lead_from_website', $num, ['company' => $row['company']]);
  $title = tx('A new lead from the website: ' . $row['company'], 'عميل محتمل جديد من الموقع: ' . $row['company']);
  $body = tx($num . ($row['monthly_volume'] ?? null ? ' · ' . $row['monthly_volume'] . ' shipments a month' : '') . ' · please call them today', $num . ($row['monthly_volume'] ?? null ? ' · ' . $row['monthly_volume'] . ' شحنة في الشهر' : '') . ' · اتصل بيه النهارده');
  if ($owner) notify($owner, $title, $body, '#/crm/' . $id);
  foreach (all("SELECT id FROM employees WHERE role = 'sales_manager' AND status != 'left'") as $m) if ((int) $m['id'] !== $owner) notify((int) $m['id'], $title, $body, '#/crm/' . $id);
  return ['received' => true];
}

/* ---------- follow up reminders (run by tick) ---------- */
function leadReminders(): void {
  $t = today();
  clientReminders();
  if (function_exists('dealScanReminders')) dealScanReminders(); // issued contracts still waiting for the signed copy (deals.php)
  foreach (all("SELECT * FROM leads WHERE stage NOT IN ('won','lost') AND owner_id IS NOT NULL AND next_action_at IS NOT NULL AND next_action_at <= ?
    AND (reminded_on IS NULL OR reminded_on < ?)", [$t, $t]) as $l) {
    notify((int) $l['owner_id'], tx(($l['next_action_at'] < $t ? 'Follow up overdue: ' : 'Follow up today: ') . $l['company'], ($l['next_action_at'] < $t ? 'متابعة متأخرة: ' : 'متابعة النهارده: ') . $l['company']), $l['next_action'] ?: tx('Follow up with the client', 'تابع مع العميل'), '#/crm/' . $l['id']);
    update('leads', (int) $l['id'], ['reminded_on' => $t]);
  }
  // open leads nobody has touched for a while go to the sales managers, once a week at most
  $days = (int) (setting('crm')['stale_days'] ?? 7);
  if ($days > 0 && setting('crm_stale_run') !== $t) {
    setSetting('crm_stale_run', $t);
    $cut = date('Y-m-d H:i:s', time() - $days * 86400);
    $stale = all("SELECT number, company FROM leads WHERE stage NOT IN ('won','lost') AND updated_at < ?", [$cut]);
    if ($stale && date('N') === '7') foreach (all("SELECT id FROM employees WHERE role = 'sales_manager' AND status != 'left'") as $m)
      notify((int) $m['id'], tx(count($stale) . ' leads nobody touched for ' . $days . ' days', count($stale) . ' عميل محتمل محدش لمسهم من ' . $days . ' أيام'), implode(', ', array_slice(array_column($stale, 'company'), 0, 8)), '#/crm');
  }
}

/* ---------- portfolio: won clients and who looks after them ---------- */
function a_portfolio(): array {
  $u = requireUser(); need(can($u, 'crm.use') || can($u, 'deals.all'));
  $all = can($u, 'deals.all');
  $rows = all('SELECT d.id, d.number, d.client, d.owner_id, d.am_id, d.contract_no, d.revision, d.verified_at, d.lead_id, d.data, l.monthly_volume, l.city, l.business_type, l.phone, l.contact_name
    FROM deals d LEFT JOIN leads l ON l.id = d.lead_id WHERE d.status = ?' . ($all ? '' : ' AND (d.owner_id = ? OR d.am_id = ?)') . ' ORDER BY d.verified_at DESC',
    $all ? ['won'] : ['won', $u['id'], $u['id']]);
  $month = date('Y-m', strtotime('first day of last month'));
  foreach ($rows as &$r) {
    $data = json_decode((string) $r['data'], true) ?: [];
    $r['start'] = $data['k']['start'] ?? null;
    $r['owner'] = one('SELECT id, code, name, name_ar FROM employees WHERE id = ?', [$r['owner_id']]);
    $r['am'] = $r['am_id'] ? one('SELECT id, code, name, name_ar FROM employees WHERE id = ?', [$r['am_id']]) : null;
    $last = one('SELECT month, shipments, revenue FROM merchant_months WHERE deal_id = ? ORDER BY month DESC LIMIT 1', [$r['id']]);
    $r['last_month'] = $last; $r['month_no'] = $last ? shipIndex((int) $r['id'], $last['month']) : 0;
    $r['monthly_volume'] = $r['monthly_volume'] === null ? null : (int) $r['monthly_volume'];
    $r['health'] = clientHealth((int) $r['id']);
    unset($r['data']);
  }
  return ['clients' => $rows, 'all' => $all, 'can_assign' => can($u, 'deals.manage'), 'people' => can($u, 'deals.manage') ? salesPeople() : [], 'ams' => can($u, 'deals.manage') ? accountManagers() : []];
}

/** Hand a client (deal and its lead) to another salesperson. */
function a_dealAssign(): array {
  $u = requireUser(); need(can($u, 'deals.manage'));
  $d = dealRow((int) arg('id'));
  $to = (int) arg('owner_id');
  if ($to === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403); // nobody hands themselves a client (and its commission)
  need((bool) one("SELECT id FROM employees WHERE id = ? AND role IN ('sales','sales_manager') AND status != 'left'", [$to]), 'bad_owner');
  update('deals', (int) $d['id'], ['owner_id' => $to, 'updated_at' => now()]);
  if ($d['lead_id']) update('leads', (int) $d['lead_id'], ['owner_id' => $to]);
  audit('deal_assigned', $d['number'], ['from' => (int) $d['owner_id'], 'to' => $to]);
  if ((int) $d['owner_id'] && (int) $d['owner_id'] !== $to) notify((int) $d['owner_id'], tx('A client moved from your portfolio: ' . $d['client'], 'عميل اتنقل من محفظتك: ' . $d['client']), tx('Moved by ' . nameEn($u) . '. Talk to your manager if this is a surprise.', 'نقله ' . nameAr($u) . '. كلم مديرك لو ده مفاجأة ليك'), '#/portfolio');
  if ($u['role'] !== 'ceo') notifyRole('ceo', tx('Client reassigned: ' . $d['client'], 'عميل اتنقل: ' . $d['client']), tx('Moved by ' . nameEn($u), 'نقله ' . nameAr($u)), '#/deals/' . $d['id']);
  if ($to !== (int) $u['id']) notify($to, tx('A client joined your portfolio: ' . $d['client'], 'عميل اتحول لمحفظتك: ' . $d['client']), $d['contract_no'] ?: $d['number'], '#/deals/' . $d['id']);
  return [];
}

/** Admin check that Slack works: sends the caller a direct message. */
function a_slackTest(): array {
  $u = requireUser(); need(can($u, 'settings.manage'));
  if (!cfg('slack_token')) fail('no_slack_token');
  $r = slackDM((int) $u['id'], 'People of Shiply', tx('Test message: Slack is working.', 'رسالة تجربة: Slack شغال.'), '#/home');
  if (empty($r['ok'])) fail('slack_' . ($r['error'] ?? 'error'));
  return [];
}
