<?php
require_once __DIR__ . '/require_admin.php';
include '../app/breeds_data.php';
include '../app/db_connect.php';
require_once __DIR__ . '/../app/admin_log.php';
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Irk Kütüphanesi';
$data = $breeds_data;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    petrova_require_csrf();
    $type = (($_POST['type'] ?? 'dog') === 'cat') ? 'cat' : 'dog';
    $group = $type === 'dog' ? 'Tüm Köpek Irkları' : 'Tüm Kedi Irkları';
    $idx = (int)($_POST['idx'] ?? -1);
    if (isset($data[$type][$group][$idx]) && isset($conn) && $conn instanceof mysqli) {
        $name = $data[$type][$group][$idx]['name'] ?? '';
        $stmt = $conn->prepare("DELETE FROM breeds WHERE type = ? AND name = ? LIMIT 1");
        if ($stmt) { $stmt->bind_param('ss', $type, $name); $stmt->execute(); $stmt->close(); }
        $_SESSION['breed_notice'] = 'Irk silinmiştir.';
        petrova_admin_log('breed_deleted', 'breed', null, $type . ':' . $name);
    }
    header('Location: breeds.php?tab=' . $type);
    exit;
}

$tab = (isset($_GET['tab']) && $_GET['tab'] === 'cat') ? 'cat' : 'dog';
$group = $tab === 'dog' ? 'Tüm Köpek Irkları' : 'Tüm Kedi Irkları';
$list = $data[$tab][$group] ?? [];

include __DIR__ . '/partials/layout_start.php';
$notice = $_SESSION['breed_notice'] ?? '';
unset($_SESSION['breed_notice']);
?>
<?php if ($notice !== ''): ?><div class="card" style="margin-bottom:1rem;color:#1f8f51;background:#e8f8f0;border-color:#bfe8d0;"><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
<div class="card" style="margin-bottom:1rem; display:flex; justify-content:space-between; align-items:center;">
    <div style="display:flex; gap:0.6rem;">
        <a class="btn" href="breeds.php?tab=dog" style="text-decoration:none; background:<?php echo $tab==='dog'?'#2ecc71':'#7f8c8d'; ?>;">Köpek Irkları</a>
        <a class="btn" href="breeds.php?tab=cat" style="text-decoration:none; background:<?php echo $tab==='cat'?'#2ecc71':'#7f8c8d'; ?>;">Kedi Irkları</a>
    </div>
    <a class="btn" href="breed_form.php?tab=<?php echo $tab; ?>" style="text-decoration:none;">+ Yeni Irk Ekle</a>
</div>
<div class="card">
    <table>
        <thead><tr><th>#</th><th>Irk</th><th>Resim</th><th>Açıklama</th><th>Özellikler</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($list as $i => $b): ?>
            <tr>
                <td><?php echo $i; ?></td>
                <td><?php echo htmlspecialchars($b['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                <td style="max-width:220px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo htmlspecialchars($b['img'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($b['desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php foreach (($b['stats'] ?? []) as $k => $v) echo htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . ':' . (int)$v . ' '; ?></td>
                <td style="display:flex; gap:0.4rem;">
                    <a class="btn" href="breed_form.php?tab=<?php echo $tab; ?>&edit=<?php echo $i; ?>&name=<?php echo urlencode((string)($b['name'] ?? '')); ?>" style="text-decoration:none;">Düzenle</a>
                    <form method="post" onsubmit="return confirm('Silinsin mi?');">
                        <?php echo petrova_csrf_input(); ?>
                        <input type="hidden" name="action" value="delete"><input type="hidden" name="type" value="<?php echo $tab; ?>"><input type="hidden" name="idx" value="<?php echo $i; ?>">
                        <button class="btn" type="submit" style="background:#e74c3c;">Sil</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
