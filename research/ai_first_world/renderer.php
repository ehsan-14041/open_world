<?php
// Common report schema for every arm, and the judge-facing renderer (limits + scrubbing).
declare(strict_types=1);
require_once __DIR__ . '/common.php';

const AF_SECTIONS = [
    'executive_answer' => 'Executive answer',
    'developments' => 'Important developments',
    'mechanisms' => 'Causal mechanisms',
    'actor_responses' => 'Actor responses',
    'indirect_consequences' => 'Indirect consequences',
    'counterforces' => 'Counterforces',
    'uncertainties' => 'Important uncertainties',
    'alternative_futures' => 'Alternative futures',
    'indicators' => 'Observable indicators',
    'opportunities' => 'Strategic opportunities',
    'decisions' => 'Practical decisions',
    'invalidation' => 'Conditions that invalidate the analysis',
];
const AF_ITEM_WORDS = 45;
const AF_ITEMS = 4;
const AF_EXEC_WORDS = 90;

function afReportSchemaText(bool $withBasis): string {
    $item = $withBasis ? '{"text":"...","basis":["id", "..."]}' : '"..."';
    $parts = ['"executive_answer":' . ($withBasis ? '{"text":"... (max 80 words)","basis":["id"]}' : '"... (max 80 words)"')];
    foreach (array_slice(array_keys(AF_SECTIONS), 1) as $k) $parts[] = "\"$k\":[$item]";
    return '{' . implode(',', $parts) . '}';
}

function afReportRules(): string {
    return 'Report rules: every list has 2-4 items; each item is one or two sentences, at most 40 words, and says what supports it ("because ..."). '
        . 'If a section genuinely has nothing, write a single item starting "None identified:" followed by the reason. '
        . 'Write for a decision maker in plain English. Do not describe how the analysis was produced, and do not mention models, simulations, events by id, or internal labels. '
        . 'Do not invent statistics, survey results, news, named companies\' private plans or probabilities; use qualitative ranges unless a number is given in the question. '
        . 'Sections: developments = what is likely to happen; mechanisms = why it happens; actor_responses = how the main actors respond; indirect_consequences = second-order effects; '
        . 'counterforces = forces that slow, limit or reverse the change; uncertainties = what is genuinely unknown; alternative_futures = 2-3 distinct ways it could unfold; '
        . 'indicators = what to watch; opportunities = openings for a firm or policymaker; decisions = concrete choices a decision maker could make now; '
        . 'invalidation = conditions under which this analysis would be wrong.';
}

// Parse and check a report object. Returns [report, problems]. Items keep their basis (may be empty) for trace checks.
function afReportParse($raw): array {
    $p = [];
    if (!is_array($raw)) return [null, ['report is not an object']];
    $r = [];
    $ex = $raw['executive_answer'] ?? null;
    $r['executive_answer'] = is_array($ex) ? ['text' => afStr($ex['text'] ?? '', 1200), 'basis' => afIds($ex['basis'] ?? [])] : ['text' => afStr($ex, 1200), 'basis' => []];
    if ($r['executive_answer']['text'] === '') $p[] = 'executive_answer is empty';
    foreach (array_slice(array_keys(AF_SECTIONS), 1) as $k) {
        $items = $raw[$k] ?? null;
        if (!is_array($items) || !array_is_list($items) || !$items) { $p[] = "$k must be a non-empty list"; $r[$k] = []; continue; }
        $r[$k] = [];
        foreach ($items as $it) {
            $x = is_array($it) ? ['text' => afStr($it['text'] ?? '', 1200), 'basis' => afIds($it['basis'] ?? [])] : ['text' => afStr($it, 1200), 'basis' => []];
            if ($x['text'] !== '') $r[$k][] = $x;
        }
        if (!$r[$k]) $p[] = "$k has no non-empty item";
    }
    return [$r, $p];
}

