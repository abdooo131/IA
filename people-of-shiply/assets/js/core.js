/* People of Shiply · core: api, language, router, layout, dialogs */
'use strict';
const App = { me: null, csrf: '', lang: localStorage.getItem('pos_lang') || 'en', pages: {}, route: '', badges: {} };

/* ---------- language ---------- */
const DICT = {
  appName: ['People of Shiply', 'People of Shiply'], tagline: ['نظام شيبلي الداخلي لكل الفريق', "Shiply's internal system for the whole team"],
  login: ['تسجيل الدخول', 'Sign in'], code: ['كود الموظف', 'Employee code'], pin: ['الرقم السري أو كود التفعيل', 'Password or activation code'],
  enter: ['دخول', 'Sign in'], firstTime: ['أول مرة؟ اكتب كودك وكود التفعيل اللي إداهولك قسم الموارد البشرية، وبعدها هتختار رقمك السري.', 'First time? Enter your code and the activation code from HR, then choose your own password.'],
  forgot: ['نسيت الرقم السري؟ اطلب من الموارد البشرية كود تفعيل جديد.', 'Forgot your password? Ask HR for a new activation code.'],
  setPin: ['اختار رقمك السري', 'Choose your password'], newPin: ['الرقم السري الجديد (8 حروف أو أرقام على الأقل، من غير كودك ومن غير كلمة سهلة زي shiply)', 'New password (at least 8 characters, not your code and not an easy word like shiply)'], confirmPin: ['تأكيد الرقم السري', 'Confirm password'],
  save: ['حفظ', 'Save'], cancel: ['إلغاء', 'Cancel'], close: ['إغلاق', 'Close'], send: ['إرسال', 'Send'], edit: ['تعديل', 'Edit'], add: ['إضافة', 'Add'], del: ['حذف', 'Delete'],
  approve: ['موافقة', 'Approve'], reject: ['رفض', 'Reject'], logout: ['خروج', 'Sign out'], search: ['بحث', 'Search'], all: ['الكل', 'All'], back: ['رجوع', 'Back'],
  // pages
  m_today: ['يومي', 'My day'], m_contacts: ['بيانات تواصل ناقصة', 'Contacts missing'], m_home: ['الرئيسية', 'Home'], m_att: ['حضوري', 'My attendance'], m_req: ['طلباتي', 'My requests'], m_file: ['ملفي', 'My file'], m_docs: ['مستنداتي', 'My documents'],
  m_pol: ['السياسات', 'Policies'], m_appr: ['الموافقات', 'Approvals'], m_team: ['فريقي', 'My team'], m_offers: ['العروض والعقود', 'Offers & contracts'],
  m_crm: ['العملاء المحتملين', 'Leads & pipeline'], m_slips: ['قسائم المرتب', 'Payslips'],
  pr_draft: ['مسودة', 'Draft'], pr_submitted: ['مستنية الاعتماد', 'Waiting for approval'], pr_approved: ['اتعتمدت', 'Approved'], pr_paid: ['اتحولت', 'Paid'], rt_payroll: ['اعتماد المرتبات', 'Payroll approval'],
  ls_new: ['جديد', 'New'], ls_contacted: ['اتكلمنا معاه', 'Contacted'], ls_qualified: ['مناسب لينا', 'Qualified'], ls_offer: ['عرض أسعار', 'Offer'], ls_negotiation: ['عقد', 'Contract'], ls_won: ['اتقفل', 'Won'], ls_lost: ['مكملش', 'Lost'],
  src_website: ['فورم الموقع', 'Website form'], src_referral: ['ترشيح', 'Referral'], src_cold_call: ['مكالمة مباشرة', 'Cold call'], src_social: ['سوشيال ميديا', 'Social media'], src_event: ['معرض أو فعالية', 'Event'], src_manual: ['اتضاف يدوي', 'Added by sales'], src_other: ['تاني', 'Other'],
  la_note: ['ملاحظة', 'Note'], la_call: ['مكالمة', 'Call'], la_meeting: ['اجتماع', 'Meeting'], la_email: ['إيميل', 'Email'], la_whatsapp: ['واتساب', 'WhatsApp'], la_visit: ['زيارة', 'Visit'], m_portfolio: ['محفظة التجار', 'Portfolio'], m_comm: ['العمولات', 'Commission'], m_kpi: ['مؤشرات الأداء', 'KPIs'],
  m_people: ['الموظفين', 'Employees'], m_org: ['الهيكل التنظيمي', 'Org chart'], m_alldocs: ['المستندات', 'Documents'], m_allatt: ['حضور الشركة', 'Company attendance'],
  m_payroll: ['المرتبات', 'Payroll'], m_sites: ['المواقع', 'Sites'], m_settings: ['الإعدادات', 'Settings'], m_audit: ['سجل العمليات', 'Audit log'], m_papers: ['ورقي', 'My papers'], m_servercheck: ['فحص السيرفر', 'Server check'], m_roles: ['الأدوار والصلاحيات', 'Roles and access'], m_speakup: ['اتكلم بأمان', 'Speak up'], m_ann: ['الإعلانات', 'Announcements'],
  soon: ['قريبا', 'Soon'], notifications: ['الإشعارات', 'Notifications'], markAll: ['تعليم الكل كمقروء', 'Mark all read'], noNotif: ['مفيش إشعارات', 'No notifications'],
  // statuses
  st_pending: ['قيد الموافقة', 'Pending'], st_approved: ['اتوافق', 'Approved'], st_rejected: ['اترفض', 'Rejected'], st_cancelled: ['اتلغى', 'Cancelled'],
  st_waiting: ['في انتظار النسخة الموقعة', 'Waiting for signed copy'], st_uploaded: ['محتاج مراجعة', 'To verify'], st_verified: ['معتمد', 'Active'], st_voided: ['ملغي', 'Voided'],
  st_probation: ['فترة اختبار', 'Probation'], st_active: ['مثبت', 'Permanent'], st_left: ['ترك العمل', 'Left'],
  present: ['حاضر', 'Present'], late: ['متأخر', 'Late'], absent: ['غائب', 'Absent'], leave: ['إجازة', 'Leave'], off: ['عطلة', 'Off'], not_yet: ['لسه', 'Not yet'], pending: ['النهارده', 'Today'],
  // request types
  rt_leave: ['إجازة', 'Leave'], rt_overtime: ['وقت إضافي', 'Overtime'], rt_advance: ['سلفة', 'Salary advance'], rt_letter: ['خطاب', 'Letter'], rt_correction: ['تصحيح حضور', 'Attendance correction'],
  rt_expense: ['مصروفات', 'Expense claim'], rt_wfh: ['عمل من البيت', 'Work from home'], rt_early_leave: ['انصراف مبكر', 'Early leave'], rt_probation: ['قرار فترة الاختبار', 'Probation decision'], rt_deal: ['موافقة على عرض عميل', 'Client deal approval'],
  st_draft: ['مسودة', 'Draft'], st_offer_sent: ['العرض اتبعت', 'Offer sent'], st_pending_approval: ['مستني موافقة', 'Waiting for approval'],
  st_contract_waiting: ['العقد مستني التوقيع', 'Contract waiting for signature'], st_contract_uploaded: ['العقد محتاج مراجعة', 'Contract to verify'],
  st_won: ['اتقفل (عميل جديد)', 'Won'], st_lost: ['مكملش', 'Lost'],
  ch_prices: ['الأسعار', 'prices'], ch_zones: ['المناطق', 'zones'], ch_k: ['الشروط الأساسية', 'key terms'], ch_terms: ['قائمة الشروط', 'terms list'], ch_clauses: ['بنود العقد', 'contract clauses'], ch_notes: ['الملاحظات تحت الأسعار', 'price notes'], ch_contract: ['اختيارات العقد', 'contract options'], ch_slides: ['الشرايح', 'slides'], ch_offer: ['نصوص العرض', 'offer text'], ch_other: ['حاجات تانية', 'other parts'],
  lt_annual: ['سنوية', 'Annual'], lt_casual: ['عارضة', 'Casual'], lt_sick: ['مرضية', 'Sick'], lt_unpaid: ['بدون أجر', 'Unpaid'], lt_emergency: ['طارئة', 'Emergency'], lt_marriage: ['زواج', 'Marriage'],
  lt_bereavement: ['وفاة', 'Bereavement'], lt_hajj: ['حج', 'Hajj'], lt_exams: ['امتحانات', 'Exams'], lt_childbirth: ['وضع', 'Childbirth'],
  lr_salary_certificate: ['شهادة مفردات مرتب', 'Salary certificate'], lr_experience: ['شهادة خبرة', 'Experience certificate'], lr_to_whom: ['لمن يهمه الأمر', 'To whom it may concern'],
  lr_embassy: ['خطاب سفارة', 'Embassy letter'], lr_insurance_statement: ['بيان تأميني', 'Insurance statement'],
  role_employee: ['موظف', 'Employee'], role_hr: ['موارد بشرية', 'HR'], role_finance: ['مالية', 'Finance'], role_sales: ['مبيعات', 'Sales'], role_sales_manager: ['مدير مبيعات', 'Sales manager'], role_ceo: ['الرئيس التنفيذي', 'CEO'], role_admin: ['مسؤول النظام', 'Admin'], role_account_manager: ['مدير حسابات', 'Account manager'], role_legal: ['المحامي', 'Lawyer'],
  m_mymonth: ['شغلي', 'My work'], m_restdays: ['أيام الراحة', 'Rest days'], m_import: ['استيراد موظفين', 'Import people'], m_ladder: ['الدرجات والمسارات', 'Grades and ladders'], m_cases: ['القضايا والجزاءات', 'Cases and penalties'],
  ws_verbal: ['لفت نظر شفهي', 'Verbal warning'], ws_written_1: ['إنذار كتابي أول', 'First written warning'], ws_written_2: ['إنذار كتابي تاني', 'Second written warning'], ws_final: ['إنذار نهائي', 'Final warning'], ws_termination: ['إنهاء خدمة', 'Termination'],
  ph_new: ['عميل جديد', 'New merchant'], ph_portfolio: ['محفظة', 'Portfolio'], ph_ended: ['خلصت المدة', 'Window over'], ph_not_shipping: ['لسه مبدأش يشحن', 'Not shipping yet'],
  wd_0: ['الأحد', 'Sunday'], wd_1: ['الاتنين', 'Monday'], wd_2: ['التلات', 'Tuesday'], wd_3: ['الأربع', 'Wednesday'], wd_4: ['الخميس', 'Thursday'], wd_5: ['الجمعة', 'Friday'], wd_6: ['السبت', 'Saturday'],
  step_manager: ['المدير المباشر', 'Line manager'], step_hr: ['الموارد البشرية', 'HR'], step_ceo: ['الرئيس التنفيذي', 'CEO'], step_finance: ['المالية', 'Finance'],
  days: ['يوم', 'days'], minutes: ['دقيقة', 'min'], egp: ['جنيه', 'EGP'],
};
const ERR = {
  receipt_required: ['المصروفات لازم يترفق معاها الإيصال أو الفاتورة', 'An expense claim needs the receipt or invoice attached'],
  sick_note_required: ['الإجازة المرضية دي محتاجة تقرير طبي مرفق', 'This sick leave needs a medical note attached'],
  too_many_files: ['لحد 3 ملفات بس للطلب', 'Up to 3 files per request'],
  bad_delegate: ['اختار حد تاني غيرك وشغال في الشركة', 'Pick someone else who still works here'],
  delegate_role: ['خطوات الموارد البشرية والمالية والرئيس التنفيذي بتتفوض بس لحد من نفس الدور أو للرئيس التنفيذي', 'HR, finance and CEO steps can only be delegated to someone with the same role or to the CEO'],
  nothing_to_delegate: ['مفيش موافقات عندك تتفوض', 'You have no approvals to hand over'],
  delegation_overlap: ['عندك تفويض تاني في نفس الأيام. الغيه الأول', 'You already have a delegation on some of these days. Cancel it first'],
  escalate_before_remind: ['التصعيد لازم يكون بعد التذكير', 'Escalation must come after the reminder'],
  email_off: ['الإيميل مش متوصل على السيرفر', 'Email is not set up on the server'], no_email: ['ضيف إيميلك الأول', 'Add your email first'],
  email_taken: ['الإيميل ده مستخدم لموظف تاني', 'That email is already used by someone else'], missing_mobile: ['اكتب رقم الموبايل', 'Please add a mobile number'],
  not_self: ['ده لازم حد تاني يعمله، مش صاحب الطلب نفسه. ده لحمايتك انت كمان', 'Someone else needs to do this one, not the person it is about. It protects you too'],
  ceo_only: ['الخطوة دي محتاجة موافقة المدير التنفيذي', 'This step needs the CEO'], speakup_not_found: ['الرقم أو المفتاح مش صح', 'The reference or the key is not right'], missing_outcome: ['اكتب النتيجة قبل ما تقفل البلاغ', 'Write the outcome before closing the report'], locked_rule: ['دي قاعدة ثابتة لحماية الكل ومينفعش تتغير', 'This is a fixed safety rule and cannot be changed'], duplicate_lead: ['العميل ده موجود قبل كده', 'This client is already in the CRM'],
  too_old: ['التاريخ ده عدى عليه وقت طويل. كلم الموارد البشرية وهيساعدوك', 'That date is too far back. Talk to HR and they will help'],
  too_far: ['التاريخ ده بعيد أوي. اختار تاريخ أقرب', 'That date is too far ahead. Pick a closer one'],
  leave_overlap: ['عندك إجازة تانية في نفس الأيام دي', 'You already have leave on some of these days'],
  advance_open: ['عندك سلفة لسه مفتوحة (مستنية رد أو بتتسدد). أول ما تخلص تقدر تطلب تاني', 'You still have an advance open (waiting for a reply or being repaid). You can ask again once it is done'],
  bad_national_id: ['الرقم القومي لازم 14 رقم زي ما هو في البطاقة', 'The national ID number must be the 14 digits on the card'],
  missing_number: ['اكتب الرقم زي ما هو في الورقة', 'Please type the number as written on the paper'], missing_issue_date: ['اكتب تاريخ الإصدار', 'Please type the issue date'],
  missing_expiry_date: ['اكتب تاريخ الانتهاء', 'Please type the expiry date'], bad_paper: ['الورقة دي مش في القايمة', 'That paper is not on the list'],
  already_received: ['الأصل ده اتسلم قبل كده', 'That hard copy was already received'], no_file: ['اختار الملف الأول', 'Please choose the file first'],
  month_not_ended: ['الشهر لسه مخلصش. المرتبات بتتعمل بعد آخر يوم في الشهر، أو الرئيس التنفيذي يسمح بتشغيلها بدري مع السبب', 'This month has not ended yet. Payroll runs after its last day, or the CEO allows an early run with a reason'],
  month_ended: ['الشهر ده خلص خلاص، مش محتاج إذن', 'That month has already ended, no permission is needed'],
  on_leave_day: ['اليوم ده انت في إجازة، فمفيش وقت إضافي بيتسجل فيه', 'You are on leave that day, so no overtime is recorded for it'],
  no_attendance: ['مفيش تسجيل حضور في اليوم ده، فمفيش وقت إضافي بيتسجل عليه', 'There is no check in on that day, so no overtime is recorded for it'],
  overtime_automatic: ['الوقت الإضافي مش بيتطلب. لو عقدك فيه وقت إضافي بيتسجل أوتوماتيك لما تسجل انصراف بعد الشيفت، ولو الوقت غلط اطلب تصحيح حضور', 'Overtime is not asked for. If your contract includes overtime, it is recorded automatically when you check out after your shift; if the time is wrong, ask for an attendance correction'],
  overtime_reduce_zero: ['لو مفيش وقت إضافي خالص، ارفض الطلب واكتب السبب', 'If there was no overtime at all, reject it and write the reason'],
  overtime_not_more: ['تقدر تقلل الساعات بس، مش تزودها عن اللي اتسجل', 'You can lower the hours, not raise them above what was recorded'],
  bad_rate: ['النسبة لازم تبقى من 1 لـ 5 (مثلا 1.35)، أو سيبها فاضية لنسبة الشركة', 'The rate must be between 1 and 5 (for example 1.35), or leave it empty for the company rate'],
  opener_cannot_decide: ['اللي فتح القضية مينفعش ياخد القرار فيها. حد تاني لازم يقرر', 'Whoever opened a case cannot decide it. Someone else must decide'],
  not_work_day: ['اليوم ده مش يوم شغل في جدولك', 'That day is not a working day on your schedule'],
  duplicate_request: ['انت طلبت ده قبل كده لنفس اليوم', 'You already asked for this on the same day'],
  bad_hours: ['عدد الساعات مش مظبوط', 'Please check the number of hours'],
  bad_instalments: ['الأقساط من 1 لـ 6', 'Instalments are between 1 and 6'],
  bad_date: ['التاريخ مش مظبوط', 'Please check the date'], bad_time: ['الوقت مش مظبوط', 'Please check the time'],
  bad_email: ['الإيميل مش مظبوط', 'Please check the email'], bad_phone: ['رقم الموبايل مش مظبوط', 'Please check the mobile number'],
  bad_code: ['الكود لازم حروف إنجليزي وأرقام بس', 'The code can only have English letters and numbers'],
  bad_manager: ['الشخص مينفعش يكون مدير نفسه', 'Someone cannot be their own manager'],
  bad_role: ['الدور ده مش موجود', 'That role does not exist'], role_exists: ['فيه دور بنفس الاسم', 'A role with this name already exists'], role_name_needed: ['اكتب اسم الدور بالإنجليزي', 'Type the role name in English'],
  role_in_use: ['فيه ناس ليهم الدور ده. انقلهم لدور تاني الأول', 'People still hold this role. Move them to another role first'], builtin_role: ['الأدوار الأساسية مبتتمسحش، تقدر تغير اسمها بس', 'Built in roles cannot be deleted, only renamed'], bad_location: ['مقدرناش نعرف مكانك. شغل الموقع وجرب تاني', 'We could not read your location. Turn location on and try again'],
  bad_selfie: ['الصورة مطلعتش. جرب تاني', 'The photo did not come through. Try again'],
  future_day: ['اليوم ده لسه مجاش', 'That day has not come yet'], locked: ['الشهر ده اتقفل خلاص', 'This month is already closed'],
  month_exists: ['الشهر ده متعمل قبل كده', 'This month already exists'], not_found: ['مش لاقيين ده. يمكن اتمسح', 'We could not find that. It may have been removed'],
  wrong_status: ['الحالة اتغيرت. حدث الصفحة', 'This changed in the meantime. Refresh the page'], not_approved: ['لسه متوافقش عليه', 'Not approved yet'],
  too_big: ['الملف كبير. الحد 10 ميجا', 'The file is too big (10 MB max)'], too_many: ['كتير شوية. جرب على دفعات', 'That is a lot at once. Try in smaller batches'],
  save_failed: ['محصلش حفظ. جرب تاني', 'That did not save. Please try again'], template_not_found: ['القالب مش موجود', 'Template not found'],
  draft_note: ['المقال لسه فيه ملاحظة "إجابة مبدئية". عدله، راجع الإجابة، امسح الملاحظة وبعدين انشره', 'This article still has the note "Draft answer for the CEO to confirm". Edit it, check the answer, remove the note, then publish'],
  missing_title: ['اكتب العنوان', 'Please add a title'], missing_name: ['اكتب الاسم', 'Please add a name'], missing_text: ['اكتب الرسالة', 'Please write something'],
  missing_client: ['اكتب اسم العميل', 'Please add the client'], missing_company: ['اكتب اسم الشركة', 'Please add the company'],
  no_slack_token: ['سلاك لسه مش متوصل', 'Slack is not connected yet'], unknown_action: ['حصلت مشكلة. حدث الصفحة', 'Something went wrong. Refresh the page'],
  wrong_login: ['الكود أو الرقم السري غلط', 'Wrong code or password'], wrong_activation: ['كود التفعيل غلط', 'Wrong activation code'], weak_pin: ['الرقم السري لازم 8 حروف أو أرقام على الأقل ومن غير مسافات', 'The password needs at least 8 characters, with no spaces'],
  common_pin: ['الرقم السري ده سهل يتخمن (زي 12345678 أو password أو shiply). اختار حاجة تانية', 'That password is easy to guess (like 12345678, password or shiply). Please choose another'],
  pin_has_code: ['الرقم السري مينفعش يكون فيه كود الموظف', 'The password cannot contain your employee code'],
  account_locked: ['الحساب ده اتقفل 15 دقيقة بعد 5 محاولات غلط. استنى أو اطلب من الموارد البشرية تفتحه', 'This account is locked for 15 minutes after 5 wrong tries. Wait, or ask HR to unlock it'],
  activation_expired: ['كود التفعيل ده عدى عليه أكتر من 7 أيام. اطلب من الموارد البشرية كود جديد وهيوصلك على طول', 'This activation code is more than 7 days old. Ask HR for a new one and you will be in right away'],
  wrong_two_step: ['الكود مش صح. اكتب الكود اللي ظاهر دلوقتي في تطبيق التحقق، أو كود احتياطي', 'That code is not right. Type the code showing now in your authenticator app, or a backup code'],
  two_step_expired: ['الوقت خلص. ابدأ تاني', 'That took too long. Please start again'], two_step_required: ['الدخول بخطوتين إجباري لدورك ومينفعش يتقفل', 'Two step sign in is required for your role and cannot be turned off'],
  wrong_reset: ['كود التغيير غلط أو انتهى. اطلب كود جديد', 'The reset code is wrong or has expired. Ask for a new one'],
  duplicate_needs_manager: ['إضافة عميل مكرر قرار مدير المبيعات. بعتناله إنك محتاج ده', 'Adding a duplicate lead is the sales manager\'s call. We told them you asked'],
  missing_data_key: ['السيرفر محتاج مفتاح التشفير في الإعدادات. كلم مسؤول النظام', 'The server needs its encryption key in config.php. Tell the system admin'],
  too_many_attempts: ['محاولات كتير غلط. استنى 15 دقيقة', 'Too many attempts. Wait 15 minutes'], login_required: ['سجل دخول الأول', 'Please sign in'], not_allowed: ['مش مسموح لك', 'Not allowed'],
  not_enough_balance: ['رصيد الإجازات مش كفاية', 'Not enough leave balance'], casual_limit: ['العارضة بحد أقصى يومين في المرة و7 في السنة', 'Casual leave: max 2 at a time, 7 a year'],
  missing_reason: ['اكتب السبب', 'Please write a reason'], response_window_open: ['لسه في وقت لرد الموظف. القرار بعد ما يرد أو الميعاد يعدي', 'The employee still has time to respond. Decide after the response or the deadline'],
  closed: ['القضية دي مش في المرحلة دي', 'The case is not at this stage'], appeal_closed: ['ميعاد التظلم عدى', 'The appeal window has closed'], bad_kind: ['نوع مش معروف', 'Unknown kind'],
  bad_item: ['اختار المخالفة', 'Choose the misconduct'], bad_amount: ['اكتب المبلغ', 'Enter the amount'], bad_decision: ['اختار القرار', 'Choose a decision'], no_work_days: ['الفترة دي مفيهاش أيام عمل', 'No working days in this range'], bad_range: ['تاريخ النهاية قبل البداية', 'End date is before start'],
  selfie_required: ['لازم صورة شخصية عشان تسجل الحضور', 'A selfie is needed to check in'], location_required: ['لازم تسمح بالموقع', 'Location permission is needed'],
  already_checked_out: ['سجلت انصرافك النهارده خلاص', 'You already checked out today'], missing_decision: ['اختار القرار', 'Choose a decision'], code_taken: ['الكود مستخدم قبل كده', 'Code already used'],
  bad_file_type: ['الملف لازم PDF أو صورة', 'File must be a PDF or image'], file_too_big: ['الملف أكبر من 10 ميجا', 'File is larger than 10 MB'], no_file: ['اختار ملف', 'Choose a file'],
  leave_after_probation: ['الإجازة السنوية بتبدأ بعد فترة الاختبار', 'Annual leave starts after probation'], bad_job: ['الوظيفة دي مش في الهيكل', 'This job is not in the structure'],
  bad_schedule: ['نظام العمل ده مش موجود', 'Unknown work pattern'], unknown_merchant: ['تاجر مش معروف', 'Unknown merchant'], not_a_number: ['مش رقم', 'Not a number'],
  hire_through_opening: ['الناس الجديدة بتنضم من خلال وظيفة مفتوحة: افتح وظيفة في صفحة التعيينات، ولما المرشح يوافق على العرض اعمل الموظف من ملفه. الإضافة المباشرة للمدير التنفيذي بس، أو للموارد البشرية وقت فترة إدخال الموظفين الحاليين.', 'New people join through a job opening: open one on the Hiring page, and once the candidate accepts the offer, create the employee from their file. Adding someone directly is for the CEO only, or for HR while the CEO has the loading existing staff window open.'],
  setup_adds_ceo_only: ['حساب الإعداد بيضيف المدير التنفيذي بس. المدير التنفيذي هو اللي بيكمل باقي الفريق.', 'The setup account adds the CEO only. The CEO takes it from there for everyone else.'],
  bad_grade_code: ['كود الدرجة لازم يكون حروف إنجليزي وأرقام ومش متكرر، زي G11', 'A grade code is English letters and numbers, used once, like G11'], missing_grade_name: ['اكتب اسم لكل درجة', 'Give each grade a name'],
  bad_band: ['نطاق المرتب لازم أرقام، وأوله مش أكبر من آخره', 'A pay band is numbers, and its start is not above its end'], grades_g1_g10: ['الدرجات من G1 لـ G10 لازم تفضل موجودة', 'Grades G1 to G10 must stay'],
  wrong_pin: ['الرقم السري الحالي غلط', 'Current password is wrong'], bad_csrf: ['انتهت الجلسة، حدث الصفحة', 'Session expired, refresh the page'], server_error: ['حصل خطأ، جرب تاني', 'Something went wrong, try again'],
};
function t(k) { const v = DICT[k]; return v ? v[App.lang === 'en' ? 1 : 0] : k; }
function L(ar, en) { return App.lang === 'en' ? (en || ar) : (ar || en); }
/* ---------- roles: one list of names for every role, built in and the ones the CEO added (sent by the server with load) ---------- */
const BUILTIN_ROLES = ['employee', 'sales', 'account_manager', 'sales_manager', 'hr', 'finance', 'admin', 'legal', 'ceo'];
function setRoles(list) {
  if (!Array.isArray(list) || !list.length) return;
  App.roles = list;
  list.forEach(r => { DICT['role_' + r.key] = [r.label_ar || r.label, r.label || r.label_ar]; });
  try { localStorage.setItem('pos_roles', JSON.stringify(list)); } catch { }
}
try { const c = JSON.parse(localStorage.getItem('pos_roles') || 'null'); if (Array.isArray(c)) { App.roles = c; c.forEach(r => { DICT['role_' + r.key] = [r.label_ar || r.label, r.label || r.label_ar]; }); } } catch { }
/** Every role key: built in first, then the custom ones. */
const roleKeys = () => (App.roles && App.roles.length ? App.roles.map(r => r.key) : BUILTIN_ROLES.slice());
const roleName = k => (DICT['role_' + k] ? t('role_' + k) : k);
const isCustomRole = k => !!(App.roles || []).find(r => r.key === k && r.custom);
/** A page shown by role name: the built in roles listed keep today's rule; a custom role sees it when the matrix gives it $perm. */
function roleOr(perms, ...roles) {
  const me = App.me || {}, p = me.perms || [];
  return roles.includes(me.role) || (isCustomRole(me.role) && [].concat(perms).some(x => p.includes(x)));
}
function errMsg(code) {
  if (code && code.startsWith('notice_days:')) { const n = code.split(':')[1]; return L(`الإجازة السنوية لازم تتطلب قبلها بـ ${n} أيام على الأقل`, `Annual leave must be requested at least ${n} days ahead`); }
  if (code && code.startsWith('max_days:')) { const n = code.split(':')[1]; return L(`الحد الأقصى ${n} يوم`, `The maximum is ${n} days`); }
  if (code && code.startsWith('outside_site:')) { const [, m, s] = code.split(':'); return L(`انت برا نطاق الموقع. أقرب موقع ${s} على بعد ${m} متر`, `You are outside the site. Nearest site ${s} is ${m} m away`); }
  if (code && code.startsWith('missing_bank:')) { const c = code.slice(13); return L(`في ناس من غير حساب بنك: ${c}. كملها في ملفاتهم الأول`, `Some people have no bank account yet: ${c}. Add them to their files first`); }
  if (code && code.startsWith('duplicate_lead:')) { const n = code.split(':')[1]; return n ? L(`العميل ده موجود قبل كده: ${n}`, `This client is already in the CRM: ${n}`) : L('العميل ده موجود قبل كده مع زميل. كلم مدير المبيعات', 'This client is already in the CRM with a colleague. Ask the sales manager'); }
  if (code && code.startsWith('advance_cap:')) { const n = Number(code.split(':')[1]).toLocaleString(); return L(`السلفة لحد مرتب شهر: ${n}`, `An advance can be up to one month's pay: ${n}`); }
  const v = ERR[code]; if (v) return v[App.lang === 'en' ? 1 : 0];
  if (code && code.startsWith('missing_')) return L('في خانة مهمة فاضية', 'A required field is empty');
  if (code && code.startsWith('bad_')) return L('في خانة محتاجة تتراجع', 'Please check the highlighted details');
  return L('حصلت مشكلة صغيرة. جرب تاني بعد شوية', 'Something went wrong on our side. Please try again in a moment');
}
function bi(s) { if (!s) return ''; const p = String(s).split('||'); return p.length > 1 ? (App.lang === 'en' ? p[0] : p[1]) : s; }
/** An announcement's title and text in the reader's language (the other language when only one was written). */
const annT = a => L(a.title_ar || a.title, a.title || a.title_ar), annB = a => L(a.body_ar || a.body, a.body || a.body_ar);
function nm(o) { return o ? (App.lang === 'en' ? (o.name || o.name_ar) : (o.name_ar || o.name)) : ''; }

