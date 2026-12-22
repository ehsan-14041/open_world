<?php
// Automated tests for the 1.9 research prototype. Offline: scripted replies only, temporary call directory.
// Usage: php research/ai_first_world/tests/run.php
declare(strict_types=1);
require_once __DIR__ . '/../runner.php';

$fails = 0; $n = 0;
function ok(bool $c, string $what): void { global $fails, $n; $n++; if (!$c) { $fails++; echo "FAIL: $what\n"; } }
function throws(callable $f): bool { try { $f(); return false; } catch (Throwable) { return true; } }

$GLOBALS['AF_TEST_SCENARIOS'] = [
    ['key' => 'bike', 'split' => 'test', 'question' => 'What happens if bicycle repair labour costs fall by 30% over two years?',
        'reference_contract' => ['drivers' => [['name' => 'Repair labour cost', 'direction' => 'down', 'magnitude_pct' => 30, 'start_month' => 0, 'duration_months' => 24, 'shape' => 'gradual']]]],
    ['key' => 'calm', 'split' => 'test', 'question' => 'A mature bicycle repair market with no external change: what do shops and riders do over two years?',
        'reference_contract' => ['drivers' => [], 'horizon_months' => 24]],
];
$bike = afScenario('bike');
$build = afBuildExample();

// ---------------------------------------------------------------- contract
[$w, $p] = afWorldFromBuild($build, $bike);
ok($w !== null && $p === [], 'valid example builds a world: ' . json_encode($p));
ok($w['horizon'] === 36 && $w['contract']['question'] === $bike['question'], 'horizon and verbatim question kept');
ok($w['variables']['v1']['driver'] === 'd1' && $w['variables']['v1']['value'] == 100, 'driver bound to v1 at 100');
$bad = $build; $bad['contract']['drivers'][0]['magnitude_pct'] = 25;
ok(in_array(true, array_map(fn($x) => str_contains($x, '30%'), afWorldFromBuild($bad, $bike)[1])), 'wrong magnitude caught against the question text');
$bad = $build; $bad['contract']['drivers'][0]['duration_months'] = 12;
ok((bool)array_filter(afWorldFromBuild($bad, $bike)[1], fn($x) => str_contains($x, 'duration')), 'wrong duration caught');
$bad = $build; $bad['contract']['drivers'][0]['shape'] = 'step'; $bad['contract']['drivers'][0]['duration_months'] = 0;
ok((bool)array_filter(afWorldFromBuild($bad, $bike)[1], fn($x) => str_contains($x, 'gradual')), 'gradual change read as immediate is caught');
$bad = $build; $bad['contract']['drivers'][0]['direction'] = 'up';
ok((bool)array_filter(afWorldFromBuild($bad, $bike)[1], fn($x) => str_contains($x, 'direction')), 'wrong direction caught');

// stable market: any driver is a contract violation; held-fixed exogenous variables are allowed
$calm = afScenario('calm');
$sb = $build; $sb['contract']['horizon_months'] = 24;
ok((bool)array_filter(afWorldFromBuild($sb, $calm)[1], fn($x) => str_contains($x, 'drivers must be empty')), 'stable scenario rejects an unrequested driver');
$sb['contract']['drivers'] = []; $sb['variables'][0]['class'] = 'exogenous';
[$sw, $sp] = afWorldFromBuild($sb, $calm);
ok($sw !== null, 'stable world without drivers builds: ' . json_encode($sp));
$sb2 = $sb; $sb2['contract']['horizon_months'] = 36;
ok((bool)array_filter(afWorldFromBuild($sb2, $calm)[1], fn($x) => str_contains($x, 'horizon')), 'stable horizon must match the question');