// Words and phrases that reveal the method, replaced before judges see a document. Each replacement is logged.
function afScrubRules(): array {
    return [
        '/\b(?:in|within|across) the simulation\b/i' => 'in this scenario',
        '/\bthe simulation\b/i' => 'the scenario',
        '/\bsimulat(?:ion|ions|ed|es|ing)\b/i' => 'scenario',
        '/\bOpen World\b/i' => 'this analysis',
        '/\b(?:Claude|Opus|Sonnet|Haiku|GPT-?\d*|Gemini|LLM|large language model|language model)\b/i' => 'analysis',
        '/\b(?:the )?(?:deterministic|simulation|numeric(?:al)?|scenario) engine\b/i' => 'the analysis',
        '/\(\s*(?:[A-Za-z]{1,3}\d{1,3}(?:[-_][A-Za-z0-9]+)?)(?:\s*[,;]\s*[A-Za-z]{1,3}\d{1,3}(?:[-_][A-Za-z0-9]+)?)*\s*\)/' => '',
        '/\b(?:event|development|assumption|evidence)\s+(?:id\s+)?[A-Za-z]{1,3}\d{1,3}\b/i' => 'an earlier development',
        '/\bnumeric recommendation\b/i' => 'option',
    ];
}

function afWords(string $s): int { return count(preg_split('/\s+/u', trim($s), -1, PREG_SPLIT_NO_EMPTY)); }

function afCut(string $s, int $max, int &$cuts): string {
    $w = preg_split('/\s+/u', trim($s), -1, PREG_SPLIT_NO_EMPTY);
    if (count($w) <= $max) return $s;
    $cuts++;
    return implode(' ', array_slice($w, 0, $max)) . ' …';
}

// Render the judge-facing Markdown. Returns ['markdown', 'stats' => cuts, dropped items, scrubs, words, empty sections].
function afRender(array $r): array {
    $cuts = 0; $dropped = 0; $scrubs = []; $empty = [];
    $scrub = function (string $s) use (&$scrubs): string {
        foreach (afScrubRules() as $re => $to) $s = preg_replace_callback($re, function ($m) use (&$scrubs, $to) { $scrubs[] = [$m[0], $to]; return $to; }, $s);
        return trim(preg_replace('/\s{2,}/', ' ', preg_replace('/\s+([,.;:])/', '$1', $s)));
    };
    $md = ['## ' . AF_SECTIONS['executive_answer'], '', $scrub(afCut($r['executive_answer']['text'], AF_EXEC_WORDS, $cuts)), ''];
    foreach (array_slice(AF_SECTIONS, 1, null, true) as $k => $title) {
        $items = $r[$k] ?? [];
        $dropped += max(0, count($items) - AF_ITEMS);
        $md[] = "## $title"; $md[] = '';
        if (!$items) { $empty[] = $k; $md[] = '- None identified: no reason given.'; }
        foreach (array_slice($items, 0, AF_ITEMS) as $it) {
            $t = $scrub(afCut($it['text'], AF_ITEM_WORDS, $cuts));
            if (preg_match('/^none identified\s*:?\s*$/i', $t)) $empty[] = $k;
            $md[] = '- ' . $t;
        }
        $md[] = '';
    }
    $text = implode("\n", $md);
    return ['markdown' => $text, 'stats' => ['truncated_items' => $cuts, 'dropped_items' => $dropped, 'scrubs' => $scrubs, 'words' => afWords(preg_replace('/^#+.*$/m', '', $text)), 'unexplained_empty' => array_values(array_unique($empty))]];
}

// Trace check for simulated arms: every item's basis must name existing ids. Returns counts per section.
function afTraceCheck(array $r, array $ids): array {
    $out = ['items' => 0, 'with_basis' => 0, 'unknown_ids' => []];
    foreach ($r as $k => $v) foreach ($k === 'executive_answer' ? [$v] : $v as $it) {
        $out['items']++;
        $ok = array_values(array_filter($it['basis'], fn($x) => isset($ids[$x])));
        foreach (array_diff($it['basis'], $ok) as $x) $out['unknown_ids'][] = $x;
        if ($ok) $out['with_basis']++;
    }
    $out['unknown_ids'] = array_values(array_unique($out['unknown_ids']));
    return $out;
}
