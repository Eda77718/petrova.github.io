<?php

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/engagement_store.php';

function petrova_admin_log(string $action, string $targetType = '', ?int $targetId = null, string $details = ''): void
{
    petrova_start_session();
    if (!petrova_storage_uses_mysql()) return;
    $email = petrova_normalize_email((string)($_SESSION['admin_email'] ?? ''));
    $adminId = petrova_user_id_by_email($email);
    $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    $db = petrova_db();
    $stmt = $db->prepare("INSERT INTO admin_logs (admin_user_id,admin_email,action,target_type,target_id,details,ip_address) VALUES (?,?,?,?,?,?,?)");
    $target = $targetId;
    $stmt->bind_param('isssiss', $adminId, $email, $action, $targetType, $target, $details, $ip);
    $stmt->execute();
    $stmt->close();
}

function petrova_recent_admin_logs(int $limit = 8): array
{
    if (!petrova_storage_uses_mysql()) return [];
    $limit = max(1, min(30, $limit));
    $result = petrova_db()->query("SELECT admin_email,action,target_type,target_id,created_at FROM admin_logs ORDER BY created_at DESC,id DESC LIMIT " . $limit);
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}
