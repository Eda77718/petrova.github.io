<?php
require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../app/admin_log.php';
petrova_require_manager();
$current_page = 'users.php';
$page_title = 'Kullanıcı Formu';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$users = petrova_get_admin_users();
$user = null;
foreach ($users as $row) if ((int)($row['id'] ?? 0) === $id) $user = $row;
$isEdit = $id > 0 && $user !== null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $email = petrova_normalize_email((string)($_POST['email'] ?? ''));
    $role = (string)($_POST['role'] ?? 'Editör');
    if (!$isEdit && !in_array($role, ['Yönetici', 'Editör'], true)) $role = 'Editör';
    $payload = [
        'id' => $id,
        'name' => trim((string)($_POST['name'] ?? '')),
        'email' => $email,
        'phone' => trim((string)($_POST['phone'] ?? '')),
        'city' => trim((string)($_POST['city'] ?? '')),
        'role' => in_array($role, ['Yönetici', 'Editör', 'Standart Üye'], true) ? $role : 'Standart Üye',
        'status' => (string)($_POST['status'] ?? 'Aktif') === 'Pasif' ? 'Pasif' : 'Aktif',
    ];
    if ($payload['name'] === '' || $email === '') {
        $error = 'Ad ve e-posta zorunludur.';
    } elseif (!$isEdit && trim((string)($_POST['password'] ?? '')) === '') {
        $error = 'Yeni panel kullanıcısı için şifre belirleyin.';
    } else {
        petrova_sync_site_user($payload, trim((string)($_POST['password'] ?? '')) ?: null);
        $fresh = petrova_get_admin_users();
        petrova_upsert_admin_user($fresh, $payload);
        petrova_save_admin_users($fresh);
        $freshIndex = petrova_find_admin_user_index($fresh, $email);
        $savedId = $freshIndex !== null ? (int)($fresh[$freshIndex]['id'] ?? 0) : $id;
        $newRole = (string)$payload['role'];
        $oldRole = (string)($user['role'] ?? '');
        if (!$isEdit || $oldRole !== $newRole) {
            petrova_admin_log('admin_role_changed', 'user', $savedId, ($oldRole ?: 'Yeni') . ' -> ' . $newRole);
        }
        header('Location: users.php');
        exit;
    }
}

include __DIR__ . '/partials/layout_start.php';
?>
<style>.user-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0.8rem}.user-grid .full{grid-column:1/-1}.user-grid label{display:block;font-weight:700;margin-bottom:0.35rem}@media(max-width:800px){.user-grid{grid-template-columns:1fr}}</style>
<div class="card" style="max-width:860px;">
    <h3 style="margin-bottom:1rem;"><?php echo $isEdit ? 'Kullanıcı Düzenle' : 'Panel Kullanıcısı Ekle'; ?></h3>
    <?php if ($error !== ''): ?><div style="margin-bottom:0.8rem;color:#c0392b;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <form method="post"><?php echo petrova_csrf_input(); ?><input type="hidden" name="id" value="<?php echo (int)$id; ?>"><div class="user-grid">
        <div><label>Ad Soyad</label><input class="input" name="name" value="<?php echo htmlspecialchars((string)($user['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required></div>
        <div><label>E-posta</label><input class="input" type="email" name="email" value="<?php echo htmlspecialchars((string)($user['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required></div>
        <div><label>Telefon</label><input class="input" name="phone" value="<?php echo htmlspecialchars((string)($user['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div><label>Şehir</label><input class="input" name="city" value="<?php echo htmlspecialchars((string)($user['city'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div><label>Rol</label><select class="select" name="role"><?php foreach (($isEdit ? ['Standart Üye','Editör','Yönetici'] : ['Editör','Yönetici']) as $option): ?><option <?php echo (($user['role'] ?? 'Editör') === $option) ? 'selected' : ''; ?>><?php echo $option; ?></option><?php endforeach; ?></select></div>
        <div><label>Durum</label><select class="select" name="status"><option <?php echo (($user['status'] ?? 'Aktif') === 'Aktif') ? 'selected' : ''; ?>>Aktif</option><option <?php echo (($user['status'] ?? '') === 'Pasif') ? 'selected' : ''; ?>>Pasif</option></select></div>
        <div class="full"><label>Yeni şifre belirle</label><input class="input" type="password" name="password" placeholder="<?php echo $isEdit ? 'Boş bırakılırsa değişmez' : 'Yeni şifre'; ?>"></div>
    </div><div style="display:flex;justify-content:flex-end;gap:0.6rem;margin-top:1rem;"><a class="btn" href="users.php" style="text-decoration:none;background:#7f8c8d;">Vazgeç</a><button class="btn" type="submit">Kaydet</button></div></form>
</div>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
