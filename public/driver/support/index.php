<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once dirname(__DIR__, 3) . '/app/Services/DriverSupportService.php';
require_once dirname(__DIR__, 2) . '/includes/driver_call_center.php';

use App\Services\DriverSupportService;

$ctx = driver_page_init();
$locale = $ctx['locale'];
$assets = $ctx['assetsPrefix'];
$mission = $ctx['mission'] ?? null;
$db = Database::connect();
$driverId = (int) $ctx['driverId'];
$agencyId = isset($ctx['agencyId']) ? (int) $ctx['agencyId'] : null;
$vehicleId = (int) ($ctx['vehicleId'] ?? 0);

$contact = DriverSupportService::dispatchContact($db, $agencyId, $locale);
$stats = DriverSupportService::driverIncidentStats($db, $driverId);
$history = DriverSupportService::recentDriverIncidents($db, $driverId);
$moduleReady = DriverSupportService::hasIncidentsTable($db);
$callCenterCfg = driver_call_center_boot($db, $ctx, $locale);
$contactPhone = (string) ($callCenterCfg['bundle']['phone_display'] ?? $contact['phone']);

$incidentTypes = array_map(static function (array $item) use ($locale): array {
    return [
        'id' => $item['id'],
        'icon' => $item['icon'],
        'label' => $locale === 'en' ? $item['label_en'] : $item['label_fr'],
    ];
}, DriverSupportService::incidentTypes());

$faqItems = array_map(static function (array $item) use ($locale): array {
    return [
        'id' => $item['id'],
        'icon' => $item['icon'],
        'question' => $locale === 'en' ? $item['question_en'] : $item['question_fr'],
        'answer' => $locale === 'en' ? $item['answer_en'] : $item['answer_fr'],
    ];
}, DriverSupportService::faqItems());

$statusLabels = [
    'open' => driver_t('support_status_open', $locale),
    'investigating' => driver_t('support_status_investigating', $locale),
    'resolved' => driver_t('support_status_resolved', $locale),
    'closed' => driver_t('support_status_closed', $locale),
];

