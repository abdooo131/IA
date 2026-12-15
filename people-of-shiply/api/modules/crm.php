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
  unset($l['ip']);
  return $l;
}
function leadFields(): array {
  $row = [];
  foreach (['company' => 200, 'contact_name' => 150, 'phone' => 40, 'email' => 190, 'city' => 100, 'business_type' => 100, 'next_action' => 300] as $k => $max)
    if (arg($k) !== null) $row[$k] = str($k, $max);
  if (arg('monthly_volume') !== null) $row['monthly_volume'] = arg('monthly_volume') === '' ? null : max(0, (int) arg('monthly_volume'));
  if (arg('next_action_at') !== null) { $d = str('next_action_at', 10); $row['next_action_at'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null; $row['reminded_on'] = null; }
  if (arg('source') !== null) { $s = str('source', 30); $row['source'] = in_array($s, LEAD_SOURCES, true) ? $s : 'other'; }
  if (isset($row['email']) && $row['email'] !== '' && !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) fail('bad_email');
  return $row;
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
  $acts = all('SELECT a.*, COALESCE(e.name_ar, e.name) AS actor FROM lead_activities a LEFT JOIN employees e ON e.id = a.actor_id WHERE a.lead_id = ? ORDER BY a.id DESC', [$l['id']]);
  $deal = $l['deal_id'] ? one('SELECT id, number, status, contract_no, revision FROM deals WHERE id = ?', [$l['deal_id']]) : null;
  return ['lead' => leadOut($l), 'activities' => $acts, 'deal' => $deal, 'all' => can($u, 'crm.all'), 'people' => can($u, 'crm.all') ? salesPeople() : [],
    'can_deal' => can($u, 'deals.use')];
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
  $owner = can($u, 'crm.all') && (int) arg('owner_id', 0) ? (int) arg('owner_id') : (int) $u['id'];
  $num = nextLeadNumber();
  $id = insert('leads', $row + ['number' => $num, 'stage' => 'new', 'source' => $row['source'] ?? 'manual', 'owner_id' => $owner,
    'created_by' => $u['id'], 'created_at' => now(), 'updated_at' => now()]);
  leadLog($id, 'stage', 'new');
  audit('lead_created', $num, ['company' => $row['company']]);
  if ($owner !== (int) $u['id']) notify($owner, 'عميل محتمل جديد ليك: ' . $row['company'], $num, '#/crm/' . $id);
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
  if ($to !== (int) $u['id']) notify($to, 'عميل محتمل اتحول ليك: ' . $l['company'], $l['number'], '#/crm/' . $l['id']);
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
  $stage = ['draft' => 'offer', 'offer_sent' => 'offer', 'pending_approval' => 'negotiation', 'contract_waiting' => 'negotiation',
    'contract_uploaded' => 'negotiation', 'won' => 'won', 'lost' => 'lost'][$d['status']] ?? null;
  $l = one('SELECT id, stage FROM leads WHERE id = ?', [$d['lead_id']]);
  if (!$stage || !$l || $l['stage'] === $stage) return;
  update('leads', (int) $l['id'], ['stage' => $stage, 'updated_at' => now()] + ($stage === 'lost' ? ['lost_reason' => 'deal'] : []));
  leadLog((int) $l['id'], 'stage', $stage);
}

/* ---------- the public sign up form (no login) ---------- */
function a_leadPublic(): array {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('post_required', 405);
  if (!(setting('crm')['public_form'] ?? true)) fail('closed', 403);
  if (trim((string) arg('website', '')) !== '') return ['received' => true]; // a hidden field only robots fill in
  $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
  if ((int) val('SELECT COUNT(*) FROM leads WHERE ip = ? AND created_at > ?', [$ip, date('Y-m-d H:i:s', time() - 3600)]) >= 5) fail('too_many', 429);
  $row = leadFields();
  unset($row['next_action'], $row['next_action_at'], $row['reminded_on']);
  if (($row['company'] ?? '') === '') fail('missing_company');
  if (($row['contact_name'] ?? '') === '') fail('missing_name');
  if (!preg_match('/^\+?[0-9 ]{8,16}$/', $row['phone'] ?? '')) fail('bad_phone');
  $msg = str('message', 2000);
  $owner = (setting('crm')['auto_assign'] ?? true) ? autoOwner() : null;
  $num = nextLeadNumber();
  $id = insert('leads', $row + ['number' => $num, 'stage' => 'new', 'source' => 'website', 'owner_id' => $owner, 'message' => $msg, 'ip' => $ip,
    'next_action' => 'اتصل بالعميل', 'next_action_at' => today(), 'created_at' => now(), 'updated_at' => now()]);
  leadLog($id, 'stage', 'new', 0);
  audit('lead_from_website', $num, ['company' => $row['company']]);
  $title = 'عميل محتمل جديد من الموقع: ' . $row['company'];
  $body = $num . ($row['monthly_volume'] ?? null ? ' · ' . $row['monthly_volume'] . ' شحنة في الشهر' : '') . ' · اتصل بيه النهارده';
  if ($owner) notify($owner, $title, $body, '#/crm/' . $id);
  foreach (all("SELECT id FROM employees WHERE role = 'sales_manager' AND status != 'left'") as $m) if ((int) $m['id'] !== $owner) notify((int) $m['id'], $title, $body, '#/crm/' . $id);
  return ['received' => true];
}

/* ---------- follow up reminders (run by tick) ---------- */
function leadReminders(): void {
  $t = today();
  foreach (all("SELECT * FROM leads WHERE stage NOT IN ('won','lost') AND owner_id IS NOT NULL AND next_action_at IS NOT NULL AND next_action_at <= ?
    AND (reminded_on IS NULL OR reminded_on < ?)", [$t, $t]) as $l) {
    notify((int) $l['owner_id'], ($l['next_action_at'] < $t ? 'متابعة متأخرة: ' : 'متابعة النهارده: ') . $l['company'], $l['next_action'] ?: 'تابع مع العميل', '#/crm/' . $l['id']);
    update('leads', (int) $l['id'], ['reminded_on' => $t]);
  }
  // open leads nobody has touched for a while go to the sales managers, once a week at most
  $days = (int) (setting('crm')['stale_days'] ?? 7);
  if ($days > 0 && setting('crm_stale_run') !== $t) {
    setSetting('crm_stale_run', $t);
    $cut = date('Y-m-d H:i:s', time() - $days * 86400);
    $stale = all("SELECT number, company FROM leads WHERE stage NOT IN ('won','lost') AND updated_at < ?", [$cut]);
    if ($stale && date('N') === '7') foreach (all("SELECT id FROM employees WHERE role = 'sales_manager' AND status != 'left'") as $m)
      notify((int) $m['id'], count($stale) . ' عميل محتمل محدش لمسهم من ' . $days . ' أيام', implode('، ', array_slice(array_column($stale, 'company'), 0, 8)), '#/crm');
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
    unset($r['data']);
  }
  return ['clients' => $rows, 'all' => $all, 'can_assign' => can($u, 'deals.manage'), 'people' => can($u, 'deals.manage') ? salesPeople() : [], 'ams' => can($u, 'deals.manage') ? accountManagers() : []];
}

/** Hand a client (deal and its lead) to another salesperson. */
function a_dealAssign(): array {
  $u = requireUser(); need(can($u, 'deals.manage'));
  $d = dealRow((int) arg('id'));
  $to = (int) arg('owner_id'); need((bool) one("SELECT id FROM employees WHERE id = ? AND role IN ('sales','sales_manager') AND status != 'left'", [$to]), 'bad_owner');
  update('deals', (int) $d['id'], ['owner_id' => $to, 'updated_at' => now()]);
  if ($d['lead_id']) update('leads', (int) $d['lead_id'], ['owner_id' => $to]);
  audit('deal_assigned', $d['number'], ['from' => (int) $d['owner_id'], 'to' => $to]);
  if ($to !== (int) $u['id']) notify($to, 'عميل اتحول لمحفظتك: ' . $d['client'], $d['contract_no'] ?: $d['number'], '#/deals/' . $d['id']);
  return [];
}

/** Admin check that Slack works: sends the caller a direct message. */
function a_slackTest(): array {
  $u = requireUser(); need(can($u, 'settings.manage'));
  if (!cfg('slack_token')) fail('no_slack_token');
  $r = slackDM((int) $u['id'], 'People of Shiply', 'رسالة تجربة: Slack شغال.', '#/home');
  if (empty($r['ok'])) fail('slack_' . ($r['error'] ?? 'error'));
  return [];
}
