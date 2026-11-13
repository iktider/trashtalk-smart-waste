<?php
/**
 * FILE    : admin/report_view.php
 * OWNER   : Member 2
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Full detail of a report plus admin actions.
 * TABLES  : waste_reports, users, report_status_log, collector_dispatch
 * USES    : report_helper.php
 * TODO    :
 *   1. Show citizen info, photo, location, mobile, timeline, current collector
 *   2. Buttons (post to report_action.php): change status, Verify and Award Points (only when Completed), Reject, Delete
 *   3. Link: Assign / Reassign collector (admin/assign_collector.php?id=...) - built by Member 3
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/report_helper.php';

$pageTitle = 'Report Details (Admin)';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Report Details (Admin)</h1>
<div class="card todo">
  <strong>TODO (Member 2):</strong> build this page. See the TODO list at the top of <code>admin/report_view.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
