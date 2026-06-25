<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/listing_images.php';
require_once __DIR__ . '/../app/listing_store.php';
require_once __DIR__ . '/../app/settings.php';
petrova_start_session();
if (empty($_SESSION['user_logged_in'])) {
    header('Location: ' . petrova_url('pages/login.php?redirect=' . rawurlencode(petrova_url('pages/add-listing.php'))));
    exit;
}

include __DIR__ . '/../app/config.php';
include __DIR__ . '/../app/location_helper.php';
include __DIR__ . '/../app/breeds_data.php';

$success = false;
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

    if (!$errors) {
        $tag = trim((string)$_POST['tag']);
        $type = trim((string)$_POST['type']);
        $age = trim((string)$_POST['age']);
        $uploadedImages = petrova_save_listing_uploads($_FILES['photos'] ?? [], $errors);
        if (!$uploadedImages) {
            $errors[] = 'En az bir fotoğraf yüklemelisiniz.';
        }

        if (!$errors) {
            $listing = [
                'name' => trim((string)$_POST['name']),
                'type' => $type,
                'breed' => trim((string)$_POST['breed']),
                'location' => trim((string)$_POST['city']) . ' / ' . trim((string)$_POST['district']),
                'age' => $age,
                'age_group' => in_array($age, ['0-6 Ay', '6-12 Ay'], true) ? 'Yavru' : ($age === '1-3 Yaş' ? 'Genç' : 'Yetişkin'),
                'gender' => trim((string)$_POST['gender']),
                'posted_by' => trim((string)$_POST['posted_by']),
                'tag' => $tag,
                'tag_color' => $tag === 'Ücretsiz' || $tag === 'Ücretsiz Sahiplendirme' ? '#FF6B6B' : '#4ECDC4',
                'verified' => false,
                'urgent' => !empty($_POST['urgent']),
                'user_email' => (string)($_SESSION['user_email'] ?? ''),
                'owner_phone' => trim((string)$_POST['phone']),
                'image' => $uploadedImages[0],
                'images' => $uploadedImages,
                'desc' => trim((string)$_POST['desc']),
                'status' => petrova_setting('listing_approval_mode', '1') === '1' ? 'Onay Bekliyor' : 'Yayında',
                'created_at' => date('c'),
            ];
            petrova_save_listing($listing);
            $success = true;
        }
    }
}

include '../layouts/header.php';
?>

