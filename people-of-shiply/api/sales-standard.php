<?php
// The built in company standard offer and price card (first version). Private: it lives in the API folder and opening
// this address prints nothing. Read by salesStandard() in modules/deals.php; sales managers change it in the builder.
// Rebuild the structure with: node sales/make-standard.js people-of-shiply
return <<<'JSON'
{
 "lang": "bi",
 "mode": "offer",
 "k": {
  "vat": 14,
  "firstKg": 3,
  "codMax": 30000,
  "lostCap": 7000,
  "attempts": 3,
  "volDivisor": 5000,
  "increase": 10,
  "cycle": "every week",
  "cycleAr": "أسبوعيًا",
  "start": "1 January 2027",
  "startAr": "1 يناير 2027",
  "duration": "one (1) year",
  "durationAr": "سنة واحدة",
  "notice": 30,
  "objectionDays": 7,
  "paymentDays": 15
 },
 "contract": {
  "no": "",
  "date": "15 December 2026",
  "dateAr": "15 ديسمبر 2026",
  "city": "Cairo",
  "cityAr": "القاهرة",
  "prevail": "Arabic",
  "prevailAr": "العربي",
  "shiply": {
   "name": "",
   "cr": "",
   "tax": "",
   "address": "",
   "rep": "",
   "title": ""
  },
  "party": {
   "name": "",
   "cr": "",
   "tax": "",
   "address": "",
   "rep": "",
   "title": "",
   "email": "",
   "phone": ""
  },
  "annexPrices": true,
  "annexZones": true,
  "signatures": true,
  "clauses": [
   {
    "tEn": "Subject of the agreement",
    "tAr": "موضوع الاتفاقية",
    "en": "Shiply shall provide the Client with last mile delivery services, including door to door delivery, returns, pickups from the Client's customers, exchanges and cash collection on delivery, across the zones listed in Annex 1, in accordance with the prices and conditions of this Agreement.",
    "ar": "تلتزم شيبلي بتقديم خدمات التوصيل للعميل، وتشمل التسليم من الباب للباب والمرتجعات واستلام الشحنات من عملاء العميل والاستبدال وتحصيل المبالغ عند التسليم، في المناطق الموضحة في الملحق رقم (1)، وفقًا للأسعار والشروط الواردة في هذه الاتفاقية."
   },
   {
    "tEn": "Term",
    "tAr": "مدة الاتفاقية",
    "en": "This Agreement starts on {{start}} for a period of {{duration}}. It renews automatically for similar periods unless either party notifies the other in writing, at least {{notice}} days before the end of the current period, that it does not wish to renew.",
    "ar": "تبدأ هذه الاتفاقية اعتبارًا من {{start}} لمدة {{duration}}، وتتجدد تلقائيًا لمدد مماثلة ما لم يخطر أحد الطرفين الآخر كتابيًا برغبته في عدم التجديد قبل انتهاء المدة السارية بـ {{notice}} يومًا على الأقل."
   },
   {
    "tEn": "Prices",
    "tAr": "الأسعار",
    "en": "The Client shall pay the service fees set out in Annex 1. All prices are in Egyptian pounds and exclude {{vat}}% VAT. The commercial terms in Annex 1 form part of this Agreement, including the annual price increase of {{increase}}% or the annual CPI inflation rate declared by the Central Bank of Egypt, whichever is higher, applied every January.",
    "ar": "يلتزم العميل بسداد رسوم الخدمات الموضحة في الملحق رقم (1). جميع الأسعار بالجنيه المصري وغير شاملة ضريبة القيمة المضافة {{vat}}%. وتعتبر الشروط التجارية الواردة في الملحق رقم (1) جزءًا من هذه الاتفاقية، ومنها الزيادة السنوية للأسعار بنسبة {{increase}}% أو بنسبة التضخم السنوي المعلن من البنك المركزي المصري، أيهما أعلى، وتطبق في شهر يناير من كل عام."
   },
   {
    "tEn": "Client obligations",
    "tAr": "التزامات العميل",
    "en": "The Client shall: (a) provide complete and accurate shipment and recipient data; (b) package shipments properly for transport; (c) have shipments ready at the agreed pickup time; (d) not hand over any prohibited or illegal items; and (e) declare the correct value of each shipment.",
    "ar": "يلتزم العميل بما يلي: (أ) تقديم بيانات كاملة وصحيحة للشحنة والمستلم، (ب) تغليف الشحنات بشكل مناسب للنقل، (ج) تجهيز الشحنات في موعد الاستلام المتفق عليه، (د) عدم تسليم أي مواد محظورة أو مخالفة للقانون، (هـ) الإقرار بالقيمة الصحيحة لكل شحنة."
   },
   {
    "tEn": "Shiply obligations",
    "tAr": "التزامات شيبلي",
    "en": "Shiply shall: (a) pick up and deliver shipments with due care; (b) make up to {{attempts}} delivery attempts per shipment; (c) give the Client access to shipment tracking; and (d) return undelivered shipments to the Client.",
    "ar": "تلتزم شيبلي بما يلي: (أ) استلام الشحنات وتوصيلها بالعناية الواجبة، (ب) القيام بعدد {{attempts}} محاولات تسليم كحد أقصى لكل شحنة، (ج) إتاحة تتبع الشحنات للعميل، (د) إرجاع الشحنات التي لم يتم تسليمها إلى العميل."
   },
   {
    "tEn": "Cash collection and settlement",
    "tAr": "التحصيل والتسوية",
    "en": "Shiply collects the cash on delivery amounts on behalf of the Client and transfers them to the Client's bank account {{cycle}}, after deducting the fees due, together with a statement of account. The Client may object to a statement in writing within {{objectionDays}} days of receiving it; otherwise the statement is considered accepted.",
    "ar": "تقوم شيبلي بتحصيل المبالغ عند التسليم نيابة عن العميل وتحويلها إلى الحساب البنكي للعميل {{cycle}} بعد خصم الرسوم المستحقة، مع كشف حساب. ويحق للعميل الاعتراض كتابيًا على أي كشف حساب خلال {{objectionDays}} أيام من استلامه، وإلا اعتبر الكشف مقبولًا."
   },
   {
    "tEn": "Invoices and payment",
    "tAr": "الفواتير والسداد",
    "en": "Where the collected amounts do not cover the fees due, Shiply issues an invoice that the Client shall pay within {{paymentDays}} days of its date.",
    "ar": "في حال عدم كفاية المبالغ المحصلة لتغطية الرسوم المستحقة، تصدر شيبلي فاتورة يلتزم العميل بسدادها خلال {{paymentDays}} يومًا من تاريخها."
   },
   {
    "tEn": "Liability",
    "tAr": "المسؤولية",
    "en": "Shiply's liability for a lost shipment is limited to its declared value, up to a maximum of EGP {{lostCap}} per shipment. Damage is compensated under the insurance plan chosen by the Client, if any. Shiply is not liable for loss or damage caused by poor packaging, incorrect data, prohibited items or force majeure.",
    "ar": "تقتصر مسؤولية شيبلي في حالة فقد الشحنة على قيمتها المعلنة بحد أقصى {{lostCap}} جنيه لكل شحنة، ويتم التعويض عن التلف وفقًا لباقة التأمين التي يختارها العميل إن وجدت. ولا تتحمل شيبلي مسؤولية الفقد أو التلف الناتج عن سوء التغليف أو خطأ البيانات أو المواد المحظورة أو القوة القاهرة."
   },
   {
    "tEn": "Confidentiality and data",
    "tAr": "السرية وحماية البيانات",
    "en": "Each party shall keep the other party's information confidential. Shiply uses the data of the Client's customers only to deliver shipments and shall not share it with third parties.",
    "ar": "يلتزم كل طرف بالحفاظ على سرية معلومات الطرف الآخر، وتستخدم شيبلي بيانات عملاء العميل لغرض توصيل الشحنات فقط ولا تشاركها مع أي طرف ثالث."
   },
   {
    "tEn": "Termination",
    "tAr": "إنهاء الاتفاقية",
    "en": "Either party may terminate this Agreement by giving {{notice}} days written notice. Either party may terminate immediately if the other party commits a material breach and does not remedy it within 15 days of written notice. All balances between the parties are settled on termination.",
    "ar": "يحق لأي من الطرفين إنهاء هذه الاتفاقية بإخطار كتابي قبلها بـ {{notice}} يومًا، كما يحق لأي طرف إنهاؤها فورًا إذا أخل الطرف الآخر إخلالًا جوهريًا بالتزاماته ولم يعالجه خلال 15 يومًا من إخطاره كتابيًا. وتتم تسوية جميع الأرصدة المستحقة بين الطرفين عند الإنهاء."
   },
   {
    "tEn": "Force majeure",
    "tAr": "القوة القاهرة",
    "en": "Neither party is liable for delay or failure caused by events beyond its reasonable control, such as natural disasters, government decisions, strikes or road closures.",
    "ar": "لا يتحمل أي من الطرفين مسؤولية التأخير أو عدم التنفيذ الناتج عن ظروف خارجة عن إرادته، مثل الكوارث الطبيعية أو القرارات الحكومية أو الإضرابات أو غلق الطرق."
   },
   {
    "tEn": "Governing law and disputes",
    "tAr": "القانون الواجب التطبيق وتسوية النزاعات",
    "en": "This Agreement is governed by the laws of the Arab Republic of Egypt. The parties shall first try to settle any dispute amicably; failing that, the courts of {{city}} have jurisdiction.",
    "ar": "تخضع هذه الاتفاقية لقوانين جمهورية مصر العربية، ويسعى الطرفان أولًا لتسوية أي نزاع وديًا، وفي حال تعذر ذلك تختص محاكم {{city}} بالفصل فيه."
   },
   {
    "tEn": "General provisions",
    "tAr": "أحكام عامة",
    "en": "The annexes form an integral part of this Agreement. This Agreement is made in two original copies, one for each party. If the Arabic and English texts differ, the {{prevail}} text prevails.",
    "ar": "تعتبر الملاحق جزءًا لا يتجزأ من هذه الاتفاقية، وقد حررت من نسختين أصليتين بيد كل طرف نسخة. وفي حال وجود اختلاف بين النصين العربي والإنجليزي يُعتد بالنص {{prevail}}."
   }
  ]
 },
 "client": {
  "name": "",
  "logo": ""
 },
 "offer": {
  "title": "E-commerce Last Mile Offer",
  "titleAr": "عرض الشحن للتجارة الإلكترونية",
  "year": "2027",
  "effective": "Effective from 15 December 2026",
  "effectiveAr": "ساري من 15 ديسمبر 2026",
  "footer": "December 2026",
  "currency": "EGP",
  "vat": "before VAT",
  "vatAr": "قبل الضريبة"
 },
 "slides": {
  "cover": true,
  "about": true,
  "delivery": true,
  "sizes": true,
  "bulky": true,
  "zones": true,
  "remote": true,
  "cod": true,
  "extras": true,
  "insurance": true,
  "terms": true,
  "closing": true
 },
 "about": [
  {
   "en": "Shipping services",
   "ar": "خدمات الشحن",
   "dEn": "Door to door delivery, returns, pickups from customers and exchanges across all zones.",
   "dAr": "التسليم من الباب للباب، والمرتجعات، واستلام الشحنات من العملاء، والاستبدال في جميع المناطق."
  },
  {
   "en": "Cash collection",
   "ar": "تحصيل المبالغ",
   "dEn": "We collect cash on delivery and transfer it to you on a fixed cycle, or next day when you need it.",
   "dAr": "نحصل قيمة الطلبات عند التسليم ونحولها لكم بشكل دوري أو في اليوم التالي عند الطلب."
  },
  {
   "en": "Value added services",
   "ar": "خدمات إضافية",
   "dEn": "Allow to open, Flex Ship, packaging materials and insurance against damage.",
   "dAr": "السماح بفتح الشحنة، فليكس شيب، مواد التغليف والتأمين ضد التلف."
  }
 ],
 "zones": [
  {
   "en": "Cairo & Giza",
   "ar": "القاهرة والجيزة",
   "cEn": "Cairo, Giza. Remote areas: see the remote areas page.",
   "cAr": "القاهرة، الجيزة. المناطق البعيدة في صفحة المناطق البعيدة."
  },
  {
   "en": "Alexandria",
   "ar": "الإسكندرية",
   "cEn": "Alexandria, Borg El Arab, Alexandria Desert Road km 21",
   "cAr": "الإسكندرية، برج العرب، طريق الإسكندرية الصحراوي ك 21"
  },
  {
   "en": "Delta, Canal, Beheira & Qalyubia",
   "ar": "الدلتا والقناة والبحيرة والقليوبية",
   "cEn": "Qalyubia, Beheira, Menoufia, Sharkia (including 10th of Ramadan), Gharbia, Dakahlia, Damietta, Kafr El Sheikh, Port Said, Ismailia, Suez",
   "cAr": "القليوبية، البحيرة، المنوفية، الشرقية (ومنها العاشر من رمضان)، الغربية، الدقهلية، دمياط، كفر الشيخ، بورسعيد، الإسماعيلية، السويس"
  },
  {
   "en": "Near Upper Egypt",
   "ar": "الصعيد القريب",
   "cEn": "El Fayoum, Beni Suef, El Minya, Assiut, Sohag",
   "cAr": "الفيوم، بني سويف، المنيا، أسيوط، سوهاج"
  },
  {
   "en": "Far Upper Egypt & Matrouh",
   "ar": "الصعيد البعيد ومطروح",
   "cEn": "Qena, Luxor, Aswan, Red Sea, Matrouh",
   "cAr": "قنا، الأقصر، أسوان، البحر الأحمر، مطروح"
  },
  {
   "en": "North Coast",
   "ar": "الساحل الشمالي",
   "cEn": "North Coast",
   "cAr": "الساحل الشمالي"
  },
  {
   "en": "Sinai & New Valley",
   "ar": "سيناء والوادي الجديد",
   "cEn": "Sharm El Sheikh, New Valley",
   "cAr": "شرم الشيخ، الوادي الجديد"
  }
 ],
 "services": [
  {
   "en": "Forward delivery",
   "ar": "التسليم من الباب للباب",
   "prices": [
    80,
    85,
    94,
    112,
    129,
    133,
    150
   ]
  },
  {
   "en": "RTO",
   "ar": "الشحنات المرتجعة",
   "prices": [
    72,
    78,
    86,
    104,
    121,
    126,
    143
   ]
  },
  {
   "en": "Pickup customer return",
   "ar": "استلام شحنة من عميل",
   "prices": [
    90,
    96,
    104,
    122,
    140,
    144,
    161
   ]
  },
  {
   "en": "Exchange",
   "ar": "استبدال",
   "prices": [
    96,
    101,
    110,
    128,
    145,
    149,
    166
   ]
  }
 ],
 "deliveryNote": "Prices per order, before VAT, for the first {{firstKg}} kg of each shipment.",
 "deliveryNoteAr": "الأسعار لكل شحنة قبل الضريبة، لأول {{firstKg}} كيلوجرام من كل شحنة.",
 "bulky": {
  "extra": 96,
  "note": "For shipments that don't fit in the white bag: the normal price + light bulky extra, before VAT.",
  "noteAr": "للشحنات التي لا تتسع في الكيس الأبيض: السعر العادي + رسوم الشحنات الخفيفة كبيرة الحجم، قبل الضريبة."
 },
 "sizes": [
  {
   "en": "Small",
   "ar": "صغير",
   "dim": "25 × 35",
   "fee": 0
  },
  {
   "en": "Medium",
   "ar": "وسط",
   "dim": "35 × 40",
   "fee": 0
  },
  {
   "en": "Large",
   "ar": "كبير",
   "dim": "45 × 50",
   "fee": 6
  },
  {
   "en": "X Large",
   "ar": "كبير جدًا",
   "dim": "50 × 60",
   "fee": 11
  },
  {
   "en": "White bag",
   "ar": "الكيس الأبيض",
   "dim": "100 × 50",
   "fee": 17
  }
 ],
 "sizesNote": "Extra fees on shipment size, per shipment, before VAT.",
 "sizesNoteAr": "رسوم إضافية على حجم الشحنة، لكل شحنة قبل الضريبة.",
 "remote": {
  "fee": 4,
  "rows": [
   {
    "en": "Cairo",
    "ar": "القاهرة",
    "aEn": "El Marg, El Khosous, Ezbet El Nakhl, Shubra El Kheima, New Capital, Badr City, Mostakbal City, El Shorouk, El Obour, El Salam, El Khanka",
    "aAr": "المرج، الخصوص، عزبة النخل، شبرا الخيمة، العاصمة الإدارية الجديدة، مدينة بدر، مدينة المستقبل، الشروق، العبور، السلام، الخانكة"
   },
   {
    "en": "Giza",
    "ar": "الجيزة",
    "aEn": "El Saf, El Ayat, El Badrashein, El Hawamdeya, Atfih, El Warraq, Awsim, El Baragil, Beshtil, El Manashi, Bortos, Saqil, El Rahawi, El Galatma, Kerdasa",
    "aAr": "الصف، العياط، البدرشين، الحوامدية، أطفيح، الوراق، أوسيم، البراجيل، بشتيل، المناشي، برطس، سقيل، الرهاوي، الجلاتمة، كرداسة"
   }
  ]
 },
 "cod": [
  {
   "en": "COD amount above EGP 3,000",
   "ar": "مبلغ التحصيل أكثر من 3,000 جنيه",
   "fEn": "1% of the amount above EGP 3,000",
   "fAr": "1% من المبالغ التي تزيد عن 3,000 جنيه"
  },
  {
   "en": "Next day COD (daily transfer), if required",
   "ar": "التحصيل في اليوم التالي (تحويل يومي) عند الطلب",
   "fEn": "1% of COD, minimum EGP 10 per order",
   "fAr": "1% من مبلغ التحصيل، بحد أدنى 10 جنيه لكل شحنة"
  }
 ],
 "extras": [
  {
   "en": "Allow to open",
   "ar": "السماح بفتح الشحنة",
   "price": 7,
   "uEn": "per order",
   "uAr": "لكل شحنة",
   "zEn": "All zones",
   "zAr": "جميع المناطق",
   "nEn": "Your customers can open and check the parcel before they accept it.",
   "nAr": "يمكن لعملائكم فتح الشحنة وفحصها قبل استلامها."
  },
  {
   "en": "Flex Ship",
   "ar": "فليكس شيب",
   "price": 20,
   "uEn": "per order",
   "uAr": "لكل شحنة",
   "zEn": "All zones",
   "zAr": "جميع المناطق",
   "nEn": "Shipping fees are collected from your customer if they refuse the delivery.",
   "nAr": "يتم تحصيل مصاريف الشحن من عميلكم في حالة رفض الاستلام."
  },
  {
   "en": "Packaging materials delivery",
   "ar": "توصيل مواد التغليف",
   "price": 60,
   "uEn": "per delivery",
   "uAr": "لكل توصيلة",
   "zEn": "All zones",
   "zAr": "جميع المناطق",
   "nEn": "",
   "nAr": ""
  }
 ],
 "insurance": {
  "title": "Insure your shipments against damage, with compensation up to EGP 25,000",
  "titleAr": "التأمين على الشحنات ضد التلف، بتعويض يصل إلى 25,000 جنيه",
  "rows": [
   {
    "en": "Safe plan",
    "ar": "باقة أمان",
    "pct": "0.5%",
    "min": 5,
    "max": 20,
    "cEn": "Damage",
    "cAr": "تلف",
    "comp": 15000
   },
   {
    "en": "Safe Plus plan",
    "ar": "باقة أمان بلس",
    "pct": "1%",
    "min": 10,
    "max": 50,
    "cEn": "Damage",
    "cAr": "تلف",
    "comp": 25000
   }
  ],
  "note": "Insurance terms and conditions apply.",
  "noteAr": "تطبق الشروط والأحكام الخاصة بالتأمين."
 },
 "terms": [
  {
   "en": "The attached prices are in Egyptian pounds and do not include {{vat}}% VAT.",
   "ar": "الأسعار المرفقة بالجنيه المصري غير شاملة ضريبة القيمة المضافة {{vat}}%."
  },
  {
   "en": "Any additional packaging materials are charged outside these prices. Your account manager can confirm the cost.",
   "ar": "أي مواد تغليف إضافية تكون بتكلفة خارج هذه الأسعار، ويمكن معرفتها عن طريق مدير الحساب الخاص بكم."
  },
  {
   "en": "These prices cover the first {{firstKg}} kg of a single shipment. Above {{firstKg}} kg, each additional 1 kg is charged at the additional kilogram rate.",
   "ar": "تشمل هذه الأسعار أول {{firstKg}} كيلوجرام من الشحنة الواحدة، وبعد أول {{firstKg}} كيلوجرام يتم احتساب كل كيلوجرام إضافي بسعر الكيلوجرام الإضافي."
  },
  {
   "en": "The collection value of a single shipment must not exceed EGP {{codMax}}.",
   "ar": "من غير المسموح أن تتخطى قيمة التحصيل للشحنة الواحدة {{codMax}} جنيه مصري."
  },
  {
   "en": "Shiply's liability for lost shipments is limited to a maximum of EGP {{lostCap}} per shipment.",
   "ar": "تقتصر مسؤولية شيبلي على تعويض حالة الفقد بحد أقصى {{lostCap}} جنيه لكل شحنة."
  },
  {
   "en": "Delivery attempts: {{attempts}} attempts per shipment.",
   "ar": "عدد محاولات التسليم: {{attempts}} محاولات لكل شحنة."
  },
  {
   "en": "Chargeable weight: the higher of the gross weight or the volumetric weight (length × width × height in cm ÷ {{volDivisor}}).",
   "ar": "الوزن المحتسب: القيمة الأعلى بين الوزن الإجمالي للشحنة أو الوزن الحجمي (الطول × العرض × الارتفاع بالسنتيمتر ÷ {{volDivisor}})."
  },
  {
   "en": "Shipments to remote areas in Cairo and Giza are charged the Cairo & Giza price plus the drop off zone fee.",
   "ar": "يتم احتساب الشحنات إلى المناطق البعيدة في القاهرة والجيزة بسعر القاهرة والجيزة مضافًا إليه رسوم منطقة التسليم."
  },
  {
   "en": "Collected amounts are transferred to you {{cycle}}, with a statement of account.",
   "ar": "يتم تحويل المبالغ المحصلة لكم {{cycle}} مع كشف حساب."
  },
  {
   "en": "Annual price increase: every January, rates are subject to an annual increase of {{increase}}% or the annual CPI inflation rate declared by the CBE, whichever is higher.",
   "ar": "الزيادة السنوية: في شهر يناير من كل عام تخضع الأسعار لزيادة سنوية بنسبة {{increase}}% أو بنسبة التضخم السنوي المعلن من البنك المركزي المصري، أيهما أعلى."
  }
 ],
 "closing": {
  "title": "Thank you",
  "titleAr": "شكرًا لكم",
  "msg": "Let's move smarter and ship faster, together.",
  "msgAr": "لنتحرك بذكاء ونشحن أسرع، معًا.",
  "name": "Account Manager",
  "role": "Shiply Sales",
  "phone": "+20 1X XXXX XXXX",
  "email": "sales@shiply.com",
  "web": ""
 }
}
JSON;
