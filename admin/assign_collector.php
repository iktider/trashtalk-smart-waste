<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dispatch_helper.php';

require_login(ROLE_ADMIN);
$extraCss = ['dispatch.css'];
$pdo = db_main();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $reportId = (int)($_POST['report_id'] ?? 0);
    $mode = ($_POST['mode'] ?? 'manual') === 'auto' ? 'auto' : 'manual';
    $collectorId = (int)($_POST['collector_id'] ?? 0);

    if ($reportId <= 0) {
        flash_set('error', 'Invalid report selected.');
    } elseif ($mode === 'manual' && $collectorId <= 0) {
        flash_set('error', 'Please select a collector for manual assignment.');
    } else {
        $ok = dispatch_report(
            $reportId,
            $mode,
            $mode === 'manual' ? $collectorId : null,
            current_id()
        );
        flash_set(
            $ok ? 'success' : 'error',
            $ok
                ? "Report #{$reportId} dispatched successfully."
                : "No matching available collector found for Report #{$reportId}."
        );
    }
    header('Location: assign_collector.php');
    exit;
}

$reports = $pdo->query("
    SELECT r.report_id, r.location, r.status, r.created_at,
           a.area_name, wt.type_name, c.name AS collector_name
    FROM waste_reports r
    LEFT JOIN areas a ON r.area_id = a.area_id
    LEFT JOIN waste_types wt ON r.type_id = wt.type_id
    LEFT JOIN collectors c ON r.collector_id = c.collector_id
    WHERE r.status IN ('Pending', 'Assigned', 'In Progress')
    ORDER BY FIELD(r.status, 'Pending', 'Assigned', 'In Progress'), r.created_at DESC
")->fetchAll();

$collectors = $pdo->query("
    SELECT c.collector_id, c.name, c.availability, a.area_name
    FROM collectors c
    LEFT JOIN areas a ON c.area_id = a.area_id
    WHERE c.status = 'active'
    ORDER BY a.area_name ASC, c.name ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <h2>Assign / Reassign Collector</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Report</th>
                <th>Area &amp; Waste Type</th>
                <th>Location</th>
                <th>Status</th>
                <th>Current Collector</th>
                <th>Assign / Reassign</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($reports)): ?>
            <tr><td colspan="6">No open reports waiting for assignment.</td></tr>
        <?php else: ?>
            <?php foreach ($reports as $r): ?>
                <tr>
                    <td>#<?= e((string)$r['report_id']) ?></td>
                    <td><?= e((string)$r['area_name']) ?> — <strong><?= e((string)$r['type_name']) ?></strong></td>
                    <td><?= e((string)$r['location']) ?></td>
                    <td><?= e((string)$r['status']) ?></td>
                    <td><?= e((string)($r['collector_name'] ?? 'Unassigned')) ?></td>
                    <td>
                        <form method="POST" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="report_id" value="<?= (int)$r['report_id'] ?>">
                            <select name="collector_id">
                                <option value="">-- Select Collector --</option>
                                <?php foreach ($collectors as $c): ?>
                                    <option value="<?= (int)$c['collector_id'] ?>">
                                        <?= e((string)$c['name']) ?> (<?= e((string)$c['area_name']) ?> - <?= e((string)$c['availability']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="mode" value="manual" class="btn btn-sm btn-primary">Assign</button>
                            <button type="submit" name="mode" value="auto" class="btn btn-sm">Auto</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
