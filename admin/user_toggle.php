<?php
/**
 * FILE    : admin/user_toggle.php
 * OWNER   : Member 1
 * WHO     : Administrator (logged in)
 * KIND    : action
 * PURPOSE : Activate or deactivate one citizen.
 * TABLES  : users
 * USES    : functions.php csrf_verify()
 * TODO    :
 *   1. Verify CSRF, read user_id, flip status active/inactive
 *   2. NEVER delete users (it would break reports and rewards); deactivate instead
 *   3. Redirect back with a flash message
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

// TODO (Member 1): do the work (see the TODO list at the top), then:
flash_set('info', 'Toggle User Status: not implemented yet.');
redirect(dashboard_path(current_role() ?? ROLE_USER));
