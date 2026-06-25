<?php

declare(strict_types=1);

require_once __DIR__ . '/theme.php';

function admin_locale(): string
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
function admin_translations(): array
{
    return [
        'fr' => [
            'dashboard' => 'Tableau de bord',
            'parcels' => 'Colis',
            'transport' => 'Missions & Flotte',
            'live_map' => 'Suivi live',
            'routes' => 'Historique routes',
            'warehouse' => 'Entrepôts',
            'agencies' => 'Agences',
            'users' => 'Utilisateurs',
            'logout' => 'Déconnexion',
            'overview' => 'Vue d\'ensemble',
            'welcome' => 'Console opérationnelle — activité du jour.',
            'search_ph' => 'N° suivi…',
            'total_parcels' => 'Total colis',
            'in_transit' => 'En transit',
            'delivered_today' => 'Livrés aujourd\'hui',
            'pending' => 'En attente',
            'active_incidents' => 'Incidents ouverts',
            'active_missions' => 'Missions actives',
            'volume_revenue' => 'Volume & revenus (7 jours)',
            'status_breakdown' => 'Répartition des statuts',
            'recent_activity' => 'Flux opérationnel',
            'quick_actions' => 'Commandes',
            'live_fleet' => 'Flotte en direct',
            'open_map' => 'Carte interactive',
            'new_parcel' => 'Nouveau colis',
            'manage_parcels' => 'Enregistrer et gérer les expéditions',
            'create_mission' => 'Planifier une mission',
            'no_activity' => 'Aucune activité récente.',
            'parcels_chart' => 'Colis créés',
            'revenue_chart' => 'Revenus (FCFA)',
            'today' => 'Aujourd\'hui',
            'agency_scope' => 'Agence',
            'global_scope' => 'Réseau complet',
            'ops_active' => 'Opérations actives',
            'delivery_rate' => 'Taux de livraison',
            'delivered_total' => 'colis livrés au total',
            'col_tracking' => 'N° suivi',
            'col_status' => 'Statut',
            'col_agent' => 'Agent',
            'col_time' => 'Horodatage',
            'view_all' => 'Tout voir',
            'nav_ops' => 'Opérations',
            'communication' => 'Communication',
            'nav_admin' => 'Administration',
            'parcels_title' => 'Gestion des colis',
            'parcels_subtitle' => 'Enregistrer des expéditions avec fiche expéditeur obligatoire.',
            'parcels_new' => 'Nouveau colis',
            'parcels_create' => 'Créer un colis',
            'parcels_create_subtitle' => 'Enregistrez l\'expéditeur, le destinataire et les détails du colis.',
            'parcels_form_sender' => 'Expéditeur',
            'parcels_form_receiver' => 'Destinataire',
            'parcels_form_routing' => 'Itinéraire',
            'parcels_form_package' => 'Colis',
            'parcels_form_preview' => 'Aperçu',
            'parcels_form_hint' => 'L\'expéditeur doit être sélectionné ou créé avant l\'enregistrement.',
            'parcels_create_submit' => 'Créer & générer QR',
            'parcels_filter_status' => 'Tous les statuts',
            'parcels_filter_all' => 'Tous',
            'parcels_refresh' => 'Actualiser',
            'parcels_loading' => 'Chargement…',
            'parcels_empty' => 'Aucun colis trouvé.',
            'parcels_col_receiver' => 'Destinataire',
            'parcels_col_route' => 'Itinéraire',
            'parcels_col_weight' => 'Poids',
            'parcels_col_created' => 'Créé le',
            'parcels_col_actions' => 'Actions',
            'parcels_view' => 'Détails',
            'parcels_sender_client' => 'Expéditeur (client enregistré)',
            'parcels_sender_anonymous' => 'Expéditeur anonyme',
            'parcels_sender_name' => 'Nom expéditeur',
            'parcels_sender_phone' => 'Téléphone expéditeur',
            'parcels_receiver_name' => 'Nom destinataire',
            'parcels_receiver_phone' => 'Téléphone destinataire',
            'parcels_receiver_address' => 'Adresse destinataire',
            'parcels_origin' => 'Agence origine',
            'parcels_destination' => 'Agence destination',
            'parcels_weight' => 'Poids (kg)',
            'parcels_volume' => 'Volume (m³)',
            'parcels_value' => 'Valeur déclarée',
            'parcels_notes' => 'Notes',
            'parcels_photo' => 'Photo du colis',
            'parcels_photo_hint' => 'JPG, PNG ou WEBP — état du colis à l\'enregistrement',
            'parcels_qr_title' => 'Étiquette & QR',
            'parcels_qr_hint' => 'Scanner pour mettre à jour le statut',
            'parcels_condition' => 'État du colis',
            'parcels_print' => 'Imprimer',
            'parcels_update_status' => 'Mettre à jour',
            'parcels_processing' => 'Traitement…',
            'parcels_error' => 'Une erreur est survenue.',
            'parcels_upload_fail' => 'Échec du téléversement.',
            'parcels_update_fail' => 'Échec de la mise à jour.',
            'parcels_results' => ':count résultat(s)',
            'parcels_mode_registered' => 'Client enregistré',
            'parcels_mode_anonymous' => 'Client anonyme (téléphone)',
            'cancel' => 'Annuler',
            'parcels_col_sender' => 'Expéditeur',
            'customer_search_ph' => 'Rechercher expéditeur (nom, téléphone, code)…',
            'customer_selected' => 'Expéditeur sélectionné',
            'customer_change' => 'Changer',
            'customer_new_toggle' => 'Nouvel expéditeur',
            'customer_type' => 'Type de client',
            'customer_individual' => 'Particulier',
            'customer_company' => 'Entreprise',
            'customer_full_name' => 'Nom complet / Raison sociale',
            'customer_phone' => 'Téléphone',
            'customer_email' => 'Email (optionnel)',
            'customer_address' => 'Adresse',
            'customer_city' => 'Ville',
            'customer_country' => 'Pays',
            'customer_id_type' => 'Type pièce d\'identité',
            'customer_id_number' => 'N° pièce d\'identité',
            'customer_required' => 'Sélectionnez ou créez un expéditeur.',
            'customer_no_results' => 'Aucun client trouvé.',
            'customer_module_off' => 'Module clients non activé — exécutez la migration 005.',
            'transport_title' => 'Missions & Flotte',
            'transport_subtitle' => 'Planifier les missions, gérer la flotte et construire les manifestes.',
            'transport_new_mission' => 'Nouvelle mission',
            'transport_missions' => 'Contrôle missions',
            'transport_fleet' => 'État flotte',
            'transport_loading' => 'Chargement…',
            'transport_empty' => 'Aucune mission planifiée.',
            'transport_fleet_empty' => 'Aucun véhicule enregistré.',
            'transport_filter_status' => 'Filtrer par statut',
            'transport_refresh' => 'Actualiser',
            'transport_create_mission' => 'Planifier une mission',
            'transport_vehicle' => 'Véhicule',
            'transport_driver' => 'Chauffeur',
            'transport_origin' => 'Agence origine',
            'transport_destination' => 'Agence destination',
            'transport_create_submit' => 'Créer la mission',
            'transport_processing' => 'Traitement…',
            'transport_error' => 'Une erreur est survenue.',
            'transport_manifest' => 'Manifeste',
            'transport_pending' => 'En attente à l\'origine',
            'transport_loaded' => 'Chargés',
            'transport_add' => 'Ajouter',
            'transport_remove' => 'Retirer',
            'transport_start' => 'Démarrer',
            'transport_complete' => 'Terminer',
            'transport_parcels_count' => ':count colis',
            'transport_kpi_scheduled' => 'Planifiées',
            'transport_kpi_progress' => 'En cours',
            'transport_kpi_completed' => 'Terminées',
            'transport_kpi_fleet' => 'Véhicules dispo',
            'transport_open_manifest' => 'Manifeste',
            'transport_col_ref' => 'Référence',
            'transport_col_route' => 'Itinéraire',
            'transport_col_driver' => 'Chauffeur',
            'transport_col_vehicle' => 'Véhicule',
            'transport_col_parcels' => 'Colis',
            'transport_col_status' => 'Statut',
            'livemap_title' => 'Suivi live flotte',
            'livemap_subtitle' => 'Positions GPS en temps réel des véhicules actifs.',
            'livemap_rail_title' => 'Flotte active',
            'livemap_fleet_open' => 'Ouvrir la flotte',
            'livemap_fleet_close' => 'Fermer le panneau',
            'routes_title' => 'Historique des trajets',
            'routes_subtitle' => 'Rejouez et analysez les parcours GPS par véhicule et par date.',
            'routes_query' => 'Recherche',
            'routes_vehicle' => 'Véhicule',
            'routes_date' => 'Date',
            'routes_load' => 'Charger le trajet',
            'routes_loading' => 'Chargement…',
            'routes_stats' => 'Analyse du trajet',
            'routes_points' => 'Points GPS',
            'routes_start' => 'Départ',
            'routes_end' => 'Arrivée',
            'routes_max_speed' => 'Vitesse max',
            'routes_avg_speed' => 'Vitesse moy.',
            'routes_duration' => 'Durée',
            'routes_distance' => 'Distance',
            'routes_empty' => 'Sélectionnez un véhicule et une date.',
            'routes_no_data' => 'Aucune donnée GPS pour cette date.',
            'routes_error' => 'Impossible de charger le trajet.',
            'routes_replay' => 'Rejouer',
            'routes_fit' => 'Ajuster vue',
            'routes_select_vehicle' => 'Choisir un véhicule',
            'routes_panel_open' => 'Ouvrir la recherche',
            'routes_panel_close' => 'Fermer',
            'routes_map_loading' => 'Chargement de la carte…',
            'routes_map_ready' => 'Carte prête',
            'routes_km' => ':value km',
            'routes_speed' => ':value km/h',
            'routes_empty_hint' => 'Choisissez un véhicule et une date pour afficher le trajet sur la carte.',
            'routes_today' => 'Aujourd\'hui',
            'routes_yesterday' => 'Hier',
            'routes_quick_dates' => 'Raccourcis',
            'warehouse_title' => 'Gestion entrepôts',
            'warehouse_subtitle' => 'Emplacements physiques, zones de stockage et colis en slot.',
            'warehouse_loading' => 'Chargement de l\'entrepôt…',
            'warehouse_empty' => 'Aucun entrepôt configuré pour votre périmètre.',
            'warehouse_refresh' => 'Actualiser',
            'warehouse_error' => 'Impossible de charger l\'entrepôt.',
            'warehouse_kpi_slots' => 'Emplacements',
            'warehouse_kpi_available' => 'Disponibles',
            'warehouse_kpi_occupied' => 'Occupés',
            'warehouse_kpi_reserved' => 'Réservés',
            'warehouse_kpi_damaged' => 'Endommagés',
            'warehouse_filter_status' => 'Statut emplacement',
            'warehouse_filter_warehouse' => 'Entrepôt',
            'warehouse_filter_all' => 'Tous',
            'warehouse_slot_manage' => 'Gérer l\'emplacement',
            'warehouse_slot_status' => 'État physique',
            'warehouse_slot_assign' => 'Affecter un colis',
            'warehouse_slot_unassign' => 'Libérer le slot',
            'warehouse_slot_tracking_ph' => 'N° de suivi…',
            'warehouse_slot_update' => 'Mettre à jour',
            'warehouse_slot_assign_btn' => 'Affecter le colis',
            'warehouse_status_available' => 'Disponible',
            'warehouse_status_reserved' => 'Réservé',
            'warehouse_status_occupied' => 'Occupé',
            'warehouse_status_damaged' => 'Endommagé',
            'warehouse_zone' => 'Zone',
            'warehouse_parcels_in_slot' => 'Colis dans le slot',
            'warehouse_no_parcels' => 'Aucun colis',
            'warehouse_processing' => 'Traitement…',
            'warehouse_filter_agency' => 'Agence / hub',
            'warehouse_agency_group' => 'Site agence',
            'warehouse_no_warehouse' => 'Aucun entrepôt configuré pour cette agence.',
            'warehouse_provision' => 'Créer l\'entrepôt',
            'warehouse_provision_hint' => 'Génère un dépôt par défaut avec zones réception et expédition.',
            'warehouse_warehouses_count' => ':count entrepôt(s)',
            'agencies_title' => 'Réseau agences',
            'agencies_subtitle' => 'Hubs, succursales, effectifs et performance opérationnelle.',
            'agencies_new' => 'Nouvelle agence',
            'agencies_loading' => 'Chargement du réseau…',
            'agencies_empty' => 'Aucune agence dans votre périmètre.',
            'agencies_directory' => 'Annuaire',
            'agencies_detail' => 'Centre agence',
            'agencies_select' => 'Sélectionnez une agence pour voir les détails.',
            'agencies_create' => 'Créer l\'agence',
            'agencies_name' => 'Nom de l\'agence',
            'agencies_type' => 'Type',
            'agencies_parent' => 'Hub parent',
            'agencies_parent_ph' => 'Choisir un hub…',
            'agencies_city' => 'Ville / région',
            'agencies_address' => 'Adresse',
            'agencies_phone' => 'Téléphone',
            'agencies_code' => 'Code',
            'agencies_staff' => 'Effectif',
            'agencies_kpi_parcels' => 'Colis en stock',
            'agencies_kpi_missions' => 'Missions lancées',
            'agencies_kpi_revenue' => 'Revenu est. (FCFA)',
            'agencies_kpi_incidents' => 'Incidents ouverts',
            'agencies_kpi_hubs' => 'Hubs',
            'agencies_kpi_branches' => 'Succursales',
            'agencies_kpi_total' => 'Total agences',
            'agencies_roster' => 'Équipe affectée',
            'agencies_assign' => 'Affecter',
            'agencies_assign_ph' => 'Utilisateur non affecté…',
            'agencies_no_staff' => 'Aucun agent affecté à cette agence.',
            'agencies_refresh' => 'Actualiser',
            'agencies_error' => 'Impossible de charger les agences.',
            'agencies_processing' => 'Traitement…',
            'agencies_col_name' => 'Nom',
            'agencies_col_email' => 'E-mail',
            'agencies_col_role' => 'Rôle',
            'agencies_nav_utility' => 'Utilité',
            'agencies_nav_directory' => 'Annuaire',
            'agencies_nav_create' => 'Créer agences',
            'agencies_nav_employees' => 'Gérer employés',
            'agencies_nav_stats' => 'Statistiques',
            'agencies_nav_performance' => 'Performances',
            'agencies_edit' => 'Modifier l\'agence',
            'agencies_edit_subtitle' => 'Mettre à jour les informations de l\'agence.',
            'agencies_create_subtitle' => 'Ajouter un hub, une succursale ou un partenaire au réseau.',
            'agencies_employees_subtitle' => 'Affecter et gérer les équipes par agence.',
            'agencies_stats_subtitle' => 'Vue consolidée du réseau et des indicateurs clés.',
            'agencies_performance_subtitle' => 'Comparaison des performances opérationnelles par site.',
            'agencies_save' => 'Enregistrer',
            'agencies_back' => 'Retour à l\'annuaire',
            'agencies_unassign' => 'Retirer',
            'agencies_email' => 'E-mail',
            'agencies_actions' => 'Actions',
            'agencies_view_edit' => 'Modifier',
            'agencies_view_employees' => 'Équipe',
            'users_title' => 'Annuaire utilisateurs',
            'users_subtitle' => 'Rôles, accès, affectations agence et activité récente.',
            'users_new' => 'Nouveau compte',
            'users_loading' => 'Chargement de l\'annuaire…',
            'users_empty' => 'Aucun utilisateur dans votre périmètre.',
            'users_refresh' => 'Actualiser',
            'users_error' => 'Impossible de charger les utilisateurs.',
            'users_processing' => 'Traitement…',
            'users_kpi_total' => 'Total comptes',
            'users_kpi_active' => 'Actifs',
            'users_kpi_suspended' => 'Suspendus',
            'users_kpi_unassigned' => 'Sans agence',
            'users_filter_role' => 'Filtrer par rôle',
            'users_filter_status' => 'Filtrer par statut',
            'users_filter_agency' => 'Filtrer par agence',
            'users_filter_all' => 'Tous',
            'users_col_name' => 'Nom',
            'users_col_email' => 'E-mail',
            'users_col_role' => 'Rôle',
            'users_col_agency' => 'Agence',
            'users_col_status' => 'Statut',
            'users_col_last_login' => 'Dernière connexion',
            'users_col_actions' => 'Actions',
            'users_global' => 'Global',
            'users_never_login' => 'Jamais',
            'users_create' => 'Créer le compte',
            'users_first_name' => 'Prénom',
            'users_last_name' => 'Nom',
            'users_email' => 'Adresse e-mail',
            'users_password' => 'Mot de passe temporaire',
            'users_role' => 'Rôle',
            'users_agency' => 'Affectation agence',
            'users_agency_global' => 'Global (aucune agence)',
            'users_change_role' => 'Modifier le rôle',
            'users_save_role' => 'Enregistrer',
            'users_activity' => 'Activité récente',
            'users_activity_empty' => 'Aucune activité récente.',
            'users_suspend' => 'Suspendre',
            'users_activate' => 'Activer',
            'users_confirm_status' => 'Changer le statut de cet utilisateur en :status ?',
            'users_status_active' => 'Actif',
            'users_status_inactive' => 'Inactif',
            'users_status_suspended' => 'Suspendu',
            'users_results' => ':count résultat(s)',
            'nav_account' => 'Compte',
            'nav_system' => 'Système',
            'profile' => 'Profil',
            'settings' => 'Paramètres',
            'notifications' => 'Notifications',
            'activity_logs' => 'Journal d\'activité',
            'audit_logs' => 'Journal d\'audit',
            'account_nav_utility' => 'Compte & système',
            'profile_title' => 'Mon profil',
            'profile_subtitle' => 'Informations personnelles, préférences et sécurité du compte.',
            'profile_loading' => 'Chargement du profil…',
            'profile_error' => 'Impossible de charger le profil.',
            'profile_saved' => 'Profil enregistré.',
            'profile_password_saved' => 'Mot de passe mis à jour.',
            'profile_section_identity' => 'Identité',
            'profile_section_security' => 'Sécurité',
            'profile_section_preferences' => 'Préférences',
            'profile_role' => 'Rôle',
            'profile_agency' => 'Agence',
            'profile_member_since' => 'Membre depuis',
            'profile_last_login' => 'Dernière connexion',
            'profile_locale' => 'Langue de l\'interface',
            'profile_current_password' => 'Mot de passe actuel',
            'profile_new_password' => 'Nouveau mot de passe',
            'profile_confirm_password' => 'Confirmer le mot de passe',
            'profile_change_password' => 'Changer le mot de passe',
            'profile_save' => 'Enregistrer le profil',
            'settings_title' => 'Paramètres système',
            'settings_subtitle' => 'Configuration globale de la plateforme ColisTrak.',
            'settings_global_title' => 'Configuration globale : entreprise, devises, taxes, fuseau horaire, langue, numéros de suivi et e-mails.',
            'settings_loading' => 'Chargement des paramètres…',
            'settings_error' => 'Impossible de charger les paramètres.',
            'settings_saved' => 'Paramètres enregistrés.',
            'settings_empty' => 'Aucun paramètre configuré.',
            'settings_save' => 'Enregistrer',
            'settings_save_section' => 'Enregistrer cette section',
            'settings_tracking_preview' => 'Aperçu du numéro de suivi',
            'settings_section_company' => 'Entreprise',
            'settings_section_callcenter' => 'Centre d\'appels chauffeurs',
            'settings_section_webrtc' => 'VoIP / WebRTC',
            'settings_section_push' => 'Notifications push (FCM)',
            'settings_section_livekit' => 'LiveKit SFU (visio)',
            'settings_field_livekit_enabled' => 'LiveKit activé',
            'settings_field_livekit_url' => 'URL serveur LiveKit (wss://…)',
            'settings_field_livekit_api_key' => 'Clé API LiveKit',
            'settings_field_livekit_api_secret' => 'Secret API LiveKit',
            'settings_field_livekit_token_ttl' => 'Durée token (secondes)',
            'settings_section_sla' => 'SLA Communication',
            'settings_field_sla_enabled' => 'Alertes SLA activées',
            'settings_field_sla_queue_wait' => 'Délai max file d\'attente (min)',
            'settings_field_sla_missed_calls' => 'Seuil appels manqués / heure',
            'settings_field_sla_dispatch_reply' => 'Délai max réponse dispatch (min)',
            'settings_field_sla_cooldown' => 'Cooldown alerte (min)',
            'settings_field_webrtc_stun' => 'Serveurs STUN (séparés par des virgules)',
            'settings_field_webrtc_turn' => 'URL TURN',
            'settings_field_webrtc_turn_user' => 'Utilisateur TURN',
            'settings_field_webrtc_turn_cred' => 'Mot de passe TURN',
            'settings_field_webrtc_recording' => 'Enregistrement des appels activé',
            'settings_field_recording_retention' => 'Rétention enregistrements (jours)',
            'settings_field_push_enabled' => 'Notifications push activées',
            'settings_field_push_fcm_key' => 'Clé serveur FCM (Firebase)',
            'settings_section_currency' => 'Devises',
            'settings_field_callcenter_name' => 'Nom affiché',
            'settings_field_callcenter_phone' => 'Ligne principale',
            'settings_field_callcenter_phone_secondary' => 'Ligne secours',
            'settings_field_callcenter_whatsapp' => 'WhatsApp',
            'settings_field_callcenter_hours' => 'Horaires affichés',
            'settings_field_callcenter_callback' => 'Rappels chauffeurs activés',
            'settings_section_tax' => 'Taxes',
            'settings_section_timezone' => 'Fuseau horaire',
            'settings_section_language' => 'Langue',
            'settings_section_tracking' => 'Format des numéros de suivi',
            'settings_section_email' => 'Configuration des e-mails',
            'settings_field_company_name' => 'Nom commercial',
            'settings_field_company_legal' => 'Raison sociale',
            'settings_field_company_registration' => 'N° d\'immatriculation / RCCM',
            'settings_field_company_address' => 'Adresse',
            'settings_field_company_city' => 'Ville',
            'settings_field_company_country' => 'Pays',
            'settings_field_company_phone' => 'Téléphone',
            'settings_field_company_email' => 'E-mail de contact',
            'settings_field_company_website' => 'Site web',
            'settings_field_currency_default' => 'Devise principale',
            'settings_field_currency_secondary' => 'Devise secondaire',
            'settings_field_currency_symbol_position' => 'Position du symbole',
            'settings_field_currency_decimals' => 'Décimales affichées',
            'settings_field_tax_vat_enabled' => 'TVA activée',
            'settings_field_tax_vat_rate' => 'Taux de TVA (%)',
            'settings_field_tax_vat_label' => 'Libellé fiscal',
            'settings_field_tax_prices_include' => 'Prix TTC par défaut',
            'settings_field_timezone' => 'Fuseau horaire',
            'settings_field_default_locale' => 'Langue par défaut',
            'settings_field_fallback_locale' => 'Langue de secours',
            'settings_field_tracking_prefix' => 'Préfixe',
            'settings_field_tracking_separator' => 'Séparateur',
            'settings_field_tracking_include_date' => 'Inclure la date',
            'settings_field_tracking_date_format' => 'Format de date',
            'settings_field_tracking_seq_length' => 'Longueur du compteur',
            'settings_field_email_enabled' => 'Envoi d\'e-mails activé',
            'settings_field_email_from_name' => 'Nom de l\'expéditeur',
            'settings_field_email_from_address' => 'Adresse expéditeur',
            'settings_field_email_reply_to' => 'Adresse de réponse',
            'settings_field_email_smtp_host' => 'Serveur SMTP',
            'settings_field_email_smtp_port' => 'Port SMTP',
            'settings_field_email_smtp_encryption' => 'Chiffrement',
            'settings_field_email_smtp_username' => 'Utilisateur SMTP',
            'settings_field_email_smtp_password' => 'Mot de passe SMTP',
            'settings_option_symbol_after' => 'Après le montant',
            'settings_option_symbol_before' => 'Avant le montant',
            'settings_option_locale_fr' => 'Français',
            'settings_option_locale_en' => 'English',
            'settings_option_sep_dash' => 'Tiret (-)',
            'settings_option_sep_none' => 'Aucun',
            'settings_option_sep_slash' => 'Slash (/)',
            'settings_option_date_ymd' => 'AAAAMMJJ',
            'settings_option_date_ymd_short' => 'AAMMJJ',
            'settings_option_date_iso' => 'AAAA-MM-JJ',
            'settings_option_encryption_none' => 'Aucun',
            'settings_group_general' => 'Général',
            'settings_group_audit' => 'Audit',
            'settings_group_tracking' => 'Suivi public',
            'settings_group_delivery' => 'Livraison',
            'settings_group_notifications' => 'Notifications',
            'notifications_title' => 'Notifications',
            'notifications_subtitle' => 'Alertes système et mises à jour opérationnelles.',
            'notifications_loading' => 'Chargement des notifications…',
            'notifications_error' => 'Impossible de charger les notifications.',
            'notifications_empty' => 'Aucune notification.',
            'notifications_mark_read' => 'Marquer comme lu',
            'notifications_mark_all_read' => 'Tout marquer comme lu',
            'notifications_filter_all' => 'Toutes',
            'notifications_filter_unread' => 'Non lues',
            'notifications_kpi_total' => 'Total',
            'notifications_kpi_unread' => 'Non lues',
            'notifications_kpi_today' => 'Aujourd\'hui',
            'notifications_kpi_parcels' => 'Colis',
            'notifications_kpi_missions' => 'Missions',
            'notifications_kpi_payments' => 'Paiements',
            'notifications_kpi_system' => 'Système',
            'notifications_filter_parcel' => 'Colis',
            'notifications_filter_mission' => 'Missions',
            'notifications_filter_payment' => 'Paiements',
            'notifications_filter_system' => 'Système',
            'notifications_search_placeholder' => 'Rechercher une notification…',
            'notifications_group_today' => 'Aujourd\'hui',
            'notifications_group_yesterday' => 'Hier',
            'notifications_group_older' => 'Plus ancien',
            'notifications_detail_title' => 'Détail',
            'notifications_mark_unread' => 'Marquer comme non lu',
            'notifications_view_related' => 'Voir l\'élément lié',
            'notifications_channel_internal' => 'Interne',
            'notifications_channel_email' => 'E-mail',
            'notifications_channel_sms' => 'SMS',
            'notifications_channel_whatsapp' => 'WhatsApp',
            'notifications_channel_push' => 'Push',
            'notifications_type_parcel' => 'Colis',
            'notifications_type_mission' => 'Mission',
            'notifications_type_payment' => 'Paiement',
            'notifications_type_system' => 'Système',
            'notifications_read_at' => 'Lu le',
            'notifications_received_at' => 'Reçu le',
            'notifications_relative_now' => 'À l\'instant',
            'notifications_relative_minutes' => 'Il y a %d min',
            'notifications_relative_hours' => 'Il y a %d h',
            'notifications_relative_days' => 'Il y a %d j',
            'activity_logs_title' => 'Journal d\'activité',
            'activity_logs_subtitle' => 'Événements applicatifs et actions utilisateurs.',
            'activity_logs_loading' => 'Chargement du journal…',
            'activity_logs_error' => 'Impossible de charger le journal.',
            'activity_logs_empty' => 'Aucune entrée d\'activité.',
            'activity_logs_col_time' => 'Date',
            'activity_logs_col_user' => 'Utilisateur',
            'activity_logs_col_level' => 'Niveau',
            'activity_logs_col_message' => 'Description',
            'activity_logs_col_ip' => 'IP',
            'activity_logs_filter_level' => 'Niveau',
            'audit_logs_title' => 'Journal d\'audit',
            'audit_logs_subtitle' => 'Traçabilité des modifications sensibles et conformité.',
            'audit_logs_loading' => 'Chargement de l\'audit…',
            'audit_logs_error' => 'Impossible de charger l\'audit.',
            'audit_logs_empty' => 'Aucune entrée d\'audit.',
            'audit_logs_col_time' => 'Date',
            'audit_logs_col_user' => 'Utilisateur',
            'audit_logs_col_action' => 'Action',
            'audit_logs_col_entity' => 'Entité',
            'audit_logs_col_changes' => 'Modifications',
            'audit_logs_col_ip' => 'IP',
            'audit_logs_filter_action' => 'Action',
            'audit_logs_filter_entity' => 'Type d\'entité',
            'log_level_info' => 'Info',
            'log_level_warning' => 'Avertissement',
            'log_level_error' => 'Erreur',
            'livemap_loading' => 'Chargement des positions…',
            'livemap_empty' => 'Aucun véhicule actif sur la carte.',
            'livemap_sync' => 'Synchroniser',
            'livemap_auto' => 'Auto 8s',
            'livemap_stopped' => 'À l\'arrêt',
            'livemap_speed' => ':speed km/h',
            'livemap_no_mission' => 'Sans mission',
            'livemap_last_ping' => 'Dernier signal',
            'livemap_driver' => 'Chauffeur',
            'livemap_mission' => 'Mission',
            'livemap_speed_label' => 'Vitesse',
            'livemap_vehicles' => ':count véhicule(s)',
            'livemap_fit_all' => 'Tout afficher',
            'livemap_fullscreen' => 'Plein écran',
            'livemap_exit_fullscreen' => 'Quitter le plein écran',
            'livemap_error' => 'Impossible de charger les positions.',
            'livemap_style_streets' => 'Rues',
            'livemap_style_satellite' => 'Satellite',
            'livemap_style_hybrid' => 'Hybride',
            'livemap_style_3d' => '3D Relief',
            'livemap_terrain' => 'Relief 3D',
            'livemap_follow' => 'Suivre',
            'livemap_trails' => 'Trajets',
            'livemap_vehicles_layer' => 'Véhicules',
            'livemap_gps_live' => 'GPS actif',
            'livemap_parked' => 'Au dépôt',
            'livemap_at_agency' => 'Position agence',
            'livemap_fleet_total' => ':total flotte · :live GPS',
            'livemap_vehicle_info' => 'Fiche véhicule',
            'livemap_vehicle_type' => 'Type',
            'livemap_vehicle_status' => 'Statut',
            'livemap_vehicle_capacity' => 'Capacité',
            'livemap_vehicle_brand' => 'Marque',
            'vehicle_type_truck' => 'Camion',
            'vehicle_type_van' => 'Fourgon',
            'vehicle_type_motorcycle' => 'Moto',
            'vehicles' => 'Gestion véhicules',
            'vehicles_title' => 'Gestion des véhicules',
            'vehicles_subtitle' => 'Flotte, immatriculations, capacités et statuts opérationnels.',
            'vehicles_insurance_title' => 'Assurance flotte',
            'vehicles_insurance_subtitle' => 'Contrats, échéances et couvertures par véhicule.',
            'vehicles_maint_title' => 'Entretien',
            'vehicles_maint_subtitle' => 'Interventions, révisions et planning de maintenance.',
            'vehicles_fuel_title' => 'Carburant',
            'vehicles_fuel_subtitle' => 'Pleins, coûts et consommation par véhicule.',
            'vehicles_mileage_title' => 'Kilométrage',
            'vehicles_mileage_subtitle' => 'Relevés d\'odomètre et historique kilométrique.',
            'vehicles_nav_utility' => 'Utilité',
            'vehicles_nav_fleet' => 'Flotte',
            'vehicles_nav_insurance' => 'Assurance',
            'vehicles_nav_maintenance' => 'Entretien',
            'vehicles_nav_fuel' => 'Carburant',
            'vehicles_nav_mileage' => 'Kilométrage',
            'vehicles_tab_fleet' => 'Flotte',
            'vehicles_tab_insurance' => 'Assurance',
            'vehicles_loading' => 'Chargement de la flotte…',
            'vehicles_empty' => 'Aucun véhicule enregistré.',
            'vehicles_refresh' => 'Actualiser',
            'vehicles_error' => 'Impossible de charger les véhicules.',
            'vehicles_processing' => 'Traitement…',
            'vehicles_save' => 'Enregistrer',
            'vehicles_new' => 'Nouveau véhicule',
            'vehicles_edit' => 'Modifier véhicule',
            'vehicles_form_subtitle_new' => 'Enregistrer un véhicule dans la flotte.',
            'vehicles_form_subtitle_edit' => 'Mettre à jour les informations du véhicule.',
            'vehicles_form_identity' => 'Identité',
            'vehicles_form_type' => 'Type de véhicule',
            'vehicles_form_assignment' => 'Affectation',
            'vehicles_form_specs' => 'Capacité & statut',
            'vehicles_form_preview' => 'Aperçu',
            'vehicles_registration_ph' => 'AB-123-CD',
            'vehicles_brand_ph' => 'Mercedes, Toyota…',
            'vehicles_form_hint' => 'Les champs marqués * sont obligatoires.',
            'vehicles_registration' => 'Immatriculation',
            'vehicles_type' => 'Type',
            'vehicles_brand' => 'Marque',
            'vehicles_agency' => 'Agence',
            'vehicles_capacity_kg' => 'Capacité (kg)',
            'vehicles_capacity_m3' => 'Capacité (m³)',
            'vehicles_status' => 'Statut',
            'vehicles_odometer' => 'Kilométrage',
            'vehicles_col_registration' => 'Immatriculation',
            'vehicles_col_type' => 'Type',
            'vehicles_col_agency' => 'Agence',
            'vehicles_col_status' => 'Statut',
            'vehicles_col_odometer' => 'Km',
            'vehicles_col_actions' => 'Actions',
            'vehicles_kpi_total' => 'Total flotte',
            'vehicles_kpi_available' => 'Disponibles',
            'vehicles_kpi_transit' => 'En transit',
            'vehicles_kpi_maintenance' => 'En maintenance',
            'vehicles_insurance_provider' => 'Assureur',
            'vehicles_insurance_policy' => 'N° de police',
            'vehicles_insurance_coverage' => 'Couverture',
            'vehicles_insurance_premium' => 'Prime',
            'vehicles_insurance_start' => 'Date de début',
            'vehicles_insurance_end' => 'Date de fin',
            'vehicles_insurance_period' => 'Validité',
            'vehicles_insurance_add' => 'Ajouter assurance',
            'vehicles_insurance_edit' => 'Modifier assurance',
            'vehicles_insurance_form_subtitle_new' => 'Enregistrer un contrat d\'assurance pour un véhicule.',
            'vehicles_insurance_form_subtitle_edit' => 'Mettre à jour les informations du contrat.',
            'vehicles_insurance_form_vehicle' => 'Véhicule assuré',
            'vehicles_insurance_form_policy' => 'Contrat',
            'vehicles_insurance_form_coverage' => 'Couverture & prime',
            'vehicles_insurance_form_validity' => 'Période de validité',
            'vehicles_insurance_provider_ph' => 'Nom de l\'assureur',
            'vehicles_insurance_policy_ph' => 'N° de police',
            'vehicles_coverage_comprehensive' => 'Tous risques',
            'vehicles_coverage_liability' => 'Responsabilité',
            'vehicles_coverage_third_party' => 'Tiers',
            'vehicles_insurance_empty' => 'Aucun contrat d\'assurance.',
            'vehicles_kpi_ins_active' => 'Actifs',
            'vehicles_kpi_ins_expiring' => 'Expire bientôt',
            'vehicles_kpi_ins_expired' => 'Expirés',
            'vehicles_maint_type' => 'Type d\'intervention',
            'vehicles_maint_vendor' => 'Prestataire',
            'vehicles_maint_cost' => 'Coût',
            'vehicles_maint_date' => 'Date',
            'vehicles_maint_next_date' => 'Prochaine échéance',
            'vehicles_maint_next_km' => 'Prochain km',
            'vehicles_maint_add' => 'Nouvel entretien',
            'vehicles_maint_edit' => 'Modifier entretien',
            'vehicles_maint_form_subtitle_new' => 'Enregistrer une intervention ou une révision.',
            'vehicles_maint_form_subtitle_edit' => 'Mettre à jour les informations d\'entretien.',
            'vehicles_maint_form_vehicle' => 'Véhicule',
            'vehicles_maint_form_intervention' => 'Intervention',
            'vehicles_maint_form_details' => 'Détails',
            'vehicles_maint_form_schedule' => 'Prochaine échéance',
            'vehicles_maint_name' => 'Intitulé',
            'vehicles_maint_name_ph' => 'Révision 50 000 km, freins…',
            'vehicles_maint_type_service' => 'Révision',
            'vehicles_maint_type_repair' => 'Réparation',
            'vehicles_maint_type_inspection' => 'Contrôle',
            'vehicles_maint_type_tires' => 'Pneus',
            'vehicles_maint_status_completed' => 'Terminé',
            'vehicles_maint_status_scheduled' => 'Planifié',
            'vehicles_maint_empty' => 'Aucun entretien enregistré.',
            'vehicles_kpi_maint_scheduled' => 'Planifiés',
            'vehicles_kpi_maint_done' => 'Terminés',
            'vehicles_fuel_liters' => 'Litres',
            'vehicles_fuel_cost' => 'Coût',
            'vehicles_fuel_type' => 'Carburant',
            'vehicles_fuel_station' => 'Station',
            'vehicles_fuel_date' => 'Date',
            'vehicles_fuel_add' => 'Nouveau plein',
            'vehicles_fuel_edit' => 'Modifier plein',
            'vehicles_fuel_form_subtitle_new' => 'Enregistrer un plein de carburant.',
            'vehicles_fuel_form_subtitle_edit' => 'Mettre à jour les informations du plein.',
            'vehicles_fuel_form_vehicle' => 'Véhicule',
            'vehicles_fuel_form_fill' => 'Plein',
            'vehicles_fuel_form_datetime' => 'Date & kilométrage',
            'vehicles_fuel_station_ph' => 'Total, Shell…',
            'vehicles_fuel_type_diesel' => 'Diesel',
            'vehicles_fuel_type_gasoline' => 'Essence',
            'vehicles_fuel_type_electric' => 'Électrique',
            'vehicles_fuel_empty' => 'Aucun plein enregistré.',
            'vehicles_kpi_fuel_liters' => 'Litres total',
            'vehicles_kpi_fuel_cost' => 'Coût total',
            'vehicles_mileage_km' => 'Kilométrage',
            'vehicles_mileage_date' => 'Date',
            'vehicles_mileage_add' => 'Nouveau relevé',
            'vehicles_mileage_edit' => 'Modifier relevé',
            'vehicles_mileage_form_subtitle_new' => 'Saisir un relevé d\'odomètre.',
            'vehicles_mileage_form_subtitle_edit' => 'Mettre à jour le relevé kilométrique.',
            'vehicles_mileage_form_vehicle' => 'Véhicule',
            'vehicles_mileage_form_reading' => 'Relevé',
            'vehicles_mileage_notes_ph' => 'Commentaire optionnel…',
            'vehicles_mileage_last_reading' => 'Dernier relevé : :km km',
            'vehicles_mileage_delta' => '+:km km',
            'vehicles_mileage_error_low' => 'Le kilométrage doit être supérieur au dernier relevé (:km km).',
            'vehicles_mileage_source_manual' => 'Manuel',
            'vehicles_mileage_source_fuel' => 'Plein',
            'vehicles_mileage_source_maintenance' => 'Entretien',
            'vehicles_mileage_source_gps' => 'GPS',
            'vehicles_mileage_empty' => 'Aucun relevé kilométrique.',
            'vehicles_mileage_source' => 'Source',
            'vehicles_notes' => 'Notes',
            'vehicles_tab_fuel' => 'Carburant',
            'vehicles_tab_mileage' => 'Kilométrage',
            'route_network' => 'Gestion itinéraires',
            'route_net_nav_utility' => 'Utilité',
            'route_net_nav_routes' => 'Itinéraires',
            'route_net_nav_cities' => 'Villes',
            'route_net_nav_distances' => 'Distances',
            'route_net_nav_costs' => 'Coûts',
            'route_net_title' => 'Itinéraires réseau',
            'route_net_subtitle' => 'Définir les liaisons entre villes, distances et statuts opérationnels.',
            'route_net_cities_title' => 'Villes du réseau',
            'route_net_cities_subtitle' => 'Référentiel des villes desservies par le réseau logistique.',
            'route_net_distances_title' => 'Distances & durées',
            'route_net_distances_subtitle' => 'Mettre à jour les distances et temps de parcours par liaison.',
            'route_net_costs_title' => 'Coûts par itinéraire',
            'route_net_costs_subtitle' => 'Suivre les coûts d\'exploitation, carburant, péages et autres charges.',
            'route_net_loading' => 'Chargement…',
            'route_net_empty' => 'Aucune donnée.',
            'route_net_refresh' => 'Actualiser',
            'route_net_error' => 'Opération impossible.',
            'route_net_save' => 'Enregistrer',
            'route_net_new' => 'Nouvel itinéraire',
            'route_net_edit' => 'Modifier',
            'route_net_city_new' => 'Nouvelle ville',
            'route_net_city_edit' => 'Modifier la ville',
            'route_net_distance_edit' => 'Mettre à jour la distance',
            'route_net_cost_new' => 'Nouveau coût',
            'route_net_cost_edit' => 'Modifier le coût',
            'route_net_form_subtitle_new' => 'Renseignez les informations de la liaison.',
            'route_net_form_subtitle_edit' => 'Modifiez les informations de la liaison.',
            'route_net_city_form_subtitle_new' => 'Ajoutez une ville au référentiel réseau.',
            'route_net_city_form_subtitle_edit' => 'Modifiez les informations de la ville.',
            'route_net_distance_form_subtitle' => 'Ajustez la distance et la durée de parcours.',
            'route_net_cost_form_subtitle_new' => 'Saisissez un coût lié à un itinéraire.',
            'route_net_cost_form_subtitle_edit' => 'Modifiez l\'entrée de coût.',
            'route_net_col_code' => 'Code',
            'route_net_col_name' => 'Nom',
            'route_net_col_origin' => 'Origine',
            'route_net_col_destination' => 'Destination',
            'route_net_col_distance' => 'Distance',
            'route_net_col_duration' => 'Durée',
            'route_net_col_status' => 'Statut',
            'route_net_col_road_type' => 'Type de route',
            'route_net_col_actions' => 'Actions',
            'route_net_col_region' => 'Région',
            'route_net_col_country' => 'Pays',
            'route_net_col_active' => 'Active',
            'route_net_col_route' => 'Itinéraire',
            'route_net_col_cost_type' => 'Type',
            'route_net_col_label' => 'Libellé',
            'route_net_col_amount' => 'Montant',
            'route_net_route_code' => 'Code itinéraire',
            'route_net_route_name' => 'Nom de la liaison',
            'route_net_origin' => 'Ville d\'origine',
            'route_net_destination' => 'Ville de destination',
            'route_net_distance_km' => 'Distance (km)',
            'route_net_duration_min' => 'Durée (min)',
            'route_net_road_type' => 'Type de route',
            'route_net_status' => 'Statut',
            'route_net_notes' => 'Notes',
            'route_net_city_name' => 'Nom de la ville',
            'route_net_city_code' => 'Code',
            'route_net_city_region' => 'Région',
            'route_net_city_country' => 'Code pays',
            'route_net_city_lat' => 'Latitude',
            'route_net_city_lng' => 'Longitude',
            'route_net_city_active' => 'Ville active',
            'route_net_cost_route' => 'Itinéraire',
            'route_net_cost_type' => 'Type de coût',
            'route_net_cost_label' => 'Libellé',
            'route_net_cost_amount' => 'Montant',
            'route_net_cost_currency' => 'Devise',
            'route_net_kpi_total' => 'Itinéraires',
            'route_net_kpi_active' => 'Actifs',
            'route_net_kpi_with_distance' => 'Avec distance',
            'route_net_kpi_avg_km' => 'Distance moy.',
            'route_net_kpi_cities_total' => 'Villes',
            'route_net_kpi_cities_active' => 'Actives',
            'route_net_kpi_cost_entries' => 'Entrées',
            'route_net_kpi_total_cost' => 'Total coûts',
            'route_net_status_active' => 'Actif',
            'route_net_status_inactive' => 'Inactif',
            'route_net_status_planned' => 'Planifié',
            'route_net_road_highway' => 'Autoroute',
            'route_net_road_national' => 'Route nationale',
            'route_net_road_urban' => 'Urbain',
            'route_net_road_mixed' => 'Mixte',
            'route_net_cost_operating' => 'Exploitation',
            'route_net_cost_fuel' => 'Carburant',
            'route_net_cost_toll' => 'Péage',
            'route_net_cost_labor' => 'Main-d\'œuvre',
            'route_net_cost_other' => 'Autre',
            'route_net_km' => ':value km',
            'route_net_min' => ':value min',
            'route_net_form_hint' => 'Les champs marqués * sont obligatoires.',
            'route_net_form_identity' => 'Identification',
            'route_net_form_cities' => 'Villes',
            'route_net_form_metrics' => 'Métriques',
            'route_net_form_preview' => 'Aperçu',
            'drivers' => 'Gestion chauffeurs',
            'drivers_nav_utility' => 'Utilité',
            'drivers_nav_performance' => 'Performances',
            'drivers_nav_deliveries' => 'Livraisons',
            'drivers_nav_availability' => 'Disponibilités',
            'drivers_tab_drivers' => 'Chauffeurs',
            'drivers_tab_profile' => 'Profils',
            'drivers_title' => 'Chauffeurs',
            'drivers_subtitle' => 'Vue d\'ensemble de la flotte de conducteurs et de leur statut.',
            'drivers_profile_title' => 'Profil chauffeur',
            'drivers_profile_subtitle' => 'Fiche détaillée, missions récentes et activité.',
            'drivers_perf_title' => 'Performances',
            'drivers_perf_subtitle' => 'Classement et scores basés sur les missions et livraisons.',
            'drivers_deliveries_title' => 'Livraisons',
            'drivers_deliveries_subtitle' => 'Historique des missions terminées par chauffeur.',
            'drivers_avail_title' => 'Disponibilités',
            'drivers_avail_subtitle' => 'Statut opérationnel et disponibilité de chaque chauffeur.',
            'drivers_loading' => 'Chargement…',
            'drivers_empty' => 'Aucun chauffeur trouvé.',
            'drivers_refresh' => 'Actualiser',
            'drivers_error' => 'Opération impossible.',
            'drivers_save' => 'Enregistrer',
            'drivers_edit' => 'Modifier',
            'drivers_view_profile' => 'Voir le profil',
            'drivers_select' => 'Choisir un chauffeur',
            'drivers_col_name' => 'Nom',
            'drivers_col_email' => 'E-mail',
            'drivers_col_agency' => 'Agence',
            'drivers_col_status' => 'Statut compte',
            'drivers_col_availability' => 'Disponibilité',
            'drivers_col_missions' => 'Missions',
            'drivers_col_score' => 'Score',
            'drivers_col_actions' => 'Actions',
            'drivers_col_reference' => 'Référence',
            'drivers_col_route' => 'Itinéraire',
            'drivers_col_vehicle' => 'Véhicule',
            'drivers_col_parcels' => 'Colis',
            'drivers_col_date' => 'Date',
            'drivers_kpi_total' => 'Chauffeurs',
            'drivers_kpi_available' => 'Disponibles',
            'drivers_kpi_on_mission' => 'En mission',
            'drivers_kpi_off_duty' => 'Hors service',
            'drivers_kpi_avg_score' => 'Score moy.',
            'drivers_kpi_deliveries' => 'Livraisons',
            'drivers_kpi_parcels' => 'Colis livrés',
            'drivers_avail_edit' => 'Modifier disponibilité',
            'drivers_avail_form_subtitle' => 'Mettre à jour le statut opérationnel du chauffeur.',
            'drivers_avail_status' => 'Statut',
            'drivers_avail_notes' => 'Notes',
            'drivers_avail_available' => 'Disponible',
            'drivers_avail_on_mission' => 'En mission',
            'drivers_avail_off_duty' => 'Hors service',
            'drivers_avail_unavailable' => 'Indisponible',
            'drivers_status_active' => 'Actif',
            'drivers_status_inactive' => 'Inactif',
            'drivers_profile_missions' => 'Missions récentes',
            'drivers_profile_activity' => 'Activité',
            'drivers_profile_metrics' => 'Indicateurs',
            'drivers_metric_missions_total' => 'Missions totales',
            'drivers_metric_missions_completed' => 'Missions terminées',
            'drivers_metric_missions_active' => 'Missions actives',
            'drivers_metric_parcels_delivered' => 'Colis livrés',
            'drivers_metric_score' => 'Score performance',
            'drivers_last_login' => 'Dernière connexion',
            'customers_mgmt' => 'Gestion clients',
            'customers_nav_consult' => 'Consulter',
            'customers_nav_history' => 'Historique',
            'customers_nav_shipments' => 'Expéditions',
            'customers_nav_payments' => 'Paiements',
            'customers_nav_statistics' => 'Statistiques',
            'customers_nav_loyalty' => 'Fidélité',
            'customers_title' => 'Clients',
            'customers_subtitle' => 'Répertoire des expéditeurs enregistrés.',
            'customers_create_title' => 'Nouveau client',
            'customers_create_subtitle' => 'Enregistrer un expéditeur dans le référentiel.',
            'customers_profile_title' => 'Profil client',
            'customers_profile_subtitle' => 'Informations, indicateurs et activité du client.',
            'customers_edit_title' => 'Modifier le client',
            'customers_edit_subtitle' => 'Mettre à jour les informations du client.',
            'customers_shipments_title' => 'Expéditions client',
            'customers_shipments_subtitle' => 'Colis envoyés par ce client.',
            'customers_history_title' => 'Historique',
            'customers_history_subtitle' => 'Suivi des changements de statut des colis.',
            'customers_payments_title' => 'Paiements',
            'customers_payments_subtitle' => 'Paiements liés aux expéditions du client.',
            'customers_stats_title' => 'Statistiques',
            'customers_stats_subtitle' => 'Indicateurs d\'activité et de volume.',
            'customers_loyalty_title' => 'Fidélité',
            'customers_loyalty_subtitle' => 'Programme de fidélité et niveau du client.',
            'customers_loading' => 'Chargement…',
            'customers_empty' => 'Aucun client trouvé.',
            'customers_refresh' => 'Actualiser',
            'customers_error' => 'Opération impossible.',
            'customers_save' => 'Enregistrer',
            'customers_new' => 'Nouveau client',
            'customers_edit' => 'Modifier',
            'customers_view_profile' => 'Voir le profil',
            'customers_select' => 'Choisir un client',
            'customers_col_code' => 'Code',
            'customers_col_name' => 'Nom',
            'customers_col_phone' => 'Téléphone',
            'customers_col_email' => 'E-mail',
            'customers_col_type' => 'Type',
            'customers_col_city' => 'Ville',
            'customers_col_status' => 'Statut',
            'customers_col_shipments' => 'Expéditions',
            'customers_col_actions' => 'Actions',
            'customers_col_tracking' => 'N° suivi',
            'customers_col_receiver' => 'Destinataire',
            'customers_col_route' => 'Itinéraire',
            'customers_col_payment' => 'Paiement',
            'customers_col_amount' => 'Montant',
            'customers_col_date' => 'Date',
            'customers_col_from' => 'De',
            'customers_col_to' => 'Vers',
            'customers_col_location' => 'Lieu',
            'customers_kpi_total' => 'Clients',
            'customers_kpi_active' => 'Actifs',
            'customers_kpi_blocked' => 'Bloqués',
            'customers_kpi_company' => 'Entreprises',
            'customers_kpi_shipments' => 'Expéditions',
            'customers_kpi_delivered' => 'Livrés',
            'customers_kpi_spent' => 'Volume total',
            'customers_kpi_payments' => 'Paiements',
            'customers_type_individual' => 'Particulier',
            'customers_type_company' => 'Entreprise',
            'customers_status_active' => 'Actif',
            'customers_status_blocked' => 'Bloqué',
            'customers_status_archived' => 'Archivé',
            'customers_form_identity' => 'Identité',
            'customers_form_contact' => 'Contact',
            'customers_form_address' => 'Adresse',
            'customers_form_hint' => 'Les champs marqués * sont obligatoires.',
            'customers_form_notes' => 'Notes internes',
            'customers_loyalty_tier' => 'Niveau',
            'customers_loyalty_points' => 'Points',
            'customers_loyalty_next' => 'Prochain niveau',
            'customers_loyalty_shipments_needed' => ':count expéditions restantes',
            'customers_loyalty_bronze' => 'Bronze',
            'customers_loyalty_silver' => 'Argent',
            'customers_loyalty_gold' => 'Or',
            'customers_loyalty_platinum' => 'Platine',
            'customers_metric_shipments_total' => 'Expéditions totales',
            'customers_metric_shipments_delivered' => 'Livrées',
            'customers_metric_shipments_active' => 'En cours',
            'customers_metric_total_spent' => 'Montant total',
            'customers_metric_avg_value' => 'Valeur moyenne',
            'customers_module_off' => 'Module clients non activé.',
            'livemap_agencies' => 'Agences',
            'livemap_agency_hub' => 'Hub',
            'livemap_agency_branch' => 'Agence',
            'livemap_agency_partner' => 'Partenaire',
            'livemap_agency_city' => 'Ville',
            'livemap_agency_phone' => 'Téléphone',
            'livemap_replay' => 'Rejouer trajet',
            'livemap_map_loading' => 'Chargement de la carte…',
            'livemap_map_ready' => 'Carte prête',
            'livemap_empty_map' => 'Aucun véhicule ni agence à afficher',
            'livemap_empty_map_hint' => 'Ajoutez des véhicules à la flotte ou créez des agences pour les voir sur la carte.',
            'livemap_layer_view' => 'Vue',
            'livemap_actions' => 'Actions',
        ],
        'en' => [
            'dashboard' => 'Dashboard',
            'parcels' => 'Parcels',
            'transport' => 'Missions & Fleet',
            'live_map' => 'Live Tracking',
            'routes' => 'Route History',
            'warehouse' => 'Warehouses',
            'agencies' => 'Agencies',
            'users' => 'Users',
            'logout' => 'Logout',
            'overview' => 'Overview',
            'welcome' => 'Operations console — today\'s activity.',
            'search_ph' => 'Tracking #…',
            'total_parcels' => 'Total Parcels',
            'in_transit' => 'In Transit',
            'delivered_today' => 'Delivered Today',
            'pending' => 'Pending',
            'active_incidents' => 'Open Incidents',
            'active_missions' => 'Active Missions',
            'volume_revenue' => 'Volume & Revenue (7 days)',
            'status_breakdown' => 'Status Breakdown',
            'recent_activity' => 'Operations Feed',
            'quick_actions' => 'Commands',
            'live_fleet' => 'Live Fleet',
            'open_map' => 'Interactive Map',
            'new_parcel' => 'New Parcel',
            'manage_parcels' => 'Register and manage shipments',
            'create_mission' => 'Schedule a mission',
            'no_activity' => 'No recent activity.',
            'parcels_chart' => 'Parcels Created',
            'revenue_chart' => 'Revenue (FCFA)',
            'today' => 'Today',
            'agency_scope' => 'Agency',
            'global_scope' => 'Full network',
            'ops_active' => 'Operations live',
            'delivery_rate' => 'Delivery Rate',
            'delivered_total' => 'parcels delivered overall',
            'col_tracking' => 'Tracking #',
            'col_status' => 'Status',
            'col_agent' => 'Agent',
            'col_time' => 'Timestamp',
            'view_all' => 'View all',
            'nav_ops' => 'Operations',
            'communication' => 'Communication',
            'nav_admin' => 'Administration',
            'parcels_title' => 'Parcel Management',
            'parcels_subtitle' => 'Register shipments with a mandatory sender profile.',
            'parcels_new' => 'New Parcel',
            'parcels_create' => 'Create Parcel',
            'parcels_create_subtitle' => 'Register the sender, receiver and parcel details.',
            'parcels_form_sender' => 'Sender',
            'parcels_form_receiver' => 'Receiver',
            'parcels_form_routing' => 'Route',
            'parcels_form_package' => 'Parcel',
            'parcels_form_preview' => 'Preview',
            'parcels_form_hint' => 'Select or create a sender before saving.',
            'parcels_create_submit' => 'Create & Generate QR',
            'parcels_filter_status' => 'All statuses',
            'parcels_filter_all' => 'All',
            'parcels_refresh' => 'Refresh',
            'parcels_loading' => 'Loading…',
            'parcels_empty' => 'No parcels found.',
            'parcels_col_receiver' => 'Receiver',
            'parcels_col_route' => 'Route',
            'parcels_col_weight' => 'Weight',
            'parcels_col_created' => 'Created',
            'parcels_col_actions' => 'Actions',
            'parcels_view' => 'Details',
            'parcels_sender_client' => 'Sender (registered client)',
            'parcels_sender_anonymous' => 'Anonymous sender',
            'parcels_sender_name' => 'Sender name',
            'parcels_sender_phone' => 'Sender phone',
            'parcels_receiver_name' => 'Receiver name',
            'parcels_receiver_phone' => 'Receiver phone',
            'parcels_receiver_address' => 'Receiver address',
            'parcels_origin' => 'Origin agency',
            'parcels_destination' => 'Destination agency',
            'parcels_weight' => 'Weight (kg)',
            'parcels_volume' => 'Volume (m³)',
            'parcels_value' => 'Declared value',
            'parcels_notes' => 'Notes',
            'parcels_photo' => 'Parcel photo',
            'parcels_photo_hint' => 'JPG, PNG or WEBP — condition at registration',
            'parcels_qr_title' => 'Label & QR',
            'parcels_qr_hint' => 'Scan to update status',
            'parcels_condition' => 'Package condition',
            'parcels_print' => 'Print',
            'parcels_update_status' => 'Update',
            'parcels_processing' => 'Processing…',
            'parcels_error' => 'Something went wrong.',
            'parcels_upload_fail' => 'Upload failed.',
            'parcels_update_fail' => 'Update failed.',
            'parcels_results' => ':count result(s)',
            'parcels_mode_registered' => 'Registered client',
            'parcels_mode_anonymous' => 'Anonymous client (phone)',
            'cancel' => 'Cancel',
            'parcels_col_sender' => 'Sender',
            'customer_search_ph' => 'Search sender (name, phone, code)…',
            'customer_selected' => 'Selected sender',
            'customer_change' => 'Change',
            'customer_new_toggle' => 'New sender',
            'customer_type' => 'Customer type',
            'customer_individual' => 'Individual',
            'customer_company' => 'Company',
            'customer_full_name' => 'Full name / Company name',
            'customer_phone' => 'Phone',
            'customer_email' => 'Email (optional)',
            'customer_address' => 'Address',
            'customer_city' => 'City',
            'customer_country' => 'Country',
            'customer_id_type' => 'ID document type',
            'customer_id_number' => 'ID document number',
            'customer_required' => 'Select or create a sender.',
            'customer_no_results' => 'No customer found.',
            'customer_module_off' => 'Customer module not enabled — run migration 005.',
            'transport_title' => 'Missions & Fleet',
            'transport_subtitle' => 'Schedule missions, manage fleet, and build manifests.',
            'transport_new_mission' => 'New Mission',
            'transport_missions' => 'Mission Control',
            'transport_fleet' => 'Fleet Status',
            'transport_loading' => 'Loading…',
            'transport_empty' => 'No missions scheduled.',
            'transport_fleet_empty' => 'No vehicles registered.',
            'transport_filter_status' => 'Filter by status',
            'transport_refresh' => 'Refresh',
            'transport_create_mission' => 'Schedule Mission',
            'transport_vehicle' => 'Vehicle',
            'transport_driver' => 'Driver',
            'transport_origin' => 'Origin agency',
            'transport_destination' => 'Destination agency',
            'transport_create_submit' => 'Create Mission',
            'transport_processing' => 'Processing…',
            'transport_error' => 'Something went wrong.',
            'transport_manifest' => 'Manifest',
            'transport_pending' => 'Pending at origin',
            'transport_loaded' => 'Loaded',
            'transport_add' => 'Add',
            'transport_remove' => 'Remove',
            'transport_start' => 'Start',
            'transport_complete' => 'Complete',
            'transport_parcels_count' => ':count parcels',
            'transport_kpi_scheduled' => 'Scheduled',
            'transport_kpi_progress' => 'In progress',
            'transport_kpi_completed' => 'Completed',
            'transport_kpi_fleet' => 'Available fleet',
            'transport_open_manifest' => 'Manifest',
            'transport_col_ref' => 'Reference',
            'transport_col_route' => 'Route',
            'transport_col_driver' => 'Driver',
            'transport_col_vehicle' => 'Vehicle',
            'transport_col_parcels' => 'Parcels',
            'transport_col_status' => 'Status',
            'livemap_title' => 'Live Fleet Tracking',
            'livemap_subtitle' => 'Real-time GPS positions of active vehicles.',
            'livemap_rail_title' => 'Active Fleet',
            'livemap_fleet_open' => 'Open fleet panel',
            'livemap_fleet_close' => 'Close panel',
            'routes_title' => 'Route History',
            'routes_subtitle' => 'Replay and analyze GPS routes by vehicle and date.',
            'routes_query' => 'Search',
            'routes_vehicle' => 'Vehicle',
            'routes_date' => 'Date',
            'routes_load' => 'Load route',
            'routes_loading' => 'Loading…',
            'routes_stats' => 'Trip analytics',
            'routes_points' => 'GPS points',
            'routes_start' => 'Start',
            'routes_end' => 'End',
            'routes_max_speed' => 'Max speed',
            'routes_avg_speed' => 'Avg speed',
            'routes_duration' => 'Duration',
            'routes_distance' => 'Distance',
            'routes_empty' => 'Select a vehicle and date.',
            'routes_no_data' => 'No GPS data for this date.',
            'routes_error' => 'Unable to load route.',
            'routes_replay' => 'Replay',
            'routes_fit' => 'Fit view',
            'routes_select_vehicle' => 'Choose vehicle',
            'routes_panel_open' => 'Open search panel',
            'routes_panel_close' => 'Close',
            'routes_map_loading' => 'Loading map…',
            'routes_map_ready' => 'Map ready',
            'routes_km' => ':value km',
            'routes_speed' => ':value km/h',
            'routes_empty_hint' => 'Choose a vehicle and date to display the route on the map.',
            'routes_today' => 'Today',
            'routes_yesterday' => 'Yesterday',
            'routes_quick_dates' => 'Shortcuts',
            'warehouse_title' => 'Warehouse Management',
            'warehouse_subtitle' => 'Physical slots, storage zones, and parcel locations.',
            'warehouse_loading' => 'Loading warehouse…',
            'warehouse_empty' => 'No warehouse configured for your scope.',
            'warehouse_refresh' => 'Refresh',
            'warehouse_error' => 'Unable to load warehouse data.',
            'warehouse_kpi_slots' => 'Slots',
            'warehouse_kpi_available' => 'Available',
            'warehouse_kpi_occupied' => 'Occupied',
            'warehouse_kpi_reserved' => 'Reserved',
            'warehouse_kpi_damaged' => 'Damaged',
            'warehouse_filter_status' => 'Slot status',
            'warehouse_filter_warehouse' => 'Warehouse',
            'warehouse_filter_all' => 'All',
            'warehouse_slot_manage' => 'Manage slot',
            'warehouse_slot_status' => 'Physical condition',
            'warehouse_slot_assign' => 'Assign parcel',
            'warehouse_slot_unassign' => 'Clear slot',
            'warehouse_slot_tracking_ph' => 'Tracking #…',
            'warehouse_slot_update' => 'Update',
            'warehouse_slot_assign_btn' => 'Assign parcel',
            'warehouse_status_available' => 'Available',
            'warehouse_status_reserved' => 'Reserved',
            'warehouse_status_occupied' => 'Occupied',
            'warehouse_status_damaged' => 'Damaged',
            'warehouse_zone' => 'Zone',
            'warehouse_parcels_in_slot' => 'Parcels in slot',
            'warehouse_no_parcels' => 'No parcels',
            'warehouse_processing' => 'Processing…',
            'warehouse_filter_agency' => 'Agency / hub',
            'warehouse_agency_group' => 'Agency site',
            'warehouse_no_warehouse' => 'No warehouse configured for this agency.',
            'warehouse_provision' => 'Create warehouse',
            'warehouse_provision_hint' => 'Generates a default depot with receiving and dispatch zones.',
            'warehouse_warehouses_count' => ':count warehouse(s)',
            'agencies_title' => 'Agency Network',
            'agencies_subtitle' => 'Hubs, branches, staffing, and operational performance.',
            'agencies_new' => 'New agency',
            'agencies_loading' => 'Loading network…',
            'agencies_empty' => 'No agencies in your scope.',
            'agencies_directory' => 'Directory',
            'agencies_detail' => 'Agency center',
            'agencies_select' => 'Select an agency to view details.',
            'agencies_create' => 'Create agency',
            'agencies_name' => 'Agency name',
            'agencies_type' => 'Type',
            'agencies_parent' => 'Parent hub',
            'agencies_parent_ph' => 'Choose hub…',
            'agencies_city' => 'City / region',
            'agencies_address' => 'Address',
            'agencies_phone' => 'Phone',
            'agencies_code' => 'Code',
            'agencies_staff' => 'Staff',
            'agencies_kpi_parcels' => 'Parcels on site',
            'agencies_kpi_missions' => 'Missions dispatched',
            'agencies_kpi_revenue' => 'Est. revenue (FCFA)',
            'agencies_kpi_incidents' => 'Open incidents',
            'agencies_kpi_hubs' => 'Hubs',
            'agencies_kpi_branches' => 'Branches',
            'agencies_kpi_total' => 'Total agencies',
            'agencies_roster' => 'Assigned team',
            'agencies_assign' => 'Assign',
            'agencies_assign_ph' => 'Unassigned user…',
            'agencies_no_staff' => 'No staff assigned to this agency.',
            'agencies_refresh' => 'Refresh',
            'agencies_error' => 'Unable to load agencies.',
            'agencies_processing' => 'Processing…',
            'agencies_col_name' => 'Name',
            'agencies_col_email' => 'Email',
            'agencies_col_role' => 'Role',
            'agencies_nav_utility' => 'Utility',
            'agencies_nav_directory' => 'Directory',
            'agencies_nav_create' => 'Create agencies',
            'agencies_nav_employees' => 'Manage employees',
            'agencies_nav_stats' => 'Statistics',
            'agencies_nav_performance' => 'Performance',
            'agencies_edit' => 'Edit agency',
            'agencies_edit_subtitle' => 'Update agency information.',
            'agencies_create_subtitle' => 'Add a hub, branch, or partner to the network.',
            'agencies_employees_subtitle' => 'Assign and manage teams per agency.',
            'agencies_stats_subtitle' => 'Consolidated network view and key indicators.',
            'agencies_performance_subtitle' => 'Operational performance comparison by site.',
            'agencies_save' => 'Save',
            'agencies_back' => 'Back to directory',
            'agencies_unassign' => 'Remove',
            'agencies_email' => 'Email',
            'agencies_actions' => 'Actions',
            'agencies_view_edit' => 'Edit',
            'agencies_view_employees' => 'Team',
            'users_title' => 'User Directory',
            'users_subtitle' => 'Roles, access, agency assignments, and recent activity.',
            'users_new' => 'New account',
            'users_loading' => 'Loading directory…',
            'users_empty' => 'No users in your scope.',
            'users_refresh' => 'Refresh',
            'users_error' => 'Unable to load users.',
            'users_processing' => 'Processing…',
            'users_kpi_total' => 'Total accounts',
            'users_kpi_active' => 'Active',
            'users_kpi_suspended' => 'Suspended',
            'users_kpi_unassigned' => 'Unassigned',
            'users_filter_role' => 'Filter by role',
            'users_filter_status' => 'Filter by status',
            'users_filter_agency' => 'Filter by agency',
            'users_filter_all' => 'All',
            'users_col_name' => 'Name',
            'users_col_email' => 'Email',
            'users_col_role' => 'Role',
            'users_col_agency' => 'Agency',
            'users_col_status' => 'Status',
            'users_col_last_login' => 'Last login',
            'users_col_actions' => 'Actions',
            'users_global' => 'Global',
            'users_never_login' => 'Never',
            'users_create' => 'Create account',
            'users_first_name' => 'First name',
            'users_last_name' => 'Last name',
            'users_email' => 'Email address',
            'users_password' => 'Temporary password',
            'users_role' => 'Role',
            'users_agency' => 'Agency assignment',
            'users_agency_global' => 'Global (no agency)',
            'users_change_role' => 'Change role',
            'users_save_role' => 'Save',
            'users_activity' => 'Recent activity',
            'users_activity_empty' => 'No recent activity recorded.',
            'users_suspend' => 'Suspend',
            'users_activate' => 'Activate',
            'users_confirm_status' => 'Change this user\'s status to :status?',
            'users_status_active' => 'Active',
            'users_status_inactive' => 'Inactive',
            'users_status_suspended' => 'Suspended',
            'users_results' => ':count result(s)',
            'nav_account' => 'Account',
            'nav_system' => 'System',
            'profile' => 'Profile',
            'settings' => 'Settings',
            'notifications' => 'Notifications',
            'activity_logs' => 'Activity log',
            'audit_logs' => 'Audit log',
            'account_nav_utility' => 'Account & system',
            'profile_title' => 'My profile',
            'profile_subtitle' => 'Personal information, preferences, and account security.',
            'profile_loading' => 'Loading profile…',
            'profile_error' => 'Unable to load profile.',
            'profile_saved' => 'Profile saved.',
            'profile_password_saved' => 'Password updated.',
            'profile_section_identity' => 'Identity',
            'profile_section_security' => 'Security',
            'profile_section_preferences' => 'Preferences',
            'profile_role' => 'Role',
            'profile_agency' => 'Agency',
            'profile_member_since' => 'Member since',
            'profile_last_login' => 'Last login',
            'profile_locale' => 'Interface language',
            'profile_current_password' => 'Current password',
            'profile_new_password' => 'New password',
            'profile_confirm_password' => 'Confirm password',
            'profile_change_password' => 'Change password',
            'profile_save' => 'Save profile',
            'settings_title' => 'System settings',
            'settings_subtitle' => 'Global ColisTrak platform configuration.',
            'settings_global_title' => 'Global configuration: company, currencies, taxes, timezone, language, tracking numbers, and email.',
            'settings_loading' => 'Loading settings…',
            'settings_error' => 'Unable to load settings.',
            'settings_saved' => 'Settings saved.',
            'settings_empty' => 'No settings configured.',
            'settings_save' => 'Save',
            'settings_save_section' => 'Save this section',
            'settings_tracking_preview' => 'Tracking number preview',
            'settings_section_company' => 'Company',
            'settings_section_callcenter' => 'Driver call center',
            'settings_section_webrtc' => 'VoIP / WebRTC',
            'settings_section_push' => 'Push notifications (FCM)',
            'settings_section_livekit' => 'LiveKit SFU (video)',
            'settings_field_livekit_enabled' => 'LiveKit enabled',
            'settings_field_livekit_url' => 'LiveKit server URL (wss://…)',
            'settings_field_livekit_api_key' => 'LiveKit API key',
            'settings_field_livekit_api_secret' => 'LiveKit API secret',
            'settings_field_livekit_token_ttl' => 'Token TTL (seconds)',
            'settings_section_sla' => 'Communication SLA',
            'settings_field_sla_enabled' => 'SLA alerts enabled',
            'settings_field_sla_queue_wait' => 'Max queue wait (min)',
            'settings_field_sla_missed_calls' => 'Missed calls threshold / hour',
            'settings_field_sla_dispatch_reply' => 'Max dispatch reply delay (min)',
            'settings_field_sla_cooldown' => 'Alert cooldown (min)',
            'settings_field_webrtc_stun' => 'STUN servers (comma-separated)',
            'settings_field_webrtc_turn' => 'TURN URL',
            'settings_field_webrtc_turn_user' => 'TURN username',
            'settings_field_webrtc_turn_cred' => 'TURN credential',
            'settings_field_webrtc_recording' => 'Call recording enabled',
            'settings_field_recording_retention' => 'Recording retention (days)',
            'settings_field_push_enabled' => 'Push notifications enabled',
            'settings_field_push_fcm_key' => 'FCM server key (Firebase)',
            'settings_section_currency' => 'Currencies',
            'settings_field_callcenter_name' => 'Display name',
            'settings_field_callcenter_phone' => 'Main line',
            'settings_field_callcenter_phone_secondary' => 'Backup line',
            'settings_field_callcenter_whatsapp' => 'WhatsApp',
            'settings_field_callcenter_hours' => 'Displayed hours',
            'settings_field_callcenter_callback' => 'Driver callbacks enabled',
            'settings_section_tax' => 'Taxes',
            'settings_section_timezone' => 'Timezone',
            'settings_section_language' => 'Language',
            'settings_section_tracking' => 'Tracking number format',
            'settings_section_email' => 'Email configuration',
            'settings_field_company_name' => 'Trade name',
            'settings_field_company_legal' => 'Legal name',
            'settings_field_company_registration' => 'Registration / tax ID',
            'settings_field_company_address' => 'Address',
            'settings_field_company_city' => 'City',
            'settings_field_company_country' => 'Country',
            'settings_field_company_phone' => 'Phone',
            'settings_field_company_email' => 'Contact email',
            'settings_field_company_website' => 'Website',
            'settings_field_currency_default' => 'Primary currency',
            'settings_field_currency_secondary' => 'Secondary currency',
            'settings_field_currency_symbol_position' => 'Symbol position',
            'settings_field_currency_decimals' => 'Decimal places',
            'settings_field_tax_vat_enabled' => 'VAT enabled',
            'settings_field_tax_vat_rate' => 'VAT rate (%)',
            'settings_field_tax_vat_label' => 'Tax label',
            'settings_field_tax_prices_include' => 'Prices include VAT by default',
            'settings_field_timezone' => 'Timezone',
            'settings_field_default_locale' => 'Default language',
            'settings_field_fallback_locale' => 'Fallback language',
            'settings_field_tracking_prefix' => 'Prefix',
            'settings_field_tracking_separator' => 'Separator',
            'settings_field_tracking_include_date' => 'Include date',
            'settings_field_tracking_date_format' => 'Date format',
            'settings_field_tracking_seq_length' => 'Sequence length',
            'settings_field_email_enabled' => 'Email sending enabled',
            'settings_field_email_from_name' => 'Sender name',
            'settings_field_email_from_address' => 'From address',
            'settings_field_email_reply_to' => 'Reply-to address',
            'settings_field_email_smtp_host' => 'SMTP server',
            'settings_field_email_smtp_port' => 'SMTP port',
            'settings_field_email_smtp_encryption' => 'Encryption',
            'settings_field_email_smtp_username' => 'SMTP username',
            'settings_field_email_smtp_password' => 'SMTP password',
            'settings_option_symbol_after' => 'After amount',
            'settings_option_symbol_before' => 'Before amount',
            'settings_option_locale_fr' => 'Français',
            'settings_option_locale_en' => 'English',
            'settings_option_sep_dash' => 'Dash (-)',
            'settings_option_sep_none' => 'None',
            'settings_option_sep_slash' => 'Slash (/)',
            'settings_option_date_ymd' => 'YYYYMMDD',
            'settings_option_date_ymd_short' => 'YYMMDD',
            'settings_option_date_iso' => 'YYYY-MM-DD',
            'settings_option_encryption_none' => 'None',
            'settings_group_general' => 'General',
            'settings_group_audit' => 'Audit',
            'settings_group_tracking' => 'Public tracking',
            'settings_group_delivery' => 'Delivery',
            'settings_group_notifications' => 'Notifications',
            'notifications_title' => 'Notifications',
            'notifications_subtitle' => 'System alerts and operational updates.',
            'notifications_loading' => 'Loading notifications…',
            'notifications_error' => 'Unable to load notifications.',
            'notifications_empty' => 'No notifications.',
            'notifications_mark_read' => 'Mark as read',
            'notifications_mark_all_read' => 'Mark all as read',
            'notifications_filter_all' => 'All',
            'notifications_filter_unread' => 'Unread',
            'notifications_kpi_total' => 'Total',
            'notifications_kpi_unread' => 'Unread',
            'notifications_kpi_today' => 'Today',
            'notifications_kpi_parcels' => 'Parcels',
            'notifications_kpi_missions' => 'Missions',
            'notifications_kpi_payments' => 'Payments',
            'notifications_kpi_system' => 'System',
            'notifications_filter_parcel' => 'Parcels',
            'notifications_filter_mission' => 'Missions',
            'notifications_filter_payment' => 'Payments',
            'notifications_filter_system' => 'System',
            'notifications_search_placeholder' => 'Search notifications…',
            'notifications_group_today' => 'Today',
            'notifications_group_yesterday' => 'Yesterday',
            'notifications_group_older' => 'Older',
            'notifications_detail_title' => 'Details',
            'notifications_mark_unread' => 'Mark as unread',
            'notifications_view_related' => 'View related item',
            'notifications_channel_internal' => 'Internal',
            'notifications_channel_email' => 'Email',
            'notifications_channel_sms' => 'SMS',
            'notifications_channel_whatsapp' => 'WhatsApp',
            'notifications_channel_push' => 'Push',
            'notifications_type_parcel' => 'Parcel',
            'notifications_type_mission' => 'Mission',
            'notifications_type_payment' => 'Payment',
            'notifications_type_system' => 'System',
            'notifications_read_at' => 'Read on',
            'notifications_received_at' => 'Received on',
            'notifications_relative_now' => 'Just now',
            'notifications_relative_minutes' => '%d min ago',
            'notifications_relative_hours' => '%d h ago',
            'notifications_relative_days' => '%d d ago',
            'activity_logs_title' => 'Activity log',
            'activity_logs_subtitle' => 'Application events and user actions.',
            'activity_logs_loading' => 'Loading log…',
            'activity_logs_error' => 'Unable to load activity log.',
            'activity_logs_empty' => 'No activity entries.',
            'activity_logs_col_time' => 'Time',
            'activity_logs_col_user' => 'User',
            'activity_logs_col_level' => 'Level',
            'activity_logs_col_message' => 'Description',
            'activity_logs_col_ip' => 'IP',
            'activity_logs_filter_level' => 'Level',
            'audit_logs_title' => 'Audit log',
            'audit_logs_subtitle' => 'Sensitive change tracking and compliance trail.',
            'audit_logs_loading' => 'Loading audit log…',
            'audit_logs_error' => 'Unable to load audit log.',
            'audit_logs_empty' => 'No audit entries.',
            'audit_logs_col_time' => 'Time',
            'audit_logs_col_user' => 'User',
            'audit_logs_col_action' => 'Action',
            'audit_logs_col_entity' => 'Entity',
            'audit_logs_col_changes' => 'Changes',
            'audit_logs_col_ip' => 'IP',
            'audit_logs_filter_action' => 'Action',
            'audit_logs_filter_entity' => 'Entity type',
            'log_level_info' => 'Info',
            'log_level_warning' => 'Warning',
            'log_level_error' => 'Error',
            'livemap_loading' => 'Loading positions…',
            'livemap_empty' => 'No active vehicles on the map.',
            'livemap_sync' => 'Sync now',
            'livemap_auto' => 'Auto 8s',
            'livemap_stopped' => 'Stopped',
            'livemap_speed' => ':speed km/h',
            'livemap_no_mission' => 'No mission',
            'livemap_last_ping' => 'Last ping',
            'livemap_driver' => 'Driver',
            'livemap_mission' => 'Mission',
            'livemap_speed_label' => 'Speed',
            'livemap_vehicles' => ':count vehicle(s)',
            'livemap_fit_all' => 'Fit all',
            'livemap_fullscreen' => 'Fullscreen',
            'livemap_exit_fullscreen' => 'Exit fullscreen',
            'livemap_error' => 'Unable to load positions.',
            'livemap_style_streets' => 'Streets',
            'livemap_style_satellite' => 'Satellite',
            'livemap_style_hybrid' => 'Hybrid',
            'livemap_style_3d' => '3D Terrain',
            'livemap_terrain' => '3D terrain',
            'livemap_follow' => 'Follow',
            'livemap_trails' => 'Routes',
            'livemap_vehicles_layer' => 'Vehicles',
            'livemap_gps_live' => 'Live GPS',
            'livemap_parked' => 'At depot',
            'livemap_at_agency' => 'Agency position',
            'livemap_fleet_total' => ':total fleet · :live GPS',
            'livemap_vehicle_info' => 'Vehicle details',
            'livemap_vehicle_type' => 'Type',
            'livemap_vehicle_status' => 'Status',
            'livemap_vehicle_capacity' => 'Capacity',
            'livemap_vehicle_brand' => 'Brand',
            'vehicle_type_truck' => 'Truck',
            'vehicle_type_van' => 'Van',
            'vehicle_type_motorcycle' => 'Motorcycle',
            'vehicles' => 'Vehicle management',
            'vehicles_title' => 'Vehicle management',
            'vehicles_subtitle' => 'Fleet registry, capacity, and operational status.',
            'vehicles_insurance_title' => 'Fleet insurance',
            'vehicles_insurance_subtitle' => 'Policies, expiry dates, and coverage per vehicle.',
            'vehicles_maint_title' => 'Maintenance',
            'vehicles_maint_subtitle' => 'Service records, repairs, and maintenance schedule.',
            'vehicles_fuel_title' => 'Fuel',
            'vehicles_fuel_subtitle' => 'Fill-ups, costs, and consumption per vehicle.',
            'vehicles_mileage_title' => 'Mileage',
            'vehicles_mileage_subtitle' => 'Odometer readings and mileage history.',
            'vehicles_nav_utility' => 'Utility',
            'vehicles_nav_fleet' => 'Fleet',
            'vehicles_nav_insurance' => 'Insurance',
            'vehicles_nav_maintenance' => 'Maintenance',
            'vehicles_nav_fuel' => 'Fuel',
            'vehicles_nav_mileage' => 'Mileage',
            'vehicles_tab_fleet' => 'Fleet',
            'vehicles_tab_insurance' => 'Insurance',
            'vehicles_loading' => 'Loading fleet…',
            'vehicles_empty' => 'No vehicles registered.',
            'vehicles_refresh' => 'Refresh',
            'vehicles_error' => 'Unable to load vehicles.',
            'vehicles_processing' => 'Processing…',
            'vehicles_save' => 'Save',
            'vehicles_new' => 'New vehicle',
            'vehicles_edit' => 'Edit vehicle',
            'vehicles_form_subtitle_new' => 'Register a vehicle in the fleet.',
            'vehicles_form_subtitle_edit' => 'Update vehicle information.',
            'vehicles_form_identity' => 'Identity',
            'vehicles_form_type' => 'Vehicle type',
            'vehicles_form_assignment' => 'Assignment',
            'vehicles_form_specs' => 'Capacity & status',
            'vehicles_form_preview' => 'Preview',
            'vehicles_registration_ph' => 'AB-123-CD',
            'vehicles_brand_ph' => 'Mercedes, Toyota…',
            'vehicles_form_hint' => 'Fields marked * are required.',
            'vehicles_registration' => 'Registration',
            'vehicles_type' => 'Type',
            'vehicles_brand' => 'Brand',
            'vehicles_agency' => 'Agency',
            'vehicles_capacity_kg' => 'Capacity (kg)',
            'vehicles_capacity_m3' => 'Capacity (m³)',
            'vehicles_status' => 'Status',
            'vehicles_odometer' => 'Odometer',
            'vehicles_col_registration' => 'Registration',
            'vehicles_col_type' => 'Type',
            'vehicles_col_agency' => 'Agency',
            'vehicles_col_status' => 'Status',
            'vehicles_col_odometer' => 'Km',
            'vehicles_col_actions' => 'Actions',
            'vehicles_kpi_total' => 'Total fleet',
            'vehicles_kpi_available' => 'Available',
            'vehicles_kpi_transit' => 'In transit',
            'vehicles_kpi_maintenance' => 'In maintenance',
            'vehicles_insurance_provider' => 'Insurer',
            'vehicles_insurance_policy' => 'Policy #',
            'vehicles_insurance_coverage' => 'Coverage',
            'vehicles_insurance_premium' => 'Premium',
            'vehicles_insurance_start' => 'Start date',
            'vehicles_insurance_end' => 'End date',
            'vehicles_insurance_period' => 'Validity',
            'vehicles_insurance_add' => 'Add insurance',
            'vehicles_insurance_edit' => 'Edit insurance',
            'vehicles_insurance_form_subtitle_new' => 'Register an insurance policy for a vehicle.',
            'vehicles_insurance_form_subtitle_edit' => 'Update policy information.',
            'vehicles_insurance_form_vehicle' => 'Insured vehicle',
            'vehicles_insurance_form_policy' => 'Policy',
            'vehicles_insurance_form_coverage' => 'Coverage & premium',
            'vehicles_insurance_form_validity' => 'Validity period',
            'vehicles_insurance_provider_ph' => 'Insurer name',
            'vehicles_insurance_policy_ph' => 'Policy number',
            'vehicles_coverage_comprehensive' => 'Comprehensive',
            'vehicles_coverage_liability' => 'Liability',
            'vehicles_coverage_third_party' => 'Third party',
            'vehicles_insurance_empty' => 'No insurance policies.',
            'vehicles_kpi_ins_active' => 'Active',
            'vehicles_kpi_ins_expiring' => 'Expiring soon',
            'vehicles_kpi_ins_expired' => 'Expired',
            'vehicles_maint_type' => 'Service type',
            'vehicles_maint_vendor' => 'Vendor',
            'vehicles_maint_cost' => 'Cost',
            'vehicles_maint_date' => 'Date',
            'vehicles_maint_next_date' => 'Next due date',
            'vehicles_maint_next_km' => 'Next due km',
            'vehicles_maint_add' => 'New maintenance',
            'vehicles_maint_edit' => 'Edit maintenance',
            'vehicles_maint_form_subtitle_new' => 'Record a service or repair intervention.',
            'vehicles_maint_form_subtitle_edit' => 'Update maintenance information.',
            'vehicles_maint_form_vehicle' => 'Vehicle',
            'vehicles_maint_form_intervention' => 'Intervention',
            'vehicles_maint_form_details' => 'Details',
            'vehicles_maint_form_schedule' => 'Next due',
            'vehicles_maint_name' => 'Title',
            'vehicles_maint_name_ph' => '50k service, brakes…',
            'vehicles_maint_type_service' => 'Service',
            'vehicles_maint_type_repair' => 'Repair',
            'vehicles_maint_type_inspection' => 'Inspection',
            'vehicles_maint_type_tires' => 'Tires',
            'vehicles_maint_status_completed' => 'Completed',
            'vehicles_maint_status_scheduled' => 'Scheduled',
            'vehicles_maint_empty' => 'No maintenance records.',
            'vehicles_kpi_maint_scheduled' => 'Scheduled',
            'vehicles_kpi_maint_done' => 'Completed',
            'vehicles_fuel_liters' => 'Liters',
            'vehicles_fuel_cost' => 'Cost',
            'vehicles_fuel_type' => 'Fuel type',
            'vehicles_fuel_station' => 'Station',
            'vehicles_fuel_date' => 'Date',
            'vehicles_fuel_add' => 'New fill-up',
            'vehicles_fuel_edit' => 'Edit fill-up',
            'vehicles_fuel_form_subtitle_new' => 'Record a fuel fill-up.',
            'vehicles_fuel_form_subtitle_edit' => 'Update fill-up information.',
            'vehicles_fuel_form_vehicle' => 'Vehicle',
            'vehicles_fuel_form_fill' => 'Fill-up',
            'vehicles_fuel_form_datetime' => 'Date & odometer',
            'vehicles_fuel_station_ph' => 'Total, Shell…',
            'vehicles_fuel_type_diesel' => 'Diesel',
            'vehicles_fuel_type_gasoline' => 'Gasoline',
            'vehicles_fuel_type_electric' => 'Electric',
            'vehicles_fuel_empty' => 'No fuel entries.',
            'vehicles_kpi_fuel_liters' => 'Total liters',
            'vehicles_kpi_fuel_cost' => 'Total cost',
            'vehicles_mileage_km' => 'Mileage',
            'vehicles_mileage_date' => 'Date',
            'vehicles_mileage_add' => 'New reading',
            'vehicles_mileage_edit' => 'Edit reading',
            'vehicles_mileage_form_subtitle_new' => 'Record an odometer reading.',
            'vehicles_mileage_form_subtitle_edit' => 'Update mileage entry.',
            'vehicles_mileage_form_vehicle' => 'Vehicle',
            'vehicles_mileage_form_reading' => 'Reading',
            'vehicles_mileage_notes_ph' => 'Optional comment…',
            'vehicles_mileage_last_reading' => 'Last reading: :km km',
            'vehicles_mileage_delta' => '+:km km',
            'vehicles_mileage_error_low' => 'Odometer must be greater than the last reading (:km km).',
            'vehicles_mileage_source_manual' => 'Manual',
            'vehicles_mileage_source_fuel' => 'Fuel',
            'vehicles_mileage_source_maintenance' => 'Maintenance',
            'vehicles_mileage_source_gps' => 'GPS',
            'vehicles_mileage_empty' => 'No mileage entries.',
            'vehicles_mileage_source' => 'Source',
            'vehicles_notes' => 'Notes',
            'vehicles_tab_fuel' => 'Fuel',
            'vehicles_tab_mileage' => 'Mileage',
            'route_network' => 'Route network',
            'route_net_nav_utility' => 'Utility',
            'route_net_nav_routes' => 'Routes',
            'route_net_nav_cities' => 'Cities',
            'route_net_nav_distances' => 'Distances',
            'route_net_nav_costs' => 'Costs',
            'route_net_title' => 'Network routes',
            'route_net_subtitle' => 'Define city links, distances and operational status.',
            'route_net_cities_title' => 'Network cities',
            'route_net_cities_subtitle' => 'Reference cities served by the logistics network.',
            'route_net_distances_title' => 'Distances & duration',
            'route_net_distances_subtitle' => 'Update distance and travel time per route link.',
            'route_net_costs_title' => 'Route costs',
            'route_net_costs_subtitle' => 'Track operating, fuel, toll and other route charges.',
            'route_net_loading' => 'Loading…',
            'route_net_empty' => 'No data.',
            'route_net_refresh' => 'Refresh',
            'route_net_error' => 'Operation failed.',
            'route_net_save' => 'Save',
            'route_net_new' => 'New route',
            'route_net_edit' => 'Edit',
            'route_net_city_new' => 'New city',
            'route_net_city_edit' => 'Edit city',
            'route_net_distance_edit' => 'Update distance',
            'route_net_cost_new' => 'New cost',
            'route_net_cost_edit' => 'Edit cost',
            'route_net_form_subtitle_new' => 'Enter the route link details.',
            'route_net_form_subtitle_edit' => 'Update the route link details.',
            'route_net_city_form_subtitle_new' => 'Add a city to the network reference.',
            'route_net_city_form_subtitle_edit' => 'Update city information.',
            'route_net_distance_form_subtitle' => 'Adjust distance and travel time.',
            'route_net_cost_form_subtitle_new' => 'Enter a cost linked to a route.',
            'route_net_cost_form_subtitle_edit' => 'Update the cost entry.',
            'route_net_col_code' => 'Code',
            'route_net_col_name' => 'Name',
            'route_net_col_origin' => 'Origin',
            'route_net_col_destination' => 'Destination',
            'route_net_col_distance' => 'Distance',
            'route_net_col_duration' => 'Duration',
            'route_net_col_status' => 'Status',
            'route_net_col_road_type' => 'Road type',
            'route_net_col_actions' => 'Actions',
            'route_net_col_region' => 'Region',
            'route_net_col_country' => 'Country',
            'route_net_col_active' => 'Active',
            'route_net_col_route' => 'Route',
            'route_net_col_cost_type' => 'Type',
            'route_net_col_label' => 'Label',
            'route_net_col_amount' => 'Amount',
            'route_net_route_code' => 'Route code',
            'route_net_route_name' => 'Link name',
            'route_net_origin' => 'Origin city',
            'route_net_destination' => 'Destination city',
            'route_net_distance_km' => 'Distance (km)',
            'route_net_duration_min' => 'Duration (min)',
            'route_net_road_type' => 'Road type',
            'route_net_status' => 'Status',
            'route_net_notes' => 'Notes',
            'route_net_city_name' => 'City name',
            'route_net_city_code' => 'Code',
            'route_net_city_region' => 'Region',
            'route_net_city_country' => 'Country code',
            'route_net_city_lat' => 'Latitude',
            'route_net_city_lng' => 'Longitude',
            'route_net_city_active' => 'Active city',
            'route_net_cost_route' => 'Route',
            'route_net_cost_type' => 'Cost type',
            'route_net_cost_label' => 'Label',
            'route_net_cost_amount' => 'Amount',
            'route_net_cost_currency' => 'Currency',
            'route_net_kpi_total' => 'Routes',
            'route_net_kpi_active' => 'Active',
            'route_net_kpi_with_distance' => 'With distance',
            'route_net_kpi_avg_km' => 'Avg distance',
            'route_net_kpi_cities_total' => 'Cities',
            'route_net_kpi_cities_active' => 'Active',
            'route_net_kpi_cost_entries' => 'Entries',
            'route_net_kpi_total_cost' => 'Total costs',
            'route_net_status_active' => 'Active',
            'route_net_status_inactive' => 'Inactive',
            'route_net_status_planned' => 'Planned',
            'route_net_road_highway' => 'Highway',
            'route_net_road_national' => 'National road',
            'route_net_road_urban' => 'Urban',
            'route_net_road_mixed' => 'Mixed',
            'route_net_cost_operating' => 'Operating',
            'route_net_cost_fuel' => 'Fuel',
            'route_net_cost_toll' => 'Toll',
            'route_net_cost_labor' => 'Labor',
            'route_net_cost_other' => 'Other',
            'route_net_km' => ':value km',
            'route_net_min' => ':value min',
            'route_net_form_hint' => 'Fields marked * are required.',
            'route_net_form_identity' => 'Identification',
            'route_net_form_cities' => 'Cities',
            'route_net_form_metrics' => 'Metrics',
            'route_net_form_preview' => 'Preview',
            'drivers' => 'Driver management',
            'drivers_nav_utility' => 'Utility',
            'drivers_nav_performance' => 'Performance',
            'drivers_nav_deliveries' => 'Deliveries',
            'drivers_nav_availability' => 'Availability',
            'drivers_tab_drivers' => 'Drivers',
            'drivers_tab_profile' => 'Profiles',
            'drivers_title' => 'Drivers',
            'drivers_subtitle' => 'Overview of the driver fleet and operational status.',
            'drivers_profile_title' => 'Driver profile',
            'drivers_profile_subtitle' => 'Detailed record, recent missions and activity.',
            'drivers_perf_title' => 'Performance',
            'drivers_perf_subtitle' => 'Rankings and scores based on missions and deliveries.',
            'drivers_deliveries_title' => 'Deliveries',
            'drivers_deliveries_subtitle' => 'Completed mission history by driver.',
            'drivers_avail_title' => 'Availability',
            'drivers_avail_subtitle' => 'Operational status and availability per driver.',
            'drivers_loading' => 'Loading…',
            'drivers_empty' => 'No drivers found.',
            'drivers_refresh' => 'Refresh',
            'drivers_error' => 'Operation failed.',
            'drivers_save' => 'Save',
            'drivers_edit' => 'Edit',
            'drivers_view_profile' => 'View profile',
            'drivers_select' => 'Select a driver',
            'drivers_col_name' => 'Name',
            'drivers_col_email' => 'Email',
            'drivers_col_agency' => 'Agency',
            'drivers_col_status' => 'Account status',
            'drivers_col_availability' => 'Availability',
            'drivers_col_missions' => 'Missions',
            'drivers_col_score' => 'Score',
            'drivers_col_actions' => 'Actions',
            'drivers_col_reference' => 'Reference',
            'drivers_col_route' => 'Route',
            'drivers_col_vehicle' => 'Vehicle',
            'drivers_col_parcels' => 'Parcels',
            'drivers_col_date' => 'Date',
            'drivers_kpi_total' => 'Drivers',
            'drivers_kpi_available' => 'Available',
            'drivers_kpi_on_mission' => 'On mission',
            'drivers_kpi_off_duty' => 'Off duty',
            'drivers_kpi_avg_score' => 'Avg score',
            'drivers_kpi_deliveries' => 'Deliveries',
            'drivers_kpi_parcels' => 'Parcels delivered',
            'drivers_avail_edit' => 'Edit availability',
            'drivers_avail_form_subtitle' => 'Update the driver operational status.',
            'drivers_avail_status' => 'Status',
            'drivers_avail_notes' => 'Notes',
            'drivers_avail_available' => 'Available',
            'drivers_avail_on_mission' => 'On mission',
            'drivers_avail_off_duty' => 'Off duty',
            'drivers_avail_unavailable' => 'Unavailable',
            'drivers_status_active' => 'Active',
            'drivers_status_inactive' => 'Inactive',
            'drivers_profile_missions' => 'Recent missions',
            'drivers_profile_activity' => 'Activity',
            'drivers_profile_metrics' => 'Metrics',
            'drivers_metric_missions_total' => 'Total missions',
            'drivers_metric_missions_completed' => 'Completed missions',
            'drivers_metric_missions_active' => 'Active missions',
            'drivers_metric_parcels_delivered' => 'Parcels delivered',
            'drivers_metric_score' => 'Performance score',
            'drivers_last_login' => 'Last login',
            'customers_mgmt' => 'Customer management',
            'customers_nav_consult' => 'Consult',
            'customers_nav_history' => 'History',
            'customers_nav_shipments' => 'Shipments',
            'customers_nav_payments' => 'Payments',
            'customers_nav_statistics' => 'Statistics',
            'customers_nav_loyalty' => 'Loyalty',
            'customers_title' => 'Customers',
            'customers_subtitle' => 'Directory of registered senders.',
            'customers_create_title' => 'New customer',
            'customers_create_subtitle' => 'Register a sender in the reference.',
            'customers_profile_title' => 'Customer profile',
            'customers_profile_subtitle' => 'Customer information, metrics and activity.',
            'customers_edit_title' => 'Edit customer',
            'customers_edit_subtitle' => 'Update customer information.',
            'customers_shipments_title' => 'Customer shipments',
            'customers_shipments_subtitle' => 'Parcels sent by this customer.',
            'customers_history_title' => 'History',
            'customers_history_subtitle' => 'Parcel status change tracking.',
            'customers_payments_title' => 'Payments',
            'customers_payments_subtitle' => 'Payments linked to customer shipments.',
            'customers_stats_title' => 'Statistics',
            'customers_stats_subtitle' => 'Activity and volume indicators.',
            'customers_loyalty_title' => 'Loyalty',
            'customers_loyalty_subtitle' => 'Loyalty program and customer tier.',
            'customers_loading' => 'Loading…',
            'customers_empty' => 'No customers found.',
            'customers_refresh' => 'Refresh',
            'customers_error' => 'Operation failed.',
            'customers_save' => 'Save',
            'customers_new' => 'New customer',
            'customers_edit' => 'Edit',
            'customers_view_profile' => 'View profile',
            'customers_select' => 'Select a customer',
            'customers_col_code' => 'Code',
            'customers_col_name' => 'Name',
            'customers_col_phone' => 'Phone',
            'customers_col_email' => 'Email',
            'customers_col_type' => 'Type',
            'customers_col_city' => 'City',
            'customers_col_status' => 'Status',
            'customers_col_shipments' => 'Shipments',
            'customers_col_actions' => 'Actions',
            'customers_col_tracking' => 'Tracking #',
            'customers_col_receiver' => 'Receiver',
            'customers_col_route' => 'Route',
            'customers_col_payment' => 'Payment',
            'customers_col_amount' => 'Amount',
            'customers_col_date' => 'Date',
            'customers_col_from' => 'From',
            'customers_col_to' => 'To',
            'customers_col_location' => 'Location',
            'customers_kpi_total' => 'Customers',
            'customers_kpi_active' => 'Active',
            'customers_kpi_blocked' => 'Blocked',
            'customers_kpi_company' => 'Companies',
            'customers_kpi_shipments' => 'Shipments',
            'customers_kpi_delivered' => 'Delivered',
            'customers_kpi_spent' => 'Total volume',
            'customers_kpi_payments' => 'Payments',
            'customers_type_individual' => 'Individual',
            'customers_type_company' => 'Company',
            'customers_status_active' => 'Active',
            'customers_status_blocked' => 'Blocked',
            'customers_status_archived' => 'Archived',
            'customers_form_identity' => 'Identity',
            'customers_form_contact' => 'Contact',
            'customers_form_address' => 'Address',
            'customers_form_hint' => 'Fields marked * are required.',
            'customers_form_notes' => 'Internal notes',
            'customers_loyalty_tier' => 'Tier',
            'customers_loyalty_points' => 'Points',
            'customers_loyalty_next' => 'Next tier',
            'customers_loyalty_shipments_needed' => ':count shipments remaining',
            'customers_loyalty_bronze' => 'Bronze',
            'customers_loyalty_silver' => 'Silver',
            'customers_loyalty_gold' => 'Gold',
            'customers_loyalty_platinum' => 'Platinum',
            'customers_metric_shipments_total' => 'Total shipments',
            'customers_metric_shipments_delivered' => 'Delivered',
            'customers_metric_shipments_active' => 'In progress',
            'customers_metric_total_spent' => 'Total amount',
            'customers_metric_avg_value' => 'Average value',
            'customers_module_off' => 'Customer module not enabled.',
            'livemap_agencies' => 'Agencies',
            'livemap_agency_hub' => 'Hub',
            'livemap_agency_branch' => 'Branch',
            'livemap_agency_partner' => 'Partner',
            'livemap_agency_city' => 'City',
            'livemap_agency_phone' => 'Phone',
            'livemap_replay' => 'Replay route',
            'livemap_map_loading' => 'Loading map…',
            'livemap_map_ready' => 'Map ready',
            'livemap_empty_map' => 'No vehicles or agencies to display',
            'livemap_empty_map_hint' => 'Add fleet vehicles or agencies to see them on the map.',
            'livemap_layer_view' => 'View',
            'livemap_actions' => 'Actions',
        ],
    ];
}

