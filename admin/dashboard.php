<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_ADMIN);
$extraCss = ['dispatch.css'];
$pdo = db_main();

$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_reports,
        SUM(status = 'Pending') AS pending_reports,
        SUM(status IN ('Assigned', 'In Progress')) AS active_reports,
        SUM(status = 'Completed') AS completed_reports
    FROM waste_reports
")->fetch();

$activeCollectors = (int)$pdo->query("SELECT COUNT(*) FROM collectors WHERE status = 'active'")->fetchColumn();
$totalCitizens = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$recentReports = $pdo->query("
    SELECT r.report_id, r.location, r.status, r.created_at,
           a.area_name, wt.type_name, c.name AS collector_name
    FROM waste_reports r
    LEFT JOIN areas a ON r.area_id = a.area_id
    LEFT JOIN waste_types wt ON r.type_id = wt.type_id
    LEFT JOIN collectors c ON r.collector_id = c.collector_id
    ORDER BY r.report_id DESC
    LIMIT 10
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <div class="page-head">
        <h2>Admin Dashboard</h2>
        <div class="action-cell">
            <a href="collectors.php" class="btn btn-sm">Collectors</a>
            <a href="assign_collector.php" class="btn btn-sm btn-primary">Assign Tasks</a>
            <a href="dispatch_log.php" class="btn btn-sm">Dispatch Log</a>
            <a href="schedules.php" class="btn btn-sm">Schedules</a>
            <a href="analytics.php" class="btn btn-sm">Analytics</a>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <span class="kpi-label">Total Reports</span>
            <strong class="kpi-val"><?= (int)($stats['total_reports'] ?? 0) ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Pending</span>
            <strong class="kpi-val"><?= (int)($stats['pending_reports'] ?? 0) ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Assigned / In Progress</span>
            <strong class="kpi-val"><?= (int)($stats['active_reports'] ?? 0) ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Completed</span>
            <strong class="kpi-val"><?= (int)($stats['completed_reports'] ?? 0) ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Active Collectors</span>
            <strong class="kpi-val"><?= $activeCollectors ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Registered Citizens</span>
            <strong class="kpi-val"><?= $totalCitizens ?></strong>
        </div>
    </div>

    <h3>Recent Waste Reports</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th>Report</th>
                <th>Area</th>
                <th>Waste Type</th>
                <th>Location</th>
                <th>Collector</th>
                <th>Status</th>
                <th>Submitted</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($recentReports)): ?>
            <tr><td colspan="7">No waste reports submitted yet.</td></tr>
        <?php else: ?>
            <?php foreach ($recentReports as $r): ?>
                <tr>
                    <td>#<?= e((string)$r['report_id']) ?></td>
                    <td><?= e((string)$r['area_name']) ?></td>
                    <td><?= e((string)$r['type_name']) ?></td>
                    <td><?= e((string)$r['location']) ?></td>
                    <td><?= e((string)($r['collector_name'] ?? 'Unassigned')) ?></td>
                    <td>
                        <span class="badge <?= $r['status'] === 'Completed' ? 'badge-success' : 'badge-muted' ?>">
                            <?= e((string)$r['status']) ?>
                        </span>
                    </td>
                    <td><?= e((string)$r['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
