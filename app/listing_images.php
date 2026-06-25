<?php

/** İlan kartı ve detay sayfası için standart görsel oranı (4:3). */
function petrova_listing_image_spec(): array
{
    return ['width' => 1200, 'height' => 900];
}

function petrova_listing_image_paths(array $listing): array
{
    $paths = [];
    foreach (($listing['images'] ?? []) as $path) {
        $path = trim((string)$path);
        if ($path !== '') $paths[$path] = $path;
    }

    $primary = trim((string)($listing['image'] ?? ''));
    if ($primary !== '') $paths = [$primary => $primary] + $paths;

    return array_values($paths);
}

function petrova_listing_image_exists(string $path): bool
{
    if ($path === '' || preg_match('/^https?:\/\//i', $path)) return true;
    if (str_starts_with($path, '/')) return true;
    return file_exists(dirname(__DIR__) . '/' . ltrim($path, '/'));
}

function petrova_image_webp_asset(string $img): string
{
    if (!preg_match('/\.(png|jpe?g)$/i', $img)) {
        return $img;
    }

    $webp = preg_replace('/\.(png|jpe?g)$/i', '.webp', $img);
    $relative = ltrim(parse_url($webp, PHP_URL_PATH) ?? $webp, '/');
    $base = trim((string)(defined('PETROVA_BASE_URL') ? PETROVA_BASE_URL : ''), '/');
    if ($base !== '' && str_starts_with($relative, $base . '/')) {
        $relative = substr($relative, strlen($base) + 1);
    }

    return file_exists(dirname(__DIR__) . '/' . $relative) ? $webp : $img;
}

function petrova_load_listing_image_resource(string $path, string $mime)
{
    return match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($path),
        'image/png' => @imagecreatefrompng($path),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        default => false,
    };
}

function petrova_fix_listing_image_orientation($image, string $path, string $mime)
{
    if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) {
        return $image;
    }

    $exif = @exif_read_data($path);
    if (!$exif || empty($exif['Orientation'])) {
        return $image;
    }

    return match ((int)$exif['Orientation']) {
        3 => imagerotate($image, 180, 0),
        6 => imagerotate($image, -90, 0),
        8 => imagerotate($image, 90, 0),
        default => $image,
    };
}

function petrova_save_listing_image_resource($image, string $absolutePath, string $extension): bool
{
    return match ($extension) {
        'jpg', 'jpeg' => imagejpeg($image, $absolutePath, 85),
        'png' => imagepng($image, $absolutePath, 8),
        'webp' => function_exists('imagewebp') ? imagewebp($image, $absolutePath, 82) : false,
        default => false,
    };
}

function petrova_create_listing_webp_variant(string $absolutePath): void
{
    if (!preg_match('/\.(png|jpe?g)$/i', $absolutePath) || !function_exists('imagewebp')) {
        return;
    }

    $webpPath = preg_replace('/\.(png|jpe?g)$/i', '.webp', $absolutePath);
    $info = @getimagesize($absolutePath);
    if (!$info) {
        return;
    }

    $src = petrova_load_listing_image_resource($absolutePath, (string)($info['mime'] ?? ''));
    if (!$src) {
        return;
    }

    imagewebp($src, $webpPath, 82);
    imagedestroy($src);
}

