# People of Shiply: end to end checklist

This is the single list of every part of the system and where it stands. It is part of the system design: nothing ships unless this file says so, and every change updates it in the same commit.

Last updated: 2026-12-16

## What the marks mean

* ✅ **Done and final**: built, tested end to end, and signed off by the CEO.
* 🟦 **Done, waiting for CEO review**: built and tested; the CEO has not signed it off yet.
* 🟨 **Needs edits**: works, but something known is missing or wrong (written next to it).
* ⏳ **Waiting on a decision**: cannot be finished until someone answers (who is named).
* ⬜ **Not started**.

Nothing moves to ✅ without the CEO saying so. Something is never marked done when only part of it is built.

## 1. Foundation and access

* 🟦 Sign in with employee code, first time activation code, own password.
* 🟦 Roles and permissions (employee, HR, finance, sales, sales manager, account manager, admin, lawyer, CEO).
* 🟨 Lawyer role (Lawyer, المحامي): can be an outside person with no pay, attendance or joining papers, left out of headcount, payroll, reports, the org chart and policy agreement counts. Two step sign in from the first sign in, whatever the two step setting says. Reads every policy (drafts and reviews too), every contract with its files and the template library, and comments on policy drafts, templates and contracts; cannot publish, approve, sign, issue, upload or see pay, payroll, attendance, discipline, the CRM or Speak up (the server allows the lawyer only a fixed list of actions). Every contract, file and policy the lawyer opens is in the audit log. The CEO adds or removes the lawyer from the Roles page and the role shows in the Roles matrix as a fixed column. Demo lawyer S-011 in the demo only. Needs: the CEO to confirm the name and whether the lawyer is inside or outside the company.
* 🟦 Four eyes rules: nobody approves their own documents, deals, KPI numbers, targets or pay plan.
* 🟦 Only the CEO changes a CEO account, resets HR, finance or admin access, or gives those powers.
* 🟦 Insider attacks closed (red team, 2026-12-15): nobody offboards the CEO or themselves, and HR, finance or admin are offboarded by the CEO only; a second CEO can never be created once one has existed; a working account's new activation code goes to the person on Slack or only the CEO sees it; salary changes after hiring are CEO only; approval chains are CEO only and payroll is always signed by the CEO; nobody adjusts their own pay line, gives themselves a client or merchant, verifies a paper they issued or uploaded, or cancels a warning they issued or received; HR cannot warn the CEO, finance or admin; IT admin no longer verifies deals, sees every lead or uploads KPI and merchant numbers; managers see KPI scores but not salaries. Proved by the security test (each attack now refused).
* 🟦 The CEO is told when someone else adds a person, or changes a pay plan, line manager, schedule, attendance tracking, carried leave, shift, job or grade; the old owner and the CEO are told when a client is moved.
* 🟦 Payroll approval lists every manual adjustment for the CEO, and the bank account is frozen when the run is sent, so a later edit cannot redirect a salary.
* 🟦 A sales manager's own off standard deal goes to the CEO.
* 🟦 Text from the database can no longer run as code in the browser (dates, client logos, document bodies cleaned more strictly).
* 🟦 Server files: the sample config only seeds demo people on a developer's laptop; docs, data, tests, markdown, Word files and database files are never served (Apache). On nginx the data folder must sit outside the web root.
* 🟦 Hidden discounts closed: the approval check compares the whole deal with the standard except the client's own details, contract number and dates, so notes, contract options and slides need approval too. The approver sees a list of every change.
* 🟦 Only the sales manager adds a duplicate lead on purpose; anyone else is refused and the sales manager is told. The duplicate message shows the lead number only to someone who can open that lead.
* 🟨 HR can still create a new paid person alone (the CEO is now told); a CEO approval before the first payroll is waiting on a CEO decision.
* 🟦 A reset signs the person out everywhere; access ends on the last working day.
* 🟦 Refuses to start on a real server without its own config.php.
* 🟦 Roles and access page: what each of the 8 roles can see and do, who holds each role, the fixed safety rules. The CEO switches powers on or off per role (CEO powers can be added, never removed; payroll stays finance then CEO). HR changes a person's role there; HR, finance, admin and CEO roles only by the CEO. Every change is in the audit log.
* 🟦 Extra access for one person: on the Roles page the CEO can give one person a power on top of their role (for example a finance team member who only enters KPI numbers), without changing their role. CEO only, never to themselves, never payroll preparation; the person is told and it is in the audit log. Tested.
* 🟦 A page outside a person's work opens a kind "not part of your work" note instead of the page (tested as all 10 demo employees).
* 🟦 Forgot password: a one time code by Slack (30 minutes, single use, limited per hour); without Slack the screen says to ask HR for a new activation code.
* 🟦 Two step sign in with an authenticator app (QR code on screen, 10 backup codes, each code works once). The CEO picks the roles in Settings (CEO, finance and HR by default); each person is asked to set it up at next sign in. The CEO resets a lost phone; HR resets others.
* 🟦 Login lockout per account: 5 wrong tries lock that account for 15 minutes from any IP, the person and HR are told, HR or the CEO unlocks from the person's page; 30 wrong tries an hour from one IP block that IP. New passwords need 8 characters and cannot be a common one or contain the employee code. Activation codes expire after 7 days with a kind message.
* 🟦 Second red team (2026-12-16) on the new parts: proved and closed eight attacks. Two step sign in could be skipped with the password alone by setting up a new authenticator between the password and the second step (now refused once two step is on). HR could publish the Work rules, and so the penalties regulation, through hide and show (now the publish right only, and the start date is kept). An anonymous Speak up report showed in the inbox the second it was sent, which with the audit log could point to the sender (now anonymous reports and replies wait for the daily digest). Phone alert subscriptions could make the server call its own network (now only the real push services of Chrome, Firefox, Safari and Edge). A check in sent "without signal" while the person was using the app is flagged online meanwhile. Finance could turn on the commission clawback through the commission settings (CEO only again). HR could renew the CEO's contract and issue the CEO's final settlement (CEO only). The company pulse sent pipeline numbers to finance, admin and HR (now the CEO and the sales manager only). Proved by the red team test, 39 checks.
* 🟨 Open security points for the CEO: someone with the password of a person who has not set up two step yet can set it up for them (suggest telling the person and HR when two step is turned on); HR can unlock any account, the CEO's too; the bulk import preview keeps rows with national IDs in the server session for 30 minutes.
* 🟦 Security headers on every response: Content Security Policy, no framing, referrer and permissions policy, HSTS on HTTPS. No inline scripts or inline click handlers left.
* 🟦 National ID and bank account encrypted in the database with the key in config.php; only finance, HR and the CEO see a full bank account, the person sees the last 4 digits.
* 🟦 Dates on screens use the phone's local date, not UTC.
* 🟦 Month arithmetic stops at the month end (hired 30 November: probation ends 28 February).

