# People of Shiply on AWS Lightsail (the quick way)

This is how People of Shiply was put on its own Lightsail server, people-server, in Stockholm (eu-north-1), at the fixed address 13.53.233.36, opened as https://people.shiply-eg.com. The long guide with every detail is docs/DEPLOY.md; this page is the short path with one script.

## What already exists

* Lightsail server people-server: Ubuntu 24.04, 2 GB plan, eu-north-1a.
* Fixed address people-of-shiply-ip (13.53.233.36) attached to it.
* Ports open: 22 (SSH), 80 and 443 (web).
* SSH key on the CEO's Mac: ~/.ssh/people-of-shiply_rsa (user ubuntu).
* GoDaddy DNS for shiply-eg.com: A record people pointing to 13.53.233.36.

## First install

1. On the Mac, in the people-of-shiply folder (after git pull), copy the files to the server. config.php and the data folder are never copied:

```bash
rsync -az --delete --exclude .git --exclude config.php --include 'data/.htaccess' --exclude 'data/*' -e "ssh -i ~/.ssh/people-of-shiply_rsa" ./ ubuntu@13.53.233.36:/tmp/people/
```

2. Run the setup script on the server:

```bash
ssh -i ~/.ssh/people-of-shiply_rsa ubuntu@13.53.233.36 "sudo bash /tmp/people/tools/server_setup.sh people.shiply-eg.com"
```

It installs Apache, PHP 8.3 and MySQL, makes the database and its password, makes config.php with fresh secrets (data_key and the phone alert keys), sets the background jobs and the nightly backup, gets the HTTPS certificate when the GoDaddy record works, and prints the one time activation code of the first account, ADMIN.

3. Keep a copy of data_key in the password manager. Without it, encrypted fields (national ID, bank account) cannot be read from a backup:

```bash
ssh -i ~/.ssh/people-of-shiply_rsa ubuntu@13.53.233.36 "sudo grep data_key /var/www/people/config.php"
```

4. Open https://people.shiply-eg.com, sign in with code ADMIN and the activation code, choose a password, then follow docs/DEPLOY.md part 8 (add the CEO, two step sign in).

## Updating to a new version

One command on the Mac:

```bash
bash ~/shiply-ia/people-of-shiply/tools/update_server.sh
```

It gets the latest version, makes a backup on the server first, copies the files and runs the setup script again. It is safe to repeat: it never touches config.php, the database password or the data folder, and the database tables update themselves on the next visit.

## Backups

* Every night at 2:17 the system zips the database and all uploads into /var/www/people/data/backups (14 days kept).
* Lightsail takes a full snapshot of the server every night (automatic snapshots add on).
* Copying the nightly zip to Amazon S3 as well is still to do (docs/DEPLOY.md part 10; Lightsail servers need an access key for S3, kept only on the server).

## Email

Company mail is on Zoho Mail. Add mail_from and smtp (Zoho SMTP with the people@ app password) to config.php on the server as in docs/MAIL_SERVER.md step 8, and mail_provider for the Create email button as in step 7.