// ---------------------------------------------------------------- driver path
$d = $w['contract']['drivers'][0];
ok(afDriverPath($d, 0) == 100 && afDriverPath($d, 12) == 85 && afDriverPath($d, 24) == 70 && afDriverPath($d, 40) == 70, 'linear path 100 -> 70 over 24 months, then flat');
ok(afMilestones($d) === [6, 12, 18, 24], 'milestones at 25/50/75/100%');
ok(afWindows($w) === [[0, 12], [12, 24], [24, 36]], 'windows end at the 50% and 100% milestones and at the horizon');
$step = ['direction' => 'up', 'magnitude_pct' => 60, 'start_month' => 0, 'duration_months' => 0, 'shape' => 'step'];
ok(afDriverPath($step, 0) == 160, 'immediate change applies at month 0');

// ---------------------------------------------------------------- validation
$ev = afEventExample();
$v = afValidate($w, $ev, [0, 12]);
ok($v['status'] === 'VALID', 'example event is VALID: ' . json_encode($v['hard'] + $v['revise'] + $v['warnings']));
$x = $ev; $x['direct_effects'] = [['target' => 'v1', 'change' => -5]];
ok(afValidate($w, $x, [0, 12])['status'] === 'REJECTED', 'writing the exogenous driver variable is REJECTED');
$x = $ev; $x['direct_effects'] = [['target' => 'd1', 'change' => -5]];
ok(afValidate($w, $x, [0, 12])['status'] === 'REJECTED', 'writing the driver id is REJECTED');
$x = $ev; $x['event_type'] = 'external_change';
ok(afValidate($w, $x, [0, 12])['status'] === 'REJECTED', 'external_change events are REJECTED when drivers exist');
$sx = $ev; $sx['event_type'] = 'external_change'; $sx['caused_by'] = []; $sx['new_entities'] = [];
ok(afValidate($sw, $sx, [0, 8])['status'] === 'REJECTED', 'external_change is REJECTED in a stable scenario');
$x = $ev; $x['proposed_time'] = 15; $x['time_range'] = [14, 16];
ok(afValidate($w, $x, [0, 12])['status'] === 'NEEDS_REVISION', 'event outside the window needs revision');
$w5 = $w; $w5['t'] = 5; $x = $ev; $x['proposed_time'] = 3; $x['time_range'] = [2, 4];
ok(afValidate($w5, $x, [0, 12])['status'] === 'REJECTED', 'event before the current month is REJECTED (no backwards time)');
$x = $ev; unset($x['mechanism']);
ok(afValidate($w, $x, [0, 12])['status'] === 'NEEDS_REVISION', 'missing mechanism needs revision');
$x = $ev; $x['resource_requirements'] = [['actor' => 'a1', 'resource' => 'mechanic hours', 'amount' => 150, 'type' => 'spend']];
ok(afValidate($w, $x, [0, 12])['status'] === 'NEEDS_REVISION', 'overspending a quantity resource needs revision');
$x = $ev; $x['resource_requirements'] = [['actor' => 'a1', 'resource' => 'cash', 'min_level' => 'high']];
ok(afValidate($w, $x, [0, 12])['status'] === 'NEEDS_REVISION', 'a level resource below the requirement needs revision');
$x = $ev; $x['direct_effects'] = [['target' => 'v3', 'to' => 'extreme']];
ok(afValidate($w, $x, [0, 12])['status'] === 'NEEDS_REVISION', 'ordinal value outside its scale needs revision');
$x = $ev; $x['direct_effects'] = [['target' => 'v2', 'change' => -150]];
ok(afValidate($w, $x, [0, 12])['status'] === 'NEEDS_REVISION', 'negative quantity needs revision');
$x = $ev; $x['direct_effects'] = [['target' => 'v2', 'change' => 'a lot']];
ok(afValidate($w, $x, [0, 12])['status'] === 'NEEDS_REVISION', 'non-numeric change needs revision');
$x = $ev; $x['direct_effects'] = [['target' => 'v3', 'to' => 'high'], ['target' => 'v3', 'to' => 'low']];
ok(afValidate($w, $x, [0, 12])['status'] === 'REJECTED', 'two effects on one target in one event are REJECTED');
$x = $ev; $x['initiating_actors'] = ['a9'];
ok(afValidate($w, $x, [0, 12])['status'] === 'NEEDS_REVISION', 'unknown actor needs revision');
$x = $ev; $x['new_entities'][0]['enabled_by'] = []; $x['caused_by'] = [];
ok(afValidate($w, $x, [0, 12])['status'] === 'NEEDS_REVISION', 'new entity with no enabling development is an unsupported invention');
$x = $ev; $x['new_entities'][0]['emergence'] = 'weak_speculation';
$vx = afValidate($w, $x, [0, 12]);
ok($vx['status'] === 'VALID_WITH_WARNINGS' && $vx['emergence']['n_mobile'] === 'weak_speculation', 'weak speculation is accepted with a warning and classified');
$x = $ev; $x['direct_effects'] = [['target' => 'v4', 'text' => 'mobile repair grows']]; $x['indirect_effects'] = []; $x['resource_requirements'] = [];
$x['description'] = 'Repair shops shift towards convenience services'; $x['new_entities'] = [];
ok(in_array(afValidate($w, $x, [0, 12])['status'], ['VALID', 'VALID_WITH_WARNINGS'], true), 'a qualitative development without any coefficient is valid');

