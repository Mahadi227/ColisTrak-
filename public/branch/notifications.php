<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = branch_page_init();
$locale = $ctx['locale'];

branch_render_head(branch_t('notifications', $locale), $ctx);
branch_render_shell_start('notifications', $ctx);
?>
<main class="branch-page">
    <header class="branch-page-head">
        <h1><?= htmlspecialchars(branch_t('notifications', $locale)) ?></h1>
        <p><?= htmlspecialchars(branch_t('notifications_lead', $locale)) ?></p>
    </header>

    <div class="branch-toolbar">
        <button type="button" class="branch-btn" id="branchNotifMarkAll">
            <i class="fa-solid fa-check-double"></i> <?= htmlspecialchars(branch_t('mark_all_read', $locale)) ?>
        </button>
        <button type="button" class="branch-btn" id="branchNotifRefresh">
            <i class="fa-solid fa-rotate"></i> <?= htmlspecialchars(branch_t('refresh', $locale)) ?>
        </button>
    </div>

    <section class="branch-card">
        <ul id="branchNotificationsList" class="branch-notif-list">
            <li class="branch-loading"><?= htmlspecialchars(branch_t('loading', $locale)) ?></li>
        </ul>
    </section>
</main>
<?php
branch_render_shell_end($ctx, ['branch-notifications.js']);
