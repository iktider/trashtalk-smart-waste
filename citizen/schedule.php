<?php
/**
 * FILE    : citizen/schedule.php
 * OWNER   : Member 3
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Citizen views the pickup schedule of an area.
 * TABLES  : trashtalk_engage.collection_schedules
 * USES    : -
 * TODO    :
 *   1. Area dropdown (default: none) then show a table: day, time, waste type
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);

$pageTitle = 'Collection Schedule';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Collection Schedule</h1>
<div class="card todo">
  <strong>TODO (Member 3):</strong> build this page. See the TODO list at the top of <code>citizen/schedule.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
