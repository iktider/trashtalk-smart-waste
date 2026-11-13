<?php
/**
 * FILE    : citizen/report_new.php
 * OWNER   : Member 2
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Citizen submits a new waste report.
 * TABLES  : waste_reports, areas, waste_types, report_status_log
 * USES    : report_helper.php, dispatch_helper.php, notification_helper.php
 * TODO    :
 *   1. Form: area (dropdown), waste type (dropdown), location text, mobile, photo (optional)
 *   2. On POST: csrf_verify(), validate, upload_image($_FILES['photo'], UPLOAD_REPORTS_DIR, 'report')
 *   3. INSERT into waste_reports (status Pending), then log_new_report($id,$userId)
 *   4. Call dispatch_report($id,'auto') (Member 3). If it returns false the report simply stays Pending
 *   5. notify() the citizen and every admin
 *   6. Redirect to report_view.php?id=...
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/report_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';
require_once __DIR__ . '/../includes/dispatch_helper.php';

$pageTitle = 'Report Waste';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Report Waste</h1>
<div class="card todo">
  <strong>TODO (Member 2):</strong> build this page. See the TODO list at the top of <code>citizen/report_new.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
