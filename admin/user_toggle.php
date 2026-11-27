<?php
/**
 * FILE    : admin/user_toggle.php
 * OWNER   : Member 1
 * WHO     : Administrator (logged in)
 * KIND    : action (POST only)
 * PURPOSE : Activate or deactivate one citizen. A deactivated citizen cannot log in, and a citizen who is
 *           already logged in is logged out on the next page (see require_login in includes/auth.php).
 * TABLES  : users
 * STATUS  : DONE (Member 1)
 * NEVER delete a user: reports, points and the rewards copy in the other database depend on the row.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

$id = (int)post('user_id');
// Go back to the same filtered list, but only to our own users page (no open redirect).
$return = post('return');
if (!preg_match('#^admin/users\.php(\?[A-Za-z0-9=&%_.+\-]*)?$#', $return)) {
    $return = 'admin/users.php';
}

$pdo = db_main();
$st  = $pdo->prepare('SELECT name, status FROM users WHERE user_id = ?');
$st->execute([$id]);
$user = $st->fetch();

if (!$user) {
    flash_set('error', 'That citizen does not exist.');
} else {
    $new = $user['status'] === 'active' ? 'inactive' : 'active';
    $pdo->prepare('UPDATE users SET status = ? WHERE user_id = ?')->execute([$new, $id]);
    flash_set('success', $user['name'] . ' is now ' . $new . '.');
}
redirect($return);
