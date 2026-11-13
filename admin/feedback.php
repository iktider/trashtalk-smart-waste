<?php
/**
 * FILE    : admin/feedback.php
 * OWNER   : Member 2
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin reviews ratings and comments.
 * TABLES  : report_feedback, waste_reports, users
 * USES    : functions.php paginate()
 * TODO    :
 *   1. Table: report id, citizen, rating (stars), comment, date
 *   2. Filter by rating; show the average rating at the top
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Citizen Feedback';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Citizen Feedback</h1>
<div class="card todo">
  <strong>TODO (Member 2):</strong> build this page. See the TODO list at the top of <code>admin/feedback.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
