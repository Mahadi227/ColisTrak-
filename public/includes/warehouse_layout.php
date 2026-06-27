<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/Core/Auth.php';
require_once dirname(__DIR__, 2) . '/app/Services/WarehousePortalService.php';
require_once __DIR__ . '/theme.php';
require_once __DIR__ . '/security_helpers.php';

use App\Services\WarehousePortalService;

function warehouse_locale(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $locale = $_GET['lang'] ?? $_SESSION['locale'] ?? 'fr';

    return in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
}

/** @return array<string, array<string, string>> */
function warehouse_translations(): array
{
    return [
        'fr' => [
            'portal_title' => 'Entrepôt',
            'warehouse_role' => 'Magasinier',
            'dashboard' => 'Tableau de bord',
            'incoming' => 'Colis entrants',
            'outgoing' => 'Colis sortants',
            'inventory' => 'Inventaire',
            'map' => 'Plan entrepôt',
            'qr_scanner' => 'Scanner QR',
            'barcode_scanner' => 'Scanner code-barres',
            'sorting' => 'Tri colis',
            'loading' => 'Zone chargement',
            'reports' => 'Rapports',
            'communication' => 'Communication',
            'logout' => 'Déconnexion',
            'loading' => 'Chargement…',
            'no_data' => 'Aucune donnée.',
            'save' => 'Enregistrer',
            'receive' => 'Réceptionner',
            'dispatch' => 'Expédier',
            'lookup' => 'Rechercher',
            'today' => 'Aujourd\'hui',
            'status' => 'Statut',
            'tracking' => 'N° suivi',
            'recipient' => 'Destinataire',
            'weight' => 'Poids (kg)',
            'destination' => 'Destination',
            'slot' => 'Emplacement',
            'zone' => 'Zone',
            'warehouse' => 'Entrepôt',
            'access_denied' => 'Accès réservé au personnel entrepôt.',
            'no_agency' => 'Aucune agence assignée.',
            'incoming_count' => 'Entrants',
            'outgoing_count' => 'Sortants',
            'in_slots' => 'En stockage',
            'sort_pending' => 'Tri en attente',
            'load_pending' => 'Chargement',
            'quick_actions' => 'Actions rapides',
            'hotkey_incoming' => 'I — Entrants',
            'hotkey_outgoing' => 'O — Sortants',
            'hotkey_barcode' => 'B — Code-barres',
            'hotkey_qr' => 'Q — QR',
            'scan_hint' => 'Scannez ou saisissez le code',
            'open_comm' => 'Ouvrir communication',
            'assign_slot' => 'Assigner emplacement',
            'add_sort' => 'Mettre en file de tri',
            'add_loading' => 'Ajouter au chargement',
            'mark_loaded' => 'Marquer chargé',
            'sort_lane' => 'Couloir',
            'parcel_found' => 'Colis trouvé',
            'received_ok' => 'Colis réceptionné',
            'dispatched_ok' => 'Colis expédié',
            'slot_assigned' => 'Emplacement assigné',
            'scans' => 'Scans',
            'last_days' => 'derniers jours',
        ],
        'en' => [
            'portal_title' => 'Warehouse',
            'warehouse_role' => 'Warehouse Operator',
            'dashboard' => 'Dashboard',
            'incoming' => 'Incoming Parcels',
            'outgoing' => 'Outgoing Parcels',
            'inventory' => 'Inventory',
            'map' => 'Warehouse Map',
            'qr_scanner' => 'QR Scanner',
            'barcode_scanner' => 'Barcode Scanner',
            'sorting' => 'Parcel Sorting',
            'loading' => 'Loading Zone',
            'reports' => 'Reports',
            'communication' => 'Communication Center',
            'logout' => 'Log out',
            'loading' => 'Loading…',
            'no_data' => 'No data.',
            'save' => 'Save',
            'receive' => 'Receive',
            'dispatch' => 'Dispatch',
            'lookup' => 'Lookup',
            'today' => 'Today',
            'status' => 'Status',
            'tracking' => 'Tracking #',
            'recipient' => 'Recipient',
            'weight' => 'Weight (kg)',
            'destination' => 'Destination',
            'slot' => 'Slot',
            'zone' => 'Zone',
            'warehouse' => 'Warehouse',
            'access_denied' => 'Access restricted to warehouse staff.',
            'no_agency' => 'No agency assigned.',
            'incoming_count' => 'Incoming',
            'outgoing_count' => 'Outgoing',
            'in_slots' => 'In storage',
            'sort_pending' => 'Sort queue',
            'load_pending' => 'Loading',
            'quick_actions' => 'Quick actions',
            'hotkey_incoming' => 'I — Incoming',
            'hotkey_outgoing' => 'O — Outgoing',
            'hotkey_barcode' => 'B — Barcode',
            'hotkey_qr' => 'Q — QR',
            'scan_hint' => 'Scan or type the code',
            'open_comm' => 'Open communication',
            'assign_slot' => 'Assign slot',
            'add_sort' => 'Add to sort queue',
            'add_loading' => 'Add to loading',
            'mark_loaded' => 'Mark loaded',
            'sort_lane' => 'Lane',
            'parcel_found' => 'Parcel found',
            'received_ok' => 'Parcel received',
            'dispatched_ok' => 'Parcel dispatched',
            'slot_assigned' => 'Slot assigned',
            'scans' => 'Scans',
            'last_days' => 'last days',
        ],
    ];
}

