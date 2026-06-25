<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = warehouse_page_init();
$locale = $ctx['locale'];

warehouse_render_head(warehouse_t('communication', $locale), $ctx);
warehouse_render_shell_start('communication', $ctx);
?>
<div class="wh-page">
    <header class="wh-page-head">
        <h1><?= htmlspecialchars(warehouse_t('communication', $locale)) ?></h1>
    </header>
    <div class="wh-comm-links">
        <a href="<?= htmlspecialchars($ctx['commUrl']) ?>" class="wh-action-btn is-primary"><i class="fa-solid fa-tower-broadcast"></i> <?= htmlspecialchars(warehouse_t('open_comm', $locale)) ?></a>
        <a href="<?= htmlspecialchars(Auth::url('communication/chat.php')) ?>" class="wh-action-btn"><i class="fa-solid fa-comments"></i> Chat</a>
    </div>
</div>
<?php
warehouse_render_shell_end($ctx);
