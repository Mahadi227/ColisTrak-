<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\CashierPortalService;

$ctx = cashier_page_init();
$locale = $ctx['locale'];
$report = CashierPortalService::dailyClosingReport($ctx['db'], $ctx['agencyId']);
$session = CashierPortalService::currentRegisterSession($ctx['db'], $ctx['agencyId'], $ctx['userId']);

cashier_render_head(cashier_t('daily_closing', $locale), $ctx);
cashier_render_shell_start('daily_closing', $ctx);
?>
<div class="cashier-page">
    <header class="cashier-page-head">
        <h1><?= htmlspecialchars(cashier_t('daily_closing', $locale)) ?></h1>
        <p><?= htmlspecialchars($report['date']) ?></p>
    </header>

    <div class="cashier-kpi-row">
        <article class="cashier-kpi">
            <strong><?= htmlspecialchars(cashier_money((float) $report['total_collected'], $locale)) ?></strong>
            <span><?= htmlspecialchars(cashier_t('collected_today', $locale)) ?></span>
        </article>
        <article class="cashier-kpi">
            <strong><?= (int) $report['payment_count'] ?></strong>
            <span><?= htmlspecialchars(cashier_t('payments_today', $locale)) ?></span>
        </article>
    </div>

    <section class="cashier-card">
        <h2><?= htmlspecialchars($locale === 'fr' ? 'Par mode de paiement' : 'By payment method') ?></h2>
        <ul class="cashier-method-list">
            <?php foreach ($report['by_method'] as $row): ?>
            <li><span><?= htmlspecialchars((string) $row['method']) ?></span> <strong><?= htmlspecialchars(cashier_money((float) $row['total'], $locale)) ?></strong> (<?= (int) $row['cnt'] ?>)</li>
            <?php endforeach; ?>
            <?php if ($report['by_method'] === []): ?>
            <li class="cashier-muted"><?= htmlspecialchars(cashier_t('no_data', $locale)) ?></li>
            <?php endif; ?>
        </ul>
    </section>

    <?php if ($session): ?>
    <section class="cashier-card">
        <h2><?= htmlspecialchars(cashier_t('close_register', $locale)) ?></h2>
        <form id="closeRegisterForm" class="cashier-form">
            <div class="cashier-form-row">
                <label><?= htmlspecialchars(cashier_t('closing_cash', $locale)) ?></label>
                <input type="number" name="closing_cash" step="1" min="0" required class="cashier-input-lg">
            </div>
            <div class="cashier-form-row">
                <label><?= htmlspecialchars(cashier_t('reason', $locale)) ?> / notes</label>
                <input type="text" name="notes">
            </div>
            <button type="submit" class="cashier-btn cashier-btn--primary"><?= htmlspecialchars(cashier_t('close_register', $locale)) ?></button>
        </form>
        <div id="closeResult" hidden></div>
    </section>
    <?php endif; ?>
</div>
<?php
cashier_render_shell_end($ctx, ['cashier-closing.js']);
