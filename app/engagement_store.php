<?php

require_once __DIR__ . '/listing_store.php';

function petrova_user_id_by_email(string $email): int
{
    $user = petrova_find_site_user($email);
    return (int)($user['id'] ?? 0);
}

function petrova_listing_owner_user_id(array $listing): int
{
    return petrova_user_id_by_email((string)($listing['user_email'] ?? ''));
}

function petrova_listing_apply_copy(array $listing): array
{
    $tag = trim((string)($listing['tag'] ?? ''));

    return match ($tag) {
        'Sahiplendirme' => [
            'heading' => 'Bu dostumuzla ilgileniyor musun?',
            'reason_placeholder' => 'Neden sahiplenmek istediğinizi yazın.',
            'submit' => 'Sahiplenmek İstiyorum',
            'login_cta' => 'Sahiplenmek İçin Giriş Yap',
        ],
        'Ücretsiz', 'Ücretsiz Sahiplendirme' => [
            'heading' => 'Bu dostumuzla ilgileniyor musun?',
            'reason_placeholder' => 'Ücretsiz sahiplendirme için uygunluğunuzu yazın.',
            'submit' => 'Sahiplenmek İstiyorum',
            'login_cta' => 'Sahiplenmek İçin Giriş Yap',
        ],
        'Arıyorum' => [
            'heading' => 'Bu ilanla ilgileniyor musun?',
            'reason_placeholder' => 'Aranan kriterlere uygunluğunuzu ve koşullarınızı yazın.',
            'submit' => 'Başvuru Gönder',
            'login_cta' => 'Başvuru İçin Giriş Yap',
        ],
        'Eş Arıyorum' => [
            'heading' => 'Bu ilanla ilgileniyor musun?',
            'reason_placeholder' => 'Eş arama ilanına uygunluğunuzu ve koşullarınızı yazın.',
            'submit' => 'Başvuru Gönder',
            'login_cta' => 'Başvuru İçin Giriş Yap',
        ],
        default => [
            'heading' => 'Bu ilanla ilgileniyor musun?',
            'reason_placeholder' => 'Başvuru gerekçenizi kısaca yazın.',
            'submit' => 'Başvuru Gönder',
            'login_cta' => 'Başvuru İçin Giriş Yap',
        ],
    };
}

function petrova_notify_user(int $userId, string $type, string $title, string $body = '', string $url = ''): void
{
    if ($userId <= 0 || !petrova_storage_uses_mysql()) return;
    $db = petrova_db();
    $stmt = $db->prepare("INSERT INTO notifications (user_id,type,title,body,url) VALUES (?,?,?,?,?)");
    $stmt->bind_param('issss', $userId, $type, $title, $body, $url);
    $stmt->execute();
    $stmt->close();
}

function petrova_user_notifications(string $email, int $limit = 8): array
{
    $userId = petrova_user_id_by_email($email);
    if ($userId <= 0 || !petrova_storage_uses_mysql()) return [];
    $limit = max(1, min(100, $limit));
    $db = petrova_db();
    $stmt = $db->prepare("SELECT id,type,title,body,url,is_read,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC,id DESC LIMIT ?");
    $stmt->bind_param('ii', $userId, $limit);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows ?: [];
}

function petrova_unread_notification_count(string $email): int
{
    $userId = petrova_user_id_by_email($email);
    if ($userId <= 0 || !petrova_storage_uses_mysql()) return 0;
    $db = petrova_db();
    $stmt = $db->prepare("SELECT COUNT(*) AS total FROM notifications WHERE user_id=? AND is_read=FALSE");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $count = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $stmt->close();
    return $count;
}

function petrova_mark_notifications_read(string $email): void
{
    $userId = petrova_user_id_by_email($email);
    if ($userId <= 0 || !petrova_storage_uses_mysql()) return;
    $db = petrova_db();
    $stmt = $db->prepare("UPDATE notifications SET is_read=TRUE, read_at=COALESCE(read_at,NOW()) WHERE user_id=? AND is_read=FALSE");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
}

