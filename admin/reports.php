<?php
require_once __DIR__ . '/require_admin.php';
require_once __DIR__ . '/../app/listing_reports.php';

$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'İlan Bildirimleri';
$reports = petrova_get_listing_reports();
include __DIR__ . '/partials/layout_start.php';
?>
<div class="card">
    <h3 style="margin-bottom:0.9rem;">İlan Bildirimleri</h3>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>İlan</th><th>Kullanıcı</th><th>Neden</th><th>Açıklama</th><th>Durum</th><th>Tarih</th></tr></thead>
            <tbody>
            <?php if (!$reports): ?>
                <tr><td colspan="7">Henüz bildirim yok.</td></tr>
            <?php endif; ?>
            <?php foreach ($reports as $report): ?>
                <tr>
                    <td><?php echo (int)($report['id'] ?? 0); ?></td>
                    <td><a href="listing_detail.php?id=<?php echo (int)($report['listing_id'] ?? 0); ?>"><?php echo htmlspecialchars((string)($report['listing_title'] ?? ('#' . (int)($report['listing_id'] ?? 0))), ENT_QUOTES, 'UTF-8'); ?></a></td>
                    <td><?php echo htmlspecialchars(trim((string)($report['reporter_name'] ?? '') . ' ' . (string)($report['reporter_email'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string)($report['reason'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string)($report['details'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string)($report['status'] ?? 'Yeni'), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo !empty($report['created_at']) ? htmlspecialchars(date('d.m.Y H:i', strtotime((string)$report['created_at'])), ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
