<?php
/**
 * FILE    : api/notifications.php
 * OWNER   : Member 4
 * WHO     : Any logged-in person
 * KIND    : api
 * PURPOSE : JSON unread count used by the navbar badge.
 * TABLES  : notifications
 * USES    : notification_helper.php
 * TODO    :
 *   1. GET returns {"count": n} for the logged-in person
 *   2. POST with csrf marks notifications as read
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/notification_helper.php';

header('Content-Type: application/json');

// TODO (Member 4): build the JSON answer (see the TODO list at the top).
echo json_encode(['todo' => 'Notifications API not implemented yet']);
