<?php
/**
 * FILE    : collector/profile.php
 * OWNER   : Member 3
 * WHO     : Collector (logged in)
 * KIND    : page
 * PURPOSE : Collector edits own details.
 * TABLES  : collectors
 * USES    : auth.php
 * TODO    :
 *   1. Change vehicle type, availability and password (ask the current password)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_COLLECTOR);

$pageTitle = 'Collector Profile';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Collector Profile</h1>
<div class="card todo">
  <strong>TODO (Member 3):</strong> build this page. See the TODO list at the top of <code>collector/profile.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
