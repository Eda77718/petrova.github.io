<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/engagement_store.php';
require_once __DIR__ . '/../app/time_helper.php';
petrova_start_session();
if (empty($_SESSION['user_logged_in'])) {
    header('Location: ' . petrova_url('pages/login.php?redirect=' . rawurlencode(petrova_url('pages/notifications.php'))));
    exit;
}

$email = (string)($_SESSION['user_email'] ?? '');
$notes = petrova_user_notifications($email, 50);
$unreadBeforeOpen = petrova_unread_notification_count($email);
petrova_mark_notifications_read($email);

function petrova_notification_meta(string $type): array
{
    return match ($type) {
        'adoption_request' => ['label' => 'Başvuru', 'icon' => 'fa-paw', 'tone' => 'request'],
        'adoption_status' => ['label' => 'Başvuru Durumu', 'icon' => 'fa-clipboard-check', 'tone' => 'status'],
        'message' => ['label' => 'Mesaj', 'icon' => 'fa-comments', 'tone' => 'message'],
        'admin' => ['label' => 'Sistem', 'icon' => 'fa-bullhorn', 'tone' => 'admin'],
        default => ['label' => 'Bildirim', 'icon' => 'fa-bell', 'tone' => 'default'],
    };
}

include __DIR__ . '/../layouts/header.php';
?>
<style>
    .notifications-page {
        max-width: 860px;
        margin: 3.5rem auto 4rem;
        padding: 0 5%;
    }

    .notifications-card {
        background: #fff;
        border: 1px solid #e7edf2;
        border-radius: 28px;
        box-shadow: var(--shadow-md);
        overflow: hidden;
    }

    .notifications-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.6rem 1.8rem;
        border-bottom: 1px solid #edf2f7;
        background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
    }

    .notifications-head h1 {
        margin: 0;
        font-size: 1.8rem;
        font-weight: 800;
        color: var(--dark);
    }

    .notifications-head p {
        margin: 0.35rem 0 0;
        color: var(--gray);
        font-size: 0.95rem;
    }

    .notifications-back {
        text-decoration: none;
        color: var(--gray);
        font-weight: 700;
        font-size: 0.9rem;
        white-space: nowrap;
    }

    .notifications-back:hover {
        color: var(--primary);
    }

    .notifications-empty {
        padding: 2.5rem 1.8rem;
        text-align: center;
        color: var(--gray);
    }

    .notifications-empty i {
        font-size: 2.4rem;
        color: #cbd5e1;
        margin-bottom: 0.8rem;
    }

    .notification-item {
        display: grid;
        grid-template-columns: auto 1fr auto;
        gap: 1rem;
        align-items: start;
        padding: 1.2rem 1.8rem;
        border-bottom: 1px solid #edf2f7;
    }

    .notification-item:last-child {
        border-bottom: none;
    }

    .notification-item.unread {
        background: #f0fdf4;
    }

    .notification-icon {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .notification-icon.request { background: #fff4e6; color: #e67e22; }
    .notification-icon.status { background: #eef6ff; color: #3498db; }
    .notification-icon.message { background: #effbf4; color: #27ae60; }
    .notification-icon.admin { background: #f5f3ff; color: #7c3aed; }
    .notification-icon.default { background: #f1f5f9; color: #64748b; }

    .notification-content strong {
        display: block;
        font-size: 1rem;
        color: var(--dark);
        margin-bottom: 0.25rem;
    }

    .notification-content p {
        margin: 0;
        color: #475569;
        line-height: 1.55;
    }

    .notification-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.55rem;
        align-items: center;
        margin-top: 0.55rem;
        font-size: 0.82rem;
        color: var(--gray);
        font-weight: 600;
    }

    .notification-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.2rem 0.55rem;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
    }

    .notification-action {
        text-decoration: none;
        font-weight: 800;
        font-size: 0.88rem;
        color: var(--primary);
        white-space: nowrap;
        padding-top: 0.15rem;
    }

    .notification-action:hover {
        text-decoration: underline;
    }

    @media (max-width: 720px) {
        .notifications-head {
            flex-direction: column;
            align-items: flex-start;
        }

        .notification-item {
            grid-template-columns: auto 1fr;
        }

        .notification-action {
            grid-column: 2;
            padding-top: 0;
        }
    }
</style>

<main class="notifications-page">
    <section class="notifications-card">
        <div class="notifications-head">
            <div>
                <h1>Bildirimler</h1>
                <p>
                    <?php if ($unreadBeforeOpen > 0): ?>
                        <?php echo (int)$unreadBeforeOpen; ?> okunmamış bildirim işaretlendi.
                    <?php elseif ($notes): ?>
                        Tüm bildirimleriniz güncel.
                    <?php else: ?>
                        Hesabınıza gelen bildirimler burada listelenir.
                    <?php endif; ?>
                </p>
            </div>
            <a class="notifications-back" href="<?php echo htmlspecialchars(petrova_url('index.php?view=dashboard'), ENT_QUOTES, 'UTF-8'); ?>">
                <i class="fas fa-arrow-left"></i> Panele Dön
            </a>
        </div>

        <?php if (!$notes): ?>
            <div class="notifications-empty">
                <div><i class="fas fa-bell-slash"></i></div>
                <p>Henüz bildirim yok. Sahiplendirme başvuruları ve mesajlar geldiğinde burada görünecek.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notes as $note): ?>
                <?php
                $meta = petrova_notification_meta((string)($note['type'] ?? ''));
                $isUnread = empty($note['is_read']);
                $url = trim((string)($note['url'] ?? ''));
                ?>
                <article class="notification-item<?php echo $isUnread ? ' unread' : ''; ?>">
                    <div class="notification-icon <?php echo htmlspecialchars($meta['tone'], ENT_QUOTES, 'UTF-8'); ?>">
                        <i class="fas <?php echo htmlspecialchars($meta['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                    </div>
                    <div class="notification-content">
                        <strong><?php echo htmlspecialchars((string)($note['title'] ?? 'Bildirim'), ENT_QUOTES, 'UTF-8'); ?></strong>
                        <?php if (trim((string)($note['body'] ?? '')) !== ''): ?>
                            <p><?php echo htmlspecialchars((string)$note['body'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>
                        <div class="notification-meta">
                            <span class="notification-tag">
                                <i class="fas <?php echo htmlspecialchars($meta['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                <?php echo htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                            <span><?php echo htmlspecialchars(petrova_time_ago((string)($note['created_at'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </div>
                    <?php if ($url !== ''): ?>
                        <a class="notification-action" href="<?php echo htmlspecialchars(petrova_url($url), ENT_QUOTES, 'UTF-8'); ?>">Görüntüle</a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
