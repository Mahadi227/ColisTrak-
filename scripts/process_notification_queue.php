<?php

declare(strict_types=1);

/**
 * Process pending FCM push notifications from notification_queue.
 * Usage: php scripts/process_notification_queue.php
 * Cron: * * * * * php /path/to/scripts/process_notification_queue.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/Communication/PushNotificationService.php';

use App\Services\Communication\PushNotificationService;

$db = Database::connect();
$processed = PushNotificationService::processQueue($db, 100);

echo date('c') . " — push notifications processed: {$processed}\n";
