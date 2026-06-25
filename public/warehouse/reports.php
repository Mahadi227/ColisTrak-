<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = warehouse_page_init();
$locale = $ctx['locale'];

warehouse_render_head(warehouse_t('reports', $locale), $ctx);
warehouse_render_shell_start('reports', $ctx);
?>
<div class="wh-page">
    <header class="wh-page-head wh-page-head--split">
        <div>
            <h1><?= htmlspecialchars(warehouse_t('reports', $locale)) ?></h1>
        </div>
        <select id="whReportDays" class="wh-select">
            <option value="7">7 <?= htmlspecialchars(warehouse_t('last_days', $locale)) ?></option>
            <option value="14">14 <?= htmlspecialchars(warehouse_t('last_days', $locale)) ?></option>
            <option value="30">30 <?= htmlspecialchars(warehouse_t('last_days', $locale)) ?></option>
        </select>
    </header>
    <div id="whReportKpis" class="wh-kpi-row">
        <p class="wh-muted"><?= htmlspecialchars(warehouse_t('loading', $locale)) ?></p>
    </div>
</div>
<?php
warehouse_render_shell_end($ctx, ['warehouse-reports.js']);
