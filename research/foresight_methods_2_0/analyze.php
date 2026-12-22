<?php
// Pre-registered analysis (PROTOCOL §2, §6, §9). Usage: php analyze.php [scenario ...]  (default: every judged scenario)
declare(strict_types=1);
require __DIR__ . '/judge.php';
const DISCOVERY = ['indirect_consequences', 'emerging_actors', 'counterforces', 'opportunity_quality'];
const CALLS = ['E0' => 1, 'E1' => 3, 'E2' => 5, 'E3' => 7, 'E4' => 7];

$keys = array_slice($argv, 1) ?: array_map(fn($f) => basename(dirname($f)), glob(FM_DIR . '/results/*/judge.json'));
$J = []; foreach ($keys as $k) $J[$k] = json_decode(file_get_contents(FM_DIR . "/results/$k/judge.json"), true);
$mean = fn(array $a) => $a ? array_sum($a) / count($a) : null;
$q = fn(array $s) => array_sum($s) / count($s);   // mean of the 15 criteria
$r2 = fn($x) => $x === null ? '—' : number_format($x, 2);
$out = [];
$P = function (string $s = '') use (&$out) { $out[] = $s; };

// primary quality: mean over the two Sonnet orders
$qual = []; $rank = []; $crit = []; $orderGap = []; $haiku = []; $hrank = []; $words = [];
foreach ($J as $k => $j) {
    foreach (FM_METHODS as $m) {
        $a = $j['panels']['sonnet_a']; $b = $j['panels']['sonnet_b'];
        $qual[$k][$m] = ($q($a['scores'][$m]) + $q($b['scores'][$m])) / 2;
        $rank[$k][$m] = ($a['rank'][$m] + $b['rank'][$m]) / 2;
        $orderGap[$k][$m] = abs($q($a['scores'][$m]) - $q($b['scores'][$m]));
        foreach (FM_CRITERIA as $c => $_) $crit[$c][$m][] = ($a['scores'][$m][$c] + $b['scores'][$m][$c]) / 2;
        if (isset($j['panels']['haiku'])) { $haiku[$k][$m] = $q($j['panels']['haiku']['scores'][$m]); $hrank[$k][$m] = $j['panels']['haiku']['rank'][$m]; }
        $words[$m][] = $j['words'][$m];
    }
}
$Q = []; $R = []; foreach (FM_METHODS as $m) { $Q[$m] = $mean(array_column($qual, $m)); $R[$m] = $mean(array_column($rank, $m)); }

$P('# Foresight methods 2.0 — pre-registered analysis');
$P('');
$P('Scenarios: ' . implode(', ', $keys) . '. Primary judge: claude-sonnet-5-5, two counterbalanced orders per scenario. Secondary: claude-haiku-5-5, one order. Quality = mean of 15 criteria (1-5).');
$P('');
$P('## Per scenario (Sonnet, mean of two orders)');
$P('');
$P('| scenario | ' . implode(' | ', FM_METHODS) . ' | best |');
$P('|---|' . str_repeat('---|', count(FM_METHODS) + 1));
foreach ($qual as $k => $row) { arsort($row); $best = array_key_first($row); $P("| $k | " . implode(' | ', array_map(fn($m) => $r2($qual[$k][$m]) . ' (r' . $rank[$k][$m] . ')', FM_METHODS)) . " | $best |"); }
$P('');
$P('## Pooled');
$P('');
$P('| method | calls | quality | gain vs E0 | gain per extra call | mean rank (Sonnet) | Haiku quality | Haiku rank | mean words |');
$P('|---|---|---|---|---|---|---|---|---|');
foreach (FM_METHODS as $m) {
    $g = $Q[$m] - $Q['E0'];
    $P("| $m | " . CALLS[$m] . ' | ' . $r2($Q[$m]) . ' | ' . ($m === 'E0' ? '—' : sprintf('%+.2f', $g)) . ' | ' . ($m === 'E0' ? '—' : sprintf('%+.3f', $g / (CALLS[$m] - 1))) . ' | ' . $r2($R[$m]) . ' | ' . $r2($mean(array_column($haiku, $m))) . ' | ' . $r2($mean(array_column($hrank, $m))) . ' | ' . round($mean($words[$m])) . ' |');
}
$P('');
$P('## Per criterion (Sonnet, pooled)');
$P('');
$P('| criterion | ' . implode(' | ', FM_METHODS) . ' |');
$P('|---|' . str_repeat('---|', count(FM_METHODS)));
foreach ($crit as $c => $row) $P("| $c | " . implode(' | ', array_map(fn($m) => $r2($mean($row[$m])), FM_METHODS)) . ' |');
$P('');

