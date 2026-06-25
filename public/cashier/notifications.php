<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = cashier_page_init();
$locale = $ctx['locale'];

cashier_render_head(cashier_t('notifications', $locale), $ctx);
cashier_render_shell_start('notifications', $ctx);
?>
<div class="cashier-page">
    <header class="cashier-page-head">
        <h1><?= htmlspecialchars(cashier_t('notifications', $locale)) ?></h1>
    </header>
    <button type="button" class="cashier-btn" id="cashierNotifMarkAll"><?= $locale === 'fr' ? 'Tout marquer lu' : 'Mark all read' ?></button>
    <ul id="cashierNotifList" class="cashier-notif-list">
        <li><?= htmlspecialchars(cashier_t('loading', $locale)) ?></li>
    </ul>
</div>
<?php
cashier_render_shell_end($ctx, ['cashier-notifications.js']);
