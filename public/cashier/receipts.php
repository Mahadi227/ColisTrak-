<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = cashier_page_init();
$locale = $ctx['locale'];
$prefill = trim((string) ($_GET['payment_id'] ?? ''));

cashier_render_head(cashier_t('receipts', $locale), $ctx);
cashier_render_shell_start('receipts', $ctx);
?>
<div class="cashier-page">
    <header class="cashier-page-head">
        <h1><?= htmlspecialchars(cashier_t('receipts', $locale)) ?></h1>
    </header>

    <div class="cashier-toolbar">
        <input type="text" id="receiptSearch" class="cashier-input" value="<?= htmlspecialchars($prefill) ?>" placeholder="<?= htmlspecialchars(cashier_t('reference', $locale)) ?>">
        <button type="button" class="cashier-btn cashier-btn--primary" id="receiptLoadBtn"><?= htmlspecialchars(cashier_t('generate', $locale)) ?></button>
    </div>

    <div id="receiptPrint" class="cashier-receipt-doc" hidden>
        <div class="cashier-receipt-header">
            <strong>ColisTrak</strong>
            <span><?= htmlspecialchars($ctx['agencyName']) ?></span>
        </div>
        <h2><?= htmlspecialchars($locale === 'fr' ? 'REÇU DE PAIEMENT' : 'PAYMENT RECEIPT') ?></h2>
        <dl id="receiptFields" class="cashier-dl"></dl>
        <button type="button" class="cashier-btn cashier-btn--primary" id="receiptPrintBtn"><i class="fa-solid fa-print"></i> <?= htmlspecialchars(cashier_t('print', $locale)) ?></button>
    </div>
</div>
<?php
cashier_render_shell_end($ctx, ['cashier-receipts.js']);
