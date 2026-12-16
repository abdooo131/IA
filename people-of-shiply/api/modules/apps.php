<?php
/* People of Shiply · the Apps home: what is waiting behind each module tile, and each person's own choices
   (what Home shows, up to 6 pinned tiles). Choices are kept in the settings table under one key per person, so no schema change. */
declare(strict_types=1);

const APPS_PIN_MAX = 6;

function appsPrefsOf(array $u): array {
  $p = setting('ui_prefs_' . (int) $u['id'], []);
  if (!is_array($p)) $p = [];
  $home = in_array($p['home'] ?? '', ['apps', 'day'], true) ? $p['home'] : '';
  $pins = array_values(array_slice(array_filter(array_map('strval', (array) ($p['pins'] ?? [])), fn($k) => preg_match('/^[a-z][a-z-]{1,30}$/', $k)), 0, APPS_PIN_MAX));
  return ['home' => $home, 'pins' => $pins];
}

/** Counts per page key, the same things the sidebar badges and "For you to do" already count, plus a few board counts for the people who own them. */
function appsCounts(array $u): array {
  $c = [];
  $add = function (string $k, int $n) use (&$c) { if ($n > 0) $c[$k] = ($c[$k] ?? 0) + $n; };
  $lawyer = ($u['role'] ?? '') === 'legal';
  if (!$lawyer) {
    try {
      foreach (todoFor($u) as $i) {
        if ($i['kind'] === 'approval' || $i['kind'] === 'policy') continue; // counted below, exactly like the sidebar badges
        if (!preg_match('~^#/([a-z][a-z-]*)~', (string) $i['link'], $m)) continue;
        $add($m[1], 1);
      }
    } catch (Throwable $e) { }
    $add('approvals', count(inboxFor($u)));
    if (function_exists('pendingPolicies')) $add('policies', count(pendingPolicies($u)));
    $add('requests', (int) val("SELECT COUNT(*) FROM requests WHERE employee_id = ? AND status = 'pending'", [$u['id']]));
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
  return ['counts' => (object) appsCounts($u), 'prefs' => appsPrefsOf($u), 'pin_max' => APPS_PIN_MAX];
}

function a_appsPrefs(): array {
  $u = requireUser();
  $p = appsPrefsOf($u);
  $home = arg('home');
  if ($home !== null) $p['home'] = in_array($home, ['apps', 'day'], true) ? $home : '';
  $pins = arg('pins');
  if ($pins !== null) {
    if (!is_array($pins)) fail('bad_pins');
    $clean = [];
    foreach ($pins as $k) { $k = (string) $k; if (preg_match('/^[a-z][a-z-]{1,30}$/', $k) && !in_array($k, $clean, true)) $clean[] = $k; }
    if (count($clean) > APPS_PIN_MAX) fail('too_many_pins');
    $p['pins'] = $clean;
  }
  setSetting('ui_prefs_' . (int) $u['id'], $p);
  return ['prefs' => $p];
}
