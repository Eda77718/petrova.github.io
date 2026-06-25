<?php
// CLI: php app/fetch_all_vets.php
// Requires env: GOOGLE_MAPS_API_KEY or GOOGLE_PLACES_API_KEY

require_once __DIR__ . '/services/GooglePlacesService.php';
require_once __DIR__ . '/data/turkey_data.php';

$apiKey = getenv('GOOGLE_MAPS_API_KEY') ?: getenv('GOOGLE_PLACES_API_KEY') ?: '';
if ($apiKey === '') {
    fwrite(STDERR, "API key missing. Set GOOGLE_MAPS_API_KEY or GOOGLE_PLACES_API_KEY\n");
    exit(1);
}

$service = new GooglePlacesService($apiKey);
$all = [];

foreach ($turkey_cities as $cityName => $cityData) {
    $lat = (float)($cityData['lat'] ?? 0);
    $lng = (float)($cityData['lng'] ?? 0);
    if (!$lat || !$lng) continue;

    $query = 'veteriner ' . $cityName;
    $rows = $service->getVeterinarians($lat, $lng, 'rating', $query, 50000);
    if (isset($rows['error'])) {
        fwrite(STDERR, "[$cityName] error: {$rows['error']}\n");
        continue;
    }

    foreach ($rows as $v) {
        $id = (string)($v['id'] ?? '');
        if ($id === '') continue;
        $all[$id] = [
            'id' => $id,
            'name' => (string)($v['name'] ?? 'Veteriner'),
            'address' => (string)($v['address'] ?? ''),
            'city' => $cityName,
            'district' => '',
            'lat' => (float)($v['lat'] ?? 0),
            'lng' => (float)($v['lng'] ?? 0),
            'rating' => (float)($v['rating'] ?? 0),
            'reviews' => (int)($v['reviews'] ?? 0),
            'image' => (string)($v['image'] ?? '../assets/img/no-image.png'),
            'is_open' => $v['is_open'] ?? null,
            'is_verified' => true,
            'updated_at' => date('c')
        ];
    }
    echo "Fetched {$cityName}: " . count($rows) . PHP_EOL;
    usleep(250000);
}

$out = array_values($all);
usort($out, fn($a,$b) => ($b['reviews'] <=> $a['reviews']));

$target = __DIR__ . '/data/vets_google_cache.json';
file_put_contents($target, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);

echo "Done. total_unique=" . count($out) . " saved=" . $target . PHP_EOL;
