<?php
// The 53 policy drafts from docs/Shiply_Company_Policies.docx (15 December 2026), one per policy spot (S02 to S54).
// Policy 1 is the Work rules text and is written from Settings, so it is not here. Made by a script from the Word file; edit the
// policies in the system, not here. Loaded once into empty placeholders as drafts (see ensurePolicyDocDrafts in hub.php).
declare(strict_types=1);

function policyDocDrafts(): array {
  return [
    'S02' => ['title' => 'Personal data protection', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To protect the personal data of employees and of the people Shiply delivers to, and to meet the Personal Data Protection Law No. 151 of 2020 and its executive regulations.</p><h3>What it covers</h3><ul><li>Employee and consignee data: what is collected, who may see it, and why.</li><li>Consent, records, retention, security and breach response, as the data law and its regulations require.</li><li>A named data protection officer, which the data law requires.</li><li>Confidentiality duties for every person who handles data.</li><li>The research notes that the one year compliance window, counted from the November 2025 regulations, closes around now. This makes it the most time sensitive policy after policy 1.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now (legally urgent)
Proposed owner: The data protection officer (to be named), with HR and admin

Built in People of Shiply:
• A short draft policy "Confidentiality and data" is in the system: merchant, customer and pricing data is confidential; no copying company data to personal devices; any leak is a serious violation.
• Leaking data is one of the 7 gross misconduct items in policy 1.
• Managers cannot see an employee\'s bank account, disability or emergency contact.
• The attendance policy says location and selfie data is used only to prove attendance and is seen only by the line manager and HR.
• An audit log records every important action.

Decisions the CEO must make:
• The CEO: Name the data protection officer.
• The CEO: Answer the interview questions for this policy. It is next in the CEO interview and has not started.

Checks for the lawyer or the accountant:
• The lawyer: The exact compliance deadline, and what registration or licence the data regulator requires from Shiply, if any.
• The lawyer: The consent wording for employees, applicants and consignees.

Not written or built yet:
• Admin (systems and premises): National ID and bank account are not encrypted in the database yet.
• Admin (systems and premises): There is no record of who looked at salaries.
• The sales manager: The public join page has no consent checkbox.
• HR: The full policy: what data is collected, why, who sees it, how long it is kept, and the rights of the person.'],
    'S03' => ['title' => 'Working hours, breaks and overtime', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To tell every employee their working days, hours and breaks, and how extra hours are asked for and paid.</p><h3>What it covers</h3><ul><li>The research summary of Labour Law No. 14 of 2025: 8 hours a day or 48 a week, and a 30 minute break every 6 hours. The lawyer must confirm the exact figures.</li><li>How overtime is asked for and paid.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now (legally urgent)
Proposed owner: HR

Built in People of Shiply:
• Work patterns in the Work rules policy: operations on the ground have Friday off; office staff have Friday and Saturday off; flexible hours for sales are 40 hours a week (8 hours times 5 days) with no fixed start.
• Account managers are on call on Saturday for emergencies only. It is not a working day and not paid.
• Overtime needs the line manager\'s approval before it is worked. It is paid at 1.35 times the hourly rate by day and 1.7 times by night.

Decisions the CEO must make:
• The CEO: Answer the interview questions for this policy. It is one of the urgent next three and has not started.
• The CEO: Extra pay for working on a public holiday or a rest day.

Checks for the lawyer or the accountant:
• The lawyer: The overtime rates, the 48 hour week for ground staff, and whether unpaid Saturday on call duty is acceptable.

Not written or built yet:
• HR: The break rule is not in the Work rules policy yet.
• Admin (systems and premises): Night shifts that cross midnight and extra pay for holiday work are not built.'],
    'S04' => ['title' => 'Leave', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To tell every employee which leave they are entitled to, how to ask for it and who approves it.</p><h3>What it covers</h3><ul><li>Annual, sick, maternity, pilgrimage, exam, bereavement and unpaid leave, and how to request each.</li><li>The research summary of the new law gives maternity leave as 120 days.</li><li>Annual leave days under the new law are reported differently across summaries (15, 21 or 30 days depending on service and age). The lawyer must confirm the exact figures.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now (legally urgent)
Proposed owner: HR

Built in People of Shiply:
• Annual leave: 21 working days a year once probation is over, asked at least 5 days ahead.
• A draft floor of 30 days after 10 years of service or age 50, and 45 days for people with disabilities, waiting for the lawyer to confirm.
• Casual leave: 7 days a year, at most 2 at a time, taken from annual leave.
• Approval by the line manager then HR, or by the CEO alone.
• Checks for overlapping leave, dates too old or too far, and limits per type: marriage 3, bereavement 3, Hajj 30, childbirth 90, exams 10.
• Approved leave that has not started can be cancelled; the manager and HR are told.

Decisions the CEO must make:
• The CEO: Sick leave days and pay.
• The CEO: The maximum days for unpaid leave and for emergency leave.
• The CEO: Maternity leave. Note that the system limit for childbirth is 90 days while the research gives 120 days under the new law.

Checks for the lawyer or the accountant:
• The lawyer: Every leave figure against Labour Law No. 14 of 2025, including maternity and the annual leave days by service and age.

Not written or built yet:
• HR: Sick leave needs a certificate, but requests cannot carry attachments yet.
• HR: Year end carry forward, expiry, proration for people who join mid year, and leave that crosses New Year.'],
    'S05' => ['title' => 'Employment contract and probation', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To set the contract types Shiply uses, the probation period, and what is reviewed before a person is confirmed.</p><h3>What it covers</h3><ul><li>Contract types and the probation period.</li><li>The research summary of the new law: probation of at most 3 months, and only once with the same employer. The lawyer must confirm.</li><li>What is reviewed before confirmation.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now (legally urgent)
Proposed owner: HR, with the lawyer

Built in People of Shiply:
• Contracts and letters are generated in the system, printed, signed, uploaded and verified by someone else.
• Contract changes and final settlements need the CEO.
• Probation is set to 3 months for each new employee.

Decisions the CEO must make:
• The CEO: Answer the interview questions for this policy. It is one of the urgent next three and has not started.
• The CEO: The company legal form: the English text says S.A.E. and the Arabic text says ش.م.م. Only one can be right.

Checks for the lawyer or the accountant:
• The lawyer: Every contract and letter template: contract term, notice, non compete and an English version.

Not written or built yet:
• Admin (systems and premises): A template editor in the system, so the lawyer\'s wording can be put in.
• Admin (systems and premises): Contract end date and renewal reminders.'],
    'S06' => ['title' => 'Attendance and punctuality', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To explain how people check in and out, what counts as late, and what happens with absence without notice.</p><h3>What it covers</h3><ul><li>Check in rules, lateness, and absence without notice.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now
Proposed owner: HR

Built in People of Shiply:
• A short draft policy "Attendance and punctuality" is in the system.
• Check in from the app with a selfie and the site location; field staff can check in anywhere.
• Lateness and no show rules come from policy 1.
• Days before go live and before the rules were published never count.
• A missed check out needs a correction request approved by the line manager.

Decisions the CEO must make:
• The CEO: Confirm the full list of Egypt public holidays for the year. Only 4 are entered today.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The draft attendance policy still says each late arrival costs a flat 2%. It must be updated to the lateness tiers in policy 1.
• Admin (systems and premises): Office staff who leave the site cannot check out; check out from anywhere, flagged, is needed.
• Admin (systems and premises): The selfie can be faked with any image; a camera only capture and a liveness check are needed.
• Admin (systems and premises): Check in without signal (an offline queue).'],
    'S07' => ['title' => 'Pay, deductions, social insurance and tax', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To tell every employee when they are paid, what can be deducted, what their payslip shows, and how insurance and income tax are handled.</p><h3>What it covers</h3><ul><li>Pay day, what can be deducted, payslips, and social insurance and income tax registration.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now
Proposed owner: Finance

Built in People of Shiply:
• Payroll run: finance prepares, the CEO approves, payslips are released when paid.
• The bank file is made only after approval and only when every person has a bank account.
• Pay never goes below zero; the rest is carried to next month.
• My month shows each person everything that decides their pay.
• Social insurance and tax start after probation, by the CEO\'s choice.

Decisions the CEO must make:
• The CEO: Whether social insurance starts after probation or from day one. The law expects insurance from day one.
• The CEO: Which bank Shiply uses, so the salary file matches its format.

Checks for the lawyer or the accountant:
• The lawyer: Insurance from day one versus after probation.
• The accountant: Income tax brackets above 600,000 a year, year to date withholding, and the Martyrs\' Fund.
• The accountant: The insurance limits are 2025 figures; add the minimum insurable wage and a monthly insurance export.
• The accountant: Every rate in the payroll settings (insurance shares, tax brackets, exemption).

Not written or built yet:
• Finance: A loans and advances ledger linked to payroll and the final settlement.
• Finance: Items approved after a month is run (late overtime, expenses) paid next month.
• HR: The written pay policy itself: pay day, payslip, allowed deductions.'],
    'S08' => ['title' => 'Resignation, termination and notice', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To make leaving Shiply clear and fair for both sides: notice, final settlement and the end of service certificate.</p><h3>What it covers</h3><ul><li>Notice periods, final settlement, and the end of service certificate.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Now
Proposed owner: HR

Built in People of Shiply:
• Final settlement documents need the CEO.
• An offboarding checklist exists, and access ends on the last working day.
• The abandonment rule in policy 1 leads to termination after a written notice.

Decisions the CEO must make:
• The CEO: Notice periods per level, and whether notice can be paid instead of worked.

Checks for the lawyer or the accountant:
• The lawyer: Notice periods and end of service rights under Labour Law No. 14 of 2025.

Not written or built yet:
• Finance: An end of service settlement calculator (unused leave, notice pay, advances, pro rata amounts).
• HR: The policy text.'],
    'S09' => ['title' => 'Remote, hybrid and flexible work', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To say who can work from home, how their attendance is counted, and what equipment they use.</p><h3>What it covers</h3><ul><li>Who can work from home, how attendance is counted, and equipment. The research notes that remote, part time and flexible work are recognised in the new law.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: HR

Built in People of Shiply:
• A work from home request, approved by the line manager.
• Flexible hours for sales: 40 hours a week with no fixed start time.

Decisions the CEO must make:
• The CEO: Which roles may work from home, and how many days.

Checks for the lawyer or the accountant:
• The lawyer: What the new law requires for remote and flexible work.

Not written or built yet:
• HR: The policy text.'],
    'S10' => ['title' => 'Code of conduct', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To write down the do&#x27;s and don&#x27;ts every employee signs: honesty, respect, safety, and the right use of company time and property.</p><h3>What it covers</h3><ul><li>The do&#x27;s and don&#x27;ts every employee signs: honesty, respect, safety, using company time and property.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Now
Proposed owner: HR

Built in People of Shiply:
• The 7 gross misconduct items in policy 1 already cover the most serious behaviour.

Decisions the CEO must make:
• The CEO: The values and rules Shiply wants in the code.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S11' => ['title' => 'Anti harassment and respect at work', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To make clear that harassment and bullying are not accepted, how to report them, and that the person reporting is protected.</p><h3>What it covers</h3><ul><li>What counts as harassment or bullying, how to report it, and protection for the person reporting.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Now
Proposed owner: HR

Built in People of Shiply:
• Violence, threats or harassment is a gross misconduct item in policy 1.

Decisions the CEO must make:
• The CEO: Who receives harassment reports outside the normal reporting line.

Checks for the lawyer or the accountant:
• The lawyer: Any legal duties on harassment at work.

Not written or built yet:
• HR: The policy text and a confidential way to report.'],
    'S12' => ['title' => 'Equal opportunity', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To make sure hiring, pay and promotion are decided on merit only.</p><h3>What it covers</h3><ul><li>Hiring, pay and promotion decided on merit only.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: HR

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S13' => ['title' => 'Conflict of interest', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To make people declare anything that could pull them away from Shiply&#x27;s interest.</p><h3>What it covers</h3><ul><li>Declaring side work, family in suppliers or clients, and ownership in competitors.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: HR

Built in People of Shiply:
• Working for a competitor or taking clients to one is a gross misconduct item in policy 1.

Decisions the CEO must make:
• The CEO: Whether side work is allowed, and with whose approval.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text and a yearly declaration form.'],
    'S14' => ['title' => 'Gifts, hospitality and anti bribery', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To protect Shiply and its people from bribery and from gifts that could buy influence.</p><h3>What it covers</h3><ul><li>What gifts may be accepted, a value limit, a gifts register, and zero tolerance for bribes.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: Finance

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
• The CEO: The gift value limit.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Finance: The gifts register.
• HR: The policy text.'],
    'S15' => ['title' => 'Whistleblowing and no retaliation', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To give everyone a confidential way to report fraud or misconduct, and to protect the person who reports.</p><h3>What it covers</h3><ul><li>A confidential channel to report fraud or misconduct, and protection for the reporter.</li><li>The research &quot;who to ask for what&quot; directory sends harassment, fraud and safety risks to a confidential whistleblowing channel, through a form outside the reporting line.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Next 90 days
Proposed owner: CEO

Built in People of Shiply:
• Built on 15 December 2026: the Speak up page in every employee\'s menu. A person raises a concern with their name or without it. An anonymous report keeps no name, code, IP address or time of day, and the reporter follows up with a reference and a private key. Reports reach the CEO; HR too only if the CEO allows it and the reporter did not choose "CEO only". The CEO replies, tracks status and closes each report with a written outcome.

Decisions the CEO must make:
• The CEO: Who receives whistleblowing reports outside the normal reporting line.

Checks for the lawyer or the accountant:
• The lawyer: How reports and the reporter\'s identity must be protected.

Not written or built yet:
• HR: The policy text.'],
    'S16' => ['title' => 'Grievance', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To give every employee a clear way to raise a complaint about their work, and a time by which they get an answer.</p><h3>What it covers</h3><ul><li>How an employee raises a complaint about work, and the time to answer.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: HR

Built in People of Shiply:
• Appeals exist only for disciplinary cases (policy 1). There is no general grievance request yet.

Decisions the CEO must make:
• The CEO: The time to answer a grievance.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Admin (systems and premises): A grievance request type.
• HR: The policy text.'],
    'S17' => ['title' => 'Dress code', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To set how people dress in the office and when meeting clients.</p><h3>What it covers</h3><ul><li>Office and client meeting appearance.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: HR

Built in People of Shiply:
• The hub and field safety draft requires safety shoes and a high visibility vest in the hub.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S18' => ['title' => 'Social media and speaking for Shiply', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To make clear who may speak for Shiply and what staff must not share.</p><h3>What it covers</h3><ul><li>Who may speak to the press or post for the company; what staff must not share.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: CEO, with marketing

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
• The CEO: Who may speak for Shiply.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S19' => ['title' => 'Relationships at work', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To avoid unfairness when one person reports to someone they are close to.</p><h3>What it covers</h3><ul><li>Declaring relationships where one person reports to the other.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: HR

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S20' => ['title' => 'Authority matrix', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To say who approves what, and up to which amount, so decisions are fast and safe.</p><h3>What it covers</h3><ul><li>Who approves what and up to which amount: hiring, pay, discounts, spending and contracts.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now
Proposed owner: CEO, with finance

Built in People of Shiply:
• Approval chains in Settings: leave by the line manager then HR; overtime, corrections, work from home and early leave by the line manager; advances by HR then the CEO; letters by HR; expenses by the line manager then finance; probation by the line manager, HR and the CEO; deals by the sales manager; payroll by the CEO.
• Four eyes rules: nobody approves their own documents, deals, KPI numbers, targets or pay plan.
• A Roles and access page where the CEO switches powers on or off per role.

Decisions the CEO must make:
• The CEO: The spending and discount limits for each level.
• The CEO: Who approves hiring and contracts.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Admin (systems and premises): Reminders and escalation for approvals left waiting, and delegation while an approver is on leave.
• HR: The written matrix, as one page everyone can read.'],
    'S21' => ['title' => 'Cash handling and cash on delivery', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To protect cash on delivery money from the moment it is collected until it is in the bank. This is one of Shiply&#x27;s own biggest risks.</p><h3>What it covers</h3><ul><li>Counting, custody, daily deposit, shortages, two person checks, and who carries liability.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Now
Proposed owner: Finance, with operations

Built in People of Shiply:
• The shortage rules are decided in policy 1: the first shortage is repaid; a second within 12 months is repaid and ends employment.
• Shortages are entered as cases with a file upload.
• Theft of cash on delivery money is a gross misconduct item.

Decisions the CEO must make:
• The CEO: The counting, handover and daily deposit steps, and where two person checks are needed.

Checks for the lawyer or the accountant:
• The lawyer: How a shortage may be recovered from pay.

Not written or built yet:
• Finance: The policy text and the daily reconciliation steps.'],
    'S22' => ['title' => 'Expenses, advances and petty cash', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To say what can be claimed, with which receipts, up to which limit, and how advances are repaid.</p><h3>What it covers</h3><ul><li>What can be claimed, receipts, limits, and how advances are repaid.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: Finance

Built in People of Shiply:
• Expense requests (line manager then finance) and advance requests (HR then the CEO). An advance is up to one month\'s pay, one open at a time.

Decisions the CEO must make:
• The CEO: Expense limits and what can be claimed.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Admin (systems and premises): Requests cannot carry receipts yet.
• Finance: A loans and advances ledger and the policy text.'],
    'S23' => ['title' => 'Procurement and vendors', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To make purchases fair and cost effective.</p><h3>What it covers</h3><ul><li>Quotes needed above a value, vendor approval, and no splitting purchases.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: Finance

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
• The CEO: The value above which quotes are needed.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Finance: The policy text.'],
    'S24' => ['title' => 'Sales pricing, discounts and client contracts', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To keep one company standard for prices and contract terms, and to control who can give a discount.</p><h3>What it covers</h3><ul><li>The company standard, discount limits, and who approves changes.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now
Proposed owner: Sales manager

Built in People of Shiply:
• The offer and contract builder, inside the system and as a public tool. The offer and the contract share the same terms.
• Any price outside the standard needs the sales manager. A salesperson cannot confirm their own deal.

Decisions the CEO must make:
• The CEO: Discount limits for each level.

Checks for the lawyer or the accountant:
• The lawyer: The client contract.

Not written or built yet:
• The sales manager: The standard price card file is public today; it should be behind sign in.
• The sales manager: The policy text.'],
    'S25' => ['title' => 'Sales commission plan', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To make it clear how commission is earned, paid and taken back.</p><h3>What it covers</h3><ul><li>How commission is earned, paid and clawed back when a client does not pay.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Next 90 days
Proposed owner: Sales manager, with finance

Built in People of Shiply:
• Each person has their own plan. Sales: 5% of a merchant\'s revenue for its first 2 shipping months (3 for a team lead and the head of sales), then 0.5% for as long as they look after it.
• Account managers: 2% for the first 2 months, with no portfolio part.
• Commission is paid whatever the KPIs. It is worked out from the monthly merchant upload.
• A short draft policy "Sales commission and merchant care" is in the system for sales and account managers.

Decisions the CEO must make:
• The CEO: The clawback rule when a merchant leaves or does not pay.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Finance: Commission clawback is not built.
• The sales manager: The full policy text.'],
    'S26' => ['title' => 'Company assets', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To track laptops, phones, SIM cards and cars, and to say who pays when something is lost.</p><h3>What it covers</h3><ul><li>Laptops, phones, SIM cards and cars: issue, care, loss and return.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: Admin

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
• The CEO: Who pays for a lost or damaged asset.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Admin (systems and premises): An asset and custody register.
• Admin (systems and premises): The policy text.'],
    'S27' => ['title' => 'Travel and transport allowance', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To set what Shiply pays for work trips and travel between sites.</p><h3>What it covers</h3><ul><li>Work trips, per diem, and transport between sites.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: Finance

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
• The CEO: The per diem and transport amounts.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Finance: The policy text.'],
    'S28' => ['title' => 'Acceptable use of systems', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To set how company email, devices and software may be used.</p><h3>What it covers</h3><ul><li>Company email, devices, software, and personal use limits.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: Admin

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Admin (systems and premises): The policy text.'],
    'S29' => ['title' => 'Passwords, accounts and access', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To keep every account personal and safe, and to remove access the day someone leaves.</p><h3>What it covers</h3><ul><li>One account per person, no sharing, two step login, and access removed on leaving.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: Admin

Built in People of Shiply:
• Sign in with an employee code, a first time activation code and the person\'s own password.
• A reset signs the person out everywhere; access ends on the last working day.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Admin (systems and premises): Two step sign in for the CEO, finance and HR.
• Admin (systems and premises): Password reset by the employee by SMS or email.
• Admin (systems and premises): Lockout per account with unlock (today one office IP can lock out a colleague).
• Admin (systems and premises): The policy text.'],
    'S30' => ['title' => 'Records retention', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To keep records as long as needed and delete them safely after that.</p><h3>What it covers</h3><ul><li>How long contracts, payroll, CVs and shipment data are kept, and how they are deleted.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: HR, with admin

Built in People of Shiply:
• Every version of every policy is kept as proof of what was agreed.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
• The lawyer: The legal keeping period for each kind of record.

Not written or built yet:
• HR: The policy text.'],
    'S31' => ['title' => 'Data breach and incident response', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To know exactly what to do, and who to tell, when data leaks or a system is attacked.</p><h3>What it covers</h3><ul><li>Who to tell, in what time, and how the regulator and the affected people are informed.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Now
Proposed owner: Admin, with the data protection officer

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
• The CEO: Name the data protection officer (shared with policy 2).

Checks for the lawyer or the accountant:
• The lawyer: The time limit and the way to notify the regulator and the affected people.

Not written or built yet:
• Admin (systems and premises): The policy text and a step by step response plan.'],
    'S32' => ['title' => 'Clean desk and documents', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To protect printed customer data in the office.</p><h3>What it covers</h3><ul><li>Printed customer data, locked drawers, and shredding.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: Admin

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Admin (systems and premises): The policy text.'],
    'S33' => ['title' => 'Health and safety', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To keep every workplace safe and to make sure accidents are reported and handled.</p><h3>What it covers</h3><ul><li>Safe workplace duties, reporting accidents, and first aid.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Next 90 days
Proposed owner: Operations, with HR

Built in People of Shiply:
• A short draft policy "Hub and field safety" is in the system for ground staff: safety shoes and a high visibility vest in the hub, no lifting heavy loads alone, report any accident to the hub manager the same day.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
• The lawyer: Legal health and safety duties for offices and hubs.

Not written or built yet:
• Operations: The full policy for offices and hubs, and first aid.'],
    'S34' => ['title' => 'Emergency and evacuation', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To make sure everyone knows what to do in a fire, a power cut or a medical emergency.</p><h3>What it covers</h3><ul><li>Fire, power and medical emergencies; assembly points; wardens.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: Admin

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
• The CEO: Name the wardens for each site.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Admin (systems and premises): The policy text and the plan for each site.'],
    'S35' => ['title' => 'Office access and visitors', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To control who enters Shiply sites and when.</p><h3>What it covers</h3><ul><li>Badges, the visitor log, and after hours access.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: Admin

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Admin (systems and premises): The policy text.'],
    'S36' => ['title' => 'Road safety for staff who drive for work', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To keep staff who drive for work safe and within the law.</p><h3>What it covers</h3><ul><li>Licences, seat belts, phones while driving, and fines.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: Operations

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
• The CEO: Who pays traffic fines.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Operations: The policy text.'],
    'S37' => ['title' => 'Job levels and salary bands', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To give everyone one clear level ladder, what each level means, and the pay range for each level.</p><h3>What it covers</h3><ul><li>The level ladder, what each level means, and the pay range per level.</li><li>The research proposed a 7 level ladder (L1 to L7). The system has since moved to grades G1 to G10.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now
Proposed owner: HR, with finance

Built in People of Shiply:
• Grades G1 to G10, department ladders, and job titles that fill the employee record.
• A Grades and ladders page.

Decisions the CEO must make:
• The CEO: The lower levels in operations, and the finance and HR ladders.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Finance: Set the pay band for each grade.
• HR: The policy text.'],
    'S38' => ['title' => 'Performance reviews and KPIs', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To review everyone fairly, on a regular cycle, with KPIs that feed the review.</p><h3>What it covers</h3><ul><li>The review cycle, the rating scale, and how KPIs feed the review.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Next 90 days
Proposed owner: HR

Built in People of Shiply:
• Everyone has their own KPIs, weights and bonus share, shown on My month with the exact calculation.
• Targets are entered by hand every month.

Decisions the CEO must make:
• The CEO: The review cycle and the rating scale.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: Performance reviews beyond KPIs are not built.
• HR: A default target per job, copied each month.
• HR: The policy text.'],
    'S39' => ['title' => 'Promotion and internal moves', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To say when someone can move up a level, who decides, and how internal jobs are posted.</p><h3>What it covers</h3><ul><li>When someone can move up a level, who decides, and internal job postings.</li><li>The research proposes a promotion of one level at a time.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: HR

Built in People of Shiply:
• My month shows each person the next step on their ladder.

Decisions the CEO must make:
• The CEO: Who approves a promotion and how often promotions are reviewed.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S40' => ['title' => 'Bonus and recognition', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To say who earns a bonus, how it is worked out, and how good work is recognised.</p><h3>What it covers</h3><ul><li>Who is eligible, how the bonus is calculated, and non cash recognition.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Later
Proposed owner: HR, with finance

Built in People of Shiply:
• Bonus equals the person\'s bonus share times basic salary times the KPI score. Below 80% there is no bonus. Each KPI counts up to 120%.

Decisions the CEO must make:
• The CEO: Non cash recognition.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S41' => ['title' => 'Training and learning', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To set the training each role needs and how Shiply supports learning.</p><h3>What it covers</h3><ul><li>Required training per role, the learning budget, and commitments for paid study.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: HR

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
• The CEO: The learning budget.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: Training records are not built.
• HR: The policy text.'],
    'S42' => ['title' => 'Recruitment and selection', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To hire the right people through a fair and approved process.</p><h3>What it covers</h3><ul><li>Approved headcount first, an interview panel, referrals, and background checks.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: HR

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
• The CEO: Who approves headcount.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: A recruitment pipeline is not built.
• HR: The policy text.'],
    'S43' => ['title' => 'Onboarding', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To make every new joiner&#x27;s first days and first 90 days clear and welcoming.</p><h3>What it covers</h3><ul><li>A day one checklist, a first 90 days plan, and a buddy.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Next 90 days
Proposed owner: HR

Built in People of Shiply:
• An onboarding checklist is built: each item has an owner and a due day.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The first 90 days plan and the buddy role.
• HR: The policy text.'],
    'S44' => ['title' => 'Probation review', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To review every new person fairly during probation and decide in time.</p><h3>What it covers</h3><ul><li>What the manager assesses at months 1, 2 and 3, and the decision.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now
Proposed owner: HR

Built in People of Shiply:
• The probation decision goes to the line manager, HR and the CEO.
• A probation confirmation document is generated and signed.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
• The lawyer: Probation rules (shared with policy 5).

Not written or built yet:
• HR: What is assessed at months 1, 2 and 3.
• HR: The policy text.'],
    'S45' => ['title' => 'Offboarding and exit', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To close every exit cleanly: assets back, access removed the same day, final pay settled.</p><h3>What it covers</h3><ul><li>Clearance, asset return, access removal the same day, final pay, and an exit interview.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now
Proposed owner: HR

Built in People of Shiply:
• An offboarding checklist is built.
• Access ends on the last working day.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Finance: An end of service settlement calculator.
• Admin (systems and premises): An asset and custody register, so returns can be checked.
• HR: The exit interview and the policy text.'],
    'S46' => ['title' => 'Org chart and reporting lines', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To show who reports to whom across every team.</p><h3>What it covers</h3><ul><li>Teams, managers, and who reports to whom.</li><li>The research proposes eight teams, each with a named head.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now
Proposed owner: CEO, with HR

Built in People of Shiply:
• Employee records, departments, line managers and an org chart.

Decisions the CEO must make:
• The CEO: Confirm the teams and name a head for each.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S47' => ['title' => 'Who to ask for what', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>One directory, so nobody has to guess who answers a question.</p><h3>What it covers</h3><ul><li>Leave, attendance correction, letters, contract copy: the People team (HR), through requests.</li><li>Salary, payslip, deduction, advance: finance, through requests.</li><li>Laptop, phone, SIM card, office access, system access: admin, through requests.</li><li>A client price below the standard: the sales manager, through offers and contracts approval.</li><li>Spending above your limit: your manager, then the authority matrix.</li><li>Harassment, fraud, a safety risk: the confidential whistleblowing channel.</li><li>A complaint about your own work situation: your manager, then the People team, through a grievance request.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now
Proposed owner: HR

Built in People of Shiply:
• The draft directory is in the research doc. Jump to search in the system finds any page or colleague.

Decisions the CEO must make:
• The CEO: Approve the directory.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Admin (systems and premises): Publish the directory inside People of Shiply. The Speak up channel now exists; the grievance request is not built yet.'],
    'S48' => ['title' => 'SOP standard', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To write every standard operating procedure the same way.</p><h3>What it covers</h3><ul><li>How every SOP is written: owner, steps, inputs, outputs, and review date.</li><li>The research suggests the first SOPs per team start with sales, finance and customer support.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Now
Proposed owner: HR, with every head of team

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The standard and the first SOPs.'],
    'S49' => ['title' => 'Document control', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To make sure every policy has a version, an approval, and a record of who accepted it.</p><h3>What it covers</h3><ul><li>Versions, approval and employee acceptance.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Drafted, waiting on a decision
When needed: Now
Proposed owner: HR

Built in People of Shiply:
• A policy library where each person reads and agrees; HR sees who agreed.
• Each person sees only the policies that apply to them.
• Every version\'s exact text is kept as proof of what was agreed.

Decisions the CEO must make:
• The CEO: Sign off the document control rules.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: A yearly review of every policy.
• HR: The policy text.'],
    'S50' => ['title' => 'Communication and meetings', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To agree which channel is used for what, how fast people answer, and how meetings run.</p><h3>What it covers</h3><ul><li>Which channel for what, response times, and meeting rules.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: CEO

Built in People of Shiply:
• In app notifications and Slack messages.

Decisions the CEO must make:
• The CEO: Channels and response times.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S51' => ['title' => 'Customer complaints and escalation', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To answer every client complaint on time and escalate the serious ones.</p><h3>What it covers</h3><ul><li>How a client complaint is logged, who answers, and in what time.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Next 90 days
Proposed owner: Customer support, with account management

Built in People of Shiply:
• Each signed merchant has a client page with activity and complaints, and a next step with a reminder.

Decisions the CEO must make:
• The CEO: Answer times and the escalation path.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S52' => ['title' => 'Brand and logo use', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To keep the Shiply brand consistent everywhere.</p><h3>What it covers</h3><ul><li>Templates, logo rules, and who approves external material.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: Marketing

Built in People of Shiply:
• The Shiply brand look is used in People of Shiply and the offer builder.

Decisions the CEO must make:
• The CEO: Who approves external material.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S53' => ['title' => 'Business continuity and crisis', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To keep Shiply running if an office, a hub or a key person is not available.</p><h3>What it covers</h3><ul><li>What happens if the office, a hub or a key person is unavailable.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: CEO

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
• The CEO: Backups for key people.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• HR: The policy text.'],
    'S54' => ['title' => 'Backups and system outage', 'body' => '<p><b>Draft from the Shiply policies document (15 December 2026). Not decided yet: this is the starting point to write the final text.</b></p><h3>Purpose</h3><p>To make sure data can be restored and work goes on during an outage.</p><h3>What it covers</h3><ul><li>The backup schedule, restore tests, and working by hand during an outage.</li></ul>', 'notes' => 'From the policies document (15 December 2026)
Status there: Not started
When needed: Later
Proposed owner: Admin

Built in People of Shiply:
Nothing is built for this policy yet.

Decisions the CEO must make:
Nothing open here.

Checks for the lawyer or the accountant:
Nothing open here.

Not written or built yet:
• Admin (systems and premises): A daily backup off the server and one test restore (not started).
• Admin (systems and premises): The policy text.'],
  ];
}
