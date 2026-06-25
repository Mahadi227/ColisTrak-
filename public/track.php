<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Core/Auth.php';
require_once __DIR__ . '/../app/Services/PublicTrackingService.php';
require_once __DIR__ . '/includes/theme.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$locale = $_GET['lang'] ?? $_SESSION['locale'] ?? 'fr';
if (!in_array($locale, ['fr', 'en'], true)) {
    $locale = 'fr';
}

$translations = [
    'fr' => [
        'title' => 'Suivi colis — ColisTrak',
        'heading' => 'Suivez votre colis',
        'subtitle' => 'Entrez votre numéro de suivi et le téléphone de l\'expéditeur ou du destinataire.',
        'tracking' => 'Numéro de suivi',
        'phone' => 'Téléphone',
        'tracking_ph' => 'COL-250621-0001 ou CT-CI-...',
        'phone_ph' => '+225 07 00 00 00 00',
        'submit' => 'Rechercher',
        'submitting' => 'Recherche…',
        'staff_login' => 'Connexion staff',
        'not_found' => 'Colis introuvable. Vérifiez le numéro de suivi et le téléphone.',
        'missing_fields' => 'Veuillez renseigner le numéro de suivi et le téléphone.',
        'rate_limited' => 'Trop de requêtes. Réessayez dans une minute.',
        'help' => 'Utilisez le même téléphone que celui indiqué lors de l\'envoi ou de la réception.',
        'current_status' => 'Statut actuel',
        'route' => 'Itinéraire',
        'timeline' => 'Historique',
        'receiver' => 'Destinataire',
        'weight' => 'Poids',
        'created' => 'Créé le',
        'updated' => 'Dernière mise à jour',
        'progress_pending' => 'Créé',
        'progress_received' => 'Reçu',
        'progress_processing' => 'Traitement',
        'progress_transit' => 'Transit',
        'progress_delivery' => 'Livraison',
    ],
    'en' => [
        'title' => 'Track parcel — ColisTrak',
        'heading' => 'Track your parcel',
        'subtitle' => 'Enter your tracking number and the sender or recipient phone number.',
        'tracking' => 'Tracking number',
        'phone' => 'Phone number',
        'tracking_ph' => 'COL-250621-0001 or CT-CI-...',
        'phone_ph' => '+225 07 00 00 00 00',
        'submit' => 'Track',
        'submitting' => 'Searching…',
        'staff_login' => 'Staff login',
        'not_found' => 'Parcel not found. Check the tracking number and phone.',
        'missing_fields' => 'Please enter both tracking number and phone.',
        'rate_limited' => 'Too many requests. Try again in one minute.',
        'help' => 'Use the same phone number provided when sending or receiving the parcel.',
        'current_status' => 'Current status',
        'route' => 'Route',
        'timeline' => 'History',
        'receiver' => 'Recipient',
        'weight' => 'Weight',
        'created' => 'Created',
        'updated' => 'Last update',
        'progress_pending' => 'Created',
        'progress_received' => 'Received',
        'progress_processing' => 'Processing',
        'progress_transit' => 'Transit',
        'progress_delivery' => 'Delivery',
    ],
];

$t = $translations[$locale];
$trackingService = new PublicTrackingService();
$baseUrl = Auth::baseUrl();

$error = '';
$result = null;
$trackingValue = trim($_REQUEST['tracking'] ?? '');
$phoneValue = trim($_REQUEST['phone'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' || ($trackingValue !== '' && $phoneValue !== '')) {
    if ($trackingService->isRateLimited()) {
        $error = $t['rate_limited'];
    } else {
        $trackingService->recordRequest();
        $lookup = $trackingService->lookup($trackingValue, $phoneValue);

        if ($lookup['success']) {
            $result = $lookup;
        } else {
            $error = $t[$lookup['error_key'] ?? 'not_found'] ?? $t['not_found'];
        }
    }
}

function formatPublicDate(string $datetime, string $locale): string
{
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }

    return $locale === 'fr'
        ? date('d/m/Y H:i', $timestamp)
        : date('M j, Y g:i A', $timestamp);
}

function progressPercent(string $status): int
{
    $mapped = PublicTrackingService::mapStatusToProgress($status);
    $steps = ['pending', 'received', 'processing', 'in_transit', 'out_for_delivery', 'delivered'];
    $terminal = ['delivered' => 100, 'returned' => 70, 'lost' => 50, 'damaged' => 50, 'cancelled' => 10];

    if (isset($terminal[$mapped])) {
        return $terminal[$mapped];
    }

    $index = array_search($mapped, $steps, true);
    if ($index === false) {
        return 15;
    }

    return (int) round((($index + 1) / count($steps)) * 100);
}

