<?php
// People of Shiply: database tables (works on SQLite and MySQL)
declare(strict_types=1);

function migrate(): void {
  $pk = isMysql() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
  $txt = 'TEXT';
  $engine = isMysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
  $tables = [
    "settings (id $pk, k VARCHAR(100) NOT NULL UNIQUE, v $txt)",
    "sites (id $pk, name VARCHAR(150) NOT NULL, kind VARCHAR(20) DEFAULT 'office', lat DOUBLE, lng DOUBLE, radius INT DEFAULT 100, active INT DEFAULT 1)",
    "departments (id $pk, name VARCHAR(150) NOT NULL, name_ar VARCHAR(150))",
    "employees (id $pk, code VARCHAR(30) NOT NULL UNIQUE, name VARCHAR(150) NOT NULL, name_ar VARCHAR(150), title VARCHAR(150), department_id INT, manager_id INT,
      role VARCHAR(30) DEFAULT 'employee', email VARCHAR(190), mobile VARCHAR(40), national_id VARCHAR(30), birth_date VARCHAR(10), address VARCHAR(300),
      emergency_contact VARCHAR(200), gender VARCHAR(10), hire_date VARCHAR(10), contract_type VARCHAR(30) DEFAULT 'full_time', probation_months INT DEFAULT 3,
      probation_end VARCHAR(10), status VARCHAR(20) DEFAULT 'probation', site_id INT, field_work INT DEFAULT 0, shift_start VARCHAR(5) DEFAULT '09:00',
      shift_end VARCHAR(5) DEFAULT '17:00', basic DOUBLE DEFAULT 0, allowances DOUBLE DEFAULT 0, insured_wage DOUBLE DEFAULT 0, bank_account VARCHAR(60),
      disability INT DEFAULT 0, carried_leave DOUBLE DEFAULT 0, contract_signed INT DEFAULT 0, pin_hash VARCHAR(255), activation_code VARCHAR(20),
      lang VARCHAR(2) DEFAULT 'en', created_at VARCHAR(20), left_at VARCHAR(10))",
    "policies (id $pk, title VARCHAR(200) NOT NULL, title_ar VARCHAR(200), body $txt, body_ar $txt, category VARCHAR(60), version INT DEFAULT 1,
      published_at VARCHAR(20), published_by INT, active INT DEFAULT 1)",
    "policy_acks (id $pk, policy_id INT NOT NULL, version INT NOT NULL, employee_id INT NOT NULL, acked_at VARCHAR(20))",
    "doc_templates (id $pk, tkey VARCHAR(60) NOT NULL UNIQUE, title VARCHAR(200), title_ar VARCHAR(200), prefix VARCHAR(10), body $txt,
      signers VARCHAR(100), unlocks VARCHAR(100), active INT DEFAULT 1)",
    "documents (id $pk, number VARCHAR(40) NOT NULL, revision INT DEFAULT 1, tkey VARCHAR(60), title VARCHAR(200), employee_id INT, request_id INT,
      body $txt, status VARCHAR(20) DEFAULT 'waiting', issued_by INT, issued_at VARCHAR(20), signed_file VARCHAR(255), signed_mime VARCHAR(80),
      uploaded_by INT, uploaded_at VARCHAR(20), verified_by INT, verified_at VARCHAR(20), reject_reason VARCHAR(500), reminded_at VARCHAR(20), meta $txt)",
    "requests (id $pk, type VARCHAR(30) NOT NULL, employee_id INT NOT NULL, data $txt, status VARCHAR(20) DEFAULT 'pending', step INT DEFAULT 0,
      chain $txt, created_at VARCHAR(20), updated_at VARCHAR(20), created_by INT)",
    "request_actions (id $pk, request_id INT NOT NULL, actor_id INT, action VARCHAR(30), note VARCHAR(1000), at VARCHAR(20))",
    "attendance (id $pk, employee_id INT NOT NULL, day VARCHAR(10) NOT NULL, check_in VARCHAR(20), check_out VARCHAR(20), in_lat DOUBLE, in_lng DOUBLE,
      in_site_id INT, in_distance INT, in_accuracy INT, out_lat DOUBLE, out_lng DOUBLE, out_distance INT, selfie VARCHAR(255), late_minutes INT DEFAULT 0,
      flags VARCHAR(200), source VARCHAR(20) DEFAULT 'app', note VARCHAR(300))",
    "holidays (id $pk, day VARCHAR(10) NOT NULL, name VARCHAR(150), name_ar VARCHAR(150))",
    "notifications (id $pk, employee_id INT NOT NULL, title VARCHAR(300), body VARCHAR(1000), link VARCHAR(200), read_at VARCHAR(20), created_at VARCHAR(20))",
    "announcements (id $pk, title VARCHAR(300), body $txt, pinned INT DEFAULT 0, created_by INT, created_at VARCHAR(20))",
    "checklists (id $pk, kind VARCHAR(20), employee_id INT NOT NULL, item VARCHAR(300), owner_role VARCHAR(30), done_by INT, done_at VARCHAR(20), due VARCHAR(10))",
    "audit (id $pk, at VARCHAR(20), actor_id INT, action VARCHAR(80), target VARCHAR(120), detail $txt, ip VARCHAR(60))",
    "deals (id $pk, number VARCHAR(30) NOT NULL UNIQUE, client VARCHAR(200), owner_id INT, status VARCHAR(20) DEFAULT 'draft', data $txt, contract_no VARCHAR(30),
      revision INT DEFAULT 1, locked INT DEFAULT 0, approval_request INT, issued_at VARCHAR(20), issued_by INT, signed_file VARCHAR(300), signed_mime VARCHAR(60),
      uploaded_at VARCHAR(20), verified_at VARCHAR(20), verified_by INT, reject_reason $txt, created_at VARCHAR(20), updated_at VARCHAR(20))",
    "leads (id $pk, number VARCHAR(30) NOT NULL UNIQUE, company VARCHAR(200) NOT NULL, contact_name VARCHAR(150), phone VARCHAR(40), email VARCHAR(190),
      city VARCHAR(100), business_type VARCHAR(100), monthly_volume INT, source VARCHAR(30) DEFAULT 'manual', stage VARCHAR(20) DEFAULT 'new', owner_id INT,
      next_action VARCHAR(300), next_action_at VARCHAR(10), reminded_on VARCHAR(10), lost_reason VARCHAR(300), message $txt, deal_id INT, ip VARCHAR(60),
      created_by INT, created_at VARCHAR(20), updated_at VARCHAR(20))",
    "employee_papers (id $pk, employee_id INT NOT NULL, pkey VARCHAR(40) NOT NULL, file VARCHAR(300), mime VARCHAR(60), fields $txt, scan_status VARCHAR(20) DEFAULT 'missing',
      uploaded_at VARCHAR(20), uploaded_by INT, checked_at VARCHAR(20), checked_by INT, reject_reason VARCHAR(300), received_at VARCHAR(20), received_by INT,
      paper_no VARCHAR(40), reminded_on VARCHAR(10))",
    "lead_activities (id $pk, lead_id INT NOT NULL, kind VARCHAR(20) DEFAULT 'note', body $txt, actor_id INT, at VARCHAR(20))",
    "kpi_values (id $pk, month VARCHAR(7) NOT NULL, employee_id INT NOT NULL, metric VARCHAR(60) NOT NULL, value DOUBLE, target DOUBLE, uploaded_by INT, at VARCHAR(20))",
    "payroll_runs (id $pk, month VARCHAR(7) NOT NULL UNIQUE, status VARCHAR(20) DEFAULT 'draft', request_id INT, totals $txt, created_by INT, created_at VARCHAR(20),
      approved_by INT, approved_at VARCHAR(20), paid_at VARCHAR(20), updated_at VARCHAR(20))",
    "payroll_lines (id $pk, run_id INT NOT NULL, employee_id INT NOT NULL, data $txt, adjustments $txt)",
    "speakup_reports (id $pk, ref VARCHAR(30) NOT NULL UNIQUE, key_hash VARCHAR(255), reporter_id INT, kind VARCHAR(30), about VARCHAR(300), body $txt,
      happened VARCHAR(10), ceo_only INT DEFAULT 0, status VARCHAR(20) DEFAULT 'new', outcome $txt, created_at VARCHAR(20), updated_at VARCHAR(20))",
    "speakup_messages (id $pk, report_id INT NOT NULL, who VARCHAR(10), author_id INT, body $txt, at VARCHAR(20))",
    "client_activities (id $pk, deal_id INT NOT NULL, kind VARCHAR(20) DEFAULT 'note', body $txt, actor_id INT, at VARCHAR(20))",
    "merchant_months (id $pk, month VARCHAR(7) NOT NULL, deal_id INT NOT NULL, shipments INT DEFAULT 0, revenue DOUBLE DEFAULT 0, uploaded_by INT, at VARCHAR(20))",
    "warnings (id $pk, employee_id INT NOT NULL, step VARCHAR(20) NOT NULL, reason $txt, issued_by INT, issued_at VARCHAR(20), acked_at VARCHAR(20), expires_on VARCHAR(10), status VARCHAR(20) DEFAULT 'active')",
    // a case for every disciplinary matter: report, the employee's response, the decision and the appeal, all with one number
    "policy_versions (id $pk, policy_id INT NOT NULL, version INT NOT NULL, title VARCHAR(200), title_ar VARCHAR(200), body $txt, body_ar $txt, published_at VARCHAR(20), published_by INT)",
    "cases (id $pk, number VARCHAR(20) NOT NULL UNIQUE, ref VARCHAR(80), employee_id INT NOT NULL, kind VARCHAR(20) NOT NULL, item VARCHAR(40), title VARCHAR(300),
      report $txt, evidence $txt, amount DOUBLE DEFAULT 0, deduct_from VARCHAR(7), status VARCHAR(20) DEFAULT 'awaiting_response', auto INT DEFAULT 0, escalated INT DEFAULT 0,
      response $txt, responded_at VARCHAR(20), response_due VARCHAR(10), decision VARCHAR(30), decision_note $txt, decided_by INT, decided_at VARCHAR(20), warning_id INT,
      appeal $txt, appealed_at VARCHAR(20), appeal_due VARCHAR(10), appeal_decision VARCHAR(20), appeal_note $txt, appeal_by INT, appeal_role VARCHAR(10), appeal_decided_at VARCHAR(20),
      opened_by INT, created_at VARCHAR(20), updated_at VARCHAR(20))",
    // dated work pattern history: the schedule that applies from from_day on (until the next row)
    "employee_schedules (id $pk, employee_id INT NOT NULL, schedule VARCHAR(20), from_day VARCHAR(10) NOT NULL, set_by INT, set_at VARCHAR(20))",
  ];
  foreach ($tables as $t) db()->exec("CREATE TABLE IF NOT EXISTS $t$engine");
  // columns added after the first release
  addColumn('employees', 'slack_id', 'VARCHAR(40)');
  addColumn('employees', 'level', 'VARCHAR(10)');
  addColumn('deals', 'lead_id', 'INT');
  addColumn('deals', 'am_id', 'INT');
  addColumn('deals', 'next_action', 'VARCHAR(300)');
  addColumn('deals', 'next_action_at', 'VARCHAR(10)');
  addColumn('deals', 'next_reminded', 'VARCHAR(10)');                 // account manager who looks after the merchant
  addColumn('employees', 'job_key', 'VARCHAR(40)');
  addColumn('announcements', 'title_ar', 'VARCHAR(300)');    // an announcement in both languages; each reader sees their own
  addColumn('announcements', 'body_ar', 'TEXT');
  addColumn('employees', 'track_attendance', 'INT DEFAULT 1'); // 0: not expected to check in (CEO, people the system cannot follow)
  addColumn('policies', 'audience', 'TEXT');                  // who a policy is for; empty means everyone   // job title from the catalogue (sets the grade)
  addColumn('employees', 'schedule', 'VARCHAR(20)');  // ground, office or flex (settings > schedules)
  addColumn('employees', 'on_call', 'INT DEFAULT 0'); // reachable on a day off for emergencies (unpaid)
  addColumn('employees', 'pay_plan', 'TEXT');         // own commission, KPI weights and bonus share (JSON)
  addColumn('payroll_lines', 'bank_account', 'VARCHAR(80)');
  addColumn('employees', 'extra_perms', 'TEXT'); // powers the CEO gave this one person on top of their role (JSON list)
  securityMigrate();
  addColumn('leads', 'revenue_per_shipment', 'DECIMAL(12,2)'); // what Shiply earns on each shipment (EGP), for expected revenue // frozen when the run is sent for approval
  // every person starts with one schedule row from their hire date (people added before the history existed)
  foreach (all('SELECT * FROM employees WHERE id NOT IN (SELECT employee_id FROM employee_schedules)') as $e)
    insert('employee_schedules', ['employee_id' => $e['id'], 'schedule' => scheduleOf($e)['key'], 'from_day' => $e['hire_date'] ?: '2000-01-01', 'set_at' => now()]);
  // requests: files attached, reminders and escalation of approvals left waiting, delegation, profile self service, email notices
  addColumn('requests', 'step_at', 'VARCHAR(20)');        // when the current step started waiting
  addColumn('requests', 'reminded_step', 'INT');          // the step whose approver was already reminded
  addColumn('requests', 'esc', 'TEXT');                   // extra approvers for the current step after escalation (JSON list of steps)
  addColumn('requests', 'esc_level', 'INT DEFAULT 0');
  addColumn('request_actions', 'on_behalf', 'INT');       // a delegate acted for this approver
  addColumn('employees', 'notify_email', 'INT DEFAULT 0'); // the person chose email for important notifications
  foreach (["request_files (id $pk, request_id INT NOT NULL, file VARCHAR(255) NOT NULL, mime VARCHAR(80), name VARCHAR(200), size INT, uploaded_by INT, uploaded_at VARCHAR(20))",
    "delegations (id $pk, employee_id INT NOT NULL, delegate_id INT NOT NULL, from_day VARCHAR(10) NOT NULL, to_day VARCHAR(10) NOT NULL, note VARCHAR(300), created_at VARCHAR(20), created_by INT, cancelled_at VARCHAR(20), cancelled_by INT)",
    "profile_changes (id $pk, employee_id INT NOT NULL, field VARCHAR(40) NOT NULL, old_value VARCHAR(300), new_value VARCHAR(300), status VARCHAR(20) NOT NULL, created_at VARCHAR(20), decided_by INT, decided_at VARCHAR(20), note VARCHAR(300))",
  ] as $t) db()->exec("CREATE TABLE IF NOT EXISTS $t$engine");
  if (function_exists('hrplusMigrate')) hrplusMigrate(); // contracts, custody, reviews, training, hiring, templates, client contacts (modules/hrplus.php)
  if (function_exists('mailboxMigrate')) mailboxMigrate();   // company mailboxes (Zoho Mail or mailcow): the mailbox state of each person (modules/mailbox.php)
  if (function_exists('contactsMigrate')) contactsMigrate(); // structured contact details and emergency contacts (modules/contacts.php)
  if (function_exists('custodyMigrate')) custodyMigrate();   // custody receipts, signed scans, item issues and history (modules/custody.php)
  if (function_exists('legalMigrate')) legalMigrate(); // contracts register, contract files, template library, the lawyer (modules/legal.php)
  if (function_exists('pushMigrate')) pushMigrate(); // phone alerts (modules/push.php)
  if (function_exists('hubMigrate')) hubMigrate(); // policy lifecycle, categories and the knowledge hub (modules/hub.php)
  foreach (['rotaMigrate', 'dailyMigrate'] as $fn) if (function_exists($fn)) $fn();
  if (function_exists('recruitMigrate')) recruitMigrate(); // careers page, interviews, online offer letters, candidate messages (modules/recruit.php)
  if (function_exists('overtimeMigrate')) overtimeMigrate(); // overtime in the contract, recorded automatically from attendance (modules/overtime.php) // rest days and rotas (rota.php); import, field trust, email rules, offline check ins (daily.php)
  foreach (['ix_att' => ['attendance', 'employee_id, day'], 'ix_req' => ['requests', 'employee_id, status'],
    'ix_notif' => ['notifications', 'employee_id, read_at'], 'ix_doc' => ['documents', 'employee_id, status']] as $n => [$t, $c]) addIndex($n, $t, $c);
  // MySQL TEXT holds only 64 KB (SQLite has no limit): an issued contract with its annexes, a policy or a JSON list can pass that, so MySQL uses MEDIUMTEXT (16 MB)
  if (isMysql()) foreach (all("SELECT table_name AS t, column_name AS c, is_nullable AS n FROM information_schema.columns WHERE table_schema = DATABASE() AND data_type = 'text'") as $r)
    db()->exec("ALTER TABLE `{$r['t']}` MODIFY `{$r['c']}` MEDIUMTEXT" . ($r['n'] === 'NO' ? ' NOT NULL' : ''));
}

