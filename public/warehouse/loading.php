<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = warehouse_page_init();
$locale = $ctx['locale'];

warehouse_render_head(warehouse_t('loading', $locale), $ctx);
warehouse_render_shell_start('loading', $ctx);
?>
<div class="wh-page">
    <header class="wh-page-head">
        <h1><?= htmlspecialchars(warehouse_t('loading', $locale)) ?></h1>
        <p><?= htmlspecialchars(warehouse_t('scan_hint', $locale)) ?></p>
    </header>

    <div class="wh-scan-bar wh-scan-bar--hero">
        <i class="fa-solid fa-truck-ramp-box"></i>
        <input type="text" id="whLoadScan" class="wh-input-xl" placeholder="<?= htmlspecialchars(warehouse_t('tracking', $locale)) ?>" autofocus autocomplete="off">
        <button type="button" class="wh-btn wh-btn--primary" id="whLoadAdd"><?= htmlspecialchars(warehouse_t('add_loading', $locale)) ?></button>
    </div>

    <section class="wh-card">
        <div class="wh-card-head">
            <h2><?= htmlspecialchars(warehouse_t('load_pending', $locale)) ?></h2>
        </div>
        <div id="whLoadList" class="wh-table-wrap">
            <p class="wh-muted"><?= htmlspecialchars(warehouse_t('loading', $locale)) ?></p>
        </div>
    </section>
</div>
<?php
warehouse_render_shell_end($ctx, ['warehouse-loading.js']);
