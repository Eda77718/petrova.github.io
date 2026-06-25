<?php
require_once __DIR__ . '/require_admin.php';
$current_page = basename($_SERVER['PHP_SELF']);
include '../app/data/data_vets.php';
$page_title = 'Veterinerler';
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$city = isset($_GET['city']) ? trim($_GET['city']) : '';
$items = $veterinarians;
if ($q !== '') {
    $items = array_values(array_filter($items, function ($v) use ($q) {
        $h = mb_strtolower(($v['name'] ?? '') . ' ' . ($v['district'] ?? ''), 'UTF-8');
        return mb_strpos($h, mb_strtolower($q, 'UTF-8')) !== false;
    }));
}
if ($city !== '') {
    $items = array_values(array_filter($items, fn($v) => ($v['city'] ?? '') === $city));
}
$cities = array_values(array_unique(array_map(fn($v) => $v['city'], $veterinarians)));
sort($cities);
include __DIR__ . '/partials/layout_start.php';
?>
<div class="card">
<form class="toolbar" method="get">
<input class="input" type="text" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Klinik adı veya ilçe ara...">
<select class="select" name="city"><option value="">Tüm Şehirler</option><?php foreach ($cities as $c): ?><option value="<?php echo htmlspecialchars($c, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $city === $c ? 'selected' : ''; ?>><?php echo htmlspecialchars($c, ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?></select>
<button class="btn" type="submit">Filtrele</button>
</form>
<table><thead><tr><th>ID</th><th>Klinik</th><th>Şehir</th><th>İlçe</th><th>Puan</th><th>Telefon</th></tr></thead><tbody><?php foreach ($items as $v): ?><tr><td><?php echo (int)($v['id'] ?? 0); ?></td><td><?php echo htmlspecialchars($v['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($v['city'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($v['district'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars((string)($v['rating'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($v['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td></tr><?php endforeach; ?></tbody></table>
</div>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
