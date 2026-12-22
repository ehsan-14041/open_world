<?php
// Qualitative + quantitative world state. Built from the model's build reply, then changed only by the event engine.
declare(strict_types=1);
require_once __DIR__ . '/scenario_contract.php';

const AF_LEVELS = ['none', 'low', 'moderate', 'high', 'very_high'];
const AF_MAX_ENTITIES = 14;
const AF_MAX_RELATIONSHIPS = 20;
const AF_MAX_VARIABLES = 14;
const AF_MEMORY = 6;

function afIdOk($id): bool { return is_string($id) && preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,23}$/', $id) === 1; }

// Returns [world, problems]. The world is only usable when problems is empty.
function afWorldFromBuild(array $build, array $scenario): array {
    [$c, $p] = afContractNormalise($build['contract'] ?? null, $scenario);
    if ($c === null) return [null, $p];
    $p = array_merge($p, afContractCheck($c, $scenario));
    $w = ['scenario' => $scenario['key'], 'question' => $scenario['question'], 'contract' => $c, 'contract_hash' => null, 't' => 0,
        'horizon' => is_int($c['horizon_months']) ? $c['horizon_months'] : 0, 'variables' => [], 'entities' => [], 'relationships' => [],
        'assumptions' => [], 'evidence' => [], 'events' => [], 'rejected' => [], 'queue' => [], 'clock' => [], 'windows' => [],
        'notes' => [], 'structural' => [], 'warnings' => []];
    $seen = [];
    $claim = function ($id, $what) use (&$seen, &$p) {
        if (!afIdOk($id)) { $p[] = "$what id " . json_encode($id) . ' must match [A-Za-z][A-Za-z0-9_-]{0,23}'; return false; }
        if (isset($seen[$id])) { $p[] = "duplicate id $id"; return false; }
        $seen[$id] = true; return true;
    };
    foreach ($c['drivers'] as $d) $claim($d['id'], 'driver');

    $vars = $build['variables'] ?? [];
    if (!is_array($vars) || !array_is_list($vars) || !$vars) $p[] = 'variables must be a non-empty list';
    foreach (array_slice(is_array($vars) ? $vars : [], 0, AF_MAX_VARIABLES) as $v) {
        $id = $v['id'] ?? null;
        if (!$claim($id, 'variable')) continue;
        $repr = $v['representation'] ?? null; $class = $v['class'] ?? null;
        $x = ['id' => $id, 'name' => afStr($v['name'] ?? '', 100), 'definition' => afStr($v['definition'] ?? '', 240), 'class' => $class, 'representation' => $repr,
            'unit' => afStr($v['unit'] ?? '', 60), 'scale' => null, 'min' => null, 'driver' => null, 'external' => null, 'endogenous' => 0.0, 'value' => $v['initial'] ?? null,
            'source' => afStr($v['source'] ?? '', 120), 'observed' => afStr($v['observed'] ?? '', 40), 'status' => $v['status'] ?? null,
            'uncertainty' => $v['uncertainty'] ?? null, 'history' => []];
        if ($x['name'] === '' || $x['definition'] === '') $p[] = "variable $id: name and definition are required";
        if (!in_array($class, ['exogenous', 'endogenous', 'mixed'], true)) $p[] = "variable $id: class must be exogenous|endogenous|mixed";
        if (!in_array($x['status'], ['observed', 'inferred', 'hypothetical'], true)) $p[] = "variable $id: status must be observed|inferred|hypothetical";
        if (!in_array($x['uncertainty'], ['low', 'medium', 'high'], true)) $p[] = "variable $id: uncertainty must be low|medium|high";
        if ($repr === 'quantity') {
            if (!is_int($x['value']) && !is_float($x['value'])) $p[] = "variable $id: a quantity needs a numeric initial value";
            if ($x['unit'] === '') $p[] = "variable $id: a quantity needs a unit";
            $x['min'] = ($v['non_negative'] ?? true) === false ? null : 0.0;
        } elseif ($repr === 'ordinal') {
            $scale = afList($v['scale'] ?? [], 7, 40);
            if (count($scale) < 2) $p[] = "variable $id: an ordinal needs a scale of 2-7 categories";
            elseif (!in_array($x['value'], $scale, true)) $p[] = "variable $id: initial value must be one of its scale";
            $x['scale'] = $scale;
        } elseif ($repr === 'descriptive') {
            $x['value'] = afStr($x['value'], 240);
            if ($x['value'] === '') $p[] = "variable $id: a descriptive variable needs an initial description";
        } else $p[] = "variable $id: representation must be quantity|ordinal|descriptive";
        $w['variables'][$id] = $x;
    }
    // Drivers bind to exogenous or mixed quantity variables; the external component follows the contract only.
    foreach ($c['drivers'] as $d) {
        $v = $w['variables'][$d['variable']] ?? null;
        if (!$v) { $p[] = "driver {$d['id']}: variable {$d['variable']} does not exist"; continue; }
        if ($v['representation'] !== 'quantity' || !in_array($v['class'], ['exogenous', 'mixed'], true)) { $p[] = "driver {$d['id']}: variable {$d['variable']} must be an exogenous or mixed quantity"; continue; }
        if ((float)$v['value'] !== 100.0) $p[] = "driver {$d['id']}: variable {$d['variable']} must start at 100 (index)";
        $w['variables'][$d['variable']]['driver'] = $d['id'];
    }
    foreach ($w['variables'] as $id => $v) {
        if ($v['class'] === 'mixed' && $v['driver'] === null) $p[] = "variable $id: a mixed variable must be bound to a driver (its external component)";
        if ($v['class'] === 'exogenous' && $v['driver'] === null && $c['drivers'] === [] && $v['representation'] === 'quantity') $w['warnings'][] = "variable $id is held fixed as exogenous";
    }

    $actors = $build['actors'] ?? [];
    if (!is_array($actors) || !array_is_list($actors) || count($actors) < 2) $p[] = 'actors must be a list of 2-7 actors';
    foreach (array_slice(is_array($actors) ? $actors : [], 0, 7) as $a) {
        $id = $a['id'] ?? null;
        if (!$claim($id, 'actor')) continue;
        [$e, $ep] = afEntity($a, 'initial');
        $p = array_merge($p, array_map(fn($x) => "actor $id: $x", $ep));
        $w['entities'][$id] = $e;
    }
    foreach (array_slice(is_array($build['assumptions'] ?? null) ? $build['assumptions'] : [], 0, 10) as $x) {
        $id = $x['id'] ?? null;
        if (!$claim($id, 'assumption')) continue;
        $st = $x['status'] ?? null;
        if (!in_array($st, ['explicit', 'inferred', 'hypothetical'], true)) $p[] = "assumption $id: status must be explicit|inferred|hypothetical";
        $w['assumptions'][$id] = ['id' => $id, 'text' => afStr($x['text'] ?? '', 240), 'status' => $st, 'origin' => 'build'];
    }
    foreach (array_slice(is_array($build['evidence'] ?? null) ? $build['evidence'] : [], 0, 8) as $x) {
        $id = $x['id'] ?? null;
        if (!$claim($id, 'evidence')) continue;
        $k = $x['kind'] ?? null;
        if (!in_array($k, ['question', 'general_knowledge', 'assumption'], true)) $p[] = "evidence $id: kind must be question|general_knowledge|assumption";
        $w['evidence'][$id] = ['id' => $id, 'text' => afStr($x['text'] ?? '', 240), 'kind' => $k, 'as_of' => afStr($x['as_of'] ?? '', 40)];
    }
    foreach (array_slice(is_array($build['relationships'] ?? null) ? $build['relationships'] : [], 0, AF_MAX_RELATIONSHIPS) as $r) {
        $id = $r['id'] ?? null;
        if (!$claim($id, 'relationship')) continue;
        foreach (['from', 'to'] as $k) if (!isset($w['entities'][$r[$k] ?? '']) && !isset($w['variables'][$r[$k] ?? ''])) $p[] = "relationship $id: $k must name an actor or variable";
        $w['relationships'][$id] = ['id' => $id, 'from' => $r['from'] ?? '', 'to' => $r['to'] ?? '', 'type' => afStr($r['type'] ?? '', 40), 'description' => afStr($r['description'] ?? '', 200), 'origin' => 'initial', 'status' => 'active'];
    }
    if ($p) return [null, array_values(array_unique($p))];
    // Initial exogenous values follow the contract at t=0; record history; freeze the contract.
    afSyncExternal($w);
    foreach ($w['variables'] as $id => $v) $w['variables'][$id]['history'][] = [0, $w['variables'][$id]['value'], 'initial'];
    $w['contract_hash'] = afContractHash($w['contract']);
    $w['clock'][] = [0, 'start'];
    return [$w, []];
}

