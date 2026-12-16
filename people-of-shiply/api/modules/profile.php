<?php
// People of Shiply: profile self service and email for important notifications.
// A person updates their own mobile, address and emergency contact from My file. A new email address waits for HR to confirm it.
// Their manager is not told; HR sees every change in a log.
declare(strict_types=1);

const SELF_FIELDS = ['mobile', 'address', 'emergency_contact', 'email'];

function cleanDigits(string $v): string { return strtr($v, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']); }

function profileChangeRow(array $c): array {
  $c['id'] = (int) $c['id']; $c['employee_id'] = (int) $c['employee_id'];
  if (!empty($c['decided_by'])) $c['decided_by_name'] = val('SELECT name FROM employees WHERE id = ?', [$c['decided_by']]);
  return $c;
}

function a_profileSave(): array {
  $u = requireUser();
  $in = (array) arg('profile', []);
  $changed = [];
  foreach (SELF_FIELDS as $k) {
    if (!array_key_exists($k, $in)) continue;
    $v = trim(mb_substr((string) $in[$k], 0, $k === 'address' ? 300 : 200));
    if ($k === 'mobile') { if ($v === '') fail('missing_mobile'); $v = normPhone($v); if ($v === null) fail('bad_phone'); } // an Egyptian mobile, kept as 01xxxxxxxxx
    if ($k === 'email') { $v = strtolower($v); if ($v === '' || $v === strtolower((string) $u['email'])) continue; if (!filter_var($v, FILTER_VALIDATE_EMAIL)) fail('bad_email'); }
    if ($k === 'emergency_contact') $v = cleanDigits($v);
    if ($v === (string) ($u[$k] ?? '')) continue;
    if ($k === 'email') {
      // a new work email changes where Slack and email notices go, so HR confirms it first
      q("UPDATE profile_changes SET status = 'replaced', decided_at = ? WHERE employee_id = ? AND field = 'email' AND status = 'pending'", [now(), $u['id']]);
      insert('profile_changes', ['employee_id' => $u['id'], 'field' => 'email', 'old_value' => $u['email'], 'new_value' => $v, 'status' => 'pending', 'created_at' => now()]);
      foreach (all("SELECT id FROM employees WHERE role IN ('hr','ceo') AND status != 'left' AND id != ?", [$u['id']]) as $h)
        notify((int) $h['id'], tx('New email to confirm: ' . nameEn($u), 'تأكيد إيميل جديد: ' . nameAr($u)), tx($u['code'] . ' asked to change their email to ' . $v . '. Please confirm it.', $u['code'] . ' طلب يغير إيميله لـ ' . $v . '. أكده من فضلك'), '#/people/' . $u['id']);
    } else {
      update('employees', (int) $u['id'], [$k => $v]);
      insert('profile_changes', ['employee_id' => $u['id'], 'field' => $k, 'old_value' => $u[$k], 'new_value' => $v, 'status' => 'applied', 'created_at' => now()]);
    }
    $changed[] = $k;
  }
  if ($changed) audit('profile_self_update', $u['code'], $changed);
  return ['changed' => $changed, 'pending_email' => val("SELECT new_value FROM profile_changes WHERE employee_id = ? AND field = 'email' AND status = 'pending' ORDER BY id DESC", [$u['id']])];
}

/** The change log: HR and the CEO see anyone's (or everyone's latest), a person sees their own. */
function a_profileChanges(): array {
  $u = requireUser();
  $id = (int) arg('employee_id', 0);
  if (!can($u, 'people.edit')) { need(!$id || $id === (int) $u['id']); $id = (int) $u['id']; }
  $rows = $id ? all('SELECT * FROM profile_changes WHERE employee_id = ? ORDER BY id DESC LIMIT 100', [$id])
    : all('SELECT c.*, e.code, e.name, e.name_ar FROM profile_changes c JOIN employees e ON e.id = c.employee_id ORDER BY c.id DESC LIMIT 200');
  return ['changes' => array_map('profileChangeRow', $rows), 'can_decide' => can($u, 'people.edit')];
}

function a_profileChangeDecide(): array {
  $u = requireUser(); need(can($u, 'people.edit'));
  $c = one('SELECT * FROM profile_changes WHERE id = ?', [(int) arg('id')]); if (!$c) fail('not_found', 404);
  need($c['status'] === 'pending', 'wrong_status', 409);
  if ((int) $c['employee_id'] === (int) $u['id'] && $u['role'] !== 'ceo') fail('not_self', 403);
  $e = employeeRow((int) $c['employee_id']);
  if (arg('ok')) {
    if (val('SELECT COUNT(*) FROM employees WHERE LOWER(email) = ? AND id != ?', [strtolower((string) $c['new_value']), $e['id']])) fail('email_taken');
    update('employees', (int) $e['id'], ['email' => $c['new_value'], 'slack_id' => null]); // Slack finds the person again by the new email
    update('profile_changes', (int) $c['id'], ['status' => 'confirmed', 'decided_by' => $u['id'], 'decided_at' => now()]);
    audit('profile_email_confirmed', $e['code'], ['old' => $c['old_value'], 'new' => $c['new_value']]);
    notify((int) $e['id'], tx('Your new email is confirmed', 'إيميلك الجديد اتأكد'), tx('HR confirmed your new email: ' . $c['new_value'], 'الموارد البشرية أكدت إيميلك الجديد: ' . $c['new_value']), '#/me');
  } else {
    $why = str('note', 300); if ($why === '') fail('missing_reason');
    update('profile_changes', (int) $c['id'], ['status' => 'rejected', 'decided_by' => $u['id'], 'decided_at' => now(), 'note' => $why]);
    audit('profile_email_rejected', $e['code'], ['new' => $c['new_value'], 'reason' => $why]);
    notify((int) $e['id'], tx('Your new email was not confirmed', 'الإيميل الجديد متأكدش'), tx('HR did not confirm the new email: ' . $why, 'الموارد البشرية مأكدتش الإيميل الجديد: ' . $why), '#/me');
  }
  return a_profileChanges();
}

/* ---------- email for important notifications (optional) ----------
   config.php: 'mail_from' => 'people@shiply-eg.com' with PHP mail(), or 'smtp' => ['host', 'port', 'user', 'pass', 'secure' => 'tls'|'ssl'].
   'mail_log' => true writes every would be email to data/mail.log instead of sending it (for testing). Web push is not part of this system. */

function emailAvailable(): bool {
  if (cfg('mail_log')) return true;
  $s = cfg('smtp'); if (is_array($s) && !empty($s['host'])) return true;
  return (bool) cfg('mail_from') && function_exists('mail') && (string) ini_get('sendmail_path') !== '';
}
/** Important notices only: approvals, requests, documents, cases, papers, pay and policy. Daily attendance and CRM reminders stay in the app. */
function emailWorthy(string $link): bool {
  foreach (['#/approvals', '#/requests', '#/documents', '#/cases', '#/papers', '#/payslips', '#/payroll', '#/policies', '#/people', '#/me'] as $p) if (str_starts_with($link, $p)) return true;
  return false;
}
function mailQueue(int $empId, string $title, string $body, string $link, string $kind = ''): void {
  static $hooked = false;
  if (!emailAvailable()) return;
  $e = one("SELECT id, email, notify_email, lang, mail_off FROM employees WHERE id = ? AND status != 'left'", [$empId]);
  if (!$e || !filter_var((string) $e['email'], FILTER_VALIDATE_EMAIL)) return;
  // the types the CEO chose always go by email to everyone with an email (a non essential type can be turned off by the person);
  // on top of that, people who chose email get every important notice
  $always = function_exists('mailAlways') && mailAlways($kind, $e);
  if (!$always && !((int) $e['notify_email'] && emailWorthy($link))) return;
  $GLOBALS['MAIL_OUT'][] = [(int) $e['id'], $e['email'], $title, $body, $link, $kind];
  if (!$hooked) { $hooked = true; register_shutdown_function('mailFlush'); }
}
function mailFlush(): void {
  if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
  foreach ($GLOBALS['MAIL_OUT'] ?? [] as [$empId, $to, $title, $body, $link, $kind]) {
    try { [$subject, $text] = mailCompose($empId, $title, $body, $link, $kind); sendMail($to, $subject, $text); } catch (Throwable $ex) { error_log('[pos mail] ' . $ex->getMessage()); }
  }
  $GLOBALS['MAIL_OUT'] = [];
}
/** Subject and text in the person's own language, with a link to the page and, for a type that is not essential, a way to stop it. */
function mailCompose(int $empId, string $title, string $body, string $link, string $kind = ''): array {
  $lang = langOf($empId); $ar = $lang === 'ar';
  $title = inLang($title, $lang); $body = inLang($body, $lang);
  $url = rtrim((string) cfg('app_url', ''), '/');
  $text = $title . "\n\n" . ($body !== '' ? $body . "\n\n" : '') . ($url && $link ? ($ar ? 'افتح: ' : 'Open: ') . $url . '/' . $link . "\n\n" : '')
    . ($ar ? 'مع حب، فريق شيبلي' : 'With care, the Shiply family') . "\nPeople of Shiply";
  if ($kind !== '' && function_exists('mailUnsubLine')) $text .= mailUnsubLine($empId, $kind, $lang);
  return ['People of Shiply: ' . mb_substr($title, 0, 120), $text];
}
function sendMail(string $to, string $subject, string $text): bool {
  $from = (string) (cfg('mail_from') ?: (cfg('smtp')['user'] ?? 'no-reply@localhost'));
  if (cfg('mail_log')) {
    $line = json_encode(['at' => now(), 'to' => $to, 'from' => $from, 'subject' => $subject, 'text' => $text], JSON_UNESCAPED_UNICODE) . "\n";
    return (bool) file_put_contents(POS_ROOT . '/data/mail.log', $line, FILE_APPEND | LOCK_EX);
  }
  $headers = ['From' => 'People of Shiply <' . $from . '>', 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'];
  $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
  $s = cfg('smtp');
  if (is_array($s) && !empty($s['host'])) return smtpSend($s, $from, $to, $encSubject, $headers, chunk_split(base64_encode($text)));
  $h = ''; foreach ($headers as $k => $v) $h .= "$k: $v\r\n";
  return mail($to, $encSubject, chunk_split(base64_encode($text)), rtrim($h));
}
/** A small SMTP client: plain, STARTTLS ('tls', port 587) or SSL ('ssl', port 465), with AUTH LOGIN. */
function smtpSend(array $s, string $from, string $to, string $subject, array $headers, string $body): bool {
  $secure = $s['secure'] ?? 'tls'; $port = (int) ($s['port'] ?? ($secure === 'ssl' ? 465 : 587));
  $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $s['host'] . ':' . $port, $errno, $err, 10);
  if (!$fp) throw new RuntimeException('smtp connect: ' . $err);
  stream_set_timeout($fp, 10);
  $read = function () use ($fp): string { $all = ''; while (($l = fgets($fp, 1024)) !== false) { $all .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $all; };
  $cmd = function (string $c, array $ok) use ($fp, $read): string { if ($c !== '') fwrite($fp, $c . "\r\n"); $r = $read(); if (!in_array((int) substr($r, 0, 3), $ok, true)) throw new RuntimeException('smtp: ' . trim($r)); return $r; };
  $host = gethostname() ?: 'localhost';
  $cmd('', [220]);
  $cmd('EHLO ' . $host, [250]);
  if ($secure === 'tls') { $cmd('STARTTLS', [220]); if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('smtp tls'); $cmd('EHLO ' . $host, [250]); }
  if (!empty($s['user'])) { $cmd('AUTH LOGIN', [334]); $cmd(base64_encode((string) $s['user']), [334]); $cmd(base64_encode((string) ($s['pass'] ?? '')), [235]); }
  $cmd('MAIL FROM:<' . $from . '>', [250]);
  $cmd('RCPT TO:<' . $to . '>', [250, 251]);
  $cmd('DATA', [354]);
  $h = 'To: <' . $to . ">\r\nSubject: " . $subject . "\r\nDate: " . date('r') . "\r\nMessage-ID: <" . bin2hex(random_bytes(8)) . '@' . $host . ">\r\n";
  foreach ($headers as $k => $v) $h .= "$k: $v\r\n";
  $cmd($h . "\r\n" . str_replace("\n.", "\n..", $body) . "\r\n.", [250]);
  $cmd('QUIT', [221]);
  fclose($fp);
  return true;
}

function a_notifyPrefs(): array {
  $u = requireUser();
  return ['email_available' => emailAvailable(), 'notify_email' => (bool) (int) ($u['notify_email'] ?? 0), 'email' => $u['email'],
    'pending_email' => val("SELECT new_value FROM profile_changes WHERE employee_id = ? AND field = 'email' AND status = 'pending' ORDER BY id DESC", [$u['id']])];
}
function a_notifyPrefsSave(): array {
  $u = requireUser();
  $on = (bool) arg('email');
  if ($on && !emailAvailable()) fail('email_off');
  if ($on && !filter_var((string) $u['email'], FILTER_VALIDATE_EMAIL)) fail('no_email');
  update('employees', (int) $u['id'], ['notify_email' => $on ? 1 : 0]);
  audit('notify_prefs', $u['code'], ['email' => $on]);
  return ['notify_email' => $on];
}
