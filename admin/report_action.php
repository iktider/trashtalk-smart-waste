<?php
/**
 * FILE    : admin/report_action.php
 * OWNER   : Member 2
 * WHO     : Administrator (logged in)
 * KIND    : action
 * PURPOSE : Handles admin actions on a report.
 * TABLES  : waste_reports, report_status_log
 * USES    : report_helper.php, rewards_helper.php, notification_helper.php
 * TODO    :
 *   1. status change: change_report_status(...) + notify the citizen
 *   2. verify: only if status = Completed and points_awarded = 0 -> add_points($userId, POINTS_PER_REPORT, 'report', $reportId); then UPDATE points_awarded; notify the citizen
 *   3. reject: change_report_status(..., 'Rejected', ...) with a reason
 *   4. delete: delete the photo file from uploads/reports/ and the report row
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/report_helper.php';
require_once __DIR__ . '/../includes/rewards_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

// TODO (Member 2): do the work (see the TODO list at the top), then:
flash_set('info', 'Report Actions: not implemented yet.');
redirect(dashboard_path(current_role() ?? ROLE_USER));
