<?php
require_once __DIR__ . '/require_admin.php';
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Dashboard';
include '../app/config.php';
require_once __DIR__ . '/../app/listing_store.php';
require_once __DIR__ . '/../app/engagement_store.php';
require_once __DIR__ . '/../app/listing_reports.php';
require_once __DIR__ . '/../app/admin_log.php';

$dashboard_items = petrova_get_listings();
$users = petrova_get_admin_users();

$total_users = count($users);
$active_listings = 0;
$pending_listings = 0;
$adopted_listings = 0;
foreach ($dashboard_items as $it) {
    $st = trim((string)($it['status'] ?? 'Onay Bekliyor'));
    if ($st === 'Yayında') $active_listings++;
    if ($st === 'Onay Bekliyor') $pending_listings++;
    if ($st === 'Sahiplendirildi') $adopted_listings++;
}
$daily_users = 0;
$recent_messages = [];
$recent_applications = [];
$unread_messages = 0;
$pending_applications = 0;
$new_reports = 0;
if (petrova_storage_uses_mysql()) {
    $daily_users = (int)(petrova_db()->query("SELECT COUNT(*) AS total FROM users WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['total'] ?? 0);
    $recent_messages = petrova_db()->query("SELECT messages.body,messages.created_at,listings.title FROM messages INNER JOIN listings ON listings.id=messages.listing_id ORDER BY messages.created_at DESC,messages.id DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
    $recent_applications = petrova_db()->query("SELECT adoption_requests.full_name,adoption_requests.created_at,listings.title FROM adoption_requests INNER JOIN listings ON listings.id=adoption_requests.listing_id ORDER BY adoption_requests.created_at DESC,adoption_requests.id DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
    $unread_messages = (int)(petrova_db()->query("SELECT COUNT(*) AS total FROM messages WHERE is_read=FALSE")->fetch_assoc()['total'] ?? 0);
    $pending_applications = (int)(petrova_db()->query("SELECT COUNT(*) AS total FROM adoption_requests WHERE status='pending'")->fetch_assoc()['total'] ?? 0);
    $new_reports = (int)(petrova_db()->query("SELECT COUNT(*) AS total FROM listing_reports WHERE status='new'")->fetch_assoc()['total'] ?? 0);
}
$recent_reports = array_slice(petrova_get_listing_reports(), 0, 5);
$recent_logs = petrova_recent_admin_logs(5);

// Vet count from data source
$vets_count = 0;
$vets_file = __DIR__ . '/../app/data/data_vets.php';
if (file_exists($vets_file)) {
    include $vets_file;
    if (isset($veterinarians) && is_array($veterinarians)) {
        $vets_count = count($veterinarians);
    }
}

$pending_rows = array_values(array_filter($dashboard_items, fn($x) => (($x['status'] ?? '') === 'Onay Bekliyor')));
usort($pending_rows, function ($a, $b) {
    $ta = strtotime((string)($a['created_at'] ?? '')) ?: 0;
    $tb = strtotime((string)($b['created_at'] ?? '')) ?: 0;
    return $tb <=> $ta;
});
$pending_rows = array_slice($pending_rows, 0, 8);

include __DIR__ . '/partials/layout_start.php';
?>
<style>
    .grid-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:1rem; margin-bottom:2rem; }
    .card-stat { background:#fff; padding:1.4rem; border-radius:16px; border:1px solid #eee; display:flex; justify-content:space-between; align-items:center; }
    .icon-box { width:54px; height:54px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; }
    .data-box { background:#fff; border-radius:16px; padding:1.2rem; border:1px solid #eee; }
    .status-badge { padding:0.28rem 0.65rem; border-radius:999px; font-size:0.78rem; font-weight:700; display:inline-block; }
    .status-pending { background:#fff4e5; color:#b26a00; border:1px solid #ffd49a; }
    .status-live { background:#e9f9ef; color:#1f8f4c; border:1px solid #bde8cb; }
    .status-passive { background:#f2f4f7; color:#57606a; border:1px solid #d8dee4; }
    .action-link { color:#2ecc71; font-weight:700; text-decoration:none; }
    .empty-note { color:#7f8c8d; font-weight:600; padding:0.8rem 0; }
</style>
<div class="grid-stats">
    <div class="card-stat"><div><p>Toplam Üye</p><h3><?php echo (int)$total_users; ?></h3></div><div class="icon-box" style="background:#e8f8f5;color:#2ecc71;"><i class="fas fa-users"></i></div></div>
    <div class="card-stat"><div><p>Aktif İlan</p><h3><?php echo (int)$active_listings; ?></h3></div><div class="icon-box" style="background:#ebf5ff;color:#3498db;"><i class="fas fa-paw"></i></div></div>
    <div class="card-stat"><div><p>Veteriner</p><h3><?php echo (int)$vets_count; ?></h3></div><div class="icon-box" style="background:#fff9db;color:#f1c40f;"><i class="fas fa-hospital"></i></div></div>
    <div class="card-stat"><div><p>Onay Bekleyen</p><h3><?php echo (int)$pending_listings; ?></h3></div><div class="icon-box" style="background:#fff0f0;color:#ff7675;"><i class="fas fa-clock"></i></div></div>
    <div class="card-stat"><div><p>Sahiplendirilen</p><h3><?php echo (int)$adopted_listings; ?></h3></div><div class="icon-box" style="background:#eef2ff;color:#6366f1;"><i class="fas fa-home"></i></div></div>
    <div class="card-stat"><div><p>Günlük Kayıt</p><h3><?php echo (int)$daily_users; ?></h3></div><div class="icon-box" style="background:#fef3c7;color:#b45309;"><i class="fas fa-chart-line"></i></div></div>
    <div class="card-stat"><div><p>Okunmamış Mesaj</p><h3><?php echo (int)$unread_messages; ?></h3></div><div class="icon-box" style="background:#ecfeff;color:#0891b2;"><i class="fas fa-comments"></i></div></div>
    <div class="card-stat"><div><p>Bekleyen Başvuru</p><h3><?php echo (int)$pending_applications; ?></h3></div><div class="icon-box" style="background:#fff7ed;color:#ea580c;"><i class="fas fa-hand-holding-heart"></i></div></div>
    <div class="card-stat"><div><p>Yeni Şikayet</p><h3><?php echo (int)$new_reports; ?></h3></div><div class="icon-box" style="background:#fef2f2;color:#dc2626;"><i class="fas fa-flag"></i></div></div>
</div>
<div class="data-box">
    <h3 style="margin-bottom:1rem;">Son İlanlar</h3>
    <table>
        <thead><tr><th>Öğe</th><th>Kategori</th><th>Tarih</th><th>Durum</th><th>İşlem</th></tr></thead>
        <tbody>
            <?php if (count($pending_rows) === 0): ?>
                <tr><td colspan="5" class="empty-note">Onay bekleyen ilan bulunmuyor.</td></tr>
            <?php endif; ?>
            <?php foreach ($pending_rows as $item): ?>
                <?php
                    $typeText = ($item['type'] ?? '') === 'cat' ? 'Kedi' : 'Köpek';
                    $itemName = ($item['name'] ?? 'İlan') . ' (' . $typeText . ')';
                    $category = $item['tag'] ?? 'Sahiplendirme';
                    $status = $item['status'] ?? ((stripos((string)$category, 'ücretsiz') !== false || stripos((string)$category, 'sahiplendirme') !== false) ? 'Yayında' : 'Onay Bekliyor');
                    $statusClass = 'status-pending';
                    if ($status === 'Yayında') $statusClass = 'status-live';
                    if ($status === 'Pasif') $statusClass = 'status-passive';
                    $actionText = $status === 'Onay Bekliyor' ? 'İncele' : 'Düzenle';
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo !empty($item['created_at']) ? htmlspecialchars(date('d.m.Y H:i', strtotime((string)$item['created_at'])), ENT_QUOTES, 'UTF-8') : 'Az önce'; ?></td>
                    <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td><a class="action-link" href="<?php echo htmlspecialchars(petrova_url('admin/listings.php'), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $actionText; ?></a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;margin-top:1rem;">
<?php foreach (['Son Mesajlar'=>$recent_messages,'Son Başvurular'=>$recent_applications,'Şikayetler'=>$recent_reports,'Admin Logları'=>$recent_logs] as $boxTitle=>$rows): ?><section class="data-box"><h3><?php echo $boxTitle; ?></h3><?php if (!$rows): ?><p class="empty-note">Kayıt yok.</p><?php endif; ?><?php foreach ($rows as $row): ?><p style="padding:.55rem 0;border-bottom:1px solid #eef2f7;"><?php echo htmlspecialchars((string)($row['title'] ?? $row['action'] ?? $row['reason'] ?? 'Kayıt'), ENT_QUOTES, 'UTF-8'); ?><br><small><?php echo htmlspecialchars((string)($row['full_name'] ?? $row['body'] ?? $row['admin_email'] ?? $row['details'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small></p><?php endforeach; ?></section><?php endforeach; ?>
</div>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