/* ---------- helpers ---------- */
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }
function fmtDate(d) { if (!d) return ''; const x = new Date(String(d).replace(' ', 'T')); if (isNaN(x)) return esc(d); return x.toLocaleDateString(App.lang === 'en' ? 'en-GB' : 'ar-EG-u-nu-latn', { day: 'numeric', month: 'short', year: 'numeric' }); }
function fmtTime(d) { if (!d) return ''; const x = new Date(String(d).replace(' ', 'T')); return isNaN(x) ? '' : x.toLocaleTimeString(App.lang === 'en' ? 'en-GB' : 'ar-EG-u-nu-latn', { hour: '2-digit', minute: '2-digit' }); }
function fmtDT(d) { return d ? fmtDate(d) + ' · ' + fmtTime(d) : ''; }
/** "2026-11" as "November 2026" in the reader's language. */
function fmtMonth(m) { const [y, mo] = String(m || '').split('-').map(Number); if (!y || !mo) return esc(m || ''); return new Date(y, mo - 1, 1).toLocaleDateString(App.lang === 'en' ? 'en-GB' : 'ar-EG-u-nu-latn', { month: 'long', year: 'numeric' }); }
function money(n) { return Number(n || 0).toLocaleString(App.lang === 'en' ? 'en-US' : 'ar-EG-u-nu-latn', { maximumFractionDigits: 0 }); }
function initials(o) { const n = nm(o) || '?'; return n.trim().split(/\s+/).slice(0, 2).map(w => w[0]).join(''); }
function todayISO() { const d = new Date(); return new Date(d - d.getTimezoneOffset() * 6e4).toISOString().slice(0, 10); }
function chip(status) {
  const cls = { pending: 'warn', approved: 'good', rejected: 'bad', cancelled: '', waiting: 'yel', uploaded: 'info', verified: 'good', voided: '', probation: 'warn', active: 'good', left: '',
    present: 'good', late: 'warn', absent: 'bad', leave: 'info', off: '', not_yet: '', rejected_doc: 'bad',
    draft: '', offer_sent: 'info', pending_approval: 'warn', contract_waiting: 'yel', contract_uploaded: 'info', won: 'good', lost: 'bad' }[status] ?? '';
  const label = DICT['st_' + status] ? t('st_' + status) : t(status);
  return `<span class="chip ${cls}">${esc(label)}</span>`;
}
function stepLabel(s) { return s.startsWith('manager:') ? t('step_manager') : t('step_' + s); }
function reqSummary(r) {
  const d = r.data || {};
  switch (r.type) {
    case 'leave': return `${t('lt_' + d.leave_type)} · ${fmtDate(d.from)} → ${fmtDate(d.to)} · <span class="num">${d.days}</span> ${t('days')}`;
    case 'overtime': return `${d.auto ? `<span class="chip info">${L('اتسجل أوتوماتيك', 'Recorded automatically')}</span> ` : ''}${fmtDate(d.day)}${d.start ? ` · <span class="num">${esc(d.start)}–${esc(d.end)}</span>` : ''} · <span class="num">${d.hours}</span> ${L('ساعة', 'h')}${d.reduced_from ? ` <span class="muted small">(${L('اتسجل', 'recorded')} <span class="num">${d.reduced_from}</span>)</span>` : ''}${d.night ? ' · ' + L('ليلي', 'night') : ''}${d.off_day ? ' · ' + L('يوم راحة أو إجازة رسمية', 'rest day or holiday') : ''}`;
    case 'advance': return `<span class="num">${money(d.amount)}</span> ${t('egp')} · ${d.instalments} ${L('قسط', 'instalments')}`;
    case 'letter': return `${t('lr_' + d.letter_type)}${d.addressed_to ? ' · ' + esc(d.addressed_to) : ''}`;
    case 'correction': return `${fmtDate(d.day)} · ${esc(d.check_in || '')} ${d.check_out ? '→ ' + esc(d.check_out) : ''}`;
    case 'expense': return `<span class="num">${money(d.amount)}</span> ${t('egp')} · ${esc(d.category)} · ${fmtDate(d.day)}`;
    case 'wfh': return fmtDate(d.day);
    case 'early_leave': return `${fmtDate(d.day)} · ${esc(d.time)}`;
    case 'payroll': return `<a href="#/payroll/${d.run_id}"><b>${L('مرتبات', 'Payroll')} ${fmtMonth(d.month)}</b></a> · <span class="num">${d.people}</span> ${L('موظف', 'people')} · ${L('الصافي', 'net')} <span class="num">${money(d.net)}</span> ${t('egp')}<div style="margin-top:8px"><a class="btn pri sm" href="#/payroll/${d.run_id}">${L('راجع إيه اللي اتغير قبل ما توافق', 'Check what changed before you approve')} ${App.lang === 'en' ? '→' : '←'}</a></div>`;
    case 'deal': return `<a href="#/deals/${d.deal_id}"><b><bdi>${esc(d.client)}</bdi></b></a> <span class="num">${esc(d.number)}</span> · ${L('اتغير عن المعيار', 'Changed from standard')}: ${(d.changes || []).map(c => t('ch_' + c)).join('، ')}${d.change_list && d.change_list.length ? `<details class="small muted" style="margin-top:4px"><summary>${L('كل اللي اتغير', 'Everything that changed')} (<span class="num">${d.change_list.length}</span>)</summary><div dir="ltr" style="text-align:start">${d.change_list.map(x => esc(x)).join('<br>')}</div></details>` : ''}`;
    case 'probation': return `${L('فترة الاختبار بتخلص', 'Probation ends')} ${fmtDate(d.end)}${d.decision ? ' · ' + (d.decision === 'confirm' ? L('تثبيت', 'Confirm') : L('إنهاء', 'End')) : ''}`;
  }
  return '';
}