/** Add an index once. MySQL has no CREATE INDEX IF NOT EXISTS, so there it is looked up first (before v22 MySQL got no indexes at all). */
function addIndex(string $name, string $table, string $cols, bool $unique = false): void {
  if (isMysql() && val('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?', [$table, $name])) return;
  db()->exec('CREATE ' . ($unique ? 'UNIQUE ' : '') . 'INDEX ' . (isMysql() ? '' : 'IF NOT EXISTS ') . "$name ON $table($cols)");
}

function addColumn(string $table, string $col, string $type): void {
  $cols = isMysql() ? array_column(all("SHOW COLUMNS FROM $table"), 'Field') : array_column(all("PRAGMA table_info($table)"), 'name');
  if (!in_array($col, $cols, true)) db()->exec("ALTER TABLE $table ADD COLUMN $col $type");
}

/** Default rules: every number here is editable in Settings. */
function defaultSettings(): array {
  return [
    'company' => ['name' => 'Shiply', 'name_ar' => 'شيبلي', 'legal_name' => 'Shiply for Logistics Services S.A.E.', 'legal_name_ar' => 'شيبلي للخدمات اللوجستية ش.م.م', 'city' => 'Cairo', 'city_ar' => 'القاهرة', 'address_ar' => '', 'commercial_register' => ''],
    // Work rules. Every value here shows up in the live "Work rules" policy that everyone reads (settings > rules).
    'attendance' => ['grace_minutes' => 15, 'late_allowed_per_month' => 0, 'remind_before_min' => 10, 'remind_after_min' => 15, 'final_remind_min' => 60, 'checkout_remind_min' => 15,
      'selfie_required' => true, 'weekend' => [5, 6], 'go_live' => null, 'ramadan' => ['from' => '', 'to' => '', 'start' => '10:00', 'end' => '15:00']],
    // Work patterns. weekend: 0 Sunday .. 5 Friday, 6 Saturday. flex = no fixed start time, a weekly number of hours instead.
    'schedules' => [
      'ground' => ['label' => 'Operations on the ground', 'label_ar' => 'العمليات الميدانية', 'weekend' => [5], 'flex' => false, 'weekly_hours' => 48],
      'office' => ['label' => 'Office', 'label_ar' => 'المكتب', 'weekend' => [5, 6], 'flex' => false, 'weekly_hours' => 40],
      'flex' => ['label' => 'Flexible hours (sales)', 'label_ar' => 'مواعيد مرنة (المبيعات)', 'weekend' => [5, 6], 'flex' => true, 'weekly_hours' => 40],
    ],
    'on_call' => ['day' => 6, 'paid' => false, 'note' => 'Emergencies only: keep your phone reachable. Not a working day and not paid.', 'note_ar' => 'للطوارئ بس: خلي موبايلك متاح. مش يوم شغل ومش مدفوع.'],
    // annual_days after probation; the legal minimums (10 years or age 50, disability) stay as a floor for the lawyer to confirm
    'leave' => ['annual_days' => 21, 'after_probation' => true, 'notice_days' => 5, 'senior_days' => 30, 'senior_years' => 10, 'senior_age' => 50, 'disability_days' => 45,
      'casual_days' => 7, 'casual_max_at_once' => 2, 'sick_certificate' => true, 'sick_days' => null, 'sick_pay' => '', 'unpaid_max_days' => null, 'emergency_max_days' => null,
      'ceo_final' => true, 'carry_max' => 7, 'carry_expiry_months' => 3, 'sick_note_after_days' => 1],
    'probation' => ['months' => 3, 'alert_days_before' => 30],
    // approvals left waiting: a reminder to the approver, then escalation one level up (their manager, then HR, then the CEO); working days
    'approvals' => ['remind_after_days' => 2, 'escalate_after_days' => 4],
    'documents' => ['remind_owner_days' => 3, 'remind_manager_days' => 7],
    'crm' => ['auto_assign' => true, 'public_form' => true, 'stale_days' => 7],
    'slack' => ['enabled' => false],
    'two_step' => ['roles' => ['ceo', 'finance', 'hr']], // roles that must use an authenticator app at sign in (asked to set it up at next sign in)
    // One company wide grade scale: a G3 is a G3 in every department. A grade is about scope and impact, not the department.
    'levels' => [
      ['code' => 'G1', 'title' => 'Entry', 'title_ar' => 'بداية', 'meaning' => 'Learns the job and works from the SOPs with close guidance.', 'meaning_ar' => 'بيتعلم الشغل وبيشتغل من الإجراءات المكتوبة تحت متابعة قريبة.', 'band_min' => null, 'band_max' => null],
      ['code' => 'G2', 'title' => 'Junior', 'title_ar' => 'مبتدئ', 'meaning' => 'Does their own tasks alone in a known area.', 'meaning_ar' => 'بيعمل مهامه لوحده في مجال معروف.', 'band_min' => null, 'band_max' => null],
      ['code' => 'G3', 'title' => 'Professional', 'title_ar' => 'محترف', 'meaning' => 'Owns their own accounts or work end to end and their own targets.', 'meaning_ar' => 'مسؤول عن حساباته أو شغله من أوله لآخره وعن أهدافه.', 'band_min' => null, 'band_max' => null],
      ['code' => 'G4', 'title' => 'Senior professional', 'title_ar' => 'محترف أول', 'meaning' => 'Handles the hardest cases and the biggest accounts, coaches others, no direct reports.', 'meaning_ar' => 'بيتعامل مع أصعب الحالات وأكبر الحسابات وبيدرب غيره، من غير فريق تحته.', 'band_min' => null, 'band_max' => null],
      ['code' => 'G5', 'title' => 'Team lead or supervisor', 'title_ar' => 'قائد فريق أو مشرف', 'meaning' => 'Leads a small team day to day and is measured on the team result.', 'meaning_ar' => 'بيقود فريق صغير يوم بيوم وبيتقاس بنتيجة الفريق.', 'band_min' => null, 'band_max' => null],
      ['code' => 'G6', 'title' => 'Manager', 'title_ar' => 'مدير', 'meaning' => 'Owns a function: its targets, hiring and budget.', 'meaning_ar' => 'مسؤول عن وظيفة كاملة: أهدافها والتعيين فيها وميزانيتها.', 'band_min' => null, 'band_max' => null],
      ['code' => 'G7', 'title' => 'Head of department', 'title_ar' => 'رئيس قسم', 'meaning' => 'Heads a department or a service line and sets its plan.', 'meaning_ar' => 'رئيس قسم أو خط خدمة وبيحط خطته.', 'band_min' => null, 'band_max' => null],
      ['code' => 'G8', 'title' => 'Director', 'title_ar' => 'مدير عام', 'meaning' => 'Runs several departments or service lines.', 'meaning_ar' => 'بيدير كذا قسم أو كذا خدمة.', 'band_min' => null, 'band_max' => null],
      ['code' => 'G9', 'title' => 'Chief officer', 'title_ar' => 'رئيس قطاع', 'meaning' => 'Owns a whole area of the company and sits on the leadership team.', 'meaning_ar' => 'مسؤول عن قطاع كامل في الشركة وعضو في الإدارة العليا.', 'band_min' => null, 'band_max' => null],
      ['code' => 'G10', 'title' => 'Chief executive', 'title_ar' => 'الرئيس التنفيذي', 'meaning' => 'Runs the company.', 'meaning_ar' => 'بيدير الشركة.', 'band_min' => null, 'band_max' => null],
    ],
    // Department ladders: every job title sits on the company grade scale. 'plan' fills the pay plan when the title is picked (editable per person).
    'tracks' => [
      ['key' => 'executive', 'label' => 'Executive', 'label_ar' => 'الإدارة العليا'],
      ['key' => 'sales', 'label' => 'Sales', 'label_ar' => 'المبيعات'],
      ['key' => 'account_management', 'label' => 'Account management', 'label_ar' => 'إدارة الحسابات'],
      ['key' => 'quality', 'label' => 'Quality control', 'label_ar' => 'الجودة'],
      ['key' => 'commercial', 'label' => 'Commercial leadership', 'label_ar' => 'القيادة التجارية'],
      ['key' => 'operations', 'label' => 'Operations', 'label_ar' => 'العمليات', 'note' => 'Each service has its own team: Shiply delivery, Fulfillment, Now, Import. Levels under the service heads are still to be agreed.', 'note_ar' => 'كل خدمة ليها فريقها: شيبلي للتوصيل، فولفيلمنت، ناو، الاستيراد. المستويات تحت رؤساء الخدمات لسه هتتحدد.'],
      ['key' => 'tech', 'label' => 'Technology', 'label_ar' => 'التكنولوجيا'],
      ['key' => 'finance', 'label' => 'Finance (with Shiply Capital)', 'label_ar' => 'المالية (ومعاها شيبلي كابيتال)', 'note' => 'Levels to be agreed.', 'note_ar' => 'المستويات لسه هتتحدد.'],
      ['key' => 'hr', 'label' => 'People and HR', 'label_ar' => 'الموارد البشرية', 'note' => 'Levels to be agreed.', 'note_ar' => 'المستويات لسه هتتحدد.'],
    ],
    'job_titles' => [
      ['key' => 'ceo', 'title' => 'Chief Executive Officer and Managing Director', 'title_ar' => 'الرئيس التنفيذي والعضو المنتدب', 'track' => 'executive', 'grade' => 'G10', 'schedule' => 'office'],
      ['key' => 'sales_agent', 'title' => 'Sales Agent', 'title_ar' => 'مندوب مبيعات', 'track' => 'sales', 'grade' => 'G1', 'schedule' => 'flex', 'plan' => 'sales'],
      ['key' => 'junior_sales', 'title' => 'Junior Sales Executive', 'title_ar' => 'أخصائي مبيعات مبتدئ', 'track' => 'sales', 'grade' => 'G2', 'schedule' => 'flex', 'plan' => 'sales'],
      ['key' => 'senior_sales', 'title' => 'Senior Sales Executive', 'title_ar' => 'أخصائي مبيعات أول', 'track' => 'sales', 'grade' => 'G3', 'schedule' => 'flex', 'plan' => 'sales'],
      ['key' => 'sales_team_lead', 'title' => 'Sales Team Lead', 'title_ar' => 'قائد فريق المبيعات', 'track' => 'sales', 'grade' => 'G5', 'schedule' => 'flex', 'plan' => 'sales_lead'],
      ['key' => 'head_of_sales', 'title' => 'Head of Sales', 'title_ar' => 'رئيس المبيعات', 'track' => 'sales', 'grade' => 'G7', 'schedule' => 'flex', 'plan' => 'sales_lead'],
      ['key' => 'account_manager', 'title' => 'Account Manager', 'title_ar' => 'مدير حسابات', 'track' => 'account_management', 'grade' => 'G3', 'schedule' => 'office', 'on_call' => true, 'plan' => 'account_manager'],
      ['key' => 'key_account_manager', 'title' => 'Key Account Manager', 'title_ar' => 'مدير حسابات كبرى', 'track' => 'account_management', 'grade' => 'G4', 'schedule' => 'office', 'on_call' => true, 'plan' => 'account_manager'],
      ['key' => 'qc_agent', 'title' => 'Quality Control Agent', 'title_ar' => 'أخصائي جودة', 'track' => 'quality', 'grade' => 'G1', 'schedule' => 'office'],
      ['key' => 'qc_supervisor', 'title' => 'Quality Control Supervisor', 'title_ar' => 'مشرف جودة', 'track' => 'quality', 'grade' => 'G5', 'schedule' => 'office'],
      ['key' => 'qc_manager', 'title' => 'Quality Control Manager', 'title_ar' => 'مدير الجودة', 'track' => 'quality', 'grade' => 'G6', 'schedule' => 'office'],
      ['key' => 'head_of_commercial', 'title' => 'Head of Commercial', 'title_ar' => 'رئيس القطاع التجاري', 'track' => 'commercial', 'grade' => 'G8', 'schedule' => 'office'],
      ['key' => 'cco', 'title' => 'Chief Commercial Officer', 'title_ar' => 'الرئيس التجاري', 'track' => 'commercial', 'grade' => 'G9', 'schedule' => 'office'],
      ['key' => 'head_delivery', 'title' => 'Head of Shiply Delivery', 'title_ar' => 'رئيس خدمة شيبلي للتوصيل', 'track' => 'operations', 'grade' => 'G7', 'schedule' => 'ground'],
      ['key' => 'head_fulfillment', 'title' => 'Head of Shiply Fulfillment', 'title_ar' => 'رئيس خدمة شيبلي فولفيلمنت', 'track' => 'operations', 'grade' => 'G7', 'schedule' => 'ground'],
      ['key' => 'head_now', 'title' => 'Head of Shiply Now', 'title_ar' => 'رئيس خدمة شيبلي ناو', 'track' => 'operations', 'grade' => 'G7', 'schedule' => 'ground'],
      ['key' => 'head_import', 'title' => 'Head of Shiply Import', 'title_ar' => 'رئيس خدمة شيبلي للاستيراد', 'track' => 'operations', 'grade' => 'G7', 'schedule' => 'ground'],
      ['key' => 'head_of_operations', 'title' => 'Head of Operations', 'title_ar' => 'رئيس العمليات', 'track' => 'operations', 'grade' => 'G8', 'schedule' => 'ground'],
      ['key' => 'junior_developer', 'title' => 'Junior Developer', 'title_ar' => 'مطور مبتدئ', 'track' => 'tech', 'grade' => 'G2', 'schedule' => 'office'],
      ['key' => 'senior_developer', 'title' => 'Senior Developer', 'title_ar' => 'مطور أول', 'track' => 'tech', 'grade' => 'G4', 'schedule' => 'office'],
      ['key' => 'head_of_tech', 'title' => 'Head of Technology', 'title_ar' => 'رئيس التكنولوجيا', 'track' => 'tech', 'grade' => 'G7', 'schedule' => 'office'],
      ['key' => 'cto', 'title' => 'Chief Technology Officer', 'title_ar' => 'الرئيس التكنولوجي', 'track' => 'tech', 'grade' => 'G9', 'schedule' => 'office'],
      ['key' => 'head_of_finance', 'title' => 'Head of Finance', 'title_ar' => 'رئيس المالية', 'track' => 'finance', 'grade' => 'G7', 'schedule' => 'office'],
      ['key' => 'head_of_hr', 'title' => 'Head of People', 'title_ar' => 'رئيس الموارد البشرية', 'track' => 'hr', 'grade' => 'G7', 'schedule' => 'office'],
    ],
    // KPI catalogue. source 'system' = worked out by People of Shiply (from its own data or the monthly merchant upload); 'upload' = typed or uploaded each month.
    // Targets are entered by hand every month for every person. lower_better: the KPI is good when it goes down (churn).
    'kpis' => ['metrics' => [
      ['key' => 'attendance_rate', 'label' => 'Attendance', 'label_ar' => 'الالتزام بالحضور', 'unit' => '%', 'source' => 'system', 'how' => 'Days present or on approved leave ÷ working days so far this month.', 'how_ar' => 'أيام الحضور أو الإجازة المعتمدة ÷ أيام العمل لحد النهارده في الشهر.'],
      ['key' => 'new_clients', 'label' => 'New merchants signed', 'label_ar' => 'تجار جداد اتعاقدوا', 'unit' => '', 'source' => 'system', 'how' => 'Your deals whose signed contract was verified this month.', 'how_ar' => 'عقودك اللي النسخة الموقعة بتاعتها اتعتمدت في الشهر ده.'],
      ['key' => 'revenue_new_clients', 'label' => 'Revenue from new merchants', 'label_ar' => 'إيراد التجار الجداد', 'unit' => 'EGP', 'source' => 'system', 'how' => 'Revenue this month from your merchants that are still inside their first months (from the monthly merchant upload).', 'how_ar' => 'إيراد الشهر من تجارك اللي لسه في أول شهورهم (من رفع أرقام التجار الشهري).'],
      ['key' => 'leads_contacted', 'label' => 'Leads contacted', 'label_ar' => 'عملاء محتملين اتكلمنا معاهم', 'unit' => '', 'source' => 'system', 'how' => 'Leads you called, met, visited, emailed or messaged this month.', 'how_ar' => 'العملاء المحتملين اللي كلمتهم أو قابلتهم أو زرتهم أو راسلتهم الشهر ده.'],
      ['key' => 'am_volume', 'label' => 'Shipments from my merchants', 'label_ar' => 'شحنات تجاري', 'unit' => '', 'source' => 'system', 'how' => 'Total shipments this month from the merchants you manage (monthly merchant upload).', 'how_ar' => 'إجمالي شحنات الشهر من التجار اللي بتديرهم (رفع أرقام التجار الشهري).'],
      ['key' => 'am_asp', 'label' => 'Average selling price per shipment', 'label_ar' => 'متوسط سعر الشحنة', 'unit' => 'EGP', 'source' => 'system', 'how' => 'Revenue ÷ shipments for the merchants you manage this month.', 'how_ar' => 'الإيراد ÷ عدد الشحنات للتجار اللي بتديرهم في الشهر.'],
      ['key' => 'am_churn', 'label' => 'Merchant churn', 'label_ar' => 'التجار اللي وقفوا', 'unit' => '%', 'source' => 'system', 'lower_better' => true, 'how' => 'Your merchants that shipped last month but shipped nothing this month ÷ your merchants that shipped last month. Lower is better.', 'how_ar' => 'تجارك اللي شحنوا الشهر اللي فات ومشحنوش حاجة الشهر ده ÷ تجارك اللي شحنوا الشهر اللي فات. كل ما يقل أحسن.'],
      ['key' => 'delivery_success', 'label' => 'Delivery success rate', 'label_ar' => 'نسبة التسليم الناجح', 'unit' => '%', 'source' => 'upload', 'how' => 'Uploaded monthly from the main system.', 'how_ar' => 'بيترفع كل شهر من النظام الأساسي.'],
      ['key' => 'tickets_closed', 'label' => 'Support tickets closed', 'label_ar' => 'تذاكر الدعم المقفولة', 'unit' => '', 'source' => 'upload', 'how' => 'Uploaded monthly from the main system.', 'how_ar' => 'بيترفع كل شهر من النظام الأساسي.'],
    ]],
    // Pay plan templates used when a job title is picked. Each employee then has their own copy that HR or finance can change.
    // commission: new_rate of a merchant's revenue for its first new_months shipping months, then portfolio_rate for as long as they look after it.
    // basis: owner = merchants this person signed; account = merchants this person manages as account manager.
    'commission' => ['plans' => [
      'sales' => ['commission' => ['basis' => 'owner', 'new_rate' => 0.05, 'new_months' => 2, 'portfolio_rate' => 0.005], 'bonus_pct' => 0.3, 'kpis' => [['key' => 'new_clients', 'weight' => 50], ['key' => 'revenue_new_clients', 'weight' => 50]]],
      'sales_lead' => ['commission' => ['basis' => 'owner', 'new_rate' => 0.05, 'new_months' => 3, 'portfolio_rate' => 0.005], 'bonus_pct' => 0.3, 'kpis' => [['key' => 'new_clients', 'weight' => 50], ['key' => 'revenue_new_clients', 'weight' => 50]]],
      'account_manager' => ['commission' => ['basis' => 'account', 'new_rate' => 0.02, 'new_months' => 2, 'portfolio_rate' => 0], 'bonus_pct' => 0.3, 'kpis' => [['key' => 'am_volume', 'weight' => 60], ['key' => 'am_asp', 'weight' => 20], ['key' => 'am_churn', 'weight' => 20]]],
    ]],
    // KPI bonus: bonus_pct of the basic salary (per person) × the weighted KPI score. Nothing is paid below the gate. Each KPI counts up to the cap.
    'bonus' => ['gate' => 0.8, 'kpi_cap' => 1.2],
    'discipline' => ['steps' => ['verbal', 'written_1', 'written_2', 'final', 'termination'], 'record_months' => null, 'gross_misconduct' => [], 'issued_by' => ['manager', 'hr', 'ceo']],
    // Penalties regulation as agreed with the CEO (Dec 2026). Every value goes into the published work rules.
    // late_tiers: [up to minutes after the start time, share of a day's pay]; null = anything longer.
    'penalties' => ['late_tiers' => [[30, 0.02], [120, 0.10], [null, 0.5]], 'no_show_days' => 2,
      'cap_enabled' => false, 'cap_days' => 5, // the monthly cap on penalty deductions: switched off by the CEO; the lawyer to confirm
      'late_verbal_at' => 3, 'late_written_at' => 5, 'no_show_warning' => 'written_1', 'abandon_consecutive' => 10, 'abandon_year' => 20,
      'shortage_terminate_within_months' => 12, 'shortage_max_days_per_month' => null, // null = recovered in full in one month
      'expiry_months' => ['verbal' => 6, 'written_1' => 12, 'written_2' => 12, 'final' => 12], 'response_days' => 3, 'appeal_days' => 5,
      'warning_deductions' => false, // parked: warnings carry no deduction for now
      'gross' => [
        ['key' => 'theft', 'label' => 'Theft, including COD money or a shipment', 'label_ar' => 'السرقة، ومنها فلوس التحصيل أو شحنة'],
        ['key' => 'data_leak', 'label' => 'Leaking client, merchant or customer data', 'label_ar' => 'تسريب بيانات العملاء أو التجار'],
        ['key' => 'fake_attendance', 'label' => 'Fake attendance', 'label_ar' => 'تزوير الحضور'],
        ['key' => 'violence', 'label' => 'Violence, threats or harassment', 'label_ar' => 'العنف أو التهديد أو التحرش'],
        ['key' => 'intoxication', 'label' => 'Being drunk or on drugs at work', 'label_ar' => 'الحضور للشغل تحت تأثير الخمور أو المخدرات'],
        ['key' => 'forgery', 'label' => 'Forging documents, receipts or delivery proof', 'label_ar' => 'تزوير مستندات أو إيصالات أو إثبات تسليم'],
        ['key' => 'competitor', 'label' => 'Working for a competitor or taking clients to one', 'label_ar' => 'الشغل مع منافس أو نقل عملاء له'],
      ]],
    'rules_policy' => ['published' => false],
    // Payroll rates: finance confirms each value (tax brackets: Law 7 of 2024 as commonly published)
    // late_penalty_day: share of a day's pay deducted for each late arrival after the grace minutes (2% by company rule)
    // flex_short_hour_rate: for flexible hours, share of an hour's pay deducted per missing hour (0 = off)
    'payroll' => ['daily_divisor' => 30, 'hours_per_day' => 8, 'ot_day' => 1.35, 'ot_night' => 1.7, 'late_penalty_day' => 0.02, 'deduct_absence' => true, 'flex_short_hour_rate' => 0, 'holiday_work_rate' => 1.0,
      'ins_employee_rate' => 0.11, 'ins_employer_rate' => 0.1875, 'ins_max_wage' => 14500, 'tax_exemption' => 20000, 'tax_insurance_after_probation' => true,
      'tax_brackets' => [[40000, 0], [55000, 0.10], [70000, 0.15], [200000, 0.20], [400000, 0.225], [1200000, 0.25], [null, 0.275]]],
    // Overtime is never asked for: it is recorded from attendance for people whose contract includes it (modules/overtime.php).
    // approval: 'manager' (the approval chain confirms or reduces it) or 'auto' (approved at once). Hours are rounded down to
    // step_minutes; less than min_minutes is not recorded; max_hours caps one day; off_days: rest day and holiday work also
    // counts as overtime (otherwise it is paid as holiday work only); catchup_days: how far back the nightly catch up looks.
    'overtime' => ['approval' => 'manager', 'step_minutes' => 30, 'min_minutes' => 30, 'max_hours' => 4, 'off_days' => false, 'night_from' => '22:00', 'night_to' => '06:00', 'catchup_days' => 7],
    // Every leave: line manager then HR. The CEO and managing director can approve any request alone (leave.ceo_final).
    'chains' => [
      'leave' => ['manager', 'hr'], 'leave_unpaid' => ['manager', 'hr'], 'overtime' => ['manager'], 'advance' => ['hr', 'ceo'],
      'letter' => ['hr'], 'correction' => ['manager'], 'expense' => ['manager', 'finance'], 'probation' => ['manager', 'hr', 'ceo'], 'wfh' => ['manager'],
      'early_leave' => ['manager'], 'deal' => ['sales_manager'], 'payroll' => ['ceo'],
    ],
  ];
}

