<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/auth_throttle.php';
petrova_start_session();
$defaultRedirect = petrova_url('index.php?view=dashboard');
$redirect = petrova_safe_redirect((string)($_GET['redirect'] ?? $defaultRedirect), $defaultRedirect);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $email = petrova_normalize_email((string)($_POST['email'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));
    $redirect = petrova_safe_redirect((string)($_POST['redirect'] ?? $defaultRedirect), $defaultRedirect);

    $waitSeconds = petrova_auth_wait_seconds('site', $email);
    if ($waitSeconds > 0) {
        $error = 'Çok fazla hatalı deneme yapıldı. ' . $waitSeconds . ' saniye sonra tekrar deneyin.';
    } elseif ($email === '' || $password === '') {
        $error = 'E-posta ve şifre zorunludur.';
    } else {
        $users = petrova_get_site_users();
        $user = $users[$email] ?? null;
        if (!$user || !petrova_verify_user_password($user, $password)) {
            petrova_record_auth_failure('site', $email);
            $error = 'E-posta veya şifre hatalı.';
        } else {
            petrova_clear_auth_failures('site', $email);
            session_regenerate_id(true);
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_name'] = (string)($user['name'] ?? $email);
            $_SESSION['user_city'] = (string)($user['city'] ?? '');
            header('Location: ' . $redirect);
            exit;
        }
    }
}

include '../layouts/header.php';
?>
<main class="auth-page">
    <section class="auth-panel auth-intro">
        <div>
            <h1>Petrova hesabına hoş geldin.</h1>
            <p>İlanlarını yönet, favorilerini takip et ve sahiplendirme sürecini güvenle ilerlet.</p>
            <div class="auth-bullets">
                <div><i class="fas fa-paw"></i> İlan verme ve takip</div>
                <div><i class="fas fa-heart"></i> Favori dostlar ve veterinerler</div>
                <div><i class="fas fa-shield-alt"></i> Onaylı ve güvenli akış</div>
            </div>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-form-header">
            <h2>Giriş Yap</h2>
            <p>İlan verebilmek için hesabınıza giriş yapın.</p>
        </div>
        <?php if ($error): ?>
            <div class="auth-note auth-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <form class="auth-form" method="post">
            <?php echo petrova_csrf_input(); ?>
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="auth-field">
                <label>E-posta</label>
                <input type="email" name="email" placeholder="ornek@mail.com" required>
            </div>
            <div class="auth-field">
                <label>Şifre</label>
                <input type="password" name="password" placeholder="Şifreniz" required>
            </div>
            <button class="btn btn-primary auth-submit" type="submit">Giriş Yap</button>
        </form>
        <a class="btn btn-outline auth-submit" href="<?php echo htmlspecialchars(petrova_url('pages/google_auth.php?redirect=' . rawurlencode($redirect)), ENT_QUOTES, 'UTF-8'); ?>" style="display:block;text-align:center;margin-top:0.8rem;">Google ile devam et</a>
        <div class="auth-switch"><a href="<?php echo htmlspecialchars(petrova_url('pages/forgot-password.php'), ENT_QUOTES, 'UTF-8'); ?>">Şifremi unuttum</a></div>
        <div class="auth-switch">
            Hesabın yok mu? <a href="<?php echo htmlspecialchars(petrova_url('pages/register.php'), ENT_QUOTES, 'UTF-8'); ?>">Üye Ol</a>
        </div>
    </section>
</main>
<?php include '../layouts/footer.php'; ?>
