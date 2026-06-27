<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/Core/Auth.php';
require_once __DIR__ . '/theme.php';
require_once __DIR__ . '/security_helpers.php';

function driver_locale(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $locale = $_GET['lang'] ?? $_SESSION['locale'] ?? 'fr';
    if (!in_array($locale, ['fr', 'en'], true)) {
        $locale = 'fr';
    }
    $_SESSION['locale'] = $locale;
    return $locale;
}

/** @return array<string, array<string, string>> */
function driver_translations(): array
{
    return [
        'fr' => [
            'app_name' => 'ColisTrak',
            'gps_connecting' => 'Connexion…',
            'gps_live' => 'GPS actif',
            'gps_denied' => 'GPS refusé',
            'gps_offline' => 'Hors ligne',
            'nav_home' => 'Accueil',
            'nav_deliveries' => 'Livraisons',
            'nav_scan' => 'Scanner',
            'nav_route' => 'Trajet',
            'nav_more' => 'Profil',
            'back' => 'Retour',
            'today' => 'Aujourd\'hui',
            'start_navigation' => 'Lancer la navigation',
            'view_all' => 'Tout voir',
            'no_data' => 'Aucune donnée pour le moment.',
            'loading' => 'Chargement…',
            'logout' => 'Déconnexion',
            'dashboard_title' => 'Ma tournée',
            'dashboard_subtitle' => 'Votre journée en un coup d\'œil',
            'deliveries_done' => 'Livrés',
            'deliveries_remaining' => 'Restants',
            'active_mission' => 'Mission en cours',
            'no_active_mission' => 'Aucune mission active',
            'quick_scan' => 'Scanner un colis',
            'quick_proof' => 'Preuve de livraison',
            'quick_navigate' => 'Navigation',
            'next_stop' => 'Prochain arrêt',
            'parcels_loaded' => 'colis chargés',
            'profile_title' => 'Mon profil',
            'notifications_title' => 'Notifications',
            'notifications_subtitle' => 'Alertes mission, livraisons et messages opérationnels',
            'notifications_loading' => 'Chargement…',
            'notifications_error' => 'Impossible de charger les notifications',
            'notifications_empty' => 'Aucune notification pour le moment',
            'notifications_mark_read' => 'Marquer comme lu',
            'notifications_mark_unread' => 'Marquer comme non lu',
            'notifications_mark_all_read' => 'Tout marquer comme lu',
            'notifications_filter_all' => 'Toutes',
            'notifications_filter_unread' => 'Non lues',
            'notifications_filter_mission' => 'Missions',
            'notifications_filter_parcel' => 'Colis',
            'notifications_filter_system' => 'Système',
            'notifications_kpi_total' => 'Total',
            'notifications_kpi_unread' => 'Non lues',
            'notifications_kpi_today' => 'Aujourd\'hui',
            'notifications_kpi_missions' => 'Missions',
            'notifications_search_placeholder' => 'Rechercher une alerte…',
            'notifications_group_today' => 'Aujourd\'hui',
            'notifications_group_yesterday' => 'Hier',
            'notifications_group_older' => 'Plus ancien',
            'notifications_detail_title' => 'Détail',
            'notifications_view_related' => 'Voir le détail',
            'notifications_received_at' => 'Reçue le',
            'notifications_read_at' => 'Lue le',
            'notifications_type_parcel' => 'Colis',
            'notifications_type_mission' => 'Mission',
            'notifications_type_system' => 'Système',
            'notifications_relative_now' => 'À l\'instant',
            'notifications_relative_minutes' => 'Il y a %d min',
            'notifications_relative_hours' => 'Il y a %d h',
            'notifications_relative_days' => 'Il y a %d j',
            'notifications_refresh' => 'Actualiser',
            'notifications_module_missing' => 'Le module notifications n\'est pas encore installé en base.',
            'cancel' => 'Fermer',
            'schedule_title' => 'Planning',
            'schedule_subtitle' => 'Vos missions à venir et l\'historique récent',
            'schedule_stats_upcoming' => 'À venir',
            'schedule_stats_active' => 'En cours',
            'schedule_stats_done' => 'Terminées',
            'schedule_filter_all' => 'Toutes',
            'schedule_filter_upcoming' => 'Planifiées',
            'schedule_filter_active' => 'Actives',
            'schedule_filter_done' => 'Terminées',
            'schedule_start_mission' => 'Démarrer la mission',
            'schedule_empty' => 'Aucune mission planifiée',
            'schedule_empty_hint' => 'Vos prochaines tournées apparaîtront ici dès qu\'elles seront assignées.',
            'schedule_section_active' => 'Mission en cours',
            'schedule_section_list' => 'Missions',
            'schedule_parcels' => 'Colis',
            'schedule_departure' => 'Départ',
            'schedule_view_map' => 'Carte',
            'schedule_view_route' => 'Tournée',
            'earnings_title' => 'Gains',
            'earnings_subtitle' => 'Commissions sur vos livraisons et missions terminées',
            'earnings_month_total' => 'Gains du mois',
            'earnings_stats_today' => 'Aujourd\'hui',
            'earnings_stats_week' => '7 jours',
            'earnings_stats_month' => 'Ce mois',
            'earnings_stats_total' => 'Total',
            'earnings_deliveries' => 'livraisons',
            'earnings_missions' => 'missions',
            'earnings_filter_week' => '7 jours',
            'earnings_filter_month' => 'Ce mois',
            'earnings_filter_all' => 'Tout',
            'earnings_section_chart' => '7 derniers jours',
            'earnings_section_list' => 'Historique',
            'earnings_type_delivery' => 'Livraison',
            'earnings_type_mission' => 'Mission',
            'earnings_empty' => 'Aucun gain enregistré',
            'earnings_empty_hint' => 'Vos commissions apparaîtront ici après vos livraisons confirmées.',
            'earnings_rates_note' => 'Estimation : %d %c par livraison · %m %c par mission terminée.',
            'earnings_view_details' => 'Voir le colis',
            'settings_title' => 'Paramètres',
            'deliveries_assigned' => 'Assignées',
            'deliveries_active' => 'En cours',
            'deliveries_active_subtitle' => 'Colis en livraison sur votre tournée',
            'deliveries_active_next' => 'Prochaine livraison',
            'deliveries_active_search' => 'Rechercher un colis ou destinataire…',
            'deliveries_active_empty' => 'Aucune livraison en cours',
            'deliveries_active_empty_hint' => 'Passez un colis en livraison ou consultez les colis assignés.',
            'deliveries_active_with_address' => 'Avec adresse',
            'deliveries_active_callable' => 'Appel possible',
            'deliveries_active_queue' => 'File de livraison',
            'deliveries_active_assigned_cta' => '%d colis assignés — passez-les en livraison',
            'deliveries_call' => 'Appeler',
            'deliveries_navigate' => 'Naviguer',
            'deliveries_proof_short' => 'Preuve',
            'deliveries_view_details' => 'Voir le détail',
            'deliveries_mission_ref' => 'Mission',
            'deliveries_completed' => 'Terminées',
            'deliveries_completed_subtitle' => 'Historique de vos livraisons confirmées',
            'deliveries_completed_queue' => 'Livraisons terminées',
            'deliveries_completed_empty' => 'Aucune livraison terminée',
            'deliveries_completed_empty_hint' => 'Les colis livrés apparaîtront ici avec la date de confirmation.',
            'deliveries_completed_today' => 'aujourd\'hui',
            'deliveries_completed_week' => '7 jours',
            'deliveries_failed_subtitle' => 'Colis retournés, annulés ou perdus',
            'deliveries_failed_queue' => 'Incidents de livraison',
            'deliveries_failed_empty' => 'Aucune livraison échouée',
            'deliveries_failed_empty_hint' => 'Bonne nouvelle — aucun incident sur vos tournées.',
            'deliveries_failed_returned' => 'retours',
            'deliveries_failed_cancelled' => 'annulés',
            'deliveries_failed_lost' => 'perdus',
            'deliveries_failed' => 'Échouées',
            'deliveries_details' => 'Détail livraison',
            'deliveries_proof' => 'Preuve de livraison',
            'parcels_pickup' => 'Collecte',
            'parcels_scan' => 'Scanner',
            'parcels_update' => 'Mettre à jour',
            'parcels_history' => 'Historique colis',
            'routes_today' => 'Tournée du jour',
            'route_today_subtitle' => 'Vos arrêts et la progression du jour',
            'route_stats_delivered' => 'Livrés',
            'route_stats_remaining' => 'Restants',
            'route_stats_total' => 'Colis',
            'route_progress' => 'Progression',
            'route_filter_all' => 'Tous',
            'route_filter_pending' => 'À faire',
            'route_filter_done' => 'Terminés',
            'route_section_stops' => 'Arrêts de livraison',
            'route_empty_stops' => 'Aucun colis sur cette tournée',
            'route_view_schedule' => 'Voir le planning',
            'routes_map' => 'Carte',
            'routes_navigation' => 'Navigation',
            'map_loading' => 'Chargement de la carte…',
            'map_ready' => 'Carte prête',
            'map_sync' => 'Actualiser',
            'map_trails' => 'Traces',
            'map_route' => 'Itinéraire',
            'map_follow' => 'Suivre',
            'map_fit' => 'Ajuster',
            'map_streets' => 'Rues',
            'map_satellite' => 'Satellite',
            'map_hybrid' => 'Hybride',
            'map_empty' => 'Aucune position',
            'map_empty_hint' => 'Démarrez la mission ou activez le GPS du véhicule.',
            'map_origin' => 'Départ',
            'map_destination' => 'Arrivée',
            'map_speed' => ':speed km/h',
            'map_stopped' => 'À l\'arrêt',
            'map_no_mission' => 'Aucune mission active',
            'map_last_ping' => 'Dernière position',
            'map_auto' => 'Live',
            'map_deliveries' => 'Livraisons',
            'map_distance' => 'Distance',
            'map_delivered' => 'Livrés',
            'map_remaining' => 'Restants',
            'map_open_google' => 'Google Maps',
            'map_open_apple' => 'Apple Plans',
            'map_select_delivery' => 'Sélectionner une livraison',
            'map_gps_denied' => 'GPS refusé — activez la localisation',
            'map_state_available' => 'Disponible',
            'map_state_on_route' => 'En route',
            'map_state_picking_up' => 'Collecte',
            'map_state_delivering' => 'Livraison',
            'map_state_waiting' => 'En attente',
            'map_state_offline' => 'Hors ligne',
            'map_info_title' => 'Ma tournée',
            'map_stops' => 'Arrêts',
            'map_navigate' => 'Naviguer',
            'map_details' => 'Détail',
            'map_agencies' => 'Agences',
            'map_ui_hide' => 'Masquer',
            'map_ui_show' => 'Afficher',
            'map_mission_collapse' => 'Réduire la mission',
            'map_mission_expand' => 'Détails mission',
            'vehicle_fuel' => 'Carburant',
            'vehicle_maintenance' => 'Maintenance',
            'vehicle_inspection' => 'Contrôle véhicule',
            'insp_subtitle' => 'Vérification avant départ — cochez chaque point',
            'insp_progress' => ':done/:total points validés',
            'insp_odometer' => 'Kilométrage (km)',
            'insp_notes' => 'Remarques',
            'insp_notes_ph' => 'Anomalie, rayure, voyant allumé…',
            'insp_save' => 'Valider le contrôle',
            'insp_saved' => 'Contrôle enregistré',
            'insp_error' => 'Enregistrement impossible',
            'insp_no_vehicle' => 'Aucun véhicule assigné',
            'insp_no_vehicle_hint' => 'Démarrez une mission pour accéder au contrôle véhicule.',
            'insp_history' => 'Historique',
            'insp_all_ok' => 'Conforme',
            'insp_issues' => 'Anomalies',
            'insp_quick' => 'Actions véhicule',
            'insp_check_all' => 'Tout valider',
            'insp_module_pending' => 'Module inspection en cours de déploiement',
            'insp_today_done' => 'Contrôle du jour effectué',
            'insp_today_pending' => 'Contrôle du jour requis',
            'insp_today_done_hint' => 'Dernier contrôle à :time — vous pouvez en soumettre un nouveau si besoin.',
            'insp_stats_total' => 'Contrôles',
            'insp_stats_last' => 'Dernier',
            'insp_mission' => 'Mission',
            'insp_incomplete_confirm' => 'Certains points ne sont pas validés. Enregistrer quand même ?',
            'insp_odometer_hint' => 'Dernier relevé : :km km',
            'insp_section_checklist' => 'Points de contrôle',
            'insp_section_details' => 'Détails',
            'insp_section_history' => 'Historique',
            'insp_sticky_label' => 'Progression',
            'fuel_subtitle' => 'Enregistrez un plein de carburant',
            'fuel_liters' => 'Litres',
            'fuel_cost' => 'Montant (FCFA)',
            'fuel_type' => 'Type de carburant',
            'fuel_station' => 'Station',
            'fuel_station_ph' => 'Total, Shell…',
            'fuel_notes' => 'Notes',
            'fuel_notes_ph' => 'Ticket, carte carburant…',
            'fuel_save' => 'Enregistrer le plein',
            'fuel_saved' => 'Plein enregistré',
            'fuel_error' => 'Enregistrement impossible',
            'fuel_module_pending' => 'Module carburant indisponible',
            'fuel_stats_fills' => 'Pleins',
            'fuel_stats_liters' => 'Litres',
            'fuel_stats_cost' => 'Coût total',
            'fuel_section_fill' => 'Nouveau plein',
            'fuel_section_history' => 'Historique',
            'maint_subtitle' => 'Signalez un problème au parc automobile',
            'maint_issue' => 'Type de problème',
            'maint_description' => 'Description',
            'maint_description_ph' => 'Décrivez le problème en détail…',
            'maint_save' => 'Envoyer le signalement',
            'maint_saved' => 'Signalement envoyé',
            'maint_error' => 'Envoi impossible',
            'maint_module_pending' => 'Module maintenance indisponible',
            'maint_stats_total' => 'Interventions',
            'maint_stats_pending' => 'En attente',
            'maint_stats_last' => 'Dernière',
            'maint_section_report' => 'Nouveau signalement',
            'maint_section_history' => 'Historique',
            'maint_status_scheduled' => 'En attente',
            'maint_status_completed' => 'Traité',
            'maint_status_cancelled' => 'Annulé',
            'maint_support_hint' => 'Urgence ? Contactez l\'assistance dispatch.',
            'support_title' => 'Assistance',
            'support_subtitle' => 'Dispatch, incidents et aide rapide',
            'support_call' => 'Appeler la dispatch',
            'support_call_now' => 'Appeler maintenant',
            'support_email' => 'Envoyer un e-mail',
            'support_incident' => 'Signaler un incident',
            'support_incident_save' => 'Envoyer le signalement',
            'support_incident_saved' => 'Incident enregistré',
            'support_incident_error' => 'Envoi impossible',
            'support_incident_module' => 'Module incidents indisponible',
            'support_faq' => 'Aide rapide',
            'support_section_contact' => 'Contact dispatch',
            'support_section_incident' => 'Signalement',
            'support_section_history' => 'Mes signalements',
            'support_section_faq' => 'Questions fréquentes',
            'support_stats_total' => 'Signalements',
            'support_stats_open' => 'Ouverts',
            'support_stats_last' => 'Dernier',
            'support_severity' => 'Gravité',
            'support_severity_low' => 'Faible',
            'support_severity_medium' => 'Moyenne',
            'support_severity_high' => 'Élevée',
            'support_severity_critical' => 'Critique',
            'support_description' => 'Description',
            'support_description_ph' => 'Lieu, heure, détails utiles pour la dispatch…',
            'support_status_open' => 'Ouvert',
            'support_status_investigating' => 'En cours',
            'support_status_resolved' => 'Résolu',
            'support_status_closed' => 'Fermé',
            'support_hours' => 'Disponible 7j/7 · réponse prioritaire en mission',
            'call_center_title' => 'Centre d\'appels',
            'call_center_subtitle' => 'Assistance dispatch · lignes directes',
            'call_center_email' => 'E-mail',
            'call_center_callback' => 'Demander un rappel',
            'call_center_your_phone' => 'Votre numéro',
            'call_center_callback_note' => 'Motif (optionnel)',
            'call_center_callback_ph' => 'Mission, colis, urgence…',
            'call_center_phone_required' => 'Indiquez votre numéro de téléphone',
            'call_center_callback_sent' => 'Demande de rappel envoyée',
            'call_center_callback_error' => 'Impossible d\'envoyer la demande',
            'chat_title' => 'Messagerie',
            'chat_subtitle' => 'Discussion avec la répartition',
            'chat_dispatch' => 'Répartition',
            'chat_online_hint' => 'Réponses en journée ouvrée',
            'chat_placeholder' => 'Écrivez un message…',
            'chat_send' => 'Envoyer',
            'chat_voice_hold' => 'Message vocal',
            'chat_voice_recording' => 'Enregistrement…',
            'chat_voice_send' => 'Envoyer',
            'chat_voice_cancel' => 'Annuler',
            'chat_empty' => 'Aucun message',
            'chat_empty_hint' => 'Écrivez à la répartition ou utilisez une réponse rapide.',
            'chat_loading' => 'Chargement…',
            'chat_error' => 'Envoi impossible',
            'chat_module_missing' => 'Messagerie indisponible — contactez l\'administrateur',
            'chat_mic_denied' => 'Micro refusé — autorisez l\'accès dans le navigateur',
            'chat_upload_failed' => 'Impossible d\'envoyer le message vocal',
            'chat_voice_unsupported' => 'Enregistrement vocal non supporté sur cet appareil',
            'chat_voice_slide_cancel' => 'Glisser pour annuler',
            'chat_voice_release_send' => 'Relâcher pour envoyer',
            'chat_voice_hold_hint' => 'Maintenir pour enregistrer',
            'chat_kpi_total' => 'Messages',
            'chat_kpi_unread' => 'Non lus',
            'chat_kpi_today' => 'Aujourd\'hui',
            'chat_status_live' => 'En ligne',
            'chat_status_syncing' => 'Synchronisation…',
            'chat_new_messages' => '%d nouveaux',
            'chat_scroll_bottom' => 'Descendre',
            'chat_you' => 'Vous',
            'chat_voice_note' => 'Message vocal',
            'chat_pending' => 'Envoi…',
            'chat_quick_replies' => 'Réponses rapides',
            'chat_last_activity' => 'Dernière activité',
            'chat_sent' => 'Envoyé',
            'mark_delivered' => 'Marquer livré',
            'confirm_delivery' => 'Confirmer la livraison',
            'take_photo' => 'Prendre une photo',
            'signature' => 'Signature client',
            'save' => 'Enregistrer',
            'vehicle' => 'Véhicule',
            'agency' => 'Agence',
            'status_scheduled' => 'Planifiée',
            'status_in_progress' => 'En cours',
            'status_completed' => 'Terminée',
            'status_cancelled' => 'Annulée',
            'menu_schedule' => 'Planning',
            'menu_earnings' => 'Gains',
            'menu_notifications' => 'Notifications',
            'menu_chat' => 'Messagerie',
            'menu_communication' => 'Centre de communication',
            'menu_settings' => 'Paramètres',
            'menu_support' => 'Assistance',
            'menu_vehicle' => 'Véhicule',
            'settings_display' => 'Affichage',
            'settings_language' => 'Langue',
            'settings_gps' => 'GPS & position',
            'settings_map' => 'Carte',
            'settings_notifications' => 'Notifications',
            'settings_navigation' => 'Navigation externe',
            'settings_app' => 'Application',
            'settings_saved' => 'Paramètres enregistrés',
            'settings_error' => 'Impossible d\'enregistrer',
            'settings_clear_cache' => 'Vider le cache local',
            'settings_clear_confirm' => 'Vider le cache et recharger l\'application ?',
            'settings_cleared' => 'Cache vidé',
            'settings_maptiler_on' => 'Tuiles MapTiler HD actives',
            'settings_maptiler_off' => 'Tuiles standard (ajoutez une clé MapTiler pour le HD)',
            'settings_gps_background' => 'Synchronisation GPS',
            'settings_gps_background_hint' => 'Envoie la position au serveur en arrière-plan',
            'settings_gps_accuracy' => 'Haute précision',
            'settings_gps_accuracy_hint' => 'GPS précis (consomme plus de batterie)',
            'settings_map_style' => 'Style de carte par défaut',
            'settings_map_follow' => 'Suivre le véhicule',
            'settings_map_route' => 'Afficher l\'itinéraire',
            'settings_map_trails' => 'Afficher les traces GPS',
            'settings_map_agencies' => 'Afficher les agences',
            'settings_notif_mission' => 'Missions & tournées',
            'settings_notif_delivery' => 'Livraisons',
            'settings_notif_dispatch' => 'Messages dispatch',
            'settings_nav_app' => 'Application de navigation',
            'settings_nav_ask' => 'Demander à chaque fois',
            'settings_nav_google' => 'Google Maps',
            'settings_nav_apple' => 'Apple Plans',
            'settings_subtitle' => 'Personnalisez votre expérience de conduite',
            'settings_delivery' => 'Preuves de livraison',
            'settings_require_photo' => 'Photo obligatoire',
            'settings_require_signature' => 'Signature obligatoire',
            'settings_reset' => 'Réinitialiser les paramètres',
            'settings_reset_confirm' => 'Restaurer tous les paramètres par défaut ?',
            'settings_saving' => 'Enregistrement…',
            'settings_gps_status' => 'Autorisation GPS',
            'settings_gps_granted' => 'Autorisé',
            'settings_gps_pending' => 'En attente',
            'settings_gps_blocked' => 'Bloqué',
            'settings_gps_unknown' => 'Non vérifié',
            'settings_quick_links' => 'Raccourcis',
            'settings_open_map' => 'Carte live',
            'settings_open_notifications' => 'Notifications',
            'settings_mission_active' => 'Mission active',
            'settings_no_mission' => 'Hors mission',
            'settings_enabled' => 'Activé',
            'settings_disabled' => 'Désactivé',
        ],
        'en' => [
            'app_name' => 'ColisTrak',
            'gps_connecting' => 'Connecting…',
            'gps_live' => 'GPS live',
            'gps_denied' => 'GPS denied',
            'gps_offline' => 'Offline',
            'nav_home' => 'Home',
            'nav_deliveries' => 'Deliveries',
            'nav_scan' => 'Scan',
            'nav_route' => 'Route',
            'nav_more' => 'Profile',
            'back' => 'Back',
            'today' => 'Today',
            'start_navigation' => 'Start navigation',
            'view_all' => 'View all',
            'no_data' => 'No data yet.',
            'loading' => 'Loading…',
            'logout' => 'Log out',
            'dashboard_title' => 'My route',
            'dashboard_subtitle' => 'Your day at a glance',
            'deliveries_done' => 'Delivered',
            'deliveries_remaining' => 'Remaining',
            'active_mission' => 'Active mission',
            'no_active_mission' => 'No active mission',
            'quick_scan' => 'Scan parcel',
            'quick_proof' => 'Delivery proof',
            'quick_navigate' => 'Navigate',
            'next_stop' => 'Next stop',
            'parcels_loaded' => 'parcels loaded',
            'profile_title' => 'My profile',
            'notifications_title' => 'Notifications',
            'notifications_subtitle' => 'Mission alerts, deliveries and operational messages',
            'notifications_loading' => 'Loading…',
            'notifications_error' => 'Could not load notifications',
            'notifications_empty' => 'No notifications yet',
            'notifications_mark_read' => 'Mark as read',
            'notifications_mark_unread' => 'Mark as unread',
            'notifications_mark_all_read' => 'Mark all as read',
            'notifications_filter_all' => 'All',
            'notifications_filter_unread' => 'Unread',
            'notifications_filter_mission' => 'Missions',
            'notifications_filter_parcel' => 'Parcels',
            'notifications_filter_system' => 'System',
            'notifications_kpi_total' => 'Total',
            'notifications_kpi_unread' => 'Unread',
            'notifications_kpi_today' => 'Today',
            'notifications_kpi_missions' => 'Missions',
            'notifications_search_placeholder' => 'Search alerts…',
            'notifications_group_today' => 'Today',
            'notifications_group_yesterday' => 'Yesterday',
            'notifications_group_older' => 'Older',
            'notifications_detail_title' => 'Details',
            'notifications_view_related' => 'View related',
            'notifications_received_at' => 'Received',
            'notifications_read_at' => 'Read',
            'notifications_type_parcel' => 'Parcel',
            'notifications_type_mission' => 'Mission',
            'notifications_type_system' => 'System',
            'notifications_relative_now' => 'Just now',
            'notifications_relative_minutes' => '%d min ago',
            'notifications_relative_hours' => '%d h ago',
            'notifications_relative_days' => '%d d ago',
            'notifications_refresh' => 'Refresh',
            'notifications_module_missing' => 'The notifications module is not installed in the database yet.',
            'cancel' => 'Close',
            'schedule_title' => 'Schedule',
            'schedule_subtitle' => 'Upcoming missions and recent history',
            'schedule_stats_upcoming' => 'Upcoming',
            'schedule_stats_active' => 'Active',
            'schedule_stats_done' => 'Completed',
            'schedule_filter_all' => 'All',
            'schedule_filter_upcoming' => 'Scheduled',
            'schedule_filter_active' => 'Active',
            'schedule_filter_done' => 'Done',
            'schedule_start_mission' => 'Start mission',
            'schedule_empty' => 'No missions scheduled',
            'schedule_empty_hint' => 'Your upcoming routes will appear here once assigned.',
            'schedule_section_active' => 'Active mission',
            'schedule_section_list' => 'Missions',
            'schedule_parcels' => 'Parcels',
            'schedule_departure' => 'Departure',
            'schedule_view_map' => 'Map',
            'schedule_view_route' => 'Route',
            'earnings_title' => 'Earnings',
            'earnings_subtitle' => 'Commissions from deliveries and completed missions',
            'earnings_month_total' => 'This month',
            'earnings_stats_today' => 'Today',
            'earnings_stats_week' => '7 days',
            'earnings_stats_month' => 'This month',
            'earnings_stats_total' => 'Total',
            'earnings_deliveries' => 'deliveries',
            'earnings_missions' => 'missions',
            'earnings_filter_week' => '7 days',
            'earnings_filter_month' => 'This month',
            'earnings_filter_all' => 'All',
            'earnings_section_chart' => 'Last 7 days',
            'earnings_section_list' => 'History',
            'earnings_type_delivery' => 'Delivery',
            'earnings_type_mission' => 'Mission',
            'earnings_empty' => 'No earnings yet',
            'earnings_empty_hint' => 'Commissions will show here after confirmed deliveries.',
            'earnings_rates_note' => 'Estimate: %d %c per delivery · %m %c per completed mission.',
            'earnings_view_details' => 'View parcel',
            'settings_title' => 'Settings',
            'deliveries_assigned' => 'Assigned',
            'deliveries_active' => 'Active',
            'deliveries_active_subtitle' => 'Parcels out for delivery on your route',
            'deliveries_active_next' => 'Next delivery',
            'deliveries_active_search' => 'Search parcel or recipient…',
            'deliveries_active_empty' => 'No deliveries in progress',
            'deliveries_active_empty_hint' => 'Mark a parcel out for delivery or check assigned parcels.',
            'deliveries_active_with_address' => 'With address',
            'deliveries_active_callable' => 'Callable',
            'deliveries_active_queue' => 'Delivery queue',
            'deliveries_active_assigned_cta' => '%d assigned parcels — mark out for delivery',
            'deliveries_call' => 'Call',
            'deliveries_navigate' => 'Navigate',
            'deliveries_proof_short' => 'Proof',
            'deliveries_view_details' => 'View details',
            'deliveries_mission_ref' => 'Mission',
            'deliveries_completed' => 'Completed',
            'deliveries_completed_subtitle' => 'History of your confirmed deliveries',
            'deliveries_completed_queue' => 'Completed deliveries',
            'deliveries_completed_empty' => 'No completed deliveries',
            'deliveries_completed_empty_hint' => 'Delivered parcels will appear here with confirmation date.',
            'deliveries_completed_today' => 'today',
            'deliveries_completed_week' => '7 days',
            'deliveries_failed_subtitle' => 'Returned, cancelled or lost parcels',
            'deliveries_failed_queue' => 'Delivery incidents',
            'deliveries_failed_empty' => 'No failed deliveries',
            'deliveries_failed_empty_hint' => 'Good news — no incidents on your routes.',
            'deliveries_failed_returned' => 'returned',
            'deliveries_failed_cancelled' => 'cancelled',
            'deliveries_failed_lost' => 'lost',
            'deliveries_failed' => 'Failed',
            'deliveries_details' => 'Delivery details',
            'deliveries_proof' => 'Proof of delivery',
            'parcels_pickup' => 'Pickup',
            'parcels_scan' => 'Scan',
            'parcels_update' => 'Update status',
            'parcels_history' => 'Parcel history',
            'routes_today' => 'Today\'s route',
            'route_today_subtitle' => 'Your stops and today\'s progress',
            'route_stats_delivered' => 'Delivered',
            'route_stats_remaining' => 'Remaining',
            'route_stats_total' => 'Parcels',
            'route_progress' => 'Progress',
            'route_filter_all' => 'All',
            'route_filter_pending' => 'Pending',
            'route_filter_done' => 'Done',
            'route_section_stops' => 'Delivery stops',
            'route_empty_stops' => 'No parcels on this route',
            'route_view_schedule' => 'View schedule',
            'routes_map' => 'Map',
            'routes_navigation' => 'Navigation',
            'map_loading' => 'Loading map…',
            'map_ready' => 'Map ready',
            'map_sync' => 'Refresh',
            'map_trails' => 'Trails',
            'map_route' => 'Route',
            'map_follow' => 'Follow',
            'map_fit' => 'Fit',
            'map_streets' => 'Streets',
            'map_satellite' => 'Satellite',
            'map_hybrid' => 'Hybrid',
            'map_empty' => 'No position yet',
            'map_empty_hint' => 'Start your mission or enable vehicle GPS.',
            'map_origin' => 'Origin',
            'map_destination' => 'Destination',
            'map_speed' => ':speed km/h',
            'map_stopped' => 'Stopped',
            'map_no_mission' => 'No active mission',
            'map_last_ping' => 'Last position',
            'map_auto' => 'Live',
            'map_deliveries' => 'Deliveries',
            'map_distance' => 'Distance',
            'map_delivered' => 'Delivered',
            'map_remaining' => 'Remaining',
            'map_open_google' => 'Google Maps',
            'map_open_apple' => 'Apple Maps',
            'map_select_delivery' => 'Select a delivery',
            'map_gps_denied' => 'GPS denied — enable location',
            'map_state_available' => 'Available',
            'map_state_on_route' => 'On route',
            'map_state_picking_up' => 'Picking up',
            'map_state_delivering' => 'Delivering',
            'map_state_waiting' => 'Waiting',
            'map_state_offline' => 'Offline',
            'map_info_title' => 'My route',
            'map_stops' => 'Stops',
            'map_navigate' => 'Navigate',
            'map_details' => 'Details',
            'map_agencies' => 'Agencies',
            'map_ui_hide' => 'Hide UI',
            'map_ui_show' => 'Show UI',
            'map_mission_collapse' => 'Collapse mission',
            'map_mission_expand' => 'Mission details',
            'vehicle_inspection' => 'Vehicle inspection',
            'vehicle_fuel' => 'Fuel',
            'vehicle_maintenance' => 'Maintenance',
            'insp_subtitle' => 'Pre-trip check — confirm each item',
            'insp_progress' => ':done/:total items passed',
            'insp_odometer' => 'Odometer (km)',
            'insp_notes' => 'Notes',
            'insp_notes_ph' => 'Issue, scratch, warning light…',
            'insp_save' => 'Submit inspection',
            'insp_saved' => 'Inspection saved',
            'insp_error' => 'Could not save inspection',
            'insp_no_vehicle' => 'No vehicle assigned',
            'insp_no_vehicle_hint' => 'Start a mission to access vehicle inspection.',
            'insp_history' => 'History',
            'insp_all_ok' => 'All clear',
            'insp_issues' => 'Issues found',
            'insp_quick' => 'Vehicle actions',
            'insp_check_all' => 'Check all',
            'insp_module_pending' => 'Inspection module pending deployment',
            'insp_today_done' => 'Today\'s check completed',
            'insp_today_pending' => 'Today\'s check required',
            'insp_today_done_hint' => 'Last check at :time — submit again if needed.',
            'insp_stats_total' => 'Inspections',
            'insp_stats_last' => 'Last',
            'insp_mission' => 'Mission',
            'insp_incomplete_confirm' => 'Some items are unchecked. Save anyway?',
            'insp_odometer_hint' => 'Last reading: :km km',
            'insp_section_checklist' => 'Checklist',
            'insp_section_details' => 'Details',
            'insp_section_history' => 'History',
            'insp_sticky_label' => 'Progress',
            'fuel_subtitle' => 'Record a fuel fill-up',
            'fuel_liters' => 'Liters',
            'fuel_cost' => 'Amount (FCFA)',
            'fuel_type' => 'Fuel type',
            'fuel_station' => 'Station',
            'fuel_station_ph' => 'Total, Shell…',
            'fuel_notes' => 'Notes',
            'fuel_notes_ph' => 'Receipt, fuel card…',
            'fuel_save' => 'Save fill-up',
            'fuel_saved' => 'Fill-up saved',
            'fuel_error' => 'Could not save fill-up',
            'fuel_module_pending' => 'Fuel module unavailable',
            'fuel_stats_fills' => 'Fill-ups',
            'fuel_stats_liters' => 'Liters',
            'fuel_stats_cost' => 'Total cost',
            'fuel_section_fill' => 'New fill-up',
            'fuel_section_history' => 'History',
            'maint_subtitle' => 'Report an issue to fleet management',
            'maint_issue' => 'Issue type',
            'maint_description' => 'Description',
            'maint_description_ph' => 'Describe the issue in detail…',
            'maint_save' => 'Submit report',
            'maint_saved' => 'Report submitted',
            'maint_error' => 'Could not submit report',
            'maint_module_pending' => 'Maintenance module unavailable',
            'maint_stats_total' => 'Records',
            'maint_stats_pending' => 'Pending',
            'maint_stats_last' => 'Last',
            'maint_section_report' => 'New report',
            'maint_section_history' => 'History',
            'maint_status_scheduled' => 'Pending',
            'maint_status_completed' => 'Completed',
            'maint_status_cancelled' => 'Cancelled',
            'maint_support_hint' => 'Urgent? Contact dispatch support.',
            'support_title' => 'Support',
            'support_subtitle' => 'Dispatch, incidents, and quick help',
            'support_call' => 'Call dispatch',
            'support_call_now' => 'Call now',
            'support_email' => 'Send email',
            'support_incident' => 'Report incident',
            'support_incident_save' => 'Submit report',
            'support_incident_saved' => 'Incident reported',
            'support_incident_error' => 'Could not submit report',
            'support_incident_module' => 'Incident module unavailable',
            'support_faq' => 'Quick help',
            'support_section_contact' => 'Dispatch contact',
            'support_section_incident' => 'Report',
            'support_section_history' => 'My reports',
            'support_section_faq' => 'FAQ',
            'support_stats_total' => 'Reports',
            'support_stats_open' => 'Open',
            'support_stats_last' => 'Last',
            'support_severity' => 'Severity',
            'support_severity_low' => 'Low',
            'support_severity_medium' => 'Medium',
            'support_severity_high' => 'High',
            'support_severity_critical' => 'Critical',
            'support_description' => 'Description',
            'support_description_ph' => 'Location, time, details dispatch needs…',
            'support_status_open' => 'Open',
            'support_status_investigating' => 'Investigating',
            'support_status_resolved' => 'Resolved',
            'support_status_closed' => 'Closed',
            'support_hours' => 'Available 7 days · priority response on mission',
            'call_center_title' => 'Call center',
            'call_center_subtitle' => 'Dispatch support · direct lines',
            'call_center_email' => 'Email',
            'call_center_callback' => 'Request a callback',
            'call_center_your_phone' => 'Your phone number',
            'call_center_callback_note' => 'Reason (optional)',
            'call_center_callback_ph' => 'Mission, parcel, urgency…',
            'call_center_phone_required' => 'Enter your phone number',
            'call_center_callback_sent' => 'Callback request sent',
            'call_center_callback_error' => 'Could not send callback request',
            'chat_title' => 'Messages',
            'chat_subtitle' => 'Chat with dispatch',
            'chat_dispatch' => 'Dispatch',
            'chat_online_hint' => 'Replies during business hours',
            'chat_placeholder' => 'Type a message…',
            'chat_send' => 'Send',
            'chat_voice_hold' => 'Voice note',
            'chat_voice_recording' => 'Recording…',
            'chat_voice_send' => 'Send',
            'chat_voice_cancel' => 'Cancel',
            'chat_empty' => 'No messages yet',
            'chat_empty_hint' => 'Message dispatch or tap a quick reply.',
            'chat_loading' => 'Loading…',
            'chat_error' => 'Could not send message',
            'chat_module_missing' => 'Messaging unavailable — contact your administrator',
            'chat_mic_denied' => 'Microphone blocked — allow access in your browser',
            'chat_upload_failed' => 'Could not upload voice note',
            'chat_voice_unsupported' => 'Voice recording is not supported on this device',
            'chat_voice_slide_cancel' => 'Slide to cancel',
            'chat_voice_release_send' => 'Release to send',
            'chat_voice_hold_hint' => 'Hold to record',
            'chat_kpi_total' => 'Messages',
            'chat_kpi_unread' => 'Unread',
            'chat_kpi_today' => 'Today',
            'chat_status_live' => 'Live',
            'chat_status_syncing' => 'Syncing…',
            'chat_new_messages' => '%d new',
            'chat_scroll_bottom' => 'Scroll down',
            'chat_you' => 'You',
            'chat_voice_note' => 'Voice note',
            'chat_pending' => 'Sending…',
            'chat_quick_replies' => 'Quick replies',
            'chat_last_activity' => 'Last activity',
            'chat_sent' => 'Sent',
            'mark_delivered' => 'Mark delivered',
            'confirm_delivery' => 'Confirm delivery',
            'take_photo' => 'Take photo',
            'signature' => 'Customer signature',
            'save' => 'Save',
            'vehicle' => 'Vehicle',
            'agency' => 'Agency',
            'status_scheduled' => 'Scheduled',
            'status_in_progress' => 'In progress',
            'status_completed' => 'Completed',
            'status_cancelled' => 'Cancelled',
            'menu_schedule' => 'Schedule',
            'menu_earnings' => 'Earnings',
            'menu_notifications' => 'Notifications',
            'menu_chat' => 'Messages',
            'menu_communication' => 'Communication hub',
            'menu_settings' => 'Settings',
            'menu_support' => 'Support',
            'menu_vehicle' => 'Vehicle',
            'settings_display' => 'Display',
            'settings_language' => 'Language',
            'settings_gps' => 'GPS & location',
            'settings_map' => 'Map',
            'settings_notifications' => 'Notifications',
            'settings_navigation' => 'External navigation',
            'settings_app' => 'Application',
            'settings_saved' => 'Settings saved',
            'settings_error' => 'Could not save settings',
            'settings_clear_cache' => 'Clear local cache',
            'settings_clear_confirm' => 'Clear cache and reload the app?',
            'settings_cleared' => 'Cache cleared',
            'settings_maptiler_on' => 'MapTiler HD tiles active',
            'settings_maptiler_off' => 'Standard tiles (add a MapTiler key for HD)',
            'settings_gps_background' => 'GPS sync',
            'settings_gps_background_hint' => 'Send position to server in the background',
            'settings_gps_accuracy' => 'High accuracy',
            'settings_gps_accuracy_hint' => 'Precise GPS (uses more battery)',
            'settings_map_style' => 'Default map style',
            'settings_map_follow' => 'Follow vehicle',
            'settings_map_route' => 'Show route line',
            'settings_map_trails' => 'Show GPS trails',
            'settings_map_agencies' => 'Show agencies',
            'settings_notif_mission' => 'Missions & routes',
            'settings_notif_delivery' => 'Deliveries',
            'settings_notif_dispatch' => 'Dispatch messages',
            'settings_nav_app' => 'Navigation app',
            'settings_nav_ask' => 'Ask each time',
            'settings_nav_google' => 'Google Maps',
            'settings_nav_apple' => 'Apple Maps',
            'settings_subtitle' => 'Customize your driving experience',
            'settings_delivery' => 'Delivery proof',
            'settings_require_photo' => 'Photo required',
            'settings_require_signature' => 'Signature required',
            'settings_reset' => 'Reset settings',
            'settings_reset_confirm' => 'Restore all settings to defaults?',
            'settings_saving' => 'Saving…',
            'settings_gps_status' => 'GPS permission',
            'settings_gps_granted' => 'Granted',
            'settings_gps_pending' => 'Pending',
            'settings_gps_blocked' => 'Blocked',
            'settings_gps_unknown' => 'Not checked',
            'settings_quick_links' => 'Shortcuts',
            'settings_open_map' => 'Live map',
            'settings_open_notifications' => 'Notifications',
            'settings_mission_active' => 'Active mission',
            'settings_no_mission' => 'Off mission',
            'settings_enabled' => 'On',
            'settings_disabled' => 'Off',
        ],
    ];
}

