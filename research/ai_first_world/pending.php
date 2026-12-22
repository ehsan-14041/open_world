<?php
// Lists prompts that still wait for a reply: "<prompt path> <response path> <model>" per line.
$dir = __DIR__ . '/calls';
if (!is_dir($dir)) exit(0);
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
$out = [];
foreach ($it as $f) if (str_ends_with($f->getFilename(), '.prompt.txt')) {
    $r = substr($f->getPathname(), 0, -11) . '.response.txt';
    if (!is_file($r)) {
        $m = json_decode(@file_get_contents(substr($f->getPathname(), 0, -11) . '.meta.json'), true)['model'] ?? '?';
        $out[] = str_replace('\\', '/', $f->getPathname()) . ' ' . str_replace('\\', '/', $r) . " $m";
    }
}
sort($out);
echo implode("\n", $out), $out ? "\n" : '';
