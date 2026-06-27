<?php

declare(strict_types=1);

return [
    'jwt_secret'               => $_ENV['JWT_SECRET'] ?? 'insecure-dev-secret',
    'jwt_ttl'                  => (int) ($_ENV['JWT_TTL'] ?? 900),
    'session_lifetime'         => (int) ($_ENV['SESSION_LIFETIME'] ?? 7200),
    'session_idle_timeout'     => (int) ($_ENV['SESSION_IDLE_TIMEOUT'] ?? 1800),
    'session_absolute_timeout' => (int) ($_ENV['SESSION_ABSOLUTE_TIMEOUT'] ?? 28800),
    'session_fingerprint'      => filter_var($_ENV['SESSION_FINGERPRINT'] ?? 'true', FILTER_VALIDATE_BOOLEAN),
    'password_algo'            => PASSWORD_DEFAULT,
];