## 2. Look, language and tone

* 🟦 Shiply brand: Shiply blue, navy and lime, the real one piece wordmark, icons, phone bottom bar.
* 🟦 English is the default; Arabic is one tap away and remembered per person.
* 🟦 Modern clean look (Slack spirit): Inter font, compact navy side menu, greeting and today card on home, request tiles, icon stats, phone bottom bar. Tested in English, Arabic, desktop and phone.
* 🟦 Jump to search (Ctrl K or the search box): finds any page or colleague.
* 🟨 Warm family tone: every new screen and every notice, email and toast written in this pass is warm and hyphen free in both languages, and names show in the reader's language. Role walk (2026-12-16): names in history lines (who approved, who issued a warning, who decided a case, audit, CRM activity) now follow the reader's language; case titles, document names and announcements show in the reader's language; role descriptions on the Roles page have Arabic; months read "November 2026" in notices and on the payroll pages. Still missing: job titles stay as typed in English (each person has one free text title; an Arabic title per person needs a field), owner notes on the policy placeholders are English only, and a word by word read of the older screens by a native Arabic reader.
* 🟦 "My month" is now "My work" (شغلي) everywhere: menu, pages, work rules text and help lines. The work rules policy text changes too, so publishing it makes a new version people agree to again.
* 🟦 Announcements are written in English and Arabic (two boxes; one is enough), each reader sees their own, and the notice to everyone carries the first lines.
* 🟦 Every notice is stored in English and Arabic and each person receives it in their own language: in app, Slack, email and phone alerts (including the HR reminders for contracts, reviews, training and hiring). Policy library notices are left to the policy library work running in parallel.
* 🟦 Phone polish: the page title shows in the top bar on phones, the bottom bar holds the 4 pages each role uses most (CEO: home, approvals, people, reports; HR: home, approvals, people, company attendance; finance: home, payroll, approvals, own attendance; sales: home, own attendance, CRM, my work), toasts clear when the page changes, the probation decision is two clear buttons, and the policy reader has a "Next policy to read" button. Walked as every role at 390 by 844 in English and Arabic with no sideways scroll.
* 🟦 Home "For you to do": one list with due date and link for approvals, case replies and appeals with their deadline, policies to agree, documents to sign, missing papers, onboarding and offboarding tasks, reviews, custody to acknowledge, warnings and phone alerts off, sorted overdue first. Papers still to upload are one line ("Upload your papers: 8 still missing") instead of one line each; on a phone the due date sits under the title.
* 🟦 CEO quiet mornings (role walk): the CEO is no longer told about each person not checked in (Home and company attendance show it), nor about every paper uploaded (HR checks papers; the CEO only for HR's own papers or when there is no HR), nor about a policy they just published themselves. The payroll approval card in Approvals says "Check what changed before you approve" and opens the comparison screen.
* 🟦 CEO home: no check in card for people who are not tracked; company pulse tiles (headcount, present, late, on leave, approvals waiting and the oldest, open cases, people with missing papers, contracts ending, payroll status, pipeline and expected revenue, phone alerts adoption, flagged check ins), each opening its page.

## 3. People and structure

* 🟦 Employee records, departments, line managers, org chart.
* 🟦 Grades G1 to G10, department ladders, job titles that fill the record.
* 🟦 Work patterns: ground, office, flex, on call Saturday for account managers.
* 🟦 "Checks in with the app" switch per person (off for the CEO).
* 🟦 Onboarding and offboarding checklists.
* 🟦 Bulk import of people from CSV or Excel (xlsx): template to download, preview of every row with the problems in both languages (missing fields, code or national ID already used or repeated, unknown department, manager or job, bad dates), valid rows added in one go with onboarding checklists, managers (even ones in the same file) linked and told, activation codes shown once in a printable list, audited and the CEO told. Pay columns are refused unless the CEO imports.
* 🟦 Managers do not see bank account, disability or emergency contact.
* 🟦 Discipline is private (role walk, 2026-12-16): cases and warnings are seen only by the person, their managers up the line, HR and the CEO; finance sees the cash shortage cases it records; finance and IT admin open a person's file without the warnings tab. Advance and expense amounts are hidden from a manager or IT admin reading someone's requests. Proved by the visibility test as all 10 demo people with crafted ids.
* ⏳ Ops lower levels, finance and HR ladders, pay bands. Waiting on CEO.
* 🟦 Employees update their own mobile, address and emergency contact from My file; a new email waits for HR to confirm it; the manager is not told; HR sees a change log.
* 🟦 Contract end dates and renewal: end date per employee, reminders 60 and 30 days before to HR, CEO and line manager, expired list for HR, renew issues a renewal letter or new contract and records the new end date. (ID and criminal record expiry reminders come from the papers file.)
* 🟦 Asset and custody register: laptop, phone, SIM, keys, vehicle and other with tag, value and status; hand over and return with date and condition; holder acknowledges with time; offboarding shows what must come back and the return item ticks itself; Admin and HR manage, CEO sees all.
* 🟦 Performance reviews: yearly and probation rounds, self review, manager rating on bilingual competencies with strengths, areas to grow and goals, HR sees completion, employee acknowledges the final review; nobody reviews themselves.
* 🟦 Training records: course, provider, dates, hours, certificate upload (PDF or image, 10MB, checked on the server), expiry reminder 30 days ahead.
* 🟦 Recruitment pipeline: openings from the job ladder, candidate board from applied to hired or rejected, interview notes and scores, CV upload, offer letter, convert to employee through the normal employee rules; candidates seen only by HR, CEO and the hiring manager.

## 4. Attendance

* 🟦 Check in with selfie and site location; field staff anywhere.
* 🟦 Grace 15 minutes, lateness tiers 2%, 10%, half a day.
* 🟦 Days before go live and before the rules were published never count.
* 🟦 Go live is a fixed date the CEO sets in Settings; before it, or while it is not set, no day counts and nobody gets check in reminders. WFH is limited to 7 days back on working days.
* 🟦 Leavers count only up to their last day (no absence, no no show case, no reminders); people not tracked (the CEO) get no reminders; every schedule change is dated, so past days keep the work pattern that applied then.
* 🟦 Egypt public holidays for 2026 and 2027 seeded once (15 days a year); the Islamic dates are marked "expected date" and HR confirms them when they are announced.
* 🟦 Office staff can check out away from the site; the check out is flagged and shown to HR in company attendance.
* 🟨 Field check in trust: the photo comes only from the live camera inside the app (no gallery or file picker) and is stamped with the code and server time; GPS accuracy is kept; a rough reading near the site is let in and flagged, never refused; flags for outside the site, poor or missing accuracy, impossible travel, the same phone for two people in one day, no photo (camera not working, the person still checks in) and a photo not from the camera; HR, the CEO and the manager see them in company attendance and team. Still missing: a real liveness check (a browser cannot prove a live face) and a test on real phones.
* 🟦 Night shifts that cross midnight: the shift ends the next morning, and a check out after midnight belongs to the previous day's shift (lateness and overtime counted against it). Tested at function level.
* 🟦 Check in without signal: the check in or out is kept on the phone with the time it was taken and sent when the signal is back; it is marked sent late, flagged very late after 2 hours, and refused after 2 days (ask for a correction). The check in page opens with no signal from the last saved copy. Note: the time comes from the phone clock, so HR should look at very late ones. A check in whose time is before something the person did in the app is flagged online meanwhile (the phone had signal).
* 🟦 Rest days per person: fixed days or a rota that turns every week (week A Friday, week B Sunday, up to 4 weeks), set for ticked people or a whole department, dated so past days keep their rest days. Attendance, absences, no show cases, leave counting, overtime and rest day work pay all follow it; the person sees this week's and next week's rest days on the check in page and is told when they change.
* 🟦 Working on an official holiday or a rest day pays one extra day per day (setting, Egyptian Labour Law double pay).
* 🟦 Lateness and no show penalties are deducted only once the work rules are published and only from that day; a no show costs the day and the penalty whatever the deduct absence switch says.

## 5. Leave

* 🟦 21 working days after probation, asked 5 days ahead, casual 7 a year.
* 🟦 Approval chain HR and manager, or the CEO alone.
* 🟦 Checks: overlapping leave, too old or too far dates, per type limits (marriage 3, bereavement 3, Hajj 30, childbirth 90, exams 10).
* 🟦 Approved leave that has not started can be cancelled; manager and HR are told.
* ⏳ Sick leave days and pay, unpaid and emergency limits, maternity. Waiting on CEO (policy interview).
* 🟦 Sick leave longer than the set number of days (1 by default) needs a medical note attached.
* 🟦 Year end carry forward up to 7 days, carried days expire after 3 months (both settings), the yearly entitlement is prorated from the hire date in the year someone joins, and every leave is checked against the balance of the year it falls in.
* 🟦 Leave that crosses New Year is counted in each year for its own days.
* 🟦 Probation: a confirmation by the approval chain makes the person active at once (the letter is paperwork); ending probation decided after its end date makes today the last day.

## 6. Requests and approvals

* 🟦 Leave, overtime, advance, letter, correction, expense, work from home, early leave.
* 🟦 Duplicate and date checks; advance up to one month's pay, one open at a time.
* 🟦 Attachments on requests: up to 3 files (PDF or photo); every expense needs a receipt; only the requester, the approvers on the chain, HR, finance for expenses and the CEO can open them.
* 🟦 Approvals left waiting: reminder after 2 working days, escalation every 4 working days to the approver's manager, then HR, then the CEO (never to the requester, never past the CEO); the requester sees who it waits on and since when.
* 🟦 Delegation for a date range, audited and shown as on behalf; HR, finance and CEO steps only to the same role or the CEO; nobody approves their own request.
* 🟦 Leave form: first allowed day, live count of working days and what is left, notice rule under the dates, required reasons marked, advance cap and monthly instalment, probation note and casual 0 available.

## 7. Documents and contracts

* 🟦 Contracts and letters generated, printed, signed copy uploaded, verified by someone else.
* 🟦 Contract changes and final settlements need the CEO.
* 🟦 Document text is cleaned so nothing can run hidden code.
* ⏳ Lawyer review of every template (contract term, notice, non compete, English version). Waiting on the lawyer. The lawyer can now do it in the app (Contract templates, Mark reviewed, comments).
* 🟨 Contracts register (menu: Contracts, for the CEO, HR, finance read only and the lawyer): one list of every contract. Employee contracts from HR linked to the person, client contracts from won deals (read only here, linked to the deal, seen by those with all deals), and outside contracts (supplier, office lease, partner, NDA, government or licence, insurance, other) with parties, our signer, start and end, auto renew, notice days, value and currency, owner, department, status (draft, waiting for the signed copy, active, ended, terminated) and notes. Filters by kind, type, status, department, ending soon, missing signed copies and renewed many times, with search. Each contract page shows details, files and versions, history (added, changed, viewed, file opened), the template version it came from, the price annex read from the deal, and review comments. Reminders to the owner and HR 60, 30 and 7 days before the end and 30 and 7 days before the notice deadline, every 3 days while a signed copy is missing, 30 days before a supplier insurance certificate or licence expires, and a weekly line for the CEO (ending soon and missing copies) and HR (employee contracts with no scan). Tested by API and on screen. Needs: CEO review; client contract Signed step is built by the sales work (see shared table below).
* 🟨 Signed scans like a file cabinet (menu: Contract files): a contract only counts as active once its signed scan is uploaded (PDF or photos, several pages, straight from the phone camera); before that it shows "Waiting for the signed copy" and who must upload it. A new scan keeps the old version. Folders (Employees by person, Clients by client, Suppliers, Leases, Partners, Government, Other), search, preview inside the app, download, who uploaded and when. Private: files are opened only through a checked route and every opening is audited. Uploading an employee's signed contract here also sends the waiting contract to "signed copy to check" so someone else verifies it (four eyes). Employees marked signed without a scan count as missing. Retention setting (default 5 years after the person leaves): then flagged for review, never deleted by itself. Shared with the sales builder: table contract_files and helpers contractFileStore, contractFileList, contractHasSigned (kind deal). Tested: upload, versions, preview, refused access for staff, sales, admin and made up ids, reminders.
* 🟨 Contract template library (menu: Contract templates): many templates per type (open ended, fixed term, part time, courier, intern, probation, freelance, NDA, client service, supplier, renewal, amendment) and audience (department, job title, grade, employment type, work pattern, on call, field, managers, named people); Arabic and English bodies with placeholders; versions with draft, in legal review, approved, retired. HR writes and sends to the lawyer, the lawyer comments and marks reviewed, only the CEO approves. The old employment contract, renewal and contract change templates moved in with every earlier version kept; the text in use stays approved ("carried over") until the lawyer reviews it, and the old editor now refuses those three. 14 starter templates (office staff, sales with commission and KPIs, account manager on call Saturday, hub and warehouse, field courier or driver, customer support and quality control, manager or team lead, part time, intern, freelancer, fixed term, client shipping service with service levels, cash remittance, liability, returns, payment terms and price annex, supplier with insurance and licence, mutual NDA): drafts on a real server, approved only in the demo. Every legal clause is marked for the lawyer; nothing claims legal accuracy. Needs: lawyer review and CEO approval of each starter.
* 🟨 Quick employee contracts: HR or the CEO picks a person, the best approved template is chosen (named person, job title, department, grade, employment type, work pattern) and can be switched; only the salary split, KPIs and overtime are typed, prefilled from the pay plan and the last KPI targets (read only, payroll logic unchanged). The rest is filled from the file: name, national ID, job title, department, grade, start date, work pattern and rest days, site, manager, probation, leave days, notice. Contract text covers the pay breakdown with estimated insurance, tax and net, social insurance number and date (new encrypted field), place of work and transfer, hours, rest days, overtime and on call, cash on delivery and parcel liability and vehicle for couriers and hubs, custody list from the assets register, confidentiality and data protection with non solicitation, the agreed policies, KPI annex table, yearly commission annex with clawback, ending and final settlement, joining papers from the papers checklist, Arabic prevails, copies and signatures. Overtime by contract: eligible yes or no and day and night rates (empty means the company default) saved on the employee as overtime_eligible, overtime_rate_day and overtime_rate_night; the overtime clause shows only when eligible. Live preview before issuing. The CEO approves before issuing (setting: always, only managers and pay above a limit, or off; pay outside the grade band or different from the file always needs the CEO). Batch issue for a group of new hires, each waiting for its own scan. The issued contract records the template version and waits for its signed scan. Raise, promotion and transfer addenda linked to the original contract. Fixed term contracts warn when renewed more than once (may become open ended). Employees see their own contracts, addenda and scans in My file. Tested by API and on screen. Needs: lawyer review of the wording; grade pay bands are empty in settings so the band warning only works once the CEO fills them.
* ⏳ Company legal form: English says S.A.E., Arabic says ش.م.م. Waiting on CEO.
* 🟦 Template editor: HR and CEO edit Arabic and English bodies with placeholders and preview; every save is versioned and audited; the server removes scripts, frames, event attributes and javascript links.
* 🟦 End of service settlement calculator: unpaid salary days, unused leave, advances, notice shortfall from settings; breakdown for HR and finance; stored on the final settlement document.
* 🟦 Personal papers file (My papers): every employee uploads a scan of each paper (national ID, birth certificate, graduation, military status for men, criminal record, photos, insurance print, driving licence for field staff) and types its number, issue and expiry dates by hand (no OCR; the national ID must be 14 digits and Arabic digits are accepted). HR checks each scan (or sends it back with a reason), confirms each hard copy handed in at the office and the system numbers it CODE/01, CODE/02 in the order received (numbers never reused). The checked national ID goes into the person's file. A printable A4 cover per employee with the logo, file number, the numbered checklist, received dates, signature lines and a place for the company seal. HR board shows who is missing what. Expiry reminders 30 days ahead to the person, HR and the CEO. Nobody checks or receives their own papers except the CEO. Tested by API and on phone and desktop in both languages.
* 🟦 Papers list confirmed by the CEO on 2026-12-16, with a medical fitness certificate added (issue date typed by hand). 9 papers in all, military status for men only and the driving licence for field staff only.

## 8. Policies

* 🟦 Policy library, read and agree, who agreed.
* 🟦 Each person sees only the policies that apply to them (role, work pattern, job track, department, and now named people). Named people always see it; when only named people are chosen nobody else does. The editor shows a live "applies to N people" count.
* 🟦 Policy categories (spots): eleven categories (conduct and ethics; speaking up and fair process; people and fairness; working time, leave and pay; growth and reward; money and controls; health, safety and wellbeing; data, technology and communication; customers, partners and the outside world; joining, leaving and governance; operations and field work). Editors rename, reorder or add them. Names wait for the CEO.
* 🟦 Placeholders: one title only entry ("Not written yet", draft, never shown to staff) for each of Shiply's 54 policies and the 7 research policies Shiply's list does not cover (nepotism, mental health, money laundering, human rights, environment, redundancy, monitoring). Duplicates merged, each entry says what it covers ("Shiply 11, research B5, B6"). Policies already written are linked, not duplicated (penalties and working hours to Work rules; leave, attendance, data and commission to their policies). Each has a sensible audience, the proposed owner and its purpose from the Word document. Added once on every install, never overwriting a text, nothing published.
* 🟦 Policy lifecycle: draft, in review, published, hidden. Editing a published policy saves pending changes while staff keep seeing the published text; publishing them makes a new version and asks people to agree again only when the text changed. Send for review to a named person (not yourself), who approves or sends back with a note; reviewer, sender and publishers get notifications. Publish, and hiding or showing anything staff have seen, need the publish right. Rich text in English and Arabic, cleaned on the server (no scripts, frames, event attributes or javascript links).
* 🟦 Edit rights: "write and edit policies" (default HR and CEO, admin removed), "publish policies" (default CEO only) and "write hub articles" (default HR and CEO), all changeable on the Roles page. The library shows who holds each right.
* 🟦 History on every policy: created, last edit, reviewed and published, each with who and when; every version's text with who published it; a timeline of every step; every action in the audit log.
* 🟦 Policy library for editors: grouped by category, status chips, filters with counts (not written yet, draft, in review, published, hidden, pending changes), search, progress bar of published out of total, and a menu on each policy (open, edit or write it, send for review, publish, hide or show, who agreed, view as staff).
* 🟦 Policy reader in the hub has "Next policy to read" (it was left on the old reader when staff moved to the hub view); "Who to ask" shows one card when the line manager is the CEO.
* 🟦 Help and resources (knowledge hub), private to signed in staff: search, topic tiles, policies for you with read status and progress, start here for new joiners, how to guides for the app, common questions, who to ask (names and roles only, no phone numbers), and how we work together. Each policy page shows the short version and its questions above the full text, with the other language one tap away. Home "For you to do" opens the hub view of the policy.
* 🟦 Hub articles with the same audience rules as policies, draft or published, written by editors. On a real server (no demo people) every starter guide and question starts as a draft and the CEO publishes them: publishing articles now needs the "publish policies" right (CEO only by default), HR writes and sends. The library offers "Publish the ready guides" in one click; an article that still has an empty text or the "Draft answer for the CEO to confirm" note cannot be published. On the demo laptop server the 21 starter guides stay published as before.
* 🟦 Every version's exact text is kept as proof of what was agreed.
* 🟦 Work rules policy written from the settings in Arabic and English, unpublished until the CEO publishes it.
* 🟦 Policy 1, penalties regulation: drafted from the CEO's answers and built into the system.
* ⏳ Two open points on penalties: should each no show count on the warning ladder; lawyer view on the switched off cap and on shortage recovery.
* ⏳ Policy 2, personal data protection: interview not started.
* ⏳ Policies 3 to 54: interview not started (urgent next: working hours and overtime, leave, contract and probation).
* ⏳ Short versions (plain language summaries) for the published policies: none written yet; the hub shows a kind "being written" note until HR adds them.
* 🟦 One Word document with all 54 policies (docs/Shiply_Company_Policies.docx): Shiply logo, status, owner, purpose, what is built, and what is missing per policy, plus a summary by who must act. Draft for CEO review. Arabic policy names need a check.

## 9. Discipline and cases

* 🟦 Every case gets a number (CASE-YYYY-NNN), report, employee response in 3 working days, decision, appeal in 5 working days to HR and the CEO (CEO overrides).
* 🟦 Automatic warnings at the 3rd and 5th late day; no show 2 days' pay and a written warning; abandonment at 10 in a row or 20 a year.
* 🟦 Cash shortages: entry and file upload; second within 12 months ends employment.
* 🟦 Seven gross misconduct cases lead to termination after the case.
* 🟦 Warnings expire (verbal 6 months, written and final 12) and stay on the record.
* 🟦 The person who opens a case cannot decide it (the CEO excepted).
* 🟦 Speak up (whistleblowing): anyone raises a concern with their name or without it. Anonymous reports keep no name, code, IP or time of day; the reporter follows up and adds information with a reference and private key shown once. Reports go to the CEO; HR too only if the CEO switches it on and the reporter did not choose "CEO only". The CEO replies, tracks status, and closes with a written outcome. Waiting on the CEO: who else may receive reports, and the written speak up policy with protection from retaliation.
* ⏳ Automatic warnings: each no show day climbs the whole ladder (4 absent days reach "final"), leave approved afterwards does not undo the warnings, and they are issued before the 3 day response window. Waiting on the CEO: one ladder or one per kind, one warning per absence episode, and wait for the response or not.
* 🟦 Speak up: anonymous reports and replies reach the CEO (and HR if allowed) in one daily summary at a fixed hour, with no reference or time, and handlers see the reference, never the running number. Anonymous reports and replies only appear in the inbox once that summary has gone out (up to a day later), so the moment they arrive cannot be matched with who was signed in; a named report shows at once.
* ⏳ Deductions on warnings: parked by the CEO.

## 10. Pay

* 🟦 Payroll run, finance prepares, CEO approves, payslips released when paid.
* 🟦 CEO payroll approval screen: compared with last month per person and in total, flags for joiners, leavers, basic or allowance changes, charges over a threshold (1000 EGP, not counting insurance and tax), zero pay, changes over 15% and manual adjustments, a "what changed" list, and Approve or Send back with a note that finance reads.
* 🟦 Bank file only after approval and only when every person has a bank account.
* 🟦 Pay never goes below zero; the rest is carried to next month and now really collected there (before this fix it was lost).
* 🟦 A leaver whose settlement had an empty last day no longer stays on the payroll.
* 🟦 Month end lock: a month is prepared and sent only after it ends, unless the CEO allows an early run with a reason (kept in the audit log).
* 🟦 Unpaid leave counts only working days; overtime cannot be asked for or paid on a day on leave or with no check in, and is capped at check out minus the shift end.
* 🟦 My work (was My month): everything that decides a person's pay, visible to them.
* 🟦 KPIs, bonus (80% gate, 120% cap), commission plans per person, monthly merchant upload.
* ⏳ Social insurance and tax start after probation by CEO choice; the law expects insurance from day one. Waiting on lawyer and CEO.
* 🟨 Income tax: brackets above 600,000 a year, year to date withholding and the Martyrs' Fund are missing. Needs the accountant.
* 🟨 Insurance limits are 2025 figures; no minimum insurable wage, no monthly insurance export.
* ⏳ Bank file format: generic CSV until we know the bank. Waiting on CEO.
* 🟦 Advances ledger (amount, instalments, paid, remaining) for finance, HR and the person; payroll deducts against it, and a leaver's last pay and final settlement take the whole remaining balance.
* 🟦 Overtime and expenses approved after their month's payroll was approved are paid in the next run, shown "from <month>", and never twice.

## 11. Sales and CRM

* 🟦 Offer and contract builder (public tool and inside the system), approvals outside standard prices.
* 🟦 Leads from the public join page, pipeline to signed contract, won merchants in the portfolio with owner and account manager.
* 🟦 Sales person cannot confirm their own deal.
* 🟦 Duplicate check: same mobile or same company name warns before adding (can still add on purpose); a repeat from the website form goes to the existing lead and tells its owner.
* 🟦 Follow ups list: late, today, this week, and leads with no next step.
* 🟦 Trello style lead board: drag with mouse or touch (long press) between stages, a lifted card and a landing slot, auto scroll, Escape cancels. Lost asks the reason; Offer offers to build the price card; Contract and Won are refused and the card goes back. Works in Arabic and on phones.
* 🟦 Sales report for the sales manager and CEO: funnel, win rate, days to sign, sources, why we lose, per person numbers, last 6 months.
* 🟦 Import leads from a CSV file (Excel or Google Sheets), duplicates skipped, owner by employee code.
* 🟦 Client page for each signed merchant: contacts, shipments each month, health (healthy, slowing, needs attention), activity and complaints, next step with reminder.
* 🟦 Every lead carries expected shipments a month and Shiply's revenue per shipment; expected revenue a month (shipments × revenue per shipment) shows on each card, each board column, the lead page, the CRM summary and the team report. Leads missing a number count as unknown, not zero. CSV import takes the new column.
* 🟦 Confirmed by the CEO on 2026-12-16: "revenue share" means Shiply's revenue per shipment in EGP.
* 🟦 Several contacts per client, client documents, contract renewal date with reminders 60 and 30 days before to the account manager and sales managers.
* 🟦 Join page: hidden robot field, a time check, at most 5 sends an hour from one IP, consent box required with its time kept on the lead, and a repeat by phone goes onto the existing lead.
* 🟦 The standard price card is private: only signed in people get it, and the builder code carries no prices.
* 🟦 Commission clawback: off by default (clawback months 0, CEO decides); merchant left or did not pay mark; the commission is taken back as its own payroll line.

## 12. Notifications

* 🟦 In app notifications and badges.
* 🟦 Slack messages (needs the Slack token in config.php on the server).
* 🟦 Email for important notifications, chosen by each person (needs SMTP or PHP mail in config.php).
* 🟦 Automated emails: the CEO picks the notice types always emailed to everyone with an email (on by default: payslips, a contract to sign, a case or warning, approvals waiting over 2 days, password and security) and can turn on a monthly summary; a case and security notices cannot be stopped; anything else can be stopped from My file or a stop link in the email. Each email is in the reader's language. Tested with the dev mail log; real sending needs SMTP on the server.
* 🟦 Phone alerts (web push): every in app notification also goes to the person's phones and computers, even when the app is closed. Only the real push services are accepted (Chrome and Android, Firefox, Safari and iPhone, Edge; more can be added in config.php push_hosts), so nobody can make the server call its own network. Standard Web Push built in plain PHP (encrypted end to end, signed with the company's own key), queued and sent after the answer goes out so nobody waits, retried when the push service is busy, and a phone that is gone is removed. A kind card on Home and My file: Turn on, Send a test, Pause on all my devices, Off. On iPhone it explains Add to Home Screen first (iOS 16.4 or newer). Money amounts never show on a lock screen. Settings shows how many people have alerts on (a count only). Tested: the encryption matches the official example byte for byte and an independent program decrypts it; Turn on in Chrome made a real subscription, Google's push service accepted the alerts, and the queue, pause, off and gone device paths work; no console errors on any page for S-001 and S-007.
* 🟨 Phone alerts on a real phone: not seen yet on an actual Android phone or iPhone, because the keys are not on the live server. Needs the CEO (or IT) to make the keys with php api/tools/vapid_keys.php, paste them into config.php, run the site on HTTPS, then turn alerts on from a phone and press Send a test.

