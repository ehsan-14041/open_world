<?php
// Resumable runner for arms A, B (format step), C/D and E. Usage: php runner.php <scenario> <A|B|CD|E>
// A missing model reply stops the run with exit 3 and prints the pending call id; rerun after the reply file exists.
declare(strict_types=1);
require_once __DIR__ . '/event_engine.php';
require_once __DIR__ . '/critic.php';

const AF_E_ROUNDS = 3;

// One report call with at most one retry when the reply is not a valid report. Returns [report|null, raw, problems, ids].
function afReportCall(string $group, string $id, string $prompt, ?string $key = null): array {
    $ids = [$id];
    $text = afAsk($group, $id, $prompt);
    $obj = afJson($text);
    [$r, $p] = afReportParse($key ? ($obj[$key] ?? null) : $obj);
    if (!$p) return [$r, $obj, [], $ids];
    $ids[] = "{$id}_retry";
    $text = afAsk($group, "{$id}_retry", $prompt . ' YOUR PREVIOUS REPLY FAILED THESE CHECKS: ' . afJ($p) . ' Return the complete corrected JSON object.');
    $obj = afJson($text);
    [$r2, $p2] = afReportParse($key ? ($obj[$key] ?? null) : $obj);
    return [$p2 ? null : $r2, $obj, $p2, $ids];
}

function afRunA(string $key): array {
    $s = afScenario($key);
    [$r, , $p, $ids] = afReportCall("$key/A", '01_direct', afPromptDirect($s['question']));
    return ['arm' => 'A', 'scenario' => $key, 'report' => $r, 'problems' => $p, 'calls' => $ids];
}

function afRunE(string $key): array {
    $s = afScenario($key);
    $g = "$key/E";
    [$r, , $p, $calls] = afReportCall($g, '01_draft', afPromptDirect($s['question']));
    $rounds = [];
    if (!$r) return ['arm' => 'E', 'scenario' => $key, 'report' => null, 'problems' => $p, 'calls' => $calls, 'rounds' => []];
    $n = 1;
    for ($k = 1; $k <= AF_E_ROUNDS; $k++) {
        $plain = afReportPlain($r);
        $id = sprintf('%02d_review%d', ++$n, $k); $calls[] = $id;
        $crit = afCritiqueParse(afJson(afAsk($g, $id, afPromptSelfCritique($s['question'], $plain))), afReportRefOk($plain));
        $id = sprintf('%02d_revise%d', ++$n, $k);
        [$r2, $obj, $p2, $ids] = afReportCall($g, $id, afPromptSelfRevise($s['question'], $plain, $crit['accepted']), 'report');
        $calls = array_merge($calls, $ids);
        $rounds[] = ['critique' => $crit, 'changed' => $obj['changed_conclusions'] ?? [], 'rejected_issues' => $obj['rejected_issues'] ?? [], 'revision_failed' => $r2 === null ? $p2 : null];
        if ($r2) $r = $r2;                       // a failed revision keeps the previous report; recorded above
    }
    return ['arm' => 'E', 'scenario' => $key, 'report' => $r, 'problems' => [], 'calls' => $calls, 'rounds' => $rounds];
}

function afRunB(string $key): array {
    $s = afScenario($key);
    if ($s['split'] === 'holdout') {
        $f = AF_DIR . "/results/$key/B18.json";
        if (!is_file($f)) throw new AfPending("$key/B18 (run: php b18.php $key)");
        $src = json_decode(file_get_contents($f), true);
    } else $src = json_decode(file_get_contents(AF_DIR . "/../hybrid_world/live/results/$key.json"), true);
    if (empty($src['C_report_markdown'])) return ['arm' => 'B', 'scenario' => $key, 'report' => null, 'problems' => ['1.8 run produced no report: ' . ($src['world_failed'] ?? 'unknown')], 'calls' => [], 'source' => $src['source'] ?? null];
    $world = ['title' => $src['world']['title'] ?? '', 'actors' => $src['world']['actors'] ?? [], 'variables' => array_map(fn($n) => $n[0], $src['world']['nodes'] ?? [])];
    [$r, , $p, $ids] = afReportCall("$key/B", '01_format', afPromptFormat18($s['question'], $src['C_report_markdown'], $world));
    return ['arm' => 'B', 'scenario' => $key, 'report' => $r, 'problems' => $p, 'calls' => $ids, 'source_calls' => $src['C_hybrid']['calls']['used'] ?? null];
}

