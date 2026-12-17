<?php
// Employees, departments, org chart, onboarding and offboarding checklists
declare(strict_types=1);

function employeeRow(int $id): array { $e = one('SELECT * FROM employees WHERE id = ?', [$id]); if (!$e) fail('not_found', 404); return $e; }

function a_employees(): array {
  $u = requireUser();
  $rows = all("SELECT e.*, d.name AS dept, d.name_ar AS dept_ar, m.name AS manager_name, m.name_ar AS manager_name_ar FROM employees e
    LEFT JOIN departments d ON d.id = e.department_id LEFT JOIN employees m ON m.id = e.manager_id
    " . (arg('with_left') ? '' : "WHERE e.status != 'left' ") . 'ORDER BY e.code');
  $rows = array_values(array_filter($rows, fn($e) => canSeeEmployee($u, $e)));
  if (can($u, 'pay.view')) salaryViewed('people_list', 'all');
  return ['employees' => array_map(fn($e) => publicEmployee($e, $u), $rows)];
}

function a_employee(): array {
  $u = requireUser();
  $e = employeeRow((int) arg('id'));
  need(canSeeEmployee($u, $e));
  if ((int) $e['id'] !== (int) $u['id'] && can($u, 'pay.view')) salaryViewed('employee_pay', (string) $e['code']);
  $out = ['employee' => publicEmployee($e, $u)];
  $d = one('SELECT name, name_ar FROM departments WHERE id = ?', [$e['department_id']]); $out['employee']['dept'] = $d['name'] ?? ''; $out['employee']['dept_ar'] = $d['name_ar'] ?? '';
  $out['employee']['manager'] = $e['manager_id'] ? one('SELECT id, code, name, name_ar FROM employees WHERE id = ?', [$e['manager_id']]) : null;
  $out['reports'] = all("SELECT id, code, name, name_ar, title FROM employees WHERE manager_id = ? AND status != 'left'", [$e['id']]);
  $out['documents'] = all('SELECT id, number, revision, title, tkey, status, issued_at, uploaded_at, verified_at FROM documents WHERE employee_id = ? ORDER BY id DESC', [$e['id']]);
  $out['requests'] = all('SELECT id, type, status, created_at, data FROM requests WHERE employee_id = ? ORDER BY id DESC LIMIT 20', [$e['id']]);
  if ((int) $e['id'] !== (int) $u['id'] && !can($u, 'pay.view')) foreach ($out['requests'] as &$rq) { // advance and expense amounts are pay: not for a manager or IT admin reading the file
    $d = json_decode((string) $rq['data'], true); if (is_array($d)) { unset($d['amount'], $d['months'], $d['monthly']); $rq['data'] = json_encode($d, JSON_UNESCAPED_UNICODE); } }
  unset($rq);
  $out['leave'] = leaveBalance($e);
  $out['checklists'] = all('SELECT * FROM checklists WHERE employee_id = ? ORDER BY kind, id', [$e['id']]);
  $out['policies'] = array_map(fn($p) => ['id' => $p['id'], 'title' => $p['title'], 'title_ar' => $p['title_ar'], 'version' => $p['version'],
    'acked' => val('SELECT acked_at FROM policy_acks WHERE policy_id = ? AND version = ? AND employee_id = ?', [$p['id'], $p['version'], $e['id']])],
    all('SELECT * FROM policies WHERE active = 1 ORDER BY id'));
  $out['attendance'] = attSummary((int) $e['id'], date('Y-m'));
  // the file history (how they joined, with the CEO's reason when added directly, and later changes): HR and the CEO
  if ((int) $e['id'] !== (int) $u['id'] && can($u, 'people.edit'))
    $out['history'] = all("SELECT a.at, a.action, a.detail, a.actor_id, x.code AS actor_code, x.name AS actor_name, x.name_ar AS actor_name_ar FROM audit a LEFT JOIN employees x ON x.id = a.actor_id
      WHERE a.target = ? AND a.action IN ('employee_created', 'candidate_converted', 'employee_updated', 'activation_reset', 'offboarding_started', 'welcome_sent', 'contract_end_set') ORDER BY a.id DESC LIMIT 40", [(string) $e['code']]);
  return $out;
}

/* ---------- every new person comes through hiring ---------- */
/** The "Loading existing staff" window the CEO opens for go live: until its end date (included) HR may add and import people directly. */
function loadingWindow(): array {
  $w = setting('loading_window') ?: [];
  $until = $w['until'] ?? null;
  return ['until' => $until, 'open' => $until !== null && $until >= today(), 'opened_by' => $w['opened_by'] ?? null, 'opened_at' => $w['opened_at'] ?? null, 'ever' => !empty($w['opened_at'])];
}
/** Set while a hired candidate becomes an employee (a_candidateConvert): that is the normal way in, so no direct add rule applies. */
function hiringPath(?array $set = null, bool $clear = false): ?array {
  static $v = null;
  if ($clear) $v = null; elseif ($set !== null) $v = $set;
  return $v;
}
/** How $u may add a person without a job opening: 'ceo'; 'setup' (the setup account, or anyone before a CEO exists: the CEO only);
    'window' (HR while the loading window is open); '' (only through hiring). */
function directAddMode(array $u): string {
  if (!can($u, 'people.edit')) return '';
  if ($u['role'] === 'ceo') return 'ceo';
  if (function_exists('isSetupAccount') && isSetupAccount($u)) return 'setup';
  if (!(int) val("SELECT COUNT(*) FROM employees WHERE role = 'ceo'")) return 'setup';
  if ($u['role'] === 'hr' && loadingWindow()['open']) return 'window';
  return '';
}
/** Refuses a direct add that does not follow the rule; returns what goes in the audit log (how, and the CEO's reason). */
function directAddCheck(array $u, string $role, string $reason): array {
  $mode = directAddMode($u);
  if ($mode === '') fail('hire_through_opening', 403);
  if ($mode === 'setup' && $role !== 'ceo') fail('setup_adds_ceo_only', 403);
  // outside the loading window the CEO says why this person skips the hiring cycle
  if ($mode === 'ceo' && $reason === '' && !loadingWindow()['open']) fail('missing_reason');
  return ['how' => $mode === 'ceo' && loadingWindow()['open'] && $reason === '' ? 'window' : $mode] + ($reason !== '' ? ['reason' => $reason] : []);
}
/** GET: the window and what this person may do. POST (CEO): open it until a date, or close it. */
function a_loadingWindow(): array {
  $u = requireUser(); need(can($u, 'people.edit') || can($u, 'settings.manage'));
  $w = loadingWindow();
  $by = $w['opened_by'] ? one('SELECT id, code, name, name_ar FROM employees WHERE id = ?', [(int) $w['opened_by']]) : null;
  return ['window' => $w + ['opened_by_person' => $by], 'mode' => directAddMode($u)];
}
function a_loadingWindowSave(): array {
  $u = requireUser(); need($u['role'] === 'ceo', 'ceo_only');
  $until = str('until', 10);
  if ($until === '') {
    $was = loadingWindow();
    setSetting('loading_window', ['until' => null, 'opened_by' => $was['opened_by'], 'opened_at' => $was['opened_at'], 'closed_at' => now()]);
    audit('loading_window_closed', '');
    return ['window' => loadingWindow()];
  }
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) || $until < today() || $until > date('Y-m-d', strtotime('+180 days'))) fail('bad_date');
  setSetting('loading_window', ['until' => $until, 'opened_by' => (int) $u['id'], 'opened_at' => now()]);
  audit('loading_window_opened', $until);
  notifyRole('hr', tx('You can load the existing staff until ' . $until, 'تقدر تدخل الموظفين الحاليين لحد ' . $until),
    tx('The CEO opened the window for adding the people who already work here, one by one or from a file. After that date new people join through a job opening.',
       'المدير التنفيذي فتح الفترة لإدخال الناس اللي شغالين فعلا، واحد واحد أو من ملف. بعد التاريخ ده الناس الجديدة بتيجي من خلال وظيفة مفتوحة.'), '#/import');
  return ['window' => loadingWindow()];
}
/** Grade checks around a person: their line manager should sit above them, and they above their own team. Warnings, never a block. */
function gradeWarnings(int $id): array {
  $e = employeeRow($id); $out = [];
  $r = gradeRank($e['level'] ?? null); if (!$r) return [];
  $p = fn($x) => ['id' => (int) $x['id'], 'code' => $x['code'], 'name' => $x['name'], 'name_ar' => $x['name_ar'], 'grade' => $x['level']];
  if ($e['manager_id'] && ($m = one('SELECT id, code, name, name_ar, level FROM employees WHERE id = ?', [$e['manager_id']]))) {
    $mr = gradeRank($m['level'] ?? null);
    if ($mr && $mr <= $r) $out[] = ['kind' => 'manager', 'person' => $p($e), 'manager' => $p($m)];
  }
  foreach (all("SELECT id, code, name, name_ar, level FROM employees WHERE manager_id = ? AND status != 'left'", [$id]) as $k) {
    $kr = gradeRank($k['level'] ?? null);
    if ($kr && $kr >= $r) $out[] = ['kind' => 'report', 'person' => $p($k), 'manager' => $p($e)];
  }
  return $out;
}

