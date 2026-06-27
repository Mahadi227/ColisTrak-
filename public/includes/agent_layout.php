<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/Core/Auth.php';
require_once dirname(__DIR__, 2) . '/app/Services/AgentPortalService.php';
require_once __DIR__ . '/theme.php';
require_once __DIR__ . '/security_helpers.php';

use App\Services\AgentPortalService;

function agent_locale(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $locale = $_GET['lang'] ?? $_SESSION['locale'] ?? 'fr';

    return in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
}

/** @return array<string, array<string, string>> */
function agent_translations(): array
{
    return [
        'fr' => [
            'portal_title' => 'Guichet agent',
            'agent_role' => 'Agent d\'agence',
            'receptionist_role' => 'Réceptionniste',
            'dashboard' => 'Tableau de bord',
            'register_customer' => 'Enregistrer client',
            'create_parcel' => 'Créer colis',
            'print_labels' => 'Imprimer étiquettes',
            'qr_code' => 'QR Code',
            'barcode' => 'Code-barres',
            'parcel_status' => 'Statut colis',
            'search_customer' => 'Rechercher client',
            'parcel_history' => 'Historique colis',
            'delivery_requests' => 'Demandes livraison',
            'communication' => 'Communication',
            'notifications' => 'Notifications',
            'logout' => 'Déconnexion',
            'loading' => 'Chargement…',
            'search' => 'Rechercher…',
            'no_data' => 'Aucune donnée.',
            'save' => 'Enregistrer',
            'create' => 'Créer',
            'print' => 'Imprimer',
            'lookup' => 'Rechercher',
            'today' => 'Aujourd\'hui',
            'status' => 'Statut',
            'tracking' => 'N° suivi',
            'recipient' => 'Destinataire',
            'sender' => 'Expéditeur',
            'weight' => 'Poids (kg)',
            'destination' => 'Destination',
            'origin' => 'Origine',
            'phone' => 'Téléphone',
            'email' => 'E-mail',
            'name' => 'Nom',
            'address' => 'Adresse',
            'notes' => 'Notes',
            'access_denied' => 'Accès réservé aux agents et réceptionnistes.',
            'no_agency' => 'Aucune agence assignée.',
            'created_today' => 'Créés aujourd\'hui',
            'pending' => 'En attente',
            'ready_dispatch' => 'Prêts expédition',
            'delivered_today' => 'Livrés aujourd\'hui',
            'quick_actions' => 'Actions rapides',
            'hotkey_new' => 'N — Nouveau colis',
            'hotkey_search' => '/ — Recherche',
            'hotkey_barcode' => 'B — Code-barres',
            'parcel_created' => 'Colis créé',
            'open_comm' => 'Ouvrir communication',
            'customer_registered' => 'Client enregistré',
            'update_status' => 'Mettre à jour',
            'history' => 'Historique',
            'pickup' => 'Collecte',
            'delivery' => 'Livraison',
            'requester' => 'Demandeur',
            'parcels_count' => 'Nb colis',
            'preferred_date' => 'Date souhaitée',
            'new_request' => 'Nouvelle demande',
            'scan_hint' => 'Scannez ou saisissez le code',
            'label_preview' => 'Aperçu étiquette',
        ],
        'en' => [
            'portal_title' => 'Agent Desk',
            'agent_role' => 'Agency Agent',
            'receptionist_role' => 'Receptionist',
            'dashboard' => 'Dashboard',
            'register_customer' => 'Register Customer',
            'create_parcel' => 'Create Parcel',
            'print_labels' => 'Print Labels',
            'qr_code' => 'QR Code',
            'barcode' => 'Barcode',
            'parcel_status' => 'Parcel Status',
            'search_customer' => 'Search Customer',
            'parcel_history' => 'Parcel History',
            'delivery_requests' => 'Delivery Requests',
            'communication' => 'Communication',
            'notifications' => 'Notifications',
            'logout' => 'Log out',
            'loading' => 'Loading…',
            'search' => 'Search…',
            'no_data' => 'No data.',
            'save' => 'Save',
            'create' => 'Create',
            'print' => 'Print',
            'lookup' => 'Lookup',
            'today' => 'Today',
            'status' => 'Status',
            'tracking' => 'Tracking #',
            'sender' => 'Sender',
            'recipient' => 'Recipient',
            'weight' => 'Weight (kg)',
            'destination' => 'Destination',
            'origin' => 'Origin',
            'phone' => 'Phone',
            'email' => 'Email',
            'name' => 'Name',
            'address' => 'Address',
            'notes' => 'Notes',
            'access_denied' => 'Access restricted to agents and receptionists.',
            'no_agency' => 'No agency assigned.',
            'created_today' => 'Created today',
            'pending' => 'Pending',
            'ready_dispatch' => 'Ready to ship',
            'delivered_today' => 'Delivered today',
            'quick_actions' => 'Quick actions',
            'hotkey_new' => 'N — New parcel',
            'hotkey_search' => '/ — Search',
            'hotkey_barcode' => 'B — Barcode',
            'parcel_created' => 'Parcel created',
            'open_comm' => 'Open communication',
            'customer_registered' => 'Customer registered',
            'update_status' => 'Update',
            'history' => 'History',
            'pickup' => 'Pickup',
            'delivery' => 'Delivery',
            'requester' => 'Requester',
            'parcels_count' => 'Parcels',
            'preferred_date' => 'Preferred date',
            'new_request' => 'New request',
            'scan_hint' => 'Scan or type the code',
            'label_preview' => 'Label preview',
        ],
    ];
}