/* ---------- api ---------- */
async function api(action, body, opts = {}) {
  const isForm = body instanceof FormData;
  const res = await fetch('api/?a=' + action, {
    method: opts.get ? 'GET' : 'POST', credentials: 'same-origin',
    headers: opts.get ? { 'X-Lang': App.lang } : (isForm ? { 'X-CSRF': App.csrf, 'X-Lang': App.lang } : { 'Content-Type': 'application/json', 'X-CSRF': App.csrf, 'X-Lang': App.lang }),
    body: opts.get ? undefined : (isForm ? body : JSON.stringify(body || {})),
  });
  let j; try { j = await res.json(); } catch { j = { ok: false, error: 'server_error' }; }
  if (j.csrf) App.csrf = j.csrf;
  if (!j.ok) { if (j.error === 'login_required') { App.me = null; App.render(); } const e = new Error(j.error); e.code = j.error; throw e; }
  return j;
}
async function get(action, params = {}) {
  const qs = Object.entries(params).map(([k, v]) => '&' + k + '=' + encodeURIComponent(v)).join('');
  const res = await fetch('api/?a=' + action + qs, { credentials: 'same-origin', headers: { 'X-Lang': App.lang } }); // names and titles come back in the reader's language
  const j = await res.json().catch(() => ({ ok: false, error: 'server_error' }));
  if (!j.ok) { if (j.error === 'login_required') { App.me = null; App.render(); } const e = new Error(j.error); e.code = j.error; throw e; }
  return j;
}

