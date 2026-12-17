<?php
// People of Shiply: the first days of a real company. The setup account (ADMIN) that an empty server makes,
// the "Getting started" list on the home page of the CEO and HR, and the welcome message that hands a new
// person their activation code (copy, print, Slack or email).
declare(strict_types=1);

/* ---------- the setup account ---------- */
/** The ADMIN account an empty server makes on its first visit; its only job is to add the CEO. 0 when there is none. */
function setupAccountId(): int { return (int) (setting('setup_account') ?: 0); }
function isSetupAccount(array $u): bool { $id = setupAccountId(); return $id > 0 && (int) $u['id'] === $id; }
/** Once the CEO has signed in, the setup account has done its job: it is closed so no shared login stays open. */
function closeSetupAccount(array $ceo): void {
  $id = setupAccountId(); if (!$id) return;
  $a = one('SELECT * FROM employees WHERE id = ?', [$id]);
  if (!$a || $a['status'] === 'left') return;
  update('employees', $id, ['status' => 'left', 'left_at' => today(), 'pin_hash' => null, 'activation_code' => null, 'activation_at' => null]);
  q('DELETE FROM checklists WHERE employee_id = ?', [$id]);
  audit('setup_account_closed', (string) $a['code']);
  @unlink(POS_ROOT . '/data/FIRST_LOGIN.txt');
  notify((int) $ceo['id'], tx('Welcome, the system is yours now', 'أهلا بيك، النظام بقى بتاعك'),
    tx('The ADMIN setup account closed by itself now that you are in. Your home page shows the steps to get the company ready.',
       'حساب الإعداد ADMIN اتقفل لوحده بعد ما دخلت. الصفحة الرئيسية بتوريك الخطوات علشان الشركة تبقى جاهزة.'), '#/home');
}

/* ---------- getting started ---------- */
/** Each step ticks itself from real data. Steps whose data comes filled in (work patterns, leave rules, holidays,
    approval chains, roles, company details) are done when someone with the right presses "Looks right". */
