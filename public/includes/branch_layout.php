<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/Core/Auth.php';
require_once dirname(__DIR__, 2) . '/app/Services/BranchPortalService.php';
require_once __DIR__ . '/theme.php';
require_once __DIR__ . '/security_helpers.php';

use App\Services\BranchPortalService;

function branch_locale(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $locale = $_GET['lang'] ?? $_SESSION['locale'] ?? 'fr';

    return in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
}

/** @return array<string, array<string, string>> */
function branch_translations(): array
{
    return [
        'fr' => [
            'portal_title' => 'Portail succursale',
            'branch_manager' => 'Responsable de succursale',
            'dashboard' => 'Tableau de bord',
            'performance' => 'Performance succursale',
            'staff' => 'Gestion du personnel',
            'drivers' => 'Affectation chauffeurs',
            'parcels' => 'Suivi colis',
            'shipments' => 'Expéditions',
            'live_map' => 'Carte en direct',
            'reports' => 'Rapports',
            'customers' => 'Gestion clients',
            'communication' => 'Centre de communication',
            'notifications' => 'Notifications',
            'operations' => 'Opérations du jour',
            'logout' => 'Déconnexion',
            'loading' => 'Chargement…',
            'search' => 'Rechercher…',
            'no_data' => 'Aucune donnée pour le moment.',
            'refresh' => 'Actualiser',
            'view_all' => 'Tout voir',
            'branch' => 'Succursale',
            'today' => 'Aujourd\'hui',
            'status' => 'Statut',
            'actions' => 'Actions',
            'assign' => 'Affecter',
            'active' => 'Actif',
            'inactive' => 'Inactif',
            'total_parcels' => 'Colis totaux',
            'in_transit' => 'En transit',
            'delivered_today' => 'Livrés aujourd\'hui',
            'pending' => 'En attente',
            'active_missions' => 'Missions actives',
            'staff_count' => 'Personnel',
            'driver_count' => 'Chauffeurs',
            'delivery_rate' => 'Taux de livraison',
            'recent_activity' => 'Activité récente',
            'open_comm' => 'Ouvrir le centre de communication',
            'access_denied' => 'Accès réservé aux responsables de succursale.',
            'no_branch' => 'Aucune succursale assignée à votre compte.',
            'hub_redirect' => 'Votre agence est un hub — utilisez la console admin.',
            'reports_lead' => 'Synthèse opérationnelle de votre succursale',
            'export_csv' => 'Exporter CSV',
            'filter_all' => 'Tous',
            'parcels_monitoring' => 'Surveillance des colis en temps réel',
            'shipments_lead' => 'Missions et expéditions de la succursale',
            'drivers_lead' => 'Chauffeurs et missions en cours',
            'staff_lead' => 'Équipe assignée à la succursale',
            'customers_lead' => 'Clients liés à votre succursale',
            'operations_lead' => 'Vue opérationnelle de la journée',
            'performance_lead' => 'Indicateurs sur 30 jours',
            'notifications_lead' => 'Alertes et messages',
            'live_map_lead' => 'Flotte et position des véhicules',
            'tracking' => 'N° suivi',
            'recipient' => 'Destinataire',
            'driver' => 'Chauffeur',
            'vehicle' => 'Véhicule',
            'parcels_count' => 'Colis',
            'role' => 'Rôle',
            'email' => 'E-mail',
            'phone' => 'Téléphone',
            'last_login' => 'Dernière connexion',
            'missions_today' => 'Missions du jour',
            'received_today' => 'Reçus aujourd\'hui',
            'dispatched_today' => 'Expédiés aujourd\'hui',
            'vehicles_available' => 'Véhicules disponibles',
            'vehicles_in_transit' => 'Véhicules en route',
            'success_rate' => 'Taux de succès',
            'parcels_created' => 'Colis créés',
            'parcels_delivered' => 'Colis livrés',
            'parcels_failed' => 'Échecs / retours',
            'missions_completed' => 'Missions terminées',
            'mark_read' => 'Marquer comme lu',
            'mark_all_read' => 'Tout marquer comme lu',
            'unread' => 'Non lues',
        ],
        'en' => [
            'portal_title' => 'Branch Manager Portal',
            'branch_manager' => 'Branch Manager',
            'dashboard' => 'Dashboard',
            'performance' => 'Branch Performance',
            'staff' => 'Staff Management',
            'drivers' => 'Driver Assignment',
            'parcels' => 'Parcel Monitoring',
            'shipments' => 'Shipments',
            'live_map' => 'Live Map',
            'reports' => 'Reports',
            'customers' => 'Customer Management',
            'communication' => 'Communication Center',
            'notifications' => 'Notifications',
            'operations' => 'Daily Operations',
            'logout' => 'Log out',
            'loading' => 'Loading…',
            'search' => 'Search…',
            'no_data' => 'No data yet.',
            'refresh' => 'Refresh',
            'view_all' => 'View all',
            'branch' => 'Branch',
            'today' => 'Today',
            'status' => 'Status',
            'actions' => 'Actions',
            'assign' => 'Assign',
            'active' => 'Active',
            'inactive' => 'Inactive',
            'total_parcels' => 'Total parcels',
            'in_transit' => 'In transit',
            'delivered_today' => 'Delivered today',
            'pending' => 'Pending',
            'active_missions' => 'Active missions',
            'staff_count' => 'Staff',
            'driver_count' => 'Drivers',
            'delivery_rate' => 'Delivery rate',
            'recent_activity' => 'Recent activity',
            'open_comm' => 'Open Communication Center',
            'access_denied' => 'Access restricted to branch managers.',
            'no_branch' => 'No branch assigned to your account.',
            'hub_redirect' => 'Your agency is a hub — use the admin console.',
            'reports_lead' => 'Operational summary for your branch',
            'export_csv' => 'Export CSV',
            'filter_all' => 'All',
            'parcels_monitoring' => 'Real-time parcel monitoring',
            'shipments_lead' => 'Branch missions and shipments',
            'drivers_lead' => 'Drivers and active assignments',
            'staff_lead' => 'Team assigned to your branch',
            'customers_lead' => 'Customers linked to your branch',
            'operations_lead' => 'Today\'s operational overview',
            'performance_lead' => '30-day performance indicators',
            'notifications_lead' => 'Alerts and messages',
            'live_map_lead' => 'Fleet and vehicle positions',
            'tracking' => 'Tracking #',
            'recipient' => 'Recipient',
            'driver' => 'Driver',
            'vehicle' => 'Vehicle',
            'parcels_count' => 'Parcels',
            'role' => 'Role',
            'email' => 'Email',
            'phone' => 'Phone',
            'last_login' => 'Last login',
            'missions_today' => 'Missions today',
            'received_today' => 'Received today',
            'dispatched_today' => 'Dispatched today',
            'vehicles_available' => 'Vehicles available',
            'vehicles_in_transit' => 'Vehicles in transit',
            'success_rate' => 'Success rate',
            'parcels_created' => 'Parcels created',
            'parcels_delivered' => 'Parcels delivered',
            'parcels_failed' => 'Failed / returned',
            'missions_completed' => 'Missions completed',
            'mark_read' => 'Mark as read',
            'mark_all_read' => 'Mark all as read',
            'unread' => 'Unread',
        ],
    ];
}

