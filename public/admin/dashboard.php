<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

$auth = new Auth();
$auth->requireLogin();

$locale = admin_locale();
$db = Database::connect();
$scope = admin_agency_scope();

$userName = $_SESSION['name'] ?? 'User';
$agencyName = null;

if ($scope['agency_id']) {
    $stmtAg = $db->prepare('SELECT name FROM agencies WHERE id = ? LIMIT 1');
    $stmtAg->execute([$scope['agency_id']]);
    $agencyName = $stmtAg->fetchColumn() ?: null;
}

function admin_scalar(PDO $db, string $sql, array $params = []): int
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function admin_try_scalar(PDO $db, string $sql, array $params = []): int
{
    try {
        return admin_scalar($db, $sql, $params);
    } catch (PDOException $e) {
        return 0;
    }
}

$parcelWhere = ' WHERE 1=1' . $scope['clause'];
$parcelParams = $scope['params'];

$totalParcels = admin_scalar($db, 'SELECT COUNT(*) FROM parcels' . $parcelWhere, $parcelParams);

$inTransit = admin_scalar(
    $db,
    "SELECT COUNT(*) FROM parcels{$parcelWhere} AND status IN ('in_transit', 'out_for_delivery', 'assigned')",
    $parcelParams
);

$deliveredToday = admin_scalar(
    $db,
    "SELECT COUNT(*) FROM parcels{$parcelWhere} AND status = 'delivered' AND DATE(updated_at) = CURDATE()",
    $parcelParams
);

$pendingParcels = admin_scalar(
    $db,
    "SELECT COUNT(*) FROM parcels{$parcelWhere} AND status IN ('pending', 'received_at_agency', 'received', 'processing')",
    $parcelParams
);

$activeIncidents = admin_try_scalar(
    $db,
    'SELECT COUNT(*) FROM incidents WHERE status NOT IN (\'resolved\', \'closed\')'
);

$activeMissions = admin_try_scalar(
    $db,
    "SELECT COUNT(*) FROM transport_missions WHERE status IN ('scheduled', 'in_progress')"
);

$deliveredTotal = admin_scalar(
    $db,
    "SELECT COUNT(*) FROM parcels{$parcelWhere} AND status = 'delivered'",
    $parcelParams
);

$deliveryRate = $totalParcels > 0 ? round(($deliveredTotal / $totalParcels) * 100, 1) : 0;

$statusBreakdown = [];
try {
    $sql = "SELECT status, COUNT(*) AS cnt FROM parcels{$parcelWhere} GROUP BY status ORDER BY cnt DESC LIMIT 8";
    $stmt = $db->prepare($sql);
    $stmt->execute($parcelParams);
    $statusBreakdown = $stmt->fetchAll() ?: [];
} catch (PDOException $e) {
    $statusBreakdown = [];
}

$maxStatusCount = 1;
foreach ($statusBreakdown as $row) {
    $maxStatusCount = max($maxStatusCount, (int) $row['cnt']);
}

$activities = [];
try {
    $agencyFilter = '';
    $activityParams = [];
    if ($scope['agency_id']) {
        $agencyFilter = ' AND (p.origin_agency_id = ? OR p.destination_agency_id = ? OR p.current_agency_id = ?)';
        $activityParams = [$scope['agency_id'], $scope['agency_id'], $scope['agency_id']];
    }

    $stmtAct = $db->prepare("
        SELECT h.status, h.created_at, p.tracking_number, u.first_name, u.last_name
        FROM parcel_tracking_history h
        JOIN parcels p ON h.parcel_id = p.id
        LEFT JOIN users u ON h.handled_by = u.id
        WHERE 1=1 {$agencyFilter}
        ORDER BY h.created_at DESC
        LIMIT 8
    ");
    $stmtAct->execute($activityParams);
    $activities = $stmtAct->fetchAll() ?: [];
} catch (PDOException $e) {
    $activities = [];
}

$chartLabels = [];
$chartParcels = [];
$chartRevenue = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $chartLabels[] = $locale === 'fr'
        ? date('d/m', strtotime($date))
        : date('M j', strtotime($date));

    $daySql = 'SELECT COUNT(*) FROM parcels WHERE DATE(created_at) = ?' . $scope['clause'];
    $dayParams = array_merge([$date], $scope['params']);
    $chartParcels[] = admin_scalar($db, $daySql, $dayParams);

    $revSql = 'SELECT COALESCE(SUM(weight_kg * 15), 0) FROM parcels WHERE DATE(created_at) = ?' . $scope['clause'];
    $revStmt = $db->prepare($revSql);
    $revStmt->execute($dayParams);
    $chartRevenue[] = (float) $revStmt->fetchColumn();
}

