<?php
/**
 * dev_login.php  -  DEVELOPMENT SHORTCUT (owner: Member 1)
 * Lets you open pages before the real login.php is finished.
 *     http://localhost/trashtalk/dev_login.php?role=user       (citizen id 1)
 *     http://localhost/trashtalk/dev_login.php?role=admin
 *     http://localhost/trashtalk/dev_login.php?role=collector
 * Works only from localhost. DELETE THIS FILE BEFORE THE FINAL DEMO.
 */
require_once __DIR__ . '/includes/auth.php';

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('localhost only'); }

$role = $_GET['role'] ?? ROLE_USER;
$id   = max(1, (int)($_GET['id'] ?? 1));
if (!in_array($role, [ROLE_USER, ROLE_ADMIN, ROLE_COLLECTOR], true)) exit('role must be user, admin or collector');

login_session($role, $id, ucfirst($role) . ' (dev)');
redirect(dashboard_path($role));