function branch_t(string $key, string $locale): string
{
    $all = branch_translations();

    return $all[$locale][$key] ?? $all['fr'][$key] ?? $key;
}

/** @return array<string, mixed> */
function branch_page_init(): array
{
    $WEB_SECURITY = ['auth' => true, 'portal' => 'branch', 'no_cache' => true];
    require_once dirname(__DIR__) . '/_security_bootstrap.php';

    $db = Database::connect();
    $roleSlug = (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? '');
    $locale = branch_locale();
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;

    if ($agencyId <= 0) {
        http_response_code(403);
        die(branch_t('no_branch', $locale));
    }

    $branchCtx = BranchPortalService::resolveBranchContext($db, $agencyId);
    if ($branchCtx === null) {
        header('Location: ' . Auth::url('admin/dashboard.php'));
        exit;
    }

    $agency = $branchCtx['agency'];

    return [
        'db' => $db,
        'locale' => $locale,
        'userId' => (int) ($_SESSION['user_id'] ?? 0),
        'userName' => (string) ($_SESSION['name'] ?? 'Manager'),
        'roleSlug' => $roleSlug,
        'agencyId' => $agencyId,
        'agency' => $agency,
        'agencyName' => (string) ($agency['name'] ?? ''),
        'agencyCode' => (string) ($agency['code'] ?? ''),
        'agencyCity' => (string) ($agency['city'] ?? ''),
        'assetsPrefix' => Auth::url('assets/'),
        'apiUrl' => Auth::url('api/branch_manager.php'),
        'commUrl' => Auth::url('communication/dashboard.php'),
        'logoutUrl' => Auth::url('logout.php'),
    ];
}

function branch_url(string $path = ''): string
{
    return Auth::url('branch/' . ltrim($path, '/'));
}

