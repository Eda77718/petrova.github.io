<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/listing_images.php';
require_once __DIR__ . '/../app/listing_store.php';
petrova_start_session();
if (empty($_SESSION['user_logged_in'])) {
    header('Location: ' . petrova_url('pages/login.php?redirect=' . rawurlencode(petrova_url('pages/edit-listing.php'))));
    exit;
}

include __DIR__ . '/../app/config.php';
include __DIR__ . '/../app/location_helper.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userEmail = (string)($_SESSION['user_email'] ?? '');
$listing = petrova_find_listing($id);
if ($listing && petrova_normalize_email((string)($listing['user_email'] ?? '')) !== petrova_normalize_email($userEmail)) $listing = null;
if (!$listing) { header('Location: ' . petrova_url('index.php?view=dashboard')); exit; }

$locationParts = explode(' / ', (string)($listing['location'] ?? ' / '), 2);
$listingCity = trim($locationParts[0] ?? '');
$listingDistrict = trim($locationParts[1] ?? '');

$success = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $required = ['name', 'type', 'breed', 'tag', 'age', 'gender', 'posted_by', 'city', 'district', 'desc', 'phone'];
    foreach ($required as $field) {
        if (!isset($_POST[$field]) || trim((string)$_POST[$field]) === '') {
            $errors[] = 'Lütfen tüm zorunlu alanları doldurun.';
            break;
        }
    }

    $currentImages = petrova_listing_image_paths($listing);
    $removeImages = array_map('strval', (array)($_POST['remove_images'] ?? []));
    $keptImages = array_values(array_filter($currentImages, fn($path) => !in_array($path, $removeImages, true)));
    $room = max(0, 5 - count($keptImages));
    $uploadedImages = petrova_save_listing_uploads($_FILES['photos'] ?? [], $errors, $room);
    $allImages = array_values(array_unique(array_merge($keptImages, $uploadedImages)));

    if (!$errors && $allImages === []) {
        $errors[] = 'İlanda en az bir fotoğraf bulunmalıdır.';
    }

    if (!$errors) {
        $age = trim((string)($_POST['age'] ?? ''));
        $listing['name'] = trim((string)($_POST['name'] ?? ''));
        $listing['type'] = trim((string)($_POST['type'] ?? ''));
        $listing['breed'] = trim((string)($_POST['breed'] ?? ''));
        $listing['tag'] = trim((string)($_POST['tag'] ?? 'Sahiplendirme'));
        $listing['age'] = $age;
        $listing['age_group'] = in_array($age, ['0-6 Ay', '6-12 Ay'], true) ? 'Yavru' : ($age === '1-3 Yaş' ? 'Genç' : 'Yetişkin');
        $listing['gender'] = trim((string)($_POST['gender'] ?? ''));
        $listing['posted_by'] = trim((string)($_POST['posted_by'] ?? ''));
        $listing['location'] = trim((string)($_POST['city'] ?? '')) . ' / ' . trim((string)($_POST['district'] ?? ''));
        $listing['owner_phone'] = trim((string)($_POST['phone'] ?? ''));
        $listing['desc'] = trim((string)($_POST['desc'] ?? ''));
        $listing['urgent'] = !empty($_POST['urgent']);
        $listing['images'] = $allImages;
        $listing['image'] = $allImages[0] ?? ($listing['image'] ?? 'assets/img/no-image.png');
        petrova_save_listing($listing);
        $success = 'İlan güncellendi.';
        $locationParts = explode(' / ', (string)$listing['location'], 2);
        $listingCity = trim($locationParts[0] ?? '');
        $listingDistrict = trim($locationParts[1] ?? '');
    }
}

