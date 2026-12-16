<?php
/**
 * FILE    : admin/redemptions.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page and POST action
 * PURPOSE : Review citizen reward requests and approve or reject them.
 * TABLES  : trashtalk_main.rewards, users; trashtalk_engage.reward_redemptions, reward_items, points_ledger
 * USES    : rewards_helper.php, notification_helper.php
 * TODO    :
 *   1. List requests with citizen and reward details across both databases.
 *   2. Approve a pending request and notify the citizen.
 *   3. Reject a pending request, refund through add_points(), restore stock and notify.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/rewards_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

$pdo = db_main();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $redemptionId = (int) post('redemption_id');
    $action = post('action');
    $userId = 0;
    $itemTitle = '';
    $wasRejected = false;

    try {
        if ($redemptionId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
            throw new RuntimeException('Choose a valid redemption request and action.');
        }

        $pdo->beginTransaction();
        $requestStatement = $pdo->prepare(
            'SELECT rr.redemption_id, rr.status, r.user_id,
                    ri.item_id, ri.title,
                    COALESCE(
                        (SELECT -pl.points
                           FROM trashtalk_engage.points_ledger pl
                          WHERE pl.user_id = r.user_id
                            AND pl.source_type = \'redemption\'
                            AND pl.source_id = rr.redemption_id
                            AND pl.points < 0
                          ORDER BY pl.ledger_id DESC
                          LIMIT 1),
                        ri.points_cost
                    ) AS points_cost
               FROM trashtalk_engage.reward_redemptions rr
               JOIN trashtalk_main.rewards r ON r.reward_id = rr.reward_id
               JOIN trashtalk_engage.reward_items ri ON ri.item_id = rr.item_id
              WHERE rr.redemption_id = ?
              FOR UPDATE'
        );
        $requestStatement->execute([$redemptionId]);
        $request = $requestStatement->fetch();

        if (!$request || $request['status'] !== 'Pending') {
            throw new RuntimeException('This request is no longer pending.');
        }

        $userId = (int) $request['user_id'];
        $itemTitle = (string) $request['title'];

        if ($action === 'approve') {
            $pdo->prepare(
                "UPDATE trashtalk_engage.reward_redemptions
                    SET status = 'Approved'
                  WHERE redemption_id = ? AND status = 'Pending'"
            )->execute([$redemptionId]);
            $wasRejected = false;
        } else {
            if (!add_points($userId, (int) $request['points_cost'], 'redemption', $redemptionId)) {
                throw new RuntimeException('Could not refund the citizen points.');
            }

            $pdo->prepare(
                "UPDATE trashtalk_engage.reward_redemptions
                    SET status = 'Rejected'
                  WHERE redemption_id = ? AND status = 'Pending'"
            )->execute([$redemptionId]);

            $pdo->prepare(
                'UPDATE trashtalk_engage.reward_items
                    SET stock = stock + 1
                  WHERE item_id = ?'
            )->execute([(int) $request['item_id']]);
            $wasRejected = true;
        }

        $pdo->commit();

        if ($wasRejected) {
            // Refunds can restore a balance above a badge threshold.
            try {
                check_and_award_badges($userId);
            } catch (Throwable $badgeError) {
                error_log('TrashTalk refund badge check failed: ' . $badgeError->getMessage());
            }
        }

        $message = $wasRejected
            ? 'Your redemption for ' . $itemTitle . ' was rejected. Your points and stock have been refunded.'
            : 'Your redemption for ' . $itemTitle . ' was approved.';

        try {
            notify($userId, 'user', $message);
        } catch (Throwable $notificationError) {
            error_log('TrashTalk redemption decision notification failed: ' . $notificationError->getMessage());
        }

        flash_set(
            'success',
            $wasRejected
                ? 'Redemption rejected; points and stock refunded.'
                : 'Redemption approved.'
        );
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash_set(
            'error',
            $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Could not update the redemption request. Please try again.'
        );
    }

    redirect('admin/redemptions.php');
}

$rows = $pdo->query(
    'SELECT rr.redemption_id, rr.status, rr.redeemed_at,
            u.name, u.email, ri.title,
            COALESCE(
                (SELECT -pl.points
                   FROM trashtalk_engage.points_ledger pl
                  WHERE pl.user_id = r.user_id
                    AND pl.source_type = \'redemption\'
                    AND pl.source_id = rr.redemption_id
                    AND pl.points < 0
                  ORDER BY pl.ledger_id DESC
                  LIMIT 1),
                ri.points_cost
            ) AS points_cost
       FROM trashtalk_engage.reward_redemptions rr
       JOIN trashtalk_main.rewards r ON r.reward_id = rr.reward_id
       JOIN trashtalk_main.users u ON u.user_id = r.user_id
       JOIN trashtalk_engage.reward_items ri ON ri.item_id = rr.item_id
      ORDER BY rr.redeemed_at DESC, rr.redemption_id DESC'
)->fetchAll();

$pageTitle = 'Redemption Requests';
$extraCss = ['engage.css'];
$extraJs = ['notifications.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Reward redemption requests</h1>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Citizen</th><th>Reward</th><th>Cost</th><th>Date</th><th>Status</th><th>Action</th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?= e($row['name']) ?><br><small><?= e($row['email']) ?></small></td>
          <td><?= e($row['title']) ?></td>
          <td><?= e($row['points_cost']) ?></td>
          <td><?= e(fmt_date($row['redeemed_at'])) ?></td>
          <td><?= e($row['status']) ?></td>
          <td>
            <?php if ($row['status'] === 'Pending'): ?>
              <form method="post" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="redemption_id" value="<?= e($row['redemption_id']) ?>">
                <button class="btn btn-small" type="submit" name="action" value="approve">Approve</button>
                <button class="btn btn-small btn-danger" type="submit" name="action" value="reject" onclick="return confirm('Reject this request and refund the points?')">Reject</button>
              </form>
            <?php else: ?>
              —
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="6">No redemption requests.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
