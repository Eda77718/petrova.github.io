<?php
$infoKicker = 'Kullanım Şartları';
$infoTitle = 'Platform güvenliği ortak sorumluluktur.';
$infoIntro = 'Petrova kullanımı, doğru bilgi paylaşımı ve hayvan refahını gözeten davranış kurallarıyla yürür.';
$infoSections = [
    [
        'title' => 'İlan kuralları',
        'items' => [
            'Yanıltıcı, yasa dışı veya üçüncü kişiyi taklit eden ilan yayınlanamaz.',
            'Fotoğraf ve açıklamalar ilan verilen hayvana ait ve güncel olmalıdır.',
            'Ücret, bağış veya masraf talepleri açıkça belirtilmelidir.',
        ],
    ],
    [
        'title' => 'İletişim kuralları',
        'items' => [
            'Kişisel bilgileri gereksiz yere yaymayın.',
            'Hakaret, baskı, tehdit veya spam içerikli iletişim kurmayın.',
            'Şüpheli ödeme veya teslimat taleplerini doğrulamadan işlem yapmayın.',
        ],
    ],
    [
        'title' => 'Yönetim hakkı',
        'paragraphs' => [
            'Platform yönetimi güvenlik, mevzuat veya topluluk kuralları nedeniyle ilanları inceleyebilir, pasife alabilir veya kaldırabilir.',
        ],
    ],
];
$infoAside = [
    ['title' => 'Öneri', 'text' => 'Sahiplendirme öncesinde sağlık kayıtlarını, yaşam koşullarını ve iletişim bilgilerini karşılıklı doğrulayın.'],
];
include __DIR__ . '/partials/info-page.php';
