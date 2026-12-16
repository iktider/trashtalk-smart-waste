<?php
/**
 * FILE    : api/chart_data.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : api
 * PURPOSE : JSON feed for the analytics charts.
 * TABLES  : waste_reports, areas, waste_types, users, report_status_log
 * STATUS  : DONE (Member 3)
 *
 * ?chart=status|type|area|monthly|avg_time|top_users   ->  {"labels": [...], "values": [...]}
 *   type      also sends "colors" (the lid colour of each waste type)
 *   avg_time  sends hours from report to first completion per waste type, and "average" over all of them
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

header('Content-Type: application/json');

$pdo  = db_main();
$out  = ['labels' => [], 'values' => []];
$rows = [];
// Time from the report to the first "Completed" row in its timeline.
$timesSql = "SELECT r.type_id, TIMESTAMPDIFF(MINUTE, r.created_at, MIN(l.changed_at)) / 60 AS hours
             FROM waste_reports r
             JOIN report_status_log l ON l.report_id = r.report_id AND l.new_status = 'Completed'
             WHERE r.status = 'Completed'
             GROUP BY r.report_id, r.type_id, r.created_at";

switch (get('chart')) {
    case 'status':
        $counts = $pdo->query('SELECT status, COUNT(*) FROM waste_reports GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach (REPORT_STATUSES as $s) $rows[$s] = (int)($counts[$s] ?? 0);
        break;

    case 'type':
        $rows = $pdo->query('SELECT t.type_name, COUNT(r.report_id) AS n FROM waste_types t
                             LEFT JOIN waste_reports r ON r.type_id = t.type_id
                             GROUP BY t.type_id, t.type_name ORDER BY n DESC, t.type_name')->fetchAll(PDO::FETCH_KEY_PAIR);
        $out['colors'] = array_map('waste_color', array_map('strval', array_keys($rows)));
        break;

    case 'area':
        $rows = $pdo->query('SELECT a.area_name, COUNT(r.report_id) AS n FROM areas a
                             LEFT JOIN waste_reports r ON r.area_id = a.area_id
                             GROUP BY a.area_id, a.area_name ORDER BY n DESC, a.area_name')->fetchAll(PDO::FETCH_KEY_PAIR);
        break;

    case 'monthly':                                             // the last 12 months, empty months included
        $counts = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) FROM waste_reports
                               WHERE created_at >= DATE_FORMAT(CURDATE() - INTERVAL 11 MONTH, '%Y-%m-01') GROUP BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);
        $first = new DateTime('first day of this month');
        for ($i = 11; $i >= 0; $i--) {
            $month = (clone $first)->modify("-$i months");
            $rows[$month->format('M Y')] = (int)($counts[$month->format('Y-m')] ?? 0);
        }
        break;

    case 'avg_time':
        $sql  = "SELECT t.type_name, ROUND(AVG(x.hours), 1) AS h FROM ($timesSql) x
                 JOIN waste_types t ON t.type_id = x.type_id GROUP BY t.type_id, t.type_name ORDER BY h DESC";
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR);
        $sql  = "SELECT ROUND(AVG(x.hours), 1) FROM ($timesSql) x";
        $average = $pdo->query($sql)->fetchColumn();
        $out['average'] = $average === null ? null : (float)$average;
        break;

    case 'top_users':
        foreach ($pdo->query('SELECT u.name, COUNT(*) AS n FROM waste_reports r JOIN users u ON u.user_id = r.user_id
                              GROUP BY u.user_id, u.name ORDER BY n DESC, u.name LIMIT 5')->fetchAll() as $r) {
            $out['labels'][] = $r['name'];                      // two citizens can have the same name, so no key => value list here
            $out['values'][] = (int)$r['n'];
        }
        break;

    default:
        http_response_code(400);
        exit(json_encode(['error' => 'Unknown chart']));
}

foreach ($rows as $label => $value) {
    $out['labels'][] = (string)$label;
    $out['values'][] = (float)$value;
}
echo json_encode($out);
