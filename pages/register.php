<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/account_tokens.php';
petrova_start_session();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = petrova_normalize_email((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));
    $passwordAgain = trim((string)($_POST['password_again'] ?? ''));

    if ($name === '' || $email === '' || $phone === '' || $city === '' || $password === '' || $passwordAgain === '') {
        $error = 'Lütfen tüm alanları doldurun.';
    } elseif ($password !== $passwordAgain) {
        $error = 'Şifreler eşleşmiyor.';
    } elseif (petrova_find_site_user($email)) {
        $error = 'Bu e-posta ile kayıtlı bir hesap var.';
    } else {
        $users = petrova_get_site_users();
        $users[$email] = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'city' => $city,
            'password' => password_hash($password, PASSWORD_DEFAULT)
        ];
        petrova_save_site_users($users);
        $createdUser = petrova_find_site_user($email);
        if ($createdUser) petrova_issue_verification_mail($createdUser);

        session_regenerate_id(true);
        $_SESSION['user_logged_in'] = true;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_city'] = $city;
        header('Location: ' . petrova_url('index.php?view=dashboard&verify=required'));
        exit;
    }
}

include '../layouts/header.php';
?>
<main class="auth-page">
    <section class="auth-panel auth-intro">
        <div>
            <h1>Petrova ailesine katıl.</h1>
            <p>Can dostların için ilan oluştur, başvuruları takip et ve güvenli topluluğun parçası ol.</p>
            <div class="auth-bullets">
                <div><i class="fas fa-check"></i> Ücretsiz üyelik</div>
                <div><i class="fas fa-bullhorn"></i> Onaylı ilan yayınlama</div>
                <div><i class="fas fa-comments"></i> Daha düzenli iletişim</div>
            </div>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-form-header">
            <h2>Üye Ol</h2>
            <p>Hesabınızı oluşturun ve ilan verme akışına başlayın.</p>
        </div>
        <?php if ($error): ?>
            <div class="auth-note auth-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <form class="auth-form" method="post">
            <?php echo petrova_csrf_input(); ?>
            <div class="auth-field">
                <label>Ad Soyad</label>
                <input type="text" name="name" placeholder="Adınız Soyadınız" required>
            </div>
            <div class="auth-grid">
                <div class="auth-field">
                    <label>E-posta</label>
                    <input type="email" name="email" placeholder="ornek@mail.com" required>
                </div>
                <div class="auth-field">
                    <label>Telefon</label>
                    <input type="tel" name="phone" placeholder="05xx xxx xx xx" required>
                </div>
            </div>
            <div class="auth-field">
                <label>Şehir</label>
                <select name="city" required>
                    <option value="">Seçiniz</option>
                    <?php foreach ($provinces as $province): ?>
                        <option><?php echo htmlspecialchars($province, ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="auth-grid">
                <div class="auth-field">
                    <label>Şifre</label>
                    <input type="password" name="password" required>
                </div>
                <div class="auth-field">
                    <label>Şifre Tekrar</label>
                    <input type="password" name="password_again" required>
                </div>
            </div>
            <button class="btn btn-primary auth-submit" type="submit">Üye Ol</button>
        </form>
        <a class="btn btn-outline auth-submit" href="<?php echo htmlspecialchars(petrova_url('pages/google_auth.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:block;text-align:center;margin-top:0.8rem;">Google ile devam et</a>
        <div class="auth-switch">
            Zaten hesabın var mı? <a href="<?php echo htmlspecialchars(petrova_url('pages/login.php'), ENT_QUOTES, 'UTF-8'); ?>">Giriş Yap</a>
        </div>
    </section>
</main>
<?php include '../layouts/footer.php'; ?>
