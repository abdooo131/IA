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
      lang VARCHAR(2) DEFAULT 'ar', created_at VARCHAR(20), left_at VARCHAR(10))",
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
    "lead_activities (id $pk, lead_id INT NOT NULL, kind VARCHAR(20) DEFAULT 'note', body $txt, actor_id INT, at VARCHAR(20))",
    "kpi_values (id $pk, month VARCHAR(7) NOT NULL, employee_id INT NOT NULL, metric VARCHAR(60) NOT NULL, value DOUBLE, target DOUBLE, uploaded_by INT, at VARCHAR(20))",
    "payroll_runs (id $pk, month VARCHAR(7) NOT NULL UNIQUE, status VARCHAR(20) DEFAULT 'draft', request_id INT, totals $txt, created_by INT, created_at VARCHAR(20),
      approved_by INT, approved_at VARCHAR(20), paid_at VARCHAR(20), updated_at VARCHAR(20))",
    "payroll_lines (id $pk, run_id INT NOT NULL, employee_id INT NOT NULL, data $txt, adjustments $txt)",
  ];
  foreach ($tables as $t) db()->exec("CREATE TABLE IF NOT EXISTS $t$engine");
  // columns added after the first release
  addColumn('employees', 'slack_id', 'VARCHAR(40)');
  addColumn('employees', 'level', 'VARCHAR(10)');
  addColumn('deals', 'lead_id', 'INT');
  if (!isMysql()) {
    foreach (['CREATE INDEX IF NOT EXISTS ix_att ON attendance(employee_id, day)', 'CREATE INDEX IF NOT EXISTS ix_req ON requests(employee_id, status)',
      'CREATE INDEX IF NOT EXISTS ix_notif ON notifications(employee_id, read_at)', 'CREATE INDEX IF NOT EXISTS ix_doc ON documents(employee_id, status)'] as $ix) db()->exec($ix);
  }
}

function addColumn(string $table, string $col, string $type): void {
  $cols = isMysql() ? array_column(all("SHOW COLUMNS FROM $table"), 'Field') : array_column(all("PRAGMA table_info($table)"), 'name');
  if (!in_array($col, $cols, true)) db()->exec("ALTER TABLE $table ADD COLUMN $col $type");
}

