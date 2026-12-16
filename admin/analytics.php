<?php
/**
 * FILE    : admin/analytics.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Charts for the administrator: by status, by waste type, by area, monthly trend,
 *           average resolution time and the top 5 contributors.
 * TABLES  : (via api/chart_data.php)
 * USES    : assets/js/charts.js (plain JavaScript, no chart library)
 * STATUS  : DONE (Member 3)
 * Each  <div data-chart="name" data-kind="bars|columns">  is filled by charts.js.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Analytics';
$extraCss  = ['dispatch.css'];
$extraJs   = ['charts.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Analytics</h1><p>Counted live from all reports.</p></div></div>

<div class="chart-grid">
  <section class="card wide">
    <h2>Reports per month</h2>
    <div data-chart="monthly" data-kind="columns" data-unit="reports"></div>
  </section>
  <section class="card">
    <h2>Average resolution time</h2>
    <p class="figure" id="avg-time">-</p>
    <p class="muted">From the report to the finished cleanup, by waste type.</p>
    <div data-chart="avg_time" data-kind="bars" data-unit="hours"></div>
  </section>
  <section class="card">
    <h2>Reports by status</h2>
    <div data-chart="status" data-kind="bars" data-unit="reports"></div>
  </section>
  <section class="card">
    <h2>Reports by waste type</h2>
    <div data-chart="type" data-kind="bars" data-unit="reports"></div>
  </section>
  <section class="card">
    <h2>Reports by area</h2>
    <div data-chart="area" data-kind="bars" data-unit="reports"></div>
  </section>
  <section class="card">
    <h2>Top 5 contributors</h2>
    <p class="muted">Citizens with the most reports.</p>
    <div data-chart="top_users" data-kind="bars" data-unit="reports"></div>
  </section>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
