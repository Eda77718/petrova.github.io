<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/favorite_store.php';
require_once __DIR__ . '/../app/settings.php';
petrova_start_session();
header('Content-Type: application/json; charset=UTF-8');
petrova_require_public_service_available(true);

$email = petrova_normalize_email((string)($_SESSION['user_email'] ?? ''));
if (empty($_SESSION['user_logged_in']) || $email === '') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'ids' => []]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $id = (int)($_POST['listing_id'] ?? 0);
    $favorite = (string)($_POST['favorite'] ?? '0') === '1';
    echo json_encode(['ok' => petrova_set_favorite($email, $id, $favorite), 'ids' => petrova_favorite_ids($email)]);
    exit;
}

echo json_encode(['ok' => true, 'ids' => petrova_favorite_ids($email)]);
