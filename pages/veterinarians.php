<?php
$page_meta_title = 'Veterinerler | Petrova';
$page_meta_description = 'Şehir ve konuma göre veteriner kliniklerini Petrova üzerinde inceleyin.';
include '../layouts/header.php'; 
require_once '../app/vet_store.php';
include '../app/data/turkey_data.php'; 
include '../app/utils/holidays.php';

$holiday = isTodayHoliday();
?>

<style>
    .vet-container { max-width: 1200px; margin: 0 auto; padding: 2rem 5%; }
    .location-selector {
        background: linear-gradient(180deg, #ffffff 0%, #fcfffd 100%);
        padding: 1rem 1.1rem;
        border-radius: 14px;
        box-shadow: 0 12px 28px rgba(17, 24, 39, 0.07);
        margin: 0 0 1.25rem;
        border: 1px solid #e9f1ec;
        transform-origin: top;
        animation: dropIn 0.28s ease;
    }
    @keyframes dropIn {
        from { opacity: 0; transform: translateY(-6px) scaleY(0.98); }
        to { opacity: 1; transform: translateY(0) scaleY(1); }
    }
    .location-selector-header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 0.7rem; }
    .location-selector-title { margin: 0; font-size: 1rem; font-weight: 800; color: #2d3436; }
    .location-selector-subtitle { margin: 0; font-size: 0.84rem; color: #6b7280; }
    .location-selector-body {
        display: grid;
        grid-template-columns: minmax(180px, 240px) minmax(180px, 240px) 130px;
        gap: 0.65rem;
        align-items: center;
    }
    .location-selector-body .form-select { min-height: 42px; }
    .location-selector .form-select {
        border: 1px solid #dce6e1;
        box-shadow: none;
        font-size: 0.9rem;
        padding-left: 0.95rem;
    }
    .location-selector .form-select:focus {
        border-color: #32d27b;
        box-shadow: 0 0 0 0.2rem rgba(50, 210, 123, 0.15);
    }
    .location-close-btn { border: 1px solid #e7ebf0; background: #fff; color: #6b7280; width: 32px; height: 32px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 0.82rem; transition: all 0.2s ease; }
    .location-close-btn:hover { background: #f8fafc; color: #1f2937; transform: translateY(-1px); }
    .vet-controls { display: flex; justify-content: space-between; align-items: center; gap: 1.1rem; margin-bottom: 2rem; background: #fff; padding: 0.9rem 1.1rem; border-radius: 14px; box-shadow: 0 8px 24px rgba(17, 24, 39, 0.05); border: 1px solid #ebeff3; }
    .location-actions { display: flex; align-items: center; gap: 0.8rem; }
    .btn-location-change {
        white-space: nowrap;
        border-color: #d6dde5;
        color: #334155;
        font-weight: 600;
    }
    .btn-location-change:hover {
        background: #f8fafc;
        border-color: #cfd8e3;
        color: #0f172a;
    }
    #btn-find-manual.btn {
        background: linear-gradient(135deg, #2ecc71 0%, #22c36a 100%);
        border: none;
        font-weight: 700;
        letter-spacing: 0;
        min-height: 42px;
        border-radius: 999px;
    }
    #btn-find-manual.btn:hover {
        background: linear-gradient(135deg, #24c766 0%, #1ebc61 100%);
    }
    .range-wrap { margin-bottom: 1.25rem; }
    .vet-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.5rem; }
    .vet-card { background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.03); transition: all 0.3s ease; border: 1px solid #eee; height: 100%; text-decoration: none; color: inherit; display: flex; flex-direction: column; }
    .vet-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.08); }
    .vet-img { width: 100%; height: 180px; object-fit: cover; }
    .vet-content { padding: 1.2rem; flex-grow: 1; }
    .vet-status { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 50px; font-size: 0.65rem; font-weight: 700; background: #e8f8f5; color: #27ae60; margin-bottom: 0.5rem; }
    .vet-name { font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem; color: #333; }
    .vet-footer { padding: 1rem; background: #fcfcfc; border-top: 1px solid #eee; font-size: 0.8rem; font-weight: 600; color: var(--secondary); text-align: center; }
    .range-btn { border: none; background: transparent; padding: 8px 20px; border-radius: 50px; font-size: 0.75rem; cursor: pointer; transition: all 0.3s; font-weight: 700; color: #666; }
    .btn-group .range-btn { margin: 0 6px; }
    .range-btn.active { background: var(--primary) !important; color: white !important; box-shadow: 0 4px 12px rgba(46, 204, 113, 0.3); }
    @media (max-width: 992px) {
        .vet-controls { flex-wrap: wrap; border-radius: 14px; }
        .location-actions { width: 100%; justify-content: space-between; }
        #location-display { margin-right: 0 !important; }
        .location-selector-body {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="vet-container">
    <?php if ($holiday): ?>
    <div class="alert alert-danger rounded-4 mb-4" style="border-left: 5px solid #ff6b6b;">
        <i class="fas fa-calendar-alt me-2"></i> <strong>Bugün <?php echo $holiday; ?>!</strong> Tatil nedeniyle çalışma saatleri farklılık gösterebilir.
    </div>
    <?php endif; ?>

    <div id="manual-location" class="location-selector" style="display:none;">
        <div class="location-selector-header">
            <div>
                <h4 class="location-selector-title">Konum Seçin</h4>
                <p class="location-selector-subtitle">İl ve ilçe seçerek size en uygun veterinerleri listeleyin.</p>
            </div>
            <button type="button" id="btn-close-manual-location" class="location-close-btn" aria-label="Konum panelini kapat">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="location-selector-body">
            <select id="city-select" class="form-select rounded-pill">
                <option value="">Tüm Türkiye</option>
                <?php foreach ($turkey_cities as $city => $data): ?>
                <option value="<?php echo htmlspecialchars($city, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($city, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
            <select id="district-select" class="form-select rounded-pill">
                <option value="">İlçe Seçiniz</option>
            </select>
            <button class="btn btn-primary w-100 rounded-pill" id="btn-find-manual">Listele</button>
        </div>
    </div>

    <div class="text-center mb-4 range-wrap">
        <div class="btn-group bg-white p-1 rounded-pill shadow-sm border">
            <button id="btn-range-near" class="range-btn active" onclick="setSearchRange('near')">Yakınımdakiler (10km)</button>
        </div>
    </div>

    <div class="vet-controls">
        <div style="flex: 1; position: relative;">
            <i class="fas fa-search" style="position: absolute; left: 1.2rem; top: 50%; transform: translateY(-50%); color: #aaa;"></i>
            <input type="text" id="vet-search" placeholder="Klinik ismi ile ara..." style="width: 100%; padding: 0.6rem 1rem 0.6rem 2.8rem; border: none; outline: none; font-size: 0.9rem;">
        </div>
        <div class="location-actions">
            <div id="location-display" class="px-3 d-flex align-items-center" style="font-size: 0.85rem; font-weight: 600; color: var(--primary); margin-right: 0.9rem;">
                <i class="fas fa-map-marker-alt me-2"></i>
                <span id="current-location-text">Konum aranıyor...</span>
            </div>
            <button id="btn-open-manual-location" class="btn btn-sm btn-outline-secondary rounded-pill px-3 btn-location-change" type="button">Konum Değiştir</button>
        </div>
    </div>

    <div class="vet-grid" id="vet-list">
        <!-- JS Render -->
    </div>
</div>

<script>
    const localVets = <?php echo json_encode(petrova_local_active_vets()); ?>;
    let remoteVets = [];
    const turkeyData = <?php echo json_encode($turkey_cities); ?>;
    
    let currentUserLat = 39.9334; 
    let currentUserLng = 32.8597;
    let currentUserCity = 'Ankara';
    let searchRange = 'near'; 
    let currentPage = 1;
    const pageSize = 12;

    function normalizeString(str) {
        if (!str) return '';
        return str.toString().toLowerCase().replace(/İ/g, 'i').replace(/I/g, 'ı').replace(/Ğ/g, 'g').replace(/ğ/g, 'g').replace(/Ü/g, 'u').replace(/ü/g, 'u').replace(/Ş/g, 's').replace(/ş/g, 's').replace(/Ö/g, 'o').replace(/ö/g, 'o').replace(/Ç/g, 'c').replace(/ç/g, 'c').trim();
    }
    function escapeVetText(value) {
        return String(value || '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));
    }

    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371; 
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function renderResults() {
        const vetList = document.getElementById('vet-list');
        const searchTerm = normalizeString(document.getElementById('vet-search').value);
        const selectedCity = normalizeString(document.getElementById('city-select').value);
        const selectedDistrict = normalizeString(document.getElementById('district-select').value);

        const sourceVets = (remoteVets && remoteVets.length > 0) ? remoteVets : localVets.filter(v => v.is_active !== false);
        let filtered = sourceVets.map(v => ({
            ...v,
            distance: (typeof v.distance === 'number' && v.distance > 0)
                ? v.distance
                : calculateDistance(currentUserLat, currentUserLng, v.lat, v.lng)
        }));

        if (searchTerm) filtered = filtered.filter(v => normalizeString(v.name).includes(searchTerm));

        if (searchRange === 'near') {
            filtered = filtered.filter(v => v.distance <= 10).sort((a,b) => a.distance - b.distance);
        } else if (searchRange === 'city') {
            const cityToFilter = selectedCity || normalizeString(currentUserCity);
            filtered = filtered.filter(v => normalizeString(v.city) === cityToFilter).sort((a,b) => b.rating - a.rating);
        } else {
            if (selectedCity) filtered = filtered.filter(v => normalizeString(v.city) === selectedCity);
            if (selectedDistrict) filtered = filtered.filter(v => normalizeString(v.district) === selectedDistrict);
            filtered.sort((a,b) => b.rating - a.rating);
        }

        const total = filtered.length;
        const paginated = filtered.slice(0, currentPage * pageSize);

        vetList.innerHTML = '';

        if (paginated.length === 0) {
            vetList.innerHTML = '<div class="text-center py-5 w-100" style="grid-column: 1/-1;"><h4>Üzgünüz, kriterlerinize uygun veteriner bulunamadı.</h4></div>';
            return;
        }

        paginated.forEach(vet => {
            const stars = '★'.repeat(Math.floor(vet.rating || 0)) + '☆'.repeat(5 - Math.floor(vet.rating || 0));
            const openState = vet.is_open === null ? 'Saat Bilgisi Yok' : (vet.is_open ? 'Açık' : 'Kapalı');
            const openStateClass = vet.is_open ? 'color:#27ae60;' : 'color:#e74c3c;';
            const hoursText = (vet.today_hours && vet.today_hours !== '') ? vet.today_hours : 'Bugünkü saat bilgisi yok';
            vetList.innerHTML += `
                <a href="veterinarian-detail.php?id=${encodeURIComponent(vet.id)}" class="vet-card">
                    <img src="${escapeVetText(vet.image)}" class="vet-img" alt="${escapeVetText(vet.name)}" loading="lazy" decoding="async" onerror="this.src='../assets/img/no-image.png'">
                    <div class="vet-content">
                        <span class="vet-status" style="${openStateClass}"><i class="fas fa-clock"></i> ${openState}</span>
                        <h5 class="vet-name">${escapeVetText(vet.name)}</h5>
                        <div class="text-warning mb-2" style="font-size: 0.8rem;">${stars} <span class="text-muted">(${vet.review_count || vet.reviews || 0} Yorum)</span></div>
                        <div class="text-muted small mb-1"><i class="fas fa-map-marker-alt"></i> ${escapeVetText(vet.city)} / ${escapeVetText(vet.district)}</div>
                        <div class="text-muted small"><i class="fas fa-business-time"></i> ${escapeVetText(hoursText)}</div>
                    </div>
                    <div class="vet-footer">
                        ${vet.distance ? vet.distance.toFixed(1) + ' KM Mesafe' : 'Konum Bekleniyor'}
                    </div>
                </a>
            `;
        });

        if (total > paginated.length) {
            vetList.innerHTML += `<div class="text-center py-4 w-100" style="grid-column: 1/-1;">
                <button class="btn btn-primary rounded-pill px-5" onclick="currentPage++; renderResults();">Daha Fazla Göster (${total - paginated.length})</button>
            </div>`;
        }
    }

    function reverseGeocode(lat, lng, isGPS) {
        const locText = document.getElementById('current-location-text');
        const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1&accept-language=tr`;
        
        fetch(url, { headers: { 'User-Agent': 'Petrova/1.0' } })
            .then(r => r.json())
            .then(data => {
                const addr = data.address || {};
                const neighbourhood = addr.neighbourhood || addr.suburb || addr.quarter || '';
                const district = addr.town || addr.county || addr.district || '';
                const city = addr.city || addr.province || addr.state || '';
                currentUserCity = city || district;
                locText.innerText = (isGPS ? '📍 ' : '🌐 ') + (neighbourhood ? neighbourhood + ', ' : '') + (district ? district + ', ' : '') + city;
            })
            .catch(() => {
                locText.innerText = isGPS ? '📍 Konum Alındı' : '🌐 Tahmini Konum';
            });
    }

    function findLocation() {
        const locText = document.getElementById('current-location-text');
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    currentUserLat = pos.coords.latitude;
                    currentUserLng = pos.coords.longitude;
                    reverseGeocode(currentUserLat, currentUserLng, true);
                    loadRemoteVets().finally(() => renderResults());
                },
                () => {
                    locText.innerText = 'Konum izni verilmedi. İl seçerek listeleyin.';
                    document.getElementById('manual-location').style.display = 'block';
                    remoteVets = [];
                    renderResults();
                }
            );
        }
    }

    async function loadRemoteVets() {
        try {
            const city = encodeURIComponent(currentUserCity || '');
            const url = `<?php echo addslashes(petrova_url('pages/api_vets.php')); ?>?lat=${encodeURIComponent(currentUserLat)}&lng=${encodeURIComponent(currentUserLng)}&city=${city}&sort=distance`;
            const res = await fetch(url, { cache: 'no-store' });
            const data = await res.json();
            remoteVets = Array.isArray(data.items) ? data.items : [];
        } catch (e) {
            remoteVets = [];
        }
    }

    function setSearchRange(range) {
        searchRange = range;
        currentPage = 1;
        document.querySelectorAll('.range-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('btn-range-' + range).classList.add('active');
        renderResults();
    }

    document.getElementById('city-select').addEventListener('change', function() {
        const districts = turkeyData[this.value]?.districts || [];
        const ds = document.getElementById('district-select');
        ds.innerHTML = '<option value="">İlçe Seçiniz</option>';
        districts.forEach(d => ds.innerHTML += `<option value="${escapeVetText(d)}">${escapeVetText(d)}</option>`);
    });

    document.getElementById('btn-find-manual').addEventListener('click', () => {
        const city = document.getElementById('city-select').value;
        if (city) {
            currentUserLat = turkeyData[city].lat;
            currentUserLng = turkeyData[city].lng;
            currentUserCity = city;
            document.getElementById('current-location-text').innerText = city;
        }
        document.getElementById('manual-location').style.display = 'none';
        loadRemoteVets().finally(() => renderResults());
    });

    document.getElementById('btn-open-manual-location').addEventListener('click', () => {
        document.getElementById('manual-location').style.display = 'block';
    });

    document.getElementById('btn-close-manual-location').addEventListener('click', () => {
        document.getElementById('manual-location').style.display = 'none';
    });

    document.getElementById('vet-search').addEventListener('input', () => { currentPage = 1; renderResults(); });

    document.addEventListener('DOMContentLoaded', () => {
        renderResults();
        findLocation();
    });
</script>

<?php include '../layouts/footer.php'; ?>
