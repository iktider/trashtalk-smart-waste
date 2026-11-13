<?php
/**
 * FILE    : admin/reward_items.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin manages the reward catalog.
 * TABLES  : reward_items
 * USES    : -
 * TODO    :
 *   1. List + add + edit + delete (title, description, points cost, stock, status)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Manage Reward Items';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Manage Reward Items</h1>
<div class="card todo">
  <strong>TODO (Member 4):</strong> build this page. See the TODO list at the top of <code>admin/reward_items.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
