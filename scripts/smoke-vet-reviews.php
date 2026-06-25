<?php
// CLI smoke test: php scripts/smoke-vet-reviews.php

require_once __DIR__ . '/../app/vet_store.php';

if (!petrova_storage_uses_mysql()) {
    fwrite(STDERR, "MySQL storage is unavailable.\n");
    exit(1);
}

$db = petrova_db();
$db->begin_transaction();
try {
    $suffix = bin2hex(random_bytes(4));
    $user = petrova_upsert_site_user([
        'name' => 'Vet Smoke Reviewer',
        'email' => "vet-smoke-{$suffix}@petrova.local",
        'password' => password_hash('SmokePass123!', PASSWORD_DEFAULT),
        'email_verified_at' => date('Y-m-d H:i:s'),
    ]);
    if (!$user) throw new RuntimeException('Review smoke user could not be created.');

    $name = 'Vet Smoke Clinic ' . $suffix;
    $lat = 39.9334;
    $lng = 32.8597;
    $insert = $db->prepare("INSERT INTO veterinarians (name,address,is_active,latitude,longitude,today_hours) VALUES (?,?,TRUE,?,?,?)");
    $address = 'Smoke address';
    $hours = '09:00-18:00';
    $insert->bind_param('ssdds', $name, $address, $lat, $lng, $hours);
    $insert->execute();
    $vetId = (int)$db->insert_id;
    $insert->close();
    if ($vetId <= 0) throw new RuntimeException('Review smoke veterinarian could not be created.');

    $saved = petrova_save_vet_review($vetId, (string)$user['email'], 5, 'Smoke review body.');
    $reviews = petrova_vet_reviews($vetId);
    $stats = petrova_vet_reviews_map()[$vetId] ?? [];
    if (empty($saved['ok']) || count($reviews) !== 1 || (float)($stats['rating'] ?? 0) !== 5.0 || (int)($stats['review_count'] ?? 0) !== 1) {
        throw new RuntimeException('Review smoke flow failed.');
    }
    echo "Vet review smoke OK: active vet, review write, rating aggregate.\n";
    $db->rollback();
} catch (Throwable $error) {
    $db->rollback();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
