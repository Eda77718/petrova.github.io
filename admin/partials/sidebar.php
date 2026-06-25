<aside class="sidebar">
    <div class="logo">
        <i class="fas fa-shield-cat"></i> Petrova Admin
    </div>

    <nav class="menu">
        <a href="index.php" class="menu-item <?php echo $current_page === 'index.php' ? 'active' : ''; ?>"><i class="fas fa-th-large"></i> Dashboard</a>
        <?php if (petrova_admin_is_manager()): ?><a href="users.php" class="menu-item <?php echo $current_page === 'users.php' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Üye Yönetimi</a><?php endif; ?>
        <a href="listings.php" class="menu-item <?php echo $current_page === 'listings.php' ? 'active' : ''; ?>"><i class="fas fa-paw"></i> İlanlar</a>
        <a href="adoption_requests.php" class="menu-item <?php echo $current_page === 'adoption_requests.php' ? 'active' : ''; ?>"><i class="fas fa-hand-holding-heart"></i> Başvurular</a>
        <a href="reports.php" class="menu-item <?php echo $current_page === 'reports.php' ? 'active' : ''; ?>"><i class="fas fa-flag"></i> Bildirimler</a>
        <a href="vets.php" class="menu-item <?php echo $current_page === 'vets.php' ? 'active' : ''; ?>"><i class="fas fa-hospital"></i> Veterinerler</a>
        <a href="breeds.php" class="menu-item <?php echo $current_page === 'breeds.php' ? 'active' : ''; ?>"><i class="fas fa-book"></i> Irk Kütüphanesi</a>
        <?php if (petrova_admin_is_manager()): ?><a href="settings.php" class="menu-item <?php echo $current_page === 'settings.php' ? 'active' : ''; ?>"><i class="fas fa-cog"></i> Genel Ayarlar</a><?php endif; ?>
    </nav>

    <form class="exit-form" method="post" action="logout.php">
        <?php echo petrova_csrf_input(); ?>
        <button class="exit-btn" type="submit"><i class="fas fa-sign-out-alt"></i> Çıkış Yap</button>
    </form>
    <a href="../index.php" class="exit-btn" style="margin-top:0;"><i class="fas fa-external-link-alt"></i> Siteye Dön</a>
</aside>