function driver_t(string $key, string $locale = 'fr'): string
{
    $all = driver_translations();
    return $all[$locale][$key] ?? $all['fr'][$key] ?? $key;
}

function driver_url(string $path = ''): string
{
    return Auth::url('driver/' . ltrim($path, '/'));
}

function driver_render_head(string $title, array $ctx): void
{
    $locale = $ctx['locale'] ?? 'fr';
    $assets = $ctx['assetsPrefix'] ?? Auth::url('assets/');
    $extraCss = $ctx['headExtraCss'] ?? [];
    $bodyClass = trim('drv-body ' . ($ctx['bodyClass'] ?? ''));
    ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php colistrak_csrf_meta(); ?>
    <title><?= htmlspecialchars($title) ?> — <?= htmlspecialchars(driver_t('app_name', $locale)) ?></title>
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="<?= htmlspecialchars(driver_url('manifest.json')) ?>">
    <?php colistrak_theme_inline_script(); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($assets) ?>css/app.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($assets) ?>css/driver.css">
    <?php foreach ($extraCss as $href): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars((string) $href) ?>">
    <?php endforeach; ?>
</head>
<body class="<?= htmlspecialchars($bodyClass) ?>">
    <?php
}

/**
 * @param array{back?: string|null, title?: string|null, showGps?: bool} $opts
 */
