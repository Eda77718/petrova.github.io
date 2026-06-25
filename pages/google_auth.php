<?php
require_once __DIR__ . '/../app/google_oauth.php';

$fallback = petrova_url('index.php?view=dashboard');
$redirect = petrova_safe_redirect((string)($_GET['redirect'] ?? $fallback), $fallback);
if (!petrova_google_oauth_configured()) {
    http_response_code(503);
    exit('Google giriş ayarları henüz tamamlanmadı.');
}

header('Location: ' . petrova_google_auth_url($redirect));
exit;
