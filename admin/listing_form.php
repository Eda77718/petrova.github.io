<?php
require_once __DIR__ . '/require_admin.php';
$current_page = 'listings.php';
$page_title = 'İlan Formu';
include '../app/config.php';
require_once __DIR__ . '/../app/listing_store.php';
require_once __DIR__ . '/../app/admin_log.php';
$items = petrova_get_listings();

foreach ($items as &$p) {
    if (!isset($p['status']) || !is_string($p['status']) || $p['status'] === '') {
        $p['status'] = 'Onay Bekliyor';
    }
}
unset($p);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit_item = null;
foreach ($items as $p) {
    if ((int)($p['id'] ?? 0) === $id) {
        $edit_item = $p;
        break;
    }
}
if ($id <= 0 || !$edit_item) {
    header('Location: listings.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $postId = (int)($_POST['id'] ?? 0);
    $listing = petrova_find_listing($postId);
    if ($listing) {
        $listing['name'] = trim((string)$_POST['name']);
        $listing['type'] = trim((string)$_POST['type']);
        $listing['breed'] = trim((string)$_POST['breed']);
        $listing['location'] = trim((string)$_POST['location']);
        $listing['tag'] = trim((string)$_POST['tag']);
        $listing['desc'] = trim((string)$_POST['desc']);
        petrova_save_listing($listing);
        petrova_admin_log('listing_updated', 'listing', $postId);
    }
    header('Location: listings.php');
    exit;
}

include __DIR__ . '/partials/layout_start.php';
?>
<style>
    .form-shell { max-width: 980px; margin: 0 auto; }
    .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.8rem; }
    .form-grid .full { grid-column: 1 / -1; }
    textarea.input { min-height: 130px; resize: vertical; }
    .actions { display: flex; gap: 0.6rem; justify-content: flex-end; margin-top: 1rem; }
    @media (max-width: 900px) { .form-grid { grid-template-columns: 1fr; } }
</style>

<div class="card form-shell">
    <h3 style="margin-bottom:1rem;">İlan Düzenle</h3>
    <form method="post">
        <?php echo petrova_csrf_input(); ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?php echo (int)($edit_item['id'] ?? 0); ?>">
        <div class="form-grid">
            <input class="input" name="name" placeholder="İlan Adı" value="<?php echo htmlspecialchars($edit_item['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            <select class="select" name="type">
                <option value="dog" <?php echo (($edit_item['type'] ?? '') === 'dog') ? 'selected' : ''; ?>>Köpek</option>
                <option value="cat" <?php echo (($edit_item['type'] ?? '') === 'cat') ? 'selected' : ''; ?>>Kedi</option>
            </select>
            <input class="input" name="breed" placeholder="Irk" value="<?php echo htmlspecialchars($edit_item['breed'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            <input class="input" name="location" placeholder="Konum" value="<?php echo htmlspecialchars($edit_item['location'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            <input class="input" name="tag" placeholder="Etiket" value="<?php echo htmlspecialchars($edit_item['tag'] ?? 'Sahiplendirme', ENT_QUOTES, 'UTF-8'); ?>" required>
            <textarea class="input full" name="desc" placeholder="Açıklama"><?php echo htmlspecialchars($edit_item['desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>
        <div class="actions">
            <a href="listings.php" class="btn" style="background:#7f8c8d; text-decoration:none;">Vazgeç</a>
            <button class="btn" type="submit">Güncelle</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/partials/layout_end.php'; ?>
