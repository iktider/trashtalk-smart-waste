<?php
/**
 * FILE    : citizen/leaderboard.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Display the top citizens, the current citizen's rank and badge progress.
 * TABLES  : trashtalk_main.users, trashtalk_main.rewards, trashtalk_engage.badges, user_badges
 * USES    : rewards_helper.php
 * TODO    :
 *   1. Rank active citizens by current reward balance.
 *   2. Show the signed-in citizen's correct rank, including a zero-point balance.
 *   3. Display earned and locked badges with their criteria.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/rewards_helper.php';

$userId = current_id();
$main = db_main();
$engage = db_engage();

$top = $main->query(
    "SELECT u.user_id, u.name, COALESCE(r.reward_points, 0) AS points
       FROM users u
       LEFT JOIN rewards r ON r.user_id = u.user_id
      WHERE u.status = 'active'
      ORDER BY points DESC, u.user_id ASC
      LIMIT 10"
)->fetchAll();

$balanceStatement = $main->prepare(
    "SELECT COALESCE(r.reward_points, 0)
       FROM users u
       LEFT JOIN rewards r ON r.user_id = u.user_id
      WHERE u.user_id = ? AND u.status = 'active'"
);
$balanceStatement->execute([$userId]);
$myPoints = (int) $balanceStatement->fetchColumn();

$rankStatement = $main->prepare(
    "SELECT 1 + COUNT(*)
       FROM users u
       LEFT JOIN rewards r ON r.user_id = u.user_id
      WHERE u.status = 'active'
        AND (
             COALESCE(r.reward_points, 0) > ?
             OR (COALESCE(r.reward_points, 0) = ? AND u.user_id < ?)
        )"
);
$rankStatement->execute([$myPoints, $myPoints, $userId]);
$rank = (int) $rankStatement->fetchColumn();

$badgeStatement = $engage->prepare(
    'SELECT b.badge_id, b.badge_name, b.criteria, b.points_required, ub.earned_at
       FROM badges b
       LEFT JOIN user_badges ub
         ON ub.badge_id = b.badge_id AND ub.user_id = ?
      ORDER BY b.points_required, b.badge_name'
);
$badgeStatement->execute([$userId]);
$badges = $badgeStatement->fetchAll();

$pageTitle = 'Leaderboard and Badges';
$extraCss = ['engage.css'];
$extraJs = ['notifications.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Leaderboard and Badges</h1>
<section class="engage-hero">
  <p>Your current leaderboard position</p>
  <div class="points-total">#<?= e($rank) ?></div>
  <p>You currently have <?= e(number_format($myPoints)) ?> points. Keep contributing to climb the leaderboard.</p>
</section>

<h2>Top 10 citizens</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Rank</th><th>Citizen</th><th>Points</th></tr></thead>
    <tbody>
      <?php foreach ($top as $index => $person): ?>
        <?php $isCurrentUser = (int) $person['user_id'] === $userId; ?>
        <tr class="<?= e($isCurrentUser ? 'current-user' : '') ?>">
          <td><?= e($index + 1) ?></td>
          <td><?= e($person['name']) ?><?= $isCurrentUser ? ' (You)' : '' ?></td>
          <td><?= e(number_format((int) $person['points'])) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$top): ?>
        <tr><td colspan="3">No citizens are available for the leaderboard.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<h2>My badges</h2>
<div class="engage-grid badge-grid">
  <?php foreach ($badges as $badge): ?>
    <?php
      $earned = !empty($badge['earned_at']);
      $badgeClass = $earned ? 'earned' : 'locked';
      $badgeSymbol = $earned ? '★' : '☆';
    ?>
    <article class="engage-card badge-card <?= e($badgeClass) ?>">
      <div class="badge-symbol"><?= e($badgeSymbol) ?></div>
      <h3><?= e($badge['badge_name']) ?></h3>
      <p><?= e($badge['criteria'] ?? '') ?></p>
      <?php if ($earned): ?>
        <span class="status-pill">Earned <?= e(fmt_date($badge['earned_at'], 'd M Y')) ?></span>
      <?php else: ?>
        <span class="muted">
          Locked<?= (int) $badge['points_required'] > 0 ? ' · ' . e($badge['points_required']) . ' points' : ' · Event attendance required' ?>
        </span>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <?php if (!$badges): ?>
    <p>No badges have been configured yet.</p>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
