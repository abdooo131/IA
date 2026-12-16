<?php
// People of Shiply: running the system on a server. The server check (CEO or admin), used by the page and by tools/check.php.
declare(strict_types=1);

const CONFIG_KEYS = ['db', 'timezone', 'session_idle_minutes', 'seed_demo', 'cron_key', 'app_url', 'data_key', 'slack_token', 'mail_from', 'smtp', 'mail_log', 'mail_provider', 'backup', 'vapid_public', 'vapid_private_pem', 'debug'];

/** One line of the check: ok, warn or bad, with what to do in both languages. */
function opsCheck(string $key, string $state, string $en, string $ar, string $value = ''): array { return ['key' => $key, 'state' => $state, 'en' => $en, 'ar' => $ar, 'value' => $value]; }

function serverChecks(?string $baseUrl = null): array {
  $out = [];
  $v = PHP_VERSION;
  $out[] = opsCheck('php', version_compare($v, '8.1.0', '>=') ? (version_compare($v, '8.2.0', '>=') ? 'ok' : 'warn') : 'bad',
    'PHP version (8.2 or newer recommended, 8.1 at least)', 'نسخة PHP (8.2 أو أحدث، و8.1 على الأقل)', $v);
  $mysql = isMysql();
  $need = ['pdo', $mysql ? 'pdo_mysql' : 'pdo_sqlite', 'mbstring', 'fileinfo', 'json', 'openssl', 'curl', 'zip', 'sodium', 'session'];
  foreach ($need as $ext) $out[] = opsCheck('ext_' . $ext, extension_loaded($ext) ? 'ok' : ($ext === 'zip' || $ext === 'curl' ? 'warn' : 'bad'),
    'PHP extension ' . $ext, 'إضافة PHP ' . $ext, extension_loaded($ext) ? 'loaded' : 'missing');
  foreach (['ftp' => 'backup copy over FTP', 'ssh2' => 'backup copy over SFTP'] as $ext => $why)
    $out[] = opsCheck('ext_' . $ext, extension_loaded($ext) ? 'ok' : 'warn', 'Optional extension ' . $ext . ' (' . $why . ')', 'إضافة اختيارية ' . $ext . ' (نسخة احتياطية برا السيرفر)', extension_loaded($ext) ? 'loaded' : 'missing');
  // folders the system writes to
  $data = POS_ROOT . '/data';
  $bk = (string) (cfg('backup')['dir'] ?? ($data . '/backups'));
  foreach (['data' => $data, 'data/uploads' => $data . '/uploads', 'backups' => $bk] as $k => $dir) {
    if (!is_dir($dir)) @mkdir($dir, 0770, true);
    $out[] = opsCheck('writable_' . $k, is_dir($dir) && is_writable($dir) ? 'ok' : 'bad', 'Folder can be written: ' . $k, 'الفولدر ده ينفع يتكتب فيه: ' . $k, is_writable($dir) ? 'writable' : 'not writable');
  }
  // config.php: which keys are filled in, never their values
  $real = file_exists(POS_ROOT . '/config.php');
  $out[] = opsCheck('config_file', $real ? 'ok' : 'bad', 'config.php exists (not the sample)', 'ملف config.php موجود (مش النموذج)', $real ? 'present' : 'missing, using config.sample.php');
  global $CFG;
  foreach (CONFIG_KEYS as $k) {
    $has = isset($CFG[$k]) && $CFG[$k] !== '' && $CFG[$k] !== null && $CFG[$k] !== [];
    $state = $has ? 'ok' : (in_array($k, ['data_key', 'app_url'], true) ? 'bad' : 'warn');
    if (in_array($k, ['seed_demo', 'debug', 'mail_log'], true)) $state = empty($CFG[$k]) ? 'ok' : 'bad';
    if (in_array($k, ['slack_token', 'mail_from', 'smtp', 'mail_provider', 'cron_key', 'session_idle_minutes'], true) && !$has) $state = 'ok';
    $val = in_array($k, ['seed_demo', 'debug', 'mail_log'], true) ? (empty($CFG[$k]) ? 'off' : 'ON') : ($has ? 'set' : 'empty');
    $out[] = opsCheck('cfg_' . $k, $state, 'config key ' . $k, 'مفتاح الإعدادات ' . $k, $val);
  }
  if (cfg('location_test_mode') && PHP_SAPI !== 'cli-server') $out[] = opsCheck('location_test_mode', 'bad', 'Location test mode is on: anyone can check in from anywhere. Set location_test_mode to false in config.php', 'وضع تجربة الموقع شغال: أي حد يقدر يسجل حضور من أي مكان. خلي location_test_mode قيمتها false في config.php', 'on');
  if (file_exists($data . '/FIRST_LOGIN.txt')) $out[] = opsCheck('first_login_file', 'warn', 'Delete data/FIRST_LOGIN.txt after the first sign in', 'امسح data/FIRST_LOGIN.txt بعد أول دخول', 'present');
  // background jobs and backups
  $t = setting('last_tick_at');
  $age = $t ? (time() - strtotime($t['at'])) : null;
  $out[] = opsCheck('cron', $t && ($t['by'] ?? '') === 'cron' && $age < 3600 ? 'ok' : 'warn', 'Background jobs run by the server cron (every 10 minutes)', 'المهام الخلفية بتشتغل من الـ cron كل 10 دقايق',
    $t ? ($t['at'] . ' by ' . ($t['by'] ?? '?')) : 'never');
  $last = null; foreach (glob(rtrim($bk, '/') . '/pos-*.zip') ?: [] as $f) $last = max($last ?? 0, filemtime($f));
  $out[] = opsCheck('backup', $last && time() - $last < 2 * 86400 ? 'ok' : 'warn', 'A backup from the last 2 days', 'نسخة احتياطية من آخر يومين', $last ? date('Y-m-d H:i', $last) : 'none yet');
  $out[] = opsCheck('https', !empty($_SERVER['HTTPS']) || str_starts_with((string) cfg('app_url', ''), 'https://') ? 'ok' : 'warn', 'The site is served over HTTPS', 'الموقع شغال على HTTPS', !empty($_SERVER['HTTPS']) ? 'on' : 'off');
  // data/ must never be served over the web: write a probe file and try to fetch it from the outside
  if ($baseUrl !== null) $out[] = probeDataFolder($baseUrl);
  return $out;
}

