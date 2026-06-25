<?php

require_once __DIR__ . '/store.php';
require_once __DIR__ . '/user_store.php';

function petrova_favorite_ids(string $email): array
{
    if (!petrova_storage_uses_mysql()) return [];
    $user = petrova_find_site_user($email);
    if (!$user) return [];
    $db = petrova_db();
    $userId = (int)$user['id'];
    $ids = [];
    $stmt = $db->prepare("SELECT listing_id FROM favorites WHERE user_id=? ORDER BY created_at DESC");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($result && ($row = $result->fetch_assoc())) $ids[] = (int)$row['listing_id'];
    $stmt->close();
    return $ids;
}

function petrova_set_favorite(string $email, int $listingId, bool $favorite): bool
{
    if (!petrova_storage_uses_mysql()) return false;
    $user = petrova_find_site_user($email);
    if (!$user || $listingId <= 0) return false;
    $db = petrova_db();
    $userId = (int)$user['id'];
    if ($favorite) {
        $stmt = $db->prepare("INSERT IGNORE INTO favorites (user_id,listing_id) VALUES (?,?)");
    } else {
        $stmt = $db->prepare("DELETE FROM favorites WHERE user_id=? AND listing_id=?");
    }
    $stmt->bind_param('ii', $userId, $listingId);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}
