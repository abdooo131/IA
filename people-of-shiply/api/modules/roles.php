<?php
// People of Shiply: roles and access. One page that shows, in plain words, what each role can see and do,
// who holds each role, and lets the CEO change it. Some rules are fixed in the code on purpose (four eyes).
declare(strict_types=1);

const PERM_INFO = [
  'people.view'     => ['See everyone\'s employee file', 'يشوف ملف كل الموظفين', 'People'],
  'people.edit'     => ['Add and edit employees', 'يضيف ويعدل الموظفين', 'People'],
  'attendance.all'  => ['See the whole company attendance', 'يشوف حضور الشركة كلها', 'People'],
  'docs.issue'      => ['Issue contracts and letters', 'يطلع العقود والخطابات', 'People'],
  'docs.verify'     => ['Verify signed documents', 'يعتمد المستندات الموقعة', 'People'],
  'policies.manage' => ['Write and edit policies, send them for review', 'يكتب ويعدل السياسات ويبعتها للمراجعة', 'People'],
  'policies.publish' => ['Publish policies and help articles to staff, hide or show them', 'ينشر السياسات ومقالات الدليل للموظفين أو يخفيها', 'People'],
  'hub.edit'        => ['Write help and resources articles (publishing needs the publish right)', 'يكتب مقالات دليلك في شيبلي (النشر محتاج صلاحية النشر)', 'People'],
  'pay.view'        => ['See salaries and payroll', 'يشوف المرتبات وقسائم المرتب', 'Pay'],
  'pay.run'         => ['Prepare the monthly payroll', 'يجهز مرتبات الشهر', 'Pay'],
  'kpi.manage'      => ['Upload KPI numbers and targets', 'يرفع أرقام ومستهدفات مؤشرات الأداء', 'Pay'],
  'crm.use'         => ['Work on own leads', 'يشتغل على عملاءه المحتملين', 'Sales'],
  'crm.all'         => ['See every lead and assign owners', 'يشوف كل العملاء المحتملين ويوزعهم', 'Sales'],
  'deals.use'       => ['Build offers and contracts', 'يعمل عروض وعقود', 'Sales'],
  'deals.all'       => ['See every deal', 'يشوف كل الصفقات', 'Sales'],
  'deals.manage'    => ['Approve prices, verify contracts, hand over clients', 'يوافق على الأسعار ويعتمد العقود ويحول العملاء', 'Sales'],
  'announce'        => ['Post announcements', 'ينشر إعلانات', 'Company'],
  'sites.manage'    => ['Set office and hub locations', 'يحدد أماكن المكاتب والهبات', 'Company'],
  'settings.manage' => ['Change company settings and work rules', 'يغير إعدادات الشركة وقواعد العمل', 'Company'],
  'audit.view'      => ['Read the audit log', 'يقرا سجل العمليات', 'Company'],
  'contracts.view'  => ['See the contracts register and contract files', 'يشوف سجل العقود وملفاتها', 'Contracts'],
  'contracts.manage' => ['Add outside contracts, upload signed scans, edit contract templates', 'يضيف عقود خارجية ويرفع النسخ الموقعة ويعدل قوالب العقود', 'Contracts'],
  'policies.review' => ['Read every policy, drafts included, and comment', 'يقرا كل السياسات حتى المسودات ويعلق عليها', 'Contracts'],
];
const ROLE_INFO = [
  'employee'        => ['Team member', 'زميل', 'Everything about their own work: attendance, requests, pay, documents, policies.', 'كل حاجة تخص شغله: الحضور والطلبات والمرتب والمستندات والسياسات.'],
  'sales'           => ['Sales', 'مبيعات', 'Own leads, offers and contracts, own commission.', 'عملاؤه المحتملين وعروضه وعقوده وعمولته.'],
  'account_manager' => ['Account manager', 'مدير حساب', 'Looks after signed merchants; own leads and deals.', 'بيتابع التجار اللي مضوا، وعملاؤه وصفقاته.'],
  'sales_manager'   => ['Sales manager', 'مدير مبيعات', 'The whole sales team: every lead and deal, price approvals.', 'فريق المبيعات كله: كل العملاء المحتملين والصفقات وموافقات الأسعار.'],
  'hr'              => ['HR', 'الموارد البشرية', 'People files, documents, policies, attendance for everyone.', 'ملفات الزملاء والمستندات والسياسات وحضور الكل.'],
  'finance'         => ['Finance', 'المالية', 'Prepares payroll, sees pay and deals.', 'بيجهز المرتبات وبيشوف المرتبات والصفقات.'],
  'admin'           => ['System admin', 'مسؤول النظام', 'Settings, sites and the audit log. Does not see pay or discipline.', 'الإعدادات والأماكن وسجل العمليات. مبيشوفش المرتبات ولا الجزاءات.'],
  'legal'           => ['Lawyer', 'المحامي', 'Reads every policy (drafts too), the contracts register with every file, and the template library; comments on drafts. Cannot publish, approve, sign, or see pay, attendance, discipline, the CRM or Speak up. Two step sign in is a must.', 'بيقرا كل السياسات (حتى المسودات) وسجل العقود بكل ملفاته ومكتبة القوالب، وبيكتب ملاحظاته على المسودات. مبينشرش ولا بيعتمد ولا بيوقع، ومبيشوفش المرتبات ولا الحضور ولا الجزاءات ولا العملاء المحتملين ولا اتكلم بأمان. الدخول بخطوتين إجباري.'],
  'ceo'             => ['CEO', 'المدير التنفيذي', 'Everything, and the final approvals.', 'كل حاجة، والموافقات النهائية.'],
];
/** Rules written in the code that no setting can turn off. Shown on the page so everyone knows them. */
const FIXED_RULES = [
  ['Nobody approves their own request, document, deal, KPI numbers, targets or pay plan.', 'محدش بيوافق على طلبه أو مستنده أو صفقته أو أرقامه أو مستهدفاته أو خطة مرتبه.'],
  ['Payroll: finance prepares it, the CEO approves it, then payslips are released.', 'المرتبات: المالية بتجهز، المدير التنفيذي بيوافق، وبعدها القسائم بتظهر.'],
  ['Only the CEO gives or removes HR, finance, admin or CEO powers, and only the CEO changes a CEO account.', 'المدير التنفيذي بس هو اللي بيدي أو بيشيل صلاحيات الموارد البشرية والمالية والإدارة، وهو بس اللي بيعدل حساب المدير التنفيذي.'],
  ['Line managers see their own team: attendance, requests and files, without bank account or health details.', 'المدير المباشر بيشوف فريقه بس: الحضور والطلبات والملفات، من غير الحساب البنكي أو البيانات الصحية.'],
  ['Only the CEO gives one person extra powers on top of their role; preparing payroll is never given this way.', 'المدير التنفيذي بس هو اللي بيدي شخص واحد صلاحيات زيادة على دوره؛ تجهيز المرتبات عمره ما بيتدى بالطريقة دي.'],
  ['Contract changes and final settlements need the CEO.', 'تعديل العقود والتسوية النهائية محتاجين المدير التنفيذي.'],
  ['Everyone always sees their own pay, attendance, warnings and documents.', 'كل واحد دايما بيشوف مرتبه وحضوره وإنذاراته ومستنداته.'],
];

