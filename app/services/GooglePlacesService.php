<?php
// app/services/GooglePlacesService.php

class GooglePlacesService {
    private $apiKey;

    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
    }

    /**
     * Google Places API üzerinden veterinerleri çeker, mesafe hesaplar ve sıralar
     */
    public function getVeterinarians($userLat, $userLng, $sortBy = 'distance', $query = 'veteriner', $radius = 10000) {
        if (!$this->apiKey) {
            return ['error' => 'Google Maps API anahtarı eksik.'];
        }

        // 1. API İstek URL'i
        $url = "https://maps.googleapis.com/maps/api/place/textsearch/json?" . http_build_query([
            'query'    => $query,
            'location' => "$userLat,$userLng",
            'radius'   => $radius, 
            'key'      => $this->apiKey,
            'language' => 'tr'
        ]);
        $pages = [];
        $data = $this->requestJson($url);
        if (!$data) return ['error' => 'Google API yanıtı okunamadı.'];
        if (($data['status'] ?? '') !== 'OK' && ($data['status'] ?? '') !== 'ZERO_RESULTS') {
            return ['error' => 'Google API Hatası: ' . ($data['status'] ?? 'UNKNOWN')];
        }
        if (($data['status'] ?? '') === 'ZERO_RESULTS') return [];
        $pages[] = $data;

        for ($i = 0; $i < 2; $i++) {
            $token = $data['next_page_token'] ?? '';
            if (!$token) break;
            sleep(2);
            $nextUrl = "https://maps.googleapis.com/maps/api/place/textsearch/json?" . http_build_query([
                'pagetoken' => $token,
                'key' => $this->apiKey,
                'language' => 'tr'
            ]);
            $data = $this->requestJson($nextUrl);
            if (!$data || ($data['status'] ?? '') !== 'OK') break;
            $pages[] = $data;
        }

        // 3. Sonuçları İşleme
        $results = [];
        foreach ($pages as $page) {
        foreach (($page['results'] ?? []) as $place) {
            $placeLat = $place['geometry']['location']['lat'];
            $placeLng = $place['geometry']['location']['lng'];
            
            $distance = $this->calculateDistance($userLat, $userLng, $placeLat, $placeLng);

            $results[] = [
                'id'            => $place['place_id'],
                'name'          => $place['name'],
                'address'       => $place['formatted_address'],
                'lat'           => $placeLat,
                'lng'           => $placeLng,
                'rating'        => $place['rating'] ?? 0,
                'reviews' => $place['user_ratings_total'] ?? 0,
                'distance'      => round($distance, 2),
                'image'         => isset($place['photos'][0]['photo_reference']) 
                                   ? "https://maps.googleapis.com/maps/api/place/photo?maxwidth=400&photoreference=" . $place['photos'][0]['photo_reference'] . "&key=" . $this->apiKey 
                                   : null,
                'is_open'       => $place['opening_hours']['open_now'] ?? null
            ];
        }
        }

        // 4. Sıralama
        usort($results, function($a, $b) use ($sortBy) {
            if ($sortBy === 'rating') {
                return $b['rating'] <=> $a['rating']; 
            }
            return $a['distance'] <=> $b['distance'];
        });

        return $results;
    }

    public function getVeterinarianDetail($placeId) {
        if (!$this->apiKey || trim((string)$placeId) === '') return [];
        $url = "https://maps.googleapis.com/maps/api/place/details/json?" . http_build_query([
            'place_id' => trim((string)$placeId),
            'fields' => 'place_id,name,formatted_address,formatted_phone_number,website,geometry,rating,user_ratings_total,opening_hours,photos',
            'key' => $this->apiKey,
            'language' => 'tr'
        ]);
        $data = $this->requestJson($url);
        if (!$data || ($data['status'] ?? '') !== 'OK') return [];
        $place = (array)($data['result'] ?? []);
        $hours = (array)($place['opening_hours']['weekday_text'] ?? []);
        $today = $hours[(int)date('N') - 1] ?? '';
        return [
            'id' => (string)($place['place_id'] ?? $placeId),
            'place_id' => (string)($place['place_id'] ?? $placeId),
            'name' => (string)($place['name'] ?? 'Veteriner'),
            'address' => (string)($place['formatted_address'] ?? ''),
            'phone' => (string)($place['formatted_phone_number'] ?? ''),
            'website' => (string)($place['website'] ?? ''),
            'lat' => (float)($place['geometry']['location']['lat'] ?? 0),
            'lng' => (float)($place['geometry']['location']['lng'] ?? 0),
            'rating' => (float)($place['rating'] ?? 0),
            'review_count' => (int)($place['user_ratings_total'] ?? 0),
            'reviews' => (int)($place['user_ratings_total'] ?? 0),
            'is_open' => array_key_exists('open_now', (array)($place['opening_hours'] ?? [])) ? (bool)$place['opening_hours']['open_now'] : null,
            'today_hours' => (string)$today,
            'weekday_hours' => $hours,
            'image' => isset($place['photos'][0]['photo_reference'])
                ? "https://maps.googleapis.com/maps/api/place/photo?maxwidth=800&photoreference=" . $place['photos'][0]['photo_reference'] . "&key=" . $this->apiKey
                : '../assets/img/no-image.png',
            'is_active' => true,
            'source' => 'google',
        ];
    }

    private function requestJson($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $response = curl_exec($ch);
        if (curl_errno($ch)) {
            curl_close($ch);
            return null;
        }
        curl_close($ch);
        $data = json_decode((string)$response, true);
        return is_array($data) ? $data : null;
    }

    private function calculateDistance($lat1, $lon1, $lat2, $lon2) {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}
