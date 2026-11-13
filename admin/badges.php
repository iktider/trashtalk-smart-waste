<?php
/**
 * FILE    : admin/badges.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin manages badge definitions.
 * TABLES  : badges
 * USES    : -
 * TODO    :
 *   1. List + add + edit + delete (badge_name, criteria, points_required)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Manage Badges';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Manage Badges</h1>
<div class="card todo">
  <strong>TODO (Member 4):</strong> build this page. See the TODO list at the top of <code>admin/badges.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
