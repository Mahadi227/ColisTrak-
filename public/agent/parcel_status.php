<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agent_page_init();
$locale = $ctx['locale'];

agent_render_head(agent_t('parcel_status', $locale), $ctx);
agent_render_shell_start('parcel_status', $ctx);
?>
<div class="agent-page">
    <header class="agent-page-head">
        <h1><?= htmlspecialchars(agent_t('parcel_status', $locale)) ?></h1>
    </header>

    <div class="agent-scan-bar">
        <input type="text" id="statusLookup" class="agent-input-lg" placeholder="<?= htmlspecialchars(agent_t('scan_hint', $locale)) ?>" autofocus>
        <button type="button" class="agent-btn agent-btn--primary" id="statusLookupBtn"><?= htmlspecialchars(agent_t('lookup', $locale)) ?></button>
    </div>

    <div id="statusPanel" class="agent-card" hidden>
        <div id="statusParcelInfo" class="agent-parcel-summary"></div>
        <div class="agent-form-row">
            <label><?= htmlspecialchars(agent_t('status', $locale)) ?></label>
            <select id="statusSelect" class="agent-select-lg">
                <option value="pending">pending</option>
                <option value="received_at_agency">received_at_agency</option>
                <option value="processing">processing</option>
                <option value="in_transit">in_transit</option>
                <option value="out_for_delivery">out_for_delivery</option>
                <option value="delivered">delivered</option>
                <option value="returned">returned</option>
                <option value="cancelled">cancelled</option>
            </select>
        </div>
        <input type="hidden" id="statusParcelId">
        <button type="button" class="agent-btn agent-btn--primary agent-btn--lg" id="statusUpdateBtn">
            <?= htmlspecialchars(agent_t('update_status', $locale)) ?>
        </button>
    </div>
</div>
<?php
agent_render_shell_end($ctx, ['agent-status.js']);