<style>
    .form-container {
        max-width: 800px;
        margin: 4rem auto;
        padding: 0 5%;
    }

    .form-card {
        background: white;
        padding: 3rem;
        border-radius: 40px;
        box-shadow: var(--shadow);
    }

    .form-header {
        text-align: center;
        margin-bottom: 3rem;
    }

    .form-header h1 {
        font-size: 2.5rem;
        color: var(--dark);
        margin-bottom: 0.5rem;
    }

    .form-header p {
        color: var(--gray);
    }

    .form-group {
        margin-bottom: 2rem;
    }

    .form-group label {
        display: block;
        font-weight: 700;
        margin-bottom: 0.8rem;
        color: var(--dark);
    }

    .form-control {
        width: 100%;
        padding: 1rem 1.5rem;
        border-radius: 15px;
        border: 2px solid #eee;
        outline: none;
        transition: var(--transition);
        font-size: 1rem;
    }

    .form-control:focus {
        border-color: var(--primary);
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
    }

    .image-upload {
        border: 2px dashed #ccc;
        padding: 3rem;
        text-align: center;
        border-radius: 20px;
        cursor: pointer;
        transition: var(--transition);
    }

    .image-upload:hover {
        border-color: var(--primary);
        background: rgba(255, 107, 107, 0.05);
    }

    .image-upload i {
        font-size: 3rem;
        color: var(--gray);
        margin-bottom: 1rem;
    }

    .btn-submit {
        width: 100%;
        padding: 1.2rem;
        font-size: 1.2rem;
        margin-top: 2rem;
    }

    /* Step indicators */
    .steps {
        display: flex;
        justify-content: center;
        gap: 3rem;
        margin-bottom: 3rem;
    }

    .step {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.5rem;
        color: var(--gray);
    }

    .step.active {
        color: var(--primary);
    }

    .step-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 2px solid currentColor;
        display: flex;
        justify-content: center;
        align-items: center;
        font-weight: 700;
    }
    .notice {
        padding: 1rem 1.2rem;
        border-radius: 14px;
        margin-bottom: 1.2rem;
        font-weight: 700;
    }
    .notice-success { background: #e9f9ef; color: #1f8f4c; border: 1px solid #bde8cb; }
    .notice-error { background: #fff0f0; color: #c0392b; border: 1px solid #ffd0d0; }

    .form-section {
        margin-bottom: 2.2rem;
        padding: 1.6rem 1.4rem 0.2rem;
        border: 1px solid #edf2f7;
        border-radius: 22px;
        background: #fafbfc;
    }

    .form-section h2 {
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--dark);
        margin: 0 0 1.4rem;
        display: flex;
        align-items: center;
        gap: 0.55rem;
    }

    .form-section h2 i {
        color: var(--primary);
    }

    .form-hint {
        display: block;
        color: var(--gray);
        margin-top: 0.45rem;
        font-size: 0.88rem;
    }

    .photo-upload-zone {
        border: 2px dashed #cbd5e1;
        border-radius: 18px;
        padding: 1.6rem 1.2rem;
        text-align: center;
        background: #fff;
        transition: var(--transition);
    }

    .photo-upload-zone.dragover {
        border-color: var(--primary);
        background: rgba(255, 107, 107, 0.05);
    }

    .photo-upload-zone i.upload-icon {
        font-size: 2rem;
        color: var(--gray);
        margin-bottom: 0.6rem;
    }

    .photo-upload-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
        justify-content: center;
        margin-top: 1rem;
    }

    .photo-count {
        width: 100%;
        font-weight: 700;
        color: var(--dark);
        font-size: 0.92rem;
    }

    .photo-preview {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
        gap: 0.75rem;
        margin-top: 1rem;
    }

    .photo-card {
        position: relative;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        background: #fff;
    }

    .photo-card img {
        width: 100%;
        aspect-ratio: 4 / 3;
        object-fit: cover;
        display: block;
    }

    .photo-card button {
        position: absolute;
        top: 0.35rem;
        right: 0.35rem;
        border: none;
        background: rgba(15, 23, 42, 0.72);
        color: #fff;
        border-radius: 999px;
        width: 28px;
        height: 28px;
        cursor: pointer;
        font-size: 0.75rem;
    }

    .photo-card span {
        display: block;
        padding: 0.35rem 0.5rem;
        font-size: 0.72rem;
        color: var(--gray);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    #photoInput {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        pointer-events: none;
    }

    @media (max-width: 720px) {
        .form-row { grid-template-columns: 1fr; }
    }
</style>

