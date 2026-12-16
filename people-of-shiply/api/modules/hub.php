<?php
// Knowledge hub ("Help and resources"): a private place for signed in staff with the policies that apply to them,
// plain language guides, questions and answers, who to ask, and how we work together. Articles follow the same
// audience rules as policies, and staff only see published ones. Also: policy categories and the policy placeholders.
declare(strict_types=1);

/** Tables and columns (called from migrate()). */
function hubMigrate(): void {
  $pk = isMysql() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
  $engine = isMysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
  foreach (["policy_categories (id $pk, ckey VARCHAR(40) NOT NULL UNIQUE, name VARCHAR(120), name_ar VARCHAR(120), icon VARCHAR(20), sort INT DEFAULT 100, about VARCHAR(300), about_ar VARCHAR(300))",
    "policy_events (id $pk, policy_id INT NOT NULL, at VARCHAR(20), actor_id INT, action VARCHAR(40), note TEXT, version INT)",
    "hub_articles (id $pk, akey VARCHAR(60), section VARCHAR(20) DEFAULT 'guide', cat_key VARCHAR(40), title VARCHAR(200), title_ar VARCHAR(200), summary TEXT, summary_ar TEXT,
      body TEXT, body_ar TEXT, audience TEXT, status VARCHAR(20) DEFAULT 'draft', sort INT DEFAULT 100, policy_ids TEXT, created_by INT, created_at VARCHAR(20),
      updated_by INT, updated_at VARCHAR(20), published_by INT, published_at VARCHAR(20))",
  ] as $t) db()->exec("CREATE TABLE IF NOT EXISTS $t$engine");
  foreach (['status' => 'VARCHAR(20)', 'cat_key' => 'VARCHAR(40)', 'pkey' => 'VARCHAR(40)', 'covers' => 'VARCHAR(300)', 'owner_id' => 'INT', 'owner_note' => 'VARCHAR(200)',
    'notes' => 'TEXT', 'summary' => 'TEXT', 'summary_ar' => 'TEXT', 'created_by' => 'INT', 'created_at' => 'VARCHAR(20)', 'updated_by' => 'INT', 'updated_at' => 'VARCHAR(20)',
    'reviewer_id' => 'INT', 'review_sent_by' => 'INT', 'review_sent_at' => 'VARCHAR(20)', 'reviewed_by' => 'INT', 'reviewed_at' => 'VARCHAR(20)', 'review_result' => 'VARCHAR(20)', 'review_note' => 'TEXT',
    'rev_title' => 'VARCHAR(200)', 'rev_title_ar' => 'VARCHAR(200)', 'rev_body' => 'TEXT', 'rev_body_ar' => 'TEXT', 'rev_summary' => 'TEXT', 'rev_summary_ar' => 'TEXT', 'rev_audience' => 'TEXT', 'rev_state' => 'VARCHAR(20)',
  ] as $c => $type) addColumn('policies', $c, $type);
  q("UPDATE policies SET status = CASE WHEN active = 1 THEN 'published' ELSE 'draft' END WHERE status IS NULL");
}