function admin_t(string $key, string $locale, array $replace = []): string
{
    $translations = admin_translations();
    $text = $translations[$locale][$key] ?? $key;
    foreach ($replace as $k => $v) {
        $text = str_replace(':' . $k, (string) $v, $text);
    }
    return $text;
}

/** @return list<string> */
function admin_agency_types(): array
{
    return ['hub', 'branch', 'partner'];
}

function admin_can_manage_agencies(): bool
{
    $role = $_SESSION['role'] ?? '';
    return in_array($role, ['super_admin', 'admin'], true);
}

function admin_can_manage_users(): bool
{
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['super_admin', 'admin'], true)) {
        return true;
    }

    if (!class_exists('Auth', false)) {
        require_once __DIR__ . '/../../app/Core/Auth.php';
    }

    return (new Auth())->hasPermission('manage_users');
}

function admin_can_manage_warehouses(): bool
{
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['super_admin', 'admin', 'magasinier'], true)) {
        return true;
    }

    if (!class_exists('Auth', false)) {
        require_once __DIR__ . '/../../app/Core/Auth.php';
    }

    return (new Auth())->hasPermission('manage_warehouses');
}

function admin_can_manage_settings(): bool
{
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['super_admin', 'admin'], true)) {
        return true;
    }

    if (!class_exists('Auth', false)) {
        require_once __DIR__ . '/../../app/Core/Auth.php';
    }

    return (new Auth())->hasPermission('manage_settings');
}

