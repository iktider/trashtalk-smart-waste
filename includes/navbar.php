<?php
/**
 * includes/navbar.php  -  ROLE-BASED MENU (owner: Member 1)
 * Logged in  -> a sidebar (on a phone: a top bar with a menu button).
 * Logged out -> a top bar with Home, Login and Register.
 *
 * RULE: every variable in this file starts with "nav" (or lives inside a function) so it can never
 *       overwrite a variable of the page that includes it (a loop variable called $p once crashed the users page).
 *
 * HOW TO ADD A LINK:
 *   'Label' => ['folder/page.php', 'icon']                     one link (icon names: icon() in functions.php)
 *   'Group' => ['Label' => ['folder/page.php', 'icon'], ...]   a titled group (the admin menu uses these)
 * The link of the page you are on is highlighted automatically.
 */
require_once __DIR__ . '/notification_helper.php';

$navMenus = [
    ROLE_USER => [
        'Dashboard'      => ['citizen/dashboard.php', 'home'],          // M2
        'Report waste'   => ['citizen/report_new.php', 'plus'],         // M2
        'My reports'     => ['citizen/report_list.php', 'list'],        // M2
        'Schedule'       => ['citizen/schedule.php', 'calendar'],       // M3
        'Events'         => ['citizen/events.php', 'people'],           // M4
        'Rewards'        => ['citizen/rewards.php', 'gift'],            // M4
        'Leaderboard'    => ['citizen/leaderboard.php', 'rank'],        // M4
        'Recycling tips' => ['citizen/recycling_tips.php', 'leaf'],     // M1
        'My profile'     => ['citizen/profile.php', 'user'],            // M1
    ],
    ROLE_ADMIN => [
        'Dashboard'      => ['admin/dashboard.php', 'home'],            // M3
        'Operations'     => [
            'Reports'        => ['admin/reports.php', 'list'],          // M2
            'Collectors'     => ['admin/collectors.php', 'truck'],      // M3
            'Dispatch log'   => ['admin/dispatch_log.php', 'route'],    // M3
            'Schedules'      => ['admin/schedules.php', 'calendar'],    // M3
            'Analytics'      => ['admin/analytics.php', 'chart'],       // M3
            'Feedback'       => ['admin/feedback.php', 'star'],         // M2
        ],
        'Community'      => [
            'Events'         => ['admin/events.php', 'people'],         // M4
            'Reward items'   => ['admin/reward_items.php', 'gift'],     // M4
            'Redemptions'    => ['admin/redemptions.php', 'inbox'],     // M4
            'Badges'         => ['admin/badges.php', 'badge'],          // M4
        ],
        'Manage'         => [
            'Users'          => ['admin/users.php', 'user'],            // M1
            'Areas'          => ['admin/areas.php', 'map'],             // M1
            'Waste types'    => ['admin/waste_types.php', 'bin'],       // M1
            'Recycling tips' => ['admin/recycling_tips.php', 'leaf'],   // M1
        ],
    ],
    ROLE_COLLECTOR => [
        'My tasks'       => ['collector/dashboard.php', 'truck'],       // M3
        'Profile'        => ['collector/profile.php', 'user'],          // M3
    ],
];
// A page without a link of its own highlights its parent in the menu.
$navParents = [
    'citizen/report_view.php'    => 'citizen/report_list.php',
    'collector/task_view.php'    => 'collector/dashboard.php',
    'admin/report_view.php'      => 'admin/reports.php',
    'admin/assign_collector.php' => 'admin/reports.php',
    'admin/collector_form.php'   => 'admin/collectors.php',
    'admin/event_form.php'       => 'admin/events.php',
    'admin/event_attendance.php' => 'admin/events.php',
];
$navRole       = current_role();
$navCurrent    = substr((string)($_SERVER['SCRIPT_NAME'] ?? ''), strlen(BASE_URL) + 1);
$navCurrent    = $navParents[$navCurrent] ?? $navCurrent;
$navUnread     = $navRole ? unread_count(current_id(), $navRole) : 0;
$navRoleLabels = [ROLE_USER => 'Citizen', ROLE_ADMIN => 'Administrator', ROLE_COLLECTOR => 'Collector'];

$navLink = function (string $label, array $target) use ($navCurrent): string {
    $on = $navCurrent === $target[0];
    return '<a href="' . e(url($target[0])) . '"' . ($on ? ' class="active" aria-current="page"' : '') . '>'
         . icon($target[1]) . '<span>' . e($label) . '</span></a>';
};
?>
<?php if ($navRole && isset($navMenus[$navRole])): ?>
<header class="sidebar">
  <div class="side-top">
    <a class="brand" href="<?= e(url(dashboard_path($navRole))) ?>"><?= waste_mark('Degradable', false) ?><span>TrashTalk</span></a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-menu">Menu</button>
  </div>
  <div class="menu" id="main-menu">
    <nav aria-label="Main menu">
      <?php foreach ($navMenus[$navRole] as $navLabel => $navTarget): ?>
        <?php if (isset($navTarget[0])): ?>
          <?= $navLink($navLabel, $navTarget) ?>
        <?php else: ?>
          <span class="nav-group"><?= e($navLabel) ?></span>
          <?php foreach ($navTarget as $navSubLabel => $navSubTarget): ?><?= $navLink($navSubLabel, $navSubTarget) ?><?php endforeach; ?>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <a class="notif-link<?= $navCurrent === 'notifications.php' ? ' active' : '' ?>" href="<?= e(url('notifications.php')) ?>">
        <?= icon('bell') ?><span>Notifications</span>
        <span id="notif-count" class="notif-count"<?= $navUnread ? '' : ' hidden' ?>><?= (int)$navUnread ?></span>
      </a>
      <a href="<?= e(url('logout.php')) ?>"><?= icon('logout') ?><span>Logout</span></a>
      <p class="who"><strong><?= e(current_name()) ?></strong><?= e($navRoleLabels[$navRole]) ?></p>
    </div>
  </div>
</header>
<?php else: ?>
<header class="topbar">
  <div class="container topbar-row">
    <a class="brand" href="<?= e(url('index.php')) ?>"><?= waste_mark('Degradable', false) ?><span>TrashTalk</span></a>
    <nav class="topbar-nav" aria-label="Main menu">
      <a href="<?= e(url('index.php')) ?>">Home</a>
      <a href="<?= e(url('login.php')) ?>">Login</a>
      <a class="btn btn-sm" href="<?= e(url('register.php')) ?>">Register</a>
    </nav>
  </div>
</header>
<?php endif; ?>
