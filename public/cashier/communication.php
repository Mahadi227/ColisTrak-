<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = cashier_page_init();
$locale = $ctx['locale'];

cashier_render_head(cashier_t('communication', $locale), $ctx);
cashier_render_shell_start('communication', $ctx);
?>
<div class="cashier-page">
    <header class="cashier-page-head">
        <h1><?= htmlspecialchars(cashier_t('communication', $locale)) ?></h1>
    </header>
    <div class="cashier-comm-links">
        <a href="<?= htmlspecialchars($ctx['commUrl']) ?>" class="cashier-action is-primary"><i class="fa-solid fa-tower-broadcast"></i> <?= htmlspecialchars(cashier_t('open_comm', $locale)) ?></a>
        <a href="<?= htmlspecialchars(Auth::url('communication/chat.php')) ?>" class="cashier-action"><i class="fa-solid fa-comments"></i> Chat</a>
    </div>
</div>
<?php
cashier_render_shell_end($ctx);
