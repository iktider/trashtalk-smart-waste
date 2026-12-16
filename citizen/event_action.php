<?php
/**
 * FILE    : citizen/event_action.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : action (POST only)
 * PURPOSE : Join or leave an event.
 * TABLES  : event_participants, cleanup_events
 * USES    : notification_helper.php
 * STATUS  : DONE (Member 4)
 *
 * The event row is locked while the places are counted, so two citizens cannot take the last place together.
 * A citizen who is already marked as attended cannot leave (leaving and joining again would give the points twice).
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

$id     = (int)post('event_id');
$action = post('action');
$me     = current_id();
$pdo    = db_engage();
$error  = '';

$pdo->beginTransaction();
try {
    $st = $pdo->prepare('SELECT title, event_date, max_volunteers, event_date > NOW() AS upcoming FROM cleanup_events WHERE event_id = ? FOR UPDATE');
    $st->execute([$id]);
    $event = $st->fetch();

    if (!$event) {
        $error = 'That event does not exist any more.';
    } elseif (!$event['upcoming']) {
        $error = 'This event has already started.';
    } elseif ($action === 'join') {
        $st = $pdo->prepare('SELECT COUNT(*) AS joined, COALESCE(SUM(user_id = ?), 0) AS mine FROM event_participants WHERE event_id = ?');
        $st->execute([$me, $id]);
        $now = $st->fetch();
        if ($now['mine'])                                                 $error = 'You already joined this event.';
        elseif ((int)$now['joined'] >= (int)$event['max_volunteers'])     $error = 'This event is full.';
        else $pdo->prepare('INSERT INTO event_participants (event_id, user_id) VALUES (?, ?)')->execute([$id, $me]);
    } elseif ($action === 'cancel') {
        $st = $pdo->prepare('DELETE FROM event_participants WHERE event_id = ? AND user_id = ? AND attended = 0');
        $st->execute([$id, $me]);
        if ($st->rowCount() !== 1) $error = 'You cannot leave this event.';
    } else {
        $error = 'Unknown action.';
    }
    $error === '' ? $pdo->commit() : $pdo->rollBack();
} catch (Throwable $ex) {
    $pdo->rollBack();
    error_log('Event action: ' . $ex->getMessage());
    $error = 'Could not save your choice. Please try again.';
}

if ($error !== '') {
    flash_set('error', $error);
} elseif ($action === 'join') {
    notify($me, ROLE_USER, 'You joined "' . $event['title'] . '" on ' . fmt_date($event['event_date']) . '.');
    flash_set('success', 'You joined "' . $event['title'] . '".');
} else {
    notify($me, ROLE_USER, 'You cancelled your place at "' . $event['title'] . '".');
    flash_set('success', 'You left "' . $event['title'] . '".');
}
redirect('citizen/events.php');
