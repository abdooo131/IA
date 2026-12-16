<?php
// People of Shiply: starter contract templates for the template library (modules/legal.php).
// Every text here is a starting draft written from the person's file and Egyptian labour practice as we understand it.
// It is NOT legal advice and makes no claim of legal accuracy: every clause marked [للمراجعة القانونية / Lawyer to review] is for the lawyer,
// and on a real server these templates start as drafts that the lawyer reviews and only the CEO approves.
declare(strict_types=1);

/** One article in Arabic and English. */
function ctA(int &$n, string $ar, string $en, bool $review = false): array {
  $n++;
  $note = $review ? '<p class="lawyer-note">[للمراجعة القانونية / Lawyer to review]</p>' : '';
  return ['<h3>البند ' . $n . '</h3>' . $ar . $note, '<h3>Article ' . $n . '</h3>' . $en . $note];
}
/** Build an employment contract from the options of one kind of employee. */
function ctBuild(array $o): array {
  $o += ['kind_ar' => 'غير محدد المدة', 'kind_en' => 'open ended', 'fixed' => false, 'part' => false, 'intern' => false, 'courier' => false, 'hub' => false,
    'on_call' => false, 'commission' => false, 'kpis' => true, 'manager' => false, 'support' => false, 'title_ar' => 'عقد عمل', 'title_en' => 'Employment contract'];
  $n = 0; $A = []; $E = [];
  $add = function (array $p) use (&$A, &$E) { $A[] = $p[0]; $E[] = $p[1]; };
  $headAr = '<h1>' . $o['title_ar'] . '</h1><p>رقم العقد: {{number}} · تاريخ التحرير: {{today}}</p>'
    . '<p>إنه في يوم {{today}} تم الاتفاق بين كل من:</p>'
    . '<p><b>الطرف الأول:</b> {{company_legal_ar}} ({{company_name_ar}})، سجل تجاري رقم {{commercial_register}}، وعنوانها {{company_address_ar}}، ويمثلها في التوقيع الممثل القانوني أو من يفوضه.</p>'
    . '<p><b>الطرف الثاني:</b> السيد/ة {{name_ar}}، الرقم القومي {{national_id}}، والمقيم/ة في {{address}}، رقم الموظف {{code}}.</p>'
    . '<p>وقد أقر الطرفان بأهليتهما للتعاقد واتفقا على ما يلي:</p>';
  $headEn = '<h1>' . $o['title_en'] . '</h1><p>Contract number: {{number}} · Date: {{today}}</p>'
    . '<p>This contract is made on {{today}} between:</p>'
    . '<p><b>First party (the company):</b> {{company_legal}} ({{company_name}}), commercial register {{commercial_register}}, represented by its legal representative or their delegate.</p>'
    . '<p><b>Second party (the employee):</b> {{name}}, national ID {{national_id}}, living at {{address}}, employee code {{code}}.</p>'
    . '<p>Both parties confirm they are able to contract and agree as follows:</p>';
  // 1. job and place
  $add(ctA($n, '<p>يعمل الطرف الثاني لدى الطرف الأول بوظيفة <b>{{title}}</b> بقسم {{department_ar}}، الدرجة {{grade}} ({{grade_title}})، ويتبع مباشرة {{manager_name_ar}}.</p>'
    . '<p>مكان العمل الأساسي: {{site_name}}. يجوز للطرف الأول نقل الطرف الثاني إلى أي فرع أو موقع آخر داخل نفس المحافظة أو المحافظات المجاورة بحسب حاجة العمل، دون تخفيض الأجر ومع تحمل الشركة أي تكلفة انتقال إضافية.</p>',
    '<p>The employee works for the company as <b>{{title}}</b> in the {{department}} department, grade {{grade}} ({{grade_title}}), reporting to {{manager_name}}.</p>'
    . '<p>Main place of work: {{site_name}}. The company may move the employee to another branch or site in the same or a nearby governorate when the work needs it, without lowering pay and covering any extra travel cost.</p>', true));
  // 2. term and probation
  if ($o['fixed']) $add(ctA($n, '<p>مدة هذا العقد محددة، تبدأ في {{contract_start}} وتنتهي في {{end_date}}، ويجوز تجديدها باتفاق مكتوب. إذا استمر الطرفان في تنفيذ العقد بعد انتهاء مدته، أو تكرر تجديده، قد يعتبر العقد غير محدد المدة بحسب القانون.</p>',
    '<p>This is a fixed term contract from {{contract_start}} to {{end_date}}. It may be renewed in writing. If both parties carry on after the end date, or it is renewed several times, the law may treat it as open ended.</p>', true));
  elseif ($o['intern']) $add(ctA($n, '<p>هذا عقد تدريب لمدة محددة تبدأ في {{contract_start}} وتنتهي في {{end_date}}، الغرض منه اكتساب الطرف الثاني الخبرة العملية تحت إشراف {{manager_name_ar}}، ولا يترتب عليه التزام بالتعيين بعد انتهائه.</p>',
    '<p>This is a training contract from {{contract_start}} to {{end_date}} so the trainee gains practical experience under {{manager_name}}. It carries no promise of a job when it ends.</p>', true));
  else $add(ctA($n, '<p>هذا العقد ' . $o['kind_ar'] . '، ويبدأ من {{hire_date}}.</p>', '<p>This contract is ' . $o['kind_en'] . ' and starts on {{hire_date}}.</p>'));
  if (!$o['intern']) $add(ctA($n, '<p>يخضع الطرف الثاني لفترة اختبار مدتها {{probation_months}} شهور تنتهي في {{probation_end}}، لا تزيد عن الحد القانوني، ولا يجوز تعيينه تحت الاختبار أكثر من مرة لدى الطرف الأول.</p>',
    '<p>The employee is on probation for {{probation_months}} months ending {{probation_end}}, not longer than the legal limit, and may not be put on probation twice by the company.</p>', true));
  // 3. pay
  $add(ctA($n, '<p>يتقاضى الطرف الثاني أجرا شهريا موزعا كالتالي، ويصرف {{pay_day_ar}} بالتحويل البنكي:</p>{{pay_table}}',
    '<p>The employee is paid monthly as below, on {{pay_day}}, by bank transfer:</p><p>(the table above shows each item in Arabic and English)</p>'));
  // 4. social insurance
  $add(ctA($n, '<p>يلتزم الطرف الأول بالاشتراك عن الطرف الثاني في التأمينات الاجتماعية على أجر تأميني قدره {{insured_wage}} جنيه، رقم التأمين {{insurance_no}}، تاريخ الاشتراك {{insurance_date}}، ويخصم نصيب الطرف الثاني من أجره بحسب القانون.</p>',
    '<p>The company registers the employee with social insurance on an insured salary of {{insured_wage}} EGP, insurance number {{insurance_no}}, registered on {{insurance_date}}. The employee\'s share is deducted from pay as the law sets.</p>', true));
  // 5. hours, rest days, overtime, on call
  $hoursAr = $o['part'] ? '<p>يعمل الطرف الثاني بدوام جزئي بحسب الجدول المتفق عليه، بما لا يزيد عن نصف ساعات العمل الكاملة أسبوعيا، ومواعيده المعتادة من {{shift_start}} إلى {{shift_end}}.</p>'
    : '<p>نظام العمل: {{work_pattern_ar}}، بعدد {{weekly_hours}} ساعة أسبوعيا، من {{shift_start}} إلى {{shift_end}}، تتخللها فترة راحة. أيام الراحة الأسبوعية: {{rest_days_ar}}.</p>';
  $hoursEn = $o['part'] ? '<p>The employee works part time on the agreed rota, no more than half of full time hours each week, usually from {{shift_start}} to {{shift_end}}.</p>'
    : '<p>Work pattern: {{work_pattern}}, {{weekly_hours}} hours a week, from {{shift_start}} to {{shift_end}} with a rest break. Weekly rest days: {{rest_days}}.</p>';
  if ($o['on_call']) { $hoursAr .= '<p>يكون الطرف الثاني متاحا تليفونيا يوم {{on_call_day_ar}} للطوارئ الخاصة بحساباته فقط، وهو ليس يوم عمل، وأي عمل فعلي يطلب منه في هذا اليوم يعامل معاملة العمل في يوم الراحة.</p>';
    $hoursEn .= '<p>The employee stays reachable by phone on {{on_call_day}} for emergencies on their accounts only. It is not a working day; any real work asked on that day is treated as work on a rest day.</p>'; }
  $add(ctA($n, $hoursAr . '{{overtime_clause}}', $hoursEn . '<p>(overtime terms are in the Arabic article above, in both languages)</p>', true));
  // 6. leave
  $add(ctA($n, '<p>يستحق الطرف الثاني إجازة سنوية مدفوعة الأجر قدرها {{annual_leave_days}} يوما بعد قضاء المدة القانونية، بالإضافة إلى الإجازات المرضية والعارضة والرسمية بحسب القانون وسياسة الإجازات المنشورة.</p>',
    '<p>The employee has {{annual_leave_days}} days of paid annual leave after the legal qualifying period, plus sick, casual and public holiday leave as the law and the published leave policy say.</p>', true));
  // 7. duties
  $dutAr = '<p>يلتزم الطرف الثاني بأداء العمل بنفسه وبالدقة والأمانة، وباتباع التعليمات وإجراءات العمل المكتوبة، والمحافظة على مواعيد العمل وتسجيل الحضور على People of Shiply.</p>';
  $dutEn = '<p>The employee does the work personally, carefully and honestly, follows instructions and the written procedures, keeps working hours and records attendance on People of Shiply.</p>';
  if ($o['manager']) { $dutAr .= '<p>ويكون مسؤولا عن فريقه: توزيع العمل، اعتماد الطلبات، تقييم الأداء، والإبلاغ عن أي مخالفة.</p>'; $dutEn .= '<p>They lead their team: share the work, approve requests, review performance and report any breach.</p>'; }
  if ($o['support']) { $dutAr .= '<p>ويلتزم بمعايير خدمة العملاء المعتمدة وأوقات الرد، وبعدم مشاركة بيانات العملاء خارج الأنظمة المعتمدة.</p>'; $dutEn .= '<p>They keep to the agreed customer service standards and reply times and never share customer data outside the approved systems.</p>'; }
  $add(ctA($n, $dutAr, $dutEn));
  // 8. couriers and hubs: cash on delivery, shortages, lost parcels, vehicle, fines, fuel
  if ($o['courier'] || $o['hub']) {
    $ar = '<p>يلتزم الطرف الثاني بتسليم المبالغ المحصلة من العملاء عند التسليم (COD) كاملة في نفس يوم التحصيل وبالطريقة المعتمدة، مع إيصال أو تسجيل على النظام. أي عجز في النقدية أو فقد أو تلف للشحنات يثبت بعد تحقيق مكتوب يسمع فيه دفاع الطرف الثاني، ويجوز تحميله قيمته في حدود ما يسمح به القانون من الخصم من الأجر.</p>';
    $en = '<p>The employee hands in all cash collected on delivery (COD) in full on the same day, the approved way, with a receipt or a system record. Any cash shortage or lost or damaged parcel is established after a written investigation in which the employee is heard, and may be charged to them only within the legal limits on deductions from pay.</p>';
    if ($o['courier']) {
      $ar .= '<p>المركبة: إذا كانت المركبة مملوكة للطرف الأول تكون عهدة على الطرف الثاني، ويلتزم بالرخص السارية وقواعد المرور. مخالفات المرور الناتجة عن خطأ الطرف الثاني يتحملها هو، ويتحمل الطرف الأول الوقود والصيانة الدورية للمركبات المملوكة له. إذا كانت المركبة مملوكة للطرف الثاني يستحق بدل وقود واستهلاك يحدد في ملحق.</p>';
      $en .= '<p>Vehicle: a company vehicle is in the employee\'s custody; they keep valid licences and follow traffic rules. Traffic fines caused by the employee\'s fault are theirs; the company pays fuel and routine maintenance for its own vehicles. If the employee uses their own vehicle, a fuel and wear allowance is set in an annex.</p>';
    }
    $add(ctA($n, $ar, $en, true));
  }
  // 9. custody
  $add(ctA($n, '<p>يتسلم الطرف الثاني عهدة العمل الموضحة أدناه ويحافظ عليها، ويلتزم بردها بحالتها عند طلبها أو عند انتهاء العقد، وتسجل أي عهدة لاحقة في سجل العهد على People of Shiply:</p>{{custody_list}}',
    '<p>The employee receives the company property listed in the Arabic article, looks after it and returns it in the same condition when asked or when the contract ends. Anything handed over later is recorded in the custody register on People of Shiply.</p>'));
  // 10. confidentiality, data protection, non solicitation
  $add(ctA($n, '<p>يلتزم الطرف الثاني بالحفاظ على سرية معلومات الطرف الأول وعملائه وتجاره وأسعاره وبيانات الشحنات والمستلمين، أثناء العقد وبعد انتهائه، وبمعالجة البيانات الشخصية فقط لغرض العمل ووفقا لقانون حماية البيانات الشخصية المصري رقم 151 لسنة 2020 وسياسات الشركة.</p>'
    . '<p>ولا يجوز للطرف الثاني لمدة سنة بعد انتهاء العقد استقطاب عملاء أو تجار أو موظفي الطرف الأول الذين تعامل معهم أثناء عمله.</p>',
    '<p>The employee keeps confidential the information of the company, its clients and merchants, its prices, shipment and receiver data, during the contract and after it ends, and handles personal data only for work and as the Egyptian Personal Data Protection Law No. 151 of 2020 and company policies require.</p>'
    . '<p>For one year after the contract ends, the employee will not solicit the company\'s clients, merchants or staff they dealt with at work.</p>', true));
  // 11. policies
  $add(ctA($n, '<p>تعتبر لائحة الجزاءات وسياسات الشركة المنشورة على People of Shiply والتي يوافق عليها الطرف الثاني جزءا لا يتجزأ من هذا العقد، ومنها:</p>{{policies_list}}',
    '<p>The disciplinary rules and the company policies published on People of Shiply that the employee agrees to form part of this contract (listed in the Arabic article).</p>', true));
  // 12. KPIs and commission annexes
  if ($o['kpis']) $add(ctA($n, '<p>يقاس أداء الطرف الثاني بمؤشرات الأداء الموضحة في الملحق، وتستحق مكافأة الأداء بحسب نتيجتها:</p>{{kpi_annex}}',
    '<p>Performance is measured by the KPIs in the annex (in Arabic and English above); the performance bonus follows the result.</p>'));
  if ($o['commission']) $add(ctA($n, '{{commission_annex}}', '<p>The commission annex above (Arabic and English) is renewed every year and may change by written notice without a new contract.</p>', true));
  // 13. ending
  $add(ctA($n, '<p>يجوز لأي من الطرفين إنهاء العقد غير محدد المدة بإخطار كتابي قبل الإنهاء بمدة {{notice_days}} يوما على الأقل (وتزيد المدة لمن تجاوزت خدمته عشر سنوات بحسب القانون)، أو أجر مدة الإخطار بدلا منه. يقدم الطرف الثاني استقالته كتابة. ولا يجوز للطرف الأول الفصل إلا لخطأ جسيم وفقا للقانون وبعد التحقيق.</p>'
    . '<p>عند انتهاء العقد لأي سبب تجرى تسوية نهائية تشمل الأجر المستحق ورصيد الإجازات ومكافأة نهاية الخدمة إن وجدت، وتخصم منها أي سلف أو عهد غير مردودة، وتحسب على People of Shiply (حاسبة التسوية النهائية).</p>',
    '<p>Either party may end an open ended contract with at least {{notice_days}} days written notice (longer after ten years of service, as the law sets), or pay in place of notice. The employee resigns in writing. The company may dismiss only for serious misconduct as the law defines it and after an investigation.</p>'
    . '<p>When the contract ends for any reason, a final settlement is made: pay due, leave balance and any end of service amount, less unpaid advances or unreturned property, worked out on People of Shiply (the final settlement calculator).</p>', true));
  // 14. joining papers
  $add(ctA($n, '<p>يلتزم الطرف الثاني بتقديم أوراق التعيين: صحيفة الحالة الجنائية، الشهادة الصحية، موقف التجنيد للذكور، وصورة الرقم القومي، وغيرها مما يطلب. حالتها الآن:</p>{{papers_list}}',
    '<p>The employee hands in the joining papers: criminal record certificate, health certificate, military status for men, a copy of the national ID and any others asked for. Their status is listed in the Arabic article.</p>', true));
  // 15. language, copies, signatures
  $add(ctA($n, '<p>حرر هذا العقد باللغتين العربية والإنجليزية، وعند الاختلاف يعتد بالنص العربي. حرر من ثلاث نسخ: نسخة لكل طرف ونسخة لمكتب التأمينات، وتحفظ نسخة ممسوحة موقعة على People of Shiply.</p>'
    . '<table class="kv"><tr><th>الطرف الأول</th><td>الاسم: ................ التوقيع: ................ التاريخ: ........</td></tr><tr><th>الطرف الثاني</th><td>{{name_ar}} · التوقيع: ................ التاريخ: ........</td></tr></table>',
    '<p>This contract is in Arabic and English; if they differ, the Arabic text prevails. It is made in three copies: one for each party and one for the social insurance office, and a signed scan is kept on People of Shiply.</p>'
    . '<table class="kv"><tr><th>Company</th><td>Name: ................ Signature: ................ Date: ........</td></tr><tr><th>Employee</th><td>{{name}} · Signature: ................ Date: ........</td></tr></table>'));
  return [$headAr . '<p class="lawyer-note">[مسودة: النص للمراجعة القانونية قبل الاعتماد / Draft: wording for the lawyer to review before approval]</p>' . implode('', $A),
    $headEn . '<p class="lawyer-note">[Draft: wording for the lawyer to review before approval. If the two texts differ, the Arabic prevails.]</p>' . implode('', $E)];
}
/** A service (non employment) contract: freelancers and outside couriers. */
function ctFreelance(): array {
  $n = 0; $A = []; $E = [];
  foreach ([
    ['<p>يقدم الطرف الثاني للطرف الأول خدمات {{title}} بصفته مقدم خدمة مستقل، وليس عاملا لدى الطرف الأول، ولا تربطهما علاقة تبعية.</p>', '<p>The second party provides {{title}} services as an independent service provider, not an employee; there is no employment relationship.</p>', true],
    ['<p>مدة العقد من {{contract_start}} إلى {{end_date}}، ويجوز تجديدها باتفاق مكتوب.</p>', '<p>The contract runs from {{contract_start}} to {{end_date}} and may be renewed in writing.</p>', false],
    ['<p>المقابل: {{total}} جنيه شهريا أو بحسب ملحق الأسعار، يصرف بعد تقديم ما يثبت أداء الخدمة، ويتحمل الطرف الثاني ضرائبه وتأميناته بصفته المستقلة.</p>', '<p>Fee: {{total}} EGP a month or as the price annex says, paid against proof of the service; the second party handles their own tax and insurance as an independent provider.</p>', true],
    ['<p>إذا تضمنت الخدمة تحصيل نقدية من العملاء يلتزم الطرف الثاني بتوريدها كاملة في نفس اليوم، ويتحمل قيمة أي عجز أو فقد للشحنات يثبت أنه بسببه.</p>', '<p>If the service includes collecting cash from customers, the second party hands it in fully the same day and bears any shortage or lost parcel proven to be their fault.</p>', true],
    ['<p>السرية وحماية البيانات وفقا لقانون حماية البيانات الشخصية المصري، أثناء العقد وبعده.</p>', '<p>Confidentiality and data protection under the Egyptian Personal Data Protection Law, during and after the contract.</p>', true],
    ['<p>يجوز لأي طرف إنهاء العقد بإخطار كتابي قبل 15 يوما.</p>', '<p>Either party may end the contract with 15 days written notice.</p>', true],
    ['<p>يعتد بالنص العربي عند الاختلاف. التوقيعات: الطرف الأول ........ الطرف الثاني {{name_ar}} ........ التاريخ ........</p>', '<p>The Arabic text prevails if they differ. Signatures: company ........ second party {{name}} ........ date ........</p>', false],
  ] as [$ar, $en, $r]) { $p = ctA($n, $ar, $en, $r); $A[] = $p[0]; $E[] = $p[1]; }
  return ['<h1>عقد تقديم خدمات</h1><p>رقم {{number}} · {{today}}</p><p><b>الطرف الأول:</b> {{company_legal_ar}}. <b>الطرف الثاني:</b> {{name_ar}}، الرقم القومي {{national_id}}.</p><p class="lawyer-note">[مسودة للمراجعة القانونية / Draft for the lawyer]</p>' . implode('', $A),
    '<h1>Service agreement</h1><p>Number {{number}} · {{today}}</p><p><b>Company:</b> {{company_legal}}. <b>Provider:</b> {{name}}, national ID {{national_id}}.</p><p class="lawyer-note">[Draft for the lawyer]</p>' . implode('', $E)];
}
/** Client service agreement sections (the sales builder fills the deal; this is the library text the lawyer reviews). */
function ctClient(): array {
  $n = 0; $A = []; $E = [];
  foreach ([
    ['<p>يقدم الطرف الأول للعميل {{client_name}} خدمات الشحن والتوصيل للميل الأخير داخل مناطق التغطية.</p>', '<p>The company gives {{client_name}} last mile shipping and delivery services inside its coverage areas.</p>', false],
    ['<p>مستوى الخدمة: نسبة نجاح التسليم المستهدفة، مواعيد الاستلام من العميل، ومدة التسليم لكل منطقة كما في ملحق الأسعار، مع تقارير دورية.</p>', '<p>Service levels: target delivery success rate, pickup times and delivery time per zone as the price annex says, with regular reports.</p>', true],
    ['<p>التحصيل عند التسليم: يورد الطرف الأول المبالغ المحصلة للعميل خلال المدة المتفق عليها من التسليم، بالتحويل البنكي، مع كشف حساب بالشحنات.</p>', '<p>Cash on delivery: the company remits collected cash to the client within the agreed number of days after delivery, by bank transfer, with a statement of shipments.</p>', true],
    ['<p>المسؤولية عن الشحنات المفقودة أو التالفة: في حدود القيمة المعلنة للشحنة وبحد أقصى يحدد في الملحق، ولا يسأل الطرف الأول عن المحتويات المحظورة أو سوء التغليف.</p>', '<p>Liability for lost or damaged parcels: up to the declared value with a cap set in the annex; the company is not liable for prohibited contents or poor packing.</p>', true],
    ['<p>المرتجعات: رسوم الإرجاع كما في ملحق الأسعار، وتعاد الشحنة للعميل خلال المدة المتفق عليها.</p>', '<p>Returns: return fees as in the price annex; the parcel goes back to the client within the agreed time.</p>', false],
    ['<p>شروط الدفع: تخصم رسوم الشحن من مبالغ التحصيل أو تفوتر شهريا وتسدد خلال المدة المتفق عليها.</p>', '<p>Payment terms: shipping fees are taken from collected cash or invoiced monthly and paid within the agreed days.</p>', true],
    ['<p>ملحق الأسعار (من العرض المعتمد):</p>{{price_annex}}', '<p>Price annex (from the approved offer): see the table above.</p>', false],
    ['<p>السرية وحماية بيانات المستلمين وفقا لقانون حماية البيانات الشخصية المصري. يعتد بالنص العربي عند الاختلاف.</p>', '<p>Confidentiality and protection of receiver data under the Egyptian Personal Data Protection Law. The Arabic text prevails if they differ.</p>', true],
  ] as [$ar, $en, $r]) { $p = ctA($n, $ar, $en, $r); $A[] = $p[0]; $E[] = $p[1]; }
  return ['<h1>اتفاقية تقديم خدمات شحن</h1><p>رقم {{number}} · {{today}}</p><p class="lawyer-note">[مسودة للمراجعة القانونية / Draft for the lawyer]</p>' . implode('', $A),
    '<h1>Shipping service agreement</h1><p>Number {{number}} · {{today}}</p><p class="lawyer-note">[Draft for the lawyer]</p>' . implode('', $E)];
}
function ctSupplier(): array {
  $n = 0; $A = []; $E = [];
  foreach ([
    ['<p>يورد الطرف الثاني {{party_name}} للطرف الأول السلع أو الخدمات الموضحة في الملحق بالمواصفات والأسعار المتفق عليها.</p>', '<p>The supplier {{party_name}} provides the goods or services in the annex at the agreed specifications and prices.</p>', false],
    ['<p>يلتزم المورد بتقديم شهادة تأمين سارية وترخيص مزاولة النشاط، ويخطر الطرف الأول قبل انتهاء أي منهما بثلاثين يوما.</p>', '<p>The supplier keeps a valid insurance certificate and business licence and tells the company thirty days before either expires.</p>', true],
    ['<p>الدفع خلال المدة المتفق عليها من استلام فاتورة ضريبية صحيحة.</p>', '<p>Payment within the agreed days of a valid tax invoice.</p>', false],
    ['<p>يجوز إنهاء العقد بإخطار كتابي بالمدة المتفق عليها، أو فورا عند الإخلال الجسيم.</p>', '<p>Either party may end the contract with the agreed written notice, or at once for a serious breach.</p>', true],
    ['<p>السرية وحماية البيانات. يعتد بالنص العربي عند الاختلاف.</p>', '<p>Confidentiality and data protection. The Arabic text prevails if they differ.</p>', true],
  ] as [$ar, $en, $r]) { $p = ctA($n, $ar, $en, $r); $A[] = $p[0]; $E[] = $p[1]; }
  return ['<h1>عقد توريد</h1><p>رقم {{number}} · {{today}}</p><p class="lawyer-note">[مسودة للمراجعة القانونية / Draft for the lawyer]</p>' . implode('', $A),
    '<h1>Supply agreement</h1><p>Number {{number}} · {{today}}</p><p class="lawyer-note">[Draft for the lawyer]</p>' . implode('', $E)];
}
function ctNda(): array {
  $n = 0; $A = []; $E = [];
  foreach ([
    ['<p>يلتزم كل طرف بالحفاظ على سرية المعلومات التي يتلقاها من الطرف الآخر وعدم استخدامها إلا لغرض التعاون بينهما.</p>', '<p>Each party keeps the other\'s information confidential and uses it only for their work together.</p>', false],
    ['<p>تستمر السرية لمدة سنتين بعد انتهاء التعاون، ولا تشمل المعلومات المتاحة للعامة.</p>', '<p>Confidentiality lasts two years after the work together ends and does not cover public information.</p>', true],
    ['<p>تحكم هذه الاتفاقية القوانين المصرية، ويعتد بالنص العربي عند الاختلاف.</p>', '<p>Egyptian law governs this agreement; the Arabic text prevails if they differ.</p>', true],
  ] as [$ar, $en, $r]) { $p = ctA($n, $ar, $en, $r); $A[] = $p[0]; $E[] = $p[1]; }
  return ['<h1>اتفاقية عدم إفصاح</h1><p>{{party_name}} · {{today}}</p><p class="lawyer-note">[مسودة للمراجعة القانونية / Draft for the lawyer]</p>' . implode('', $A),
    '<h1>Non disclosure agreement</h1><p>{{party_name}} · {{today}}</p><p class="lawyer-note">[Draft for the lawyer]</p>' . implode('', $E)];
}

