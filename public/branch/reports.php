<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\BranchPortalService;

$ctx = branch_page_init();
$locale = $ctx['locale'];
$kpis = BranchPortalService::dashboardKpis($ctx['db'], $ctx['agencyId']);
$perf = BranchPortalService::performanceMetrics($ctx['db'], $ctx['agencyId'], 30);
$ops = BranchPortalService::dailyOperations($ctx['db'], $ctx['agencyId']);

branch_render_head(branch_t('reports', $locale), $ctx);
branch_render_shell_start('reports', $ctx);
?>
<main class="branch-page">
    <header class="branch-page-head">
        <h1><?= htmlspecialchars(branch_t('reports', $locale)) ?></h1>
        <p><?= htmlspecialchars(branch_t('reports_lead', $locale)) ?></p>
        <button type="button" class="branch-btn" id="branchExportCsv"><i class="fa-solid fa-download"></i> <?= htmlspecialchars(branch_t('export_csv', $locale)) ?></button>
    </header>

    <section class="branch-card" id="branchReportData">
        <h2><?= htmlspecialchars($ctx['agencyName']) ?></h2>
        <div class="branch-report-grid">
            <?php
            $rows = array_merge($kpis, $perf, $ops);
            foreach ($rows as $key => $val):
                if (is_array($val)) {
                    continue;
                }
            ?>
            <div class="branch-report-row">
                <span><?= htmlspecialchars($key) ?></span>
                <strong><?= htmlspecialchars((string) $val) ?></strong>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?php
branch_render_shell_end($ctx, ['branch-reports.js']);
