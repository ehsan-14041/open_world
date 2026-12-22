<?php
// Anchoring ablation (PROTOCOL.md §7). Rebuilds the first 1.8 central-review state of each original question by
// replaying the recorded 1.8 Opus run, then asks the same decision under three conditions:
//   C1 the 1.8 prompt as is (scores + numeric recommendation); C2 scores, recommendation and "accept" removed, options
//   shuffled (ids kept); C3 an independent proposal without options, then options without scores plus that proposal.
// Each condition's decisions are applied to the same snapshot with the unchanged 1.8 validator, then the world runs
// offline to the horizon. Usage: php anchoring.php <haiku|opus> [key]   (exit 3 = replies pending)
require __DIR__ . '/../../deploy/world/core.php';
require_once __DIR__ . '/common.php';
ini_set('display_errors', '1');
$models = ['haiku' => 'claude-haiku-5-5', 'opus' => 'claude-opus-5-5'];
$alias = $argv[1] ?? '';
if (!isset($models[$alias])) { fwrite(STDERR, "usage: php anchoring.php <haiku|opus> [key]\n"); exit(2); }
$spec = json_decode(file_get_contents(__DIR__ . '/../hybrid_world/scenarios.json'), true);
$keys = isset($argv[2]) ? [$argv[2]] : array_column($spec['scenarios'], 'key');
$db = new PDO('sqlite::memory:');
$owner = 'live';

function snapshot(array $s): array {
    // Same creation as research/hybrid_world/live.php, run "live" (budget 3; stable_market 2), from the recorded replies.
    global $hwProvider;
    $key = $s['key'];
    $n = 1; $captured = null;
    $hwProvider = function ($prompt, $purpose) use ($key, &$n, &$captured) {
        $n++;
        $f = __DIR__ . "/../hybrid_world/live/responses/$key/" . sprintf('%02d_%s', $n, $purpose) . '.txt';
        if (!is_file($f)) throw new RuntimeException("no recorded reply $f");
        if ($purpose === 'central_review') $captured = $prompt;
        return ['text' => file_get_contents($f), 'provider' => 'recorded 1.8 run'];
    };
    $contract = $s['contract']; unset($contract['driver']['node']);
    $w = hwCreate(['prompt' => $s['question'], 'lang' => 'en', 'mode' => 'economical', 'budget' => $key === 'stable_market' ? 2 : 3, 'contract' => $contract + ['question' => $s['question'], 'confirmed' => true]]);
    $periods = min(36, $w['contract']['horizon_periods']);
    for ($k = 0; $k < $periods; $k++) {
        $before = $w; $captured = null;
        $w = hwStep($w);
        if ($captured !== null) return [$before, $captured, $periods];
    }
    throw new RuntimeException("no central review in $key");
}

// Split a 1.8 review prompt into instruction text and DATA.
function parts(string $p): array { $i = strpos($p, 'DATA: '); return [substr($p, 0, $i), json_decode(substr($p, $i + 6), true)]; }
function joinp(string $text, array $data): string { return $text . 'DATA: ' . json_encode($data, JSON_UNESCAPED_UNICODE); }

function c2(string $c1, string $key): string {
    [$t, $d] = parts($c1);
    $t2 = str_replace('You may: accept the numeric recommendation, select another listed available option,', 'You may: select one listed available option,', $t);
    $t2 = str_replace('"type":"accept|select|propose|wait|objective"', '"type":"select|propose|wait|objective"', $t2);
    if ($t2 === $t) throw new RuntimeException('C2: 1.8 instruction text not found');
    foreach ($d['actor_views'] as $i => &$v) {
        unset($v['numeric_recommendation']);
        $v['options'] = array_map(fn($o) => array_diff_key($o, array_flip(['score', 'opportunity_cost'])), $v['options']);
        mt_srand(crc32("$key/$i"));
        shuffle($v['options']);
    }
    unset($v);
    return joinp($t2, $d);
}

function c3a(string $c1): string {
    [$t, $d] = parts($c1);
    foreach ($d['actor_views'] as &$v) unset($v['options'], $v['numeric_recommendation']);
    unset($v);
    $cut = strpos($t, 'You may:');
    return substr($t, 0, $cut) . 'Before seeing any option list, propose for each actor the single action it should take now, or wait. Waiting is legitimate when effects are pending or acting does not pay. '
        . 'An action is [name,cost 0..10,risk 0..10,[[node,"up"|"down","tiny"|"small"|"medium"|"large"]]] and must be affordable from the actor\'s budget. '
        . 'Schema {"proposals":[{"actor":0,"type":"act|wait","action":null,"reason":"..."}]}. ' . 'DATA: ' . json_encode($d, JSON_UNESCAPED_UNICODE);
}

