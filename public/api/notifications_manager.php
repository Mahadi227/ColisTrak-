<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/AdminSchema.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/_admin_guard.php';

$db = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;
$userId = (int) ($_SESSION['user_id'] ?? 0);

function notifications_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function notifications_api_has_column(PDO $db, string $column): bool
{
    return admin_schema_has_column($db, 'notifications', $column);
}

function notifications_api_select_columns(PDO $db): string
{
    $parts = ['n.id', 'n.title', 'n.message', 'n.is_read', 'n.created_at'];

    if (notifications_api_has_column($db, 'channel')) {
        $parts[] = 'n.channel';
    }
    if (notifications_api_has_column($db, 'notifiable_type')) {
        $parts[] = 'n.notifiable_type';
        $parts[] = 'n.notifiable_id';
    }
    if (notifications_api_has_column($db, 'type')) {
        $parts[] = 'n.type';
    }
    if (notifications_api_has_column($db, 'read_at')) {
        $parts[] = 'n.read_at';
    }

    return implode(', ', $parts);
}

function notifications_api_category(array $row): string
{
    $raw = strtolower(trim((string) ($row['notifiable_type'] ?? $row['type'] ?? 'system')));

    if (in_array($raw, ['parcel', 'parcels', 'colis'], true)) {
        return 'parcel';
    }
    if (in_array($raw, ['mission', 'missions', 'transport'], true)) {
        return 'mission';
    }
    if (in_array($raw, ['payment', 'payments', 'paiement'], true)) {
        return 'payment';
    }

    return 'system';
}

function notifications_api_enrich_row(array $row): array
{
    $row['category'] = notifications_api_category($row);
    $row['is_read'] = (int) ($row['is_read'] ?? 0);

    return $row;
}

function notifications_api_category_sql(PDO $db, string $category): string
{
    if (!notifications_api_has_column($db, 'notifiable_type') && !notifications_api_has_column($db, 'type')) {
        return $category === 'system' ? '1=1' : '1=0';
    }

    $typeExpr = notifications_api_has_column($db, 'notifiable_type')
        ? 'LOWER(COALESCE(n.notifiable_type, \'\'))'
        : 'LOWER(COALESCE(n.type, \'\'))';

    return match ($category) {
        'parcel' => "({$typeExpr} IN ('parcel', 'parcels', 'colis'))",
        'mission' => "({$typeExpr} IN ('mission', 'missions', 'transport'))",
        'payment' => "({$typeExpr} IN ('payment', 'payments', 'paiement'))",
        'system' => "({$typeExpr} = '' OR {$typeExpr} = 'system' OR {$typeExpr} NOT IN ('parcel', 'parcels', 'colis', 'mission', 'missions', 'transport', 'payment', 'payments', 'paiement'))",
        default => '1=1',
    };
}

function notifications_api_stats(PDO $db, int $userId): array
{
    $hasType = notifications_api_has_column($db, 'notifiable_type') || notifications_api_has_column($db, 'type');
    $typeExpr = notifications_api_has_column($db, 'notifiable_type')
        ? 'LOWER(COALESCE(notifiable_type, \'\'))'
        : 'LOWER(COALESCE(type, \'\'))';

    $sql = 'SELECT COUNT(*) AS total,
                   COALESCE(SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END), 0) AS unread,
                   COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END), 0) AS today';

    if ($hasType) {
        $sql .= ",
                   COALESCE(SUM(CASE WHEN {$typeExpr} IN ('parcel', 'parcels', 'colis') THEN 1 ELSE 0 END), 0) AS parcels,
                   COALESCE(SUM(CASE WHEN {$typeExpr} IN ('mission', 'missions', 'transport') THEN 1 ELSE 0 END), 0) AS missions,
                   COALESCE(SUM(CASE WHEN {$typeExpr} IN ('payment', 'payments', 'paiement') THEN 1 ELSE 0 END), 0) AS payments,
                   COALESCE(SUM(CASE WHEN {$typeExpr} = '' OR {$typeExpr} = 'system'
                       OR {$typeExpr} NOT IN ('parcel', 'parcels', 'colis', 'mission', 'missions', 'transport', 'payment', 'payments', 'paiement')
                       THEN 1 ELSE 0 END), 0) AS system";
    } else {
        $sql .= ', 0 AS parcels, 0 AS missions, 0 AS payments, COUNT(*) AS system';
    }

    $sql .= ' FROM notifications WHERE user_id = ?';

    $stmt = $db->prepare($sql);
    $stmt->execute([$userId]);
    $row = $stmt->fetch() ?: [];

    return [
        'total' => (int) ($row['total'] ?? 0),
        'unread' => (int) ($row['unread'] ?? 0),
        'today' => (int) ($row['today'] ?? 0),
        'parcels' => (int) ($row['parcels'] ?? 0),
        'missions' => (int) ($row['missions'] ?? 0),
        'payments' => (int) ($row['payments'] ?? 0),
        'system' => (int) ($row['system'] ?? 0),
    ];
}

