<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

$ctx = driver_page_init();
$locale = $ctx['locale'];
$parcels = array_merge(
    driver_fetch_parcels_by_status($ctx['driverId'], 'completed'),
    driver_fetch_parcels_by_status($ctx['driverId'], 'active'),
    driver_fetch_parcels_by_status($ctx['driverId'], 'assigned')
);

driver_render_head(driver_t('parcels_history', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('dashboard.php'), 'title' => driver_t('parcels_history', $locale), 'showGps' => false]);
?>
<main class="drv-main">
    <?php if ($parcels): ?>
    <ul class="drv-list">
        <?php foreach (array_slice($parcels, 0, 30) as $p): ?>
        <li>
            <a href="<?= htmlspecialchars(driver_url('deliveries/details.php?id=' . $p['id'])) ?>" class="drv-list-item">
                <div class="drv-list-icon"><i class="fa-solid fa-box"></i></div>
                <div class="drv-list-body">
                    <div class="drv-list-title"><?= htmlspecialchars($p['tracking_number']) ?></div>
                    <div class="drv-list-meta"><?= htmlspecialchars($p['status']) ?></div>
                </div>
                <i class="fa-solid fa-chevron-right drv-list-chevron"></i>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php else: ?>
    <div class="drv-empty">
        <i class="fa-solid fa-clock-rotate-left"></i>
        <p><?= htmlspecialchars(driver_t('no_data', $locale)) ?></p>
    </div>
    <?php endif; ?>
</main>
<?php
driver_render_bottom_nav('scan');
driver_render_scripts($ctx);