// Normalise an actor or emerging entity. Returns [entity, problems].
function afEntity(array $a, string $origin): array {
    $p = [];
    $e = ['id' => $a['id'], 'kind' => afStr($a['kind'] ?? 'actor', 40), 'name' => afStr($a['name'] ?? '', 100), 'status' => 'active', 'origin' => $origin,
        'objectives' => afList($a['objectives'] ?? [], 4, 160), 'incentives' => afList($a['incentives'] ?? [], 4, 160), 'constraints' => afList($a['constraints'] ?? [], 4, 160),
        'beliefs' => afList($a['beliefs'] ?? [], 4, 160), 'information' => afList($a['information'] ?? [], 4, 160), 'commitments' => afList($a['commitments'] ?? [], 4, 160),
        'risk_tolerance' => $a['risk_tolerance'] ?? 'medium', 'strategy' => afStr($a['strategy'] ?? '', 200), 'adaptation' => $a['adaptation'] ?? 'medium',
        'resources' => [], 'reserved' => [], 'memory' => []];
    if ($e['name'] === '') $p[] = 'name is required';
    if (!in_array($e['risk_tolerance'], ['low', 'medium', 'high'], true)) $p[] = 'risk_tolerance must be low|medium|high';
    if (!in_array($e['adaptation'], ['low', 'medium', 'high'], true)) $p[] = 'adaptation must be low|medium|high';
    foreach (array_slice(is_array($a['resources'] ?? null) ? $a['resources'] : [], 0, 4) as $r) {
        $n = afStr($r['name'] ?? '', 40);
        if ($n === '') { $p[] = 'resource name missing'; continue; }
        if (($r['kind'] ?? '') === 'quantity') {
            $amt = $r['amount'] ?? null;
            if ((!is_int($amt) && !is_float($amt)) || $amt < 0) { $p[] = "resource $n: amount must be a number >= 0"; continue; }
            $e['resources'][$n] = ['kind' => 'quantity', 'amount' => (float)$amt, 'unit' => afStr($r['unit'] ?? 'units', 40)];
        } elseif (($r['kind'] ?? '') === 'level') {
            if (!in_array($r['level'] ?? null, AF_LEVELS, true)) { $p[] = "resource $n: level must be one of " . implode('|', AF_LEVELS); continue; }
            $e['resources'][$n] = ['kind' => 'level', 'level' => $r['level']];
        } else $p[] = "resource $n: kind must be quantity|level";
    }
    return [$e, $p];
}

