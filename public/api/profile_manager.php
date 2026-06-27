<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Services/AdminSchema.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$API_SECURITY = ['auth' => true, 'rate_limit' => 'api', 'csrf' => true];
require_once __DIR__ . '/_api_bootstrap.php';

$db = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;
$userId = (int) ($_SESSION['user_id'] ?? 0);

function profile_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function profile_api_fetch(PDO $db, int $userId): ?array
{
    $hasLocale = admin_schema_has_column($db, 'users', 'locale');
    $select = 'u.id, u.first_name, u.last_name, u.email, u.phone, u.status, u.last_login_at, u.created_at, u.agency_id,
               r.name AS role_name, a.name AS agency_name';
    if ($hasLocale) {
        $select .= ', u.locale';
    }

    $stmt = $db->prepare("
        SELECT {$select}
        FROM users u
        JOIN roles r ON u.role_id = r.id
        LEFT JOIN agencies a ON u.agency_id = a.id
        WHERE u.id = ?
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    if (!$hasLocale) {
        $row['locale'] = $_SESSION['locale'] ?? 'fr';
    }

    return $row;
}

try {
    if ($method === 'GET' && $action === 'me') {
        $profile = profile_api_fetch($db, $userId);
        if (!$profile) {
            profile_api_json(404, ['success' => false, 'error' => 'Profile not found']);
        }

        profile_api_json(200, ['success' => true, 'profile' => $profile]);
    }

    if ($method === 'POST' && $action === 'update') {
        $profile = profile_api_fetch($db, $userId);
        if (!$profile) {
            profile_api_json(404, ['success' => false, 'error' => 'Profile not found']);
        }

        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName = trim((string) ($input['last_name'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $locale = trim((string) ($input['locale'] ?? ''));

        if ($firstName === '' || $lastName === '') {
            profile_api_json(400, ['success' => false, 'error' => 'First and last name are required']);
        }

        if ($locale !== '' && !in_array($locale, ['fr', 'en'], true)) {
            profile_api_json(400, ['success' => false, 'error' => 'Invalid locale']);
        }

        $sets = ['first_name = ?', 'last_name = ?', 'phone = ?'];
        $params = [$firstName, $lastName, $phone !== '' ? $phone : null];

        if (admin_schema_has_column($db, 'users', 'locale') && $locale !== '') {
            $sets[] = 'locale = ?';
            $params[] = $locale;
            $_SESSION['locale'] = $locale;
        }

        $params[] = $userId;
        $stmt = $db->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?');
        $stmt->execute($params);

        $_SESSION['name'] = $firstName . ' ' . $lastName;

        admin_schema_log_activity($db, $userId, 'Profile updated', 'info', ['fields' => ['first_name', 'last_name', 'phone', 'locale']]);
        admin_schema_log_audit(
            $db,
            $userId,
            isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null,
            'profile.updated',
            'user',
            $userId,
            ['first_name' => $profile['first_name'], 'last_name' => $profile['last_name'], 'phone' => $profile['phone']],
            ['first_name' => $firstName, 'last_name' => $lastName, 'phone' => $phone !== '' ? $phone : null]
        );

        profile_api_json(200, ['success' => true, 'profile' => profile_api_fetch($db, $userId)]);
    }

    if ($method === 'POST' && $action === 'change_password') {
        $current = (string) ($input['current_password'] ?? '');
        $newPassword = (string) ($input['new_password'] ?? '');
        $confirm = (string) ($input['confirm_password'] ?? '');

        if ($current === '' || $newPassword === '') {
            profile_api_json(400, ['success' => false, 'error' => 'Current and new password are required']);
        }

        if (strlen($newPassword) < 8) {
            profile_api_json(400, ['success' => false, 'error' => 'Password must be at least 8 characters']);
        }

        if ($newPassword !== $confirm) {
            profile_api_json(400, ['success' => false, 'error' => 'Password confirmation does not match']);
        }

        $stmt = $db->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $hash = $stmt->fetchColumn();
        if (!$hash || !password_verify($current, (string) $hash)) {
            profile_api_json(400, ['success' => false, 'error' => 'Current password is incorrect']);
        }

        $stmt = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);

        admin_schema_log_activity($db, $userId, 'Password changed', 'warning');
        admin_schema_log_audit($db, $userId, isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null, 'profile.password_changed', 'user', $userId);

        profile_api_json(200, ['success' => true]);
    }

    profile_api_json(400, ['success' => false, 'error' => 'Unknown action']);
} catch (PDOException $e) {
    error_log('profile_manager: ' . $e->getMessage());
    profile_api_json(500, ['success' => false, 'error' => 'Profile operation failed']);
}
