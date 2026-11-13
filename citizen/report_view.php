<?php
/**
 * FILE    : citizen/report_view.php
 * OWNER   : Member 2
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : One report with its timeline and feedback form.
 * TABLES  : waste_reports, report_status_log, collectors, report_feedback
 * USES    : report_helper.php
 * TODO    :
 *   1. Make sure the report belongs to current_id(), otherwise show 403
 *   2. Show photo, area, type, location, status, assigned collector (name + phone)
 *   3. Timeline from get_report_timeline($id)
 *   4. If status = Completed and no feedback yet: rating (1-5) + comment form posting to feedback_save.php
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/report_helper.php';

$pageTitle = 'Report Details';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Report Details</h1>
<div class="card todo">
  <strong>TODO (Member 2):</strong> build this page. See the TODO list at the top of <code>citizen/report_view.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