function setupSteps(array $u): array {
  $checked = setting('setup_checked') ?: [];
  $live = "status != 'left'";
  $setupId = setupAccountId();
  $n = fn(string $sql, array $p = []) => (int) val($sql, $p);
  $ceo = hasRole($u, 'ceo');
  if (isSetupAccount($u)) {
    $c = one("SELECT * FROM employees WHERE role = 'ceo' ORDER BY id LIMIT 1");
    return [
      ['key' => 'add_ceo', 'title' => tx('Add the CEO', 'ضيف المدير التنفيذي'), 'link' => '#/people/new_ceo', 'done' => (bool) $c, 'review' => false,
        'help' => tx('Press New employee, choose the role CEO and save. You get the CEO\'s employee code and activation code: hand them over in person.',
                     'دوس موظف جديد، اختار الدور "المدير التنفيذي" واحفظ. هيظهرلك كود الموظف وكود التفعيل: سلمهم للمدير التنفيذي بإيدك.')],
      ['key' => 'ceo_in', 'title' => tx('The CEO signs in for the first time', 'المدير التنفيذي يدخل أول مرة'), 'link' => $c ? '#/people/' . $c['id'] : '#/people', 'done' => $c && !empty($c['pin_hash']), 'review' => false,
        'help' => tx('When the CEO chooses a password, this setup account closes by itself and the CEO takes it from there.',
                     'أول ما المدير التنفيذي يختار رقمه السري، حساب الإعداد ده بيتقفل لوحده والمدير التنفيذي بيكمل.')],
    ];
  }
  $people = $n("SELECT COUNT(*) FROM employees WHERE $live AND role NOT IN ('ceo','hr','finance','admin')" . ($setupId ? " AND id != $setupId" : ''));
  $waiting = $n("SELECT COUNT(*) FROM employees WHERE $live AND (pin_hash IS NULL OR pin_hash = '')" . ($setupId ? " AND id != $setupId" : ''));
  $review = fn(string $k) => isset($checked[$k]);
  $steps = [
    ['company', tx('Check the company details', 'راجع بيانات الشركة'), '#/settings/company', $review('company'), true, 'settings.manage',
      tx('The legal name and address go on every contract and letter.', 'الاسم القانوني والعنوان بيطلعوا على كل عقد وخطاب.')],
    ['sites', tx('Add your offices and hubs', 'ضيف المكاتب والهبات'), '#/sites', $n('SELECT COUNT(*) FROM sites WHERE active = 1') > 0, false, 'sites.manage',
      tx('People check in within the circle of a site. Stand at the place and use your location, or paste it from the map.', 'الزملاء بيسجلوا حضور جوه دايرة الموقع. اقف في المكان واستخدم موقعك، أو انسخه من الخريطة.')],
    ['departments', tx('Add the departments', 'ضيف الإدارات'), '#/people/departments', $n('SELECT COUNT(*) FROM departments') > 0, false, 'people.edit',
      tx('Operations, Sales, Finance and so on. Each person belongs to one.', 'العمليات والمبيعات والمالية وهكذا. كل زميل بيتبع إدارة.')],
    ['patterns', tx('Check the work patterns and rest days', 'راجع أنظمة العمل وأيام الراحة'), '#/settings/patterns', $review('patterns'), true, 'settings.manage',
      tx('Working hours and days for ground, office and flexible staff.', 'ساعات وأيام الشغل للميداني والمكتب والمرن.')],
    ['leave', tx('Check the leave rules', 'راجع قواعد الإجازات'), '#/settings/leave', $review('leave'), true, 'settings.manage',
      tx('Annual, casual and sick leave, filled in from Egyptian labour law.', 'السنوية والعارضة والمرضي، مكتوبة حسب قانون العمل المصري.')],
    ['holidays', tx('Check the public holidays', 'راجع الإجازات الرسمية'), '#/settings/holidays', $review('holidays'), true, 'settings.manage',
      tx('Dates of the Islamic holidays are expected dates: correct them when they are announced.', 'مواعيد الأعياد الإسلامية متوقعة: عدلها لما تتعلن.')],
    ['approvals', tx('Check who approves what', 'راجع مين بيوافق على إيه'), '#/settings/approvals', $review('approvals'), true, 'ceo',
      tx('The approval chain for each kind of request. Only the CEO changes it.', 'مسار الموافقة لكل نوع طلب. المدير التنفيذي بس اللي بيغيره.')],
    ['roles', tx('Check the roles and what each can do', 'راجع الأدوار وصلاحيات كل دور'), '#/roles', $review('roles'), true, 'ceo',
      tx('Who sees pay, who adds people, who publishes policies.', 'مين بيشوف المرتبات، ومين بيضيف زملاء، ومين بينشر السياسات.')],
    ['hr', tx('Add your HR person', 'ضيف مسؤول الموارد البشرية'), '#/people/new_hr', $n("SELECT COUNT(*) FROM employees WHERE $live AND role = 'hr'") > 0, false, 'ceo',
      tx('HR adds the team, issues contracts and checks papers. Only the CEO gives the HR role.', 'الموارد البشرية بتضيف الفريق وبتطلع العقود وبتراجع الورق. المدير التنفيذي بس اللي بيدي الدور ده.')],
    ['finance', tx('Add your finance person', 'ضيف مسؤول المالية'), '#/people/new_finance', $n("SELECT COUNT(*) FROM employees WHERE $live AND role = 'finance'") > 0, false, 'ceo',
      tx('Finance prepares the monthly payroll and you approve it. Without finance there is no payroll.', 'المالية بتجهز مرتبات الشهر وانت بتوافق عليها. من غير المالية مفيش مرتبات.')],
    ['golive', tx('Choose the day attendance starts counting', 'اختار يوم بداية احتساب الحضور'), '#/settings/attendance', !empty(setting('attendance')['go_live']), false, 'ceo',
      tx('Before this day nobody is marked late or absent, so people can practise checking in.', 'قبل اليوم ده محدش بيتحسب عليه تأخير أو غياب، فالكل يقدر يجرب تسجيل الحضور.')],
    ['policies', can($u, 'policies.publish') ? tx('Publish your first policies', 'انشر أول سياسات') : tx('Write the first policies and send them to the CEO', 'اكتب أول سياسات وابعتها للمدير التنفيذي'), '#/policies', $n("SELECT COUNT(*) FROM policies WHERE status = 'published'") > 0, false, 'policies.manage',
      tx('HR writes them from the placeholders and sends them to you; nothing reaches staff before you publish it.', 'الموارد البشرية بتكتبها من القوالب وبتبعتهالك؛ ومفيش حاجة بتوصل للزملاء قبل ما تنشرها.')],
    ['guides', tx('Publish the guides in Help and resources', 'انشر الأدلة في دليلك في شيبلي'), '#/hub/manage', $n("SELECT COUNT(*) FROM hub_articles WHERE status = 'published'") > 0, false, 'policies.publish',
      tx('Ready made guides on using the app (check in, leave, payslips) wait as drafts: read them and publish the ones you agree with.', 'أدلة جاهزة عن استخدام التطبيق (الحضور والإجازة وقسيمة المرتب) مستنية كمسودة: اقراها وانشر اللي توافق عليه.')],
    // every new person comes through hiring; the people who already work here are loaded once, while the CEO keeps a window open
    ['window', tx('Open the window for loading existing staff', 'افتح فترة إدخال الموظفين الحاليين'), '#/settings/loading', $people > 0 || (function_exists('loadingWindow') && loadingWindow()['ever']), false, 'ceo',
      tx('Choose until when HR may enter the people who already work here. After that date nobody is added without a job opening, except by the CEO.', 'اختار لحد إمتى الموارد البشرية تقدر تدخل الناس اللي شغالين فعلا. بعد التاريخ ده محدش بيتضاف من غير وظيفة مفتوحة، إلا بإيد المدير التنفيذي.')],
    ['people', tx('Import your existing staff', 'دخل الموظفين الحاليين'), '#/import', $people > 0, false, 'people.edit',
      tx('Many at once from an Excel or CSV file, or one by one from People, while the loading window is open.', 'كتير مرة واحدة من ملف Excel أو CSV، أو واحد واحد من صفحة الموظفين، طول ما فترة الإدخال مفتوحة.')],
    ['hire', tx('Hire new people through job openings', 'عين الناس الجديدة من خلال وظيفة مفتوحة'), '#/hiring', $n('SELECT COUNT(*) FROM job_openings') > 0, false, 'people.edit',
      tx('Open a job, add candidates, send the offer, and once it is accepted create the employee from the candidate.', 'افتح وظيفة، ضيف المرشحين، ابعت العرض، ولما يتقبل اعمل الموظف من المرشح.')],
    ['welcome', $waiting ? tx("Hand out the activation codes ($waiting not signed in yet)", "سلم أكواد التفعيل (لسه $waiting مدخلوش)") : tx('Hand out the activation codes', 'سلم أكواد التفعيل'), '#/people/waiting', $people > 0 && $waiting === 0, false, 'people.edit',
      tx('Each person gets a welcome message with their codes: print it, copy it to WhatsApp, or send it by Slack or email.', 'كل زميل بياخد رسالة ترحيب فيها أكواده: اطبعها، أو انسخها للواتساب، أو ابعتها على سلاك أو الإيميل.')],
  ];
  $out = [];
  foreach ($steps as [$key, $title, $link, $done, $isReview, $who, $help]) {
    $mine = $who === 'ceo' ? $ceo : can($u, $who);
    if (!$mine && !$ceo && $key !== 'window') continue; // HR sees the steps it can do (and the CEO's loading window it waits for); the CEO sees them all
    $out[] = ['key' => $key, 'title' => $title, 'link' => $link, 'done' => (bool) $done, 'review' => $isReview && $mine, 'help' => $help,
      'ceo_only' => $who === 'ceo', 'checked_by' => $checked[$key]['by'] ?? null];
  }
  return $out;
}
function a_setup(): array {
  $u = requireUser();
  if (!isSetupAccount($u) && !hasRole($u, 'ceo', 'hr')) return ['steps' => [], 'show' => false];
  $steps = setupSteps($u);
  $dismissed = in_array((int) $u['id'], array_map('intval', setting('setup_dismissed') ?: []), true);
  $left = count(array_filter($steps, fn($s) => !$s['done']));
  return ['steps' => $steps, 'show' => $steps && $left > 0 && !$dismissed, 'left' => $left, 'setup_account' => isSetupAccount($u)];
}
/** "Looks right" on a step that comes filled in, or hide the whole list for yourself. */
function a_setupMark(): array {
  $u = requireUser(); need(isSetupAccount($u) || hasRole($u, 'ceo', 'hr'));
  if (arg('dismiss')) {
    $d = array_map('intval', setting('setup_dismissed') ?: []); $d[] = (int) $u['id'];
    setSetting('setup_dismissed', array_values(array_unique($d)));
    return [];
  }
  $key = str('key', 30);
  $step = null; foreach (setupSteps($u) as $s) if ($s['key'] === $key) $step = $s;
  if (!$step || !$step['review']) fail('not_allowed', 403);
  $c = setting('setup_checked') ?: [];
  $c[$key] = ['by' => (int) $u['id'], 'at' => now()];
  setSetting('setup_checked', $c);
  audit('setup_step_checked', $key);
  return [];
}

