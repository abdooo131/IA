<?php
// People of Shiply: put a backup back. Command line only. Read docs/DEPLOY.md "Test restore" first.
//   php tools/restore.php data/backups/pos-20261215-020000.zip          asks you to type RESTORE
//   php tools/restore.php data/backups/pos-20261215-020000.zip --yes    no question (scripts)
// Before anything is replaced, a backup of the current state is made (label before-restore), and the old database file and
// uploads folder are kept next to the new ones with a .replaced-<time> name until you delete them.
declare(strict_types=1);
require __DIR__ . '/backup_lib.php';
$file = $argv[1] ?? ''; $yes = in_array('--yes', $argv, true);
if ($file === '' || !is_file($file)) stop('usage: php tools/restore.php BACKUP.zip [--yes]');
$z = new ZipArchive(); if ($z->open($file) !== true) stop('not a zip file: ' . $file);
$man = json_decode((string) $z->getFromName('manifest.json'), true);
if (($man['app'] ?? '') !== 'people-of-shiply') stop('this zip is not a People of Shiply backup');
$driver = isMysql() ? 'mysql' : 'sqlite';
if ($man['driver'] !== $driver) stop('the backup is ' . $man['driver'] . ' but this server uses ' . $driver);
say('Backup made ' . $man['created_at'] . ', schema ' . $man['schema_v'] . ', ' . $man['uploads'] . ' uploaded files, rows ' . json_encode($man['rows']));
say('This REPLACES the database and every uploaded file on this server.');
if (!$yes) { echo 'Type RESTORE to go on: '; if (trim((string) fgets(STDIN)) !== 'RESTORE') stop('stopped, nothing changed', 2); }

// 1. a safety copy of what is there now
if (hasSchema()) say('safety backup of the current state: ' . makeBackup('before-restore'));
$stamp = date('Ymd-His');
$tmp = sys_get_temp_dir() . '/pos-rs-' . bin2hex(random_bytes(4)); mkdir($tmp, 0700, true);
// 2. unpack only what belongs to us (no paths that climb out of the folder)
for ($i = 0; $i < $z->numFiles; $i++) {
  $n = $z->getNameIndex($i);
  if (str_contains($n, '..') || str_starts_with($n, '/') || !preg_match('#^(database/pos\.(sqlite|sql)|uploads/.+|manifest\.json)$#', $n)) stop('unexpected file in the backup: ' . $n);
}
$z->extractTo($tmp); $z->close();
// 3. the database
if ($driver === 'sqlite') {
  $new = $tmp . '/database/pos.sqlite'; if (!is_file($new)) stop('no database in the backup');
  $chk = (new PDO('sqlite:' . $new))->query('PRAGMA integrity_check')->fetchColumn(); if ($chk !== 'ok') stop('the database in the backup is damaged: ' . $chk);
  $path = sqlitePath();
  foreach (['', '-wal', '-shm'] as $sfx) if (is_file($path . $sfx)) rename($path . $sfx, $path . '.replaced-' . $stamp . $sfx);
  if (!copy($new, $path)) stop('could not write ' . $path);
  @chmod($path, 0660);
  say('database restored to ' . $path . ' (the old one is ' . basename($path) . '.replaced-' . $stamp . ')');
} else {
  $sql = $tmp . '/database/pos.sql'; if (!is_file($sql)) stop('no database in the backup');
  $fh = fopen($sql, 'r'); $n = 0;
  while (($line = fgets($fh)) !== false) { $line = rtrim($line, "\r\n"); if ($line === '' || str_starts_with($line, '--')) continue; db()->exec(rtrim($line, ';')); $n++; }
  fclose($fh);
  say('database restored: ' . $n . ' statements');
}
// the row counts now in the database, next to the ones the backup recorded (docs/DEPLOY.md "Test restore")
$now = []; foreach (array_keys($man['rows'] ?? []) as $t) { try { $now[$t] = (int) val("SELECT COUNT(*) FROM $t"); } catch (Throwable $e) { $now[$t] = null; } }
say('rows now ' . json_encode($now) . ($now == ($man['rows'] ?? []) ? ': the same as the backup' : ': NOT the same as the backup ' . json_encode($man['rows'] ?? [])));
// 4. uploaded files
$up = POS_ROOT . '/data/uploads';
$had = is_dir($up); if ($had) rename($up, $up . '.replaced-' . $stamp);
if (is_dir($tmp . '/uploads')) rename($tmp . '/uploads', $up); else mkdir($up, 0770, true);
say('uploaded files restored (' . $man['uploads'] . ' files)' . ($had ? '; the old folder is uploads.replaced-' . $stamp : ''));
rrmdir($tmp);
say('Done. Sign in and check the people, requests and a few files. config.php must have the same data_key as the server the backup came from.');
