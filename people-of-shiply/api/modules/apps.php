<?php
/* People of Shiply · the app tiles on Home: what is waiting for this person behind each page.
   A big tile's badge is the sum of its pages' counts (pages-apps.js). Nothing is stored here. */
declare(strict_types=1);

/** Counts per page key: the things "For you to do" already lists, approvals, policies to agree, and a few board counts for the people who own them. */
function appsCounts(array $u): array {
  $c = [];
  $add = function (string $k, int $n) use (&$c) { if ($n > 0) $c[$k] = ($c[$k] ?? 0) + $n; };
  $lawyer = ($u['role'] ?? '') === 'legal';
  if (!$lawyer) {
    try {
      foreach (todoFor($u) as $i) {
        if ($i['kind'] === 'approval' || $i['kind'] === 'policy') continue; // counted below from their own lists
        if (!preg_match('~^#/([a-z][a-z-]*)~', (string) $i['link'], $m)) continue;
        $add($m[1], 1);
      }
    } catch (Throwable $e) { }
    $add('approvals', count(inboxFor($u)));
    if (function_exists('pendingPolicies')) $add('policies', count(pendingPolicies($u)));
    if (can($u, 'docs.verify')) $add('documents', (int) val("SELECT COUNT(*) FROM documents WHERE status = 'uploaded'"));
  }
  if (function_exists('cregRows') && ($lawyer || can($u, 'contracts.view') || $u['role'] === 'ceo')) {
    try { $add('register', count(array_filter(cregRows($u), fn($r) => !empty($r['missing_signed'])))); } catch (Throwable $e) { }
  }
  if ($lawyer || $u['role'] === 'ceo' || can($u, 'docs.issue')) {
    try { $add('ctemplates', (int) val("SELECT COUNT(*) FROM contract_template_versions WHERE status = 'in_review'")); } catch (Throwable $e) { }
  }
  return $c;
}

function a_apps(): array {
  $u = requireUser();
  return ['counts' => (object) appsCounts($u)];
}
