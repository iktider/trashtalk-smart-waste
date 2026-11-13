<?php
/**
 * FILE    : admin_register.php
 * OWNER   : Member 1
 * WHO     : Anyone (not logged in)
 * KIND    : page
 * PURPOSE : Create an administrator account (needs the secret key).
 * TABLES  : admins
 * USES    : auth.php
 * TODO    :
 *   1. Fields: username, password, secret key
 *   2. Reject unless the key equals ADMIN_SECRET_KEY (config.php)
 *   3. INSERT into admins with hash_password()
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Admin Registration';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Admin Registration</h1>
<div class="card todo">
  <strong>TODO (Member 1):</strong> build this page. See the TODO list at the top of <code>admin_register.php</code>.
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
