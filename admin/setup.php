<?php
require_once __DIR__ . '/../app/security.php';
petrova_start_session();

petrova_require_setup_open();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = petrova_normalize_email((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $passwordAgain = (string)($_POST['password_again'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Ad, e-posta ve şifre zorunludur.';
    } elseif ($password !== $passwordAgain) {
        $error = 'Şifreler eşleşmiyor.';
    } elseif (strlen($password) < 8) {
        $error = 'Yönetici şifresi en az 8 karakter olmalıdır.';
    } else {
        $admins = petrova_get_admin_users();
        petrova_upsert_admin_user($admins, [
            'name' => $name,
            'email' => $email,
            'role' => 'Yönetici',
            'status' => 'Aktif',
        ]);
        petrova_save_admin_users($admins);
        petrova_sync_site_user(['name' => $name, 'email' => $email], $password);
        $admin = petrova_find_privileged_admin($email);
        if ($admin !== null) {
            petrova_admin_login($admin);
        }
        petrova_lock_admin_setup();
        header('Location: ' . petrova_url('admin/index.php'));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petrova | İlk Yönetici</title>
    <style>
        * { box-sizing:border-box; font-family:Arial,sans-serif; }
        body { margin:0; min-height:100vh; display:grid; place-items:center; background:#f5f7f8; color:#1e272e; }
        .panel { width:min(480px, calc(100vw - 2rem)); background:#fff; border:1px solid #e7ebee; border-radius:12px; padding:2rem; box-shadow:0 18px 60px rgba(30,39,46,0.08); }
        h1 { margin:0 0 0.45rem; font-size:1.8rem; }
        p { color:#57606a; margin:0 0 1.3rem; line-height:1.45; }
        label { display:block; font-weight:700; font-size:0.9rem; margin:0.8rem 0 0.35rem; }
        input { width:100%; padding:0.82rem; border:1px solid #d8dee4; border-radius:8px; }
        button { width:100%; border:0; border-radius:8px; margin-top:1rem; padding:0.82rem 1rem; font-weight:700; color:#fff; background:#27ae60; cursor:pointer; }
        .error { padding:0.75rem; border:1px solid #ffc9c3; border-radius:8px; background:#fff2f0; color:#c0392b; margin-bottom:1rem; }
    </style>
</head>
<body>
    <main class="panel">
        <h1>İlk Yöneticiyi Oluştur</h1>
        <p>Bu kurulum ekranı yalnızca aktif bir yönetici hesabı yokken açılır.</p>
        <?php if ($error !== ''): ?><div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <form method="post">
            <?php echo petrova_csrf_input(); ?>
            <label>Ad Soyad</label>
            <input type="text" name="name" required>
            <label>E-posta</label>
            <input type="email" name="email" required>
            <label>Şifre</label>
            <input type="password" name="password" minlength="8" required>
            <label>Şifre Tekrar</label>
            <input type="password" name="password_again" minlength="8" required>
            <button type="submit">Yöneticiyi Oluştur</button>
        </form>
    </main>
</body>
</html>
