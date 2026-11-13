<?php
/**
 * FILE    : admin/users.php
 * OWNER   : Member 1
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : List, search and activate/deactivate citizens.
 * TABLES  : users, rewards, waste_reports
 * USES    : functions.php paginate()
 * TODO    :
 *   1. Table: name, email, status, joined date, number of reports, points (JOIN rewards)
 *   2. Search by name/email + pagination
 *   3. Buttons activate/deactivate (posts to user_toggle.php)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Manage Users</h1>
<div class="card todo">
  <strong>TODO (Member 1):</strong> build this page. See the TODO list at the top of <code>admin/users.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
