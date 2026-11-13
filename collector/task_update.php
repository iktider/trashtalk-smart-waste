<?php
/**
 * FILE    : collector/task_update.php
 * OWNER   : Member 3
 * WHO     : Collector (logged in)
 * KIND    : action
 * PURPOSE : Collector reports progress.
 * TABLES  : collector_dispatch, waste_reports, report_status_log
 * USES    : report_helper.php, notification_helper.php
 * TODO    :
 *   1. upload_image($_FILES['proof'], UPLOAD_PROOF_DIR, 'proof') -> save in collector_dispatch.proof_photo
 *   2. Call change_report_status(...,'collector',...) and update collector_dispatch.dispatch_status
 *   3. When Completed set availability back to 'available'
 *   4. notify() the citizen and the admin
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_COLLECTOR);
require_once __DIR__ . '/../includes/report_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

// TODO (Member 3): do the work (see the TODO list at the top), then:
flash_set('info', 'Update Task: not implemented yet.');
redirect(dashboard_path(current_role() ?? ROLE_USER));
