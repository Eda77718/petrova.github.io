<?php

if (!defined('PETROVA_BASE_URL')) {
    $configuredBase = getenv('PETROVA_BASE_URL');
    define('PETROVA_BASE_URL', rtrim($configuredBase !== false && $configuredBase !== '' ? $configuredBase : '/petrova', '/'));
}

function petrova_url(string $path = ''): string
{
    $path = trim($path);
    if ($path === '' || $path === '/') {
        return PETROVA_BASE_URL . '/';
    }

    if (preg_match('/^(?:https?:)?\/\//i', $path)) {
        return $path;
    }
    if ($path === PETROVA_BASE_URL || str_starts_with($path, PETROVA_BASE_URL . '/')) {
        return $path;
    }

    return PETROVA_BASE_URL . '/' . ltrim($path, '/');
}

function petrova_asset(string $path): string
{
    return petrova_url('assets/' . ltrim($path, '/'));
}

function petrova_absolute_url(string $path = ''): string
{
    $url = petrova_url($path);
    if (preg_match('/^https?:\/\//i', $url)) return $url;
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    return $scheme . '://' . $host . $url;
}
