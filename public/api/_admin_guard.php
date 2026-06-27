<?php

declare(strict_types=1);

$API_SECURITY = [
    'auth'       => true,
    'admin'      => true,
    'rate_limit' => 'api',
    'csrf'       => true,
];

require_once __DIR__ . '/_api_bootstrap.php';
