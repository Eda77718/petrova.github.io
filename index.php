<?php
$page_meta_title = 'Petrova | Sahiplendirme ve Veteriner Platformu';
$page_meta_description = 'Petrova ile sahiplendirme ilanlarını keşfedin, ilan verin ve bakım/veteriner içeriklerine ulaşın.';
$view = isset($_GET['view']) ? $_GET['view'] : 'feed';
include 'layouts/header.php';
include __DIR__ . '/app/listings_source.php';
include_once __DIR__ . '/app/time_helper.php';
if ($view === 'dashboard') {
    include __DIR__ . '/pages/dashboard-content.php';
    include 'layouts/footer.php';
    exit;
}
?>

    <section class="hero">
        <h1><?php echo htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p>Binlerce sahipsiz dostumuz sıcak bir yuva bekliyor. Petrova ile güvenle sahiplen, ilan ver, topluluğa katıl.</p>
        <div class="search-bar">
            <input type="text" placeholder="Cins, şehir veya kategori ara...">
            <select>
                <option>Tüm Kategoriler</option>
                <option>Köpek</option>
                <option>Kedi</option>
                <option>Kuş</option>
                <option>Kemirgen</option>
                <option>Sürüngen</option>
                <option>Kümes Hayvanları</option>
            </select>
            <button><i class="fas fa-search"></i> Bul</button>
        </div>
        <div class="popular-tags">
            <span>Popüler:</span>
            <a href="#">Yavru Golden</a>
            <a href="#">Sahiplendirme Kedi</a>
            <a href="#">British Shorthair</a>
            <a href="#">Ücretsiz Kuş</a>
        </div>
    </section>

    <div class="quick-access">
        <a href="breeds.php?type=dog" class="qa-card dog-qa">
            <div class="qa-icon"><i class="fas fa-dog"></i></div>
            <div class="qa-info">
                <h3>KÖPEK ÖZELLİKLERİ</h3>
                <span>Tüm Irkları Keşfet <i class="fas fa-chevron-right"></i></span>
            </div>
        </a>
        <a href="breeds.php?type=cat" class="qa-card cat-qa">
            <div class="qa-icon"><i class="fas fa-cat"></i></div>
            <div class="qa-info">
                <h3>KEDİ ÖZELLİKLERİ</h3>
                <span>Tüm Irkları Keşfet <i class="fas fa-chevron-right"></i></span>
            </div>
        </a>
    </div>

    <main class="main-content">
        <aside class="filters">
            <div class="filter-group">
                <h3>Kategori</h3>
                <label><input type="checkbox" class="filter-input" data-filter="type" value="dog"> Köpek</label>
                <label><input type="checkbox" class="filter-input" data-filter="type" value="cat"> Kedi</label>
                <label><input type="checkbox" class="filter-input" data-filter="type" value="bird"> Kuş</label>
                <label><input type="checkbox" class="filter-input" data-filter="type" value="rodent"> Kemirgen</label>
                <label><input type="checkbox" class="filter-input" data-filter="type" value="reptile"> Sürüngen</label>
                <label><input type="checkbox" class="filter-input" data-filter="type" value="poultry"> Kümes Hayvanları</label>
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

        <section class="feed">
            <div class="feed-header">
                <h2><i class="fas fa-star" style="color: #f1c40f;"></i> Öne Çıkan İlanlar</h2>
                <div class="sort">
                    <span>Sırala:</span>
                    <select id="sortSelect">
                        <option value="new">En Yeni</option>
                        <option value="location">Konuma Göre</option>
                    </select>
                </div>
            </div>
            <div id="search-feedback" style="display:none; margin-bottom: 1rem; padding: 0.8rem 1rem; border: 1px solid #e8f8f5; background: #f6fffa; border-radius: 10px; color: #2d3436; font-weight: 600; font-size: 0.9rem;"></div>

            <div class="feed-grid" id="pet-feed">
                <?php 
                $home_limit = 24;
                $home_items = array_slice($public_listings, 0, $home_limit);
                foreach ($home_items as $index => $pet): 
                    // Check if image exists, otherwise use fallback
                    $image_path = $pet['image'] ?? 'assets/img/no-image.png';
                    if (!empty($image_path) && !file_exists(__DIR__ . '/' . $image_path)) {
                        $image_path = 'assets/img/no-image.png';
                    }
                ?>
                <a href="details.php?id=<?php echo (int)($pet['id'] ?? $index); ?>" 
                   class="pet-card-link" 
                   data-type="<?php echo htmlspecialchars((string)($pet['type'] ?? 'other'), ENT_QUOTES, 'UTF-8'); ?>" 
                   data-tag="<?php echo htmlspecialchars((string)($pet['tag'] ?? 'Genel'), ENT_QUOTES, 'UTF-8'); ?>" 
                   data-location="<?php echo htmlspecialchars(isset($pet['location']) ? explode(' / ', (string)$pet['location'])[0] : 'Türkiye', ENT_QUOTES, 'UTF-8'); ?>"
                   data-age="<?php echo htmlspecialchars((string)($pet['age_group'] ?? 'Genç'), ENT_QUOTES, 'UTF-8'); ?>"
                   data-gender="<?php echo htmlspecialchars((string)($pet['gender'] ?? 'Erkek'), ENT_QUOTES, 'UTF-8'); ?>"
                   data-urgent="<?php echo !empty($pet['urgent']) ? '1' : '0'; ?>"
                   data-status="<?php echo htmlspecialchars((string)($pet['status'] ?? 'Yayında'), ENT_QUOTES, 'UTF-8'); ?>"
                   style="text-decoration: none; color: inherit; display: block;">
                    <article class="pet-card" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                        <div class="card-image-wrapper">
                            <img src="<?php echo htmlspecialchars($image_path, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)($pet['name'] ?? 'Pet'), ENT_QUOTES, 'UTF-8'); ?>" class="card-image" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars(petrova_asset('img/no-image.png'), ENT_QUOTES, 'UTF-8'); ?>';">
                            <button class="fav-btn" type="button" data-fav-id="<?php echo (int)($pet['id'] ?? $index); ?>"><i class="far fa-heart"></i></button>
                        </div>
                        <span class="card-tag" style="background: <?php echo htmlspecialchars((string)($pet['tag_color'] ?? '#2ecc71'), ENT_QUOTES, 'UTF-8'); ?>;"><?php echo htmlspecialchars((string)($pet['tag'] ?? 'İlan'), ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php if (!empty($pet['urgent'])): ?><span class="card-tag" style="background:#e74c3c;left:auto;right:12px;">Acil Yuva</span><?php endif; ?>
                        <div class="card-content">
                            <div class="card-top-meta">
                                <span class="post-date"><i class="far fa-clock"></i> <?php echo petrova_time_ago($pet['created_at'] ?? ''); ?></span>
                            </div>
                            <h3 class="pet-name"><?php echo htmlspecialchars((string)($pet['name'] ?? 'İsimsiz'), ENT_QUOTES, 'UTF-8'); ?></h3>
                            <div class="pet-info">
                                <span><i class="fas fa-<?php echo htmlspecialchars((string)($pet['type'] ?? 'paw'), ENT_QUOTES, 'UTF-8'); ?>"></i> <?php echo htmlspecialchars((string)($pet['breed'] ?? 'Melez'), ENT_QUOTES, 'UTF-8'); ?></span>
                                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars((string)($pet['location'] ?? 'Konum Yok'), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <p><?php echo htmlspecialchars((string)($pet['desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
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
            <div style="margin-top:1.2rem; text-align:center;">
                <a href="<?php echo htmlspecialchars(petrova_url('listings.php'), ENT_QUOTES, 'UTF-8'); ?>" class="btn-primary" style="display:inline-block; text-decoration:none; padding:0.85rem 1.6rem; border-radius:12px;">Daha Fazla</a>
            </div>
        </section>
    </main>

<?php include 'layouts/footer.php'; ?>
