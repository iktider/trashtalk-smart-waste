<?php
/**
 * FILE    : admin/collector_toggle.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : action
 * PURPOSE : Activate or deactivate a collector.
 * TABLES  : collectors
 * USES    : functions.php csrf_verify()
 * TODO    :
 *   1. Flip status active/inactive and redirect back
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

// TODO (Member 3): do the work (see the TODO list at the top), then:
flash_set('info', 'Toggle Collector Status: not implemented yet.');
redirect(dashboard_path(current_role() ?? ROLE_USER));