function canSeeRoles(array $u): bool { return in_array($u['role'], ['ceo', 'hr', 'admin'], true); }

function a_roles(): array {
  $u = requireUser(); need(canSeeRoles($u));
  $map = permMap(); $def = permDefaults();
  $perms = [];
  foreach (PERM_INFO as $k => [$en, $ar, $grp]) {
    $cells = [];
    foreach (ROLES as $r) $cells[$r] = ['on' => in_array($r, $map[$k] ?? [], true), 'default' => in_array($r, $def[$k] ?? [], true), 'locked' => permLocked($k, $r)];
    $perms[] = ['key' => $k, 'label' => $en, 'label_ar' => $ar, 'group' => $grp, 'cells' => $cells];
  }
  $people = all("SELECT id, code, name, name_ar, title, role FROM employees WHERE status != 'left' ORDER BY code");
  $roles = [];
  foreach (ROLES as $r) $roles[] = ['key' => $r, 'label' => ROLE_INFO[$r][0], 'label_ar' => ROLE_INFO[$r][1], 'about' => ROLE_INFO[$r][2], 'about_ar' => ROLE_INFO[$r][3],
    'privileged' => in_array($r, PRIVILEGED_ROLES, true), 'people' => array_values(array_filter($people, fn($p) => $p['role'] === $r))];
  $extras = [];
  foreach (all("SELECT id, code, name, name_ar, title, role, extra_perms FROM employees WHERE status != 'left' AND extra_perms IS NOT NULL AND extra_perms NOT IN ('', '[]') ORDER BY code") as $p)
    $extras[] = ['id' => (int) $p['id'], 'code' => $p['code'], 'name' => $p['name'], 'name_ar' => $p['name_ar'], 'title' => $p['title'], 'role' => $p['role'], 'perms' => json_decode((string) $p['extra_perms'], true) ?: []];
  return ['roles' => $roles, 'perms' => $perms, 'fixed' => FIXED_RULES, 'can_edit' => $u['role'] === 'ceo', 'extras' => $extras, 'all_people' => $people,
    'grantable' => array_values(array_diff(array_keys(PERM_INFO), ['pay.run'])),
    'can_assign' => can($u, 'people.edit'), 'changed' => (bool) (setting('perm_overrides') ?: [])];
}

