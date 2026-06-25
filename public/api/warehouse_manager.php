<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/WarehouseProvisioner.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

Auth::requireLogin();

$db = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? [];

function wms_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function wms_api_can_manage(): bool
{
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['super_admin', 'admin', 'magasinier'], true)) {
        return true;
    }

    return (new Auth())->hasPermission('manage_warehouses');
}

/** @return array{clause: string, params: array<int, mixed>} */
function wms_api_agency_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true) || !$agencyId) {
        return ['clause' => '', 'params' => []];
    }

    return [
        'clause' => ' AND (a.id = ? OR a.parent_agency_id = ?)',
        'params' => [$agencyId, $agencyId],
    ];
}

/** @return array{clause: string, params: array<int, mixed>} */
function wms_api_warehouse_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true) || !$agencyId) {
        return ['clause' => '', 'params' => []];
    }

    return [
        'clause' => ' AND (w.agency_id = ? OR w.agency_id IN (SELECT id FROM agencies WHERE parent_agency_id = ?))',
        'params' => [$agencyId, $agencyId],
    ];
}

/** @param list<string> $parcels */
function wms_effective_slot_status(string $dbStatus, array $parcels): string
{
    if ($parcels !== [] && $dbStatus !== 'damaged') {
        return 'occupied';
    }

    return $dbStatus;
}

/** @param array<int, array<string, mixed>> $warehouses */
function wms_compute_stats(array $warehouses): array
{
    $stats = [
        'slots'     => 0,
        'available' => 0,
        'occupied'  => 0,
        'reserved'  => 0,
        'damaged'   => 0,
    ];

    foreach ($warehouses as $warehouse) {
        foreach ($warehouse['zones'] ?? [] as $zone) {
            foreach ($zone['slots'] ?? [] as $slot) {
                $stats['slots']++;
                $key = $slot['effective_status'] ?? $slot['status'] ?? 'available';
                if (isset($stats[$key])) {
                    $stats[$key]++;
                }
            }
        }
    }

    return $stats;
}

/** @param array<int, array<string, mixed>> $rows */
function wms_build_warehouse_tree(array $rows): array
{
    $warehouses = [];

    foreach ($rows as $row) {
        $wId = (int) ($row['warehouse_id'] ?? 0);
        if ($wId <= 0) {
            continue;
        }

        if (!isset($warehouses[$wId])) {
            $warehouses[$wId] = [
                'id'          => $wId,
                'name'        => (string) $row['warehouse_name'],
                'code'        => (string) ($row['warehouse_code'] ?? ''),
                'agency_id'   => (int) ($row['agency_id'] ?? 0),
                'agency_name' => (string) ($row['agency_name'] ?? ''),
                'zones'       => [],
            ];
        }

        $zId = (int) ($row['zone_id'] ?? 0);
        if ($zId <= 0) {
            continue;
        }

        if (!isset($warehouses[$wId]['zones'][$zId])) {
            $warehouses[$wId]['zones'][$zId] = [
                'id'    => $zId,
                'name'  => (string) $row['zone_name'],
                'slots' => [],
            ];
        }

        $sId = (int) ($row['slot_id'] ?? 0);
        if ($sId <= 0) {
            continue;
        }

        if (!isset($warehouses[$wId]['zones'][$zId]['slots'][$sId])) {
            $warehouses[$wId]['zones'][$zId]['slots'][$sId] = [
                'id'      => $sId,
                'name'    => (string) $row['slot_name'],
                'status'  => (string) ($row['slot_status'] ?? 'available'),
                'parcels' => [],
            ];
        }

        if (!empty($row['tracking_number'])) {
            $warehouses[$wId]['zones'][$zId]['slots'][$sId]['parcels'][] = [
                'id'              => (int) $row['parcel_id'],
                'tracking_number' => (string) $row['tracking_number'],
            ];
        }
    }

    $result = [];
    foreach ($warehouses as $warehouse) {
        $zones = [];
        foreach ($warehouse['zones'] as $zone) {
            $slots = [];
            foreach ($zone['slots'] as $slot) {
                $tracking = array_map(
                    static fn (array $p) => $p['tracking_number'],
                    $slot['parcels']
                );
                $slot['effective_status'] = wms_effective_slot_status($slot['status'], $tracking);
                $slots[] = $slot;
            }
            $zone['slots'] = $slots;
            $zones[] = $zone;
        }
        $warehouse['zones'] = $zones;
        $result[] = $warehouse;
    }

    return $result;
}

