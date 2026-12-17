<?php
// People of Shiply: company mailboxes on the company's mail provider (Zoho Mail, or a self hosted mailcow).
// When someone joins, the system prepares short recommended addresses (no numbers, taken ones skipped). HR or the CEO picks
// one or types their own and presses "Create email": the mailbox is made on the provider, saved as the work email, and the
// temporary password is shown once (the provider asks the person to change it at first sign in). When someone leaves, the
// mailbox is turned off, never deleted, so the mail stays with the company.
// Settings live only in config.php: 'mail_provider' => ['type' => 'zoho' | 'mailcow' | 'off', ...] (an older 'mailcow' key
// alone still works). Keys, client secrets and refresh tokens are never written to the database, the screen, the audit log
// or a log file. Zoho's short lived access token (one hour) is cached in data/zoho_token.json (mode 600) without the refresh
// token or the secret. The temporary password is never stored: it is in one answer only.
declare(strict_types=1);

function mailboxMigrate(): void {
  addColumn('employees', 'mail_status', 'VARCHAR(20)'); // null (none made here), active, disabled, not_needed (no work email, so no paid mailbox)
}

/* ---------- settings (config.php only) ---------- */
/** The provider settings. 'mail_provider' wins; without it an older 'mailcow' key means mailcow; otherwise off. */
function mailProviderCfg(): array {
  $p = cfg('mail_provider');
  if (is_array($p) && $p) $c = $p;
  elseif (is_array(cfg('mailcow')) && cfg('mailcow')) $c = ['type' => 'mailcow'] + (array) cfg('mailcow');
  else $c = ['type' => 'off'];
  $type = strtolower(trim((string) ($c['type'] ?? 'off')));
  if (!in_array($type, ['zoho', 'mailcow', 'off'], true)) $type = 'off';
  $c['type'] = $type;
  $c['domain'] = strtolower(trim((string) ($c['domain'] ?? ''))) ?: 'shiply-eg.com';
  $c['enabled'] = !empty($c['enabled']);
  return $c;
}
function mailProvider(): string { return mailProviderCfg()['type']; }
function mailDomain(): string { return mailProviderCfg()['domain']; }
/** True when the provider is chosen, turned on and has what it needs to answer. */
function mailProviderReady(): bool {
  $t = mailProvider();
  return $t === 'zoho' ? zohoReady() : ($t === 'mailcow' ? mailcowReady() : false);
}
function mailcowCfg(): array {
  $c = mailProviderCfg();
  if ($c['type'] !== 'mailcow') return ['url' => '', 'api_key' => '', 'domain' => $c['domain'], 'quota_mb' => 2048, 'enabled' => false];
  return ['url' => rtrim((string) ($c['url'] ?? ''), '/'), 'api_key' => (string) ($c['api_key'] ?? ''), 'domain' => $c['domain'],
    'quota_mb' => (int) ($c['quota_mb'] ?? 2048) ?: 2048, 'enabled' => $c['enabled']];
}
function mailcowReady(): bool { $c = mailcowCfg(); return $c['enabled'] && $c['url'] !== '' && $c['api_key'] !== ''; }

/* ---------- what the rest of the system calls (any provider) ---------- */
// Errors are short codes that never carry a key, a token or a password:
// mail_off, mail_unreachable (no answer or a server error), mail_refused (the provider said no), mail_key_refused (sign in refused).
function mailExists(string $address): bool {
  $t = mailProvider();
  if ($t === 'zoho' && zohoReady()) return zohoExists($address);
  if ($t === 'mailcow' && mailcowReady()) return mailcowExists($address);
  throw new RuntimeException('mail_off');
}
/** Makes the mailbox with a temporary password the person must change at first sign in. */
function mailAdd(string $local, array $e, string $password): void {
  $t = mailProvider();
  if ($t === 'zoho' && zohoReady()) { zohoAdd($local, $e, $password); return; }
  if ($t === 'mailcow' && mailcowReady()) { mailcowAdd($local, (string) $e['name'], $password); return; }
  throw new RuntimeException('mail_off');
}
/** Turns the mailbox off (kept, never deleted). */
function mailDisable(string $address): void {
  $t = mailProvider();
  if ($t === 'zoho' && zohoReady()) { zohoDisable($address); return; }
  if ($t === 'mailcow' && mailcowReady()) { mailcowDisable($address); return; }
  throw new RuntimeException('mail_off');
}

