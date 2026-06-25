<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = driver_page_init();
$locale = $ctx['locale'];
$mission = $ctx['mission'];
$stats = $ctx['stats'];

driver_render_head(driver_t('dashboard_title', $locale), $ctx);
driver_render_header($ctx);
?>
<main class="drv-main">
    <div>
        <h1 class="drv-page-title" style="font-size:1.35rem;margin:0 0 4px"><?= htmlspecialchars(driver_t('dashboard_title', $locale)) ?></h1>
        <p class="drv-subtitle"><?= htmlspecialchars(driver_t('dashboard_subtitle', $locale)) ?></p>
    </div>

    <div class="drv-stats">
        <div class="drv-stat">
            <div class="drv-stat-value"><?= (int) $stats['delivered_today'] ?></div>
            <div class="drv-stat-label"><?= htmlspecialchars(driver_t('deliveries_done', $locale)) ?></div>
        </div>
        <div class="drv-stat">
            <div class="drv-stat-value"><?= (int) $stats['remaining'] ?></div>
            <div class="drv-stat-label"><?= htmlspecialchars(driver_t('deliveries_remaining', $locale)) ?></div>
        </div>
    </div>

    <?php if ($mission): ?>
    <section class="drv-card">
        <div class="drv-card-header">
            <span class="drv-card-title"><?= htmlspecialchars(driver_t('active_mission', $locale)) ?></span>
            <span class="drv-badge <?= $mission['status'] === 'in_progress' ? 'is-success' : '' ?>">
                <?= htmlspecialchars(driver_mission_status_label($mission['status'], $locale)) ?>
            </span>
        </div>
        <div class="drv-route">
            <div class="drv-route-point is-start">
                <div class="drv-route-label"><?= $locale === 'fr' ? 'Départ' : 'Origin' ?></div>
                <div class="drv-route-value"><?= htmlspecialchars($mission['origin_name']) ?></div>
            </div>
            <div class="drv-route-point is-end">
                <div class="drv-route-label"><?= $locale === 'fr' ? 'Arrivée' : 'Destination' ?></div>
                <div class="drv-route-value"><?= htmlspecialchars($mission['destination_name']) ?></div>
            </div>
        </div>
        <p class="drv-list-meta" style="margin-bottom:12px">
            <i class="fa-solid fa-hashtag"></i> <?= htmlspecialchars($mission['reference']) ?>
            &nbsp;·&nbsp;
            <i class="fa-solid fa-truck"></i> <?= htmlspecialchars($mission['vehicle_reg'] ?? '') ?>
        </p>
        <a href="<?= htmlspecialchars(driver_url('routes/navigation.php')) ?>" class="drv-btn drv-btn-primary">
            <i class="fa-solid fa-location-arrow"></i>
            <?= htmlspecialchars(driver_t('start_navigation', $locale)) ?>
        </a>
        <?php if ($mission['status'] === 'scheduled'): ?>
        <button type="button" class="drv-btn drv-btn-secondary" style="margin-top:10px" data-mission-start="<?= (int) $mission['id'] ?>">
            <i class="fa-solid fa-play"></i> <?= $locale === 'fr' ? 'Démarrer la mission' : 'Start mission' ?>
        </button>
        <?php endif; ?>
    </section>
    <?php else: ?>
    <section class="drv-card drv-empty">
        <i class="fa-solid fa-route"></i>
        <p><?= htmlspecialchars(driver_t('no_active_mission', $locale)) ?></p>
    </section>
    <?php endif; ?>

    <section>
        <h2 class="drv-section-title"><?= $locale === 'fr' ? 'Actions rapides' : 'Quick actions' ?></h2>
        <div class="drv-quick-grid">
            <a href="<?= htmlspecialchars(driver_url('parcels/scan.php')) ?>" class="drv-quick-btn">
                <i class="fa-solid fa-qrcode"></i>
                <?= htmlspecialchars(driver_t('quick_scan', $locale)) ?>
            </a>
            <a href="<?= htmlspecialchars(driver_url('deliveries/proof.php')) ?>" class="drv-quick-btn">
                <i class="fa-solid fa-camera"></i>
                <?= htmlspecialchars(driver_t('quick_proof', $locale)) ?>
            </a>
            <a href="<?= htmlspecialchars(driver_url('routes/navigation.php')) ?>" class="drv-quick-btn">
                <i class="fa-solid fa-compass"></i>
                <?= htmlspecialchars(driver_t('quick_navigate', $locale)) ?>
            </a>
        </div>
    </section>

    <?php if ($stats['remaining'] > 0): ?>
    <section>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <h2 class="drv-section-title" style="margin:0"><?= htmlspecialchars(driver_t('next_stop', $locale)) ?></h2>
            <a href="<?= htmlspecialchars(driver_url('deliveries/active.php')) ?>" style="font-size:0.85rem;color:var(--ct-primary);text-decoration:none;font-weight:600">
                <?= htmlspecialchars(driver_t('view_all', $locale)) ?>
            </a>
        </div>
        <?php
        $nextParcels = driver_fetch_parcels_by_status($ctx['driverId'], 'active');
        if ($nextParcels):
            $p = $nextParcels[0];
        ?>
        <a href="<?= htmlspecialchars(driver_url('deliveries/details.php?id=' . $p['id'])) ?>" class="drv-list-item">
            <div class="drv-list-icon"><i class="fa-solid fa-box"></i></div>
            <div class="drv-list-body">
                <div class="drv-list-title"><?= htmlspecialchars($p['tracking_number']) ?></div>
                <div class="drv-list-meta"><?= htmlspecialchars($p['receiver_name'] ?? $p['receiver_city'] ?? '') ?></div>
            </div>
            <i class="fa-solid fa-chevron-right drv-list-chevron"></i>
        </a>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</main>
<?php
driver_render_bottom_nav('home');
driver_render_scripts($ctx);
