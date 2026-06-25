<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

$ctx = driver_page_init();
$locale = $ctx['locale'];
$dest = $ctx['mission']['destination_name'] ?? '';

driver_render_head(driver_t('routes_navigation', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('routes/today.php'), 'title' => driver_t('routes_navigation', $locale)]);
?>
<main class="drv-main">
    <section class="drv-card" style="text-align:center;padding:28px 16px">
        <i class="fa-solid fa-location-arrow" style="font-size:3rem;color:var(--ct-primary);margin-bottom:16px"></i>
        <?php if ($dest): ?>
        <h2 style="margin:0 0 8px;font-size:1.15rem"><?= htmlspecialchars($dest) ?></h2>
        <p class="drv-subtitle" style="margin-bottom:20px"><?= htmlspecialchars($ctx['mission']['reference'] ?? '') ?></p>
        <a href="https://www.google.com/maps/dir/?api=1&destination=<?= urlencode($dest) ?>" target="_blank" rel="noopener" class="drv-btn drv-btn-primary">
            <i class="fa-brands fa-google"></i> Google Maps
        </a>
        <a href="https://waze.com/ul?q=<?= urlencode($dest) ?>" target="_blank" rel="noopener" class="drv-btn drv-btn-secondary" style="margin-top:10px">
            <i class="fa-brands fa-waze"></i> Waze
        </a>
        <?php else: ?>
        <p><?= htmlspecialchars(driver_t('no_active_mission', $locale)) ?></p>
        <?php endif; ?>
    </section>
</main>
<?php
driver_render_bottom_nav('route');
driver_render_scripts($ctx);
