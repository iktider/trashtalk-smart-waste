<?php
/**
 * FILE    : citizen/leaderboard.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Top citizens and my badges.
 * TABLES  : trashtalk_main.users, trashtalk_main.rewards, trashtalk_engage.user_badges, badges
 * USES    : -
 * TODO    :
 *   1. Top 10 citizens by reward_points (JOIN users and rewards)
 *   2. Show the citizen's own rank
 *   3. Grid of all badges: earned ones highlighted, locked ones greyed with the criteria
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);

$pageTitle = 'Leaderboard and Badges';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Leaderboard and Badges</h1>
<div class="card todo">
  <strong>TODO (Member 4):</strong> build this page. See the TODO list at the top of <code>citizen/leaderboard.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
