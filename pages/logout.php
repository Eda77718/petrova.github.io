<?php
require_once __DIR__ . '/../app/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . petrova_url('index.php'));
    exit;
}

petrova_require_csrf();
petrova_destroy_session();
header('Location: ' . petrova_url('index.php'));
exit;
