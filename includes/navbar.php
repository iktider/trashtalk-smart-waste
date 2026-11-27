<?php
/**
 * includes/navbar.php  -  ROLE-BASED MENU (owner: Member 1)
 * NOTE: this file uses the private names $navRole and $navMenus so it never overwrites a variable of the page that includes it.
 * When you add a page, add its link to YOUR role's list below (tell Member 1 or edit only your own lines).
 */
$navMenus = [
    ROLE_USER => [
        'Dashboard'      => 'citizen/dashboard.php',        // M2
        'Report Waste'   => 'citizen/report_new.php',       // M2
        'My Reports'     => 'citizen/report_list.php',      // M2
        'Schedule'       => 'citizen/schedule.php',         // M3
        'Events'         => 'citizen/events.php',           // M4
        'Rewards'        => 'citizen/rewards.php',          // M4
        'Leaderboard'    => 'citizen/leaderboard.php',      // M4
        'Recycling Tips' => 'citizen/recycling_tips.php',   // M1
        'My Profile'     => 'citizen/profile.php',          // M1
    ],
    ROLE_ADMIN => [
        'Dashboard'      => 'admin/dashboard.php',          // M3
        'Reports'        => 'admin/reports.php',            // M2
        'Collectors'     => 'admin/collectors.php',         // M3
        'Schedules'      => 'admin/schedules.php',          // M3
        'Analytics'      => 'admin/analytics.php',          // M3
        'Users'          => 'admin/users.php',              // M1
        'Areas'          => 'admin/areas.php',              // M1
        'Waste Types'    => 'admin/waste_types.php',        // M1
        'Tips'           => 'admin/recycling_tips.php',     // M1
        'Events'         => 'admin/events.php',             // M4
        'Reward Items'   => 'admin/reward_items.php',       // M4
        'Redemptions'    => 'admin/redemptions.php',        // M4
        'Badges'         => 'admin/badges.php',             // M4
        'Feedback'       => 'admin/feedback.php',           // M2
    ],
    ROLE_COLLECTOR => [
        'My Tasks'       => 'collector/dashboard.php',      // M3
        'Profile'        => 'collector/profile.php',        // M3
    ],
];
$navRole = current_role();
?>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="<?= e(url($navRole ? dashboard_path($navRole) : 'index.php')) ?>">TrashTalk</a>
    <nav class="menu">
      <?php if ($navRole && isset($navMenus[$navRole])): ?>
        <?php foreach ($navMenus[$navRole] as $label => $path): ?>
          <a href="<?= e(url($path)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <a class="notif-link" href="<?= e(url('notifications.php')) ?>">
          Notifications <span id="notif-count" class="notif-count" hidden>0</span>
        </a>
        <span class="who"><?= e(current_name()) ?></span>
        <a class="btn btn-small" href="<?= e(url('logout.php')) ?>">Logout</a>
      <?php else: ?>
        <a href="<?= e(url('index.php')) ?>">Home</a>
        <a href="<?= e(url('login.php')) ?>">Login</a>
        <a class="btn btn-small" href="<?= e(url('register.php')) ?>">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
