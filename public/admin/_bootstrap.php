<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/Core/Auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

/**
 * @param list<string> $extraLabelKeys
 * @return array<string, mixed>
 */
function admin_page_init(array $extraLabelKeys = []): array
{
    $locale = admin_locale();
    $scope = admin_agency_scope();
    $userName = (string) ($_SESSION['name'] ?? 'User');
    $agencyName = null;

    if ($scope['agency_id']) {
        $db = Database::connect();
        $stmtAg = $db->prepare('SELECT name FROM agencies WHERE id = ? LIMIT 1');
        $stmtAg->execute([$scope['agency_id']]);
        $agencyName = $stmtAg->fetchColumn() ?: null;
    }

    $labels = [];
    foreach (array_unique($extraLabelKeys) as $key) {
        $labels[$key] = admin_t($key, $locale);
    }

    return [
        'locale'              => $locale,
        'userName'            => $userName,
        'agencyName'          => $agencyName,
        'scope'               => $scope,
        'userId'              => (int) ($_SESSION['user_id'] ?? 0),
        'role'                => (string) ($_SESSION['role'] ?? ''),
        'canManageAgencies'   => admin_can_manage_agencies(),
        'canManageUsers'      => admin_can_manage_users(),
        'canManageWarehouses' => admin_can_manage_warehouses(),
        'canManageSettings'   => admin_can_manage_settings(),
        'canViewLogs'         => admin_can_view_logs(),
        'labels'              => $labels,
        'assetsPrefix'        => Auth::url('assets/'),
        'apiUrl'              => Auth::url('api/'),
    ];
}