// ---------------------------------------------------------------- applying events, delays, duplicates, commitments
$wa = $w; $wa['validation_log'] = [];
$before = $wa;
$failed = afProcess($wa, [array_merge($ev, ['direct_effects' => [['target' => 'v1', 'change' => -5]]])], [0, 12], 0, 'first');
ok(count($failed) === 1 && $wa['variables'] === $before['variables'] && $wa['entities'] === $before['entities'] && $wa['events'] === [], 'a failed proposal leaves the original state untouched');
$failed = afProcess($wa, [$ev], [0, 12], 0, 'first');
ok(!$failed && count($wa['events']) === 1 && $wa['t'] === 9, 'valid event applied at its own month');
ok($wa['variables']['v1']['value'] == afDriverPath($d, 9), 'driver equals the contract path at the event month');
ok($wa['entities']['a1']['resources']['mechanic hours']['amount'] == 80.0, 'resource spent by the requirement and the effect');
ok(isset($wa['entities']['n_mobile']) && $wa['structural'][0]['classification'] === 'plausible', 'new entity created with a structural record');
ok($wa['queue'][0]['t'] === 13 && $wa['variables']['v2']['value'] == 100, 'delayed effect queued, not applied early');
ok(afValidate($wa, $ev, [0, 12])['status'] === 'REJECTED', 'the same event id cannot be applied twice');
$dup = $ev; $dup['event_id'] = 'mobile_vans2';
ok(afValidate($wa, $dup, [0, 12])['status'] === 'REJECTED', 'a near-identical development is a duplicate');
afAdvanceTo($wa, 14, 'test');
ok($wa['variables']['v2']['value'] == 95 && end($wa['variables']['v2']['history'])[0] === 13, 'delayed effect applied at month 13, after its cause');
ok(throws(fn() => afAdvanceTo($wa, 10, 'back')), 'the clock refuses to run backwards');
$c = $ev; $c['event_id'] = 'commit1'; $c['description'] = 'Shops commit mechanic hours to a training programme'; $c['proposed_time'] = 14; $c['time_range'] = [14, 14];
$c['new_entities'] = []; $c['direct_effects'] = [['target' => 'a1', 'strategy' => 'train staff']]; $c['indirect_effects'] = [];
$c['resource_requirements'] = [['actor' => 'a1', 'resource' => 'mechanic hours', 'amount' => 60, 'type' => 'commit', 'until_month' => 20]];
ok(!afProcess($wa, [$c], [12, 24], 1, 'first'), 'commitment accepted');
$c2 = $c; $c2['event_id'] = 'commit2'; $c2['description'] = 'Shops also open weekend clinics'; $c2['resource_requirements'] = [['actor' => 'a1', 'resource' => 'mechanic hours', 'amount' => 30, 'type' => 'spend']];
ok(afValidate($wa, $c2, [12, 24])['status'] === 'NEEDS_REVISION', 'an existing commitment reduces what is available');
afAdvanceTo($wa, 21, 'test'); afSettleCommitments($wa);
ok($wa['entities']['a1']['resources']['mechanic hours']['amount'] == 20.0 && !$wa['entities']['a1']['reserved'], 'commitment settles when its term ends');
$wa['contract']['drivers'][0]['magnitude_pct'] = 50;
ok(throws(fn() => afInvariants($wa)), 'any change to the frozen contract is detected');