/* ---------- mailcow ---------- */
/** One call to the mailcow API. Gives the decoded answer, or throws with a short reason that never carries the key or a password. */
function mailcowCall(string $method, string $path, ?array $body = null) {
  $c = mailcowCfg();
  if (!mailcowReady()) throw new RuntimeException('mail_off');
  if (!function_exists('curl_init')) throw new RuntimeException('mail_unreachable');
  $ch = curl_init($c['url'] . $path);
  $headers = ['X-API-Key: ' . $c['api_key'], 'Accept: application/json'];
  $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_CUSTOMREQUEST => $method];
  if ($body !== null) { $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE); $headers[] = 'Content-Type: application/json'; }
  $opts[CURLOPT_HTTPHEADER] = $headers;
  curl_setopt_array($ch, $opts);
  $raw = curl_exec($ch);
  $err = curl_errno($ch); $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  curl_close($ch);
  if ($raw === false || $err) throw new RuntimeException('mail_unreachable');
  if ($code === 401 || $code === 403) throw new RuntimeException('mail_key_refused');
  if ($code >= 400) throw new RuntimeException('mail_unreachable');
  $j = json_decode((string) $raw, true);
  if ($j === null && trim((string) $raw) !== 'null') throw new RuntimeException('mail_unreachable');
  return $j;
}
/** mailcow answers a change with a list of {type, msg}; success when no item says danger or error. */
function mailcowOk($answer): bool {
  if (!is_array($answer) || !$answer) return false;
  $items = isset($answer['type']) ? [$answer] : $answer;
  foreach ($items as $i) if (!is_array($i) || !in_array($i['type'] ?? '', ['success', 'info'], true)) return false;
  return true;
}
function mailcowExists(string $address): bool {
  $j = mailcowCall('GET', '/api/v1/get/mailbox/' . rawurlencode($address));
  return is_array($j) && !empty($j['username']);
}
function mailcowAdd(string $local, string $name, string $password): void {
  $c = mailcowCfg();
  $j = mailcowCall('POST', '/api/v1/add/mailbox', ['local_part' => $local, 'domain' => $c['domain'], 'name' => $name, 'quota' => (string) $c['quota_mb'],
    'password' => $password, 'password2' => $password, 'active' => '1', 'force_pw_update' => '1', 'tls_enforce_in' => '1', 'tls_enforce_out' => '1']);
  if (!mailcowOk($j)) throw new RuntimeException('mail_refused');
}
function mailcowDisable(string $address): void {
  $j = mailcowCall('POST', '/api/v1/edit/mailbox', ['items' => [$address], 'attr' => ['active' => '0']]);
  if (!mailcowOk($j)) throw new RuntimeException('mail_refused');
}

