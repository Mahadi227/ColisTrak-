<?php

declare(strict_types=1);

return [
    'jwt_secret'        => $_ENV['JWT_SECRET'] ?? 'insecure-dev-secret',
    'jwt_ttl'           => (int) ($_ENV['JWT_TTL'] ?? 900),
    'session_lifetime'  => (int) ($_ENV['SESSION_LIFETIME'] ?? 7200),
    'password_algo'     => PASSWORD_DEFAULT,
];
