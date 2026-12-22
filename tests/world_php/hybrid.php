<?php
// Open World 1.8 hybrid layer. Offline: model replies come from scripted fixtures; no provider is contacted.
require __DIR__ . '/../../deploy/world/core.php';
ini_set('display_errors', 1);
function ok($cond, $label) { if (!$cond) throw new RuntimeException('FAILED: ' . $label); echo "ok  $label\n"; }
function rejects($f, $label, $needle = null) {
    try { $f(); } catch (InvalidArgumentException $e) { if ($needle === null || str_contains($e->getMessage(), $needle)) { echo "ok  $label\n"; return; } throw new RuntimeException("FAILED: $label, message: " . $e->getMessage()); }
    throw new RuntimeException("FAILED: $label (no rejection)");
}
$db = new PDO('sqlite::memory:');
$owner = 'local';
$queue = [];
$prompts = [];
$hwProvider = function ($prompt, $purpose) use (&$queue, &$prompts) {
    $prompts[] = $prompt;
    $r = array_shift($queue);
    if ($r instanceof Throwable) throw $r;
    return ['text' => is_string($r) ? $r : json_encode($r, JSON_UNESCAPED_UNICODE), 'provider' => 'fixture'];
};

// A 1.7-style world without any hybrid fields: cost driver at its pre-change level, no trend yet.
$model = ['title' => 'Software studios', 'unit' => 'month', 'context' => 'Illustrative.',
    'nodes' => [['Production cost', 100], ['Studio margin', 100], ['Hiring', 100], ['Client demand', 100]],
    'edges' => [[0, 1, -.5, 1], [1, 2, .4, 2], [0, 3, -.3, 1], [3, 1, .3, 1]],
    'actors' => [
        ['name' => 'Studio', 'intent' => 'Keep margins', 'belief' => 'Costs fall', 'budget' => 12, 'risk' => 5, 'flow' => [2, 1, 1], 'goals' => [[1, 120, 'min']],
         'options' => [['Automate pipeline', 4, 2, [[1, 'up', 'medium']]], ['Cut prices', 2, 3, [[3, 'up', 'small'], [1, 'down', 'tiny']]]]],
        ['name' => 'Developers', 'intent' => 'Keep jobs', 'belief' => 'Tools change roles', 'budget' => 6, 'risk' => 4, 'flow' => [1, 1, 1], 'goals' => [[2, 105, 'min']],
         'options' => [['Retrain', 3, 1, [[2, 'up', 'small']]], ['Freelance', 2, 3, [[3, 'up', 'tiny']]]]],
    ]];
$w = executeTool('world_import', ['model' => $model, 'lang' => 'en', 'prompt' => 'Software production costs fall by 90% over three years.']);
$id = $w['id'];

// ---- contract parsing: gradual is preserved, instantaneous only when the question says so
$c = executeTool('world_hybrid_preview', ['prompt' => 'Software development costs fall by 90% over three years.', 'lang' => 'en'])['contract'];
ok($c['direction'] === 'down' && $c['magnitude_pct'] == 90 && $c['change'] === 'gradual' && $c['duration']['unit'] === 'year' && $c['horizon_periods'] === 36 && $c['time_unit'] === 'month', 'gradual 90% over three years parses to 36 monthly periods');
$fa = executeTool('world_hybrid_preview', ['prompt' => 'اگر هزینه تولید نرم‌افزار طی سه سال ۹۰ درصد کاهش پیدا کند چه می‌شود؟', 'lang' => 'fa'])['contract'];
ok($fa['direction'] === 'down' && $fa['magnitude_pct'] == 90 && $fa['change'] === 'gradual' && $fa['horizon_periods'] === 36, 'Persian question parses direction, magnitude and the three-year duration');
$nod = executeTool('world_hybrid_preview', ['prompt' => 'What if costs fall by 40%?', 'lang' => 'en'])['contract'];
ok($nod['duration'] === null && in_array('No duration found. Set it before running; a gradual change needs one.', $nod['notes'], true), 'missing duration is not guessed; the user is asked');
$inst = executeTool('world_hybrid_preview', ['prompt' => 'What if software tools became free overnight?', 'lang' => 'en'])['contract'];
ok($inst['change'] === 'instant', 'overnight reads as an instantaneous change');
$est = executeTool('world_hybrid_preview', ['prompt' => 'Costs fall 50% over 3 years', 'lang' => 'en'])['estimates'];
ok($est['offline']['max'] === 0 && $est['economical']['max'] <= 4 && $est['deep']['max'] <= 24, 'call estimates respect mode budgets');
rejects(fn() => executeTool('world_hybrid_preview', ['prompt' => 'x', 'lang' => 'en', 'mode' => 'turbo']), 'unknown mode rejected by the shared schema (web and MCP)');

