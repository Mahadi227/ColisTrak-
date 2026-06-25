<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CallService.php';
require_once __DIR__ . '/CommPermission.php';
require_once __DIR__ . '/../AdminSchema.php';

final class RecordingService
{
    private static bool $ready = false;

    public static function ensureTables(\PDO $db): void
    {
        if (self::$ready) {
            return;
        }

        CallService::ensurePhase2($db);
        $migration = dirname(__DIR__, 3) . '/database/migrations/018_comm_recordings.sql';
        if (is_readable($migration)) {
            $sql = file_get_contents($migration);
            if ($sql !== false) {
                foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
                    if ($statement === '' || str_starts_with($statement, '--')) {
                        continue;
                    }
                    try {
                        $db->exec($statement);
                    } catch (\PDOException) {
                    }
                }
            }
        }

        admin_schema_forget_table_cache('comm_call_recordings');
        self::$ready = true;
    }

    public static function isEnabled(\PDO $db): bool
    {
        $settings = self::loadSettings($db);

        return (string) ($settings['webrtc.recording_enabled'] ?? '1') === '1';
    }

    /**
     * @param array<string, mixed> $file
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function saveUpload(
        \PDO $db,
        int $callId,
        int $userId,
        array $file,
        ?int $durationSec = null
    ): array {
        self::ensureTables($db);

        if (!self::isEnabled($db)) {
            return ['success' => false, 'error' => 'recording_disabled'];
        }

        if (!self::userCanAccessCall($db, $callId, $userId)) {
            return ['success' => false, 'error' => 'forbidden'];
        }

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'upload_failed'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['success' => false, 'error' => 'upload_failed'];
        }

        $mime = (string) ($file['type'] ?? 'video/webm');
        $ext = str_contains($mime, 'audio') ? 'webm' : 'webm';
        $dir = dirname(__DIR__, 3) . '/storage/uploads/comm/recordings/' . date('Y/m');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['success' => false, 'error' => 'upload_failed'];
        }

        $filename = 'call_' . $callId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $absolute = $dir . '/' . $filename;
        if (!move_uploaded_file($tmp, $absolute)) {
            return ['success' => false, 'error' => 'upload_failed'];
        }

        $relative = 'comm/recordings/' . date('Y/m') . '/' . $filename;
        $hash = hash_file('sha256', $absolute) ?: null;
        $size = filesize($absolute) ?: null;
        $retentionDays = max(7, (int) (self::loadSettings($db)['comm.recording_retention_days'] ?? 90));
        $retentionUntil = date('Y-m-d', strtotime('+' . $retentionDays . ' days'));

        $stmt = $db->prepare('
            INSERT INTO comm_call_recordings
                (call_id, recorded_by, storage_path, mime_type, duration_sec, file_size, sha256, retention_until)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $callId,
            $userId,
            $relative,
            $mime,
            $durationSec,
            $size,
            $hash,
            $retentionUntil,
        ]);

        $recordingId = (int) $db->lastInsertId();

        if (admin_schema_has_column($db, 'comm_calls', 'recording_id')) {
            $db->prepare('UPDATE comm_calls SET recording_id = ? WHERE id = ?')->execute([$recordingId, $callId]);
        }

        return [
            'success' => true,
            'data' => [
                'id' => $recordingId,
                'call_id' => $callId,
                'duration_sec' => $durationSec,
                'mime_type' => $mime,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function listForUser(
        \PDO $db,
        int $userId,
        string $roleSlug,
        ?int $agencyId,
        int $limit = 50
    ): array {
        self::ensureTables($db);

        if (!admin_schema_has_table($db, 'comm_call_recordings')) {
            return [];
        }

        $canViewAll = CommPermission::hasNamed($db, $userId, $roleSlug, 'comm.recordings.view')
            || in_array($roleSlug, ['super_admin', 'admin', 'manager'], true);

        if ($canViewAll) {
            $stmt = $db->prepare('
                SELECT r.*, c.call_type, c.initiator_id, c.callee_id,
                       ui.first_name AS i_first, ui.last_name AS i_last,
                       uc.first_name AS c_first, uc.last_name AS c_last,
                       ur.first_name AS rec_first, ur.last_name AS rec_last
                FROM comm_call_recordings r
                JOIN comm_calls c ON c.id = r.call_id
                LEFT JOIN users ui ON ui.id = c.initiator_id
                LEFT JOIN users uc ON uc.id = c.callee_id
                LEFT JOIN users ur ON ur.id = r.recorded_by
                ORDER BY r.created_at DESC
                LIMIT ' . (int) $limit . '
            ');
            $stmt->execute();
        } else {
            $stmt = $db->prepare('
                SELECT r.*, c.call_type, c.initiator_id, c.callee_id,
                       ui.first_name AS i_first, ui.last_name AS i_last,
                       uc.first_name AS c_first, uc.last_name AS c_last,
                       ur.first_name AS rec_first, ur.last_name AS rec_last
                FROM comm_call_recordings r
                JOIN comm_calls c ON c.id = r.call_id
                LEFT JOIN users ui ON ui.id = c.initiator_id
                LEFT JOIN users uc ON uc.id = c.callee_id
                LEFT JOIN users ur ON ur.id = r.recorded_by
                WHERE r.recorded_by = ? OR c.initiator_id = ? OR c.callee_id = ?
                ORDER BY r.created_at DESC
                LIMIT ' . (int) $limit . '
            ');
            $stmt->execute([$userId, $userId, $userId]);
        }

        $mediaBase = \Auth::url('api/v1/comm.php?action=recording_media');

        return array_map(static function (array $row) use ($userId, $mediaBase): array {
            $isOut = (int) ($row['initiator_id'] ?? 0) === $userId;
            $peerFirst = $isOut ? ($row['c_first'] ?? '') : ($row['i_first'] ?? '');
            $peerLast = $isOut ? ($row['c_last'] ?? '') : ($row['i_last'] ?? '');

            return [
                'id' => (int) $row['id'],
                'call_id' => (int) $row['call_id'],
                'call_type' => (string) ($row['call_type'] ?? 'audio'),
                'peer_name' => trim($peerFirst . ' ' . $peerLast),
                'recorded_by' => trim(($row['rec_first'] ?? '') . ' ' . ($row['rec_last'] ?? '')),
                'duration_sec' => isset($row['duration_sec']) ? (int) $row['duration_sec'] : null,
                'file_size' => isset($row['file_size']) ? (int) $row['file_size'] : null,
                'mime_type' => (string) ($row['mime_type'] ?? 'video/webm'),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'media_url' => $mediaBase . '&id=' . (int) $row['id'],
            ];
        }, $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }

    /** @return array<string, mixed>|null */
    public static function getForMedia(\PDO $db, int $recordingId, int $userId, string $roleSlug): ?array
    {
        self::ensureTables($db);

        $stmt = $db->prepare('
            SELECT r.*, c.initiator_id, c.callee_id
            FROM comm_call_recordings r
            JOIN comm_calls c ON c.id = r.call_id
            WHERE r.id = ?
            LIMIT 1
        ');
        $stmt->execute([$recordingId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $canViewAll = CommPermission::hasNamed($db, $userId, $roleSlug, 'comm.recordings.view')
            || in_array($roleSlug, ['super_admin', 'admin', 'manager'], true);

        if (!$canViewAll
            && $userId !== (int) $row['recorded_by']
            && $userId !== (int) $row['initiator_id']
            && $userId !== (int) $row['callee_id']) {
            return null;
        }

        return $row;
    }

    public static function absolutePath(string $relativePath): string
    {
        $relativePath = ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');

        return dirname(__DIR__, 3) . '/storage/uploads/' . $relativePath;
    }

    private static function userCanAccessCall(\PDO $db, int $callId, int $userId): bool
    {
        $stmt = $db->prepare('SELECT initiator_id, callee_id FROM comm_calls WHERE id = ? LIMIT 1');
        $stmt->execute([$callId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }

        return $userId === (int) $row['initiator_id'] || $userId === (int) ($row['callee_id'] ?? 0);
    }

    /** @return array<string, string> */
    private static function loadSettings(\PDO $db): array
    {
        $keys = ['webrtc.recording_enabled', 'comm.recording_retention_days'];
        $out = ['webrtc.recording_enabled' => '1', 'comm.recording_retention_days' => '90'];
        if (!admin_schema_has_table($db, 'system_settings')) {
            return $out;
        }
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ({$placeholders})");
        $stmt->execute($keys);
        foreach ($stmt->fetchAll(\PDO::FETCH_KEY_PAIR) ?: [] as $k => $v) {
            $out[(string) $k] = trim((string) $v);
        }

        return $out;
    }
}
