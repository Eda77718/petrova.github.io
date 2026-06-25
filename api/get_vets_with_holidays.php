<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../app/settings.php';
require_once __DIR__ . '/../app/vet_store.php';
require_once __DIR__ . '/../app/services/GooglePlacesService.php';
require_once __DIR__ . '/../app/utils/holidays.php';

petrova_require_public_service_available(true);
$lat = isset($_GET['lat']) ? (float)$_GET['lat'] : 0;
$lng = isset($_GET['lng']) ? (float)$_GET['lng'] : 0;
if (!$lat || !$lng) {
    http_response_code(422);
    echo json_encode(['error' => 'Konum bilgisi (lat, lng) eksik.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$apiKey = petrova_setting('google_places_api_key') ?: (getenv('GOOGLE_MAPS_API_KEY') ?: getenv('GOOGLE_PLACES_API_KEY') ?: '');
$google = (new GooglePlacesService($apiKey))->getVeterinarians($lat, $lng, 'distance', 'veteriner', 10000);
$vets = is_array($google) && !isset($google['error'])
    ? array_values(array_filter($google, fn($vet) => (float)($vet['distance'] ?? 999) <= 10))
    : (petrova_db_active_vets($lat, $lng, 10) ?: petrova_local_active_vets($lat, $lng, 10));
$holiday = isTodayHoliday();
echo json_encode([
    'status' => 'success',
    'today_holiday' => $holiday ?: null,
    'holiday_warning' => $holiday ? "Bugün {$holiday} nedeniyle bazı kliniklerin saatleri değişebilir." : null,
    'total_found' => count($vets),
    'results' => $vets,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
