<?php
require_once __DIR__ . '/url.php';
// app/breeds_data.php - Tam Liste (102 Irk)

// 1) Try MySQL first (admin-managed source of truth)
$db_breeds_data = null;
if (file_exists(__DIR__ . '/db_connect.php')) {
    include __DIR__ . '/db_connect.php';
    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->query("
            CREATE TABLE IF NOT EXISTS breeds (
                id INT AUTO_INCREMENT PRIMARY KEY,
                type ENUM('dog','cat') NOT NULL,
                name VARCHAR(191) NOT NULL,
                img VARCHAR(255) NOT NULL,
                description TEXT NOT NULL,
                stat_zeka TINYINT NOT NULL DEFAULT 3,
                stat_enerji TINYINT NOT NULL DEFAULT 3,
                stat_bakim TINYINT NOT NULL DEFAULT 3,
                stat_uyum TINYINT NOT NULL DEFAULT 3,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        $res = $conn->query("SELECT * FROM breeds WHERE type IN ('dog', 'cat') ORDER BY type, id");
        if ($res && $res->num_rows > 0) {
            $db_breeds_data = [
                'dog' => ['Tüm Köpek Irkları' => []],
                'cat' => ['Tüm Kedi Irkları' => []]
            ];
            while ($row = $res->fetch_assoc()) {
                if (($row['type'] ?? '') !== 'dog' && ($row['type'] ?? '') !== 'cat') {
                    continue;
                }
                $type = $row['type'] === 'cat' ? 'cat' : 'dog';
                $group = $type === 'dog' ? 'Tüm Köpek Irkları' : 'Tüm Kedi Irkları';
                $secondLabel = $type === 'dog' ? 'Enerji' : 'Oyun';
                $img = petrova_asset('img/no-image.png');
                if (isset($row['img']) && (string)$row['img'] !== '') {
                    $img = (string)$row['img'];
                } elseif (isset($row['image']) && (string)$row['image'] !== '') {
                    $img = (string)$row['image'];
                }
                $desc = isset($row['description']) ? (string)$row['description'] : '';
                $statZeka = isset($row['stat_zeka']) ? (int)$row['stat_zeka'] : 3;
                $statEnerji = isset($row['stat_enerji']) ? (int)$row['stat_enerji'] : 3;
                $statBakim = isset($row['stat_bakim']) ? (int)$row['stat_bakim'] : 3;
                $statUyum = isset($row['stat_uyum']) ? (int)$row['stat_uyum'] : 3;
                if (isset($row['stats']) && is_string($row['stats']) && trim($row['stats']) !== '') {
                    $statsObj = json_decode($row['stats'], true);
                    if (is_array($statsObj)) {
                        $statZeka = isset($statsObj['Zeka']) ? (int)$statsObj['Zeka'] : $statZeka;
                        $statEnerji = isset($statsObj['Enerji']) ? (int)$statsObj['Enerji'] : (isset($statsObj['Oyun']) ? (int)$statsObj['Oyun'] : $statEnerji);
                        $statBakim = isset($statsObj['Bakım']) ? (int)$statsObj['Bakım'] : $statBakim;
                        $statUyum = isset($statsObj['Uyum']) ? (int)$statsObj['Uyum'] : $statUyum;
                    }
                }
                $db_breeds_data[$type][$group][] = [
                    'name' => isset($row['name']) ? (string)$row['name'] : 'İsimsiz Irk',
                    'img' => $img,
                    'desc' => $desc,
                    'stats' => [
                        'Zeka' => $statZeka,
                        $secondLabel => $statEnerji,
                        'Bakım' => $statBakim,
                        'Uyum' => $statUyum
                    ]
                ];
            }
        }
    }
}

$custom_breeds_data = null;
$custom_breeds_path = __DIR__ . '/data/breeds_custom.json';
if (file_exists($custom_breeds_path)) {
    $custom_breeds = json_decode((string)file_get_contents($custom_breeds_path), true);
    if (is_array($custom_breeds) && isset($custom_breeds['dog']) && isset($custom_breeds['cat'])) {
        $custom_breeds_data = $custom_breeds;
    }
}

$breeds_data = [
    'dog' => [
        'Tüm Köpek Irkları' => [
            ['name' => 'Alman Çoban Köpeği', 'img' => 'https://loremflickr.com/400/300/germanshepherd', 'desc' => 'Zeki, cesur ve çok yönlü bir iş köpeğidir.', 'stats' => ['Zeka' => 5, 'Enerji' => 5, 'Bakım' => 3, 'Uyum' => 4]],
            ['name' => 'İngiliz Buldoğu', 'img' => 'https://loremflickr.com/400/300/englishbulldog', 'desc' => 'Karakteristik yüzü ve sakin doğasıyla bilinen asil bir ırk.', 'stats' => ['Zeka' => 3, 'Enerji' => 2, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Labrador Retriever', 'img' => 'https://loremflickr.com/400/300/labrador', 'desc' => 'Dost canlısı, hareketli ve mükemmel bir aile köpeğidir.', 'stats' => ['Zeka' => 5, 'Enerji' => 5, 'Bakım' => 3, 'Uyum' => 5]],
            ['name' => 'Golden Retriever', 'img' => 'https://loremflickr.com/400/300/goldenretriever', 'desc' => 'Dünyanın en sevilen, uysal ve akıllı köpeklerinden biri.', 'stats' => ['Zeka' => 5, 'Enerji' => 4, 'Bakım' => 3, 'Uyum' => 5]],
            ['name' => 'Sibirya Kurdu', 'img' => 'https://loremflickr.com/400/300/husky', 'desc' => 'Özgür ruhlu, enerjik ve çarpıcı gözlere sahip bir dost.', 'stats' => ['Zeka' => 4, 'Enerji' => 5, 'Bakım' => 3, 'Uyum' => 3]],
            ['name' => 'Fransız Buldoğu', 'img' => 'https://loremflickr.com/400/300/frenchbulldog', 'desc' => 'Eğlenceli, sevgi dolu ve apartman yaşamı için idealdir.', 'stats' => ['Zeka' => 4, 'Enerji' => 2, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Beagle', 'img' => 'https://loremflickr.com/400/300/beagle', 'desc' => 'Harika bir koku alma duyusuna sahip, neşeli bir av köpeği.', 'stats' => ['Zeka' => 4, 'Enerji' => 4, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Kaniş (Poodle)', 'img' => 'https://loremflickr.com/400/300/poodle', 'desc' => 'Zekası ve tüy dökmeyen yapısıyla dünya çapında popüler.', 'stats' => ['Zeka' => 5, 'Enerji' => 4, 'Bakım' => 4, 'Uyum' => 4]],
            ['name' => 'Chihuahua', 'img' => 'https://loremflickr.com/400/300/chihuahua', 'desc' => 'Dünyanın en küçük ama en cesur köpeklerinden biri.', 'stats' => ['Zeka' => 3, 'Enerji' => 3, 'Bakım' => 1, 'Uyum' => 3]],
            ['name' => 'Alaska Kurdu', 'img' => 'https://loremflickr.com/400/300/alaskanmalamute', 'desc' => 'Güçlü, dayanıklı ve sadık bir kızak köpeğidir.', 'stats' => ['Zeka' => 4, 'Enerji' => 5, 'Bakım' => 4, 'Uyum' => 4]],
            ['name' => 'Dakhund', 'img' => 'https://loremflickr.com/400/300/dachshund', 'desc' => 'Uzun gövdesi ve kısa bacaklarıyla ikonik bir görünüme sahiptir.', 'stats' => ['Zeka' => 4, 'Enerji' => 3, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Airedale Teriyeri', 'img' => 'https://loremflickr.com/400/300/airedale', 'desc' => 'Teriyerlerin kralı olarak bilinen, akıllı ve korumacı bir ırk.', 'stats' => ['Zeka' => 5, 'Enerji' => 4, 'Bakım' => 4, 'Uyum' => 4]],
            ['name' => 'Bernese Dağ Köpeği', 'img' => 'https://loremflickr.com/400/300/bernese', 'desc' => 'Nazik bir dev, son derece sadık ve çocuklarla çok iyi anlaşır.', 'stats' => ['Zeka' => 4, 'Enerji' => 3, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'Affenpinscher', 'img' => 'https://loremflickr.com/400/300/affenpinscher', 'desc' => 'Maymun benzeri yüz ifadesiyle tanınan, meraklı ve komik bir dost.', 'stats' => ['Zeka' => 3, 'Enerji' => 3, 'Bakım' => 3, 'Uyum' => 3]],
            ['name' => 'Pug', 'img' => 'https://loremflickr.com/400/300/pug', 'desc' => 'Sevimli, kıvrık kuyruklu ve her zaman neşeli bir arkadaştır.', 'stats' => ['Zeka' => 3, 'Enerji' => 2, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Amerikan Staffordshire Teriyeri', 'img' => 'https://loremflickr.com/400/300/staffordshire', 'desc' => 'Güçlü yapısı ve cesur karakteriyle dikkat çeken bir ırk.', 'stats' => ['Zeka' => 4, 'Enerji' => 4, 'Bakım' => 2, 'Uyum' => 3]],
            ['name' => 'Rottweiler', 'img' => 'https://loremflickr.com/400/300/rottweiler', 'desc' => 'Güçlü, korumacı ve doğru eğitimle harika bir aile dostudur.', 'stats' => ['Zeka' => 5, 'Enerji' => 4, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Avustralya Çoban Köpeği', 'img' => 'https://loremflickr.com/400/300/australianshepherd', 'desc' => 'Çevik, enerjik ve harika bir sürü gütme yeteneği olan bir dost.', 'stats' => ['Zeka' => 5, 'Enerji' => 5, 'Bakım' => 4, 'Uyum' => 4]],
            ['name' => 'Border Collie', 'img' => 'https://loremflickr.com/400/300/bordercollie', 'desc' => 'Dünyanın en zeki köpeği kabul edilen müthiş bir çalışma ırkı.', 'stats' => ['Zeka' => 5, 'Enerji' => 5, 'Bakım' => 3, 'Uyum' => 4]],
            ['name' => 'Avustralya Sığır Çobanı', 'img' => 'https://loremflickr.com/400/300/cattledog', 'desc' => 'Dayanıklı, enerjik ve sahibine son derece bağlı bir iş köpeği.', 'stats' => ['Zeka' => 5, 'Enerji' => 5, 'Bakım' => 2, 'Uyum' => 3]],
            ['name' => 'Afgan Tazısı', 'img' => 'https://loremflickr.com/400/300/afghanhound', 'desc' => 'Zarif uzun tüyleri ve asil duruşuyla bilinen antik bir ırk.', 'stats' => ['Zeka' => 3, 'Enerji' => 4, 'Bakım' => 5, 'Uyum' => 3]],
            ['name' => 'Amerikan Eskimo Köpeği', 'img' => 'https://loremflickr.com/400/300/eskimodog', 'desc' => 'Bembeyaz tüyleri ve zekasıyla sirk gösterilerinde bile yer almış bir tür.', 'stats' => ['Zeka' => 5, 'Enerji' => 4, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'Bişon Çuha Köpeği', 'img' => 'https://loremflickr.com/400/300/bichonfrise', 'desc' => 'Kıvırcık beyaz tüyleriyle yaşayan bir peluş oyuncak gibidir.', 'stats' => ['Zeka' => 4, 'Enerji' => 3, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'Anadolu Çoban Köpeği', 'img' => 'https://loremflickr.com/400/300/kangal', 'desc' => 'Milli değerimiz, müthiş koruma içgüdüsüne sahip devasa ve sadık.', 'stats' => ['Zeka' => 5, 'Enerji' => 4, 'Bakım' => 2, 'Uyum' => 3]],
            ['name' => 'İngiliz Cocker Spaniel', 'img' => 'https://loremflickr.com/400/300/cockerspaniel', 'desc' => 'Duygusal, enerjik ve harika kulaklara sahip bir avcı/aile köpeği.', 'stats' => ['Zeka' => 4, 'Enerji' => 4, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'Maltese', 'img' => 'https://loremflickr.com/400/300/maltese', 'desc' => 'Beyaz, ipeksi tüyleriyle binlerce yıldır asillerin tercihi olan ırk.', 'stats' => ['Zeka' => 3, 'Enerji' => 3, 'Bakım' => 5, 'Uyum' => 4]],
            ['name' => 'Danua', 'img' => 'https://loremflickr.com/400/300/greatdane', 'desc' => 'Köpek dünyasının "Apollo"su kabul edilen devasa ve nazik dev.', 'stats' => ['Zeka' => 4, 'Enerji' => 3, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Boxer', 'img' => 'https://loremflickr.com/400/300/boxerdog', 'desc' => 'Eğlenceli, atletik ve ailesini korumaya her zaman hazır.', 'stats' => ['Zeka' => 4, 'Enerji' => 5, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Cavalier King Charles Spaniel', 'img' => 'https://loremflickr.com/400/300/cavalier', 'desc' => 'Sarayların vazgeçilmezi, son derece sevecen bir kucak köpeği.', 'stats' => ['Zeka' => 4, 'Enerji' => 3, 'Bakım' => 3, 'Uyum' => 5]],
            ['name' => 'Çov-çov', 'img' => 'https://loremflickr.com/400/300/chowchow', 'desc' => 'Mavi dili ve aslan yelesiyle kendine has bir karizmaya sahip.', 'stats' => ['Zeka' => 4, 'Enerji' => 2, 'Bakım' => 5, 'Uyum' => 3]],
            ['name' => 'Pomeranian', 'img' => 'https://loremflickr.com/400/300/pomeranian', 'desc' => 'Zeki, uyanık ve muazzam bir tüy yapısına sahip küçük dost.', 'stats' => ['Zeka' => 4, 'Enerji' => 3, 'Bakım' => 5, 'Uyum' => 4]],
            ['name' => 'Pembroke Welsh Corgi', 'img' => 'https://loremflickr.com/400/300/corgi', 'desc' => 'Kısa bacakları ve büyük kulaklarıyla İngiliz Kraliyet ailesinin gözdesi.', 'stats' => ['Zeka' => 5, 'Enerji' => 4, 'Bakım' => 3, 'Uyum' => 4]],
            ['name' => 'Bull Teriyer', 'img' => 'https://loremflickr.com/400/300/bullterrier', 'desc' => 'Yumurta biçimli kafası ve kaslı yapısıyla çok özel bir ırk.', 'stats' => ['Zeka' => 4, 'Enerji' => 4, 'Bakım' => 2, 'Uyum' => 3]],
            ['name' => 'Yorkshire Teriyeri', 'img' => 'https://loremflickr.com/400/300/yorkie', 'desc' => 'İpeksi tüyleri ve enerjik yapısıyla popüler bir apartman köpeği.', 'stats' => ['Zeka' => 4, 'Enerji' => 4, 'Bakım' => 5, 'Uyum' => 4]],
            ['name' => 'Base (Basset Hound)', 'img' => 'https://loremflickr.com/400/300/bassethound', 'desc' => 'Hüzünlü bakışları ve uzun kulaklarıyla bilinen sakin bir avcı.', 'stats' => ['Zeka' => 3, 'Enerji' => 2, 'Bakım' => 3, 'Uyum' => 5]],
            ['name' => 'Basenji', 'img' => 'https://loremflickr.com/400/300/basenji', 'desc' => 'Havlamayan köpek olarak bilinir, çok titiz ve kedi gibi temizdir.', 'stats' => ['Zeka' => 4, 'Enerji' => 4, 'Bakım' => 2, 'Uyum' => 3]],
            ['name' => 'Saint Bernard', 'img' => 'https://loremflickr.com/400/300/stbernard', 'desc' => 'Dev cüssesi ve kurtarma yetenekleriyle efsaneleşmiş bir ırk.', 'stats' => ['Zeka' => 4, 'Enerji' => 2, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'Havanese', 'img' => 'https://loremflickr.com/400/300/havanese', 'desc' => 'Küba asıllı, çok sosyal, neşeli ve ipeksi tüylü bir tür.', 'stats' => ['Zeka' => 4, 'Enerji' => 3, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'Belçika Malinois Köpeği', 'img' => 'https://loremflickr.com/400/300/malinois', 'desc' => 'Müthiş çalışma azmi ve zekasıyla günümüzün en iyi iş köpeğidir.', 'stats' => ['Zeka' => 5, 'Enerji' => 5, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Newfoundland', 'img' => 'https://loremflickr.com/400/300/newfoundlanddog', 'desc' => 'Suda kurtarma yeteneği gelişmiş, çok uysal bir dev köpek.', 'stats' => ['Zeka' => 4, 'Enerji' => 3, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'Boston Terrier', 'img' => 'https://loremflickr.com/400/300/bostonterrier', 'desc' => 'Amerikalı centilmen, kibar ve çok uyumlu bir arkadaştır.', 'stats' => ['Zeka' => 4, 'Enerji' => 3, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Cairn Teriyer', 'img' => 'https://loremflickr.com/400/300/cairnterrier', 'desc' => 'İskoçya asıllı, dayanıklı ve oldukça cesur bir küçük avcı.', 'stats' => ['Zeka' => 4, 'Enerji' => 4, 'Bakım' => 3, 'Uyum' => 4]],
            ['name' => 'Bretonya Epanyölü', 'img' => 'https://loremflickr.com/400/300/brittanyspaniel', 'desc' => 'Enerjik, çevik ve eğitimi seven popüler bir av köpeği.', 'stats' => ['Zeka' => 4, 'Enerji' => 5, 'Bakım' => 3, 'Uyum' => 4]],
            ['name' => 'Shetland Çoban Köpeği', 'img' => 'https://loremflickr.com/400/300/sheltie', 'desc' => 'Collie benzeri ama küçük, çok zeki ve itaatkar bir ırktır.', 'stats' => ['Zeka' => 5, 'Enerji' => 4, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'Siyah Rus Terrieri', 'img' => 'https://loremflickr.com/400/300/blackrussianterrier', 'desc' => 'Büyük, güçlü ve koruyucu yapısıyla mükemmel bir bekçidir.', 'stats' => ['Zeka' => 5, 'Enerji' => 4, 'Bakım' => 4, 'Uyum' => 4]],
            ['name' => 'Bulmastif', 'img' => 'https://loremflickr.com/400/300/bullmastiff', 'desc' => 'Sakin mizaçlı ama ailesine karşı son derece korumacı bir dev.', 'stats' => ['Zeka' => 4, 'Enerji' => 3, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Bedlington Teriyeri', 'img' => 'https://loremflickr.com/400/300/bedlingtonterrier', 'desc' => 'Kuzuya benzer görünümüyle kafa karıştırsa da tam bir teriyer yüreği taşır.', 'stats' => ['Zeka' => 4, 'Enerji' => 4, 'Bakım' => 4, 'Uyum' => 4]],
            ['name' => 'Shih Tzu', 'img' => 'https://loremflickr.com/400/300/shihtzu', 'desc' => 'Aslan köpeği olarak bilinir, sevecen ve gururlu bir arkadaştır.', 'stats' => ['Zeka' => 3, 'Enerji' => 2, 'Bakım' => 5, 'Uyum' => 5]],
            ['name' => 'Cane Corso Italiano', 'img' => 'https://loremflickr.com/400/300/canecorso', 'desc' => 'Güçlü yapısı ve derin sadakatiyle asil bir İtalyan koruyucudur.', 'stats' => ['Zeka' => 5, 'Enerji' => 4, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Doberman', 'img' => 'https://loremflickr.com/400/300/doberman', 'desc' => 'Zeka, sadakat ve gücün mükemmel birleşimi olan bir ırk.', 'stats' => ['Zeka' => 5, 'Enerji' => 5, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Amerikan Pitbull Teriyeri', 'img' => 'https://loremflickr.com/400/300/pitbull', 'desc' => 'Atletik, güçlü ve doğru ellerde muazzam bir sevgi dolusu dosttur.', 'stats' => ['Zeka' => 4, 'Enerji' => 5, 'Bakım' => 2, 'Uyum' => 3]]
        ]
    ],
    'cat' => [
        'Tüm Kedi Irkları' => [
            ['name' => 'Siyam Kedisi', 'img' => 'https://loremflickr.com/400/300/siamese', 'desc' => 'Asil, konuşkan ve sahibine inanılmaz derecede bağlı bir tür.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'British Shorthair', 'img' => 'https://loremflickr.com/400/300/britishshorthair', 'desc' => 'Tombul yanakları ve sakin yapısıyla dünyanın en popüler ev kedisi.', 'stats' => ['Zeka' => 4, 'Oyun' => 3, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Maine Coon', 'img' => 'https://loremflickr.com/400/300/mainecoon', 'desc' => 'Kedi dünyasının nazik devi, sosyal ve çok zeki bir ırk.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'İran Kedisi', 'img' => 'https://loremflickr.com/400/300/persiancat', 'desc' => 'Lüks uzun tüyleri ve vakur duruşuyla gerçek bir asilzade.', 'stats' => ['Zeka' => 3, 'Oyun' => 2, 'Bakım' => 5, 'Uyum' => 4]],
            ['name' => 'Ragdoll Kedisi', 'img' => 'https://loremflickr.com/400/300/ragdollcat', 'desc' => 'Kucağa alındığında bez bebek gibi gevşeyen, çok huzurlu bir dost.', 'stats' => ['Zeka' => 4, 'Oyun' => 2, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'Sfenks Kedisi', 'img' => 'https://loremflickr.com/400/300/sphynx', 'desc' => 'Tüysüz, sıcak kanlı ve ilgi odağı olmayı seven bir tür.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 5, 'Uyum' => 4]],
            ['name' => 'Habeş Kedisi', 'img' => 'https://loremflickr.com/400/300/abyssinian', 'desc' => 'Aktif, meraklı ve vahşi görünümlü antik bir kedi türü.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 2, 'Uyum' => 3]],
            ['name' => 'Amerikan Kedisi', 'img' => 'https://loremflickr.com/400/300/americanshorthair', 'desc' => 'Sağlıklı, uyumlu ve klasik kedi formunun en güzel temsilcisi.', 'stats' => ['Zeka' => 4, 'Oyun' => 3, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Exotic Shorthair', 'img' => 'https://loremflickr.com/400/300/exoticshorthair', 'desc' => 'İran kedisi yüzü ama kısa tüyler. Pratik ve çok sevecen.', 'stats' => ['Zeka' => 4, 'Oyun' => 2, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Birman Kedisi', 'img' => 'https://loremflickr.com/400/300/birman', 'desc' => 'Beyaz patileri ve safir gözleriyle "Burma\'nın Kutsal Kedisi".', 'stats' => ['Zeka' => 4, 'Oyun' => 3, 'Bakım' => 3, 'Uyum' => 5]],
            ['name' => 'Scottish Fold', 'img' => 'https://loremflickr.com/400/300/scottishfold', 'desc' => 'Kıvrık kulakları ve baykuş bakışıyla dünyaca ünlü bir dost.', 'stats' => ['Zeka' => 4, 'Oyun' => 3, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Bombay Kedisi', 'img' => 'https://loremflickr.com/400/300/bombaycat', 'desc' => 'Mini bir pantere benzeyen simsiyah ve parlak tüylü bir dost.', 'stats' => ['Zeka' => 4, 'Oyun' => 4, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Sibirya Kedisi', 'img' => 'https://loremflickr.com/400/300/siberiancat', 'desc' => 'Büyük, güçlü ve soğuğa dayanıklı muazzam bir kedi.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'Devon Rex', 'img' => 'https://loremflickr.com/400/300/devonrex', 'desc' => 'Kıvırcık tüyleri ve büyük kulaklarıyla bir elfi andıran tür.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 3, 'Uyum' => 4]],
            ['name' => 'Mavi Rus Kedisi', 'img' => 'https://loremflickr.com/400/300/russianblue', 'desc' => 'Zarif, sessiz ve gümüş grisi tüyleriyle çok estetik.', 'stats' => ['Zeka' => 5, 'Oyun' => 3, 'Bakım' => 2, 'Uyum' => 3]],
            ['name' => 'Norveç Orman Kedisi', 'img' => 'https://loremflickr.com/400/300/norwegianforestcat', 'desc' => 'Efsanelerin kedisi, büyük gövdesi ve sosyal bir doğası var.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 4, 'Uyum' => 4]],
            ['name' => 'Balinese', 'img' => 'https://loremflickr.com/400/300/balinese', 'desc' => 'Siyam benzeri ama uzun tüylü, oldukça akıllı ve duygusal.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 4, 'Uyum' => 4]],
            ['name' => 'Munchkin', 'img' => 'https://loremflickr.com/400/300/munchkincat', 'desc' => 'Kısa bacakları ve devasa oyunculuk enerjisiyle kedi dünyasının sevimlisi.', 'stats' => ['Zeka' => 4, 'Oyun' => 5, 'Bakım' => 3, 'Uyum' => 4]],
            ['name' => 'American Curl', 'img' => 'https://loremflickr.com/400/300/americancurl', 'desc' => 'Geriye doğru kıvrılan kulaklarıyla benzersiz bir görünüme sahip.', 'stats' => ['Zeka' => 4, 'Oyun' => 4, 'Bakım' => 3, 'Uyum' => 4]],
            ['name' => 'Oriental Shorthair', 'img' => 'https://loremflickr.com/400/300/orientalcat', 'desc' => 'Zayıf, uzun ve binlerce farklı renk kombinasyonu olan zeki bir dost.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 2, 'Uyum' => 3]],
            ['name' => 'Amerikan Bobtail', 'img' => 'https://loremflickr.com/400/300/americanbobtail', 'desc' => 'Vahşi bir vaşağı andıran kısa kuyruğu ve dost canlısı kalbiyle özel.', 'stats' => ['Zeka' => 4, 'Oyun' => 4, 'Bakım' => 3, 'Uyum' => 5]],
            ['name' => 'Chartreux', 'img' => 'https://loremflickr.com/400/300/chartreux', 'desc' => 'Fransa asıllı, sessiz ve gülümsüyor gibi görünen mavi bir kedi.', 'stats' => ['Zeka' => 4, 'Oyun' => 3, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Japon Kıvrık Kuyruk', 'img' => 'https://loremflickr.com/400/300/japanese-bobtail', 'desc' => 'Ponpon kuyruğu ve uğur getirdiğine inanılan karakteriyle kadim.', 'stats' => ['Zeka' => 4, 'Oyun' => 4, 'Bakım' => 3, 'Uyum' => 5]],
            ['name' => 'American Wirehair', 'img' => 'https://loremflickr.com/400/300/american-wirehair', 'desc' => 'Dokunduğunuzda sert ama karakteri yumuşacık bir Amerikan ırkı.', 'stats' => ['Zeka' => 4, 'Oyun' => 3, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Manks Kedisi', 'img' => 'https://loremflickr.com/400/300/manx-cat', 'desc' => 'Doğuştan kuyruksuz olmasıyla bilinen, çok güçlü arka bacaklı bir avcı.', 'stats' => ['Zeka' => 4, 'Oyun' => 4, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Ankara Kedisi', 'img' => 'https://loremflickr.com/400/300/turkish-angora', 'desc' => 'Zarif, asil ve milli değerimiz. İnanılmaz bir zekaya sahip.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 4, 'Uyum' => 4]],
            ['name' => 'Mısır Mausu', 'img' => 'https://loremflickr.com/400/300/egyptian-mau', 'desc' => 'Doğuştan benekli olan tek ırk ve kedi dünyasının en hızlı koşucusu.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 2, 'Uyum' => 3]],
            ['name' => 'Cornish Rex', 'img' => 'https://loremflickr.com/400/300/cornishrex', 'desc' => 'Dalgalı tüyleri ve hiperaktif yapısıyla her an harekete hazır.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Ragamuffin', 'img' => 'https://loremflickr.com/400/300/ragamuffin', 'desc' => 'Ragdoll\'un kuzeni, devasa bir tüy yumağı ve tam bir kucak kedisi.', 'stats' => ['Zeka' => 4, 'Oyun' => 3, 'Bakım' => 5, 'Uyum' => 5]],
            ['name' => 'Somali Kedisi', 'img' => 'https://loremflickr.com/400/300/somali-cat', 'desc' => 'Uzun tüylü bir Habeş kedisi gibi, tilkiyi andıran bir güzelliği var.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 4, 'Uyum' => 3]],
            ['name' => 'Himalayan Kedisi', 'img' => 'https://loremflickr.com/400/300/himalayan-cat', 'desc' => 'İran kedisi ve Siyamın muhteşem karışımı asil bir tür.', 'stats' => ['Zeka' => 4, 'Oyun' => 2, 'Bakım' => 5, 'Uyum' => 4]],
            ['name' => 'Tonkinese', 'img' => 'https://loremflickr.com/400/300/tonkinese', 'desc' => 'Siyam ve Burma karışımı, çok sosyal ve sevecen bir ırk.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Selkirk Rex', 'img' => 'https://loremflickr.com/400/300/selkirkrex', 'desc' => 'Koyun gibi kıvırcık tüyleri olan, çok uysal ve ağırbaşlı bir dost.', 'stats' => ['Zeka' => 4, 'Oyun' => 3, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'Korat', 'img' => 'https://loremflickr.com/400/300/korat-cat', 'desc' => 'Tayland asıllı, gümüş mavi tüylü ve uğur getiren kedi.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Turkish Van (Van Kedisi)', 'img' => 'https://loremflickr.com/400/300/turkish-van', 'desc' => 'Suyu seven, iki farklı göz rengiyle meşhur dünya markamız.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 4, 'Uyum' => 4]],
            ['name' => 'Singapura', 'img' => 'https://loremflickr.com/400/300/singapura-cat', 'desc' => 'Dünyanın en küçük tescilli kedi ırkı, minik ama çok enerjik.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Ocicat', 'img' => 'https://loremflickr.com/400/300/ocicat', 'desc' => 'Vahşi bir kedi gibi görünse de tamamen evcil ve uysal bir türdür.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Laperm', 'img' => 'https://loremflickr.com/400/300/laperm', 'desc' => 'Perma yapılmış gibi duran kıvırcık tüyleriyle çok özel bir kedi.', 'stats' => ['Zeka' => 4, 'Oyun' => 4, 'Bakım' => 4, 'Uyum' => 5]],
            ['name' => 'British Longhair', 'img' => 'https://loremflickr.com/400/300/britishlonghair', 'desc' => 'British Shorthair\'in uzun tüylü ve daha gösterişli versiyonu.', 'stats' => ['Zeka' => 4, 'Oyun' => 3, 'Bakım' => 5, 'Uyum' => 5]],
            ['name' => 'Chausie', 'img' => 'https://loremflickr.com/400/300/chausie', 'desc' => 'Vahşi orman kedisi melezi, büyük, güçlü ve inanılmaz atletik.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 2, 'Uyum' => 3]],
            ['name' => 'Havana Kedisi', 'img' => 'https://loremflickr.com/400/300/havanabrown', 'desc' => 'Çikolata rengi tüyleri ve yeşil gözleriyle nadir bir güzellik.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Burmilla', 'img' => 'https://loremflickr.com/400/300/burmilla', 'desc' => 'Burma ve Chinchilla karışımı, ipeksi tüylü ve çok nazik.', 'stats' => ['Zeka' => 4, 'Oyun' => 4, 'Bakım' => 3, 'Uyum' => 5]],
            ['name' => 'Colorpoint Shorthair', 'img' => 'https://loremflickr.com/400/300/colorpoint', 'desc' => 'Siyam benzeri ama çok daha geniş renk yelpazesine sahip akıllı dost.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Karayak (Snowshoe)', 'img' => 'https://loremflickr.com/400/300/snowshoecat', 'desc' => 'Beyaz patileri ve Siyam renkleriyle dikkat çeken nadir bir tür.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Javanese', 'img' => 'https://loremflickr.com/400/300/javanese', 'desc' => 'Uzun tüylü, zarif ve bitmeyen bir merak duygusu olan zeki kedi.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 4, 'Uyum' => 4]],
            ['name' => 'Australian Mist', 'img' => 'https://loremflickr.com/400/300/australianmist', 'desc' => 'Avustralya asıllı, çok uyumlu ve mükemmel bir aile kedisi.', 'stats' => ['Zeka' => 4, 'Oyun' => 4, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Lykoi (Kurt Kedi)', 'img' => 'https://loremflickr.com/400/300/lykoi', 'desc' => 'Kurt adamı andıran görüntüsüyle kedi dünyasının en yeni ve gizemli üyesi.', 'stats' => ['Zeka' => 4, 'Oyun' => 5, 'Bakım' => 3, 'Uyum' => 3]],
            ['name' => 'Toyger', 'img' => 'https://loremflickr.com/400/300/toyger', 'desc' => 'Oyuncak bir kaplana benzeyen, evcil ama vahşi görünümlü bir ırk.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 2, 'Uyum' => 4]],
            ['name' => 'Sokoke', 'img' => 'https://loremflickr.com/400/300/sokokecat', 'desc' => 'Kenya kökenli, ağaç dallarını andıran desenleri olan çok atletik kedi.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 1, 'Uyum' => 2]],
            ['name' => 'Khao Manee', 'img' => 'https://loremflickr.com/400/300/khaomanee', 'desc' => 'Bembeyaz tüyleri ve elmas gibi gözleriyle Tayland asıllı nadir dost.', 'stats' => ['Zeka' => 5, 'Oyun' => 4, 'Bakım' => 2, 'Uyum' => 5]],
            ['name' => 'Bengal Kedisi', 'img' => 'https://loremflickr.com/400/300/bengalcat', 'desc' => 'Leopar desenleri ve vahşi enerjisiyle tam bir ev aslanı.', 'stats' => ['Zeka' => 5, 'Oyun' => 5, 'Bakım' => 3, 'Uyum' => 4]]
        ]
    ]
];

// If custom JSON exists, use it as base list.
if (is_array($custom_breeds_data)) {
    $breeds_data = $custom_breeds_data;
}

// Merge DB-managed breeds onto base list so full list always exists.
// DB is source-of-truth for admin edits (including uploaded images).
if (is_array($db_breeds_data)) {
    foreach (['dog', 'cat'] as $type) {
        $group = $type === 'dog' ? 'Tüm Köpek Irkları' : 'Tüm Kedi Irkları';
        $baseList = $breeds_data[$type][$group] ?? [];
        $baseMap = [];
        foreach ($baseList as $idx => $breed) {
            $baseMap[mb_strtolower((string)($breed['name'] ?? ''), 'UTF-8')] = $idx;
        }
        foreach (($db_breeds_data[$type][$group] ?? []) as $dbBreed) {
            $key = mb_strtolower((string)($dbBreed['name'] ?? ''), 'UTF-8');
            if ($key === '') continue;
            if (isset($baseMap[$key])) {
                $baseList[$baseMap[$key]] = $dbBreed;
            } else {
                $baseList[] = $dbBreed;
            }
        }
        $breeds_data[$type][$group] = $baseList;
    }
}

// Keep breed tabs clean even if an admin/import row was saved under the wrong type.
$blocked_dog_breed_names = [
    'jako (african grey)' => true,
    'muhabbet kuşu' => true,
    'japon balığı' => true,
];
if (isset($breeds_data['dog']) && is_array($breeds_data['dog'])) {
    foreach ($breeds_data['dog'] as $groupName => $groupItems) {
        $seen = [];
        $cleanItems = [];
        foreach ($groupItems as $breed) {
            $name = trim((string)($breed['name'] ?? ''));
            $key = mb_strtolower($name, 'UTF-8');
            if ($name === '' || isset($blocked_dog_breed_names[$key]) || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $cleanItems[] = $breed;
        }
        $breeds_data['dog'][$groupName] = $cleanItems;
    }
}

// Optional admin-managed image overrides.
$overrides_path = __DIR__ . '/data/breed_image_overrides.json';
if (file_exists($overrides_path)) {
    $json = file_get_contents($overrides_path);
    $overrides = json_decode($json, true);
    if (is_array($overrides)) {
        foreach (['dog', 'cat'] as $type) {
            if (!isset($overrides[$type]) || !is_array($overrides[$type])) {
                continue;
            }
            foreach ($breeds_data[$type] as $group_name => $group_items) {
                foreach ($group_items as $idx => $breed) {
                    $breed_name = $breed['name'] ?? '';
                    if ($breed_name !== '' && isset($overrides[$type][$breed_name]) && is_string($overrides[$type][$breed_name])) {
                        $breeds_data[$type][$group_name][$idx]['img'] = trim($overrides[$type][$breed_name]);
                    }
                }
            }
        }
    }
}

// Apply curated cat stat averages (Zeka, Enerji/Oyun, Bakım, Uyum).
$cat_stat_map = [
    'siyam kedisi' => [5,5,4,5],
    'british shorthair' => [4,2,5,4],
    'maine coon' => [5,4,3,5],
    'iran kedisi' => [3,1,1,4],
    'ragdoll' => [4,2,3,5],
    'ragdoll kedisi' => [4,2,3,5],
    'sfenks kedisi' => [4,4,2,5],
    'habeş kedisi' => [5,5,5,4],
    'american shorthair' => [4,3,5,4],
    'amerikan kedisi' => [4,3,5,4],
    'exotic shorthair' => [3,2,4,5],
    'birman' => [4,3,3,5],
    'birman kedisi' => [4,3,3,5],
    'scottish fold' => [4,3,4,5],
    'bombay kedisi' => [4,4,5,5],
    'sibirya kedisi' => [4,4,3,5],
    'devon rex' => [5,5,4,5],
    'mavi rus kedisi' => [4,3,5,3],
    'norveç orman kedisi' => [4,4,3,4],
    'balinese' => [5,5,3,5],
    'munchkin' => [4,4,5,5],
    'american curl' => [4,3,4,5],
    'oriental shorthair' => [5,5,5,5],
    'american bobtail' => [4,4,4,5],
    'chartreux' => [4,2,5,4],
    'japanese bobtail' => [5,5,5,5],
    'japon kıvrık kuyruk' => [5,5,5,5],
    'american wirehair' => [3,3,4,4],
    'manx kedisi' => [4,4,5,5],
    'manks kedisi' => [4,4,5,5],
    'ankara kedisi' => [5,5,3,4],
    'mısır mausu' => [5,5,5,3],
    'cornish rex' => [5,5,4,5],
    'ragamuffin' => [4,2,3,5],
    'somali kedisi' => [5,5,3,4],
    'himalayan kedisi' => [3,2,1,5],
    'tonkinese' => [5,5,5,5],
    'selkirk rex' => [4,3,3,5],
    'korat' => [4,3,5,4],
    'turkish van' => [5,5,3,4],
    'turkish van (van kedisi)' => [5,5,3,4],
    'singapura' => [4,4,5,5],
    'ocicat' => [5,5,5,5],
    'laperm' => [4,4,3,5],
    'british longhair' => [3,2,2,4],
    'chausie' => [5,5,4,2],
    'havana brown' => [4,4,5,5],
    'havana kedisi' => [4,4,5,5],
    'burmilla' => [4,3,4,5],
    'colorpoint shorthair' => [5,5,5,5],
    'karayak' => [5,5,1,1],
    'karayak (snowshoe)' => [5,5,1,1],
    'javanese' => [5,5,3,5],
    'australian mist' => [4,3,5,5],
    'lykoi' => [4,4,3,4],
    'lykoi (kurt kedi)' => [4,4,3,4],
    'toyger' => [4,4,5,4],
    'sokoke' => [5,5,5,3],
    'khao manee' => [5,4,5,5],
    'bengal kedisi' => [5,5,4,3]
];

if (isset($breeds_data['cat']) && is_array($breeds_data['cat'])) {
    foreach ($breeds_data['cat'] as $groupName => $groupItems) {
        foreach ($groupItems as $idx => $breed) {
            $name = mb_strtolower((string)($breed['name'] ?? ''), 'UTF-8');
            if ($name !== '' && isset($cat_stat_map[$name])) {
                [$zeka, $enerji, $bakim, $uyum] = $cat_stat_map[$name];
                $breeds_data['cat'][$groupName][$idx]['stats'] = [
                    'Zeka' => (int)$zeka,
                    'Oyun' => (int)$enerji,
                    'Bakım' => (int)$bakim,
                    'Uyum' => (int)$uyum
                ];
            }
        }
    }
}

// Apply curated dog stat averages (Zeka, Enerji, Bakım, Uyum).
$dog_stat_map = [
    'alman çoban köpeği' => [5,5,3,5],
    'i̇ngiliz buldoğu' => [3,2,3,5],
    'labrador retriever' => [5,5,4,5],
    'golden retriever' => [5,5,3,5],
    'sibirya kurdu' => [4,5,2,3],
    'fransız buldoğu' => [3,3,4,5],
    'beagle' => [4,5,4,5],
    'kaniş (poodle)' => [5,4,2,5],
    'chihuahua' => [3,3,5,3],
    'alaska kurdu' => [4,5,2,4],
    'alaska kurdu (malamute)' => [4,5,2,4],
    'dachshund' => [4,3,4,4],
    'dakhund' => [4,3,4,4],
    'airedale terrier' => [5,5,3,4],
    'airedale teriyeri' => [5,5,3,4],
    'bernese dağ köpeği' => [4,3,2,5],
    'affenpinscher' => [3,4,3,4],
    'pug' => [3,2,3,5],
    'amerikan staffordshire terrier' => [4,5,5,4],
    'amerikan staffordshire teriyeri' => [4,5,5,4],
    'rottweiler' => [5,4,4,4],
    'avustralya çoban köpeği' => [5,5,3,5],
    'border collie' => [5,5,3,5],
    'avustralya sığır çobanı köpeği' => [5,5,4,4],
    'avustralya sığır çobanı' => [5,5,4,4],
    'afgan tazısı' => [3,4,1,3],
    'amerikan eskimo köpeği' => [4,4,2,5],
    'bişon frise' => [4,3,2,5],
    'bişon çuha köpeği' => [4,3,2,5],
    'anadolu çoban köpeği' => [4,4,4,3],
    'i̇ngiliz cocker spaniel' => [4,4,3,5],
    'maltese' => [3,3,2,5],
    'danua' => [3,3,4,5],
    'boxer' => [4,5,4,5],
    'cavalier king charles spaniel' => [4,3,3,5],
    'çov-çov' => [3,2,2,2],
    'pomeranian' => [4,4,2,4],
    'pembroke welsh corgi' => [5,4,4,5],
    'bull terrier' => [4,5,5,4],
    'bull teriyer' => [4,5,5,4],
    'yorkshire terrier' => [4,4,2,4],
    'yorkshire teriyeri' => [4,4,2,4],
    'basset hound' => [3,2,4,5],
    'base (basset hound)' => [3,2,4,5],
    'basenji' => [4,4,5,3],
    'saint bernard' => [3,2,2,5],
    'havanese' => [4,3,2,5],
    'belçika malinois' => [5,5,4,3],
    'belçika malinois köpeği' => [5,5,4,3],
    'newfoundland' => [4,2,2,5],
    'boston terrier' => [4,3,5,5],
    'cairn terrier' => [4,4,4,4],
    'cairn teriyer' => [4,4,4,4],
    'bretonya epanyölü' => [5,5,4,5],
    'shetland çoban köpeği' => [5,4,3,5],
    'siyah rus terrieri' => [5,4,2,4],
    'bullmastiff' => [3,2,4,4],
    'bulmastif' => [3,2,4,4],
    'bedlington terrier' => [4,4,2,4],
    'bedlington teriyeri' => [4,4,2,4],
    'shih tzu' => [3,2,2,5],
    'cane corso italiano' => [5,4,4,3],
    'doberman' => [5,5,5,4],
    'amerikan pitbull terrier' => [4,5,5,4],
    'amerikan pitbull teriyeri' => [4,5,5,4]
];

if (isset($breeds_data['dog']) && is_array($breeds_data['dog'])) {
    foreach ($breeds_data['dog'] as $groupName => $groupItems) {
        foreach ($groupItems as $idx => $breed) {
            $name = mb_strtolower((string)($breed['name'] ?? ''), 'UTF-8');
            if ($name !== '' && isset($dog_stat_map[$name])) {
                [$zeka, $enerji, $bakim, $uyum] = $dog_stat_map[$name];
                $breeds_data['dog'][$groupName][$idx]['stats'] = [
                    'Zeka' => (int)$zeka,
                    'Enerji' => (int)$enerji,
                    'Bakım' => (int)$bakim,
                    'Uyum' => (int)$uyum
                ];
            }
        }
    }
}

// Strict image policy: only admin-panel uploaded local breed images are shown.
// Any other source (remote/default/custom-url) is replaced with no-image.
function petrova_breed_webp_asset(string $img): string
{
    if (!preg_match('/\.(png|jpe?g)$/i', $img)) return $img;

    $webp = preg_replace('/\.(png|jpe?g)$/i', '.webp', $img);
    $path = parse_url((string)$webp, PHP_URL_PATH);
    if (!is_string($path) || $path === '') return $img;

    $base = trim((string)PETROVA_BASE_URL, '/');
    $relative = ltrim($path, '/');
    if ($base !== '' && str_starts_with($relative, $base . '/')) {
        $relative = substr($relative, strlen($base) + 1);
    }
    if (!is_string($relative) || $relative === '') return $img;

    return file_exists(dirname(__DIR__) . '/' . $relative) ? $webp : $img;
}

foreach (['dog', 'cat'] as $type) {
    if (!isset($breeds_data[$type]) || !is_array($breeds_data[$type])) continue;
    foreach ($breeds_data[$type] as $groupName => $groupItems) {
        foreach ($groupItems as $idx => $breed) {
            $img = (string)($breed['img'] ?? '');
            $isPanelImage = strpos($img, petrova_asset('img/breeds/')) === 0 || strpos($img, '/petrova/assets/img/breeds/') === 0;
            $breeds_data[$type][$groupName][$idx]['img'] = $isPanelImage
                ? petrova_breed_webp_asset($img)
                : petrova_asset('img/no-image.png');
        }
    }
}
