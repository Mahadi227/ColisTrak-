<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = warehouse_page_init();
$locale = $ctx['locale'];

warehouse_render_head(warehouse_t('outgoing', $locale), $ctx);
warehouse_render_shell_start('outgoing', $ctx);
?>
<div class="wh-page">
    <header class="wh-page-head">
        <h1><?= htmlspecialchars(warehouse_t('outgoing', $locale)) ?></h1>
        <p><?= htmlspecialchars(warehouse_t('scan_hint', $locale)) ?></p>
    </header>

    <div class="wh-scan-bar wh-scan-bar--hero">
        <i class="fa-solid fa-arrow-up"></i>
        <input type="text" id="whOutgoingScan" class="wh-input-xl" placeholder="<?= htmlspecialchars(warehouse_t('tracking', $locale)) ?>" autofocus autocomplete="off">
        <button type="button" class="wh-btn wh-btn--primary" id="whOutgoingDispatch"><?= htmlspecialchars(warehouse_t('dispatch', $locale)) ?></button>
    </div>

    <div id="whOutgoingResult" class="wh-card" hidden>
        <div id="whOutgoingSummary" class="wh-parcel-summary"></div>
    </div>

    <section class="wh-card">
        <div class="wh-card-head">
            <h2><?= htmlspecialchars(warehouse_t('outgoing', $locale)) ?></h2>
        </div>
        <div id="whOutgoingList" class="wh-table-wrap">
            <p class="wh-muted"><?= htmlspecialchars(warehouse_t('loading', $locale)) ?></p>
        </div>
    </section>
</div>
<?php
warehouse_render_shell_end($ctx, ['warehouse-outgoing.js']);
