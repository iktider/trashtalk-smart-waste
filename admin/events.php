<?php
/**
 * FILE    : admin/events.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin list of clean-up events.
 * TABLES  : cleanup_events, event_participants, trashtalk_main.areas
 * USES    : notification_helper.php, functions.php paginate()
 * STATUS  : DONE (Member 4)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/notification_helper.php';

$pdo = db_engage();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)post('event_id');
    $st = $pdo->prepare('SELECT title, event_date > NOW() AS upcoming FROM cleanup_events WHERE event_id = ?');
    $st->execute([$id]);
    $event = $st->fetch();
    if (!$event) {
        flash_set('error', 'That event does not exist.');
    } else {
        $st = $pdo->prepare('SELECT user_id FROM event_participants WHERE event_id = ?');
        $st->execute([$id]);
        $joined = $st->fetchAll(PDO::FETCH_COLUMN);
        $pdo->prepare('DELETE FROM cleanup_events WHERE event_id = ?')->execute([$id]);      // participants go with it (cascade)
        if ($event['upcoming']) {
            foreach ($joined as $userId) notify((int)$userId, ROLE_USER, 'The event "' . $event['title'] . '" was cancelled.');
        }
        flash_set('success', 'Event "' . $event['title'] . '" deleted.');
    }
    redirect('admin/events.php');
}

$p = paginate((int)$pdo->query('SELECT COUNT(*) FROM cleanup_events')->fetchColumn());
$events = $pdo->query(
    "SELECT ev.event_id, ev.title, ev.event_date, ev.max_volunteers, ev.event_date > NOW() AS upcoming, a.area_name,
            (SELECT COUNT(*) FROM event_participants ep WHERE ep.event_id = ev.event_id) AS joined,
            (SELECT COUNT(*) FROM event_participants ep WHERE ep.event_id = ev.event_id AND ep.attended = 1) AS attended
     FROM cleanup_events ev JOIN trashtalk_main.areas a ON a.area_id = ev.area_id
     ORDER BY upcoming DESC, CASE WHEN ev.event_date > NOW() THEN ev.event_date END, ev.event_date DESC
     LIMIT {$p['limit']} OFFSET {$p['offset']}"
)->fetchAll();

$pageTitle = 'Manage Events';
$extraCss  = ['engage.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Clean-up events</h1><p>A citizen who attends gets <?= (int)POINTS_PER_EVENT ?> points and the Event Volunteer badge.</p></div>
  <a class="btn" href="<?= e(url('admin/event_form.php')) ?>">Add event</a>
</div>

<div class="card table-wrap">
<?php if (!$events): ?>
  <div class="empty-state"><strong>No events yet</strong>Add one and citizens can join it.</div>
<?php else: ?>
  <table>
    <thead><tr><th>Event</th><th>Area</th><th>Date</th><th class="num-col">Joined</th><th class="num-col">Attended</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($events as $ev): ?>
      <tr>
        <td><strong><?= e($ev['title']) ?></strong></td>
        <td><?= e($ev['area_name']) ?></td>
        <td><?= e(fmt_date($ev['event_date'])) ?><small><?= $ev['upcoming'] ? 'Upcoming' : 'Finished' ?></small></td>
        <td class="num-col"><?= (int)$ev['joined'] ?> / <?= (int)$ev['max_volunteers'] ?></td>
        <td class="num-col"><?= (int)$ev['attended'] ?></td>
        <td><div class="row-actions">
          <a class="btn btn-sm" href="<?= e(url('admin/event_attendance.php?id=' . (int)$ev['event_id'])) ?>">Attendance</a>
          <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/event_form.php?id=' . (int)$ev['event_id'])) ?>">Edit</a>
          <form method="post" action="<?= e(url('admin/events.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="event_id" value="<?= (int)$ev['event_id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit" data-confirm="Delete the event <?= e($ev['title']) ?>? <?= (int)$ev['joined'] ?> citizen(s) joined it.">Delete</button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= pagination_links($p) ?>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