// Exogenous and mixed variables: the external component is always recomputed from the frozen contract.
function afSyncExternal(array &$w): void {
    $drivers = array_column($w['contract']['drivers'], null, 'id');
    foreach ($w['variables'] as $id => &$v) {
        if ($v['driver'] === null) continue;
        $v['external'] = afDriverPath($drivers[$v['driver']], $w['t']);
        $v['value'] = round($v['external'] + ($v['class'] === 'mixed' ? $v['endogenous'] : 0.0), 4);
    }
}

function afAvailable(array $e, string $res): ?float {
    $r = $e['resources'][$res] ?? null;
    if (!$r || $r['kind'] !== 'quantity') return null;
    $held = 0.0;
    foreach ($e['reserved'] as $x) if ($x['resource'] === $res) $held += $x['amount'];
    return $r['amount'] - $held;
}

function afRemember(array &$w, string $entity, string $text, string $role, string $cause): void {
    if (!isset($w['entities'][$entity])) return;
    $w['entities'][$entity]['memory'][] = ['t' => $w['t'], 'role' => $role, 'event' => $cause, 'text' => afStr($text, 160)];
    $w['entities'][$entity]['memory'] = array_slice($w['entities'][$entity]['memory'], -AF_MEMORY);
}

// Compact view for prompts: current values, dossiers, structure. Nothing numeric that recommends an action.
function afView(array $w, int $recent = 8): array {
    $vars = [];
    foreach ($w['variables'] as $v) $vars[] = array_filter(['id' => $v['id'], 'name' => $v['name'], 'class' => $v['class'], 'representation' => $v['representation'],
        'value' => $v['value'], 'unit' => $v['unit'] ?: null, 'scale' => $v['scale'], 'driver' => $v['driver'], 'status' => $v['status'], 'uncertainty' => $v['uncertainty']], fn($x) => $x !== null && $x !== '');
    $ents = [];
    foreach ($w['entities'] as $e) $ents[] = ['id' => $e['id'], 'name' => $e['name'], 'kind' => $e['kind'], 'status' => $e['status'], 'origin' => $e['origin'],
        'objectives' => $e['objectives'], 'incentives' => $e['incentives'], 'constraints' => $e['constraints'], 'beliefs' => $e['beliefs'], 'information' => $e['information'],
        'commitments' => $e['commitments'], 'risk_tolerance' => $e['risk_tolerance'], 'strategy' => $e['strategy'], 'adaptation' => $e['adaptation'],
        'resources' => array_map(fn($r) => $r['kind'] === 'quantity' ? $r['amount'] . ' ' . $r['unit'] : 'level ' . $r['level'], $e['resources']),
        'reserved' => $e['reserved'], 'memory' => $e['memory']];
    $events = array_map(fn($e) => ['event_id' => $e['event_id'], 'time' => $e['proposed_time'], 'type' => $e['event_type'], 'description' => $e['description'],
        'initiating_actors' => $e['initiating_actors']], array_slice($w['events'], -$recent));
    return ['month' => $w['t'], 'horizon_months' => $w['horizon'], 'variables' => $vars, 'actors_and_entities' => $ents, 'relationships' => array_values($w['relationships']),
        'assumptions' => array_values($w['assumptions']), 'evidence' => array_values($w['evidence']), 'recent_events' => $events,
        'earlier_event_ids' => array_column(array_slice($w['events'], 0, max(0, count($w['events']) - $recent)), 'event_id'),
        'scheduled_effects' => array_map(fn($q) => ['month' => $q['t'], 'cause' => $q['cause'], 'effect' => $q['effect']], array_slice($w['queue'], 0, 10)),
        'recently_rejected' => array_map(fn($r) => ['event_id' => $r['event_id'], 'why' => array_slice($r['conflicts'], 0, 3)], array_slice($w['rejected'], -4))];
}
