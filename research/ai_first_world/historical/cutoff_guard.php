<?php
// Historical / prospective path (PROTOCOL.md §11). Prepared, NOT run.
// A registry entry is a question about a real development, an information cutoff, and (later) a resolution.
// This guard refuses evidence dated after the cutoff and refuses to accept an outcome before its resolution date.
// It cannot make a historical replay blind: model weights may contain post-cutoff history. That limit is stated in
// README.md and must be repeated in any report that uses this path.
// Usage: php historical/cutoff_guard.php            (validates registry.json; exits 1 on any violation)
declare(strict_types=1);

const HIST_REGISTRY = __DIR__ . '/registry.json';

/** Returns a list of problems for one registry entry. An empty list means the entry is valid. */
function histCheck(array $e, string $today): array {
    $p = [];
    foreach (['id', 'question', 'kind', 'cutoff', 'resolution_date', 'resolution_rule', 'evidence', 'outcome'] as $k)
        if (!array_key_exists($k, $e)) $p[] = "missing field $k";
    if ($p) return $p;
    if (!in_array($e['kind'], ['historical', 'prospective'], true)) $p[] = 'kind must be historical or prospective';
    $d = fn($s) => is_string($s) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) === 1;
    if (!$d($e['cutoff']) || !$d($e['resolution_date'])) return array_merge($p, ['dates must be YYYY-MM-DD']);
    if ($e['resolution_date'] <= $e['cutoff']) $p[] = 'resolution_date must be after cutoff';
    if ($e['kind'] === 'prospective' && $e['cutoff'] < $today && $e['outcome'] === null && empty($e['registered_at']))
        $p[] = 'prospective entry needs registered_at, set before the cutoff passes';
    foreach ($e['evidence'] as $i => $ev) {
        if (!$d($ev['date'] ?? null)) $p[] = "evidence $i has no valid date";
        elseif ($ev['date'] > $e['cutoff']) $p[] = "evidence $i is dated after the cutoff ({$ev['date']} > {$e['cutoff']})";
        if (empty($ev['source'])) $p[] = "evidence $i has no source";
    }
    if ($e['outcome'] !== null) {
        if ($today < $e['resolution_date']) $p[] = 'outcome recorded before the resolution date';
        if (empty($e['outcome']['source']) || empty($e['outcome']['recorded_at'])) $p[] = 'outcome needs source and recorded_at';
    }
    return $p;
}

if (PHP_SAPI === 'cli' && realpath($argv[0]) === __FILE__) {
    $reg = json_decode((string)file_get_contents(HIST_REGISTRY), true, 64, JSON_THROW_ON_ERROR);
    $today = gmdate('Y-m-d');
    $bad = 0;
    foreach ($reg['entries'] as $e) foreach (histCheck($e, $today) as $msg) { echo ($e['id'] ?? '?') . ": $msg\n"; $bad++; }
    // Self-test on synthetic entries; these are never written to the registry.
    $ok = ['id' => 't', 'question' => 'q', 'kind' => 'historical', 'cutoff' => '2024-01-01', 'resolution_date' => '2024-07-01',
        'resolution_rule' => 'r', 'evidence' => [['date' => '2023-12-01', 'source' => 's']], 'outcome' => null];
    $late = $ok; $late['evidence'][] = ['date' => '2024-02-01', 'source' => 's'];
    $early = $ok; $early['resolution_date'] = '2099-01-01'; $early['outcome'] = ['value' => 'yes', 'source' => 's', 'recorded_at' => $today];
    $selftest = histCheck($ok, $today) === [] && histCheck($late, $today) !== [] && histCheck($early, $today) !== [];
    echo count($reg['entries']) . " registry entries, $bad problems; self-test " . ($selftest ? 'ok' : 'FAILED') . "\n";
    exit($bad || !$selftest ? 1 : 0);
}
