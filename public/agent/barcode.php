<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agent_page_init();
$locale = $ctx['locale'];

agent_render_head(agent_t('barcode', $locale), $ctx);
agent_render_shell_start('barcode', $ctx);
?>
<div class="agent-page">
    <header class="agent-page-head">
        <h1><?= htmlspecialchars(agent_t('barcode', $locale)) ?></h1>
        <p><?= htmlspecialchars(agent_t('scan_hint', $locale)) ?></p>
    </header>

    <div class="agent-scan-bar agent-scan-bar--hero">
        <i class="fa-solid fa-barcode"></i>
        <input type="text" id="barcodeInput" class="agent-input-xl" placeholder="<?= htmlspecialchars(agent_t('tracking', $locale)) ?> / barcode" autofocus autocomplete="off">
    </div>

    <div id="barcodeResult" class="agent-card" hidden>
        <div class="agent-parcel-summary" id="barcodeSummary"></div>
        <a href="#" id="barcodeHistoryLink" class="agent-btn"><?= htmlspecialchars(agent_t('history', $locale)) ?> →</a>
    </div>
</div>
<?php
agent_render_shell_end($ctx, ['agent-barcode.js']);
