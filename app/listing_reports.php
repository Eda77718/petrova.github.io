<?php

require_once __DIR__ . '/user_store.php';
require_once __DIR__ . '/store.php';

function petrova_listing_reports_file(): string
{
    return __DIR__ . '/data/listing_reports.json';
}

function petrova_save_listing_report(array $report): array
{
    if (petrova_storage_uses_mysql()) {
        $db = petrova_db();
        $listingId = (int)($report['listing_id'] ?? 0);
        $email = petrova_normalize_email((string)($report['reporter_email'] ?? ''));
        $user = petrova_find_site_user($email);
        $userId = isset($user['id']) ? (int)$user['id'] : 0;
        if ($userId <= 0) return ['ok' => false, 'error' => 'Şikayet için giriş yapmalısın.'];
        $reason = trim((string)($report['reason'] ?? ''));
        $details = trim((string)($report['details'] ?? ''));
        $duplicate = $db->prepare("SELECT id FROM listing_reports WHERE listing_id=? AND reporter_user_id=? LIMIT 1");
        $duplicate->bind_param('ii', $listingId, $userId);
        $duplicate->execute();
        if ($duplicate->get_result()->fetch_assoc()) {
            $duplicate->close();
            return ['ok' => false, 'error' => 'Bu ilanı daha önce şikayet ettin.'];
        }
        $duplicate->close();
        $stmt = $db->prepare("INSERT INTO listing_reports (listing_id,reporter_user_id,reporter_email,reason,details) VALUES (?,?,?,?,?)");
        $stmt->bind_param('iisss', $listingId, $userId, $email, $reason, $details);
        $stmt->execute();
        $stmt->close();
        $threshold = $db->prepare("SELECT COUNT(*) AS total FROM listing_reports WHERE listing_id=? AND status='new'");
        $threshold->bind_param('i', $listingId);
        $threshold->execute();
        $count = (int)($threshold->get_result()->fetch_assoc()['total'] ?? 0);
        $threshold->close();
        if ($count >= 3) {
            $hide = $db->prepare("UPDATE listings SET status='passive', passive_reason='Şikayet eşiği aşıldı' WHERE id=? AND status='live'");
            $hide->bind_param('i', $listingId);
            $hide->execute();
            $hide->close();
        }
        return ['ok' => true, 'error' => ''];
    }

    $reports = petrova_read_json(petrova_listing_reports_file());
    $reports[] = [
        'id' => count($reports) + 1,
        'listing_id' => (int)($report['listing_id'] ?? 0),
        'reporter_email' => petrova_normalize_email((string)($report['reporter_email'] ?? '')),
        'reason' => trim((string)($report['reason'] ?? '')),
        'details' => trim((string)($report['details'] ?? '')),
        'status' => 'Yeni',
        'created_at' => date('c'),
    ];
    petrova_write_json(petrova_listing_reports_file(), $reports);
    return ['ok' => true, 'error' => ''];
}

function petrova_get_listing_reports(): array
{
    if (!petrova_storage_uses_mysql()) return petrova_read_json(petrova_listing_reports_file());

    $db = petrova_db();
    $reports = [];
    $result = $db->query("SELECT listing_reports.*, users.name AS reporter_name, listings.title AS listing_title FROM listing_reports LEFT JOIN users ON users.id=listing_reports.reporter_user_id LEFT JOIN listings ON listings.id=listing_reports.listing_id ORDER BY listing_reports.created_at DESC, listing_reports.id DESC");
    while ($result && ($row = $result->fetch_assoc())) {
        $reports[] = [
            'id' => (int)$row['id'],
            'listing_id' => (int)$row['listing_id'],
            'reporter_email' => (string)($row['reporter_email'] ?? ''),
            'reporter_name' => (string)($row['reporter_name'] ?? ''),
            'listing_title' => (string)($row['listing_title'] ?? ''),
            'reason' => (string)$row['reason'],
            'details' => (string)($row['details'] ?? ''),
            'status' => match ((string)$row['status']) { 'reviewed' => 'İncelendi', 'closed' => 'Kapandı', default => 'Yeni' },
            'created_at' => (string)$row['created_at'],
        ];
    }
    return $reports;
}
