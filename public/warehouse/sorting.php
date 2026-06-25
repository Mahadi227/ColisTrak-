<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = warehouse_page_init();
$locale = $ctx['locale'];

warehouse_render_head(warehouse_t('sorting', $locale), $ctx);
warehouse_render_shell_start('sorting', $ctx);
?>
<div class="wh-page">
    <header class="wh-page-head">
        <h1><?= htmlspecialchars(warehouse_t('sorting', $locale)) ?></h1>
        <p><?= htmlspecialchars(warehouse_t('scan_hint', $locale)) ?></p>
    </header>

    <div class="wh-scan-bar wh-scan-bar--hero">
        <i class="fa-solid fa-sort"></i>
        <input type="text" id="whSortScan" class="wh-input-xl" placeholder="<?= htmlspecialchars(warehouse_t('tracking', $locale)) ?>" autofocus autocomplete="off">
        <select id="whSortLane" class="wh-select wh-select--lane" title="<?= htmlspecialchars(warehouse_t('sort_lane', $locale)) ?>">
            <option value="A">A</option>
            <option value="B">B</option>
            <option value="C">C</option>
            <option value="D">D</option>
        </select>
        <button type="button" class="wh-btn wh-btn--primary" id="whSortAdd"><?= htmlspecialchars(warehouse_t('add_sort', $locale)) ?></button>
    </div>

    <section class="wh-card">
        <div class="wh-card-head">
            <h2><?= htmlspecialchars(warehouse_t('sort_pending', $locale)) ?></h2>
        </div>
        <div id="whSortList" class="wh-table-wrap">
            <p class="wh-muted"><?= htmlspecialchars(warehouse_t('loading', $locale)) ?></p>
        </div>
    </section>
</div>
<?php
warehouse_render_shell_end($ctx, ['warehouse-sorting.js']);
