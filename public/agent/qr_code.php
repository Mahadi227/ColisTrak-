<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agent_page_init();
$locale = $ctx['locale'];
$prefill = trim((string) ($_GET['code'] ?? ''));

agent_render_head(agent_t('qr_code', $locale), $ctx);
agent_render_shell_start('qr_code', $ctx);
?>
<div class="agent-page">
    <header class="agent-page-head">
        <h1><?= htmlspecialchars(agent_t('qr_code', $locale)) ?></h1>
    </header>

    <div class="agent-scan-bar">
        <input type="text" id="qrLookup" class="agent-input-lg" value="<?= htmlspecialchars($prefill) ?>" placeholder="<?= htmlspecialchars(agent_t('scan_hint', $locale)) ?>" autofocus>
        <button type="button" class="agent-btn agent-btn--primary" id="qrLookupBtn"><?= htmlspecialchars(agent_t('lookup', $locale)) ?></button>
    </div>

    <div id="qrDisplay" class="agent-qr-display" hidden>
        <img id="qrImage" src="" alt="QR" width="280" height="280">
        <p class="agent-tracking" id="qrTracking">—</p>
        <button type="button" class="agent-btn" id="qrPrintBtn"><i class="fa-solid fa-print"></i> <?= htmlspecialchars(agent_t('print', $locale)) ?></button>
    </div>
</div>
<?php
agent_render_shell_end($ctx, ['agent-qr.js']);
