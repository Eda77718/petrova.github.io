<?php

require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/security.php';

function petrova_google_oauth_configured(): bool
{
    return petrova_setting('google_oauth_client_id') !== '' && petrova_setting('google_oauth_client_secret') !== '';
}

function petrova_google_redirect_uri(): string
{
    return petrova_absolute_url('pages/google_callback.php');
}

function petrova_google_auth_url(string $redirect): string
{
    petrova_start_session();
    $_SESSION['google_oauth_state'] = bin2hex(random_bytes(24));
    $_SESSION['google_oauth_redirect'] = petrova_safe_redirect($redirect, petrova_url('index.php?view=dashboard'));
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => petrova_setting('google_oauth_client_id'),
        'redirect_uri' => petrova_google_redirect_uri(),
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $_SESSION['google_oauth_state'],
        'prompt' => 'select_account',
    ]);
}

function petrova_google_post_json(string $url, array $fields): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($fields),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    $json = json_decode((string)$response, true);
    return is_array($json) ? $json : [];
}

function petrova_google_get_json(string $url, string $accessToken): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken],
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    $json = json_decode((string)$response, true);
    return is_array($json) ? $json : [];
}

function petrova_google_profile_from_code(string $code): array
{
    $token = petrova_google_post_json('https://oauth2.googleapis.com/token', [
        'code' => $code,
        'client_id' => petrova_setting('google_oauth_client_id'),
        'client_secret' => petrova_setting('google_oauth_client_secret'),
        'redirect_uri' => petrova_google_redirect_uri(),
        'grant_type' => 'authorization_code',
    ]);
    $accessToken = (string)($token['access_token'] ?? '');
    if ($accessToken === '') return [];
    return petrova_google_get_json('https://openidconnect.googleapis.com/v1/userinfo', $accessToken);
}
