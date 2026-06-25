<?php
require_once __DIR__ . '/app/security.php';
require_once __DIR__ . '/app/listing_reports.php';
require_once __DIR__ . '/app/engagement_store.php';
include 'layouts/header.php';
include __DIR__ . '/app/listings_source.php';
include_once __DIR__ . '/app/time_helper.php';
include_once __DIR__ . '/app/listing_images.php';

$pet_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pet = null;
foreach ($public_listings as $item) {
    if ((int)($item['id'] ?? 0) === $pet_id) {
        $pet = $item;
        break;
    }
}

$reportMessage = '';
$reportError = '';
$engagementMessage = '';
$engagementError = '';
if ($pet && $_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
}
if ($pet && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'report_listing')) {
    $reason = trim((string)($_POST['reason'] ?? ''));
    $details = trim((string)($_POST['details'] ?? ''));
    $reporterEmail = trim((string)($_SESSION['user_email'] ?? ''));
    if (empty($_SESSION['user_logged_in'])) {
        $reportError = 'İlanı şikayet etmek için giriş yapmalısın.';
    } elseif ($reason === '' || $details === '') {
        $reportError = 'Şikayet nedeni ve açıklama zorunludur.';
    } else {
        $savedReport = petrova_save_listing_report([
            'listing_id' => $pet_id,
            'reporter_email' => $reporterEmail,
            'reason' => $reason,
            'details' => $details,
        ]);
        $reportMessage = !empty($savedReport['ok']) ? 'Bildirimin alındı. İnceleme sırasında gerekirse iletişime geçebiliriz.' : '';
        $reportError = (string)($savedReport['error'] ?? '');
    }
}
if ($pet && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'adoption_request')) {
    if (empty($_SESSION['user_logged_in'])) {
        $engagementError = 'Başvuru yapmak için giriş yapmalısın.';
    } else {
        $result = petrova_save_adoption_request($pet, $_POST, (string)($_SESSION['user_email'] ?? ''));
        $engagementMessage = !empty($result['ok']) ? 'Başvurun ilan sahibine iletildi.' : '';
        $engagementError = (string)($result['error'] ?? '');
    }
}
if ($pet && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'send_message')) {
    if (empty($_SESSION['user_logged_in'])) {
        $engagementError = 'Mesaj göndermek için giriş yapmalısın.';
    } else {
        $result = petrova_send_listing_message($pet, (string)($_SESSION['user_email'] ?? ''), (string)($_POST['message_body'] ?? ''));
        $engagementMessage = !empty($result['ok']) ? 'Mesajın gönderildi.' : '';
        $engagementError = (string)($result['error'] ?? '');
    }
}

if (!$pet) {
    echo "<div class='container' style='padding: 5rem 5%; text-align: center;'><h2>İlan bulunamadı!</h2><a href='index.php' class='btn btn-primary'>Geri Dön</a></div>";
    include 'layouts/footer.php';
    exit;
}

$image_path = $pet['image'] ?? 'assets/img/no-image.png';
if (empty($image_path) || (substr($image_path, 0, 1) !== '/' && !preg_match('/^https?:\/\//i', $image_path) && !file_exists(__DIR__ . '/' . $image_path))) {
    $image_path = 'assets/img/no-image.png';
}
$image_path = petrova_image_webp_asset($image_path);
$galleryImages = array_values(array_filter(petrova_listing_image_paths($pet), 'petrova_listing_image_exists'));
$galleryImages = array_map('petrova_image_webp_asset', $galleryImages);
if (!$galleryImages) $galleryImages = [$image_path];

$typeMapTr = [
    'dog' => 'Köpek',
    'cat' => 'Kedi',
    'bird' => 'Kuş',
    'rodent' => 'Kemirgen',
    'reptile' => 'Sürüngen',
    'poultry' => 'Kümes Hayvanları'
];
$typeKey = strtolower((string)($pet['type'] ?? ''));
$typeLabel = $typeMapTr[$typeKey] ?? ucfirst($typeKey);
$applyCopy = petrova_listing_apply_copy($pet);