include '../layouts/header.php';
?>
<style>
  .form-container { max-width: 800px; margin: 4rem auto; padding: 0 5%; }
  .form-card { background: #fff; padding: 3rem; border-radius: 40px; box-shadow: var(--shadow-md); }
  .form-header { text-align: center; margin-bottom: 2rem; }
  .form-header h1 { font-size: 2.2rem; }
  .form-note { padding: 1rem 1.2rem; border-radius: 14px; margin-bottom: 1.2rem; font-weight: 700; background:#e9f9ef; color:#1f8f4c; border:1px solid #bde8cb; }
  .note-error { padding:1rem 1.2rem; border-radius:14px; margin-bottom:1.2rem; font-weight:700; background:#fff0f0; color:#c0392b; border:1px solid #ffd0d0; }
  .form-section { margin-bottom: 2rem; padding: 1.4rem; border: 1px solid #edf2f7; border-radius: 22px; background: #fafbfc; }
  .form-section h2 { font-size: 1.1rem; font-weight: 800; margin: 0 0 1.2rem; }
  .auth-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.9rem; }
  .auth-field label { display: block; font-weight: 700; margin-bottom: 0.45rem; }
  .auth-field input, .auth-field select, .auth-field textarea { width: 100%; padding: 0.85rem 1rem; border: 1px solid #e2e8f0; border-radius: 12px; }
  .form-hint { display: block; color: var(--gray); margin-top: 0.4rem; font-size: 0.88rem; }
  @media (max-width: 720px) { .auth-grid { grid-template-columns: 1fr; } }
</style>
<div class="form-container">
  <section class="form-card">
    <div class="form-header"><h1>İlan Düzenle</h1></div>
    <?php if ($success): ?><div class="form-note"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="note-error"><?php echo htmlspecialchars(implode(' ', array_unique($errors)), ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <form class="auth-form" method="post" enctype="multipart/form-data">
      <?php echo petrova_csrf_input(); ?>

      <section class="form-section">
        <h2>İletişim Bilgileri</h2>
        <div class="auth-grid">
          <div class="auth-field"><label>Telefon</label><input name="phone" value="<?php echo htmlspecialchars((string)($listing['owner_phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="auth-field"><label>E-posta</label><input value="<?php echo htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8'); ?>" readonly></div>
        </div>
      </section>

      <section class="form-section">
        <h2>İlan Detayları</h2>
        <div class="auth-grid">
          <div class="auth-field"><label>İlan Kategorisi</label>
            <select name="tag" required>
              <?php foreach (['Sahiplendirme', 'Ücretsiz', 'Arıyorum', 'Eş Arıyorum'] as $tagOption): ?>
                <option <?php echo (($listing['tag'] ?? '') === $tagOption) ? 'selected' : ''; ?>><?php echo htmlspecialchars($tagOption, ENT_QUOTES, 'UTF-8'); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="auth-field"><label>Hayvan Türü</label>
            <select name="type" required>
              <option value="dog" <?php echo (($listing['type'] ?? '')==='dog')?'selected':''; ?>>Köpek</option>
              <option value="cat" <?php echo (($listing['type'] ?? '')==='cat')?'selected':''; ?>>Kedi</option>
              <option value="bird" <?php echo (($listing['type'] ?? '')==='bird')?'selected':''; ?>>Kuş</option>
              <option value="rodent" <?php echo (($listing['type'] ?? '')==='rodent')?'selected':''; ?>>Kemirgen</option>
              <option value="reptile" <?php echo (($listing['type'] ?? '')==='reptile')?'selected':''; ?>>Sürüngen</option>
              <option value="poultry" <?php echo (($listing['type'] ?? '')==='poultry')?'selected':''; ?>>Kümes</option>
            </select>
          </div>
        </div>
        <div class="auth-grid">
          <div class="auth-field"><label>Cins / Irk</label><input name="breed" value="<?php echo htmlspecialchars((string)($listing['breed'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="auth-field"><label>Kimden</label>
            <select name="posted_by" required>
              <option value="">Seçiniz</option>
              <?php foreach (['Sahibinden', 'Barınaktan', 'Yetiştiriciden', 'Petshop / Mağazadan', 'Veteriner kliniğinden', 'Diğer'] as $postedBy): ?>
                <option <?php echo (($listing['posted_by'] ?? '') === $postedBy) ? 'selected' : ''; ?>><?php echo htmlspecialchars($postedBy, ENT_QUOTES, 'UTF-8'); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="auth-field"><label>İlan Başlığı</label><input name="name" value="<?php echo htmlspecialchars((string)($listing['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required></div>
        <div class="auth-field"><label>Açıklama</label><textarea name="desc" rows="4" required><?php echo htmlspecialchars((string)($listing['desc'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea></div>
        <div class="auth-grid">
          <div class="auth-field"><label>Yaş</label><input name="age" value="<?php echo htmlspecialchars((string)($listing['age'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required></div>
          <div class="auth-field"><label>Cinsiyet</label>
            <select name="gender" required>
              <?php foreach (['Erkek', 'Dişi', 'Bilinmiyor'] as $gender): ?>
                <option <?php echo (($listing['gender'] ?? '') === $gender) ? 'selected' : ''; ?>><?php echo htmlspecialchars($gender, ENT_QUOTES, 'UTF-8'); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="auth-grid">
          <div class="auth-field"><label>İl</label>
            <select name="city" id="citySelect" required>
              <option value="">Seçiniz</option>
              <?php foreach ($provinces as $plakaIndex => $province): ?>
                <option value="<?php echo htmlspecialchars($province, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($listingCity === $province) ? 'selected' : ''; ?>><?php echo sprintf('%02d', $plakaIndex + 1) . ' - ' . htmlspecialchars($province, ENT_QUOTES, 'UTF-8'); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="auth-field"><label>İlçe</label>
            <select name="district" id="districtSelect" required>
              <option value="">İlçe seçiniz</option>
            </select>
          </div>
        </div>
        <span class="form-hint">Açık adres istenmez; yalnızca il ve ilçe kaydedilir.</span>
        <label class="auth-field" style="margin-top:0.8rem;"><input type="checkbox" name="urgent" value="1" <?php echo !empty($listing['urgent']) ? 'checked' : ''; ?>> Acil ilan</label>
      </section>

      <section class="form-section">
        <h2>Fotoğraflar</h2>
        <div class="auth-field">
          <label>Yeni Fotoğraf Ekle</label>
          <input type="file" name="photos[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
          <span class="form-hint">En fazla 5 fotoğraf. Yeni görseller 4:3 formata getirilir.</span>
        </div>
        <?php $listingImages = petrova_listing_image_paths($listing); ?>
        <?php if ($listingImages): ?>
          <div class="auth-field">
            <label>Mevcut Fotoğraflar</label>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:0.8rem;">
              <?php foreach ($listingImages as $path): ?>
                <label style="display:grid;gap:0.45rem;font-weight:700;">
                  <img src="<?php echo htmlspecialchars('../' . ltrim($path, '/'), ENT_QUOTES, 'UTF-8'); ?>" alt="" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:12px;background:#eef2f7;">
                  <span><input type="checkbox" name="remove_images[]" value="<?php echo htmlspecialchars($path, ENT_QUOTES, 'UTF-8'); ?>"> Kaldır</span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </section>

      <button class="btn btn-primary auth-submit" type="submit">Kaydet</button>
    </form>
  </section>
</div>
<script>
const turkeyDistricts = <?php echo petrova_turkey_districts_json(); ?>;
const citySelect = document.getElementById('citySelect');
const districtSelect = document.getElementById('districtSelect');
const selectedDistrict = <?php echo json_encode($listingDistrict, JSON_UNESCAPED_UNICODE); ?>;
function fillDistricts() {
  const city = citySelect.value;
  const districts = turkeyDistricts[city] || [];
  districtSelect.innerHTML = '<option value="">İlçe seçiniz</option>';
  districts.forEach(function (district) {
    const option = document.createElement('option');
    option.value = district;
    option.textContent = district;
    if (district === selectedDistrict) option.selected = true;
    districtSelect.appendChild(option);
  });
}
if (citySelect && districtSelect) {
  citySelect.addEventListener('change', fillDistricts);
  fillDistricts();
}
</script>
<?php include '../layouts/footer.php'; ?>