/** The starter list. Audience keys: departments (ids), jobs (job title keys), grades, people (ids), schedules, employment (full_time, part_time, fixed_term), on_call, field, managers. */
/** The job offer letter a candidate reads and accepts online (hiring). A short letter, not the contract: the contract is signed on the first day. */
function ctOffer(): array {
  $ar = '<h1>خطاب عرض عمل</h1><p>التاريخ: {{today}}</p><p>السيد/ة {{name_ar}}،</p>'
    . '<p>يسعد {{company_name_ar}} أن تعرض عليك الانضمام لفريقها بالشروط التالية:</p>'
    . '<table class="kv"><tr><th>الوظيفة</th><td>{{title}}</td></tr><tr><th>القسم</th><td>{{department_ar}}</td></tr><tr><th>المدير المباشر</th><td>{{manager_name_ar}}</td></tr>'
    . '<tr><th>تاريخ بداية العمل</th><td>{{start_date}}</td></tr><tr><th>الأجر الأساسي الشهري</th><td>{{basic}} جنيه</td></tr><tr><th>البدلات الشهرية</th><td>{{allowances}} جنيه</td></tr>'
    . '<tr><th>إجمالي الأجر الشهري</th><td>{{total}} جنيه</td></tr><tr><th>فترة الاختبار</th><td>{{probation_months}} شهور</td></tr><tr><th>نهاية العقد (لو محدد المدة)</th><td>{{contract_end}}</td></tr></table>'
    . '<p>{{offer_notes}}</p>'
    . '<p>الأجر بيخضع للتأمينات الاجتماعية وضريبة كسب العمل حسب القانون. العرض ده بيتأكد بعقد العمل اللي بيتوقع أول يوم، بعد تسليم الأوراق المطلوبة.</p>'
    . '<p class="lawyer-note">[للمراجعة القانونية / Lawyer to review]</p>'
    . '<p>العرض ده ساري لحد <b>{{offer_expires}}</b>. لو موافق اكتب اسمك بالكامل ودوس موافق.</p><p>مع حبنا، عيلة {{company_name_ar}}</p>';
  $en = '<h1>Job offer letter</h1><p>Date: {{today}}</p><p>Dear {{name}},</p>'
    . '<p>{{company_name}} is happy to offer you a place in the team on these terms:</p>'
    . '<table class="kv"><tr><th>Job title</th><td>{{title}}</td></tr><tr><th>Department</th><td>{{department}}</td></tr><tr><th>Line manager</th><td>{{manager_name}}</td></tr>'
    . '<tr><th>Start date</th><td>{{start_date}}</td></tr><tr><th>Monthly basic pay</th><td>{{basic}} EGP</td></tr><tr><th>Monthly allowances</th><td>{{allowances}} EGP</td></tr>'
    . '<tr><th>Total monthly pay</th><td>{{total}} EGP</td></tr><tr><th>Probation</th><td>{{probation_months}} months</td></tr><tr><th>Contract end (if fixed term)</th><td>{{contract_end}}</td></tr></table>'
    . '<p>{{offer_notes}}</p>'
    . '<p>Pay is subject to social insurance and income tax by law. This offer is confirmed by the employment contract signed on the first day, once the required papers are handed in.</p>'
    . '<p class="lawyer-note">[للمراجعة القانونية / Lawyer to review]</p>'
    . '<p>This offer is open until <b>{{offer_expires}}</b>. If you agree, type your full name and press Accept.</p><p>With care, the {{company_name}} family</p>';
  return [$ar, $en];
}

