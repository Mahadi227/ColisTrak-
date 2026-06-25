<?php

declare(strict_types=1);

/**
 * Global helpers — loaded via Composer autoload files.
 */

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('__')) {
    function __(string $key, array $replace = []): string
    {
        static $lines = [];
        $locale = $_ENV['APP_LOCALE'] ?? 'fr';
        $file   = ROOT_PATH . "/lang/{$locale}/common.php";

        if (!isset($lines[$locale]) && file_exists($file)) {
            $lines[$locale] = require $file;
        }

        $text = $lines[$locale][$key] ?? $key;

        foreach ($replace as $search => $value) {
            $text = str_replace(':' . $search, (string) $value, $text);
        }

        return $text;
    }
}
