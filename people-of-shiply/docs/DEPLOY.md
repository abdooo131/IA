# Putting People of Shiply on Hostinger

This guide takes the system from a zip on your laptop to a live site that staff can use, on Hostinger shared hosting (hPanel). Follow the parts in order. Every command can be pasted as it is after you change the example names (`u123456789`, `shiply-eg.com`, `people`).

In the examples the site lives at `https://shiply-eg.com/people`, the files are in `/home/u123456789/domains/shiply-eg.com/public_html/people`, and that folder is called "the site folder".

## 1. What the server needs

* PHP 8.2 or 8.3 (tested on 8.3). In hPanel: Advanced, PHP Configuration, PHP version.
* PHP extensions, all switched on in the same screen: `pdo_mysql`, `mbstring`, `fileinfo`, `json`, `openssl`, `sodium`, `curl`, `zip`, `session`. Optional: `ftp` (to copy backups to another server by FTP) and `ssh2` (by SFTP; Hostinger shared hosting usually does not offer it).
* A MySQL database (part 3).
* HTTPS on the domain (hPanel: Security, SSL). Sign in cookies are marked secure when the site is on HTTPS.
* SSH access is handy for running the tools by hand (hPanel: Advanced, SSH Access). Everything except a restore can also be done with the cron screen and the File Manager.

## 2. Upload the files

1. On your laptop, make a zip of the `people-of-shiply` folder **without** `config.php` and without anything inside `data/` except `data/.htaccess`.
2. In hPanel open File Manager, go to `public_html`, make a folder `people`, upload the zip into it and extract it there.
3. Check that these protection files arrived (File Manager hides files that start with a dot unless you turn on "show hidden files"): `.htaccess` in the site folder, `data/.htaccess`, `api/modules/.htaccess`, `tools/.htaccess`.
4. Make sure `data/` can be written by PHP (permissions 755 for folders is the Hostinger default and works).

## 3. Create the MySQL database

1. hPanel: Databases, MySQL Databases.
2. Create a database (for example `u123456789_people`), a user (`u123456789_people`) and a long password. Hostinger shows the full names with the account prefix: copy them exactly.
3. The host is `localhost`.
4. Nothing else is needed: the system creates its own tables on the first visit, in `utf8mb4`.

## 4. Make config.php

Copy `config.sample.php` to `config.php` in the site folder (File Manager: right click, Copy, then rename) and fill it in. `config.php` is never committed to git and never sent to anyone. Every key:

