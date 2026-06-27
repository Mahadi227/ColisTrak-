<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap/autoload.php';

use App\Security\SecurityKernel;
/**
 * Shared API security pipeline.
 *
 * Override before include:
 *   $API_SECURITY = ['auth' => true, 'admin' => true, 'rate_limit' => 'api'];
 */
$API_SECURITY = $API_SECURITY ?? [
    'auth'       => true,
    'rate_limit' => 'api',
    'csrf'       => true,
];

SecurityKernel::api($API_SECURITY);
