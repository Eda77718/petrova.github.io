<?php

require_once __DIR__ . '/db_connect.php';

function petrova_db(): ?mysqli
{
    global $conn;
    return $conn instanceof mysqli && !$conn->connect_error ? $conn : null;
}

function petrova_storage_uses_mysql(): bool
{
    return petrova_db() instanceof mysqli && petrova_ensure_core_schema();
}

function petrova_ensure_core_schema(): bool
{
    static $ready = null;
    if ($ready !== null) return $ready;

    $db = petrova_db();
    if (!$db) return $ready = false;

    $sql = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(160) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            phone VARCHAR(30),
            city VARCHAR(100),
            password_hash VARCHAR(255) NOT NULL,
            google_id VARCHAR(190) NULL UNIQUE,
            avatar_url VARCHAR(500),
            auth_provider VARCHAR(40) NOT NULL DEFAULT 'password',
            email_verified_at DATETIME NULL,
            status ENUM('active','passive','blocked') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS admins (
            user_id INT PRIMARY KEY,
            role ENUM('admin','editor') NOT NULL DEFAULT 'editor',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS listings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            legacy_owner_email VARCHAR(190),
            title VARCHAR(180) NOT NULL,
            animal_type VARCHAR(40) NOT NULL,
            breed VARCHAR(160) NOT NULL,
            city VARCHAR(100) NOT NULL,
            district VARCHAR(120) NOT NULL,
            age_label VARCHAR(80),
            age_group VARCHAR(80),
            gender VARCHAR(40),
            posted_by VARCHAR(80) NULL,
            listing_tag VARCHAR(80) NOT NULL DEFAULT 'Sahiplendirme',
            tag_color VARCHAR(30) NOT NULL DEFAULT '#4ECDC4',
            description TEXT NOT NULL,
            owner_phone VARCHAR(30),
            status ENUM('pending','live','passive','adopted','rejected') NOT NULL DEFAULT 'pending',
            is_verified BOOLEAN NOT NULL DEFAULT FALSE,
            is_urgent BOOLEAN NOT NULL DEFAULT FALSE,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_listings_status_created (status, created_at),
            INDEX idx_listings_location (city, district)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS listing_images (
            id INT AUTO_INCREMENT PRIMARY KEY,
            listing_id INT NOT NULL,
            image_path VARCHAR(500) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
            UNIQUE KEY uniq_listing_image (listing_id, image_path),
            INDEX idx_listing_images_order (listing_id, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS favorites (
            user_id INT NOT NULL,
            listing_id INT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, listing_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS listing_reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            listing_id INT NOT NULL,
            reporter_user_id INT NULL,
            reporter_email VARCHAR(190),
            reason VARCHAR(160) NOT NULL,
            details TEXT,
            status ENUM('new','reviewed','closed') NOT NULL DEFAULT 'new',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
            FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE SET NULL,
            UNIQUE KEY uniq_listing_report_user (listing_id, reporter_user_id),
            INDEX idx_listing_reports_status (listing_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS adoption_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            listing_id INT NOT NULL,
            applicant_user_id INT NOT NULL,
            full_name VARCHAR(160) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            city VARCHAR(100) NOT NULL,
            adoption_reason TEXT NOT NULL,
            home_status VARCHAR(120) NOT NULL,
            has_pet_experience BOOLEAN NOT NULL DEFAULT FALSE,
            note TEXT,
            status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
            FOREIGN KEY (applicant_user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_adoption_listing_status (listing_id, status),
            INDEX idx_adoption_applicant (applicant_user_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            listing_id INT NOT NULL,
            sender_user_id INT NOT NULL,
            recipient_user_id INT NOT NULL,
            body TEXT NOT NULL,
            is_read BOOLEAN NOT NULL DEFAULT FALSE,
            read_at DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
            FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (recipient_user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_messages_recipient_read (recipient_user_id, is_read, created_at),
            INDEX idx_messages_thread (listing_id, sender_user_id, recipient_user_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            type VARCHAR(60) NOT NULL,
            title VARCHAR(180) NOT NULL,
            body VARCHAR(500) NOT NULL DEFAULT '',
            url VARCHAR(500) NOT NULL DEFAULT '',
            is_read BOOLEAN NOT NULL DEFAULT FALSE,
            read_at DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_notifications_user_read (user_id, is_read, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS email_verifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_email_verification_expiry (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_password_reset_expiry (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS admin_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_user_id INT NULL,
            admin_email VARCHAR(190) NOT NULL DEFAULT '',
            action VARCHAR(120) NOT NULL,
            target_type VARCHAR(80) NOT NULL DEFAULT '',
            target_id INT NULL,
            details TEXT,
            ip_address VARCHAR(64) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_admin_logs_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS site_settings (
            setting_key VARCHAR(120) PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];

    foreach ($sql as $statement) {
        if (!$db->query($statement)) return $ready = false;
    }

    return $ready = true;
}

function petrova_db_status_to_label(string $status): string
{
    return match ($status) {
        'live' => 'Yayında',
        'passive' => 'Pasif',
        'adopted' => 'Sahiplendirildi',
        'rejected' => 'Reddedildi',
        default => 'Onay Bekliyor',
    };
}

function petrova_label_to_db_status(string $status): string
{
    $status = trim($status);
    return match ($status) {
        'Yayında' => 'live',
        'Pasif' => 'passive',
        'Sahiplendirildi' => 'adopted',
        'Reddedildi' => 'rejected',
        default => 'pending',
    };
}

function petrova_user_status_to_label(string $status): string
{
    return $status === 'active' ? 'Aktif' : 'Pasif';
}

function petrova_user_label_to_status(string $status): string
{
    return mb_strtolower(trim($status), 'UTF-8') === 'aktif' ? 'active' : 'passive';
}
