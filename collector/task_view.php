<?php
/**
 * FILE    : collector/task_view.php
 * OWNER   : Member 3
 * WHO     : Collector (logged in)
 * KIND    : page
 * PURPOSE : One assigned task and the update form.
 * TABLES  : waste_reports, collector_dispatch
 * USES    : report_helper.php
 * TODO    :
 *   1. Make sure the task belongs to the logged-in collector
 *   2. Show citizen mobile, location, citizen photo, waste type, handling note
 *   3. Form: new status (In Progress / Completed), note, proof photo (required for Completed) posting to task_update.php
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_COLLECTOR);
require_once __DIR__ . '/../includes/report_helper.php';

$pageTitle = 'Task Details';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Task Details</h1>
<div class="card todo">
  <strong>TODO (Member 3):</strong> build this page. See the TODO list at the top of <code>collector/task_view.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
