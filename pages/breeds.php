<?php
require_once __DIR__ . '/../app/url.php';
$type = isset($_GET['cat']) && $_GET['cat'] === 'cats' ? 'cat' : 'dog';
header('Location: ' . petrova_url('breeds.php?type=' . rawurlencode($type)), true, 302);
exit;
