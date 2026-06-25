<?php

declare(strict_types=1);

/**
 * Backfill default warehouses for agencies that do not have one yet.
 * Usage: php database/scripts/backfill_agency_warehouses.php
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Services/WarehouseProvisioner.php';

echo "Backfilling agency warehouses...\n";

try {
    $db = Database::connect();
    $agencies = $db->query('SELECT id, name, type, city FROM agencies ORDER BY id ASC')->fetchAll() ?: [];
    $created = 0;
    $skipped = 0;

    foreach ($agencies as $agency) {
        $agencyId = (int) $agency['id'];
        $check = $db->prepare('SELECT id FROM warehouses WHERE agency_id = ? LIMIT 1');
        $check->execute([$agencyId]);

        if ($check->fetch()) {
            echo "  skip agency #{$agencyId} ({$agency['name']}) — warehouse exists\n";
            $skipped++;
            continue;
        }

        $warehouseId = wms_provision_warehouse($db, $agencyId);
        echo "  created warehouse #{$warehouseId} for agency #{$agencyId} ({$agency['name']})\n";
        $created++;
    }

    echo "Done. Created: {$created}, skipped: {$skipped}\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
