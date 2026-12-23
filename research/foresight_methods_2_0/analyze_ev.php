<?php
// Pre-registered M5 analysis (PROTOCOL amendment 2e/2f) over the four-document evidence panels.
// Usage: php analyze_ev.php [scenario ...]   (default: every scenario with judge_ev.json)
declare(strict_types=1);
require __DIR__ . '/judge_ev.php';

$keys = array_slice($argv, 1) ?: array_map(fn($f) => basename(dirname($f)), glob(FM_DIR . '/results/*/judge_ev.json'));
$J = []; foreach ($keys as $k) $J[$k] = json_decode(file_get_contents(FM_DIR . "/results/$k/judge_ev.json"), true);
$mean = fn(array $a) => $a ? array_sum($a) / count($a) : null;
$q = fn(array $s) => array_sum($s) / count($s);
$f2 = fn($x) => $x === null ? '—' : sprintf('%+.2f', $x);
$n2 = fn($x) => $x === null ? '—' : number_format($x, 2);
$out = []; $P = function (string $s = '') use (&$out) { $out[] = $s; };

$qual = []; $rank = []; $crit = []; $gap = []; $hq = [];
foreach ($J as $k => $j) {
    if (!isset($j['panels']['sonnet_a'], $j['panels']['sonnet_b'])) { $P("- $k: Sonnet panels incomplete, skipped"); continue; }
    $a = $j['panels']['sonnet_a']; $b = $j['panels']['sonnet_b'];
    foreach (FM_EV_METHODS as $m) {
        $qual[$k][$m] = ($q($a['scores'][$m]) + $q($b['scores'][$m])) / 2;
        $rank[$k][$m] = ($a['rank'][$m] + $b['rank'][$m]) / 2;
        $gap[] = abs($q($a['scores'][$m]) - $q($b['scores'][$m]));
        foreach (FM_CRITERIA as $c => $_) $crit[$c][$k][$m] = ($a['scores'][$m][$c] + $b['scores'][$m][$c]) / 2;
        if (isset($j['panels']['haiku'])) $hq[$k][$m] = $q($j['panels']['haiku']['scores'][$m]);
    }
}
$K = array_keys($qual); $n = count($K);
$Q = []; $R = []; foreach (FM_EV_METHODS as $m) { $Q[$m] = $mean(array_column($qual, $m)); $R[$m] = $mean(array_column($rank, $m)); }
$C = fn(string $c, string $m) => $mean(array_map(fn($k) => $crit[$c][$k][$m], $K));

$P("# M5 evidence analysis (amendment 2), $n scenarios: " . implode(', ', $K));
$P();
$P('| method | quality | mean rank | factual grounding | unsupported claims | contradictions | Haiku quality | citations (mean) | invalid ids |');
$P('|---|---|---|---|---|---|---|---|---|');
foreach (FM_EV_METHODS as $m) {
    $cit = $mean(array_map(fn($k) => $J[$k]['citations'][$m]['citations'] ?? 0, $K));
    $inv = array_sum(array_map(fn($k) => $J[$k]['citations'][$m]['invalid'] ?? 0, $K));
    $P("| $m | {$n2($Q[$m])} | {$n2($R[$m])} | {$n2($C('factual_grounding', $m))} | {$n2($C('unsupported_claims', $m))} | {$n2($C('contradictions', $m))} | {$n2($mean(array_column($hq, $m)))} | {$n2($cit)} | $inv |");
}
$P();
$P('Per scenario (quality, Sonnet two-order mean):');
$P('| scenario | E0 | E0ev | E4 | E5 | E0ev−E0 grounding | E5−E4 |');
$P('|---|---|---|---|---|---|---|');
foreach ($K as $k) $P("| $k | {$n2($qual[$k]['E0'])} | {$n2($qual[$k]['E0ev'])} | {$n2($qual[$k]['E4'])} | {$n2($qual[$k]['E5'])} | {$f2($crit['factual_grounding'][$k]['E0ev'] - $crit['factual_grounding'][$k]['E0'])} | {$f2($qual[$k]['E5'] - $qual[$k]['E4'])} |");
$P();
$need = (int)ceil($n * 4 / 6);
$dGround = $C('factual_grounding', 'E0ev') - $C('factual_grounding', 'E0');
$winA = count(array_filter($K, fn($k) => $qual[$k]['E0ev'] > $qual[$k]['E0']));
$m5a = $dGround >= 0.25 && $winA >= $need;
$dB = $Q['E5'] - $Q['E4'];
$winB = count(array_filter($K, fn($k) => $rank[$k]['E5'] < $rank[$k]['E4']));
$m5b = $dB >= 0.25 && $winB >= $need;
$P('## Hypotheses');
$P("- M5a (information): E0ev−E0 factual grounding {$f2($dGround)} (need ≥ +0.25); E0ev above E0 on quality in $winA/$n (need ≥ $need) → " . ($m5a ? 'SUPPORTED' : 'NOT SUPPORTED'));
$P("- M5b (evidence beyond reasoning, equal calls): E5−E4 quality {$f2($dB)} (need ≥ +0.25); E5 ranked above E4 in $winB/$n (need ≥ $need) → " . ($m5b ? 'SUPPORTED' : 'NOT SUPPORTED'));
$P("- M5c (reasoning given the same information, descriptive): E5−E0ev quality {$f2($Q['E5'] - $Q['E0ev'])}, rank {$f2($R['E5'] - $R['E0ev'])}");
$fails = [];
foreach ([['E0ev', 'E0'], ['E5', 'E4']] as [$x, $y]) foreach (['unsupported_claims', 'contradictions'] as $c) {
    $d = $C($c, $x) - $C($c, $y);
    $P("- $c {$x}−{$y}: {$f2($d)}" . ($d <= -0.25 ? '  ← FAILURE (amendment 2e: evidence arm worse by ≥ 0.25)' : ''));
    if ($d <= -0.25) $fails[] = "$c {$x}−{$y}";
}
$P();
$P('## Reliability');
$P("- Sonnet order effect: mean {$n2($mean($gap))}, max {$n2($gap ? max($gap) : null)}; spread of method means {$n2(max($Q) - min($Q))}");
if ($hq) {
    $agree = count(array_filter(array_keys($hq), fn($k) => array_search(max($hq[$k]), $hq[$k]) === array_search(max($qual[$k]), $qual[$k])));
    $P("- Haiku picks the same best method as Sonnet in $agree/" . count($hq) . ' scenarios');
}
$P();
$P('## Product rule (amendment 2f)');
$P($m5b ? '- M5b supported: recommend Evidence mode when a project has ≥ 5 evidence items; align the evidence pipeline to E5.'
        : '- M5b not supported: Evidence mode stays optional, labelled as not shown to improve quality; Deep (E4) stays the default.');
echo implode("\n", $out), "\n";
