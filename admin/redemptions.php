<?php
/**
 * FILE    : admin/redemptions.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Approve or reject reward requests.
 * TABLES  : reward_redemptions, reward_items, rewards, points_ledger, trashtalk_main.users
 * USES    : rewards_helper.php, notification_helper.php
 * STATUS  : DONE (Member 4)
 *
 * Rejecting gives back the points that were really taken (read from the ledger, because the price of the item
 * may have changed since) and puts the item back in stock, all in one transaction.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/rewards_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

$pdo      = db_main();
$statuses = ['Pending', 'Approved', 'Rejected'];
$status   = in_array(get('status'), $statuses, true) ? get('status') : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id  = (int)post('redemption_id');
    $new = ['approve' => 'Approved', 'reject' => 'Rejected'][post('action')] ?? null;
    if ($new === null) { flash_set('error', 'Unknown action.'); redirect('admin/redemptions.php'); }

    $st = $pdo->prepare("SELECT d.item_id, i.title, r.user_id,
                                (SELECT COALESCE(-SUM(l.points), 0) FROM trashtalk_engage.points_ledger l
                                  WHERE l.source_type = 'redemption' AND l.source_id = d.redemption_id) AS paid
                         FROM trashtalk_engage.reward_redemptions d
                         JOIN trashtalk_engage.reward_items i ON i.item_id = d.item_id
                         JOIN rewards r ON r.reward_id = d.reward_id
                         WHERE d.redemption_id = ?");
    $st->execute([$id]);
    $request = $st->fetch();

    $pdo->beginTransaction();
    try {
        $claim = $pdo->prepare("UPDATE trashtalk_engage.reward_redemptions SET status = ? WHERE redemption_id = ? AND status = 'Pending'");
        $claim->execute([$new, $id]);
        $done = $request && $claim->rowCount() === 1;              // false when it was already decided (double click, second admin)
        if ($done && $new === 'Rejected') {
            add_points((int)$request['user_id'], (int)$request['paid'], 'redemption', $id);
            $pdo->prepare('UPDATE trashtalk_engage.reward_items SET stock = stock + 1 WHERE item_id = ?')->execute([$request['item_id']]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        error_log('Redemption: ' . $ex->getMessage());
        flash_set('error', 'Could not save the decision. Please try again.');
        redirect('admin/redemptions.php');
    }

    if (!$done) {
        flash_set('error', 'This request was already decided.');
    } elseif ($new === 'Approved') {
        notify((int)$request['user_id'], ROLE_USER, 'Your reward "' . $request['title'] . '" was approved.');
        flash_set('success', 'Request approved.');
    } else {
        check_and_award_badges((int)$request['user_id']);
        notify((int)$request['user_id'], ROLE_USER, 'Your request for "' . $request['title'] . '" was rejected. ' . (int)$request['paid'] . ' points were returned.');
        flash_set('success', 'Request rejected. ' . (int)$request['paid'] . ' points and the item were returned.');
    }
    redirect('admin/redemptions.php');
}

$counts = $pdo->query('SELECT status, COUNT(*) FROM trashtalk_engage.reward_redemptions GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$where    = $status !== '' ? ['d.status = ?'] : [];
$params   = $status !== '' ? [$status] : [];
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$st = $pdo->prepare("SELECT COUNT(*) FROM trashtalk_engage.reward_redemptions d $whereSql");
$st->execute($params);
$p  = paginate((int)$st->fetchColumn());
$st = $pdo->prepare("SELECT d.redemption_id, d.status, d.redeemed_at, i.title, u.name, u.email,
                            (SELECT MIN(l.points) FROM trashtalk_engage.points_ledger l
                              WHERE l.source_type = 'redemption' AND l.source_id = d.redemption_id) AS paid
                     FROM trashtalk_engage.reward_redemptions d
                     JOIN trashtalk_engage.reward_items i ON i.item_id = d.item_id
                     JOIN trashtalk_engage.rewards r ON r.reward_id = d.reward_id
                     JOIN trashtalk_main.users u ON u.user_id = r.user_id
                     $whereSql ORDER BY (d.status = 'Pending') DESC, d.redeemed_at DESC, d.redemption_id DESC
                     LIMIT {$p['limit']} OFFSET {$p['offset']}");
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Redemption Requests';
$extraCss  = ['engage.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Redemption requests</h1><p>The points are already taken. Rejecting returns the points and the item.</p></div>
</div>

<div class="chips">
  <a class="chip<?= $status === '' ? ' active' : '' ?>" href="<?= e(url('admin/redemptions.php')) ?>">All (<?= (int)array_sum($counts) ?>)</a>
  <?php foreach ($statuses as $s): ?><a class="chip<?= $status === $s ? ' active' : '' ?>" href="<?= e(url('admin/redemptions.php?status=' . $s)) ?>"><?= e($s) ?> (<?= (int)($counts[$s] ?? 0) ?>)</a><?php endforeach; ?>
</div>

<div class="card table-wrap">
<?php if (!$rows): ?>
  <div class="empty-state"><strong>No requests here</strong>They appear when a citizen redeems a reward.</div>
<?php else: ?>
  <table>
    <thead><tr><th>Citizen</th><th>Reward</th><th class="num-col">Points</th><th>Requested</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><strong><?= e($r['name']) ?></strong><small><?= e($r['email']) ?></small></td>
        <td><?= e($r['title']) ?></td>
        <td class="num-col"><?= (int)abs((int)$r['paid']) ?></td>
        <td><?= e(fmt_date($r['redeemed_at'])) ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td>
          <?php if ($r['status'] === 'Pending'): ?>
          <form method="post" class="row-actions" action="<?= e(url('admin/redemptions.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="redemption_id" value="<?= (int)$r['redemption_id'] ?>">
            <button class="btn btn-sm" type="submit" name="action" value="approve">Approve</button>
            <button class="btn btn-sm btn-danger" type="submit" name="action" value="reject" data-confirm="Reject this request and return the points?">Reject</button>
          </form>
          <?php else: ?><span class="muted">-</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= pagination_links($p) ?>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
