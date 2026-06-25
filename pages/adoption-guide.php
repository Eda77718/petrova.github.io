<?php
$infoKicker = 'Güvenli Sahiplendirme';
$infoTitle = 'İyi eşleşme, iyi hazırlıkla başlar.';
$infoIntro = 'Sahiplenme kararını hızlı değil dikkatli verin. Bu kontrol listesi ilk görüşmeden teslim sonrasına kadar temel adımları toplar.';
$infoSections = [
    [
        'title' => 'Görüşmeden önce',
        'items' => [
            'Yaşam alanınızın tür, yaş ve enerji düzeyine uygunluğunu değerlendirin.',
            'Mama, veteriner, bakım ve zaman maliyetini planlayın.',
            'İlanda eksik kalan sağlık, aşı, kısırlaştırma ve davranış bilgilerini sorun.',
        ],
    ],
    [
        'title' => 'Teslim sırasında',
        'items' => [
            'Sağlık karnesi ve varsa mikroçip bilgilerini kontrol edin.',
            'İletişim ve devir koşullarını yazılı hale getirin.',
            'Hayvanı stresini artırmayacak taşıma ekipmanıyla güvenli şekilde alın.',
        ],
    ],
    [
        'title' => 'İlk günler',
        'items' => [
            'Sessiz bir uyum alanı hazırlayın.',
            'Beslenme değişimini kademeli yapın.',
            'Veteriner kontrolünü geciktirmeyin ve davranış değişikliklerini izleyin.',
        ],
    ],
];
$infoAside = [
    ['title' => 'Uyarı', 'text' => 'Acil karar baskısı, belirsiz ödeme talebi veya sağlık bilgisinin saklanması risk işaretidir.'],
    ['title' => 'Sözleşme', 'text' => 'Tarafların sorumluluklarını yazılı kayda almak yanlış anlaşılmaları azaltır.'],
];
include __DIR__ . '/partials/info-page.php';
