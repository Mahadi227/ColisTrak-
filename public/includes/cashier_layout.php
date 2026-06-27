<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/Core/Auth.php';
require_once dirname(__DIR__, 2) . '/app/Services/CashierPortalService.php';
require_once __DIR__ . '/theme.php';
require_once __DIR__ . '/security_helpers.php';

use App\Services\CashierPortalService;

function cashier_locale(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $locale = $_GET['lang'] ?? $_SESSION['locale'] ?? 'fr';

    return in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
}

/** @return array<string, array<string, string>> */
function cashier_translations(): array
{
    return [
        'fr' => [
            'portal_title' => 'Caisse',
            'cashier_role' => 'Caissier',
            'dashboard' => 'Tableau de bord',
            'receive_payments' => 'Encaisser',
            'receipts' => 'Reçus',
            'invoices' => 'Factures',
            'payment_history' => 'Historique paiements',
            'refund_requests' => 'Demandes remboursement',
            'cash_register' => 'Caisse enregistreuse',
            'daily_closing' => 'Clôture journalière',
            'reports' => 'Rapports',
            'communication' => 'Communication',
            'notifications' => 'Notifications',
            'logout' => 'Déconnexion',
            'loading' => 'Chargement…',
            'search' => 'Rechercher…',
            'no_data' => 'Aucune donnée.',
            'save' => 'Enregistrer',
            'print' => 'Imprimer',
            'today' => 'Aujourd\'hui',
            'amount' => 'Montant',
            'method' => 'Mode de paiement',
            'reference' => 'Référence',
            'tracking' => 'N° colis',
            'collected_today' => 'Encaissé aujourd\'hui',
            'payments_today' => 'Paiements du jour',
            'cash_today' => 'Espèces du jour',
            'pending_refunds' => 'Remboursements en attente',
            'unpaid_parcels' => 'Colis impayés',
            'quick_actions' => 'Actions rapides',
            'access_denied' => 'Accès réservé aux caissiers.',
            'no_agency' => 'Aucune agence assignée.',
            'open_comm' => 'Ouvrir communication',
            'cash' => 'Espèces',
            'mobile_money' => 'Mobile money',
            'card' => 'Carte',
            'bank_transfer' => 'Virement',
            'receive' => 'Encaisser',
            'generate' => 'Générer',
            'payment_received' => 'Paiement enregistré',
            'open_register' => 'Ouvrir la caisse',
            'close_register' => 'Clôturer la caisse',
            'opening_float' => 'Fond de caisse',
            'closing_cash' => 'Espèces comptées',
            'expected' => 'Attendu',
            'variance' => 'Écart',
            'reason' => 'Motif',
            'status' => 'Statut',
            'hotkey_pay' => 'P — Encaisser',
            'hotkey_history' => 'H — Historique',
            'parcel_readonly' => 'Consultation colis uniquement — pas de modification livraison',
        ],
        'en' => [
            'portal_title' => 'Cashier Desk',
            'cashier_role' => 'Cashier',
            'dashboard' => 'Dashboard',
            'receive_payments' => 'Receive Payments',
            'receipts' => 'Receipts',
            'invoices' => 'Invoices',
            'payment_history' => 'Payment History',
            'refund_requests' => 'Refund Requests',
            'cash_register' => 'Cash Register',
            'daily_closing' => 'Daily Closing',
            'reports' => 'Reports',
            'communication' => 'Communication',
            'notifications' => 'Notifications',
            'logout' => 'Log out',
            'loading' => 'Loading…',
            'search' => 'Search…',
            'no_data' => 'No data.',
            'save' => 'Save',
            'print' => 'Print',
            'today' => 'Today',
            'amount' => 'Amount',
            'method' => 'Payment method',
            'reference' => 'Reference',
            'tracking' => 'Parcel #',
            'collected_today' => 'Collected today',
            'payments_today' => 'Payments today',
            'cash_today' => 'Cash today',
            'pending_refunds' => 'Pending refunds',
            'unpaid_parcels' => 'Unpaid parcels',
            'quick_actions' => 'Quick actions',
            'access_denied' => 'Access restricted to cashiers.',
            'no_agency' => 'No agency assigned.',
            'open_comm' => 'Open communication',
            'cash' => 'Cash',
            'mobile_money' => 'Mobile money',
            'card' => 'Card',
            'bank_transfer' => 'Bank transfer',
            'receive' => 'Receive payment',
            'generate' => 'Generate',
            'payment_received' => 'Payment recorded',
            'open_register' => 'Open register',
            'close_register' => 'Close register',
            'opening_float' => 'Opening float',
            'closing_cash' => 'Cash counted',
            'expected' => 'Expected',
            'variance' => 'Variance',
            'reason' => 'Reason',
            'status' => 'Status',
            'hotkey_pay' => 'P — Receive payment',
            'hotkey_history' => 'H — History',
            'parcel_readonly' => 'Parcel lookup only — no delivery changes',
        ],
    ];
}

