<?php
/**
 * FILE    : citizen/redeem.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : action
 * PURPOSE : Citizen spends points on a reward item.
 * TABLES  : rewards, reward_items, reward_redemptions, points_ledger
 * USES    : rewards_helper.php, notification_helper.php
 * TODO    :
 *   1. Check item active and stock > 0
 *   2. Insert the reward_redemptions row (Pending), then deduct_points($userId, $cost, $redemptionId); if it returns false, delete the row and show 'not enough points'
 *   3. Reduce stock by 1; notify the admins
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/rewards_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

// TODO (Member 4): do the work (see the TODO list at the top), then:
flash_set('info', 'Redeem Reward: not implemented yet.');
redirect(dashboard_path(current_role() ?? ROLE_USER));
