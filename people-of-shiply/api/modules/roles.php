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
  ['A role the CEO adds gets only the powers ticked for it. Approving, publishing the work rules, changing roles and the CEO account stay with the CEO.', 'الدور اللي المدير التنفيذي بيضيفه بياخد بس الصلاحيات اللي اتعلم عليها. الموافقات النهائية ونشر لايحة العمل وتغيير الأدوار وحساب المدير التنفيذي بيفضلوا مع المدير التنفيذي.'],
];

/** The roles page: the CEO, HR and the system admin, or anyone whose role (custom roles included) may change company settings. */
function canSeeRoles(array $u): bool { return hasRoleOr($u, 'settings.manage', 'ceo', 'hr', 'admin'); }

function a_roles(): array {
  $u = requireUser(); need(canSeeRoles($u));
  $map = permMap(); $def = permDefaults();
  $perms = [];
  foreach (PERM_INFO as $k => [$en, $ar, $grp]) {
    $cells = [];
    foreach (allRoles() as $r) {
      $on = in_array($r, $map[$k] ?? [], true);
      $cells[$r] = ['on' => $on, 'default' => isCustomRole($r) ? $on : in_array($r, $def[$k] ?? [], true), 'locked' => permLocked($k, $r)];
    }
    $perms[] = ['key' => $k, 'label' => $en, 'label_ar' => $ar, 'group' => $grp, 'cells' => $cells];
  }
  $people = all("SELECT id, code, name, name_ar, title, role FROM employees WHERE status != 'left' ORDER BY code");
  $roles = []; $names = setting('role_names') ?: [];
  foreach (allRoles() as $r) {
    [$en, $ar, $about, $aboutAr] = roleInfo($r);
    $roles[] = ['key' => $r, 'label' => $en, 'label_ar' => $ar, 'about' => $about, 'about_ar' => $aboutAr, 'custom' => isCustomRole($r), 'renamed' => isset($names[$r]),
      'privileged' => isPrivilegedRole($r), 'people' => array_values(array_filter($people, fn($p) => $p['role'] === $r))];
  }
  $extras = [];
  foreach (all("SELECT id, code, name, name_ar, title, role, extra_perms FROM employees WHERE status != 'left' AND extra_perms IS NOT NULL AND extra_perms NOT IN ('', '[]') ORDER BY code") as $p)
    $extras[] = ['id' => (int) $p['id'], 'code' => $p['code'], 'name' => $p['name'], 'name_ar' => $p['name_ar'], 'title' => $p['title'], 'role' => $p['role'], 'perms' => json_decode((string) $p['extra_perms'], true) ?: []];
  return ['roles' => $roles, 'perms' => $perms, 'fixed' => FIXED_RULES, 'can_edit' => $u['role'] === 'ceo', 'extras' => $extras, 'all_people' => $people,
    'grantable' => array_values(array_diff(array_keys(PERM_INFO), ['pay.run'])), 'starts_like' => rolesStartLike(), 'labels' => roleLabels(),
    'can_assign' => can($u, 'people.edit'), 'changed' => (bool) (setting('perm_overrides') ?: [])];
}
/** Roles a new role may start from: any role but the CEO and the lawyer (their powers are not copied). */
function rolesStartLike(): array { return array_values(array_diff(allRoles(), ['ceo', 'legal'])); }

