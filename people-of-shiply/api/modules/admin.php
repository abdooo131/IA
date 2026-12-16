<?php
// Notifications, sites, settings, holidays, announcements, audit log
declare(strict_types=1);

function a_notifications(): array {
  $u = requireUser();
  return ['notifications' => all('SELECT * FROM notifications WHERE employee_id = ? ORDER BY id DESC LIMIT 60', [$u['id']])];
}
function a_notifRead(): array {
  $u = requireUser();
  if (arg('id')) q('UPDATE notifications SET read_at = ? WHERE id = ? AND employee_id = ?', [now(), (int) arg('id'), $u['id']]);
  else q('UPDATE notifications SET read_at = ? WHERE employee_id = ? AND read_at IS NULL', [now(), $u['id']]);
  return [];
}

function a_sites(): array { requireUser(); return ['sites' => all('SELECT * FROM sites ORDER BY active DESC, name')]; }
function a_siteSave(): array {
  $u = requireUser(); need(can($u, 'sites.manage'));
  $row = ['name' => str('name', 150), 'kind' => in_array(arg('kind'), ['office', 'hub', 'warehouse'], true) ? arg('kind') : 'office',
    'lat' => (float) arg('lat'), 'lng' => (float) arg('lng'), 'radius' => max(20, min(2000, (int) arg('radius', 100))), 'active' => arg('active', 1) ? 1 : 0];
  if (!$row['name']) fail('missing_name');
  if (abs($row['lat']) > 90 || abs($row['lng']) > 180 || (!$row['lat'] && !$row['lng'])) fail('bad_location');
  $id = (int) arg('id', 0);
  if ($id) update('sites', $id, $row); else $id = insert('sites', $row);
  audit('site_saved', $row['name'], $row);
  return ['id' => $id];
}

const EDITABLE_SETTINGS = ['company', 'attendance', 'leave', 'probation', 'documents', 'chains', 'crm', 'slack', 'levels', 'kpis', 'commission', 'payroll',
  'schedules', 'on_call', 'tracks', 'job_titles', 'bonus', 'discipline', 'rules_policy', 'penalties', 'two_step', 'overtime'];
function a_settings(): array {
  $u = requireUser(); need(can($u, 'settings.manage'));
  $out = []; foreach (EDITABLE_SETTINGS as $k) $out[$k] = setting($k);
  return ['settings' => $out, 'defaults' => defaultSettings(), 'slack_token' => (bool) cfg('slack_token'), 'app_url' => (string) cfg('app_url', '')];
}
function a_settingsSave(): array {
  $u = requireUser();
  $k = str('key', 40); if (!in_array($k, EDITABLE_SETTINGS, true)) fail('bad_key');
  need(can($u, 'settings.manage') || (in_array($k, ['commission', 'payroll', 'bonus'], true) && hasRole($u, 'finance')));
  if ($k === 'rules_policy' && !hasRole($u, 'ceo', 'admin')) fail('not_allowed', 403); // publishing the rules to everyone is a CEO decision
  if (in_array($k, ['chains', 'penalties', 'two_step', 'overtime'], true) && $u['role'] !== 'ceo') fail('not_allowed', 403); // who approves what, the penalties regulation and how overtime is recorded are the CEO's
  $v = arg('value'); if (!is_array($v)) fail('bad_value');
  if (in_array($k, ['commission', 'payroll', 'bonus'], true) && !hasRole($u, 'ceo', 'finance')) fail('not_allowed', 403); // money rules: finance and the CEO only
  if ($k === 'chains') { // every step must be a real role (or the line manager), and payroll is always signed by the CEO
    foreach ($v as $type => $steps) { if (!is_array($steps)) fail('bad_value'); foreach ($steps as $s) if ($s !== 'manager' && !in_array($s, ROLES, true)) fail('bad_value'); }
    $v['payroll'] = ['ceo'];
  }
  if ($k === 'overtime') { // how automatic overtime is recorded and who confirms it
    $o = array_replace(overtimeCfg(), $v);
    if (!in_array($o['approval'], ['manager', 'auto'], true)) fail('bad_value');
    foreach (['night_from', 'night_to'] as $x) if (!preg_match('/^\d{2}:\d{2}$/', (string) $o[$x])) fail('bad_time');
    $o['step_minutes'] = (int) $o['step_minutes']; $o['min_minutes'] = (int) $o['min_minutes']; $o['catchup_days'] = (int) $o['catchup_days']; $o['max_hours'] = (float) $o['max_hours']; $o['off_days'] = (bool) $o['off_days'];
    if ($o['step_minutes'] < 1 || $o['step_minutes'] > 120 || $o['min_minutes'] < 0 || $o['min_minutes'] > 240 || $o['max_hours'] < 0 || $o['max_hours'] > 12 || $o['catchup_days'] < 1 || $o['catchup_days'] > 31) fail('bad_value');
    $v = $o;
  }
  if ($k === 'two_step') $v = ['roles' => array_values(array_intersect((array) ($v['roles'] ?? []), allRoles()))];
  if ($k === 'levels') $v = cleanLevels($v); // G1 to G10 always stay; names in English and Arabic, pay band from and to
  $merged = array_is_list($v) ? $v : array_replace(defaultSettings()[$k], setting($k, []), $v); // lists (levels) are replaced whole
  if ($k === 'commission' && $u['role'] !== 'ceo') $merged['clawback_months'] = (int) ((setting('commission') ?: [])['clawback_months'] ?? 0); // the clawback is a CEO decision (a_clawbackSetting)
  if ($k === 'attendance') { // the go live date decides from when absence counts: a CEO decision, a real date or empty
    $gl = $merged['go_live'] ?? null; if ($gl === '') $gl = $merged['go_live'] = null;
    if ($gl !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $gl)) fail('bad_date');
    if ($gl !== (setting('attendance')['go_live'] ?? null) && $u['role'] !== 'ceo') fail('ceo_only', 403);
  }
  if ($k === 'rules_policy') { // rules never apply to days before they were published
    $was = setting('rules_policy', []);
    $merged['published_on'] = !empty($merged['published']) ? (!empty($was['published']) && !empty($was['published_on']) ? $was['published_on'] : today()) : null;
  }
  setSetting($k, $merged);
  audit('settings_saved', $k, $v);
  syncRulesPolicy(); // the public work rules always say what the settings say
  // a grade or a job's grade changed: people whose line manager no longer sits above them (a warning, never a block)
  if (in_array($k, ['levels', 'job_titles'], true) && function_exists('gradeWarnings')) {
    $gw = [];
    foreach (all("SELECT id FROM employees WHERE status != 'left' AND manager_id IS NOT NULL AND level IS NOT NULL AND level != ''") as $p)
      foreach (gradeWarnings((int) $p['id']) as $w) if ($w['kind'] === 'manager') $gw[] = $w;
    return ['value' => $merged, 'grade_warnings' => $gw];
  }
  return ['value' => $merged];
}

