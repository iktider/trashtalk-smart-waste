<?php
/**
 * FILE    : citizen/schedule.php
 * OWNER   : Member 3
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Citizen views the pickup schedule of an area.   ?area_id=ID
 * TABLES  : trashtalk_engage.collection_schedules, trashtalk_main.areas, trashtalk_main.waste_types
 * STATUS  : DONE (Member 3)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);

$pdo    = db_main();
$days   = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$areas  = $pdo->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetchAll(PDO::FETCH_KEY_PAIR);
$areaId = (int)get('area_id');
if (!isset($areas[$areaId])) $areaId = 0;

$week  = array_fill_keys($days, []);
$total = 0;
if ($areaId > 0) {
    $st = $pdo->prepare('SELECT s.day_of_week, s.pickup_time, t.type_name
                         FROM trashtalk_engage.collection_schedules s
                         JOIN trashtalk_main.waste_types t ON t.type_id = s.waste_type_id
                         WHERE s.area_id = ? ORDER BY s.day_of_week, s.pickup_time');
    $st->execute([$areaId]);
    foreach ($st->fetchAll() as $row) { $week[$row['day_of_week']][] = $row; $total++; }
}
$today = date('l');

$pageTitle = 'Collection Schedule';
$extraCss  = ['dispatch.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Collection schedule</h1><p>Choose your area to see which waste is picked up on which day.</p></div>
</div>

<form method="get" action="<?= e(url('citizen/schedule.php')) ?>" class="filter-bar schedule-pick">
  <div><label for="area_id">Area</label>
    <select id="area_id" name="area_id"><option value="">Choose an area</option>
      <?php foreach ($areas as $aid => $aname): ?><option value="<?= (int)$aid ?>"<?= $areaId === (int)$aid ? ' selected' : '' ?>><?= e($aname) ?></option><?php endforeach; ?>
    </select></div>
  <button class="btn" type="submit">Show schedule</button>
</form>

<?php if ($areaId === 0): ?>
  <div class="card empty-state"><strong>No area chosen</strong>The weekly pickups appear here.</div>
<?php elseif ($total === 0): ?>
  <div class="card empty-state"><strong>No pickups in <?= e($areas[$areaId]) ?> yet</strong>You can still report waste at any time.</div>
<?php else: ?>
  <div class="week" role="group" aria-label="Pickups in <?= e($areas[$areaId]) ?>">
    <?php foreach ($week as $day => $pickups): ?>
      <section class="day<?= $day === $today ? ' today' : '' ?><?= $pickups ? '' : ' none' ?>">
        <h2><?= e($day) ?><?= $day === $today ? ' <small>Today</small>' : '' ?></h2>
        <?php foreach ($pickups as $pickup): ?>
          <div class="pickup"><?= waste_mark($pickup['type_name']) ?><time><?= e(fmt_date($pickup['pickup_time'], 'h:i A')) ?></time></div>
        <?php endforeach; ?>
        <?php if (!$pickups): ?><p class="muted">No pickup</p><?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
