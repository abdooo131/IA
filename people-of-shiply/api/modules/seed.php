<?php
// Demo data for trying the system. Only runs on an empty database when config seed_demo is true. All names are invented.
declare(strict_types=1);

function seedDemo(): void {
  $pin = password_hash('shiply123', PASSWORD_DEFAULT);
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
  $ceo = $mk(['code' => 'S-001', 'name' => 'Ahmed Mansour', 'name_ar' => 'أحمد منصور', 'title' => 'Chief Executive Officer', 'department_id' => $d['Management'], 'role' => 'ceo', 'hire_date' => $ago('-14 months'), 'basic' => 60000, 'allowances' => 10000, 'insured_wage' => 14500, 'birth_date' => '1988-04-12']);
  $hr = $mk(['code' => 'S-002', 'name' => 'Mona Adel', 'name_ar' => 'منى عادل', 'title' => 'HR Lead', 'department_id' => $d['Human Resources'], 'manager_id' => $ceo, 'role' => 'hr', 'hire_date' => $ago('-13 months'), 'basic' => 28000, 'allowances' => 4000, 'insured_wage' => 14500, 'birth_date' => '1991-09-02']);
  $mk(['code' => 'S-003', 'name' => 'Karim Samy', 'name_ar' => 'كريم سامي', 'title' => 'Finance Manager', 'department_id' => $d['Finance'], 'manager_id' => $ceo, 'role' => 'finance', 'hire_date' => $ago('-12 months'), 'basic' => 30000, 'allowances' => 4000, 'insured_wage' => 14500, 'birth_date' => '1990-01-20']);
  $sm = $mk(['code' => 'S-004', 'name' => 'Hala Fouad', 'name_ar' => 'هالة فؤاد', 'title' => 'Sales Manager', 'department_id' => $d['Sales & Merchant Accounts'], 'manager_id' => $ceo, 'role' => 'sales_manager', 'hire_date' => $ago('-11 months'), 'basic' => 32000, 'allowances' => 6000, 'insured_wage' => 14500, 'birth_date' => '1989-06-15', 'field_work' => 1]);
  $omar = $mk(['code' => 'S-005', 'name' => 'Omar Khaled', 'name_ar' => 'عمر خالد', 'title' => 'Account Executive', 'department_id' => $d['Sales & Merchant Accounts'], 'manager_id' => $sm, 'role' => 'sales', 'hire_date' => $ago('-70 days'), 'status' => 'probation', 'contract_signed' => 0, 'basic' => 15000, 'allowances' => 3000, 'insured_wage' => 9000, 'birth_date' => '1998-03-08', 'field_work' => 1, 'national_id' => '29803080100000', 'address' => 'مدينة نصر، القاهرة']);
  $mk(['code' => 'S-006', 'name' => 'Nora Hassan', 'name_ar' => 'نورا حسن', 'title' => 'Account Executive', 'department_id' => $d['Sales & Merchant Accounts'], 'manager_id' => $sm, 'role' => 'sales', 'hire_date' => $ago('-10 months'), 'basic' => 16000, 'allowances' => 3000, 'insured_wage' => 9000, 'birth_date' => '1996-11-30', 'field_work' => 1]);
  $mk(['code' => 'S-007', 'name' => 'Youssef Tarek', 'name_ar' => 'يوسف طارق', 'title' => 'Hub Manager', 'department_id' => $d['Field Operations'], 'manager_id' => $ceo, 'hire_date' => $ago('-9 months'), 'basic' => 20000, 'allowances' => 3000, 'insured_wage' => 10000, 'birth_date' => '1993-02-14']);
  $mk(['code' => 'S-008', 'name' => 'Salma Nabil', 'name_ar' => 'سلمى نبيل', 'title' => 'Customer Support Agent', 'department_id' => $d['Customer Support'], 'manager_id' => $ceo, 'hire_date' => $ago('-20 days'), 'status' => 'probation', 'contract_signed' => 0, 'basic' => 9000, 'allowances' => 1500, 'insured_wage' => 6000, 'birth_date' => '2000-07-19']);
  $mk(['code' => 'S-009', 'name' => 'IT Admin', 'name_ar' => 'مسؤول النظام', 'title' => 'System Administrator', 'department_id' => $d['Management'], 'manager_id' => $ceo, 'role' => 'admin', 'hire_date' => $ago('-6 months'), 'basic' => 18000, 'insured_wage' => 9000]);
  $_SESSION['uid'] = $hr;
  foreach (all("SELECT id, hire_date FROM employees WHERE status = 'probation'") as $e) createChecklist('onboarding', (int) $e['id'], $e['hire_date']);
  ensureTemplates();
  issueDocument('employee_contract', $omar, [], null, $hr);
  insert('policies', ['title' => 'Attendance and punctuality', 'title_ar' => 'لائحة الحضور والانصراف', 'category' => 'attendance', 'version' => 1, 'published_at' => now(), 'published_by' => $hr, 'active' => 1,
    'body_ar' => "1. مواعيد العمل حسب الشيفت المسجل لكل موظف.\n2. تسجيل الحضور والانصراف من التطبيق داخل نطاق موقع العمل، مع صورة شخصية عند الحضور.\n3. فترة السماح 15 دقيقة. مسموح بـ 3 تأخيرات في الشهر، وبعدها تطبق الجزاءات حسب لائحة الجزاءات.\n4. نسيان تسجيل الانصراف يحتاج طلب تصحيح يوافق عليه المدير المباشر.\n5. بيانات الموقع والصورة تستخدم لإثبات الحضور فقط، ويطلع عليها المدير المباشر والموارد البشرية.",
    'body' => "1. Working hours follow each employee's shift.\n2. Check in and out from the app within the work site, with a selfie at check in.\n3. 15 minutes grace. 3 late arrivals allowed per month; after that penalties apply.\n4. A missed check out needs a correction request approved by the line manager.\n5. Location and selfie data are used only to prove attendance and are seen only by the line manager and HR."]);
  insert('policies', ['title' => 'Leave policy', 'title_ar' => 'لائحة الإجازات', 'category' => 'leave', 'version' => 1, 'published_at' => now(), 'published_by' => $hr, 'active' => 1,
    'body_ar' => "1. 15 يوم في السنة الأولى بعد 6 شهور، و21 يوم من السنة الثانية، و30 يوم بعد 10 سنين أو سن 50، و45 يوم لذوي الإعاقة.\n2. الإجازة العارضة 7 أيام في السنة بحد أقصى يومين في المرة، وتخصم من الرصيد السنوي.\n3. كل الإجازات تطلب من النظام وتعتمد من المدير المباشر ثم الموارد البشرية، والإجازة بدون أجر تحتاج موافقة الرئيس التنفيذي.",
    'body' => "1. 15 days in the first year after 6 months, 21 days from the second year, 30 days after 10 years or age 50, 45 days for people with disabilities.\n2. Casual leave is 7 days a year, at most 2 at a time, deducted from annual leave.\n3. All leave is requested in the system and approved by the line manager then HR; unpaid leave also needs the CEO."]);
  insert('policies', ['title' => 'Confidentiality and data', 'title_ar' => 'سياسة السرية وحماية البيانات', 'category' => 'conduct', 'version' => 1, 'published_at' => now(), 'published_by' => $hr, 'active' => 1,
    'body_ar' => "1. بيانات التجار والعملاء والأسعار سرية ولا تشارك خارج الشركة.\n2. ممنوع تصوير أو نقل بيانات من أنظمة الشركة لأجهزة شخصية.\n3. أي تسريب يعتبر مخالفة جسيمة.", 'body' => "1. Merchant, customer and pricing data is confidential and never shared outside the company.\n2. Do not copy company data to personal devices.\n3. Any leak is a serious violation."]);
  insert('announcements', ['title' => 'أهلا بيكم في People of Shiply', 'body' => 'النظام الجديد لكل شغل الموظفين: الحضور، الإجازات، الطلبات، المستندات والسياسات. اقرأ السياسات ووافق عليها من صفحة السياسات.', 'pinned' => 1, 'created_by' => $hr, 'created_at' => now()]);
  foreach ([['2027-01-07', 'Coptic Christmas', 'عيد الميلاد المجيد'], ['2027-01-25', 'Revolution Day', 'عيد ثورة 25 يناير'], ['2027-04-25', 'Sinai Liberation Day', 'عيد تحرير سيناء'], ['2027-05-01', 'Labour Day', 'عيد العمال']] as [$day, $n, $a])
    insert('holidays', ['day' => $day, 'name' => $n, 'name_ar' => $a]);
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
  $l1 = $mkLead(['company' => 'Nile Home Store', 'contact_name' => 'Karim Adel', 'phone' => '01000000001', 'city' => 'Cairo', 'business_type' => 'Home goods', 'monthly_volume' => 1200, 'source' => 'referral', 'stage' => 'offer', 'owner_id' => $nora, 'deal_id' => $nile, 'next_action' => 'Call about the offer', 'next_action_at' => date('Y-m-d', strtotime('+2 days'))]);
  update('deals', $nile, ['lead_id' => $l1]);
  $l2 = $mkLead(['company' => 'Delta Fashion Co.', 'contact_name' => 'Mona Fathy', 'phone' => '01000000002', 'city' => 'Mansoura', 'business_type' => 'Fashion', 'monthly_volume' => 3000, 'source' => 'cold_call', 'stage' => 'offer', 'owner_id' => $omar, 'deal_id' => $delta, 'next_action' => 'Send the revised prices', 'next_action_at' => today()]);
  update('deals', $delta, ['lead_id' => $l2]);
  $mkLead(['company' => 'Sunrise Cosmetics', 'contact_name' => 'Hany Saad', 'phone' => '01000000003', 'email' => 'hany@example.com', 'city' => 'Giza', 'business_type' => 'Beauty', 'monthly_volume' => 600, 'source' => 'website', 'stage' => 'new', 'owner_id' => $nora, 'message' => 'We ship about 20 orders a day and want COD.', 'next_action' => 'اتصل بالعميل', 'next_action_at' => today()]);
  $mkLead(['company' => 'Gadget Hub EG', 'contact_name' => 'Sara Nabil', 'phone' => '01000000004', 'city' => 'Alexandria', 'business_type' => 'Electronics', 'monthly_volume' => 900, 'source' => 'social', 'stage' => 'qualified', 'owner_id' => $omar, 'next_action' => 'Prepare the price card', 'next_action_at' => date('Y-m-d', strtotime('-1 day'))]);
  $mkLead(['company' => 'Bookworm Egypt', 'contact_name' => 'Ali Hassan', 'phone' => '01000000005', 'city' => 'Cairo', 'business_type' => 'Books', 'monthly_volume' => 250, 'source' => 'event', 'stage' => 'contacted', 'owner_id' => $nora]);
  unset($_SESSION['uid']);
}
