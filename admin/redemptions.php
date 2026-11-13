<?php
/**
 * FILE    : admin/redemptions.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Approve or reject reward requests.
 * TABLES  : reward_redemptions, reward_items, points_ledger
 * USES    : rewards_helper.php, notification_helper.php
 * TODO    :
 *   1. Table of requests with citizen name and item (JOIN across the two databases)
 *   2. Approve: set status Approved + notify
 *   3. Reject: set status Rejected, give the points back with add_points($userId,$cost,'redemption',$id) and put the stock back
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/rewards_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

$pageTitle = 'Redemption Requests';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Redemption Requests</h1>
<div class="card todo">
  <strong>TODO (Member 4):</strong> build this page. See the TODO list at the top of <code>admin/redemptions.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
