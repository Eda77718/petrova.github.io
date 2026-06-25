<?php
require_once __DIR__ . '/require_admin.php';
petrova_require_manager();
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Üye Yönetimi';
$users = petrova_get_admin_users();
$q = trim((string)($_GET['q'] ?? ''));
if ($q !== '') {
    $needle = mb_strtolower($q, 'UTF-8');
    $users = array_values(array_filter($users, fn($u) => mb_strpos(mb_strtolower(($u['name'] ?? '') . ' ' . ($u['email'] ?? '') . ' ' . ($u['role'] ?? ''), 'UTF-8'), $needle) !== false));
}
include __DIR__ . '/partials/layout_start.php';
?>
<div class="card">
    <div style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;margin-bottom:0.8rem;">
        <h3>Üyeler</h3>
        <a class="btn" href="user_form.php" style="text-decoration:none;">Panel Kullanıcısı Ekle</a>
    </div>
    <form class="toolbar" method="get">
        <input class="input" type="text" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Üye ara...">
        <button class="btn" type="submit">Ara</button>
    </form>
    <div class="table-wrap"><table><thead><tr><th>ID</th><th>Ad Soyad</th><th>E-posta</th><th>Telefon</th><th>Şehir</th><th>Rol</th><th>Durum</th><th>İşlem</th></tr></thead><tbody>
    <?php foreach ($users as $u): ?><tr>
        <td><?php echo (int)($u['id'] ?? 0); ?></td>
        <td><?php echo htmlspecialchars((string)($u['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
        <td><?php echo htmlspecialchars((string)($u['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
        <td><?php echo htmlspecialchars((string)($u['phone'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
        <td><?php echo htmlspecialchars((string)($u['city'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
        <td><?php echo htmlspecialchars((string)($u['role'] ?? 'Standart Üye'), ENT_QUOTES, 'UTF-8'); ?></td>
        <td><?php echo htmlspecialchars((string)($u['status'] ?? 'Aktif'), ENT_QUOTES, 'UTF-8'); ?></td>
        <td><a class="btn" href="user_form.php?id=<?php echo (int)($u['id'] ?? 0); ?>" style="text-decoration:none;">Düzenle</a></td>
    </tr><?php endforeach; ?>
    </tbody></table></div>
</div>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
