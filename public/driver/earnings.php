<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/Services/DriverEarningsService.php';

use App\Services\DriverEarningsService;

$ctx = driver_page_init();
$locale = $ctx['locale'];
$assets = $ctx['assetsPrefix'];
$db = Database::connect();
$driverId = (int) $ctx['driverId'];

$bundle = DriverEarningsService::buildBundle($db, $driverId, $locale);
$rates = $bundle['rates'];
$stats = $bundle['stats'];
$chart = $bundle['chart'];
$entries = $bundle['entries'];

foreach ($entries as $i => $entry) {
    if (!empty($entry['parcel_id'])) {
        $entries[$i]['details_url'] = driver_url('deliveries/details.php?id=' . (int) $entry['parcel_id']);
    }
}

$monthAmount = DriverEarningsService::formatMoney((float) $stats['month']['amount'], $rates['currency'], $locale);

$labelKeys = [
    'earnings_title', 'earnings_subtitle', 'earnings_month_total', 'earnings_stats_today', 'earnings_stats_week',
    'earnings_stats_month', 'earnings_stats_total', 'earnings_deliveries', 'earnings_missions',
    'earnings_filter_week', 'earnings_filter_month', 'earnings_filter_all',
    'earnings_section_chart', 'earnings_section_list', 'earnings_type_delivery', 'earnings_type_mission',
    'earnings_empty', 'earnings_empty_hint', 'earnings_rates_note', 'earnings_view_details',
    'deliveries_done', 'today', 'schedule_view_route', 'routes_map', 'nav_home',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

$ctx['bodyClass'] = 'drv-body-earnings';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [$assets . 'css/driver-earnings.css']);