function driver_render_header(array $ctx, array $opts = []): void
{
    $locale = $ctx['locale'] ?? 'fr';
    $back = $opts['back'] ?? null;
    $pageTitle = $opts['title'] ?? null;
    $showGps = $opts['showGps'] ?? true;
    ?>
<header class="drv-header">
    <div class="drv-header-start">
        <?php if ($back !== null): ?>
            <a href="<?= htmlspecialchars($back) ?>" class="drv-back-btn" aria-label="<?= htmlspecialchars(driver_t('back', $locale)) ?>">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            </a>
        <?php endif; ?>
        <div class="drv-brand">
            <?php if ($pageTitle): ?>
                <span class="drv-page-title"><?= htmlspecialchars($pageTitle) ?></span>
            <?php else: ?>
                <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                <span><?= htmlspecialchars(driver_t('app_name', $locale)) ?></span>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($showGps): ?>
    <div class="drv-header-end">
        <div class="drv-scanner-pill" id="headerScannerPill" hidden aria-live="polite">
            <i class="fa-solid fa-barcode" aria-hidden="true"></i>
            <span id="headerScannerText"><?= $locale === 'fr' ? 'Lecteur prêt' : 'Scanner ready' ?></span>
        </div>
        <div class="drv-gps" id="gpsIndicator" data-label-connecting="<?= htmlspecialchars(driver_t('gps_connecting', $locale)) ?>" data-label-live="<?= htmlspecialchars(driver_t('gps_live', $locale)) ?>" data-label-denied="<?= htmlspecialchars(driver_t('gps_denied', $locale)) ?>" data-label-offline="<?= htmlspecialchars(driver_t('gps_offline', $locale)) ?>">
            <span class="drv-gps-dot" aria-hidden="true"></span>
            <span id="gpsText"><?= htmlspecialchars(driver_t('gps_connecting', $locale)) ?></span>
        </div>
    </div>
    <?php endif; ?>
</header>
    <?php
}

