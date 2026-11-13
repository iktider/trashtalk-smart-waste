<?php
/**
 * FILE    : admin/schedules.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin manages pickup days and times.
 * TABLES  : trashtalk_engage.collection_schedules, areas, waste_types
 * USES    : -
 * TODO    :
 *   1. List + add + edit + delete schedules (area, waste type, day, time)
 *   2. JOIN areas and waste_types from trashtalk_main by writing the database name before the table
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Collection Schedules';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Collection Schedules</h1>
<div class="card todo">
  <strong>TODO (Member 3):</strong> build this page. See the TODO list at the top of <code>admin/schedules.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
