<?php
require_once __DIR__ . '/require_admin.php';
petrova_require_manager();
require_once __DIR__ . '/../app/settings.php';
require_once __DIR__ . '/../app/mailer.php';
require_once __DIR__ . '/../app/admin_log.php';
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Genel Ayarlar';
$settings = petrova_get_settings();
$saved = false;
$mailTestOk = false;
$mailTestError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    petrova_require_csrf();
    $action = (string)($_POST['action'] ?? 'save_settings');
    if ($action === 'send_test_mail') {
        $testTo = trim((string)($_POST['test_email'] ?? ''));
        if (!petrova_mail_address_valid($testTo)) {
            $mailTestError = 'Geçerli bir test e-posta adresi girin.';
        } elseif (petrova_send_mail($testTo, 'Petrova SMTP test e-postası', "Petrova mail ayarları test edildi.\n\nBu mesaj yönetici ayar ekranından gönderildi.")) {
            $mailTestOk = true;
            petrova_admin_log('settings_mail_test_sent', 'site_settings', null, $testTo);
        } else {
            $mailTestError = 'Test e-postası gönderilemedi. SMTP ayarlarını ve mail hata logunu kontrol edin.';
            petrova_admin_log('settings_mail_test_failed', 'site_settings', null, $testTo);
        }
    } else {
        petrova_save_settings($_POST);
        $settings = petrova_get_settings();
        $saved = true;
        petrova_admin_log('settings_changed', 'site_settings');
    }
}
include __DIR__ . '/partials/layout_start.php';
$settingsGroups = [
    'Site Ayarları' => ['site_name'=>'Site Adı','tagline'=>'Slogan','contact_email'=>'İletişim E-postası','phone'=>'Telefon','whatsapp'=>'WhatsApp Numarası','address'=>'Adres','logo_path'=>'Site Logo Yolu','footer_description'=>'Footer Açıklaması','home_slider_json'=>'Ana Sayfa Slider JSON'],
    'SEO Ayarları' => ['seo_title'=>'SEO Varsayılan Başlık','seo_description'=>'SEO Varsayılan Açıklama','seo_image'=>'SEO Paylaşım Görseli'],
    'SMTP / Mail Ayarları' => ['smtp_host'=>'SMTP Sunucu','smtp_port'=>'SMTP Port','smtp_username'=>'SMTP Kullanıcı','smtp_password'=>'SMTP Şifre','smtp_from_email'=>'Gönderen E-posta'],
    'Google API Ayarları' => ['google_places_api_key'=>'Google Maps / Places API Key','google_oauth_client_id'=>'Google OAuth Client ID','google_oauth_client_secret'=>'Google OAuth Client Secret'],
    'Sosyal Medya' => ['facebook_url'=>'Facebook Linki','instagram_url'=>'Instagram Linki','twitter_url'=>'X / Twitter Linki'],
];
?>
<style>.settings-cards{max-width:1100px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}.settings-card{background:#fff;border:1px solid #eee;border-radius:16px;padding:1rem}.settings-card h3{margin-bottom:.85rem}.settings-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.8rem}.settings-field.full{grid-column:1/-1}.settings-field label{display:block;margin-bottom:.35rem;font-weight:700}.settings-field .input{width:100%}.settings-field textarea.input{min-height:88px;resize:vertical}.settings-actions{grid-column:1/-1;display:flex;justify-content:flex-end}.settings-notice{max-width:1100px;margin-bottom:.8rem;padding:.6rem .8rem;border-radius:8px;font-weight:700}.settings-ok{color:#1f8f51;background:#e8f8f0;border:1px solid #bfe8d0}.settings-error{color:#b42318;background:#fff1f0;border:1px solid #ffd1cf}.mail-test{max-width:1100px;margin-top:1rem}.mail-test form{display:grid;grid-template-columns:minmax(220px,1fr) auto;gap:.7rem;align-items:end}@media(max-width:900px){.settings-cards,.settings-grid,.mail-test form{grid-template-columns:1fr}}</style>
<?php if ($saved): ?><div class="settings-notice settings-ok">Ayarlar kaydedildi.</div><?php endif; ?>
<?php if ($mailTestOk): ?><div class="settings-notice settings-ok">Test e-postası gönderildi.</div><?php endif; ?>
<?php if ($mailTestError !== ''): ?><div class="settings-notice settings-error"><?php echo htmlspecialchars($mailTestError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
<form method="post" class="settings-cards"><?php echo petrova_csrf_input(); ?><input type="hidden" name="action" value="save_settings"><?php foreach ($settingsGroups as $groupTitle=>$fields): ?><section class="settings-card"><h3><?php echo htmlspecialchars($groupTitle, ENT_QUOTES, 'UTF-8'); ?></h3><div class="settings-grid"><?php foreach ($fields as $key=>$label): ?><?php $isText = in_array($key, ['footer_description','home_slider_json','seo_description'], true); $isSecret = str_contains($key, 'secret') || str_contains($key, 'password'); ?><div class="settings-field <?php echo $isText || str_contains($key, 'google_') ? 'full' : ''; ?>"><label><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></label><?php if ($isText): ?><textarea class="input" name="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)($settings[$key] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea><?php else: ?><input class="input" type="<?php echo $isSecret ? 'password' : 'text'; ?>" name="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo $isSecret ? '' : htmlspecialchars((string)($settings[$key] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?php echo $isSecret && !empty($settings[$key]) ? 'Kayıtlı değeri korumak için boş bırak' : ''; ?>"><?php endif; ?></div><?php endforeach; ?></div></section><?php endforeach; ?><section class="settings-card"><h3>Bakım Modu</h3><div class="settings-grid"><label><input type="checkbox" name="listing_approval_mode" value="1" <?php echo ($settings['listing_approval_mode'] ?? '1') === '1' ? 'checked' : ''; ?>> İlan onay modu açık</label><label><input type="checkbox" name="maintenance_mode" value="1" <?php echo ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : ''; ?>> Bakım modu açık</label></div></section><div class="settings-actions"><button class="btn" type="submit">Kaydet</button></div></form>
<section class="settings-card mail-test"><h3>Mail Testi</h3><form method="post"><?php echo petrova_csrf_input(); ?><input type="hidden" name="action" value="send_test_mail"><div class="settings-field"><label>Test alıcısı</label><input class="input" type="email" name="test_email" value="<?php echo htmlspecialchars((string)($_POST['test_email'] ?? $_SESSION['admin_email'] ?? $settings['contact_email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required></div><button class="btn" type="submit">Test E-postası Gönder</button></form></section>
<?php include __DIR__ . '/partials/layout_end.php'; ?>
