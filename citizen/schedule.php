<?php
// OWNER: Member 3
// PURPOSE: A citizen picks an area and sees its pickup schedule (day, time, waste type).
// TABLES: trashtalk_engage.collection_schedules (area_id, waste_type_id, day_of_week, pickup_time),
//         trashtalk_main.areas, trashtalk_main.waste_types
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_USER);
$extraCss  = ['dispatch.css'];
$pageTitle = 'Collection Schedule';
$pdo = db_main();

// Citizens have no saved area, so the area always comes from the dropdown (0 = all areas).
$selectedArea = (int)get('area_id');

$areas = $pdo->query('SELECT area_id, area_name FROM areas ORDER BY area_name ASC')->fetchAll();

$sql = 'SELECT s.schedule_id, s.day_of_week, s.pickup_time, a.area_name, wt.type_name
          FROM trashtalk_engage.collection_schedules s
          JOIN areas a        ON a.area_id  = s.area_id
          JOIN waste_types wt ON wt.type_id = s.waste_type_id';
$params = [];
if ($selectedArea > 0) {
    $sql .= ' WHERE s.area_id = ?';
    $params[] = $selectedArea;
}
$sql .= " ORDER BY FIELD(s.day_of_week, 'Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'),
                   s.pickup_time ASC, a.area_name ASC";

$st = $pdo->prepare($sql);
$st->execute($params);
$schedules = $st->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <div class="page-head">
        <h2>Waste Collection Schedule</h2>
    </div>

    <form method="get" class="inline-form" style="margin-bottom: 16px;">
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
                <th>Pickup Time</th>
                <th>Area</th>
                <th>Waste Type</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($schedules)): ?>
            <tr><td colspan="4">No collection schedules available for this area yet.</td></tr>
        <?php else: ?>
            <?php foreach ($schedules as $s): ?>
                <tr>
                    <td><strong><?= e((string)$s['day_of_week']) ?></strong></td>
                    <td><?= e(date('h:i A', strtotime((string)$s['pickup_time']))) ?></td>
                    <td><?= e((string)$s['area_name']) ?></td>
                    <td><?= e((string)$s['type_name']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
