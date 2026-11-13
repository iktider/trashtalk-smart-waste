<?php
/**
 * FILE    : collector/dashboard.php
 * OWNER   : Member 3
 * WHO     : Collector (logged in)
 * KIND    : page
 * PURPOSE : Tasks assigned to the logged-in collector.
 * TABLES  : collector_dispatch, waste_reports, collectors
 * USES    : -
 * TODO    :
 *   1. Cards: Assigned, In Progress, Completed counts
 *   2. Task table: report id, area, location, waste type, status, link to task_view.php
 *   3. Toggle availability (available / busy / off_duty)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_COLLECTOR);

$pageTitle = 'Collector Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Collector Dashboard</h1>
<div class="card todo">
  <strong>TODO (Member 3):</strong> build this page. See the TODO list at the top of <code>collector/dashboard.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
