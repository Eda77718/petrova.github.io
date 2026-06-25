<?php
// CLI: php app/clean_legacy_password_fields.php

require_once __DIR__ . '/user_store.php';

$legacyKey = 'password' . '_plain';
$files = [petrova_site_users_file(), petrova_admin_users_file()];
$cleaned = 0;

foreach ($files as $file) {
    $rows = petrova_read_json($file);
    $changed = false;
    foreach ($rows as &$row) {
        if (is_array($row) && array_key_exists($legacyKey, $row)) {
            unset($row[$legacyKey]);
            $changed = true;
        }
    }
    unset($row);
    if ($changed) {
        petrova_write_json($file, $rows);
        $cleaned++;
    }
}

echo "Cleaned legacy password fields in {$cleaned} JSON files.\n";