function agent_t(string $key, string $locale): string
{
    $all = agent_translations();

    return $all[$locale][$key] ?? $all['fr'][$key] ?? $key;
}

/** @return array<string, mixed> */
function agent_page_init(): array
{
    $WEB_SECURITY = ['auth' => true, 'portal' => 'agent', 'no_cache' => true];
    require_once dirname(__DIR__) . '/_security_bootstrap.php';

    $db = Database::connect();
    $roleSlug = (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? '');
    $locale = agent_locale();
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;

    if ($agencyId <= 0) {
        http_response_code(403);
        die(agent_t('no_agency', $locale));
    }

    $agencyCtx = AgentPortalService::resolveAgencyContext($db, $agencyId);
    if ($agencyCtx === null) {
        http_response_code(403);
        die(agent_t('no_agency', $locale));
    }

    $agency = $agencyCtx['agency'];
    $roleLabel = $roleSlug === 'receptionist'
        ? agent_t('receptionist_role', $locale)
        : agent_t('agent_role', $locale);

    return [
        'db' => $db,
        'locale' => $locale,
        'userId' => (int) ($_SESSION['user_id'] ?? 0),
        'userName' => (string) ($_SESSION['name'] ?? 'Agent'),
        'roleSlug' => $roleSlug,
        'roleLabel' => $roleLabel,
        'agencyId' => $agencyId,
        'agency' => $agency,
        'agencyName' => (string) ($agency['name'] ?? ''),
        'agencyCode' => (string) ($agency['code'] ?? ''),
        'assetsPrefix' => Auth::url('assets/'),
        'apiUrl' => Auth::url('api/agent_manager.php'),
        'parcelApiUrl' => Auth::url('api/parcel_manager.php'),
        'customerApiUrl' => Auth::url('api/customer_manager.php'),
        'commUrl' => Auth::url('communication/dashboard.php'),
        'logoutUrl' => Auth::url('logout.php'),
    ];
}

function agent_url(string $path = ''): string
{
    return Auth::url('agent/' . ltrim($path, '/'));
}

/** @return list<array{key: string, icon: string, label: string, href: string, hotkey?: string}> */
function agent_nav_items(string $locale): array
{
    return [
        ['key' => 'dashboard', 'icon' => 'fa-gauge-high', 'label' => agent_t('dashboard', $locale), 'href' => 'dashboard.php'],
        ['key' => 'create_parcel', 'icon' => 'fa-box', 'label' => agent_t('create_parcel', $locale), 'href' => 'create_parcel.php', 'hotkey' => 'N'],
        ['key' => 'register_customer', 'icon' => 'fa-user-plus', 'label' => agent_t('register_customer', $locale), 'href' => 'register_customer.php'],
        ['key' => 'barcode', 'icon' => 'fa-barcode', 'label' => agent_t('barcode', $locale), 'href' => 'barcode.php', 'hotkey' => 'B'],
        ['key' => 'qr_code', 'icon' => 'fa-qrcode', 'label' => agent_t('qr_code', $locale), 'href' => 'qr_code.php'],
        ['key' => 'parcel_status', 'icon' => 'fa-tags', 'label' => agent_t('parcel_status', $locale), 'href' => 'parcel_status.php'],
        ['key' => 'search_customer', 'icon' => 'fa-magnifying-glass', 'label' => agent_t('search_customer', $locale), 'href' => 'search_customer.php', 'hotkey' => '/'],
        ['key' => 'parcel_history', 'icon' => 'fa-clock-rotate-left', 'label' => agent_t('parcel_history', $locale), 'href' => 'parcel_history.php'],
        ['key' => 'print_labels', 'icon' => 'fa-print', 'label' => agent_t('print_labels', $locale), 'href' => 'print_labels.php'],
        ['key' => 'delivery_requests', 'icon' => 'fa-truck-pickup', 'label' => agent_t('delivery_requests', $locale), 'href' => 'delivery_requests.php'],
        ['key' => 'communication', 'icon' => 'fa-tower-broadcast', 'label' => agent_t('communication', $locale), 'href' => 'communication.php'],
        ['key' => 'notifications', 'icon' => 'fa-bell', 'label' => agent_t('notifications', $locale), 'href' => 'notifications.php'],
    ];
}

