<?php
/**
 * includes/navbar.php  -  ROLE-BASED MENU (owner: Member 1)
 * NOTE: this file uses the private names $navRole, $navMenus and $navCurrent so it never overwrites
 *       a variable of the page that includes it.
 *
 * HOW TO ADD A LINK (tell Member 1 or edit only your own lines):
 *   'Label' => 'folder/page.php'                      one link
 *   'Group' => ['Label' => 'folder/page.php', ...]    a dropdown group (the admin menu uses these)
 * The link of the page you are on is highlighted automatically.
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
        'Operations'     => [
            'Reports'        => 'admin/reports.php',        // M2
            'Collectors'     => 'admin/collectors.php',     // M3
            'Schedules'      => 'admin/schedules.php',      // M3
            'Analytics'      => 'admin/analytics.php',      // M3
            'Feedback'       => 'admin/feedback.php',       // M2
        ],
        'Manage'         => [
            'Users'          => 'admin/users.php',          // M1
            'Areas'          => 'admin/areas.php',          // M1
            'Waste Types'    => 'admin/waste_types.php',    // M1
            'Recycling Tips' => 'admin/recycling_tips.php', // M1
        ],
        'Community'      => [
            'Events'         => 'admin/events.php',         // M4
            'Reward Items'   => 'admin/reward_items.php',   // M4
            'Redemptions'    => 'admin/redemptions.php',    // M4
            'Badges'         => 'admin/badges.php',         // M4
        ],
    ],
    ROLE_COLLECTOR => [
        'My Tasks'       => 'collector/dashboard.php',      // M3
        'Profile'        => 'collector/profile.php',        // M3
    ],
];
$navRole    = current_role();
$navCurrent = (string)($_SERVER['SCRIPT_NAME'] ?? '');

$navIsActive = fn(string $path): bool => $navCurrent === BASE_URL . '/' . $path;
$navLink = function (string $label, string $path) use ($navIsActive): string {
    return '<a href="' . e(url($path)) . '"' . ($navIsActive($path) ? ' class="active" aria-current="page"' : '') . '>' . e($label) . '</a>';
};
// RULE: every variable in this file starts with "nav" (or lives inside a function) so it can never
// overwrite a variable of the page that includes it (a loop variable called $p once crashed the users page).
?>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="<?= e(url($navRole ? dashboard_path($navRole) : 'index.php')) ?>">TrashTalk</a>
    <button class="nav-toggle" type="button" aria-label="Open the menu" aria-expanded="false" aria-controls="main-menu">&#9776;</button>
    <nav class="menu" id="main-menu">
      <?php if ($navRole && isset($navMenus[$navRole])): ?>
        <?php foreach ($navMenus[$navRole] as $navLabel => $navTarget): ?>
          <?php if (is_array($navTarget)): $navGroupActive = false; foreach ($navTarget as $navSubPath) { $navGroupActive = $navGroupActive || $navIsActive($navSubPath); } ?>
            <div class="dd<?= $navGroupActive ? ' active' : '' ?>">
              <button class="dd-btn" type="button" aria-expanded="false"><?= e($navLabel) ?> &#9662;</button>
              <div class="dd-menu">
                <?php foreach ($navTarget as $navSubLabel => $navSubPath): ?><?= $navLink($navSubLabel, $navSubPath) ?><?php endforeach; ?>
              </div>
            </div>
          <?php else: ?>
            <?= $navLink($navLabel, $navTarget) ?>
          <?php endif; ?>
        <?php endforeach; ?>
        <a class="notif-link<?= $navIsActive('notifications.php') ? ' active' : '' ?>" href="<?= e(url('notifications.php')) ?>">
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
