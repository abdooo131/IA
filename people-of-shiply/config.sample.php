<?php
// Copy to config.php on the server and fill in. config.php is never committed.
return [
  // SQLite for trying it out; on Hostinger use MySQL: ['driver' => 'mysql', 'host' => 'localhost', 'name' => '...', 'user' => '...', 'pass' => '...']
  'db' => ['driver' => 'sqlite', 'path' => __DIR__ . '/data/pos.sqlite'],
  'timezone' => 'Africa/Cairo',
  'session_idle_minutes' => 120,
  'seed_demo' => PHP_SAPI === 'cli-server', // demo people only on a developer's own laptop server; set false on a real server: an empty database then starts with no demo people
  'cron_key' => '',             // optional: a long random string to allow api/?a=cron&key=... from the web; the server cron uses api/cron.php instead (docs/DEPLOY.md)
  'app_url' => '',              // the address people open, e.g. https://people.shiply-eg.com (used in Slack, email and phone alert links)
  'data_key' => '',             // a long random string (openssl rand -hex 32) that encrypts national ID and bank account numbers. Keep a copy off the server; never change it once data is in. Empty = a laptop only demo key
  'slack_token' => '',          // optional Slack bot token (xoxb-...), scopes chat:write and users:read.email; then turn Slack on in Settings
  // Email for important notifications (optional; each person chooses it in My file). Either PHP mail() with a sender address:
  'mail_from' => '',            // e.g. people@shiply-eg.com (must be a mailbox on your domain)
  // or SMTP. With Zoho Mail (docs/MAIL_SERVER.md step 9): smtppro.zoho.eu, port 465 'ssl' or 587 'tls', the user is people@shiply-eg.com
  // and the password is an application specific password made for it in Zoho; mail_from must be that same address. Only in config.php on the server:
  'smtp' => null,               // ['host' => 'smtppro.zoho.eu', 'port' => 465, 'secure' => 'ssl', 'user' => 'people@shiply-eg.com', 'pass' => '...']
  'mail_log' => PHP_SAPI === 'cli-server', // true: write would be emails to data/mail.log instead of sending (testing); false on a real server
  // Company mailboxes (docs/MAIL_SERVER.md). HR presses "Create email" on a person's file; a leaver's mailbox is turned off, never deleted.
  // type 'zoho' (Zoho Mail), 'mailcow' (own server) or 'off'. The client secret and refresh token go only in config.php on the server:
  // 'mail_provider' => ['type' => 'zoho', 'dc' => 'eu', 'client_id' => '', 'client_secret' => '', 'refresh_token' => '', 'zoid' => '', 'domain' => 'shiply-eg.com', 'enabled' => false],
  // dc is the Zoho data center chosen at sign up: eu, com, in, com.au, jp, ca, sa. For mailcow instead:
  // 'mail_provider' => ['type' => 'mailcow', 'url' => 'https://mail.shiply-eg.com', 'api_key' => '', 'domain' => 'shiply-eg.com', 'quota_mb' => 2048, 'enabled' => false],
  // (an older 'mailcow' => [...] key without mail_provider still works as mailcow)
  // Daily backup (tools/backup.php). keep_days: how many days of backups stay on the server. copy_to: an optional second place.
  'backup' => ['dir' => __DIR__ . '/data/backups', 'keep_days' => 14, 'copy_to' => null],
  // copy_to examples: ['type' => 'folder', 'path' => '/home/u123/backups-people']
  //                   ['type' => 'ftp', 'host' => '...', 'user' => '...', 'pass' => '...', 'path' => '/people', 'ssl' => true]
  //                   ['type' => 'sftp', 'host' => '...', 'port' => 22, 'user' => '...', 'pass' => '...', 'path' => '/backups/people'] (needs the ssh2 extension)
  // Phone alerts (Web Push). Needs HTTPS. Make the keys once with: php api/tools/vapid_keys.php mailto:you@shiply-eg.com
  // and paste the three lines here. The private key is a secret: keep it only in config.php on the server.
  // 'vapid_subject' => 'mailto:hr@shiply-eg.com',
  // 'vapid_public' => '',
  // 'vapid_private_pem' => '',
  // Phone alert services other than Google, Mozilla, Apple and Microsoft are refused unless listed here, e.g. ['push.example.com']
  // 'push_hosts' => [],
  // Testing on a laptop only: check in and check out work without being at a site. Never true on the real server (Server check flags it).
  'location_test_mode' => PHP_SAPI === 'cli-server' && !getenv('POS_STRICT_LOCATION'),
  'debug' => false,
];
