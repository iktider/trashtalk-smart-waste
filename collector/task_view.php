<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_COLLECTOR);
$extraCss = ['dispatch.css'];
$cid = (int)current_id();
$reportId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$pdo = db_main();
$st = $pdo->prepare("
    SELECT r.*, a.area_name, wt.type_name, cd.dispatch_id, cd.dispatch_status, cd.proof_photo
    FROM waste_reports r
    INNER JOIN collector_dispatch cd ON r.report_id = cd.report_id
    LEFT JOIN areas a ON r.area_id = a.area_id
    LEFT JOIN waste_types wt ON r.type_id = wt.type_id
    WHERE r.report_id = ?
      AND cd.collector_id = ?
      AND cd.dispatch_status != 'Reassigned'
    ORDER BY cd.dispatch_id DESC
    LIMIT 1
");
$st->execute([$reportId, $cid]);
$task = $st->fetch();

if (!$task) {
    require_once __DIR__ . '/../includes/header.php';
    echo '<div class="container dispatch-wrap"><div class="alert alert-danger">Task not found or you are not assigned to this report.</div><a href="dashboard.php" class="btn">Back to Tasks</a></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <div class="page-head">
        <h2>Task Details — Report #<?= e((string)$task['report_id']) ?></h2>
        <a href="dashboard.php" class="btn">Back to Tasks</a>
    </div>

    <div class="card">
        <p><strong>Area:</strong> <?= e((string)$task['area_name']) ?> | <strong>Waste Type:</strong> <?= e((string)$task['type_name']) ?></p>
        <p><strong>Location:</strong> <?= e((string)$task['location']) ?></p>
        <p><strong>Citizen Phone:</strong> <?= e((string)$task['mobile']) ?></p>
        <p><strong>Current Status:</strong> <?= e((string)$task['status']) ?></p>
        <p><strong>Reported At:</strong> <?= e((string)$task['created_at']) ?></p>

        <?php if (!empty($task['photo'])): ?>
            <p><strong>Citizen Waste Photo:</strong><br>
                <img src="../uploads/reports/<?= e((string)$task['photo']) ?>" alt="Citizen waste photo" style="max-width:320px; height:auto;">
            </p>
        <?php endif; ?>

        <?php if (!empty($task['proof_photo'])): ?>
            <p><strong>Uploaded Proof-of-Cleanup Photo:</strong><br>
                <img src="../uploads/proof/<?= e((string)$task['proof_photo']) ?>" alt="Proof of cleanup photo" style="max-width:320px; height:auto;">
            </p>
        <?php endif; ?>
    </div>

    <?php if (in_array((string)$task['status'], ['Assigned', 'In Progress'], true)): ?>
        <form method="POST" action="task_update.php" enctype="multipart/form-data" class="card-form">
            <?= csrf_field() ?>
            <input type="hidden" name="report_id" value="<?= (int)$task['report_id'] ?>">
            <input type="hidden" name="dispatch_id" value="<?= (int)$task['dispatch_id'] ?>">

            <label>Next Status</label>
            <select name="new_status" required>
                <?php if ((string)$task['status'] === 'Assigned'): ?>
                    <option value="In Progress">In Progress</option>
                <?php endif; ?>
                <option value="Completed">Completed (Proof Photo Required)</option>
            </select>

            <label>Progress / Completion Note</label>
            <input type="text" name="remark" placeholder="e.g., Waste picked up and area cleaned" required>

            <label>Proof-of-Cleanup Photo (JPG, PNG, WEBP — max 2 MB)</label>
            <input type="file" name="proof_photo" accept="image/jpeg,image/png,image/webp">

            <button type="submit" class="btn btn-primary">Update Task</button>
        </form>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