function notifications_api_seed_welcome(PDO $db, int $userId): void
{
    if (!admin_schema_has_table($db, 'notifications')) {
        return;
    }

    $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ?');
    $stmt->execute([$userId]);
    if ((int) $stmt->fetchColumn() > 0) {
        return;
    }

    $columns = ['user_id', 'title', 'message', 'is_read'];
    $values = [
        $userId,
        'Bienvenue sur ColisTrak',
        'Votre centre de notifications est prêt. Les alertes système et mises à jour opérationnelles apparaîtront ici.',
        0,
    ];

    if (notifications_api_has_column($db, 'channel')) {
        $columns[] = 'channel';
        $values[] = 'internal';
    }
    if (notifications_api_has_column($db, 'notifiable_type')) {
        $columns[] = 'notifiable_type';
        $values[] = 'system';
    } elseif (notifications_api_has_column($db, 'type')) {
        $columns[] = 'type';
        $values[] = 'system';
    }

    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $columnList = implode(', ', $columns);
    $stmt = $db->prepare("INSERT INTO notifications ({$columnList}) VALUES ({$placeholders})");
    $stmt->execute($values);
}

function notifications_api_fetch_one(PDO $db, int $userId, int $id): ?array
{
    $sql = 'SELECT ' . notifications_api_select_columns($db) . '
            FROM notifications n
            WHERE n.id = ? AND n.user_id = ?
            LIMIT 1';
    $stmt = $db->prepare($sql);
    $stmt->execute([$id, $userId]);
    $row = $stmt->fetch();

    return $row ? notifications_api_enrich_row($row) : null;
}

try {
    if (!admin_schema_has_table($db, 'notifications')) {
        notifications_api_json(200, [
            'success' => true,
            'notifications' => [],
            'unread' => 0,
            'stats' => notifications_api_stats($db, $userId),
        ]);
    }

    if ($method === 'GET' && $action === 'unread_count') {
        $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        notifications_api_json(200, ['success' => true, 'unread' => (int) $stmt->fetchColumn()]);
    }

    if ($method === 'GET' && $action === 'get') {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0) {
            notifications_api_json(400, ['success' => false, 'error' => 'Notification ID required']);
        }

        $row = notifications_api_fetch_one($db, $userId, $id);
        if ($row === null) {
            notifications_api_json(404, ['success' => false, 'error' => 'Notification not found']);
        }

        notifications_api_json(200, ['success' => true, 'notification' => $row]);
    }

    if ($method === 'GET' && $action === 'list') {
        notifications_api_seed_welcome($db, $userId);

        $filter = (string) ($_GET['filter'] ?? 'all');
        $query = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT ' . notifications_api_select_columns($db) . '
                FROM notifications n
                WHERE n.user_id = ?';
        $params = [$userId];

        if ($filter === 'unread') {
            $sql .= ' AND n.is_read = 0';
        } elseif ($filter !== 'all' && in_array($filter, ['parcel', 'mission', 'payment', 'system'], true)) {
            $sql .= ' AND ' . notifications_api_category_sql($db, $filter);
        }

        if ($query !== '') {
            $sql .= ' AND (n.title LIKE ? OR n.message LIKE ?)';
            $like = '%' . $query . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY n.created_at DESC LIMIT 150';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = array_map('notifications_api_enrich_row', $stmt->fetchAll() ?: []);

        notifications_api_json(200, [
            'success' => true,
            'notifications' => $rows,
            'stats' => notifications_api_stats($db, $userId),
        ]);
    }

    if ($method === 'POST' && $action === 'mark_read') {
        $id = isset($input['id']) ? (int) $input['id'] : 0;
        if ($id <= 0) {
            notifications_api_json(400, ['success' => false, 'error' => 'Notification ID required']);
        }

        if (notifications_api_has_column($db, 'read_at')) {
            $stmt = $db->prepare('UPDATE notifications SET is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE id = ? AND user_id = ?');
        } else {
            $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
        }
        $stmt->execute([$id, $userId]);

        notifications_api_json(200, [
            'success' => true,
            'notification' => notifications_api_fetch_one($db, $userId, $id),
            'stats' => notifications_api_stats($db, $userId),
        ]);
    }

    if ($method === 'POST' && $action === 'mark_unread') {
        $id = isset($input['id']) ? (int) $input['id'] : 0;
        if ($id <= 0) {
            notifications_api_json(400, ['success' => false, 'error' => 'Notification ID required']);
        }

        if (notifications_api_has_column($db, 'read_at')) {
            $stmt = $db->prepare('UPDATE notifications SET is_read = 0, read_at = NULL WHERE id = ? AND user_id = ?');
        } else {
            $stmt = $db->prepare('UPDATE notifications SET is_read = 0 WHERE id = ? AND user_id = ?');
        }
        $stmt->execute([$id, $userId]);

        notifications_api_json(200, [
            'success' => true,
            'notification' => notifications_api_fetch_one($db, $userId, $id),
            'stats' => notifications_api_stats($db, $userId),
        ]);
    }

    if ($method === 'POST' && $action === 'mark_all_read') {
        if (notifications_api_has_column($db, 'read_at')) {
            $stmt = $db->prepare('UPDATE notifications SET is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE user_id = ? AND is_read = 0');
        } else {
            $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        }
        $stmt->execute([$userId]);

        notifications_api_json(200, ['success' => true, 'stats' => notifications_api_stats($db, $userId)]);
    }

    notifications_api_json(400, ['success' => false, 'error' => 'Unknown action']);
} catch (PDOException $e) {
    error_log('notifications_manager: ' . $e->getMessage());
    notifications_api_json(500, ['success' => false, 'error' => 'Notifications operation failed']);
}
