<?php

declare(strict_types=1);

/**
 * ColisTrak UCC — SLA alert worker (run via cron every 5 minutes).
 * Usage: php scripts/process_comm_sla.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/Communication/SlaAlertService.php';

use App\Services\Communication\SlaAlertService;

$db = Database::connect();
$fired = SlaAlertService::runChecks($db);

echo date('c') . " — SLA alerts fired: {$fired}\n";
