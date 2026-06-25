<?php

declare(strict_types=1);

/** @return array<string, bool> */
function &admin_schema_table_cache(): array
{
    static $cache = [];

    return $cache;
}

function admin_schema_has_table(PDO $db, string $table): bool
{
    $cache = &admin_schema_table_cache();
    if (array_key_exists($table, $cache)) {
        return $cache[$table];
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        $cache[$table] = false;

        return false;
    }

    try {
        $stmt = $db->prepare('
            SELECT 1
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
              AND table_name = ?
            LIMIT 1
        ');
        $stmt->execute([$table]);
        $cache[$table] = (bool) $stmt->fetchColumn();
    } catch (PDOException $e) {
        $cache[$table] = false;
    }

    return $cache[$table];
}

function admin_schema_forget_table_cache(?string $table = null): void
{
    $cache = &admin_schema_table_cache();
    if ($table === null) {
        $cache = [];

        return;
    }
    unset($cache[$table]);
}

function admin_schema_has_column(PDO $db, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $cache[$key] = (bool) $db->query(
            'SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '` LIKE ' . $db->quote($column)
        )->fetch();
    } catch (PDOException $e) {
        $cache[$key] = false;
    }

    return $cache[$key];
}

function admin_schema_ensure_account_tables(PDO $db): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $migration = dirname(__DIR__, 2) . '/database/migrations/007_admin_account_tables.sql';
    if (!is_readable($migration)) {
        $done = true;
        return;
    }

    $sql = file_get_contents($migration);
    if ($sql === false) {
        $done = true;
        return;
    }

    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        if ($statement === '' || str_starts_with($statement, '--')) {
            continue;
        }
        try {
            $db->exec($statement);
        } catch (PDOException $e) {
            // Ignore duplicate key / existing object errors during bootstrap.
        }
    }

    $done = true;
}

/** @param array<string, mixed>|null $context */
function admin_schema_log_activity(PDO $db, int $userId, string $description, string $level = 'info', ?array $context = null): void
{
    admin_schema_ensure_account_tables($db);
    if (!admin_schema_has_table($db, 'activity_logs')) {
        return;
    }

    $stmt = $db->prepare('
        INSERT INTO activity_logs (user_id, description, log_level, context, ip_address)
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $userId,
        $description,
        in_array($level, ['info', 'warning', 'error'], true) ? $level : 'info',
        $context !== null ? json_encode($context, JSON_UNESCAPED_UNICODE) : null,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

/** @param array<string, mixed>|null $oldValues @param array<string, mixed>|null $newValues */
function admin_schema_log_audit(
    PDO $db,
    ?int $userId,
    ?int $agencyId,
    string $action,
    string $auditableType,
    int $auditableId,
    ?array $oldValues = null,
    ?array $newValues = null
): void {
    admin_schema_ensure_account_tables($db);
    if (!admin_schema_has_table($db, 'audit_logs')) {
        return;
    }

    $stmt = $db->prepare('
        INSERT INTO audit_logs (user_id, agency_id, action, auditable_type, auditable_id, old_values, new_values, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $userId,
        $agencyId,
        $action,
        $auditableType,
        $auditableId,
        $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
        $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
        $_SERVER['REMOTE_ADDR'] ?? null,
        isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
    ]);
}

function admin_schema_client_ip(): ?string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    return is_string($ip) && $ip !== '' ? $ip : null;
}
