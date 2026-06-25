<?php

require_once __DIR__ . '/user_store.php';

function petrova_auth_throttle_file(): string
{
    return __DIR__ . '/data/login_attempts.json';
}

function petrova_auth_failure_log(): string
{
    return dirname(__DIR__) . '/storage/logs/login_failures.log';
}

function petrova_auth_attempt_key(string $scope, string $identifier): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
    return hash('sha256', $scope . '|' . $ip . '|' . petrova_normalize_email($identifier));
}

function petrova_auth_wait_seconds(string $scope, string $identifier): int
{
    $attempts = petrova_read_json(petrova_auth_throttle_file());
    $row = $attempts[petrova_auth_attempt_key($scope, $identifier)] ?? [];
    return max(0, (int)($row['locked_until'] ?? 0) - time());
}

function petrova_record_auth_failure(string $scope, string $identifier): void
{
    $attempts = petrova_read_json(petrova_auth_throttle_file());
    $key = petrova_auth_attempt_key($scope, $identifier);
    $row = $attempts[$key] ?? ['count' => 0, 'first_at' => time()];
    if (time() - (int)($row['first_at'] ?? 0) > 900) $row = ['count' => 0, 'first_at' => time()];
    $row['count'] = (int)($row['count'] ?? 0) + 1;
    $row['last_at'] = time();
    if ($row['count'] >= 5) $row['locked_until'] = time() + 300;
    $attempts[$key] = $row;
    petrova_write_json(petrova_auth_throttle_file(), $attempts);

    $dir = dirname(petrova_auth_failure_log());
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $line = date('c') . ' scope=' . $scope .
        ' ip=' . str_replace(["\r", "\n"], '', (string)($_SERVER['REMOTE_ADDR'] ?? 'cli')) .
        ' identifier=' . petrova_normalize_email($identifier) . PHP_EOL;
    file_put_contents(petrova_auth_failure_log(), $line, FILE_APPEND | LOCK_EX);
}

function petrova_clear_auth_failures(string $scope, string $identifier): void
{
    $attempts = petrova_read_json(petrova_auth_throttle_file());
    unset($attempts[petrova_auth_attempt_key($scope, $identifier)]);
    petrova_write_json(petrova_auth_throttle_file(), $attempts);
}