// ---- contract checks and deterministic repair
$contract = array_replace($c, ['confirmed' => true]);
$contract['driver'] = ['label' => 'Production cost', 'node' => 0];
$p = executeTool('world_hybrid_setup', ['id' => $id, 'revision' => 1, 'contract' => $contract]);
ok(in_array('trajectory_missing', array_column($p['issues'], 'code'), true), 'missing gradual trajectory is detected');
$p = executeTool('world_hybrid_setup', ['id' => $id, 'revision' => 1, 'contract' => $contract, 'repair' => true]);
ok($p['preview']['trends'][0][0] === 0 && $p['preview']['trends'][0][1] == -90 && $p['preview']['trends'][0][2] === 36 && !array_filter($p['issues'], fn($x) => $x['severity'] === 'error'), 'repair sets a -90 trend over 36 periods; no errors left');
ok(gwLoad($id)['revision'] === 1, 'setup preview does not write');
$h = executeTool('world_hybrid_setup', ['id' => $id, 'revision' => 1, 'contract' => $contract, 'repair' => true, 'mode' => 'balanced', 'budget' => 3, 'commit' => true]);
ok($h['id'] !== $id && $h['hybrid']['mode'] === 'balanced' && $h['hybrid']['budget'] === 3, 'commit forks with mode and budget');
$hid = $h['id'];
$double = $model; $double['nodes'][0][1] = 10; $double['trends'] = [[0, -90, 36, 'linear']];
$dw = executeTool('world_import', ['model' => $double, 'lang' => 'en', 'prompt' => 'x']);
$dp = executeTool('world_hybrid_setup', ['id' => $dw['id'], 'revision' => 1, 'contract' => $contract]);
ok(in_array('double_count', array_column($dp['issues'], 'code'), true), 'starting shifted AND trending is flagged as double counting');
ok(!in_array('driver_feedback', array_column($dp['issues'], 'code'), true), 'no driver feedback warning when nothing links into the driver');
$fb = $model; $fb['edges'][] = [1, 0, -0.3, 1];
$fw = executeTool('world_import', ['model' => $fb, 'lang' => 'en', 'prompt' => 'x']);
$fp = executeTool('world_hybrid_setup', ['id' => $fw['id'], 'revision' => 1, 'contract' => $contract]);
ok(in_array('driver_feedback', array_column($fp['issues'], 'code'), true), 'a link into the driver is flagged (live-run finding)');
ok(!in_array('driver_actions', array_column($dp['issues'], 'code'), true), 'no driver action warning when no option touches the driver');
$da = $model; $da['actors'][0]['options'][0][3][] = [0, 'down', 'small'];
$aw = executeTool('world_import', ['model' => $da, 'lang' => 'en', 'prompt' => 'x']);
$ap = executeTool('world_hybrid_setup', ['id' => $aw['id'], 'revision' => 1, 'contract' => $contract]);
ok(in_array('driver_actions', array_column($ap['issues'], 'code'), true), 'an option acting on the driver is flagged (live-run finding)');
rejects(fn() => hwContract(['question' => 'q', 'driver' => ['label' => 'c'], 'direction' => 'down', 'magnitude_pct' => 120, 'change' => 'gradual', 'duration' => ['value' => 3, 'unit' => 'year']]), 'a decrease above 100% is rejected');
rejects(fn() => hwContract(['question' => 'q', 'driver' => ['label' => 'c'], 'direction' => 'down', 'magnitude_pct' => 50, 'change' => 'gradual']), 'gradual change without duration is rejected');

