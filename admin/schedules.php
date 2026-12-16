<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_ADMIN);
$extraCss = ['dispatch.css'];
$pdo = db_main();

// Detect table name safely (collection_schedules or schedules)
$tblCheck = $pdo->query("SHOW TABLES LIKE 'collection_schedules'")->fetchColumn();
$schedTable = $tblCheck ? 'collection_schedules' : 'schedules';

$daysOfWeek = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        $sid = (int)($_POST['schedule_id'] ?? 0);
        if ($sid > 0) {
            $pdo->prepare("DELETE FROM {$schedTable} WHERE schedule_id = ?")->execute([$sid]);
            flash_set('success', 'Schedule deleted.');
        }
        header('Location: schedules.php');
        exit;
    }

    if ($action === 'toggle') {
        $sid = (int)($_POST['schedule_id'] ?? 0);
        if ($sid > 0) {
            $pdo->prepare("
                UPDATE {$schedTable}
                SET status = IF(status = 'active', 'inactive', 'active')
                WHERE schedule_id = ?
            ")->execute([$sid]);
            flash_set('success', 'Schedule status updated.');
        }
        header('Location: schedules.php');
        exit;
    }

    $areaId = (int)($_POST['area_id'] ?? 0);
    $typeId = (int)($_POST['type_id'] ?? 0);
    $collectorId = (int)($_POST['collector_id'] ?? 0);
    $dayOfWeek = $_POST['day_of_week'] ?? '';
    $startTime = trim($_POST['start_time'] ?? '');
    $endTime = trim($_POST['end_time'] ?? '');

    if ($areaId <= 0 || $typeId <= 0 || !in_array($dayOfWeek, $daysOfWeek, true) || $startTime === '' || $endTime === '') {
        $errors[] = "Area, waste type, day of week, start time, and end time are required.";
    } elseif ($startTime >= $endTime) {
        $errors[] = "End time must be later than start time.";
    }

    if (empty($errors)) {
        $colVal = $collectorId > 0 ? $collectorId : null;
        $st = $pdo->prepare("
            INSERT INTO {$schedTable} (area_id, type_id, collector_id, day_of_week, start_time, end_time, status)
            VALUES (?, ?, ?, ?, ?, ?, 'active')
        ");
        $st->execute([$areaId, $typeId, $colVal, $dayOfWeek, $startTime, $endTime]);
        flash_set('success', 'Collection schedule added.');
        header('Location: schedules.php');
        exit;
    }
}

$areas = $pdo->query("SELECT area_id, area_name FROM areas ORDER BY area_name ASC")->fetchAll();
$types = $pdo->query("SELECT type_id, type_name FROM waste_types ORDER BY type_name ASC")->fetchAll();
$collectors = $pdo->query("
    SELECT c.collector_id, c.name, a.area_name
    FROM collectors c
    LEFT JOIN areas a ON c.area_id = a.area_id
    WHERE c.status = 'active'
    ORDER BY c.name ASC
")->fetchAll();

$schedules = $pdo->query("
    SELECT s.schedule_id, s.day_of_week, s.start_time, s.end_time, s.status,
           a.area_name, wt.type_name, c.name AS collector_name
    FROM {$schedTable} s
    LEFT JOIN areas a ON s.area_id = a.area_id
    LEFT JOIN waste_types wt ON s.type_id = wt.type_id
    LEFT JOIN collectors c ON s.collector_id = c.collector_id
    ORDER BY FIELD(s.day_of_week, 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'),
             s.start_time ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <h2>Waste Collection Schedules</h2>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e((string)$err) ?></div>
    <?php endforeach; ?>

    <form method="POST" class="card-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">

        <label>Area</label>
        <select name="area_id" required>
            <option value="">-- Select Area --</option>
            <?php foreach ($areas as $a): ?>
                <option value="<?= (int)$a['area_id'] ?>"><?= e((string)$a['area_name']) ?></option>
            <?php endforeach; ?>
        </select>

        <label>Waste Type</label>
        <select name="type_id" required>
            <option value="">-- Select Waste Type --</option>
            <?php foreach ($types as $t): ?>
                <option value="<?= (int)$t['type_id'] ?>"><?= e((string)$t['type_name']) ?></option>
            <?php endforeach; ?>
        </select>

        <label>Day of Week</label>
        <select name="day_of_week" required>
            <?php foreach ($daysOfWeek as $d): ?>
                <option value="<?= e($d) ?>"><?= e($d) ?></option>
            <?php endforeach; ?>
        </select>

        <label>Start Time</label>
        <input type="time" name="start_time" required>

        <label>End Time</label>
        <input type="time" name="end_time" required>

        <label>Assigned Collector (Optional)</label>
        <select name="collector_id">
            <option value="">-- Any Available Collector --</option>
            <?php foreach ($collectors as $c): ?>
                <option value="<?= (int)$c['collector_id'] ?>">
                    <?= e((string)$c['name']) ?> (<?= e((string)($c['area_name'] ?? '')) ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primary">Add Schedule</button>
    </form>

    <table class="data-table">
        <thead>
            <tr>
                <th>Day</th>
                <th>Time Window</th>
                <th>Area</th>
                <th>Waste Type</th>
                <th>Collector</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($schedules)): ?>
            <tr><td colspan="7">No collection schedules found.</td></tr>
        <?php else: ?>
            <?php foreach ($schedules as $s): ?>
                <tr>
                    <td><?= e((string)$s['day_of_week']) ?></td>
                    <td><?= e(date('h:i A', strtotime((string)$s['start_time']))) ?> – <?= e(date('h:i A', strtotime((string)$s['end_time']))) ?></td>
                    <td><?= e((string)$s['area_name']) ?></td>
                    <td><?= e((string)$s['type_name']) ?></td>
                    <td><?= e((string)($s['collector_name'] ?? 'Any Available')) ?></td>
                    <td>
                        <span class="badge <?= ($s['status'] ?? 'active') === 'active' ? 'badge-success' : 'badge-muted' ?>">
                            <?= e(ucfirst((string)($s['status'] ?? 'active'))) ?>
                        </span>
                    </td>
                    <td class="action-cell">
                        <form method="POST" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="schedule_id" value="<?= (int)$s['schedule_id'] ?>">
                            <button type="submit" class="btn btn-sm">Toggle</button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this schedule?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="schedule_id" value="<?= (int)$s['schedule_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-warning">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
