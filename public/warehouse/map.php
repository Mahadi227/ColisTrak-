<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = warehouse_page_init();
$locale = $ctx['locale'];

warehouse_render_head(warehouse_t('map', $locale), $ctx);
warehouse_render_shell_start('map', $ctx);
?>
<div class="wh-page wh-page--wide">
    <header class="wh-page-head">
        <h1><?= htmlspecialchars(warehouse_t('map', $locale)) ?></h1>
        <p><?= htmlspecialchars($locale === 'fr' ? 'Zones et emplacements en temps réel' : 'Live zones and slots') ?></p>
    </header>
    <div id="whMapGrid" class="wh-map-grid">
        <p class="wh-muted"><?= htmlspecialchars(warehouse_t('loading', $locale)) ?></p>
    </div>
</div>
<?php
warehouse_render_shell_end($ctx, ['warehouse-map.js']);