const POLICY_CATEGORIES = [
  ['conduct', 'Conduct and ethics', 'السلوك والنزاهة', 'shield', 'How we behave, at work and outside it: honesty, conflicts of interest, gifts.', 'إزاي بنتعامل جوه الشغل وبراه: الأمانة، تعارض المصالح، الهدايا.'],
  ['speakup', 'Speaking up and fair process', 'صوتك مسموع وإجراءات عادلة', 'mega', 'How to raise a concern or a complaint safely, and how it is handled.', 'إزاي تقول اللي مضايقك أو اللي شفته بأمان، وبيتعامل معاه إزاي.'],
  ['fairness', 'People and fairness', 'الناس والعدالة', 'scale', 'Respect, equal chances, relatives and relationships at work.', 'الاحترام، الفرص المتساوية، القرايب والعلاقات في الشغل.'],
  ['time_pay', 'Working time, leave and pay', 'وقت الشغل والإجازات والمرتب', 'clock', 'Hours, attendance, leave, overtime, pay and deductions.', 'المواعيد والحضور والإجازات والوقت الإضافي والمرتب والخصومات.'],
  ['growth', 'Growth and reward', 'النمو والتقدير', 'ladder', 'Levels, reviews, promotion, bonus, commission and learning.', 'المستويات والتقييم والترقية والمكافآت والعمولة والتعلم.'],
  ['money', 'Money and controls', 'الفلوس والرقابة', 'wallet', 'Expenses, advances, company property, buying and travel.', 'المصروفات والسلف وعهدة الشركة والمشتريات والسفر.'],
  ['safety', 'Health, safety and wellbeing', 'الصحة والسلامة والراحة', 'heart', 'Staying safe and well at every site, and what to do in an emergency.', 'إزاي نفضل في أمان وبصحة كويسة في كل موقع، ونعمل إيه في الطوارئ.'],
  ['data', 'Data, technology and communication', 'البيانات والتكنولوجيا والتواصل', 'lock', 'Personal data, systems, passwords, social media and how we talk.', 'البيانات الشخصية والأنظمة وكلمات السر والسوشيال ميديا وطريقة تواصلنا.'],
  ['outside', 'Customers, partners and the outside world', 'العملاء والشركاء والعالم برا', 'globe', 'Merchants, customers, suppliers, our brand and our responsibilities.', 'التجار والعملاء والموردين وعلامتنا ومسؤوليتنا.'],
  ['joining', 'Joining, leaving and governance', 'الانضمام والخروج والحوكمة', 'door', 'Contracts, onboarding, probation, exit, who decides what.', 'العقود والاستقبال وفترة الاختبار والخروج ومين بيقرر إيه.'],
  ['ops', 'Operations and field work', 'العمليات والشغل الميداني', 'truck', 'For hub, courier and ground staff: cash, the road, the hub.', 'لفريق الهاب والمناديب والشغل الميداني: التحصيل والطريق والهاب.'],
];

/** One time step: categories, then one placeholder (title only, draft, not visible to staff) for every policy not written yet.
    It only adds what is missing and never overwrites a text. Runs once; nothing is published. */
function ensurePolicySpots(): void {
  if (setting('policy_spots_v')) return;
  foreach (POLICY_CATEGORIES as $i => [$k, $en, $ar, $ic, $ab, $abAr])
    if (!val('SELECT COUNT(*) FROM policy_categories WHERE ckey = ?', [$k])) insert('policy_categories', ['ckey' => $k, 'name' => $en, 'name_ar' => $ar, 'icon' => $ic, 'sort' => ($i + 1) * 10, 'about' => $ab, 'about_ar' => $abAr]);
  $added = 0; $linked = [];
  $find = function (array $titles) { foreach ($titles as $t) { $p = one('SELECT * FROM policies WHERE LOWER(title) = ? OR title_ar = ? ORDER BY id LIMIT 1', [mb_strtolower($t), $t]); if ($p) return $p; } return null; };
  $fill = function (array $p, array $s) use (&$linked) { // a policy already written: link the entry to it (fill only empty details)
    [$key, , , $cat, $covers, , $owner, $purpose] = $s;
    $set = [];
    if (empty($p['pkey'])) $set['pkey'] = $key;
    if (empty($p['cat_key'])) $set['cat_key'] = $cat;
    if (empty($p['owner_note'])) $set['owner_note'] = $owner;
    $set['covers'] = trim(implode(' · ', array_filter([$p['covers'] ?? '', $covers])), ' ·');
    if (empty($p['notes'])) $set['notes'] = 'Purpose: ' . $purpose;
    else $set['notes'] = $p['notes'] . "\nAlso covers: " . $purpose;
    update('policies', (int) $p['id'], $set); $linked[] = $key;
  };
  foreach (policySpotList() as $s) {
    [$key, $en, $ar, $cat, $covers, $aud, $owner, $purpose, $link] = $s;
    if (val('SELECT COUNT(*) FROM policies WHERE pkey = ?', [$key])) continue;
    if ($link === 'rules') { $p = one("SELECT * FROM policies WHERE category = 'work_rules' ORDER BY id LIMIT 1"); if ($p) $fill($p, $s); continue; } // the system writes Work rules from Settings
    $p = $find(array_merge((array) $link, [$en, $ar]));
    if ($p) { $fill($p, $s); continue; }
    $id = insert('policies', ['title' => $en, 'title_ar' => $ar, 'body' => '', 'body_ar' => '', 'category' => 'policy', 'cat_key' => $cat, 'pkey' => $key, 'covers' => $covers,
      'audience' => $aud ? json_encode($aud) : null, 'owner_note' => $owner, 'notes' => 'Purpose: ' . $purpose, 'status' => 'draft', 'active' => 0, 'version' => 1, 'created_at' => now()]);
    insert('policy_events', ['policy_id' => $id, 'at' => now(), 'actor_id' => null, 'action' => 'placeholder_added', 'note' => $covers]);
    $added++;
  }
  foreach (all('SELECT id, category FROM policies WHERE cat_key IS NULL') as $p) if (isset(POLICY_LEGACY_CATS[$p['category']])) update('policies', (int) $p['id'], ['cat_key' => POLICY_LEGACY_CATS[$p['category']]]);
  setSetting('policy_spots_v', 1);
  insert('audit', ['at' => now(), 'actor_id' => null, 'action' => 'policy_spots_added', 'target' => (string) $added, 'detail' => json_encode(['linked' => $linked]), 'ip' => '']);
  if (function_exists('ensureHubArticles')) ensureHubArticles();
}

