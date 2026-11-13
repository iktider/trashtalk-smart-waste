<?php
/**
 * FILE    : login.php
 * OWNER   : Member 1
 * WHO     : Anyone (not logged in)
 * KIND    : page
 * PURPOSE : One login page with three tabs: Citizen, Admin, Collector.
 * TABLES  : users, admins, collectors
 * USES    : auth.php, functions.php
 * TODO    :
 *   1. Citizen tab: email + password from users (block status = inactive)
 *   2. Admin tab: username + password from admins
 *   3. Collector tab: phone + password from collectors (block status = inactive)
 *   4. Verify with check_password(); then login_session($role,$id,$name); redirect(dashboard_path($role))
 *   5. Show errors with flash_set('error', ...)
 *   6. Links to register.php, admin_register.php, forgot_password.php
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Login</h1>
<div class="card todo">
  <strong>TODO (Member 1):</strong> build this page. See the TODO list at the top of <code>login.php</code>.
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
