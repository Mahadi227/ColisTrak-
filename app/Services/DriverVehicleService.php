<?php

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/VehicleSchema.php';

/**
 * Driver vehicle operations — inspections, fuel, maintenance.
 */
final class DriverVehicleService
{
    private static ?bool $hasInspectionTable = null;
    private static ?bool $hasFuelTable = null;
    private static ?bool $hasMaintenanceTable = null;
    private static ?bool $hasMileageTable = null;

    /** @return list<array{id: string, icon: string, label_fr: string, label_en: string}> */
    public static function inspectionChecklist(): array
    {
        return [
            ['id' => 'tires', 'icon' => 'fa-circle', 'label_fr' => 'Pneus & pression', 'label_en' => 'Tires & pressure'],
            ['id' => 'brakes', 'icon' => 'fa-compact-disc', 'label_fr' => 'Freins', 'label_en' => 'Brakes'],
            ['id' => 'lights', 'icon' => 'fa-lightbulb', 'label_fr' => 'Éclairage & clignotants', 'label_en' => 'Lights & signals'],
            ['id' => 'fluids', 'icon' => 'fa-oil-can', 'label_fr' => 'Huile & liquides', 'label_en' => 'Oil & fluids'],
            ['id' => 'body', 'icon' => 'fa-truck', 'label_fr' => 'Carrosserie & portes', 'label_en' => 'Body & doors'],
            ['id' => 'cargo', 'icon' => 'fa-box', 'label_fr' => 'Zone de chargement', 'label_en' => 'Cargo area'],
            ['id' => 'documents', 'icon' => 'fa-file-lines', 'label_fr' => 'Documents & assurance', 'label_en' => 'Documents & insurance'],
            ['id' => 'safety', 'icon' => 'fa-kit-medical', 'label_fr' => 'Kit sécurité & extincteur', 'label_en' => 'Safety kit & extinguisher'],
        ];
    }

    public static function hasInspectionTable(\PDO $db): bool
    {
        if (self::$hasInspectionTable !== null) {
            return self::$hasInspectionTable;
        }
        try {
            $stmt = $db->query("SHOW TABLES LIKE 'vehicle_inspection_logs'");
            self::$hasInspectionTable = (bool) $stmt->fetch();
        } catch (\Throwable) {
            self::$hasInspectionTable = false;
        }

        return self::$hasInspectionTable;
    }

    public static function hasFuelTable(\PDO $db): bool
    {
        if (self::$hasFuelTable !== null) {
            return self::$hasFuelTable;
        }
        try {
            $stmt = $db->query("SHOW TABLES LIKE 'vehicle_fuel_logs'");
            self::$hasFuelTable = (bool) $stmt->fetch();
        } catch (\Throwable) {
            self::$hasFuelTable = false;
        }

        return self::$hasFuelTable;
    }

    public static function hasMaintenanceTable(\PDO $db): bool
    {
        if (self::$hasMaintenanceTable !== null) {
            return self::$hasMaintenanceTable;
        }
        try {
            $stmt = $db->query("SHOW TABLES LIKE 'vehicle_maintenance_logs'");
            self::$hasMaintenanceTable = (bool) $stmt->fetch();
        } catch (\Throwable) {
            self::$hasMaintenanceTable = false;
        }

        return self::$hasMaintenanceTable;
    }

    public static function hasMileageTable(\PDO $db): bool
    {
        if (self::$hasMileageTable !== null) {
            return self::$hasMileageTable;
        }
        try {
            $stmt = $db->query("SHOW TABLES LIKE 'vehicle_mileage_logs'");
            self::$hasMileageTable = (bool) $stmt->fetch();
        } catch (\Throwable) {
            self::$hasMileageTable = false;
        }

        return self::$hasMileageTable;
    }

    /** @return list<array{id: string, icon: string, label_fr: string, label_en: string}> */
    public static function fuelTypes(): array
    {
        return [
            ['id' => 'diesel', 'icon' => 'fa-gas-pump', 'label_fr' => 'Diesel', 'label_en' => 'Diesel'],
            ['id' => 'gasoline', 'icon' => 'fa-gas-pump', 'label_fr' => 'Essence', 'label_en' => 'Gasoline'],
            ['id' => 'electric', 'icon' => 'fa-bolt', 'label_fr' => 'Électrique', 'label_en' => 'Electric'],
        ];
    }

