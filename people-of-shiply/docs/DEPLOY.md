# Putting People of Shiply on the AWS server

This guide takes the system from this repository to a live site that staff open on their phones and laptops, on one AWS server running Ubuntu. Follow the parts in order. Every command can be pasted as it is after you change the example names.

The examples use:

* the address `https://people.shiply-eg.com` (a subdomain of your own domain),
* the site folder `/var/www/people` (the `people-of-shiply` folder of this repository),
* the Linux user `ubuntu` (the default on AWS Ubuntu servers).

The older guide for Hostinger shared hosting is kept in `docs/DEPLOY_HOSTINGER.md` in case it is ever needed.

## 1. The server on AWS

If the server already exists, check that it matches this list and skip to part 2.

1. **Machine.** In the AWS console open EC2 (or Lightsail, which is simpler and cheaper for one server). Choose Ubuntu Server 24.04 LTS. A small size is enough for a company of under 200 people: 2 GB of memory (EC2 `t3.small`, or the Lightsail 2 GB plan). Give it at least 30 GB of disk; scans of papers and receipts take space.
2. **Region.** Europe (Frankfurt) `eu-central-1` or Middle East (Bahrain) `me-south-1` are the closest to Cairo.
3. **Fixed address.** Attach an Elastic IP (EC2) or a Static IP (Lightsail) so the address never changes when the server restarts.
4. **Firewall (security group).** Open only:
   * 22 (SSH), and only from your office or home IP address, not from everywhere,
   * 80 (HTTP), from everywhere, needed for the certificate and to redirect to HTTPS,
   * 443 (HTTPS), from everywhere.
   Never open 3306 (MySQL) to the internet.
5. **DNS.** Where your domain is managed (Route 53, Cloudflare or the registrar), add an `A` record: `people` pointing to the fixed IP address. Wait until `ping people.shiply-eg.com` answers with that address.
6. **SSH key.** Keep the `.pem` key file AWS gave you in a safe place. Sign in with:

```bash
ssh -i ~/keys/shiply-aws.pem ubuntu@people.shiply-eg.com
```

## 2. Install the software

Ubuntu 24.04 comes with PHP 8.3, which is the version the system is tested on. Apache is used because the system's protection files (`.htaccess`) are written for it.

```bash
sudo apt update && sudo apt upgrade -y
```

```bash
sudo apt install -y apache2 libapache2-mod-php php-mysql php-sqlite3 php-mbstring php-curl php-zip php-xml php-gd php-intl mysql-server certbot python3-certbot-apache unattended-upgrades git
```

`sodium`, `openssl`, `fileinfo`, `json` and sessions are already built into Ubuntu's PHP. Turn on the Apache modules the system uses, and switch on automatic security updates:

```bash
sudo a2enmod rewrite headers expires && sudo systemctl restart apache2
```

```bash
sudo dpkg-reconfigure -plow unattended-upgrades
```

Set the server's clock to Cairo, so cron times and log times read naturally (the system itself always uses Cairo time from `config.php`):

```bash
sudo timedatectl set-timezone Africa/Cairo
```

## 3. Put the files on the server

```bash
sudo mkdir -p /var/www && cd /var/www
```

```bash
sudo git clone --branch claude/youthful-brahmagupta-nr53u2 https://github.com/abdooo131/IA.git ia-repo
```

```bash
sudo ln -s /var/www/ia-repo/people-of-shiply /var/www/people
```

The repository is private, so git will ask for a GitHub sign in; use a GitHub personal access token with read access as the password. If you prefer, copy a zip of the `people-of-shiply` folder instead (without `config.php` and without anything in `data/` except `data/.htaccess`).

Give the web server ownership of the data folder only. Everything else stays read only for it:

```bash
sudo chown -R root:root /var/www/ia-repo && sudo chown -R www-data:www-data /var/www/people/data && sudo chmod 750 /var/www/people/data
```

## 4. The MySQL database

```bash
sudo mysql
```

Inside MySQL, paste this after choosing a long password (keep it in your password manager):