/** Version 5 upgrade: the rules agreed with management replace the earlier drafts (nothing was live yet). */
function upgradeTo5(): void {
  $d = defaultSettings();
  if (str_starts_with((string) (setting('levels')[0]['code'] ?? ''), 'L')) setSetting('levels', $d['levels']);
  if (!isset(setting('commission')['plans'])) setSetting('commission', $d['commission']);
  if (!isset(setting('kpis')['metrics'][4]) || !in_array('am_volume', array_column(setting('kpis')['metrics'], 'key'), true)) setSetting('kpis', $d['kpis']);
  foreach (['attendance' => ['late_allowed_per_month'], 'payroll' => ['late_penalty_day'], 'leave' => ['annual_days', 'after_probation', 'notice_days']] as $k => $keys) {
    $v = setting($k, []); foreach ($keys as $x) $v[$x] = $d[$k][$x]; setSetting($k, array_replace($d[$k], $v));
  }
  $ch = setting('chains', []); foreach (['leave', 'leave_unpaid', 'overtime'] as $x) $ch[$x] = $d['chains'][$x]; setSetting('chains', $ch);
}

/** Version 6: the penalties regulation. Lateness moves from one flat rate to the agreed tiers. */
/** v7: English by default, the CEO is not tracked by check in, policies get an audience. */
function upgradeTo7(): void {
  // keep the text of every version people already agreed to
  foreach (all('SELECT * FROM policies') as $p) if (!val('SELECT COUNT(*) FROM policy_versions WHERE policy_id = ? AND version = ?', [$p['id'], $p['version']]))
    insert('policy_versions', ['policy_id' => $p['id'], 'version' => $p['version'], 'title' => $p['title'], 'title_ar' => $p['title_ar'], 'body' => $p['body'], 'body_ar' => $p['body_ar'], 'published_at' => $p['published_at'], 'published_by' => $p['published_by']]);
  q("UPDATE employees SET lang = 'en'");
  q("UPDATE employees SET track_attendance = 0 WHERE role = 'ceo'");
  q("UPDATE employees SET track_attendance = 1 WHERE track_attendance IS NULL");
}

