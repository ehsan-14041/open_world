<?php
// Lists prompts that have no reply yet: "<prompt path> <reply path> <model>".
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/calls', FilesystemIterator::SKIP_DOTS)) as $f) {
    $p = $f->getPathname();
    if (!str_ends_with($p, '.prompt.txt')) continue;
    $r = substr($p, 0, -11) . '.response.txt';
    if (is_file($r)) continue;
    $meta = json_decode((string)@file_get_contents(substr($p, 0, -11) . '.meta.json'), true);
    echo str_replace('\\', '/', $p), ' ', str_replace('\\', '/', $r), ' ', $meta['model'] ?? '?', "\n";
}
