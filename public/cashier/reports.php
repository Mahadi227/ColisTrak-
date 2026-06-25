<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\CashierPortalService;

$ctx = cashier_page_init();
$locale = $ctx['locale'];
$summary = CashierPortalService::reportsSummary($ctx['db'], $ctx['agencyId'], 7);

cashier_render_head(cashier_t('reports', $locale), $ctx);
cashier_render_shell_start('reports', $ctx);
?>
<div class="cashier-page">
    <header class="cashier-page-head">
        <h1><?= htmlspecialchars(cashier_t('reports', $locale)) ?></h1>
        <p>7 <?= htmlspecialchars($locale === 'fr' ? 'jours' : 'days') ?></p>
    </header>

    <div class="cashier-kpi-row">
        <article class="cashier-kpi">
            <strong><?= htmlspecialchars(cashier_money((float) $summary['total'], $locale)) ?></strong>
            <span><?= htmlspecialchars($locale === 'fr' ? 'Total encaissé' : 'Total collected') ?></span>
        </article>
        <article class="cashier-kpi">
            <strong><?= (int) $summary['count'] ?></strong>
            <span><?= htmlspecialchars(cashier_t('payments_today', $locale)) ?></span>
        </article>
        <article class="cashier-kpi">
            <strong><?= (int) $summary['refunds_pending'] ?></strong>
            <span><?= htmlspecialchars(cashier_t('pending_refunds', $locale)) ?></span>
        </article>
    </div>

    <button type="button" class="cashier-btn" id="exportReportCsv"><i class="fa-solid fa-download"></i> CSV</button>
    <div id="reportExport" class="cashier-card" hidden>
        <?php foreach ($summary as $k => $v): if (is_array($v)) continue; ?>
        <div class="cashier-report-row"><span><?= htmlspecialchars($k) ?></span><strong><?= htmlspecialchars((string) $v) ?></strong></div>
        <?php endforeach; ?>
    </div>
</div>
<?php
cashier_render_shell_end($ctx, ['cashier-reports.js']);
