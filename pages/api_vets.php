<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../app/services/GooglePlacesService.php';
require_once __DIR__ . '/../app/settings.php';
require_once __DIR__ . '/../app/vet_store.php';
petrova_require_public_service_available(true);

$lat = isset($_GET['lat']) ? (float)$_GET['lat'] : 39.9334;
$lng = isset($_GET['lng']) ? (float)$_GET['lng'] : 32.8597;
$city = trim((string)($_GET['city'] ?? ''));
$sort = trim((string)($_GET['sort'] ?? 'distance'));

$apiKey = petrova_setting('google_places_api_key') ?: (getenv('GOOGLE_MAPS_API_KEY') ?: getenv('GOOGLE_PLACES_API_KEY') ?: '');
$service = new GooglePlacesService($apiKey);
$query = $city !== '' ? ('veteriner ' . $city) : 'veteriner';
$google = $service->getVeterinarians($lat, $lng, $sort, $query, 10000);

function fetchPlaceDetails(string $placeId, string $apiKey): array {
    if ($placeId === '' || $apiKey === '') return [];
    $url = 'https://maps.googleapis.com/maps/api/place/details/json?' . http_build_query([
        'place_id' => $placeId,
        'fields' => 'opening_hours,formatted_phone_number,website',
        'language' => 'tr',
        'key' => $apiKey
    ]);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    $resp = curl_exec($ch);
    if (curl_errno($ch)) { curl_close($ch); return []; }
    curl_close($ch);
    $json = json_decode((string)$resp, true);
    if (!is_array($json) || ($json['status'] ?? '') !== 'OK') return [];
    return (array)($json['result'] ?? []);
}

if (is_array($google) && !isset($google['error'])) {
    $out = [];
    foreach ($google as $v) {
        $details = fetchPlaceDetails((string)($v['id'] ?? ''), $apiKey);
        $weekday = (array)($details['opening_hours']['weekday_text'] ?? []);
        $todayIndex = (int)date('N') - 1; // 0..6
        $todayHours = $weekday[$todayIndex] ?? '';
        $openNow = $details['opening_hours']['open_now'] ?? ($v['is_open'] ?? null);
        $address = (string)($v['address'] ?? '');
        $parts = array_map('trim', explode(',', $address));
        $cityGuess = $city !== '' ? $city : (count($parts) >= 2 ? $parts[count($parts)-2] : 'Türkiye');
        $districtGuess = count($parts) >= 3 ? $parts[count($parts)-3] : '';
        $out[] = [
            'id' => (string)($v['id'] ?? ''),
            'name' => (string)($v['name'] ?? 'Veteriner'),
            'city' => $cityGuess,
            'district' => $districtGuess,
            'address' => $address,
            'rating' => (float)($v['rating'] ?? 0),
            'review_count' => (int)($v['reviews'] ?? 0),
            'reviews' => (int)($v['reviews'] ?? 0),
            'image' => (string)($v['image'] ?? '../assets/img/no-image.png'),
            'lat' => (float)($v['lat'] ?? 0),
            'lng' => (float)($v['lng'] ?? 0),
            'distance' => (float)($v['distance'] ?? 0),
            'is_open' => is_null($openNow) ? null : (bool)$openNow,
            'today_hours' => (string)$todayHours,
            'weekday_hours' => $weekday,
            'phone' => (string)($details['formatted_phone_number'] ?? ''),
            'website' => (string)($details['website'] ?? ''),
            'is_verified' => true
        ];
    }
    $out = array_values(array_filter($out, fn($vet) => (float)($vet['distance'] ?? 999) <= 10));
    usort($out, fn($a, $b) => ($a['distance'] ?? 999) <=> ($b['distance'] ?? 999));
    echo json_encode(['source' => 'google', 'items' => $out], JSON_UNESCAPED_UNICODE);
    exit;
}

$dbVets = petrova_db_active_vets($lat, $lng, 10);
if ($dbVets) {
    echo json_encode(['source' => 'database', 'items' => $dbVets], JSON_UNESCAPED_UNICODE);
    exit;
}
echo json_encode(['source' => 'local', 'items' => petrova_local_active_vets($lat, $lng, 10)], JSON_UNESCAPED_UNICODE);
