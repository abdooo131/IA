<?php
// People of Shiply: daily backup. Command line only.
//   php tools/backup.php            make a backup zip (database + uploaded files), keep the last 14 days, copy it off the server if set
//   php tools/backup.php --quiet    the same, printing only errors (for cron)
// Settings live in config.php under 'backup' (dir, keep_days, copy_to). See docs/DEPLOY.md.
declare(strict_types=1);
require __DIR__ . '/backup_lib.php';
$GLOBALS['QUIET'] = in_array('--quiet', $argv, true);
if (!file_exists(POS_ROOT . '/config.php')) say('note: no config.php, using config.sample.php');
if (!hasSchema()) stop('the database is empty or not set up: nothing to back up');
$t = microtime(true);
$zip = makeBackup();
say('backup: ' . $zip . ' (' . round(filesize($zip) / 1024) . ' KB in ' . round(microtime(true) - $t, 1) . 's)');
say('removed ' . pruneBackups() . ' backup(s) older than ' . (int) (cfg('backup')['keep_days'] ?? 14) . ' days');
say(copyOffServer($zip));
setSetting('last_backup', ['at' => now(), 'file' => basename($zip), 'bytes' => filesize($zip)]);