/* ---------- ui primitives ---------- */
function toast(msg, bad) { $$('.toast').forEach(x => x.remove()); const d = document.createElement('div'); d.className = 'toast' + (bad ? ' bad' : ''); d.textContent = msg; document.body.appendChild(d); setTimeout(() => d.remove(), 3200); }
function fail(e) { console.error(e); toast(errMsg(e.code || e.message), true); }
function modal({ title, body, foot, wide, onOpen }) {
  const m = document.createElement('div'); m.className = 'modal';
  m.innerHTML = `<div class="box ${wide ? 'wide' : ''}"><div class="hd"><h3>${title}</h3><button class="iconbtn" data-x>✕</button></div><div class="bd">${body}</div>${foot ? `<div class="ft">${foot}</div>` : ''}</div>`;
  const esc_ = e => { if (e.key === 'Escape' && m === [...document.querySelectorAll('.modal')].pop()) close(); };
  const close = () => { m.remove(); document.removeEventListener('keydown', esc_); window.removeEventListener('hashchange', close); };
  m.addEventListener('click', e => { if (e.target === m || e.target.closest('[data-x]')) close(); });
  document.addEventListener('keydown', esc_); window.addEventListener('hashchange', close);
  document.body.appendChild(m);
  onOpen && onOpen(m, close);
  return { el: m, close };
}
function confirmBox(text, okLabel) {
  return new Promise(res => {
    const { el, close } = modal({ title: L('تأكيد', 'Confirm'), body: `<p>${text}</p>`, foot: `<button class="btn ghost" data-x>${t('cancel')}</button><button class="btn pri" data-ok>${okLabel || L('تأكيد', 'Confirm')}</button>` });
    el.querySelector('[data-ok]').onclick = () => { close(); res(true); };
    el.addEventListener('click', e => { if (e.target.closest('[data-x]')) res(false); });
  });
}
function formData(root) {
  const o = {};
  $$('[name]', root).forEach(el => { if (el.type === 'checkbox') o[el.name] = el.checked ? 1 : 0; else if (el.type === 'radio') { if (el.checked) o[el.name] = el.value; } else o[el.name] = el.value; });
  return o;
}
function busy(btn, on) { if (!btn) return; btn.disabled = on; if (on) { btn.dataset.t = btn.innerHTML; btn.innerHTML = '…'; } else if (btn.dataset.t) btn.innerHTML = btn.dataset.t; }

