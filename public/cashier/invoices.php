<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = cashier_page_init();
$locale = $ctx['locale'];
$prefill = trim((string) ($_GET['payment_id'] ?? ''));

cashier_render_head(cashier_t('invoices', $locale), $ctx);
cashier_render_shell_start('invoices', $ctx);
?>
<div class="cashier-page">
    <header class="cashier-page-head">
        <h1><?= htmlspecialchars(cashier_t('invoices', $locale)) ?></h1>
    </header>

    <div class="cashier-toolbar">
        <input type="number" id="invoicePaymentId" class="cashier-input" value="<?= htmlspecialchars($prefill) ?>" placeholder="Payment ID">
        <button type="button" class="cashier-btn cashier-btn--primary" id="invoiceGenBtn"><?= htmlspecialchars(cashier_t('generate', $locale)) ?></button>
    </div>

    <div id="invoiceDoc" class="cashier-invoice-doc" hidden>
        <div class="cashier-receipt-header">
            <strong>ColisTrak</strong>
            <span><?= htmlspecialchars($ctx['agencyName']) ?></span>
        </div>
        <h2><?= htmlspecialchars($locale === 'fr' ? 'FACTURE' : 'INVOICE') ?></h2>
        <dl id="invoiceFields" class="cashier-dl"></dl>
        <button type="button" class="cashier-btn cashier-btn--primary" id="invoicePrintBtn"><i class="fa-solid fa-print"></i> <?= htmlspecialchars(cashier_t('print', $locale)) ?></button>
    </div>
</div>
<?php
cashier_render_shell_end($ctx, ['cashier-invoices.js']);
