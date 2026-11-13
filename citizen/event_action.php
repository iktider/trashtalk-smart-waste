<?php
/**
 * FILE    : citizen/event_action.php
 * OWNER   : Member 4
 * WHO     : Citizen (logged in)
 * KIND    : action
 * PURPOSE : Join or leave an event.
 * TABLES  : event_participants
 * USES    : notification_helper.php
 * TODO    :
 *   1. join: event must be in the future and not full, one row per citizen
 *   2. cancel: only before the event date
 *   3. notify() the citizen
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_USER);
require_once __DIR__ . '/../includes/notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

// TODO (Member 4): do the work (see the TODO list at the top), then:
flash_set('info', 'Join / Cancel Event: not implemented yet.');
redirect(dashboard_path(current_role() ?? ROLE_USER));
