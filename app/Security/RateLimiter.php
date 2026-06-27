<?php

declare(strict_types=1);

namespace App\Security;

use App\Http\ErrorRenderer;

final class RateLimiter
{
    private static function storageDir(): string
    {
        $dir = dirname(__DIR__, 2) . '/storage/rate_limits';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir;
    }

    private static function filePath(string $key): string
    {
        return self::storageDir() . '/' . hash('sha256', $key) . '.json';
    }

    /** @return array{count: int, reset_at: int} */
    private static function read(string $key): array
    {
        $path = self::filePath($key);
        if (!is_readable($path)) {
            return ['count' => 0, 'reset_at' => time()];
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data)
            ? ['count' => (int) ($data['count'] ?? 0), 'reset_at' => (int) ($data['reset_at'] ?? time())]
            : ['count' => 0, 'reset_at' => time()];
    }

    private static function write(string $key, int $count, int $resetAt): void
    {
        file_put_contents(
            self::filePath($key),
            json_encode(['count' => $count, 'reset_at' => $resetAt], JSON_THROW_ON_ERROR),
            LOCK_EX
        );
    }

    public static function tooManyAttempts(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        $now = time();
        $data = self::read($key);

        if ($now >= $data['reset_at']) {
            return false;
        }

        return $data['count'] >= $maxAttempts;
    }

    public static function hit(string $key, int $maxAttempts, int $decaySeconds): void
    {
        if (self::tooManyAttempts($key, $maxAttempts, $decaySeconds)) {
            ErrorRenderer::render(429, 'Too many requests. Please try again later.');
        }

        self::increment($key, $decaySeconds);
    }

    public static function increment(string $key, int $decaySeconds): void
    {
        $now = time();
        $data = self::read($key);

        if ($now >= $data['reset_at']) {
            $data = ['count' => 0, 'reset_at' => $now + $decaySeconds];
        }

        $data['count']++;
        self::write($key, $data['count'], $data['reset_at']);
    }

    public static function clear(string $key): void
    {
        $path = self::filePath($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public static function clientIp(): string
    {
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if ($forwarded !== '') {
            $parts = explode(',', $forwarded);

            return trim($parts[0]);
        }

        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
