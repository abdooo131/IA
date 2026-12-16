<?php
// Phone alerts: standard Web Push (RFC 8030), payload encryption aes128gcm (RFC 8291, RFC 8188) and VAPID (RFC 8292).
// Pure PHP with openssl and curl. Every in app notification is also queued here and sent to the person's devices
// at the end of the request (and again from tick() for retries), so nobody waits for the push services.
// The VAPID private key is a secret: it lives only in config.php (never in the database, the UI or git).
declare(strict_types=1);

const PUSH_MAX_DEVICES = 10;
const PUSH_TTL = 86400;            // a push service keeps an undelivered alert for one day
const PUSH_MAX_TRIES = 3;

/* ---------- tables (called from migrate()) ---------- */
function pushMigrate(): void {
  $pk = isMysql() ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
  $engine = isMysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
  // endpoint is unique; on MySQL a full 1000 char unique key is too long for utf8mb4, so the unique key is on its hash
  db()->exec("CREATE TABLE IF NOT EXISTS push_subscriptions (id $pk, employee_id INT NOT NULL, endpoint VARCHAR(1000) NOT NULL, endpoint_hash CHAR(64) NOT NULL UNIQUE,
    p256dh VARCHAR(120) NOT NULL, auth VARCHAR(40) NOT NULL, user_agent VARCHAR(200), created_at VARCHAR(20), last_ok_at VARCHAR(20), fail_count INT DEFAULT 0)$engine");
  db()->exec("CREATE TABLE IF NOT EXISTS push_queue (id $pk, employee_id INT NOT NULL, title VARCHAR(300), body VARCHAR(1000), link VARCHAR(200), tag VARCHAR(40),
    created_at VARCHAR(20), tries INT DEFAULT 0, next_try_at VARCHAR(20))$engine");
  if (!isMysql()) {
    db()->exec('CREATE UNIQUE INDEX IF NOT EXISTS ux_push_endpoint ON push_subscriptions(endpoint)');
    db()->exec('CREATE INDEX IF NOT EXISTS ix_push_emp ON push_subscriptions(employee_id)');
    db()->exec('CREATE INDEX IF NOT EXISTS ix_pushq ON push_queue(next_try_at)');
  }
  addColumn('employees', 'push_off', 'INT DEFAULT 0'); // 1: the person paused phone alerts on all their devices
}

/* ---------- base64url and keys ---------- */
function b64u(string $bin): string { return rtrim(strtr(base64_encode($bin), '+/', '-_'), '='); }
function b64uDecode(string $s): string|false {
  if (!preg_match('/^[A-Za-z0-9_\-]*={0,2}$/', $s)) return false;
  return base64_decode(strtr(rtrim($s, '='), '-_', '+/') . str_repeat('=', (4 - strlen(rtrim($s, '=')) % 4) % 4), true);
}
/** Raw uncompressed P-256 point (65 bytes, 0x04 || X || Y) of an openssl EC key. */
function ecRawPublic($key): string {
  $d = openssl_pkey_get_details($key);
  if (!$d || empty($d['ec']['x'])) throw new RuntimeException('not an EC key');
  return "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
}
/** Turn a raw uncompressed P-256 point into an openssl public key (SubjectPublicKeyInfo DER). */
function ecPublicFromRaw(string $raw) {
  if (strlen($raw) !== 65 || $raw[0] !== "\x04") throw new RuntimeException('bad public key');
  $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw;
  $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
  $k = openssl_pkey_get_public($pem);
  if (!$k) throw new RuntimeException('public key not on the curve');
  return $k;
}
function ecNewKey() {
  $k = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
  if (!$k) throw new RuntimeException('cannot make an EC key');
  return $k;
}
/** A new VAPID key pair: ['private_pem' => ..., 'public' => base64url raw point]. */
function vapidNewKeys(): array {
  $k = ecNewKey(); openssl_pkey_export($k, $pem);
  return ['private_pem' => $pem, 'public' => b64u(ecRawPublic($k))];
}
/** The server's VAPID keys from config.php. On a developer's own laptop server only, a key pair is made once in data/ (never served). */
function vapidKeys(): ?array {
  static $keys = false;
  if ($keys !== false) return $keys;
  $pem = (string) cfg('vapid_private_pem', ''); $pub = (string) cfg('vapid_public', '');
  if ($pem === '' && PHP_SAPI === 'cli-server') {
    $f = POS_ROOT . '/data/vapid-dev.json';
    if (!is_file($f)) { $n = vapidNewKeys(); @file_put_contents($f, json_encode($n)); @chmod($f, 0600); }
    $j = json_decode((string) @file_get_contents($f), true) ?: [];
    $pem = (string) ($j['private_pem'] ?? ''); $pub = (string) ($j['public'] ?? '');
  }
  $keys = null;
  if ($pem === '' || $pub === '') return null;
  $k = openssl_pkey_get_private($pem);
  if (!$k) { error_log('[pos push] vapid_private_pem in config.php is not a valid private key'); return null; }
  $raw = ecRawPublic($k);
  if (!hash_equals($raw, (string) b64uDecode($pub))) { error_log('[pos push] vapid_public does not match vapid_private_pem'); return null; }
  return $keys = ['key' => $k, 'public' => $pub, 'raw' => $raw, 'subject' => (string) cfg('vapid_subject', 'mailto:hr@shiply-eg.com')];
}
function pushReady(): bool { return vapidKeys() !== null; }

