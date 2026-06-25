<?php
// Real-world Animal Care Data

$care_guides = [
    'köpek' => [
        'title' => 'Köpek Bakım Rehberi',
        'icon' => 'fa-dog',
        'sections' => [
            [
                'title' => 'Beslenme',
                'content' => 'Yaşına ve ırkına uygun, dengeli protein ve vitamin içeren kaliteli mamalar seçilmelidir. Günlük öğün sayısı yavru köpeklerde 3-4, yetişkinlerde ise 2 kez olmalıdır. Taze su her zaman erişilebilir olmalıdır.'
            ],
            [
                'title' => 'Sağlık ve Aşı',
                'content' => 'Düzenli veteriner kontrolleri hayati önem taşır. Karma aşı, kuduz aşısı ve parazit uygulamaları (iç-dış) aksatılmamalıdır. Erken teşhis için iştahsızlık veya halsizlik gibi belirtiler takip edilmelidir.'
            ],
            [
                'title' => 'Eğitim ve Sosyalleşme',
                'content' => 'Temel itaat komutları (otur, bekle, gel) ve tuvalet eğitimi sabırla verilmelidir. Köpeğinizin diğer köpekler ve insanlarla pozitif etkileşim kurması için erken yaşta sosyalleşmesi gerekir.'
            ],
            [
                'title' => 'Hijyen',
                'content' => 'Haftada en az 2-3 kez taranması tüy dökümünü azaltır. Veteriner önerisiyle uygun aralıklarla banyo yaptırılmalı, tırnak ve kulak temizliği düzenli kontrol edilmelidir.'
            ]
        ]
    ],
    'kedi' => [
        'title' => 'Kedi Bakım Rehberi',
        'icon' => 'fa-cat',
        'sections' => [
            [
                'title' => 'Beslenme',
                'content' => 'Etçil oldukları için yüksek proteinli mamalar tercih edilmelidir. Taurin eksikliği kalp sorunlarına yol açabileceğinden mutlaka kediye özel mamalar kullanılmalıdır. Islak mama böbrek sağlığı için destekleyicidir.'
            ],
            [
                'title' => 'Kum Hijyeni',
                'content' => 'Kum kabı her gün temizlenmeli ve koku oluşumunu engellemek için haftalık olarak kumun tamamı değiştirilmelidir. Kediler hijyene çok önem verir, kirli kaplar tuvalet dışı alışkanlıklara sebep olabilir.'
            ],
            [
                'title' => 'Tüy Bakımı',
                'content' => 'Özellikle uzun tüylü kediler günlük taranmalıdır. Bu, tüy yumağı (hairball) oluşumunu engeller. Kediler kendilerini temizlese de düzenli tarama deri sağlığı için kritiktir.'
            ],
            [
                'title' => 'Zihinsel Sağlık',
                'content' => 'Kediler avcı ruhludur. Lazer oyuncaklar, olta oyuncaklar ve tırmalama tahtaları streslerini atmasına yardımcı olur. Evde mutlaka yüksekte durabilecekleri bir alan bulunmalıdır.'
            ]
        ]
    ],
    'kuş' => [
        'title' => 'Kuş Bakım Rehberi',
        'icon' => 'fa-dove',
        'sections' => [
            [
                'title' => 'Kafes Düzeni',
                'content' => 'Kafes, kuşun kanatlarını rahatça açabileceği büyüklükte olmalıdır. Tüneklerin farklı kalınlıklarda olması ayak sağlığı için iyidir. Kafes doğrudan güneş ışığı veya cereyan altında olmamalıdır.'
            ],
            [
                'title' => 'Beslenme Çeşitliliği',
                'content' => 'Sadece yem yetmez. Elma, havuç, maydanoz (az miktarda) gibi taze sebze ve meyveler diyete eklenmelidir. Gaga sağlığı için mutlaka kalamar kemiği bulundurulmalıdır.'
            ],
            [
                'title' => 'Temizlik',
                'content' => 'Kafes altlığı her gün değiştirilmeli, suluklar ve yemlikler sıcak suyla dezenfekte edilmelidir. Kuşunuzun banyo yapması için kafese banyoluk takılabilir.'
            ]
        ]
    ],
    'akvaryum' => [
        'title' => 'Akvaryum Bakım Rehberi',
        'icon' => 'fa-fish',
        'sections' => [
            [
                'title' => 'Su Dengesi',
                'content' => 'Akvaryum suyu haftada %20 oranında dinlendirilmiş suyla değiştirilmelidir. Amonyak ve nitrat seviyeleri test edilmelidir. Isı her balık türü için uygun derecede sabit tutulmalıdır.'
            ],
            [
                'title' => 'Filtreleme',
                'content' => 'Filtreler asla musluk suyunda yıkanmamalıdır; faydalı bakterilerin ölmemesi için akvaryum suyunda durulanmalıdır. Güçlü bir filtreleme sistemi suyun berrak kalmasını sağlar.'
            ]
        ]
    ]
];
?>