function ctplStarterList(): array {
  $s = [];
  $mk = function (string $key, string $type, string $en, string $ar, string $about, string $aboutAr, array $aud, array $bodies) use (&$s) {
    $s[] = ['tkey' => 'starter_' . $key, 'ctype' => $type, 'name' => $en, 'name_ar' => $ar, 'about' => $about, 'about_ar' => $aboutAr, 'audience' => $aud, 'body' => $bodies[0], 'body_en' => $bodies[1]];
  };
  $mk('office', 'open_ended', 'Office staff, full time', 'موظفو المكتب، دوام كامل', 'Open ended contract for office roles.', 'عقد غير محدد المدة لوظائف المكتب.',
    ['employment' => ['full_time'], 'schedules' => ['office']], ctBuild(['title_ar' => 'عقد عمل غير محدد المدة', 'title_en' => 'Open ended employment contract']));
  $mk('sales', 'open_ended', 'Sales with commission and KPIs', 'المبيعات بعمولة ومؤشرات أداء', 'For sales people: KPI annex and the yearly commission annex.', 'لفريق المبيعات: ملحق المؤشرات وملحق العمولة السنوي.',
    ['employment' => ['full_time'], 'jobs' => ['sales_agent', 'junior_sales', 'senior_sales'], 'schedules' => ['flex']], ctBuild(['commission' => true, 'title_ar' => 'عقد عمل (مبيعات)', 'title_en' => 'Employment contract (sales)']));
  $mk('account_manager', 'open_ended', 'Account manager (on call Saturday)', 'مدير حسابات (تحت الطلب يوم السبت)', 'Account managers: portfolio commission and the Saturday on call clause.', 'مديرو الحسابات: عمولة المحفظة وبند الإتاحة يوم السبت.',
    ['employment' => ['full_time'], 'jobs' => ['account_manager', 'key_account_manager'], 'on_call' => true], ctBuild(['commission' => true, 'on_call' => true, 'title_ar' => 'عقد عمل (إدارة حسابات)', 'title_en' => 'Employment contract (account management)']));
  $mk('hub', 'open_ended', 'Hub and warehouse staff', 'موظفو المخازن ونقاط التوزيع', 'Hub work: cash and parcel handling clauses.', 'شغل المخازن: بنود النقدية والشحنات.',
    ['employment' => ['full_time'], 'schedules' => ['ground']], ctBuild(['hub' => true, 'title_ar' => 'عقد عمل (مخازن وتوزيع)', 'title_en' => 'Employment contract (hub and warehouse)']));
  $mk('courier', 'courier', 'Field courier or driver', 'مندوب توصيل أو سائق', 'Couriers: COD, shortages, lost parcels, vehicle, traffic fines, fuel.', 'المناديب: التحصيل، العجز، الشحنات المفقودة، المركبة، المخالفات، الوقود.',
    ['field' => true, 'schedules' => ['ground']], ctBuild(['courier' => true, 'title_ar' => 'عقد عمل (مندوب توصيل)', 'title_en' => 'Employment contract (courier)']));
  $mk('support', 'open_ended', 'Customer support and quality control', 'خدمة العملاء والجودة', 'Support and quality control roles: service standards and customer data.', 'وظائف خدمة العملاء: معايير الخدمة وبيانات العملاء.',
    ['employment' => ['full_time'], 'jobs' => ['qc_agent', 'qc_supervisor']], ctBuild(['support' => true, 'title_ar' => 'عقد عمل (خدمة العملاء)', 'title_en' => 'Employment contract (customer support)']));
  $mk('manager', 'open_ended', 'Manager or team lead', 'مدير أو قائد فريق', 'People who lead a team: team duties added.', 'لمن يقود فريق: مسؤوليات الفريق.',
    ['employment' => ['full_time'], 'managers' => true], ctBuild(['manager' => true, 'title_ar' => 'عقد عمل (إدارة)', 'title_en' => 'Employment contract (management)']));
  $mk('part_time', 'part_time', 'Part time', 'دوام جزئي', 'Part time hours, pay in proportion.', 'ساعات جزئية والأجر بالنسبة.',
    ['employment' => ['part_time']], ctBuild(['part' => true, 'kind_ar' => 'بدوام جزئي غير محدد المدة', 'kind_en' => 'part time and open ended', 'title_ar' => 'عقد عمل بدوام جزئي', 'title_en' => 'Part time employment contract']));
  $mk('intern', 'intern', 'Intern or trainee', 'متدرب', 'Training contract with an end date; no KPI bonus.', 'عقد تدريب بتاريخ نهاية؛ بدون مكافأة مؤشرات.',
    ['grades' => ['G1']], ctBuild(['intern' => true, 'kpis' => false, 'title_ar' => 'عقد تدريب', 'title_en' => 'Training contract']));
  $mk('freelance', 'freelance', 'Freelancer or service contract', 'عقد خدمات مستقل', 'Not employment: an independent provider.', 'مش عقد عمل: مقدم خدمة مستقل.', ['employment' => ['freelance']], ctFreelance());
  $mk('fixed_term', 'fixed_term', 'Fixed term', 'محدد المدة', 'Fixed term with the renewal warning.', 'محدد المدة مع تنبيه التجديد.',
    ['employment' => ['fixed_term']], ctBuild(['fixed' => true, 'kind_ar' => 'محدد المدة', 'kind_en' => 'fixed term', 'title_ar' => 'عقد عمل محدد المدة', 'title_en' => 'Fixed term employment contract']));
  $mk('client_service', 'client_service', 'Client shipping service agreement', 'اتفاقية خدمات شحن للعملاء', 'Service levels, COD remittance, liability, returns, payment terms, price annex from the deal.', 'مستوى الخدمة، توريد التحصيل، المسؤولية، المرتجعات، الدفع، ملحق الأسعار من العرض.', [], ctClient());
  $mk('supplier', 'supplier', 'Supplier agreement', 'عقد توريد', 'With insurance certificate and licence expiry.', 'مع شهادة التأمين وانتهاء الترخيص.', [], ctSupplier());
  $mk('offer', 'offer', 'Job offer letter', 'خطاب عرض عمل', 'Sent to a candidate from the hiring board and accepted online. Draft until the lawyer and the CEO review it.', 'بيتبعت للمرشح من لوحة التعيين ويوافق عليه أونلاين. مسودة لحد ما المحامي والرئيس التنفيذي يراجعوه.', [], ctOffer());
  $mk('nda', 'nda', 'Mutual NDA', 'اتفاقية عدم إفصاح متبادلة', 'Two way confidentiality.', 'سرية في الاتجاهين.', [], ctNda());
  return $s;
}
