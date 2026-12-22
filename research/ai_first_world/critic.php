<?php
// Independent critique: parse, keep only issues that cite existing ids (D) or report locations (E).
declare(strict_types=1);
require_once __DIR__ . '/prompts.php';

// All ids a critic or a synthesis may cite.
function afKnownIds(array $w): array {
    $ids = [];
    foreach (['variables', 'entities', 'relationships', 'assumptions', 'evidence'] as $k) foreach ($w[$k] as $id => $_) $ids[$id] = $k;
    foreach ($w['events'] as $e) { $ids[$e['event_id']] = 'event'; foreach ($e['new_entities'] as $n) if (isset($n['id'])) $ids[$n['id']] = 'new_entity'; }
    foreach ($w['contract']['drivers'] as $d) $ids[$d['id']] = 'driver';
    foreach ($w['rejected'] as $r) if ($r['event_id']) $ids[$r['event_id']] ??= 'rejected_proposal';
    return $ids;
}

// Returns ['accepted' => issues, 'dropped' => [issue, reason], 'no_significant_issue' => bool, 'malformed' => bool].
function afCritiqueParse(?array $raw, callable $refOk): array {
    $out = ['accepted' => [], 'dropped' => [], 'no_significant_issue' => false, 'malformed' => false];
    if (!is_array($raw) || !isset($raw['issues']) || !is_array($raw['issues'])) { $out['malformed'] = true; return $out; }
    $out['no_significant_issue'] = ($raw['no_significant_issue'] ?? false) === true;
    foreach (array_slice($raw['issues'], 0, 8) as $i) {
        if (!is_array($i)) { $out['dropped'][] = [$i, 'not an object']; continue; }
        $x = ['category' => $i['category'] ?? null, 'refs' => afIds($i['refs'] ?? []), 'issue' => afStr($i['issue'] ?? '', 300), 'severity' => $i['severity'] ?? 'medium', 'revision' => afStr($i['revision'] ?? '', 300)];
        if (!in_array($x['category'], AF_CRITIC_CATEGORIES, true)) { $out['dropped'][] = [$x, 'unknown category']; continue; }
        if ($x['issue'] === '') { $out['dropped'][] = [$x, 'empty issue']; continue; }
        $good = array_values(array_filter($x['refs'], $refOk));
        if (!$good) { $out['dropped'][] = [$x, 'cites no existing id or location']; continue; }
        $x['refs'] = $good;
        $out['accepted'][] = $x;
    }
    return $out;
}

// Report locations "section[index]" for the self-review arm.
function afReportRefOk(array $report): callable {
    return function (string $ref) use ($report): bool {
        if ($ref === 'executive_answer') return true;
        if (!preg_match('/^([a-z_]+)\[(\d+)\]$/', $ref, $m)) return isset($report[$ref]);
        return isset($report[$m[1]]) && ($m[1] === 'executive_answer' || isset($report[$m[1]][(int)$m[2]]));
    };
}

// Strip basis lists before a report is shown to a critic or reviser that should see text only.
function afReportPlain(array $r): array {
    $o = ['executive_answer' => $r['executive_answer']['text']];
    foreach (array_slice(array_keys(AF_SECTIONS), 1) as $k) $o[$k] = array_column($r[$k] ?? [], 'text');
    return $o;
}