/* ---------- Zoho Mail (Organization API) ----------
   Checked against Zoho's API documentation on 2026-12-16:
   Data center hosts: https://www.zoho.com/mail/help/api/getting-started-with-api.html (mail.zoho.<dc>, Canada mail.zohocloud.ca)
     and https://www.zoho.com/accounts/protocol/oauth/multi-dc.html (accounts.zoho.<dc>, Canada accounts.zohocloud.ca)
   Access token from the refresh token: POST https://accounts.zoho.<dc>/oauth/v2/token
     grant_type=refresh_token, refresh_token, client_id, client_secret; answer access_token, expires_in 3600
     https://www.zoho.com/mail/help/api/using-oauth-2.html  (header: Authorization: Zoho-oauthtoken <access_token>)
   Does the address exist: GET https://mail.zoho.<dc>/api/organization/{zoid}/accounts/{emailAddress}
     scope ZohoMail.organization.accounts.READ; https://www.zoho.com/mail/help/api/get-single-user.html
   Add user: POST https://mail.zoho.<dc>/api/organization/{zoid}/accounts
     {primaryEmailAddress, password, firstName, lastName, displayName, employeeId, role: member, oneTimePassword: true}
     oneTimePassword true makes the person change the password at first sign in
     scope ZohoMail.organization.accounts.CREATE; https://www.zoho.com/mail/help/api/post-add-user-to-org.html
   Disable user (never delete): PUT https://mail.zoho.<dc>/api/organization/{zoid}/accounts/{accountId}
     {mode: disableUser, zuid, blockIncoming: false, removeMailforward: true, removeGroupMembership: true, removeAlias: false}
     scope ZohoMail.organization.accounts.UPDATE; https://www.zoho.com/mail/help/api/put-to-disable-user.html
   Scopes asked for in the Self Client: ZohoMail.organization.accounts.READ,ZohoMail.organization.accounts.CREATE,ZohoMail.organization.accounts.UPDATE
   (ZohoMail.organization.accounts.ALL also covers them, but it includes delete, which this system never needs). */