/* ---------- the welcome message for a new person ---------- */
function welcomeText(array $e, string $code, string $lang): string {
  $url = rtrim((string) cfg('app_url', ''), '/');
  $first = explode(' ', trim((string) ($lang === 'ar' ? ($e['name_ar'] ?: $e['name']) : ($e['name'] ?: $e['name_ar']))))[0];
  return $lang === 'ar'
    ? "أهلا بيك في شيبلي يا $first! إحنا مبسوطين إنك معانا.\n\nافتح People of Shiply" . ($url ? " من هنا: $url" : '') . "\nكود الموظف: {$e['code']}\nكود التفعيل: $code\n\nاكتب الكودين وبعدها اختار رقم سري محدش يعرفه غيرك. كود التفعيل شغال 7 أيام. لو احتجت أي حاجة كلم الموارد البشرية."
    : "Welcome to Shiply, $first! We are so glad you are here.\n\nOpen People of Shiply" . ($url ? " here: $url" : '') . "\nEmployee code: {$e['code']}\nActivation code: $code\n\nType both codes, then choose a password only you know. The activation code works for 7 days. If you need anything, HR is here for you.";
}
/** Where the welcome email goes: the person's own (personal) email, which they can read before day one; the work email only when there is no personal one. */
function welcomeTo(array $e): string { return (string) ($e['personal_email'] ?: $e['email'] ?: ''); }
function maskEmail(string $a): string { $at = strrpos($a, '@'); return $at === false ? '' : mb_substr($a, 0, min(2, $at)) . '•••' . substr($a, $at); }
/** The welcome email: the two codes and the steps to move forward, in the person's language first and the other one after. Never a password. */
function welcomeEmailText(array $e, string $code): array {
  $url = rtrim((string) cfg('app_url', ''), '/');
  $m = $e['manager_id'] ? one('SELECT name, name_ar FROM employees WHERE id = ?', [$e['manager_id']]) : null;
  $papers = function_exists('papersOf') ? array_values(array_filter(papersOf($e), fn($p) => in_array($p['scan'], ['missing', 'rejected'], true))) : [];
  $mail = ($e['mail_status'] ?? '') === 'active' && $e['email'] ? (string) $e['email'] : '';
  $day = (string) ($e['hire_date'] ?? ''); $at = (string) ($e['shift_start'] ?? '');
  $checks = (int) ($e['track_attendance'] ?? 1);
  $en = function () use ($e, $code, $url, $m, $papers, $mail, $day, $at, $checks): string {
    $first = explode(' ', trim((string) ($e['name'] ?: $e['name_ar'])))[0]; $n = 0; $t = [];
    $t[] = "Welcome to Shiply, $first! We are so glad you are joining us. Here is everything you need for a smooth start.";
    $t[] = (++$n) . ". Sign in to People of Shiply, our HR app" . ($url ? ": $url" : '') . "\n   Employee code: {$e['code']}\n   Activation code: $code (works for 7 days)\n   Type both codes, then choose a password only you know. On your phone you can add it to your home screen.";
    if ($day) $t[] = (++$n) . ". Your first day: " . date('l j F Y', strtotime($day)) . ($at ? ", starting at $at" : '') . '.' . ($m ? ' Your line manager is ' . ($m['name'] ?: $m['name_ar']) . ', who is looking forward to meeting you.' : '') . ($checks ? ' When you arrive, check in from the app.' : '');
    if ($papers) $t[] = (++$n) . ". Your papers: upload a clear photo of each in the app (My papers), and bring the originals on your first day:\n" . implode("\n", array_map(fn($p) => '   * ' . $p['label'], $papers));
    $t[] = (++$n) . ". Your contract: HR sends it to My documents in the app. Read it, sign it and hand it in.";
    $t[] = (++$n) . ". In the app, add your mobile number and someone we can call in an emergency, and read the policies that apply to you.";
    if ($mail) $t[] = (++$n) . ". Your work email is $mail. HR gives you its first password in person; you choose your own at the first sign in.";
    $t[] = "If anything is unclear, just reply to this email or call HR. See you soon!\nThe Shiply team";
    return implode("\n\n", $t);
  };
  $ar = function () use ($e, $code, $url, $m, $papers, $mail, $day, $at, $checks): string {
    $first = explode(' ', trim((string) ($e['name_ar'] ?: $e['name'])))[0]; $n = 0; $t = [];
    $t[] = "أهلا بيك في شيبلي يا $first! إحنا مبسوطين جدا إنك هتبقى معانا. دي كل حاجة محتاجها علشان تبدأ بسهولة.";
    $t[] = (++$n) . ". ادخل على People of Shiply، تطبيق الموارد البشرية" . ($url ? ": $url" : '') . "\n   كود الموظف: {$e['code']}\n   كود التفعيل: $code (شغال 7 أيام)\n   اكتب الكودين وبعدها اختار رقم سري محدش يعرفه غيرك. تقدر تضيفه على شاشة موبايلك الرئيسية.";
    if ($day) $t[] = (++$n) . ". أول يوم شغل: " . date('j/n/Y', strtotime($day)) . ($at ? "، الساعة $at" : '') . '.' . ($m ? ' مديرك المباشر ' . ($m['name_ar'] ?: $m['name']) . ' ومستنيك.' : '') . ($checks ? ' أول ما توصل سجل حضورك من التطبيق.' : '');
    if ($papers) $t[] = (++$n) . ". ورقك: ارفع صورة واضحة لكل ورقة من التطبيق (ورقي)، وهات الأصل معاك أول يوم:\n" . implode("\n", array_map(fn($p) => '   * ' . $p['label_ar'], $papers));
    $t[] = (++$n) . ". عقدك: الموارد البشرية هتبعته في مستنداتي على التطبيق. اقراه وامضيه وسلمه.";
    $t[] = (++$n) . ". على التطبيق، ضيف رقم موبايلك ورقم حد نكلمه في الطوارئ، واقرا السياسات اللي تخصك.";
    if ($mail) $t[] = (++$n) . ". إيميل الشغل بتاعك $mail. الموارد البشرية هتديك أول رقم سري بإيدها، وانت تختار رقمك أول ما تدخل.";
    $t[] = "لو أي حاجة مش واضحة، رد على الإيميل ده أو كلم الموارد البشرية. نشوفك قريب!\nفريق شيبلي";
    return implode("\n\n", $t);
  };
  $arFirst = ($e['lang'] ?? '') === 'ar';
  return ['subject' => $arFirst ? 'أهلا بيك في شيبلي: أول خطوات · Welcome to Shiply: your first steps' : 'Welcome to Shiply: your first steps · أهلا بيك في شيبلي: أول خطوات',
    'text' => $arFirst ? $ar() . "\n\n――――――――――\n\n" . $en() : $en() . "\n\n――――――――――\n\n" . $ar()];
}
function mailReady(): bool { return (bool) (cfg('mail_log') || cfg('mail_from') || (is_array(cfg('smtp')) && !empty(cfg('smtp')['host']))); }
function slackReady(): bool { return (bool) (cfg('slack_token') && (setting('slack')['enabled'] ?? false)); }
/** Send the welcome message with the activation code to the person's own Slack or email. Only for someone who has
    not signed in yet (their code is still the one HR handed out); a working account gets a new code another way. */
