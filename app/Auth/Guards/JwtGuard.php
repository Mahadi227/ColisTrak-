<?php

declare(strict_types=1);

namespace App\Auth\Guards;

use App\Auth\AuthenticatedUser;
use App\Core\JwtAuth;
use PDO;

final class JwtGuard implements GuardInterface
{
    public function __construct(private PDO $db) {}

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function user(): ?AuthenticatedUser
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/Bearer\s+(\S+)/i', $header, $matches)) {
            return null;
        }

        $payload = JwtAuth::decode($matches[1]);
        if (!$payload || ($payload['type'] ?? 'access') !== 'access' || empty($payload['sub'])) {
            return null;
        }

        $userId = (int) $payload['sub'];
        $stmt = $this->db->prepare('
            SELECT u.id, u.role_id, u.agency_id, u.first_name, u.last_name, u.locale, r.name AS role_name
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.id = ? AND u.status = \'active\'
            LIMIT 1
        ');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? AuthenticatedUser::fromDatabaseRow($row) : null;
    }
}
