<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = cashier_page_init();
$locale = $ctx['locale'];

cashier_render_head(cashier_t('payment_history', $locale), $ctx);
cashier_render_shell_start('payment_history', $ctx);
?>
<div class="cashier-page">
    <header class="cashier-page-head">
        <h1><?= htmlspecialchars(cashier_t('payment_history', $locale)) ?></h1>
    </header>

    <div class="cashier-toolbar">
        <input type="search" id="historySearch" class="cashier-input" placeholder="<?= htmlspecialchars(cashier_t('search', $locale)) ?>">
        <button type="button" class="cashier-btn" id="historyRefresh"><i class="fa-solid fa-rotate"></i></button>
    </div>

    <div class="cashier-table-wrap">
        <table class="cashier-table" id="paymentHistoryTable">
            <thead>
                <tr>
                    <th><?= htmlspecialchars(cashier_t('reference', $locale)) ?></th>
                    <th><?= htmlspecialchars(cashier_t('amount', $locale)) ?></th>
                    <th><?= htmlspecialchars(cashier_t('method', $locale)) ?></th>
                    <th><?= htmlspecialchars(cashier_t('status', $locale)) ?></th>
                    <th><?= htmlspecialchars($locale === 'fr' ? 'Date' : 'Date') ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody><tr><td colspan="6"><?= htmlspecialchars(cashier_t('loading', $locale)) ?></td></tr></tbody>
        </table>
    </div>
</div>
<?php
cashier_render_shell_end($ctx, ['cashier-history.js']);
