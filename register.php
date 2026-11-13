<?php
/**
 * FILE    : register.php
 * OWNER   : Member 1
 * WHO     : Anyone (not logged in)
 * KIND    : page
 * PURPOSE : Create a citizen account.
 * TABLES  : users, rewards
 * USES    : auth.php, rewards_helper.php
 * TODO    :
 *   1. Fields: name, email, password, confirm password (validate length, unique email)
 *   2. INSERT into users with hash_password()
 *   3. IMPORTANT: call ensure_reward_row($newUserId) so the citizen gets a rewards row (the trigger copies it to the engage database)
 *   4. Redirect to login.php with a success flash
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/rewards_helper.php';

$pageTitle = 'Citizen Registration';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Citizen Registration</h1>
<div class="card todo">
  <strong>TODO (Member 1):</strong> build this page. See the TODO list at the top of <code>register.php</code>.
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