function zohoCfg(): array {
  $c = mailProviderCfg();
  $dc = strtolower(trim((string) ($c['dc'] ?? 'eu'))) ?: 'eu';
  if (!preg_match('/^[a-z]{2,3}(\.[a-z]{2})?$/', $dc)) $dc = 'eu';
  $base = $dc === 'ca' ? 'zohocloud.ca' : 'zoho.' . $dc;
  return ['dc' => $dc, 'client_id' => (string) ($c['client_id'] ?? ''), 'client_secret' => (string) ($c['client_secret'] ?? ''),
    'refresh_token' => (string) ($c['refresh_token'] ?? ''), 'zoid' => preg_replace('/\D/', '', (string) ($c['zoid'] ?? '')),
    'domain' => $c['domain'], 'enabled' => $c['type'] === 'zoho' && $c['enabled'],
    // the two hosts come from the data center; mail_url and accounts_url may be set only to test against a stand in
    'mail_url' => rtrim((string) ($c['mail_url'] ?? ('https://mail.' . $base)), '/'),
    'accounts_url' => rtrim((string) ($c['accounts_url'] ?? ('https://accounts.' . $base)), '/')];
}
function zohoReady(): bool {
  $c = zohoCfg();
  return $c['enabled'] && $c['client_id'] !== '' && $c['client_secret'] !== '' && $c['refresh_token'] !== '' && $c['zoid'] !== '';
}
/** One HTTP request. Gives [status, decoded body or null]; throws mail_unreachable when nothing comes back. */
function zohoHttp(string $method, string $url, array $headers, ?string $body): array {
  if (!function_exists('curl_init')) throw new RuntimeException('mail_unreachable');
  $ch = curl_init($url);
  $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers];
  if ($body !== null) $opts[CURLOPT_POSTFIELDS] = $body;
  curl_setopt_array($ch, $opts);
  $raw = curl_exec($ch);
  $err = curl_errno($ch); $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  curl_close($ch);
  if ($raw === false || $err || $code === 0) throw new RuntimeException('mail_unreachable');
  $j = json_decode((string) $raw, true);
  return [$code, is_array($j) ? $j : null];
}
/** The cache file for the access token. It holds only the token, when it ends and a fingerprint of the client, never the secret or refresh token. */
function zohoTokenFile(): string { return POS_ROOT . '/data/zoho_token.json'; }
function zohoTokenFingerprint(array $c): string { return hash('sha256', $c['accounts_url'] . '|' . $c['client_id'] . '|' . $c['refresh_token']); }
/** A valid access token: the cached one while it has more than two minutes left, otherwise a new one from the refresh token. */
function zohoAccessToken(bool $fresh = false): string {
  $c = zohoCfg(); $fp = zohoTokenFingerprint($c); $file = zohoTokenFile();
  if (!$fresh && is_file($file)) {
    $t = json_decode((string) @file_get_contents($file), true);
    if (is_array($t) && ($t['fp'] ?? '') === $fp && (int) ($t['until'] ?? 0) > time() + 120 && !empty($t['token'])) return (string) $t['token'];
  }
  [$code, $j] = zohoHttp('POST', $c['accounts_url'] . '/oauth/v2/token', ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
    http_build_query(['grant_type' => 'refresh_token', 'refresh_token' => $c['refresh_token'], 'client_id' => $c['client_id'], 'client_secret' => $c['client_secret']]));
  if ($code >= 500) throw new RuntimeException('mail_unreachable');
  if (!is_array($j) || empty($j['access_token'])) throw new RuntimeException('mail_key_refused'); // Zoho answers a wrong client or refresh token with {"error": ...}
  $token = (string) $j['access_token'];
  $tmp = $file . '.' . bin2hex(random_bytes(4));
  $old = umask(0077);
  if (@file_put_contents($tmp, json_encode(['token' => $token, 'until' => time() + max(60, (int) ($j['expires_in'] ?? 3600)), 'fp' => $fp])) !== false) { @chmod($tmp, 0600); @rename($tmp, $file); }
  else @unlink($tmp);
  umask($old);
  return $token;
}
/** One call to the Zoho Mail API. On 401 the token is fetched again once (it may have ended early or been revoked). Gives [status, body]. */
function zohoCall(string $method, string $path, ?array $body = null): array {
  $c = zohoCfg();
  if (!zohoReady()) throw new RuntimeException('mail_off');
  $send = function (string $token) use ($c, $method, $path, $body): array {
    $h = ['Authorization: Zoho-oauthtoken ' . $token, 'Accept: application/json'];
    if ($body !== null) $h[] = 'Content-Type: application/json';
    return zohoHttp($method, $c['mail_url'] . '/api/organization/' . $c['zoid'] . $path, $h, $body === null ? null : json_encode($body, JSON_UNESCAPED_UNICODE));
  };
  $r = $send(zohoAccessToken());
  if ($r[0] === 401) { @unlink(zohoTokenFile()); $r = $send(zohoAccessToken(true)); }
  if ($r[0] === 401 || $r[0] === 403) throw new RuntimeException('mail_key_refused');
  if ($r[0] >= 500) throw new RuntimeException('mail_unreachable');
  return $r;
}
/** Zoho says "no such user" with 404, or with an error code in the body. */
function zohoNotFound(array $r): bool {
  if ($r[0] === 404 || (int) ($r[1]['status']['code'] ?? 0) === 404) return true;
  $ec = (string) ($r[1]['data']['errorCode'] ?? '');
  return $r[0] >= 400 && (bool) preg_match('/NOT_?EXIST|NOT_?FOUND|NO_?SUCH|INVALID_?(USER|ACCOUNT|EMAIL)/i', $ec);
}
/** The user that owns this address, or null. */
function zohoUser(string $address): ?array {
  $r = zohoCall('GET', '/accounts/' . str_replace('%40', '@', rawurlencode($address))); // the address as Zoho's sample writes it
  if (zohoNotFound($r)) return null;
  if ($r[0] >= 400 || !is_array($r[1])) throw new RuntimeException('mail_unreachable');
  $d = $r[1]['data'] ?? null;
  if (isset($d[0]) && is_array($d[0])) $d = $d[0];
  return is_array($d) && (!empty($d['zuid']) || !empty($d['accountId']) || !empty($d['primaryEmailAddress'])) ? $d : null;
}
function zohoExists(string $address): bool { return zohoUser($address) !== null; }
function zohoAdd(string $local, array $e, string $password): void {
  $c = zohoCfg();
  $words = array_values(array_filter(preg_split('/\s+/', trim((string) $e['name'])) ?: [], fn($w) => $w !== ''));
  $first = $words[0] ?? $local; $last = count($words) > 1 ? implode(' ', array_slice($words, 1)) : $first; // Zoho needs a last name
  $r = zohoCall('POST', '/accounts', ['primaryEmailAddress' => $local . '@' . $c['domain'], 'password' => $password,
    'firstName' => $first, 'lastName' => $last, 'displayName' => trim((string) $e['name']) ?: $local, 'employeeId' => (string) ($e['code'] ?? ''),
    'role' => 'member', 'oneTimePassword' => true]);
  $code = (int) ($r[1]['status']['code'] ?? $r[0]);
  if ($r[0] >= 400 || !in_array($code, [200, 201], true)) throw new RuntimeException('mail_refused');
}
function zohoDisable(string $address): void {
  $u = zohoUser($address);
  if (!$u || empty($u['accountId']) || empty($u['zuid'])) throw new RuntimeException('mail_refused');
  $r = zohoCall('PUT', '/accounts/' . rawurlencode((string) $u['accountId']), ['mode' => 'disableUser', 'zuid' => (string) $u['zuid'],
    'blockIncoming' => false, 'removeMailforward' => true, 'removeGroupMembership' => true, 'removeAlias' => false]);
  $code = (int) ($r[1]['status']['code'] ?? $r[0]);
  if ($r[0] >= 400 || $code !== 200) throw new RuntimeException('mail_refused');
}

