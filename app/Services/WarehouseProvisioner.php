<?php

declare(strict_types=1);

/**
 * Default warehouse provisioning per agency.
 */
function wms_provision_warehouse(PDO $db, int $agencyId): int
{
    $stmtAg = $db->prepare('SELECT id, name, type, city FROM agencies WHERE id = ? LIMIT 1');
    $stmtAg->execute([$agencyId]);
    $agency = $stmtAg->fetch();
    if (!$agency) {
        throw new RuntimeException('Agency not found');
    }

    $existing = $db->prepare('SELECT id FROM warehouses WHERE agency_id = ? LIMIT 1');
    $existing->execute([$agencyId]);
    if ($existing->fetch()) {
        throw new RuntimeException('Warehouse already exists for this agency');
    }

    $city = trim((string) ($agency['city'] ?? ''));
    $name = trim((string) $agency['name']);
    $warehouseName = $city !== '' ? $city . ' Depot' : $name . ' Depot';
    if (($agency['type'] ?? '') === 'hub') {
        $warehouseName = $city !== '' ? $city . ' Central Depot' : $name . ' Central Depot';
    }

    $stmtWh = $db->prepare('INSERT INTO warehouses (agency_id, name) VALUES (?, ?)');
    $stmtWh->execute([$agencyId, $warehouseName]);
    $warehouseId = (int) $db->lastInsertId();

    $zones = [
        ['Zone A (Receiving)', 'receiving'],
        ['Zone B (Dispatch)', 'dispatch'],
    ];

    $slotCount = ($agency['type'] ?? '') === 'hub' ? 4 : 3;
    $stmtZone = $db->prepare('INSERT INTO storage_zones (warehouse_id, name, type) VALUES (?, ?, ?)');
    $stmtSlot = $db->prepare("INSERT INTO storage_slots (zone_id, name, status) VALUES (?, ?, 'available')");

    foreach ($zones as [$zoneName, $zoneType]) {
        $stmtZone->execute([$warehouseId, $zoneName, $zoneType]);
        $zoneId = (int) $db->lastInsertId();
        $prefix = str_contains($zoneName, 'Receiving') ? 'A' : 'B';

        for ($i = 1; $i <= $slotCount; $i++) {
            $stmtSlot->execute([$zoneId, 'Slot ' . $prefix . '-' . $i]);
        }
    }

    return $warehouseId;
}
