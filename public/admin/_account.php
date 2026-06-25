<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

/**
 * @param list<string> $labelKeys
 * @return array<string, mixed>
 */
function admin_account_page_init(array $labelKeys = [], ?callable $accessCheck = null): array
{
    $auth = new Auth();
    $auth->requireLogin();

    if ($accessCheck !== null && !$accessCheck()) {
        header('Location: ' . Auth::url('admin/profile.php'));
        exit;
    }

    $locale = admin_locale();
    $scope = admin_agency_scope();
    $userName = $_SESSION['name'] ?? 'User';
    $agencyName = null;

    if ($scope['agency_id']) {
        $db = Database::connect();
        $stmtAg = $db->prepare('SELECT name FROM agencies WHERE id = ? LIMIT 1');
        $stmtAg->execute([$scope['agency_id']]);
        $agencyName = $stmtAg->fetchColumn() ?: null;
    }

    $labels = [];
    foreach (array_unique($labelKeys) as $key) {
        $labels[$key] = admin_t($key, $locale);
    }

    return [
        'locale' => $locale,
        'userName' => $userName,
        'agencyName' => $agencyName,
        'userId' => (int) ($_SESSION['user_id'] ?? 0),
        'role' => $_SESSION['role'] ?? '',
        'canManageSettings' => admin_can_manage_settings(),
        'canViewLogs' => admin_can_view_logs(),
        'labels' => $labels,
        'apiUrl' => '',
        'assetsPrefix' => Auth::url('assets/'),
    ];
}

function admin_account_render_script_config(array $ctx, string $module, array $extra = []): void
{
    $payload = array_merge([
        'apiUrl' => $ctx['apiUrl'],
        'locale' => $ctx['locale'],
        'labels' => $ctx['labels'],
        'userId' => $ctx['userId'],
        'canManageSettings' => $ctx['canManageSettings'],
        'canViewLogs' => $ctx['canViewLogs'],
    ], $extra);
    echo '<script>window.__COLISTRAK_' . strtoupper($module) . '__ = '
        . json_encode($payload, JSON_UNESCAPED_UNICODE) . ';</script>';
}