/* ---------- the address ---------- */
/** The English name as plain lowercase words a to z (accents dropped, anything else removed). */
function mailNameParts(string $name): array {
  $s = trim($name);
  if (function_exists('iconv')) { $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s); if ($t !== false) $s = $t; }
  return array_values(array_filter(array_map(fn($w) => preg_replace('/[^a-z]/', '', strtolower($w)), preg_split('/\s+/', $s) ?: []), fn($w) => $w !== ''));
}
/** Short first, never a number: first, first.l, f.last, first.last, then first.second, first.third ... */
function mailCandidates(string $name): array {
  $p = mailNameParts($name); if (!$p) return [];
  $f = $p[0]; $out = [$f];
  if (count($p) > 1) {
    $l = $p[count($p) - 1];
    $out[] = $f . '.' . $l[0]; $out[] = $f[0] . '.' . $l; $out[] = $f . '.' . $l;
    for ($i = 1; $i < count($p) - 1; $i++) $out[] = $f . '.' . $p[$i];
  }
  return array_values(array_unique($out));
}
/** A first part HR typed: lowercase letters and single dots only (no numbers), starting and ending with a letter. */
function mailLocalValid(string $s): bool { return (bool) preg_match('/^[a-z]+(\.[a-z]+)*$/', $s) && strlen($s) <= 64; }
/** Taken here: anyone's work email, also people who left (their mailbox is kept). */
function mailTakenHere(string $address, int $exceptEmp = 0): bool {
  return (bool) val('SELECT COUNT(*) FROM employees WHERE LOWER(email) = ? AND id != ?', [strtolower($address), $exceptEmp]);
}
/** The recommended addresses still free (here, and on the mail provider when it answers). */
function mailSuggestions(array $e): array {
  $d = mailDomain(); $out = [];
  $ask = mailProviderReady();
  foreach (mailCandidates((string) $e['name']) as $l) {
    $a = $l . '@' . $d;
    if (mailTakenHere($a, (int) $e['id'])) continue;
    if ($ask) { try { if (mailExists($a)) continue; } catch (Throwable $ex) { $ask = false; } } // unreachable: show them, the create step checks again
    $out[] = $l;
  }
  return $out;
}
/** A strong temporary password: 16 characters with upper and lower case letters, digits and a sign, no look alike characters. */
function mailTempPassword(): string {
  $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789', '!#%+=?@'];
  $all = implode('', $sets); $p = [];
  foreach ($sets as $s) $p[] = $s[random_int(0, strlen($s) - 1)];
  while (count($p) < 16) $p[] = $all[random_int(0, strlen($all) - 1)];
  for ($i = count($p) - 1; $i > 0; $i--) { $j = random_int(0, $i); [$p[$i], $p[$j]] = [$p[$j], $p[$i]]; }
  return implode('', $p);
}

