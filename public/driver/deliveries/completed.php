<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once dirname(__DIR__, 3) . '/app/Services/DriverDeliveriesService.php';

use App\Services\DriverDeliveriesService;

$ctx = driver_page_init();
$locale = $ctx['locale'];
$assets = $ctx['assetsPrefix'];
$db = Database::connect();
$driverId = (int) $ctx['driverId'];

$bundle = DriverDeliveriesService::buildListBundle($db, $driverId, 'completed', $locale);
$stats = $bundle['stats'];
$tabCounts = $bundle['tab_counts'];
$parcels = $bundle['parcels'];
$groups = $bundle['groups'];
$hasParcels = count($parcels) > 0;

foreach ($parcels as $i => $parcel) {
    $parcels[$i]['details_url'] = driver_url('deliveries/details.php?id=' . (int) $parcel['id']);
}
foreach ($groups as $gi => $group) {
    foreach ($group['parcels'] as $pi => $parcel) {
        $groups[$gi]['parcels'][$pi]['details_url'] = driver_url('deliveries/details.php?id=' . (int) $parcel['id']);
    }
}

$ctx['deliveryTabCounts'] = $tabCounts;
$ctx['bodyClass'] = 'drv-body-deliveries-completed';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [$assets . 'css/driver-deliveries-active.css']);

driver_render_head(driver_t('deliveries_completed', $locale), $ctx);
driver_render_deliveries_shell_start($ctx, 'completed', $locale);
?>
<main class="drv-main drv-main-deliveries drv-deliveries-active-main">
    <section class="drv-deliveries-active-summary" aria-label="<?= htmlspecialchars(driver_t('deliveries_completed', $locale)) ?>">
        <div class="drv-deliveries-active-summary-glow" aria-hidden="true"></div>
        <div class="drv-deliveries-active-summary-top">
            <div class="drv-deliveries-active-summary-icon" aria-hidden="true">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div class="drv-deliveries-active-summary-copy">
                <p class="drv-deliveries-active-summary-eyebrow"><?= htmlspecialchars(driver_t('deliveries_completed_subtitle', $locale)) ?></p>
                <h2 class="drv-deliveries-active-summary-title">
                    <?= htmlspecialchars(driver_t('deliveries_completed', $locale)) ?>
                    <span class="drv-deliveries-active-summary-count"><?= (int) $stats['total'] ?></span>
                </h2>
            </div>
        </div>
        <div class="drv-deliveries-active-chips">
            <span class="drv-deliveries-active-chip-stat">
                <i class="fa-solid fa-calendar-day" aria-hidden="true"></i>
                <?= (int) $stats['today'] ?> <?= htmlspecialchars(driver_t('deliveries_completed_today', $locale)) ?>
            </span>
            <span class="drv-deliveries-active-chip-stat">
                <i class="fa-solid fa-calendar-week" aria-hidden="true"></i>
                <?= (int) $stats['week'] ?> <?= htmlspecialchars(driver_t('deliveries_completed_week', $locale)) ?>
            </span>
            <?php if ($tabCounts['active'] > 0): ?>
            <a href="<?= htmlspecialchars(driver_url('deliveries/active.php')) ?>" class="drv-deliveries-active-chip-link">
                <?= (int) $tabCounts['active'] ?> <?= htmlspecialchars(driver_t('deliveries_active', $locale)) ?>
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($hasParcels): ?>
        <?php
        $queueTitle = driver_t('deliveries_completed_queue', $locale);
        $emptyTitle = driver_t('deliveries_completed_empty', $locale);
        $showStatusBadge = false;
        $rowIcon = 'fa-check';
        require __DIR__ . '/_hub_list.php';
        ?>
    <?php else: ?>
    <div class="drv-deliveries-active-empty" id="deliveriesHubEmpty">
        <div class="drv-deliveries-active-empty-icon" aria-hidden="true">
            <i class="fa-solid fa-clipboard-check"></i>
        </div>
        <p><?= htmlspecialchars(driver_t('deliveries_completed_empty', $locale)) ?></p>
        <span><?= htmlspecialchars(driver_t('deliveries_completed_empty_hint', $locale)) ?></span>
        <a href="<?= htmlspecialchars(driver_url('deliveries/active.php')) ?>" class="drv-deliveries-active-empty-btn">
            <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
            <?= htmlspecialchars(driver_t('deliveries_active', $locale)) ?>
        </a>
    </div>
    <?php endif; ?>

    <nav class="drv-deliveries-active-quick" aria-label="<?= htmlspecialchars($locale === 'fr' ? 'Raccourcis' : 'Shortcuts') ?>">
        <a href="<?= htmlspecialchars(driver_url('earnings.php')) ?>" class="drv-deliveries-active-quick-btn">
            <i class="fa-solid fa-coins" aria-hidden="true"></i>
            <span><?= htmlspecialchars(driver_t('earnings_title', $locale)) ?></span>
        </a>
        <a href="<?= htmlspecialchars(driver_url('routes/today.php')) ?>" class="drv-deliveries-active-quick-btn">
            <i class="fa-solid fa-route" aria-hidden="true"></i>
            <span><?= htmlspecialchars(driver_t('routes_today', $locale)) ?></span>
        </a>
    </nav>
</main>
<?php
driver_render_bottom_nav('deliveries');
driver_render_scripts($ctx, ['scanContext' => 'deliveries', 'scripts' => ['driver-deliveries-hub.js']]);