function warehouse_t(string $key, string $locale): string
{
    $all = warehouse_translations();

    return $all[$locale][$key] ?? $all['fr'][$key] ?? $key;
}

/** @return array<string, mixed> */
function warehouse_page_init(): array
{
    $WEB_SECURITY = ['auth' => true, 'portal' => 'warehouse', 'no_cache' => true];
    require_once dirname(__DIR__) . '/_security_bootstrap.php';

    $db = Database::connect();
    WarehousePortalService::ensureTables($db);
    $roleSlug = (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? '');
    $locale = warehouse_locale();
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;

    if ($agencyId <= 0) {
        http_response_code(403);
        die(warehouse_t('no_agency', $locale));
    }

    $agencyCtx = WarehousePortalService::resolveAgencyContext($db, $agencyId);
    if ($agencyCtx === null) {
        http_response_code(403);
        die(warehouse_t('no_agency', $locale));
    }

    $agency = $agencyCtx['agency'];

    return [
        'db' => $db,
        'locale' => $locale,
        'userId' => (int) ($_SESSION['user_id'] ?? 0),
        'userName' => (string) ($_SESSION['name'] ?? 'Warehouse'),
        'roleSlug' => $roleSlug,
        'roleLabel' => warehouse_t('warehouse_role', $locale),
        'agencyId' => $agencyId,
        'agency' => $agency,
        'agencyName' => (string) ($agency['name'] ?? ''),
        'agencyCode' => (string) ($agency['code'] ?? ''),
        'assetsPrefix' => Auth::url('assets/'),
        'apiUrl' => Auth::url('api/warehouse_portal.php'),
        'wmsApiUrl' => Auth::url('api/warehouse_manager.php'),
        'commUrl' => Auth::url('communication/dashboard.php'),
        'logoutUrl' => Auth::url('logout.php'),
    ];
}

function warehouse_url(string $path = ''): string
{
    return Auth::url('warehouse/' . ltrim($path, '/'));
}

/** @return list<array{key: string, icon: string, label: string, href: string, hotkey?: string}> */
function warehouse_nav_items(string $locale): array
{
    return [
        ['key' => 'dashboard', 'icon' => 'fa-gauge-high', 'label' => warehouse_t('dashboard', $locale), 'href' => 'dashboard.php'],
        ['key' => 'incoming', 'icon' => 'fa-arrow-down', 'label' => warehouse_t('incoming', $locale), 'href' => 'incoming.php', 'hotkey' => 'I'],
        ['key' => 'outgoing', 'icon' => 'fa-arrow-up', 'label' => warehouse_t('outgoing', $locale), 'href' => 'outgoing.php', 'hotkey' => 'O'],
        ['key' => 'inventory', 'icon' => 'fa-boxes-stacked', 'label' => warehouse_t('inventory', $locale), 'href' => 'inventory.php'],
        ['key' => 'map', 'icon' => 'fa-map', 'label' => warehouse_t('map', $locale), 'href' => 'map.php'],
        ['key' => 'barcode_scanner', 'icon' => 'fa-barcode', 'label' => warehouse_t('barcode_scanner', $locale), 'href' => 'barcode_scanner.php', 'hotkey' => 'B'],
        ['key' => 'qr_scanner', 'icon' => 'fa-qrcode', 'label' => warehouse_t('qr_scanner', $locale), 'href' => 'qr_scanner.php', 'hotkey' => 'Q'],
        ['key' => 'sorting', 'icon' => 'fa-sort', 'label' => warehouse_t('sorting', $locale), 'href' => 'sorting.php'],
        ['key' => 'loading', 'icon' => 'fa-truck-ramp-box', 'label' => warehouse_t('loading', $locale), 'href' => 'loading.php'],
        ['key' => 'reports', 'icon' => 'fa-chart-column', 'label' => warehouse_t('reports', $locale), 'href' => 'reports.php'],
        ['key' => 'communication', 'icon' => 'fa-tower-broadcast', 'label' => warehouse_t('communication', $locale), 'href' => 'communication.php'],
    ];
}

