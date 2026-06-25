<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = branch_page_init();
$locale = $ctx['locale'];

branch_render_head(branch_t('drivers', $locale), $ctx);
branch_render_shell_start('drivers', $ctx);
?>
<main class="branch-page">
    <header class="branch-page-head">
        <h1><?= htmlspecialchars(branch_t('drivers', $locale)) ?></h1>
        <p><?= htmlspecialchars(branch_t('drivers_lead', $locale)) ?></p>
    </header>

    <div class="branch-toolbar">
        <button type="button" class="branch-btn" id="branchDriversRefresh"><i class="fa-solid fa-rotate"></i> <?= htmlspecialchars(branch_t('refresh', $locale)) ?></button>
    </div>

    <div class="branch-dash-grid">
        <section class="branch-card">
            <h2><?= htmlspecialchars(branch_t('driver_count', $locale)) ?></h2>
            <div id="branchDriversList" class="branch-driver-list">
                <p class="branch-loading"><?= htmlspecialchars(branch_t('loading', $locale)) ?></p>
            </div>
        </section>

        <section class="branch-card">
            <h2><?= htmlspecialchars(branch_t('shipments', $locale)) ?></h2>
            <p class="branch-card-lead"><?= htmlspecialchars(branch_t('assign', $locale)) ?> — <?= htmlspecialchars(branch_t('missions_today', $locale)) ?></p>
            <div id="branchAssignMissions" class="branch-assign-list">
                <p class="branch-loading"><?= htmlspecialchars(branch_t('loading', $locale)) ?></p>
            </div>
        </section>
    </div>
</main>
<?php
branch_render_shell_end($ctx, ['branch-drivers.js']);
