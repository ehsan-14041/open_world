<?php
// Scenario contract: extracted by the model, checked deterministically, then frozen (hash) for the whole run.
declare(strict_types=1);
require_once __DIR__ . '/common.php';

const AF_SHAPES = ['linear', 's_curve', 'front_loaded', 'back_loaded', 'step'];

// Normalise the model's contract. Returns [contract, problems]. Problems are exact, user-readable conflicts.
function afContractNormalise($raw, array $scenario): array {
    $p = [];
    if (!is_array($raw)) return [null, ['contract is missing or not an object']];
    $c = [
        'question' => $scenario['question'],                       // the original wording is kept verbatim, never the model's
        'restated' => afStr($raw['question_restated'] ?? '', 300),
        'industry' => afStr($raw['industry'] ?? '', 120),
        'geography' => afStr($raw['geography'] ?? '', 120),
        'initial_conditions' => afList($raw['initial_conditions'] ?? [], 6, 200),
        'drivers' => [],
        'time_unit' => 'month',
        'start_month' => 0,
        'horizon_months' => $raw['horizon_months'] ?? null,
        'assumptions' => afList($raw['assumptions'] ?? [], 8, 200),
        'exclusions' => afList($raw['exclusions'] ?? [], 6, 200),
        'variables_of_interest' => afIds($raw['variables_of_interest'] ?? []),
    ];
    if (($raw['time_unit'] ?? 'month') !== 'month') $p[] = 'time_unit must be "month"';
    if (!is_int($c['horizon_months']) || $c['horizon_months'] < 6 || $c['horizon_months'] > 120) $p[] = 'horizon_months must be an integer 6..120';
    $drivers = $raw['drivers'] ?? null;
    if (!is_array($drivers) || !array_is_list($drivers)) { $p[] = 'drivers must be a list (empty when nothing external changes)'; $drivers = []; }
    foreach (array_slice($drivers, 0, 3) as $k => $d) {
        $id = is_string($d['id'] ?? null) ? $d['id'] : 'd' . ($k + 1);
        $x = ['id' => $id, 'name' => afStr($d['name'] ?? '', 120), 'meaning' => afStr($d['meaning'] ?? '', 300), 'variable' => is_string($d['variable'] ?? null) ? $d['variable'] : '',
            'direction' => $d['direction'] ?? null, 'magnitude_pct' => $d['magnitude_pct'] ?? null, 'start_month' => $d['start_month'] ?? null,
            'duration_months' => $d['duration_months'] ?? null, 'shape' => $d['shape'] ?? null];
        if ($x['name'] === '') $p[] = "driver $id: name missing";
        if (!in_array($x['direction'], ['up', 'down'], true)) $p[] = "driver $id: direction must be up or down";
        if (!is_int($x['magnitude_pct']) && !is_float($x['magnitude_pct'])) $p[] = "driver $id: magnitude_pct must be a number";
        elseif ($x['magnitude_pct'] <= 0 || $x['magnitude_pct'] > 1000 || ($x['direction'] === 'down' && $x['magnitude_pct'] >= 100)) $p[] = "driver $id: magnitude_pct out of range";
        if (!is_int($x['start_month']) || $x['start_month'] < 0) $p[] = "driver $id: start_month must be an integer >= 0";
        if (!is_int($x['duration_months']) || $x['duration_months'] < 0) $p[] = "driver $id: duration_months must be an integer >= 0";
        if (!in_array($x['shape'], AF_SHAPES, true)) $p[] = "driver $id: shape must be one of " . implode('|', AF_SHAPES);
        elseif (($x['shape'] === 'step') !== ($x['duration_months'] === 0)) $p[] = "driver $id: shape step requires duration_months 0, and only step may have duration 0";
        $c['drivers'][] = $x;
    }
    return [$c, $p];
}