function driver_render_bottom_nav(string $active): void
{
    $locale = driver_locale();
    $items = [
        'home' => ['icon' => 'fa-house', 'label' => driver_t('nav_home', $locale), 'url' => driver_url('dashboard.php')],
        'deliveries' => ['icon' => 'fa-box', 'label' => driver_t('nav_deliveries', $locale), 'url' => driver_url('deliveries/active.php')],
        'scan' => ['icon' => 'fa-qrcode', 'label' => driver_t('nav_scan', $locale), 'url' => driver_url('parcels/scan.php'), 'fab' => true],
        'route' => ['icon' => 'fa-route', 'label' => driver_t('nav_route', $locale), 'url' => driver_url('routes/today.php')],
        'more' => ['icon' => 'fa-user', 'label' => driver_t('nav_more', $locale), 'url' => driver_url('profile.php')],
    ];
    ?>
<nav class="drv-bottom-nav" aria-label="Navigation principale">
    <?php foreach ($items as $key => $item): ?>
        <?php if (!empty($item['fab'])): ?>
            <a href="<?= htmlspecialchars($item['url']) ?>" class="drv-nav-fab <?= $active === $key ? 'is-active' : '' ?>" aria-label="<?= htmlspecialchars($item['label']) ?>">
                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i>
            </a>
        <?php else: ?>
            <a href="<?= htmlspecialchars($item['url']) ?>" class="drv-nav-item <?= $active === $key ? 'is-active' : '' ?>">
                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i>
                <span><?= htmlspecialchars($item['label']) ?></span>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
    <?php
}

