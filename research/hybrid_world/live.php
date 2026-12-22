<?php
// Open World 1.8 live evaluation, one scenario per process, resumable.
// Model replies are read from research/hybrid_world/live/responses/<key>/<NN>_<purpose>.txt. When a reply is missing,
// its prompt is written to live/prompts/ and the process stops (exit 3); an isolated model context answers it, and the
// script is rerun. Everything except the model replies is deterministic, so a rerun reproduces the same prompts.
// Usage: php research/hybrid_world/live.php <scenario-key> [run]
// run "live" (default): claude-opus-5-5, the first run, with the retries recorded below.
// run "live_haiku": claude-haiku-5-5, rule fixed before the run: one creation attempt with budget 4; an invalid
// world is recorded as a failure for arms B and C, never retried.
require __DIR__ . '/../../deploy/world/core.php';
ini_set('display_errors', 1);
$key = $argv[1] ?? '';
$spec = json_decode(file_get_contents(__DIR__ . '/scenarios.json'), true, 64, JSON_THROW_ON_ERROR);
$s = array_values(array_filter($spec['scenarios'], fn($x) => $x['key'] === $key))[0] ?? null;
if (!$s) { fwrite(STDERR, "unknown scenario\n"); exit(2); }
$run = $argv[2] ?? 'live';
$models = ['live' => 'claude-opus-5-5', 'live_haiku' => 'claude-haiku-5-5'];
if (!isset($models[$run])) { fwrite(STDERR, "unknown run\n"); exit(2); }
$model = $models[$run];
$base = __DIR__ . '/' . $run;
@mkdir("$base/prompts", 0777, true);
@mkdir("$base/responses/$key", 0777, true);
@mkdir("$base/results", 0777, true);
$db = new PDO('sqlite::memory:');
$owner = 'live';
$n = 0;
$pending = [];
function reply($purpose, $prompt, $stop = true) {
    global $base, $key, $n, $pending;
    $n++;
    $id = sprintf('%s/%02d_%s', $key, $n, $purpose);
    $file = "$base/responses/$id.txt";
    file_put_contents("$base/prompts/" . str_replace('/', '__', $id) . '.txt', $prompt);
    if (is_file($file)) return file_get_contents($file);
    $pending[] = $id;
    if ($stop) { echo json_encode(['pending' => $pending]), "\n"; exit(3); }
    return null;
}
$hwProvider = fn($prompt, $purpose) => ['text' => reply($purpose, $prompt), 'provider' => "$model (Claude Code session subagent)"];

// Arm A: a direct answer to the same question, no engine.
$aPrompt = 'You are a strategic foresight analyst. Answer the research question below directly, without a simulation. Return ONE JSON object only, in English, each string at most 200 characters: '
    . '{"what_happens":["..."],"why":["..."],"what_next":["..."],"key_assumptions":["..."],"monitor":["..."],"decisions":["..."],"uncertainties":["..."]} with 3–6 items per list. '
    . 'Do not invent statistics, news or probabilities; say when something is unknown. Question: ' . $s['question'];
$aText = reply('direct', $aPrompt, false);