function cashier_t(string $key, string $locale): string
{
    $all = cashier_translations();

    return $all[$locale][$key] ?? $all['fr'][$key] ?? $key;
}

/** @return array<string, mixed> */
function cashier_page_init(): array
{
    $WEB_SECURITY = ['auth' => true, 'portal' => 'cashier', 'no_cache' => true];
    require_once dirname(__DIR__) . '/_security_bootstrap.php';

    $db = Database::connect();
    CashierPortalService::ensureTables($db);

    $roleSlug = (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? '');
    $locale = cashier_locale();
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;

    if ($agencyId <= 0) {
        http_response_code(403);
        die(cashier_t('no_agency', $locale));
    }

    $ctx = CashierPortalService::resolveAgencyContext($db, $agencyId);
    if ($ctx === null) {
        http_response_code(403);
        die(cashier_t('no_agency', $locale));
    }

    $agency = $ctx['agency'];

    return [
        'db' => $db,
        'locale' => $locale,
        'userId' => (int) ($_SESSION['user_id'] ?? 0),
        'userName' => (string) ($_SESSION['name'] ?? 'Cashier'),
        'roleSlug' => $roleSlug,
        'agencyId' => $agencyId,
        'agency' => $agency,
        'agencyName' => (string) ($agency['name'] ?? ''),
        'agencyCode' => (string) ($agency['code'] ?? ''),
        'assetsPrefix' => Auth::url('assets/'),
        'apiUrl' => Auth::url('api/cashier_manager.php'),
        'commUrl' => Auth::url('communication/dashboard.php'),
        'logoutUrl' => Auth::url('logout.php'),
    ];
}

function cashier_url(string $path = ''): string
{
    return Auth::url('cashier/' . ltrim($path, '/'));
}

/** @return list<array{key: string, icon: string, label: string, href: string, hotkey?: string}> */
function cashier_nav_items(string $locale): array
{
    return [
        ['key' => 'dashboard', 'icon' => 'fa-gauge-high', 'label' => cashier_t('dashboard', $locale), 'href' => 'dashboard.php'],
        ['key' => 'receive_payments', 'icon' => 'fa-hand-holding-dollar', 'label' => cashier_t('receive_payments', $locale), 'href' => 'receive_payments.php', 'hotkey' => 'P'],
        ['key' => 'receipts', 'icon' => 'fa-receipt', 'label' => cashier_t('receipts', $locale), 'href' => 'receipts.php'],
        ['key' => 'invoices', 'icon' => 'fa-file-invoice-dollar', 'label' => cashier_t('invoices', $locale), 'href' => 'invoices.php'],
        ['key' => 'payment_history', 'icon' => 'fa-clock-rotate-left', 'label' => cashier_t('payment_history', $locale), 'href' => 'payment_history.php', 'hotkey' => 'H'],
        ['key' => 'refund_requests', 'icon' => 'fa-rotate-left', 'label' => cashier_t('refund_requests', $locale), 'href' => 'refund_requests.php'],
        ['key' => 'cash_register', 'icon' => 'fa-cash-register', 'label' => cashier_t('cash_register', $locale), 'href' => 'cash_register.php'],
        ['key' => 'daily_closing', 'icon' => 'fa-door-closed', 'label' => cashier_t('daily_closing', $locale), 'href' => 'daily_closing.php'],
        ['key' => 'reports', 'icon' => 'fa-chart-pie', 'label' => cashier_t('reports', $locale), 'href' => 'reports.php'],
        ['key' => 'communication', 'icon' => 'fa-tower-broadcast', 'label' => cashier_t('communication', $locale), 'href' => 'communication.php'],
        ['key' => 'notifications', 'icon' => 'fa-bell', 'label' => cashier_t('notifications', $locale), 'href' => 'notifications.php'],
    ];
}