$driverName = trim((string) ($ctx['driverName'] ?? 'Driver'));
$nameParts = preg_split('/\s+/', $driverName) ?: [];
$initials = strtoupper(substr($nameParts[0] ?? 'D', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
if ($initials === '') {
    $initials = 'DR';
}

$labelKeys = [
    'support_title', 'support_subtitle', 'support_call', 'support_call_now', 'support_email',
    'support_incident', 'support_incident_save', 'support_incident_saved', 'support_incident_error',
    'support_incident_module', 'support_faq', 'support_section_contact', 'support_section_incident',
    'support_section_history', 'support_section_faq', 'support_stats_total', 'support_stats_open',
    'support_stats_last', 'support_severity', 'support_severity_low', 'support_severity_medium',
    'support_severity_high', 'support_severity_critical', 'support_description', 'support_description_ph',
    'support_hours', 'insp_quick', 'insp_mission', 'vehicle_inspection', 'vehicle_fuel',
    'vehicle_maintenance', 'nav_home',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

$ctx['bodyClass'] = 'drv-body-support';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [
    $assets . 'css/driver-support.css',
    $assets . 'css/driver-call-center.css',
]);

driver_render_head(driver_t('support_title', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('profile.php'), 'title' => driver_t('support_title', $locale), 'showGps' => false]);
?>
<main class="drv-main drv-support-main">
    <p class="drv-support-lead"><?= htmlspecialchars(driver_t('support_subtitle', $locale)) ?></p>

    <section class="drv-card drv-support-hero">
        <div class="drv-support-hero-glow" aria-hidden="true"></div>
        <div class="drv-support-avatar" aria-hidden="true"><?= htmlspecialchars($initials) ?></div>
        <div class="drv-support-hero-body">
            <h2 class="drv-support-hero-name"><?= htmlspecialchars($driverName) ?></h2>
            <p class="drv-support-hours">
                <i class="fa-solid fa-headset" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('support_hours', $locale)) ?>
            </p>
            <?php if ($mission): ?>
            <p class="drv-support-mission-chip">
                <i class="fa-solid fa-route" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('insp_mission', $locale)) ?>:
                <strong><?= htmlspecialchars($mission['reference'] ?? '') ?></strong>
            </p>
            <?php endif; ?>
        </div>
    </section>

    <div class="drv-support-stats">
        <div class="drv-support-stat">
            <span><?= htmlspecialchars(driver_t('support_stats_total', $locale)) ?></span>
            <strong><?= (int) $stats['total'] ?></strong>
        </div>
        <div class="drv-support-stat">
            <span><?= htmlspecialchars(driver_t('support_stats_open', $locale)) ?></span>
            <strong><?= (int) $stats['open'] ?></strong>
        </div>
        <div class="drv-support-stat">
            <span><?= htmlspecialchars(driver_t('support_stats_last', $locale)) ?></span>
            <strong><?= $stats['last_at'] ? htmlspecialchars(date('d/m H:i', strtotime((string) $stats['last_at']))) : '—' ?></strong>
        </div>
    </div>

    <section class="drv-card drv-support-contact">
        <header class="drv-support-section-head">
            <i class="fa-solid fa-phone" aria-hidden="true"></i>
            <h2><?= htmlspecialchars(driver_t('support_section_contact', $locale)) ?></h2>
        </header>
        <div class="drv-support-contact-card">
            <div class="drv-support-contact-meta">
                <strong><?= htmlspecialchars($contact['label']) ?></strong>
                <span><?= htmlspecialchars($contactPhone) ?></span>
            </div>
            <div class="drv-support-contact-actions">
                <button type="button" class="drv-btn drv-btn-primary drv-support-call-btn" data-call-center-open data-call-source="support">
                    <i class="fa-solid fa-phone" aria-hidden="true"></i>
                    <?= htmlspecialchars(driver_t('support_call_now', $locale)) ?>
                </button>
                <?php if ($contact['email'] !== ''): ?>
                <a href="mailto:<?= htmlspecialchars($contact['email']) ?>" class="drv-btn drv-btn-secondary">
                    <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                    <?= htmlspecialchars(driver_t('support_email', $locale)) ?>
                </a>
                <?php endif; ?>
                <a href="<?= htmlspecialchars(driver_url('chat.php')) ?>" class="drv-btn drv-btn-secondary">
                    <i class="fa-solid fa-comments" aria-hidden="true"></i>
                    <?= htmlspecialchars(driver_t('chat_title', $locale)) ?>
                </a>
            </div>
        </div>
    </section>

    <section class="drv-card drv-support-quick">
        <header class="drv-support-section-head">
            <i class="fa-solid fa-bolt" aria-hidden="true"></i>
            <h2><?= htmlspecialchars(driver_t('insp_quick', $locale)) ?></h2>
        </header>
        <div class="drv-support-quick-grid">
            <a href="<?= htmlspecialchars(driver_url('vehicle/maintenance.php')) ?>" class="drv-support-quick-link">
                <span class="drv-support-quick-icon is-maint"><i class="fa-solid fa-wrench" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('vehicle_maintenance', $locale)) ?></span>
            </a>
            <a href="<?= htmlspecialchars(driver_url('vehicle/inspection.php')) ?>" class="drv-support-quick-link">
                <span class="drv-support-quick-icon is-insp"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('vehicle_inspection', $locale)) ?></span>
            </a>
            <a href="<?= htmlspecialchars(driver_url('vehicle/fuel.php')) ?>" class="drv-support-quick-link">
                <span class="drv-support-quick-icon is-fuel"><i class="fa-solid fa-gas-pump" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('vehicle_fuel', $locale)) ?></span>
            </a>
            <a href="<?= htmlspecialchars(driver_url('routes/map.php')) ?>" class="drv-support-quick-link">
                <span class="drv-support-quick-icon is-map"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars($locale === 'fr' ? 'Carte live' : 'Live map') ?></span>
            </a>
        </div>
    </section>

    <details class="drv-support-panel drv-card" open>
        <summary class="drv-support-panel-summary">
            <span class="drv-support-panel-title">
                <span class="drv-support-panel-icon is-alert"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('support_section_incident', $locale)) ?></span>
            </span>
            <i class="fa-solid fa-chevron-down drv-support-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-support-panel-body">
            <div class="drv-field">
                <label><?= htmlspecialchars(driver_t('support_incident', $locale)) ?></label>
                <div class="drv-support-issue-grid" id="supportIssuePicker">
                    <?php foreach ($incidentTypes as $i => $issue): ?>
                    <button type="button" class="drv-support-issue-btn<?= $i === 0 ? ' is-active' : '' ?>" data-issue-type="<?= htmlspecialchars($issue['id']) ?>">
                        <span class="drv-support-issue-icon"><i class="fa-solid <?= htmlspecialchars($issue['icon']) ?>" aria-hidden="true"></i></span>
                        <span><?= htmlspecialchars($issue['label']) ?></span>
                    </button>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" id="supportIssueInput" value="<?= htmlspecialchars($incidentTypes[0]['id'] ?? 'breakdown') ?>">
            </div>
            <div class="drv-field">
                <label for="supportSeverity"><?= htmlspecialchars(driver_t('support_severity', $locale)) ?></label>
                <select id="supportSeverity" class="drv-select">
                    <option value="low"><?= htmlspecialchars(driver_t('support_severity_low', $locale)) ?></option>
                    <option value="medium" selected><?= htmlspecialchars(driver_t('support_severity_medium', $locale)) ?></option>
                    <option value="high"><?= htmlspecialchars(driver_t('support_severity_high', $locale)) ?></option>
                    <option value="critical"><?= htmlspecialchars(driver_t('support_severity_critical', $locale)) ?></option>
                </select>
            </div>
            <div class="drv-field">
                <label for="supportDescription"><?= htmlspecialchars(driver_t('support_description', $locale)) ?></label>
                <textarea id="supportDescription" class="drv-textarea" rows="4" placeholder="<?= htmlspecialchars(driver_t('support_description_ph', $locale)) ?>"></textarea>
            </div>
            <?php if (!$moduleReady): ?>
            <p class="drv-support-note is-warning">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('support_incident_module', $locale)) ?>
            </p>
            <?php endif; ?>
            <p class="drv-support-feedback" id="supportFeedback" hidden></p>
        </div>
    </details>

    <details class="drv-support-panel drv-card" open>
        <summary class="drv-support-panel-summary">
            <span class="drv-support-panel-title">
                <span class="drv-support-panel-icon"><i class="fa-solid fa-circle-question" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('support_section_faq', $locale)) ?></span>
            </span>
            <span class="drv-support-panel-meta"><?= count($faqItems) ?></span>
            <i class="fa-solid fa-chevron-down drv-support-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-support-panel-body">
            <div class="drv-support-faq">
                <?php foreach ($faqItems as $item): ?>
                <details class="drv-support-faq-item">
                    <summary>
                        <span class="drv-support-faq-icon"><i class="fa-solid <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i></span>
                        <span><?= htmlspecialchars($item['question']) ?></span>
                        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </summary>
                    <p><?= htmlspecialchars($item['answer']) ?></p>
                </details>
                <?php endforeach; ?>
            </div>
        </div>
    </details>

    <?php if ($history): ?>
    <details class="drv-support-panel drv-card">
        <summary class="drv-support-panel-summary">
            <span class="drv-support-panel-title">
                <span class="drv-support-panel-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('support_section_history', $locale)) ?></span>
            </span>
            <span class="drv-support-panel-meta"><?= count($history) ?></span>
            <i class="fa-solid fa-chevron-down drv-support-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-support-panel-body">
            <ul class="drv-support-history">
                <?php foreach ($history as $entry): ?>
                <?php
                $isOpen = in_array($entry['status'], ['open', 'investigating'], true);
                $statusLabel = $statusLabels[$entry['status']] ?? ucfirst($entry['status']);
                ?>
                <li class="drv-support-history-item <?= $isOpen ? 'is-open' : 'is-closed' ?>">
                    <div class="drv-support-history-main">
                        <strong><?= htmlspecialchars($entry['reference']) ?></strong>
                        <span>
                            <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $entry['incident_type']))) ?>
                            · <?= htmlspecialchars(date('d/m/Y H:i', strtotime($entry['created_at']))) ?>
                        </span>
                        <em><?= htmlspecialchars($entry['description']) ?></em>
                    </div>
                    <span class="drv-support-history-badge"><?= htmlspecialchars($statusLabel) ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </details>
    <?php endif; ?>

    <div class="drv-support-sticky">
        <button type="button" class="drv-btn drv-btn-secondary drv-support-sticky-call" data-call-center-open data-call-source="support" aria-label="<?= htmlspecialchars(driver_t('support_call_now', $locale)) ?>">
            <i class="fa-solid fa-phone" aria-hidden="true"></i>
        </button>
        <button type="button" class="drv-btn drv-btn-primary drv-support-submit" id="supportSubmitBtn" <?= $moduleReady ? '' : 'disabled' ?>>
            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
            <?= htmlspecialchars(driver_t('support_incident_save', $locale)) ?>
        </button>
    </div>
</main>
<?php driver_render_call_center_sheet($locale); ?>
<?php
driver_render_bottom_nav('more');
?>
<script>
    window.__DRIVER_CALL_CENTER__ = <?= json_encode($callCenterCfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    window.__DRIVER_SUPPORT__ = {
        missionId: <?= $mission ? (int) ($mission['id'] ?? 0) : 'null' ?>,
        vehicleId: <?= $vehicleId > 0 ? $vehicleId : 'null' ?>,
        saveApi: <?= json_encode(Auth::url('api/driver_portal.php?action=support_incident_save')) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<?php
driver_render_scripts($ctx, ['scripts' => ['driver-call-center.js', 'driver-support.js']]);
