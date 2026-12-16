<?php
/**
 * FILE    : admin/events.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page and POST action
 * PURPOSE : List, create, edit and remove upcoming community clean-up events.
 * TABLES  : trashtalk_engage.cleanup_events, event_participants, trashtalk_main.areas
 * USES    : auth.php, database.php, functions.php
 * TODO    :
 *   1. List events with area and registration count.
 *   2. Link to event creation, editing and attendance management.
 *   3. Allow deletion only for future events.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pdo = db_engage();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $eventId = (int) post('event_id');

    try {
        if (post('action') !== 'delete' || $eventId <= 0) {
            throw new RuntimeException('Choose a valid event to delete.');
        }

        $pdo->beginTransaction();
        $eventStatement = $pdo->prepare(
            'SELECT event_date FROM cleanup_events WHERE event_id = ? FOR UPDATE'
        );
        $eventStatement->execute([$eventId]);
        $eventDate = $eventStatement->fetchColumn();

        if (!$eventDate) {
            throw new RuntimeException('Event not found.');
        }
        if (strtotime($eventDate) <= time()) {
            throw new RuntimeException('Past events cannot be deleted.');
        }

        $pdo->prepare('DELETE FROM cleanup_events WHERE event_id = ?')->execute([$eventId]);
        $pdo->commit();
        flash_set('success', 'Event deleted. Its registrations were also removed.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set(
            'error',
            $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Could not delete the event. Please try again.'
        );
    }

    redirect('admin/events.php');
}

$events = $pdo->query(
    'SELECT ev.*, a.area_name,
            (SELECT COUNT(*) FROM event_participants ep WHERE ep.event_id = ev.event_id) AS joined
       FROM cleanup_events ev
       JOIN trashtalk_main.areas a ON a.area_id = ev.area_id
      ORDER BY ev.event_date DESC, ev.event_id DESC'
)->fetchAll();

$pageTitle = 'Manage Events';
$extraCss = ['engage.css'];
$extraJs = ['notifications.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
  <h1>Community events</h1>
  <a class="btn" href="<?= e(url('admin/event_form.php')) ?>">Create event</a>
</div>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Event</th><th>Area</th><th>Date</th><th>Volunteers</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($events as $event): ?>
        <tr>
          <td><?= e($event['title']) ?></td>
          <td><?= e($event['area_name']) ?></td>
          <td><?= e(fmt_date($event['event_date'])) ?></td>
          <td><?= e($event['joined']) ?> / <?= e($event['max_volunteers']) ?></td>
          <td>
            <a href="<?= e(url('admin/event_form.php?id=' . $event['event_id'])) ?>">Edit</a>
            · <a href="<?= e(url('admin/event_attendance.php?event_id=' . $event['event_id'])) ?>">Attendance</a>
            <?php if (strtotime($event['event_date']) > time()): ?>
              <form class="inline-form" method="post" onsubmit="return confirm('Delete this event and its registrations?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="event_id" value="<?= e($event['event_id']) ?>">
                <button class="link-danger" type="submit">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$events): ?>
        <tr><td colspan="5">No events created yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
