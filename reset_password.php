<?php
/**
 * FILE    : reset_password.php
 * OWNER   : Member 1
 * WHO     : Anyone (not logged in)
 * KIND    : page
 * PURPOSE : Set a new password using the token.
 * TABLES  : password_resets, users
 * USES    : auth.php
 * TODO    :
 *   1. Read ?token=, find it in password_resets and check it has not expired
 *   2. Form: new password + confirm; UPDATE users.password_hash
 *   3. DELETE the token after use
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Reset Password';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Reset Password</h1>
<div class="card todo">
  <strong>TODO (Member 1):</strong> build this page. See the TODO list at the top of <code>reset_password.php</code>.
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
