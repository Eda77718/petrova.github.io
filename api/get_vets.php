<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../app/settings.php';
require_once __DIR__ . '/../app/vet_store.php';
require_once __DIR__ . '/../app/services/GooglePlacesService.php';

petrova_require_public_service_available(true);
$lat = isset($_GET['lat']) ? (float)$_GET['lat'] : 0;
$lng = isset($_GET['lng']) ? (float)$_GET['lng'] : 0;
if (!$lat || !$lng) {
    http_response_code(422);
    echo json_encode(['error' => 'Koordinat bilgisi (lat, lng) eksik.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$apiKey = petrova_setting('google_places_api_key') ?: (getenv('GOOGLE_MAPS_API_KEY') ?: getenv('GOOGLE_PLACES_API_KEY') ?: '');
$google = (new GooglePlacesService($apiKey))->getVeterinarians($lat, $lng, 'distance', 'veteriner', 10000);
if (is_array($google) && !isset($google['error'])) {
    $google = array_values(array_filter($google, fn($vet) => (float)($vet['distance'] ?? 999) <= 10));
    echo json_encode($google, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$items = petrova_db_active_vets($lat, $lng, 10);
echo json_encode($items ?: petrova_local_active_vets($lat, $lng, 10), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
