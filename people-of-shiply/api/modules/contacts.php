<?php
// People of Shiply: contact details of every person, structured.
// Primary and secondary personal mobile, personal email, WhatsApp, the work email (HR confirms a change, profile.php),
// the company phone (from the SIM or phone they hold in custody, or typed by HR), and up to three emergency contacts.
// Who sees what: the person, HR and the CEO see everything; the line managers above see work contacts and emergency
// contacts; everyone else (org chart, directory) sees only the work email and the company phone.
declare(strict_types=1);

const EMERGENCY_RELATIONS = ['father', 'mother', 'spouse', 'brother', 'sister', 'son', 'daughter', 'friend', 'other'];
const EMERGENCY_MAX = 3;

/** Called from migrate(): the new columns and the emergency contacts table. */
function contactsMigrate(): void {
  $pk = isMysql() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
  $engine = isMysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
  addColumn('employees', 'mobile2', 'VARCHAR(255)');          // second personal mobile (encrypted)
  addColumn('employees', 'personal_email', 'VARCHAR(255)');   // personal email (encrypted); "email" stays the work email
  addColumn('employees', 'whatsapp', 'VARCHAR(40)');          // WhatsApp number when it is not the primary mobile
  addColumn('employees', 'whatsapp_same', 'INT DEFAULT 1');   // 1: WhatsApp is on the primary mobile
  addColumn('employees', 'company_phone', 'VARCHAR(40)');     // a company number typed by HR when no SIM or phone is tracked in custody
  db()->exec("CREATE TABLE IF NOT EXISTS emergency_contacts (id $pk, employee_id INT NOT NULL, name VARCHAR(150) NOT NULL, relation VARCHAR(20) DEFAULT 'other',
    phone VARCHAR(255), phone2 VARCHAR(255), is_primary INT DEFAULT 0, notes VARCHAR(500), created_at VARCHAR(20), updated_at VARCHAR(20), updated_by INT)$engine");
  // the old free text emergency contact moves into the first structured contact once, so nothing is lost (the old column is kept as it was)
  if (!setting('contacts_migrated')) {
    foreach (all("SELECT id, emergency_contact FROM employees WHERE emergency_contact IS NOT NULL AND emergency_contact != ''") as $e) {
      if ((int) val('SELECT COUNT(*) FROM emergency_contacts WHERE employee_id = ?', [$e['id']])) continue;
      $txt = trim((string) $e['emergency_contact']); $phone = null;
      if (preg_match('/[+٠-٩۰-۹0-9][٠-٩۰-۹0-9 \-]{7,18}/u', $txt, $m)) $phone = normPhone($m[0], false);
      $name = trim(preg_replace('/[+٠-٩۰-۹0-9][٠-٩۰-۹0-9 \-]{7,18}/u', '', $txt), " \t,،:-") ?: $txt;
      insert('emergency_contacts', ['employee_id' => $e['id'], 'name' => mb_substr($name, 0, 150), 'relation' => 'other', 'phone' => $phone, 'is_primary' => 1,
        'notes' => mb_substr('Moved from the old emergency contact field: ' . $txt, 0, 500), 'created_at' => now(), 'updated_at' => now()]);
    }
    setSetting('contacts_migrated', 1);
  }
  if (setting('contacts') === null) setSetting('contacts', ['manager_sees_mobile' => false]);
}