/** @return list<array{key: string, icon: string, label: string, href: string}> */
function branch_nav_items(string $locale): array
{
    return [
        ['key' => 'dashboard', 'icon' => 'fa-gauge-high', 'label' => branch_t('dashboard', $locale), 'href' => 'dashboard.php'],
        ['key' => 'performance', 'icon' => 'fa-chart-line', 'label' => branch_t('performance', $locale), 'href' => 'performance.php'],
        ['key' => 'staff', 'icon' => 'fa-users', 'label' => branch_t('staff', $locale), 'href' => 'staff.php'],
        ['key' => 'drivers', 'icon' => 'fa-id-card', 'label' => branch_t('drivers', $locale), 'href' => 'drivers.php'],
        ['key' => 'parcels', 'icon' => 'fa-box', 'label' => branch_t('parcels', $locale), 'href' => 'parcels.php'],
        ['key' => 'shipments', 'icon' => 'fa-truck-fast', 'label' => branch_t('shipments', $locale), 'href' => 'shipments.php'],
        ['key' => 'live_map', 'icon' => 'fa-map-location-dot', 'label' => branch_t('live_map', $locale), 'href' => 'live_map.php'],
        ['key' => 'reports', 'icon' => 'fa-file-lines', 'label' => branch_t('reports', $locale), 'href' => 'reports.php'],
        ['key' => 'customers', 'icon' => 'fa-user-group', 'label' => branch_t('customers', $locale), 'href' => 'customers.php'],
        ['key' => 'communication', 'icon' => 'fa-tower-broadcast', 'label' => branch_t('communication', $locale), 'href' => 'communication.php'],
        ['key' => 'notifications', 'icon' => 'fa-bell', 'label' => branch_t('notifications', $locale), 'href' => 'notifications.php'],
        ['key' => 'operations', 'icon' => 'fa-clipboard-list', 'label' => branch_t('operations', $locale), 'href' => 'operations.php'],
    ];
}

function branch_render_head(string $title, array $ctx, array $extraCss = []): void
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
    <title><?= htmlspecialchars($title) ?> — ColisTrak</title>
    <?php colistrak_theme_inline_script(); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($assets) ?>css/branch.css">
    <?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($css) ?>">
    <?php endforeach; ?>
</head>
<body class="branch-body">
    <?php
}

function branch_render_shell_start(string $active, array $ctx): void
{
    $locale = $ctx['locale'];
  $nav = branch_nav_items($locale);
    ?>
<div class="branch-app">
    <aside class="branch-sidebar" id="branchSidebar">
        <div class="branch-brand">
            <span class="branch-brand-mark"><i class="fa-solid fa-store"></i></span>
            <div>
                <strong>ColisTrak</strong>
                <span><?= htmlspecialchars(branch_t('portal_title', $locale)) ?></span>
            </div>
        </div>
        <div class="branch-agency-badge">
            <i class="fa-solid fa-location-dot"></i>
            <div>
                <strong><?= htmlspecialchars($ctx['agencyName']) ?></strong>
                <span><?= htmlspecialchars($ctx['agencyCode']) ?> · <?= htmlspecialchars($ctx['agencyCity']) ?></span>
            </div>
        </div>
        <nav class="branch-nav">
            <?php foreach ($nav as $item): ?>
            <a href="<?= htmlspecialchars($item['href']) ?>" class="branch-nav-link<?= $active === $item['key'] ? ' is-active' : '' ?>">
                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                <span><?= htmlspecialchars($item['label']) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="branch-sidebar-foot">
            <div class="branch-user">
                <i class="fa-solid fa-user-tie"></i>
                <span><?= htmlspecialchars($ctx['userName']) ?></span>
            </div>
            <a href="<?= htmlspecialchars($ctx['logoutUrl']) ?>" class="branch-nav-link">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span><?= htmlspecialchars(branch_t('logout', $locale)) ?></span>
            </a>
        </div>
    </aside>
    <div class="branch-main">
        <header class="branch-topbar">
            <button type="button" class="branch-menu-toggle" id="branchMenuToggle" aria-label="Menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="branch-topbar-meta">
                <span class="branch-topbar-role"><?= htmlspecialchars(branch_t('branch_manager', $locale)) ?></span>
            </div>
        </header>
    <?php
}

function branch_render_shell_end(array $ctx, array $scripts = []): void
{
    $assets = $ctx['assetsPrefix'];
    $locale = $ctx['locale'];
    ?>
    </div>
</div>
<script>
window.__BRANCH__ = <?= json_encode([
    'locale' => $ctx['locale'],
    'apiUrl' => $ctx['apiUrl'],
    'agencyId' => $ctx['agencyId'],
    'agencyName' => $ctx['agencyName'],
    'labels' => [
        'loading' => branch_t('loading', $locale),
        'no_data' => branch_t('no_data', $locale),
        'refresh' => branch_t('refresh', $locale),
    ],
], JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php colistrak_csrf_script($assets); ?>
<script src="<?= htmlspecialchars($assets) ?>js/branch-core.js"></script>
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

function branch_status_badge(string $status): string
{
    $class = match ($status) {
        'delivered', 'completed', 'active' => 'is-success',
        'in_transit', 'out_for_delivery', 'in_progress', 'scheduled' => 'is-info',
        'pending', 'received', 'processing' => 'is-warn',
        'cancelled', 'returned', 'lost', 'suspended' => 'is-danger',
        default => 'is-muted',
    };

    return $class;
}
