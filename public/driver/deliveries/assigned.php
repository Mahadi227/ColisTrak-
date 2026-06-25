<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

$ctx = driver_page_init();
$locale = $ctx['locale'];
$parcels = driver_fetch_parcels_by_status($ctx['driverId'], 'assigned');

driver_render_head(driver_t('deliveries_assigned', $locale), $ctx);
driver_render_deliveries_shell_start($ctx, 'assigned', $locale);
?>
<main class="drv-main drv-main-deliveries">
    <?php if ($parcels): ?>
    <ul class="drv-list">
        <?php foreach ($parcels as $p): ?>
        <li>
            <a href="<?= htmlspecialchars(driver_url('deliveries/details.php?id=' . $p['id'])) ?>" class="drv-list-item">
                <div class="drv-list-icon"><i class="fa-solid fa-box"></i></div>
                <div class="drv-list-body">
                    <div class="drv-list-title"><?= htmlspecialchars($p['tracking_number']) ?></div>
                    <div class="drv-list-meta"><?= htmlspecialchars($p['receiver_name'] ?? $p['receiver_address'] ?? '') ?></div>
                </div>
                <i class="fa-solid fa-chevron-right drv-list-chevron"></i>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php else: ?>
    <div class="drv-empty drv-empty-card">
        <i class="fa-solid fa-box-open"></i>
        <p><?= htmlspecialchars(driver_t('no_data', $locale)) ?></p>
        <span class="drv-subtitle"><?= $locale === 'fr' ? 'Scannez un colis ci-dessus pour commencer' : 'Scan a parcel above to get started' ?></span>
    </div>
    <?php endif; ?>
</main>
<?php
driver_render_bottom_nav('deliveries');
driver_render_scripts($ctx, ['scanContext' => 'deliveries']);