// ---- backward compatibility: offline hybrid step equals the 1.7 engine step
$plain = gwLoad($id);
$expected = gwAdvance($plain, []);
$s = executeTool('world_hybrid_step', ['id' => $id, 'revision' => 1]);
ok($s['values'] == $expected['values'] && $s['hybrid']['mode'] === 'offline' && $s['hybrid']['used'] === 0, 'offline hybrid step reproduces the deterministic engine with zero calls');
ok(isset($s['actors'][0]['dossier']['identity'][0]['status']) && $s['actors'][0]['dossier']['identity'][0]['status'] === 'user', 'imported actors get user-status dossiers');

// ---- hybrid decisions: valid ones applied, invalid ones rejected with reasons, manual kept
$queue = [[
    'decisions' => [
        ['actor' => 0, 'type' => 'propose', 'action' => ['Offer AI audits', 3, 2, [[1, 'up', 'small'], [3, 'up', 'small']]], 'reason' => 'Margins need a new service line'],
        ['actor' => 1, 'type' => 'select', 'option' => 0, 'reason' => 'Retrain early'],
        ['actor' => 7, 'type' => 'wait', 'reason' => 'ghost'],
        ['actor' => 0, 'type' => 'wait', 'reason' => 'duplicate'],
    ],
    'proposals' => [
        ['kind' => 'actor', 'data' => ['name' => 'AI tool vendors', 'intent' => 'Grow seats', 'belief' => 'Studios will buy', 'budget' => 10, 'risk' => 6, 'goals' => [[3, 120, 'min']], 'options' => [['Bundle licences', 3, 2, [[3, 'up', 'small']]], ['Discount', 2, 2, [[0, 'down', 'small']]]]],
         'why' => 'Cheaper production creates a supplier group', 'contributors' => ['cost trend'], 'affected' => [0], 'support' => 'assumption', 'speculative' => true, 'invalidated_by' => 'No vendor entry'],
        ['kind' => 'relationship', 'data' => ['edge' => 0, 'change' => 'weaken', 'weight' => -.3, 'after' => 1], 'why' => 'Pass-through of savings to clients'],
        ['kind' => 'relationship', 'data' => ['edge' => 0, 'change' => 'strengthen', 'weight' => -.1], 'why' => 'inconsistent'],
    ],
    'consequences' => [['order' => 2, 'cause' => 'Cheaper production', 'mechanism' => 'More small studios', 'affected' => 'Client demand', 'time_range' => '6-18 months', 'assumption' => 'Demand is elastic', 'competing' => 'Clients insource', 'indicator' => 'New studio registrations', 'uncertainty' => 'high'],
        ['order' => 9, 'cause' => 'x', 'mechanism' => 'y', 'indicator' => 'z']],
]];
$s = executeTool('world_hybrid_step', ['id' => $hid, 'revision' => 1, 'choices' => [[1, 2]], 'force_review' => true]);
$log = end($s['hybrid']['periods']);
ok($s['hybrid']['used'] === 1 && $log['call'] === 'ok', 'one central call used for all actors');
ok($s['actors'][0]['options'][2][0] === 'Offer AI audits' && $log['decisions'][0]['source'] === 'ai' && $s['record']['actions'][0]['name'] === 'Offer AI audits', 'validated new action proposed and executed');
ok($log['decisions'][1]['source'] === 'manual' && $s['record']['actions'][1]['name'] === 'Wait', 'manual user decision preserved over the model');
$reasons = array_column($log['rejected'], 'reason');
ok(in_array('nonexistent actor', $reasons, true) && in_array('duplicate decision for actor', $reasons, true) && in_array('manual user decision kept', $reasons, true), 'nonexistent, duplicate and manual-conflicting decisions rejected');
$st = array_column($s['proposals'], 'status');
ok($st === ['VALIDATED', 'VALIDATED', 'REJECTED'] && str_contains($s['proposals'][2]['rejection'], 'does not match'), 'proposal lifecycle: valid ones VALIDATED, inconsistent relationship REJECTED ' . json_encode(array_map(fn($p) => [$p['kind'], $p['status'], $p['rejection'] ?? ''], $s['proposals'])));
ok(count($s['consequences']) === 1 && $s['consequences'][0]['label'] === 'ai_hypothesis', 'consequence with invalid order dropped; kept one labelled as hypothesis');

