<?php
require_once __DIR__ . '/../app/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Çıkış işlemi yalnızca form gönderimiyle yapılabilir.');
}

petrova_require_csrf();
petrova_destroy_session();
header('Location: ' . petrova_url('admin/login.php'));
exit;