/** One time step: the policy drafts from docs/Shiply_Company_Policies.docx (modules/hub-drafts.php). An empty placeholder
    that was never published gets the draft text (purpose and what it covers); every matching policy gets the document's
    open points added to its editor notes. Nothing is published and no written text is overwritten. */
function ensurePolicyDocDrafts(): void {
  if (setting('policy_doc_drafts_v') || !function_exists('policyDocDrafts')) return;
  $filled = 0; $noted = 0;
  foreach (policyDocDrafts() as $key => $d) {
    $p = one('SELECT * FROM policies WHERE pkey = ? ORDER BY id LIMIT 1', [$key]);
    if (!$p) continue;
    $set = [];
    $empty = trim(strip_tags((string) $p['body'])) === '' && trim(strip_tags((string) $p['body_ar'])) === '';
    if ($empty && ($p['category'] ?? '') !== 'work_rules' && empty($p['published_at']) && !(int) $p['active']) { $set['body'] = cleanPolicyHTML($d['body']); $filled++; }
    if (!str_contains((string) $p['notes'], 'From the policies document')) { $set['notes'] = trim(($p['notes'] ? $p['notes'] . "\n\n" : '') . $d['notes']); $noted++; }
    if (!$set) continue;
    update('policies', (int) $p['id'], $set + ['updated_at' => now()]);
    insert('policy_events', ['policy_id' => (int) $p['id'], 'at' => now(), 'actor_id' => null, 'action' => isset($set['body']) ? 'draft_loaded' : 'notes_added', 'note' => 'From docs/Shiply_Company_Policies.docx']);
  }
  setSetting('policy_doc_drafts_v', 1);
  insert('audit', ['at' => now(), 'actor_id' => null, 'action' => 'policy_doc_drafts_loaded', 'target' => (string) $filled, 'detail' => json_encode(['notes' => $noted]), 'ip' => '']);
}