function admin_can_view_logs(): bool
{
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['super_admin', 'admin'], true)) {
        return true;
    }

    if (!class_exists('Auth', false)) {
        require_once __DIR__ . '/../../app/Core/Auth.php';
    }

    return (new Auth())->hasPermission('manage_settings')
        || (new Auth())->hasPermission('view_reports');
}

/** @return list<string> */
function admin_user_statuses(): array
{
    return ['active', 'inactive', 'suspended'];
}

function admin_user_status_label(string $status, string $locale): string
{
    return match ($status) {
        'active'     => admin_t('users_status_active', $locale),
        'inactive'   => admin_t('users_status_inactive', $locale),
        'suspended'  => admin_t('users_status_suspended', $locale),
        default      => ucfirst(str_replace('_', ' ', $status)),
    };
}

function admin_role_display_name(string $roleName, string $locale): string
{
    $key = 'role_' . $roleName;
    $label = admin_t($key, $locale);
    if ($label !== $key) {
        return $label;
    }

    return ucwords(str_replace('_', ' ', $roleName));
}

/** @return list<string> */
function admin_warehouse_slot_statuses(): array
{
    return ['available', 'reserved', 'occupied', 'damaged'];
}

function admin_warehouse_status_label(string $status, string $locale): string
{
    return match ($status) {
        'available' => admin_t('warehouse_status_available', $locale),
        'reserved'  => admin_t('warehouse_status_reserved', $locale),
        'occupied'  => admin_t('warehouse_status_occupied', $locale),
        'damaged'   => admin_t('warehouse_status_damaged', $locale),
        default     => ucfirst(str_replace('_', ' ', $status)),
    };
}

