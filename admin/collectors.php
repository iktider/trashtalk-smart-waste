<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_ADMIN);
$extraCss = ['dispatch.css'];

$pdo = db_main();
$sql = "
    SELECT c.collector_id, c.name, c.phone, c.vehicle_type, c.availability, c.status,
           a.area_name,
           GROUP_CONCAT(wt.type_name ORDER BY wt.type_name SEPARATOR ', ') AS waste_types,
           (SELECT COUNT(*) FROM collector_dispatch cd
            WHERE cd.collector_id = c.collector_id
              AND cd.dispatch_status IN ('Assigned', 'In Progress')) AS active_tasks
    FROM collectors c
    LEFT JOIN areas a ON c.area_id = a.area_id
    LEFT JOIN collector_waste_types cwt ON c.collector_id = cwt.collector_id
    LEFT JOIN waste_types wt ON cwt.type_id = wt.type_id
    GROUP BY c.collector_id, c.name, c.phone, c.vehicle_type, c.availability, c.status, a.area_name
    ORDER BY c.collector_id DESC
";
$collectors = $pdo->query($sql)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <div class="page-head">
        <h2>Collector Management</h2>
        <a href="collector_form.php" class="btn btn-primary">+ Add Collector</a>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Area</th>
                <th>Vehicle</th>
                <th>Waste Types</th>
                <th>Availability</th>
                <th>Open Tasks</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($collectors)): ?>
            <tr><td colspan="10">No collectors found.</td></tr>
        <?php else: ?>
            <?php foreach ($collectors as $col): ?>
                <tr>
                    <td>#<?= e((string)$col['collector_id']) ?></td>
                    <td><?= e((string)$col['name']) ?></td>
                    <td><?= e((string)$col['phone']) ?></td>
                    <td><?= e((string)($col['area_name'] ?? 'Unassigned')) ?></td>
                    <td><?= e((string)($col['vehicle_type'] ?? '—')) ?></td>
                    <td><?= e((string)($col['waste_types'] ?? 'None')) ?></td>
                    <td><?= e(ucfirst(str_replace('_', ' ', (string)$col['availability']))) ?></td>
                    <td><?= e((string)$col['active_tasks']) ?></td>
                    <td>
                        <span class="badge <?= $col['status'] === 'active' ? 'badge-success' : 'badge-muted' ?>">
                            <?= e(ucfirst((string)$col['status'])) ?>
                        </span>
                    </td>
                    <td class="action-cell">
                        <a href="collector_form.php?id=<?= (int)$col['collector_id'] ?>" class="btn btn-sm">Edit</a>
                        <form method="POST" action="collector_toggle.php" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="collector_id" value="<?= (int)$col['collector_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-warning">
                                <?= $col['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
