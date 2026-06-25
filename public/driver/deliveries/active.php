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

$bundle = DriverDeliveriesService::buildActiveBundle($db, $driverId, $locale);
$mission = $bundle['mission'];
$stats = $bundle['stats'];
$tabCounts = $bundle['tab_counts'];
$parcels = $bundle['parcels'];
$next = $bundle['next'];
$hasActive = count($parcels) > 0;
$assignedWaiting = (int) $tabCounts['assigned'];

foreach ($parcels as $i => $parcel) {
    $parcels[$i]['details_url'] = driver_url('deliveries/details.php?id=' . (int) $parcel['id']);
    $parcels[$i]['proof_url'] = driver_url('deliveries/proof.php?tracking=' . urlencode($parcel['tracking_number']));
}
if ($next) {
    $next = $parcels[0];
}

$ctx['deliveryTabCounts'] = $tabCounts;
$ctx['bodyClass'] = 'drv-body-deliveries-active';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [$assets . 'css/driver-deliveries-active.css']);

$labelKeys = [
    'deliveries_active', 'deliveries_active_subtitle', 'deliveries_active_next', 'deliveries_active_queue',
    'deliveries_active_empty', 'deliveries_active_empty_hint', 'deliveries_active_assigned_cta',
    'deliveries_call', 'deliveries_navigate', 'deliveries_mission_ref', 'deliveries_assigned',
    'mark_delivered', 'routes_map', 'routes_today', 'no_active_mission', 'quick_scan',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

driver_render_head(driver_t('deliveries_active', $locale), $ctx);
driver_render_deliveries_shell_start($ctx, 'active', $locale);
?>
<main class="drv-main drv-main-deliveries drv-deliveries-active-main">
    <section class="drv-deliveries-active-summary" aria-label="<?= htmlspecialchars(driver_t('deliveries_active', $locale)) ?>">
        <div class="drv-deliveries-active-summary-glow" aria-hidden="true"></div>
        <div class="drv-deliveries-active-summary-top">
            <div class="drv-deliveries-active-summary-icon" aria-hidden="true">
                <i class="fa-solid fa-truck-fast"></i>
            </div>
            <div class="drv-deliveries-active-summary-copy">
                <p class="drv-deliveries-active-summary-eyebrow"><?= htmlspecialchars(driver_t('deliveries_active_subtitle', $locale)) ?></p>
                <h2 class="drv-deliveries-active-summary-title">
                    <?= htmlspecialchars(driver_t('deliveries_active', $locale)) ?>
                    <span class="drv-deliveries-active-summary-count" id="deliveriesActiveCount"><?= (int) $stats['active'] ?></span>
                </h2>
                <?php if ($mission): ?>
                <p class="drv-deliveries-active-summary-mission">
                    <i class="fa-solid fa-route" aria-hidden="true"></i>
                    <?= htmlspecialchars($mission['reference']) ?>
                </p>
                <?php else: ?>
                <p class="drv-deliveries-active-summary-mission is-muted"><?= htmlspecialchars(driver_t('no_active_mission', $locale)) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="drv-deliveries-active-chips">
            <span class="drv-deliveries-active-chip-stat">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <?= (int) $stats['with_address'] ?>
            </span>
            <span class="drv-deliveries-active-chip-stat">
                <i class="fa-solid fa-phone" aria-hidden="true"></i>
                <?= (int) $stats['callable'] ?>
            </span>
            <?php if ($assignedWaiting > 0): ?>
            <a href="<?= htmlspecialchars(driver_url('deliveries/assigned.php')) ?>" class="drv-deliveries-active-chip-link">
                <?= (int) $assignedWaiting ?> <?= htmlspecialchars(driver_t('deliveries_assigned', $locale)) ?>
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
            <?php endif; ?>
        </div>
    </section>

    <?php if (!$hasActive && $assignedWaiting > 0): ?>
    <a href="<?= htmlspecialchars(driver_url('deliveries/assigned.php')) ?>" class="drv-deliveries-active-cta">
        <span class="drv-deliveries-active-cta-icon" aria-hidden="true"><i class="fa-solid fa-boxes-stacked"></i></span>
        <span class="drv-deliveries-active-cta-body">
            <strong><?= htmlspecialchars(str_replace('%d', (string) $assignedWaiting, driver_t('deliveries_active_assigned_cta', $locale))) ?></strong>
            <span><?= htmlspecialchars(driver_t('deliveries_active_empty_hint', $locale)) ?></span>
        </span>
        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
    </a>
    <?php endif; ?>

    <?php if ($next): ?>
    <section class="drv-deliveries-active-spotlight" id="deliveriesActiveSpotlight">
        <header class="drv-deliveries-active-head">
            <span class="drv-deliveries-active-head-icon is-next" aria-hidden="true"><i class="fa-solid fa-bolt"></i></span>
            <h3><?= htmlspecialchars(driver_t('deliveries_active_next', $locale)) ?></h3>
        </header>
        <article class="drv-deliveries-active-spotlight-card" data-search="<?= htmlspecialchars(strtolower($next['tracking_number'] . ' ' . $next['receiver_name'] . ' ' . $next['full_address'])) ?>">
            <div class="drv-deliveries-active-spotlight-top">
                <code><?= htmlspecialchars($next['tracking_number']) ?></code>
                <span class="drv-deliveries-active-status"><?= htmlspecialchars($next['status_label']) ?></span>
            </div>
            <p class="drv-deliveries-active-recipient"><?= htmlspecialchars($next['receiver_name'] ?: '—') ?></p>
            <?php if ($next['full_address']): ?>
            <p class="drv-deliveries-active-location">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <?= htmlspecialchars($next['full_address']) ?>
            </p>
            <?php endif; ?>
            <div class="drv-deliveries-active-spotlight-actions">
                <?php if ($next['maps_url']): ?>
                <a href="<?= htmlspecialchars($next['maps_url']) ?>" class="drv-deliveries-active-action is-primary" target="_blank" rel="noopener">
                    <i class="fa-solid fa-location-arrow" aria-hidden="true"></i>
                    <?= htmlspecialchars(driver_t('deliveries_navigate', $locale)) ?>
                </a>
                <?php endif; ?>
                <?php if ($next['phone_tel']): ?>
                <a href="tel:<?= htmlspecialchars($next['phone_tel']) ?>" class="drv-deliveries-active-action">
                    <i class="fa-solid fa-phone" aria-hidden="true"></i>
                    <?= htmlspecialchars(driver_t('deliveries_call', $locale)) ?>
                </a>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($next['proof_url']) ?>" class="drv-deliveries-active-action is-success">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                    <?= htmlspecialchars(driver_t('mark_delivered', $locale)) ?>
                </a>
            </div>
        </article>
    </section>
    <?php endif; ?>

    <?php if ($hasActive): ?>
    <section class="drv-deliveries-active-queue">
        <header class="drv-deliveries-active-head">
            <span class="drv-deliveries-active-head-icon" aria-hidden="true"><i class="fa-solid fa-list-check"></i></span>
            <h3><?= htmlspecialchars(driver_t('deliveries_active_queue', $locale)) ?></h3>
            <span class="drv-deliveries-active-head-count" id="deliveriesActiveVisible"><?= count($parcels) ?></span>
        </header>

        <ul class="drv-deliveries-active-list" id="deliveriesActiveList">
            <?php foreach ($parcels as $parcel): ?>
            <li class="drv-deliveries-active-row" data-search="<?= htmlspecialchars(strtolower($parcel['tracking_number'] . ' ' . $parcel['receiver_name'] . ' ' . $parcel['full_address'] . ' ' . $parcel['mission_ref'])) ?>">
                <a href="<?= htmlspecialchars($parcel['details_url']) ?>" class="drv-deliveries-active-row-main">
                    <span class="drv-deliveries-active-row-order"><?= (int) $parcel['order'] ?></span>
                    <span class="drv-deliveries-active-row-body">
                        <span class="drv-deliveries-active-row-title">
                            <code><?= htmlspecialchars($parcel['tracking_number']) ?></code>
                            <em><?= htmlspecialchars($parcel['receiver_name'] ?: '—') ?></em>
                        </span>
                        <?php if ($parcel['full_address']): ?>
                        <span class="drv-deliveries-active-row-address"><?= htmlspecialchars($parcel['full_address']) ?></span>
                        <?php endif; ?>
                    </span>
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </a>
                <div class="drv-deliveries-active-row-actions">
                    <?php if ($parcel['maps_url']): ?>
                    <a href="<?= htmlspecialchars($parcel['maps_url']) ?>" class="drv-deliveries-active-mini-btn" target="_blank" rel="noopener" aria-label="<?= htmlspecialchars(driver_t('deliveries_navigate', $locale)) ?>">
                        <i class="fa-solid fa-location-arrow" aria-hidden="true"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($parcel['phone_tel']): ?>
                    <a href="tel:<?= htmlspecialchars($parcel['phone_tel']) ?>" class="drv-deliveries-active-mini-btn" aria-label="<?= htmlspecialchars(driver_t('deliveries_call', $locale)) ?>">
                        <i class="fa-solid fa-phone" aria-hidden="true"></i>
                    </a>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($parcel['proof_url']) ?>" class="drv-deliveries-active-mini-btn is-success" aria-label="<?= htmlspecialchars(driver_t('mark_delivered', $locale)) ?>">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                    </a>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>

        <div class="drv-deliveries-active-empty is-filter" id="deliveriesActiveEmptyFilter" hidden>
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <p><?= htmlspecialchars(driver_t('deliveries_active_empty', $locale)) ?></p>
        </div>
    </section>
    <?php elseif ($assignedWaiting === 0): ?>
    <div class="drv-deliveries-active-empty" id="deliveriesActiveEmpty">
        <div class="drv-deliveries-active-empty-icon" aria-hidden="true">
            <i class="fa-solid fa-truck-ramp-box"></i>
        </div>
        <p><?= htmlspecialchars(driver_t('deliveries_active_empty', $locale)) ?></p>
        <span><?= htmlspecialchars(driver_t('deliveries_active_empty_hint', $locale)) ?></span>
        <a href="<?= htmlspecialchars(driver_url('parcels/scan.php')) ?>" class="drv-deliveries-active-empty-btn">
            <i class="fa-solid fa-barcode" aria-hidden="true"></i>
            <?= htmlspecialchars(driver_t('quick_scan', $locale)) ?>
        </a>
    </div>
    <?php endif; ?>

    <nav class="drv-deliveries-active-quick" aria-label="<?= htmlspecialchars($locale === 'fr' ? 'Raccourcis' : 'Shortcuts') ?>">
        <a href="<?= htmlspecialchars(driver_url('routes/today.php')) ?>" class="drv-deliveries-active-quick-btn">
            <i class="fa-solid fa-route" aria-hidden="true"></i>
            <span><?= htmlspecialchars(driver_t('routes_today', $locale)) ?></span>
        </a>
        <a href="<?= htmlspecialchars(driver_url('routes/map.php')) ?>" class="drv-deliveries-active-quick-btn">
            <i class="fa-solid fa-map" aria-hidden="true"></i>
            <span><?= htmlspecialchars(driver_t('routes_map', $locale)) ?></span>
        </a>
    </nav>
</main>
<?php
driver_render_bottom_nav('deliveries');
?>
<script>
    window.__DRIVER_DELIVERIES_ACTIVE__ = {
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<?php
driver_render_scripts($ctx, ['scanContext' => 'deliveries', 'scripts' => ['driver-deliveries-hub.js']]);
