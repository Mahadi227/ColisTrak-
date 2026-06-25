<?php

declare(strict_types=1);

/**
 * Backfill agencies.latitude / agencies.longitude for map display.
 * Usage: php database/scripts/backfill_agency_coordinates.php
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Services/AgencyGeocoder.php';

$db = Database::connect();

$hasCoords = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'latitude'")->fetch();
if (!$hasCoords) {
    fwrite(STDERR, "Run migration 006_add_agency_coordinates.sql first.\n");
    exit(1);
}

$rows = $db->query('SELECT id, name FROM agencies ORDER BY id ASC')->fetchAll() ?: [];
$updated = 0;
$failed = 0;

foreach ($rows as $row) {
    $agencyId = (int) $row['id'];
    $coords = agency_geocoder_sync_agency($db, $agencyId);
    if ($coords) {
        echo "  #{$agencyId} {$row['name']} -> {$coords[0]}, {$coords[1]}\n";
        $updated++;
    } else {
        echo "  #{$agencyId} {$row['name']} -> no coordinates resolved\n";
        $failed++;
    }

    usleep(250000);
}

echo "Done. Updated: {$updated}, unresolved: {$failed}\n";
