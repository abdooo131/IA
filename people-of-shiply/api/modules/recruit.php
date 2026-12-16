<?php
// People of Shiply: hiring, the parts that reach people outside the company.
// The public careers page and its apply form, the offer letter a candidate reads and accepts online,
// interview scheduling with reminders, messages to candidates (email and a WhatsApp link) and the demo data for them.
// The hiring board itself (openings, candidates, stages, notes, offer terms, convert) is in hrplus.php; the hiring report is in reports.php.
// Candidate details stay with HR, the CEO and the opening's hiring manager. An interviewer sees only the interviews they sit in
// (the candidate's name, the job and the CV) and adds their own score. Nothing about a candidate is ever shown on a public page.
declare(strict_types=1);

/* ================= tables and settings ================= */

function recruitMigrate(): void {
  $pk = isMysql() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
  $t = 'TEXT'; $engine = isMysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
  foreach ([
    "interviews (id $pk, candidate_id INT NOT NULL, starts_at VARCHAR(16) NOT NULL, minutes INT DEFAULT 45, place VARCHAR(300), video_link VARCHAR(300), status VARCHAR(12) DEFAULT 'scheduled',
      cancel_reason VARCHAR(300), created_by INT, created_at VARCHAR(20), updated_at VARCHAR(20))",
    "interview_people (id $pk, interview_id INT NOT NULL, employee_id INT NOT NULL)",
    "offer_letters (id $pk, candidate_id INT NOT NULL, token_hash VARCHAR(64) NOT NULL, status VARCHAR(12) DEFAULT 'sent', html $t, terms $t, template_version_id INT, draft_text INT DEFAULT 0,
      expires_on VARCHAR(10), sent_by INT, sent_at VARCHAR(20), viewed_at VARCHAR(20), accepted_at VARCHAR(20), accept_ip VARCHAR(64), accept_ua VARCHAR(300), signature VARCHAR(150),
      frozen_html $t, frozen_hash VARCHAR(64), declined_at VARCHAR(20), decline_reason VARCHAR(500), withdrawn_at VARCHAR(20), withdrawn_by INT, document_id INT)",
    "candidate_messages (id $pk, candidate_id INT NOT NULL, kind VARCHAR(20) NOT NULL, lang VARCHAR(2), subject VARCHAR(200), body $t, to_email VARCHAR(190), status VARCHAR(20), by_id INT, at VARCHAR(20))",
  ] as $sql) db()->exec("CREATE TABLE IF NOT EXISTS $sql$engine");
  foreach ([['title_ar', 'VARCHAR(200)'], ['about', 'TEXT'], ['about_ar', 'TEXT'], ['location', 'VARCHAR(120)'], ['public_state', 'VARCHAR(12)'], ['public_slug', 'VARCHAR(20)'],
    ['publish_requested_by', 'INT'], ['publish_requested_at', 'VARCHAR(20)'], ['published_by', 'INT'], ['published_at', 'VARCHAR(20)']] as [$c, $ty]) addColumn('job_openings', $c, $ty);
  foreach ([['lang', 'VARCHAR(2)'], ['note', 'TEXT'], ['src_tag', 'VARCHAR(30)'], ['apply_ip', 'VARCHAR(64)'], ['hired_at', 'VARCHAR(20)'], ['rejected_at', 'VARCHAR(20)']] as [$c, $ty]) addColumn('candidates', $c, $ty);
  addColumn('candidate_notes', 'interview_id', 'INT');
  if (setting('recruit') === null) setSetting('recruit', recruitDefaults());
  // the offer letter template joins the contract template library as a draft for the lawyer and the CEO (legal-templates.php)
  if (function_exists('ctOffer') && !val('SELECT COUNT(*) FROM contract_templates WHERE tkey = ?', ['starter_offer'])) {
    [$ar, $en] = ctOffer();
    $tid = insert('contract_templates', ['tkey' => 'starter_offer', 'ctype' => 'offer', 'name' => 'Job offer letter', 'name_ar' => 'خطاب عرض عمل',
      'about' => 'Sent to a candidate from the hiring board and accepted online. Draft until the lawyer and the CEO review it.', 'about_ar' => 'بيتبعت للمرشح من لوحة التعيين ويوافق عليه أونلاين. مسودة لحد ما المحامي والرئيس التنفيذي يراجعوه.',
      'audience' => json_encode(ctplAudience([])), 'created_at' => now(), 'updated_at' => now()]);
    insert('contract_template_versions', ['template_id' => $tid, 'version' => 1, 'title' => 'Job offer letter', 'title_ar' => 'خطاب عرض عمل', 'body' => templateClean($ar), 'body_en' => templateClean($en),
      'status' => 'draft', 'note' => 'starter text, a draft for the lawyer to review', 'saved_at' => now()]);
  }
}
function recruitMessageDefaults(): array {
  return [
    'received' => ['en' => "Hi {name}, thank you for applying for {job} at {company}. Your application reached us and our team will read it with care. If it is a good fit we will call you to set an interview time.\n\nWith care, the {company} family",
      'ar' => "أهلا {name}، شكرا إنك قدمت على وظيفة {job} في {company}. طلبك وصلنا وفريقنا هيقراه باهتمام. لو مناسب هنكلمك نحدد معاد مقابلة.\n\nمع حبنا، عيلة {company}"],
    'interview' => ['en' => "Hi {name}, we would love to meet you for the {job} role. Your interview is on {date} at {time}. Place: {place}. If the time does not suit you, just reply and we will find another one.\n\nSee you soon, the {company} family",
      'ar' => "أهلا {name}، حابين نقابلك علشان وظيفة {job}. المقابلة يوم {date} الساعة {time}. المكان: {place}. لو المعاد مش مناسب رد علينا ونشوف معاد تاني.\n\nنشوفك قريب، عيلة {company}"],
    'offer' => ['en' => "Hi {name}, we are happy to offer you the {job} role at {company}. Please read your offer letter and answer it here: {link}\nThe link works until {expires}.\n\nWelcome, from the {company} family",
      'ar' => "أهلا {name}، مبسوطين نعرض عليك وظيفة {job} في {company}. اقرا خطاب العرض ورد عليه من هنا: {link}\nاللينك شغال لحد {expires}.\n\nأهلا بيك في عيلة {company}"],
    'rejected' => ['en' => "Hi {name}, thank you for your time and your interest in the {job} role at {company}. After careful thought we will not move forward this time. We truly wish you the best and hope our paths cross again.\n\nWith care, the {company} family",
      'ar' => "أهلا {name}، شكرا على وقتك واهتمامك بوظيفة {job} في {company}. بعد تفكير كويس مش هنكمل المرة دي. بنتمنالك كل خير ونتمنى نتقابل تاني.\n\nمع حبنا، عيلة {company}"],
  ];
}
const RC_KINDS = ['received', 'interview', 'offer', 'rejected'];
function recruitDefaults(): array {
  // publish_needs_ceo: HR asks and the CEO approves before an opening shows on the public careers page (a CEO decision, on by default)
  return ['publish_needs_ceo' => true, 'offer_days' => 7, 'apply_per_ip_hour' => 5, 'cv_max_mb' => 5, 'messages_reviewed' => false, 'messages' => recruitMessageDefaults()];
}
function rset(string $k) { $s = setting('recruit') ?: []; $d = recruitDefaults(); return $s[$k] ?? $d[$k]; }

/* ================= shared helpers ================= */

