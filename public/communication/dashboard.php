<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\Communication\CommAnalyticsService;
use App\Services\Communication\CommPermission;

$ctx = comm_page_init();
$locale = $ctx['locale'];
$canAnalytics = CommAnalyticsService::canViewAnalytics($ctx['db'], $ctx['userId'], $ctx['roleSlug']);
$canDispatch = CommPermission::canViewAllThreads($ctx['db'], $ctx['userId'], $ctx['roleSlug']);
$isStaff = CommPermission::isStaffRole($ctx['roleSlug']);

comm_render_head(comm_t('comm_dashboard', $locale), $ctx);
comm_render_shell_start('dashboard', $ctx);
?>
<main class="ucc-page ucc-dash-page">
    <header class="ucc-page-head ucc-dash-head">
        <div>
            <h1><?= htmlspecialchars(comm_t('comm_dashboard', $locale)) ?></h1>
            <p class="ucc-page-lead"><?= htmlspecialchars(comm_t('comm_dash_lead', $locale)) ?></p>
            <p class="ucc-dash-meta" id="uccDashUpdated" aria-live="polite"></p>
        </div>
        <button type="button" class="ucc-btn-sm" id="uccDashRefresh" title="<?= htmlspecialchars(comm_t('comm_dash_refresh', $locale)) ?>">
            <i class="fa-solid fa-rotate"></i> <?= htmlspecialchars(comm_t('comm_dash_refresh', $locale)) ?>
        </button>
    </header>

    <?php if ($canAnalytics): ?>
    <div class="ucc-sla-banner" id="uccDashSlaBanner" hidden>
        <i class="fa-solid fa-triangle-exclamation"></i>
        <div id="uccDashSlaText"></div>
    </div>
    <?php endif; ?>

    <nav class="ucc-dash-quick" aria-label="<?= htmlspecialchars(comm_t('comm_dash_quick_actions', $locale)) ?>">
        <a href="chat.php" class="ucc-dash-quick-btn">
            <i class="fa-solid fa-comments"></i>
            <span><?= htmlspecialchars(comm_t('comm_chat', $locale)) ?></span>
        </a>
        <a href="calls.php" class="ucc-dash-quick-btn">
            <i class="fa-solid fa-phone"></i>
            <span><?= htmlspecialchars(comm_t('comm_calls', $locale)) ?></span>
        </a>
        <a href="video_calls.php" class="ucc-dash-quick-btn">
            <i class="fa-solid fa-video"></i>
            <span><?= htmlspecialchars(comm_t('comm_video', $locale)) ?></span>
        </a>
        <?php if ($isStaff): ?>
        <a href="support.php" class="ucc-dash-quick-btn">
            <i class="fa-solid fa-headset"></i>
            <span><?= htmlspecialchars(comm_t('comm_support', $locale)) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canDispatch): ?>
        <a href="dispatch_inbox.php" class="ucc-dash-quick-btn">
            <i class="fa-solid fa-inbox"></i>
            <span><?= htmlspecialchars(comm_t('comm_dispatch_inbox', $locale)) ?></span>
        </a>
        <?php endif; ?>
        <?php if ($canAnalytics): ?>
        <a href="analytics.php" class="ucc-dash-quick-btn">
            <i class="fa-solid fa-chart-line"></i>
            <span><?= htmlspecialchars(comm_t('comm_analytics', $locale)) ?></span>
        </a>
        <?php endif; ?>
    </nav>

    <div class="ucc-dash-grid" id="uccDashboard">
        <a href="chat.php" class="ucc-card ucc-stat-card ucc-stat-link">
            <i class="fa-solid fa-envelope ucc-stat-icon"></i>
            <span><?= htmlspecialchars(comm_t('comm_unread', $locale)) ?></span>
            <strong id="uccStatUnread">—</strong>
        </a>
        <a href="chat.php" class="ucc-card ucc-stat-card ucc-stat-link">
            <i class="fa-solid fa-comments ucc-stat-icon"></i>
            <span><?= htmlspecialchars(comm_t('comm_active_threads', $locale)) ?></span>
            <strong id="uccStatThreads">—</strong>
        </a>
        <a href="#uccDashNotifs" class="ucc-card ucc-stat-card ucc-stat-link">
            <i class="fa-solid fa-bell ucc-stat-icon"></i>
            <span><?= htmlspecialchars(comm_t('comm_notifications', $locale)) ?></span>
            <strong id="uccStatNotifs">—</strong>
        </a>
        <?php if ($canDispatch): ?>
        <a href="dispatch_inbox.php" class="ucc-card ucc-stat-card ucc-stat-link">
            <i class="fa-solid fa-inbox ucc-stat-icon"></i>
            <span><?= htmlspecialchars(comm_t('comm_dash_dispatch_pending', $locale)) ?></span>
            <strong id="uccStatDispatch">—</strong>
        </a>
        <?php endif; ?>
        <?php if ($isStaff): ?>
        <a href="support.php" class="ucc-card ucc-stat-card ucc-stat-link">
            <i class="fa-solid fa-users-line ucc-stat-icon"></i>
            <span><?= htmlspecialchars(comm_t('comm_support_queue', $locale)) ?></span>
            <strong id="uccStatQueue">—</strong>
        </a>
        <?php endif; ?>
        <a href="calls.php" class="ucc-card ucc-stat-card ucc-stat-link">
            <i class="fa-solid fa-phone-volume ucc-stat-icon"></i>
            <span><?= htmlspecialchars(comm_t('comm_call_active', $locale)) ?></span>
            <strong id="uccStatActiveCalls">—</strong>
        </a>
        <div class="ucc-card ucc-stat-card is-presence" id="uccPresenceCard">
            <i class="fa-solid fa-circle-user ucc-stat-icon"></i>
            <span><?= htmlspecialchars(comm_t('comm_online', $locale)) ?></span>
            <strong>
                <span class="ucc-presence-dot" id="uccPresenceDot"></span>
                <?= htmlspecialchars($ctx['userName']) ?>
            </strong>
        </div>
    </div>

    <div class="ucc-dash-columns">
        <section class="ucc-card ucc-dash-panel">
            <header class="ucc-card-head">
                <h2><?= htmlspecialchars(comm_t('comm_chat', $locale)) ?></h2>
                <a href="chat.php" class="ucc-link"><?= htmlspecialchars(comm_t('comm_dash_view_all', $locale)) ?> →</a>
            </header>
            <ul class="ucc-thread-list" id="uccDashThreads">
                <li class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></li>
            </ul>
        </section>

        <section class="ucc-card ucc-dash-panel" id="uccDashNotifs">
            <header class="ucc-card-head">
                <h2><?= htmlspecialchars(comm_t('comm_notifications', $locale)) ?></h2>
            </header>
            <ul class="ucc-notif-list" id="uccDashNotifs">
                <li class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></li>
            </ul>
        </section>

        <section class="ucc-card ucc-dash-panel">
            <header class="ucc-card-head">
                <h2><?= htmlspecialchars(comm_t('comm_dash_recent_calls', $locale)) ?></h2>
                <a href="call_history.php" class="ucc-link"><?= htmlspecialchars(comm_t('comm_dash_view_all', $locale)) ?> →</a>
            </header>
            <ul class="ucc-call-list" id="uccDashCalls">
                <li class="ucc-empty"><?= htmlspecialchars(comm_t('comm_loading', $locale)) ?></li>
            </ul>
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
    'canAnalytics' => $canAnalytics,
    'canDispatch' => $canDispatch,
    'isStaff' => $isStaff,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<?php
comm_render_shell_end($ctx, ['dashboard.js']);
?>
