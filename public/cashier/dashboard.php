<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\CashierPortalService;

$ctx = cashier_page_init();
$locale = $ctx['locale'];
$kpis = CashierPortalService::dashboardKpis($ctx['db'], $ctx['agencyId']);
$register = CashierPortalService::currentRegisterSession($ctx['db'], $ctx['agencyId'], $ctx['userId']);

cashier_render_head(cashier_t('dashboard', $locale), $ctx);
cashier_render_shell_start('dashboard', $ctx);
?>
<div class="cashier-page">
    <header class="cashier-page-head">
        <h1><?= htmlspecialchars(cashier_t('dashboard', $locale)) ?></h1>
        <p><?= htmlspecialchars(cashier_t('cashier_role', $locale)) ?> · <?= htmlspecialchars(date('d/m/Y')) ?></p>
    </header>

    <div class="cashier-kpi-row">
        <?php
        $cards = [
            ['key' => 'collected_today', 'icon' => 'fa-coins', 'val' => cashier_money((float) $kpis['collected_today'], $locale)],
            ['key' => 'payments_today', 'icon' => 'fa-receipt', 'val' => (string) $kpis['payments_today']],
            ['key' => 'cash_today', 'icon' => 'fa-money-bill', 'val' => cashier_money((float) $kpis['cash_today'], $locale)],
            ['key' => 'pending_refunds', 'icon' => 'fa-rotate-left', 'val' => (string) $kpis['pending_refunds']],
        ];
        foreach ($cards as $c): ?>
        <article class="cashier-kpi">
            <i class="fa-solid <?= htmlspecialchars($c['icon']) ?>"></i>
            <strong><?= htmlspecialchars($c['val']) ?></strong>
            <span><?= htmlspecialchars(cashier_t($c['key'], $locale)) ?></span>
        </article>
        <?php endforeach; ?>
    </div>

    <?php if ($register): ?>
    <div class="cashier-alert is-open"><?= htmlspecialchars(cashier_t('cash_register', $locale)) ?> — <?= htmlspecialchars($locale === 'fr' ? 'Session ouverte' : 'Session open') ?></div>
    <?php else: ?>
    <div class="cashier-alert is-warn"><a href="cash_register.php"><?= htmlspecialchars(cashier_t('open_register', $locale)) ?></a></div>
    <?php endif; ?>

    <section class="cashier-actions">
        <h2><?= htmlspecialchars(cashier_t('quick_actions', $locale)) ?></h2>
        <div class="cashier-action-grid">
            <a href="receive_payments.php" class="cashier-action is-primary"><i class="fa-solid fa-hand-holding-dollar"></i> <?= htmlspecialchars(cashier_t('receive_payments', $locale)) ?> <kbd>P</kbd></a>
            <a href="payment_history.php" class="cashier-action"><i class="fa-solid fa-clock-rotate-left"></i> <?= htmlspecialchars(cashier_t('payment_history', $locale)) ?></a>
            <a href="receipts.php" class="cashier-action"><i class="fa-solid fa-receipt"></i> <?= htmlspecialchars(cashier_t('receipts', $locale)) ?></a>
            <a href="daily_closing.php" class="cashier-action"><i class="fa-solid fa-door-closed"></i> <?= htmlspecialchars(cashier_t('daily_closing', $locale)) ?></a>
        </div>
    </section>
</div>
<?php
cashier_render_shell_end($ctx, ['cashier-dashboard.js']);