* `db`: for Hostinger use `['driver' => 'mysql', 'host' => 'localhost', 'name' => 'u123456789_people', 'user' => 'u123456789_people', 'pass' => 'the password from part 3']`. SQLite (`'driver' => 'sqlite'`) is for trying the system on a laptop.
* `timezone`: `Africa/Cairo`. Attendance, lateness and every date use it.
* `session_idle_minutes`: how long a signed in person can stay idle before signing in again (120).
* `seed_demo`: **must be `false` on the real server.** When it is true an empty database is filled with invented demo people who all have the password shiply123. When it is false an empty database starts with one admin account (part 6).
* `cron_key`: leave empty. The server cron runs `api/cron.php` directly (part 7). Only if you ever need to start the background jobs from a web address, put a long random string here and call `https://shiply-eg.com/people/api/?a=cron&key=THAT_STRING`.
* `app_url`: the address people open, `https://shiply-eg.com/people`. Used in links inside Slack and email notices, and by the server check to test the protection of `data/`.
* `data_key`: **the key that encrypts private fields** (national ID, bank account and similar) in the database. Make it once with `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` (or any password generator, 64 characters), put it only in `config.php`, and keep a copy somewhere safe outside the server (the CEO's password manager). If it is lost, the encrypted fields cannot be read again, and a backup can only be restored on a server with the same key. Never change it once real data is in.
* `slack_token`: optional. A Slack bot token (starts with `xoxb`) with the scopes `chat:write` and `users:read.email`, so every notification also arrives as a Slack direct message. Put it only in `config.php`, then turn Slack on in Settings and send yourself the test message.
* `mail_from`: optional. A mailbox on your domain (for example `people@shiply-eg.com`) used with PHP's own mail function.
* `smtp`: optional, the better way to send email. For a Hostinger mailbox: `['host' => 'smtp.hostinger.com', 'port' => 465, 'secure' => 'ssl', 'user' => 'people@shiply-eg.com', 'pass' => 'the mailbox password']`. The password goes only in `config.php`.
* `mail_log`: `false` on the real server. When true, every email that would be sent is written to `data/mail.log` instead (for testing; nothing leaves the server).
* `backup`: where backups go and for how long they stay: `['dir' => __DIR__ . '/data/backups', 'keep_days' => 14, 'copy_to' => null]`. See part 8 for `copy_to`.
* `debug`: `false` on the real server (true shows internal error messages to users).

When email is set up (`smtp` or `mail_from`), each person sees "Also email me important notifications" in My file and chooses for themselves. Only important notices are emailed: approvals, requests, documents, papers, cases, pay and policies. Daily attendance and CRM reminders stay in the app. If email is not set up, the option is hidden. Web push notifications (to a phone's lock screen) are not part of this system.

## 5. Check that private files cannot be downloaded

The `data/` folder holds the uploaded scans and receipts (and the database when SQLite is used), so it must never be served. The site's `.htaccess` files block it. Hostinger runs LiteSpeed, which reads them. Check from any computer:

```
curl -s -o /dev/null -w "%{http_code}\n" https://shiply-eg.com/people/data/.htaccess
curl -s -o /dev/null -w "%{http_code}\n" https://shiply-eg.com/people/data/FIRST_LOGIN.txt
curl -s -o /dev/null -w "%{http_code}\n" https://shiply-eg.com/people/data/uploads/
curl -s -o /dev/null -w "%{http_code}\n" https://shiply-eg.com/people/config.php
curl -s -o /dev/null -w "%{http_code}\n" https://shiply-eg.com/people/tools/backup.php
curl -s -o /dev/null -w "%{http_code}\n" https://shiply-eg.com/people/api/cron.php
curl -s -o /dev/null -w "%{http_code}\n" https://shiply-eg.com/people/docs/DEPLOY.md
```

Every line must print `403` or `404`. A `200` means the protection is not working: stop and fix it before anyone uploads a paper. The Server check page (part 9) runs the same test from the server itself by writing a small test file into `data/` and trying to download it.

If your host ever ignores `.htaccess`, the fallback is to move the data out of the web root: make `/home/u123456789/people-data`, move the contents of `data/` there, delete the empty `data/` folder and replace it with a link (`ln -s /home/u123456789/people-data data` over SSH). Then run the curl checks again.

## 6. First sign in (the CEO)

1. Open `https://shiply-eg.com/people` once. The tables are created on this first visit.
2. Because `seed_demo` is false, the system makes one account, code `ADMIN`, and writes its one time activation code into `data/FIRST_LOGIN.txt`. Open that file in File Manager (it cannot be downloaded from the web).
3. Sign in with code `ADMIN` and the activation code as the password. You are asked to choose a real password.
4. Go to Employees, add the CEO with role CEO (only the very first CEO can be created this way), and give the CEO their activation code in person.
5. The CEO signs in with their code and the activation code, chooses a password, and from then on adds HR, finance and everyone else.
6. **Delete `data/FIRST_LOGIN.txt`.** The Server check page warns while it is still there.
7. The CEO decides whether the `ADMIN` account stays (for the IT person) or is closed.

## 7. Background jobs on a schedule (cron)

Reminders, approval escalations, probation alerts, paper expiry and discipline checks run as background jobs. Page loads also run them (at most every 5 minutes) so nothing stops if the cron is missing, but at night or on a quiet weekend nobody opens a page, so set the cron.

hPanel: Advanced, Cron Jobs, Custom. Add this command to run every 10 minutes:

```
*/10 * * * * /usr/bin/php /home/u123456789/domains/shiply-eg.com/public_html/people/api/cron.php >/dev/null 2>&1
```

In the hPanel form, the schedule part (`*/10 * * * *`) goes in the time fields (minute `*/10`, every other field `*`) and the rest in the command box. If hPanel shows a different PHP path for your PHP version (for example `/opt/alt/php83/usr/bin/php`), use that one. `api/cron.php` refuses to run from the web; it only runs from the command line. Two runs never overlap.

To check it works: wait 10 minutes, open the Server check page; the line "Background jobs run by the server cron" shows the last run time "by cron".

## 8. Daily backup

`tools/backup.php` makes one zip with the whole database and every uploaded file (scans, receipts, signed documents), plus a `manifest.json` with the row counts. It keeps the last 14 days (`keep_days`) in `data/backups` and deletes older ones.

Add a second cron job, once a day at night:

```
17 2 * * * /usr/bin/php /home/u123456789/domains/shiply-eg.com/public_html/people/tools/backup.php --quiet
```

A backup that stays on the same server does not survive the server being lost. Set `copy_to` in `config.php` to send each backup to a second place:

* another folder (for example a different Hostinger account mounted on the same machine): `'copy_to' => ['type' => 'folder', 'path' => '/home/u123456789/backups-people']`
* another server by FTP or FTPS: `'copy_to' => ['type' => 'ftp', 'host' => 'backup.example.com', 'user' => '...', 'pass' => '...', 'path' => '/people', 'ssl' => true]`
* SFTP, only if the `ssh2` extension exists: `'copy_to' => ['type' => 'sftp', 'host' => '...', 'port' => 22, 'user' => '...', 'pass' => '...', 'path' => '/backups/people']`

Those passwords go only in `config.php`. Besides that, once a month download the newest zip from `data/backups` with File Manager and keep it on the company drive.

The database is dumped by PHP itself (no `mysqldump` needed, which shared hosting often blocks). On SQLite the copy is made with `VACUUM INTO`, which is safe while people use the site.

### Restore

```
php tools/restore.php data/backups/pos-20261215-021700.zip
```

It shows what the backup holds, asks you to type `RESTORE`, then:

1. makes a safety backup of the current state (`pos-...-before-restore.zip`),
2. checks the backup's database before touching anything,
3. replaces the database and the `data/uploads` folder (the old SQLite file and the old uploads folder are kept next to the new ones with a `.replaced-<time>` name until you delete them).

The server you restore on must have the same `data_key` in `config.php` as the server the backup came from.

### Test restore (do this before going live, then every 3 months)

1. In hPanel create a second database `u123456789_peopletest` and a second folder `public_html/people-test` with a copy of the code.
2. Give `people-test` its own `config.php`: the test database, the **same** `data_key`, `seed_demo` false, `app_url` `https://shiply-eg.com/people-test`.
3. Copy the newest backup zip into `people-test/data/backups/` and run, over SSH: `php tools/restore.php data/backups/THE_ZIP.zip --yes` inside `people-test`.
4. Open `https://shiply-eg.com/people-test`, sign in as yourself, and compare with the live site: the number of employees, a few requests with their attachments, a paper scan, a payslip. The row counts printed by the restore must match the backup's manifest.
5. Write the date and the result in the go live notes, then delete the `people-test` folder and its database (a test copy holds real personal data).

The restore was proven on SQLite on a laptop: backup, delete the database and the uploads, restore, sign in, same people, same requests, the same receipt opens. On MySQL the same scripts are used but have not been run against a real MySQL server yet: the first test restore on Hostinger is that proof.

## 9. Server check

Signed in as the CEO or the admin, open Admin, Server check. It lists:

* the PHP version and every extension the system needs,
* whether `data/`, `data/uploads` and the backup folder can be written,
* whether `config.php` exists and which keys are filled in (never their values),
* demo data, debug and mail log switched off,
* when the background jobs last ran and whether by the cron,
* when the last backup was made,
* HTTPS,
* whether `data/` and `config.php` can be downloaded from the web (it writes a test file and fetches it from the site's own address).

The same list from the command line, with the web test against the real address: `php tools/check.php https://shiply-eg.com/people`. It ends with the number of problems to fix.

## 10. Updating to a new version

1. Run a backup by hand: `php tools/backup.php`.
2. Upload the new files over the old ones (never overwrite `config.php` or `data/`).
3. Open the site once: database changes are applied on the first visit.
4. Open Server check.

## 11. Go live checklist

* PHP 8.2 or 8.3 with every extension on the Server check page marked OK.
* MySQL database created; `config.php` filled in; `seed_demo` false; `debug` false; `mail_log` false.
* `data_key` generated, in `config.php`, and a copy kept safely outside the server.
* `app_url` set to the real https address.
* The curl checks in part 5 all print 403 or 404, and the Server check line for `data/` says it cannot be downloaded.
* First sign in done, the CEO account created and used, `data/FIRST_LOGIN.txt` deleted.
* Both cron jobs added; Server check shows the background jobs ran "by cron".
* A backup made, `copy_to` set (or the monthly download agreed), and a test restore done on `people-test`.
* Slack token and email set up if wanted, and a test notification received.
* Settings reviewed by HR and the CEO: leave rules, approval chains, reminder and escalation days, sick note rule, public holidays, sites.
* Policies published and the work rules policy published by the CEO.
* Every employee added with the right manager, role, schedule and site, and given their activation code.
