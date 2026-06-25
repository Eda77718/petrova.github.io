<?php
// CLI: php scripts/report-duplicate-images.php

$root = dirname(__DIR__);
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/assets', FilesystemIterator::SKIP_DOTS));
$groups = [];
foreach ($files as $file) {
    if (!$file instanceof SplFileInfo || !$file->isFile()) continue;
    if (!preg_match('/\.(png|jpe?g|webp)$/i', $file->getFilename())) continue;
    $hash = hash_file('sha256', $file->getPathname());
    if ($hash === false) continue;
    $groups[$hash][] = [
        'path' => str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1)),
        'bytes' => $file->getSize(),
    ];
}

$lines = ['Duplicate image report ' . date('c'), ''];
$count = 0;
foreach ($groups as $rows) {
    if (count($rows) < 2) continue;
    $count++;
    $lines[] = 'Copies: ' . count($rows) . ' total_mb=' . number_format(array_sum(array_column($rows, 'bytes')) / 1048576, 2);
    foreach ($rows as $row) $lines[] = '- ' . $row['path'];
    $lines[] = '';
}
array_splice($lines, 1, 0, 'Groups: ' . $count);
if ($count === 0) $lines[] = 'No byte-identical image duplicates found.';
$reportDir = $root . '/storage/reports';
if (!is_dir($reportDir)) mkdir($reportDir, 0775, true);
file_put_contents($reportDir . '/duplicate-images.txt', implode(PHP_EOL, $lines) . PHP_EOL, LOCK_EX);
echo implode(PHP_EOL, $lines) . PHP_EOL;