/** Default rules: every number here is editable in Settings. */
function defaultSettings(): array {
  return [
    'company' => ['name' => 'Shiply', 'name_ar' => 'شيبلي', 'legal_name' => 'Shiply for Logistics Services S.A.E.', 'legal_name_ar' => 'شيبلي للخدمات اللوجستية ش.م.م', 'city' => 'Cairo', 'city_ar' => 'القاهرة', 'address_ar' => '', 'commercial_register' => ''],
    'attendance' => ['grace_minutes' => 15, 'late_allowed_per_month' => 3, 'remind_before_min' => 10, 'remind_after_min' => 15, 'final_remind_min' => 60, 'checkout_remind_min' => 15, 'selfie_required' => true, 'weekend' => [5, 6], 'ramadan' => ['from' => '', 'to' => '', 'start' => '10:00', 'end' => '15:00']],
    'leave' => ['first_year_days' => 15, 'first_year_after_months' => 6, 'normal_days' => 21, 'senior_days' => 30, 'senior_years' => 10, 'senior_age' => 50, 'disability_days' => 45, 'casual_days' => 7, 'casual_max_at_once' => 2],
    'probation' => ['months' => 3, 'alert_days_before' => 30],
    'documents' => ['remind_owner_days' => 3, 'remind_manager_days' => 7],
    'crm' => ['auto_assign' => true, 'public_form' => true, 'stale_days' => 7],
    'slack' => ['enabled' => false],
    // DRAFT structure for agreement: seven levels; pay bands are filled in by finance
    'levels' => [
      ['code' => 'L1', 'title' => 'Associate', 'title_ar' => 'مساعد / مبتدئ', 'meaning' => 'Works from SOPs under close guidance', 'band_min' => null, 'band_max' => null],
      ['code' => 'L2', 'title' => 'Specialist', 'title_ar' => 'أخصائي', 'meaning' => 'Owns their own work end to end', 'band_min' => null, 'band_max' => null],
      ['code' => 'L3', 'title' => 'Senior specialist', 'title_ar' => 'أخصائي أول', 'meaning' => 'Handles exceptions, trains L1 and L2', 'band_min' => null, 'band_max' => null],
      ['code' => 'L4', 'title' => 'Team lead', 'title_ar' => 'قائد فريق', 'meaning' => 'Leads 3 to 8 people day to day', 'band_min' => null, 'band_max' => null],
      ['code' => 'L5', 'title' => 'Manager', 'title_ar' => 'مدير', 'meaning' => 'Owns a function\'s results, targets and hiring', 'band_min' => null, 'band_max' => null],
      ['code' => 'L6', 'title' => 'Head of department', 'title_ar' => 'رئيس قسم', 'meaning' => 'Sets the department plan and budget', 'band_min' => null, 'band_max' => null],
      ['code' => 'L7', 'title' => 'Executive', 'title_ar' => 'إدارة عليا', 'meaning' => 'Company decisions', 'band_min' => null, 'band_max' => null],
    ],
    // KPI metrics: source 'system' = counted by People of Shiply, 'upload' = monthly upload from the main system
    'kpis' => ['metrics' => [
      ['key' => 'attendance_rate', 'label' => 'Attendance', 'label_ar' => 'الالتزام بالحضور', 'unit' => '%', 'roles' => ['all'], 'source' => 'system', 'target' => 95],
      ['key' => 'new_clients', 'label' => 'New clients signed', 'label_ar' => 'عملاء جداد اتعاقدوا', 'unit' => '', 'roles' => ['sales', 'sales_manager'], 'source' => 'system', 'target' => 3],
      ['key' => 'leads_contacted', 'label' => 'Leads contacted', 'label_ar' => 'عملاء محتملين اتكلمنا معاهم', 'unit' => '', 'roles' => ['sales', 'sales_manager'], 'source' => 'system', 'target' => 40],
      ['key' => 'revenue_new_clients', 'label' => 'Revenue from new clients', 'label_ar' => 'إيراد العملاء الجداد', 'unit' => 'EGP', 'roles' => ['sales', 'sales_manager'], 'source' => 'upload'],
      ['key' => 'shipments_new_clients', 'label' => 'Shipments from new clients', 'label_ar' => 'شحنات العملاء الجداد', 'unit' => '', 'roles' => ['sales', 'sales_manager'], 'source' => 'upload'],
      ['key' => 'delivery_success', 'label' => 'Delivery success rate', 'label_ar' => 'نسبة التسليم الناجح', 'unit' => '%', 'roles' => ['employee'], 'source' => 'upload', 'target' => 92],
      ['key' => 'tickets_closed', 'label' => 'Support tickets closed', 'label_ar' => 'تذاكر الدعم المقفولة', 'unit' => '', 'roles' => ['employee'], 'source' => 'upload'],
    ]],
    // DRAFT commission plan for agreement
    'commission' => ['per_new_client' => 500, 'revenue_metric' => 'revenue_new_clients', 'revenue_rate' => 0.02, 'min_achievement' => 0.8],
    // Payroll rates: finance confirms each value (tax brackets: Law 7 of 2024 as commonly published)
    'payroll' => ['daily_divisor' => 30, 'hours_per_day' => 8, 'ot_day' => 1.35, 'ot_night' => 1.7, 'late_penalty_day' => 0.25, 'deduct_absence' => true,
      'ins_employee_rate' => 0.11, 'ins_employer_rate' => 0.1875, 'ins_max_wage' => 14500, 'tax_exemption' => 20000, 'tax_insurance_after_probation' => true,
      'tax_brackets' => [[40000, 0], [55000, 0.10], [70000, 0.15], [200000, 0.20], [400000, 0.225], [1200000, 0.25], [null, 0.275]]],
    'chains' => [
      'leave' => ['manager', 'hr'], 'leave_unpaid' => ['manager', 'hr', 'ceo'], 'overtime' => ['manager', 'hr'], 'advance' => ['hr', 'ceo'],
      'letter' => ['hr'], 'correction' => ['manager'], 'expense' => ['manager', 'finance'], 'probation' => ['manager', 'hr', 'ceo'], 'wfh' => ['manager'],
      'early_leave' => ['manager'], 'deal' => ['sales_manager'], 'payroll' => ['ceo'],
    ],
  ];
}

function ensureSettings(): void {
  foreach (defaultSettings() as $k => $v) if (setting($k) === null) setSetting($k, $v);
  $ch = setting('chains'); // new request types added after a first install
  foreach (defaultSettings()['chains'] as $k => $v) if (!isset($ch[$k])) { $ch[$k] = $v; $set = true; }
  if (!empty($set)) setSetting('chains', $ch);
}
