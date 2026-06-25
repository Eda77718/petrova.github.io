<?php
$infoKicker = 'Sık Sorulan Sorular';
$infoTitle = 'Sahiplendirme akışında en çok sorulanlar.';
$infoIntro = 'İlan oluşturmadan iletişime kadar temel başlıkları burada toparladık.';
$infoSections = [
    [
        'title' => 'İlan vermek ücretli mi?',
        'paragraphs' => ['Mevcut ilan oluşturma akışı ücretsizdir. İlan bilgisinin doğru ve güncel olması ilan sahibinin sorumluluğundadır.'],
    ],
    [
        'title' => 'Fotoğraf ekleyebilir miyim?',
        'paragraphs' => ['Evet. İlan oluştururken birden fazla fotoğraf yükleyebilir, ilan düzenleme ekranından yeni fotoğraf ekleyebilir veya mevcut fotoğrafı kaldırabilirsiniz.'],
    ],
    [
        'title' => 'Güvenli sahiplenme için ne yapmalıyım?',
        'items' => [
            'Hayvanın sağlık durumunu ve bakım rutinini sorun.',
            'İletişim kurduğunuz kişinin temel bilgilerini doğrulayın.',
            'Acele ödeme veya teslimat baskısı gördüğünüzde durun ve bildirim yapın.',
        ],
    ],
];
$infoAside = [
    ['title' => 'Devamı', 'text' => 'Daha ayrıntılı kontrol listesi için Güvenli Sahiplendirme sayfasını kullanın.'],
];
include __DIR__ . '/partials/info-page.php';