/** @return ?array{0: float, 1: float} */
function admin_agency_resolve_coords(array $row, ?PDO $db = null): ?array
{
    if (!function_exists('agency_geocoder_resolve_row')) {
        require_once __DIR__ . '/../../app/Services/AgencyGeocoder.php';
    }

    return agency_geocoder_resolve_row($row, $db, false);
}

function admin_agency_type_label(string $type, string $locale): string
{
    return match ($type) {
        'hub'     => admin_t('livemap_agency_hub', $locale),
        'branch'  => admin_t('livemap_agency_branch', $locale),
        'partner' => admin_t('livemap_agency_partner', $locale),
        default   => ucfirst($type),
    };
}

/** @return list<array<string, mixed>> */
function admin_agencies_for_map(PDO $db, string $locale): array
{
    $hasCoords = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'latitude'")->fetch();
    $hasType = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'type'")->fetch();
    $hasActive = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'is_active'")->fetch();
    $hasCountry = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'country'")->fetch();
    $hasParent = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'parent_agency_id'")->fetch();

    $select = 'id, name, code, city, address, phone';
    if ($hasCoords) {
        $select .= ', latitude, longitude';
    }
    if ($hasType) {
        $select .= ', type';
    }
    if ($hasCountry) {
        $select .= ', country';
    }
    if ($hasParent) {
        $select .= ', parent_agency_id';
    }

    $sql = "SELECT {$select} FROM agencies";
    if ($hasActive) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY name ASC';

    $rows = $db->query($sql)->fetchAll() ?: [];
    $agencies = [];

    if (!function_exists('agency_geocoder_resolve_row')) {
        require_once __DIR__ . '/../../app/Services/AgencyGeocoder.php';
    }

    foreach ($rows as $row) {
        $coords = agency_geocoder_resolve_row($row, $db, false);
        if ($coords && $hasCoords && (($row['latitude'] ?? null) === null || ($row['longitude'] ?? null) === null)) {
            agency_geocoder_persist($db, (int) $row['id'], $coords[0], $coords[1]);
        }
        if (!$coords) {
            continue;
        }

        $type = $hasType ? (string) ($row['type'] ?? 'branch') : 'branch';
        $agencies[] = [
            'id'    => (int) $row['id'],
            'name'  => (string) $row['name'],
            'code'  => (string) ($row['code'] ?? ''),
            'type'  => $type,
            'type_label' => admin_agency_type_label($type, $locale),
            'city'  => (string) ($row['city'] ?? ''),
            'address' => (string) ($row['address'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'lat'   => $coords[0],
            'lng'   => $coords[1],
        ];
    }

    return $agencies;
}

/** @return array{clause: string, params: array<int, mixed>, agency_id: ?int} */
function admin_agency_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true) || !$agencyId) {
        return ['clause' => '', 'params' => [], 'agency_id' => null];
    }

    return [
        'clause' => ' AND (origin_agency_id = ? OR destination_agency_id = ? OR current_agency_id = ?)',
        'params' => [$agencyId, $agencyId, $agencyId],
        'agency_id' => $agencyId,
    ];
}

