<?php
/**
 * FILE    : admin/areas.php
 * OWNER   : Member 1
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Add, rename and delete city areas.
 * TABLES  : areas
 * USES    : functions.php
 * TODO    :
 *   1. List areas + add form + edit + delete
 *   2. Block deleting an area that is used by reports, collectors, events or schedules (show a message)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Manage Areas';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Manage Areas</h1>
<div class="card todo">
  <strong>TODO (Member 1):</strong> build this page. See the TODO list at the top of <code>admin/areas.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
