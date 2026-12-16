<?php
/**
 * FILE    : admin/collector_toggle.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : action (POST only)
 * PURPOSE : Activate or deactivate a collector.
 * TABLES  : collectors
 * USES    : functions.php csrf_verify(), dispatch_helper.php open_dispatch_count()
 * STATUS  : DONE (Member 3)
 * A collector with open tasks cannot be deactivated: the tasks would stay with somebody who cannot log in.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/dispatch_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

$id = (int)post('collector_id');
$st = db_main()->prepare('SELECT name, status FROM collectors WHERE collector_id = ?');
$st->execute([$id]);
$collector = $st->fetch();

if (!$collector) {
    flash_set('error', 'That collector does not exist.');
} elseif ($collector['status'] === 'active' && ($open = open_dispatch_count($id)) > 0) {
    flash_set('error', $collector['name'] . " still has $open open task(s). Assign them to another collector first.");
} else {
    $new = $collector['status'] === 'active' ? 'inactive' : 'active';
    db_main()->prepare('UPDATE collectors SET status = ? WHERE collector_id = ?')->execute([$new, $id]);
    flash_set('success', $collector['name'] . ' is now ' . $new . '.');
}
redirect('admin/collectors.php');