function agent_render_head(string $title, array $ctx, array $extraCss = []): void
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
    <title><?= htmlspecialchars($title) ?> — ColisTrak Agent</title>
    <?php colistrak_theme_inline_script(); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($assets) ?>css/agent.css">
    <?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($css) ?>">
    <?php endforeach; ?>
</head>
<body class="agent-body">
    <?php
}

function agent_render_shell_start(string $active, array $ctx): void
{
    $locale = $ctx['locale'];
    $nav = agent_nav_items($locale);
    ?>
<div class="agent-app">
    <header class="agent-top">
        <div class="agent-top-brand">
            <span class="agent-mark"><i class="fa-solid fa-desktop"></i></span>
            <div>
                <strong>ColisTrak</strong>
                <span><?= htmlspecialchars($ctx['agencyName']) ?> · <?= htmlspecialchars($ctx['agencyCode']) ?></span>
            </div>
        </div>
        <nav class="agent-quick-nav" aria-label="Quick nav">
            <?php foreach (array_slice($nav, 0, 6) as $item): ?>
            <a href="<?= htmlspecialchars($item['href']) ?>" class="agent-quick-link<?= $active === $item['key'] ? ' is-active' : '' ?>" title="<?= htmlspecialchars($item['label']) ?>">
                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                <span><?= htmlspecialchars($item['label']) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="agent-top-user">
            <span><?= htmlspecialchars($ctx['userName']) ?></span>
            <a href="<?= htmlspecialchars($ctx['logoutUrl']) ?>" class="agent-logout" title="<?= htmlspecialchars(agent_t('logout', $locale)) ?>">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </header>
    <div class="agent-body-wrap">
        <aside class="agent-sidebar" id="agentSidebar">
            <nav class="agent-nav">
                <?php foreach ($nav as $item): ?>
                <a href="<?= htmlspecialchars($item['href']) ?>" class="agent-nav-link<?= $active === $item['key'] ? ' is-active' : '' ?>"<?= !empty($item['hotkey']) ? ' data-hotkey="' . htmlspecialchars($item['hotkey']) . '"' : '' ?>>
                    <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                    <span><?= htmlspecialchars($item['label']) ?></span>
                    <?php if (!empty($item['hotkey'])): ?>
                    <kbd class="agent-kbd"><?= htmlspecialchars($item['hotkey']) ?></kbd>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </nav>
        </aside>
        <main class="agent-main">
    <?php
}

function agent_render_shell_end(array $ctx, array $scripts = []): void
{
    $assets = $ctx['assetsPrefix'];
    $locale = $ctx['locale'];
    ?>
        </main>
    </div>
</div>
<div class="agent-toast" id="agentToast" hidden></div>
<script>
window.__AGENT__ = <?= json_encode([
    'locale' => $ctx['locale'],
    'apiUrl' => $ctx['apiUrl'],
    'parcelApiUrl' => $ctx['parcelApiUrl'],
    'customerApiUrl' => $ctx['customerApiUrl'],
    'agencyId' => $ctx['agencyId'],
    'agencyName' => $ctx['agencyName'],
    'labels' => [
        'loading' => agent_t('loading', $locale),
        'no_data' => agent_t('no_data', $locale),
        'save' => agent_t('save', $locale),
        'create' => agent_t('create', $locale),
        'parcel_created' => agent_t('parcel_created', $locale),
        'customer_registered' => agent_t('customer_registered', $locale),
    ],
], JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php colistrak_csrf_script($assets); ?>
<script src="<?= htmlspecialchars($assets) ?>js/agent-core.js"></script>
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

function agent_status_badge(string $status): string
{
    return match ($status) {
        'delivered', 'completed', 'active' => 'is-success',
        'in_transit', 'out_for_delivery', 'in_progress', 'scheduled' => 'is-info',
        'pending', 'received', 'processing', 'received_at_agency' => 'is-warn',
        'cancelled', 'returned', 'lost' => 'is-danger',
        default => 'is-muted',
    };
}
