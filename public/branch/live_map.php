<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/Services/MapTilerService.php';

use App\Services\MapTilerService;

$ctx = branch_page_init();
$locale = $ctx['locale'];
$agency = $ctx['agency'];
$lat = (float) ($agency['latitude'] ?? 5.36);
$lng = (float) ($agency['longitude'] ?? -4.01);
if ($lat === 0.0 && $lng === 0.0) {
    $lat = 5.36;
    $lng = -4.01;
}

branch_render_head(branch_t('live_map', $locale), $ctx, [
    'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css',
]);
branch_render_shell_start('live_map', $ctx);
?>
<main class="branch-page branch-page--map">
    <header class="branch-page-head">
        <h1><?= htmlspecialchars(branch_t('live_map', $locale)) ?></h1>
        <p><?= htmlspecialchars(branch_t('live_map_lead', $locale)) ?></p>
    </header>

    <section class="branch-card branch-map-card">
        <div id="branchMap" class="branch-map"
             data-lat="<?= htmlspecialchars((string) $lat) ?>"
             data-lng="<?= htmlspecialchars((string) $lng) ?>"
             data-maptiler="<?= htmlspecialchars(MapTilerService::apiKey()) ?>"></div>
        <div id="branchMapFleet" class="branch-map-fleet"></div>
    </section>
</main>
<?php
branch_render_shell_end($ctx, [
    'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js',
    'branch-live-map.js',
]);
