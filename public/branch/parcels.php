<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = branch_page_init();
$locale = $ctx['locale'];

branch_render_head(branch_t('parcels', $locale), $ctx);
branch_render_shell_start('parcels', $ctx);
?>
<main class="branch-page">
    <header class="branch-page-head">
        <h1><?= htmlspecialchars(branch_t('parcels', $locale)) ?></h1>
        <p><?= htmlspecialchars(branch_t('parcels_monitoring', $locale)) ?></p>
    </header>

    <div class="branch-toolbar">
        <input type="search" id="branchParcelSearch" class="branch-input" placeholder="<?= htmlspecialchars(branch_t('search', $locale)) ?>">
        <select id="branchParcelStatus" class="branch-select">
            <option value="all"><?= htmlspecialchars(branch_t('filter_all', $locale)) ?></option>
            <option value="pending">pending</option>
            <option value="in_transit">in_transit</option>
            <option value="out_for_delivery">out_for_delivery</option>
            <option value="delivered">delivered</option>
            <option value="returned">returned</option>
        </select>
        <button type="button" class="branch-btn" id="branchParcelsRefresh"><i class="fa-solid fa-rotate"></i> <?= htmlspecialchars(branch_t('refresh', $locale)) ?></button>
    </div>

    <section class="branch-card">
        <div class="branch-table-wrap">
            <table class="branch-table" id="branchParcelsTable">
                <thead>
                    <tr>
                        <th><?= htmlspecialchars(branch_t('tracking', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('status', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('recipient', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('branch', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('today', $locale)) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td colspan="5" class="branch-loading"><?= htmlspecialchars(branch_t('loading', $locale)) ?></td></tr>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php
branch_render_shell_end($ctx, ['branch-parcels.js']);
