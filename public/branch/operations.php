<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\BranchPortalService;

$ctx = branch_page_init();
$locale = $ctx['locale'];
$ops = BranchPortalService::dailyOperations($ctx['db'], $ctx['agencyId']);
$activity = BranchPortalService::recentActivity($ctx['db'], $ctx['agencyId'], 15);

branch_render_head(branch_t('operations', $locale), $ctx);
branch_render_shell_start('operations', $ctx);
?>
<main class="branch-page">
    <header class="branch-page-head">
        <h1><?= htmlspecialchars(branch_t('operations', $locale)) ?></h1>
        <p><?= htmlspecialchars(branch_t('operations_lead', $locale)) ?> — <?= htmlspecialchars(date('Y-m-d')) ?></p>
    </header>

    <div class="branch-stat-grid branch-stat-grid--3">
        <?php
        $cards = [
            ['key' => 'received_today', 'icon' => 'fa-inbox', 'val' => $ops['received_today']],
            ['key' => 'dispatched_today', 'icon' => 'fa-truck-ramp-box', 'val' => $ops['dispatched_today']],
            ['key' => 'delivered_today', 'icon' => 'fa-circle-check', 'val' => $ops['delivered_today']],
            ['key' => 'missions_today', 'icon' => 'fa-route', 'val' => $ops['missions_today']],
            ['key' => 'vehicles_available', 'icon' => 'fa-van-shuttle', 'val' => $ops['vehicles_available']],
            ['key' => 'vehicles_in_transit', 'icon' => 'fa-road', 'val' => $ops['vehicles_in_transit']],
        ];
        foreach ($cards as $card): ?>
        <article class="branch-stat-card">
            <div class="branch-stat-icon"><i class="fa-solid <?= htmlspecialchars($card['icon']) ?>"></i></div>
            <div>
                <span class="branch-stat-value"><?= (int) $card['val'] ?></span>
                <span class="branch-stat-label"><?= htmlspecialchars(branch_t($card['key'], $locale)) ?></span>
            </div>
        </article>
        <?php endforeach; ?>
    </div>

    <section class="branch-card">
        <h2><?= htmlspecialchars(branch_t('recent_activity', $locale)) ?></h2>
        <?php if ($activity === []): ?>
        <p class="branch-empty"><?= htmlspecialchars(branch_t('no_data', $locale)) ?></p>
        <?php else: ?>
        <ul class="branch-activity-list branch-activity-list--full">
            <?php foreach ($activity as $act): ?>
            <li>
                <span class="branch-badge <?= branch_status_badge((string) $act['status']) ?>"><?= htmlspecialchars((string) $act['status']) ?></span>
                <strong><?= htmlspecialchars((string) $act['tracking_number']) ?></strong>
                <span><?= htmlspecialchars(trim(($act['first_name'] ?? '') . ' ' . ($act['last_name'] ?? ''))) ?></span>
                <time><?= htmlspecialchars((string) $act['created_at']) ?></time>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>

    <div class="branch-quick-links">
        <a href="parcels.php" class="branch-quick-link"><i class="fa-solid fa-box"></i> <?= htmlspecialchars(branch_t('parcels', $locale)) ?></a>
        <a href="drivers.php" class="branch-quick-link"><i class="fa-solid fa-id-card"></i> <?= htmlspecialchars(branch_t('drivers', $locale)) ?></a>
        <a href="shipments.php" class="branch-quick-link"><i class="fa-solid fa-truck-fast"></i> <?= htmlspecialchars(branch_t('shipments', $locale)) ?></a>
    </div>
</main>
<?php
branch_render_shell_end($ctx, ['branch-operations.js']);