## 13. Reports and records

* 🟦 Audit log of every important action.
* 🟦 Reports page with CSV export, each tab only for the roles that need it: People (headcount, joiners, leavers, probation, unsigned contracts, missing papers) for CEO and HR; Attendance (per person tiers, absences, no shows, leave, rate) for CEO and HR, a manager sees their team; Leave and requests (by type, time to decide, waiting over 3 days) for CEO and HR; Pay (12 months totals, change against last month, commission, KPI bonus, advances outstanding) for CEO and finance only; Sales (stages, owners, win rate, expected revenue of the pipeline, expected against actual for won clients) for CEO and sales manager, a salesperson sees only their own; Discipline for CEO and HR. Salaries never appear outside Pay. Every export is in the audit log. Tested for all 10 roles on phone and desktop in both languages.
* 🟨 Reports: CSV column headers are English only, and leads by stage is today's snapshot. Not yet tested on MySQL.
* 🟦 Audit log filters by dates, action and person. Every look at someone else's pay is recorded, and only the CEO can read those lines.

## 14. Going live

* 🟨 Put on the server with its own config.php and MySQL: guide for the CEO's AWS server written in docs/DEPLOY.md (Ubuntu, Apache, MySQL, HTTPS, cron, phone alert keys, email, S3 backups); the Hostinger guide kept in docs/DEPLOY_HOSTINGER.md. Not done on the server yet.
* 🟨 Check that /data/ cannot be opened from the web: curl checks and the Server check page built; to run on the real server.
* 🟨 Daily backup off the server and one test restore: backup, restore and copy off the server built; restore proved on SQLite; MySQL test restore on the server still to do.
* ⬜ Real data: company details, sites with location, holidays, approval chains, people, bank accounts.
* 🟦 First day on an empty system (walked 2026-12-16 on desktop and phone, English and Arabic): the server makes a one time setup account ADMIN and writes data/FIRST_LOGIN.txt; the file deletes itself once ADMIN signs in; ADMIN only sees a two step list (add the CEO, the CEO signs in) and is not counted as a person (no papers, no check in, no headcount). When the CEO signs in for the first time the setup account closes by itself and the CEO is told. Locked out later: php tools/new_code.php CODE on the server gives a new activation code.
* 🟦 A new CEO is created active, with no probation, no attendance tracking and no onboarding checklist. The CEO can now open Sites (it was refused).
* 🟦 Getting started list on home for the CEO and HR: company details, sites, departments, work patterns, leave rules, holidays, approval chains, roles, add HR and finance, go live date, policies, help guides, add people, welcome everyone. Steps tick themselves from real data; review steps have a "Looks right" button that opens the exact settings card; done steps fold away; the list hides when all is done or when dismissed.
* 🟦 Welcome message and codes: after adding one person or importing many, a warm message in English or Arabic with the app link, employee code and activation code, with Copy, Share, Print (one bilingual slip per person), Slack and Email (when configured). People list has a "Not signed in yet" filter and a "Welcome message and codes" button per person.
* 🟦 Bulk import made safer for a first import: the template example row (code EXAMPLE) is never imported, errors list the allowed departments, schedules, roles and sites, and the import page has a column guide.
* 🟦 Before go live: check in is a practice day (no late minutes, a kind note), the pulse shows when attendance starts counting instead of 0 present, and the first payroll month is shown instead of an old month as overdue. A new person with no pay entered sees a kind note instead of 0 EGP.
* 🟦 New joiner first week card on home (password, papers, first check in, contract, policies only when some are published, phone alerts) with the manager's name; "Read and agree to all policies" is not asked while no policy is published.
* 🟦 A line manager who is also the only HR person approves a leave request once instead of twice. "Who to ask" shows one card when the line manager is also HR.
* 🟦 The sales offer closing slide no longer shows the sample phone number when the owner has no mobile.
* ⏳ Before onboarding real people the CEO fills config.php on the server: app_url (for links in welcome messages), mail_from or smtp (for welcome emails), slack_token (for Slack), mail_log false, seed_demo false, and a data_key kept safely off the server. Waiting on the CEO.
* 🟨 Background jobs on a real schedule (cron): api/cron.php and the cron line ready; to add on the server.
* 🟦 Server check page for the CEO and admin.

