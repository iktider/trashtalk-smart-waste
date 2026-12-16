<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_ADMIN);
$extraCss = ['dispatch.css'];

$logs = db_main()->query("
    SELECT cd.dispatch_id, cd.report_id, cd.dispatch_mode, cd.dispatch_status,
           cd.assigned_at, cd.proof_photo,
           c.name AS collector_name, a.area_name, wt.type_name
    FROM collector_dispatch cd
    LEFT JOIN collectors c ON cd.collector_id = c.collector_id
    LEFT JOIN waste_reports r ON cd.report_id = r.report_id
    LEFT JOIN areas a ON r.area_id = a.area_id
    LEFT JOIN waste_types wt ON r.type_id = wt.type_id
    ORDER BY cd.dispatch_id DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <h2>Collector Dispatch History</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Dispatch ID</th>
                <th>Report</th>
                <th>Area / Waste</th>
                <th>Collector</th>
                <th>Dispatch Mode</th>
                <th>Status</th>
                <th>Assigned At</th>
                <th>Proof</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($logs)): ?>
            <tr><td colspan="8">No dispatch history recorded yet.</td></tr>
        <?php else: ?>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td>#<?= e((string)$l['dispatch_id']) ?></td>
                    <td>#<?= e((string)$l['report_id']) ?></td>
                    <td><?= e((string)$l['area_name']) ?> (<?= e((string)$l['type_name']) ?>)</td>
                    <td><?= e((string)$l['collector_name']) ?></td>
                    <td><?= e(ucfirst((string)$l['dispatch_mode'])) ?></td>
                    <td><?= e((string)$l['dispatch_status']) ?></td>
                    <td><?= e((string)$l['assigned_at']) ?></td>
                    <td>
                        <?php if (!empty($l['proof_photo'])): ?>
                            <a href="../uploads/proof/<?= e((string)$l['proof_photo']) ?>" target="_blank">View Photo</a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