function newActivationCode(): string { $c = ''; $alpha = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; for ($i = 0; $i < 8; $i++) $c .= $alpha[random_int(0, strlen($alpha) - 1)]; return $c; }

function a_employeeSave(): array {
  $u = requireUser();
  need(can($u, 'people.edit'));
  $id = (int) arg('id', 0);
  $f = (array) arg('employee', []);
  $allowed = ['code', 'name', 'name_ar', 'title', 'department_id', 'manager_id', 'role', 'email', 'mobile', 'national_id', 'birth_date', 'address',
    'emergency_contact', 'gender', 'hire_date', 'contract_type', 'probation_months', 'site_id', 'field_work', 'shift_start', 'shift_end', 'basic', 'allowances',
    'insured_wage', 'bank_account', 'disability', 'carried_leave', 'level', 'job_key', 'schedule', 'on_call', 'track_attendance', 'overtime_eligible', 'overtime_rate_day', 'overtime_rate_night',
    'mobile2', 'personal_email', 'whatsapp', 'whatsapp_same', 'company_phone'];
  $row = [];
  foreach ($allowed as $k) if (array_key_exists($k, $f)) $row[$k] = is_string($f[$k]) ? trim(mb_substr($f[$k], 0, 300)) : $f[$k];
  // a job title from the company ladder fills the title, the grade and the work pattern unless they were set by hand
  if (!empty($row['job_key'])) {
    $t = jobTitle($row['job_key']); if (!$t) fail('bad_job');
    if (empty($row['title'])) $row['title'] = $t['title'];
    if (empty($row['level'])) $row['level'] = $t['grade'];
    if (!array_key_exists('schedule', $row) || $row['schedule'] === '') $row['schedule'] = $t['schedule'] ?? null;
    if (!array_key_exists('on_call', $row)) $row['on_call'] = !empty($t['on_call']) ? 1 : 0;
  }
  if (array_key_exists('schedule', $row) && $row['schedule'] !== null && $row['schedule'] !== '' && !isset(setting('schedules')[$row['schedule']])) fail('bad_schedule');
  if (array_key_exists('schedule', $row) && $row['schedule'] === '') $row['schedule'] = null;
  if (array_key_exists('on_call', $row)) $row['on_call'] = (int) (bool) $row['on_call'];
  // the person's own commission, bonus share and KPI weights (finance, HR and the CEO only)
  if (array_key_exists('pay_plan', $f) && can($u, 'pay.view') && !($id && $id == $u['id'])) {
    $row['pay_plan'] = $f['pay_plan'] === null ? null : json_encode(normalizePlan($f['pay_plan']), JSON_UNESCAPED_UNICODE);
  }
  foreach (['department_id', 'manager_id', 'site_id'] as $k) if (isset($row[$k]) && !$row[$k]) $row[$k] = null;
  foreach (['basic', 'allowances', 'insured_wage', 'carried_leave'] as $k) if (array_key_exists($k, $row)) $row[$k] = (float) $row[$k];
  foreach (['probation_months', 'field_work', 'disability', 'track_attendance'] as $k) if (array_key_exists($k, $row)) $row[$k] = (int) $row[$k];
  // overtime in the contract and the person's own overtime rates: HR and the CEO only (empty rate = company default)
  if (!hasRole($u, 'hr', 'ceo')) unset($row['overtime_eligible'], $row['overtime_rate_day'], $row['overtime_rate_night']);
  if (array_key_exists('overtime_eligible', $row)) $row['overtime_eligible'] = (int) (bool) $row['overtime_eligible'];
  foreach (['overtime_rate_day', 'overtime_rate_night'] as $k) if (array_key_exists($k, $row)) {
    if ($row[$k] === '' || $row[$k] === null) { $row[$k] = null; continue; }
    if (!is_numeric($row[$k]) || (float) $row[$k] < 1 || (float) $row[$k] > 5) fail('bad_rate');
    $row[$k] = round((float) $row[$k], 3);
  }
  if (!can($u, 'pay.view')) unset($row['basic'], $row['allowances'], $row['insured_wage'], $row['bank_account']);
  // personal numbers: the person, HR and the CEO change them (IT admin adding a new person may type them once); company phone: HR and the CEO
  if ($id && $id != $u['id'] && !hasRole($u, 'hr', 'ceo')) unset($row['mobile'], $row['mobile2'], $row['personal_email'], $row['whatsapp'], $row['whatsapp_same']);
  if (!hasRole($u, 'hr', 'ceo')) unset($row['company_phone']);
  foreach (['mobile' => true, 'mobile2' => false, 'whatsapp' => false, 'company_phone' => true] as $k => $eg) if (array_key_exists($k, $row)) {
    if ((string) $row[$k] === '') { $row[$k] = null; continue; }
    $n = normPhone((string) $row[$k], $eg); if ($n === null) fail($k === 'mobile' ? 'bad_phone' : 'bad_' . $k); $row[$k] = $n;
  }
  if (array_key_exists('personal_email', $row)) { $n = normEmail((string) $row['personal_email']); if ($n === null) fail('bad_personal_email'); $row['personal_email'] = $n ?: null; }
  if (array_key_exists('whatsapp_same', $row)) $row['whatsapp_same'] = $row['whatsapp_same'] ? 1 : 0;
  if (isset($row['bank_account']) && str_starts_with((string) $row['bank_account'], '•')) unset($row['bank_account']); // a masked value sent back is not a change
  // after hiring, salary and pay plan changes are a CEO decision (a raise goes through the CEO, never quietly)
  if ($id && $u['role'] !== 'ceo') {
    $oldPay = employeeRow($id);
    foreach (['basic', 'allowances', 'insured_wage'] as $k) if (array_key_exists($k, $row) && (float) $row[$k] !== (float) ($oldPay[$k] ?? 0)) fail('ceo_only', 403);
  }
  foreach (['hire_date', 'birth_date'] as $k) if (!empty($row[$k]) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $row[$k])) fail('bad_date');
  if (isset($row['role']) && !in_array($row['role'], allRoles(), true)) fail('bad_role');
  $old = $id ? employeeRow($id) : null;
  // any CEO row ever (even one marked as left) blocks the bootstrap path, so nobody can remove the CEO and crown themselves
  $hasCeo = (int) val("SELECT COUNT(*) FROM employees WHERE role = 'ceo'") > 0;
  // only the CEO touches a CEO account; before any CEO exists, admin or HR may create the first one
  if ($old && $old['role'] === 'ceo' && $u['role'] !== 'ceo') fail('not_allowed', 403);
  if (isset($row['role']) && $row['role'] === 'ceo' && $u['role'] !== 'ceo' && $hasCeo) fail('not_allowed', 403);
  // giving someone HR, finance or admin powers is a CEO decision (keeps duties apart)
  // privileged: HR, finance, admin, the lawyer, the CEO, and any role the CEO added that holds powers beyond the ordinary roles (isPrivilegedRole)
  if (isset($row['role']) && isPrivilegedRole((string) $row['role']) && ($old['role'] ?? '') !== $row['role'] && $u['role'] !== 'ceo' && $hasCeo) fail('ceo_only', 403);
  if ($old && isPrivilegedRole((string) $old['role']) && isset($row['role']) && $row['role'] !== $old['role'] && $u['role'] !== 'ceo') fail('ceo_only', 403);
  // your own record: only your contact details (everything else goes through HR or the CEO)
  if ($id && $id == $u['id']) $row = array_intersect_key($row, array_flip(['email', 'mobile', 'address', 'emergency_contact', 'name', 'name_ar']));
  if (array_key_exists('code', $row) && trim((string) $row['code']) === '') unset($row['code']); // left empty: the system gives the next code (a new person) or keeps it (an edit)
  if (isset($row['code'])) {
    $row['code'] = strtoupper($row['code']);
    if (!preg_match('/^[A-Z0-9-]{2,20}$/', $row['code'])) fail('bad_code');
    if (val('SELECT COUNT(*) FROM employees WHERE UPPER(code) = ? AND id != ?', [$row['code'], $id])) fail('code_taken');
  }
  if (isset($row['manager_id']) && $id && (int) $row['manager_id'] === $id) fail('bad_manager');
  if ($id) {
    if (isset($row['hire_date']) || isset($row['probation_months'])) {
      if ($old['status'] === 'probation') $row['probation_end'] = addMonths($row['hire_date'] ?? $old['hire_date'], (int) ($row['probation_months'] ?? $old['probation_months']));
    }
    update('employees', $id, $row);
    recordScheduleChange($old, employeeRow($id), (int) $u['id']); // a new work pattern applies from today; past days keep the old one
    $changed = array_keys(array_filter($row, fn($v, $k) => (string) ($old[$k] ?? '') !== (string) $v, ARRAY_FILTER_USE_BOTH));
    audit('employee_updated', $old['code'], array_values(array_intersect($changed, ['basic', 'allowances', 'insured_wage', 'role', 'manager_id', 'title', 'bank_account', 'pay_plan', 'job_key', 'level'])) ?: $changed);
    // sensitive changes are never silent: the person and finance hear about them
    $who = $u['name_ar'] ?: $u['name'];
    if (in_array('bank_account', $changed, true)) {
      notify($id, tx('Your bank account was changed', 'تم تغيير حساب البنك بتاعك'), tx('Changed by ' . nameEn($u) . '. If you did not ask for this, please tell HR or the CEO right away.', 'غيّره ' . $who . '. لو مش انت اللي طلبت ده كلم الإدارة فورا.'), '#/me', 'security');
      notifyRole('finance', tx('Bank account changed: ' . nameEn($old), 'تغيير حساب بنك: ' . nameAr($old)), tx('Changed by ' . nameEn($u) . '. Check it before payroll.', 'غيّره ' . $who . '. راجعه قبل المرتب.'), '#/people/' . $id);
      notifyRole('ceo', tx('Bank account changed: ' . nameEn($old), 'تغيير حساب بنك: ' . nameAr($old)), tx('Changed by ' . nameEn($u), 'غيّره ' . $who), '#/people/' . $id);
    }
    // pay, approvals and attendance rules changed by someone other than the CEO: the CEO always hears about it
    $watch = array_values(array_intersect($changed, ['pay_plan', 'manager_id', 'schedule', 'track_attendance', 'carried_leave', 'shift_start', 'shift_end', 'job_key', 'level', 'overtime_eligible', 'overtime_rate_day', 'overtime_rate_night']));
    // overtime in the contract switched on or off: the recent days follow at once (a waiting record is cancelled when it goes off)
    if (in_array('overtime_eligible', $changed, true)) {
      try { overtimeCatchUp($id); } catch (Throwable $ex) { error_log('[pos overtime] ' . $ex->getMessage()); }
      $on = (bool) $row['overtime_eligible'];
      notify($id, tx($on ? 'Overtime is now part of your contract' : 'Overtime is no longer part of your contract', $on ? 'الوقت الإضافي بقى جزء من عقدك' : 'الوقت الإضافي مبقاش جزء من عقدك'),
        tx($on ? 'From now on, time you work after your shift is recorded automatically when you check out, and your manager confirms it.' : 'Time after your shift is no longer recorded as overtime. Ask HR if you have a question.',
          $on ? 'من دلوقتي الوقت اللي بتشتغله بعد الشيفت بيتسجل أوتوماتيك لما تسجل انصراف، ومديرك بيأكده.' : 'الوقت بعد الشيفت مبقاش بيتسجل وقت إضافي. لو عندك سؤال كلم الموارد البشرية.'), '#/me');
    }
    $dupes = array_key_exists('mobile', $row) && in_array('mobile', $changed, true) ? mobileDuplicates((string) $row['mobile'], $id) : [];
    if ($watch && $u['role'] !== 'ceo') notifyRole('ceo', tx('Profile change: ' . nameEn($old), 'تعديل في ملف: ' . nameAr($old)), tx('Changed by ' . nameEn($u) . ': ' . implode(', ', $watch), 'عدله ' . $who . ': ' . implode('، ', $watch)), '#/people/' . $id);
    foreach (['role' => ['your role in the system', 'دورك في النظام'], 'basic' => ['your basic pay', 'مرتبك الأساسي'], 'carried_leave' => ['your leave balance', 'رصيد إجازاتك'], 'level' => ['your grade', 'درجتك'], 'job_key' => ['your job', 'وظيفتك'], 'manager_id' => ['your line manager', 'مديرك المباشر']] as $k => $label)
      if (in_array($k, $changed, true)) notify($id, tx('An update on your file: ' . $label[0], 'تحديث في ملفك: ' . $label[1]), tx('Updated by ' . nameEn($u), 'اتعدل بواسطة ' . $who), '#/me');
    $gw = array_intersect($changed, ['level', 'manager_id', 'job_key']) ? gradeWarnings($id) : [];
    return ['id' => $id] + ($dupes ? ['duplicates' => $dupes] : []) + ($gw ? ['grade_warnings' => $gw] : []);
  }
  // every new person comes through hiring (job opening, candidate, offer accepted); only the CEO adds someone directly,
  // the setup account adds the CEO, and HR adds people only while the CEO has the "Loading existing staff" window open
  $how = hiringPath() ?? directAddCheck($u, (string) ($row['role'] ?? 'employee'), str('reason', 300));
  if (empty($row['code'])) $row['code'] = nextEmployeeCode(); // the system gives the code; HR can still type one
  foreach (['code', 'name', 'hire_date'] as $k) if (empty($row[$k])) fail('missing_' . $k);
  $row += ['probation_months' => setting('probation')['months'] ?? 3, 'role' => 'employee'];
  $row['status'] = 'probation';
  $row['probation_end'] = addMonths($row['hire_date'], (int) $row['probation_months']);
  // the CEO is not on probation and does not check in with the app (the setting can be changed later on their file)
  if ($row['role'] === 'ceo') { $row['status'] = 'active'; $row['probation_months'] = 0; $row['probation_end'] = null; $row['track_attendance'] = 0; $row['contract_signed'] = 1; }
  // the lawyer can be an outside person: no probation, no check in, no pay, no papers
  if ($row['role'] === 'legal') { $row['status'] = 'active'; $row['probation_months'] = 0; $row['probation_end'] = null; $row['track_attendance'] = 0; $row['contract_signed'] = 1; $row['basic'] = 0; $row['allowances'] = 0; $row['manager_id'] = null; }
  $row['activation_code'] = newActivationCode();
  $row['activation_at'] = now();
  $row['created_at'] = now();
  // "Gets a work email" unticked when adding the person: no mailbox (no paid licence), and they stay off HR's "No work email yet" list
  if (function_exists('mailboxMigrate') && (string) arg('work_email', '1') === '0' && empty($row['email'])) $row['mail_status'] = 'not_needed';
  $newId = insert('employees', $row);
  recordScheduleChange(null, employeeRow($newId), (int) $u['id']);
  if (!in_array($row['role'], ['ceo', 'legal'], true)) createChecklist('onboarding', $newId, $row['hire_date']);
  audit('employee_created', $row['code'], $how);
  if ($u['role'] !== 'ceo' && $row['role'] !== 'ceo') notifyRole('ceo', tx('New person added: ' . nameEn($row), 'زميل جديد اتضاف: ' . nameAr($row)), tx('Added by ' . nameEn($u) . ((float) ($row['basic'] ?? 0) + (float) ($row['allowances'] ?? 0) > 0 ? ', with pay ' . ((float) ($row['basic'] ?? 0) + (float) ($row['allowances'] ?? 0)) : ''), 'ضافه ' . nameAr($u) . ((float) ($row['basic'] ?? 0) + (float) ($row['allowances'] ?? 0) > 0 ? '، بمرتب ' . ((float) ($row['basic'] ?? 0) + (float) ($row['allowances'] ?? 0)) : '')), '#/people/' . $newId);
  if (!empty($row['manager_id'])) notify((int) $row['manager_id'], tx('Someone new is joining your team: ' . nameEn($row), 'زميل جديد في فريقك: ' . nameAr($row)), tx('Starts on ' . $row['hire_date'] . '. Please make them feel at home.', 'يبدأ ' . $row['hire_date'] . '. خليه يحس إنه في بيته'), '#/people/' . $newId);
  $dupes = !empty($row['mobile']) ? mobileDuplicates((string) $row['mobile'], $newId) : [];
  $gw = gradeWarnings($newId);
  return ['id' => $newId, 'code' => $row['code'], 'activation_code' => $row['activation_code']] + ($dupes ? ['duplicates' => $dupes] : []) + ($gw ? ['grade_warnings' => $gw] : []);
}