// Arm C: 1.8 creation bound to the confirmed contract, economical mode (4 calls including creation).
$contract = $s['contract'];
unset($contract['driver']['node']);
// The first creation attempt with the v1 prompt failed validation in all six scenarios (kept in live/failed_create_v1).
// It counts against the same economical budget of 4, so the retry runs with budget 3: creation plus 2 reviews.
// stable_market failed a second time (live/failed_create_v2: 'range' goal in the wrong order), so its third attempt runs with budget 2.
$budget = $run === 'live' ? ($key === 'stable_market' ? 2 : 3) : 4;
try { $created = hwCreate(['prompt' => $s['question'], 'lang' => 'en', 'mode' => 'economical', 'budget' => $budget, 'contract' => $contract + ['question' => $s['question'], 'confirmed' => true]]); }
catch (InvalidArgumentException $e) {
    if ($run === 'live') throw $e;
    file_put_contents("$base/results/$key.json", json_encode(['key' => $key, 'question' => $s['question'], 'model' => $model,
        'execution' => 'Claude Code session subagents, one fresh context per call; no external provider',
        'A_direct' => $aText === null ? null : json_decode(substr($aText, strpos($aText, '{'), strrpos($aText, '}') - strpos($aText, '{') + 1), true),
        'world_failed' => $e->getMessage(), 'pending' => $pending], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo json_encode(['done' => $key, 'world_failed' => $e->getMessage(), 'pending' => $pending]), "\n"; exit(0);
}
$c = $created['contract'];
$periods = min(36, $c['horizon_periods']);

// Arm B: the same model-built world as returned, before contract repair, run by the 1.7 engine.
$t = file_get_contents("$base/responses/$key/02_create.txt"); // call 1 is the direct answer, call 2 the creation
$raw = json_decode(substr($t, strpos($t, '{'), strrpos($t, '}') - strpos($t, '{') + 1), true, 32);
unset($raw['driver']);
$raw['horizon'] = 3; $raw['responses'] = true;
$bWorld = gwInit($raw, $s['question'], 'en', $model);

function expected($c, $t) {
    if ($c['change'] === 'instant') return 100 * (1 + ($c['direction'] === 'down' ? -1 : 1) * $c['magnitude_pct'] / 100);
    $P = hwPeriods($c['duration']['value'], $c['duration']['unit'], $c['time_unit']);
    return 100 + ($c['direction'] === 'down' ? -1 : 1) * $c['magnitude_pct'] * min($t, $P) / $P;
}
function metrics($w, $periods, $hybrid, $c) {
    $m = ['waits' => 0, 'actions' => 0, 'all_wait_periods' => 0, 'tail_all_wait' => 0, 'driver_err' => [], 'unexplained_periods' => 0, 'resource_violations' => 0, 'distinct_actions' => []];
    for ($k = 0; $k < $periods; $k++) {
        $before = $w;
        $w = $hybrid ? hwStep($w) : gwAdvance($w, []);
        if ($hybrid) $m['_frames'][] = $w;
        $active = false;
        foreach ($w['record']['actions'] as $act) {
            if ($act['cost'] > $before['actors'][$act['actor']]['budget'] + 1e-9) $m['resource_violations']++;
            if ($act['effects']) { $m['actions']++; $active = true; $m['distinct_actions'][$act['name']] = true; } else $m['waits']++;
        }
        if (!$active) $m['all_wait_periods']++;
        $m['tail_all_wait'] = $active ? 0 : $m['tail_all_wait'] + 1;
        $m['driver_err'][] = abs($w['values'][$c['driver']['node']] - expected($c, $w['turn']));
        foreach (arGaps($w, gwMenus($w)) as $g) if ($g['code'] === 'unexplained') { $m['unexplained_periods']++; break; }
    }
    $e = $m['driver_err'];
    $m['driver_err'] = ['mean' => round(array_sum($e) / count($e), 2), 'max' => round(max($e), 2)];
    $m['distinct_actions'] = count($m['distinct_actions']);
    return [$m, $w];
}
$bw = hwEnsure($bWorld); $bw['contract'] = $c;
$bIssues = array_column(hwContractIssues($bw), 'code');
[$bm] = metrics($bWorld, $periods, false, $c);
$t0 = microtime(true);
[$cm, $cw] = metrics($created, $periods, true, $c);
$cm['ms'] = round((microtime(true) - $t0) * 1000);
// Storage tables are normally created inside gwTool; reuse that exact statement here.
preg_match("/\\\$db->exec\('(CREATE TABLE IF NOT EXISTS universes.*?)'\);/", file_get_contents(__DIR__ . '/../../deploy/world/generative.php'), $schema);
$db->exec($schema[1]);
// hwReport compares against the turn-0 snapshot, so store the created world first, then the final state on the same id.
$w0 = $created; $w0['id'] = null; $first = gwSave($w0);
// Store every period like the app does, so the report can read the recent frames.
$frames = $cm['_frames']; unset($cm['_frames']);
$rev = 1;
foreach ($frames as $f) { $f['id'] = $first['id']; $f['root'] = $first['id']; $f['revision'] = $rev++; $saved = gwSave($f); }
$report = hwReport(gwLoad($saved['id']));
$p = $cw['hybrid']['periods'];
$out = ['key' => $key, 'question' => $s['question'], 'model' => $model, 'execution' => 'Claude Code session subagents, one fresh context per call; no external provider',
    'periods' => $periods, 'contract' => array_intersect_key($c, array_flip(['direction', 'magnitude_pct', 'change', 'duration', 'time_unit', 'horizon_periods'])),
    'world' => ['title' => $created['title'], 'nodes' => $created['nodes'], 'driver' => $c['driver']['node'], 'actors' => array_column($created['actors'], 'name'), 'repair' => array_values(array_filter(array_column($created['changes'], 'note'), fn($x) => str_starts_with($x, 'Contract repair')))],
    'A_direct' => $aText === null ? null : json_decode(substr($aText, strpos($aText, '{'), strrpos($aText, '}') - strpos($aText, '{') + 1), true),
    'B_engine_on_model_world' => $bm + ['contract_issues' => $bIssues],
    'C_hybrid' => $cm + ['calls' => ['used' => $cw['hybrid']['used'], 'budget' => $cw['hybrid']['budget'], 'log' => $cw['hybrid']['log']],
        'states' => array_count_values(array_column($p, 'state')), 'reviews' => array_values(array_filter($p, fn($x) => $x['call'] !== null)),
        'proposals' => $cw['proposals'], 'consequences' => $cw['consequences'], 'checks' => array_column(hwChecks($cw), 'code')],
    'C_report_markdown' => $report['markdown'], 'pending' => $pending];
file_put_contents("$base/results/$key.json", json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo json_encode(['done' => $key, 'pending' => $pending, 'calls' => $cw['hybrid']['used']]), "\n";