    /** @return list<array{id: string, maint_type: string, icon: string, label_fr: string, label_en: string}> */
    public static function maintenanceIssueTypes(): array
    {
        return [
            ['id' => 'mechanical', 'maint_type' => 'repair', 'icon' => 'fa-gears', 'label_fr' => 'Mécanique', 'label_en' => 'Mechanical'],
            ['id' => 'electrical', 'maint_type' => 'repair', 'icon' => 'fa-bolt', 'label_fr' => 'Électrique', 'label_en' => 'Electrical'],
            ['id' => 'tire', 'maint_type' => 'tires', 'icon' => 'fa-circle', 'label_fr' => 'Pneumatique', 'label_en' => 'Tire'],
            ['id' => 'other', 'maint_type' => 'service', 'icon' => 'fa-ellipsis', 'label_fr' => 'Autre', 'label_en' => 'Other'],
        ];
    }

    /**
     * @return array{total: int, liters: float, cost: float, last_at: ?string}
     */
    public static function fuelStats(\PDO $db, int $vehicleId): array
    {
        if (!self::hasFuelTable($db) || $vehicleId <= 0) {
            return ['total' => 0, 'liters' => 0.0, 'cost' => 0.0, 'last_at' => null];
        }

        $stmt = $db->prepare('
            SELECT COUNT(*) AS total,
                   COALESCE(SUM(liters), 0) AS liters,
                   COALESCE(SUM(cost_amount), 0) AS cost,
                   MAX(logged_at) AS last_at
            FROM vehicle_fuel_logs
            WHERE vehicle_id = ?
        ');
        $stmt->execute([$vehicleId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'liters' => (float) ($row['liters'] ?? 0),
            'cost' => (float) ($row['cost'] ?? 0),
            'last_at' => $row['last_at'] ?? null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function recentFuelLogs(\PDO $db, int $vehicleId, int $limit = 5): array
    {
        if (!self::hasFuelTable($db) || $vehicleId <= 0) {
            return [];
        }

        $stmt = $db->prepare('
            SELECT id, fuel_type, liters, cost_amount, odometer_km, station_name, logged_at, notes
            FROM vehicle_fuel_logs
            WHERE vehicle_id = ?
            ORDER BY logged_at DESC
            LIMIT ' . (int) max(1, min($limit, 20)) . '
        ');
        $stmt->execute([$vehicleId]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'fuel_type' => (string) ($row['fuel_type'] ?? 'diesel'),
                'liters' => (float) ($row['liters'] ?? 0),
                'cost_amount' => $row['cost_amount'] !== null ? (float) $row['cost_amount'] : null,
                'odometer_km' => $row['odometer_km'] !== null ? (int) $row['odometer_km'] : null,
                'station_name' => (string) ($row['station_name'] ?? ''),
                'logged_at' => (string) $row['logged_at'],
                'notes' => (string) ($row['notes'] ?? ''),
            ];
        }, $rows);
    }

    /**
     * @return array{total: int, pending: int, last_at: ?string}
     */
    public static function maintenanceStats(\PDO $db, int $vehicleId): array
    {
        if (!self::hasMaintenanceTable($db) || $vehicleId <= 0) {
            return ['total' => 0, 'pending' => 0, 'last_at' => null];
        }

        $stmt = $db->prepare('
            SELECT COUNT(*) AS total,
                   SUM(CASE WHEN status = "scheduled" THEN 1 ELSE 0 END) AS pending,
                   MAX(performed_at) AS last_at
            FROM vehicle_maintenance_logs
            WHERE vehicle_id = ?
        ');
        $stmt->execute([$vehicleId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'last_at' => $row['last_at'] ?? null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function recentMaintenanceLogs(\PDO $db, int $vehicleId, int $limit = 5): array
    {
        if (!self::hasMaintenanceTable($db) || $vehicleId <= 0) {
            return [];
        }

        $stmt = $db->prepare('
            SELECT id, maintenance_type, title, description, status, odometer_km, performed_at
            FROM vehicle_maintenance_logs
            WHERE vehicle_id = ?
            ORDER BY performed_at DESC, id DESC
            LIMIT ' . (int) max(1, min($limit, 20)) . '
        ');
        $stmt->execute([$vehicleId]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'maintenance_type' => (string) ($row['maintenance_type'] ?? 'service'),
                'title' => (string) ($row['title'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'status' => (string) ($row['status'] ?? 'completed'),
                'odometer_km' => $row['odometer_km'] !== null ? (int) $row['odometer_km'] : null,
                'performed_at' => (string) $row['performed_at'],
            ];
        }, $rows);
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function saveFuel(
        \PDO $db,
        int $driverId,
        int $vehicleId,
        string $fuelType,
        float $liters,
        ?float $costAmount,
        ?int $odometerKm,
        string $stationName,
        string $notes
    ): array {
        if (!self::hasFuelTable($db)) {
            return ['success' => false, 'error' => 'Fuel module not available'];
        }

        if ($vehicleId <= 0 || !\DriverPortalService::driverOwnsVehicle($db, $driverId, $vehicleId)) {
            return ['success' => false, 'error' => 'Vehicle not assigned'];
        }

        if ($liters <= 0) {
            return ['success' => false, 'error' => 'Liters required'];
        }

        $allowed = array_column(self::fuelTypes(), 'id');
        if (!in_array($fuelType, $allowed, true)) {
            $fuelType = 'diesel';
        }

        $stmt = $db->prepare('
            INSERT INTO vehicle_fuel_logs
                (vehicle_id, fuel_type, liters, cost_amount, currency_code, odometer_km, station_name, logged_at, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)
        ');
        $stmt->execute([
            $vehicleId,
            $fuelType,
            $liters,
            $costAmount,
            'XOF',
            $odometerKm,
            $stationName !== '' ? $stationName : null,
            $notes !== '' ? $notes : null,
        ]);

        $id = (int) $db->lastInsertId();
        self::syncVehicleOdometer($db, $vehicleId, $odometerKm);
        if ($odometerKm !== null && $odometerKm > 0) {
            self::insertMileageLog($db, $vehicleId, $odometerKm, 'fuel', $notes);
        }

        return [
            'success' => true,
            'data' => [
                'id' => $id,
                'logged_at' => date('Y-m-d H:i:s'),
            ],
        ];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function saveMaintenanceReport(
        \PDO $db,
        int $driverId,
        int $vehicleId,
        string $issueType,
        string $description,
        ?int $odometerKm,
        string $locale = 'fr'
    ): array {
        if (!self::hasMaintenanceTable($db)) {
            return ['success' => false, 'error' => 'Maintenance module not available'];
        }

        if ($vehicleId <= 0 || !\DriverPortalService::driverOwnsVehicle($db, $driverId, $vehicleId)) {
            return ['success' => false, 'error' => 'Vehicle not assigned'];
        }

        $issue = null;
        foreach (self::maintenanceIssueTypes() as $item) {
            if ($item['id'] === $issueType) {
                $issue = $item;
                break;
            }
        }
        if ($issue === null) {
            return ['success' => false, 'error' => 'Invalid issue type'];
        }

        if (trim($description) === '') {
            return ['success' => false, 'error' => 'Description required'];
        }

        $title = $locale === 'en' ? $issue['label_en'] : $issue['label_fr'];

        $stmt = $db->prepare('
            INSERT INTO vehicle_maintenance_logs
                (vehicle_id, maintenance_type, title, description, odometer_km, performed_at, status)
            VALUES (?, ?, ?, ?, ?, CURDATE(), ?)
        ');
        $stmt->execute([
            $vehicleId,
            $issue['maint_type'],
            $title,
            trim($description),
            $odometerKm,
            'scheduled',
        ]);

        $id = (int) $db->lastInsertId();
        self::syncVehicleOdometer($db, $vehicleId, $odometerKm);

        return [
            'success' => true,
            'data' => [
                'id' => $id,
                'status' => 'scheduled',
                'performed_at' => date('Y-m-d'),
            ],
        ];
    }

    private static function syncVehicleOdometer(\PDO $db, int $vehicleId, ?int $odometerKm): void
    {
        if ($odometerKm === null || $odometerKm <= 0) {
            return;
        }
        try {
            $db->prepare('UPDATE vehicles SET odometer_km = GREATEST(COALESCE(odometer_km, 0), ?) WHERE id = ?')
                ->execute([$odometerKm, $vehicleId]);
        } catch (\Throwable) {
        }
    }

    private static function insertMileageLog(\PDO $db, int $vehicleId, int $odometerKm, string $source, string $notes): void
    {
        if (!self::hasMileageTable($db)) {
            return;
        }
        try {
            $db->prepare('
                INSERT INTO vehicle_mileage_logs (vehicle_id, odometer_km, source, recorded_at, notes)
                VALUES (?, ?, ?, NOW(), ?)
            ')->execute([
                $vehicleId,
                $odometerKm,
                $source,
                $notes !== '' ? $notes : null,
            ]);
        } catch (\Throwable) {
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function todayInspection(\PDO $db, int $vehicleId, int $driverId): ?array
    {
        if (!self::hasInspectionTable($db) || $vehicleId <= 0) {
            return null;
        }

        $stmt = $db->prepare('
            SELECT id, checklist_json, odometer_km, notes, all_ok, inspected_at
            FROM vehicle_inspection_logs
            WHERE vehicle_id = ? AND driver_id = ? AND DATE(inspected_at) = CURDATE()
            ORDER BY inspected_at DESC
            LIMIT 1
        ');
        $stmt->execute([$vehicleId, $driverId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? self::formatInspectionRow($row) : null;
    }

    public static function suggestedOdometer(\PDO $db, int $vehicleId): ?int
    {
        if ($vehicleId <= 0) {
            return null;
        }

        if (self::hasInspectionTable($db)) {
            $stmt = $db->prepare('
                SELECT odometer_km FROM vehicle_inspection_logs
                WHERE vehicle_id = ? AND odometer_km IS NOT NULL
                ORDER BY inspected_at DESC LIMIT 1
            ');
            $stmt->execute([$vehicleId]);
            $km = $stmt->fetchColumn();
            if ($km !== false && $km !== null) {
                return (int) $km;
            }
        }

        if (self::hasFuelTable($db)) {
            $stmt = $db->prepare('
                SELECT odometer_km FROM vehicle_fuel_logs
                WHERE vehicle_id = ? AND odometer_km IS NOT NULL
                ORDER BY logged_at DESC LIMIT 1
            ');
            $stmt->execute([$vehicleId]);
            $km = $stmt->fetchColumn();
            if ($km !== false && $km !== null) {
                return (int) $km;
            }
        }

        try {
            $stmt = $db->prepare('
                SELECT odometer_km FROM vehicle_mileage_logs
                WHERE vehicle_id = ?
                ORDER BY recorded_at DESC LIMIT 1
            ');
            $stmt->execute([$vehicleId]);
            $km = $stmt->fetchColumn();
            if ($km !== false && $km !== null) {
                return (int) $km;
            }
        } catch (\Throwable) {
        }

        return null;
    }

    /** @return array{total: int, last_at: ?string} */
    public static function inspectionStats(\PDO $db, int $vehicleId): array
    {
        if (!self::hasInspectionTable($db) || $vehicleId <= 0) {
            return ['total' => 0, 'last_at' => null];
        }

        $stmt = $db->prepare('
            SELECT COUNT(*) AS total, MAX(inspected_at) AS last_at
            FROM vehicle_inspection_logs
            WHERE vehicle_id = ?
        ');
        $stmt->execute([$vehicleId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'last_at' => $row['last_at'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function resolveVehicle(\PDO $db, int $driverId, ?int $vehicleId = null): ?array
    {
        $typeCol = vehicle_schema_type_column($db);

        if ($vehicleId !== null && $vehicleId > 0) {
            $stmt = $db->prepare("
                SELECT v.id, v.registration_number, v.{$typeCol} AS vehicle_type, v.status
                FROM vehicles v
                JOIN transport_missions tm ON tm.vehicle_id = v.id
                WHERE v.id = ? AND tm.driver_id = ?
                ORDER BY FIELD(tm.status, \"in_progress\", \"scheduled\"), tm.departure_time DESC
                LIMIT 1
            ");
            $stmt->execute([$vehicleId, $driverId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row) {
                return self::formatVehicleRow($row);
            }
        }

        $stmt = $db->prepare("
            SELECT v.id, v.registration_number, v.{$typeCol} AS vehicle_type, v.status
            FROM transport_missions tm
            JOIN vehicles v ON v.id = tm.vehicle_id
            WHERE tm.driver_id = ?
            ORDER BY FIELD(tm.status, \"in_progress\", \"scheduled\"), tm.departure_time DESC
            LIMIT 1
        ");
        $stmt->execute([$driverId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? self::formatVehicleRow($row) : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function recentInspections(\PDO $db, int $vehicleId, int $limit = 5): array
    {
        if (!self::hasInspectionTable($db) || $vehicleId <= 0) {
            return [];
        }

        $stmt = $db->prepare('
            SELECT id, checklist_json, odometer_km, notes, all_ok, inspected_at
            FROM vehicle_inspection_logs
            WHERE vehicle_id = ?
            ORDER BY inspected_at DESC
            LIMIT ' . (int) max(1, min($limit, 20)) . '
        ');
        $stmt->execute([$vehicleId]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        return array_map(static function (array $row): array {
            return self::formatInspectionRow($row);
        }, $rows);
    }

    /** @param array<string, mixed> $row */
    private static function formatInspectionRow(array $row): array
    {
        $checklist = json_decode((string) ($row['checklist_json'] ?? '{}'), true);
        $failed = [];
        if (is_array($checklist)) {
            foreach (self::inspectionChecklist() as $item) {
                if (empty($checklist[$item['id']])) {
                    $failed[] = $item['id'];
                }
            }
        }

        return [
            'id' => (int) $row['id'],
            'odometer_km' => $row['odometer_km'] !== null ? (int) $row['odometer_km'] : null,
            'notes' => (string) ($row['notes'] ?? ''),
            'all_ok' => (bool) $row['all_ok'],
            'inspected_at' => (string) $row['inspected_at'],
            'passed_count' => is_array($checklist) ? count(array_filter($checklist)) : 0,
            'total_count' => count(self::inspectionChecklist()),
            'failed_items' => $failed,
        ];
    }

    /**
     * @param array<string, bool> $checklist
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function saveInspection(
        \PDO $db,
        int $driverId,
        int $vehicleId,
        array $checklist,
        ?int $odometerKm,
        string $notes
    ): array {
        if (!self::hasInspectionTable($db)) {
            return ['success' => false, 'error' => 'Inspection module not available'];
        }

        if ($vehicleId <= 0 || !\DriverPortalService::driverOwnsVehicle($db, $driverId, $vehicleId)) {
            return ['success' => false, 'error' => 'Vehicle not assigned'];
        }

        $normalized = [];
        foreach (self::inspectionChecklist() as $item) {
            $id = $item['id'];
            $normalized[$id] = !empty($checklist[$id]);
        }

        $passed = count(array_filter($normalized));
        $total = count($normalized);
        $allOk = $passed === $total;

        $stmt = $db->prepare('
            INSERT INTO vehicle_inspection_logs
                (vehicle_id, driver_id, checklist_json, odometer_km, notes, all_ok, inspected_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ');
        $stmt->execute([
            $vehicleId,
            $driverId,
            json_encode($normalized, JSON_UNESCAPED_UNICODE),
            $odometerKm,
            $notes !== '' ? $notes : null,
            $allOk ? 1 : 0,
        ]);

        return [
            'success' => true,
            'data' => [
                'id' => (int) $db->lastInsertId(),
                'all_ok' => $allOk,
                'passed_count' => $passed,
                'total_count' => $total,
                'inspected_at' => date('Y-m-d H:i:s'),
            ],
        ];
    }

    /** @param array<string, mixed> $row */
    private static function formatVehicleRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'registration_number' => (string) ($row['registration_number'] ?? ''),
            'vehicle_type' => (string) ($row['vehicle_type'] ?? $row['type'] ?? 'van'),
            'status' => (string) ($row['status'] ?? 'available'),
        ];
    }
}