// mixed variable: events move only the endogenous component
$mb = $build; $mb['variables'][0]['class'] = 'mixed';
[$mw] = afWorldFromBuild($mb, $bike); $mw['validation_log'] = [];
$m = $ev; $m['direct_effects'] = [['target' => 'v1', 'change' => -4]]; $m['indirect_effects'] = []; $m['new_entities'] = [];
ok(!afProcess($mw, [$m], [0, 12], 0, 'first'), 'endogenous change to a mixed variable accepted');
ok($mw['variables']['v1']['external'] == afDriverPath($d, 9) && $mw['variables']['v1']['value'] == afDriverPath($d, 9) - 4, 'mixed variable keeps the contracted external part separate');
afAdvanceTo($mw, 24, 'test');
ok($mw['variables']['v1']['external'] == 70 && $mw['variables']['v1']['value'] == 66, 'external part keeps following the contract after the event');

// ---------------------------------------------------------------- renderer
$rep = ['executive_answer' => 'In the simulation, event E3 shows prices fall (e1, as2).'];
foreach (array_slice(array_keys(AF_SECTIONS), 1) as $k) $rep[$k] = ['Item one because x.', 'None identified:', str_repeat('word ', 60)];
[$pr, $pp] = afReportParse($rep);
$out = afRender($pr);
ok(!str_contains($out['markdown'], 'simulation') && !str_contains($out['markdown'], 'E3') && !str_contains($out['markdown'], 'e1'), 'method words and ids are scrubbed');
ok($out['stats']['truncated_items'] === 11 && count($out['stats']['unexplained_empty']) === 11, 'long items truncated, reason-less empty sections flagged');
[, $pp] = afReportParse(['executive_answer' => 'x']);
ok(count($pp) === 11, 'missing sections reported');

