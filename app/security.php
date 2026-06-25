<?php

require_once __DIR__ . '/user_store.php';
require_once __DIR__ . '/url.php';
require_once __DIR__ . '/session.php';

function petrova_csrf_token(): string
{
    petrova_start_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function petrova_csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' .
        htmlspecialchars(petrova_csrf_token(), ENT_QUOTES, 'UTF-8') .
        '">';
}

function petrova_require_csrf(): void
{
    petrova_start_session();
    $posted = (string)($_POST['csrf_token'] ?? '');
    $current = (string)($_SESSION['csrf_token'] ?? '');
    if ($posted === '' || $current === '' || !hash_equals($current, $posted)) {
        http_response_code(403);
        exit('Geçersiz form isteği. Sayfayı yenileyip tekrar deneyin.');
    }
}

function petrova_safe_redirect(string $target, string $fallback): string
{
    $target = trim($target);
    if ($target === '' || str_starts_with($target, '//')) {
        return $fallback;
    }

    $parts = parse_url($target);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
        return $fallback;
    }

    return str_starts_with($target, '/') ? $target : $fallback;
}

function petrova_admin_role_allowed(string $role): bool
{
    return in_array(mb_strtolower(trim($role), 'UTF-8'), ['admin', 'yönetici', 'yonetici', 'editör', 'editor'], true);
}

function petrova_admin_is_manager(): bool
{
    petrova_start_session();
    return in_array(mb_strtolower(trim((string)($_SESSION['admin_role'] ?? '')), 'UTF-8'), ['admin', 'yönetici', 'yonetici'], true);
}

function petrova_require_manager(): void
{
    petrova_require_admin();
    if (!petrova_admin_is_manager()) {
        http_response_code(403);
        exit('Bu işlem yalnızca yönetici rolüne açıktır.');
    }
}

function petrova_find_privileged_admin(string $email): ?array
{
    $admins = petrova_get_admin_users();
    $idx = petrova_find_admin_user_index($admins, $email);
    if ($idx === null) {
        return null;
    }

    $admin = $admins[$idx];
    if (!petrova_admin_role_allowed((string)($admin['role'] ?? ''))) {
        return null;
    }
    if (mb_strtolower(trim((string)($admin['status'] ?? 'Aktif')), 'UTF-8') !== 'aktif') {
        return null;
    }

    return $admin;
}

function petrova_has_privileged_admin(): bool
{
    foreach (petrova_get_admin_users() as $admin) {
        if (
            petrova_admin_role_allowed((string)($admin['role'] ?? '')) &&
            mb_strtolower(trim((string)($admin['status'] ?? 'Aktif')), 'UTF-8') === 'aktif'
        ) {
            return true;
        }
    }

    return false;
}

function petrova_admin_role_is_manager(string $role): bool
{
    return in_array(mb_strtolower(trim($role), 'UTF-8'), ['admin', 'yönetici', 'yonetici'], true);
}

function petrova_has_manager_admin(): bool
{
    foreach (petrova_get_admin_users() as $admin) {
        if (
            petrova_admin_role_is_manager((string)($admin['role'] ?? '')) &&
            mb_strtolower(trim((string)($admin['status'] ?? 'Aktif')), 'UTF-8') === 'aktif'
        ) {
            return true;
        }
    }
    return false;
}

function petrova_setup_lock_file(): string
{
    return dirname(__DIR__) . '/storage/.setup_locked';
}

function petrova_lock_admin_setup(): void
{
    $lock = petrova_setup_lock_file();
    $dir = dirname($lock);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    if (!is_file($lock)) {
        file_put_contents($lock, 'Kurulum kilitlendi: ' . date('c') . PHP_EOL, LOCK_EX);
    }
}

function petrova_setup_is_locked(): bool
{
    if (petrova_has_manager_admin()) {
        petrova_lock_admin_setup();
        return true;
    }

    return is_file(petrova_setup_lock_file());
}

function petrova_require_setup_open(): void
{
    if (!petrova_setup_is_locked()) {
        return;
    }

    header('Location: ' . petrova_url('admin/login.php'));
    exit;
}

function petrova_admin_login(array $admin): void
{
    petrova_start_session();
    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_email'] = petrova_normalize_email((string)($admin['email'] ?? ''));
    $_SESSION['admin_name'] = (string)($admin['name'] ?? $_SESSION['admin_email']);
    $_SESSION['admin_role'] = (string)($admin['role'] ?? 'Yönetici');
}

function petrova_require_admin(): void
{
    petrova_start_session();
    $email = petrova_normalize_email((string)($_SESSION['admin_email'] ?? ''));
    if (empty($_SESSION['admin_logged_in']) || $email === '' || petrova_find_privileged_admin($email) === null) {
        $redirect = rawurlencode((string)($_SERVER['REQUEST_URI'] ?? petrova_url('admin/index.php')));
        header('Location: ' . petrova_url('admin/login.php') . '?redirect=' . $redirect);
        exit;
    }
}
