<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

$ctx = driver_page_init();
$locale = $ctx['locale'];
$parcelId = (int) ($_GET['id'] ?? 0);
$parcel = null;

if ($parcelId > 0) {
    try {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT p.*, tm.reference AS mission_ref
            FROM parcels p
            JOIN mission_parcels mp ON mp.parcel_id = p.id
            JOIN transport_missions tm ON tm.id = mp.mission_id
            WHERE p.id = ? AND tm.driver_id = ?
            LIMIT 1
        ");
        $stmt->execute([$parcelId, $ctx['driverId']]);
        $parcel = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable) {
    }
}

driver_render_head(driver_t('deliveries_details', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('deliveries/active.php'), 'title' => driver_t('deliveries_details', $locale)]);
?>
<main class="drv-main">
    <?php if ($parcel): ?>
    <section class="drv-card">
        <div class="drv-card-header">
            <span class="drv-card-title"><?= htmlspecialchars($parcel['tracking_number']) ?></span>
            <span class="drv-badge"><?= htmlspecialchars($parcel['status']) ?></span>
        </div>
        <div class="drv-route">
            <div class="drv-route-point is-end">
                <div class="drv-route-label"><?= $locale === 'fr' ? 'Destinataire' : 'Recipient' ?></div>
                <div class="drv-route-value"><?= htmlspecialchars($parcel['receiver_name'] ?? '—') ?></div>
            </div>
        </div>
        <?php if (!empty($parcel['receiver_address'])): ?>
        <p class="drv-list-meta" style="margin-bottom:12px">
            <i class="fa-solid fa-location-dot"></i>
            <?= htmlspecialchars(trim(($parcel['receiver_address'] ?? '') . ', ' . ($parcel['receiver_city'] ?? ''), ', ')) ?>
        </p>
        <?php endif; ?>
    </section>

    <div style="display:flex;flex-direction:column;gap:10px">
        <a href="<?= htmlspecialchars(driver_url('routes/navigation.php')) ?>" class="drv-btn drv-btn-primary">
            <i class="fa-solid fa-location-arrow"></i> <?= htmlspecialchars(driver_t('start_navigation', $locale)) ?>
        </a>
        <a href="<?= htmlspecialchars(driver_url('deliveries/proof.php?tracking=' . urlencode($parcel['tracking_number']))) ?>" class="drv-btn drv-btn-secondary">
            <i class="fa-solid fa-camera"></i> <?= htmlspecialchars(driver_t('deliveries_proof', $locale)) ?>
        </a>
        <?php if ($parcel['status'] !== 'delivered'): ?>
        <a href="<?= htmlspecialchars(driver_url('deliveries/proof.php?tracking=' . urlencode($parcel['tracking_number']))) ?>" class="drv-btn drv-btn-success">
            <i class="fa-solid fa-check"></i> <?= htmlspecialchars(driver_t('mark_delivered', $locale)) ?>
        </a>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="drv-empty">
        <i class="fa-solid fa-box"></i>
        <p><?= htmlspecialchars(driver_t('no_data', $locale)) ?></p>
    </div>
    <?php endif; ?>
</main>
<?php
driver_render_bottom_nav('deliveries');
driver_render_scripts($ctx);
