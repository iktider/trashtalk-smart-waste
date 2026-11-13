<?php
/**
 * FILE    : citizen/feedback_save.php
 * OWNER   : Member 2
 * WHO     : Citizen (logged in)
 * KIND    : action
 * PURPOSE : Store the rating of a completed report.
 * TABLES  : report_feedback
 * USES    : functions.php csrf_verify()
 * TODO    :
 *   1. Check the report is Completed, belongs to the citizen, and has no feedback yet
 *   2. INSERT into report_feedback (rating 1-5, comment)
 *   3. Redirect back with a flash message
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

// TODO (Member 2): do the work (see the TODO list at the top), then:
flash_set('info', 'Save Feedback: not implemented yet.');
redirect(dashboard_path(current_role() ?? ROLE_USER));
