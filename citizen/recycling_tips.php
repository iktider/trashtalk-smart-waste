<?php
/**
 * FILE    : citizen/recycling_tips.php
 * OWNER   : Member 1
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Read recycling tips added by the admin.
 * TABLES  : trashtalk_engage.recycling_tips
 * USES    : functions.php
 * TODO    :
 *   1. Load tips from the engage database grouped by category
 *   2. Search box (title / content)
 *   3. Show the cards in the same style as the home page tips
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);

$pageTitle = 'Recycling Tips';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Recycling Tips</h1>
<div class="card todo">
  <strong>TODO (Member 1):</strong> build this page. See the TODO list at the top of <code>citizen/recycling_tips.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