function driver_render_delivery_tabs(string $active, string $locale, ?array $counts = null): void
{
    $tabs = [
        'assigned' => ['label' => driver_t('deliveries_assigned', $locale), 'url' => driver_url('deliveries/assigned.php')],
        'active' => ['label' => driver_t('deliveries_active', $locale), 'url' => driver_url('deliveries/active.php')],
        'completed' => ['label' => driver_t('deliveries_completed', $locale), 'url' => driver_url('deliveries/completed.php')],
        'failed' => ['label' => driver_t('deliveries_failed', $locale), 'url' => driver_url('deliveries/failed.php')],
    ];
    ?>
<nav class="drv-seg-nav" aria-label="<?= htmlspecialchars(driver_t('nav_deliveries', $locale)) ?>">
    <?php foreach ($tabs as $key => $tab): ?>
        <?php $badge = is_array($counts) ? (int) ($counts[$key] ?? 0) : 0; ?>
        <a href="<?= htmlspecialchars($tab['url']) ?>" class="drv-seg-item <?= $active === $key ? 'is-active' : '' ?>">
            <span class="drv-seg-item-label"><?= htmlspecialchars($tab['label']) ?></span>
            <?php if ($badge > 0): ?>
            <span class="drv-seg-badge"><?= $badge ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
    <?php
}