<div class="form-container">
    <div class="steps">
        <div class="step active">
            <div class="step-circle">1</div>
            <span>Bilgiler</span>
        </div>
        <div class="step">
            <div class="step-circle">2</div>
            <span>Detaylar</span>
        </div>
        <div class="step">
            <div class="step-circle">3</div>
            <span>Görseller</span>
        </div>
    </div>

    <div class="form-card">
        <div class="form-header">
            <h1>İlan Ver</h1>
            <p>İletişim bilgileri, ilan detayları ve fotoğrafları eksiksiz doldurun.</p>
        </div>

        <?php if ($success): ?>
            <div class="notice notice-success">İlanınız eklendi ve admin onayına gönderildi.</div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="notice notice-error"><?php echo htmlspecialchars(implode(' ', array_unique($errors)), ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data" id="listingForm">
            <?php echo petrova_csrf_input(); ?>

            <section class="form-section">
                <h2><i class="fas fa-address-book"></i> İletişim Bilgileri</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label>İletişim Telefonu</label>
                        <input type="tel" name="phone" class="form-control" placeholder="05xx xxx xx xx" required>
                    </div>
                    <div class="form-group">
                        <label>Hesap E-postası</label>
                        <input type="email" class="form-control" value="<?php echo htmlspecialchars((string)($_SESSION['user_email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" readonly>
                        <span class="form-hint">Giriş yaptığınız hesap ile ilişkilendirilir.</span>
                    </div>
                </div>
            </section>

            <section class="form-section">
                <h2><i class="fas fa-list-alt"></i> İlan Detayları</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label>İlan Kategorisi</label>
                        <select class="form-control" name="tag" required>
                            <option value="">Seçiniz</option>
                            <option>Sahiplendirme</option>
                            <option>Ücretsiz</option>
                            <option>Arıyorum</option>
                            <option>Eş Arıyorum</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Hayvan Türü</label>
                        <select class="form-control" name="type" id="typeSelect" required>
                            <option value="">Seçiniz</option>
                            <option value="dog">Köpek</option>
                            <option value="cat">Kedi</option>
                            <option value="bird">Kuş</option>
                            <option value="rodent">Kemirgen</option>
                            <option value="reptile">Sürüngen</option>
                            <option value="poultry">Kümes Hayvanları</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Cins / Irk</label>
                        <select class="form-control" name="breed" id="breedSelect" required>
                            <option value="">Önce hayvan türü seçiniz</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Kimden</label>
                        <select class="form-control" name="posted_by" required>
                            <option value="">Seçiniz</option>
                            <option>Sahibinden</option>
                            <option>Barınaktan</option>
                            <option>Yetiştiriciden</option>
                            <option>Petshop / Mağazadan</option>
                            <option>Veteriner kliniğinden</option>
                            <option>Diğer</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>İlan Başlığı</label>
                    <input type="text" name="name" class="form-control" placeholder="Örn: Sevimli yavru kedi sahiplendirme" required>
                </div>
                <div class="form-group">
                    <label>İlan Açıklaması</label>
                    <textarea class="form-control" name="desc" rows="5" placeholder="Hayvan ve ilan hakkında detaylı bilgi verin..." required></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Yaş</label>
                        <select class="form-control" name="age" required>
                            <option value="">Seçiniz</option>
                            <option>0-6 Ay</option>
                            <option>6-12 Ay</option>
                            <option>1-3 Yaş</option>
                            <option>3+ Yaş</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cinsiyet</label>
                        <select class="form-control" name="gender" required>
                            <option value="">Seçiniz</option>
                            <option>Erkek</option>
                            <option>Dişi</option>
                            <option>Bilinmiyor</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>İl</label>
                        <select class="form-control" name="city" id="citySelect" required>
                            <option value="">Seçiniz</option>
                            <?php foreach ($provinces as $plakaIndex => $province): ?>
                                <option value="<?php echo htmlspecialchars($province, ENT_QUOTES, 'UTF-8'); ?>"><?php echo sprintf('%02d', $plakaIndex + 1) . ' - ' . htmlspecialchars($province, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>İlçe</label>
                        <select class="form-control" name="district" id="districtSelect" required>
                            <option value="">Önce il seçiniz</option>
                        </select>
                    </div>
                </div>
                <span class="form-hint">Güvenlik için açık adres istenmez; yalnızca il ve ilçe bilgisi yeterlidir.</span>
                <label class="form-group" style="margin-top:1rem;"><input type="checkbox" name="urgent" value="1"> Acil ilan olarak işaretle</label>
            </section>

            <section class="form-section">
                <h2><i class="fas fa-images"></i> Fotoğraflar</h2>
                <div class="form-group" style="margin-bottom:0.5rem;">
                    <label>İlan Fotoğrafları</label>
                    <input type="file" name="photos[]" id="photoInput" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
                    <div class="photo-upload-zone" id="photoDropZone">
                        <i class="fas fa-cloud-upload-alt upload-icon"></i>
                        <p style="margin:0;color:var(--gray);">Birden fazla fotoğraf ekleyebilirsiniz (en fazla 5).</p>
                        <p style="margin:0.35rem 0 0;font-size:0.88rem;color:var(--gray);">Sürükleyip bırakın veya dosya seçin.</p>
                        <div class="photo-upload-actions">
                            <button type="button" class="btn btn-outline" id="addPhotoBtn"><i class="fas fa-plus"></i> Fotoğraf Ekle</button>
                            <button type="button" class="btn btn-outline" id="addMorePhotoBtn" style="display:none;"><i class="fas fa-images"></i> Başka Fotoğraf Ekle</button>
                            <span class="photo-count" id="photoCount">0 / 5 fotoğraf seçildi</span>
                        </div>
                    </div>
                    <span class="form-hint">JPG, PNG veya WebP (dosya başına 5 MB). İlk fotoğraf kapak görseli olur. Görseller otomatik 4:3 formata getirilir.</span>
                    <div class="photo-preview" id="photoPreview"></div>
                </div>
            </section>

            <button type="submit" class="btn btn-primary btn-submit">
                İlanı Yayınla
            </button>
        </form>
    </div>
</div>

<script>
const turkeyDistricts = <?php echo petrova_turkey_districts_json(); ?>;

const citySelect = document.getElementById('citySelect');
const districtSelect = document.getElementById('districtSelect');
const typeSelect = document.getElementById('typeSelect');
const breedSelect = document.getElementById('breedSelect');

const breedOptions = <?php
    $breedMap = ['dog' => [], 'cat' => [], 'bird' => [], 'rodent' => [], 'reptile' => [], 'poultry' => []];
    if (isset($breeds_data['dog']) && is_array($breeds_data['dog'])) {
        foreach ($breeds_data['dog'] as $group) {
            if (!is_array($group)) continue;
            foreach ($group as $item) {
                $n = trim((string)($item['name'] ?? ''));
                if ($n !== '') $breedMap['dog'][$n] = true;
            }
        }
    }
    if (isset($breeds_data['cat']) && is_array($breeds_data['cat'])) {
        foreach ($breeds_data['cat'] as $group) {
            if (!is_array($group)) continue;
            foreach ($group as $item) {
                $n = trim((string)($item['name'] ?? ''));
                if ($n !== '') $breedMap['cat'][$n] = true;
            }
        }
    }
    $breedMap['bird'] = [
        'Muhabbet Kuşu',
        'Sultan Papağanı',
        'Jako Papağanı',
        'Cennet Papağanı',
        'Kanarya',
        'Finch (İspinoz)',
        'Hint Bülbülü',
        'Sevda Papağanı',
        'Conure Papağanı',
        'Macaw Papağanı',
        'Amazon Papağanı',
        'Forpus (Cep Papağanı)'
    ];
    $breedMap['rodent'] = [
        'Hamster (Suriye)',
        'Hamster (Cüce)',
        'Guinea Pig',
        'Tavşan (Holland Lop)',
        'Tavşan (Netherland Dwarf)',
        'Chinchilla',
        'Gerbil',
        'Fare (Fancy Mouse)',
        'Sıçan (Fancy Rat)'
    ];
    $breedMap['reptile'] = [
        'Leopard Gecko',
        'Crested Gecko',
        'Bearded Dragon',
        'Corn Snake',
        'Ball Python',
        'King Snake',
        'Su Kaplumbağası',
        'Kara Kaplumbağası',
        'İguana'
    ];
    $breedMap['poultry'] = [
        'Tavuk (Ataks)',
        'Tavuk (Ligorin)',
        'Horoz',
        'Ördek',
        'Kaz',
        'Hindi',
        'Bıldırcın',
        'Süs Tavuğu (Brahma)',
        'Süs Tavuğu (Sultan)'
    ];
    $breedMap['dog'] = array_values(array_keys($breedMap['dog']));
    $breedMap['cat'] = array_values(array_keys($breedMap['cat']));
    echo json_encode($breedMap, JSON_UNESCAPED_UNICODE);
?>;

function fillDistricts() {
    const city = citySelect.value;
    const districts = turkeyDistricts[city] || [];
    districtSelect.innerHTML = '<option value="">İlçe seçiniz</option>';
    if (!districts.length) {
        const empty = document.createElement('option');
        empty.value = '';
        empty.textContent = 'Bu il için ilçe bulunamadı';
        empty.disabled = true;
        districtSelect.appendChild(empty);
        return;
    }
    districts.forEach(function (district) {
        const option = document.createElement('option');
        option.value = district;
        option.textContent = district;
        districtSelect.appendChild(option);
    });
}

if (citySelect && districtSelect) {
    citySelect.addEventListener('change', fillDistricts);
}

function fillBreeds() {
    if (!typeSelect || !breedSelect) return;
    const type = typeSelect.value;
    const list = breedOptions[type] || [];
    breedSelect.innerHTML = '';
    if (list.length === 0) {
        const o = document.createElement('option');
        o.value = '';
        o.textContent = 'Bu tür için ırk bulunamadı';
        breedSelect.appendChild(o);
        breedSelect.disabled = true;
        return;
    }
    const first = document.createElement('option');
    first.value = '';
    first.textContent = 'Irk seçiniz';
    breedSelect.appendChild(first);
    list.forEach((breed) => {
        const o = document.createElement('option');
        o.value = breed;
        o.textContent = breed;
        breedSelect.appendChild(o);
    });
    breedSelect.disabled = false;
    breedSelect.setAttribute('name', 'breed');
}

if (typeSelect) {
    typeSelect.addEventListener('change', fillBreeds);
}
fillBreeds();

(function () {
    const MAX_PHOTOS = 5;
    const photoInput = document.getElementById('photoInput');
    const photoPreview = document.getElementById('photoPreview');
    const photoDropZone = document.getElementById('photoDropZone');
    const addPhotoBtn = document.getElementById('addPhotoBtn');
    const addMorePhotoBtn = document.getElementById('addMorePhotoBtn');
    const photoCount = document.getElementById('photoCount');
    const listingForm = document.getElementById('listingForm');
    if (!photoInput || !photoPreview || !listingForm) return;

    const selectedFiles = [];
    const previewUrls = [];

    function syncInput() {
        const dt = new DataTransfer();
        selectedFiles.forEach(function (file) { dt.items.add(file); });
        photoInput.files = dt.files;
    }

    function updatePhotoUI() {
        const count = selectedFiles.length;
        photoCount.textContent = count + ' / ' + MAX_PHOTOS + ' fotoğraf seçildi';
        addPhotoBtn.style.display = count === 0 ? 'inline-flex' : 'none';
        addMorePhotoBtn.style.display = count > 0 && count < MAX_PHOTOS ? 'inline-flex' : 'none';
        photoDropZone.style.display = count >= MAX_PHOTOS ? 'none' : 'block';
    }

    function renderPreview() {
        previewUrls.forEach(function (url) { URL.revokeObjectURL(url); });
        previewUrls.length = 0;
        photoPreview.innerHTML = '';

        selectedFiles.forEach(function (file, index) {
            const card = document.createElement('div');
            card.className = 'photo-card';

            const img = document.createElement('img');
            const url = URL.createObjectURL(file);
            previewUrls.push(url);
            img.alt = file.name;
            img.src = url;

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.title = 'Kaldır';
            removeBtn.innerHTML = '<i class="fas fa-times"></i>';
            removeBtn.addEventListener('click', function () {
                selectedFiles.splice(index, 1);
                syncInput();
                renderPreview();
                updatePhotoUI();
            });

            const name = document.createElement('span');
            name.textContent = (index === 0 ? 'Kapak · ' : '') + file.name;

            card.appendChild(img);
            card.appendChild(removeBtn);
            card.appendChild(name);
            photoPreview.appendChild(card);
        });

        updatePhotoUI();
    }

    function addFiles(fileList) {
        let added = 0;
        Array.from(fileList || []).forEach(function (file) {
            if (selectedFiles.length >= MAX_PHOTOS) return;
            if (!/^image\/(jpeg|png|webp)$/i.test(file.type)) return;
            const duplicate = selectedFiles.some(function (existing) {
                return existing.name === file.name && existing.size === file.size && existing.lastModified === file.lastModified;
            });
            if (duplicate) return;
            selectedFiles.push(file);
            added++;
        });
        if (added === 0 && fileList && fileList.length) {
            alert('En fazla ' + MAX_PHOTOS + ' fotoğraf ekleyebilirsiniz veya dosya formatı desteklenmiyor.');
        }
        syncInput();
        renderPreview();
    }

    function openPicker() {
        if (selectedFiles.length >= MAX_PHOTOS) {
            alert('En fazla ' + MAX_PHOTOS + ' fotoğraf ekleyebilirsiniz.');
            return;
        }
        photoInput.click();
    }

    photoInput.addEventListener('change', function () {
        addFiles(photoInput.files);
        photoInput.value = '';
    });

    addPhotoBtn.addEventListener('click', openPicker);
    addMorePhotoBtn.addEventListener('click', openPicker);

    photoDropZone.addEventListener('click', function (event) {
        if (event.target.closest('button')) return;
        openPicker();
    });

    photoDropZone.addEventListener('dragover', function (event) {
        event.preventDefault();
        photoDropZone.classList.add('dragover');
    });

    photoDropZone.addEventListener('dragleave', function () {
        photoDropZone.classList.remove('dragover');
    });

    photoDropZone.addEventListener('drop', function (event) {
        event.preventDefault();
        photoDropZone.classList.remove('dragover');
        addFiles(event.dataTransfer.files);
    });

    listingForm.addEventListener('submit', function (event) {
        syncInput();
        if (selectedFiles.length === 0) {
            event.preventDefault();
            alert('En az bir fotoğraf eklemelisiniz.');
            photoDropZone.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    updatePhotoUI();
})();
</script>

<?php include '../layouts/footer.php'; ?>