```sql
CREATE DATABASE people CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'people'@'localhost' IDENTIFIED BY 'THE_LONG_PASSWORD';
GRANT ALL PRIVILEGES ON people.* TO 'people'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

MySQL on Ubuntu only listens on the server itself, which is what we want. The system creates its own tables on the first visit.

If you would rather use Amazon RDS (a managed database with its own backups), create a MySQL 8 instance in the same region and network, allow port 3306 only from the server's security group, and use its endpoint as `host` in part 6. For one small company the database on the same server is enough, and the system's own daily backup (part 10) covers it.

## 5. Apache site and HTTPS

Create the site file:

```bash
sudo nano /etc/apache2/sites-available/people.conf
```

Paste:

```apache
<VirtualHost *:80>
  ServerName people.shiply-eg.com
  DocumentRoot /var/www/people
  <Directory /var/www/people>
    Options -Indexes +FollowSymLinks
    AllowOverride All
    Require all granted
  </Directory>
  # uploads of scans and photos
  LimitRequestBody 26214400
  ErrorLog ${APACHE_LOG_DIR}/people-error.log
  CustomLog ${APACHE_LOG_DIR}/people-access.log combined
</VirtualHost>
```

`AllowOverride All` matters: without it Apache ignores the `.htaccess` files that keep `data/`, `config.php` and the internal folders private.

Switch the site on and the default page off:

```bash
sudo a2ensite people && sudo a2dissite 000-default && sudo systemctl reload apache2
```

Get the free HTTPS certificate (Let's Encrypt). Choose to redirect HTTP to HTTPS when asked:

```bash
sudo certbot --apache -d people.shiply-eg.com
```

The certificate renews itself. HTTPS is required: phones only allow installing the app and receiving phone alerts on HTTPS, and sign in cookies are only sent over HTTPS.

Raise PHP's upload limits to match (scans and selfies):

```bash
sudo sed -i 's/^upload_max_filesize.*/upload_max_filesize = 20M/; s/^post_max_size.*/post_max_size = 25M/; s/^expose_php.*/expose_php = Off/' /etc/php/8.3/apache2/php.ini && sudo systemctl restart apache2
```

## 6. config.php

```bash
cd /var/www/people && sudo cp config.sample.php config.php && sudo chown root:www-data config.php && sudo chmod 640 config.php
```

Make the secrets first. Each command prints one value; paste each into `config.php` and also keep a copy in your password manager:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

```bash
php api/tools/vapid_keys.php mailto:hr@shiply-eg.com
```

Then edit:

```bash
sudo nano /var/www/people/config.php
```

Every key:

* `db`: `['driver' => 'mysql', 'host' => 'localhost', 'name' => 'people', 'user' => 'people', 'pass' => 'THE_LONG_PASSWORD']`.
* `timezone`: `Africa/Cairo`.
* `session_idle_minutes`: how long a signed in person can stay idle (120).
* `seed_demo`: **`false`**. When true an empty database is filled with invented demo people who all have the password shiply123.
* `cron_key`: leave empty; the cron in part 9 runs the jobs directly.
* `app_url`: `https://people.shiply-eg.com`. Used in the links inside Slack messages, emails and phone alerts. Without it email links do not open.
* `data_key`: **the first value you made above.** It encrypts national ID and bank account numbers. If it is lost those fields cannot be read again, and a backup can only be restored on a server with the same key. Never change it once real data is in.
* `vapid_subject`, `vapid_public`, `vapid_private_pem`: the three lines printed by `vapid_keys.php`, for phone alerts. The private key is a secret. Never change these keys after staff have turned on alerts, or every phone has to turn them on again.
* `slack_token`: optional, a Slack bot token (starts with `xoxb`) with the scopes `chat:write` and `users:read.email`. Then turn Slack on in Settings and send yourself the test message.
* `smtp`: for email notices. AWS blocks normal email sending on port 25, so use a mailbox's SMTP on port 465 or 587:
  * Zoho Mail, Shiply's choice (docs/MAIL_SERVER.md step 8): `['host' => 'smtppro.zoho.eu', 'port' => 465, 'secure' => 'ssl', 'user' => 'people@shiply-eg.com', 'pass' => 'an app password']`
  * Google Workspace: `['host' => 'smtp.gmail.com', 'port' => 465, 'secure' => 'ssl', 'user' => 'people@shiply-eg.com', 'pass' => 'an app password']`
  * Amazon SES (after verifying the domain): `['host' => 'email-smtp.eu-central-1.amazonaws.com', 'port' => 587, 'secure' => 'tls', 'user' => 'SES SMTP user', 'pass' => 'SES SMTP password']`
  * Any other mailbox provider: its SMTP host, port and password.
