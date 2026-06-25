<?php

/**
 * Türkiye'nin 81 ili — plaka kodu sırası (01–81).
 */
function petrova_plaka_provinces(): array
{
    return [
        'Adana', 'Adıyaman', 'Afyonkarahisar', 'Ağrı', 'Amasya', 'Ankara', 'Antalya', 'Artvin', 'Aydın', 'Balıkesir',
        'Bilecik', 'Bingöl', 'Bitlis', 'Bolu', 'Burdur', 'Bursa', 'Çanakkale', 'Çankırı', 'Çorum', 'Denizli',
        'Diyarbakır', 'Edirne', 'Elazığ', 'Erzincan', 'Erzurum', 'Eskişehir', 'Gaziantep', 'Giresun', 'Gümüşhane', 'Hakkari',
        'Hatay', 'Isparta', 'Mersin', 'İstanbul', 'İzmir', 'Kars', 'Kastamonu', 'Kayseri', 'Kırklareli', 'Kırşehir',
        'Kocaeli', 'Konya', 'Kütahya', 'Malatya', 'Manisa', 'Kahramanmaraş', 'Mardin', 'Muğla', 'Muş', 'Nevşehir',
        'Niğde', 'Ordu', 'Rize', 'Sakarya', 'Samsun', 'Siirt', 'Sinop', 'Sivas', 'Tekirdağ', 'Tokat',
        'Trabzon', 'Tunceli', 'Şanlıurfa', 'Uşak', 'Van', 'Yozgat', 'Zonguldak', 'Aksaray', 'Bayburt', 'Karaman',
        'Kırıkkale', 'Batman', 'Şırnak', 'Bartın', 'Ardahan', 'Iğdır', 'Yalova', 'Karabük', 'Kilis', 'Osmaniye',
        'Düzce',
    ];
}

function petrova_provinces_ordered(): array
{
    global $turkey_cities;

    $ordered = [];
    foreach (petrova_plaka_provinces() as $province) {
        if (isset($turkey_cities[$province])) {
            $ordered[] = $province;
        }
    }

    foreach (array_keys($turkey_cities) as $province) {
        if (!in_array($province, $ordered, true)) {
            $ordered[] = $province;
        }
    }

    return $ordered;
}

function petrova_districts_sorted(string $city): array
{
    global $turkey_cities;

    $districts = $turkey_cities[$city]['districts'] ?? [];
    $districts = array_values(array_unique(array_map('trim', $districts)));
    $districts = array_values(array_filter($districts, static fn($name) => $name !== ''));

    setlocale(LC_COLLATE, 'tr_TR.UTF-8', 'tr_TR', 'turkish', 'tr');
    usort($districts, static function (string $a, string $b): int {
        $cmp = strcoll($a, $b);
        return $cmp !== 0 ? $cmp : strcmp($a, $b);
    });

    return $districts;
}

function petrova_turkey_districts_map(): array
{
    $map = [];
    foreach (petrova_provinces_ordered() as $province) {
        $map[$province] = petrova_districts_sorted($province);
    }

    return $map;
}

function petrova_turkey_districts_json(): string
{
    return json_encode(petrova_turkey_districts_map(), JSON_UNESCAPED_UNICODE);
}
