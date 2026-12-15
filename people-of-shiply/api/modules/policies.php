<?php
// Policy library: versions, "read and agree", who agreed and when
declare(strict_types=1);

/** Who a policy is for: departments, roles, work patterns and job tracks. An empty list means no limit on that point. */
function policyAudience($p): array {
  $a = is_array($p) ? json_decode((string) ($p['audience'] ?? ''), true) : json_decode((string) $p, true);
  $a = is_array($a) ? $a : [];
  $out = [];
  foreach (['departments', 'roles', 'schedules', 'tracks'] as $k) $out[$k] = array_values(array_filter(array_map('strval', (array) ($a[$k] ?? [])), 'strlen'));
  return $out;
}
function policyForEveryone(array $p): bool { return !array_filter(policyAudience($p)); }
/** Does this policy apply to this person? */
function policyApplies(array $p, array $e): bool {
  $a = policyAudience($p);
  if ($a['departments'] && !in_array((string) ($e['department_id'] ?? ''), $a['departments'], true)) return false;
  if ($a['roles'] && !in_array((string) $e['role'], $a['roles'], true)) return false;
  if ($a['schedules'] && !in_array((string) (scheduleKey($e)), $a['schedules'], true)) return false;
  if ($a['tracks'] && !in_array((string) ((jobTitle($e['job_key'] ?? null) ?? [])['track'] ?? ''), $a['tracks'], true)) return false;
  return true;
}
function scheduleKey(array $e): string { if (!empty($e['schedule'])) return (string) $e['schedule']; $t = jobTitle($e['job_key'] ?? null); return (string) ($t['schedule'] ?? 'office'); }
/** The people a policy applies to (not those who left). */
function policyPeople(array $p): array { return array_values(array_filter(all("SELECT * FROM employees WHERE status != 'left'"), fn($e) => policyApplies($p, $e))); }

