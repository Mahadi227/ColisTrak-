<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\CashierPortalService;

$ctx = cashier_page_init();
$locale = $ctx['locale'];
$session = CashierPortalService::currentRegisterSession($ctx['db'], $ctx['agencyId'], $ctx['userId']);

cashier_render_head(cashier_t('cash_register', $locale), $ctx);
cashier_render_shell_start('cash_register', $ctx);
?>
<div class="cashier-page">
    <header class="cashier-page-head">
        <h1><?= htmlspecialchars(cashier_t('cash_register', $locale)) ?></h1>
    </header>

    <?php if ($session): ?>
    <section class="cashier-card">
        <h2><?= htmlspecialchars($locale === 'fr' ? 'Session en cours' : 'Active session') ?></h2>
        <p><?= htmlspecialchars($locale === 'fr' ? 'Ouverte le' : 'Opened') ?>: <?= htmlspecialchars((string) $session['opened_at']) ?></p>
        <p><?= htmlspecialchars(cashier_t('opening_float', $locale)) ?>: <?= htmlspecialchars(cashier_money((float) $session['opening_float'], $locale)) ?></p>
        <a href="daily_closing.php" class="cashier-btn cashier-btn--primary"><?= htmlspecialchars(cashier_t('close_register', $locale)) ?></a>
    </section>
    <?php else: ?>
    <form id="openRegisterForm" class="cashier-form">
        <div class="cashier-form-row">
            <label><?= htmlspecialchars(cashier_t('opening_float', $locale)) ?></label>
            <input type="number" name="opening_float" step="1" min="0" value="0" class="cashier-input-lg">
        </div>
        <button type="submit" class="cashier-btn cashier-btn--primary cashier-btn--xl"><?= htmlspecialchars(cashier_t('open_register', $locale)) ?></button>
    </form>
    <?php endif; ?>
</div>
<?php
cashier_render_shell_end($ctx, ['cashier-register.js']);
