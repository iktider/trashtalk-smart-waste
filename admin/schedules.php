<?php
/**
 * FILE    : admin/schedules.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin manages pickup days and times.   ?edit=ID loads one schedule into the form.
 * TABLES  : trashtalk_engage.collection_schedules, trashtalk_main.areas, trashtalk_main.waste_types
 * STATUS  : DONE (Member 3)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pdo   = db_main();
$days  = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];     // same order as the ENUM
$areas = $pdo->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetchAll(PDO::FETCH_KEY_PAIR);
$types = $pdo->query('SELECT type_id, type_name FROM waste_types ORDER BY type_name')->fetchAll(PDO::FETCH_KEY_PAIR);

$editId = (int)get('edit');
$form   = ['area_id' => 0, 'waste_type_id' => 0, 'day_of_week' => '', 'pickup_time' => ''];
if ($editId > 0) {
    $st = $pdo->prepare('SELECT area_id, waste_type_id, day_of_week, pickup_time FROM trashtalk_engage.collection_schedules WHERE schedule_id = ?');
    $st->execute([$editId]);
    $row = $st->fetch();
    if (!$row) { flash_set('error', 'That schedule does not exist.'); redirect('admin/schedules.php'); }
    $form = $row;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (post('action') === 'delete') {
        $st = $pdo->prepare('DELETE FROM trashtalk_engage.collection_schedules WHERE schedule_id = ?');
        $st->execute([(int)post('schedule_id')]);
        flash_set($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Schedule deleted.' : 'That schedule does not exist.');
        redirect('admin/schedules.php');
    }
    $form = ['area_id' => (int)post('area_id'), 'waste_type_id' => (int)post('waste_type_id'), 'day_of_week' => post('day_of_week'), 'pickup_time' => post('pickup_time')];
    if (!isset($areas[$form['area_id']]))                                       $errors[] = 'Choose an area.';
    if (!isset($types[$form['waste_type_id']]))                                 $errors[] = 'Choose a waste type.';
    if (!in_array($form['day_of_week'], $days, true))                           $errors[] = 'Choose a day.';
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $form['pickup_time'])) $errors[] = 'Choose a pickup time.';
    if (!$errors) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM trashtalk_engage.collection_schedules
                             WHERE area_id = ? AND waste_type_id = ? AND day_of_week = ? AND pickup_time = ? AND schedule_id <> ?');
        $st->execute([$form['area_id'], $form['waste_type_id'], $form['day_of_week'], $form['pickup_time'], $editId]);
        if ((int)$st->fetchColumn() > 0) $errors[] = 'This pickup is already in the schedule.';
    }
    if (!$errors) {
        $values = [$form['area_id'], $form['waste_type_id'], $form['day_of_week'], $form['pickup_time']];
        if ($editId > 0) {
            $values[] = $editId;
            $pdo->prepare('UPDATE trashtalk_engage.collection_schedules SET area_id = ?, waste_type_id = ?, day_of_week = ?, pickup_time = ? WHERE schedule_id = ?')->execute($values);
        } else {
            $pdo->prepare('INSERT INTO trashtalk_engage.collection_schedules (area_id, waste_type_id, day_of_week, pickup_time) VALUES (?, ?, ?, ?)')->execute($values);
        }
        flash_set('success', 'Pickup for ' . $areas[$form['area_id']] . ' saved.');
        redirect('admin/schedules.php');
    }
}

$schedules = $pdo->query(
    'SELECT s.schedule_id, s.day_of_week, s.pickup_time, a.area_name, t.type_name
     FROM trashtalk_engage.collection_schedules s
     JOIN trashtalk_main.areas a ON a.area_id = s.area_id
     JOIN trashtalk_main.waste_types t ON t.type_id = s.waste_type_id
     ORDER BY a.area_name, s.day_of_week, s.pickup_time'
)->fetchAll();

$pageTitle = 'Collection Schedules';
$extraCss  = ['dispatch.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Collection schedules</h1><p>The regular pickups that citizens see for their area.</p></div>
</div>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="card" action="<?= e(url('admin/schedules.php' . ($editId > 0 ? '?edit=' . $editId : ''))) ?>">
  <h2><?= $editId > 0 ? 'Edit pickup' : 'Add a pickup' ?></h2>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <div class="form-inline">
    <div><label for="area_id">Area</label>
      <select id="area_id" name="area_id" required><option value="">Choose</option>
        <?php foreach ($areas as $aid => $aname): ?><option value="<?= (int)$aid ?>"<?= (int)$form['area_id'] === (int)$aid ? ' selected' : '' ?>><?= e($aname) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="waste_type_id">Waste type</label>
      <select id="waste_type_id" name="waste_type_id" required><option value="">Choose</option>
        <?php foreach ($types as $tid => $tname): ?><option value="<?= (int)$tid ?>"<?= (int)$form['waste_type_id'] === (int)$tid ? ' selected' : '' ?>><?= e($tname) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="day_of_week">Day</label>
      <select id="day_of_week" name="day_of_week" required><option value="">Choose</option>
        <?php foreach ($days as $day): ?><option value="<?= e($day) ?>"<?= $form['day_of_week'] === $day ? ' selected' : '' ?>><?= e($day) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="pickup_time">Time</label><input id="pickup_time" name="pickup_time" type="time" required value="<?= e(substr($form['pickup_time'], 0, 5)) ?>"></div>
    <button class="btn" type="submit"><?= $editId > 0 ? 'Save changes' : 'Add pickup' ?></button>
    <?php if ($editId > 0): ?><a class="btn btn-secondary" href="<?= e(url('admin/schedules.php')) ?>">Cancel</a><?php endif; ?>
  </div>
</form>

<div class="card table-wrap">
<?php if (!$schedules): ?>
  <div class="empty-state"><strong>No pickups yet</strong>Add the first one with the form above.</div>
<?php else: ?>
  <table>
    <thead><tr><th>Area</th><th>Waste type</th><th>Day</th><th>Time</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($schedules as $s): ?>
      <tr>
        <td><strong><?= e($s['area_name']) ?></strong></td>
        <td><?= waste_mark($s['type_name']) ?></td>
        <td><?= e($s['day_of_week']) ?></td>
        <td><?= e(fmt_date($s['pickup_time'], 'h:i A')) ?></td>
        <td><div class="row-actions">
          <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/schedules.php?edit=' . (int)$s['schedule_id'])) ?>">Edit</a>
          <form method="post" action="<?= e(url('admin/schedules.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="schedule_id" value="<?= (int)$s['schedule_id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit" data-confirm="Delete the <?= e($s['day_of_week']) ?> <?= e($s['type_name']) ?> pickup in <?= e($s['area_name']) ?>?">Delete</button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
