<?php

declare(strict_types=1);

namespace App\Auth;

final class AuthenticatedUser
{
    public function __construct(
        public int $id,
        public int $roleId,
        public string $roleSlug,
        public string $name,
        public ?int $agencyId,
        public string $locale = 'fr',
    ) {}

    /** @param array<string, mixed> $session */
    public static function fromSession(array $session): ?self
    {
        if (empty($session['user_id'])) {
            return null;
        }

        return new self(
            id: (int) $session['user_id'],
            roleId: (int) ($session['role_id'] ?? 0),
            roleSlug: (string) ($session['role_slug'] ?? $session['role'] ?? ''),
            name: (string) ($session['name'] ?? 'User'),
            agencyId: isset($session['agency_id']) ? (int) $session['agency_id'] : null,
            locale: (string) ($session['locale'] ?? 'fr'),
        );
    }

    /** @param array<string, mixed> $row */
    public static function fromDatabaseRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            roleId: (int) $row['role_id'],
            roleSlug: (string) ($row['role_name'] ?? $row['role_slug'] ?? $row['role'] ?? ''),
            name: trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
            agencyId: isset($row['agency_id']) ? (int) $row['agency_id'] : null,
            locale: (string) ($row['locale'] ?? 'fr'),
        );
    }

    /** @return array<string, mixed> */
    public function toSessionPayload(): array
    {
        return [
            'user_id'   => $this->id,
            'role_id'   => $this->roleId,
            'role'      => $this->roleSlug,
            'role_slug' => $this->roleSlug,
            'name'      => $this->name,
            'agency_id' => $this->agencyId,
            'locale'    => $this->locale,
        ];
    }
}
