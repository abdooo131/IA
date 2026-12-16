<?php
// Copy to config.php on the server and fill in. config.php is never committed.
return [
  // SQLite for trying it out; on Hostinger use MySQL: ['driver' => 'mysql', 'host' => 'localhost', 'name' => '...', 'user' => '...', 'pass' => '...']
  'db' => ['driver' => 'sqlite', 'path' => __DIR__ . '/data/pos.sqlite'],
  'timezone' => 'Africa/Cairo',
  'session_idle_minutes' => 120,
  'seed_demo' => PHP_SAPI === 'cli-server', // demo people only on a developer's own laptop server; set false on a real server: an empty database then starts with no demo people
  'cron_key' => '',             // a long random string; call api/?a=cron&key=... every 5 minutes for on time reminders
  'app_url' => '',              // the address people open, e.g. https://shiply-eg.com/people (used in Slack links)
  'data_key' => '',             // a long random string (openssl rand -hex 32) that encrypts national ID and bank account numbers. Keep a copy off the server; never change it once data is in. Empty = a laptop only demo key
  'slack_token' => '',          // optional Slack bot token (xoxb-...), scopes chat:write and users:read.email; then turn Slack on in Settings
  'debug' => false,
];
