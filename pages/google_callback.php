<?php
require_once __DIR__ . '/../app/google_oauth.php';

petrova_start_session();
$state = (string)($_GET['state'] ?? '');
$expected = (string)($_SESSION['google_oauth_state'] ?? '');
$redirect = petrova_safe_redirect((string)($_SESSION['google_oauth_redirect'] ?? petrova_url('index.php?view=dashboard')), petrova_url('index.php?view=dashboard'));
unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_redirect']);

if ($state === '' || $expected === '' || !hash_equals($expected, $state) || empty($_GET['code'])) {
    http_response_code(403);
    exit('Google giriş doğrulaması başarısız.');
}

$profile = petrova_google_profile_from_code((string)$_GET['code']);
$user = petrova_upsert_google_customer($profile);
if (!$user) {
    http_response_code(400);
    exit('Google hesabı okunamadı.');
}

session_regenerate_id(true);
$_SESSION['user_logged_in'] = true;
$_SESSION['user_email'] = (string)$user['email'];
$_SESSION['user_name'] = (string)($user['name'] ?? $user['email']);
$_SESSION['user_city'] = (string)($user['city'] ?? '');
header('Location: ' . $redirect);
exit;