/** CEO only: switch one power on or off for one role, or reset the built in roles to the company default (custom roles keep theirs). */
function a_rolesSave(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  if (arg('reset')) { setSetting('perm_overrides', []); permMap(true); audit('roles_reset'); return a_roles(); }
  $perm = str('perm', 40); $role = str('role', 30); $on = (bool) arg('on');
  if (!isset(PERM_INFO[$perm]) || !in_array($role, allRoles(), true)) fail('bad_input');
  if (permLocked($perm, $role)) fail('locked_rule');
  if (isCustomRole($role)) {
    $all = setting('custom_roles') ?: [];
    $cur = array_values(array_intersect((array) ($all[$role]['perms'] ?? []), array_keys(PERM_INFO)));
    $all[$role]['perms'] = $on ? array_values(array_unique([...$cur, $perm])) : array_values(array_diff($cur, [$perm]));
    setSetting('custom_roles', $all); customRoles(true);
  } else {
    $ov = setting('perm_overrides') ?: [];
    $cur = array_values(array_intersect(permMap()[$perm], ROLES));
    $cur = $on ? array_values(array_unique([...$cur, $role])) : array_values(array_diff($cur, [$role]));
    $ov[$perm] = $cur;
    setSetting('perm_overrides', $ov);
  }
  permMap(true);
  audit('role_power_changed', $role, ['perm' => $perm, 'on' => $on]);
  return a_roles();
}

/** The names typed for a role: English is a must, Arabic falls back to English. No hyphens are needed; any text is kept as typed. */
function roleNamesIn(): array {
  $en = trim(str('label', 40)); $ar = trim(str('label_ar', 40));
  $about = trim(str('about', 240)); $aboutAr = trim(str('about_ar', 240));
  if ($en === '' || mb_strlen($en) < 2) fail('role_name_needed');
  return [$en, $ar, $about, $aboutAr];
}
/** Is this name already used by another role (English or Arabic, any case)? */
function roleNameTaken(string $en, string $ar, string $except = ''): bool {
  foreach (allRoles() as $r) {
    if ($r === $except) continue;
    [$e, $a] = roleInfo($r);
    if (mb_strtolower($e) === mb_strtolower($en) || ($ar !== '' && $a === $ar) || mb_strtolower($r) === mb_strtolower($en)) return true;
  }
  return false;
}

/** CEO only: add a role. It starts with the powers of the role it "starts like"; the CEO then ticks what it needs in the matrix. */
function a_roleAdd(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  [$en, $ar, $about, $aboutAr] = roleNamesIn();
  $like = str('like', 30) ?: 'employee';
  if (!in_array($like, rolesStartLike(), true)) fail('bad_role');
  if (roleNameTaken($en, $ar)) fail('role_exists', 409);
  if (count(customRoles()) >= 40) fail('too_many');
  $slug = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($en)), '_');
  $slug = substr($slug !== '' ? $slug : 'role', 0, 20); $slug = rtrim($slug, '_') ?: 'role';
  $used = array_merge(ROLES, array_keys(customRoles()), (array) (setting('role_keys_used') ?: []));
  $key = 'r_' . $slug; $n = 2;
  while (in_array($key, $used, true)) $key = 'r_' . $slug . '_' . $n++;
  $perms = array_values(array_filter(array_keys(PERM_INFO), fn($p) => in_array($like, permMap()[$p] ?? [], true) && $p !== 'pay.run'));
  $all = setting('custom_roles') ?: [];
  $all[$key] = ['key' => $key, 'label' => $en, 'label_ar' => $ar, 'about' => $about, 'about_ar' => $aboutAr, 'perms' => $perms, 'like' => $like, 'created_at' => now(), 'created_by' => (int) $u['id']];
  setSetting('custom_roles', $all);
  setSetting('role_keys_used', array_values(array_unique([...(array) (setting('role_keys_used') ?: []), $key])));
  customRoles(true); permMap(true);
  audit('role_added', $key, ['label' => $en, 'label_ar' => $ar, 'like' => $like, 'perms' => $perms]);
  return ['key' => $key] + a_roles();
}

