<?php
/**
 * FILE    : notifications.php
 * OWNER   : Member 4
 * WHO     : Any logged-in person
 * KIND    : page
 * PURPOSE : Notification list for every role (citizen, admin, collector), newest first.
 * TABLES  : notifications
 * USES    : notification_helper.php, functions.php paginate()
 * STATUS  : DONE (Member 4)
 */
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/notification_helper.php';

$pdo = db_engage();
$who = [current_id(), current_role()];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)post('notification_id');
    if ($id > 0) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND user_type = ? AND notification_id = ?')->execute([...$who, $id]);
    } else {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND user_type = ? AND is_read = 0')->execute($who);
        flash_set('success', 'All notifications are marked as read.');
    }
    redirect('notifications.php?page=' . max(1, (int)post('page')));
}

$st = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = ?');
$st->execute($who);
$p  = paginate((int)$st->fetchColumn());
$st = $pdo->prepare("SELECT notification_id, message, is_read, created_at FROM notifications
                     WHERE user_id = ? AND user_type = ? ORDER BY created_at DESC, notification_id DESC
                     LIMIT {$p['limit']} OFFSET {$p['offset']}");
$st->execute($who);
$rows   = $st->fetchAll();
$unread = unread_count(...$who);

$pageTitle = 'Notifications';
$extraCss  = ['engage.css'];
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div><h1>Notifications</h1><p><?= $unread ? (int)$unread . ' unread' : 'Everything is read' ?></p></div>
  <?php if ($unread): ?>
    <form method="post" action="<?= e(url('notifications.php')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn-secondary" type="submit">Mark all as read</button>
    </form>
  <?php endif; ?>
</div>

<div class="card notif-card">
<?php if (!$rows): ?>
  <div class="empty-state"><strong>No notifications yet</strong>You get a message here when something changes.</div>
<?php else: ?>
  <ul class="notif-list">
    <?php foreach ($rows as $n): ?>
      <li class="<?= $n['is_read'] ? '' : 'unread' ?>">
        <div><p><?= e($n['message']) ?></p><time><?= e(fmt_date($n['created_at'])) ?></time></div>
        <?php if (!$n['is_read']): ?>
          <form method="post" action="<?= e(url('notifications.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="notification_id" value="<?= (int)$n['notification_id'] ?>">
            <input type="hidden" name="page" value="<?= (int)$p['page'] ?>">
            <button class="btn btn-sm btn-secondary" type="submit">Mark as read</button>
          </form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?= pagination_links($p) ?>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
