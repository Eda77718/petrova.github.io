<?php
require_once __DIR__ . '/../app/security.php';
require_once __DIR__ . '/../app/engagement_store.php';
petrova_start_session();
if (empty($_SESSION['user_logged_in'])) { header('Location: ' . petrova_url('pages/login.php')); exit; }
$email = (string)($_SESSION['user_email'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    petrova_reply_thread($email, (int)($_POST['listing_id'] ?? 0), (int)($_POST['other_user_id'] ?? 0), (string)($_POST['body'] ?? ''));
    header('Location: ' . petrova_url('pages/messages.php?listing=' . (int)($_POST['listing_id'] ?? 0) . '&with=' . (int)($_POST['other_user_id'] ?? 0)));
    exit;
}
$threads = petrova_message_threads($email);
$listingId = (int)($_GET['listing'] ?? ($threads[0]['listing_id'] ?? 0));
$otherId = (int)($_GET['with'] ?? ($threads[0]['other_user_id'] ?? 0));
$messages = $listingId && $otherId ? petrova_thread_messages($email, $listingId, $otherId) : [];
$myId = petrova_user_id_by_email($email);
include __DIR__ . '/../layouts/header.php';
?>
<style>.chat-shell{max-width:1200px;margin:3rem auto;padding:0 5%;display:grid;grid-template-columns:320px 1fr;gap:1rem}.chat-list,.chat-room{background:#fff;border:1px solid #e7edf2;border-radius:20px;overflow:hidden}.chat-thread{display:block;padding:1rem;border-bottom:1px solid #edf2f7;text-decoration:none;color:inherit}.chat-thread.unread{background:#effbf4;border-left:4px solid #2ecc71}.unread-count{float:right;background:#2ecc71;color:#fff;border-radius:999px;padding:.12rem .48rem;font-weight:800}.chat-room{display:grid;grid-template-rows:auto minmax(360px,1fr) auto}.chat-head{padding:1rem;border-bottom:1px solid #edf2f7;font-weight:800}.chat-body{padding:1rem;background:#f6faf8;display:flex;flex-direction:column;gap:0.65rem;overflow:auto}.bubble{max-width:min(72%,520px);padding:0.75rem 0.9rem;border-radius:16px;background:#fff;box-shadow:0 4px 18px rgba(15,23,42,.05)}.bubble.mine{margin-left:auto;background:#dff6e8}.chat-form{display:flex;gap:.6rem;padding:1rem}.chat-form textarea{flex:1;border:1px solid #d9e2ea;border-radius:14px;padding:.75rem;resize:none}@media(max-width:760px){.chat-shell{grid-template-columns:1fr}.chat-body{min-height:360px}}</style>
<main class="chat-shell"><aside class="chat-list"><h2 style="padding:1rem;">Mesajlar</h2><?php if (!$threads): ?><p style="padding:1rem;">Bir ilan üzerinden ilk mesajı gönderebilirsin.</p><?php endif; ?><?php foreach ($threads as $thread): ?><a class="chat-thread <?php echo !empty($thread['unread_total']) ? 'unread' : ''; ?>" href="<?php echo htmlspecialchars(petrova_url('pages/messages.php?listing=' . (int)$thread['listing_id'] . '&with=' . (int)$thread['other_user_id']), ENT_QUOTES, 'UTF-8'); ?>"><?php if (!empty($thread['unread_total'])): ?><span class="unread-count"><?php echo (int)$thread['unread_total']; ?></span><?php endif; ?><strong><?php echo htmlspecialchars((string)$thread['title'], ENT_QUOTES, 'UTF-8'); ?></strong><br><small><?php echo htmlspecialchars((string)$thread['body'], ENT_QUOTES, 'UTF-8'); ?></small><br><small><?php echo htmlspecialchars(date('d.m H:i', strtotime((string)$thread['created_at'])), ENT_QUOTES, 'UTF-8'); ?></small></a><?php endforeach; ?></aside><section class="chat-room"><div class="chat-head"><?php echo $listingId ? 'İlan Sohbeti' : 'Sohbet seç'; ?></div><div class="chat-body"><?php foreach ($messages as $message): ?><div class="bubble <?php echo (int)$message['sender_user_id'] === $myId ? 'mine' : ''; ?>"><strong><?php echo htmlspecialchars((string)$message['sender_name'], ENT_QUOTES, 'UTF-8'); ?></strong><p><?php echo nl2br(htmlspecialchars((string)$message['body'], ENT_QUOTES, 'UTF-8')); ?></p><small><?php echo htmlspecialchars(date('d.m.Y H:i', strtotime((string)$message['created_at'])), ENT_QUOTES, 'UTF-8'); ?></small></div><?php endforeach; ?></div><?php if ($listingId && $otherId): ?><form class="chat-form" method="post"><?php echo petrova_csrf_input(); ?><input type="hidden" name="listing_id" value="<?php echo $listingId; ?>"><input type="hidden" name="other_user_id" value="<?php echo $otherId; ?>"><textarea name="body" rows="2" placeholder="Mesaj yaz..." required></textarea><button class="btn btn-primary" type="submit">Gönder</button></form><?php endif; ?></section></main>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
