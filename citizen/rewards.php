<?php
/**
 * FILE    : citizen/rewards.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Points balance, reward shop, my redemptions and points history.
 * TABLES  : trashtalk_engage.rewards, points_ledger, reward_items, reward_redemptions, cleanup_events
 * USES    : rewards_helper.php get_balance()
 * STATUS  : DONE (Member 4)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/rewards_helper.php';

$pdo     = db_engage();
$me      = current_id();
$balance = get_balance($me);

$items = $pdo->query("SELECT item_id, title, description, points_cost, stock FROM reward_items
                      WHERE status = 'active' AND stock > 0 ORDER BY points_cost, title")->fetchAll();

$st = $pdo->prepare('SELECT d.redemption_id, d.status, d.redeemed_at, i.title
                     FROM reward_redemptions d
                     JOIN rewards r ON r.reward_id = d.reward_id
                     JOIN reward_items i ON i.item_id = d.item_id
                     WHERE r.user_id = ? ORDER BY d.redeemed_at DESC, d.redemption_id DESC');
$st->execute([$me]);
$redemptions = $st->fetchAll();

$st = $pdo->prepare('SELECT COUNT(*) FROM points_ledger WHERE user_id = ?');
$st->execute([$me]);
$p  = paginate((int)$st->fetchColumn());
$st = $pdo->prepare("SELECT l.source_type, l.source_id, l.points, l.created_at, ev.title AS event_title, i.title AS item_title
                     FROM points_ledger l
                     LEFT JOIN cleanup_events ev     ON l.source_type = 'event' AND ev.event_id = l.source_id
                     LEFT JOIN reward_redemptions d  ON l.source_type = 'redemption' AND d.redemption_id = l.source_id
                     LEFT JOIN reward_items i        ON i.item_id = d.item_id
                     WHERE l.user_id = ? ORDER BY l.created_at DESC, l.ledger_id DESC
                     LIMIT {$p['limit']} OFFSET {$p['offset']}");
$st->execute([$me]);
$history = $st->fetchAll();

/** What one ledger row was for, in plain words. */
$reason = fn(array $l): string => match ($l['source_type']) {
    'report'     => 'Report #' . $l['source_id'] . ' verified',
    'event'      => 'Attended ' . ($l['event_title'] ?? 'a clean-up event'),
    'redemption' => ($l['points'] < 0 ? 'Redeemed ' : 'Points returned for ') . ($l['item_title'] ?? 'a reward'),
    default      => ucfirst($l['source_type']),
};

$pageTitle = 'My Rewards';
$extraCss  = ['engage.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="balance">
  <div><h1>My rewards</h1><p>You earn <?= (int)POINTS_PER_REPORT ?> points for a verified report and <?= (int)POINTS_PER_EVENT ?> for a clean-up event.</p></div>
  <p class="balance-num"><strong><?= number_format($balance) ?></strong> eco points</p>
</div>

<div class="section-head"><h2>Reward shop</h2></div>
<?php if (!$items): ?>
  <div class="card empty-state"><strong>The shop is empty right now</strong>Your points stay on your account.</div>
<?php else: ?>
<div class="coupons">
  <?php foreach ($items as $item): $missing = (int)$item['points_cost'] - $balance; ?>
    <article class="coupon">
      <p class="coupon-cost"><strong><?= (int)$item['points_cost'] ?></strong>points</p>
      <div class="coupon-body">
        <h3><?= e($item['title']) ?></h3>
        <p><?= e($item['description']) ?></p>
        <div class="coupon-foot">
          <span class="muted"><?= (int)$item['stock'] ?> left</span>
          <?php if ($missing > 0): ?>
            <span class="muted"><?= (int)$missing ?> more points needed</span>
          <?php else: ?>
            <form method="post" action="<?= e(url('citizen/redeem.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="item_id" value="<?= (int)$item['item_id'] ?>">
              <button class="btn btn-sm" type="submit" data-confirm="Spend <?= (int)$item['points_cost'] ?> points on <?= e($item['title']) ?>?">Redeem</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="split">
  <section>
    <div class="section-head"><h2>Points history</h2></div>
    <div class="card table-wrap">
    <?php if (!$history): ?>
      <div class="empty-state"><strong>No points yet</strong>Report waste or join an event to earn the first ones.</div>
    <?php else: ?>
      <table>
        <thead><tr><th>What for</th><th>Date</th><th class="num-col">Points</th></tr></thead>
        <tbody>
        <?php foreach ($history as $l): ?>
          <tr>
            <td><?= e($reason($l)) ?></td>
            <td><?= e(fmt_date($l['created_at'], 'd M Y')) ?></td>
            <td class="num-col <?= $l['points'] > 0 ? 'plus' : 'minus' ?>"><?= e(($l['points'] > 0 ? '+' : '−') . abs((int)$l['points'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?= pagination_links($p) ?>
    <?php endif; ?>
    </div>
  </section>
  <section>
    <div class="section-head"><h2>My redemptions</h2></div>
    <div class="card table-wrap">
    <?php if (!$redemptions): ?>
      <div class="empty-state">Rewards you redeem appear here.</div>
    <?php else: ?>
      <table>
        <thead><tr><th>Reward</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($redemptions as $d): ?>
          <tr><td><?= e($d['title']) ?><small><?= e(fmt_date($d['redeemed_at'], 'd M Y')) ?></small></td><td><?= status_badge($d['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
    </div>
  </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
