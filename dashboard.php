<?php
require_once __DIR__ . '/app/url.php';
header('Location: ' . petrova_url('index.php?view=dashboard'), true, 302);
exit;
?>
