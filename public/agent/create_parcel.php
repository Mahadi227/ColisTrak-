<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\AgentPortalService;

$ctx = agent_page_init();
$locale = $ctx['locale'];
$destinations = AgentPortalService::listDestinationAgencies($ctx['db'], $ctx['agencyId']);

agent_render_head(agent_t('create_parcel', $locale), $ctx);
agent_render_shell_start('create_parcel', $ctx);
?>
<div class="agent-page agent-page--form">
    <header class="agent-page-head">
        <h1><?= htmlspecialchars(agent_t('create_parcel', $locale)) ?></h1>
        <p><?= htmlspecialchars($ctx['agencyName']) ?> → <?= htmlspecialchars(agent_t('destination', $locale)) ?></p>
    </header>

    <form id="agentCreateParcel" class="agent-form agent-form--fast" enctype="multipart/form-data">
        <input type="hidden" name="origin_agency_id" value="<?= (int) $ctx['agencyId'] ?>">

        <section class="agent-form-section">
            <h2><?= htmlspecialchars(agent_t('sender', $locale)) ?></h2>
            <div class="agent-customer-picker">
                <input type="search" id="senderSearch" placeholder="<?= htmlspecialchars(agent_t('search', $locale)) ?>" autocomplete="off">
                <div id="senderResults" class="agent-search-results" hidden></div>
                <input type="hidden" name="sender_customer_id" id="senderCustomerId">
                <input type="hidden" name="customer_full_name" id="newCustomerName">
                <input type="hidden" name="customer_phone" id="newCustomerPhone">
                <p id="senderSelected" class="agent-selected-customer agent-muted"><?= htmlspecialchars($locale === 'fr' ? 'Recherchez ou créez un expéditeur' : 'Search or quick-create sender') ?></p>
            </div>
        </section>

        <section class="agent-form-section">
            <h2><?= htmlspecialchars(agent_t('recipient', $locale)) ?></h2>
            <div class="agent-form-row">
                <label><?= htmlspecialchars(agent_t('name', $locale)) ?> *</label>
                <input type="text" name="receiver_name" required>
            </div>
            <div class="agent-form-row agent-form-row--half">
                <div>
                    <label><?= htmlspecialchars(agent_t('phone', $locale)) ?> *</label>
                    <input type="tel" name="receiver_phone" required>
                </div>
                <div>
                    <label><?= htmlspecialchars(agent_t('weight', $locale)) ?> *</label>
                    <input type="number" name="weight_kg" step="0.01" min="0.01" required value="1">
                </div>
            </div>
            <div class="agent-form-row">
                <label><?= htmlspecialchars(agent_t('address', $locale)) ?> *</label>
                <input type="text" name="receiver_address" required>
            </div>
        </section>

        <section class="agent-form-section">
            <div class="agent-form-row agent-form-row--half">
                <div>
                    <label><?= htmlspecialchars(agent_t('destination', $locale)) ?> *</label>
                    <select name="destination_agency_id" required>
                        <option value="">—</option>
                        <?php foreach ($destinations as $ag): ?>
                        <option value="<?= (int) $ag['id'] ?>"><?= htmlspecialchars($ag['name'] . ' (' . $ag['code'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label><?= htmlspecialchars(agent_t('notes', $locale)) ?></label>
                    <input type="text" name="notes">
                </div>
            </div>
        </section>

        <div class="agent-form-actions">
            <button type="submit" class="agent-btn agent-btn--primary agent-btn--xl">
                <i class="fa-solid fa-box"></i> <?= htmlspecialchars(agent_t('create', $locale)) ?>
            </button>
        </div>
    </form>

    <div id="agentCreateSuccess" class="agent-success-panel" hidden>
        <h2><?= htmlspecialchars(agent_t('parcel_created', $locale)) ?>!</h2>
        <p class="agent-tracking" id="createdTracking">—</p>
        <p class="agent-barcode-display" id="createdBarcode"></p>
        <div class="agent-label-preview" id="createdLabelPreview"></div>
        <div class="agent-form-actions">
            <button type="button" class="agent-btn agent-btn--primary" id="btnPrintLabel"><i class="fa-solid fa-print"></i> <?= htmlspecialchars(agent_t('print', $locale)) ?></button>
            <a href="create_parcel.php" class="agent-btn"><?= htmlspecialchars($locale === 'fr' ? 'Nouveau colis' : 'New parcel') ?></a>
            <a href="qr_code.php" class="agent-btn" id="btnViewQr"><i class="fa-solid fa-qrcode"></i> QR</a>
        </div>
    </div>
</div>
<?php
agent_render_shell_end($ctx, ['agent-create-parcel.js']);
