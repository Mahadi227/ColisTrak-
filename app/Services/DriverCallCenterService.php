<?php

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/AdminSchema.php';
require_once __DIR__ . '/DriverSupportService.php';

/**
 * Driver call center — multi-line contact, logging, callback requests.
 */
final class DriverCallCenterService
{
    private static bool $tablesReady = false;

    private const SETTING_KEYS = [
        'callcenter.name',
        'callcenter.phone',
        'callcenter.phone_secondary',
        'callcenter.whatsapp',
        'callcenter.hours',
        'callcenter.callback_enabled',
    ];

    public static function hasTables(\PDO $db): bool
    {
        return admin_schema_has_table($db, 'driver_call_logs');
    }

    public static function ensureTables(\PDO $db): void
    {
        if (self::$tablesReady) {
            return;
        }

        $migration = dirname(__DIR__, 2) . '/database/migrations/015_driver_call_center.sql';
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
                        // ignore duplicate
                    }
                }
            }
        }

        admin_schema_forget_table_cache('driver_call_logs');
        self::$tablesReady = true;
    }

    /**
     * @return array<string, mixed>
     */
    public static function getBundle(
        \PDO $db,
        ?int $agencyId,
        string $locale = 'fr'
    ): array {
        self::ensureTables($db);

        $dispatch = DriverSupportService::dispatchContact($db, $agencyId, $locale);
        $settings = self::loadSettings($db);

        $label = trim((string) ($settings['callcenter.name'] ?? ''));
        if ($label === '') {
            $label = $locale === 'en' ? 'Call center' : 'Centre d\'appels';
        }

        $primary = trim((string) ($settings['callcenter.phone'] ?? ''));
        if ($primary === '') {
            $primary = (string) ($dispatch['phone'] ?? '');
        }

        $secondary = trim((string) ($settings['callcenter.phone_secondary'] ?? ''));
        $whatsapp = trim((string) ($settings['callcenter.whatsapp'] ?? ''));
        if ($whatsapp === '' && $primary !== '') {
            $whatsapp = $primary;
        }

        $hours = trim((string) ($settings['callcenter.hours'] ?? ''));
        if ($hours === '') {
            $hours = $locale === 'en'
                ? 'Mon–Sat 8:00–20:00 · priority on active missions'
                : 'Lun–Sam 8h–20h · priorité en mission active';
        }

        $callbackEnabled = (string) ($settings['callcenter.callback_enabled'] ?? '1') === '1';

        $lines = [];
        if ($primary !== '') {
            $lines[] = self::formatLine('primary', $primary, $locale === 'en' ? 'Main line' : 'Ligne principale', 'phone');
        }
        if ($secondary !== '') {
            $lines[] = self::formatLine('secondary', $secondary, $locale === 'en' ? 'Backup line' : 'Ligne secours', 'phone-volume');
        }

        $whatsappDigits = self::digitsOnly($whatsapp);

        return [
            'label' => $label,
            'dispatch_label' => (string) ($dispatch['label'] ?? $label),
            'phone' => $primary,
            'phone_display' => self::formatDisplay($primary),
            'phone_tel' => self::telUri($primary),
            'phone_secondary' => $secondary,
            'phone_secondary_display' => $secondary !== '' ? self::formatDisplay($secondary) : '',
            'phone_secondary_tel' => $secondary !== '' ? self::telUri($secondary) : '',
            'whatsapp' => $whatsapp,
            'whatsapp_display' => $whatsapp !== '' ? self::formatDisplay($whatsapp) : '',
            'whatsapp_url' => $whatsappDigits !== '' ? 'https://wa.me/' . $whatsappDigits : '',
            'email' => (string) ($dispatch['email'] ?? ''),
            'hours' => $hours,
            'callback_enabled' => $callbackEnabled,
            'lines' => $lines,
        ];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function logCall(
        \PDO $db,
        int $driverId,
        ?int $agencyId,
        ?int $missionId,
        string $channel,
        ?string $phoneDialed,
        string $sourcePage = 'support'
    ): array {
        self::ensureTables($db);

        if (!self::hasTables($db)) {
            return ['success' => true, 'data' => ['logged' => false]];
        }

        $channel = self::sanitizeChannel($channel);
        $stmt = $db->prepare('
            INSERT INTO driver_call_logs
                (driver_id, agency_id, mission_id, request_type, channel, phone_dialed, source_page, status)
            VALUES (?, ?, ?, \'call\', ?, ?, ?, \'initiated\')
        ');
        $stmt->execute([
            $driverId,
            $agencyId,
            $missionId,
            $channel,
            $phoneDialed !== null && $phoneDialed !== '' ? $phoneDialed : null,
            substr($sourcePage, 0, 64),
        ]);

        return [
            'success' => true,
            'data' => [
                'logged' => true,
                'id' => (int) $db->lastInsertId(),
            ],
        ];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function requestCallback(
        \PDO $db,
        int $driverId,
        ?int $agencyId,
        ?int $missionId,
        string $driverPhone,
        string $notes,
        string $sourcePage = 'support',
        string $locale = 'fr'
    ): array {
        self::ensureTables($db);

        $bundle = self::getBundle($db, $agencyId, $locale);
        if (!$bundle['callback_enabled']) {
            return ['success' => false, 'error' => 'callback_disabled'];
        }

        $driverPhone = trim($driverPhone);
        if ($driverPhone === '') {
            return ['success' => false, 'error' => 'phone_required'];
        }

        if (!self::hasTables($db)) {
            return ['success' => true, 'data' => ['queued' => false]];
        }

        $stmt = $db->prepare('
            INSERT INTO driver_call_logs
                (driver_id, agency_id, mission_id, request_type, channel, phone_dialed, source_page, status, notes)
            VALUES (?, ?, ?, \'callback\', \'callback\', ?, ?, \'callback_pending\', ?)
        ');
        $stmt->execute([
            $driverId,
            $agencyId,
            $missionId,
            $driverPhone,
            substr($sourcePage, 0, 64),
            $notes !== '' ? $notes : null,
        ]);

        return [
            'success' => true,
            'data' => [
                'queued' => true,
                'id' => (int) $db->lastInsertId(),
            ],
        ];
    }

    /** @return array<string, string> */
    private static function loadSettings(\PDO $db): array
    {
        $out = array_fill_keys(self::SETTING_KEYS, '');
        try {
            if (!admin_schema_has_table($db, 'system_settings')) {
                return $out;
            }
            $placeholders = implode(',', array_fill(0, count(self::SETTING_KEYS), '?'));
            $stmt = $db->prepare("
                SELECT setting_key, setting_value
                FROM system_settings
                WHERE setting_key IN ({$placeholders})
            ");
            $stmt->execute(self::SETTING_KEYS);
            foreach ($stmt->fetchAll(\PDO::FETCH_KEY_PAIR) ?: [] as $key => $value) {
                $out[(string) $key] = trim((string) $value);
            }
        } catch (\Throwable) {
        }

        return $out;
    }

    /** @return array{id: string, label: string, phone: string, phone_display: string, phone_tel: string, icon: string} */
    private static function formatLine(string $id, string $phone, string $label, string $icon): array
    {
        return [
            'id' => $id,
            'label' => $label,
            'phone' => $phone,
            'phone_display' => self::formatDisplay($phone),
            'phone_tel' => self::telUri($phone),
            'icon' => $icon,
        ];
    }

    private static function sanitizeChannel(string $channel): string
    {
        $channel = strtolower(trim($channel));
        $allowed = ['phone', 'phone_secondary', 'whatsapp', 'email', 'callback'];

        return in_array($channel, $allowed, true) ? $channel : 'phone';
    }

    private static function digitsOnly(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    private static function telUri(string $phone): string
    {
        $digits = self::digitsOnly($phone);

        return $digits !== '' ? '+' . ltrim($digits, '+') : '';
    }

    private static function formatDisplay(string $phone): string
    {
        $trimmed = trim($phone);
        if ($trimmed === '') {
            return '';
        }

        return $trimmed;
    }
}
