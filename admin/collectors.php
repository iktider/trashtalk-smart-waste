<?php
/**
 * FILE    : admin/collectors.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : List and search collectors.
 * TABLES  : collectors, collector_waste_types, waste_types, areas
 * USES    : functions.php paginate()
 * TODO    :
 *   1. Columns: name, phone, area, vehicle, waste types handled, availability, status, open tasks
 *   2. Buttons: edit (collector_form.php), activate/deactivate (collector_toggle.php)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Manage Collectors';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Manage Collectors</h1>
<div class="card todo">
  <strong>TODO (Member 3):</strong> build this page. See the TODO list at the top of <code>admin/collectors.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
