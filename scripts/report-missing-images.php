<?php
// CLI: php scripts/report-missing-images.php

$root = dirname(__DIR__);
$scanRoots = ['app/data', 'pages', 'admin', 'layouts', 'assets/css', 'index.php', 'listings.php', 'details.php', 'breeds.php'];
$extensions = ['php', 'json', 'css', 'html'];
$missing = [];

foreach ($scanRoots as $scanRoot) {
    $path = $root . '/' . $scanRoot;
    $files = is_dir($path)
        ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS))
        : [new SplFileInfo($path)];
    foreach ($files as $file) {
        if (!$file instanceof SplFileInfo || !$file->isFile() || !in_array(strtolower($file->getExtension()), $extensions, true)) continue;
        $content = @file_get_contents($file->getPathname());
        if ($content === false) continue;
        preg_match_all('#(?:/petrova/)?(assets/(?:img/)?[^"\'`\s)]+?\.(?:png|jpe?g|webp|gif))#iu', $content, $found);
        foreach ($found[1] ?? [] as $asset) {
            $asset = html_entity_decode(str_replace('\\/', '/', $asset), ENT_QUOTES, 'UTF-8');
            if (!file_exists($root . '/' . ltrim($asset, '/'))) {
                $missing[] = $asset . ' referenced by ' . str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            }
        }
    }
}

$missing = array_values(array_unique($missing));
$reportDir = $root . '/storage/reports';
if (!is_dir($reportDir)) mkdir($reportDir, 0775, true);
$lines = ['Missing image report ' . date('c'), 'Count: ' . count($missing), ''];
$lines = array_merge($lines, $missing ?: ['No missing local image references found.']);
file_put_contents($reportDir . '/missing-images.txt', implode(PHP_EOL, $lines) . PHP_EOL, LOCK_EX);
echo implode(PHP_EOL, $lines) . PHP_EOL;