function pendingPolicies(array $u): array {
  $rows = all('SELECT p.id, p.title, p.title_ar, p.version, p.category, p.audience FROM policies p WHERE p.active = 1 AND NOT EXISTS
    (SELECT 1 FROM policy_acks a WHERE a.policy_id = p.id AND a.version = p.version AND a.employee_id = ?) ORDER BY p.id', [$u['id']]);
  return array_values(array_filter($rows, fn($p) => policyApplies($p, $u)));
}

function a_policies(): array {
  $u = requireUser();
  $rows = all('SELECT p.*, (SELECT acked_at FROM policy_acks a WHERE a.policy_id = p.id AND a.version = p.version AND a.employee_id = ?) AS my_ack FROM policies p' . (can($u, 'policies.manage') ? '' : ' WHERE p.active = 1') . ' ORDER BY p.category, p.id',
    [$u['id']]);
  $manage = can($u, 'policies.manage');
  // each person sees the policies that apply to them; HR and the CEO see all of them, marked
  foreach ($rows as &$r) { $r['applies'] = policyApplies($r, $u); $r['audience'] = policyAudience($r); $r['everyone'] = policyForEveryone($r); }
  unset($r);
  if (!$manage) $rows = array_values(array_filter($rows, fn($r) => $r['applies']));
  if ($manage) {
    foreach ($rows as &$r) {
      $ids = array_map(fn($e) => (int) $e['id'], policyPeople($r));
      $acked = array_map('intval', array_column(all('SELECT DISTINCT employee_id FROM policy_acks WHERE policy_id = ? AND version = ?', [$r['id'], $r['version']]), 'employee_id'));
      $r['total'] = count($ids); $r['acked_count'] = count(array_intersect($ids, $acked));
    }
    unset($r);
  }
  return ['policies' => $rows];
}

function a_policySave(): array {
  $u = requireUser(); need(can($u, 'policies.manage'));
  $id = (int) arg('id', 0);
  $row = ['title' => str('title', 200), 'title_ar' => str('title_ar', 200), 'body' => (string) arg('body', ''), 'body_ar' => (string) arg('body_ar', ''), 'category' => str('category', 60), 'active' => arg('active', 1) ? 1 : 0];
  $aud = policyAudience(json_encode((array) arg('audience', [])));
  $row['audience'] = array_filter($aud) ? json_encode($aud) : null;
  if (!$row['title'] && !$row['title_ar']) fail('missing_title');
  if ($id) {
    $old = one('SELECT * FROM policies WHERE id = ?', [$id]); if (!$old) fail('not_found', 404);
    $newVersion = ($old['body'] !== $row['body'] || $old['body_ar'] !== $row['body_ar']);
    if ($newVersion) { $row['version'] = (int) $old['version'] + 1; $row['published_at'] = now(); $row['published_by'] = $u['id']; }
    update('policies', $id, $row);
    if ($newVersion) keepPolicyVersion($id);
    audit('policy_updated', $row['title'] ?: $row['title_ar'], ['version' => $row['version'] ?? $old['version']]);
    if ($newVersion && $row['active']) foreach (policyPeople($row) as $e) notify((int) $e['id'], 'تحديث سياسة تخصك: ' . ($row['title_ar'] ?: $row['title']), 'اتعدلت حاجات فيها. اقراها على مهلك ووافق عليها', '#/policies');
    return ['id' => $id];
  }
  $id = insert('policies', $row + ['version' => 1, 'published_at' => now(), 'published_by' => $u['id']]);
  keepPolicyVersion($id);
  audit('policy_created', $row['title'] ?: $row['title_ar']);
  if ($row['active']) foreach (policyPeople($row) as $e) notify((int) $e['id'], 'سياسة جديدة تخصك: ' . ($row['title_ar'] ?: $row['title']), 'اقراها على مهلك ووافق عليها', '#/policies');
  return ['id' => $id];
}

function a_policyAck(): array {
  $u = requireUser();
  $p = one('SELECT * FROM policies WHERE id = ? AND active = 1', [(int) arg('id')]); if (!$p) fail('not_found', 404);
  if (!policyApplies($p, $u)) fail('not_for_you', 403);
  if (!val('SELECT COUNT(*) FROM policy_acks WHERE policy_id = ? AND version = ? AND employee_id = ?', [$p['id'], $p['version'], $u['id']])) {
    insert('policy_acks', ['policy_id' => $p['id'], 'version' => $p['version'], 'employee_id' => $u['id'], 'acked_at' => now()]);
    audit('policy_acked', $p['title'] ?: $p['title_ar'], ['version' => $p['version']]);
  }
  return [];
}

function a_policyReport(): array {
  $u = requireUser(); need(can($u, 'policies.manage'));
  $p = one('SELECT * FROM policies WHERE id = ?', [(int) arg('id')]); if (!$p) fail('not_found', 404);
  $people = all("SELECT e.*, a.acked_at FROM employees e LEFT JOIN policy_acks a ON a.employee_id = e.id AND a.policy_id = ? AND a.version = ?
    WHERE e.status != 'left' ORDER BY a.acked_at IS NULL DESC, e.code", [$p['id'], $p['version']]);
  $people = array_values(array_map(fn($e) => ['id' => $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'acked_at' => $e['acked_at']], array_filter($people, fn($e) => policyApplies($p, $e))));
  return ['policy' => $p, 'people' => $people];
}

/** Keep the exact text of a version, so an agreement always points at what the person read. */
function keepPolicyVersion(int $id): void {
  $p = one('SELECT * FROM policies WHERE id = ?', [$id]); if (!$p) return;
  if (val('SELECT COUNT(*) FROM policy_versions WHERE policy_id = ? AND version = ?', [$id, $p['version']])) return;
  insert('policy_versions', ['policy_id' => $id, 'version' => $p['version'], 'title' => $p['title'], 'title_ar' => $p['title_ar'], 'body' => $p['body'], 'body_ar' => $p['body_ar'], 'published_at' => $p['published_at'], 'published_by' => $p['published_by']]);
}
