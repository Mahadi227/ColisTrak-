<?php



declare(strict_types=1);



require_once dirname(__DIR__) . '/_bootstrap.php';



$ctx = driver_page_init();

$locale = $ctx['locale'];

$tracking = trim($_GET['tracking'] ?? '');



driver_render_head(driver_t('parcels_update', $locale), $ctx);

driver_render_header($ctx, ['back' => driver_url('parcels/scan.php'), 'title' => driver_t('parcels_update', $locale), 'showGps' => false]);

?>

<main class="drv-main">

    <form id="statusForm" class="drv-card">

        <div class="drv-field">

            <label for="tracking"><?= $locale === 'fr' ? 'N° de suivi' : 'Tracking number' ?></label>

            <input type="text" id="tracking" name="tracking_number" class="drv-input" data-scan-input value="<?= htmlspecialchars($tracking) ?>" required>

        </div>

        <div class="drv-field">

            <label for="status"><?= $locale === 'fr' ? 'Nouveau statut' : 'New status' ?></label>

            <select id="status" name="status" class="drv-select">

                <option value="out_for_delivery"><?= $locale === 'fr' ? 'En livraison' : 'Out for delivery' ?></option>

                <option value="in_transit"><?= $locale === 'fr' ? 'En transit' : 'In transit' ?></option>

                <option value="returned"><?= $locale === 'fr' ? 'Retourné' : 'Returned' ?></option>

            </select>

        </div>

        <p id="statusFeedback" class="drv-proof-feedback" role="status"></p>

        <button type="submit" id="statusSubmitBtn" class="drv-btn drv-btn-success">

            <i class="fa-solid fa-check"></i> <?= htmlspecialchars(driver_t('save', $locale)) ?>

        </button>

        <a href="<?= htmlspecialchars(driver_url('deliveries/proof.php?tracking=' . urlencode($tracking))) ?>" class="drv-btn drv-btn-primary" style="margin-top:10px" id="goProofLink" data-proof-base="<?= htmlspecialchars(driver_url('deliveries/proof.php')) ?>" <?= $tracking === '' ? 'hidden' : '' ?>>

            <i class="fa-solid fa-camera"></i> <?= htmlspecialchars(driver_t('deliveries_proof', $locale)) ?>

        </a>

    </form>

</main>

<?php

driver_render_bottom_nav('scan');

driver_render_scripts($ctx, ['scripts' => ['driver-status.js']]);


