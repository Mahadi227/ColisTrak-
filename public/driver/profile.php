<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = driver_page_init();
$locale = $ctx['locale'];

driver_render_head(driver_t('profile_title', $locale), $ctx);
driver_render_header($ctx, ['title' => driver_t('profile_title', $locale)]);
?>
<main class="drv-main">
    <section class="drv-card" style="text-align:center;padding:24px">
        <div style="width:72px;height:72px;border-radius:50%;background:color-mix(in srgb,var(--ct-primary) 18%,transparent);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:1.8rem;color:var(--ct-primary)">
            <i class="fa-solid fa-user"></i>
        </div>
        <h2 style="margin:0 0 4px;font-size:1.2rem"><?= htmlspecialchars($ctx['driverName']) ?></h2>
        <p class="drv-subtitle"><?= htmlspecialchars(driver_t('vehicle', $locale)) ?>: <?= $ctx['mission']['vehicle_reg'] ?? '—' ?></p>
    </section>

    <nav class="drv-menu-grid" aria-label="Menu chauffeur">
        <a href="<?= htmlspecialchars(driver_url('schedule.php')) ?>" class="drv-menu-item">
            <i class="fa-solid fa-calendar-days"></i> <?= htmlspecialchars(driver_t('menu_schedule', $locale)) ?>
        </a>
        <a href="<?= htmlspecialchars(driver_url('earnings.php')) ?>" class="drv-menu-item">
            <i class="fa-solid fa-coins"></i> <?= htmlspecialchars(driver_t('menu_earnings', $locale)) ?>
        </a>
        <a href="<?= htmlspecialchars(driver_url('notifications.php')) ?>" class="drv-menu-item">
            <i class="fa-solid fa-bell"></i> <?= htmlspecialchars(driver_t('menu_notifications', $locale)) ?>
        </a>
        <a href="<?= htmlspecialchars(driver_url('chat.php')) ?>" class="drv-menu-item">
            <i class="fa-solid fa-comments"></i> <?= htmlspecialchars(driver_t('menu_chat', $locale)) ?>
        </a>
        <a href="<?= htmlspecialchars(Auth::url('communication/dashboard.php')) ?>" class="drv-menu-item">
            <i class="fa-solid fa-tower-broadcast"></i> <?= htmlspecialchars(driver_t('menu_communication', $locale)) ?>
        </a>
        <a href="<?= htmlspecialchars(driver_url('settings.php')) ?>" class="drv-menu-item">
            <i class="fa-solid fa-gear"></i> <?= htmlspecialchars(driver_t('menu_settings', $locale)) ?>
        </a>
        <a href="<?= htmlspecialchars(driver_url('vehicle/inspection.php')) ?>" class="drv-menu-item">
            <i class="fa-solid fa-truck"></i> <?= htmlspecialchars(driver_t('menu_vehicle', $locale)) ?>
        </a>
        <a href="<?= htmlspecialchars(driver_url('support/index.php')) ?>" class="drv-menu-item">
            <i class="fa-solid fa-headset"></i> <?= htmlspecialchars(driver_t('menu_support', $locale)) ?>
        </a>
    </nav>

    <a href="<?= htmlspecialchars($ctx['logoutUrl']) ?>" class="drv-btn drv-btn-danger" style="margin-top:8px">
        <i class="fa-solid fa-right-from-bracket"></i> <?= htmlspecialchars(driver_t('logout', $locale)) ?>
    </a>
</main>
<?php
driver_render_bottom_nav('more');
driver_render_scripts($ctx);
