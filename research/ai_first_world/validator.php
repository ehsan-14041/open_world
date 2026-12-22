<?php
// Deterministic validation of one proposed event against the current world. Never edits the world.
declare(strict_types=1);
require_once __DIR__ . '/world_state.php';

const AF_EVENT_TYPES = ['strategic_decision', 'market_entry', 'market_exit', 'business_model_change', 'new_profession', 'demand_shift',
    'market_response', 'institutional_reaction', 'technology_adoption', 'new_constraint', 'consolidation', 'cross_industry',
    'delayed_consequence', 'cooperation', 'external_change'];
const AF_ENTITY_KINDS = ['actor', 'institution', 'profession', 'segment', 'channel', 'market', 'relationship'];
const AF_PRIVATE_WORDS = '/\b(secret(ly)?|confidential|insider|privately agreed|undisclosed|leaked)\b/i';

// Returns ['status', 'hard' => [...], 'revise' => [...], 'warnings' => [...], 'event' => normalised|null, 'class' => [...]].
function afValidate(array $w, $ev, array $window): array {
    $hard = []; $revise = []; $warn = [];
    if (!is_array($ev)) return afVerdict(['proposal is not an object'], [], [], null);
    $id = $ev['event_id'] ?? null;
    if (!afIdOk($id)) return afVerdict(['event_id missing or invalid (use letters, digits, _ or -, start with a letter)'], [], [], null);
    $e = ['event_id' => $id, 'event_type' => $ev['event_type'] ?? null, 'proposed_time' => $ev['proposed_time'] ?? null, 'time_range' => $ev['time_range'] ?? null,
        'description' => afStr($ev['description'] ?? '', 400), 'initiating_actors' => afIds($ev['initiating_actors'] ?? []), 'affected_actors' => afIds($ev['affected_actors'] ?? []),
        'preconditions' => afList($ev['preconditions'] ?? [], 6, 200), 'caused_by' => afIds($ev['caused_by'] ?? []), 'mechanism' => afStr($ev['mechanism'] ?? '', 400),
        'direct_effects' => is_array($ev['direct_effects'] ?? null) ? array_slice($ev['direct_effects'], 0, 6) : [],
        'indirect_effects' => is_array($ev['indirect_effects'] ?? null) ? array_slice($ev['indirect_effects'], 0, 6) : [],
        'resource_requirements' => is_array($ev['resource_requirements'] ?? null) ? array_slice($ev['resource_requirements'], 0, 4) : [],
        'new_entities' => is_array($ev['new_entities'] ?? null) ? array_slice($ev['new_entities'], 0, 3) : [],
        'supporting_evidence' => afIds($ev['supporting_evidence'] ?? []), 'assumptions' => afList($ev['assumptions'] ?? [], 6, 200),
        'counterforces' => afList($ev['counterforces'] ?? [], 6, 200), 'observable_indicators' => afList($ev['observable_indicators'] ?? [], 6, 200),
        'invalidation_conditions' => afList($ev['invalidation_conditions'] ?? [], 6, 200), 'uncertainty' => $ev['uncertainty'] ?? null];

    // ---- schema
    if ($e['description'] === '' || $e['mechanism'] === '') $revise[] = 'description and mechanism are required';
    if (!in_array($e['event_type'], AF_EVENT_TYPES, true)) $revise[] = 'event_type must be one of ' . implode('|', AF_EVENT_TYPES);
    if (!in_array($e['uncertainty'], ['low', 'medium', 'high'], true)) $revise[] = 'uncertainty must be low|medium|high';
    if (!$e['initiating_actors']) $revise[] = 'initiating_actors must name at least one actor or entity';

    // ---- contract: stable questions exclude external change; drivers are never created by events
    if ($e['event_type'] === 'external_change' && $w['contract']['drivers'] === [])
        $hard[] = 'the question excludes external change; an external_change event contradicts the scenario contract';
    if ($e['event_type'] === 'external_change' && $w['contract']['drivers'] !== [])
        $hard[] = 'external_change events are not allowed: the only external changes are the contracted drivers';

    // ---- time
    [$lo, $hi] = $window;
    $t = $e['proposed_time'];
    if (!is_int($t)) $revise[] = 'proposed_time must be an integer month';
    elseif ($t < $w['t']) $hard[] = "proposed_time $t is before the current month {$w['t']} (time cannot run backwards)";
    elseif ($t < $lo || $t > $hi) $revise[] = "proposed_time $t is outside this review window [$lo, $hi]";
    $tr = $e['time_range'];
    if (!is_array($tr) || count($tr) !== 2 || !is_int($tr[0]) || !is_int($tr[1]) || $tr[0] > $tr[1]) $revise[] = 'time_range must be [earliest, latest] integer months';
    elseif (is_int($t) && ($t < $tr[0] || $t > $tr[1])) $revise[] = 'proposed_time must lie inside time_range';

    // ---- duplicates
    $known = array_column($w['events'], null, 'event_id');
    if (isset($known[$id])) $hard[] = "event_id $id already exists";
    foreach ($w['events'] as $old) {
        similar_text(mb_strtolower($old['description']), mb_strtolower($e['description']), $pct);
        if ($pct >= 85 && $old['event_type'] === $e['event_type']) { $hard[] = "duplicates earlier event {$old['event_id']}"; break; }
    }

    // ---- new entities (validated first so the same event may reference them)
    $newIds = [];
    $entities = $w['entities'];
    $classes = [];
    foreach ($e['new_entities'] as $k => $n) {
        $nid = $n['id'] ?? null;
        if (!afIdOk($nid) || isset($w['entities'][$nid]) || isset($w['variables'][$nid]) || isset($w['relationships'][$nid])) { $revise[] = 'new entity ' . json_encode($nid) . ': id missing, invalid or already used'; continue; }
        $kind = $n['kind'] ?? null;
        if (!in_array($kind, AF_ENTITY_KINDS, true)) { $revise[] = "new entity $nid: kind must be " . implode('|', AF_ENTITY_KINDS); continue; }
        $enabled = afIds($n['enabled_by'] ?? []);
        $emergence = $n['emergence'] ?? null;
        if (!in_array($emergence, ['plausible', 'weak_speculation'], true)) $revise[] = "new entity $nid: emergence must be plausible|weak_speculation";
        $class = !$enabled && !$e['caused_by'] ? 'unsupported_invention' : ($emergence === 'weak_speculation' ? 'weak_speculation' : 'plausible');
        if ($class === 'unsupported_invention') $revise[] = "new entity $nid: no enabling development (enabled_by and caused_by are empty)";
        if ($class === 'weak_speculation') $warn[] = "new entity $nid is weak speculation";
        foreach ($enabled as $x) if (!isset($known[$x]) && !afIsDriver($w, $x)) $revise[] = "new entity $nid: enabled_by $x is not an earlier event or driver";
        if ($kind === 'relationship') {
            foreach (['from', 'to'] as $f) { $r = $n[$f] ?? ''; if (!isset($w['entities'][$r]) && !isset($w['variables'][$r]) && !in_array($r, $newIds, true)) $revise[] = "new relationship $nid: $f must name an existing actor, entity or variable"; }
            if (count(array_filter($w['relationships'], fn($r) => $r['status'] === 'active')) >= AF_MAX_RELATIONSHIPS) $revise[] = 'relationship limit reached (' . AF_MAX_RELATIONSHIPS . ')';
        } else {
            if (count(array_filter($entities, fn($x) => $x['status'] === 'active')) >= AF_MAX_ENTITIES) $revise[] = 'active entity limit reached (' . AF_MAX_ENTITIES . ')';
            if (afStr($n['name'] ?? '', 100) === '') $revise[] = "new entity $nid: name is required";
            $entities[$nid] = ['status' => 'active', 'resources' => [], 'reserved' => []];
        }
        $newIds[] = $nid;
        $classes[$nid] = $class;
    }

    // ---- references
    foreach (array_merge($e['initiating_actors'], $e['affected_actors']) as $a) {
        if (!isset($entities[$a])) $revise[] = "actor $a does not exist";
        elseif ($entities[$a]['status'] !== 'active' && in_array($a, $e['initiating_actors'], true)) $revise[] = "actor $a has exited and cannot act";
    }
    foreach ($e['caused_by'] as $c) {
        if (afIsDriver($w, $c)) continue;
        if (!isset($known[$c])) { $revise[] = "caused_by $c is not an earlier event or driver"; continue; }
        if (is_int($t) && $known[$c]['proposed_time'] > $t) $hard[] = "caused_by $c happens at month {$known[$c]['proposed_time']}, after this event (cause after effect)";
    }
    foreach ($e['supporting_evidence'] as $s) if (!isset($w['evidence'][$s]) && !isset($w['assumptions'][$s]) && !isset($known[$s]))
        $revise[] = "supporting_evidence $s is not an evidence, assumption or earlier event id";

    // ---- resources and commitments
    $spend = [];
    foreach ($e['resource_requirements'] as $r) {
        $a = $r['actor'] ?? ''; $n = $r['resource'] ?? '';
        if (!isset($entities[$a])) { $revise[] = "resource requirement: actor $a does not exist"; continue; }
        $res = $entities[$a]['resources'][$n] ?? null;
        if (!$res) { $revise[] = "resource requirement: actor $a has no resource \"$n\""; continue; }
        if ($res['kind'] === 'level') {
            $min = $r['min_level'] ?? null;
            if (!in_array($min, AF_LEVELS, true)) { $revise[] = "resource requirement on $a/$n: min_level must be one of " . implode('|', AF_LEVELS); continue; }
            if (array_search($res['level'], AF_LEVELS, true) < array_search($min, AF_LEVELS, true)) $revise[] = "actor $a has $n at level {$res['level']}, below the required $min";
            continue;
        }
        $amt = $r['amount'] ?? null;
        if ((!is_int($amt) && !is_float($amt)) || !is_finite((float)$amt) || $amt < 0) { $revise[] = "resource requirement on $a/$n: amount must be a finite number >= 0"; continue; }
        $type = $r['type'] ?? 'spend';
        if (!in_array($type, ['spend', 'commit'], true)) { $revise[] = "resource requirement on $a/$n: type must be spend|commit"; continue; }
        if ($type === 'commit' && (!is_int($r['until_month'] ?? null) || !is_int($t) || $r['until_month'] <= $t)) { $revise[] = "commitment on $a/$n needs until_month after the event"; continue; }
        $spend["$a/$n"] = ($spend["$a/$n"] ?? 0) + $amt;
        $avail = afAvailable($entities[$a], $n);
        if ($spend["$a/$n"] > $avail + 1e-9) $revise[] = "actor $a needs $amt $n but only " . round($avail, 2) . ' is available after existing commitments';
    }

    // ---- effects (direct and structured indirect)
    $targets = [];
    foreach ([['direct_effects', false], ['indirect_effects', true]] as [$key, $indirect]) {
        foreach ($e[$key] as $k => $fx) {
            if ($indirect && is_string($fx)) continue;                // free-text indirect effects are notes, not state changes
            $err = afCheckEffect($w, $entities, $newIds, $fx, $t, $indirect);
            foreach ($err['hard'] as $x) $hard[] = "$key[$k]: $x";
            foreach ($err['revise'] as $x) $revise[] = "$key[$k]: $x";
            foreach ($err['warn'] as $x) $warn[] = "$key[$k]: $x";
            if ($err['key'] !== null) {
                if (isset($targets[$err['key']])) $hard[] = "$key[$k]: duplicate effect on {$err['key']} in the same event";
                $targets[$err['key']] = true;
            }
        }
    }
    if (!$e['direct_effects'] && !$e['new_entities'] && !array_filter($e['indirect_effects'], 'is_array')) $warn[] = 'no state change: the event is recorded as a narrative development only';

    // ---- soft warnings
    if (!$e['supporting_evidence']) $warn[] = 'no supporting evidence id; the event rests on its stated assumptions';
    if (!$e['counterforces']) $warn[] = 'no counterforces stated';
    if (!$e['observable_indicators']) $warn[] = 'no observable indicators';
    if (preg_match(AF_PRIVATE_WORDS, $e['description'] . ' ' . $e['mechanism'])) $warn[] = 'mentions private or secret information; it must be read as a hypothesis, not a fact';

    return afVerdict($hard, $revise, $warn, $e, $classes);
}

