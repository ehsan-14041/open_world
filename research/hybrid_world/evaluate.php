<?php
// Open World 1.8 offline evaluation. No provider is contacted: model replies come from a scripted fixture.
// Usage: php research/hybrid_world/evaluate.php > reports/hybrid_world/results.json
require __DIR__ . '/../../deploy/world/core.php';
ini_set('display_errors', 1);
mt_srand(7);
$db = new PDO('sqlite::memory:');
$owner = 'eval';
$spec = json_decode(file_get_contents(__DIR__ . '/scenarios.json'), true, 64, JSON_THROW_ON_ERROR);

// Scripted provider: cycles through a valid reply, a malformed reply, an outage and replies with invalid content.
$calls = 0;
$hwProvider = function ($prompt, $purpose) use (&$calls) {
    $calls++;
    $data = json_decode(substr($prompt, strpos($prompt, 'DATA: ') + 6), true);
    $views = $data['actor_views'];
    $k = ($calls - 1) % 4;
    if ($k === 1) return ['text' => '{"decisions": [', 'provider' => 'fixture'];
    if ($k === 2) throw new InvalidArgumentException('Provider timeout (fixture)');
    $a0 = $views[0];
    $goal = $a0['private']['goals'][0][0];
    if ($k === 0) return ['text' => json_encode([
        'decisions' => [
            ['actor' => 0, 'type' => 'propose', 'action' => ['Fixture partnership ' . $calls, 1, 2, [[$goal, 'up', 'small']]], 'reason' => 'Scripted valid proposal'],
            ['actor' => 1, 'type' => 'wait', 'reason' => 'Scripted wait while effects are pending'],
            ['actor' => 42, 'type' => 'wait', 'reason' => 'Scripted nonexistent actor'],
        ],
        'proposals' => [['kind' => 'relationship', 'data' => ['edge' => 0, 'change' => 'weaken', 'weight' => round($data['world']['links'][0][2] / 2, 3), 'after' => 2], 'why' => 'Scripted structural change', 'speculative' => true, 'invalidated_by' => 'n/a']],
        'consequences' => [['order' => 2, 'cause' => 'Scripted cause', 'mechanism' => 'Scripted mechanism', 'affected' => 'Scripted', 'time_range' => '1-2 periods', 'assumption' => 'fixture', 'competing' => 'none', 'indicator' => 'Scripted indicator', 'uncertainty' => 'high']],
    ]), 'provider' => 'fixture'];
    return ['text' => json_encode(['decisions' => [
        ['actor' => 1, 'type' => 'propose', 'action' => ['Unaffordable fixture plan', 10, 2, [[$goal, 'up', 'large']]], 'reason' => 'Scripted over-budget proposal'],
        ['actor' => 0, 'type' => 'select', 'option' => 99, 'reason' => 'Scripted out-of-range option'],
    ]]), 'provider' => 'fixture'];
};

function expectedDriver($c, $t) {
    if ($c['change'] === 'instant') return 100 * (1 + ($c['direction'] === 'down' ? -1 : 1) * $c['magnitude_pct'] / 100);
    $P = hwPeriods($c['duration']['value'], $c['duration']['unit'], $c['time_unit']);
    return 100 + ($c['direction'] === 'down' ? -1 : 1) * $c['magnitude_pct'] * min($t, $P) / $P;
}

function runArm($w, $periods, $hybrid, $c) {
    $m = ['waits' => 0, 'actions' => 0, 'all_wait_periods' => 0, 'tail_all_wait' => 0, 'driver_abs_error' => [], 'unexplained_periods' => 0,
        'resource_violations' => 0, 'states' => [], 'ai_decisions' => 0, 'rejected' => 0, 'ms' => 0];
    $t0 = microtime(true);
    for ($k = 0; $k < $periods; $k++) {
        $before = $w;
        $w = $hybrid ? hwStep($w) : gwAdvance($w, []);
        $active = false;
        foreach ($w['record']['actions'] as $act) {
            if ($act['cost'] > $before['actors'][$act['actor']]['budget'] + 1e-9) $m['resource_violations']++;
            if ($act['effects']) { $m['actions']++; $active = true; } else $m['waits']++;
        }
        foreach ($w['actors'] as $a) if ($a['budget'] < 0 || $a['budget'] > 100) $m['resource_violations']++;
        if (!$active) $m['all_wait_periods']++;
        $m['tail_all_wait'] = $active ? 0 : $m['tail_all_wait'] + 1;
        $m['driver_abs_error'][] = abs($w['values'][$c['driver']['node']] - expectedDriver($c, $w['turn']));
        foreach (arGaps($w, gwMenus($w)) as $g) if ($g['code'] === 'unexplained') { $m['unexplained_periods']++; break; }
        if ($hybrid) {
            $p = end($w['hybrid']['periods']);
            $m['states'][$p['state']] = ($m['states'][$p['state']] ?? 0) + 1;
            foreach ($p['decisions'] as $d) if ($d['source'] === 'ai') $m['ai_decisions']++;
            $m['rejected'] += count($p['rejected']);
        }
    }
    $m['ms'] = round((microtime(true) - $t0) * 1000, 1);
    $err = $m['driver_abs_error'];
    $m['driver_abs_error'] = ['mean' => round(array_sum($err) / count($err), 2), 'max' => round(max($err), 2), 'midpoint' => round($err[intdiv(count($err), 2)], 2)];
    ksort($m['states']);
    if ($hybrid) {
        $m['calls'] = ['used' => $w['hybrid']['used'], 'budget' => $w['hybrid']['budget'], 'status' => array_count_values(array_column($w['hybrid']['log'], 'status'))];
        $m['proposals'] = array_count_values(array_column($w['proposals'], 'status'));
        $m['consequences'] = count($w['consequences']);
        $m['degraded'] = $w['hybrid']['degraded'];
    }
    $m['final'] = array_map(fn($v) => round($v, 1), $w['values']);
    return [$m, $w];
}

