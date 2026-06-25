<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = warehouse_page_init();
$locale = $ctx['locale'];

warehouse_render_head(warehouse_t('qr_scanner', $locale), $ctx);
warehouse_render_shell_start('qr_scanner', $ctx);
?>
<div class="wh-page">
    <header class="wh-page-head">
        <h1><?= htmlspecialchars(warehouse_t('qr_scanner', $locale)) ?></h1>
        <p><?= htmlspecialchars(warehouse_t('scan_hint', $locale)) ?></p>
    </header>

    <div class="wh-scan-bar wh-scan-bar--hero">
        <i class="fa-solid fa-qrcode"></i>
        <input type="text" id="whQrInput" class="wh-input-xl" placeholder="QR / <?= htmlspecialchars(warehouse_t('tracking', $locale)) ?>" autofocus autocomplete="off">
    </div>

    <div id="whQrResult" class="wh-card wh-qr-card" hidden>
        <div class="wh-qr-preview" id="whQrPreview"></div>
        <div id="whQrSummary" class="wh-parcel-summary"></div>
        <div class="wh-action-row">
            <button type="button" class="wh-btn wh-btn--primary" id="whQrReceive"><?= htmlspecialchars(warehouse_t('receive', $locale)) ?></button>
            <a href="sorting.php" class="wh-btn"><?= htmlspecialchars(warehouse_t('sorting', $locale)) ?></a>
            <a href="loading.php" class="wh-btn"><?= htmlspecialchars(warehouse_t('loading', $locale)) ?></a>
        </div>
    </div>
</div>
<?php
warehouse_render_shell_end($ctx, ['warehouse-qr.js']);
