<?php
require_once __DIR__ . '/url.php';
include __DIR__ . '/db_connect.php';
if (!isset($conn) || !($conn instanceof mysqli) || $conn->connect_error) {
    fwrite(STDERR, "DB baglanti hatasi\n");
    exit(1);
}
$conn->set_charset('utf8mb4');

include __DIR__ . '/breeds_data.php';

$update = $conn->prepare("UPDATE breeds SET `description`=?, `image`=?, `stats`=? WHERE `type`=? AND `name`=?");
$insert = $conn->prepare("INSERT INTO breeds (`type`, `name`, `origin`, `lifespan`, `weight`, `height`, `description`, `image`, `stats`) VALUES (?, ?, '', '', '', '', ?, ?, ?)");
$exists = $conn->prepare("SELECT id FROM breeds WHERE type=? AND name=? LIMIT 1");
if (!$update || !$insert || !$exists) {
    fwrite(STDERR, "Prepare error: " . $conn->error . PHP_EOL);
    exit(1);
}

$updated = 0;
$inserted = 0;

foreach (['dog', 'cat'] as $type) {
    if (!isset($breeds_data[$type]) || !is_array($breeds_data[$type])) continue;
    foreach ($breeds_data[$type] as $group => $list) {
        if (!is_array($list)) continue;
        foreach ($list as $b) {
            $name = trim((string)($b['name'] ?? ''));
            if ($name === '') continue;
            $img = (string)($b['img'] ?? petrova_asset('img/no-image.png'));
            $desc = (string)($b['desc'] ?? '');
            $stats = (array)($b['stats'] ?? []);
            $statsJson = json_encode($stats, JSON_UNESCAPED_UNICODE);
            if ($statsJson === false) $statsJson = '{}';

            $exists->bind_param('ss', $type, $name);
            $exists->execute();
            $res = $exists->get_result();

            if ($res && $res->num_rows > 0) {
                $update->bind_param('sssss', $desc, $img, $statsJson, $type, $name);
                $update->execute();
                $updated++;
            } else {
                $insert->bind_param('sssss', $type, $name, $desc, $img, $statsJson);
                $insert->execute();
                $inserted++;
            }
        }
    }
}

echo "OK inserted={$inserted} updated={$updated}\n";
