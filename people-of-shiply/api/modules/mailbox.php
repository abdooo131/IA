<?php
// People of Shiply: company mailboxes on Shiply's own mail server (mailcow).
// When someone joins, the system prepares short recommended addresses (no numbers, taken ones skipped). HR or the CEO picks
// one or types their own and presses "Create email": the mailbox is made on mailcow, saved as the work email, and the
// temporary password is shown once (mailcow asks the person to change it at first sign in). When someone leaves, the
// mailbox is turned off, never deleted, so the mail stays with the company.
// Settings live only in config.php ('mailcow' => url, api_key, domain, quota_mb, enabled). The API key is never written to
// the database, the screen, the audit log or a file. The temporary password is never stored: it is in one answer only.
declare(strict_types=1);

function mailboxMigrate(): void {
  addColumn('employees', 'mail_status', 'VARCHAR(20)'); // null (none made here), active, disabled
}

/* ---------- settings (config.php only) ---------- */
function mailcowCfg(): array {
  $c = (array) (cfg('mailcow') ?: []);
  return ['url' => rtrim((string) ($c['url'] ?? ''), '/'), 'api_key' => (string) ($c['api_key'] ?? ''), 'domain' => strtolower(trim((string) ($c['domain'] ?? ''))) ?: 'shiply-eg.com',
    'quota_mb' => (int) ($c['quota_mb'] ?? 2048) ?: 2048, 'enabled' => !empty($c['enabled'])];
}
function mailcowReady(): bool { $c = mailcowCfg(); return $c['enabled'] && $c['url'] !== '' && $c['api_key'] !== ''; }
function mailDomain(): string { return mailcowCfg()['domain']; }

/* ---------- the API client ---------- */
/** One call to the mailcow API. Gives the decoded answer, or throws with a short reason that never carries the key or a password. */
function mailcowCall(string $method, string $path, ?array $body = null) {
  $c = mailcowCfg();
  if (!mailcowReady()) throw new RuntimeException('mailcow_off');
  if (!function_exists('curl_init')) throw new RuntimeException('mailcow_unreachable');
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
  if ($raw === false || $err) throw new RuntimeException('mailcow_unreachable');
  if ($code === 401 || $code === 403) throw new RuntimeException('mailcow_key_refused');
  if ($code >= 400) throw new RuntimeException('mailcow_unreachable');
  $j = json_decode((string) $raw, true);
  if ($j === null && trim((string) $raw) !== 'null') throw new RuntimeException('mailcow_bad_answer');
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
  if (!mailcowOk($j)) throw new RuntimeException('mailcow_refused');
}
function mailcowDisable(string $address): void {
  $j = mailcowCall('POST', '/api/v1/edit/mailbox', ['items' => [$address], 'attr' => ['active' => '0']]);
  if (!mailcowOk($j)) throw new RuntimeException('mailcow_refused');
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
/** The recommended addresses still free (here, and on mailcow when it answers). */
function mailSuggestions(array $e): array {
  $d = mailDomain(); $out = [];
  $ask = mailcowReady();
  foreach (mailCandidates((string) $e['name']) as $l) {
    $a = $l . '@' . $d;
    if (mailTakenHere($a, (int) $e['id'])) continue;
    if ($ask) { try { if (mailcowExists($a)) continue; } catch (Throwable $ex) { $ask = false; } } // unreachable: show them, the create step checks again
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
  try { mailcowDisable($address); }
  catch (Throwable $ex) {
    $why = $ex->getMessage();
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
  return ['domain' => mailDomain(), 'enabled' => mailcowReady(), 'has_email' => (string) $e['email'] !== '', 'email' => $e['email'] ?: null,
    'mail_status' => $e['mail_status'] ?? null, 'suggestions' => (string) $e['email'] === '' && $e['status'] !== 'left' ? mailSuggestions($e) : []];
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
  if (!$out['taken'] && mailcowReady()) { try { $out['taken'] = mailcowExists($address); } catch (Throwable $ex) { $out['server_unknown'] = true; } }
  return $out;
}
/** HR presses "Create email": the mailbox is made on mailcow and saved as the work email. Nothing is saved when it fails. */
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
  if (!mailcowReady()) fail('mailcow_off', 503);
  try {
    if (mailcowExists($address)) fail('mail_taken', 409);
    $password = mailTempPassword();
    mailcowAdd($local, (string) $e['name'], $password);
  } catch (ApiError $ex) { throw $ex; }
  catch (Throwable $ex) { audit('mailbox_create_failed', (string) $e['code'], ['address' => $address, 'reason' => $ex->getMessage()]); fail($ex->getMessage() === 'mailcow_refused' ? 'mailcow_refused' : 'mailcow_unreachable', 503); }
  update('employees', (int) $e['id'], ['email' => $address, 'mail_status' => 'active']);
  audit('mailbox_created', (string) $e['code'], ['address' => $address]);
  return ['address' => $address, 'password' => $password, 'force_change' => true];
}
/** HR's list: people still working here with no work email yet. */
function a_mailboxMissing(): array {
  $u = requireUser(); need(canManageMailboxes($u));
  return ['people' => all("SELECT id, code, name, name_ar, title, hire_date FROM employees WHERE status != 'left' AND role != 'legal' AND code != 'ADMIN' AND (email IS NULL OR email = '') ORDER BY code"),
    'enabled' => mailcowReady(), 'domain' => mailDomain()];
}