function driver_render_deliveries_shell_start(array $ctx, string $activeTab, string $locale): void
{
    $tabCounts = $ctx['deliveryTabCounts'] ?? null;
    ?>
<div class="drv-deliveries-sticky" data-deliveries-toolbar>
    <?php
    driver_render_header($ctx, ['title' => driver_t('nav_deliveries', $locale)]);
    ?>
    <div class="drv-deliveries-shell">
        <?php driver_render_deliveries_toolbar_inner($activeTab, $locale, $tabCounts); ?>
    </div>
</div>
    <?php
}

function driver_render_deliveries_toolbar_inner(string $active, string $locale, ?array $tabCounts = null): void
{
    $scanPlaceholder = $locale === 'fr'
        ? 'Scanner ou rechercher un colis…'
        : 'Scan or search a parcel…';
    ?>
    <div class="drv-deliveries-scan">
        <label class="drv-deliveries-scan-field" for="deliveriesScanInput">
            <i class="fa-solid fa-magnifying-glass drv-deliveries-scan-leading" aria-hidden="true"></i>
            <input
                type="search"
                id="deliveriesScanInput"
                class="drv-deliveries-scan-input"
                data-scan-input
                autocomplete="off"
                autocorrect="off"
                autocapitalize="off"
                spellcheck="false"
                placeholder="<?= htmlspecialchars($scanPlaceholder) ?>"
                aria-label="<?= $locale === 'fr' ? 'Scanner ou rechercher un colis' : 'Scan or search a parcel' ?>"
            >
        </label>
        <a href="<?= htmlspecialchars(driver_url('parcels/scan.php')) ?>" class="drv-deliveries-scan-camera" aria-label="<?= $locale === 'fr' ? 'Ouvrir la caméra' : 'Open camera' ?>">
            <i class="fa-solid fa-camera" aria-hidden="true"></i>
        </a>
    </div>
    <?php driver_render_delivery_tabs($active, $locale, $tabCounts); ?>
    <?php
}

