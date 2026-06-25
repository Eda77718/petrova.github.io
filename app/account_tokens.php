<?php

require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/url.php';
require_once __DIR__ . '/mailer.php';

function petrova_user_email_verified(array $user): bool
{
    return trim((string)($user['email_verified_at'] ?? '')) !== '' || str_contains((string)($user['auth_provider'] ?? ''), 'google');
}

function petrova_store_account_token(string $table, int $userId, int $minutes): string
{
    if ($userId <= 0 || !petrova_storage_uses_mysql()) return '';
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $expires = date('Y-m-d H:i:s', time() + max(5, $minutes) * 60);
    $db = petrova_db();
    $db->query("DELETE FROM `{$table}` WHERE user_id=" . $userId . " OR used_at IS NOT NULL OR expires_at < NOW()");
    $stmt = $db->prepare("INSERT INTO `{$table}` (user_id,token_hash,expires_at) VALUES (?,?,?)");
    $stmt->bind_param('iss', $userId, $hash, $expires);
    $stmt->execute();
    $stmt->close();
    return $token;
}

function petrova_consume_account_token(string $table, string $token): int
{
    if (!petrova_storage_uses_mysql() || !in_array($table, ['email_verifications', 'password_resets'], true)) return 0;
    $hash = hash('sha256', trim($token));
    $db = petrova_db();
    $stmt = $db->prepare("SELECT id,user_id FROM `{$table}` WHERE token_hash=? AND used_at IS NULL AND expires_at >= NOW() LIMIT 1");
    $stmt->bind_param('s', $hash);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) return 0;
    $mark = $db->prepare("UPDATE `{$table}` SET used_at=NOW() WHERE id=?");
    $mark->bind_param('i', $row['id']);
    $mark->execute();
    $mark->close();
    return (int)$row['user_id'];
}

function petrova_mark_user_email_verified(int $userId): void
{
    if ($userId <= 0 || !petrova_storage_uses_mysql()) return;
    $db = petrova_db();
    $stmt = $db->prepare("UPDATE users SET email_verified_at=COALESCE(email_verified_at,NOW()) WHERE id=?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
}

function petrova_issue_verification_mail(array $user): bool
{
    $token = petrova_store_account_token('email_verifications', (int)($user['id'] ?? 0), 1440);
    if ($token === '') return false;
    $link = petrova_absolute_url('pages/verify-email.php?token=' . rawurlencode($token));
    return petrova_send_mail((string)($user['email'] ?? ''), 'Petrova e-posta doğrulama', "Petrova hesabını doğrulamak için bağlantıyı aç:\n{$link}\n\nBağlantı 24 saat geçerlidir.");
}

function petrova_issue_password_reset_mail(array $user): bool
{
    $token = petrova_store_account_token('password_resets', (int)($user['id'] ?? 0), 30);
    if ($token === '') return false;
    $link = petrova_absolute_url('pages/reset-password.php?token=' . rawurlencode($token));
    return petrova_send_mail((string)($user['email'] ?? ''), 'Petrova şifre sıfırlama', "Yeni şifre belirlemek için bağlantıyı aç:\n{$link}\n\nBağlantı 30 dakika geçerlidir.");
}