function probeDataFolder(string $baseUrl): array {
  if (PHP_SAPI === 'cli-server') return opsCheck('data_web', 'warn', 'data/ not reachable from the web: skipped on the laptop test server (it serves every file). Run this on the real server.', 'فولدر data مش ظاهر على النت: الفحص ده بيشتغل على السيرفر الحقيقي بس', 'skipped');
  if (!function_exists('curl_init')) return opsCheck('data_web', 'warn', 'data/ not reachable from the web: needs curl to test', 'محتاج curl للفحص', 'not tested');
  $name = '.probe-' . bin2hex(random_bytes(6)) . '.txt'; $token = bin2hex(random_bytes(12));
  @file_put_contents(POS_ROOT . '/data/' . $name, $token);
  $hits = [];
  foreach (['data/' . $name, 'data/pos.sqlite', 'config.php'] as $path) {
    $ch = curl_init(rtrim($baseUrl, '/') . '/' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_FOLLOWLOCATION => false, CURLOPT_NOBODY => false]);
    $body = (string) curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($path === 'data/' . $name ? str_contains($body, $token) : ($code === 200 && $body !== '')) $hits[] = $path . ' (' . $code . ')';
  }
  @unlink(POS_ROOT . '/data/' . $name);
  return $hits ? opsCheck('data_web', 'bad', 'PRIVATE FILES CAN BE DOWNLOADED from the web: ' . implode(', ', $hits) . '. Fix .htaccess or move data/ outside the web root now.', 'ملفات خاصة ظاهرة على النت! صلح الحماية فورا: ' . implode(', ', $hits), 'exposed')
    : opsCheck('data_web', 'ok', 'data/ and config.php cannot be downloaded from the web', 'فولدر data وملف config.php مش ظاهرين على النت', 'blocked');
}

/** The server check page: CEO or admin only. Never shows a config value. */
function a_serverCheck(): array {
  $u = requireUser(); need(hasRoleOr($u, 'audit.view', 'ceo', 'admin'));
  $scheme = !empty($_SERVER['HTTPS']) ? 'https' : 'http';
  $base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'))), '/');
  if (cfg('app_url')) $base = (string) cfg('app_url');
  $rows = serverChecks($base);
  audit('server_check', '', ['bad' => count(array_filter($rows, fn($r) => $r['state'] === 'bad'))]);
  return ['checks' => $rows, 'schema_v' => setting('schema_v'), 'db' => isMysql() ? 'mysql' : 'sqlite', 'at' => now()];
}
