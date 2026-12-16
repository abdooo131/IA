# Shiply's own email server (about 50 mailboxes)

This guide sets up company mailboxes such as name@shiply-eg.com on your own AWS server, using mailcow (free, open source, runs in Docker). People open their mail in Outlook, on their phone, or in a web page.

The server receives and keeps all mail. Every mail that leaves Shiply (from people's mailboxes and from People of Shiply's notices) is sent through Amazon SES, AWS's own mail sending service. That way you never need to open a support case to unblock port 25, and SES's good reputation helps your mail reach the inbox from day one.

Replace shiply-eg.com everywhere with your real domain.

## Before you start: three things to know

1. Use a separate server for mail, not the People of Shiply server. Mail uses the same web ports (80 and 443) and needs its own memory. Keeping them apart also means a problem in one never takes down the other.
2. AWS blocks outgoing mail on port 25 from EC2. We do not fight that: outgoing mail goes to Amazon SES on port 587, which is open. Incoming mail on port 25 is not blocked.
3. One small form is still needed, but it is not a support case: a new SES account starts in a test mode ("sandbox") where it can only send to addresses you verified, up to 200 a day. In the SES console you press "Request production access" and describe your use (step 4). AWS often answers within a day. Until then you can still set everything up and test with your own addresses.

## Step 1: the server

1. In the AWS console open EC2 and launch an instance:
   * Ubuntu Server 24.04, x86_64 (mailcow does not run on ARM based Graviton types).
   * Size: 16 GB of memory (for example t3.xlarge). mailcow's own documentation asks for at least 6 GB, recommends 8 GB for a small office, and about 16 GB for a company where many people read mail on phones. For 50 people, 16 GB is the safe choice. You can start at 8 GB (t3.large) and grow later.
   * Disk: 100 GB gp3 to start (about 2 GB per person). You can grow it later without losing mail.
2. Allocate an Elastic IP and attach it to the instance. Mail servers must keep the same address forever.
3. Security group, allow inbound:
   * 25 (mail arriving from other servers), 465 and 587 (sending from Outlook and phones), 993 (reading mail, IMAP), 143 (IMAP with STARTTLS), 4190 (mail filters), 80 and 443 (web mail and certificates).
   * 22 (SSH) only from your own office IP.

## Step 2: DNS records (at whoever hosts your domain)

Add these. "Elastic IP" means the address from step 1.

1. A record: mail.shiply-eg.com pointing to the Elastic IP.
2. MX record: shiply-eg.com, priority 10, pointing to mail.shiply-eg.com.
3. SPF (TXT record on shiply-eg.com): `v=spf1 include:amazonses.com -all`
   If another service also sends mail as @shiply-eg.com (for example a newsletter tool), its include goes before -all.
4. DMARC (TXT record on _dmarc.shiply-eg.com): `v=DMARC1; p=quarantine; rua=mailto:postmaster@shiply-eg.com`
5. Autodiscover, so Outlook and phones set themselves up:
   * CNAME autodiscover.shiply-eg.com to mail.shiply-eg.com
   * CNAME autoconfig.shiply-eg.com to mail.shiply-eg.com
6. Amazon SES adds three more records (DKIM) and two for the bounce address in step 4.

## Step 3: install mailcow

Connect to the server with SSH, then run these one at a time.

```bash
sudo apt update && sudo apt upgrade -y
```

```bash
sudo apt install -y git curl
```

```bash
curl -fsSL https://get.docker.com | sudo sh
```

```bash
sudo hostnamectl set-hostname mail.shiply-eg.com
```

```bash
cd /opt && sudo git clone https://github.com/mailcow/mailcow-dockerized
```

```bash
cd /opt/mailcow-dockerized && sudo ./generate_config.sh
```

When it asks for the mail server name, type mail.shiply-eg.com. Accept the other defaults.

```bash
sudo docker compose pull && sudo docker compose up -d
```

