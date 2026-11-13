<?php
/**
 * FILE    : admin/events.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin list of clean-up events.
 * TABLES  : cleanup_events, event_participants
 * USES    : -
 * TODO    :
 *   1. List events with joined / max volunteers, edit, delete, and link to event_attendance.php
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Manage Events';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Manage Events</h1>
<div class="card todo">
  <strong>TODO (Member 4):</strong> build this page. See the TODO list at the top of <code>admin/events.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
