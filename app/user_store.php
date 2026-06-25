<?php
require_once __DIR__ . '/store.php';

function petrova_site_users_file(): string
{
    return __DIR__ . '/data/site_users.json';
}

function petrova_admin_users_file(): string
{
    return __DIR__ . '/data/admin_users.json';
}

function petrova_normalize_email(string $email): string
{
    return mb_strtolower(trim($email), 'UTF-8');
}

function petrova_read_json(string $file, array $fallback = []): array
{
    if (!file_exists($file)) return $fallback;
    $handle = @fopen($file, 'rb');
    if (!$handle) return $fallback;
    flock($handle, LOCK_SH);
    $raw = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    if ($raw === false || trim($raw) === '') return $fallback;
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', (string)$raw);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $fallback;
}

function petrova_write_json(string $file, array $data): void
{
    $dir = dirname($file);
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) return;
    $tmp = tempnam($dir, basename($file) . '.tmp.');
    if ($tmp === false) return;
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        @unlink($tmp);
        return;
    }
    @rename($tmp, $file);
}

function petrova_get_site_users(): array
{
    if (petrova_storage_uses_mysql()) {
        $db = petrova_db();
        $users = [];
        $result = $db->query("SELECT * FROM users ORDER BY id");
        while ($result && ($row = $result->fetch_assoc())) {
            $email = petrova_normalize_email((string)$row['email']);
            $users[$email] = [
                'id' => (int)$row['id'],
                'name' => (string)$row['name'],
                'email' => $email,
                'phone' => (string)($row['phone'] ?? ''),
                'city' => (string)($row['city'] ?? ''),
                'password' => (string)$row['password_hash'],
                'status' => petrova_user_status_to_label((string)$row['status']),
                'google_id' => (string)($row['google_id'] ?? ''),
                'avatar_url' => (string)($row['avatar_url'] ?? ''),
                'auth_provider' => (string)($row['auth_provider'] ?? 'password'),
                'email_verified_at' => (string)($row['email_verified_at'] ?? ''),
            ];
        }
        return $users;
    }

    $users = petrova_read_json(petrova_site_users_file());
    $normalized = [];
    $changed = false;

    foreach ($users as $key => $user) {
        if (!is_array($user)) continue;
        $email = petrova_normalize_email((string)($user['email'] ?? $key));
        if ($email === '') continue;
        $user['email'] = $email;
        $normalized[$email] = $user;
        if ((string)$key !== $email) $changed = true;
    }

    if ($changed) petrova_write_json(petrova_site_users_file(), $normalized);
    return $normalized;
}

function petrova_get_admin_users(): array
{
    if (petrova_storage_uses_mysql()) {
        $db = petrova_db();
        $users = [];
        $result = $db->query("SELECT users.*, admins.role AS admin_role FROM users LEFT JOIN admins ON admins.user_id=users.id ORDER BY users.id");
        while ($result && ($row = $result->fetch_assoc())) {
            $role = match ((string)($row['admin_role'] ?? '')) {
                'admin' => 'Yönetici',
                'editor' => 'Editör',
                default => 'Standart Üye',
            };
            $users[] = [
                'id' => (int)$row['id'],
                'name' => (string)$row['name'],
                'email' => petrova_normalize_email((string)$row['email']),
                'phone' => (string)($row['phone'] ?? ''),
                'city' => (string)($row['city'] ?? ''),
                'role' => $role,
                'status' => petrova_user_status_to_label((string)$row['status']),
            ];
        }
        return $users;
    }

    $users = petrova_read_json(petrova_admin_users_file());
    return $users;
}

function petrova_save_site_users(array $users): void
{
    if (!petrova_storage_uses_mysql()) {
        petrova_write_json(petrova_site_users_file(), $users);
        return;
    }

    foreach ($users as $user) petrova_upsert_site_user($user);
}

