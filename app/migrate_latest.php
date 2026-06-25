<?php
// CLI: php app/migrate_latest.php

require_once __DIR__ . '/store.php';

if (!petrova_db()) {
    fwrite(STDERR, "Database connection unavailable.\n");
    exit(1);
}

$db = petrova_db();
function petrova_has_column(mysqli $db, string $table, string $column): bool {
    $table = $db->real_escape_string($table);
    $column = $db->real_escape_string($column);
    $result = $db->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return $result && $result->num_rows > 0;
}
function petrova_add_column(mysqli $db, string $table, string $column, string $definition): void {
    if (!petrova_has_column($db, $table, $column)) {
        if (!$db->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}")) {
            throw new RuntimeException($db->error);
        }
    }
}
function petrova_has_index(mysqli $db, string $table, string $index): bool {
    $table = $db->real_escape_string($table);
    $index = $db->real_escape_string($index);
    $result = $db->query("SHOW INDEX FROM `{$table}` WHERE Key_name='{$index}'");
    return $result && $result->num_rows > 0;
}
function petrova_has_table(mysqli $db, string $table): bool {
    $table = $db->real_escape_string($table);
    $result = $db->query("SHOW TABLES LIKE '{$table}'");
    return $result && $result->num_rows > 0;
}

petrova_ensure_core_schema();
$db->query("CREATE TABLE IF NOT EXISTS cities (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->query("CREATE TABLE IF NOT EXISTS districts (id INT AUTO_INCREMENT PRIMARY KEY, city_id INT NULL, name VARCHAR(100) NOT NULL, INDEX idx_district_city (city_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->query("CREATE TABLE IF NOT EXISTS veterinarians (
    id INT AUTO_INCREMENT PRIMARY KEY,
    city_id INT NULL,
    district_id INT NULL,
    neighborhood_id INT NULL,
    name VARCHAR(255) NOT NULL,
    address TEXT,
    phone VARCHAR(30),
    is_24h BOOLEAN DEFAULT FALSE,
    image_url VARCHAR(500),
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->query("CREATE TABLE IF NOT EXISTS vet_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    veterinarian_id INT NOT NULL,
    user_id INT NULL,
    rating TINYINT NOT NULL,
    comment TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_vet_reviews_vet (veterinarian_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->query("CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(120) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

foreach ([
    ['users', 'google_id', "VARCHAR(190) NULL UNIQUE"],
    ['users', 'avatar_url', "VARCHAR(500) NULL"],
    ['users', 'auth_provider', "VARCHAR(40) NOT NULL DEFAULT 'password'"],
    ['users', 'email_verified_at', "DATETIME NULL"],
    ['listings', 'passive_reason', "VARCHAR(255) NULL"],
    ['listings', 'posted_by', "VARCHAR(80) NULL"],
    ['veterinarians', 'is_active', "BOOLEAN NOT NULL DEFAULT TRUE"],
    ['veterinarians', 'rating', "DECIMAL(3,2) NULL"],
    ['veterinarians', 'review_count', "INT NOT NULL DEFAULT 0"],
    ['veterinarians', 'is_open', "BOOLEAN NULL"],
    ['veterinarians', 'today_hours', "VARCHAR(255) NULL"],
    ['veterinarians', 'opening_hours_json', "JSON NULL"],
    ['veterinarians', 'place_id', "VARCHAR(190) NULL"],
] as [$table, $column, $definition]) petrova_add_column($db, $table, $column, $definition);

$db->query("UPDATE users SET email_verified_at=COALESCE(email_verified_at, created_at) WHERE auth_provider LIKE '%google%'");
$db->query("UPDATE users SET google_id=NULL WHERE google_id=''");
if (petrova_has_table($db, 'reports')) {
    $db->query("INSERT IGNORE INTO listing_reports (listing_id,reporter_user_id,reporter_email,reason,details,status,created_at)
        SELECT reports.listing_id,reports.reporter_user_id,reports.reporter_email,reports.reason,reports.details,reports.status,reports.created_at
        FROM reports
        LEFT JOIN listing_reports existing
            ON existing.listing_id=reports.listing_id
            AND ((existing.reporter_user_id <=> reports.reporter_user_id) OR (existing.reporter_email=reports.reporter_email AND reports.reporter_user_id IS NULL))
        WHERE existing.id IS NULL");
}
if (!petrova_has_index($db, 'listing_reports', 'uniq_listing_report_user')) {
    $duplicateReportUsers = $db->query("SELECT listing_id,reporter_user_id FROM listing_reports WHERE reporter_user_id IS NOT NULL GROUP BY listing_id,reporter_user_id HAVING COUNT(*) > 1 LIMIT 1");
    if (!$duplicateReportUsers || $duplicateReportUsers->num_rows === 0) {
        $db->query("ALTER TABLE listing_reports ADD UNIQUE KEY uniq_listing_report_user (listing_id, reporter_user_id)");
    }
}
if (!petrova_has_index($db, 'listing_reports', 'idx_listing_reports_status')) {
    $db->query("ALTER TABLE listing_reports ADD INDEX idx_listing_reports_status (listing_id, status)");
}
$db->query("DELETE FROM email_verifications WHERE used_at IS NOT NULL OR expires_at < NOW()");
$db->query("DELETE FROM password_resets WHERE used_at IS NOT NULL OR expires_at < NOW()");

echo "Latest migration completed.\n";
