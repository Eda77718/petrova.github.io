<?php
// app/config.php
require_once __DIR__ . '/url.php';
require_once __DIR__ . '/settings.php';

$site_name = petrova_setting('site_name', 'Petrova');
$tagline = petrova_setting('tagline', 'Can Dostunuz İçin En İyisi');

require_once __DIR__ . '/data/turkey_data.php';
require_once __DIR__ . '/location_helper.php';

// Türkiye'nin 81 ili — plaka kodu sırası (01–81), ilçeler turkey_data.php içinde
$provinces = petrova_provinces_ordered();

// Sample Pet Data
$pets = [
    [
        'id' => 1,
        'name' => 'Şanslı',
        'type' => 'dog',
        'breed' => 'Golden Retriever',
        'location' => 'İstanbul / Beşiktaş',
        'age' => '2 Yaşında',
        'gender' => 'Erkek',
        'tag' => 'Sahiplendirme',
        'tag_color' => '#4ECDC4',
        'verified' => true,
        'image' => 'assets/img/no-image.png',
        'desc' => 'Çok oyuncu, temel itaat eğitimlerini almış, çocuklarla arası harika bir dost.'
    ],
    [
        'id' => 2,
        'name' => 'Mavi',
        'type' => 'cat',
        'breed' => 'British Shorthair',
        'location' => 'Ankara / Çankaya',
        'age' => '6 Aylık',
        'gender' => 'Dişi',
        'tag' => 'Ücretsiz',
        'tag_color' => '#FF6B6B',
        'verified' => true,
        'image' => 'assets/img/no-image.png',
        'desc' => 'Sakin mizaçlı, aşıları tamamlanmış, kum eğitimi olan bir prenses.'
    ]
];