try {
    if ($method === 'GET') {
        $agencyScope = wms_api_agency_scope();
        $warehouseScope = wms_api_warehouse_scope();
        $hasWhCode = (bool) $db->query("SHOW COLUMNS FROM warehouses LIKE 'code'")->fetch();
        $codeSelect = $hasWhCode ? 'w.code AS warehouse_code' : "'' AS warehouse_code";

        $stmtAgencies = $db->prepare("
            SELECT a.id, a.name, a.code, a.type, a.city, a.parent_agency_id
            FROM agencies a
            WHERE 1=1{$agencyScope['clause']}
            ORDER BY a.type ASC, a.name ASC
        ");
        $stmtAgencies->execute($agencyScope['params']);
        $agencies = $stmtAgencies->fetchAll() ?: [];

        $stmt = $db->prepare("
            SELECT
                w.id AS warehouse_id,
                w.agency_id,
                w.name AS warehouse_name,
                {$codeSelect},
                a.name AS agency_name,
                a.type AS agency_type,
                a.city AS agency_city,
                z.id AS zone_id,
                z.name AS zone_name,
                s.id AS slot_id,
                s.name AS slot_name,
                s.status AS slot_status,
                p.id AS parcel_id,
                p.tracking_number
            FROM warehouses w
            INNER JOIN agencies a ON w.agency_id = a.id
            LEFT JOIN storage_zones z ON w.id = z.warehouse_id
            LEFT JOIN storage_slots s ON z.id = s.zone_id
            LEFT JOIN parcels p ON s.id = p.current_slot_id
            WHERE 1=1{$warehouseScope['clause']}
            ORDER BY a.type ASC, a.name ASC, w.name ASC, z.name ASC, s.name ASC, p.tracking_number ASC
        ");
        $stmt->execute($warehouseScope['params']);
        $rows = $stmt->fetchAll() ?: [];
        $warehouseTree = wms_build_warehouse_tree($rows);

        $byAgency = [];
        foreach ($warehouseTree as $warehouse) {
            $agencyId = (int) $warehouse['agency_id'];
            if (!isset($byAgency[$agencyId])) {
                $byAgency[$agencyId] = [];
            }
            $byAgency[$agencyId][] = $warehouse;
        }

        $agencyGroups = [];
        $allWarehouses = [];

        foreach ($agencies as $agency) {
            $agencyId = (int) $agency['id'];
            $warehouses = $byAgency[$agencyId] ?? [];
            $allWarehouses = array_merge($allWarehouses, $warehouses);

            $agencyGroups[] = [
                'id'               => $agencyId,
                'name'             => (string) $agency['name'],
                'code'             => (string) ($agency['code'] ?? ''),
                'type'             => (string) ($agency['type'] ?? 'branch'),
                'city'             => (string) ($agency['city'] ?? ''),
                'parent_agency_id' => $agency['parent_agency_id'] !== null ? (int) $agency['parent_agency_id'] : null,
                'warehouses'       => $warehouses,
            ];
        }

        wms_api_json(200, [
            'success'    => true,
            'stats'      => wms_compute_stats($allWarehouses),
            'agencies'   => $agencyGroups,
            'data'       => $allWarehouses,
            'can_manage' => wms_api_can_manage(),
        ]);
    }

    if ($method === 'POST' && $action === 'provision') {
        if (!wms_api_can_manage()) {
            wms_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
        }

        $agencyId = isset($input['agency_id']) ? (int) $input['agency_id'] : 0;
        if ($agencyId <= 0) {
            wms_api_json(400, ['success' => false, 'error' => 'agency_id is required']);
        }

        $agencyScope = wms_api_agency_scope();
        $check = $db->prepare("SELECT id FROM agencies a WHERE a.id = ?{$agencyScope['clause']} LIMIT 1");
        $check->execute(array_merge([$agencyId], $agencyScope['params']));
        if (!$check->fetch()) {
            wms_api_json(404, ['success' => false, 'error' => 'Agency not found']);
        }

        try {
            $warehouseId = wms_provision_warehouse($db, $agencyId);
        } catch (RuntimeException $e) {
            wms_api_json(400, ['success' => false, 'error' => $e->getMessage()]);
        }

        wms_api_json(201, [
            'success'      => true,
            'warehouse_id' => $warehouseId,
        ]);
    }

    if ($method === 'POST' && ($action === null || $action === 'create_slot')) {
        if (!wms_api_can_manage()) {
            wms_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
        }

        if (empty($input['zone_id']) || empty($input['name'])) {
            wms_api_json(400, ['success' => false, 'error' => 'zone_id and name are required']);
        }

        $scope = wms_api_warehouse_scope();
        $check = $db->prepare("
            SELECT z.id
            FROM storage_zones z
            JOIN warehouses w ON z.warehouse_id = w.id
            WHERE z.id = ?{$scope['clause']}
            LIMIT 1
        ");
        $check->execute(array_merge([(int) $input['zone_id']], $scope['params']));
        if (!$check->fetch()) {
            wms_api_json(404, ['success' => false, 'error' => 'Zone not found']);
        }

        $stmt = $db->prepare('INSERT INTO storage_slots (zone_id, name) VALUES (?, ?)');
        $stmt->execute([(int) $input['zone_id'], trim((string) $input['name'])]);

        wms_api_json(201, [
            'success' => true,
            'slot_id' => (int) $db->lastInsertId(),
        ]);
    }

    if ($method === 'PUT') {
        if (!wms_api_can_manage()) {
            wms_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
        }

        $slotId = isset($input['slot_id']) ? (int) $input['slot_id'] : 0;
        $status = trim((string) ($input['status'] ?? ''));

        if ($slotId <= 0 || $status === '') {
            wms_api_json(400, ['success' => false, 'error' => 'slot_id and status are required']);
        }

        $valid = ['available', 'reserved', 'damaged'];
        if (!in_array($status, $valid, true)) {
            wms_api_json(400, ['success' => false, 'error' => 'Invalid status']);
        }

        $scope = wms_api_warehouse_scope();
        $check = $db->prepare("
            SELECT s.id
            FROM storage_slots s
            JOIN storage_zones z ON s.zone_id = z.id
            JOIN warehouses w ON z.warehouse_id = w.id
            WHERE s.id = ?{$scope['clause']}
            LIMIT 1
        ");
        $check->execute(array_merge([$slotId], $scope['params']));
        if (!$check->fetch()) {
            wms_api_json(404, ['success' => false, 'error' => 'Slot not found']);
        }

        $stmt = $db->prepare('UPDATE storage_slots SET status = ? WHERE id = ?');
        $stmt->execute([$status, $slotId]);

        wms_api_json(200, ['success' => true]);
    }

    if ($method === 'PATCH') {
        if (!wms_api_can_manage()) {
            wms_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
        }

        $tracking = trim((string) ($input['tracking_number'] ?? ''));
        $slotId = array_key_exists('slot_id', $input) ? $input['slot_id'] : null;

        if ($tracking === '') {
            wms_api_json(400, ['success' => false, 'error' => 'tracking_number is required']);
        }

        if ($slotId !== null) {
            $slotId = (int) $slotId;
            $scope = wms_api_warehouse_scope();
            $check = $db->prepare("
                SELECT s.status
                FROM storage_slots s
                JOIN storage_zones z ON s.zone_id = z.id
                JOIN warehouses w ON z.warehouse_id = w.id
                WHERE s.id = ?{$scope['clause']}
                LIMIT 1
            ");
            $check->execute(array_merge([$slotId], $scope['params']));
            $slot = $check->fetch();
            if (!$slot) {
                wms_api_json(404, ['success' => false, 'error' => 'Slot not found']);
            }
            if ($slot['status'] === 'damaged') {
                wms_api_json(400, ['success' => false, 'error' => 'Cannot assign to a damaged slot']);
            }
        }

        $parcel = $db->prepare('SELECT id FROM parcels WHERE tracking_number = ? LIMIT 1');
        $parcel->execute([$tracking]);
        if (!$parcel->fetch()) {
            wms_api_json(404, ['success' => false, 'error' => 'Parcel not found']);
        }

        $stmt = $db->prepare('UPDATE parcels SET current_slot_id = ? WHERE tracking_number = ?');
        $stmt->execute([$slotId ?: null, $tracking]);

        wms_api_json(200, ['success' => true]);
    }

    wms_api_json(405, ['success' => false, 'error' => 'Method not allowed']);
} catch (PDOException $e) {
    wms_api_json(500, ['success' => false, 'error' => 'Warehouse operation failed']);
}