/* ---------- icons (stroke svg) ---------- */
const ICONS = {
  home:'<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
  folder:'<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
  star:'<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/>',
  clock:'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  edit:'<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
  file:'<path d="M14 3H6v18h12V7z"/><path d="M14 3v4h4"/><path d="M9 13h6M9 17h6"/>',
  book:'<path d="M4 4h6a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H4z"/><path d="M20 4h-6a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h6z"/>',
  chart:'<path d="M3 20h18"/><path d="M6 16v-5M11 16V6M16 16v-8M21 16v-3"/>',
  wallet:'<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18M16 15h2"/>',
  user:'<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
  check:'<path d="m9 11 3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
  users:'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5 6.5-5s5.5 1.5 6.5 5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 15c2 .7 3.2 2.3 3.5 5"/>',
  target:'<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
  brief:'<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>',
  grid:'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
  percent:'<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
  org:'<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="2" y="16" width="6" height="5" rx="1"/><rect x="16" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M5 16v-4h14v4"/>',
  ladder:'<path d="M4 20h4v-5h4v-5h4V5h4"/>',
  calendar:'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
  money:'<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/>',
  mega:'<path d="M3 11v2a1 1 0 0 0 1 1h3l6 4V6L7 10H4a1 1 0 0 0-1 1z"/><path d="M17 9a4 4 0 0 1 0 6"/>',
  pin:'<path d="M12 21s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
  gear:'<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.9 4.9 7 7M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/>',
  list:'<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
  bell:'<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
  logout:'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
  menu:'<path d="M4 6h16M4 12h16M4 18h16"/>',
  globe:'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
  shield:'<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/>',
  search:'<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
  more:'<circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/>',
};
const icon = (k, cls = '') => ICONS[k] ? `<svg class="svg ${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[k]}</svg>` : `<span class="glyph">${k}</span>`;
const logoHTML = (v) => `<span class="brandlogo"><img src="assets/brand/${v === 'navy' ? 'logo-on-navy' : v ? 'logo-white' : 'logo'}.png" alt="Shiply"></span>`;

