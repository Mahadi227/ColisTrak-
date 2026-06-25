<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = branch_page_init();
$locale = $ctx['locale'];

branch_render_head(branch_t('shipments', $locale), $ctx);
branch_render_shell_start('shipments', $ctx);
?>
<main class="branch-page">
    <header class="branch-page-head">
        <h1><?= htmlspecialchars(branch_t('shipments', $locale)) ?></h1>
        <p><?= htmlspecialchars(branch_t('shipments_lead', $locale)) ?></p>
    </header>

    <div class="branch-toolbar">
        <select id="branchShipmentStatus" class="branch-select">
            <option value="all"><?= htmlspecialchars(branch_t('filter_all', $locale)) ?></option>
            <option value="scheduled">scheduled</option>
            <option value="in_progress">in_progress</option>
            <option value="completed">completed</option>
            <option value="cancelled">cancelled</option>
        </select>
        <button type="button" class="branch-btn" id="branchShipmentsRefresh"><i class="fa-solid fa-rotate"></i> <?= htmlspecialchars(branch_t('refresh', $locale)) ?></button>
    </div>

    <section class="branch-card">
        <div class="branch-table-wrap">
            <table class="branch-table" id="branchShipmentsTable">
                <thead>
                    <tr>
                        <th>Ref</th>
                        <th><?= htmlspecialchars(branch_t('status', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('driver', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('vehicle', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('parcels_count', $locale)) ?></th>
                        <th><?= htmlspecialchars(branch_t('branch', $locale)) ?></th>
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
branch_render_shell_end($ctx, ['branch-shipments.js']);
