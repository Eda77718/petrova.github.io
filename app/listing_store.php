<?php

require_once __DIR__ . '/store.php';
require_once __DIR__ . '/listing_images.php';
require_once __DIR__ . '/user_store.php';

function petrova_json_listings_file(): string
{
    return __DIR__ . '/data/admin_listings.json';
}

function petrova_listing_json_fallback_allowed(): bool
{
    return mb_strtolower((string)(getenv('PETROVA_APP_ENV') ?: ''), 'UTF-8') !== 'production';
}

function petrova_split_location(string $location): array
{
    $parts = array_map('trim', explode('/', $location, 2));
    return [$parts[0] ?: 'Türkiye', $parts[1] ?? ''];
}

function petrova_listing_owner_id(string $email): ?int
{
    $user = petrova_find_site_user($email);
    return isset($user['id']) ? (int)$user['id'] : null;
}

function petrova_listing_row_to_array(array $row, array $images = []): array
{
    $email = (string)($row['email'] ?? $row['legacy_owner_email'] ?? '');
    $location = trim((string)($row['city'] ?? ''));
    if (trim((string)($row['district'] ?? '')) !== '') $location .= ' / ' . trim((string)$row['district']);
    $images = array_values(array_filter($images));
    return [
        'id' => (int)($row['id'] ?? 0),
        'name' => (string)($row['title'] ?? ''),
        'type' => (string)($row['animal_type'] ?? ''),
        'breed' => (string)($row['breed'] ?? ''),
        'location' => $location !== '' ? $location : 'Türkiye',
        'age' => (string)($row['age_label'] ?? ''),
        'age_group' => (string)($row['age_group'] ?? ''),
        'gender' => (string)($row['gender'] ?? ''),
        'posted_by' => (string)($row['posted_by'] ?? ''),
        'tag' => (string)($row['listing_tag'] ?? 'Sahiplendirme'),
        'tag_color' => (string)($row['tag_color'] ?? '#4ECDC4'),
        'verified' => (bool)($row['is_verified'] ?? false),
        'urgent' => (bool)($row['is_urgent'] ?? false),
        'user_email' => $email,
        'owner_phone' => (string)($row['owner_phone'] ?? ''),
        'image' => $images[0] ?? 'assets/img/no-image.png',
        'images' => $images,
        'desc' => (string)($row['description'] ?? ''),
        'status' => petrova_db_status_to_label((string)($row['status'] ?? 'pending')),
        'created_at' => (string)($row['created_at'] ?? ''),
    ];
}

function petrova_get_listings(): array
{
    if (!petrova_storage_uses_mysql()) {
        if (!petrova_listing_json_fallback_allowed()) return [];
        return petrova_read_json(petrova_json_listings_file());
    }

    $db = petrova_db();
    $rows = [];
    $result = $db->query("SELECT listings.*, users.email FROM listings LEFT JOIN users ON users.id = listings.user_id ORDER BY listings.created_at DESC, listings.id DESC");
    while ($result && ($row = $result->fetch_assoc())) {
        $rows[(int)$row['id']] = $row;
    }
    if (!$rows) return [];

    $ids = implode(',', array_map('intval', array_keys($rows)));
    $images = [];
    $imageResult = $db->query("SELECT listing_id, image_path FROM listing_images WHERE listing_id IN ({$ids}) ORDER BY sort_order, id");
    while ($imageResult && ($image = $imageResult->fetch_assoc())) {
        $images[(int)$image['listing_id']][] = (string)$image['image_path'];
    }

    $items = [];
    foreach ($rows as $id => $row) $items[] = petrova_listing_row_to_array($row, $images[$id] ?? []);
    return $items;
}

function petrova_find_listing(int $id): ?array
{
    foreach (petrova_get_listings() as $listing) {
        if ((int)($listing['id'] ?? 0) === $id) return $listing;
    }
    return null;
}

