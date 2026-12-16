<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in() || current_role() !== ROLE_ADMIN) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $main = db_main();

    // 1. Reports by status
    $statusRows = $main->query("
        SELECT status, COUNT(*) AS total
        FROM waste_reports
        GROUP BY status
        ORDER BY total DESC
    ")->fetchAll();

    // 2. Reports by area
    $areaRows = $main->query("
        SELECT COALESCE(a.area_name, 'Unassigned') AS label, COUNT(r.report_id) AS total
        FROM waste_reports r
        LEFT JOIN areas a ON r.area_id = a.area_id
        GROUP BY r.area_id, a.area_name
        ORDER BY total DESC
        LIMIT 10
    ")->fetchAll();

    // 3. Reports by waste type
    $typeRows = $main->query("
        SELECT COALESCE(wt.type_name, 'Other') AS label, COUNT(r.report_id) AS total
        FROM waste_reports r
        LEFT JOIN waste_types wt ON r.type_id = wt.type_id
        GROUP BY r.type_id, wt.type_name
        ORDER BY total DESC
    ")->fetchAll();

    // 4. Collector completed tasks
    $collectorRows = $main->query("
        SELECT c.name AS label,
               SUM(CASE WHEN r.status = 'Completed' THEN 1 ELSE 0 END) AS completed_count,
               COUNT(cd.dispatch_id) AS total_dispatched
        FROM collectors c
        LEFT JOIN collector_dispatch cd ON c.collector_id = cd.collector_id AND cd.dispatch_status != 'Reassigned'
        LEFT JOIN waste_reports r ON cd.report_id = r.report_id
        GROUP BY c.collector_id, c.name
        ORDER BY completed_count DESC, total_dispatched DESC
        LIMIT 8
    ")->fetchAll();

    // 5. Daily reports trend (last 7 days)
    $dailyRows = $main->query("
        SELECT DATE(created_at) AS day_date, COUNT(*) AS total
        FROM waste_reports
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(created_at)
        ORDER BY day_date ASC
    ")->fetchAll();

    // Optional engagement summary from db_engage if available
    $engageSummary = [
        'total_points_awarded' => 0,
        'total_feedback' => 0
    ];
    if (function_exists('db_engage')) {
        try {
            $eng = db_engage();
            $ptTbl = $eng->query("SHOW TABLES LIKE 'reward_points'")->fetchColumn();
            if ($ptTbl) {
                $engageSummary['total_points_awarded'] = (int)$eng->query("
                    SELECT COALESCE(SUM(points), 0) FROM reward_points WHERE points > 0
                ")->fetchColumn();
            }
            $fbTbl = $eng->query("SHOW TABLES LIKE 'feedback'")->fetchColumn();
            if ($fbTbl) {
                $engageSummary['total_feedback'] = (int)$eng->query("
                    SELECT COUNT(*) FROM feedback
                ")->fetchColumn();
            }
        } catch (Throwable $ignore) {
            // Keep default engagement summary if table differs
        }
    }

    echo json_encode([
        'ok' => true,
        'by_status' => $statusRows,
        'by_area' => $areaRows,
        'by_type' => $typeRows,
        'by_collector' => $collectorRows,
        'daily_trend' => $dailyRows,
        'engagement' => $engageSummary
    ]);
} catch (Throwable $ex) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load analytics data']);
}
