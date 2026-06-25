<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agent_page_init();
$locale = $ctx['locale'];

agent_render_head(agent_t('print_labels', $locale), $ctx);
agent_render_shell_start('print_labels', $ctx);
?>
<div class="agent-page">
    <header class="agent-page-head">
        <h1><?= htmlspecialchars(agent_t('print_labels', $locale)) ?></h1>
    </header>

    <div class="agent-scan-bar">
        <input type="text" id="labelLookup" class="agent-input-lg" placeholder="<?= htmlspecialchars(agent_t('scan_hint', $locale)) ?>" autofocus>
        <button type="button" class="agent-btn agent-btn--primary" id="labelLookupBtn"><?= htmlspecialchars(agent_t('lookup', $locale)) ?></button>
    </div>

    <div id="labelPrintArea" class="agent-label-print-area" hidden>
        <div class="agent-shipping-label" id="shippingLabel">
            <div class="agent-label-header">
                <strong>ColisTrak</strong>
                <span id="labelAgency"><?= htmlspecialchars($ctx['agencyName']) ?></span>
            </div>
            <img id="labelQr" class="agent-label-qr" src="" alt="QR">
            <p class="agent-label-tracking" id="labelTracking">—</p>
            <p class="agent-label-barcode-text" id="labelBarcode">—</p>
            <svg id="labelBarcodeSvg" class="agent-label-barcode"></svg>
            <div class="agent-label-recipient">
                <small><?= htmlspecialchars(agent_t('recipient', $locale)) ?></small>
                <strong id="labelRecipient">—</strong>
                <span id="labelAddress">—</span>
            </div>
            <div class="agent-label-route">
                <span id="labelOrigin"><?= htmlspecialchars($ctx['agencyCode']) ?></span>
                <i class="fa-solid fa-arrow-right"></i>
                <span id="labelDest">—</span>
            </div>
        </div>
        <button type="button" class="agent-btn agent-btn--primary agent-btn--lg" id="btnDoPrint">
            <i class="fa-solid fa-print"></i> <?= htmlspecialchars(agent_t('print', $locale)) ?>
        </button>
    </div>
</div>
<?php
agent_render_shell_end($ctx, ['agent-labels.js']);
