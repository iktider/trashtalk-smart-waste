<?php
/**
 * FILE    : admin/event_attendance.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Mark who attended an event.   ?id=event_id
 * TABLES  : event_participants, cleanup_events, trashtalk_main.users
 * USES    : rewards_helper.php, notification_helper.php
 * STATUS  : DONE (Member 4)
 *
 * The first time a citizen is marked they get POINTS_PER_EVENT points and the 'Event Volunteer' badge.
 * A saved attendance cannot be unticked, so nobody can get the points twice.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/rewards_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

$pdo = db_main();
$id  = (int)get('id');
$st  = $pdo->prepare('SELECT ev.title, ev.event_date, a.area_name
                      FROM trashtalk_engage.cleanup_events ev JOIN areas a ON a.area_id = ev.area_id WHERE ev.event_id = ?');
$st->execute([$id]);
$event = $st->fetch();
if (!$event) { flash_set('error', 'That event does not exist.'); redirect('admin/events.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $marked = 0;
    try {
        foreach (array_unique(array_map('intval', (array)($_POST['attended'] ?? []))) as $userId) {
            $pdo->beginTransaction();
            $st = $pdo->prepare('UPDATE trashtalk_engage.event_participants SET attended = 1 WHERE event_id = ? AND user_id = ? AND attended = 0');
            $st->execute([$id, $userId]);
            $first = $st->rowCount() === 1;                        // true only the first time
            if ($first) add_points($userId, POINTS_PER_EVENT, 'event', $id);
            $pdo->commit();
            if ($first) {
                $marked++;
                notify($userId, ROLE_USER, 'Thank you for attending "' . $event['title'] . '". You earned ' . POINTS_PER_EVENT . ' points.');
                check_and_award_badges($userId);
            }
        }
        flash_set($marked ? 'success' : 'info', $marked ? "$marked citizen(s) marked as attended, " . POINTS_PER_EVENT . ' points each.' : 'Nothing new to save.');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Attendance: ' . $ex->getMessage());
        flash_set('error', 'Could not save everybody. Please check the list and try again.');
    }
    redirect('admin/event_attendance.php?id=' . $id);
}

$st = $pdo->prepare('SELECT u.user_id, u.name, u.email, ep.attended, ep.joined_at
                     FROM trashtalk_engage.event_participants ep JOIN trashtalk_main.users u ON u.user_id = ep.user_id
                     WHERE ep.event_id = ? ORDER BY u.name');
$st->execute([$id]);
$people = $st->fetchAll();
$open   = count(array_filter($people, fn($x) => !$x['attended']));

$pageTitle = 'Event Attendance';
$extraCss  = ['engage.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Attendance: <?= e($event['title']) ?></h1><p><?= e($event['area_name']) ?>, <?= e(fmt_date($event['event_date'])) ?></p></div>
  <a class="btn btn-secondary" href="<?= e(url('admin/events.php')) ?>">Back to events</a>
</div>
<?php if ($open && strtotime($event['event_date']) > time()): ?>
  <div class="alert alert-info">This event has not started yet. Points are given as soon as you save.</div>
<?php endif; ?>

<?php if (!$people): ?>
  <div class="card empty-state"><strong>Nobody joined yet</strong>Citizens who join the event appear here.</div>
<?php else: ?>
<form method="post" action="<?= e(url('admin/event_attendance.php?id=' . $id)) ?>">
  <?= csrf_field() ?>
  <div class="card table-wrap">
    <table>
      <thead><tr><th class="tick">Attended</th><th>Citizen</th><th>Joined on</th><th>Points</th></tr></thead>
      <tbody>
      <?php foreach ($people as $x): ?>
        <tr>
          <td class="tick"><input type="checkbox" id="u<?= (int)$x['user_id'] ?>" name="attended[]" value="<?= (int)$x['user_id'] ?>"<?= $x['attended'] ? ' checked disabled' : '' ?>></td>
          <td><label class="plain" for="u<?= (int)$x['user_id'] ?>"><strong><?= e($x['name']) ?></strong></label><small><?= e($x['email']) ?></small></td>
          <td><?= e(fmt_date($x['joined_at'])) ?></td>
          <td><?= $x['attended'] ? '+' . (int)POINTS_PER_EVENT . ' given' : '-' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($open): ?><button class="btn" type="submit">Save attendance</button><?php endif; ?>
</form>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
