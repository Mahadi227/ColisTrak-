<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\BranchPortalService;

$ctx = branch_page_init();
$locale = $ctx['locale'];
$metrics = BranchPortalService::performanceMetrics($ctx['db'], $ctx['agencyId'], 30);

branch_render_head(branch_t('performance', $locale), $ctx);
branch_render_shell_start('performance', $ctx);
?>
<main class="branch-page">
    <header class="branch-page-head">
        <h1><?= htmlspecialchars(branch_t('performance', $locale)) ?></h1>
        <p><?= htmlspecialchars(branch_t('performance_lead', $locale)) ?></p>
    </header>

    <div class="branch-stat-grid branch-stat-grid--4">
        <?php
        $items = [
            ['key' => 'parcels_created', 'val' => $metrics['parcels_created']],
            ['key' => 'parcels_delivered', 'val' => $metrics['parcels_delivered']],
            ['key' => 'parcels_failed', 'val' => $metrics['parcels_failed']],
            ['key' => 'missions_completed', 'val' => $metrics['missions_completed']],
            ['key' => 'success_rate', 'val' => $metrics['success_rate'] . '%'],
        ];
        foreach ($items as $item): ?>
        <article class="branch-stat-card">
            <span class="branch-stat-value"><?= htmlspecialchars((string) $item['val']) ?></span>
            <span class="branch-stat-label"><?= htmlspecialchars(branch_t($item['key'], $locale)) ?></span>
        </article>
        <?php endforeach; ?>
    </div>

    <section class="branch-card" id="branchPerformanceChart" data-days="<?= (int) $metrics['days'] ?>">
        <h2><?= htmlspecialchars(branch_t('performance', $locale)) ?> (<?= (int) $metrics['days'] ?> <?= htmlspecialchars($locale === 'fr' ? 'jours' : 'days') ?>)</h2>
        <canvas id="branchPerfCanvas" height="120"></canvas>
    </section>
</main>
<?php
branch_render_shell_end($ctx, ['branch-performance.js']);