// ---- information boundaries
$pr = executeTool('world_actor_profile', ['id' => $hid, 'actor' => 0, 'revision' => $s['revision'], 'dossier' => ['private_objectives' => [['text' => 'Sell the studio to a larger agency next year', 'status' => 'user']]]]);
$last = end($prompts);
rejects(fn() => executeTool('world_actor_profile', ['id' => $hid, 'actor' => 0, 'revision' => $pr['revision'], 'dossier' => ['beliefs' => [['text' => 'Clients will pay more', 'status' => 'verified']]]]), 'verified information requires an evidence id', 'evidence');
$queue = [['decisions' => [['actor' => 1, 'type' => 'wait', 'reason' => 'Because the Studio plans to Sell the studio to a larger agency next year']]]];
$s2 = executeTool('world_hybrid_step', ['id' => $hid, 'revision' => $pr['revision'], 'force_review' => true]);
$log = end($s2['hybrid']['periods']);
ok(in_array('knowledge violation: uses another actor\'s private objective', array_column($log['rejected'], 'reason'), true), 'decision using another actor’s private objective is rejected');
$p2 = end($prompts);
$data = json_decode(substr($p2, strpos($p2, 'DATA: ') + 6), true);
ok(!str_contains(json_encode($data['public']), 'Sell the studio') && $data['actor_views'][0]['private']['objectives'] === ['Sell the studio to a larger agency next year'] && $data['actor_views'][1]['private']['objectives'] === [], 'private objectives appear only in the owner’s view, never in the public section');
ok(in_array('knowledge_violation', array_column(executeTool('world_validate', ['id' => $hid])['checks'], 'code'), true), 'reality check reports the knowledge violation');

// ---- budget enforcement and degradation
// Two calls already used on this branch (budget 3): one malformed reply, then the budget stops further calls.
$queue = ['not json at all', ['decisions' => []], ['decisions' => []]];
$cur = $s2;
foreach (range(1, 3) as $k) $cur = executeTool('world_hybrid_step', ['id' => $hid, 'revision' => $cur['revision'], 'force_review' => true]);
$statuses = array_column(array_slice($cur['hybrid']['log'], -3), 'status');
ok($cur['hybrid']['used'] === 3 && $statuses === ['malformed', 'skipped_budget', 'skipped_budget'], 'malformed reply degrades; the budget of 3 is never exceeded');
ok($cur['hybrid']['degraded'] === true && count($queue) === 2, 'degradation recorded; no call made after the budget was spent');
$prev = gwLoad($hid, $cur['turn'] - 1);
ok($cur['values'] == gwAdvance(hwEnsure($prev), [])['values'], 'a period with a skipped call equals the deterministic step');
rejects(fn() => executeTool('world_hybrid_step', ['id' => $hid, 'revision' => $cur['revision'] - 1]), 'stale revision rejected', 'Stale');
$r1 = executeTool('world_hybrid_step', ['id' => $hid, 'revision' => $cur['revision'], 'request' => 'req-1']);
rejects(fn() => executeTool('world_hybrid_step', ['id' => $hid, 'revision' => $r1['revision'], 'request' => 'req-1']), 'duplicate request token rejected', 'Duplicate request');

// ---- relationship change takes effect later and leaves history intact
$rv = executeTool('world_review_changes', ['id' => $hid, 'revision' => $r1['revision']]);
ok(count($rv['proposals']) === 3, 'proposals listed with indices');
$ap = executeTool('world_review_changes', ['id' => $hid, 'revision' => $r1['revision'], 'decisions' => [[0, 'accept'], [1, 'accept']]]);
ok($ap['forked'] && $ap['id'] !== $hid && count($ap['actors']) === 3 && $ap['proposals'][0]['status'] === 'APPLIED', 'accepted emerging actor applied on a new branch');
ok(count(gwLoad($hid)['actors']) === 2 && gwLoad($hid)['proposals'][0]['status'] === 'VALIDATED', 'original branch untouched');
$x = executeTool('world_hybrid_step', ['id' => $ap['id'], 'revision' => $ap['revision']]);
ok($x['edges'][0][2] == -.3 && $x['edge_meta'][0]['status'] === 'weakened' && $x['edge_meta'][0]['history'][0]['from'] == -.5, 'relationship weakened from its effective period with recorded reason');
ok(gwLoad($ap['id'], $ap['turn'])['edges'][0][2] == -.5, 'earlier snapshot keeps the old weight');
rejects(fn() => executeTool('world_review_changes', ['id' => $hid, 'revision' => gwLoad($hid)['revision'], 'decisions' => [[2, 'accept']]]), 'rejected proposals cannot be accepted', 'Only VALIDATED');

