<?php
// Built in document templates (Arabic first). Draft wording: Shiply's lawyer must review before real use.
declare(strict_types=1);

function sigBlock(string $left = 'الطرف الأول (الشركة)', string $right = 'الطرف الثاني (الموظف)'): string {
  return "<div class=\"sigs\"><div><b>$left</b><p>الاسم: {{company_legal_ar}}</p><p>التوقيع: ........................</p><p>الختم:</p></div>"
    . "<div><b>$right</b><p>الاسم: {{name_ar}}</p><p>التوقيع: ........................</p><p>التاريخ: ........................</p></div></div>";
}
function hrSign(): string {
  return '<div class="sigs one"><div><b>إدارة الموارد البشرية</b><p>التوقيع: ........................</p><p>الختم:</p></div></div>';
}

function builtInTemplates(): array {
  $kv = fn(array $rows) => '<table class="kv">' . implode('', array_map(fn($r) => "<tr><th>{$r[0]}</th><td>{$r[1]}</td></tr>", $rows)) . '</table>';
  return [
    ['employee_contract', 'Employment contract', 'عقد عمل', 'EMP', 'company,employee', 'contract_signed',
      '<h1>عقد عمل</h1><p class="sub">رقم {{number}} · محرر في {{company_city_ar}} بتاريخ {{today}}</p>'
      . '<p>إنه في يوم {{today}} تحرر هذا العقد بين كل من:</p>'
      . '<p><b>أولا:</b> {{company_legal_ar}}، سجل تجاري رقم {{commercial_register}}، وعنوانها {{company_address_ar}}، ويشار إليها في هذا العقد بالطرف الأول.</p>'
      . '<p><b>ثانيا:</b> السيد/ة {{name_ar}}، الرقم القومي {{national_id}}، والمقيم/ة في {{address}}، ويشار إليه/ا في هذا العقد بالطرف الثاني.</p>'
      . '<p>وقد اتفق الطرفان وهما بكامل أهليتهما على ما يلي:</p><ol class="clauses">'
      . '<li><b>الوظيفة:</b> يعمل الطرف الثاني لدى الطرف الأول بوظيفة {{title}} بإدارة {{department_ar}}، ويؤدي المهام الواردة في الوصف الوظيفي المعتمد وأي مهام مماثلة يكلفه بها رئيسه المباشر.</li>'
      . '<li><b>مدة العقد وبدايته:</b> يبدأ العمل اعتبارا من {{hire_date}}، ونوع التعاقد {{contract_type_ar}}.</li>'
      . '<li><b>فترة الاختبار:</b> يخضع الطرف الثاني لفترة اختبار مدتها {{probation_months}} أشهر تنتهي في {{probation_end}}، ويجوز للطرف الأول خلالها إنهاء العقد إذا ثبت عدم صلاحية الطرف الثاني للعمل، وذلك وفقا لأحكام قانون العمل.</li>'
      . '<li><b>الأجر:</b> يتقاضى الطرف الثاني أجرا أساسيا شهريا قدره {{basic}} جنيه، وبدلات قدرها {{allowances}} جنيه، بإجمالي {{total}} جنيه شهريا، يصرف في نهاية كل شهر بالتحويل البنكي، ويخضع للاستقطاعات القانونية من ضرائب وتأمينات.</li>'
      . '<li><b>مواعيد العمل:</b> من الساعة {{shift_start}} إلى الساعة {{shift_end}}، خمسة أيام في الأسبوع، وفقا للائحة تنظيم العمل والحضور والانصراف المعتمدة لدى الطرف الأول.</li>'
      . '<li><b>الإجازات:</b> يستحق الطرف الثاني الإجازات المقررة بقانون العمل ولائحة الشركة.</li>'
      . '<li><b>التأمينات الاجتماعية:</b> يلتزم الطرف الأول بالتأمين على الطرف الثاني وفقا لقانون التأمينات الاجتماعية والمعاشات.</li>'
      . '<li><b>السرية:</b> يلتزم الطرف الثاني بالمحافظة على أسرار العمل وبيانات العملاء والتجار وعدم إفشائها أثناء العمل وبعد انتهائه.</li>'
      . '<li><b>العهد:</b> يلتزم الطرف الثاني بالمحافظة على ما يسلم إليه من عهد وردها عند الطلب أو عند انتهاء العلاقة.</li>'
      . '<li><b>اللوائح:</b> يقر الطرف الثاني باطلاعه على لوائح وسياسات الشركة المنشورة على نظام People of Shiply والتزامه بها.</li>'
      . '<li><b>القانون:</b> يخضع هذا العقد لأحكام قانون العمل المصري، وتختص محاكم {{company_city_ar}} بأي نزاع ينشأ عنه.</li>'
      . '<li>تحرر هذا العقد من نسختين بيد كل طرف نسخة للعمل بموجبها.</li></ol>' . sigBlock()],
    ['probation_confirmation', 'Probation confirmation', 'خطاب تثبيت بعد فترة الاختبار', 'PRB', 'company,employee', 'status_active',
      '<h1>خطاب تثبيت</h1><p class="sub">رقم {{number}} · بتاريخ {{today}}</p><p>السيد/ة {{name_ar}} (كود {{code}})</p>'
      . '<p>يسعدنا إبلاغكم باجتيازكم فترة الاختبار بنجاح بوظيفة {{title}} بإدارة {{department_ar}}، وتثبيتكم في العمل اعتبارا من {{probation_end}}، مع استمرار باقي شروط عقد العمل كما هي.</p>'
      . '<p>نتمنى لكم دوام التوفيق مع فريق {{company_name_ar}}.</p>' . sigBlock('عن الشركة', 'علم الموظف')],
    ['contract_change', 'Contract change', 'ملحق تعديل عقد العمل', 'CHG', 'company,employee', 'apply_change',
      '<h1>ملحق تعديل عقد العمل</h1><p class="sub">رقم {{number}} · بتاريخ {{today}}</p><p>بين {{company_legal_ar}} والسيد/ة {{name_ar}} (كود {{code}})، اتفق الطرفان على تعديل عقد العمل اعتبارا من {{effective_date}} كما يلي:</p>'
      . $kv([['الوظيفة الجديدة', '{{new_title}}'], ['الأجر الأساسي الجديد', '{{new_basic}} جنيه'], ['البدلات الجديدة', '{{new_allowances}} جنيه'], ['سبب التعديل', '{{change_reason}}']])
      . '<p>وتظل باقي بنود عقد العمل سارية دون تغيير.</p>' . sigBlock()],
    ['final_settlement', 'Final settlement and clearance', 'مخالصة نهائية وإخلاء طرف', 'FIN', 'company,employee', 'status_left',
      '<h1>مخالصة نهائية وإخلاء طرف</h1><p class="sub">رقم {{number}} · بتاريخ {{today}}</p>'
      . '<p>أقر أنا {{name_ar}}، الرقم القومي {{national_id}}، والذي كنت أعمل بوظيفة {{title}} لدى {{company_legal_ar}} حتى {{last_day}}، بأنني استلمت كافة مستحقاتي المالية حتى تاريخه، وقدرها {{settlement_amount}} جنيه، وأنني سلمت كافة العهد التي كانت في حوزتي، ولا يحق لي مطالبة الشركة بأي مبالغ أخرى.</p>'
      . sigBlock('عن الشركة', 'المقر بما فيه')],
    ['letter_salary_certificate', 'Salary certificate', 'شهادة مفردات مرتب', 'LTR', 'hr', '',
      '<h1>شهادة مفردات مرتب</h1><p class="sub">رقم {{number}} · بتاريخ {{today}}</p><p>إلى: {{addressed_to}}</p>'
      . '<p>تشهد {{company_legal_ar}} بأن السيد/ة {{name_ar}}، الرقم القومي {{national_id}}، يعمل لديها بوظيفة {{title}} منذ {{hire_date}}، وأن مفردات مرتبه الشهري كالآتي:</p>'
      . $kv([['الأجر الأساسي', '{{basic}} جنيه'], ['البدلات', '{{allowances}} جنيه'], ['الإجمالي', '{{total}} جنيه']]) . '<p>وقد أعطيت له هذه الشهادة بناء على طلبه دون أدنى مسؤولية على الشركة.</p>' . hrSign()],
    ['letter_experience', 'Experience certificate', 'شهادة خبرة', 'LTR', 'hr', '',
      '<h1>شهادة خبرة</h1><p class="sub">رقم {{number}} · بتاريخ {{today}}</p><p>إلى: {{addressed_to}}</p>'
      . '<p>تشهد {{company_legal_ar}} بأن السيد/ة {{name_ar}}، الرقم القومي {{national_id}}، عمل لديها بوظيفة {{title}} بإدارة {{department_ar}} اعتبارا من {{hire_date}}، وكان مثالا للالتزام وحسن الخلق.</p>'
      . '<p>وقد أعطيت له هذه الشهادة بناء على طلبه دون أدنى مسؤولية على الشركة.</p>' . hrSign()],
    ['letter_to_whom', 'To whom it may concern', 'خطاب لمن يهمه الأمر', 'LTR', 'hr', '',
      '<h1>لمن يهمه الأمر</h1><p class="sub">رقم {{number}} · بتاريخ {{today}}</p><p>إلى: {{addressed_to}}</p>'
      . '<p>تشهد {{company_legal_ar}} بأن السيد/ة {{name_ar}}، الرقم القومي {{national_id}}، يعمل لديها بوظيفة {{title}} منذ {{hire_date}} ولا يزال على رأس العمل حتى تاريخه.</p>'
      . '<p>وقد أعطي هذا الخطاب بناء على طلبه دون أدنى مسؤولية على الشركة.</p>' . hrSign()],
    ['letter_embassy', 'Embassy letter', 'خطاب للسفارة', 'LTR', 'hr', '',
      '<h1>To the Embassy</h1><p class="sub">No. {{number}} · {{today}}</p><p>To: {{addressed_to}}</p>'
      . '<p>This is to certify that Mr./Ms. {{name}}, holder of national ID {{national_id}}, has been employed by {{company_legal}} as {{title}} since {{hire_date}}, with a total monthly salary of EGP {{total}}.</p>'
      . '<p>The company has approved the employee\'s leave for the travel period and confirms that the employee will resume work upon return.</p>' . hrSign()],
    ['letter_insurance_statement', 'Social insurance statement', 'بيان تأميني', 'LTR', 'hr', '',
      '<h1>بيان تأميني</h1><p class="sub">رقم {{number}} · بتاريخ {{today}}</p><p>إلى: {{addressed_to}}</p>'
      . '<p>تشهد {{company_legal_ar}} بأن السيد/ة {{name_ar}}، الرقم القومي {{national_id}}، مؤمن عليه لديها اعتبارا من {{hire_date}} بأجر تأميني قدره {{insured_wage}} جنيه.</p>' . hrSign()],
  ];
}

function ensureTemplates(): void {
  foreach (builtInTemplates() as [$key, $title, $titleAr, $prefix, $signers, $unlocks, $body]) {
    if (!val('SELECT COUNT(*) FROM doc_templates WHERE tkey = ?', [$key]))
      insert('doc_templates', ['tkey' => $key, 'title' => $title, 'title_ar' => $titleAr, 'prefix' => $prefix, 'signers' => $signers, 'unlocks' => $unlocks, 'body' => $body, 'active' => 1]);
  }
}
