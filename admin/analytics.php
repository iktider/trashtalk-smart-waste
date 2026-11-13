<?php
/**
 * FILE    : admin/analytics.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Charts for the administrator.
 * TABLES  : (via api/chart_data.php)
 * USES    : assets/js/charts.js
 * TODO    :
 *   1. Draw the charts with plain JavaScript only (HTML <canvas> or SVG, or CSS bars). No chart libraries, no CDN files
 *   2. Charts: reports by status, by waste type, by area, monthly trend
 *   3. Number cards: average resolution time, top 5 contributors
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Analytics';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Analytics</h1>
<div class="card todo">
  <strong>TODO (Member 3):</strong> build this page. See the TODO list at the top of <code>admin/analytics.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
