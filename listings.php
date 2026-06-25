<?php
$page_meta_title = 'Tüm İlanlar | Petrova';
$page_meta_description = 'Petrova sahiplendirme ilanlarını tür, konum ve temel ilan bilgileriyle inceleyin.';
include 'layouts/header.php';
include __DIR__ . '/app/listings_source.php';
include_once __DIR__ . '/app/time_helper.php';
include_once __DIR__ . '/app/listing_images.php';

$per_page = 24;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$total = count($public_listings);
$total_pages = max(1, (int)ceil($total / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;
$items = array_slice($public_listings, $offset, $per_page);
?>

<main class="main-content">
    <aside class="filters">
        <div class="filter-group">
            <h3>Kategori</h3>
            <label><input type="checkbox" class="filter-input" data-filter="type" value="dog"> Köpek</label>
            <label><input type="checkbox" class="filter-input" data-filter="type" value="cat"> Kedi</label>
            <label><input type="checkbox" class="filter-input" data-filter="type" value="bird"> Kuş</label>
            <label><input type="checkbox" class="filter-input" data-filter="type" value="fish"> Akvaryum</label>
        </div>
        <div class="filter-group">
            <h3>İlan Tipi</h3>
            <label><input type="checkbox" class="filter-input" data-filter="tag" value="Sahiplendirme"> Sahiplendirme</label>
            <label><input type="checkbox" class="filter-input" data-filter="tag" value="Ücretsiz"> Ücretsiz</label>
            <label><input type="checkbox" class="filter-input" data-filter="tag" value="Arıyorum"> Arıyorum</label>
            <label><input type="checkbox" class="filter-input" data-filter="tag" value="Eş Arıyorum"> Eş Arıyorum</label>
        </div>
        <div class="filter-group">
            <h3>Şehir</h3>
            <div class="city-search">
                <input type="text" placeholder="İl ara..." id="citySearchInput">
            </div>
            <div class="city-list" id="cityList">
                <?php foreach ($provinces as $province): ?>
                <label class="city-item">
                    <input type="checkbox" class="filter-input" data-filter="location" value="<?php echo htmlspecialchars($province, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($province, ENT_QUOTES, 'UTF-8'); ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="filter-group">
            <h3>Yaş</h3>
            <label><input type="radio" name="age"> Yavru (0-1 Yaş)</label>
            <label><input type="radio" name="age"> Genç (1-3 Yaş)</label>
            <label><input type="radio" name="age"> Yetişkin (3+ Yaş)</label>
        </div>
        <div class="filter-group">
            <h3>Cinsiyet</h3>
            <label><input type="checkbox" class="filter-input" data-filter="gender" value="Dişi"> Dişi</label>
            <label><input type="checkbox" class="filter-input" data-filter="gender" value="Erkek"> Erkek</label>
        </div>
        <div class="filter-group"><h3>Durum</h3><label><input type="checkbox" class="filter-input" data-filter="urgent" value="1"> Acil yuva</label><label><input type="checkbox" class="filter-input" data-filter="status" value="Sahiplendirildi"> Sahiplendirildi</label></div>
    </aside>
    <section class="feed listings-page-feed">
        <div class="feed-header">
            <h2><i class="fas fa-paw" style="color:#2ecc71;"></i> Tüm İlanlar</h2>
            <span style="font-weight:700; color:#636e72;"><?php echo $total; ?> ilan</span>
        </div>

        <div class="feed-grid" id="pet-feed">
            <?php foreach ($items as $index => $pet): 
                $image_path = $pet['image'] ?? 'assets/img/no-image.png';
                if (!empty($image_path) && !file_exists(__DIR__ . '/' . ltrim($image_path, '/'))) {
                    $image_path = 'assets/img/no-image.png';
                }
                $image_path = petrova_image_webp_asset($image_path);
            ?>
            <a href="details.php?id=<?php echo (int)($pet['id'] ?? ($offset + $index)); ?>"
               class="pet-card-link"
               data-type="<?php echo htmlspecialchars($pet['type'] ?? 'other', ENT_QUOTES, 'UTF-8'); ?>"
               data-tag="<?php echo htmlspecialchars($pet['tag'] ?? 'Genel', ENT_QUOTES, 'UTF-8'); ?>"
               data-location="<?php echo htmlspecialchars(isset($pet['location']) ? explode(' / ', $pet['location'])[0] : 'Türkiye', ENT_QUOTES, 'UTF-8'); ?>"
               data-age="<?php echo htmlspecialchars($pet['age_group'] ?? 'Genç', ENT_QUOTES, 'UTF-8'); ?>"
               data-gender="<?php echo htmlspecialchars($pet['gender'] ?? 'Erkek', ENT_QUOTES, 'UTF-8'); ?>"
               data-urgent="<?php echo !empty($pet['urgent']) ? '1' : '0'; ?>"
               data-status="<?php echo htmlspecialchars((string)($pet['status'] ?? 'Yayında'), ENT_QUOTES, 'UTF-8'); ?>"
               style="text-decoration:none; color:inherit; display:block;">
                <article class="pet-card" style="animation-delay: <?php echo $index * 0.05; ?>s;">
                    <div class="card-image-wrapper">
                        <img src="<?php echo htmlspecialchars($image_path, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($pet['name'] ?? 'Pet', ENT_QUOTES, 'UTF-8'); ?>" class="card-image" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars(petrova_asset('img/no-image.png'), ENT_QUOTES, 'UTF-8'); ?>';">
                        <button class="fav-btn" type="button" data-fav-id="<?php echo (int)($pet['id'] ?? ($offset + $index)); ?>"><i class="far fa-heart"></i></button>
                    </div>
                    <span class="card-tag" style="background: <?php echo htmlspecialchars($pet['tag_color'] ?? '#2ecc71', ENT_QUOTES, 'UTF-8'); ?>;"><?php echo htmlspecialchars($pet['tag'] ?? 'İlan', ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php if (!empty($pet['urgent'])): ?><span class="card-tag" style="background:#e74c3c;left:auto;right:12px;">Acil Yuva</span><?php endif; ?>
                    <div class="card-content">
                        <div class="card-top-meta">
                            <span class="post-date"><i class="far fa-clock"></i> <?php echo petrova_time_ago($pet['created_at'] ?? ''); ?></span>
                        </div>
                        <h3 class="pet-name"><?php echo htmlspecialchars($pet['name'] ?? 'İsimsiz', ENT_QUOTES, 'UTF-8'); ?></h3>
                        <div class="pet-info">
                            <span><i class="fas fa-<?php echo htmlspecialchars($pet['type'] ?? 'paw', ENT_QUOTES, 'UTF-8'); ?>"></i> <?php echo htmlspecialchars($pet['breed'] ?? 'Melez', ENT_QUOTES, 'UTF-8'); ?></span>
                            <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($pet['location'] ?? 'Konum Yok', ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <p><?php echo htmlspecialchars($pet['desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="card-footer">
                            <?php if (($pet['status'] ?? '') === 'Sahiplendirildi'): ?><span class="verified-badge" style="background:#eef2f7;color:#475569;"><i class="fas fa-home"></i> Sahiplendirildi</span><?php endif; ?>
                            <?php if ($pet['verified'] ?? false): ?>
                            <span class="verified-badge"><i class="fas fa-check-circle"></i> Onaylı Üye</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            </a>
            <?php endforeach; ?>
        </div>

        <div style="margin-top:1.4rem; display:flex; justify-content:center; gap:0.6rem; flex-wrap:wrap;">
            <?php if ($page > 1): ?>
                <a href="<?php echo htmlspecialchars(petrova_url('listings.php?page=' . ($page - 1)), ENT_QUOTES, 'UTF-8'); ?>" class="btn-primary" style="text-decoration:none; padding:0.75rem 1.2rem; border-radius:10px;">Önceki</a>
            <?php endif; ?>
            <?php if ($page < $total_pages): ?>
                <a href="<?php echo htmlspecialchars(petrova_url('listings.php?page=' . ($page + 1)), ENT_QUOTES, 'UTF-8'); ?>" class="btn-primary" style="text-decoration:none; padding:0.75rem 1.2rem; border-radius:10px;">Daha Fazla</a>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php include 'layouts/footer.php'; ?>
