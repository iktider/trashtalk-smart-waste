<?php
/**
 * FILE    : admin/waste_types.php
 * OWNER   : Member 1
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Add, edit and delete waste types (Plastic, Degradable, Recyclable ...).
 * TABLES  : waste_types
 * USES    : functions.php
 * TODO    :
 *   1. List + add + edit type_name and handling_note + delete
 *   2. Block deleting a type that is already used
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Manage Waste Types';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Manage Waste Types</h1>
<div class="card todo">
  <strong>TODO (Member 1):</strong> build this page. See the TODO list at the top of <code>admin/waste_types.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
