<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../app/Core/Auth.php';
require_once __DIR__ . '/../../../app/Core/JwtAuth.php';
require_once __DIR__ . '/../../../app/Services/Communication/CommSchema.php';
require_once __DIR__ . '/../../../app/Services/Communication/CommPermission.php';
require_once __DIR__ . '/../../../app/Services/Communication/LiveKitService.php';

use App\Core\JwtAuth;
use App\Services\Communication\CommPermission;
use App\Services\Communication\CommSchema;
use App\Services\Communication\LiveKitService;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$API_SECURITY = ['auth' => false, 'rate_limit' => 'api', 'csrf' => false];
require_once __DIR__ . '/../_api_bootstrap.php';

function comm_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** @return array{user_id: int, role_slug: string, agency_id: ?int, name: string}|null */
function comm_api_authenticate(\PDO $db): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!empty($_SESSION['user_id'])) {
        return [
            'user_id' => (int) $_SESSION['user_id'],
            'role_slug' => (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? ''),
            'agency_id' => isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null,
            'name' => (string) ($_SESSION['name'] ?? 'User'),
        ];
    }

    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(\S+)/i', $header, $m)) {
        $payload = JwtAuth::decode($m[1]);
        if ($payload && ($payload['type'] ?? 'access') === 'access' && !empty($payload['sub'])) {
            $userId = (int) $payload['sub'];
            $stmt = $db->prepare('
                SELECT u.id, u.agency_id, u.first_name, u.last_name, r.name AS role_name
                FROM users u JOIN roles r ON r.id = u.role_id
                WHERE u.id = ? AND u.status = \'active\' LIMIT 1
            ');
            $stmt->execute([$userId]);
            $user = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($user) {
                return [
                    'user_id' => (int) $user['id'],
                    'role_slug' => (string) $user['role_name'],
                    'agency_id' => isset($user['agency_id']) ? (int) $user['agency_id'] : null,
                    'name' => trim($user['first_name'] . ' ' . $user['last_name']),
                ];
            }
        }
    }

    return null;
}

function comm_api_require_auth(\PDO $db): array
{
    $ctx = comm_api_authenticate($db);
    if ($ctx === null) {
        comm_api_json(401, ['success' => false, 'error' => 'unauthorized']);
    }

    CommSchema::ensureTables($db);
    if (!CommPermission::canAccess($db, $ctx['user_id'], $ctx['role_slug'])) {
        comm_api_json(403, ['success' => false, 'error' => 'forbidden']);
    }

    return $ctx;
}

/** @param array<string, mixed> $room */
function comm_api_attach_livekit_token(\PDO $db, array $room, int $userId, string $displayName): array
{
    if (($room['sfu_provider'] ?? '') !== 'livekit' || empty($room['livekit_room'])) {
        return $room;
    }

    $lk = LiveKitService::tokenForRoom($db, (string) $room['livekit_room'], $userId, $displayName);
    if ($lk['success'] && isset($lk['data'])) {
        $room['livekit_token'] = $lk['data'];
    }

    return $room;
}
