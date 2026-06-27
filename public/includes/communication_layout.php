<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/Core/Auth.php';
require_once dirname(__DIR__, 2) . '/app/Services/Communication/CommSchema.php';
require_once dirname(__DIR__, 2) . '/app/Services/Communication/CommPermission.php';
require_once dirname(__DIR__, 2) . '/app/Services/Communication/CommAnalyticsService.php';
require_once dirname(__DIR__) . '/includes/theme.php';
require_once dirname(__DIR__) . '/includes/security_helpers.php';

use App\Services\Communication\CommAnalyticsService;
use App\Services\Communication\CommPermission;
use App\Services\Communication\CommSchema;

function comm_locale(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $locale = $_GET['lang'] ?? $_SESSION['locale'] ?? 'fr';

    return in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
}

/** @return array<string, mixed> */
function comm_page_init(): array
{
    $WEB_SECURITY = ['auth' => true, 'portal' => 'communication', 'no_cache' => true];
    require_once dirname(__DIR__) . '/_security_bootstrap.php';

    $db = Database::connect();
    CommSchema::ensureTables($db);

    $userId = (int) ($_SESSION['user_id'] ?? 0);
    $roleSlug = (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? '');
    $locale = comm_locale();

    return [
        'db' => $db,
        'userId' => $userId,
        'roleSlug' => $roleSlug,
        'agencyId' => isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null,
        'userName' => (string) ($_SESSION['name'] ?? 'User'),
        'locale' => $locale,
        'assetsPrefix' => Auth::url('assets/'),
        'apiBase' => Auth::url('api/v1/comm.php'),
        'authApi' => Auth::url('api/v1/auth.php'),
        'wsUrl' => $_ENV['COMM_WS_URL'] ?? 'ws://localhost:8090',
    ];
}

function comm_url(string $path = ''): string
{
    return Auth::url('communication/' . ltrim($path, '/'));
}

