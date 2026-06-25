<?php
include '../layouts/header.php';
include __DIR__ . '/../app/listings_source.php';
include_once __DIR__ . '/../app/time_helper.php';
require_once __DIR__ . '/../app/favorite_store.php';
$serverFavoriteIds = !empty($_SESSION['user_logged_in']) ? petrova_favorite_ids((string)($_SESSION['user_email'] ?? '')) : [];
?>

<main class="main-content">
    <section class="feed" style="grid-column: 1 / -1;">
        <div class="feed-header">
            <h2><i class="fas fa-heart" style="color:#ff4757;"></i> Favorilerim</h2>
            <span id="fav-count" style="font-weight:700; color:#636e72;">0 ilan</span>
        </div>

        <div class="feed-grid" id="favorites-feed">
            <?php foreach ($public_listings as $index => $pet): 
                $image_path = $pet['image'] ?? 'assets/img/no-image.png';
                $checkPath = __DIR__ . '/../' . ltrim($image_path, '/');
                if (!empty($image_path) && !file_exists($checkPath)) $image_path = 'assets/img/no-image.png';
                $id = (int)($pet['id'] ?? $index);
            ?>
            <a href="<?php echo htmlspecialchars(petrova_url('details.php?id=' . $id), ENT_QUOTES, 'UTF-8'); ?>"
               class="pet-card-link fav-item"
               data-fav-id="<?php echo $id; ?>"
               style="text-decoration:none; color:inherit; display:block;">
                <article class="pet-card">
                    <div class="card-image-wrapper">
                        <img src="<?php echo htmlspecialchars(petrova_url(ltrim($image_path, '/')), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($pet['name'] ?? 'Pet', ENT_QUOTES, 'UTF-8'); ?>" class="card-image" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars(petrova_asset('img/no-image.png'), ENT_QUOTES, 'UTF-8'); ?>';">
                        <button class="fav-btn" type="button" data-fav-id="<?php echo $id; ?>"><i class="far fa-heart"></i></button>
                    </div>
                    <span class="card-tag" style="background: <?php echo htmlspecialchars($pet['tag_color'] ?? '#2ecc71', ENT_QUOTES, 'UTF-8'); ?>;"><?php echo htmlspecialchars($pet['tag'] ?? 'İlan', ENT_QUOTES, 'UTF-8'); ?></span>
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
                    </div>
                </article>
            </a>
            <?php endforeach; ?>
        </div>

        <div id="fav-empty" style="display:none; background:#fff; border:1px solid #eee; border-radius:16px; padding:1rem;">
            Henüz favori ilan yok.
        </div>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const key = 'petrova_favorites';
    let favorites = <?php echo json_encode(array_map('strval', $serverFavoriteIds)); ?>;
    if (favorites.length === 0) {
    try { favorites = JSON.parse(localStorage.getItem(key) || '[]'); } catch(e) { favorites = []; }
    }
    const set = new Set((Array.isArray(favorites) ? favorites : []).map(String));
    const items = document.querySelectorAll('.fav-item');
    let visible = 0;
    items.forEach((el) => {
        const id = String(el.dataset.favId || '');
        if (set.has(id)) {
            el.style.display = 'block';
            visible++;
        } else {
            el.style.display = 'none';
        }
    });
    const count = document.getElementById('fav-count');
    const empty = document.getElementById('fav-empty');
    if (count) count.textContent = visible + ' ilan';
    if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
});
</script>

<?php include '../layouts/footer.php'; ?>