function a_employeeActivation(): array {
  $u = requireUser(); need(can($u, 'people.edit'));
  $e = employeeRow((int) arg('id'));
  // resetting HR, finance, admin or CEO access can hand over their powers, so only the CEO does it (never your own)
  if ((int) $e['id'] === (int) $u['id']) fail('not_self', 403);
  if ((in_array($e['role'], ['ceo', 'hr', 'finance', 'admin'], true) || (isCustomRole((string) $e['role']) && isPrivilegedRole((string) $e['role']))) && $u['role'] !== 'ceo') fail('ceo_only', 403);
  $code = newActivationCode();
  // a working account's new code never lands in the hands of the person who reset it (that would let them sign in as someone else):
  // it goes to the person on Slack, or only the CEO sees it
  $active = !empty($e['pin_hash']);
  $sent = false;
  if ($active && $u['role'] !== 'ceo') {
    $r = slackDM((int) $e['id'], tx('Your new People of Shiply activation code', 'كود التفعيل الجديد بتاعك في People of Shiply'), tx('Code: ' . $code . '. If you did not ask for this, tell the CEO.', 'الكود: ' . $code . '. لو مش انت اللي طلبته كلم المدير التنفيذي.'), '');
    $sent = !empty($r['ok']);
    if (!$sent) fail('ceo_only', 403);
  }
  update('employees', (int) $e['id'], ['activation_code' => $code, 'activation_at' => now(), 'pin_hash' => null]);
  audit('activation_reset', $e['code']);
  notify((int) $e['id'], tx('A new activation code was made for your account', 'تم عمل كود تفعيل جديد لحسابك'), tx('Made by ' . nameEn($u) . '. If you did not ask for it, please tell HR or the CEO.', 'عمله ' . nameAr($u) . '. لو مش انت اللي طلبت كلم الإدارة.'), '#/me', 'security');
  if ($e['role'] !== 'ceo') notifyRole('ceo', tx('New activation code: ' . nameEn($e), 'كود تفعيل جديد: ' . nameAr($e)), tx('Made by ' . nameEn($u), 'عمله ' . nameAr($u)), '#/people/' . $e['id']);
  return $sent ? ['sent_to_slack' => true] : ['activation_code' => $code];
}

