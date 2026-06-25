<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/account_tokens.php';
$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $user = petrova_find_site_user((string)($_POST['email'] ?? ''));
    if ($user) petrova_issue_password_reset_mail($user);
    $sent = true;
}
include __DIR__ . '/../layouts/header.php';
?>
<main class="auth-page"><section class="auth-panel" style="max-width:620px;margin:auto;">
    <div class="auth-form-header"><h2>Şifremi unuttum</h2><p>Hesabın varsa sıfırlama bağlantısı e-posta adresine gönderilir.</p></div>
    <?php if ($sent): ?><div class="auth-note">İstek alındı. Gelen kutunu kontrol et.</div><?php endif; ?>
    <form method="post" class="auth-form"><?php echo petrova_csrf_input(); ?><div class="auth-field"><label>E-posta</label><input type="email" name="email" required></div><button class="btn btn-primary auth-submit" type="submit">Bağlantı Gönder</button></form>
</section></main>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