function petrova_save_listing(array $listing): int
{
    if (!petrova_storage_uses_mysql()) {
        if (!petrova_listing_json_fallback_allowed()) return 0;
        $items = petrova_get_listings();
        $id = (int)($listing['id'] ?? 0);
        if ($id <= 0) {
            foreach ($items as $item) $id = max($id, (int)($item['id'] ?? 0));
            $listing['id'] = ++$id;
            $items[] = $listing;
        } else {
            foreach ($items as $idx => $item) if ((int)($item['id'] ?? 0) === $id) $items[$idx] = array_merge($item, $listing);
        }
        petrova_write_json(petrova_json_listings_file(), $items);
        return $id;
    }

    $db = petrova_db();
    [$city, $district] = petrova_split_location((string)($listing['location'] ?? ''));
    $id = (int)($listing['id'] ?? 0);
    $ownerId = petrova_listing_owner_id((string)($listing['user_email'] ?? ''));
    $ownerIdValue = $ownerId ?? null;
    $email = petrova_normalize_email((string)($listing['user_email'] ?? ''));
    $title = trim((string)($listing['name'] ?? 'İlan'));
    $type = trim((string)($listing['type'] ?? 'other'));
    $breed = trim((string)($listing['breed'] ?? 'Melez'));
    $age = trim((string)($listing['age'] ?? ''));
    $ageGroup = trim((string)($listing['age_group'] ?? ''));
    $gender = trim((string)($listing['gender'] ?? ''));
    $postedBy = trim((string)($listing['posted_by'] ?? ''));
    $tag = trim((string)($listing['tag'] ?? 'Sahiplendirme'));
    $tagColor = trim((string)($listing['tag_color'] ?? '#4ECDC4'));
    $desc = trim((string)($listing['desc'] ?? ''));
    $phone = trim((string)($listing['owner_phone'] ?? ''));
    $status = petrova_label_to_db_status((string)($listing['status'] ?? 'Onay Bekliyor'));
    $verified = !empty($listing['verified']) ? 1 : 0;
    $urgent = !empty($listing['urgent']) ? 1 : 0;

    $existingId = false;
    if ($id > 0) {
        $check = $db->prepare("SELECT id FROM listings WHERE id=?");
        $check->bind_param('i', $id);
        $check->execute();
        $existingId = $check->get_result()->num_rows > 0;
        $check->close();
    }

    if ($id > 0 && $existingId) {
        $stmt = $db->prepare("UPDATE listings SET user_id=?, legacy_owner_email=?, title=?, animal_type=?, breed=?, city=?, district=?, age_label=?, age_group=?, gender=?, posted_by=?, listing_tag=?, tag_color=?, description=?, owner_phone=?, status=?, is_verified=?, is_urgent=? WHERE id=?");
        $updateTypes = 'i' . str_repeat('s', 15) . 'iii';
        $stmt->bind_param($updateTypes, $ownerIdValue, $email, $title, $type, $breed, $city, $district, $age, $ageGroup, $gender, $postedBy, $tag, $tagColor, $desc, $phone, $status, $verified, $urgent, $id);
        $stmt->execute();
        $stmt->close();
    } else {
        $insertWithId = $id > 0;
        $sql = $insertWithId
            ? "INSERT INTO listings (id,user_id,legacy_owner_email,title,animal_type,breed,city,district,age_label,age_group,gender,posted_by,listing_tag,tag_color,description,owner_phone,status,is_verified,is_urgent,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
            : "INSERT INTO listings (user_id,legacy_owner_email,title,animal_type,breed,city,district,age_label,age_group,gender,posted_by,listing_tag,tag_color,description,owner_phone,status,is_verified,is_urgent,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $stmt = $db->prepare($sql);
        $created = trim((string)($listing['created_at'] ?? '')) ?: date('Y-m-d H:i:s');
        $created = date('Y-m-d H:i:s', strtotime($created) ?: time());
        if ($insertWithId) {
            $insertWithIdTypes = 'ii' . str_repeat('s', 15) . 'iis';
            $stmt->bind_param($insertWithIdTypes, $id, $ownerIdValue, $email, $title, $type, $breed, $city, $district, $age, $ageGroup, $gender, $postedBy, $tag, $tagColor, $desc, $phone, $status, $verified, $urgent, $created);
        } else {
            $insertTypes = 'i' . str_repeat('s', 15) . 'iis';
            $stmt->bind_param($insertTypes, $ownerIdValue, $email, $title, $type, $breed, $city, $district, $age, $ageGroup, $gender, $postedBy, $tag, $tagColor, $desc, $phone, $status, $verified, $urgent, $created);
        }
        $stmt->execute();
        if (!$insertWithId) $id = (int)$db->insert_id;
        $stmt->close();
    }

    $paths = petrova_listing_image_paths($listing);
    if (!$paths) $paths = [(string)($listing['image'] ?? 'assets/img/no-image.png')];
    $db->query('DELETE FROM listing_images WHERE listing_id=' . $id);
    $imageStmt = $db->prepare("INSERT IGNORE INTO listing_images (listing_id,image_path,sort_order) VALUES (?,?,?)");
    foreach (array_values(array_filter($paths)) as $order => $path) {
        $imageStmt->bind_param('isi', $id, $path, $order);
        $imageStmt->execute();
    }
    $imageStmt->close();
    return $id;
}

function petrova_delete_listing(int $id, ?string $ownerEmail = null): bool
{
    if (!petrova_storage_uses_mysql()) {
        if (!petrova_listing_json_fallback_allowed()) return false;
        $before = petrova_get_listings();
        $after = array_values(array_filter($before, fn($item) => !((int)($item['id'] ?? 0) === $id && ($ownerEmail === null || (string)($item['user_email'] ?? '') === $ownerEmail))));
        if (count($after) === count($before)) return false;
        petrova_write_json(petrova_json_listings_file(), $after);
        return true;
    }

    $db = petrova_db();
    if ($ownerEmail === null) {
        $stmt = $db->prepare("DELETE FROM listings WHERE id=?");
        $stmt->bind_param('i', $id);
    } else {
        $stmt = $db->prepare("DELETE listings FROM listings LEFT JOIN users ON users.id=listings.user_id WHERE listings.id=? AND (users.email=? OR listings.legacy_owner_email=?)");
        $stmt->bind_param('iss', $id, $ownerEmail, $ownerEmail);
    }
    $stmt->execute();
    $deleted = $stmt->affected_rows > 0;
    $stmt->close();
    return $deleted;
}

function petrova_user_listings(string $email): array
{
    return array_values(array_filter(petrova_get_listings(), fn($item) => petrova_normalize_email((string)($item['user_email'] ?? '')) === petrova_normalize_email($email)));
}