/* ---------- validation ---------- */
function westernDigits(string $v): string {
  return strtr($v, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
}
/** An Egyptian mobile as 01xxxxxxxxx (01 then 0, 1, 2 or 5, then 8 digits). Accepts Arabic digits, spaces, dashes, +20 and 0020.
    With $egyptOnly false, a foreign number written as +country code is kept as +digits. null when it is not a phone number. */
function normPhone(string $v, bool $egyptOnly = true): ?string {
  $v = westernDigits(trim($v));
  $v = preg_replace('/[\s\-().]/u', '', $v);
  if ($v === '') return null;
  if (str_starts_with($v, '00')) $v = '+' . substr($v, 2);
  if (preg_match('/^\+?20(1[0125]\d{8})$/', $v, $m)) $v = '0' . $m[1];
  elseif (preg_match('/^(1[0125]\d{8})$/', $v, $m)) $v = '0' . $m[1];
  if (preg_match('/^01[0125]\d{8}$/', $v)) return $v;
  if (!$egyptOnly && preg_match('/^\+[1-9]\d{7,14}$/', $v) && !str_starts_with($v, '+20')) return $v;
  return null;
}
function normEmail(string $v): ?string { $v = strtolower(trim(westernDigits($v))); if ($v === '') return ''; return filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : null; }

/* ---------- who sees what ---------- */
/** full: the person, HR, the CEO. manager: a line manager above them. public: everyone else. */
function contactLevel(?array $v, array $e): string {
  if (!$v) return 'public';
  if ((int) $v['id'] === (int) $e['id'] || in_array($v['role'], ['hr', 'ceo'], true)) return 'full';
  if (isAbove($v, $e)) return 'manager';
  return 'public';
}
function contactsEditable(array $v, array $e): bool { return (int) $v['id'] === (int) $e['id'] || in_array($v['role'], ['hr', 'ceo'], true); }
/** Company numbers from the SIM or phone each person holds in custody (one query, kept for the request). */
function companyPhones(): array {
  static $map = null;
  if ($map !== null) return $map;
  $map = [];
  try {
    foreach (all("SELECT c.employee_id, a.phone_number, a.tag, a.type FROM asset_custody c JOIN assets a ON a.id = c.asset_id
      WHERE c.back_on IS NULL AND a.phone_number IS NOT NULL AND a.phone_number != '' ORDER BY a.type = 'sim' DESC, c.id") as $r)
      $map[(int) $r['employee_id']] ??= ['number' => $r['phone_number'], 'source' => 'custody', 'tag' => $r['tag']];
  } catch (Throwable $ex) { }
  return $map;
}
function companyPhoneOf(array $e): ?array {
  $m = companyPhones();
  if (isset($m[(int) $e['id']])) return $m[(int) $e['id']];
  $manual = (string) ($e['company_phone'] ?? '');
  return $manual !== '' ? ['number' => $manual, 'source' => 'manual', 'tag' => null] : null;
}
/** Called from publicEmployee(): personal numbers only for the right people, plus the company phone for everyone. */
function contactsFilter(array $out, array $e, ?array $viewer): array {
  $lvl = contactLevel($viewer, $e);
  $cp = companyPhoneOf($e);
  $out['company_phone_now'] = $cp['number'] ?? null;
  $out['contact_level'] = $lvl;
  if ($lvl !== 'full') {
    unset($out['mobile2'], $out['personal_email'], $out['whatsapp'], $out['whatsapp_same']);
    $mgrMobile = $lvl === 'manager' && !empty((setting('contacts') ?: [])['manager_sees_mobile']);
    if (!$mgrMobile) unset($out['mobile']);
  }
  return $out;
}

/** The contact card of one person, as the reader may see it. */
function contactsCard(array $u, array $e): array {
  $lvl = contactLevel($u, $e);
  $cp = companyPhoneOf($e);
  $c = ['level' => $lvl, 'work_email' => $e['email'] ?: null, 'company_phone' => $cp, 'can_edit' => contactsEditable($u, $e), 'is_self' => (int) $u['id'] === (int) $e['id']];
  if ($lvl === 'full') {
    $c += ['mobile' => $e['mobile'] ?: null, 'mobile2' => $e['mobile2'] ?: null, 'personal_email' => $e['personal_email'] ?: null,
      'whatsapp_same' => (int) ($e['whatsapp_same'] ?? 1) === 1, 'whatsapp' => (int) ($e['whatsapp_same'] ?? 1) === 1 ? ($e['mobile'] ?: null) : ($e['whatsapp'] ?: null),
      'address' => $e['address'] ?: null, 'company_phone_manual' => $e['company_phone'] ?: null,
      'pending_email' => val("SELECT new_value FROM profile_changes WHERE employee_id = ? AND field = 'email' AND status = 'pending' ORDER BY id DESC", [$e['id']])];
    if (in_array($u['role'], ['hr', 'ceo'], true)) $c['duplicates'] = mobileDuplicates((string) $e['mobile'], (int) $e['id']);
  } elseif ($lvl === 'manager' && !empty((setting('contacts') ?: [])['manager_sees_mobile'])) $c['mobile'] = $e['mobile'] ?: null;
  if ($lvl !== 'public') $c['emergency'] = emergencyOf((int) $e['id']);
  if ($lvl !== 'public') $c['missing'] = ['mobile' => !$e['mobile'], 'emergency' => !(int) val('SELECT COUNT(*) FROM emergency_contacts WHERE employee_id = ?', [$e['id']])];
  return $c;
}
function emergencyOf(int $empId): array {
  return array_map(fn($r) => ['id' => (int) $r['id'], 'name' => $r['name'], 'relation' => $r['relation'], 'phone' => $r['phone'], 'phone2' => $r['phone2'], 'is_primary' => (int) $r['is_primary'] === 1, 'notes' => $r['notes']],
    all('SELECT * FROM emergency_contacts WHERE employee_id = ? ORDER BY is_primary DESC, id', [$empId]));
}
/** Codes of other active people with the same primary mobile. */
function mobileDuplicates(string $mobile, int $exceptId): array {
  if ($mobile === '') return [];
  return array_column(all("SELECT code FROM employees WHERE mobile = ? AND id != ? AND status != 'left'", [$mobile, $exceptId]), 'code');
}

/** The change log keeps private values (stored encrypted) only as their last characters. */
function logValue(string $k, string $v): string {
  if ($v === '') return '';
  if (in_array($k, ['mobile2', 'personal_email', 'phone'], true)) return '•••' . mb_substr($v, -3);
  return mb_substr($v, 0, 300);
}

function a_contacts(): array {
  $u = requireUser();
  $e = employeeRow((int) arg('employee_id', $u['id']));
  if ($e['status'] === 'left' && !canSeeEmployee($u, $e)) fail('not_allowed', 403);
  // the directory card (work email and company phone) is for everyone in the company; the rest follows contactLevel()
  if ($e['role'] === 'legal' && !hasRole($u, 'hr', 'ceo') && (int) $e['id'] !== (int) $u['id']) fail('not_allowed', 403);
  return ['contacts' => contactsCard($u, $e), 'relations' => EMERGENCY_RELATIONS, 'max' => EMERGENCY_MAX];
}

/** Save contact details: the person (directly, logged; a new work email waits for HR), or HR and the CEO for anyone. */
function a_contactsSave(): array {
  $u = requireUser();
  $e = employeeRow((int) arg('employee_id', $u['id']));
  need(contactsEditable($u, $e));
  $self = (int) $e['id'] === (int) $u['id'];
  if (!$self && $e['role'] === 'ceo' && $u['role'] !== 'ceo') fail('ceo_only', 403);
  $in = (array) arg('contacts', []);
  $row = [];
  if (array_key_exists('mobile', $in)) { $m = normPhone((string) $in['mobile']); if ($m === null) fail(trim((string) $in['mobile']) === '' ? 'missing_mobile' : 'bad_phone'); $row['mobile'] = $m; }
  if (array_key_exists('mobile2', $in)) { $v = trim((string) $in['mobile2']); if ($v === '') $row['mobile2'] = null; else { $m = normPhone($v, false); if ($m === null) fail('bad_phone2'); $row['mobile2'] = $m; } }
  if (array_key_exists('personal_email', $in)) { $m = normEmail((string) $in['personal_email']); if ($m === null) fail('bad_personal_email'); $row['personal_email'] = $m === '' ? null : $m; }
  if (array_key_exists('whatsapp_same', $in)) $row['whatsapp_same'] = $in['whatsapp_same'] ? 1 : 0;
  if (array_key_exists('whatsapp', $in)) { $v = trim((string) $in['whatsapp']); if ($v === '') $row['whatsapp'] = null; else { $m = normPhone($v, false); if ($m === null) fail('bad_whatsapp'); $row['whatsapp'] = $m; } }
  if (($row['whatsapp_same'] ?? null) === 1) $row['whatsapp'] = null;
  if (($row['whatsapp_same'] ?? null) === 0 && empty($row['whatsapp'] ?? $e['whatsapp'])) fail('bad_whatsapp');
  if (array_key_exists('address', $in)) $row['address'] = mb_substr(trim((string) $in['address']), 0, 300) ?: null;
  if (array_key_exists('company_phone', $in) && in_array($u['role'], ['hr', 'ceo'], true) && !$self) {
    $v = trim((string) $in['company_phone']); if ($v === '') $row['company_phone'] = null; else { $m = normPhone($v); if ($m === null) fail('bad_company_phone'); $row['company_phone'] = $m; }
  }
  $changed = [];
  foreach ($row as $k => $v) if ((string) ($e[$k] ?? '') !== (string) ($v ?? '')) $changed[$k] = $v;
  if ($changed) {
    update('employees', (int) $e['id'], $changed);
    foreach ($changed as $k => $v) if (in_array($k, ['mobile', 'mobile2', 'personal_email', 'whatsapp', 'address', 'company_phone'], true))
      insert('profile_changes', ['employee_id' => $e['id'], 'field' => $k, 'old_value' => logValue($k, (string) ($e[$k] ?? '')), 'new_value' => logValue($k, (string) ($v ?? '')), 'status' => 'applied', 'created_at' => now(), 'decided_by' => $self ? null : $u['id'], 'decided_at' => $self ? null : now()]);
    audit($self ? 'contacts_self_update' : 'contacts_updated', $e['code'], array_keys($changed));
  }
  // the work email: the person asks and HR confirms (notices go there); HR and the CEO change it directly
  $pending = null;
  if (array_key_exists('email', $in)) {
    $m = normEmail((string) $in['email']); if ($m === null) fail('bad_email');
    if ($m !== '' && $m !== strtolower((string) $e['email'])) {
      if (val('SELECT COUNT(*) FROM employees WHERE LOWER(email) = ? AND id != ?', [$m, $e['id']])) fail('email_taken');
      if ($self) {
        q("UPDATE profile_changes SET status = 'replaced', decided_at = ? WHERE employee_id = ? AND field = 'email' AND status = 'pending'", [now(), $e['id']]);
        insert('profile_changes', ['employee_id' => $e['id'], 'field' => 'email', 'old_value' => $e['email'], 'new_value' => $m, 'status' => 'pending', 'created_at' => now()]);
        foreach (all("SELECT id FROM employees WHERE role IN ('hr','ceo') AND status != 'left' AND id != ?", [$e['id']]) as $h)
          notify((int) $h['id'], tx('New email to confirm: ' . nameEn($e), 'تأكيد إيميل جديد: ' . nameAr($e)), tx($e['code'] . ' asked to change their work email to ' . $m . '. Please confirm it.', $e['code'] . ' طلب يغير إيميل الشغل لـ ' . $m . '. أكده من فضلك'), '#/people/' . $e['id']);
        $pending = $m;
      } else {
        update('employees', (int) $e['id'], ['email' => $m, 'slack_id' => null]);
        insert('profile_changes', ['employee_id' => $e['id'], 'field' => 'email', 'old_value' => $e['email'], 'new_value' => $m, 'status' => 'applied', 'created_at' => now(), 'decided_by' => $u['id'], 'decided_at' => now()]);
        audit('contacts_updated', $e['code'], ['email']);
        $changed['email'] = $m;
      }
    }
  }
  $dupes = isset($changed['mobile']) ? mobileDuplicates((string) $changed['mobile'], (int) $e['id']) : [];
  if ($dupes && $self) notifyRole('hr', tx('Same mobile as a colleague: ' . nameEn($e), 'نفس موبايل زميل: ' . nameAr($e)), tx($e['code'] . ' now has the same mobile as ' . implode(', ', $dupes) . '. Please check.', $e['code'] . ' بقى عنده نفس موبايل ' . implode('، ', $dupes) . '. راجعه من فضلك'), '#/people/' . $e['id']);
  return ['changed' => array_keys($changed), 'pending_email' => $pending, 'duplicates' => $dupes, 'contacts' => contactsCard($u, employeeRow((int) $e['id']))];
}

function a_emergencySave(): array {
  $u = requireUser();
  $e = employeeRow((int) arg('employee_id', $u['id']));
  need(contactsEditable($u, $e));
  $id = (int) arg('id', 0);
  $old = $id ? one('SELECT * FROM emergency_contacts WHERE id = ? AND employee_id = ?', [$id, $e['id']]) : null;
  if ($id && !$old) fail('not_found', 404);
  $name = str('name', 150); if ($name === '') fail('missing_name');
  $rel = str('relation', 20); if (!in_array($rel, EMERGENCY_RELATIONS, true)) fail('bad_relation');
  $phone = normPhone(str('phone', 40), false); if ($phone === null) fail(str('phone', 40) === '' ? 'missing_phone' : 'bad_phone');
  $p2 = str('phone2', 40); $phone2 = null; if ($p2 !== '') { $phone2 = normPhone($p2, false); if ($phone2 === null) fail('bad_phone2'); }
  $count = (int) val('SELECT COUNT(*) FROM emergency_contacts WHERE employee_id = ?', [$e['id']]);
  if (!$id && $count >= EMERGENCY_MAX) fail('too_many_contacts');
  $primary = arg('is_primary') ? 1 : 0;
  if (!$count || ($old && (int) $old['is_primary'] === 1 && $count === 1)) $primary = 1; // there is always one primary
  $row = ['name' => $name, 'relation' => $rel, 'phone' => $phone, 'phone2' => $phone2, 'notes' => str('notes', 500) ?: null, 'is_primary' => $primary, 'updated_at' => now(), 'updated_by' => $u['id']];
  if ($primary) q('UPDATE emergency_contacts SET is_primary = 0 WHERE employee_id = ?', [$e['id']]);
  if ($id) update('emergency_contacts', $id, $row); else $id = insert('emergency_contacts', $row + ['employee_id' => $e['id'], 'created_at' => now()]);
  if (!(int) val('SELECT COUNT(*) FROM emergency_contacts WHERE employee_id = ? AND is_primary = 1', [$e['id']])) q('UPDATE emergency_contacts SET is_primary = 1 WHERE id = ?', [$id]);
  insert('profile_changes', ['employee_id' => $e['id'], 'field' => 'emergency', 'old_value' => $old ? $old['name'] . ' ' . logValue('phone', (string) $old['phone']) : '', 'new_value' => $name . ' ' . logValue('phone', $phone), 'status' => 'applied', 'created_at' => now()]);
  audit('emergency_contact_saved', $e['code'], ['id' => $id, 'relation' => $rel]);
  return ['id' => $id, 'emergency' => emergencyOf((int) $e['id'])];
}
function a_emergencyDelete(): array {
  $u = requireUser();
  $c = one('SELECT * FROM emergency_contacts WHERE id = ?', [(int) arg('id')]); if (!$c) fail('not_found', 404);
  $e = employeeRow((int) $c['employee_id']);
  need(contactsEditable($u, $e));
  q('DELETE FROM emergency_contacts WHERE id = ?', [$c['id']]);
  if ((int) $c['is_primary'] === 1) { $n = val('SELECT id FROM emergency_contacts WHERE employee_id = ? ORDER BY id LIMIT 1', [$e['id']]); if ($n) q('UPDATE emergency_contacts SET is_primary = 1 WHERE id = ?', [$n]); }
  insert('profile_changes', ['employee_id' => $e['id'], 'field' => 'emergency', 'old_value' => $c['name'] . ' ' . logValue('phone', (string) $c['phone']), 'new_value' => '', 'status' => 'applied', 'created_at' => now()]);
  audit('emergency_contact_deleted', $e['code'], ['id' => (int) $c['id']]);
  return ['emergency' => emergencyOf((int) $e['id'])];
}

/** People with no primary mobile or no emergency contact (HR and the CEO), plus mobiles shared by two active people. */
function contactsMissingRows(): array {
  $rows = all("SELECT e.id, e.code, e.name, e.name_ar, e.title, e.mobile, e.hire_date, (SELECT COUNT(*) FROM emergency_contacts x WHERE x.employee_id = e.id) AS ec
    FROM employees e WHERE e.status != 'left' AND e.role NOT IN ('legal') AND e.code != 'ADMIN' ORDER BY e.code");
  $out = [];
  foreach ($rows as $r) {
    if ($r['mobile'] && (int) $r['ec'] > 0) continue;
    $out[] = ['id' => (int) $r['id'], 'code' => $r['code'], 'name' => $r['name'], 'name_ar' => $r['name_ar'], 'title' => $r['title'], 'no_mobile' => !$r['mobile'], 'no_emergency' => !(int) $r['ec']];
  }
  return $out;
}
function a_contactsMissing(): array {
  $u = requireUser(); need(hasRole($u, 'hr', 'ceo'));
  $dupes = all("SELECT mobile, COUNT(*) AS n FROM employees WHERE status != 'left' AND mobile IS NOT NULL AND mobile != '' GROUP BY mobile HAVING COUNT(*) > 1");
  $shared = [];
  foreach ($dupes as $d) $shared[] = ['mobile' => $d['mobile'], 'people' => all("SELECT id, code, name, name_ar FROM employees WHERE mobile = ? AND status != 'left' ORDER BY code", [$d['mobile']])];
  return ['missing' => contactsMissingRows(), 'shared' => $shared];
}

/** The company directory: work email and company phone of everyone (anyone signed in). */
function a_directory(): array {
  requireUser();
  $rows = all("SELECT e.id, e.code, e.name, e.name_ar, e.title, e.email, e.company_phone, d.name AS dept, d.name_ar AS dept_ar FROM employees e LEFT JOIN departments d ON d.id = e.department_id
    WHERE e.status != 'left' AND e.role != 'legal' AND e.code != 'ADMIN' ORDER BY e.code");
  return ['people' => array_map(fn($r) => ['id' => (int) $r['id'], 'code' => $r['code'], 'name' => $r['name'], 'name_ar' => $r['name_ar'], 'title' => $r['title'], 'dept' => $r['dept'], 'dept_ar' => $r['dept_ar'],
    'work_email' => $r['email'] ?: null, 'company_phone' => companyPhoneOf($r)['number'] ?? null], $rows)];
}

/** For you to do (HR): one line for everyone whose contacts are missing. */
function contactsTodo(array $u, callable $add): void {
  if ($u['role'] === 'hr') {
    $n = count(contactsMissingRows());
    if ($n) $add('contacts', tx($n . ' people have no mobile or no emergency contact', $n . ' زميل ناقصهم موبايل أو رقم طوارئ'), null, '#/contacts', 6);
  }
}

/** Import: the contact columns of one row ($r raw values, $row the clean row, $e adds an error). */
function importContacts(array $r, array &$row, callable $e): void {
  foreach (['mobile2' => 'second mobile', 'whatsapp' => 'WhatsApp number'] as $k => $label) if (($r[$k] ?? '') !== '') {
    $m = normPhone($r[$k], false); if ($m === null) $e('The ' . $label . ' is not right', ($k === 'mobile2' ? 'الموبايل التاني' : 'رقم الواتساب') . ' مش مظبوط'); else $row[$k] = $m;
  }
  if (isset($row['whatsapp'])) $row['whatsapp_same'] = $row['whatsapp'] === ($row['mobile'] ?? null) ? 1 : 0;
  if (($r['personal_email'] ?? '') !== '') { $m = normEmail($r['personal_email']); if (!$m) $e('The personal email is not right', 'الإيميل الشخصي مش مظبوط'); else $row['personal_email'] = $m; }
  if (($r['emergency_name'] ?? '') !== '' || ($r['emergency_phone'] ?? '') !== '') {
    $rel = strtolower(trim((string) ($r['emergency_relation'] ?? ''))) ?: 'other';
    $relAr = ['أب' => 'father', 'الأب' => 'father', 'أم' => 'mother', 'الأم' => 'mother', 'زوج' => 'spouse', 'زوجة' => 'spouse', 'أخ' => 'brother', 'أخت' => 'sister', 'صديق' => 'friend'];
    $rel = $relAr[$rel] ?? $rel;
    $p = normPhone((string) ($r['emergency_phone'] ?? ''), false);
    if (($r['emergency_name'] ?? '') === '') $e('The emergency contact name is missing', 'اسم رقم الطوارئ ناقص');
    elseif ($p === null) $e('The emergency phone is not right', 'رقم الطوارئ مش مظبوط');
    elseif (!in_array($rel, EMERGENCY_RELATIONS, true)) $e('Emergency relation is one of: ' . implode(', ', EMERGENCY_RELATIONS), 'صلة القرابة واحدة من: ' . implode('، ', EMERGENCY_RELATIONS));
    else $row['_emergency'] = ['name' => mb_substr($r['emergency_name'], 0, 150), 'relation' => $rel, 'phone' => $p];
  }
}
function importContactsSave(int $empId, ?array $em): void {
  if ($em) insert('emergency_contacts', $em + ['employee_id' => $empId, 'is_primary' => 1, 'created_at' => now(), 'updated_at' => now()]);
}

/** Invented demo numbers (all fake, 0100000xxxx style). */
function contactsSeed(): void {
  $id = fn(string $code) => (int) val('SELECT id FROM employees WHERE code = ?', [$code]);
  $n = 0;
  foreach (['S-001', 'S-002', 'S-003', 'S-004', 'S-005', 'S-006', 'S-007', 'S-009', 'S-010'] as $c)
    update('employees', $id($c), ['mobile' => '0100000' . sprintf('%04d', 1001 + $n++), 'personal_email' => strtolower(str_replace('-', '', $c)) . '.home@example.com']);
  update('employees', $id('S-004'), ['mobile2' => '01200001004', 'whatsapp_same' => 0, 'whatsapp' => '01200001004']);
  update('employees', $id('S-002'), ['email' => 'mona.adel@shiply.example']);
  update('employees', $id('S-005'), ['email' => 'omar.khaled@shiply.example']);
  $rel = [['S-001', 'Laila Mansour (demo)', 'spouse', '01000009001'], ['S-002', 'Adel Fahmy (demo)', 'father', '01000009002'], ['S-004', 'Samir Fouad (demo)', 'brother', '01000009004'],
    ['S-005', 'Khaled Omar (demo)', 'father', '01000009005'], ['S-005', 'Hoda Ali (demo)', 'mother', '01000009015'], ['S-006', 'Rania Hassan (demo)', 'sister', '01000009006'],
    ['S-007', 'Tarek Youssef (demo)', 'father', '01000009007'], ['S-010', 'Mostafa Ali (demo)', 'father', '01000009010']];
  $seen = [];
  foreach ($rel as [$c, $name, $r, $p]) {
    insert('emergency_contacts', ['employee_id' => $id($c), 'name' => $name, 'relation' => $r, 'phone' => $p, 'is_primary' => isset($seen[$c]) ? 0 : 1, 'created_at' => now(), 'updated_at' => now()]);
    $seen[$c] = 1;
  }
  setSetting('contacts_migrated', 1);
}
