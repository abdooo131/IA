<?php
// People of Shiply: shared code for tools/backup.php and tools/restore.php (command line only).
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('cli only'); }
require_once dirname(__DIR__) . '/api/bootstrap.php';

function hasSchema(): bool { try { return setting('schema_v') !== null; } catch (Throwable $e) { return false; } }
function say(string $s): void { if (empty($GLOBALS['QUIET'])) echo $s, "\n"; }
function stop(string $s, int $code = 1): never { fwrite(STDERR, 'ERROR: ' . $s . "\n"); exit($code); }
function backupDir(): string { $d = (string) (cfg('backup')['dir'] ?? (POS_ROOT . '/data/backups')); if (!is_dir($d)) mkdir($d, 0770, true); return rtrim($d, '/'); }
function sqlitePath(): string { return (string) (cfg('db')['path'] ?? (POS_ROOT . '/data/pos.sqlite')); }
function rrmdir(string $d): void {
  if (!is_dir($d)) return;
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
  rmdir($d);
}

/** A consistent copy of the database. SQLite: VACUUM INTO (safe while people use the site). MySQL: a plain SQL dump written by PHP
    (works where exec and mysqldump are switched off, as on shared hosting). */
function dumpDatabase(string $tmp): array {
  if (!isMysql()) {
    $out = $tmp . '/pos.sqlite';
    db()->exec("VACUUM INTO '" . str_replace("'", "''", $out) . "'");
    $chk = (new PDO('sqlite:' . $out))->query('PRAGMA integrity_check')->fetchColumn();
    if ($chk !== 'ok') stop('the database copy failed its integrity check: ' . $chk);
    return ['database/pos.sqlite', $out];
  }
  $out = $tmp . '/pos.sql'; $fh = fopen($out, 'w');
  // one snapshot for every table (InnoDB), so rows written while the dump runs never leave the tables out of step with each other
  db()->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ'); db()->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
  fwrite($fh, "-- People of Shiply MySQL dump " . date('c') . "\nSET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n");
  foreach (db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
    $create = db()->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
    fwrite($fh, "DROP TABLE IF EXISTS `$t`;\n" . str_replace(["\r", "\n"], ' ', $create) . ";\n");
    $st = db()->query("SELECT * FROM `$t`", PDO::FETCH_ASSOC); $batch = [];
    $flush = function () use (&$batch, $fh, $t) { if ($batch) fwrite($fh, "INSERT INTO `$t` VALUES " . implode(',', $batch) . ";\n"); $batch = []; };
    while ($row = $st->fetch(PDO::FETCH_NUM)) {
      $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : db()->quote((string) $v), $row)) . ')'; // quote() escapes new lines: one statement per line
      if (count($batch) >= 200) $flush();
    }
    $flush();
  }
  db()->exec('COMMIT');
  fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n"); fclose($fh);
  return ['database/pos.sql', $out];
}