function checklistItems(string $kind): array {
  return $kind === 'onboarding' ? [
    ['Collect national ID, certificates, military status, criminal record, photo||استلام البطاقة والشهادات وموقف التجنيد والفيش والصورة', 'hr', 0],
    ['Generate the employment contract and upload the signed copy||إصدار عقد العمل ورفع النسخة الموقعة', 'hr', 1],
    ['Register in social insurance (Form 1)||التسجيل في التأمينات الاجتماعية (استمارة 1)', 'hr', 7],
    ['Create the main system (Qeema Tech) account if the job needs it||فتح حساب على النظام الرئيسي (قيمة تك) لو الوظيفة محتاجاه', 'admin', 1],
    ['Hand over laptop, phone, SIM and keys (asset form signed)||تسليم اللابتوب والموبايل والخط والمفاتيح (نموذج عهدة موقع)', 'admin', 1],
    ['Install the app on the phone, allow location and notifications||تنزيل التطبيق على الموبايل وتفعيل الموقع والإشعارات', 'hr', 1],
    ['Read and agree to all policies||قراءة كل السياسات والموافقة عليها', 'employee', 7],
    ['First week plan and introductions||خطة الأسبوع الأول والتعريف بالفريق', 'manager', 3],
  ] : [
    ['Return laptop, phone, SIM, keys and any custody||استرجاع اللابتوب والموبايل والخط والمفاتيح وأي عهدة', 'admin', 0],
    ['Close the main system (Qeema Tech) account on the last day||قفل حساب النظام الرئيسي (قيمة تك) في آخر يوم', 'admin', 0],
    ['Close the People of Shiply account on the last day||قفل حساب People of Shiply في آخر يوم', 'admin', 0],
    ['Settle loans and advances in the final payroll||تسوية السلف في آخر مرتب', 'finance', 0],
    ['Pay out unused leave in the final settlement||صرف رصيد الإجازات في المخالصة', 'finance', 0],
    ['Issue social insurance Form 6||إصدار استمارة 6 تأمينات', 'hr', 7],
    ['Issue the experience letter||إصدار شهادة الخبرة', 'hr', 3],
    ['Final settlement and clearance signed and uploaded||المخالصة النهائية موقعة ومرفوعة', 'hr', 7],
  ];
}
function createChecklist(string $kind, int $empId, string $from): void {
  foreach (checklistItems($kind) as [$item, $role, $days])
    insert('checklists', ['kind' => $kind, 'employee_id' => $empId, 'item' => $item, 'owner_role' => $role, 'due' => date('Y-m-d', strtotime("$from +$days days"))]);
}

