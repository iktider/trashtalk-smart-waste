<?php
/**
 * FILE    : admin/collector_form.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Create or edit a collector account.
 * TABLES  : collectors, collector_waste_types
 * USES    : auth.php hash_password()
 * TODO    :
 *   1. Fields: name, phone (unique, used to log in), area, vehicle type, password (hash it), status
 *   2. Checkboxes for the waste types the collector handles -> rewrite collector_waste_types rows
 *   3. Edit mode: ?id=... loads the data; empty password = keep the old one
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Add / Edit Collector';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Add / Edit Collector</h1>
<div class="card todo">
  <strong>TODO (Member 3):</strong> build this page. See the TODO list at the top of <code>admin/collector_form.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
