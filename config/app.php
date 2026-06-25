<?php

declare(strict_types=1);

return [
    'name'             => $_ENV['APP_NAME'] ?? 'ColisTrak',
    'env'              => $_ENV['APP_ENV'] ?? 'local',
    'debug'            => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url'              => rtrim($_ENV['APP_URL'] ?? 'http://localhost', '/'),
    'locale'           => $_ENV['APP_LOCALE'] ?? 'fr',
    'fallback_locale'  => $_ENV['APP_FALLBACK_LOCALE'] ?? 'en',
    'timezone'         => $_ENV['APP_TIMEZONE'] ?? 'Africa/Abidjan',
];