/* ---------- ES256 signatures: openssl gives DER, a JWT needs raw r || s ---------- */
function derToRawSig(string $der): string {
  $p = 0;
  if (ord($der[$p++]) !== 0x30) throw new RuntimeException('bad signature');
  $len = ord($der[$p++]); if ($len & 0x80) $p += $len & 0x7f; // long length form (never for P-256, kept for safety)
  $out = '';
  for ($i = 0; $i < 2; $i++) {
    if (ord($der[$p++]) !== 0x02) throw new RuntimeException('bad signature');
    $l = ord($der[$p++]); $int = substr($der, $p, $l); $p += $l;
    $int = ltrim($int, "\0");
    if (strlen($int) > 32) throw new RuntimeException('bad signature');
    $out .= str_pad($int, 32, "\0", STR_PAD_LEFT);
  }
  return $out;
}
/** VAPID JWT for one push service origin (aud), valid 12 hours. */
function vapidJwt(string $endpoint, array $keys, ?int $now = null): string {
  $u = parse_url($endpoint);
  $aud = $u['scheme'] . '://' . $u['host'] . (isset($u['port']) ? ':' . $u['port'] : '');
  $h = b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
  $c = b64u(json_encode(['aud' => $aud, 'exp' => ($now ?? time()) + 12 * 3600, 'sub' => $keys['subject']], JSON_UNESCAPED_SLASHES));
  if (!openssl_sign("$h.$c", $der, $keys['key'], OPENSSL_ALGO_SHA256)) throw new RuntimeException('cannot sign');
  return "$h.$c." . b64u(derToRawSig($der));
}

/* ---------- RFC 8291 payload encryption ---------- */
function hkdfStep(string $salt, string $ikm, string $info, int $len): string {
  $prk = hash_hmac('sha256', $ikm, $salt, true);                 // HKDF extract
  return substr(hash_hmac('sha256', $info . "\x01", $prk, true), 0, $len); // HKDF expand, one block is enough (len <= 32)
}
/**
 * Encrypt $plain for one subscription. $uaPublic is the 65 byte p256dh key, $auth the 16 byte secret.
 * Returns the aes128gcm body: salt(16) || rs(4) || idlen(1) || keyid(our 65 byte ephemeral key) || ciphertext.
 * $asKey and $salt can be given by tests; normally both are new for every message.
 */
