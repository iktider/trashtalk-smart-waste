<?php
// OWNER: Member 3
// PURPOSE: Admin defines pickup days and times per area and waste type (add, edit, delete).
// TABLES: trashtalk_engage.collection_schedules (area_id, waste_type_id, day_of_week, pickup_time),
//         trashtalk_main.areas, trashtalk_main.waste_types
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_ADMIN);
$extraCss  = ['dispatch.css'];
$pageTitle = 'Collection Schedules';
$pdo  = db_main();
$self = 'admin/schedules.php';
$days = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

/* ------------------------------------------------------------ POST: save or delete */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = trim((string)post('action'));
    $sid    = (int)post('schedule_id');
    $back   = $self;
    try {
        if ($action === 'delete') {
            if ($sid <= 0) throw new RuntimeException('Schedule not found.');
            $pdo->prepare('DELETE FROM trashtalk_engage.collection_schedules WHERE schedule_id = ?')->execute([$sid]);
            flash_set('success', 'Schedule deleted.');
        } elseif ($action === 'save') {
            $areaId = (int)post('area_id');
            $typeId = (int)post('type_id');
            $day    = trim((string)post('day_of_week'));
            $time   = trim((string)post('pickup_time'));
            if ($sid > 0) $back = $self . '?edit=' . $sid;     // on an error, return to the edit form

            if (!in_array($day, $days, true)) throw new RuntimeException('Choose a valid day.');
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time)) throw new RuntimeException('Enter a valid pickup time.');
            $time = substr($time, 0, 5) . ':00';

            $c = $pdo->prepare('SELECT COUNT(*) FROM areas WHERE area_id = ?');
            $c->execute([$areaId]);
            if (!(int)$c->fetchColumn()) throw new RuntimeException('Choose a valid area.');
            $c = $pdo->prepare('SELECT COUNT(*) FROM waste_types WHERE type_id = ?');
            $c->execute([$typeId]);
            if (!(int)$c->fetchColumn()) throw new RuntimeException('Choose a valid waste type.');

            $d = $pdo->prepare('SELECT COUNT(*) FROM trashtalk_engage.collection_schedules
                                 WHERE area_id = ? AND waste_type_id = ? AND day_of_week = ? AND pickup_time = ? AND schedule_id <> ?');
            $d->execute([$areaId, $typeId, $day, $time, $sid]);
            if ((int)$d->fetchColumn()) throw new RuntimeException('This schedule already exists.');

            if ($sid > 0) {
                $pdo->prepare('UPDATE trashtalk_engage.collection_schedules
                                  SET area_id = ?, waste_type_id = ?, day_of_week = ?, pickup_time = ?
                                WHERE schedule_id = ?')->execute([$areaId, $typeId, $day, $time, $sid]);
                flash_set('success', 'Schedule updated.');
                $back = $self;
            } else {
                $pdo->prepare('INSERT INTO trashtalk_engage.collection_schedules (area_id, waste_type_id, day_of_week, pickup_time)
                               VALUES (?, ?, ?, ?)')->execute([$areaId, $typeId, $day, $time]);
                flash_set('success', 'Schedule added.');
            }
        } else {
            throw new RuntimeException('Unknown action.');
        }
    } catch (RuntimeException $ex) {
        flash_set('error', $ex->getMessage());
    } catch (Throwable $ex) {
        error_log('Schedules: ' . $ex->getMessage());
        flash_set('error', 'Action failed.');
    }
    redirect($back);
}

/* ------------------------------------------------------------ page data */
$areas = $pdo->query('SELECT area_id, area_name FROM areas ORDER BY area_name ASC')->fetchAll();
$types = $pdo->query('SELECT type_id, type_name FROM waste_types ORDER BY type_name ASC')->fetchAll();

$edit = null;
$editId = (int)get('edit');
if ($editId > 0) {
    $st = $pdo->prepare('SELECT schedule_id, area_id, waste_type_id, day_of_week, pickup_time
                           FROM trashtalk_engage.collection_schedules WHERE schedule_id = ?');
    $st->execute([$editId]);
    $edit = $st->fetch() ?: null;
}

$rows = $pdo->query("SELECT s.schedule_id, s.day_of_week, s.pickup_time, a.area_name, wt.type_name
                       FROM trashtalk_engage.collection_schedules s
                       JOIN areas a        ON a.area_id  = s.area_id
                       JOIN waste_types wt ON wt.type_id = s.waste_type_id
                      ORDER BY a.area_name ASC,
                               FIELD(s.day_of_week, 'Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'),
                               s.pickup_time ASC")->fetchAll();

$fId   = $edit ? (int)$edit['schedule_id'] : 0;
$fArea = $edit ? (int)$edit['area_id'] : 0;
$fType = $edit ? (int)$edit['waste_type_id'] : 0;
$fDay  = $edit ? (string)$edit['day_of_week'] : '';
$fTime = $edit ? substr((string)$edit['pickup_time'], 0, 5) : '';

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <div class="page-head">
        <h2>Collection Schedules</h2>
    </div>

    <form method="post" class="card" style="margin-bottom: 20px;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="schedule_id" value="<?= (int)$fId ?>">
        <h3><?= $edit ? 'Edit schedule #' . (int)$fId : 'Add a schedule' ?></h3>

        <label>Area
            <select name="area_id" required>
                <option value="">Choose an area</option>
                <?php foreach ($areas as $a): ?>
                    <option value="<?= (int)$a['area_id'] ?>" <?= $fArea === (int)$a['area_id'] ? 'selected' : '' ?>><?= e((string)$a['area_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Waste type
            <select name="type_id" required>
                <option value="">Choose a waste type</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= (int)$t['type_id'] ?>" <?= $fType === (int)$t['type_id'] ? 'selected' : '' ?>><?= e((string)$t['type_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Day
            <select name="day_of_week" required>
                <option value="">Choose a day</option>
                <?php foreach ($days as $d): ?>
                    <option value="<?= e($d) ?>" <?= $fDay === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Pickup time
            <input type="time" name="pickup_time" value="<?= e($fTime) ?>" required>
        </label>

        <button type="submit" class="btn"><?= $edit ? 'Save changes' : 'Add schedule' ?></button>
        <?php if ($edit): ?>
            <a class="btn btn-secondary" href="<?= e(url($self)) ?>">Cancel</a>
        <?php endif; ?>
    </form>

    <table class="data-table">
        <thead>
            <tr><th>Area</th><th>Waste Type</th><th>Day</th><th>Pickup Time</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="5">No schedules yet.</td></tr>
        <?php else: ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e((string)$r['area_name']) ?></td>
                    <td><?= e((string)$r['type_name']) ?></td>
                    <td><?= e((string)$r['day_of_week']) ?></td>
                    <td><?= e(date('h:i A', strtotime((string)$r['pickup_time']))) ?></td>
                    <td>
                        <a class="btn btn-sm" href="<?= e(url($self . '?edit=' . (int)$r['schedule_id'])) ?>">Edit</a>
                        <form method="post" style="display:inline" onsubmit="return confirm('Delete this schedule?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="schedule_id" value="<?= (int)$r['schedule_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-secondary">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
