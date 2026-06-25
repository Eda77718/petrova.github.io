<?php
require_once __DIR__ . '/require_admin.php';
include '../app/breeds_data.php';
include '../app/db_connect.php';
require_once __DIR__ . '/../app/admin_log.php';
$current_page = 'breeds.php';
$page_title = 'Irk Formu';
$data = $breeds_data;

function breeds_has_column(mysqli $conn, string $column): bool {
    $column = $conn->real_escape_string($column);
    $res = $conn->query("SHOW COLUMNS FROM breeds LIKE '{$column}'");
    return $res instanceof mysqli_result && $res->num_rows > 0;
}

function breeds_row_exists(mysqli $conn, string $type, string $name): bool {
    $stmt = $conn->prepare("SELECT id FROM breeds WHERE type=? AND name=? LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('ss', $type, $name);
    $stmt->execute();
    $res = $stmt->get_result();
    $exists = $res instanceof mysqli_result && $res->num_rows > 0;
    $stmt->close();
    return $exists;
}

function save_uploaded_png_form(array $fileInfo, ?string &$error = null): ?string {
    $error = null;
    if (
        !isset($fileInfo['tmp_name']) ||
        !is_uploaded_file($fileInfo['tmp_name']) ||
        (int)($fileInfo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
    ) {
        $error = 'Görsel dosyası alınamadı.';
        return null;
    }
    if ((int)($fileInfo['size'] ?? 0) > 5 * 1024 * 1024) {
        $error = 'Görsel boyutu 5 MB sınırını aşmamalıdır.';
        return null;
    }
    $imageInfo = @getimagesize((string)$fileInfo['tmp_name']);
    $mime = (string)($imageInfo['mime'] ?? '');
    $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowedMime[$mime])) {
        $error = 'Sadece JPG, PNG veya WebP görsel yüklenebilir.';
        return null;
    }

    $upload_dir = __DIR__ . '/../assets/img/breeds/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $name = 'breed-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.png';
    $path = $upload_dir . $name;

    // GD varsa: görseli yükle, 1200px'e kadar optimize et, PNG olarak kaydet.
    $hasGd =
        function_exists('imagecreatefromstring') &&
        function_exists('imagecreatetruecolor') &&
        function_exists('imagecopyresampled') &&
        function_exists('imagepng');

    if ($hasGd) {
        $raw = @file_get_contents($fileInfo['tmp_name']);
        if ($raw === false) { $error = 'Yüklenen dosya okunamadı.'; return null; }
        $src = @imagecreatefromstring($raw);
        if ($src === false) { $error = 'PNG görsel işlenemedi.'; return null; }

        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw < 1 || $sh < 1) { imagedestroy($src); $error = 'Görsel boyutu geçersiz.'; return null; }

        $r = min(1200 / $sw, 1200 / $sh, 1);
        $dw = (int)round($sw * $r);
        $dh = (int)round($sh * $r);
        $dst = imagecreatetruecolor($dw, $dh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $tr = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $dw, $dh, $tr);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dw, $dh, $sw, $sh);
        $ok = imagepng($dst, $path, 7);
        imagedestroy($src);
        imagedestroy($dst);
        if (!$ok) { $error = 'PNG dosyası kaydedilemedi.'; return null; }
        return petrova_asset('img/breeds/' . $name);
    }

    // GD yoksa doğrulanmış görseli güvenli random adla sakla.
    $name = 'breed-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $allowedMime[$mime];
    $path = $upload_dir . $name;
    if (!@move_uploaded_file($fileInfo['tmp_name'], $path)) { $error = 'Görsel hedef klasöre taşınamadı.'; return null; }
    return petrova_asset('img/breeds/' . $name);
}

