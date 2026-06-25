<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/AdminSchema.php';
require_once __DIR__ . '/../../app/Services/SettingsSchema.php';
require_once __DIR__ . '/../includes/admin_layout.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

Auth::requireLogin();

if (!admin_can_manage_settings()) {
    settings_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
}

$db = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;
$userId = (int) ($_SESSION['user_id'] ?? 0);
$locale = admin_locale();

function settings_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** @param array<string, string> $settings */
function settings_api_update_batch(PDO $db, int $userId, array $settings): void
{
    $allowed = settings_schema_defaults();
    $stmt = $db->prepare('
        UPDATE system_settings
        SET setting_value = ?, updated_by = ?
        WHERE setting_key = ?
    ');
    $stmtCheck = $db->prepare('SELECT setting_value, is_encrypted FROM system_settings WHERE setting_key = ? LIMIT 1');

    foreach ($settings as $key => $value) {
        $key = trim((string) $key);
        if ($key === '' || !isset($allowed[$key])) {
            continue;
        }

        $stmtCheck->execute([$key]);
        $old = $stmtCheck->fetch();
        if (!$old) {
            continue;
        }

        if ((bool) $old['is_encrypted'] && ($value === '' || $value === '********')) {
            continue;
        }

        $stmt->execute([(string) $value, $userId, $key]);

        admin_schema_log_audit(
            $db,
            $userId,
            isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null,
            'settings.updated',
            'system_setting',
            0,
            ['setting_key' => $key, 'setting_value' => $old['setting_value'] !== '' ? '[redacted]' : ''],
            ['setting_key' => $key, 'setting_value' => (bool) $old['is_encrypted'] ? '[redacted]' : $value]
        );
    }

    admin_schema_log_activity($db, $userId, 'Global settings updated', 'info', ['keys' => array_keys($settings)]);
}

try {
    settings_schema_ensure_seeded($db);

    if ($method === 'GET' && $action === 'list') {
        $sections = settings_schema_build_sections($db, $locale);
        $previewValues = [];
        foreach ($sections as $section) {
            foreach ($section['fields'] as $field) {
                if ($field['value'] !== '********') {
                    $previewValues[$field['key']] = $field['value'];
                }
            }
        }

        settings_api_json(200, [
            'success' => true,
            'sections' => $sections,
            'tracking_preview' => settings_schema_tracking_preview($previewValues),
        ]);
    }

    if ($method === 'GET' && $action === 'preview_tracking') {
        $previewValues = [];
        foreach ($input as $key => $value) {
            if (is_string($key) && str_starts_with($key, 'tracking.')) {
                $previewValues[$key] = (string) $value;
            }
        }
        settings_api_json(200, [
            'success' => true,
            'preview' => settings_schema_tracking_preview($previewValues),
        ]);
    }

    if ($method === 'POST' && $action === 'update_group') {
        $group = trim((string) ($input['group'] ?? ''));
        $settings = $input['settings'] ?? [];
        if ($group === '' || !is_array($settings)) {
            settings_api_json(400, ['success' => false, 'error' => 'Invalid payload']);
        }

        $schema = settings_schema_definition();
        if (!isset($schema[$group])) {
            settings_api_json(400, ['success' => false, 'error' => 'Unknown settings group']);
        }

        $allowedKeys = array_keys($schema[$group]['fields']);
        $filtered = [];
        foreach ($settings as $key => $value) {
            if (in_array($key, $allowedKeys, true)) {
                $filtered[$key] = (string) $value;
            }
        }

        if ($filtered === []) {
            settings_api_json(400, ['success' => false, 'error' => 'No valid settings to update']);
        }

        settings_api_update_batch($db, $userId, $filtered);

        $sections = settings_schema_build_sections($db, $locale);
        $previewValues = [];
        foreach ($sections as $section) {
            foreach ($section['fields'] as $field) {
                if ($field['value'] !== '********') {
                    $previewValues[$field['key']] = $field['value'];
                }
            }
        }

        settings_api_json(200, [
            'success' => true,
            'sections' => $sections,
            'tracking_preview' => settings_schema_tracking_preview($previewValues),
        ]);
    }

    if ($method === 'POST' && $action === 'update') {
        $key = trim((string) ($input['setting_key'] ?? ''));
        $value = (string) ($input['setting_value'] ?? '');
        if ($key === '' || !isset(settings_schema_defaults()[$key])) {
            settings_api_json(400, ['success' => false, 'error' => 'Setting key required']);
        }

        settings_api_update_batch($db, $userId, [$key => $value]);
        settings_api_json(200, ['success' => true]);
    }

    settings_api_json(400, ['success' => false, 'error' => 'Unknown action']);
} catch (PDOException $e) {
    error_log('settings_manager: ' . $e->getMessage());
    settings_api_json(500, ['success' => false, 'error' => 'Settings operation failed']);
}
