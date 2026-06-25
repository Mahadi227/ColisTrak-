<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = cashier_page_init();
$locale = $ctx['locale'];

cashier_render_head(cashier_t('refund_requests', $locale), $ctx);
cashier_render_shell_start('refund_requests', $ctx);
?>
<div class="cashier-page">
    <header class="cashier-page-head cashier-page-head--split">
        <h1><?= htmlspecialchars(cashier_t('refund_requests', $locale)) ?></h1>
        <button type="button" class="cashier-btn cashier-btn--primary" id="refundNewBtn"><?= htmlspecialchars($locale === 'fr' ? 'Nouvelle demande' : 'New request') ?></button>
    </header>

    <select id="refundFilter" class="cashier-select">
        <option value="all">All</option>
        <option value="pending">pending</option>
        <option value="approved">approved</option>
        <option value="processed">processed</option>
        <option value="rejected">rejected</option>
    </select>

    <div id="refundList" class="cashier-list"></div>

    <dialog id="refundDialog" class="cashier-dialog">
        <form id="refundForm" class="cashier-form">
            <h2><?= htmlspecialchars($locale === 'fr' ? 'Demande de remboursement' : 'Refund request') ?></h2>
            <div class="cashier-form-row">
                <label>Payment ID</label>
                <input type="number" name="payment_id" required>
            </div>
            <div class="cashier-form-row">
                <label><?= htmlspecialchars(cashier_t('amount', $locale)) ?></label>
                <input type="number" name="amount" step="1" min="1" required>
            </div>
            <div class="cashier-form-row">
                <label><?= htmlspecialchars(cashier_t('reason', $locale)) ?></label>
                <textarea name="reason" required rows="3"></textarea>
            </div>
            <div class="cashier-form-actions">
                <button type="button" class="cashier-btn" id="refundCancel"><?= $locale === 'fr' ? 'Annuler' : 'Cancel' ?></button>
                <button type="submit" class="cashier-btn cashier-btn--primary"><?= htmlspecialchars(cashier_t('save', $locale)) ?></button>
            </div>
        </form>
    </dialog>
</div>
<?php
cashier_render_shell_end($ctx, ['cashier-refunds.js']);
