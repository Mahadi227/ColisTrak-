<?php



declare(strict_types=1);



require_once dirname(__DIR__) . '/_bootstrap.php';



$ctx = driver_page_init();

$locale = $ctx['locale'];

$tracking = trim($_GET['tracking'] ?? '');

$recipientDefault = '';



if ($tracking !== '') {

    $db = Database::connect();

    $parcel = DriverPortalService::findParcelForDriver($db, $ctx['driverId'], $tracking);

    if ($parcel) {

        $recipientDefault = $parcel['receiver_name'] ?? '';

    }

}



$settings = $ctx['deliverySettings'];



driver_render_head(driver_t('deliveries_proof', $locale), $ctx);

driver_render_header($ctx, ['back' => driver_url('deliveries/active.php'), 'title' => driver_t('deliveries_proof', $locale), 'showGps' => false]);

?>

<main class="drv-main">

    <form id="proofForm" class="drv-card" data-details-url="<?= htmlspecialchars(driver_url('deliveries/completed.php')) ?>">

        <div class="drv-field">

            <label for="proofTracking"><?= $locale === 'fr' ? 'N° de suivi' : 'Tracking number' ?></label>

            <input type="text" id="proofTracking" name="tracking_number" class="drv-input" data-scan-input data-scan-action="lookup-fill" value="<?= htmlspecialchars($tracking) ?>" required>

        </div>



        <div class="drv-field">

            <label for="recipientName"><?= $locale === 'fr' ? 'Nom du destinataire' : 'Recipient name' ?></label>

            <input type="text" id="recipientName" name="recipient_name" class="drv-input" value="<?= htmlspecialchars($recipientDefault) ?>" required>

        </div>



        <?php if ($settings['require_photo']): ?>

        <div class="drv-field">

            <label for="proofPhoto"><?= htmlspecialchars(driver_t('take_photo', $locale)) ?></label>

            <input type="file" id="proofPhoto" name="photo" class="drv-input" accept="image/*" capture="environment" <?= $settings['require_photo'] ? 'required' : '' ?>>

            <div id="photoPreview" class="drv-photo-preview"></div>

        </div>

        <?php endif; ?>



        <?php if ($settings['require_signature']): ?>

        <div class="drv-field">

            <label><?= htmlspecialchars(driver_t('signature', $locale)) ?></label>

            <div class="drv-signature-wrap">

                <canvas id="signatureCanvas" class="drv-signature-canvas" aria-label="<?= htmlspecialchars(driver_t('signature', $locale)) ?>"></canvas>

            </div>

            <button type="button" id="clearSignatureBtn" class="drv-btn drv-btn-secondary" style="margin-top:8px;min-height:40px">

                <?= $locale === 'fr' ? 'Effacer' : 'Clear' ?>

            </button>

        </div>

        <?php endif; ?>



        <div class="drv-field">

            <label for="proofNotes"><?= $locale === 'fr' ? 'Notes (optionnel)' : 'Notes (optional)' ?></label>

            <textarea id="proofNotes" name="notes" class="drv-textarea" rows="2"></textarea>

        </div>



        <p id="proofFeedback" class="drv-proof-feedback" role="status" aria-live="polite"></p>



        <button type="submit" id="proofSubmitBtn" class="drv-btn drv-btn-success">

            <i class="fa-solid fa-check"></i> <?= htmlspecialchars(driver_t('confirm_delivery', $locale)) ?>

        </button>

    </form>

</main>

<?php

driver_render_bottom_nav('deliveries');

driver_render_scripts($ctx, ['scripts' => ['driver-proof.js']]);


