<?php
// Event queue and event-driven clock. The model never writes state; only afApply does, after validation.
declare(strict_types=1);
require_once __DIR__ . '/validator.php';

const AF_WINDOWS = 3;
const AF_MAX_EVENTS_PER_WINDOW = 4;

// Review windows: ends placed at driver milestones when a driver exists, otherwise at thirds of the horizon.
function afWindows(array $w): array {
    $H = $w['horizon'];
    $ends = [];
    $gradual = array_values(array_filter($w['contract']['drivers'], fn($d) => $d['duration_months'] > 0));
    if ($gradual) {
        $d = $gradual[0];
        $m = afMilestones($d);                         // 25/50/75/100%
        $ends = [$m[1] ?? (int)round($H / 3), $m[3] ?? (int)round(2 * $H / 3), $H];
    } else $ends = [(int)round($H / 3), (int)round(2 * $H / 3), $H];
    $out = []; $lo = 0;
    foreach ($ends as $e) {
        $e = min($H, max($e, $lo + 1));
        if ($out && $e <= $out[count($out) - 1][1]) continue;
        $out[] = [$lo, $e]; $lo = $e;
    }
    if ($out[count($out) - 1][1] < $H) $out[] = [$lo, $H];
    return array_slice($out, 0, AF_WINDOWS);
}

// Move the clock to month $t, applying every scheduled effect that falls due on the way, in time order.
function afAdvanceTo(array &$w, int $t, string $reason): void {
    if ($t < $w['t']) throw new LogicException("clock would run backwards from {$w['t']} to $t");
    usort($w['queue'], fn($a, $b) => [$a['t'], $a['seq']] <=> [$b['t'], $b['seq']]);
    while ($w['queue'] && $w['queue'][0]['t'] <= $t) {
        $q = array_shift($w['queue']);
        afTick($w, $q['t'], 'scheduled_effect ' . $q['cause']);
        afEffect($w, $q['effect'], $q['cause'], true);
    }
    // Driver milestones between now and t are clock stops too, so the external path is recorded where it bends.
    foreach ($w['contract']['drivers'] as $d) foreach (afMilestones($d) as $m) if ($m > $w['t'] && $m < $t) afTick($w, $m, "milestone {$d['id']}");
    afTick($w, $t, $reason);
}

function afTick(array &$w, int $t, string $reason): void {
    if ($t < $w['t']) throw new LogicException("clock would run backwards from {$w['t']} to $t");
    $w['t'] = $t;
    afSyncExternal($w);
    $last = $w['clock'][count($w['clock']) - 1] ?? null;
    if (!$last || $last[0] !== $t || $last[1] !== $reason) $w['clock'][] = [$t, $reason];
    foreach ($w['variables'] as $id => $v) if ($v['driver'] !== null) {
        $h = $v['history'][count($v['history']) - 1] ?? null;
        if (!$h || $h[0] !== $t) $w['variables'][$id]['history'][] = [$t, $v['value'], 'contract path'];
    }
}

