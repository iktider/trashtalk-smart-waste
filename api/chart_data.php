<?php
/**
 * FILE    : api/chart_data.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : api
 * PURPOSE : JSON feed for the analytics charts.
 * TABLES  : waste_reports, areas, waste_types, users, report_status_log
 * USES    : -
 * TODO    :
 *   1. ?chart=status|type|area|monthly|avg_time|top_users -> return JSON {labels:[], values:[]}
 *   2. Only admins may call it (require_login(ROLE_ADMIN))
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

header('Content-Type: application/json');

// TODO (Member 3): build the JSON answer (see the TODO list at the top).
echo json_encode(['todo' => 'Chart Data not implemented yet']);
