<?php
// CLI smoke test: php scripts/smoke-engagement.php

require_once __DIR__ . '/../app/engagement_store.php';
require_once __DIR__ . '/../app/account_tokens.php';
require_once __DIR__ . '/../app/listing_reports.php';

if (!petrova_storage_uses_mysql()) {
    fwrite(STDERR, "MySQL storage is unavailable.\n");
    exit(1);
}

$db = petrova_db();
$db->begin_transaction();
try {
    $suffix = bin2hex(random_bytes(4));
    $owner = petrova_upsert_site_user([
        'name' => 'Smoke Owner',
        'email' => "smoke-owner-{$suffix}@petrova.local",
        'password' => password_hash('SmokePass123!', PASSWORD_DEFAULT),
        'email_verified_at' => date('Y-m-d H:i:s'),
    ]);
    $applicant = petrova_upsert_site_user([
        'name' => 'Smoke Applicant',
        'email' => "smoke-applicant-{$suffix}@petrova.local",
        'password' => password_hash('SmokePass123!', PASSWORD_DEFAULT),
        'email_verified_at' => date('Y-m-d H:i:s'),
    ]);
    if (!$owner || !$applicant) {
        $probe = $db->query("SELECT COUNT(*) AS total FROM users WHERE email LIKE 'smoke-%@petrova.local'")->fetch_assoc();
        throw new RuntimeException('Smoke users could not be created. Owner=' . ($owner ? 'ok' : 'missing') . ' applicant=' . ($applicant ? 'ok' : 'missing') . ' visible smoke rows: ' . (int)($probe['total'] ?? 0) . '.');
    }

    $listingId = petrova_save_listing([
        'name' => 'Smoke Listing',
        'type' => 'dog',
        'breed' => 'Melez',
        'location' => 'Istanbul / Kadikoy',
        'age' => '1-3 Yas',
        'age_group' => 'Genc',
        'gender' => 'Erkek',
        'tag' => 'Sahiplendirme',
        'tag_color' => '#4ECDC4',
        'user_email' => $owner['email'],
        'owner_phone' => '05000000000',
        'desc' => 'Smoke test listing.',
        'status' => 'Yayında',
        'urgent' => true,
        'image' => 'assets/img/no-image.png',
    ]);
    $listing = petrova_find_listing($listingId);
    if (!$listingId || !$listing) throw new RuntimeException('Smoke listing could not be created.');

    $request = petrova_save_adoption_request($listing, [
        'full_name' => 'Smoke Applicant',
        'phone' => '05000000001',
        'city' => 'Istanbul',
        'adoption_reason' => 'Smoke flow.',
        'home_status' => 'Apartman',
        'has_pet_experience' => '1',
        'note' => 'Rollback test.',
    ], $applicant['email']);
    $message = petrova_send_listing_message($listing, $applicant['email'], 'Smoke message.');
    $firstReport = petrova_save_listing_report(['listing_id' => $listingId, 'reporter_email' => $applicant['email'], 'reason' => 'Spam', 'details' => 'Smoke report.']);
    $secondReport = petrova_save_listing_report(['listing_id' => $listingId, 'reporter_email' => $applicant['email'], 'reason' => 'Spam', 'details' => 'Duplicate smoke report.']);
    petrova_notify_user((int)$applicant['id'], 'admin', 'Smoke notification');
    $token = petrova_store_account_token('password_resets', (int)$applicant['id'], 5);

    if (empty($request['ok']) || empty($message['ok']) || empty($firstReport['ok']) || !empty($secondReport['ok']) || $token === '') {
        throw new RuntimeException('Engagement write flow failed.');
    }
    if (!petrova_adoption_requests_for_user($owner['email']) || !petrova_message_threads($owner['email']) || !petrova_user_notifications($applicant['email'])) {
        throw new RuntimeException('Engagement read flow failed.');
    }
    echo "Engagement smoke OK: adoption, message, notification, report duplicate guard, token.\n";
    $db->rollback();
} catch (Throwable $error) {
    $db->rollback();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