// Apply one validated event at its proposed time.
function afApply(array &$w, array $verdict, int $window): void {
    $e = $verdict['event'];
    afAdvanceTo($w, $e['proposed_time'], 'event ' . $e['event_id']);
    foreach ($e['new_entities'] as $n) {
        $nid = $n['id'];
        if ($n['kind'] === 'relationship') {
            $w['relationships'][$nid] = ['id' => $nid, 'from' => $n['from'], 'to' => $n['to'], 'type' => afStr($n['type'] ?? 'new', 40), 'description' => afStr($n['description'] ?? '', 200), 'origin' => $e['event_id'], 'status' => 'active'];
        } else {
            [$ent] = afEntity(['id' => $nid, 'name' => $n['name'] ?? $nid, 'kind' => $n['kind'], 'objectives' => $n['objectives'] ?? [], 'strategy' => $n['description'] ?? ''], $e['event_id']);
            $w['entities'][$nid] = $ent;
        }
        $w['structural'][] = ['t' => $e['proposed_time'], 'event' => $e['event_id'], 'entity' => $nid, 'kind' => $n['kind'], 'name' => afStr($n['name'] ?? $nid, 100),
            'what_changed' => afStr($n['description'] ?? '', 240), 'why_possible' => $e['mechanism'], 'contributors' => array_values(array_unique(array_merge(afIds($n['enabled_by'] ?? []), $e['caused_by']))),
            'assumptions_affected' => afIds($n['affects_assumptions'] ?? []), 'new_consequences' => array_map(fn($x) => is_string($x) ? $x : json_encode($x), $e['indirect_effects']),
            'evidence_needed' => afStr($n['evidence_needed'] ?? '', 200) ?: ($e['observable_indicators'][0] ?? ''), 'classification' => $verdict['emergence'][$nid] ?? 'plausible'];
    }
    foreach ($e['resource_requirements'] as $r) {
        $res = &$w['entities'][$r['actor']]['resources'][$r['resource']];
        if ($res['kind'] === 'quantity') {
            if (($r['type'] ?? 'spend') === 'commit') $w['entities'][$r['actor']]['reserved'][] = ['resource' => $r['resource'], 'amount' => (float)$r['amount'], 'until' => $r['until_month'], 'event' => $e['event_id']];
            else $res['amount'] = round($res['amount'] - $r['amount'], 4);
        }
        unset($res);
    }
    $seq = count($w['events']) * 100;
    foreach ([['direct_effects', false], ['indirect_effects', true]] as [$key, $indirect]) foreach ($e[$key] as $fx) {
        if (is_string($fx)) { $w['notes'][] = ['t' => $e['proposed_time'], 'event' => $e['event_id'], 'text' => afStr($fx, 240)]; continue; }
        $delay = is_int($fx['delay_months'] ?? null) ? $fx['delay_months'] : 0;
        if ($delay === 0) { afEffect($w, $fx, $e['event_id'], false); continue; }
        $due = $e['proposed_time'] + $delay;
        if ($due > $w['horizon']) { $w['notes'][] = ['t' => $e['proposed_time'], 'event' => $e['event_id'], 'text' => 'after horizon: ' . json_encode($fx)]; continue; }
        $w['queue'][] = ['t' => $due, 'seq' => $seq++, 'cause' => $e['event_id'], 'effect' => $fx];
    }
    foreach ($e['initiating_actors'] as $a) afRemember($w, $a, $e['description'], 'initiated', $e['event_id']);
    foreach ($e['affected_actors'] as $a) if (!in_array($a, $e['initiating_actors'], true)) afRemember($w, $a, $e['description'], 'affected', $e['event_id']);
    $w['events'][] = $e + ['window' => $window, 'validation' => $verdict['status'], 'warnings' => $verdict['warnings']];
    afInvariants($w);
}

// Apply one state change. Effects that became invalid by the time they fall due are dropped and recorded, never forced.
function afEffect(array &$w, array $fx, string $cause, bool $scheduled): void {
    $target = $fx['target'];
    if (isset($w['variables'][$target])) {
        $v = &$w['variables'][$target];
        if ($v['representation'] === 'quantity') {
            $new = ($v['class'] === 'mixed' ? $v['external'] + $v['endogenous'] : (float)$v['value']) + $fx['change'];
            if ($v['min'] !== null && $new < $v['min'] - 1e-9) { $w['notes'][] = ['t' => $w['t'], 'event' => $cause, 'text' => "dropped: $target would go below its minimum"]; unset($v); return; }
            if ($v['class'] === 'mixed') { $v['endogenous'] += $fx['change']; $v['value'] = round($v['external'] + $v['endogenous'], 4); }
            else $v['value'] = round((float)$v['value'] + $fx['change'], 4);
        } elseif ($v['representation'] === 'ordinal') $v['value'] = $fx['to'];
        else $v['value'] = afStr($fx['text'], 240);
        $v['history'][] = [$w['t'], $v['value'], $cause . ($scheduled ? ' (delayed)' : '')];
        unset($v);
        return;
    }
    if (isset($w['entities'][$target])) {
        $en = &$w['entities'][$target];
        if (isset($fx['status'])) $en['status'] = $fx['status'];
        elseif (isset($fx['strategy'])) $en['strategy'] = afStr($fx['strategy'], 200);
        elseif (isset($fx['resource']) && isset($en['resources'][$fx['resource']])) {
            $r = &$en['resources'][$fx['resource']];
            if ($r['kind'] === 'quantity') {
                if ($r['amount'] + $fx['change'] < -1e-9) $w['notes'][] = ['t' => $w['t'], 'event' => $cause, 'text' => "dropped: $target/{$fx['resource']} would go negative"];
                else $r['amount'] = round($r['amount'] + $fx['change'], 4);
            } else $r['level'] = $fx['to'];
            unset($r);
        }
        unset($en);
        return;
    }
    $w['notes'][] = ['t' => $w['t'], 'event' => $cause, 'text' => "dropped: target $target no longer exists"];
}

