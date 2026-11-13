<?php
/**
 * includes/notification_helper.php  -  NOTIFICATIONS (owner: Member 4)
 * Everyone calls notify() when something happens. Member 4 builds the screens.
 */
require_once __DIR__ . '/../config/database.php';

/**
 * Send an in-app notification.
 * @param string $userType 'user' | 'admin' | 'collector'
 * Example: notify($report['user_id'], 'user', 'Your report #12 is now In Progress');
 */
function notify(int $userId, string $userType, string $message): void
{
    db_engage()->prepare('INSERT INTO notifications (user_id, user_type, message) VALUES (?, ?, ?)')
               ->execute([$userId, $userType, function_exists("mb_substr") ? mb_substr($message, 0, 255) : substr($message, 0, 255)]);
}

function unread_count(int $userId, string $userType): int
{
    $st = db_engage()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = ? AND is_read = 0');
    $st->execute([$userId, $userType]);
    return (int)$st->fetchColumn();
}
