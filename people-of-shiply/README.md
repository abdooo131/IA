# People of Shiply

Shiply's internal system for its own office team. It is written from scratch: the old HR portal's code is not used, only its rules, which became editable default settings.

Shiply's main system (built by Qeema Tech) keeps operations and finance. This system keeps everything about the people. The two are not linked yet; data moves by monthly uploads and handover tasks.

## What works now

* **Sign in** with employee code and a private password. HR gives each new person a one time activation code, and they choose their own password on first sign in. Five wrong tries lock the code for 15 minutes.
* **Attendance** with location and a selfie. Check in is only accepted inside the office or hub circle (set per site). Field staff can check in anywhere, and their location is recorded. In app reminders arrive before the shift, after it starts, at the final reminder (the manager is told too), and at checkout. Lateness is counted after the grace minutes, and Ramadan hours are supported.
* **Requests** for leave (annual, casual, sick, unpaid and others), overtime, salary advance, letters, attendance correction, work from home, early leave and expenses. They all run through one approval engine whose chains are set in Settings. Leave follows the company rule (21 working days after probation) with the legal minimums kept as a floor (30 days after 10 years or age 50, 45 for disability, 7 casual days, at most 2 at a time).
* **Generated documents that wait for the signed copy.** Each one is numbered (EMP-2026-001 and so on) and locked. It moves from waiting for signature, to signed copy uploaded, to verified, or it is rejected and reissued under the same number as a new revision. Built in templates: employment contract, probation confirmation, contract change, final settlement, and five letters. **The Arabic wording is a draft. A lawyer must review it before real use.**
* **Probation:** 30 days before the end, the manager is asked to confirm or end it, followed by HR and the CEO. Confirming issues the confirmation letter, and the person becomes permanent only after the signed letter is verified. That is the moment to add them to the payroll tax system.
* **Employee file** with profile, documents, requests, attendance, leave, onboarding and offboarding checklists, and policy acknowledgements. Pay is visible only to HR, Finance and the CEO, and nobody can change their own role or pay.
* **Policies** with version tracking: when a policy changes, everyone must read and agree again, and HR sees who has not.
* **Org chart, team board, company attendance board, announcements, sites, settings, public holidays, audit log.**
* Arabic first (right to left) with English, on phone and desktop. It can be added to the home screen as an app.

* **Offers and contracts for sales, from one set of terms.** Each client deal holds its prices and terms once. The presentation (slides) and the bilingual contract are two views of the same deal, so they cannot disagree:
    * Key terms (VAT, kilograms included, COD cap, liability cap, delivery attempts, volumetric divisor, annual increase, settlement cycle, notice, payment days, start and duration) are written once and fill the terms slide, the contract clauses and the contract annex.
    * The contract's Annex 1 prints the exact terms list from the offer.
    * Sales managers keep a **company standard**. Every new deal starts as a copy, and anything changed for a client is marked, with a "Use standard" button.
    * A salesperson's changes go to the sales manager in Approvals before the contract can be issued. Managers issue directly.
    * Issuing gives the contract its number (SH-2026-001 and so on) and locks it. It then waits for the signed copy, which a manager verifies; the deal is then won. Reopening keeps the number and makes a new revision.

* **Leads and pipeline (CRM), one loop to a signed client.**
    * Leads come from the public form `join.html` (anyone can fill it; put the link on the website) or are added by sales.
    * A website lead goes to the least busy salesperson automatically, with a follow up for the same day. Sales managers are told too.
    * Stages: new, contacted, qualified, offer, contract, won, lost. Logging a call, WhatsApp, meeting or visit moves a new lead to contacted.
    * "Build the price card" creates the deal from the company standard. From then on the lead follows the deal: an issued contract shows as contract, and a verified signed contract makes it won.
    * Every lead has a next step with a date; the system reminds the owner on the day and marks overdue ones. Leads untouched for 7 days are listed to sales managers every Sunday.
    * The form is protected by a hidden robot field and a limit of 5 sign ups an hour per device.
* **Portfolio:** every won client grouped by salesperson, with contract number, start and volume. A sales manager can hand a client to another salesperson.
* **Slack (optional):** every notification also arrives as a direct Slack message to the employee, matched by work email. Add a Slack bot token (scopes `chat:write`, `users:read.email`) as `slack_token` in `config.php`, set `app_url`, then turn it on in Settings, where a test message can be sent.
* **Phone alerts (web push):** every notification can also arrive on the phones and computers where people installed the app, even when it is closed. Needs HTTPS. Run `php api/tools/vapid_keys.php mailto:you@shiply-eg.com` once, paste the three lines it prints into `config.php` (the private key stays only there), and each person turns alerts on from the card on Home or My file. On iPhone the app must be added to the Home Screen first (iOS 16.4 or newer). Settings shows how many people have alerts on.

