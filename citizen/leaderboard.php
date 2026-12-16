<?php
/**
 * FILE    : citizen/leaderboard.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Top 10 citizens by points, my rank, and all badges (earned or locked).
 * TABLES  : trashtalk_main.users, trashtalk_main.rewards, trashtalk_engage.user_badges, trashtalk_engage.badges
 * USES    : rewards_helper.php EVENT_BADGE
 * STATUS  : DONE (Member 4)
 * Citizens with the same points share a rank. Deactivated accounts are not listed.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/rewards_helper.php';

$pdo     = db_main();
$me      = current_id();
$balance = get_balance($me);

$top = $pdo->query("SELECT u.user_id, u.name, r.reward_points, RANK() OVER (ORDER BY r.reward_points DESC) AS place
                    FROM users u JOIN rewards r ON r.user_id = u.user_id
                    WHERE u.status = 'active' AND r.reward_points > 0
                    ORDER BY place, u.name LIMIT 10")->fetchAll();

$st = $pdo->prepare("SELECT COUNT(*) + 1 FROM users u JOIN rewards r ON r.user_id = u.user_id WHERE u.status = 'active' AND r.reward_points > ?");
$st->execute([$balance]);
$rank = (int)$st->fetchColumn();

$st = $pdo->prepare('SELECT b.badge_name, b.criteria, b.points_required, ub.earned_at
                     FROM trashtalk_engage.badges b
                     LEFT JOIN trashtalk_engage.user_badges ub ON ub.badge_id = b.badge_id AND ub.user_id = ?
                     ORDER BY b.points_required = 0, b.points_required, b.badge_name');
$st->execute([$me]);
$badges = $st->fetchAll();
$max    = $top ? (int)$top[0]['reward_points'] : 1;

$pageTitle = 'Leaderboard and Badges';
$extraCss  = ['engage.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="balance">
  <div><h1>Leaderboard</h1><p><?= $balance > 0 ? 'Your place among all citizens, by eco points.' : 'Earn your first points to get a place.' ?></p></div>
  <p class="balance-num"><strong><?= $balance > 0 ? '#' . (int)$rank : '-' ?></strong> with <?= number_format($balance) ?> points</p>
</div>

<div class="split">
  <section>
    <div class="section-head"><h2>Top 10 citizens</h2></div>
    <div class="card">
    <?php if (!$top): ?>
      <div class="empty-state"><strong>Nobody has points yet</strong>The first verified report takes the first place.</div>
    <?php else: ?>
      <ol class="ranks">
        <?php foreach ($top as $t): $isMe = (int)$t['user_id'] === $me; ?>
          <li class="<?= $isMe ? 'me' : '' ?>">
            <span class="place"><?= (int)$t['place'] ?></span>
            <span class="rank-name"><?= e($t['name']) ?><?= $isMe ? ' (you)' : '' ?></span>
            <span class="rank-bar"><span style="width:<?= (int)round($t['reward_points'] / $max * 100) ?>%"></span></span>
            <span class="rank-points"><?= number_format((int)$t['reward_points']) ?></span>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
    </div>
  </section>
  <section>
    <div class="section-head"><h2>Badges</h2></div>
    <div class="badges">
      <?php foreach ($badges as $b): ?>
        <div class="medal<?= $b['earned_at'] ? '' : ' locked' ?>">
          <span class="medal-face"><?= $b['badge_name'] === EVENT_BADGE ? icon('people') : (int)$b['points_required'] ?></span>
          <strong><?= e($b['badge_name']) ?></strong>
          <small><?= $b['earned_at'] ? 'Earned ' . e(fmt_date($b['earned_at'], 'd M Y')) : e($b['criteria'] ?: 'Locked') ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
