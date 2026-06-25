<?php
// app/data/data_breeds.php - Professional Grade Breed Database (Petcim Verified)

$breeds = [
    // DOGS
    [
        'id' => 1,
        'type' => 'dog',
        'name' => 'Golden Retriever',
        'origin' => 'İskoçya',
        'lifespan' => '10-12 Yıl',
        'weight' => '25 - 34 kg',
        'height' => '51 - 61 cm',
        'description' => 'Dünyanın en popüler aile köpeklerinden biridir. Sabırlı, nazik ve çok zekidirler. Sahiplerini mutlu etmeye çok isteklidirler.',
        'image' => 'https://images.unsplash.com/photo-1552053831-71594a27632d?w=500',
        'stats' => [
            'Popülarite' => 10,
            'Zeka' => 8,
            'Çocuklarla Arası' => 10,
            'Bakım İhtiyacı' => 8,
            'Oyunculuk' => 8,
            'Eğitilebilirlik' => 10,
            'Egzersiz İhtiyacı' => 10,
            'Köpeklerle Arası' => 9,
            'Koruyuculuk' => 5
        ]
    ],
    [
        'id' => 2,
        'type' => 'dog',
        'name' => 'Toy Poodle',
        'origin' => 'Fransa',
        'lifespan' => '12-15 Yıl',
        'weight' => '3 - 6 kg',
        'height' => '24 - 28 cm',
        'description' => 'Son derece zeki ve enerjiktirler. Tüy dökmemeleri nedeniyle alerjisi olanlar için idealdirler.',
        'image' => 'https://images.unsplash.com/photo-1591768575198-88dac53fbd0a?w=500',
        'stats' => [
            'Popülarite' => 10,
            'Zeka' => 9,
            'Çocuklarla Arası' => 6,
            'Bakım İhtiyacı' => 9,
            'Oyunculuk' => 8,
            'Eğitilebilirlik' => 9,
            'Egzersiz İhtiyacı' => 3,
            'Köpeklerle Arası' => 7,
            'Koruyuculuk' => 9
        ]
    ],
    [
        'id' => 3,
        'type' => 'dog',
        'name' => 'Pomeranian (Boo)',
        'origin' => 'Almanya',
        'lifespan' => '12-16 Yıl',
        'weight' => '1 - 3 kg',
        'height' => '18 - 30 cm',
        'description' => 'Küçük boyutlarına rağmen oldukça cesur ve meraklıdırlar. Canlı bir kişiliğe ve yoğun tüy yapısına sahiptirler.',
        'image' => 'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=500',
        'stats' => [
            'Popülarite' => 10,
            'Zeka' => 9,
            'Çocuklarla Arası' => 4,
            'Bakım İhtiyacı' => 8,
            'Oyunculuk' => 6,
            'Eğitilebilirlik' => 7,
            'Egzersiz İhtiyacı' => 4,
            'Köpeklerle Arası' => 5,
            'Koruyuculuk' => 8
        ]
    ],
    [
        'id' => 4,
        'type' => 'dog',
        'name' => 'Pug',
        'origin' => 'Çin',
        'lifespan' => '12-15 Yıl',
        'weight' => '6 - 9 kg',
        'height' => '25 - 33 cm',
        'description' => 'Komik, oyuncu ve oldukça sosyaldirler. Sahipleriyle vakit geçirmeye bayılan mükemmel bir ev arkadaşıdırlar.',
        'image' => 'https://images.unsplash.com/photo-1517423440428-a5a00ad493e8?w=500',
        'stats' => [
            'Popülarite' => 9,
            'Zeka' => 7,
            'Çocuklarla Arası' => 8,
            'Bakım İhtiyacı' => 7,
            'Oyunculuk' => 5,
            'Eğitilebilirlik' => 4,
            'Egzersiz İhtiyacı' => 2,
            'Köpeklerle Arası' => 10,
            'Koruyuculuk' => 5
        ]
    ],
    [
        'id' => 5,
        'type' => 'dog',
        'name' => 'Alman Çoban Köpeği',
        'origin' => 'Almanya',
        'lifespan' => '9-13 Yıl',
        'weight' => '30 - 40 kg',
        'height' => '55 - 65 cm',
        'description' => 'Çok yönlü, zeki ve sadık bir ırktır. İyi eğitildiklerinde mükemmel birer koruma ve aile köpeği olurlar.',
        'image' => 'https://images.unsplash.com/photo-1589941013453-ec89f33b5e95?w=500',
        'stats' => [
            'Popülarite' => 10,
            'Zeka' => 10,
            'Çocuklarla Arası' => 9,
            'Bakım İhtiyacı' => 7,
            'Oyunculuk' => 7,
            'Eğitilebilirlik' => 10,
            'Egzersiz İhtiyacı' => 9,
            'Köpeklerle Arası' => 6,
            'Koruyuculuk' => 10
        ]
    ],
    [
        'id' => 6,
        'type' => 'dog',
        'name' => 'Çin Aslanı (Chow Chow)',
        'origin' => 'Çin',
        'lifespan' => '9-15 Yıl',
        'weight' => '20 - 32 kg',
        'height' => '46 - 56 cm',
        'description' => 'Mavi dilleri ve aslan yelesine benzeyen tüyleriyle tanınırlar. Bağımsız ve oldukça vakur bir karaktere sahiptirler.',
        'image' => 'https://images.unsplash.com/photo-1591946614421-1fbf121fca6c?w=500',
        'stats' => [
            'Popülarite' => 7,
            'Zeka' => 9,
            'Çocuklarla Arası' => 4,
            'Bakım İhtiyacı' => 10,
            'Oyunculuk' => 3,
            'Eğitilebilirlik' => 3,
            'Egzersiz İhtiyacı' => 6,
            'Köpeklerle Arası' => 4,
            'Koruyuculuk' => 9
        ]
    ],
    // CATS
    [
        'id' => 7,
        'type' => 'cat',
        'name' => 'British Shorthair',
        'origin' => 'İngiltere',
        'lifespan' => '12-15 Yıl',
        'weight' => '4 - 8 kg',
        'height' => '30 - 46 cm',
        'description' => 'Sakin ve asil tavırlarıyla bilinirler. Yoğun tüy yapısı ve yuvarlak hatlarıyla çok sevilirler.',
        'image' => 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=500',
        'stats' => [
            'Popülarite' => 10,
            'Zeka' => 10,
            'Çocuklarla Arası' => 5,
            'Bakım İhtiyacı' => 3,
            'Oyunculuk' => 8,
            'Eğitilebilirlik' => 6,
            'Hareketlilik' => 8,
            'Sosyal İhtiyaç' => 4
        ]
    ],
    [
        'id' => 8,
        'type' => 'cat',
        'name' => 'İran Kedisi (Persian)',
        'origin' => 'İran',
        'lifespan' => '12-17 Yıl',
        'weight' => '3 - 7 kg',
        'height' => '25 - 38 cm',
        'description' => 'Uzu tüy yapısı ve basık yüzüyle tanınan dünyanın en eski ve popüler kedi ırklarından biridir.',
        'image' => 'https://images.unsplash.com/photo-1557246565-8a2d3c7a196c?w=500',
        'stats' => [
            'Popülarite' => 9,
            'Zeka' => 4,
            'Çocuklarla Arası' => 8,
            'Bakım İhtiyacı' => 8,
            'Oyunculuk' => 5,
            'Eğitilebilirlik' => 3,
            'Hareketlilik' => 5,
            'Sosyal İhtiyaç' => 6
        ]
    ],
    [
        'id' => 9,
        'type' => 'cat',
        'name' => 'Bengal Kedisi',
        'origin' => 'ABD',
        'lifespan' => '12-16 Yıl',
        'weight' => '4 - 8 kg',
        'height' => '25 - 30 cm',
        'description' => 'Vahşi bir görünüm ve evcil bir kişilik. Leopar desenli tüyleri ve yüksek enerjisiyle büyüleyici bir ırktır.',
        'image' => 'https://images.unsplash.com/photo-1513245543132-31f507417b26?w=500',
        'stats' => [
            'Popülarite' => 5,
            'Zeka' => 10,
            'Çocuklarla Arası' => 8,
            'Bakım İhtiyacı' => 4,
            'Oyunculuk' => 8,
            'Eğitilebilirlik' => 6,
            'Hareketlilik' => 8,
            'Sosyal İhtiyaç' => 9
        ]
    ],
    [
        'id' => 10,
        'type' => 'cat',
        'name' => 'Sfenks (Sphynx)',
        'origin' => 'Kanada',
        'lifespan' => '8-14 Yıl',
        'weight' => '3 - 7 kg',
        'height' => '20 - 25 cm',
        'description' => 'Tüysüz yapısı ve sıcak karakteriyle bilinirler. İnsanlarla iletişim kurmaya bayılan, oldukça enerjik kedilerdir.',
        'image' => 'https://images.unsplash.com/photo-1520315342629-6ea920342047?w=500',
        'stats' => [
            'Popülarite' => 7,
            'Zeka' => 8,
            'Çocuklarla Arası' => 6,
            'Bakım İhtiyacı' => 6,
            'Oyunculuk' => 9,
            'Eğitilebilirlik' => 7,
            'Hareketlilik' => 8,
            'Sosyal İhtiyaç' => 10
        ]
    ]
];
