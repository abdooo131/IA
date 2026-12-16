<?php
// People of Shiply: Speak up (whistleblowing). Anyone can raise a concern, with their name or without it.
// An anonymous report keeps no link to the person: no employee id, no IP address, no audit actor.
// The reporter follows it with a reference and a private key shown once. Reports go to the CEO,
// and to HR only when the CEO switched that on and the reporter did not choose "CEO only".
declare(strict_types=1);

const SPEAKUP_KINDS = ['fraud', 'theft', 'harassment', 'safety', 'discrimination', 'conflict', 'data', 'misconduct', 'other'];

function speakupHandler(array $u): bool {
  if ($u['role'] === 'ceo') return true;
  return $u['role'] === 'hr' && (setting('speakup')['hr_sees'] ?? false);
}
function speakupVisible(array $u, array $r): bool {
  if (in_array((int) $r['id'], speakupHeld()['r'], true)) return false; // an anonymous report waits for the daily digest
  if ($u['role'] === 'ceo') return true;
  return speakupHandler($u) && !(int) $r['ceo_only'];
}
/** Audit line with no actor, so an anonymous action leaves no trace of who did it. */
function speakupAudit(string $action, string $ref): void {
  return; // anonymous actions write nothing to the shared audit trail: a row's position next to sign in rows could unmask the sender
  insert('audit', ['at' => date('Y-m-d') . ' 00:00:00', 'actor_id' => null, 'action' => $action, 'target' => $ref, 'detail' => null, 'ip' => '']);
}
/** Anonymous reports and replies stay out of the handlers' inbox until the daily digest: if they showed up the moment they
    were sent, a handler could watch the inbox and match the time with who was signed in (audit log). The reporter sees them at once. */