// hypotheses
$gain3 = $Q['E3'] - $Q['E0'];
$P('## Hypotheses (rules from PROTOCOL §2)');
$P('');
if ($gain3 < 0.10) { $P("- M1, M2: not estimable — E3 gain is " . sprintf('%+.2f', $gain3) . ' (< +0.10).'); }
else {
    $r1 = ($Q['E1'] - $Q['E0']) / $gain3; $r2v = ($Q['E2'] - $Q['E0']) / $gain3;
    $P(sprintf('- M1 (E1 captures ≥ 80%% of E3 gain): E1 gain / E3 gain = %.0f%% → %s', 100 * $r1, $r1 >= 0.8 ? 'SUPPORTED' : 'NOT SUPPORTED'));
    $P(sprintf('- M2 (E2 captures ≥ 80%% of E3 gain): E2 gain / E3 gain = %.0f%% → %s', 100 * $r2v, $r2v >= 0.8 ? 'SUPPORTED' : 'NOT SUPPORTED'));
}
$wins43 = count(array_filter($keys, fn($k) => $rank[$k]['E4'] < $rank[$k]['E3']));
$disc = []; foreach (DISCOVERY as $c) $disc[] = $mean($crit[$c]['E4']) - $mean($crit[$c]['E3']);
$d43 = $mean($disc);
$P(sprintf('- M3 (E4 beats E3): E4 ranks above E3 in %d/%d scenarios (need ≥ 2/3), discovery-criteria mean E4−E3 = %+.2f (need ≥ +0.25) → %s', $wins43, count($keys), $d43, ($wins43 >= ceil(2 * count($keys) / 3) && $d43 >= 0.25) ? 'SUPPORTED' : 'NOT SUPPORTED'));
$wins30 = count(array_filter($keys, fn($k) => $rank[$k]['E3'] < $rank[$k]['E0']));
$P(sprintf('- M4 (critique helps at equal length): E3−E0 = %+.2f (need ≥ +0.25), E3 above E0 in %d/%d (need ≥ 2/3) → %s', $gain3, $wins30, count($keys), ($gain3 >= 0.25 && $wins30 >= ceil(2 * count($keys) / 3)) ? 'SUPPORTED' : 'NOT SUPPORTED'));
$P('- M5 (evidence): NOT TESTED — evidence arms did not run (PROTOCOL §4: requires owner approval to retrieve web sources).');
$P('');

// reliability
$og = []; foreach ($orderGap as $row) foreach ($row as $v) $og[] = $v;
$spread = max($Q) - min($Q);
$P('## Reliability checks');
$P('');
$P(sprintf('- Order effect (|Sonnet order A − order B| per document): mean %.2f, max %.2f. Largest between-method difference (pooled): %.2f. %s', $mean($og), max($og), $spread, $mean($og) < $spread ? 'Method differences exceed the mean order effect.' : 'EVALUATION FAILURE: order effect ≥ method differences (PROTOCOL §10).'));
$agree = 0; $n = 0;
foreach ($keys as $k) if (isset($haiku[$k])) { $s = $qual[$k]; arsort($s); $h = $haiku[$k]; arsort($h); $n++; if (array_key_first($s) === array_key_first($h)) $agree++; }
$P("- Haiku names the same best method as Sonnet in $agree/$n scenarios.");
$hb = []; foreach (FM_METHODS as $m) $hb[$m] = $mean(array_column($haiku, $m)); arsort($hb);
$P('- Pooled best: Sonnet ' . array_search(max($Q), $Q) . ', Haiku ' . array_key_first($hb) . '.');
$P('');

// selection rule §9
$best = array_search(max($Q), $Q);
$U = fn($m) => $mean($crit['unsupported_claims'][$m]); $C = fn($m) => $mean($crit['contradictions'][$m]);
$near = array_values(array_filter(FM_METHODS, fn($m) => $Q[$best] - $Q[$m] <= 0.15 && $U($best) - $U($m) <= 0.25 && $C($best) - $C($m) <= 0.25 && $R[$m] - $R[$best] <= 0.5));
usort($near, fn($a, $b) => CALLS[$a] <=> CALLS[$b] ?: $Q[$b] <=> $Q[$a]);
$inconclusive = $mean($og) >= $spread || array_key_first($hb) !== $best;
$P('## Selection rule (PROTOCOL §9)');
$P('');
$P("- Best by quality: $best (" . $r2($Q[$best]) . '). Near-best set: ' . implode(', ', $near) . '.');
if ($inconclusive) $P('- Result is INCONCLUSIVE under §9 (' . ($mean($og) >= $spread ? 'order effect too large' : 'judges disagree on the best method') . '): Standard = E1 (conservative default), configurable.');
else $P('- Standard = cheapest near-best method: ' . $near[0] . ' (' . CALLS[$near[0]] . ' calls). Deep = ' . $best . ($best === $near[0] ? ' (same)' : '') . '.');
$P('');
$P('Caveats: ' . count($keys) . ' scenarios, one draft each, nested chains share the draft, one model family generates and judges. Judge preference is not forecast accuracy.');
echo implode("\n", $out), "\n";