$out = ['generated' => gmdate('c'), 'php' => PHP_VERSION, 'live_model_calls' => 0, 'note' => 'Offline. Worlds are authored test fixtures; model replies are scripted. No result here measures real-world accuracy.', 'scenarios' => []];

// The archived Luna world is real historical model output for scenario 1.
$luna = json_decode(file_get_contents(__DIR__ . '/../luna_world/fixtures/create.json'), true, 64, JSON_THROW_ON_ERROR);
$lw = hwEnsure(gwInit($luna, 'Luna', 'fa', 'archived'));
$lc = hwContract(['question' => 'Software production costs fall 90% over three years', 'driver' => ['label' => 'Software production cost'], 'direction' => 'down', 'magnitude_pct' => 90, 'change' => 'gradual', 'duration' => ['value' => 3, 'unit' => 'year'], 'time_unit' => 'month', 'confirmed' => true]);
$lw['contract'] = $lc;
$out['luna_archived_world'] = ['nodes' => $luna['nodes'], 'unit' => $luna['unit'], 'issues' => hwContractIssues($lw),
    'shifted_at_time_zero' => array_values(array_filter(array_map(fn($n) => ['node' => $n[0], 'level' => $n[1]], $luna['nodes']), fn($x) => $x['level'] != 100))];

foreach ($spec['scenarios'] as $s) {
    $raw = $s['contract'] + ['question' => $s['question'], 'confirmed' => true];
    $c = hwContract($raw);
    $periods = min(36, $c['horizon_periods']);
    $faithful = gwInit($s['model'], $s['question'], 'en', 'authored');
    $faithful['contract'] = $c;
    if ($c['change'] === 'gradual') $faithful = hwRepairTrend(hwEnsure($faithful));
    $row = ['key' => $s['key'], 'question' => $s['question'], 'contract' => array_intersect_key($c, array_flip(['direction', 'magnitude_pct', 'change', 'duration', 'time_unit', 'horizon_periods'])), 'periods_run' => $periods];

    // B: the 1.7 engine on a faithful build (driver trend as the 1.7 prompt requests).
    [$row['B_engine_faithful']] = runArm($faithful, $periods, false, $c);

    if ($c['change'] === 'gradual') {
        // B: the 1.7 engine on a shock build (the Luna failure mode: full change at time zero, no trend).
        $shockModel = $s['model'];
        $shockModel['nodes'][0][1] = expectedDriver($c, 10000);
        $shock = gwInit($shockModel, $s['question'], 'en', 'authored');
        [$row['B_engine_shock_build']] = runArm($shock, $periods, false, $c);
        // C: 1.8 checks the same shock build against the contract and repairs it deterministically, then runs offline.
        $shock = hwEnsure($shock);
        $shock['contract'] = $c;
        $row['C_contract_issues_on_shock_build'] = array_column(hwContractIssues($shock), 'code');
        $repaired = hwRepairDriver($shock);
        $row['C_contract_issues_after_repair'] = array_column(array_filter(hwContractIssues($repaired), fn($x) => $x['severity'] === 'error'), 'code');
        [$row['C_hybrid_offline_after_repair']] = runArm($repaired, $periods, true, $c);
    } else {
        $x = hwEnsure($faithful);
        $row['C_contract_issues_on_build'] = array_column(hwContractIssues($x), 'code');
        [$row['C_hybrid_offline']] = runArm($x, $periods, true, $c);
    }
    // C: balanced mode with scripted model replies (valid, malformed, outage, invalid content).
    $calls = 0;
    $h = hwEnsure($faithful);
    $h['hybrid']['mode'] = 'balanced';
    $h['hybrid']['budget'] = 10;
    [$row['C_hybrid_balanced_fixture']] = runArm($h, $periods, true, $c);
    $out['scenarios'][] = $row;
}
// Timing through the real tool path (schema validation, SQLite frames, revision checks), offline mode.
$hwProvider = null;
$perf = [];
foreach ($spec['scenarios'] as $s) {
    $w = executeTool('world_import', ['model' => $s['model'], 'lang' => 'en', 'prompt' => $s['question']]);
    $t0 = microtime(true);
    $r = executeTool('world_hybrid_run', ['id' => $w['id'], 'revision' => $w['revision'], 'periods' => 12]);
    $perf[] = ['key' => $s['key'], 'periods' => $r['completed'], 'ms_total' => round((microtime(true) - $t0) * 1000, 1), 'remaining' => $r['remaining']];
}
$out['performance_tool_path'] = $perf;
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), "\n";
