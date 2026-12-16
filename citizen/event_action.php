<?php
/**
 * FILE    : citizen/event_action.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : POST action
 * PURPOSE : Register for or cancel a community clean-up event.
 * TABLES  : trashtalk_engage.cleanup_events, event_participants, notifications
 * USES    : notification_helper.php
 * TODO    :
 *   1. Allow joining only future events that have available capacity.
 *   2. Prevent duplicate registrations and prevent cancelling after attendance.
 *   3. Notify the citizen after a successful registration change.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('POST only');
}
csrf_verify();

$eventId = (int) post('event_id');
$action = post('action');
$userId = current_id();
$pdo = db_engage();
$message = '';

try {
    if ($eventId <= 0) {
        throw new RuntimeException('Choose a valid event.');
    }

    // Locking the event row serializes registrations and protects the capacity check.
    $pdo->beginTransaction();
    $eventStatement = $pdo->prepare(
        'SELECT event_id, title, event_date, max_volunteers
           FROM cleanup_events
          WHERE event_id = ? FOR UPDATE'
    );
    $eventStatement->execute([$eventId]);
    $event = $eventStatement->fetch();

    if (!$event) {
        throw new RuntimeException('Event not found.');
    }

    if ($action === 'join') {
        if (strtotime($event['event_date']) <= time()) {
            throw new RuntimeException('This event has already started.');
        }

        $existingStatement = $pdo->prepare(
            'SELECT 1 FROM event_participants WHERE event_id = ? AND user_id = ?'
        );
        $existingStatement->execute([$eventId, $userId]);
        if ($existingStatement->fetchColumn()) {
            throw new RuntimeException('You have already joined this event.');
        }

        $countStatement = $pdo->prepare(
            'SELECT COUNT(*) FROM event_participants WHERE event_id = ?'
        );
        $countStatement->execute([$eventId]);
        if ((int) $countStatement->fetchColumn() >= (int) $event['max_volunteers']) {
            throw new RuntimeException('This event is full.');
        }

        $pdo->prepare(
            'INSERT INTO event_participants (event_id, user_id) VALUES (?, ?)'
        )->execute([$eventId, $userId]);
        $message = 'You joined the event: ' . $event['title'] . '.';
    } elseif ($action === 'cancel') {
        if (strtotime($event['event_date']) <= time()) {
            throw new RuntimeException('You can no longer cancel this event.');
        }

        $deleteStatement = $pdo->prepare(
            'DELETE FROM event_participants
              WHERE event_id = ? AND user_id = ? AND attended = 0'
        );
        $deleteStatement->execute([$eventId, $userId]);

        if ($deleteStatement->rowCount() !== 1) {
            throw new RuntimeException('Registration not found or attendance has already been recorded.');
        }

        $message = 'You cancelled your registration for: ' . $event['title'] . '.';
    } else {
        throw new RuntimeException('Invalid event action.');
    }

    $pdo->commit();

    try {
        notify($userId, 'user', $message);
    } catch (Throwable $notificationError) {
        error_log('TrashTalk event notification failed: ' . $notificationError->getMessage());
    }

    flash_set('success', $message);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    flash_set(
        'error',
        $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'Could not update your event registration. Please try again.'
    );
}

redirect('citizen/events.php');
