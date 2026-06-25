<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';

$ctx = driver_page_init();
$locale = $ctx['locale'];
$scanMode = ($_GET['mode'] ?? '') === 'pickup' ? 'pickup' : 'delivery';

driver_render_head(driver_t('parcels_scan', $locale), $ctx);
driver_render_header($ctx, ['title' => driver_t('parcels_scan', $locale)]);
?>
<main class="drv-main">
    <nav class="drv-seg-nav drv-scan-mode-nav" aria-label="<?= $locale === 'fr' ? 'Mode de scan' : 'Scan mode' ?>">
        <button type="button" class="drv-seg-item is-active" data-scan-mode="camera">
            <i class="fa-solid fa-camera"></i> <?= $locale === 'fr' ? 'Caméra' : 'Camera' ?>
        </button>
        <button type="button" class="drv-seg-item" data-scan-mode="hardware">
            <i class="fa-solid fa-barcode"></i> <?= $locale === 'fr' ? 'Lecteur' : 'Gun' ?>
        </button>
    </nav>

    <div id="scanCameraPanel">
        <div class="drv-qr-wrap">
            <div id="qrReader" class="drv-qr-reader"></div>
            <p id="scanStatus" class="drv-scan-status"><?= $locale === 'fr' ? 'Initialisation caméra…' : 'Starting camera…' ?></p>
        </div>
        <button type="button" id="toggleCameraBtn" class="drv-btn drv-btn-secondary" aria-label="<?= $locale === 'fr' ? 'Activer/désactiver la caméra' : 'Toggle camera' ?>">
            <i class="fa-solid fa-camera"></i> <?= $locale === 'fr' ? 'Caméra' : 'Camera' ?>
        </button>
    </div>

    <div id="scanHardwarePanel" hidden>
        <div class="drv-hardware-zone">
            <i class="fa-solid fa-barcode drv-hardware-zone-icon" aria-hidden="true"></i>
            <p class="drv-hardware-zone-title"><?= $locale === 'fr' ? 'Lecteur code-barres / QR' : 'Barcode / QR scanner gun' ?></p>
            <p class="drv-subtitle"><?= $locale === 'fr' ? 'USB, Bluetooth ou série (mode clavier)' : 'USB, Bluetooth or serial (keyboard mode)' ?></p>
            <input
                type="text"
                id="hardwareScanInput"
                class="drv-hardware-scan-input"
                data-scan-input
                autocomplete="off"
                autocorrect="off"
                autocapitalize="off"
                spellcheck="false"
                placeholder="<?= $locale === 'fr' ? 'En attente de scan…' : 'Waiting for scan…' ?>"
                aria-label="<?= $locale === 'fr' ? 'Champ lecteur code-barres' : 'Barcode scanner field' ?>"
            >
        </div>
        <p id="scanStatusHardware" class="drv-scan-status"><?= $locale === 'fr' ? 'Lecteur prêt' : 'Scanner ready' ?></p>
    </div>

    <div class="drv-field" style="margin-top:16px">
        <label for="scanTrackingInput"><?= $locale === 'fr' ? 'Saisie manuelle' : 'Manual entry' ?></label>
        <input type="text" id="scanTrackingInput" class="drv-input" data-scan-input placeholder="COL-XXXX" autocomplete="off" inputmode="text">
    </div>
    <button type="button" id="scanSubmitBtn" class="drv-btn drv-btn-primary">
        <i class="fa-solid fa-arrow-right"></i> <?= $locale === 'fr' ? 'Continuer' : 'Continue' ?>
    </button>
</main>
<?php
driver_render_bottom_nav('scan');
echo '<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>' . "\n";
driver_render_scripts($ctx, ['scripts' => ['driver-scanner.js'], 'scanMode' => $scanMode, 'missionId' => $ctx['mission']['id'] ?? null]);
