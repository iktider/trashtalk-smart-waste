<?php
/**
 * FILE    : notifications.php
 * OWNER   : Member 4
 * WHO     : Any logged-in person
 * KIND    : page and POST action
 * PURPOSE : List notifications for the current role and mark them as read.
 * TABLES  : trashtalk_engage.notifications
 * USES    : notification_helper.php
 * TODO    :
 *   1. Show the current account's notifications, newest first.
 *   2. Mark one notification or all notifications as read.
 *   3. Highlight unread notifications.
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/notification_helper.php';

$pdo = db_engage();
$userId = current_id();
$userType = current_role();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');

    if ($action === 'read_all') {
        $statement = $pdo->prepare(
            'UPDATE notifications SET is_read = 1 WHERE user_id = ? AND user_type = ?'
        );
        $statement->execute([$userId, $userType]);
        flash_set('success', 'All notifications marked as read.');
    } elseif ($action === 'read_one') {
        $notificationId = (int) post('notification_id');
        if ($notificationId <= 0) {
            flash_set('error', 'Choose a valid notification.');
        } else {
            $statement = $pdo->prepare(
                'UPDATE notifications
                    SET is_read = 1
                  WHERE notification_id = ? AND user_id = ? AND user_type = ?'
            );
            $statement->execute([$notificationId, $userId, $userType]);
            flash_set(
                $statement->rowCount() > 0 ? 'success' : 'info',
                $statement->rowCount() > 0 ? 'Notification marked as read.' : 'That notification is already read or unavailable.'
            );
        }
    } else {
        flash_set('error', 'Invalid notification action.');
    }

    redirect('notifications.php');
}

$statement = $pdo->prepare(
    'SELECT notification_id, message, is_read, created_at
       FROM notifications
      WHERE user_id = ? AND user_type = ?
      ORDER BY created_at DESC, notification_id DESC
      LIMIT 100'
);
$statement->execute([$userId, $userType]);
$notifications = $statement->fetchAll();

$pageTitle = 'Notifications';
$extraCss = ['engage.css'];
$extraJs = ['notifications.js'];
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
  <h1>Notifications</h1>
  <?php if (unread_count($userId, $userType) > 0): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="read_all">
      <button class="btn btn-secondary" type="submit">Mark all as read</button>
    </form>
  <?php endif; ?>
</div>

<div class="notification-list">
  <?php foreach ($notifications as $notification): ?>
    <?php $isUnread = (int) $notification['is_read'] === 0; ?>
    <article class="notification-item <?= $isUnread ? 'unread' : '' ?>">
      <div>
        <p><?= e($notification['message']) ?></p>
        <small><?= e(fmt_date($notification['created_at'])) ?></small>
      </div>
      <?php if ($isUnread): ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="read_one">
          <input type="hidden" name="notification_id" value="<?= e($notification['notification_id']) ?>">
          <button class="btn btn-small btn-secondary" type="submit">Mark read</button>
        </form>
      <?php else: ?>
        <span class="muted">Read</span>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <?php if (!$notifications): ?>
    <p class="engage-card">You have no notifications yet.</p>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
