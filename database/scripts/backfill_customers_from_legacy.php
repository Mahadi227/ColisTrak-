<?php

declare(strict_types=1);

/**
 * One-shot: migrate legacy parcels.sender_id → customers + parcels.sender_customer_id
 *
 * Usage: php database/scripts/backfill_customers_from_legacy.php
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';

$db = Database::connect();
$service = new CustomerService();

if (!$service->isEnabled()) {
    fwrite(STDERR, "Customer module not enabled. Run migration 005 first.\n");
    exit(1);
}

$hasSenderId = (bool) $db->query("SHOW COLUMNS FROM parcels LIKE 'sender_id'")->fetch();
if (!$hasSenderId) {
    echo "No sender_id column — nothing to backfill.\n";
    exit(0);
}

$stmt = $db->query("
    SELECT DISTINCT p.sender_id
    FROM parcels p
    WHERE p.sender_id IS NOT NULL
      AND (p.sender_customer_id IS NULL OR p.sender_customer_id = 0)
");
$senderIds = array_column($stmt->fetchAll() ?: [], 'sender_id');

echo 'Senders to process: ' . count($senderIds) . PHP_EOL;

$created = 0;
$linked = 0;

foreach ($senderIds as $senderId) {
    $senderId = (int) $senderId;
    if ($senderId <= 0) {
        continue;
    }

    $userStmt = $db->prepare('SELECT id, first_name, last_name, phone, email FROM users WHERE id = ? LIMIT 1');
    $userStmt->execute([$senderId]);
    $user = $userStmt->fetch();
    if (!$user) {
        echo "Skip unknown sender_id={$senderId}\n";
        continue;
    }

    $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    $phone = trim((string) ($user['phone'] ?? ''));
    if ($phone === '') {
        $phone = 'LEGACY-' . $senderId;
    }

    $existing = $service->findByPhone($phone);
    if ($existing) {
        $customerId = (int) $existing['id'];
    } else {
        $result = $service->findOrCreate([
            'type'      => 'individual',
            'full_name' => $fullName !== '' ? $fullName : 'Client #' . $senderId,
            'phone'     => $phone,
            'email'     => $user['email'] ?? null,
        ]);
        if (!$result['success']) {
            echo "Failed sender_id={$senderId}: {$result['error']}\n";
            continue;
        }
        $customerId = (int) $result['customer_id'];
        if ($result['created'] ?? false) {
            $created++;
        }

        $linkUser = $db->prepare('UPDATE customers SET user_id = ? WHERE id = ? AND user_id IS NULL');
        $linkUser->execute([$senderId, $customerId]);
    }

    $update = $db->prepare('UPDATE parcels SET sender_customer_id = ? WHERE sender_id = ? AND (sender_customer_id IS NULL OR sender_customer_id = 0)');
    $update->execute([$customerId, $senderId]);
    $linked += $update->rowCount();

    echo "sender_id={$senderId} → customer_id={$customerId}\n";
}

echo "Done. Customers created: {$created}, parcels linked: {$linked}\n";
