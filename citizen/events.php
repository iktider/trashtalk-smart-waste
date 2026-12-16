<?php
/**
 * FILE    : citizen/events.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Browse and join community clean-up events; my events.
 * TABLES  : cleanup_events, event_participants, trashtalk_main.areas
 * STATUS  : DONE (Member 4)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);

$pdo = db_engage();
$me  = current_id();

$st = $pdo->prepare(
    'SELECT ev.event_id, ev.title, ev.description, ev.event_date, ev.max_volunteers, a.area_name,
            (SELECT COUNT(*) FROM event_participants x WHERE x.event_id = ev.event_id) AS joined,
            EXISTS (SELECT 1 FROM event_participants x WHERE x.event_id = ev.event_id AND x.user_id = ?) AS mine,
            EXISTS (SELECT 1 FROM event_participants x WHERE x.event_id = ev.event_id AND x.user_id = ? AND x.attended = 1) AS attended
     FROM cleanup_events ev JOIN trashtalk_main.areas a ON a.area_id = ev.area_id
     WHERE ev.event_date > NOW() ORDER BY ev.event_date, ev.event_id'
);
$st->execute([$me, $me]);
$upcoming = $st->fetchAll();

$st = $pdo->prepare(
    'SELECT ev.event_id, ev.title, ev.event_date, ev.event_date > NOW() AS upcoming, a.area_name, ep.attended
     FROM event_participants ep
     JOIN cleanup_events ev ON ev.event_id = ep.event_id
     JOIN trashtalk_main.areas a ON a.area_id = ev.area_id
     WHERE ep.user_id = ? ORDER BY ev.event_date DESC'
);
$st->execute([$me]);
$mine = $st->fetchAll();

$pageTitle = 'Clean-up Events';
$extraCss  = ['engage.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Clean-up events</h1><p>Attend one and you earn <?= (int)POINTS_PER_EVENT ?> eco points and the Event Volunteer badge.</p></div>
</div>

<?php if (!$upcoming): ?>
  <div class="card empty-state"><strong>No events are planned right now</strong>New events appear here as soon as they are announced.</div>
<?php else: ?>
<div class="event-list">
  <?php foreach ($upcoming as $ev): $left = max(0, (int)$ev['max_volunteers'] - (int)$ev['joined']); ?>
    <article class="event">
      <time class="event-date" datetime="<?= e($ev['event_date']) ?>"><span><?= e(fmt_date($ev['event_date'], 'D')) ?></span><strong><?= e(fmt_date($ev['event_date'], 'j')) ?></strong><span><?= e(fmt_date($ev['event_date'], 'M')) ?></span></time>
      <div class="event-body">
        <h2><?= e($ev['title']) ?></h2>
        <p class="muted"><?= e($ev['area_name']) ?>, <?= e(fmt_date($ev['event_date'], 'h:i A')) ?></p>
        <?php if ($ev['description']): ?><p><?= nl2br(e($ev['description'])) ?></p><?php endif; ?>
      </div>
      <div class="event-side">
        <p><strong><?= (int)$ev['joined'] ?></strong> of <?= (int)$ev['max_volunteers'] ?> volunteers</p>
        <progress value="<?= (int)$ev['joined'] ?>" max="<?= (int)$ev['max_volunteers'] ?>" aria-label="Places taken"></progress>
        <?php if ($ev['attended']): ?>
          <p class="plus">You attended this event.</p>
        <?php elseif (!$ev['mine'] && $left === 0): ?>
          <button class="btn btn-block" type="button" disabled>Event is full</button>
        <?php else: ?>
          <form method="post" action="<?= e(url('citizen/event_action.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="event_id" value="<?= (int)$ev['event_id'] ?>">
            <?php if ($ev['mine']): ?>
              <input type="hidden" name="action" value="cancel">
              <button class="btn btn-block btn-secondary" type="submit" data-confirm="Give up your place at <?= e($ev['title']) ?>?">Cancel my place</button>
            <?php else: ?>
              <input type="hidden" name="action" value="join">
              <button class="btn btn-block" type="submit">Join</button>
            <?php endif; ?>
          </form>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="section-head"><h2>My events</h2></div>
<div class="card table-wrap">
<?php if (!$mine): ?>
  <div class="empty-state">Events you join appear here.</div>
<?php else: ?>
  <table>
    <thead><tr><th>Event</th><th>Area</th><th>Date</th><th>My status</th></tr></thead>
    <tbody>
    <?php foreach ($mine as $m): ?>
      <tr>
        <td><strong><?= e($m['title']) ?></strong></td>
        <td><?= e($m['area_name']) ?></td>
        <td><?= e(fmt_date($m['event_date'])) ?></td>
        <td><?= $m['attended'] ? 'Attended, +' . (int)POINTS_PER_EVENT . ' points' : ($m['upcoming'] ? 'Joined' : 'Not marked as attended') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