* `mail_from`: the sender address, for example `people@shiply-eg.com`. With Zoho it must be the smtp user or one of its aliases.
* `mail_provider`: the Create email button on a person's file, through the Zoho Mail API (docs/MAIL_SERVER.md step 7). Leave out until Zoho is ready.
* `mail_log`: **`false`**. When true, emails are written to `data/mail.log` instead of being sent.
* `backup`: `['dir' => __DIR__ . '/data/backups', 'keep_days' => 14, 'copy_to' => null]`. Part 10 sends copies off the server.
* `push_hosts`: leave out. Phone alerts are only sent to the real push services of Google, Mozilla, Apple and Microsoft.
* `debug`: **`false`**.

Passwords, keys and tokens live only in this file on the server. Never paste them in Slack, email, a chat or a commit.

## 7. Check that private files cannot be downloaded

From your own computer:

```bash
for p in data/.htaccess data/FIRST_LOGIN.txt data/uploads/ config.php tools/backup.php api/cron.php api/tools/vapid_keys.php docs/DEPLOY.md CHECKLIST.md; do echo "$(curl -s -o /dev/null -w '%{http_code}' https://people.shiply-eg.com/$p) $p"; done
```

Every line must start with `403` or `404`. A `200` means the protection is not working (usually `AllowOverride All` is missing in part 5): fix it before anyone uploads a paper.

## 8. First sign in

1. Open `https://people.shiply-eg.com` once. The tables are created on this first visit.
2. Because `seed_demo` is false, the system makes one account, code `ADMIN`, and writes its one time activation code into `data/FIRST_LOGIN.txt`. Read it on the server:

```bash
sudo cat /var/www/people/data/FIRST_LOGIN.txt
```

3. Sign in with code `ADMIN` and that activation code, and choose a real password.
4. Go to Employees, add the CEO with role CEO, and note the CEO's activation code.
5. The CEO signs in, chooses a password, turns on two step sign in (My file, Security), and from then on adds HR, finance and everyone else.
6. Delete the file:

```bash
sudo rm /var/www/people/data/FIRST_LOGIN.txt
```

7. The CEO decides whether the `ADMIN` account stays for the IT person or is closed.

## 9. Background jobs (cron)

Reminders, escalations, probation alerts, paper expiry, the Speak up digest, discipline checks, scheduled emails and delayed phone alerts run as background jobs. Add two lines to the web server user's cron:

```bash
sudo crontab -u www-data -e
```

```
*/5 * * * * /usr/bin/php /var/www/people/api/cron.php >/dev/null 2>&1
17 2 * * * /usr/bin/php /var/www/people/tools/backup.php --quiet
```

The first runs the jobs every 5 minutes, the second makes the daily backup at 2:17 at night. `api/cron.php` refuses to run from the web, and two runs never overlap. After 10 minutes, the Server check page shows the jobs ran "by cron".

## 10. Backups, kept off the server

`tools/backup.php` makes one zip with the whole database and every uploaded file, keeps 14 days of them in `data/backups`, and deletes older ones. A backup on the same server does not survive the server being lost, so copy each one to Amazon S3 as well:

1. In the AWS console create an S3 bucket, for example `shiply-people-backups`, in the same region. Keep "Block all public access" on. Turn on versioning, and add a lifecycle rule that deletes objects after 180 days.
2. In IAM create a role for the server with permission to write only to that bucket (`s3:PutObject` and `s3:ListBucket` on `arn:aws:s3:::shiply-people-backups` and `/*`), and attach the role to the server (EC2: Actions, Security, Modify IAM role). No access keys are stored on the server this way.
3. Install the AWS command line tool and add a third cron line that copies the backups each morning:

```bash
sudo snap install aws-cli --classic
```

```bash
sudo crontab -u www-data -e
```

```
47 2 * * * /snap/bin/aws s3 sync /var/www/people/data/backups s3://shiply-people-backups/people --only-show-errors
```

On Lightsail (which has no IAM role for the machine), make an IAM user with the same bucket only permission, and run `sudo -u www-data aws configure` once with its keys.

Also turn on automatic snapshots of the whole disk (EC2: Data Lifecycle Manager, or Lightsail: Snapshots, Automatic) for one week. Snapshots bring back the whole server; the zip backups bring back the data even on a new server.

### Restore

```bash
cd /var/www/people && sudo -u www-data php tools/restore.php data/backups/pos-20261215-021700.zip
```

It shows what the backup holds, asks you to type `RESTORE`, makes a safety backup of the current state first, checks the backup, then replaces the database and the uploads. The server you restore on must have the same `data_key` in `config.php`.

