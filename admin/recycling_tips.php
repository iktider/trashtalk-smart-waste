<?php
/**
 * FILE    : admin/recycling_tips.php
 * OWNER   : Member 1
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin writes the tips citizens see.
 * TABLES  : trashtalk_engage.recycling_tips
 * USES    : functions.php
 * TODO    :
 *   1. List + add + edit + delete tips (category, title, content)
 *   2. created_by = current_id() (the admin)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Manage Recycling Tips';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Manage Recycling Tips</h1>
<div class="card todo">
  <strong>TODO (Member 1):</strong> build this page. See the TODO list at the top of <code>admin/recycling_tips.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
