<?php
/**
 * FILE    : admin/event_attendance.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page and POST action
 * PURPOSE : Record event attendance and award points once per participant.
 * TABLES  : trashtalk_engage.cleanup_events, event_participants, trashtalk_main.users, rewards
 * USES    : rewards_helper.php, notification_helper.php
 * TODO    :
 *   1. List registered citizens for the selected event.
 *   2. Allow attendance only after the event has started.
 *   3. On the first attendance confirmation, award POINTS_PER_EVENT and event badges.
 *   4. Prevent duplicate points and notify the citizen.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/rewards_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

$pdo = db_main();
$eventId = (int) get('event_id', post('event_id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $userId = (int) post('user_id');

    try {
        if ($eventId <= 0 || $userId <= 0) {
            throw new RuntimeException('Choose a valid event participant.');
        }

        $pdo->beginTransaction();

        $eventStatement = $pdo->prepare(
            'SELECT event_id, event_date
               FROM trashtalk_engage.cleanup_events
              WHERE event_id = ? FOR UPDATE'
        );
        $eventStatement->execute([$eventId]);
        $event = $eventStatement->fetch();

        if (!$event) {
            throw new RuntimeException('Event not found.');
        }
        if (strtotime($event['event_date']) > time()) {
            throw new RuntimeException('Attendance can only be confirmed after the event has started.');
        }

        $participantStatement = $pdo->prepare(
            'SELECT attended
               FROM trashtalk_engage.event_participants
              WHERE event_id = ? AND user_id = ? FOR UPDATE'
        );
        $participantStatement->execute([$eventId, $userId]);
        $attended = $participantStatement->fetchColumn();

        if ($attended === false) {
            throw new RuntimeException('Participant not found for this event.');
        }
        if ((int) $attended === 1) {
            throw new RuntimeException('Attendance has already been confirmed; points cannot be awarded twice.');
        }

        $pdo->prepare(
            'UPDATE trashtalk_engage.event_participants
                SET attended = 1
              WHERE event_id = ? AND user_id = ?'
        )->execute([$eventId, $userId]);

        if (!add_points($userId, POINTS_PER_EVENT, 'event', $eventId)) {
            throw new RuntimeException('Could not award event points.');
        }

        $pdo->commit();

        // These are follow-up actions. A notification or badge service problem
        // must not undo or misreport the already committed attendance and points.
        try {
            check_and_award_badges($userId, true);
        } catch (Throwable $exception) {
            error_log('TrashTalk event badge award failed: ' . $exception->getMessage());
        }
        try {
            notify(
                $userId,
                'user',
                'Your attendance was confirmed. You earned ' . POINTS_PER_EVENT . ' points.'
            );
        } catch (Throwable $exception) {
            error_log('TrashTalk event attendance notification failed: ' . $exception->getMessage());
        }

        flash_set('success', 'Attendance confirmed and points awarded.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set(
            'error',
            $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Could not record attendance. Please try again.'
        );
    }

    redirect('admin/event_attendance.php?event_id=' . $eventId);
}

$eventStatement = $pdo->prepare(
    'SELECT * FROM trashtalk_engage.cleanup_events WHERE event_id = ?'
);
$eventStatement->execute([$eventId]);
$event = $eventStatement->fetch();

if (!$event) {
    flash_set('error', 'Choose a valid event.');
    redirect('admin/events.php');
}

$peopleStatement = $pdo->prepare(
    'SELECT ep.user_id, ep.attended, ep.joined_at, u.name, u.email
       FROM trashtalk_engage.event_participants ep
       JOIN trashtalk_main.users u ON u.user_id = ep.user_id
      WHERE ep.event_id = ?
      ORDER BY u.name'
);
$peopleStatement->execute([$eventId]);
$people = $peopleStatement->fetchAll();
$attendanceOpen = strtotime($event['event_date']) <= time();

$pageTitle = 'Event Attendance';
$extraCss = ['engage.css'];
$extraJs = ['notifications.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Attendance: <?= e($event['title']) ?></h1>
<p><?= e(fmt_date($event['event_date'])) ?> · <?= e(count($people)) ?> registered</p>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Citizen</th><th>Email</th><th>Joined</th><th>Attendance</th><th>Action</th></tr>
    </thead>
    <tbody>
      <?php foreach ($people as $person): ?>
        <tr>
          <td><?= e($person['name']) ?></td>
          <td><?= e($person['email']) ?></td>
          <td><?= e(fmt_date($person['joined_at'])) ?></td>
          <td><?= (int) $person['attended'] === 1 ? 'Attended' : 'Not marked' ?></td>
          <td>
            <?php if ((int) $person['attended'] === 1): ?>
              <span class="status-pill">Points awarded</span>
            <?php elseif ($attendanceOpen): ?>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="event_id" value="<?= e($eventId) ?>">
                <input type="hidden" name="user_id" value="<?= e($person['user_id']) ?>">
                <button class="btn btn-small" type="submit">Mark attended (+<?= e(POINTS_PER_EVENT) ?> points)</button>
              </form>
            <?php else: ?>
              <span class="muted">Available after event starts</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$people): ?>
        <tr><td colspan="5">No registered participants.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<p><a href="<?= e(url('admin/events.php')) ?>">Back to events</a></p>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
