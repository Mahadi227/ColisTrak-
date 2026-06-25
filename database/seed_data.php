<?php
// C:\xampp\htdocs\dashboard\workstation\ColisTrak\database\seed_data.php
require_once __DIR__ . '/../config/database.php';

echo "Starting Global Database Seeder...\n";

try {
    $db = Database::connect();
    
    // Disable FK checks to clear tables safely
    $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $db->exec("TRUNCATE TABLE incidents;");
    $db->exec("TRUNCATE TABLE parcel_tracking_history;");
    $db->exec("TRUNCATE TABLE mission_parcels;");
    $db->exec("TRUNCATE TABLE transport_missions;");
    $db->exec("TRUNCATE TABLE parcels;");
    $db->exec("TRUNCATE TABLE storage_slots;");
    $db->exec("TRUNCATE TABLE storage_zones;");
    $db->exec("TRUNCATE TABLE warehouses;");
    $db->exec("TRUNCATE TABLE vehicles;");
    $db->exec("TRUNCATE TABLE agencies;");
    $db->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // 1. Seed Agencies
    echo "Seeding Agencies...\n";
    $agenciesData = [
        ['name' => 'Abidjan Main Hub', 'code' => 'AG-ABJ1', 'type' => 'hub', 'city' => 'Abidjan', 'parent' => null],
        ['name' => 'Bouaké Regional Hub', 'code' => 'AG-BKE1', 'type' => 'hub', 'city' => 'Bouaké', 'parent' => null],
        ['name' => 'Cocody Branch', 'code' => 'AG-CCD1', 'type' => 'branch', 'city' => 'Abidjan', 'parent' => 'Abidjan Main Hub'],
        ['name' => 'Yopougon Branch', 'code' => 'AG-YPG1', 'type' => 'branch', 'city' => 'Abidjan', 'parent' => 'Abidjan Main Hub'],
        ['name' => 'Yamoussoukro Partner', 'code' => 'AG-YAK1', 'type' => 'partner', 'city' => 'Yamoussoukro', 'parent' => null]
    ];
    
    $agencyMap = []; // Name => ID
    $stmtAg = $db->prepare("INSERT INTO agencies (name, code, type, parent_agency_id, city, country) VALUES (:n, :c, :t, :p, :cy, 'Ivory Coast')");
    
    // Insert Hubs and Partners first
    foreach ($agenciesData as $a) {
        if ($a['parent'] === null) {
            $stmtAg->execute(['n' => $a['name'], 'c' => $a['code'], 't' => $a['type'], 'p' => null, 'cy' => $a['city']]);
            $agencyMap[$a['name']] = $db->lastInsertId();
        }
    }
    // Insert Branches
    foreach ($agenciesData as $a) {
        if ($a['parent'] !== null) {
            $stmtAg->execute(['n' => $a['name'], 'c' => $a['code'], 't' => $a['type'], 'p' => $agencyMap[$a['parent']], 'cy' => $a['city']]);
            $agencyMap[$a['name']] = $db->lastInsertId();
        }
    }
    
    // Fetch a user to act as the creator/driver (assume ID 1 is super_admin, ID 8 is chauffeur)
    $superAdminId = $db->query("SELECT id FROM users WHERE role_id = (SELECT id FROM roles WHERE name='super_admin') LIMIT 1")->fetchColumn() ?: 1;
    $driverId = $db->query("SELECT id FROM users WHERE role_id = (SELECT id FROM roles WHERE name='chauffeur') LIMIT 1")->fetchColumn() ?: 1;

    // Assign existing users to Abidjan Hub for realistic data
    $db->exec("UPDATE users SET agency_id = {$agencyMap['Abidjan Main Hub']} WHERE role_id != 1");

    // 2. Seed Vehicles
    echo "Seeding Vehicles...\n";
    $vehicles = [
        ['reg' => 'CI-1234-AB', 'type' => 'van', 'cap_kg' => 1500, 'status' => 'available'],
        ['reg' => 'CI-5678-CD', 'type' => 'truck', 'cap_kg' => 5000, 'status' => 'in_transit'],
        ['reg' => 'CI-9012-EF', 'type' => 'motorcycle', 'cap_kg' => 50, 'status' => 'maintenance'],
    ];
    $stmtVeh = $db->prepare("INSERT INTO vehicles (agency_id, registration_number, type, capacity_kg, status) VALUES (:aid, :reg, :t, :cap, :s)");
    $vehicleIds = [];
    foreach ($vehicles as $v) {
        $stmtVeh->execute(['aid' => $agencyMap['Abidjan Main Hub'], 'reg' => $v['reg'], 't' => $v['type'], 'cap' => $v['cap_kg'], 's' => $v['status']]);
        $vehicleIds[] = $db->lastInsertId();
    }

    // 3. Seed Warehouses, Zones, Slots (one depot per agency)
    echo "Seeding Warehouses...\n";
    require_once __DIR__ . '/../app/Services/WarehouseProvisioner.php';

    $slotsA = [];
    $whId = null;

    foreach ($agencyMap as $agencyName => $agencyId) {
        $whId = wms_provision_warehouse($db, (int) $agencyId);
        if ($agencyName === 'Abidjan Main Hub') {
            $zoneA = $db->query("SELECT id FROM storage_zones WHERE warehouse_id = {$whId} AND name LIKE 'Zone A%' LIMIT 1")->fetchColumn();
            $stmtSlot = $db->prepare("UPDATE storage_slots SET status = 'damaged' WHERE zone_id = ? AND name = 'Slot A-4'");
            if ($zoneA) {
                $stmtSlot->execute([$zoneA]);
            }
            $slotsA = $db->query("SELECT id FROM storage_slots WHERE zone_id = {$zoneA} AND status = 'available'")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }
    }

    // 4. Seed Parcels
    echo "Seeding Parcels...\n";
    $stmtParc = $db->prepare("
        INSERT INTO parcels (tracking_number, sender_id, receiver_name, receiver_phone, receiver_address, origin_agency_id, destination_agency_id, current_agency_id, current_slot_id, weight_kg, declared_value, status)
        VALUES (:tr, :sn, :rn, :rp, :ra, :o, :d, :c, :slot, :w, :dv, :s)
    ");
    
    $parcelIds = [];
    for($i=1; $i<=15; $i++) {
        $track = 'COL-' . date('ym') . str_pad($i, 4, '0', STR_PAD_LEFT);
        $status = $i < 5 ? 'delivered' : ($i < 10 ? 'in_transit' : 'pending');
        $slotId = ($status == 'pending' && isset($slotsA[$i%3])) ? $slotsA[$i%3] : null;
        
        $stmtParc->execute([
            'tr' => $track,
            'sn' => $superAdminId,
            'rn' => 'Receiver '.$i,
            'rp' => '0102030405',
            'ra' => 'Abidjan Street '.$i,
            'o' => $agencyMap['Abidjan Main Hub'],
            'd' => $agencyMap['Bouaké Regional Hub'],
            'c' => ($status == 'delivered' ? $agencyMap['Bouaké Regional Hub'] : $agencyMap['Abidjan Main Hub']),
            'slot' => $slotId,
            'w' => rand(1, 20),
            'dv' => rand(1000, 5000),
            's' => $status
        ]);
        $parcelIds[] = $db->lastInsertId();
    }

    // 5. Seed Missions & Manifests
    echo "Seeding Missions...\n";
    $db->exec("INSERT INTO transport_missions (reference, vehicle_id, driver_id, origin_agency_id, destination_agency_id, status) VALUES ('MISS-001', {$vehicleIds[1]}, $driverId, {$agencyMap['Abidjan Main Hub']}, {$agencyMap['Bouaké Regional Hub']}, 'in_progress')");
    $missionId = $db->lastInsertId();
    
    // Add in_transit parcels to manifest
    for($i=5; $i<10; $i++) {
        $db->exec("INSERT INTO mission_parcels (mission_id, parcel_id, status) VALUES ($missionId, {$parcelIds[$i]}, 'loaded')");
    }

    // 6. Seed Tracking History
    echo "Seeding History...\n";
    $db->exec("INSERT INTO parcel_tracking_history (parcel_id, status, location_desc, handled_by, notes) VALUES ({$parcelIds[0]}, 'delivered', 'Bouaké', $driverId, 'Signed by recipient')");
    $db->exec("INSERT INTO parcel_tracking_history (parcel_id, status, location_desc, handled_by, notes) VALUES ({$parcelIds[5]}, 'in_transit', 'Highway A3', $driverId, 'Left Abidjan Hub')");

    // 7. Seed Incidents
    echo "Seeding Incidents...\n";
    $db->exec("INSERT INTO incidents (type, reference, description, severity, status, reported_by) VALUES ('vehicle_breakdown', 'INC-001', 'Flat tire on Truck CI-5678-CD', 'medium', 'open', $driverId)");

    echo "Data Seeding Completed Successfully! You now have a fully populated system.\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