?>

<style>
    .details-page { padding: 4rem 5%; max-width: 1200px; margin: 0 auto; }
    .details-grid { display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 3rem; align-items: start; }
    
    .details-gallery { 
        background: #f8fafc; 
        border-radius: 32px; 
        overflow: hidden; 
        box-shadow: var(--shadow-md); 
        position: sticky; 
        top: 120px; 
        display: flex;
        flex-direction: column;
        border: 1px solid rgba(0,0,0,0.05);
    }
    .main-img-container {
        width: 100%;
        height: 450px;
        background: #f1f5f9;
        overflow: hidden;
    }
    .main-img {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: cover;
        object-position: center;
        transition: 0.3s;
    }
    
    .details-content { background: white; padding: 2.5rem; border-radius: 32px; box-shadow: var(--shadow-md); }
    .details-header { margin-bottom: 2rem; border-bottom: 1px solid #f1f5f9; padding-bottom: 2rem; }
    .details-title { font-size: 2.2rem; font-weight: 800; margin-bottom: 0.5rem; color: var(--dark); letter-spacing: -1px; }
    .details-meta { display: flex; gap: 1.5rem; color: var(--gray); font-size: 1rem; font-weight: 500; }
    .details-meta i { color: var(--primary); margin-right: 0.5rem; }

    .details-section { margin-bottom: 2rem; }
    .details-section h4 { font-size: 1.2rem; font-weight: 800; margin-bottom: 1rem; color: var(--dark); display: flex; align-items: center; gap: 0.8rem; }
    .details-section h4::after { content: ''; flex: 1; height: 1px; background: #f1f5f9; }
    
    .features-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .feature-item { background: var(--light); padding: 1rem; border-radius: 16px; display: flex; flex-direction: column; gap: 0.2rem; }
    .feature-label { font-size: 0.75rem; color: var(--gray); font-weight: 700; text-transform: uppercase; }
    .feature-value { font-size: 1rem; font-weight: 700; color: var(--dark); }

    .details-desc { color: #475569; line-height: 1.8; font-size: 1.05rem; }

    .contact-card { background: var(--primary-gradient); padding: 2rem; border-radius: 24px; color: white; text-align: center; margin-top: 2rem; }
    .contact-card h5 { font-size: 1.2rem; font-weight: 800; margin-bottom: 1rem; }
    .btn-contact { background: white; color: var(--primary); width: 100%; border: none; padding: 1rem; border-radius: 14px; font-weight: 800; cursor: pointer; transition: 0.3s; margin-top: 1rem; display: block; text-decoration: none; }
    .btn-contact:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
    .disabled-btn { pointer-events: none; opacity: 0.7; }
    .report-card { margin-top: 1.2rem; padding: 1.4rem; border-radius: 20px; background: #fff7ed; border: 1px solid #fed7aa; }
    .report-card h5 { font-size: 1rem; margin-bottom: 0.35rem; }
    .report-form { display:grid; gap:0.7rem; margin-top:0.9rem; }
    .report-form input, .report-form select, .report-form textarea { width:100%; padding:0.8rem; border:1px solid #e2e8f0; border-radius:12px; background:#fff; }
    .report-note { padding:0.75rem; border-radius:12px; font-weight:700; }
    .report-ok { background:#e9f9ef; color:#1f8f4c; border:1px solid #bde8cb; }
    .report-error { background:#fff0f0; color:#c0392b; border:1px solid #ffd0d0; }
    .apply-form { display:grid; gap:0.75rem; margin-top:1rem; text-align:left; }
    .apply-form input, .apply-form select, .apply-form textarea { width:100%; border:1px solid rgba(255,255,255,0.5); border-radius:12px; padding:0.8rem; }
    .apply-form .split { display:grid; grid-template-columns:1fr 1fr; gap:0.75rem; }
    .contact-note { margin-top:0.85rem; padding:0.75rem; border-radius:12px; background:rgba(255,255,255,0.14); }

    @media (max-width: 992px) {
        .details-grid { grid-template-columns: 1fr; }
        .details-gallery { position: static; }
        .main-img-container { height: 320px; }
    }
</style>

<div class="details-page">
    <nav style="margin-bottom: 2rem;">
        <a href="index.php" style="text-decoration: none; color: var(--gray); font-weight: 600; font-size: 0.9rem;">
            <i class="fas fa-arrow-left"></i> İlanlara Geri Dön
        </a>
    </nav>

    <div class="details-grid">
        <div class="details-gallery">
            <div class="main-img-container">
                <img src="<?php echo htmlspecialchars($image_path, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($pet['name'] ?? 'İlan', ENT_QUOTES, 'UTF-8'); ?>" class="main-img" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars(petrova_asset('img/no-image.png'), ENT_QUOTES, 'UTF-8'); ?>';">
            </div>
            <div style="padding: 1.5rem; display: flex; gap: 1rem; flex-wrap:wrap;">
                <?php foreach ($galleryImages as $galleryImage): ?>
                    <img src="<?php echo htmlspecialchars($galleryImage, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars(petrova_asset('img/no-image.png'), ENT_QUOTES, 'UTF-8'); ?>';" style="width: 80px; height: 80px; border-radius: 12px; object-fit: cover; border: 2px solid var(--primary);">
                <?php endforeach; ?>
            </div>
        </div>

        <div class="details-content">
            <div class="details-header">
                <span class="card-tag" style="background: <?php echo htmlspecialchars($pet['tag_color'] ?? '#2ecc71', ENT_QUOTES, 'UTF-8'); ?>; position: static; display: inline-block; margin-bottom: 1rem;"><?php echo htmlspecialchars($pet['tag'] ?? 'İlan', ENT_QUOTES, 'UTF-8'); ?></span>
                <h1 class="details-title"><?php echo htmlspecialchars($pet['name'] ?? 'İsimsiz', ENT_QUOTES, 'UTF-8'); ?></h1>
                <div class="details-meta">
                    <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($pet['location'] ?? 'Konum Yok', ENT_QUOTES, 'UTF-8'); ?></span>
                    <span><i class="fas fa-clock"></i> <?php echo petrova_time_ago($pet['created_at'] ?? ''); ?></span>
                </div>
            </div>

            <div class="details-section">
                <h4><i class="fas fa-info-circle"></i> Temel Bilgiler</h4>
                <div class="features-grid">
                    <div class="feature-item">
                        <span class="feature-label">Tür</span>
                        <span class="feature-value"><?php echo htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-label">Cins / Irk</span>
                        <span class="feature-value"><?php echo htmlspecialchars($pet['breed'] ?? 'Melez', ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-label">Yaş</span>
                        <span class="feature-value"><?php echo htmlspecialchars($pet['age'] ?? ($pet['age_group'] ?? 'Belirtilmemiş'), ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-label">Cinsiyet</span>
                        <span class="feature-value"><?php echo htmlspecialchars($pet['gender'] ?? 'Belirtilmemiş', ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <?php if (trim((string)($pet['posted_by'] ?? '')) !== ''): ?>
                    <div class="feature-item">
                        <span class="feature-label">Kimden</span>
                        <span class="feature-value"><?php echo htmlspecialchars((string)$pet['posted_by'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="details-section">
                <h4><i class="fas fa-align-left"></i> Açıklama</h4>
                <p class="details-desc">
                    <?php echo htmlspecialchars($pet['desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </div>

            <div class="contact-card">
                <h5><?php echo htmlspecialchars($applyCopy['heading'], ENT_QUOTES, 'UTF-8'); ?></h5>
                <p style="font-size: 0.9rem; opacity: 0.9;">Telefon bilgisi paylaşılmadan başvuru ve ilk iletişim Petrova içinde yürür.</p>
                <?php if ($engagementMessage !== ''): ?><div class="contact-note"><?php echo htmlspecialchars($engagementMessage, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                <?php if ($engagementError !== ''): ?><div class="contact-note"><?php echo htmlspecialchars($engagementError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                <?php if (empty($_SESSION['user_logged_in'])): ?>
                    <a class="btn-contact" href="<?php echo htmlspecialchars(petrova_url('pages/login.php?redirect=' . rawurlencode(petrova_url('details.php?id=' . $pet_id))), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($applyCopy['login_cta'], ENT_QUOTES, 'UTF-8'); ?></a>
                <?php else: ?>
                    <form method="post" class="apply-form">
                        <?php echo petrova_csrf_input(); ?><input type="hidden" name="action" value="adoption_request">
                        <div class="split"><input name="full_name" value="<?php echo htmlspecialchars((string)($_SESSION['user_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ad soyad" required><input name="phone" placeholder="Telefon" required></div>
                        <div class="split"><input name="city" value="<?php echo htmlspecialchars((string)($_SESSION['user_city'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Şehir" required><select name="home_status" required><option value="">Ev durumu</option><option>Bahçeli ev</option><option>Apartman</option><option>Müstakil ev</option></select></div>
                        <textarea name="adoption_reason" rows="2" placeholder="<?php echo htmlspecialchars($applyCopy['reason_placeholder'], ENT_QUOTES, 'UTF-8'); ?>" required></textarea>
                        <label style="font-weight:700;"><input type="checkbox" name="has_pet_experience" value="1" style="width:auto;"> Daha önce hayvan baktım</label>
                        <textarea name="note" rows="2" placeholder="Ek not"></textarea>
                        <button class="btn-contact" type="submit"><?php echo htmlspecialchars($applyCopy['submit'], ENT_QUOTES, 'UTF-8'); ?></button>
                    </form>
                    <form method="post" class="apply-form">
                        <?php echo petrova_csrf_input(); ?><input type="hidden" name="action" value="send_message">
                        <textarea name="message_body" rows="2" placeholder="İlan sahibine site içinden mesaj yaz." required></textarea>
                        <button class="btn-contact" type="submit" style="background:rgba(255,255,255,0.1);color:white;border:1px solid white;"><i class="fas fa-comments"></i> Mesaj Gönder</button>
                    </form>
                <?php endif; ?>
            </div>

            <section class="report-card">
                <h5>Bu ilanda sorun mu var?</h5>
                <p style="color:#7c2d12;font-size:0.9rem;">Sahte, spam veya dolandırıcılık şüphesi taşıyan ilanı bildir.</p>
                <?php if ($reportMessage !== ''): ?><div class="report-note report-ok"><?php echo htmlspecialchars($reportMessage, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                <?php if ($reportError !== ''): ?><div class="report-note report-error"><?php echo htmlspecialchars($reportError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                <?php if (empty($_SESSION['user_logged_in'])): ?><a class="btn btn-outline" href="<?php echo htmlspecialchars(petrova_url('pages/login.php?redirect=' . rawurlencode(petrova_url('details.php?id=' . $pet_id))), ENT_QUOTES, 'UTF-8'); ?>" style="background:#fff;margin-top:.8rem;">Şikayet İçin Giriş Yap</a><?php else: ?><form class="report-form" method="post">
                    <?php echo petrova_csrf_input(); ?>
                    <input type="hidden" name="action" value="report_listing">
                    <select name="reason" required>
                        <option value="">Neden seçiniz</option>
                        <option>Sahte ilan</option>
                        <option>Spam</option>
                        <option>Uygunsuz içerik</option>
                        <option>Dolandırıcılık şüphesi</option>
                        <option>Diğer</option>
                    </select>
                    <textarea name="details" rows="3" placeholder="Kısaca ne gördüğünü yaz." required></textarea>
                    <button class="btn btn-outline" type="submit" style="background:#fff;">İlanı Bildir</button>
                </form><?php endif; ?>
            </section>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
