<?php
/**
 * FILE    : admin/dashboard.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin home with summary numbers.
 * TABLES  : waste_reports, users, collectors, rewards
 * USES    : -
 * TODO    :
 *   1. Cards: total citizens, reports by status, available collectors, total points given
 *   2. Table: 10 newest reports
 *   3. Quick links to the main admin pages
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Admin Dashboard</h1>
<div class="card todo">
  <strong>TODO (Member 3):</strong> build this page. See the TODO list at the top of <code>admin/dashboard.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
