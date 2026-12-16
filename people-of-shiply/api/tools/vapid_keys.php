<?php
// Makes a new key pair for phone alerts (Web Push VAPID). Run it once on your own computer or over SSH:
//   php api/tools/vapid_keys.php
// then paste the three lines it prints into config.php on the server. Never commit them and never share the private key.
// This folder is closed to the web (.htaccess) and the script also refuses to run from a browser.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!function_exists('openssl_pkey_new')) { fwrite(STDERR, "PHP needs the openssl extension.\n"); exit(1); }
$k = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
if (!$k || !openssl_pkey_export($k, $pem)) { fwrite(STDERR, "Could not make a key.\n"); exit(1); }
$d = openssl_pkey_get_details($k);
$raw = "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
$pub = rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
$subject = $argv[1] ?? 'mailto:hr@shiply-eg.com';
echo "// Phone alerts (Web Push). Paste into config.php, inside the return [ ... ] list.\n";
echo "'vapid_subject' => " . var_export($subject, true) . ",\n";
echo "'vapid_public' => " . var_export($pub, true) . ",\n";
echo "'vapid_private_pem' => " . var_export($pem, true) . ",\n";
