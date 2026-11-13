<?php
/**
 * FILE    : citizen/profile.php
 * OWNER   : Member 1
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Citizen edits name and password.
 * TABLES  : users
 * USES    : auth.php
 * TODO    :
 *   1. Show name and email
 *   2. Change name
 *   3. Change password (ask the current password first)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);

$pageTitle = 'My Profile';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>My Profile</h1>
<div class="card todo">
  <strong>TODO (Member 1):</strong> build this page. See the TODO list at the top of <code>citizen/profile.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