function pushEncrypt(string $plain, string $uaPublic, string $auth, $asKey = null, ?string $salt = null): string {
  if (strlen($auth) !== 16) throw new RuntimeException('bad auth secret');
  $asKey = $asKey ?: ecNewKey();
  $asPublic = ecRawPublic($asKey);
  $ecdh = openssl_pkey_derive(ecPublicFromRaw($uaPublic), $asKey, 32);
  if ($ecdh === false || strlen($ecdh) !== 32) throw new RuntimeException('ecdh failed');
  $ikm = hkdfStep($auth, $ecdh, "WebPush: info\0" . $uaPublic . $asPublic, 32);
  $salt = $salt ?? random_bytes(16);
  $cek = hkdfStep($salt, $ikm, "Content-Encoding: aes128gcm\0", 16);
  $nonce = hkdfStep($salt, $ikm, "Content-Encoding: nonce\0", 12);
  $rs = 4096;
  if (strlen($plain) + 1 + 16 > $rs) throw new RuntimeException('payload too large');
  $ct = openssl_encrypt($plain . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16); // 0x02: last (and only) record
  if ($ct === false) throw new RuntimeException('encrypt failed');
  return $salt . pack('N', $rs) . chr(65) . $asPublic . $ct . $tag;
}

/* ---------- sending ---------- */
/** Send one encrypted message. Returns ['status' => http code (0 when no answer), 'error' => curl error]. */
function pushSendRaw(array $sub, string $payload, array $keys, int $ttl = PUSH_TTL, string $urgency = 'normal', ?string $topic = null): array {
  $uaPublic = b64uDecode((string) $sub['p256dh']); $auth = b64uDecode((string) $sub['auth']);
  if ($uaPublic === false || $auth === false) return ['status' => 400, 'error' => 'bad_keys'];
  if (str_starts_with((string) $sub['endpoint'], 'https://') && !pushHostOk((string) $sub['endpoint'])) return ['status' => 410, 'error' => 'bad_endpoint']; // gone: removed
  $body = pushEncrypt($payload, $uaPublic, $auth);
  $headers = ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', 'TTL: ' . $ttl, 'Urgency: ' . $urgency,
    'Authorization: vapid t=' . vapidJwt($sub['endpoint'], $keys) . ', k=' . $keys['public']];
  if ($topic) $headers[] = 'Topic: ' . preg_replace('/[^A-Za-z0-9_\-]/', '', substr($topic, 0, 32));
  $ch = curl_init($sub['endpoint']);
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_PROTOCOLS => PHP_SAPI === 'cli' ? (CURLPROTO_HTTPS | CURLPROTO_HTTP) : CURLPROTO_HTTPS]); // plain http only for the command line test
  curl_exec($ch);
  $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $err = curl_error($ch);
  curl_close($ch);
  return ['status' => $status, 'error' => $err];
}
/** Send to one stored subscription and keep the table tidy: gone devices (404, 410) are removed. Returns 'ok', 'gone' or 'retry'. */
function pushToSubscription(array $sub, string $payload, array $keys, ?string $topic = null): string {
  try { $r = pushSendRaw($sub, $payload, $keys, PUSH_TTL, 'normal', $topic); }
  catch (Throwable $e) { error_log('[pos push] ' . $e->getMessage()); $r = ['status' => 400, 'error' => $e->getMessage()]; }
  if ($r['status'] >= 200 && $r['status'] < 300) { q('UPDATE push_subscriptions SET last_ok_at = ?, fail_count = 0 WHERE id = ?', [now(), $sub['id']]); return 'ok'; }
  if (in_array($r['status'], [404, 410], true)) { q('DELETE FROM push_subscriptions WHERE id = ?', [$sub['id']]); error_log('[pos push] device gone (' . $r['status'] . '), removed'); return 'gone'; }
  q('UPDATE push_subscriptions SET fail_count = fail_count + 1 WHERE id = ?', [$sub['id']]);
  // a device that keeps refusing (bad keys, 400, 403, 413) for a long time is dropped
  if ((int) val('SELECT fail_count FROM push_subscriptions WHERE id = ?', [$sub['id']]) >= 30) q('DELETE FROM push_subscriptions WHERE id = ?', [$sub['id']]);
  error_log('[pos push] status ' . $r['status'] . ' ' . $r['error']);
  return ($r['status'] === 0 || $r['status'] === 429 || $r['status'] >= 500) ? 'retry' : 'failed';
}

