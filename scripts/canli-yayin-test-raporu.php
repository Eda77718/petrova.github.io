<?php
// CLI: php scripts/canli-yayin-test-raporu.php

$root = dirname(__DIR__);
$reportDir = $root . '/storage/reports';
if (!is_dir($reportDir)) {
    mkdir($reportDir, 0775, true);
}

$lines = ['Petrova canlı yayın test raporu ' . date('d.m.Y H:i:s'), ''];

function petrova_test_line(array &$lines, string $name, bool $ok, string $detail = ''): void
{
    $status = $ok ? 'GEÇTİ' : 'KALDI';
    $lines[] = '- ' . $name . ': ' . $status . ($detail !== '' ? ' — ' . $detail : '');
}

function petrova_run_php_lint(array &$lines, string $root): void
{
    $errors = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file instanceof SplFileInfo || !$file->isFile() || strtolower($file->getExtension()) !== 'php') {
            continue;
        }
        $path = $file->getPathname();
        if (str_contains($path, DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR)) {
            continue;
        }
        exec('php -l ' . escapeshellarg($path) . ' 2>&1', $output, $code);
        if ($code !== 0) {
            $errors[] = str_replace($root . DIRECTORY_SEPARATOR, '', $path) . ' => ' . implode(' ', $output);
        }
        $output = [];
    }
    petrova_test_line($lines, 'PHP sözdizimi', $errors === [], $errors === [] ? 'Tüm PHP dosyaları temiz' : implode(' | ', array_slice($errors, 0, 3)));
}

function petrova_run_script(array &$lines, string $label, string $command): void
{
    exec($command . ' 2>&1', $output, $code);
    petrova_test_line($lines, $label, $code === 0, trim(implode(' ', $output)));
}

petrova_run_php_lint($lines, $root);

$missingReport = $root . '/storage/reports/missing-images.txt';
petrova_run_script($lines, 'Eksik görsel taraması', 'php ' . escapeshellarg($root . '/scripts/report-missing-images.php'));
$missingCount = null;
if (is_file($missingReport)) {
    $content = file_get_contents($missingReport);
    if (preg_match('/Count:\s*(\d+)/', (string)$content, $match)) {
        $missingCount = (int)$match[1];
    }
}
petrova_test_line(
    $lines,
    'Eksik görsel sonucu',
    $missingCount === 0,
    $missingCount === null ? 'Rapor okunamadı' : $missingCount . ' eksik referans'
);

require_once $root . '/app/security.php';
petrova_test_line(
    $lines,
    'Admin kurulum kilidi',
    petrova_setup_is_locked() || !petrova_has_manager_admin(),
    petrova_setup_is_locked() ? 'Kurulum kilitli, setup login\'e yönlendirir' : 'Henüz yönetici yok; ilk kurulum açık'
);

$mysqlOk = false;
try {
    require_once $root . '/app/store.php';
    $mysqlOk = (bool)petrova_storage_uses_mysql();
} catch (Throwable $e) {
    $mysqlOk = false;
}
petrova_test_line($lines, 'MySQL bağlantısı', $mysqlOk, $mysqlOk ? 'Aktif' : 'Yok veya bağlantı hatası');

if ($mysqlOk) {
    $db = petrova_db();
    $legacyReports = 0;
    $listingReports = 0;
    $result = $db->query("SHOW TABLES LIKE 'reports'");
    if ($result && $result->num_rows > 0) {
        $legacyReports = (int)($db->query('SELECT COUNT(*) AS total FROM reports')->fetch_assoc()['total'] ?? 0);
    }
    $listingReports = (int)($db->query('SELECT COUNT(*) AS total FROM listing_reports')->fetch_assoc()['total'] ?? 0);
    petrova_test_line(
        $lines,
        'Şikayet tablosu (listing_reports)',
        true,
        'listing_reports=' . $listingReports . ($legacyReports > 0 ? ', eski reports=' . $legacyReports . ' (migrate_latest çalıştırın)' : ', eski reports yok')
    );
}

$lines[] = '';
$lines[] = 'CLI duman testleri:';
petrova_run_script($lines, 'SMTP / mailer doğrulama', 'php ' . escapeshellarg($root . '/scripts/smoke-mailer-validation.php'));
if ($mysqlOk) {
    petrova_run_script($lines, 'Mesajlaşma / başvuru / şikayet', 'php ' . escapeshellarg($root . '/scripts/smoke-engagement.php'));
    petrova_run_script($lines, 'Veteriner yorum', 'php ' . escapeshellarg($root . '/scripts/smoke-vet-reviews.php'));
    petrova_run_script($lines, 'Ayarlar gizli anahtar koruma', 'php ' . escapeshellarg($root . '/scripts/smoke-settings-secrets.php'));
} else {
    petrova_test_line($lines, 'Mesajlaşma / başvuru / şikayet', false, 'MySQL gerekli');
    petrova_test_line($lines, 'Veteriner yorum', false, 'MySQL gerekli');
    petrova_test_line($lines, 'Ayarlar gizli anahtar koruma', false, 'MySQL gerekli');
}

$lines[] = '';
$lines[] = 'Tarayıcıda elle doğrulanacaklar:';
$lines[] = '- Admin girişi (admin/login.php)';
$lines[] = '- Kullanıcı giriş / kayıt';
$lines[] = '- İlan verme ve admin onayı';
$lines[] = '- SMTP gönderimi (gerçek posta kutusu)';
$lines[] = '- Google ile giriş (OAuth ayarları doluysa)';

$largeImages = [];
$extensions = ['jpg', 'jpeg', 'png', 'webp'];
$assetRoot = $root . '/assets';
if (is_dir($assetRoot)) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($assetRoot, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file instanceof SplFileInfo || !$file->isFile()) continue;
        if (!in_array(strtolower($file->getExtension()), $extensions, true)) continue;
        if ($file->getSize() > 1024 * 1024) {
            $largeImages[] = str_replace($root . DIRECTORY_SEPARATOR, '', $file->getPathname()) . ' (' . round($file->getSize() / 1048576, 2) . ' MB)';
        }
    }
}
$lines[] = '';
$lines[] = '1 MB üzeri görseller: ' . ($largeImages === [] ? 'Yok' : count($largeImages));
foreach (array_slice($largeImages, 0, 15) as $row) {
    $lines[] = '  * ' . $row;
}
if (count($largeImages) > 15) {
    $lines[] = '  * ... ve ' . (count($largeImages) - 15) . ' dosya daha';
}
if ($largeImages !== []) {
    $lines[] = '  Öneri: npm run build:buyuk-webp';
}

$output = implode(PHP_EOL, $lines) . PHP_EOL;
file_put_contents($reportDir . '/canli-yayin-test-raporu.txt', $output, LOCK_EX);
echo $output;