## Change log

Every change that moves an item is written here, newest first.

* 2026-12-16: Contracts and the lawyer (sections 1 and 7): new Contracts register, Contract files cabinet and Contract templates library; the old Contracts page is now Contract end dates. New lawyer role with two step sign in, read and comment only, every opening audited, left out of pay, attendance, papers and headcount. Quick employee contracts from the library (salary, KPIs and overtime typed, the rest from the file, live preview, CEO approval, batch issue, addenda), signed scans with versions required before a contract counts as active, reminders, retention setting, and overtime terms stored on the employee. The three old contract templates moved into the library with their versions. Marked needs edits until the lawyer reviews the wording and the CEO signs off.

* 2026-12-16: The org chart is now a real top down chart on computers (the CEO at the top, each team in a row under its manager, with team sizes, shrinking to fit the screen); phones keep the indented list.
* 2026-12-16: Ready for takeoff (sections 3, 4, 8, 14): walked the real first day on an empty database as ADMIN, CEO, HR and a new employee on desktop and phone in English and Arabic. Added the one time setup account that closes itself, the Getting started list, welcome messages and printable slips, a safer first import, practice days before go live, the first week card, starter help articles kept as drafts until the CEO publishes, and one approval when the manager is the only HR. Regression passed: e2e, flows, dailyapi, rolesapi, secure2; hubapi passes except the check where HR publishes an article, which is now refused by design (passes when the CEO publishes); dailyui passes after its import check looks for the new welcome slips instead of the old print list (the run stops on its own time limit at the same place as before).
* 2026-12-16: AWS server guide written in docs/DEPLOY.md (section 12), the Hostinger guide kept as DEPLOY_HOSTINGER.md; Server check now also lists the phone alert keys; config.sample.php mentions push_hosts.
* 2026-12-16: Role walk as all 10 demo people on desktop and phone in English and Arabic (sections 1, 2, 3, 8, 12): discipline made private to the person, managers, HR and the CEO (finance and IT admin could read every case and warning); names, case titles, document names and announcements in the reader's language; papers grouped in For you to do; CEO noise cut (no check in or paper upload lines, no self notice on publishing); payroll approval card points to the comparison; leave approval notice says which days; payroll notices name the month; "Next policy to read" in the hub; "My month" leftovers renamed "My work". Visibility test (930 checks) and notification test pass; full regression passed.
* 2026-12-16: The Next policy button moved into the hub policy reader, so after agreeing to one policy a person goes straight to the next one waiting (or back to the hub when all are read). Hub, daily and HR extras screen tests pass.
* 2026-12-16: Second red team on the new parts (sections 1, 4, 9, 12): closed the two step skip, HR publishing the Work rules, the Speak up arrival time, server calls through phone alert subscriptions, backdated check ins while online, finance changing the clawback, HR acting on the CEO's contract and settlement, and pipeline numbers in the pulse. Red team test (39 checks) and the full regression passed, except one browser check that also fails without these changes (the policy reader on #/hub/policy has no Next policy button).
* 2026-12-16: Daily polish pass (sections 2, 3, 4, 10, 12): bulk import of people, rest days and rotas, field check in trust flags, camera only selfie, check in without signal, notices in each reader's language, automated emails with CEO rules and stop links, one "For you to do" list, CEO pulse tiles, payroll comparison and approval screen, "My work" rename and phone polish. Tested with 110 API checks and a browser walk of every role on desktop and phone in English and Arabic. Liveness and real phone tests still open.
* 2026-12-16: Policy library and knowledge hub built and tested (section 8): policy categories and 55 placeholders for the 54 Shiply policies and the research list, draft, review and publish with pending changes, hide, publish right for the CEO, named people audience, full history, and the private Help and resources hub with guides, questions and who to ask.
* 2026-12-16: Phone alerts (web push) built and tested (section 12), on the CEO's request that staff get alerts on the phones they install the app on. Seeing it on a real phone waits for the keys on the live server.
* 2026-12-16: Contracts and renewal, custody register, performance reviews, training records, hiring board, end of service calculator, template editor, client contacts, documents and renewal, and commission clawback (off by default) built and tested (sections 3, 7, 11).
* 2026-12-16: Sign in and data safety built and tested (sections 1, 9, 11, 13): per account lockout with unlock, password rules, activation codes expire after 7 days, two step sign in, forgot password by Slack, security headers, encrypted national ID and bank account, duplicate lead force for the sales manager only, the whole deal compared with the standard, join page spam and consent checks, private price card, audit filters and salary view record, Speak up daily digest.
* 2026-12-16: Request attachments, approval reminders, escalation and delegation, profile self service, email notices, server cron, backup and restore, server check and the deploy guide built and tested (sections 3, 5, 6, 12, 14); leave form defaults from the user test.
* 2026-12-16: Attendance, leave and pay correctness built and tested (sections 1, 4, 5, 9, 10): go live setting, leavers, dated schedules, Egypt holidays 2026 and 2027, check out away flagged, night shifts, unpaid leave and overtime rules, month end lock with CEO early permission, late items paid next month, advances ledger, holiday work pay, leave year with carry forward, case opener cannot decide, local dates, month arithmetic, probation decisions, penalties only from publishing.
* 2026-12-16: Extra access for one person built and tested (section 1), on the CEO's request.
* 2026-12-16: Reports page with CSV export built and tested (section 13).
* 2026-12-16: CEO confirmed revenue per shipment for leads and the papers list; medical fitness certificate added to the papers (section 7). Papers test passed.
* 2026-12-16: Personal papers file built and tested (section 7): uploads with hand typed details, HR check, hard copy receipt with numbers, printable cover with seal and checklist, expiry reminders. Expected revenue on every lead (section 11). Papers, CRM and security tests passed.
* 2026-12-15: Three reviewers (security red team, HR and pay logic, everyday use by role) tested the system as every role. Fixed the proved attacks (section 1), the lost pay carry forward, the empty settlement date, automatic warnings giving 0 days to appeal (now 5 working days), a second advance while one is still being repaid, WFH far in the past, and anonymous Speak up writing to the audit log. New items marked needs edits in sections 1, 4 and 10. Security, roles, CRM, cases, pay, Speak up and screen tests passed.
* 2026-12-15: CRM board now moves like Trello (section 11). CRM, roles, Speak up and screen tests passed.
* 2026-12-15: Combined policies Word document added (section 8).
* 2026-12-15: Speak up (whistleblowing) built and tested (section 9): anonymous or named reports, follow up by reference and key, CEO inbox, HR only if the CEO allows.
* 2026-12-15: Walked the whole system as each of the 10 demo employees: no errors; pages outside a role now show a kind note. Added the Roles and access page (section 1) and the full CRM pieces (section 11). Full regression passed.
* 2026-12-15: Modern redesign and jump to search added (section 2). Full regression passed.
* 2026-12-15: Fixed: the activation code window for a new employee closed before HR could read it. Full regression passed (cases, work, pay, deals, CRM API tests; e2e, e2e6, flows, pay, sales, CRM screen tests).
* 2026-12-15: Shiply brand look and real wordmark; English default; penalties regulation built; 69 point gap review done and the serious ones fixed (four eyes rules, account takeover, pay safety, privacy, fair attendance, request checks); policies per person with kept versions; "checks in with the app" switch added to the employee form; this checklist created.