// ---- memory is bounded and compacted deterministically
$m = $x;
for ($k = 0; $k < 14; $k++) $m = executeTool('world_hybrid_step', ['id' => $ap['id'], 'revision' => $m['revision']]);
$mem = executeTool('world_actor_memory', ['id' => $ap['id'], 'actor' => 0]);
ok(count($mem['memory']) <= 10 && $mem['limit'] === 10, 'memory read through the tool stays within the limit');
$fill = function () use ($ap) {
    $tw = hwEnsure(gwLoad($ap['id']));
    for ($k = 0; $k < 5; $k++) { $tw['turn']++; $tw['record'] = ['actions' => [], 'delta' => array_fill(0, count($tw['nodes']), 6 + $k)]; $tw = hwRemember($tw, $tw); }
    return $tw['actors'][0];
};
$a1 = $fill(); $a2 = $fill();
ok(count($a1['episodic']) === 10 && $a1['compacted'] > 0 && $a1 == $a2, 'forced memory overflow is capped at 10 and compacted deterministically (' . $a1['compacted'] . ' dropped)');
ok(min(array_column($a1['episodic'], 'relevance')) >= .5, 'compaction keeps the most relevant memories');
rejects(fn() => executeTool('world_actor_profile', ['id' => $ap['id'], 'actor' => 0, 'revision' => $m['revision'], 'turn' => 1, 'dossier' => ['commitments' => []]]), 'the public tool has no way to address an earlier snapshot', 'Invalid parameters');
rejects(fn() => hwTool('world_actor_profile', ['id' => $ap['id'], 'actor' => 0, 'revision' => $m['revision'], 'turn' => 1, 'dossier' => ['commitments' => []]]), 'the engine also refuses to edit an earlier snapshot', 'latest period');

// ---- scheduler: equilibrium and delayed effects do not force calls
$calm = ['title' => 'Stable market', 'unit' => 'month', 'context' => 'Calm', 'nodes' => [['Price', 100], ['Volume', 100], ['Margin', 100]], 'edges' => [[0, 1, -.2, 1]],
    'actors' => [['name' => 'Seller', 'intent' => 'Hold', 'belief' => 'Stable', 'budget' => 5, 'risk' => 5, 'flow' => [1, 1, 0], 'goals' => [[2, 95, 'min']], 'options' => [['Promote', 3, 2, [[1, 'up', 'small']]], ['Discount', 2, 2, [[0, 'down', 'small']]]]],
        ['name' => 'Buyer', 'intent' => 'Hold', 'belief' => 'Stable', 'budget' => 5, 'risk' => 5, 'flow' => [1, 1, 0], 'goals' => [[1, 90, 'min']], 'options' => [['Switch', 3, 3, [[1, 'down', 'small']]], ['Bulk order', 2, 1, [[1, 'up', 'tiny']]]]]]];
