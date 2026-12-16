<?php
/**
 * FILE    : api/notifications.php
 * OWNER   : Member 4
 * WHO     : Any logged-in person
 * KIND    : api
 * PURPOSE : JSON unread count used by the navbar badge.
 * TABLES  : notifications
 * USES    : notification_helper.php
 * STATUS  : DONE (Member 4)
 *
 * GET   -> {"count": n} for the logged-in person
 * POST (with csrf, optional notification_id) -> marks one or all as read, then the same answer
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/notification_helper.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)post('notification_id');
    db_engage()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND user_type = ? AND (? = 0 OR notification_id = ?)')
               ->execute([current_id(), current_role(), $id, $id]);
}
echo json_encode(['count' => unread_count(current_id(), (string)current_role())]);
