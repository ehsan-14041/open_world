<?php
// Open World 1.9 research prototype: shared helpers. Research code only; nothing here is loaded by deploy/world.
declare(strict_types=1);

const AF_DIR = __DIR__;
const AF_CALL_LIMIT = 280;          // hard global limit, PROTOCOL.md §9
const AF_MODEL = 'claude-opus-5-5';

final class AfPending extends RuntimeException {}
final class AfBudget extends RuntimeException {}

function afScenarios(): array {
    static $s = null;
    if ($s === null) $s = json_decode(file_get_contents(AF_DIR . '/scenarios/scenarios.json'), true, 64, JSON_THROW_ON_ERROR);
    return $s;
}
function afScenario(string $key): array {
    foreach (array_merge($GLOBALS['AF_TEST_SCENARIOS'] ?? [], afScenarios()['scenarios']) as $x) if ($x['key'] === $key) return $x;
    throw new InvalidArgumentException("unknown scenario $key");
}

// Extract the first JSON object from a model reply. Returns null on failure (never throws).
function afJson(?string $text): ?array {
    if ($text === null) return null;
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
    $p = strpos($text, '{'); $e = strrpos($text, '}');
    if ($p === false || $e === false || $e < $p) return null;
    $o = json_decode(substr($text, $p, $e - $p + 1), true, 64);
    return is_array($o) ? $o : null;
}

function afStr($v, int $max = 300): string {
    if (!is_string($v)) return '';
    $v = trim(preg_replace('/\s+/u', ' ', $v));
    return mb_strlen($v) > $max ? mb_substr($v, 0, $max - 1) . '…' : $v;
}
function afList($v, int $max = 8, int $len = 300): array {
    if (!is_array($v) || !array_is_list($v)) return [];
    $out = [];
    foreach (array_slice($v, 0, $max) as $x) if (($s = afStr($x, $len)) !== '') $out[] = $s;
    return $out;
}
function afIds($v): array {
    if (!is_array($v)) return [];
    return array_values(array_unique(array_filter(array_map(fn($x) => is_string($x) ? trim($x) : (is_int($x) ? (string)$x : ''), $v), fn($x) => $x !== '')));
}

// ---------------------------------------------------------------- model calls through files (resumable)
// Every call is a pair calls/<group>/<id>.prompt.txt / .response.txt. A missing reply stops the run (AfPending);
// an isolated subagent answers it; rerunning replays every earlier reply, so the run is deterministic given the replies.
// A test provider (callable) bypasses files entirely.
$AF_PROVIDER = null;
$AF_LOG = [];
$AF_CALLS_DIR = AF_DIR . '/calls';   // tests point this at a temporary directory
$AF_LIMIT = AF_CALL_LIMIT;

function afCallCount(): int {
    global $AF_CALLS_DIR;
    $n = 0;
    if (!is_dir($AF_CALLS_DIR)) return 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($AF_CALLS_DIR, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) if (str_ends_with($f->getFilename(), '.prompt.txt')) $n++;
    return $n;
}

function afAsk(string $group, string $id, string $prompt, string $model = AF_MODEL): ?string {
    global $AF_PROVIDER, $AF_LOG, $AF_CALLS_DIR, $AF_LIMIT;
    $entry = ['id' => "$group/$id", 'model' => $model, 'prompt_chars' => mb_strlen($prompt)];
    if (is_callable($AF_PROVIDER)) {
        $r = ($AF_PROVIDER)($group, $id, $prompt);
        if ($r instanceof Throwable) { $entry['status'] = 'provider_error'; $AF_LOG[] = $entry; return null; }
        $entry['status'] = 'ok'; $entry['response_chars'] = mb_strlen((string)$r); $AF_LOG[] = $entry;
        return $r;
    }
    $dir = "$AF_CALLS_DIR/$group";
    @mkdir($dir, 0777, true);
    $pf = "$dir/$id.prompt.txt"; $rf = "$dir/$id.response.txt";
    if (!is_file($pf)) {
        if (afCallCount() >= $AF_LIMIT) throw new AfBudget("global call limit $AF_LIMIT reached before $group/$id");
        file_put_contents($pf, $prompt);
        $meta = "$dir/$id.meta.json";
        file_put_contents($meta, json_encode(['model' => $model, 'issued' => gmdate('c')], JSON_PRETTY_PRINT));
    } elseif (file_get_contents($pf) !== $prompt) {
        throw new RuntimeException("prompt changed for $group/$id; replay is not deterministic");
    }
    if (!is_file($rf)) throw new AfPending("$group/$id");
    $text = file_get_contents($rf);
    $entry['status'] = 'ok'; $entry['response_chars'] = mb_strlen($text); $AF_LOG[] = $entry;
    return $text;
}

function afSave(string $path, $data): void {
    @mkdir(dirname($path), 0777, true);
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
}
