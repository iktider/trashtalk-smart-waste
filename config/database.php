<?php
/**
 * config/database.php  -  DATABASE CONNECTIONS (owner: Member 1)
 *
 * db_main()   -> PDO connected to trashtalk_main
 * db_engage() -> PDO connected to trashtalk_engage
 *
 * RULE FOR CROSS-DATABASE WORK
 * Both databases live on the same MySQL server, so one connection can reach both
 * if you write the database name in front of the table:
 *      SELECT u.name, p.points
 *      FROM   trashtalk_main.users u
 *      JOIN   trashtalk_engage.points_ledger p ON p.user_id = u.user_id
 * When ONE transaction must change tables in BOTH databases, use db_main() and
 * qualified names (see add_points() in includes/rewards_helper.php).
 *
 * NEVER write to trashtalk_engage.rewards. Only the triggers write there.
 */
require_once __DIR__ . '/config.php';

function db_connect(string $dbName): PDO
{
    static $pool = [];
    if (!isset($pool[$dbName])) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . $dbName . ';charset=utf8mb4';
        $pool[$dbName] = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            // Same clock as PHP (Asia/Dhaka), so NOW() and the event dates agree on every computer.
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+06:00'",
        ]);
    }
    return $pool[$dbName];
}

function db_main(): PDO   { return db_connect(DB_MAIN); }
function db_engage(): PDO { return db_connect(DB_ENGAGE); }