function upgradeTo6(): void {
  $d = defaultSettings();
  $dis = setting('discipline', []); $dis['issued_by'] = ['manager', 'hr', 'ceo']; setSetting('discipline', array_replace($d['discipline'], $dis));
}

/** Egypt's official public holidays. Islamic dates follow the moon and are estimates until announced: HR confirms them. */
function egyptHolidays(): array {
  $x = [' (expected date)', ' (تاريخ متوقع)'];
  $h = [];
  foreach ([2026 => ['fitr' => '03-20', 'arafat' => '05-26', 'adha' => '05-27', 'hijri' => '06-16', 'mawlid' => '08-25', 'sham' => '04-13'],
            2027 => ['fitr' => '03-09', 'arafat' => '05-15', 'adha' => '05-16', 'hijri' => '06-06', 'mawlid' => '08-14', 'sham' => '05-03']] as $y => $v) {
    $h[] = ["$y-01-07", 'Coptic Christmas', 'عيد الميلاد المجيد'];
    $h[] = ["$y-01-25", 'Revolution Day and Police Day', 'عيد ثورة 25 يناير وعيد الشرطة'];
    for ($i = 0; $i < 3; $i++) $h[] = [date('Y-m-d', strtotime("$y-{$v['fitr']} +$i day")), 'Eid al Fitr day ' . ($i + 1) . $x[0], 'عيد الفطر اليوم ' . ($i + 1) . $x[1]];
    $h[] = ["$y-{$v['sham']}", 'Sham El Nessim', 'شم النسيم'];
    $h[] = ["$y-04-25", 'Sinai Liberation Day', 'عيد تحرير سيناء'];
    $h[] = ["$y-05-01", 'Labour Day', 'عيد العمال'];
    $h[] = ["$y-{$v['arafat']}", 'Arafat Day' . $x[0], 'وقفة عرفات' . $x[1]];
    for ($i = 0; $i < 3; $i++) $h[] = [date('Y-m-d', strtotime("$y-{$v['adha']} +$i day")), 'Eid al Adha day ' . ($i + 1) . $x[0], 'عيد الأضحى اليوم ' . ($i + 1) . $x[1]];
    $h[] = ["$y-{$v['hijri']}", 'Islamic New Year' . $x[0], 'رأس السنة الهجرية' . $x[1]];
    $h[] = ["$y-06-30", 'June 30 Revolution', 'عيد ثورة 30 يونيو'];
    $h[] = ["$y-07-23", 'July 23 Revolution', 'عيد ثورة 23 يوليو'];
    $h[] = ["$y-{$v['mawlid']}", "Prophet's Birthday" . $x[0], 'المولد النبوي الشريف' . $x[1]];
    $h[] = ["$y-10-06", 'Armed Forces Day', 'عيد القوات المسلحة'];
  }
  return $h;
}
/** Add the official holidays of a year once; a day HR already has is left alone, and a deleted one does not come back. */
function ensureHolidays(): void {
  $done = setting('holidays_seeded', []) ?: [];
  $add = [];
  foreach (egyptHolidays() as [$day, $n, $a]) {
    $y = (int) substr($day, 0, 4); if (in_array($y, $done, true)) continue;
    if (!val('SELECT COUNT(*) FROM holidays WHERE day = ?', [$day])) insert('holidays', ['day' => $day, 'name' => $n, 'name_ar' => $a]);
    $add[$y] = true;
  }
  if ($add) setSetting('holidays_seeded', array_values(array_unique(array_merge($done, array_keys($add)))));
}

