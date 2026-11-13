<?php
/**
 * FILE    : logout.php
 * OWNER   : Member 1
 * WHO     : Any logged-in person
 * KIND    : action
 * PURPOSE : Ends the session.
 * TABLES  : (none)
 * USES    : auth.php
 * TODO    :
 *   1. Call logout_session() then redirect to login.php
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

// TODO (Member 1): do the work (see the TODO list at the top), then:
flash_set('info', 'Logout: not implemented yet.');
redirect(dashboard_path(current_role() ?? ROLE_USER));
