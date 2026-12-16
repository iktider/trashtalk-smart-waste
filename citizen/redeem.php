<?php
/**
 * FILE    : citizen/redeem.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : action (POST only)
 * PURPOSE : Citizen spends points on a reward item.
 * TABLES  : rewards, reward_items, reward_redemptions, points_ledger
 * USES    : rewards_helper.php, notification_helper.php
 * STATUS  : DONE (Member 4)
 *
 * Stock, redemption row and points change in ONE transaction (both databases through db_main()):
 * either everything is saved or nothing is, also when two citizens take the last item at the same moment.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/rewards_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

$itemId = (int)post('item_id');
$me     = current_id();
$pdo    = db_main();
ensure_reward_row($me);

$pdo->beginTransaction();
try {
    $error = '';
    $take  = $pdo->prepare("UPDATE trashtalk_engage.reward_items SET stock = stock - 1 WHERE item_id = ? AND status = 'active' AND stock > 0");
    $take->execute([$itemId]);
    if ($take->rowCount() !== 1) {
        $error = 'This reward is not available any more.';
    } else {
        $st = $pdo->prepare('SELECT title, points_cost FROM trashtalk_engage.reward_items WHERE item_id = ?');
        $st->execute([$itemId]);
        $item = $st->fetch();
        $pdo->prepare('INSERT INTO trashtalk_engage.reward_redemptions (reward_id, item_id) SELECT reward_id, ? FROM rewards WHERE user_id = ?')
            ->execute([$itemId, $me]);
        $redemptionId = (int)$pdo->lastInsertId();
        if (!deduct_points($me, (int)$item['points_cost'], $redemptionId)) $error = 'You do not have enough points for this reward.';
    }
    $error === '' ? $pdo->commit() : $pdo->rollBack();
} catch (Throwable $ex) {
    $pdo->rollBack();
    error_log('Redeem: ' . $ex->getMessage());
    $error = 'Could not redeem the reward. Please try again.';
}

if ($error !== '') {
    flash_set('error', $error);
} else {
    foreach ($pdo->query('SELECT admin_id FROM admins')->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
        notify((int)$adminId, ROLE_ADMIN, current_name() . ' wants to redeem "' . $item['title'] . '".');
    }
    flash_set('success', 'You redeemed "' . $item['title'] . '". An administrator will confirm it.');
}
redirect('citizen/rewards.php');