function afRunCD(string $key): array {
    $s = afScenario($key);
    $g = "$key/CD";
    $calls = []; $n = 0;
    $next = function (string $stage) use (&$n, &$calls) { $id = sprintf('%02d_%s', ++$n, $stage); $calls[] = $id; return $id; };
    $fixes = 0;

    // 1. Contract and qualitative world, one bounded correction.
    $text = afAsk($g, $next('build'), afPromptBuild($s['question']));
    $obj = afJson($text);
    [$w, $p] = $obj ? afWorldFromBuild($obj, $s) : [null, ['reply is not a JSON object']];
    $buildProblems = $p;
    if (!$w) {
        $fixes++;
        $text = afAsk($g, $next('build_fix'), afPromptBuildFix($s['question'], (string)$text, $p));
        $obj = afJson($text);
        [$w, $p] = $obj ? afWorldFromBuild($obj, $s) : [null, ['reply is not a JSON object']];
        if (!$w) return ['arm' => 'CD', 'scenario' => $key, 'status' => 'stopped_contract', 'reason' => $p, 'first_problems' => $buildProblems, 'calls' => $calls];
    }
    $w['windows'] = afWindows($w);
    $w['window_log'] = []; $w['validation_log'] = [];

    // 2. Event windows.
    foreach ($w['windows'] as $wi => $win) {
        [$lo, $hi] = $win;
        $before = count($w['events']);
        $obj = afJson(afAsk($g, $next("events_w" . ($wi + 1)), afPromptEvents($w, $win, $wi)));
        $malformed = !is_array($obj) || !isset($obj['events']) || !is_array($obj['events']);
        $proposals = $malformed ? [] : $obj['events'];
        $failed = $malformed ? [['proposal' => ['event_id' => null], 'verdict' => afVerdict(['reply is not a JSON object with an events list'], [], [], null)]] : afProcess($w, $proposals, [$lo, $hi], $wi, 'first');
        if ($failed) {
            $fixes++;
            $fixObj = afJson(afAsk($g, $next("events_w" . ($wi + 1) . '_fix'), afPromptEventsFix($w, [max($lo, $w['t']), $hi], $wi, $failed)));
            $fixList = is_array($fixObj['events'] ?? null) ? $fixObj['events'] : [];
            $still = afProcess($w, $fixList, [$lo, $hi], $wi, 'fix');
            $fixedIds = array_column(array_filter($fixList, 'is_array'), 'event_id');
            foreach ($failed as $f) {
                $id = $f['proposal']['event_id'] ?? null;
                $acc = $id !== null && in_array($id, array_column($w['events'], 'event_id'), true);
                if (!$acc) $w['rejected'][] = ['event_id' => $id, 'description' => afStr($f['proposal']['description'] ?? '', 200), 'window' => $wi, 'status' => $f['verdict']['status'],
                    'conflicts' => array_merge($f['verdict']['hard'], $f['verdict']['revise']), 'after_fix' => in_array($id, $fixedIds, true) ? 'resubmitted and still failed or dropped' : 'dropped by the model'];
            }
            foreach ($still as $f) if (!in_array($f['proposal']['event_id'] ?? null, array_column($w['rejected'], 'event_id'), true))
                $w['rejected'][] = ['event_id' => $f['proposal']['event_id'] ?? null, 'description' => afStr($f['proposal']['description'] ?? '', 200), 'window' => $wi, 'status' => $f['verdict']['status'], 'conflicts' => array_merge($f['verdict']['hard'], $f['verdict']['revise']), 'after_fix' => 'new in correction'];
        }
        afAdvanceTo($w, $hi, 'window end');
        afSettleCommitments($w);
        $w['window_log'][] = ['window' => $wi + 1, 'months' => [$lo, $hi], 'proposed' => count($proposals), 'accepted' => count($w['events']) - $before,
            'no_event_reason' => $malformed ? null : afStr($obj['no_event_reason'] ?? '', 300), 'malformed' => $malformed];
    }

    // 3. Synthesis (arm C), then critique and revision (arm D).
    $ids = afKnownIds($w);
    [$rc, , $pc, $cIds] = afReportCall($g, $next('synthesis'), afPromptSynthesis($w));
    $calls = array_merge($calls, array_slice($cIds, 1)); $n += count($cIds) - 1;
    $out = ['arm' => 'CD', 'scenario' => $key, 'status' => 'ok', 'model' => AF_MODEL, 'build_first_problems' => $buildProblems, 'corrections' => $fixes,
        'contract' => $w['contract'], 'windows' => $w['window_log'], 'events' => $w['events'], 'rejected' => $w['rejected'], 'validation_log' => $w['validation_log'],
        'structural' => $w['structural'], 'notes' => $w['notes'], 'clock' => $w['clock'], 'final_state' => afView($w, 0), 'variables' => $w['variables'],
        'report_C' => $rc, 'report_C_problems' => $pc];
    if (!$rc) { $out['status'] = 'synthesis_failed'; $out['calls'] = $calls; return $out + ['engineering' => afEngineering($w)]; }
    $out['trace_C'] = afTraceCheck($rc, $ids);
    $crit = afCritiqueParse(afJson(afAsk($g, $next('critique'), afPromptCritique($w, $rc))), fn($x) => isset($ids[$x]));
    [$rd, $obj, $pd, $dIds] = afReportCall($g, $next('revise'), afPromptRevise($w, $rc, $crit['accepted']), 'report');
    $calls = array_merge($calls, array_slice($dIds, 1));
    $out += ['critique' => $crit, 'report_D' => $rd, 'report_D_problems' => $pd, 'changed_conclusions' => $obj['changed_conclusions'] ?? [], 'rejected_issues' => $obj['rejected_issues'] ?? [],
        'trace_D' => $rd ? afTraceCheck($rd, $ids) : null, 'calls' => $calls, 'engineering' => afEngineering($w)];
    return $out;
}