function admin_status_label(string $status, string $locale): string
{
    if (file_exists(__DIR__ . '/../../app/Services/PublicTrackingService.php')) {
        require_once __DIR__ . '/../../app/Services/PublicTrackingService.php';
        return PublicTrackingService::statusLabel($status, $locale);
    }
    return ucfirst(str_replace('_', ' ', $status));
}

/** @return list<string> */
function admin_parcel_statuses(): array
{
    return [
        'pending',
        'received_at_agency',
        'received',
        'processing',
        'in_warehouse',
        'assigned',
        'in_transit',
        'arrived_at_destination',
        'out_for_delivery',
        'delivered',
        'returned',
        'lost',
        'damaged',
        'cancelled',
    ];
}

function admin_status_pill_class(string $status): string
{
    if ($status === 'delivered') {
        return 'is-delivered';
    }
    if (in_array($status, ['in_transit', 'out_for_delivery', 'assigned', 'arrived_at_destination'], true)) {
        return 'is-transit';
    }
    if (in_array($status, ['lost', 'damaged', 'returned', 'cancelled'], true)) {
        return 'is-alert';
    }
    return '';
}

function admin_has_anonymous_sender(PDO $db): bool
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    try {
        $cached = (bool) $db->query("SHOW COLUMNS FROM parcels LIKE 'sender_phone'")->fetch();
    } catch (PDOException $e) {
        $cached = false;
    }
    return $cached;
}

