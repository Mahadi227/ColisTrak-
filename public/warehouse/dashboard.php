<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\WarehousePortalService;

$ctx = warehouse_page_init();
$locale = $ctx['locale'];
$kpis = WarehousePortalService::dashboardKpis($ctx['db'], $ctx['agencyId']);

warehouse_render_head(warehouse_t('dashboard', $locale), $ctx);
warehouse_render_shell_start('dashboard', $ctx);
?>
<div class="wh-page">
    <header class="wh-page-head">
        <h1><?= htmlspecialchars(warehouse_t('dashboard', $locale)) ?></h1>
        <p><?= htmlspecialchars($ctx['roleLabel']) ?> · <?= htmlspecialchars(warehouse_t('today', $locale)) ?> <?= htmlspecialchars(date('d/m/Y')) ?></p>
    </header>

    <div class="wh-kpi-row">
        <?php
        $cards = [
            ['key' => 'incoming_count', 'icon' => 'fa-arrow-down', 'val' => $kpis['incoming']],
            ['key' => 'outgoing_count', 'icon' => 'fa-arrow-up', 'val' => $kpis['outgoing']],
            ['key' => 'in_slots', 'icon' => 'fa-boxes-stacked', 'val' => $kpis['in_slots']],
            ['key' => 'sort_pending', 'icon' => 'fa-sort', 'val' => $kpis['sort_pending']],
            ['key' => 'load_pending', 'icon' => 'fa-truck-ramp-box', 'val' => $kpis['load_pending']],
        ];
        foreach ($cards as $c): ?>
        <article class="wh-kpi">
            <i class="fa-solid <?= htmlspecialchars($c['icon']) ?>"></i>
            <strong><?= (int) $c['val'] ?></strong>
            <span><?= htmlspecialchars(warehouse_t($c['key'], $locale)) ?></span>
        </article>
        <?php endforeach; ?>
    </div>

    <section class="wh-actions-grid">
        <h2><?= htmlspecialchars(warehouse_t('quick_actions', $locale)) ?></h2>
        <div class="wh-action-btns">
            <a href="incoming.php" class="wh-action-btn is-primary" data-hotkey="I">
                <i class="fa-solid fa-arrow-down"></i>
                <span><?= htmlspecialchars(warehouse_t('incoming', $locale)) ?></span>
                <kbd>I</kbd>
            </a>
            <a href="outgoing.php" class="wh-action-btn" data-hotkey="O">
                <i class="fa-solid fa-arrow-up"></i>
                <span><?= htmlspecialchars(warehouse_t('outgoing', $locale)) ?></span>
                <kbd>O</kbd>
            </a>
            <a href="barcode_scanner.php" class="wh-action-btn" data-hotkey="B">
                <i class="fa-solid fa-barcode"></i>
                <span><?= htmlspecialchars(warehouse_t('barcode_scanner', $locale)) ?></span>
                <kbd>B</kbd>
            </a>
            <a href="qr_scanner.php" class="wh-action-btn" data-hotkey="Q">
                <i class="fa-solid fa-qrcode"></i>
                <span><?= htmlspecialchars(warehouse_t('qr_scanner', $locale)) ?></span>
                <kbd>Q</kbd>
            </a>
            <a href="sorting.php" class="wh-action-btn">
                <i class="fa-solid fa-sort"></i>
                <span><?= htmlspecialchars(warehouse_t('sorting', $locale)) ?></span>
            </a>
            <a href="loading.php" class="wh-action-btn">
                <i class="fa-solid fa-truck-ramp-box"></i>
                <span><?= htmlspecialchars(warehouse_t('loading', $locale)) ?></span>
                <?php if ($kpis['load_pending'] > 0): ?>
                <em class="wh-badge-count"><?= (int) $kpis['load_pending'] ?></em>
                <?php endif; ?>
            </a>
        </div>
        <p class="wh-hotkeys-hint">
            <?= htmlspecialchars(warehouse_t('hotkey_incoming', $locale)) ?> ·
            <?= htmlspecialchars(warehouse_t('hotkey_outgoing', $locale)) ?> ·
            <?= htmlspecialchars(warehouse_t('hotkey_barcode', $locale)) ?>
        </p>
    </section>

    <div class="wh-scan-bar wh-scan-bar--compact">
        <i class="fa-solid fa-barcode"></i>
        <input type="text" id="whDashScan" class="wh-input-xl" placeholder="<?= htmlspecialchars(warehouse_t('scan_hint', $locale)) ?>" autocomplete="off">
    </div>
    <div id="whDashResult" class="wh-card" hidden>
        <div id="whDashSummary" class="wh-parcel-summary"></div>
    </div>
</div>
<?php
warehouse_render_shell_end($ctx, ['warehouse-dashboard.js']);