* **My month (the employee's own page).** Everything that decides a person's pay, with the working shown: their job, grade and the next step on their ladder; every KPI with weight, target, actual, achievement and points; the weighted score and how the bonus comes out (or why it does not); commission merchant by merchant; late days with the deduction for each; absences; flexible hours worked against hours owed; leave balance and rules; warnings, which they confirm they have read; and the full pay estimate, the same calculation finance uses. Managers see their team's month without pay; HR, finance and the CEO see everything.
* **Each person has their own pay plan**, set when the employee is created (or later by HR, finance or the CEO): commission basis (merchants they signed, or merchants whose account they manage), the new merchant rate and for how many shipping months, the portfolio rate after that, the KPI bonus as a share of basic, and their KPIs with weights. Each job has a template that fills in automatically:
    * Sales: 5% of a merchant's revenue for its first 2 shipping months (team lead and head of sales: 3 months), then 0.5% of portfolio revenue every month.
    * Account managers: 2% of revenue for the first 2 shipping months of merchants they manage, no portfolio part. KPIs: volume their merchants drive 60%, average selling price per shipment 20%, churn 20%.
    * Bonus: basic × bonus share × weighted score. Nothing below 80%; each KPI counts up to 120%. Commission is not tied to KPIs.
* **Monthly numbers:** targets are typed per person each month on the KPIs page. Merchant numbers (contract, shipments, revenue) are uploaded once a month from the main system; the first month with shipments is month 1 for that merchant. Other KPI numbers can still be uploaded as `code,metric,value,target`.
* **Payroll:** finance prepares a month, the system computes every line (basic, allowances, approved overtime, commission, KPI bonus, deductions for unpaid leave, absence and lateness, advance instalments, insurance and income tax for confirmed staff only), finance adds adjustments, then sends it for CEO approval. After approval it is marked paid and exported as CSV for the bank. Rates and tax brackets must be confirmed by finance before the first real run.
* **Payslips** show the working too: late days, KPIs and score, commission by merchant.
* **One grade scale for the whole company** (G1 to G10, modelled on how large companies level jobs: a G3 is a G3 in every department) and a ladder per department: sales, account management, quality control, commercial, operations (a head per service), tech, finance and HR. Picking a job for a person fills their title, grade, work pattern and plan. The "Grades and ladders" page shows the whole grid with headcount.
* **Work rules live in Settings and are written out as a policy.** Work patterns (ground operations off Friday only; office and sales off Friday and Saturday; sales on flexible hours, 40 a week; account managers on call Saturday, unpaid), 15 minutes grace then 2% of a day's pay per late day, annual leave of 21 working days after probation and requested 5 days ahead, sick leave with a medical certificate, unpaid and emergency limits, overtime only with the manager's approval beforehand, the bonus rules and the discipline steps. Every change makes a new version of the "Work rules" policy in Arabic and English. It stays hidden until the CEO publishes it, then everyone is asked to read and agree.
* **Approvals:** leave needs the line manager and HR; the CEO's approval alone is final for any request.
* **Discipline register:** verbal warning, two written warnings, final warning, termination. The system knows the next step; gross misconduct goes straight to termination and HR is told to start offboarding. The employee sees every warning with its reason.

## Try it on a computer

You need PHP 8.1 or newer with the pdo_sqlite extension.

```bash
cd people-of-shiply
php -S 127.0.0.1:8090
```

Open http://127.0.0.1:8090. The demo data is invented. Every demo account uses the password `shiply123`:

* S-001 CEO, S-002 HR, S-003 Finance, S-004 Sales manager
* S-005 Sales on probation (contract not signed yet), S-006 Sales, S-007 Hub manager, S-008 Support on probation, S-009 System admin, S-010 Account manager (on call Saturday)

To start over, delete `data/pos.sqlite`.

## Put it on Hostinger

1. Create a MySQL database in hPanel.
2. Upload the `people-of-shiply` folder (for example to `public_html/people`).
3. Copy `config.sample.php` to `config.php` and set:
   * `db` to `['driver' => 'mysql', 'host' => 'localhost', 'name' => '...', 'user' => '...', 'pass' => '...']`
   * `seed_demo` to `false`
   * `cron_key` to a long random string
   * `data_key` to a long random string (for example the output of `openssl rand -hex 32`). It encrypts the national ID and bank account numbers in the database. Keep a copy in a safe place outside the server: without it those numbers cannot be read back. Never change it once people are entered.
4. Open the site once. The tables are created automatically, and one account is made: code `ADMIN`, with its activation code written to `data/FIRST_LOGIN.txt`. Read it in the File Manager, sign in, choose a password, then delete the file.
5. Add a cron job every 5 minutes so reminders arrive on time even when nobody has the system open:
   `curl -s "https://YOUR-DOMAIN/people/api/?a=cron&key=YOUR_CRON_KEY"`
6. Use HTTPS. Phones only share location and camera with secure sites.

The `data` folder holds the database (when using SQLite), the uploaded signed copies and the selfies. It is blocked from the web by `data/.htaccess`; keep it in your backups.

## Before going live

* A lawyer reviews every template (Settings is where company details go; templates are stored in the database).
* HR fills in company details, sites with their exact location and radius, holidays, and the approval chains.
* HR adds each employee, prints and signs their contract, uploads it, and hands over their activation code.
* The server must have its own `config.php`. Without it the app refuses to start (the sample file with demo people only runs on a laptop).
* `data/` must not be reachable from the web. On Apache the `.htaccess` files block it; on any other server move `data/` outside the public folder and check that `/data/pos.sqlite` returns 403 or 404.
* The first sign in is the ADMIN account from `data/FIRST_LOGIN.txt`. ADMIN creates the one CEO account; after that only the CEO gives anyone HR, finance or admin powers.
* Set the CEO and anyone else who does not check in to "not tracked by check in" so they are never marked absent.
* Fill in a bank account for everyone; the bank file is blocked while any account is empty.
* Daily backup of `data/` (database and uploads) to a place outside the server, and one test restore before launch.
* Legal points still open for the lawyer: the 5 day monthly penalty cap is switched off by the CEO's choice; social insurance and tax start after probation by the CEO's choice (the law expects insurance from day one); recovering cash shortages from wages; the income tax brackets above 600,000 a year.

## Safety rules built in

* Nobody approves their own paperwork: documents, deals, KPI numbers, targets and pay plans about yourself go to someone else.
* Pay and exit documents (contract change, final settlement) are approved by the CEO.
* Only the CEO changes a CEO account, resets HR, finance or admin access, or gives those powers.
* People can only change their own contact details. Bank account, leave balance, grade, job and manager changes are always told to the person, and bank changes also to finance and the CEO.
* A password or activation reset signs that person out everywhere. Access ends on the last working day.
* Managers do not see a team member's bank account, disability status or emergency contact.
* Sign in: 5 wrong passwords lock that account for 15 minutes (the person and HR are told; HR or the CEO can unlock it from the person's page), and 30 wrong tries an hour from one IP block that IP. New passwords need 8 characters and cannot be a common one or contain the employee code. Activation codes expire after 7 days.
* Two step sign in with an authenticator app (Google Authenticator, Microsoft Authenticator and the like) is required for the roles chosen by the CEO in Settings (CEO, finance and HR by default); each person is asked to set it up at their next sign in and gets 10 one time backup codes. Anyone else can switch it on from My file.
* Forgot password: with Slack connected, a one time code (30 minutes, single use) goes to the person on Slack; otherwise HR makes a new activation code.
* National ID and bank account numbers are encrypted in the database with `data_key`. Only finance, HR and the CEO see a full bank account; the person sees the last 4 digits.
* The audit log can be filtered by dates, action and person. Every look at someone else's pay (payroll runs, payslips, pay fields, the bank file) is recorded there, and only the CEO can read those lines.
* Security headers on every page (Content Security Policy, no framing, referrer and permissions policy, HSTS on HTTPS). On Apache they come from `.htaccess`; each page also carries its policy in a meta tag.
* Pay never goes below zero; anything left over is carried to next month.
* Each person sees only the policies that apply to them (by role, work pattern, job track or department). Every version's exact text is kept, so an agreement always points at what was read.

## How it is built

* Offer and contract builder: `assets/js/pages-builder.js` with `assets/builder.css` and `assets/builder-slides.css`, opened inside the app at `#/deals/ID/offer`, `#/deals/ID/contract` and `#/deals/standard`. `sales/` now only redirects old links and keeps the slide images. The first company standard (the price card) is private in `api/sales-standard.php` (opening that address prints nothing) and reaches the builder only through the signed in API; after the CEO saves the standard it lives in the database. The builder code itself carries no prices. `make-standard.js` rebuilds the private file's structure and keeps its values.

* `api/`: PHP. `index.php` is the single entry point (`api/?a=action`). `schema.php` holds the tables and default settings, and `modules/` holds one file per area.
* `assets/`: plain JavaScript, no build step. `core.js` holds the shell, menu, language and helpers; `pages-me.js` and `pages-manage.js` hold the pages.
* SQLite by default, MySQL for production; the same code runs on both.
* Every change is written to the audit log.
