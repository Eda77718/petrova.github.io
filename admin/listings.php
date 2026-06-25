<?php
require_once __DIR__ . '/require_admin.php';
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'İlanlar';
include '../app/config.php';
require_once __DIR__ . '/../app/listing_store.php';
require_once __DIR__ . '/../app/admin_log.php';
$items = petrova_get_listings();

// Backfill status for old records
foreach ($items as &$p) {
    if (!isset($p['status']) || !is_string($p['status']) || $p['status'] === '') {
        $p['status'] = 'Yayında';
    }
}
unset($p);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'set_status') {
        $id = (int)($_POST['id'] ?? 0);
        $newStatus = trim((string)($_POST['status'] ?? 'Yayında'));
        $listing = petrova_find_listing($id);
        if ($listing) { $listing['status'] = $newStatus; petrova_save_listing($listing); petrova_admin_log('listing_status_changed', 'listing', $id, $newStatus); }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        petrova_delete_listing($id);
        petrova_admin_log('listing_deleted', 'listing', $id);
    }
    header('Location: listings.php'); exit;
}

$q = isset($_GET['q']) ? trim($_GET['q']) : ''; $type = isset($_GET['type']) ? trim($_GET['type']) : '';
$filtered = array_values($items);
if ($q !== '') $filtered = array_values(array_filter($filtered, fn($p) => mb_strpos(mb_strtolower(($p['name']??'').' '.($p['breed']??'').' '.($p['location']??''), 'UTF-8'), mb_strtolower($q,'UTF-8')) !== false));
if ($type !== '') $filtered = array_values(array_filter($filtered, fn($p) => ($p['type'] ?? '') === $type));
include __DIR__ . '/partials/layout_start.php';
?>
<style>
    .content { padding: 1.2rem; }
    .toolbar { display: grid !important; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.45rem; align-items: end; }
    .toolbar .input, .toolbar .select, .toolbar .btn { width: 100%; min-width: 0; }
    @media (max-width: 1400px) { .toolbar { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 1024px) { .toolbar { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .toolbar { grid-template-columns: 1fr; } }
    .table-wrap { width: 100%; overflow-x: hidden; }
    .table-compact { width: 100%; table-layout: fixed; border-collapse: collapse; }
    .table-compact th, .table-compact td { padding: 0.45rem 0.4rem; font-size: clamp(0.72rem, 0.68rem + 0.15vw, 0.82rem); vertical-align: middle; }
    .table-compact th:nth-child(1), .table-compact td:nth-child(1) { width: 4%; }
    .table-compact th:nth-child(2), .table-compact td:nth-child(2) { width: 11%; }
    .table-compact th:nth-child(3), .table-compact td:nth-child(3) { width: 6%; }
    .table-compact th:nth-child(4), .table-compact td:nth-child(4) { width: 11%; }
    .table-compact th:nth-child(5), .table-compact td:nth-child(5) { width: 12%; }
    .table-compact th:nth-child(6), .table-compact td:nth-child(6) { width: 10%; }
    .table-compact th:nth-child(7), .table-compact td:nth-child(7) { width: 10%; }
    .table-compact th:nth-child(8), .table-compact td:nth-child(8) { width: 20%; }
    .table-compact td { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .table-compact td.action-cell { overflow: visible; text-overflow: clip; }
    .type-badge { text-transform: uppercase; font-size: 0.72rem; padding: 0.2rem 0.45rem; border-radius: 999px; background: #f2f4f7; color: #34495e; }
    .status-badge { padding: 0.2rem 0.48rem; border-radius: 999px; font-size: 0.74rem; font-weight: 700; display: inline-block; }
    .status-pending { background: #fff4e5; color: #b26a00; border: 1px solid #ffd49a; }
    .status-live { background: #e9f9ef; color: #1f8f4c; border: 1px solid #bde8cb; }
    .status-passive { background: #f2f4f7; color: #57606a; border: 1px solid #d8dee4; }
    .btn-mini { border: none; border-radius: 5px; padding: 0.2rem 0.34rem; font-size: 0.66rem; font-weight: 700; color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
    .btn-edit { background: #3498db; }
    .btn-approve { background: #27ae60; }
    .btn-passive { background: #7f8c8d; }
    .btn-delete { background: #e74c3c; }
    .action-cell { display: inline-flex; flex-wrap: nowrap; gap: 0.3rem; align-items: center; justify-content: flex-start; min-width: 0; }
    .status-toggle-form { margin: 0; }
    .status-toggle {
        width: 64px;
        height: 28px;
        border-radius: 999px;
        border: 1px solid #cfd5de;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        position: relative;
        cursor: pointer;
        font-weight: 800;
        font-size: 0.56rem;
        letter-spacing: 0;
        line-height: 1;
        color: #ffffff;
        box-shadow: inset 0 1px 4px rgba(0,0,0,0.12);
        overflow: hidden;
        transition: background 0.65s ease, border-color 0.65s ease, box-shadow 0.65s ease;
    }
    .status-toggle .toggle-off,
    .status-toggle .toggle-on {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        z-index: 2;
        pointer-events: none;
    }
    .status-toggle .toggle-on { left: 10px; transition: opacity 0.65s ease; }
    .status-toggle .toggle-off { right: 9px; transition: opacity 0.65s ease; }
    .status-toggle .knob {
        position: absolute;
        top: 2px;
        width: 24px;
        height: 24px;
        border-radius: 999px;
        background: linear-gradient(180deg, #d6dde6 0%, #c6ced9 100%);
        border: 1px solid #d0d7e0;
        box-shadow: 0 2px 6px rgba(0,0,0,0.16);
        transition: left 0.65s cubic-bezier(0.22, 0.61, 0.36, 1), box-shadow 0.65s ease, transform 0.65s ease;
        z-index: 1;
    }
    .status-toggle.is-on {
        background: linear-gradient(90deg, #2edd08 0%, #31e20a 100%);
        border-color: #b7d7b0;
    }
    .status-toggle.is-on .knob { left: 37px; }
    .status-toggle.is-on .toggle-off { opacity: 0; }
    .status-toggle.is-on .toggle-on { opacity: 1; }
    .status-toggle.is-off {
        background: linear-gradient(90deg, #b8bfc9 0%, #c9d0d9 100%);
        border-color: #cfd5de;
    }
    .status-toggle.is-off .knob { left: 2px; }
    .status-toggle.is-off .toggle-on { opacity: 0; }
    .status-toggle.is-off .toggle-off { opacity: 1; color: #ffffff; }
    @media (max-width: 1280px) {
        .table-compact th:nth-child(4), .table-compact td:nth-child(4) { width: 10%; }
        .table-compact th:nth-child(5), .table-compact td:nth-child(5) { width: 11%; }
        .table-compact th:nth-child(8), .table-compact td:nth-child(8) { width: 22%; }
        .btn-mini { padding: 0.18rem 0.3rem; font-size: 0.62rem; }
        .status-toggle { width: 60px; height: 26px; font-size: 0.52rem; }
        .status-toggle .knob { width: 22px; height: 22px; top: 1px; }
        .status-toggle.is-on .knob { left: 36px; }
        .status-toggle.is-off .knob { left: 2px; }
    }
    @media (max-width: 1100px) { .table-wrap { overflow-x: auto; } .table-compact { min-width: 920px; } }
</style>
<div class="card">
    <h3 style="margin:0 0 0.8rem 0;">İlan Listesi</h3>
    <form class="toolbar" method="get">
        <input class="input" type="text" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="İlan ara...">
        <select class="select" name="type"><option value="">Tüm Türler</option><option value="dog" <?php echo $type==='dog'?'selected':''; ?>>Köpek</option><option value="cat" <?php echo $type==='cat'?'selected':''; ?>>Kedi</option></select>
        <button class="btn" type="submit">Filtrele</button>
    </form>
    <div class="table-wrap">
    <table class="table-compact"><thead><tr><th>ID</th><th>Ad</th><th>Tür</th><th>Irk</th><th>Konum</th><th>Etiket</th><th>Durum</th><th>İşlem</th></tr></thead><tbody>
    <?php foreach ($filtered as $p): ?>
    <tr>
      <td><?php echo (int)($p['id'] ?? 0); ?></td>
      <td><a href="listing_detail.php?id=<?php echo (int)($p['id'] ?? 0); ?>"><?php echo htmlspecialchars($p['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></td>
      <td><span class="type-badge"><?php echo htmlspecialchars($p['type'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></td>
      <td><?php echo htmlspecialchars($p['breed'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
      <td><?php echo htmlspecialchars($p['location'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
      <td><?php echo htmlspecialchars($p['tag'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
      <td>
        <?php $st = $p['status'] ?? 'Onay Bekliyor'; $stClass = $st === 'Yayında' ? 'status-live' : ($st === 'Pasif' ? 'status-passive' : 'status-pending'); ?>
        <span class="status-badge <?php echo $stClass; ?>"><?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?></span>
      </td>
      <td class="action-cell">
        <?php if (($p['status'] ?? '') !== 'Onay Bekliyor'): ?>
        <a class="btn-mini btn-edit" href="listing_form.php?id=<?php echo (int)($p['id'] ?? 0); ?>">Düzenle</a>
        <form method="post"><?php echo petrova_csrf_input(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($p['id'] ?? 0); ?>"><button class="btn-mini btn-delete" type="submit">Sil</button></form>
        <?php endif; ?>
        <?php if (($p['status'] ?? '') === 'Yayında'): ?>
        <form class="status-toggle-form" method="post">
          <?php echo petrova_csrf_input(); ?>
          <input type="hidden" name="action" value="set_status">
          <input type="hidden" name="id" value="<?php echo (int)($p['id'] ?? 0); ?>">
          <input type="hidden" name="status" value="Pasif">
          <button class="status-toggle is-on" type="submit" title="Pasife al">
            <span class="toggle-off">OFF</span>
            <span class="toggle-on">ON</span>
            <span class="knob"></span>
          </button>
        </form>
        <?php elseif (($p['status'] ?? '') === 'Pasif'): ?>
        <form class="status-toggle-form" method="post">
          <?php echo petrova_csrf_input(); ?>
          <input type="hidden" name="action" value="set_status">
          <input type="hidden" name="id" value="<?php echo (int)($p['id'] ?? 0); ?>">
          <input type="hidden" name="status" value="Yayında">
          <button class="status-toggle is-off" type="submit" title="Yayına al">
            <span class="toggle-off">OFF</span>
            <span class="toggle-on">ON</span>
            <span class="knob"></span>
          </button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody></table>
    </div>
</div>
<script>
document.querySelectorAll('.status-toggle-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        const button = form.querySelector('.status-toggle');
        if (!button || form.dataset.submitting === '1') return;
        event.preventDefault();
        form.dataset.submitting = '1';
        button.classList.toggle('is-on');
        button.classList.toggle('is-off');
        setTimeout(function () {
            form.submit();
        }, 450);
    });
});
</script>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
