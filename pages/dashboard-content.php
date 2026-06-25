<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/listing_store.php';
require_once __DIR__ . '/../app/engagement_store.php';

$userName = $_SESSION['user_name'] ?? 'Üye';
$userEmail = petrova_normalize_email((string)($_SESSION['user_email'] ?? ''));
$firstName = trim(explode(' ', $userName)[0] ?? 'Üye');

$allListings = petrova_get_listings();
$deleteMessage = '';
$passwordMessage = '';
$passwordError = '';
$profileMessage = '';
$dashboardUser = petrova_find_site_user($userEmail);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'update_password')) {
    petrova_require_csrf();
    $currentPassword = trim((string)($_POST['current_password'] ?? ''));
    $newPassword = trim((string)($_POST['new_password'] ?? ''));
    $newPasswordAgain = trim((string)($_POST['new_password_again'] ?? ''));
    $siteUsers = petrova_get_site_users();
    $currentUser = $siteUsers[$userEmail] ?? null;

    if ($userEmail === '' || !$currentUser) {
        $passwordError = 'Oturum bilgisi bulunamadı. Lütfen tekrar giriş yapın.';
    } elseif ($currentPassword === '' || $newPassword === '' || $newPasswordAgain === '') {
        $passwordError = 'Şifre değiştirmek için tüm alanları doldurun.';
    } elseif (!petrova_verify_user_password($currentUser, $currentPassword)) {
        $passwordError = 'Mevcut şifreniz hatalı.';
    } elseif ($newPassword !== $newPasswordAgain) {
        $passwordError = 'Yeni şifreler eşleşmiyor.';
    } else {
        petrova_set_user_password($userEmail, $newPassword);
        $passwordMessage = 'Şifreniz güncellendi.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'update_profile')) {
    petrova_require_csrf();
    if ($dashboardUser) {
        $dashboardUser = petrova_upsert_site_user(array_merge($dashboardUser, [
            'name' => trim((string)($_POST['name'] ?? $dashboardUser['name'] ?? '')),
            'phone' => trim((string)($_POST['phone'] ?? $dashboardUser['phone'] ?? '')),
            'city' => trim((string)($_POST['city'] ?? $dashboardUser['city'] ?? '')),
            'avatar_url' => trim((string)($_POST['avatar_url'] ?? $dashboardUser['avatar_url'] ?? '')),
        ]));
        $_SESSION['user_name'] = (string)($dashboardUser['name'] ?? $_SESSION['user_name'] ?? '');
        $_SESSION['user_city'] = (string)($dashboardUser['city'] ?? $_SESSION['user_city'] ?? '');
        $profileMessage = 'Profil bilgilerin güncellendi.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'delete_my_listing')) {
    petrova_require_csrf();
    $deleteId = (int)($_POST['id'] ?? 0);
    if (petrova_delete_listing($deleteId, $userEmail)) {
        $allListings = petrova_get_listings();
        $deleteMessage = 'İlanın silindi.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'adoption_status')) {
    petrova_require_csrf();
    petrova_update_adoption_request((int)($_POST['request_id'] ?? 0), $userEmail, (string)($_POST['status'] ?? ''));
}

$myListings = $userEmail !== '' ? petrova_user_listings($userEmail) : [];
$myApplications = $userEmail !== '' ? petrova_adoption_requests_for_user($userEmail) : [];
$dashboardNotifications = $userEmail !== '' ? petrova_user_notifications($userEmail, 4) : [];

$totalListings = count($myListings);
$liveListings = 0;
$pendingListings = 0;
$passiveListings = 0;
foreach ($myListings as $row) {
    $st = trim((string)($row['status'] ?? 'Onay Bekliyor'));
    if ($st === 'Yayında') $liveListings++;
    elseif ($st === 'Pasif') $passiveListings++;
    else $pendingListings++;
}

$recentListings = $myListings;
usort($recentListings, function ($a, $b) {
    $ta = strtotime((string)($a['created_at'] ?? '')) ?: 0;
    $tb = strtotime((string)($b['created_at'] ?? '')) ?: 0;
    return $tb <=> $ta;
});
$recentListings = array_slice($recentListings, 0, 6);
?>
<style>
    .dashboard-container { max-width: 1300px; margin: 4rem auto; padding: 0 5%; display: grid; grid-template-columns: 280px 1fr; gap: 3rem; position: relative; z-index: 1; }
    .dashboard-sidebar { background: white; padding: 2rem; border-radius: 30px; box-shadow: 0 10px 40px rgba(0,0,0,0.03); height: fit-content; border: 1px solid #eee; position: sticky; top: 110px; z-index: 2; align-self: start; }
    .dashboard-container > main { min-width: 0; position: relative; z-index: 1; }
    .user-profile { text-align: center; margin-bottom: 2rem; padding-bottom: 2rem; border-bottom: 1px solid #f0f0f0; }
    .user-avatar { width: 80px; height: 80px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 1rem; border: 5px solid #e8f8f5; }
    .sidebar-menu { list-style: none; padding: 0; }
    .sidebar-menu li { margin-bottom: 0.3rem; }
    .sidebar-menu a { display: flex; align-items: center; gap: 0.8rem; padding: 0.8rem 1.2rem; text-decoration: none; color: #636e72; font-weight: 700; font-size: 0.9rem; border-radius: 12px; transition: 0.3s; }
    .sidebar-menu a:hover, .sidebar-menu a.active { background: #e8f8f5; color: var(--primary); }
    .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 2rem; margin-bottom: 3rem; }
    .stat-card { background: white; padding: 2rem; border-radius: 30px; box-shadow: 0 10px 40px rgba(0,0,0,0.02); border: 1px solid #eee; display: flex; align-items: center; gap: 1.5rem; }
    .stat-icon { width: 60px; height: 60px; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
    .activity-section { background: white; padding: 2.5rem; border-radius: 40px; box-shadow: 0 10px 50px rgba(0,0,0,0.02); border: 1px solid #eee; }
    .activity-item { display: flex; align-items: center; gap: 1.5rem; padding: 1.5rem 0; border-bottom: 1px solid #f8f9fa; }
    .activity-item:last-child { border-bottom: none; }
    .activity-badge { width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1rem; }
    .my-listings { background:#fff; padding:2rem; border-radius:24px; border:1px solid #eee; margin-top:2rem; }
    .pill { padding:0.18rem 0.55rem; border-radius:999px; font-size:0.72rem; font-weight:700; display:inline-block; }
    .pill.live { background:#e9f9ef; color:#1f8f4c; border:1px solid #bde8cb; }
    .pill.passive { background:#f2f4f7; color:#57606a; border:1px solid #d8dee4; }
    .pill.pending { background:#fff4e5; color:#b26a00; border:1px solid #ffd49a; }
    .btn-del { border:none; background:#e74c3c; color:#fff; border-radius:8px; padding:0.35rem 0.55rem; font-weight:700; cursor:pointer; }
    .btn-edit { display:inline-block; text-decoration:none; background:#3498db; color:#fff; border-radius:8px; padding:0.35rem 0.55rem; font-weight:700; margin-right:0.35rem; }
    .note-ok { background:#e9f9ef; color:#1f8f4c; border:1px solid #bde8cb; padding:0.7rem 0.9rem; border-radius:10px; margin-bottom:1rem; font-weight:700; }
    .note-error { background:#fff2f0; color:#c0392b; border:1px solid #ffc9c3; padding:0.7rem 0.9rem; border-radius:10px; margin-bottom:1rem; font-weight:700; }
    .account-section { background:#fff; padding:2rem; border-radius:24px; border:1px solid #eee; margin-top:2rem; }
    .account-form { display:grid; grid-template-columns: repeat(3, minmax(160px, 1fr)); gap:1rem; align-items:end; }
    .account-field label { display:block; font-size:0.78rem; font-weight:800; color:#636e72; margin-bottom:0.35rem; }
    .account-field input { width:100%; border:1px solid #e5e7eb; border-radius:10px; padding:0.72rem 0.85rem; font-weight:600; }
    .account-form .btn { border:none; border-radius:10px; padding:0.78rem 1rem; cursor:pointer; font-weight:800; }
    @media (max-width: 992px) {
        .dashboard-container { grid-template-columns: 1fr; margin: 2rem auto; }
        .dashboard-sidebar { display: grid; grid-template-columns: 1fr 2fr; align-items: center; gap: 2rem; padding: 1.5rem; position: static; top: auto; }
        .user-profile { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }
        .sidebar-menu { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.5rem; }
    }
    @media (max-width: 600px) {
        .dashboard-sidebar { grid-template-columns: 1fr; text-align: center; }
        .sidebar-menu { grid-template-columns: 1fr 1fr; }
        .stat-grid { grid-template-columns: 1fr; }
        .account-form { grid-template-columns:1fr; }
    }
</style>

<div class="dashboard-container">
    <aside class="dashboard-sidebar">
        <div style="text-align: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid #f0f0f0;">
            <a href="<?php echo htmlspecialchars(petrova_url('index.php'), ENT_QUOTES, 'UTF-8'); ?>"><img src="<?php echo htmlspecialchars(petrova_asset('img/logo.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="Petrova Logo" style="height: 60px; width: auto;"></a>
        </div>
        <div class="user-profile">
            <div class="user-avatar"><?php if (!empty($dashboardUser['avatar_url'])): ?><img src="<?php echo htmlspecialchars((string)$dashboardUser['avatar_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;"><?php else: ?><i class="fas fa-user"></i><?php endif; ?></div>
            <h4 style="font-weight: 800; margin-bottom: 0.2rem;"><?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?></h4>
            <span style="font-size: 0.8rem; color: #aaa; font-weight: 600;"><?php echo htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <ul class="sidebar-menu">
            <li><a href="#" class="active"><i class="fas fa-th-large"></i> Genel Bakış</a></li>
            <li><a href="<?php echo htmlspecialchars(petrova_url('listings.php'), ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-paw"></i> Tüm İlanlar</a></li>
            <li><a href="<?php echo htmlspecialchars(petrova_url('pages/favorites.php'), ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-heart"></i> Favorilerim</a></li>
            <li><a href="<?php echo htmlspecialchars(petrova_url('pages/messages.php'), ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-comments"></i> Mesajlarım</a></li>
            <li><a href="<?php echo htmlspecialchars(petrova_url('pages/add-listing.php'), ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-plus-circle"></i> İlan Ver</a></li>
        </ul>
    </aside>
    <main>
        <header style="margin-bottom: 2rem;">
            <h2 style="font-size: 1.8rem; font-weight: 800; color: #2d3436;">Hoş Geldin, <?php echo htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8'); ?>!</h2>
            <p style="font-size: 0.95rem; color: #636e72;">Hesabındaki ilan durumların aşağıda canlı olarak gösterilir.</p>
        </header>
        <div class="stat-grid">
            <div class="stat-card"><div class="stat-icon" style="background: #e8f8f5; color: #2ecc71;"><i class="fas fa-bullhorn"></i></div><div><h3 style="margin:0; font-size: 1.4rem; font-weight: 800;"><?php echo $totalListings; ?></h3><span style="font-size: 0.75rem; color: #aaa; font-weight: 700;">Toplam İlanım</span></div></div>
            <div class="stat-card"><div class="stat-icon" style="background: #ebf5ff; color: #3498db;"><i class="fas fa-check-circle"></i></div><div><h3 style="margin:0; font-weight: 800;"><?php echo $liveListings; ?></h3><span style="font-size: 0.8rem; color: #aaa; font-weight: 700;">Yayındaki İlanım</span></div></div>
            <div class="stat-card"><div class="stat-icon" style="background: #fff9db; color: #f1c40f;"><i class="fas fa-hourglass-half"></i></div><div><h3 style="margin:0; font-weight: 800;"><?php echo $pendingListings; ?></h3><span style="font-size: 0.8rem; color: #aaa; font-weight: 700;">Onay Bekleyen</span></div></div>
            <div class="stat-card"><div class="stat-icon" style="background: #f2f4f7; color: #57606a;"><i class="fas fa-toggle-off"></i></div><div><h3 style="margin:0; font-weight: 800;"><?php echo $passiveListings; ?></h3><span style="font-size: 0.8rem; color: #aaa; font-weight: 700;">Pasif İlan</span></div></div>
        </div>
        <div class="activity-section">
            <h4 style="font-weight: 800; margin: 0 0 2rem;">Son Aktiviteler</h4>
            <?php if (count($recentListings) === 0): ?>
                <div class="activity-item"><div class="activity-badge" style="background: #e8f8f5; color: #2ecc71;"><i class="fas fa-info-circle"></i></div><div style="flex: 1;"><p style="margin:0; font-weight: 700; font-size: 0.95rem;">Henüz ilan bulunmuyor.</p><span style="font-size: 0.75rem; color: #aaa;">İlk ilanını ekleyebilirsin.</span></div></div>
            <?php else: ?>
                <?php foreach ($recentListings as $it): ?>
                    <?php $status = trim((string)($it['status'] ?? 'Onay Bekliyor')); ?>
                    <div class="activity-item">
                        <div class="activity-badge" style="background: <?php echo $status === 'Yayında' ? '#e8f8f5' : ($status === 'Pasif' ? '#f2f4f7' : '#fff9db'); ?>; color: <?php echo $status === 'Yayında' ? '#2ecc71' : ($status === 'Pasif' ? '#57606a' : '#f1c40f'); ?>;"><i class="fas fa-paw"></i></div>
                        <div style="flex: 1;">
                            <p style="margin:0; font-weight: 700; font-size: 0.95rem;"><?php echo htmlspecialchars((string)($it['name'] ?? 'İlan'), ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></p>
                            <span style="font-size: 0.75rem; color: #aaa;"><?php echo petrova_time_ago((string)($it['created_at'] ?? '')); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="my-listings">
            <h4 style="font-weight:800; margin:0 0 1rem;">İlanlarım</h4>
            <?php if ($deleteMessage !== ''): ?><div class="note-ok"><?php echo htmlspecialchars($deleteMessage, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <table style="width:100%; border-collapse:collapse;">
                <thead><tr><th style="text-align:left; padding:0.6rem;">Ad</th><th style="text-align:left; padding:0.6rem;">Durum</th><th style="text-align:left; padding:0.6rem;">İşlem</th></tr></thead>
                <tbody>
                <?php if (count($myListings) === 0): ?>
                    <tr><td colspan="3" style="padding:0.8rem; color:#7f8c8d; font-weight:600;">Henüz ilanın yok.</td></tr>
                <?php else: ?>
                    <?php foreach ($myListings as $row): ?>
                        <?php $st = trim((string)($row['status'] ?? 'Yayında')); $cls = $st === 'Yayında' ? 'live' : ($st === 'Pasif' ? 'passive' : 'pending'); ?>
                        <tr>
                            <td style="padding:0.6rem;"><?php echo htmlspecialchars((string)($row['name'] ?? 'İlan'), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="padding:0.6rem;"><span class="pill <?php echo $cls; ?>"><?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td style="padding:0.6rem;">
                                <a class="btn-edit" href="<?php echo htmlspecialchars(petrova_url('pages/edit-listing.php?id=' . (int)($row['id'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?>">Düzenle</a>
                                <form method="post" style="display:inline;">
                                    <?php echo petrova_csrf_input(); ?>
                                    <input type="hidden" name="action" value="delete_my_listing">
                                    <input type="hidden" name="id" value="<?php echo (int)($row['id'] ?? 0); ?>">
                                    <button class="btn-del" type="submit">Sil</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="account-section">
            <h4 style="font-weight:800;margin:0 0 1rem;">Profil Bilgileri</h4>
            <?php if ($profileMessage !== ''): ?><div class="note-ok"><?php echo htmlspecialchars($profileMessage, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <form method="post" class="account-form">
                <?php echo petrova_csrf_input(); ?><input type="hidden" name="action" value="update_profile">
                <div class="account-field"><label>Ad Soyad</label><input name="name" value="<?php echo htmlspecialchars((string)($dashboardUser['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required></div>
                <div class="account-field"><label>Telefon</label><input name="phone" value="<?php echo htmlspecialchars((string)($dashboardUser['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"></div>
                <div class="account-field"><label>Şehir</label><input name="city" value="<?php echo htmlspecialchars((string)($dashboardUser['city'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"></div>
                <div class="account-field"><label>Profil Fotoğrafı URL</label><input name="avatar_url" value="<?php echo htmlspecialchars((string)($dashboardUser['avatar_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"></div>
                <button class="btn btn-primary" type="submit">Profili Güncelle</button>
            </form>
        </div>

        <div class="my-listings" id="applications">
            <h4 style="font-weight:800; margin:0 0 1rem;">Sahiplendirme Başvuruları</h4>
            <table style="width:100%;border-collapse:collapse;"><thead><tr><th style="text-align:left;padding:0.6rem;">İlan</th><th style="text-align:left;padding:0.6rem;">Başvuran</th><th style="text-align:left;padding:0.6rem;">Durum</th><th style="text-align:left;padding:0.6rem;">İşlem</th></tr></thead><tbody>
            <?php if (!$myApplications): ?><tr><td colspan="4" style="padding:0.8rem;">Henüz başvuru yok.</td></tr><?php endif; ?>
            <?php foreach ($myApplications as $app): ?><tr>
                <td style="padding:0.6rem;"><?php echo htmlspecialchars((string)($app['title'] ?? 'İlan'), ENT_QUOTES, 'UTF-8'); ?></td>
                <td style="padding:0.6rem;"><?php echo htmlspecialchars((string)($app['full_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?><br><small><?php echo htmlspecialchars((string)($app['city'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small></td>
                <td style="padding:0.6rem;"><?php echo htmlspecialchars(match ((string)($app['status'] ?? 'pending')) { 'accepted' => 'Kabul', 'rejected' => 'Reddedildi', default => 'Bekliyor' }, ENT_QUOTES, 'UTF-8'); ?></td>
                <td style="padding:0.6rem;"><?php if ((int)($app['owner_id'] ?? 0) === petrova_user_id_by_email($userEmail) && ($app['status'] ?? '') === 'pending'): ?><form method="post" style="display:flex;gap:0.35rem;"><?php echo petrova_csrf_input(); ?><input type="hidden" name="action" value="adoption_status"><input type="hidden" name="request_id" value="<?php echo (int)$app['id']; ?>"><button class="btn-edit" type="submit" name="status" value="accepted">Kabul</button><button class="btn-del" type="submit" name="status" value="rejected">Reddet</button></form><?php else: ?><small><?php echo htmlspecialchars((string)($app['adoption_reason'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?></td>
            </tr><?php endforeach; ?>
            </tbody></table>
        </div>

        <div class="my-listings">
            <h4 style="font-weight:800;margin:0 0 1rem;">Son Bildirimler</h4>
            <?php if (!$dashboardNotifications): ?><p>Henüz bildirim yok.</p><?php endif; ?>
            <?php foreach ($dashboardNotifications as $note): ?><p style="padding:0.55rem 0;border-bottom:1px solid #f0f0f0;"><strong><?php echo htmlspecialchars((string)$note['title'], ENT_QUOTES, 'UTF-8'); ?></strong> <?php echo htmlspecialchars((string)$note['body'], ENT_QUOTES, 'UTF-8'); ?></p><?php endforeach; ?>
        </div>

        <div class="account-section">
            <h4 style="font-weight:800; margin:0 0 1rem;">Profil Şifre Değişikliği</h4>
            <?php if ($passwordMessage !== ''): ?><div class="note-ok"><?php echo htmlspecialchars($passwordMessage, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php if ($passwordError !== ''): ?><div class="note-error"><?php echo htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <form method="post" class="account-form">
                <?php echo petrova_csrf_input(); ?>
                <input type="hidden" name="action" value="update_password">
                <div class="account-field">
                    <label>Mevcut Şifre</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="account-field">
                    <label>Yeni Şifre</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="account-field">
                    <label>Yeni Şifre Tekrar</label>
                    <input type="password" name="new_password_again" required>
                </div>
                <button class="btn btn-primary" type="submit">Şifreyi Güncelle</button>
            </form>
        </div>
    </main>
</div>
