<?php
// CLI: php app/migrate_json_to_mysql.php

require_once __DIR__ . '/listing_store.php';
require_once __DIR__ . '/listing_reports.php';

if (!petrova_storage_uses_mysql()) {
    fwrite(STDERR, "MySQL core schema could not be prepared.\n");
    exit(1);
}

$siteRows = petrova_read_json(petrova_site_users_file());
$siteCount = 0;
foreach ($siteRows as $key => $row) {
    if (!is_array($row)) continue;
    $row['email'] = (string)($row['email'] ?? $key);
    if (petrova_upsert_site_user($row)) $siteCount++;
}

$adminRows = petrova_read_json(petrova_admin_users_file());
petrova_save_admin_users($adminRows);

$listingRows = petrova_read_json(petrova_json_listings_file());
$listingCount = 0;
foreach ($listingRows as $listing) {
    if (!is_array($listing)) continue;
    petrova_save_listing($listing);
    $listingCount++;
}

$reportRows = petrova_read_json(petrova_listing_reports_file());
$reportCount = 0;
foreach ($reportRows as $report) {
    if (!is_array($report)) continue;
    petrova_save_listing_report($report);
    $reportCount++;
}

echo "Migrated site_users={$siteCount} admin_rows=" . count($adminRows) . " listings={$listingCount} reports={$reportCount}\n";