function petrova_normalize_listing_image_gd(string $absolutePath): bool
{
    if (!extension_loaded('gd')) {
        return false;
    }

    $info = @getimagesize($absolutePath);
    if (!$info) {
        return false;
    }

    $mime = (string)($info['mime'] ?? '');
    $spec = petrova_listing_image_spec();
    $targetW = (int)$spec['width'];
    $targetH = (int)$spec['height'];
    $targetRatio = $targetW / $targetH;

    $src = petrova_load_listing_image_resource($absolutePath, $mime);
    if (!$src) {
        return false;
    }

    $src = petrova_fix_listing_image_orientation($src, $absolutePath, $mime);
    $srcW = imagesx($src);
    $srcH = imagesy($src);
    $srcRatio = $srcW / max(1, $srcH);

    if ($srcRatio > $targetRatio) {
        $cropH = $srcH;
        $cropW = (int)round($srcH * $targetRatio);
        $cropX = (int)round(($srcW - $cropW) / 2);
        $cropY = 0;
    } else {
        $cropW = $srcW;
        $cropH = (int)round($srcW / $targetRatio);
        $cropX = 0;
        $cropY = (int)round(($srcH - $cropH) / 2);
    }

    $dst = imagecreatetruecolor($targetW, $targetH);
    if (!$dst) {
        imagedestroy($src);
        return false;
    }

    if ($mime === 'image/png') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
    }

    imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, $targetW, $targetH, $cropW, $cropH);
    imagedestroy($src);

    $extension = strtolower((string)pathinfo($absolutePath, PATHINFO_EXTENSION));
    $ok = petrova_save_listing_image_resource($dst, $absolutePath, $extension);
    imagedestroy($dst);

    if ($ok) {
        petrova_create_listing_webp_variant($absolutePath);
    }

    return $ok;
}

function petrova_normalize_listing_image_node(string $absolutePath): bool
{
    $root = dirname(__DIR__);
    $script = $root . '/scripts/process-listing-image.mjs';
    if (!is_file($script)) {
        return false;
    }

    $node = getenv('PETROVA_NODE_BIN') ?: 'node';
    $cmd = escapeshellarg($node) . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($absolutePath);
    $output = [];
    $exitCode = 1;
    @exec($cmd . ' 2>&1', $output, $exitCode);

    return $exitCode === 0 && is_file($absolutePath);
}

function petrova_normalize_listing_image(string $absolutePath): bool
{
    if (petrova_normalize_listing_image_gd($absolutePath)) {
        return true;
    }

    return petrova_normalize_listing_image_node($absolutePath);
}

function petrova_save_listing_uploads(array $files, array &$errors, int $maxImages = 5): array
{
    $saved = [];
    $names = is_array($files['name'] ?? null) ? $files['name'] : [];
    $tmpNames = is_array($files['tmp_name'] ?? null) ? $files['tmp_name'] : [];
    $uploadErrors = is_array($files['error'] ?? null) ? $files['error'] : [];
    $sizes = is_array($files['size'] ?? null) ? $files['size'] : [];
    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $dir = dirname(__DIR__) . '/assets/img/listings';
    if (!is_dir($dir)) mkdir($dir, 0777, true);

    foreach ($names as $idx => $originalName) {
        $error = (int)($uploadErrors[$idx] ?? UPLOAD_ERR_NO_FILE);
        $tmp = (string)($tmpNames[$idx] ?? '');
        if ($error === UPLOAD_ERR_NO_FILE || trim((string)$originalName) === '') {
            continue;
        }
        if (count($saved) >= $maxImages) {
            $errors[] = 'Bir ilanda en fazla ' . $maxImages . ' fotoğraf yüklenebilir.';
            break;
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
            $errors[] = 'Fotoğraflardan biri yüklenemedi.';
            continue;
        }
        if ((int)($sizes[$idx] ?? 0) > 5 * 1024 * 1024) {
            $errors[] = 'Fotoğraflar 5 MB boyutunu aşmamalıdır.';
            continue;
        }

        $imageInfo = @getimagesize($tmp);
        $mime = (string)($imageInfo['mime'] ?? '');
        if (!isset($allowedMime[$mime])) {
            $errors[] = 'Sadece JPG, PNG veya WebP fotoğraf yüklenebilir.';
            continue;
        }

        $name = 'listing-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $allowedMime[$mime];
        $absolutePath = $dir . '/' . $name;
        if (!move_uploaded_file($tmp, $absolutePath)) {
            $errors[] = 'Fotoğraf hedef klasöre kaydedilemedi.';
            continue;
        }

        if (!petrova_normalize_listing_image($absolutePath)) {
            @unlink($absolutePath);
            $errors[] = 'Fotoğraf işlenemedi. Lütfen farklı bir görsel deneyin.';
            continue;
        }

        $saved[] = 'assets/img/listings/' . $name;
    }

    return $saved;
}
