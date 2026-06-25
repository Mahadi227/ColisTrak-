<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = branch_page_init();
$locale = $ctx['locale'];

branch_render_head(branch_t('staff', $locale), $ctx);
branch_render_shell_start('staff', $ctx);
?>
<main class="branch-page">
    <header class="branch-page-head">
        <h1><?= htmlspecialchars(branch_t('staff', $locale)) ?></h1>
        <p><?= htmlspecialchars(branch_t('staff_lead', $locale)) ?></p>
    </header>

    <div class="branch-toolbar">
        <input type="search" id="branchStaffSearch" class="branch-input" placeholder="<?= htmlspecialchars(branch_t('search', $locale)) ?>">
        <button type="button" class="branch-btn" id="branchStaffRefresh"><i class="fa-solid fa-rotate"></i> <?= htmlspecialchars(branch_t('refresh', $locale)) ?></button>
    </div>

    <section class="branch-card">
        <div class="branch-table-wrap">
            <table class="branch-table" id="branchStaffTable">
                <thead>
                    <tr>
                        <th><?= htmlspecialchars(branch_t('staff', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('role', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('email', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('phone', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('status', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('last_login', $locale)) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td colspan="6" class="branch-loading"><?= htmlspecialchars(branch_t('loading', $locale)) ?></td></tr>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php
branch_render_shell_end($ctx, ['branch-staff.js']);
