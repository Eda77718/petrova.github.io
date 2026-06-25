<?php
require_once __DIR__ . '/app/url.php';
header('Content-Type: application/xml; charset=UTF-8');
$paths = [
    'index.php',
    'listings.php',
    'breeds.php',
    'pages/care-guides.php',
    'pages/adoption-guide.php',
    'pages/veterinarians.php',
    'pages/about.php',
    'pages/contact.php',
    'pages/faq.php',
    'pages/privacy.php',
    'pages/terms.php',
];
echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($paths as $path): ?>
    <url><loc><?php echo htmlspecialchars(petrova_absolute_url($path), ENT_XML1, 'UTF-8'); ?></loc></url>
<?php endforeach; ?>
</urlset>