function menuItems() {
  const me = App.me, p = me.perms || [], r = me.role;
  const sales = roleOr(['crm.use', 'deals.use'], 'sales', 'sales_manager', 'account_manager', 'ceo');
  // the lawyer: an overview, policies, contracts, contract files and templates only (the server refuses everything else too)
  if (r === 'legal') return [{ k: 'today', ic: 'home', l: 'm_today' }, { k: 'policies', ic: 'book', l: 'm_pol' }, { k: 'hub', ic: 'compass', l: 'm_hub' },
    { k: 'register', ic: 'file', l: 'm_register' }, { k: 'cfiles', ic: 'folder', l: 'm_cfiles' }, { k: 'ctemplates', ic: 'edit', l: 'm_ctemplates' }];
  return [
    { k: 'today', ic: 'home', l: 'm_today' }, { k: 'mymonth', ic: 'star', l: 'm_mymonth' }, { k: 'attendance', ic: 'clock', l: 'm_att' }, { k: 'requests', ic: 'edit', l: 'm_req' },
    { k: 'documents', ic: 'file', l: p.includes('docs.issue') || p.includes('docs.verify') ? 'm_alldocs' : 'm_docs' },
    { k: 'hub', ic: 'compass', l: 'm_hub' }, { k: 'policies', ic: 'book', l: 'm_pol' }, { k: 'kpis', ic: 'chart', l: 'm_kpi' }, { k: 'payslips', ic: 'wallet', l: 'm_slips' }, { k: 'cases', ic: 'shield', l: 'm_cases' }, { k: 'me', ic: 'user', l: 'm_file' }, { k: 'papers', ic: 'folder', l: 'm_papers' }, { k: 'speakup', ic: 'mega', l: 'm_speakup' },
    { k: 'reviews', ic: 'star', l: 'm_reviews' }, { k: 'training', ic: 'book', l: 'm_training' }, { k: 'assets', ic: 'brief', l: ['admin', 'hr', 'ceo'].includes(r) ? 'm_assets' : 'm_custody' }, // HR plus
    { k: 'interviews', ic: 'calendar', l: 'm_interviews', show: !!me.interviews }, // the interviews this person sits in (pages-hiring.js)
    { k: 'approvals', ic: 'check', l: 'm_appr', show: me.is_manager || ['hr', 'ceo', 'finance', 'admin'].includes(r) || App.badges.inbox },
    { k: 'team', ic: 'users', l: 'm_team', show: me.is_manager },
    { k: 'crm', ic: 'target', l: 'm_crm', show: p.includes('crm.use') || p.includes('crm.all') },
    { k: 'deals', ic: 'brief', l: 'm_offers', show: p.includes('deals.use') || p.includes('deals.all') },
    { k: 'portfolio', ic: 'grid', l: 'm_portfolio', show: p.includes('crm.use') || p.includes('deals.all') },
    { k: 'commission', ic: 'percent', l: 'm_comm', show: sales || p.includes('pay.view') },
    { k: 'people', ic: 'users', l: 'm_people', show: p.includes('people.view') }, { k: 'org', ic: 'org', l: 'm_org' }, { k: 'ladder', ic: 'ladder', l: 'm_ladder' },
    { k: 'reports', ic: 'chart', l: 'm_reports', show: roleOr(['attendance.all', 'crm.use', 'crm.all'], 'ceo', 'hr', 'finance', 'sales_manager', 'sales') || me.is_manager },
    { k: 'company-attendance', ic: 'calendar', l: 'm_allatt', show: p.includes('attendance.all') },
    { k: 'restdays', ic: 'calendar', l: 'm_restdays', show: p.includes('people.edit') || p.includes('attendance.all') || me.is_manager },
    { k: 'payroll', ic: 'money', l: 'm_payroll', show: p.includes('pay.view') },
    { k: 'register', ic: 'file', l: 'm_register', show: p.includes('contracts.view') }, { k: 'cfiles', ic: 'folder', l: 'm_cfiles', show: p.includes('contracts.view') },
    { k: 'ctemplates', ic: 'edit', l: 'm_ctemplates', show: p.includes('docs.issue') || r === 'ceo' },
    { k: 'contracts', ic: 'calendar', l: 'm_contracts', show: ['hr', 'ceo'].includes(r) }, { k: 'hiring', ic: 'users', l: 'm_hiring', show: ['hr', 'ceo'].includes(r) || me.is_manager }, { k: 'contacts', ic: 'user', l: 'm_contacts', show: ['hr', 'ceo'].includes(r) }, { k: 'settlement', ic: 'wallet', l: 'm_settlement', show: p.includes('pay.view') }, { k: 'templates', ic: 'edit', l: 'm_templates', show: p.includes('docs.issue') }, // HR plus
    { k: 'announcements', ic: 'mega', l: 'm_ann', show: p.includes('announce') }, { k: 'sites', ic: 'pin', l: 'm_sites', show: p.includes('sites.manage') },
    { k: 'settings', ic: 'gear', l: 'm_settings', show: p.includes('settings.manage') }, { k: 'audit', ic: 'list', l: 'm_audit', show: p.includes('audit.view') },
    { k: 'roles', ic: 'shield', l: 'm_roles', show: roleOr('settings.manage', 'ceo', 'hr', 'admin') },
    { k: 'servercheck', ic: 'gear', l: 'm_servercheck', show: roleOr('audit.view', 'ceo', 'admin') },
  ];
}
/** Pages a person may open: the ones in their apps. Deep links (a colleague's file, a lead, a deal) are checked by the server. */
function pageAllowed(name, arg) {
  if (['home', 'apps'].includes(name)) return true; // the tiles only ever show the pages below
  if (name === 'import') { name = 'people'; arg = ''; } // importing people is part of the Employees page
  const it = menuItems().find(i => i.k === name);
  if (App.me && App.me.role === 'legal') return !!it; // the lawyer opens only the pages in their apps
  if (!it || it.show === undefined || it.show) return true;
  if (arg && ['people', 'deals', 'crm'].includes(name)) return true;
  return false;
}

/* ---------- apps: the tiles on Home, each a group of pages shown as small tiles and as tabs in the top bar ---------- */
const NAV_GROUPS = [
  { k: 'time', ic: 'clock', l: ['الحضور والوقت', 'Attendance and time'], pages: ['today', 'attendance', 'requests', 'approvals', 'company-attendance', 'restdays', 'sites'] },
  { k: 'work', ic: 'star', l: ['الشغل والمرتب', 'Work and pay'], pages: ['mymonth', 'kpis', 'reviews', 'training', 'commission', 'payslips', 'payroll', 'settlement'] },
  { k: 'people', ic: 'users', l: ['الناس', 'People'], pages: ['people', 'team', 'org', 'ladder', 'hiring', 'interviews', 'contacts'] },
  { k: 'docs', ic: 'folder', l: ['المستندات والعقود', 'Documents and contracts'], pages: ['documents', 'papers', 'assets', 'me', 'contracts', 'register', 'cfiles', 'ctemplates', 'templates'] },
  { k: 'sales', ic: 'target', l: ['المبيعات', 'Sales'], pages: ['crm', 'deals', 'portfolio'] },
  { k: 'company', ic: 'book', l: ['الشركة', 'Company'], pages: ['policies', 'hub', 'announcements', 'cases', 'speakup', 'reports'] },
  { k: 'settings', ic: 'gear', l: ['الإعدادات', 'Settings'], pages: ['settings', 'roles', 'audit', 'servercheck'] },
];
/** Pages that open from inside another page (a lead, the people import) show that page's app. */
const NAV_PARENT = { client: 'crm', import: 'people' };
/** The apps this person sees, in the order they use them, each with only the pages they may open. */
function navGroups() {
  if (!App.me) return [];
  const me = App.me, r = me.role, vis = {};
  for (const i of menuItems()) if (i.show === undefined || i.show) vis[i.k] = i;
  const approver = me.is_manager || ['hr', 'ceo', 'finance', 'admin'].includes(r);
  const order = r === 'legal' ? ['docs', 'company'] : ['sales', 'sales_manager', 'account_manager'].includes(r) ? ['time', 'sales', 'work', 'docs', 'company', 'people', 'settings']
    : r === 'finance' ? ['time', 'work', 'people', 'docs', 'company', 'sales', 'settings'] : approver ? ['time', 'people', 'work', 'docs', 'company', 'sales', 'settings']
    : ['time', 'work', 'docs', 'company', 'people', 'sales', 'settings'];
  return order.map(k => NAV_GROUPS.find(g => g.k === k)).map(g => {
    let pages = g.pages.slice();
    if (r === 'legal' && g.k === 'docs') pages.unshift('today'); // the lawyer's overview sits with the contracts
    if (approver && g.k === 'time') pages = ['today', 'approvals', ...pages.filter(k => !['today', 'approvals'].includes(k))]; // approvals first for the people who approve
    return { k: g.k, ic: g.ic, label: L(g.l[0], g.l[1]), pages: pages.filter(k => vis[k]).map(k => ({ k, ic: vis[k].ic, label: t(vis[k].l || 'm_' + k) })) };
  }).filter(g => g.pages.length);
}
/** The app a route belongs to (null on Home and pages outside any app). */
function navGroupOf(name, arg) {
  const gs = navGroups();
  if (name === 'apps') return gs.find(g => g.k === arg) || null;
  const k = NAV_PARENT[name] || name;
  return gs.find(g => g.pages.some(p => p.k === k)) || null;
}
/** What waits behind each page (api/modules/apps.php). */
async function navLoad() { try { App.navCounts = (await get('apps')).counts || {}; } catch (e) { App.navCounts = App.navCounts || {}; } return App.navCounts; }
const navCount = k => +((App.navCounts || {})[k]) || 0;
const navGroupCount = g => g.pages.reduce((s, p) => s + navCount(p.k), 0);
/** The top bar: home, the app's name, its pages as tabs. */
function drawNav(name, arg) {
  const left = $('#navLeft'), tabs = $('#navTabs'); if (!left || !tabs) return;
  const g = navGroupOf(name, arg), k = NAV_PARENT[name] || name;
  left.innerHTML = g ? `<a class="nb-app" id="navApp" href="#/apps/${g.k}">${esc(g.label)}</a>` : `<a class="nb-brand" href="#/home">${logoHTML(false)}</a>`;
  tabs.innerHTML = g ? g.pages.map(p => `<a href="#/${p.k}" data-k="${p.k}" class="${name !== 'apps' && p.k === k ? 'on' : ''}"${name !== 'apps' && p.k === k ? ' aria-current="page"' : ''}>${esc(p.label)}</a>`).join('') : '';
  tabs.classList.toggle('hidden', !g);
  const on = $('a.on', tabs);
  if (on) { const r = on.getBoundingClientRect(), b = tabs.getBoundingClientRect(); if (r.left < b.left || r.right > b.right) tabs.scrollLeft += (r.left + r.width / 2) - (b.left + b.width / 2); }
}

