<?php
/**
 * FILE    : includes/notification_helper.php
 * OWNER   : Member 4
 * PURPOSE : Store and count in-app notifications for every logged-in role.
 * TABLES  : trashtalk_engage.notifications
 * USES    : config/database.php
 * TODO    :
 *   1. Insert notifications using notify().
 *   2. Count unread notifications for the exact user ID and role.
 */
require_once __DIR__ . '/../config/database.php';

/** Store a short notification for a citizen, administrator or collector. */
function notify(int $userId, string $userType, string $message): void
{
    if ($userId <= 0 || !in_array($userType, ['user', 'admin', 'collector'], true)) {
        return;
    }

    $message = function_exists('mb_substr')
        ? mb_substr($message, 0, 255, 'UTF-8')
        : substr($message, 0, 255);

    try {
        db_engage()->prepare(
            'INSERT INTO notifications (user_id, user_type, message) VALUES (?, ?, ?)'
        )->execute([$userId, $userType, $message]);
    } catch (Throwable $exception) {
        // Notifications must not turn a successfully saved report, dispatch or
        // redemption into an apparent failure. Keep the detail in the PHP log.
        error_log('TrashTalk notification insert failed: ' . $exception->getMessage());
    }
}

/** Count unread notifications belonging to one account and role. */
function unread_count(int $userId, string $userType): int
{
    if ($userId <= 0 || !in_array($userType, ['user', 'admin', 'collector'], true)) {
        return 0;
    }

    $statement = db_engage()->prepare(
        'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = ? AND is_read = 0'
    );
    $statement->execute([$userId, $userType]);

    return (int) $statement->fetchColumn();
}
