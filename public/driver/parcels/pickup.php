<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

$ctx = driver_page_init();
$locale = $ctx['locale'];

driver_render_head(driver_t('parcels_pickup', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('dashboard.php'), 'title' => driver_t('parcels_pickup', $locale)]);
?>
<main class="drv-main">
    <a href="<?= htmlspecialchars(driver_url('parcels/scan.php?mode=pickup')) ?>" class="drv-scan-zone" style="text-decoration:none;color:inherit">
        <i class="fa-solid fa-qrcode"></i>
        <strong><?= htmlspecialchars(driver_t('quick_scan', $locale)) ?></strong>
        <span class="drv-subtitle"><?= $locale === 'fr' ? 'Scannez les colis à charger' : 'Scan parcels to load' ?></span>
    </a>

    <p class="drv-subtitle" style="text-align:center">
        <?= $locale === 'fr' ? 'Mission :' : 'Mission:' ?>
        <?= htmlspecialchars($ctx['mission']['reference'] ?? '—') ?>
    </p>
</main>
<?php
driver_render_bottom_nav('scan');
driver_render_scripts($ctx);
