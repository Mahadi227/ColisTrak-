<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/Services/DriverPreferencesService.php';
require_once dirname(__DIR__, 2) . '/app/Services/MapTilerService.php';

use App\Services\DriverPreferencesService;
use App\Services\MapTilerService;

$ctx = driver_page_init();
$locale = $ctx['locale'];
$db = Database::connect();
$bundle = DriverPreferencesService::getForDriver($db, (int) $ctx['driverId']);
$prefs = $bundle['preferences'];
$profile = $bundle['profile'];
$deliverySettings = $ctx['deliverySettings'] ?? ['require_photo' => true, 'require_signature' => true];
$maptilerConfigured = MapTilerService::isConfigured();
$hasMission = !empty($ctx['mission']);
$driverName = trim($profile['name'] ?: (string) $ctx['driverName']);
$nameParts = preg_split('/\s+/', $driverName) ?: [];
$initials = strtoupper(substr($nameParts[0] ?? 'D', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
if ($initials === '') {
    $initials = 'DR';
}

$labelKeys = [
    'settings_title', 'settings_subtitle', 'settings_display', 'settings_language', 'settings_gps', 'settings_map',
    'settings_notifications', 'settings_navigation', 'settings_app', 'settings_delivery', 'settings_saved',
    'settings_error', 'settings_saving', 'settings_clear_cache', 'settings_clear_confirm', 'settings_cleared',
    'settings_reset', 'settings_reset_confirm', 'settings_maptiler_on', 'settings_maptiler_off',
    'settings_gps_background', 'settings_gps_background_hint', 'settings_gps_accuracy', 'settings_gps_accuracy_hint',
    'settings_gps_status', 'settings_gps_granted', 'settings_gps_pending', 'settings_gps_blocked', 'settings_gps_unknown',
    'settings_map_style', 'settings_map_follow', 'settings_map_route', 'settings_map_trails', 'settings_map_agencies',
    'settings_notif_mission', 'settings_notif_delivery', 'settings_notif_dispatch', 'settings_nav_app', 'settings_nav_ask',
    'settings_require_photo', 'settings_require_signature', 'settings_quick_links', 'settings_open_map',
    'settings_open_notifications', 'settings_mission_active', 'settings_no_mission', 'settings_enabled', 'settings_disabled',
    'vehicle', 'agency', 'map_streets', 'map_satellite', 'map_hybrid', 'map_open_google', 'map_open_apple',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

$mapStyles = [
    'streets' => ['icon' => 'fa-road', 'label' => driver_t('map_streets', $locale)],
    'satellite' => ['icon' => 'fa-satellite', 'label' => driver_t('map_satellite', $locale)],
    'hybrid' => ['icon' => 'fa-layer-group', 'label' => driver_t('map_hybrid', $locale)],
];
$navApps = [
    'ask' => ['icon' => 'fa-solid fa-circle-question', 'label' => driver_t('settings_nav_ask', $locale)],
    'google' => ['icon' => 'fa-brands fa-google', 'label' => driver_t('map_open_google', $locale)],
    'apple' => ['icon' => 'fa-brands fa-apple', 'label' => driver_t('map_open_apple', $locale)],
];

$ctx['bodyClass'] = 'drv-body-settings';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [$ctx['assetsPrefix'] . 'css/driver-settings.css']);

driver_render_head(driver_t('settings_title', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('profile.php'), 'title' => driver_t('settings_title', $locale), 'showGps' => false]);
?>
<main class="drv-main drv-settings-main">
    <p class="drv-settings-lead"><?= htmlspecialchars(driver_t('settings_subtitle', $locale)) ?></p>

    <div class="drv-settings-save-pill" id="driverSettingsSavePill" hidden>
        <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i>
        <span id="driverSettingsSaveText"><?= htmlspecialchars(driver_t('settings_saving', $locale)) ?></span>
    </div>

    <section class="drv-settings-hero drv-card">
        <div class="drv-settings-avatar" aria-hidden="true"><?= htmlspecialchars($initials) ?></div>
        <div class="drv-settings-hero-body">
            <h2 class="drv-settings-hero-name"><?= htmlspecialchars($driverName) ?></h2>
            <div class="drv-settings-chips">
                <span class="drv-settings-chip <?= $hasMission ? 'is-success' : '' ?>">
                    <i class="fa-solid <?= $hasMission ? 'fa-route' : 'fa-moon' ?>" aria-hidden="true"></i>
                    <?= htmlspecialchars($hasMission ? driver_t('settings_mission_active', $locale) : driver_t('settings_no_mission', $locale)) ?>
                </span>
                <span class="drv-settings-chip <?= $maptilerConfigured ? 'is-primary' : '' ?>">
                    <i class="fa-solid fa-map" aria-hidden="true"></i>
                    <?= htmlspecialchars($maptilerConfigured ? 'MapTiler HD' : 'OSM') ?>
                </span>
            </div>
            <p class="drv-settings-hero-meta">
                <?= htmlspecialchars(driver_t('vehicle', $locale)) ?>:
                <strong><?= htmlspecialchars($profile['vehicle_reg'] ?? ($ctx['mission']['vehicle_reg'] ?? '—')) ?></strong>
            </p>
            <?php if (!empty($profile['agency_name'])): ?>
            <p class="drv-settings-hero-meta">
                <?= htmlspecialchars(driver_t('agency', $locale)) ?>:
                <strong><?= htmlspecialchars((string) $profile['agency_name']) ?></strong>
            </p>
            <?php endif; ?>
            <?php if (!empty($profile['phone'])): ?>
            <p class="drv-settings-hero-meta">
                <i class="fa-solid fa-phone" aria-hidden="true"></i>
                <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', (string) $profile['phone'])) ?>"><?= htmlspecialchars((string) $profile['phone']) ?></a>
            </p>
            <?php endif; ?>
        </div>
    </section>

    <section class="drv-card drv-settings-quick">
        <header class="drv-settings-section-head">
            <i class="fa-solid fa-bolt" aria-hidden="true"></i>
            <h2><?= htmlspecialchars(driver_t('settings_quick_links', $locale)) ?></h2>
        </header>
        <div class="drv-settings-quick-grid">
            <a href="<?= htmlspecialchars(driver_url('routes/map.php')) ?>" class="drv-settings-quick-link">
                <span class="drv-settings-quick-icon"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('settings_open_map', $locale)) ?></span>
            </a>
            <a href="<?= htmlspecialchars(driver_url('notifications.php')) ?>" class="drv-settings-quick-link">
                <span class="drv-settings-quick-icon"><i class="fa-solid fa-bell" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('settings_open_notifications', $locale)) ?></span>
            </a>
        </div>
    </section>

    <details class="drv-settings-panel drv-card" open>
        <summary class="drv-settings-panel-summary">
            <span class="drv-settings-panel-title">
                <span class="drv-settings-panel-icon"><i class="fa-solid fa-palette" aria-hidden="true"></i></span>
                <span class="drv-settings-panel-label"><?= htmlspecialchars(driver_t('settings_display', $locale)) ?></span>
            </span>
            <i class="fa-solid fa-chevron-down drv-settings-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-settings-panel-body">
            <?php colistrak_theme_switcher($locale); ?>
            <div class="drv-settings-field">
                <span class="drv-settings-field-label"><?= htmlspecialchars(driver_t('settings_language', $locale)) ?></span>
                <div class="drv-seg-nav" role="group">
                    <button type="button" class="drv-seg-item <?= $locale === 'fr' ? 'is-active' : '' ?>" data-lang-set="fr">Français</button>
                    <button type="button" class="drv-seg-item <?= $locale === 'en' ? 'is-active' : '' ?>" data-lang-set="en">English</button>
                </div>
            </div>
        </div>
    </details>

    <details class="drv-settings-panel drv-card" open>
        <summary class="drv-settings-panel-summary">
            <span class="drv-settings-panel-title">
                <span class="drv-settings-panel-icon"><i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i></span>
                <span class="drv-settings-panel-label"><?= htmlspecialchars(driver_t('settings_gps', $locale)) ?></span>
            </span>
            <i class="fa-solid fa-chevron-down drv-settings-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-settings-panel-body">
            <div class="drv-settings-status-card">
                <div class="drv-settings-status-row">
                    <span><?= htmlspecialchars(driver_t('settings_gps_status', $locale)) ?></span>
                    <strong id="driverGpsPermissionStatus"><?= htmlspecialchars(driver_t('settings_gps_unknown', $locale)) ?></strong>
                </div>
            </div>
            <div class="drv-settings-rows">
            <label class="drv-settings-row">
                <span class="drv-settings-row-text">
                    <strong><?= htmlspecialchars(driver_t('settings_gps_background', $locale)) ?></strong>
                    <small><?= htmlspecialchars(driver_t('settings_gps_background_hint', $locale)) ?></small>
                </span>
                <input type="checkbox" class="drv-switch" data-pref="gps_background" <?= !empty($prefs['gps_background']) ? 'checked' : '' ?>>
            </label>
            <label class="drv-settings-row">
                <span class="drv-settings-row-text">
                    <strong><?= htmlspecialchars(driver_t('settings_gps_accuracy', $locale)) ?></strong>
                    <small><?= htmlspecialchars(driver_t('settings_gps_accuracy_hint', $locale)) ?></small>
                </span>
                <input type="checkbox" class="drv-switch" data-pref="gps_high_accuracy" <?= !empty($prefs['gps_high_accuracy']) ? 'checked' : '' ?>>
            </label>
            </div>
        </div>
    </details>

    <details class="drv-settings-panel drv-card">
        <summary class="drv-settings-panel-summary">
            <span class="drv-settings-panel-title">
                <span class="drv-settings-panel-icon"><i class="fa-solid fa-map" aria-hidden="true"></i></span>
                <span class="drv-settings-panel-label"><?= htmlspecialchars(driver_t('settings_map', $locale)) ?></span>
            </span>
            <i class="fa-solid fa-chevron-down drv-settings-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-settings-panel-body">
            <span class="drv-settings-field-label"><?= htmlspecialchars(driver_t('settings_map_style', $locale)) ?></span>
            <div class="drv-settings-choice-grid" role="radiogroup" aria-label="<?= htmlspecialchars(driver_t('settings_map_style', $locale)) ?>">
                <?php foreach ($mapStyles as $styleId => $style): ?>
                <button
                    type="button"
                    class="drv-settings-choice <?= ($prefs['map_style'] ?? 'streets') === $styleId ? 'is-active' : '' ?>"
                    data-choice-pref="map_style"
                    data-choice-value="<?= htmlspecialchars($styleId) ?>"
                    aria-pressed="<?= ($prefs['map_style'] ?? 'streets') === $styleId ? 'true' : 'false' ?>"
                >
                    <i class="fa-solid <?= htmlspecialchars($style['icon']) ?>" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($style['label']) ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <input type="hidden" data-pref="map_style" id="driverMapStyleValue" value="<?= htmlspecialchars((string) ($prefs['map_style'] ?? 'streets')) ?>">
            <div class="drv-settings-rows">
            <label class="drv-settings-row">
                <span class="drv-settings-row-text"><strong><?= htmlspecialchars(driver_t('settings_map_follow', $locale)) ?></strong></span>
                <input type="checkbox" class="drv-switch" data-pref="map_follow" <?= !empty($prefs['map_follow']) ? 'checked' : '' ?>>
            </label>
            <label class="drv-settings-row">
                <span class="drv-settings-row-text"><strong><?= htmlspecialchars(driver_t('settings_map_route', $locale)) ?></strong></span>
                <input type="checkbox" class="drv-switch" data-pref="map_route" <?= !empty($prefs['map_route']) ? 'checked' : '' ?>>
            </label>
            <label class="drv-settings-row">
                <span class="drv-settings-row-text"><strong><?= htmlspecialchars(driver_t('settings_map_trails', $locale)) ?></strong></span>
                <input type="checkbox" class="drv-switch" data-pref="map_trails" <?= !empty($prefs['map_trails']) ? 'checked' : '' ?>>
            </label>
            <label class="drv-settings-row">
                <span class="drv-settings-row-text"><strong><?= htmlspecialchars(driver_t('settings_map_agencies', $locale)) ?></strong></span>
                <input type="checkbox" class="drv-switch" data-pref="map_agencies" <?= !empty($prefs['map_agencies']) ? 'checked' : '' ?>>
            </label>
            </div>
            <p class="drv-settings-note">
                <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                <?= htmlspecialchars($maptilerConfigured ? driver_t('settings_maptiler_on', $locale) : driver_t('settings_maptiler_off', $locale)) ?>
            </p>
        </div>
    </details>

    <details class="drv-settings-panel drv-card">
        <summary class="drv-settings-panel-summary">
            <span class="drv-settings-panel-title">
                <span class="drv-settings-panel-icon"><i class="fa-solid fa-camera" aria-hidden="true"></i></span>
                <span class="drv-settings-panel-label"><?= htmlspecialchars(driver_t('settings_delivery', $locale)) ?></span>
            </span>
            <i class="fa-solid fa-chevron-down drv-settings-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-settings-panel-body">
            <div class="drv-settings-status-card">
            <div class="drv-settings-status-row">
                <span><?= htmlspecialchars(driver_t('settings_require_photo', $locale)) ?></span>
                <strong class="<?= !empty($deliverySettings['require_photo']) ? 'is-on' : 'is-off' ?>">
                    <?= htmlspecialchars(!empty($deliverySettings['require_photo']) ? driver_t('settings_enabled', $locale) : driver_t('settings_disabled', $locale)) ?>
                </strong>
            </div>
            <div class="drv-settings-status-row">
                <span><?= htmlspecialchars(driver_t('settings_require_signature', $locale)) ?></span>
                <strong class="<?= !empty($deliverySettings['require_signature']) ? 'is-on' : 'is-off' ?>">
                    <?= htmlspecialchars(!empty($deliverySettings['require_signature']) ? driver_t('settings_enabled', $locale) : driver_t('settings_disabled', $locale)) ?>
                </strong>
            </div>
            </div>
            <p class="drv-settings-note is-muted">
                <?= $locale === 'fr' ? 'Règles définies par votre agence (lecture seule).' : 'Rules set by your agency (read-only).' ?>
            </p>
        </div>
    </details>

    <details class="drv-settings-panel drv-card">
        <summary class="drv-settings-panel-summary">
            <span class="drv-settings-panel-title">
                <span class="drv-settings-panel-icon"><i class="fa-solid fa-bell" aria-hidden="true"></i></span>
                <span class="drv-settings-panel-label"><?= htmlspecialchars(driver_t('settings_notifications', $locale)) ?></span>
            </span>
            <i class="fa-solid fa-chevron-down drv-settings-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-settings-panel-body">
            <div class="drv-settings-rows">
            <label class="drv-settings-row">
                <span class="drv-settings-row-text"><strong><?= htmlspecialchars(driver_t('settings_notif_mission', $locale)) ?></strong></span>
                <input type="checkbox" class="drv-switch" data-pref="notifications_mission" <?= !empty($prefs['notifications_mission']) ? 'checked' : '' ?>>
            </label>
            <label class="drv-settings-row">
                <span class="drv-settings-row-text"><strong><?= htmlspecialchars(driver_t('settings_notif_delivery', $locale)) ?></strong></span>
                <input type="checkbox" class="drv-switch" data-pref="notifications_delivery" <?= !empty($prefs['notifications_delivery']) ? 'checked' : '' ?>>
            </label>
            <label class="drv-settings-row">
                <span class="drv-settings-row-text"><strong><?= htmlspecialchars(driver_t('settings_notif_dispatch', $locale)) ?></strong></span>
                <input type="checkbox" class="drv-switch" data-pref="notifications_dispatch" <?= !empty($prefs['notifications_dispatch']) ? 'checked' : '' ?>>
            </label>
            </div>
        </div>
    </details>

    <details class="drv-settings-panel drv-card">
        <summary class="drv-settings-panel-summary">
            <span class="drv-settings-panel-title">
                <span class="drv-settings-panel-icon"><i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i></span>
                <span class="drv-settings-panel-label"><?= htmlspecialchars(driver_t('settings_navigation', $locale)) ?></span>
            </span>
            <i class="fa-solid fa-chevron-down drv-settings-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-settings-panel-body">
            <span class="drv-settings-field-label"><?= htmlspecialchars(driver_t('settings_nav_app', $locale)) ?></span>
            <div class="drv-settings-choice-grid is-compact" role="radiogroup">
                <?php foreach ($navApps as $appId => $app): ?>
                <button
                    type="button"
                    class="drv-settings-choice <?= ($prefs['nav_app'] ?? 'ask') === $appId ? 'is-active' : '' ?>"
                    data-choice-pref="nav_app"
                    data-choice-value="<?= htmlspecialchars($appId) ?>"
                    aria-pressed="<?= ($prefs['nav_app'] ?? 'ask') === $appId ? 'true' : 'false' ?>"
                >
                    <i class="<?= htmlspecialchars($app['icon']) ?>" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($app['label']) ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <input type="hidden" data-pref="nav_app" id="driverNavAppValue" value="<?= htmlspecialchars((string) ($prefs['nav_app'] ?? 'ask')) ?>">
        </div>
    </details>

    <details class="drv-settings-panel drv-card">
        <summary class="drv-settings-panel-summary">
            <span class="drv-settings-panel-title">
                <span class="drv-settings-panel-icon"><i class="fa-solid fa-mobile-screen" aria-hidden="true"></i></span>
                <span class="drv-settings-panel-label"><?= htmlspecialchars(driver_t('settings_app', $locale)) ?></span>
            </span>
            <i class="fa-solid fa-chevron-down drv-settings-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-settings-panel-body">
            <ul class="drv-settings-meta">
                <li><span>ColisTrak Driver</span><strong>v1.1</strong></li>
                <?php if (!empty($profile['email'])): ?>
                <li><span>Email</span><strong><?= htmlspecialchars($profile['email']) ?></strong></li>
                <?php endif; ?>
            </ul>
            <div class="drv-settings-actions">
                <button type="button" class="drv-btn drv-btn-secondary" id="driverResetSettingsBtn">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <?= htmlspecialchars(driver_t('settings_reset', $locale)) ?>
                </button>
                <button type="button" class="drv-btn drv-btn-secondary" id="driverClearCacheBtn">
                    <i class="fa-solid fa-broom" aria-hidden="true"></i>
                    <?= htmlspecialchars(driver_t('settings_clear_cache', $locale)) ?>
                </button>
            </div>
        </div>
    </details>

    <div class="drv-settings-toast" id="driverSettingsToast" role="status" aria-live="polite"></div>
</main>
<?php
driver_render_bottom_nav('more');
?>
<script>
    window.__DRIVER_SETTINGS__ = {
        locale: <?= json_encode($locale) ?>,
        pageUrl: <?= json_encode(driver_url('settings.php')) ?>,
        saveApi: <?= json_encode(Auth::url('api/driver_portal.php?action=settings_save')) ?>,
        preferences: <?= json_encode($prefs, JSON_UNESCAPED_UNICODE) ?>,
        defaults: <?= json_encode(DriverPreferencesService::defaults(), JSON_UNESCAPED_UNICODE) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<?php
driver_render_scripts($ctx, ['scripts' => ['driver-settings.js']]);
