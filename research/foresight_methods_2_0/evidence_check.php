<?php
// Validates frozen evidence packets (PROTOCOL amendment 2b). Usage: php evidence_check.php [scenario ...]  exit 1 on any problem.
declare(strict_types=1);
require_once __DIR__ . '/fm.php';

function fmPacketProblems(array $p, string $key): array {
    $e = [];
    $cut = fmScenarios()['evidence_cutoff'];
    if (($p['scenario'] ?? null) !== $key) $e[] = 'scenario field must be ' . $key;
    $items = $p['items'] ?? null;
    if (!is_array($items)) return array_merge($e, ['items missing']);
    $n = count($items);
    if ($n < 8 || $n > 12) $e[] = "needs 8-12 items, has $n";
    $ids = []; $counter = 0;
    foreach ($items as $i => $it) {
        $w = "item $i";
        foreach (['id', 'claim', 'kind', 'source', 'url', 'published', 'retrieved', 'relevance'] as $f)
            if (!is_string($it[$f] ?? null) || trim($it[$f]) === '') $e[] = "$w: $f missing";
        $id = (string)($it['id'] ?? '');
        if ($id !== 'ev' . ($i + 1)) $e[] = "$w: id must be ev" . ($i + 1);
        if (isset($ids[$id])) $e[] = "$w: duplicate id"; $ids[$id] = 1;
        if (fmWords((string)($it['claim'] ?? '')) > 45) $e[] = "$w: claim over 45 words";
        if (!in_array($it['kind'] ?? '', ['observation', 'statement', 'estimate'], true)) $e[] = "$w: bad kind";
        if (!preg_match('#^https://\S+$#', (string)($it['url'] ?? ''))) $e[] = "$w: url must be https";
        foreach (['published', 'retrieved'] as $d) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($it[$d] ?? ''))) $e[] = "$w: $d not YYYY-MM-DD";
        if (($it['published'] ?? '9') > $cut) $e[] = "$w: published after cutoff $cut";
        if (($it['published'] ?? '') > ($it['retrieved'] ?? '')) $e[] = "$w: published after retrieved";
        if (!is_bool($it['counter'] ?? null)) $e[] = "$w: counter must be true/false";
        if (($it['counter'] ?? false) === true) $counter++;
        if (preg_match('/polymarket|kalshi|metaculus|manifold/i', ($it['url'] ?? '') . ($it['source'] ?? ''))) $e[] = "$w: prediction-market source";
    }
    if ($counter < 2) $e[] = "needs at least 2 counter items, has $counter";
    return $e;
}

if (PHP_SAPI === 'cli' && realpath($argv[0]) === __FILE__) {
    $keys = array_slice($argv, 1) ?: array_map(fn($f) => basename($f, '.json'), glob(FM_DIR . '/evidence/*.json'));
    $bad = 0;
    foreach ($keys as $k) {
        $f = FM_DIR . "/evidence/$k.json";
        $p = is_file($f) ? json_decode(file_get_contents($f), true) : null;
        $e = $p ? fmPacketProblems($p, $k) : ['missing or invalid JSON'];
        echo $e ? "FAIL $k\n  - " . implode("\n  - ", $e) . "\n" : "OK   $k (" . count($p['items']) . " items, " . count(array_filter($p['items'], fn($i) => $i['counter'])) . " counter)\n";
        $bad += $e ? 1 : 0;
    }
    exit($bad ? 1 : 0);
}