function a_welcomeSend(): array {
  $u = requireUser(); need(can($u, 'people.edit'));
  $via = str('via', 10); if (!in_array($via, ['slack', 'email'], true)) fail('bad_request');
  $sent = []; $skipped = [];
  foreach (array_slice(array_map('intval', (array) arg('ids', [])), 0, 300) as $id) {
    $e = one('SELECT * FROM employees WHERE id = ?', [$id]);
    if (!$e || $e['status'] === 'left' || !empty($e['pin_hash']) || !$e['activation_code'] || activationExpired($e)) { $skipped[] = $id; continue; }
    if (in_array($e['role'], ['ceo', 'hr', 'finance', 'admin'], true) && $u['role'] !== 'ceo' && !isSetupAccount($u)) { $skipped[] = $id; continue; }
    $lang = ($e['lang'] ?? '') === 'ar' ? 'ar' : 'en';
    $ok = false;
    if ($via === 'email' && mailReady() && welcomeTo($e) !== '') {
      $w = welcomeEmailText($e, (string) $e['activation_code']);
      try { $ok = sendMail(welcomeTo($e), $w['subject'], $w['text']); } catch (Throwable $ex) { $ok = false; error_log('[pos welcome mail] ' . $ex->getMessage()); }
      if ($ok) $to = maskEmail(welcomeTo($e));
    } elseif ($via === 'slack' && slackReady()) {
      $r = slackDM($id, tx('Welcome to Shiply', 'أهلا بيك في شيبلي'), welcomeText($e, (string) $e['activation_code'], $lang), '');
      $ok = !empty($r['ok']);
    }
    if ($ok) { $sent[] = $id; audit('welcome_sent', (string) $e['code'], $via); } else $skipped[] = $id;
  }
  return ['sent' => count($sent), 'skipped' => count($skipped)] + (count($sent) === 1 && isset($to) ? ['to' => $to] : []);
}
/** What the welcome window may offer: Slack, email and the address of the app. */
function a_welcomeInfo(): array {
  $u = requireUser(); need(can($u, 'people.edit'));
  $e = arg('id') ? one('SELECT * FROM employees WHERE id = ?', [(int) arg('id')]) : null;
  return ['slack' => slackReady(), 'email' => mailReady(), 'app_url' => rtrim((string) cfg('app_url', ''), '/')]
    + ($e ? ['mail_to' => welcomeTo($e) !== '' ? maskEmail(welcomeTo($e)) : null, 'mail_personal' => (string) $e['personal_email'] !== ''] : []);
}