/* ---------- turning it off when someone leaves ---------- */
/** Turns off the mailbox of someone who left (kept, never deleted). Never throws: on failure it stays active and the next background run tries again. */
function mailboxDisableFor(int $empId): array {
  $e = one('SELECT * FROM employees WHERE id = ?', [$empId]);
  if (!$e || ($e['mail_status'] ?? '') !== 'active') return ['status' => 'skipped'];
  $address = strtolower((string) $e['email']);
  if (!str_ends_with($address, '@' . mailDomain())) return ['status' => 'skipped'];
  try { mailDisable($address); }
  catch (Throwable $ex) {
    $why = in_array($ex->getMessage(), ['mail_refused', 'mail_key_refused', 'mail_unreachable', 'mail_off'], true) ? $ex->getMessage() : 'mail_unreachable';
    $key = 'mail_disable_failed_' . $empId; // one audit line and one HR notice per leaver, not one per try
    if (!setting($key)) { setSetting($key, now()); audit('mailbox_disable_failed', (string) $e['code'], ['address' => $address, 'reason' => $why]);
      notifyRole('hr', tx('Mailbox still on: ' . nameEn($e), 'الإيميل لسه شغال: ' . nameAr($e)), tx('The mail server did not answer, so ' . $address . ' is still on. The system tries again by itself.', 'سيرفر الإيميل مردش، فالإيميل ' . $address . ' لسه شغال. النظام هيحاول تاني لوحده.'), '#/people/' . $empId); }
    return ['status' => 'failed', 'address' => $address, 'error' => $why];
  }
  update('employees', $empId, ['mail_status' => 'disabled']);
  q('DELETE FROM settings WHERE k = ?', ['mail_disable_failed_' . $empId]);
  audit('mailbox_disabled', (string) $e['code'], ['address' => $address]);
  return ['status' => 'disabled', 'address' => $address];
}
/** Background job: every leaver whose last day has passed (offboarding, final settlement, probation ending) gets the mailbox turned off. */
function mailboxLeaverSweep(): void {
  foreach (all("SELECT id FROM employees WHERE mail_status = 'active' AND (status = 'left' OR (left_at IS NOT NULL AND left_at != '' AND left_at < ?))", [today()]) as $r)
    mailboxDisableFor((int) $r['id']);
}

/* ---------- actions (HR and the CEO) ---------- */
function canManageMailboxes(array $u): bool { return hasRole($u, 'hr', 'ceo') && can($u, 'people.edit'); }
/** The work email card: the recommended addresses still free for this person. */
function a_mailboxSuggest(): array {
  $u = requireUser(); need(canManageMailboxes($u));
  $e = one('SELECT * FROM employees WHERE id = ?', [(int) arg('employee_id')]); if (!$e) fail('not_found', 404);
  return ['domain' => mailDomain(), 'enabled' => mailProviderReady(), 'has_email' => (string) $e['email'] !== '', 'email' => $e['email'] ?: null,
    'mail_status' => $e['mail_status'] ?? null, 'not_needed' => ($e['mail_status'] ?? '') === 'not_needed', 'suggestions' => (string) $e['email'] === '' && $e['status'] !== 'left' ? mailSuggestions($e) : []];
}
/** Work email fields: only the first part is typed; the domain is fixed. Says whether that address is free.
    Anyone signed in may ask (a person changing their own work email asks HR to confirm it anyway). */
