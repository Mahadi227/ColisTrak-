<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$db = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;

if ($method === 'POST' && isset($input['email'], $input['password'])) {
    $auth = new Auth();
    $result = $auth->login(trim((string) $input['email']), (string) $input['password']);
    if (!$result['success']) {
        comm_api_json(401, ['success' => false, 'error' => $result['message_key'] ?? 'invalid_credentials']);
    }

    $userId = (int) ($_SESSION['user_id'] ?? 0);
    $stmt = $db->prepare('SELECT id, agency_id, first_name, last_name, email FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

    $tokens = JwtAuth::issueTokenPair([
        'id' => $userId,
        'role_slug' => $_SESSION['role_slug'] ?? $_SESSION['role'] ?? '',
        'agency_id' => $_SESSION['agency_id'] ?? null,
    ]);

    comm_api_json(200, [
        'success' => true,
        'data' => [
            'user' => [
                'id' => $userId,
                'name' => (string) ($_SESSION['name'] ?? ''),
                'email' => (string) ($user['email'] ?? ''),
                'role' => (string) ($_SESSION['role_slug'] ?? ''),
                'agency_id' => isset($user['agency_id']) ? (int) $user['agency_id'] : null,
            ],
            'tokens' => $tokens,
        ],
    ]);
}

if ($method === 'POST' && isset($input['refresh_token'])) {
    $payload = JwtAuth::decode((string) $input['refresh_token']);
    if (!$payload || ($payload['type'] ?? '') !== 'refresh' || empty($payload['sub'])) {
        comm_api_json(401, ['success' => false, 'error' => 'invalid_refresh_token']);
    }

    $userId = (int) $payload['sub'];
    $stmt = $db->prepare('
        SELECT u.id, u.agency_id, r.name AS role_name
        FROM users u JOIN roles r ON r.id = u.role_id
        WHERE u.id = ? AND u.status = \'active\' LIMIT 1
    ');
    $stmt->execute([$userId]);
    $user = $stmt->fetch(\PDO::FETCH_ASSOC);
    if (!$user) {
        comm_api_json(401, ['success' => false, 'error' => 'invalid_refresh_token']);
    }

    $tokens = JwtAuth::issueTokenPair([
        'id' => $userId,
        'role_slug' => (string) $user['role_name'],
        'agency_id' => $user['agency_id'] ?? null,
    ]);

    comm_api_json(200, ['success' => true, 'data' => ['tokens' => $tokens]]);
}

$ctx = comm_api_require_auth($db);

if ($method === 'GET' && ($_GET['action'] ?? '') === 'me') {
    $stmt = $db->prepare('
        SELECT u.id, u.email, u.first_name, u.last_name, u.phone, u.agency_id, r.name AS role_name
        FROM users u JOIN roles r ON r.id = u.role_id
        WHERE u.id = ? LIMIT 1
    ');
    $stmt->execute([$ctx['user_id']]);
    $user = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
    comm_api_json(200, [
        'success' => true,
        'data' => [
            'id' => (int) $user['id'],
            'email' => (string) ($user['email'] ?? ''),
            'name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
            'phone' => (string) ($user['phone'] ?? ''),
            'role' => (string) ($user['role_name'] ?? ''),
            'agency_id' => isset($user['agency_id']) ? (int) $user['agency_id'] : null,
        ],
    ]);
}

if ($method === 'GET') {
    $wsToken = JwtAuth::issueWsTicket($ctx['user_id'], 60);
    comm_api_json(200, [
        'success' => true,
        'data' => [
            'ws_token' => $wsToken,
            'expires_in' => 60,
            'ws_url' => ($_ENV['COMM_WS_URL'] ?? null) ?: 'ws://localhost:8090',
        ],
    ]);
}

comm_api_json(405, ['success' => false, 'error' => 'method_not_allowed']);
