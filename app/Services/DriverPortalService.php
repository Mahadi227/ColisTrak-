<?php

declare(strict_types=1);

require_once __DIR__ . '/ParcelSchema.php';

/**
 * Driver portal business logic — missions, parcels, delivery proofs.
 */
final class DriverPortalService
{
    private const DRIVER_ROLES = ['chauffeur', 'driver'];

    public static function isDriverRole(string $role): bool
    {
        return in_array($role, self::DRIVER_ROLES, true);
    }

    public static function driverOwnsVehicle(PDO $db, int $driverId, int $vehicleId): bool
    {
        $stmt = $db->prepare("
            SELECT 1 FROM transport_missions
            WHERE driver_id = ? AND vehicle_id = ?
              AND status IN ('scheduled', 'in_progress')
            LIMIT 1
        ");
        $stmt->execute([$driverId, $vehicleId]);

        return (bool) $stmt->fetchColumn();
    }

    /** @return array{require_photo: bool, require_signature: bool} */
    public static function deliverySettings(PDO $db): array
    {
        $defaults = ['require_photo' => true, 'require_signature' => true];
        try {
            $stmt = $db->query("
                SELECT setting_key, setting_value
                FROM system_settings
                WHERE setting_key IN ('delivery.require_photo', 'delivery.require_signature')
            ");
            $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
            return [
                'require_photo' => self::settingTruthy($rows['delivery.require_photo'] ?? '1'),
                'require_signature' => self::settingTruthy($rows['delivery.require_signature'] ?? '1'),
            ];
        } catch (Throwable) {
            return $defaults;
        }
    }

    private static function settingTruthy(?string $value): bool
    {
        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findParcelForDriver(PDO $db, int $driverId, string $code): ?array
    {
        $code = self::normalizeScanCode($code);
        if ($code === '') {
            return null;
        }

        $stmt = $db->prepare("
            SELECT p.*, tm.id AS mission_id, tm.reference AS mission_ref, tm.status AS mission_status,
                   mp.status AS load_status
            FROM parcels p
            JOIN mission_parcels mp ON mp.parcel_id = p.id
            JOIN transport_missions tm ON tm.id = mp.mission_id
            WHERE (p.tracking_number = ? OR p.barcode_value = ?)
              AND tm.driver_id = ?
            LIMIT 1
        ");
        $stmt->execute([$code, $code, $driverId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function normalizeScanCode(string $raw): string
    {
        $code = trim($raw);
        $code = preg_replace('/[\x00-\x1F\x7F]/', '', $code) ?? $code;

        if (preg_match('/tracking=([^&\s]+)/i', $code, $m)) {
            $code = urldecode($m[1]);
        }

        return trim($code);
    }

    /** @return list<array<string, mixed>> */
    public static function missionsForDriver(PDO $db, int $driverId, ?string $status = null): array
    {
        $sql = "
            SELECT tm.*,
                   oa.name AS origin_name,
                   da.name AS destination_name,
                   v.registration_number AS vehicle_reg,
                   (SELECT COUNT(*) FROM mission_parcels mp WHERE mp.mission_id = tm.id) AS parcel_count
            FROM transport_missions tm
            JOIN agencies oa ON tm.origin_agency_id = oa.id
            JOIN agencies da ON tm.destination_agency_id = da.id
            JOIN vehicles v ON tm.vehicle_id = v.id
            WHERE tm.driver_id = ?
        ";
        $params = [$driverId];

        if ($status !== null && $status !== '') {
            $sql .= ' AND tm.status = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY FIELD(tm.status, \'in_progress\', \'scheduled\', \'completed\'), tm.departure_time DESC LIMIT 30';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** @return array<string, mixed>|null */
    public static function missionDetail(PDO $db, int $driverId, int $missionId): ?array
    {
        $stmt = $db->prepare("
            SELECT tm.*,
                   oa.name AS origin_name,
                   da.name AS destination_name,
                   v.registration_number AS vehicle_reg
            FROM transport_missions tm
            JOIN agencies oa ON tm.origin_agency_id = oa.id
            JOIN agencies da ON tm.destination_agency_id = da.id
            JOIN vehicles v ON tm.vehicle_id = v.id
            WHERE tm.id = ? AND tm.driver_id = ?
            LIMIT 1
        ");
        $stmt->execute([$missionId, $driverId]);
        $mission = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$mission) {
            return null;
        }

        $parcelSelect = parcel_schema_driver_parcel_select($db, 'p');
        $pStmt = $db->prepare("
            SELECT {$parcelSelect}, mp.status AS load_status
            FROM mission_parcels mp
            JOIN parcels p ON p.id = mp.parcel_id
            WHERE mp.mission_id = ?
            ORDER BY p.tracking_number
        ");
        $pStmt->execute([$missionId]);
        $mission['parcels'] = $pStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $mission;
    }

    public static function startMission(PDO $db, int $driverId, int $missionId): bool
    {
        $stmt = $db->prepare("
            UPDATE transport_missions
            SET status = 'in_progress', departure_time = COALESCE(departure_time, NOW()), updated_at = NOW()
            WHERE id = ? AND driver_id = ? AND status = 'scheduled'
        ");
        $stmt->execute([$missionId, $driverId]);
        return $stmt->rowCount() > 0;
    }

    public static function completeMission(PDO $db, int $driverId, int $missionId): bool
    {
        $stmt = $db->prepare("
            UPDATE transport_missions
            SET status = 'completed', actual_arrival = NOW(), updated_at = NOW()
            WHERE id = ? AND driver_id = ? AND status = 'in_progress'
        ");
        $stmt->execute([$missionId, $driverId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @return array{success: bool, error?: string, parcel_id?: int}
     */
    public static function updateParcelStatus(
        PDO $db,
        int $driverId,
        string $tracking,
        string $newStatus,
        ?string $notes = null
    ): array {
        $parcel = self::findParcelForDriver($db, $driverId, $tracking);
        if (!$parcel) {
            return ['success' => false, 'error' => 'Parcel not found or not assigned to you'];
        }

        $allowed = ['in_transit', 'out_for_delivery', 'delivered', 'returned'];
        if (!in_array($newStatus, $allowed, true)) {
            return ['success' => false, 'error' => 'Invalid status'];
        }

        if ($newStatus === 'delivered') {
            return ['success' => false, 'error' => 'Use delivery proof endpoint for delivered status'];
        }

        try {
            $db->beginTransaction();

            $upd = $db->prepare('UPDATE parcels SET status = ?, updated_at = NOW() WHERE id = ?');
            $upd->execute([$newStatus, $parcel['id']]);

            $hist = $db->prepare("
                INSERT INTO parcel_tracking_history (parcel_id, handled_by, status, notes)
                VALUES (?, ?, ?, ?)
            ");
            $hist->execute([
                $parcel['id'],
                $driverId,
                $newStatus,
                $notes ?? 'Updated via Driver Portal',
            ]);

            if ($newStatus === 'out_for_delivery') {
                $mp = $db->prepare("
                    UPDATE mission_parcels SET status = 'loaded', loaded_at = COALESCE(loaded_at, NOW()), loaded_by = ?
                    WHERE mission_id = ? AND parcel_id = ?
                ");
                $mp->execute([$driverId, $parcel['mission_id'], $parcel['id']]);
            }

            $db->commit();
            return ['success' => true, 'parcel_id' => (int) $parcel['id']];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return ['success' => false, 'error' => 'Database error'];
        }
    }

    public static function loadParcel(PDO $db, int $driverId, string $tracking, int $missionId): array
    {
        $parcel = self::findParcelForDriver($db, $driverId, $tracking);
        if (!$parcel || (int) $parcel['mission_id'] !== $missionId) {
            return ['success' => false, 'error' => 'Parcel not on your mission'];
        }

        try {
            $stmt = $db->prepare("
                UPDATE mission_parcels
                SET status = 'loaded', loaded_at = NOW(), loaded_by = ?
                WHERE mission_id = ? AND parcel_id = ?
            ");
            $stmt->execute([$driverId, $missionId, $parcel['id']]);

            $upd = $db->prepare("UPDATE parcels SET status = 'in_transit', updated_at = NOW() WHERE id = ?");
            $upd->execute([$parcel['id']]);

            return ['success' => true, 'parcel_id' => (int) $parcel['id']];
        } catch (Throwable) {
            return ['success' => false, 'error' => 'Database error'];
        }
    }

    /**
     * @param array{recipient_name: string, notes?: string, latitude?: float|null, longitude?: float|null} $data
     * @param array{signature?: array, photo?: array}|null $files
     */
    public static function deliverParcel(PDO $db, int $driverId, string $tracking, array $data, ?array $files = null): array
    {
        $parcel = self::findParcelForDriver($db, $driverId, $tracking);
        if (!$parcel) {
            return ['success' => false, 'error' => 'Parcel not found or not assigned to you'];
        }

        if ($parcel['status'] === 'delivered') {
            return ['success' => false, 'error' => 'Parcel already delivered'];
        }

        $settings = self::deliverySettings($db);
        $recipientName = trim($data['recipient_name'] ?? $parcel['receiver_name'] ?? '');
        if ($recipientName === '') {
            return ['success' => false, 'error' => 'recipient_name is required'];
        }

        $signaturePath = null;
        $photoPath = null;

        if ($settings['require_signature']) {
            $sig = self::saveProofFile($files['signature'] ?? null, 'signatures', (int) $parcel['id'], ['png', 'jpg', 'jpeg', 'webp']);
            if (!$sig['success']) {
                return $sig;
            }
            $signaturePath = $sig['path'];
        }

        if ($settings['require_photo']) {
            $photo = self::saveProofFile($files['photo'] ?? null, 'photos', (int) $parcel['id'], ['jpg', 'jpeg', 'png', 'webp']);
            if (!$photo['success']) {
                return $photo;
            }
            $photoPath = $photo['path'];
        }

        $latitude = isset($data['latitude']) ? filter_var($data['latitude'], FILTER_VALIDATE_FLOAT) : null;
        $longitude = isset($data['longitude']) ? filter_var($data['longitude'], FILTER_VALIDATE_FLOAT) : null;
        $notes = trim($data['notes'] ?? '');

        try {
            $db->beginTransaction();

            $existing = $db->prepare('SELECT id FROM delivery_proofs WHERE parcel_id = ? LIMIT 1');
            $existing->execute([$parcel['id']]);
            if ($existing->fetch()) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Delivery proof already exists'];
            }

            $ins = $db->prepare("
                INSERT INTO delivery_proofs (
                    parcel_id, recipient_name, signature_path, photo_path,
                    latitude, longitude, delivered_by, notes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $ins->execute([
                $parcel['id'],
                $recipientName,
                $signaturePath,
                $photoPath,
                $latitude !== false ? $latitude : null,
                $longitude !== false ? $longitude : null,
                $driverId,
                $notes !== '' ? $notes : null,
            ]);

            $upd = $db->prepare("
                UPDATE parcels SET status = 'delivered', delivered_at = NOW(), updated_at = NOW()
                WHERE id = ?
            ");
            $upd->execute([$parcel['id']]);

            $hist = $db->prepare("
                INSERT INTO parcel_tracking_history (parcel_id, handled_by, status, notes)
                VALUES (?, ?, 'delivered', ?)
            ");
            $hist->execute([$parcel['id'], $driverId, $notes !== '' ? $notes : 'Delivered with proof']);

            $mp = $db->prepare("
                UPDATE mission_parcels
                SET status = 'unloaded', unloaded_at = NOW()
                WHERE mission_id = ? AND parcel_id = ?
            ");
            $mp->execute([$parcel['mission_id'], $parcel['id']]);

            $db->commit();

            return [
                'success' => true,
                'parcel_id' => (int) $parcel['id'],
                'tracking_number' => $parcel['tracking_number'],
                'delivered_at' => date('c'),
                'delivery_proof' => [
                    'recipient_name' => $recipientName,
                    'signature_path' => $signaturePath,
                    'photo_path' => $photoPath,
                ],
            ];
        } catch (Throwable) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return ['success' => false, 'error' => 'Database error'];
        }
    }

    /**
     * @param array<string, mixed>|null $file $_FILES entry or synthetic from base64
     * @param list<string> $allowedExt
     * @return array{success: bool, path?: string, error?: string}
     */
    private static function saveProofFile(?array $file, string $subdir, int $parcelId, array $allowedExt): array
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['success' => false, 'error' => "Missing required file for {$subdir}"];
        }

        $baseDir = dirname(__DIR__, 2) . '/storage/uploads/delivery_proofs/' . $subdir . '/';
        if (!is_dir($baseDir)) {
            mkdir($baseDir, 0775, true);
        }

        if (!empty($file['base64'])) {
            return self::saveBase64Image($file['base64'], $baseDir, $subdir, $parcelId, $allowedExt);
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Upload failed'];
        }

        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            return ['success' => false, 'error' => 'Invalid file type'];
        }

        $filename = 'parcel_' . $parcelId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $dest = $baseDir . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['success' => false, 'error' => 'Failed to save file'];
        }

        return ['success' => true, 'path' => 'storage/uploads/delivery_proofs/' . $subdir . '/' . $filename];
    }

    /** @param list<string> $allowedExt */
    private static function saveBase64Image(string $dataUrl, string $baseDir, string $subdir, int $parcelId, array $allowedExt): array
    {
        if (!preg_match('#^data:image/(png|jpeg|jpg|webp);base64,#i', $dataUrl, $m)) {
            return ['success' => false, 'error' => 'Invalid signature image'];
        }

        $ext = $m[1] === 'jpeg' ? 'jpg' : strtolower($m[1]);
        if (!in_array($ext, $allowedExt, true)) {
            return ['success' => false, 'error' => 'Invalid image type'];
        }

        $raw = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $dataUrl), true);
        if ($raw === false || strlen($raw) > 5_000_000) {
            return ['success' => false, 'error' => 'Invalid image data'];
        }

        $filename = 'parcel_' . $parcelId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $dest = $baseDir . $filename;
        if (file_put_contents($dest, $raw) === false) {
            return ['success' => false, 'error' => 'Failed to save file'];
        }

        return ['success' => true, 'path' => 'storage/uploads/delivery_proofs/' . $subdir . '/' . $filename];
    }
}