function cashier_render_head(string $title, array $ctx, array $extraCss = []): void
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
    <title><?= htmlspecialchars($title) ?> — ColisTrak Cashier</title>
    <?php colistrak_theme_inline_script(); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($assets) ?>css/cashier.css">
    <?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($css) ?>">
    <?php endforeach; ?>
</head>
<body class="cashier-body">
    <?php
}

function cashier_render_shell_start(string $active, array $ctx): void
{
    $locale = $ctx['locale'];
    $nav = cashier_nav_items($locale);
    ?>
<div class="cashier-app">
    <header class="cashier-top">
        <div class="cashier-brand">
            <span class="cashier-mark"><i class="fa-solid fa-cash-register"></i></span>
            <div>
                <strong>ColisTrak</strong>
                <span><?= htmlspecialchars($ctx['agencyName']) ?></span>
            </div>
        </div>
        <nav class="cashier-quick-nav">
            <?php foreach (array_slice($nav, 0, 5) as $item): ?>
            <a href="<?= htmlspecialchars($item['href']) ?>" class="cashier-quick-link<?= $active === $item['key'] ? ' is-active' : '' ?>">
                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                <span><?= htmlspecialchars($item['label']) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="cashier-user">
            <span><?= htmlspecialchars($ctx['userName']) ?></span>
            <a href="<?= htmlspecialchars($ctx['logoutUrl']) ?>"><i class="fa-solid fa-right-from-bracket"></i></a>
        </div>
    </header>
    <div class="cashier-wrap">
        <aside class="cashier-sidebar">
            <nav class="cashier-nav">
                <?php foreach ($nav as $item): ?>
                <a href="<?= htmlspecialchars($item['href']) ?>" class="cashier-nav-link<?= $active === $item['key'] ? ' is-active' : '' ?>">
                    <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                    <span><?= htmlspecialchars($item['label']) ?></span>
                    <?php if (!empty($item['hotkey'])): ?><kbd><?= htmlspecialchars($item['hotkey']) ?></kbd><?php endif; ?>
                </a>
                <?php endforeach; ?>
            </nav>
            <p class="cashier-policy"><?= htmlspecialchars(cashier_t('parcel_readonly', $locale)) ?></p>
        </aside>
        <div class="cashier-main">
    <?php
}

function cashier_render_shell_end(array $ctx, array $scripts = []): void
{
    $assets = $ctx['assetsPrefix'];
    $locale = $ctx['locale'];
    ?>
        </div>
    </div>
</div>
<div class="cashier-toast" id="cashierToast" hidden></div>
<script>
window.__CASHIER__ = <?= json_encode([
    'locale' => $ctx['locale'],
    'apiUrl' => $ctx['apiUrl'],
    'agencyId' => $ctx['agencyId'],
    'agencyName' => $ctx['agencyName'],
    'labels' => [
        'loading' => cashier_t('loading', $locale),
        'no_data' => cashier_t('no_data', $locale),
        'payment_received' => cashier_t('payment_received', $locale),
    ],
], JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php colistrak_csrf_script($assets); ?>
<script src="<?= htmlspecialchars($assets) ?>js/cashier-core.js"></script>
<?php foreach ($scripts as $script):
    $src = (str_starts_with($script, 'http://') || str_starts_with($script, 'https://'))
        ? $script : $assets . 'js/' . ltrim($script, '/');
?>
<script src="<?= htmlspecialchars($src) ?>"></script>
<?php endforeach; ?>
<script src="<?= htmlspecialchars($assets) ?>js/theme.js"></script>
</body>
</html>
    <?php
}

function cashier_money(float $amount, string $locale = 'fr'): string
{
    return number_format($amount, 0, ',', ' ') . ($locale === 'fr' ? ' FCFA' : ' XOF');
}
