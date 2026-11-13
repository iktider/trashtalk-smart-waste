<?php
/**
 * FILE    : forgot_password.php
 * OWNER   : Member 1
 * WHO     : Anyone (not logged in)
 * KIND    : page
 * PURPOSE : Citizen asks for a reset link.
 * TABLES  : users, password_resets
 * USES    : functions.php
 * TODO    :
 *   1. Ask for email; if it exists in users: create a random token (bin2hex(random_bytes(32)))
 *   2. INSERT into password_resets with expires_at = now + 1 hour
 *   3. No mail server in the demo: SHOW the reset link on screen (reset_password.php?token=...)
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Forgot Password';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Forgot Password</h1>
<div class="card todo">
  <strong>TODO (Member 1):</strong> build this page. See the TODO list at the top of <code>forgot_password.php</code>.
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
