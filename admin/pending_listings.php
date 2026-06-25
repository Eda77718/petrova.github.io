<?php
require_once __DIR__ . '/require_admin.php';
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Onay Bekleyenler';
include '../app/config.php';
require_once __DIR__ . '/../app/listing_store.php';
require_once __DIR__ . '/../app/admin_log.php';
$items = petrova_get_listings();
foreach ($items as &$p) if (!isset($p['status']) || $p['status'] === '') $p['status'] = 'Yayında'; unset($p);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $listing = petrova_find_listing($id);
    if ($listing) {
        if ($action === 'approve') $listing['status'] = 'Yayında';
        if ($action === 'reject') $listing['status'] = 'Pasif';
        petrova_save_listing($listing);
        petrova_admin_log('listing_status_changed', 'listing', $id, (string)$listing['status']);
    }
    header('Location: pending_listings.php'); exit;
}

$pending = array_values(array_filter($items, fn($p) => (($p['status'] ?? '') === 'Onay Bekliyor')));
include __DIR__ . '/partials/layout_start.php';
?>
<div class="card">
    <table>
        <thead><tr><th>ID</th><th>Ad</th><th>Tür</th><th>Irk</th><th>Konum</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($pending as $p): ?>
            <tr>
                <td><?php echo (int)($p['id'] ?? 0); ?></td>
                <td><?php echo htmlspecialchars($p['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($p['type'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($p['breed'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($p['location'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                <td style="display:flex; gap:0.4rem;">
                    <form method="post"><?php echo petrova_csrf_input(); ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?php echo (int)($p['id'] ?? 0); ?>"><button class="btn" style="background:#27ae60;" type="submit">Onayla</button></form>
                    <form method="post"><?php echo petrova_csrf_input(); ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?php echo (int)($p['id'] ?? 0); ?>"><button class="btn" style="background:#7f8c8d;" type="submit">Pasife Al</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
