<?php
require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../app/listing_store.php';
require_once __DIR__ . '/../app/engagement_store.php';
require_once __DIR__ . '/../app/admin_log.php';
$current_page = 'listings.php';
$page_title = 'İlan Detayı';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$listing = petrova_find_listing($id);
if (!$listing) { header('Location: listings.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'delete') {
        petrova_delete_listing($id);
        petrova_admin_log('listing_deleted', 'listing', $id);
        header('Location: listings.php'); exit;
    }
    $status = ['approve'=>'Yayında','passive'=>'Pasif','reject'=>'Reddedildi'][$action] ?? '';
    if ($status !== '') {
        $listing['status'] = $status;
        petrova_save_listing($listing);
        $ownerId = petrova_listing_owner_user_id($listing);
        if ($status === 'Yayında') petrova_notify_user($ownerId, 'listing_status', 'İlanın onaylandı', (string)($listing['name'] ?? ''), 'details.php?id=' . $id);
        if ($status === 'Reddedildi') petrova_notify_user($ownerId, 'listing_status', 'İlanın reddedildi', (string)($listing['name'] ?? ''), 'index.php?view=dashboard');
        petrova_admin_log('listing_status_changed', 'listing', $id, $status);
    }
    header('Location: listing_detail.php?id=' . $id); exit;
}
$owner = petrova_find_site_user((string)($listing['user_email'] ?? ''));
$images = petrova_listing_image_paths($listing);
include __DIR__ . '/partials/layout_start.php';
?>
<style>.detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0.8rem}.detail-grid .full{grid-column:1/-1}.photos{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:0.7rem}.photos img{width:100%;aspect-ratio:1;object-fit:cover;border-radius:10px;background:#eef2f7}.actions{display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:1rem}@media(max-width:760px){.detail-grid{grid-template-columns:1fr}}</style>
<div class="card"><h3 style="margin-bottom:1rem;"><?php echo htmlspecialchars((string)($listing['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h3><div class="detail-grid">
<?php foreach ([
    'Tür'=>$listing['type'] ?? '', 'Irk'=>$listing['breed'] ?? '', 'Yaş'=>$listing['age'] ?? '', 'Cinsiyet'=>$listing['gender'] ?? '',
    'Şehir'=>explode(' / ', (string)($listing['location'] ?? ''))[0] ?? '', 'İlçe'=>explode(' / ', (string)($listing['location'] ?? ' / '))[1] ?? '',
    'Telefon'=>$listing['owner_phone'] ?? '', 'İlan Sahibi'=>$owner['name'] ?? '', 'E-posta'=>$listing['user_email'] ?? '',
    'Durum'=>$listing['status'] ?? '', 'Oluşturulma'=>$listing['created_at'] ?? ''
] as $label=>$value): ?><div><strong><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>:</strong> <?php echo htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); ?></div><?php endforeach; ?>
<div class="full"><strong>Açıklama:</strong><p style="margin-top:0.35rem;"><?php echo nl2br(htmlspecialchars((string)($listing['desc'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p></div>
<div class="full"><strong>Fotoğraflar:</strong><div class="photos" style="margin-top:0.55rem;"><?php foreach (($images ?: ['assets/img/no-image.png']) as $path): ?><img src="<?php echo htmlspecialchars(petrova_url(ltrim($path, '/')), ENT_QUOTES, 'UTF-8'); ?>" alt=""><?php endforeach; ?></div></div>
</div><div class="actions"><?php foreach (['approve'=>'Onayla','passive'=>'Pasife Al','reject'=>'Reddet'] as $action=>$label): ?><form method="post"><?php echo petrova_csrf_input(); ?><input type="hidden" name="id" value="<?php echo $id; ?>"><input type="hidden" name="action" value="<?php echo $action; ?>"><button class="btn" type="submit"><?php echo $label; ?></button></form><?php endforeach; ?><form method="post" onsubmit="return confirm('İlan silinsin mi?');"><?php echo petrova_csrf_input(); ?><input type="hidden" name="id" value="<?php echo $id; ?>"><input type="hidden" name="action" value="delete"><button class="btn" style="background:#e74c3c;" type="submit">Sil</button></form></div></div>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