/** @deprecated Use driver_render_deliveries_shell_start() */
function driver_render_deliveries_toolbar(string $active, string $locale): void
{
    driver_render_deliveries_toolbar_inner($active, $locale);
}

function driver_render_scripts(array $ctx, array $extra = []): void
{
    $assets = $ctx['assetsPrefix'] ?? Auth::url('assets/');
    $locale = $ctx['locale'] ?? 'fr';
    $extraScripts = $extra['scripts'] ?? [];
    unset($extra['scripts']);

    $payload = array_merge([
        'driverId' => $ctx['driverId'] ?? null,
        'vehicleId' => $ctx['vehicleId'] ?? null,
        'missionId' => $ctx['mission']['id'] ?? null,
        'apiUrl' => $ctx['apiUrl'] ?? Auth::url('api'),
        'driverPortalApi' => $ctx['driverPortalApi'] ?? Auth::url('api/driver_portal.php'),
        'deliverySettings' => $ctx['deliverySettings'] ?? ['require_photo' => true, 'require_signature' => true],
        'driverUrls' => [
            'updateStatus' => driver_url('parcels/update_status.php'),
            'proof' => driver_url('deliveries/proof.php'),
            'details' => driver_url('deliveries/details.php'),
        ],
        'locale' => $locale,
        'labels' => [
            'lookup' => $locale === 'fr' ? 'Recherche…' : 'Looking up…',
            'scanActive' => $locale === 'fr' ? 'Caméra active' : 'Camera active',
            'cameraDenied' => $locale === 'fr' ? 'Caméra indisponible' : 'Camera unavailable',
            'cameraStopped' => $locale === 'fr' ? 'Caméra arrêtée' : 'Camera stopped',
            'scanDeliverPrompt' => $locale === 'fr' ? 'Ouvrir la preuve de livraison ?' : 'Open delivery proof?',
            'fillRequired' => $locale === 'fr' ? 'Champs obligatoires manquants' : 'Required fields missing',
            'signatureRequired' => $locale === 'fr' ? 'Signature requise' : 'Signature required',
            'photoRequired' => $locale === 'fr' ? 'Photo requise' : 'Photo required',
            'delivered' => $locale === 'fr' ? 'Livraison enregistrée !' : 'Delivery saved!',
            'confirmDelivery' => driver_t('confirm_delivery', $locale),
            'saved' => $locale === 'fr' ? 'Enregistré' : 'Saved',
            'loaded' => $locale === 'fr' ? 'Colis chargé !' : 'Parcel loaded!',
            'hardwareReady' => $locale === 'fr' ? 'Lecteur prêt — scannez' : 'Scanner ready — scan now',
            'hardwareMode' => $locale === 'fr' ? 'Lecteur' : 'Scanner gun',
            'cameraMode' => $locale === 'fr' ? 'Caméra' : 'Camera',
            'hardwareHint' => $locale === 'fr' ? 'Pointez le lecteur code-barres / QR et appuyez sur la gâchette' : 'Aim barcode/QR gun and pull trigger',
            'hardwareGlobal' => $locale === 'fr' ? 'Lecteur actif' : 'Scanner active',
            'scanReceiving' => $locale === 'fr' ? 'Scan…' : 'Scanning…',
        ],
        'hardwareScanEnabled' => true,
    ], $extra);

    echo '<script>window.APP_CONFIG = ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . ';</script>' . "\n";
    colistrak_csrf_script($assets);
    echo '<script src="' . htmlspecialchars($assets) . 'js/driver-scan-core.js" defer></script>' . "\n";
    echo '<script src="' . htmlspecialchars($assets) . 'js/driver.js" defer></script>' . "\n";
    echo '<script src="' . htmlspecialchars($assets) . 'js/driver-hardware-scanner.js" defer></script>' . "\n";
    foreach ($extraScripts as $script) {
        echo '<script src="' . htmlspecialchars($assets) . 'js/' . htmlspecialchars($script) . '" defer></script>' . "\n";
    }
    echo '<script src="' . htmlspecialchars($assets) . 'js/theme.js" defer></script>' . "\n";
    echo '</body></html>';
}

function driver_mission_status_label(string $status, string $locale): string
{
    return match ($status) {
        'scheduled' => driver_t('status_scheduled', $locale),
        'in_progress' => driver_t('status_in_progress', $locale),
        'completed' => driver_t('status_completed', $locale),
        'cancelled' => driver_t('status_cancelled', $locale),
        default => $status,
    };
}
