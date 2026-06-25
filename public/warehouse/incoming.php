<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = warehouse_page_init();
$locale = $ctx['locale'];

warehouse_render_head(warehouse_t('incoming', $locale), $ctx);
warehouse_render_shell_start('incoming', $ctx);
?>
<div class="wh-page">
    <header class="wh-page-head wh-page-head--split">
        <div>
            <h1><?= htmlspecialchars(warehouse_t('incoming', $locale)) ?></h1>
            <p><?= htmlspecialchars(warehouse_t('scan_hint', $locale)) ?></p>
        </div>
    </header>

    <div class="wh-scan-bar wh-scan-bar--hero">
        <i class="fa-solid fa-arrow-down"></i>
        <input type="text" id="whIncomingScan" class="wh-input-xl" placeholder="<?= htmlspecialchars(warehouse_t('tracking', $locale)) ?>" autofocus autocomplete="off">
        <button type="button" class="wh-btn wh-btn--primary" id="whIncomingReceive"><?= htmlspecialchars(warehouse_t('receive', $locale)) ?></button>
    </div>

    <div id="whIncomingResult" class="wh-card" hidden>
        <div id="whIncomingSummary" class="wh-parcel-summary"></div>
    </div>

    <section class="wh-card">
        <div class="wh-card-head">
            <h2><?= htmlspecialchars(warehouse_t('incoming', $locale)) ?></h2>
        </div>
        <div id="whIncomingList" class="wh-table-wrap">
            <p class="wh-muted"><?= htmlspecialchars(warehouse_t('loading', $locale)) ?></p>
        </div>
    </section>
</div>
<?php
warehouse_render_shell_end($ctx, ['warehouse-incoming.js']);
