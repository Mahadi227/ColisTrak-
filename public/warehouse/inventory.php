<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

use App\Services\WarehousePortalService;

$ctx = warehouse_page_init();
$locale = $ctx['locale'];
$items = WarehousePortalService::inventory($ctx['db'], $ctx['agencyId']);

warehouse_render_head(warehouse_t('inventory', $locale), $ctx);
warehouse_render_shell_start('inventory', $ctx);
?>
<div class="wh-page wh-page--wide">
    <header class="wh-page-head wh-page-head--split">
        <div>
            <h1><?= htmlspecialchars(warehouse_t('inventory', $locale)) ?></h1>
            <p><?= count($items) ?> <?= htmlspecialchars($locale === 'fr' ? 'emplacements' : 'slots') ?></p>
        </div>
        <a href="map.php" class="wh-btn"><?= htmlspecialchars(warehouse_t('map', $locale)) ?> →</a>
    </header>

    <div class="wh-scan-bar wh-scan-bar--compact">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="whInvFilter" class="wh-input-xl" placeholder="<?= htmlspecialchars(warehouse_t('lookup', $locale)) ?>…" autocomplete="off">
    </div>

    <div class="wh-table-wrap">
        <table class="wh-table" id="whInvTable">
            <thead>
                <tr>
                    <th><?= htmlspecialchars(warehouse_t('warehouse', $locale)) ?></th>
                    <th><?= htmlspecialchars(warehouse_t('zone', $locale)) ?></th>
                    <th><?= htmlspecialchars(warehouse_t('slot', $locale)) ?></th>
                    <th><?= htmlspecialchars(warehouse_t('tracking', $locale)) ?></th>
                    <th><?= htmlspecialchars(warehouse_t('recipient', $locale)) ?></th>
                    <th><?= htmlspecialchars(warehouse_t('status', $locale)) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                <tr><td colspan="6" class="wh-muted"><?= htmlspecialchars(warehouse_t('no_data', $locale)) ?></td></tr>
                <?php else: ?>
                <?php foreach ($items as $row): ?>
                <tr data-search="<?= htmlspecialchars(strtolower(($row['tracking_number'] ?? '') . ' ' . ($row['receiver_name'] ?? '') . ' ' . ($row['slot_name'] ?? ''))) ?>">
                    <td><?= htmlspecialchars((string) ($row['warehouse_name'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string) ($row['zone_name'] ?? '')) ?></td>
                    <td><code><?= htmlspecialchars((string) ($row['slot_name'] ?? '')) ?></code></td>
                    <td><?= htmlspecialchars((string) ($row['tracking_number'] ?? '—')) ?></td>
                    <td><?= htmlspecialchars((string) ($row['receiver_name'] ?? '—')) ?></td>
                    <td><?php if (!empty($row['parcel_status'])): ?>
                        <span class="wh-badge <?= warehouse_status_badge((string) $row['parcel_status']) ?>"><?= htmlspecialchars((string) $row['parcel_status']) ?></span>
                    <?php else: ?>—<?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
warehouse_render_shell_end($ctx, ['warehouse-inventory.js']);