driver_render_head(driver_t('earnings_title', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('profile.php'), 'title' => driver_t('earnings_title', $locale), 'showGps' => false]);
?>
<main class="drv-main drv-earnings-main">
    <p class="drv-earnings-lead"><?= htmlspecialchars(driver_t('earnings_subtitle', $locale)) ?></p>

    <section class="drv-card drv-earnings-hero">
        <div class="drv-earnings-hero-glow" aria-hidden="true"></div>
        <div class="drv-earnings-hero-icon" aria-hidden="true"><i class="fa-solid fa-coins"></i></div>
        <div class="drv-earnings-hero-body">
            <span class="drv-earnings-hero-label"><?= htmlspecialchars(driver_t('earnings_month_total', $locale)) ?></span>
            <strong class="drv-earnings-hero-amount" id="earningsHeroAmount"><?= htmlspecialchars($monthAmount) ?></strong>
            <p class="drv-earnings-hero-meta">
                <?= (int) $stats['month']['deliveries'] ?> <?= htmlspecialchars(driver_t('earnings_deliveries', $locale)) ?>
                <?php if ($stats['month']['missions'] > 0): ?>
                · <?= (int) $stats['month']['missions'] ?> <?= htmlspecialchars(driver_t('earnings_missions', $locale)) ?>
                <?php endif; ?>
            </p>
        </div>
    </section>

    <div class="drv-earnings-stats">
        <div class="drv-earnings-stat" data-period="today">
            <span><?= htmlspecialchars(driver_t('earnings_stats_today', $locale)) ?></span>
            <strong><?= htmlspecialchars(DriverEarningsService::formatMoney((float) $stats['today']['amount'], $rates['currency'], $locale)) ?></strong>
            <em><?= (int) $stats['today']['deliveries'] ?> <?= htmlspecialchars(driver_t('earnings_deliveries', $locale)) ?></em>
        </div>
        <div class="drv-earnings-stat" data-period="week">
            <span><?= htmlspecialchars(driver_t('earnings_stats_week', $locale)) ?></span>
            <strong><?= htmlspecialchars(DriverEarningsService::formatMoney((float) $stats['week']['amount'], $rates['currency'], $locale)) ?></strong>
            <em><?= (int) $stats['week']['deliveries'] ?> <?= htmlspecialchars(driver_t('earnings_deliveries', $locale)) ?></em>
        </div>
        <div class="drv-earnings-stat is-active" data-period="month">
            <span><?= htmlspecialchars(driver_t('earnings_stats_month', $locale)) ?></span>
            <strong><?= htmlspecialchars(DriverEarningsService::formatMoney((float) $stats['month']['amount'], $rates['currency'], $locale)) ?></strong>
            <em><?= (int) $stats['month']['deliveries'] ?> <?= htmlspecialchars(driver_t('earnings_deliveries', $locale)) ?></em>
        </div>
        <div class="drv-earnings-stat" data-period="total">
            <span><?= htmlspecialchars(driver_t('earnings_stats_total', $locale)) ?></span>
            <strong><?= htmlspecialchars(DriverEarningsService::formatMoney((float) $stats['total']['amount'], $rates['currency'], $locale)) ?></strong>
            <em><?= (int) $stats['total']['deliveries'] ?> <?= htmlspecialchars(driver_t('earnings_deliveries', $locale)) ?></em>
        </div>
    </div>

    <div class="drv-earnings-filters" role="tablist" aria-label="<?= htmlspecialchars(driver_t('earnings_section_list', $locale)) ?>">
        <button type="button" class="drv-earnings-filter" data-filter="week" role="tab" aria-selected="false"><?= htmlspecialchars(driver_t('earnings_filter_week', $locale)) ?></button>
        <button type="button" class="drv-earnings-filter is-active" data-filter="month" role="tab" aria-selected="true"><?= htmlspecialchars(driver_t('earnings_filter_month', $locale)) ?></button>
        <button type="button" class="drv-earnings-filter" data-filter="all" role="tab" aria-selected="false"><?= htmlspecialchars(driver_t('earnings_filter_all', $locale)) ?></button>
    </div>

    <section class="drv-card drv-earnings-chart-card">
        <header class="drv-earnings-section-head">
            <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
            <h2><?= htmlspecialchars(driver_t('earnings_section_chart', $locale)) ?></h2>
        </header>
        <div class="drv-earnings-chart" id="earningsChart" aria-hidden="true"></div>
    </section>

    <section class="drv-card drv-earnings-list-card">
        <header class="drv-earnings-section-head">
            <i class="fa-solid fa-list" aria-hidden="true"></i>
            <h2><?= htmlspecialchars(driver_t('earnings_section_list', $locale)) ?></h2>
            <span class="drv-earnings-count" id="earningsVisibleCount"><?= count($entries) ?></span>
        </header>

        <div id="earningsTimeline">
            <?php if ($entries === []): ?>
            <div class="drv-earnings-empty" id="earningsEmpty">
                <i class="fa-solid fa-wallet" aria-hidden="true"></i>
                <p><?= htmlspecialchars(driver_t('earnings_empty', $locale)) ?></p>
                <span><?= htmlspecialchars(driver_t('earnings_empty_hint', $locale)) ?></span>
            </div>
            <?php else: ?>
            <ul class="drv-earnings-list" id="earningsList">
                <?php foreach ($entries as $entry): ?>
                <?php
                $isMission = ($entry['type'] ?? '') === 'mission';
                $amount = DriverEarningsService::formatMoney(
                    DriverEarningsService::entryAmount($entry, $rates),
                    $rates['currency'],
                    $locale
                );
                $occurred = (string) ($entry['occurred_at'] ?? '');
                $periodDate = substr($occurred, 0, 10);
                ?>
                <li class="drv-earnings-item<?= $isMission ? ' is-mission' : ' is-delivery' ?>"
                    data-type="<?= htmlspecialchars((string) ($entry['type'] ?? 'delivery')) ?>"
                    data-date="<?= htmlspecialchars($periodDate) ?>">
                    <div class="drv-earnings-item-icon" aria-hidden="true">
                        <i class="fa-solid <?= $isMission ? 'fa-route' : 'fa-box' ?>"></i>
                    </div>
                    <div class="drv-earnings-item-main">
                        <div class="drv-earnings-item-top">
                            <strong><?= htmlspecialchars($entry['tracking_number'] ?: '—') ?></strong>
                            <span class="drv-earnings-item-amount"><?= htmlspecialchars($amount) ?></span>
                        </div>
                        <p class="drv-earnings-item-sub"><?= htmlspecialchars($entry['receiver_name'] ?: '—') ?></p>
                        <div class="drv-earnings-item-meta">
                            <span class="drv-earnings-item-pill"><?= htmlspecialchars($isMission ? driver_t('earnings_type_mission', $locale) : driver_t('earnings_type_delivery', $locale)) ?></span>
                            <?php if (!empty($entry['mission_ref'])): ?>
                            <span><?= htmlspecialchars($entry['mission_ref']) ?></span>
                            <?php endif; ?>
                            <span><?= htmlspecialchars(trim(($entry['date_label'] ?? '') . ' ' . ($entry['time_label'] ?? ''))) ?></span>
                        </div>
                    </div>
                    <?php if (!empty($entry['details_url'])): ?>
                    <a href="<?= htmlspecialchars($entry['details_url']) ?>" class="drv-earnings-item-link" aria-label="<?= htmlspecialchars(driver_t('earnings_view_details', $locale)) ?>">
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </a>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
            <div class="drv-earnings-empty" id="earningsEmptyFilter" hidden>
                <i class="fa-solid fa-filter-circle-xmark" aria-hidden="true"></i>
                <p><?= htmlspecialchars(driver_t('earnings_empty', $locale)) ?></p>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <p class="drv-earnings-note">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        <?= htmlspecialchars(str_replace(
            ['%d', '%m', '%c'],
            [
                number_format($rates['per_delivery'], 0, ',', ' '),
                number_format($rates['per_mission'], 0, ',', ' '),
                $rates['currency'],
            ],
            driver_t('earnings_rates_note', $locale)
        )) ?>
    </p>

    <section class="drv-card drv-earnings-quick">
        <div class="drv-earnings-quick-grid">
            <a href="<?= htmlspecialchars(driver_url('routes/today.php')) ?>" class="drv-earnings-quick-link">
                <span class="drv-earnings-quick-icon is-route"><i class="fa-solid fa-route" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('schedule_view_route', $locale)) ?></span>
            </a>
            <a href="<?= htmlspecialchars(driver_url('routes/map.php')) ?>" class="drv-earnings-quick-link">
                <span class="drv-earnings-quick-icon is-map"><i class="fa-solid fa-map" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('routes_map', $locale)) ?></span>
            </a>
        </div>
    </section>
</main>
<?php
driver_render_bottom_nav('more');
?>
<script>
    window.__DRIVER_EARNINGS__ = {
        rates: <?= json_encode($rates, JSON_UNESCAPED_UNICODE) ?>,
        stats: <?= json_encode($stats, JSON_UNESCAPED_UNICODE) ?>,
        chart: <?= json_encode($chart, JSON_UNESCAPED_UNICODE) ?>,
        entries: <?= json_encode($entries, JSON_UNESCAPED_UNICODE) ?>,
        locale: <?= json_encode($locale) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<?php
driver_render_scripts($ctx, ['scripts' => ['driver-earnings.js']]);