/** @return array<string, array<string, string>> */
function comm_translations(): array
{
    return [
        'fr' => [
            'comm_hub' => 'Centre de communication',
            'comm_dashboard' => 'Tableau de bord',
            'comm_chat' => 'Messagerie',
            'comm_calls' => 'Appels audio',
            'comm_video' => 'Visioconférence',
            'comm_contacts' => 'Annuaire',
            'comm_support' => 'Support client',
            'comm_history' => 'Historique',
            'comm_recordings' => 'Enregistrements',
            'comm_settings' => 'Paramètres',
            'comm_search' => 'Rechercher…',
            'comm_online' => 'En ligne',
            'comm_offline' => 'Hors ligne',
            'comm_no_threads' => 'Aucune conversation',
            'comm_select_thread' => 'Sélectionnez une conversation',
            'comm_placeholder' => 'Écrivez un message…',
            'comm_send' => 'Envoyer',
            'comm_loading' => 'Chargement…',
            'comm_error' => 'Erreur',
            'comm_coming_soon' => 'Bientôt disponible — Phase 2',
            'comm_dispatch' => 'Répartition',
            'comm_dispatch_inbox' => 'Inbox chauffeurs',
            'comm_dispatch_claim' => 'Prendre',
            'comm_dispatch_call' => 'Appeler',
            'comm_filter_all' => 'Tous',
            'comm_filter_unread' => 'Non lus',
            'comm_filter_today' => 'Aujourd\'hui',
            'comm_analytics' => 'Analytics',
            'comm_analytics_lead' => 'KPIs communication sur 7 jours',
            'comm_analytics_messages' => 'Messages (7j)',
            'comm_analytics_answered' => 'Appels répondus',
            'comm_analytics_missed' => 'Appels manqués',
            'comm_analytics_online' => 'Agents en ligne',
            'comm_analytics_volume' => 'Volume messages',
            'comm_analytics_calls' => 'Appels / jour',
            'comm_analytics_outcomes' => 'Résultats appels',
            'comm_analytics_agents' => 'Top agents',
            'comm_sla' => 'SLA',
            'comm_sla_healthy' => 'Tous les indicateurs SLA sont dans les limites',
            'comm_sla_disabled' => 'Surveillance SLA désactivée dans les paramètres admin',
            'comm_export_csv' => 'Exporter CSV',
            'comm_export_pdf' => 'Imprimer / PDF',
            'comm_unread' => 'Non lus',
            'comm_active_threads' => 'Conversations actives',
            'comm_notifications' => 'Notifications',
            'comm_dash_lead' => 'Vue d\'ensemble de votre activité communication',
            'comm_dash_refresh' => 'Actualiser',
            'comm_dash_updated' => 'Mis à jour à',
            'comm_dash_quick_actions' => 'Actions rapides',
            'comm_dash_view_all' => 'Tout voir',
            'comm_dash_recent_calls' => 'Appels récents',
            'comm_dash_dispatch_pending' => 'Dispatch non lus',
            'comm_no_notifications' => 'Aucune notification',
            'comm_no_calls' => 'Aucun appel récent',
            'comm_notif_new_message' => 'Nouveau message',
            'comm_notif_incoming_call' => 'Appel entrant',
            'comm_notif_missed_call' => 'Appel manqué',
            'comm_notif_voice_note' => 'Message vocal',
            'comm_notif_video_invite' => 'Invitation visio',
            'comm_notif_mention' => 'Mention',
            'comm_call_incoming' => 'Appel entrant',
            'comm_call_active' => 'En communication',
            'comm_call_answer' => 'Répondre',
            'comm_call_reject' => 'Refuser',
            'comm_call_end' => 'Raccrocher',
            'comm_call_mute' => 'Muet',
            'comm_call_hold' => 'Mettre en attente',
            'comm_call_dial' => 'Composer',
            'comm_call_connecting' => 'Connexion…',
            'comm_call_quality' => 'Qualité',
            'comm_support_queue' => 'File d\'attente',
            'comm_support_callbacks' => 'Rappels chauffeurs',
            'comm_support_tickets' => 'Tickets',
            'comm_support_new_ticket' => 'Créer un ticket',
            'comm_support_claim' => 'Prendre en charge',
            'comm_call_history' => 'Historique des appels',
            'comm_video_camera' => 'Caméra',
            'comm_video_fullscreen' => 'Plein écran',
            'comm_video_screenshare' => 'Partage d\'écran',
            'comm_video_start' => 'Démarrer visio',
            'comm_conferences' => 'Conférences',
            'comm_conference_create' => 'Créer une réunion',
            'comm_conference_join' => 'Rejoindre',
            'comm_conference_leave' => 'Quitter',
            'comm_conference_title' => 'Titre de la réunion',
            'comm_conference_active' => 'Réunions actives',
            'comm_conference_participants' => 'Participants',
            'comm_queue_agents' => 'Agents',
            'comm_queue_take_next' => 'Prendre le suivant',
            'comm_queue_status_available' => 'Disponible',
            'comm_queue_status_busy' => 'Occupé',
            'comm_queue_status_away' => 'Absent',
            'comm_recording' => 'Enregistrement',
            'comm_no_recordings' => 'Aucun enregistrement',
            'comm_play' => 'Lire',
            'logout' => 'Déconnexion',
            'back_admin' => 'Console admin',
            'back_branch' => 'Portail succursale',
            'back_agent' => 'Guichet agent',
            'back_cashier' => 'Caisse',
            'back_warehouse' => 'Entrepôt',
        ],
        'en' => [
            'comm_hub' => 'Communication Center',
            'comm_dashboard' => 'Dashboard',
            'comm_chat' => 'Messaging',
            'comm_calls' => 'Audio calls',
            'comm_video' => 'Video calls',
            'comm_contacts' => 'Directory',
            'comm_support' => 'Customer support',
            'comm_history' => 'Call history',
            'comm_recordings' => 'Recordings',
            'comm_settings' => 'Settings',
            'comm_search' => 'Search…',
            'comm_online' => 'Online',
            'comm_offline' => 'Offline',
            'comm_no_threads' => 'No conversations',
            'comm_select_thread' => 'Select a conversation',
            'comm_placeholder' => 'Type a message…',
            'comm_send' => 'Send',
            'comm_loading' => 'Loading…',
            'comm_error' => 'Error',
            'comm_coming_soon' => 'Coming soon — Phase 2',
            'comm_dispatch' => 'Dispatch',
            'comm_dispatch_inbox' => 'Driver inbox',
            'comm_dispatch_claim' => 'Claim',
            'comm_dispatch_call' => 'Call',
            'comm_filter_all' => 'All',
            'comm_filter_unread' => 'Unread',
            'comm_filter_today' => 'Today',
            'comm_analytics' => 'Analytics',
            'comm_analytics_lead' => 'Communication KPIs — last 7 days',
            'comm_analytics_messages' => 'Messages (7d)',
            'comm_analytics_answered' => 'Answered calls',
            'comm_analytics_missed' => 'Missed calls',
            'comm_analytics_online' => 'Agents online',
            'comm_analytics_volume' => 'Message volume',
            'comm_analytics_calls' => 'Calls / day',
            'comm_analytics_outcomes' => 'Call outcomes',
            'comm_analytics_agents' => 'Top agents',
            'comm_sla' => 'SLA',
            'comm_sla_healthy' => 'All SLA indicators are within limits',
            'comm_sla_disabled' => 'SLA monitoring disabled in admin settings',
            'comm_export_csv' => 'Export CSV',
            'comm_export_pdf' => 'Print / PDF',
            'comm_unread' => 'Unread',
            'comm_active_threads' => 'Active conversations',
            'comm_notifications' => 'Notifications',
            'comm_dash_lead' => 'Overview of your communication activity',
            'comm_dash_refresh' => 'Refresh',
            'comm_dash_updated' => 'Updated at',
            'comm_dash_quick_actions' => 'Quick actions',
            'comm_dash_view_all' => 'View all',
            'comm_dash_recent_calls' => 'Recent calls',
            'comm_dash_dispatch_pending' => 'Unread dispatch',
            'comm_no_notifications' => 'No notifications',
            'comm_no_calls' => 'No recent calls',
            'comm_notif_new_message' => 'New message',
            'comm_notif_incoming_call' => 'Incoming call',
            'comm_notif_missed_call' => 'Missed call',
            'comm_notif_voice_note' => 'Voice note',
            'comm_notif_video_invite' => 'Video invite',
            'comm_notif_mention' => 'Mention',
            'comm_call_incoming' => 'Incoming call',
            'comm_call_active' => 'On call',
            'comm_call_answer' => 'Answer',
            'comm_call_reject' => 'Decline',
            'comm_call_end' => 'Hang up',
            'comm_call_mute' => 'Mute',
            'comm_call_hold' => 'Hold',
            'comm_call_dial' => 'Dial',
            'comm_call_connecting' => 'Connecting…',
            'comm_call_quality' => 'Quality',
            'comm_support_queue' => 'Queue',
            'comm_support_callbacks' => 'Driver callbacks',
            'comm_support_tickets' => 'Tickets',
            'comm_support_new_ticket' => 'Create ticket',
            'comm_support_claim' => 'Claim',
            'comm_call_history' => 'Call history',
            'comm_video_camera' => 'Camera',
            'comm_video_fullscreen' => 'Fullscreen',
            'comm_video_screenshare' => 'Screen share',
            'comm_video_start' => 'Start video call',
            'comm_conferences' => 'Conferences',
            'comm_conference_create' => 'Create meeting',
            'comm_conference_join' => 'Join',
            'comm_conference_leave' => 'Leave',
            'comm_conference_title' => 'Meeting title',
            'comm_conference_active' => 'Active meetings',
            'comm_conference_participants' => 'Participants',
            'comm_queue_agents' => 'Agents',
            'comm_queue_take_next' => 'Take next',
            'comm_queue_status_available' => 'Available',
            'comm_queue_status_busy' => 'Busy',
            'comm_queue_status_away' => 'Away',
            'comm_recording' => 'Recording',
            'comm_no_recordings' => 'No recordings',
            'comm_play' => 'Play',
            'logout' => 'Logout',
            'back_admin' => 'Admin console',
            'back_branch' => 'Branch portal',
            'back_agent' => 'Agent desk',
            'back_cashier' => 'Cashier desk',
            'back_warehouse' => 'Warehouse',
        ],
    ];
}

