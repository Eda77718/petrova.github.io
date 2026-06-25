<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/account_tokens.php';
petrova_start_session();
$userId = petrova_consume_account_token('email_verifications', (string)($_GET['token'] ?? ''));
$ok = $userId > 0;
if ($ok) petrova_mark_user_email_verified($userId);
include __DIR__ . '/../layouts/header.php';
?>
<main class="auth-page"><section class="auth-panel" style="max-width:620px;margin:auto;">
    <div class="auth-form-header"><h2><?php echo $ok ? 'E-posta doğrulandı' : 'Bağlantı geçersiz'; ?></h2></div>
    <p><?php echo $ok ? 'Artık güvenli şekilde ilan verebilirsin.' : 'Doğrulama bağlantısı kullanılmış veya süresi dolmuş.'; ?></p>
    <a class="btn btn-primary auth-submit" href="<?php echo htmlspecialchars(petrova_url($ok ? 'pages/add-listing.php' : 'pages/login.php'), ENT_QUOTES, 'UTF-8'); ?>">Devam Et</a>
</section></main>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
