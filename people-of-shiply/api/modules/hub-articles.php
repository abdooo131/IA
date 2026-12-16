<?php
// Starter content for the knowledge hub. Guides and questions about USING the system are published: they describe
// what the app does today. Questions about company rules the CEO has not signed off stay as drafts for HR and the CEO.
declare(strict_types=1);

function hubStarterArticles(): array {
  $draftNote = '<p><mark>Draft answer for the CEO to confirm before publishing.</mark></p>';
  $draftNoteAr = '<p><mark>إجابة مبدئية، محتاجة موافقة المدير التنفيذي قبل النشر.</mark></p>';
  return [
    /* ---------- start here ---------- */
    ['akey' => 'start-welcome', 'section' => 'start', 'status' => 'published', 'sort' => 10,
      'title' => 'Welcome to Shiply: your first days in the app', 'title_ar' => 'أهلا بيك في شيبلي: أول أيامك على التطبيق',
      'summary' => 'Six small things to do in your first week, in this order.', 'summary_ar' => 'ست حاجات صغيرين تعملهم في أول أسبوع، بالترتيب ده.',
      'body' => '<p>We are happy you are here. People of Shiply is where your work life lives: attendance, leave, pay, papers and policies. Here is a calm first week.</p>
<ol><li><b>Choose your password.</b> The first time you sign in you use your employee code and the activation code HR gave you, then you choose a password only you know.</li>
<li><b>Check in on your first working day.</b> Open <a href="#/attendance">My attendance</a> and press Check in. The app asks for your location and a selfie.</li>
<li><b>Upload your papers.</b> In <a href="#/papers">My papers</a> upload a clear photo of each paper and hand the originals to HR.</li>
<li><b>Sign your contract.</b> It waits for you in <a href="#/documents">My documents</a>: print it, sign it, and upload the signed copy.</li>
<li><b>Read the policies that apply to you.</b> They are in this hub under "Policies for you". Press "I have read and agree" at the end of each one.</li>
<li><b>Turn on phone alerts.</b> So you know right away when a request is approved or something needs you. See the guide below.</li></ol>
<p>Stuck on anything? Look at "Who to ask" in this hub. Nobody expects you to know everything in week one.</p>',
      'body_ar' => '<p>إحنا مبسوطين إنك معانا. People of Shiply هو المكان اللي فيه كل حاجة تخص شغلك: الحضور، الإجازات، المرتب، الورق والسياسات. ده أسبوع أول هادي:</p>
<ol><li><b>اختار رقمك السري.</b> أول مرة تدخل بكود الموظف وكود التفعيل اللي إداهولك قسم الموارد البشرية، وبعدها تختار رقم سري محدش يعرفه غيرك.</li>
<li><b>سجل حضورك أول يوم شغل.</b> افتح <a href="#/attendance">حضوري</a> ودوس "سجل حضور". التطبيق هيطلب موقعك وصورة سيلفي.</li>
<li><b>ارفع ورقك.</b> في <a href="#/papers">ورقي</a> ارفع صورة واضحة لكل ورقة وسلم الأصول للموارد البشرية.</li>
<li><b>امضي عقدك.</b> مستنيك في <a href="#/documents">مستنداتي</a>: اطبعه، امضيه، وارفع النسخة الموقعة.</li>
<li><b>اقرا السياسات اللي تخصك.</b> هتلاقيها هنا تحت "السياسات اللي تخصك". في آخر كل واحدة دوس "قرأت السياسة وأوافق عليها".</li>
<li><b>شغل التنبيهات على تليفونك.</b> علشان تعرف على طول لما طلبك يتوافق عليه أو حاجة تستناك. شوف الدليل تحت.</li></ol>
<p>لو وقفت في أي حاجة، بص على "تسأل مين" هنا. محدش مستني منك تعرف كل حاجة في أول أسبوع.</p>'],
    ['akey' => 'start-probation', 'section' => 'start', 'status' => 'published', 'sort' => 20,
      'title' => 'Your first months: probation in the app', 'title_ar' => 'أول شهورك: فترة الاختبار على التطبيق',
      'summary' => 'Where to see your probation end date and what happens before it.', 'summary_ar' => 'تشوف ميعاد نهاية فترة الاختبار فين، وإيه اللي بيحصل قبله.',
      'body' => '<p>Your home page shows a small green note while you are in your first months with us, with the date your probation ends.</p>
<ul><li>HR follows a welcome checklist for you (contract, papers, access). You can see it in <a href="#/me">My file</a>.</li>
<li>Before the end date, your manager and HR record a probation decision in the app. You get a notification when it is done.</li>
<li>Some things in the app start after probation, for example annual leave requests. If a request is refused for that reason, the message tells you.</li></ul>
<p>The rules for probation itself (length, what is reviewed) belong to the "Employment contract and probation" policy, which HR is still writing.</p>',
      'body_ar' => '<p>الصفحة الرئيسية بتوريك ملاحظة خضرا صغيرة طول ما انت في أول شهورك معانا، وفيها ميعاد نهاية فترة الاختبار.</p>
<ul><li>الموارد البشرية بتمشي معاك على قايمة استقبال (العقد، الورق، الصلاحيات). تقدر تشوفها في <a href="#/me">ملفي</a>.</li>
<li>قبل الميعاد، مديرك والموارد البشرية بيسجلوا قرار فترة الاختبار على التطبيق، وبيوصلك إشعار لما يخلص.</li>
<li>في حاجات على التطبيق بتبدأ بعد فترة الاختبار، زي طلب الإجازة السنوية. لو طلب اترفض علشان كده، الرسالة هتقولك.</li></ul>
<p>قواعد فترة الاختبار نفسها (مدتها وبيتقيم فيها إيه) مكانها سياسة "عقد العمل وفترة الاختبار" اللي الموارد البشرية لسه بتكتبها.</p>'],

    /* ---------- how to guides ---------- */
    ['akey' => 'howto-leave', 'section' => 'guide', 'cat' => 'time_pay', 'status' => 'published', 'sort' => 10, 'policies' => ['S04'],
      'title' => 'How to ask for leave', 'title_ar' => 'إزاي تطلب إجازة',
      'summary' => 'Requests, New request, Leave. Your manager and HR are told right away.', 'summary_ar' => 'طلباتي، طلب جديد، إجازة. مديرك والموارد البشرية بيوصلهم على طول.',
      'body' => '<ol><li>Open <a href="#/requests">My requests</a>. Your leave balance is at the top: available days, used, pending and casual leave left.</li>
<li>Press <b>New request</b> and choose <b>Leave</b>.</li><li>Pick the type (annual, casual, sick and others) and the dates. The app counts the working days for you.</li>
<li>For sick leave the app may ask for a medical note: attach a photo or PDF.</li><li>Send. Your request goes to the people who approve it (usually your line manager, then HR) and they get a notification.</li></ol>
<p>You see every step in My requests. You can cancel a request while it waits, and an approved leave that has not started yet.</p>
<p>If the app refuses a request it tells you why in plain words, for example dates that overlap another leave, or not enough balance.</p>',
      'body_ar' => '<ol><li>افتح <a href="#/requests">طلباتي</a>. رصيد إجازاتك فوق: الأيام المتاحة، المستخدمة، اللي مستنية موافقة، والعارضة الباقية.</li>
<li>دوس <b>طلب جديد</b> واختار <b>إجازة</b>.</li><li>اختار النوع (سنوية، عارضة، مرضية وغيرهم) والتواريخ. التطبيق بيحسب أيام الشغل لوحده.</li>
<li>في الإجازة المرضية ممكن التطبيق يطلب تقرير طبي: ارفق صورة أو PDF.</li><li>ابعت. الطلب بيروح للي بيوافقوا عليه (غالبا مديرك المباشر وبعدين الموارد البشرية) وبيوصلهم إشعار.</li></ol>
<p>كل خطوة بتظهرلك في طلباتي. تقدر تلغي الطلب وهو مستني، وتقدر تلغي إجازة اتوافق عليها لسه مبدأتش.</p>
<p>لو التطبيق رفض الطلب هيقولك السبب بكلام بسيط، زي إن التواريخ داخلة في إجازة تانية أو الرصيد مش كفاية.</p>'],
    ['akey' => 'howto-checkin', 'section' => 'guide', 'cat' => 'time_pay', 'status' => 'published', 'sort' => 20, 'policies' => ['S06'],
      'title' => 'How to check in and out', 'title_ar' => 'إزاي تسجل حضور وانصراف',
      'summary' => 'My attendance, Check in, allow location, take a selfie. Check out the same way.', 'summary_ar' => 'حضوري، سجل حضور، اسمح بالموقع، صور سيلفي. والانصراف بنفس الطريقة.',
      'body' => '<ol><li>Open <a href="#/attendance">My attendance</a> (or the clock at the bottom of your phone screen).</li>
<li>Press <b>Check in</b>. Allow the app to use your location when the phone asks.</li><li>Take the selfie and confirm. You see the time you checked in straight away.</li>
<li>At the end of your shift press <b>Check out</b>.</li></ol>
<p>You need to be inside your site (office or hub). If you do field work your profile allows check in from anywhere.</p>
<p><b>Your privacy:</b> the location and the selfie are taken only at check in, and only your line manager and HR can see them.</p>
<p>Forgot to check in or out? Ask for an <b>attendance correction</b> from My requests the same day or the next.</p>',
      'body_ar' => '<ol><li>افتح <a href="#/attendance">حضوري</a> (أو الساعة اللي تحت في شاشة الموبايل).</li>
<li>دوس <b>سجل حضور</b>. اسمح للتطبيق يستخدم الموقع لما الموبايل يسألك.</li><li>صور السيلفي وأكد. هتشوف ميعاد حضورك على طول.</li>
<li>آخر الشيفت دوس <b>سجل انصراف</b>.</li></ol>
<p>لازم تكون جوه الموقع بتاعك (المكتب أو الهاب). لو شغلك ميداني، ملفك بيسمحلك تسجل من أي مكان.</p>
<p><b>خصوصيتك:</b> الموقع والصورة بيتسجلوا لحظة الحضور بس، ومحدش بيشوفهم غير مديرك المباشر والموارد البشرية.</p>
<p>نسيت تسجل حضور أو انصراف؟ اطلب <b>تصحيح حضور</b> من طلباتي في نفس اليوم أو اللي بعده.</p>'],
    ['akey' => 'howto-hub-checkin', 'section' => 'guide', 'cat' => 'ops', 'status' => 'published', 'sort' => 25, 'audience' => ['schedules' => ['ground']],
      'title' => 'Checking in at the hub', 'title_ar' => 'تسجيل الحضور في الهاب',
      'summary' => 'For ground teams: tips so check in works the first time.', 'summary_ar' => 'لفرق الشغل الميداني: نصايح علشان الحضور يتسجل من أول مرة.',
      'body' => '<ul><li>Turn on precise location on your phone before you arrive. Indoors the GPS can take a few seconds: wait for it, then press Check in.</li>
<li>If the app says you are outside the site, step towards the hub entrance or outside for a moment and try again.</li>
<li>Your work days and day off follow the ground team pattern shown in <a href="#/mymonth">My work</a>.</li>
<li>Anything that went wrong with check in: tell your hub manager and ask for an attendance correction the same day.</li></ul>',
      'body_ar' => '<ul><li>شغل الموقع الدقيق على موبايلك قبل ما توصل. جوه المبنى الـ GPS ممكن ياخد كام ثانية: استنى، وبعدين دوس سجل حضور.</li>
<li>لو التطبيق قال إنك برا الموقع، قرب من باب الهاب أو اطلع برا لحظة وجرب تاني.</li>
<li>أيام شغلك وإجازتك ماشية على نظام الفريق الميداني اللي ظاهر في <a href="#/mymonth">شغلي</a>.</li>
<li>أي مشكلة في الحضور: قول لمدير الهاب واطلب تصحيح حضور في نفس اليوم.</li></ul>'],
    ['akey' => 'howto-papers', 'section' => 'guide', 'cat' => 'joining', 'status' => 'published', 'sort' => 30,
      'title' => 'How to upload your papers', 'title_ar' => 'إزاي ترفع ورقك',
      'summary' => 'A clear photo of each paper, its details typed in, and the original to HR.', 'summary_ar' => 'صورة واضحة لكل ورقة، بياناتها مكتوبة، والأصل للموارد البشرية.',
      'body' => '<ol><li>Open <a href="#/papers">My papers</a>. You see the list of papers HR needs from you.</li>
<li>Press <b>Upload</b> next to a paper, take a clear photo (all four corners, no glare) and type the details as written on it.</li>
<li>Hand the original to HR at the office. Each paper shows two marks: the photo (checked or not) and the original (received or not).</li></ol>
<p>If HR sends a photo back, the reason is written under it. Upload it again and it goes back to HR.</p>',
      'body_ar' => '<ol><li>افتح <a href="#/papers">ورقي</a>. هتلاقي قايمة الورق اللي الموارد البشرية محتاجاه منك.</li>
<li>دوس <b>ارفع</b> جنب الورقة، صور صورة واضحة (الأربع أركان باينين ومفيش لمعة) واكتب البيانات زي ما هي مكتوبة.</li>
<li>سلم الأصل للموارد البشرية في المكتب. كل ورقة عليها علامتين: الصورة (اتراجعت ولا لأ) والأصل (اتسلم ولا لأ).</li></ol>
<p>لو الموارد البشرية رجعت صورة، السبب مكتوب تحتها. ارفعها تاني وهترجعلهم.</p>'],
    ['akey' => 'howto-sign', 'section' => 'guide', 'cat' => 'joining', 'status' => 'published', 'sort' => 35,
      'title' => 'How to sign a document', 'title_ar' => 'إزاي تمضي مستند',
      'summary' => 'Print, sign, upload the signed copy. HR checks it and it becomes active.', 'summary_ar' => 'اطبع، امضي، ارفع النسخة الموقعة. الموارد البشرية بتراجعها وبتبقى سارية.',
      'body' => '<ol><li>Open the document from <a href="#/documents">My documents</a> or from "For you to do" on your home page.</li><li>Press <b>Print for signature</b>, read it and sign it.</li>
<li>Press <b>Upload signed copy</b> and add a PDF or a clear photo (up to 10 MB).</li><li>HR compares it with the issued document. When it matches it shows as active; if not, the reason is written and a new copy is issued.</li></ol>',
      'body_ar' => '<ol><li>افتح المستند من <a href="#/documents">مستنداتي</a> أو من "مطلوب منك" في الصفحة الرئيسية.</li><li>دوس <b>اطبع للتوقيع</b>، اقراه وامضيه.</li>
<li>دوس <b>ارفع النسخة الموقعة</b> وضيف PDF أو صورة واضحة (لحد 10 ميجا).</li><li>الموارد البشرية بتقارنها بالمستند اللي اتطلع. لو مطابقة بتبقى سارية، ولو لأ السبب بيتكتب وبتطلع نسخة جديدة.</li></ol>'],
    ['akey' => 'howto-payslip', 'section' => 'guide', 'cat' => 'time_pay', 'status' => 'published', 'sort' => 40, 'policies' => ['S07'],
      'title' => 'How to read your payslip', 'title_ar' => 'إزاي تقرا قسيمة مرتبك',
      'summary' => 'Payslips shows paid months; My work shows this month as it builds up.', 'summary_ar' => 'قسائم المرتب فيها الشهور اللي اتصرفت، وشغلي بيوريك الشهر ده وهو بيتبني.',
      'body' => '<ul><li><a href="#/payslips">Payslips</a> shows a payslip for each month once it is paid. You can print it.</li>
<li>A payslip lists what you earn (basic salary, allowances, overtime, commission or bonus where you have them) and what is taken off (for example lateness, unpaid days, an advance instalment, insurance and tax), then the net amount paid to your bank.</li>
<li><a href="#/mymonth">My work</a> shows the current month while it builds up: your attendance, late days, KPIs and an estimate of your pay. The final number is the payslip.</li>
<li>Something looks wrong? Ask HR or finance (see "Who to ask"). Nobody else can see your pay except HR, finance and the CEO.</li></ul>',
      'body_ar' => '<ul><li><a href="#/payslips">قسائم المرتب</a> فيها قسيمة لكل شهر بعد ما يتصرف، وتقدر تطبعها.</li>
<li>القسيمة فيها اللي ليك (المرتب الأساسي، البدلات، الوقت الإضافي، العمولة أو المكافأة لو ليك) واللي بيتخصم (زي التأخير، أيام من غير أجر، قسط سلفة، التأمينات والضرايب)، وبعدين الصافي اللي بيتحول على البنك.</li>
<li><a href="#/mymonth">شغلي</a> بيوريك الشهر الحالي وهو بيتبني: حضورك، أيام التأخير، المؤشرات وتقدير لمرتبك. الرقم النهائي هو اللي في القسيمة.</li>
<li>حاجة شكلها غلط؟ اسأل الموارد البشرية أو المالية (شوف "تسأل مين"). محدش بيشوف مرتبك غير الموارد البشرية والمالية والمدير التنفيذي.</li></ul>'],
    ['akey' => 'howto-alerts', 'section' => 'guide', 'cat' => 'data', 'status' => 'published', 'sort' => 50,
      'title' => 'How to turn on phone alerts', 'title_ar' => 'إزاي تشغل التنبيهات على تليفونك',
      'summary' => 'One button on your home page or in My file. On iPhone add the app to the home screen first.', 'summary_ar' => 'زرار واحد في الرئيسية أو في ملفي. على الآيفون ضيف التطبيق للشاشة الرئيسية الأول.',
      'body' => '<ol><li>On your home page (or in <a href="#/me">My file</a>) find the card "Get alerts on your phone" and press <b>Turn on</b>.</li>
<li>Your phone asks if the site may send notifications: choose Allow.</li><li>Press <b>Send a test</b> to see it working.</li></ol>
<p><b>iPhone:</b> alerts work once the app is on your home screen (iOS 16.4 or newer). In Safari tap Share, then "Add to Home Screen", open the app from the new icon, then turn alerts on.</p>
<p>You can pause alerts on all your devices at any time. Everything still waits for you under the bell in the app. If your account is linked to Slack, the same notices also reach you there, and you can choose email in My file.</p>',
      'body_ar' => '<ol><li>في الصفحة الرئيسية (أو في <a href="#/me">ملفي</a>) هتلاقي كارت "خلي التنبيهات توصلك على تليفونك"، دوس <b>فعّل</b>.</li>
<li>التليفون هيسألك لو الموقع يقدر يبعت إشعارات: اختار السماح.</li><li>دوس <b>ابعتلي تنبيه تجربة</b> علشان تتأكد إنها شغالة.</li></ol>
<p><b>الآيفون:</b> التنبيهات بتشتغل بعد ما تضيف التطبيق للشاشة الرئيسية (iOS 16.4 أو أحدث). من Safari دوس مشاركة، وبعدين "Add to Home Screen"، وافتح التطبيق من الأيقونة الجديدة وشغل التنبيهات.</p>
<p>تقدر توقف التنبيهات على كل أجهزتك في أي وقت، وكل حاجة هتفضل مستنياك في الجرس جوه التطبيق. لو حسابك متوصل بسلاك نفس الإشعارات بتوصلك هناك، وتقدر تختار الإيميل كمان من ملفي.</p>'],
    ['akey' => 'howto-speakup', 'section' => 'guide', 'cat' => 'speakup', 'status' => 'published', 'sort' => 60, 'policies' => ['S15'],
      'title' => 'How to speak up, with or without your name', 'title_ar' => 'إزاي تتكلم، باسمك أو من غير اسمك',
      'summary' => 'Speak up page. Without your name the system keeps nothing that leads to you.', 'summary_ar' => 'صفحة "اتكلم بأمان". من غير اسمك النظام مش بيحفظ أي حاجة توصل ليك.',
      'body' => '<ol><li>Open <a href="#/speakup">Speak up</a> from the menu.</li><li>Choose the kind of concern and write what happened, where, when and who saw it.</li>
<li>Tick <b>Send it without my name</b> if you prefer. You get a reference and a key: keep both, they are the only way to follow up and read the answer.</li>
<li>Tick <b>Only the CEO may read it</b> if the concern is about HR or someone close to it.</li></ol>
<p>Without your name the system keeps no name, no code, no IP address and not even the time. Nobody is harmed or punished for speaking up in good faith.</p>',
      'body_ar' => '<ol><li>افتح <a href="#/speakup">اتكلم بأمان</a> من القايمة.</li><li>اختار نوع الموضوع واكتب اللي حصل، فين وامتى، ومين شافه.</li>
<li>علّم على <b>ابعته من غير اسمي</b> لو تحب. هياخد رقم ومفتاح: احتفظ بيهم، هما الطريقة الوحيدة تتابع وتقرا الرد.</li>
<li>علّم على <b>للمدير التنفيذي بس</b> لو الموضوع عن الموارد البشرية أو حد قريب منها.</li></ol>
<p>من غير اسمك النظام مش بيحفظ اسم ولا كود ولا عنوان IP ولا حتى الساعة. ومحدش بيتأذي أو يتعاقب علشان اتكلم بحسن نية.</p>'],
    ['akey' => 'howto-policies', 'section' => 'guide', 'status' => 'published', 'sort' => 70,
      'title' => 'How to read and agree to a policy', 'title_ar' => 'إزاي تقرا سياسة وتوافق عليها',
      'summary' => 'You only see the policies meant for you. A new version asks you again.', 'summary_ar' => 'بتشوف السياسات اللي تخصك بس. والنسخة الجديدة بتطلب موافقتك تاني.',
      'body' => '<ul><li>"Policies for you" in this hub lists every policy that applies to you, with a mark for the ones you still need to read.</li>
<li>Each policy starts with the short version and common questions, then the full text. At the end press <b>I have read and agree</b>.</li>
<li>When a policy changes, a new version is published and you are asked to read and agree again. Your agreement always points to the exact text you read.</li>
<li>Some policies are for everyone, some only for a team, a role or a work pattern. If a colleague sees one you do not, it simply is not meant for your job.</li></ul>',
      'body_ar' => '<ul><li>"السياسات اللي تخصك" هنا فيها كل سياسة ليك، وعليها علامة على اللي لسه محتاج تقراه.</li>
<li>كل سياسة بتبدأ بالخلاصة والأسئلة المتكررة، وبعدين النص كامل. في الآخر دوس <b>قرأت السياسة وأوافق عليها</b>.</li>
<li>لما سياسة تتغير بتتنشر نسخة جديدة وبنطلب منك تقرا وتوافق تاني. موافقتك دايما مربوطة بالنص اللي قريته بالظبط.</li>
<li>في سياسات لكل الفريق، وسياسات لفريق أو دور أو نظام شغل معين. لو زميلك شايف سياسة انت مش شايفها، يبقى هي ببساطة مش لشغلك.</li></ul>'],
    ['akey' => 'howto-requests', 'section' => 'guide', 'cat' => 'time_pay', 'status' => 'published', 'sort' => 80,
      'title' => 'Other requests: advance, letter, expenses, and how overtime works', 'title_ar' => 'طلبات تانية: سلفة، خطاب، مصروفات، والوقت الإضافي بيتحسب إزاي',
      'summary' => 'All from My requests, New request. Each one shows who approves it.', 'summary_ar' => 'كلهم من طلباتي، طلب جديد. وكل طلب بيوريك مين بيوافق عليه.',
      'body' => '<ul><li><b>Overtime:</b> you never ask for it. If your contract includes overtime, the time you work after your shift is recorded automatically when you check out, and your manager confirms it. You see it in My requests as "Recorded automatically". If your check out time was wrong, ask for an attendance correction and the overtime follows it.</li>
<li><b>Salary advance:</b> choose the amount and the number of instalments. You see your advances under Payslips.</li>
<li><b>Letter:</b> a salary certificate, an experience certificate, a letter to an embassy and more. HR issues it and you get a notification.</li>
<li><b>Expense claim:</b> attach the receipt or invoice, otherwise the request cannot be sent.</li>
<li><b>Work from home</b> and <b>early leave</b> for one day, and an <b>attendance correction</b> if you forgot to check in or out.</li></ul>',
      'body_ar' => '<ul><li><b>وقت إضافي:</b> مش بتطلبه خالص. لو عقدك فيه وقت إضافي، الوقت اللي بتشتغله بعد الشيفت بيتسجل أوتوماتيك لما تسجل انصراف، ومديرك بيأكده. هتلاقيه في طلباتي مكتوب عليه "اتسجل أوتوماتيك". لو وقت انصرافك غلط اطلب تصحيح حضور والوقت الإضافي بيتظبط عليه.</li>
<li><b>سلفة:</b> اختار المبلغ وعدد الأقساط. سلفك بتظهر في قسائم المرتب.</li>
<li><b>خطاب:</b> شهادة مفردات مرتب، شهادة خبرة، خطاب سفارة وغيرهم. الموارد البشرية بتطلعه وبيوصلك إشعار.</li>
<li><b>مصروفات:</b> لازم ترفق الإيصال أو الفاتورة، وإلا الطلب مش هيتبعت.</li>
<li><b>عمل من البيت</b> و<b>انصراف مبكر</b> ليوم واحد، و<b>تصحيح حضور</b> لو نسيت تسجل حضور أو انصراف.</li></ul>'],
    ['akey' => 'howto-approve', 'section' => 'guide', 'status' => 'published', 'sort' => 90,
      'title' => 'For managers: approving requests', 'title_ar' => 'للمديرين: الموافقة على الطلبات',
      'summary' => 'Approvals lists what waits for you. Going away? Hand your approvals to someone.', 'summary_ar' => 'الموافقات فيها اللي مستنيك. مسافر؟ فوض موافقاتك لحد.',
      'body' => '<ul><li><a href="#/approvals">Approvals</a> lists every request waiting for you, oldest first, with the attachments.</li>
<li>Approve, or reject with a reason the person will read. Requests left waiting get a reminder and are then escalated.</li>
<li>Overtime of your team is recorded automatically from their check out. Check the hours: you can lower them before you approve, or reject with a reason.</li>
<li>Going on leave? Hand your approvals to a colleague for those days from the Approvals page.</li>
<li>Nobody approves their own request. That protects you too.</li></ul>',
      'body_ar' => '<ul><li><a href="#/approvals">الموافقات</a> فيها كل طلب مستنيك، الأقدم الأول، ومعاه المرفقات.</li>
<li>وافق، أو ارفض بسبب صاحب الطلب هيقراه. الطلب اللي يفضل مستني بيوصله تذكير وبعدين بيتصعد.</li>
<li>الوقت الإضافي لفريقك بيتسجل أوتوماتيك من انصرافهم. راجع الساعات: تقدر تقللها قبل ما توافق، أو ترفض بسبب.</li>
<li>هتاخد إجازة؟ فوض موافقاتك لزميل في الأيام دي من صفحة الموافقات.</li>
<li>محدش بيوافق على طلبه هو. ده بيحميك انت كمان.</li></ul>'],
    ['akey' => 'howto-commission', 'section' => 'guide', 'cat' => 'growth', 'status' => 'published', 'sort' => 95, 'audience' => ['roles' => ['sales', 'sales_manager', 'account_manager']],
      'title' => 'For sales: where your commission shows', 'title_ar' => 'للمبيعات: عمولتك بتظهر فين',
      'summary' => 'Commission and My work show it as the merchant numbers come in.', 'summary_ar' => 'صفحة العمولة وشغلي بيورّوها أول ما أرقام التجار تنزل.',
      'body' => '<ul><li><a href="#/commission">Commission</a> shows each merchant you signed or look after and what it earns you this month.</li>
<li>Numbers come from the monthly merchant upload, so they appear once the month\'s numbers are in.</li>
<li><a href="#/mymonth">My work</a> puts it together with your KPIs and your estimated pay.</li></ul>',
      'body_ar' => '<ul><li><a href="#/commission">العمولة</a> بتوريك كل تاجر مضيته أو بتتابعه وجايبلك كام الشهر ده.</li>
<li>الأرقام جاية من رفع أرقام التجار الشهري، فبتظهر بعد ما أرقام الشهر تنزل.</li>
<li><a href="#/mymonth">شغلي</a> بيجمعها مع مؤشراتك وتقدير مرتبك.</li></ul>'],

    /* ---------- questions about using the system ---------- */
    ['akey' => 'faq-password', 'section' => 'faq', 'status' => 'published', 'sort' => 10,
      'title' => 'I forgot my password. What do I do?', 'title_ar' => 'نسيت الرقم السري. أعمل إيه؟',
      'body' => '<p>On the sign in page press <b>Forgot your password?</b> and type your employee code. If your account is linked to Slack, a reset code reaches you there. If not, ask HR for a new activation code: you sign in with it and choose a new password.</p>',
      'body_ar' => '<p>في صفحة الدخول دوس <b>نسيت الرقم السري؟</b> واكتب كود الموظف. لو حسابك متوصل بسلاك هيوصلك كود تغيير هناك. لو لأ، اطلب من الموارد البشرية كود تفعيل جديد: تدخل بيه وتختار رقم سري جديد.</p>'],
    ['akey' => 'faq-outside', 'section' => 'faq', 'status' => 'published', 'sort' => 20,
      'title' => 'The app says I am outside the site. Why?', 'title_ar' => 'التطبيق بيقول إني برا الموقع. ليه؟',
      'body' => '<p>The phone\'s location is not exact yet, or you are a little outside the site\'s circle. Turn on precise location, wait a few seconds for the GPS, move closer to the entrance and try again. If it still fails, tell your manager and ask for an attendance correction the same day.</p>',
      'body_ar' => '<p>موقع الموبايل لسه مش دقيق، أو انت برا دايرة الموقع بشوية. شغل الموقع الدقيق، استنى كام ثانية للـ GPS، قرب من المدخل وجرب تاني. لو لسه مش راضي، قول لمديرك واطلب تصحيح حضور في نفس اليوم.</p>'],
    ['akey' => 'faq-selfie', 'section' => 'faq', 'status' => 'published', 'sort' => 30,
      'title' => 'Who sees my location and my selfie?', 'title_ar' => 'مين بيشوف موقعي وصورتي؟',
      'body' => '<p>They are taken only at the moment you check in, and only your line manager and HR can see them. They are used to confirm attendance, nothing else.</p>',
      'body_ar' => '<p>بيتسجلوا لحظة الحضور بس، ومحدش بيشوفهم غير مديرك المباشر والموارد البشرية. وبيستخدموا علشان تأكيد الحضور وبس.</p>'],
    ['akey' => 'faq-bank', 'section' => 'faq', 'status' => 'published', 'sort' => 40,
      'title' => 'Can my manager see my salary or bank account?', 'title_ar' => 'مديري يقدر يشوف مرتبي أو حسابي البنكي؟',
      'body' => '<p>No. Line managers see their team\'s attendance, requests and files, without bank account or health details. Pay is seen only by HR, finance and the CEO. You always see your own pay, attendance, warnings and documents.</p>',
      'body_ar' => '<p>لأ. المدير المباشر بيشوف حضور فريقه وطلباتهم وملفاتهم، من غير الحساب البنكي أو البيانات الصحية. المرتبات بيشوفها الموارد البشرية والمالية والمدير التنفيذي بس. وانت دايما بتشوف مرتبك وحضورك وإنذاراتك ومستنداتك.</p>'],
    ['akey' => 'faq-policy-visible', 'section' => 'faq', 'status' => 'published', 'sort' => 50,
      'title' => 'Why can a colleague see a policy I cannot?', 'title_ar' => 'ليه زميلي شايف سياسة أنا مش شايفها؟',
      'body' => '<p>Each policy is written for the people it concerns: some for everyone (like respect at work or data), some for one team, role or work pattern (like hub safety or sales commission). You see every policy that applies to you, and nothing that does not.</p>',
      'body_ar' => '<p>كل سياسة مكتوبة للناس اللي تخصهم: في سياسات لكل الفريق (زي الاحترام في الشغل أو البيانات)، وسياسات لفريق أو دور أو نظام شغل (زي سلامة الهاب أو عمولة المبيعات). انت بتشوف كل سياسة تخصك، ومش بتشوف اللي مش ليك.</p>'],
    ['akey' => 'faq-balance', 'section' => 'faq', 'status' => 'published', 'sort' => 60,
      'title' => 'Where do I see how many leave days I have left?', 'title_ar' => 'أشوف رصيد إجازاتي فين؟',
      'body' => '<p>At the top of <a href="#/requests">My requests</a>, and on your home page. It shows available days, used days, days waiting for approval and casual leave left.</p>',
      'body_ar' => '<p>فوق في <a href="#/requests">طلباتي</a>، وفي الصفحة الرئيسية. بيوريك الأيام المتاحة والمستخدمة واللي مستنية موافقة والعارضة الباقية.</p>'],
    ['akey' => 'faq-notifications', 'section' => 'faq', 'status' => 'published', 'sort' => 70,
      'title' => 'Where do my notifications come?', 'title_ar' => 'الإشعارات بتوصلني فين؟',
      'body' => '<p>Always under the bell at the top of the app. Also on your phone if you turned alerts on, as a Slack message if your account is linked to Slack, and by email if you chose it in My file.</p>',
      'body_ar' => '<p>دايما في الجرس فوق في التطبيق. وكمان على تليفونك لو شغلت التنبيهات، ورسالة على سلاك لو حسابك متوصل بسلاك، وإيميل لو اخترته من ملفي.</p>'],

    /* ---------- drafts for HR and the CEO: questions about rules not signed off yet ---------- */
    ['akey' => 'faq-leave-days', 'section' => 'faq', 'cat' => 'time_pay', 'status' => 'draft', 'sort' => 110, 'policies' => ['S04'],
      'title' => 'How many annual leave days do I get?', 'title_ar' => 'ليا كام يوم إجازة سنوية؟',
      'body' => $draftNote . '<p>Today the system gives 21 working days a year once probation is over, asked at least 5 days ahead. The days by years of service and age wait for the lawyer to confirm them against the new labour law.</p>',
      'body_ar' => $draftNoteAr . '<p>النظام النهارده بيدي 21 يوم عمل في السنة بعد فترة الاختبار، وتتطلب قبلها بـ 5 أيام على الأقل. الأيام حسب سنين الخدمة والسن مستنية المحامي يأكدها على قانون العمل الجديد.</p>'],
    ['akey' => 'faq-late', 'section' => 'faq', 'cat' => 'time_pay', 'status' => 'draft', 'sort' => 120, 'policies' => ['S06', 'S01'],
      'title' => 'What happens if I am late?', 'title_ar' => 'إيه اللي بيحصل لو اتأخرت؟',
      'body' => $draftNote . '<p>There is a grace period after your start time. After it, lateness is deducted by how late you are, and repeated late days in a month bring a warning. The exact figures are in the Work rules policy once the CEO publishes it.</p>',
      'body_ar' => $draftNoteAr . '<p>في فترة سماح بعد ميعاد بدايتك. بعدها التأخير بيتخصم حسب مدته، وتكرار التأخير في الشهر عليه إنذار. الأرقام بالظبط في سياسة قواعد العمل أول ما المدير التنفيذي ينشرها.</p>'],
    ['akey' => 'faq-data-whatsapp', 'section' => 'faq', 'cat' => 'data', 'status' => 'draft', 'sort' => 130, 'policies' => ['S02'],
      'title' => 'Can I send merchant or customer data on my personal WhatsApp?', 'title_ar' => 'أقدر أبعت بيانات تاجر أو عميل على الواتساب الشخصي؟',
      'body' => $draftNote . '<p>Merchant, customer and pricing data stays inside the company and must not be copied to personal devices. Which channels are allowed for work messages is part of the data protection policy that is still being written.</p>',
      'body_ar' => $draftNoteAr . '<p>بيانات التجار والعملاء والأسعار بتفضل جوه الشركة وممنوع تتنقل على أجهزة شخصية. القنوات المسموحة لرسايل الشغل جزء من سياسة حماية البيانات اللي لسه بتتكتب.</p>'],
    ['akey' => 'faq-harassment', 'section' => 'faq', 'cat' => 'fairness', 'status' => 'draft', 'sort' => 140, 'policies' => ['S11', 'S15'],
      'title' => 'How do I report harassment or bullying?', 'title_ar' => 'أبلغ عن تحرش أو تنمر إزاي؟',
      'body' => $draftNote . '<p>You can tell HR, your manager or the CEO, or use Speak up, with or without your name. Who investigates and in how many days will be set in the anti harassment policy.</p>',
      'body_ar' => $draftNoteAr . '<p>تقدر تقول للموارد البشرية أو مديرك أو المدير التنفيذي، أو تستخدم "اتكلم بأمان" باسمك أو من غير اسمك. مين بيحقق وفي كام يوم ده هيتحدد في سياسة مكافحة التحرش.</p>'],
    ['akey' => 'faq-gift', 'section' => 'faq', 'cat' => 'conduct', 'status' => 'draft', 'sort' => 150, 'policies' => ['S14'],
      'title' => 'A merchant offered me a gift. Can I accept it?', 'title_ar' => 'تاجر عرض عليا هدية. أقبلها؟',
      'body' => $draftNote . '<p>The research suggests: decline or record it, and never accept cash. The value limit and how to record a gift are decisions for the CEO in the gifts and anti bribery policy.</p>',
      'body_ar' => $draftNoteAr . '<p>البحث بيقترح: اعتذر عنها أو سجلها، ومتقبلش فلوس أبدا. حد القيمة وطريقة تسجيل الهدية قرارات للمدير التنفيذي في سياسة الهدايا ومكافحة الرشوة.</p>'],

    /* ---------- how we work together (from the research the CEO shared; a draft until the CEO publishes it) ---------- */
    ['akey' => 'together', 'section' => 'together', 'status' => 'draft', 'sort' => 10, 'cat' => 'conduct', 'policies' => ['S10'],
      'title' => 'How we work together', 'title_ar' => 'إزاي بنشتغل مع بعض',
      'summary' => 'Six principles and ten everyday habits.', 'summary_ar' => 'ست مبادئ وعشر عادات بنعملها كل يوم.',
      'body' => '<h3>Six principles</h3><ul><li><b>Respect and dignity</b> for every person, every day.</li><li><b>Integrity:</b> we do the honest thing, also when nobody is watching.</li>
<li><b>Fairness:</b> the same rule for everyone, whatever their seniority.</li><li><b>Accountability:</b> we own our work and our mistakes.</li><li><b>Safety to speak up</b> without fear.</li><li><b>Confidentiality</b> of the data people and merchants trust us with.</li></ul>
<h3>Ten everyday habits</h3><ol><li><b>Giving feedback:</b> in private, specific and soon. Praise in public.</li>
<li><b>Making a decision that affects someone:</b> explain the reason, give them a chance to respond, then decide.</li>
<li><b>Disagreeing with a leader:</b> say it openly with evidence; once decided, support it or record your view.</li>
<li><b>Hearing a concern:</b> listen, thank the person, and pass it to the right channel quickly.</li>
<li><b>Being offered a gift or favour:</b> decline it or record it; never accept cash.</li>
<li><b>Seeing wrongdoing:</b> report it through the channel; do not investigate alone or confront the person.</li>
<li><b>Working with a relative or friend:</b> declare the relationship and step out of decisions about them.</li>
<li><b>Handling a customer complaint:</b> acknowledge, apologise where we were wrong, resolve it in the time we promised, and record the outcome.</li>
<li><b>Personal messaging:</b> decisions that should be recorded are not made on personal chats.</li>
<li><b>Leaving the company:</b> complete the handover, return company property, and keep what you know confidential.</li></ol>',
      'body_ar' => '<h3>ست مبادئ</h3><ul><li><b>الاحترام والكرامة</b> لكل واحد، كل يوم.</li><li><b>الأمانة:</b> بنعمل الصح حتى لو محدش شايفنا.</li>
<li><b>العدل:</b> نفس القاعدة على الكل، مهما كان منصبه.</li><li><b>المسؤولية:</b> شغلنا وغلطنا علينا.</li><li><b>الأمان إنك تتكلم</b> من غير خوف.</li><li><b>السرية</b> للبيانات اللي الناس والتجار أمنونا عليها.</li></ul>
<h3>عشر عادات كل يوم</h3><ol><li><b>لما تدي ملاحظة:</b> على انفراد، محددة، وبسرعة. والشكر قدام الكل.</li>
<li><b>لما تاخد قرار يأثر على حد:</b> اشرح السبب، اديله فرصة يرد، وبعدين قرر.</li>
<li><b>لما تختلف مع مديرك:</b> قول رأيك بوضوح ومعاك الدليل؛ ولما القرار يتاخد ادعمه أو سجل رأيك.</li>
<li><b>لما حد يشتكيلك:</b> اسمع، اشكره، ووصل الموضوع للمكان الصح بسرعة.</li>
<li><b>لما حد يعرض عليك هدية أو خدمة:</b> اعتذر أو سجلها؛ ومتقبلش فلوس أبدا.</li>
<li><b>لما تشوف حاجة غلط:</b> بلغ من القناة الصح؛ متحققش لوحدك ومتواجهش الشخص.</li>
<li><b>لما تشتغل مع قريب أو صاحب:</b> قول على العلاقة وابعد عن القرارات اللي تخصه.</li>
<li><b>لما عميل يشتكي:</b> اعترف بالشكوى، اعتذر لو احنا غلطانين، احلها في الوقت اللي وعدنا بيه، وسجل النتيجة.</li>
<li><b>الرسايل الشخصية:</b> القرارات اللي لازم تتسجل مبتتاخدش على الشات الشخصي.</li>
<li><b>لما تسيب الشركة:</b> سلم شغلك، رجع عهدة الشركة، وحافظ على سرية اللي تعرفه.</li></ol>'],
  ];
}