/* ---------- jump to: Ctrl K finds a page or a colleague ---------- */
let jumpPeople = null;
function openJump() {
  if ($('#jumpIn')) return $('#jumpIn').focus();
  const { el, close } = modal({ title: L('روح لـ…', 'Jump to…'), body: `<div class="jump">${icon('search')}<input id="jumpIn" class="i" placeholder="${L('دور على صفحة أو زميل…', 'Find a page or a colleague…')}" autocomplete="off"></div><div class="jump-res" id="jumpRes"></div>` });
  const inp = $('#jumpIn', el), res = $('#jumpRes', el);
  const pages = navGroups().flatMap(g => g.pages.map(p => ({ label: p.label, sub: g.label, href: '#/' + p.k, ic: icon(p.ic) })));
  let sel = 0;
  const draw = async () => {
    const q = inp.value.trim().toLowerCase();
    let items = pages.filter(p => !q || (p.label + ' ' + p.sub).toLowerCase().includes(q)).slice(0, q ? 8 : 6);
    if (q && ((App.me.perms || []).includes('people.view') || App.me.is_manager)) {
      if (!jumpPeople) jumpPeople = (await get('people').catch(() => ({}))).employees || (await get('team').catch(() => ({}))).people || [];
      items = items.concat(jumpPeople.filter(p => [p.name, p.name_ar, p.code, p.title].join(' ').toLowerCase().includes(q)).slice(0, 6).map(p => ({ label: nm(p) + ' · ' + (p.code || ''), sub: '', href: '#/people/' + p.id, ic: icon('user') })));
    }
    sel = 0;
    res.innerHTML = items.length ? items.map((x, i) => `<a href="${x.href}" class="${i === sel ? 'on' : ''}">${x.ic}<span class="grow">${esc(x.label)}</span>${x.sub ? `<span class="muted small">${esc(x.sub)}</span>` : ''}</a>`).join('') : `<div class="hint">${L('ملقيناش حاجة بالاسم ده', 'Nothing found')}</div>`;
  };
  inp.oninput = draw;
  inp.onkeydown = e => {
    const links = [...res.querySelectorAll('a')];
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); sel = (sel + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % Math.max(links.length, 1); links.forEach((a, i) => a.classList.toggle('on', i === sel)); }
    if (e.key === 'Enter' && links[sel]) { close(); location.hash = links[sel].getAttribute('href'); }
  };
  draw(); setTimeout(() => inp.focus(), 0);
}
document.addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && App.me && $('#topbar')) { e.preventDefault(); openJump(); } });

