<?php
$infoKicker = 'İletişim';
$infoTitle = 'Soru, öneri ve bildirimler için buradayız.';
$infoIntro = 'İlan güvenliği, içerik düzeltmesi veya iş birliği taleplerini aşağıdaki kanallardan iletebilirsiniz.';
$infoSections = [
    [
        'title' => 'İletişim kanalları',
        'items' => [
            'E-posta: destek@petrova.local',
            'İlan bildirimi: ilan detayındaki bildirim akışını kullanın.',
            'Acil sağlık durumları: doğrudan en yakın veteriner hekime başvurun.',
        ],
    ],
    [
        'title' => 'Mesajınızda bulunması iyi olur',
        'items' => [
            'İlan bağlantısı veya ilan numarası',
            'Sorunun kısa açıklaması',
            'Gerekliyse ekran görüntüsü ve geri dönüş e-postası',
        ],
    ],
];
$infoAside = [
    ['title' => 'Yanıt süresi', 'text' => 'Platform yönetimi talepleri önem sırasına göre değerlendirir.'],
    ['title' => 'Gizlilik', 'text' => 'Kişisel bilgilerinizi yalnızca gerekli olduğu ölçüde paylaşın.'],
];
include __DIR__ . '/partials/info-page.php';