function c3b(string $c2prompt, ?string $proposals): string {
    [$t, $d] = parts($c2prompt);
    $own = afJson($proposals)['proposals'] ?? [];
    return $t . 'Before seeing the options you proposed the actions in own_proposals; you may now select a listed option, propose your own action (as a "propose" decision), wait, or change an objective. '
        . 'DATA: ' . json_encode($d + ['own_proposals' => $own], JSON_UNESCAPED_UNICODE);
}

// Apply one condition's reply to the snapshot, then run offline to the horizon.
function outcome(array $snap, ?string $reply, int $periods, array $c): array {
    global $hwProvider;
    $hwProvider = fn($p, $purpose) => ['text' => $reply ?? '', 'provider' => 'anchoring condition'];
    $menus = gwMenus($snap);
    $w = hwStep($snap);
    $log = end($w['hybrid']['periods']);
    $w['hybrid']['mode'] = 'offline';
    $start = $snap['turn'];
    for ($k = $start + 1; $k < $periods; $k++) $w = hwStep($w);
    $exp = $c['change'] === 'instant' ? 100 * (1 + ($c['direction'] === 'down' ? -1 : 1) * $c['magnitude_pct'] / 100)
        : 100 + ($c['direction'] === 'down' ? -1 : 1) * $c['magnitude_pct'] * min($w['turn'], hwPeriods($c['duration']['value'], $c['duration']['unit'], $c['time_unit'])) / hwPeriods($c['duration']['value'], $c['duration']['unit'], $c['time_unit']);
    $dist = 0.0; foreach ($w['actors'] as $a) $dist += gwDistance(stActor($a, $w['values']), $w['values']);
    $dec = [];
    foreach ($log['decisions'] as $d) {
        $i = $d['actor'];
        $dec[] = ['actor' => $i, 'source' => $d['source'], 'type' => $d['type'], 'pick' => $d['option'], 'engine_pick_shown' => $menus[$i]['recommended'],
            'agrees' => $d['option'] === $menus[$i]['recommended'], 'is_wait' => $d['option'] === count($snap['actors'][$i]['options']), 'reason_chars' => mb_strlen($d['reason'] ?? '')];
    }
    return ['call_status' => $log['call'], 'decisions' => $dec, 'rejected' => $log['rejected'], 'proposals_added' => $log['proposals'],
        'final_driver_error' => round(abs($w['values'][$c['driver']['node']] - $exp), 3), 'final_goal_distance' => round($dist, 3), 'final_values' => $w['values'], 'turn' => $w['turn']];
}

$out = []; $pending = [];
foreach ($keys as $key) {
    $s = array_values(array_filter($spec['scenarios'], fn($x) => $x['key'] === $key))[0];
    [$snap, $c1, $periods] = snapshot($s);
    $rec = file_get_contents(__DIR__ . "/../hybrid_world/live/prompts/{$key}__03_central_review.txt");
    $c = $snap['contract'];
    $g = "anchoring/$alias/$key"; $m = $models[$alias];
    $replies = [];
    foreach (['C1' => $c1, 'C2' => c2($c1, $key), 'C3a' => c3a($c1)] as $cond => $prompt) {
        try { $replies[$cond] = afAsk($g, $cond, $prompt, $m); } catch (AfPending $e) { $pending[] = $e->getMessage(); $replies[$cond] = null; }
    }
    if ($replies['C3a'] !== null) {
        try { $replies['C3b'] = afAsk($g, 'C3b', c3b(c2($c1, $key), $replies['C3a']), $m); } catch (AfPending $e) { $pending[] = $e->getMessage(); $replies['C3b'] = null; }
    } else $replies['C3b'] = null;
    $row = ['key' => $key, 'snapshot_turn' => $snap['turn'], 'periods' => $periods, 'c1_matches_recorded_1_8_prompt' => $c1 === $rec,
        'engine_only' => outcome(array_replace_recursive($snap, ['hybrid' => ['mode' => 'offline']]), null, $periods, $c)];
    foreach (['C1', 'C2', 'C3b'] as $cond) if ($replies[$cond] !== null) $row[$cond] = outcome($snap, $replies[$cond], $periods, $c);
    if ($replies['C3a'] !== null) $row['C3a_proposals'] = afJson($replies['C3a'])['proposals'] ?? null;
    $out[$key] = $row;
}
afSave(__DIR__ . "/results/anchoring_$alias.json", ['model' => $models[$alias], 'snapshots' => $out, 'pending' => $pending]);
echo json_encode(['pending' => $pending, 'done' => array_keys(array_filter($out, fn($r) => isset($r['C1'], $r['C2'], $r['C3b'])))]), "\n";
exit($pending ? 3 : 0);
