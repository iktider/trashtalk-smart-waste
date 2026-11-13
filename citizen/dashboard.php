<?php
/**
 * FILE    : citizen/dashboard.php
 * OWNER   : Member 2
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Citizen home: summary of reports and points.
 * TABLES  : waste_reports, rewards
 * USES    : report_helper.php, rewards_helper.php
 * TODO    :
 *   1. Cards: total reports, Pending, In Progress, Completed
 *   2. Show points: get_balance(current_id())
 *   3. Table of the latest 5 reports with status_badge()
 *   4. Buttons: Report Waste, My Reports
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/report_helper.php';
require_once __DIR__ . '/../includes/rewards_helper.php';

$pageTitle = 'Citizen Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Citizen Dashboard</h1>
<div class="card todo">
  <strong>TODO (Member 2):</strong> build this page. See the TODO list at the top of <code>citizen/dashboard.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
