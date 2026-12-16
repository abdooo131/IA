<?php
// People of Shiply: a new activation code from the server itself, for when nobody can sign in to make one
// (the CEO lost their password and phone, or the setup account's code was lost). Only someone with access to
// the server can run it. The person's password and two step sign in are cleared; the code works for 7 days.
//   php tools/new_code.php CEO-1
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('cli only'); }
require dirname(__DIR__) . '/api/bootstrap.php';
require dirname(__DIR__) . '/api/schema.php';
foreach (glob(dirname(__DIR__) . '/api/modules/*.php') as $f) require $f;
$code = strtoupper(trim((string) ($argv[1] ?? '')));
if ($code === '') { fwrite(STDERR, "usage: php tools/new_code.php EMPLOYEE_CODE\n"); exit(2); }
$e = one('SELECT * FROM employees WHERE UPPER(code) = ?', [$code]);
if (!$e) { fwrite(STDERR, "No person with the code $code\n"); exit(1); }
if ($e['status'] === 'left') { fwrite(STDERR, "$code has left the company; their account stays closed.\n"); exit(1); }
$act = newActivationCode();
update('employees', (int) $e['id'], ['activation_code' => $act, 'activation_at' => now(), 'pin_hash' => null, 'totp_secret' => null, 'totp_on' => 0, 'totp_backup' => null, 'totp_last' => 0]);
audit('activation_reset_on_server', (string) $e['code']);
if ($e['role'] !== 'ceo') notifyRole('ceo', tx('New activation code made on the server: ' . nameEn($e), 'كود تفعيل جديد اتعمل من السيرفر: ' . nameAr($e)), tx('Someone with access to the server made it.', 'حد عنده صلاحية على السيرفر هو اللي عمله.'), '#/people/' . $e['id']);
echo "Employee code: {$e['code']}\nActivation code: $act\nSign in with both, then choose a new password. Two step sign in is set up again at the next sign in.\n";
