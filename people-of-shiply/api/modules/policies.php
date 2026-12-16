<?php
// Policy library: categories ("spots"), a lifecycle (draft, in review, published, hidden), pending revisions,
// versions, "read and agree", who agreed and when, and who each policy is for.
// Staff only ever see published policies that apply to them; drafts, reviews and pending revisions stay with the editors.
declare(strict_types=1);

const POLICY_GROUPS = ['departments', 'roles', 'schedules', 'tracks'];
const POLICY_LEGACY_CATS = ['attendance' => 'time_pay', 'leave' => 'time_pay', 'work_rules' => 'time_pay', 'conduct' => 'conduct', 'sales' => 'growth', 'safety' => 'ops'];

/** Who a policy is for: departments, roles, work patterns, job tracks and named people. Empty everywhere means everyone. */
function policyAudience($p): array {
  $a = is_array($p) ? json_decode((string) ($p['audience'] ?? ''), true) : json_decode((string) $p, true);
  $a = is_array($a) ? $a : [];
  $out = [];
  foreach ([...POLICY_GROUPS, 'people'] as $k) $out[$k] = array_values(array_unique(array_filter(array_map('strval', (array) ($a[$k] ?? [])), 'strlen')));
  return $out;
}
function policyForEveryone(array $p): bool { return !array_filter(policyAudience($p)); }
/** Does this policy apply to this person? Named people always match. The groups must all match (an empty group is no limit).
    When only named people are chosen, nobody else matches. */
function audienceApplies(array $a, array $e): bool {
  if (in_array((string) $e['id'], $a['people'], true)) return true;
  $groups = array_filter(array_intersect_key($a, array_flip(POLICY_GROUPS)));
  if (!$groups) return !$a['people'];
  if ($a['departments'] && !in_array((string) ($e['department_id'] ?? ''), $a['departments'], true)) return false;
  if ($a['roles'] && !in_array((string) $e['role'], $a['roles'], true)) return false;
  if ($a['schedules'] && !in_array((string) (scheduleKey($e)), $a['schedules'], true)) return false;
  if ($a['tracks'] && !in_array((string) ((jobTitle($e['job_key'] ?? null) ?? [])['track'] ?? ''), $a['tracks'], true)) return false;
  return true;
}
function policyApplies(array $p, array $e): bool { return audienceApplies(policyAudience($p), $e); }
function scheduleKey(array $e): string { if (!empty($e['schedule'])) return (string) $e['schedule']; $t = jobTitle($e['job_key'] ?? null); return (string) ($t['schedule'] ?? 'office'); }
/** The people a policy applies to (not those who left). */
function policyPeople(array $p): array { return array_values(array_filter(all("SELECT * FROM employees WHERE status != 'left' AND role != 'legal'"), fn($e) => policyApplies($p, $e))); }

/** The real state of a policy. "active" decides what staff see; the status column adds draft, in review and hidden.
    The Work rules policy is published from Settings, so its state follows "active". */
function policyStatus(array $p): string {
  $s = (string) ($p['status'] ?? '');
  if (!empty($p['active'])) return 'published';
  if (in_array($s, ['draft', 'in_review', 'hidden'], true)) return $s;
  return $s === 'published' ? 'hidden' : 'draft';
}
function policyCat(array $p): string { return (string) (($p['cat_key'] ?? '') ?: (POLICY_LEGACY_CATS[$p['category'] ?? ''] ?? 'other')); }
function policyIsRules(array $p): bool { return ($p['category'] ?? '') === 'work_rules'; }
/** A title only entry nobody has written yet. */
function policyPlaceholder(array $p): bool { return policyStatus($p) !== 'published' && trim(strip_tags((string) $p['body'])) === '' && trim(strip_tags((string) $p['body_ar'])) === ''; }
/** Has it ever been shown to staff? Then edits wait as a pending revision until someone publishes them. */
function policyLive(array $p): bool { return !empty($p['published_at']) && in_array(policyStatus($p), ['published', 'hidden'], true) && !policyIsRules($p); }

