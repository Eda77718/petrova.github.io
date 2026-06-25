<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/engagement_store.php';
petrova_start_session();
include __DIR__ . '/../app/config.php';
if (petrova_maintenance_enabled() && empty($_SESSION['admin_logged_in'])) {
    http_response_code(503);
    header('Retry-After: 3600');
    ?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($site_name, ENT_QUOTES, 'UTF-8'); ?> | Bakım Modu</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(petrova_asset('css/style.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body style="min-height:100vh;display:grid;place-items:center;padding:2rem;background:#f8fafc;">
    <main style="max-width:560px;background:#fff;border:1px solid #e8edf2;border-radius:20px;padding:2.4rem;text-align:center;box-shadow:0 18px 50px rgba(15,23,42,0.08);">
        <img src="<?php echo htmlspecialchars(petrova_asset('img/logo.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($site_name, ENT_QUOTES, 'UTF-8'); ?>" style="height:72px;width:auto;margin-bottom:1rem;">
        <h1 style="margin-bottom:0.7rem;">Kısa bir bakım arası</h1>
        <p style="color:#57606a;line-height:1.7;"><?php echo htmlspecialchars($site_name, ENT_QUOTES, 'UTF-8'); ?> şu anda güncelleniyor. Biraz sonra tekrar deneyin.</p>
    </main>
</body>
</html>
    <?php
    exit;
}
$metaTitle = $page_meta_title ?? (petrova_setting('seo_title') ?: ($site_name . ' | ' . $tagline));
$metaDescription = $page_meta_description ?? (petrova_setting('seo_description') ?: 'Petrova ile sahiplendirme ilanlarını inceleyin, bakım rehberlerini okuyun ve veterinerlere ulaşın.');
$canonicalUrl = petrova_absolute_url((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? petrova_url('index.php')), PHP_URL_PATH));
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="canonical" href="<?php echo htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?php echo htmlspecialchars($site_name, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars(petrova_absolute_url(petrova_setting('seo_image', 'assets/hero.png')), ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars(petrova_absolute_url(petrova_setting('seo_image', 'assets/hero.png')), ENT_QUOTES, 'UTF-8'); ?>">
    <script type="application/ld+json"><?php echo json_encode(['@context'=>'https://schema.org','@type'=>'WebSite','name'=>$site_name,'url'=>petrova_absolute_url()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(petrova_asset('css/style.css'), ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        window.petrovaFavorites = {
            loggedIn: <?php echo !empty($_SESSION['user_logged_in']) ? 'true' : 'false'; ?>,
            endpoint: <?php echo json_encode(petrova_url('pages/favorites_api.php')); ?>,
            csrf: <?php echo json_encode(petrova_csrf_token()); ?>
        };
        window.petrovaNoImage = <?php echo json_encode(petrova_asset('img/no-image.png')); ?>;
        document.addEventListener('error', function (event) {
            const node = event.target;
            if (node && node.tagName === 'IMG' && !node.dataset.fallbackApplied) {
                node.dataset.fallbackApplied = '1';
                node.src = window.petrovaNoImage;
            }
        }, true);
    </script>
</head>
<body>

    <header>
        <a href="<?php echo htmlspecialchars(petrova_url('index.php'), ENT_QUOTES, 'UTF-8'); ?>" class="logo">
            <img src="<?php echo htmlspecialchars(petrova_url(petrova_setting('logo_path', 'assets/img/logo.png')), ENT_QUOTES, 'UTF-8'); ?>" alt="Petrova Logo" style="height: 80px; width: auto;">
        </a>
        <nav id="main-nav">
            <ul>
                <li><a href="<?php echo htmlspecialchars(petrova_url('index.php'), ENT_QUOTES, 'UTF-8'); ?>">Anasayfa</a></li>
                <li><a href="<?php echo htmlspecialchars(petrova_url('listings.php'), ENT_QUOTES, 'UTF-8'); ?>">Tüm İlanlar</a></li>
                <li><a href="<?php echo htmlspecialchars(petrova_url('pages/care-guides.php'), ENT_QUOTES, 'UTF-8'); ?>">Bakım Rehberi</a></li>
                <li><a href="<?php echo htmlspecialchars(petrova_url('pages/adoption-guide.php'), ENT_QUOTES, 'UTF-8'); ?>">Sahiplendirme</a></li>
                <li><a href="<?php echo htmlspecialchars(petrova_url('pages/add-listing.php'), ENT_QUOTES, 'UTF-8'); ?>">İlan Ver</a></li>
                <li><a href="<?php echo htmlspecialchars(petrova_url('pages/veterinarians.php'), ENT_QUOTES, 'UTF-8'); ?>">Veterinerler</a></li>
                <li><a href="<?php echo htmlspecialchars(petrova_url('breeds.php'), ENT_QUOTES, 'UTF-8'); ?>">Irk Ansiklopedisi <span class="badge-new">Yeni</span></a></li>
            </ul>
        </nav>
        <div class="auth-buttons">
            <?php if (!empty($_SESSION['user_logged_in'])): ?>
                <?php $headerUnread = petrova_unread_notification_count((string)($_SESSION['user_email'] ?? '')); ?>
                <?php $headerUnreadMessages = petrova_unread_message_count((string)($_SESSION['user_email'] ?? '')); ?>
                <a href="<?php echo htmlspecialchars(petrova_url('pages/notifications.php'), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline" aria-label="Bildirimler" title="Bildirimler"><i class="fas fa-bell"></i><?php if ($headerUnread): ?> <strong><?php echo (int)$headerUnread; ?></strong><?php endif; ?></a>
                <a href="<?php echo htmlspecialchars(petrova_url('pages/messages.php'), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline" aria-label="Mesajlar" title="Mesajlar"><i class="fas fa-comments"></i><?php if ($headerUnreadMessages): ?> <strong><?php echo (int)$headerUnreadMessages; ?></strong><?php endif; ?></a>
                <a href="<?php echo htmlspecialchars(petrova_url('index.php?view=dashboard'), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-primary">Profilim</a>
                <form method="post" action="<?php echo htmlspecialchars(petrova_url('pages/logout.php'), ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo petrova_csrf_input(); ?>
                    <button class="btn btn-outline" type="submit">Çıkış Yap</button>
                </form>
            <?php else: ?>
                <a href="<?php echo htmlspecialchars(petrova_url('pages/login.php'), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline">Giriş Yap</a>
                <a href="<?php echo htmlspecialchars(petrova_url('pages/register.php'), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-primary">Üye Ol</a>
            <?php endif; ?>
        </div>
        <div class="menu-toggle" onclick="toggleMenu()">
            <i class="fas fa-bars"></i>
        </div>
    </header>
