<?php
/**
 * FILE    : citizen/rewards.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Points balance, history and reward shop.
 * TABLES  : trashtalk_engage.rewards, points_ledger, reward_items, reward_redemptions
 * USES    : rewards_helper.php
 * TODO    :
 *   1. Show the balance from get_balance()
 *   2. Points history table from points_ledger (earned and spent)
 *   3. Reward catalog (active items with stock > 0) with a Redeem button posting to redeem.php
 *   4. My redemptions with status
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/rewards_helper.php';

$pageTitle = 'My Rewards';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>My Rewards</h1>
<div class="card todo">
  <strong>TODO (Member 4):</strong> build this page. See the TODO list at the top of <code>citizen/rewards.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