// Compare the contract with the question. The question's own numbers are checked first; the frozen reference contract
// is the experimenter's reading and catches direction, duration and shape. Returns exact conflicts (empty = OK).
function afContractCheck(array $c, array $scenario): array {
    $p = [];
    $ref = $scenario['reference_contract'];
    if (count($c['drivers']) !== count($ref['drivers']))
        $p[] = count($ref['drivers']) === 0
            ? 'the question states that nothing external changes, so drivers must be empty; found ' . count($c['drivers'])
            : 'the question states ' . count($ref['drivers']) . ' external change(s); contract has ' . count($c['drivers']);
    preg_match_all('/(\d+(?:\.\d+)?)\s?%/', $scenario['question'], $m);
    foreach ($m[1] as $pct) if (!array_filter($c['drivers'], fn($d) => (float)$d['magnitude_pct'] === (float)$pct))
        $p[] = "the question says {$pct}% but no driver has magnitude_pct $pct";
    foreach ($ref['drivers'] as $i => $r) {
        $d = $c['drivers'][$i] ?? null;
        if (!$d) continue;
        if ($d['direction'] !== $r['direction']) $p[] = "driver {$d['id']}: direction {$d['direction']} contradicts the question ({$r['direction']})";
        if ((float)$d['magnitude_pct'] !== (float)$r['magnitude_pct']) $p[] = "driver {$d['id']}: magnitude {$d['magnitude_pct']}% contradicts the question ({$r['magnitude_pct']}%)";
        if ($d['start_month'] !== $r['start_month']) $p[] = "driver {$d['id']}: start month {$d['start_month']} contradicts the question ({$r['start_month']})";
        if ($d['duration_months'] !== $r['duration_months']) $p[] = "driver {$d['id']}: duration {$d['duration_months']} months contradicts the question ({$r['duration_months']})";
        if (($r['shape'] === 'step') !== ($d['shape'] === 'step')) $p[] = "driver {$d['id']}: shape {$d['shape']} contradicts the question (" . ($r['shape'] === 'step' ? 'immediate' : 'gradual') . ')';
    }
    if (isset($ref['horizon_months']) && $c['horizon_months'] !== $ref['horizon_months']) $p[] = "horizon {$c['horizon_months']} months contradicts the question ({$ref['horizon_months']} months)";
    foreach ($c['drivers'] as $d) if (is_int($c['horizon_months']) && is_int($d['duration_months']) && $c['horizon_months'] < $d['start_month'] + $d['duration_months'])
        $p[] = "horizon {$c['horizon_months']} months ends before driver {$d['id']} completes";
    return $p;
}

function afContractHash(array $c): string {
    return hash('sha256', json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

// Fraction of the contracted change achieved at month t (0..1).
function afProgress(array $d, float $t): float {
    if ($t < $d['start_month']) return 0.0;
    if ($d['duration_months'] === 0) return 1.0;
    $x = min(1.0, ($t - $d['start_month']) / $d['duration_months']);
    return match ($d['shape']) {
        'linear' => $x,
        's_curve' => $x * $x * (3 - 2 * $x),
        'front_loaded' => 1 - (1 - $x) ** 2,
        'back_loaded' => $x * $x,
        default => 1.0,
    };
}

// The contracted external path, as an index with start value 100.
function afDriverPath(array $d, float $t): float {
    $sign = $d['direction'] === 'down' ? -1 : 1;
    return round(100 + $sign * $d['magnitude_pct'] * afProgress($d, $t), 4);
}

// Months at which a driver reaches 25/50/75/100% of its change (milestones the clock stops at).
function afMilestones(array $d): array {
    if ($d['duration_months'] === 0) return [$d['start_month']];
    $out = [];
    foreach ([0.25, 0.5, 0.75, 1.0] as $f) {
        for ($t = $d['start_month']; $t <= $d['start_month'] + $d['duration_months']; $t++) if (afProgress($d, $t) >= $f - 1e-9) { $out[] = $t; break; }
    }
    return array_values(array_unique($out));
}
