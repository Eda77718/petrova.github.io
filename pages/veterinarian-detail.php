<?php
require_once __DIR__ . '/../app/vet_store.php';
require_once __DIR__ . '/../app/settings.php';
require_once __DIR__ . '/../app/services/GooglePlacesService.php';
require_once __DIR__ . '/../app/security.php';

$vetId = trim((string)($_GET['id'] ?? ''));
$vet = petrova_find_active_vet($vetId);
if (!$vet && $vetId !== '' && !ctype_digit($vetId)) {
    $apiKey = petrova_setting('google_places_api_key') ?: (getenv('GOOGLE_MAPS_API_KEY') ?: getenv('GOOGLE_PLACES_API_KEY') ?: '');
    $vet = (new GooglePlacesService($apiKey))->getVeterinarianDetail($vetId) ?: null;
}

$reviewMessage = '';
$reviewError = '';
$reviewableVetId = ctype_digit($vetId) && (($vet['source'] ?? '') === 'database') ? (int)$vetId : 0;
if ($vet && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'vet_review')) {
    petrova_require_csrf();
    $savedReview = petrova_save_vet_review($reviewableVetId, (string)($_SESSION['user_email'] ?? ''), (int)($_POST['rating'] ?? 0), (string)($_POST['comment'] ?? ''));
    $reviewMessage = !empty($savedReview['ok']) ? 'Yorumun kaydedildi.' : '';
    $reviewError = (string)($savedReview['error'] ?? '');
    $vet = petrova_find_active_vet($vetId);
}

$page_meta_title = ($vet['name'] ?? 'Veteriner Detayı') . ' | Petrova';
$page_meta_description = 'Veteriner kliniği adresi, çalışma saati, puanı ve yol tarifi bilgilerini inceleyin.';
include '../layouts/header.php';

if (!$vet) {
    echo "<div style='padding:5rem 5%;text-align:center;'><h2>Veteriner bulunamadı.</h2><a href='veterinarians.php' class='btn btn-primary' style='display:inline-block;margin-top:1rem;'>Listeye Dön</a></div>";
    include '../layouts/footer.php';
    exit;
}

