<?php

declare(strict_types=1);

/**
 * Database configuration + legacy Database class (deprecated).
 * New code: App\Infrastructure\Database
 */

function database_config(): array
{
    return [
        'host'     => $_ENV['DB_HOST'] ?? 'localhost',
        'port'     => (int) ($_ENV['DB_PORT'] ?? 3306),
        'database' => $_ENV['DB_DATABASE'] ?? 'colistrak_db',
        'username' => $_ENV['DB_USERNAME'] ?? 'root',
        'password' => $_ENV['DB_PASSWORD'] ?? '',
        'charset'  => 'utf8mb4',
        'options'  => [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ],
    ];
}

/** @deprecated Use App\Infrastructure\Database after migration */
if (!class_exists('Database', false)) {
    class Database
    {
        private static ?PDO $conn = null;

        public static function connect(): PDO
        {
            if (self::$conn === null) {
                $c = database_config();
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    $c['host'],
                    $c['port'],
                    $c['database'],
                    $c['charset']
                );
                try {
                    self::$conn = new PDO($dsn, $c['username'], $c['password'], $c['options']);
                } catch (PDOException $e) {
                    die('Database Connection Error. Please try again later.');
                }
            }
            return self::$conn;
        }
    }
}

return database_config();