/**
 * What goes on a lock screen: the same words as the in app notification, but never money amounts.
 * Dates, times and reference codes (S-001, L-0042) stay; a number like 12,500 or 12500 hides the text behind a kind line.
 */
function pushSafeText(string $s): bool {
  $x = preg_replace(['/\d{4}-\d{2}(-\d{2})?/', '/\d{1,2}:\d{2}/', '/[A-Za-z]{1,4}-\d+/'], '', $s);
  return !preg_match('/\d{1,3}(?:[,.]\d{3})+|\d{4,}/', $x);
}
function pushPayload(int $empId, string $title, string $body, string $link, string $tag): string {
  $lang = (string) val('SELECT lang FROM employees WHERE id = ?', [$empId]) ?: 'en';
  $title = inLang($title, $lang); $body = inLang($body, $lang); // the stored text keeps both languages; the phone shows the person's own
  $hidden = $lang === 'ar' ? 'افتح People of Shiply علشان تشوف التفاصيل' : 'Open People of Shiply to see the details';
  if (!pushSafeText($title)) { $title = $lang === 'ar' ? 'تنبيه جديد' : 'New alert'; $body = $hidden; }
  elseif (!pushSafeText($body)) $body = $hidden;
  if (!preg_match('~^#/[A-Za-z0-9_\-/=&.%]*$~', $link)) $link = '#/home';
  return json_encode(['title' => mb_substr($title, 0, 120), 'body' => mb_substr($body, 0, 240), 'link' => $link, 'tag' => $tag], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/* ---------- queue: notify() calls pushQueue(); the queue is sent after the answer goes out ---------- */
function pushFlushLater(): void {
  static $hooked = false;
  if (!$hooked) { $hooked = true; register_shutdown_function(fn() => pushFlush(40, 15.0, true)); }
}
function pushQueue(int $empId, string $title, string $body, string $link, string $tag = ''): void {
  try {
    if (!pushReady()) return;
    if (!val('SELECT COUNT(*) FROM push_subscriptions s JOIN employees e ON e.id = s.employee_id WHERE s.employee_id = ? AND COALESCE(e.push_off, 0) = 0', [$empId])) return;
    insert('push_queue', ['employee_id' => $empId, 'title' => mb_substr($title, 0, 300), 'body' => mb_substr($body, 0, 1000), 'link' => mb_substr($link, 0, 200),
      'tag' => $tag ?: 'pos-' . bin2hex(random_bytes(4)), 'created_at' => now(), 'tries' => 0, 'next_try_at' => now()]);
    pushFlushLater();
  } catch (Throwable $e) { error_log('[pos push queue] ' . $e->getMessage()); }
}
/** Send what is due. Each queued alert is claimed first so two requests never send it twice. */
function pushFlush(int $max = 40, float $budget = 15.0, bool $detach = false): array {
  $stats = ['ok' => 0, 'gone' => 0, 'retry' => 0, 'failed' => 0, 'dropped' => 0];
  try {
    // at the end of a request: answer the user first (PHP-FPM, or LiteSpeed as on Hostinger), then talk to the push services
    $keys = vapidKeys(); if (!$keys) return $stats;
    if ($detach) { if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request(); }
    $start = microtime(true);
    $rows = all('SELECT * FROM push_queue WHERE next_try_at <= ? ORDER BY id LIMIT ' . (int) $max, [now()]);
    foreach ($rows as $row) {
      if (microtime(true) - $start > $budget) break;
      $tries = (int) $row['tries'];
      $claim = q('UPDATE push_queue SET tries = ?, next_try_at = ? WHERE id = ? AND tries = ?', [$tries + 1, date('Y-m-d H:i:s', time() + 300 * ($tries + 1)), $row['id'], $tries]);
      if ($claim->rowCount() !== 1) continue; // another request took it
      $emp = (int) $row['employee_id'];
      $off = (int) val('SELECT COALESCE(push_off, 0) FROM employees WHERE id = ?', [$emp]);
      $subs = $off ? [] : all('SELECT * FROM push_subscriptions WHERE employee_id = ?', [$emp]);
      $payload = pushPayload($emp, (string) $row['title'], (string) $row['body'], (string) $row['link'], (string) $row['tag']);
      $res = [];
      foreach ($subs as $s) { $r = pushToSubscription($s, $payload, $keys, (string) $row['tag']); $res[] = $r; $stats[$r]++; }
      // try again later only when nothing reached any device and the push service was busy or unreachable
      $again = $res && !in_array('ok', $res, true) && in_array('retry', $res, true) && $tries + 1 < PUSH_MAX_TRIES;
      if (!$again) { q('DELETE FROM push_queue WHERE id = ?', [$row['id']]); if (!$res || !in_array('ok', $res, true)) $stats['dropped']++; }
    }
    // alerts older than a day are no use any more
    q('DELETE FROM push_queue WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
  } catch (Throwable $e) { error_log('[pos push flush] ' . $e->getMessage()); }
  return $stats;
}

/* ---------- routes ---------- */
/** Only the browsers' real push services (Chrome and Android, Firefox, Safari and iPhone, Edge), plus any host in config 'push_hosts'.
    Anything else could make the server send requests into its own network. */
const PUSH_HOSTS = ['fcm.googleapis.com', 'android.googleapis.com', 'push.services.mozilla.com', 'push.apple.com', 'notify.windows.com'];
function pushHostOk(string $endpoint): bool {
  $host = strtolower((string) parse_url($endpoint, PHP_URL_HOST));
  if ($host === '' || !preg_match('/^[a-z0-9.-]+$/', $host)) return false;
  foreach (array_merge(PUSH_HOSTS, array_map('strtolower', (array) cfg('push_hosts', []))) as $h) if ($host === $h || str_ends_with($host, '.' . $h)) return true;
  return false;
}
function pushValidSub(): array {
  $endpoint = trim((string) arg('endpoint', ''));
  $p = (string) arg('p256dh', ''); $a = (string) arg('auth', '');
  if (strlen($endpoint) > 1000 || !preg_match('~^https://[A-Za-z0-9.\-]+(:\d+)?/\S+$~', $endpoint)) fail('bad_endpoint');
  $host = strtolower((string) parse_url($endpoint, PHP_URL_HOST));
  if ($host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP) || !str_contains($host, '.') || !pushHostOk($endpoint)) fail('bad_endpoint'); // only public push services
  $raw = strlen($p) <= 120 ? b64uDecode($p) : false; $sec = strlen($a) <= 40 ? b64uDecode($a) : false;
  if ($raw === false || strlen($raw) !== 65 || $raw[0] !== "\x04" || $sec === false || strlen($sec) !== 16) fail('bad_keys');
  try { ecPublicFromRaw($raw); } catch (Throwable $e) { fail('bad_keys'); }
  return ['endpoint' => $endpoint, 'p256dh' => b64u($raw), 'auth' => b64u($sec)];
}
function a_pushKey(): array {
  $u = requireUser(); $k = vapidKeys();
  return ['key' => $k ? $k['public'] : null, 'on' => !(int) val('SELECT COALESCE(push_off, 0) FROM employees WHERE id = ?', [$u['id']]), // fresh: it may have just changed
    'devices' => (int) val('SELECT COUNT(*) FROM push_subscriptions WHERE employee_id = ?', [$u['id']])];
}
function a_pushSubscribe(): array {
  $u = requireUser(); need(pushReady(), 'push_not_ready', 400);
  $s = pushValidSub(); $hash = hash('sha256', $s['endpoint']);
  // one device belongs to whoever signed in on it last (a shared phone moves to the new person)
  q('DELETE FROM push_subscriptions WHERE endpoint_hash = ?', [$hash]);
  insert('push_subscriptions', ['employee_id' => $u['id'], 'endpoint' => $s['endpoint'], 'endpoint_hash' => $hash, 'p256dh' => $s['p256dh'], 'auth' => $s['auth'],
    'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200), 'created_at' => now(), 'fail_count' => 0]);
  $ids = array_column(all('SELECT id FROM push_subscriptions WHERE employee_id = ? ORDER BY id DESC', [$u['id']]), 'id');
  foreach (array_slice($ids, PUSH_MAX_DEVICES) as $old) q('DELETE FROM push_subscriptions WHERE id = ?', [$old]);
  if (!arg('quiet')) { // pressing Turn on means on; a quiet sync after sign in keeps the person's pause as it is
    if (!empty($u['push_off'])) update('employees', (int) $u['id'], ['push_off' => 0]);
    audit('push_on', $u['code']);
  }
  return a_pushKey();
}
function a_pushUnsubscribe(): array {
  $u = requireUser();
  $endpoint = trim((string) arg('endpoint', ''));
  if ($endpoint !== '') q('DELETE FROM push_subscriptions WHERE endpoint_hash = ? AND employee_id = ?', [hash('sha256', $endpoint), $u['id']]);
  if (arg('pause') !== null) { update('employees', (int) $u['id'], ['push_off' => arg('pause') ? 1 : 0]); audit(arg('pause') ? 'push_paused' : 'push_resumed', $u['code']); }
  elseif ($endpoint !== '') audit('push_off_device', $u['code']);
  return a_pushKey();
}
function a_pushTest(): array {
  $u = requireUser(); $keys = vapidKeys(); need((bool) $keys, 'push_not_ready', 400);
  $subs = all('SELECT * FROM push_subscriptions WHERE employee_id = ?', [$u['id']]);
  if (!$subs) fail('no_devices');
  $ar = ($u['lang'] ?? 'en') === 'ar';
  $payload = pushPayload((int) $u['id'], $ar ? 'أهلا! التنبيهات شغالة 🎉' : 'Hello! Alerts are working 🎉',
    $ar ? 'كده هيوصلك كل جديد على تليفونك' : 'From now on, news from People of Shiply reaches your phone', '#/home', 'pos-test');
  $out = ['sent' => 0, 'gone' => 0, 'failed' => 0];
  foreach ($subs as $s) { $r = pushToSubscription($s, $payload, $keys, 'pos-test'); $out[$r === 'ok' ? 'sent' : ($r === 'gone' ? 'gone' : 'failed')]++; }
  return ['result' => $out] + a_pushKey();
}
function a_pushStats(): array {
  $u = requireUser(); need(can($u, 'settings.manage') || hasRole($u, 'ceo'));
  return ['ready' => pushReady(), 'configured' => (string) cfg('vapid_private_pem', '') !== '',
    'people' => (int) val("SELECT COUNT(DISTINCT s.employee_id) FROM push_subscriptions s JOIN employees e ON e.id = s.employee_id WHERE e.status != 'left' AND COALESCE(e.push_off, 0) = 0"),
    'devices' => (int) val('SELECT COUNT(*) FROM push_subscriptions'),
    'paused' => (int) val("SELECT COUNT(*) FROM employees WHERE status != 'left' AND push_off = 1"),
    'staff' => (int) val("SELECT COUNT(*) FROM employees WHERE status != 'left'")];
}