$cw = executeTool('world_import', ['model' => $calm, 'lang' => 'en', 'prompt' => 'A stable market']);
$cs = executeTool('world_hybrid_setup', ['id' => $cw['id'], 'revision' => 1, 'mode' => 'balanced', 'commit' => true]);
$queue = [];
$run = executeTool('world_hybrid_run', ['id' => $cs['id'], 'revision' => $cs['revision'], 'periods' => 5]);
$states = array_column($run['periods'], 'state');
ok($run['completed'] === 5 && !array_diff($states, ['equilibrium']), 'stable market classified as equilibrium in every period');
$trig = array_values(array_filter(array_map(fn($p) => [$p['period'], $p['triggers']], $run['periods']), fn($x) => $x[1]));
ok($run['calls_used'] === 1 && $trig === [[4, ['scheduled_review']]], 'only the scheduled review (period 4, every 3 periods) called the model; equilibrium did not ' . json_encode($trig));
// Provider failure on a world with spare budget: recorded, degraded, deterministic result.
$queue = [new InvalidArgumentException('Provider returned no text. key=sk-secret123')];
$fw = gwLoad($cs['id']);
$fail = executeTool('world_hybrid_step', ['id' => $cs['id'], 'revision' => $fw['revision'], 'force_review' => true]);
$lastCall = end($fail['hybrid']['log']);
ok($lastCall['status'] === 'failed' && $fail['hybrid']['degraded'] && !str_contains(json_encode($fail['hybrid']), 'sk-secret123'), 'provider failure recorded with the secret redacted');
ok($fail['values'] == gwAdvance(hwEnsure($fw), [])['values'], 'after provider failure the period ran deterministically');
$cls = hwState(hwEnsure(gwLoad($hid)), gwMenus(hwEnsure(gwLoad($hid))))['class'];
ok(in_array($cls, ['active', 'waiting_for_delayed_effects', 'rational_waiting', 'equilibrium', 'missing_actions', 'resource_exhaustion', 'repeated_actions'], true), "software world state classified as $cls");

// ---- evidence and conflicts
$ev = executeTool('world_evidence_add', ['id' => $ap['id'], 'revision' => $m['revision'], 'evidence' => ['source' => 'Industry survey (manual entry)', 'date' => '2026-10', 'description' => 'Lower costs raised client demand', 'reliability' => 'industry_report', 'affected_assumptions' => [2], 'claim' => ['kind' => 'edge_sign', 'edge' => 2, 'sign' => 1]]]);
ok($ev['added']['conflicts'] && end($ev['proposals'])['kind'] === 'relationship' && end($ev['proposals'])['status'] === 'VALIDATED' && end($ev['proposals'])['data']['change'] === 'reverse', 'conflicting evidence yields a validated revision proposal');
$el = executeTool('world_evidence_list', ['id' => $ap['id']]);
ok(count($el['current_conflicts']) === 1 && $el['adapters'][0]['status'] === 'not_connected', 'conflict listed; external adapters declared not connected');
rejects(fn() => executeTool('world_evidence_add', ['id' => $ap['id'], 'revision' => $ev['revision'], 'evidence' => ['source' => 's', 'description' => 'd', 'reliability' => 'rumour']]), 'unknown reliability rejected', 'reliability');

// ---- explanation, counterfactual isolation, futures, report
$exp = executeTool('world_explain_event', ['id' => $hid, 'turn' => 2]);
$sum = 0; foreach ($exp['variables'] as $v) { $c2 = array_sum(array_column($v['causes'], 'amount')); if ($v['to'] > 0 && $v['to'] < 200) $sum += abs($c2 - $v['delta']); }
ok($exp['variables'] && $sum < .05, 'explained causes add up to each recorded change');
$before = gwLoad($hid)['values'];
$cf = executeTool('world_counterfactual', ['id' => $hid, 'revision' => gwLoad($hid)['revision'], 'remove' => ['kind' => 'action', 'actor' => 0, 'turn' => 2]]);
ok($cf['branch'] !== $hid && gwLoad($hid)['values'] == $before && gwLoad($cf['branch'])['turn'] === gwLoad($hid)['turn'], 'counterfactual on its own branch, replayed to the same period, original unchanged');
ok(gwLoad($cf['branch'], 2)['record']['actions'][0]['name'] === 'Wait', 'the removed action did not happen in the counterfactual');
$base = gwLoad($ap['id']);
rejects(fn() => executeTool('world_futures', ['id' => $ap['id'], 'revision' => $base['revision'], 'periods' => 3, 'futures' => [['label' => 'Faster', 'condition' => 'x', 'changes' => ['trends' => [[0, -50, 6, 'linear']]]]]]), 'futures cannot change the primary driver', 'primary driver');
$fu = executeTool('world_futures', ['id' => $ap['id'], 'revision' => $base['revision'], 'periods' => 4, 'futures' => [
    ['label' => 'Clients capture savings', 'condition' => 'Price pressure', 'changes' => ['weights' => [[1, .1]]]],
    ['label' => 'Demand boom', 'condition' => 'Elastic demand', 'changes' => ['events' => [['Platform launch', 3, 20, 1]]]]]]);
