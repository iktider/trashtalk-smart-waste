<?php
/**
 * FILE    : citizen/redeem.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : POST action
 * PURPOSE : Submit a reward redemption and deduct points exactly once.
 * TABLES  : trashtalk_main.rewards, trashtalk_engage.reward_items, reward_redemptions, points_ledger
 * USES    : rewards_helper.php, notification_helper.php
 * TODO    :
 *   1. Check that the selected reward is active and has stock.
 *   2. Create a pending redemption and deduct points using deduct_points().
 *   3. Reduce stock in the same transaction and notify administrators.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/rewards_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('POST only');
}
csrf_verify();

$itemId = (int) post('item_id');
$userId = current_id();
$pdo = db_main();
$redemptionId = 0;

try {
    if ($itemId <= 0) {
        throw new RuntimeException('Choose a valid reward item.');
    }

    $pdo->beginTransaction();

    $itemStatement = $pdo->prepare(
        "SELECT item_id, title, points_cost, stock
           FROM trashtalk_engage.reward_items
          WHERE item_id = ? AND status = 'active'
          FOR UPDATE"
    );
    $itemStatement->execute([$itemId]);
    $item = $itemStatement->fetch();

    if (!$item || (int) $item['stock'] < 1) {
        throw new RuntimeException('This reward is out of stock or unavailable.');
    }

    $rewardStatement = $pdo->prepare(
        'SELECT reward_id, reward_points FROM rewards WHERE user_id = ? FOR UPDATE'
    );
    $rewardStatement->execute([$userId]);
    $reward = $rewardStatement->fetch();

    if (!$reward || (int) $reward['reward_points'] < (int) $item['points_cost']) {
        throw new RuntimeException('You do not have enough points for this reward.');
    }

    $pdo->prepare(
        "INSERT INTO trashtalk_engage.reward_redemptions (reward_id, item_id, status)
         VALUES (?, ?, 'Pending')"
    )->execute([(int) $reward['reward_id'], $itemId]);
    $redemptionId = (int) $pdo->lastInsertId();

    if (!deduct_points($userId, (int) $item['points_cost'], $redemptionId)) {
        throw new RuntimeException('You do not have enough points for this reward.');
    }

    $stockUpdate = $pdo->prepare(
        'UPDATE trashtalk_engage.reward_items
            SET stock = stock - 1
          WHERE item_id = ? AND stock > 0'
    );
    $stockUpdate->execute([$itemId]);
    if ($stockUpdate->rowCount() !== 1) {
        throw new RuntimeException('This reward is no longer available.');
    }

    $pdo->commit();

    try {
        $admins = $pdo->query('SELECT admin_id FROM admins')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $adminId) {
            notify((int) $adminId, 'admin', 'New reward redemption request #' . $redemptionId . '.');
        }
    } catch (Throwable $notificationError) {
        error_log('TrashTalk redemption notification failed: ' . $notificationError->getMessage());
    }

    flash_set('success', 'Redemption request submitted. Points have been deducted pending admin review.');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    flash_set(
        'error',
        $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'Could not process your redemption. Please try again.'
    );
}

redirect('citizen/rewards.php');