function comm_t(string $key, string $locale): string
{
    $all = comm_translations();

    return $all[$locale][$key] ?? $all['fr'][$key] ?? $key;
}

function comm_render_head(string $title, array $ctx, array $extraCss = []): void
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
    <title><?= htmlspecialchars($title) ?> — ColisTrak UCC</title>
    <?php colistrak_theme_inline_script(); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($assets) ?>css/communication.css">
    <?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($css) ?>">
    <?php endforeach; ?>
</head>
<body class="ucc-body">
    <?php
}

function comm_render_shell_start(string $active, array $ctx): void
{
    $locale = $ctx['locale'];
    $nav = [
        'dashboard' => ['icon' => 'fa-gauge-high', 'label' => comm_t('comm_dashboard', $locale), 'href' => 'dashboard.php'],
        'chat' => ['icon' => 'fa-comments', 'label' => comm_t('comm_chat', $locale), 'href' => 'chat.php'],
    ];
    if (CommPermission::canViewAllThreads($ctx['db'], $ctx['userId'], $ctx['roleSlug'])) {
        $nav['dispatch_inbox'] = ['icon' => 'fa-inbox', 'label' => comm_t('comm_dispatch_inbox', $locale), 'href' => 'dispatch_inbox.php'];
    }
    if (CommAnalyticsService::canViewAnalytics($ctx['db'], $ctx['userId'], $ctx['roleSlug'])) {
        $nav['analytics'] = ['icon' => 'fa-chart-line', 'label' => comm_t('comm_analytics', $locale), 'href' => 'analytics.php'];
    }
    $nav += [
        'calls' => ['icon' => 'fa-phone', 'label' => comm_t('comm_calls', $locale), 'href' => 'calls.php'],
        'video_calls' => ['icon' => 'fa-video', 'label' => comm_t('comm_video', $locale), 'href' => 'video_calls.php'],
        'conferences' => ['icon' => 'fa-users-rectangle', 'label' => comm_t('comm_conferences', $locale), 'href' => 'conferences.php'],
        'contacts' => ['icon' => 'fa-address-book', 'label' => comm_t('comm_contacts', $locale), 'href' => 'contacts.php'],
        'support' => ['icon' => 'fa-headset', 'label' => comm_t('comm_support', $locale), 'href' => 'support.php'],
        'call_history' => ['icon' => 'fa-clock-rotate-left', 'label' => comm_t('comm_history', $locale), 'href' => 'call_history.php'],
        'recordings' => ['icon' => 'fa-circle-play', 'label' => comm_t('comm_recordings', $locale), 'href' => 'recordings.php'],
        'settings' => ['icon' => 'fa-gear', 'label' => comm_t('comm_settings', $locale), 'href' => 'settings.php'],
    ];
    $isDriver = in_array($ctx['roleSlug'], ['chauffeur', 'driver'], true);
    $isBranchManager = $ctx['roleSlug'] === 'branch_manager';
    $isAgent = in_array($ctx['roleSlug'], ['agent', 'receptionist'], true);
    $isCashier = in_array($ctx['roleSlug'], ['cashier', 'caissier'], true);
    $isWarehouse = $ctx['roleSlug'] === 'magasinier';
    if ($isDriver) {
        $backUrl = Auth::url('driver/dashboard.php');
        $backLabel = comm_t('comm_hub', $locale);
    } elseif ($isBranchManager) {
        $backUrl = Auth::url('branch/dashboard.php');
        $backLabel = comm_t('back_branch', $locale);
    } elseif ($isCashier) {
        $backUrl = Auth::url('cashier/dashboard.php');
        $backLabel = comm_t('back_cashier', $locale);
    } elseif ($isWarehouse) {
        $backUrl = Auth::url('warehouse/dashboard.php');
        $backLabel = comm_t('back_warehouse', $locale);
    } elseif ($isAgent) {
        $backUrl = Auth::url('agent/dashboard.php');
        $backLabel = comm_t('back_agent', $locale);
    } else {
        $backUrl = Auth::url('admin/dashboard.php');
        $backLabel = comm_t('back_admin', $locale);
    }
    ?>
<div class="ucc-app">
    <aside class="ucc-sidebar" id="uccSidebar">
        <div class="ucc-brand">
            <span class="ucc-brand-mark"><i class="fa-solid fa-tower-broadcast"></i></span>
            <div>
                <strong>ColisTrak</strong>
                <span><?= htmlspecialchars(comm_t('comm_hub', $locale)) ?></span>
            </div>
        </div>
        <nav class="ucc-nav">
            <?php foreach ($nav as $key => $item): ?>
            <a href="<?= htmlspecialchars($item['href']) ?>" class="ucc-nav-link<?= $active === $key ? ' is-active' : '' ?>">
                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                <span><?= htmlspecialchars($item['label']) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="ucc-sidebar-foot">
            <a href="<?= htmlspecialchars($backUrl) ?>" class="ucc-nav-link ucc-back-link">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= htmlspecialchars($backLabel) ?></span>
            </a>
            <a href="<?= htmlspecialchars(Auth::url('logout.php')) ?>" class="ucc-nav-link">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span><?= htmlspecialchars(comm_t('logout', $locale)) ?></span>
            </a>
        </div>
    </aside>
    <div class="ucc-main">
    <?php
}

