<?php
/**
 * FILE    : citizen/events.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Browse and join community clean-up events.
 * TABLES  : cleanup_events, event_participants, trashtalk_main.areas
 * USES    : -
 * TODO    :
 *   1. List upcoming events: title, area, date, volunteers joined / max
 *   2. Join and Cancel buttons posting to event_action.php
 *   3. 'My events' section
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);

$pageTitle = 'Clean-up Events';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Clean-up Events</h1>
<div class="card todo">
  <strong>TODO (Member 4):</strong> build this page. See the TODO list at the top of <code>citizen/events.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
