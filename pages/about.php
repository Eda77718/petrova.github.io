<?php
$infoKicker = 'Hakkımızda';
$infoTitle = 'Can dostlar için daha düzenli bir buluşma alanı.';
$infoIntro = 'Petrova; sahiplendirme ilanlarını, bakım bilgisini ve veteriner aramasını tek akışta toplamak için hazırlanmış bir platformdur.';
$infoSections = [
    [
        'title' => 'Amacımız',
        'paragraphs' => [
            'Sahiplendirme sürecinde ilan sahibinin, sahiplenmek isteyen kişinin ve hayvanın ihtiyacını aynı anda gözeten açık bir deneyim kurmak istiyoruz.',
            'İlan bilgilerini düzenli tutmak, güvenli iletişimi teşvik etmek ve kullanıcıyı bakım konusunda yalnız bırakmamak bu yaklaşımın merkezindedir.',
        ],
    ],
    [
        'title' => 'Nasıl çalışır?',
        'items' => [
            'Üyeler temel bilgileriyle ilan oluşturur ve fotoğraflarını ekler.',
            'İlan detayında konum, yaş, cinsiyet ve iletişim bilgisi görünür.',
            'Bakım rehberi, veteriner listesi ve güvenli sahiplendirme notları süreci destekler.',
        ],
    ],
];
$infoAside = [
    ['title' => 'Öncelik', 'text' => 'Hayvan refahı ve doğru bilgilendirme, hızlı işlemden daha önemlidir.'],
    ['title' => 'Topluluk', 'text' => 'Şüpheli ilanları ve uygunsuz iletişimi bildirmek güvenli alanı güçlendirir.'],
];
include __DIR__ . '/partials/info-page.php';