/** What staff may see of a policy: the published text only, never drafts, reviews or the pending revision. */
function policyForStaff(array $p, array $u): array {
  return ['id' => (int) $p['id'], 'title' => $p['title'], 'title_ar' => $p['title_ar'], 'summary' => $p['summary'] ?? null, 'summary_ar' => $p['summary_ar'] ?? null,
    'body' => $p['body'], 'body_ar' => $p['body_ar'], 'version' => (int) $p['version'], 'published_at' => $p['published_at'], 'cat_key' => policyCat($p),
    'owner' => policyOwnerName($p), 'everyone' => policyForEveryone($p), 'applies' => true, 'active' => 1,
    'my_ack' => val('SELECT acked_at FROM policy_acks WHERE policy_id = ? AND version = ? AND employee_id = ? ORDER BY id DESC LIMIT 1', [$p['id'], $p['version'], $u['id']])];
}
function policyOwnerName(array $p): ?string {
  if (!empty($p['owner_id'])) { $o = one('SELECT name, name_ar, title FROM employees WHERE id = ?', [$p['owner_id']]); if ($o) return $o['name'] . '||' . ($o['name_ar'] ?: $o['name']); }
  return null;
}
/** Published policies this person must still read and agree to. */
function pendingPolicies(array $u): array {
  if (($u['role'] ?? '') === 'legal') return []; // the outside lawyer reads and comments, never agrees as staff
  $rows = all('SELECT p.id, p.title, p.title_ar, p.version, p.category, p.audience FROM policies p WHERE p.active = 1 AND NOT EXISTS
    (SELECT 1 FROM policy_acks a WHERE a.policy_id = p.id AND a.version = p.version AND a.employee_id = ?) ORDER BY p.id', [$u['id']]);
  return array_values(array_map(fn($p) => ['id' => (int) $p['id'], 'title' => $p['title'], 'title_ar' => $p['title_ar'], 'version' => (int) $p['version'], 'category' => $p['category']],
    array_filter($rows, fn($p) => policyApplies($p, $u))));
}

/** Everyone: the published policies that apply to me. (Editors manage the rest on the policy board.) */
function a_policies(): array {
  $u = requireUser();
  $rows = array_values(array_filter(all('SELECT * FROM policies WHERE active = 1 ORDER BY id'), fn($p) => policyApplies($p, $u)));
  return ['policies' => array_map(fn($p) => policyForStaff($p, $u), $rows), 'can_edit' => can($u, 'policies.manage'), 'can_publish' => can($u, 'policies.publish')];
}

/* ================= editing ================= */
function policyEditor(array $u): bool { return can($u, 'policies.manage') || can($u, 'policies.publish'); }
function policyRow(int $id): array { $p = one('SELECT * FROM policies WHERE id = ?', [$id]); if (!$p) fail('not_found', 404); return $p; }
function policyEvent(int $id, string $action, ?string $note = null, ?int $version = null): void {
  insert('policy_events', ['policy_id' => $id, 'at' => now(), 'actor_id' => $_SESSION['uid'] ?? null, 'action' => $action, 'note' => $note, 'version' => $version]);
}
/** The working copy: the pending revision of a live policy, or the policy itself before it is ever published. */
function policyWork(array $p): array {
  if (policyLive($p) && !empty($p['rev_state'])) return ['state' => $p['rev_state'], 'title' => $p['rev_title'], 'title_ar' => $p['rev_title_ar'], 'body' => $p['rev_body'], 'body_ar' => $p['rev_body_ar'],
    'summary' => $p['rev_summary'], 'summary_ar' => $p['rev_summary_ar'], 'audience' => $p['rev_audience'] ?? $p['audience'], 'revision' => true];
  if (policyLive($p)) return ['state' => null, 'revision' => false];
  $s = policyStatus($p);
  return ['state' => in_array($s, ['draft', 'in_review'], true) ? $s : null, 'title' => $p['title'], 'title_ar' => $p['title_ar'], 'body' => $p['body'], 'body_ar' => $p['body_ar'],
    'summary' => $p['summary'] ?? null, 'summary_ar' => $p['summary_ar'] ?? null, 'audience' => $p['audience'], 'revision' => false];
}
/** Keep the formatting of a rich text body, drop anything that can run code. Plain text (no tags) is kept as it is. */
function cleanPolicyHTML(string $html): string {
  $html = trim($html);
  if ($html === '' || !preg_match('/<\/?[a-z!][^>]*>/i', $html)) return $html;
  $allowed = ['p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'a', 'blockquote', 'hr', 'div', 'span', 'small', 'mark', 'code',
    'table', 'thead', 'tbody', 'tr', 'th', 'td'];
  $kill = ['script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select', 'option', 'link', 'meta', 'base',
    'svg', 'math', 'template', 'noscript', 'video', 'audio', 'source', 'img', 'picture', 'canvas', 'title', 'head'];
  $doc = new DOMDocument();
  $prev = libxml_use_internal_errors(true);
  $doc->loadHTML('<?xml encoding="utf-8"?><div id="pos-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
  libxml_clear_errors(); libxml_use_internal_errors($prev);
  $root = $doc->getElementById('pos-root'); if (!$root) return htmlspecialchars(strip_tags($html), ENT_QUOTES);
  $walk = function (DOMNode $n) use (&$walk, $allowed, $kill) {
    foreach (iterator_to_array($n->childNodes) as $c) {
      if ($c instanceof DOMComment || $c instanceof DOMProcessingInstruction || $c instanceof DOMCdataSection) { $n->removeChild($c); continue; }
      if (!($c instanceof DOMElement)) continue;
      $tag = strtolower($c->nodeName);
      if (in_array($tag, $kill, true)) { $n->removeChild($c); continue; }
      $walk($c);
      if (!in_array($tag, $allowed, true)) { while ($c->firstChild) $n->insertBefore($c->firstChild, $c); $n->removeChild($c); continue; }
      foreach (iterator_to_array($c->attributes) as $a) {
        $name = strtolower($a->nodeName); $v = preg_replace('/[\s\x00-\x1f\x7f]+/', '', html_entity_decode($a->nodeValue ?? '', ENT_QUOTES | ENT_HTML5));
        $keep = ($name === 'href' && $tag === 'a' && preg_match('#^(https?:|mailto:|\#)#i', $v)) || ($name === 'dir' && in_array(strtolower($v), ['rtl', 'ltr', 'auto'], true));
        if (!$keep) $c->removeAttribute($a->nodeName);
      }
      if ($tag === 'a' && $c->hasAttribute('href') && !str_starts_with($c->getAttribute('href'), '#')) { $c->setAttribute('target', '_blank'); $c->setAttribute('rel', 'noopener noreferrer'); }
    }
  };
  $walk($root);
  $out = '';
  foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
  return trim($out);
}
function audienceJson($raw): ?string { $aud = policyAudience(json_encode((array) $raw)); return array_filter($aud) ? json_encode($aud) : null; }

/** Create or edit. A new policy starts as a draft. Editing a published policy saves a pending revision: staff keep seeing
    the published text until someone with the publish right publishes it. */
function a_policySave(): array {
  $u = requireUser(); need(can($u, 'policies.manage'));
  $id = (int) arg('id', 0);
  $content = ['title' => str('title', 200), 'title_ar' => str('title_ar', 200), 'body' => cleanPolicyHTML((string) arg('body', '')), 'body_ar' => cleanPolicyHTML((string) arg('body_ar', '')),
    'summary' => mb_substr(trim((string) arg('summary', '')), 0, 2000), 'summary_ar' => mb_substr(trim((string) arg('summary_ar', '')), 0, 2000), 'audience' => audienceJson(arg('audience', []))];
  if (!$content['title'] && !$content['title_ar']) fail('missing_title');
  $meta = ['cat_key' => preg_replace('/[^a-z0-9_]/', '', strtolower(str('cat_key', 40))) ?: null, 'covers' => str('covers', 300) ?: null, 'notes' => mb_substr(trim((string) arg('notes', '')), 0, 3000) ?: null,
    'owner_note' => str('owner_note', 200) ?: null, 'owner_id' => (int) arg('owner_id', 0) ?: null];
  $meta = array_filter($meta, fn($k) => arg($k) !== null, ARRAY_FILTER_USE_KEY) + ['updated_by' => $u['id'], 'updated_at' => now()]; // details not sent stay as they are
  if (!empty($meta['owner_id']) && !val("SELECT COUNT(*) FROM employees WHERE id = ? AND status != 'left'", [$meta['owner_id']])) fail('bad_owner');
  if (!empty($meta['cat_key']) && !val('SELECT COUNT(*) FROM policy_categories WHERE ckey = ?', [$meta['cat_key']])) fail('bad_category');
  $name = $content['title'] ?: $content['title_ar'];
  if (!$id) {
    $id = insert('policies', $content + $meta + ['category' => 'policy', 'status' => 'draft', 'active' => 0, 'version' => 1, 'created_by' => $u['id'], 'created_at' => now()]);
    policyEvent($id, 'created'); audit('policy_created', $name, ['id' => $id]);
    return ['id' => $id, 'state' => 'draft'];
  }
  $p = policyRow($id);
  if (policyIsRules($p)) { // the Work rules text is written from Settings > rules; here only the short version and the details around it
    update('policies', $id, ['summary' => $content['summary'], 'summary_ar' => $content['summary_ar']] + $meta);
    policyEvent($id, 'edited', 'summary and details'); audit('policy_edited', $name, ['id' => $id, 'part' => 'details']);
    return ['id' => $id, 'state' => policyStatus($p)];
  }
  if (policyLive($p)) {
    update('policies', $id, ['rev_title' => $content['title'], 'rev_title_ar' => $content['title_ar'], 'rev_body' => $content['body'], 'rev_body_ar' => $content['body_ar'],
      'rev_summary' => $content['summary'], 'rev_summary_ar' => $content['summary_ar'], 'rev_audience' => $content['audience'], 'rev_state' => 'draft',
      'reviewer_id' => null, 'review_result' => null] + $meta);
    policyEvent($id, 'revision_saved'); audit('policy_revision_saved', $name, ['id' => $id, 'live_version' => (int) $p['version']]);
    return ['id' => $id, 'state' => 'draft', 'revision' => true];
  }
  $st = policyStatus($p) === 'hidden' ? 'hidden' : 'draft';
  update('policies', $id, $content + $meta + ['status' => $st, 'reviewer_id' => null, 'review_result' => null]);
  policyEvent($id, 'edited'); audit('policy_edited', $name, ['id' => $id]);
  return ['id' => $id, 'state' => $st];
}

/** Send the working copy to a named reviewer. Nobody reviews a text they are sending themselves. */
function a_policyReviewSend(): array {
  $u = requireUser(); need(can($u, 'policies.manage'));
  $p = policyRow((int) arg('id')); $w = policyWork($p);
  if (!in_array($w['state'], ['draft', 'in_review'], true)) fail('nothing_to_review');
  if (trim(strip_tags((string) $w['body'] . (string) $w['body_ar'])) === '') fail('missing_text');
  $rid = (int) arg('reviewer_id');
  $r = one("SELECT * FROM employees WHERE id = ? AND status != 'left'", [$rid]); if (!$r) fail('bad_reviewer');
  if ((int) $r['id'] === (int) $u['id']) fail('not_self', 403);
  $set = ['reviewer_id' => $rid, 'review_sent_by' => $u['id'], 'review_sent_at' => now(), 'review_result' => null, 'review_note' => null];
  if ($w['revision']) $set['rev_state'] = 'in_review'; else $set['status'] = 'in_review';
  update('policies', (int) $p['id'], $set);
  $name = $w['title'] ?: $w['title_ar'];
  policyEvent((int) $p['id'], 'sent_for_review', $r['name']); audit('policy_sent_for_review', $name, ['id' => (int) $p['id'], 'reviewer' => $r['code']]);
  notify($rid, 'Policy to review: ' . $name . '||سياسة محتاجة مراجعتك: ' . (($w['title_ar'] ?? '') ?: $name),
    'Read it, then approve it or send it back with a note.||اقراها، وبعدين وافق عليها أو رجعها بملاحظة.', '#/policies/' . $p['id']);
  return [];
}
/** The reviewer approves (ready to publish) or sends it back with a note. */
function a_policyReviewDecide(): array {
  $u = requireUser();
  $p = policyRow((int) arg('id')); $w = policyWork($p);
  if ($w['state'] !== 'in_review' || (int) $p['reviewer_id'] !== (int) $u['id']) fail('not_allowed', 403);
  if (!empty($p['review_result']) && $p['review_result'] === 'approved') fail('wrong_status');
  $d = str('decision', 20); $note = mb_substr(trim((string) arg('note', '')), 0, 2000);
  $name = $w['title'] ?: $w['title_ar'];
  if ($d === 'approve') {
    update('policies', (int) $p['id'], ['review_result' => 'approved', 'review_note' => $note ?: null, 'reviewed_by' => $u['id'], 'reviewed_at' => now()]);
    policyEvent((int) $p['id'], 'review_approved', $note ?: null); audit('policy_review_approved', $name, ['id' => (int) $p['id']]);
    $tell = array_unique(array_filter([(int) $p['review_sent_by'], ...array_map(fn($e) => (int) $e['id'], array_filter(all("SELECT * FROM employees WHERE status != 'left'"), fn($e) => can($e, 'policies.publish')))]));
    foreach ($tell as $eid) if ($eid !== (int) $u['id']) notify($eid, 'Policy reviewed, ready to publish: ' . $name . '||سياسة اتراجعت وجاهزة للنشر: ' . (($w['title_ar'] ?? '') ?: $name), ($note ?: '') , '#/policies/' . $p['id']);
  } elseif ($d === 'send_back') {
    if ($note === '') fail('missing_note');
    $set = ['review_result' => 'sent_back', 'review_note' => $note, 'reviewed_by' => $u['id'], 'reviewed_at' => now()];
    if ($w['revision']) $set['rev_state'] = 'draft'; else $set['status'] = 'draft';
    update('policies', (int) $p['id'], $set);
    policyEvent((int) $p['id'], 'review_sent_back', $note); audit('policy_review_sent_back', $name, ['id' => (int) $p['id']]);
    if ($p['review_sent_by']) notify((int) $p['review_sent_by'], 'Policy sent back: ' . $name . '||السياسة رجعت بملاحظات: ' . (($w['title_ar'] ?? '') ?: $name), $note, '#/policies/' . $p['id']);
  } else fail('bad_decision');
  return [];
}
/** Publish the working copy. Only people with the publish right (by default the CEO). A new text makes a new version
    and asks everyone it applies to to read and agree again; agreements stay tied to the version they read. */
function a_policyPublish(): array {
  $u = requireUser(); need(can($u, 'policies.publish'));
  $p = policyRow((int) arg('id')); $id = (int) $p['id'];
  if (policyIsRules($p)) { // published from the rules in Settings
    rulesPublished(true);
    syncRulesPolicyText(); keepPolicyVersion($id); update('policies', $id, ['status' => 'published']);
    policyEvent($id, 'published', null, (int) val('SELECT version FROM policies WHERE id = ?', [$id])); audit('policy_published', $p['title'], ['id' => $id]);
    return ['version' => (int) val('SELECT version FROM policies WHERE id = ?', [$id])];
  }
  $w = policyWork($p);
  if (!in_array($w['state'], ['draft', 'in_review'], true)) fail('nothing_to_publish');
  if (trim(strip_tags((string) $w['body'])) === '' && trim(strip_tags((string) $w['body_ar'])) === '') fail('missing_text');
  $reviewed = $w['state'] === 'in_review' && ($p['review_result'] ?? '') === 'approved';
  $before = policyLive($p) ? array_map(fn($e) => (int) $e['id'], policyPeople($p)) : [];
  $bodyChanged = !policyLive($p) || $w['body'] !== $p['body'] || $w['body_ar'] !== $p['body_ar'];
  $version = policyLive($p) ? ((int) $p['version'] + ($bodyChanged ? 1 : 0)) : max(1, (int) $p['version']);
  $set = ['title' => $w['title'] ?: $p['title'], 'title_ar' => $w['title_ar'], 'body' => $w['body'], 'body_ar' => $w['body_ar'], 'summary' => $w['summary'], 'summary_ar' => $w['summary_ar'],
    'audience' => $w['audience'], 'version' => $version, 'status' => 'published', 'active' => 1, 'rev_title' => null, 'rev_title_ar' => null, 'rev_body' => null, 'rev_body_ar' => null,
    'rev_summary' => null, 'rev_summary_ar' => null, 'rev_audience' => null, 'rev_state' => null, 'reviewer_id' => null];
  if ($bodyChanged) $set += ['published_at' => now(), 'published_by' => $u['id']];
  else $set += ['published_by' => $u['id']];
  update('policies', $id, $set);
  if ($bodyChanged) keepPolicyVersion($id);
  $np = policyRow($id); $name = $np['title'] ?: $np['title_ar'];
  policyEvent($id, 'published', $reviewed ? null : 'published without a review', $version);
  audit('policy_published', $name, ['id' => $id, 'version' => $version, 'new_text' => $bodyChanged, 'reviewed' => $reviewed]);
  $link = '#/hub/policy/' . $id;
  foreach (policyPeople($np) as $e) {
    if ((int) $e['id'] === (int) $u['id']) continue; // the person who just published it needs no notice (it waits in their own to do list)
    $new = !in_array((int) $e['id'], $before, true);
    if ($new && !$before) notify((int) $e['id'], 'New policy for you: ' . $name . '||سياسة جديدة تخصك: ' . ($np['title_ar'] ?: $name), 'Take your time to read it, then agree.||اقراها على مهلك ووافق عليها', $link);
    elseif ($bodyChanged) notify((int) $e['id'], 'Policy updated: ' . $name . '||تحديث سياسة تخصك: ' . ($np['title_ar'] ?: $name), 'Some things changed. Read the new version and agree.||اتعدلت حاجات فيها. اقراها على مهلك ووافق عليها', $link);
    elseif ($new) notify((int) $e['id'], 'A policy now applies to you: ' . $name . '||سياسة بقت تخصك: ' . ($np['title_ar'] ?: $name), 'Take your time to read it, then agree.||اقراها على مهلك ووافق عليها', $link);
  }
  return ['version' => $version];
}
/** Hide (staff stop seeing it) or show it again. For anything staff have seen this needs the publish right. */
function a_policyHide(): array {
  $u = requireUser();
  $p = policyRow((int) arg('id')); $id = (int) $p['id']; $hide = (bool) arg('hidden', 1);
  $everShown = !empty($p['published_at']) && (policyStatus($p) === 'published' || ($p['status'] ?? '') === 'hidden');
  // the Work rules carry the penalties regulation: showing or hiding them is always a publish decision
  need($everShown || policyIsRules($p) ? can($u, 'policies.publish') : can($u, 'policies.manage'));
  $name = $p['title'] ?: $p['title_ar'];
  if (policyIsRules($p)) { rulesPublished(!$hide); syncRulesPolicyText(); update('policies', $id, ['status' => $hide ? 'hidden' : 'published']); }
  elseif ($hide) update('policies', $id, ['status' => 'hidden', 'active' => 0]);
  else update('policies', $id, $everShown ? ['status' => 'published', 'active' => 1] : ['status' => 'draft', 'active' => 0]);
  policyEvent($id, $hide ? 'hidden' : 'unhidden'); audit($hide ? 'policy_hidden' : 'policy_unhidden', $name, ['id' => $id]);
  return ['state' => policyStatus(policyRow($id))];
}
/** Publish or hide the Work rules setting, keeping the day they were first published (penalties never reach back before it), as Settings does. */
function rulesPublished(bool $on): void {
  $rp = setting('rules_policy') ?: [];
  $rp['published_on'] = $on ? (!empty($rp['published']) && !empty($rp['published_on']) ? $rp['published_on'] : today()) : null;
  $rp['published'] = $on; setSetting('rules_policy', $rp);
}
/** Throw away a pending revision (the published text stays as it is). */
function a_policyDiscard(): array {
  $u = requireUser(); need(can($u, 'policies.manage'));
  $p = policyRow((int) arg('id')); if (!policyLive($p) || empty($p['rev_state'])) fail('nothing_to_discard');
  update('policies', (int) $p['id'], ['rev_title' => null, 'rev_title_ar' => null, 'rev_body' => null, 'rev_body_ar' => null, 'rev_summary' => null, 'rev_summary_ar' => null, 'rev_audience' => null, 'rev_state' => null, 'reviewer_id' => null, 'review_result' => null]);
  policyEvent((int) $p['id'], 'revision_discarded'); audit('policy_revision_discarded', $p['title'] ?: $p['title_ar'], ['id' => (int) $p['id']]);
  return [];
}

/** Names for ids, for the history. */
function policyNames(array $ids): array {
  $ids = array_values(array_unique(array_filter(array_map('intval', $ids)))); if (!$ids) return [];
  $out = []; foreach (all('SELECT id, name, name_ar FROM employees WHERE id IN (' . implode(',', $ids) . ')') as $e) $out[(int) $e['id']] = $e['name'] . '||' . ($e['name_ar'] ?: $e['name']);
  return $out;
}
/** One row for the editor's board and page. */
function policyCard(array $p, array $names): array {
  $w = policyWork($p); $st = policyStatus($p);
  $c = ['id' => (int) $p['id'], 'title' => $p['title'], 'title_ar' => $p['title_ar'], 'status' => $st, 'placeholder' => policyPlaceholder($p), 'cat_key' => policyCat($p),
    'pkey' => $p['pkey'] ?? null, 'covers' => $p['covers'] ?? null, 'owner_id' => $p['owner_id'] ? (int) $p['owner_id'] : null, 'owner' => $names[(int) $p['owner_id']] ?? null,
    'owner_note' => $p['owner_note'] ?? null, 'version' => (int) $p['version'], 'rules' => policyIsRules($p), 'live' => policyLive($p),
    'work_state' => $w['state'], 'revision' => $w['revision'], 'review_result' => $p['review_result'] ?? null, 'reviewer' => $names[(int) ($p['reviewer_id'] ?? 0)] ?? null, 'reviewer_id' => $p['reviewer_id'] ? (int) $p['reviewer_id'] : null,
    'audience' => policyAudience($p), 'everyone' => policyForEveryone($p),
    'created_at' => $p['created_at'] ?? null, 'created_by' => $names[(int) ($p['created_by'] ?? 0)] ?? null, 'updated_at' => $p['updated_at'] ?? null, 'updated_by' => $names[(int) ($p['updated_by'] ?? 0)] ?? null,
    'reviewed_at' => $p['reviewed_at'] ?? null, 'reviewed_by' => $names[(int) ($p['reviewed_by'] ?? 0)] ?? null,
    'published_at' => $st === 'published' || policyLive($p) ? $p['published_at'] : null, 'published_by' => $st === 'published' || policyLive($p) ? ($names[(int) ($p['published_by'] ?? 0)] ?? null) : null];
  return $c;
}
/** The editor's board: every policy and placeholder by category, with counts and who may edit and publish. */
function a_policyBoard(): array {
  $u = requireUser(); need(policyEditor($u) || can($u, 'policies.review')); // the lawyer reads every policy, drafts included
  $reader = !policyEditor($u);
  $rows = all('SELECT * FROM policies ORDER BY id');
  $ids = []; foreach ($rows as $p) array_push($ids, $p['owner_id'], $p['created_by'] ?? null, $p['updated_by'] ?? null, $p['reviewed_by'] ?? null, $p['published_by'], $p['reviewer_id'] ?? null);
  $names = policyNames($ids);
  $staff = all("SELECT * FROM employees WHERE status != 'left' ORDER BY code");
  $ackStaff = array_values(array_filter($staff, fn($e) => $e['role'] !== 'legal')); // the lawyer is not asked to agree
  $cards = [];
  foreach ($rows as $p) {
    $c = policyCard($p, $names);
    if ($c['status'] === 'published') {
      $people = array_map(fn($e) => (int) $e['id'], array_filter($ackStaff, fn($e) => policyApplies($p, $e)));
      $acked = array_map('intval', array_column(all('SELECT DISTINCT employee_id FROM policy_acks WHERE policy_id = ? AND version = ?', [$p['id'], $p['version']]), 'employee_id'));
      $c['total'] = count($people); $c['acked_count'] = count(array_intersect($people, $acked));
    }
    $cards[] = $c;
  }
  $who = fn(string $perm) => array_values(array_map(fn($e) => ['id' => (int) $e['id'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'role' => $e['role']], array_filter($staff, fn($e) => can($e, $perm))));
  if ($reader) return ['policies' => $cards, 'categories' => policyCategories(), 'editors' => [], 'publishers' => [], 'people' => [], 'can_edit' => false, 'can_publish' => false, 'can_comment' => true];
  return ['policies' => $cards, 'categories' => policyCategories(), 'editors' => $who('policies.manage'), 'publishers' => $who('policies.publish'), 'can_comment' => true,
    'people' => array_map(fn($e) => ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title']], $staff),
    'can_edit' => can($u, 'policies.manage'), 'can_publish' => can($u, 'policies.publish')];
}
/** One policy for an editor, or for the person asked to review it. */
function a_policyGet(): array {
  $u = requireUser(); $p = policyRow((int) arg('id'));
  $reviewer = (int) ($p['reviewer_id'] ?? 0) === (int) $u['id'] && policyWork($p)['state'] === 'in_review';
  need(policyEditor($u) || $reviewer || can($u, 'policies.review'));
  if (can($u, 'policies.review') && !policyEditor($u)) audit('policy_viewed', (string) $p['id'], ['by' => 'lawyer']);
  $events = all('SELECT * FROM policy_events WHERE policy_id = ? ORDER BY id DESC', [$p['id']]);
  $versions = all('SELECT id, version, title, title_ar, body, body_ar, published_at, published_by FROM policy_versions WHERE policy_id = ? ORDER BY version DESC', [$p['id']]);
  $names = policyNames([$p['owner_id'], $p['created_by'] ?? null, $p['updated_by'] ?? null, $p['reviewed_by'] ?? null, $p['published_by'], $p['reviewer_id'] ?? null, $p['review_sent_by'] ?? null,
    ...array_column($events, 'actor_id'), ...array_column($versions, 'published_by')]);
  foreach ($events as &$e) $e['actor'] = $names[(int) $e['actor_id']] ?? null; unset($e);
  foreach ($versions as &$v) $v['by'] = $names[(int) $v['published_by']] ?? null; unset($v);
  $card = policyCard($p, $names);
  $w = policyWork($p);
  return ['policy' => $card + ['body' => $p['body'], 'body_ar' => $p['body_ar'], 'summary' => $p['summary'] ?? null, 'summary_ar' => $p['summary_ar'] ?? null, 'notes' => $p['notes'] ?? null,
      'review_note' => $p['review_note'] ?? null, 'review_sent_by' => $names[(int) ($p['review_sent_by'] ?? 0)] ?? null, 'review_sent_at' => $p['review_sent_at'] ?? null],
    'work' => $w + ['audience' => policyAudience((string) ($w['audience'] ?? ''))], 'events' => $events, 'versions' => $versions,
    'i_review' => $reviewer, 'can_edit' => can($u, 'policies.manage'), 'can_publish' => can($u, 'policies.publish'), 'categories' => policyCategories(),
    'comments' => function_exists('legalCommentList') ? legalCommentList('policy', (int) $p['id']) : [], 'can_comment' => true];
}
/** "Applies to N people", live while the editor picks the audience. */
function a_audienceCount(): array {
  $u = requireUser(); need(policyEditor($u) || can($u, 'hub.edit'));
  $a = policyAudience(json_encode((array) arg('audience', [])));
  $people = array_values(array_filter(all("SELECT id, code, name, name_ar, role, department_id, schedule, job_key FROM employees WHERE status != 'left' AND role != 'legal' ORDER BY code"), fn($e) => audienceApplies($a, $e)));
  return ['count' => count($people), 'everyone' => !array_filter($a), 'sample' => array_map(fn($e) => ['code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar']], array_slice($people, 0, 12))];
}

/* ================= categories ================= */
function policyCategories(): array { return array_map(fn($c) => $c + ['sort' => (int) $c['sort']], all('SELECT ckey, name, name_ar, icon, sort, about, about_ar FROM policy_categories ORDER BY sort, id')); }
function a_policyCategorySave(): array {
  $u = requireUser(); need(can($u, 'policies.manage'));
  $key = preg_replace('/[^a-z0-9_]/', '', strtolower(str('ckey', 40)));
  $row = ['name' => str('name', 120), 'name_ar' => str('name_ar', 120), 'icon' => preg_replace('/[^a-z_]/', '', str('icon', 20)) ?: 'book', 'sort' => (int) arg('sort', 100),
    'about' => str('about', 300), 'about_ar' => str('about_ar', 300)];
  if (!$row['name'] && !$row['name_ar']) fail('missing_name');
  $old = $key ? one('SELECT * FROM policy_categories WHERE ckey = ?', [$key]) : null;
  if ($old) { update('policy_categories', (int) $old['id'], $row); audit('policy_category_saved', $key); return ['ckey' => $key]; }
  $key = $key ?: (trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($row['name'] ?: 'cat')), '_') ?: 'cat');
  $base = substr($key, 0, 30); $n = 1; while (val('SELECT COUNT(*) FROM policy_categories WHERE ckey = ?', [$key])) $key = $base . '_' . (++$n);
  insert('policy_categories', $row + ['ckey' => $key]); audit('policy_category_added', $key);
  return ['ckey' => $key];
}

/* ================= reading ================= */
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
  $u = requireUser(); need(policyEditor($u));
  $p = one('SELECT * FROM policies WHERE id = ?', [(int) arg('id')]); if (!$p) fail('not_found', 404);
  $people = all("SELECT e.*, a.acked_at FROM employees e LEFT JOIN policy_acks a ON a.employee_id = e.id AND a.policy_id = ? AND a.version = ?
    WHERE e.status != 'left' ORDER BY a.acked_at IS NULL DESC, e.code", [$p['id'], $p['version']]);
  $people = array_values(array_map(fn($e) => ['id' => $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'acked_at' => $e['acked_at']], array_filter($people, fn($e) => policyApplies($p, $e))));
  return ['policy' => ['id' => (int) $p['id'], 'title' => $p['title'], 'title_ar' => $p['title_ar'], 'version' => (int) $p['version']], 'people' => $people];
}

/** Keep the exact text of a version, so an agreement always points at what the person read. Never for a text staff have not seen. */
function keepPolicyVersion(int $id): void {
  $p = one('SELECT * FROM policies WHERE id = ?', [$id]); if (!$p || empty($p['published_at'])) return;
  if (!policyIsRules($p) && policyStatus($p) !== 'published' && empty($p['published_by'])) return;
  if (val('SELECT COUNT(*) FROM policy_versions WHERE policy_id = ? AND version = ?', [$id, $p['version']])) return;
  insert('policy_versions', ['policy_id' => $id, 'version' => $p['version'], 'title' => $p['title'], 'title_ar' => $p['title_ar'], 'body' => $p['body'], 'body_ar' => $p['body_ar'], 'published_at' => $p['published_at'], 'published_by' => $p['published_by']]);
}