function speakupHeld(): array { $h = setting('speakup_held', []); return ['r' => array_map('intval', (array) ($h['r'] ?? [])), 'm' => array_map('intval', (array) ($h['m'] ?? []))]; }
function speakupHold(string $kind, int $id): void { $h = speakupHeld(); $h[$kind][] = $id; setSetting('speakup_held', $h); }
function speakupOut(array $r, bool $handler): array {
  // handlers see the reference only: a running number could put reports in order against sign ins
  $out = ['id' => $handler ? $r['ref'] : (int) $r['id'], 'ref' => $r['ref'], 'kind' => $r['kind'], 'about' => $r['about'], 'body' => $r['body'], 'happened' => $r['happened'],
    'status' => $r['status'], 'outcome' => $r['outcome'], 'ceo_only' => (int) $r['ceo_only'], 'anonymous' => $r['reporter_id'] === null,
    'created_at' => substr((string) $r['created_at'], 0, 10), 'updated_at' => $r['updated_at']];
  if ($handler && $r['reporter_id'] !== null) $out['reporter'] = one('SELECT id, code, name, name_ar FROM employees WHERE id = ?', [$r['reporter_id']]);
  $out['messages'] = all("SELECT m.who, m.body, substr(m.at, 1, 16) AS at, CASE WHEN m.who = 'handler' THEN COALESCE(e.name, '') ELSE '' END AS author
    FROM speakup_messages m LEFT JOIN employees e ON e.id = m.author_id WHERE m.report_id = ?" . ($handler && ($held = speakupHeld()['m']) ? ' AND m.id NOT IN (' . implode(',', $held) . ')' : '') . " ORDER BY m.id", [$r['id']]);
  return $out;
}
function speakupNotifyHandlers(array $r, string $title): void {
  // an anonymous report or reply is not announced when it arrives (the time could point to who was online):
  // it waits for the daily digest, sent once a day at a fixed hour
  if ($r['reporter_id'] === null) {
    $p = setting('speakup_pending', []);
    $k = (int) $r['ceo_only'] ? 'ceo_only' : 'all';
    $p[$k] = (int) ($p[$k] ?? 0) + 1;
    setSetting('speakup_pending', $p);
    return;
  }
  foreach (all("SELECT id, role FROM employees WHERE role IN ('ceo','hr') AND status != 'left'") as $h)
    if ($h['role'] === 'ceo' || (!(int) $r['ceo_only'] && (setting('speakup')['hr_sees'] ?? false))) notify((int) $h['id'], $title, $r['ref'], '#/speakup/inbox');
}

/** Raise a concern. */
function a_speakupSend(): array {
  $u = requireUser();
  $kind = str('kind', 30); if (!in_array($kind, SPEAKUP_KINDS, true)) $kind = 'other';
  $body = str('body', 6000); if (mb_strlen($body) < 10) fail('missing_body');
  $anon = (bool) arg('anonymous');
  $key = $anon ? substr(strtr(base64_encode(random_bytes(12)), '+/=', 'xyz'), 0, 12) : null;
  do { $ref = 'SPK-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3))); } while (val('SELECT COUNT(*) FROM speakup_reports WHERE ref = ?', [$ref]));
  $d = str('happened', 10);
  $id = insert('speakup_reports', ['ref' => $ref, 'key_hash' => $key ? password_hash($key, PASSWORD_DEFAULT) : null, 'reporter_id' => $anon ? null : (int) $u['id'],
    'kind' => $kind, 'about' => str('about', 300), 'body' => $body, 'happened' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null,
    'ceo_only' => arg('ceo_only') ? 1 : 0, 'status' => 'new', 'created_at' => $anon ? date('Y-m-d') . ' 00:00:00' : now(), 'updated_at' => $anon ? date('Y-m-d') . ' 00:00:00' : now()]);
  $r = one('SELECT * FROM speakup_reports WHERE id = ?', [$id]);
  if ($anon) speakupHold('r', $id);
  speakupAudit('speakup_received', $ref);
  speakupNotifyHandlers($r, tx('Speak up: a new concern was raised', 'اتكلم بأمان: في بلاغ جديد'));
  return ['ref' => $ref, 'key' => $key];
}

/** The reporter's side: their named reports, or one anonymous report opened with its reference and key. */
function a_speakupMine(): array {
  $u = requireUser();
  $rows = all('SELECT * FROM speakup_reports WHERE reporter_id = ? ORDER BY id DESC', [$u['id']]);
  return ['reports' => array_map(fn($r) => speakupOut($r, false), $rows), 'handler' => speakupHandler($u), 'kinds' => SPEAKUP_KINDS,
    'hr_sees' => (bool) (setting('speakup')['hr_sees'] ?? false)];
}
function speakupByKey(): array {
  $ref = strtoupper(str('ref', 30)); $key = str('key', 40);
  $r = one('SELECT * FROM speakup_reports WHERE ref = ?', [$ref]);
  if (!$r || !$r['key_hash'] || !password_verify($key, $r['key_hash'])) { usleep(400000); fail('speakup_not_found', 404); }
  return $r;
}
function a_speakupFollow(): array {
  requireUser();
  return ['report' => speakupOut(speakupByKey(), false)];
}
/** The reporter adds more information (named report by id, anonymous by reference and key). */
function a_speakupReply(): array {
  $u = requireUser();
  if (arg('key') !== null) $r = speakupByKey();
  else { $r = one('SELECT * FROM speakup_reports WHERE id = ?', [(int) arg('id')]); if (!$r || (int) $r['reporter_id'] !== (int) $u['id']) fail('not_allowed', 403); }
  $body = str('body', 4000); if ($body === '') fail('missing_body');
  $mid = insert('speakup_messages', ['report_id' => $r['id'], 'who' => 'reporter', 'author_id' => null, 'body' => $body, 'at' => $r['reporter_id'] === null ? date('Y-m-d') . ' 00:00:00' : now()]);
  if ($r['reporter_id'] === null) speakupHold('m', $mid);
  update('speakup_reports', (int) $r['id'], ['updated_at' => $r['reporter_id'] === null ? date('Y-m-d') . ' 00:00:00' : now()]);
  speakupNotifyHandlers($r, tx('Speak up: the reporter added information', 'اتكلم بأمان: صاحب البلاغ ضاف معلومات'));
  return ['report' => speakupOut(one('SELECT * FROM speakup_reports WHERE id = ?', [$r['id']]), false)];
}

/* ---------- the CEO's (and, if switched on, HR's) inbox ---------- */
function a_speakupInbox(): array {
  $u = requireUser(); need(speakupHandler($u));
  // newest day first, then by reference (random), so the list order does not give away the order of arrival
  $rows = array_values(array_filter(all('SELECT * FROM speakup_reports ORDER BY substr(created_at, 1, 10) DESC, ref'), fn($r) => speakupVisible($u, $r)));
  return ['reports' => array_map(fn($r) => speakupOut($r, true), $rows), 'is_ceo' => $u['role'] === 'ceo', 'hr_sees' => (bool) (setting('speakup')['hr_sees'] ?? false)];
}
function a_speakupAct(): array {
  $u = requireUser(); need(speakupHandler($u));
  $rid = arg('id'); // the reference (handlers never see the running number)
  $r = is_string($rid) && !ctype_digit($rid) ? one('SELECT * FROM speakup_reports WHERE ref = ?', [strtoupper($rid)]) : one('SELECT * FROM speakup_reports WHERE id = ?', [(int) $rid]);
  if (!$r || !speakupVisible($u, $r)) fail('not_found', 404);
  if ((int) $r['reporter_id'] === (int) $u['id']) fail('not_self');
  $row = ['updated_at' => now()];
  $st = str('status', 20); if (in_array($st, ['new', 'looking', 'closed'], true)) $row['status'] = $st;
  if (arg('outcome') !== null) $row['outcome'] = str('outcome', 3000);
  if (($row['status'] ?? '') === 'closed' && trim((string) ($row['outcome'] ?? $r['outcome'])) === '') fail('missing_outcome');
  update('speakup_reports', (int) $r['id'], $row);
  $msg = str('message', 4000);
  if ($msg !== '') insert('speakup_messages', ['report_id' => $r['id'], 'who' => 'handler', 'author_id' => $u['id'], 'body' => $msg, 'at' => now()]);
  if ($r['reporter_id'] !== null && ($msg !== '' || isset($row['status']))) notify((int) $r['reporter_id'], tx('An update on your Speak up report', 'في جديد في بلاغك'), $r['ref'], '#/speakup');
  audit('speakup_updated', $r['ref'], ['status' => $row['status'] ?? null]);
  return a_speakupInbox();
}
/** Once a day at the fixed hour (Settings: speakup digest_hour, 17:00 by default), tell handlers how many anonymous reports or replies came in. Run by tick. */
function speakupDigest(bool $force = false): void {
  $p = setting('speakup_pending', []);
  $n = (int) ($p['all'] ?? 0) + (int) ($p['ceo_only'] ?? 0);
  if (!$n && !array_filter(speakupHeld())) return;
  $hour = (int) (setting('speakup')['digest_hour'] ?? 17);
  if (!$force && ((int) date('G') < $hour || setting('speakup_digest_day') === today())) return;
  setSetting('speakup_pending', []);
  setSetting('speakup_held', []); // what waited is shown in the inbox from now on
  setSetting('speakup_digest_day', today());
  $hrSees = (bool) (setting('speakup')['hr_sees'] ?? false);
  foreach (all("SELECT id, role FROM employees WHERE role IN ('ceo','hr') AND status != 'left'") as $h) {
    $count = $h['role'] === 'ceo' ? $n : ($hrSees ? (int) ($p['all'] ?? 0) : 0);
    if ($count) notify((int) $h['id'], 'Speak up: ' . $count . ' new anonymous message' . ($count > 1 ? 's' : '') . ' today||اتكلم: ' . $count . ' رسالة مجهولة جديدة النهارده', 'Daily summary. Open the inbox to read them.||ملخص اليوم. افتح الصندوق علشان تقراهم.', '#/speakup/inbox');
  }
}

/** CEO: should HR also receive reports (unless the reporter chose CEO only)? */
function a_speakupSetting(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  $was = setting('speakup', []);
  $hour = arg('digest_hour') !== null ? max(0, min(23, (int) arg('digest_hour'))) : (int) ($was['digest_hour'] ?? 17);
  setSetting('speakup', ['hr_sees' => arg('hr_sees') !== null ? (bool) arg('hr_sees') : (bool) ($was['hr_sees'] ?? false), 'digest_hour' => $hour]);
  audit('speakup_setting', '', setting('speakup'));
  return a_speakupInbox();
}