$tab = (isset($_GET['tab']) && $_GET['tab'] === 'cat') ? 'cat' : 'dog';
$group = $tab === 'dog' ? 'Tüm Köpek Irkları' : 'Tüm Kedi Irkları';
$list = $data[$tab][$group] ?? [];
$edit = isset($_GET['edit']) ? (int)$_GET['edit'] : -1;
$editing = ($edit >= 0 && isset($list[$edit])) ? $list[$edit] : null;
$editName = trim((string)($_GET['name'] ?? ''));
if ($editing === null && $editName !== '') {
    foreach ($list as $candidate) {
        if ((string)($candidate['name'] ?? '') === $editName) {
            $editing = $candidate;
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $type = (($_POST['type'] ?? 'dog') === 'cat') ? 'cat' : 'dog';
    $group2 = $type === 'dog' ? 'Tüm Köpek Irkları' : 'Tüm Kedi Irkları';
    $action = $_POST['action'] ?? 'create';
    if (!isset($data[$type][$group2]) || !is_array($data[$type][$group2])) $data[$type][$group2] = [];
    $uploadError = null;
    $fileErr = (int)($_FILES['img_file']['error'] ?? UPLOAD_ERR_NO_FILE);
    $uploadAttempted = $fileErr !== UPLOAD_ERR_NO_FILE;
    if ($uploadAttempted && $fileErr !== UPLOAD_ERR_OK) {
        if ($fileErr === UPLOAD_ERR_INI_SIZE || $fileErr === UPLOAD_ERR_FORM_SIZE) {
            $uploadError = 'Dosya boyutu sunucu limitini aşıyor. Lütfen daha küçük PNG yükleyin.';
        } else {
            $uploadError = 'Görsel yükleme hatası (kod: ' . $fileErr . ').';
        }
        $_SESSION['breed_notice'] = $uploadError;
        header('Location: breed_form.php?tab=' . $type . (($action === 'update') ? ('&edit=' . (int)($_POST['idx'] ?? -1)) : ''));
        exit;
    }

    $hasNewUpload = $uploadAttempted && is_uploaded_file((string)($_FILES['img_file']['tmp_name'] ?? ''));
    $uploadedImg = $hasNewUpload ? save_uploaded_png_form($_FILES['img_file'] ?? [], $uploadError) : null;
    if ($uploadAttempted && $uploadedImg === null) {
        $_SESSION['breed_notice'] = $uploadError ?: 'Görsel yüklenemedi.';
        header('Location: breed_form.php?tab=' . $type . (($action === 'update') ? ('&edit=' . (int)($_POST['idx'] ?? -1)) : ''));
        exit;
    }
    $img = $uploadedImg ?? petrova_asset('img/no-image.png');
    $legacySchema = false;
    if (isset($conn) && $conn instanceof mysqli) {
        $legacySchema = breeds_has_column($conn, 'img');
    }
    if ($action === 'create') {
        if (isset($conn) && $conn instanceof mysqli) {
            $name = trim((string)$_POST['name']);
            $desc = trim((string)$_POST['desc']);
            $s1 = (int)$_POST['stat_zeka']; $s2 = (int)$_POST['stat_enerji']; $s3 = (int)$_POST['stat_bakim']; $s4 = (int)$_POST['stat_uyum'];
            if ($legacySchema) {
                $stmt = $conn->prepare("INSERT INTO breeds (type,name,img,description,stat_zeka,stat_enerji,stat_bakim,stat_uyum) VALUES (?,?,?,?,?,?,?,?)");
                if ($stmt) { $stmt->bind_param('ssssiiii', $type, $name, $img, $desc, $s1, $s2, $s3, $s4); $stmt->execute(); $stmt->close(); }
            } else {
                $secondLabel = $type === 'dog' ? 'Enerji' : 'Oyun';
                $statsJson = json_encode(['Zeka' => $s1, $secondLabel => $s2, 'Bakım' => $s3, 'Uyum' => $s4], JSON_UNESCAPED_UNICODE);
                $stmt = $conn->prepare("INSERT INTO breeds (type,name,description,image,stats) VALUES (?,?,?,?,?)");
                if ($stmt) { $stmt->bind_param('sssss', $type, $name, $desc, $img, $statsJson); $stmt->execute(); $stmt->close(); }
            }
        }
        $_SESSION['breed_notice'] = 'Irk eklenmiştir.';
        petrova_admin_log('breed_created', 'breed', null, $type . ':' . trim((string)($_POST['name'] ?? '')));
    } else {
        $idx = (int)($_POST['idx'] ?? -1);
        $postedOldName = trim((string)($_POST['old_name'] ?? ''));
        $sourceItem = null;
        if ($postedOldName !== '') {
            foreach (($data[$type][$group2] ?? []) as $cand) {
                if ((string)($cand['name'] ?? '') === $postedOldName) {
                    $sourceItem = $cand;
                    break;
                }
            }
        }
        if ($sourceItem === null && isset($data[$type][$group2][$idx])) {
            $sourceItem = $data[$type][$group2][$idx];
        }

        if ($sourceItem !== null) {
            $old = $sourceItem['img'] ?? petrova_asset('img/no-image.png');
            if (!$hasNewUpload) $img = $old;
            if (isset($conn) && $conn instanceof mysqli) {
                $oldName = $postedOldName !== '' ? $postedOldName : (string)($sourceItem['name'] ?? '');
                $name = trim((string)$_POST['name']);
                $desc = trim((string)$_POST['desc']);
                $s1 = (int)$_POST['stat_zeka']; $s2 = (int)$_POST['stat_enerji']; $s3 = (int)$_POST['stat_bakim']; $s4 = (int)$_POST['stat_uyum'];
                if ($legacySchema) {
                    $existsBefore = breeds_row_exists($conn, $type, $oldName);
                    $stmt = $conn->prepare("UPDATE breeds SET name=?, img=?, description=?, stat_zeka=?, stat_enerji=?, stat_bakim=?, stat_uyum=? WHERE type=? AND name=?");
                    if ($stmt) {
                        $stmt->bind_param('sssiiiiss', $name, $img, $desc, $s1, $s2, $s3, $s4, $type, $oldName);
                        $stmt->execute();
                        $stmt->close();
                        // Row doesn't exist in DB yet (came from static list) -> insert it.
                        if (!$existsBefore) {
                            $ins = $conn->prepare("INSERT INTO breeds (type,name,img,description,stat_zeka,stat_enerji,stat_bakim,stat_uyum) VALUES (?,?,?,?,?,?,?,?)");
                            if ($ins) {
                                $ins->bind_param('ssssiiii', $type, $name, $img, $desc, $s1, $s2, $s3, $s4);
                                $ins->execute();
                                $ins->close();
                            }
                        }
                    }
                } else {
                    $existsBefore = breeds_row_exists($conn, $type, $oldName);
                    $secondLabel = $type === 'dog' ? 'Enerji' : 'Oyun';
                    $statsJson = json_encode(['Zeka' => $s1, $secondLabel => $s2, 'Bakım' => $s3, 'Uyum' => $s4], JSON_UNESCAPED_UNICODE);
                    $stmt = $conn->prepare("UPDATE breeds SET name=?, image=?, description=?, stats=? WHERE type=? AND name=?");
                    if ($stmt) {
                        $stmt->bind_param('ssssss', $name, $img, $desc, $statsJson, $type, $oldName);
                        $stmt->execute();
                        $stmt->close();
                        // Row doesn't exist in DB yet (came from static list) -> insert it.
                        if (!$existsBefore) {
                            $ins = $conn->prepare("INSERT INTO breeds (type,name,description,image,stats) VALUES (?,?,?,?,?)");
                            if ($ins) {
                                $ins->bind_param('sssss', $type, $name, $desc, $img, $statsJson);
                                $ins->execute();
                                $ins->close();
                            }
                        }
                    }
                }
                // Keep duplicate rows in sync for same breed/type so wrong old image cannot override.
                if (!$legacySchema) {
                    $sync = $conn->prepare("UPDATE breeds SET image=? WHERE type=? AND name=?");
                    if ($sync) {
                        $sync->bind_param('sss', $img, $type, $name);
                        $sync->execute();
                        $sync->close();
                    }
                }
            }
            $_SESSION['breed_notice'] = 'Irk güncellenmiştir.';
            petrova_admin_log('breed_updated', 'breed', null, $type . ':' . (string)($_POST['name'] ?? ''));
        }
    }
    header('Location: breeds.php?tab=' . $type); exit;
}

include __DIR__ . '/partials/layout_start.php';
$s = $editing['stats'] ?? []; $k2 = $tab === 'cat' ? 'Oyun' : 'Enerji';
$notice = $_SESSION['breed_notice'] ?? '';
unset($_SESSION['breed_notice']);
?>
<?php if ($notice !== ''): ?>
<div class="card" style="margin-bottom:1rem;color:#9f3a38;background:#fff1f0;border-color:#ffd1cf;"><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<div class="card">
    <h3 style="margin-bottom:0.8rem;"><?php echo $editing ? 'Irk Düzenle' : 'Yeni Irk Ekle'; ?></h3>
    <form method="post" enctype="multipart/form-data">
        <?php echo petrova_csrf_input(); ?>
        <input type="hidden" name="action" value="<?php echo $editing ? 'update' : 'create'; ?>">
        <input type="hidden" name="type" value="<?php echo $tab; ?>">
        <?php if ($editing): ?><input type="hidden" name="idx" value="<?php echo $edit; ?>"><?php endif; ?>
        <?php if ($editing): ?><input type="hidden" name="old_name" value="<?php echo htmlspecialchars((string)($editing['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
        <div class="toolbar">
            <input class="input" name="name" placeholder="Irk adı" value="<?php echo htmlspecialchars($editing['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            <input class="input" type="file" name="img_file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" <?php echo $editing ? '' : 'required'; ?>>
        </div>
        <div style="margin-bottom:0.7rem;"><textarea class="input" name="desc" placeholder="Açıklama" rows="5" style="width:100%; resize:vertical;" required><?php echo htmlspecialchars($editing['desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
        <div class="card" style="margin:0 0 0.9rem 0;">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.8rem;">
                <label>Zeka: <strong id="val-zeka"><?php echo (int)($s['Zeka'] ?? 3); ?></strong>
                    <input type="range" min="1" max="5" step="1" name="stat_zeka" value="<?php echo (int)($s['Zeka'] ?? 3); ?>" data-target="val-zeka" style="width:100%;">
                </label>
                <label><?php echo $k2; ?>: <strong id="val-enerji"><?php echo (int)($s[$k2] ?? 3); ?></strong>
                    <input type="range" min="1" max="5" step="1" name="stat_enerji" value="<?php echo (int)($s[$k2] ?? 3); ?>" data-target="val-enerji" style="width:100%;">
                </label>
                <label>Bakım: <strong id="val-bakim"><?php echo (int)($s['Bakım'] ?? 3); ?></strong>
                    <input type="range" min="1" max="5" step="1" name="stat_bakim" value="<?php echo (int)($s['Bakım'] ?? 3); ?>" data-target="val-bakim" style="width:100%;">
                </label>
                <label>Uyum: <strong id="val-uyum"><?php echo (int)($s['Uyum'] ?? 3); ?></strong>
                    <input type="range" min="1" max="5" step="1" name="stat_uyum" value="<?php echo (int)($s['Uyum'] ?? 3); ?>" data-target="val-uyum" style="width:100%;">
                </label>
            </div>
        </div>
        <div class="toolbar">
            <button class="btn" type="submit"><?php echo $editing ? 'Güncelle' : 'Ekle'; ?></button>
        </div>
    </form>
    <div style="margin-top:1rem;"><a class="btn" href="breeds.php?tab=<?php echo $tab; ?>" style="text-decoration:none;background:#7f8c8d;">Listeye Dön</a></div>
</div>
<script>
document.querySelectorAll('input[type="range"][data-target]').forEach((el) => {
  el.addEventListener('input', () => {
    const out = document.getElementById(el.dataset.target);
    if (out) out.textContent = el.value;
  });
});
</script>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