function petrova_save_adoption_request(array $listing, array $input, string $applicantEmail): array
{
    if (!petrova_storage_uses_mysql()) return ['ok' => false, 'error' => 'Başvuru sistemi için veritabanı bağlantısı gerekir.'];
    $listingId = (int)($listing['id'] ?? 0);
    $applicantId = petrova_user_id_by_email($applicantEmail);
    $ownerId = petrova_listing_owner_user_id($listing);
    if ($listingId <= 0 || $applicantId <= 0 || $ownerId <= 0) return ['ok' => false, 'error' => 'Başvuru sahibi veya ilan sahibi bulunamadı.'];
    if (($listing['status'] ?? '') === 'Sahiplendirildi') return ['ok' => false, 'error' => 'Bu ilan sahiplendirildi olarak işaretlenmiş.'];
    if ($applicantId === $ownerId) return ['ok' => false, 'error' => 'Kendi ilanına başvuru yapamazsın.'];

    $required = ['full_name', 'phone', 'city', 'adoption_reason', 'home_status'];
    foreach ($required as $field) {
        if (trim((string)($input[$field] ?? '')) === '') return ['ok' => false, 'error' => 'Başvuru alanlarını eksiksiz doldur.'];
    }
    $db = petrova_db();
    $exists = $db->prepare("SELECT id FROM adoption_requests WHERE listing_id=? AND applicant_user_id=? AND status='pending' LIMIT 1");
    $exists->bind_param('ii', $listingId, $applicantId);
    $exists->execute();
    if ($exists->get_result()->fetch_assoc()) {
        $exists->close();
        return ['ok' => false, 'error' => 'Bu ilan için bekleyen başvurun zaten var.'];
    }
    $exists->close();

    $fullName = trim((string)$input['full_name']);
    $phone = trim((string)$input['phone']);
    $city = trim((string)$input['city']);
    $reason = trim((string)$input['adoption_reason']);
    $home = trim((string)$input['home_status']);
    $experience = !empty($input['has_pet_experience']) ? 1 : 0;
    $note = trim((string)($input['note'] ?? ''));
    $stmt = $db->prepare("INSERT INTO adoption_requests (listing_id,applicant_user_id,full_name,phone,city,adoption_reason,home_status,has_pet_experience,note) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param('iisssssis', $listingId, $applicantId, $fullName, $phone, $city, $reason, $home, $experience, $note);
    $ok = $stmt->execute();
    $requestId = (int)$db->insert_id;
    $stmt->close();
    if ($ok) petrova_notify_user($ownerId, 'adoption_request', 'Yeni sahiplendirme başvurusu', (string)($listing['name'] ?? 'İlan'), 'index.php?view=dashboard#applications');
    return ['ok' => $ok, 'id' => $requestId, 'error' => $ok ? '' : 'Başvuru kaydedilemedi.'];
}

function petrova_adoption_requests_for_user(string $email): array
{
    $userId = petrova_user_id_by_email($email);
    if ($userId <= 0 || !petrova_storage_uses_mysql()) return [];
    $db = petrova_db();
    $stmt = $db->prepare("SELECT adoption_requests.*, listings.title, listings.user_id AS owner_id, users.email AS applicant_email FROM adoption_requests INNER JOIN listings ON listings.id=adoption_requests.listing_id INNER JOIN users ON users.id=adoption_requests.applicant_user_id WHERE adoption_requests.applicant_user_id=? OR listings.user_id=? ORDER BY adoption_requests.created_at DESC");
    $stmt->bind_param('ii', $userId, $userId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows ?: [];
}

function petrova_update_adoption_request(int $id, string $ownerEmail, string $status): bool
{
    if (!in_array($status, ['accepted', 'rejected'], true) || !petrova_storage_uses_mysql()) return false;
    $ownerId = petrova_user_id_by_email($ownerEmail);
    if ($ownerId <= 0) return false;
    $db = petrova_db();
    $stmt = $db->prepare("UPDATE adoption_requests INNER JOIN listings ON listings.id=adoption_requests.listing_id SET adoption_requests.status=? WHERE adoption_requests.id=? AND listings.user_id=?");
    $stmt->bind_param('sii', $status, $id, $ownerId);
    $stmt->execute();
    $changed = $stmt->affected_rows > 0;
    $stmt->close();
    if ($changed) {
        $app = $db->query("SELECT applicant_user_id FROM adoption_requests WHERE id=" . (int)$id)->fetch_assoc();
        petrova_notify_user((int)($app['applicant_user_id'] ?? 0), 'adoption_status', 'Başvuru durumu güncellendi', $status === 'accepted' ? 'Başvurun kabul edildi.' : 'Başvurun reddedildi.', 'index.php?view=dashboard#applications');
    }
    return $changed;
}

function petrova_send_listing_message(array $listing, string $senderEmail, string $body): array
{
    if (!petrova_storage_uses_mysql()) return ['ok' => false, 'error' => 'Mesajlaşma için veritabanı bağlantısı gerekir.'];
    $senderId = petrova_user_id_by_email($senderEmail);
    $recipientId = petrova_listing_owner_user_id($listing);
    $listingId = (int)($listing['id'] ?? 0);
    $body = trim($body);
    if ($senderId <= 0 || $recipientId <= 0 || $listingId <= 0) return ['ok' => false, 'error' => 'Mesaj alıcısı bulunamadı.'];
    if ($senderId === $recipientId) return ['ok' => false, 'error' => 'Kendi ilanına mesaj gönderemezsin.'];
    if ($body === '') return ['ok' => false, 'error' => 'Mesaj boş olamaz.'];
    if (mb_strlen($body, 'UTF-8') > 1600) return ['ok' => false, 'error' => 'Mesaj çok uzun.'];
    $db = petrova_db();
    $stmt = $db->prepare("INSERT INTO messages (listing_id,sender_user_id,recipient_user_id,body) VALUES (?,?,?,?)");
    $stmt->bind_param('iiis', $listingId, $senderId, $recipientId, $body);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) petrova_notify_user($recipientId, 'message', 'Yeni mesajın var', (string)($listing['name'] ?? 'İlan'), 'pages/messages.php');
    return ['ok' => $ok, 'error' => $ok ? '' : 'Mesaj gönderilemedi.'];
}

function petrova_message_threads(string $email): array
{
    $userId = petrova_user_id_by_email($email);
    if ($userId <= 0 || !petrova_storage_uses_mysql()) return [];
    $db = petrova_db();
    $sql = "SELECT messages.*, listings.title, sender.name AS sender_name, recipient.name AS recipient_name
        FROM messages
        INNER JOIN listings ON listings.id=messages.listing_id
        INNER JOIN users sender ON sender.id=messages.sender_user_id
        INNER JOIN users recipient ON recipient.id=messages.recipient_user_id
        WHERE messages.sender_user_id=? OR messages.recipient_user_id=?
        ORDER BY messages.created_at DESC,messages.id DESC";
    $stmt = $db->prepare($sql);
    $stmt->bind_param('ii', $userId, $userId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $threads = [];
    $unread = [];
    $unreadStmt = $db->prepare("SELECT listing_id,sender_user_id,COUNT(*) AS unread_total FROM messages WHERE recipient_user_id=? AND is_read=FALSE GROUP BY listing_id,sender_user_id");
    $unreadStmt->bind_param('i', $userId);
    $unreadStmt->execute();
    foreach ($unreadStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $unreadRow) {
        $unread[(int)$unreadRow['listing_id'] . ':' . (int)$unreadRow['sender_user_id']] = (int)$unreadRow['unread_total'];
    }
    $unreadStmt->close();
    foreach ($rows as $row) {
        $other = (int)$row['sender_user_id'] === $userId ? (int)$row['recipient_user_id'] : (int)$row['sender_user_id'];
        $key = (int)$row['listing_id'] . ':' . $other;
        if (!isset($threads[$key])) $threads[$key] = array_merge($row, ['other_user_id' => $other, 'thread_key' => $key, 'unread_total' => $unread[$key] ?? 0]);
    }
    return array_values($threads);
}

function petrova_unread_message_count(string $email): int
{
    $userId = petrova_user_id_by_email($email);
    if ($userId <= 0 || !petrova_storage_uses_mysql()) return 0;
    $db = petrova_db();
    $stmt = $db->prepare("SELECT COUNT(*) AS total FROM messages WHERE recipient_user_id=? AND is_read=FALSE");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $total = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    $stmt->close();
    return $total;
}

function petrova_thread_messages(string $email, int $listingId, int $otherUserId): array
{
    $userId = petrova_user_id_by_email($email);
    if ($userId <= 0 || $otherUserId <= 0 || !petrova_storage_uses_mysql()) return [];
    $db = petrova_db();
    $stmt = $db->prepare("SELECT messages.*, users.name AS sender_name FROM messages INNER JOIN users ON users.id=messages.sender_user_id WHERE listing_id=? AND ((sender_user_id=? AND recipient_user_id=?) OR (sender_user_id=? AND recipient_user_id=?)) ORDER BY created_at,id");
    $stmt->bind_param('iiiii', $listingId, $userId, $otherUserId, $otherUserId, $userId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $read = $db->prepare("UPDATE messages SET is_read=TRUE,read_at=COALESCE(read_at,NOW()) WHERE listing_id=? AND sender_user_id=? AND recipient_user_id=? AND is_read=FALSE");
    $read->bind_param('iii', $listingId, $otherUserId, $userId);
    $read->execute();
    $read->close();
    return $rows ?: [];
}

function petrova_reply_thread(string $email, int $listingId, int $otherUserId, string $body): bool
{
    $senderId = petrova_user_id_by_email($email);
    $body = trim($body);
    if ($senderId <= 0 || $otherUserId <= 0 || $listingId <= 0 || $body === '' || !petrova_storage_uses_mysql()) return false;
    $db = petrova_db();
    $stmt = $db->prepare("INSERT INTO messages (listing_id,sender_user_id,recipient_user_id,body) VALUES (?,?,?,?)");
    $stmt->bind_param('iiis', $listingId, $senderId, $otherUserId, $body);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) petrova_notify_user($otherUserId, 'message', 'Yeni mesajın var', 'Sohbette yeni yanıt var.', 'pages/messages.php');
    return $ok;
}
