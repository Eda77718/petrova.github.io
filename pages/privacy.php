<?php
$infoKicker = 'KVKK ve Gizlilik';
$infoTitle = 'Veri kullanımında açık ve ölçülü davranırız.';
$infoIntro = 'Bu metin Petrova içinde işlenen hesap, ilan ve iletişim verilerinin hangi amaçlarla kullanıldığını özetler.';
$infoSections = [
    [
        'title' => 'İşlenen bilgiler',
        'items' => [
            'Hesap oluştururken verilen ad, e-posta, telefon ve şehir bilgileri',
            'İlan başlığı, açıklaması, konumu, fotoğrafları ve iletişim bilgileri',
            'Güvenlik ve hata ayıklama için sınırlı oturum ve teknik kayıtlar',
        ],
    ],
    [
        'title' => 'Kullanım amaçları',
        'paragraphs' => [
            'Veriler hesap yönetimi, ilan yayınlama, kötüye kullanımı önleme ve kullanıcıya ilgili hizmetleri sunma amacıyla işlenir.',
            'Şifreler düz metin olarak tutulmaz; doğrulama için hash değerleri kullanılır.',
        ],
    ],
    [
        'title' => 'Haklarınız',
        'items' => [
            'Veriniz hakkında bilgi isteme',
            'Yanlış veya eksik bilgilerin düzeltilmesini talep etme',
            'Uygun koşullarda silme veya işlemeyi sınırlandırma talebi iletme',
        ],
    ],
];
$infoAside = [
    ['title' => 'Not', 'text' => 'Canlı yayın öncesinde bu metin hukuki danışmanlıkla kesinleştirilmelidir.'],
];
include __DIR__ . '/partials/info-page.php';
