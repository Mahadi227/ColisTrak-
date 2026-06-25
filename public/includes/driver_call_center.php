<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/Services/DriverCallCenterService.php';

use App\Services\DriverCallCenterService;

/**
 * @return array<string, mixed>
 */
function driver_call_center_boot(\PDO $db, array $ctx, string $locale): array
{
    $agencyId = isset($ctx['agencyId']) ? (int) $ctx['agencyId'] : null;
    $missionId = !empty($ctx['mission']['id']) ? (int) $ctx['mission']['id'] : null;
    $driverId = (int) ($ctx['driverId'] ?? 0);

    $bundle = DriverCallCenterService::getBundle($db, $agencyId, $locale);

    $driverPhone = '';
    if ($driverId > 0) {
        try {
            $stmt = $db->prepare('SELECT phone FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$driverId]);
            $driverPhone = trim((string) ($stmt->fetchColumn() ?: ''));
        } catch (\Throwable) {
        }
    }

    $labelKeys = [
        'call_center_title',
        'call_center_subtitle',
        'call_center_email',
        'call_center_callback',
        'call_center_your_phone',
        'call_center_callback_note',
        'call_center_callback_ph',
        'call_center_phone_required',
        'call_center_callback_sent',
        'call_center_callback_error',
        'cancel',
    ];
    $labels = [];
    foreach ($labelKeys as $key) {
        $labels[$key] = driver_t($key, $locale);
    }

    return [
        'locale' => $locale,
        'labels' => $labels,
        'bundle' => $bundle,
        'missionId' => $missionId,
        'driverPhone' => $driverPhone,
        'api' => [
            'center' => Auth::url('api/driver_portal.php?action=call_center'),
            'log' => Auth::url('api/driver_portal.php?action=call_center_log'),
            'callback' => Auth::url('api/driver_portal.php?action=call_center_callback'),
        ],
    ];
}

/**
 * Mount point for the driver call center bottom sheet (included once per page).
 */
function driver_render_call_center_sheet(string $locale): void
{
    ?>
<div class="drv-call-sheet" id="driverCallSheet" hidden aria-hidden="true">
    <div class="drv-call-sheet-backdrop" id="driverCallBackdrop" tabindex="-1"></div>
    <div class="drv-call-sheet-panel" role="dialog" aria-modal="true" aria-labelledby="driverCallSheetTitle">
        <div class="drv-call-sheet-handle" aria-hidden="true"></div>
        <header class="drv-call-sheet-head">
            <div class="drv-call-sheet-head-icon" aria-hidden="true">
                <i class="fa-solid fa-headset"></i>
            </div>
            <div>
                <h2 id="driverCallSheetTitle"><?= htmlspecialchars(driver_t('call_center_title', $locale)) ?></h2>
                <p id="driverCallSheetSubtitle"><?= htmlspecialchars(driver_t('call_center_subtitle', $locale)) ?></p>
            </div>
            <button type="button" class="drv-call-sheet-close" id="driverCallCloseBtn" aria-label="<?= htmlspecialchars(driver_t('cancel', $locale)) ?>">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <p class="drv-call-sheet-hours" id="driverCallHours"></p>
        <div class="drv-call-sheet-lines" id="driverCallLines"></div>
        <div class="drv-call-sheet-actions" id="driverCallActions"></div>
        <div class="drv-call-sheet-callback" id="driverCallCallback" hidden>
            <label for="driverCallCallbackPhone"><?= htmlspecialchars(driver_t('call_center_your_phone', $locale)) ?></label>
            <input type="tel" id="driverCallCallbackPhone" class="drv-call-input" inputmode="tel" autocomplete="tel">
            <label for="driverCallCallbackNote"><?= htmlspecialchars(driver_t('call_center_callback_note', $locale)) ?></label>
            <textarea id="driverCallCallbackNote" class="drv-call-textarea" rows="2" placeholder="<?= htmlspecialchars(driver_t('call_center_callback_ph', $locale)) ?>"></textarea>
            <button type="button" class="drv-call-btn is-callback" id="driverCallCallbackBtn">
                <i class="fa-solid fa-phone-volume" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('call_center_callback', $locale)) ?>
            </button>
        </div>
        <p class="drv-call-sheet-toast" id="driverCallToast" hidden role="status"></p>
    </div>
</div>
    <?php
}