function a_mailboxCheck(): array {
  requireUser();
  $local = strtolower(trim((string) arg('local', '')));
  $domain = mailDomain(); $address = $local . '@' . $domain;
  $out = ['domain' => $domain, 'local' => $local, 'address' => $local === '' ? '' : $address, 'valid' => $local !== '' && mailLocalValid($local), 'taken' => false];
  if (!$out['valid']) return $out;
  $out['taken'] = mailTakenHere($address, (int) arg('employee_id', 0));
  if (!$out['taken'] && mailProviderReady()) { try { $out['taken'] = mailExists($address); } catch (Throwable $ex) { $out['server_unknown'] = true; } }
  return $out;
}
/** HR presses "Create email": the mailbox is made on the mail provider and saved as the work email. Nothing is saved when it fails. */
function a_mailboxCreate(): array {
  $u = requireUser(); need(canManageMailboxes($u));
  $e = one('SELECT * FROM employees WHERE id = ?', [(int) arg('employee_id')]); if (!$e) fail('not_found', 404);
  if ($e['status'] === 'left' || $e['role'] === 'legal') fail('wrong_status', 409);
  if ((string) $e['email'] !== '') fail('has_work_email', 409);
  $local = strtolower(str('local', 80));
  if (str_contains($local, '@')) $local = substr($local, 0, strpos($local, '@'));
  if (!mailLocalValid($local)) fail('bad_mail_local');
  $address = $local . '@' . mailDomain();
  if (mailTakenHere($address, (int) $e['id'])) fail('mail_taken', 409);
  if (!mailProviderReady()) fail('mailcow_off', 503); // the screen's error codes kept their first name; they mean "the mail provider"
  try {
    if (mailExists($address)) fail('mail_taken', 409);
    $password = mailTempPassword();
    mailAdd($local, $e, $password);
  } catch (ApiError $ex) { throw $ex; }
  catch (Throwable $ex) {
    $why = in_array($ex->getMessage(), ['mail_refused', 'mail_key_refused', 'mail_unreachable', 'mail_off'], true) ? $ex->getMessage() : 'mail_unreachable';
    audit('mailbox_create_failed', (string) $e['code'], ['address' => $address, 'provider' => mailProvider(), 'reason' => $why]);
    fail(in_array($why, ['mail_refused', 'mail_key_refused'], true) ? 'mailcow_refused' : 'mailcow_unreachable', 503);
  }
  update('employees', (int) $e['id'], ['email' => $address, 'mail_status' => 'active']);
  audit('mailbox_created', (string) $e['code'], ['address' => $address, 'provider' => mailProvider()]);
  return ['address' => $address, 'password' => $password, 'force_change' => true];
}
/** HR or the CEO says whether a person without a work email needs one: need=0 keeps them off the list and uses no paid mailbox. */
function a_mailboxNeed(): array {
  $u = requireUser(); need(canManageMailboxes($u));
  $e = one('SELECT * FROM employees WHERE id = ?', [(int) arg('employee_id')]); if (!$e) fail('not_found', 404);
  if ((string) $e['email'] !== '') fail('has_work_email', 409);
  $needed = (string) arg('need', '1') !== '0';
  update('employees', (int) $e['id'], ['mail_status' => $needed ? null : 'not_needed']);
  audit($needed ? 'mailbox_needed' : 'mailbox_not_needed', (string) $e['code']);
  return ['not_needed' => !$needed];
}
/** HR's list: people still working here with no work email yet (not those marked as not needing one). */
function a_mailboxMissing(): array {
  $u = requireUser(); need(canManageMailboxes($u));
  return ['people' => all("SELECT id, code, name, name_ar, title, hire_date FROM employees WHERE status != 'left' AND role != 'legal' AND code != 'ADMIN' AND (email IS NULL OR email = '') AND (mail_status IS NULL OR mail_status != 'not_needed') ORDER BY code"),
    'enabled' => mailProviderReady(), 'domain' => mailDomain()];
}
