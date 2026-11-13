<?php
/**
 * FILE    : admin/assign_collector.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin manually assigns or reassigns a collector.
 * TABLES  : waste_reports, collectors, collector_waste_types, collector_dispatch
 * USES    : dispatch_helper.php
 * TODO    :
 *   1. Show the report (type + area)
 *   2. List collectors that match the type and area first, then all others
 *   3. On POST call dispatch_report($id,'manual',$collectorId); the old dispatch becomes 'Reassigned'
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/dispatch_helper.php';

$pageTitle = 'Assign Collector';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Assign Collector</h1>
<div class="card todo">
  <strong>TODO (Member 3):</strong> build this page. See the TODO list at the top of <code>admin/assign_collector.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
