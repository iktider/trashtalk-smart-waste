<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_ADMIN);
$extraCss = ['dispatch.css'];
$extraJs = ['charts.js'];

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <div class="page-head">
        <h2>Waste &amp; Dispatch Analytics</h2>
        <a href="dashboard.php" class="btn btn-sm">Back to Dashboard</a>
    </div>

    <div class="kpi-grid" id="analytics-engagement-kpis">
        <div class="kpi-card">
            <span class="kpi-label">Total Reward Points</span>
            <strong class="kpi-val" id="kpi-points">0</strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Citizen Feedback Count</span>
            <strong class="kpi-val" id="kpi-feedback">0</strong>
        </div>
    </div>

    <div class="chart-grid">
        <div class="chart-card">
            <h3>Reports by Area</h3>
            <canvas id="chart-by-area" width="460" height="240"></canvas>
        </div>

        <div class="chart-card">
            <h3>Reports by Waste Type</h3>
            <canvas id="chart-by-type" width="460" height="240"></canvas>
        </div>

        <div class="chart-card">
            <h3>Reports by Status</h3>
            <canvas id="chart-by-status" width="460" height="240"></canvas>
        </div>

        <div class="chart-card">
            <h3>Collector Task Completion</h3>
            <canvas id="chart-by-collector" width="460" height="240"></canvas>
        </div>

        <div class="chart-card chart-card-wide">
            <h3>Last 7 Days Report Trend</h3>
            <canvas id="chart-daily-trend" width="940" height="240"></canvas>
        </div>
    </div>

    <div id="analytics-fallback-msg" class="alert alert-danger" style="display:none;"></div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
