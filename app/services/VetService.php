<?php
// app/services/VetService.php

class VetService {
    private $apiKey;

    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
    }

    /**
     * Google Places üzerinden veterinerleri çeker ve sıralar
     */
    public function fetchVets($userLat, $userLng, $sortBy = 'distance') {
        if (!$this->apiKey) {
            return ['error' => 'API Anahtarı bulunamadı.'];
        }

        // Google Places Text Search API
        $url = "https://maps.googleapis.com/maps/api/place/textsearch/json?" . http_build_query([
            'query'    => 'veteriner',
            'location' => "$userLat,$userLng",
            'radius'   => 10000, // 10km çap
            'key'      => $this->apiKey,
            'language' => 'tr'
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);

        if ($data['status'] !== 'OK' && $data['status'] !== 'ZERO_RESULTS') {
            return ['error' => 'Google API Hatası: ' . $data['status']];
        }

        $vets = [];
        foreach ($data['results'] as $item) {
            $vLat = $item['geometry']['location']['lat'];
            $vLng = $item['geometry']['location']['lng'];
            $placeId = $item['place_id'];
            
            $distance = $this->calculateDistance($userLat, $userLng, $vLat, $vLng);

            // Haftalık çalışma saatleri için Detay Sorgusu (Place Details)
            $detailsUrl = "https://maps.googleapis.com/maps/api/place/details/json?" . http_build_query([
                'place_id' => $placeId,
                'fields'   => 'opening_hours',
                'key'      => $this->apiKey,
                'language' => 'tr'
            ]);
            
            $detailsResponse = file_get_contents($detailsUrl);
            $detailsData = json_decode($detailsResponse, true);
            $weeklyHours = $detailsData['result']['opening_hours']['weekday_text'] ?? ['Çalışma saatleri belirtilmemiş'];

            $vets[] = [
                'id'      => $placeId,
                'name'    => $item['name'],
                'address' => $item['formatted_address'],
                'rating'  => $item['rating'] ?? 0,
                'reviews' => $item['user_ratings_total'] ?? 0,
                'lat'     => $vLat,
                'lng'     => $vLng,
                'is_open' => $item['opening_hours']['open_now'] ?? null,
                'weekly_hours' => $weeklyHours, // 7 günlük detaylı saatler
                'distance'=> round($distance, 2)
            ];
        }

        // Sıralama
        usort($vets, function($a, $b) use ($sortBy) {
            if ($sortBy === 'rating') {
                return $b['rating'] <=> $a['rating'];
            }
            return $a['distance'] <=> $b['distance'];
        });

        return $vets;
    }

    /**
     * Haversine Formülü
     */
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
