<?php
/**
 * FILE    : admin/reports.php
 * OWNER   : Member 2
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin list of every report with filters.
 * TABLES  : waste_reports, users, areas, waste_types, collectors
 * USES    : functions.php paginate()
 * TODO    :
 *   1. Filters: status, waste type, area, date range, keyword (location, citizen name)
 *   2. Pagination
 *   3. Columns: id, citizen, area, type, status, collector, date, link to report_view.php
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'All Reports';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>All Reports</h1>
<div class="card todo">
  <strong>TODO (Member 2):</strong> build this page. See the TODO list at the top of <code>admin/reports.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