function a_holidays(): array { requireUser(); return ['holidays' => all('SELECT * FROM holidays WHERE day >= ? ORDER BY day', [date('Y') . '-01-01'])]; }
function a_holidaySave(): array {
  $u = requireUser(); need(can($u, 'settings.manage'));
  $day = str('day', 10); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) fail('bad_date');
  insert('holidays', ['day' => $day, 'name' => str('name', 150), 'name_ar' => str('name_ar', 150)]);
  audit('holiday_added', $day);
  return [];
}
function a_holidayDelete(): array { $u = requireUser(); need(can($u, 'settings.manage')); q('DELETE FROM holidays WHERE id = ?', [(int) arg('id')]); audit('holiday_deleted', (string) arg('id')); return []; }

function a_announcements(): array { requireUser(); return ['announcements' => all('SELECT a.*, ' . nmSql('e') . ' AS author FROM announcements a LEFT JOIN employees e ON e.id = a.created_by ORDER BY pinned DESC, a.id DESC LIMIT 50')]; }
function a_announce(): array {
  $u = requireUser(); need(can($u, 'announce'));
  if (arg('delete')) { q('DELETE FROM announcements WHERE id = ?', [(int) arg('delete')]); audit('announcement_deleted', (string) arg('delete')); return []; }
  // written in English, Arabic or both; a reader whose language is missing sees the other one
  $t = str('title', 300); $ta = str('title_ar', 300); if (!$t && !$ta) fail('missing_title');
  $b = str('body', 5000); $ba = str('body_ar', 5000);
  $id = insert('announcements', ['title' => $t ?: $ta, 'body' => $b ?: $ba, 'title_ar' => $ta ?: null, 'body_ar' => $ba ?: null, 'pinned' => arg('pinned') ? 1 : 0, 'created_by' => $u['id'], 'created_at' => now()]);
  foreach (all("SELECT id FROM employees WHERE status != 'left' AND id != ?", [$u['id']]) as $e) notify((int) $e['id'], tx('Announcement: ' . ($t ?: $ta), 'إعلان: ' . ($ta ?: $t)), tx(mb_substr($b ?: $ba, 0, 160), mb_substr($ba ?: $b, 0, 160)), '#/home');
  audit('announcement', $t ?: $ta);
  return ['id' => $id];
}

/** Who looked at pay: a line in the audit log that only the CEO can read. Repeats by the same person within 10 minutes are written once. */
function salaryViewed(string $what, string $target = ''): void {
  $uid = $_SESSION['uid'] ?? null; if (!$uid) return;
  $t = $what . ':' . $target;
  if (val('SELECT COUNT(*) FROM audit WHERE action = ? AND actor_id = ? AND target = ? AND at > ?', ['salary_viewed', $uid, $t, date('Y-m-d H:i:s', time() - 600)])) return;
  audit('salary_viewed', $t);
}

function a_audit(): array {
  $u = requireUser(); need(can($u, 'audit.view'));
  $w = []; $p = [];
  if ($u['role'] !== 'ceo') { $w[] = 'a.action != ?'; $p[] = 'salary_viewed'; } // who looked at salaries: the CEO only
  if ($s = str('q', 80)) { $w[] = '(a.action LIKE ? OR a.target LIKE ?)'; $p[] = "%$s%"; $p[] = "%$s%"; }
  $from = str('from', 10); if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $w[] = 'a.at >= ?'; $p[] = $from . ' 00:00:00'; }
  $to = str('to', 10); if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $w[] = 'a.at <= ?'; $p[] = $to . ' 23:59:59'; }
  if ($act = str('action', 80)) { $w[] = 'a.action = ?'; $p[] = $act; }
  if ($who = (int) arg('actor', 0)) { $w[] = 'a.actor_id = ?'; $p[] = $who; }
  $where = $w ? ' WHERE ' . implode(' AND ', $w) : '';
  $actions = array_column(all('SELECT DISTINCT action FROM audit' . ($u['role'] !== 'ceo' ? " WHERE action != 'salary_viewed'" : '') . ' ORDER BY action'), 'action');
  $people = all('SELECT DISTINCT e.id, e.code, e.name, e.name_ar FROM audit a JOIN employees e ON e.id = a.actor_id ORDER BY e.code');
  return ['rows' => all("SELECT a.*, e.code AS actor_code, " . nmSql('e') . " AS actor FROM audit a LEFT JOIN employees e ON e.id = a.actor_id$where ORDER BY a.id DESC LIMIT 500", $p),
    'actions' => $actions, 'people' => $people, 'is_ceo' => $u['role'] === 'ceo'];
}