function admin_customers_enabled(PDO $db): bool
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    try {
        $hasTable = (bool) $db->query("SHOW TABLES LIKE 'customers'")->fetch();
        $hasColumn = (bool) $db->query("SHOW COLUMNS FROM parcels LIKE 'sender_customer_id'")->fetch();
        $cached = $hasTable && $hasColumn;
    } catch (PDOException $e) {
        $cached = false;
    }
    return $cached;
}

/** @return list<string> */
function admin_mission_statuses(): array
{
    return ['scheduled', 'in_progress', 'completed', 'cancelled'];
}

function admin_mission_status_label(string $status, string $locale): string
{
    $labels = [
        'fr' => [
            'scheduled'   => 'Planifiée',
            'in_progress' => 'En cours',
            'completed'   => 'Terminée',
            'cancelled'   => 'Annulée',
        ],
        'en' => [
            'scheduled'   => 'Scheduled',
            'in_progress' => 'In Progress',
            'completed'   => 'Completed',
            'cancelled'   => 'Cancelled',
        ],
    ];
    return $labels[$locale][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function admin_mission_status_class(string $status): string
{
    return match ($status) {
        'in_progress' => 'is-transit',
        'completed'   => 'is-delivered',
        'cancelled'   => 'is-alert',
        default       => '',
    };
}

function admin_vehicle_status_label(string $status, string $locale): string
{
    $labels = [
        'fr' => [
            'available'     => 'Disponible',
            'in_transit'    => 'En transit',
            'maintenance'   => 'Maintenance',
            'out_of_service'=> 'Hors service',
        ],
        'en' => [
            'available'     => 'Available',
            'in_transit'    => 'In transit',
            'maintenance'   => 'Maintenance',
            'out_of_service'=> 'Out of service',
        ],
    ];
    return $labels[$locale][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function admin_vehicle_status_class(string $status): string
{
    return match ($status) {
        'available' => 'is-delivered',
        'in_transit' => 'is-transit',
        'maintenance', 'out_of_service' => 'is-alert',
        default => '',
    };
}

function admin_vehicle_type_label(string $type, string $locale): string
{
    $key = 'vehicle_type_' . $type;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $type));
}

/** @return list<string> */
function admin_vehicle_types(): array
{
    return ['truck', 'van', 'motorcycle'];
}

/** @return list<string> */
function admin_vehicle_statuses(): array
{
    return ['available', 'in_transit', 'maintenance', 'out_of_service'];
}

/** @return list<string> */
function admin_vehicle_coverage_types(): array
{
    return ['comprehensive', 'liability', 'third_party'];
}

function admin_vehicle_coverage_label(string $type, string $locale): string
{
    $key = 'vehicles_coverage_' . $type;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $type));
}

