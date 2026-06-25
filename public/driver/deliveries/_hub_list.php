<?php

declare(strict_types=1);

/**
 * @var list<array{key: string, label: string, parcels: list<array<string, mixed>>}> $groups
 * @var list<array<string, mixed>> $parcels
 * @var string $queueTitle
 * @var string $emptyTitle
 * @var bool $showStatusBadge
 * @var string $rowIcon fa-check | fa-xmark | fa-box
 */

$showStatusBadge = $showStatusBadge ?? false;
$rowIcon = $rowIcon ?? 'fa-check';
?>
<section class="drv-deliveries-active-queue">
    <header class="drv-deliveries-active-head">
        <span class="drv-deliveries-active-head-icon" aria-hidden="true"><i class="fa-solid fa-list-check"></i></span>
        <h3><?= htmlspecialchars($queueTitle) ?></h3>
        <span class="drv-deliveries-active-head-count" id="deliveriesHubVisible"><?= count($parcels) ?></span>
    </header>

    <?php foreach ($groups as $group): ?>
    <div class="drv-deliveries-hub-group">
        <h4 class="drv-deliveries-hub-group-title"><?= htmlspecialchars($group['label']) ?></h4>
        <ul class="drv-deliveries-active-list">
            <?php foreach ($group['parcels'] as $parcel): ?>
            <li class="drv-deliveries-active-row" data-search="<?= htmlspecialchars(strtolower(
                ($parcel['tracking_number'] ?? '') . ' ' .
                ($parcel['receiver_name'] ?? '') . ' ' .
                ($parcel['full_address'] ?? '') . ' ' .
                ($parcel['mission_ref'] ?? '') . ' ' .
                ($parcel['status_label'] ?? '')
            )) ?>">
                <a href="<?= htmlspecialchars($parcel['details_url'] ?? '#') ?>" class="drv-deliveries-active-row-main">
                    <span class="drv-deliveries-active-row-order is-icon" aria-hidden="true">
                        <i class="fa-solid <?= htmlspecialchars($rowIcon) ?>"></i>
                    </span>
                    <span class="drv-deliveries-active-row-body">
                        <span class="drv-deliveries-active-row-title">
                            <code><?= htmlspecialchars($parcel['tracking_number'] ?? '') ?></code>
                            <em><?= htmlspecialchars($parcel['receiver_name'] ?: '—') ?></em>
                            <?php if ($showStatusBadge): ?>
                            <span class="drv-deliveries-active-status-pill is-<?= htmlspecialchars(str_replace('_', '-', (string) ($parcel['status'] ?? ''))) ?>">
                                <?= htmlspecialchars($parcel['status_label'] ?? '') ?>
                            </span>
                            <?php endif; ?>
                        </span>
                        <?php if (!empty($parcel['full_address'])): ?>
                        <span class="drv-deliveries-active-row-address"><?= htmlspecialchars($parcel['full_address']) ?></span>
                        <?php endif; ?>
                        <span class="drv-deliveries-active-row-meta">
                            <?php if (!empty($parcel['mission_ref'])): ?>
                            <span><?= htmlspecialchars($parcel['mission_ref']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($parcel['updated_label'])): ?>
                            <span><?= htmlspecialchars($parcel['updated_label']) ?></span>
                            <?php endif; ?>
                        </span>
                    </span>
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endforeach; ?>

    <div class="drv-deliveries-active-empty is-filter" id="deliveriesHubEmptyFilter" hidden>
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <p><?= htmlspecialchars($emptyTitle) ?></p>
    </div>
</section>
