<?php
/**
 * FILE    : citizen/events.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Browse upcoming clean-up events, join them and view registrations.
 * TABLES  : trashtalk_engage.cleanup_events, event_participants, trashtalk_main.areas
 * USES    : auth.php, database.php, functions.php
 * TODO    :
 *   1. List upcoming events with area, date and volunteer capacity.
 *   2. Provide Join and Cancel forms for the current citizen.
 *   3. Show the citizen's registered events and attendance status.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);

$engage = db_engage();
$userId = current_id();

$eventsStatement = $engage->prepare(
    'SELECT ev.*, a.area_name,
            (SELECT COUNT(*) FROM event_participants ep WHERE ep.event_id = ev.event_id) AS joined,
            (SELECT COUNT(*) FROM event_participants mine
              WHERE mine.event_id = ev.event_id AND mine.user_id = ?) AS joined_by_me
       FROM cleanup_events ev
       JOIN trashtalk_main.areas a ON a.area_id = ev.area_id
      WHERE ev.event_date >= ?
      ORDER BY ev.event_date, ev.event_id'
);
$eventsStatement->execute([$userId, date('Y-m-d H:i:s')]);
$events = $eventsStatement->fetchAll();

$mineStatement = $engage->prepare(
    'SELECT ev.*, a.area_name, ep.attended
       FROM event_participants ep
       JOIN cleanup_events ev ON ev.event_id = ep.event_id
       JOIN trashtalk_main.areas a ON a.area_id = ev.area_id
      WHERE ep.user_id = ?
      ORDER BY ev.event_date DESC, ev.event_id DESC'
);
$mineStatement->execute([$userId]);
$myEvents = $mineStatement->fetchAll();

$pageTitle = 'Clean-up Events';
$extraCss = ['engage.css'];
$extraJs = ['notifications.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Community clean-up events</h1>
<p>Join a local clean-up. You will earn <?= e(POINTS_PER_EVENT) ?> points when an administrator confirms your attendance.</p>

<div class="engage-grid">
  <?php foreach ($events as $event): ?>
    <article class="engage-card">
      <h3><?= e($event['title']) ?></h3>
      <p><?= e($event['description'] ?? '') ?></p>
      <p><strong>Area:</strong> <?= e($event['area_name']) ?></p>
      <p><strong>Date:</strong> <?= e(fmt_date($event['event_date'])) ?></p>
      <p><strong>Volunteers:</strong> <?= e($event['joined']) ?> / <?= e($event['max_volunteers']) ?></p>

      <?php if ((int) $event['joined_by_me'] > 0): ?>
        <span class="status-pill">Joined</span>
        <form method="post" action="<?= e(url('citizen/event_action.php')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="event_id" value="<?= e($event['event_id']) ?>">
          <input type="hidden" name="action" value="cancel">
          <button class="btn btn-secondary" type="submit">Cancel registration</button>
        </form>
      <?php elseif ((int) $event['joined'] < (int) $event['max_volunteers']): ?>
        <form method="post" action="<?= e(url('citizen/event_action.php')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="event_id" value="<?= e($event['event_id']) ?>">
          <input type="hidden" name="action" value="join">
          <button class="btn" type="submit">Join event</button>
        </form>
      <?php else: ?>
        <span class="status-pill">Full</span>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <?php if (!$events): ?>
    <p>No upcoming events at the moment.</p>
  <?php endif; ?>
</div>

<h2>My events</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Event</th><th>Area</th><th>Date</th><th>Attendance</th></tr></thead>
    <tbody>
      <?php foreach ($myEvents as $event): ?>
        <tr>
          <td><?= e($event['title']) ?></td>
          <td><?= e($event['area_name']) ?></td>
          <td><?= e(fmt_date($event['event_date'])) ?></td>
          <td><?= (int) $event['attended'] === 1 ? 'Attended' : 'Registered' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$myEvents): ?>
        <tr><td colspan="4">You have not joined an event.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
