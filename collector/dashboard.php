<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_COLLECTOR);
$extraCss = ['dispatch.css'];
$cid = (int)current_id();

$pdo = db_main();
$st = $pdo->prepare("
    SELECT r.report_id, r.location, r.mobile, r.status, r.created_at,
           a.area_name, wt.type_name, cd.dispatch_id, cd.dispatch_status
    FROM collector_dispatch cd
    INNER JOIN waste_reports r ON cd.report_id = r.report_id
    LEFT JOIN areas a ON r.area_id = a.area_id
    LEFT JOIN waste_types wt ON r.type_id = wt.type_id
    WHERE cd.collector_id = ?
      AND cd.dispatch_status != 'Reassigned'
    ORDER BY FIELD(r.status, 'Assigned', 'In Progress', 'Completed', 'Rejected', 'Pending'), r.created_at DESC
");
$st->execute([$cid]);
$tasks = $st->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <div class="page-head">
        <h2>My Assigned Tasks</h2>
        <a href="profile.php" class="btn">My Profile</a>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>Report</th>
                <th>Area</th>
                <th>Waste Type</th>
                <th>Location</th>
                <th>Citizen Phone</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($tasks)): ?>
            <tr><td colspan="7">No tasks assigned to you yet.</td></tr>
        <?php else: ?>
            <?php foreach ($tasks as $t): ?>
                <tr>
                    <td>#<?= e((string)$t['report_id']) ?></td>
                    <td><?= e((string)$t['area_name']) ?></td>
                    <td><?= e((string)$t['type_name']) ?></td>
                    <td><?= e((string)$t['location']) ?></td>
                    <td><?= e((string)$t['mobile']) ?></td>
                    <td>
                        <span class="badge <?= $t['status'] === 'Completed' ? 'badge-success' : 'badge-muted' ?>">
                            <?= e((string)$t['status']) ?>
                        </span>
                    </td>
                    <td>
                        <a href="task_view.php?id=<?= (int)$t['report_id'] ?>" class="btn btn-sm btn-primary">Open Task</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
