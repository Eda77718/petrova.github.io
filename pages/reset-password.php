<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/account_tokens.php';
$error = '';
$done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $password = (string)($_POST['password'] ?? '');
    $again = (string)($_POST['password_again'] ?? '');
    $userId = $password !== '' && $password === $again ? petrova_consume_account_token('password_resets', (string)($_POST['token'] ?? '')) : 0;
    if ($userId <= 0) $error = 'Bağlantı geçersiz veya şifreler eşleşmiyor.';
    else {
        $row = petrova_db()->query('SELECT email FROM users WHERE id=' . (int)$userId . ' LIMIT 1')->fetch_assoc();
        petrova_set_user_password((string)($row['email'] ?? ''), $password);
        $done = true;
    }
}
include __DIR__ . '/../layouts/header.php';
?>
<main class="auth-page"><section class="auth-panel" style="max-width:620px;margin:auto;">
    <div class="auth-form-header"><h2>Yeni şifre belirle</h2></div>
    <?php if ($error): ?><div class="auth-note auth-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <?php if ($done): ?><div class="auth-note">Şifren güncellendi.</div><a class="btn btn-primary auth-submit" href="<?php echo htmlspecialchars(petrova_url('pages/login.php'), ENT_QUOTES, 'UTF-8'); ?>">Giriş Yap</a><?php else: ?>
    <form method="post" class="auth-form"><?php echo petrova_csrf_input(); ?><input type="hidden" name="token" value="<?php echo htmlspecialchars((string)($_GET['token'] ?? $_POST['token'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><div class="auth-field"><label>Yeni Şifre</label><input type="password" name="password" minlength="8" required></div><div class="auth-field"><label>Yeni Şifre Tekrar</label><input type="password" name="password_again" minlength="8" required></div><button class="btn btn-primary auth-submit" type="submit">Şifreyi Güncelle</button></form>
    <?php endif; ?>
</section></main>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
