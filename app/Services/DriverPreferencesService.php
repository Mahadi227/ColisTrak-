<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Driver portal preferences — persisted in users.driver_preferences (JSON) when available.
 */
final class DriverPreferencesService
{
    private static ?bool $hasColumn = null;
    private static ?bool $hasLocaleColumn = null;

    /** @return array<string, mixed> */
    public static function defaults(): array
    {
        return [
            'gps_background' => true,
            'gps_high_accuracy' => true,
            'map_style' => 'streets',
            'map_follow' => true,
            'map_route' => true,
            'map_trails' => true,
            'map_agencies' => true,
            'nav_app' => 'ask',
            'notifications_mission' => true,
            'notifications_delivery' => true,
            'notifications_dispatch' => true,
        ];
    }

    public static function hasPreferencesColumn(\PDO $db): bool
    {
        if (self::$hasColumn !== null) {
            return self::$hasColumn;
        }
        try {
            $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'driver_preferences'");
            self::$hasColumn = (bool) $stmt->fetch();
        } catch (Throwable) {
            self::$hasColumn = false;
        }

        return self::$hasColumn;
    }

    public static function hasLocaleColumn(\PDO $db): bool
    {
        if (self::$hasLocaleColumn !== null) {
            return self::$hasLocaleColumn;
        }
        try {
            $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'locale'");
            self::$hasLocaleColumn = (bool) $stmt->fetch();
        } catch (Throwable) {
            self::$hasLocaleColumn = false;
        }

        return self::$hasLocaleColumn;
    }

    /**
     * @return array{locale: string, preferences: array<string, mixed>, profile: array<string, mixed>}
     */
    public static function getForDriver(\PDO $db, int $driverId): array
    {
        $defaults = self::defaults();
        $profile = self::fetchProfile($db, $driverId);
        $locale = in_array($profile['locale'] ?? '', ['fr', 'en'], true)
            ? (string) $profile['locale']
            : 'fr';

        $stored = [];
        if (self::hasPreferencesColumn($db)) {
            $raw = $profile['driver_preferences'] ?? null;
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $stored = $decoded;
                }
            } elseif (is_array($raw)) {
                $stored = $raw;
            }
        } elseif (!empty($_SESSION['driver_preferences']) && is_array($_SESSION['driver_preferences'])) {
            $stored = $_SESSION['driver_preferences'];
        }

        $preferences = array_merge($defaults, self::sanitizePreferences($stored));

        unset($profile['driver_preferences']);

        return [
            'locale' => $locale,
            'preferences' => $preferences,
            'profile' => $profile,
        ];
    }

    /**
     * @param array<string, mixed> $patch
     * @return array{locale: string, preferences: array<string, mixed>}
     */
    public static function saveForDriver(\PDO $db, int $driverId, array $patch, ?string $locale = null): array
    {
        $current = self::getForDriver($db, $driverId);
        $preferences = array_merge(
            $current['preferences'],
            self::sanitizePreferences($patch)
        );

        $newLocale = $locale;
        if ($newLocale !== null && !in_array($newLocale, ['fr', 'en'], true)) {
            $newLocale = $current['locale'];
        }
        $resolvedLocale = $newLocale ?? $current['locale'];

        if (self::hasPreferencesColumn($db)) {
            $json = json_encode($preferences, JSON_UNESCAPED_UNICODE);
            if ($newLocale !== null && self::hasLocaleColumn($db)) {
                $stmt = $db->prepare('UPDATE users SET locale = ?, driver_preferences = ? WHERE id = ?');
                $stmt->execute([$resolvedLocale, $json, $driverId]);
            } else {
                $stmt = $db->prepare('UPDATE users SET driver_preferences = ? WHERE id = ?');
                $stmt->execute([$json, $driverId]);
            }
        } else {
            $_SESSION['driver_preferences'] = $preferences;
            if ($newLocale !== null && self::hasLocaleColumn($db)) {
                $stmt = $db->prepare('UPDATE users SET locale = ? WHERE id = ?');
                $stmt->execute([$resolvedLocale, $driverId]);
            }
        }

        $_SESSION['locale'] = $resolvedLocale;

        return [
            'locale' => $resolvedLocale,
            'preferences' => $preferences,
        ];
    }

    /** @param array<string, mixed> $input */
    private static function sanitizePreferences(array $input): array
    {
        $out = [];
        $defaults = self::defaults();

        foreach ($defaults as $key => $default) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            $value = $input[$key];
            if (is_bool($default)) {
                $out[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
                continue;
            }
            if ($key === 'map_style' && in_array($value, ['streets', 'satellite', 'hybrid'], true)) {
                $out[$key] = $value;
                continue;
            }
            if ($key === 'nav_app' && in_array($value, ['ask', 'google', 'apple'], true)) {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private static function fetchProfile(\PDO $db, int $driverId): array
    {
        $select = 'u.id, u.first_name, u.last_name, u.email, u.phone';
        if (self::hasLocaleColumn($db)) {
            $select .= ', u.locale';
        }
        if (self::hasPreferencesColumn($db)) {
            $select .= ', u.driver_preferences';
        }

        $stmt = $db->prepare("
            SELECT {$select},
                   a.name AS agency_name,
                   v.registration_number AS vehicle_reg
            FROM users u
            LEFT JOIN agencies a ON a.id = u.agency_id
            LEFT JOIN transport_missions tm ON tm.driver_id = u.id AND tm.status IN ('scheduled', 'in_progress')
            LEFT JOIN vehicles v ON v.id = tm.vehicle_id
            WHERE u.id = ?
            ORDER BY FIELD(tm.status, 'in_progress', 'scheduled')
            LIMIT 1
        ");
        $stmt->execute([$driverId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row) {
            return [
                'id' => $driverId,
                'name' => '',
                'email' => '',
                'phone' => '',
                'locale' => 'fr',
                'agency_name' => null,
                'vehicle_reg' => null,
            ];
        }

        return [
            'id' => (int) $row['id'],
            'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'locale' => self::hasLocaleColumn($db) ? (string) ($row['locale'] ?? 'fr') : (string) ($_SESSION['locale'] ?? 'fr'),
            'agency_name' => $row['agency_name'] ?? null,
            'vehicle_reg' => $row['vehicle_reg'] ?? null,
            'driver_preferences' => $row['driver_preferences'] ?? null,
        ];
    }
}