function locationLabel(array $point): string
{
    $parts = array_filter([
        $point['city'] ?? '',
        $point['country'] ?? '',
    ]);

    return $parts ? implode(', ', $parts) : ($point['agency'] ?? '—');
}

$parcel = $result['parcel'] ?? null;
$timeline = $result['timeline'] ?? [];
$currentStatus = $parcel['status'] ?? '';
$progress = $parcel ? progressPercent($currentStatus) : 0;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($t['subtitle']) ?>">
    <title><?= htmlspecialchars($t['title']) ?></title>
    <?php colistrak_theme_inline_script(); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <?php colistrak_theme_assets('assets'); ?>
</head>
<body class="track-page">
    <header class="track-header">
        <a class="auth-logo" href="<?= htmlspecialchars($baseUrl) ?>/track.php">
            <span class="auth-logo-icon"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i></span>
            <span>ColisTrak</span>
        </a>

        <div class="track-header-actions">
            <div class="toolbar-cluster">
                <div class="lang-switch" role="group" aria-label="Language">
                    <a href="?lang=fr<?= $trackingValue ? '&tracking=' . urlencode($trackingValue) . '&phone=' . urlencode($phoneValue) : '' ?>" class="<?= $locale === 'fr' ? 'active' : '' ?>">FR</a>
                    <a href="?lang=en<?= $trackingValue ? '&tracking=' . urlencode($trackingValue) . '&phone=' . urlencode($phoneValue) : '' ?>" class="<?= $locale === 'en' ? 'active' : '' ?>">EN</a>
                </div>
                <?php colistrak_theme_switcher($locale); ?>
            </div>
            <a class="track-link-btn" href="<?= htmlspecialchars($baseUrl) ?>/login.php">
                <i class="fa-solid fa-user-lock" aria-hidden="true"></i>
                <?= htmlspecialchars($t['staff_login']) ?>
            </a>
        </div>
    </header>

    <main class="track-main">
        <section class="track-hero">
            <h1><?= htmlspecialchars($t['heading']) ?></h1>
            <p><?= htmlspecialchars($t['subtitle']) ?></p>
        </section>

        <section class="track-search-card">
            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert" style="margin-bottom:1rem;">
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="GET" action="" id="track-form">
                <input type="hidden" name="lang" value="<?= htmlspecialchars($locale) ?>">
                <div class="track-search-grid">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label" for="tracking"><?= htmlspecialchars($t['tracking']) ?></label>
                        <input
                            type="text"
                            id="tracking"
                            name="tracking"
                            class="form-control"
                            value="<?= htmlspecialchars($trackingValue) ?>"
                            placeholder="<?= htmlspecialchars($t['tracking_ph']) ?>"
                            required
                            autocomplete="off"
                        >
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label" for="phone"><?= htmlspecialchars($t['phone']) ?></label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            class="form-control"
                            value="<?= htmlspecialchars($phoneValue) ?>"
                            placeholder="<?= htmlspecialchars($t['phone_ph']) ?>"
                            required
                            autocomplete="tel"
                        >
                    </div>
                    <button type="submit" class="btn btn-primary" id="track-submit" style="width:auto; min-width:140px;">
                        <span><?= htmlspecialchars($t['submit']) ?></span>
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    </button>
                </div>
            </form>

            <p class="auth-meta" style="margin-top:1rem; text-align:left;">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <?= htmlspecialchars($t['help']) ?>
            </p>
        </section>

        <?php if ($parcel): ?>
            <?php
            $tone = PublicTrackingService::statusTone($currentStatus);
            $statusLabel = PublicTrackingService::statusLabel($currentStatus, $locale);
            $mappedProgress = PublicTrackingService::mapStatusToProgress($currentStatus);
            $progressKeys = ['pending', 'received', 'processing', 'in_transit', 'out_for_delivery'];
            ?>
            <section class="track-result-card" aria-live="polite">
                <div class="track-result-top">
                    <div class="track-status-row">
                        <div>
                            <div class="track-number"><?= htmlspecialchars($parcel['tracking_number']) ?></div>
                            <div style="margin-top:0.35rem; color:var(--ct-text-soft); font-size:0.85rem;">
                                <?= htmlspecialchars($t['current_status']) ?>
                            </div>
                        </div>
                        <span class="status-badge <?= htmlspecialchars($tone) ?>">
                            <i class="fa-solid fa-circle-dot" aria-hidden="true"></i>
                            <?= htmlspecialchars($statusLabel) ?>
                        </span>
                    </div>

                    <div class="route-card">
                        <div class="route-point">
                            <strong><?= htmlspecialchars($parcel['origin_city'] ?: $parcel['origin_agency']) ?></strong>
                            <span><?= htmlspecialchars(locationLabel(['city' => $parcel['origin_city'], 'country' => $parcel['origin_country'], 'agency' => $parcel['origin_agency']])) ?></span>
                        </div>
                        <div class="route-arrow" aria-hidden="true"><i class="fa-solid fa-arrow-right-long"></i></div>
                        <div class="route-point" style="text-align:right;">
                            <strong><?= htmlspecialchars($parcel['destination_city'] ?: $parcel['destination_agency']) ?></strong>
                            <span><?= htmlspecialchars(locationLabel(['city' => $parcel['destination_city'], 'country' => $parcel['destination_country'], 'agency' => $parcel['destination_agency']])) ?></span>
                        </div>
                    </div>

                    <?php if (!in_array($mappedProgress, ['returned', 'lost', 'damaged', 'cancelled'], true)): ?>
                        <div class="progress-wrap">
                            <div class="progress-bar" aria-hidden="true">
                                <span style="width: <?= $progress ?>%;"></span>
                            </div>
                            <div class="progress-labels">
                                <?php foreach ($progressKeys as $step): ?>
                                    <?php
                                    $classes = [];
                                    $stepIndex = array_search($step, $progressKeys, true);
                                    $currentIndex = array_search($mappedProgress, $progressKeys, true);
                                    if ($currentIndex !== false && $stepIndex !== false && $stepIndex < $currentIndex) {
                                        $classes[] = 'done';
                                    }
                                    if ($mappedProgress === $step) {
                                        $classes[] = 'current';
                                    }
                                    $labelKey = match ($step) {
                                        'pending' => 'progress_pending',
                                        'received' => 'progress_received',
                                        'processing' => 'progress_processing',
                                        'in_transit' => 'progress_transit',
                                        'out_for_delivery' => 'progress_delivery',
                                        default => 'progress_pending',
                                    };
                                    ?>
                                    <span class="<?= implode(' ', $classes) ?>"><?= htmlspecialchars($t[$labelKey]) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <label><?= htmlspecialchars($t['receiver']) ?></label>
                            <strong><?= htmlspecialchars($parcel['receiver_name']) ?></strong>
                        </div>
                        <div class="meta-item">
                            <label><?= htmlspecialchars($t['weight']) ?></label>
                            <strong><?= htmlspecialchars(number_format((float) $parcel['weight_kg'], 2)) ?> kg</strong>
                        </div>
                        <div class="meta-item">
                            <label><?= htmlspecialchars($t['created']) ?></label>
                            <strong><?= htmlspecialchars(formatPublicDate($parcel['created_at'], $locale)) ?></strong>
                        </div>
                    </div>
                </div>

                <div class="track-timeline">
                    <h3><?= htmlspecialchars($t['timeline']) ?></h3>
                    <?php if ($timeline): ?>
                        <ol class="timeline-list">
                            <?php foreach (array_reverse($timeline) as $index => $event): ?>
                                <li class="timeline-item">
                                    <span class="timeline-dot" aria-hidden="true"></span>
                                    <div class="timeline-title">
                                        <?= htmlspecialchars(PublicTrackingService::statusLabel($event['status'], $locale)) ?>
                                    </div>
                                    <div class="timeline-meta">
                                        <?= htmlspecialchars(formatPublicDate($event['occurred_at'], $locale)) ?>
                                        <?php if (!empty($event['location'])): ?>
                                            · <?= htmlspecialchars($event['location']) ?>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <?= $locale === 'fr'
                                ? 'Aucun historique détaillé pour le moment.'
                                : 'No detailed history available yet.' ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <script>
        document.getElementById('track-form').addEventListener('submit', function () {
            const btn = document.getElementById('track-submit');
            btn.disabled = true;
            btn.querySelector('span').textContent = <?= json_encode($t['submitting'], JSON_UNESCAPED_UNICODE) ?>;
        });
    </script>
</body>
</html>
