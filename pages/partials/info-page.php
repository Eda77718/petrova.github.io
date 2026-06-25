<?php
$page_meta_title = ($infoTitle ?? 'Bilgilendirme') . ' | Petrova';
$page_meta_description = $infoIntro ?? 'Petrova bilgilendirme sayfası.';
include __DIR__ . '/../../layouts/header.php';
$infoKicker = $infoKicker ?? 'Petrova';
$infoTitle = $infoTitle ?? 'Bilgilendirme';
$infoIntro = $infoIntro ?? '';
$infoSections = is_array($infoSections ?? null) ? $infoSections : [];
$infoAside = is_array($infoAside ?? null) ? $infoAside : [];
?>
<main class="info-page">
    <section class="info-hero">
        <p class="info-kicker"><?php echo htmlspecialchars($infoKicker, ENT_QUOTES, 'UTF-8'); ?></p>
        <h1><?php echo htmlspecialchars($infoTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p><?php echo htmlspecialchars($infoIntro, ENT_QUOTES, 'UTF-8'); ?></p>
    </section>

    <section class="info-layout">
        <div class="info-body">
            <?php foreach ($infoSections as $section): ?>
                <article class="info-block">
                    <h2><?php echo htmlspecialchars((string)($section['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h2>
                    <?php foreach (($section['paragraphs'] ?? []) as $paragraph): ?>
                        <p><?php echo htmlspecialchars((string)$paragraph, ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endforeach; ?>
                    <?php if (!empty($section['items'])): ?>
                        <ul>
                            <?php foreach ($section['items'] as $item): ?>
                                <li><?php echo htmlspecialchars((string)$item, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($infoAside): ?>
            <aside class="info-aside">
                <?php foreach ($infoAside as $item): ?>
                    <div class="info-note">
                        <strong><?php echo htmlspecialchars((string)($item['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>
                        <p><?php echo htmlspecialchars((string)($item['text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                <?php endforeach; ?>
            </aside>
        <?php endif; ?>
    </section>
</main>
<?php include __DIR__ . '/../../layouts/footer.php'; ?>
