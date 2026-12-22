<?php
// Arm B on the holdout questions: the unchanged Open World 1.8 hybrid engine, run exactly as research/hybrid_world/live.php
// runs it (economical mode, budget 3: creation + up to 2 central reviews), with the same report. One creation attempt;
// an invalid world is recorded as a B failure, never retried (the rule of the 1.8 Haiku run).
// Usage: php b18.php <holdout-key>   (exit 3 = a model reply is pending)
require __DIR__ . '/../../deploy/world/core.php';
require_once __DIR__ . '/common.php';
ini_set('display_errors', '1');
$key = $argv[1] ?? '';
$s = afScenario($key);
if ($s['split'] !== 'holdout') { fwrite(STDERR, "b18.php is only for holdouts; the original six reuse research/hybrid_world/live\n"); exit(2); }
$db = new PDO('sqlite::memory:');
$owner = 'live';
$n = 0;
$hwProvider = function ($prompt, $purpose) use ($key, &$n) {
    $n++;
    // The 1.8 engine turns any provider exception into a "model call failed" outcome, so an unanswered prompt
    // must be flagged here and checked after every engine call; otherwise a pending reply would be recorded as a failure.
    try { return ['text' => afAsk("$key/B18", sprintf('%02d_%s', $n, $purpose), $prompt), 'provider' => AF_MODEL . ' (Claude Code session subagent)']; }
    catch (AfPending $e) { $GLOBALS['B18_PENDING'] = $e->getMessage(); throw $e; }
};
try {
    $chk = function () { if (!empty($GLOBALS['B18_PENDING'])) throw new AfPending($GLOBALS['B18_PENDING']); };
    try { $created = hwCreate(['prompt' => $s['question'], 'lang' => 'en', 'mode' => 'economical', 'budget' => 3, 'contract' => $s['contract_18'] + ['question' => $s['question'], 'confirmed' => true]]); }
    catch (InvalidArgumentException $e) {
        $chk();
        afSave(__DIR__ . "/results/$key/B18.json", ['key' => $key, 'question' => $s['question'], 'model' => AF_MODEL, 'world_failed' => $e->getMessage(), 'C_report_markdown' => null]);
        echo json_encode(['done' => $key, 'world_failed' => $e->getMessage()]), "\n"; exit(0);
    }
    $chk();
    $c = $created['contract'];
    $periods = min(36, $c['horizon_periods']);
    $w = $created; $frames = [];
    $t0 = microtime(true);
    for ($k = 0; $k < $periods; $k++) { $w = hwStep($w); $chk(); $frames[] = $w; }
    $ms = (int)round((microtime(true) - $t0) * 1000);
} catch (AfPending $e) { echo json_encode(['pending' => $e->getMessage()]), "\n"; exit(3); }
preg_match("/\\\$db->exec\('(CREATE TABLE IF NOT EXISTS universes.*?)'\);/", file_get_contents(__DIR__ . '/../../deploy/world/generative.php'), $schema);
$db->exec($schema[1]);
$w0 = $created; $w0['id'] = null; $first = gwSave($w0);
$rev = 1;
foreach ($frames as $f) { $f['id'] = $first['id']; $f['root'] = $first['id']; $f['revision'] = $rev++; $saved = gwSave($f); }
$report = hwReport(gwLoad($saved['id']));
$p = $w['hybrid']['periods'];
afSave(__DIR__ . "/results/$key/B18.json", ['key' => $key, 'question' => $s['question'], 'model' => AF_MODEL, 'periods' => $periods,
    'world' => ['title' => $created['title'], 'nodes' => $created['nodes'], 'actors' => array_column($created['actors'], 'name')],
    'C_hybrid' => ['calls' => ['used' => $w['hybrid']['used'], 'budget' => $w['hybrid']['budget'], 'log' => $w['hybrid']['log']], 'states' => array_count_values(array_column($p, 'state')),
        'proposals' => $w['proposals'], 'consequences' => $w['consequences'], 'ms' => $ms],
    'C_report_markdown' => $report['markdown'], 'source' => 'Open World 1.8 hwCreate/hwStep/hwReport, unchanged']);
echo json_encode(['done' => $key, 'calls' => $w['hybrid']['used']]), "\n";
