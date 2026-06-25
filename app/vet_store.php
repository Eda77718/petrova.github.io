<?php

require_once __DIR__ . '/store.php';
require_once __DIR__ . '/user_store.php';

function petrova_vet_distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earth = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function petrova_vet_reviews_map(): array
{
    if (!petrova_storage_uses_mysql()) return [];
    $map = [];
    $result = petrova_db()->query("SELECT veterinarian_id, ROUND(AVG(rating),2) AS rating, COUNT(*) AS review_count FROM vet_reviews GROUP BY veterinarian_id");
    while ($result && ($row = $result->fetch_assoc())) {
        $map[(int)$row['veterinarian_id']] = [
            'rating' => (float)($row['rating'] ?? 0),
            'review_count' => (int)($row['review_count'] ?? 0),
        ];
    }
    return $map;
}

function petrova_vet_reviews(int $vetId): array
{
    if ($vetId <= 0 || !petrova_storage_uses_mysql()) return [];
    $db = petrova_db();
    $stmt = $db->prepare("SELECT vet_reviews.rating,vet_reviews.comment,vet_reviews.created_at,users.name FROM vet_reviews LEFT JOIN users ON users.id=vet_reviews.user_id WHERE vet_reviews.veterinarian_id=? ORDER BY vet_reviews.created_at DESC,vet_reviews.id DESC");
    $stmt->bind_param('i', $vetId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows ?: [];
}

function petrova_save_vet_review(int $vetId, string $email, int $rating, string $comment): array
{
    $user = petrova_find_site_user($email);
    $userId = (int)($user['id'] ?? 0);
    $comment = trim($comment);
    if (!petrova_storage_uses_mysql() || $vetId <= 0 || $userId <= 0) return ['ok' => false, 'error' => 'Yorum için giriş yapmalısın.'];
    if ($rating < 1 || $rating > 5 || $comment === '') return ['ok' => false, 'error' => 'Puan ve yorum zorunludur.'];
    $db = petrova_db();
    $active = $db->prepare("SELECT id FROM veterinarians WHERE id=? AND is_active=1 LIMIT 1");
    $active->bind_param('i', $vetId);
    $active->execute();
    if (!$active->get_result()->fetch_assoc()) {
        $active->close();
        return ['ok' => false, 'error' => 'Aktif veteriner kaydı bulunamadı.'];
    }
    $active->close();
    $stmt = $db->prepare("INSERT INTO vet_reviews (veterinarian_id,user_id,rating,comment) VALUES (?,?,?,?)");
    $stmt->bind_param('iiis', $vetId, $userId, $rating, $comment);
    $ok = $stmt->execute();
    $stmt->close();
    return ['ok' => $ok, 'error' => $ok ? '' : 'Yorum kaydedilemedi.'];
}

function petrova_db_active_vets(float $lat, float $lng, float $maxKm = 10): array
{
    if (!petrova_storage_uses_mysql()) return [];
    $db = petrova_db();
    $items = [];
    $reviews = petrova_vet_reviews_map();
    $result = $db->query("SELECT v.*, c.name AS city_name, d.name AS district_name FROM veterinarians v LEFT JOIN cities c ON c.id=v.city_id LEFT JOIN districts d ON d.id=v.district_id WHERE v.is_active=1");
    while ($result && ($row = $result->fetch_assoc())) {
        $vLat = (float)($row['latitude'] ?? 0);
        $vLng = (float)($row['longitude'] ?? 0);
        if ($vLat === 0.0 || $vLng === 0.0) continue;
        $distance = petrova_vet_distance_km($lat, $lng, $vLat, $vLng);
        if ($distance > $maxKm) continue;
        $id = (int)$row['id'];
        $review = $reviews[$id] ?? ['rating' => 0, 'review_count' => 0];
        $items[] = [
            'id' => $id,
            'place_id' => (string)($row['place_id'] ?? ''),
            'name' => (string)($row['name'] ?? 'Veteriner'),
            'city' => (string)($row['city_name'] ?? ''),
            'district' => (string)($row['district_name'] ?? ''),
            'address' => (string)($row['address'] ?? ''),
            'phone' => (string)($row['phone'] ?? ''),
            'image' => (string)($row['image_url'] ?? '../assets/img/no-image.png'),
            'lat' => $vLat,
            'lng' => $vLng,
            'distance' => round($distance, 2),
            'rating' => (float)$review['rating'],
            'review_count' => (int)$review['review_count'],
            'reviews' => (int)$review['review_count'],
            'is_open' => isset($row['is_open']) ? (bool)$row['is_open'] : null,
            'today_hours' => (string)($row['today_hours'] ?? ''),
            'opening_hours' => json_decode((string)($row['opening_hours_json'] ?? '[]'), true) ?: [],
            'is_active' => true,
        ];
    }
    usort($items, fn($a, $b) => $a['distance'] <=> $b['distance']);
    return $items;
}

function petrova_local_active_vets(?float $lat = null, ?float $lng = null, float $maxKm = 10): array
{
    require __DIR__ . '/data/data_vets.php';
    $items = [];
    foreach ($veterinarians as $vet) {
        if (array_key_exists('is_active', $vet) && empty($vet['is_active'])) continue;
        $vet['is_active'] = true;
        $vet['review_count'] = 0;
        $vet['reviews'] = 0;
        $vet['rating'] = 0;
        $vet['is_open'] = $vet['open_24h'] ?? null;
        $vet['today_hours'] = !empty($vet['open_24h']) ? '24 Saat Açık' : 'Saat bilgisi yok';
        if ($lat !== null && $lng !== null) {
            $vet['distance'] = round(petrova_vet_distance_km($lat, $lng, (float)$vet['lat'], (float)$vet['lng']), 2);
            if ($vet['distance'] > $maxKm) continue;
        }
        $items[] = $vet;
    }
    if ($lat !== null && $lng !== null) usort($items, fn($a, $b) => ($a['distance'] ?? 9999) <=> ($b['distance'] ?? 9999));
    return $items;
}

function petrova_find_active_vet(string $id): ?array
{
    if ($id === '') return null;
    if (ctype_digit($id) && petrova_storage_uses_mysql()) {
        foreach (petrova_db_active_vets(39.0, 35.0, 2000) as $vet) {
            if ((string)($vet['id'] ?? '') === $id) return $vet + ['source' => 'database'];
        }
        $db = petrova_db();
        $numericId = (int)$id;
        $stmt = $db->prepare("SELECT id FROM veterinarians WHERE id=? LIMIT 1");
        $stmt->bind_param('i', $numericId);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        if ($exists) return null;
    }
    if (ctype_digit($id)) {
        foreach (petrova_local_active_vets() as $vet) {
            if ((string)($vet['id'] ?? '') === $id) return $vet + ['source' => 'local'];
        }
    }
    return null;
}
