<?php
// Offline checks for the 2.0 methods harness. Scripted fixtures only; no model is contacted and no call file is written.
declare(strict_types=1);
require __DIR__ . '/../judge.php';
$n = 0;
function ok($c, string $label): void { global $n; if (!$c) { fwrite(STDERR, "FAILED: $label\n"); exit(1); } $n++; }

// A fixture report of a chosen length: 15 sections x 3 items, padded to $words in total.
function fx(int $words, string $tag = 'x'): array {
    $r = ['executive_answer' => trim(str_repeat("$tag answer word ", 25))];
    $left = $words - fmWords($r['executive_answer']);
    $keys = array_slice(array_keys(FM_SECTIONS), 1);
    $per = intdiv($left, count($keys) * 2);
    foreach ($keys as $i => $k) $r[$k] = [trim(str_repeat("$k because cause ", intdiv($per, 3) ?: 1)), trim(str_repeat('more evidence here ', intdiv($per, 3) ?: 1))];
    return $r;
}

// ---- parse and render
[$r, $p] = fmParse(fx(1000));
ok($r && !$p, 'valid report parses');
$rd = fmRender($r);
ok($rd['words'] >= 900 && $rd['words'] <= 1100 && $rd['in_range'], 'fixture of ~1000 words is in range: ' . $rd['words']);
ok(!str_contains($rd['markdown'], 'executive_answer'), 'renderer uses titles, not keys');
[$_, $p] = fmParse(['executive_answer' => '', 'counterforces' => 'x']);
ok(count($p) >= 15, 'missing sections and empty answer are reported');
[$_, $p] = fmParse(array_merge(fx(1000), ['risks' => ['a', 'b', 'c', 'd']]));
ok(in_array('risks has more than 3 items', $p, true), 'more than 3 items is a problem');
ok(fmRender(array_merge(fx(1000), ['executive_answer' => 'After three rounds of critique the revised draft says']))['scrubs'] >= 3, 'method-revealing words are scrubbed');
ok(fmJson("```json\n{\"a\":1}\n```") === ['a' => 1] && fmJson('no json') === null, 'JSON extraction');

// ---- the nested runner with a scripted provider
$GLOBALS['FM_TEST_SCENARIOS'] = [['key' => 'fx', 'question' => 'What happens if X?']];
$script = [];
$FM_PROVIDER = function ($g, $id, $prompt) use (&$script) {
    $GLOBALS['seen'][] = [$id, $prompt];
    $r = array_shift($script);
    if ($r === null) throw new RuntimeException("unexpected call $g/$id");
    return is_string($r) ? $r : fmJ($r);
};
$issues = ['issues' => [['refs' => ['counterforces[0]'], 'issue' => 'Missing regulator', 'severity' => 'high', 'revision' => 'Add regulator']], 'no_significant_issue' => false];
$rev = fn($w) => ['report' => fx($w), 'changed' => [], 'rejected_issues' => []];

// G chain: draft in range, round 1 out of range (needs a length fix), round 2 invalid JSON then retry, round 3 fine.
$GLOBALS['seen'] = [];
$script = [fx(1000), $issues, $rev(1500), fx(1000, 'fixed'), $issues, 'not json', $rev(1000), $issues, $rev(1000)];
$o = fmRun('fx', 'G');
ok(array_keys($o['finals']) === ['E0', 'E1', 'E2', 'E3'], 'G chain yields E0..E3');
ok($o['finals']['E1']['length_fix'] && $o['finals']['E1']['words_before_fix'] > 1100 && $o['finals']['E1']['in_range'], 'out-of-range E1 gets exactly one length fix');
ok(in_array('fx/G/revise2_retry', $o['calls'], true), 'invalid JSON gets one format retry');
ok(count($o['calls']) === 9, 'G call count = 7 + 1 length fix + 1 retry: ' . count($o['calls']));
ok(str_contains($GLOBALS['seen'][4][1], 'fixed answer'), 'round 2 critique receives the length-fixed E1, not the unfixed revision');
ok(!$script, 'all scripted replies consumed');
foreach ($GLOBALS['seen'] as [$id, $pr]) if (str_starts_with($id, 'critique')) ok(!str_contains($pr, 'Missing regulator'), "critic $id does not see earlier critiques");

// Failure after the single retry is an error, not a silent pass.
$script = ['bad', 'still bad'];
try { fmRun('fx', 'G'); ok(false, 'double failure should throw'); } catch (RuntimeException $e) { ok(str_contains($e->getMessage(), 'after one retry'), 'second failure throws'); }

// S chain: specialised critics see only their focus.
@mkdir(FM_DIR . '/results/fx', 0777, true);
$GLOBALS['seen'] = [];
$script = [fx(1000, 'shared'), $issues, $rev(1000), $issues, $rev(1000), $issues, $rev(1000)];   // first reply = replayed G draft
$o = fmRun('fx', 'S');
ok(array_keys($o['finals']) === ['E4'] && count($o['calls']) === 6, 'S chain: 6 own calls from the shared draft, one final E4');
ok($GLOBALS['seen'][0][0] === 'draft' && str_contains($GLOBALS['seen'][1][1], 'shared answer'), 'S starts from the replayed G draft');
ok(str_contains($GLOBALS['seen'][1][1], FM_SPECIAL['S1']) && str_contains($GLOBALS['seen'][3][1], FM_SPECIAL['S2']) && str_contains($GLOBALS['seen'][5][1], FM_SPECIAL['S3']), 'critics S1, S2, S3 in order');

// EV chain refuses to run without a frozen packet.
try { fmRun('fx', 'EV'); ok(false, 'EV without packet'); } catch (InvalidArgumentException $e) { ok(str_contains($e->getMessage(), 'no evidence packet'), 'evidence arms do not run without a packet'); }

// ---- judging
foreach (['G' => ['E0', 'E1', 'E2', 'E3'], 'S' => ['E4']] as $c => $ms)
    file_put_contents(FM_DIR . "/results/fx/$c.json", fmJ(['finals' => array_fill_keys($ms, ['report' => fx(1000)])]));
$a = fmOrder('fx', 'sonnet_a'); $b = fmOrder('fx', 'sonnet_b');
ok($b === array_reverse($a) && count(array_unique($a)) === 5, 'sonnet orders are counterbalanced');
$panel = function ($ranking) { $sc = []; foreach (['P', 'Q', 'R', 'S', 'T'] as $i => $l) $sc[$l] = array_fill_keys(array_keys(FM_CRITERIA), 5 - $i % 5 ?: 1); return ['scores' => $sc, 'ranking' => $ranking, 'reason' => 'r']; };
$script = [$panel([['P'], ['Q', 'R'], ['S'], ['T']])];
$j = fmJudge('fx', ['sonnet_a']);
$jp = $j['panels']['sonnet_a'];
ok($jp['rank'][$jp['map']['Q']] === 2.5 && $jp['rank'][$jp['map']['R']] === 2.5 && $jp['rank'][$jp['map']['P']] === 1, 'ties share the mean rank');
ok(array_keys($jp['scores']) == array_values($jp['map']), 'scores are mapped back to methods');
[$x, $p] = fmPanelParse(['scores' => [], 'ranking' => [['P']]], ['P', 'Q']);
ok($x === null && $p, 'incomplete panel is rejected');
array_map('unlink', glob(FM_DIR . '/results/fx/*')); @rmdir(FM_DIR . '/results/fx');
echo "Foresight methods checks OK ($n)\n";
