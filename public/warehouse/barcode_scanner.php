<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = warehouse_page_init();
$locale = $ctx['locale'];

warehouse_render_head(warehouse_t('barcode_scanner', $locale), $ctx);
warehouse_render_shell_start('barcode_scanner', $ctx);
?>
<div class="wh-page">
    <header class="wh-page-head">
        <h1><?= htmlspecialchars(warehouse_t('barcode_scanner', $locale)) ?></h1>
        <p><?= htmlspecialchars(warehouse_t('scan_hint', $locale)) ?></p>
    </header>

    <div class="wh-scan-bar wh-scan-bar--hero">
        <i class="fa-solid fa-barcode"></i>
        <input type="text" id="whBarcodeInput" class="wh-input-xl" placeholder="<?= htmlspecialchars(warehouse_t('tracking', $locale)) ?> / barcode" autofocus autocomplete="off">
    </div>

    <div id="whBarcodeResult" class="wh-card" hidden>
        <svg id="whBarcodeSvg" class="wh-barcode-svg" height="48"></svg>
        <div id="whBarcodeSummary" class="wh-parcel-summary"></div>
        <div class="wh-action-row">
            <button type="button" class="wh-btn wh-btn--primary" id="whBarcodeReceive"><?= htmlspecialchars(warehouse_t('receive', $locale)) ?></button>
            <select id="whBarcodeSlot" class="wh-select">
                <option value=""><?= htmlspecialchars(warehouse_t('assign_slot', $locale)) ?>…</option>
            </select>
            <button type="button" class="wh-btn" id="whBarcodeAssign"><?= htmlspecialchars(warehouse_t('assign_slot', $locale)) ?></button>
        </div>
    </div>
</div>
<?php
warehouse_render_shell_end($ctx, ['warehouse-barcode.js']);
