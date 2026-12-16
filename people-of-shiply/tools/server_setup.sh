#!/bin/bash
# One time setup of People of Shiply on a fresh Ubuntu 24.04 server (AWS Lightsail or EC2).
# Run on the server as: sudo bash /tmp/people/tools/server_setup.sh people.shiply-eg.com you@shiply-eg.com
#   1st argument: the address people will open (its DNS A record must already point to this server for HTTPS)
#   2nd argument: optional email for the HTTPS certificate expiry notices
# The files must already be copied to /tmp/people (see docs/DEPLOY_LIGHTSAIL.md).
# Safe to run again: it never overwrites config.php, the database password or the data folder.
# Secrets (database password, data_key, phone alert keys) are made here, on the server, and stay in config.php only.
set -euo pipefail
DOMAIN="${1:?Give the address, for example: sudo bash server_setup.sh people.shiply-eg.com}"
EMAIL="${2:-}"
SRC=/tmp/people
APP=/var/www/people
[ "$(id -u)" = 0 ] || { echo "Run it with sudo."; exit 1; }
[ -f "$SRC/api/index.php" ] || { echo "The files are not in $SRC yet. Copy them first."; exit 1; }
export DEBIAN_FRONTEND=noninteractive

echo "== 1/8 Cairo time and software"
timedatectl set-timezone Africa/Cairo
apt-get update -q
apt-get -y -q -o Dpkg::Options::=--force-confold upgrade
apt-get install -y -q apache2 libapache2-mod-php php-mysql php-sqlite3 php-mbstring php-curl php-zip php-xml php-gd php-intl \
  mysql-server certbot python3-certbot-apache unattended-upgrades rsync
a2enmod -q rewrite headers expires
dpkg-reconfigure -f noninteractive unattended-upgrades

echo "== 2/8 Files"
mkdir -p "$APP/data"
rsync -a --delete --exclude config.php --exclude 'data/' "$SRC"/ "$APP"/
[ -f "$SRC/data/.htaccess" ] && cp "$SRC/data/.htaccess" "$APP/data/.htaccess"
chown -R root:root "$APP"
chown -R www-data:www-data "$APP/data"
chmod 750 "$APP/data"
# the chown above also hits a config.php kept from an earlier run: the web server must still read it
[ -f "$APP/config.php" ] && { chown root:www-data "$APP/config.php"; chmod 640 "$APP/config.php"; }

echo "== 3/8 Database"
if [ ! -f /root/.people_db_pass ]; then (umask 077; openssl rand -hex 24 > /root/.people_db_pass); fi
DBPASS="$(cat /root/.people_db_pass)"
mysql -e "CREATE DATABASE IF NOT EXISTS people CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER IF NOT EXISTS 'people'@'localhost' IDENTIFIED BY '$DBPASS';
  ALTER USER 'people'@'localhost' IDENTIFIED BY '$DBPASS';
  GRANT ALL PRIVILEGES ON people.* TO 'people'@'localhost'; FLUSH PRIVILEGES;"

echo "== 4/8 config.php"
if [ ! -f "$APP/config.php" ]; then
  DATAKEY="$(php -r 'echo bin2hex(random_bytes(32));')"
  VAPID="$(php "$APP/api/tools/vapid_keys.php" "mailto:hr@${DOMAIN#*.}" | grep -v '^//')"
  (umask 027; cat > "$APP/config.php" <<PHP
<?php
// Made by tools/server_setup.sh on $(date +%F). Secrets live only here. Never copy this file anywhere else.
\$base = require __DIR__ . '/config.sample.php';
return array_merge(\$base, [
  'db' => ['driver' => 'mysql', 'host' => 'localhost', 'name' => 'people', 'user' => 'people', 'pass' => '$DBPASS'],
  'timezone' => 'Africa/Cairo',
  'seed_demo' => false,
  'app_url' => 'https://$DOMAIN',
  'data_key' => '$DATAKEY',
  'mail_log' => false,
  'location_test_mode' => false,
  'debug' => false,
$VAPID
  // email: add 'mail_from', 'smtp' (Zoho SMTP) and 'mail_provider' (Zoho Mail API) here, see docs/MAIL_SERVER.md steps 7 and 8
]);
PHP
  )
  chown root:www-data "$APP/config.php"; chmod 640 "$APP/config.php"
  echo "   config.php made. Keep a copy of data_key in your password manager: sudo grep data_key $APP/config.php"
else
  echo "   config.php already there, left as it is."
fi

echo "== 5/8 Web server"
cat > /etc/apache2/sites-available/people.conf <<CONF
<VirtualHost *:80>
  ServerName $DOMAIN
  DocumentRoot $APP
  <Directory $APP>
    Options -Indexes +FollowSymLinks
    AllowOverride All
    Require all granted
  </Directory>
  LimitRequestBody 26214400
  ErrorLog \${APACHE_LOG_DIR}/people-error.log
  CustomLog \${APACHE_LOG_DIR}/people-access.log combined
</VirtualHost>
CONF
a2ensite -q people
a2dissite -q 000-default || true
sed -i 's/^upload_max_filesize.*/upload_max_filesize = 20M/; s/^post_max_size.*/post_max_size = 25M/; s/^expose_php.*/expose_php = Off/' /etc/php/8.3/apache2/php.ini
systemctl restart apache2

echo "== 6/8 Background jobs and nightly backup"
( crontab -u www-data -l 2>/dev/null | grep -v 'people/api/cron.php' | grep -v 'people/tools/backup.php' || true
  echo "*/5 * * * * /usr/bin/php $APP/api/cron.php >/dev/null 2>&1"
  echo "17 2 * * * /usr/bin/php $APP/tools/backup.php --quiet" ) | crontab -u www-data -

echo "== 7/8 HTTPS certificate"
MYIP="$(curl -s https://checkip.amazonaws.com || true)"
DNSIP="$(getent ahostsv4 "$DOMAIN" | awk 'NR==1{print $1}' || true)"
if [ -n "$MYIP" ] && [ "$MYIP" = "$DNSIP" ]; then
  if [ -n "$EMAIL" ]; then certbot --apache -n --agree-tos -m "$EMAIL" --redirect -d "$DOMAIN"
  else certbot --apache -n --agree-tos --register-unsafely-without-email --redirect -d "$DOMAIN"; fi
else
  echo "   $DOMAIN does not point to this server yet (it points to '${DNSIP:-nothing}', this server is $MYIP)."
  echo "   Add the A record at GoDaddy, wait a few minutes, then run this script again."
fi

echo "== 8/8 First visit"
curl -s -o /dev/null --resolve "$DOMAIN:443:127.0.0.1" "https://$DOMAIN/api/?a=load" || curl -s -o /dev/null "http://localhost/api/?a=load" -H "Host: $DOMAIN" || true
sleep 1
if [ -f "$APP/data/FIRST_LOGIN.txt" ]; then
  echo "   Done. The first account is ADMIN. Its one time activation code:"
  cat "$APP/data/FIRST_LOGIN.txt"
  echo "   Sign in at https://$DOMAIN with code ADMIN and that activation code, then delete the file:"
  echo "   sudo rm $APP/data/FIRST_LOGIN.txt"
else
  echo "   Done. Open https://$DOMAIN"
fi
