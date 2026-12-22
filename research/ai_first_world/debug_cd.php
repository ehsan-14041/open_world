<?php
// Debug view of a C/D run in progress: replays recorded replies, stubs missing ones with empty answers. Writes nothing.
require_once __DIR__ . '/runner.php';
$key = $argv[1];
$AF_PROVIDER = function ($g, $id, $p) { $f = AF_DIR . "/calls/$g/$id.response.txt"; return is_file($f) ? file_get_contents($f) : (str_contains($id, 'events') ? '{"events":[]}' : '{}'); };
$r = afRunCD($key);
echo json_encode(['status' => $r['status'], 'windows' => $r['windows'] ?? null, 'events' => array_map(fn($e) => [$e['event_id'], $e['proposed_time'], $e['event_type'], $e['validation'], count($e['warnings'])], $r['events'] ?? []),
  'rejected' => $r['rejected'] ?? null, 'log' => array_map(fn($x) => [$x['event_id'], $x['status'], array_merge($x['hard'], $x['revise'])], $r['validation_log'] ?? []), 'eng' => $r['engineering'] ?? null], JSON_PRETTY_PRINT), "\n";
