<?php
// People of Shiply: background jobs from the server's cron (reminders, escalations, probation alerts, paper expiry).
// Run from the command line only, every 10 minutes:  php /path/to/people/api/cron.php
// Page loads still run the same jobs at most every 5 minutes as a fallback, so nothing stops if the cron is missing.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('cli only'); }
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/schema.php';
foreach (glob(__DIR__ . '/modules/*.php') as $f) require $f;

$lock = fopen(POS_ROOT . '/data/cron.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { fwrite(STDERR, "another run is still going\n"); exit(0); }
try {
  if (setting('schema_v') === null) { fwrite(STDERR, "The database is not set up yet: open the site once in a browser first.\n"); exit(1); }
  $GLOBALS['POS_CRON'] = true;
  setSetting('last_tick', 0); // run now, whatever the page load fallback did
  $t = microtime(true);
  tick();
  echo '[' . now() . '] background jobs done in ' . round(microtime(true) - $t, 2) . "s\n";
} catch (Throwable $e) {
  fwrite(STDERR, '[' . now() . '] ' . $e->getMessage() . "\n"); exit(1);
} finally {
  flock($lock, LOCK_UN);
}
