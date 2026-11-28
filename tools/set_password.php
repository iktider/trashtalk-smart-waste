<?php
/**
 * tools/set_password.php  -  CHANGE A PASSWORD FROM THE COMMAND LINE   (owner: Member 1)
 *
 * There is no screen for changing the admin password or the demo accounts, so use this before the demo:
 *     C:\xampp\php\php.exe tools\set_password.php admin     admin               "MyNewPass123"
 *     C:\xampp\php\php.exe tools\set_password.php user      demo@trashtalk.test "MyNewPass123"
 *     C:\xampp\php\php.exe tools\set_password.php collector 01700000000         "MyNewPass123"
 *                                                   ^role   ^login (username / email / phone)   ^new password
 * The password must follow the normal rule: at least 8 characters with a letter and a number.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run this file from the command line.'); }
require_once __DIR__ . '/../includes/auth.php';

if ($argc !== 4) { fwrite(STDERR, "Usage: php tools/set_password.php <admin|user|collector> <username|email|phone> <new password>\n"); exit(2); }
[, $role, $login, $password] = $argv;

$map = [
    'admin'     => ['admins',     'username'],
    'user'      => ['users',      'email'],
    'collector' => ['collectors', 'phone'],
];
if (!isset($map[$role])) { fwrite(STDERR, "Role must be admin, user or collector.\n"); exit(2); }
if ($errors = validate_new_password($password, $password)) { fwrite(STDERR, implode("\n", $errors) . "\n"); exit(2); }

[$table, $col] = $map[$role];
$st = db_main()->prepare("UPDATE $table SET password_hash = ? WHERE $col = ?");
$st->execute([hash_password($password), $login]);

if ($st->rowCount() === 0) { fwrite(STDERR, "No $role with the login \"$login\" was found (or the password is already the same).\n"); exit(1); }
echo "The password of $role \"$login\" was changed.\n";
