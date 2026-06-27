<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap/autoload.php';

use App\Security\SecurityKernel;
/**
 * Security bootstrap — session + headers for protected entry points.
 *
 * Override before include:
 *   $WEB_SECURITY = ['auth' => true, 'portal' => 'driver'];
 */
$WEB_SECURITY = $WEB_SECURITY ?? [];

SecurityKernel::web($WEB_SECURITY);