ok(count($fu['branches']) === 3 && $fu['comparison']['labels'][0] === 'reference' && isset($fu['comparison']['divergent']) && !preg_match('/"probabilit[a-z]*"\s*:/', json_encode($fu)), 'reference plus two structural futures built and compared without probabilities');
ok(gwLoad($ap['id'])['revision'] === $base['revision'], 'futures leave the source branch unchanged');
$rep = executeTool('world_export_report', ['id' => $ap['id']]);
ok(str_contains($rep['markdown'], '## What happened') && str_contains($rep['markdown'], 'not a forecast') && $rep['diagnostics']['calls_used'] === 3, 'report has the required sections, disclaimer and call count');

// ---- creation with a contract repairs an instantaneous reading of a gradual change
$queue = [['title' => 'Studios', 'unit' => 'month', 'context' => 'c', 'driver' => 0,
    'nodes' => [['Production cost', 10], ['Margin', 100], ['Jobs', 100], ['Demand', 100], ['Prices', 100]],
    'edges' => [[0, 1, -.4, 1], [0, 4, .5, 1], [4, 3, -.4, 1], [3, 2, .3, 2], [1, 2, .2, 1]],
    'actors' => [$model['actors'][0], $model['actors'][1], array_replace($model['actors'][1], ['name' => 'Clients'])], 'relations' => []]];
$cr = executeTool('world_hybrid_create', ['prompt' => 'Software production costs fall by 90% over three years.', 'lang' => 'en', 'mode' => 'economical', 'contract' => $contract]);
ok($cr['values'][0] == 100 && $cr['trends'][0][1] == -90 && $cr['trends'][0][2] === 36 && str_contains(end($cr['changes'])['note'], 'Contract repair'), 'model shock at time zero repaired to a gradual three-year trend');
ok($cr['hybrid']['used'] === 1 && $cr['contract']['driver']['node'] === 0, 'creation used one call and bound the driver');
$queue = ['{"title":"broken"'];
rejects(fn() => executeTool('world_hybrid_create', ['prompt' => 'q', 'lang' => 'en', 'mode' => 'economical', 'contract' => $contract]), 'malformed creation reply saves nothing', 'creation failed');
rejects(fn() => executeTool('world_hybrid_create', ['prompt' => 'q', 'lang' => 'en', 'mode' => 'economical', 'contract' => array_replace($contract, ['confirmed' => false])]), 'unconfirmed contract cannot be built', 'Confirm');

// ---- guests cannot spend the administrator's provider unless enabled; nothing is counted as a call
$saved = $hwProvider; $hwProvider = null;
$db->exec('CREATE TABLE IF NOT EXISTS prefs(k TEXT PRIMARY KEY, v TEXT)'); $db->exec('CREATE TABLE IF NOT EXISTS limits(k TEXT PRIMARY KEY, n INTEGER, t INTEGER)');
$gw = executeTool('world_import', ['model' => $calm, 'lang' => 'en', 'prompt' => 'guest world']);
$owner = 'guest-1';
$gw = executeTool('world_import', ['model' => $calm, 'lang' => 'en', 'prompt' => 'guest world']);
$gs = executeTool('world_hybrid_setup', ['id' => $gw['id'], 'revision' => 1, 'mode' => 'deep', 'commit' => true]);
$g1 = executeTool('world_hybrid_step', ['id' => $gs['id'], 'revision' => $gs['revision'], 'force_review' => true]);
ok(end($g1['hybrid']['log'])['status'] === 'blocked' && $g1['hybrid']['used'] === 0, 'guest without AI permission: call blocked, budget untouched, period still ran');
$owner = 'local'; $hwProvider = $saved;

// ---- ownership isolation
$owner = 'someone-else';
rejects(fn() => executeTool('world_export_report', ['id' => $hid]), 'another owner cannot read the world', 'not found');
$owner = 'local';
echo "Hybrid checks OK\n";
