<?php

require_once __DIR__ . '/user_store.php';
require_once __DIR__ . '/session.php';

function petrova_settings_defaults(): array
{
    return [
        'site_name' => 'Petrova',
        'tagline' => 'Can Dostunuz İçin En İyisi',
        'contact_email' => '',
        'phone' => '',
        'whatsapp' => '',
        'address' => '',
        'facebook_url' => '',
        'instagram_url' => '',
        'twitter_url' => '',
        'logo_path' => 'assets/img/logo.png',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_username' => '',
        'smtp_password' => '',
        'smtp_from_email' => '',
        'seo_title' => '',
        'seo_description' => '',
        'seo_image' => 'assets/hero.png',
        'home_slider_json' => '[]',
        'google_places_api_key' => '',
        'google_oauth_client_id' => '',
        'google_oauth_client_secret' => '',
        'listing_approval_mode' => '1',
        'maintenance_mode' => '0',
        'footer_description' => "Türkiye'nin güvenilir pet platformu.",
    ];
}

function petrova_settings_file(): string
{
    return __DIR__ . '/data/admin_settings.json';
}

function petrova_get_settings(): array
{
    $settings = petrova_settings_defaults();
    if (petrova_storage_uses_mysql()) {
        $db = petrova_db();
        $db->query("CREATE TABLE IF NOT EXISTS site_settings (setting_key VARCHAR(120) PRIMARY KEY, setting_value TEXT NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $result = $db->query("SELECT setting_key, setting_value FROM site_settings");
        while ($result && ($row = $result->fetch_assoc())) {
            $settings[(string)$row['setting_key']] = (string)($row['setting_value'] ?? '');
        }
        return $settings;
    }

    return array_merge($settings, petrova_read_json(petrova_settings_file()));
}

function petrova_setting(string $key, ?string $fallback = null): string
{
    $settings = petrova_get_settings();
    return (string)($settings[$key] ?? $fallback ?? '');
}

function petrova_maintenance_enabled(): bool
{
    return petrova_setting('maintenance_mode', '0') === '1';
}

function petrova_require_public_service_available(bool $json = false): void
{
    petrova_start_session();
    if (!petrova_maintenance_enabled() || !empty($_SESSION['admin_logged_in'])) return;

    http_response_code(503);
    header('Retry-After: 3600');
    if ($json) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'Petrova bakım modunda.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    exit('Petrova bakım modunda.');
}

function petrova_save_settings(array $input): void
{
    $defaults = petrova_settings_defaults();
    $existing = petrova_get_settings();
    $secretKeys = ['smtp_password', 'google_oauth_client_secret'];
    $settings = [];
    foreach ($defaults as $key => $default) {
        $incoming = trim((string)($input[$key] ?? ''));
        $settings[$key] = in_array($key, $secretKeys, true) && $incoming === ''
            ? (string)($existing[$key] ?? '')
            : trim((string)($input[$key] ?? $default));
    }
    $settings['listing_approval_mode'] = !empty($input['listing_approval_mode']) ? '1' : '0';
    $settings['maintenance_mode'] = !empty($input['maintenance_mode']) ? '1' : '0';

    if (!petrova_storage_uses_mysql()) {
        petrova_write_json(petrova_settings_file(), $settings);
        return;
    }

    $db = petrova_db();
    $db->query("CREATE TABLE IF NOT EXISTS site_settings (setting_key VARCHAR(120) PRIMARY KEY, setting_value TEXT NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $stmt = $db->prepare("INSERT INTO site_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
    foreach ($settings as $key => $value) {
        $stmt->bind_param('ss', $key, $value);
        $stmt->execute();
    }
    $stmt->close();
}
