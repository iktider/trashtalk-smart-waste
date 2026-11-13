<?php
/**
 * FILE    : admin/event_attendance.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Mark who attended an event.
 * TABLES  : event_participants
 * USES    : rewards_helper.php, notification_helper.php
 * TODO    :
 *   1. List participants (name from trashtalk_main.users) with an Attended checkbox
 *   2. First time a citizen is marked attended: add_points($u, POINTS_PER_EVENT, 'event', $eventId), award the 'Event Volunteer' badge, notify()
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/rewards_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

$pageTitle = 'Event Attendance';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Event Attendance</h1>
<div class="card todo">
  <strong>TODO (Member 4):</strong> build this page. See the TODO list at the top of <code>admin/event_attendance.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