/** Make one backup zip: database + every uploaded file + a manifest. Returns the zip path. */
function makeBackup(string $label = ''): string {
  if (!class_exists('ZipArchive')) stop('the PHP zip extension is needed');
  $tmp = sys_get_temp_dir() . '/pos-bk-' . bin2hex(random_bytes(4)); mkdir($tmp, 0700, true);
  [$name, $dbFile] = dumpDatabase($tmp);
  $zipPath = backupDir() . '/pos-' . date('Ymd-His') . ($label ? '-' . $label : '') . '.zip';
  $z = new ZipArchive(); if ($z->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) stop('cannot write ' . $zipPath);
  $z->addFile($dbFile, $name);
  $up = POS_ROOT . '/data/uploads'; $files = 0; $bytes = 0;
  if (is_dir($up)) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($up, FilesystemIterator::SKIP_DOTS)) as $f) {
    if (!$f->isFile()) continue;
    $z->addFile($f->getPathname(), 'uploads/' . substr($f->getPathname(), strlen($up) + 1)); $files++; $bytes += $f->getSize();
  }
  $counts = [];
  foreach (['employees', 'requests', 'attendance', 'documents', 'notifications', 'audit'] as $t) { try { $counts[$t] = (int) val("SELECT COUNT(*) FROM $t"); } catch (Throwable $e) { } }
  $z->addFromString('manifest.json', json_encode(['app' => 'people-of-shiply', 'created_at' => date('c'), 'driver' => isMysql() ? 'mysql' : 'sqlite', 'schema_v' => setting('schema_v'),
    'database' => $name, 'uploads' => $files, 'upload_bytes' => $bytes, 'rows' => $counts,
    'note' => 'Restore with tools/restore.php on a server whose config.php has the same data_key, or the encrypted fields cannot be read.'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
  $z->close();
  rrmdir($tmp);
  @chmod($zipPath, 0640);
  return $zipPath;
}

/** Keep the last keep_days days of backups on the server. */
function pruneBackups(): int {
  $keep = max(1, (int) (cfg('backup')['keep_days'] ?? 14)); $cut = time() - $keep * 86400; $n = 0;
  foreach (glob(backupDir() . '/pos-*.zip') ?: [] as $f) if (filemtime($f) < $cut && @unlink($f)) $n++;
  return $n;
}

/** Copy a backup off this server: another folder (a mounted disk), FTP or FTPS, or SFTP. Credentials live only in config.php. */
function copyOffServer(string $zip): string {
  $c = cfg('backup')['copy_to'] ?? null;
  if (!is_array($c) || empty($c['type'])) return 'no copy_to set: the backup stays on this server only';
  $base = basename($zip);
  switch ($c['type']) {
    case 'folder':
      $d = rtrim((string) $c['path'], '/'); if (!is_dir($d) && !mkdir($d, 0770, true)) stop('cannot create ' . $d);
      if (!copy($zip, $d . '/' . $base)) stop('copy to folder failed');
      $keep = max(1, (int) ($c['keep_days'] ?? cfg('backup')['keep_days'] ?? 14)) * 86400;
      foreach (glob($d . '/pos-*.zip') ?: [] as $f) if (filemtime($f) < time() - $keep) @unlink($f);
      return 'copied to folder ' . $d;
    case 'ftp':
      if (!function_exists('ftp_connect')) stop('the PHP ftp extension is not installed');
      $fc = !empty($c['ssl']) && function_exists('ftp_ssl_connect') ? ftp_ssl_connect((string) $c['host'], (int) ($c['port'] ?? 21), 20) : ftp_connect((string) $c['host'], (int) ($c['port'] ?? 21), 20);
      if (!$fc || !@ftp_login($fc, (string) $c['user'], (string) $c['pass'])) stop('FTP sign in failed');
      ftp_pasv($fc, true);
      $ok = ftp_put($fc, rtrim((string) ($c['path'] ?? ''), '/') . '/' . $base, $zip, FTP_BINARY); ftp_close($fc);
      if (!$ok) stop('FTP upload failed');
      return 'uploaded over FTP to ' . $c['host'];
    case 'sftp':
      if (!function_exists('ssh2_connect')) stop('the PHP ssh2 extension is not installed: use a folder or FTP instead');
      $s = ssh2_connect((string) $c['host'], (int) ($c['port'] ?? 22)); if (!$s || !@ssh2_auth_password($s, (string) $c['user'], (string) $c['pass'])) stop('SFTP sign in failed');
      $sftp = ssh2_sftp($s); $dst = 'ssh2.sftp://' . intval($sftp) . rtrim((string) ($c['path'] ?? ''), '/') . '/' . $base;
      if (!copy($zip, $dst)) stop('SFTP upload failed');
      return 'uploaded over SFTP to ' . $c['host'];
  }
  stop('unknown copy_to type ' . $c['type']);
}