/* ================= articles ================= */
function hubArticleOut(array $a, bool $editor = false): array {
  $o = ['id' => (int) $a['id'], 'akey' => $a['akey'], 'section' => $a['section'], 'cat_key' => $a['cat_key'], 'title' => $a['title'], 'title_ar' => $a['title_ar'],
    'summary' => $a['summary'], 'summary_ar' => $a['summary_ar'], 'body' => $a['body'], 'body_ar' => $a['body_ar'], 'sort' => (int) $a['sort'],
    'policy_ids' => array_map('intval', json_decode((string) ($a['policy_ids'] ?? '[]'), true) ?: []), 'updated_at' => $a['updated_at'] ?: $a['created_at']];
  if ($editor) $o += ['status' => $a['status'], 'audience' => policyAudience($a), 'everyone' => policyForEveryone($a), 'published_at' => $a['published_at'],
    'updated_by' => $a['updated_by'] ? (int) $a['updated_by'] : null, 'published_by' => $a['published_by'] ? (int) $a['published_by'] : null];
  return $o;
}
/** Everything one person may see in the hub, in one call: their policies, the published articles for them, who to ask. */
function a_hub(): array {
  $u = requireUser();
  $pols = array_values(array_filter(all('SELECT * FROM policies WHERE active = 1 ORDER BY id'), fn($p) => policyApplies($p, $u)));
  $arts = array_values(array_filter(all("SELECT * FROM hub_articles WHERE status = 'published' ORDER BY sort, id"), fn($a) => policyApplies($a, $u)));
  $person = fn($e) => $e ? ['id' => (int) $e['id'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title'], 'role' => $e['role']] : null;
  $mgr = !empty($u['manager_id']) ? one("SELECT * FROM employees WHERE id = ? AND status != 'left'", [$u['manager_id']]) : null;
  $byRole = fn(string $r) => array_map($person, all("SELECT * FROM employees WHERE role = ? AND status != 'left' ORDER BY code LIMIT 4", [$r]));
  $new = !empty($u['hire_date']) && $u['hire_date'] >= date('Y-m-d', strtotime('-90 days'));
  return ['categories' => policyCategories(), 'policies' => array_map(fn($p) => policyForStaff($p, $u), $pols), 'articles' => array_map('hubArticleOut', $arts),
    'who' => ['manager' => $person($mgr), 'hr' => $byRole('hr'), 'ceo' => $byRole('ceo'), 'finance' => $byRole('finance'), 'admin' => $byRole('admin')],
    'reviews' => array_map('intval', array_column(all("SELECT id FROM policies WHERE reviewer_id = ? AND (status = 'in_review' OR rev_state = 'in_review')", [$u['id']]), 'id')),
    'new_joiner' => $new || ($u['status'] ?? '') === 'probation', 'can_edit' => can($u, 'hub.edit'), 'can_policies' => policyEditor($u)];
}
/** Editors: every article with its state, for the manage page and for previews. */
function a_hubArticles(): array {
  $u = requireUser(); need(can($u, 'hub.edit'));
  $rows = all('SELECT * FROM hub_articles ORDER BY section, sort, id');
  $names = policyNames(array_merge(array_column($rows, 'updated_by'), array_column($rows, 'published_by')));
  return ['articles' => array_map(function ($a) use ($names) { $o = hubArticleOut($a, true); $o['updated_by_name'] = $names[(int) $a['updated_by']] ?? null; $o['published_by_name'] = $names[(int) $a['published_by']] ?? null; return $o; }, $rows),
    'categories' => policyCategories(), 'policies' => array_map(fn($p) => ['id' => (int) $p['id'], 'title' => $p['title'], 'title_ar' => $p['title_ar'], 'status' => policyStatus($p)], all('SELECT * FROM policies ORDER BY id')),
    'people' => array_map(fn($e) => ['id' => (int) $e['id'], 'code' => $e['code'], 'name' => $e['name'], 'name_ar' => $e['name_ar'], 'title' => $e['title']], all("SELECT id, code, name, name_ar, title FROM employees WHERE status != 'left' ORDER BY code"))];
}
const HUB_SECTIONS = ['start', 'guide', 'faq', 'together', 'policy'];
function a_hubArticleSave(): array {
  $u = requireUser(); need(can($u, 'hub.edit'));
  $id = (int) arg('id', 0);
  $sec = str('section', 20); if (!in_array($sec, HUB_SECTIONS, true)) fail('bad_section');
  $cat = preg_replace('/[^a-z0-9_]/', '', str('cat_key', 40)) ?: null;
  if ($cat && !val('SELECT COUNT(*) FROM policy_categories WHERE ckey = ?', [$cat])) fail('bad_category');
  $pids = array_values(array_unique(array_filter(array_map('intval', (array) arg('policy_ids', [])))));
  $row = ['section' => $sec, 'cat_key' => $cat, 'title' => str('title', 200), 'title_ar' => str('title_ar', 200),
    'summary' => mb_substr(trim((string) arg('summary', '')), 0, 1000), 'summary_ar' => mb_substr(trim((string) arg('summary_ar', '')), 0, 1000),
    'body' => cleanPolicyHTML((string) arg('body', '')), 'body_ar' => cleanPolicyHTML((string) arg('body_ar', '')), 'audience' => audienceJson(arg('audience', [])),
    'sort' => max(0, min(9999, (int) arg('sort', 100))), 'policy_ids' => json_encode($pids), 'updated_by' => $u['id'], 'updated_at' => now()];
  if (!$row['title'] && !$row['title_ar']) fail('missing_title');
  if ($id) { if (!one('SELECT id FROM hub_articles WHERE id = ?', [$id])) fail('not_found', 404); update('hub_articles', $id, $row); audit('hub_article_saved', $row['title'] ?: $row['title_ar'], ['id' => $id]); }
  else { $id = insert('hub_articles', $row + ['status' => 'draft', 'created_by' => $u['id'], 'created_at' => now()]); audit('hub_article_created', $row['title'] ?: $row['title_ar'], ['id' => $id]); }
  return ['id' => $id];
}
/** Publish an article for the people it is meant for, or take it back to draft. */
function a_hubArticleStatus(): array {
  $u = requireUser(); need(can($u, 'hub.edit'));
  $pub = str('status', 20) === 'published';
  // like a policy, nothing reaches staff without the publish right (the CEO by default); HR writes and saves drafts
  if ($pub && !can($u, 'policies.publish')) fail('ceo_only', 403);
  // many at once: "publish the ready guides" publishes every draft given that has text and no draft note left in it
  if (is_array(arg('ids'))) {
    $n = 0;
    foreach (array_slice(array_map('intval', arg('ids')), 0, 200) as $id) {
      $a = one("SELECT * FROM hub_articles WHERE id = ? AND status = 'draft'", [$id]);
      if (!$a || hubArticleBlocker($a)) continue;
      update('hub_articles', $id, ['status' => 'published', 'published_by' => $u['id'], 'published_at' => now()]);
      audit('hub_article_published', $a['title'] ?: $a['title_ar'], ['id' => $id]); $n++;
    }
    return ['published' => $n];
  }
  $a = one('SELECT * FROM hub_articles WHERE id = ?', [(int) arg('id')]); if (!$a) fail('not_found', 404);
  if ($pub && ($b = hubArticleBlocker($a))) fail($b);
  update('hub_articles', (int) $a['id'], $pub ? ['status' => 'published', 'published_by' => $u['id'], 'published_at' => now()] : ['status' => 'draft']);
  audit($pub ? 'hub_article_published' : 'hub_article_unpublished', $a['title'] ?: $a['title_ar'], ['id' => (int) $a['id']]);
  return [];
}
/** Why an article cannot go to staff yet: no text, or the starter note "draft answer for the CEO to confirm" is still in it. */
function hubArticleBlocker(array $a): ?string {
  if (trim(strip_tags((string) $a['body'] . (string) $a['body_ar'])) === '') return 'missing_text';
  $all = (string) $a['body'] . (string) $a['body_ar'];
  if (str_contains($all, 'Draft answer for the CEO to confirm') || str_contains($all, 'إجابة مبدئية، محتاجة موافقة')) return 'draft_note';
  return null;
}

/** One time: the starter guides and questions about using the system (published), and draft questions for policies
    the CEO has not signed off yet. Never overwrites an article that is already there. */
function ensureHubArticles(): void {
  if (setting('hub_seed_v')) return;
  $pid = fn(string $k) => (int) (val('SELECT id FROM policies WHERE pkey = ?', [$k]) ?: 0);
  // on a real server every starter article waits as a draft until the CEO reads and publishes it; only the demo shows them published
  $demo = (bool) cfg('seed_demo', false);
  foreach (hubStarterArticles() as $i => $a) {
    if (val('SELECT COUNT(*) FROM hub_articles WHERE akey = ?', [$a['akey']])) continue;
    if (!$demo) $a['status'] = 'draft';
    $pids = array_values(array_filter(array_map($pid, $a['policies'] ?? [])));
    insert('hub_articles', ['akey' => $a['akey'], 'section' => $a['section'], 'cat_key' => $a['cat'] ?? null, 'title' => $a['title'], 'title_ar' => $a['title_ar'],
      'summary' => $a['summary'] ?? null, 'summary_ar' => $a['summary_ar'] ?? null, 'body' => $a['body'], 'body_ar' => $a['body_ar'], 'audience' => isset($a['audience']) ? json_encode($a['audience']) : null,
      'status' => $a['status'], 'sort' => $a['sort'] ?? (($i + 1) * 10), 'policy_ids' => json_encode($pids), 'created_at' => now(), 'updated_at' => now(),
      'published_at' => $a['status'] === 'published' ? now() : null]);
  }
  setSetting('hub_seed_v', 1);
}