function admin_format_datetime(string $datetime, string $locale): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    return $locale === 'fr' ? date('d/m H:i', $ts) : date('M j, g:i A', $ts);
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('dashboard', $locale), $locale); ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('dashboard', $locale); ?>

    <div class="admin-main">
        <?php admin_render_command_bar($userName, $locale, $agencyName); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('overview', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('welcome', $locale)) ?></p>
            </div>
            <span class="admin-scope-tag">
                <i class="fa-solid fa-building"></i>
                <?= htmlspecialchars($agencyName ?: admin_t('global_scope', $locale)) ?>
            </span>
        </header>

        <div class="admin-content">
            <!-- Hero KPIs -->
            <section class="admin-hero-kpis">
                <article class="admin-hero-kpi is-primary">
                    <span class="admin-hero-kpi-label"><?= htmlspecialchars(admin_t('total_parcels', $locale)) ?></span>
                    <span class="admin-hero-kpi-value"><?= number_format($totalParcels) ?></span>
                    <span class="admin-hero-kpi-meta">
                        <?= number_format($deliveredTotal) ?> <?= htmlspecialchars(admin_t('delivered_total', $locale)) ?>
                    </span>
                </article>
                <article class="admin-hero-kpi">
                    <span class="admin-hero-kpi-label"><?= htmlspecialchars(admin_t('in_transit', $locale)) ?></span>
                    <span class="admin-hero-kpi-value"><?= number_format($inTransit) ?></span>
                    <span class="admin-hero-kpi-meta"><?= htmlspecialchars(admin_t('active_missions', $locale)) ?>: <?= number_format($activeMissions) ?></span>
                </article>
                <article class="admin-hero-kpi">
                    <span class="admin-hero-kpi-label"><?= htmlspecialchars(admin_t('delivery_rate', $locale)) ?></span>
                    <span class="admin-hero-kpi-value"><?= $deliveryRate ?>%</span>
                    <span class="admin-hero-kpi-meta"><?= number_format($deliveredToday) ?> <?= htmlspecialchars(admin_t('today', $locale)) ?></span>
                </article>
            </section>

            <section class="admin-metric-strip">
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('delivered_today', $locale)) ?></label>
                    <strong class="is-ok"><?= number_format($deliveredToday) ?></strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('pending', $locale)) ?></label>
                    <strong><?= number_format($pendingParcels) ?></strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('active_incidents', $locale)) ?></label>
                    <strong class="<?= $activeIncidents > 0 ? 'is-alert' : '' ?>"><?= number_format($activeIncidents) ?></strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('active_missions', $locale)) ?></label>
                    <strong><?= number_format($activeMissions) ?></strong>
                </div>
            </section>

            <!-- Bento grid -->
            <section class="admin-bento">
                <article class="admin-panel admin-panel-chart">
                    <div class="admin-panel-head">
                        <h2><?= htmlspecialchars(admin_t('volume_revenue', $locale)) ?></h2>
                    </div>
                    <div class="admin-chart-wrap">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </article>

                <article class="admin-panel admin-panel-status">
                    <div class="admin-panel-head">
                        <h2><?= htmlspecialchars(admin_t('status_breakdown', $locale)) ?></h2>
                    </div>
                    <div class="admin-status-list">
                        <?php if ($statusBreakdown): ?>
                            <?php foreach ($statusBreakdown as $row): ?>
                                <?php
                                $count = (int) $row['cnt'];
                                $pct = round(($count / $maxStatusCount) * 100);
                                ?>
                                <div class="admin-status-item">
                                    <span><?= htmlspecialchars(admin_status_label((string) $row['status'], $locale)) ?></span>
                                    <strong><?= number_format($count) ?></strong>
                                    <div class="admin-status-track"><i style="width:<?= $pct ?>%;"></i></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="admin-empty">—</p>
                        <?php endif; ?>
                    </div>
                </article>

                <article class="admin-panel admin-panel-activity">
                    <div class="admin-panel-head">
                        <h2><?= htmlspecialchars(admin_t('recent_activity', $locale)) ?></h2>
                        <a href="parcels.php"><?= htmlspecialchars(admin_t('view_all', $locale)) ?> →</a>
                    </div>
                    <?php if ($activities): ?>
                        <table class="admin-activity-table">
                            <thead>
                                <tr>
                                    <th><?= htmlspecialchars(admin_t('col_tracking', $locale)) ?></th>
                                    <th><?= htmlspecialchars(admin_t('col_status', $locale)) ?></th>
                                    <th><?= htmlspecialchars(admin_t('col_agent', $locale)) ?></th>
                                    <th><?= htmlspecialchars(admin_t('col_time', $locale)) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activities as $activity): ?>
                                    <?php $status = (string) $activity['status']; ?>
                                    <tr>
                                        <td><span class="admin-tracking-code"><?= htmlspecialchars($activity['tracking_number']) ?></span></td>
                                        <td>
                                            <span class="admin-status-pill <?= admin_status_pill_class($status) ?>">
                                                <?= htmlspecialchars(admin_status_label($status, $locale)) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($activity['first_name'])): ?>
                                                <?= htmlspecialchars(trim($activity['first_name'] . ' ' . ($activity['last_name'] ?? ''))) ?>
                                            <?php else: ?>
                                                <span class="admin-time-cell">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="admin-time-cell"><?= htmlspecialchars(admin_format_datetime((string) $activity['created_at'], $locale)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="admin-empty"><?= htmlspecialchars(admin_t('no_activity', $locale)) ?></p>
                    <?php endif; ?>
                </article>

                <article class="admin-panel admin-panel-actions">
                    <div class="admin-panel-head">
                        <h2><?= htmlspecialchars(admin_t('quick_actions', $locale)) ?></h2>
                    </div>
                    <div class="admin-cmd-actions">
                        <a href="parcels.php" class="admin-cmd-btn">
                            <i class="fa-solid fa-plus"></i>
                            <div>
                                <?= htmlspecialchars(admin_t('new_parcel', $locale)) ?>
                                <small><?= htmlspecialchars(admin_t('manage_parcels', $locale)) ?></small>
                            </div>
                        </a>
                        <a href="transport.php" class="admin-cmd-btn">
                            <i class="fa-solid fa-truck-fast"></i>
                            <div>
                                <?= htmlspecialchars(admin_t('create_mission', $locale)) ?>
                                <small><?= htmlspecialchars(admin_t('transport', $locale)) ?></small>
                            </div>
                        </a>
                        <a href="live_map.php" class="admin-cmd-btn">
                            <i class="fa-solid fa-satellite-dish"></i>
                            <div>
                                <?= htmlspecialchars(admin_t('live_map', $locale)) ?>
                                <small><?= htmlspecialchars(admin_t('open_map', $locale)) ?></small>
                            </div>
                        </a>
                    </div>
                </article>

                <article class="admin-panel admin-panel-fleet">
                    <div class="admin-panel-head">
                        <h2><?= htmlspecialchars(admin_t('live_fleet', $locale)) ?></h2>
                    </div>
                    <div class="admin-fleet-grid">
                        <?php for ($d = 0; $d < 24; $d++): ?>
                            <span class="admin-fleet-dot" style="grid-column: <?= ($d % 24) + 1 ?>; grid-row: <?= intdiv($d, 8) + 1 ?>;"></span>
                        <?php endfor; ?>
                        <div class="admin-fleet-cta">
                            <a href="live_map.php" class="admin-fleet-link">
                                <i class="fa-solid fa-map-location-dot"></i>
                                <?= htmlspecialchars(admin_t('open_map', $locale)) ?>
                            </a>
                        </div>
                    </div>
                </article>
            </section>
        </div>
    </div>
</div>

<script>
    window.__COLISTRAK_DASHBOARD__ = {
        labels: <?= json_encode($chartLabels) ?>,
        parcelsData: <?= json_encode($chartParcels) ?>,
        revenueData: <?= json_encode($chartRevenue) ?>,
        parcelsLabel: <?= json_encode(admin_t('parcels_chart', $locale), JSON_UNESCAPED_UNICODE) ?>,
        revenueLabel: <?= json_encode(admin_t('revenue_chart', $locale), JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/admin.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.ColisTrakAdmin && window.__COLISTRAK_DASHBOARD__) {
            ColisTrakAdmin.buildDashboardChart(window.__COLISTRAK_DASHBOARD__);
        }
    });
</script>
</body>
</html>
