<?php
/**
 * FILE    : api/notifications.php
 * OWNER   : Member 4
 * WHO     : Any logged-in person
 * KIND    : JSON API
 * PURPOSE : Return unread count for the navbar and support marking notifications read.
 * TABLES  : trashtalk_engage.notifications
 * USES    : notification_helper.php
 * TODO    :
 *   1. GET returns the unread count for the current account and role.
 *   2. POST with CSRF protection marks one or all owned notifications as read.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/notification_helper.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo json_encode(
            ['count' => unread_count(current_id(), current_role())],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $action = post('action');
        $pdo = db_engage();

        if ($action === 'read_all') {
            $statement = $pdo->prepare(
                'UPDATE notifications SET is_read = 1 WHERE user_id = ? AND user_type = ?'
            );
            $statement->execute([current_id(), current_role()]);
        } elseif ($action === 'read_one') {
            $notificationId = (int) post('notification_id');
            if ($notificationId <= 0) {
                http_response_code(400);
                echo json_encode(['error' => 'A valid notification ID is required.']);
                exit;
            }

            $statement = $pdo->prepare(
                'UPDATE notifications
                    SET is_read = 1
                  WHERE notification_id = ? AND user_id = ? AND user_type = ?'
            );
            $statement->execute([$notificationId, current_id(), current_role()]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid notification action.']);
            exit;
        }

        echo json_encode(
            [
                'success' => true,
                'count' => unread_count(current_id(), current_role()),
            ],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }

    header('Allow: GET, POST');
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
} catch (Throwable $exception) {
    error_log('TrashTalk notifications API error: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load notifications.']);
}