/* ---------- a warm first week for a new person ---------- */
/** The first things a new joiner does, each ticking itself from real data. Shown on their home for their first 30 days. */
function a_firstWeek(): array {
  $u = requireUser();
  if (hasRole($u, 'ceo') || isSetupAccount($u) || !$u['hire_date'] || $u['hire_date'] < date('Y-m-d', strtotime('-30 days'))) return ['show' => false];
  $id = (int) $u['id'];
  $steps = [['key' => 'password', 'title' => tx('Choose your own password', 'اختار رقمك السري'), 'link' => '#/me', 'done' => true]];
  if (function_exists('papersOf')) {
    $missing = count(array_filter(papersOf($u), fn($p) => in_array($p['scan'], ['missing', 'rejected'], true)));
    $steps[] = ['key' => 'papers', 'title' => $missing ? tx("Upload your papers ($missing to go)", "ارفع ورقك (فاضل $missing)") : tx('Upload your papers', 'ارفع ورقك'), 'link' => '#/papers', 'done' => $missing === 0];
  }
  if ((int) ($u['track_attendance'] ?? 1)) {
    $g = function_exists('goLive') ? goLive() : null;
    $steps[] = ['key' => 'checkin', 'title' => !$g || $g > today() ? tx('Try checking in (practice days: nothing counts yet)', 'جرب تسجل حضورك (أيام تجربة: لسه مفيش حاجة بتتحسب)') : tx('Check in on your first working day', 'سجل حضورك أول يوم شغل'),
      'link' => '#/attendance', 'done' => (int) val('SELECT COUNT(*) FROM attendance WHERE employee_id = ? AND check_in IS NOT NULL', [$id]) > 0];
  }
  $docs = (int) val('SELECT COUNT(*) FROM documents WHERE employee_id = ?', [$id]);
  $waiting = (int) val("SELECT COUNT(*) FROM documents WHERE employee_id = ? AND status IN ('waiting','rejected')", [$id]);
  $steps[] = ['key' => 'contract', 'title' => $docs ? tx('Sign your contract and hand it in', 'امضي عقدك وسلمه') : tx('Your contract: HR sends it to My documents', 'عقدك: الموارد البشرية هتبعته في مستنداتي'), 'link' => '#/documents', 'done' => $docs > 0 && $waiting === 0];
  if ((int) val("SELECT COUNT(*) FROM policies WHERE status = 'published'") && function_exists('pendingPolicies')) {
    $n = count(pendingPolicies($u));
    $steps[] = ['key' => 'policies', 'title' => $n ? tx("Read the policies for you ($n to go)", "اقرا السياسات اللي تخصك (فاضل $n)") : tx('Read the policies for you', 'اقرا السياسات اللي تخصك'), 'link' => '#/hub/policies', 'done' => $n === 0];
  }
  if (function_exists('emergencyOf')) { // how to reach them and who to call in an emergency
    $hasEm = (int) val('SELECT COUNT(*) FROM emergency_contacts WHERE employee_id = ?', [$id]) > 0;
    $steps[] = ['key' => 'contacts', 'title' => tx('Add your mobile and an emergency contact', 'ضيف موبايلك ورقم حد نكلمه في الطوارئ'), 'link' => '#/me', 'done' => !empty($u['mobile']) && $hasEm];
  }
  if (function_exists('pushReady') && pushReady())
    $steps[] = ['key' => 'alerts', 'title' => tx('Turn on phone alerts', 'شغل تنبيهات التليفون'), 'link' => '#/me', 'done' => (int) val('SELECT COUNT(*) FROM push_subscriptions WHERE employee_id = ?', [$id]) > 0];
  $m = $u['manager_id'] ? one('SELECT id, name, name_ar FROM employees WHERE id = ?', [$u['manager_id']]) : null;
  $left = count(array_filter($steps, fn($s) => !$s['done']));
  return ['show' => $left > 0, 'steps' => $steps, 'manager' => $m ? ['name' => $m['name'], 'name_ar' => $m['name_ar']] : null, 'hire_date' => $u['hire_date']];
}
