<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/auth_throttle.php';
require_once __DIR__ . '/../app/admin_log.php';
petrova_start_session();

if (!empty($_SESSION['admin_logged_in']) && petrova_find_privileged_admin((string)($_SESSION['admin_email'] ?? ''))) {
    header('Location: ' . petrova_url('admin/index.php'));
    exit;
}

$fallback = petrova_url('admin/index.php');
$redirect = petrova_safe_redirect((string)($_GET['redirect'] ?? $fallback), $fallback);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $email = petrova_normalize_email((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $redirect = petrova_safe_redirect((string)($_POST['redirect'] ?? $fallback), $fallback);
    $admin = petrova_find_privileged_admin($email);
    $users = petrova_get_site_users();
    $siteUser = $users[$email] ?? null;

    $waitSeconds = petrova_auth_wait_seconds('admin', $email);
    if ($waitSeconds > 0) {
        $error = 'Çok fazla hatalı deneme yapıldı. ' . $waitSeconds . ' saniye sonra tekrar deneyin.';
    } elseif ($admin === null || !is_array($siteUser) || !petrova_verify_user_password($siteUser, $password)) {
        petrova_record_auth_failure('admin', $email);
        $error = 'Yönetici e-postası veya şifresi hatalı.';
    } else {
        petrova_clear_auth_failures('admin', $email);
        petrova_admin_login($admin);
        petrova_admin_log('login');
        header('Location: ' . $redirect);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Petrova | Admin Girişi</title>
    <style>
        * { box-sizing:border-box; font-family:Arial,sans-serif; }
        body { margin:0; min-height:100vh; display:grid; place-items:center; background:#f5f7f8; color:#1e272e; }
        .panel { width:min(440px, calc(100vw - 2rem)); background:#fff; border:1px solid #e7ebee; border-radius:12px; padding:2rem; box-shadow:0 18px 60px rgba(30,39,46,0.08); }
        h1 { margin:0 0 0.45rem; font-size:1.8rem; }
        p { color:#57606a; margin:0 0 1.3rem; line-height:1.45; }
        label { display:block; font-weight:700; font-size:0.9rem; margin:0.8rem 0 0.35rem; }
        input { width:100%; padding:0.82rem; border:1px solid #d8dee4; border-radius:8px; }
        button, .link { display:inline-block; border:0; border-radius:8px; padding:0.82rem 1rem; font-weight:700; text-decoration:none; cursor:pointer; }
        button { width:100%; margin-top:1rem; color:#fff; background:#27ae60; }
        .link { margin-top:0.9rem; color:#1e272e; background:#eef2f4; }
        .error { padding:0.75rem; border:1px solid #ffc9c3; border-radius:8px; background:#fff2f0; color:#c0392b; margin-bottom:1rem; }
    </style>
</head>
<body>
    <main class="panel">
        <h1>Admin Girişi</h1>
        <p>Yalnızca yönetici veya editör rolü olan aktif hesaplar panele girebilir.</p>
        <?php if ($error !== ''): ?><div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <form method="post">
            <?php echo petrova_csrf_input(); ?>
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8'); ?>">
            <label>E-posta</label>
            <input type="email" name="email" required>
            <label>Şifre</label>
            <input type="password" name="password" required>
            <button type="submit">Panele Gir</button>
        </form>
        <?php if (!petrova_has_manager_admin()): ?>
            <a class="link" href="<?php echo htmlspecialchars(petrova_url('admin/setup.php'), ENT_QUOTES, 'UTF-8'); ?>">İlk yöneticiyi oluştur</a>
        <?php endif; ?>
    </main>
</body>
</html>
