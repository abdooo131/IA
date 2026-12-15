<?php
// Copy to config.php on the server and fill in. config.php is never committed.
return [
  // SQLite for trying it out; on Hostinger use MySQL: ['driver' => 'mysql', 'host' => 'localhost', 'name' => '...', 'user' => '...', 'pass' => '...']
  'db' => ['driver' => 'sqlite', 'path' => __DIR__ . '/data/pos.sqlite'],
  'timezone' => 'Africa/Cairo',
  'session_idle_minutes' => 120,
  'seed_demo' => true,          // set false in production: an empty database then starts with no demo people
  'cron_key' => '',             // a long random string; call api/?a=cron&key=... every 5 minutes for on time reminders
  'debug' => false,
];
