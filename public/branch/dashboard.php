<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\BranchPortalService;

$ctx = branch_page_init();
$locale = $ctx['locale'];
$db = $ctx['db'];
$agencyId = $ctx['agencyId'];

$kpis = BranchPortalService::dashboardKpis($db, $agencyId);
$breakdown = BranchPortalService::statusBreakdown($db, $agencyId);
$activity = BranchPortalService::recentActivity($db, $agencyId, 8);

branch_render_head(branch_t('dashboard', $locale), $ctx);
branch_render_shell_start('dashboard', $ctx);
?>
<main class="branch-page">
    <header class="branch-page-head">
        <h1><?= htmlspecialchars(branch_t('dashboard', $locale)) ?></h1>
        <p><?= htmlspecialchars($ctx['agencyName']) ?> — <?= htmlspecialchars(branch_t('today', $locale)) ?></p>
    </header>

    <div class="branch-stat-grid">
        <?php
        $cards = [
            ['key' => 'total_parcels', 'icon' => 'fa-box', 'val' => $kpis['total_parcels']],
            ['key' => 'in_transit', 'icon' => 'fa-truck', 'val' => $kpis['in_transit']],
            ['key' => 'delivered_today', 'icon' => 'fa-circle-check', 'val' => $kpis['delivered_today']],
            ['key' => 'pending', 'icon' => 'fa-clock', 'val' => $kpis['pending']],
            ['key' => 'active_missions', 'icon' => 'fa-route', 'val' => $kpis['active_missions']],
            ['key' => 'staff_count', 'icon' => 'fa-users', 'val' => $kpis['staff_count']],
            ['key' => 'driver_count', 'icon' => 'fa-id-card', 'val' => $kpis['driver_count']],
            ['key' => 'delivery_rate', 'icon' => 'fa-percent', 'val' => $kpis['delivery_rate'] . '%'],
        ];
        foreach ($cards as $card): ?>
        <article class="branch-stat-card">
            <div class="branch-stat-icon"><i class="fa-solid <?= htmlspecialchars($card['icon']) ?>"></i></div>
            <div>
                <span class="branch-stat-value"><?= htmlspecialchars((string) $card['val']) ?></span>
                <span class="branch-stat-label"><?= htmlspecialchars(branch_t($card['key'], $locale)) ?></span>
            </div>
        </article>
        <?php endforeach; ?>
    </div>

    <div class="branch-dash-grid">
        <section class="branch-card">
            <h2><?= htmlspecialchars(branch_t('status', $locale)) ?></h2>
            <?php if ($breakdown === []): ?>
            <p class="branch-empty"><?= htmlspecialchars(branch_t('no_data', $locale)) ?></p>
            <?php else: ?>
            <ul class="branch-bar-list">
                <?php
                $max = max(1, ...array_map(static fn ($r) => (int) $r['cnt'], $breakdown));
                foreach ($breakdown as $row):
                    $pct = round(((int) $row['cnt'] / $max) * 100);
                ?>
                <li>
                    <div class="branch-bar-head">
                        <span><?= htmlspecialchars((string) $row['status']) ?></span>
                        <strong><?= (int) $row['cnt'] ?></strong>
                    </div>
                    <div class="branch-bar-track"><span style="width:<?= $pct ?>%"></span></div>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>

        <section class="branch-card">
            <div class="branch-card-head">
                <h2><?= htmlspecialchars(branch_t('recent_activity', $locale)) ?></h2>
                <a href="parcels.php" class="branch-link"><?= htmlspecialchars(branch_t('view_all', $locale)) ?></a>
            </div>
            <?php if ($activity === []): ?>
            <p class="branch-empty"><?= htmlspecialchars(branch_t('no_data', $locale)) ?></p>
            <?php else: ?>
            <ul class="branch-activity-list">
                <?php foreach ($activity as $act): ?>
                <li>
                    <span class="branch-badge <?= branch_status_badge((string) $act['status']) ?>"><?= htmlspecialchars((string) $act['status']) ?></span>
                    <strong><?= htmlspecialchars((string) $act['tracking_number']) ?></strong>
                    <time><?= htmlspecialchars((string) $act['created_at']) ?></time>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>
    </div>

    <div class="branch-quick-links">
        <a href="operations.php" class="branch-quick-link"><i class="fa-solid fa-clipboard-list"></i> <?= htmlspecialchars(branch_t('operations', $locale)) ?></a>
        <a href="live_map.php" class="branch-quick-link"><i class="fa-solid fa-map-location-dot"></i> <?= htmlspecialchars(branch_t('live_map', $locale)) ?></a>
        <a href="communication.php" class="branch-quick-link"><i class="fa-solid fa-tower-broadcast"></i> <?= htmlspecialchars(branch_t('communication', $locale)) ?></a>
    </div>
</main>
<?php
branch_render_shell_end($ctx, ['branch-dashboard.js']);