/* ---------- render ---------- */
App.render = function () {
  document.documentElement.lang = App.lang; document.body.dir = App.lang === 'en' ? 'ltr' : 'rtl'; document.documentElement.dir = document.body.dir;
  const root = $('#root');
  if (!App.me) { root.innerHTML = loginView(); bindLogin(); return; }
  const legal = App.me.role === 'legal';
  root.innerHTML = `<div class="app"><header class="topbar" id="topbar">
      <a class="iconbtn nb-home" id="homeBtn" href="#/home" title="${L('كل التطبيقات', 'All apps')}" aria-label="${L('كل التطبيقات', 'All apps')}">${icon('grid')}</a>
      <div class="nb-left" id="navLeft"></div><nav class="nb-tabs hidden" id="navTabs" aria-label="${L('الصفحات', 'Pages')}"></nav>
      <div class="nb-end">
        <button class="iconbtn" id="bellBtn" title="${t('notifications')}" aria-label="${t('notifications')}">${icon('bell')}${App.badges.unread ? `<span class="dot">${App.badges.unread}</span>` : ''}</button>
        <button class="iconbtn nb-lang" id="langBtn">${App.lang === 'en' ? 'عربي' : 'English'}</button>
        <div class="nb-me"><button class="nb-avatar" id="meBtn" aria-haspopup="true" aria-expanded="false" title="${esc(nm(App.me))}"><span class="avatar">${esc(initials(App.me))}</span></button>
          <div class="nb-menu hidden" id="meMenu" role="menu"><div class="nb-who"><b>${esc(nm(App.me))}</b><span class="muted small">${esc(App.me.code)} · ${esc(roleName(App.me.role))}</span></div>
            ${legal ? '' : `<a href="#/me" role="menuitem">${icon('user')}<span>${t('m_file')}</span></a>`}
            <button id="outBtn" role="menuitem">${icon('logout')}<span>${t('logout')}</span></button></div></div>
      </div></header><section class="content" id="page"></section></div>`;
  const menuEl = $('#meMenu'), meBtn = $('#meBtn');
  const setMenu = on => { menuEl.classList.toggle('hidden', !on); meBtn.setAttribute('aria-expanded', on ? 'true' : 'false'); };
  meBtn.onclick = e => { e.stopPropagation(); setMenu(menuEl.classList.contains('hidden')); };
  document.addEventListener('click', e => { if (!e.target.closest('.nb-me')) setMenu(false); });
  menuEl.addEventListener('click', e => { if (e.target.closest('a')) setMenu(false); });
  $('#langBtn').onclick = async () => { App.lang = App.lang === 'en' ? 'ar' : 'en'; localStorage.setItem('pos_lang', App.lang); api('setLang', { lang: App.lang }).catch(() => {}); App.render(); };
  $('#outBtn').onclick = async () => { if (window.pushForget) await window.pushForget(); await api('logout').catch(() => {}); App.me = null; localStorage.removeItem('pos_me'); location.hash = ''; App.render(); };
  $('#bellBtn').onclick = openNotifications;
  App.go();
};
App.refreshBadges = async function () {
  try {
    const j = await get('load'); App.csrf = j.csrf; if (!j.me) return; App.me = j.me; setRef(j); App.badges = { unread: j.unread, inbox: j.inbox, policies: j.pending_policies };
    const b = $('#bellBtn'); if (b) b.innerHTML = icon('bell') + (j.unread ? `<span class="dot">${j.unread}</span>` : '');
    if (['home', 'apps'].includes(App.route) && typeof navPaint === 'function') { await navLoad(); navPaint(); }
  } catch { }
};
App.go = async function () {
  const [, name, arg] = (location.hash || '#/home').match(/^#\/([^/]+)\/?(.*)$/) || [, 'home', ''];
  // a message from the last page does not follow you to the next one (a refresh of the same page keeps it, e.g. "Checked in")
  if (App.lastHash !== undefined && App.lastHash !== location.hash) $$('.toast').forEach(x => x.remove());
  App.lastHash = location.hash; App.route = name;
  drawNav(name, decodeURIComponent(arg || ''));
  const page = App.pages[name] || App.pages.home;
  const el = $('#page'); if (!el) return;
  if (!pageAllowed(name, arg)) {
    setTitle(t('m_' + name) || '');
    el.innerHTML = `<div class="card empty" style="max-width:520px;margin:40px auto;text-align:center"><div style="font-size:34px">🔒</div><h3 style="margin:8px 0">${L('الصفحة دي مش من شغلك', 'This page is not part of your work')}</h3><p class="muted">${L('كل واحد بيشوف الصفحات اللي محتاجها في شغله. لو محتاج الصفحة دي، كلم مديرك أو الموارد البشرية.', 'Everyone sees the pages they need for their work. If you need this one, ask your manager or HR.')}</p><a class="btn pri" href="#/home" style="margin-top:10px">${L('ارجع للرئيسية', 'Back to home')}</a></div>`;
    return;
  }
  el.innerHTML = '<div class="empty">…</div>';
  window.scrollTo(0, 0);
  try { await page(el, decodeURIComponent(arg || '')); } catch (e) { fail(e); el.innerHTML = `<div class="card empty">${esc(errMsg(e.code))}</div>`; }
};
function setRef(j) { setRoles(j.roles); App.levels = j.levels || []; App.jobs = j.job_titles || []; App.tracks = j.tracks || []; App.schedules = j.schedules || {}; }
const gradeOf = c => (App.levels || []).find(l => l.code === c);
const jobOf = k => (App.jobs || []).find(x => x.key === k);
const trackOf = k => (App.tracks || []).find(x => x.key === k);
function setTitle(s) { document.title = s + ' · People of Shiply'; }

/* ---------- login ---------- */
function loginView() {
  return `<div class="login"><div class="brand">${logoHTML(true)}
    <div class="lg-copy"><h1>${L('أهلا بيك في بيتك التاني', 'Welcome home, team')}</h1><p>${t('tagline')}</p>
    <div class="chips"><span>${t('m_att')}</span><span>${t('m_req')}</span><span>${t('m_mymonth')}</span><span>${t('m_slips')}</span><span>${t('m_pol')}</span></div></div>
    <div class="lg-art"><img class="a1" src="assets/brand/truck.png" alt=""><img class="a2" src="assets/brand/box.png" alt=""><img class="a3" src="assets/brand/pin.png" alt=""></div>
    <img class="lg-route" src="assets/brand/route.png" alt=""></div>
    <div class="form"><div class="box" id="loginBox">
      <span class="lg-mobile">${logoHTML(false)}</span>
      <h2>${t('login')}</h2><p class="hint" style="margin-top:-6px">People of Shiply</p>
      <label class="f">${t('code')}<input class="i num" id="lc" autocomplete="username" placeholder="S-001" style="text-align:start"></label>
      <label class="f">${t('pin')}<input class="i" id="lp" type="password" autocomplete="current-password"></label>
      <button class="btn pri lg" id="lgo">${t('enter')}</button>
      <p class="hint">${t('firstTime')}</p><button class="btn ghost sm" id="lforgot" style="align-self:flex-start">${L('نسيت الرقم السري؟', 'Forgot your password?')}</button>
      <button class="btn ghost sm" id="llang" style="align-self:flex-start">${App.lang === 'en' ? 'عربي' : 'English'}</button>
    </div></div></div>`;
}
function bindLogin() {
  const go = async () => {
    const code = $('#lc').value.trim(), pin = $('#lp').value;
    if (!code || !pin) return;
    busy($('#lgo'), true);
    try {
      const j = await api('login', { code, pin });
      if (j.activate) return showActivate(code, pin.trim().toUpperCase());
      afterLogin(j);
    } catch (e) { fail(e); } finally { busy($('#lgo'), false); }
  };
  $('#lgo').onclick = go; $('#lp').onkeydown = e => { if (e.key === 'Enter') go(); };
  $('#lforgot').onclick = () => showForgot($('#lc').value.trim());
  $('#llang').onclick = () => { App.lang = App.lang === 'en' ? 'ar' : 'en'; localStorage.setItem('pos_lang', App.lang); App.render(); };
}
function showActivate(code, activation) {
  $('#loginBox').innerHTML = `<h2>${t('setPin')}</h2><p class="hint">${L('أهلا بيك في شيبلي! اختار رقم سري محدش غيرك يعرفه.', 'Welcome to Shiply! Choose a password only you know.')}</p>
    <label class="f">${t('newPin')}<input class="i" id="p1" type="password" autocomplete="new-password"></label>
    <label class="f">${t('confirmPin')}<input class="i" id="p2" type="password" autocomplete="new-password"></label>
    <button class="btn pri lg" id="pgo">${t('save')}</button>`;
  $('#pgo').onclick = async () => {
    const a = $('#p1').value, b = $('#p2').value;
    if (a !== b) return toast(L('الرقمين مش زي بعض', 'Passwords do not match'), true);
    busy($('#pgo'), true);
    try { const j = await api('activate', { code, activation, pin: a }); afterLogin(j); } catch (e) { fail(e); } finally { busy($('#pgo'), false); }
  };
}
/** After a right password: in, or the second step (pages-security.js), or set it up first. */
function afterLogin(j) {
  if (j.two_step) return showTwoStep();
  if (j.two_step_setup) return showTwoStepSetup($('#loginBox'), true);
  App.me = j.me; setRef(j); App.badges = { unread: j.unread, inbox: j.inbox, policies: j.pending_policies }; if (App.me.lang && !localStorage.getItem('pos_lang')) App.lang = App.me.lang; App.render();
}

/* ---------- notifications ---------- */
async function openNotifications() {
  const old = $('.panel'); if (old) return old.remove();
  const p = document.createElement('div'); p.className = 'panel'; p.innerHTML = '<div class="empty">…</div>'; document.body.appendChild(p);
  const j = await get('notifications');
  p.innerHTML = `<div class="li" style="position:sticky;top:0;background:#fff"><b class="grow">${t('notifications')}</b><button class="btn ghost sm" id="nAll">${t('markAll')}</button></div>` +
    (j.notifications.length ? j.notifications.map(n => `<a class="li ${n.read_at ? '' : 'unread'}" href="${esc(n.link || '#/home')}" data-id="${n.id}"><div class="grow"><div class="t">${esc(bi(n.title))}</div>${n.body ? `<div class="s">${esc(bi(n.body))}</div>` : ''}<div class="s">${fmtDT(n.created_at)}</div></div></a>`).join('') : `<div class="empty">${t('noNotif')}</div>`);
  $('#nAll', p).onclick = async () => { await api('notifRead'); p.remove(); App.refreshBadges(); };
  p.addEventListener('click', e => { const a = e.target.closest('a[data-id]'); if (a) { api('notifRead', { id: a.dataset.id }).then(App.refreshBadges); p.remove(); } });
  setTimeout(() => document.addEventListener('click', function h(e) { if (!p.contains(e.target) && e.target.id !== 'bellBtn') { p.remove(); document.removeEventListener('click', h); } }), 0);
}

/* ---------- start ---------- */
App.start = async function () {
  window.addEventListener('hashchange', () => App.me && App.go());
  try {
    const j = await get('load'); App.csrf = j.csrf; App.me = j.me; setRef(j); if (j.me) App.badges = { unread: j.unread, inbox: j.inbox, policies: j.pending_policies };
    // a small copy so check in still opens with no signal (no pay, ID or bank details are kept on the phone)
    if (j.me) localStorage.setItem('pos_me', JSON.stringify({ me: ['id', 'code', 'name', 'name_ar', 'role', 'perms', 'is_manager', 'track_attendance', 'field_work', 'lang', 'schedule', 'shift_start', 'shift_end'].reduce((o, k) => (o[k] = j.me[k], o), {}), schedules: j.schedules })); else localStorage.removeItem('pos_me');
  } catch (e) { if (!e.code) { const c = JSON.parse(localStorage.getItem('pos_me') || 'null'); if (c) { App.me = c.me; App.schedules = c.schedules || {}; App.offline = true; if (!location.hash || location.hash === '#/home') location.hash = '#/attendance'; } } }
  App.render();
  setInterval(() => App.me && App.refreshBadges(), 60000);
  if ('serviceWorker' in navigator && window.isSecureContext) navigator.serviceWorker.register('sw.js').catch(() => {});
};

/* rows and cards that open a page: data-href instead of inline onclick (inline handlers are blocked by the Content Security Policy) */
document.addEventListener('click', e => { const t = e.target.closest('[data-href]'); if (t && !e.defaultPrevented && !e.target.closest('a, button, input, select, textarea, label')) location.hash = t.dataset.href; });
