<?php
// Policy library: versions, "read and agree", who agreed and when
declare(strict_types=1);

function pendingPolicies(array $u): array {
  return all('SELECT p.id, p.title, p.title_ar, p.version, p.category FROM policies p WHERE p.active = 1 AND NOT EXISTS
    (SELECT 1 FROM policy_acks a WHERE a.policy_id = p.id AND a.version = p.version AND a.employee_id = ?) ORDER BY p.id', [$u['id']]);
}

function a_policies(): array {
  $u = requireUser();
  $rows = all('SELECT p.*, (SELECT acked_at FROM policy_acks a WHERE a.policy_id = p.id AND a.version = p.version AND a.employee_id = ?) AS my_ack FROM policies p' . (can($u, 'policies.manage') ? '' : ' WHERE p.active = 1') . ' ORDER BY p.category, p.id',
    [$u['id']]);
  if (can($u, 'policies.manage')) {
    $total = (int) val("SELECT COUNT(*) FROM employees WHERE status != 'left'");
    foreach ($rows as &$r) { $r['acked_count'] = (int) val("SELECT COUNT(DISTINCT a.employee_id) FROM policy_acks a JOIN employees e ON e.id = a.employee_id WHERE a.policy_id = ? AND a.version = ? AND e.status != 'left'", [$r['id'], $r['version']]); $r['total'] = $total; }
  }
  return ['policies' => $rows];
}

function a_policySave(): array {
  $u = requireUser(); need(can($u, 'policies.manage'));
  $id = (int) arg('id', 0);
  $row = ['title' => str('title', 200), 'title_ar' => str('title_ar', 200), 'body' => (string) arg('body', ''), 'body_ar' => (string) arg('body_ar', ''), 'category' => str('category', 60), 'active' => arg('active', 1) ? 1 : 0];
  if (!$row['title'] && !$row['title_ar']) fail('missing_title');
  if ($id) {
    $old = one('SELECT * FROM policies WHERE id = ?', [$id]); if (!$old) fail('not_found', 404);
    $newVersion = ($old['body'] !== $row['body'] || $old['body_ar'] !== $row['body_ar']);
    if ($newVersion) { $row['version'] = (int) $old['version'] + 1; $row['published_at'] = now(); $row['published_by'] = $u['id']; }
    update('policies', $id, $row);
    audit('policy_updated', $row['title'] ?: $row['title_ar'], ['version' => $row['version'] ?? $old['version']]);
    if ($newVersion && $row['active']) foreach (all("SELECT id FROM employees WHERE status != 'left'") as $e) notify((int) $e['id'], 'تحديث سياسة: ' . ($row['title_ar'] ?: $row['title']), 'اقرأ النسخة الجديدة ووافق عليها', '#/policies');
    return ['id' => $id];
  }
  $id = insert('policies', $row + ['version' => 1, 'published_at' => now(), 'published_by' => $u['id']]);
  audit('policy_created', $row['title'] ?: $row['title_ar']);
  if ($row['active']) foreach (all("SELECT id FROM employees WHERE status != 'left'") as $e) notify((int) $e['id'], 'سياسة جديدة: ' . ($row['title_ar'] ?: $row['title']), 'اقرأها ووافق عليها', '#/policies');
  return ['id' => $id];
}

function a_policyAck(): array {
  $u = requireUser();
  $p = one('SELECT * FROM policies WHERE id = ? AND active = 1', [(int) arg('id')]); if (!$p) fail('not_found', 404);
  if (!val('SELECT COUNT(*) FROM policy_acks WHERE policy_id = ? AND version = ? AND employee_id = ?', [$p['id'], $p['version'], $u['id']])) {
    insert('policy_acks', ['policy_id' => $p['id'], 'version' => $p['version'], 'employee_id' => $u['id'], 'acked_at' => now()]);
    audit('policy_acked', $p['title'] ?: $p['title_ar'], ['version' => $p['version']]);
  }
  return [];
}

function a_policyReport(): array {
  $u = requireUser(); need(can($u, 'policies.manage'));
  $p = one('SELECT * FROM policies WHERE id = ?', [(int) arg('id')]); if (!$p) fail('not_found', 404);
  return ['policy' => $p, 'people' => all("SELECT e.id, e.code, e.name, e.name_ar, a.acked_at FROM employees e LEFT JOIN policy_acks a ON a.employee_id = e.id AND a.policy_id = ? AND a.version = ?
    WHERE e.status != 'left' ORDER BY a.acked_at IS NULL DESC, e.code", [$p['id'], $p['version']])];
}
