<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = comm_page_init();
$locale = $ctx['locale'];

comm_render_head(comm_t('comm_dashboard', $locale), $ctx);
comm_render_shell_start('dashboard', $ctx);
?>
<main class="ucc-page">
    <header class="ucc-page-head">
        <h1><?= htmlspecialchars(comm_t('comm_dashboard', $locale)) ?></h1>
        <p class="ucc-page-lead"><?= htmlspecialchars(comm_t('comm_hub', $locale)) ?></p>
    </header>

    <div class="ucc-dash-grid" id="uccDashboard">
        <section class="ucc-card ucc-stat-card">
            <span><?= htmlspecialchars(comm_t('comm_unread', $locale)) ?></span>
            <strong id="uccStatUnread">—</strong>
        </section>
        <section class="ucc-card ucc-stat-card">
            <span><?= htmlspecialchars(comm_t('comm_active_threads', $locale)) ?></span>
            <strong id="uccStatThreads">—</strong>
        </section>
        <section class="ucc-card ucc-stat-card">
            <span><?= htmlspecialchars(comm_t('comm_notifications', $locale)) ?></span>
            <strong id="uccStatNotifs">—</strong>
        </section>
        <section class="ucc-card ucc-stat-card">
            <span><?= htmlspecialchars(comm_t('comm_support_queue', $locale)) ?></span>
            <strong id="uccStatQueue">—</strong>
        </section>
        <section class="ucc-card ucc-stat-card">
            <span><?= htmlspecialchars(comm_t('comm_call_active', $locale)) ?></span>
            <strong id="uccStatActiveCalls">—</strong>
        </section>
        <section class="ucc-card ucc-stat-card is-presence">
            <span><?= htmlspecialchars(comm_t('comm_online', $locale)) ?></span>
            <strong><span class="ucc-presence-dot"></span> <?= htmlspecialchars($ctx['userName']) ?></strong>
        </section>
    </div>

    <section class="ucc-card ucc-dash-recent">
        <header class="ucc-card-head">
            <h2><?= htmlspecialchars(comm_t('comm_chat', $locale)) ?></h2>
            <div class="ucc-card-actions">
                <?php if (\App\Services\Communication\CommAnalyticsService::canViewAnalytics($ctx['db'], $ctx['userId'], $ctx['roleSlug'])): ?>
                <a href="analytics.php" class="ucc-link"><?= htmlspecialchars(comm_t('comm_analytics', $locale)) ?> →</a>
                <?php endif; ?>
                <a href="chat.php" class="ucc-link"><?= htmlspecialchars(comm_t('comm_chat', $locale)) ?> →</a>
            </div>
        </header>
        <ul class="ucc-thread-list" id="uccDashThreads">
            <li class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></li>
        </ul>
    </section>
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
comm_render_shell_end($ctx, ['dashboard.js']);
?>
