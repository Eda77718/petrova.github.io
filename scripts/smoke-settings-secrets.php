<?php
// CLI smoke test: php scripts/smoke-settings-secrets.php

require_once __DIR__ . '/../app/settings.php';

if (!petrova_storage_uses_mysql()) {
    fwrite(STDERR, "MySQL storage is unavailable.\n");
    exit(1);
}

$db = petrova_db();
$db->begin_transaction();
try {
    $input = petrova_get_settings();
    $input['smtp_password'] = 'secret-smoke-value';
    $input['google_oauth_client_secret'] = 'oauth-smoke-value';
    petrova_save_settings($input);

    $blankInput = petrova_get_settings();
    $blankInput['smtp_password'] = '';
    $blankInput['google_oauth_client_secret'] = '';
    petrova_save_settings($blankInput);
    $after = petrova_get_settings();
    if (($after['smtp_password'] ?? '') !== 'secret-smoke-value' || ($after['google_oauth_client_secret'] ?? '') !== 'oauth-smoke-value') {
        throw new RuntimeException('Secret preservation failed.');
    }
    echo "Settings secret smoke OK: blank secret inputs preserve stored values.\n";
    $db->rollback();
} catch (Throwable $error) {
    $db->rollback();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