To restore from S3 onto a new server, first copy the zip down with `aws s3 cp s3://shiply-people-backups/people/THE_ZIP.zip data/backups/`.

### A database only copy with mysqldump (optional)

The zip above is the backup to rely on: it holds the database and the uploaded files together. If you also want a plain MySQL copy (for example before an update), this works with the `people` user from part 4. `--no-tablespaces` is needed because that user does not have the PROCESS privilege, and `--single-transaction` copies every table at the same moment without stopping the site:

```bash
mysqldump --single-transaction --no-tablespaces --default-character-set=utf8mb4 -u people -p people > /home/ubuntu/people-$(date +%Y%m%d).sql
```

To load it into an empty database (never into the live one while people use it): `sudo mysql --default-character-set=utf8mb4 peopletest < /home/ubuntu/people-20261216.sql` (the test database of "Test restore" below). This copy has no uploaded files, and it holds personal data: delete it when you are done.

### Test restore (before going live, then every 3 months)

1. On the same server make a second database `peopletest` (part 4 with a different name) and a second site folder `/var/www/people-test` with a copy of the code and its own `config.php`: the test database, the **same** `data_key`, `seed_demo` false.
2. Copy the newest backup zip into `people-test/data/backups/` and run `sudo -u www-data php tools/restore.php data/backups/THE_ZIP.zip --yes` inside `people-test`.
3. Run the system there with PHP's own small server, reachable only through your SSH connection:

```bash
cd /var/www/people-test && sudo -u www-data php -S 127.0.0.1:8099
```

   and from your own computer `ssh -i ~/keys/shiply-aws.pem -L 8099:127.0.0.1:8099 ubuntu@people.shiply-eg.com`, then open `http://localhost:8099`.
4. Sign in as yourself and compare with the live site: number of people, a few requests with their attachments, a paper scan, a payslip. The row counts printed by the restore must match the backup's manifest.
5. Write the date and the result in the go live notes, then delete `/var/www/people-test` and the `peopletest` database (a test copy holds real personal data).

## 11. Server check

Signed in as the CEO or the admin, open Admin, Server check. It lists the PHP version and extensions, whether the data folders can be written, which `config.php` keys are filled in (never their values), whether demo data, debug and the mail log are off, when the background jobs and the last backup ran, HTTPS, and whether `data/` and `config.php` can be downloaded from the web. The same list from the command line:

```bash
cd /var/www/people && sudo -u www-data php tools/check.php https://people.shiply-eg.com
```

It ends with the number of problems to fix.

## 12. Updating to a new version

```bash
cd /var/www/people && sudo -u www-data php tools/backup.php
```

```bash
cd /var/www/ia-repo && sudo git pull
```

Then open the site once (database changes are applied on the first visit) and open Server check. `config.php` and `data/` are never in git, so a pull never touches them. Phones pick up the new version the next time the app is opened.

## 13. Keeping the server safe

* SSH only with the key, only from your IP addresses (part 1). Password sign in to SSH is off by default on AWS Ubuntu; keep it off.
* Automatic security updates are on (part 2). Restart the server once a month for kernel updates: `sudo reboot`.
* Turn on a billing alarm in AWS so an unexpected cost is noticed.
* Give the AWS root account two step sign in, and use a separate IAM user for daily console work.
* Look at `/var/log/apache2/people-error.log` if something misbehaves.

## 14. Go live checklist

* Server on Ubuntu 24.04 with a fixed IP, firewall open only on 22 (your IP), 80 and 443.
* `people.shiply-eg.com` points to it and HTTPS works with a redirect from HTTP.
* `config.php` filled in: MySQL, `app_url`, `data_key`, the three VAPID lines, `seed_demo` false, `debug` false, `mail_log` false. A copy of `data_key` and the VAPID private key kept in the password manager.
* The curl check in part 7 prints only 403 or 404.
* First sign in done, CEO account created with two step sign in on, `data/FIRST_LOGIN.txt` deleted.
* The cron lines added; Server check shows the jobs ran "by cron" and a backup exists.
* Backups reach S3, disk snapshots are on, and a test restore was done.
* Email set up and a test notice received; Slack connected if wanted.
* On a phone: open the address, add it to the home screen, turn on phone alerts in My file, and receive the test alert.
* Settings reviewed by HR and the CEO: leave rules, approval chains, reminder and escalation days, sick note rule, public holidays, sites, go live date.
* Policies agreed and published by the CEO, including the work rules.
* Every employee added with the right manager, role, schedule and site, and given their activation code.
