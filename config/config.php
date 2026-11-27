<?php
/**
 * config/config.php  -  GLOBAL SETTINGS (owner: Member 1)
 * Change only the values marked EDIT. Never hard-code these values elsewhere.
 */

// ---- EDIT: database server (XAMPP defaults) ----
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');

// Database names (use these constants when you write cross-database queries)
define('DB_MAIN',   'trashtalk_main');
define('DB_ENGAGE', 'trashtalk_engage');

// ---- EDIT: folder name of the project inside htdocs, no trailing slash ----
define('BASE_URL', '/trashtalk');

// Folders
define('ROOT_PATH',          dirname(__DIR__));
define('UPLOAD_REPORTS_DIR', ROOT_PATH . '/uploads/reports/');
define('UPLOAD_PROOF_DIR',   ROOT_PATH . '/uploads/proof/');
define('UPLOAD_REPORTS_URL', BASE_URL . '/uploads/reports/');
define('UPLOAD_PROOF_URL',   BASE_URL . '/uploads/proof/');
define('MAX_UPLOAD_BYTES',   2 * 1024 * 1024);          // 2 MB

// Secret key needed to register an administrator account
define('ADMIN_SECRET_KEY', 'TrashTalk@2026');

// Password reset
define('RESET_TOKEN_MINUTES', 60);       // how long a reset link works
define('RESET_LINK_ON_SCREEN', true);    // true = demo mode: show the link on the page (there is no mail server).
                                         // With a real mail server set this to false and e-mail the link instead.

// Points rules (change here only)
define('POINTS_PER_REPORT', 10);   // admin approves / completes a report
define('POINTS_PER_EVENT',  20);   // citizen marked "attended" at a clean-up event

// Lists and paging
define('ITEMS_PER_PAGE', 10);

// Allowed report statuses (must match the ENUM in waste_reports.status)
const REPORT_STATUSES = ['Pending', 'Assigned', 'In Progress', 'Completed', 'Rejected'];

// Roles used in $_SESSION['role']
const ROLE_USER      = 'user';        // citizen
const ROLE_ADMIN     = 'admin';
const ROLE_COLLECTOR = 'collector';

date_default_timezone_set('Asia/Dhaka');