After a few minutes open https://mail.shiply-eg.com/admin. The first sign in uses the default login written in the mailcow documentation. Change that password immediately and turn on two step sign in for the admin account.

mailcow gets its own free HTTPS certificate (Let's Encrypt) as soon as the DNS records from step 2 point at the server.

## Step 4: Amazon SES for sending

Use the same AWS region for everything (for example eu-north-1, Stockholm).

1. Open Amazon SES in the AWS console. Identities, Create identity, choose Domain, type shiply-eg.com.
   * Keep "Easy DKIM" on (RSA 2048).
   * Turn on "Use a custom MAIL FROM domain" and type bounce.shiply-eg.com.
2. SES shows you the DNS records to add at your domain host: three CNAME records for DKIM, and for bounce.shiply-eg.com one MX record and one TXT record. Add them exactly as shown. After a few minutes the identity says Verified.
3. Account dashboard, Request production access:
   * Mail type: Transactional.
   * Website: your company site.
   * Use case to write: "Company mail for about 50 staff mailboxes at shiply-eg.com, sent through our own mail server, plus HR system notices (job offers, interview invitations, reminders). Normal business mail only, no marketing or bulk mail. Bounces and complaints are handled; every sender signs in with a password."
   * Until it is approved you can test by verifying your own address under Identities.
4. SMTP settings, Create SMTP credentials. AWS shows an SMTP user name and password once: save them in your password manager. They go only into mailcow and into config.php on the People of Shiply server, never into email or chat.
5. Note the SMTP endpoint shown on the same page, for example email-smtp.eu-north-1.amazonaws.com, port 587.
6. Point mailcow at SES:
   * mailcow admin: Email, Configuration, Routing. Under "Sender dependent transports" add: host `[email-smtp.eu-north-1.amazonaws.com]:587`, with the SES SMTP user name and password.
   * Email, Configuration, Domains, edit shiply-eg.com, and under Relayhost choose the SES transport you just added. Save.
   * From now on all outgoing mail from Shiply mailboxes leaves through SES.

## Step 5: add the domain and mailboxes

1. In the mailcow admin page: Email, Configuration, Domains, Add domain: shiply-eg.com. Set the mailbox count to about 60 and the total size to fit the disk.
2. Mailboxes, Add mailbox: one per person (name@shiply-eg.com), with a quota of about 2 GB each. Give each person a temporary password and ask them to change it on first sign in.
3. Useful shared addresses: hr@, careers@ (for job applications), people@ (the address People of Shiply sends from), postmaster@ (required by the mail rules), info@. Add these as mailboxes or as aliases pointing to the right person.

## Step 6: check the records

1. In mailcow, Domains, press the DNS button next to shiply-eg.com. MX, A and autodiscover lines should be green. (mailcow's own DKIM and SPF lines may show red: that is expected here, because SES signs and sends your mail. Do not add mailcow's SPF over the one from step 2.)
2. In SES, Identities, shiply-eg.com should show DKIM: Successful and MAIL FROM: Successful.

## Step 7: test

1. Send a mail from one of your mailboxes to a Gmail address and to an Outlook.com address. Open it there and check "show original": SPF, DKIM and DMARC should all say PASS.
2. Use a free checker such as mail-tester.com: send a mail to the address it gives you and aim for 9 out of 10 or better.

## Step 8: how people open their email

* **Web page:** https://mail.shiply-eg.com/SOGo, sign in with the full email address and password. Mail, calendar and contacts are all there.
* **Outlook on a computer:** Add account, type the email address and password. Autodiscover fills in the rest. If it asks for settings by hand:
  * Incoming IMAP: mail.shiply-eg.com, port 993, SSL/TLS
  * Outgoing SMTP: mail.shiply-eg.com, port 587, STARTTLS, same email and password
* **iPhone:** Settings, Mail, Accounts, Add Account, Other, Add Mail Account, then the same settings as above.
* **Android:** the Gmail app or the Outlook app, add account, Other (IMAP), then the same settings as above.

## Step 9: connect People of Shiply

People of Shiply sends its notices straight to SES with the same SMTP user from step 4 (the domain is already verified there).

1. Make sure the mailbox people@shiply-eg.com exists (step 5), so replies to notices land somewhere.
2. On the People of Shiply server, in config.php only (never in the database, the screen or git):

```php
'mail_from' => 'people@shiply-eg.com',
'smtp' => ['host' => 'email-smtp.eu-north-1.amazonaws.com', 'port' => 587, 'secure' => 'tls', 'user' => 'THE SES SMTP USER', 'pass' => 'THE SES SMTP PASSWORD'],
'mail_log' => false,
```

3. In People of Shiply open Server check. The email line should be green. Then send yourself a test notice.

## Step 10: backups and updates

* **Backups:** mailcow has its own backup script. Run it every night with cron and copy the result to an S3 bucket, the same way the People of Shiply backup works:

  First give the mail server an IAM role that may write to your backup bucket (EC2, the instance, Actions, Security, Modify IAM role), and install the AWS command line tool:

```bash
sudo snap install aws-cli --classic
```

  Then open the schedule:

```bash
sudo crontab -e
```

Add this line (backs up everything at 3:10 every night and keeps 7 days):

```
10 3 * * * cd /opt/mailcow-dockerized && MAILCOW_BACKUP_LOCATION=/opt/backup ./helper-scripts/backup_and_restore.sh backup all --delete-days 7 && aws s3 sync /opt/backup s3://YOUR-BUCKET/mail-backup
```

  Also turn on daily EBS snapshots for the mail server's disk in the AWS console (Lifecycle Manager).
* **Updates:** once a month, during a quiet hour:

```bash
cd /opt/mailcow-dockerized && sudo ./update.sh
```

## Who looks after it

Running your own mail means someone checks once a week that:

* the mailcow admin page shows all services green,
* the disk is not filling up,
* the last backup is in S3,
* no mailbox is sending strange amounts of mail (a stolen password).

That person can be your system admin. Also look at the SES dashboard once a week: the bounce and complaint rates should stay low (SES warns at 5% bounces and 0.1% complaints). The nightly backup is your safety net.

## Step 11: let People of Shiply make the mailboxes

People of Shiply makes a person's mailbox when HR asks for it, and turns it off when the person leaves (the mailbox and its mail are kept, never deleted). After a candidate becomes an employee, or someone is added directly, their file shows a Work email card with short suggested addresses (first name, first name and the first letter of the last name, and so on, never a number). HR or the CEO picks one or types their own and presses Create email. The temporary password shows once with a Copy button; it is not kept anywhere, and mailcow asks the person to choose their own password at the first sign in.

1. In the mailcow admin page open System, Configuration, Access, API (in some versions: Configuration, API).
2. Open the Read and write API section, turn it on, and in "Allow API access from these IPs" type only the People of Shiply server address: 13.53.233.36. Save. mailcow shows the API key: copy it straight into the next step, never into email or chat.
3. On the People of Shiply server, in config.php only (never in the database, the screen or git):

```php
'mailcow' => ['url' => 'https://mail.shiply-eg.com', 'api_key' => 'THE MAILCOW API KEY', 'domain' => 'shiply-eg.com', 'quota_mb' => 2048, 'enabled' => true],
```

4. Open a new person's file in People of Shiply and press Create email. The mailbox should appear in the mailcow admin page under Email, Configuration, Mailboxes.

If mailcow is off or does not answer, hiring still works: the card says so, nothing is saved, and HR presses Create email again later. The Contacts missing page lists everyone still without a work email. If a leaver's mailbox cannot be turned off at that moment, HR is told and the system tries again by itself every few minutes. To stop it all, set 'enabled' => false.

If the key ever leaks, delete it in mailcow (step 2), make a new one and put the new one in config.php.