function comm_render_call_overlay(string $locale): void
{
    ?>
<audio id="uccRemoteAudio" autoplay playsinline hidden></audio>
<div class="ucc-call-overlay" id="uccCallOverlay" hidden>
    <div class="ucc-call-card" id="uccCallCard">
        <div class="ucc-call-video-wrap" id="uccCallVideoWrap" hidden>
            <video id="uccRemoteVideo" class="ucc-remote-video" autoplay playsinline></video>
            <video id="uccLocalVideo" class="ucc-local-video" autoplay playsinline muted></video>
        </div>
        <div class="ucc-call-avatar" id="uccCallAvatar"><i class="fa-solid fa-user"></i></div>
        <h2 id="uccCallPeerName">—</h2>
        <p class="ucc-call-status" id="uccCallStatus"><?= htmlspecialchars(comm_t('comm_call_connecting', $locale)) ?></p>
        <p class="ucc-call-timer" id="uccCallTimer" hidden>0:00</p>
        <div class="ucc-call-actions" id="uccCallActionsIncoming" hidden>
            <button type="button" class="ucc-call-btn is-reject" id="uccCallReject" title="<?= htmlspecialchars(comm_t('comm_call_reject', $locale)) ?>">
                <i class="fa-solid fa-phone-slash"></i>
            </button>
            <button type="button" class="ucc-call-btn is-answer" id="uccCallAnswer" title="<?= htmlspecialchars(comm_t('comm_call_answer', $locale)) ?>">
                <i class="fa-solid fa-phone"></i>
            </button>
        </div>
        <div class="ucc-call-actions" id="uccCallActionsActive" hidden>
            <button type="button" class="ucc-call-btn is-mute" id="uccCallMute" title="<?= htmlspecialchars(comm_t('comm_call_mute', $locale)) ?>">
                <i class="fa-solid fa-microphone"></i>
            </button>
            <button type="button" class="ucc-call-btn is-camera" id="uccCallCamera" hidden title="<?= htmlspecialchars(comm_t('comm_video_camera', $locale)) ?>">
                <i class="fa-solid fa-video"></i>
            </button>
            <button type="button" class="ucc-call-btn is-fullscreen" id="uccCallFullscreen" hidden title="<?= htmlspecialchars(comm_t('comm_video_fullscreen', $locale)) ?>">
                <i class="fa-solid fa-expand"></i>
            </button>
            <button type="button" class="ucc-call-btn is-screenshare" id="uccCallScreenshare" hidden title="<?= htmlspecialchars(comm_t('comm_video_screenshare', $locale)) ?>">
                <i class="fa-solid fa-display"></i>
            </button>
            <button type="button" class="ucc-call-btn is-hold" id="uccCallHold" title="<?= htmlspecialchars(comm_t('comm_call_hold', $locale)) ?>">
                <i class="fa-solid fa-pause"></i>
            </button>
            <span class="ucc-rec-indicator" id="uccRecIndicator" hidden><i class="fa-solid fa-circle"></i> REC</span>
            <button type="button" class="ucc-call-btn is-end" id="uccCallEnd" title="<?= htmlspecialchars(comm_t('comm_call_end', $locale)) ?>">
                <i class="fa-solid fa-phone-slash"></i>
            </button>
        </div>
    </div>
</div>
    <?php
}

function comm_render_shell_end(array $ctx, array $scripts = []): void
{
    $assets = $ctx['assetsPrefix'];
    $locale = $ctx['locale'];
    comm_render_call_overlay($locale);
    ?>
    </div>
</div>
<?php colistrak_csrf_script($assets); ?>
<script src="<?= htmlspecialchars($assets) ?>js/communication/core.js"></script>
<script src="<?= htmlspecialchars($assets) ?>js/communication/webrtc.js"></script>
<script src="<?= htmlspecialchars($assets) ?>js/communication/call-ui.js"></script>
<?php foreach ($scripts as $script): ?>
<script src="<?= htmlspecialchars($assets) ?>js/communication/<?= htmlspecialchars($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
    <?php
}