/** CEO only: rename a role. Built in roles keep their key and only change the name people see; custom roles also change their description. */
function a_roleEdit(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  $key = str('key', 30);
  if (!in_array($key, allRoles(), true)) fail('bad_role');
  [$en, $ar, $about, $aboutAr] = roleNamesIn();
  if (roleNameTaken($en, $ar, $key)) fail('role_exists', 409);
  $before = roleInfo($key);
  if (isCustomRole($key)) {
    $all = setting('custom_roles') ?: [];
    $all[$key] = array_merge($all[$key], ['label' => $en, 'label_ar' => $ar, 'about' => $about, 'about_ar' => $aboutAr]);
    setSetting('custom_roles', $all); customRoles(true);
  } else {
    $names = setting('role_names') ?: [];
    $base = ROLE_INFO[$key];
    $row = array_filter(['label' => $en !== $base[0] ? $en : '', 'label_ar' => $ar !== '' && $ar !== $base[1] ? $ar : '', 'about' => $about !== '' && $about !== $base[2] ? $about : '', 'about_ar' => $aboutAr !== '' && $aboutAr !== $base[3] ? $aboutAr : '']);
    if ($row) $names[$key] = $row; else unset($names[$key]);
    setSetting('role_names', $names);
  }
  $after = roleInfo($key);
  audit('role_renamed', $key, ['from' => [$before[0], $before[1]], 'to' => [$after[0], $after[1]]]);
  return a_roles();
}

/** CEO only: delete a custom role. Refused while someone still holds it, unless move_to names the role they move to first.
    Its key is never given to another role. */
function a_roleDelete(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  $key = str('key', 30);
  if (in_array($key, ROLES, true)) fail('builtin_role', 409);
  if (!isCustomRole($key)) fail('bad_role');
  $moveTo = str('move_to', 30);
  $holders = all("SELECT * FROM employees WHERE role = ? AND status != 'left'", [$key]);
  if ($holders && $moveTo === '') fail('role_in_use', 409);
  if ($moveTo !== '' && ($moveTo === $key || !in_array($moveTo, array_diff(allRoles(), ['ceo', 'legal']), true))) fail('bad_role');
  $to = $moveTo !== '' ? $moveTo : 'employee';
  $info = roleInfo($key); $toInfo = roleInfo($to);
  $moved = [];
  foreach (all('SELECT * FROM employees WHERE role = ?', [$key]) as $e) { // people who left keep no stale key either
    update('employees', (int) $e['id'], ['role' => $to]);
    $moved[] = $e['code'];
    if ($e['status'] !== 'left') notify((int) $e['id'], tx('Your role in the system changed', 'دورك في النظام اتغير'), tx($toInfo[0], $toInfo[1]), '#/home');
  }
  if ($moved) audit('role_holders_moved', $key, ['to' => $to, 'people' => $moved]);
  $all = setting('custom_roles') ?: []; unset($all[$key]); setSetting('custom_roles', $all);
  setSetting('role_keys_used', array_values(array_unique([...(array) (setting('role_keys_used') ?: []), $key])));
  customRoles(true); permMap(true);
  audit('role_deleted', $key, ['label' => $info[0], 'label_ar' => $info[1], 'moved_to' => $moved ? $to : null]);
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
  if (!in_array($to, allRoles(), true)) fail('bad_role');
  if ((int) $e['id'] === (int) $u['id']) fail('not_self');
  if ($e['role'] === $to) return a_roles();
  if (($e['role'] === 'ceo' || $to === 'ceo') && $u['role'] !== 'ceo') fail('ceo_only', 403);
  if ((isPrivilegedRole($to) || isPrivilegedRole((string) $e['role'])) && $u['role'] !== 'ceo') fail('ceo_only', 403);
  $set = ['role' => $to];
  if ($to === 'legal') $set += ['track_attendance' => 0, 'extra_perms' => null]; // the lawyer does not check in and has no extra powers
  update('employees', (int) $e['id'], $set);
  audit('employee_updated', $e['code'], ['role' => [$e['role'], $to]]);
  notify((int) $e['id'], tx('Your role in the system changed', 'دورك في النظام اتغير'), tx(roleInfo($to)[0], roleInfo($to)[1]), '#/home');
  if ($u['role'] !== 'ceo') notifyRole('ceo', tx('Role change: ' . nameEn($e), 'تغيير دور: ' . nameAr($e)), tx(roleInfo((string) $e['role'])[0] . ' → ' . roleInfo($to)[0], roleInfo((string) $e['role'])[1] . ' ← ' . roleInfo($to)[1]), '#/roles');
  return a_roles();
}