/** @return list<string> */
function admin_vehicle_maintenance_types(): array
{
    return ['service', 'repair', 'inspection', 'tires'];
}

function admin_vehicle_maintenance_type_label(string $type, string $locale): string
{
    $key = 'vehicles_maint_type_' . $type;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $type));
}

/** @return list<string> */
function admin_vehicle_fuel_types(): array
{
    return ['diesel', 'gasoline', 'electric'];
}

function admin_vehicle_fuel_type_label(string $type, string $locale): string
{
    $key = 'vehicles_fuel_type_' . $type;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $type));
}

/** @return list<string> */
function admin_vehicle_mileage_sources(): array
{
    return ['manual', 'fuel', 'maintenance', 'gps'];
}

function admin_vehicle_mileage_source_label(string $source, string $locale): string
{
    $key = 'vehicles_mileage_source_' . $source;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $source));
}

/** @return list<string> */
function admin_route_statuses(): array
{
    return ['active', 'inactive', 'planned'];
}

function admin_route_status_label(string $status, string $locale): string
{
    $key = 'route_net_status_' . $status;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $status));
}

function admin_route_status_class(string $status): string
{
    return match ($status) {
        'active' => 'is-delivered',
        'planned' => 'is-transit',
        'inactive' => 'is-alert',
        default => '',
    };
}

/** @return list<string> */
function admin_route_road_types(): array
{
    return ['highway', 'national', 'urban', 'mixed'];
}

function admin_route_road_type_label(string $type, string $locale): string
{
    $key = 'route_net_road_' . $type;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $type));
}

/** @return list<string> */
function admin_route_cost_types(): array
{
    return ['operating', 'fuel', 'toll', 'labor', 'other'];
}

function admin_route_cost_type_label(string $type, string $locale): string
{
    $key = 'route_net_cost_' . $type;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $type));
}

/** @return list<string> */
function admin_driver_availability_statuses(): array
{
    return ['available', 'on_mission', 'off_duty', 'unavailable'];
}

function admin_driver_availability_label(string $status, string $locale): string
{
    $key = 'drivers_avail_' . $status;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $status));
}

function admin_driver_availability_class(string $status): string
{
    return match ($status) {
        'available' => 'is-delivered',
        'on_mission' => 'is-transit',
        'off_duty' => 'is-alert',
        'unavailable' => 'is-alert',
        default => '',
    };
}

function admin_driver_account_status_label(string $status, string $locale): string
{
    $key = 'drivers_status_' . $status;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $status));
}

/** @return list<string> */
function admin_customer_statuses(): array
{
    return ['active', 'blocked', 'archived'];
}

function admin_customer_status_label(string $status, string $locale): string
{
    $key = 'customers_status_' . $status;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $status));
}

function admin_customer_status_class(string $status): string
{
    return match ($status) {
        'active' => 'is-delivered',
        'blocked' => 'is-alert',
        'archived' => 'is-transit',
        default => '',
    };
}

/** @return list<string> */
function admin_customer_types(): array
{
    return ['individual', 'company'];
}

function admin_customer_type_label(string $type, string $locale): string
{
    $key = 'customers_type_' . $type;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $type));
}

function admin_customer_loyalty_label(string $tier, string $locale): string
{
    $key = 'customers_loyalty_' . $tier;
    $label = admin_t($key, $locale);

    return $label !== $key ? $label : ucfirst($tier);
}

function admin_render_vehicles_subnav(string $active, string $locale): void
{
    $items = [
        'fleet'       => ['href' => 'vehicles.php', 'icon' => 'fa-truck', 'label' => admin_t('vehicles_nav_fleet', $locale)],
        'insurance'   => ['href' => 'vehicles.php?section=insurance', 'icon' => 'fa-shield-halved', 'label' => admin_t('vehicles_nav_insurance', $locale)],
        'maintenance' => ['href' => 'maintenance.php', 'icon' => 'fa-wrench', 'label' => admin_t('vehicles_nav_maintenance', $locale)],
        'fuel'        => ['href' => 'fuel.php', 'icon' => 'fa-gas-pump', 'label' => admin_t('vehicles_nav_fuel', $locale)],
        'mileage'     => ['href' => 'fuel.php?section=mileage', 'icon' => 'fa-gauge-high', 'label' => admin_t('vehicles_nav_mileage', $locale)],
    ];
    ?>
    <nav class="admin-agencies-subnav admin-vehicles-subnav" aria-label="<?= htmlspecialchars(admin_t('vehicles_nav_utility', $locale)) ?>">
        <span class="admin-agencies-subnav-label"><?= htmlspecialchars(admin_t('vehicles_nav_utility', $locale)) ?></span>
        <ul class="admin-agencies-subnav-list">
            <?php foreach ($items as $key => $item): ?>
                <?php if (!empty($item['hidden'])) continue; ?>
                <li>
                    <a href="<?= htmlspecialchars($item['href']) ?>" class="admin-agencies-subnav-link<?= $active === $key ? ' is-active' : '' ?>">
                        <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <?php
}

function admin_render_routes_subnav(string $active, string $locale): void
{
    $items = [
        'routes'    => ['href' => 'routes.php', 'icon' => 'fa-route', 'label' => admin_t('route_net_nav_routes', $locale)],
        'cities'    => ['href' => 'cities.php', 'icon' => 'fa-city', 'label' => admin_t('route_net_nav_cities', $locale)],
        'distances' => ['href' => 'distances.php', 'icon' => 'fa-ruler', 'label' => admin_t('route_net_nav_distances', $locale)],
        'costs'     => ['href' => 'costs.php', 'icon' => 'fa-coins', 'label' => admin_t('route_net_nav_costs', $locale)],
    ];
    ?>
    <nav class="admin-agencies-subnav admin-vehicles-subnav" aria-label="<?= htmlspecialchars(admin_t('route_net_nav_utility', $locale)) ?>">
        <span class="admin-agencies-subnav-label"><?= htmlspecialchars(admin_t('route_net_nav_utility', $locale)) ?></span>
        <ul class="admin-agencies-subnav-list">
            <?php foreach ($items as $key => $item): ?>
                <li>
                    <a href="<?= htmlspecialchars($item['href']) ?>" class="admin-agencies-subnav-link<?= $active === $key ? ' is-active' : '' ?>">
                        <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <?php
}

