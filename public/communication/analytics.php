<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = comm_page_init();
$locale = $ctx['locale'];
$db = $ctx['db'];

if (!\App\Services\Communication\CommAnalyticsService::canViewAnalytics($db, $ctx['userId'], $ctx['roleSlug'])) {
    http_response_code(403);
    die('403 Forbidden');
}

comm_render_head(comm_t('comm_analytics', $locale), $ctx);
comm_render_shell_start('analytics', $ctx);
?>
<main class="ucc-page ucc-analytics-page">
    <header class="ucc-page-head ucc-analytics-head">
        <div>
            <h1><?= htmlspecialchars(comm_t('comm_analytics', $locale)) ?></h1>
            <p class="ucc-page-lead"><?= htmlspecialchars(comm_t('comm_analytics_lead', $locale)) ?></p>
        </div>
        <div class="ucc-analytics-actions">
            <a href="#" class="ucc-btn-sm" id="uccExportCsv"><i class="fa-solid fa-file-csv"></i> CSV</a>
            <a href="#" class="ucc-btn-sm" id="uccExportPrint"><i class="fa-solid fa-print"></i> PDF</a>
        </div>
    </header>

    <div class="ucc-sla-banner" id="uccSlaBanner" hidden>
        <i class="fa-solid fa-triangle-exclamation"></i>
        <div id="uccSlaBannerText"></div>
    </div>

    <div class="ucc-analytics-kpis" id="uccAnalyticsKpis">
        <section class="ucc-card ucc-stat-card"><span><?= htmlspecialchars(comm_t('comm_analytics_messages', $locale)) ?></span><strong id="kpiMessages">—</strong></section>
        <section class="ucc-card ucc-stat-card"><span><?= htmlspecialchars(comm_t('comm_calls', $locale)) ?></span><strong id="kpiCalls">—</strong></section>
        <section class="ucc-card ucc-stat-card"><span><?= htmlspecialchars(comm_t('comm_analytics_answered', $locale)) ?></span><strong id="kpiAnswered">—</strong></section>
        <section class="ucc-card ucc-stat-card"><span><?= htmlspecialchars(comm_t('comm_analytics_missed', $locale)) ?></span><strong id="kpiMissed">—</strong></section>
        <section class="ucc-card ucc-stat-card"><span><?= htmlspecialchars(comm_t('comm_support_queue', $locale)) ?></span><strong id="kpiQueue">—</strong></section>
        <section class="ucc-card ucc-stat-card"><span><?= htmlspecialchars(comm_t('comm_analytics_online', $locale)) ?></span><strong id="kpiOnline">—</strong></section>
    </div>

    <div class="ucc-analytics-grid">
        <section class="ucc-card">
            <h2><?= htmlspecialchars(comm_t('comm_analytics_volume', $locale)) ?></h2>
            <div class="ucc-bar-chart" id="uccChartMessages"></div>
        </section>
        <section class="ucc-card">
            <h2><?= htmlspecialchars(comm_t('comm_analytics_calls', $locale)) ?></h2>
            <div class="ucc-bar-chart" id="uccChartCalls"></div>
        </section>
        <section class="ucc-card">
            <h2><?= htmlspecialchars(comm_t('comm_analytics_outcomes', $locale)) ?></h2>
            <ul class="ucc-outcome-list" id="uccCallOutcomes"></ul>
        </section>
        <section class="ucc-card">
            <h2><?= htmlspecialchars(comm_t('comm_analytics_agents', $locale)) ?></h2>
            <ul class="ucc-agent-rank" id="uccTopAgents"></ul>
        </section>
        <section class="ucc-card ucc-sla-card">
            <h2><?= htmlspecialchars(comm_t('comm_sla', $locale)) ?></h2>
            <div id="uccSlaStatus" class="ucc-muted"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></div>
            <ul class="ucc-sla-recent" id="uccSlaRecent"></ul>
        </section>
    </div>
</main>
<script>
window.__UCC__ = <?= json_encode([
    'locale' => $locale,
    'api' => $ctx['apiBase'],
    'authApi' => $ctx['authApi'],
    'wsUrl' => $ctx['wsUrl'],
    'labels' => comm_translations()[$locale],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<?php
comm_render_shell_end($ctx, ['analytics.js']);
?>
