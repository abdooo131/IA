<?php
// People of Shiply: check the server from the command line (the same list as the Server check page, for the CEO or admin).
//   php tools/check.php                          everything except the web test
//   php tools/check.php https://shiply-eg.com/people   also checks that data/ and config.php cannot be downloaded
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('cli only'); }
require dirname(__DIR__) . '/api/bootstrap.php';
require dirname(__DIR__) . '/api/schema.php';
foreach (glob(dirname(__DIR__) . '/api/modules/*.php') as $f) require $f;
$bad = 0;
foreach (serverChecks($argv[1] ?? null) as $c) {
  printf("%-5s %-60s %s\n", strtoupper($c['state']), $c['en'], $c['value']);
  if ($c['state'] === 'bad') $bad++;
}
echo $bad ? "\n$bad problem(s) to fix before going live.\n" : "\nNo blocking problems.\n";
exit($bad ? 1 : 0);
