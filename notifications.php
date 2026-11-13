<?php
/**
 * FILE    : notifications.php
 * OWNER   : Member 4
 * WHO     : Any logged-in person
 * KIND    : page
 * PURPOSE : Notification list for every role (citizen, admin, collector).
 * TABLES  : notifications
 * USES    : notification_helper.php
 * TODO    :
 *   1. Show notifications of current_id() and current_role(), newest first
 *   2. Mark one or all as read
 *   3. Unread rows highlighted
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/notification_helper.php';

$pageTitle = 'Notifications';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Notifications</h1>
<div class="card todo">
  <strong>TODO (Member 4):</strong> build this page. See the TODO list at the top of <code>notifications.php</code>.
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
