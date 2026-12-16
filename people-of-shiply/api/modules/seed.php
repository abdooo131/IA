<?php
// Demo data for trying the system. Only runs on an empty database when config seed_demo is true. All names are invented.
declare(strict_types=1);

function seedDemo(): void {
  $pin = password_hash('shiply123', PASSWORD_DEFAULT);
  setSetting('two_step', ['roles' => []]); // demo: nobody is forced into two step sign in, so tests sign in with code and password
  $d = [];
  foreach ([['Management', 'الإدارة العليا'], ['Human Resources', 'الموارد البشرية'], ['Finance', 'المالية'], ['Sales & Merchant Accounts', 'المبيعات وحسابات التجار'],
    ['Field Operations', 'العمليات الميدانية'], ['Customer Support', 'خدمة العملاء']] as [$n, $a]) $d[$n] = insert('departments', ['name' => $n, 'name_ar' => $a]);
  $hq = insert('sites', ['name' => 'HQ, Nasr City', 'kind' => 'office', 'lat' => 30.0626, 'lng' => 31.3373, 'radius' => 150, 'active' => 1]);
  insert('sites', ['name' => 'Maadi Hub', 'kind' => 'hub', 'lat' => 29.9602, 'lng' => 31.2569, 'radius' => 200, 'active' => 1]);
  $ago = fn(string $s) => date('Y-m-d', strtotime($s));
  $mk = function (array $e) use ($pin, $hq) {
    $e += ['role' => 'employee', 'status' => 'active', 'site_id' => $hq, 'pin_hash' => $pin, 'created_at' => now(), 'contract_signed' => 1, 'probation_months' => 3];
    $e['probation_end'] = addMonths($e['hire_date'], (int) $e['probation_months']);
    return insert('employees', $e);
  };
  $ceo = $mk(['code' => 'S-001', 'name' => 'Ahmed Mansour', 'name_ar' => 'أحمد منصور', 'title' => 'Chief Executive Officer', 'department_id' => $d['Management'], 'role' => 'ceo', 'track_attendance' => 0, 'job_key' => 'ceo', 'level' => 'G10', 'schedule' => 'office', 'hire_date' => $ago('-14 months'), 'basic' => 60000, 'allowances' => 10000, 'insured_wage' => 14500, 'birth_date' => '1988-04-12']);
  $hr = $mk(['code' => 'S-002', 'name' => 'Mona Adel', 'name_ar' => 'منى عادل', 'title' => 'HR Lead', 'department_id' => $d['Human Resources'], 'manager_id' => $ceo, 'role' => 'hr', 'job_key' => 'head_of_hr', 'level' => 'G7', 'schedule' => 'office', 'hire_date' => $ago('-13 months'), 'basic' => 28000, 'allowances' => 4000, 'insured_wage' => 14500, 'birth_date' => '1991-09-02']);
  $mk(['code' => 'S-003', 'name' => 'Karim Samy', 'name_ar' => 'كريم سامي', 'title' => 'Finance Manager', 'department_id' => $d['Finance'], 'manager_id' => $ceo, 'role' => 'finance', 'job_key' => 'head_of_finance', 'level' => 'G7', 'schedule' => 'office', 'hire_date' => $ago('-12 months'), 'basic' => 30000, 'allowances' => 4000, 'insured_wage' => 14500, 'birth_date' => '1990-01-20']);
  $sm = $mk(['code' => 'S-004', 'name' => 'Hala Fouad', 'name_ar' => 'هالة فؤاد', 'title' => 'Sales Manager', 'department_id' => $d['Sales & Merchant Accounts'], 'manager_id' => $ceo, 'role' => 'sales_manager', 'job_key' => 'head_of_sales', 'level' => 'G7', 'schedule' => 'flex', 'hire_date' => $ago('-11 months'), 'basic' => 32000, 'allowances' => 6000, 'insured_wage' => 14500, 'birth_date' => '1989-06-15', 'field_work' => 1]);
  $omar = $mk(['code' => 'S-005', 'name' => 'Omar Khaled', 'name_ar' => 'عمر خالد', 'title' => 'Junior Sales', 'department_id' => $d['Sales & Merchant Accounts'], 'manager_id' => $sm, 'role' => 'sales', 'job_key' => 'junior_sales', 'level' => 'G2', 'schedule' => 'flex', 'hire_date' => $ago('-70 days'), 'status' => 'probation', 'contract_signed' => 0, 'basic' => 15000, 'allowances' => 3000, 'insured_wage' => 9000, 'birth_date' => '1998-03-08', 'field_work' => 1, 'national_id' => '29803080100000', 'address' => 'مدينة نصر، القاهرة']);
  $mk(['code' => 'S-006', 'name' => 'Nora Hassan', 'name_ar' => 'نورا حسن', 'title' => 'Senior Sales', 'department_id' => $d['Sales & Merchant Accounts'], 'manager_id' => $sm, 'role' => 'sales', 'job_key' => 'senior_sales', 'level' => 'G3', 'schedule' => 'flex', 'hire_date' => $ago('-10 months'),
    'pay_plan' => json_encode(['commission' => ['basis' => 'owner', 'new_rate' => 0.05, 'new_months' => 2, 'portfolio_rate' => 0.005], 'bonus_pct' => 0.35, 'kpis' => [['key' => 'new_clients', 'weight' => 40], ['key' => 'revenue_new_clients', 'weight' => 40], ['key' => 'leads_contacted', 'weight' => 20]]]), 'basic' => 16000, 'allowances' => 3000, 'insured_wage' => 9000, 'birth_date' => '1996-11-30', 'field_work' => 1]);
  $mk(['overtime_eligible' => 1, 'code' => 'S-007', 'name' => 'Youssef Tarek', 'name_ar' => 'يوسف طارق', 'title' => 'Hub Manager', 'department_id' => $d['Field Operations'], 'manager_id' => $ceo, 'level' => 'G5', 'schedule' => 'ground', 'hire_date' => $ago('-9 months'), 'basic' => 20000, 'allowances' => 3000, 'insured_wage' => 10000, 'birth_date' => '1993-02-14']);
  $mk(['overtime_eligible' => 1, 'code' => 'S-008', 'name' => 'Salma Nabil', 'name_ar' => 'سلمى نبيل', 'title' => 'Customer Support Agent', 'department_id' => $d['Customer Support'], 'manager_id' => $ceo, 'level' => 'G1', 'schedule' => 'office', 'hire_date' => $ago('-20 days'), 'status' => 'probation', 'contract_signed' => 0, 'basic' => 9000, 'allowances' => 1500, 'insured_wage' => 6000, 'birth_date' => '2000-07-19']);
  $mk(['code' => 'S-009', 'name' => 'IT Admin', 'name_ar' => 'مسؤول النظام', 'title' => 'System Administrator', 'department_id' => $d['Management'], 'manager_id' => $ceo, 'role' => 'admin', 'level' => 'G3', 'schedule' => 'office', 'hire_date' => $ago('-6 months'), 'basic' => 18000, 'insured_wage' => 9000]);
  $dina = $mk(['overtime_eligible' => 1, 'code' => 'S-010', 'name' => 'Dina Mostafa', 'name_ar' => 'دينا مصطفى', 'title' => 'Account Manager', 'department_id' => $d['Sales & Merchant Accounts'], 'manager_id' => $ceo, 'role' => 'account_manager', 'job_key' => 'account_manager', 'level' => 'G3', 'schedule' => 'office', 'on_call' => 1, 'hire_date' => $ago('-8 months'), 'basic' => 14000, 'allowances' => 2500, 'insured_wage' => 9000, 'birth_date' => '1995-05-21']);
  $_SESSION['uid'] = $hr;
  foreach (all("SELECT id, hire_date FROM employees WHERE status = 'probation'") as $e) createChecklist('onboarding', (int) $e['id'], $e['hire_date']);
  ensureTemplates();
  issueDocument('employee_contract', $omar, [], null, $hr);
  insert('policies', ['title' => 'Attendance and punctuality', 'title_ar' => 'لائحة الحضور والانصراف', 'category' => 'attendance', 'version' => 1, 'published_at' => now(), 'published_by' => $hr, 'active' => 1,
    'body_ar' => "1. مواعيد العمل حسب الشيفت المسجل لكل موظف.\n2. تسجيل الحضور والانصراف من التطبيق داخل نطاق موقع العمل، مع صورة شخصية عند الحضور.\n3. فترة السماح 15 دقيقة. أي تأخير بعدها بيتخصم 2% من أجر اليوم. التفاصيل في قواعد العمل.\n4. نسيان تسجيل الانصراف يحتاج طلب تصحيح يوافق عليه المدير المباشر.\n5. بيانات الموقع والصورة تستخدم لإثبات الحضور فقط، ويطلع عليها المدير المباشر والموارد البشرية.",
    'body' => "1. Working hours follow each employee's shift.\n2. Check in and out from the app within the work site, with a selfie at check in.\n3. 15 minutes grace. Each late arrival after that costs 2% of the daily pay. Details are in the work rules.\n4. A missed check out needs a correction request approved by the line manager.\n5. Location and selfie data are used only to prove attendance and are seen only by the line manager and HR."]);
  insert('policies', ['title' => 'Leave policy', 'title_ar' => 'لائحة الإجازات', 'category' => 'leave', 'version' => 1, 'published_at' => now(), 'published_by' => $hr, 'active' => 1,
    'body_ar' => "1. 21 يوم عمل في السنة بعد انتهاء فترة الاختبار، وتطلب قبلها بـ 5 أيام على الأقل.\n2. 30 يوم بعد 10 سنين أو سن 50، و45 يوم لذوي الإعاقة (الحد الأدنى في القانون).\n3. الإجازة العارضة 7 أيام في السنة بحد أقصى يومين في المرة، وتخصم من الرصيد السنوي.\n4. كل إجازة تعتمد من المدير المباشر والموارد البشرية، أو من الرئيس التنفيذي لوحده.",
    'body' => "1. 21 working days a year once probation is over, requested at least 5 days ahead.\n2. 30 days after 10 years or age 50, 45 days for people with disabilities (legal minimum).\n3. Casual leave is 7 days a year, at most 2 at a time, deducted from annual leave.\n4. Every leave is approved by the line manager and HR, or by the CEO alone."]);
  insert('policies', ['title' => 'Confidentiality and data', 'title_ar' => 'سياسة السرية وحماية البيانات', 'category' => 'conduct', 'version' => 1, 'published_at' => now(), 'published_by' => $hr, 'active' => 1,
    'body_ar' => "1. بيانات التجار والعملاء والأسعار سرية ولا تشارك خارج الشركة.\n2. ممنوع تصوير أو نقل بيانات من أنظمة الشركة لأجهزة شخصية.\n3. أي تسريب يعتبر مخالفة جسيمة.", 'body' => "1. Merchant, customer and pricing data is confidential and never shared outside the company.\n2. Do not copy company data to personal devices.\n3. Any leak is a serious violation."]);
  // two policies that are only for some people (each person only sees what applies to them)
  insert('policies', ['title' => 'Sales commission and merchant care', 'title_ar' => 'عمولة المبيعات ورعاية التجار', 'category' => 'sales', 'version' => 1, 'published_at' => now(), 'published_by' => $hr, 'active' => 1,
    'audience' => json_encode(['roles' => ['sales', 'sales_manager', 'account_manager']]),
    'body_ar' => "1. العمولة بتتحسب على إيراد التاجر الفعلي من رفع الأرقام الشهري.\n2. أي عرض خارج الأسعار القياسية محتاج موافقة مدير المبيعات.\n3. بيانات التجار سرية ومتخرجش برا الشركة.",
    'body' => "1. Commission is worked out on the merchant's real revenue from the monthly upload.\n2. Any offer outside the standard prices needs the sales manager.\n3. Merchant data stays inside the company."]);
  insert('policies', ['title' => 'Hub and field safety', 'title_ar' => 'السلامة في الهاب والشغل الميداني', 'category' => 'safety', 'version' => 1, 'published_at' => now(), 'published_by' => $hr, 'active' => 1,
    'audience' => json_encode(['schedules' => ['ground']]),
    'body_ar' => "1. الحذاء والسترة العاكسة إلزاميين في الهاب.\n2. مفيش رفع أحمال تقيلة لوحدك.\n3. أي حادثة تتبلغ لمدير الهاب في نفس اليوم.",
    'body' => "1. Safety shoes and a high visibility vest are a must in the hub.\n2. No lifting heavy loads alone.\n3. Report any accident to the hub manager the same day."]);
  insert('announcements', ['title' => 'Welcome to People of Shiply', 'body' => 'Our new home for everything about your work: attendance, leave, requests, documents and policies. Please read the policies and agree to them from the Policies page.', 'title_ar' => 'أهلا بيكم في People of Shiply', 'body_ar' => 'النظام الجديد لكل شغل الموظفين: الحضور، الإجازات، الطلبات، المستندات والسياسات. اقرأ السياسات ووافق عليها من صفحة السياسات.', 'pinned' => 1, 'created_by' => $hr, 'created_at' => now()]);
  // public holidays come from ensureHolidays(); the demo starts counting attendance on the day it was set up
  $att = setting('attendance'); $att['go_live'] = today(); setSetting('attendance', $att);
  // demo deals (invented clients): one exactly on the standard, one with a discount waiting to be issued
  $std = salesStandard(); $nora = (int) val('SELECT id FROM employees WHERE code = ?', ['S-006']);
  $mkDeal = function (int $owner, string $client, string $status, ?callable $tweak = null) use ($std) {
    $d = $std; $d['client']['name'] = $client; $d['contract']['party']['name'] = $client; $d['contract']['no'] = 'DRAFT'; if ($tweak) $d = $tweak($d);
    return insert('deals', ['number' => nextDealNumber('number', 'DL'), 'client' => $client, 'owner_id' => $owner, 'status' => $status, 'data' => json_encode($d, JSON_UNESCAPED_UNICODE),
      'revision' => 1, 'locked' => 0, 'created_at' => now(), 'updated_at' => now()]);
  };
  $nile = $mkDeal($nora, 'Nile Home Store', 'offer_sent');
  $delta = $mkDeal($omar, 'Delta Fashion Co.', 'draft', function ($d) { foreach ($d['services'] as &$s) $s['prices'] = array_map(fn($p) => round($p * 0.95), $s['prices']); return $d; });
  // demo CRM leads (invented companies and numbers)
  $mkLead = function (array $l) {
    $id = insert('leads', $l + ['number' => nextLeadNumber(), 'created_at' => now(), 'updated_at' => now()]);
    leadLog($id, 'stage', $l['stage'] ?? 'new', 0);
    return $id;
  };
  $l1 = $mkLead(['company' => 'Nile Home Store', 'contact_name' => 'Karim Adel', 'phone' => '01000000001', 'city' => 'Cairo', 'business_type' => 'Home goods', 'monthly_volume' => 1200, 'revenue_per_shipment' => 45, 'source' => 'referral', 'stage' => 'offer', 'owner_id' => $nora, 'deal_id' => $nile, 'next_action' => 'Call about the offer', 'next_action_at' => date('Y-m-d', strtotime('+2 days'))]);
  update('deals', $nile, ['lead_id' => $l1]);
  $l2 = $mkLead(['company' => 'Delta Fashion Co.', 'contact_name' => 'Mona Fathy', 'phone' => '01000000002', 'city' => 'Mansoura', 'business_type' => 'Fashion', 'monthly_volume' => 3000, 'revenue_per_shipment' => 38, 'source' => 'cold_call', 'stage' => 'offer', 'owner_id' => $omar, 'deal_id' => $delta, 'next_action' => 'Send the revised prices', 'next_action_at' => today()]);
  update('deals', $delta, ['lead_id' => $l2]);
  $mkLead(['company' => 'Sunrise Cosmetics', 'contact_name' => 'Hany Saad', 'phone' => '01000000003', 'email' => 'hany@example.com', 'city' => 'Giza', 'business_type' => 'Beauty', 'monthly_volume' => 600, 'revenue_per_shipment' => 52, 'source' => 'website', 'stage' => 'new', 'owner_id' => $nora, 'message' => 'We ship about 20 orders a day and want COD.', 'next_action' => 'اتصل بالعميل', 'next_action_at' => today()]);
  $mkLead(['company' => 'Gadget Hub EG', 'contact_name' => 'Sara Nabil', 'phone' => '01000000004', 'city' => 'Alexandria', 'business_type' => 'Electronics', 'monthly_volume' => 900, 'source' => 'social', 'stage' => 'qualified', 'owner_id' => $omar, 'next_action' => 'Prepare the price card', 'next_action_at' => date('Y-m-d', strtotime('-1 day'))]);
  $mkLead(['company' => 'Bookworm Egypt', 'contact_name' => 'Ali Hassan', 'phone' => '01000000005', 'city' => 'Cairo', 'business_type' => 'Books', 'monthly_volume' => 250, 'source' => 'event', 'stage' => 'contacted', 'owner_id' => $nora]);
  // two invented merchants already live: Nora signed them, Dina looks after them; three months of numbers from the main system
  $won = function (string $client, string $no, int $owner, int $am, string $since) use ($std) {
    $d = $std; $d['client']['name'] = $client; $d['contract']['party']['name'] = $client; $d['contract']['no'] = $no;
    return insert('deals', ['number' => nextDealNumber('number', 'DL'), 'client' => $client, 'owner_id' => $owner, 'am_id' => $am, 'status' => 'won', 'contract_no' => $no,
      'data' => json_encode($d, JSON_UNESCAPED_UNICODE), 'revision' => 1, 'locked' => 1, 'issued_at' => $since, 'verified_at' => $since, 'created_at' => $since, 'updated_at' => $since]);
  };
  $m = fn(int $back) => date('Y-m', strtotime("first day of -$back months"));
  $w1 = $won('Cairo Kitchenware', 'SH-DEMO-01', $nora, $dina, date('Y-m-d H:i:s', strtotime('first day of -3 months')));
  $w2 = $won('Pyramids Pet Supplies', 'SH-DEMO-02', $nora, $dina, date('Y-m-d H:i:s', strtotime('first day of -1 months')));
  foreach ([[$w1, 3, 400, 26000], [$w1, 2, 520, 33800], [$w1, 1, 610, 39650], [$w2, 1, 180, 12600]] as [$deal, $back, $ships, $rev])
    insert('merchant_months', ['month' => $m($back), 'deal_id' => $deal, 'shipments' => $ships, 'revenue' => $rev, 'uploaded_by' => $hr, 'at' => now()]);
  // last month's targets, set by hand as agreed
  foreach ([[$nora, 'new_clients', 2], [$nora, 'revenue_new_clients', 15000], [$nora, 'leads_contacted', 10], [$dina, 'am_volume', 700], [$dina, 'am_asp', 70], [$dina, 'am_churn', 10]] as [$emp, $k, $t])
    insert('kpi_values', ['month' => $m(1), 'employee_id' => $emp, 'metric' => $k, 'target' => $t, 'uploaded_by' => $hr, 'at' => now()]);
  // two invented cases for the hub manager: one decided with a verbal warning, one cash shortage waiting for the response
  $hub = employeeRow((int) val('SELECT id FROM employees WHERE code = ?', ['S-007']));
  $c1 = openCase($hub, 'conduct', ['title' => 'مخالفة / Conduct: the hub opened late twice in one week (demo)', 'report' => 'The hub opened 40 and 55 minutes late on two days in one week; drivers waited for their shipments (demo).'], $ceo);
  update('cases', (int) $c1['id'], ['response' => 'Traffic on the ring road both days. I will leave earlier (demo).', 'responded_at' => now(), 'decision' => 'warning', 'decision_note' => 'Response noted; a verbal warning as the first step (demo).',
    'decided_by' => $ceo, 'decided_at' => now(), 'status' => 'decided', 'appeal_due' => addWorkDays($hub, today(), 5),
    'warning_id' => insert('warnings', ['employee_id' => $hub['id'], 'step' => 'verbal', 'reason' => $c1['number'] . ': late opening of the hub twice in one week (demo).', 'issued_by' => $ceo, 'issued_at' => now(), 'status' => 'active', 'expires_on' => date('Y-m-d', strtotime('+6 months'))])]);
  openCaseFor($hub, 'shortage', ['amount' => 350, 'day' => date('Y-m-d', strtotime('-2 days')), 'report' => 'The evening COD handover was 350 EGP short against the reconciliation sheet (demo).', 'evidence' => 'Reconciliation sheet (demo)'], $hr);
  if (function_exists('hrplusSeed')) hrplusSeed(); // invented custody, training, contracts and candidates
  if (function_exists('contactsSeed')) contactsSeed(); // invented mobiles, personal emails and emergency contacts (S-008 left without, as a new joiner)
  if (function_exists('custodySeed')) custodySeed();   // phone numbers on the company phone and SIM, receipts, one signed scan placeholder, one repaired issue
  if (function_exists('legalSeed')) legalSeed(); // approved starter contract templates, the demo lawyer S-011, three outside contracts
  if (function_exists('recruitSeed')) recruitSeed(); // invented applicants from the careers page, interviews and one offer letter sent
  unset($_SESSION['uid']);
}