function ensureSettings(): void {
  foreach (defaultSettings() as $k => $v) if (setting($k) === null) setSetting($k, $v);
  $ch = setting('chains'); // new request types added after a first install
  foreach (defaultSettings()['chains'] as $k => $v) if (!isset($ch[$k])) { $ch[$k] = $v; $set = true; }
  if (!empty($set)) setSetting('chains', $ch);
}

/** Sign in safety and private data (lockout counters, two step sign in, reset codes, encrypted fields). Safe to run again. */
function securityMigrate(): void {
  $pk = isMysql() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
  $engine = isMysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
  db()->exec("CREATE TABLE IF NOT EXISTS throttle (id $pk, k VARCHAR(120) NOT NULL UNIQUE, n INT DEFAULT 0, t INT DEFAULT 0, until_t INT DEFAULT 0)$engine");
  db()->exec("CREATE TABLE IF NOT EXISTS password_resets (id $pk, employee_id INT NOT NULL, code_hash VARCHAR(255), created_at INT, expires_at INT, used_at INT, tries INT DEFAULT 0)$engine");
  addColumn('employees', 'activation_at', 'VARCHAR(20)');   // activation codes expire after 7 days
  addColumn('employees', 'totp_secret', 'VARCHAR(255)');    // two step sign in secret (encrypted)
  addColumn('employees', 'totp_on', 'INT DEFAULT 0');
  addColumn('employees', 'totp_backup', 'TEXT');            // hashes of the one time backup codes (JSON)
  addColumn('employees', 'totp_last', 'INT DEFAULT 0');     // last code step used, so a code works once
  addColumn('leads', 'consent_at', 'VARCHAR(20)');          // the join page consent box: when it was ticked
  if (isMysql()) { // encrypted text is longer than the plain value
    db()->exec('ALTER TABLE employees MODIFY national_id VARCHAR(255), MODIFY bank_account VARCHAR(255)');
    db()->exec('ALTER TABLE payroll_lines MODIFY bank_account VARCHAR(255)');
  }
  q("UPDATE employees SET activation_at = ? WHERE activation_code IS NOT NULL AND activation_at IS NULL", [date('Y-m-d H:i:s')]);
  encryptExisting();
}