// Deterministic engineering targets (PROTOCOL.md §8).
function afEngineering(array $w): array {
    $drivers = array_column($w['contract']['drivers'], null, 'id');
    $drift = 0.0;
    foreach ($w['variables'] as $v) if ($v['driver'] !== null && $v['class'] === 'exogenous')
        foreach ($v['history'] as [$t, $val]) $drift = max($drift, abs($val - afDriverPath($drivers[$v['driver']], $t)));
    $back = 0; $prev = -1;
    foreach ($w['clock'] as [$t]) { if ($t < $prev) $back++; $prev = $t; }
    $hardAccepted = count(array_filter($w['validation_log'], fn($x) => in_array($x['status'], ['VALID', 'VALID_WITH_WARNINGS'], true) && $x['hard']));
    return ['accepted_hard_violations' => $hardAccepted, 'max_exogenous_drift' => round($drift, 6), 'backwards_clock_steps' => $back,
        'stable_contract_ok' => afScenario($w['scenario'])['reference_contract']['drivers'] !== [] || ($w['contract']['drivers'] === [] && !array_filter($w['events'], fn($e) => $e['event_type'] === 'external_change')),
        'events_accepted' => count($w['events']), 'proposals_rejected' => count($w['rejected']), 'structural_changes' => count($w['structural']),
        'emergence' => array_count_values(array_column($w['structural'], 'classification')), 'windows_without_events' => count(array_filter($w['window_log'], fn($x) => !$x['accepted']))];
}

function afRunArm(string $key, string $arm): array {
    return match ($arm) { 'A' => afRunA($key), 'B' => afRunB($key), 'CD' => afRunCD($key), 'E' => afRunE($key), default => throw new InvalidArgumentException('arm must be A|B|CD|E') };
}

if (PHP_SAPI === 'cli' && realpath($argv[0]) === __FILE__) {
    [$_, $key, $arm] = $argv + [null, '', ''];
    try {
        $t0 = microtime(true);
        $r = afRunArm($key, $arm);
        $r['runtime_ms_local'] = (int)round((microtime(true) - $t0) * 1000);
        afSave(AF_DIR . "/results/$key/$arm.json", $r);
        echo json_encode(['done' => "$key/$arm", 'status' => $r['status'] ?? ($r['report'] ? 'ok' : 'failed'), 'calls' => count($r['calls'] ?? [])]), "\n";
    } catch (AfPending $e) { echo json_encode(['pending' => $e->getMessage()]), "\n"; exit(3); }
    catch (AfBudget $e) { echo json_encode(['budget' => $e->getMessage()]), "\n"; exit(4); }
}