// Release commitments whose term has ended: the reserved amount is spent at that point.
function afSettleCommitments(array &$w): void {
    foreach ($w['entities'] as $id => &$e) {
        $keep = [];
        foreach ($e['reserved'] as $r) {
            if ($r['until'] <= $w['t'] && isset($e['resources'][$r['resource']])) $e['resources'][$r['resource']]['amount'] = round($e['resources'][$r['resource']]['amount'] - $r['amount'], 4);
            else $keep[] = $r;
        }
        $e['reserved'] = $keep;
    }
    unset($e);
}

// Hard invariants checked after every event. A failure here is a bug in the engine, so it throws.
function afInvariants(array $w): void {
    if (afContractHash($w['contract']) !== $w['contract_hash']) throw new LogicException('scenario contract changed during the run');
    $drivers = array_column($w['contract']['drivers'], null, 'id');
    foreach ($w['variables'] as $id => $v) if ($v['driver'] !== null) {
        $path = afDriverPath($drivers[$v['driver']], $w['t']);
        if (abs($v['external'] - $path) > 1e-6) throw new LogicException("external component of $id left the contracted path");
        if ($v['class'] === 'exogenous' && abs($v['value'] - $path) > 1e-6) throw new LogicException("exogenous $id left the contracted path");
    }
    $prev = -1;
    foreach ($w['clock'] as [$t]) { if ($t < $prev) throw new LogicException('clock ran backwards'); $prev = $t; }
    foreach ($w['entities'] as $e) foreach ($e['resources'] as $n => $r) if ($r['kind'] === 'quantity' && $r['amount'] < -1e-6) throw new LogicException("negative resource {$e['id']}/$n");
}

// Validate a window's proposals in time order against the evolving state, applying the valid ones.
// Returns the failed verdicts (NEEDS_REVISION or REJECTED) for one bounded correction attempt.
function afProcess(array &$w, array $proposals, array $window, int $wi, string $round): array {
    $proposals = array_slice(array_values(array_filter($proposals, 'is_array')), 0, AF_MAX_EVENTS_PER_WINDOW);
    usort($proposals, fn($a, $b) => (is_int($a['proposed_time'] ?? null) ? $a['proposed_time'] : PHP_INT_MAX) <=> (is_int($b['proposed_time'] ?? null) ? $b['proposed_time'] : PHP_INT_MAX));
    $failed = [];
    foreach ($proposals as $p) {
        $v = afValidate($w, $p, $window);
        $w['validation_log'][] = ['window' => $wi, 'round' => $round, 'event_id' => $p['event_id'] ?? null, 'status' => $v['status'], 'hard' => $v['hard'], 'revise' => $v['revise'], 'warnings' => $v['warnings']];
        if (in_array($v['status'], ['VALID', 'VALID_WITH_WARNINGS'], true)) { afApply($w, $v, $wi); afSettleCommitments($w); }
        else $failed[] = ['proposal' => $p, 'verdict' => $v];
    }
    return $failed;
}
