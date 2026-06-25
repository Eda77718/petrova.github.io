<?php
// Public listing source for homepage and listings page.
// Priority: admin JSON (approved/live) -> fallback app/config $pets.

if (!isset($pets) || !is_array($pets)) {
    $pets = [];
}
require_once __DIR__ . '/listing_images.php';
require_once __DIR__ . '/listing_store.php';

$public_listings = [];
$admin_source_loaded = false;
$active_user_emails = [];
$single_active_email = '';
$user_phone_map = [];

$admin_users = petrova_get_admin_users();
if ($admin_users) {
        foreach ($admin_users as $user) {
            $email = trim((string)($user['email'] ?? ''));
            $status = trim((string)($user['status'] ?? 'Pasif'));
            if ($email !== '' && $status === 'Aktif') {
                $active_user_emails[$email] = true;
            }
            if ($email !== '') {
                $user_phone_map[$email] = trim((string)($user['phone'] ?? ''));
            }
        }
        if (count($active_user_emails) === 1) {
            $keys = array_keys($active_user_emails);
            $single_active_email = (string)$keys[0];
        }
}

$json = petrova_get_listings();
if (is_array($json)) {
        $admin_source_loaded = true;
        foreach ($json as $row) {
            $status = trim((string)($row['status'] ?? 'Onay Bekliyor'));
            if (!in_array($status, ['Yayında', 'Sahiplendirildi'], true)) {
                continue;
            }
            $images = array_values(array_filter(petrova_listing_image_paths($row), 'petrova_listing_image_exists'));
            $image = (string)($images[0] ?? ($row['image'] ?? 'assets/img/no-image.png'));
            if ($image !== '' && substr($image, 0, 1) !== '/' && !preg_match('/^https?:\/\//i', $image)) {
                $absoluteImage = dirname(__DIR__) . '/' . $image;
                if (!file_exists($absoluteImage)) {
                    $image = 'assets/img/no-image.png';
                }
            }
            $userEmail = trim((string)($row['user_email'] ?? ''));
            if ($userEmail === '' && $single_active_email !== '') {
                $userEmail = $single_active_email;
            }
            $isVerified = $userEmail !== ''
                ? isset($active_user_emails[$userEmail])
                : (bool)($row['verified'] ?? false);
            $ownerPhone = trim((string)($row['owner_phone'] ?? ''));
            if ($ownerPhone === '' && $userEmail !== '') {
                $ownerPhone = (string)($user_phone_map[$userEmail] ?? '');
            }

            $public_listings[] = [
                'id' => (int)($row['id'] ?? 0),
                'name' => (string)($row['name'] ?? 'İsimsiz'),
                'type' => (string)($row['type'] ?? 'other'),
                'breed' => (string)($row['breed'] ?? 'Melez'),
                'location' => (string)($row['location'] ?? 'Türkiye'),
                'age' => (string)($row['age'] ?? ''),
                'age_group' => (string)($row['age_group'] ?? ''),
                'gender' => (string)($row['gender'] ?? ''),
                'tag' => (string)($row['tag'] ?? 'İlan'),
                'tag_color' => (string)($row['tag_color'] ?? '#2ecc71'),
                'verified' => $isVerified,
                'urgent' => !empty($row['urgent']),
                'status' => $status,
                'user_email' => $userEmail,
                'owner_phone' => $ownerPhone,
                'image' => $image,
                'images' => $images,
                'desc' => (string)($row['desc'] ?? ''),
                'created_at' => (string)($row['created_at'] ?? '')
            ];
        }
}

if (!$admin_source_loaded && count($public_listings) === 0) {
    $public_listings = $pets;
}