function petrova_save_admin_users(array $users): void
{
    if (!petrova_storage_uses_mysql()) {
        petrova_write_json(petrova_admin_users_file(), array_values($users));
        return;
    }

    $db = petrova_db();
    foreach ($users as $user) {
        $saved = petrova_upsert_site_user($user);
        if (!$saved) continue;
        $id = (int)$saved['id'];
        $roleLabel = mb_strtolower(trim((string)($user['role'] ?? '')), 'UTF-8');
        $role = in_array($roleLabel, ['yönetici', 'yonetici', 'admin'], true) ? 'admin' : (in_array($roleLabel, ['editör', 'editor'], true) ? 'editor' : '');
        if ($role === '') {
            $stmt = $db->prepare("DELETE FROM admins WHERE user_id=?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            continue;
        }
        $stmt = $db->prepare("INSERT INTO admins (user_id,role) VALUES (?,?) ON DUPLICATE KEY UPDATE role=VALUES(role)");
        $stmt->bind_param('is', $id, $role);
        $stmt->execute();
        $stmt->close();
    }
}

function petrova_find_admin_user_index(array $adminUsers, string $email): ?int
{
    $needle = petrova_normalize_email($email);
    foreach ($adminUsers as $idx => $user) {
        if (petrova_normalize_email((string)($user['email'] ?? '')) === $needle) {
            return (int)$idx;
        }
    }
    return null;
}

function petrova_upsert_admin_user(array &$adminUsers, array $data): void
{
    $email = petrova_normalize_email((string)($data['email'] ?? ''));
    if ($email === '') return;

    $maxId = 0;
    foreach ($adminUsers as $user) $maxId = max($maxId, (int)($user['id'] ?? 0));

    $idx = petrova_find_admin_user_index($adminUsers, $email);
    if ($idx === null) {
        $data['id'] = $maxId + 1;
        $adminUsers[] = $data;
        return;
    }

    $adminUsers[$idx] = array_merge($adminUsers[$idx], $data);
}

function petrova_sync_site_user(array $user, ?string $plainPassword = null): void
{
    $email = petrova_normalize_email((string)($user['email'] ?? ''));
    if ($email === '') return;

    if (petrova_storage_uses_mysql()) {
        if ($plainPassword !== null && $plainPassword !== '') {
            $user['password'] = password_hash($plainPassword, PASSWORD_DEFAULT);
        }
        petrova_upsert_site_user($user);
        return;
    }

    $siteUsers = petrova_get_site_users();
    $current = $siteUsers[$email] ?? [];
    $siteUsers[$email] = array_merge($current, [
        'name' => (string)($user['name'] ?? ($current['name'] ?? $email)),
        'email' => $email,
        'phone' => (string)($user['phone'] ?? ($current['phone'] ?? '')),
        'city' => (string)($user['city'] ?? ($current['city'] ?? '')),
    ]);

    if ($plainPassword !== null && $plainPassword !== '') {
        $siteUsers[$email]['password'] = password_hash($plainPassword, PASSWORD_DEFAULT);
    }

    petrova_save_site_users($siteUsers);
}

function petrova_set_user_password(string $email, string $plainPassword): void
{
    $email = petrova_normalize_email($email);
    if ($email === '' || $plainPassword === '') return;

    if (petrova_storage_uses_mysql()) {
        $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
        $db = petrova_db();
        $stmt = $db->prepare("UPDATE users SET password_hash=? WHERE email=?");
        $stmt->bind_param('ss', $hash, $email);
        $stmt->execute();
        $stmt->close();
        return;
    }

    $siteUsers = petrova_get_site_users();
    $siteUsers[$email] = $siteUsers[$email] ?? ['email' => $email, 'name' => $email];
    $siteUsers[$email]['email'] = $email;
    $siteUsers[$email]['password'] = password_hash($plainPassword, PASSWORD_DEFAULT);
    petrova_save_site_users($siteUsers);
}

function petrova_verify_user_password(array $user, string $password): bool
{
    $hash = (string)($user['password'] ?? '');
    return $password !== '' && $hash !== '' && password_verify($password, $hash);
}

function petrova_find_site_user(string $email): ?array
{
    $users = petrova_get_site_users();
    $email = petrova_normalize_email($email);
    return $users[$email] ?? null;
}

function petrova_upsert_site_user(array $user): ?array
{
    $email = petrova_normalize_email((string)($user['email'] ?? ''));
    if ($email === '') return null;

    if (!petrova_storage_uses_mysql()) {
        $users = petrova_get_site_users();
        $users[$email] = array_merge($users[$email] ?? [], $user, ['email' => $email]);
        petrova_save_site_users($users);
        return $users[$email];
    }

    $db = petrova_db();
    $existing = petrova_find_site_user($email);
    $name = trim((string)($user['name'] ?? ($existing['name'] ?? $email)));
    $phone = trim((string)($user['phone'] ?? ($existing['phone'] ?? '')));
    $city = trim((string)($user['city'] ?? ($existing['city'] ?? '')));
    $hash = trim((string)($user['password'] ?? ($existing['password'] ?? '')));
    if ($hash === '') $hash = password_hash(bin2hex(random_bytes(18)), PASSWORD_DEFAULT);
    $status = petrova_user_label_to_status((string)($user['status'] ?? ($existing['status'] ?? 'Aktif')));
    $googleId = trim((string)($user['google_id'] ?? ($existing['google_id'] ?? '')));
    $googleIdValue = $googleId !== '' ? $googleId : null;
    $avatar = trim((string)($user['avatar_url'] ?? ($existing['avatar_url'] ?? '')));
    $provider = trim((string)($user['auth_provider'] ?? ($existing['auth_provider'] ?? 'password'))) ?: 'password';
    $verified = trim((string)($user['email_verified_at'] ?? ($existing['email_verified_at'] ?? '')));
    $verified = $verified !== '' ? date('Y-m-d H:i:s', strtotime($verified) ?: time()) : null;
    $stmt = $db->prepare("INSERT INTO users (name,email,phone,city,password_hash,status,google_id,avatar_url,auth_provider,email_verified_at) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),phone=VALUES(phone),city=VALUES(city),password_hash=IF(VALUES(password_hash)='',password_hash,VALUES(password_hash)),status=VALUES(status),google_id=COALESCE(NULLIF(VALUES(google_id),''),google_id),avatar_url=COALESCE(NULLIF(VALUES(avatar_url),''),avatar_url),auth_provider=VALUES(auth_provider),email_verified_at=COALESCE(users.email_verified_at,VALUES(email_verified_at))");
    $stmt->bind_param('ssssssssss', $name, $email, $phone, $city, $hash, $status, $googleIdValue, $avatar, $provider, $verified);
    $stmt->execute();
    $stmt->close();
    return petrova_find_site_user($email);
}

function petrova_find_google_user(string $googleId): ?array
{
    if ($googleId === '' || !petrova_storage_uses_mysql()) return null;
    $db = petrova_db();
    $stmt = $db->prepare("SELECT email FROM users WHERE google_id=? LIMIT 1");
    $stmt->bind_param('s', $googleId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? petrova_find_site_user((string)$row['email']) : null;
}

function petrova_upsert_google_customer(array $profile): ?array
{
    $email = petrova_normalize_email((string)($profile['email'] ?? ''));
    $googleId = trim((string)($profile['sub'] ?? ''));
    if ($email === '' || $googleId === '') return null;
    $existing = petrova_find_google_user($googleId) ?? petrova_find_site_user($email);
    return petrova_upsert_site_user([
        'name' => trim((string)($profile['name'] ?? ($existing['name'] ?? $email))),
        'email' => $email,
        'phone' => (string)($existing['phone'] ?? ''),
        'city' => (string)($existing['city'] ?? ''),
        'status' => (string)($existing['status'] ?? 'Aktif'),
        'password' => (string)($existing['password'] ?? ''),
        'google_id' => $googleId,
        'avatar_url' => trim((string)($profile['picture'] ?? ($existing['avatar_url'] ?? ''))),
        'auth_provider' => $existing ? (($existing['auth_provider'] ?? 'google') === 'password' ? 'password+google' : (string)$existing['auth_provider']) : 'google',
        'email_verified_at' => (string)($existing['email_verified_at'] ?? date('Y-m-d H:i:s')),
    ]);
}