// ---------------------------------------------------------------- full C/D run with scripted replies
function script(): callable {
    $ev = afEventExample();
    $bad = $ev; $bad['event_id'] = 'price_cut'; $bad['description'] = 'Shops cut labour costs further'; $bad['direct_effects'] = [['target' => 'v1', 'change' => -3]]; $bad['new_entities'] = []; $bad['indirect_effects'] = [];
    $fixed = $bad; $fixed['description'] = 'Shops cut repair prices'; $fixed['direct_effects'] = [['target' => 'v2', 'change' => -3]]; $fixed['proposed_time'] = 10; $fixed['time_range'] = [9, 11];
    $report = ['executive_answer' => ['text' => 'Cheaper labour shifts shops to convenience services.', 'basis' => ['mobile_vans']]];
    foreach (array_slice(array_keys(AF_SECTIONS), 1) as $k) $report[$k] = [['text' => "$k point because of vans", 'basis' => ['mobile_vans', 'as1']], ['text' => "$k second point", 'basis' => ['d1']]];
    return function ($g, $id, $prompt) use ($ev, $bad, $fixed, $report) {
        if (str_contains($prompt, 'previous') && false) return null;
        return match (true) {
            str_ends_with($id, 'build') => json_encode(afBuildExample()),
            str_ends_with($id, 'events_w1') => json_encode(['events' => [$ev, $bad]]),
            str_ends_with($id, 'events_w1_fix') => json_encode(['events' => [$fixed]]),
            str_ends_with($id, 'events_w2') => json_encode(['events' => [], 'no_event_reason' => 'shops wait for the vans to prove out']),
            str_ends_with($id, 'events_w3') => 'I think nothing happens.',
            str_ends_with($id, 'events_w3_fix') => '{"events":[]}',
            str_ends_with($id, 'synthesis') => json_encode($report),
            str_ends_with($id, 'critique') => json_encode(['issues' => [['category' => 'missing_stakeholder', 'refs' => ['a2'], 'issue' => 'Bicycle retailers are missing', 'severity' => 'medium', 'revision' => 'add retailers'],
                ['category' => 'contradiction', 'refs' => ['zz9'], 'issue' => 'uncited', 'severity' => 'low', 'revision' => 'x']], 'no_significant_issue' => false]),
            str_ends_with($id, 'revise') => json_encode(['report' => $report, 'changed_conclusions' => [['section' => 'actor_responses', 'before' => 'a', 'after' => 'b', 'issue' => 0]]]),
            default => throw new RuntimeException("unexpected call $id"),
        };
    };
}
$AF_PROVIDER = script();
$r1 = afRunCD('bike');
ok($r1['status'] === 'ok', 'scripted C/D run completes: ' . json_encode($r1['status']));
ok(count($r1['events']) === 2 && $r1['events'][1]['event_id'] === 'price_cut', 'corrected proposal accepted after one bounded correction');
ok(count($r1['calls']) === 9 && $r1['corrections'] === 2, 'call count: build, 3 windows, 2 corrections, synthesis, critique, revise');
ok($r1['windows'][1]['accepted'] === 0 && $r1['windows'][1]['no_event_reason'] !== '' && $r1['windows'][2]['malformed'], 'no-event window and malformed reply recorded');
ok(count($r1['critique']['accepted']) === 1 && count($r1['critique']['dropped']) === 1, 'uncited critique issue discarded');
ok($r1['engineering']['accepted_hard_violations'] === 0 && $r1['engineering']['max_exogenous_drift'] == 0 && $r1['engineering']['backwards_clock_steps'] === 0, 'engineering targets hold');
ok($r1['trace_C']['with_basis'] === $r1['trace_C']['items'] && !$r1['trace_C']['unknown_ids'], 'every synthesis item traces to existing ids');
ok($r1['report_C'] !== null && $r1['report_D'] !== null && json_encode($r1['report_C']) === json_encode(afRunCD('bike')['report_C']), 'C report preserved and reproducible');
$r2 = afRunCD('bike');
unset($r1['runtime_ms_local'], $r2['runtime_ms_local']);
ok(json_encode($r1) === json_encode($r2), 'identical replies give an identical run (reproducible)');

// model failure: provider error during the build stops the run with a reason, never a crash
$AF_PROVIDER = fn($g, $id, $p) => str_ends_with($id, 'build') || str_ends_with($id, 'build_fix') ? new RuntimeException('provider down') : null;
$rf = afRunCD('bike');
ok($rf['status'] === 'stopped_contract' && count($rf['calls']) === 2, 'provider failure: one correction, then a clean stop');
// malformed report twice: arm fails cleanly
$AF_PROVIDER = fn($g, $id, $p) => 'not json';
$ra = afRunA('bike');
ok($ra['report'] === null && count($ra['calls']) === 2 && $ra['problems'], 'malformed direct answer: one retry, then recorded as failed');

// ---------------------------------------------------------------- call budget (file mode, temporary directory)
$AF_PROVIDER = null;
$AF_CALLS_DIR = sys_get_temp_dir() . '/af_calls_' . getmypid();
$AF_LIMIT = 2;
$pend = 0; $budget = false;
foreach (['x1', 'x2', 'x3'] as $id) { try { afAsk('t', $id, 'p'); } catch (AfPending) { $pend++; } catch (AfBudget) { $budget = true; } }
ok($pend === 2 && $budget && afCallCount() === 2, 'global call limit refuses the third prompt');
file_put_contents("$AF_CALLS_DIR/t/x1.response.txt", '{"a":1}');
ok(afAsk('t', 'x1', 'p') === '{"a":1}', 'an answered call replays from its file');
ok(throws(fn() => afAsk('t', 'x1', 'changed')), 'a changed prompt for an existing call is refused');
array_map('unlink', glob("$AF_CALLS_DIR/t/*")); rmdir("$AF_CALLS_DIR/t"); rmdir($AF_CALLS_DIR);

echo $fails ? "$fails of $n checks FAILED\n" : "AI-first world checks OK ($n)\n";
exit($fails ? 1 : 0);