function admin_render_drivers_subnav(string $active, string $locale): void
{
    $items = [
        'performance'  => ['href' => 'performance.php', 'icon' => 'fa-chart-line', 'label' => admin_t('drivers_nav_performance', $locale)],
        'deliveries'   => ['href' => 'performance.php?section=deliveries', 'icon' => 'fa-box-open', 'label' => admin_t('drivers_nav_deliveries', $locale)],
        'availability' => ['href' => 'performance.php?section=availability', 'icon' => 'fa-calendar-check', 'label' => admin_t('drivers_nav_availability', $locale)],
    ];
    ?>
    <nav class="admin-agencies-subnav admin-vehicles-subnav" aria-label="<?= htmlspecialchars(admin_t('drivers_nav_utility', $locale)) ?>">
        <span class="admin-agencies-subnav-label"><?= htmlspecialchars(admin_t('drivers_nav_utility', $locale)) ?></span>
        <ul class="admin-agencies-subnav-list">
            <?php foreach ($items as $key => $item): ?>
                <li>
                    <a href="<?= htmlspecialchars($item['href']) ?>" class="admin-agencies-subnav-link<?= $active === $key ? ' is-active' : '' ?>">
                        <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <?php
}

function admin_render_customers_subnav(string $active, string $locale, int $customerId = 0): void
{
    $idQs = $customerId > 0 ? '?id=' . $customerId : '';
    $historyQs = $customerId > 0 ? '?section=history&id=' . $customerId : '';
    $paymentsQs = $customerId > 0 ? '?section=payments&id=' . $customerId : '';
    $statsQs = $customerId > 0 ? '?section=statistics&id=' . $customerId : '';
    $loyaltyQs = $customerId > 0 ? '?section=loyalty&id=' . $customerId : '';
    $shipmentsQs = $customerId > 0 ? '?id=' . $customerId : '';

    $items = [
        'history'    => ['href' => 'profile.php' . $historyQs, 'icon' => 'fa-clock-rotate-left', 'label' => admin_t('customers_nav_history', $locale)],
        'shipments'  => ['href' => 'shipments.php' . $shipmentsQs, 'icon' => 'fa-boxes-stacked', 'label' => admin_t('customers_nav_shipments', $locale)],
        'payments'   => ['href' => 'profile.php' . $paymentsQs, 'icon' => 'fa-coins', 'label' => admin_t('customers_nav_payments', $locale)],
        'statistics' => ['href' => 'profile.php' . $statsQs, 'icon' => 'fa-chart-column', 'label' => admin_t('customers_nav_statistics', $locale)],
        'loyalty'    => ['href' => 'profile.php' . $loyaltyQs, 'icon' => 'fa-star', 'label' => admin_t('customers_nav_loyalty', $locale)],
    ];
    ?>
    <nav class="admin-agencies-subnav admin-vehicles-subnav" aria-label="<?= htmlspecialchars(admin_t('customers_nav_consult', $locale)) ?>">
        <span class="admin-agencies-subnav-label"><?= htmlspecialchars(admin_t('customers_nav_consult', $locale)) ?></span>
        <ul class="admin-agencies-subnav-list">
            <?php foreach ($items as $key => $item): ?>
                <li>
                    <a href="<?= htmlspecialchars($item['href']) ?>" class="admin-agencies-subnav-link<?= $active === $key ? ' is-active' : '' ?><?= $customerId <= 0 ? ' is-disabled' : '' ?>">
                        <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <?php
}

function admin_asset_url(string $path): string
{
    return Auth::url('assets/' . ltrim($path, '/'));
}

function admin_asset_prefix(int $depth = 0): string
{
    return ($depth > 0 ? str_repeat('../', $depth) : '../') . 'assets/';
}

function admin_render_head(string $title, string $locale, int $depth = 0): void
{
    unset($depth);
    ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($title) ?> — ColisTrak</title>
    <?php colistrak_theme_inline_script(); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars(admin_asset_url('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(admin_asset_url('css/admin-theme.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(admin_asset_url('css/admin.css')) ?>">
    <?php
}

function admin_render_sidebar(string $active, string $locale, int $depth = 0): void
{
    $prefix = $depth > 0 ? str_repeat('../', $depth) : '';
    $logoutHref = ($depth > 0 ? str_repeat('../', $depth + 1) : '../') . 'logout.php';
    $opsNav = [
        'dashboard' => ['icon' => 'fa-gauge-high', 'label' => admin_t('dashboard', $locale), 'href' => 'dashboard.php'],
        'communication' => ['icon' => 'fa-tower-broadcast', 'label' => admin_t('communication', $locale), 'href' => '../communication/dashboard.php'],
        'parcels'   => ['icon' => 'fa-boxes-stacked', 'label' => admin_t('parcels', $locale), 'href' => 'parcels.php'],
        'transport' => ['icon' => 'fa-truck-fast', 'label' => admin_t('transport', $locale), 'href' => 'transport.php'],
        'live_map'  => ['icon' => 'fa-satellite-dish', 'label' => admin_t('live_map', $locale), 'href' => 'live_map.php'],
        'routes'    => ['icon' => 'fa-route', 'label' => admin_t('routes', $locale), 'href' => 'route_history.php'],
    ];
    $adminNav = [
        'warehouse' => ['icon' => 'fa-warehouse', 'label' => admin_t('warehouse', $locale), 'href' => 'warehouse.php'],
        'agencies'  => ['icon' => 'fa-building', 'label' => admin_t('agencies', $locale), 'href' => 'agencies/index.php'],
        'vehicles'      => ['icon' => 'fa-truck', 'label' => admin_t('vehicles', $locale), 'href' => 'vehicles/vehicles.php'],
        'route_network' => ['icon' => 'fa-map-signs', 'label' => admin_t('route_network', $locale), 'href' => 'routes/routes.php'],
        'drivers'       => ['icon' => 'fa-id-card', 'label' => admin_t('drivers', $locale), 'href' => 'drivers/drivers.php'],
        'customers'     => ['icon' => 'fa-user-group', 'label' => admin_t('customers_mgmt', $locale), 'href' => 'customers/customers.php'],
        'users'         => ['icon' => 'fa-users', 'label' => admin_t('users', $locale), 'href' => 'users.php'],
    ];
    $accountNav = [
        'profile'       => ['icon' => 'fa-user', 'label' => admin_t('profile', $locale), 'href' => 'profile.php'],
        'notifications' => ['icon' => 'fa-bell', 'label' => admin_t('notifications', $locale), 'href' => 'notifications.php'],
    ];
    $systemNav = [];
    if (admin_can_manage_settings()) {
        $systemNav['settings'] = ['icon' => 'fa-gear', 'label' => admin_t('settings', $locale), 'href' => 'settings.php'];
    }
    if (admin_can_view_logs()) {
        $systemNav['activity_logs'] = ['icon' => 'fa-clock-rotate-left', 'label' => admin_t('activity_logs', $locale), 'href' => 'activity_logs.php'];
        $systemNav['audit_logs'] = ['icon' => 'fa-shield-halved', 'label' => admin_t('audit_logs', $locale), 'href' => 'audit_logs.php'];
    }
    $isAgenciesSection = str_starts_with($active, 'agencies');
    $isVehiclesSection = $active === 'vehicles';
    $isRouteNetworkSection = $active === 'route_network';
    $isDriversSection = $active === 'drivers';
    $isCustomersSection = $active === 'customers';
    $isAccountSection = in_array($active, ['profile', 'notifications', 'settings', 'activity_logs', 'audit_logs'], true);
    ?>
    <aside class="admin-sidebar" id="admin-sidebar">
        <div class="admin-sidebar-inner">
            <a class="admin-brand" href="<?= htmlspecialchars($prefix . 'dashboard.php') ?>">
                <span class="admin-brand-mark">CT</span>
                <span class="admin-brand-text">
                    <strong>ColisTrak</strong>
                    <span>Logistics Ops</span>
                </span>
            </a>

            <div class="admin-nav-section"><?= htmlspecialchars(admin_t('nav_ops', $locale)) ?></div>
            <nav>
                <ul class="admin-nav">
                    <?php foreach ($opsNav as $key => $item): ?>
                        <li>
                            <a href="<?= htmlspecialchars($prefix . $item['href']) ?>" class="<?= $active === $key ? 'is-active' : '' ?>">
                                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                                <span><?= htmlspecialchars($item['label']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="admin-nav-section"><?= htmlspecialchars(admin_t('nav_admin', $locale)) ?></div>
            <nav>
                <ul class="admin-nav">
                    <?php foreach ($adminNav as $key => $item): ?>
                        <li>
                            <a href="<?= htmlspecialchars($prefix . $item['href']) ?>" class="<?= ($active === $key || ($key === 'agencies' && $isAgenciesSection) || ($key === 'vehicles' && $isVehiclesSection) || ($key === 'route_network' && $isRouteNetworkSection) || ($key === 'drivers' && $isDriversSection) || ($key === 'customers' && $isCustomersSection)) ? 'is-active' : '' ?>">
                                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                                <span><?= htmlspecialchars($item['label']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="admin-nav-section"><?= htmlspecialchars(admin_t('nav_account', $locale)) ?></div>
            <nav>
                <ul class="admin-nav">
                    <?php foreach ($accountNav as $key => $item): ?>
                        <li>
                            <a href="<?= htmlspecialchars($prefix . $item['href']) ?>" class="<?= ($active === $key || ($isAccountSection && $active === $key)) ? 'is-active' : '' ?>">
                                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                                <span><?= htmlspecialchars($item['label']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <?php if ($systemNav !== []): ?>
            <div class="admin-nav-section"><?= htmlspecialchars(admin_t('nav_system', $locale)) ?></div>
            <nav>
                <ul class="admin-nav">
                    <?php foreach ($systemNav as $key => $item): ?>
                        <li>
                            <a href="<?= htmlspecialchars($prefix . $item['href']) ?>" class="<?= $active === $key ? 'is-active' : '' ?>">
                                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                                <span><?= htmlspecialchars($item['label']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
            <?php endif; ?>

            <div class="admin-sidebar-footer">
                <a href="<?= htmlspecialchars($logoutHref) ?>" class="admin-nav-logout">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span><?= htmlspecialchars(admin_t('logout', $locale)) ?></span>
                </a>
            </div>
        </div>
    </aside>
    <div class="admin-overlay" id="admin-overlay" hidden></div>
    <?php
}

function admin_render_agencies_subnav(string $active, string $locale, bool $canManage = false): void
{
    $items = [
        'agencies'    => ['href' => 'index.php', 'icon' => 'fa-building', 'label' => admin_t('agencies_nav_directory', $locale)],
        'create'      => ['href' => 'create.php', 'icon' => 'fa-plus', 'label' => admin_t('agencies_nav_create', $locale), 'manage' => true],
        'employees'   => ['href' => 'employees.php', 'icon' => 'fa-users', 'label' => admin_t('agencies_nav_employees', $locale)],
        'stats'       => ['href' => 'stats.php', 'icon' => 'fa-chart-column', 'label' => admin_t('agencies_nav_stats', $locale)],
        'performance' => ['href' => 'performance.php', 'icon' => 'fa-gauge-high', 'label' => admin_t('agencies_nav_performance', $locale)],
    ];
    ?>
    <nav class="admin-agencies-subnav" aria-label="<?= htmlspecialchars(admin_t('agencies_nav_utility', $locale)) ?>">
        <span class="admin-agencies-subnav-label"><?= htmlspecialchars(admin_t('agencies_nav_utility', $locale)) ?></span>
        <ul class="admin-agencies-subnav-list">
            <?php foreach ($items as $key => $item): ?>
                <?php if (!empty($item['manage']) && !$canManage) continue; ?>
                <li>
                    <a href="<?= htmlspecialchars($item['href']) ?>" class="admin-agencies-subnav-link<?= $active === $key ? ' is-active' : '' ?>">
                        <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <?php
}

function admin_render_account_subnav(string $active, string $locale): void
{
    $items = [
        'profile'       => ['href' => 'profile.php', 'icon' => 'fa-user', 'label' => admin_t('profile', $locale)],
        'notifications' => ['href' => 'notifications.php', 'icon' => 'fa-bell', 'label' => admin_t('notifications', $locale)],
    ];
    if (admin_can_manage_settings()) {
        $items['settings'] = ['href' => 'settings.php', 'icon' => 'fa-gear', 'label' => admin_t('settings', $locale)];
    }
    if (admin_can_view_logs()) {
        $items['activity_logs'] = ['href' => 'activity_logs.php', 'icon' => 'fa-clock-rotate-left', 'label' => admin_t('activity_logs', $locale)];
        $items['audit_logs'] = ['href' => 'audit_logs.php', 'icon' => 'fa-shield-halved', 'label' => admin_t('audit_logs', $locale)];
    }
    ?>
    <nav class="admin-agencies-subnav admin-account-subnav" aria-label="<?= htmlspecialchars(admin_t('account_nav_utility', $locale)) ?>">
        <span class="admin-agencies-subnav-label"><?= htmlspecialchars(admin_t('account_nav_utility', $locale)) ?></span>
        <ul class="admin-agencies-subnav-list">
            <?php foreach ($items as $key => $item): ?>
                <li>
                    <a href="<?= htmlspecialchars($item['href']) ?>" class="admin-agencies-subnav-link<?= $active === $key ? ' is-active' : '' ?>">
                        <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <?php
}

function admin_render_command_bar(string $userName, string $locale, ?string $agencyName = null, int $depth = 0): void
{
    $role = $_SESSION['role'] ?? 'staff';
    $dateFmt = $locale === 'fr' ? 'd/m/Y · H:i' : 'M j, Y · g:i A';
    $prefix = $depth > 0 ? str_repeat('../', $depth) : '';
    $showCommWidget = false;
    $commHubUrl = '';
    $commApiUrl = '';
    if (!empty($_SESSION['user_id']) && class_exists('Auth')) {
        $authBar = new Auth();
        if ($authBar->hasPermission('comm.access')) {
            $showCommWidget = true;
            $commHubUrl = Auth::url('communication/dashboard.php');
            $commApiUrl = Auth::url('api/v1/comm.php');
        }
    }
    ?>
    <header class="admin-command-bar">
        <div class="admin-command-left">
            <button type="button" class="admin-menu-toggle" id="admin-menu-toggle" aria-label="Menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            <span class="admin-live-indicator"><?= htmlspecialchars(admin_t('ops_active', $locale)) ?></span>
            <time class="admin-command-date" datetime="<?= date('c') ?>"><?= date($dateFmt) ?></time>
        </div>
        <div class="admin-command-right">
            <div class="lang-switch" role="group" aria-label="Language">
                <a href="?lang=fr" class="<?= $locale === 'fr' ? 'active' : '' ?>">FR</a>
                <a href="?lang=en" class="<?= $locale === 'en' ? 'active' : '' ?>">EN</a>
            </div>
            <?php colistrak_theme_switcher($locale); ?>
            <form class="admin-search" action="<?= htmlspecialchars(Auth::url('admin/parcels.php')) ?>" method="get">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="q" placeholder="<?= htmlspecialchars(admin_t('search_ph', $locale)) ?>">
            </form>
            <a href="<?= htmlspecialchars(Auth::url('admin/notifications.php')) ?>" class="admin-notifications-link" title="<?= htmlspecialchars(admin_t('notifications', $locale)) ?>" data-notifications-api="<?= htmlspecialchars(Auth::url('api/notifications_manager.php')) ?>">
                <i class="fa-solid fa-bell"></i>
                <span class="admin-notifications-badge" id="adminNotifBadge" hidden>0</span>
            </a>
            <?php if ($showCommWidget): ?>
            <a href="<?= htmlspecialchars($commHubUrl) ?>" class="admin-comm-link" title="<?= htmlspecialchars(admin_t('communication', $locale)) ?>" data-comm-api="<?= htmlspecialchars($commApiUrl) ?>">
                <i class="fa-solid fa-tower-broadcast"></i>
                <span class="admin-comm-badge" id="adminCommBadge" hidden>0</span>
            </a>
            <?php endif; ?>
            <a href="<?= htmlspecialchars(Auth::url('admin/profile.php')) ?>" class="admin-profile">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($userName) ?>&background=d4a017&color=0a0c10&bold=true" alt="">
                <div class="admin-profile-meta">
                    <strong><?= htmlspecialchars($userName) ?></strong>
                    <span><?= htmlspecialchars($agencyName ?: strtoupper(str_replace('_', ' ', $role))) ?></span>
                </div>
            </a>
        </div>
    </header>
    <?php
}

/** @deprecated Use admin_render_command_bar */
function admin_render_topbar(string $userName, string $locale, ?string $agencyName = null, int $depth = 0): void
{
    admin_render_command_bar($userName, $locale, $agencyName, $depth);
}
