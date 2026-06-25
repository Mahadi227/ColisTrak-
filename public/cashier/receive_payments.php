<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = cashier_page_init();
$locale = $ctx['locale'];

cashier_render_head(cashier_t('receive_payments', $locale), $ctx);
cashier_render_shell_start('receive_payments', $ctx);
?>
<div class="cashier-page cashier-page--pay">
    <header class="cashier-page-head">
        <h1><?= htmlspecialchars(cashier_t('receive_payments', $locale)) ?></h1>
        <p><?= htmlspecialchars(cashier_t('parcel_readonly', $locale)) ?></p>
    </header>

    <div class="cashier-pay-flow">
        <div class="cashier-scan">
            <label><?= htmlspecialchars(cashier_t('tracking', $locale)) ?></label>
            <input type="text" id="payTracking" class="cashier-input-xl" autofocus placeholder="COL-…">
            <button type="button" class="cashier-btn" id="payLookupBtn"><?= htmlspecialchars($locale === 'fr' ? 'Chercher' : 'Lookup') ?></button>
        </div>

        <div id="payParcelCard" class="cashier-card" hidden>
            <div id="payParcelInfo"></div>
            <input type="hidden" id="payParcelId">
            <div class="cashier-form-row">
                <label><?= htmlspecialchars(cashier_t('amount', $locale)) ?></label>
                <input type="number" id="payAmount" class="cashier-input-lg" step="1" min="1">
            </div>
            <div class="cashier-form-row">
                <label><?= htmlspecialchars(cashier_t('method', $locale)) ?></label>
                <select id="payMethod" class="cashier-select-lg">
                    <option value="cash"><?= htmlspecialchars(cashier_t('cash', $locale)) ?></option>
                    <option value="mobile_money"><?= htmlspecialchars(cashier_t('mobile_money', $locale)) ?></option>
                    <option value="card"><?= htmlspecialchars(cashier_t('card', $locale)) ?></option>
                    <option value="bank_transfer"><?= htmlspecialchars(cashier_t('bank_transfer', $locale)) ?></option>
                </select>
            </div>
            <div class="cashier-form-row">
                <label><?= htmlspecialchars($locale === 'fr' ? 'Réf. transaction' : 'Transaction ref') ?></label>
                <input type="text" id="payTxnRef">
            </div>
            <button type="button" class="cashier-btn cashier-btn--primary cashier-btn--xl" id="paySubmitBtn">
                <i class="fa-solid fa-check"></i> <?= htmlspecialchars(cashier_t('receive', $locale)) ?>
            </button>
        </div>

        <div id="paySuccess" class="cashier-success" hidden>
            <h2><?= htmlspecialchars(cashier_t('payment_received', $locale)) ?></h2>
            <p id="paySuccessRef" class="cashier-mono"></p>
            <div class="cashier-form-actions">
                <a href="#" id="payReceiptLink" class="cashier-btn"><?= htmlspecialchars(cashier_t('receipts', $locale)) ?></a>
                <a href="#" id="payInvoiceLink" class="cashier-btn"><?= htmlspecialchars(cashier_t('invoices', $locale)) ?></a>
                <a href="receive_payments.php" class="cashier-btn cashier-btn--primary"><?= htmlspecialchars($locale === 'fr' ? 'Nouveau' : 'New') ?></a>
            </div>
        </div>
    </div>
</div>
<?php
cashier_render_shell_end($ctx, ['cashier-receive.js']);
