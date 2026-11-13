<?php
/**
 * FILE    : admin/dispatch_log.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : History of every collector dispatch.
 * TABLES  : collector_dispatch, collectors, waste_reports
 * USES    : functions.php paginate()
 * TODO    :
 *   1. Columns: report, collector, mode (auto/manual), status, proof photo, assigned time
 *   2. Filter by collector and by status
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Dispatch Log';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Dispatch Log</h1>
<div class="card todo">
  <strong>TODO (Member 3):</strong> build this page. See the TODO list at the top of <code>admin/dispatch_log.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
