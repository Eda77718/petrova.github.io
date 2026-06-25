<?php

function petrova_session_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function petrova_configure_session_cookie(): void
{
    if (session_status() !== PHP_SESSION_NONE) return;
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => petrova_session_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function petrova_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        petrova_configure_session_cookie();
        session_start();
    }
}

function petrova_destroy_session(): void
{
    petrova_start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, [
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'] ?? '',
            'secure' => (bool)($params['secure'] ?? false),
            'httponly' => (bool)($params['httponly'] ?? true),
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}