function warehouse_render_head(string $title, array $ctx, array $extraCss = []): void
{
    $locale = $ctx['locale'];
    $assets = $ctx['assetsPrefix'];
    ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <?php colistrak_csrf_meta(); ?>
    <title><?= htmlspecialchars($title) ?> — ColisTrak Warehouse</title>
    <?php colistrak_theme_inline_script(); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($assets) ?>css/warehouse.css">
    <?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($css) ?>">
    <?php endforeach; ?>
</head>
<body class="wh-body">
    <?php
}

function warehouse_render_shell_start(string $active, array $ctx): void
{
    $locale = $ctx['locale'];
    $nav = warehouse_nav_items($locale);
    ?>
<div class="wh-app">
    <header class="wh-top">
        <div class="wh-top-brand">
            <span class="wh-mark"><i class="fa-solid fa-warehouse"></i></span>
            <div>
                <strong>ColisTrak</strong>
                <span><?= htmlspecialchars($ctx['agencyName']) ?> · <?= htmlspecialchars($ctx['agencyCode']) ?></span>
            </div>
        </div>
        <nav class="wh-quick-nav" aria-label="Quick nav">
            <?php foreach (array_slice($nav, 0, 7) as $item): ?>
            <a href="<?= htmlspecialchars($item['href']) ?>" class="wh-quick-link<?= $active === $item['key'] ? ' is-active' : '' ?>" title="<?= htmlspecialchars($item['label']) ?>">
                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                <span><?= htmlspecialchars($item['label']) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="wh-top-user">
            <span><?= htmlspecialchars($ctx['userName']) ?></span>
            <a href="<?= htmlspecialchars($ctx['logoutUrl']) ?>" class="wh-logout" title="<?= htmlspecialchars(warehouse_t('logout', $locale)) ?>">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </header>
    <div class="wh-body-wrap">
        <aside class="wh-sidebar" id="whSidebar">
            <nav class="wh-nav">
                <?php foreach ($nav as $item): ?>
                <a href="<?= htmlspecialchars($item['href']) ?>" class="wh-nav-link<?= $active === $item['key'] ? ' is-active' : '' ?>"<?= !empty($item['hotkey']) ? ' data-hotkey="' . htmlspecialchars($item['hotkey']) . '"' : '' ?>>
                    <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                    <span><?= htmlspecialchars($item['label']) ?></span>
                    <?php if (!empty($item['hotkey'])): ?>
                    <kbd class="wh-kbd"><?= htmlspecialchars($item['hotkey']) ?></kbd>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </nav>
        </aside>
        <main class="wh-main">
    <?php
}

function warehouse_render_shell_end(array $ctx, array $scripts = []): void
{
    $assets = $ctx['assetsPrefix'];
    $locale = $ctx['locale'];
    ?>
        </main>
    </div>
</div>
<div class="wh-toast" id="whToast" hidden></div>
<script>
window.__WH__ = <?= json_encode([
    'locale' => $ctx['locale'],
    'apiUrl' => $ctx['apiUrl'],
    'wmsApiUrl' => $ctx['wmsApiUrl'],
    'agencyId' => $ctx['agencyId'],
    'agencyName' => $ctx['agencyName'],
    'labels' => [
        'loading' => warehouse_t('loading', $locale),
        'no_data' => warehouse_t('no_data', $locale),
        'received_ok' => warehouse_t('received_ok', $locale),
        'dispatched_ok' => warehouse_t('dispatched_ok', $locale),
        'slot_assigned' => warehouse_t('slot_assigned', $locale),
        'tracking' => warehouse_t('tracking', $locale),
        'recipient' => warehouse_t('recipient', $locale),
        'destination' => warehouse_t('destination', $locale),
        'status' => warehouse_t('status', $locale),
    ],
], JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php colistrak_csrf_script($assets); ?>
<script src="<?= htmlspecialchars($assets) ?>js/warehouse-core.js"></script>
<?php foreach ($scripts as $script):
    $src = (str_starts_with($script, 'http://') || str_starts_with($script, 'https://'))
        ? $script
        : $assets . 'js/' . ltrim($script, '/');
?>
<script src="<?= htmlspecialchars($src) ?>"></script>
<?php endforeach; ?>
<script src="<?= htmlspecialchars($assets) ?>js/theme.js"></script>
</body>
</html>
    <?php
}

function warehouse_status_badge(string $status): string
{
    return match ($status) {
        'delivered', 'loaded', 'sorted' => 'is-success',
        'in_transit', 'out_for_delivery', 'assigned' => 'is-info',
        'pending', 'received', 'processing', 'in_warehouse', 'received_at_agency' => 'is-warn',
        'cancelled', 'returned', 'lost', 'damaged' => 'is-danger',
        default => 'is-muted',
    };
}
