<?php
/**
 * FILE    : citizen/report_list.php
 * OWNER   : Member 2
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : All reports of the logged-in citizen.
 * TABLES  : waste_reports, areas, waste_types
 * USES    : functions.php paginate()
 * TODO    :
 *   1. Filters: status, waste type, date range, keyword in location
 *   2. Pagination with paginate() and pagination_links()
 *   3. Each row links to report_view.php?id=...
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);

$pageTitle = 'My Reports';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>My Reports</h1>
<div class="card todo">
  <strong>TODO (Member 2):</strong> build this page. See the TODO list at the top of <code>citizen/report_list.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
