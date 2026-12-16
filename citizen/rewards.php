<?php
/**
 * FILE    : citizen/rewards.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Display points balance, activity history, reward catalogue and redemptions.
 * TABLES  : trashtalk_main.rewards, trashtalk_engage.points_ledger, reward_items, reward_redemptions
 * USES    : rewards_helper.php
 * TODO    :
 *   1. Show the current balance using get_balance().
 *   2. Show recent points earned and spent.
 *   3. List active reward items with stock and a Redeem form.
 *   4. Show the citizen's redemption requests and statuses.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/rewards_helper.php';

$userId = current_id();
$engage = db_engage();
$balance = get_balance($userId);

$historyStatement = $engage->prepare(
    'SELECT source_type, source_id, points, created_at
       FROM points_ledger
      WHERE user_id = ?
      ORDER BY created_at DESC, ledger_id DESC
      LIMIT 30'
);
$historyStatement->execute([$userId]);
$history = $historyStatement->fetchAll();

$items = $engage->query(
    "SELECT item_id, title, description, points_cost, stock
       FROM reward_items
      WHERE status = 'active' AND stock > 0
      ORDER BY points_cost, title"
)->fetchAll();

$redemptionStatement = $engage->prepare(
    'SELECT rr.redemption_id, rr.status, rr.redeemed_at, ri.title,
            COALESCE(
                (SELECT -pl.points
                   FROM points_ledger pl
                  WHERE pl.user_id = r.user_id
                    AND pl.source_type = \'redemption\'
                    AND pl.source_id = rr.redemption_id
                    AND pl.points < 0
                  ORDER BY pl.ledger_id DESC
                  LIMIT 1),
                ri.points_cost
            ) AS points_cost
       FROM reward_redemptions rr
       JOIN reward_items ri ON ri.item_id = rr.item_id
       JOIN rewards r ON r.reward_id = rr.reward_id
      WHERE r.user_id = ?
      ORDER BY rr.redeemed_at DESC, rr.redemption_id DESC'
);
$redemptionStatement->execute([$userId]);
$redemptions = $redemptionStatement->fetchAll();

$pageTitle = 'My Rewards';
$extraCss = ['engage.css'];
$extraJs = ['notifications.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<section class="engage-hero">
  <p class="eyebrow">YOUR ECO IMPACT</p>
  <h1>My Rewards</h1>
  <div class="points-total"><?= e(number_format($balance)) ?> <span>points</span></div>
  <p>Earn points by helping keep your community clean.</p>
</section>

<h2>Reward catalogue</h2>
<div class="engage-grid">
  <?php foreach ($items as $item): ?>
    <article class="engage-card">
      <h3><?= e($item['title']) ?></h3>
      <p><?= e($item['description'] ?? '') ?></p>
      <p class="cost"><?= e($item['points_cost']) ?> points</p>
      <p class="muted">Stock: <?= e($item['stock']) ?></p>
      <form method="post" action="<?= e(url('citizen/redeem.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="item_id" value="<?= e($item['item_id']) ?>">
        <button class="btn" type="submit" <?= $balance < (int) $item['points_cost'] ? 'disabled' : '' ?>>Redeem</button>
      </form>
    </article>
  <?php endforeach; ?>
  <?php if (!$items): ?>
    <p>No rewards are currently available.</p>
  <?php endif; ?>
</div>

<h2>My redemption requests</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Reward</th><th>Points</th><th>Date</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($redemptions as $redemption): ?>
        <tr>
          <td><?= e($redemption['title']) ?></td>
          <td><?= e($redemption['points_cost']) ?></td>
          <td><?= e(fmt_date($redemption['redeemed_at'])) ?></td>
          <td><?= e($redemption['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$redemptions): ?>
        <tr><td colspan="4">No redemption requests yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<h2>Points history</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Date</th><th>Activity</th><th>Reference</th><th>Points</th></tr></thead>
    <tbody>
      <?php foreach ($history as $entry): ?>
        <?php
          $pointValue = (int) $entry['points'];
          $pointClass = $pointValue < 0 ? 'negative' : 'positive';
          $pointText = ($pointValue > 0 ? '+' : '') . $pointValue;
        ?>
        <tr>
          <td><?= e(fmt_date($entry['created_at'])) ?></td>
          <td><?= e(ucfirst($entry['source_type'])) ?></td>
          <td><?= e($entry['source_id'] ?? '—') ?></td>
          <td class="<?= e($pointClass) ?>"><?= e($pointText) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$history): ?>
        <tr><td colspan="4">No points activity yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
