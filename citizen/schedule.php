<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_USER);
$extraCss = ['dispatch.css'];
$pdo = db_main();

$tblCheck = $pdo->query("SHOW TABLES LIKE 'collection_schedules'")->fetchColumn();
$schedTable = $tblCheck ? 'collection_schedules' : 'schedules';

// Find logged-in citizen's default area_id
$uSt = $pdo->prepare("SELECT area_id FROM users WHERE user_id = ? LIMIT 1");
$uSt->execute([(int)current_id()]);
$userAreaId = (int)$uSt->fetchColumn();

$selectedArea = isset($_GET['area_id']) ? (int)$_GET['area_id'] : $userAreaId;

$areas = $pdo->query("SELECT area_id, area_name FROM areas ORDER BY area_name ASC")->fetchAll();

$sql = "
    SELECT s.schedule_id, s.day_of_week, s.start_time, s.end_time,
           a.area_name, wt.type_name, c.name AS collector_name
    FROM {$schedTable} s
    LEFT JOIN areas a ON s.area_id = a.area_id
    LEFT JOIN waste_types wt ON s.type_id = wt.type_id
    LEFT JOIN collectors c ON s.collector_id = c.collector_id
    WHERE s.status = 'active'
";
$params = [];
if ($selectedArea > 0) {
    $sql .= " AND s.area_id = ?";
    $params[] = $selectedArea;
}
$sql .= " ORDER BY FIELD(s.day_of_week, 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), s.start_time ASC";

$st = $pdo->prepare($sql);
$st->execute($params);
$schedules = $st->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <div class="page-head">
        <h2>Waste Collection Schedule</h2>
    </div>

    <form method="GET" class="inline-form" style="margin-bottom: 16px;">
        <label for="area_id"><strong>Filter by Area:</strong></label>
        <select name="area_id" id="area_id" onchange="this.form.submit()">
            <option value="0" <?= $selectedArea === 0 ? 'selected' : '' ?>>All Areas</option>
            <?php foreach ($areas as $a): ?>
                <option value="<?= (int)$a['area_id'] ?>" <?= $selectedArea === (int)$a['area_id'] ? 'selected' : '' ?>>
                    <?= e((string)$a['area_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn btn-sm">Filter</button></noscript>
    </form>

    <table class="data-table">
        <thead>
            <tr>
                <th>Day</th>
                <th>Collection Time</th>
                <th>Area</th>
                <th>Waste Type</th>
                <th>Assigned Collector</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($schedules)): ?>
            <tr><td colspan="5">No active collection schedules available for this area.</td></tr>
        <?php else: ?>
            <?php foreach ($schedules as $s): ?>
                <tr>
                    <td><strong><?= e((string)$s['day_of_week']) ?></strong></td>
                    <td><?= e(date('h:i A', strtotime((string)$s['start_time']))) ?> – <?= e(date('h:i A', strtotime((string)$s['end_time']))) ?></td>
                    <td><?= e((string)$s['area_name']) ?></td>
                    <td><?= e((string)$s['type_name']) ?></td>
                    <td><?= e((string)($s['collector_name'] ?? 'Area Team')) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