/** CEO only: switch one power on or off for one role, or reset everything to the company default. */
function a_rolesSave(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  if (arg('reset')) { setSetting('perm_overrides', []); audit('roles_reset'); return a_roles(); }
  $perm = str('perm', 40); $role = str('role', 30); $on = (bool) arg('on');
  if (!isset(PERM_INFO[$perm]) || !in_array($role, ROLES, true)) fail('bad_input');
  if (permLocked($perm, $role)) fail('locked_rule');
  $ov = setting('perm_overrides') ?: [];
  $cur = permMap()[$perm];
  $cur = $on ? array_values(array_unique([...$cur, $role])) : array_values(array_diff($cur, [$role]));
  $ov[$perm] = $cur;
  setSetting('perm_overrides', $ov);
  permMap(true);
  audit('role_power_changed', $role, ['perm' => $perm, 'on' => $on]);
  return a_roles();
}

/** Give one person extra powers on top of their role, for example a finance team member who only enters KPI numbers. CEO only, never yourself, never payroll preparation. */
function a_personPerms(): array {
  $u = requireUser(); if ($u['role'] !== 'ceo') fail('ceo_only', 403);
  $e = employeeRow((int) arg('id'));
  if ((int) $e['id'] === (int) $u['id']) fail('not_self', 403);
  if ($e['role'] === 'legal') fail('locked_rule'); // the lawyer's access is fixed
  $want = array_values(array_unique(array_intersect((array) arg('perms', []), array_diff(array_keys(PERM_INFO), ['pay.run']))));
  $old = json_decode((string) ($e['extra_perms'] ?? ''), true) ?: [];
  update('employees', (int) $e['id'], ['extra_perms' => $want ? json_encode($want) : null]);
  audit('person_perms_changed', $e['code'], ['from' => $old, 'to' => $want]);
  $added = array_diff($want, $old); $removed = array_diff($old, $want);
  if ($added || $removed) notify((int) $e['id'], tx('Your access in People of Shiply changed', 'صلاحياتك في People of Shiply اتغيرت'),
    tx(($added ? 'Added: ' . implode(', ', array_map(fn($k) => PERM_INFO[$k][0], $added)) . '. ' : '') . ($removed ? 'Removed: ' . implode(', ', array_map(fn($k) => PERM_INFO[$k][0], $removed)) . '.' : ''),
      ($added ? 'اتضاف: ' . implode('، ', array_map(fn($k) => PERM_INFO[$k][1], $added)) . '. ' : '') . ($removed ? 'اتشال: ' . implode('، ', array_map(fn($k) => PERM_INFO[$k][1], $removed)) . '.' : '')), '#/home');
  return a_roles();
}

/** Change one person's role from the roles page. Same rules as the employee form. */
function a_roleSet(): array {
  $u = requireUser(); need(can($u, 'people.edit'));
  $e = employeeRow((int) arg('id')); $to = str('role', 30);
  if (!in_array($to, ROLES, true)) fail('bad_role');
  if ((int) $e['id'] === (int) $u['id']) fail('not_self');
  if ($e['role'] === $to) return a_roles();
  if (($e['role'] === 'ceo' || $to === 'ceo') && $u['role'] !== 'ceo') fail('ceo_only', 403);
  if ((in_array($to, PRIVILEGED_ROLES, true) || in_array($e['role'], PRIVILEGED_ROLES, true)) && $u['role'] !== 'ceo') fail('ceo_only', 403);
  $set = ['role' => $to];
  if ($to === 'legal') $set += ['track_attendance' => 0, 'extra_perms' => null]; // the lawyer does not check in and has no extra powers
  update('employees', (int) $e['id'], $set);
  audit('employee_updated', $e['code'], ['role' => [$e['role'], $to]]);
  notify((int) $e['id'], tx('Your role in the system changed', 'دورك في النظام اتغير'), tx(ROLE_INFO[$to][0], ROLE_INFO[$to][1]), '#/home');
  if ($u['role'] !== 'ceo') notifyRole('ceo', tx('Role change: ' . nameEn($e), 'تغيير دور: ' . nameAr($e)), tx(ROLE_INFO[$e['role']][0] . ' → ' . ROLE_INFO[$to][0], ROLE_INFO[$e['role']][1] . ' ← ' . ROLE_INFO[$to][1]), '#/roles');
  return a_roles();
}