/** Digits only, Arabic numerals read as Western ones, a leading + kept. */
function rcPhone(string $p): string {
  $p = strtr($p, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
  $plus = str_starts_with(trim($p), '+');
  $d = preg_replace('/\D+/', '', $p);
  return ($plus ? '+' : '') . $d;
}
/** The number as WhatsApp wants it: Egyptian 01xxxxxxxxx becomes 201xxxxxxxxx; 00 and + prefixes dropped. */
function rcWaNumber(?string $p): ?string {
  $d = preg_replace('/\D+/', '', rcPhone((string) $p));
  if ($d === '') return null;
  if (str_starts_with($d, '00')) $d = substr($d, 2);
  if (strlen($d) === 11 && str_starts_with($d, '01')) $d = '2' . $d;
  elseif (strlen($d) === 10 && str_starts_with($d, '1')) $d = '20' . $d;
  return strlen($d) >= 8 ? $d : null;
}
function rcWaLink(?string $phone, string $text): ?string { $n = rcWaNumber($phone); return $n ? 'https://wa.me/' . $n . '?text=' . rawurlencode($text) : null; }
/** The address people open, for links in messages: config app_url, else this request's own address. */
function rcBaseUrl(): string {
  $u = rtrim((string) cfg('app_url', ''), '/'); if ($u !== '') return $u;
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
  $host = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
  $dir = rtrim(str_replace('\\', '/', dirname(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/api/index.php')))), '/.');
  return ($https ? 'https' : 'http') . '://' . $host . $dir;
}
function rcCompany(string $lang): string { $c = setting('company') ?: []; return $lang === 'ar' ? (string) (($c['name_ar'] ?? '') ?: 'شيبلي') : (string) (($c['name'] ?? '') ?: 'Shiply'); }
/** The opening's title in a language: its own Arabic title, else the job ladder's, else the English one. */
function rcJobTitle(array $o, string $lang): string {
  if ($lang === 'ar') { if (!empty($o['title_ar'])) return (string) $o['title_ar']; $j = !empty($o['job_key']) ? jobTitle($o['job_key']) : null; if ($j && !empty($j['title_ar'])) return (string) $j['title_ar']; }
  return (string) $o['title'];
}
function rcCandName(array $c, string $lang): string { return $lang === 'ar' ? (string) (($c['name_ar'] ?? '') ?: $c['name']) : (string) ($c['name'] ?: ($c['name_ar'] ?? '')); }
function rcLang(array $c): string { return ($c['lang'] ?? '') === 'ar' ? 'ar' : 'en'; }
function rcDate(string $d, string $lang): string {
  $t = strtotime($d); if (!$t) return $d;
  if ($lang !== 'ar') return date('l j F Y', $t);
  $days = ['الأحد', 'الاتنين', 'التلات', 'الأربع', 'الخميس', 'الجمعة', 'السبت'];
  return $days[(int) date('w', $t)] . ' ' . date('j', $t) . ' ' . monthAr(date('Y-m', $t));
}
function rcTime(string $hm, string $lang): string {
  $t = strtotime('2000-01-01 ' . $hm); if (!$t) return $hm;
  return $lang === 'ar' ? date('g:i', $t) . (date('A', $t) === 'AM' ? ' صباحا' : ' مساء') : date('g:i A', $t);
}
function rcIsInterviewer(array $u, int $candId): bool {
  return (bool) val("SELECT COUNT(*) FROM interview_people p JOIN interviews i ON i.id = p.interview_id WHERE p.employee_id = ? AND i.candidate_id = ? AND i.status != 'cancelled'", [$u['id'], $candId]);
}
function rcNote(int $candId, string $kind, string $body, ?int $by, ?int $interviewId = null): void {
  insert('candidate_notes', ['candidate_id' => $candId, 'kind' => $kind, 'body' => $body, 'author_id' => $by, 'at' => now()] + ($interviewId ? ['interview_id' => $interviewId] : []));
  update('candidates', $candId, ['updated_at' => now()]);
}
/** HR (or the CEO when there is no HR) and the opening's hiring manager. */
function rcHiringTeam(array $o): array {
  $ids = function_exists('hrOnlyIds') ? hrOnlyIds() : [];
  if (!empty($o['hiring_manager_id'])) $ids[] = (int) $o['hiring_manager_id'];
  return array_values(array_unique(array_map('intval', $ids)));
}

/* ================= messages to candidates ================= */

function rcMessageText(string $kind, string $lang, array $vars): string {
  $m = rset('messages'); $d = recruitMessageDefaults();
  $tpl = (string) (($m[$kind][$lang] ?? '') ?: $d[$kind][$lang]);
  return strtr($tpl, array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($vars)), array_map('strval', array_values($vars))));
}
function rcSubject(string $kind, string $lang, string $job): string {
  $co = rcCompany($lang);
  return $lang === 'ar'
    ? ['received' => 'طلبك وصل: ' . $job, 'interview' => 'معاد المقابلة: ' . $job, 'offer' => 'عرض شغل من ' . $co . ': ' . $job, 'rejected' => 'بخصوص طلبك: ' . $job][$kind]
    : ['received' => 'We got your application: ' . $job, 'interview' => 'Your interview: ' . $job, 'offer' => 'A job offer from ' . $co . ': ' . $job, 'rejected' => 'About your application: ' . $job][$kind];
}
/** Common words for every message: the candidate's name and the job in their language, the company. */
function rcVars(array $c, array $o, array $extra = []): array {
  $lang = rcLang($c);
  return ['name' => rcCandName($c, $lang), 'job' => rcJobTitle($o, $lang), 'company' => rcCompany($lang)] + $extra;
}
/**
 * Send one message to a candidate in their language: by email through the normal mail path (or noted "email not set up"),
 * and a WhatsApp link with the same text for HR. Logged on the timeline and in the audit log. $keepOut is text never stored (the offer link).
 */
function rcSend(array $c, string $kind, array $vars, ?int $by, string $keepOut = ''): array {
  $o = openingRow((int) $c['opening_id']); $lang = rcLang($c);
  $vars = rcVars($c, $o) + $vars;
  $text = rcMessageText($kind, $lang, $vars);
  $subject = rcSubject($kind, $lang, rcJobTitle($o, $lang));
  $email = filter_var((string) $c['email'], FILTER_VALIDATE_EMAIL) ? (string) $c['email'] : '';
  if ($email === '') $status = 'no_email';
  elseif (!emailAvailable()) { $status = 'not_set_up'; error_log('[pos hiring] email is not set up: the ' . $kind . ' message to candidate ' . $c['id'] . ' was not emailed (WhatsApp link only)'); }
  else { try { $status = sendMail($email, $subject, $text) ? (cfg('mail_log') ? 'logged' : 'sent') : 'failed'; } catch (Throwable $e) { error_log('[pos hiring mail] ' . $e->getMessage()); $status = 'failed'; } }
  $stored = $keepOut !== '' ? str_replace($keepOut, $lang === 'ar' ? '[اللينك اتبعت]' : '[link sent]', $text) : $text;
  $mid = insert('candidate_messages', ['candidate_id' => $c['id'], 'kind' => $kind, 'lang' => $lang, 'subject' => $subject, 'body' => $stored, 'to_email' => $email ?: null, 'status' => $status, 'by_id' => $by, 'at' => now()]);
  rcNote((int) $c['id'], 'message', $kind . ':' . $status, $by);
  audit('candidate_message', 'CAND-' . $c['id'], ['kind' => $kind, 'status' => $status, 'message' => $mid]);
  return ['id' => $mid, 'kind' => $kind, 'status' => $status, 'whatsapp' => rcWaLink($c['phone'], $text), 'email' => $email];
}
/** HR opened the WhatsApp link of a message (logged), or sends a stored message again by email. */
function a_candidateMessage(): array {
  $u = requireUser();
  $m = one('SELECT * FROM candidate_messages WHERE id = ?', [(int) arg('id')]); if (!$m) fail('not_found', 404);
  $c = candidateRow((int) $m['candidate_id']); need(canSeeOpening($u, openingRow((int) $c['opening_id'])));
  $act = str('act', 20);
  if ($act === 'whatsapp') {
    rcNote((int) $c['id'], 'message', $m['kind'] . ':whatsapp', (int) $u['id']);
    audit('candidate_message', 'CAND-' . $c['id'], ['kind' => $m['kind'], 'status' => 'whatsapp', 'message' => (int) $m['id']]);
    return ['whatsapp' => rcWaLink($c['phone'], (string) $m['body'])];
  }
  fail('bad_decision');
}

/* ================= the public careers page ================= */

const RC_TOKEN_HOURS = 3, RC_MIN_SECONDS = 3;
function rcPublicOpening(array $o): array {
  $d = $o['department_id'] ? one('SELECT name, name_ar FROM departments WHERE id = ?', [$o['department_id']]) : null;
  return ['job' => $o['public_slug'], 'title' => $o['title'], 'title_ar' => rcJobTitle($o, 'ar'), 'department' => $d['name'] ?? '', 'department_ar' => ($d['name_ar'] ?? '') ?: ($d['name'] ?? ''),
    'location' => (string) ($o['location'] ?? ''), 'about' => (string) ($o['about'] ?? ''), 'about_ar' => (string) ($o['about_ar'] ?? ''), 'since' => substr((string) ($o['published_at'] ?? ''), 0, 10)];
}
/** GET, no sign in: the openings HR put on the careers page (and the CEO approved when that is required). Nothing about any candidate. */
function a_careers(): array {
  $c = setting('company') ?: [];
  $slug = preg_replace('/[^a-f0-9]/', '', str('job', 20));
  $rows = all("SELECT * FROM job_openings WHERE public_state = 'live' AND status = 'open' ORDER BY published_at DESC, id DESC");
  $list = array_map('rcPublicOpening', $rows);
  $one = null;
  if ($slug !== '') { foreach ($list as $x) if ($x['job'] === $slug) $one = $x; if (!$one) fail('not_found', 404); }
  return ['company' => ['name' => $c['name'] ?? 'Shiply', 'name_ar' => $c['name_ar'] ?? 'شيبلي'], 'openings' => $list, 'opening' => $one,
    'token' => rcToken(time()), 'cv_max_mb' => (int) rset('cv_max_mb')];
}
function rcToken(int $t): string { return $t . '.' . substr(hash_hmac('sha256', 'apply|' . $t, joinSecret()), 0, 32); }
/** A field over its length is refused rather than cut, so nobody's words are lost without them knowing. */
function rcField(string $k, int $max, bool $required = false): string {
  $v = trim((string) arg($k, ''));
  if (mb_strlen($v) > $max) fail('too_long');
  if ($required && $v === '') fail('missing_' . $k);
  return $v;
}
/**
 * POST, no sign in, multipart: apply to a public opening with a CV. Abuse guards: a limit per IP an hour (counted on every send),
 * a hidden field only robots fill in, a signed time stamp (the form must be open a few seconds), a length limit on every field,
 * the CV type read from the file itself and its size limited. The same phone or email on the same opening updates that application.
 */
function a_careersApply(): array {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('post_required', 405);
  $ip = clientIp();
  if (throttleHit('apply_' . $ip, max(1, (int) rset('apply_per_ip_hour')), 3600)) fail('too_many', 429);
  if (trim((string) arg('website', '')) !== '') return ['received' => true]; // the hidden field
  [$t, $sig] = array_pad(explode('.', str('token', 80), 2), 2, '');
  if (!ctype_digit($t) || !hash_equals(rcToken((int) $t), $t . '.' . $sig) || time() - (int) $t > RC_TOKEN_HOURS * 3600) fail('form_expired');
  if (time() - (int) $t < RC_MIN_SECONDS) fail('too_fast');
  $slug = preg_replace('/[^a-f0-9]/', '', str('job', 20));
  $o = $slug !== '' ? one("SELECT * FROM job_openings WHERE public_slug = ? AND public_state = 'live' AND status = 'open'", [$slug]) : null;
  if (!$o) fail('closed', 404);
  $name = rcField('name', 150, true); $nameAr = rcField('name_ar', 150);
  $phone = rcPhone(rcField('phone', 20, true)); $email = mb_strtolower(rcField('email', 190, true)); $note = rcField('note', 1000);
  $lang = str('lang', 2) === 'ar' ? 'ar' : 'en';
  $tag = substr(preg_replace('/[^a-z0-9_]/', '', strtolower(rcField('src', 30))), 0, 30);
  if (!preg_match('/^\+?\d{8,15}$/', $phone)) fail('bad_phone');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('bad_email');
  $f = $_FILES['file'] ?? null;
  if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) fail('no_file');
  if (($f['size'] ?? 0) > (int) rset('cv_max_mb') * 1024 * 1024) fail('file_too_big');
  // same person, same opening: update that application (by phone or email), never a second row
  $wa = rcWaNumber($phone); $dup = null;
  foreach (all('SELECT * FROM candidates WHERE opening_id = ?', [$o['id']]) as $x)
    if (($wa && rcWaNumber($x['phone']) === $wa) || ($x['email'] && mb_strtolower((string) $x['email']) === $email)) { $dup = $x; break; }
  $up = hpUpload('cv', 'cv'); // PDF or image, type read from the file, stored under data/uploads (never served directly)
  $row = ['name' => $name, 'name_ar' => $nameAr ?: null, 'phone' => $phone, 'email' => $email, 'note' => $note ?: null, 'lang' => $lang, 'cv_file' => $up[0], 'cv_mime' => $up[1], 'apply_ip' => $ip, 'updated_at' => now()];
  if ($dup) {
    update('candidates', (int) $dup['id'], $row);
    rcNote((int) $dup['id'], 'note', 'Applied again on the careers page: details and CV updated||قدّم تاني من صفحة الوظايف: البيانات والسيرة الذاتية اتحدثوا', null);
    audit('careers_apply_again', 'CAND-' . $dup['id'], ['opening' => (int) $o['id']]);
    return ['received' => true];
  }
  $id = insert('candidates', $row + ['opening_id' => $o['id'], 'source' => 'careers page', 'src_tag' => $tag ?: null, 'stage' => 'applied', 'created_at' => now()]);
  rcNote($id, 'stage', 'applied', null);
  audit('careers_apply', 'CAND-' . $id, ['opening' => (int) $o['id'], 'source' => 'careers page', 'tag' => $tag]);
  foreach (rcHiringTeam($o) as $w) notify($w, tx('New application: ' . $name . ' · ' . $o['title'], 'طلب تعيين جديد: ' . ($nameAr ?: $name) . ' · ' . rcJobTitle($o, 'ar')),
    tx('From the careers page' . ($tag ? ' (' . $tag . ')' : ''), 'من صفحة الوظايف' . ($tag ? ' (' . $tag . ')' : '')), '#/hiring/c/' . $id);
  try { rcSend(candidateRow($id), 'received', [], null); } catch (Throwable $e) { error_log('[pos hiring] ' . $e->getMessage()); }
  return ['received' => true];
}

/** Put an opening on the careers page, or take it off. HR asks and the CEO approves when the setting says so; the CEO publishes directly. */
function a_openingPublish(): array {
  $u = requireUser(); need(isHR($u));
  $o = openingRow((int) arg('id')); $act = str('act', 20); $ceo = $u['role'] === 'ceo'; $state = (string) ($o['public_state'] ?? '');
  $live = function () use ($o, $u) {
    update('job_openings', (int) $o['id'], ['public_state' => 'live', 'public_slug' => $o['public_slug'] ?: bin2hex(random_bytes(5)), 'published_by' => $u['id'], 'published_at' => now()]);
  };
  if ($act === 'publish') {
    need($o['status'] === 'open', 'wrong_status', 409);
    if ($state !== 'live') {
      if ($ceo || !rset('publish_needs_ceo')) $live();
      else {
        update('job_openings', (int) $o['id'], ['public_state' => 'requested', 'publish_requested_by' => $u['id'], 'publish_requested_at' => now()]);
        notifyRole('ceo', tx('Put on the careers page? ' . $o['title'], 'ينزل على صفحة الوظايف؟ ' . rcJobTitle($o, 'ar')), tx('HR asks to show this opening on the public careers page.', 'الموارد البشرية طالبة تعرض الوظيفة دي على صفحة الوظايف.'), '#/hiring/' . $o['id']);
        $act = 'request';
      }
    }
  } elseif ($act === 'approve' || $act === 'decline') {
    need($ceo, 'ceo_only'); need($state === 'requested', 'wrong_status', 409);
    if ($act === 'approve') $live(); else update('job_openings', (int) $o['id'], ['public_state' => null]);
    if ($o['publish_requested_by'] && (int) $o['publish_requested_by'] !== (int) $u['id'])
      notify((int) $o['publish_requested_by'], $act === 'approve' ? tx('On the careers page now: ' . $o['title'], 'نزلت على صفحة الوظايف: ' . rcJobTitle($o, 'ar')) : tx('Not on the careers page: ' . $o['title'], 'مش هتنزل على صفحة الوظايف: ' . rcJobTitle($o, 'ar')),
        $act === 'approve' ? '' : tx('The CEO did not approve it' . (str('note', 300) !== '' ? ': ' . str('note', 300) : ''), 'الرئيس التنفيذي موافقش' . (str('note', 300) !== '' ? ': ' . str('note', 300) : '')), '#/hiring/' . $o['id']);
  } elseif ($act === 'unpublish') {
    need($state !== '', 'wrong_status', 409);
    update('job_openings', (int) $o['id'], ['public_state' => null]);
  } else fail('bad_decision');
  audit('opening_publish_' . $act, $o['title'], ['opening' => (int) $o['id']]);
  $o = openingRow((int) $o['id']);
  return ['public_state' => $o['public_state'], 'link' => $o['public_state'] === 'live' ? rcBaseUrl() . '/careers.html?job=' . $o['public_slug'] : null];
}

/* ================= settings ================= */

function a_recruitSettings(): array {
  $u = requireUser(); need(isHR($u));
  $s = setting('recruit') ?: [];
  return ['settings' => ['publish_needs_ceo' => (bool) rset('publish_needs_ceo'), 'offer_days' => (int) rset('offer_days'), 'apply_per_ip_hour' => (int) rset('apply_per_ip_hour'),
    'cv_max_mb' => (int) rset('cv_max_mb'), 'messages_reviewed' => (bool) rset('messages_reviewed'), 'messages' => array_replace_recursive(recruitMessageDefaults(), (array) ($s['messages'] ?? []))],
    'defaults' => recruitMessageDefaults(), 'can_publish_rule' => $u['role'] === 'ceo', 'email_ready' => emailAvailable(), 'careers_link' => rcBaseUrl() . '/careers.html'];
}
function a_recruitSettingsSave(): array {
  $u = requireUser(); need(isHR($u));
  $s = setting('recruit') ?: recruitDefaults();
  if (arg('publish_needs_ceo') !== null) {
    $want = (bool) arg('publish_needs_ceo');
    if ($want !== (bool) rset('publish_needs_ceo')) { need($u['role'] === 'ceo', 'ceo_only'); $s['publish_needs_ceo'] = $want; }
  }
  if (arg('offer_days') !== null) $s['offer_days'] = max(1, min(30, (int) arg('offer_days')));
  if (arg('apply_per_ip_hour') !== null) $s['apply_per_ip_hour'] = max(1, min(50, (int) arg('apply_per_ip_hour')));
  if (arg('cv_max_mb') !== null) $s['cv_max_mb'] = max(1, min(10, (int) arg('cv_max_mb')));
  $m = arg('messages');
  if (is_array($m)) {
    foreach (RC_KINDS as $k) foreach (['en', 'ar'] as $l) {
      if (!isset($m[$k][$l])) continue;
      $v = mb_substr(trim((string) $m[$k][$l]), 0, 2000); if ($v === '') fail('missing_body');
      $s['messages'][$k][$l] = $v;
    }
    $s['messages_reviewed'] = true;
  }
  setSetting('recruit', $s);
  audit('recruit_settings', '', ['publish_needs_ceo' => $s['publish_needs_ceo'] ?? true, 'offer_days' => $s['offer_days'] ?? 7]);
  return a_recruitSettings();
}

/* ================= interviews ================= */

function interviewRow(int $id): array { $i = one('SELECT * FROM interviews WHERE id = ?', [$id]); if (!$i) fail('not_found', 404); return $i; }
function rcInterviewers(int $iid): array {
  return all('SELECT e.id, e.code, e.name, e.name_ar FROM interview_people p JOIN employees e ON e.id = p.employee_id WHERE p.interview_id = ? ORDER BY e.code', [$iid]);
}
function rcInterviewOut(array $i): array {
  $i['interviewers'] = rcInterviewers((int) $i['id']);
  $i['ends_at'] = date('Y-m-d H:i', strtotime($i['starts_at']) + 60 * (int) $i['minutes']);
  $i['past'] = $i['ends_at'] <= date('Y-m-d H:i');
  $i['feedback'] = array_map('intval', array_column(all('SELECT DISTINCT author_id FROM candidate_notes WHERE interview_id = ?', [$i['id']]), 'author_id'));
  return $i;
}
/** Schedule or move an interview (HR, the CEO or the hiring manager): date, time, length, place or video link, interviewers. */
function a_interviewSave(): array {
  $u = requireUser();
  $c = candidateRow((int) arg('candidate_id')); $o = openingRow((int) $c['opening_id']); need(canSeeOpening($u, $o));
  if ($c['employee_id'] || in_array($c['stage'], ['hired', 'rejected'], true)) fail('wrong_status', 409);
  $id = (int) arg('id', 0); $old = $id ? interviewRow($id) : null;
  if ($old && ((int) $old['candidate_id'] !== (int) $c['id'] || $old['status'] === 'cancelled')) fail('wrong_status', 409);
  $date = hpDate('date'); $time = str('time', 5); if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) fail('bad_time');
  $starts = $date . ' ' . $time;
  if ($starts < date('Y-m-d H:i')) fail('in_past');
  $min = (int) arg('minutes', 45); if ($min < 10 || $min > 480) fail('bad_minutes');
  $place = str('place', 300); $video = str('video_link', 300);
  if ($video !== '' && !preg_match('~^https://[^\s<>"\']{4,}$~', $video)) fail('bad_link');
  if ($place === '' && $video === '') fail('missing_place');
  $ids = array_values(array_unique(array_filter(array_map('intval', (array) arg('interviewers', [])))));
  if (!$ids) fail('missing_interviewers'); if (count($ids) > 8) fail('too_many');
  foreach ($ids as $pid) if (!one("SELECT id FROM employees WHERE id = ? AND status != 'left' AND role != 'legal'", [$pid])) fail('bad_employee');
  $row = ['starts_at' => $starts, 'minutes' => $min, 'place' => $place ?: null, 'video_link' => $video ?: null, 'updated_at' => now()];
  $before = $old ? array_map('intval', array_column(rcInterviewers($id), 'id')) : [];
  if ($old) { update('interviews', $id, $row); q('DELETE FROM interview_people WHERE interview_id = ?', [$id]); }
  else $id = insert('interviews', $row + ['candidate_id' => $c['id'], 'status' => 'scheduled', 'created_by' => $u['id'], 'created_at' => now()]);
  foreach ($ids as $pid) insert('interview_people', ['interview_id' => $id, 'employee_id' => $pid]);
  $when = rcDate($date, 'en') . ' ' . rcTime($time, 'en'); $whenAr = rcDate($date, 'ar') . ' ' . rcTime($time, 'ar');
  $where = trim($place . ($video ? ' · ' . $video : ''));
  $moved = $old && ($old['starts_at'] !== $starts || (string) $old['place'] !== $place || (string) $old['video_link'] !== $video);
  foreach ($ids as $pid) {
    if ($old && in_array($pid, $before, true) && !$moved) continue;
    $again = $old && in_array($pid, $before, true);
    notify($pid, $again ? tx('Interview moved: ' . $c['name'], 'المقابلة اتغير معادها: ' . rcCandName($c, 'ar')) : tx('You are interviewing: ' . $c['name'], 'عندك مقابلة: ' . rcCandName($c, 'ar')),
      tx($o['title'] . ' · ' . $when . ' · ' . $where, rcJobTitle($o, 'ar') . ' · ' . $whenAr . ' · ' . $where), '#/interviews');
  }
  foreach (array_diff($before, $ids) as $pid) notify((int) $pid, tx('You no longer interview ' . $c['name'], 'مبقتش في مقابلة ' . rcCandName($c, 'ar')), tx($o['title'] . ' · ' . $when, rcJobTitle($o, 'ar') . ' · ' . $whenAr), '#/interviews');
  if (in_array($c['stage'], ['applied', 'screening'], true)) {
    update('candidates', (int) $c['id'], ['stage' => 'interview', 'reject_reason' => null]);
    rcNote((int) $c['id'], 'stage', 'interview', (int) $u['id']);
  }
  rcNote((int) $c['id'], 'schedule', ($old ? ($moved ? 'moved' : 'changed') : 'set') . ':' . $starts, (int) $u['id'], $id);
  audit($old ? 'interview_rescheduled' : 'interview_scheduled', 'CAND-' . $c['id'], ['interview' => $id, 'at' => $starts, 'interviewers' => $ids]);
  $msg = null;
  if (arg('send_invite') && (!$old || $moved)) {
    $lang = rcLang($c);
    $msg = rcSend(candidateRow((int) $c['id']), 'interview', ['date' => rcDate($date, $lang), 'time' => rcTime($time, $lang), 'place' => $where], (int) $u['id']);
  }
  return ['id' => $id, 'message' => $msg];
}
function a_interviewCancel(): array {
  $u = requireUser();
  $i = interviewRow((int) arg('id')); $c = candidateRow((int) $i['candidate_id']); $o = openingRow((int) $c['opening_id']); need(canSeeOpening($u, $o));
  need($i['status'] === 'scheduled', 'wrong_status', 409);
  $why = str('reason', 300);
  update('interviews', (int) $i['id'], ['status' => 'cancelled', 'cancel_reason' => $why ?: null, 'updated_at' => now()]);
  foreach (rcInterviewers((int) $i['id']) as $p) if ((int) $p['id'] !== (int) $u['id'])
    notify((int) $p['id'], tx('Interview cancelled: ' . $c['name'], 'المقابلة اتلغت: ' . rcCandName($c, 'ar')), tx($o['title'] . ' · ' . $i['starts_at'], rcJobTitle($o, 'ar') . ' · ' . $i['starts_at']), '#/interviews');
  rcNote((int) $c['id'], 'schedule', 'cancelled:' . $i['starts_at'] . ($why !== '' ? ' · ' . $why : ''), (int) $u['id'], (int) $i['id']);
  audit('interview_cancelled', 'CAND-' . $c['id'], ['interview' => (int) $i['id'], 'reason' => $why]);
  return [];
}
/** The interviews this person sits in: coming ones and the last 60 days, each with whether they already gave their score. */
function a_myInterviews(): array {
  $u = requireUser();
  $rows = all("SELECT i.*, c.name, c.name_ar, c.cv_file, c.stage, o.title, o.title_ar, o.job_key FROM interview_people p JOIN interviews i ON i.id = p.interview_id JOIN candidates c ON c.id = i.candidate_id
    JOIN job_openings o ON o.id = c.opening_id WHERE p.employee_id = ? AND i.starts_at >= ? ORDER BY i.starts_at", [$u['id'], date('Y-m-d', strtotime('-60 days'))]);
  $out = [];
  foreach ($rows as $r) {
    $i = rcInterviewOut($r);
    $mine = one('SELECT id, score, body FROM candidate_notes WHERE interview_id = ? AND author_id = ? ORDER BY id DESC', [$r['id'], $u['id']]);
    $out[] = ['id' => (int) $r['id'], 'candidate_id' => (int) $r['candidate_id'], 'name' => $r['name'], 'name_ar' => $r['name_ar'], 'title' => $r['title'], 'title_ar' => rcJobTitle($r, 'ar'),
      'starts_at' => $r['starts_at'], 'ends_at' => $i['ends_at'], 'minutes' => (int) $r['minutes'], 'place' => $r['place'], 'video_link' => $r['video_link'], 'status' => $r['status'],
      'cancel_reason' => $r['cancel_reason'], 'past' => $i['past'], 'has_cv' => (bool) $r['cv_file'], 'interviewers' => $i['interviewers'],
      'my_score' => $mine ? ($mine['score'] === null ? null : (int) $mine['score']) : null, 'my_note' => $mine['body'] ?? null, 'gave_feedback' => (bool) $mine];
  }
  return ['interviews' => $out];
}
/** An interviewer's score (1 to 5) and note after the interview, on the candidate's notes. Sending again replaces their earlier one. */
function a_interviewFeedback(): array {
  $u = requireUser();
  $i = interviewRow((int) arg('id')); $c = candidateRow((int) $i['candidate_id']);
  $mine = (bool) val('SELECT COUNT(*) FROM interview_people WHERE interview_id = ? AND employee_id = ?', [$i['id'], $u['id']]);
  need($mine || canSeeOpening($u, openingRow((int) $c['opening_id'])));
  need($i['status'] !== 'cancelled', 'wrong_status', 409);
  if ($i['starts_at'] > date('Y-m-d H:i')) fail('not_yet', 409);
  $score = (int) arg('score', 0); if ($score < 1 || $score > 5) fail('bad_score');
  $body = str('body', 3000); if ($body === '') fail('missing_body');
  $old = one('SELECT id FROM candidate_notes WHERE interview_id = ? AND author_id = ?', [$i['id'], $u['id']]);
  if ($old) q('UPDATE candidate_notes SET body = ?, score = ?, at = ? WHERE id = ?', [$body, $score, now(), $old['id']]);
  else insert('candidate_notes', ['candidate_id' => $c['id'], 'kind' => 'interview', 'body' => $body, 'score' => $score, 'author_id' => $u['id'], 'at' => now(), 'interview_id' => $i['id']]);
  update('candidates', (int) $c['id'], ['updated_at' => now()]);
  audit('interview_feedback', 'CAND-' . $c['id'], ['interview' => (int) $i['id'], 'score' => $score]);
  return [];
}
function rcInterviewCount(array $u): int {
  try { return (int) val("SELECT COUNT(*) FROM interview_people p JOIN interviews i ON i.id = p.interview_id WHERE p.employee_id = ? AND i.starts_at >= ?", [$u['id'], date('Y-m-d', strtotime('-60 days'))]); }
  catch (Throwable $e) { return 0; }
}
/**
 * Reminders (run by tick, so cron.php sends them): the morning of the interview (from 7:00) and one hour before, to each interviewer;
 * after it ends, each interviewer who has not given a score is asked once. hp_sent keys carry the start time, so a moved interview reminds again.
 */
function interviewReminders(): void {
  $now = date('Y-m-d H:i'); $today = today();
  foreach (all("SELECT i.*, c.name, c.name_ar, o.title, o.title_ar, o.job_key FROM interviews i JOIN candidates c ON c.id = i.candidate_id JOIN job_openings o ON o.id = c.opening_id
      WHERE i.status = 'scheduled' AND i.starts_at >= ? AND i.starts_at <= ?", [date('Y-m-d', strtotime('-3 days')), date('Y-m-d H:i', strtotime('+1 day'))]) as $i) {
    $start = $i['starts_at']; $hm = substr($start, 11, 5); $end = date('Y-m-d H:i', strtotime($start) + 60 * (int) $i['minutes']);
    $where = trim((string) $i['place'] . ($i['video_link'] ? ' · ' . $i['video_link'] : ''));
    $people = array_map('intval', array_column(all('SELECT employee_id FROM interview_people WHERE interview_id = ?', [$i['id']]), 'employee_id'));
    $tell = function (string $key, string $en, string $ar, string $bodyEn, string $bodyAr) use ($people, $i) {
      foreach ($people as $p) if (hpOnce($key . ':' . $i['id'] . ':' . $p . ':' . $i['starts_at'])) notify($p, tx($en, $ar), tx($bodyEn, $bodyAr), '#/interviews');
    };
    if (substr($start, 0, 10) === $today && date('H:i') >= '07:00' && $now < $start)
      $tell('ivm', 'Interview today at ' . rcTime($hm, 'en') . ': ' . $i['name'], 'عندك مقابلة النهارده الساعة ' . rcTime($hm, 'ar') . ': ' . rcCandName($i, 'ar'), $i['title'] . ' · ' . $where, rcJobTitle($i, 'ar') . ' · ' . $where);
    if ($now >= date('Y-m-d H:i', strtotime($start) - 3600) && $now < $start)
      $tell('ivh', 'Interview in one hour: ' . $i['name'], 'المقابلة كمان ساعة: ' . rcCandName($i, 'ar'), $i['title'] . ' · ' . rcTime($hm, 'en') . ' · ' . $where, rcJobTitle($i, 'ar') . ' · ' . rcTime($hm, 'ar') . ' · ' . $where);
    if ($now >= $end) {
      $gave = array_map('intval', array_column(all('SELECT DISTINCT author_id FROM candidate_notes WHERE interview_id = ?', [$i['id']]), 'author_id'));
      foreach ($people as $p) if (!in_array($p, $gave, true) && hpOnce('ivf:' . $i['id'] . ':' . $p . ':' . $i['starts_at']))
        notify($p, tx('How did the interview go? ' . $i['name'], 'المقابلة كانت عاملة إيه؟ ' . rcCandName($i, 'ar')), tx('Add your score and a short note.', 'اكتب درجتك وملاحظة قصيرة.'), '#/interviews');
    }
  }
}

/** For you to do: interviews today and tomorrow, scores still owed, and for the CEO the openings waiting to go on the careers page. */
function recruitTodo(array $u): array {
  $o = [];
  try {
    foreach (all("SELECT i.id, i.starts_at, i.minutes, c.name, c.name_ar FROM interview_people p JOIN interviews i ON i.id = p.interview_id JOIN candidates c ON c.id = i.candidate_id
        WHERE p.employee_id = ? AND i.status = 'scheduled' AND i.starts_at >= ? ORDER BY i.starts_at", [$u['id'], date('Y-m-d', strtotime('-21 days'))]) as $i) {
      $end = date('Y-m-d H:i', strtotime($i['starts_at']) + 60 * (int) $i['minutes']); $d = substr($i['starts_at'], 0, 10); $hm = substr($i['starts_at'], 11, 5);
      if ($end <= date('Y-m-d H:i')) {
        if (!val('SELECT COUNT(*) FROM candidate_notes WHERE interview_id = ? AND author_id = ?', [$i['id'], $u['id']]))
          $o[] = ['interview', tx('Add your interview score: ' . $i['name'], 'اكتب درجة المقابلة: ' . rcCandName($i, 'ar')), $d, '#/interviews', 3, ''];
      } elseif ($d <= date('Y-m-d', strtotime('+1 day')))
        $o[] = ['interview', tx('Interview at ' . rcTime($hm, 'en') . ': ' . $i['name'], 'مقابلة الساعة ' . rcTime($hm, 'ar') . ': ' . rcCandName($i, 'ar')), $d, '#/interviews', 2, ''];
    }
    if ($u['role'] === 'ceo') foreach (all("SELECT id, title, title_ar, job_key FROM job_openings WHERE public_state = 'requested'") as $j)
      $o[] = ['hiring', tx('Approve for the careers page: ' . $j['title'], 'وافق على نزولها في صفحة الوظايف: ' . rcJobTitle($j, 'ar')), null, '#/hiring/' . $j['id'], 3, ''];
  } catch (Throwable $e) { }
  return $o;
}

/* ================= the offer letter, sent and accepted online ================= */

function rcOfferTemplate(): array {
  $t = one("SELECT * FROM contract_templates WHERE ctype = 'offer' AND retired = 0 ORDER BY CASE WHEN approved_version IS NULL THEN 1 ELSE 0 END, id LIMIT 1");
  $v = $t ? (ctplApproved($t) ?: one('SELECT * FROM contract_template_versions WHERE template_id = ? ORDER BY version DESC LIMIT 1', [$t['id']])) : null;
  if (!$v) { [$ar, $en] = ctOffer(); $v = ['id' => null, 'body' => templateClean($ar), 'body_en' => templateClean($en), 'status' => 'draft']; }
  return $v;
}
/** The letter for this candidate from the library template (the approved version, else the newest draft), every value escaped. */
function rcOfferHtml(array $c, array $o, array $of, string $expires): array {
  $v = rcOfferTemplate();
  $co = setting('company') ?: [];
  $deptId = $of['department_id'] ?? $o['department_id'];
  $dept = $deptId ? one('SELECT name, name_ar FROM departments WHERE id = ?', [$deptId]) : null;
  $mgr = $o['hiring_manager_id'] ? one('SELECT name, name_ar FROM employees WHERE id = ?', [$o['hiring_manager_id']]) : null;
  $notes = trim((string) ($of['notes'] ?? ''));
  $vars = ['company_name' => $co['name'] ?? 'Shiply', 'company_name_ar' => $co['name_ar'] ?? 'شيبلي', 'company_legal' => $co['legal_name'] ?? '', 'company_legal_ar' => $co['legal_name_ar'] ?? '',
    'today' => today(), 'name' => (string) $c['name'], 'name_ar' => (string) (($c['name_ar'] ?? '') ?: $c['name']), 'title' => (string) ($of['title'] ?? $o['title']),
    'department' => (string) ($dept['name'] ?? '—'), 'department_ar' => (string) (($dept['name_ar'] ?? '') ?: ($dept['name'] ?? '—')),
    'manager_name' => $mgr ? nameEn($mgr) : '—', 'manager_name_ar' => $mgr ? nameAr($mgr) : '—', 'start_date' => (string) ($of['start_date'] ?? ''), 'hire_date' => (string) ($of['start_date'] ?? ''),
    'basic' => money((float) ($of['basic'] ?? 0)), 'allowances' => money((float) ($of['allowances'] ?? 0)), 'total' => money((float) ($of['basic'] ?? 0) + (float) ($of['allowances'] ?? 0)),
    'probation_months' => (string) ($of['probation_months'] ?? 3), 'contract_end' => (string) (($of['contract_end'] ?? '') ?: '—'), 'offer_expires' => $expires, 'offer_notes' => $notes];
  $fill = function (string $b) use ($vars, $notes) {
    if ($notes === '') $b = preg_replace('~<p>\s*\{\{\s*offer_notes\s*\}\}\s*</p>|\{\{\s*offer_notes\s*\}\}~', '', $b);
    return renderTemplate($b, $vars);
  };
  $html = '<div dir="rtl" lang="ar">' . $fill((string) $v['body']) . '</div>';
  if (trim((string) ($v['body_en'] ?? '')) !== '') $html .= '<hr class="lang-split"><div dir="ltr" lang="en">' . $fill((string) $v['body_en']) . '</div>';
  return ['html' => $html, 'version_id' => $v['id'] ? (int) $v['id'] : null, 'draft' => ($v['status'] ?? '') !== 'approved'];
}
function rcOfferTerms(array $c): array { $of = json_decode((string) $c['offer'], true) ?: []; if (empty($of['sent_at'])) fail('offer_first', 409); return $of; }
function rcExpiry(): string { return date('Y-m-d', strtotime('+' . max(1, (int) rset('offer_days')) . ' days')); }
function rcLetterOut(array $l): array {
  $out = ['id' => (int) $l['id'], 'status' => rcLetterStatus($l), 'expires_on' => $l['expires_on'], 'sent_at' => $l['sent_at'], 'viewed_at' => $l['viewed_at'], 'accepted_at' => $l['accepted_at'],
    'signature' => $l['signature'], 'accept_ip' => $l['accept_ip'], 'declined_at' => $l['declined_at'], 'decline_reason' => $l['decline_reason'], 'withdrawn_at' => $l['withdrawn_at'],
    'draft_text' => (bool) $l['draft_text'], 'document_id' => $l['document_id'] ? (int) $l['document_id'] : null];
  return $out;
}
function rcLetterStatus(array $l): string { return $l['status'] === 'sent' && $l['expires_on'] < today() ? 'expired' : (string) $l['status']; }
/** HR sees the letter before sending it. Nothing is saved. */
function a_offerPreview(): array {
  $u = requireUser(); need(isHR($u));
  $c = candidateRow((int) arg('id')); $o = openingRow((int) $c['opening_id']);
  $r = rcOfferHtml($c, $o, rcOfferTerms($c), rcExpiry());
  return ['html' => $r['html'], 'draft' => $r['draft'], 'expires_on' => rcExpiry(), 'email' => (string) $c['email'], 'phone' => (string) $c['phone'], 'email_ready' => emailAvailable()];
}
/** Send the letter: a private link with a long random key (only its hash is kept), open until the expiry date. Sending again replaces the earlier link. */
function a_offerSend(): array {
  $u = requireUser(); need(isHR($u));
  $c = candidateRow((int) arg('id')); $o = openingRow((int) $c['opening_id']);
  if ($c['employee_id'] || in_array($c['stage'], ['hired', 'rejected'], true)) fail('wrong_status', 409);
  $of = rcOfferTerms($c); if (!empty($of['accepted_at'])) fail('wrong_status', 409);
  q("UPDATE offer_letters SET status = 'withdrawn', withdrawn_at = ?, withdrawn_by = ? WHERE candidate_id = ? AND status = 'sent'", [now(), $u['id'], $c['id']]);
  $exp = rcExpiry(); $r = rcOfferHtml($c, $o, $of, $exp);
  $token = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
  $lid = insert('offer_letters', ['candidate_id' => $c['id'], 'token_hash' => hash('sha256', $token), 'status' => 'sent', 'html' => $r['html'], 'terms' => json_encode($of, JSON_UNESCAPED_UNICODE),
    'template_version_id' => $r['version_id'], 'draft_text' => $r['draft'] ? 1 : 0, 'expires_on' => $exp, 'sent_by' => $u['id'], 'sent_at' => now()]);
  $of['letter_sent_at'] = now(); unset($of['declined_at']);
  update('candidates', (int) $c['id'], ['offer' => json_encode($of, JSON_UNESCAPED_UNICODE), 'stage' => 'offer', 'updated_at' => now()]);
  rcNote((int) $c['id'], 'offer', 'sent:' . $exp, (int) $u['id']);
  audit('offer_sent', 'CAND-' . $c['id'], ['letter' => $lid, 'expires' => $exp, 'draft_text' => $r['draft']]);
  $link = rcBaseUrl() . '/offer.html#' . $token;
  $lang = rcLang($c);
  $msg = rcSend(candidateRow((int) $c['id']), 'offer', ['link' => $link, 'expires' => rcDate($exp, $lang)], (int) $u['id'], $link);
  return ['letter' => rcLetterOut(one('SELECT * FROM offer_letters WHERE id = ?', [$lid])), 'link' => $link, 'message' => $msg];
}
function a_offerWithdraw(): array {
  $u = requireUser(); need(isHR($u));
  $l = one('SELECT * FROM offer_letters WHERE id = ?', [(int) arg('id')]); if (!$l) fail('not_found', 404);
  need($l['status'] === 'sent', 'wrong_status', 409);
  update('offer_letters', (int) $l['id'], ['status' => 'withdrawn', 'withdrawn_at' => now(), 'withdrawn_by' => $u['id']]);
  rcNote((int) $l['candidate_id'], 'offer', 'withdrawn', (int) $u['id']);
  audit('offer_withdrawn', 'CAND-' . $l['candidate_id'], ['letter' => (int) $l['id']]);
  return [];
}
/** The letter as sent, or the frozen copy that was accepted: for printing (HR, the CEO and the hiring manager). */
function a_offerLetter(): array {
  $u = requireUser();
  $l = one('SELECT * FROM offer_letters WHERE id = ?', [(int) arg('id')]); if (!$l) fail('not_found', 404);
  $c = candidateRow((int) $l['candidate_id']); need(canSeeOpening($u, openingRow((int) $c['opening_id'])));
  return ['letter' => rcLetterOut($l), 'html' => $l['frozen_html'] ?: $l['html'], 'frozen' => (bool) $l['frozen_html'], 'frozen_hash' => $l['frozen_hash'], 'candidate' => ['id' => (int) $c['id'], 'name' => $c['name'], 'name_ar' => $c['name_ar']]];
}
/** Find the letter from the candidate's key. A wrong key counts against the IP. */
function rcLetterByToken(): array {
  $tok = str('token', 80);
  $l = preg_match('/^[A-Za-z0-9_-]{20,80}$/', $tok) ? one('SELECT * FROM offer_letters WHERE token_hash = ?', [hash('sha256', $tok)]) : null;
  if (!$l) { if (throttleHit('offer_' . clientIp(), 30, 3600)) fail('too_many', 429); fail('not_found', 404); }
  return $l;
}
function rcPublicLetter(array $l): array {
  $c = candidateRow((int) $l['candidate_id']); $co = setting('company') ?: [];
  $st = rcLetterStatus($l);
  return ['status' => $st, 'expires_on' => $l['expires_on'], 'lang' => rcLang($c), 'first_name' => explode(' ', rcCandName($c, rcLang($c)))[0],
    'company' => ['name' => $co['name'] ?? 'Shiply', 'name_ar' => $co['name_ar'] ?? 'شيبلي'],
    'html' => in_array($st, ['sent', 'accepted'], true) ? ($l['frozen_html'] ?: $l['html']) : null, 'accepted_at' => $l['accepted_at'], 'signature' => $l['signature']];
}
/** POST, no sign in: the candidate opens their letter with the key from the link. */
function a_offerView(): array {
  $l = rcLetterByToken();
  if (!$l['viewed_at'] && $l['status'] === 'sent') { update('offer_letters', (int) $l['id'], ['viewed_at' => now()]); rcNote((int) $l['candidate_id'], 'offer', 'viewed', null); }
  return rcPublicLetter($l);
}
/** POST, no sign in: accept (full name typed as the signature) or decline (an optional reason). */
function a_offerAnswer(): array {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('post_required', 405);
  $l = rcLetterByToken(); $st = rcLetterStatus($l);
  if ($st !== 'sent') fail($st === 'expired' ? 'offer_expired' : 'offer_closed', 409);
  $c = candidateRow((int) $l['candidate_id']); $o = openingRow((int) $c['opening_id']);
  $act = str('act', 10); $ip = clientIp();
  if ($act === 'accept') {
    $sig = trim((string) arg('signature', '')); if (mb_strlen($sig) > 150) fail('too_long');
    if (mb_strlen($sig) < 3 || !preg_match('/\p{L}/u', $sig)) fail('missing_signature');
    $ua = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300); $at = now();
    $e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $frozen = $l['html'] . '<div class="accept-record" dir="auto"><h3>قبول العرض / Offer accepted</h3><table class="kv">'
      . '<tr><th>الاسم كتوقيع / Name typed as signature</th><td>' . $e($sig) . '</td></tr><tr><th>الوقت / Time</th><td>' . $e($at) . ' (Africa/Cairo)</td></tr>'
      . '<tr><th>IP</th><td>' . $e($ip) . '</td></tr><tr><th>الجهاز / Device</th><td>' . $e($ua) . '</td></tr></table></div>';
    update('offer_letters', (int) $l['id'], ['status' => 'accepted', 'accepted_at' => $at, 'accept_ip' => $ip, 'accept_ua' => $ua, 'signature' => $sig, 'frozen_html' => $frozen, 'frozen_hash' => hash('sha256', $frozen)]);
    $of = json_decode((string) $c['offer'], true) ?: []; $of['accepted_at'] = $at; $of['accepted_online'] = (int) $l['id'];
    update('candidates', (int) $c['id'], ['offer' => json_encode($of, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    rcNote((int) $c['id'], 'offer', 'accepted', null);
    audit('offer_accepted', 'CAND-' . $c['id'], ['letter' => (int) $l['id'], 'ip' => $ip, 'signature' => $sig]);
    foreach (array_unique(array_merge(hrIds(), [(int) $o['hiring_manager_id']])) as $w) if ($w)
      notify((int) $w, tx('Offer accepted: ' . $c['name'], 'العرض اتقبل: ' . rcCandName($c, 'ar')), tx($o['title'] . ' · signed as ' . $sig, rcJobTitle($o, 'ar') . ' · وقع باسم ' . $sig), '#/hiring/c/' . $c['id']);
  } elseif ($act === 'decline') {
    $why = trim((string) arg('reason', '')); if (mb_strlen($why) > 500) fail('too_long');
    update('offer_letters', (int) $l['id'], ['status' => 'declined', 'declined_at' => now(), 'decline_reason' => $why ?: null]);
    $of = json_decode((string) $c['offer'], true) ?: []; $of['declined_at'] = now();
    update('candidates', (int) $c['id'], ['offer' => json_encode($of, JSON_UNESCAPED_UNICODE), 'stage' => 'rejected', 'rejected_at' => now(), 'reject_reason' => mb_substr('Declined the offer' . ($why !== '' ? ': ' . $why : ''), 0, 300), 'updated_at' => now()]);
    rcNote((int) $c['id'], 'offer', 'declined' . ($why !== '' ? ':' . $why : ''), null);
    audit('offer_declined', 'CAND-' . $c['id'], ['letter' => (int) $l['id'], 'reason' => $why]);
    foreach (array_unique(array_merge(hrIds(), [(int) $o['hiring_manager_id']])) as $w) if ($w)
      notify((int) $w, tx('Offer declined: ' . $c['name'], 'العرض اترفض: ' . rcCandName($c, 'ar')), tx($o['title'] . ($why !== '' ? ' · ' . $why : ''), rcJobTitle($o, 'ar') . ($why !== '' ? ' · ' . $why : '')), '#/hiring/c/' . $c['id']);
  } else fail('bad_decision');
  return rcPublicLetter(one('SELECT * FROM offer_letters WHERE id = ?', [$l['id']]));
}
/** After convert: the accepted letter goes into the new employee's documents (verified, with the acceptance record). */
function rcLetterToDocuments(array $c, int $empId, int $by): ?int {
  $l = one("SELECT * FROM offer_letters WHERE candidate_id = ? AND status = 'accepted' ORDER BY id DESC LIMIT 1", [$c['id']]);
  if (!$l || $l['document_id']) return null;
  $did = insert('documents', ['number' => nextDocNumber('OFR'), 'revision' => 1, 'tkey' => 'offer_letter', 'title' => 'Offer letter, accepted online', 'employee_id' => $empId,
    'body' => $l['frozen_html'], 'status' => 'verified', 'issued_by' => $l['sent_by'] ?: $by, 'issued_at' => $l['sent_at'], 'verified_at' => $l['accepted_at'],
    'meta' => json_encode(['offer_letter' => (int) $l['id'], 'signature' => $l['signature'], 'ip' => $l['accept_ip'], 'sha256' => $l['frozen_hash']], JSON_UNESCAPED_UNICODE)]);
  update('offer_letters', (int) $l['id'], ['document_id' => $did]);
  return $did;
}
/** What the candidate page adds: interviews, letters, messages and who can be picked as an interviewer. */
function rcCandidateExtras(array $u, array $c): array {
  return ['interviews' => array_map('rcInterviewOut', all('SELECT * FROM interviews WHERE candidate_id = ? ORDER BY starts_at DESC', [$c['id']])),
    'letters' => array_map('rcLetterOut', all('SELECT * FROM offer_letters WHERE candidate_id = ? ORDER BY id DESC', [$c['id']])),
    'messages' => array_map(fn($m) => ['id' => (int) $m['id'], 'kind' => $m['kind'], 'status' => $m['status'], 'at' => $m['at'], 'lang' => $m['lang'], 'to_email' => $m['to_email'],
      'whatsapp' => $m['kind'] === 'offer' ? null : rcWaLink($c['phone'], (string) $m['body'])], all('SELECT * FROM candidate_messages WHERE candidate_id = ? ORDER BY id DESC', [$c['id']])),
    'people' => all("SELECT id, code, name, name_ar FROM employees WHERE status != 'left' AND role != 'legal' ORDER BY code"),
    'email_ready' => emailAvailable(), 'wa_number' => rcWaNumber($c['phone'])];
}

/* ================= demo data (invented people only) ================= */
function recruitSeed(): void {
  $id = fn(string $code) => (int) val('SELECT id FROM employees WHERE code = ?', [$code]);
  $hr = $id('S-002'); $ago = fn(string $s) => date('Y-m-d H:i:s', strtotime($s));
  $op = (int) val("SELECT id FROM job_openings WHERE title = 'Customer Support Agent' ORDER BY id LIMIT 1");
  if (!$op) return;
  $mk = function (array $r) use ($op, $hr) { return insert('candidates', $r + ['opening_id' => $op, 'source' => 'careers page', 'created_by' => null, 'updated_at' => now()]); };
  $a = $mk(['name' => 'Rana Samir (demo)', 'name_ar' => 'رنا سمير (تجريبي)', 'phone' => '01000000201', 'email' => 'rana.demo@example.com', 'src_tag' => 'linkedin', 'lang' => 'ar', 'stage' => 'applied',
    'note' => 'I worked two years in a call centre (demo).', 'created_at' => $ago('-2 days')]);
  $b = $mk(['name' => 'Hany Gamal (demo)', 'name_ar' => 'هاني جمال (تجريبي)', 'phone' => '01000000202', 'email' => 'hany.demo@example.com', 'src_tag' => 'facebook', 'lang' => 'en', 'stage' => 'interview', 'created_at' => $ago('-6 days')]);
  $c = $mk(['name' => 'Salwa Fathy (demo)', 'name_ar' => 'سلوى فتحي (تجريبي)', 'phone' => '01000000203', 'email' => 'salwa.demo@example.com', 'src_tag' => null, 'source' => 'referral', 'lang' => 'ar', 'stage' => 'offer', 'created_at' => $ago('-12 days')]);
  $d = $mk(['name' => 'Waleed Nasser (demo)', 'name_ar' => 'وليد ناصر (تجريبي)', 'phone' => '01000000204', 'email' => 'waleed.demo@example.com', 'src_tag' => 'linkedin', 'lang' => 'en', 'stage' => 'rejected',
    'reject_reason' => 'Looking for night shifts only (demo)', 'rejected_at' => $ago('-3 days'), 'created_at' => $ago('-9 days')]);
  foreach ([[$a, 'applied', '-2 days'], [$b, 'interview', '-4 days'], [$c, 'offer', '-2 days'], [$d, 'rejected: Looking for night shifts only (demo)', '-3 days']] as [$cid, $body, $when])
    insert('candidate_notes', ['candidate_id' => $cid, 'kind' => 'stage', 'body' => $body, 'author_id' => $hr, 'at' => $ago($when)]);
  $iv = function (int $cid, string $at, array $codes, string $status = 'scheduled') use ($hr) {
    $i = insert('interviews', ['candidate_id' => $cid, 'starts_at' => $at, 'minutes' => 45, 'place' => 'HQ, Nasr City, meeting room 2 (demo)', 'status' => $status, 'created_by' => $hr, 'created_at' => now(), 'updated_at' => now()]);
    foreach ($codes as $p) insert('interview_people', ['interview_id' => $i, 'employee_id' => $p]);
    return $i;
  };
  $iv($b, date('Y-m-d', strtotime('+1 day')) . ' 11:00', [$hr, $id('S-008')]);
  $past = $iv($c, date('Y-m-d', strtotime('-5 days')) . ' 12:00', [$hr]);
  insert('candidate_notes', ['candidate_id' => $c, 'kind' => 'interview', 'body' => 'Calm and kind on the phone with an angry customer role play (demo).', 'score' => 4, 'author_id' => $hr, 'at' => $ago('-5 days'), 'interview_id' => $past]);
  $pastD = $iv($d, date('Y-m-d', strtotime('-6 days')) . ' 10:00', [$hr]);
  insert('candidate_notes', ['candidate_id' => $d, 'kind' => 'interview', 'body' => 'Good skills, but only free at night (demo).', 'score' => 3, 'author_id' => $hr, 'at' => $ago('-6 days'), 'interview_id' => $pastD]);
  // one offer already sent (its link key is random and thrown away: the demo letter can only be resent)
  $of = ['title' => 'Customer Support Agent', 'job_key' => 'qc_agent', 'department_id' => (int) val('SELECT department_id FROM job_openings WHERE id = ?', [$op]), 'start_date' => date('Y-m-d', strtotime('+14 days')),
    'basic' => 9000, 'allowances' => 1500, 'probation_months' => 3, 'contract_end' => null, 'notes' => '', 'sent_at' => $ago('-2 days'), 'by' => $hr, 'letter_sent_at' => $ago('-2 days')];
  update('candidates', $c, ['offer' => json_encode($of, JSON_UNESCAPED_UNICODE)]);
  $cand = candidateRow($c); $o = openingRow($op); $exp = date('Y-m-d', strtotime('+5 days'));
  $r = rcOfferHtml($cand, $o, $of, $exp);
  insert('offer_letters', ['candidate_id' => $c, 'token_hash' => hash('sha256', bin2hex(random_bytes(16))), 'status' => 'sent', 'html' => $r['html'], 'terms' => json_encode($of, JSON_UNESCAPED_UNICODE),
    'template_version_id' => $r['version_id'], 'draft_text' => $r['draft'] ? 1 : 0, 'expires_on' => $exp, 'sent_by' => $hr, 'sent_at' => $ago('-2 days')]);
  insert('candidate_notes', ['candidate_id' => $c, 'kind' => 'offer', 'body' => 'sent:' . $exp, 'author_id' => $hr, 'at' => $ago('-2 days')]);
  foreach ([[$a, 'received', 'logged'], [$b, 'interview', 'logged'], [$c, 'offer', 'logged']] as [$cid, $k, $st]) {
    $x = candidateRow($cid); $lang = rcLang($x);
    $text = rcMessageText($k, $lang, rcVars($x, $o) + ['date' => rcDate(date('Y-m-d', strtotime('+1 day')), $lang), 'time' => rcTime('11:00', $lang), 'place' => 'HQ, Nasr City (demo)', 'link' => $lang === 'ar' ? '[اللينك اتبعت]' : '[link sent]', 'expires' => rcDate($exp, $lang)]);
    insert('candidate_messages', ['candidate_id' => $cid, 'kind' => $k, 'lang' => $lang, 'subject' => rcSubject($k, $lang, rcJobTitle($o, $lang)), 'body' => $text, 'to_email' => $x['email'], 'status' => $st, 'by_id' => $k === 'received' ? null : $hr, 'at' => now()]);
    insert('candidate_notes', ['candidate_id' => $cid, 'kind' => 'message', 'body' => $k . ':' . $st, 'author_id' => $k === 'received' ? null : $hr, 'at' => now()]);
  }
}