$name = (string)($vet['name'] ?? 'Veteriner');
$city = (string)($vet['city'] ?? '');
$district = (string)($vet['district'] ?? '');
$phone = (string)($vet['phone'] ?? '');
$vetReviews = $reviewableVetId ? petrova_vet_reviews($reviewableVetId) : [];
$reviewStats = $reviewableVetId ? (petrova_vet_reviews_map()[$reviewableVetId] ?? null) : null;
$rating = (float)($reviewStats['rating'] ?? $vet['rating'] ?? 0);
$reviews = (int)($reviewStats['review_count'] ?? $vet['review_count'] ?? $vet['reviews'] ?? 0);
$image = (string)($vet['image'] ?? '../assets/img/no-image.png');
$lat = (float)($vet['lat'] ?? 0);
$lng = (float)($vet['lng'] ?? 0);
$address = trim((string)($vet['address'] ?? ''));
$todayHours = trim((string)($vet['today_hours'] ?? ''));
$weekdayHours = (array)($vet['weekday_hours'] ?? $vet['opening_hours'] ?? []);
$isOpen = array_key_exists('is_open', $vet) ? $vet['is_open'] : null;
$openLabel = $isOpen === null ? 'Saat Bilgisi Yok' : ($isOpen ? 'Açık' : 'Kapalı');
$openColor = $isOpen ? '#27ae60' : ($isOpen === false ? '#e74c3c' : '#57606a');
$services = (array)($vet['services'] ?? []);
$mapDestination = $lat && $lng ? $lat . ',' . $lng : trim($name . ' ' . $address);
?>
<style>
    .vet-detail-container { max-width:1000px; margin:2rem auto; padding:0 5%; }
    .vet-detail-header { background:#fff; border-radius:24px; overflow:hidden; box-shadow:0 10px 40px rgba(0,0,0,0.06); display:grid; grid-template-columns:400px 1fr; margin-bottom:2rem; border:1px solid #eee; }
    .detail-img { width:100%; height:100%; min-height:300px; object-fit:cover; }
    .detail-info { padding:2.5rem; display:flex; flex-direction:column; justify-content:center; }
    .detail-grid { display:grid; grid-template-columns:2fr 1fr; gap:2rem; }
    .detail-card { background:#fff; padding:2rem; border-radius:20px; box-shadow:0 5px 20px rgba(0,0,0,0.04); margin-bottom:2rem; border:1px solid #eee; }
    .service-tag { display:inline-block; padding:0.5rem 1rem; background:#f0faf5; color:#27ae60; border-radius:50px; font-size:0.85rem; margin:0.3rem; font-weight:600; }
    .stars { color:#f1c40f; font-size:1.2rem; margin-bottom:0.5rem; }
    .distance-badge { display:inline-flex; align-items:center; gap:0.5rem; background:#fff4f4; color:var(--primary); padding:0.6rem 1.2rem; border-radius:50px; font-weight:700; font-size:0.9rem; margin-top:1rem; }
    .address-box { background:#f8f9fa; border-radius:16px; padding:1.5rem; margin-top:1rem; border:1px solid #eee; }
    .addr-line { display:flex; align-items:flex-start; gap:0.8rem; margin-bottom:0.8rem; color:#555; font-size:0.9rem; }
    .addr-line:last-child { margin-bottom:0; }
    .addr-line i { color:var(--primary); margin-top:3px; width:16px; }
    .hours-list { list-style:none; display:flex; flex-direction:column; gap:0.55rem; font-size:0.9rem; }
    .nearby-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:0.8rem; }
    .review-form { display:grid; gap:.7rem; margin-top:1rem; }
    .review-form select,.review-form textarea { width:100%; border:1px solid #dce4eb; border-radius:12px; padding:.8rem; }
    .review-item { border-top:1px solid #eef2f7; padding:1rem 0; }
    @media(max-width:768px){.vet-detail-header,.detail-grid{grid-template-columns:1fr}}
</style>
<div class="vet-detail-container">
    <a href="veterinarians.php" style="display:inline-flex;align-items:center;gap:0.5rem;margin-bottom:1.5rem;color:var(--gray);text-decoration:none;font-weight:600;"><i class="fas fa-arrow-left"></i> Listeye Geri Dön</a>
    <div class="vet-detail-header">
        <img src="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>" class="detail-img" alt="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" onerror="this.onerror=null;this.src='../assets/img/no-image.png'">
        <div class="detail-info">
            <span style="display:inline-block;width:fit-content;padding:0.3rem 0.8rem;border-radius:50px;font-size:0.7rem;font-weight:700;background:#f3f6f8;color:<?php echo $openColor; ?>;margin-bottom:0.8rem;"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($openLabel, ENT_QUOTES, 'UTF-8'); ?></span>
            <h1 style="margin-bottom:0.5rem;font-size:1.6rem;"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></h1>
            <div class="stars"><?php echo str_repeat('★', min(5, (int)floor($rating))) . str_repeat('☆', max(0, 5 - (int)floor($rating))); ?><span style="font-size:0.85rem;color:var(--gray);margin-left:0.5rem;">(<?php echo $reviews; ?> Değerlendirme)</span></div>
            <div class="address-box">
                <div class="addr-line"><i class="fas fa-map-marker-alt"></i> <span><?php echo htmlspecialchars($address !== '' ? $address : trim($district . ', ' . $city, ', '), ENT_QUOTES, 'UTF-8'); ?></span></div>
                <?php if ($phone !== ''): ?><div class="addr-line"><i class="fas fa-phone-alt"></i> <span><?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?></span></div><?php endif; ?>
                <div class="addr-line"><i class="fas fa-business-time"></i> <span><?php echo htmlspecialchars($todayHours !== '' ? $todayHours : 'Bugünkü saat bilgisi yok', ENT_QUOTES, 'UTF-8'); ?></span></div>
            </div>
            <?php if ($lat && $lng): ?><div class="distance-badge"><i class="fas fa-route"></i> <span id="distance-text">Konum izni bekleniyor...</span></div><?php endif; ?>
            <div style="display:flex;gap:1rem;margin-top:1.5rem;flex-wrap:wrap;">
                <?php if ($phone !== ''): ?><a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', $phone), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-primary" style="border-radius:50px;padding:0.8rem 1.5rem;"><i class="fas fa-phone-alt"></i> Ara</a><?php endif; ?>
                <a href="https://www.google.com/maps/search/?api=1&query=<?php echo rawurlencode($mapDestination); ?>" target="_blank" rel="noopener" class="btn btn-outline" style="border-radius:50px;padding:0.8rem 1.5rem;"><i class="fas fa-map"></i> Haritada Aç</a>
                <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo rawurlencode($mapDestination); ?>" target="_blank" rel="noopener" class="btn btn-outline" style="border-radius:50px;padding:0.8rem 1.5rem;"><i class="fas fa-directions"></i> Yol Tarifi</a>
            </div>
        </div>
    </div>
    <div class="detail-grid">
        <div>
            <div class="detail-card"><h3 style="margin-bottom:1rem;"><i class="fas fa-info-circle"></i> Hakkında</h3><p style="line-height:1.8;color:#555;"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?><?php echo ($city || $district) ? ', ' . htmlspecialchars(trim($city . ' / ' . $district, ' /'), ENT_QUOTES, 'UTF-8') . ' bölgesinde hizmet veren aktif veteriner kaydıdır.' : ' için aktif veteriner kaydıdır.'; ?></p></div>
            <?php if ($services): ?><div class="detail-card"><h3 style="margin-bottom:1rem;"><i class="fas fa-concierge-bell"></i> Hizmetler</h3><?php foreach ($services as $service): ?><span class="service-tag"><?php echo htmlspecialchars((string)$service, ENT_QUOTES, 'UTF-8'); ?></span><?php endforeach; ?></div><?php endif; ?>
            <div class="detail-card"><h3 style="margin-bottom:1rem;"><i class="fas fa-star"></i> Yorumlar</h3>
                <?php if ($reviewMessage !== ''): ?><p style="color:#1f8f4c;font-weight:700;"><?php echo htmlspecialchars($reviewMessage, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
                <?php if ($reviewError !== ''): ?><p style="color:#c0392b;font-weight:700;"><?php echo htmlspecialchars($reviewError, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
                <?php if ($reviewableVetId && !empty($_SESSION['user_logged_in'])): ?><form method="post" class="review-form"><?php echo petrova_csrf_input(); ?><input type="hidden" name="action" value="vet_review"><select name="rating" required><option value="">Puan seç</option><?php foreach ([5,4,3,2,1] as $star): ?><option value="<?php echo $star; ?>"><?php echo $star; ?> yıldız</option><?php endforeach; ?></select><textarea name="comment" rows="3" placeholder="Deneyimini yaz." required></textarea><button class="btn btn-primary" type="submit">Yorum Ekle</button></form><?php elseif ($reviewableVetId): ?><a href="<?php echo htmlspecialchars(petrova_url('pages/login.php?redirect=' . rawurlencode(petrova_url('pages/veterinarian-detail.php?id=' . $vetId))), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline">Yorum İçin Giriş Yap</a><?php else: ?><p>Yorum ekleme yerel veya Google fallback kayıtlarda kapalıdır.</p><?php endif; ?>
                <?php if (!$vetReviews): ?><p style="margin-top:1rem;color:#64748b;">Henüz yorum yok.</p><?php endif; ?><?php foreach ($vetReviews as $review): ?><article class="review-item"><strong><?php echo htmlspecialchars((string)($review['name'] ?? 'Üye'), ENT_QUOTES, 'UTF-8'); ?></strong> <span class="stars"><?php echo str_repeat('★', (int)$review['rating']); ?></span><p><?php echo nl2br(htmlspecialchars((string)($review['comment'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p></article><?php endforeach; ?>
            </div>
            <div class="detail-card"><h3 style="margin-bottom:1rem;"><i class="fas fa-clinic-medical"></i> Yakındaki Diğer Klinikler</h3><div id="nearby-suggestions" class="nearby-grid"><div>Konum bilgisi hazırlanıyor...</div></div></div>
        </div>
        <div>
            <div class="detail-card"><h3 style="margin-bottom:1rem;"><i class="fas fa-clock"></i> Çalışma Saatleri</h3>
                <?php if ($weekdayHours): ?><ul class="hours-list"><?php foreach ($weekdayHours as $line): ?><li><?php echo htmlspecialchars((string)$line, ENT_QUOTES, 'UTF-8'); ?></li><?php endforeach; ?></ul><?php else: ?><p><?php echo htmlspecialchars($todayHours !== '' ? $todayHours : 'Çalışma saati bilgisi paylaşılmadı.', ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php if ($lat && $lng): ?>
<script>
const vetLat = <?php echo json_encode($lat); ?>;
const vetLng = <?php echo json_encode($lng); ?>;
const currentVetId = <?php echo json_encode((string)($vet['id'] ?? $vetId)); ?>;
function vetDistance(lat1,lng1,lat2,lng2){const r=6371,dLat=(lat2-lat1)*Math.PI/180,dLng=(lng2-lng1)*Math.PI/180,a=Math.sin(dLat/2)**2+Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*Math.sin(dLng/2)**2;return r*2*Math.atan2(Math.sqrt(a),Math.sqrt(1-a));}
function vetEscape(value){return String(value||'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));}
function renderNearby(items){const box=document.getElementById('nearby-suggestions');const rows=(items||[]).filter(v=>String(v.id)!==String(currentVetId)).slice(0,3);box.innerHTML=rows.length?rows.map(v=>`<a href="veterinarian-detail.php?id=${encodeURIComponent(v.id)}" style="display:block;text-decoration:none;color:inherit;border:1px solid #eee;border-radius:12px;padding:0.9rem;background:#fff;"><strong style="display:block;margin-bottom:0.35rem;">${vetEscape(v.name)}</strong><span style="font-size:0.82rem;color:var(--primary);">${Number(v.distance||0).toFixed(1)} km</span></a>`).join(''):'Yakında başka aktif klinik bulunamadı.';}
fetch(`<?php echo addslashes(petrova_url('pages/api_vets.php')); ?>?lat=${encodeURIComponent(vetLat)}&lng=${encodeURIComponent(vetLng)}&sort=distance`,{cache:'no-store'}).then(r=>r.json()).then(data=>renderNearby(data.items)).catch(()=>renderNearby([]));
if(navigator.geolocation){navigator.geolocation.getCurrentPosition(pos=>{const d=vetDistance(pos.coords.latitude,pos.coords.longitude,vetLat,vetLng);document.getElementById('distance-text').innerText=(d<1?(d*1000).toFixed(0)+' m':d.toFixed(1)+' km')+' uzaklıkta';},()=>{const el=document.getElementById('distance-text');if(el)el.innerText='Konum izni verilmedi';},{timeout:8000,enableHighAccuracy:true});}
</script>
<?php endif; ?>
<?php include '../layouts/footer.php'; ?>
