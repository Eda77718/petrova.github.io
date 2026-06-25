<?php
require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../app/engagement_store.php';
require_once __DIR__ . '/../app/admin_log.php';
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Sahiplendirme Başvuruları';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    if ($id > 0 && in_array($status, ['accepted', 'rejected', 'pending'], true) && petrova_storage_uses_mysql()) {
        $db = petrova_db();
        $stmt = $db->prepare("UPDATE adoption_requests SET status=? WHERE id=?");
        $stmt->bind_param('si', $status, $id);
        $stmt->execute();
        $stmt->close();
        petrova_admin_log('adoption_status_changed', 'adoption_request', $id, $status);
    }
    header('Location: adoption_requests.php');
    exit;
}
$rows = [];
if (petrova_storage_uses_mysql()) {
    $result = petrova_db()->query("SELECT adoption_requests.*, listings.title, applicant.email FROM adoption_requests INNER JOIN listings ON listings.id=adoption_requests.listing_id INNER JOIN users applicant ON applicant.id=adoption_requests.applicant_user_id ORDER BY adoption_requests.created_at DESC,adoption_requests.id DESC");
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}
include __DIR__ . '/partials/layout_start.php';
?>
<div class="card"><h3 style="margin-bottom:1rem;">Başvurular</h3><div class="table-wrap"><table><thead><tr><th>İlan</th><th>Başvuran</th><th>Telefon</th><th>Ev</th><th>Gerekçe</th><th>Durum</th><th>İşlem</th></tr></thead><tbody><?php if (!$rows): ?><tr><td colspan="7">Henüz başvuru yok.</td></tr><?php endif; ?><?php foreach ($rows as $row): ?><tr><td><?php echo htmlspecialchars((string)$row['title'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars((string)$row['full_name'], ENT_QUOTES, 'UTF-8'); ?><br><small><?php echo htmlspecialchars((string)$row['email'], ENT_QUOTES, 'UTF-8'); ?></small></td><td><?php echo htmlspecialchars((string)$row['phone'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars((string)$row['home_status'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars((string)$row['adoption_reason'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars(match ((string)$row['status']) { 'accepted'=>'Kabul','rejected'=>'Reddedildi',default=>'Bekliyor' }, ENT_QUOTES, 'UTF-8'); ?></td><td><form method="post" style="display:flex;gap:.35rem;flex-wrap:wrap;"><?php echo petrova_csrf_input(); ?><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>"><button class="btn" name="status" value="accepted" type="submit">Kabul</button><button class="btn" name="status" value="rejected" type="submit" style="background:#e74c3c;">Reddet</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