function a_checklistToggle(): array {
  $u = requireUser();
  $c = one('SELECT * FROM checklists WHERE id = ?', [(int) arg('id')]); if (!$c) fail('not_found', 404);
  $e = employeeRow((int) $c['employee_id']);
  $ok = can($u, 'people.edit') || ($c['owner_role'] === 'manager' && $e['manager_id'] == $u['id']) || ($c['owner_role'] === 'employee' && $e['id'] == $u['id'])
    || (!in_array($c['owner_role'], ['employee', 'manager'], true) && $u['role'] === $c['owner_role']);
  need($ok);
  $done = $c['done_at'] ? null : now();
  q('UPDATE checklists SET done_at = ?, done_by = ? WHERE id = ?', [$done, $done ? $u['id'] : null, $c['id']]);
  audit($done ? 'checklist_done' : 'checklist_undone', $e['code'], $c['item']);
  return ['done_at' => $done];
}

function a_offboard(): array {
  $u = requireUser(); need(can($u, 'people.edit'));
  $e = employeeRow((int) arg('id'));
  // nobody ends their own service here, the CEO is never offboarded through the system, and HR, finance or admin only by the CEO
  if ((int) $e['id'] === (int) $u['id']) fail('not_self', 403);
  if ($e['role'] === 'ceo') fail('ceo_only', 403);
  if ((in_array($e['role'], ['hr', 'finance', 'admin'], true) || (isCustomRole((string) $e['role']) && isPrivilegedRole((string) $e['role']))) && $u['role'] !== 'ceo') fail('ceo_only', 403);
  $last = str('last_day', 10); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $last)) fail('bad_date');
  if (!val("SELECT COUNT(*) FROM checklists WHERE employee_id = ? AND kind = 'offboarding'", [$e['id']])) createChecklist('offboarding', (int) $e['id'], $last);
  update('employees', (int) $e['id'], ['left_at' => $last] + ($last <= today() ? ['status' => 'left'] : []));
  audit('offboarding_started', $e['code'], ['last_day' => $last, 'reason' => str('reason', 300)]);
  $mb = $last <= today() && function_exists('mailboxDisableFor') ? mailboxDisableFor((int) $e['id']) : null; // a later last day: the background job turns it off the day after
  notifyRole('admin', tx('Leaving: ' . nameEn($e), 'إنهاء خدمة: ' . nameAr($e)), tx('Last day ' . $last . '. Please close their accounts in both systems.', 'آخر يوم ' . $last . '. اقفل الحسابات في النظامين.'), '#/people/' . $e['id']);
  return $mb && $mb['status'] !== 'skipped' ? ['mailbox' => $mb] : [];
}

function a_departments(): array { requireUser(); return ['departments' => all('SELECT d.*, (SELECT COUNT(*) FROM employees e WHERE e.department_id = d.id AND e.status != \'left\') AS headcount FROM departments d ORDER BY name')]; }
function a_departmentSave(): array {
  $u = requireUser(); need(can($u, 'people.edit'));
  $row = ['name' => str('name', 150), 'name_ar' => str('name_ar', 150)]; if (!$row['name']) fail('missing_name');
  $id = (int) arg('id', 0);
  if ($id) update('departments', $id, $row); else $id = insert('departments', $row);
  audit('department_saved', $row['name']);
  return ['id' => $id];
}

function a_org(): array {
  requireUser();
  return ['people' => all("SELECT e.id, e.code, e.name, e.name_ar, e.title, e.level, e.manager_id, e.status, d.name AS dept, d.name_ar AS dept_ar FROM employees e
    LEFT JOIN departments d ON d.id = e.department_id WHERE e.status != 'left' AND e.role != 'legal' ORDER BY e.code")];
}