function afIsDriver(array $w, string $id): bool {
    foreach ($w['contract']['drivers'] as $d) if ($d['id'] === $id) return true;
    return false;
}

// One effect. Returns ['hard','revise','warn','key'].
function afCheckEffect(array $w, array $entities, array $newIds, $fx, $t, bool $indirect): array {
    $o = ['hard' => [], 'revise' => [], 'warn' => [], 'key' => null];
    if (!is_array($fx)) { $o['revise'][] = 'effect must be an object'; return $o; }
    $target = $fx['target'] ?? '';
    $delay = $fx['delay_months'] ?? 0;
    if (!is_int($delay) || $delay < 0) { $o['revise'][] = 'delay_months must be an integer >= 0'; $delay = 0; }
    if ($indirect && $delay === 0) $o['warn'][] = 'structured indirect effect with no delay';
    if (is_int($t) && $t + $delay > $w['horizon']) $o['warn'][] = 'takes effect after the horizon and will not be applied';
    if (isset($w['variables'][$target])) {
        $v = $w['variables'][$target];
        $o['key'] = "$target@" . (is_int($t) ? $t + $delay : '?');
        if ($v['class'] === 'exogenous') { $o['hard'][] = "$target is exogenous: only the scenario contract may change it"; return $o; }
        if ($v['representation'] === 'quantity') {
            $d = $fx['change'] ?? null;
            if ((!is_int($d) && !is_float($d)) || !is_finite((float)$d)) { $o['revise'][] = "$target is a quantity: change must be a finite number in {$v['unit']}"; return $o; }
            if (($fx['component'] ?? 'endogenous') !== 'endogenous') { $o['hard'][] = "$target: only the endogenous component may change"; return $o; }
            $now = (float)$v['value'];
            if ($v['min'] !== null && $now + $d < $v['min'] - 1e-9) $o['revise'][] = "$target would become " . round($now + $d, 2) . ', below its minimum ' . $v['min'];
            if (abs($d) > max(1.0, abs($now)) * 0.5) $o['warn'][] = "$target changes by more than half its current value";
        } elseif ($v['representation'] === 'ordinal') {
            $to = $fx['to'] ?? null;
            if (!in_array($to, $v['scale'], true)) { $o['revise'][] = "$target is ordinal: to must be one of " . implode('|', $v['scale']); return $o; }
            $jump = abs(array_search($to, $v['scale'], true) - array_search($v['value'], $v['scale'], true));
            if ($jump > 2) $o['warn'][] = "$target jumps $jump categories in one event";
        } else {
            if (afStr($fx['text'] ?? '', 240) === '') $o['revise'][] = "$target is descriptive: text is required";
        }
        return $o;
    }
    if (isset($entities[$target]) || in_array($target, $newIds, true)) {
        $o['key'] = "$target:" . (isset($fx['resource']) ? 'res:' . $fx['resource'] : (isset($fx['status']) ? 'status' : 'strategy'));
        if (isset($fx['status'])) { if (!in_array($fx['status'], ['active', 'exited'], true)) $o['revise'][] = "$target: status must be active|exited"; return $o; }
        if (isset($fx['strategy'])) { if (afStr($fx['strategy'], 200) === '') $o['revise'][] = "$target: strategy text is empty"; return $o; }
        if (isset($fx['resource'])) {
            $res = $entities[$target]['resources'][$fx['resource']] ?? null;
            if (!$res) { $o['revise'][] = "$target has no resource \"{$fx['resource']}\""; return $o; }
            if ($res['kind'] === 'quantity') {
                $d = $fx['change'] ?? null;
                if ((!is_int($d) && !is_float($d)) || !is_finite((float)$d)) { $o['revise'][] = "$target/{$fx['resource']}: change must be a finite number"; return $o; }
                if ($res['amount'] + $d < -1e-9) $o['revise'][] = "$target/{$fx['resource']} would become negative";
            } elseif (!in_array($fx['to'] ?? null, AF_LEVELS, true)) $o['revise'][] = "$target/{$fx['resource']}: to must be one of " . implode('|', AF_LEVELS);
            return $o;
        }
        $o['revise'][] = "$target: an actor effect needs status, strategy or resource";
        return $o;
    }
    if (afIsDriver($w, (string)$target)) { $o['hard'][] = "$target is an external driver: only the scenario contract may change it"; return $o; }
    $o['revise'][] = 'target ' . json_encode($target) . ' does not exist';
    return $o;
}

function afVerdict(array $hard, array $revise, array $warn, ?array $e, array $classes = []): array {
    $status = $hard ? 'REJECTED' : ($revise ? 'NEEDS_REVISION' : ($warn ? 'VALID_WITH_WARNINGS' : 'VALID'));
    return ['status' => $status, 'hard' => array_values(array_unique($hard)), 'revise' => array_values(array_unique($revise)),
        'warnings' => array_values(array_unique($warn)), 'event' => $e, 'emergence' => $classes];
}
