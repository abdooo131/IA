# People of Shiply

Shiply's internal system for its own office team. It is written from scratch: the old HR portal's code is not used, only its rules, which became editable default settings.

Shiply's main system (built by Qeema Tech) keeps operations and finance. This system keeps everything about the people. The two are not linked yet; data moves by monthly uploads and handover tasks.

## What works now (phase 1 and 2)

* **Sign in** with employee code and a private password. HR gives each new person a one time activation code, and they choose their own password on first sign in. Five wrong tries lock the code for 15 minutes.
* **Attendance** with location and a selfie. Check in is only accepted inside the office or hub circle (set per site). Field staff can check in anywhere, and their location is recorded. In app reminders arrive before the shift, after it starts, at the final reminder (the manager is told too), and at checkout. Lateness is counted after the grace minutes, and Ramadan hours are supported.
* **Requests** for leave (annual, casual, sick, unpaid and others), overtime, salary advance, letters, attendance correction, work from home, early leave and expenses. They all run through one approval engine whose chains are set in Settings. Leave balances follow the Egyptian Labour Law defaults (15, 21, 30 or 45 days, 7 casual days, at most 2 at a time).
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

* **KPIs:** each person sees their own month. Attendance, new clients won, leads contacted and offers sent are counted by the system. Revenue, shipments, delivery success and tickets are uploaded once a month by HR or finance as a CSV (`code,metric,value,target`) taken from the main system. Managers see their team.
* **Commission (draft plan):** a fixed amount per new client plus a share of new client revenue, paid only above a minimum achievement of target. The numbers live in Settings and are marked as a draft until management agrees.
* **Payroll:** finance prepares a month, the system computes every line (basic, allowances, approved overtime, commission, deductions for unpaid leave, absence and lateness, advance instalments, insurance and income tax for confirmed staff only), finance adds adjustments, then sends it for CEO approval. After approval it is marked paid and exported as CSV for the bank. Rates and tax brackets are in "Rates and rules" and must be confirmed by finance before the first real run.
* **Payslips:** every employee sees their own payslip once the month is paid, and can print it.
* **Job levels:** a draft ladder L1 to L7 editable in Settings and set on each employee.

## Try it on a computer

You need PHP 8.1 or newer with the pdo_sqlite extension.

```bash
cd people-of-shiply
php -S 127.0.0.1:8090
```

Open http://127.0.0.1:8090. The demo data is invented. Every demo account uses the password `shiply123`:

* S-001 CEO, S-002 HR, S-003 Finance, S-004 Sales manager
* S-005 Sales on probation (contract not signed yet), S-006 Sales, S-007 Hub manager, S-008 Support on probation, S-009 System admin

To start over, delete `data/pos.sqlite`.

## Put it on Hostinger

1. Create a MySQL database in hPanel.
2. Upload the `people-of-shiply` folder (for example to `public_html/people`).
3. Copy `config.sample.php` to `config.php` and set:
   * `db` to `['driver' => 'mysql', 'host' => 'localhost', 'name' => '...', 'user' => '...', 'pass' => '...']`
   * `seed_demo` to `false`
   * `cron_key` to a long random string
4. Open the site once. The tables are created automatically, and one account is made: code `ADMIN`, with its activation code written to `data/FIRST_LOGIN.txt`. Read it in the File Manager, sign in, choose a password, then delete the file.
5. Add a cron job every 5 minutes so reminders arrive on time even when nobody has the system open:
   `curl -s "https://YOUR-DOMAIN/people/api/?a=cron&key=YOUR_CRON_KEY"`
6. Use HTTPS. Phones only share location and camera with secure sites.

The `data` folder holds the database (when using SQLite), the uploaded signed copies and the selfies. It is blocked from the web by `data/.htaccess`; keep it in your backups.

## Before going live

* A lawyer reviews every template (Settings is where company details go; templates are stored in the database).
* HR fills in company details, sites with their exact location and radius, holidays, and the approval chains.
* HR adds each employee, prints and signs their contract, uploads it, and hands over their activation code.

## How it is built

* `sales/`: the offer and contract builder used by Deals. `standard.json` is the first company standard; after a sales manager saves the standard it lives in the database. `make-standard.js` rebuilds the file from the builder defaults.

* `api/`: PHP. `index.php` is the single entry point (`api/?a=action`). `schema.php` holds the tables and default settings, and `modules/` holds one file per area.
* `assets/`: plain JavaScript, no build step. `core.js` holds the shell, menu, language and helpers; `pages-me.js` and `pages-manage.js` hold the pages.
* SQLite by default, MySQL for production; the same code runs on both.
* Every change is written to the audit log.
