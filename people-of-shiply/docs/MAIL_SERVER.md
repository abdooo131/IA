# Shiply's own email server (about 50 mailboxes)

This guide sets up company mailboxes such as name@shiply-eg.com on your own AWS server, using mailcow (free, open source, runs in Docker). People open their mail in Outlook, on their phone, or in a web page. People of Shiply then sends its notices (offers, interview invitations, reminders) through the same server.

Replace shiply-eg.com everywhere with your real domain.

## Before you start: three things to know

1. Use a separate server for mail, not the People of Shiply server. Mail uses the same web ports (80 and 443) and needs its own memory. Keeping them apart also means a problem in one never takes down the other.
2. AWS blocks outgoing mail on port 25 for every new account. You must ask AWS to lift it (step 4). They usually answer within 48 hours, but they can say no. If they refuse, the fallback is in step 4 too.
3. A brand new mail server has no reputation yet. For the first two or three weeks, Gmail and Outlook may put some of your mail in spam. Following every DNS step below and sending normal amounts of mail fixes this over time.

## Step 1: the server

1. In the AWS console open EC2 and launch an instance:
   * Ubuntu Server 24.04, x86_64 (mailcow does not run on ARM based Graviton types).
   * Size: 16 GB of memory (for example t3.xlarge). mailcow's own documentation asks for at least 6 GB, recommends 8 GB for a small office, and about 16 GB for a company where many people read mail on phones. For 50 people, 16 GB is the safe choice. You can start at 8 GB (t3.large) and grow later.
   * Disk: 100 GB gp3 to start (about 2 GB per person). You can grow it later without losing mail.
2. Allocate an Elastic IP and attach it to the instance. Mail servers must keep the same address forever.
3. Security group, allow inbound:
   * 25 (mail from other servers), 465 and 587 (sending from Outlook and phones), 993 (reading mail, IMAP), 143 (IMAP with STARTTLS), 4190 (mail filters), 80 and 443 (web mail and certificates).
   * 22 (SSH) only from your own office IP.

## Step 2: DNS records (at whoever hosts your domain)

Add these. "Elastic IP" means the address from step 1.

1. A record: mail.shiply-eg.com pointing to the Elastic IP.
2. MX record: shiply-eg.com, priority 10, pointing to mail.shiply-eg.com.
3. SPF (TXT record on shiply-eg.com): `v=spf1 mx -all`
   If another service also sends mail as @shiply-eg.com (for example a newsletter tool), its include goes before -all.
4. DMARC (TXT record on _dmarc.shiply-eg.com): `v=DMARC1; p=quarantine; rua=mailto:postmaster@shiply-eg.com`
5. Autodiscover, so Outlook and phones set themselves up:
   * CNAME autodiscover.shiply-eg.com to mail.shiply-eg.com
   * CNAME autoconfig.shiply-eg.com to mail.shiply-eg.com
6. DKIM comes in step 6, after mailcow is installed.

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

## Step 4: ask AWS to allow sending mail

1. In the AWS console, search for "Request to remove email sending limitations" (it is in the Support area) and fill it in for the region your mail server is in.
2. In the same form ask for reverse DNS: Elastic IP to mail.shiply-eg.com. Gmail and Outlook check this.
3. Use case to write: "Company mail server for about 50 staff mailboxes of shiply-eg.com, normal business mail only, no bulk or marketing mail. SPF, DKIM and DMARC are set up, outgoing mail needs authentication, and the server limits sending per mailbox."
4. Wait for the answer (up to 48 hours).

If AWS says no: keep the same mailcow server for receiving and reading mail, and send outgoing mail through Amazon SES (AWS's own mail sending service). In mailcow this is called a relay host: Configuration, Routing, add the SES SMTP address with the SES SMTP user, then select it for the domain. Mail still comes from @shiply-eg.com and people notice no difference.

## Step 5: add the domain and mailboxes

1. In the mailcow admin page: Email, Configuration, Domains, Add domain: shiply-eg.com. Set the mailbox count to about 60 and the total size to fit the disk.
2. Mailboxes, Add mailbox: one per person (name@shiply-eg.com), with a quota of about 2 GB each. Give each person a temporary password and ask them to change it on first sign in.
3. Useful shared addresses: hr@, careers@ (for job applications), people@ (the address People of Shiply sends from), postmaster@ (required by the mail rules), info@. Add these as mailboxes or as aliases pointing to the right person.

## Step 6: DKIM (signs your mail so it is trusted)

1. In mailcow: Configuration, ARC/DKIM keys. Select shiply-eg.com, key length 2048, and press Add.
2. It shows a TXT record. Add it in DNS as dkim._domainkey.shiply-eg.com with exactly that value.
3. In mailcow, Domains, press the DNS button next to shiply-eg.com. Every line should be green. Fix any red line before going on.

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

1. Make sure the mailbox people@shiply-eg.com exists (step 5).
2. On the People of Shiply server, in config.php only (never in the database, the screen or git):

```php
'mail_from' => 'people@shiply-eg.com',
'smtp' => ['host' => 'mail.shiply-eg.com', 'port' => 587, 'secure' => 'tls', 'user' => 'people@shiply-eg.com', 'pass' => 'THE MAILBOX PASSWORD'],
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

That person can be your system admin. If mail ever breaks badly, step 4's Amazon SES fallback and the nightly backup are your safety net.

## Later (optional)

People of Shiply can create the mailbox automatically when HR turns a candidate into an employee, and turn it off when someone leaves, using mailcow's API. That needs an API key from the mailcow admin page, stored only in config.php. Ask when you want it.
